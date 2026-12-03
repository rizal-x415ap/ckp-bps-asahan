<?php

namespace App\Http\Controllers;

use App\Models\CkpPenilaian;
use App\Models\CkpRealisasi;
use App\Models\CkpTarget;
use App\Models\Pegawai;
use App\Models\TimKerja;
use App\Models\User;
use Illuminate\Http\Request;

class CkpApprovalController extends Controller
{
    /**
     * Daftar seluruh pegawai dan status pengajuannya
     */
    public function index(Request $request)
    {
        $currentUser = auth()->user();
        $bulan = (int) $request->input('bulan', date('n'));
        $tahun = (int) $request->input('tahun', date('Y'));

        $query = User::whereHas('pegawai')
            ->with(['pegawai.unitKerja', 'pegawai.golongan', 'pegawai.timKerjas', 'unitKerja', 'golongan'])
            ->orderBy('name', 'asc');

        if ($currentUser->isKasi()) {
            // Role Kasi HANYA melihat dan menilai anggota tim yang dikelolanya saja
            $query->subordinatesFor($currentUser);
            $ledTeams = TimKerja::where('ketua_id', $currentUser->id)
                ->orderBy('urutan', 'asc')
                ->pluck('nama_tim')
                ->all();
            $timKerjaList = !empty($ledTeams)
                ? collect($ledTeams)->filter()->unique()->values()
                : collect([$currentUser->tim_kerja])->filter(fn($tk) => $tk && $tk !== '-')->unique()->values();
            $filterPegawai = null;
        } else {
            // Admin dan Kepala dapat melihat pegawai
            $query->where('id', '!=', $currentUser->id);

            // Filter pegawai untuk role kepala: default auto-select 'kepala_tim'
            $filterPegawai = $request->input('filter_pegawai', $currentUser->isKepala() ? 'kepala_tim' : 'semua');

            if ($filterPegawai === 'kepala_tim') {
                $ketuaIds = TimKerja::whereNotNull('ketua_id')->pluck('ketua_id')->filter()->all();
                $query->where(function ($q) use ($ketuaIds) {
                    $q->where('role', 'kasi');
                    if (!empty($ketuaIds)) {
                        $q->orWhereIn('id', $ketuaIds);
                    }
                });
            }

            $masterTeams = TimKerja::active()->orderBy('urutan', 'asc')->orderBy('nama_tim', 'asc')->pluck('nama_tim');
            $legacyTeams = Pegawai::whereNotNull('tim_kerja')
                ->distinct()
                ->pluck('tim_kerja')
                ->filter(fn($tk) => $tk !== '' && $tk !== '-');
            $timKerjaList = $masterTeams->merge($legacyTeams)->unique()->values();
        }

        $users = $query->get();

        // Get all penilaians for this month/year
        $penilaians = CkpPenilaian::where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get()
            ->keyBy('user_id');

        // Count targets per user
        $targetCounts = CkpTarget::where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->selectRaw('user_id, count(*) as count, sum(angka_kredit) as total_ak')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        return view('ckp.approval.index', compact(
            'users',
            'penilaians',
            'targetCounts',
            'bulan',
            'tahun',
            'filterPegawai',
            'timKerjaList',
            'bulanNames'
        ));
    }

    /**
     * Halaman detail verifikasi & approval pegawai
     */
    public function detail(User $user, $bulan, $tahun)
    {
        $currentUser = auth()->user();
        if ($currentUser->isKasi() && !$currentUser->canApproveOrEvaluate($user)) {
            abort(403, 'Akses ditolak. Anda hanya berhak menilai dan menyetujui pegawai dari tim yang Anda kelola.');
        }

        $bulan = (int) $bulan;
        $tahun = (int) $tahun;

        $user->loadMissing(['pegawai.timKerjas', 'pegawai.jabatanFungsional', 'pegawai.golongan']);

        $targets = CkpTarget::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->with(['masterKegiatan', 'realisasi'])
            ->orderBy('id', 'asc')
            ->get();

        $kepatuhans = \App\Models\CkpKepatuhan::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->with('masterKepatuhan')
            ->get();

        if ($kepatuhans->isEmpty()) {
            $masterKepatuhans = \App\Models\MasterKepatuhan::all();
            foreach ($masterKepatuhans as $mk) {
                \App\Models\CkpKepatuhan::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'bulan' => $bulan,
                        'tahun' => $tahun,
                        'master_kepatuhan_id' => $mk->id
                    ],
                    [
                        'target' => 20,
                        'realisasi' => 0,
                        'status' => '0',
                        'creator_id' => auth()->id()
                    ]
                );
            }
            $kepatuhans = \App\Models\CkpKepatuhan::where('user_id', $user->id)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->with('masterKepatuhan')
                ->get();
        }

        $penilaian = CkpPenilaian::firstOrCreate(
            ['user_id' => $user->id, 'bulan' => $bulan, 'tahun' => $tahun],
            ['status_target' => 'draft', 'status_realisasi' => 'draft']
        );

        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $totalAkTarget = $targets->sum('angka_kredit');
        $totalAkRealisasi = $targets->sum(fn($t) => $t->realisasi?->angka_kredit_riil ?? 0);
        $bebanKerjaPoin = $totalAkTarget > 0 
            ? round(min(20.0, max(0.0, ($totalAkRealisasi / $totalAkTarget) * 20.0)), 2) 
            : 0.0;

        return view('ckp.approval.detail', compact(
            'user',
            'targets',
            'kepatuhans',
            'penilaian',
            'bulan',
            'tahun',
            'bulanNames',
            'totalAkTarget',
            'totalAkRealisasi',
            'bebanKerjaPoin'
        ));
    }

    /**
     * Setujui Target CKP-T Pegawai
     */
    public function approveTarget(Request $request, User $user, $bulan, $tahun)
    {
        $currentUser = auth()->user();
        if ($currentUser->isKasi() && !$currentUser->canApproveOrEvaluate($user)) {
            abort(403, 'Akses ditolak. Anda hanya berhak menyetujui target pegawai dari tim yang Anda kelola.');
        }

        $bulan = (int) $bulan;
        $tahun = (int) $tahun;

        CkpTarget::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->update(['status' => 'disetujui']);

        CkpPenilaian::updateOrCreate(
            ['user_id' => $user->id, 'bulan' => $bulan, 'tahun' => $tahun],
            [
                'penilai_id' => auth()->id(),
                'status_target' => 'disetujui',
                'tgl_disetujui_target' => now(),
            ]
        );

        return redirect()->route('ckp.approval.detail', [$user->id, $bulan, $tahun])
            ->with('success', 'Target CKP-T untuk ' . $user->name . ' berhasil disetujui.');
    }

    /**
     * Batalkan Persetujuan Target CKP-T (Buka Kunci agar Pegawai Bisa Mengedit/Menambah)
     */
    public function batalApproveTarget(Request $request, User $user, $bulan, $tahun)
    {
        $currentUser = auth()->user();
        if ($currentUser->isKasi() && !$currentUser->canApproveOrEvaluate($user)) {
            abort(403, 'Akses ditolak. Anda hanya berhak membatalkan persetujuan target pegawai dari tim yang Anda kelola.');
        }

        $bulan = (int) $bulan;
        $tahun = (int) $tahun;

        $penilaian = CkpPenilaian::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->first();

        if ($penilaian && $penilaian->status_realisasi === 'disetujui') {
            return back()->with('error', 'Target tidak dapat dibatalkan karena realisasi CKP-R sudah dinilai dan disetujui.');
        }

        CkpTarget::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->update(['status' => 'draft']);

        if ($penilaian) {
            $penilaian->update([
                'status_target' => 'draft',
                'tgl_disetujui_target' => null,
            ]);
        }

        return redirect()->route('ckp.approval.detail', [$user->id, $bulan, $tahun])
            ->with('success', 'Persetujuan target berhasil dibatalkan. Target pegawai kini berstatus Draft dan dapat diubah/ditambah kembali.');
    }

    /**
     * Beri Nilai Kualitas & Setujui Realisasi CKP-R
     */
    public function approveRealisasi(Request $request, User $user, $bulan, $tahun)
    {
        $currentUser = auth()->user();
        if ($currentUser->isKasi() && !$currentUser->canApproveOrEvaluate($user)) {
            abort(403, 'Akses ditolak. Anda hanya berhak menilai dan menyetujui realisasi pegawai dari tim yang Anda kelola.');
        }

        $bulan = (int) $bulan;
        $tahun = (int) $tahun;

        $targets = CkpTarget::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->with(['masterKegiatan', 'realisasi'])
            ->orderBy('id', 'asc')
            ->get();

        $realisasiInputs = $request->input('realisasi', []);
        $kualitasScores = $request->input('kualitas', []);
        $catatan = $request->input('catatan_atasan');

        $totalKualitas = 0.0;
        $count = 0;
        $persenKuantitasList = [];
        $totalAkTarget = 0.0;
        $totalAkRiil = 0.0;

        foreach ($targets as $t) {
            $tQty = (float) $t->target_kuantitas;
            $rQty = isset($realisasiInputs[$t->id])
                ? max(0.0, (float) $realisasiInputs[$t->id])
                : (float) ($t->realisasi?->realisasi_kuantitas ?? 0.0);
            $kualitas = isset($kualitasScores[$t->id])
                ? min(100.0, max(0.0, (float) $kualitasScores[$t->id]))
                : (float) ($t->realisasi?->kualitas ?? 100.0);

            $persenQty = $tQty > 0 ? round(($rQty / $tQty) * 100, 2) : 100.00;

            $akTarget = (float) $t->angka_kredit;
            if ($akTarget <= 0 && $t->masterKegiatan) {
                $akTarget = $t->masterKegiatan->getAngkaKreditForJenjang($user->jabatanFungsional?->kode);
            }
            $akRiil = $tQty > 0 ? round(($rQty / $tQty) * $akTarget, 4) : $akTarget;

            CkpRealisasi::updateOrCreate(
                ['ckp_target_id' => $t->id],
                [
                    'user_id' => $user->id,
                    'niplama' => $user->niplama ?: $user->username,
                    'bulan' => $bulan,
                    'tahun' => $tahun,
                    'realisasi_kuantitas' => $rQty,
                    'persen_kuantitas' => $persenQty,
                    'kualitas' => $kualitas,
                    'angka_kredit_riil' => $akRiil,
                    'kode_butir' => $t->kode_butir,
                    'status' => 'disetujui',
                    'catatan_penilai' => $catatan,
                ]
            );

            $totalKualitas += $kualitas;
            $count++;

            if ($tQty > 0) {
                $persenKuantitasList[] = min(100.0, ($rQty / $tQty) * 100);
            }
            $totalAkTarget += $akTarget;
            $totalAkRiil += $akRiil;
        }

        $rataKualitas = $count > 0 ? round($totalKualitas / $count, 2) : 100.00;
        $rataKuantitas = count($persenKuantitasList) > 0 ? (array_sum($persenKuantitasList) / count($persenKuantitasList)) : 100.00;

        // Poin Beban Kerja Proporsional (Maksimal 20 Poin): (Total AK Realisasi / Total AK Target) * 20
        $bebanKerja = $totalAkTarget > 0 
            ? round(min(20.0, max(0.0, ($totalAkRiil / $totalAkTarget) * 20.0)), 2) 
            : 0.0;

        // Poin Kepatuhan Resmi BPS (Maksimal 10 Poin)
        $kepatuhans = \App\Models\CkpKepatuhan::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get();
        $kepatuhanRasioList = [];
        foreach ($kepatuhans as $k) {
            if ($k->target > 0) {
                $kepatuhanRasioList[] = ($k->realisasi / $k->target);
            }
        }
        $avgKepatuhanRasio = count($kepatuhanRasioList) > 0 ? (array_sum($kepatuhanRasioList) / count($kepatuhanRasioList)) : 1.0;
        $kepatuhanPoin = round($avgKepatuhanRasio * 10, 2);

        // Nilai Akhir CKP Resmi BPS: 35% Kuantitas + 35% Kualitas + Beban Kerja (20%) + Kepatuhan (10%)
        $capaianKinerja = round((0.35 * $rataKuantitas) + (0.35 * $rataKualitas) + $bebanKerja + $kepatuhanPoin, 2);

        CkpPenilaian::updateOrCreate(
            ['user_id' => $user->id, 'bulan' => $bulan, 'tahun' => $tahun],
            [
                'penilai_id' => auth()->id(),
                'rata_kualitas' => $rataKualitas,
                'capaian_kinerja' => $capaianKinerja,
                'capaian_kepatuhan' => round($avgKepatuhanRasio * 100, 2),
                'total_angka_kredit' => $totalAkRiil,
                'status_realisasi' => 'disetujui',
                'tgl_disetujui_realisasi' => now(),
                'catatan_atasan' => $catatan,
            ]
        );

        // Pastikan status indikator kepatuhan pegawai bulan ini juga menjadi disetujui ('1')
        \App\Models\CkpKepatuhan::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->update([
                'status' => '1',
                'creator_id' => auth()->id(),
            ]);

        return redirect()->route('ckp.approval.detail', [$user->id, $bulan, $tahun])
            ->with('success', 'Realisasi CKP-R untuk ' . $user->name . ' berhasil dinilai dan disetujui dengan Nilai Kinerja: ' . $capaianKinerja);
    }

    /**
     * Tolak Realisasi CKP-R dengan Keterangan / Catatan Revisi
     */
    public function rejectRealisasi(Request $request, User $user, $bulan, $tahun)
    {
        $currentUser = auth()->user();
        if ($currentUser->isKasi() && !$currentUser->canApproveOrEvaluate($user)) {
            abort(403, 'Akses ditolak. Anda hanya berhak menolak realisasi pegawai dari tim yang Anda kelola.');
        }

        $validated = $request->validate([
            'catatan_atasan' => ['nullable', 'string', 'max:1000'],
        ]);

        $bulan = (int) $bulan;
        $tahun = (int) $tahun;
        $catatan = trim((string) ($validated['catatan_atasan'] ?? ''));
        if ($catatan === '') {
            $catatan = 'Realisasi CKP-R dikembalikan oleh atasan untuk diperbaiki.';
        }

        CkpRealisasi::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->update([
                'status' => 'ditolak',
                'catatan_penilai' => $catatan,
            ]);

        CkpPenilaian::updateOrCreate(
            ['user_id' => $user->id, 'bulan' => $bulan, 'tahun' => $tahun],
            [
                'penilai_id' => auth()->id(),
                'rata_kualitas' => 0.00,
                'capaian_kinerja' => 0.00,
                'status_realisasi' => 'ditolak',
                'tgl_disetujui_realisasi' => null,
                'catatan_atasan' => $catatan,
            ]
        );

        return redirect()->route('ckp.approval.detail', [$user->id, $bulan, $tahun])
            ->with('warning', 'Realisasi CKP-R untuk ' . $user->name . ' telah ditolak dan dikembalikan untuk diperbaiki.');
    }
}

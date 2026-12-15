<?php

namespace App\Http\Controllers;

use App\Models\CkpPenilaian;
use App\Models\CkpRealisasi;
use App\Models\CkpTarget;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CkpRealisasiController extends Controller
{
    /**
     * Tampilkan form pengisian Realisasi CKP (CKP-R)
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $bulan = (int) $request->input('bulan', date('n'));
        $tahun = (int) $request->input('tahun', date('Y'));

        // Sinkronkan terlebih dahulu target Kepala Tim yang tertaut ke gabungan anggota timnya
        CkpTarget::syncLeaderTargetsForUser($user->id, $bulan, $tahun);

        $targets = CkpTarget::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->with(['timKerja', 'realisasi', 'masterKegiatan', 'teamLinkRules.timKerja', 'linkedMemberTargets.user', 'linkedMemberTargets.realisasi'])
            ->orderBy('id', 'asc')
            ->get();

        $penilaian = CkpPenilaian::firstOrCreate(
            ['user_id' => $user->id, 'bulan' => $bulan, 'tahun' => $tahun],
            ['status_target' => 'draft', 'status_realisasi' => 'draft']
        );

        // Auto-generate draft realisasi records for any targets that don't have one
        foreach ($targets as $t) {
            if (!$t->realisasi) {
                $t->realisasi = CkpRealisasi::create([
                    'ckp_target_id' => $t->id,
                    'user_id' => $user->id,
                    'niplama' => $user->niplama ?: $user->username,
                    'bulan' => $bulan,
                    'tahun' => $tahun,
                    'realisasi_kuantitas' => 0, // default realisasi awal adalah 0
                    'persen_kuantitas' => 0.00,
                    'kualitas' => 100.00,
                    'angka_kredit_riil' => 0.0000,
                    'kode_butir' => $t->kode_butir,
                    'keterangan' => $t->keterangan,
                    'status' => 'draft',
                ]);
            }
        }

        // Daftar pilihan berdasarkan Tim & Nama Kegiatan (khusus Kepala Tim itu sendiri)
        $teamActivityPicker = $user->isKasi()
            ? CkpTarget::buildTeamActivityPickerData($user, $bulan, $tahun)
            : ['hasSubordinates' => false, 'teams' => [], 'groups' => []];
        $hasKasiSubordinates = $teamActivityPicker['hasSubordinates'];

        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        // Hitung ringkasan
        $totalTarget = $targets->count();
        $totalAkTarget = $targets->sum('angka_kredit');
        $totalAkRealisasi = $targets->sum(fn($t) => $t->realisasi?->angka_kredit_riil ?? 0);

        return view('ckp.realisasi', compact(
            'targets',
            'penilaian',
            'bulan',
            'tahun',
            'bulanNames',
            'totalTarget',
            'totalAkTarget',
            'totalAkRealisasi',
            'teamActivityPicker',
            'hasKasiSubordinates'
        ));
    }

    /**
     * Simpan Realisasi Batch
     */
    public function storeOrUpdate(Request $request)
    {
        $bulan = (int) $request->input('bulan');
        $tahun = (int) $request->input('tahun');
        $items = $request->input('items', []);

        foreach ($items as $targetId => $data) {
            $target = CkpTarget::with('realisasi')->find($targetId);
            if (!$target || (int) $target->user_id !== (int) auth()->id()) continue;
            if ($target->realisasi && $target->realisasi->status === 'disetujui') continue;

            $isLinkedToTeam = $target->teamLinkRules()->exists() || $target->linkedMemberTargets()->exists();
            $kualitas = (float) ($data['kualitas'] ?? 100);

            if ($isLinkedToTeam) {
                // Untuk target Kepala Tim yang tertaut ke tim, hanya perbarui kualitas/keterangan lalu hitung ulang dari tim
                CkpRealisasi::updateOrCreate(
                    ['ckp_target_id' => $target->id],
                    [
                        'user_id' => auth()->id(),
                        'niplama' => auth()->user()->niplama ?: auth()->user()->username,
                        'bulan' => $bulan,
                        'tahun' => $tahun,
                        'kualitas' => $kualitas,
                        'kode_butir' => $target->kode_butir,
                        'keterangan' => $data['keterangan'] ?? null,
                    ]
                );
                $target->syncRealisasiFromTeam();
            } else {
                $realKuantitas = (float) ($data['realisasi_kuantitas'] ?? 0);
                $targetKuantitas = (float) $target->target_kuantitas;

                $akTarget = (float) $target->angka_kredit;
                if ($akTarget <= 0 && $target->masterKegiatan) {
                    $akTarget = $target->masterKegiatan->getAngkaKreditForJenjang(auth()->user()->jabatanFungsional?->kode);
                }

                $persen = $targetKuantitas > 0 ? round(($realKuantitas / $targetKuantitas) * 100, 2) : 100.00;
                $akRiil = CkpTarget::hitungAkRealisasi($akTarget, $realKuantitas);

                CkpRealisasi::updateOrCreate(
                    ['ckp_target_id' => $target->id],
                    [
                        'user_id' => auth()->id(),
                        'niplama' => auth()->user()->niplama ?: auth()->user()->username,
                        'bulan' => $bulan,
                        'tahun' => $tahun,
                        'realisasi_kuantitas' => $realKuantitas,
                        'persen_kuantitas' => $persen,
                        'kualitas' => $kualitas,
                        'angka_kredit_riil' => $akRiil,
                        'kode_butir' => $target->kode_butir,
                        'keterangan' => $data['keterangan'] ?? null,
                    ]
                );
            }
        }

        // Sinkronkan juga target Kepala Tim lain yang menautkan realisasi pegawai ini
        CkpTarget::syncLeadersLinkedToUser((int) auth()->id(), $bulan, $tahun);

        return redirect()->route('ckp.realisasi.index', compact('bulan', 'tahun'))
            ->with('success', 'Data realisasi capaian kinerja berhasil disimpan.');
    }

    /**
     * Ajukan Realisasi ke Atasan untuk Penilaian Akhir
     */
    public function ajukan(Request $request)
    {
        $bulan = (int) $request->input('bulan');
        $tahun = (int) $request->input('tahun');
        $userId = auth()->id();

        CkpTarget::syncLeaderTargetsForUser($userId, $bulan, $tahun);

        CkpRealisasi::where('user_id', $userId)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->where('status', '!=', 'disetujui')
            ->update(['status' => 'diajukan']);

        CkpTarget::syncLeadersLinkedToUser($userId, $bulan, $tahun);

        CkpPenilaian::updateOrCreate(
            ['user_id' => $userId, 'bulan' => $bulan, 'tahun' => $tahun],
            [
                'status_realisasi' => 'diajukan',
                'catatan_atasan' => null,
            ]
        );

        return redirect()->route('ckp.realisasi.index', compact('bulan', 'tahun'))
            ->with('success', 'Capaian Realisasi CKP-R berhasil diajukan ke atasan untuk dinilai.');
    }
}

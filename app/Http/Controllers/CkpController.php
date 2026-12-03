<?php

namespace App\Http\Controllers;

use App\Models\CkpKepatuhan;
use App\Models\CkpPenilaian;
use App\Models\CkpRealisasi;
use App\Models\CkpTarget;
use App\Models\MasterKegiatan;
use App\Models\TimKerja;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CkpController extends Controller
{
    /**
     * Lembar Capaian Kinerja Pegawai (CKP) bulanan pegawai login
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        return $this->renderCkpSheet($user, $request);
    }

    /**
     * Khusus Kepala & Admin: Melihat CKP Pegawai Subordinat
     */
    public function pegawai(Request $request)
    {
        $currentLoggedIn = Auth::user();
        if (!$currentLoggedIn->isAdmin() && !$currentLoggedIn->isKepala() && !$currentLoggedIn->isKasi()) {
            return redirect()->route('ckp.index')->with('error', 'Akses dibatasi.');
        }

        $userId = $request->input('user_id');
        if ($userId) {
            $user = User::find($userId) ?? $currentLoggedIn;
        } else {
            // Default ke pegawai pertama subordinat
            $user = User::whereHas('pegawai')->where('id', '!=', $currentLoggedIn->id)->first() ?? $currentLoggedIn;
        }

        $allPegawai = User::whereHas('pegawai')->orderBy('name', 'asc')->get();

        return $this->renderCkpSheet($user, $request, [
            'isSubordinatView' => true,
            'allPegawai' => $allPegawai,
            'selectedUserId' => $user->id,
        ]);
    }

    /**
     * Khusus Kepala & Admin: Rekap CKP Seluruh Pegawai 12 Bulan (Jan - Des)
     */
    public function rekapAll(Request $request)
    {
        $tahun = (int) $request->input('tahun', date('Y'));
        $users = User::whereHas('pegawai')
            ->with(['pegawai.unitKerja', 'pegawai.golongan', 'pegawai.jabatanFungsional', 'pegawai.timKerjas', 'unitKerja', 'golongan', 'jabatanFungsional'])
            ->orderBy('name', 'asc')
            ->get();

        // Hitung nilai CKP tiap user untuk bulan 1 s.d. 12
        $rekapMatrix = [];
        foreach ($users as $u) {
            $rekapMatrix[$u->id] = [
                'user' => $u,
                'scores' => [],
                'rata_tahunan' => 0.0,
            ];

            $totalTahun = 0.0;
            $bulanCount = 0;

            for ($m = 1; $m <= 12; $m++) {
                $score = $this->calculateCkpScore($u, $m, $tahun);
                $rekapMatrix[$u->id]['scores'][$m] = $score;
                if ($score > 0) {
                    $totalTahun += $score;
                    $bulanCount++;
                }
            }

            $rekapMatrix[$u->id]['rata_tahunan'] = $bulanCount > 0 ? round($totalTahun / $bulanCount, 2) : 0.0;
        }

        $arrayTahun = range(2017, max(2030, (int)date('Y') + 1));
        $timKerjaList = TimKerja::active()->orderBy('urutan', 'asc')->orderBy('nama_tim', 'asc')->pluck('nama_tim');

        return view('ckp.rekap_all', compact('users', 'rekapMatrix', 'tahun', 'arrayTahun', 'timKerjaList'));
    }

    /**
     * Render lembar CKP lengkap dengan tabel Kegiatan Utama, Tambahan, Kepatuhan, dan Skor BPS
     */
    private function renderCkpSheet(User $user, Request $request, array $extraData = [])
    {
        $bulan = (int) $request->input('bulan', date('n'));
        $tahun = (int) $request->input('tahun', date('Y'));

        // 1. Ambil target & realisasi
        $targets = CkpTarget::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->with(['masterKegiatan', 'realisasi'])
            ->get();

        $kegiatanUtama = $targets->filter(fn($t) => $t->jenis === 'utama');
        $kegiatanTambahan = $targets->filter(fn($t) => $t->jenis === 'tambahan');

        // 2. Ambil catatan kepatuhan
        $kepatuhans = CkpKepatuhan::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->with('masterKepatuhan')
            ->get();

        // 3. Perhitungan Skor Kinerja Sesuai Formula CI3 BPS
        // A. Kuantitas (avg % realisasi/target, bobot 35%)
        $persenKuantitasList = [];
        $kualitasList = [];
        $totalAkTarget = 0.0;
        $totalAkRealisasi = 0.0;

        foreach ($targets as $t) {
            $targetQty = (float) $t->target_kuantitas;
            $realisasiQty = (float) ($t->realisasi?->realisasi_kuantitas ?? 0.0);
            $kualitas = (float) ($t->realisasi?->kualitas ?? 0.0);

            if ($targetQty > 0) {
                $persenKuantitasList[] = min(100.0, ($realisasiQty / $targetQty) * 100);
            }
            if ($t->realisasi) {
                $kualitasList[] = $kualitas;
            }

            // Hitung AK Target
            $akTarget = (float) $t->angka_kredit;
            if ($akTarget <= 0 && $t->masterKegiatan) {
                $akTarget = $t->masterKegiatan->getAngkaKreditForJenjang($user->jabatanFungsional?->kode);
            }
            $totalAkTarget += $akTarget;

            // Hitung AK Realisasi
            if ($t->realisasi) {
                $akRiil = $t->realisasi->angka_kredit_riil !== null
                    ? (float) $t->realisasi->angka_kredit_riil
                    : ($targetQty > 0 ? round(($realisasiQty / $targetQty) * $akTarget, 4) : 0.0);
                $totalAkRealisasi += $akRiil;
            }
        }

        $avgKuantitas = count($persenKuantitasList) > 0 ? round(array_sum($persenKuantitasList) / count($persenKuantitasList), 2) : 0.0;

        // Ambil data penilaian atasan untuk bulan & tahun ini
        $penilaian = CkpPenilaian::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->first();

        $isRealisasiDisetujui = ($penilaian && $penilaian->status_realisasi === 'disetujui');

        if ($isRealisasiDisetujui) {
            $avgKualitas = $penilaian->rata_kualitas !== null 
                ? (float) $penilaian->rata_kualitas 
                : (count($kualitasList) > 0 ? round(array_sum($kualitasList) / count($kualitasList), 2) : 100.0);
        } else {
            $avgKualitas = null;
        }

        // B. Beban Kerja Proporsional (20% dari total penilaian CKP)
        // Rumus: Poin AK = (Total AK Realisasi / Total AK Target) * 20, maks 20 poin
        if ($totalAkTarget > 0) {
            $bebanKerjaPoin = round(min(20.0, max(0.0, ($totalAkRealisasi / $totalAkTarget) * 20.0)), 2);
        } else {
            $bebanKerjaPoin = 0.0;
        }

        // C. Kepatuhan (rata-rata capaian kepatuhan * 10)
        // Nilai kepatuhan hanya terbit jika sudah dinilai dan disetujui atasan
        $isKepatuhanDisetujui = $kepatuhans->isNotEmpty() && $kepatuhans->every(fn($k) => $k->status == '1');
        $hasKepatuhanRealisasi = $kepatuhans->isNotEmpty() && $kepatuhans->sum('realisasi') > 0;

        $kepatuhanPersenList = [];
        foreach ($kepatuhans as $k) {
            if ($k->target > 0) {
                $kepatuhanPersenList[] = min(1.0, (float)$k->realisasi / (float)$k->target);
            }
        }

        if ($isKepatuhanDisetujui && count($kepatuhanPersenList) > 0) {
            $avgKepatuhanRasio = array_sum($kepatuhanPersenList) / count($kepatuhanPersenList);
            $kepatuhanPoin = round($avgKepatuhanRasio * 10, 2);
        } else {
            $kepatuhanPoin = null;
        }

        // Total CKP: Nilai hanya terbit jika sudah disetujui atasan
        if ($isRealisasiDisetujui && $avgKualitas !== null) {
            $effectiveKepatuhan = $kepatuhanPoin ?? 0.0;
            $totalCkp = round((0.35 * $avgKuantitas) + (0.35 * $avgKualitas) + $bebanKerjaPoin + $effectiveKepatuhan, 2);
        } else {
            $totalCkp = null;
        }

        // Atasan Penilai
        $penilai = User::where('role', 'kepala')->first();
        if ($penilaian && $penilaian->penilai_id) {
            $assignedPenilai = User::with(['pegawai.golongan', 'golongan'])->find($penilaian->penilai_id);
            if ($assignedPenilai) {
                $penilai = $assignedPenilai;
            }
        } elseif ($user->role === 'staf' || $user->role === 'ksk') {
            $kasiPenilai = null;
            $primaryTeam = $user->pegawai?->timKerjas()->whereNotNull('ketua_id')->first();
            if ($primaryTeam && $primaryTeam->ketua_id) {
                $kasiPenilai = User::find($primaryTeam->ketua_id);
            }

            if (!$kasiPenilai) {
                $userTim = $user->tim_kerja;
                $userUnit = $user->id_unitkerja;
                $kasiPenilai = User::where('role', 'kasi')
                    ->where(function ($q) use ($userTim, $userUnit) {
                        if (!empty($userTim) && $userTim !== '-') {
                            $q->whereHas('pegawai', fn($pq) => $pq->where('tim_kerja', $userTim));
                        } elseif (!empty($userUnit)) {
                            $q->whereHas('pegawai', fn($pq) => $pq->where('id_unitkerja', $userUnit));
                        }
                    })
                    ->first();
            }

            if ($kasiPenilai) {
                $penilai = $kasiPenilai;
            }
        }

        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $arrayTahun = range(2017, max(2030, (int)date('Y') + 1));

        $viewData = array_merge([
            'user' => $user,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'targets' => $targets,
            'kegiatanUtama' => $kegiatanUtama,
            'kegiatanTambahan' => $kegiatanTambahan,
            'kepatuhans' => $kepatuhans,
            'penilaian' => $penilaian,
            'isRealisasiDisetujui' => $isRealisasiDisetujui,
            'isKepatuhanDisetujui' => $isKepatuhanDisetujui,
            'avgKuantitas' => $avgKuantitas,
            'avgKualitas' => $avgKualitas,
            'totalAkTarget' => $totalAkTarget,
            'totalAkRealisasi' => $totalAkRealisasi,
            'totalAk' => $totalAkRealisasi,
            'bebanKerjaPoin' => $bebanKerjaPoin,
            'kepatuhanPoin' => $kepatuhanPoin,
            'totalCkp' => $totalCkp,
            'penilai' => $penilai,
            'bulanNames' => $bulanNames,
            'arrayTahun' => $arrayTahun,
        ], $extraData);

        return view('ckp.index', $viewData);
    }

    /**
     * Hitung nilai CKP secara mandiri untuk matriks rekap tahunan
     */
    private function calculateCkpScore(User $user, int $bulan, int $tahun): float
    {
        $penilaian = CkpPenilaian::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->first();

        // Nilai CKP rekap hanya muncul jika sudah dinilai & disetujui atasan
        if (!$penilaian || $penilaian->status_realisasi !== 'disetujui') {
            return 0.0;
        }

        if ((float) $penilaian->capaian_kinerja > 0) {
            return (float) $penilaian->capaian_kinerja;
        }

        $targets = CkpTarget::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->with(['masterKegiatan', 'realisasi'])
            ->get();

        if ($targets->isEmpty()) {
            return 0.0;
        }

        $persenKuantitasList = [];
        $kualitasList = [];
        $totalAkTarget = 0.0;
        $totalAkRealisasi = 0.0;

        foreach ($targets as $t) {
            $targetQty = (float) $t->target_kuantitas;
            $realisasiQty = (float) ($t->realisasi?->realisasi_kuantitas ?? 0.0);
            $kualitas = (float) ($t->realisasi?->kualitas ?? 0.0);

            if ($targetQty > 0) {
                $persenKuantitasList[] = min(100.0, ($realisasiQty / $targetQty) * 100);
            }
            if ($t->realisasi) {
                $kualitasList[] = $kualitas;
            }

            $akTarget = (float) $t->angka_kredit;
            if ($akTarget <= 0 && $t->masterKegiatan) {
                $akTarget = $t->masterKegiatan->getAngkaKreditForJenjang($user->jabatanFungsional?->kode);
            }
            $totalAkTarget += $akTarget;

            if ($t->realisasi) {
                $akRiil = $t->realisasi->angka_kredit_riil !== null
                    ? (float) $t->realisasi->angka_kredit_riil
                    : ($targetQty > 0 ? round(($realisasiQty / $targetQty) * $akTarget, 4) : 0.0);
                $totalAkRealisasi += $akRiil;
            }
        }

        $avgKuantitas = count($persenKuantitasList) > 0 ? (array_sum($persenKuantitasList) / count($persenKuantitasList)) : 0.0;
        $avgKualitas = count($kualitasList) > 0 ? (array_sum($kualitasList) / count($kualitasList)) : 0.0;

        // B. Beban Kerja Proporsional (20% dari total penilaian CKP)
        // Rumus: Poin AK = (Total AK Realisasi / Total AK Target) * 20, maks 20 poin
        if ($totalAkTarget > 0) {
            $bebanKerjaPoin = round(min(20.0, max(0.0, ($totalAkRealisasi / $totalAkTarget) * 20.0)), 2);
        } else {
            $bebanKerjaPoin = 0.0;
        }

        $kepatuhans = CkpKepatuhan::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get();

        $kepatuhanPersenList = [];
        foreach ($kepatuhans as $k) {
            if ($k->target > 0) {
                $kepatuhanPersenList[] = ($k->realisasi / $k->target);
            }
        }
        $avgKepatuhanRasio = count($kepatuhanPersenList) > 0 ? (array_sum($kepatuhanPersenList) / count($kepatuhanPersenList)) : 1.0;
        $kepatuhanPoin = $avgKepatuhanRasio * 10;

        return round((0.35 * $avgKuantitas) + (0.35 * $avgKualitas) + $bebanKerjaPoin + $kepatuhanPoin, 2);
    }
}

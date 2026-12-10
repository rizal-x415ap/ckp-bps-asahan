<?php

namespace App\Http\Controllers;

use App\Models\CkpKepatuhan;
use App\Models\CkpPenilaian;
use App\Models\CkpRealisasi;
use App\Models\CkpTarget;
use App\Models\MasterBebanKerja;
use App\Models\MasterKepatuhan;
use App\Models\PerilakuKerja;
use App\Models\SkpTahunan;
use App\Models\TimKerja;
use App\Models\User;
use Illuminate\Http\Request;

class CkpCetakController extends Controller
{
    private array $bulanNames = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    /**
     * 1. Cetak Formulir Target CKP-T Standar BPS
     */
    public function cetakTarget(User $user, $bulan, $tahun)
    {
        $bulan = (int) $bulan;
        $tahun = (int) $tahun;

        $targets = CkpTarget::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->orderBy('id', 'asc')
            ->get();

        $kegiatanUtama = $targets->filter(fn($t) => $t->jenis === 'utama')->values();
        $kegiatanTambahan = $targets->filter(fn($t) => $t->jenis === 'tambahan')->values();

        $penilaian = CkpPenilaian::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->first();

        $penilaiDisplay = CkpTarget::getPenilaiDisplayData($user, $bulan, $tahun);
        $assessors = $penilaiDisplay['assessors'];
        $ttdPenilai = $penilaiDisplay['ttd_penilai'];
        $penilai = $ttdPenilai ?: $this->resolvePenilai($user, $penilaian);
        $totalAk = $targets->sum('angka_kredit');
        $bulanNames = $this->bulanNames;

        return view('ckp.cetak.target', compact(
            'user',
            'penilai',
            'assessors',
            'ttdPenilai',
            'targets',
            'kegiatanUtama',
            'kegiatanTambahan',
            'penilaian',
            'bulan',
            'tahun',
            'bulanNames',
            'totalAk'
        ));
    }

    /**
     * 2. Cetak Formulir Realisasi CKP-R Standar BPS
     */
    public function cetakRealisasi(User $user, $bulan, $tahun)
    {
        $bulan = (int) $bulan;
        $tahun = (int) $tahun;

        CkpTarget::syncLeaderTargetsForUser($user->id, $bulan, $tahun);

        $targets = CkpTarget::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->with(['masterKegiatan', 'realisasi'])
            ->orderBy('id', 'asc')
            ->get();

        $kegiatanUtama = $targets->filter(fn($t) => $t->jenis === 'utama')->values();
        $kegiatanTambahan = $targets->filter(fn($t) => $t->jenis === 'tambahan')->values();

        $kepatuhans = CkpKepatuhan::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->with('masterKepatuhan')
            ->get();

        // Inisialisasi kepatuhan default jika belum pernah dibuat
        if ($kepatuhans->isEmpty()) {
            CkpKepatuhan::ensureDefaultsForUser($user->id, (int) $bulan, (int) $tahun);
            $kepatuhans = CkpKepatuhan::where('user_id', $user->id)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->with('masterKepatuhan')
                ->get();
        }

        $penilaian = CkpPenilaian::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->first();

        $isRealisasiDisetujui = ($penilaian && $penilaian->status_realisasi === 'disetujui');

        // Hitung Komponen Skor BPS
        $persenKuantitasList = [];
        $kualitasList = [];
        $totalAkTarget = 0.0;
        $totalAkRealisasi = 0.0;

        foreach ($targets as $t) {
            $tQty = (float) $t->target_kuantitas;
            $rQty = (float) ($t->realisasi?->realisasi_kuantitas ?? 0.0);
            $kual = (float) ($t->realisasi?->kualitas ?? 0.0);

            if ($tQty > 0) {
                $persenKuantitasList[] = min(100.0, ($rQty / $tQty) * 100);
            }
            if ($t->realisasi) {
                $kualitasList[] = $kual;
            }

            $akTarget = (float) $t->angka_kredit;
            if ($akTarget <= 0 && $t->masterKegiatan) {
                $akTarget = $t->masterKegiatan->getAngkaKreditForJenjang($user->jabatanFungsional?->kode);
            }
            $totalAkTarget += $akTarget;

            if ($t->realisasi) {
                $akRiil = $t->realisasi->angka_kredit_riil !== null
                    ? (float) $t->realisasi->angka_kredit_riil
                    : ($tQty > 0 ? round(($rQty / $tQty) * $akTarget, 4) : 0.0);
                $totalAkRealisasi += $akRiil;
            }
        }

        $avgKuantitas = count($persenKuantitasList) > 0 ? (array_sum($persenKuantitasList) / count($persenKuantitasList)) : 0.0;
        $avgKualitas = $penilaian ? (float)$penilaian->rata_kualitas : (count($kualitasList) > 0 ? (array_sum($kualitasList) / count($kualitasList)) : 100.0);

        // Beban Kerja (AK) (Maksimal 20 Poin) berdasarkan interval per Jabatan Fungsional
        $bebanKerjaInfo = MasterBebanKerja::describeMatch((float) $totalAkRealisasi, $user->jabatan_fungsional_id);
        $bebanKerjaPoin = $bebanKerjaInfo['poin'];

        // Kepatuhan (poin 0 - 100)
        $kepatuhanScore = 100.0;
        if ($kepatuhans->isNotEmpty()) {
            $totalPersenKepatuhan = 0.0;
            foreach ($kepatuhans as $kep) {
                $tKep = (float) $kep->target;
                $rKep = (float) $kep->realisasi;
                $totalPersenKepatuhan += ($tKep > 0 ? min(100.0, ($rKep / $tKep) * 100) : 100.0);
            }
            $kepatuhanScore = $totalPersenKepatuhan / $kepatuhans->count();
        }

        // Skor Akhir CKP Sesuai Formula Resmi BPS:
        // Kuantitas 35% + Kualitas 35% + Beban Kerja 20% + Kepatuhan 10%
        $skorKuantitas = 0.35 * $avgKuantitas;
        $skorKualitas = 0.35 * $avgKualitas;
        $skorBebanKerja = (float) $bebanKerjaPoin; // (skala maks 20 poin)
        $skorKepatuhan = 0.10 * $kepatuhanScore;   // (skala maks 10 poin)
        $totalCkpScore = round($skorKuantitas + $skorKualitas + $skorBebanKerja + $skorKepatuhan, 2);

        // Sinkronisasi otomatis ke model penilaian jika telah disetujui atasan
        if ($isRealisasiDisetujui && $penilaian) {
            if (abs((float)$penilaian->capaian_kinerja - $totalCkpScore) > 0.001 || (float)$penilaian->capaian_kepatuhan != round($kepatuhanScore, 2) || (float)$penilaian->total_angka_kredit != round($totalAkRealisasi, 4)) {
                $penilaian->update([
                    'capaian_kinerja' => $totalCkpScore,
                    'capaian_kepatuhan' => round($kepatuhanScore, 2),
                    'total_angka_kredit' => $totalAkRealisasi,
                ]);
            }
        }

        $penilaiDisplay = CkpTarget::getPenilaiDisplayData($user, $bulan, $tahun);
        $assessors = $penilaiDisplay['assessors'];
        $ttdPenilai = $penilaiDisplay['ttd_penilai'];
        $penilai = $ttdPenilai ?: $this->resolvePenilai($user, $penilaian);
        $bulanNames = $this->bulanNames;

        return view('ckp.cetak.realisasi', compact(
            'user',
            'penilai',
            'assessors',
            'ttdPenilai',
            'targets',
            'kegiatanUtama',
            'kegiatanTambahan',
            'kepatuhans',
            'penilaian',
            'bulan',
            'tahun',
            'bulanNames',
            'totalAkTarget',
            'totalAkRealisasi',
            'isRealisasiDisetujui',
            'avgKuantitas',
            'avgKualitas',
            'skorKuantitas',
            'skorKualitas',
            'bebanKerjaPoin',
            'bebanKerjaInfo',
            'skorBebanKerja',
            'kepatuhanScore',
            'skorKepatuhan',
            'totalCkpScore'
        ));
    }

    /**
     * 3. Cetak Formulir Lengkap Capaian Kinerja Pegawai (CKP) Bulanan
     */
    public function cetakCkp(User $user, $bulan, $tahun)
    {
        $bulan = (int) $bulan;
        $tahun = (int) $tahun;

        CkpTarget::syncLeaderTargetsForUser($user->id, $bulan, $tahun);

        $targets = CkpTarget::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->with(['masterKegiatan', 'realisasi'])
            ->orderBy('id', 'asc')
            ->get();

        $kegiatanUtama = $targets->filter(fn($t) => $t->jenis === 'utama')->values();
        $kegiatanTambahan = $targets->filter(fn($t) => $t->jenis === 'tambahan')->values();

        $kepatuhans = CkpKepatuhan::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->with('masterKepatuhan')
            ->get();

        // Inisialisasi kepatuhan default jika belum pernah dibuat
        if ($kepatuhans->isEmpty()) {
            CkpKepatuhan::ensureDefaultsForUser($user->id, (int) $bulan, (int) $tahun);
            $kepatuhans = CkpKepatuhan::where('user_id', $user->id)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->with('masterKepatuhan')
                ->get();
        }

        $penilaian = CkpPenilaian::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->first();

        $isRealisasiDisetujui = ($penilaian && $penilaian->status_realisasi === 'disetujui');

        // Hitung Komponen Skor BPS
        $persenKuantitasList = [];
        $kualitasList = [];
        $totalAkTarget = 0.0;
        $totalAkRealisasi = 0.0;

        foreach ($targets as $t) {
            $tQty = (float) $t->target_kuantitas;
            $rQty = (float) ($t->realisasi?->realisasi_kuantitas ?? 0.0);
            $kual = (float) ($t->realisasi?->kualitas ?? 0.0);

            if ($tQty > 0) {
                $persenKuantitasList[] = min(100.0, ($rQty / $tQty) * 100);
            }
            if ($t->realisasi) {
                $kualitasList[] = $kual;
            }

            $akTarget = (float) $t->angka_kredit;
            if ($akTarget <= 0 && $t->masterKegiatan) {
                $akTarget = $t->masterKegiatan->getAngkaKreditForJenjang($user->jabatanFungsional?->kode);
            }
            $totalAkTarget += $akTarget;

            if ($t->realisasi) {
                $akRiil = $t->realisasi->angka_kredit_riil !== null
                    ? (float) $t->realisasi->angka_kredit_riil
                    : ($tQty > 0 ? round(($rQty / $tQty) * $akTarget, 4) : 0.0);
                $totalAkRealisasi += $akRiil;
            }
        }

        $avgKuantitas = count($persenKuantitasList) > 0 ? (array_sum($persenKuantitasList) / count($persenKuantitasList)) : 0.0;
        $avgKualitas = $penilaian ? (float)$penilaian->rata_kualitas : (count($kualitasList) > 0 ? (array_sum($kualitasList) / count($kualitasList)) : 100.0);

        // Beban Kerja (AK) (Maksimal 20 Poin) berdasarkan interval per Jabatan Fungsional
        $bebanKerjaInfo = MasterBebanKerja::describeMatch((float) $totalAkRealisasi, $user->jabatan_fungsional_id);
        $bebanKerjaPoin = $bebanKerjaInfo['poin'];

        // Kepatuhan (poin 0 - 100)
        $kepatuhanScore = 100.0;
        if ($kepatuhans->isNotEmpty()) {
            $totalPersenKepatuhan = 0.0;
            foreach ($kepatuhans as $kep) {
                $tKep = (float) $kep->target;
                $rKep = (float) $kep->realisasi;
                $totalPersenKepatuhan += ($tKep > 0 ? min(100.0, ($rKep / $tKep) * 100) : 100.0);
            }
            $kepatuhanScore = $totalPersenKepatuhan / $kepatuhans->count();
        }

        // Skor Akhir CKP Sesuai Formula Resmi BPS:
        // Kuantitas 35% + Kualitas 35% + Beban Kerja 20% + Kepatuhan 10%
        $skorKuantitas = 0.35 * $avgKuantitas;
        $skorKualitas = 0.35 * $avgKualitas;
        $skorBebanKerja = (float) $bebanKerjaPoin; // (max 20 poin)
        $skorKepatuhan = 0.10 * $kepatuhanScore;
        $totalCkpScore = round($skorKuantitas + $skorKualitas + $skorBebanKerja + $skorKepatuhan, 2);

        // Sinkronisasi otomatis ke model penilaian jika telah disetujui atasan
        if ($isRealisasiDisetujui && $penilaian) {
            if (abs((float)$penilaian->capaian_kinerja - $totalCkpScore) > 0.001 || (float)$penilaian->capaian_kepatuhan != round($kepatuhanScore, 2) || (float)$penilaian->total_angka_kredit != round($totalAkRealisasi, 4)) {
                $penilaian->update([
                    'capaian_kinerja' => $totalCkpScore,
                    'capaian_kepatuhan' => round($kepatuhanScore, 2),
                    'total_angka_kredit' => $totalAkRealisasi,
                ]);
            }
        }

        $penilaiDisplay = CkpTarget::getPenilaiDisplayData($user, $bulan, $tahun);
        $assessors = $penilaiDisplay['assessors'];
        $ttdPenilai = $penilaiDisplay['ttd_penilai'];
        $penilai = $ttdPenilai ?: $this->resolvePenilai($user, $penilaian);
        $bulanNames = $this->bulanNames;

        return view('ckp.cetak.ckp', compact(
            'user',
            'penilai',
            'assessors',
            'ttdPenilai',
            'kegiatanUtama',
            'kegiatanTambahan',
            'kepatuhans',
            'penilaian',
            'bulan',
            'tahun',
            'bulanNames',
            'isRealisasiDisetujui',
            'avgKuantitas',
            'avgKualitas',
            'totalAkTarget',
            'totalAkRealisasi',
            'bebanKerjaPoin',
            'bebanKerjaInfo',
            'skorBebanKerja',
            'kepatuhanScore',
            'skorKuantitas',
            'skorKualitas',
            'skorKepatuhan',
            'totalCkpScore'
        ));
    }

    /**
     * 4. Cetak Formulir Sasaran Kinerja Pegawai (SKP) Tahunan Standar BPS
     */
    public function cetakSkp(User $user, $tahun)
    {
        $tahun = (int) $tahun;
        $currentUser = auth()->user();

        // Sebelum staf mengajukan, atasan tidak dapat mencetak dokumen SKP
        if ($currentUser && $currentUser->id !== $user->id && !$currentUser->isAdmin()) {
            $hasSubmitted = SkpTahunan::where('user_id', $user->id)
                ->where('tahun', $tahun)
                ->whereIn('status', ['diajukan', 'disetujui'])
                ->exists();
            if (!$hasSubmitted) {
                return back()->with('error', 'SKP pegawai belum diajukan ke atasan.');
            }
        }

        $user->load(['pegawai.jabatanFungsional', 'pegawai.golongan', 'golongan', 'jabatanFungsional']);

        $skps = SkpTahunan::where('user_id', $user->id)
            ->where('tahun', $tahun)
            ->with('masterKegiatan')
            ->get();

        $sumAk = (float) $skps->sum(fn($s) => $s->angka_kredit * $s->target_kuantitas);
        $penilai = $this->resolvePenilai($user);

        return view('skp.cetak', compact(
            'user',
            'penilai',
            'skps',
            'tahun',
            'sumAk'
        ));
    }

    /**
     * 5. Cetak Formulir Penilaian Prestasi Kerja (PPK) Tahunan Standar BPS
     */
    public function cetakPpk(User $user, $tahun)
    {
        $currentUser = auth()->user();
        if ($currentUser) {
            if ($currentUser->isKasi() && !$currentUser->canApproveOrEvaluate($user) && $currentUser->id !== $user->id) {
                abort(403, 'Akses ditolak. Anda hanya berhak mencetak PPK pegawai yang ada di tim kerja Anda.');
            }
            if ($currentUser->isStaf() && $currentUser->id !== $user->id) {
                abort(403, 'Akses ditolak. Pegawai hanya berhak mencetak PPK milik Anda sendiri.');
            }
        }

        $tahun = (int) $tahun;

        $user->load(['pegawai.jabatanFungsional', 'pegawai.golongan', 'golongan', 'jabatanFungsional']);

        // Ambil SKP tahunan
        $skps = SkpTahunan::with('masterKegiatan')
            ->where('user_id', $user->id)
            ->where('tahun', $tahun)
            ->get();

        // Ambil realisasi CKP approved pada tahun tersebut
        $realisasis = CkpRealisasi::with('target')
            ->where('user_id', $user->id)
            ->where('tahun', $tahun)
            ->where(function ($q) {
                $q->where('status', 'disetujui')->orWhere('status', '1');
            })
            ->get();

        // Kelompokkan realisasi
        $realisasiByMaster = [];
        $realisasiByUraian = [];

        foreach ($realisasis as $r) {
            $t = $r->target;
            if (!$t) continue;

            if ($t->master_kegiatan_id) {
                $mid = $t->master_kegiatan_id;
                if (!isset($realisasiByMaster[$mid])) {
                    $realisasiByMaster[$mid] = ['kuantitas' => 0.0, 'kualitas_sum' => 0.0, 'count' => 0, 'target' => $t];
                }
                $realisasiByMaster[$mid]['kuantitas'] += (float) $r->realisasi_kuantitas;
                $realisasiByMaster[$mid]['kualitas_sum'] += (float) $r->kualitas;
                $realisasiByMaster[$mid]['count']++;
            } else {
                $key = trim(mb_strtolower($t->uraian_kegiatan));
                if (!isset($realisasiByUraian[$key])) {
                    $realisasiByUraian[$key] = ['kuantitas' => 0.0, 'kualitas_sum' => 0.0, 'count' => 0, 'target' => $t];
                }
                $realisasiByUraian[$key]['kuantitas'] += (float) $r->realisasi_kuantitas;
                $realisasiByUraian[$key]['kualitas_sum'] += (float) $r->kualitas;
                $realisasiByUraian[$key]['count']++;
            }
        }

        $ppkItems = [];
        $matchedMasterIds = [];
        $matchedUraianKeys = [];

        foreach ($skps as $s) {
            $realData = null;
            if ($s->master_kegiatan_id && isset($realisasiByMaster[$s->master_kegiatan_id])) {
                $realData = $realisasiByMaster[$s->master_kegiatan_id];
                $matchedMasterIds[] = $s->master_kegiatan_id;
            } else {
                $key = trim(mb_strtolower($s->kegiatan_tugas_jabatan));
                if (isset($realisasiByUraian[$key])) {
                    $realData = $realisasiByUraian[$key];
                    $matchedUraianKeys[] = $key;
                }
            }

            $tKuantitas = (float) $s->target_kuantitas ?: 1.0;
            $tKualitas = (float) $s->target_kualitas ?: 100.0;
            $rKuantitas = $realData ? (float) $realData['kuantitas'] : 0.0;
            $rKualitas = ($realData && $realData['count'] > 0) ? (float) ($realData['kualitas_sum'] / $realData['count']) : 0.0;

            $capaianKuan = $tKuantitas > 0 ? ($rKuantitas / $tKuantitas) * 100 : 0;
            $capaianKual = $tKualitas > 0 ? ($rKualitas / $tKualitas) * 100 : 0;
            $nilaiCapaian = ($rKuantitas > 0 || $rKualitas > 0) ? (($capaianKuan + $capaianKual) / 2) : 0;

            $ppkItems[] = [
                'uraian' => $s->kegiatan_tugas_jabatan,
                'satuan' => $s->satuan_kuantitas ?: 'Dokumen',
                'angka_kredit' => (float) $s->angka_kredit,
                'target_kuantitas' => $tKuantitas,
                'target_kualitas' => $tKualitas,
                'target_waktu' => $s->target_waktu ?: 12,
                'satuan_waktu' => $s->satuan_waktu ?: 'Bulan',
                'target_biaya' => (float) $s->target_biaya,
                'realisasi_kuantitas' => $rKuantitas,
                'realisasi_kualitas' => $rKualitas,
                'nilai_capaian' => $nilaiCapaian,
                'is_tambahan' => false,
            ];
        }

        // Tambahan CKP yang belum ada di SKP
        foreach ($realisasiByMaster as $mid => $data) {
            if (!in_array($mid, $matchedMasterIds)) {
                $t = $data['target'];
                $rk = (float) $data['kuantitas'];
                $rkual = $data['count'] > 0 ? (float) ($data['kualitas_sum'] / $data['count']) : 0.0;
                $ppkItems[] = [
                    'uraian' => $t->uraian_kegiatan,
                    'satuan' => $t->satuan ?: 'Dokumen',
                    'angka_kredit' => (float) $t->angka_kredit,
                    'target_kuantitas' => $rk,
                    'target_kualitas' => 100.0,
                    'target_waktu' => 12,
                    'satuan_waktu' => 'Bulan',
                    'target_biaya' => 0.0,
                    'realisasi_kuantitas' => $rk,
                    'realisasi_kualitas' => $rkual,
                    'nilai_capaian' => (($rk / ($rk ?: 1)) + ($rkual / 100)) / 2 * 100,
                    'is_tambahan' => true,
                ];
            }
        }

        foreach ($realisasiByUraian as $key => $data) {
            if (!in_array($key, $matchedUraianKeys)) {
                $t = $data['target'];
                $rk = (float) $data['kuantitas'];
                $rkual = $data['count'] > 0 ? (float) ($data['kualitas_sum'] / $data['count']) : 0.0;
                $ppkItems[] = [
                    'uraian' => $t->uraian_kegiatan,
                    'satuan' => $t->satuan ?: 'Dokumen',
                    'angka_kredit' => (float) $t->angka_kredit,
                    'target_kuantitas' => $rk,
                    'target_kualitas' => 100.0,
                    'target_waktu' => 12,
                    'satuan_waktu' => 'Bulan',
                    'target_biaya' => 0.0,
                    'realisasi_kuantitas' => $rk,
                    'realisasi_kualitas' => $rkual,
                    'nilai_capaian' => (($rk / ($rk ?: 1)) + ($rkual / 100)) / 2 * 100,
                    'is_tambahan' => true,
                ];
            }
        }

        $countItems = count($ppkItems);
        $sumNilaiCapaian = array_sum(array_column($ppkItems, 'nilai_capaian'));
        $nilaiSkp = $countItems > 0 ? ($sumNilaiCapaian / $countItems) : 0.0;

        // Perilaku kerja
        $perilaku = PerilakuKerja::where('user_id', $user->id)->where('tahun', $tahun)->first();
        $isPejabat = in_array($user->role, ['kasi', 'kepala']);
        $nilaiPerilaku = 0.0;
        if ($perilaku) {
            $sumP = (float) $perilaku->orientasi_pelayanan +
                    (float) $perilaku->integritas +
                    (float) $perilaku->komitmen +
                    (float) $perilaku->disiplin +
                    (float) $perilaku->kerjasama;

            if ($isPejabat && !is_null($perilaku->kepemimpinan)) {
                $sumP += (float) $perilaku->kepemimpinan;
                $nilaiPerilaku = $sumP / 6.0;
            } else {
                $nilaiPerilaku = $sumP / 5.0;
            }
        }

        $totalPpk = (0.60 * $nilaiSkp) + (0.40 * $nilaiPerilaku);

        $sebutanPpk = match (true) {
            $totalPpk >= 91.0 => 'Sangat Baik',
            $totalPpk > 75.0 => 'Baik',
            $totalPpk > 60.0 => 'Cukup',
            $totalPpk > 50.0 => 'Sedang',
            default => $totalPpk > 0 ? 'Buruk' : 'Belum Dinilai',
        };

        $sebutanSkp = match (true) {
            $nilaiSkp >= 91.0 => 'Sangat Baik',
            $nilaiSkp > 75.0 => 'Baik',
            $nilaiSkp > 60.0 => 'Cukup',
            $nilaiSkp > 50.0 => 'Sedang',
            default => $nilaiSkp > 0 ? 'Buruk' : 'Belum Dinilai',
        };

        $penilai = $this->resolvePenilai($user);
        $atasanPenilai = $this->resolveAtasanPenilai($penilai);

        return view('ppk.cetak', compact(
            'user',
            'penilai',
            'atasanPenilai',
            'ppkItems',
            'perilaku',
            'tahun',
            'nilaiSkp',
            'nilaiPerilaku',
            'totalPpk',
            'sebutanPpk',
            'sebutanSkp',
            'isPejabat'
        ));
    }

    /**
     * 6. Cetak Rekapitulasi CKP 12 Bulan Seluruh Pegawai Satker
     */
    public function cetakRekap($tahun)
    {
        $tahun = (int) $tahun;

        $users = User::whereHas('pegawai')
            ->with(['pegawai.unitKerja', 'pegawai.golongan', 'pegawai.jabatanFungsional'])
            ->orderBy('name', 'asc')
            ->get();

        $ckpController = app(CkpController::class);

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
                // Gunakan reflection untuk panggil calculateCkpScore private
                $method = new \ReflectionMethod(CkpController::class, 'calculateCkpScore');
                $method->setAccessible(true);
                $score = $method->invoke($ckpController, $u, $m, $tahun);

                $rekapMatrix[$u->id]['scores'][$m] = $score;
                if ($score > 0) {
                    $totalTahun += $score;
                    $bulanCount++;
                }
            }

            $rekapMatrix[$u->id]['rata_tahunan'] = $bulanCount > 0 ? round($totalTahun / $bulanCount, 2) : 0.0;
        }

        $kepala = User::where('role', 'kepala')->first() ?: User::first();

        return view('ckp.cetak.rekap', compact(
            'users',
            'rekapMatrix',
            'tahun',
            'kepala'
        ));
    }

    /**
     * Helper: Resolve Pejabat Penilai
     */
    private function resolvePenilai(User $user, ?CkpPenilaian $penilaian = null): ?User
    {
        if ($penilaian && $penilaian->penilai_id) {
            $p = User::with(['pegawai.golongan', 'golongan'])->find($penilaian->penilai_id);
            if ($p) return $p;
        }

        if ($user->role === 'kepala') {
            return $user;
        }

        if ($user->role === 'kasi') {
            return User::where('role', 'kepala')->first() ?: $user;
        }

        // Anggota Tim: cari ketua tim dari tim kerja (pivot multi-tim atau legacy tim_kerja)
        if ($user->pegawai) {
            $primaryTeam = $user->pegawai->timKerjas()->whereNotNull('ketua_id')->first();
            if ($primaryTeam && $primaryTeam->ketua_id) {
                $ketua = User::with(['pegawai.golongan', 'golongan'])->find($primaryTeam->ketua_id);
                if ($ketua && $ketua->id !== $user->id) return $ketua;
            }
        }

        if ($user->tim_kerja) {
            $tim = TimKerja::where('nama_tim', $user->tim_kerja)->first();
            if ($tim && $tim->ketua_id) {
                $ketua = User::with(['pegawai.golongan', 'golongan'])->find($tim->ketua_id);
                if ($ketua && $ketua->id !== $user->id) return $ketua;
            }
        }

        return User::where('role', 'kasi')->first() 
            ?: User::where('role', 'kepala')->first();
    }

    /**
     * Helper: Resolve Atasan Pejabat Penilai (Kepala BPS)
     */
    private function resolveAtasanPenilai(?User $penilai): ?User
    {
        return User::where('role', 'kepala')->first() ?: $penilai;
    }
}

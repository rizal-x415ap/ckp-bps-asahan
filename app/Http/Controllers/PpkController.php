<?php

namespace App\Http\Controllers;

use App\Models\CkpRealisasi;
use App\Models\CkpTarget;
use App\Models\PerilakuKerja;
use App\Models\SkpTahunan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PpkController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $tahun = (int) $request->input('tahun', date('Y'));

        // Query daftar user yang dapat dipilih untuk dinilai di PPK
        if ($user->isAdmin() || $user->isKepala()) {
            $allUsers = User::whereHas('pegawai')
                ->where('role', '!=', 'admin')
                ->orderBy('name', 'asc')
                ->get();
        } elseif ($user->isKasi()) {
            // Role Kasi HANYA menilai pegawai yang ada di tim kerjanya saja
            $allUsers = User::subordinatesFor($user)
                ->orderBy('name', 'asc')
                ->get();
        } else {
            // Staf hanya melihat PPK miliknya sendiri
            $allUsers = collect([$user]);
        }

        if ($allUsers->isEmpty()) {
            $allUsers = collect([$user]);
        }

        // Tentukan targetUser
        if ($request->has('user_id')) {
            $selectedUserId = (int) $request->input('user_id');
            $candidateUser = User::with(['pegawai.jabatanFungsional', 'pegawai.golongan'])->find($selectedUserId);

            // Validasi hak akses: jika Kasi, pastikan pegawai tersebut adalah anggota timnya
            if ($user->isKasi()) {
                if (!$candidateUser || !$user->canApproveOrEvaluate($candidateUser)) {
                    abort(403, 'Akses ditolak. Anda hanya berhak menilai PPK pegawai yang ada di tim kerja Anda.');
                }
            } elseif ($user->isStaf()) {
                if ($candidateUser && $candidateUser->id !== $user->id) {
                    abort(403, 'Akses ditolak. Pegawai hanya dapat melihat PPK miliknya sendiri.');
                }
            }
            $targetUser = $candidateUser ?? $allUsers->first();
        } else {
            // Default targetUser jika tidak ada query param
            if ($user->isAdmin() || $user->isKepala() || $user->isKasi()) {
                $targetUser = $allUsers->first() ?? $user;
            } else {
                $targetUser = $user;
            }
        }

        // 1. Ambil SKP tahunan
        $skps = SkpTahunan::with('masterKegiatan')
            ->where('user_id', $targetUser->id)
            ->where('tahun', $tahun)
            ->get();

        // 2. Ambil realisasi CKP bulanan yang sudah disetujui pada tahun tersebut
        $realisasis = CkpRealisasi::with('target')
            ->where('user_id', $targetUser->id)
            ->where('tahun', $tahun)
            ->where(function ($q) {
                $q->where('status', 'disetujui')
                  ->orWhere('status', '1');
            })
            ->get();

        // Kelompokkan realisasi berdasarkan master_kegiatan_id atau uraian_kegiatan
        $realisasiByMaster = [];
        $realisasiByUraian = [];

        foreach ($realisasis as $r) {
            $t = $r->target;
            if (!$t) continue;

            if ($t->master_kegiatan_id) {
                $mid = $t->master_kegiatan_id;
                if (!isset($realisasiByMaster[$mid])) {
                    $realisasiByMaster[$mid] = [
                        'kuantitas' => 0.0,
                        'kualitas_sum' => 0.0,
                        'count' => 0,
                        'target' => $t
                    ];
                }
                $realisasiByMaster[$mid]['kuantitas'] += (float) $r->realisasi_kuantitas;
                $realisasiByMaster[$mid]['kualitas_sum'] += (float) $r->kualitas;
                $realisasiByMaster[$mid]['count']++;
            } else {
                $key = trim(mb_strtolower($t->uraian_kegiatan));
                if (!isset($realisasiByUraian[$key])) {
                    $realisasiByUraian[$key] = [
                        'kuantitas' => 0.0,
                        'kualitas_sum' => 0.0,
                        'count' => 0,
                        'target' => $t
                    ];
                }
                $realisasiByUraian[$key]['kuantitas'] += (float) $r->realisasi_kuantitas;
                $realisasiByUraian[$key]['kualitas_sum'] += (float) $r->kualitas;
                $realisasiByUraian[$key]['count']++;
            }
        }

        // 3. Bangun daftar evaluasi item SKP (Target vs Realisasi sesuai rumus ckp1207)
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

            $targetKuantitas = (float) $s->target_kuantitas ?: 1.0;
            $targetKualitas = (float) $s->target_kualitas ?: 100.0;
            $realKuantitas = $realData ? (float) $realData['kuantitas'] : 0.0;
            $realKualitas = ($realData && $realData['count'] > 0) ? (float) ($realData['kualitas_sum'] / $realData['count']) : 0.0;

            // Rumus ckp1207: ((real_kuan/tar_kuan) + (real_kual/tar_kual)) / 2 * 100
            $capaianKuantitas = $targetKuantitas > 0 ? ($realKuantitas / $targetKuantitas) * 100 : 0;
            $capaianKualitas = $targetKualitas > 0 ? ($realKualitas / $targetKualitas) * 100 : 0;
            $nilaiCapaian = ($realKuantitas > 0 || $realKualitas > 0) ? (($capaianKuantitas + $capaianKualitas) / 2) : 0;

            $ppkItems[] = [
                'uraian' => $s->kegiatan_tugas_jabatan,
                'satuan' => $s->satuan_kuantitas ?: 'Dokumen',
                'angka_kredit' => (float) $s->angka_kredit,
                'target_kuantitas' => $targetKuantitas,
                'target_kualitas' => $targetKualitas,
                'target_waktu' => $s->target_waktu ?: 12,
                'satuan_waktu' => $s->satuan_waktu ?: 'Bulan',
                'target_biaya' => (float) $s->target_biaya,
                'realisasi_kuantitas' => $realKuantitas,
                'realisasi_kualitas' => $realKualitas,
                'nilai_capaian' => $nilaiCapaian,
                'is_tambahan' => false,
            ];
        }

        // Tambahkan kegiatan CKP tambahan yang belum tercatat di SKP awal (seperti UNION query di ckp1207)
        foreach ($realisasiByMaster as $mid => $data) {
            if (!in_array($mid, $matchedMasterIds)) {
                $t = $data['target'];
                $rk = (float) $data['kuantitas'];
                $rkual = $data['count'] > 0 ? (float) ($data['kualitas_sum'] / $data['count']) : 0.0;
                $nilaiCapaian = (($rk / ($rk ?: 1)) + ($rkual / 100)) / 2 * 100;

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
                    'nilai_capaian' => $nilaiCapaian,
                    'is_tambahan' => true,
                ];
            }
        }

        foreach ($realisasiByUraian as $key => $data) {
            if (!in_array($key, $matchedUraianKeys)) {
                $t = $data['target'];
                $rk = (float) $data['kuantitas'];
                $rkual = $data['count'] > 0 ? (float) ($data['kualitas_sum'] / $data['count']) : 0.0;
                $nilaiCapaian = (($rk / ($rk ?: 1)) + ($rkual / 100)) / 2 * 100;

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
                    'nilai_capaian' => $nilaiCapaian,
                    'is_tambahan' => true,
                ];
            }
        }

        // Hitung Nilai Rata-rata Capaian SKP
        $countItems = count($ppkItems);
        $sumNilaiCapaian = array_sum(array_column($ppkItems, 'nilai_capaian'));
        $nilaiSkp = $countItems > 0 ? ($sumNilaiCapaian / $countItems) : 0.0;

        // 4. Ambil penilaian perilaku kerja
        $perilaku = PerilakuKerja::where('user_id', $targetUser->id)
            ->where('tahun', $tahun)
            ->first();

        // Kalkulasi Rata-rata Perilaku Kerja (ckp1207: jika lvl 3 (Kasi/Kepala) bagi 6, selain itu bagi 5)
        $isPejabat = in_array($targetUser->role, ['kasi', 'kepala']);
        $nilaiPerilaku = 0.0;
        if ($perilaku) {
            $sumPerilaku = (float) $perilaku->orientasi_pelayanan +
                           (float) $perilaku->integritas +
                           (float) $perilaku->komitmen +
                           (float) $perilaku->disiplin +
                           (float) $perilaku->kerjasama;

            if ($isPejabat && !is_null($perilaku->kepemimpinan)) {
                $sumPerilaku += (float) $perilaku->kepemimpinan;
                $nilaiPerilaku = $sumPerilaku / 6.0;
            } else {
                $nilaiPerilaku = $sumPerilaku / 5.0;
            }
        }

        // 5. Integrasi Nilai Prestasi Kerja (PPK): SKP 60% + Perilaku 40%
        $totalPpk = (0.60 * $nilaiSkp) + (0.40 * $nilaiPerilaku);

        // Kategori Sebutan PPK Sesuai ckp1207:
        // <= 50: Buruk, 51-60: Sedang, 61-75: Cukup, 76-90.99: Baik, >= 91: Sangat Baik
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

        $arrayTahun = range(2017, max(2030, (int)date('Y') + 1));

        return view('ppk.index', compact(
            'targetUser',
            'tahun',
            'skps',
            'perilaku',
            'allUsers',
            'arrayTahun',
            'ppkItems',
            'nilaiSkp',
            'nilaiPerilaku',
            'totalPpk',
            'sebutanPpk',
            'sebutanSkp',
            'isPejabat'
        ));
    }
}

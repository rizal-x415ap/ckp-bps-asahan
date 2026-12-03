<?php

namespace App\Http\Controllers;

use App\Models\CkpKepatuhan;
use App\Models\CkpPenilaian;
use App\Models\CkpRealisasi;
use App\Models\CkpTarget;
use App\Models\MasterKegiatan;
use App\Models\MasterKepatuhan;
use App\Models\Pegawai;
use App\Models\SkpTahunan;
use App\Models\TimKerja;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $bulan = (int) $request->input('bulan', date('n'));
        $tahun = (int) $request->input('tahun', date('Y'));

        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $arrayTahun = range(2017, max(2030, (int)date('Y') + 1));

        // 1. Kinerja Pribadi Pegawai yang Login (Dipakai oleh Staf, KSK, Kasi, dan Kepala)
        $myTargets = CkpTarget::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->with(['realisasi', 'masterKegiatan'])
            ->get();

        $myTargetCount = $myTargets->count();
        $myRealisasiCount = $myTargets->filter(fn($t) => $t->realisasi !== null)->count();
        $myAkTotal = (float) $myTargets->sum('angka_kredit');
        $myAkRiilTotal = (float) $myTargets->sum(function ($t) {
            return $t->realisasi ? (float) $t->realisasi->angka_kredit_riil : 0.0;
        });

        // Status Penilaian CKP pribadi bulan ini
        $penilaian = CkpPenilaian::where('user_id', $user->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->first();

        // 2. Data Spesifik Berdasarkan Role
        $extraData = [];

        if ($user->isAdmin()) {
            // ADMIN DATA
            $extraData['totalPegawai'] = Pegawai::count();
            $extraData['totalPns'] = Pegawai::where('status_pegawai', 'PNS')->count();
            $extraData['totalPppk'] = Pegawai::where('status_pegawai', 'PPPK')->count();
            $extraData['totalFungsional'] = Pegawai::where('status_fungsional', true)->count();
            $extraData['totalKegiatan'] = MasterKegiatan::count();
            $extraData['totalMasterKepatuhan'] = MasterKepatuhan::count();

            // Status Pengajuan Satker Bulan Ini
            $extraData['pegawaiTargetCount'] = CkpTarget::where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->distinct('user_id')
                ->count('user_id');

            $extraData['pegawaiRealisasiCount'] = CkpPenilaian::where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->whereIn('status_realisasi', ['diajukan', 'disetujui'])
                ->count();

            $extraData['ckpDisetujuiCount'] = CkpPenilaian::where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->where('status_realisasi', 'disetujui')
                ->count();

            // Ringkasan status seluruh pegawai
            $allUsers = User::whereHas('pegawai')
                ->with(['unitKerja', 'golongan'])
                ->orderBy('name')
                ->get();

            $allPenilaians = CkpPenilaian::where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->get()
                ->keyBy('user_id');

            $allTargetCounts = CkpTarget::where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->selectRaw('user_id, count(*) as count, sum(angka_kredit) as total_ak')
                ->groupBy('user_id')
                ->get()
                ->keyBy('user_id');

            $extraData['allUsers'] = $allUsers;
            $extraData['allPenilaians'] = $allPenilaians;
            $extraData['allTargetCounts'] = $allTargetCounts;

        } elseif ($user->isKepala()) {
            // KEPALA BPS DATA
            $extraData['totalPegawai'] = Pegawai::count();
            $extraData['totalPns'] = Pegawai::where('status_pegawai', 'PNS')->count();
            $extraData['totalPppk'] = Pegawai::where('status_pegawai', 'PPPK')->count();

            // Persetujuan Menunggu Review Kepala
            $extraData['pendingTargetApprovals'] = CkpTarget::where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->where('status', 'diajukan')
                ->count();

            $extraData['pendingRealisasiApprovals'] = CkpPenilaian::where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->where('status_realisasi', 'diajukan')
                ->whereHas('user.ckpTargets', function ($q) use ($bulan, $tahun) {
                    $q->where('bulan', $bulan)->where('tahun', $tahun);
                })
                ->count();

            // Persetujuan Menunggu Review Kepala (SKP Tahunan)
            $pendingSkpUserIds = SkpTahunan::where('tahun', $tahun)
                ->where('status', 'diajukan')
                ->where('user_id', '!=', $user->id)
                ->distinct()
                ->pluck('user_id');

            $extraData['pendingSkpCount'] = $pendingSkpUserIds->count();
            $extraData['pendingSkpUsers'] = User::whereIn('id', $pendingSkpUserIds)->get();
            $extraData['pendingSkpFirstUserId'] = $pendingSkpUserIds->first();

            // Rata-rata Nilai CKP Satker
            $avgCkp = CkpPenilaian::where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->where('status_realisasi', 'disetujui')
                ->avg('capaian_kinerja');
            $extraData['avgCkpSatker'] = $avgCkp ? round($avgCkp, 2) : 0.0;

            // Pengajuan Menunggu Persetujuan Kepala (Daftar Pegawai)
            $extraData['pendingSubmissions'] = CkpPenilaian::where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->where(function ($q) {
                    $q->where('status_target', 'diajukan')
                      ->orWhere('status_realisasi', 'diajukan');
                })
                ->with('user')
                ->limit(10)
                ->get();

            // Ringkasan per Tim Kerja (menggunakan relasi multi-tim pegawai_tim_kerja)
            $activeTeams = TimKerja::active()
                ->with(['anggota'])
                ->orderBy('urutan', 'asc')
                ->orderBy('nama_tim', 'asc')
                ->get();

            $timKerjaOverview = [];
            foreach ($activeTeams as $tk) {
                $memberIds = $tk->anggota->pluck('user_id')->filter()->unique()->values();
                $memberCount = $memberIds->count();
                $targetSubmitted = $memberCount > 0 ? CkpTarget::whereIn('user_id', $memberIds)
                    ->where('bulan', $bulan)
                    ->where('tahun', $tahun)
                    ->distinct('user_id')
                    ->count('user_id') : 0;
                $realisasiApproved = $memberCount > 0 ? CkpPenilaian::whereIn('user_id', $memberIds)
                    ->where('bulan', $bulan)
                    ->where('tahun', $tahun)
                    ->where('status_realisasi', 'disetujui')
                    ->count() : 0;

                $timKerjaOverview[] = [
                    'nama' => $tk->nama_tim,
                    'singkatan' => $tk->singkatan,
                    'total' => $memberCount,
                    'target_submitted' => $targetSubmitted,
                    'realisasi_approved' => $realisasiApproved,
                ];
            }
            $extraData['timKerjaOverview'] = $timKerjaOverview;

        } elseif ($user->isKasi()) {
            // KASI / KASUBBAG DATA
            // Cari staf di tim kerja yang dikelola
            $myTeamMembers = User::subordinatesFor($user)->get();
            $myTeamIds = $myTeamMembers->pluck('id');

            // Pengajuan menunggu persetujuan Kasi
            $extraData['teamCount'] = $myTeamMembers->count();
            $extraData['teamPendingTargets'] = CkpTarget::whereIn('user_id', $myTeamIds)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->where('status', 'diajukan')
                ->count();

            $extraData['teamPendingRealisasis'] = CkpPenilaian::whereIn('user_id', $myTeamIds)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->where('status_realisasi', 'diajukan')
                ->whereHas('user.ckpTargets', function ($q) use ($bulan, $tahun) {
                    $q->where('bulan', $bulan)->where('tahun', $tahun);
                })
                ->count();

            // Persetujuan Menunggu Review Kasi (SKP Tahunan Staf Tim)
            $teamPendingSkpUserIds = SkpTahunan::whereIn('user_id', $myTeamIds)
                ->where('tahun', $tahun)
                ->where('status', 'diajukan')
                ->distinct()
                ->pluck('user_id');

            $extraData['teamPendingSkpCount'] = $teamPendingSkpUserIds->count();
            $extraData['teamPendingSkpUsers'] = User::whereIn('id', $teamPendingSkpUserIds)->get();
            $extraData['teamPendingSkpFirstUserId'] = $teamPendingSkpUserIds->first();

            // Status Kepatuhan Staf Tim
            $extraData['teamKepatuhanDone'] = CkpKepatuhan::whereIn('user_id', $myTeamIds)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->distinct('user_id')
                ->count('user_id');

            // Status pengajuan masing-masing staf tim
            $teamPenilaians = CkpPenilaian::whereIn('user_id', $myTeamIds)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->get()
                ->keyBy('user_id');

            $teamTargetCounts = CkpTarget::whereIn('user_id', $myTeamIds)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->selectRaw('user_id, count(*) as count, sum(angka_kredit) as total_ak')
                ->groupBy('user_id')
                ->get()
                ->keyBy('user_id');

            $extraData['myTeamMembers'] = $myTeamMembers;
            $extraData['teamPenilaians'] = $teamPenilaians;
            $extraData['teamTargetCounts'] = $teamTargetCounts;

        } elseif ($user->isKsk()) {
            // KSK (Koordinator Statistik Kecamatan)
            $extraData['kecamatanName'] = $user->jabatan ?: 'Wilayah Kecamatan';
            $extraData['kegiatanLapanganCount'] = $myTargetCount;
            $extraData['realisasiLapanganCount'] = $myRealisasiCount;
            $extraData['persenSelesai'] = $myTargetCount > 0 
                ? min(100, round(($myRealisasiCount / $myTargetCount) * 100)) 
                : 0;
        }

        return view('dashboard', array_merge([
            'user' => $user,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'bulanNames' => $bulanNames,
            'arrayTahun' => $arrayTahun,
            'myTargets' => $myTargets,
            'myTargetCount' => $myTargetCount,
            'myRealisasiCount' => $myRealisasiCount,
            'myAkTotal' => $myAkTotal,
            'myAkRiilTotal' => $myAkRiilTotal,
            'penilaian' => $penilaian,
        ], $extraData));
    }
}

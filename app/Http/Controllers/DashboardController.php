<?php

namespace App\Http\Controllers;

use App\Models\CkpKepatuhan;
use App\Models\CkpPenilaian;
use App\Models\CkpRealisasi;
use App\Models\CkpTarget;
use App\Models\MasterBebanKerja;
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

        return view('dashboard', self::buildDashboardData($user, $bulan, $tahun));
    }

    public static function buildDashboardData(User $user, int $bulan, int $tahun): array
    {

        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $arrayTahun = CkpTarget::getAvailableYears();

        // 1. Kinerja Pribadi Pegawai yang Login (Dipakai oleh Anggota Tim, Ketua Tim, dan Kepala)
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
            // KEPALA BPS DATA (Executive Dashboard)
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

            // Data Pegawai & Penilaian Bulan Terpilih (1x query hemat N+1)
            $allPegawaiUsers = User::whereHas('pegawai')
                ->with('pegawai')
                ->orderBy('name')
                ->get();

            $penilaiansBulan = CkpPenilaian::where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->get()
                ->keyBy('user_id');

            $targetCountsBulan = CkpTarget::where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->selectRaw('user_id, count(*) as total')
                ->groupBy('user_id')
                ->pluck('total', 'user_id');

            $approvedBulan = $penilaiansBulan->where('status_realisasi', 'disetujui');
            $avgCkpSatker = $approvedBulan->count() > 0 ? round((float) $approvedBulan->avg('capaian_kinerja'), 2) : 0.0;
            $avgKualitasSatker = $approvedBulan->count() > 0 ? round((float) $approvedBulan->avg('rata_kualitas'), 2) : 0.0;
            $avgKepatuhanSatker = $approvedBulan->count() > 0 ? round((float) $approvedBulan->avg('capaian_kepatuhan'), 2) : 0.0;

            // Perbandingan dengan bulan sebelumnya
            $prevBulan = $bulan === 1 ? 12 : $bulan - 1;
            $prevTahun = $bulan === 1 ? $tahun - 1 : $tahun;
            $prevAvgCkp = CkpPenilaian::where('bulan', $prevBulan)
                ->where('tahun', $prevTahun)
                ->where('status_realisasi', 'disetujui')
                ->avg('capaian_kinerja');

            $extraData['avgCkpSatker'] = $avgCkpSatker;
            $extraData['avgKualitasSatker'] = $avgKualitasSatker;
            $extraData['avgKepatuhanSatker'] = $avgKepatuhanSatker;
            $extraData['ckpDelta'] = ($avgCkpSatker > 0 && $prevAvgCkp !== null)
                ? round($avgCkpSatker - (float) $prevAvgCkp, 2)
                : null;
            $extraData['prevBulanLabel'] = $bulanNames[$prevBulan] . ' ' . $prevTahun;

            // Distribusi Status Pelaporan CKP Seluruh Pegawai Bulan Ini
            $statusDistribution = [
                'disetujui' => 0,
                'diajukan' => 0,
                'draft' => 0,
                'belum_isi' => 0,
            ];
            $targetSubmittedCount = 0;
            $attentionList = [];

            foreach ($allPegawaiUsers as $pu) {
                $tCount = (int) ($targetCountsBulan[$pu->id] ?? 0);
                $pRow = $penilaiansBulan->get($pu->id);

                if ($tCount > 0) {
                    $targetSubmittedCount++;
                }

                if ($pRow && $pRow->status_realisasi === 'disetujui') {
                    $statusDistribution['disetujui']++;
                    if ((float) $pRow->capaian_kinerja < 75 || (float) $pRow->capaian_kepatuhan < 75) {
                        $attentionList[] = [
                            'user' => $pu,
                            'jabatan' => $pu->pegawai?->jabatan ?? '-',
                            'reason' => 'Capaian / Kepatuhan < 75',
                            'badge_class' => 'bg-red-100 text-red-700',
                            'priority' => 1,
                            'nilai' => (float) $pRow->capaian_kinerja,
                        ];
                    }
                } elseif ($pRow && ($pRow->status_realisasi === 'diajukan' || $pRow->status_target === 'diajukan')) {
                    $statusDistribution['diajukan']++;
                } elseif ($tCount > 0 || $pRow) {
                    $statusDistribution['draft']++;
                    $attentionList[] = [
                        'user' => $pu,
                        'jabatan' => $pu->pegawai?->jabatan ?? '-',
                        'reason' => 'Realisasi Belum Diajukan',
                        'badge_class' => 'bg-amber-100 text-amber-800',
                        'priority' => 3,
                        'nilai' => null,
                    ];
                } else {
                    $statusDistribution['belum_isi']++;
                    $attentionList[] = [
                        'user' => $pu,
                        'jabatan' => $pu->pegawai?->jabatan ?? '-',
                        'reason' => 'Belum Mengisi Target CKP-T',
                        'badge_class' => 'bg-slate-200 text-slate-700',
                        'priority' => 2,
                        'nilai' => null,
                    ];
                }
            }

            usort($attentionList, fn($a, $b) => $a['priority'] <=> $b['priority'] ?: strcmp($a['user']->name, $b['user']->name));

            $extraData['totalPegawaiUsers'] = $allPegawaiUsers->count();
            $extraData['targetSubmittedCount'] = $targetSubmittedCount;
            $extraData['realisasiApprovedCount'] = $statusDistribution['disetujui'];
            $extraData['statusDistribution'] = $statusDistribution;
            $extraData['attentionTotalCount'] = count($attentionList);
            $extraData['attentionPegawai'] = array_slice($attentionList, 0, 8);

            // Top 5 Performers (Disetujui Bulan Ini)
            $pegawaiUsersById = $allPegawaiUsers->keyBy('id');
            $extraData['topPerformers'] = $approvedBulan
                ->filter(fn($p) => $pegawaiUsersById->has($p->user_id))
                ->sortByDesc(fn($p) => sprintf('%08.2f_%08.2f', (float) $p->capaian_kinerja, (float) $p->capaian_kepatuhan))
                ->take(5)
                ->map(function ($p) use ($pegawaiUsersById) {
                    $u = $pegawaiUsersById->get($p->user_id);
                    return [
                        'user' => $u,
                        'jabatan' => $u->pegawai?->jabatan ?? '-',
                        'tim_kerja' => $u->pegawai?->tim_kerja ?? '-',
                        'capaian_kinerja' => (float) $p->capaian_kinerja,
                        'capaian_kepatuhan' => (float) $p->capaian_kepatuhan,
                        'total_angka_kredit' => (float) $p->total_angka_kredit,
                    ];
                })
                ->values();

            // Tren Kinerja Bulanan Jan-Des Tahun Terpilih
            $monthlyStats = CkpPenilaian::where('tahun', $tahun)
                ->where('status_realisasi', 'disetujui')
                ->selectRaw('bulan, AVG(capaian_kinerja) as avg_ckp, AVG(capaian_kepatuhan) as avg_kepatuhan, COUNT(*) as total_approved')
                ->groupBy('bulan')
                ->get()
                ->keyBy('bulan');

            $trendLabels = [];
            $trendCkp = [];
            $trendKepatuhan = [];
            $hasTrendData = false;

            for ($m = 1; $m <= 12; $m++) {
                $trendLabels[] = mb_substr($bulanNames[$m], 0, 3);
                $stat = $monthlyStats->get($m);
                if ($stat && (int) $stat->total_approved > 0) {
                    $hasTrendData = true;
                    $trendCkp[] = round((float) $stat->avg_ckp, 2);
                    $trendKepatuhan[] = round((float) $stat->avg_kepatuhan, 2);
                } else {
                    $trendCkp[] = null;
                    $trendKepatuhan[] = null;
                }
            }

            $extraData['trendChartData'] = [
                'hasData' => $hasTrendData,
                'labels' => $trendLabels,
                'ckp' => $trendCkp,
                'kepatuhan' => $trendKepatuhan,
            ];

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

            // Ringkasan per Tim Kerja (menggunakan relasi multi-tim pegawai_tim_kerja & data in-memory)
            $activeTeams = TimKerja::active()
                ->with(['ketua', 'anggota'])
                ->orderBy('urutan', 'asc')
                ->orderBy('nama_tim', 'asc')
                ->get();

            $timKerjaOverview = [];
            foreach ($activeTeams as $tk) {
                $memberIds = $tk->anggota->pluck('user_id')->filter()->unique()->values();
                $memberCount = $memberIds->count();
                $targetSubmitted = 0;
                $realisasiApproved = 0;
                $teamCkpScores = [];

                foreach ($memberIds as $mId) {
                    if (((int) ($targetCountsBulan[$mId] ?? 0)) > 0) {
                        $targetSubmitted++;
                    }
                    $mPenilaian = $penilaiansBulan->get($mId);
                    if ($mPenilaian && $mPenilaian->status_realisasi === 'disetujui') {
                        $realisasiApproved++;
                        $teamCkpScores[] = (float) $mPenilaian->capaian_kinerja;
                    }
                }

                $avgTeamCkp = count($teamCkpScores) > 0
                    ? round(array_sum($teamCkpScores) / count($teamCkpScores), 2)
                    : null;
                $completionPct = $memberCount > 0 ? round(($realisasiApproved / $memberCount) * 100, 1) : 0.0;

                $timKerjaOverview[] = [
                    'nama' => $tk->nama_tim,
                    'singkatan' => $tk->singkatan ?: $tk->nama_tim,
                    'ketua' => $tk->ketua?->name ?? 'Belum ditentukan',
                    'total' => $memberCount,
                    'target_submitted' => $targetSubmitted,
                    'realisasi_approved' => $realisasiApproved,
                    'avg_ckp' => $avgTeamCkp,
                    'completion_pct' => $completionPct,
                ];
            }
            $extraData['timKerjaOverview'] = $timKerjaOverview;

            // Data Chart Perbandingan Tim Kerja (urutkan berdasarkan avg_ckp tertinggi, fallback completion_pct)
            $sortedTeamsForChart = collect($timKerjaOverview)
                ->sortByDesc(fn($t) => sprintf('%08.2f_%06.1f', $t['avg_ckp'] ?? 0, $t['completion_pct']))
                ->take(12)
                ->values();

            $extraData['teamChartData'] = [
                'hasScores' => $sortedTeamsForChart->contains(fn($t) => $t['avg_ckp'] !== null),
                'labels' => $sortedTeamsForChart->pluck('singkatan')->all(),
                'avgCkp' => $sortedTeamsForChart->map(fn($t) => $t['avg_ckp'] ?? 0)->all(),
                'completionPct' => $sortedTeamsForChart->pluck('completion_pct')->all(),
            ];

        } elseif ($user->isKasi()) {
            // KASI / KASUBBAG DATA
            // Cari staf di tim kerja yang dikelola
            $myTeamMembers = User::subordinatesFor($user)->get();
            $myTeamIds = $myTeamMembers->pluck('id');

            // Pengajuan menunggu persetujuan Ketua Tim (khusus target dari Tim Kerja yang dipimpinnya)
            $extraData['teamCount'] = $myTeamMembers->count();
            $extraData['teamPendingTargets'] = CkpTarget::whereIn('user_id', $myTeamIds)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->where('status', 'diajukan')
                ->forLeaderTeams($user)
                ->count();

            $extraData['teamPendingRealisasis'] = CkpTarget::whereIn('user_id', $myTeamIds)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->forLeaderTeams($user)
                ->whereHas('realisasi', fn($rq) => $rq->where('status', 'diajukan'))
                ->distinct('user_id')
                ->count('user_id');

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
                ->forLeaderTeams($user)
                ->selectRaw('user_id, count(*) as count, sum(angka_kredit) as total_ak')
                ->groupBy('user_id')
                ->get()
                ->keyBy('user_id');

            $extraData['myTeamMembers'] = $myTeamMembers;
            $extraData['teamPenilaians'] = $teamPenilaians;
            $extraData['teamTargetCounts'] = $teamTargetCounts;

            // Realisasi terisi per anggota tim
            $extraData['teamRealisasiCounts'] = CkpTarget::whereIn('user_id', $myTeamIds)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->forLeaderTeams($user)
                ->whereHas('realisasi')
                ->selectRaw('user_id, count(*) as count')
                ->groupBy('user_id')
                ->pluck('count', 'user_id');

            // Skor kepatuhan per anggota tim
            $teamKepatuhanRows = CkpKepatuhan::whereIn('user_id', $myTeamIds)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->get()
                ->groupBy('user_id');

            $teamKepatuhanScores = [];
            foreach ($teamKepatuhanRows as $uid => $rows) {
                $persens = $rows->map(fn($r) => $r->target > 0 ? min(100.0, ($r->realisasi / $r->target) * 100) : 0.0);
                $teamKepatuhanScores[$uid] = $persens->count() > 0 ? round($persens->avg(), 1) : null;
            }
            $extraData['teamKepatuhanScores'] = $teamKepatuhanScores;

            // Distribusi status & rata-rata CKP tim
            $teamStatusDist = ['disetujui' => 0, 'diajukan' => 0, 'draft' => 0, 'belum_isi' => 0];
            $approvedTeamScores = [];
            $approvedTeamKepatuhan = [];

            foreach ($myTeamMembers as $tm) {
                $pRow = $teamPenilaians->get($tm->id);
                $tInfo = $teamTargetCounts->get($tm->id);
                $tCount = $tInfo ? (int) $tInfo->count : 0;

                if ($pRow && $pRow->status_realisasi === 'disetujui') {
                    $teamStatusDist['disetujui']++;
                    $approvedTeamScores[] = (float) $pRow->capaian_kinerja;
                    $approvedTeamKepatuhan[] = (float) $pRow->capaian_kepatuhan;
                } elseif ($pRow && ($pRow->status_realisasi === 'diajukan' || $pRow->status_target === 'diajukan')) {
                    $teamStatusDist['diajukan']++;
                } elseif ($tCount > 0 || $pRow) {
                    $teamStatusDist['draft']++;
                } else {
                    $teamStatusDist['belum_isi']++;
                }
            }

            $extraData['teamStatusDistribution'] = $teamStatusDist;
            $extraData['teamApprovedCount'] = $teamStatusDist['disetujui'];
            $extraData['teamAvgCkp'] = count($approvedTeamScores) > 0 ? round(array_sum($approvedTeamScores) / count($approvedTeamScores), 2) : null;
            $extraData['teamAvgKepatuhan'] = count($approvedTeamKepatuhan) > 0 ? round(array_sum($approvedTeamKepatuhan) / count($approvedTeamKepatuhan), 2) : null;

            // Tren 12 bulan tim (Jan-Des tahun terpilih)
            $teamMonthlyStats = $myTeamIds->isNotEmpty()
                ? CkpPenilaian::whereIn('user_id', $myTeamIds)
                    ->where('tahun', $tahun)
                    ->where('status_realisasi', 'disetujui')
                    ->selectRaw('bulan, AVG(capaian_kinerja) as avg_ckp, AVG(capaian_kepatuhan) as avg_kepatuhan, COUNT(*) as total_approved')
                    ->groupBy('bulan')
                    ->get()
                    ->keyBy('bulan')
                : collect();

            $teamTrendLabels = [];
            $teamTrendCkp = [];
            $teamTrendKepatuhan = [];
            $hasTeamTrend = false;

            for ($m = 1; $m <= 12; $m++) {
                $teamTrendLabels[] = mb_substr($bulanNames[$m], 0, 3);
                $st = $teamMonthlyStats->get($m);
                if ($st && (int) $st->total_approved > 0) {
                    $hasTeamTrend = true;
                    $teamTrendCkp[] = round((float) $st->avg_ckp, 2);
                    $teamTrendKepatuhan[] = round((float) $st->avg_kepatuhan, 2);
                } else {
                    $teamTrendCkp[] = null;
                    $teamTrendKepatuhan[] = null;
                }
            }

            $extraData['teamTrendChartData'] = [
                'hasData' => $hasTeamTrend,
                'labels' => $teamTrendLabels,
                'ckp' => $teamTrendCkp,
                'kepatuhan' => $teamTrendKepatuhan,
            ];

            // Ringkasan per tim kerja yang dipimpin Ketua Tim
            $ledTeamsList = TimKerja::active()
                ->where('ketua_id', $user->id)
                ->with('anggota')
                ->orderBy('urutan', 'asc')
                ->orderBy('nama_tim', 'asc')
                ->get();

            $ledTeamsOverview = [];
            foreach ($ledTeamsList as $lt) {
                $mIds = $lt->anggota->pluck('user_id')->filter()->unique()->values();
                $mTotal = $mIds->count();
                $mTargetDone = 0;
                $mRealApproved = 0;
                $mScores = [];

                foreach ($mIds as $mId) {
                    if ($teamTargetCounts->has($mId) && (int) $teamTargetCounts->get($mId)->count > 0) {
                        $mTargetDone++;
                    }
                    $mp = $teamPenilaians->get($mId);
                    if ($mp && $mp->status_realisasi === 'disetujui') {
                        $mRealApproved++;
                        $mScores[] = (float) $mp->capaian_kinerja;
                    }
                }

                $ledTeamsOverview[] = [
                    'nama' => $lt->nama_tim,
                    'singkatan' => $lt->singkatan ?: $lt->nama_tim,
                    'total' => $mTotal,
                    'target_submitted' => $mTargetDone,
                    'realisasi_approved' => $mRealApproved,
                    'avg_ckp' => count($mScores) > 0 ? round(array_sum($mScores) / count($mScores), 2) : null,
                ];
            }
            $extraData['ledTeamsOverview'] = $ledTeamsOverview;

        } elseif ($user->isStaf()) {
            // ANGGOTA TIM DATA
            $extraData['myTargetUtamaCount'] = $myTargets->where('jenis', 'utama')->count();
            $extraData['myTargetTambahanCount'] = $myTargets->where('jenis', 'tambahan')->count();

            $persenKuantitas = [];
            foreach ($myTargets as $mt) {
                $tQty = (float) $mt->target_kuantitas;
                $rQty = (float) ($mt->realisasi?->realisasi_kuantitas ?? 0.0);
                if ($tQty > 0 && $mt->realisasi) {
                    $persenKuantitas[] = min(100.0, ($rQty / $tQty) * 100);
                }
            }
            $myAvgKuantitas = count($persenKuantitas) > 0 ? round(array_sum($persenKuantitas) / count($persenKuantitas), 2) : 0.0;
            $extraData['myAvgKuantitas'] = $myAvgKuantitas;

            // SKP tahunan yang ditetapkan oleh Ketua Tim
            $mySkpRows = SkpTahunan::where('user_id', $user->id)
                ->where('tahun', $tahun)
                ->get();
            $extraData['mySkpCount'] = $mySkpRows->count();
            $extraData['mySkpApprovedCount'] = $mySkpRows->where('status', 'disetujui')->count();

            // Kepatuhan pribadi bulan ini
            $myKepatuhans = CkpKepatuhan::where('user_id', $user->id)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->with('masterKepatuhan')
                ->orderBy('master_kepatuhan_id')
                ->get();

            $kepatuhanPersens = $myKepatuhans->map(fn($k) => $k->target > 0 ? min(100.0, ($k->realisasi / $k->target) * 100) : 0.0);
            $myKepatuhanScore = ($penilaian && $penilaian->status_realisasi === 'disetujui')
                ? (float) $penilaian->capaian_kepatuhan
                : ($kepatuhanPersens->count() > 0 ? round($kepatuhanPersens->avg(), 2) : null);

            $extraData['myKepatuhans'] = $myKepatuhans;
            $extraData['myKepatuhanScore'] = $myKepatuhanScore;

            // Tren CKP pribadi 12 bulan
            $myMonthlyPenilaians = CkpPenilaian::where('user_id', $user->id)
                ->where('tahun', $tahun)
                ->where('status_realisasi', 'disetujui')
                ->get()
                ->keyBy('bulan');

            $myTrendLabels = [];
            $myTrendCkp = [];
            $myTrendKepatuhan = [];
            $hasMyTrend = false;

            for ($m = 1; $m <= 12; $m++) {
                $myTrendLabels[] = mb_substr($bulanNames[$m], 0, 3);
                $mp = $myMonthlyPenilaians->get($m);
                if ($mp) {
                    $hasMyTrend = true;
                    $myTrendCkp[] = round((float) $mp->capaian_kinerja, 2);
                    $myTrendKepatuhan[] = round((float) $mp->capaian_kepatuhan, 2);
                } else {
                    $myTrendCkp[] = null;
                    $myTrendKepatuhan[] = null;
                }
            }

            $extraData['myTrendChartData'] = [
                'hasData' => $hasMyTrend,
                'labels' => $myTrendLabels,
                'ckp' => $myTrendCkp,
                'kepatuhan' => $myTrendKepatuhan,
            ];

            // Komposisi 4 Unsur Nilai CKP Bulan Ini
            $bebanInfo = MasterBebanKerja::describeMatch((float) $myAkRiilTotal, $user->jabatan_fungsional_id);
            $isApprovedMonth = $penilaian && $penilaian->status_realisasi === 'disetujui';
            $kualitasAvg = $isApprovedMonth ? (float) ($penilaian->rata_kualitas ?? 0) : 0.0;

            $extraData['myFourElements'] = [
                'is_approved' => $isApprovedMonth,
                'kuantitas' => round($myAvgKuantitas * 0.35, 2),
                'kualitas' => $isApprovedMonth ? round($kualitasAvg * 0.35, 2) : 0.0,
                'beban_kerja' => round((float) ($bebanInfo['poin'] ?? 0), 2),
                'kepatuhan' => $myKepatuhanScore !== null ? round($myKepatuhanScore * 0.10, 2) : 0.0,
                'beban_label' => $bebanInfo['label'] ?? '-',
            ];
        }

        // 3. Keterlibatan Tim Kerja User (Sebagai Ketua Tim maupun Anggota Tim)
        $myLedTeams = collect();
        $myMemberTeams = collect();

        if (!$user->isAdmin()) {
            $myLedTeams = TimKerja::active()
                ->where('ketua_id', $user->id)
                ->withCount('anggota')
                ->orderBy('urutan', 'asc')
                ->orderBy('nama_tim', 'asc')
                ->get();

            $ledIds = $myLedTeams->pluck('id')->all();

            if ($user->pegawai) {
                $myMemberTeams = $user->pegawai->timKerjas()
                    ->active()
                    ->with('ketua')
                    ->withCount('anggota')
                    ->when(!empty($ledIds), fn($q) => $q->whereNotIn('tim_kerjas.id', $ledIds))
                    ->get();

                if ($myMemberTeams->isEmpty() && !empty($user->pegawai->tim_kerja) && $user->pegawai->tim_kerja !== '-') {
                    $legacyTeam = TimKerja::active()
                        ->where('nama_tim', $user->pegawai->tim_kerja)
                        ->when(!empty($ledIds), fn($q) => $q->whereNotIn('id', $ledIds))
                        ->with('ketua')
                        ->withCount('anggota')
                        ->first();
                    if ($legacyTeam) {
                        $myMemberTeams = collect([$legacyTeam]);
                    }
                }
            }
        }

        $myTeamsSummary = [
            'led_count' => $myLedTeams->count(),
            'member_count' => $myMemberTeams->count(),
            'total_unique' => $myLedTeams->count() + $myMemberTeams->count(),
        ];

        return array_merge([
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
            'myLedTeams' => $myLedTeams,
            'myMemberTeams' => $myMemberTeams,
            'myTeamsSummary' => $myTeamsSummary,
        ], $extraData);
    }
}

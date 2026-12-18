{{-- ========================================================================= --}}
{{-- DASHBOARD KHUSUS ROLE: KETUA TIM (isKasi)                                 --}}
{{-- ========================================================================= --}}
@php
    $teamBase = max(1, (int) ($teamCount ?? 0));
    $teamApprovedPct = $teamCount > 0 ? round((($teamApprovedCount ?? 0) / $teamBase) * 100) : 0;
    $totalTeamPending = (int) ($teamPendingSkpCount ?? 0) + (int) ($teamPendingTargets ?? 0) + (int) ($teamPendingRealisasis ?? 0);
@endphp

<div class="space-y-6">
    <!-- 1. Empat Kartu KPI Ketua Tim -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <!-- Card 1: Anggota & Tim Dipimpin -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Anggota Tim Dipimpin</p>
                    <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $teamCount }} <span class="text-xs font-medium text-slate-400">Pegawai</span></h3>
                    <p class="text-xs text-slate-500 mt-1 truncate" title="{{ $user->led_tim_kerja_display }}">
                        {{ $myTeamsSummary['led_count'] ?? 0 }} Tim Kerja Aktif
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                </div>
            </div>
            <div class="text-[11px] text-slate-400 pt-1 border-t border-slate-100 truncate">
                {{ $user->led_tim_kerja_display !== '-' ? $user->led_tim_kerja_display : 'Tim Kerja' }}
            </div>
        </div>

        <!-- Card 2: Antrean Persetujuan Ketua Tim -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Antrean Persetujuan</p>
                    <h3 class="text-2xl font-bold {{ $totalTeamPending > 0 ? 'text-amber-600' : 'text-emerald-600' }} mt-1">{{ $totalTeamPending }}</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        SKP: <strong class="text-slate-700">{{ $teamPendingSkpCount ?? 0 }}</strong> &bull;
                        Target: <strong class="text-slate-700">{{ $teamPendingTargets ?? 0 }}</strong> &bull;
                        Realisasi: <strong class="text-slate-700">{{ $teamPendingRealisasis ?? 0 }}</strong>
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl {{ $totalTeamPending > 0 ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600' }} flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
            <div class="flex items-center justify-between pt-1 border-t border-slate-100 text-[11px]">
                <span class="text-slate-400">Khusus tim yang dipimpin</span>
                <a href="{{ route('ckp.approval.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="font-semibold text-blue-600 hover:text-blue-800">Buka Approval &rarr;</a>
            </div>
        </div>

        <!-- Card 3: Rata-rata Capaian & Penyelesaian Tim -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Rata-rata CKP Tim</p>
                    <h3 class="text-2xl font-bold text-indigo-700 mt-1">{{ $teamAvgCkp !== null ? number_format($teamAvgCkp, 2) : '-' }}</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        Kepatuhan Tim: <strong class="text-slate-700">{{ $teamAvgKepatuhan !== null ? number_format($teamAvgKepatuhan, 1) . '%' : '-' }}</strong>
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                </div>
            </div>
            <div>
                <div class="flex items-center justify-between text-[11px] text-slate-500 mb-1">
                    <span>CKP-R Selesai Dinilai</span>
                    <span class="font-bold text-emerald-700">{{ $teamApprovedCount ?? 0 }}/{{ $teamCount }} ({{ $teamApprovedPct }}%)</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                    <div class="bg-emerald-500 h-1.5 rounded-full" style="width: {{ min(100, $teamApprovedPct) }}%"></div>
                </div>
            </div>
        </div>

        <!-- Card 4: Kinerja Pribadi Ketua Tim -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">CKP Pribadi Ketua Tim</p>
                    @if($penilaian && $penilaian->status_realisasi === 'disetujui')
                        <h3 class="text-2xl font-black text-blue-600 mt-1">{{ number_format($penilaian->capaian_kinerja, 2) }}</h3>
                        <p class="text-xs text-emerald-600 font-semibold mt-1">Disetujui Kepala</p>
                    @else
                        <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $myTargetCount }} <span class="text-xs font-normal text-slate-400">Target</span></h3>
                        <p class="text-xs text-slate-500 mt-1">Realisasi: <strong class="text-blue-600">{{ $myRealisasiCount }}</strong> terisi</p>
                    @endif
                </div>
                <div class="w-11 h-11 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                </div>
            </div>
            <div class="flex items-center justify-between pt-1 border-t border-slate-100 text-[11px]">
                <span class="text-slate-400">Kepatuhan diinput: {{ $teamKepatuhanDone }}/{{ $teamCount }}</span>
                <a href="{{ route('ckp.target.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="font-semibold text-blue-600 hover:text-blue-800">Kelola Target &rarr;</a>
            </div>
        </div>
    </div>

    @include('dashboard.partials.my_teams_card')

    <!-- 2. Alert Persetujuan SKP & CKP Anggota Tim -->
    @if(isset($teamPendingSkpCount) && $teamPendingSkpCount > 0)
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 sm:p-5 rounded-2xl bg-blue-500/10 border border-blue-500/30 text-blue-950">
        <div class="flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center text-white shrink-0 shadow-md shadow-blue-500/20">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h4 class="text-sm font-bold text-blue-950">Pengajuan Sasaran Kinerja Pegawai (SKP) Menunggu Persetujuan</h4>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-200 text-blue-800 animate-pulse">Perlu Tindakan</span>
                </div>
                <p class="text-xs text-blue-800 mt-0.5">Terdapat <strong>{{ $teamPendingSkpCount }} Anggota Tim</strong> yang telah mengajukan SKP tahun {{ $tahun }} dan menunggu persetujuan Anda.</p>
            </div>
        </div>
        <a href="{{ route('skp.index', array_filter(['user_id' => $teamPendingSkpFirstUserId ?? null, 'tahun' => $tahun])) }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition-colors shrink-0">
            Periksa SKP Sekarang &rarr;
        </a>
    </div>
    @endif

    @if(($teamPendingTargets ?? 0) > 0 || ($teamPendingRealisasis ?? 0) > 0)
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 sm:p-5 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-900">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-500 flex items-center justify-center text-white shrink-0 shadow-md shadow-amber-500/20">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            <div>
                <h4 class="text-sm font-bold text-amber-900">Pengajuan CKP Menunggu Persetujuan Ketua Tim</h4>
                <p class="text-xs text-amber-700">Terdapat <strong>{{ $teamPendingTargets }} Target</strong> dan <strong>{{ $teamPendingRealisasis }} Realisasi</strong> dari anggota tim kerja yang siap Anda verifikasi.</p>
            </div>
        </div>
        <a href="{{ route('ckp.approval.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sm transition-colors shrink-0">
            Periksa Sekarang &rarr;
        </a>
    </div>
    @endif

    <!-- 3. Grafik Performa Tim (Tren Bulanan + Distribusi Status Anggota) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Tren Kinerja & Kepatuhan Tim -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 flex flex-col justify-between">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3 mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Tren Capaian &amp; Kepatuhan Tim ({{ $tahun }})</h3>
                    <p class="text-xs text-slate-500">Rata-rata nilai CKP dan kepatuhan anggota tim yang Anda pimpin per bulan</p>
                </div>
                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 shrink-0">{{ $teamCount }} Anggota</span>
            </div>
            <div class="relative h-60">
                @if(!($teamTrendChartData['hasData'] ?? false))
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center p-4 bg-slate-50/70 rounded-xl border border-dashed border-slate-200 z-10">
                        <svg class="w-8 h-8 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path></svg>
                        <p class="text-xs font-semibold text-slate-600">Belum ada penilaian CKP tim yang disetujui pada tahun {{ $tahun }}</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Grafik tren tim akan tampil otomatis setelah penilaian anggota disetujui.</p>
                    </div>
                @endif
                <canvas id="kasiTrendChart"></canvas>
            </div>
        </div>

        <!-- Distribusi Status CKP Anggota Tim -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 flex flex-col justify-between">
            <div class="border-b border-slate-100 pb-3 mb-4">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Status CKP Anggota</h3>
                <p class="text-xs text-slate-500">Periode {{ $bulanNames[$bulan] }} {{ $tahun }}</p>
            </div>
            <div class="relative h-40 flex items-center justify-center">
                <canvas id="kasiStatusChart"></canvas>
            </div>
            <div class="grid grid-cols-2 gap-2 mt-4 pt-3 border-t border-slate-100 text-xs">
                <div class="flex items-center justify-between p-2 rounded-lg bg-emerald-50/70">
                    <span class="flex items-center gap-1.5 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>Disetujui</span>
                    <strong class="text-emerald-700">{{ $teamStatusDistribution['disetujui'] ?? 0 }}</strong>
                </div>
                <div class="flex items-center justify-between p-2 rounded-lg bg-amber-50/70">
                    <span class="flex items-center gap-1.5 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>Diajukan</span>
                    <strong class="text-amber-700">{{ $teamStatusDistribution['diajukan'] ?? 0 }}</strong>
                </div>
                <div class="flex items-center justify-between p-2 rounded-lg bg-blue-50/70">
                    <span class="flex items-center gap-1.5 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>Draft</span>
                    <strong class="text-blue-700">{{ $teamStatusDistribution['draft'] ?? 0 }}</strong>
                </div>
                <div class="flex items-center justify-between p-2 rounded-lg bg-slate-100/80">
                    <span class="flex items-center gap-1.5 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>Belum Isi</span>
                    <strong class="text-slate-700">{{ $teamStatusDistribution['belum_isi'] ?? 0 }}</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Ringkasan Per Tim yang Dipimpin (jika > 1 tim) -->
    @if(isset($ledTeamsOverview) && count($ledTeamsOverview) > 1)
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 space-y-4">
        <div class="border-b border-slate-100 pb-3">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Progres per Tim Kerja yang Anda Pimpin</h3>
            <p class="text-xs text-slate-500">Perbandingan penyelesaian target &amp; realisasi di masing-masing tim</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($ledTeamsOverview as $lto)
            @php
                $ltoTargetPct = $lto['total'] > 0 ? min(100, round(($lto['target_submitted'] / $lto['total']) * 100)) : 0;
                $ltoRealPct = $lto['total'] > 0 ? min(100, round(($lto['realisasi_approved'] / $lto['total']) * 100)) : 0;
            @endphp
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-100 text-indigo-700 shrink-0">{{ $lto['singkatan'] }}</span>
                        <h4 class="text-xs font-bold text-slate-800 truncate">{{ $lto['nama'] }}</h4>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700 shrink-0">{{ $lto['total'] }} ASN</span>
                </div>
                <div class="space-y-1.5 text-[11px]">
                    <div class="flex justify-between text-slate-500">
                        <span>Target CKP-T:</span>
                        <strong class="text-slate-800">{{ $lto['target_submitted'] }}/{{ $lto['total'] }} ({{ $ltoTargetPct }}%)</strong>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                        <div class="bg-blue-600 h-1.5 rounded-full" style="width: {{ $ltoTargetPct }}%"></div>
                    </div>
                    <div class="flex justify-between text-slate-500 pt-1">
                        <span>CKP-R Disetujui:</span>
                        <strong class="text-emerald-700">{{ $lto['realisasi_approved'] }}/{{ $lto['total'] }} ({{ $ltoRealPct }}%)</strong>
                    </div>
                    <div class="flex justify-between items-center pt-1 border-t border-slate-200/70">
                        <span class="text-slate-500">Rata-rata CKP Tim:</span>
                        <strong class="{{ $lto['avg_ckp'] !== null ? 'text-indigo-700' : 'text-slate-400' }}">{{ $lto['avg_ckp'] !== null ? number_format($lto['avg_ckp'], 2) : '-' }}</strong>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <!-- 5. Tabel Monitoring Anggota Tim Kerja (dengan Search & Filter Status) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden" x-data="{ searchMember: '', filterStatus: 'all' }">
        <div class="p-5 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Status Kinerja Anggota {{ $user->led_tim_kerja_display !== '-' ? $user->led_tim_kerja_display : 'Tim Kerja' }} ({{ $bulanNames[$bulan] }} {{ $tahun }})</h3>
                <p class="text-xs text-slate-500 mt-0.5">Monitoring target, realisasi, kepatuhan, dan penilaian anggota tim Anda</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <input type="text" x-model="searchMember" placeholder="Cari nama anggota..."
                    class="px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 w-44">
                <select x-model="filterStatus" class="px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="all">Semua Status</option>
                    <option value="diajukan">Perlu Review</option>
                    <option value="disetujui">Disetujui</option>
                    <option value="draft">Draft / Belum</option>
                </select>
                @if($user->canAccessKepatuhan())
                <a href="{{ route('ckp.kepatuhan.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                    Entri Kepatuhan
                </a>
                @endif
                <a href="{{ route('perilaku-kerja.index', ['tahun' => $tahun]) }}" class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition-colors">
                    Perilaku Kerja
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-4 w-10 text-center">No</th>
                        <th class="py-3 px-4">Nama Anggota &amp; NIP</th>
                        <th class="py-3 px-4">Jabatan</th>
                        <th class="py-3 px-3 text-center">Target / Realisasi</th>
                        <th class="py-3 px-3 text-center">Status Target</th>
                        <th class="py-3 px-3 text-center">Status Realisasi</th>
                        <th class="py-3 px-3 text-center">Kepatuhan</th>
                        <th class="py-3 px-3 text-center">Nilai CKP</th>
                        <th class="py-3 px-4 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($myTeamMembers as $idx => $stafMember)
                    @php
                        $stafPenilaian = $teamPenilaians->get($stafMember->id);
                        $stafTargetInfo = $teamTargetCounts->get($stafMember->id);
                        $targetCount = $stafTargetInfo ? (int) $stafTargetInfo->count : 0;
                        $realCount = (int) ($teamRealisasiCounts[$stafMember->id] ?? 0);
                        $statusTarget = $stafPenilaian?->status_target ?? ($targetCount > 0 ? 'draft' : 'belum');
                        $statusRealisasi = $stafPenilaian?->status_realisasi ?? 'belum';
                        $nilaiCkp = $stafPenilaian && $statusRealisasi === 'disetujui' ? $stafPenilaian->capaian_kinerja : null;
                        $skorKepatuhan = $teamKepatuhanScores[$stafMember->id] ?? null;

                        $rowBucket = 'draft';
                        if ($statusRealisasi === 'disetujui') {
                            $rowBucket = 'disetujui';
                        } elseif ($statusRealisasi === 'diajukan' || $statusTarget === 'diajukan') {
                            $rowBucket = 'diajukan';
                        }
                        $memberNameLower = strtolower($stafMember->nama_lengkap);
                    @endphp
                    <tr x-show="(searchMember === '' || '{{ addslashes($memberNameLower) }}'.includes(searchMember.toLowerCase())) && (filterStatus === 'all' || filterStatus === '{{ $rowBucket }}')"
                        class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-3 px-4 text-center text-slate-400 font-medium">{{ $idx + 1 }}</td>
                        <td class="py-3 px-4">
                            <span class="font-bold text-slate-900 block">{{ $stafMember->nama_lengkap }}</span>
                            <span class="text-[11px] text-slate-500 font-mono">{{ $stafMember->nipbaru ?: $stafMember->niplama }}</span>
                        </td>
                        <td class="py-3 px-4 text-slate-600">{{ $stafMember->jabatan ?: 'Anggota Tim' }}</td>
                        <td class="py-3 px-3 text-center font-bold">
                            <span class="{{ $targetCount > 0 ? 'text-blue-600' : 'text-slate-400' }}">{{ $targetCount }}</span>
                            <span class="text-slate-300 mx-0.5">/</span>
                            <span class="{{ $realCount > 0 ? 'text-emerald-600' : 'text-slate-400' }}">{{ $realCount }}</span>
                        </td>
                        <td class="py-3 px-3 text-center">
                            @if($statusTarget === 'disetujui')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700">Disetujui</span>
                            @elseif($statusTarget === 'diajukan')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-700">Diajukan</span>
                            @elseif($statusTarget === 'draft')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">Draft</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-red-100 text-red-600">Belum</span>
                            @endif
                        </td>
                        <td class="py-3 px-3 text-center">
                            @if($statusRealisasi === 'disetujui')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700">Disetujui</span>
                            @elseif($statusRealisasi === 'ditolak')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-red-100 text-red-700">Ditolak</span>
                            @elseif($statusRealisasi === 'diajukan')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-700">Diajukan</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500">Belum</span>
                            @endif
                        </td>
                        <td class="py-3 px-3 text-center font-semibold text-slate-700">
                            {{ $skorKepatuhan !== null ? number_format($skorKepatuhan, 1) . '%' : '-' }}
                        </td>
                        <td class="py-3 px-3 text-center font-bold">
                            @if($nilaiCkp !== null)
                                <span class="text-blue-600">{{ number_format($nilaiCkp, 2) }}</span>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center">
                            <a href="{{ route('ckp.approval.detail', ['user' => $stafMember->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-[11px] transition-colors">
                                <span>Nilai</span> &rarr;
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-6 text-slate-400">Belum ada anggota tim kerja terdaftar di tim kerja yang Anda pimpin.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
@php
    $kasiTrendJson = $teamTrendChartData ?? ['labels' => [], 'ckp' => [], 'kepatuhan' => []];
    $kasiStatusJson = $teamStatusDistribution ?? ['disetujui' => 0, 'diajukan' => 0, 'draft' => 0, 'belum_isi' => 0];
@endphp
<script>
(function () {
    let trendData = @json($kasiTrendJson);
    let statusDist = @json($kasiStatusJson);

    function renderKasiCharts(payload = null) {
        if (payload) {
            if (payload.teamTrendChartData) trendData = payload.teamTrendChartData;
            if (payload.teamStatusDistribution) statusDist = payload.teamStatusDistribution;
        }
        if (typeof Chart === 'undefined') return;

        const trendCtx = document.getElementById('kasiTrendChart');
        if (trendCtx) {
            Chart.getChart(trendCtx)?.destroy();
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: trendData.labels,
                    datasets: [
                        {
                            label: 'Rata-rata CKP Tim',
                            data: trendData.ckp,
                            borderColor: '#2563eb',
                            backgroundColor: 'rgba(37, 99, 235, 0.10)',
                            fill: true,
                            tension: 0.35,
                            spanGaps: true,
                            pointRadius: 4,
                            pointBackgroundColor: '#2563eb',
                        },
                        {
                            label: 'Rata-rata Kepatuhan Tim',
                            data: trendData.kepatuhan,
                            borderColor: '#10b981',
                            fill: false,
                            tension: 0.35,
                            spanGaps: true,
                            borderDash: [5, 4],
                            pointRadius: 4,
                            pointBackgroundColor: '#10b981',
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'top', align: 'end', labels: { boxWidth: 12, font: { size: 11 } } } },
                    scales: {
                        y: { beginAtZero: true, max: 105, ticks: { font: { size: 11 } }, grid: { color: '#f1f5f9' } },
                        x: { ticks: { font: { size: 11 } }, grid: { display: false } }
                    }
                }
            });
        }

        const statusCtx = document.getElementById('kasiStatusChart');
        if (statusCtx) {
            Chart.getChart(statusCtx)?.destroy();
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Disetujui', 'Diajukan', 'Draft', 'Belum Isi'],
                    datasets: [{
                        data: [statusDist.disetujui || 0, statusDist.diajukan || 0, statusDist.draft || 0, statusDist.belum_isi || 0],
                        backgroundColor: ['#10b981', '#f59e0b', '#3b82f6', '#cbd5e1'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '66%',
                    plugins: { legend: { display: false } }
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => renderKasiCharts(), { once: true });
    } else {
        renderKasiCharts();
    }
    document.addEventListener('livewire:navigated', () => renderKasiCharts(), { once: true });
    if (!window.__kasiDashboardChartListener) {
        window.__kasiDashboardChartListener = true;
        window.addEventListener('dashboard-updated', (e) => {
            const d = Array.isArray(e.detail) ? e.detail[0] : e.detail;
            setTimeout(() => renderKasiCharts(d), 20);
        });
    }
})();
</script>
@endpush

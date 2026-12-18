{{-- ========================================================================= --}}
{{-- DASHBOARD EKSEKUTIF KHUSUS ROLE: KEPALA BPS                               --}}
{{-- ========================================================================= --}}
@php
    $pegawaiBase = max(1, (int) ($totalPegawaiUsers ?? $totalPegawai ?? 1));
    $targetPct = round((($targetSubmittedCount ?? 0) / $pegawaiBase) * 100);
    $approvedPct = round((($realisasiApprovedCount ?? 0) / $pegawaiBase) * 100);
    $totalPendingAll = (int) ($pendingSkpCount ?? 0) + (int) ($pendingTargetApprovals ?? 0) + (int) ($pendingRealisasiApprovals ?? 0);
@endphp

<div class="space-y-6">
    <!-- 1. Four Executive KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <!-- Card 1: Pegawai & Partisipasi CKP-T -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Pegawai & Partisipasi CKP-T</p>
                    <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $totalPegawai }} <span class="text-xs font-medium text-slate-400">ASN</span></h3>
                    <p class="text-xs text-slate-500 mt-1">
                        <span class="text-blue-600 font-semibold">{{ $totalPns }} PNS</span> &bull;
                        <span class="text-emerald-600 font-semibold">{{ $totalPppk }} PPPK</span>
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                </div>
            </div>
            <div>
                <div class="flex items-center justify-between text-[11px] text-slate-500 mb-1">
                    <span>Susun Target {{ $bulanNames[$bulan] }}</span>
                    <span class="font-bold text-slate-800">{{ $targetSubmittedCount ?? 0 }}/{{ $totalPegawaiUsers ?? $totalPegawai }} ({{ $targetPct }}%)</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                    <div class="bg-blue-600 h-1.5 rounded-full transition-all" style="width: {{ min(100, $targetPct) }}%"></div>
                </div>
            </div>
        </div>

        <!-- Card 2: Antrean Persetujuan Kepala -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Antrean Persetujuan</p>
                    <h3 class="text-2xl font-bold {{ $totalPendingAll > 0 ? 'text-amber-600' : 'text-emerald-600' }} mt-1">
                        {{ $totalPendingAll }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-1">
                        SKP: <strong class="text-slate-700">{{ $pendingSkpCount ?? 0 }}</strong> &bull;
                        CKP-T: <strong class="text-slate-700">{{ $pendingTargetApprovals }}</strong> &bull;
                        CKP-R: <strong class="text-slate-700">{{ $pendingRealisasiApprovals }}</strong>
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl {{ $totalPendingAll > 0 ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600' }} flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
            <div class="flex items-center justify-between pt-1 border-t border-slate-100 text-[11px]">
                <span class="text-slate-400">Menunggu verifikasi Kepala</span>
                <a href="{{ route('ckp.approval.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="font-semibold text-blue-600 hover:text-blue-800">Buka Approval &rarr;</a>
            </div>
        </div>

        <!-- Card 3: Rata-rata Capaian Kinerja Satker -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Rata-rata CKP Satker</p>
                    <div class="flex items-baseline gap-2 mt-1">
                        <h3 class="text-2xl font-bold text-indigo-700">{{ $avgCkpSatker > 0 ? number_format($avgCkpSatker, 2) : '-' }}</h3>
                        @if(isset($ckpDelta) && $ckpDelta !== null)
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold {{ $ckpDelta >= 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                {{ $ckpDelta >= 0 ? '+' : '' }}{{ number_format($ckpDelta, 2) }} vs bln lalu
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500 mt-1">
                        Kualitas: <strong class="text-slate-700">{{ $avgKualitasSatker > 0 ? number_format($avgKualitasSatker, 1) : '-' }}</strong> &bull;
                        Kepatuhan: <strong class="text-slate-700">{{ $avgKepatuhanSatker > 0 ? number_format($avgKepatuhanSatker, 1) : '-' }}</strong>
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                </div>
            </div>
            <div class="text-[11px] text-slate-400 pt-1 border-t border-slate-100">
                Periode {{ $bulanNames[$bulan] }} {{ $tahun }} (CKP Disetujui)
            </div>
        </div>

        <!-- Card 4: Progres CKP-R Selesai Dinilai -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Penyelesaian CKP-R</p>
                    <h3 class="text-2xl font-bold text-emerald-700 mt-1">{{ $approvedPct }}%</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        <strong class="text-emerald-700">{{ $realisasiApprovedCount ?? 0 }}</strong> dari {{ $totalPegawaiUsers ?? $totalPegawai }} pegawai selesai dinilai
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
            <div>
                <div class="flex items-center justify-between text-[11px] text-slate-500 mb-1">
                    <span>CKP Pribadi Anda: {{ $myTargetCount }} Target</span>
                    <span class="font-semibold text-slate-700">{{ $myRealisasiCount }} Realisasi</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                    <div class="bg-emerald-500 h-1.5 rounded-full transition-all" style="width: {{ min(100, $approvedPct) }}%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Alert Persetujuan SKP & CKP -->
    @if(isset($pendingSkpCount) && $pendingSkpCount > 0)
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
                <p class="text-xs text-blue-800 mt-0.5">Terdapat <strong>{{ $pendingSkpCount }} Pegawai</strong> yang telah mengajukan target tahunan SKP tahun {{ $tahun }} dan siap Anda verifikasi/setujui.</p>
            </div>
        </div>
        <a href="{{ route('skp.index', array_filter(['user_id' => $pendingSkpFirstUserId ?? null, 'tahun' => $tahun])) }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition-colors shrink-0">
            Periksa SKP Sekarang &rarr;
        </a>
    </div>
    @endif

    @if($pendingTargetApprovals > 0 || $pendingRealisasiApprovals > 0)
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 sm:p-5 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-900">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-500 flex items-center justify-center text-white shrink-0 shadow-md shadow-amber-500/20">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            <div>
                <h4 class="text-sm font-bold text-amber-900">Pengajuan CKP Menunggu Persetujuan Kepala BPS</h4>
                <p class="text-xs text-amber-700">Terdapat <strong>{{ $pendingTargetApprovals }} Target</strong> dan <strong>{{ $pendingRealisasiApprovals }} Realisasi</strong> dari Ketua Tim &amp; Anggota yang siap Anda verifikasi.</p>
            </div>
        </div>
        <a href="{{ route('ckp.approval.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sm transition-colors shrink-0">
            Periksa Sekarang &rarr;
        </a>
    </div>
    @endif

    <!-- 3. Grafik Eksekutif (Tren Tahunan + Distribusi Status) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Tren Kinerja & Kepatuhan Bulanan -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 flex flex-col justify-between">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3 mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Tren Kinerja &amp; Kepatuhan Satker ({{ $tahun }})</h3>
                    <p class="text-xs text-slate-500">Perkembangan rata-rata nilai CKP dan skor kepatuhan pegawai per bulan</p>
                </div>
                <a href="{{ route('ckp.rekap-all', ['tahun' => $tahun]) }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 shrink-0">
                    Rekap Tahunan &rarr;
                </a>
            </div>
            <div class="relative h-64">
                @if(!($trendChartData['hasData'] ?? false))
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center p-4 bg-slate-50/70 rounded-xl border border-dashed border-slate-200 z-10">
                        <svg class="w-8 h-8 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path></svg>
                        <p class="text-xs font-semibold text-slate-600">Belum ada data CKP yang disetujui pada tahun {{ $tahun }}</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Grafik tren otomatis muncul setelah penilaian CKP bulanan disetujui.</p>
                    </div>
                @endif
                <canvas id="kepalaTrendChart"></canvas>
            </div>
        </div>

        <!-- Distribusi Status Pelaporan Bulan Ini -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 flex flex-col justify-between">
            <div class="border-b border-slate-100 pb-3 mb-4">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Status Pelaporan CKP</h3>
                <p class="text-xs text-slate-500">Distribusi {{ $totalPegawaiUsers ?? $totalPegawai }} pegawai pada {{ $bulanNames[$bulan] }} {{ $tahun }}</p>
            </div>
            <div class="relative h-44 flex items-center justify-center">
                <canvas id="kepalaStatusChart"></canvas>
            </div>
            <div class="grid grid-cols-2 gap-2 mt-4 pt-3 border-t border-slate-100 text-xs">
                <div class="flex items-center justify-between p-2 rounded-lg bg-emerald-50/70">
                    <span class="flex items-center gap-1.5 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>Disetujui</span>
                    <strong class="text-emerald-700">{{ $statusDistribution['disetujui'] ?? 0 }}</strong>
                </div>
                <div class="flex items-center justify-between p-2 rounded-lg bg-amber-50/70">
                    <span class="flex items-center gap-1.5 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>Diajukan</span>
                    <strong class="text-amber-700">{{ $statusDistribution['diajukan'] ?? 0 }}</strong>
                </div>
                <div class="flex items-center justify-between p-2 rounded-lg bg-blue-50/70">
                    <span class="flex items-center gap-1.5 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>Draft</span>
                    <strong class="text-blue-700">{{ $statusDistribution['draft'] ?? 0 }}</strong>
                </div>
                <div class="flex items-center justify-between p-2 rounded-lg bg-slate-100/80">
                    <span class="flex items-center gap-1.5 text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>Belum Isi</span>
                    <strong class="text-slate-700">{{ $statusDistribution['belum_isi'] ?? 0 }}</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Grafik Perbandingan Tim Kerja -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3 mb-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">
                    {{ ($teamChartData['hasScores'] ?? false) ? 'Perbandingan Rata-rata Nilai CKP per Tim Kerja' : 'Perbandingan Progres Penyelesaian CKP-R per Tim Kerja' }}
                </h3>
                <p class="text-xs text-slate-500">
                    {{ ($teamChartData['hasScores'] ?? false) ? '12 Tim Kerja teratas berdasarkan rata-rata capaian kinerja bulan ' . $bulanNames[$bulan] : 'Menampilkan persentase penyelesaian CKP-R (nilai rata-rata akan tampil setelah penilaian disetujui)' }}
                </p>
            </div>
            <span class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 shrink-0">{{ count($timKerjaOverview) }} Tim Aktif</span>
        </div>
        <div class="relative h-64">
            @if(empty($teamChartData['labels']))
                <div class="h-full flex items-center justify-center text-xs text-slate-400 italic">Belum ada tim kerja aktif.</div>
            @else
                <canvas id="kepalaTeamChart"></canvas>
            @endif
        </div>
    </div>

    <!-- 5. Top Performers & Pegawai Perlu Perhatian -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <!-- Top 5 Kinerja Pegawai -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 flex flex-col">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Top 5 Kinerja Pegawai</h3>
                    <p class="text-xs text-slate-500">Capaian tertinggi bulan {{ $bulanNames[$bulan] }} {{ $tahun }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-[11px] font-bold">CKP Disetujui</span>
            </div>

            @if(isset($topPerformers) && $topPerformers->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach($topPerformers as $idx => $tp)
                    <div class="py-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-black shrink-0 {{ $idx === 0 ? 'bg-amber-100 text-amber-700' : ($idx === 1 ? 'bg-slate-200 text-slate-700' : ($idx === 2 ? 'bg-orange-100 text-orange-700' : 'bg-slate-100 text-slate-500')) }}">
                                {{ $idx + 1 }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-800 truncate">{{ $tp['user']->name }}</p>
                                <p class="text-[11px] text-slate-500 truncate">{{ $tp['jabatan'] }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 shrink-0">
                            <div class="text-right">
                                <p class="text-sm font-black text-blue-700">{{ number_format($tp['capaian_kinerja'], 2) }}</p>
                                <p class="text-[10px] text-slate-400">Kepatuhan: {{ number_format($tp['capaian_kepatuhan'], 1) }}%</p>
                            </div>
                            <a href="{{ route('ckp.cetak.ckp', ['user' => $tp['user']->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-600 hover:text-blue-700 text-[11px] font-semibold transition-colors">
                                CKP
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <div class="flex-1 flex flex-col items-center justify-center py-10 text-center bg-slate-50/70 rounded-xl border border-dashed border-slate-200">
                    <svg class="w-8 h-8 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path></svg>
                    <p class="text-xs font-semibold text-slate-600">Belum ada penilaian CKP selesai bulan ini</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Peringkat 5 besar akan muncul setelah realisasi pegawai disetujui.</p>
                </div>
            @endif
        </div>

        <!-- Pegawai Perlu Perhatian -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 flex flex-col">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Pegawai Perlu Perhatian</h3>
                    <p class="text-xs text-slate-500">Belum mengisi target, belum mengajukan realisasi, atau nilai &lt; 75</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg {{ ($attentionTotalCount ?? 0) > 0 ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }} text-[11px] font-bold">
                    {{ $attentionTotalCount ?? 0 }} Pegawai
                </span>
            </div>

            @if(!empty($attentionPegawai))
                <div class="divide-y divide-slate-100">
                    @foreach($attentionPegawai as $ap)
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-800 truncate">{{ $ap['user']->name }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ $ap['jabatan'] }}</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $ap['badge_class'] }}">
                                {{ $ap['reason'] }}
                            </span>
                        </div>
                    </div>
                    @endforeach
                </div>
                @if(($attentionTotalCount ?? 0) > count($attentionPegawai))
                <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="text-slate-400">Menampilkan {{ count($attentionPegawai) }} dari {{ $attentionTotalCount }} pegawai</span>
                    <a href="{{ route('ckp.rekap-all', ['tahun' => $tahun]) }}" class="font-semibold text-blue-600 hover:text-blue-800">Lihat Semua &rarr;</a>
                </div>
                @endif
            @else
                <div class="flex-1 flex flex-col items-center justify-center py-10 text-center bg-emerald-50/40 rounded-xl border border-dashed border-emerald-200">
                    <svg class="w-8 h-8 text-emerald-500 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <p class="text-xs font-semibold text-emerald-800">Semua pegawai sudah tertib dan capaian baik!</p>
                </div>
            @endif
        </div>
    </div>

    <!-- 6. Overview Progres per Tim Kerja (dengan Search & Toggle Grid/Tabel) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 space-y-4" x-data="{ searchTim: '', viewMode: 'grid' }">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Progres Capaian Kinerja per Tim Kerja ({{ $bulanNames[$bulan] }} {{ $tahun }})</h3>
                <p class="text-xs text-slate-500">Monitoring pengumpulan target (CKP-T), persetujuan realisasi (CKP-R), dan rata-rata nilai per tim</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <input type="text" x-model="searchTim" placeholder="Cari tim atau ketua..."
                    class="px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 w-48">
                <div class="inline-flex rounded-xl bg-slate-100 p-0.5 text-xs">
                    <button type="button" @click="viewMode = 'grid'" :class="viewMode === 'grid' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500'" class="px-2.5 py-1 rounded-lg font-semibold transition-all">Kartu</button>
                    <button type="button" @click="viewMode = 'table'" :class="viewMode === 'table' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500'" class="px-2.5 py-1 rounded-lg font-semibold transition-all">Tabel</button>
                </div>
            </div>
        </div>

        <!-- Mode Kartu -->
        <div x-show="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($timKerjaOverview as $tko)
            @php
                $tkoTargetPct = $tko['total'] > 0 ? min(100, round(($tko['target_submitted'] / $tko['total']) * 100)) : 0;
                $tkoRealPct = $tko['total'] > 0 ? min(100, round(($tko['realisasi_approved'] / $tko['total']) * 100)) : 0;
                $searchHaystack = strtolower($tko['nama'] . ' ' . $tko['singkatan'] . ' ' . $tko['ketua']);
            @endphp
            <div x-show="searchTim === '' || '{{ addslashes($searchHaystack) }}'.includes(searchTim.toLowerCase())"
                 class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-white hover:border-blue-200 transition-colors space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-100 text-indigo-700 shrink-0">{{ $tko['singkatan'] }}</span>
                            <h4 class="text-xs font-bold text-slate-800 truncate" title="{{ $tko['nama'] }}">{{ $tko['nama'] }}</h4>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1 truncate">Ketua: <span class="font-medium text-slate-700">{{ $tko['ketua'] }}</span></p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700 shrink-0">{{ $tko['total'] }} ASN</span>
                </div>
                <div class="space-y-2 text-xs">
                    <div>
                        <div class="flex justify-between text-[11px] text-slate-500 mb-1">
                            <span>Target CKP-T:</span>
                            <strong class="text-slate-800">{{ $tko['target_submitted'] }} / {{ $tko['total'] }} ({{ $tkoTargetPct }}%)</strong>
                        </div>
                        <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                            <div class="bg-blue-600 h-1.5 rounded-full" style="width: {{ $tkoTargetPct }}%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-[11px] text-slate-500 mb-1">
                            <span>CKP-R Disetujui:</span>
                            <strong class="text-emerald-700">{{ $tko['realisasi_approved'] }} / {{ $tko['total'] }} ({{ $tkoRealPct }}%)</strong>
                        </div>
                        <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                            <div class="bg-emerald-500 h-1.5 rounded-full" style="width: {{ $tkoRealPct }}%"></div>
                        </div>
                    </div>
                    <div class="flex justify-between items-center pt-1.5 border-t border-slate-200/70 text-[11px]">
                        <span class="text-slate-500">Rata-rata CKP Tim:</span>
                        <span class="font-black {{ $tko['avg_ckp'] !== null ? 'text-indigo-700' : 'text-slate-400' }}">
                            {{ $tko['avg_ckp'] !== null ? number_format($tko['avg_ckp'], 2) : 'Belum Dinilai' }}
                        </span>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Mode Tabel Ringkas -->
        <div x-show="viewMode === 'table'" x-cloak class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100/80 border-b border-slate-200 text-slate-700 font-semibold">
                        <th class="py-2.5 px-3">Tim Kerja</th>
                        <th class="py-2.5 px-3">Ketua Tim</th>
                        <th class="py-2.5 px-3 text-center">Anggota</th>
                        <th class="py-2.5 px-3 text-center">Target CKP-T</th>
                        <th class="py-2.5 px-3 text-center">CKP-R Disetujui</th>
                        <th class="py-2.5 px-3 text-center">Rata-rata CKP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($timKerjaOverview as $tko)
                    @php
                        $searchHaystack = strtolower($tko['nama'] . ' ' . $tko['singkatan'] . ' ' . $tko['ketua']);
                    @endphp
                    <tr x-show="searchTim === '' || '{{ addslashes($searchHaystack) }}'.includes(searchTim.toLowerCase())" class="hover:bg-slate-50/80">
                        <td class="py-2.5 px-3">
                            <span class="font-bold text-indigo-700 mr-1.5">[{{ $tko['singkatan'] }}]</span>
                            <span class="font-semibold text-slate-800">{{ $tko['nama'] }}</span>
                        </td>
                        <td class="py-2.5 px-3 text-slate-600">{{ $tko['ketua'] }}</td>
                        <td class="py-2.5 px-3 text-center font-semibold text-slate-700">{{ $tko['total'] }}</td>
                        <td class="py-2.5 px-3 text-center">{{ $tko['target_submitted'] }} / {{ $tko['total'] }}</td>
                        <td class="py-2.5 px-3 text-center font-semibold text-emerald-700">{{ $tko['realisasi_approved'] }} / {{ $tko['total'] }}</td>
                        <td class="py-2.5 px-3 text-center font-black {{ $tko['avg_ckp'] !== null ? 'text-indigo-700' : 'text-slate-400' }}">
                            {{ $tko['avg_ckp'] !== null ? number_format($tko['avg_ckp'], 2) : '-' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
@php
    $trendChartJson = $trendChartData ?? ['labels' => [], 'ckp' => [], 'kepatuhan' => []];
    $statusDistJson = $statusDistribution ?? ['disetujui' => 0, 'diajukan' => 0, 'draft' => 0, 'belum_isi' => 0];
    $teamChartJson = $teamChartData ?? ['hasScores' => false, 'labels' => [], 'avgCkp' => [], 'completionPct' => []];
@endphp
<script>
(function () {
    let trendData = @json($trendChartJson);
    let statusDist = @json($statusDistJson);
    let teamData = @json($teamChartJson);

    function renderKepalaCharts(payload = null) {
        if (payload) {
            if (payload.trendChartData) trendData = payload.trendChartData;
            if (payload.statusDistribution) statusDist = payload.statusDistribution;
            if (payload.teamChartData) teamData = payload.teamChartData;
        }
        if (typeof Chart === 'undefined') return;

        // 1. Line Chart: Tren Kinerja & Kepatuhan Bulanan
        const trendCtx = document.getElementById('kepalaTrendChart');
        if (trendCtx) {
            Chart.getChart(trendCtx)?.destroy();
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: trendData.labels,
                    datasets: [
                        {
                            label: 'Rata-rata CKP',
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
                            label: 'Rata-rata Kepatuhan',
                            data: trendData.kepatuhan,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.06)',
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
                    plugins: {
                        legend: { position: 'top', align: 'end', labels: { boxWidth: 12, font: { size: 11 } } }
                    },
                    scales: {
                        y: { beginAtZero: true, max: 105, ticks: { font: { size: 11 } }, grid: { color: '#f1f5f9' } },
                        x: { ticks: { font: { size: 11 } }, grid: { display: false } }
                    }
                }
            });
        }

        // 2. Doughnut Chart: Distribusi Status CKP Pegawai
        const statusCtx = document.getElementById('kepalaStatusChart');
        if (statusCtx) {
            Chart.getChart(statusCtx)?.destroy();
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Disetujui', 'Diajukan', 'Draft', 'Belum Isi'],
                    datasets: [{
                        data: [
                            statusDist.disetujui || 0,
                            statusDist.diajukan || 0,
                            statusDist.draft || 0,
                            statusDist.belum_isi || 0
                        ],
                        backgroundColor: ['#10b981', '#f59e0b', '#3b82f6', '#cbd5e1'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '66%',
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }

        // 3. Horizontal Bar Chart: Perbandingan Tim Kerja
        const teamCtx = document.getElementById('kepalaTeamChart');
        if (teamCtx && teamData.labels && teamData.labels.length > 0) {
            Chart.getChart(teamCtx)?.destroy();
            const useScores = !!teamData.hasScores;
            new Chart(teamCtx, {
                type: 'bar',
                data: {
                    labels: teamData.labels,
                    datasets: [{
                        label: useScores ? 'Rata-rata Nilai CKP' : 'Progres Penyelesaian CKP-R (%)',
                        data: useScores ? teamData.avgCkp : teamData.completionPct,
                        backgroundColor: useScores ? 'rgba(79, 70, 229, 0.85)' : 'rgba(16, 185, 129, 0.85)',
                        borderRadius: 6,
                        barThickness: 16
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: { beginAtZero: true, max: 100, ticks: { font: { size: 11 } }, grid: { color: '#f1f5f9' } },
                        y: { ticks: { font: { size: 11, weight: 'bold' } }, grid: { display: false } }
                    }
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => renderKepalaCharts(), { once: true });
    } else {
        renderKepalaCharts();
    }
    document.addEventListener('livewire:navigated', () => renderKepalaCharts(), { once: true });
    if (!window.__kepalaDashboardChartListener) {
        window.__kepalaDashboardChartListener = true;
        window.addEventListener('dashboard-updated', (e) => {
            const d = Array.isArray(e.detail) ? e.detail[0] : e.detail;
            setTimeout(() => renderKepalaCharts(d), 20);
        });
    }
})();
</script>
@endpush

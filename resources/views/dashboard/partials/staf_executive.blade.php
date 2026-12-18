{{-- ========================================================================= --}}
{{-- DASHBOARD KHUSUS ROLE: ANGGOTA TIM (isStaf)                               --}}
{{-- ========================================================================= --}}
@php
    $realisasiPct = $myTargetCount > 0 ? min(100, round(($myRealisasiCount / $myTargetCount) * 100)) : 0;
    $isSkpReady = ($mySkpApprovedCount ?? 0) > 0;
    $isTargetDone = $myTargetCount > 0;
    $isTargetApproved = $penilaian && $penilaian->status_target === 'disetujui';
    $isRealisasiDone = $myTargetCount > 0 && $myRealisasiCount === $myTargetCount;
    $isRealisasiSubmitted = $penilaian && in_array($penilaian->status_realisasi, ['diajukan', 'disetujui']);
    $isCkpFinished = $penilaian && $penilaian->status_realisasi === 'disetujui';
@endphp

<div class="space-y-6">
    <!-- 1. Empat Kartu KPI Pribadi Anggota Tim -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <!-- Card 1: Target CKP-T -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Target CKP-T ({{ $bulanNames[$bulan] }})</p>
                    <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $myTargetCount }} <span class="text-xs font-normal text-slate-400">Kegiatan</span></h3>
                    <p class="text-xs text-slate-500 mt-1">
                        Utama: <strong class="text-blue-600">{{ $myTargetUtamaCount ?? 0 }}</strong> &bull;
                        Tambahan: <strong class="text-slate-700">{{ $myTargetTambahanCount ?? 0 }}</strong>
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                </div>
            </div>
            <div class="flex items-center justify-between pt-1 border-t border-slate-100 text-[11px]">
                <span class="text-slate-400">Target AK: {{ number_format($myAkTotal, 4) }}</span>
                <a href="{{ route('ckp.target.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="font-semibold text-blue-600 hover:text-blue-800">Kelola &rarr;</a>
            </div>
        </div>

        <!-- Card 2: Progres Realisasi & Kuantitas -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Realisasi &amp; Kuantitas</p>
                    <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $myRealisasiCount }} <span class="text-xs font-normal text-slate-400">dari {{ $myTargetCount }}</span></h3>
                    <p class="text-xs text-slate-500 mt-1">
                        Rata-rata Kuantitas: <strong class="text-emerald-700">{{ number_format($myAvgKuantitas ?? 0, 1) }}%</strong>
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
            <div>
                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                    <div class="bg-emerald-500 h-1.5 rounded-full transition-all" style="width: {{ $realisasiPct }}%"></div>
                </div>
            </div>
        </div>

        <!-- Card 3: Angka Kredit Riil & Beban Kerja -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Angka Kredit Riil</p>
                    <h3 class="text-2xl font-bold text-indigo-600 mt-1">{{ number_format($myAkRiilTotal, 4) }}</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        Skor Beban Kerja: <strong class="text-slate-700">{{ number_format($myFourElements['beban_kerja'] ?? 0, 1) }} / 20</strong>
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                </div>
            </div>
            <div class="text-[11px] text-slate-400 pt-1 border-t border-slate-100 truncate">
                Interval AK: {{ $myFourElements['beban_label'] ?? '-' }}
            </div>
        </div>

        <!-- Card 4: Nilai CKP & Kepatuhan -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Nilai CKP &amp; Kepatuhan</p>
                    @if($isCkpFinished)
                        <h3 class="text-2xl font-black text-blue-600 mt-1">{{ number_format($penilaian->capaian_kinerja, 2) }}</h3>
                        <p class="text-xs text-emerald-600 font-semibold mt-1">Disetujui Penilai</p>
                    @else
                        <h3 class="text-sm font-bold {{ ($penilaian && $penilaian->status_realisasi === 'ditolak') ? 'text-red-600' : 'text-amber-600' }} mt-2">
                            {{ ($penilaian && $penilaian->status_realisasi === 'ditolak') ? 'Ditolak / Revisi' : 'Menunggu Penilaian' }}
                        </h3>
                        <p class="text-xs text-slate-400 mt-1">
                            {{ $penilaian && $penilaian->status_realisasi === 'diajukan' ? 'Sudah diajukan' : ($penilaian && $penilaian->status_realisasi === 'ditolak' ? 'Perlu perbaikan' : 'Belum diajukan') }}
                        </p>
                    @endif
                </div>
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                </div>
            </div>
            <div class="flex items-center justify-between pt-1 border-t border-slate-100 text-[11px]">
                <span class="text-slate-500">Kepatuhan: <strong class="text-slate-700">{{ $myKepatuhanScore !== null ? number_format($myKepatuhanScore, 1) . '%' : '-' }}</strong></span>
                <a href="{{ route('ckp.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="font-semibold text-blue-600 hover:text-blue-800">Detail &rarr;</a>
            </div>
        </div>
    </div>

    @include('dashboard.partials.my_teams_card')

    <!-- 2. Visual Workflow Progress Stepper (Selaras Alur Terbaru) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider">Alur Kerja Penyusunan CKP Bulan {{ $bulanNames[$bulan] }} {{ $tahun }}</h3>
            <a href="{{ route('skp.index', ['tahun' => $tahun]) }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">Lihat Daftar SKP ({{ $mySkpApprovedCount ?? 0 }}/{{ $mySkpCount ?? 0 }}) &rarr;</a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
            <div class="p-3 rounded-xl border {{ $isSkpReady ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-500' }}">
                <span class="text-[10px] font-bold block uppercase">Langkah 1</span>
                <span class="text-xs font-bold block mt-0.5">SKP dari Ketua Tim</span>
                <span class="text-[11px] block mt-1">{{ $isSkpReady ? '✓ ' . $mySkpApprovedCount . ' Kegiatan SKP' : (($mySkpCount ?? 0) > 0 ? 'Menunggu Persetujuan' : 'Belum ada SKP') }}</span>
            </div>

            <div class="p-3 rounded-xl border {{ $isTargetDone ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-500' }}">
                <span class="text-[10px] font-bold block uppercase">Langkah 2</span>
                <span class="text-xs font-bold block mt-0.5">Target CKP-T</span>
                <span class="text-[11px] block mt-1">{{ $isTargetDone ? '✓ ' . $myTargetCount . ' Target Diisi' : 'Belum diisi' }}</span>
            </div>

            <div class="p-3 rounded-xl border {{ $isTargetApproved ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-500' }}">
                <span class="text-[10px] font-bold block uppercase">Langkah 3</span>
                <span class="text-xs font-bold block mt-0.5">Persetujuan Target</span>
                <span class="text-[11px] block mt-1">{{ $isTargetApproved ? '✓ Disetujui Ketua Tim' : 'Draft / Menunggu' }}</span>
            </div>

            <div class="p-3 rounded-xl border {{ ($isRealisasiDone && $isRealisasiSubmitted) ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-500' }}">
                <span class="text-[10px] font-bold block uppercase">Langkah 4</span>
                <span class="text-xs font-bold block mt-0.5">Realisasi CKP-R</span>
                <span class="text-[11px] block mt-1">{{ $myRealisasiCount }}/{{ $myTargetCount }} {{ $isRealisasiSubmitted ? '(Diajukan)' : 'Terisi' }}</span>
            </div>

            <div class="p-3 rounded-xl border {{ $isCkpFinished ? 'bg-blue-600 border-blue-600 text-white shadow-md' : 'bg-slate-50 border-slate-200 text-slate-500' }}">
                <span class="text-[10px] font-bold block uppercase {{ $isCkpFinished ? 'text-blue-200' : '' }}">Langkah 5</span>
                <span class="text-xs font-bold block mt-0.5">CKP Sah &amp; Sahih</span>
                <span class="text-[11px] block mt-1 {{ $isCkpFinished ? 'text-white font-black' : '' }}">{{ $isCkpFinished ? 'Nilai: ' . number_format($penilaian->capaian_kinerja, 2) : 'Menunggu Nilai' }}</span>
            </div>
        </div>
    </div>

    <!-- 3. Grafik Pribadi (Tren Tahunan + Komposisi 4 Unsur CKP) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Tren Nilai CKP & Kepatuhan Pribadi -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 flex flex-col justify-between">
            <div class="border-b border-slate-100 pb-3 mb-4">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Tren CKP &amp; Kepatuhan Pribadi ({{ $tahun }})</h3>
                <p class="text-xs text-slate-500">Perkembangan capaian kinerja Anda dari bulan ke bulan</p>
            </div>
            <div class="relative h-56">
                @if(!($myTrendChartData['hasData'] ?? false))
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center p-4 bg-slate-50/70 rounded-xl border border-dashed border-slate-200 z-10">
                        <svg class="w-8 h-8 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path></svg>
                        <p class="text-xs font-semibold text-slate-600">Belum ada nilai CKP yang disetujui pada tahun {{ $tahun }}</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Grafik tren pribadi akan tampil setelah penilaian bulanan disetujui.</p>
                    </div>
                @endif
                <canvas id="stafTrendChart"></canvas>
            </div>
        </div>

        <!-- Komposisi 4 Unsur Penilaian CKP Bulan Ini -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">4 Unsur Penilaian CKP</h3>
                    <p class="text-xs text-slate-500">{{ $bulanNames[$bulan] }} {{ $tahun }} {{ ($myFourElements['is_approved'] ?? false) ? '(Final)' : '(Estimasi Sementara)' }}</p>
                </div>
            </div>
            <div class="relative h-56">
                <canvas id="stafFourElementsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- 4. Ringkasan 5 Indikator Kepatuhan Pribadi -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3 mb-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Ringkasan Kepatuhan Pegawai ({{ $bulanNames[$bulan] }} {{ $tahun }})</h3>
                <p class="text-xs text-slate-500">Rekap kedisiplinan Anda pada 5 indikator kepatuhan bulanan</p>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-purple-50 text-purple-700 text-xs font-bold shrink-0">
                Skor: {{ $myKepatuhanScore !== null ? number_format($myKepatuhanScore, 1) . '%' : 'Belum Dinilai' }}
            </span>
        </div>

        @if(isset($myKepatuhans) && $myKepatuhans->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                @foreach($myKepatuhans as $mkRow)
                @php
                    $kPct = $mkRow->target > 0 ? min(100, round(($mkRow->realisasi / $mkRow->target) * 100)) : 0;
                @endphp
                <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 space-y-2">
                    <p class="text-xs font-bold text-slate-800 truncate" title="{{ $mkRow->masterKepatuhan?->ket }}">{{ $mkRow->masterKepatuhan?->ket ?? 'Indikator' }}</p>
                    <div class="flex items-baseline justify-between">
                        <span class="text-lg font-black text-blue-700">{{ $mkRow->realisasi }}<span class="text-xs font-normal text-slate-400">/{{ $mkRow->target }}</span></span>
                        <span class="text-[11px] font-bold {{ $kPct >= 80 ? 'text-emerald-600' : 'text-amber-600' }}">{{ $kPct }}%</span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                        <div class="{{ $kPct >= 80 ? 'bg-emerald-500' : 'bg-amber-500' }} h-1.5 rounded-full" style="width: {{ $kPct }}%"></div>
                    </div>
                </div>
                @endforeach
            </div>
        @else
            <div class="p-4 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center text-xs text-slate-500">
                Data kepatuhan bulan {{ $bulanNames[$bulan] }} {{ $tahun }} belum diinput oleh penilai kepatuhan.
            </div>
        @endif
    </div>
</div>

@push('scripts')
@php
    $stafTrendJson = $myTrendChartData ?? ['labels' => [], 'ckp' => [], 'kepatuhan' => []];
    $stafFourJson = $myFourElements ?? ['kuantitas' => 0, 'kualitas' => 0, 'beban_kerja' => 0, 'kepatuhan' => 0];
@endphp
<script>
(function () {
    let trendData = @json($stafTrendJson);
    let fourEl = @json($stafFourJson);

    function renderStafCharts(payload = null) {
        if (payload) {
            if (payload.myTrendChartData) trendData = payload.myTrendChartData;
            if (payload.myFourElements) fourEl = payload.myFourElements;
        }
        if (typeof Chart === 'undefined') return;

        const trendCtx = document.getElementById('stafTrendChart');
        if (trendCtx) {
            Chart.getChart(trendCtx)?.destroy();
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: trendData.labels,
                    datasets: [
                        {
                            label: 'Nilai CKP',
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
                            label: 'Skor Kepatuhan',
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

        const fourCtx = document.getElementById('stafFourElementsChart');
        if (fourCtx) {
            Chart.getChart(fourCtx)?.destroy();
            new Chart(fourCtx, {
                type: 'bar',
                data: {
                    labels: ['Kuantitas (35)', 'Kualitas (35)', 'Beban Kerja AK (20)', 'Kepatuhan (10)'],
                    datasets: [{
                        label: 'Poin Capaian',
                        data: [
                            fourEl.kuantitas || 0,
                            fourEl.kualitas || 0,
                            fourEl.beban_kerja || 0,
                            fourEl.kepatuhan || 0
                        ],
                        backgroundColor: ['#3b82f6', '#10b981', '#6366f1', '#f59e0b'],
                        borderRadius: 6,
                        barThickness: 20
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, max: 35, ticks: { font: { size: 11 } }, grid: { color: '#f1f5f9' } },
                        y: { ticks: { font: { size: 11, weight: 'bold' } }, grid: { display: false } }
                    }
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => renderStafCharts(), { once: true });
    } else {
        renderStafCharts();
    }
    document.addEventListener('livewire:navigated', () => renderStafCharts(), { once: true });
    if (!window.__stafDashboardChartListener) {
        window.__stafDashboardChartListener = true;
        window.addEventListener('dashboard-updated', (e) => {
            const d = Array.isArray(e.detail) ? e.detail[0] : e.detail;
            setTimeout(() => renderStafCharts(d), 20);
        });
    }
})();
</script>
@endpush

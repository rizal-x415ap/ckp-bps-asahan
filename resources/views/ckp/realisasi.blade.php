@extends('layouts.app')

@section('title', 'Realisasi CKP (CKP-R)')

@section('content')

@php
    $canLinkTeamTargets = auth()->user()->isKasi() && ($hasKasiSubordinates ?? false);
    $teamPickerData = $teamActivityPicker ?? ['teams' => [], 'groups' => []];
    $ownTargetsPayload = $targets->mapWithKeys(function ($t) {
        return [
            (int) $t->id => [
                'id' => (int) $t->id,
                'uraian' => $t->uraian_kegiatan,
                'satuan' => $t->satuan,
                'target' => (float) $t->target_kuantitas,
                'linkedKeys' => $t->getSelectedTeamActivityKeys(),
            ],
        ];
    });
@endphp

<script>
    window.__ckpRealTeams = @json($teamPickerData['teams'] ?? []);
    window.__ckpRealGroups = @json($teamPickerData['groups'] ?? []);
    window.__ckpRealOwnMap = @json($ownTargetsPayload);
</script>
@include('ckp.partials.link_tim_js')

<div class="space-y-6" x-data="{
    ...window.ckpLinkTimMixin('__ckpRealTeams', '__ckpRealGroups', '__ckpRealOwnMap'),
    searchQuery: '',
    jenisFilter: '',
    capaianFilter: '',
    matchesRealisasi(uraian, kode, satuan, jenis, persen) {
        const q = this.searchQuery.toLowerCase().trim();
        const matchText = !q || (uraian && uraian.toLowerCase().includes(q)) || (kode && kode.toLowerCase().includes(q)) || (satuan && satuan.toLowerCase().includes(q));
        const matchJenis = !this.jenisFilter || (jenis && jenis.toLowerCase() === this.jenisFilter.toLowerCase());
        let matchCapaian = true;
        if (this.capaianFilter === 'tercapai') {
            matchCapaian = persen >= 100;
        } else if (this.capaianFilter === 'belum') {
            matchCapaian = persen < 100;
        }
        return matchText && matchJenis && matchCapaian;
    },
    resetRealisasiFilters() {
        this.searchQuery = '';
        this.jenisFilter = '';
        this.capaianFilter = '';
    }
}">

    <!-- Header & Month Filter -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Capaian Kinerja Pegawai (CKP-R)</h1>
            <p class="text-xs sm:text-sm text-slate-500">Pencatatan realisasi kuantitas dan kualitas hasil pelaksanaan kegiatan</p>
        </div>

        <form action="{{ route('ckp.realisasi.index') }}" method="GET" class="flex items-center shrink-0">
            <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <span>Periode:</span>
                </div>
                <select name="bulan" onchange="this.form.submit()" class="py-1.5 pl-3 pr-7 text-xs font-bold text-slate-800 bg-white border-0 border-r border-slate-200 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors">
                    @foreach($bulanNames as $num => $nama)
                        <option value="{{ $num }}" {{ $bulan == $num ? 'selected' : '' }}>{{ $nama }}</option>
                    @endforeach
                </select>
                <select name="tahun" onchange="this.form.submit()" class="py-1.5 pl-3 pr-7 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors">
                    @foreach(\App\Models\CkpTarget::getAvailableYears() as $y)
                        <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    <!-- Status Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
        <div class="flex items-center gap-3">
            <span class="text-xs font-medium text-slate-500">Status Realisasi {{ $bulanNames[$bulan] }} {{ $tahun }}:</span>
            @if($penilaian->status_realisasi === 'disetujui')
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Telah Dinilai & Disetujui Atasan
                </span>
            @elseif($penilaian->status_realisasi === 'ditolak')
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800">
                    <span class="w-2 h-2 rounded-full bg-red-500"></span> Ditolak / Perlu Perbaikan
                </span>
            @elseif($penilaian->status_realisasi === 'diajukan')
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                    <span class="w-2 h-2 rounded-full bg-blue-500"></span> Menunggu Penilaian Atasan
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                    <span class="w-2 h-2 rounded-full bg-slate-400"></span> Belum Diajukan (Draft)
                </span>
            @endif
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('ckp.cetak.realisasi', ['user' => auth()->id(), 'bulan' => $bulan, 'tahun' => $tahun]) }}" 
               target="_blank"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-all">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                <span>Cetak CKP-R</span>
            </a>
        </div>
    </div>

    @if($penilaian->status_realisasi === 'ditolak' && !empty($penilaian->catatan_atasan))
    <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-900 flex items-start gap-3 shadow-xs">
        <div class="w-9 h-9 rounded-xl bg-red-600 text-white flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
        </div>
        <div class="text-xs space-y-1">
            <h4 class="font-bold text-red-900">Realisasi CKP-R Dikembalikan oleh Atasan Penilai</h4>
            <p class="text-red-800"><strong>Keterangan / Alasan Penolakan:</strong> {{ $penilaian->catatan_atasan }}</p>
            <p class="text-[11px] text-red-700">Silakan perbaiki realisasi di bawah ini, lalu klik <strong>Simpan Realisasi</strong> dan <strong>Ajukan Realisasi ke Atasan</strong> kembali.</p>
        </div>
    </div>
    @endif

    @if($targets->isEmpty())
    <div class="bg-white rounded-2xl p-12 text-center border border-slate-200/80 shadow-sm space-y-3">
        <svg class="w-12 h-12 text-slate-300 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
        <h3 class="text-sm font-bold text-slate-700">Belum Ada Target Kegiatan di Bulan {{ $bulanNames[$bulan] }} {{ $tahun }}</h3>
        @if(auth()->user()->isStaf())
            <p class="text-xs text-slate-500 max-w-md mx-auto">Target kegiatan bulanan ditetapkan oleh Ketua Tim. Silakan konfirmasi atau tunggu penetapan target kegiatan dari Ketua Tim Anda untuk bulan ini.</p>
        @else
            <p class="text-xs text-slate-400 max-w-sm mx-auto">Realisasi hanya dapat diisi setelah target kegiatan (CKP-T) ditetapkan terlebih dahulu.</p>
            <a href="{{ route('ckp.target.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-semibold shadow-sm">
                Buka Halaman Penetapan Target CKP-T &rarr;
            </a>
        @endif
    </div>
    @else

    <form action="{{ route('ckp.realisasi.store') }}" method="POST" class="space-y-4">
        @csrf
        <input type="hidden" name="bulan" value="{{ $bulan }}">
        <input type="hidden" name="tahun" value="{{ $tahun }}">

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <!-- Filter & Search Toolbar (Bagian Atas Tabel Realisasi) -->
            <div class="p-3.5 sm:p-4 bg-slate-50/80 border-b border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex flex-1 flex-wrap items-center gap-2">
                    <!-- Search Box -->
                    <div class="relative flex-1 min-w-[200px] max-w-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <input type="text" 
                               x-model="searchQuery" 
                               placeholder="Cari uraian kegiatan, kode butir, satuan..." 
                               class="w-full pl-9 pr-8 py-2 rounded-xl bg-white border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all shadow-sm">
                        <button type="button" 
                                x-show="searchQuery" 
                                @click="searchQuery = ''" 
                                class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                        </button>
                    </div>

                    <!-- Filter Jenis -->
                    <select x-model="jenisFilter" 
                            class="py-2 px-3 rounded-xl bg-white border border-slate-200 text-xs font-medium text-slate-700 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Jenis</option>
                        <option value="utama">Utama</option>
                        <option value="tambahan">Tambahan</option>
                    </select>

                    <!-- Filter Capaian -->
                    <select x-model="capaianFilter" 
                            class="py-2 px-3 rounded-xl bg-white border border-slate-200 text-xs font-medium text-slate-700 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua % Capaian</option>
                        <option value="tercapai">Tercapai (&ge; 100%)</option>
                        <option value="belum">Belum Tercapai (&lt; 100%)</option>
                    </select>

                    <!-- Reset Button -->
                    <button type="button" 
                            x-show="searchQuery || jenisFilter || capaianFilter" 
                            @click="resetRealisasiFilters()" 
                            class="inline-flex items-center gap-1 py-2 px-3 rounded-xl bg-slate-200/80 hover:bg-slate-300 text-slate-700 text-xs font-semibold transition-colors shadow-sm" 
                            x-cloak>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        <span>Reset</span>
                    </button>
                </div>

                <div class="text-[11px] font-medium text-slate-500 shrink-0">
                    Total: <strong class="text-slate-800">{{ $targets->count() }}</strong> Kegiatan
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                            <th class="py-3 px-3 text-center w-10">No</th>
                            <th class="py-3 px-3.5 min-w-[240px]">Uraian Kegiatan</th>
                            <th class="py-3 px-3 text-center">Satuan</th>
                            <th class="py-3 px-3 text-center">Target</th>
                            <th class="py-3 px-3 text-center min-w-[100px]">Realisasi</th>
                            <th class="py-3 px-3 text-center">% Capaian</th>
                            <th class="py-3 px-3 text-center min-w-[90px]">Kualitas (%)</th>
                            <th class="py-3 px-3 text-center">AK Target</th>
                            <th class="py-3 px-3 text-center">AK Realisasi</th>
                            <th class="py-3 px-3.5 min-w-[180px]">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($targets as $index => $t)
                        @php
                            $teamSummary = $t->getTeamProgressSummary();
                            $isRowApproved = ($penilaian->status_realisasi === 'disetujui') || ($t->realisasi?->status === 'disetujui');
                            $realQtyVal = (float) ($t->realisasi?->realisasi_kuantitas ?? 0);
                            $realQtyFormatted = fmod($realQtyVal, 1) == 0.0 ? number_format($realQtyVal, 0) : number_format($realQtyVal, 2);
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors"
                            x-show="matchesRealisasi('{{ addslashes($t->uraian_kegiatan) }}', '{{ addslashes($t->kode_butir ?? '') }}', '{{ addslashes($t->satuan) }}', '{{ $t->jenis }}', {{ $t->realisasi?->persen_kuantitas ?? 0 }})">
                            <td class="py-3 px-3 text-center font-bold text-slate-500">{{ $index + 1 }}</td>
                            <td class="py-3 px-3.5" x-data="{ showDetails: false }">
                                <span class="font-bold text-slate-800 block">{{ $t->uraian_kegiatan }}</span>
                                <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $t->kode_butir ?: '-' }} &bull; {{ ucfirst($t->jenis) }}</span>
                                    @if($t->timKerja)
                                        <span class="inline-flex px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                            Tim: {{ $t->timKerja->singkatan ?: $t->timKerja->nama_tim }}
                                        </span>
                                    @endif
                                    @if($t->realisasi?->status === 'disetujui')
                                        <span class="inline-flex px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-emerald-100 text-emerald-800">
                                            &check; Disetujui
                                        </span>
                                    @elseif($t->realisasi?->status === 'ditolak')
                                        <span class="inline-flex px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-red-100 text-red-800">
                                            &times; Ditolak
                                        </span>
                                    @endif
                                </div>

                                @if($teamSummary['is_linked'] || ($canLinkTeamTargets && $penilaian->status_realisasi !== 'disetujui'))
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    @if($teamSummary['is_linked'])
                                        @php
                                            $sumRealFmt = fmod($teamSummary['sum_realisasi'], 1) == 0.0 ? number_format($teamSummary['sum_realisasi'], 0) : number_format($teamSummary['sum_realisasi'], 2);
                                            $sumTgtFmt = fmod($teamSummary['sum_target'], 1) == 0.0 ? number_format($teamSummary['sum_target'], 0) : number_format($teamSummary['sum_target'], 2);
                                        @endphp
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                                            @if(!empty($teamSummary['rule_labels']))
                                                {{ implode(', ', $teamSummary['rule_labels']) }} ({{ $teamSummary['count'] }} Anggota &bull; Total Realisasi: {{ $sumRealFmt }})
                                            @else
                                                Gabungan Tim ({{ $teamSummary['count'] }} Target: Total Realisasi {{ $sumRealFmt }})
                                            @endif
                                        </span>
                                        <button type="button"
                                                @click="showDetails = !showDetails"
                                                class="text-[10px] font-semibold text-indigo-600 hover:text-indigo-800 underline">
                                            <span x-text="showDetails ? 'Tutup Rincian' : 'Rincian Anggota'"></span>
                                        </button>
                                    @endif

                                    @if($canLinkTeamTargets && $penilaian->status_realisasi !== 'disetujui')
                                        <button type="button"
                                                @click="openLinkTimModal({{ $t->id }})"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[10px] font-bold transition-colors">
                                            {{ $teamSummary['is_linked'] ? 'Ubah Target Tim' : 'Pilih Target Tim' }}
                                        </button>
                                    @endif
                                </div>

                                @if($teamSummary['is_linked'])
                                <div x-show="showDetails" x-cloak class="mt-2 p-2 rounded-lg bg-slate-50 border border-slate-200 space-y-1">
                                    @foreach($teamSummary['details'] as $dt)
                                        <div class="flex items-center justify-between gap-2 text-[10px] text-slate-600">
                                            <span class="truncate"><strong class="text-slate-800">{{ $dt['user_name'] }}</strong> &mdash; {{ $dt['uraian'] }}</span>
                                            <span class="font-mono font-bold text-slate-700 shrink-0">{{ $dt['realisasi_qty'] }}/{{ $dt['target_qty'] }} {{ $dt['satuan'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                                @endif
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center text-slate-600">{{ $t->satuan }}</td>
                            <td class="py-3 px-3 text-center font-bold text-slate-800">{{ number_format($t->target_kuantitas, 0) }}</td>
                            
                            <!-- Input Realisasi Kuantitas -->
                            <td class="py-2 px-2 text-center">
                                @if($teamSummary['is_linked'])
                                    <div class="inline-flex flex-col items-center">
                                        <span class="px-2.5 py-1 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-800 font-bold text-xs">
                                            {{ $realQtyFormatted }}
                                        </span>
                                        <span class="text-[9px] text-indigo-600 font-semibold mt-0.5">Otomatis dari tim</span>
                                    </div>
                                    @if(!$isRowApproved)
                                        <input type="hidden" name="items[{{ $t->id }}][realisasi_kuantitas]" value="{{ $t->realisasi?->realisasi_kuantitas ?? 0 }}">
                                    @endif
                                @elseif(!$isRowApproved)
                                <input type="number" 
                                       step="1" 
                                       min="0"
                                       name="items[{{ $t->id }}][realisasi_kuantitas]" 
                                       value="{{ $t->realisasi ? (fmod((float) $t->realisasi->realisasi_kuantitas, 1) == 0.0 ? number_format((float) $t->realisasi->realisasi_kuantitas, 0, '.', '') : (float) $t->realisasi->realisasi_kuantitas) : 0 }}"
                                       class="w-20 px-2 py-1 text-center font-bold rounded-lg border border-slate-300 text-xs focus:ring-1 focus:ring-blue-500">
                                @else
                                <span class="font-bold text-slate-800">{{ $realQtyFormatted }}</span>
                                @endif
                            </td>

                            <!-- Persen Capaian -->
                            <td class="py-3 px-3 text-center font-bold {{ ($t->realisasi?->persen_kuantitas ?? 0) >= 100 ? 'text-emerald-600' : 'text-amber-600' }}">
                                {{ number_format($t->realisasi?->persen_kuantitas ?? 0, 1) }}%
                            </td>

                            <!-- Input Kualitas -->
                            <td class="py-2 px-2 text-center">
                                @if(!$isRowApproved)
                                <input type="number" 
                                       step="1" 
                                       min="0"
                                       max="100"
                                       name="items[{{ $t->id }}][kualitas]" 
                                       value="{{ $t->realisasi?->kualitas ?? 100 }}"
                                       class="w-16 px-2 py-1 text-center font-bold rounded-lg border border-slate-300 text-xs focus:ring-1 focus:ring-blue-500">
                                @else
                                <span class="font-bold text-slate-800">{{ number_format($t->realisasi?->kualitas ?? 100, 0) }}%</span>
                                @endif
                            </td>

                            <td class="py-3 px-3 text-center text-slate-600">{{ number_format($t->angka_kredit, 4) }}</td>
                            <td class="py-3 px-3 text-center font-bold text-blue-600">
                                {{ number_format($t->realisasi?->angka_kredit_riil ?? $t->angka_kredit, 4) }}
                            </td>

                            <!-- Input Keterangan -->
                            <td class="py-2 px-3">
                                @if(!$isRowApproved)
                                <input type="text" 
                                       name="items[{{ $t->id }}][keterangan]" 
                                       value="{{ $t->realisasi?->keterangan ?? '' }}" 
                                       placeholder="Bukti fisik / laporan..."
                                       class="w-full px-2 py-1 rounded-lg border border-slate-300 text-xs focus:ring-1 focus:ring-blue-500">
                                @else
                                <span class="text-slate-600">{{ $t->realisasi?->keterangan ?: '-' }}</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-50 font-bold border-t border-slate-200 text-slate-800">
                            <td colspan="7" class="py-3 px-3.5 text-right uppercase">Total Angka Kredit Realisasi:</td>
                            <td class="py-3 px-3 text-center text-slate-500">{{ number_format($totalAkTarget, 4) }}</td>
                            <td class="py-3 px-3 text-center text-blue-700 font-extrabold text-sm">{{ number_format($totalAkRealisasi, 4) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if($penilaian->status_realisasi !== 'disetujui')
            <div class="p-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-slate-500">
                    Pastikan menyimpan perubahan data realisasi sebelum mengajukan ke atasan penilai.
                </p>
                <div class="flex items-center gap-2">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-all">
                        Simpan Realisasi
                    </button>
                </div>
            </div>
            @endif
        </div>
    </form>

    @if($penilaian->status_realisasi !== 'disetujui')
    <div class="flex justify-end">
        <form action="{{ route('ckp.realisasi.ajukan') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin mengajukan realisasi CKP-R ini ke atasan penilai?')">
            @csrf
            <input type="hidden" name="bulan" value="{{ $bulan }}">
            <input type="hidden" name="tahun" value="{{ $tahun }}">
            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-md shadow-emerald-600/20 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span>Ajukan Realisasi ke Atasan</span>
            </button>
        </form>
    </div>
    @endif

    @endif

    @if($canLinkTeamTargets)
        @include('ckp.partials.link_tim_modal', ['redirectTo' => 'realisasi'])
    @endif

</div>

@endsection

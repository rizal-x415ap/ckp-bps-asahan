@extends('layouts.app')

@section('title', 'Persetujuan & Penilaian CKP')

@section('content')

<div class="space-y-6">

    <!-- Header & Filter -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Persetujuan & Penilaian CKP</h1>
            <p class="text-xs sm:text-sm text-slate-500">Evaluasi dan persetujuan capaian kinerja bulanan staf BPS Asahan</p>
        </div>

        <form action="{{ route('ckp.approval.index') }}" method="GET" class="flex flex-wrap items-center gap-2 bg-white p-1.5 rounded-xl border border-slate-200/80 shadow-sm shrink-0">
            @if(auth()->user()->isKasi())
                <div class="px-3 py-1.5 rounded-lg bg-blue-50 border border-blue-200 text-xs font-bold text-blue-800 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <span>Tim: {{ auth()->user()->led_tim_kerja_display !== '-' ? auth()->user()->led_tim_kerja_display : (auth()->user()->unitKerja?->nama_panjang ?? 'Subbagian') }}</span>
                </div>
            @else
                <select name="filter_pegawai" onchange="this.form.submit()" class="bg-slate-50 text-slate-800 text-xs font-semibold rounded-lg px-3 py-2 border border-slate-200">
                    <option value="kepala_tim" {{ ($filterPegawai ?? '') === 'kepala_tim' ? 'selected' : '' }}>Kepala Tim (Kasi)</option>
                    <option value="semua" {{ ($filterPegawai ?? '') === 'semua' ? 'selected' : '' }}>Seluruh Pegawai</option>
                </select>
            @endif
            <select name="bulan" onchange="this.form.submit()" class="bg-slate-50 text-slate-800 text-xs font-semibold rounded-lg px-3 py-2 border border-slate-200">
                @foreach($bulanNames as $num => $nama)
                    <option value="{{ $num }}" {{ $bulan == $num ? 'selected' : '' }}>{{ $nama }}</option>
                @endforeach
            </select>
            <select name="tahun" onchange="this.form.submit()" class="bg-slate-50 text-slate-800 text-xs font-semibold rounded-lg px-3 py-2 border border-slate-200">
                @foreach(\App\Models\CkpTarget::getAvailableYears() as $y)
                    <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <!-- Table of Employees for Approval -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden" 
         x-data="{
             searchQuery: '',
             statusTarget: '',
             statusRealisasi: '',
             timKerja: '',
             matches(name, nip, tim, sTarget, sRealisasi) {
                 const q = this.searchQuery.toLowerCase().trim();
                 const matchText = !q || name.toLowerCase().includes(q) || nip.toLowerCase().includes(q);
                 const matchTarget = !this.statusTarget || sTarget === this.statusTarget;
                 const matchRealisasi = !this.statusRealisasi || sRealisasi === this.statusRealisasi;
                 const matchTim = !this.timKerja || (tim && tim.split('|').includes(this.timKerja));
                 return matchText && matchTarget && matchRealisasi && matchTim;
             },
             resetFilters() {
                 this.searchQuery = '';
                 this.statusTarget = '';
                 this.statusRealisasi = '';
                 this.timKerja = '';
             }
         }">

        <!-- Filter & Search Toolbar (Bagian Atas Tabel) -->
        <div class="p-3.5 sm:p-4 bg-slate-50/80 border-b border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-1 flex-wrap items-center gap-2">
                <!-- Search Box -->
                <div class="relative flex-1 min-w-[200px] max-w-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input type="text" 
                           x-model="searchQuery" 
                           placeholder="Cari nama pegawai atau NIP..." 
                           class="w-full pl-9 pr-8 py-2 rounded-xl bg-white border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all shadow-sm">
                    <button type="button" 
                            x-show="searchQuery" 
                            @click="searchQuery = ''" 
                            class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                    </button>
                </div>

                <!-- Filter Status Target -->
                <select x-model="statusTarget" 
                        class="py-2 px-3 rounded-xl bg-white border border-slate-200 text-xs font-medium text-slate-700 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Status Target</option>
                    <option value="diajukan">Menunggu Persetujuan</option>
                    <option value="disetujui">Target Disetujui</option>
                    <option value="draft">Masih Draft</option>
                </select>

                <!-- Filter Status Realisasi -->
                <select x-model="statusRealisasi" 
                        class="py-2 px-3 rounded-xl bg-white border border-slate-200 text-xs font-medium text-slate-700 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Status Realisasi</option>
                    <option value="diajukan">Perlu Dinilai</option>
                    <option value="disetujui">Realisasi Disetujui</option>
                    <option value="ditolak">Ditolak / Revisi</option>
                    <option value="draft">Belum Diajukan / Ada</option>
                </select>

                <!-- Filter Tim Kerja -->
                <select x-model="timKerja" 
                        class="py-2 px-3 rounded-xl bg-white border border-slate-200 text-xs font-medium text-slate-700 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Tim Kerja</option>
                    @foreach($timKerjaList as $tk)
                        <option value="{{ $tk }}">{{ $tk }}</option>
                    @endforeach
                </select>

                <!-- Reset Filter Button -->
                <button type="button" 
                        x-show="searchQuery || statusTarget || statusRealisasi || timKerja" 
                        @click="resetFilters()" 
                        class="inline-flex items-center gap-1 py-2 px-3 rounded-xl bg-slate-200/80 hover:bg-slate-300 text-slate-700 text-xs font-semibold transition-colors shadow-sm" 
                        x-cloak>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                    <span>Reset</span>
                </button>
            </div>

            <div class="text-[11px] font-medium text-slate-500 shrink-0">
                Menampilkan: <strong class="text-slate-800">{{ count($users) }}</strong> Pegawai
            </div>
        </div>

        <!-- Table Content -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-3 text-center w-10">No</th>
                        <th class="py-3 px-3.5 min-w-[220px]">Nama Pegawai</th>
                        <th class="py-3 px-3.5 whitespace-nowrap">Tim Kerja</th>
                        <th class="py-3 px-3 text-center">Jumlah Target</th>
                        <th class="py-3 px-3 text-center">Total AK</th>
                        <th class="py-3 px-3 text-center">Status Target</th>
                        <th class="py-3 px-3 text-center">Status Realisasi</th>
                        <th class="py-3 px-3 text-center">Nilai CKP</th>
                        <th class="py-3 px-3.5 text-center min-w-[120px]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $idx => $u)
                    @php
                        $pen = $penilaians->get($u->id);
                        $tCount = $targetCounts->get($u->id);
                        $sTarget = $pen?->status_target ?? 'draft';
                        $sRealisasi = $pen?->status_realisasi ?? 'draft';
                        $uTimList = $u->tim_kerja_list;
                        $uTimFilterStr = implode('|', $uTimList);
                    @endphp
                    <tr x-show="matches('{{ addslashes($u->nama_lengkap) }}', '{{ $u->nipbaru ?: $u->niplama }}', '{{ addslashes($uTimFilterStr) }}', '{{ $sTarget }}', '{{ $sRealisasi }}')"
                        class="hover:bg-slate-50/70 transition-colors">
                        <td class="py-3 px-3 text-center font-bold text-slate-500">{{ $idx + 1 }}</td>
                        <td class="py-3 px-3.5">
                            <span class="font-bold text-slate-900 block">{{ $u->nama_lengkap }}</span>
                            <span class="text-[10px] text-slate-400 font-mono">NIP: {{ $u->nipbaru ?: $u->niplama }}</span>
                        </td>
                        <td class="py-3 px-3.5 text-slate-700 min-w-[140px]">
                            @if($u->pegawai && $u->pegawai->timKerjas->isNotEmpty())
                                <div class="flex flex-wrap gap-1">
                                    @foreach($u->pegawai->timKerjas as $tkItem)
                                        <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-100" title="{{ $tkItem->nama_tim }}">
                                            {{ $tkItem->singkatan ?: $tkItem->nama_tim }}
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                {{ $u->tim_kerja ?: '-' }}
                            @endif
                        </td>
                        <td class="py-3 px-3 text-center font-bold text-slate-800">
                            {{ $tCount ? $tCount->count : 0 }} Kegiatan
                        </td>
                        <td class="py-3 px-3 text-center font-bold text-blue-600">
                            {{ number_format($tCount ? $tCount->total_ak : 0, 4) }}
                        </td>
                        <td class="py-3 px-3 text-center">
                            @if($sTarget === 'disetujui')
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Disetujui</span>
                            @elseif($sTarget === 'diajukan')
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 animate-pulse">Menunggu</span>
                            @else
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Draft</span>
                            @endif
                        </td>
                        <td class="py-3 px-3 text-center">
                            @if($sRealisasi === 'disetujui')
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Disetujui</span>
                            @elseif($sRealisasi === 'ditolak')
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-800">Ditolak</span>
                            @elseif($sRealisasi === 'diajukan')
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 animate-pulse">Perlu Dinilai</span>
                            @else
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Belum Ada</span>
                            @endif
                        </td>
                        <td class="py-3 px-3 text-center font-extrabold text-sm {{ ($pen?->capaian_kinerja ?? 0) >= 90 ? 'text-emerald-600' : 'text-slate-800' }}">
                            {{ $pen && $pen->status_realisasi === 'disetujui' ? number_format($pen->capaian_kinerja, 2) : '-' }}
                        </td>
                        <td class="py-3 px-3.5 text-center">
                            <a href="{{ route('ckp.approval.detail', [$u->id, $bulan, $tahun]) }}" 
                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-[11px] transition-colors">
                                <span>Periksa & Nilai</span> &rarr;
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>

@endsection

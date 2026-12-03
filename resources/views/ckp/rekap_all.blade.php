@extends('layouts.app')

@section('title', 'Rekapitulasi CKP Seluruh Pegawai')

@section('content')
<div class="space-y-6">

    <!-- Top Card Header -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-800">Rekapitulasi CKP Pegawai (12 Bulan)</h2>
            <p class="text-xs text-slate-500">Matriks capaian kinerja seluruh 34 pegawai BPS Kabupaten Asahan (1207)</p>
        </div>

        <div class="flex items-center gap-2.5">
            <form method="GET" action="{{ route('ckp.rekap-all') }}" class="flex items-center">
                <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                    <label for="tahun" class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        <span>Tahun:</span>
                    </label>
                    <select name="tahun" id="tahun" onchange="this.form.submit()" 
                            class="py-1.5 pl-3 pr-7 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors">
                        @foreach($arrayTahun as $y)
                            <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            <a href="{{ route('ckp.cetak.rekap', ['tahun' => $tahun]) }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold shadow-xs border border-slate-300 transition-colors">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                <span>Cetak Rekap</span>
            </a>
        </div>
    </div>

    @php
        $timKerjaList = isset($timKerjaList) && $timKerjaList->isNotEmpty()
            ? $timKerjaList
            : $users->flatMap(fn($u) => $u->tim_kerja_list)->filter()->unique()->values();
    @endphp

    <!-- Matrix Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden"
         x-data="{
             searchQuery: '',
             timKerjaFilter: '',
             matchesRekap(nama, nip, tim) {
                 const q = this.searchQuery.toLowerCase().trim();
                 const matchText = !q || (nama && nama.toLowerCase().includes(q)) || (nip && nip.toLowerCase().includes(q));
                 const matchTim = !this.timKerjaFilter || (tim && tim.toLowerCase().split('|').includes(this.timKerjaFilter.toLowerCase()));
                 return matchText && matchTim;
             },
             resetRekapFilters() {
                 this.searchQuery = '';
                 this.timKerjaFilter = '';
             }
         }">

        <!-- Filter & Search Toolbar (Bagian Atas Tabel Rekap) -->
        <div class="p-3.5 sm:p-4 bg-slate-50/80 border-b border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-1 flex-wrap items-center gap-2">
                <!-- Search Box -->
                <div class="relative flex-1 min-w-[200px] max-w-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input type="text" 
                           x-model="searchQuery" 
                           placeholder="Cari nama pegawai, NIP..." 
                           class="w-full pl-9 pr-8 py-2 rounded-xl bg-white border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all shadow-sm">
                    <button type="button" 
                            x-show="searchQuery" 
                            @click="searchQuery = ''" 
                            class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                    </button>
                </div>

                <!-- Filter Tim Kerja -->
                @if($timKerjaList->isNotEmpty())
                <select x-model="timKerjaFilter" 
                        class="py-2 px-3 rounded-xl bg-white border border-slate-200 text-xs font-medium text-slate-700 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Tim Kerja</option>
                    @foreach($timKerjaList as $tk)
                        <option value="{{ $tk }}">{{ $tk }}</option>
                    @endforeach
                </select>
                @endif

                <!-- Reset Button -->
                <button type="button" 
                        x-show="searchQuery || timKerjaFilter" 
                        @click="resetRekapFilters()" 
                        class="inline-flex items-center gap-1 py-2 px-3 rounded-xl bg-slate-200/80 hover:bg-slate-300 text-slate-700 text-xs font-semibold transition-colors shadow-sm" 
                        x-cloak>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                    <span>Reset</span>
                </button>
            </div>

            <div class="text-[11px] font-medium text-slate-500 shrink-0">
                Total: <strong class="text-slate-800">{{ $users->count() }}</strong> Pegawai
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100/80 border-b border-slate-200 text-slate-700 font-semibold">
                        <th class="py-3 px-3 text-center w-10">No</th>
                        <th class="py-3 px-4 min-w-[200px]">Nama Pegawai</th>
                        <th class="py-3 px-2 text-center w-12">Jan</th>
                        <th class="py-3 px-2 text-center w-12">Feb</th>
                        <th class="py-3 px-2 text-center w-12">Mar</th>
                        <th class="py-3 px-2 text-center w-12">Apr</th>
                        <th class="py-3 px-2 text-center w-12">Mei</th>
                        <th class="py-3 px-2 text-center w-12">Jun</th>
                        <th class="py-3 px-2 text-center w-12">Jul</th>
                        <th class="py-3 px-2 text-center w-12">Ags</th>
                        <th class="py-3 px-2 text-center w-12">Sep</th>
                        <th class="py-3 px-2 text-center w-12">Okt</th>
                        <th class="py-3 px-2 text-center w-12">Nov</th>
                        <th class="py-3 px-2 text-center w-12">Des</th>
                        <th class="py-3 px-3 text-center w-16 bg-blue-50/70 text-blue-900 font-bold">Rata2</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $idx => $u)
                    @php
                        $rowData = $rekapMatrix[$u->id] ?? null;
                        $scores = $rowData['scores'] ?? [];
                        $avg = $rowData['rata_tahunan'] ?? 0.0;
                        $uTimFilter = implode('|', $u->tim_kerja_list);
                        $uTimDisplay = $u->tim_kerja_display !== '-' ? $u->tim_kerja_display : ($u->unitKerja?->nama_pendek ?: '-');
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition-colors"
                        x-show="matchesRekap('{{ addslashes($u->nama_lengkap) }}', '{{ addslashes($u->nipbaru ?? '') }}', '{{ addslashes($uTimFilter ?: $uTimDisplay) }}')">
                        <td class="py-2.5 px-3 text-center text-slate-500 font-medium">{{ $idx + 1 }}</td>
                        <td class="py-2.5 px-4 font-semibold text-slate-800">
                            <div>{{ $u->nama_lengkap }}</div>
                            <div class="text-[10px] text-slate-500 font-normal">{{ $uTimDisplay }}</div>
                        </td>

                        @for($m = 1; $m <= 12; $m++)
                        @php
                            $val = $scores[$m] ?? 0.0;
                        @endphp
                        <td class="py-2.5 px-2 text-center font-medium {{ $val > 0 ? ($val >= 85 ? 'text-emerald-700 bg-emerald-50/40' : 'text-blue-700 bg-blue-50/30') : 'text-slate-300' }}">
                            {{ $val > 0 ? number_format($val, 1) : '-' }}
                        </td>
                        @endfor

                        <td class="py-2.5 px-3 text-center font-extrabold bg-blue-50/70 {{ $avg >= 85 ? 'text-emerald-700' : ($avg > 0 ? 'text-blue-800' : 'text-slate-400') }}">
                            {{ $avg > 0 ? number_format($avg, 1) : '-' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

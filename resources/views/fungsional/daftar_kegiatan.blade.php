@extends('layouts.app')

@section('title', 'Daftar Kegiatan & Butir Angka Kredit')

@section('content')
@php
    $detailPayload = $kegiatans->getCollection()->mapWithKeys(function ($k) use ($jenjangKode) {
        return [
            (int) $k->id => [
                'id' => (int) $k->id,
                'kode_kegiatan' => $k->kode_kegiatan ?: '-',
                'nama_kegiatan' => $k->nama_kegiatan,
                'unit_kerja' => $k->unitKerja?->nama_panjang ?? 'Umum',
                'satuan' => $k->satuan ?: 'Dokumen',
                'bukti_fisik' => $k->bukti_fisik ?: '-',
                'ak_user' => $k->getAngkaKreditForJenjang($jenjangKode),
                'angka_kredit' => (float) $k->angka_kredit,
                'pelaksana_pemula' => (float) ($k->pelaksana_pemula ?? 0),
                'pelaksana' => (float) ($k->pelaksana ?? 0),
                'pelaksana_lanjutan' => (float) ($k->pelaksana_lanjutan ?? 0),
                'penyelia' => (float) ($k->penyelia ?? 0),
                'pertama' => (float) ($k->pertama ?? 0),
                'muda' => (float) ($k->muda ?? 0),
                'madya' => (float) ($k->madya ?? 0),
                'utama' => (float) ($k->utama ?? 0),
            ],
        ];
    });
@endphp

<script>
    window.__fungsionalKegMap = @json($detailPayload);
</script>

<div class="space-y-6" x-data="{
    detailOpen: false,
    detailItem: {},
    kegMap: window.__fungsionalKegMap || {},
    copiedId: null,
    openDetail(id) {
        const item = this.kegMap[id] || this.kegMap[String(id)];
        if (!item) return;
        this.detailItem = item;
        this.detailOpen = true;
    },
    async copyText(text, key) {
        try {
            await navigator.clipboard.writeText(text || '');
            this.copiedId = key;
            setTimeout(() => {
                if (this.copiedId === key) this.copiedId = null;
            }, 1500);
        } catch (e) {
            console.error(e);
        }
    }
}">

    <!-- Page Header & Shortcut -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                    Menu Fungsional
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                    Total Database: {{ number_format($totalSemuaKegiatan, 0, ',', '.') }} Kegiatan
                </span>
                @if($user->jabatanFungsional)
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    Jabatan Anda: {{ $user->jabatanFungsional->nama }}
                </span>
                @endif
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight mt-1.5">
                Daftar Referensi Kegiatan & Angka Kredit
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Cari butir kegiatan, satuan, bukti fisik, dan angka kredit untuk acuan pengisian Target CKP (CKP-T) maupun SKP Tahunan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('skp.index') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                <span>Buka SKP Tahunan</span>
            </a>
            <a href="{{ route('ckp.target.index') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-colors">
                <span>Buka Target CKP-T</span>
            </a>
        </div>
    </div>

    <!-- Search & Advanced Filters -->
    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-sm">
        <form action="{{ route('fungsional.daftar-kegiatan') }}" method="GET" class="space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                <!-- Search Keyword -->
                <div class="md:col-span-5">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Cari Kata Kunci (Multi-kata)</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <input type="text"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Contoh: sakernas, kuesioner, kode butir 2726, dokumen..."
                               class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    </div>
                </div>

                <!-- Tim Kerja / Subject Matter -->
                <div class="md:col-span-3">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Subject Matter / Tim</label>
                    <select name="unit_kerja" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        <option value="">-- Semua Tim Kerja --</option>
                        @foreach($unitKerjas as $u)
                            <option value="{{ $u->kode }}" {{ (string) $unitKerjaFilter === (string) $u->kode ? 'selected' : '' }}>
                                {{ $u->nama_pendek }} - {{ $u->nama_panjang }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Jenjang Fungsional -->
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Filter Jenjang AK</label>
                    <select name="jenjang" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        <option value="">Semua Jenjang</option>
                        @if($jenjangKode)
                            <option value="sesuai_saya" {{ $jenjangFilter === 'sesuai_saya' ? 'selected' : '' }}>Sesuai Jabatan Saya</option>
                        @endif
                        <option value="pelaksana" {{ $jenjangFilter === 'pelaksana' ? 'selected' : '' }}>Terampil / Pelaksana</option>
                        <option value="pelaksana_lanjutan" {{ $jenjangFilter === 'pelaksana_lanjutan' ? 'selected' : '' }}>Mahir / Pel. Lanjutan</option>
                        <option value="penyelia" {{ $jenjangFilter === 'penyelia' ? 'selected' : '' }}>Penyelia</option>
                        <option value="pertama" {{ $jenjangFilter === 'pertama' ? 'selected' : '' }}>Ahli Pertama</option>
                        <option value="muda" {{ $jenjangFilter === 'muda' ? 'selected' : '' }}>Ahli Muda</option>
                        <option value="madya" {{ $jenjangFilter === 'madya' ? 'selected' : '' }}>Ahli Madya</option>
                    </select>
                </div>

                <!-- Satuan -->
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Satuan</label>
                    <select name="satuan" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        <option value="">Semua Satuan</option>
                        @foreach($satuans as $sat)
                            <option value="{{ $sat }}" {{ $satuanFilter === $sat ? 'selected' : '' }}>{{ $sat }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex items-center gap-1.5">
                        <span class="text-[11px] font-semibold text-slate-500">Urutkan:</span>
                        <select name="sort" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500">
                            <option value="id_asc" {{ $sort === 'id_asc' ? 'selected' : '' }}>Urutan Kode (1 - 4525)</option>
                            <option value="nama_asc" {{ $sort === 'nama_asc' ? 'selected' : '' }}>Nama Kegiatan (A - Z)</option>
                            <option value="nama_desc" {{ $sort === 'nama_desc' ? 'selected' : '' }}>Nama Kegiatan (Z - A)</option>
                            <option value="ak_desc" {{ $sort === 'ak_desc' ? 'selected' : '' }}>AK Terbesar</option>
                            <option value="ak_asc" {{ $sort === 'ak_asc' ? 'selected' : '' }}>AK Terkecil</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-[11px] font-semibold text-slate-500">Tampil:</span>
                        <select name="per_page" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500">
                            @foreach([15, 25, 50, 100] as $pp)
                                <option value="{{ $pp }}" {{ $perPage === $pp ? 'selected' : '' }}>{{ $pp }} / halaman</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    @if($search !== '' || $unitKerjaFilter !== '' || $jenjangFilter !== '' || $satuanFilter !== '' || $sort !== 'id_asc')
                        <a href="{{ route('fungsional.daftar-kegiatan') }}"
                           class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                            Reset Filter
                        </a>
                    @endif
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        <span>Cari &amp; Terapkan</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-4 py-3 bg-slate-50/70 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
            <div>
                Menampilkan <strong>{{ $kegiatans->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $kegiatans->lastItem() ?? 0 }}</strong>
                dari <strong>{{ number_format($kegiatans->total(), 0, ',', '.') }}</strong> kegiatan yang cocok
            </div>
            <div class="text-[11px] text-slate-500">
                Halaman <strong>{{ $kegiatans->currentPage() }}</strong> dari <strong>{{ $kegiatans->lastPage() }}</strong>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-3 w-12 text-center">No</th>
                        <th class="py-3 px-3 whitespace-nowrap">Kode</th>
                        <th class="py-3 px-3.5 min-w-[300px]">Uraian Kegiatan &amp; Bukti Fisik</th>
                        <th class="py-3 px-3">Tim</th>
                        <th class="py-3 px-3 text-center">Satuan</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">AK {{ $jenjangKode ? 'Anda' : 'Standar' }}</th>
                        <th class="py-3 px-3 min-w-[180px]">Rincian AK Jenjang</th>
                        <th class="py-3 px-3 text-center whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($kegiatans as $idx => $k)
                    @php
                        $akUser = $k->getAngkaKreditForJenjang($jenjangKode);
                    @endphp
                    <tr class="hover:bg-slate-50/70 transition-colors align-top">
                        <td class="py-3 px-3 text-center text-slate-400 font-medium">
                            {{ ($kegiatans->currentPage() - 1) * $kegiatans->perPage() + $idx + 1 }}
                        </td>
                        <td class="py-3 px-3 font-mono text-slate-700 font-bold whitespace-nowrap">
                            <div class="flex flex-col items-start gap-1">
                                <span>{{ $k->kode_kegiatan ?: '-' }}</span>
                                @if($k->kode_kegiatan)
                                <button type="button"
                                        @click="copyText('{{ addslashes($k->kode_kegiatan) }}', 'kode-{{ $k->id }}')"
                                        class="text-[10px] font-sans font-semibold px-1.5 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-600">
                                    <span x-text="copiedId === 'kode-{{ $k->id }}' ? 'Tersalin!' : 'Salin Kode'"></span>
                                </button>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 px-3.5">
                            <p class="font-semibold text-slate-900 leading-snug">{{ $k->nama_kegiatan }}</p>
                            @if($k->bukti_fisik)
                                <p class="text-[11px] text-slate-500 mt-1 line-clamp-2">
                                    <span class="font-semibold text-slate-600">Bukti Fisik:</span> {{ $k->bukti_fisik }}
                                </p>
                            @endif
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap">
                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700">
                                {{ $k->unitKerja?->nama_pendek ?? 'Umum' }}
                            </span>
                        </td>
                        <td class="py-3 px-3 text-center text-slate-600 font-medium">
                            {{ $k->satuan ?: 'Dokumen' }}
                        </td>
                        <td class="py-3 px-3 text-center whitespace-nowrap">
                            <span class="font-bold text-blue-700 text-xs">{{ number_format($akUser, 4) }}</span>
                            @if((float) $akUser !== (float) $k->angka_kredit)
                                <span class="block text-[10px] text-slate-400">Std: {{ number_format($k->angka_kredit, 4) }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-3">
                            <div class="flex flex-wrap gap-1 text-[10px]">
                                @if((float) $k->pelaksana > 0)
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200/70">Pel: {{ number_format((float) $k->pelaksana, 3) }}</span>
                                @endif
                                @if((float) $k->pelaksana_lanjutan > 0)
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200/70">Lan: {{ number_format((float) $k->pelaksana_lanjutan, 3) }}</span>
                                @endif
                                @if((float) $k->penyelia > 0)
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200/70">Pen: {{ number_format((float) $k->penyelia, 3) }}</span>
                                @endif
                                @if((float) $k->pertama > 0)
                                    <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200/70">Per: {{ number_format((float) $k->pertama, 3) }}</span>
                                @endif
                                @if((float) $k->muda > 0)
                                    <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200/70">Mud: {{ number_format((float) $k->muda, 3) }}</span>
                                @endif
                                @if((float) $k->madya > 0)
                                    <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200/70">Mad: {{ number_format((float) $k->madya, 3) }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 px-3 text-center whitespace-nowrap">
                            <div class="inline-flex flex-col gap-1">
                                <button type="button"
                                        @click="openDetail({{ $k->id }})"
                                        class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-[11px] transition-colors">
                                    Detail
                                </button>
                                <button type="button"
                                        @click="copyText(kegMap[{{ $k->id }}]?.nama_kegiatan || '', 'nama-{{ $k->id }}')"
                                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] transition-colors">
                                    <span x-text="copiedId === 'nama-{{ $k->id }}' ? 'Tersalin!' : 'Salin Nama'"></span>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center text-slate-400">
                            Tidak ada kegiatan yang sesuai dengan filter pencarian Anda.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
            <div>
                Menampilkan <strong>{{ $kegiatans->firstItem() ?? 0 }}</strong> s.d. <strong>{{ $kegiatans->lastItem() ?? 0 }}</strong>
                dari total <strong>{{ number_format($kegiatans->total(), 0, ',', '.') }}</strong> kegiatan
            </div>
            <div>
                {{ $kegiatans->links() }}
            </div>
        </div>
    </div>

    <!-- Modal Detail Kegiatan -->
    <div x-show="detailOpen"
         @click.self="detailOpen = false"
         @keydown.escape.window="detailOpen = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 overflow-y-auto"
         x-cloak>
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl space-y-4 my-auto max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3">
                <div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 font-mono font-bold" x-text="'Kode: ' + detailItem.kode_kegiatan"></span>
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold" x-text="detailItem.unit_kerja"></span>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mt-1.5" x-text="detailItem.nama_kegiatan"></h3>
                </div>
                <button type="button" @click="detailOpen = false" class="text-slate-400 hover:text-slate-600 p-1">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="text-slate-500 block">Satuan</span>
                    <strong class="text-slate-900 text-sm" x-text="detailItem.satuan"></strong>
                </div>
                <div class="p-3 rounded-xl bg-blue-50 border border-blue-200">
                    <span class="text-blue-700 block">AK Jabatan Anda / Standar</span>
                    <strong class="text-blue-800 text-sm" x-text="parseFloat(detailItem.ak_user || 0).toFixed(4)"></strong>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="text-slate-500 block">AK Standar</span>
                    <strong class="text-slate-900 text-sm" x-text="parseFloat(detailItem.angka_kredit || 0).toFixed(4)"></strong>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                <span class="font-bold text-slate-700 block mb-1">Bukti Fisik:</span>
                <p class="text-slate-600 whitespace-pre-line leading-relaxed" x-text="detailItem.bukti_fisik"></p>
            </div>

            <div>
                <h4 class="text-xs font-bold text-slate-700 mb-2">Rincian Angka Kredit per Jenjang Jabatan</h4>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200">
                        <span class="text-[10px] text-slate-500 block">Pelaksana / Terampil</span>
                        <strong x-text="parseFloat(detailItem.pelaksana || 0).toFixed(4)"></strong>
                    </div>
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200">
                        <span class="text-[10px] text-slate-500 block">Pelaksana Lanjutan / Mahir</span>
                        <strong x-text="parseFloat(detailItem.pelaksana_lanjutan || 0).toFixed(4)"></strong>
                    </div>
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200">
                        <span class="text-[10px] text-slate-500 block">Penyelia</span>
                        <strong x-text="parseFloat(detailItem.penyelia || 0).toFixed(4)"></strong>
                    </div>
                    <div class="p-2 rounded-lg bg-indigo-50/50 border border-indigo-200">
                        <span class="text-[10px] text-indigo-700 block">Ahli Pertama</span>
                        <strong x-text="parseFloat(detailItem.pertama || 0).toFixed(4)"></strong>
                    </div>
                    <div class="p-2 rounded-lg bg-indigo-50/50 border border-indigo-200">
                        <span class="text-[10px] text-indigo-700 block">Ahli Muda</span>
                        <strong x-text="parseFloat(detailItem.muda || 0).toFixed(4)"></strong>
                    </div>
                    <div class="p-2 rounded-lg bg-indigo-50/50 border border-indigo-200">
                        <span class="text-[10px] text-indigo-700 block">Ahli Madya</span>
                        <strong x-text="parseFloat(detailItem.madya || 0).toFixed(4)"></strong>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button"
                        @click="copyText(detailItem.nama_kegiatan, 'modal-nama')"
                        class="px-3.5 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold">
                    <span x-text="copiedId === 'modal-nama' ? 'Nama Tersalin!' : 'Salin Nama Kegiatan'"></span>
                </button>
                <button type="button"
                        @click="detailOpen = false"
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                    Tutup
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

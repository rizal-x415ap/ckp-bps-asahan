@extends('layouts.app')

@section('title', 'Target CKP (CKP-T)')

@section('content')

@php
    $canManage = auth()->user()->isKasi() || auth()->user()->isKepala() || auth()->user()->isAdmin();
@endphp

<div class="space-y-6" x-data="{
    tambahOpen: false,
    editOpen: false,
    editItem: {},
    searchQuery: '',
    jenisFilter: '',
    statusFilter: '',
    masterKegiatans: {{ json_encode($masterKegiatans) }},
    selectedMaster: null,
    masterSearch: '',
    masterSearchOpen: false,
    openTambahModal() {
        this.selectedMaster = null;
        this.masterSearch = '';
        this.masterSearchOpen = false;
        this.selectMasterKegiatan(null);
        this.tambahOpen = true;
    },
    selectMasterKegiatan(keg) {
        if (keg) {
            this.selectedMaster = keg;
            if (this.$refs.uraianInput) this.$refs.uraianInput.value = keg.nama_kegiatan;
            if (this.$refs.satuanInput) this.$refs.satuanInput.value = keg.satuan || 'Dokumen';
            if (this.$refs.akInput) this.$refs.akInput.value = parseFloat(keg.angka_kredit || 0).toFixed(4);
            if (this.$refs.kodeInput) this.$refs.kodeInput.value = keg.kode_kegiatan || '';
            if (this.$refs.masterIdInput) this.$refs.masterIdInput.value = keg.id || '';
            if (this.$refs.kuantitasInput) {
                if (keg.skp_target_kuantitas && keg.skp_target_kuantitas > 0) {
                    this.$refs.kuantitasInput.value = keg.skp_target_kuantitas;
                } else if (keg.target_kuantitas && keg.target_kuantitas > 0) {
                    this.$refs.kuantitasInput.value = keg.target_kuantitas;
                } else {
                    this.$refs.kuantitasInput.value = 1;
                }
            }
        } else {
            this.selectedMaster = null;
            if (this.$refs.uraianInput) this.$refs.uraianInput.value = '';
            if (this.$refs.satuanInput) this.$refs.satuanInput.value = 'Dokumen';
            if (this.$refs.akInput) this.$refs.akInput.value = '0.0000';
            if (this.$refs.kodeInput) this.$refs.kodeInput.value = '';
            if (this.$refs.masterIdInput) this.$refs.masterIdInput.value = '';
            if (this.$refs.kuantitasInput) this.$refs.kuantitasInput.value = 1;
        }
        this.masterSearchOpen = false;
    },
    get filteredMasterKegiatans() {
        const q = (this.masterSearch || '').toLowerCase().trim();
        if (!q) {
            return this.masterKegiatans;
        }
        return this.masterKegiatans.filter(k => 
            (k.nama_kegiatan && k.nama_kegiatan.toLowerCase().includes(q)) ||
            (k.kode_kegiatan && k.kode_kegiatan.toLowerCase().includes(q)) ||
            (k.satuan && k.satuan.toLowerCase().includes(q)) ||
            (k.bukti_fisik && k.bukti_fisik.toLowerCase().includes(q))
        );
    },
    openEdit(item) {
        this.editItem = { 
            ...item,
            target_kuantitas: parseFloat(item.target_kuantitas) || 1
        };
        this.editOpen = true;
    },
    matchesTarget(uraian, kode, satuan, jenis, status) {
        const q = this.searchQuery.toLowerCase().trim();
        const matchText = !q || (uraian && uraian.toLowerCase().includes(q)) || (kode && kode.toLowerCase().includes(q)) || (satuan && satuan.toLowerCase().includes(q));
        const matchJenis = !this.jenisFilter || (jenis && jenis.toLowerCase() === this.jenisFilter.toLowerCase());
        const matchStatus = !this.statusFilter || (status && status.toLowerCase() === this.statusFilter.toLowerCase());
        return matchText && matchJenis && matchStatus;
    },
    resetTargetFilters() {
        this.searchQuery = '';
        this.jenisFilter = '';
        this.statusFilter = '';
    }
}">

    <!-- Page Header & Filters -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Penetapan Target Kegiatan (CKP-T)</h1>
            <p class="text-xs sm:text-sm text-slate-500">Daftar target kegiatan pegawai yang direncanakan untuk bulan berjalan</p>
        </div>

        <form action="{{ route('ckp.target.index') }}" method="GET" class="flex flex-wrap items-center gap-2 shrink-0">
            @if(auth()->user()->isAdmin() || auth()->user()->isKepala())
            <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                    </svg>
                    <span>Kategori:</span>
                </div>
                <select name="filter_pegawai" onchange="this.form.submit()" class="py-1.5 pl-3 pr-8 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors">
                    <option value="kasi" {{ ($filterPegawai ?? '') === 'kasi' ? 'selected' : '' }}>Kepala Tim (Kasi)</option>
                    <option value="staf" {{ ($filterPegawai ?? '') === 'staf' ? 'selected' : '' }}>Staf Pegawai</option>
                    <option value="semua" {{ ($filterPegawai ?? '') === 'semua' ? 'selected' : '' }}>Seluruh Pegawai</option>
                </select>
            </div>
            @endif

            @if(isset($allUsers) && $allUsers->isNotEmpty())
            <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                    <span>Pegawai:</span>
                </div>
                <select name="user_id" onchange="this.form.submit()" class="py-1.5 pl-3 pr-8 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors max-w-[220px] truncate">
                    @foreach($allUsers as $u)
                        <option value="{{ $u->id }}" {{ $targetUser->id === $u->id ? 'selected' : '' }}>
                            {{ $u->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            @endif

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
                    @for($y = date('Y') + 1; $y >= 2020; $y--)
                        <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
        </form>
    </div>

    <!-- Status Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                <span class="text-xs text-slate-500">Pegawai:</span>
                <span class="text-xs font-bold text-slate-900">{{ $targetUser->name }}</span>
                <span class="text-[11px] px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-medium">
                    {{ $targetUser->pegawai?->jabatan ?: $targetUser->role_label }}
                </span>
            </div>
            <span class="text-slate-300 hidden sm:inline">&bull;</span>
            <div class="flex items-center gap-2">
                <span class="text-xs font-medium text-slate-500">Status Target:</span>
                @if($penilaian->status_target === 'disetujui')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Disetujui / Ditetapkan
                    </span>
                @elseif($penilaian->status_target === 'diajukan')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span> Menunggu Persetujuan
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                        <span class="w-2 h-2 rounded-full bg-slate-400"></span> Draft
                    </span>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($canManage)
                <button @click="openTambahModal()" 
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    <span>Tambah Target Kegiatan</span>
                </button>
            @endif

            @if($targets->isNotEmpty() && $penilaian->status_target !== 'disetujui' && $canManage)
                <form action="{{ route('ckp.target.ajukan') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menetapkan target CKP bulan ini?')">
                    @csrf
                    <input type="hidden" name="user_id" value="{{ $targetUser->id }}">
                    <input type="hidden" name="bulan" value="{{ $bulan }}">
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <button type="submit" 
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Tetapkan Target</span>
                    </button>
                </form>
            @endif

            @if($targets->isNotEmpty() && $canManage)
                <form action="{{ route('ckp.target.reset-bulan', [$targetUser->id, $bulan, $tahun]) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin MENGHAPUS SELURUH TARGET & CKP bulan {{ $bulanNames[$bulan] }} {{ $tahun }} untuk {{ $targetUser->name }}?\n\nSeluruh nilai capaian, persetujuan, dan notifikasi pengajuan bulan ini akan ikut terhapus.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold shadow-xs transition-all" title="Hapus seluruh target, nilai dan persetujuan bulan ini">
                        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        <span>Hapus Seluruh CKP</span>
                    </button>
                </form>
            @endif

            <a href="{{ route('ckp.cetak.target', ['user' => $targetUser->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}" 
               target="_blank"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-all">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                <span>Cetak CKP-T</span>
            </a>
        </div>
    </div>

    <!-- Table Target -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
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

                <!-- Filter Status -->
                <select x-model="statusFilter" 
                        class="py-2 px-3 rounded-xl bg-white border border-slate-200 text-xs font-medium text-slate-700 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Status</option>
                    <option value="disetujui">Disetujui</option>
                    <option value="diajukan">Diajukan</option>
                    <option value="draft">Draft</option>
                </select>

                <!-- Reset Button -->
                <button type="button" 
                        x-show="searchQuery || jenisFilter || statusFilter" 
                        @click="resetTargetFilters()" 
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
                        <th class="py-3 px-3.5 min-w-[280px]">Uraian Kegiatan Tugas Jabatan</th>
                        <th class="py-3 px-3 text-center">Satuan</th>
                        <th class="py-3 px-3 text-center">Target Kuantitas</th>
                        <th class="py-3 px-3 text-center">Angka Kredit</th>
                        <th class="py-3 px-3 text-center">Kode Butir</th>
                        <th class="py-3 px-3 text-center">Jenis</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-3.5 text-center min-w-[100px]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($targets as $index => $t)
                    <tr class="hover:bg-slate-50/70 transition-colors"
                        x-show="matchesTarget('{{ addslashes($t->uraian_kegiatan) }}', '{{ addslashes($t->kode_butir ?? '') }}', '{{ addslashes($t->satuan) }}', '{{ $t->jenis }}', '{{ $t->status }}')">
                        <td class="py-3 px-3 text-center font-bold text-slate-500">{{ $index + 1 }}</td>
                        <td class="py-3 px-3.5">
                            <span class="font-bold text-slate-800 block">{{ $t->uraian_kegiatan }}</span>
                            @if($t->keterangan)
                            <span class="text-[10px] text-slate-400 block mt-0.5">Ket: {{ $t->keterangan }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-3 text-center text-slate-600">{{ $t->satuan }}</td>
                        <td class="py-3 px-3 text-center font-bold text-slate-900">{{ number_format($t->target_kuantitas, 0) }}</td>
                        <td class="py-3 px-3 text-center font-bold text-blue-600">{{ number_format($t->angka_kredit, 4) }}</td>
                        <td class="py-3 px-3 text-center font-mono text-slate-500">{{ $t->kode_butir ?: '-' }}</td>
                        <td class="py-3 px-3 text-center">
                            <span class="capitalize text-slate-600">{{ $t->jenis }}</span>
                        </td>
                        <td class="py-3 px-3 text-center">
                            @if($t->status === 'disetujui')
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Disetujui</span>
                            @elseif($t->status === 'diajukan')
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">Diajukan</span>
                            @else
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">Draft</span>
                            @endif
                        </td>
                        <td class="py-3 px-3.5 text-center">
                            @if($canManage)
                            <div class="inline-flex items-center gap-1">
                                <button type="button" @click="openEdit({{ json_encode($t) }})" class="px-2 py-1 rounded bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-[11px]">
                                    Edit
                                </button>
                                <form action="{{ route('ckp.target.destroy', $t->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus kegiatan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2 py-1 rounded bg-red-50 hover:bg-red-100 text-red-700 font-semibold text-[11px]">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                            @else
                            <span class="text-[11px] text-slate-400 italic">Terkunci</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="py-12 text-center text-slate-400">
                            <p class="text-sm mb-3">Belum ada target kegiatan untuk <strong>{{ $targetUser->name }}</strong> pada bulan {{ $bulanNames[$bulan] }} {{ $tahun }}.</p>
                            @if($canManage)
                            <button type="button" @click="openTambahModal()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-sm transition-all">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                <span>Tambah Kegiatan Sekarang</span>
                            </button>
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if($targets->isNotEmpty())
                <tfoot>
                    <tr class="bg-slate-50 font-bold border-t border-slate-200 text-slate-800">
                        <td colspan="4" class="py-3 px-3.5 text-right uppercase">Total Angka Kredit (AK):</td>
                        <td class="py-3 px-3 text-center text-blue-700 font-extrabold text-sm">{{ number_format($totalAk, 4) }}</td>
                        <td colspan="4"></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>

    <!-- MODAL TAMBAH TARGET (Sesuai Tampilan Modal SKP yang Simpel) -->
    <div x-show="tambahOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Tambah Target Kegiatan CKP-T</h3>
                    <p class="text-[11px] text-slate-500">Target untuk: <strong class="text-blue-700">{{ $targetUser->name }}</strong> &bull; Bulan {{ $bulanNames[$bulan] }} {{ $tahun }}</p>
                </div>
                <button @click="tambahOpen = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
            </div>

            <form action="{{ route('ckp.target.store') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="user_id" value="{{ $targetUser->id }}">
                <input type="hidden" name="bulan" value="{{ $bulan }}">
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="master_kegiatan_id" x-ref="masterIdInput" :value="selectedMaster ? selectedMaster.id : ''">

                <!-- 1. Pilihan Master Kegiatan Searchable (Sama seperti Modal SKP) -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Pilih dari Master Kegiatan (Otomatis Isi)</label>
                    <div class="relative">
                        <button type="button" 
                                @click="masterSearchOpen = !masterSearchOpen" 
                                class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 hover:bg-white text-left transition-all focus:ring-2 focus:ring-blue-500">
                            <div class="flex items-center gap-2 truncate">
                                <template x-if="selectedMaster">
                                    <span class="font-bold text-blue-700 truncate" x-text="selectedMaster.nama_kegiatan"></span>
                                </template>
                                <template x-if="!selectedMaster">
                                    <span class="text-slate-400">-- Klik untuk cari kegiatan dari Master Kegiatan --</span>
                                </template>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <template x-if="selectedMaster">
                                    <span @click.stop="selectMasterKegiatan(null)" class="text-slate-400 hover:text-red-500 p-0.5" title="Reset pilihan">&times;</span>
                                </template>
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </div>
                        </button>

                        <!-- Searchable Dropdown Popup -->
                        <div x-show="masterSearchOpen" 
                             @click.outside="masterSearchOpen = false" 
                             class="absolute left-0 right-0 top-full mt-1.5 bg-white rounded-2xl shadow-xl border border-slate-200 z-50 p-2.5 space-y-2 max-h-72 overflow-hidden flex flex-col"
                             x-cloak>
                            <input type="text" 
                                   x-model="masterSearch" 
                                   placeholder="Ketik nama kegiatan / kode / satuan..." 
                                   class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                            <div class="overflow-y-auto flex-1 divide-y divide-slate-100 max-h-56">
                                <template x-for="keg in filteredMasterKegiatans" :key="keg.id">
                                    <button type="button" 
                                            @click="selectMasterKegiatan(keg)" 
                                            class="w-full text-left p-2.5 hover:bg-blue-50/60 rounded-xl transition-colors">
                                        <div class="font-bold text-slate-800" x-text="keg.nama_kegiatan"></div>
                                        <div class="flex items-center gap-3 mt-1 text-[11px] text-slate-500">
                                            <span x-text="'Kode: ' + (keg.kode_kegiatan || '-')"></span>
                                            <span x-text="'Satuan: ' + (keg.satuan || 'Dokumen')"></span>
                                            <span class="font-bold text-blue-600" x-text="'AK: ' + parseFloat(keg.angka_kredit || 0).toFixed(4)"></span>
                                            <template x-if="keg.is_skp">
                                                <span class="px-2 py-0.5 rounded text-[10px] bg-amber-100 text-amber-800 font-bold" x-text="'SKP: Target ' + (keg.skp_target_kuantitas ? keg.skp_target_kuantitas : '-') + ' ' + (keg.satuan || '')"></span>
                                            </template>
                                        </div>
                                    </button>
                                </template>
                                <template x-if="filteredMasterKegiatans.length === 0">
                                    <div class="p-3 text-center text-slate-400 italic">Kegiatan tidak ditemukan.</div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Uraian Kegiatan Tugas Jabatan -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Uraian Kegiatan Tugas Jabatan *</label>
                    <textarea name="uraian_kegiatan" x-ref="uraianInput" required rows="2" 
                              class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-blue-500 focus:bg-white" 
                              placeholder="Nama atau rincian butir target kegiatan..."></textarea>
                </div>

                <!-- 3. Target Kuantitas & Satuan -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Target Kuantitas *</label>
                        <input type="number" name="target_kuantitas" x-ref="kuantitasInput" required step="1" min="1" value="1" 
                               class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-blue-500 font-bold">
                        <template x-if="selectedMaster && selectedMaster.is_skp">
                            <span class="text-[10px] text-amber-600 font-medium mt-1 block">
                                &bull; Kuantitas otomatis diisi sesuai target SKP tahunan (<strong x-text="(selectedMaster.skp_target_kuantitas ? selectedMaster.skp_target_kuantitas : '-') + ' ' + (selectedMaster.satuan || '')"></strong>)
                            </span>
                        </template>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 flex items-center justify-between">
                            <span>Satuan *</span>
                            <span class="text-[10px] text-slate-400 font-normal flex items-center gap-0.5">
                                <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                <span>Terkunci</span>
                            </span>
                        </label>
                        <input type="text" name="satuan" x-ref="satuanInput" readonly required value="Dokumen" tabindex="-1" 
                               class="w-full rounded-xl border border-slate-200 bg-slate-100 text-xs text-slate-600 font-semibold py-2 px-3 cursor-not-allowed select-none focus:outline-none pointer-events-none" 
                               placeholder="Otomatis dari Master">
                    </div>
                </div>

                <!-- 4. Angka Kredit, Kode Butir & Jenis -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 flex items-center justify-between">
                            <span>Angka Kredit (AK)</span>
                            <span class="text-[10px] text-slate-400 font-normal flex items-center gap-0.5">
                                <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                <span>Terkunci</span>
                            </span>
                        </label>
                        <input type="number" name="angka_kredit" x-ref="akInput" readonly tabindex="-1" step="0.0001" min="0" value="0.0000" 
                               class="w-full rounded-xl border border-slate-200 bg-slate-100 text-xs text-slate-600 font-mono font-semibold py-2 px-3 cursor-not-allowed select-none focus:outline-none pointer-events-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 flex items-center justify-between">
                            <span>Kode Butir</span>
                            <span class="text-[10px] text-slate-400 font-normal flex items-center gap-0.5">
                                <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                <span>Terkunci</span>
                            </span>
                        </label>
                        <input type="text" name="kode_butir" x-ref="kodeInput" readonly tabindex="-1" placeholder="-" 
                               class="w-full rounded-xl border border-slate-200 bg-slate-100 text-xs text-slate-600 font-semibold py-2 px-3 cursor-not-allowed select-none focus:outline-none pointer-events-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Jenis Kegiatan</label>
                        <select name="jenis" required class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-blue-500 focus:bg-white cursor-pointer">
                            <option value="utama">Utama</option>
                            <option value="tambahan">Tambahan</option>
                        </select>
                    </div>
                </div>

                <p class="text-[11px] text-slate-400 flex items-center gap-1 -mt-1">
                    <svg class="w-3.5 h-3.5 text-blue-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                    <span>Satuan, Angka Kredit, dan Kode Butir terkunci otomatis dari pilihan Master Kegiatan (read only).</span>
                </p>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Keterangan (Opsional)</label>
                    <input type="text" name="keterangan" class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Catatan tambahan">
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="tambahOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm">Simpan Target</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT TARGET -->
    <div x-show="editOpen" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen p-4 text-center">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="editOpen = false"></div>
            
            <div class="relative bg-white rounded-2xl max-w-xl w-full p-6 text-left shadow-2xl border border-slate-200 overflow-hidden my-8">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <h3 class="text-base font-bold text-slate-900">Ubah Target Kegiatan CKP-T</h3>
                    <button @click="editOpen = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                </div>

                <form :action="'{{ url('ckp/target') }}/' + editItem.id" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Uraian Kegiatan</label>
                        <textarea name="uraian_kegiatan" x-model="editItem.uraian_kegiatan" required rows="3" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1 flex items-center justify-between">
                                <span>Satuan</span>
                                <span class="text-[10px] text-slate-400 font-normal flex items-center gap-0.5">
                                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                    <span>Terkunci</span>
                                </span>
                            </label>
                            <input type="text" name="satuan" x-model="editItem.satuan" readonly required tabindex="-1" class="w-full px-3 py-2 rounded-xl bg-slate-100 border border-slate-200 text-xs text-slate-600 font-semibold cursor-not-allowed select-none focus:outline-none pointer-events-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Target Kuantitas</label>
                            <input type="number" name="target_kuantitas" x-model="editItem.target_kuantitas" required step="any" min="0.01" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white font-bold">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1 flex items-center justify-between">
                                <span>Angka Kredit</span>
                                <span class="text-[10px] text-slate-400 font-normal flex items-center gap-0.5">
                                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                    <span>Terkunci</span>
                                </span>
                            </label>
                            <input type="number" name="angka_kredit" x-model="editItem.angka_kredit" readonly tabindex="-1" step="0.0001" min="0" class="w-full px-3 py-2 rounded-xl bg-slate-100 border border-slate-200 text-xs text-slate-600 font-semibold cursor-not-allowed select-none focus:outline-none pointer-events-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1 flex items-center justify-between">
                                <span>Kode Butir</span>
                                <span class="text-[10px] text-slate-400 font-normal flex items-center gap-0.5">
                                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                    <span>Terkunci</span>
                                </span>
                            </label>
                            <input type="text" name="kode_butir" x-model="editItem.kode_butir" readonly tabindex="-1" class="w-full px-3 py-2 rounded-xl bg-slate-100 border border-slate-200 text-xs text-slate-600 font-semibold cursor-not-allowed select-none focus:outline-none pointer-events-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kegiatan</label>
                            <select name="jenis" x-model="editItem.jenis" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                                <option value="utama">Utama</option>
                                <option value="tambahan">Tambahan</option>
                            </select>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-400 flex items-center gap-1 -mt-1">
                        <svg class="w-3.5 h-3.5 text-blue-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                        <span>Satuan, Angka Kredit, dan Kode Butir terkunci sesuai penetapan master target kegiatan.</span>
                    </p>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan</label>
                        <input type="text" name="keterangan" x-model="editItem.keterangan" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                        <button type="button" @click="editOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold">Update Target</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

@endsection

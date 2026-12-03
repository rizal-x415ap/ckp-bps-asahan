@extends('layouts.app')

@section('title', 'Master Tim Kerja')

@section('content')

@php
    $canManage = auth()->user()->isAdmin() || auth()->user()->isKepala();
@endphp

<div class="space-y-6" x-data="{
    tambahModalOpen: false,
    editModalOpen: false,
    editData: {
        id: '',
        nama_tim: '',
        singkatan: '',
        keterangan: '',
        ketua_id: '',
        urutan: 0,
        is_active: true
    },
    openEdit(tim) {
        this.editData = {
            id: tim.id,
            nama_tim: tim.nama_tim,
            singkatan: tim.singkatan || '',
            keterangan: tim.keterangan || '',
            ketua_id: tim.ketua_id || '',
            urutan: tim.urutan || 0,
            is_active: Boolean(tim.is_active)
        };
        this.editModalOpen = true;
    }
}">

    <!-- Page Header & Action Button -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Master Tim Kerja</h1>
            <p class="text-xs sm:text-sm text-slate-500">Kelola Struktur Tim Kerja & Unit Penugasan BPS Kabupaten Asahan</p>
        </div>

        @if($canManage)
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('master.tim-kerja.anggota') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition-all duration-150">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                <span>Atur Anggota Tim (Matriks)</span>
            </a>
            <button @click="tambahModalOpen = true" 
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition-all duration-150">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>Tambah Tim Kerja</span>
            </button>
        </div>
        @endif
    </div>

    <!-- Metric Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            </div>
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Total Tim Kerja</span>
                <span class="text-2xl font-bold text-slate-900">{{ $totalTim }}</span>
                <span class="text-[11px] text-slate-400 block">Unit kerja & fungsional</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Tim Aktif</span>
                <span class="text-2xl font-bold text-emerald-600">{{ $timAktif }}</span>
                <span class="text-[11px] text-slate-400 block">Dapat dipilih pada form pegawai</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
            </div>
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Pegawai Bertim</span>
                <span class="text-2xl font-bold text-indigo-600">{{ $totalPegawaiBertim }}</span>
                <span class="text-[11px] text-slate-400 block">Total pegawai terdistribusi ke tim</span>
            </div>
        </div>
    </div>

    <!-- Filters & Search Toolbar -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
        <form action="{{ route('master.tim-kerja.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="sm:col-span-2">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari Nama Tim, Singkatan, Ketua, atau Keterangan..." 
                           class="w-full pl-9 pr-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white">
                </div>
            </div>
            <div class="flex items-center gap-2">
                <select name="status" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    <option value="">-- Semua Status --</option>
                    <option value="1" {{ $statusFilter === '1' ? 'selected' : '' }}>Aktif</option>
                    <option value="0" {{ $statusFilter === '0' ? 'selected' : '' }}>Non-Aktif</option>
                </select>
                @if(!empty($search) || $statusFilter !== '')
                <a href="{{ route('master.tim-kerja.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold shrink-0">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table of Master Tim Kerja -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-3.5 w-12 text-center">No</th>
                        <th class="py-3 px-3.5 w-16 text-center">Urutan</th>
                        <th class="py-3 px-3.5">Nama Tim Kerja</th>
                        <th class="py-3 px-3.5">Ketua / Koordinator Tim</th>
                        <th class="py-3 px-3.5 text-center">Jumlah Anggota</th>
                        <th class="py-3 px-3.5">Keterangan</th>
                        <th class="py-3 px-3.5 text-center">Status</th>
                        @if($canManage)
                        <th class="py-3 px-3.5 text-center w-28">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($timKerjas as $idx => $t)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="py-3 px-3.5 text-center text-slate-400 font-medium">
                            {{ ($timKerjas->currentPage() - 1) * $timKerjas->perPage() + $idx + 1 }}
                        </td>
                        <td class="py-3 px-3.5 text-center font-mono text-slate-500 font-semibold">
                            {{ $t->urutan }}
                        </td>
                        <td class="py-3 px-3.5">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-slate-900 text-sm">{{ $t->nama_tim }}</span>
                                @if($t->singkatan)
                                <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-100">
                                    {{ $t->singkatan }}
                                </span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 px-3.5">
                            @if($t->ketua)
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-xs shrink-0">
                                    {{ strtoupper(substr($t->ketua->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="font-semibold text-slate-900 leading-tight">{{ $t->ketua->nama_lengkap }}</div>
                                    <div class="text-[10px] text-slate-500">{{ $t->ketua->nipbaru }}</div>
                                </div>
                            </div>
                            @else
                            <span class="text-slate-400 italic text-[11px]">- Belum Ditentukan -</span>
                            @endif
                        </td>
                        <td class="py-3 px-3.5 text-center">
                            <a href="{{ route('pegawai.index', ['tim_kerja' => $t->nama_tim]) }}" 
                               class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold transition-colors {{ $t->anggota_count > 0 ? 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100' : 'bg-slate-100 text-slate-500' }}"
                               title="Klik untuk melihat daftar pegawai pada tim ini">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                <span>{{ $t->anggota_count }} Pegawai</span>
                            </a>
                        </td>
                        <td class="py-3 px-3.5 text-slate-600 max-w-xs truncate" title="{{ $t->keterangan }}">
                            {{ $t->keterangan ?: '-' }}
                        </td>
                        <td class="py-3 px-3.5 text-center whitespace-nowrap">
                            @if($t->is_active)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Aktif
                            </span>
                            @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                Non-Aktif
                            </span>
                            @endif
                        </td>
                        @if($canManage)
                        <td class="py-3 px-3.5 text-center whitespace-nowrap">
                            <div class="flex items-center justify-center gap-1.5">
                                <button type="button" @click="openEdit({{ json_encode($t) }})" 
                                        class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-[11px] transition-colors">
                                    Edit
                                </button>
                                <form action="{{ route('master.tim-kerja.destroy', $t->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus Tim Kerja {{ $t->nama_tim }}? Pegawai di tim ini akan dialihkan ke status tanpa tim.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-semibold text-[11px] transition-colors">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $canManage ? 8 : 7 }}" class="py-12 text-center text-slate-400">
                            Tidak ada data master tim kerja ditemukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
            <div>
                Menampilkan <strong>{{ $timKerjas->firstItem() ?? 0 }}</strong> s.d. <strong>{{ $timKerjas->lastItem() ?? 0 }}</strong> dari total <strong>{{ $timKerjas->total() }}</strong> tim kerja
            </div>
            <div>
                {{ $timKerjas->links() }}
            </div>
        </div>
    </div>


    <!-- ========================================================================= -->
    <!-- MODAL TAMBAH TIM KERJA                                                   -->
    <!-- ========================================================================= -->
    <div x-show="tambahModalOpen" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen p-4 text-center">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" @click="tambahModalOpen = false"></div>
            
            <div class="relative bg-white rounded-2xl max-w-xl w-full p-6 text-left shadow-2xl border border-slate-200 overflow-hidden my-8">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Tambah Master Tim Kerja Baru</h3>
                        <p class="text-xs text-slate-500">Daftarkan tim kerja baru untuk penugasan pegawai BPS</p>
                    </div>
                    <button @click="tambahModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                </div>

                <form action="{{ route('master.tim-kerja.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Tim Kerja <span class="text-red-500">*</span></label>
                            <input type="text" name="nama_tim" required class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Contoh: Statistik Sosial">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Singkatan</label>
                            <input type="text" name="singkatan" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Contoh: Sosial">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Ketua / Koordinator Tim</label>
                            <select name="ketua_id" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white">
                                <option value="">-- Pilih Ketua Tim (Opsional) --</option>
                                @foreach($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->nama_lengkap }} ({{ $u->nipbaru }})</option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-blue-600 mt-1 font-medium flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span>Pegawai yang dipilih otomatis dijadikan role <strong>Kasi (Ketua Tim)</strong>.</span>
                            </p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Urutan</label>
                            <input type="number" name="urutan" value="0" min="0" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan / Lingkup Kerja</label>
                        <textarea name="keterangan" rows="3" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Tuliskan lingkup survei/tugas dari tim kerja ini..."></textarea>
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="tambah_is_active" value="1" checked class="w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                        <label for="tambah_is_active" class="text-xs font-semibold text-slate-700 cursor-pointer">
                            Status Aktif (Ditampilkan dalam pilihan tim pegawai)
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                        <button type="button" @click="tambahModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-colors">Simpan Tim Kerja</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- ========================================================================= -->
    <!-- MODAL EDIT TIM KERJA                                                     -->
    <!-- ========================================================================= -->
    <div x-show="editModalOpen" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen p-4 text-center">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" @click="editModalOpen = false"></div>
            
            <div class="relative bg-white rounded-2xl max-w-xl w-full p-6 text-left shadow-2xl border border-slate-200 overflow-hidden my-8">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Ubah Master Tim Kerja</h3>
                        <p class="text-xs text-slate-500">Perbarui detail identitas atau koordinator tim</p>
                    </div>
                    <button @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                </div>

                <form :action="'/master/tim-kerja/' + editData.id" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Tim Kerja <span class="text-red-500">*</span></label>
                            <input type="text" name="nama_tim" x-model="editData.nama_tim" required class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Singkatan</label>
                            <input type="text" name="singkatan" x-model="editData.singkatan" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Ketua / Koordinator Tim</label>
                            <select name="ketua_id" x-model="editData.ketua_id" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white">
                                <option value="">-- Pilih Ketua Tim (Opsional) --</option>
                                @foreach($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->nama_lengkap }} ({{ $u->nipbaru }})</option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-blue-600 mt-1 font-medium flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span>Pegawai yang dipilih otomatis dijadikan role <strong>Kasi (Ketua Tim)</strong>.</span>
                            </p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Urutan</label>
                            <input type="number" name="urutan" x-model="editData.urutan" min="0" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan / Lingkup Kerja</label>
                        <textarea name="keterangan" x-model="editData.keterangan" rows="3" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white"></textarea>
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="edit_is_active" value="1" x-model="editData.is_active" class="w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                        <label for="edit_is_active" class="text-xs font-semibold text-slate-700 cursor-pointer">
                            Status Aktif (Ditampilkan dalam pilihan tim pegawai)
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-colors">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

@endsection

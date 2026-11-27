@extends('layouts.app')

@section('title', 'Kelola Sub Menu & Konten Fungsional')

@section('content')
<div class="space-y-6">

    <!-- Top Card Header -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                    Khusus Admin
                </span>
                <h2 class="text-lg font-bold text-slate-800">Kelola Sub Menu & Konten Fungsional</h2>
            </div>
            <p class="text-xs text-slate-500 mt-1">Tambah, edit isi konten, ubah urutan, dan aktifkan sub menu pada kelompok Fungsional</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('fungsional.admin.create') }}" 
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>Tambah Sub Menu Baru</span>
            </a>
        </div>
    </div>

    <!-- Alert Notifikasi -->
    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between">
        <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs flex items-center justify-between">
        <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-red-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
            <span class="font-medium">{{ session('error') }}</span>
        </div>
    </div>
    @endif

    <!-- Table Container with Filter Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden"
         x-data="{
             searchQuery: '',
             statusFilter: '',
             matches(judul, slug, status) {
                 const q = this.searchQuery.toLowerCase().trim();
                 const matchText = !q || judul.toLowerCase().includes(q) || slug.toLowerCase().includes(q);
                 const matchStatus = !this.statusFilter || status === this.statusFilter;
                 return matchText && matchStatus;
             },
             resetFilters() {
                 this.searchQuery = '';
                 this.statusFilter = '';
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
                           placeholder="Cari judul sub menu atau slug..." 
                           class="w-full pl-9 pr-8 py-2 rounded-xl bg-white border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all shadow-sm">
                    <button type="button" 
                            x-show="searchQuery" 
                            @click="searchQuery = ''" 
                            class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                    </button>
                </div>

                <!-- Filter Status -->
                <select x-model="statusFilter" 
                        class="py-2 px-3 rounded-xl bg-white border border-slate-200 text-xs font-medium text-slate-700 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Status</option>
                    <option value="aktif">Aktif Ditampilkan</option>
                    <option value="nonaktif">Disembunyikan</option>
                </select>

                <!-- Reset Button -->
                <button type="button" 
                        x-show="searchQuery || statusFilter" 
                        @click="resetFilters()" 
                        class="inline-flex items-center gap-1 py-2 px-3 rounded-xl bg-slate-200/80 hover:bg-slate-300 text-slate-700 text-xs font-semibold transition-colors shadow-sm" 
                        x-cloak>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                    <span>Reset</span>
                </button>
            </div>

            <div class="text-[11px] font-medium text-slate-500 shrink-0">
                Total: <strong class="text-slate-800">{{ $items->count() }}</strong> Sub Menu
            </div>
        </div>

        <!-- Table Content -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-3 text-center w-14">Urutan</th>
                        <th class="py-3 px-4 min-w-[200px]">Judul Sub Menu & Deskripsi</th>
                        <th class="py-3 px-3.5 whitespace-nowrap">Slug / URL Link</th>
                        <th class="py-3 px-3 text-center">Tipe Menu</th>
                        <th class="py-3 px-3 text-center">Target Role</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-4 text-center min-w-[160px]">Aksi & Pengaturan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
                    <tr class="hover:bg-slate-50/80 transition-colors"
                        x-show="matches('{{ addslashes($item->judul) }}', '{{ addslashes($item->slug) }}', '{{ $item->is_active ? 'aktif' : 'nonaktif' }}')">
                        <td class="py-3 px-3 text-center font-bold text-slate-700">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-slate-100 font-mono text-xs">
                                {{ $item->urutan }}
                            </span>
                        </td>
                        <td class="py-3 px-4">
                            <span class="font-bold text-slate-900 text-sm block">{{ $item->judul }}</span>
                            @if($item->deskripsi)
                                <span class="text-slate-500 text-[11px] block mt-0.5">{{ $item->deskripsi }}</span>
                            @endif
                            @if($item->file_pdf)
                                <div class="mt-1.5 flex items-center gap-1.5">
                                    <a href="{{ $item->file_pdf_url }}" target="_blank" 
                                       class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition-colors"
                                       title="Klik untuk membuka file PDF">
                                        <svg class="w-3 h-3 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                        <span class="max-w-[180px] truncate">{{ $item->file_nama_asli ?? 'Dokumen PDF' }}</span>
                                        <span class="text-rose-400">({{ $item->formatted_file_size }})</span>
                                    </a>
                                </div>
                            @endif
                        </td>
                        <td class="py-3 px-3.5 font-mono text-slate-600">
                            @if($item->slug === 'pak')
                                <a href="{{ route('fungsional.pak') }}" target="_blank" class="text-blue-600 hover:underline flex items-center gap-1">
                                    <span>/fungsional/pak</span>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                </a>
                            @else
                                <a href="{{ route('fungsional.show', $item->slug) }}" target="_blank" class="text-blue-600 hover:underline flex items-center gap-1">
                                    <span>/fungsional/{{ $item->slug }}</span>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                </a>
                            @endif
                        </td>
                        <td class="py-3 px-3 text-center">
                            @if($item->is_system)
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">
                                    Sistem (Kalkulasi)
                                </span>
                            @else
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                    Dinamis / Konten
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-3 text-center">
                            <div class="flex flex-wrap items-center justify-center gap-1">
                                @foreach($item->target_roles_labels as $lbl)
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold 
                                        {{ $lbl === 'Semua Pegawai' ? 'bg-blue-100 text-blue-800' : ($lbl === 'Staf Pelaksana' ? 'bg-amber-100 text-amber-800' : ($lbl === 'Fungsional' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700')) }}">
                                        {{ $lbl }}
                                    </span>
                                @endforeach
                            </div>
                        </td>
                        <td class="py-3 px-3 text-center">
                            <form action="{{ route('fungsional.admin.toggle', $item->id) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" 
                                        title="Klik untuk ubah status tampilan" 
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold transition-all {{ $item->is_active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-slate-200 text-slate-600 hover:bg-slate-300' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $item->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    <span>{{ $item->is_active ? 'Aktif' : 'Disembunyikan' }}</span>
                                </button>
                            </form>
                        </td>
                        <td class="py-3 px-4 text-center">
                            <div class="flex items-center justify-center gap-1.5">
                                @if($item->slug === 'pak')
                                    <a href="{{ route('fungsional.pak') }}" 
                                       target="_blank" 
                                       class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] transition-colors">
                                        Lihat
                                    </a>
                                @else
                                    <a href="{{ route('fungsional.show', $item->slug) }}" 
                                       target="_blank" 
                                       class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] transition-colors">
                                        Lihat
                                    </a>
                                @endif

                                <a href="{{ route('fungsional.admin.edit', $item->id) }}" 
                                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-[11px] transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    <span>Edit Konten</span>
                                </a>

                                @if(!$item->is_system)
                                <form action="{{ route('fungsional.admin.destroy', $item->id) }}" 
                                      method="POST" 
                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus sub menu ini? Seluruh konten di dalamnya akan terhapus.')" 
                                      class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="px-2 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-semibold text-[11px] transition-colors" 
                                            title="Hapus Sub Menu">
                                        Hapus
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-400">
                            Belum ada sub menu fungsional.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

@extends('layouts.app')

@section('title', 'Master Akun Pengguna')

@section('content')

<div class="space-y-6" x-data="{
    tambahModalOpen: false,
    editModalOpen: false,
    passwordModalOpen: false,
    editData: {},
    openEdit(u) {
        this.editData = { ...u };
        this.editModalOpen = true;
    },
    openPassword(u) {
        this.editData = { ...u, password: '' };
        this.passwordModalOpen = true;
    }
}">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Master Akun Pengguna</h1>
            <p class="text-xs sm:text-sm text-slate-500">Kelola akun login sistem, baik akun administrator maupun akun yang terhubung ke data pegawai</p>
        </div>
        
        @if(auth()->user()->isAdmin())
        <div class="flex items-center gap-2">
            <button @click="tambahModalOpen = true" 
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition-all duration-150">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>Tambah Akun Baru</span>
            </button>
        </div>
        @endif
    </div>

    <!-- Filters & Search Toolbar -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
        <form action="{{ route('users.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
            <!-- Search Keyword -->
            <div class="sm:col-span-2">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input type="text" 
                           name="search" 
                           value="{{ $search }}" 
                           placeholder="Cari Username, Nama, atau Email..." 
                           class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-900 text-xs sm:text-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all">
                </div>
            </div>

            <!-- Filter Role -->
            <div>
                <select name="role" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    <option value="">-- Semua Role --</option>
                    <option value="admin" {{ $roleFilter === 'admin' ? 'selected' : '' }}>Administrator</option>
                    <option value="kepala" {{ $roleFilter === 'kepala' ? 'selected' : '' }}>Kepala BPS</option>
                    <option value="kasi" {{ $roleFilter === 'kasi' ? 'selected' : '' }}>Kasubbag / Kasi</option>
                    <option value="staf" {{ $roleFilter === 'staf' ? 'selected' : '' }}>Staf / Fungsional</option>
                    <option value="ksk" {{ $roleFilter === 'ksk' ? 'selected' : '' }}>KSK</option>
                </select>
            </div>

            <!-- Filter Tipe Akun -->
            <div class="flex items-center gap-2">
                <select name="tipe" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    <option value="">-- Semua Tipe Akun --</option>
                    <option value="admin_pure" {{ $tipeFilter === 'admin_pure' ? 'selected' : '' }}>Admin / Non-Pegawai Saja</option>
                    <option value="pegawai" {{ $tipeFilter === 'pegawai' ? 'selected' : '' }}>Terhubung ke Pegawai</option>
                </select>
                @if(!empty($search) || !empty($roleFilter) || !empty($tipeFilter))
                <a href="{{ route('users.index') }}" title="Reset Filter" class="px-2.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold shrink-0">
                    Reset
                </a>
                @endif
            </div>
        </form>
    </div>

    <!-- User Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-3.5 whitespace-nowrap">Username</th>
                        <th class="py-3 px-3.5 min-w-[200px]">Nama Pengguna</th>
                        <th class="py-3 px-3.5 min-w-[200px]">Email</th>
                        <th class="py-3 px-3.5 text-center whitespace-nowrap">Hak Akses (Role)</th>
                        <th class="py-3 px-3.5 whitespace-nowrap">Status Akun</th>
                        <th class="py-3 px-3.5 text-center min-w-[140px]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $u)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <!-- 1. Username -->
                        <td class="py-3 px-3.5 font-mono font-semibold text-slate-900 whitespace-nowrap">
                            {{ $u->username }}
                        </td>

                        <!-- 2. Nama -->
                        <td class="py-3 px-3.5">
                            <span class="font-bold text-slate-900 block">{{ $u->name }}</span>
                            @if($u->pegawai)
                                <span class="text-[11px] text-slate-500">NIP: {{ $u->pegawai->nipbaru ?: $u->pegawai->niplama }}</span>
                            @endif
                        </td>

                        <!-- 3. Email -->
                        <td class="py-3 px-3.5 text-slate-600">
                            {{ $u->email }}
                        </td>

                        <!-- 4. Role -->
                        <td class="py-3 px-3.5 text-center whitespace-nowrap">
                            @if($u->isAdmin())
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800">
                                    Administrator
                                </span>
                            @elseif($u->isKepala())
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                    Kepala BPS
                                </span>
                            @elseif($u->isKasi())
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">
                                    Kasubbag / Kasi
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                                    {{ $u->role_label }}
                                </span>
                            @endif
                        </td>

                        <!-- 5. Tipe Akun -->
                        <td class="py-3 px-3.5 whitespace-nowrap">
                            @if($u->pegawai)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                    Terhubung ke Pegawai
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200/60">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                                    Admin / Sistem Standalone
                                </span>
                            @endif
                        </td>

                        <!-- 6. Aksi -->
                        <td class="py-3 px-3.5 text-center whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <button type="button" 
                                        @click="openEdit({{ json_encode($u) }})"
                                        class="px-2 py-1 rounded bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-[11px] transition-colors">
                                    Edit
                                </button>

                                <button type="button" 
                                        @click="openPassword({{ json_encode($u) }})"
                                        class="px-2 py-1 rounded bg-amber-50 hover:bg-amber-100 text-amber-700 font-semibold text-[11px] transition-colors">
                                    Password
                                </button>

                                @if(auth()->id() !== $u->id)
                                <form action="{{ route('users.destroy', $u->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun {{ $u->username }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2 py-1 rounded bg-red-50 hover:bg-red-100 text-red-700 font-semibold text-[11px] transition-colors">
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
                            Tidak ada akun pengguna yang cocok dengan kriteria pencarian.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="p-4 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
            <div>
                Menampilkan <strong>{{ $users->firstItem() ?? 0 }}</strong> s.d. <strong>{{ $users->lastItem() ?? 0 }}</strong> dari total <strong>{{ $users->total() }}</strong> akun
            </div>
            <div>
                {{ $users->links() }}
            </div>
        </div>
    </div>

    <!-- MODAL 1: Tambah Akun Baru -->
    <div x-show="tambahModalOpen" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen p-4 text-center">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="tambahModalOpen = false"></div>
            
            <div class="relative bg-white rounded-2xl max-w-md w-full p-6 text-left shadow-2xl border border-slate-200 overflow-hidden my-8">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Tambah Akun Pengguna / Admin</h3>
                        <p class="text-xs text-slate-500">Buat akun login sistem tanpa mencatatnya sebagai pegawai BPS</p>
                    </div>
                    <button @click="tambahModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                </div>

                <form action="{{ route('users.store') }}" method="POST" class="space-y-4">
                    @csrf
                    
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap / Nama Akun</label>
                        <input type="text" name="name" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Contoh: Administrator IT">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Username Login</label>
                        <input type="text" name="username" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Contoh: admin_it">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="admin@bps.go.id">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Password</label>
                        <input type="password" name="password" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Minimal 6 karakter">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Hak Akses (Role)</label>
                        <select name="role" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                            <option value="admin">Administrator (Akses Penuh Sistem)</option>
                            <option value="kepala">Kepala BPS</option>
                            <option value="kasi">Kasubbag / Kasi</option>
                            <option value="staf">Staf</option>
                            <option value="ksk">KSK</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                        <button type="button" @click="tambahModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold">Simpan Akun</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 2: Ubah Data Akun -->
    <div x-show="editModalOpen" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen p-4 text-center">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="editModalOpen = false"></div>
            
            <div class="relative bg-white rounded-2xl max-w-md w-full p-6 text-left shadow-2xl border border-slate-200 overflow-hidden my-8">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Ubah Data Akun</h3>
                        <p class="text-xs text-slate-500" x-text="editData.username"></p>
                    </div>
                    <button @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                </div>

                <form :action="'/users/' + editData.id" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')
                    
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap / Nama Akun</label>
                        <input type="text" name="name" x-model="editData.name" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Username Login</label>
                        <input type="text" name="username" x-model="editData.username" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" x-model="editData.email" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Hak Akses (Role)</label>
                        <select name="role" x-model="editData.role" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                            <option value="admin">Administrator</option>
                            <option value="kepala">Kepala BPS</option>
                            <option value="kasi">Kasubbag / Kasi</option>
                            <option value="staf">Staf</option>
                            <option value="ksk">KSK</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 3: Ganti Password -->
    <div x-show="passwordModalOpen" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen p-4 text-center">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="passwordModalOpen = false"></div>
            
            <div class="relative bg-white rounded-2xl max-w-sm w-full p-6 text-left shadow-2xl border border-slate-200 overflow-hidden my-8">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Ganti Password</h3>
                        <p class="text-xs text-slate-500" x-text="'Akun: ' + editData.username"></p>
                    </div>
                    <button @click="passwordModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                </div>

                <form :action="'/users/' + editData.id + '/password'" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')
                    
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Password Baru</label>
                        <input type="password" name="password" required placeholder="Minimal 6 karakter" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                        <button type="button" @click="passwordModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold">Update Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

@endsection

@extends('layouts.app')

@section('title', 'Data Pegawai')

@section('content')

<div class="space-y-6" x-data="{
    tambahModalOpen: false,
    editModalOpen: false,
    akunModalOpen: false,
    editData: {},
    openEdit(p) {
        this.editData = { 
            ...p, 
            name: p.nama || p.name,
            tim_kerja_ids: Array.isArray(p.tim_kerjas) ? p.tim_kerjas.map(t => Number(t.id)) : [],
            can_assess_kepatuhan: Boolean(p.user && p.user.can_assess_kepatuhan)
        };
        this.editModalOpen = true;
    },
    openAkun(p) {
        this.editData = { 
            ...p, 
            name: p.nama || p.name,
            username: p.user ? p.user.username : (p.username || ''), 
            role: p.user ? p.user.role : (p.role || 'staf'), 
            can_assess_kepatuhan: Boolean(p.user && p.user.can_assess_kepatuhan),
            password: '' 
        };
        this.akunModalOpen = true;
    }
}">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Daftar Pegawai</h1>
            <p class="text-xs sm:text-sm text-slate-500">Seluruh Pegawai BPS Kabupaten Asahan (1207)</p>
        </div>
        
        @if(auth()->user()->isAdmin() || auth()->user()->isKepala())
        <div class="flex items-center gap-2">
            <button @click="tambahModalOpen = true" 
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition-all duration-150">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>Tambah Pegawai</span>
            </button>
        </div>
        @endif
    </div>

    <!-- Filters & Search Toolbar -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
        <form action="{{ route('pegawai.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
            <!-- Search Keyword -->
            <div class="sm:col-span-2">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input type="text" 
                           name="search" 
                           value="{{ $search }}" 
                           placeholder="Cari Nama, NIP, Email, atau Jabatan..." 
                           class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-900 text-xs sm:text-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all">
                </div>
            </div>

            <!-- Filter Tim Kerja -->
            <div>
                <select name="tim_kerja" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    <option value="">-- Semua Tim Kerja --</option>
                    @foreach($timKerjaList as $tk)
                        <option value="{{ $tk }}" {{ $timKerjaFilter === $tk ? 'selected' : '' }}>{{ $tk }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Status -->
            <div class="flex items-center gap-2">
                <select name="status" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    <option value="">-- Status Pegawai --</option>
                    <option value="PNS" {{ $statusFilter === 'PNS' ? 'selected' : '' }}>PNS</option>
                    <option value="PPPK" {{ $statusFilter === 'PPPK' ? 'selected' : '' }}>PPPK</option>
                </select>
                @if(!empty($search) || !empty($timKerjaFilter) || !empty($statusFilter))
                <a href="{{ route('pegawai.index') }}" title="Reset Filter" class="px-2.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold shrink-0">
                    Reset
                </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table of 34 Employees -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-3.5 whitespace-nowrap">NIP Lama</th>
                        <th class="py-3 px-3.5 whitespace-nowrap">NIP Baru</th>
                        <th class="py-3 px-3.5 min-w-[200px]">Nama</th>
                        <th class="py-3 px-3.5 min-w-[180px]">Email</th>
                        <th class="py-3 px-3.5 min-w-[220px]">Jabatan</th>
                        <th class="py-3 px-3.5 whitespace-nowrap">Tim Kerja</th>
                        <th class="py-3 px-3.5 text-center whitespace-nowrap">Gol.Akhir</th>
                        <th class="py-3 px-3.5 text-center whitespace-nowrap">Status</th>
                        <th class="py-3 px-3.5 text-center min-w-[140px]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pegawais as $p)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <!-- 1. NIP Lama -->
                        <td class="py-3 px-3.5 font-mono text-slate-600 whitespace-nowrap">
                            {{ $p->niplama ?: '-' }}
                        </td>

                        <!-- 2. NIP Baru -->
                        <td class="py-3 px-3.5 font-mono text-slate-800 font-medium whitespace-nowrap">
                            {{ $p->nipbaru ?: '-' }}
                        </td>

                        <!-- 3. Nama -->
                        <td class="py-3 px-3.5">
                            <span class="font-bold text-slate-900 block">{{ $p->nama_lengkap }}</span>
                            <span class="text-[10px] text-slate-400 font-mono">User: {{ $p->user?->username ?? '-' }} &bull; {{ $p->user?->role_label ?? '-' }}</span>
                            @if($p->user?->can_assess_kepatuhan)
                                <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    Penilai Kepatuhan
                                </span>
                            @endif
                        </td>

                        <!-- 4. Email -->
                        <td class="py-3 px-3.5 text-slate-600">
                            {{ $p->email }}
                        </td>

                        <!-- 5. Jabatan -->
                        <td class="py-3 px-3.5 text-slate-800 font-medium">
                            {{ $p->jabatan ?: ($p->jabatanFungsional?->nama_jabatan ?? '-') }}
                        </td>

                        <!-- 6. Tim Kerja -->
                        <td class="py-3 px-3.5 text-slate-700 min-w-[160px]">
                            @if($p->timKerjas->isNotEmpty())
                                <div class="flex flex-wrap gap-1">
                                    @foreach($p->timKerjas as $tkItem)
                                        <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-100" title="{{ $tkItem->nama_tim }}">
                                            {{ $tkItem->singkatan ?: $tkItem->nama_tim }}
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                {{ $p->tim_kerja ?: ($p->unitKerja?->nama_pendek ?? '-') }}
                            @endif
                        </td>

                        <!-- 7. Gol.Akhir -->
                        <td class="py-3 px-3.5 text-center whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded font-bold text-slate-800 bg-slate-100">
                                {{ $p->golongan?->nama_golongan ?? '-' }}
                            </span>
                        </td>

                        <!-- 8. Status -->
                        <td class="py-3 px-3.5 text-center whitespace-nowrap">
                            @if($p->status_pegawai === 'PNS')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">
                                    PNS
                                </span>
                            @elseif($p->status_pegawai === 'PPPK')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                    PPPK
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                    -
                                </span>
                            @endif
                        </td>

                        <!-- 9. Ubah Actions -->
                        <td class="py-3 px-3.5 text-center whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <button type="button" 
                                        @click="openEdit({{ json_encode($p) }})"
                                        class="px-2 py-1 rounded bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-[11px] transition-colors">
                                    Data
                                </button>

                                <button type="button" 
                                        @click="openAkun({{ json_encode($p) }})"
                                        class="px-2 py-1 rounded bg-amber-50 hover:bg-amber-100 text-amber-700 font-semibold text-[11px] transition-colors">
                                    Akun
                                </button>

                                @if((auth()->user()->isAdmin() || auth()->user()->isKepala()) && $p->user)
                                <form action="{{ route('pegawai.toggle-kepatuhan', $p->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit"
                                            title="{{ $p->user->can_assess_kepatuhan ? 'Cabut akses Penilai Kepatuhan seluruh pegawai' : 'Beri akses Penilai Kepatuhan seluruh pegawai' }}"
                                            class="px-2 py-1 rounded font-semibold text-[11px] transition-colors border {{ $p->user->can_assess_kepatuhan ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200' : 'bg-slate-50 hover:bg-slate-100 text-slate-600 border-slate-200' }}">
                                        {{ $p->user->can_assess_kepatuhan ? '✓ Kepatuhan' : '+ Kepatuhan' }}
                                    </button>
                                </form>
                                @endif

                                @if((auth()->user()->isAdmin() || auth()->user()->isKepala()) && auth()->id() !== $p->user_id)
                                <form action="{{ route('pegawai.destroy', $p->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data pegawai {{ $p->nama }}?')">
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
                        <td colspan="9" class="py-12 text-center text-slate-400">
                            Tidak ada data pegawai yang cocok dengan pencarian.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="p-4 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
            <div>
                Menampilkan <strong>{{ $pegawais->firstItem() ?? 0 }}</strong> s.d. <strong>{{ $pegawais->lastItem() ?? 0 }}</strong> dari total <strong>{{ $pegawais->total() }}</strong> pegawai
            </div>
            <div>
                {{ $pegawais->links() }}
            </div>
        </div>
    </div>

    <!-- MODAL 1: Tambah Pegawai -->
    <div x-show="tambahModalOpen" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen p-4 text-center">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="tambahModalOpen = false"></div>
            
            <div class="relative bg-white rounded-2xl max-w-2xl w-full p-6 text-left shadow-2xl border border-slate-200 overflow-hidden my-8">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <h3 class="text-base font-bold text-slate-900">Tambah Pegawai Baru</h3>
                    <button @click="tambahModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                </div>

                <form action="{{ route('pegawai.store') }}" method="POST" class="space-y-4">
                    @csrf
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NIP Lama</label>
                            <input type="text" name="niplama" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Contoh: 340065999">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NIP Baru (18 Digit)</label>
                            <input type="text" name="nipbaru" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Contoh: 199501012020011001">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Gelar Depan</label>
                            <input type="text" name="gelar_depan" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Dr. / Drs.">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                            <input type="text" name="name" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Nama tanpa gelar">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Gelar Belakang</label>
                            <input type="text" name="gelar_belakang" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="S.Si, M.Si / SST">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Email BPS</label>
                            <input type="email" name="email" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="nama@bps.go.id">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jabatan Lengkap</label>
                            <input type="text" name="jabatan" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Statistisi Ahli Pertama BPS Kabupaten/Kota">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tim Kerja (Bisa pilih &gt; 1 tim)</label>
                            <input type="hidden" name="tim_kerja_ids_submitted" value="1">
                            <div class="max-h-32 overflow-y-auto rounded-xl bg-slate-50 border border-slate-200 p-2 space-y-1">
                                @foreach($masterTimKerja as $tk)
                                    <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer hover:bg-white px-1.5 py-0.5 rounded">
                                        <input type="checkbox" name="tim_kerja_ids[]" value="{{ $tk->id }}" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                        <span class="truncate" title="{{ $tk->nama_tim }}">{{ $tk->nama_tim }}@if($tk->singkatan) ({{ $tk->singkatan }})@endif</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jenjang Jabatan Fungsional</label>
                            <select name="jabatan_fungsional_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                                <option value="">-- Pilih Jenjang Fungsional --</option>
                                @foreach($jabatanFungsionals as $jf)
                                    <option value="{{ $jf->id }}">{{ $jf->nama_jabatan }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Golongan</label>
                            <select name="golongan_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                                <option value="">-- Pilih Golongan --</option>
                                @foreach($golongans as $g)
                                    <option value="{{ $g->id }}">{{ $g->nama_golongan }} - {{ $g->pangkat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                            <select name="status_pegawai" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                                <option value="PNS">PNS</option>
                                <option value="PPPK">PPPK</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-100">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Username Login</label>
                            <input type="text" name="username" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Password</label>
                            <input type="password" name="password" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white" value="bps1207">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Hak Akses (Role)</label>
                            <select name="role" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                                <option value="staf">Anggota Tim</option>
                                <option value="kasi">Ketua Tim</option>
                                <option value="kepala">Kepala BPS</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200">
                        <label class="flex items-start gap-2.5 cursor-pointer text-xs">
                            <input type="hidden" name="can_assess_kepatuhan" value="0">
                            <input type="checkbox" name="can_assess_kepatuhan" value="1" class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>
                                <strong class="block text-slate-800">Beri Akses Penilai Kepatuhan Seluruh Pegawai</strong>
                                <span class="text-[11px] text-slate-500">Pengguna dapat membuka menu Kepatuhan dan menilai seluruh pegawai (termasuk Kepala BPS dan dirinya sendiri).</span>
                            </span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                        <button type="button" @click="tambahModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold">Simpan Pegawai</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 2: Edit Data Pegawai -->
    <div x-show="editModalOpen" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen p-4 text-center">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="editModalOpen = false"></div>
            
            <div class="relative bg-white rounded-2xl max-w-2xl w-full p-6 text-left shadow-2xl border border-slate-200 overflow-hidden my-8">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <h3 class="text-base font-bold text-slate-900">Ubah Data Pegawai</h3>
                    <button @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                </div>

                <form :action="'/pegawai/' + editData.id" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NIP Lama</label>
                            <input type="text" name="niplama" x-model="editData.niplama" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NIP Baru (18 Digit)</label>
                            <input type="text" name="nipbaru" x-model="editData.nipbaru" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Gelar Depan</label>
                            <input type="text" name="gelar_depan" x-model="editData.gelar_depan" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                            <input type="text" name="name" x-model="editData.name" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Gelar Belakang</label>
                            <input type="text" name="gelar_belakang" x-model="editData.gelar_belakang" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Email BPS</label>
                            <input type="email" name="email" x-model="editData.email" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jabatan Lengkap</label>
                            <input type="text" name="jabatan" x-model="editData.jabatan" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tim Kerja (Bisa pilih &gt; 1 tim)</label>
                            <input type="hidden" name="tim_kerja_ids_submitted" value="1">
                            <div class="max-h-32 overflow-y-auto rounded-xl bg-slate-50 border border-slate-200 p-2 space-y-1">
                                @foreach($masterTimKerja as $tk)
                                    <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer hover:bg-white px-1.5 py-0.5 rounded">
                                        <input type="checkbox" name="tim_kerja_ids[]" value="{{ $tk->id }}" x-model="editData.tim_kerja_ids" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                        <span class="truncate" title="{{ $tk->nama_tim }}">{{ $tk->nama_tim }}@if($tk->singkatan) ({{ $tk->singkatan }})@endif</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jenjang Jabatan Fungsional</label>
                            <select name="jabatan_fungsional_id" x-model="editData.jabatan_fungsional_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                                <option value="">-- Pilih Jenjang Fungsional --</option>
                                @foreach($jabatanFungsionals as $jf)
                                    <option value="{{ $jf->id }}">{{ $jf->nama_jabatan }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Golongan</label>
                            <select name="golongan_id" x-model="editData.golongan_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                                <option value="">-- Pilih Golongan --</option>
                                @foreach($golongans as $g)
                                    <option value="{{ $g->id }}">{{ $g->nama_golongan }} - {{ $g->pangkat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                            <select name="status_pegawai" x-model="editData.status_pegawai" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                                <option value="PNS">PNS</option>
                                <option value="PPPK">PPPK</option>
                            </select>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200">
                        <label class="flex items-start gap-2.5 cursor-pointer text-xs">
                            <input type="hidden" name="can_assess_kepatuhan" value="0">
                            <input type="checkbox" name="can_assess_kepatuhan" value="1" x-model="editData.can_assess_kepatuhan" class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>
                                <strong class="block text-slate-800">Akses Penilai Kepatuhan Seluruh Pegawai</strong>
                                <span class="text-[11px] text-slate-500">Pengguna dapat membuka menu Kepatuhan dan menilai seluruh pegawai (termasuk Kepala BPS dan dirinya sendiri).</span>
                            </span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 3: Ubah Akun & Password -->
    <div x-show="akunModalOpen" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen p-4 text-center">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="akunModalOpen = false"></div>
            
            <div class="relative bg-white rounded-2xl max-w-md w-full p-6 text-left shadow-2xl border border-slate-200 overflow-hidden my-8">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Ubah Akun & Hak Akses</h3>
                        <p class="text-xs text-slate-500" x-text="editData.name"></p>
                    </div>
                    <button @click="akunModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                </div>

                <form :action="'/pegawai/' + editData.id + '/password'" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')
                    
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Username</label>
                        <input type="text" name="username" x-model="editData.username" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Hak Akses (Role)</label>
                        <select name="role" x-model="editData.role" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                            <option value="staf">Anggota Tim</option>
                            <option value="kasi">Ketua Tim</option>
                            <option value="kepala">Kepala BPS</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Ganti Password (Kosongkan jika tidak diganti)</label>
                        <input type="password" name="password" x-model="editData.password" placeholder="••••••••" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    </div>

                    <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200">
                        <label class="flex items-start gap-2.5 cursor-pointer text-xs">
                            <input type="hidden" name="can_assess_kepatuhan" value="0">
                            <input type="checkbox" name="can_assess_kepatuhan" value="1" x-model="editData.can_assess_kepatuhan" class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>
                                <strong class="block text-slate-800">Akses Penilai Kepatuhan Seluruh Pegawai</strong>
                                <span class="text-[11px] text-slate-500">Pengguna dapat menilai kepatuhan seluruh pegawai.</span>
                            </span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                        <button type="button" @click="akunModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold">Update Akun</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

@endsection

@extends('layouts.app')

@section('title', 'Master Kegiatan Statistik')

@section('content')

<div class="space-y-6" x-data="{
    tambahModalOpen: false,
    editModalOpen: false,
    kategoriTingkat: 'semua',
    editData: {
        id: '',
        kode_kegiatan: '',
        nama_kegiatan: '',
        satuan: '',
        bukti_fisik: '',
        angka_kredit: 0,
        pelaksana_pemula: 0,
        pelaksana: 0,
        pelaksana_lanjutan: 0,
        penyelia: 0,
        pertama: 0,
        muda: 0,
        madya: 0,
        utama: 0,
        id_unitkerja: '1'
    },
    openEdit(keg) {
        this.editData = { ...keg };
        this.editModalOpen = true;
    }
}">

    <!-- Page Header & Action Button -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Master Kegiatan & Butir Angka Kredit</h1>
            <p class="text-xs sm:text-sm text-slate-500">Bank Aktivitas Statistik & Tugas Jabatan BPS Kabupaten Asahan</p>
        </div>

        @if(auth()->user()->isAdmin() || auth()->user()->isKepala())
        <div class="flex items-center gap-2">
            <button @click="tambahModalOpen = true" 
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition-all duration-150">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>Tambah Kegiatan Baru</span>
            </button>
        </div>
        @endif
    </div>

    <!-- Filters & Search Toolbar -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
        <form action="{{ route('master.kegiatan.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="sm:col-span-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari Uraian Kegiatan, Kode Butir, Satuan, atau Bukti Fisik..." 
                       class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white">
            </div>
            <div class="flex items-center gap-2">
                <select name="unit_kerja" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    <option value="">-- Semua Tim Kerja --</option>
                    @foreach($unitKerjas as $u)
                        <option value="{{ $u->kode }}" {{ $unitKerjaFilter === $u->kode ? 'selected' : '' }}>{{ $u->nama_panjang }}</option>
                    @endforeach
                </select>
                @if(!empty($search) || !empty($unitKerjaFilter))
                <a href="{{ route('master.kegiatan.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold shrink-0">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table of Master Kegiatan -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-3.5 w-12 text-center">No</th>
                        <th class="py-3 px-3.5 whitespace-nowrap">Kode Butir</th>
                        <th class="py-3 px-3.5">Uraian Nama Kegiatan</th>
                        <th class="py-3 px-3.5">Subject Matter / Tim</th>
                        <th class="py-3 px-3.5 text-center">Satuan</th>
                        <th class="py-3 px-3.5 text-center">AK Standar</th>
                        <th class="py-3 px-3.5">Bukti Fisik</th>
                        @if(auth()->user()->isAdmin() || auth()->user()->isKepala())
                        <th class="py-3 px-3.5 text-center w-28">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($kegiatans as $idx => $k)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="py-3 px-3.5 text-center text-slate-400 font-medium">
                            {{ ($kegiatans->currentPage() - 1) * $kegiatans->perPage() + $idx + 1 }}
                        </td>
                        <td class="py-3 px-3.5 font-mono text-slate-600 font-semibold whitespace-nowrap">
                            {{ $k->kode_kegiatan ?: '-' }}
                        </td>
                        <td class="py-3 px-3.5 text-slate-900 font-medium">
                            {{ $k->nama_kegiatan }}
                        </td>
                        <td class="py-3 px-3.5 text-slate-600">
                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700">
                                {{ $k->unitKerja?->nama_pendek ?? 'Umum' }}
                            </span>
                        </td>
                        <td class="py-3 px-3.5 text-center text-slate-600 font-medium whitespace-nowrap">
                            {{ $k->satuan }}
                        </td>
                        <td class="py-3 px-3.5 text-center font-bold text-blue-600 whitespace-nowrap">
                            {{ number_format($k->angka_kredit, 4) }}
                        </td>
                        <td class="py-3 px-3.5 text-slate-500">
                            {{ $k->bukti_fisik ?: '-' }}
                        </td>
                        @if(auth()->user()->isAdmin() || auth()->user()->isKepala())
                        <td class="py-3 px-3.5 text-center whitespace-nowrap">
                            <div class="flex items-center justify-center gap-1.5">
                                <button type="button" @click="openEdit({{ json_encode($k) }})" 
                                        class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-[11px] transition-colors">
                                    Edit
                                </button>
                                <form action="{{ route('master.kegiatan.destroy', $k->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kegiatan ini?')">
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
                        <td colspan="{{ (auth()->user()->isAdmin() || auth()->user()->isKepala()) ? 8 : 7 }}" class="py-12 text-center text-slate-400">
                            Tidak ada master kegiatan ditemukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
            <div>
                Menampilkan <strong>{{ $kegiatans->firstItem() ?? 0 }}</strong> s.d. <strong>{{ $kegiatans->lastItem() ?? 0 }}</strong> dari total <strong>{{ $kegiatans->total() }}</strong> kegiatan
            </div>
            <div>
                {{ $kegiatans->links() }}
            </div>
        </div>
    </div>


    <!-- ========================================================================= -->
    <!-- MODAL TAMBAH KEGIATAN BARU                                                -->
    <!-- ========================================================================= -->
    <div x-show="tambahModalOpen" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen p-4 text-center">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" @click="tambahModalOpen = false"></div>
            
            <div class="relative bg-white rounded-2xl max-w-2xl w-full p-6 text-left shadow-2xl border border-slate-200 overflow-hidden my-8">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Tambah Master Kegiatan Baru</h3>
                        <p class="text-xs text-slate-500">Daftarkan aktivitas statistik atau tugas fungsional baru</p>
                    </div>
                    <button @click="tambahModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                </div>

                <form action="{{ route('master.kegiatan.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama / Uraian Kegiatan <span class="text-red-500">*</span></label>
                        <input type="text" name="nama_kegiatan" required class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Contoh: Pengawasan Lapangan Survei Angkatan Kerja Nasional (Sakernas)">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Butir / Kegiatan</label>
                            <input type="text" name="kode_kegiatan" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Misal: III.B.1.a">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan <span class="text-red-500">*</span></label>
                            <input type="text" name="satuan" required value="Dokumen" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Dokumen, Blok Sensus, Laporan">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Subject Matter / Tim</label>
                            <select name="id_unitkerja" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                                @foreach($unitKerjas as $u)
                                    <option value="{{ $u->kode }}">{{ $u->nama_panjang }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Bukti Fisik</label>
                            <input type="text" name="bukti_fisik" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Contoh: Dokumen Kuesioner / Laporan / SK">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Angka Kredit Standar / Maksimal</label>
                            <input type="number" step="0.0001" min="0" name="angka_kredit" value="0.0000" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white font-mono">
                        </div>
                    </div>

                    <!-- Rincian Angka Kredit Jenjang Fungsional (Opsional Sesuai Perka BPS) -->
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800">Rincian Angka Kredit (AK) Berdasarkan Jenjang Jabatan</span>
                            <span class="text-[11px] text-slate-400">Opsional</span>
                        </div>
                        
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Pelaksana Pemula</label>
                                <input type="number" step="0.0001" min="0" name="pelaksana_pemula" value="0.0000" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Pelaksana / Terampil</label>
                                <input type="number" step="0.0001" min="0" name="pelaksana" value="0.0000" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Pelaksana Lanjutan</label>
                                <input type="number" step="0.0001" min="0" name="pelaksana_lanjutan" value="0.0000" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Penyelia</label>
                                <input type="number" step="0.0001" min="0" name="penyelia" value="0.0000" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-2 border-t border-slate-200/60">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Ahli Pertama</label>
                                <input type="number" step="0.0001" min="0" name="pertama" value="0.0000" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Ahli Muda</label>
                                <input type="number" step="0.0001" min="0" name="muda" value="0.0000" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Ahli Madya</label>
                                <input type="number" step="0.0001" min="0" name="madya" value="0.0000" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Ahli Utama</label>
                                <input type="number" step="0.0001" min="0" name="utama" value="0.0000" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono">
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                        <button type="button" @click="tambahModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm">Simpan Kegiatan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- ========================================================================= -->
    <!-- MODAL EDIT KEGIATAN                                                       -->
    <!-- ========================================================================= -->
    <div x-show="editModalOpen" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen p-4 text-center">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" @click="editModalOpen = false"></div>
            
            <div class="relative bg-white rounded-2xl max-w-2xl w-full p-6 text-left shadow-2xl border border-slate-200 overflow-hidden my-8">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Edit Master Kegiatan</h3>
                        <p class="text-xs text-slate-500">Perbarui data kegiatan dan bobot angka kredit</p>
                    </div>
                    <button @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
                </div>

                <form :action="'{{ url('/master/kegiatan') }}/' + editData.id" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama / Uraian Kegiatan <span class="text-red-500">*</span></label>
                        <input type="text" name="nama_kegiatan" x-model="editData.nama_kegiatan" required class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Butir / Kegiatan</label>
                            <input type="text" name="kode_kegiatan" x-model="editData.kode_kegiatan" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan <span class="text-red-500">*</span></label>
                            <input type="text" name="satuan" x-model="editData.satuan" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Subject Matter / Tim</label>
                            <select name="id_unitkerja" x-model="editData.id_unitkerja" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                                @foreach($unitKerjas as $u)
                                    <option value="{{ $u->kode }}">{{ $u->nama_panjang }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Bukti Fisik</label>
                            <input type="text" name="bukti_fisik" x-model="editData.bukti_fisik" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Angka Kredit Standar / Maksimal</label>
                            <input type="number" step="0.0001" min="0" name="angka_kredit" x-model="editData.angka_kredit" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white font-mono">
                        </div>
                    </div>

                    <!-- Rincian Angka Kredit Jenjang Fungsional -->
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                        <span class="text-xs font-bold text-slate-800 block">Rincian Angka Kredit (AK) Jenjang Jabatan</span>
                        
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Pelaksana Pemula</label>
                                <input type="number" step="0.0001" min="0" name="pelaksana_pemula" x-model="editData.pelaksana_pemula" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Pelaksana / Terampil</label>
                                <input type="number" step="0.0001" min="0" name="pelaksana" x-model="editData.pelaksana" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Pelaksana Lanjutan</label>
                                <input type="number" step="0.0001" min="0" name="pelaksana_lanjutan" x-model="editData.pelaksana_lanjutan" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Penyelia</label>
                                <input type="number" step="0.0001" min="0" name="penyelia" x-model="editData.penyelia" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-2 border-t border-slate-200/60">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Ahli Pertama</label>
                                <input type="number" step="0.0001" min="0" name="pertama" x-model="editData.pertama" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Ahli Muda</label>
                                <input type="number" step="0.0001" min="0" name="muda" x-model="editData.muda" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Ahli Madya</label>
                                <input type="number" step="0.0001" min="0" name="madya" x-model="editData.madya" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Ahli Utama</label>
                                <input type="number" step="0.0001" min="0" name="utama" x-model="editData.utama" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono">
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

@endsection

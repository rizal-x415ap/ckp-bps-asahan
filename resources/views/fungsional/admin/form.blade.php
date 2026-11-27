@extends('layouts.app')

@section('title', $isEdit ? 'Edit Sub Menu: ' . $item->judul : 'Tambah Sub Menu Fungsional Baru')

@section('content')
<div class="space-y-6" x-data="fungsionalEditor">

    <!-- Top Card Header -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('fungsional.admin.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">
                    &larr; Kembali ke Daftar Sub Menu
                </a>
                <span class="text-slate-300">/</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                    {{ $isEdit ? 'Edit Sub Menu' : 'Tambah Baru' }}
                </span>
            </div>
            <h2 class="text-lg font-bold text-slate-800 mt-1">
                {{ $isEdit ? 'Edit Sub Menu: ' . $item->judul : 'Tambah Sub Menu Fungsional Baru' }}
            </h2>
        </div>

        @if($isEdit && !$item->is_system)
        <div>
            <a href="{{ route('fungsional.show', $item->slug) }}" target="_blank" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                <span>Lihat Halaman Pembaca</span>
            </a>
        </div>
        @endif
    </div>

    @if(isset($errors) && $errors->any())
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs space-y-1">
        <p class="font-bold">Terdapat beberapa kesalahan input:</p>
        <ul class="list-disc pl-5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Form Content -->
    <form action="{{ $isEdit ? route('fungsional.admin.update', $item->id) : route('fungsional.admin.store') }}" 
          method="POST" 
          enctype="multipart/form-data" 
          class="space-y-6">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <!-- Card Pengaturan Menu -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6 space-y-5">
            <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2">
                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                <span>Identitas & Pengaturan Akses Sub Menu</span>
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <!-- Judul Sub Menu -->
                <div class="md:col-span-2 space-y-1.5">
                    <label class="block font-bold text-slate-700">Judul Sub Menu <span class="text-red-500">*</span></label>
                    <input type="text" 
                           name="judul" 
                           value="{{ old('judul', $item->judul) }}" 
                           required 
                           placeholder="Contoh: Petunjuk Kinerja Staf Pelaksana" 
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-600 shadow-xs">
                    <span class="text-[11px] text-slate-400">Nama sub menu yang tampil pada menu dropdown sidebar 'Fungsional'.</span>
                </div>

                <!-- Urutan -->
                <div class="space-y-1.5">
                    <label class="block font-bold text-slate-700">Urutan Tampilan <span class="text-red-500">*</span></label>
                    <input type="number" 
                           name="urutan" 
                           value="{{ old('urutan', $item->urutan ?? 1) }}" 
                           required 
                           min="0" 
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-600 shadow-xs">
                    <span class="text-[11px] text-slate-400">Nomor urutan posisi di dalam menu dropdown sidebar (1, 2, 3...).</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <!-- Slug URL -->
                <div class="md:col-span-2 space-y-1.5">
                    <label class="block font-bold text-slate-700">Slug URL <span class="text-red-500">*</span></label>
                    <div class="flex items-center rounded-xl border border-slate-300 overflow-hidden shadow-xs focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600">
                        <span class="px-3 py-2 bg-slate-50 border-r border-slate-200 text-slate-500 font-mono text-[11px]">
                            /fungsional/
                        </span>
                        <input type="text" 
                               name="slug" 
                               value="{{ old('slug', $item->slug) }}" 
                               {{ $item->is_system ? 'readonly' : 'required' }} 
                               placeholder="petunjuk-staf" 
                               class="w-full px-3 py-2 border-0 text-xs font-mono font-bold text-slate-800 focus:ring-0 {{ $item->is_system ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : 'bg-white' }}">
                    </div>
                    @if($item->is_system)
                        <span class="text-[11px] text-blue-600 font-medium">Slug sistem tidak dapat diubah agar tautan bawaan tidak terputus.</span>
                    @else
                        <span class="text-[11px] text-slate-400">Hanya huruf kecil, angka, dan tanda hubung (-). Contoh: <code>petunjuk-staf-2026</code></span>
                    @endif
                </div>

                <!-- Status Aktif -->
                <div class="space-y-1.5 flex flex-col justify-center">
                    <label class="block font-bold text-slate-700 mb-1">Status Publikasi</label>
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" 
                               name="is_active" 
                               value="1" 
                               {{ old('is_active', $item->is_active ?? true) ? 'checked' : '' }} 
                               class="w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                        <span class="text-xs font-semibold text-slate-800">Aktifkan Sub Menu</span>
                    </label>
                    <span class="text-[11px] text-slate-400">Jika dinonaktifkan, sub menu tidak akan muncul di sidebar.</span>
                </div>
            </div>

            <!-- Deskripsi Singkat -->
            <div class="space-y-1.5 text-xs">
                <label class="block font-bold text-slate-700">Deskripsi Singkat / Subtitle</label>
                <input type="text" 
                       name="deskripsi" 
                       value="{{ old('deskripsi', $item->deskripsi) }}" 
                       placeholder="Contoh: Panduan dan petunjuk teknis pelaksanaan tugas bagi staf pelaksana" 
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-600 shadow-xs">
                <span class="text-[11px] text-slate-400">Teks penjelasan singkat yang ditampilkan pada header kartu halaman pembaca.</span>
            </div>

            <!-- Pengaturan Target Role Pengguna -->
            <div class="space-y-2.5 pt-4 border-t border-slate-100">
                <div>
                    <label class="block font-bold text-slate-800 text-xs">
                        Tampilkan Sub Menu Ini Untuk Role:
                    </label>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Tentukan siapa saja yang dapat melihat menu ini di sidebar. Anda dapat memilih <strong>Semua Pegawai</strong> atau hanya untuk role tertentu (misal: <strong>Staf Pelaksana</strong>).
                    </p>
                </div>

                @php
                    $currentRoles = old('target_roles', $item->target_roles ?? ['semua']);
                    if (!is_array($currentRoles)) {
                        $currentRoles = ['semua'];
                    }
                @endphp

                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5 pt-1">
                    <!-- Semua Pegawai -->
                    <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-white hover:border-blue-300 cursor-pointer transition-all">
                        <input type="checkbox" name="target_roles[]" value="semua" 
                               {{ in_array('semua', $currentRoles) ? 'checked' : '' }}
                               class="w-4 h-4 mt-0.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-800">Semua Pegawai</span>
                            <span class="block text-[10px] text-slate-500">Tampil untuk semua akun</span>
                        </div>
                    </label>

                    <!-- Staf Pelaksana -->
                    <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-white hover:border-blue-300 cursor-pointer transition-all">
                        <input type="checkbox" name="target_roles[]" value="staf" 
                               {{ in_array('staf', $currentRoles) ? 'checked' : '' }}
                               class="w-4 h-4 mt-0.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-800">Staf Pelaksana</span>
                            <span class="block text-[10px] text-slate-500">Khusus pegawai role staf</span>
                        </div>
                    </label>

                    <!-- Pejabat Fungsional -->
                    <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-white hover:border-blue-300 cursor-pointer transition-all">
                        <input type="checkbox" name="target_roles[]" value="fungsional" 
                               {{ in_array('fungsional', $currentRoles) ? 'checked' : '' }}
                               class="w-4 h-4 mt-0.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-800">Fungsional</span>
                            <span class="block text-[10px] text-slate-500">Statistisi / Prankomp</span>
                        </div>
                    </label>

                    <!-- Kasi / Kasubbag TU -->
                    <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-white hover:border-blue-300 cursor-pointer transition-all">
                        <input type="checkbox" name="target_roles[]" value="kasi" 
                               {{ in_array('kasi', $currentRoles) ? 'checked' : '' }}
                               class="w-4 h-4 mt-0.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-800">Kasi / Kasubbag</span>
                            <span class="block text-[10px] text-slate-500">Eselon IV / Pengawas</span>
                        </div>
                    </label>

                    <!-- Kepala BPS -->
                    <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-white hover:border-blue-300 cursor-pointer transition-all">
                        <input type="checkbox" name="target_roles[]" value="kepala" 
                               {{ in_array('kepala', $currentRoles) ? 'checked' : '' }}
                               class="w-4 h-4 mt-0.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-800">Kepala BPS</span>
                            <span class="block text-[10px] text-slate-500">Pimpinan kantor</span>
                        </div>
                    </label>

                    <!-- KSK -->
                    <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-white hover:border-blue-300 cursor-pointer transition-all">
                        <input type="checkbox" name="target_roles[]" value="ksk" 
                               {{ in_array('ksk', $currentRoles) ? 'checked' : '' }}
                               class="w-4 h-4 mt-0.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-800">KSK</span>
                            <span class="block text-[10px] text-slate-500">Statistik Kecamatan</span>
                        </div>
                    </label>

                    <!-- Admin -->
                    <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-white hover:border-blue-300 cursor-pointer transition-all">
                        <input type="checkbox" name="target_roles[]" value="admin" 
                               {{ in_array('admin', $currentRoles) ? 'checked' : '' }}
                               class="w-4 h-4 mt-0.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-800">Administrator</span>
                            <span class="block text-[10px] text-slate-500">Pengelola sistem</span>
                        </div>
                    </label>
                </div>
            </div>
        </div>

        <!-- Card Upload Dokumen Panduan PDF -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6 space-y-4">
            <div class="border-b border-slate-100 pb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                        <span>Dokumen Panduan / Lampiran File PDF</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Unggah berkas PDF buku panduan aplikasi atau dokumen regulasi yang dapat dibaca dan diunduh langsung oleh pegawai.</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 self-start sm:self-auto">
                    Maks. 25 MB (.pdf)
                </span>
            </div>

            @if($item->file_pdf)
            <!-- Info File PDF yang Sedang Aktif -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-slate-900 truncate max-w-xs sm:max-w-md">
                                {{ $item->file_nama_asli ?? basename($item->file_pdf) }}
                            </span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                {{ $item->formatted_file_size }}
                            </span>
                        </div>
                        <span class="text-[11px] text-slate-400 block mt-0.5">File PDF tersimpan dan aktif ditampilkan di halaman pembaca.</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ $item->file_pdf_url }}" target="_blank" 
                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold shadow-xs transition-colors">
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                        <span>Lihat PDF</span>
                    </a>
                    
                    <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-semibold cursor-pointer transition-colors">
                        <input type="checkbox" name="hapus_pdf" value="1" class="w-3.5 h-3.5 text-red-600 rounded border-red-300 focus:ring-red-500">
                        <span>Hapus File Ini</span>
                    </label>
                </div>
            </div>
            @endif

            <!-- Input Upload File PDF -->
            <div class="space-y-2">
                <label class="block font-bold text-slate-700 text-xs">
                    {{ $item->file_pdf ? 'Ganti File PDF (Opsional)' : 'Pilih File PDF Dokumen Panduan' }}
                </label>
                <input type="file" 
                       name="file_pdf" 
                       accept="application/pdf"
                       class="block w-full text-xs text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer border border-slate-300 rounded-xl bg-slate-50/50 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p class="text-[11px] text-slate-400">
                    {{ $item->file_pdf ? 'Biarkan kosong jika tidak ingin mengganti file PDF yang sedang aktif.' : 'Pilih file buku panduan bertipe PDF (maks. 25 MB). Pengguna dapat langsung membaca preview dokumen ini dan mengunduhnya.' }}
                </p>
            </div>
        </div>

        <!-- Hidden input for initial konten to prevent HTML attribute quotes collision -->
        <input type="hidden" id="initial-konten-value" value="{{ $item->konten ?? '' }}">

        <!-- Card Editor Konten -->
        @if(!$item->is_system)
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        <span>Isi Konten Sub Menu</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Mendukung format HTML lengkap (kartu informasi, tabel, daftar nomor, catatan info)</p>
                </div>

                <!-- Tab Mode Editor / Preview -->
                <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200 text-xs">
                    <button type="button" 
                            @click="activeTab = 'edit'" 
                            :class="activeTab === 'edit' ? 'bg-white text-blue-700 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                            class="px-3 py-1.5 rounded-lg transition-all">
                        ✏️ Editor HTML
                    </button>
                    <button type="button" 
                            @click="activeTab = 'preview'" 
                            :class="activeTab === 'preview' ? 'bg-white text-blue-700 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                            class="px-3 py-1.5 rounded-lg transition-all">
                        👁️ Pratinjau Tampilan
                    </button>
                </div>
            </div>

            <!-- Toolbar Bantuan Template Cepat -->
            <div x-show="activeTab === 'edit'" class="flex flex-wrap items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs">
                <span class="text-slate-500 font-semibold text-[11px] mr-1">Sisipkan Format Cepat:</span>
                <button type="button" @click="insertTemplate('card')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 font-medium text-[11px] shadow-xs">
                    + Kartu Info
                </button>
                <button type="button" @click="insertTemplate('table')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 font-medium text-[11px] shadow-xs">
                    + Tabel Rinci
                </button>
                <button type="button" @click="insertTemplate('callout')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 font-medium text-[11px] shadow-xs">
                    + Kotak Catatan
                </button>
                <button type="button" @click="insertTemplate('list')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 font-medium text-[11px] shadow-xs">
                    + Daftar Nomor
                </button>
            </div>

            <!-- Editor View -->
            <div x-show="activeTab === 'edit'">
                <textarea name="konten" 
                          x-ref="textareaKonten"
                          x-model="kontenHtml"
                          rows="16" 
                          class="w-full p-4 rounded-xl border border-slate-300 font-mono text-xs text-slate-800 bg-white leading-relaxed focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-600 shadow-xs" 
                          placeholder="Masukkan format HTML atau tulisan konten di sini..."></textarea>
            </div>

            <!-- Live Preview View -->
            <div x-show="activeTab === 'preview'" class="p-5 rounded-xl border border-slate-200 bg-slate-50/50 min-h-[300px]" x-cloak>
                <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-3">Pratinjau Hasil Pembaca:</div>
                <div class="prose max-w-none text-xs" x-html="kontenHtml || '<p class=\'italic text-slate-400\'>Belum ada konten ditulis...</p>'"></div>
            </div>
        </div>
        @else
        <div class="p-5 rounded-2xl bg-blue-50 border border-blue-200 text-xs text-blue-900 space-y-1">
            <h4 class="font-bold flex items-center gap-1.5">ℹ️ Sub Menu Sistem Otomatis</h4>
            <p class="text-blue-800 leading-relaxed">
                Sub menu <strong>{{ $item->judul }}</strong> merupakan menu sistem yang menghitung Usul Penetapan Angka Kredit (PAK) secara dinamis dari catatan realisasi CKP tahunan pegawai. Anda dapat mengatur judul, deskripsi, urutan, status aktif, dan role pengguna yang dapat melihatnya.
            </p>
        </div>
        @endif

        <!-- Action Buttons -->
        <div class="flex items-center justify-between pt-2">
            <a href="{{ route('fungsional.admin.index') }}" 
               class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                Batal
            </a>

            <button type="submit" 
                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md hover:shadow-lg transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>

</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('fungsionalEditor', () => ({
        activeTab: 'edit',
        kontenHtml: document.getElementById('initial-konten-value')?.value || '',
        insertTemplate(type) {
            let tpl = '';
            if (type === 'card') {
                tpl = '\n<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 space-y-2 my-3">\n    <h3 class="font-bold text-slate-900 text-sm">Judul Kartu Informasi</h3>\n    <p class="text-slate-600 text-xs leading-relaxed">Tuliskan uraian detail informasi atau ketentuan di sini...</p>\n</div>\n';
            } else if (type === 'table') {
                tpl = '\n<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden my-4">\n    <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200">\n        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Judul Tabel</h3>\n    </div>\n    <div class="overflow-x-auto">\n        <table class="w-full text-left border-collapse text-xs">\n            <thead>\n                <tr class="bg-slate-100/80 border-b border-slate-200 text-slate-700 font-semibold">\n                    <th class="py-2.5 px-4 w-12 text-center">No</th>\n                    <th class="py-2.5 px-4">Uraian / Kategori</th>\n                    <th class="py-2.5 px-4 text-right">Keterangan</th>\n                </tr>\n            </thead>\n            <tbody class="divide-y divide-slate-100">\n                <tr class="hover:bg-slate-50/80">\n                    <td class="py-2.5 px-4 text-center text-slate-500">1</td>\n                    <td class="py-2.5 px-4 font-semibold text-slate-800">Contoh Baris 1</td>\n                    <td class="py-2.5 px-4 text-right font-bold text-blue-700">Nilai / Catatan</td>\n                </tr>\n            </tbody>\n        </table>\n    </div>\n</div>\n';
            } else if (type === 'callout') {
                tpl = '\n<div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-xs my-3 space-y-1">\n    <h4 class="font-bold flex items-center gap-1.5">📌 Catatan Penting</h4>\n    <p class="text-blue-800 leading-relaxed">Tuliskan petunjuk khusus atau perhatian penting di sini.</p>\n</div>\n';
            } else if (type === 'list') {
                tpl = '\n<ol class="list-decimal pl-5 space-y-2 text-xs text-slate-700 leading-relaxed my-3">\n    <li><strong>Poin Pertama:</strong> Penjelasan mengenai ketentuan butir pertama.</li>\n    <li><strong>Poin Kedua:</strong> Penjelasan mengenai ketentuan butir kedua.</li>\n</ol>\n';
            }
            this.kontenHtml += tpl;
            if (this.$refs.textareaKonten) {
                this.$refs.textareaKonten.value = this.kontenHtml;
            }
        }
    }));
});
</script>
@endsection

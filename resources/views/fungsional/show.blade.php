@extends('layouts.app')

@section('title', $menu->judul)

@section('content')
<div class="space-y-6">

    <!-- Header & Quick Navigation -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                    Fungsional BPS
                </span>
                <span class="text-slate-300">/</span>
                <span class="text-xs font-semibold text-slate-500">{{ $menu->judul }}</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight mt-1">{{ $menu->judul }}</h1>
            @if($menu->deskripsi)
                <p class="text-xs sm:text-sm text-slate-500 mt-1">{{ $menu->deskripsi }}</p>
            @endif
        </div>

        @if(auth()->user()->isAdmin())
        <div class="flex items-center gap-2">
            <a href="{{ route('fungsional.admin.edit', $menu->id) }}" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                <span>Edit Konten Ini</span>
            </a>
            <a href="{{ route('fungsional.admin.index') }}" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                <span>Kelola Menu</span>
            </a>
        </div>
        @endif
    </div>

    <!-- Sub Menu Navigation Pills -->
    @if(isset($allMenus) && $allMenus->count() > 1)
    <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs">
        @foreach($allMenus as $m)
            @if($m->slug === 'pak')
                <a href="{{ route('fungsional.pak') }}" 
                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl whitespace-nowrap transition-all font-semibold {{ $menu->slug === 'pak' ? 'bg-blue-600 text-white shadow-xs' : 'bg-white hover:bg-slate-100 text-slate-700 border border-slate-200' }}">
                    <span>{{ $m->judul }}</span>
                </a>
            @else
                <a href="{{ route('fungsional.show', $m->slug) }}" 
                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl whitespace-nowrap transition-all font-semibold {{ $menu->slug === $m->slug ? 'bg-blue-600 text-white shadow-xs' : 'bg-white hover:bg-slate-100 text-slate-700 border border-slate-200' }}">
                    <span>{{ $m->judul }}</span>
                </a>
            @endif
        @endforeach
    </div>
    @endif

    <!-- Dynamic Content & Document Area -->
    <div class="space-y-6">

        <!-- Dokumen Panduan PDF (Jika Ada) -->
        @if($menu->file_pdf)
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
            <!-- Header Dokumen PDF -->
            <div class="p-4 sm:p-5 bg-gradient-to-r from-slate-900 to-slate-800 text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-11 h-11 rounded-xl bg-red-500/20 border border-red-500/30 flex items-center justify-center shrink-0 text-red-400">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-red-600 text-white tracking-wider uppercase">Buku Panduan PDF</span>
                            <span class="text-xs text-slate-300 font-mono">{{ $menu->formatted_file_size }}</span>
                        </div>
                        <h2 class="text-sm sm:text-base font-bold text-white mt-1 truncate" title="{{ $menu->file_nama_asli ?? $menu->judul . '.pdf' }}">
                            {{ $menu->file_nama_asli ?? $menu->judul . '.pdf' }}
                        </h2>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ $menu->file_pdf_url }}" target="_blank" 
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white text-xs font-semibold border border-slate-700 transition-colors shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                        <span>Tab Baru</span>
                    </a>
                    <a href="{{ $menu->file_pdf_url }}" download="{{ $menu->file_nama_asli ?? ($menu->slug . '.pdf') }}" 
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-md transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        <span>Unduh Dokumen</span>
                    </a>
                </div>
            </div>

            <!-- Pratinjau Dokumen PDF Interaktif -->
            <div class="p-2 sm:p-3 bg-slate-100 border-t border-slate-200">
                <div class="relative w-full rounded-xl overflow-hidden bg-slate-200 border border-slate-300 shadow-inner">
                    <iframe src="{{ $menu->file_pdf_url }}#toolbar=1&navpanes=1" 
                            class="w-full h-[640px] sm:h-[800px] border-0" 
                            title="Pratinjau Dokumen Panduan">
                        <div class="p-8 text-center bg-white space-y-3">
                            <p class="text-xs text-slate-600">Peramban Anda tidak mendukung pratinjau PDF langsung.</p>
                            <a href="{{ $menu->file_pdf_url }}" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-semibold">
                                Unduh / Buka Dokumen PDF
                            </a>
                        </div>
                    </iframe>
                </div>
                <div class="mt-2 px-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 text-[11px] text-slate-500">
                    <div class="flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span>Gunakan tombol zoom, scroll, atau rotasi di dalam bingkai PDF untuk membaca.</span>
                    </div>
                    <a href="{{ $menu->file_pdf_url }}" target="_blank" class="text-blue-600 hover:underline font-semibold flex items-center gap-1">
                        <span>Buka Layar Penuh</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>
        </div>
        @endif

        <!-- Konten Penjelasan HTML (Jika Ada) -->
        @if(!empty($menu->konten))
            <div class="space-y-4">
                {!! $menu->konten !!}
            </div>
        @elseif(!$menu->file_pdf)
            <!-- Tampilan Kosong Jika Konten Maupun PDF Belum Diisi -->
            <div class="bg-white rounded-2xl p-12 text-center border border-slate-200/80 shadow-sm space-y-3">
                <svg class="w-12 h-12 text-slate-300 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <h3 class="text-sm font-bold text-slate-700">Konten & Dokumen Belum Diisi</h3>
                <p class="text-xs text-slate-400 max-w-sm mx-auto">Admin belum mengunggah buku panduan PDF atau materi penjelasan untuk sub menu ini.</p>
                @if(auth()->user()->isAdmin())
                <a href="{{ route('fungsional.admin.edit', $menu->id) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-semibold shadow-sm hover:bg-blue-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    <span>Unggah Panduan PDF / Isi Konten Sekarang &rarr;</span>
                </a>
                @endif
            </div>
        @endif

    </div>

</div>
@endsection

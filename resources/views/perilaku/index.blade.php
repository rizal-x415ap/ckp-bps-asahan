@extends('layouts.app')

@section('title', 'Penilaian Perilaku Kerja')

@section('content')
<div class="space-y-6">

    <!-- Header & Filter Subordinat -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-800">Penilaian Perilaku Kerja Pegawai</h2>
            <p class="text-xs text-slate-500">Evaluasi 6 aspek standar perilaku PNS oleh Pejabat Penilai</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <form method="GET" action="{{ route('perilaku-kerja.index') }}" class="flex flex-wrap items-center gap-2.5">
                @if($subordinats->isNotEmpty())
                <!-- Pemilih Pegawai -->
                <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                    <label for="user_id" class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        <span>Pegawai:</span>
                    </label>
                    <select name="user_id" id="user_id" onchange="this.form.submit()" 
                            class="py-1.5 pl-3 pr-8 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors max-w-[240px]">
                        @foreach($subordinats as $sub)
                            <option value="{{ $sub->id }}" {{ $targetUser->id == $sub->id ? 'selected' : '' }}>
                                {{ $sub->nama_lengkap }} ({{ $sub->role_label }})
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <!-- Pemilih Tahun -->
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
        </div>
    </div>

    <!-- Identitas Pegawai yang Dinilai -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 text-xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <div class="flex"><span class="w-32 text-slate-500 font-medium">Pegawai Dinilai</span><span class="font-bold text-slate-900">: {{ $targetUser->nama_lengkap }}</span></div>
                <div class="flex"><span class="w-32 text-slate-500 font-medium">NIP</span><span class="font-semibold text-slate-800">: {{ $targetUser->nipbaru ?: '-' }}</span></div>
                <div class="flex"><span class="w-32 text-slate-500 font-medium">Jabatan</span><span class="font-semibold text-slate-800">: {{ $targetUser->jabatan ?: $targetUser->role_label }}</span></div>
            </div>
            <div class="space-y-1.5">
                <div class="flex"><span class="w-32 text-slate-500 font-medium">Pejabat Penilai</span><span class="font-bold text-slate-900">: {{ $penilai->nama_lengkap }}</span></div>
                <div class="flex"><span class="w-32 text-slate-500 font-medium">NIP Penilai</span><span class="font-semibold text-slate-800">: {{ $penilai->nipbaru ?: '-' }}</span></div>
                <div class="flex"><span class="w-32 text-slate-500 font-medium">Tahun Penilaian</span><span class="font-semibold text-slate-800">: {{ $tahun }}</span></div>
            </div>
        </div>
    </div>

    <!-- Form Input Nilai 6 Unsur Perilaku -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Formulir Penilaian 6 Aspek Perilaku</h3>
            <span class="text-xs font-semibold text-blue-600">Skala 0 s.d. 100</span>
        </div>

        <form method="POST" action="{{ route('perilaku-kerja.store', $targetUser->id) }}" class="p-6 space-y-5">
            @csrf
            <input type="hidden" name="tahun" value="{{ $tahun }}">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">1. Orientasi Pelayanan</label>
                    <p class="text-[11px] text-slate-400 mb-2">Sikap dan perilaku kerja PNS dalam memberikan pelayanan terbaik kepada pihak yang dilayani.</p>
                    <input type="number" step="0.01" name="orientasi_pelayanan" value="{{ $perilaku->orientasi_pelayanan }}" min="0" max="100" required
                           class="w-full rounded-xl border-slate-300 py-2 px-3 focus:ring-blue-500 focus:border-blue-500 font-semibold text-slate-800">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">2. Integritas</label>
                    <p class="text-[11px] text-slate-400 mb-2">Keselarasan antara perkataan dan perbuatan serta komitmen moral dan etika.</p>
                    <input type="number" step="0.01" name="integritas" value="{{ $perilaku->integritas }}" min="0" max="100" required
                           class="w-full rounded-xl border-slate-300 py-2 px-3 focus:ring-blue-500 focus:border-blue-500 font-semibold text-slate-800">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">3. Komitmen</label>
                    <p class="text-[11px] text-slate-400 mb-2">Kemauan dan kemampuan untuk menyelaraskan sikap dan tindakan PNS untuk mewujudkan tujuan organisasi.</p>
                    <input type="number" step="0.01" name="komitmen" value="{{ $perilaku->komitmen }}" min="0" max="100" required
                           class="w-full rounded-xl border-slate-300 py-2 px-3 focus:ring-blue-500 focus:border-blue-500 font-semibold text-slate-800">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">4. Disiplin</label>
                    <p class="text-[11px] text-slate-400 mb-2">Kesanggupan PNS untuk menaati kewajiban dan menghindari larangan yang ditentukan.</p>
                    <input type="number" step="0.01" name="disiplin" value="{{ $perilaku->disiplin }}" min="0" max="100" required
                           class="w-full rounded-xl border-slate-300 py-2 px-3 focus:ring-blue-500 focus:border-blue-500 font-semibold text-slate-800">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">5. Kerjasama</label>
                    <p class="text-[11px] text-slate-400 mb-2">Kemauan dan kemampuan PNS untuk bekerja sama dengan rekan kerja, atasan, dan bawahan.</p>
                    <input type="number" step="0.01" name="kerjasama" value="{{ $perilaku->kerjasama }}" min="0" max="100" required
                           class="w-full rounded-xl border-slate-300 py-2 px-3 focus:ring-blue-500 focus:border-blue-500 font-semibold text-slate-800">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">6. Kepemimpinan (Opsional / Pejabat Struktural)</label>
                    <p class="text-[11px] text-slate-400 mb-2">Kemampuan memotivasi dan mengarahkan bawahan dalam mencapai tujuan (kosongkan jika staf pelaksana).</p>
                    <input type="number" step="0.01" name="kepemimpinan" value="{{ $perilaku->kepemimpinan }}" min="0" max="100"
                           class="w-full rounded-xl border-slate-300 py-2 px-3 focus:ring-blue-500 focus:border-blue-500 font-semibold text-slate-800" placeholder="Kosongkan jika bukan pejabat struktur">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-200 flex items-center justify-between">
                <div class="text-xs text-slate-500">
                    Nilai Rata-rata Saat Ini: <span class="font-bold text-slate-900 text-sm ml-1">{{ number_format($perilaku->nilai_rata_rata, 2) }}</span>
                    <span class="ml-2 font-semibold text-emerald-600">({{ $perilaku->kategori }})</span>
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition-colors">
                    Simpan Nilai Perilaku Kerja
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

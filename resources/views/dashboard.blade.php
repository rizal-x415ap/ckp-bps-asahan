@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
<div class="space-y-6">

    <!-- 1. Hero Welcome Banner (Semua Role) -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-700 via-indigo-700 to-blue-900 text-white shadow-xl shadow-blue-500/10 p-6 sm:p-8">
        <div class="relative flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex items-start sm:items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center text-2xl font-bold text-white shrink-0 shadow-inner">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <h2 class="text-xl sm:text-2xl font-bold tracking-tight text-white">{{ $user->nama_lengkap }}</h2>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white/20 text-white border border-white/20">
                            {{ $user->role_label }}
                        </span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-400/20 text-emerald-300 border border-emerald-400/30">
                            {{ $user->status_pegawai }}
                        </span>
                        @if($user->isFungsional())
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-400/20 text-amber-300 border border-amber-400/30">
                            Fungsional
                        </span>
                        @endif
                    </div>
                    <p class="text-sm text-blue-100 flex flex-wrap items-center gap-x-4 gap-y-1">
                        <span><strong>NIP Baru:</strong> {{ $user->nipbaru ?: '-' }}</span>
                        <span><strong>Tim Kerja:</strong> {{ $user->tim_kerja ?: ($user->unitKerja?->nama_panjang ?? 'BPS Kabupaten Asahan') }}</span>
                        <span><strong>Golongan:</strong> {{ $user->golongan?->nama_golongan ?? '-' }} ({{ $user->golongan?->pangkat ?? '-' }})</span>
                    </p>
                    <p class="text-xs text-blue-200 mt-1">
                        <strong>Jabatan:</strong> {{ $user->jabatan ?: '-' }}
                    </p>
                </div>
            </div>

            <!-- Filter Bulan & Tahun -->
            <form action="{{ route('dashboard') }}" method="GET" class="flex items-center gap-2 bg-slate-900/40 backdrop-blur-md p-2 rounded-xl border border-white/10 shrink-0">
                <select name="bulan" onchange="this.form.submit()" class="bg-slate-900/80 text-white text-xs font-medium rounded-lg px-3 py-2 border border-white/10 focus:outline-none focus:ring-1 focus:ring-blue-400">
                    @foreach($bulanNames as $num => $nama)
                        <option value="{{ $num }}" {{ $bulan == $num ? 'selected' : '' }}>{{ $nama }}</option>
                    @endforeach
                </select>
                <select name="tahun" onchange="this.form.submit()" class="bg-slate-900/80 text-white text-xs font-medium rounded-lg px-3 py-2 border border-white/10 focus:outline-none focus:ring-1 focus:ring-blue-400">
                    @foreach($arrayTahun as $y)
                        <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>


    {{-- ========================================================================= --}}
    {{-- A. DASHBOARD KHUSUS ROLE: ADMINISTRATOR                                   --}}
    {{-- ========================================================================= --}}
    @if($user->isAdmin())
    
    <!-- 4 Key Admin Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Total Pegawai Satker</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $totalPegawai }}</h3>
                <p class="text-xs text-slate-400 mt-1">
                    <span class="text-blue-600 font-semibold">{{ $totalPns }} PNS</span> &bull; 
                    <span class="text-emerald-600 font-semibold">{{ $totalPppk }} PPPK</span> &bull;
                    <span class="text-amber-600 font-semibold">{{ $totalFungsional }} Fung.</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Bank Master Kegiatan</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $totalKegiatan }}</h3>
                <p class="text-xs text-slate-400 mt-1">Aktivitas Statistik Resmi</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Target Diajukan ({{ $bulanNames[$bulan] }})</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $pegawaiTargetCount }} <span class="text-xs font-normal text-slate-400">dari {{ $totalPegawai }}</span></h3>
                <div class="w-28 bg-slate-100 rounded-full h-1.5 mt-2 overflow-hidden">
                    <div class="bg-blue-600 h-1.5 rounded-full" style="width: {{ $totalPegawai > 0 ? min(100, round(($pegawaiTargetCount / $totalPegawai) * 100)) : 0 }}%"></div>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">CKP Disetujui ({{ $bulanNames[$bulan] }})</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $ckpDisetujuiCount }} <span class="text-xs font-normal text-slate-400">Pegawai</span></h3>
                <p class="text-xs text-emerald-600 font-semibold mt-1">{{ $pegawaiRealisasiCount }} Diajukan Realisasi</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>
    </div>

    <!-- Admin Quick Action Toolbar -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <a href="{{ route('pegawai.index') }}" class="flex items-center gap-3 p-3.5 rounded-xl bg-white border border-slate-200/80 hover:border-blue-500 hover:shadow-sm transition-all group">
            <div class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
            </div>
            <div>
                <span class="text-xs font-bold text-slate-800 block">Kelola Pegawai</span>
                <span class="text-[11px] text-slate-400">Tambah & Edit ASN</span>
            </div>
        </a>

        <a href="{{ route('master.kegiatan.index') }}" class="flex items-center gap-3 p-3.5 rounded-xl bg-white border border-slate-200/80 hover:border-purple-500 hover:shadow-sm transition-all group">
            <div class="w-9 h-9 rounded-lg bg-purple-50 text-purple-600 group-hover:bg-purple-600 group-hover:text-white flex items-center justify-center transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
            </div>
            <div>
                <span class="text-xs font-bold text-slate-800 block">Master Kegiatan</span>
                <span class="text-[11px] text-slate-400">Butir & Angka Kredit</span>
            </div>
        </a>

        <a href="{{ route('ckp.approval.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="flex items-center gap-3 p-3.5 rounded-xl bg-white border border-slate-200/80 hover:border-amber-500 hover:shadow-sm transition-all group">
            <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 group-hover:bg-amber-600 group-hover:text-white flex items-center justify-center transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div>
                <span class="text-xs font-bold text-slate-800 block">Persetujuan CKP</span>
                <span class="text-[11px] text-slate-400">Review Pengajuan Satker</span>
            </div>
        </a>

        <a href="{{ route('ckp.rekap-all', ['tahun' => $tahun]) }}" class="flex items-center gap-3 p-3.5 rounded-xl bg-white border border-slate-200/80 hover:border-emerald-500 hover:shadow-sm transition-all group">
            <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white flex items-center justify-center transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
            </div>
            <div>
                <span class="text-xs font-bold text-slate-800 block">Rekap CKP Tahunan</span>
                <span class="text-[11px] text-slate-400">Matriks 12 Bulan</span>
            </div>
        </a>
    </div>

    <!-- Admin: Matriks Monitoring CKP Seluruh Pegawai BPS Asahan Bulan Ini -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden" x-data="{ search: '', timFilter: '' }">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Matriks Monitoring Status CKP Pegawai ({{ $bulanNames[$bulan] }} {{ $tahun }})</h3>
                <p class="text-xs text-slate-500 mt-0.5">Monitoring kelengkapan Target, Realisasi, dan Nilai CKP seluruh pegawai BPS Kabupaten Asahan</p>
            </div>
            <div class="flex items-center gap-2">
                <input type="text" x-model="search" placeholder="Cari nama / NIP..." class="px-3 py-1.5 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-none focus:ring-1 focus:ring-blue-500">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">Nama Pegawai & NIP</th>
                        <th class="py-3 px-4">Tim Kerja / Jabatan</th>
                        <th class="py-3 px-4 text-center">Target (Keg.)</th>
                        <th class="py-3 px-4 text-center">Status Target</th>
                        <th class="py-3 px-4 text-center">Status Realisasi</th>
                        <th class="py-3 px-4 text-center">Nilai CKP</th>
                        <th class="py-3 px-4 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($allUsers as $idx => $u)
                    @php
                        $uPenilaian = $allPenilaians->get($u->id);
                        $uTargetInfo = $allTargetCounts->get($u->id);
                        $targetCount = $uTargetInfo ? $uTargetInfo->count : 0;
                        $statusTarget = $uPenilaian?->status_target ?? ($targetCount > 0 ? 'draft' : 'belum');
                        $statusRealisasi = $uPenilaian?->status_realisasi ?? 'belum';
                        $nilaiCkp = $uPenilaian && $statusRealisasi === 'disetujui' ? $uPenilaian->capaian_kinerja : null;
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition-colors" x-show="search === '' || '{{ strtolower($u->nama_lengkap . ' ' . $u->nipbaru) }}'.includes(search.toLowerCase())">
                        <td class="py-3 px-4 text-center text-slate-400 font-medium">{{ $idx + 1 }}</td>
                        <td class="py-3 px-4">
                            <span class="font-bold text-slate-900 block">{{ $u->nama_lengkap }}</span>
                            <span class="text-[11px] text-slate-500 font-mono">{{ $u->nipbaru ?: $u->niplama }}</span>
                        </td>
                        <td class="py-3 px-4">
                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700">
                                {{ $u->tim_kerja ?: ($u->unitKerja?->nama_pendek ?? '-') }}
                            </span>
                            <span class="text-[11px] text-slate-500 block truncate max-w-xs">{{ $u->jabatan ?: '-' }}</span>
                        </td>
                        <td class="py-3 px-4 text-center">
                            <span class="font-bold {{ $targetCount > 0 ? 'text-blue-600' : 'text-slate-400' }}">{{ $targetCount }}</span>
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($statusTarget === 'disetujui')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700">Disetujui</span>
                            @elseif($statusTarget === 'diajukan')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-700">Diajukan</span>
                            @elseif($statusTarget === 'draft')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">Draft</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-red-100 text-red-600">Belum</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($statusRealisasi === 'disetujui')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700">Disetujui</span>
                            @elseif($statusRealisasi === 'ditolak')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-red-100 text-red-700">Ditolak</span>
                            @elseif($statusRealisasi === 'diajukan')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-700">Diajukan</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500">Belum</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center font-bold">
                            @if($nilaiCkp !== null)
                                <span class="text-blue-600">{{ number_format($nilaiCkp, 2) }}</span>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center">
                            <a href="{{ route('ckp.approval.detail', ['user' => $u->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-[11px] transition-colors">
                                <span>Periksa</span> &rarr;
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-6 text-slate-400">Tidak ada data pegawai.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>


    {{-- ========================================================================= --}}
    {{-- B. DASHBOARD KHUSUS ROLE: KEPALA BPS                                      --}}
    {{-- ========================================================================= --}}
    @elseif($user->isKepala())

    <!-- 4 Key Executive Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Total Pegawai Satker</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $totalPegawai }}</h3>
                <p class="text-xs text-slate-400 mt-1">
                    <span class="text-blue-600 font-semibold">{{ $totalPns }} PNS</span> &bull; 
                    <span class="text-emerald-600 font-semibold">{{ $totalPppk }} PPPK</span>
                </p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Menunggu Persetujuan Anda</p>
                <h3 class="text-2xl font-bold text-amber-600 mt-1">{{ $pendingTargetApprovals + $pendingRealisasiApprovals }}</h3>
                <p class="text-xs text-slate-400 mt-1">Target: {{ $pendingTargetApprovals }} &bull; Realisasi: {{ $pendingRealisasiApprovals }}</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Rata-rata Capaian Satker</p>
                <h3 class="text-2xl font-bold text-blue-600 mt-1">{{ $avgCkpSatker > 0 ? number_format($avgCkpSatker, 2) : 'Belum Ada' }}</h3>
                <p class="text-xs text-slate-400 mt-1">CKP Bulan {{ $bulanNames[$bulan] }}</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Target CKP Pribadi</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $myTargetCount }} <span class="text-xs font-normal text-slate-400">Kegiatan</span></h3>
                <p class="text-xs text-emerald-600 font-semibold mt-1">{{ $myRealisasiCount }} Realisasi Diisi</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>
    </div>

    <!-- Alert Persetujuan SKP Pegawai untuk Kepala -->
    @if(isset($pendingSkpCount) && $pendingSkpCount > 0)
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-5 rounded-2xl bg-blue-500/10 border border-blue-500/30 text-blue-950">
        <div class="flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center text-white shrink-0 shadow-md shadow-blue-500/20">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h4 class="text-sm font-bold text-blue-950">Pengajuan Sasaran Kinerja Pegawai (SKP) Menunggu Persetujuan</h4>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-200 text-blue-800 animate-pulse">Perlu Tindakan</span>
                </div>
                <p class="text-xs text-blue-800 mt-0.5">Terdapat <strong>{{ $pendingSkpCount }} Pegawai</strong> yang telah mengajukan target tahunan SKP tahun {{ $tahun }} dan siap Anda verifikasi/setujui.</p>
            </div>
        </div>
        <a href="{{ route('skp.index', array_filter(['user_id' => $pendingSkpFirstUserId ?? null, 'tahun' => $tahun])) }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition-colors shrink-0">
            Periksa SKP Sekarang &rarr;
        </a>
    </div>
    @endif

    <!-- Alert Persetujuan CKP Pimpinan -->
    @if($pendingTargetApprovals > 0 || $pendingRealisasiApprovals > 0)
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-5 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-900">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-500 flex items-center justify-center text-white shrink-0 shadow-md shadow-amber-500/20">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            <div>
                <h4 class="text-sm font-bold text-amber-900">Pengajuan CKP Menunggu Persetujuan Kepala BPS</h4>
                <p class="text-xs text-amber-700">Terdapat <strong>{{ $pendingTargetApprovals }} Target</strong> dan <strong>{{ $pendingRealisasiApprovals }} Realisasi</strong> dari Kasi dan Staf yang siap Anda verifikasi.</p>
            </div>
        </div>
        <a href="{{ route('ckp.approval.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sm transition-colors shrink-0">
            Periksa Sekarang &rarr;
        </a>
    </div>
    @endif

    <!-- Kepala: Overview Progres per Tim Kerja / Seksi -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Progres Capaian Kinerja per Tim Kerja ({{ $bulanNames[$bulan] }} {{ $tahun }})</h3>
                <p class="text-xs text-slate-500">Status penyelesaian target dan realisasi di masing-masing unit/fungsi</p>
            </div>
            <a href="{{ route('ckp.rekap-all', ['tahun' => $tahun]) }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
                Lihat Rekap Seluruhnya &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($timKerjaOverview as $tko)
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-bold text-slate-800">{{ $tko['nama'] }}</h4>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700">{{ $tko['total'] }} ASN</span>
                </div>
                <div class="space-y-1.5 text-xs">
                    <div class="flex justify-between text-slate-500">
                        <span>Target Terkumpul:</span>
                        <strong class="text-slate-800">{{ $tko['target_submitted'] }} / {{ $tko['total'] }}</strong>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                        <div class="bg-blue-600 h-1.5 rounded-full" style="width: {{ $tko['total'] > 0 ? min(100, round(($tko['target_submitted'] / $tko['total']) * 100)) : 0 }}%"></div>
                    </div>
                    <div class="flex justify-between text-slate-500 pt-1">
                        <span>CKP Selesai Dinilai:</span>
                        <strong class="text-emerald-700">{{ $tko['realisasi_approved'] }} / {{ $tko['total'] }}</strong>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>


    {{-- ========================================================================= --}}
    {{-- C. DASHBOARD KHUSUS ROLE: KASI / KASUBBAG TU                              --}}
    {{-- ========================================================================= --}}
    @elseif($user->isKasi())

    <!-- 4 Key Kasi Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Anggota Tim Kerja Anda</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $teamCount }} <span class="text-xs font-normal text-slate-400">Pegawai</span></h3>
                <p class="text-xs text-slate-500 mt-1">{{ $user->led_tim_kerja_display !== '-' ? $user->led_tim_kerja_display : 'Unit Kerja' }}</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Menunggu Persetujuan Kasi</p>
                <h3 class="text-2xl font-bold text-amber-600 mt-1">{{ $teamPendingTargets + $teamPendingRealisasis }}</h3>
                <p class="text-xs text-slate-400 mt-1">Target: {{ $teamPendingTargets }} &bull; Realisasi: {{ $teamPendingRealisasis }}</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Kepatuhan Staf Diinput</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $teamKepatuhanDone }} <span class="text-xs font-normal text-slate-400">dari {{ $teamCount }}</span></h3>
                <div class="w-28 bg-slate-100 rounded-full h-1.5 mt-2 overflow-hidden">
                    <div class="bg-emerald-500 h-1.5 rounded-full" style="width: {{ $teamCount > 0 ? min(100, round(($teamKepatuhanDone / $teamCount) * 100)) : 0 }}%"></div>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">CKP Pribadi Kasi</p>
                <h3 class="text-2xl font-bold text-blue-600 mt-1">{{ $myTargetCount }} <span class="text-xs font-normal text-slate-400">Target</span></h3>
                <p class="text-xs text-slate-400 mt-1">Realisasi: {{ $myRealisasiCount }} diisi</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
            </div>
        </div>
    </div>

    <!-- Alert Persetujuan SKP Staf Tim untuk Kasi -->
    @if(isset($teamPendingSkpCount) && $teamPendingSkpCount > 0)
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-5 rounded-2xl bg-blue-500/10 border border-blue-500/30 text-blue-950">
        <div class="flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center text-white shrink-0 shadow-md shadow-blue-500/20">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h4 class="text-sm font-bold text-blue-950">Pengajuan Sasaran Kinerja Pegawai (SKP) Menunggu Persetujuan</h4>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-200 text-blue-800 animate-pulse">Perlu Tindakan</span>
                </div>
                <p class="text-xs text-blue-800 mt-0.5">Terdapat <strong>{{ $teamPendingSkpCount }} Staf</strong> di tim kerja Anda yang telah mengajukan target tahunan SKP tahun {{ $tahun }} dan menunggu persetujuan Anda.</p>
            </div>
        </div>
        <a href="{{ route('skp.index', array_filter(['user_id' => $teamPendingSkpFirstUserId ?? null, 'tahun' => $tahun])) }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition-colors shrink-0">
            Periksa SKP Sekarang &rarr;
        </a>
    </div>
    @endif

    <!-- Alert Persetujuan CKP Staf untuk Kasi -->
    @if(($teamPendingTargets ?? 0) > 0 || ($teamPendingRealisasis ?? 0) > 0)
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-5 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-900">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-500 flex items-center justify-center text-white shrink-0 shadow-md shadow-amber-500/20">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            <div>
                <h4 class="text-sm font-bold text-amber-900">Pengajuan CKP Menunggu Persetujuan Kasubbag / Kasi</h4>
                <p class="text-xs text-amber-700">Terdapat <strong>{{ $teamPendingTargets }} Target</strong> dan <strong>{{ $teamPendingRealisasis }} Realisasi</strong> dari staf tim kerja yang siap Anda verifikasi.</p>
            </div>
        </div>
        <a href="{{ route('ckp.approval.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sm transition-colors shrink-0">
            Periksa Sekarang &rarr;
        </a>
    </div>
    @endif

    <!-- Tabel Monitoring Staf Tim Kerja Kasi -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Status Kinerja Anggota {{ $user->led_tim_kerja_display !== '-' ? $user->led_tim_kerja_display : 'Tim Kerja' }} ({{ $bulanNames[$bulan] }} {{ $tahun }})</h3>
                <p class="text-xs text-slate-500 mt-0.5">Daftar staf bawahan langsung yang dinilai oleh Anda</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('ckp.kepatuhan.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                    Entri Kepatuhan Staf
                </a>
                <a href="{{ route('perilaku-kerja.index', ['tahun' => $tahun]) }}" class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition-colors">
                    Nilai Perilaku Kerja
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">Nama Staf & NIP</th>
                        <th class="py-3 px-4">Jabatan</th>
                        <th class="py-3 px-4 text-center">Target (Keg.)</th>
                        <th class="py-3 px-4 text-center">Status Target</th>
                        <th class="py-3 px-4 text-center">Status Realisasi</th>
                        <th class="py-3 px-4 text-center">Nilai CKP</th>
                        <th class="py-3 px-4 text-center w-28">Persetujuan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($myTeamMembers as $idx => $stafMember)
                    @php
                        $stafPenilaian = $teamPenilaians->get($stafMember->id);
                        $stafTargetInfo = $teamTargetCounts->get($stafMember->id);
                        $targetCount = $stafTargetInfo ? $stafTargetInfo->count : 0;
                        $statusTarget = $stafPenilaian?->status_target ?? ($targetCount > 0 ? 'draft' : 'belum');
                        $statusRealisasi = $stafPenilaian?->status_realisasi ?? 'belum';
                        $nilaiCkp = $stafPenilaian && $statusRealisasi === 'disetujui' ? $stafPenilaian->capaian_kinerja : null;
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-3 px-4 text-center text-slate-400 font-medium">{{ $idx + 1 }}</td>
                        <td class="py-3 px-4">
                            <span class="font-bold text-slate-900 block">{{ $stafMember->nama_lengkap }}</span>
                            <span class="text-[11px] text-slate-500 font-mono">{{ $stafMember->nipbaru ?: $stafMember->niplama }}</span>
                        </td>
                        <td class="py-3 px-4 text-slate-600">{{ $stafMember->jabatan ?: 'Staf Pelaksana' }}</td>
                        <td class="py-3 px-4 text-center font-bold {{ $targetCount > 0 ? 'text-blue-600' : 'text-slate-400' }}">{{ $targetCount }}</td>
                        <td class="py-3 px-4 text-center">
                            @if($statusTarget === 'disetujui')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700">Disetujui</span>
                            @elseif($statusTarget === 'diajukan')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-700">Diajukan</span>
                            @elseif($statusTarget === 'draft')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">Draft</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-red-100 text-red-600">Belum</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($statusRealisasi === 'disetujui')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700">Disetujui</span>
                            @elseif($statusRealisasi === 'ditolak')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-red-100 text-red-700">Ditolak</span>
                            @elseif($statusRealisasi === 'diajukan')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-700">Diajukan</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500">Belum</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center font-bold">
                            @if($nilaiCkp !== null)
                                <span class="text-blue-600">{{ number_format($nilaiCkp, 2) }}</span>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center">
                            <a href="{{ route('ckp.approval.detail', ['user' => $stafMember->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-[11px] transition-colors">
                                <span>Nilai</span> &rarr;
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-6 text-slate-400">Belum ada anggota staf terdaftar di tim kerja ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>


    {{-- ========================================================================= --}}
    {{-- D. DASHBOARD KHUSUS ROLE: STAF / FUNGSIONAL                               --}}
    {{-- ========================================================================= --}}
    @elseif($user->isStaf())

    <!-- 4 Key Staf Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Target CKP-T ({{ $bulanNames[$bulan] }})</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $myTargetCount }} <span class="text-xs font-normal text-slate-400">Kegiatan</span></h3>
                <p class="text-xs text-slate-400 mt-1">Total AK: <strong class="text-slate-700">{{ number_format($myAkTotal, 4) }}</strong></p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Realisasi Diisi</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $myRealisasiCount }} <span class="text-xs font-normal text-slate-400">dari {{ $myTargetCount }}</span></h3>
                <div class="w-28 bg-slate-100 rounded-full h-1.5 mt-2 overflow-hidden">
                    <div class="bg-emerald-500 h-1.5 rounded-full" style="width: {{ $myTargetCount > 0 ? min(100, round(($myRealisasiCount / $myTargetCount) * 100)) : 0 }}%"></div>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Angka Kredit Riil</p>
                <h3 class="text-2xl font-bold text-indigo-600 mt-1">{{ number_format($myAkRiilTotal, 4) }}</h3>
                <p class="text-xs text-slate-400 mt-1">Capaian Bulan {{ $bulanNames[$bulan] }}</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Nilai Capaian Kinerja (CKP)</p>
                @if($penilaian && $penilaian->status_realisasi === 'disetujui')
                    <h3 class="text-2xl font-black text-blue-600 mt-1">{{ number_format($penilaian->capaian_kinerja, 2) }}</h3>
                    <p class="text-xs text-emerald-600 font-semibold mt-1">Disetujui Atasan</p>
                @else
                    <h3 class="text-sm font-bold {{ ($penilaian && $penilaian->status_realisasi === 'ditolak') ? 'text-red-600' : 'text-amber-600' }} mt-2">{{ ($penilaian && $penilaian->status_realisasi === 'ditolak') ? 'Ditolak / Revisi' : 'Menunggu Penilaian' }}</h3>
                    <p class="text-xs text-slate-400 mt-1">{{ $penilaian && $penilaian->status_realisasi === 'diajukan' ? 'Sudah diajukan' : ($penilaian && $penilaian->status_realisasi === 'ditolak' ? 'Perlu perbaikan' : 'Belum diajukan') }}</p>
                @endif
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
            </div>
        </div>
    </div>

    <!-- Visual Workflow Progress Stepper (Staf) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
        <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-5">Alur Kerja Penyusunan CKP Bulan Ini</h3>
        
        @php
            $isTargetDone = $myTargetCount > 0;
            $isTargetApproved = $penilaian && $penilaian->status_target === 'disetujui';
            $isRealisasiDone = $myTargetCount > 0 && $myRealisasiCount === $myTargetCount;
            $isRealisasiSubmitted = $penilaian && in_array($penilaian->status_realisasi, ['diajukan', 'disetujui']);
            $isCkpFinished = $penilaian && $penilaian->status_realisasi === 'disetujui';
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
            <div class="p-3 rounded-xl border {{ $isTargetDone ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-500' }}">
                <span class="text-[10px] font-bold block uppercase">Langkah 1</span>
                <span class="text-xs font-bold block mt-0.5">Target dari Kasi</span>
                <span class="text-[11px] block mt-1">{{ $isTargetDone ? '✓ ' . $myTargetCount . ' Target Ditetapkan' : 'Belum ditetapkan' }}</span>
            </div>

            <div class="p-3 rounded-xl border {{ $isTargetApproved ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-500' }}">
                <span class="text-[10px] font-bold block uppercase">Langkah 2</span>
                <span class="text-xs font-bold block mt-0.5">Status Target</span>
                <span class="text-[11px] block mt-1">{{ $isTargetApproved ? '✓ Disetujui Kasi' : 'Draft / Menunggu' }}</span>
            </div>

            <div class="p-3 rounded-xl border {{ $isRealisasiDone ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-500' }}">
                <span class="text-[10px] font-bold block uppercase">Langkah 3</span>
                <span class="text-xs font-bold block mt-0.5">Isi Realisasi CKP-R</span>
                <span class="text-[11px] block mt-1">{{ $myRealisasiCount }} dari {{ $myTargetCount }} Terisi</span>
            </div>

            <div class="p-3 rounded-xl border {{ $isRealisasiSubmitted ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-500' }}">
                <span class="text-[10px] font-bold block uppercase">Langkah 4</span>
                <span class="text-xs font-bold block mt-0.5">Ajukan Penilaian</span>
                <span class="text-[11px] block mt-1">{{ $isRealisasiSubmitted ? '✓ Sudah Diajukan' : 'Belum diajukan' }}</span>
            </div>

            <div class="p-3 rounded-xl border {{ $isCkpFinished ? 'bg-blue-600 border-blue-600 text-white shadow-md' : 'bg-slate-50 border-slate-200 text-slate-500' }}">
                <span class="text-[10px] font-bold block uppercase {{ $isCkpFinished ? 'text-blue-200' : '' }}">Langkah 5</span>
                <span class="text-xs font-bold block mt-0.5">CKP Sah & Sahih</span>
                <span class="text-[11px] block mt-1 {{ $isCkpFinished ? 'text-white font-black' : '' }}">{{ $isCkpFinished ? 'Nilai: ' . number_format($penilaian->capaian_kinerja, 2) : 'Menunggu Nilai' }}</span>
            </div>
        </div>
    </div>


    {{-- ========================================================================= --}}
    {{-- E. DASHBOARD KHUSUS ROLE: KSK (Koordinator Statistik Kecamatan)           --}}
    {{-- ========================================================================= --}}
    @elseif($user->isKsk())

    <!-- 4 Key KSK Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Wilayah Tugas KSK</p>
                <h3 class="text-xl font-bold text-slate-900 mt-1">{{ $user->jabatan ?: 'Kecamatan Asahan' }}</h3>
                <p class="text-xs text-blue-600 font-semibold mt-1">Koordinator Statistik Lapangan</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Target Survei Lapangan</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $myTargetCount }} <span class="text-xs font-normal text-slate-400">Kegiatan</span></h3>
                <p class="text-xs text-slate-400 mt-1">Bulan {{ $bulanNames[$bulan] }} {{ $tahun }}</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Realisasi Selesai</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $myRealisasiCount }} <span class="text-xs font-normal text-slate-400">dari {{ $myTargetCount }}</span></h3>
                <div class="w-28 bg-slate-100 rounded-full h-1.5 mt-2 overflow-hidden">
                    <div class="bg-emerald-500 h-1.5 rounded-full" style="width: {{ $persenSelesai }}%"></div>
                </div>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Nilai CKP Lapangan</p>
                @if($penilaian && $penilaian->status_realisasi === 'disetujui')
                    <h3 class="text-2xl font-black text-blue-600 mt-1">{{ number_format($penilaian->capaian_kinerja, 2) }}</h3>
                    <p class="text-xs text-emerald-600 font-semibold mt-1">Disahkan Pejabat Penilai</p>
                @else
                    <h3 class="text-sm font-bold text-amber-600 mt-2">Menunggu Penilaian</h3>
                    <p class="text-xs text-slate-400 mt-1">Status: {{ $penilaian?->status_realisasi ?? 'Belum Dinilai' }}</p>
                @endif
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
        </div>
    </div>
    @endif


    {{-- ========================================================================= --}}
    {{-- BAGIAN UMUM (Khusus Staf, KSK, Kasi, Kepala): DAFTAR TARGET & REALISASI   --}}
    {{-- ========================================================================= --}}
    @if(!$user->isAdmin())
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Quick Shortcuts Card -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Aksi Cepat Kinerja</h3>
            
            <div class="space-y-2.5">
                @if($user->isStaf() || $user->isKsk())
                <a href="{{ route('skp.index', ['tahun' => $tahun]) }}" 
                   class="flex items-center justify-between p-3 rounded-xl bg-blue-50/60 hover:bg-blue-100/80 border border-blue-100 transition-colors group">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center text-sm font-bold shadow-sm">
                            +
                        </div>
                        <div>
                            <span class="text-xs font-bold text-slate-900 block group-hover:text-blue-600">Input Target SKP</span>
                            <span class="text-[11px] text-slate-500">Rencanakan sasaran kinerja tugas jabatan</span>
                        </div>
                    </div>
                    <span class="text-blue-600">&rarr;</span>
                </a>
                @else
                <a href="{{ route('ckp.target.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" 
                   class="flex items-center justify-between p-3 rounded-xl bg-blue-50/60 hover:bg-blue-100/80 border border-blue-100 transition-colors group">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center text-sm font-bold shadow-sm">
                            +
                        </div>
                        <div>
                            <span class="text-xs font-bold text-slate-900 block group-hover:text-blue-600">Input Target CKP-T</span>
                            <span class="text-[11px] text-slate-500">Rencanakan target kinerja bulan ini</span>
                        </div>
                    </div>
                    <span class="text-blue-600">&rarr;</span>
                </a>
                @endif

                <a href="{{ route('ckp.realisasi.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" 
                   class="flex items-center justify-between p-3 rounded-xl bg-emerald-50/60 hover:bg-emerald-100/80 border border-emerald-100 transition-colors group">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-sm font-bold shadow-sm">
                            &check;
                        </div>
                        <div>
                            <span class="text-xs font-bold text-slate-900 block group-hover:text-emerald-600">Isi Realisasi CKP-R</span>
                            <span class="text-[11px] text-slate-500">Catat kuantitas dan kualitas capaian</span>
                        </div>
                    </div>
                    <span class="text-emerald-600">&rarr;</span>
                </a>

                <a href="{{ route('ckp.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" 
                   class="flex items-center justify-between p-3 rounded-xl bg-purple-50/60 hover:bg-purple-100/80 border border-purple-100 transition-colors group">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-purple-600 text-white flex items-center justify-center text-sm font-bold shadow-sm">
                            &equiv;
                        </div>
                        <div>
                            <span class="text-xs font-bold text-slate-900 block group-hover:text-purple-600">Lembar Penilaian CKP</span>
                            <span class="text-[11px] text-slate-500">Lihat rincian kalkulasi 4 unsur</span>
                        </div>
                    </div>
                    <span class="text-purple-600">&rarr;</span>
                </a>

                @if($user->isFungsional())
                <a href="{{ route('fungsional.pak', ['tahun' => $tahun]) }}" 
                   class="flex items-center justify-between p-3 rounded-xl bg-amber-50/60 hover:bg-amber-100/80 border border-amber-100 transition-colors group">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-amber-600 text-white flex items-center justify-center text-sm font-bold shadow-sm">
                            &starf;
                        </div>
                        <div>
                            <span class="text-xs font-bold text-slate-900 block group-hover:text-amber-600">Usul Angka Kredit (PAK)</span>
                            <span class="text-[11px] text-slate-500">Kalkulasi butir fungsional tahunan</span>
                        </div>
                    </div>
                    <span class="text-amber-600">&rarr;</span>
                </a>
                @endif
            </div>

            <!-- Catatan Atasan Penilai (jika ada) -->
            @if($penilaian && $penilaian->catatan_atasan)
            <div class="pt-3 border-t border-slate-100">
                <p class="text-[11px] font-bold text-slate-700 uppercase">Catatan Atasan Penilai:</p>
                <div class="mt-1 p-2.5 rounded-lg bg-blue-50/70 border border-blue-200/60 text-xs italic text-blue-900">
                    "{{ $penilaian->catatan_atasan }}"
                </div>
            </div>
            @endif
        </div>

        <!-- Ringkasan Target & Realisasi CKP Pribadi Bulan Terpilih -->
        <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">
                        Target CKP: {{ $bulanNames[$bulan] }} {{ $tahun }}
                    </h3>
                    <p class="text-xs text-slate-500">Daftar kegiatan tugas jabatan yang direncanakan bulan ini</p>
                </div>
                @if(!$user->isStaf() && !$user->isKsk())
                <div class="flex items-center gap-2">
                    <a href="{{ route('ckp.target.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">
                        Kelola Target &rarr;
                    </a>
                </div>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                            <th class="py-2.5 px-3 w-10 text-center">No</th>
                            <th class="py-2.5 px-3">Uraian Kegiatan</th>
                            <th class="py-2.5 px-3 text-center">Satuan</th>
                            <th class="py-2.5 px-3 text-center">Target</th>
                            <th class="py-2.5 px-3 text-center">Realisasi</th>
                            <th class="py-2.5 px-3 text-center">Kualitas</th>
                            <th class="py-2.5 px-3 text-center">AK</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($myTargets as $idx => $t)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-2.5 px-3 text-center text-slate-400 font-medium">{{ $idx + 1 }}</td>
                            <td class="py-2.5 px-3 font-medium text-slate-800">
                                {{ $t->uraian_kegiatan }}
                                @if($t->kode_butir)
                                    <span class="text-[10px] text-slate-400 block font-mono">Butir: {{ $t->kode_butir }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-center text-slate-500">{{ $t->satuan }}</td>
                            <td class="py-2.5 px-3 text-center font-bold text-slate-900">{{ number_format($t->target_kuantitas, 0) }}</td>
                            <td class="py-2.5 px-3 text-center">
                                @if($t->realisasi)
                                    <span class="font-bold text-emerald-600">{{ number_format($t->realisasi->realisasi_kuantitas, 0) }}</span>
                                @else
                                    <span class="text-slate-400 italic">0</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                @if($t->realisasi)
                                    <span class="font-bold text-blue-600">{{ number_format($t->realisasi->kualitas, 0) }}%</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono text-slate-600">{{ number_format($t->angka_kredit, 4) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-slate-400">
                                <p class="text-sm">Belum ada target kegiatan untuk bulan {{ $bulanNames[$bulan] }} {{ $tahun }}.</p>
                                @if($user->isStaf() || $user->isKsk())
                                    <p class="text-xs text-slate-500 mt-1">Target kegiatan bulanan ditetapkan oleh Atasan (Kasi / Ketua Tim).</p>
                                @else
                                    <a href="{{ route('ckp.target.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 mt-3 rounded-lg bg-blue-600 text-white font-semibold text-xs shadow-sm hover:bg-blue-700 transition-colors">
                                        + Tambah Target Sekarang
                                    </a>
                                @endif
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
    @endif

</div>
@endsection

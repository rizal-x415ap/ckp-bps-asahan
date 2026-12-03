@extends('layouts.app')

@section('title', 'Profil Pegawai')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-800">Profil Pegawai</h2>
            <p class="text-xs text-slate-500">Informasi identitas dan penugasan ASN BPS Kabupaten Asahan</p>
        </div>
        <a href="{{ route('profile.password') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-sm transition-colors">
            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
            <span>Ubah Password</span>
        </a>
    </div>

    <!-- Detail Profile Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6 space-y-6">
        <div class="flex items-center gap-4 border-b border-slate-100 pb-5">
            <div class="w-16 h-16 rounded-2xl bg-blue-600 text-white flex items-center justify-center font-black text-2xl shadow-md shadow-blue-500/20">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>
            <div>
                <h3 class="text-base font-bold text-slate-900">{{ $user->nama_lengkap }}</h3>
                <p class="text-xs text-blue-600 font-semibold">{{ $user->role_label }} &bull; {{ $user->jabatan ?: '-' }}</p>
                <p class="text-xs text-slate-400 mt-0.5">Username: <span class="font-mono text-slate-600 font-medium">{{ $user->username }}</span></p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div class="space-y-3">
                <div class="p-3 bg-slate-50 rounded-xl">
                    <span class="block text-[11px] font-semibold text-slate-400 uppercase">NIP Lama</span>
                    <span class="font-bold text-slate-800 text-sm mt-0.5 block font-mono">{{ $user->niplama ?: '-' }}</span>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl">
                    <span class="block text-[11px] font-semibold text-slate-400 uppercase">NIP Baru (18 Digit)</span>
                    <span class="font-bold text-slate-800 text-sm mt-0.5 block font-mono">{{ $user->nipbaru ?: '-' }}</span>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl">
                    <span class="block text-[11px] font-semibold text-slate-400 uppercase">Email Kedinasan</span>
                    <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{ $user->email }}</span>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl">
                    <span class="block text-[11px] font-semibold text-slate-400 uppercase">Golongan / Pangkat Akhir</span>
                    <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{ $user->golongan ? $user->golongan->nama_golongan . ' (' . $user->golongan->pangkat . ')' : '-' }}</span>
                </div>
            </div>

            <div class="space-y-3">
                <div class="p-3 bg-slate-50 rounded-xl">
                    <span class="block text-[11px] font-semibold text-slate-400 uppercase">Jabatan Lengkap</span>
                    <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{ $user->jabatan ?: $user->role_label }}</span>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl">
                    <span class="block text-[11px] font-semibold text-slate-400 uppercase">Tim Kerja / Unit Kerja</span>
                    <span class="font-bold text-slate-800 text-sm mt-0.5 block">{{ $user->tim_kerja_display !== '-' ? $user->tim_kerja_display : ($user->unitKerja?->nama_panjang ?: '-') }}</span>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl">
                    <span class="block text-[11px] font-semibold text-slate-400 uppercase">Status Kepegawaian</span>
                    <span class="font-bold text-emerald-700 text-sm mt-0.5 block">{{ $user->status_pegawai }}</span>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl">
                    <span class="block text-[11px] font-semibold text-slate-400 uppercase">Status Fungsional</span>
                    <span class="font-bold text-sm mt-0.5 block {{ $user->status_fungsional ? 'text-indigo-600' : 'text-slate-500' }}">
                        {{ $user->status_fungsional ? 'Pejabat Fungsional Aktif' : 'Non-Fungsional / Struktural' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

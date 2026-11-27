@extends('layouts.app')

@section('title', 'Ubah Password')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    <!-- Header Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 sm:p-6 flex items-start sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
            </div>
            <div>
                <h2 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">Ubah Password Akun</h2>
                <p class="text-xs text-slate-500 mt-0.5">Perbarui kata sandi akun login CKP Online Anda secara mandiri</p>
            </div>
        </div>
        <a href="{{ route('profile.show') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-600 hover:text-slate-900 text-xs font-medium transition-colors shrink-0">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            <span>Kembali ke Profil</span>
        </a>
    </div>

    <!-- Alert Success -->
    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2.5 shadow-sm">
        <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
        <span class="font-medium">{{ session('success') }}</span>
    </div>
    @endif

    <!-- Alert Error (Current Password Mismatch, etc.) -->
    @if(session('error'))
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs flex items-center gap-2.5 shadow-sm">
        <svg class="w-5 h-5 text-red-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
        <span class="font-medium">{{ session('error') }}</span>
    </div>
    @endif

    <!-- Alert Validation Errors -->
    @if(isset($errors) && $errors->any())
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs space-y-1 shadow-sm">
        @foreach($errors->all() as $err)
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-red-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                <span>{{ $err }}</span>
            </div>
        @endforeach
    </div>
    @endif

    <!-- Info Guidance Card -->
    <div class="bg-blue-50/70 border border-blue-200/80 rounded-2xl p-4 sm:p-5 text-xs text-blue-900 flex items-start gap-3">
        <svg class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        <div class="space-y-1 leading-relaxed">
            <p class="font-semibold text-blue-950">Petunjuk Penggantian Password:</p>
            <p class="text-blue-800">
                Kata sandi awal bawaan sistem bagi seluruh pegawai BPS Kabupaten Asahan adalah <code class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-900 font-bold font-mono">password</code>. 
                Silakan ganti dengan kata sandi baru yang aman dan mudah Anda ingat (minimal 6 karakter).
            </p>
        </div>
    </div>

    <!-- Form Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6 sm:p-8" 
         x-data="{ showCurrent: false, showNew: false, showConfirm: false }">
        
        <form method="POST" action="{{ route('profile.update-password') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <!-- 1. Password Saat Ini -->
            <div>
                <label for="current_password" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                    Password Saat Ini <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <input :type="showCurrent ? 'text' : 'password'" 
                           name="current_password" 
                           id="current_password" 
                           required
                           placeholder="Ketik password saat ini (bawaan: password)"
                           class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-3.5 pr-11 text-slate-800 text-xs placeholder-slate-400 shadow-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100 focus:outline-none transition-all">
                    <button type="button" 
                            @click="showCurrent = !showCurrent" 
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                        <span x-show="!showCurrent" class="text-[11px] font-medium">Lihat</span>
                        <span x-show="showCurrent" class="text-[11px] font-medium" x-cloak>Tutup</span>
                    </button>
                </div>
                <p class="text-[11px] text-slate-400 mt-1">Masukkan kata sandi lama atau kata sandi bawaan sistem.</p>
            </div>

            <!-- Divider -->
            <hr class="border-slate-100">

            <!-- 2. Password Baru -->
            <div>
                <label for="password" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                    Password Baru <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <input :type="showNew ? 'text' : 'password'" 
                           name="password" 
                           id="password" 
                           required 
                           minlength="6"
                           placeholder="Ketik password baru (minimal 6 karakter)"
                           class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-3.5 pr-11 text-slate-800 text-xs placeholder-slate-400 shadow-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100 focus:outline-none transition-all">
                    <button type="button" 
                            @click="showNew = !showNew" 
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                        <span x-show="!showNew" class="text-[11px] font-medium">Lihat</span>
                        <span x-show="showNew" class="text-[11px] font-medium" x-cloak>Tutup</span>
                    </button>
                </div>
            </div>

            <!-- 3. Konfirmasi Password Baru -->
            <div>
                <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                    Konfirmasi Password Baru <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <input :type="showConfirm ? 'text' : 'password'" 
                           name="password_confirmation" 
                           id="password_confirmation" 
                           required 
                           minlength="6"
                           placeholder="Ulangi kembali password baru Anda"
                           class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-3.5 pr-11 text-slate-800 text-xs placeholder-slate-400 shadow-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-100 focus:outline-none transition-all">
                    <button type="button" 
                            @click="showConfirm = !showConfirm" 
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                        <span x-show="!showConfirm" class="text-[11px] font-medium">Lihat</span>
                        <span x-show="showConfirm" class="text-[11px] font-medium" x-cloak>Tutup</span>
                    </button>
                </div>
                <p class="text-[11px] text-slate-400 mt-1">Harus sama persis dengan kolom password baru di atas.</p>
            </div>

            <!-- Action Buttons -->
            <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                <a href="{{ route('profile.show') }}" 
                   class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-semibold transition-colors">
                    Batal
                </a>
                <button type="submit" 
                        class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 hover:shadow-blue-500/30 transition-all flex items-center gap-2 cursor-pointer active:scale-[0.99]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <span>Simpan Password Baru</span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

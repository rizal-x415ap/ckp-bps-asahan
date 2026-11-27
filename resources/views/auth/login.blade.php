<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Login - CKP Online BPS Kabupaten Asahan</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo-bps.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind & Scripts via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Inter', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-full flex flex-col justify-center py-10 px-4 sm:px-6 lg:px-8 relative bg-gradient-to-br from-slate-950 via-slate-900 to-blue-950 selection:bg-blue-600 selection:text-white">

    <!-- Decorative ambient background lighting -->
    <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-blue-600/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>

    <div class="sm:mx-auto sm:w-full sm:max-w-md relative z-10" 
         x-data="{ 
            loginVal: '{{ old('login', '') }}',
            passVal: '',
            showPass: false,
            onSelectDemo(val) {
                if (!val) return;
                const parts = val.split('|');
                this.loginVal = parts[0];
                this.passVal = parts[1];
            }
         }">

        <!-- Main Login Card -->
        <div class="bg-white rounded-3xl shadow-2xl shadow-black/50 border border-slate-100/20 overflow-hidden">
            
            <!-- Card Header with Official BPS Branding -->
            <div class="bg-gradient-to-b from-slate-50 to-white px-8 pt-8 pb-6 border-b border-slate-100 text-center">
                <div class="inline-flex items-center justify-center p-3 rounded-2xl bg-white shadow-md shadow-slate-200/60 border border-slate-100 mb-4 transition-transform hover:scale-105 duration-200">
                    <img src="{{ asset('images/logo-bps.png') }}" alt="Logo BPS" class="h-12 w-auto object-contain">
                </div>
                <p class="text-[11px] font-bold uppercase tracking-widest text-blue-600">Badan Pusat Statistik</p>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-0.5">CKP ONLINE</h1>
                <p class="text-xs text-slate-500 mt-1">Sistem Informasi Capaian Kinerja Pegawai</p>
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200/80 mt-2.5">
                    <svg class="w-3.5 h-3.5 text-blue-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"></path></svg>
                    <span>BPS Kabupaten Asahan (1207)</span>
                </div>
            </div>

            <!-- Card Body / Form -->
            <div class="px-8 py-7 sm:p-8">

                <!-- Alert Messages -->
                @if(session('info'))
                <div class="mb-5 p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 text-xs flex items-center gap-2">
                    <svg class="w-4 h-4 text-blue-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                    <span>{{ session('info') }}</span>
                </div>
                @endif

                @if(session('warning'))
                <div class="mb-5 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-center gap-2">
                    <svg class="w-4 h-4 text-amber-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
                    <span>{{ session('warning') }}</span>
                </div>
                @endif

                @if(isset($errors) && $errors->any())
                <div class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
                    @foreach($errors->all() as $error)
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 shrink-0 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                            <span>{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
                @endif

                <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                    @csrf

                    <!-- Username / NIP / Email Input -->
                    <div>
                        <label for="login" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                            Username / NIP / Email BPS
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                            </div>
                            <input type="text" 
                                   name="login" 
                                   id="login" 
                                   x-model="loginVal"
                                   required 
                                   placeholder="Username, NIP, atau Email"
                                   class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 placeholder-slate-400 text-sm focus:outline-none focus:ring-2 focus:ring-blue-600 focus:bg-white focus:border-transparent transition-all">
                        </div>
                    </div>

                    <!-- Password Input -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                Password
                            </label>
                            <button type="button" @click="showPass = !showPass" class="text-xs text-blue-600 hover:text-blue-800 font-medium">
                                <span x-show="!showPass">Lihat Password</span>
                                <span x-show="showPass" x-cloak>Sembunyikan</span>
                            </button>
                        </div>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                            </div>
                            <input :type="showPass ? 'text' : 'password'" 
                                   name="password" 
                                   id="password" 
                                   x-model="passVal"
                                   required 
                                   placeholder="••••••••"
                                   class="w-full pl-10 pr-10 py-2.5 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 placeholder-slate-400 text-sm focus:outline-none focus:ring-2 focus:ring-blue-600 focus:bg-white focus:border-transparent transition-all">
                        </div>
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center justify-between pt-1">
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-600 select-none">
                            <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <span>Ingat saya di perangkat ini</span>
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" 
                            class="w-full mt-2 py-3 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm shadow-lg shadow-blue-600/30 transition-all duration-200 active:scale-[0.99] flex items-center justify-center gap-2 cursor-pointer">
                        <span>Masuk ke Sistem</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                    </button>
                </form>

                <!-- Dropdown Uji Coba Demo Akun (Sesuai Permintaan User) -->
                <div class="mt-6 pt-5 border-t border-slate-200">
                    <label for="demo_account" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2 flex items-center justify-between">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            <span>Akun Demo Uji Coba:</span>
                        </span>
                        <span class="text-[10px] font-normal text-slate-400">Pilih role untuk auto-fill</span>
                    </label>
                    <div class="relative">
                        <select id="demo_account" 
                                @change="onSelectDemo($event.target.value)" 
                                class="w-full pl-3 pr-10 py-2.5 rounded-xl bg-slate-50 hover:bg-slate-100/80 border border-slate-300 text-slate-800 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white cursor-pointer transition-all appearance-none">
                            <option value="">-- Pilih Role untuk Uji Coba --</option>
                            <option value="admin|password">1. Administrator — Andry Sadel Hutabarat, SST</option>
                            <option value="kepala|password">2. Kepala BPS — Rahmat Gustiar, S.Si, M.Si</option>
                            <option value="kasi|password">3. Kasubbag TU / Kasi — Royana Simanjuntak, S.E.</option>
                            <option value="staf|password">4. Staf Seksi — Mariyanto, SST</option>
                            <option value="ksk|password">5. Koordinator Statistik Kecamatan (KSK) — Masri Anshori, A.Md.</option>
                        </select>
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-slate-500">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-400 text-center mt-2">
                        Pilih salah satu role di atas untuk mengisi otomatis Username dan Password.
                    </p>
                </div>

            </div>
        </div>

        <!-- Footer -->
        <div class="text-center mt-6 space-y-1">
            <p class="text-xs text-slate-400">
                &copy; {{ date('Y') }} Badan Pusat Statistik Kabupaten Asahan
            </p>
            <p class="text-[11px] text-slate-500">
                Jl. Jend. Ahmad Yani No. 80, Kisaran &bull; Provinsi Sumatera Utara
            </p>
        </div>

    </div>

</body>
</html>

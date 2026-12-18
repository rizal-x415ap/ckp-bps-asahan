<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'CKP Online') - BPS Kabupaten Asahan</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo-bps.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind & Scripts via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js" defer data-navigate-once></script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

<body class="h-full flex overflow-hidden" x-data="{ sidebarOpen: false }">

    <!-- Mobile Sidebar Backdrop -->
    <div x-show="sidebarOpen"
        x-transition:enter="transition-opacity ease-linear duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-300"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-slate-900/60 z-40 lg:hidden"
        @click="sidebarOpen = false" x-cloak></div>

    <!-- Sidebar -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 text-slate-300 transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static lg:inset-auto lg:flex lg:flex-col lg:w-64 border-r border-slate-800 shrink-0">

        <!-- App Logo & Brand -->
        <div class="flex items-center justify-between h-16 px-4 bg-slate-950 border-b border-slate-800">
            <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-white/5 border border-white/10 flex items-center justify-center p-1.5 shadow-sm group-hover:border-blue-500/40 transition-colors shrink-0">
                    <img src="{{ asset('images/logo-bps.png') }}" alt="Logo BPS" class="h-6 w-auto object-contain">
                </div>
                <div>
                    <span class="font-bold text-white text-base tracking-wide block leading-tight">CKP ONLINE</span>
                    <span class="text-xs text-blue-400 font-medium">BPS Kab. Asahan</span>
                </div>
            </a>
            <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-white p-1">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <!-- Navigation Menu -->
        <div class="flex-1 overflow-y-auto px-3 py-4 space-y-5">

            <!-- 1. BERANDA (Semua Role) -->
            <div>
                <nav class="space-y-1">
                    <a href="{{ route('dashboard') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                        </svg>
                        <span>Beranda</span>
                    </a>
                </nav>
            </div>

            <!-- 2. ROLE: ADMIN -->
            @if(auth()->user()->isAdmin())
            <div>
                <p class="px-3 text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Master Data</p>
                <nav class="space-y-1">
                    <a href="{{ route('pegawai.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('pegawai.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                        <span>Master Pegawai</span>
                    </a>

                    <a href="{{ route('users.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('users.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>Master Akun / User</span>
                    </a>

                    <a href="{{ route('master.tim-kerja.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('master.tim-kerja.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        <span>Master Tim Kerja</span>
                    </a>

                    <a href="{{ route('master.kegiatan.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('master.kegiatan.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                        </svg>
                        <span>Master Kegiatan</span>
                    </a>

                    <a href="{{ route('master.kepatuhan.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('master.kepatuhan.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>Master Kepatuhan</span>
                    </a>

                    <a href="{{ route('master.beban-kerja.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('master.beban-kerja.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                        <span>Master Beban Kerja (AK)</span>
                    </a>

                    @if(auth()->user()->canAccessKepatuhan())
                    <a href="{{ route('ckp.kepatuhan.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ckp.kepatuhan.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                        <span>Kepatuhan Pegawai</span>
                    </a>
                    @endif
                </nav>
            </div>
            @endif

            <!-- 3. ROLE: KEPALA BPS -->
            @if(auth()->user()->isKepala())
            <div x-data="{ openMaster: {{ request()->routeIs('pegawai.*', 'master.tim-kerja.index', 'master.kegiatan.*', 'master.kepatuhan.*', 'master.beban-kerja.*') ? 'true' : 'false' }} }">
                <button @click="openMaster = !openMaster"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('pegawai.*', 'master.tim-kerja.index', 'master.kegiatan.*', 'master.kepatuhan.*', 'master.beban-kerja.*') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1 3 3 3h10c2 0 3-1 3-3V7c0-2-1-3-3-3H7C5 4 4 5 4 7z"></path>
                        </svg>
                        <span>Kelola Master Data</span>
                    </div>
                    <svg :class="openMaster ? 'rotate-180' : ''" class="w-4 h-4 transition-transform text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div x-show="openMaster" class="mt-1 pl-6 space-y-1" x-cloak>
                    <a href="{{ route('pegawai.index') }}" wire:navigate
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ request()->routeIs('pegawai.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        Master Pegawai
                    </a>
                    <a href="{{ route('master.tim-kerja.index') }}" wire:navigate
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ request()->routeIs('master.tim-kerja.index') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        Master Tim Kerja
                    </a>
                    <a href="{{ route('master.kegiatan.index') }}" wire:navigate
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ request()->routeIs('master.kegiatan.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        Master Kegiatan
                    </a>
                    <a href="{{ route('master.kepatuhan.index') }}" wire:navigate
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ request()->routeIs('master.kepatuhan.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        Master Kepatuhan
                    </a>
                    <a href="{{ route('master.beban-kerja.index') }}" wire:navigate
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ request()->routeIs('master.beban-kerja.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        Master Beban Kerja (AK)
                    </a>
                </div>
            </div>

            <div>
                <nav class="space-y-1">
                    <a href="{{ route('ckp.approval.index') }}" wire:navigate
                        class="flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ckp.approval.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Persetujuan</span>
                        </div>
                        @if(($sidebarPendingCkpCount ?? 0) > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-white shadow-xs">
                            {{ $sidebarPendingCkpCount }}
                        </span>
                        @endif
                    </a>

                    <a href="{{ route('ckp.target.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ckp.target.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                        </svg>
                        <span>Target Kegiatan</span>
                    </a>

                    <a href="{{ route('ckp.kepatuhan.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ckp.kepatuhan.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                        <span>Kepatuhan Satker</span>
                    </a>

                    <a href="{{ route('master.tim-kerja.anggota') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('master.tim-kerja.anggota*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        <span>Penentuan Tim Pegawai</span>
                    </a>
                </nav>
            </div>

            <!-- SKP Pegawai Dropdown (Kepala) -->
            <div x-data="{ openSkp: {{ request()->routeIs('skp.*', 'ppk.*', 'perilaku-kerja.*') ? 'true' : 'false' }} }">
                <button @click="openSkp = !openSkp"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('skp.*', 'ppk.*', 'perilaku-kerja.*') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span>SKP</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        @if(($sidebarPendingSkpCount ?? 0) > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-500 text-white shadow-xs">
                            {{ $sidebarPendingSkpCount }}
                        </span>
                        @endif
                        <svg :class="openSkp ? 'rotate-180' : ''" class="w-4 h-4 transition-transform text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </div>
                </button>
                <div x-show="openSkp" class="mt-1 pl-6 space-y-1" x-cloak>
                    <a href="{{ route('skp.index') }}" wire:navigate
                        class="flex items-center justify-between px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ request()->routeIs('skp.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        <span>Sasaran Kinerja Pegawai</span>
                        @if(($sidebarPendingSkpCount ?? 0) > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-500 text-white">
                            {{ $sidebarPendingSkpCount }}
                        </span>
                        @endif
                    </a>
                    <a href="{{ route('perilaku-kerja.index') }}" wire:navigate
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ request()->routeIs('perilaku-kerja.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        Penilaian Perilaku Kerja
                    </a>
                    <a href="{{ route('ppk.index') }}" wire:navigate
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ request()->routeIs('ppk.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        Penilaian Pretasi Kerja
                    </a>
                </div>
            </div>

            <!-- CKP Pegawai Dropdown (Kepala) -->
            <div x-data="{ openCkp: {{ request()->routeIs('ckp.pegawai', 'ckp.rekap-all') ? 'true' : 'false' }} }">
                <button @click="openCkp = !openCkp"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ckp.pegawai', 'ckp.rekap-all') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        <span>CKP Pegawai</span>
                    </div>
                    <svg :class="openCkp ? 'rotate-180' : ''" class="w-4 h-4 transition-transform text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div x-show="openCkp" class="mt-1 pl-6 space-y-1" x-cloak>
                    <a href="{{ route('ckp.pegawai') }}" wire:navigate
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ request()->routeIs('ckp.pegawai') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        CKP Pegawai
                    </a>
                    <a href="{{ route('ckp.rekap-all') }}" wire:navigate
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ request()->routeIs('ckp.rekap-all') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        Rekap CKP Pegawai (12 Bln)
                    </a>
                </div>
            </div>
            @endif

            <!-- 4. ROLE: KASI (Kepala Seksi / Kasubbag TU) -->
            @if(auth()->user()->isKasi())
            <div>
                <nav class="space-y-1">
                    <a href="{{ route('ckp.approval.index') }}" wire:navigate
                        class="flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ckp.approval.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Persetujuan</span>
                        </div>
                        @if(($sidebarPendingCkpCount ?? 0) > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-white shadow-xs">
                            {{ $sidebarPendingCkpCount }}
                        </span>
                        @endif
                    </a>

                    <a href="{{ route('ckp.target.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ckp.target.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                        </svg>
                        <span>Target Kegiatan</span>
                    </a>

                    <a href="{{ route('ckp.realisasi.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ckp.realisasi.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                        </svg>
                        <span>Realisasi Kegiatan</span>
                    </a>

                    @if(auth()->user()->canAccessKepatuhan())
                    <a href="{{ route('ckp.kepatuhan.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ckp.kepatuhan.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                        <span>Kepatuhan</span>
                    </a>
                    @endif
                </nav>
            </div>

            <!-- SKP Dropdown (Kasi) -->
            <div x-data="{ openSkpKasi: {{ request()->routeIs('skp.*', 'ppk.*', 'perilaku-kerja.*') ? 'true' : 'false' }} }">
                <button @click="openSkpKasi = !openSkpKasi"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('skp.*', 'ppk.*', 'perilaku-kerja.*') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span>SKP</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        @if(($sidebarPendingSkpCount ?? 0) > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-500 text-white shadow-xs">
                            {{ $sidebarPendingSkpCount }}
                        </span>
                        @endif
                        <svg :class="openSkpKasi ? 'rotate-180' : ''" class="w-4 h-4 transition-transform text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </div>
                </button>
                <div x-show="openSkpKasi" class="mt-1 pl-6 space-y-1" x-cloak>
                    <a href="{{ route('skp.index') }}" wire:navigate
                        class="flex items-center justify-between px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ request()->routeIs('skp.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        <span>Sasaran Kinerja Pegawai</span>
                        @if(($sidebarPendingSkpCount ?? 0) > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-500 text-white">
                            {{ $sidebarPendingSkpCount }}
                        </span>
                        @endif
                    </a>
                    <a href="{{ route('perilaku-kerja.index') }}" wire:navigate
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ request()->routeIs('perilaku-kerja.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        Penilaian Perilaku Kerja
                    </a>
                    <a href="{{ route('ppk.index') }}" wire:navigate
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ request()->routeIs('ppk.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        Penilaian Prestasi Kerja
                    </a>
                </div>
            </div>

            <div>
                <nav class="space-y-1">
                    <a href="{{ route('ckp.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ckp.index') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                        <span>Capaian Kinerja Pegawai</span>
                    </a>
                </nav>
            </div>
            @endif

            <!-- 5. ROLE: ANGGOTA TIM -->
            @if(auth()->user()->isStaf())
            <div>
                <nav class="space-y-1">
                    <a href="{{ route('ckp.target.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ckp.target.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                        </svg>
                        <span>Target Kegiatan</span>
                    </a>

                    <a href="{{ route('ckp.realisasi.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ckp.realisasi.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                        </svg>
                        <span>Realisasi Kegiatan</span>
                    </a>

                    @if(auth()->user()->canAccessKepatuhan())
                    <a href="{{ route('ckp.kepatuhan.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ckp.kepatuhan.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                        <span>Kepatuhan Pegawai</span>
                    </a>
                    @endif
                </nav>
            </div>

            <!-- SKP Dropdown (Staf / KSK) -->
            <div x-data="{ openSkpStaf: {{ request()->routeIs('skp.*', 'ppk.*') ? 'true' : 'false' }} }">
                <button @click="openSkpStaf = !openSkpStaf"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('skp.*', 'ppk.*') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span>SKP</span>
                    </div>
                    <svg :class="openSkpStaf ? 'rotate-180' : ''" class="w-4 h-4 transition-transform text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div x-show="openSkpStaf" class="mt-1 pl-6 space-y-1" x-cloak>
                    <a href="{{ route('skp.index') }}" wire:navigate
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ request()->routeIs('skp.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        Sasaran Kinerja Pegawai
                    </a>
                    <a href="{{ route('ppk.index') }}" wire:navigate
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ request()->routeIs('ppk.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        Penilaian Prestasi Kerja
                    </a>
                </div>
            </div>

            <div>
                <nav class="space-y-1">
                    <a href="{{ route('ckp.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('ckp.index') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                        <span>Capaian Kinerja Pegawai</span>
                    </a>
                </nav>
            </div>
            @endif

            <!-- 6. MENU FUNGSIONAL (Dinamis Berdasarkan Target Role Pegawai) -->
            @php
            $currentUser = auth()->user();
            $sidebarFungsionalMenus = \App\Models\FungsionalKonten::where('is_active', true)
            ->orderBy('urutan')
            ->get()
            ->filter(fn($menu) => $menu->isVisibleForUser($currentUser));
            @endphp

            {{-- Menu Kelola Fungsional Berdiri Sendiri di Atas Menu Fungsional untuk Admin --}}
            @if($currentUser->isAdmin())
            <div>
                <nav class="space-y-1">
                    <a href="{{ route('fungsional.admin.index') }}" wire:navigate
                        class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('fungsional.admin.*') ? 'bg-blue-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white text-slate-300' }}">
                        <svg class="w-5 h-5 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        <span>Kelola Fungsional</span>
                    </a>
                </nav>
            </div>
            @endif

            {{-- Menu Dropdown Fungsional (Daftar Konten / Panduan & Daftar Kegiatan) --}}
            @php
                $showDaftarKegiatan = $currentUser->isStaf() || $currentUser->isKasi() || $currentUser->isKepala() || $currentUser->isAdmin();
            @endphp
            @if($sidebarFungsionalMenus->isNotEmpty() || $showDaftarKegiatan)
            <div x-data="{ openFung: {{ (request()->routeIs('fungsional.*') && !request()->routeIs('fungsional.admin.*')) ? 'true' : 'false' }} }">
                <button @click="openFung = !openFung"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ (request()->routeIs('fungsional.*') && !request()->routeIs('fungsional.admin.*')) ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                        </svg>
                        <span>Fungsional</span>
                    </div>
                    <svg :class="openFung ? 'rotate-180' : ''" class="w-4 h-4 transition-transform text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div x-show="openFung" class="mt-1 pl-6 space-y-1" x-cloak>
                    @if($showDaftarKegiatan)
                    <a href="{{ route('fungsional.daftar-kegiatan') }}" wire:navigate
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ request()->routeIs('fungsional.daftar-kegiatan*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        Daftar Kegiatan
                    </a>
                    @endif
                    @foreach($sidebarFungsionalMenus as $fMenu)
                    @php
                    $isPak = $fMenu->slug === 'pak';
                    $isActive = $isPak
                    ? request()->routeIs('fungsional.pak*')
                    : (request()->routeIs('fungsional.show') && request()->route('slug') === $fMenu->slug || request()->routeIs('fungsional.' . $fMenu->slug . '*'));
                    $url = $isPak ? route('fungsional.pak') : route('fungsional.show', $fMenu->slug);
                    @endphp
                    <a href="{{ $url }}" wire:navigate
                        class="block px-3 py-1.5 rounded-lg text-xs font-medium transition-colors {{ $isActive ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-800' }}">
                        {{ $fMenu->judul }}
                    </a>
                    @endforeach
                </div>
            </div>
            @endif

        </div>

        <!-- User Profile Card in Sidebar Bottom -->
        <div class="p-3 bg-slate-950 border-t border-slate-800">
            <div class="flex items-center gap-3 px-2 py-2 rounded-lg bg-slate-900/80">
                <div class="w-9 h-9 rounded-full bg-blue-600 flex items-center justify-center font-bold text-white text-sm shrink-0">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold text-white truncate">{{ auth()->user()->nama_lengkap }}</p>
                    <p class="text-[11px] text-blue-400 font-medium truncate">{{ auth()->user()->role_label }}</p>
                </div>
                <a href="{{ route('logout') }}" title="Keluar / Logout" class="text-slate-400 hover:text-red-400 transition-colors p-1">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                    </svg>
                </a>
            </div>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden bg-slate-50">

        <!-- Top Navbar -->
        <header class="relative z-30 h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 shrink-0">
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = true" class="lg:hidden text-slate-600 hover:text-slate-900 p-2 -ml-2 rounded-lg hover:bg-slate-100">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
                <div class="hidden sm:block">
                    <h1 class="text-sm font-semibold text-slate-800">Sistem Capaian Kinerja Pegawai (CKP Online)</h1>
                    <p class="text-xs text-slate-500">Badan Pusat Statistik Kabupaten Asahan (1207)</p>
                </div>
            </div>

            <!-- Header Right Menu: User Dropdown -->
            <div class="flex items-center gap-3" x-data="{ userMenu: false }">
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold 
                    {{ auth()->user()->role === 'admin' ? 'bg-purple-100 text-purple-700 border border-purple-200' : (auth()->user()->role === 'kepala' ? 'bg-amber-100 text-amber-800 border border-amber-200' : (auth()->user()->role === 'kasi' ? 'bg-blue-100 text-blue-700 border border-blue-200' : 'bg-emerald-100 text-emerald-700 border border-emerald-200')) }}">
                    {{ auth()->user()->role_label }}
                </span>

                <div class="relative">
                    <button @click="userMenu = !userMenu" class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-slate-100 transition-colors">
                        <div class="w-8 h-8 rounded-full bg-slate-800 text-white flex items-center justify-center font-bold text-xs">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <span class="text-xs font-medium text-slate-700 hidden md:inline">{{ auth()->user()->name }}</span>
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>

                    <!-- Dropdown Menu -->
                    <div x-show="userMenu"
                        @click.away="userMenu = false"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        class="absolute right-0 mt-2 w-48 rounded-xl bg-white shadow-lg ring-1 ring-black/5 divide-y divide-slate-100 z-50" x-cloak>
                        <div class="px-4 py-3">
                            <p class="text-xs font-semibold text-slate-900 truncate">{{ auth()->user()->name }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ auth()->user()->email }}</p>
                        </div>
                        <div class="py-1">
                            <a href="{{ route('profile.show') }}" class="flex items-center gap-2 px-4 py-2 text-xs text-slate-700 hover:bg-slate-50">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                                <span>Lihat Profil</span>
                            </a>
                            <a href="{{ route('profile.password') }}" class="flex items-center gap-2 px-4 py-2 text-xs text-slate-700 hover:bg-slate-50">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
                                </svg>
                                <span>Ubah Password</span>
                            </a>
                        </div>
                        <div class="py-1">
                            <a href="{{ route('logout') }}" class="flex items-center gap-2 px-4 py-2 text-xs text-red-600 hover:bg-red-50">
                                <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                </svg>
                                <span>Logout</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Page Body -->
        <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
            <div class="max-w-7xl mx-auto space-y-6">

                <!-- Flash Messages -->
                @if(session('success'))
                <div x-data="{ show: true }" x-show="show" class="flex items-center justify-between p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm shadow-sm">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button @click="show = false" class="text-emerald-600 hover:text-emerald-900">&times;</button>
                </div>
                @endif

                @if(session('warning'))
                <div x-data="{ show: true }" x-show="show" class="flex items-center justify-between p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm shadow-sm">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-amber-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                        </svg>
                        <span>{{ session('warning') }}</span>
                    </div>
                    <button @click="show = false" class="text-amber-600 hover:text-amber-900">&times;</button>
                </div>
                @endif

                @if(session('error'))
                <div x-data="{ show: true }" x-show="show" class="flex items-center justify-between p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm shadow-sm">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-red-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button @click="show = false" class="text-red-600 hover:text-red-900">&times;</button>
                </div>
                @endif

                <!-- Yield Content -->
                @yield('content')

            </div>
        </main>
    </div>

    <script>
        (function () {
            if (window.__ckpAutoSelectBound) return;
            window.__ckpAutoSelectBound = true;
            document.addEventListener('focusin', function (e) {
                const el = e.target;
                if (!el || el.tagName !== 'INPUT' || el.type !== 'number' || el.readOnly || el.disabled) {
                    return;
                }
                el.dataset.justFocused = '1';
                el.select();
            });

            document.addEventListener('mouseup', function (e) {
                const el = e.target;
                if (el && el.dataset && el.dataset.justFocused === '1') {
                    e.preventDefault();
                    delete el.dataset.justFocused;
                }
            });

            document.addEventListener('focusout', function (e) {
                const el = e.target;
                if (el && el.dataset && el.dataset.justFocused) {
                    delete el.dataset.justFocused;
                }
            });
        })();
    </script>

    @livewireScripts
    @include('partials.anti_double_submit_js')
    @stack('scripts')
</body>

</html>
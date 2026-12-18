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
                    @php
                        $heroTeamLabels = collect($myLedTeams ?? [])->map(fn($t) => ($t->singkatan ?: $t->nama_tim) . ' (Ketua)')
                            ->concat(collect($myMemberTeams ?? [])->map(fn($t) => $t->singkatan ?: $t->nama_tim))
                            ->unique()
                            ->values();
                        $heroTeamText = $heroTeamLabels->isNotEmpty()
                            ? $heroTeamLabels->implode(', ')
                            : ($user->tim_kerja && $user->tim_kerja !== '-' ? $user->tim_kerja : ($user->unitKerja?->nama_panjang ?? 'BPS Kabupaten Asahan'));
                    @endphp
                    <p class="text-sm text-blue-100 flex flex-wrap items-center gap-x-4 gap-y-1">
                        <span><strong>NIP Baru:</strong> {{ $user->nipbaru ?: '-' }}</span>
                        <span><strong>Tim Kerja:</strong> {{ $heroTeamText }}</span>
                        <span><strong>Golongan:</strong> {{ $user->golongan?->nama_golongan ?? '-' }} ({{ $user->golongan?->pangkat ?? '-' }})</span>
                    </p>
                    <p class="text-xs text-blue-200 mt-1">
                        <strong>Jabatan:</strong> {{ $user->jabatan ?: '-' }}
                    </p>
                </div>
            </div>

            <!-- Filter Bulan & Tahun -->
            <div class="flex items-center gap-2 bg-slate-900/40 backdrop-blur-md p-2 rounded-xl border border-white/10 shrink-0">
                <select wire:model.live="bulan" class="bg-slate-900/80 text-white text-xs font-medium rounded-lg px-3 py-2 border border-white/10 focus:outline-none focus:ring-1 focus:ring-blue-400 cursor-pointer">
                    @foreach($bulanNames as $num => $nama)
                        <option value="{{ $num }}">{{ $nama }}</option>
                    @endforeach
                </select>
                <select wire:model.live="tahun" class="bg-slate-900/80 text-white text-xs font-medium rounded-lg px-3 py-2 border border-white/10 focus:outline-none focus:ring-1 focus:ring-blue-400 cursor-pointer">
                    @foreach($arrayTahun as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
                <svg wire:loading wire:target="bulan,tahun" class="animate-spin w-4 h-4 text-blue-300 shrink-0" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
            </div>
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
        @include('dashboard.partials.kepala_executive')


    {{-- ========================================================================= --}}
    {{-- C. DASHBOARD KHUSUS ROLE: KETUA TIM (isKasi)                              --}}
    {{-- ========================================================================= --}}
    @elseif($user->isKasi())
        @include('dashboard.partials.kasi_executive')

    {{-- ========================================================================= --}}
    {{-- D. DASHBOARD KHUSUS ROLE: ANGGOTA TIM (isStaf)                            --}}
    {{-- ========================================================================= --}}
    @elseif($user->isStaf())
        @include('dashboard.partials.staf_executive')

    @endif


    {{-- ========================================================================= --}}
    {{-- BAGIAN UMUM (Anggota Tim, Ketua Tim, Kepala): DAFTAR TARGET & REALISASI  --}}
    {{-- ========================================================================= --}}
    @if(!$user->isAdmin())
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Quick Shortcuts Card -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Aksi Cepat Kinerja</h3>
            
            <div class="space-y-2.5">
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
                @if($user->isStaf())
                <a href="{{ route('skp.index', ['tahun' => $tahun]) }}" 
                   class="flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 transition-colors group">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-slate-700 text-white flex items-center justify-center text-xs font-bold shadow-sm">
                            SKP
                        </div>
                        <div>
                            <span class="text-xs font-bold text-slate-900 block group-hover:text-slate-700">Lihat Daftar SKP</span>
                            <span class="text-[11px] text-slate-500">Kegiatan tahunan dari Ketua Tim</span>
                        </div>
                    </div>
                    <span class="text-slate-500">&rarr;</span>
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
                @if(!$user->isStaf())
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
                                @if($user->isStaf())
                                    <p class="text-xs text-slate-500 mt-1">Target kegiatan bulanan ditetapkan oleh Atasan (Ketua Tim).</p>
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

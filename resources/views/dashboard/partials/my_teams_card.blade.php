@php
    $ledCount = $myTeamsSummary['led_count'] ?? 0;
    $memberCount = $myTeamsSummary['member_count'] ?? 0;
    $totalUnique = $myTeamsSummary['total_unique'] ?? 0;
    $hasBothRoles = $ledCount > 0 && $memberCount > 0;
@endphp

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-slate-50/50">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-bold text-slate-900">Keterlibatan Tim Kerja Anda</h3>
                <p class="text-[11px] text-slate-500">Daftar posisi Anda sebagai Ketua Tim maupun Anggota Tim pada Tim Kerja aktif</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
            @if($ledCount > 0)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold bg-indigo-100 text-indigo-800 border border-indigo-200">
                    Ketua di {{ $ledCount }} Tim
                </span>
            @endif
            @if($memberCount > 0)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                    Anggota di {{ $memberCount }} Tim
                </span>
            @endif
            @if($totalUnique === 0)
                <span class="inline-flex items-center px-2.5 py-1 rounded-full font-semibold bg-slate-100 text-slate-500">
                    Belum Ada Tim
                </span>
            @endif
        </div>
    </div>

    <div class="p-5">
        @if($totalUnique === 0)
            <div class="p-4 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center text-xs text-slate-500">
                Anda belum terdaftar di Tim Kerja aktif mana pun. Hubungi Kepala BPS atau Administrator untuk penempatan tim kerja.
            </div>
        @else
            <div class="grid grid-cols-1 {{ $hasBothRoles ? 'lg:grid-cols-2' : '' }} gap-4">
                @if($myLedTeams->isNotEmpty())
                <div class="space-y-2.5">
                    <div class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-indigo-700">
                        <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                        <span>Sebagai Ketua Tim ({{ $ledCount }})</span>
                    </div>
                    <div class="grid grid-cols-1 {{ !$hasBothRoles ? 'sm:grid-cols-2 lg:grid-cols-3' : '' }} gap-2.5">
                        @foreach($myLedTeams as $tim)
                        <div class="p-3 rounded-xl bg-indigo-50/60 border border-indigo-200/80 flex items-start justify-between gap-2.5">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($tim->singkatan)
                                        <span class="px-1.5 py-0.5 rounded bg-indigo-600 text-white text-[10px] font-bold tracking-wide">
                                            {{ $tim->singkatan }}
                                        </span>
                                    @endif
                                    <span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 text-[10px] font-bold">
                                        Ketua Tim
                                    </span>
                                </div>
                                <p class="text-xs font-bold text-slate-900 mt-1.5 leading-snug">{{ $tim->nama_tim }}</p>
                                @if($tim->keterangan)
                                    <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">{{ $tim->keterangan }}</p>
                                @endif
                            </div>
                            <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-white text-indigo-700 border border-indigo-200">
                                {{ $tim->anggota_count }} Anggota
                            </span>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                @if($myMemberTeams->isNotEmpty())
                <div class="space-y-2.5">
                    <div class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-emerald-700">
                        <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                        <span>Sebagai Anggota Tim ({{ $memberCount }})</span>
                    </div>
                    <div class="grid grid-cols-1 {{ !$hasBothRoles ? 'sm:grid-cols-2 lg:grid-cols-3' : '' }} gap-2.5">
                        @foreach($myMemberTeams as $tim)
                        <div class="p-3 rounded-xl bg-emerald-50/50 border border-emerald-200/80 flex items-start justify-between gap-2.5">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($tim->singkatan)
                                        <span class="px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[10px] font-bold tracking-wide">
                                            {{ $tim->singkatan }}
                                        </span>
                                    @endif
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                                        Anggota Tim
                                    </span>
                                </div>
                                <p class="text-xs font-bold text-slate-900 mt-1.5 leading-snug">{{ $tim->nama_tim }}</p>
                                <p class="text-[11px] text-slate-600 mt-0.5 truncate">
                                    Ketua: <strong class="text-slate-800">{{ $tim->ketua?->nama_lengkap ?? '-' }}</strong>
                                </p>
                            </div>
                            <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-white text-emerald-700 border border-emerald-200">
                                {{ $tim->anggota_count }} Anggota
                            </span>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        @endif
    </div>
</div>

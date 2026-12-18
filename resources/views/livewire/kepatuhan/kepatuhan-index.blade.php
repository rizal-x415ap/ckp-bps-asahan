<div class="space-y-6">
    @if($flashMessage)
    <div class="flex items-center justify-between p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm shadow-sm">
        <div class="flex items-center gap-2.5 font-medium">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
            </svg>
            <span>{{ $flashMessage }}</span>
        </div>
        <button type="button" wire:click="$set('flashMessage', null)" class="text-emerald-600 hover:text-emerald-900 font-bold">&times;</button>
    </div>
    @endif

    <!-- Header & Filter (Reaktif Livewire tanpa Reload) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-800">Target &amp; Realisasi Kepatuhan</h2>
            <p class="text-xs text-slate-500">Penilaian indikator kepatuhan pegawai BPS Kabupaten Asahan oleh Atasan / Petugas Penilai Kepatuhan</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if(auth()->user()->canAssessAllKepatuhan())
            <!-- Filter Kategori Pegawai -->
            <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                <label for="lw_filter_pegawai" class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                    </svg>
                    <span>Kategori:</span>
                </label>
                <select wire:model.live="filterPegawai" id="lw_filter_pegawai"
                        class="py-1.5 pl-3 pr-8 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors">
                    <option value="kasi">Ketua Tim</option>
                    <option value="staf">Anggota Tim</option>
                    <option value="semua">Seluruh Pegawai</option>
                </select>
            </div>
            @endif

            @if($subordinats->isNotEmpty())
            <!-- Pemilih Pegawai -->
            <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                <label for="lw_user_id" class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                    <span>Pegawai:</span>
                </label>
                <select wire:model.live="userId" id="lw_user_id"
                        class="py-1.5 pl-3 pr-8 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors max-w-[280px]">
                    @foreach($subordinats as $sub)
                        <option value="{{ $sub->id }}">{{ $sub->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>
            @else
            <span class="text-xs text-slate-400 italic px-2.5 py-1.5 bg-slate-100 rounded-xl">Tidak ada pegawai</span>
            @endif

            <!-- Pemilih Periode (Bulan & Tahun) -->
            <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <span>Periode:</span>
                </div>
                <select wire:model.live="bulan"
                        class="py-1.5 pl-3 pr-7 text-xs font-bold text-slate-800 bg-white border-0 border-r border-slate-200 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors">
                    @foreach($bulanNames as $mNum => $mName)
                        <option value="{{ $mNum }}">{{ $mName }}</option>
                    @endforeach
                </select>
                <select wire:model.live="tahun"
                        class="py-1.5 pl-3 pr-7 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors">
                    @foreach($arrayTahun as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- Table Input -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden relative">
        <div wire:loading.flex wire:target="filterPegawai,userId,bulan,tahun,save"
             class="absolute inset-0 bg-white/60 backdrop-blur-[1px] z-10 items-center justify-center">
            <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 shadow-md text-xs font-bold text-blue-700">
                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                <span>Memuat data kepatuhan...</span>
            </div>
        </div>

        @php
            $isAllDisetujui = $kepatuhans->isNotEmpty() && $kepatuhans->every(fn($k) => $k->status == '1');
            $totalPersen = 0.0;
            foreach ($kepatuhans as $kRow) {
                $tVal = (float) ($items[$kRow->id]['target'] ?? $kRow->target);
                $rVal = (float) ($items[$kRow->id]['realisasi'] ?? $kRow->realisasi);
                $totalPersen += $tVal > 0 ? min(100.0, ($rVal / $tVal) * 100) : 100.0;
            }
            $avgPersen = $kepatuhans->isNotEmpty() ? ($totalPersen / $kepatuhans->count()) : 100.0;
        @endphp

        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">
                    Indikator Kepatuhan: {{ $targetUser->nama_lengkap }} ({{ $bulanNames[$bulan] }} {{ $tahun }})
                </h3>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    NIP: {{ $targetUser->nipbaru ?: $targetUser->niplama }} &bull; Tim Kerja: {{ $targetUser->tim_kerja_display }} &bull; Jabatan: {{ $targetUser->jabatan ?: $targetUser->role_label }}
                </p>
            </div>
            <div>
                @if($isAllDisetujui)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 shadow-xs">
                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Status Kepatuhan: Disetujui (Rata-rata: {{ number_format($avgPersen, 1) }}%)</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200 shadow-xs">
                        <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span>Status Kepatuhan: Pending (Rata-rata: {{ number_format($avgPersen, 1) }}%)</span>
                    </span>
                @endif
            </div>
        </div>

        <form wire:submit="save('setujui')">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-100/80 border-b border-slate-200 text-slate-700 font-semibold">
                            <th class="py-3 px-3 text-center w-12">No</th>
                            <th class="py-3 px-4">Indikator Kepatuhan</th>
                            <th class="py-3 px-3 text-center w-28">Satuan</th>
                            <th class="py-3 px-3 text-center w-32">Target</th>
                            <th class="py-3 px-3 text-center w-32">Realisasi</th>
                            <th class="py-3 px-3 text-center w-28">% Capaian</th>
                            <th class="py-3 px-3 text-center w-36">Status Persetujuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($kepatuhans as $idx => $k)
                        @php
                            $tRow = (float) ($items[$k->id]['target'] ?? $k->target);
                            $rRow = (float) ($items[$k->id]['realisasi'] ?? $k->realisasi);
                            $persen = $tRow > 0 ? min(100.0, ($rRow / $tRow) * 100) : 0.0;
                        @endphp
                        <tr wire:key="kep-row-{{ $k->id }}" class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-3 text-center text-slate-500 font-semibold">{{ $idx + 1 }}</td>
                            <td class="py-3 px-4 font-semibold text-slate-800">{{ $k->masterKepatuhan?->ket ?? '-' }}</td>
                            <td class="py-3 px-3 text-center text-slate-600">{{ $k->masterKepatuhan?->satuan ?? 'Hari' }}</td>
                            <td class="py-3 px-3 text-center">
                                <input type="number" wire:model.live.debounce.150ms="items.{{ $k->id }}.target" min="0" max="31"
                                       class="w-20 text-center rounded-xl border border-slate-300 bg-white text-xs py-1.5 px-2 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-medium shadow-sm transition-all">
                            </td>
                            <td class="py-3 px-3 text-center">
                                <input type="number" wire:model.live.debounce.150ms="items.{{ $k->id }}.realisasi" min="0" max="31"
                                       class="w-20 text-center rounded-xl border border-slate-300 bg-white text-xs py-1.5 px-2 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-medium shadow-sm transition-all">
                            </td>
                            <td class="py-3 px-3 text-center font-bold {{ $persen >= 100 ? 'text-emerald-600' : 'text-amber-600' }}">
                                {{ number_format($persen, 1) }}%
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($k->status == '1')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 shadow-xs">
                                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                        <span>Disetujui</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200 shadow-xs">
                                        <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        <span>Pending</span>
                                    </span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <span class="text-xs text-slate-500">
                    &bull; Nilai kepatuhan ini disinkronkan otomatis dengan penilaian CKP, cetak CKP-R, dan rekap capaian kinerja pegawai.
                </span>
                <div class="flex items-center gap-2 self-end sm:self-auto">
                    @if($isAllDisetujui)
                        <button type="button" wire:click="save('pending')" wire:loading.attr="disabled" wire:target="save"
                                class="px-4 py-2.5 rounded-xl bg-white hover:bg-amber-50 text-amber-700 border border-amber-300 text-xs font-bold shadow-xs transition-all flex items-center justify-center gap-1.5 disabled:opacity-60"
                                title="Kembalikan status kepatuhan menjadi Pending">
                            <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span>Kembalikan ke Pending</span>
                        </button>
                    @endif
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                            class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-600/20 transition-all flex items-center justify-center gap-2 disabled:opacity-60">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span wire:loading.remove wire:target="save">Simpan &amp; Setujui Kepatuhan</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

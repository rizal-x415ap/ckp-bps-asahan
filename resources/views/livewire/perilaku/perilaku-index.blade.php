<div class="space-y-6">

    @if($flashMessage)
    <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-medium text-emerald-800 flex items-center justify-between gap-3">
        <span>{{ $flashMessage }}</span>
        <button type="button" wire:click="$set('flashMessage', null)" class="text-emerald-600 hover:text-emerald-900 font-bold">&times;</button>
    </div>
    @endif
    @if($errorMessage)
    <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-medium text-rose-800 flex items-center justify-between gap-3">
        <span>{{ $errorMessage }}</span>
        <button type="button" wire:click="$set('errorMessage', null)" class="text-rose-600 hover:text-rose-900 font-bold">&times;</button>
    </div>
    @endif

    <!-- Header & Filter Subordinat -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-800">Penilaian Perilaku Kerja Pegawai</h2>
            <p class="text-xs text-slate-500">Evaluasi 6 aspek standar perilaku PNS oleh Pejabat Penilai</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                @if($subordinats->isNotEmpty())
                <!-- Pemilih Pegawai -->
                <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                    <label for="user_id" class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        <span>Pegawai:</span>
                    </label>
                    <select wire:model.live="userId" id="user_id"
                            class="py-1.5 pl-3 pr-8 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors max-w-[240px]">
                        @foreach($subordinats as $sub)
                            <option value="{{ $sub->id }}">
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
                    <select wire:model.live="tahun" id="tahun"
                            class="py-1.5 pl-3 pr-7 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors">
                        @foreach($arrayTahun as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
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
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden relative">
        <div wire:loading.flex wire:target="userId,tahun,save"
             class="absolute inset-0 bg-white/60 backdrop-blur-[1px] z-10 items-center justify-center">
            <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 shadow-md text-xs font-bold text-blue-700">
                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                <span>Memuat penilaian perilaku...</span>
            </div>
        </div>

        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Formulir Penilaian 6 Aspek Perilaku</h3>
            <span class="text-xs font-semibold text-blue-600">Skala 0 s.d. 100</span>
        </div>

        <form wire:submit.prevent="save" class="p-6 space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">1. Orientasi Pelayanan</label>
                    <p class="text-[11px] text-slate-400 mb-2">Sikap dan perilaku kerja PNS dalam memberikan pelayanan terbaik kepada pihak yang dilayani.</p>
                    <input type="number" step="0.01" wire:model="orientasi_pelayanan" min="0" max="100" required onfocus="this.select()"
                           class="w-full rounded-xl border-slate-300 py-2 px-3 focus:ring-blue-500 focus:border-blue-500 font-semibold text-slate-800">
                    @error('orientasi_pelayanan') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">2. Integritas</label>
                    <p class="text-[11px] text-slate-400 mb-2">Keselarasan antara perkataan dan perbuatan serta komitmen moral dan etika.</p>
                    <input type="number" step="0.01" wire:model="integritas" min="0" max="100" required onfocus="this.select()"
                           class="w-full rounded-xl border-slate-300 py-2 px-3 focus:ring-blue-500 focus:border-blue-500 font-semibold text-slate-800">
                    @error('integritas') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">3. Komitmen</label>
                    <p class="text-[11px] text-slate-400 mb-2">Kemauan dan kemampuan untuk menyelaraskan sikap dan tindakan PNS untuk mewujudkan tujuan organisasi.</p>
                    <input type="number" step="0.01" wire:model="komitmen" min="0" max="100" required onfocus="this.select()"
                           class="w-full rounded-xl border-slate-300 py-2 px-3 focus:ring-blue-500 focus:border-blue-500 font-semibold text-slate-800">
                    @error('komitmen') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">4. Disiplin</label>
                    <p class="text-[11px] text-slate-400 mb-2">Kesanggupan PNS untuk menaati kewajiban dan menghindari larangan yang ditentukan.</p>
                    <input type="number" step="0.01" wire:model="disiplin" min="0" max="100" required onfocus="this.select()"
                           class="w-full rounded-xl border-slate-300 py-2 px-3 focus:ring-blue-500 focus:border-blue-500 font-semibold text-slate-800">
                    @error('disiplin') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">5. Kerjasama</label>
                    <p class="text-[11px] text-slate-400 mb-2">Kemauan dan kemampuan PNS untuk bekerja sama dengan rekan kerja, atasan, dan bawahan.</p>
                    <input type="number" step="0.01" wire:model="kerjasama" min="0" max="100" required onfocus="this.select()"
                           class="w-full rounded-xl border-slate-300 py-2 px-3 focus:ring-blue-500 focus:border-blue-500 font-semibold text-slate-800">
                    @error('kerjasama') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">6. Kepemimpinan (Opsional / Pejabat Struktural)</label>
                    <p class="text-[11px] text-slate-400 mb-2">Kemampuan memotivasi dan mengarahkan bawahan dalam mencapai tujuan (kosongkan jika staf pelaksana).</p>
                    <input type="number" step="0.01" wire:model="kepemimpinan" min="0" max="100" onfocus="this.select()"
                           class="w-full rounded-xl border-slate-300 py-2 px-3 focus:ring-blue-500 focus:border-blue-500 font-semibold text-slate-800" placeholder="Kosongkan jika bukan pejabat struktur">
                    @error('kepemimpinan') <span class="text-[11px] text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="pt-4 border-t border-slate-200 flex items-center justify-between">
                <div class="text-xs text-slate-500">
                    Nilai Rata-rata Saat Ini: <span class="font-bold text-slate-900 text-sm ml-1">{{ number_format($perilaku->nilai_rata_rata, 2) }}</span>
                    <span class="ml-2 font-semibold text-emerald-600">({{ $perilaku->kategori }})</span>
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition-colors disabled:opacity-60">
                    <svg wire:loading wire:target="save" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                    <span wire:loading.remove wire:target="save">Simpan Nilai Perilaku Kerja</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </button>
            </div>
        </form>
    </div>

</div>

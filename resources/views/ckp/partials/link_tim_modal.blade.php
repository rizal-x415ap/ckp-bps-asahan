<!-- Modal Pilih Tim & Nama Kegiatan (Khusus Kepala Tim / Kasi) -->
<div x-show="linkTimOpen"
     @click.self="linkTimOpen = false"
     @keydown.escape.window="linkTimOpen = false"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 overflow-y-auto"
     aria-labelledby="modal-link-tim-title"
     role="dialog"
     aria-modal="true"
     x-cloak>
    <div class="bg-white rounded-2xl max-w-3xl w-full p-5 sm:p-6 shadow-xl my-auto max-h-[90vh] overflow-y-auto">
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4 mb-4">
            <div>
                <h3 id="modal-link-tim-title" class="text-base sm:text-lg font-bold text-slate-900">
                    Pilih Tim Kerja &amp; Nama Kegiatan
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Target Anda: <strong class="text-slate-800" x-text="linkTargetUraian"></strong>
                    (<span class="font-semibold text-blue-700" x-text="linkTargetKuantitas"></span>
                    <span x-text="linkTargetSatuan"></span>)
                </p>
            </div>
            <button type="button" @click="linkTimOpen = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <form method="POST"
              :action="'{{ route('ckp.target.link-tim', '__TARGET_ID__') }}'.replace('__TARGET_ID__', linkTargetId || 0)"
              class="space-y-4">
            @csrf
            <input type="hidden" name="redirect_to" value="{{ $redirectTo ?? 'target' }}">

            <!-- Hidden inputs agar pilihan di tim/pencarian lain tetap terkirim -->
            <template x-for="skey in linkSelectedKeys" :key="'hidden-rule-' + skey">
                <input type="hidden" name="team_activity_keys[]" :value="skey">
            </template>

            <!-- Filter Tim & Pencarian Nama Kegiatan -->
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                <div class="sm:col-span-4">
                    <select x-ref="linkTeamSelect"
                            x-model="linkTeamFilter"
                            @change="linkTeamFilter = $event.target.value"
                            class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
                        <option value="">Semua Tim yang Dipimpin</option>
                        @foreach(($teamPickerData['teams'] ?? []) as $tim)
                            <option value="{{ ($tim['id'] ?? null) === null ? 'all' : $tim['id'] }}">
                                {{ $tim['singkatan'] }} &mdash; {{ $tim['nama'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-5 relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input type="text"
                           x-model="linkSearch"
                           @keydown.enter.prevent
                           placeholder="Cari nama kegiatan atau tim..."
                           class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
                </div>
                <div class="sm:col-span-3 flex items-center justify-end gap-1.5">
                    <button type="button"
                            @click="selectAllFilteredTeamGroups()"
                            class="px-2.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-semibold transition-colors">
                        Pilih Semua
                    </button>
                    <button type="button"
                            @click="clearSelectedTeamGroups()"
                            x-show="linkSelectedKeys.length > 0"
                            class="px-2.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold transition-colors">
                        Kosongkan
                    </button>
                </div>
            </div>

            <!-- Live Summary Preview -->
            <div class="p-3 rounded-xl border text-xs transition-colors"
                 :class="linkPreviewSummary().count > 0 ? 'bg-indigo-50/70 border-indigo-200 text-indigo-950' : 'bg-slate-50 border-slate-200 text-slate-600'">
                <template x-if="linkPreviewSummary().count > 0">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <span class="font-bold text-indigo-800" x-text="linkPreviewSummary().count + ' kegiatan tim dipilih'"></span>
                            <span class="text-indigo-700 mx-1">&bull;</span>
                            <span>Cakupan: <strong x-text="linkPreviewSummary().memberCount"></strong> anggota</span>
                            <span class="text-indigo-700 mx-1">&bull;</span>
                            <span>Total Realisasi Tim: <strong x-text="linkPreviewSummary().sumRealisasi"></strong> (Target: <strong x-text="linkPreviewSummary().sumTarget"></strong>)</span>
                        </div>
                        <div class="px-2.5 py-1 rounded-lg bg-white border border-indigo-200 text-indigo-800 font-semibold shrink-0">
                            Realisasi / Target Anda:
                            <strong x-text="linkPreviewSummary().estimasiRealisasi"></strong>
                            / <strong x-text="linkPreviewSummary().sumTarget > 0 ? linkPreviewSummary().sumTarget : linkTargetKuantitas"></strong>
                        </div>
                    </div>
                </template>
                <template x-if="linkPreviewSummary().count === 0">
                    <div>
                        Tidak ada kegiatan tim dipilih &mdash; realisasi untuk target ini akan diisi <strong>secara manual</strong>.
                    </div>
                </template>
            </div>

            <!-- Daftar Grup (Tim + Nama Kegiatan) -->
            <div class="max-h-72 overflow-y-auto rounded-xl border border-slate-200 divide-y divide-slate-100">
                <template x-if="filteredTeamGroups().length === 0">
                    <div class="p-6 text-center text-xs text-slate-400">
                        Belum ada kegiatan anggota tim pada bulan/tahun ini atau sesuai filter pencarian.
                    </div>
                </template>

                <template x-for="grp in filteredTeamGroups()" :key="'grp-' + grp.key">
                    <div class="transition-colors"
                         :class="linkSelectedKeys.includes(grp.key) ? 'bg-blue-50/60 hover:bg-blue-50' : 'bg-white hover:bg-slate-50'"
                         x-data="{ showMembers: false }">
                        <label class="flex items-start gap-3 p-3 cursor-pointer">
                            <input type="checkbox"
                                   :checked="linkSelectedKeys.includes(grp.key)"
                                   @change="toggleTeamGroup(grp.key)"
                                   class="mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-md bg-indigo-100 text-indigo-800 text-[10px] font-bold" x-text="grp.tim_singkatan"></span>
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-semibold" x-text="grp.member_count + ' Anggota'"></span>
                                    </div>
                                    <div class="flex items-center gap-1.5 text-[11px]">
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold">
                                            Total Realisasi: <strong x-text="grp.sum_realisasi"></strong> / <strong x-text="grp.sum_target"></strong> <span x-text="grp.satuan"></span>
                                        </span>
                                        <span class="px-2 py-0.5 rounded-full font-bold"
                                              :class="grp.persen >= 100 ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                              x-text="grp.persen.toFixed(1) + '%'"></span>
                                    </div>
                                </div>
                                <p class="text-xs font-bold text-slate-800 mt-1 leading-snug" x-text="grp.uraian_kegiatan"></p>
                                <div class="mt-1 flex items-center gap-2">
                                    <button type="button"
                                            @click.stop.prevent="showMembers = !showMembers"
                                            class="text-[10px] font-semibold text-indigo-600 hover:text-indigo-800 underline">
                                        <span x-text="showMembers ? 'Tutup daftar anggota' : 'Lihat anggota (' + grp.member_count + ')'"></span>
                                    </button>
                                </div>
                            </div>
                        </label>

                        <!-- Pratinjau Anggota dalam Grup Ini -->
                        <div x-show="showMembers" x-cloak class="px-10 pb-3 space-y-1">
                            <div class="p-2 rounded-lg bg-slate-50 border border-slate-200 divide-y divide-slate-100">
                                <template x-for="(mb, mIdx) in grp.members" :key="'mb-' + grp.key + '-' + mIdx">
                                    <div class="py-1 flex items-center justify-between gap-2 text-[11px] text-slate-600">
                                        <span class="font-medium text-slate-800" x-text="mb.user_name"></span>
                                        <span class="font-mono text-slate-700">
                                            <strong x-text="mb.status_realisasi === 'ditolak' ? 0 : mb.realisasi"></strong> / <span x-text="mb.target"></span>
                                            (<span x-text="mb.persen.toFixed(1) + '%'"></span>)
                                        </span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-3 border-t border-slate-100">
                <p class="text-[11px] text-slate-400">
                    Otomatis menjumlahkan realisasi seluruh anggota dalam tim &amp; kegiatan terpilih (termasuk anggota yang baru ditambahkan kemudian).
                </p>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" @click="linkTimOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm">
                        Simpan Pilihan Tim
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

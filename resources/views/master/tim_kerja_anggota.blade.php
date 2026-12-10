@extends('layouts.app')

@section('title', 'Penentuan Tim Kerja Pegawai')

@section('content')
@php
    $timCounts = [];
    foreach ($timKerjas as $t) {
        $timCounts[$t->id] = (int) $t->anggota_count;
    }
    $pegawaiCounts = [];
    foreach ($pegawais as $p) {
        $pegawaiCounts[$p->id] = count($membershipMap[$p->id] ?? []);
    }
    $pegawaisMeta = $pegawais->map(function ($p) {
        return [
            'id' => (int) $p->id,
            'nama' => (string) $p->nama_lengkap,
            'nip' => (string) ($p->nipbaru ?: $p->niplama ?: ''),
            'role' => (string) ($p->user?->role ?? 'staf'),
        ];
    })->values()->all();
    $timNamesMap = [];
    foreach ($timKerjas as $t) {
        $timNamesMap[$t->id] = $t->singkatan ?: $t->nama_tim;
    }
@endphp

<script>
    window.__timMemberships = @json($membershipMap);
    window.__timCounts = @json($timCounts);
    window.__pegawaiCounts = @json($pegawaiCounts);
    window.__pegawaisMeta = @json($pegawaisMeta);
    window.__timNamesMap = @json($timNamesMap);
</script>

<div class="space-y-5"
     x-data="{
         searchPegawai: '',
         roleFilter: '',
         searchTim: '',
         memberships: window.__timMemberships || {},
         timCounts: window.__timCounts || {},
         pegawaiCounts: window.__pegawaiCounts || {},
         pegawaisMeta: window.__pegawaisMeta || [],
         timNamesMap: window.__timNamesMap || {},
         savingCells: {},
         savingTeams: {},
         toast: { show: false, message: '', type: 'success' },
         toastTimer: null,
         showToast(msg, type = 'success') {
             this.toast = { show: true, message: msg, type: type };
             if (this.toastTimer) clearTimeout(this.toastTimer);
             this.toastTimer = setTimeout(() => { this.toast.show = false; }, 2600);
         },
         isMember(pegawaiId, timId) {
             const list = this.memberships[pegawaiId] || [];
             return list.includes(Number(timId));
         },
         isTeamSaving(timId) {
             return Boolean(this.savingTeams[timId]);
         },
         isSaving(pegawaiId, timId) {
             return Boolean(this.savingCells[pegawaiId + '_' + timId]) || this.isTeamSaving(timId);
         },
         matchesPegawai(nama, nip, role) {
             const q = this.searchPegawai.toLowerCase().trim();
             const matchText = !q || (nama || '').toLowerCase().includes(q) || (nip || '').toLowerCase().includes(q);
             let matchRole = true;
             if (this.roleFilter === 'kasi') {
                 matchRole = role === 'kasi';
             } else if (this.roleFilter === 'staf') {
                 matchRole = role === 'staf';
             }
             return matchText && matchRole;
         },
         getVisiblePegawaiIds() {
             return this.pegawaisMeta
                 .filter(p => this.matchesPegawai(p.nama, p.nip, p.role))
                 .map(p => Number(p.id));
         },
         getTeamVisibleStats(timId) {
             const visibleIds = this.getVisiblePegawaiIds();
             const total = visibleIds.length;
             if (total === 0) return { total: 0, checked: 0 };
             let checkedCount = 0;
             for (const pid of visibleIds) {
                 if (this.isMember(pid, timId)) checkedCount++;
             }
             return { total, checked: checkedCount };
         },
         isTeamAllChecked(timId) {
             const stats = this.getTeamVisibleStats(timId);
             return stats.total > 0 && stats.checked === stats.total;
         },
         isTeamIndeterminate(timId) {
             const stats = this.getTeamVisibleStats(timId);
             return stats.checked > 0 && stats.checked < stats.total;
         },
         matchesTim(namaTim, singkatan) {
             const q = this.searchTim.toLowerCase().trim();
             if (!q) return true;
             return (namaTim && namaTim.toLowerCase().includes(q)) || (singkatan && singkatan.toLowerCase().includes(q));
         },
         async toggleMembership(pegawaiId, timId, event) {
             const checked = event.target.checked;
             const key = pegawaiId + '_' + timId;
             this.savingCells[key] = true;

             try {
                 const response = await fetch('{{ route('master.tim-kerja.anggota.toggle') }}', {
                     method: 'POST',
                     headers: {
                         'Content-Type': 'application/json',
                         'Accept': 'application/json',
                         'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').getAttribute('content')
                     },
                     body: JSON.stringify({
                         pegawai_id: pegawaiId,
                         tim_kerja_id: timId,
                         checked: checked
                     })
                 });

                 const data = await response.json();
                 if (!response.ok || !data.success) {
                     throw new Error(data.message || 'Gagal menyimpan perubahan.');
                 }

                 let list = [...(this.memberships[pegawaiId] || [])];
                 if (checked && !list.includes(Number(timId))) {
                     list.push(Number(timId));
                 } else if (!checked) {
                     list = list.filter(id => Number(id) !== Number(timId));
                 }
                 this.memberships[pegawaiId] = list;
                 this.pegawaiCounts[pegawaiId] = data.pegawai_team_count;
                 this.timCounts[timId] = data.tim_member_count;

                 this.showToast(data.message, 'success');
             } catch (err) {
                 event.target.checked = !checked;
                 this.showToast(err.message || 'Terjadi kesalahan saat menyimpan.', 'error');
             } finally {
                 delete this.savingCells[key];
             }
         },
         async toggleTeamBulk(timId) {
             if (this.isTeamSaving(timId)) return;
             const visibleIds = this.getVisiblePegawaiIds();
             if (visibleIds.length === 0) return;

             const stats = this.getTeamVisibleStats(timId);
             const allWereChecked = stats.total > 0 && stats.checked === stats.total;
             const targetChecked = !allWereChecked;

             if (!targetChecked) {
                 const timName = this.timNamesMap[timId] || 'Tim Kerja';
                 if (!confirm('Keluarkan ' + stats.checked + ' pegawai yang tampil dari tim ' + timName + '?')) {
                     return;
                 }
             }

             this.savingTeams[timId] = true;

             try {
                 const response = await fetch('{{ route('master.tim-kerja.anggota.toggle-bulk') }}', {
                     method: 'POST',
                     headers: {
                         'Content-Type': 'application/json',
                         'Accept': 'application/json',
                         'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').getAttribute('content')
                     },
                     body: JSON.stringify({
                         tim_kerja_id: timId,
                         pegawai_ids: visibleIds,
                         checked: targetChecked
                     })
                 });

                 const data = await response.json();
                 if (!response.ok || !data.success) {
                     throw new Error(data.message || 'Gagal menyimpan perubahan tim secara massal.');
                 }

                 const affectedIds = data.affected_pegawai_ids || visibleIds;
                 for (const pid of affectedIds) {
                     let list = [...(this.memberships[pid] || [])];
                     if (targetChecked && !list.includes(Number(timId))) {
                         list.push(Number(timId));
                     } else if (!targetChecked) {
                         list = list.filter(id => Number(id) !== Number(timId));
                     }
                     this.memberships[pid] = list;
                 }

                 if (data.pegawai_team_counts) {
                     for (const [pid, cnt] of Object.entries(data.pegawai_team_counts)) {
                         this.pegawaiCounts[pid] = cnt;
                     }
                 }
                 this.timCounts[timId] = data.tim_member_count;

                 this.showToast(data.message, 'success');
             } catch (err) {
                 this.showToast(err.message || 'Terjadi kesalahan saat menyimpan.', 'error');
             } finally {
                 delete this.savingTeams[timId];
             }
         }
     }">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Penentuan Tim Kerja Pegawai</h1>
            <p class="text-xs sm:text-sm text-slate-500">
                Centang kotak di kolom tim kerja untuk memasukkan pegawai ke dalam tim. Satu staf dapat masuk lebih dari 1 tim dan ketua tim dapat menjadi anggota di tim lain.
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('master.tim-kerja.index') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-xs transition-colors">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                <span>Kelola Master Tim</span>
            </a>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
            <!-- Cari Pegawai -->
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input type="text" x-model="searchPegawai" placeholder="Cari nama pegawai / NIP..."
                       class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
            </div>

            <!-- Filter Role -->
            <div>
                <select x-model="roleFilter"
                        class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-700 focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    <option value="">-- Semua Role ({{ $pegawais->count() }} Pegawai) --</option>
                    <option value="staf">Anggota Tim</option>
                    <option value="kasi">Ketua Tim</option>
                </select>
            </div>

            <!-- Cari Kolom Tim -->
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                </div>
                <input type="text" x-model="searchTim" placeholder="Filter kolom tim / singkatan..."
                       class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-500 shrink-0">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 font-semibold">
                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                <span>Ketua = Ketua Tim Terkait</span>
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span>Centang = Otomatis Tersimpan</span>
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 font-semibold">
                <span>Checkbox "Semua" di judul kolom = Pilih sekaligus sesuai filter</span>
            </span>
        </div>
    </div>

    <!-- Matrix Table -->
    <style>
        .matrix-scroll-wrap {
            width: 100%;
            max-width: 100%;
            height: calc(100vh - 280px);
            min-height: 420px;
            overflow: auto;
            position: relative;
        }
        .matrix-table {
            width: max-content;
            min-width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        .matrix-sticky-corner {
            position: sticky;
            top: 0;
            left: 0;
            z-index: 30;
            min-width: 260px;
            max-width: 280px;
            box-shadow: 2px 2px 6px -2px rgba(15, 23, 42, 0.12);
        }
        .matrix-sticky-top {
            position: sticky;
            top: 0;
            z-index: 20;
            min-width: 105px;
            max-width: 135px;
            box-shadow: 0 2px 4px -2px rgba(15, 23, 42, 0.08);
        }
        .matrix-sticky-left {
            position: sticky;
            left: 0;
            z-index: 10;
            min-width: 260px;
            max-width: 280px;
            box-shadow: 2px 0 6px -2px rgba(15, 23, 42, 0.10);
        }
    </style>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm w-full">
        @if($timKerjas->isEmpty() || $pegawais->isEmpty())
            <div class="p-12 text-center text-xs text-slate-400">
                Data Tim Kerja aktif atau Pegawai belum tersedia.
            </div>
        @else
        <div class="px-4 py-2 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-[11px] text-slate-500 rounded-t-2xl">
            <span>Total ditampilkan: <strong class="text-slate-800">{{ $pegawais->count() }}</strong> Pegawai &times; <strong class="text-slate-800">{{ $timKerjas->count() }}</strong> Tim Kerja Aktif</span>
            <span class="hidden sm:inline text-blue-600 font-medium">&larr; Geser tabel ke kanan/kiri untuk melihat seluruh tim kerja &rarr;</span>
        </div>
        <div class="matrix-scroll-wrap rounded-b-2xl">
            <table class="matrix-table text-left text-xs">
                <thead>
                    <tr class="text-slate-700">
                        <!-- Sticky Top-Left Header -->
                        <th class="matrix-sticky-corner bg-slate-100 py-3 px-3.5 border-b border-r border-slate-200">
                            <div class="font-bold uppercase tracking-wider text-[11px] text-slate-700">Nama Pegawai</div>
                            <div class="text-[10px] font-normal text-slate-500 mt-0.5">Kiri: Pegawai &bull; Kanan: Daftar Tim</div>
                        </th>

                        <!-- Top Sticky Team Headers (Singkatan) -->
                        @foreach($timKerjas as $t)
                        <th x-show="matchesTim('{{ addslashes($t->nama_tim) }}', '{{ addslashes($t->singkatan ?? '') }}')"
                            title="{{ $t->nama_tim }}{{ $t->ketua ? ' — Ketua: ' . $t->ketua->nama_lengkap : '' }}"
                            class="matrix-sticky-top bg-slate-100 py-2.5 px-2.5 text-center border-b border-r border-slate-200 align-middle">
                            <div class="font-bold text-slate-800 text-[11px] leading-tight break-words">
                                {{ $t->singkatan ?: \Illuminate\Support\Str::limit($t->nama_tim, 14) }}
                            </div>
                            <div class="mt-1 flex items-center justify-center gap-1">
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700"
                                      x-text="(timCounts[{{ $t->id }}] ?? 0) + ' org'">
                                    {{ $t->anggota_count }} org
                                </span>
                            </div>
                            <div class="mt-1.5 pt-1.5 border-t border-slate-200/80 flex items-center justify-center">
                                <label class="inline-flex items-center gap-1 cursor-pointer select-none px-1.5 py-0.5 rounded hover:bg-slate-200/70 transition-colors"
                                       :class="isTeamSaving({{ $t->id }}) ? 'opacity-50 pointer-events-none' : ''"
                                       :title="(isTeamAllChecked({{ $t->id }}) ? 'Keluarkan semua pegawai yang tampil dari' : 'Masukkan semua pegawai yang tampil ke') + ' tim {{ addslashes($t->singkatan ?: $t->nama_tim) }}'">
                                    <input type="checkbox"
                                           :checked="isTeamAllChecked({{ $t->id }})"
                                           :indeterminate.prop="isTeamIndeterminate({{ $t->id }})"
                                           :disabled="isTeamSaving({{ $t->id }}) || getVisiblePegawaiIds().length === 0"
                                           @click.prevent="toggleTeamBulk({{ $t->id }})"
                                           class="w-3.5 h-3.5 rounded border-slate-400 text-blue-600 focus:ring-blue-500 cursor-pointer disabled:opacity-40">
                                    <span class="text-[10px] font-semibold text-slate-600"
                                          x-text="isTeamSaving({{ $t->id }}) ? 'Proses...' : 'Semua'">Semua</span>
                                </label>
                            </div>
                        </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($pegawais as $idx => $p)
                    @php
                        $role = $p->user?->role ?? 'staf';
                    @endphp
                    <tr x-show="matchesPegawai('{{ addslashes($p->nama_lengkap) }}', '{{ addslashes($p->nipbaru ?: $p->niplama) }}', '{{ $role }}')"
                        class="group hover:bg-blue-50/40 transition-colors">
                        <!-- Sticky Left Column: Pegawai Info -->
                        <td class="matrix-sticky-left bg-white group-hover:bg-blue-50 py-2.5 px-3.5 border-b border-r border-slate-200 transition-colors">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900 truncate max-w-[185px]" title="{{ $p->nama_lengkap }}">
                                        {{ $idx + 1 }}. {{ $p->nama_lengkap }}
                                    </div>
                                    <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                        @if($role === 'kasi')
                                            <span class="inline-flex px-1.5 py-0.5 rounded text-[9px] font-bold bg-indigo-100 text-indigo-700">Ketua Tim</span>
                                        @else
                                            <span class="inline-flex px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-100 text-slate-600">Anggota Tim</span>
                                        @endif
                                        <span class="text-[10px] font-mono text-slate-400">{{ $p->nipbaru ?: $p->niplama }}</span>
                                    </div>
                                </div>
                                <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold"
                                      :class="(pegawaiCounts[{{ $p->id }}] ?? 0) > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-400'"
                                      x-text="(pegawaiCounts[{{ $p->id }}] ?? 0) + ' Tim'">
                                    {{ count($membershipMap[$p->id] ?? []) }} Tim
                                </span>
                            </div>
                        </td>

                        <!-- Checkbox Matrix Cells -->
                        @foreach($timKerjas as $t)
                        @php
                            $isKetua = $p->user_id && $t->ketua_id && ((int)$p->user_id === (int)$t->ketua_id);
                        @endphp
                        <td x-show="matchesTim('{{ addslashes($t->nama_tim) }}', '{{ addslashes($t->singkatan ?? '') }}')"
                            title="{{ $p->nama_lengkap }} &rarr; {{ $t->nama_tim }}"
                            class="py-2 px-2 text-center border-b border-r border-slate-100 align-middle {{ $isKetua ? 'bg-amber-50/60' : '' }}"
                            :class="isMember({{ $p->id }}, {{ $t->id }}) ? 'bg-blue-50/50' : ''">
                            <div class="flex flex-col items-center justify-center gap-1">
                                <label class="inline-flex items-center justify-center cursor-pointer p-1 rounded hover:bg-blue-100/60 transition-colors">
                                    <input type="checkbox"
                                           :checked="isMember({{ $p->id }}, {{ $t->id }})"
                                           :disabled="isSaving({{ $p->id }}, {{ $t->id }})"
                                           @change="toggleMembership({{ $p->id }}, {{ $t->id }}, $event)"
                                           class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer disabled:opacity-50">
                                </label>
                                @if($isKetua)
                                    <span class="inline-flex px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-100 text-amber-800 border border-amber-200 leading-tight">
                                        Ketua
                                    </span>
                                @endif
                            </div>
                        </td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    <!-- Floating Toast Feedback -->
    <div x-show="toast.show"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-2"
         x-cloak
         class="fixed bottom-5 right-5 z-50 flex items-center gap-2.5 px-4 py-3 rounded-xl shadow-lg border text-xs font-semibold"
         :class="toast.type === 'success' ? 'bg-slate-900 text-white border-slate-800' : 'bg-red-600 text-white border-red-700'">
        <template x-if="toast.type === 'success'">
            <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
        </template>
        <template x-if="toast.type !== 'success'">
            <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        </template>
        <span x-text="toast.message"></span>
    </div>

</div>
@endsection

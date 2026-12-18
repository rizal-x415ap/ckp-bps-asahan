@php
    $user = auth()->user();
    $isStafOwner = $user->isStaf();
    $isViewingOwnKasiTargets = $user->isKasi() && ($targetUser->id === $user->id) && ($hasKasiSubordinates ?? false);
    $canManage = $user->isAdmin() || $user->isKepala() || $user->canApproveOrEvaluate($targetUser) || $targetUser->id === $user->id;
    $canResetBulan = $canManage && !($isStafOwner && $targets->where('status', 'disetujui')->isNotEmpty());
    $teamPickerData = $teamActivityPicker ?? ['teams' => [], 'groups' => []];
@endphp

<div>
    <script>
        window.__ckpTargetTeams = @json($teamPickerData['teams'] ?? []);
        window.__ckpTargetGroups = @json($teamPickerData['groups'] ?? []);
        window.__ckpTargetOwnMap = @json($ownTargetsPayload ?? []);
        window.__ckpSkpOptions = @json($skpOptionsPayload ?? []);
    </script>
    @include('ckp.partials.link_tim_js')

    <div class="space-y-6"
         x-data="{
            ...window.ckpLinkTimMixin('__ckpTargetTeams', '__ckpTargetGroups', '__ckpTargetOwnMap'),
            tambahOpen: false,
            editOpen: false,
            editItem: {},
            skpOptions: window.__ckpSkpOptions || [],
            selectedSkpId: @entangle('addSkpId'),
            selectedSkpUraian: '',
            selectedSkpSatuan: 'Dokumen',
            selectedSkpAk: '0.0000',
            selectedSkpKode: '',
            searchQuery: '',
            jenisFilter: '',
            statusFilter: '',
            onSelectSkpOption(idVal) {
                const found = this.skpOptions.find(s => String(s.id) === String(idVal));
                if (found) {
                    this.selectedSkpUraian = found.uraian || '';
                    this.selectedSkpSatuan = found.satuan || 'Dokumen';
                    this.selectedSkpAk = found.ak || '0.0000';
                    this.selectedSkpKode = found.kode || '';
                    const qty = (found.target_skp && found.target_skp > 0) ? found.target_skp : 1;
                    $wire.set('addKuantitas', qty, false);
                } else {
                    this.selectedSkpUraian = '';
                    this.selectedSkpSatuan = 'Dokumen';
                    this.selectedSkpAk = '0.0000';
                    this.selectedSkpKode = '';
                    $wire.set('addKuantitas', 1, false);
                }
            },
            openTambahModal() {
                this.selectedSkpId = '';
                this.onSelectSkpOption('');
                this.tambahOpen = true;
            },
            openEdit(item) {
                this.editItem = {
                    ...item,
                    target_kuantitas: parseFloat(item.target_kuantitas) || 1
                };
                this.editOpen = true;
            },
            matchesTarget(uraian, kode, satuan, jenis, status) {
                const q = this.searchQuery.toLowerCase().trim();
                const matchText = !q || (uraian && uraian.toLowerCase().includes(q)) || (kode && kode.toLowerCase().includes(q)) || (satuan && satuan.toLowerCase().includes(q));
                const matchJenis = !this.jenisFilter || (jenis && jenis.toLowerCase() === this.jenisFilter.toLowerCase());
                const matchStatus = !this.statusFilter || (status && status.toLowerCase() === this.statusFilter.toLowerCase());
                return matchText && matchJenis && matchStatus;
            },
            resetTargetFilters() {
                this.searchQuery = '';
                this.jenisFilter = '';
                this.statusFilter = '';
            },
            syncRefreshedPayload(detail) {
                const payload = Array.isArray(detail) ? detail[0] : detail;
                if (!payload) return;
                this.skpOptions = payload.skpOptions || [];
                this.teamActivityTeams = payload.teams || [];
                this.teamActivityGroups = payload.groups || [];
                this.ownTargetsMap = payload.ownMap || {};
            }
         }"
         @ckp-target-refreshed.window="syncRefreshedPayload($event.detail)"
         @close-target-modals.window="tambahOpen = false; editOpen = false;">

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

        @if($errorMessage)
        <div class="flex items-center justify-between p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm shadow-sm">
            <div class="flex items-center gap-2.5 font-medium">
                <span>{{ $errorMessage }}</span>
            </div>
            <button type="button" wire:click="$set('errorMessage', null)" class="text-red-600 hover:text-red-900 font-bold">&times;</button>
        </div>
        @endif

        <!-- Page Header & Filters (Reaktif Livewire) -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Penetapan Target Kegiatan (CKP-T)</h1>
                <p class="text-xs sm:text-sm text-slate-500">Daftar target kegiatan pegawai yang direncanakan untuk bulan berjalan</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if(auth()->user()->isAdmin() || auth()->user()->isKepala())
                <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                    <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                        </svg>
                        <span>Kategori:</span>
                    </div>
                    <select wire:model.live="filterPegawai" class="py-1.5 pl-3 pr-8 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors">
                        <option value="kasi">Ketua Tim</option>
                        <option value="staf">Anggota Tim</option>
                        <option value="semua">Seluruh Pegawai</option>
                    </select>
                </div>
                @endif

                @if(isset($allUsers) && $allUsers->isNotEmpty())
                <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                    <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        <span>Pegawai:</span>
                    </div>
                    <select wire:model.live="userId" class="py-1.5 pl-3 pr-8 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors max-w-[240px] truncate">
                        @foreach($allUsers as $u)
                            <option value="{{ $u->id }}">
                                {{ $u->name }}{{ $u->id === auth()->id() ? ' (Saya)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                    <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        <span>Periode:</span>
                    </div>
                    <select wire:model.live="bulan" class="py-1.5 pl-3 pr-7 text-xs font-bold text-slate-800 bg-white border-0 border-r border-slate-200 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors">
                        @foreach($bulanNames as $num => $nama)
                            <option value="{{ $num }}">{{ $nama }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="tahun" class="py-1.5 pl-3 pr-7 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors">
                        @foreach(\App\Models\CkpTarget::getAvailableYears() as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Status Banner -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                    <span class="text-xs text-slate-500">Pegawai:</span>
                    <span class="text-xs font-bold text-slate-900">{{ $targetUser->name }}</span>
                    <span class="text-[11px] px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-medium">
                        {{ $targetUser->pegawai?->jabatan ?: $targetUser->role_label }}
                    </span>
                </div>
                <span class="text-slate-300 hidden sm:inline">&bull;</span>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-medium text-slate-500">Status Target:</span>
                    @if($penilaian->status_target === 'disetujui')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Disetujui / Ditetapkan
                        </span>
                    @elseif($penilaian->status_target === 'diajukan')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                            <span class="w-2 h-2 rounded-full bg-blue-500"></span> Menunggu Persetujuan
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                            <span class="w-2 h-2 rounded-full bg-slate-400"></span> Draft
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if(auth()->user()->isKasi() && ($hasKasiSubordinates ?? false))
                    @if($targetUser->id !== auth()->id())
                        <button type="button" wire:click="$set('userId', {{ auth()->id() }})"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 text-xs font-semibold transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            <span>Target Saya (Pilih Sumber Tim)</span>
                        </button>
                    @elseif(isset($allUsers) && $allUsers->where('id', '!=', auth()->id())->isNotEmpty())
                        @php $firstMember = $allUsers->first(fn($u) => $u->id !== auth()->id()); @endphp
                        <button type="button" wire:click="$set('userId', {{ $firstMember->id }})"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-all">
                            <span>Lihat Target Anggota</span>
                        </button>
                    @endif
                @endif

                @if($canManage)
                    <button type="button" @click="openTambahModal()"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <span>Tambah Target Kegiatan</span>
                    </button>
                @endif

                @if($targets->isNotEmpty() && $canManage && (($isStafOwner && $targets->where('status', '!=', 'disetujui')->isNotEmpty()) || (!$isStafOwner && $penilaian->status_target !== 'disetujui')))
                    <button type="button"
                            wire:click="ajukanTargets"
                            wire:confirm="{{ $isStafOwner ? 'Ajukan target kegiatan bulan ini ke Ketua Tim untuk disetujui?' : 'Apakah Anda yakin ingin menetapkan target CKP bulan ini?' }}"
                            wire:loading.attr="disabled"
                            wire:target="ajukanTargets"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm transition-all disabled:opacity-60">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>{{ $isStafOwner ? 'Ajukan Target ke Ketua Tim' : 'Tetapkan Target' }}</span>
                    </button>
                @endif

                @if($targets->isNotEmpty() && $canResetBulan)
                    <button type="button"
                            wire:click="resetBulan"
                            wire:confirm="Apakah Anda yakin ingin MENGHAPUS SELURUH TARGET & CKP bulan {{ $bulanNames[$bulan] }} {{ $tahun }} untuk {{ $targetUser->name }}?\n\nSeluruh nilai capaian, persetujuan, dan notifikasi pengajuan bulan ini akan ikut terhapus."
                            wire:loading.attr="disabled"
                            wire:target="resetBulan"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold shadow-xs transition-all disabled:opacity-60">
                        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        <span>Hapus Seluruh CKP</span>
                    </button>
                @endif

                <a href="{{ route('ckp.cetak.target', ['user' => $targetUser->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                   target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-all">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    <span>Cetak CKP-T</span>
                </a>
            </div>
        </div>

        <!-- Table Target -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden relative">
            <div wire:loading.flex wire:target="filterPegawai,userId,bulan,tahun,saveTarget,deleteTarget,ajukanTargets,resetBulan"
                 class="absolute inset-0 bg-white/60 backdrop-blur-[1px] z-10 items-center justify-center">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 shadow-md text-xs font-bold text-blue-700">
                    <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                    <span>Memuat data target...</span>
                </div>
            </div>

            <!-- Filter & Search Toolbar -->
            <div class="p-3.5 sm:p-4 bg-slate-50/80 border-b border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex flex-1 flex-wrap items-center gap-2">
                    <div class="relative flex-1 min-w-[200px] max-w-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <input type="text"
                               x-model="searchQuery"
                               placeholder="Cari uraian kegiatan, kode butir, satuan..."
                               class="w-full pl-9 pr-8 py-2 rounded-xl bg-white border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all shadow-sm">
                        <button type="button"
                                x-show="searchQuery"
                                @click="searchQuery = ''"
                                class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                        </button>
                    </div>

                    <select x-model="jenisFilter"
                            class="py-2 px-3 rounded-xl bg-white border border-slate-200 text-xs font-medium text-slate-700 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Jenis</option>
                        <option value="utama">Utama</option>
                        <option value="tambahan">Tambahan</option>
                    </select>

                    <select x-model="statusFilter"
                            class="py-2 px-3 rounded-xl bg-white border border-slate-200 text-xs font-medium text-slate-700 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Status</option>
                        <option value="disetujui">Disetujui</option>
                        <option value="diajukan">Diajukan</option>
                        <option value="draft">Draft</option>
                    </select>

                    <button type="button"
                            x-show="searchQuery || jenisFilter || statusFilter"
                            @click="resetTargetFilters()"
                            class="inline-flex items-center gap-1 py-2 px-3 rounded-xl bg-slate-200/80 hover:bg-slate-300 text-slate-700 text-xs font-semibold transition-colors shadow-sm"
                            x-cloak>
                        <span>Reset</span>
                    </button>
                </div>

                <div class="text-[11px] font-medium text-slate-500 shrink-0">
                    Total: <strong class="text-slate-800">{{ $targets->count() }}</strong> Kegiatan
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                            <th class="py-3 px-3 text-center w-10">No</th>
                            <th class="py-3 px-3.5 min-w-[280px]">Uraian Kegiatan Tugas Jabatan</th>
                            <th class="py-3 px-3 text-center">Satuan</th>
                            <th class="py-3 px-3 text-center">Target Kuantitas</th>
                            <th class="py-3 px-3 text-center">Angka Kredit</th>
                            <th class="py-3 px-3 text-center">Kode Butir</th>
                            <th class="py-3 px-3 text-center">Jenis</th>
                            <th class="py-3 px-3 text-center">Status</th>
                            <th class="py-3 px-3.5 text-center min-w-[100px]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($targets as $index => $t)
                        <tr wire:key="target-row-{{ $t->id }}"
                            class="hover:bg-slate-50/70 transition-colors"
                            x-show="matchesTarget('{{ addslashes($t->uraian_kegiatan) }}', '{{ addslashes($t->kode_butir ?? '') }}', '{{ addslashes($t->satuan) }}', '{{ $t->jenis }}', '{{ $t->status }}')">
                            <td class="py-3 px-3 text-center font-bold text-slate-500">{{ $index + 1 }}</td>
                            <td class="py-3 px-3.5">
                                <span class="font-bold text-slate-800 block">{{ $t->uraian_kegiatan }}</span>
                                @if($t->timKerja)
                                <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                    Tim: {{ $t->timKerja->singkatan ?: $t->timKerja->nama_tim }}
                                </span>
                                @endif
                                @if($t->keterangan)
                                <span class="text-[10px] text-slate-400 block mt-0.5">Ket: {{ $t->keterangan }}</span>
                                @endif
                                @php $teamSummary = $t->getTeamProgressSummary(); @endphp
                                @if($teamSummary['is_linked'])
                                <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                                    @if(!empty($teamSummary['rule_labels']))
                                        Tertaut Tim: {{ implode(', ', $teamSummary['rule_labels']) }} ({{ $teamSummary['count'] }} Anggota)
                                    @else
                                        Tertaut: {{ $teamSummary['count'] }} Target Tim
                                    @endif
                                </span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center text-slate-600">{{ $t->satuan }}</td>
                            <td class="py-3 px-3 text-center font-bold text-slate-900">
                                <span>{{ number_format($t->target_kuantitas, 0) }}</span>
                                @if($teamSummary['is_linked'])
                                    <span class="block text-[9px] font-semibold text-indigo-600">Otomatis Tim</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center font-bold text-blue-600">{{ number_format($t->angka_kredit, 4) }}</td>
                            <td class="py-3 px-3 text-center font-mono text-slate-500">{{ $t->kode_butir ?: '-' }}</td>
                            <td class="py-3 px-3 text-center">
                                <span class="capitalize text-slate-600">{{ $t->jenis }}</span>
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($t->status === 'disetujui')
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Disetujui</span>
                                @elseif($t->status === 'diajukan')
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">Diajukan</span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">Draft</span>
                                @endif
                            </td>
                            <td class="py-3 px-3.5 text-center">
                                @php
                                    $linkedRuleCount = $t->teamLinkRules->count();
                                    $linkedLegacyCount = $t->linkedMemberTargets->count();
                                    $hasAnyLink = $linkedRuleCount > 0 || $linkedLegacyCount > 0;
                                @endphp
                                <div class="inline-flex flex-wrap items-center justify-center gap-1">
                                    @if($isViewingOwnKasiTargets && $penilaian->status_realisasi !== 'disetujui')
                                    <button type="button"
                                            @click="openLinkTimModal({{ $t->id }})"
                                            class="px-2 py-1 rounded bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-semibold text-[11px]">
                                        {{ $hasAnyLink ? 'Ubah Kegiatan Tim' : 'Pilih Target Tim' }}
                                    </button>
                                    @endif
                                    @if($canManage && !($isStafOwner && $t->status === 'disetujui'))
                                    <button type="button" @click="openEdit({{ json_encode($t) }})" class="px-2 py-1 rounded bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-[11px]">
                                        Edit
                                    </button>
                                    <button type="button"
                                            wire:click="deleteTarget({{ $t->id }})"
                                            wire:confirm="Hapus kegiatan ini?"
                                            wire:loading.attr="disabled"
                                            class="px-2 py-1 rounded bg-red-50 hover:bg-red-100 text-red-700 font-semibold text-[11px]">
                                        Hapus
                                    </button>
                                    @elseif(!$isViewingOwnKasiTargets)
                                    <span class="text-[11px] text-slate-400 italic">Terkunci</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-400">
                                <p class="text-sm mb-3">Belum ada target kegiatan untuk <strong>{{ $targetUser->name }}</strong> pada bulan {{ $bulanNames[$bulan] }} {{ $tahun }}.</p>
                                @if($canManage)
                                <button type="button" @click="openTambahModal()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-sm transition-all">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                    <span>Tambah Kegiatan Sekarang</span>
                                </button>
                                @endif
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($targets->isNotEmpty())
                    <tfoot>
                        <tr class="bg-slate-50 font-bold border-t border-slate-200 text-slate-800">
                            <td colspan="4" class="py-3 px-3.5 text-right uppercase">Total Angka Kredit (AK):</td>
                            <td class="py-3 px-3 text-center text-blue-700 font-extrabold text-sm">{{ number_format($totalAk, 4) }}</td>
                            <td colspan="4"></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <!-- MODAL TAMBAH TARGET (Livewire Action) -->
        <div x-show="tambahOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" x-cloak>
            <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Tambah Target Kegiatan CKP-T</h3>
                        <p class="text-[11px] text-slate-500">Target untuk: <strong class="text-blue-700">{{ $targetUser->name }}</strong> &bull; Bulan {{ $bulanNames[$bulan] }} {{ $tahun }}</p>
                    </div>
                    <button type="button" @click="tambahOpen = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
                </div>

                <form wire:submit="saveTarget" class="space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Pilih Kegiatan dari SKP Tahun {{ $tahun }} *</label>
                        @if(($skpOptions ?? collect())->isEmpty())
                            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs space-y-1.5">
                                <p>Belum ada kegiatan SKP tahun {{ $tahun }} untuk pegawai ini. Silakan buat atau lengkapi SKP terlebih dahulu di menu SKP.</p>
                                @if(!auth()->user()->isStaf())
                                    <a href="{{ route('skp.index', ['user_id' => $targetUser->id, 'tahun' => $tahun]) }}" wire:navigate class="inline-flex items-center font-bold text-blue-700 hover:underline">
                                        Buka Halaman SKP &rarr;
                                    </a>
                                @endif
                            </div>
                        @else
                            <select x-model="selectedSkpId" @change="onSelectSkpOption($event.target.value)" required
                                    class="w-full rounded-xl border border-slate-300 text-xs py-2.5 px-3 bg-white focus:ring-2 focus:ring-blue-500">
                                <option value="">-- Pilih Kegiatan dari SKP --</option>
                                @foreach($skpOptions as $skpOpt)
                                    <option value="{{ $skpOpt->id }}">
                                        {{ $skpOpt->timKerja ? '[' . ($skpOpt->timKerja->singkatan ?: $skpOpt->timKerja->nama_tim) . '] ' : '' }}{{ $skpOpt->kegiatan_tugas_jabatan }} ({{ $skpOpt->satuan_kuantitas ?: 'Dokumen' }} | Target SKP: {{ number_format($skpOpt->target_kuantitas, 0) }})
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Uraian Kegiatan Tugas Jabatan (Dari SKP)</label>
                        <textarea x-model="selectedSkpUraian" readonly tabindex="-1" rows="2"
                                  class="w-full rounded-xl border border-slate-200 bg-slate-100 text-slate-600 text-xs py-2 px-3 cursor-not-allowed select-none"
                                  placeholder="Otomatis terisi sesuai pilihan kegiatan SKP..."></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Target Kuantitas *</label>
                            <input type="number" wire:model="addKuantitas" required step="any" min="0.01"
                                   class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-blue-500 font-bold">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1 flex items-center justify-between">
                                <span>Satuan *</span>
                                <span class="text-[10px] text-slate-400 font-normal">Terkunci</span>
                            </label>
                            <input type="text" x-model="selectedSkpSatuan" readonly tabindex="-1"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-100 text-slate-600 text-xs py-2 px-3 cursor-not-allowed select-none font-semibold">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Angka Kredit (AK)</label>
                            <input type="text" x-model="selectedSkpAk" readonly tabindex="-1"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-100 text-slate-600 text-xs py-2 px-3 cursor-not-allowed select-none font-semibold">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Kode Butir</label>
                            <input type="text" x-model="selectedSkpKode" readonly tabindex="-1"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-100 text-slate-600 text-xs py-2 px-3 cursor-not-allowed select-none font-semibold">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Jenis Kegiatan</label>
                            <select wire:model="addJenis" required class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 bg-white focus:ring-2 focus:ring-blue-500">
                                <option value="utama">Utama</option>
                                <option value="tambahan">Tambahan</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Keterangan (Opsional)</label>
                        <input type="text" wire:model="addKeterangan" placeholder="Catatan tambahan"
                               class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="tambahOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveTarget"
                                class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveTarget">Simpan Target</span>
                            <span wire:loading wire:target="saveTarget">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL EDIT TARGET (Tetap Kompatibel Penuh) -->
        <div x-show="editOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" x-cloak>
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-sm font-bold text-slate-900">Edit Target Kegiatan</h3>
                    <button type="button" @click="editOpen = false" class="text-slate-400 hover:text-slate-600 font-bold">&times;</button>
                </div>

                <form :action="'{{ url('/ckp/target') }}/' + editItem.id" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Uraian Kegiatan</label>
                        @if(auth()->user()->isStaf())
                            <textarea name="uraian_kegiatan" x-model="editItem.uraian_kegiatan" readonly tabindex="-1" rows="2" class="w-full px-3 py-2 rounded-xl bg-slate-100 border border-slate-200 text-xs text-slate-600 cursor-not-allowed select-none"></textarea>
                        @else
                            <textarea name="uraian_kegiatan" x-model="editItem.uraian_kegiatan" required rows="2" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white"></textarea>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan</label>
                            <input type="text" name="satuan" x-model="editItem.satuan" readonly required tabindex="-1" class="w-full px-3 py-2 rounded-xl bg-slate-100 border border-slate-200 text-xs text-slate-600 font-semibold cursor-not-allowed select-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Target Kuantitas</label>
                            <input type="number" name="target_kuantitas" x-model="editItem.target_kuantitas" required step="any" min="0.01" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white font-bold">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Angka Kredit</label>
                            <input type="number" name="angka_kredit" x-model="editItem.angka_kredit" readonly tabindex="-1" step="0.0001" min="0" class="w-full px-3 py-2 rounded-xl bg-slate-100 border border-slate-200 text-xs text-slate-600 font-semibold cursor-not-allowed select-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Butir</label>
                            <input type="text" name="kode_butir" x-model="editItem.kode_butir" readonly tabindex="-1" class="w-full px-3 py-2 rounded-xl bg-slate-100 border border-slate-200 text-xs text-slate-600 font-semibold cursor-not-allowed select-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kegiatan</label>
                            <select name="jenis" x-model="editItem.jenis" required class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                                <option value="utama">Utama</option>
                                <option value="tambahan">Tambahan</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan</label>
                        <input type="text" name="keterangan" x-model="editItem.keterangan" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                        <button type="button" @click="editOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold">Update Target</button>
                    </div>
                </form>
            </div>
        </div>

        @if($isViewingOwnKasiTargets)
            @include('ckp.partials.link_tim_modal', ['redirectTo' => 'target'])
        @endif
    </div>
</div>

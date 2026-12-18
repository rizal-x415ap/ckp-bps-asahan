<div>
<script>
    window.__skpMasterInit = @json($masterKegiatans);
</script>
@include('partials.master_kegiatan_picker_js')

<div class="space-y-6" 
     x-data="{
        modalTambah: false,
        modalEdit: false,
        modalReject: false,
        editItem: {
            id: null,
            kegiatan_tugas_jabatan: '',
            kode_kegiatan: '',
            angka_kredit: 0,
            target_kuantitas: 1,
            satuan_kuantitas: '',
            target_kualitas: 100,
            target_waktu: 12,
            satuan_waktu: 'Bulan',
            target_biaya: 0
        },
        masterKegiatans: window.__skpMasterInit || [],
        masterInitialList: window.__skpMasterInit || [],
        masterTotalCount: {{ (int) ($totalMasterKegiatan ?? 0) }},
        masterLoading: false,
        masterSearchTimer: null,
        masterAbortController: null,
        masterSearch: '',
        masterSearchOpen: false,
        selectedMaster: null,
        init() {
            this.$watch('modalTambah', (val) => {
                if (val) {
                    this.masterSearch = '';
                    this.masterKegiatans = this.masterInitialList;
                    this.masterLoading = false;
                    this.masterSearchOpen = false;
                }
            });
        },
        selectMasterKegiatan(keg) {
            if (keg) {
                this.selectedMaster = keg;
                this.$refs.uraianInput.value = keg.nama_kegiatan;
                this.$refs.satuanInput.value = keg.satuan || 'Dokumen';
                this.$refs.akInput.value = parseFloat(keg.angka_kredit_jenjang || 0).toFixed(4);
                this.$refs.kodeInput.value = keg.kode_kegiatan || '';
                this.$refs.masterIdInput.value = keg.id || '';
            } else {
                this.selectedMaster = null;
                this.$refs.uraianInput.value = '';
                this.$refs.satuanInput.value = 'Dokumen';
                this.$refs.akInput.value = '0.0000';
                this.$refs.kodeInput.value = '';
                this.$refs.masterIdInput.value = '';
            }
            this.masterSearchOpen = false;
        },
        onMasterSearchInput() {
            clearTimeout(this.masterSearchTimer);
            const q = (this.masterSearch || '').trim();
            if (!q) {
                if (this.masterAbortController) this.masterAbortController.abort();
                this.masterKegiatans = this.masterInitialList;
                this.masterLoading = false;
                return;
            }
            this.masterLoading = true;
            this.masterSearchTimer = setTimeout(() => this.searchMasterRemote(q), 250);
        },
        async searchMasterRemote(q) {
            if (this.masterAbortController) this.masterAbortController.abort();
            const controller = new AbortController();
            this.masterAbortController = controller;
            try {
                const data = await window.fetchMasterKegiatanList({
                    url: '{{ route('master.kegiatan.search') }}',
                    q,
                    userId: '{{ $targetUser->id }}',
                    tahun: '{{ $tahun }}',
                    context: 'skp',
                    limit: 30,
                    signal: controller.signal
                });
                this.masterKegiatans = data.items || [];
            } catch (err) {
                if (err.name !== 'AbortError') {
                    console.error(err);
                }
            } finally {
                if (this.masterAbortController === controller) {
                    this.masterLoading = false;
                }
            }
        },
        get filteredMasterKegiatans() {
            return this.masterKegiatans;
        },
        openEditModal(item) {
            this.editItem = { ...item };
            this.modalEdit = true;
        },
        syncSkpMasterList(detail) {
            if (!detail) return;
            const d = Array.isArray(detail) ? detail[0] : detail;
            if (d && d.masterKegiatans) {
                this.masterKegiatans = d.masterKegiatans;
                this.selectedMaster = null;
                this.masterSearch = '';
            }
        }
     }" @skp-refreshed.window="syncSkpMasterList($event.detail)">

    @if($flashMessage)
    <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-medium text-emerald-800 flex items-center justify-between gap-3 print:hidden">
        <span>{{ $flashMessage }}</span>
        <button type="button" wire:click="$set('flashMessage', null)" class="text-emerald-600 hover:text-emerald-900 font-bold">&times;</button>
    </div>
    @endif
    @if($errorMessage)
    <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-medium text-rose-800 flex items-center justify-between gap-3 print:hidden">
        <span>{{ $errorMessage }}</span>
        <button type="button" wire:click="$set('errorMessage', null)" class="text-rose-600 hover:text-rose-900 font-bold">&times;</button>
    </div>
    @endif

    <!-- Header & Filter (Disembunyikan saat Cetak) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 print:hidden">
        <div>
            <h2 class="text-lg font-bold text-slate-800">Sasaran Kinerja Pegawai (SKP Tahunan {{ $tahun }})</h2>
            <p class="text-xs text-slate-500">Rencana target kegiatan tugas jabatan tahunan sesuai tupoksi BPS Asahan</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                @if(auth()->user()->isAdmin() || auth()->user()->isKepala())
                <!-- Filter Kategori Pegawai / Kasi -->
                <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                    <label for="filter_pegawai" class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                        </svg>
                        <span>Kategori:</span>
                    </label>
                    <select wire:model.live="filterPegawai" id="filter_pegawai"
                            class="py-1.5 pl-3 pr-8 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors">
                        <option value="kasi" {{ ($filterPegawai ?? '') === 'kasi' ? 'selected' : '' }}>Ketua Tim</option>
                        <option value="staf" {{ ($filterPegawai ?? '') === 'staf' ? 'selected' : '' }}>Anggota Tim</option>
                        <option value="semua" {{ ($filterPegawai ?? '') === 'semua' ? 'selected' : '' }}>Seluruh Pegawai</option>
                    </select>
                </div>
                @endif

                @if(auth()->user()->isAdmin() || auth()->user()->isKepala() || auth()->user()->isKasi())
                <!-- Pemilih Pegawai -->
                <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                    <label for="user_id" class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        <span>Pegawai:</span>
                        @if(isset($pendingUserIds) && count($pendingUserIds) > 0)
                            <span class="inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-extrabold rounded-full bg-amber-500 text-white animate-pulse" title="{{ count($pendingUserIds) }} pegawai memerlukan persetujuan">
                                {{ count($pendingUserIds) }}
                            </span>
                        @endif
                    </label>
                    <select wire:model.live="userId" id="user_id"
                            class="py-1.5 pl-3 pr-8 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors max-w-[280px] sm:max-w-[340px]">
                        @foreach($allUsers as $u)
                            @php
                                $isPending = isset($pendingUserIds) && in_array($u->id, $pendingUserIds);
                                $isSelf = ($u->id === auth()->id());
                            @endphp
                            <option value="{{ $u->id }}" {{ $targetUser->id == $u->id ? 'selected' : '' }}
                                    @if($isPending) style="font-weight: bold; color: #b45309; background-color: #fef3c7;" @endif>
                                {{ $isPending ? 'ðŸ”” [Perlu Persetujuan] ' : '' }}{{ $u->nama_lengkap }}{{ $isSelf ? ' (Saya)' : '' }}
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
                            <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if(!$hideDataForSupervisor)
            <a href="{{ route('skp.cetak', [$targetUser->id, $tahun]) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold shadow-xs transition-colors" title="Buka lembar cetak SKP rapi">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                <span>Cetak SKP</span>
            </a>
            @endif

            @if($canAdd)
            <button @click="modalTambah = true; selectedMaster = null; masterSearch = ''" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>Tambah Target SKP</span>
            </button>
            @endif
        </div>
    </div>

    <!-- Judul Khusus Cetak (Hanya Muncul di Printer) -->
    <div class="hidden print:block text-center mb-6">
        <h1 class="text-base font-bold text-slate-900 uppercase tracking-wider">SASARAN KINERJA PEGAWAI (SKP)</h1>
        <p class="text-xs text-slate-700">BADAN PUSAT STATISTIK KABUPATEN ASAHAN</p>
        <p class="text-xs text-slate-700 font-semibold">Jangka Waktu Penilaian: 1 Januari {{ $tahun }} s.d. 31 Desember {{ $tahun }}</p>
    </div>

    <!-- User Header Info (Tampilan Layar & Cetak) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 text-xs print:border-slate-300 print:shadow-none print:p-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <div class="flex"><span class="w-32 text-slate-500 font-medium print:text-black">Nama Pegawai</span><span class="font-bold text-slate-900 ml-1">: {{ $targetUser->nama_lengkap }}</span></div>
                <div class="flex"><span class="w-32 text-slate-500 font-medium print:text-black">NIP</span><span class="font-semibold text-slate-800 ml-1">: {{ $targetUser->nipbaru ?: '-' }}</span></div>
                <div class="flex"><span class="w-32 text-slate-500 font-medium print:text-black">Pangkat / Golongan</span><span class="font-semibold text-slate-800 ml-1">: {{ $targetUser->golongan ? $targetUser->golongan->nama_golongan . ' (' . $targetUser->golongan->pangkat . ')' : '-' }}</span></div>
            </div>
            <div class="space-y-1.5">
                <div class="flex"><span class="w-32 text-slate-500 font-medium print:text-black">Jabatan</span><span class="font-semibold text-slate-800 ml-1">: {{ $targetUser->jabatan ?: $targetUser->role_label }}</span></div>
                <div class="flex"><span class="w-32 text-slate-500 font-medium print:text-black">Jenjang Fungsional</span><span class="font-semibold text-slate-800 ml-1">: {{ $targetUser->jabatanFungsional?->nama_jabatan ?: 'Umum / Struktural' }}</span></div>
                <div class="flex"><span class="w-32 text-slate-500 font-medium print:text-black">Unit Kerja</span><span class="font-semibold text-slate-800 ml-1">: BPS Kabupaten Asahan (1207)</span></div>
            </div>
        </div>
    </div>

    <!-- Status & Approval Banner (Hanya Layar, Sembunyi Saat Cetak) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4 print:hidden flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="text-xs font-semibold text-slate-500">Status SKP {{ $tahun }}:</span>
            @if($skpStatus === 'disetujui')
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                    <span>Disetujui {{ $approver ? 'oleh ' . $approver->nama_lengkap : 'Atasan Penilai' }} {{ $approvedAt ? '(' . $approvedAt->format('d M Y') . ')' : '' }}</span>
                </span>
            @elseif($skpStatus === 'diajukan')
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 border border-blue-200">
                    <span class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></span>
                    <span>Menunggu Persetujuan Atasan</span>
                </span>
            @elseif($skpStatus === 'ditolak')
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    <span>Perlu Revisi</span>
                </span>
            @elseif($skpStatus === 'belum_ada')
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-500 border border-slate-200">
                    <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                    <span>Belum Ada Target</span>
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    <span>Draft (Belum Diajukan)</span>
                </span>
            @endif

            @if($catatanApproval && $skpStatus !== 'disetujui')
                <div class="text-xs text-rose-600 bg-rose-50 px-2.5 py-1 rounded-lg border border-rose-200/60">
                    <strong>Catatan Revisi:</strong> {{ $catatanApproval }}
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Tombol Ajukan SKP (Hanya untuk Ketua Tim / Pemilik SKP non-Anggota jika masih draft/ditolak) -->
            @if(!auth()->user()->isStaf() && auth()->id() === $targetUser->id && ($skpStatus === 'draft' || $skpStatus === 'ditolak') && $skps->isNotEmpty())
                <button type="button" wire:click="ajukan" wire:confirm="Ajukan target SKP tahun {{ $tahun }} ke Atasan Penilai?" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition-colors">
                    <svg wire:loading.remove wire:target="ajukan" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                    <svg wire:loading wire:target="ajukan" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                    <span wire:loading.remove wire:target="ajukan">Ajukan SKP ke Atasan</span>
                    <span wire:loading wire:target="ajukan">Mengajukan...</span>
                </button>
            @endif

            <!-- Fitur Approve SKP (Untuk Atasan: Kepala BPS & Kasi) -->
            @if($canApprove)
                @if($skpStatus !== 'disetujui')
                    <!-- Tombol Approve SKP -->
                    <button type="button" wire:click="approve" wire:confirm="Setujui seluruh Sasaran Kinerja Pegawai (SKP) {{ $targetUser->nama_lengkap }} untuk tahun {{ $tahun }}?" wire:loading.attr="disabled"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition-colors">
                        <svg wire:loading.remove wire:target="approve" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        <svg wire:loading wire:target="approve" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                        <span wire:loading.remove wire:target="approve">Setujui SKP (Approve)</span>
                        <span wire:loading wire:target="approve">Menyetujui...</span>
                    </button>

                    <!-- Tombol Tolak / Revisi SKP -->
                    <button type="button" @click="modalReject = true" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        <span>Kembalikan / Revisi</span>
                    </button>
                @else
                    <!-- Tombol Batalkan Persetujuan SKP -->
                    <button type="button" wire:click="batalApprove" wire:confirm="Batalkan status persetujuan SKP {{ $targetUser->nama_lengkap }} tahun {{ $tahun }} agar pegawai dapat memperbaiki data?" wire:loading.attr="disabled"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 text-xs font-semibold transition-colors">
                        <svg wire:loading.remove wire:target="batalApprove" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        <svg wire:loading wire:target="batalApprove" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                        <span wire:loading.remove wire:target="batalApprove">Batalkan Persetujuan</span>
                        <span wire:loading wire:target="batalApprove">Membatalkan...</span>
                    </button>
                @endif
            @endif
        </div>
    </div>

    @if($hideDataForSupervisor)
    <!-- Banner Info: Data Belum Diajukan oleh Pegawai -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-8 sm:p-12 text-center space-y-4 relative overflow-hidden print:hidden">
        <div wire:loading.flex wire:target="filterPegawai,userId,tahun,ajukan,approve,batalApprove,deleteSkp"
             class="absolute inset-0 bg-white/60 backdrop-blur-[1px] z-10 items-center justify-center print:hidden">
            <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 shadow-md text-xs font-bold text-blue-700">
                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                <span>Memuat data SKP...</span>
            </div>
        </div>
        <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-500 border border-amber-200 flex items-center justify-center mx-auto shadow-xs">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
        </div>
        <div class="space-y-1.5">
            <h3 class="text-base font-bold text-slate-800">SKP Belum Diajukan oleh Pegawai</h3>
            <p class="text-xs text-slate-500 max-w-lg mx-auto leading-relaxed">
                Pegawai yang bersangkutan (<strong>{{ $targetUser->nama_lengkap }}</strong>) belum mengajukan Sasaran Kinerja Pegawai (SKP) tahun {{ $tahun }} ke atasan.
                Rincian target SKP hanya akan ditampilkan setelah pegawai mengajukan SKP untuk disetujui.
            </p>
        </div>
        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-slate-100 text-slate-600 text-xs font-medium">
            <span class="w-2 h-2 rounded-full bg-amber-400"></span>
            <span>Status saat ini: {{ $skpStatus === 'draft' ? 'Sedang disusun pegawai (Draft)' : ($skpStatus === 'ditolak' ? 'Perlu revisi pegawai' : 'Belum ada data target') }}</span>
        </div>
    </div>
    @else
    <!-- Table SKP (Sesuai Struktur ckp1207: skp_detil_view) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden relative print:border-slate-400 print:shadow-none"
         x-data="{
             searchQuery: '',
             matchesSkp(kegiatan, kode, satuan) {
                 const q = this.searchQuery.toLowerCase().trim();
                 return !q || (kegiatan && kegiatan.toLowerCase().includes(q)) || (kode && kode.toLowerCase().includes(q)) || (satuan && satuan.toLowerCase().includes(q));
             },
             resetSkpFilters() {
                 this.searchQuery = '';
             }
         }">
        <div wire:loading.flex wire:target="filterPegawai,userId,tahun,ajukan,approve,batalApprove,deleteSkp"
             class="absolute inset-0 bg-white/60 backdrop-blur-[1px] z-10 items-center justify-center print:hidden">
            <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 shadow-md text-xs font-bold text-blue-700">
                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                <span>Memuat data SKP...</span>
            </div>
        </div>

        <!-- Filter & Search Toolbar (Bagian Atas Tabel SKP, Sembunyi Saat Cetak) -->
        <div class="p-3.5 sm:p-4 bg-slate-50/80 border-b border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-3 print:hidden">
            <div class="flex flex-1 flex-wrap items-center gap-2">
                <!-- Search Box -->
                <div class="relative flex-1 min-w-[200px] max-w-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input type="text" 
                           x-model="searchQuery" 
                           placeholder="Cari kegiatan tugas jabatan atau kode..." 
                           class="w-full pl-9 pr-8 py-2 rounded-xl bg-white border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all shadow-sm">
                    <button type="button" 
                            x-show="searchQuery" 
                            @click="searchQuery = ''" 
                            class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                    </button>
                </div>

                <!-- Reset Button -->
                <button type="button" 
                        x-show="searchQuery" 
                        @click="resetSkpFilters()" 
                        class="inline-flex items-center gap-1 py-2 px-3 rounded-xl bg-slate-200/80 hover:bg-slate-300 text-slate-700 text-xs font-semibold transition-colors shadow-sm" 
                        x-cloak>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                    <span>Reset</span>
                </button>
            </div>

            <div class="text-[11px] font-medium text-slate-500 shrink-0">
                Total: <strong class="text-slate-800">{{ $skps->count() }}</strong> Kegiatan SKP
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs print:border print:border-slate-400">
                <thead>
                    <tr class="bg-slate-100/90 border-b border-slate-200 text-slate-700 font-semibold print:bg-slate-200 print:border-b-2 print:border-slate-500">
                        <th rowspan="2" class="py-3 px-3 text-center w-10 border-r border-slate-200 print:border-slate-400">NO</th>
                        <th rowspan="2" class="py-3 px-4 border-r border-slate-200 print:border-slate-400">KEGIATAN TUGAS JABATAN</th>
                        <th rowspan="2" class="py-3 px-3 text-center w-24 border-r border-slate-200 print:border-slate-400">KODE KEGIATAN</th>
                        <th rowspan="2" class="py-3 px-3 text-right w-20 border-r border-slate-200 print:border-slate-400">SATUAN AK</th>
                        <th rowspan="2" class="py-3 px-3 text-right w-20 border-r border-slate-200 print:border-slate-400">TOTAL AK</th>
                        <th colspan="4" class="py-1.5 px-3 text-center border-b border-r border-slate-200 print:border-slate-400">TARGET</th>
                        <th rowspan="2" class="py-3 px-3 text-center w-20 border-r border-slate-200 print:border-slate-400">BIAYA</th>
                        @if($canAdd)
                        <th rowspan="2" class="py-3 px-3 text-center w-24 print:hidden">AKSI</th>
                        @endif
                    </tr>
                    <tr class="bg-slate-100/90 border-b border-slate-200 text-slate-700 font-semibold text-[11px] print:bg-slate-200 print:border-slate-400">
                        <th class="py-1.5 px-2 text-right border-r border-slate-200 print:border-slate-400">KUANTITAS</th>
                        <th class="py-1.5 px-2 text-center border-r border-slate-200 print:border-slate-400">SATUAN</th>
                        <th class="py-1.5 px-2 text-right border-r border-slate-200 print:border-slate-400">MUTU (%)</th>
                        <th class="py-1.5 px-2 text-center border-r border-slate-200 print:border-slate-400">WAKTU</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 print:divide-slate-300">
                    @forelse($skps as $idx => $s)
                    <tr class="hover:bg-slate-50/80 transition-colors"
                        x-show="matchesSkp('{{ addslashes($s->kegiatan_tugas_jabatan) }}', '{{ addslashes($s->kode_kegiatan_display) }}', '{{ addslashes($s->satuan_kuantitas) }}')">
                        <td class="py-3 px-3 text-center text-slate-500 border-r border-slate-100 print:border-slate-300">{{ $idx + 1 }}</td>
                        <td class="py-3 px-4 font-semibold text-slate-800 border-r border-slate-100 print:border-slate-300">
                            <div>{{ $s->kegiatan_tugas_jabatan }}</div>
                            <div class="flex flex-wrap items-center gap-1.5 mt-0.5 print:hidden">
                                @if($s->timKerja)
                                    <span class="inline-flex px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                        Tim: {{ $s->timKerja->singkatan ?: $s->timKerja->nama_tim }}
                                    </span>
                                @endif
                                @if($s->masterKegiatan)
                                    <span class="text-[10px] text-blue-600">ID Master: #{{ $s->master_kegiatan_id }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 px-3 text-center text-slate-600 font-mono text-[11px] border-r border-slate-100 print:border-slate-300">
                            {{ $s->kode_kegiatan_display }}
                        </td>
                        <td class="py-3 px-3 text-right font-medium text-slate-800 border-r border-slate-100 print:border-slate-300">
                            {{ number_format($s->angka_kredit, 3) }}
                        </td>
                        <td class="py-3 px-3 text-right font-bold text-blue-700 border-r border-slate-100 print:border-slate-300 print:text-black">
                            {{ number_format($s->angka_kredit * $s->target_kuantitas, 3) }}
                        </td>
                        <td class="py-3 px-3 text-right font-medium text-slate-800 border-r border-slate-100 print:border-slate-300">
                            {{ number_format($s->target_kuantitas, 0) }}
                        </td>
                        <td class="py-3 px-3 text-center text-slate-600 border-r border-slate-100 print:border-slate-300">
                            {{ $s->satuan_kuantitas }}
                        </td>
                        <td class="py-3 px-3 text-right font-medium text-slate-800 border-r border-slate-100 print:border-slate-300">
                            {{ number_format($s->target_kualitas, 0) }}%
                        </td>
                        <td class="py-3 px-3 text-center text-slate-600 border-r border-slate-100 print:border-slate-300">
                            {{ $s->target_waktu }} {{ $s->satuan_waktu }}
                        </td>
                        <td class="py-3 px-3 text-center text-slate-600 border-r border-slate-100 print:border-slate-300">
                            {{ $s->target_biaya > 0 ? 'Rp ' . number_format($s->target_biaya, 0, ',', '.') : '-' }}
                        </td>
                        @if($canAdd)
                        <td class="py-3 px-3 text-center print:hidden">
                            <div class="inline-flex items-center gap-1">
                                <button type="button" 
                                        @click="openEditModal({
                                            id: {{ $s->id }},
                                            kegiatan_tugas_jabatan: '{{ addslashes($s->kegiatan_tugas_jabatan) }}',
                                            kode_kegiatan: '{{ addslashes($s->kode_kegiatan ?? '') }}',
                                            angka_kredit: {{ (float)$s->angka_kredit }},
                                            target_kuantitas: {{ (float)$s->target_kuantitas }},
                                            satuan_kuantitas: '{{ addslashes($s->satuan_kuantitas) }}',
                                            target_kualitas: {{ (float)$s->target_kualitas }},
                                            target_waktu: {{ (int)$s->target_waktu }},
                                            satuan_waktu: '{{ addslashes($s->satuan_waktu) }}',
                                            target_biaya: {{ (float)$s->target_biaya }}
                                        })" 
                                        class="p-1 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Ubah SKP">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>
                                <button type="button" wire:click="deleteSkp({{ $s->id }})" wire:confirm="Hapus kegiatan SKP ini?" wire:loading.attr="disabled"
                                        class="p-1 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors" title="Hapus SKP">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </div>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $canAdd ? 11 : 10 }}" class="py-12 text-center text-slate-400">
                            <p class="text-sm mb-3">Belum ada target SKP tercatat untuk <strong>{{ $targetUser->nama_lengkap }}</strong> pada tahun {{ $tahun }}.</p>
                            @if($canAdd)
                            <button type="button" @click="modalTambah = true; selectedMaster = null; masterSearch = ''" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-sm transition-all">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                <span>Tambah Target SKP Sekarang</span>
                            </button>
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                <!-- Footer Tabel: Total AK Sesuai ckp1207 -->
                @if($skps->count() > 0)
                <tfoot>
                    <tr class="bg-slate-50 font-bold border-t-2 border-slate-300 text-slate-800 print:bg-white print:border-t-2 print:border-black">
                        <td colspan="4" class="py-3 px-4 text-center border-r border-slate-200 uppercase tracking-wider print:border-slate-400">
                            Jumlah Total Angka Kredit
                        </td>
                        <td class="py-3 px-3 text-right text-blue-700 font-extrabold border-r border-slate-200 print:border-slate-400 print:text-black">
                            {{ number_format($sumAk, 3) }}
                        </td>
                        <td colspan="5" class="py-3 px-3 border-r border-slate-200 print:border-slate-400"></td>
                        @if($canAdd)
                        <td class="py-3 px-3 print:hidden"></td>
                        @endif
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
    @endif

    <!-- Tanda Tangan Pengesahan (Hanya Muncul Saat Dicetak) -->
    <div class="hidden print:grid grid-cols-2 gap-8 mt-10 text-xs">
        <div class="text-center">
            <p class="font-medium text-slate-700">Pejabat Penilai,</p>
            <div class="h-20"></div>
            <p class="font-bold text-slate-900 underline">{{ auth()->user()->isStaf() ? 'Ketua Tim' : 'Kepala BPS Kabupaten Asahan' }}</p>
            <p class="text-slate-600">NIP. .................................................</p>
        </div>
        <div class="text-center">
            <p class="font-medium text-slate-700">Kisaran, 2 Januari {{ $tahun }}</p>
            <p class="font-medium text-slate-700">Pegawai Negeri Sipil Yang Dinilai,</p>
            <div class="h-20"></div>
            <p class="font-bold text-slate-900 underline">{{ $targetUser->nama_lengkap }}</p>
            <p class="text-slate-600">NIP. {{ $targetUser->nipbaru ?: '.................................................' }}</p>
        </div>
    </div>

    <!-- Modal Tambah SKP (Dilengkapi Search & Auto-fill Master Kegiatan Seperti ckp1207) -->
    <div x-show="modalTambah" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Tambah Target Sasaran Kinerja Pegawai (SKP)</h3>
                    <p class="text-[11px] text-slate-500">Target SKP untuk: <strong class="text-blue-700">{{ $targetUser->nama_lengkap }}</strong> &bull; Tahun {{ $tahun }}</p>
                </div>
                <button @click="modalTambah = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
            </div>

            <form method="POST" action="{{ route('skp.store') }}" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="user_id" value="{{ $targetUser->id }}">
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="master_kegiatan_id" x-ref="masterIdInput" value="">

                @if(isset($assignableTeams) && $assignableTeams->count() > 1)
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tim Kerja Pemberi SKP {{ auth()->user()->isKasi() ? '*' : '(Opsional)' }}</label>
                    <select name="tim_kerja_id" {{ auth()->user()->isKasi() ? 'required' : '' }}
                            class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 bg-white focus:ring-2 focus:ring-blue-500">
                        @if(!auth()->user()->isKasi())
                            <option value="">-- Lintas Tim / Umum --</option>
                        @endif
                        @foreach($assignableTeams as $at)
                            <option value="{{ $at->id }}">{{ $at->nama_tim }}{{ $at->singkatan ? ' (' . $at->singkatan . ')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                @elseif(isset($assignableTeams) && $assignableTeams->count() === 1)
                <input type="hidden" name="tim_kerja_id" value="{{ $assignableTeams->first()->id }}">
                <div class="px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between">
                    <span>Tim Kerja Pemberi SKP:</span>
                    <strong>{{ $assignableTeams->first()->nama_tim }}{{ $assignableTeams->first()->singkatan ? ' (' . $assignableTeams->first()->singkatan . ')' : '' }}</strong>
                </div>
                @endif

                <!-- 1. Pilihan Master Kegiatan Searchable -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Pilih dari Master Kegiatan (Otomatis Isi)</label>
                    <div class="relative">
                        <button type="button" 
                                @click="masterSearchOpen = !masterSearchOpen" 
                                class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 hover:bg-white text-left transition-all focus:ring-2 focus:ring-blue-500">
                            <div class="flex items-center gap-2 truncate">
                                <template x-if="selectedMaster">
                                    <span class="font-bold text-blue-700" x-text="selectedMaster.nama_kegiatan"></span>
                                </template>
                                <template x-if="!selectedMaster">
                                    <span class="text-slate-400">-- Klik untuk cari kegiatan dari Master Kegiatan --</span>
                                </template>
                            </div>
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>

                        <!-- Searchable Dropdown Popup -->
                        <div x-show="masterSearchOpen" 
                             @click.outside="masterSearchOpen = false" 
                             class="absolute left-0 right-0 top-full mt-1.5 bg-white rounded-2xl shadow-xl border border-slate-200 z-50 p-2.5 space-y-2 max-h-72 overflow-hidden flex flex-col"
                             x-cloak>
                            <input type="text" 
                                   x-model="masterSearch" 
                                   @input="onMasterSearchInput()"
                                   placeholder="Ketik nama kegiatan / kode..." 
                                   class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white">
                            <div class="px-1 text-[11px] text-slate-400 flex items-center justify-between">
                                <span x-show="masterLoading" class="text-blue-600 font-semibold">Mencari kegiatan...</span>
                                <span x-show="!masterLoading && !(masterSearch || '').trim()" x-text="'Menampilkan ' + filteredMasterKegiatans.length + ' kegiatan awal dari ' + masterTotalCount + ' total. Ketik untuk mencari.'"></span>
                                <span x-show="!masterLoading && (masterSearch || '').trim()" x-text="'Menampilkan ' + filteredMasterKegiatans.length + ' hasil teratas.'"></span>
                            </div>
                            <div class="overflow-y-auto flex-1 divide-y divide-slate-100 max-h-56">
                                <template x-for="keg in filteredMasterKegiatans" :key="keg.uid || ('mk-' + keg.id)">
                                    <button type="button" 
                                            @click="selectMasterKegiatan(keg)" 
                                            class="w-full text-left p-2.5 hover:bg-blue-50/60 rounded-xl transition-colors">
                                        <div class="font-bold text-slate-800" x-text="keg.nama_kegiatan"></div>
                                        <div class="flex items-center gap-3 mt-1 text-[11px] text-slate-500">
                                            <span x-text="'Kode: ' + (keg.kode_kegiatan || '-')"></span>
                                            <span x-text="'Satuan: ' + (keg.satuan || 'Dokumen')"></span>
                                            <span class="font-bold text-blue-600" x-text="'AK Jenjang: ' + parseFloat(keg.angka_kredit_jenjang || 0).toFixed(4)"></span>
                                        </div>
                                    </button>
                                </template>
                                <template x-if="filteredMasterKegiatans.length === 0">
                                    <div class="p-3 text-center text-slate-400 italic">Kegiatan tidak ditemukan.</div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Uraian Kegiatan Tugas Jabatan -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Uraian Kegiatan Tugas Jabatan *</label>
                    <textarea name="kegiatan_tugas_jabatan" x-ref="uraianInput" rows="2" required 
                              class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-blue-500 focus:bg-white" 
                              placeholder="Uraian butir target kegiatan..."></textarea>
                </div>

                <!-- 3. Kode Kegiatan & Angka Kredit Satuan -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 flex items-center justify-between">
                            <span>Kode Butir / Kegiatan:</span>
                            <span class="text-[10px] text-slate-400 font-normal flex items-center gap-0.5">
                                <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                <span>Terkunci</span>
                            </span>
                        </label>
                        <input type="text" name="kode_kegiatan" x-ref="kodeInput" readonly tabindex="-1" placeholder="Otomatis dari Master Kegiatan" 
                               class="w-full rounded-xl border border-slate-200 bg-slate-100 text-xs text-slate-600 font-semibold py-2 px-3 cursor-not-allowed select-none focus:outline-none pointer-events-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 flex items-center justify-between">
                            <span class="flex items-center gap-1">
                                <span>Satuan Angka Kredit (AK)</span>
                                <span class="text-[10px] text-blue-600 font-normal">({{ $targetUser->jabatanFungsional?->nama_jabatan ?: 'Standar' }})</span>
                            </span>
                            <span class="text-[10px] text-slate-400 font-normal flex items-center gap-0.5">
                                <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                <span>Terkunci</span>
                            </span>
                        </label>
                        <input type="number" step="0.0001" name="angka_kredit" x-ref="akInput" value="0.0000" readonly tabindex="-1" 
                               class="w-full rounded-xl border border-slate-200 bg-slate-100 text-xs text-slate-600 font-mono font-semibold py-2 px-3 cursor-not-allowed select-none focus:outline-none pointer-events-none">
                    </div>
                </div>

                <!-- 4. Target Kuantitas & Satuan -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Target Kuantitas (Output) *</label>
                        <input type="number" step="0.01" name="target_kuantitas" value="1" required 
                               class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-blue-500 font-bold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 flex items-center justify-between">
                            <span>Satuan Output *</span>
                            <span class="text-[10px] text-slate-400 font-normal flex items-center gap-0.5">
                                <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                <span>Terkunci</span>
                            </span>
                        </label>
                        <input type="text" name="satuan_kuantitas" x-ref="satuanInput" value="Dokumen" required readonly tabindex="-1" 
                               class="w-full rounded-xl border border-slate-200 bg-slate-100 text-xs text-slate-600 font-semibold py-2 px-3 cursor-not-allowed select-none focus:outline-none pointer-events-none">
                    </div>
                </div>

                <p class="text-[11px] text-slate-400 flex items-center gap-1 -mt-1">
                    <svg class="w-3.5 h-3.5 text-blue-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                    <span>Kode Butir, Satuan AK, dan Satuan Output terkunci otomatis dari pilihan Master Kegiatan (read only).</span>
                </p>

                <!-- 5. Kualitas, Waktu, Biaya -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Target Kualitas / Mutu (%)</label>
                        <input type="number" name="target_kualitas" value="100" min="0" max="100" 
                               class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Target Waktu (Bulan)</label>
                        <div class="flex items-center gap-1.5">
                            <input type="number" name="target_waktu" value="12" min="1" max="12" 
                                   class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-blue-500">
                            <span class="text-xs text-slate-500 font-medium">Bulan</span>
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Biaya (Rp)</label>
                        <input type="number" name="target_biaya" value="0" min="0" 
                               class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="modalTambah = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm">Simpan Target SKP</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Ubah SKP (Sesuai ckp1207: skp_edit_view) -->
    <div x-show="modalEdit" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-sm font-bold text-slate-900">Ubah Sasaran Kinerja Pegawai (SKP)</h3>
                <button @click="modalEdit = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
            </div>

            <form :action="'/skp/' + editItem.id" method="POST" class="space-y-4 text-xs">
                @csrf
                @method('PUT')

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Uraian Kegiatan Tugas Jabatan</label>
                    <textarea name="kegiatan_tugas_jabatan" x-model="editItem.kegiatan_tugas_jabatan" rows="2" required 
                              class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-blue-500"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 flex items-center justify-between">
                            <span>Kode Butir / Kegiatan:</span>
                            <span class="text-[10px] text-slate-400 font-normal flex items-center gap-0.5">
                                <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                <span>Terkunci</span>
                            </span>
                        </label>
                        <input type="text" name="kode_kegiatan" x-model="editItem.kode_kegiatan" readonly tabindex="-1" 
                               class="w-full rounded-xl border border-slate-200 bg-slate-100 text-xs text-slate-600 font-semibold py-2 px-3 cursor-not-allowed select-none focus:outline-none pointer-events-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 flex items-center justify-between">
                            <span>Satuan Angka Kredit (AK)</span>
                            <span class="text-[10px] text-slate-400 font-normal flex items-center gap-0.5">
                                <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                <span>Terkunci</span>
                            </span>
                        </label>
                        <input type="number" step="0.0001" name="angka_kredit" x-model="editItem.angka_kredit" readonly tabindex="-1" 
                               class="w-full rounded-xl border border-slate-200 bg-slate-100 text-xs text-slate-600 font-mono font-semibold py-2 px-3 cursor-not-allowed select-none focus:outline-none pointer-events-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Target Kuantitas</label>
                        <input type="number" step="0.01" name="target_kuantitas" x-model="editItem.target_kuantitas" required 
                               class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-blue-500 font-bold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1 flex items-center justify-between">
                            <span>Satuan Output</span>
                            <span class="text-[10px] text-slate-400 font-normal flex items-center gap-0.5">
                                <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                <span>Terkunci</span>
                            </span>
                        </label>
                        <input type="text" name="satuan_kuantitas" x-model="editItem.satuan_kuantitas" required readonly tabindex="-1" 
                               class="w-full rounded-xl border border-slate-200 bg-slate-100 text-xs text-slate-600 font-semibold py-2 px-3 cursor-not-allowed select-none focus:outline-none pointer-events-none">
                    </div>
                </div>

                <p class="text-[11px] text-slate-400 flex items-center gap-1 -mt-1">
                    <svg class="w-3.5 h-3.5 text-blue-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                    <span>Kode Butir, Satuan AK, dan Satuan Output terkunci sesuai data Master Kegiatan (read only).</span>
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Target Kualitas (%)</label>
                        <input type="number" name="target_kualitas" x-model="editItem.target_kualitas" min="0" max="100" 
                               class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Waktu (Bulan)</label>
                        <input type="number" name="target_waktu" x-model="editItem.target_waktu" min="1" max="12" 
                               class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Biaya (Rp)</label>
                        <input type="number" name="target_biaya" x-model="editItem.target_biaya" min="0" 
                               class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="modalEdit = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Catatan Tolak / Revisi SKP -->
    <div x-show="modalReject" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-sm font-bold text-slate-900">Kembalikan SKP untuk Revisi</h3>
                <button @click="modalReject = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
            </div>
            <form method="POST" action="{{ route('skp.reject') }}" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="user_id" value="{{ $targetUser->id }}">
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Catatan Revisi / Alasan Pengembalian *</label>
                    <textarea name="catatan_approval" rows="3" required placeholder="Tuliskan catatan perbaikan target SKP..." class="w-full rounded-xl border border-slate-300 text-xs py-2 px-3 focus:ring-2 focus:ring-red-500"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="modalReject = false" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">Batal</button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold shadow-sm transition-colors" style="background-color: #dc2626 !important; color: #ffffff !important;">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                        <span>Kirim Catatan & Kembalikan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
</div>
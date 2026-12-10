@extends('layouts.app')

@section('title', 'Penilaian CKP - ' . $user->name)

@section('content')

@php
    $realisasiItemsInit = [];
    foreach ($targets as $t) {
        $akT = (float) $t->angka_kredit;
        if ($akT <= 0 && $t->masterKegiatan) {
            $akT = $t->masterKegiatan->getAngkaKreditForJenjang($user->jabatanFungsional?->kode);
        }
        $realisasiItemsInit[$t->id] = [
            'target_qty' => (float) $t->target_kuantitas,
            'ak_target' => $akT,
            'realisasi_qty' => (float) ($t->realisasi?->realisasi_kuantitas ?? 0),
        ];
    }
    $effectiveStatusTarget = $scopedStatusTarget ?? $penilaian->status_target;
    $effectiveStatusRealisasi = $scopedStatusRealisasi ?? $penilaian->status_realisasi;
@endphp

<script>
    window.__ckpApprovalBebanKerjaRules = @json($bebanKerjaRules ?? []);
</script>

<div class="space-y-6"
     x-data="{
         items: {{ json_encode($realisasiItemsInit) }},
         bebanKerjaRules: window.__ckpApprovalBebanKerjaRules || [],
         rowPersen(id) {
             const it = this.items[id];
             if (!it || it.target_qty <= 0) return '100.0%';
             const pct = (Math.max(0, Number(it.realisasi_qty) || 0) / it.target_qty) * 100;
             return pct.toFixed(1) + '%';
         },
         rowPersenNum(id) {
             const it = this.items[id];
             if (!it || it.target_qty <= 0) return 100;
             return (Math.max(0, Number(it.realisasi_qty) || 0) / it.target_qty) * 100;
         },
         rowAk(id) {
             const it = this.items[id];
             if (!it) return '0.0000';
             const qty = Math.max(0, Number(it.realisasi_qty) || 0);
             const ak = it.target_qty > 0 ? (qty / it.target_qty) * it.ak_target : it.ak_target;
             return ak.toFixed(4);
         },
         totalAkTarget() {
             return Object.values(this.items).reduce((s, it) => s + (Number(it.ak_target) || 0), 0);
         },
         totalAkRealisasi() {
             return Object.values(this.items).reduce((s, it) => {
                 const qty = Math.max(0, Number(it.realisasi_qty) || 0);
                 const ak = it.target_qty > 0 ? (qty / it.target_qty) * it.ak_target : it.ak_target;
                 return s + ak;
             }, 0);
         },
         matchBebanKerjaRule() {
             const ak = Math.max(0, Number(this.totalAkRealisasi()) || 0);
             const rules = this.bebanKerjaRules || [];
             for (const r of rules) {
                 const minOk = (r.batas_bawah === null || r.batas_bawah === undefined) || (ak >= Number(r.batas_bawah));
                 const maxOk = (r.batas_atas === null || r.batas_atas === undefined) || (ak < Number(r.batas_atas));
                 if (minOk && maxOk) return r;
             }
             return rules.length > 0 ? rules[rules.length - 1] : { poin: 10, label: 'Default' };
         },
         poinBebanKerja() {
             const r = this.matchBebanKerjaRule();
             return Number(r.poin || 0).toFixed(2);
         },
         intervalLabelBebanKerja() {
             const r = this.matchBebanKerjaRule();
             return r.label || '-';
         }
     }">

    <!-- Top Breadcrumb & Return -->
    <div class="flex items-center justify-between">
        <a href="{{ route('ckp.approval.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-800">
            &larr; Kembali ke Daftar Pengajuan
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('ckp.cetak.target', [$user->id, $bulan, $tahun]) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                Cetak CKP-T
            </a>
            <a href="{{ route('ckp.cetak.realisasi', [$user->id, $bulan, $tahun]) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                Cetak CKP-R
            </a>
        </div>
    </div>

    <!-- Employee Profile Info Card -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <span class="text-xs font-semibold text-blue-600 uppercase tracking-wider">Pegawai Yang Dinilai:</span>
            <h2 class="text-xl font-bold text-slate-900 mt-1">{{ $user->nama_lengkap }}</h2>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500 mt-1">
                <span>NIP: <strong>{{ $user->nipbaru ?: $user->niplama }}</strong></span>
                <span>Tim Kerja: <strong>{{ $user->tim_kerja_display }}</strong></span>
                <span>Jabatan: <strong>{{ $user->jabatan ?: '-' }}</strong></span>
                <span>Golongan: <strong>{{ $user->golongan?->nama_golongan ?? '-' }}</strong></span>
                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">{{ $user->status_pegawai }}</span>
            </div>
        </div>

        <div class="text-right shrink-0">
            <span class="text-xs font-medium text-slate-400 block">Periode Penilaian</span>
            <span class="text-base font-bold text-slate-900 block">{{ $bulanNames[$bulan] }} {{ $tahun }}</span>
            @if($penilaian->status_realisasi === 'disetujui')
                <span class="text-xs font-bold text-emerald-600 block mt-1">Nilai CKP: {{ number_format($penilaian->capaian_kinerja, 2) }}</span>
            @endif
        </div>
    </div>

    <!-- SECTION 1: PERSETUJUAN TARGET CKP-T -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">1. Evaluasi Target Kinerja (CKP-T)</h3>
                <p class="text-xs text-slate-500">Target tugas jabatan dan tugas tambahan yang direncanakan</p>
            </div>

            <div class="flex items-center gap-2">
                @if($effectiveStatusTarget === 'disetujui')
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                            &check; Target Disetujui {{ $penilaian->tgl_disetujui_target ? '(' . $penilaian->tgl_disetujui_target->format('d/m/Y') . ')' : '' }}
                        </span>
                        @if($effectiveStatusRealisasi !== 'disetujui')
                        <form action="{{ route('ckp.approval.batal-target', [$user->id, $bulan, $tahun]) }}" method="POST" onsubmit="return confirm('Batalkan persetujuan target agar pegawai dapat mengedit atau menambah kegiatan target lagi?')">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1 px-3 py-1 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold shadow-sm transition-colors" title="Buka kunci target agar pegawai bisa menambah kegiatan baru">
                                <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"></path></svg>
                                <span>Buka Kunci Target</span>
                            </button>
                        </form>
                        @endif
                    </div>
                @else
                    <form action="{{ route('ckp.approval.approve-target', [$user->id, $bulan, $tahun]) }}" method="POST" onsubmit="return confirm('Setujui seluruh target CKP-T pegawai ini?')">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-all">
                            Setujui Target CKP-T
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold uppercase text-[11px]">
                        <th class="py-2.5 px-3 text-center w-10">No</th>
                        <th class="py-2.5 px-3.5">Uraian Kegiatan</th>
                        <th class="py-2.5 px-3 text-center">Satuan</th>
                        <th class="py-2.5 px-3 text-center">Target</th>
                        <th class="py-2.5 px-3 text-center">Angka Kredit</th>
                        <th class="py-2.5 px-3 text-center">Kode Butir</th>
                        <th class="py-2.5 px-3 text-center">Jenis</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($targets as $idx => $t)
                    <tr>
                        <td class="py-2.5 px-3 text-center text-slate-500 font-bold">{{ $idx + 1 }}</td>
                        <td class="py-2.5 px-3.5 font-bold text-slate-800">
                            <span>{{ $t->uraian_kegiatan }}</span>
                            @if($t->timKerja)
                                <span class="inline-flex items-center ml-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                    Tim: {{ $t->timKerja->singkatan ?: $t->timKerja->nama_tim }}
                                </span>
                            @endif
                        </td>
                        <td class="py-2.5 px-3 text-center text-slate-600">{{ $t->satuan }}</td>
                        <td class="py-2.5 px-3 text-center font-bold text-slate-900">{{ number_format($t->target_kuantitas, 0) }}</td>
                        <td class="py-2.5 px-3 text-center font-bold text-blue-600">{{ number_format($t->angka_kredit, 4) }}</td>
                        <td class="py-2.5 px-3 text-center font-mono text-slate-500">{{ $t->kode_butir ?: '-' }}</td>
                        <td class="py-2.5 px-3 text-center capitalize text-slate-600">{{ $t->jenis }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="py-6 text-center text-slate-400">Belum ada target diinput.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- SECTION 2: PENILAIAN KUALITAS & APPROVAL REALISASI CKP-R -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">2. Penilaian Kualitas & Persetujuan Realisasi (CKP-R)</h3>
                <p class="text-xs text-slate-500">Ubah nilai realisasi jika diperlukan, berikan nilai kualitas (0 - 100), setujui atau tolak capaian kegiatan pegawai</p>
            </div>
            <div class="shrink-0">
                @if($effectiveStatusRealisasi === 'disetujui')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                        &check; Realisasi Disetujui {{ $penilaian->tgl_disetujui_realisasi ? '(' . $penilaian->tgl_disetujui_realisasi->format('d/m/Y') . ')' : '' }}
                    </span>
                @elseif($effectiveStatusRealisasi === 'ditolak')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800">
                        &times; Realisasi Ditolak / Revisi
                    </span>
                @elseif($effectiveStatusRealisasi === 'diajukan')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                        Menunggu Penilaian Atasan
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                        Draft
                    </span>
                @endif
            </div>
        </div>

        @if($effectiveStatusRealisasi === 'ditolak' && !empty($penilaian->catatan_atasan))
        <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs flex items-start gap-2.5">
            <svg class="w-4 h-4 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <div>
                <span class="font-bold block">Catatan Penolakan Saat Ini:</span>
                <span>{{ $penilaian->catatan_atasan }}</span>
            </div>
        </div>
        @endif

        @if($targets->isEmpty())
        <p class="text-xs text-slate-400 py-6 text-center">Target kegiatan belum tersedia.</p>
        @else
        <form action="{{ route('ckp.approval.approve-realisasi', [$user->id, $bulan, $tahun]) }}" method="POST" class="space-y-4">
            @csrf

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold uppercase text-[11px]">
                            <th class="py-2.5 px-3 text-center w-10">No</th>
                            <th class="py-2.5 px-3.5">Uraian Kegiatan</th>
                            <th class="py-2.5 px-3 text-center">Satuan</th>
                            <th class="py-2.5 px-3 text-center">Target</th>
                            <th class="py-2.5 px-3 text-center w-28">Realisasi</th>
                            <th class="py-2.5 px-3 text-center">% Kuantitas</th>
                            <th class="py-2.5 px-3 text-center w-28">Nilai Kualitas (%)</th>
                            <th class="py-2.5 px-3 text-center">AK Riil</th>
                            <th class="py-2.5 px-3.5">Keterangan Pegawai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($targets as $idx => $t)
                        <tr>
                            <td class="py-2.5 px-3 text-center text-slate-500 font-bold">{{ $idx + 1 }}</td>
                            <td class="py-2.5 px-3.5 font-bold text-slate-800">
                                <span>{{ $t->uraian_kegiatan }}</span>
                                @if($t->timKerja)
                                    <span class="inline-flex items-center ml-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                        Tim: {{ $t->timKerja->singkatan ?: $t->timKerja->nama_tim }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-center text-slate-600">{{ $t->satuan }}</td>
                            <td class="py-2.5 px-3 text-center font-bold text-slate-700">{{ number_format($t->target_kuantitas, 0) }}</td>
                            <td class="py-2 px-2 text-center">
                                <input type="number"
                                       step="0.01"
                                       min="0"
                                       name="realisasi[{{ $t->id }}]"
                                       x-model.number="items[{{ $t->id }}].realisasi_qty"
                                       class="w-24 px-2 py-1 text-center font-bold rounded-lg border border-slate-300 text-xs focus:ring-1 focus:ring-blue-500 bg-white">
                            </td>
                            <td class="py-2.5 px-3 text-center font-bold"
                                :class="rowPersenNum({{ $t->id }}) >= 100 ? 'text-emerald-600' : 'text-amber-600'"
                                x-text="rowPersen({{ $t->id }})">
                                {{ number_format($t->realisasi?->persen_kuantitas ?? 0, 1) }}%
                            </td>
                            <td class="py-2 px-2 text-center">
                                <input type="number" 
                                       step="1" 
                                       min="0" 
                                       max="100" 
                                       name="kualitas[{{ $t->id }}]" 
                                       value="{{ $t->realisasi?->kualitas ?? 100 }}" 
                                       class="w-20 px-2 py-1 text-center font-bold rounded-lg border border-slate-300 text-xs focus:ring-1 focus:ring-blue-500 bg-white">
                            </td>
                            <td class="py-2.5 px-3 text-center font-bold text-blue-600" x-text="rowAk({{ $t->id }})">
                                {{ number_format($t->realisasi?->angka_kredit_riil ?? 0, 4) }}
                            </td>
                            <td class="py-2.5 px-3.5 text-slate-600">{{ $t->realisasi?->keterangan ?: '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-50 font-bold border-t border-slate-200 text-slate-800">
                            <td colspan="7" class="py-2.5 px-3 text-right uppercase text-[11px]">Total AK Realisasi / Target:</td>
                            <td class="py-2.5 px-3 text-center text-blue-700 font-extrabold">
                                <span x-text="totalAkRealisasi().toFixed(4) + ' / ' + totalAkTarget().toFixed(4)">
                                    {{ number_format($totalAkRealisasi, 4) }} / {{ number_format($totalAkTarget, 4) }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3.5 text-xs text-slate-500 font-normal">
                                Poin Beban Kerja (<span x-text="intervalLabelBebanKerja()">{{ $bebanKerjaInfo['label'] ?? '-' }}</span> &bull; {{ $user->jabatanFungsional?->nama_jabatan ?? 'Default' }}): <strong class="text-emerald-700 font-bold" x-text="poinBebanKerja()">{{ number_format($bebanKerjaPoin, 2) }}</strong> / 20.00
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Catatan Evaluasi Atasan -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan / Evaluasi / Keterangan Atasan Penilai</label>
                <textarea name="catatan_atasan" rows="3" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white" placeholder="Contoh: Kinerja baik, seluruh target terselesaikan tepat waktu; atau tuliskan keterangan revisi jika ingin menolak CKP-R...">{{ old('catatan_atasan', $penilaian->catatan_atasan) }}</textarea>
                @if(isset($errors) && $errors->has('catatan_atasan'))
                    <p class="text-[11px] text-red-600 mt-1 font-medium">{{ $errors->first('catatan_atasan') }}</p>
                @endif
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="submit"
                        formaction="{{ route('ckp.approval.reject-realisasi', [$user->id, $bulan, $tahun]) }}"
                        class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shadow-sm transition-all flex items-center gap-2"
                        style="background-color: #dc2626; color: #ffffff;">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Tolak CKP-R</span>
                </button>

                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-md shadow-emerald-600/20 transition-all flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Simpan Nilai & Setujui CKP-R</span>
                </button>
            </div>
        </form>
        @endif
    </div>

    <!-- SECTION 3: INDIKATOR KEPATUHAN PEGAWAI -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">3. Indikator Kepatuhan Pegawai</h3>
                <p class="text-xs text-slate-500">Capaian disiplin dan kepatuhan pegawai (Otomatis disetujui saat CKP-R disetujui)</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('ckp.kepatuhan.index', ['user_id' => $user->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-xs transition-colors">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    <span>Kelola di Menu Kepatuhan</span>
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold uppercase text-[11px]">
                        <th class="py-2.5 px-3 text-center w-10">No</th>
                        <th class="py-2.5 px-3.5">Indikator Kepatuhan</th>
                        <th class="py-2.5 px-3 text-center">Satuan</th>
                        <th class="py-2.5 px-3 text-center">Target</th>
                        <th class="py-2.5 px-3 text-center">Realisasi</th>
                        <th class="py-2.5 px-3 text-center">% Capaian</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($kepatuhans as $idx => $k)
                    @php
                        $persen = $k->target > 0 ? min(100.0, ($k->realisasi / $k->target) * 100) : 100.0;
                    @endphp
                    <tr>
                        <td class="py-2.5 px-3 text-center text-slate-500 font-bold">{{ $idx + 1 }}</td>
                        <td class="py-2.5 px-3.5 font-bold text-slate-800">{{ $k->masterKepatuhan?->ket ?? '-' }}</td>
                        <td class="py-2.5 px-3 text-center text-slate-600">{{ $k->masterKepatuhan?->satuan ?? 'Hari' }}</td>
                        <td class="py-2.5 px-3 text-center font-bold text-slate-700">{{ $k->target }}</td>
                        <td class="py-2.5 px-3 text-center font-bold text-slate-900">{{ $k->realisasi }}</td>
                        <td class="py-2.5 px-3 text-center font-bold {{ $persen >= 100 ? 'text-emerald-600' : 'text-amber-600' }}">
                            {{ number_format($persen, 1) }}%
                        </td>
                        <td class="py-2.5 px-3 text-center">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold 
                                {{ $k->status == '1' ? 'bg-emerald-100 text-emerald-700' : ($k->status == '2' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">
                                {{ $k->status_label }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="py-4 text-center text-slate-400">Belum ada indikator kepatuhan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@endsection

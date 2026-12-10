@extends('layouts.app')

@section('title', 'Master Interval Beban Kerja (AK)')

@section('content')
@php
    $tabRowsPayload = [];
    foreach ($intervalsByJabatan as $key => $collection) {
        $tabRowsPayload[$key] = $collection->map(fn($r) => [
            'batas_bawah' => $r->batas_bawah !== null ? rtrim(rtrim(number_format((float) $r->batas_bawah, 4, '.', ''), '0'), '.') : '',
            'batas_atas' => $r->batas_atas !== null ? rtrim(rtrim(number_format((float) $r->batas_atas, 4, '.', ''), '0'), '.') : '',
            'poin' => rtrim(rtrim(number_format((float) $r->poin, 2, '.', ''), '0'), '.'),
        ])->values()->all();
    }
@endphp

<script>
    window.__mbkTabs = @json($tabRowsPayload);
</script>

<div class="space-y-6" x-data="{
    activeTab: '{{ $activeTab }}',
    tabRows: window.__mbkTabs || {},
    simAk: '0.85',
    get currentRows() {
        if (!this.tabRows[this.activeTab]) {
            this.tabRows[this.activeTab] = [];
        }
        return this.tabRows[this.activeTab];
    },
    addRow() {
        this.currentRows.push({ batas_bawah: '', batas_atas: '', poin: '10' });
    },
    removeRow(idx) {
        if (this.currentRows.length <= 1) return;
        this.currentRows.splice(idx, 1);
    },
    formatTierLabel(row) {
        const b = row.batas_bawah !== '' && row.batas_bawah !== null ? row.batas_bawah : null;
        const a = row.batas_atas !== '' && row.batas_atas !== null ? row.batas_atas : null;
        if (b !== null && a === null) return 'AK \u2265 ' + b;
        if (b === null && a !== null) return 'AK < ' + a;
        if (b !== null && a !== null) return b + ' \u2264 AK < ' + a;
        return 'Semua nilai AK';
    },
    simulatePoin() {
        const ak = Math.max(0, parseFloat(this.simAk) || 0);
        const rows = this.currentRows;
        for (const r of rows) {
            const hasB = r.batas_bawah !== '' && r.batas_bawah !== null;
            const hasA = r.batas_atas !== '' && r.batas_atas !== null;
            const b = hasB ? parseFloat(r.batas_bawah) : null;
            const a = hasA ? parseFloat(r.batas_atas) : null;
            const minOk = (b === null) || (ak >= b);
            const maxOk = (a === null) || (ak < a);
            if (minOk && maxOk) {
                return (parseFloat(r.poin) || 0).toFixed(2);
            }
        }
        return rows.length > 0 ? (parseFloat(rows[rows.length - 1].poin) || 0).toFixed(2) : '10.00';
    }
}">

    <!-- Header -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                    Bobot 20% Nilai CKP
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                    Konvensi: &ge; Batas Bawah dan &lt; Batas Atas
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight mt-1.5">
                Master Interval Penilaian Beban Kerja (AK)
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Atur interval Total Angka Kredit (AK) Realisasi bulanan beserta bobot persentase poinnya (0 &ndash; 20%) untuk setiap jenjang Jabatan Fungsional.
            </p>
        </div>

        <!-- Simulator Uji Cepat -->
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-center gap-3 shrink-0">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase">Simulasi Total AK Realisasi</label>
                <input type="number" step="0.01" min="0" x-model="simAk"
                       class="mt-1 w-28 px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-center">
                <span class="block text-[10px] font-semibold text-emerald-700">Skor Beban Kerja</span>
                <strong class="text-base font-extrabold text-emerald-700" x-text="simulatePoin() + '%'"></strong>
            </div>
        </div>
    </div>

    <!-- Tab Selector per Jabatan Fungsional -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-3 sm:p-4 bg-slate-50/80 border-b border-slate-200 flex flex-wrap items-center gap-2">
            @foreach($jabatans as $jf)
                <button type="button"
                        @click="activeTab = '{{ $jf->id }}'"
                        :class="activeTab === '{{ $jf->id }}' ? 'bg-blue-600 text-white shadow-sm border-blue-600' : 'bg-white hover:bg-slate-100 text-slate-700 border-slate-200'"
                        class="px-3.5 py-2 rounded-xl border text-xs font-bold transition-all">
                    {{ $jf->nama_jabatan }}
                </button>
            @endforeach
            <button type="button"
                    @click="activeTab = 'default'"
                    :class="activeTab === 'default' ? 'bg-slate-800 text-white shadow-sm border-slate-800' : 'bg-white hover:bg-slate-100 text-slate-600 border-slate-200'"
                    class="px-3.5 py-2 rounded-xl border text-xs font-bold transition-all">
                Default / Non-Fungsional
            </button>
        </div>

        <div class="p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-xs text-slate-600">
                    <span class="font-bold text-slate-900">Petunjuk:</span>
                    Kosongkan <strong>Batas Bawah</strong> untuk interval paling kecil (<code>&lt; Batas Atas</code>), dan kosongkan <strong>Batas Atas</strong> untuk interval paling tinggi (<code>&ge; Batas Bawah</code>).
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button"
                            @click="addRow()"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-semibold transition-colors">
                        <span>+ Tambah Baris</span>
                    </button>

                    <form action="{{ route('master.beban-kerja.reset') }}" method="POST"
                          onsubmit="return confirm('Kembalikan interval jenjang ini ke standar default (>1=20%, 0.8-1=18%, 0.4-0.8=16%, 0.3-0.4=14%, 0.2-0.3=12%, <0.2=10%)?')">
                        @csrf
                        <input type="hidden" name="jabatan_fungsional_id" :value="activeTab === 'default' ? '' : activeTab">
                        <button type="submit"
                                class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                            Reset Default
                        </button>
                    </form>
                </div>
            </div>

            <form action="{{ route('master.beban-kerja.update') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="jabatan_fungsional_id" :value="activeTab === 'default' ? '' : activeTab">

                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold uppercase tracking-wider text-[11px]">
                                <th class="py-3 px-3 text-center w-12">No</th>
                                <th class="py-3 px-3">Batas Bawah AK (&ge;)</th>
                                <th class="py-3 px-3">Batas Atas AK (&lt;)</th>
                                <th class="py-3 px-3">Pembacaan Interval</th>
                                <th class="py-3 px-3 text-center">Nilai Poin / Persen (%)</th>
                                <th class="py-3 px-3 text-center w-20">Hapus</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(row, idx) in currentRows" :key="'mbk-row-' + activeTab + '-' + idx">
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-2.5 px-3 text-center font-bold text-slate-500" x-text="idx + 1"></td>
                                    <td class="py-2.5 px-3">
                                        <input type="number"
                                               step="0.0001"
                                               min="0"
                                               :name="'rows[' + idx + '][batas_bawah]'"
                                               x-model="row.batas_bawah"
                                               placeholder="Kosong = tanpa batas bawah"
                                               class="w-full max-w-[190px] px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-mono focus:ring-2 focus:ring-blue-500">
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <input type="number"
                                               step="0.0001"
                                               min="0"
                                               :name="'rows[' + idx + '][batas_atas]'"
                                               x-model="row.batas_atas"
                                               placeholder="Kosong = tanpa batas atas"
                                               class="w-full max-w-[190px] px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-mono focus:ring-2 focus:ring-blue-500">
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 font-mono"
                                              x-text="formatTierLabel(row)"></span>
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        <div class="inline-flex items-center gap-1">
                                            <input type="number"
                                                   step="0.01"
                                                   min="0"
                                                   max="20"
                                                   required
                                                   :name="'rows[' + idx + '][poin]'"
                                                   x-model="row.poin"
                                                   class="w-24 px-2.5 py-1.5 text-center rounded-lg bg-white border border-slate-300 text-xs font-bold text-emerald-700 focus:ring-2 focus:ring-blue-500">
                                            <span class="text-slate-500 font-semibold">%</span>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        <button type="button"
                                                @click="removeRow(idx)"
                                                :disabled="currentRows.length <= 1"
                                                :class="currentRows.length <= 1 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-red-100'"
                                                class="px-2.5 py-1 rounded-lg bg-red-50 text-red-700 text-[11px] font-semibold">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between pt-2">
                    <p class="text-[11px] text-slate-400">
                        Perubahan interval langsung berlaku pada perhitungan Beban Kerja (AK) di CKP, Approval Realisasi, Kepatuhan, dan Cetak.
                    </p>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition-all">
                        Simpan Interval Jenjang Ini
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

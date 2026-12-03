@extends('layouts.app')

@section('title', 'Capaian Kinerja Pegawai (CKP)')

@section('content')
<div class="space-y-6">

    <!-- Top Bar Filter & Actions -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-800">Capaian Kinerja Pegawai (CKP)</h2>
            <p class="text-xs text-slate-500">Lembar penilaian kinerja bulanan format resmi Badan Pusat Statistik</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <!-- Filter Pegawai & Periode Form -->
            <form method="GET" action="{{ !empty($isSubordinatView) ? route('ckp.pegawai') : route('ckp.index') }}" class="flex flex-wrap items-center gap-2.5">
                @if(!empty($isSubordinatView) && !empty($allPegawai))
                <!-- Pemilih Pegawai -->
                <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                    <label for="user_id" class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        <span>Pegawai:</span>
                    </label>
                    <select name="user_id" id="user_id" onchange="this.form.submit()" 
                            class="py-1.5 pl-3 pr-8 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors max-w-[260px]">
                        @foreach($allPegawai as $p)
                            <option value="{{ $p->id }}" {{ $selectedUserId == $p->id ? 'selected' : '' }}>
                                {{ $p->nama_lengkap }} ({{ $p->role_label }})
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <!-- Pemilih Periode (Bulan & Tahun) -->
                <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white shadow-xs overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 focus-within:border-blue-600 transition-all">
                    <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 border-r border-slate-200 text-xs font-bold text-slate-700 select-none">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        <span>Periode:</span>
                    </div>
                    <select name="bulan" onchange="this.form.submit()" 
                            class="py-1.5 pl-3 pr-7 text-xs font-bold text-slate-800 bg-white border-0 border-r border-slate-200 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors">
                        @foreach($bulanNames as $mNum => $mName)
                            <option value="{{ $mNum }}" {{ $bulan == $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                        @endforeach
                    </select>
                    <select name="tahun" onchange="this.form.submit()" 
                            class="py-1.5 pl-3 pr-7 text-xs font-bold text-slate-800 bg-white border-0 focus:ring-0 cursor-pointer hover:bg-slate-50/60 transition-colors">
                        @foreach($arrayTahun as $y)
                            <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            <!-- Tombol Cetak Format BPS -->
            <div class="flex items-center gap-2">
                <a href="{{ route('ckp.cetak.ckp', ['user' => $user->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition-colors" title="Cetak Formulir Capaian Kinerja Lengkap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>Cetak CKP</span>
                </a>

                <a href="{{ route('ckp.cetak.target', ['user' => $user->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition-colors" title="Cetak Lembar Target CKP-T">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    <span>Cetak CKP-T</span>
                </a>

                <a href="{{ route('ckp.cetak.realisasi', ['user' => $user->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition-colors" title="Cetak Lembar Realisasi CKP-R">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>Cetak CKP-R</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Identitas Lembar CKP -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6">
        <div class="border-b border-slate-200 pb-4 mb-4 text-center">
            <h3 class="text-base font-bold text-slate-900 tracking-wide">CAPAIAN KINERJA PEGAWAI (CKP)</h3>
            <p class="text-xs text-slate-500 mt-1">Periode: 1 {{ $bulanNames[$bulan] }} {{ $tahun }} s.d. {{ cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun) }} {{ $bulanNames[$bulan] }} {{ $tahun }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div class="space-y-1.5">
                <div class="flex"><span class="w-36 text-slate-500 font-medium">Satuan Organisasi</span><span class="font-semibold text-slate-800">: BPS Kabupaten Asahan</span></div>
                <div class="flex"><span class="w-36 text-slate-500 font-medium">Nama Pegawai</span><span class="font-semibold text-slate-800">: {{ $user->nama_lengkap }}</span></div>
                <div class="flex"><span class="w-36 text-slate-500 font-medium">NIP Baru</span><span class="font-semibold text-slate-800">: {{ $user->nipbaru ?: '-' }}</span></div>
                <div class="flex"><span class="w-36 text-slate-500 font-medium">Jabatan</span><span class="font-semibold text-slate-800">: {{ $user->jabatan ?: $user->role_label }}</span></div>
            </div>
            <div class="space-y-1.5">
                <div class="flex"><span class="w-36 text-slate-500 font-medium">Tim Kerja / Unit</span><span class="font-semibold text-slate-800">: {{ $user->tim_kerja_display !== '-' ? $user->tim_kerja_display : ($user->unitKerja?->nama_panjang ?: '-') }}</span></div>
                <div class="flex"><span class="w-36 text-slate-500 font-medium">Golongan / Pangkat</span><span class="font-semibold text-slate-800">: {{ $user->golongan ? $user->golongan->nama_golongan . ' (' . $user->golongan->pangkat . ')' : '-' }}</span></div>
                <div class="flex"><span class="w-36 text-slate-500 font-medium">Pejabat Penilai</span><span class="font-semibold text-slate-800">: {{ $penilai ? $penilai->nama_lengkap : 'Kepala BPS Kabupaten Asahan' }}</span></div>
                <div class="flex"><span class="w-36 text-slate-500 font-medium">NIP Penilai</span><span class="font-semibold text-slate-800">: {{ $penilai?->nipbaru ?: '-' }}</span></div>
            </div>
        </div>
    </div>

    <!-- Status Persetujuan & Penilaian Realisasi CKP -->
    @if($isRealisasiDisetujui)
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-emerald-900">Realisasi &amp; Penilaian Kualitas Telah Disetujui Atasan</h4>
                    <p class="text-[11px] text-emerald-700">
                        Disetujui oleh <strong>{{ $penilai ? $penilai->nama_lengkap : 'Pejabat Penilai' }}</strong>
                        @if($penilaian?->tgl_disetujui_realisasi)
                            pada {{ \Carbon\Carbon::parse($penilaian->tgl_disetujui_realisasi)->translatedFormat('d F Y') }}
                        @endif
                        @if($penilaian?->catatan_atasan)
                            &bull; <em>"{{ $penilaian->catatan_atasan }}"</em>
                        @endif
                    </p>
                </div>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-600 text-white shadow-xs self-start sm:self-auto">
                Nilai CKP: {{ number_format($totalCkp, 2) }}
            </span>
        </div>
    @elseif($penilaian && $penilaian->status_realisasi === 'diajukan')
        <div class="p-4 rounded-2xl bg-blue-50 border border-blue-200 text-blue-800 flex items-center gap-3 shadow-xs">
            <div class="w-10 h-10 rounded-xl bg-blue-500 text-white flex items-center justify-center shrink-0 shadow-sm animate-pulse">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div>
                <h4 class="text-xs font-bold text-blue-900">Menunggu Penilaian Kualitas &amp; Persetujuan Atasan</h4>
                <p class="text-[11px] text-blue-700">Realisasi bulanan telah diajukan. Nilai kualitas dan nilai total CKP akan muncul secara otomatis setelah dinilai dan disetujui oleh Pejabat Penilai.</p>
            </div>
        </div>
    @else
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 flex items-center gap-3 shadow-xs">
            <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-sm">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div>
                <h4 class="text-xs font-bold text-amber-900">Nilai CKP Belum Terbit (Belum Dinilai / Disetujui Atasan)</h4>
                <p class="text-[11px] text-amber-700">Nilai capaian kinerja pegawai dan penilaian kualitas akan terbit setelah realisasi kegiatan diajukan serta dinilai dan disetujui oleh atasan.</p>
            </div>
        </div>
    @endif

    <!-- Ringkasan Nilai & Formula BPS CI3 -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-sm">
            <p class="text-[11px] font-semibold text-slate-500 uppercase">Capaian Kuantitas (35%)</p>
            <p class="text-xl font-extrabold text-blue-600 mt-1">{{ number_format($avgKuantitas, 2) }}%</p>
            <p class="text-[10px] text-slate-400 mt-0.5">Kontribusi: {{ number_format(0.35 * $avgKuantitas, 2) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-sm">
            <p class="text-[11px] font-semibold text-slate-500 uppercase">Kualitas / Mutu (35%)</p>
            @if($isRealisasiDisetujui && $avgKualitas !== null)
                <p class="text-xl font-extrabold text-indigo-600 mt-1">{{ number_format($avgKualitas, 2) }}</p>
                <p class="text-[10px] text-slate-400 mt-0.5">Kontribusi: {{ number_format(0.35 * $avgKualitas, 2) }}</p>
            @else
                <p class="text-xl font-extrabold text-slate-400 mt-1">-</p>
                <p class="text-[10px] text-amber-600 font-semibold mt-0.5">Belum Dinilai Atasan</p>
            @endif
        </div>
        <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-sm">
            <p class="text-[11px] font-semibold text-slate-500 uppercase">Beban Kerja (AK) (20%)</p>
            @if(($totalAkTarget ?? 0) > 0 && ($totalAkRealisasi ?? 0) > 0)
                <p class="text-xl font-extrabold text-emerald-600 mt-1">{{ number_format($bebanKerjaPoin, 2) }} <span class="text-xs font-normal text-slate-500">(AK: {{ number_format($totalAkRealisasi, 3) }}/{{ number_format($totalAkTarget, 3) }})</span></p>
                <p class="text-[10px] text-slate-400 mt-0.5">Rumus: (AK Riil / Target) &times; 20% (maks: 20 poin)</p>
            @elseif(($totalAkTarget ?? 0) > 0)
                <p class="text-xl font-extrabold text-slate-400 mt-1">0.00 <span class="text-xs font-normal text-slate-400">(AK: 0.000/{{ number_format($totalAkTarget, 3) }})</span></p>
                <p class="text-[10px] text-slate-400 mt-0.5">Belum ada realisasi AK</p>
            @else
                <p class="text-xl font-extrabold text-slate-400 mt-1">0.00 <span class="text-xs font-normal text-slate-400">(AK: 0.000)</span></p>
                <p class="text-[10px] text-slate-400 mt-0.5">Target AK belum tersedia</p>
            @endif
        </div>
        <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-sm">
            <p class="text-[11px] font-semibold text-slate-500 uppercase">Kepatuhan (10%)</p>
            @if(!empty($isKepatuhanDisetujui) && $kepatuhanPoin !== null)
                <p class="text-xl font-extrabold text-amber-600 mt-1">{{ number_format($kepatuhanPoin, 2) }}</p>
                <p class="text-[10px] text-slate-400 mt-0.5">Skala maks: 10 poin</p>
            @else
                <p class="text-xl font-extrabold text-slate-400 mt-1">-</p>
                <p class="text-[10px] text-amber-600 font-semibold mt-0.5">Belum Dinilai Atasan</p>
            @endif
        </div>
        <div class="col-span-2 sm:col-span-1 {{ $isRealisasiDisetujui ? 'bg-gradient-to-br from-blue-600 to-indigo-700 text-white' : 'bg-slate-100 border border-slate-200 text-slate-700' }} rounded-xl p-4 shadow-md">
            <p class="text-[11px] font-bold {{ $isRealisasiDisetujui ? 'text-blue-100' : 'text-slate-500' }} uppercase">Nilai Total CKP</p>
            @if($isRealisasiDisetujui && $totalCkp !== null)
                <p class="text-2xl font-black mt-1">{{ number_format($totalCkp, 2) }}</p>
                <p class="text-[10px] text-blue-100 mt-0.5">
                    @if($totalCkp >= 90) Sangat Baik
                    @elseif($totalCkp >= 76) Baik
                    @elseif($totalCkp >= 60) Cukup
                    @else Perlu Pembinaan
                    @endif
                </p>
            @else
                <p class="text-2xl font-black mt-1 text-slate-400">-</p>
                <p class="text-[10px] text-amber-700 font-semibold mt-0.5">Menunggu Persetujuan</p>
            @endif
        </div>
    </div>

    <!-- 1. TABEL KEGIATAN UTAMA -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">I. Kegiatan Utama</h3>
            <span class="text-xs font-medium text-slate-500">{{ $kegiatanUtama->count() }} Kegiatan</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100/70 border-b border-slate-200 text-slate-700 font-semibold">
                        <th class="py-2.5 px-3 text-center w-12">No</th>
                        <th class="py-2.5 px-4">Uraian Kegiatan</th>
                        <th class="py-2.5 px-3 text-center w-24">Satuan</th>
                        <th class="py-2.5 px-3 text-right w-20">Target</th>
                        <th class="py-2.5 px-3 text-right w-20">Realisasi</th>
                        <th class="py-2.5 px-3 text-right w-20">% Kuantitas</th>
                        <th class="py-2.5 px-3 text-right w-20">Kualitas</th>
                        <th class="py-2.5 px-3 text-right w-24">Angka Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($kegiatanUtama as $idx => $t)
                    @php
                        $realQty = (float)($t->realisasi?->realisasi_kuantitas ?? 0.0);
                        $persen = $t->target_kuantitas > 0 ? min(100.0, ($realQty / $t->target_kuantitas) * 100) : 0.0;
                        $kualitas = (float)($t->realisasi?->kualitas ?? 0.0);
                        $akTarget = (float)$t->angka_kredit;
                        if ($akTarget <= 0 && $t->masterKegiatan) {
                            $akTarget = $t->masterKegiatan->getAngkaKreditForJenjang($user->jabatanFungsional?->kode);
                        }
                        $akRiil = $t->realisasi?->angka_kredit_riil !== null 
                            ? (float)$t->realisasi->angka_kredit_riil 
                            : ($t->target_kuantitas > 0 ? round(($realQty / $t->target_kuantitas) * $akTarget, 4) : 0.0);
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-2.5 px-3 text-center text-slate-500">{{ $idx + 1 }}</td>
                        <td class="py-2.5 px-4 font-medium text-slate-800">{{ $t->uraian_kegiatan }}</td>
                        <td class="py-2.5 px-3 text-center text-slate-600">{{ $t->satuan }}</td>
                        <td class="py-2.5 px-3 text-right font-medium text-slate-800">{{ number_format($t->target_kuantitas, 0) }}</td>
                        <td class="py-2.5 px-3 text-right font-medium text-slate-800">{{ number_format($realQty, 0) }}</td>
                        <td class="py-2.5 px-3 text-right font-semibold {{ $persen >= 100 ? 'text-emerald-600' : 'text-blue-600' }}">{{ number_format($persen, 1) }}%</td>
                        <td class="py-2.5 px-3 text-right font-semibold text-slate-800">
                            @if($isRealisasiDisetujui && $kualitas > 0)
                                {{ number_format($kualitas, 1) }}
                            @else
                                <span class="text-slate-400 italic font-normal" title="Kualitas dinilai oleh atasan saat persetujuan">-</span>
                            @endif
                        </td>
                        <td class="py-2.5 px-3 text-right font-semibold text-slate-800">{{ number_format($akRiil, 4) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-6 text-center text-slate-400 italic">Belum ada kegiatan utama untuk bulan ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2. TABEL KEGIATAN TAMBAHAN (Jika Ada) -->
    @if($kegiatanTambahan->isNotEmpty())
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">II. Kegiatan Tambahan</h3>
            <span class="text-xs font-medium text-slate-500">{{ $kegiatanTambahan->count() }} Kegiatan</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100/70 border-b border-slate-200 text-slate-700 font-semibold">
                        <th class="py-2.5 px-3 text-center w-12">No</th>
                        <th class="py-2.5 px-4">Uraian Kegiatan</th>
                        <th class="py-2.5 px-3 text-center w-24">Satuan</th>
                        <th class="py-2.5 px-3 text-right w-20">Target</th>
                        <th class="py-2.5 px-3 text-right w-20">Realisasi</th>
                        <th class="py-2.5 px-3 text-right w-20">% Kuantitas</th>
                        <th class="py-2.5 px-3 text-right w-20">Kualitas</th>
                        <th class="py-2.5 px-3 text-right w-24">Angka Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($kegiatanTambahan as $idx => $t)
                    @php
                        $realQty = (float)($t->realisasi?->realisasi_kuantitas ?? 0.0);
                        $persen = $t->target_kuantitas > 0 ? min(100.0, ($realQty / $t->target_kuantitas) * 100) : 0.0;
                        $kualitas = (float)($t->realisasi?->kualitas ?? 0.0);
                        $akTarget = (float)$t->angka_kredit;
                        if ($akTarget <= 0 && $t->masterKegiatan) {
                            $akTarget = $t->masterKegiatan->getAngkaKreditForJenjang($user->jabatanFungsional?->kode);
                        }
                        $akRiil = $t->realisasi?->angka_kredit_riil !== null 
                            ? (float)$t->realisasi->angka_kredit_riil 
                            : ($t->target_kuantitas > 0 ? round(($realQty / $t->target_kuantitas) * $akTarget, 4) : 0.0);
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-2.5 px-3 text-center text-slate-500">{{ $idx + 1 }}</td>
                        <td class="py-2.5 px-4 font-medium text-slate-800">{{ $t->uraian_kegiatan }}</td>
                        <td class="py-2.5 px-3 text-center text-slate-600">{{ $t->satuan }}</td>
                        <td class="py-2.5 px-3 text-right font-medium text-slate-800">{{ number_format($t->target_kuantitas, 0) }}</td>
                        <td class="py-2.5 px-3 text-right font-medium text-slate-800">{{ number_format($realQty, 0) }}</td>
                        <td class="py-2.5 px-3 text-right font-semibold {{ $persen >= 100 ? 'text-emerald-600' : 'text-blue-600' }}">{{ number_format($persen, 1) }}%</td>
                        <td class="py-2.5 px-3 text-right font-semibold text-slate-800">
                            @if($isRealisasiDisetujui && $kualitas > 0)
                                {{ number_format($kualitas, 1) }}
                            @else
                                <span class="text-slate-400 italic font-normal" title="Kualitas dinilai oleh atasan saat persetujuan">-</span>
                            @endif
                        </td>
                        <td class="py-2.5 px-3 text-right font-semibold text-slate-800">{{ number_format($akRiil, 4) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- 3. TABEL KEPATUHAN -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">III. Indikator Kepatuhan</h3>
            <span class="text-xs font-medium text-slate-500">{{ $kepatuhans->count() }} Indikator</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100/70 border-b border-slate-200 text-slate-700 font-semibold">
                        <th class="py-2.5 px-3 text-center w-12">No</th>
                        <th class="py-2.5 px-4">Indikator Kepatuhan</th>
                        <th class="py-2.5 px-3 text-center w-24">Satuan</th>
                        <th class="py-2.5 px-3 text-right w-24">Target</th>
                        <th class="py-2.5 px-3 text-right w-24">Realisasi</th>
                        <th class="py-2.5 px-3 text-right w-24">% Capaian</th>
                        <th class="py-2.5 px-3 text-center w-28">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($kepatuhans as $idx => $k)
                    @php
                        $persen = $k->target > 0 ? min(100.0, ($k->realisasi / $k->target) * 100) : 0.0;
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-2.5 px-3 text-center text-slate-500">{{ $idx + 1 }}</td>
                        <td class="py-2.5 px-4 font-medium text-slate-800">{{ $k->masterKepatuhan?->ket ?? '-' }}</td>
                        <td class="py-2.5 px-3 text-center text-slate-600">{{ $k->masterKepatuhan?->satuan ?? 'Hari' }}</td>
                        <td class="py-2.5 px-3 text-right font-medium text-slate-800">{{ $k->target }}</td>
                        <td class="py-2.5 px-3 text-right font-medium text-slate-800">{{ $k->realisasi }}</td>
                        <td class="py-2.5 px-3 text-right font-semibold {{ $persen >= 100 ? 'text-emerald-600' : 'text-amber-600' }}">{{ number_format($persen, 1) }}%</td>
                        <td class="py-2.5 px-3 text-center">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold 
                                {{ $k->status == '1' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $k->status_label }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-6 text-center text-slate-400 italic">Belum ada indikator kepatuhan tercatat.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Lembar Tanda Tangan -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 text-center text-xs">
            <div>
                <p class="text-slate-500">Pegawai Yang Dinilai,</p>
                <div class="h-20"></div>
                <p class="font-bold text-slate-900 underline">{{ $user->nama_lengkap }}</p>
                <p class="text-slate-500">NIP. {{ $user->nipbaru ?: '-' }}</p>
            </div>
            <div>
                <p class="text-slate-500">Kisaran, {{ date('t') }} {{ $bulanNames[$bulan] }} {{ $tahun }}</p>
                <p class="text-slate-500">Pejabat Penilai,</p>
                <div class="h-16"></div>
                <p class="font-bold text-slate-900 underline">{{ $penilai ? $penilai->nama_lengkap : 'Kepala BPS Kabupaten Asahan' }}</p>
                <p class="text-slate-500">NIP. {{ $penilai?->nipbaru ?: '-' }}</p>
            </div>
        </div>
    </div>

</div>
@endsection

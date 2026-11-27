@extends('layouts.app')

@section('title', 'Usul Penetapan Angka Kredit (PAK)')

@section('content')
<div class="space-y-6">

    <!-- Header & Filter -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-800">Usul Penetapan Angka Kredit (PAK)</h2>
            <p class="text-xs text-slate-500">Akumulasi butir kegiatan fungsional dari realisasi CKP tahunan</p>
        </div>

        <form method="GET" action="{{ route('fungsional.pak') }}" class="flex items-center gap-2">
            <label for="tahun" class="text-xs font-semibold text-slate-600">Tahun:</label>
            <select name="tahun" id="tahun" onchange="this.form.submit()" class="rounded-lg border-slate-300 text-xs py-1.5 px-3 focus:ring-blue-500 focus:border-blue-500">
                @foreach($arrayTahun as $y)
                    <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <!-- Identitas & Ringkasan AK -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <div class="md:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 space-y-2">
            <div class="flex"><span class="w-36 text-slate-500 font-medium">Nama Pejabat</span><span class="font-bold text-slate-900">: {{ $user->nama_lengkap }}</span></div>
            <div class="flex"><span class="w-36 text-slate-500 font-medium">NIP Baru</span><span class="font-semibold text-slate-800">: {{ $user->nipbaru ?: '-' }}</span></div>
            <div class="flex"><span class="w-36 text-slate-500 font-medium">Jabatan Fungsional</span><span class="font-semibold text-slate-800">: {{ $user->jabatanFungsional?->nama_jabatan ?? 'Statistisi Ahli' }}</span></div>
            <div class="flex"><span class="w-36 text-slate-500 font-medium">Unit Kerja</span><span class="font-semibold text-slate-800">: BPS Kabupaten Asahan</span></div>
        </div>

        <div class="bg-gradient-to-br from-blue-600 to-indigo-700 text-white rounded-2xl shadow-md p-5 flex flex-col justify-center">
            <p class="text-xs font-bold text-blue-100 uppercase tracking-wide">Total Angka Kredit (AK) {{ $tahun }}</p>
            <p class="text-3xl font-black mt-1">{{ number_format($totalAkTahunan, 4) }}</p>
            <p class="text-[11px] text-blue-100 mt-1">Dihasilkan dari {{ $realisasis->count() }} kegiatan terlaksana</p>
        </div>
    </div>

    <!-- Tabel Rincian Realisasi Butir Kegiatan -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Rincian Butir Kegiatan Terlaksana</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100/80 border-b border-slate-200 text-slate-700 font-semibold">
                        <th class="py-3 px-3 text-center w-10">No</th>
                        <th class="py-3 px-3 text-center w-20">Bulan</th>
                        <th class="py-3 px-4">Uraian Butir Kegiatan</th>
                        <th class="py-3 px-3 text-center w-24">Satuan</th>
                        <th class="py-3 px-3 text-right w-24">Volume Riil</th>
                        <th class="py-3 px-3 text-right w-24">AK Satuan</th>
                        <th class="py-3 px-3 text-right w-28">Total AK</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($realisasis as $idx => $r)
                    @php
                        $akSatuan = $r->masterKegiatan ? $r->masterKegiatan->getAngkaKreditForJenjang($user->jabatanFungsional?->kode) : (float)$r->angka_kredit;
                        $vol = (float)($r->realisasi?->realisasi_kuantitas ?? 0.0);
                        $total = $akSatuan * $vol;
                        $bulanNames = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Ags',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-2.5 px-3 text-center text-slate-500">{{ $idx + 1 }}</td>
                        <td class="py-2.5 px-3 text-center font-medium text-slate-600">{{ $bulanNames[$r->bulan] ?? $r->bulan }}</td>
                        <td class="py-2.5 px-4 font-semibold text-slate-800">{{ $r->uraian_kegiatan }}</td>
                        <td class="py-2.5 px-3 text-center text-slate-600">{{ $r->satuan }}</td>
                        <td class="py-2.5 px-3 text-right font-medium text-slate-800">{{ number_format($vol, 0) }}</td>
                        <td class="py-2.5 px-3 text-right font-medium text-slate-800">{{ number_format($akSatuan, 4) }}</td>
                        <td class="py-2.5 px-3 text-right font-bold text-blue-700">{{ number_format($total, 4) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400 italic">Belum ada kegiatan fungsional dengan realisasi pada tahun {{ $tahun }}.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

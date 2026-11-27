@extends('layouts.app')

@section('title', 'Tunjangan Jabatan Fungsional')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5">
        <h2 class="text-lg font-bold text-slate-800">Tunjangan Jabatan Fungsional Statistisi & Pranata Komputer</h2>
        <p class="text-xs text-slate-500">Besaran tunjangan jabatan fungsional berdasarkan ketentuan Peraturan Presiden RI</p>
    </div>

    <!-- Table Tunjangan Keahlian -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">A. Jenjang Keahlian</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100/80 border-b border-slate-200 text-slate-700 font-semibold">
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">Jenjang Jabatan</th>
                        <th class="py-3 px-4 text-center">Golongan Ruang</th>
                        <th class="py-3 px-4 text-right">Besaran Tunjangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr class="hover:bg-slate-50/80">
                        <td class="py-2.5 px-4 text-center text-slate-500">1</td>
                        <td class="py-2.5 px-4 font-semibold text-slate-800">Statistisi / Pranata Komputer Utama</td>
                        <td class="py-2.5 px-4 text-center text-slate-600">IV/d - IV/e</td>
                        <td class="py-2.5 px-4 text-right font-bold text-emerald-700">Rp 1.870.000,-</td>
                    </tr>
                    <tr class="hover:bg-slate-50/80">
                        <td class="py-2.5 px-4 text-center text-slate-500">2</td>
                        <td class="py-2.5 px-4 font-semibold text-slate-800">Statistisi / Pranata Komputer Madya</td>
                        <td class="py-2.5 px-4 text-center text-slate-600">IV/a - IV/c</td>
                        <td class="py-2.5 px-4 text-right font-bold text-emerald-700">Rp 1.260.000,-</td>
                    </tr>
                    <tr class="hover:bg-slate-50/80">
                        <td class="py-2.5 px-4 text-center text-slate-500">3</td>
                        <td class="py-2.5 px-4 font-semibold text-slate-800">Statistisi / Pranata Komputer Muda</td>
                        <td class="py-2.5 px-4 text-center text-slate-600">III/c - III/d</td>
                        <td class="py-2.5 px-4 text-right font-bold text-emerald-700">Rp 960.000,-</td>
                    </tr>
                    <tr class="hover:bg-slate-50/80">
                        <td class="py-2.5 px-4 text-center text-slate-500">4</td>
                        <td class="py-2.5 px-4 font-semibold text-slate-800">Statistisi / Pranata Komputer Pertama</td>
                        <td class="py-2.5 px-4 text-center text-slate-600">III/a - III/b</td>
                        <td class="py-2.5 px-4 text-right font-bold text-emerald-700">Rp 540.000,-</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Table Tunjangan Keterampilan -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">B. Jenjang Keterampilan</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100/80 border-b border-slate-200 text-slate-700 font-semibold">
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">Jenjang Jabatan</th>
                        <th class="py-3 px-4 text-center">Golongan Ruang</th>
                        <th class="py-3 px-4 text-right">Besaran Tunjangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr class="hover:bg-slate-50/80">
                        <td class="py-2.5 px-4 text-center text-slate-500">1</td>
                        <td class="py-2.5 px-4 font-semibold text-slate-800">Penyelia</td>
                        <td class="py-2.5 px-4 text-center text-slate-600">III/c - III/d</td>
                        <td class="py-2.5 px-4 text-right font-bold text-blue-700">Rp 780.000,-</td>
                    </tr>
                    <tr class="hover:bg-slate-50/80">
                        <td class="py-2.5 px-4 text-center text-slate-500">2</td>
                        <td class="py-2.5 px-4 font-semibold text-slate-800">Pelaksana Lanjutan / Mahir</td>
                        <td class="py-2.5 px-4 text-center text-slate-600">III/a - III/b</td>
                        <td class="py-2.5 px-4 text-right font-bold text-blue-700">Rp 450.000,-</td>
                    </tr>
                    <tr class="hover:bg-slate-50/80">
                        <td class="py-2.5 px-4 text-center text-slate-500">3</td>
                        <td class="py-2.5 px-4 font-semibold text-slate-800">Pelaksana / Terampil</td>
                        <td class="py-2.5 px-4 text-center text-slate-600">II/b - II/d</td>
                        <td class="py-2.5 px-4 text-right font-bold text-blue-700">Rp 360.000,-</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

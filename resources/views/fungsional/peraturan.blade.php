@extends('layouts.app')

@section('title', 'Peraturan Jabatan Fungsional')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5">
        <h2 class="text-lg font-bold text-slate-800">Peraturan & Ketentuan Jabatan Fungsional</h2>
        <p class="text-xs text-slate-500">Dasar hukum dan regulasi Jabatan Fungsional Statistisi dan Pranata Komputer</p>
    </div>

    <!-- Cards List Peraturan -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 space-y-3">
            <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-sm">
                1
            </div>
            <h3 class="font-bold text-slate-900 text-sm">PermenPAN-RB No. 19 Tahun 2013</h3>
            <p class="text-slate-600 leading-relaxed">
                Tentang Jabatan Fungsional Statistisi dan Angka Kreditnya. Mengatur jenjang keahlian (Pertama, Muda, Madya, Utama) dan keterampilan (Pemula, Pelaksana, Pelaksana Lanjutan, Penyelia).
            </p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 space-y-3">
            <div class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-sm">
                2
            </div>
            <h3 class="font-bold text-slate-900 text-sm">Peraturan Bersama Kepala BPS & Kepala BKN</h3>
            <p class="text-slate-600 leading-relaxed">
                Ketentuan Pelaksanaan Peraturan Menteri Pendayagunaan Aparatur Negara dan Reformasi Birokrasi tentang Petunjuk Teknis Pelaksanaan Jabatan Fungsional Statistisi.
            </p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 space-y-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold text-sm">
                3
            </div>
            <h3 class="font-bold text-slate-900 text-sm">PermenPAN-RB No. 1 Tahun 2023</h3>
            <p class="text-slate-600 leading-relaxed">
                Tentang Jabatan Fungsional ASN terkini yang menyederhanakan mekanisme konversi predikat kinerja tahunan menjadi angka kredit periodik.
            </p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 space-y-3">
            <div class="w-10 h-10 rounded-xl bg-purple-100 text-purple-600 flex items-center justify-center font-bold text-sm">
                4
            </div>
            <h3 class="font-bold text-slate-900 text-sm">Keputusan Kepala BPS RI</h3>
            <p class="text-slate-600 leading-relaxed">
                Standar kompetensi manajerial, sosial kultural, dan teknis statistik bagi seluruh aparatur sipil negara di lingkungan Badan Pusat Statistik.
            </p>
        </div>
    </div>

</div>
@endsection

@extends('layouts.app')

@section('title', 'Petunjuk Teknis Fungsional')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5">
        <h2 class="text-lg font-bold text-slate-800">Petunjuk Teknis & Pelaksanaan Fungsional</h2>
        <p class="text-xs text-slate-500">Pedoman butir kegiatan, pelaporan bukti fisik, dan pembobotan angka kredit</p>
    </div>

    <!-- Guides -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6 space-y-4 text-xs leading-relaxed text-slate-700">
        <h3 class="text-sm font-bold text-slate-900 border-b border-slate-200 pb-2">Ketentuan Pelaksanaan Tugas Fungsional:</h3>
        
        <ol class="list-decimal pl-5 space-y-2">
            <li>
                <strong>Penyusunan Rencana Target (CKP-T):</strong> Setiap pejabat fungsional wajib menyusun rencana target bulanan yang disetujui atasan langsung paling lambat tanggal 5 setiap bulan berjalan.
            </li>
            <li>
                <strong>Pelaporan Realisasi (CKP-R):</strong> Realisasi kegiatan dan penyampaian bukti fisik dilaporkan paling lambat akhir bulan kalender berjalan untuk diverifikasi dan dinilai mutunya oleh atasan penilai.
            </li>
            <li>
                <strong>Ketentuan Bukti Fisik:</strong> Setiap butir kegiatan yang diajukan angka kreditnya wajib melampirkan bukti fisik yang sah (contoh: laporan analisis, dokumen kuesioner terverifikasi, tabulasi data, aplikasi/program yang telah di-deploy).
            </li>
            <li>
                <strong>Standar Pembobotan CKP:</strong> Total nilai CKP merupakan gabungan dari rata-rata kuantitas (35%), rata-rata kualitas (35%), beban kerja akumulasi AK (20%), dan kepatuhan kehadiran/apel/rapat (10%).
            </li>
        </ol>
    </div>

</div>
@endsection

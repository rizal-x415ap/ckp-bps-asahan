<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fungsional_kontens', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('slug')->unique();
            $table->text('deskripsi')->nullable();
            $table->longText('konten')->nullable();
            $table->integer('urutan')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_system')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Seed initial sub-menus & contents
        $initialData = [
            [
                'judul' => 'Usul Angka Kredit (PAK)',
                'slug' => 'pak',
                'deskripsi' => 'Akumulasi butir kegiatan fungsional dari realisasi CKP tahunan',
                'konten' => null, // Kalkulasi otomatis oleh sistem
                'urutan' => 1,
                'is_active' => true,
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'judul' => 'Peraturan Statistisi / Prankomp',
                'slug' => 'peraturan',
                'deskripsi' => 'Dasar hukum dan regulasi Jabatan Fungsional Statistisi dan Pranata Komputer',
                'konten' => '<div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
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
</div>',
                'urutan' => 2,
                'is_active' => true,
                'is_system' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'judul' => 'Tunjangan Fungsional',
                'slug' => 'tunjangan',
                'deskripsi' => 'Besaran tunjangan jabatan fungsional berdasarkan ketentuan Peraturan Presiden RI',
                'konten' => '<div class="space-y-6">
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
</div>',
                'urutan' => 3,
                'is_active' => true,
                'is_system' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'judul' => 'Petunjuk Teknis',
                'slug' => 'petunjuk',
                'deskripsi' => 'Pedoman butir kegiatan, pelaporan bukti fisik, dan pembobotan angka kredit',
                'konten' => '<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6 space-y-4 text-xs leading-relaxed text-slate-700">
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
</div>',
                'urutan' => 4,
                'is_active' => true,
                'is_system' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('fungsional_kontens')->insert($initialData);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fungsional_kontens');
    }
};

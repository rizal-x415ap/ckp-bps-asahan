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
        Schema::create('tim_kerjas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_tim', 100)->unique();
            $table->string('singkatan', 30)->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('ketua_id')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('urutan')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Pre-populate with existing teams from BPS Asahan
        $defaultTeams = [
            ['nama_tim' => 'Umum', 'singkatan' => 'Umum', 'urutan' => 1, 'keterangan' => 'Subbagian Umum & Kepegawaian BPS Kabupaten Asahan'],
            ['nama_tim' => 'Statistik Sosial', 'singkatan' => 'Sosial', 'urutan' => 2, 'keterangan' => 'Tim Kerja Statistik Sosial (Susenas, Sakernas, dll)'],
            ['nama_tim' => 'Statistik Produksi', 'singkatan' => 'Produksi', 'urutan' => 3, 'keterangan' => 'Tim Kerja Statistik Produksi (Pertanian, Industri, Pertambangan, Konstruksi)'],
            ['nama_tim' => 'Statistik Distribusi', 'singkatan' => 'Distribusi', 'urutan' => 4, 'keterangan' => 'Tim Kerja Statistik Distribusi (Harga, Perdagangan, Transportasi, Pariwisata)'],
            ['nama_tim' => 'Nerwilis', 'singkatan' => 'Nerwilis', 'urutan' => 5, 'keterangan' => 'Tim Kerja Neraca Wilayah dan Analisis Statistik (PDRB)'],
            ['nama_tim' => 'IPDS', 'singkatan' => 'IPDS', 'urutan' => 6, 'keterangan' => 'Tim Kerja Integrasi Pengolahan dan Diseminasi Statistik'],
            ['nama_tim' => 'Koordinator Statistik Kecamatan', 'singkatan' => 'KSK', 'urutan' => 7, 'keterangan' => 'Tim Kerja Koordinator Statistik Kecamatan se-Kabupaten Asahan'],
        ];

        $now = now();
        foreach ($defaultTeams as $team) {
            DB::table('tim_kerjas')->insert(array_merge($team, [
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tim_kerjas');
    }
};

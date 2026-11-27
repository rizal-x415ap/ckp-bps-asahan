<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Master Kegiatan (Bank Aktivitas Tugas Jabatan & Kegiatan Statistik)
        Schema::create('master_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kegiatan', 30)->nullable()->index();
            $table->text('nama_kegiatan');
            $table->string('satuan', 50)->default('Dokumen');
            $table->decimal('angka_kredit', 8, 4)->default(0.0000);
            $table->string('id_unitkerja', 5)->default('1')->index();
            $table->string('pelaksana', 50)->nullable();
            $table->timestamps();
        });

        // Target CKP (CKP-T)
        Schema::create('ckp_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('niplama', 18)->index();
            $table->unsignedSmallInteger('bulan'); // 1-12
            $table->unsignedSmallInteger('tahun'); // 2020-2035
            $table->foreignId('master_kegiatan_id')->nullable()->constrained('master_kegiatan')->nullOnDelete();
            $table->text('uraian_kegiatan');
            $table->string('satuan', 50)->default('Kegiatan');
            $table->decimal('target_kuantitas', 10, 2)->default(0.00);
            $table->decimal('angka_kredit', 8, 4)->default(0.0000);
            $table->string('kode_butir', 30)->nullable();
            $table->enum('jenis', ['utama', 'tambahan'])->default('utama');
            $table->enum('status', ['draft', 'diajukan', 'disetujui', 'ditolak'])->default('draft');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'bulan', 'tahun']);
        });

        // Realisasi CKP (CKP-R)
        Schema::create('ckp_realisasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ckp_target_id')->constrained('ckp_targets')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('niplama', 18)->index();
            $table->unsignedSmallInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->decimal('realisasi_kuantitas', 10, 2)->default(0.00);
            $table->decimal('persen_kuantitas', 6, 2)->default(0.00);
            $table->decimal('kualitas', 6, 2)->default(100.00); // 0 - 100
            $table->decimal('angka_kredit_riil', 8, 4)->default(0.0000);
            $table->string('kode_butir', 30)->nullable();
            $table->text('keterangan')->nullable();
            $table->enum('status', ['draft', 'diajukan', 'disetujui', 'revisi'])->default('draft');
            $table->text('catatan_penilai')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'bulan', 'tahun']);
        });

        // Penilaian Bulanan Atasan & Kepatuhan
        Schema::create('ckp_penilaians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // Pegawai yang dinilai
            $table->foreignId('penilai_id')->nullable()->constrained('users')->nullOnDelete(); // Atasan penilai
            $table->unsignedSmallInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->decimal('rata_kualitas', 6, 2)->default(0.00);
            $table->decimal('capaian_kinerja', 6, 2)->default(0.00);
            $table->decimal('capaian_kepatuhan', 6, 2)->default(100.00);
            $table->decimal('total_angka_kredit', 10, 4)->default(0.0000);
            $table->enum('status_target', ['draft', 'diajukan', 'disetujui'])->default('draft');
            $table->enum('status_realisasi', ['draft', 'diajukan', 'disetujui'])->default('draft');
            $table->date('tgl_disetujui_target')->nullable();
            $table->date('tgl_disetujui_realisasi')->nullable();
            $table->text('catatan_atasan')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'bulan', 'tahun']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ckp_penilaians');
        Schema::dropIfExists('ckp_realisasis');
        Schema::dropIfExists('ckp_targets');
        Schema::dropIfExists('master_kegiatan');
    }
};

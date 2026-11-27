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
        // 1. Tambah kolom AK fungsional lengkap ke master_kegiatan jika belum ada
        Schema::table('master_kegiatan', function (Blueprint $table) {
            if (!Schema::hasColumn('master_kegiatan', 'pelaksana_pemula')) {
                $table->decimal('pelaksana_pemula', 8, 4)->default(0.0000)->after('pelaksana');
            }
            if (!Schema::hasColumn('master_kegiatan', 'pelaksana_lanjutan')) {
                $table->decimal('pelaksana_lanjutan', 8, 4)->default(0.0000)->after('pelaksana_pemula');
            }
            if (!Schema::hasColumn('master_kegiatan', 'penyelia')) {
                $table->decimal('penyelia', 8, 4)->default(0.0000)->after('pelaksana_lanjutan');
            }
            if (!Schema::hasColumn('master_kegiatan', 'pertama')) {
                $table->decimal('pertama', 8, 4)->default(0.0000)->after('penyelia');
            }
            if (!Schema::hasColumn('master_kegiatan', 'muda')) {
                $table->decimal('muda', 8, 4)->default(0.0000)->after('pertama');
            }
            if (!Schema::hasColumn('master_kegiatan', 'madya')) {
                $table->decimal('madya', 8, 4)->default(0.0000)->after('muda');
            }
            if (!Schema::hasColumn('master_kegiatan', 'utama')) {
                $table->decimal('utama', 8, 4)->default(0.0000)->after('madya');
            }
            if (!Schema::hasColumn('master_kegiatan', 'bukti_fisik')) {
                $table->text('bukti_fisik')->nullable()->after('satuan');
            }
        });

        // 2. Master Kepatuhan (Indikator kepatuhan pegawai)
        Schema::create('master_kepatuhans', function (Blueprint $table) {
            $table->id();
            $table->string('ket', 150);
            $table->string('satuan', 30)->default('Hari');
            $table->timestamps();
        });

        // 3. Catatan Kepatuhan Bulanan (ckepatuhan)
        Schema::create('ckp_kepatuhans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('master_kepatuhan_id')->constrained('master_kepatuhans')->cascadeOnDelete();
            $table->unsignedSmallInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->integer('target')->default(0);
            $table->integer('realisasi')->default(0);
            $table->enum('status', ['0', '1', '2'])->default('0'); // 0=pending, 1=disetujui, 2=ditolak
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'bulan', 'tahun']);
        });

        // 4. Sasaran Kinerja Pegawai (SKP Tahunan)
        Schema::create('skp_tahunan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->text('kegiatan_tugas_jabatan');
            $table->decimal('angka_kredit', 8, 4)->default(0.0000);
            $table->decimal('target_kuantitas', 10, 2)->default(0.00);
            $table->string('satuan_kuantitas', 50)->default('Dokumen');
            $table->decimal('target_kualitas', 6, 2)->default(100.00);
            $table->integer('target_waktu')->default(12);
            $table->string('satuan_waktu', 20)->default('Bulan');
            $table->decimal('target_biaya', 15, 2)->default(0.00);
            $table->timestamps();

            $table->index(['user_id', 'tahun']);
        });

        // 5. Penilaian Perilaku Kerja (PPK / Perilaku 6 Aspek)
        Schema::create('perilaku_kerjas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('penilai_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->decimal('orientasi_pelayanan', 6, 2)->default(80.00);
            $table->decimal('integritas', 6, 2)->default(80.00);
            $table->decimal('komitmen', 6, 2)->default(80.00);
            $table->decimal('disiplin', 6, 2)->default(80.00);
            $table->decimal('kerjasama', 6, 2)->default(80.00);
            $table->decimal('kepemimpinan', 6, 2)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'tahun']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('perilaku_kerjas');
        Schema::dropIfExists('skp_tahunan');
        Schema::dropIfExists('ckp_kepatuhans');
        Schema::dropIfExists('master_kepatuhans');

        Schema::table('master_kegiatan', function (Blueprint $table) {
            $table->dropColumn([
                'pelaksana_pemula',
                'pelaksana_lanjutan',
                'penyelia',
                'pertama',
                'muda',
                'madya',
                'utama',
                'bukti_fisik'
            ]);
        });
    }
};

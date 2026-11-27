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
        Schema::table('skp_tahunan', function (Blueprint $table) {
            if (!Schema::hasColumn('skp_tahunan', 'master_kegiatan_id')) {
                $table->foreignId('master_kegiatan_id')->nullable()->after('tahun')->constrained('master_kegiatan')->nullOnDelete();
            }
            if (!Schema::hasColumn('skp_tahunan', 'kode_kegiatan')) {
                $table->string('kode_kegiatan', 50)->nullable()->after('master_kegiatan_id');
            }
            if (!Schema::hasColumn('skp_tahunan', 'tgl_skp')) {
                $table->date('tgl_skp')->nullable()->after('target_biaya');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('skp_tahunan', function (Blueprint $table) {
            if (Schema::hasColumn('skp_tahunan', 'master_kegiatan_id')) {
                $table->dropForeign(['master_kegiatan_id']);
                $table->dropColumn('master_kegiatan_id');
            }
            if (Schema::hasColumn('skp_tahunan', 'kode_kegiatan')) {
                $table->dropColumn('kode_kegiatan');
            }
            if (Schema::hasColumn('skp_tahunan', 'tgl_skp')) {
                $table->dropColumn('tgl_skp');
            }
        });
    }
};

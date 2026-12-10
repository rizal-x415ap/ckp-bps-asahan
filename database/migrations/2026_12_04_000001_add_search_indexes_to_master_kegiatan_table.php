<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_kegiatan', function (Blueprint $table) {
            $table->index('satuan', 'master_kegiatan_satuan_index');
        });

        DB::statement('ALTER TABLE master_kegiatan ADD FULLTEXT INDEX master_kegiatan_search_fulltext (nama_kegiatan, bukti_fisik)');
    }

    public function down(): void
    {
        Schema::table('master_kegiatan', function (Blueprint $table) {
            $table->dropIndex('master_kegiatan_satuan_index');
            $table->dropIndex('master_kegiatan_search_fulltext');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE ckp_penilaians MODIFY COLUMN status_realisasi ENUM('draft', 'diajukan', 'disetujui', 'ditolak') NOT NULL DEFAULT 'draft'");
        DB::statement("ALTER TABLE ckp_realisasis MODIFY COLUMN status ENUM('draft', 'diajukan', 'disetujui', 'revisi', 'ditolak') NOT NULL DEFAULT 'draft'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('ckp_penilaians')->where('status_realisasi', 'ditolak')->update(['status_realisasi' => 'draft']);
        DB::table('ckp_realisasis')->where('status', 'ditolak')->update(['status' => 'revisi']);

        DB::statement("ALTER TABLE ckp_penilaians MODIFY COLUMN status_realisasi ENUM('draft', 'diajukan', 'disetujui') NOT NULL DEFAULT 'draft'");
        DB::statement("ALTER TABLE ckp_realisasis MODIFY COLUMN status ENUM('draft', 'diajukan', 'disetujui', 'revisi') NOT NULL DEFAULT 'draft'");
    }
};

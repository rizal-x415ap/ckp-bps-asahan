<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skp_tahunan', function (Blueprint $table) {
            if (!Schema::hasColumn('skp_tahunan', 'tim_kerja_id')) {
                $table->foreignId('tim_kerja_id')
                    ->nullable()
                    ->after('tahun')
                    ->constrained('tim_kerjas')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('skp_tahunan', 'created_by')) {
                $table->foreignId('created_by')
                    ->nullable()
                    ->after('tim_kerja_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            $table->index(['user_id', 'tahun', 'tim_kerja_id'], 'skp_tahunan_user_tahun_tim_idx');
        });
    }

    public function down(): void
    {
        Schema::table('skp_tahunan', function (Blueprint $table) {
            $table->dropIndex('skp_tahunan_user_tahun_tim_idx');
            if (Schema::hasColumn('skp_tahunan', 'created_by')) {
                $table->dropConstrainedForeignId('created_by');
            }
            if (Schema::hasColumn('skp_tahunan', 'tim_kerja_id')) {
                $table->dropConstrainedForeignId('tim_kerja_id');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ckp_targets', function (Blueprint $table) {
            if (!Schema::hasColumn('ckp_targets', 'tim_kerja_id')) {
                $table->foreignId('tim_kerja_id')
                    ->nullable()
                    ->after('tahun')
                    ->constrained('tim_kerjas')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('ckp_targets', 'created_by')) {
                $table->foreignId('created_by')
                    ->nullable()
                    ->after('tim_kerja_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            $table->index(['user_id', 'bulan', 'tahun', 'tim_kerja_id'], 'ckp_targets_user_period_tim_idx');
        });
    }

    public function down(): void
    {
        Schema::table('ckp_targets', function (Blueprint $table) {
            $table->dropIndex('ckp_targets_user_period_tim_idx');
            if (Schema::hasColumn('ckp_targets', 'created_by')) {
                $table->dropConstrainedForeignId('created_by');
            }
            if (Schema::hasColumn('ckp_targets', 'tim_kerja_id')) {
                $table->dropConstrainedForeignId('tim_kerja_id');
            }
        });
    }
};

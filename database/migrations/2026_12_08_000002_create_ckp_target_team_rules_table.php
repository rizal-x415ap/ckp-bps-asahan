<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ckp_target_team_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leader_target_id')
                ->constrained('ckp_targets')
                ->cascadeOnDelete();
            $table->foreignId('tim_kerja_id')
                ->nullable()
                ->constrained('tim_kerjas')
                ->cascadeOnDelete();
            $table->text('uraian_kegiatan');
            $table->timestamps();

            $table->index('leader_target_id', 'cttr_leader_target_idx');
            $table->index('tim_kerja_id', 'cttr_tim_kerja_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ckp_target_team_rules');
    }
};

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
        Schema::create('ckp_target_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leader_target_id')->constrained('ckp_targets')->onDelete('cascade');
            $table->foreignId('member_target_id')->constrained('ckp_targets')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['leader_target_id', 'member_target_id'], 'ckp_target_links_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ckp_target_links');
    }
};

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
        Schema::table('fungsional_kontens', function (Blueprint $table) {
            $table->json('target_roles')->nullable()->after('is_system');
        });

        // Set initial values
        DB::table('fungsional_kontens')->where('slug', 'pak')->update([
            'target_roles' => json_encode(['fungsional'])
        ]);
        DB::table('fungsional_kontens')->whereIn('slug', ['peraturan', 'tunjangan', 'petunjuk'])->update([
            'target_roles' => json_encode(['semua'])
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fungsional_kontens', function (Blueprint $table) {
            $table->dropColumn('target_roles');
        });
    }
};

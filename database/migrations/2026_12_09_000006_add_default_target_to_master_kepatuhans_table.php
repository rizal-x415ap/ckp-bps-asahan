<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_kepatuhans', function (Blueprint $table) {
            $table->unsignedInteger('default_target')->default(20)->after('satuan');
        });

        $defaults = [
            1 => 21, // Tertib berpakaian
            2 => 2,  // Upacara/Apel
            3 => 4,  // Rapat
            4 => 2,  // Senam
            5 => 21, // Jam kerja setelah handkey pagi
        ];

        foreach ($defaults as $id => $target) {
            DB::table('master_kepatuhans')
                ->where('id', $id)
                ->update(['default_target' => $target]);
        }
    }

    public function down(): void
    {
        Schema::table('master_kepatuhans', function (Blueprint $table) {
            $table->dropColumn('default_target');
        });
    }
};

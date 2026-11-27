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
        Schema::table('fungsional_kontens', function (Blueprint $table) {
            $table->string('file_pdf')->nullable()->after('konten');
            $table->string('file_nama_asli')->nullable()->after('file_pdf');
            $table->unsignedBigInteger('file_ukuran')->nullable()->after('file_nama_asli');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fungsional_kontens', function (Blueprint $table) {
            $table->dropColumn(['file_pdf', 'file_nama_asli', 'file_ukuran']);
        });
    }
};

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
        Schema::table('users', function (Blueprint $table) {
            // Drop foreign keys if they exist
            if (Schema::hasColumn('users', 'unit_kerja_id')) {
                $table->dropForeign(['unit_kerja_id']);
            }
            if (Schema::hasColumn('users', 'golongan_id')) {
                $table->dropForeign(['golongan_id']);
            }
            if (Schema::hasColumn('users', 'jabatan_fungsional_id')) {
                $table->dropForeign(['jabatan_fungsional_id']);
            }

            // Drop unique constraints
            $table->dropUnique(['niplama']);
            $table->dropUnique(['nipbaru']);

            // Drop non-login employee profile columns
            $table->dropColumn([
                'niplama',
                'nipbaru',
                'gelar_depan',
                'gelar_belakang',
                'jabatan',
                'tim_kerja',
                'id_unitkerja',
                'unit_kerja_id',
                'golongan_id',
                'jabatan_fungsional_id',
                'status_pegawai',
                'status_fungsional',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('niplama', 18)->nullable()->unique()->after('id');
            $table->string('nipbaru', 25)->nullable()->unique()->after('niplama');
            $table->string('gelar_depan', 20)->nullable()->after('nipbaru');
            $table->string('gelar_belakang', 50)->nullable()->after('name');
            $table->string('jabatan', 150)->nullable()->after('password');
            $table->string('tim_kerja', 100)->nullable()->after('jabatan');
            $table->string('id_unitkerja', 10)->nullable()->after('tim_kerja');
            $table->foreignId('unit_kerja_id')->nullable()->after('id_unitkerja')->constrained('unit_kerja')->nullOnDelete();
            $table->foreignId('golongan_id')->nullable()->after('unit_kerja_id')->constrained('golongan')->nullOnDelete();
            $table->foreignId('jabatan_fungsional_id')->nullable()->after('golongan_id')->constrained('jabatan_fungsional')->nullOnDelete();
            $table->enum('status_pegawai', ['PNS', 'PPPK'])->default('PNS')->after('jabatan_fungsional_id');
            $table->boolean('status_fungsional')->default(true)->after('status_pegawai');
        });
    }
};

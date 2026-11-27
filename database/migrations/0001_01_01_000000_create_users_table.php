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
        Schema::create('unit_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama_pendek', 30);
            $table->string('nama_panjang', 100);
            $table->timestamps();
        });

        Schema::create('golongan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama_golongan', 20);
            $table->string('pangkat', 60);
            $table->timestamps();
        });

        Schema::create('jabatan_fungsional', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 15)->unique();
            $table->string('nama_jabatan', 100);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('niplama', 18)->nullable()->unique();
            $table->string('nipbaru', 25)->nullable()->unique();
            $table->string('gelar_depan', 20)->nullable();
            $table->string('name', 100);
            $table->string('gelar_belakang', 50)->nullable();
            $table->string('username', 50)->unique();
            $table->string('email', 100)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('jabatan', 150)->nullable();
            $table->string('tim_kerja', 100)->nullable();
            $table->string('id_unitkerja', 5)->default('1');
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja')->nullOnDelete();
            $table->foreignId('golongan_id')->nullable()->constrained('golongan')->nullOnDelete();
            $table->foreignId('jabatan_fungsional_id')->nullable()->constrained('jabatan_fungsional')->nullOnDelete();
            $table->string('status_pegawai', 20)->default('PNS');
            $table->boolean('status_fungsional')->default(true);
            $table->enum('role', ['admin', 'kepala', 'kasi', 'staf', 'ksk'])->default('staf');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
        Schema::dropIfExists('jabatan_fungsional');
        Schema::dropIfExists('golongan');
        Schema::dropIfExists('unit_kerja');
    }
};

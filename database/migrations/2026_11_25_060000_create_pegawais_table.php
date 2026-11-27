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
        Schema::create('pegawais', function (Blueprint $table) {
            $table->id();
            // Setiap pegawai wajib terhubung ke 1 akun user login (1-to-1)
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade')->unique();
            $table->string('niplama', 18)->unique();
            $table->string('nipbaru', 25)->unique();
            $table->string('gelar_depan', 20)->nullable();
            $table->string('nama', 100);
            $table->string('gelar_belakang', 50)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('jabatan', 150)->nullable();
            $table->string('tim_kerja', 100)->nullable();
            $table->string('id_unitkerja', 5)->default('1');
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja')->nullOnDelete();
            $table->foreignId('golongan_id')->nullable()->constrained('golongan')->nullOnDelete();
            $table->foreignId('jabatan_fungsional_id')->nullable()->constrained('jabatan_fungsional')->nullOnDelete();
            $table->string('status_pegawai', 20)->default('PNS');
            $table->boolean('status_fungsional')->default(true);
            $table->timestamps();
        });

        // Migrasi seluruh pegawai ASN eksisting dari tabel users ke tabel pegawais
        $realEmployees = DB::table('users')
            ->where(function ($q) {
                $q->where('role', '!=', 'admin')
                  ->orWhere('niplama', '!=', '0000000');
            })
            ->whereNotNull('niplama')
            ->where('niplama', '!=', '0000000')
            ->get();

        foreach ($realEmployees as $u) {
            DB::table('pegawais')->insert([
                'user_id' => $u->id,
                'niplama' => $u->niplama,
                'nipbaru' => $u->nipbaru,
                'gelar_depan' => $u->gelar_depan,
                'nama' => $u->name,
                'gelar_belakang' => $u->gelar_belakang,
                'email' => $u->email,
                'jabatan' => $u->jabatan,
                'tim_kerja' => $u->tim_kerja,
                'id_unitkerja' => $u->id_unitkerja ?? '1',
                'unit_kerja_id' => $u->unit_kerja_id,
                'golongan_id' => $u->golongan_id,
                'jabatan_fungsional_id' => $u->jabatan_fungsional_id,
                'status_pegawai' => $u->status_pegawai ?? 'PNS',
                'status_fungsional' => (bool) ($u->status_fungsional ?? true),
                'created_at' => $u->created_at ?? now(),
                'updated_at' => $u->updated_at ?? now(),
            ]);
        }

        // Bersihkan NIP dummy pada akun admin murni agar tabel users bersih
        DB::table('users')->where('role', 'admin')->where('niplama', '0000000')->update([
            'niplama' => null,
            'nipbaru' => null,
            'tim_kerja' => null,
            'jabatan' => 'Administrator Sistem',
            'unit_kerja_id' => null,
            'golongan_id' => null,
            'jabatan_fungsional_id' => null,
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pegawais');
    }
};

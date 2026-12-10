<?php

use App\Models\JabatanFungsional;
use App\Models\MasterBebanKerja;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_beban_kerja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jabatan_fungsional_id')
                ->nullable()
                ->constrained('jabatan_fungsional')
                ->nullOnDelete();
            $table->decimal('batas_bawah', 8, 4)->nullable();
            $table->decimal('batas_atas', 8, 4)->nullable();
            $table->decimal('poin', 5, 2)->default(10.00);
            $table->integer('urutan')->default(0);
            $table->timestamps();

            $table->index(['jabatan_fungsional_id', 'urutan'], 'mbk_jf_urutan_index');
        });

        // Isi default interval untuk Default (null) & 6 jenjang utama
        MasterBebanKerja::resetToDefault(null);

        $jabatans = JabatanFungsional::whereIn('kode', MasterBebanKerja::TARGET_KODE_JENJANG)->get();
        foreach ($jabatans as $jf) {
            MasterBebanKerja::resetToDefault($jf->id);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('master_beban_kerja');
    }
};

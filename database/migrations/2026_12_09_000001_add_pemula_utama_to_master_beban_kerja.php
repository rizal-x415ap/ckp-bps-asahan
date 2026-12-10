<?php

use App\Models\JabatanFungsional;
use App\Models\MasterBebanKerja;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $targets = [
            'A0101' => 'Pelaksana Pemula',
            'A0108' => 'Utama',
        ];

        foreach ($targets as $kode => $nama) {
            $jf = JabatanFungsional::firstOrCreate(
                ['kode' => $kode],
                ['nama_jabatan' => $nama]
            );

            if (MasterBebanKerja::where('jabatan_fungsional_id', $jf->id)->doesntExist()) {
                MasterBebanKerja::resetToDefault($jf->id);
            }
        }
    }

    public function down(): void
    {
        $jfIds = JabatanFungsional::whereIn('kode', ['A0101', 'A0108'])->pluck('id');
        if ($jfIds->isNotEmpty()) {
            MasterBebanKerja::whereIn('jabatan_fungsional_id', $jfIds)->delete();
        }
    }
};

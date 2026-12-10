<?php

use App\Models\JabatanFungsional;
use App\Models\MasterBebanKerja;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $jfIds = JabatanFungsional::whereIn('kode', ['A0101', 'A0108'])->pluck('id');
        if ($jfIds->isNotEmpty()) {
            MasterBebanKerja::whereIn('jabatan_fungsional_id', $jfIds)->delete();
        }
    }

    public function down(): void
    {
        $jabatans = JabatanFungsional::whereIn('kode', ['A0101', 'A0108'])->get();
        foreach ($jabatans as $jf) {
            if (MasterBebanKerja::where('jabatan_fungsional_id', $jf->id)->doesntExist()) {
                MasterBebanKerja::resetToDefault($jf->id);
            }
        }
    }
};

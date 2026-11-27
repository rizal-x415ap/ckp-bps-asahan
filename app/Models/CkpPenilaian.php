<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CkpPenilaian extends Model
{
    use HasFactory;

    protected $table = 'ckp_penilaians';

    protected $fillable = [
        'user_id',
        'penilai_id',
        'bulan',
        'tahun',
        'rata_kualitas',
        'capaian_kinerja',
        'capaian_kepatuhan',
        'total_angka_kredit',
        'status_target',
        'status_realisasi',
        'tgl_disetujui_target',
        'tgl_disetujui_realisasi',
        'catatan_atasan',
    ];

    protected $casts = [
        'rata_kualitas' => 'decimal:2',
        'capaian_kinerja' => 'decimal:2',
        'capaian_kepatuhan' => 'decimal:2',
        'total_angka_kredit' => 'decimal:4',
        'tgl_disetujui_target' => 'date',
        'tgl_disetujui_realisasi' => 'date',
        'bulan' => 'integer',
        'tahun' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function penilai()
    {
        return $this->belongsTo(User::class, 'penilai_id');
    }
}

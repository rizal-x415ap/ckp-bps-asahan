<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CkpRealisasi extends Model
{
    use HasFactory;

    protected $table = 'ckp_realisasis';

    protected $fillable = [
        'ckp_target_id',
        'user_id',
        'niplama',
        'bulan',
        'tahun',
        'realisasi_kuantitas',
        'persen_kuantitas',
        'kualitas',
        'angka_kredit_riil',
        'kode_butir',
        'keterangan',
        'status',
        'catatan_penilai',
    ];

    protected $casts = [
        'realisasi_kuantitas' => 'decimal:2',
        'persen_kuantitas' => 'decimal:2',
        'kualitas' => 'decimal:2',
        'angka_kredit_riil' => 'decimal:4',
        'bulan' => 'integer',
        'tahun' => 'integer',
    ];

    public function target()
    {
        return $this->belongsTo(CkpTarget::class, 'ckp_target_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

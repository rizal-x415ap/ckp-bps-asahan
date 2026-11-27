<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CkpTarget extends Model
{
    use HasFactory;

    protected $table = 'ckp_targets';

    protected $fillable = [
        'user_id',
        'niplama',
        'bulan',
        'tahun',
        'master_kegiatan_id',
        'uraian_kegiatan',
        'satuan',
        'target_kuantitas',
        'angka_kredit',
        'kode_butir',
        'jenis',
        'status',
        'keterangan',
    ];

    protected $casts = [
        'target_kuantitas' => 'decimal:2',
        'angka_kredit' => 'decimal:4',
        'bulan' => 'integer',
        'tahun' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function masterKegiatan()
    {
        return $this->belongsTo(MasterKegiatan::class, 'master_kegiatan_id');
    }

    public function realisasi()
    {
        return $this->hasOne(CkpRealisasi::class, 'ckp_target_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UnitKerja extends Model
{
    use HasFactory;

    protected $table = 'unit_kerja';

    protected $fillable = [
        'kode',
        'nama_pendek',
        'nama_panjang',
    ];

    public function pegawais()
    {
        return $this->hasMany(Pegawai::class, 'unit_kerja_id');
    }

    public function users()
    {
        return $this->hasManyThrough(User::class, Pegawai::class, 'unit_kerja_id', 'id', 'id', 'user_id');
    }

    public function kegiatan()
    {
        return $this->hasMany(MasterKegiatan::class, 'id_unitkerja', 'kode');
    }
}

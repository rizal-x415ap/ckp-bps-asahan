<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JabatanFungsional extends Model
{
    use HasFactory;

    protected $table = 'jabatan_fungsional';

    protected $fillable = [
        'kode',
        'nama_jabatan',
    ];

    public function pegawais()
    {
        return $this->hasMany(Pegawai::class, 'jabatan_fungsional_id');
    }

    public function users()
    {
        return $this->hasManyThrough(User::class, Pegawai::class, 'jabatan_fungsional_id', 'id', 'id', 'user_id');
    }

    public function bebanKerjaIntervals()
    {
        return $this->hasMany(MasterBebanKerja::class, 'jabatan_fungsional_id')
            ->orderBy('urutan', 'asc');
    }
}

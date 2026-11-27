<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Golongan extends Model
{
    use HasFactory;

    protected $table = 'golongan';

    protected $fillable = [
        'kode',
        'nama_golongan',
        'pangkat',
    ];

    public function pegawais()
    {
        return $this->hasMany(Pegawai::class, 'golongan_id');
    }

    public function users()
    {
        return $this->hasManyThrough(User::class, Pegawai::class, 'golongan_id', 'id', 'id', 'user_id');
    }
}

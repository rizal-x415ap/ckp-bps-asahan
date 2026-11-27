<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pegawai extends Model
{
    use HasFactory;

    protected $table = 'pegawais';

    protected $fillable = [
        'user_id',
        'niplama',
        'nipbaru',
        'gelar_depan',
        'nama',
        'gelar_belakang',
        'email',
        'jabatan',
        'tim_kerja',
        'id_unitkerja',
        'unit_kerja_id',
        'golongan_id',
        'jabatan_fungsional_id',
        'status_pegawai',
        'status_fungsional',
    ];

    protected $casts = [
        'status_fungsional' => 'boolean',
    ];

    protected $appends = [
        'nama_lengkap',
        'name',
    ];

    /**
     * Relasi ke akun User (1-to-1)
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke Unit Kerja
     */
    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    /**
     * Relasi ke Golongan
     */
    public function golongan()
    {
        return $this->belongsTo(Golongan::class, 'golongan_id');
    }

    /**
     * Relasi ke Jenjang Jabatan Fungsional
     */
    public function jabatanFungsional()
    {
        return $this->belongsTo(JabatanFungsional::class, 'jabatan_fungsional_id');
    }

    /**
     * Relasi ke Master Tim Kerja
     */
    public function timKerjaDetail()
    {
        return $this->belongsTo(TimKerja::class, 'tim_kerja', 'nama_tim');
    }

    /**
     * Accessor: Nama Lengkap beserta gelar depan & belakang
     */
    public function getNamaLengkapAttribute(): string
    {
        $depan = !empty($this->gelar_depan) ? trim($this->gelar_depan) . ' ' : '';
        $belakang = !empty($this->gelar_belakang) ? ', ' . trim($this->gelar_belakang) : '';
        return $depan . $this->nama . $belakang;
    }

    /**
     * Alias attribute 'name' agar seragam dengan user->name
     */
    public function getNameAttribute(): string
    {
        return $this->nama;
    }
}

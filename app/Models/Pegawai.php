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
     * Relasi ke Master Tim Kerja (legacy kolom tunggal)
     */
    public function timKerjaDetail()
    {
        return $this->belongsTo(TimKerja::class, 'tim_kerja', 'nama_tim');
    }

    /**
     * Relasi Many-to-Many ke Master Tim Kerja (Multi-Tim)
     */
    public function timKerjas()
    {
        return $this->belongsToMany(TimKerja::class, 'pegawai_tim_kerja', 'pegawai_id', 'tim_kerja_id')
            ->withTimestamps()
            ->orderBy('urutan', 'asc')
            ->orderBy('nama_tim', 'asc');
    }

    /**
     * Daftar nama tim yang diikuti pegawai (dari tabel pivot + fallback legacy tim_kerja)
     */
    public function getTimKerjaListAttribute(): array
    {
        $teams = $this->relationLoaded('timKerjas')
            ? $this->timKerjas
            : $this->timKerjas()->get();

        if ($teams->isNotEmpty()) {
            return $teams->pluck('nama_tim')->filter()->unique()->values()->all();
        }

        if (!empty($this->tim_kerja) && $this->tim_kerja !== '-') {
            return [$this->tim_kerja];
        }

        return [];
    }

    /**
     * Gabungan nama tim kerja untuk tampilan UI
     */
    public function getTimKerjaDisplayAttribute(): string
    {
        $list = $this->tim_kerja_list;
        return count($list) > 0 ? implode(', ', $list) : '-';
    }

    /**
     * Sinkronkan kolom legacy pegawais.tim_kerja berdasarkan keanggotaan pivot pegawai_tim_kerja
     */
    public function syncPrimaryTimKerja(): void
    {
        $teams = $this->timKerjas()->orderBy('urutan', 'asc')->orderBy('nama_tim', 'asc')->get();

        if ($teams->isEmpty()) {
            $primary = '-';
        } else {
            // Prioritaskan tim yang dipimpin jika pegawai merupakan ketua dari salah satu tim yang diikuti
            $ledMatch = $this->user_id
                ? $teams->first(fn($t) => (int) $t->ketua_id === (int) $this->user_id)
                : null;
            $primary = $ledMatch ? $ledMatch->nama_tim : $teams->first()->nama_tim;
        }

        if ($this->tim_kerja !== $primary) {
            $this->tim_kerja = $primary;
            $this->save();
        }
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

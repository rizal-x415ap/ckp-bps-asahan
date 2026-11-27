<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PerilakuKerja extends Model
{
    use HasFactory;

    protected $table = 'perilaku_kerjas';

    protected $fillable = [
        'user_id',
        'penilai_id',
        'tahun',
        'orientasi_pelayanan',
        'integritas',
        'komitmen',
        'disiplin',
        'kerjasama',
        'kepemimpinan',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function penilai()
    {
        return $this->belongsTo(User::class, 'penilai_id');
    }

    public function getNilaiRataRataAttribute(): float
    {
        $elements = [
            $this->orientasi_pelayanan,
            $this->integritas,
            $this->komitmen,
            $this->disiplin,
            $this->kerjasama,
        ];
        if ($this->kepemimpinan !== null && $this->kepemimpinan > 0) {
            $elements[] = $this->kepemimpinan;
        }

        return count($elements) > 0 ? round(array_sum($elements) / count($elements), 2) : 0.0;
    }

    public function getKategoriAttribute(): string
    {
        $avg = $this->nilai_rata_rata;
        if ($avg >= 91) return 'Sangat Baik';
        if ($avg >= 76) return 'Baik';
        if ($avg >= 61) return 'Cukup';
        if ($avg >= 51) return 'Kurang';
        return 'Buruk';
    }
}

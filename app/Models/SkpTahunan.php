<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkpTahunan extends Model
{
    use HasFactory;

    protected $table = 'skp_tahunan';

    protected $fillable = [
        'user_id',
        'tahun',
        'tim_kerja_id',
        'created_by',
        'master_kegiatan_id',
        'kode_kegiatan',
        'kegiatan_tugas_jabatan',
        'angka_kredit',
        'target_kuantitas',
        'satuan_kuantitas',
        'target_kualitas',
        'target_waktu',
        'satuan_waktu',
        'target_biaya',
        'tgl_skp',
        'status',
        'approved_by',
        'approved_at',
        'catatan_approval',
    ];

    protected $casts = [
        'angka_kredit' => 'decimal:4',
        'target_kuantitas' => 'decimal:2',
        'target_kualitas' => 'decimal:2',
        'target_biaya' => 'decimal:2',
        'target_waktu' => 'integer',
        'tahun' => 'integer',
        'tgl_skp' => 'date',
        'approved_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function timKerja()
    {
        return $this->belongsTo(TimKerja::class, 'tim_kerja_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function masterKegiatan()
    {
        return $this->belongsTo(MasterKegiatan::class, 'master_kegiatan_id');
    }

    /**
     * Total Angka Kredit = Satuan AK * Target Kuantitas
     */
    public function getTotalAngkaKreditAttribute(): float
    {
        return (float) ($this->angka_kredit * $this->target_kuantitas);
    }

    /**
     * Kode kegiatan tampilan (dari skp_tahunan atau relasi master kegiatan)
     */
    public function getKodeKegiatanDisplayAttribute(): string
    {
        if (!empty($this->kode_kegiatan)) {
            return $this->kode_kegiatan;
        }

        if ($this->masterKegiatan && !empty($this->masterKegiatan->kode_kegiatan)) {
            return $this->masterKegiatan->kode_kegiatan;
        }

        return '-';
    }
}

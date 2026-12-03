<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimKerja extends Model
{
    use HasFactory;

    protected $table = 'tim_kerjas';

    protected $fillable = [
        'nama_tim',
        'singkatan',
        'keterangan',
        'ketua_id',
        'urutan',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'urutan' => 'integer',
    ];

    /**
     * Boot model events untuk sinkronisasi role ketua tim
     */
    protected static function booted(): void
    {
        static::created(function (TimKerja $timKerja) {
            if ($timKerja->ketua_id) {
                static::promoteKetuaToKasi((int) $timKerja->ketua_id, $timKerja->nama_tim);
            }
        });

        static::updating(function (TimKerja $timKerja) {
            if ($timKerja->isDirty('ketua_id')) {
                $newKetuaId = $timKerja->ketua_id ? (int) $timKerja->ketua_id : null;
                $oldKetuaId = $timKerja->getOriginal('ketua_id') ? (int) $timKerja->getOriginal('ketua_id') : null;

                if ($newKetuaId) {
                    static::promoteKetuaToKasi($newKetuaId, $timKerja->nama_tim);
                }

                if ($oldKetuaId && $oldKetuaId !== $newKetuaId) {
                    static::syncOldKetuaRole($oldKetuaId, (int) $timKerja->id);
                }
            }
        });

        static::deleted(function (TimKerja $timKerja) {
            if ($timKerja->ketua_id) {
                static::syncOldKetuaRole((int) $timKerja->ketua_id, (int) $timKerja->id);
            }
        });
    }

    /**
     * Promosikan user menjadi role 'kasi' saat ditunjuk sebagai ketua tim
     */
    public static function promoteKetuaToKasi(int $userId, ?string $namaTim = null): void
    {
        $user = User::find($userId);
        if (!$user) {
            return;
        }

        // Jangan ubah jika role adalah admin atau kepala
        if (!in_array($user->role, ['admin', 'kepala'])) {
            if ($user->role !== 'kasi') {
                $user->update(['role' => 'kasi']);
            }
        }

        // Sinkronkan tim_kerja pegawai jika belum ada atau kosong
        if ($namaTim && $user->pegawai) {
            if (empty($user->pegawai->tim_kerja) || $user->pegawai->tim_kerja === '-') {
                $user->pegawai->update(['tim_kerja' => $namaTim]);
            }
        }
    }

    /**
     * Kembalikan role ketua lama menjadi staf jika tidak memimpin tim lain dan bukan Kasubbag
     */
    public static function syncOldKetuaRole(int $userId, ?int $exceptTimId = null): void
    {
        $user = User::find($userId);
        if (!$user || in_array($user->role, ['admin', 'kepala'])) {
            return;
        }

        $query = static::where('ketua_id', $userId);
        if ($exceptTimId) {
            $query->where('id', '!=', $exceptTimId);
        }

        $isStillKetua = $query->exists();
        if (!$isStillKetua && $user->role === 'kasi') {
            $isKasubbag = str_contains(strtolower($user->pegawai?->jabatan ?? ''), 'kepala subbagian');
            if (!$isKasubbag) {
                $user->update(['role' => 'staf']);
            }
        }
    }

    /**
     * Ketua / Koordinator Tim Kerja
     */
    public function ketua()
    {
        return $this->belongsTo(User::class, 'ketua_id');
    }

    /**
     * Anggota tim kerja melalui tabel pivot multi-tim (pegawai_tim_kerja)
     */
    public function anggota()
    {
        return $this->belongsToMany(Pegawai::class, 'pegawai_tim_kerja', 'tim_kerja_id', 'pegawai_id')
            ->withTimestamps();
    }

    /**
     * Akun User anggota tim kerja via Pegawai (Multi-Tim)
     */
    public function anggotaUsers()
    {
        return User::whereHas('pegawai.timKerjas', function ($q) {
            $q->where('tim_kerjas.id', $this->id);
        });
    }

    /**
     * Scope query untuk tim kerja yang aktif
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}

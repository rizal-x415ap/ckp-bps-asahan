<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Relasi 1-to-1 ke Pegawai
    public function pegawai()
    {
        return $this->hasOne(Pegawai::class, 'user_id');
    }

    public function isPegawai(): bool
    {
        return $this->pegawai !== null;
    }

    // Accessor: Nama Lengkap beserta gelar
    public function getNamaLengkapAttribute(): string
    {
        if ($this->pegawai) {
            return $this->pegawai->nama_lengkap;
        }
        return $this->name ?? '';
    }

    // Accessor delegasi ke Pegawai
    public function getNipbaruAttribute(): ?string
    {
        return $this->pegawai?->nipbaru;
    }

    public function getNiplamaAttribute(): ?string
    {
        return $this->pegawai?->niplama;
    }

    public function getGelarDepanAttribute(): ?string
    {
        return $this->pegawai?->gelar_depan;
    }

    public function getGelarBelakangAttribute(): ?string
    {
        return $this->pegawai?->gelar_belakang;
    }

    public function getTimKerjaAttribute(): ?string
    {
        return $this->pegawai?->tim_kerja;
    }

    public function getJabatanAttribute(): ?string
    {
        return $this->pegawai?->jabatan;
    }

    public function getGolonganIdAttribute(): ?int
    {
        return $this->pegawai?->golongan_id;
    }

    public function getUnitKerjaIdAttribute(): ?int
    {
        return $this->pegawai?->unit_kerja_id;
    }

    public function getIdUnitkerjaAttribute(): ?string
    {
        return $this->pegawai?->id_unitkerja;
    }

    public function getJabatanFungsionalIdAttribute(): ?int
    {
        return $this->pegawai?->jabatan_fungsional_id;
    }

    public function getStatusPegawaiAttribute(): ?string
    {
        return $this->pegawai?->status_pegawai;
    }

    public function getStatusFungsionalAttribute(): bool
    {
        return (bool) ($this->pegawai?->status_fungsional ?? false);
    }

    // Accessor: Label Role
    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            'admin' => 'Administrator',
            'kepala' => 'Kepala BPS',
            'kasi' => 'Kasubbag / Ketua Tim',
            'staf' => 'Staf / Fungsional',
            'ksk' => 'KSK',
            default => 'Staf',
        };
    }

    // Role helpers
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isKepala(): bool
    {
        return $this->role === 'kepala';
    }

    public function isKasi(): bool
    {
        return $this->role === 'kasi';
    }

    public function isStaf(): bool
    {
        return $this->role === 'staf';
    }

    public function isKsk(): bool
    {
        return $this->role === 'ksk';
    }

    public function isFungsional(): bool
    {
        return (bool) ($this->pegawai?->status_fungsional ?? $this->status_fungsional);
    }

    public function isPenilai(): bool
    {
        return in_array($this->role, ['kepala', 'kasi', 'admin']);
    }

    /**
     * Memeriksa apakah user berhak menilai dan menyetujui target/realisasi dari pegawai target
     */
    public function canApproveOrEvaluate(User $targetUser): bool
    {
        if ($this->id === $targetUser->id) {
            return false;
        }

        // Hanya pegawai yang dapat dinilai / disetujui kinerjanya
        if (!$targetUser->isPegawai()) {
            return false;
        }

        if ($this->isAdmin() || $this->isKepala()) {
            return true;
        }

        if ($this->isKasi()) {
            if ($targetUser->isKepala()) {
                return false;
            }

            $myTim = $this->tim_kerja;
            $targetTim = $targetUser->tim_kerja;
            $ledTeams = TimKerja::where('ketua_id', $this->id)->pluck('nama_tim')->filter()->all();

            if (!empty($targetTim) && $targetTim !== '-') {
                if ($targetTim === $myTim || in_array($targetTim, $ledTeams)) {
                    return true;
                }
            }

            $myUnit = $this->unit_kerja_id;
            $targetUnit = $targetUser->unit_kerja_id;

            if (!empty($myUnit) && !empty($targetUnit)) {
                return (string) $targetUnit === (string) $myUnit;
            }
        }

        return false;
    }

    /**
     * Scope untuk mengambil daftar anggota tim / bawahan yang dapat dinilai
     */
    public function scopeSubordinatesFor($query, User $penilai)
    {
        // Hanya sertakan user yang tercatat sebagai Pegawai
        $query->whereHas('pegawai');

        if ($penilai->isAdmin() || $penilai->isKepala()) {
            return $query->where('id', '!=', $penilai->id);
        }

        if ($penilai->isKasi()) {
            $myTim = $penilai->tim_kerja;
            $myUnit = $penilai->unit_kerja_id;
            $ledTeams = TimKerja::where('ketua_id', $penilai->id)->pluck('nama_tim')->filter()->all();

            return $query->where('id', '!=', $penilai->id)
                ->where('role', '!=', 'kepala')
                ->where(function ($q) use ($myTim, $myUnit, $ledTeams) {
                    $q->whereHas('pegawai', function ($pq) use ($myTim, $ledTeams, $myUnit) {
                        $pq->where(function ($tpq) use ($myTim, $ledTeams, $myUnit) {
                            $hasCondition = false;
                            if (!empty($myTim) && $myTim !== '-') {
                                $tpq->where('tim_kerja', $myTim);
                                $hasCondition = true;
                            }
                            if (!empty($ledTeams)) {
                                if ($hasCondition) {
                                    $tpq->orWhereIn('tim_kerja', $ledTeams);
                                } else {
                                    $tpq->whereIn('tim_kerja', $ledTeams);
                                    $hasCondition = true;
                                }
                            }
                            if (!$hasCondition && !empty($myUnit)) {
                                $tpq->where('unit_kerja_id', $myUnit);
                            }
                        });
                    });
                });
        }

        return $query->whereRaw('1 = 0');
    }

    // Relationships (via Pegawai)
    public function unitKerja()
    {
        return $this->hasOneThrough(
            UnitKerja::class,
            Pegawai::class,
            'user_id',
            'id',
            'id',
            'unit_kerja_id'
        );
    }

    public function golongan()
    {
        return $this->hasOneThrough(
            Golongan::class,
            Pegawai::class,
            'user_id',
            'id',
            'id',
            'golongan_id'
        );
    }

    public function jabatanFungsional()
    {
        return $this->hasOneThrough(
            JabatanFungsional::class,
            Pegawai::class,
            'user_id',
            'id',
            'id',
            'jabatan_fungsional_id'
        );
    }

    public function timKerjaDetail()
    {
        return $this->hasOneThrough(
            TimKerja::class,
            Pegawai::class,
            'user_id',
            'nama_tim',
            'id',
            'tim_kerja'
        );
    }

    public function ckpTargets()
    {
        return $this->hasMany(CkpTarget::class, 'user_id');
    }

    public function ckpRealisasis()
    {
        return $this->hasMany(CkpRealisasi::class, 'user_id');
    }

    public function ckpPenilaians()
    {
        return $this->hasMany(CkpPenilaian::class, 'user_id');
    }

    public function ckpKepatuhans()
    {
        return $this->hasMany(CkpKepatuhan::class, 'user_id');
    }

    public function skpTahunans()
    {
        return $this->hasMany(SkpTahunan::class, 'user_id');
    }

    public function perilakuKerjas()
    {
        return $this->hasMany(PerilakuKerja::class, 'user_id');
    }
}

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
        'can_assess_kepatuhan',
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
            'can_assess_kepatuhan' => 'boolean',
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

    public function getTimKerjaListAttribute(): array
    {
        return $this->pegawai ? $this->pegawai->tim_kerja_list : [];
    }

    public function getTimKerjaDisplayAttribute(): string
    {
        return $this->pegawai ? $this->pegawai->tim_kerja_display : '-';
    }

    public function getLedTimKerjaDisplayAttribute(): string
    {
        $led = TimKerja::where('ketua_id', $this->id)
            ->orderBy('urutan', 'asc')
            ->orderBy('nama_tim', 'asc')
            ->pluck('nama_tim')
            ->filter()
            ->values();

        if ($led->isNotEmpty()) {
            return $led->implode(', ');
        }

        return $this->tim_kerja_display;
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
            'kasi' => 'Ketua Tim',
            'staf' => 'Anggota Tim',
            default => 'Anggota Tim',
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

    public function isFungsional(): bool
    {
        return (bool) ($this->pegawai?->status_fungsional ?? $this->status_fungsional);
    }

    public function isPenilai(): bool
    {
        return in_array($this->role, ['kepala', 'kasi', 'admin']);
    }

    /**
     * Apakah user boleh membuka menu Penilaian Kepatuhan
     * (Hanya role Kepala atau user yang diberi akses Penilai Kepatuhan)
     */
    public function canAccessKepatuhan(): bool
    {
        return $this->isKepala() || (bool) $this->can_assess_kepatuhan;
    }

    /**
     * Apakah user memiliki akses penuh menilai kepatuhan seluruh pegawai
     */
    public function canAssessAllKepatuhan(): bool
    {
        return $this->isKepala() || (bool) $this->can_assess_kepatuhan;
    }

    /**
     * Apakah user berhak menilai kepatuhan dari pegawai target tertentu
     */
    public function canAssessKepatuhanFor(User $targetUser): bool
    {
        if (!$targetUser->isPegawai()) {
            return false;
        }

        if ($this->can_assess_kepatuhan) {
            return true;
        }

        if ($this->isKepala()) {
            return $this->id !== $targetUser->id;
        }

        return false;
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

            $ledTeams = TimKerja::where('ketua_id', $this->id)->get(['id', 'nama_tim']);

            if ($ledTeams->isNotEmpty()) {
                $ledIds = $ledTeams->pluck('id')->all();
                $ledNames = $ledTeams->pluck('nama_tim')->filter()->all();

                if ($targetUser->pegawai->timKerjas()->whereIn('tim_kerjas.id', $ledIds)->exists()) {
                    return true;
                }

                $targetTim = $targetUser->tim_kerja;
                if (!empty($targetTim) && $targetTim !== '-' && in_array($targetTim, $ledNames)) {
                    return true;
                }

                return false;
            }

            // Fallback jika Kasi belum ditunjuk sebagai ketua_id pada tabel tim_kerjas
            $myTim = $this->tim_kerja;
            if (!empty($myTim) && $myTim !== '-') {
                if (in_array($myTim, $targetUser->tim_kerja_list) || $targetUser->tim_kerja === $myTim) {
                    return true;
                }
                return false;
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
            $ledTeams = TimKerja::where('ketua_id', $penilai->id)->get(['id', 'nama_tim']);

            return $query->where('id', '!=', $penilai->id)
                ->where('role', '!=', 'kepala')
                ->whereHas('pegawai', function ($pq) use ($penilai, $ledTeams) {
                    if ($ledTeams->isNotEmpty()) {
                        $ledIds = $ledTeams->pluck('id')->all();
                        $ledNames = $ledTeams->pluck('nama_tim')->filter()->all();
                        $pq->where(function ($subQ) use ($ledIds, $ledNames) {
                            $subQ->whereHas('timKerjas', fn($tq) => $tq->whereIn('tim_kerjas.id', $ledIds));
                            if (!empty($ledNames)) {
                                $subQ->orWhereIn('tim_kerja', $ledNames);
                            }
                        });
                    } else {
                        $myTim = $penilai->tim_kerja;
                        $myUnit = $penilai->unit_kerja_id;
                        if (!empty($myTim) && $myTim !== '-') {
                            $pq->where(function ($subQ) use ($myTim) {
                                $subQ->whereHas('timKerjas', fn($tq) => $tq->where('nama_tim', $myTim))
                                     ->orWhere('tim_kerja', $myTim);
                            });
                        } elseif (!empty($myUnit)) {
                            $pq->where('unit_kerja_id', $myUnit);
                        } else {
                            $pq->whereRaw('1 = 0');
                        }
                    }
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

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CkpKepatuhan extends Model
{
    use HasFactory;

    protected $table = 'ckp_kepatuhans';

    protected $fillable = [
        'user_id',
        'master_kepatuhan_id',
        'bulan',
        'tahun',
        'target',
        'realisasi',
        'status',
        'creator_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function masterKepatuhan()
    {
        return $this->belongsTo(MasterKepatuhan::class, 'master_kepatuhan_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function getPersentaseAttribute(): float
    {
        if ($this->target <= 0) {
            return 0.0;
        }
        return round(($this->realisasi / $this->target) * 100, 2);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            '1' => 'Disetujui',
            default => 'Pending',
        };
    }

    /**
     * Inisialisasi indikator kepatuhan default untuk pegawai pada bulan/tahun tertentu.
     */
    public static function ensureDefaultsForUser(int $userId, int $bulan, int $tahun, ?int $creatorId = null): void
    {
        $masters = MasterKepatuhan::orderBy('id', 'asc')->get();

        foreach ($masters as $mk) {
            static::firstOrCreate(
                [
                    'user_id' => $userId,
                    'bulan' => $bulan,
                    'tahun' => $tahun,
                    'master_kepatuhan_id' => $mk->id,
                ],
                [
                    'target' => $mk->default_target ?? 20,
                    'realisasi' => 0,
                    'status' => '0',
                    'creator_id' => $creatorId,
                ]
            );
        }
    }
}

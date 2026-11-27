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
}

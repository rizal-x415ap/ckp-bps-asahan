<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CkpTargetTeamRule extends Model
{
    use HasFactory;

    protected $table = 'ckp_target_team_rules';

    protected $fillable = [
        'leader_target_id',
        'tim_kerja_id',
        'uraian_kegiatan',
    ];

    public function leaderTarget()
    {
        return $this->belongsTo(CkpTarget::class, 'leader_target_id');
    }

    public function timKerja()
    {
        return $this->belongsTo(TimKerja::class, 'tim_kerja_id');
    }
}

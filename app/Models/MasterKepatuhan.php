<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterKepatuhan extends Model
{
    use HasFactory;

    protected $table = 'master_kepatuhans';

    protected $fillable = [
        'ket',
        'satuan',
        'default_target',
    ];

    protected $casts = [
        'default_target' => 'integer',
    ];

    public function ckpKepatuhans()
    {
        return $this->hasMany(CkpKepatuhan::class, 'master_kepatuhan_id');
    }
}

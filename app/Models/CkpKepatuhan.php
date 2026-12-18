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

    /**
     * Sinkronisasi ringkasan kepatuhan & capaian kinerja pada CkpPenilaian.
     */
    public static function syncPenilaianSummary(int $userId, int $bulan, int $tahun): void
    {
        $allKep = static::where('user_id', $userId)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get();

        $totalPersenKepatuhan = 0.0;
        foreach ($allKep as $k) {
            $tKep = (float) $k->target;
            $rKep = (float) $k->realisasi;
            $totalPersenKepatuhan += ($tKep > 0 ? min(100.0, ($rKep / $tKep) * 100) : 100.0);
        }
        $avgKepatuhan = $allKep->count() > 0 ? ($totalPersenKepatuhan / $allKep->count()) : 100.0;

        $penilaian = CkpPenilaian::firstOrCreate(
            ['user_id' => $userId, 'bulan' => $bulan, 'tahun' => $tahun],
            ['status_target' => 'draft', 'status_realisasi' => 'draft']
        );

        $penilaian->capaian_kepatuhan = round($avgKepatuhan, 2);

        if ($penilaian->status_realisasi === 'disetujui') {
            $targets = CkpTarget::where('user_id', $userId)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->with(['realisasi', 'masterKegiatan'])
                ->get();

            $persenQty = [];
            $totalAkRiil = 0.0;

            foreach ($targets as $t) {
                $tq = (float) $t->target_kuantitas;
                $rq = (float) ($t->realisasi?->realisasi_kuantitas ?? 0);
                if ($tq > 0) {
                    $persenQty[] = min(100.0, ($rq / $tq) * 100);
                }

                $akTarget = (float) $t->angka_kredit;
                if ($akTarget <= 0 && $t->masterKegiatan) {
                    $akTarget = $t->masterKegiatan->getAngkaKreditForJenjang($penilaian->user?->jabatanFungsional?->kode);
                }

                if ($t->realisasi) {
                    $akRiil = $t->realisasi->angka_kredit_riil !== null
                        ? (float) $t->realisasi->angka_kredit_riil
                        : CkpTarget::hitungAkRealisasi($akTarget, $rq);
                    $totalAkRiil += $akRiil;
                }
            }

            $avgQty = count($persenQty) > 0 ? (array_sum($persenQty) / count($persenQty)) : 0.0;
            $avgKual = (float) $penilaian->rata_kualitas;
            $bebanKerja = MasterBebanKerja::hitungPoin((float) $totalAkRiil, $penilaian->user?->jabatan_fungsional_id);
            $kepatuhanPoin = 0.10 * $avgKepatuhan;

            $penilaian->capaian_kinerja = round((0.35 * $avgQty) + (0.35 * $avgKual) + $bebanKerja + $kepatuhanPoin, 2);
            $penilaian->total_angka_kredit = $totalAkRiil;
        }

        $penilaian->save();
    }
}

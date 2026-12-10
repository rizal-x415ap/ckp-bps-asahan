<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class MasterBebanKerja extends Model
{
    use HasFactory;

    protected $table = 'master_beban_kerja';

    protected $fillable = [
        'jabatan_fungsional_id',
        'batas_bawah',
        'batas_atas',
        'poin',
        'urutan',
    ];

    protected $casts = [
        'batas_bawah' => 'decimal:4',
        'batas_atas' => 'decimal:4',
        'poin' => 'decimal:2',
        'urutan' => 'integer',
    ];

    /**
     * 6 kode Jabatan Fungsional yang dikonfigurasi Kepala BPS:
     * A0102: Terampil, A0103: Mahir, A0104: Penyelia,
     * A0105: Pertama, A0106: Muda, A0107: Madya
     */
    public const TARGET_KODE_JENJANG = [
        'A0102',
        'A0103',
        'A0104',
        'A0105',
        'A0106',
        'A0107',
    ];

    /**
     * Aturan interval default sesuai standar:
     * >= 1 -> 20%, 0.8-1 -> 18%, 0.4-0.8 -> 16%, 0.3-0.4 -> 14%, 0.2-0.3 -> 12%, < 0.2 -> 10%
     */
    public const DEFAULT_TIERS = [
        ['batas_bawah' => 1.0000, 'batas_atas' => null,   'poin' => 20.00],
        ['batas_bawah' => 0.8000, 'batas_atas' => 1.0000, 'poin' => 18.00],
        ['batas_bawah' => 0.4000, 'batas_atas' => 0.8000, 'poin' => 16.00],
        ['batas_bawah' => 0.3000, 'batas_atas' => 0.4000, 'poin' => 14.00],
        ['batas_bawah' => 0.2000, 'batas_atas' => 0.3000, 'poin' => 12.00],
        ['batas_bawah' => null,   'batas_atas' => 0.2000, 'poin' => 10.00],
    ];

    public function jabatanFungsional()
    {
        return $this->belongsTo(JabatanFungsional::class, 'jabatan_fungsional_id');
    }

    /**
     * Ambil daftar interval aktif untuk jabatan fungsional tertentu (dengan fallback ke Default).
     */
    public static function getIntervalsForJabatan(?int $jabatanFungsionalId = null): Collection
    {
        $rows = collect();

        if ($jabatanFungsionalId !== null) {
            $rows = static::where('jabatan_fungsional_id', $jabatanFungsionalId)
                ->orderBy('urutan', 'asc')
                ->orderByRaw('batas_bawah IS NULL ASC, batas_bawah DESC')
                ->get();
        }

        if ($rows->isEmpty()) {
            $rows = static::whereNull('jabatan_fungsional_id')
                ->orderBy('urutan', 'asc')
                ->orderByRaw('batas_bawah IS NULL ASC, batas_bawah DESC')
                ->get();
        }

        if ($rows->isEmpty()) {
            return collect(self::DEFAULT_TIERS)->map(fn($t, $i) => (object) [
                'batas_bawah' => $t['batas_bawah'],
                'batas_atas' => $t['batas_atas'],
                'poin' => $t['poin'],
                'urutan' => $i + 1,
            ]);
        }

        return $rows;
    }

    /**
     * Hitung poin Beban Kerja (AK) (maks 20) dari Total AK Realisasi berdasarkan interval jabatan fungsional.
     * Konvensi batas: >= batas_bawah dan < batas_atas.
     */
    public static function hitungPoin(float $totalAkRealisasi, ?int $jabatanFungsionalId = null): float
    {
        return static::describeMatch($totalAkRealisasi, $jabatanFungsionalId)['poin'];
    }

    /**
     * Hitung poin sekaligus mengembalikan informasi interval yang cocok untuk keperluan tampilan/cetak.
     */
    public static function describeMatch(float $totalAkRealisasi, ?int $jabatanFungsionalId = null): array
    {
        $intervals = static::getIntervalsForJabatan($jabatanFungsionalId);
        $ak = round(max(0.0, $totalAkRealisasi), 6);

        foreach ($intervals as $tier) {
            $minOk = ($tier->batas_bawah === null) || ($ak >= (float) $tier->batas_bawah);
            $maxOk = ($tier->batas_atas === null) || ($ak < (float) $tier->batas_atas);

            if ($minOk && $maxOk) {
                return [
                    'poin' => round((float) $tier->poin, 2),
                    'label' => static::formatIntervalLabel(
                        $tier->batas_bawah !== null ? (float) $tier->batas_bawah : null,
                        $tier->batas_atas !== null ? (float) $tier->batas_atas : null
                    ),
                    'batas_bawah' => $tier->batas_bawah !== null ? (float) $tier->batas_bawah : null,
                    'batas_atas' => $tier->batas_atas !== null ? (float) $tier->batas_atas : null,
                ];
            }
        }

        $fallbackTier = $intervals->last();
        $fallbackPoin = $fallbackTier ? round((float) $fallbackTier->poin, 2) : 10.00;

        return [
            'poin' => $fallbackPoin,
            'label' => 'Default',
            'batas_bawah' => null,
            'batas_atas' => null,
        ];
    }

    public static function formatIntervalLabel(?float $bawah, ?float $atas): string
    {
        $fmtClean = function (float $v) {
            $s = rtrim(rtrim(number_format($v, 4, '.', ''), '0'), '.');
            return $s === '' ? '0' : $s;
        };

        if ($bawah !== null && $atas === null) {
            return '≥ ' . $fmtClean($bawah);
        }
        if ($bawah === null && $atas !== null) {
            return '< ' . $fmtClean($atas);
        }
        if ($bawah !== null && $atas !== null) {
            return $fmtClean($bawah) . ' - < ' . $fmtClean($atas);
        }

        return 'Semua';
    }

    /**
     * Format array rules untuk kalkulasi live JS/Alpine pada halaman persetujuan.
     */
    public static function getRulesForJs(?int $jabatanFungsionalId = null): array
    {
        return static::getIntervalsForJabatan($jabatanFungsionalId)
            ->map(fn($tier) => [
                'batas_bawah' => $tier->batas_bawah !== null ? (float) $tier->batas_bawah : null,
                'batas_atas' => $tier->batas_atas !== null ? (float) $tier->batas_atas : null,
                'poin' => round((float) $tier->poin, 2),
                'label' => static::formatIntervalLabel(
                    $tier->batas_bawah !== null ? (float) $tier->batas_bawah : null,
                    $tier->batas_atas !== null ? (float) $tier->batas_atas : null
                ),
            ])
            ->values()
            ->all();
    }

    /**
     * Isi / reset aturan default untuk suatu Jabatan Fungsional (null = Default).
     */
    public static function resetToDefault(?int $jabatanFungsionalId = null): void
    {
        if ($jabatanFungsionalId === null) {
            static::whereNull('jabatan_fungsional_id')->delete();
        } else {
            static::where('jabatan_fungsional_id', $jabatanFungsionalId)->delete();
        }

        foreach (self::DEFAULT_TIERS as $idx => $tier) {
            static::create([
                'jabatan_fungsional_id' => $jabatanFungsionalId,
                'batas_bawah' => $tier['batas_bawah'],
                'batas_atas' => $tier['batas_atas'],
                'poin' => $tier['poin'],
                'urutan' => $idx + 1,
            ]);
        }
    }
}

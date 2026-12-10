<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class MasterKegiatan extends Model
{
    use HasFactory;

    protected $table = 'master_kegiatan';

    protected $fillable = [
        'kode_kegiatan',
        'nama_kegiatan',
        'satuan',
        'bukti_fisik',
        'angka_kredit',
        'pelaksana_pemula',
        'pelaksana',
        'pelaksana_lanjutan',
        'penyelia',
        'pertama',
        'muda',
        'madya',
        'utama',
        'id_unitkerja',
        'pelaksana',
    ];

    public function targets()
    {
        return $this->hasMany(CkpTarget::class, 'master_kegiatan_id');
    }

    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class, 'id_unitkerja', 'kode');
    }

    /**
     * Dapatkan Angka Kredit sesuai jenjang fungsional.
     * Jika rincian AK untuk jenjang jabatan bernilai 0 / kosong,
     * gunakan Angka Kredit Standar / Maksimal.
     */
    public function getAngkaKreditForJenjang(?string $jenjangKode): float
    {
        $akStandar = (float) $this->angka_kredit;

        // Hitung juga nilai AK maksimal di antara seluruh jenjang dan standar
        $akMaksimal = max(
            $akStandar,
            (float) ($this->pelaksana_pemula ?? 0),
            (float) ($this->pelaksana ?? 0),
            (float) ($this->pelaksana_lanjutan ?? 0),
            (float) ($this->penyelia ?? 0),
            (float) ($this->pertama ?? 0),
            (float) ($this->muda ?? 0),
            (float) ($this->madya ?? 0),
            (float) ($this->utama ?? 0)
        );

        // Angka kredit standar/maksimal sebagai acuan utama jika jenjang 0
        $fallbackAk = $akStandar > 0 ? $akStandar : $akMaksimal;

        if (empty($jenjangKode)) {
            return $fallbackAk;
        }

        $akJenjangRaw = match ($jenjangKode) {
            'A0101' => $this->pelaksana_pemula,
            'A0102' => $this->pelaksana,
            'A0103' => $this->pelaksana_lanjutan,
            'A0104' => $this->penyelia,
            'A0105' => $this->pertama,
            'A0106' => $this->muda,
            'A0107' => $this->madya,
            'A0108' => $this->utama,
            default => null,
        };

        $akJenjang = (float) $akJenjangRaw;

        // Jika rincian AK jenjang jabatan > 0, gunakan AK rincian jenjang tersebut.
        // Jika 0 atau tidak diisi, gunakan Angka Kredit Standar / Maksimal.
        if ($akJenjang > 0) {
            return $akJenjang;
        }

        return $fallbackAk;
    }

    /**
     * Scope pencarian multi-kata pada kode, uraian, satuan, dan bukti fisik.
     */
    public function scopeSearchKeyword($query, ?string $keyword)
    {
        $keyword = trim((string) $keyword);
        if ($keyword === '') {
            return $query;
        }

        $tokens = preg_split('/\s+/', $keyword, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($tokens as $token) {
            $like = '%' . $token . '%';
            $query->where(function ($q) use ($like) {
                $q->where('nama_kegiatan', 'like', $like)
                  ->orWhere('kode_kegiatan', 'like', $like)
                  ->orWhere('satuan', 'like', $like)
                  ->orWhere('bukti_fisik', 'like', $like);
            });
        }

        return $query;
    }

    /**
     * Ambil daftar ringkas Master Kegiatan untuk dropdown searchable (CKP-T / SKP).
     */
    public static function searchForPicker(
        ?string $keyword = '',
        ?User $targetUser = null,
        ?int $tahun = null,
        string $context = 'ckp',
        int $limit = 30
    ): Collection {
        $keyword = trim((string) $keyword);
        $limit = max(1, min($limit, 50));
        $tahun = $tahun ?: (int) date('Y');

        if ($targetUser) {
            $targetUser->loadMissing('jabatanFungsional');
        }
        $jenjangKode = $targetUser?->jabatanFungsional?->kode;

        $skpByMaster = collect();
        $skpByNama = collect();
        $prioritizedSkpItems = collect();
        $excludedMasterIds = [];

        if ($context === 'ckp' && $targetUser) {
            $skpKegiatans = SkpTahunan::with('masterKegiatan')
                ->where('user_id', $targetUser->id)
                ->where('tahun', $tahun)
                ->get();

            $skpByMaster = $skpKegiatans->whereNotNull('master_kegiatan_id')->keyBy('master_kegiatan_id');
            $skpByNama = $skpKegiatans->keyBy(fn($s) => trim(mb_strtolower($s->kegiatan_tugas_jabatan)));

            $tokens = $keyword !== '' ? preg_split('/\s+/', mb_strtolower($keyword), -1, PREG_SPLIT_NO_EMPTY) : [];

            foreach ($skpKegiatans as $skp) {
                $haystack = mb_strtolower(
                    trim(($skp->kegiatan_tugas_jabatan ?? '') . ' ' . ($skp->kode_kegiatan ?? '') . ' ' . ($skp->satuan_kuantitas ?? ''))
                );

                $matched = true;
                foreach ($tokens as $tok) {
                    if (!str_contains($haystack, $tok)) {
                        $matched = false;
                        break;
                    }
                }
                if (!$matched) {
                    continue;
                }

                $master = $skp->masterKegiatan;
                $ak = $master
                    ? $master->getAngkaKreditForJenjang($jenjangKode)
                    : (float) $skp->angka_kredit;

                if ($master) {
                    $excludedMasterIds[] = (int) $master->id;
                }

                $prioritizedSkpItems->push([
                    'uid' => $master ? 'mk-' . $master->id : 'skp-' . $skp->id,
                    'id' => $master ? (int) $master->id : null,
                    'kode_kegiatan' => $master ? ($master->kode_kegiatan ?? '') : ($skp->kode_kegiatan ?? ''),
                    'nama_kegiatan' => $master ? $master->nama_kegiatan : $skp->kegiatan_tugas_jabatan,
                    'satuan' => ($master ? $master->satuan : $skp->satuan_kuantitas) ?: 'Dokumen',
                    'angka_kredit' => $ak,
                    'angka_kredit_jenjang' => $ak,
                    'is_skp' => true,
                    'skp_target_kuantitas' => (float) $skp->target_kuantitas,
                ]);
            }
        }

        $remainingLimit = max(0, $limit - $prioritizedSkpItems->count());
        if ($remainingLimit === 0 && $keyword !== '') {
            $remainingLimit = 10;
        }

        $masterItems = collect();
        if ($remainingLimit > 0) {
            $query = static::query()
                ->select([
                    'id',
                    'kode_kegiatan',
                    'nama_kegiatan',
                    'satuan',
                    'angka_kredit',
                    'pelaksana_pemula',
                    'pelaksana',
                    'pelaksana_lanjutan',
                    'penyelia',
                    'pertama',
                    'muda',
                    'madya',
                    'utama',
                ])
                ->searchKeyword($keyword)
                ->orderBy('nama_kegiatan', 'asc')
                ->limit($remainingLimit);

            if (!empty($excludedMasterIds)) {
                $query->whereNotIn('id', $excludedMasterIds);
            }

            $masterItems = $query->get()->map(function ($keg) use ($jenjangKode, $skpByMaster, $skpByNama) {
                $ak = $keg->getAngkaKreditForJenjang($jenjangKode);
                $skpItem = $skpByMaster->get($keg->id)
                    ?? $skpByNama->get(trim(mb_strtolower($keg->nama_kegiatan)));

                return [
                    'uid' => 'mk-' . $keg->id,
                    'id' => (int) $keg->id,
                    'kode_kegiatan' => $keg->kode_kegiatan ?? '',
                    'nama_kegiatan' => $keg->nama_kegiatan,
                    'satuan' => $keg->satuan ?: 'Dokumen',
                    'angka_kredit' => $ak,
                    'angka_kredit_jenjang' => $ak,
                    'is_skp' => !is_null($skpItem),
                    'skp_target_kuantitas' => $skpItem ? (float) $skpItem->target_kuantitas : null,
                ];
            });
        }

        return $prioritizedSkpItems->concat($masterItems)->values();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
}

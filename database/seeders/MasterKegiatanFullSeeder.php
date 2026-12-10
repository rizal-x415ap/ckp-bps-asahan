<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterKegiatanFullSeeder extends Seeder
{
    /**
     * Impor seluruh data master_kegiatan_baru dari database ckp1207
     * ke tabel master_kegiatan tanpa menimpa data yang sudah ada.
     */
    public function run(): void
    {
        $sourceRows = DB::select('SELECT * FROM ckp1207.master_kegiatan_baru ORDER BY id_keg ASC');
        $existingCodes = DB::table('master_kegiatan')
            ->whereNotNull('kode_kegiatan')
            ->pluck('kode_kegiatan')
            ->map(fn($c) => (string) $c)
            ->flip()
            ->all();

        $existingIds = DB::table('master_kegiatan')
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->flip()
            ->all();

        $now = now()->format('Y-m-d H:i:s');
        $toInsertWithId = [];
        $toInsertAutoId = [];

        foreach ($sourceRows as $row) {
            $kode = (string) $row->id_keg;
            if (isset($existingCodes[$kode])) {
                continue;
            }

            $pelaksanaLanjutan = (float) ($row->pelaksana_lanjutan ?? 0);
            $akMaks = (float) ($row->ak_maks ?? 0);
            $akStandar = $pelaksanaLanjutan > 0 ? $pelaksanaLanjutan : $akMaks;

            $payload = [
                'kode_kegiatan' => $kode,
                'nama_kegiatan' => $row->n_keg ?? 'Kegiatan Statistik',
                'satuan' => trim((string) ($row->satuan ?? '')) !== '' ? trim((string) $row->satuan) : 'Dokumen',
                'bukti_fisik' => $row->bukti_fisik ?? null,
                'angka_kredit' => $akStandar,
                'id_unitkerja' => (string) ($row->bidang ?? '1'),
                'pelaksana' => (string) (float) ($row->pelaksana ?? 0),
                'pelaksana_pemula' => 0.0000,
                'pelaksana_lanjutan' => $pelaksanaLanjutan,
                'penyelia' => (float) ($row->penyelia ?? 0),
                'pertama' => (float) ($row->pertama ?? 0),
                'muda' => (float) ($row->muda ?? 0),
                'madya' => (float) ($row->madya ?? 0),
                'utama' => 0.0000,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $targetId = (int) $row->id_keg;
            if (!isset($existingIds[$targetId])) {
                $payload['id'] = $targetId;
                $toInsertWithId[] = $payload;
                $existingIds[$targetId] = true;
            } else {
                $toInsertAutoId[] = $payload;
            }
        }

        DB::transaction(function () use ($toInsertWithId, $toInsertAutoId) {
            foreach (array_chunk($toInsertWithId, 500) as $chunk) {
                DB::table('master_kegiatan')->insert($chunk);
            }
            foreach (array_chunk($toInsertAutoId, 500) as $chunk) {
                DB::table('master_kegiatan')->insert($chunk);
            }
        });

        $maxId = (int) DB::table('master_kegiatan')->max('id');
        if ($maxId > 0) {
            DB::statement('ALTER TABLE master_kegiatan AUTO_INCREMENT = ' . ($maxId + 1));
        }
    }
}

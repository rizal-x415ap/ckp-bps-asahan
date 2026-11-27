<?php

namespace Database\Seeders;

use App\Models\CkpKepatuhan;
use App\Models\CkpPenilaian;
use App\Models\CkpRealisasi;
use App\Models\CkpTarget;
use App\Models\Golongan;
use App\Models\JabatanFungsional;
use App\Models\MasterKegiatan;
use App\Models\MasterKepatuhan;
use App\Models\PerilakuKerja;
use App\Models\SkpTahunan;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PDO;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->command->info('1. Seeding Unit Kerja / Tim Kerja...');
        $unitKerjas = [
            ['kode' => '0', 'nama_pendek' => 'Kepala BPS', 'nama_panjang' => 'Kepala BPS'],
            ['kode' => '1', 'nama_pendek' => 'Umum', 'nama_panjang' => 'Subbagian Umum / Tata Usaha'],
            ['kode' => '2', 'nama_pendek' => 'Sosial', 'nama_panjang' => 'Statistik Sosial'],
            ['kode' => '3', 'nama_pendek' => 'Produksi', 'nama_panjang' => 'Statistik Produksi'],
            ['kode' => '4', 'nama_pendek' => 'Distribusi', 'nama_panjang' => 'Statistik Distribusi'],
            ['kode' => '5', 'nama_pendek' => 'Nerwilis', 'nama_panjang' => 'Neraca Wilayah dan Analisis Statistik'],
            ['kode' => '6', 'nama_pendek' => 'IPDS', 'nama_panjang' => 'Integrasi Pengolahan dan Diseminasi Statistik'],
            ['kode' => '7', 'nama_pendek' => 'KSK', 'nama_panjang' => 'Koordinator Statistik Kecamatan'],
            ['kode' => '8', 'nama_pendek' => 'Semua', 'nama_panjang' => 'Lintas Tim Kerja'],
        ];

        foreach ($unitKerjas as $u) {
            UnitKerja::updateOrCreate(['kode' => $u['kode']], $u);
        }

        $this->command->info('2. Seeding Golongan...');
        $golongans = [
            ['kode' => '11', 'nama_golongan' => 'I/a', 'pangkat' => 'Juru Muda'],
            ['kode' => '12', 'nama_golongan' => 'I/b', 'pangkat' => 'Juru Muda Tk. I'],
            ['kode' => '13', 'nama_golongan' => 'I/c', 'pangkat' => 'Juru'],
            ['kode' => '14', 'nama_golongan' => 'I/d', 'pangkat' => 'Juru Tk. I'],
            ['kode' => '21', 'nama_golongan' => 'II/a', 'pangkat' => 'Pengatur Muda'],
            ['kode' => '22', 'nama_golongan' => 'II/b', 'pangkat' => 'Pengatur Muda Tk. I'],
            ['kode' => '23', 'nama_golongan' => 'II/c', 'pangkat' => 'Pengatur'],
            ['kode' => '24', 'nama_golongan' => 'II/d', 'pangkat' => 'Pengatur Tk. I'],
            ['kode' => '31', 'nama_golongan' => 'III/a', 'pangkat' => 'Penata Muda'],
            ['kode' => '32', 'nama_golongan' => 'III/b', 'pangkat' => 'Penata Muda Tk. I'],
            ['kode' => '33', 'nama_golongan' => 'III/c', 'pangkat' => 'Penata'],
            ['kode' => '34', 'nama_golongan' => 'III/d', 'pangkat' => 'Penata Tk. I'],
            ['kode' => '41', 'nama_golongan' => 'IV/a', 'pangkat' => 'Pembina'],
            ['kode' => '42', 'nama_golongan' => 'IV/b', 'pangkat' => 'Pembina Tk. I'],
            ['kode' => '43', 'nama_golongan' => 'IV/c', 'pangkat' => 'Pembina Utama Muda'],
            ['kode' => '44', 'nama_golongan' => 'IV/d', 'pangkat' => 'Pembina Utama Madya'],
            ['kode' => '45', 'nama_golongan' => 'IV/e', 'pangkat' => 'Pembina Utama'],
            ['kode' => '07', 'nama_golongan' => 'VII', 'pangkat' => 'PPPK Golongan VII'],
            ['kode' => '05', 'nama_golongan' => 'V', 'pangkat' => 'PPPK Golongan V'],
        ];

        foreach ($golongans as $g) {
            Golongan::updateOrCreate(['kode' => $g['kode']], $g);
        }

        $this->command->info('3. Seeding Jabatan Fungsional...');
        $jabatans = [
            ['kode' => 'A0101', 'nama_jabatan' => 'Pelaksana Pemula'],
            ['kode' => 'A0102', 'nama_jabatan' => 'Pelaksana / Terampil'],
            ['kode' => 'A0103', 'nama_jabatan' => 'Pelaksana Lanjutan / Mahir'],
            ['kode' => 'A0104', 'nama_jabatan' => 'Penyelia'],
            ['kode' => 'A0105', 'nama_jabatan' => 'Pertama'],
            ['kode' => 'A0106', 'nama_jabatan' => 'Muda'],
            ['kode' => 'A0107', 'nama_jabatan' => 'Madya'],
            ['kode' => 'A0108', 'nama_jabatan' => 'Utama'],
        ];

        foreach ($jabatans as $j) {
            JabatanFungsional::updateOrCreate(['kode' => $j['kode']], $j);
        }

        $this->command->info('4. Seeding Master Kepatuhan...');
        $kepatuhans = [
            ['id' => 1, 'ket' => 'Tertib berpakaian', 'satuan' => 'Hari'],
            ['id' => 2, 'ket' => 'Upacara/Apel', 'satuan' => 'Hari'],
            ['id' => 3, 'ket' => 'Rapat', 'satuan' => 'Hari'],
            ['id' => 4, 'ket' => 'Senam', 'satuan' => 'Hari'],
            ['id' => 5, 'ket' => 'Jam kerja setelah handkey pagi', 'satuan' => 'Hari'],
        ];

        foreach ($kepatuhans as $k) {
            MasterKepatuhan::updateOrCreate(['id' => $k['id']], $k);
        }

        $this->command->info('5. Mengimpor Data Pegawai BPS Kabupaten Asahan (1207) dari Database ckp1207...');
        try {
            $pdoOld = new PDO('mysql:host=localhost;dbname=ckp1207;charset=utf8mb4', 'root', '');
            $stmt = $pdoOld->query("
                SELECT p.*, f.gol, f.jabatan as id_jab, f.status as fung_status, a.username as old_uname, a.id_lvl
                FROM master_pegawai p
                LEFT JOIN info_fungsional f ON p.niplama = f.niplama
                LEFT JOIN autentifikasi a ON p.niplama = a.niplama
            ");
            $oldPegawai = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $unitMap = UnitKerja::pluck('id', 'kode')->toArray();
            $golMap = Golongan::pluck('id', 'kode')->toArray();
            $jabMap = JabatanFungsional::pluck('id', 'kode')->toArray();
            $usedEmails = [];

            foreach ($oldPegawai as $row) {
                $role = match ($row['id_lvl'] ?? '4') {
                    '1' => 'admin',
                    '2' => 'kepala',
                    '3' => 'kasi',
                    '5' => 'ksk',
                    default => 'staf',
                };

                $unitKerjaId = $unitMap[$row['id_unitkerja']] ?? $unitMap['1'] ?? null;
                $golonganId = $golMap[$row['gol']] ?? null;
                $jabatanFungsionalId = $jabMap[$row['id_jab']] ?? null;

                $email = strtolower(trim($row['email']));
                if (isset($usedEmails[$email])) {
                    $cleanName = strtolower(preg_replace('/[^a-zA-Z]/', '', explode(' ', $row['n_panj'])[0]));
                    $email = $cleanName . '@bps.go.id';
                }
                $usedEmails[$email] = true;

                $uname = $row['old_uname'] ?: strtolower(explode('@', $row['email'])[0]);

                User::updateOrCreate(
                    ['niplama' => $row['niplama']],
                    [
                        'nipbaru' => $row['nipbaru'],
                        'gelar_depan' => $row['gelar_depan'] ?: null,
                        'name' => $row['n_panj'],
                        'gelar_belakang' => $row['gelar_belakang'] ?: null,
                        'username' => $uname,
                        'email' => $email,
                        'password' => Hash::make('password'), // Semua akun default password: password
                        'jabatan' => $row['jabatan'],
                        'tim_kerja' => $row['tim_kerja'],
                        'id_unitkerja' => $row['id_unitkerja'] ?: '1',
                        'unit_kerja_id' => $unitKerjaId,
                        'golongan_id' => $golonganId,
                        'jabatan_fungsional_id' => $jabatanFungsionalId,
                        'status_pegawai' => $row['status_pegawai'] ?: 'PNS',
                        'status_fungsional' => ($row['fung_status'] === '1'),
                        'role' => $role,
                    ]
                );
            }

            // Pastikan 5 akun role utama tersedia untuk testing:
            // 1. Admin
            User::where('username', 'admin')->update(['role' => 'admin', 'password' => Hash::make('password')]);
            // 2. Kepala
            User::where('username', 'kepala')->update(['role' => 'kepala', 'password' => Hash::make('password')]);
            // 3. Kasi
            User::where('username', 'kasi')->update(['role' => 'kasi', 'password' => Hash::make('password')]);
            // 4. Staf
            User::where('username', 'staf')->update(['role' => 'staf', 'password' => Hash::make('password')]);
            // 5. KSK (Koordinator Statistik Kecamatan)
            $kskUser = User::where('username', 'masrianshori-pppk')->orWhere('username', 'ksk')->first();
            if ($kskUser) {
                $kskUser->update([
                    'username' => 'ksk',
                    'role' => 'ksk',
                    'jabatan' => 'Koordinator Statistik Kecamatan',
                    'tim_kerja' => 'Koordinator Statistik Kecamatan',
                    'id_unitkerja' => '7',
                    'password' => Hash::make('password')
                ]);
            }

            $this->command->info('   Berhasil mengimpor 34 pegawai dan menetapkan akun role admin, kepala, kasi, staf, ksk.');
        } catch (\Exception $e) {
            $this->command->error('   Gagal membaca data dari ckp1207: ' . $e->getMessage());
        }

        $this->command->info('6. Mengimpor Master Kegiatan Statistik dari ckp1207...');
        try {
            $stmtKeg = $pdoOld->query("SELECT * FROM master_kegiatan_baru LIMIT 200");
            $kegiatans = $stmtKeg->fetchAll(PDO::FETCH_ASSOC);

            foreach ($kegiatans as $k) {
                MasterKegiatan::updateOrCreate(
                    ['kode_kegiatan' => (string)$k['id_keg']],
                    [
                        'nama_kegiatan' => $k['n_keg'] ?? 'Kegiatan Statistik',
                        'satuan' => $k['satuan'] ?? 'Dokumen',
                        'bukti_fisik' => $k['bukti_fisik'] ?? null,
                        'angka_kredit' => (float)($k['pelaksana_lanjutan'] ?? $k['ak_maks'] ?? 0.0000),
                        'pelaksana_pemula' => 0.0000,
                        'pelaksana' => (float)($k['pelaksana'] ?? 0.0000),
                        'pelaksana_lanjutan' => (float)($k['pelaksana_lanjutan'] ?? 0.0000),
                        'penyelia' => (float)($k['penyelia'] ?? 0.0000),
                        'pertama' => (float)($k['pertama'] ?? 0.0000),
                        'muda' => (float)($k['muda'] ?? 0.0000),
                        'madya' => (float)($k['madya'] ?? 0.0000),
                        'utama' => 0.0000,
                        'id_unitkerja' => (string)($k['bidang'] ?? '1'),
                    ]
                );
            }
            $this->command->info('   Berhasil mengimpor ' . count($kegiatans) . ' master kegiatan dengan angka kredit.');
        } catch (\Exception $e) {
            $this->command->warn('   Skip master kegiatan: ' . $e->getMessage());
        }

        $this->command->info('7. Seeding sample CKP & Kepatuhan data untuk demonstrasi...');
        $currentMonth = (int)date('m');
        $currentYear = (int)date('Y');
        $staf = User::where('username', 'staf')->first();
        $kasi = User::where('username', 'kasi')->first();
        $kepala = User::where('username', 'kepala')->first();
        $ksk = User::where('username', 'ksk')->first();

        // Seed sample kepatuhan for current month
        foreach ([$staf, $kasi, $ksk] as $u) {
            if (!$u) continue;
            foreach (MasterKepatuhan::all() as $mk) {
                CkpKepatuhan::updateOrCreate(
                    [
                        'user_id' => $u->id,
                        'master_kepatuhan_id' => $mk->id,
                        'bulan' => $currentMonth,
                        'tahun' => $currentYear,
                    ],
                    [
                        'target' => 20,
                        'realisasi' => 20,
                        'status' => '1',
                        'creator_id' => $kasi ? $kasi->id : $u->id,
                    ]
                );
            }
        }
    }
}

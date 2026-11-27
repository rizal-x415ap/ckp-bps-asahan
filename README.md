# CKP BPS Kabupaten Asahan

> Aplikasi pengelolaan Capaian Kinerja Pegawai (CKP), Sasaran Kinerja Pegawai (SKP), dan penilaian kinerja untuk mendukung proses kerja BPS Kabupaten Asahan.

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Database](https://img.shields.io/badge/Database-SQLite%20(default)-003B57?logo=sqlite&logoColor=white)

## Daftar Isi

- [Tentang aplikasi](#tentang-aplikasi)
- [Fitur utama](#fitur-utama)
- [Teknologi](#teknologi)
- [Persyaratan](#persyaratan)
- [Instalasi lokal](#instalasi-lokal)
- [Konfigurasi database](#konfigurasi-database)
- [Menjalankan aplikasi](#menjalankan-aplikasi)
- [Akun dan role](#akun-dan-role)
- [Perintah berguna](#perintah-berguna)
- [Struktur proyek](#struktur-proyek)
- [Troubleshooting](#troubleshooting)

## Tentang aplikasi

CKP BPS Kabupaten Asahan adalah aplikasi web internal berbasis Laravel untuk mencatat dan mengelola kinerja pegawai. Aplikasi menyediakan alur target, realisasi, pengajuan dan persetujuan, serta pencetakan dokumen. Menu dan tindakan yang tersedia bergantung pada role akun.

## Fitur utama

- **CKP bulanan:** pengelolaan target dan realisasi, rekap pegawai, pengajuan, dan persetujuan atasan.
- **SKP tahunan dan PPK:** pencatatan sasaran kinerja serta akses dokumen penilaian.
- **Penilaian perilaku dan kepatuhan:** pencatatan penilaian oleh role yang berwenang.
- **Data pegawai dan master:** pengelolaan akun, pegawai, tim kerja, kegiatan, dan master kepatuhan.
- **Menu fungsional:** penyajian informasi PAK, peraturan, tunjangan, petunjuk, dan konten dinamis.
- **Cetak dokumen:** keluaran CKP, SKP, PPK, dan rekap.

## Teknologi

- Laravel 13 dan PHP 8.3 atau lebih baru
- SQLite secara default; MySQL dapat digunakan dengan konfigurasi yang sesuai
- Composer untuk dependensi PHP
- Node.js dan npm untuk aset frontend
- Vite, Tailwind CSS, dan Alpine.js

## Persyaratan

Pastikan perangkat pengembangan memiliki:

| Komponen | Versi/keterangan |
| --- | --- |
| PHP | 8.3+ |
| Ekstensi PHP | PDO, pdo_sqlite untuk SQLite atau pdo_mysql untuk MySQL, Mbstring, OpenSSL, Tokenizer, XML, Ctype, Fileinfo, dan cURL |
| Composer | Versi stabil terkini |
| Node.js | Versi LTS yang kompatibel dengan Vite 8 |
| npm | Disertakan bersama Node.js |
| Database | SQLite untuk mulai cepat, atau MySQL bila dikonfigurasi |

Periksa instalasi:

```bash
php -v
composer --version
node --version
npm --version
```

## Instalasi lokal

Jalankan perintah dari direktori proyek (`ckp-bps-asahan`).

1. **Pasang dependensi PHP dan JavaScript.**

   ```bash
   composer install
   npm install
   ```

2. **Buat konfigurasi lokal dan kunci aplikasi.**

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Di Windows Command Prompt, gunakan `copy .env.example .env`. Di PowerShell, gunakan `Copy-Item .env.example .env`.

3. **Siapkan database dan jalankan migrasi.** Untuk konfigurasi awal SQLite, buat file database jika belum tersedia, lalu jalankan migrasi:

   ```bash
   php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
   php artisan migrate
   ```

   Alternatifnya, gunakan `composer setup` untuk menjalankan rangkaian setup bawaan proyek, termasuk instalasi dependensi, pembuatan `.env`, pembuatan app key, migrasi dengan `--force`, dan build aset. Perintah tersebut tetap memerlukan database sumber lama bila ingin mengimpor data seperti dijelaskan pada bagian [Akun dan role](#akun-dan-role).

4. **Build aset frontend.**

   ```bash
   npm run build
   ```

## Konfigurasi database

`.env.example` menggunakan SQLite:

```dotenv
DB_CONNECTION=sqlite
```

Pastikan file `database/database.sqlite` tersedia. Untuk MySQL, ubah konfigurasi `.env`, misalnya:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ckp_bps_asahan
DB_USERNAME=root
DB_PASSWORD=
```

Buat database MySQL tersebut terlebih dahulu, lalu jalankan:

```bash
php artisan migrate
```

## Menjalankan aplikasi

Untuk pengembangan, cara ringkasnya:

```bash
composer dev
```

Skrip ini menjalankan server Laravel, worker antrean, pemantau log, dan Vite secara bersamaan. Alternatifnya, jalankan server dan Vite pada terminal terpisah:

```bash
php artisan serve
npm run dev
```

Buka alamat yang ditampilkan `php artisan serve` (umumnya `http://127.0.0.1:8000`) di browser.

## Akun dan role

Seeder aplikasi mengimpor data pegawai dan master dari database MySQL lama `ckp1207` yang diharapkan tersedia di `localhost`, dengan user `root` tanpa password. Seeder juga mencoba menetapkan beberapa akun uji (`admin`, `kepala`, `kasi`, `staf`, dan `ksk`) dengan password `password`, selama akun terkait tersedia dalam data sumber. Jika database sumber tidak tersedia, proses migrasi tetap dapat digunakan, tetapi akun pegawai tersebut tidak otomatis dibuat.

> **Penting:** kredensial `password` hanya untuk data demonstrasi/dev. Ganti password akun setelah penggunaan awal dan jangan gunakan kredensial default untuk deployment. Siapkan/import akun melalui admin dan ikuti prosedur pengelolaan data instansi.

Role yang dikenali aplikasi meliputi `admin`, `kepala`, `kasi`, `staf`, dan `ksk`. Hak akses berbeda menurut menu; misalnya pengelolaan akun hanya untuk admin, sedangkan persetujuan CKP dibatasi kepada admin, kepala, dan kasi.

## Perintah berguna

```bash
php artisan migrate                 # Terapkan migrasi
php artisan migrate:status          # Lihat status migrasi
php artisan db:seed                 # Jalankan seeder aplikasi
php artisan route:list              # Lihat daftar route
php artisan optimize:clear          # Bersihkan cache aplikasi
npm run dev                         # Jalankan Vite dalam mode pengembangan
npm run build                       # Build aset untuk deployment
```

Untuk menjalankan suite pengujian yang tersedia:

```bash
php artisan test
```

## Struktur proyek

```text
app/                 Controller, model, middleware, dan provider
database/migrations/ Skema database
database/seeders/    Data awal dan proses impor
resources/           Blade views, CSS, dan JavaScript
routes/web.php       Route web dan middleware akses
public/              Front controller dan aset publik
```

## Troubleshooting

- **`could not find driver`:** aktifkan ekstensi PHP `pdo_sqlite` untuk SQLite atau `pdo_mysql` untuk MySQL, lalu mulai ulang PHP/server.
- **Database SQLite tidak ditemukan:** buat `database/database.sqlite` dan pastikan proses PHP memiliki hak baca/tulis pada file tersebut.
- **Tabel cache/session/jobs belum ada:** jalankan `php artisan migrate`; konfigurasi default memakai penyimpanan database untuk cache, session, dan queue.
- **Aset tidak tampil:** jalankan `npm install` dan `npm run build`, atau biarkan `npm run dev` aktif ketika mengembangkan.
- **Seeder tidak mengimpor pegawai/master:** periksa ketersediaan dan kredensial database sumber `ckp1207`; importer di `DatabaseSeeder` membaca MySQL `localhost` dengan user `root` tanpa password.

## Kontribusi

Perubahan dan perbaikan dapat diajukan melalui alur kolaborasi/review yang digunakan tim. Sertakan ringkasan perubahan dan langkah untuk mereproduksi masalah bila membuat laporan bug.

## Lisensi

Periksa kebijakan lisensi proyek dan dependensinya sebelum mendistribusikan aplikasi. Laravel sendiri menggunakan lisensi MIT.

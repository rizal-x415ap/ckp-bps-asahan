<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CkpApprovalController;
use App\Http\Controllers\CkpCetakController;
use App\Http\Controllers\CkpController;
use App\Http\Controllers\CkpRealisasiController;
use App\Http\Controllers\CkpTargetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FungsionalController;
use App\Http\Controllers\KepatuhanController;
use App\Http\Controllers\MasterBebanKerjaController;
use App\Http\Controllers\MasterKegiatanController;
use App\Http\Controllers\MasterKepatuhanController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PerilakuKerjaController;
use App\Http\Controllers\PpkController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SkpController;
use App\Http\Controllers\TimKerjaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Redirect root to dashboard (or login)
Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');

// Protected Routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profil Pegawai & Ubah Password
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/password', [ProfileController::class, 'passwordForm'])->name('profile.password');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.update-password');

    // 1. Capaian Kinerja Pegawai (CKP) Bulanan
    Route::get('/master-kegiatan/search', [MasterKegiatanController::class, 'search'])->name('master.kegiatan.search');

    Route::prefix('ckp')->name('ckp.')->group(function () {
        Route::get('/', [CkpController::class, 'index'])->name('index');
        Route::get('/pegawai', [CkpController::class, 'pegawai'])->name('pegawai');
        Route::get('/rekap-all', [CkpController::class, 'rekapAll'])->name('rekap-all');

        // Target CKP (CKP-T)
        Route::prefix('target')->name('target.')->group(function () {
            Route::get('/', [CkpTargetController::class, 'index'])->name('index');
            Route::post('/', [CkpTargetController::class, 'store'])->name('store');
            Route::post('/{target}/link-tim', [CkpTargetController::class, 'linkTim'])->name('link-tim');
            Route::put('/{target}', [CkpTargetController::class, 'update'])->name('update');
            Route::delete('/{target}', [CkpTargetController::class, 'destroy'])->name('destroy');
            Route::delete('/reset/{user}/{bulan}/{tahun}', [CkpTargetController::class, 'resetBulan'])->name('reset-bulan');
            Route::post('/ajukan', [CkpTargetController::class, 'ajukan'])->name('ajukan');
        });

        // Realisasi CKP (CKP-R)
        Route::prefix('realisasi')->name('realisasi.')->group(function () {
            Route::get('/', [CkpRealisasiController::class, 'index'])->name('index');
            Route::post('/simpan', [CkpRealisasiController::class, 'storeOrUpdate'])->name('store');
            Route::post('/ajukan', [CkpRealisasiController::class, 'ajukan'])->name('ajukan');
        });

        // Persetujuan & Penilaian Atasan
        Route::middleware('role:admin,kepala,kasi')->prefix('approval')->name('approval.')->group(function () {
            Route::get('/', [CkpApprovalController::class, 'index'])->name('index');
            Route::get('/detail/{user}/{bulan}/{tahun}', [CkpApprovalController::class, 'detail'])->name('detail');
            Route::post('/target/{user}/{bulan}/{tahun}', [CkpApprovalController::class, 'approveTarget'])->name('approve-target');
            Route::post('/target-batal/{user}/{bulan}/{tahun}', [CkpApprovalController::class, 'batalApproveTarget'])->name('batal-target');
            Route::post('/realisasi/{user}/{bulan}/{tahun}', [CkpApprovalController::class, 'approveRealisasi'])->name('approve-realisasi');
            Route::post('/realisasi-tolak/{user}/{bulan}/{tahun}', [CkpApprovalController::class, 'rejectRealisasi'])->name('reject-realisasi');
        });

        // Kepatuhan Bulanan (Admin, Kepala, Kasi, atau Pegawai yang diberi akses penilai kepatuhan)
        Route::prefix('kepatuhan')->name('kepatuhan.')->group(function () {
            Route::get('/', [KepatuhanController::class, 'index'])->name('index');
            Route::post('/simpan', [KepatuhanController::class, 'storeOrUpdate'])->name('store');
        });

        // Format Cetak BPS Standar (CKP-T, CKP-R, CKP Lengkap, SKP, PPK, Rekap)
        Route::prefix('cetak')->name('cetak.')->group(function () {
            Route::get('/target/{user}/{bulan}/{tahun}', [CkpCetakController::class, 'cetakTarget'])->name('target');
            Route::get('/realisasi/{user}/{bulan}/{tahun}', [CkpCetakController::class, 'cetakRealisasi'])->name('realisasi');
            Route::get('/ckp/{user}/{bulan}/{tahun}', [CkpCetakController::class, 'cetakCkp'])->name('ckp');
            Route::get('/skp/{user}/{tahun}', [CkpCetakController::class, 'cetakSkp'])->name('skp');
            Route::get('/ppk/{user}/{tahun}', [CkpCetakController::class, 'cetakPpk'])->name('ppk');
            Route::get('/rekap/{tahun}', [CkpCetakController::class, 'cetakRekap'])->name('rekap');
        });
    });

    // 2. Master Data (Admin & Kepala BPS)
    Route::middleware('role:admin,kepala')->prefix('pegawai')->name('pegawai.')->group(function () {
        Route::get('/', [PegawaiController::class, 'index'])->name('index');
        Route::post('/{pegawai}/toggle-kepatuhan', [PegawaiController::class, 'toggleKepatuhan'])->name('toggle-kepatuhan');
        Route::get('/{pegawai}', [PegawaiController::class, 'show'])->name('show');
        
        // Mutasi / CRUD Pegawai hanya untuk Admin
        Route::middleware('role:admin')->group(function () {
            Route::post('/', [PegawaiController::class, 'store'])->name('store');
            Route::put('/{pegawai}', [PegawaiController::class, 'update'])->name('update');
            Route::put('/{pegawai}/password', [PegawaiController::class, 'updatePassword'])->name('update-password');
            Route::delete('/{pegawai}', [PegawaiController::class, 'destroy'])->name('destroy');
        });
    });

    // Master User / Akun Pengguna (Hanya Admin)
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except(['create', 'edit', 'show']);
        Route::put('users/{user}/password', [UserController::class, 'updatePassword'])->name('users.password');
    });

    Route::middleware('role:admin,kepala')->prefix('master')->name('master.')->group(function () {
        Route::get('/kegiatan', [MasterKegiatanController::class, 'index'])->name('kegiatan.index');
        Route::post('/kegiatan', [MasterKegiatanController::class, 'store'])->name('kegiatan.store');
        Route::put('/kegiatan/{kegiatan}', [MasterKegiatanController::class, 'update'])->name('kegiatan.update');
        Route::delete('/kegiatan/{kegiatan}', [MasterKegiatanController::class, 'destroy'])->name('kegiatan.destroy');
        
        Route::prefix('kepatuhan')->name('kepatuhan.')->group(function () {
            Route::get('/', [MasterKepatuhanController::class, 'index'])->name('index');
            Route::middleware('role:admin')->group(function () {
                Route::post('/', [MasterKepatuhanController::class, 'store'])->name('store');
                Route::put('/{kepatuhan}', [MasterKepatuhanController::class, 'update'])->name('update');
                Route::delete('/{kepatuhan}', [MasterKepatuhanController::class, 'destroy'])->name('destroy');
            });
        });

        Route::prefix('beban-kerja')->name('beban-kerja.')->group(function () {
            Route::get('/', [MasterBebanKerjaController::class, 'index'])->name('index');
            Route::post('/simpan', [MasterBebanKerjaController::class, 'update'])->name('update');
            Route::post('/reset', [MasterBebanKerjaController::class, 'reset'])->name('reset');
        });

        Route::prefix('tim-kerja')->name('tim-kerja.')->group(function () {
            Route::get('/', [TimKerjaController::class, 'index'])->name('index');
            Route::get('/anggota', [TimKerjaController::class, 'anggotaIndex'])->name('anggota');
            Route::post('/anggota/toggle', [TimKerjaController::class, 'toggleAnggota'])->name('anggota.toggle');
            Route::post('/anggota/toggle-bulk', [TimKerjaController::class, 'toggleAnggotaBulk'])->name('anggota.toggle-bulk');
            Route::post('/', [TimKerjaController::class, 'store'])->name('store');
            Route::put('/{timKerja}', [TimKerjaController::class, 'update'])->name('update');
            Route::delete('/{timKerja}', [TimKerjaController::class, 'destroy'])->name('destroy');
        });
    });

    // 3. Sasaran Kinerja Pegawai (SKP) & PPK
    Route::prefix('skp')->name('skp.')->group(function () {
        Route::get('/', [SkpController::class, 'index'])->name('index');
        Route::post('/', [SkpController::class, 'store'])->name('store');
        Route::post('/ajukan', [SkpController::class, 'ajukan'])->name('ajukan');
        Route::post('/approve', [SkpController::class, 'approve'])->name('approve');
        Route::post('/reject', [SkpController::class, 'reject'])->name('reject');
        Route::post('/batal-approve', [SkpController::class, 'batalApprove'])->name('batal-approve');
        Route::put('/{skp}', [SkpController::class, 'update'])->name('update');
        Route::delete('/{skp}', [SkpController::class, 'destroy'])->name('destroy');
        Route::get('/cetak/{user}/{tahun}', [CkpCetakController::class, 'cetakSkp'])->name('cetak');
    });

    Route::get('/ppk', [PpkController::class, 'index'])->name('ppk.index');
    Route::get('/ppk/cetak/{user}/{tahun}', [CkpCetakController::class, 'cetakPpk'])->name('ppk.cetak');

    // 4. Penilaian Perilaku Kerja (Atasan: Kepala & Kasi)
    Route::middleware('role:admin,kepala,kasi')->prefix('perilaku-kerja')->name('perilaku-kerja.')->group(function () {
        Route::get('/', [PerilakuKerjaController::class, 'index'])->name('index');
        Route::post('/{user}', [PerilakuKerjaController::class, 'storeOrUpdate'])->name('store');
    });

    // 5. Menu Fungsional (PAK, Peraturan, Tunjangan, Petunjuk, & Dynamic Sub-menus)
    Route::prefix('fungsional')->name('fungsional.')->group(function () {
        // Kelola Sub Menu & Konten (Hanya Admin)
        Route::middleware('role:admin')->prefix('kelola')->name('admin.')->group(function () {
            Route::get('/', [FungsionalController::class, 'adminIndex'])->name('index');
            Route::get('/tambah', [FungsionalController::class, 'adminCreate'])->name('create');
            Route::post('/', [FungsionalController::class, 'adminStore'])->name('store');
            Route::get('/{item}/edit', [FungsionalController::class, 'adminEdit'])->name('edit');
            Route::put('/{item}', [FungsionalController::class, 'adminUpdate'])->name('update');
            Route::post('/{item}/toggle', [FungsionalController::class, 'adminToggle'])->name('toggle');
            Route::delete('/{item}', [FungsionalController::class, 'adminDestroy'])->name('destroy');
        });

        // Usul Penetapan Angka Kredit
        Route::get('/pak', [FungsionalController::class, 'pak'])->name('pak');

        // Daftar Referensi Master Kegiatan (untuk Staf, Kepala Tim, dll)
        Route::get('/daftar-kegiatan', [FungsionalController::class, 'daftarKegiatan'])->name('daftar-kegiatan');
        
        // Backward compatibility
        Route::get('/peraturan', [FungsionalController::class, 'peraturan'])->name('peraturan');
        Route::get('/tunjangan', [FungsionalController::class, 'tunjangan'])->name('tunjangan');
        Route::get('/petunjuk', [FungsionalController::class, 'petunjuk'])->name('petunjuk');

        // Dynamic Sub Menu Viewer
        Route::get('/{slug}', [FungsionalController::class, 'show'])->name('show');
    });
});

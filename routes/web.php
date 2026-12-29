<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\KompetensiController;
use App\Http\Controllers\OpdController;
use App\Http\Controllers\OpdExportController;
use App\Http\Controllers\OpdImportController;
use App\Http\Controllers\PnsController;
use App\Http\Controllers\SkjController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman Utama
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('dashboard');
});

/*
|--------------------------------------------------------------------------
| Halaman Guest (Belum Login)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.process');

});

/*
|--------------------------------------------------------------------------
| Halaman yang Membutuhkan Login
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active.user'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Master OPD — Super Admin dan Operator
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:super_admin,operator')
        ->group(function () {

            // Form Import Excel
            Route::get('/opds/import', [OpdImportController::class, 'create'])
                ->name('opds.import.create');

            // Proses Upload Excel
            Route::post('/opds/import', [OpdImportController::class, 'store'])
                ->name('opds.import.store');

            // Preview Excel
            Route::get('/opds/import/preview', [OpdImportController::class, 'preview'])
                ->name('opds.import.preview');

            // Konfirmasi Import ke MySQL
            Route::post('/opds/import/confirm', [OpdImportController::class, 'confirm'])
                ->name('opds.import.confirm');

            // Export Excel
            Route::get('/opds/export', [OpdExportController::class, 'export'])
                ->name('opds.export');

            // CRUD Master OPD
            Route::resource('opds', OpdController::class);

        });

    /*
    |--------------------------------------------------------------------------
    | Master PNS — Super Admin dan Operator
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:super_admin,operator')
        ->group(function () {

            // 1. Menampilkan daftar PNS
            Route::get('/pns', [PnsController::class, 'index'])
                ->name('pns.index');

            // 2. Menampilkan formulir tambah PNS
            Route::get('/pns/create', [PnsController::class, 'create'])
                ->name('pns.create');

            // 3. Menyimpan identitas PNS baru
            Route::post('/pns', [PnsController::class, 'store'])
                ->name('pns.store');

            // Formulir dan penyimpanan perubahan riwayat jabatan.
            Route::get('/pns/{pn}/riwayat-jabatan/create', [
                PnsController::class,
                'createRiwayatJabatan',
            ])->name('pns.riwayat-jabatan.create');

            Route::post('/pns/{pn}/riwayat-jabatan', [
                PnsController::class,
                'storeRiwayatJabatan',
            ])->name('pns.riwayat-jabatan.store');

            // Menampilkan Detail Profil dan Riwayat PNS.
            Route::get('/pns/{pn}', [PnsController::class, 'show'])
                ->name('pns.show');

            // 4. Menampilkan formulir edit identitas PNS
            Route::get('/pns/{pn}/edit', [PnsController::class, 'edit'])
                ->name('pns.edit');

            // 5. Memperbarui identitas PNS
            Route::put('/pns/{pn}', [PnsController::class, 'update'])
                ->name('pns.update');

        });

    /*
    |--------------------------------------------------------------------------
    | Master Jabatan — Super Admin dan Operator
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:super_admin,operator')
        ->group(function () {

            // Mengaktifkan atau menonaktifkan jabatan.
            Route::patch('/jabatans/{jabatan}/toggle-status', [
                JabatanController::class,
                'toggleStatus',
            ])->name('jabatans.toggle-status');

            // CRUD Master Jabatan tanpa penghapusan permanen.
            Route::resource('jabatans', JabatanController::class)
                ->parameters(['jabatans' => 'jabatan'])
                ->except(['destroy']);

        });
    /*
    |--------------------------------------------------------------------------
    | Kamus Kompetensi — Super Admin dan Operator
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:super_admin,operator')
        ->group(function () {

            // Menampilkan daftar kamus kompetensi.
            Route::get('/kompetensi', [
                KompetensiController::class,
                'index',
            ])->name('kompetensi.index');

            // Menampilkan detail kompetensi, level, dan indikator perilaku.
            Route::get('/kompetensi/{kompetensi}', [
                KompetensiController::class,
                'show',
            ])->name('kompetensi.show');

        });
    /*
    |--------------------------------------------------------------------------
    | Master SKJ — Super Admin dan Operator
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:super_admin,operator')
        ->group(function () {

            // Menampilkan daftar standar kompetensi jabatan.
            Route::get('/skj', [
                SkjController::class,
                'index',
            ])->name('skj.index');

            // Menampilkan detail dan riwayat versi SKJ.
            Route::get('/skj/{skj}', [
                SkjController::class,
                'show',
            ])->whereNumber('skj')
                ->name('skj.show');

        });

    /*
    |--------------------------------------------------------------------------
    | Logout — Semua Pengguna Login
    |--------------------------------------------------------------------------
    */

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

});

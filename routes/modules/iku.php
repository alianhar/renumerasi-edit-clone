<?php

use App\Http\Controllers\Iku\IkuController;
use App\Http\Controllers\Iku\IkuRealisasiController;
use App\Http\Controllers\Iku\IkuTargetFormulaController;
use App\Http\Controllers\Iku\IkuUnitKerjaController;
use App\Http\Controllers\Iku\KatalogKegiatanController;
use Illuminate\Support\Facades\Route;

/*
| Modul IKU. Dimuat dari routes/web.php di dalam grup auth + can:admin.
| Nama rute: iku.daftar.* (Daftar IKU), iku.unit.* (target/realisasi per unit), iku.katalog.* (katalog kegiatan),
| iku.target-formula.* (Target & Formula IKU).
| Rute statis (/data, /tambah, /salin, /katalog, /target-formula) dideklarasikan sebelum /{iku}.
*/

Route::prefix('iku')->name('iku.')->group(function () {
    // Halaman spesifikasi teknis: daftar IKU + detail + kalkulator simulasi.
    Route::controller(IkuTargetFormulaController::class)->prefix('target-formula')->name('target-formula.')->group(function () {
        Route::get('/', 'index')->name('index');
    });

    Route::controller(IkuController::class)->name('daftar.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data');
        Route::get('/tambah', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/salin', 'salin')->name('salin');
        Route::get('/{iku}', 'show')->whereUuid('iku')->name('show');
        Route::get('/{iku}/ubah', 'edit')->whereUuid('iku')->name('edit');
        Route::put('/{iku}', 'update')->whereUuid('iku')->name('update');
        Route::delete('/{iku}', 'destroy')->whereUuid('iku')->name('destroy');
    });

    // Katalog kegiatan IKU pada tahun terpilih.
    Route::controller(KatalogKegiatanController::class)->prefix('katalog')->name('katalog.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data');
        Route::post('/', 'store')->name('store');
        Route::put('/{katalogKegiatan}', 'update')->whereUuid('katalogKegiatan')->name('update');
        Route::delete('/{katalogKegiatan}', 'destroy')->whereUuid('katalogKegiatan')->name('destroy');
    });

    // Kalkulator simulasi (tanpa simpan) dan input realisasi level universitas.
    Route::controller(IkuRealisasiController::class)->name('daftar.')->group(function () {
        Route::post('/{iku}/simulasi', 'simulasi')->whereUuid('iku')->name('simulasi');
        Route::put('/{iku}/realisasi', 'simpan')->whereUuid('iku')->name('realisasi');
    });

    // Target & realisasi per unit kerja.
    Route::controller(IkuUnitKerjaController::class)->prefix('/{iku}/unit')->name('unit.')->group(function () {
        Route::get('/', 'index')->whereUuid('iku')->name('index');
        Route::get('/data', 'data')->whereUuid('iku')->name('data');
        Route::post('/', 'store')->whereUuid('iku')->name('store');
        Route::put('/{ikuUnitKerja}', 'update')->whereUuid(['iku', 'ikuUnitKerja'])->name('update');
        Route::delete('/{ikuUnitKerja}', 'destroy')->whereUuid(['iku', 'ikuUnitKerja'])->name('destroy');
    });
});

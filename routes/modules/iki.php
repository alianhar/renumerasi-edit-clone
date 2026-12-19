<?php

use App\Http\Controllers\Iki\IkiController;
use App\Http\Controllers\Iki\SifatKomponenController;
use App\Http\Controllers\Iki\SubIkiController;
use Illuminate\Support\Facades\Route;

/*
| Modul IKI. Dimuat dari routes/web.php di dalam grup auth + can:admin.
| Rute statis (/data, /tambah, /simulasi, /sifat-komponen) dideklarasikan sebelum /{iki}.
*/

Route::prefix('iki')->name('iki.')->group(function () {
    Route::controller(SifatKomponenController::class)->prefix('sifat-komponen')->name('sifat-komponen.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data');
        Route::post('/', 'store')->name('store');
        Route::put('/{sifatKomponen}', 'update')->whereUuid('sifatKomponen')->name('update');
        Route::delete('/{sifatKomponen}', 'destroy')->whereUuid('sifatKomponen')->name('destroy');
    });

    Route::controller(IkiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/dosen', 'dosen')->name('dosen.index');
        Route::get('/tendik', 'tendik')->name('tendik.index');
        Route::get('/data', 'data')->name('data');
        Route::get('/tambah', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/simulasi/struktur', 'strukturSimulasi')->name('simulasi.struktur');
        Route::post('/simulasi', 'simulasi')->name('simulasi');
        Route::get('/{iki}', 'show')->whereUuid('iki')->name('show');
        Route::get('/{iki}/ubah', 'edit')->whereUuid('iki')->name('edit');
        Route::put('/{iki}', 'update')->whereUuid('iki')->name('update');
        Route::delete('/{iki}', 'destroy')->whereUuid('iki')->name('destroy');
    });

    Route::controller(SubIkiController::class)->prefix('/{iki}/sub')->name('sub.')->group(function () {
        Route::get('/', 'index')->whereUuid('iki')->name('index');
        Route::get('/data', 'data')->whereUuid('iki')->name('data');
        Route::post('/', 'store')->whereUuid('iki')->name('store');
        Route::put('/{subIki}', 'update')->whereUuid(['iki', 'subIki'])->name('update');
        Route::delete('/{subIki}', 'destroy')->whereUuid(['iki', 'subIki'])->name('destroy');
    });
});

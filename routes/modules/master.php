<?php

use App\Http\Controllers\Master\JabatanController;
use App\Http\Controllers\Master\GolonganPangkatController;
use App\Http\Controllers\Master\KelompokIndikatorController;
use App\Http\Controllers\Master\SasaranIndikatorController;
use App\Http\Controllers\Master\SatuanController;
use App\Http\Controllers\Master\SumberSistemController;
use App\Http\Controllers\Master\TahunAnggaranController;
use App\Http\Controllers\Master\UnitKerjaController;
use Illuminate\Support\Facades\Route;

/*
| Modul Data Master. Dimuat dari routes/web.php di dalam grup auth + can:admin.
| Pola per entitas (rujukan: Satuan): index (halaman), data (JSON DataTables), store, update, destroy.
*/

Route::prefix('master')->name('master.')->group(function () {
    Route::controller(GolonganPangkatController::class)->prefix('golongan-pangkat')->name('golongan-pangkat.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data');
        Route::post('/', 'store')->name('store');
        Route::put('/{golonganPangkat}', 'update')->whereUuid('golonganPangkat')->name('update');
        Route::delete('/{golonganPangkat}', 'destroy')->whereUuid('golonganPangkat')->name('destroy');
    });

    Route::controller(TahunAnggaranController::class)->prefix('tahun-anggaran')->name('tahun-anggaran.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data');
        Route::post('/', 'store')->name('store');
        Route::put('/{tahunAnggaran}', 'update')->whereUuid('tahunAnggaran')->name('update');
        Route::delete('/hapus-banyak', 'hapusBanyak')->name('hapus-banyak');
        Route::delete('/{tahunAnggaran}', 'destroy')->whereUuid('tahunAnggaran')->name('destroy');
    });

    Route::controller(UnitKerjaController::class)->prefix('unit-kerja')->name('unit-kerja.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data');
        Route::post('/', 'store')->name('store');
        Route::put('/{unitKerja}', 'update')->whereUuid('unitKerja')->name('update');
        Route::delete('/hapus-banyak', 'hapusBanyak')->name('hapus-banyak');
        Route::delete('/{unitKerja}', 'destroy')->whereUuid('unitKerja')->name('destroy');
    });

    Route::controller(JabatanController::class)->prefix('jabatan')->name('jabatan.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data');
        Route::post('/', 'store')->name('store');
        Route::put('/{jabatan}', 'update')->whereUuid('jabatan')->name('update');
        Route::delete('/hapus-banyak', 'hapusBanyak')->name('hapus-banyak');
        Route::delete('/{jabatan}', 'destroy')->whereUuid('jabatan')->name('destroy');
    });

    Route::controller(SatuanController::class)->prefix('satuan')->name('satuan.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data');
        Route::post('/', 'store')->name('store');
        Route::put('/{satuan}', 'update')->whereUuid('satuan')->name('update');
        Route::delete('/hapus-banyak', 'hapusBanyak')->name('hapus-banyak');
        Route::delete('/{satuan}', 'destroy')->whereUuid('satuan')->name('destroy');
    });

    Route::controller(SumberSistemController::class)->prefix('sumber-sistem')->name('sumber-sistem.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data');
        Route::post('/', 'store')->name('store');
        Route::put('/{sumberSistem}', 'update')->whereUuid('sumberSistem')->name('update');
        Route::delete('/hapus-banyak', 'hapusBanyak')->name('hapus-banyak');
        Route::delete('/{sumberSistem}', 'destroy')->whereUuid('sumberSistem')->name('destroy');
    });

    Route::controller(KelompokIndikatorController::class)->prefix('kelompok-indikator')->name('kelompok-indikator.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data');
        Route::post('/', 'store')->name('store');
        Route::put('/{kelompokIndikator}', 'update')->whereUuid('kelompokIndikator')->name('update');
        Route::delete('/hapus-banyak', 'hapusBanyak')->name('hapus-banyak');
        Route::delete('/{kelompokIndikator}', 'destroy')->whereUuid('kelompokIndikator')->name('destroy');
    });

    Route::controller(SasaranIndikatorController::class)->prefix('sasaran-indikator')->name('sasaran-indikator.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data');
        Route::post('/', 'store')->name('store');
        Route::put('/{sasaranIndikator}', 'update')->whereUuid('sasaranIndikator')->name('update');
        Route::delete('/hapus-banyak', 'hapusBanyak')->name('hapus-banyak');
        Route::delete('/{sasaranIndikator}', 'destroy')->whereUuid('sasaranIndikator')->name('destroy');
    });
});

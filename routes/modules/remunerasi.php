<?php

// use App\Http\Controllers\Remunerasi\AppSettingController;
use App\Http\Controllers\Remunerasi\GradeRemunerasiController;
use App\Http\Controllers\Remunerasi\AppSettingController;
use App\Http\Controllers\Remunerasi\BkdController;
use App\Http\Controllers\Remunerasi\RemunerasiController;
use Illuminate\Support\Facades\Route;

Route::prefix('remunerasi')->name('remunerasi.')->controller(RemunerasiController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/rubrik', 'rubrik')->name('rubrik.index');
    Route::get('/simulator', 'simulator')->name('simulator.index');
    Route::get('/data', 'data')->name('data');
    Route::get('/struktur', 'struktur')->name('struktur');
    Route::get('/perbandingan', 'perbandingan')->name('perbandingan.index');
    Route::post('/simulasi', 'simulasi')->name('simulasi');
    Route::post('/perbandingan', 'simpanPerbandingan')->name('perbandingan.store');
    Route::delete('/perbandingan/{id}', 'hapusPerbandingan')->whereUuid('id')->name('perbandingan.destroy');
});

Route::prefix('remunerasi/pengaturan')->name('remunerasi.pengaturan.')
    ->controller(AppSettingController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::put('/{appSetting}', 'update')->whereUuid('appSetting')->name('update');
    });

Route::prefix('remunerasi/bkd')->name('remunerasi.bkd.')
    ->controller(BkdController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data');
        Route::get('/pegawai', 'pegawai')->name('pegawai');
        Route::post('/', 'store')->name('store');
        Route::put('/{bkdSemester}', 'update')->whereUuid('bkdSemester')->name('update');
    });

Route::prefix('remunerasi/grade')->name('remunerasi.grade.')
    ->controller(GradeRemunerasiController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data');
        Route::post('/', 'store')->name('store');
        Route::put('/{gradeRemunerasi}', 'update')->whereUuid('gradeRemunerasi')->name('update');
        Route::delete('/hapus-banyak', 'hapusBanyak')->name('hapus-banyak');
        Route::delete('/{gradeRemunerasi}', 'destroy')->whereUuid('gradeRemunerasi')->name('destroy');
    });

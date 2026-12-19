<?php

use App\Http\Controllers\PencarianController;
use App\Http\Controllers\PengaturanController;
use Illuminate\Support\Facades\Route;

/*
| Modul pengaturan umum, logo aplikasi, dan pencarian umum.
| Logo bersifat publik agar dapat tampil di halaman masuk; pengaturan hanya admin.
*/

Route::get('/logo-aplikasi', [PengaturanController::class, 'logo'])->name('pengaturan.logo');

Route::middleware(['auth'])->group(function () {
    Route::get('/pencarian', [PencarianController::class, 'index'])->name('pencarian.index');
});

Route::middleware(['auth', 'can:admin'])->group(function () {
    Route::controller(PengaturanController::class)->prefix('pengaturan')->name('pengaturan.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('/', 'update')->name('update');
    });
});

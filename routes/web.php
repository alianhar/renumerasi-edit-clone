<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TahunAnggaranController;
use Illuminate\Support\Facades\Route;

/*
| Peta URL aplikasi. Route modul TIDAK ditulis di sini: buat routes/modules/<modul>.php lalu
| tambahkan satu baris require di grup admin di bawah (WORKFLOW.md §3).
*/

Route::middleware(['guest'])->group(function () {
    Route::get('/', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::post('/tahun-anggaran/pilih', [TahunAnggaranController::class, 'pilih'])->name('tahun-anggaran.pilih');

    // Halaman admin (Gate 'admin' di AppServiceProvider). Otorisasi per aksi tetap lewat Policy.
    Route::middleware(['can:admin'])->group(function () {
        require __DIR__.'/modules/master.php';
        require __DIR__.'/modules/iku.php';
        require __DIR__.'/modules/iki.php';
        require __DIR__.'/modules/pengguna.php';
        require __DIR__.'/modules/remunerasi.php';
        require __DIR__.'/modules/kepegawaian.php';
    });
});

require __DIR__.'/modules/pengaturan.php';

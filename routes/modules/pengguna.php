<?php

use App\Http\Controllers\Pengguna\RiwayatAktivitasController;
use Illuminate\Support\Facades\Route;

/*
| Modul Pengguna (Riwayat Aktivitas). Dimuat dari routes/web.php di dalam grup auth + can:admin.
| Read-only untuk audit_log (SECURITY.md §6).
*/

Route::prefix('pengguna')->name('pengguna.')->group(function () {
    Route::controller(RiwayatAktivitasController::class)->prefix('aktivitas')->name('aktivitas.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data');
        Route::get('/{auditLog}', 'show')->whereUuid('auditLog')->name('show');
    });
});

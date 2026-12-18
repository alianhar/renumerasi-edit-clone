<?php

use App\Http\Controllers\Iku\IkuController;
use Illuminate\Support\Facades\Route;

/*
| Modul IKU. Dimuat dari routes/web.php di dalam grup auth + can:admin.
| Nama rute: iku.daftar.* (Daftar IKU), iku.unit.* (target/realisasi per unit), iku.katalog.* (katalog kegiatan).
| Rute statis (/data, /tambah, /salin, /katalog) dideklarasikan sebelum /{iku}.
*/

Route::prefix('iku')->name('iku.')->group(function () {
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
});

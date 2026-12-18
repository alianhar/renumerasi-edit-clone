<?php

use App\Http\Controllers\Master\SatuanController;
use Illuminate\Support\Facades\Route;

/*
| Modul Data Master. Dimuat dari routes/web.php di dalam grup auth + can:admin.
| Pola per entitas (rujukan: Satuan): index (halaman), data (JSON DataTables), store, update, destroy.
*/

Route::prefix('master')->name('master.')->group(function () {
    Route::controller(SatuanController::class)->prefix('satuan')->name('satuan.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/data', 'data')->name('data');
        Route::post('/', 'store')->name('store');
        Route::put('/{satuan}', 'update')->whereUuid('satuan')->name('update');
        Route::delete('/{satuan}', 'destroy')->whereUuid('satuan')->name('destroy');
    });
});

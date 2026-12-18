<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('auth.index'))->name('login');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, "index"]);
});

Route::middleware(['guest'])->group(function () {
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});
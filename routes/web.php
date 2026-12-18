<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('auth.index'))->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');

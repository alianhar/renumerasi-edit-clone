<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth'])->group(function () {
    
});

Route::middleware(['guest'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, "index"]);
});
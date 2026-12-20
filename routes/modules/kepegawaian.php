<?php

use App\Http\Controllers\Kepegawaian\JenisKepegawaianController;
use App\Http\Controllers\Kepegawaian\KategoriPegawaiController;
use App\Http\Controllers\Kepegawaian\PangkatGolonganController;
use App\Http\Controllers\Kepegawaian\ProfilePegawaiController;
use App\Http\Controllers\Kepegawaian\UnorController;
use Illuminate\Support\Facades\Route;

Route::prefix('kepegawaian')->name('kepegawaian.')->group(function () {
    // Master Pangkat & Golongan
    Route::get('/pangkat-golongan', [PangkatGolonganController::class, 'index'])->name('pangkat.index');
    Route::get('/pangkat-golongan/data', [PangkatGolonganController::class, 'data'])->name('pangkat.data');
    Route::post('/pangkat-golongan', [PangkatGolonganController::class, 'store'])->name('pangkat.store');
    Route::put('/pangkat-golongan/{pangkatGolongan}', [PangkatGolonganController::class, 'update'])->name('pangkat.update')->whereUuid('pangkatGolongan');
    Route::delete('/pangkat-golongan/hapus-banyak', [PangkatGolonganController::class, 'hapusBanyak'])->name('pangkat.hapus-banyak');
    Route::delete('/pangkat-golongan/{pangkatGolongan}', [PangkatGolonganController::class, 'destroy'])->name('pangkat.destroy')->whereUuid('pangkatGolongan');

    // Master UNOR (CRUD + Org Chart Tree)
    Route::get('/unor', [UnorController::class, 'index'])->name('unor.index');
    Route::get('/unor/data', [UnorController::class, 'data'])->name('unor.data');
    Route::get('/unor/tree', [UnorController::class, 'tree'])->name('unor.tree');
    Route::post('/unor', [UnorController::class, 'store'])->name('unor.store');
    Route::put('/unor/{unor}', [UnorController::class, 'update'])->name('unor.update')->whereUuid('unor');
    Route::delete('/unor/{unor}', [UnorController::class, 'destroy'])->name('unor.destroy')->whereUuid('unor');

    // Master Jenis Kepegawaian
    Route::get('/jenis-kepegawaian', [JenisKepegawaianController::class, 'index'])->name('jenis.index');
    Route::get('/jenis-kepegawaian/data', [JenisKepegawaianController::class, 'data'])->name('jenis.data');
    Route::post('/jenis-kepegawaian', [JenisKepegawaianController::class, 'store'])->name('jenis.store');
    Route::put('/jenis-kepegawaian/{jenisKepegawaian}', [JenisKepegawaianController::class, 'update'])->name('jenis.update')->whereUuid('jenisKepegawaian');
    Route::delete('/jenis-kepegawaian/{jenisKepegawaian}', [JenisKepegawaianController::class, 'destroy'])->name('jenis.destroy')->whereUuid('jenisKepegawaian');

    // Master Kategori Pegawai
    Route::get('/kategori-pegawai', [KategoriPegawaiController::class, 'index'])->name('kategori.index');
    Route::get('/kategori-pegawai/data', [KategoriPegawaiController::class, 'data'])->name('kategori.data');
    Route::post('/kategori-pegawai', [KategoriPegawaiController::class, 'store'])->name('kategori.store');
    Route::put('/kategori-pegawai/{kategoriPegawai}', [KategoriPegawaiController::class, 'update'])->name('kategori.update')->whereUuid('kategoriPegawai');
    Route::delete('/kategori-pegawai/{kategoriPegawai}', [KategoriPegawaiController::class, 'destroy'])->name('kategori.destroy')->whereUuid('kategoriPegawai');

    // Profile Pegawai + Riwayat Jabatan & Riwayat Pangkat/Golongan
    Route::get('/pegawai', [ProfilePegawaiController::class, 'index'])->name('pegawai.index');
    Route::get('/pegawai/data', [ProfilePegawaiController::class, 'data'])->name('pegawai.data');
    Route::post('/pegawai', [ProfilePegawaiController::class, 'store'])->name('pegawai.store');
    Route::get('/pegawai/{profilePegawai}/profil', [ProfilePegawaiController::class, 'profil'])->name('pegawai.profil')->whereUuid('profilePegawai');
    Route::get('/pegawai/{profilePegawai}', [ProfilePegawaiController::class, 'show'])->name('pegawai.show')->whereUuid('profilePegawai');
    Route::put('/pegawai/{profilePegawai}', [ProfilePegawaiController::class, 'update'])->name('pegawai.update')->whereUuid('profilePegawai');
    Route::delete('/pegawai/{profilePegawai}', [ProfilePegawaiController::class, 'destroy'])->name('pegawai.destroy')->whereUuid('profilePegawai');

    Route::post('/pegawai/{profilePegawai}/riwayat-jabatan', [ProfilePegawaiController::class, 'storeRiwayatJabatan'])->name('pegawai.riwayat-jabatan.store')->whereUuid('profilePegawai');
    Route::delete('/pegawai/{profilePegawai}/riwayat-jabatan/{riwayatJabatan}', [ProfilePegawaiController::class, 'destroyRiwayatJabatan'])->name('pegawai.riwayat-jabatan.destroy')->whereUuid(['profilePegawai', 'riwayatJabatan']);

    Route::post('/pegawai/{profilePegawai}/riwayat-pangkat', [ProfilePegawaiController::class, 'storeRiwayatPangkat'])->name('pegawai.riwayat-pangkat.store')->whereUuid('profilePegawai');
    Route::delete('/pegawai/{profilePegawai}/riwayat-pangkat/{riwayatPangkat}', [ProfilePegawaiController::class, 'destroyRiwayatPangkat'])->name('pegawai.riwayat-pangkat.destroy')->whereUuid(['profilePegawai', 'riwayatPangkat']);
});

<?php

use App\Http\Controllers\DonasiController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\KontenController;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::beranda')->name('beranda');
Route::livewire('/profil', 'pages::profil')->name('profil');
Route::livewire('/jadwal-sholat', 'pages::jadwal-sholat')->name('jadwal-sholat');
Route::livewire('/keuangan', 'pages::keuangan')->name('keuangan');
Route::livewire('/donasi', 'pages::donasi')->name('donasi');
Route::livewire('/donasi/konfirmasi', 'pages::konfirmasi-donasi')
    ->middleware(['auth', 'data-diri'])
    ->name('donasi.konfirmasi');

Route::get('/donasi/qris/{kanal}', [DonasiController::class, 'qris'])
    ->name('donasi.qris');
Route::get('/donasi/kampanye/{kampanye}/gambar', [DonasiController::class, 'gambarKampanye'])
    ->name('donasi.kampanye.gambar');
Route::get('/donasi/bukti/{konfirmasi}', [DonasiController::class, 'bukti'])
    ->middleware(['auth', 'data-diri'])
    ->name('donasi.bukti');

Route::livewire('/akun', 'pages::akun')
    ->middleware('auth')
    ->name('akun');

Route::middleware('guest')->group(function (): void {
    Route::livewire('/masuk', 'pages::masuk')->name('login');
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::post('/keluar', [GoogleAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/keuangan/bukti/{transaksi}', [KeuanganController::class, 'bukti'])
    ->middleware('auth')
    ->name('keuangan.bukti');

Route::get('/keuangan/cetak/{tahun}/{bulan}', [KeuanganController::class, 'cetak'])
    ->where(['tahun' => '[0-9]{4}', 'bulan' => '[0-9]{1,2}'])
    ->middleware('auth')
    ->name('keuangan.cetak');

Route::get('/kegiatan/{kegiatan:slug}/gambar', [KontenController::class, 'gambarKegiatan'])
    ->name('kegiatan.gambar');

Route::get('/kabar/{kabar:slug}/gambar', [KontenController::class, 'gambarKabar'])
    ->name('kabar.gambar');

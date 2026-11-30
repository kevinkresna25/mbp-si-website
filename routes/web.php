<?php

use App\Http\Controllers\DonasiController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\KontenController;
use App\Http\Controllers\RelawanController;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::beranda')->name('beranda');
Route::livewire('/about', 'pages::profil')->name('profil');
Route::livewire('/prayer-times', 'pages::jadwal-sholat')->name('jadwal-sholat');
Route::livewire('/finance', 'pages::keuangan')->name('keuangan');
Route::livewire('/donate', 'pages::donasi')->name('donasi');
Route::livewire('/donasi/konfirmasi', 'pages::konfirmasi-donasi')
    ->middleware(['auth', 'data-diri'])
    ->name('donasi.konfirmasi');
Route::livewire('/sedekah/{sedekah:referensi}', 'pages::sedekah-qris')
    ->middleware('auth')
    ->name('sedekah.qris');
Route::livewire('/donors', 'pages::papan-sedekah')->name('papan-sedekah');

Route::get('/donasi/qris/{kanal}', [DonasiController::class, 'qris'])
    ->name('donasi.qris');
Route::get('/donate/campaigns/{kampanye}/image', [DonasiController::class, 'gambarKampanye'])
    ->name('donasi.kampanye.gambar');
Route::get('/donasi/bukti/{konfirmasi}', [DonasiController::class, 'bukti'])
    ->middleware(['auth', 'data-diri'])
    ->name('donasi.bukti');

Route::livewire('/relawan', 'pages::relawan')
    ->middleware(['auth', 'data-diri'])
    ->name('relawan');
Route::get('/relawan/bukti/{klaim}', [RelawanController::class, 'bukti'])
    ->middleware('auth')
    ->name('relawan.bukti');

Route::livewire('/akun', 'pages::akun')
    ->middleware('auth')
    ->name('akun');

Route::middleware('guest')->group(function (): void {
    Route::livewire('/login', 'pages::masuk')->name('login');
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::post('/logout', [GoogleAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/finance/attachments/{transaksi}', [KeuanganController::class, 'bukti'])
    ->middleware('auth')
    ->name('keuangan.bukti');

Route::get('/finance/print/{tahun}/{bulan}', [KeuanganController::class, 'cetak'])
    ->where(['tahun' => '[0-9]{4}', 'bulan' => '[0-9]{1,2}'])
    ->middleware('auth')
    ->name('keuangan.cetak');

Route::livewire('/events', 'pages::kegiatan')->name('kegiatan');
Route::livewire('/events/{kegiatan:slug}', 'pages::kegiatan-detail')->name('kegiatan.detail');

Route::get('/events/{kegiatan:slug}/image', [KontenController::class, 'gambarKegiatan'])
    ->name('kegiatan.gambar');

Route::livewire('/news', 'pages::kabar')->name('kabar');
Route::livewire('/news/{kabar:slug}', 'pages::kabar-detail')->name('kabar.detail');

Route::get('/news/{kabar:slug}/image', [KontenController::class, 'gambarKabar'])
    ->name('kabar.gambar');

Route::livewire('/gallery', 'pages::galeri')->name('galeri');
Route::livewire('/contact', 'pages::kontak')->name('kontak');
Route::livewire('/organization', 'pages::struktur')->name('struktur');
Route::livewire('/privacy', 'pages::privasi')->name('privasi');

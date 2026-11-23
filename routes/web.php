<?php

use App\Http\Controllers\GoogleAuthController;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::beranda')->name('beranda');
Route::livewire('/profil', 'pages::profil')->name('profil');

Route::middleware('guest')->group(function (): void {
    Route::livewire('/masuk', 'pages::masuk')->name('login');
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::post('/keluar', [GoogleAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::beranda')->name('beranda');
Route::livewire('/profil', 'pages::profil')->name('profil');

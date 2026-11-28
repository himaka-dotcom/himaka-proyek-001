<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.beranda')->name('home');
Route::view('/beranda', 'pages.beranda')->name('beranda');
Route::view('/alur-pemesanan', 'pages.alur-pemesanan')->name('alur-pemesanan');
Route::view('/cek-status-tiket', 'pages.cek-status-tiket')->name('cek-status-tiket');
Route::view('/ketentuan-cod', 'pages.ketentuan-cod')->name('ketentuan-cod');

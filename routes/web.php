<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\StokComtroller;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'index'])->name('login');
Route::post('/login', [LoginController::class, 'authenticate'])->name('login.attempt')->middleware('throttle:5,1');

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan');
Route::get('/stok', [StokComtroller::class, 'index'])->name('stok');

// Dashboard Admin
// Route::middleware('auth')->group(function (): void {
//     Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
//     Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan');
// });

Route::view('/', 'pages.beranda')->name('home');
Route::view('/beranda', 'pages.beranda')->name('beranda');
Route::view('/alur-pemesanan', 'pages.alur-pemesanan')->name('alur-pemesanan');
Route::view('/cek-status-tiket', 'pages.cek-status-tiket')->name('cek-status-tiket');
Route::view('/ketentuan-cod', 'pages.ketentuan-cod')->name('ketentuan-cod');

<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DetailProdukController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\RiwayatPesananController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Login
Route::get('/login', [LoginController::class, 'index'])->name('login');
Route::post('/login', [LoginController::class, 'authenticate'])->name('login.attempt')->middleware('throttle:5,1');

// Admin
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan');
Route::get('/stok', [StokController::class, 'index'])->name('stok');
Route::get('/keuangan', [KeuanganController::class, 'index'])->name('keuangan');
Route::get('/user', [UserController::class, 'index'])->name('user');

// USER
Route::get('/detail-produk', [DetailProdukController::class, 'index'])->name('detail-produk');
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
Route::get('/riwayat-pesanan', [RiwayatPesananController::class, 'index'])->name('riwayat-pesanan');

// Dashboard Admin
// Route::middleware('auth')->group(function (): void {
//     Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
//     Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan');
//  Route::get('/stok', [StokComtroller::class, 'index'])->name('stok');
// Route::get('/keuangan', [KeuanganController::class, 'index'])->name('keuangan');
// });

Route::view('/', 'pages.beranda')->name('home');
Route::view('/beranda', 'pages.beranda')->name('beranda');
Route::view('/alur-pemesanan', 'pages.alur-pemesanan')->name('alur-pemesanan');
Route::view('/cek-status-tiket', 'pages.cek-status-tiket')->name('cek-status-tiket');
Route::view('/ketentuan-cod', 'pages.ketentuan-cod')->name('ketentuan-cod');

<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DetailProdukController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\RiwayatPesananController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Login Auth
Route::get('/login', [LoginController::class, 'index'])->name('login');
Route::post('/login', [LoginController::class, 'authenticate'])->name('login.attempt')->middleware('throttle:5,1');

// Publik
Route::post('/pesanan', [OrderController::class, 'store'])->name('orders.store');

// Admin
Route::middleware(['auth', 'role:super_admin,admin,secretary,treasurer'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan');
    Route::get('/pesanan/export', [PesananController::class, 'export'])->name('orders.export');
    Route::get('/stok', [StokController::class, 'index'])->name('stok');
    Route::post('/stok/adjust', [StokController::class, 'adjust'])->name('stok.adjust');
    Route::get('/keuangan', [KeuanganController::class, 'index'])->name('keuangan');
    Route::get('/user', [UserController::class, 'index'])->name('user');
    Route::post('/user', [UserController::class, 'store'])->name('user.store');
    Route::patch('/user/{user}', [UserController::class, 'update'])->name('user.update');
    Route::delete('/user/{user}', [UserController::class, 'destroy'])->name('user.destroy');
    Route::patch('/pesanan/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
    Route::patch('/pesanan/{order}/payment', [OrderController::class, 'markPaid'])->name('orders.payment');
    Route::post('/pesanan/{order}/handover', [OrderController::class, 'handover'])->name('orders.handover');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Halaman User
    Route::get('/detail-produk', [DetailProdukController::class, 'index'])->name('detail-produk');
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
    Route::get('/riwayat-pesanan', [RiwayatPesananController::class, 'index'])->name('riwayat-pesanan');
});

// User
Route::get('/detail-produk', [DetailProdukController::class, 'index'])->name('detail-produk');
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
Route::get('/riwayat-pesanan', [RiwayatPesananController::class, 'index'])->name('riwayat-pesanan');

// Landing Page
Route::view('/', 'pages.beranda')->name('home');
Route::view('/beranda', 'pages.beranda')->name('beranda');
Route::view('/alur-pemesanan', 'pages.alur-pemesanan')->name('alur-pemesanan');
Route::get('/cek-status-tiket', [OrderController::class, 'lookup'])->name('orders.lookup');
Route::view('/ketentuan-cod', 'pages.ketentuan-cod')->name('ketentuan-cod');

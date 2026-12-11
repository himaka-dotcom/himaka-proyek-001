<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DetailProdukController;
use App\Http\Controllers\KatalogProdukController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RiwayatPesananController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Login Auth
Route::get('/login', [LoginController::class, 'index'])->name('login');
Route::post('/login', [LoginController::class, 'authenticate'])->name('login.attempt')->middleware('throttle:5,1');

// Publik
Route::post('/pesanan', [OrderController::class, 'store'])->name('orders.store')->middleware('throttle:orders');

// Admin: halaman operasional boleh dilihat semua staf
Route::middleware(['auth', 'role:super_admin,admin,secretary,treasurer'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan');
    Route::get('/pesanan/manual', [PesananController::class, 'create'])->name('pesanan.manual');
    Route::get('/pesanan/export', [PesananController::class, 'export'])->name('orders.export');
    Route::get('/stok', [StokController::class, 'index'])->name('stok');
});

// Admin Sekertaris
Route::middleware(['auth', 'role:super_admin,admin,secretary'])->group(function () {
    Route::get('/keuangan', [KeuanganController::class, 'index'])->name('keuangan');
    Route::post('/pesanan/manual', [PesananController::class, 'storeManual'])->name('orders.manual.store');
    Route::post('/stok/paper-type', [StokController::class, 'store'])->name('stok.paper-types.store');
    Route::delete('/stok/paper-type/{paperType}', [StokController::class, 'destroy'])->name('stok.paper-types.destroy');
    Route::post('/stok/paper-type/update', [StokController::class, 'updatePaperType'])->name('stok.paper-types.update');
    Route::post('/stok/paper-type/image/update', [StokController::class, 'updateImage'])->name('stok.paper-types.image.update');
    Route::post('/stok/paper-type/batch', [StokController::class, 'updateBatch'])->name('stok.paper-types.batch-update');
    Route::post('/stok/adjust', [StokController::class, 'adjust'])->name('stok.adjust');
    Route::patch('/pesanan/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
});

// Keuangan: sekretaris boleh melihat, bendahara mengelola
Route::middleware(['auth', 'role:super_admin,secretary,treasurer'])->group(function () {
    Route::get('/keuangan', [KeuanganController::class, 'index'])->name('keuangan');
});

Route::middleware(['auth', 'role:super_admin,treasurer'])->group(function () {
    Route::patch('/pesanan/{order}/payment', [OrderController::class, 'markPaid'])->name('orders.payment');
    Route::post('/pesanan/{order}/handover', [OrderController::class, 'handover'])->name('orders.handover');
});

// Manajemen user: hanya super admin
Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/user', [UserController::class, 'index'])->name('user');
    Route::post('/user', [UserController::class, 'store'])->name('user.store');
    Route::patch('/user/{user}', [UserController::class, 'update'])->name('user.update');
    Route::delete('/user/{user}', [UserController::class, 'destroy'])->name('user.destroy');
});

// User
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/riwayat-pesanan', [RiwayatPesananController::class, 'index'])->name('riwayat-pesanan');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/katalog-produk', [KatalogProdukController::class, 'index'])->name('katalog-produk');
});
Route::get('/detail-produk/{id?}', [DetailProdukController::class, 'index'])
    ->name('detail-produk')
    ->whereNumber('id');
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');

// Landing Page
Route::view('/', 'pages.beranda')->name('home');
Route::view('/beranda', 'pages.beranda')->name('beranda');
Route::view('/alur-pemesanan', 'pages.alur-pemesanan')->name('alur-pemesanan');
Route::get('/cek-status-tiket', [OrderController::class, 'lookup'])->name('orders.lookup');
Route::view('/ketentuan-cod', 'pages.ketentuan-cod')->name('ketentuan-cod');

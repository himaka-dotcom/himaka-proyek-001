<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DetailProduk;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'index'])->name('login');
Route::post('/login', [LoginController::class, 'authenticate'])->name('login.attempt')->middleware('throttle:5,1');

// Uji Coba Login
// Route::post('/login', function (Request $request) {
//     if ($request->email === 'admin@gmail.com') {
//         session(['role' => 'admin']);
//         return redirect('/admin/dashboard');
//     }
//     session(['role' => 'user']);
//     return redirect('/user/dashboard');
// })->name('login.dummy');

// Route::get('/admin/dashboard', function () {
//     if (session('role') !== 'admin') {
//         return redirect('/login');
//     }
//     return view('admin.dashboard');
// });

// Route::get('/user/dashboard', function () {
//     if (session('role') !== 'user') {
//         return redirect('/login');
//     }
//     return view('user.dashboard');
// });



// Admin
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan');
Route::get('/stok', [StokController::class, 'index'])->name('stok');
Route::get('/keuangan', [KeuanganController::class, 'index'])->name('keuangan');
Route::get('/user', [UserController::class, 'index'])->name('user');

// USER
Route::get('/detail-produk', [DetailProduk::class, 'index'])->name('detail-produk');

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

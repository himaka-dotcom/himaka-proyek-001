<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Satu kuota per identitas, bukan per IP: banyak mahasiswa bisa berbagi IP kampus.
        // Guest tetap dibatasi per IP sebagai backstop karena kunci sesi bisa di-reset klien.
        RateLimiter::for('orders', fn (Request $request) => $request->user()
            ? Limit::perMinute(10)->by('user:'.$request->user()->id)
            : [
                Limit::perMinute(10)->by('session:'.$request->session()->getId()),
                Limit::perMinute(60)->by('ip:'.$request->ip()),
            ]);
    }
}

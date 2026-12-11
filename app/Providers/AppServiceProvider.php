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
        RateLimiter::for('orders', fn (Request $request) => Limit::perMinute(10)
            ->by($request->user()?->id ?: $request->session()->getId()));
    }
}

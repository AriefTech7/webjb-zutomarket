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
        RateLimiter::for('admin-login', fn (Request $request): Limit => Limit::perMinute(5)
            ->by($request->ip()));
        RateLimiter::for('account-auth', fn (Request $request): Limit => Limit::perMinute(10)
            ->by($request->ip()));
        // Creating or removing admins checks the admin's password, so cap guesses per signed-in admin.
        RateLimiter::for('admin-accounts', fn (Request $request): Limit => Limit::perMinute(30)
            ->by('admin-accounts:'.($request->user()?->id ?? $request->ip()))
            ->response(fn () => back()->with('error', 'Terlalu banyak perubahan sekaligus. Tunggu 1 menit, lalu coba lagi.')));
    }
}

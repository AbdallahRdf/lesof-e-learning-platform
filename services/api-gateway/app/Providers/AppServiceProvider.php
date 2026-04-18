<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;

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
        // Strict limit for Login/Register
        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(config('services.rate_limits.auth'))->by($request->ip());
        });

        // Standard limit for General API usage
        RateLimiter::for('api', function (Request $request) {
            return $request->hasHeader('x-user-id')
                ? Limit::perMinute(config('services.rate_limits.protected'))->by($request->header('x-user-id'))
                : Limit::perMinute(config('services.rate_limits.public'))->by($request->ip());
        });
    }
}

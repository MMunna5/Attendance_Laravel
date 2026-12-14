<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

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
        RateLimiter::for('login', function (Request $request) {
            $username = mb_strtolower(trim((string) $request->input('username')));
            $ip = (string) ($request->ip() ?? 'unknown');

            return [
                Limit::perMinute(5)->by('login:' . hash('sha256', $ip . '|' . $username)),
                Limit::perMinute(40)->by('login-ip:' . $ip),
            ];
        });
    }
}

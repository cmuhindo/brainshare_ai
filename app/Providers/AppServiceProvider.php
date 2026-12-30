<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // A school lab shares one IP address, so sign-in limits follow the account, not only the address.
        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by('login:'.strtolower((string) $r->input('login')).'|'.$r->ip()),
            Limit::perMinute(200)->by('login-ip:'.$r->ip()),
        ]);
        RateLimiter::for('reset', fn (Request $r) => [
            Limit::perMinute(3)->by('reset:'.strtolower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perMinute(100)->by('reset-ip:'.$r->ip()),
        ]);
        RateLimiter::for('signup', fn (Request $r) => Limit::perMinute(100)->by('signup:'.$r->ip()));
    }
}

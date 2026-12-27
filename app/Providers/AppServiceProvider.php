<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Rate-limit par session anonymisée (jamais par IP après StripStudentIpMiddleware)
        RateLimiter::for('evaluer-verify', function (Request $request): array {
            $sessionKey = $request->hasSession() ? hash('sha256', $request->session()->getId()) : 'anon';

            return [
                Limit::perMinute(10)->by('eval-sess:'.$sessionKey),
                Limit::perMinute(600)->by('eval-global'),
            ];
        });
    }
}

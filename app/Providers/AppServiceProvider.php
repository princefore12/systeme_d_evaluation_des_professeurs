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
        // Rate-limit par session anonymisée + seau réseau HMAC à clé horaire tournante (aucune IP brute enregistrée)
        // En production, privilégier un CACHE_STORE mémoire éphémère (Redis/APCu) + TrustProxies explicite.
        RateLimiter::for('evaluer-verify', function (Request $request): array {
            $sessionKey = $request->hasSession() ? hash('sha256', $request->session()->getId()) : 'anon';
            $netBucket = (string) $request->attributes->get('ephemeral_rl_bucket', 'default');

            return [
                Limit::perMinute(10)->by('eval-sess:'.$sessionKey),
                Limit::perMinute(60)->by('eval-net:'.$netBucket),
            ];
        });
    }
}

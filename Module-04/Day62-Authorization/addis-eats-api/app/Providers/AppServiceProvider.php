<?php

namespace App\Providers;

use App\Domain\DeliveryRule;
use App\Domain\PricingRule;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            PricingRule::class,
            DeliveryRule::class,
        );
    }

    public function boot(): void
    {
        // Authentication: 5 attempts per minute per IP.
        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // Write operations: 30 per minute per user.
        // Unauthenticated requests: 5 per minute per IP.
        RateLimiter::for('writes', function (Request $request) {
            return $request->user()
                ? Limit::perMinute(30)->by(
                    'user:'.$request->user()->id
                )
                : Limit::perMinute(5)->by(
                    'ip:'.$request->ip()
                );
        });
    }
}

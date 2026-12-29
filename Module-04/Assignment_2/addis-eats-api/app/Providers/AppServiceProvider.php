<?php

namespace App\Providers;

use App\Domain\DeliveryRule;
use App\Domain\PricingRule;
use App\Models\Order;
use App\Observers\OrderObserver;
use Illuminate\Auth\Access\Response as AuthorizationResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PricingRule::class, DeliveryRule::class);
    }

    public function boot(): void
    {
        Order::observe(OrderObserver::class);

        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('reads', function (Request $request) {
            return $request->user()
                ? Limit::perMinute(60)->by('user:'.$request->user()->id)
                : Limit::perMinute(60)->by('ip:'.$request->ip());
        });

        RateLimiter::for('uploads', function (Request $request) {
            return $request->user()
                ? Limit::perMinute(10)->by('upload-user:'.$request->user()->id)
                : Limit::perMinute(10)->by('upload-ip:'.$request->ip());
        });

        RateLimiter::for('global', function (Request $request) {
            return Limit::perMinute(600)->by('ip:'.$request->ip());
        });

        RateLimiter::for('writes', function (Request $request) {
            return $request->user()
                ? Limit::perMinute(30)->by('user:'.$request->user()->id)
                : Limit::perMinute(5)->by('ip:'.$request->ip());
        });

        // Record denied authorization decisions without logging request bodies or credentials.
        Gate::after(function ($user, string $ability, $result, array $arguments): void {
            $denied = $result === false
                || ($result instanceof AuthorizationResponse && $result->denied());

            if (! $denied || ! $user) {
                return;
            }

            $record = $arguments[0] ?? null;

            Log::channel('api')->warning('authorization.denied', [
                'user_id' => $user->id,
                'ability' => $ability,
                'record_id' => is_object($record) && isset($record->id)
                    ? $record->id
                    : null,
                'record_type' => is_object($record) ? $record::class : null,
            ]);
        });
    }
}

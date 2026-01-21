<?php

namespace App\Providers;

use App\Models\KeyTranslations;
use App\Observers\KeyTranslationObserver;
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
        // Register model observers
        KeyTranslations::observe(KeyTranslationObserver::class);

        // Configure API rate limiting
        $this->configureRateLimiting();
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        // API rate limiting: 25 requests/second, 1000/minute, 10000/hour
        RateLimiter::for('api', function (Request $request) {
            $key = $request->header('X-Api-Key') ?? $request->bearerToken() ?? $request->ip();

            return [
                // Per second limit
                Limit::perSecond(25)->by($key),
                // Per minute safety net
                Limit::perMinute(1000)->by($key),
                // Per hour sustained limit
                Limit::perHour(10000)->by($key),
            ];
        });

        // Export rate limiting (more restrictive as exports can be expensive)
        RateLimiter::for('api-export', function (Request $request) {
            $key = $request->header('X-Api-Key') ?? $request->bearerToken() ?? $request->ip();

            return [
                Limit::perMinute(10)->by($key),
                Limit::perHour(100)->by($key),
            ];
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Api\RateLimits;
use App\Support\Http\TrustedProxies;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * Sign-in needs nothing registered here any more: FLOREX issues its own
     * one-time codes and emails them on the admin's saved mail credentials, so
     * there is no third-party verifier to bind and no credential file to wait
     * on. Firebase remains only as the FCM push transport, which the
     * Notifications module resolves for itself.
     */
    public function boot(): void
    {
        RateLimits::define();
        TrustedProxies::configure();
    }
}

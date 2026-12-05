<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Api\RateLimits;
use Florex\Customers\Contracts\VerifiesFirebaseTokens;
use Florex\Customers\Services\KreaitFirebaseVerifier;
use Florex\Customers\Services\LocalFakeFirebaseVerifier;
use Illuminate\Support\ServiceProvider;
use Kreait\Firebase\Factory;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->registerFirebaseVerifier();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimits::define();
    }

    /**
     * Bound lazily, so the rest of the API keeps working while the Firebase
     * service-account JSON is still with the client. Only the sign-in
     * endpoints resolve this, and they answer SERVICE_UNAVAILABLE with a clear
     * message rather than a stack trace when the credential is absent.
     */
    private function registerFirebaseVerifier(): void
    {
        $this->app->singleton(VerifiesFirebaseTokens::class, function (): VerifiesFirebaseTokens {
            if (LocalFakeFirebaseVerifier::enabled()) {
                return new LocalFakeFirebaseVerifier;
            }

            $credentials = config('services.firebase.credentials');

            if (! is_string($credentials) || ! is_file($credentials)) {
                throw new ServiceUnavailableHttpException(
                    null,
                    'Phone sign-in is not configured on this server yet.',
                );
            }

            $projectId = config('services.firebase.project_id');

            return new KreaitFirebaseVerifier(
                auth: (new Factory)->withServiceAccount($credentials)->createAuth(),
                projectId: is_string($projectId) ? $projectId : null,
            );
        });
    }
}

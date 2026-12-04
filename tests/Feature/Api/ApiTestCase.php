<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Florex\Customers\Contracts\VerifiesFirebaseTokens;
use Florex\Customers\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Api\Support\FakeFirebaseVerifier;
use Tests\TestCase;

/**
 * Shared scaffolding for the API v1 tests.
 *
 * Callers authenticate with a real Sanctum token rather than Sanctum::actingAs,
 * because actingAs installs a TransientToken - and refresh and logout exist
 * precisely to rotate and revoke a stored one.
 */
abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected FakeFirebaseVerifier $firebase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->firebase = new FakeFirebaseVerifier;

        $this->app->instance(VerifiesFirebaseTokens::class, $this->firebase);
    }

    /**
     * Every request in a test starts from a forgotten guard.
     *
     * The test harness reuses one application across the requests in a test
     * method, and the guard memoises the user it resolved - so a token revoked
     * mid-test would otherwise keep "working" for the rest of that test. A real
     * HTTP request begins with nothing resolved; this makes the test match.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $headers
     */
    public function json($method, $uri, array $data = [], array $headers = [], $options = 0): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return parent::json($method, $uri, $data, $headers, $options);
    }

    /**
     * The versioned prefix, so a test never hard-codes it.
     */
    protected function url(string $path): string
    {
        return '/api/v1/'.ltrim($path, '/');
    }

    /**
     * A customer plus a usable bearer token.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{0: User, 1: string}
     */
    protected function customerWithToken(array $attributes = []): array
    {
        /** @var User $user */
        $user = User::factory()->create($attributes);

        return [$user, $user->createToken('test')->plainTextToken];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function asCustomer(string $token, string $method, string $path, array $payload = []): TestResponse
    {
        return $this->withHeader('Authorization', 'Bearer '.$token)
            ->json($method, $this->url($path), $payload);
    }
}

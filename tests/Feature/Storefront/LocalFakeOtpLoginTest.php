<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Customers\Contracts\VerifiesFirebaseTokens;
use Florex\Customers\Exceptions\FirebaseTokenInvalidException;
use Florex\Customers\Models\User;
use Florex\Customers\Services\LocalFakeFirebaseVerifier;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * The local sign-in stand-in trusts a browser-sent number, so the guard that
 * keeps it off every non-local environment is what is under test.
 */
class LocalFakeOtpLoginTest extends StorefrontTestCase
{
    public function test_local_mode_signs_in_with_the_fixed_code(): void
    {
        $this->app['env'] = 'local';
        config(['services.firebase.local_fake' => true]);
        // Outside the `testing` env CSRF is enforced again, so send a token.
        $this->withSession(['_token' => 'local-test']);

        $this->post(route('login.store'), ['_token' => 'local-test', 'phone' => '9876543210'])->assertRedirect(route('login.verify'));
        $this->get(route('login.verify'))->assertSee('Local test mode');

        $this->post(route('login.confirm'), ['_token' => 'local-test', 'firebase_token' => 'local-otp-dev-token:9876543210:123456', 'name' => 'Local Tester'])
            ->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticated();
        $this->assertSame('+919876543210', User::query()->firstOrFail()->phone);
    }

    public function test_a_wrong_code_is_refused(): void
    {
        $this->expectException(FirebaseTokenInvalidException::class);

        (new LocalFakeFirebaseVerifier)->verify('local-otp-dev-token:9876543210:000000');
    }

    public function test_the_flag_is_ignored_outside_local(): void
    {
        $this->app['env'] = 'production';
        config(['services.firebase.local_fake' => true, 'services.firebase.credentials' => '/nonexistent.json']);
        $this->app->forgetInstance(VerifiesFirebaseTokens::class);

        $this->assertFalse(LocalFakeFirebaseVerifier::enabled());
        $this->expectException(ServiceUnavailableHttpException::class);
        $this->app->make(VerifiesFirebaseTokens::class);
    }

    public function test_the_api_exchange_accepts_the_local_token_too(): void
    {
        $this->app['env'] = 'local';
        config(['services.firebase.local_fake' => true]);

        $this->postJson('/api/v1/auth/firebase', ['id_token' => 'local-otp-dev-token:9876543210:123456'])
            ->assertCreated()
            ->assertJsonPath('data.user.phone', '+919876543210');
    }
}

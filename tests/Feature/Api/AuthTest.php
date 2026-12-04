<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Florex\Customers\Exceptions\FirebaseTokenInvalidException;
use Florex\Customers\Exceptions\PhoneClaimMissingException;
use Florex\Customers\Models\User;

/**
 * POST /auth/firebase and the token lifecycle.
 *
 * The test that matters most here is the one proving a phone number in the
 * request body is ignored: if the backend ever trusted a client-supplied phone,
 * anyone could post somebody else's number and receive a valid session.
 */
class AuthTest extends ApiTestCase
{
    public function test_a_verified_token_creates_the_customer_and_returns_a_session(): void
    {
        $this->firebase->returns(uid: 'uid-new', phone: '+919822001100');

        $response = $this->postJson($this->url('auth/firebase'), [
            'id_token' => str_repeat('t', 64),
            'name' => 'Asha Kulkarni',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.phone', '+919822001100')
            ->assertJsonPath('data.user.name', 'Asha Kulkarni')
            ->assertJsonStructure(['data' => ['token', 'expires_at', 'expires_at_iso', 'user' => ['id']]]);

        $this->assertDatabaseHas('users', ['phone' => '+919822001100', 'firebase_uid' => 'uid-new']);
    }

    public function test_the_phone_number_comes_from_the_verified_claims_not_the_request(): void
    {
        $victim = User::factory()->create(['phone' => '+919800000001']);

        $this->firebase->returns(uid: 'uid-attacker', phone: '+919899999999');

        $response = $this->postJson($this->url('auth/firebase'), [
            'id_token' => str_repeat('t', 64),
            // The number someone else owns. It must not be honoured.
            'phone' => $victim->phone,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.phone', '+919899999999');

        $this->assertNotSame($victim->id, $response->json('data.user.id'));
    }

    public function test_a_returning_customer_keeps_their_record_and_is_rebound_to_firebase(): void
    {
        $user = User::factory()->create(['phone' => '+919812345678', 'firebase_uid' => null]);

        $this->firebase->returns(uid: 'uid-rebound', phone: '+919812345678');

        $this->postJson($this->url('auth/firebase'), ['id_token' => str_repeat('t', 64)])
            ->assertCreated()
            ->assertJsonPath('data.user.id', $user->id);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'firebase_uid' => 'uid-rebound']);
        $this->assertSame(1, User::query()->count());
    }

    public function test_an_unverifiable_token_is_refused_with_a_stable_code(): void
    {
        $this->firebase->failsWith(FirebaseTokenInvalidException::make());

        $this->postJson($this->url('auth/firebase'), ['id_token' => str_repeat('t', 64)])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'FIREBASE_TOKEN_INVALID')
            ->assertJsonPath('error.errors.id_token.0', 'That sign-in could not be verified. Please request a new code.');
    }

    public function test_a_token_without_a_phone_claim_is_refused(): void
    {
        $this->firebase->failsWith(PhoneClaimMissingException::make());

        $this->postJson($this->url('auth/firebase'), ['id_token' => str_repeat('t', 64)])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'PHONE_CLAIM_MISSING');

        $this->assertSame(0, User::query()->count());
    }

    public function test_a_disabled_customer_cannot_sign_in(): void
    {
        $user = User::factory()->disabled()->create(['phone' => '+919833000000']);

        $this->firebase->returns(uid: (string) $user->firebase_uid, phone: $user->phone);

        $this->postJson($this->url('auth/firebase'), ['id_token' => str_repeat('t', 64)])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'CUSTOMER_DISABLED');

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_a_missing_id_token_is_a_field_error(): void
    {
        $this->postJson($this->url('auth/firebase'), [])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonStructure(['error' => ['code', 'message', 'errors' => ['id_token']]]);
    }

    public function test_refresh_issues_a_new_token_and_retires_the_old_one(): void
    {
        [$user, $token] = $this->customerWithToken();

        $fresh = $this->asCustomer($token, 'POST', 'auth/refresh')
            ->assertOk()
            ->json('data.token');

        $this->assertNotSame($token, $fresh);

        // The retired token no longer authenticates; the new one does.
        $this->asCustomer($token, 'GET', 'me')->assertStatus(401);
        $this->asCustomer($fresh, 'GET', 'me')->assertOk()->assertJsonPath('data.id', $user->id);
    }

    public function test_logout_revokes_only_the_token_that_asked(): void
    {
        [$user, $phone] = $this->customerWithToken();
        $web = $user->createToken('web')->plainTextToken;

        $this->asCustomer($phone, 'POST', 'auth/logout')->assertOk();

        $this->asCustomer($phone, 'GET', 'me')->assertStatus(401);
        $this->asCustomer($web, 'GET', 'me')->assertOk();
    }

    public function test_the_protected_endpoints_refuse_an_anonymous_caller(): void
    {
        $this->getJson($this->url('me'))
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }
}

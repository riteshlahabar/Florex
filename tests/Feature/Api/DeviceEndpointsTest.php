<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Florex\Customers\Models\DeviceToken;

/**
 * FCM device registration.
 *
 * The test that matters is the last one: a device token arrives in the URL, so
 * an unscoped delete would let any signed-in customer deregister anybody's
 * phone. It must answer 404 and leave the row alone.
 */
class DeviceEndpointsTest extends ApiTestCase
{
    private const TOKEN = 'fcm-token-aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const OTHER_TOKEN = 'fcm-token-bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    public function test_a_customer_can_register_a_device(): void
    {
        [$user, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'POST', 'devices', [
            'token' => self::TOKEN,
            'platform' => 'android',
            'app_version' => '1.0.0',
        ])
            ->assertCreated()
            ->assertJsonPath('data.platform', 'android')
            ->assertJsonPath('data.app_version', '1.0.0');

        $this->assertDatabaseHas('device_tokens', [
            'token' => self::TOKEN,
            'user_id' => $user->id,
        ]);
    }

    public function test_the_push_token_is_not_echoed_back(): void
    {
        [, $token] = $this->customerWithToken();

        $response = $this->asCustomer($token, 'POST', 'devices', [
            'token' => self::TOKEN,
            'platform' => 'ios',
        ])->assertCreated();

        // The client already has it, and it is a credential for reaching that
        // device - there is no reason to return it.
        $this->assertArrayNotHasKey('token', $response->json('data'));
    }

    public function test_registering_the_same_device_again_reassigns_it(): void
    {
        [$first, $firstToken] = $this->customerWithToken();
        [$second, $secondToken] = $this->customerWithToken();

        $this->asCustomer($firstToken, 'POST', 'devices', [
            'token' => self::TOKEN,
            'platform' => 'android',
        ])->assertCreated();

        // The same handset, now signed in as somebody else. It must stop
        // delivering the first customer's order updates.
        $this->asCustomer($secondToken, 'POST', 'devices', [
            'token' => self::TOKEN,
            'platform' => 'android',
        ])->assertCreated();

        $this->assertSame(1, DeviceToken::query()->where('token', self::TOKEN)->count());
        $this->assertDatabaseHas('device_tokens', ['token' => self::TOKEN, 'user_id' => $second->id]);
        $this->assertDatabaseMissing('device_tokens', ['token' => self::TOKEN, 'user_id' => $first->id]);
    }

    public function test_an_unsupported_platform_is_a_field_error(): void
    {
        [, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'POST', 'devices', [
            'token' => self::TOKEN,
            'platform' => 'windows-phone',
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonStructure(['error' => ['errors' => ['platform']]]);
    }

    public function test_registering_a_device_requires_authentication(): void
    {
        $this->postJson($this->url('devices'), ['token' => self::TOKEN, 'platform' => 'android'])
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_a_customer_can_deregister_their_own_device(): void
    {
        [, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'POST', 'devices', [
            'token' => self::TOKEN,
            'platform' => 'android',
        ])->assertCreated();

        $this->asCustomer($token, 'DELETE', 'devices/'.self::TOKEN)->assertOk();

        $this->assertDatabaseMissing('device_tokens', ['token' => self::TOKEN]);
    }

    public function test_one_customer_cannot_deregister_another_customers_device(): void
    {
        [$owner, $ownerToken] = $this->customerWithToken();
        [, $attackerToken] = $this->customerWithToken();

        $this->asCustomer($ownerToken, 'POST', 'devices', [
            'token' => self::OTHER_TOKEN,
            'platform' => 'android',
        ])->assertCreated();

        // 404, not 403 - a 403 would confirm the token exists.
        $this->asCustomer($attackerToken, 'DELETE', 'devices/'.self::OTHER_TOKEN)
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND')
            ->assertJsonPath('error.message', 'That device is not registered.');

        // And the owner's device survives.
        $this->assertDatabaseHas('device_tokens', [
            'token' => self::OTHER_TOKEN,
            'user_id' => $owner->id,
        ]);
    }

    public function test_logout_deregisters_the_device_it_was_given(): void
    {
        [, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'POST', 'devices', [
            'token' => self::TOKEN,
            'platform' => 'android',
        ])->assertCreated();

        $this->asCustomer($token, 'POST', 'auth/logout', ['device_token' => self::TOKEN])->assertOk();

        // A signed-out phone must stop receiving that customer's updates.
        $this->assertDatabaseMissing('device_tokens', ['token' => self::TOKEN]);
    }

    public function test_logout_without_a_device_token_still_works(): void
    {
        [, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'POST', 'auth/logout')->assertOk();
        $this->asCustomer($token, 'GET', 'me')->assertStatus(401);
    }
}

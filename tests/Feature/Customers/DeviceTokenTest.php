<?php

declare(strict_types=1);

namespace Tests\Feature\Customers;

use Florex\Customers\Actions\DeregisterDeviceTokenAction;
use Florex\Customers\Enums\DevicePlatform;
use Florex\Customers\Models\DeviceToken;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\DeviceTokenRepository;
use Tests\Feature\DomainTestCase;

/**
 * Device deregistration is scoped to the owner. The token arrives in the URL,
 * so an unscoped delete would be an IDOR on a route that does not even carry
 * an id - any customer could deregister anyone else's phone.
 */
class DeviceTokenTest extends DomainTestCase
{
    private DeviceTokenRepository $devices;

    protected function setUp(): void
    {
        parent::setUp();

        $this->devices = app(DeviceTokenRepository::class);
    }

    public function test_registering_the_same_token_twice_updates_rather_than_duplicates(): void
    {
        $user = User::factory()->create();

        $this->devices->upsertByToken('fcm-token-1', [
            'user_id' => $user->id,
            'platform' => DevicePlatform::Android,
            'app_version' => '1.0.0',
        ]);

        $device = $this->devices->upsertByToken('fcm-token-1', [
            'user_id' => $user->id,
            'platform' => DevicePlatform::Android,
            'app_version' => '1.1.0',
        ]);

        $this->assertSame(1, DeviceToken::query()->count());
        $this->assertSame('1.1.0', $device->app_version);
    }

    public function test_a_customer_can_deregister_their_own_device(): void
    {
        $user = User::factory()->create();
        $this->register('fcm-token-1', $user);

        $this->assertSame(1, $this->devices->deleteForUser('fcm-token-1', $user->id));
        $this->assertSame(0, DeviceToken::query()->count());
    }

    public function test_a_customer_cannot_deregister_someone_elses_device(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $this->register('fcm-token-1', $owner);

        $removed = $this->devices->deleteForUser('fcm-token-1', $attacker->id);

        $this->assertSame(0, $removed);
        $this->assertSame(1, DeviceToken::query()->count());
    }

    public function test_deregistering_an_unknown_token_removes_nothing(): void
    {
        $user = User::factory()->create();
        $this->register('fcm-token-1', $user);

        $this->assertSame(0, $this->devices->deleteForUser('no-such-token', $user->id));
        $this->assertSame(1, DeviceToken::query()->count());
    }

    public function test_every_device_for_one_customer_can_be_cleared_at_once(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->register('fcm-token-1', $user);
        $this->register('fcm-token-2', $user);
        $this->register('fcm-token-3', $other);

        $this->assertSame(2, $this->devices->deleteAllForUser($user->id));
        $this->assertSame(1, DeviceToken::query()->count());
    }

    public function test_the_deregister_action_reports_whether_a_device_went(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $this->register('fcm-token-1', $owner);

        $action = app(DeregisterDeviceTokenAction::class);

        // Not the attacker's device, so nothing goes and they learn nothing.
        $this->assertFalse($action->handle($attacker->id, 'fcm-token-1'));

        $this->assertTrue($action->handle($owner->id, 'fcm-token-1'));

        // Already gone - a repeat sign-out is not an error.
        $this->assertFalse($action->handle($owner->id, 'fcm-token-1'));
    }

    private function register(string $token, User $user): void
    {
        $this->devices->upsertByToken($token, [
            'user_id' => $user->id,
            'platform' => DevicePlatform::Android,
            'app_version' => '1.0.0',
        ]);
    }
}

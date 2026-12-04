<?php

declare(strict_types=1);

namespace Tests\Feature\Customers;

use Florex\Customers\Actions\FindOrCreateUserAction;
use Florex\Customers\Exceptions\CustomerDisabledException;
use Florex\Customers\Models\User;
use Tests\Feature\DomainTestCase;

/**
 * The sign-in path, called with the claims of an already-verified Firebase ID
 * token. The phone number must come from those verified claims and never from a
 * client-supplied field, or anyone could sign in as anyone.
 */
class FindOrCreateUserTest extends DomainTestCase
{
    private FindOrCreateUserAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->action = app(FindOrCreateUserAction::class);
    }

    public function test_a_first_time_customer_is_created_from_the_verified_claims(): void
    {
        $user = $this->action->handle('firebase-uid-1', '9876543210', 'Priya Deshmukh');

        $this->assertSame('9876543210', $user->phone);
        $this->assertSame('firebase-uid-1', $user->firebase_uid);
        $this->assertSame('Priya Deshmukh', $user->name);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->last_login_at);
    }

    public function test_a_customer_is_never_created_twice_for_the_same_uid(): void
    {
        $this->action->handle('firebase-uid-1', '9876543210', 'Priya');
        $this->action->handle('firebase-uid-1', '9876543210', 'Priya');

        $this->assertSame(1, User::query()->count());
    }

    public function test_an_existing_phone_binds_to_a_new_firebase_account(): void
    {
        $existing = User::factory()->create([
            'phone' => '9876543210',
            'firebase_uid' => 'old-uid',
        ]);

        $user = $this->action->handle('new-uid', '9876543210');

        $this->assertSame($existing->id, $user->id);
        $this->assertSame('new-uid', $user->firebase_uid);
    }

    public function test_signing_in_again_stamps_the_login_time(): void
    {
        $user = User::factory()->create([
            'phone' => '9876543210',
            'firebase_uid' => 'uid-1',
            'last_login_at' => now()->subMonth(),
        ]);
        $previous = $user->last_login_at;

        $refreshed = $this->action->handle('uid-1', '9876543210');

        $this->assertTrue($refreshed->last_login_at->greaterThan($previous));
    }

    public function test_a_disabled_customer_is_refused(): void
    {
        User::factory()->disabled()->create([
            'phone' => '9876543210',
            'firebase_uid' => 'uid-1',
        ]);

        $this->expectException(CustomerDisabledException::class);

        $this->action->handle('uid-1', '9876543210');
    }

    public function test_a_disabled_customer_cannot_slip_through_on_a_new_firebase_uid(): void
    {
        User::factory()->disabled()->create([
            'phone' => '9876543210',
            'firebase_uid' => 'old-uid',
        ]);

        $this->expectException(CustomerDisabledException::class);

        $this->action->handle('brand-new-uid', '9876543210');
    }

    public function test_a_missing_name_is_allowed_because_otp_sign_in_has_no_name(): void
    {
        $user = $this->action->handle('uid-1', '9876543210');

        $this->assertSame('', $user->name);
    }

    public function test_is_active_cannot_be_set_by_mass_assignment(): void
    {
        $user = User::query()->create([
            'phone' => '9876543210',
            'name' => 'Priya',
            'is_active' => false,
        ]);

        $this->assertTrue($user->fresh()->is_active);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Customers;

use Florex\Customers\Actions\FindOrCreateUserAction;
use Florex\Customers\Exceptions\CustomerDisabledException;
use Florex\Customers\Models\User;
use Tests\Feature\DomainTestCase;

/**
 * The sign-in path, called with an address a verified code proved ownership of.
 * The address must come from VerifyEmailOtpAction and never from a form field,
 * or anyone could sign in as anyone.
 */
class FindOrCreateUserTest extends DomainTestCase
{
    private FindOrCreateUserAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->action = app(FindOrCreateUserAction::class);
    }

    public function test_a_first_time_customer_is_created_from_the_verified_address(): void
    {
        $user = $this->action->handle('priya@example.com', 'Priya Deshmukh');

        $this->assertSame('priya@example.com', $user->email);
        $this->assertSame('Priya Deshmukh', $user->name);
        $this->assertNull($user->phone);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->last_login_at);
    }

    public function test_the_address_is_normalised_so_one_person_is_one_account(): void
    {
        $first = $this->action->handle('Priya@Example.com ', 'Priya');
        $second = $this->action->handle('priya@example.com', 'Priya');

        $this->assertSame($first->id, $second->id);
        $this->assertSame('priya@example.com', $first->email);
        $this->assertSame(1, User::query()->count());
    }

    public function test_a_customer_is_never_created_twice_for_the_same_address(): void
    {
        $this->action->handle('priya@example.com', 'Priya');
        $this->action->handle('priya@example.com', 'Priya');

        $this->assertSame(1, User::query()->count());
    }

    public function test_signing_in_again_stamps_the_login_time(): void
    {
        $user = User::factory()->create([
            'email' => 'priya@example.com',
            'last_login_at' => now()->subMonth(),
        ]);
        $previous = $user->last_login_at;

        $refreshed = $this->action->handle('priya@example.com');

        $this->assertTrue($refreshed->last_login_at->greaterThan($previous));
    }

    public function test_a_returning_customers_name_is_not_overwritten_from_the_form(): void
    {
        User::factory()->create(['email' => 'priya@example.com', 'name' => 'Priya Deshmukh']);

        $user = $this->action->handle('priya@example.com', 'Someone Else');

        $this->assertSame('Priya Deshmukh', $user->name);
    }

    public function test_a_customer_who_never_gave_a_name_can_still_give_one(): void
    {
        User::factory()->create(['email' => 'priya@example.com', 'name' => '']);

        $user = $this->action->handle('priya@example.com', 'Priya Deshmukh');

        $this->assertSame('Priya Deshmukh', $user->name);
    }

    public function test_a_disabled_customer_is_refused(): void
    {
        User::factory()->disabled()->create(['email' => 'priya@example.com']);

        $this->expectException(CustomerDisabledException::class);

        $this->action->handle('priya@example.com');
    }

    public function test_a_missing_name_is_allowed_because_code_sign_in_has_no_name(): void
    {
        $user = $this->action->handle('priya@example.com');

        $this->assertSame('', $user->name);
    }

    public function test_is_active_cannot_be_set_by_mass_assignment(): void
    {
        $user = User::query()->create([
            'email' => 'priya@example.com',
            'name' => 'Priya',
            'is_active' => false,
        ]);

        $this->assertTrue($user->fresh()->is_active);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Customers;

use Florex\Customers\Actions\FindOrCreateUserAction;
use Florex\Customers\Data\SignUpDetails;
use Florex\Customers\Exceptions\AccountNotFoundException;
use Florex\Customers\Exceptions\CustomerDisabledException;
use Florex\Customers\Exceptions\EmailInUseException;
use Florex\Customers\Models\User;
use Tests\Feature\DomainTestCase;

/**
 * The sign-in path, called with an address a verified code proved ownership of.
 * The address must come from VerifyPhoneOtpAction and never from a form field,
 * or anyone could sign in as anyone.
 */
class FindOrCreateUserTest extends DomainTestCase
{
    private FindOrCreateUserAction $action;

    private function details(string $name): SignUpDetails
    {
        return new SignUpDetails($name, 'priya@example.com');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->action = app(FindOrCreateUserAction::class);
    }

    public function test_a_first_time_customer_is_created_from_the_verified_number(): void
    {
        $user = $this->action->handle('9876543210', $this->details('Priya Deshmukh'));

        $this->assertSame('priya@example.com', $user->email);
        $this->assertSame('Priya Deshmukh', $user->name);
        $this->assertSame('9876543210', $user->phone);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->last_login_at);
    }

    public function test_the_number_is_normalised_so_one_person_is_one_account(): void
    {
        $first = $this->action->handle('+91 98765 43210', $this->details('Priya'));
        $second = $this->action->handle('9876543210', $this->details('Priya'));

        $this->assertSame($first->id, $second->id);
        $this->assertSame('9876543210', $first->phone);
        $this->assertSame(1, User::query()->count());
    }

    public function test_a_customer_is_never_created_twice_for_the_same_number(): void
    {
        $this->action->handle('9876543210', $this->details('Priya'));
        $this->action->handle('9876543210', $this->details('Priya'));

        $this->assertSame(1, User::query()->count());
    }

    public function test_signing_in_again_stamps_the_login_time(): void
    {
        $user = User::factory()->create([
            'phone' => '9876543210',
            'last_login_at' => now()->subMonth(),
        ]);
        $previous = $user->last_login_at;

        $refreshed = $this->action->handle('9876543210');

        $this->assertTrue($refreshed->last_login_at->greaterThan($previous));
    }

    public function test_a_returning_customers_name_is_not_overwritten_from_the_form(): void
    {
        User::factory()->create(['phone' => '9876543210', 'name' => 'Priya Deshmukh']);

        $user = $this->action->handle('9876543210', $this->details('Someone Else'));

        $this->assertSame('Priya Deshmukh', $user->name);
    }

    public function test_a_disabled_customer_is_refused(): void
    {
        User::factory()->disabled()->create(['phone' => '9876543210']);

        $this->expectException(CustomerDisabledException::class);

        $this->action->handle('9876543210');
    }

    public function test_a_new_number_without_details_creates_nothing(): void
    {
        $this->expectException(AccountNotFoundException::class);

        $this->action->handle('9876543210');
    }

    public function test_an_email_on_another_account_is_refused(): void
    {
        User::factory()->create(['email' => 'priya@example.com']);

        $this->expectException(EmailInUseException::class);

        $this->action->handle('9876543210', $this->details('Priya'));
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

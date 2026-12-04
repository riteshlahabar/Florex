<?php

declare(strict_types=1);

namespace Tests\Feature\Customers;

use Florex\Customers\Actions\CreateAddressAction;
use Florex\Customers\Actions\DeleteAddressAction;
use Florex\Customers\Actions\ListAddressesAction;
use Florex\Customers\Actions\SetDefaultAddressAction;
use Florex\Customers\Models\Address;
use Florex\Customers\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Feature\DomainTestCase;

/**
 * The address book. Every read and write is scoped to the owner: the address id
 * arrives from the client, so these are the IDOR guards the security checklist
 * requires on `/{id}` routes.
 */
class AddressBookTest extends DomainTestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->serviceablePincode('422001');
    }

    public function test_the_first_address_saved_becomes_the_default(): void
    {
        $address = $this->create();

        $this->assertTrue($address->is_default);
    }

    public function test_a_later_address_does_not_steal_the_default(): void
    {
        $first = $this->create();
        $second = $this->create('Office');

        $this->assertTrue($first->fresh()->is_default);
        $this->assertFalse($second->is_default);
    }

    public function test_addresses_are_listed_default_first(): void
    {
        $this->create('Home');
        $office = $this->create('Office');

        app(SetDefaultAddressAction::class)->handle($office->id, $this->user->id);

        $labels = app(ListAddressesAction::class)->handle($this->user->id)->pluck('label')->all();

        $this->assertSame('Office', $labels[0]);
    }

    public function test_the_list_shows_only_the_callers_own_addresses(): void
    {
        $this->create('Mine');
        $other = User::factory()->create();
        app(CreateAddressAction::class)->handle($other->id, $this->attributes('Theirs'));

        $labels = app(ListAddressesAction::class)->handle($this->user->id)->pluck('label')->all();

        $this->assertSame(['Mine'], $labels);
    }

    public function test_promoting_an_address_demotes_the_previous_default(): void
    {
        $home = $this->create('Home');
        $office = $this->create('Office');

        app(SetDefaultAddressAction::class)->handle($office->id, $this->user->id);

        $this->assertFalse($home->fresh()->is_default);
        $this->assertTrue($office->fresh()->is_default);
        $this->assertSame(1, Address::query()->where('is_default', true)->count());
    }

    public function test_promoting_the_already_default_address_is_harmless(): void
    {
        $home = $this->create('Home');

        $promoted = app(SetDefaultAddressAction::class)->handle($home->id, $this->user->id);

        $this->assertTrue($promoted->is_default);
        $this->assertSame(1, Address::query()->where('is_default', true)->count());
    }

    public function test_a_customer_cannot_promote_someone_elses_address(): void
    {
        $other = User::factory()->create();
        $theirs = app(CreateAddressAction::class)->handle($other->id, $this->attributes('Theirs'));

        $this->expectException(ModelNotFoundException::class);

        app(SetDefaultAddressAction::class)->handle($theirs->id, $this->user->id);
    }

    public function test_a_failed_promotion_does_not_disturb_the_victims_default(): void
    {
        $other = User::factory()->create();
        $theirs = app(CreateAddressAction::class)->handle($other->id, $this->attributes('Theirs'));

        try {
            app(SetDefaultAddressAction::class)->handle($theirs->id, $this->user->id);
        } catch (ModelNotFoundException) {
            // expected
        }

        $this->assertTrue($theirs->fresh()->is_default);
    }

    public function test_deleting_the_default_promotes_a_remaining_address(): void
    {
        $home = $this->create('Home');
        $office = $this->create('Office');

        app(DeleteAddressAction::class)->handle($home->id, $this->user->id);

        $this->assertTrue($office->fresh()->is_default);
    }

    public function test_a_customer_cannot_delete_someone_elses_address(): void
    {
        $other = User::factory()->create();
        $theirs = app(CreateAddressAction::class)->handle($other->id, $this->attributes('Theirs'));

        $this->expectException(ModelNotFoundException::class);

        app(DeleteAddressAction::class)->handle($theirs->id, $this->user->id);
    }

    public function test_an_unserviceable_pincode_can_still_be_saved_for_later(): void
    {
        $address = app(CreateAddressAction::class)->handle(
            $this->user->id,
            [...$this->attributes('Future'), 'pincode' => '411001']
        );

        $this->assertSame('411001', $address->pincode);
    }

    private function create(string $label = 'Home'): Address
    {
        return app(CreateAddressAction::class)->handle($this->user->id, $this->attributes($label));
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(string $label): array
    {
        return [
            'label' => $label,
            'recipient_name' => 'Priya Deshmukh',
            'recipient_phone' => '9876543210',
            'pincode' => '422001',
            'area' => 'College Road',
            'full_address' => '12 Rose Villa, College Road, Nashik',
        ];
    }
}

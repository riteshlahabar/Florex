<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Customers\Models\Address;
use Florex\Customers\Models\User;
use Florex\Delivery\Models\ServicePincode;
use Tests\Feature\Storefront\Concerns\SubmitsRenderedForms;

/**
 * IDOR on `/account/addresses/{address}`.
 *
 * Three verbs take an address id straight from the URL - PATCH, the
 * promote-to-default PATCH, and DELETE. A scoped read with an unscoped write
 * is the usual shape of this bug, so each is tested on its own rather than
 * trusting that one guard covers the surface.
 *
 * Every case asserts **both halves**: the request 404s *and* the victim's row
 * is unchanged afterwards. The first half alone also passes when a controller
 * 404s because of a typo in its lookup, which proves nothing about scoping.
 *
 * 404 rather than 403 is deliberate - a 403 would confirm the record exists.
 */
class AddressScopingTest extends StorefrontTestCase
{
    /**
     * Saved addresses must use a PIN FLOREX delivers to.
     */
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['422001', '012345'] as $pincode) {
            ServicePincode::factory()->create(['pincode' => $pincode]);
        }
    }

    use SubmitsRenderedForms;

    public function test_another_customers_address_cannot_be_edited(): void
    {
        [$owner, $victim] = $this->victimAddress();
        $this->signIn();

        $this->patch(route('account.addresses.update', $victim->id), $this->payload([
            'label' => 'Stolen',
            'recipient_name' => 'Attacker',
        ]))->assertNotFound();

        $this->assertUnchanged($victim, $owner);
    }

    public function test_another_customers_address_cannot_be_promoted_to_default(): void
    {
        [$owner, $victim] = $this->victimAddress();
        $attacker = $this->signIn();

        $this->patch(route('account.addresses.default', $victim->id))->assertNotFound();

        $this->assertUnchanged($victim, $owner);

        // And it has not been quietly adopted into the attacker's book either.
        $this->assertSame(0, Address::query()->where('user_id', $attacker->id)->count());
    }

    public function test_another_customers_address_cannot_be_deleted(): void
    {
        [$owner, $victim] = $this->victimAddress();
        $this->signIn();

        $this->delete(route('account.addresses.destroy', $victim->id))->assertNotFound();

        $this->assertUnchanged($victim, $owner);
    }

    public function test_the_address_book_lists_only_the_signed_in_customers_addresses(): void
    {
        $owner = User::factory()->create();
        Address::query()->create($this->raw($owner->id, ['label' => 'Theirs']));

        $attacker = $this->signIn();
        Address::query()->create($this->raw($attacker->id, ['label' => 'Mine']));

        $this->get(route('account.addresses'))
            ->assertOk()
            ->assertSee('Mine')
            ->assertDontSee('Theirs');
    }

    /**
     * A saved address must not be writable by passing a user_id in the form.
     * `addressAttributes()` is built from validated input only, so the extra
     * field is dropped rather than reaching the model.
     */
    public function test_a_posted_user_id_cannot_file_an_address_against_someone_else(): void
    {
        $owner = User::factory()->create();
        $attacker = $this->signIn();

        $this->post(route('account.addresses.store'), $this->payload([
            'user_id' => $owner->id,
        ]))->assertRedirect(route('account.addresses'));

        $this->assertSame(1, Address::query()->where('user_id', $attacker->id)->count());
        $this->assertSame(0, Address::query()->where('user_id', $owner->id)->count());
    }

    public function test_another_customers_address_cannot_be_opened_for_editing(): void
    {
        [, $victim] = $this->victimAddress();
        $this->signIn();

        // The edit screen reads the address out of the caller's own book, so
        // an id that is not in it must 404 rather than render someone else's
        // recipient name and phone number.
        $this->get(route('account.addresses.edit', $victim->id))->assertNotFound();
    }

    public function test_a_customer_can_open_and_save_their_own_address(): void
    {
        $customer = $this->signIn();

        /** @var Address $address */
        $address = Address::query()->create($this->raw($customer->id, ['label' => 'Office']));

        $this->get(route('account.addresses.edit', $address->id))
            ->assertOk()
            ->assertSee('Edit Office')
            ->assertSee('value="9822001100"', false);

        $this->patch(route('account.addresses.update', $address->id), $this->payload([
            'label' => 'Office reception',
            'area' => 'Gangapur Road',
        ]))->assertRedirect(route('account.addresses'));

        $fresh = Address::query()->find($address->id);

        $this->assertSame('Office reception', $fresh->label);
        $this->assertSame('Gangapur Road', $fresh->area);
    }

    /**
     * Editing the default address must not demote it.
     *
     * `UpdateAddressAction` writes whatever `is_default` it is handed, and an
     * unchecked checkbox sends nothing at all - so `addressAttributes()`
     * defaulting an absent field to `false` meant a customer fixing a typo in
     * their default address ended up with no default at all. It now leaves an
     * absent field absent, matching the API's `StoreAddressRequest`, which had
     * always intersected rather than defaulted.
     *
     * Asserted through the storefront because that is where the two halves
     * meet: the form omits the field and the request has to read that
     * omission as "unchanged".
     */
    public function test_editing_the_default_address_leaves_it_the_default(): void
    {
        $customer = $this->signIn();

        /** @var Address $default */
        $default = Address::query()->create($this->raw($customer->id, [
            'label' => 'Home',
            'is_default' => true,
        ]));
        Address::query()->create($this->raw($customer->id, ['label' => 'Office']));

        // The payload is scraped out of the page the customer is actually
        // served and submitted unchanged. A hand-written payload carrying
        // `is_default => 1` would pass whatever the form rendered, which is
        // precisely the thing under test.
        $rendered = $this->get(route('account.addresses.edit', $default->id))->assertOk();

        $this->submitForm($rendered, route('account.addresses.update', $default->id), verb: 'PATCH')
            ->assertRedirect(route('account.addresses'));

        $this->assertTrue(
            (bool) Address::query()->find($default->id)->is_default,
            'Editing the default address demoted it.'
        );
        $this->assertSame(
            1,
            Address::query()->where('user_id', $customer->id)->where('is_default', true)->count(),
            'The customer should have exactly one default address.'
        );
    }

    public function test_every_address_route_turns_a_guest_away(): void
    {
        $owner = User::factory()->create();
        $victim = Address::query()->create($this->raw($owner->id));

        $this->get(route('account.addresses'))->assertRedirect(route('login'));
        $this->post(route('account.addresses.store'), $this->payload())->assertRedirect(route('login'));
        $this->get(route('account.addresses.edit', $victim->id))->assertRedirect(route('login'));
        $this->patch(route('account.addresses.update', $victim->id), $this->payload())->assertRedirect(route('login'));
        $this->patch(route('account.addresses.default', $victim->id))->assertRedirect(route('login'));
        $this->delete(route('account.addresses.destroy', $victim->id))->assertRedirect(route('login'));

        $this->assertSame(1, Address::query()->count());
    }

    /**
     * A victim's address, owned by somebody who is not signed in.
     *
     * @return array{0: User, 1: Address}
     */
    private function victimAddress(): array
    {
        $owner = User::factory()->create();

        /** @var Address $address */
        $address = Address::query()->create($this->raw($owner->id, [
            'label' => 'Victim home',
            'recipient_name' => 'Asha Kulkarni',
            'is_default' => true,
        ]));

        return [$owner, $address];
    }

    /**
     * Still there, still theirs, still saying what it said.
     */
    private function assertUnchanged(Address $victim, User $owner): void
    {
        $fresh = Address::query()->find($victim->id);

        $this->assertNotNull($fresh, 'The victim\'s address was deleted.');
        $this->assertSame($owner->id, $fresh->user_id);
        $this->assertSame($victim->label, $fresh->label);
        $this->assertSame($victim->recipient_name, $fresh->recipient_name);
        $this->assertSame($victim->is_default, $fresh->is_default);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'label' => 'Home',
            'recipient_name' => 'Rohit Deshmukh',
            'recipient_phone' => '9822001100',
            'pincode' => '422001',
            'area' => 'College Road',
            'landmark' => 'Near the clock tower',
            'full_address' => '12 Rose Villa, College Road, Nashik',
            'city' => 'Nashik',
            'district' => 'Nashik',
            'state' => 'Maharashtra',
            ...$overrides,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function raw(int $userId, array $overrides = []): array
    {
        return [...$this->payload(), 'user_id' => $userId, 'is_default' => false, ...$overrides];
    }
}

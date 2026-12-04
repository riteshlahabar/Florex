<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Customers\Models\Address;
use Florex\Customers\Models\User;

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

    public function test_every_address_route_turns_a_guest_away(): void
    {
        $owner = User::factory()->create();
        $victim = Address::query()->create($this->raw($owner->id));

        $this->get(route('account.addresses'))->assertRedirect(route('login'));
        $this->post(route('account.addresses.store'), $this->payload())->assertRedirect(route('login'));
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

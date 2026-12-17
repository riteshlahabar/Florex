<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Florex\Customers\Models\Address;
use Florex\Delivery\Models\ServicePincode;

/**
 * The address book.
 *
 * `/addresses/{id}` is an IDOR surface, so the test that matters is the one
 * proving another customer's address answers 404 and survives untouched - on
 * every verb, not just the obvious one.
 */
class AddressEndpointsTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Saved addresses must use a PIN FLOREX delivers to.
        ServicePincode::factory()->create(['pincode' => '422001']);
    }

    public function test_a_customer_can_save_an_address_and_the_first_becomes_default(): void
    {
        [$user, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'POST', 'addresses', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.recipient_name', 'Asha Kulkarni')
            ->assertJsonPath('data.pincode', '422001')
            // The Action makes the first one default; the client need not ask.
            ->assertJsonPath('data.is_default', true);

        $this->assertDatabaseHas('addresses', ['user_id' => $user->id, 'is_default' => true]);
    }

    public function test_an_address_without_a_label_is_saved_as_home(): void
    {
        [$user, $token] = $this->customerWithToken();
        $payload = $this->payload();
        unset($payload['label']);

        $this->asCustomer($token, 'POST', 'addresses', $payload)
            ->assertCreated()
            ->assertJsonPath('data.label', 'Home');

        $this->assertDatabaseHas('addresses', ['user_id' => $user->id, 'label' => 'Home']);
    }

    public function test_an_unserviceable_pincode_is_refused(): void
    {
        [, $token] = $this->customerWithToken();

        // No ServicePincode row: FLOREX does not deliver here. The owner's
        // rule is that saved addresses use a serviceable Nashik PIN.
        $this->asCustomer($token, 'POST', 'addresses', $this->payload(['pincode' => '400001']))
            ->assertStatus(422)
            ->assertJsonPath('error.errors.pincode.0', 'FLOREX does not deliver to this PIN code yet.');
    }

    public function test_addresses_are_listed_with_the_default_first(): void
    {
        [$user, $token] = $this->customerWithToken();

        Address::query()->create($this->raw($user->id, ['label' => 'Office', 'is_default' => false]));
        Address::query()->create($this->raw($user->id, ['label' => 'Home', 'is_default' => true]));

        $this->asCustomer($token, 'GET', 'addresses')
            ->assertOk()
            ->assertJsonPath('data.0.label', 'Home')
            ->assertJsonPath('data.0.is_default', true)
            ->assertJsonCount(2, 'data');
    }

    public function test_only_the_callers_addresses_are_listed(): void
    {
        [$user, $token] = $this->customerWithToken();
        [$other] = $this->customerWithToken();

        Address::query()->create($this->raw($user->id, ['label' => 'Mine']));
        Address::query()->create($this->raw($other->id, ['label' => 'Theirs']));

        $this->asCustomer($token, 'GET', 'addresses')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.label', 'Mine');
    }

    public function test_another_customers_address_is_a_404_on_every_verb_and_survives(): void
    {
        [$owner] = $this->customerWithToken();
        [, $attackerToken] = $this->customerWithToken();

        $victim = Address::query()->create($this->raw($owner->id, [
            'label' => 'Home',
            'is_default' => true,
        ]));

        // 404, never 403 - a 403 would confirm the address exists.
        $this->asCustomer($attackerToken, 'PATCH', "addresses/{$victim->id}", $this->payload(['label' => 'Hijacked']))
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');

        $this->asCustomer($attackerToken, 'POST', "addresses/{$victim->id}/default")
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');

        $this->asCustomer($attackerToken, 'DELETE', "addresses/{$victim->id}")
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');

        // Untouched by all three.
        $this->assertDatabaseHas('addresses', [
            'id' => $victim->id,
            'user_id' => $owner->id,
            'label' => 'Home',
            'is_default' => true,
        ]);
    }

    public function test_setting_a_default_clears_the_previous_one(): void
    {
        [$user, $token] = $this->customerWithToken();

        $home = Address::query()->create($this->raw($user->id, ['label' => 'Home', 'is_default' => true]));
        $office = Address::query()->create($this->raw($user->id, ['label' => 'Office', 'is_default' => false]));

        $this->asCustomer($token, 'POST', "addresses/{$office->id}/default")
            ->assertOk()
            ->assertJsonPath('data.is_default', true);

        // Exactly one default, always.
        $this->assertDatabaseHas('addresses', ['id' => $office->id, 'is_default' => true]);
        $this->assertDatabaseHas('addresses', ['id' => $home->id, 'is_default' => false]);
        $this->assertSame(1, Address::query()->where('user_id', $user->id)->where('is_default', true)->count());
    }

    public function test_deleting_the_default_promotes_a_replacement(): void
    {
        [$user, $token] = $this->customerWithToken();

        $home = Address::query()->create($this->raw($user->id, ['label' => 'Home', 'is_default' => true]));
        Address::query()->create($this->raw($user->id, ['label' => 'Office', 'is_default' => false]));

        $this->asCustomer($token, 'DELETE', "addresses/{$home->id}")->assertOk();

        // A customer with addresses always has one selected at checkout.
        $this->assertSame(
            1,
            Address::query()->where('user_id', $user->id)->where('is_default', true)->count(),
        );
    }

    public function test_a_bad_phone_or_pincode_comes_back_per_field(): void
    {
        [, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'POST', 'addresses', $this->payload([
            'recipient_phone' => '12345',
            'pincode' => '0422001',
        ]))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.errors.recipient_phone.0', 'Please enter a valid 10-digit Indian mobile number.')
            ->assertJsonStructure(['error' => ['errors' => ['pincode']]]);
    }

    public function test_the_address_book_requires_authentication(): void
    {
        $this->getJson($this->url('addresses'))
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->postJson($this->url('addresses'), $this->payload())->assertStatus(401);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'label' => 'Home',
            'recipient_name' => 'Asha Kulkarni',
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

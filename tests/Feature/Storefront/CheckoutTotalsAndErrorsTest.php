<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Customers\Models\Address;
use Florex\Delivery\Models\ServicePincode;
use Florex\Orders\Models\Order;

/**
 * The total at checkout follows the chosen address, a changed total can be
 * accepted on the next attempt, and each refusal is shown on its own field.
 */
class CheckoutTotalsAndErrorsTest extends CheckoutTestCase
{
    public function test_each_address_carries_the_total_of_its_own_pin(): void
    {
        [, $far] = $this->twoAddresses();

        $this->get(route('checkout'))->assertOk()
            ->assertSee('<b data-checkout-total>₹845</b>', false)
            ->assertSee('data-total-paise="84500"', false)
            ->assertSeeInOrder(['value="'.$far->id.'"', 'data-delivery="₹70"', 'data-total="₹865"', 'data-total-paise="86500"'], false);

        $this->placeOrder($far, 86500)->assertSessionHasNoErrors();
        $this->assertSame(86500, Order::query()->sole()->total_paise->paise);
    }

    public function test_after_a_changed_total_the_page_shows_the_new_one_and_the_next_attempt_works(): void
    {
        [, $far] = $this->twoAddresses();

        // Without JavaScript the first attempt still carries the default address's total.
        $this->from(route('checkout'))->placeOrder($far, 84500)
            ->assertRedirect(route('checkout'));
        $this->assertSame(0, Order::query()->count());

        $this->get(route('checkout'))->assertOk()
            ->assertSee('The total has changed from ₹845 to ₹865')
            ->assertSee('name="expected_total_paise" value="86500"', false)
            ->assertSee('<b data-checkout-total>₹865</b>', false)
            // The date and slot are still chosen.
            ->assertSee('name="delivery_date" form="place-order" value="'.$this->deliveryDate().'"', false)
            ->assertSee('value="'.$this->slotId().'" selected', false);

        $this->placeOrder($far, 86500)->assertSessionHasNoErrors();
        $this->assertSame(1, Order::query()->count());
    }

    /** The lines follow the same price as the totals beside them, so they always add up. */
    public function test_after_a_price_change_cart_and_checkout_lines_add_up_to_the_total(): void
    {
        $cart = $this->signedInCartWith(quantity: 2);
        $cart->items()->sole()->variant->update(['price_paise' => 85000]);

        foreach (['cart', 'checkout'] as $page) {
            $this->get(route($page))->assertOk()
                ->assertSee('₹850')
                ->assertSee('₹1,700')
                ->assertDontSee('₹795')
                ->assertDontSee('₹1,590');
        }
    }

    public function test_every_missing_choice_is_shown_beside_its_own_field(): void
    {
        $this->twoAddresses();

        $this->from(route('checkout'))->post(route('checkout.store'), ['expected_total_paise' => 84500]);

        $page = $this->get(route('checkout'))->assertOk();

        foreach ([
            'address_id' => 'Choose a delivery address.',
            'delivery_date' => 'Choose a delivery date.',
            'slot_id' => 'Choose a delivery time slot.',
            'payment_method' => 'Choose how you would like to pay.',
        ] as $field => $message) {
            $page->assertSeeInOrder(['data-invalid="true"', 'id="'.$field.'-error" role="alert">'.$message], false);
        }

        $this->assertSame(4, substr_count((string) $page->getContent(), 'data-invalid="true"'));
    }

    /** @return array{0: Address, 1: Address} the default at ₹50 delivery, the other at ₹70 */
    private function twoAddresses(): array
    {
        $customer = $this->signIn();
        $this->cartFor($customer);
        ServicePincode::factory()->create(['pincode' => '422013', 'delivery_charge_paise' => 7000]);

        return [
            Address::query()->create($this->rawAddress($customer->id, ['is_default' => true])),
            Address::query()->create($this->rawAddress($customer->id, ['label' => 'Office', 'pincode' => '422013'])),
        ];
    }
}

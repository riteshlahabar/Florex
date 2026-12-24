<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Customers\Models\Address;
use Florex\Delivery\Models\ServicePincode;

/**
 * What delivery charge the checkout page quotes.
 *
 * Its own suite because the question is different from "does the page
 * compose": this is about the number the customer reads immediately before
 * paying, and the direction of the error matters. `CalculateCartTotalsAction`
 * charges nothing for delivery until it is handed a PIN - right for the cart,
 * which is a browse-stage summary with no destination, and wrong for checkout,
 * where the destination is known and already on the page.
 *
 * Every figure here is advisory. The authoritative charge is recomputed inside
 * `PlaceOrderAction` against the address actually chosen, and a total that
 * moved between the quote and the pay button raises `PriceChangedException`
 * rather than charging silently. That is what makes a wrong quote a
 * misleading-copy problem rather than a mischarging one - but understating
 * what someone is about to pay is still the wrong direction to be wrong in.
 */
class CheckoutDeliveryChargeTest extends CheckoutTestCase
{
    /**
     * This customer has chosen no destination, so there is no delivery charge to
     * quote yet and the total is the subtotal. That is the honest answer
     * rather than a guess, and the page tells them to add an address.
     */
    public function test_a_customer_without_an_address_is_quoted_no_delivery_charge_because_no_destination_is_known(): void
    {
        $this->signedInCartWith(quantity: 1, pricePaise: 79500);

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('₹0')
            ->assertSee('You have no saved addresses.');
    }

    /**
     * Once a destination *is* known, the quote has to use it.
     *
     * `CalculateCartTotalsAction` charges nothing for delivery until it is
     * given a PIN, and the checkout controller used to call it without one
     * even for a customer whose default address was already loaded on the
     * page - so the page read "Delivery ₹0" and a total ₹50 short of what the
     * customer would actually pay. Understating the amount is the direction
     * that matters.
     */
    public function test_a_customer_with_a_default_address_is_quoted_its_delivery_charge(): void
    {
        $customer = $this->signIn();

        // A PIN with its own charge, distinct from the default setting so a
        // fallback cannot be mistaken for the real lookup.
        ServicePincode::factory()->create([
            'pincode' => '422013',
            'delivery_charge_paise' => 7500,
        ]);

        Address::query()->create($this->rawAddress($customer->id, [
            'label' => 'Home',
            'pincode' => '422013',
            'is_default' => true,
        ]));

        $this->cartFor($customer);

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('₹795')
            ->assertSee('₹75')
            // Subtotal 795 + delivery 75.
            ->assertSee('₹870')
            ->assertDontSee('₹0');
    }

    /**
     * With several addresses, the quote uses the one flagged default.
     *
     * A note on what this can and cannot prove. `AddressRepository::forUser()`
     * orders `is_default` first, so `->first()` and
     * `->firstWhere('is_default', true)` return the same row here and this
     * test cannot tell them apart - it proves the right charge is quoted, not
     * that the lookup is keyed on the flag. An earlier version of this
     * docblock claimed it caught "first-row implementations"; it does not, and
     * swapping the controller to `->first()` left it green.
     *
     * The controller still keys on the flag, because position-as-proxy-for-
     * identity is a latent bug this project has already shipped once - the
     * footer attached contact details by `$loop->last`. The state where the
     * two answers *do* differ is covered by the test below.
     */
    public function test_the_quote_uses_the_default_address_among_several(): void
    {
        $customer = $this->signIn();

        ServicePincode::factory()->create(['pincode' => '422013', 'delivery_charge_paise' => 7500]);
        ServicePincode::factory()->create(['pincode' => '422014', 'delivery_charge_paise' => 11000]);

        Address::query()->create($this->rawAddress($customer->id, [
            'label' => 'Office',
            'pincode' => '422014',
            'is_default' => false,
        ]));
        Address::query()->create($this->rawAddress($customer->id, [
            'label' => 'Home',
            'pincode' => '422013',
            'is_default' => true,
        ]));

        $this->cartFor($customer);

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('<b data-checkout-delivery>₹75</b>', false);
    }

    /**
     * A customer with addresses but **no default** is quoted no delivery
     * charge, rather than an arbitrary address's.
     *
     * This is the state where keying on the flag and taking the first row
     * genuinely differ: there is no default, so the flag lookup finds nothing
     * and quotes nothing, while the first row would quote whichever address
     * sorted highest. Quoting nothing is the honest answer - the customer has
     * not told FLOREX where this is going.
     *
     * Not a hypothetical state. It is exactly what the `is_default` bug
     * produced: `AddressRequest` turned an unchecked checkbox into `false`, so
     * editing the default address demoted it and left the customer with none.
     * That is fixed, but rows written while it was live can still be in this
     * shape.
     */
    public function test_a_customer_with_no_default_address_is_quoted_no_charge(): void
    {
        $customer = $this->signIn();

        ServicePincode::factory()->create(['pincode' => '422014', 'delivery_charge_paise' => 11000]);

        Address::query()->create($this->rawAddress($customer->id, [
            'label' => 'Office',
            'pincode' => '422014',
            'is_default' => false,
        ]));

        $this->cartFor($customer);

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('<b data-checkout-delivery>₹0</b>', false);
    }

    /**
     * A saved address FLOREX does not deliver to yet charges nothing rather
     * than erroring - a customer may legitimately have saved a PIN an admin
     * has still to add, and rule 2 is enforced at order placement.
     */
    public function test_a_default_address_outside_the_service_area_is_quoted_no_charge(): void
    {
        $customer = $this->signIn();

        Address::query()->create($this->rawAddress($customer->id, [
            'label' => 'Mumbai',
            'pincode' => '400001',
            'is_default' => true,
        ]));

        $this->cartFor($customer);

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('₹0');
    }
}

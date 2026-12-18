<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Cart;

use Florex\Cart\Http\Support\CartResolver;
use Florex\Cart\Models\Cart;
use Florex\Delivery\Models\ServicePincode;

/**
 * The cart endpoints themselves: adding, changing, removing and the totals
 * preview.
 *
 * Who owns which cart is CartOwnershipTest; the coupon is CartCouponTest.
 */
class CartEndpointsTest extends CartTestCase
{
    public function test_adding_an_item_snapshots_the_price_and_the_client_cannot_set_it(): void
    {
        $variant = $this->variant(79500);

        $this->postJson($this->url('cart/items'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
            // A client-chosen price. Must be ignored entirely.
            'unit_price_paise' => 1,
            'price' => 1,
        ])
            ->assertCreated()
            ->assertJsonPath('data.items.0.unit_price.paise', 79500)
            ->assertJsonPath('data.totals.subtotal.paise', 79500);

        $this->assertDatabaseHas('cart_items', ['unit_price_paise' => 79500]);
    }

    public function test_a_quantity_beyond_the_cap_is_a_field_error(): void
    {
        $variant = $this->variant();

        $this->postJson($this->url('cart/items'), ['variant_id' => $variant->id, 'quantity' => 500])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonStructure(['error' => ['errors' => ['quantity']]]);
    }

    public function test_a_line_can_be_updated_and_removed_by_its_own_cart(): void
    {
        $token = $this->guestCartWith($this->variant());
        $itemId = $this->firstItemId($token);

        $this->withHeader(CartResolver::HEADER, $token)
            ->patchJson($this->url("cart/items/{$itemId}"), ['quantity' => 4])
            ->assertOk()
            ->assertJsonPath('data.items.0.quantity', 4);

        $this->withHeader(CartResolver::HEADER, $token)
            ->deleteJson($this->url("cart/items/{$itemId}"))
            ->assertOk()
            ->assertJsonPath('data.items', []);
    }

    public function test_clearing_empties_the_cart_but_keeps_the_token_working(): void
    {
        $token = $this->guestCartWith($this->variant());

        $this->withHeader(CartResolver::HEADER, $token)
            ->deleteJson($this->url('cart'))
            ->assertOk()
            ->assertJsonPath('data.items', []);

        $this->withHeader(CartResolver::HEADER, $token)
            ->getJson($this->url('cart'))
            ->assertOk()
            ->assertJsonPath('data.items', []);

        // Emptied, not deleted - the same token keeps working.
        $this->assertSame(1, Cart::query()->count());
    }

    public function test_the_delivery_charge_appears_only_when_a_pincode_is_given(): void
    {
        ServicePincode::factory()->create(['pincode' => '422001', 'delivery_charge_paise' => 7500]);
        $token = $this->guestCartWith($this->variant(50000));

        // No PIN, no guessed charge: a default in a total is a number the
        // customer will hold us to.
        $this->withHeader(CartResolver::HEADER, $token)
            ->getJson($this->url('cart'))
            ->assertOk()
            ->assertJsonPath('data.totals.delivery_charge.paise', 0)
            ->assertJsonPath('data.totals.total.paise', 50000);

        $this->withHeader(CartResolver::HEADER, $token)
            ->getJson($this->url('cart?pincode=422001'))
            ->assertOk()
            ->assertJsonPath('data.totals.delivery_charge.paise', 7500)
            ->assertJsonPath('data.totals.total.paise', 57500);
    }

    public function test_a_moved_variant_price_is_flagged_on_the_line(): void
    {
        $variant = $this->variant(50000);
        $token = $this->guestCartWith($variant);

        // The florist re-prices after the customer added it.
        $variant->forceFill(['price_paise' => 60000])->save();

        $this->withHeader(CartResolver::HEADER, $token)
            ->getJson($this->url('cart'))
            ->assertOk()
            ->assertJsonPath('data.items.0.unit_price.paise', 50000)
            ->assertJsonPath('data.items.0.current_unit_price.paise', 60000)
            ->assertJsonPath('data.items.0.price_changed', true)
            // The line and the subtotal use the live price, so the customer is
            // never shown a total placement would refuse with PRICE_CHANGED.
            ->assertJsonPath('data.items.0.line_total.paise', 60000)
            ->assertJsonPath('data.totals.subtotal.paise', 60000);
    }

    public function test_a_withdrawn_variant_is_reported_as_unavailable(): void
    {
        $variant = $this->variant();
        $token = $this->guestCartWith($variant);

        $variant->forceFill(['is_active' => false])->save();

        $this->withHeader(CartResolver::HEADER, $token)
            ->getJson($this->url('cart'))
            ->assertOk()
            ->assertJsonPath('data.items.0.is_available', false)
            ->assertJsonPath('data.has_unavailable_items', true);
    }

    public function test_each_line_says_whether_its_variant_is_in_stock_without_the_count(): void
    {
        $variant = $this->variant();
        $variant->forceFill(['stock' => 5, 'reserved_stock' => 0])->save();
        $token = $this->guestCartWith($variant);

        $this->withHeader(CartResolver::HEADER, $token)
            ->getJson($this->url('cart'))
            ->assertOk()
            ->assertJsonPath('data.items.0.is_in_stock', true)
            // Counts stay out of the customer API.
            ->assertJsonMissingPath('data.items.0.available_stock')
            ->assertJsonMissingPath('data.items.0.variant.stock');

        // Everything left is held by other orders: stock minus reserved_stock,
        // the same definition the product API uses.
        $variant->forceFill(['reserved_stock' => 5])->save();

        $this->withHeader(CartResolver::HEADER, $token)
            ->getJson($this->url('cart'))
            ->assertOk()
            ->assertJsonPath('data.items.0.is_in_stock', false);
    }
}

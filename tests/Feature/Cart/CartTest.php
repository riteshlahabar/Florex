<?php

declare(strict_types=1);

namespace Tests\Feature\Cart;

use Florex\Cart\Actions\AddToCartAction;
use Florex\Cart\Actions\ApplyCouponAction;
use Florex\Cart\Actions\CalculateCartTotalsAction;
use Florex\Cart\Exceptions\VariantUnavailableException;
use Florex\Cart\Models\Cart;
use Florex\Catalog\Models\ProductVariant;
use Florex\Offers\Exceptions\CouponInvalidException;
use Florex\Offers\Models\Coupon;
use Tests\Feature\DomainTestCase;

/**
 * Cart arithmetic and the price snapshot. Totals here are a preview for the
 * cart and checkout screens - Orders re-prices at placement and is the only
 * thing that decides what is charged.
 */
class CartTest extends DomainTestCase
{
    public function test_adding_a_variant_snapshots_its_current_price(): void
    {
        $variant = ProductVariant::factory()->pricedAt(79500)->create();
        $cart = Cart::factory()->create();

        $item = app(AddToCartAction::class)->handle($cart, $variant->id, 2);

        $this->assertSame(2, $item->quantity);
        $this->assertSame(79500, $item->unit_price_paise->paise);
    }

    public function test_adding_the_same_variant_again_increments_rather_than_duplicating(): void
    {
        $variant = ProductVariant::factory()->create();
        $cart = Cart::factory()->create();
        $action = app(AddToCartAction::class);

        $action->handle($cart, $variant->id, 2);
        $action->handle($cart, $variant->id, 3);

        $this->assertSame(1, $cart->items()->count());
        $this->assertSame(5, $cart->items()->firstOrFail()->quantity);
    }

    public function test_a_quantity_below_one_is_treated_as_one(): void
    {
        $variant = ProductVariant::factory()->create();
        $cart = Cart::factory()->create();

        $item = app(AddToCartAction::class)->handle($cart, $variant->id, 0);

        $this->assertSame(1, $item->quantity);
    }

    public function test_an_inactive_variant_cannot_be_added(): void
    {
        $variant = ProductVariant::factory()->inactive()->create();
        $cart = Cart::factory()->create();

        $this->expectException(VariantUnavailableException::class);

        app(AddToCartAction::class)->handle($cart, $variant->id, 1);
    }

    public function test_totals_multiply_quantity_by_the_live_variant_price(): void
    {
        $variant = ProductVariant::factory()->pricedAt(54900)->create();
        $cart = $this->cartWith($variant, 3);

        $totals = app(CalculateCartTotalsAction::class)->handle($cart);

        $this->assertSame(164700, $totals->subtotal->paise);
        $this->assertSame(3, $totals->itemCount);
        $this->assertSame(164700, $totals->total->paise);
    }

    public function test_totals_follow_a_price_change_rather_than_the_snapshot(): void
    {
        $variant = ProductVariant::factory()->pricedAt(50000)->create();
        $cart = $this->cartWith($variant, 1);

        $variant->update(['price_paise' => 60000]);

        $totals = app(CalculateCartTotalsAction::class)->handle($cart->fresh());

        $this->assertSame(60000, $totals->subtotal->paise);
    }

    public function test_the_delivery_charge_is_zero_until_a_pincode_is_known(): void
    {
        $cart = $this->cartWith(ProductVariant::factory()->pricedAt(50000)->create());

        $this->assertSame(0, app(CalculateCartTotalsAction::class)->handle($cart)->deliveryCharge->paise);
    }

    public function test_a_serviceable_pincode_adds_its_delivery_charge(): void
    {
        $this->serviceablePincode('422001', 7500);
        $cart = $this->cartWith(ProductVariant::factory()->pricedAt(50000)->create());

        $totals = app(CalculateCartTotalsAction::class)->handle($cart, '422001');

        $this->assertSame(7500, $totals->deliveryCharge->paise);
        $this->assertSame(57500, $totals->total->paise);
    }

    public function test_an_unserviceable_pincode_adds_no_charge(): void
    {
        $this->serviceablePincode('422001', 7500);
        $cart = $this->cartWith(ProductVariant::factory()->pricedAt(50000)->create());

        $this->assertSame(
            0,
            app(CalculateCartTotalsAction::class)->handle($cart, '411001')->deliveryCharge->paise
        );
    }

    public function test_applying_a_coupon_stores_it_on_the_cart_and_discounts_the_total(): void
    {
        Coupon::factory()->percent(10)->create(['code' => 'FLOWER10']);
        $variant = ProductVariant::factory()->pricedAt(100000)->create();
        $cart = $this->cartWith($variant);

        $evaluation = app(ApplyCouponAction::class)->handle($cart, 'FLOWER10');

        $this->assertSame(10000, $evaluation->discount->paise);

        $totals = app(CalculateCartTotalsAction::class)->handle($cart->fresh());

        $this->assertSame(10000, $totals->discount->paise);
        $this->assertSame(90000, $totals->total->paise);
    }

    public function test_an_invalid_coupon_is_refused_and_not_stored(): void
    {
        $cart = $this->cartWith(ProductVariant::factory()->create());

        try {
            app(ApplyCouponAction::class)->handle($cart, 'NOPE');
            $this->fail('An unknown coupon should be refused.');
        } catch (CouponInvalidException) {
            // expected
        }

        $this->assertNull($cart->fresh()->coupon_id);
    }

    public function test_a_coupon_that_expires_while_on_the_cart_stops_discounting(): void
    {
        $coupon = Coupon::factory()->percent(10)->create(['code' => 'FLOWER10']);
        $variant = ProductVariant::factory()->pricedAt(100000)->create();
        $cart = $this->cartWith($variant);

        app(ApplyCouponAction::class)->handle($cart, 'FLOWER10');

        $coupon->update(['ends_at' => now()->subDay()]);

        $totals = app(CalculateCartTotalsAction::class)->handle($cart->fresh());

        $this->assertSame(0, $totals->discount->paise);
        $this->assertSame(100000, $totals->total->paise);
    }
}

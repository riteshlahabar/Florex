<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Cart;

use Florex\Cart\Http\Support\CartResolver;

/**
 * The coupon on a cart.
 *
 * Validity is Offers' decision - not the controller's and not a Resource's - so
 * what is checked here is that the refusal arrives with its own stable code and
 * against the right field, and that clearing a coupon is safe to call blind.
 */
class CartCouponTest extends CartTestCase
{
    public function test_an_unknown_coupon_is_refused_with_its_own_code(): void
    {
        $token = $this->guestCartWith($this->variant());

        $this->withHeader(CartResolver::HEADER, $token)
            ->postJson($this->url('cart/coupon'), ['code' => 'NOTAREALCODE'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'COUPON_INVALID')
            // Keyed by field, so the storefront highlights the coupon input.
            ->assertJsonStructure(['error' => ['errors' => ['coupon_code']]]);
    }

    public function test_an_empty_code_is_a_field_error_rather_than_a_lookup(): void
    {
        $token = $this->guestCartWith($this->variant());

        $this->withHeader(CartResolver::HEADER, $token)
            ->postJson($this->url('cart/coupon'), ['code' => ''])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.errors.code.0', 'Please enter a coupon code.');
    }

    public function test_removing_a_coupon_that_was_never_applied_is_a_success(): void
    {
        $token = (string) $this->getJson($this->url('cart'))->json('meta.cart_token');

        // Idempotent, so a client clearing its state need not check first.
        $this->withHeader(CartResolver::HEADER, $token)
            ->deleteJson($this->url('cart/coupon'))
            ->assertOk()
            ->assertJsonPath('data.coupon', null);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Cart;

use Florex\Cart\Http\Support\CartResolver;
use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;

/**
 * Whose cart is this?
 *
 * A cart belongs to a signed-in customer. `/cart/items/{id}` must not touch a
 * line in another cart, and a guest reaches no cart at all - but one an older
 * app built before signing in is still merged.
 */
class CartOwnershipTest extends CartTestCase
{
    public function test_a_guest_has_no_cart(): void
    {
        $this->flushHeaders();

        $this->getJson($this->url('cart'))->assertStatus(401)->assertJsonPath('error.code', 'UNAUTHENTICATED');
        $this->postJson($this->url('cart/items'), ['variant_id' => $this->variant()->id, 'quantity' => 1])->assertStatus(401);
        $this->postJson($this->url('cart/coupon'), ['code' => 'ANY'])->assertStatus(401);
        $this->postJson($this->url('cart/merge'))->assertStatus(401);

        $this->assertDatabaseCount('carts', 0);
    }

    public function test_the_same_cart_is_found_again(): void
    {
        $this->addToCart($this->variant(), 2);

        $this->getJson($this->url('cart'))
            ->assertOk()
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('meta.cart_token', null);

        $this->assertSame(1, Cart::query()->count());
    }

    public function test_a_signed_in_caller_gets_their_own_cart_and_a_stale_token_is_ignored(): void
    {
        $this->guestCart();

        // A token kept from before sign-in must not redirect reads or writes to
        // the guest cart.
        $this->withHeader(CartResolver::HEADER, str_repeat('g', 40))
            ->getJson($this->url('cart'))
            ->assertOk()
            ->assertJsonPath('data.items', []);

        $this->assertDatabaseHas('carts', ['user_id' => $this->customer->id]);
    }

    public function test_one_cart_cannot_change_another_carts_line(): void
    {
        $this->addToCart($this->variant(), 3);
        $victimItemId = $this->firstItemId();

        [, $attacker] = $this->customerWithToken();

        $this->asCustomer($attacker, 'PATCH', "cart/items/{$victimItemId}", ['quantity' => 99])
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');

        $this->asCustomer($attacker, 'DELETE', "cart/items/{$victimItemId}")->assertStatus(404);

        $this->assertDatabaseHas('cart_items', ['id' => $victimItemId, 'quantity' => 3]);
    }

    public function test_signing_in_merges_the_guest_cart(): void
    {
        $this->guestCart(quantity: 2);

        $this->withHeader(CartResolver::HEADER, str_repeat('g', 40))
            ->postJson($this->url('cart/merge'))
            ->assertOk()
            ->assertJsonPath('data.items.0.quantity', 2);

        $this->assertDatabaseHas('carts', ['user_id' => $this->customer->id]);
    }

    public function test_merging_without_a_token_is_not_an_error(): void
    {
        $this->postJson($this->url('cart/merge'))
            ->assertOk()
            ->assertJsonPath('data.items', []);
    }

    private function guestCart(int $quantity = 7): void
    {
        $variant = $this->variant();

        CartItem::factory()->create([
            'cart_id' => Cart::factory()->create(['user_id' => null, 'session_token' => str_repeat('g', 40)])->id,
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
            'unit_price_paise' => $variant->price_paise->paise,
        ]);
    }
}

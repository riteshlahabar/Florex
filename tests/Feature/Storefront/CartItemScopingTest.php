<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Models\User;

/**
 * IDOR on `/cart/{item}`.
 *
 * This is the only unauthenticated write surface with an id in the URL, and
 * `cart_items.id` is a plain sequential key - so a guest can address any line
 * in any visitor's cart just by counting. Two different ownership rules have
 * to hold:
 *
 * - a **guest** cart is reachable only through the opaque token in that
 *   browser's own session;
 * - a **signed-in** cart is reachable only by that customer.
 *
 * Both verbs that take the id - PATCH and DELETE - are tested against both
 * rules, because a scoped delete with an unscoped update is still an IDOR.
 *
 * Every case asserts the 404 *and* the victim's line surviving unchanged.
 */
class CartItemScopingTest extends StorefrontTestCase
{
    private const GUEST_TOKEN_KEY = 'florex.cart_token';

    public function test_a_guest_cannot_change_a_quantity_in_another_guests_cart(): void
    {
        $victim = $this->guestCartItem('victim-token');

        $this->withSession([self::GUEST_TOKEN_KEY => 'attacker-token'])
            ->patch(route('cart.update', $victim->id), ['quantity' => 99])
            ->assertNotFound();

        $this->assertUnchanged($victim);
    }

    public function test_a_guest_cannot_remove_a_line_from_another_guests_cart(): void
    {
        $victim = $this->guestCartItem('victim-token');

        $this->withSession([self::GUEST_TOKEN_KEY => 'attacker-token'])
            ->delete(route('cart.destroy', $victim->id))
            ->assertNotFound();

        $this->assertUnchanged($victim);
    }

    public function test_a_guest_with_no_cart_of_their_own_cannot_reach_an_existing_line(): void
    {
        // No session token at all: the controller mints a fresh one and the
        // visitor gets an empty cart, so the id must still not resolve.
        $victim = $this->guestCartItem('victim-token');

        $this->patch(route('cart.update', $victim->id), ['quantity' => 5])->assertNotFound();
        $this->delete(route('cart.destroy', $victim->id))->assertNotFound();

        $this->assertUnchanged($victim);
    }

    public function test_a_customer_cannot_change_another_customers_cart(): void
    {
        $victim = $this->customerCartItem(User::factory()->create());

        $this->signIn();

        $this->patch(route('cart.update', $victim->id), ['quantity' => 99])->assertNotFound();
        $this->delete(route('cart.destroy', $victim->id))->assertNotFound();

        $this->assertUnchanged($victim);
    }

    public function test_a_customer_cannot_reach_into_a_guest_cart(): void
    {
        $victim = $this->guestCartItem('victim-token');

        $this->signIn();

        // Even holding the guest's token in their own session: once signed in,
        // the cart is resolved by user id, so the token is not a back door.
        $this->withSession([self::GUEST_TOKEN_KEY => 'victim-token'])
            ->patch(route('cart.update', $victim->id), ['quantity' => 99])
            ->assertNotFound();

        $this->assertUnchanged($victim);
    }

    public function test_a_signed_in_customers_line_is_not_reachable_by_a_guest(): void
    {
        $victim = $this->customerCartItem(User::factory()->create());

        $this->withSession([self::GUEST_TOKEN_KEY => 'attacker-token'])
            ->patch(route('cart.update', $victim->id), ['quantity' => 99])
            ->assertNotFound();

        $this->assertUnchanged($victim);
    }

    public function test_a_line_that_does_not_exist_is_the_same_404(): void
    {
        $this->withSession([self::GUEST_TOKEN_KEY => 'attacker-token'])
            ->patch(route('cart.update', 4242), ['quantity' => 2])
            ->assertNotFound();

        $this->withSession([self::GUEST_TOKEN_KEY => 'attacker-token'])
            ->delete(route('cart.destroy', 4242))
            ->assertNotFound();
    }

    /**
     * The counterpart: scoping that refused everything would pass every test
     * above. These prove a visitor can still edit their own cart.
     */
    public function test_a_guest_can_edit_their_own_cart(): void
    {
        $mine = $this->guestCartItem('my-token');

        $this->withSession([self::GUEST_TOKEN_KEY => 'my-token'])
            ->patch(route('cart.update', $mine->id), ['quantity' => 3])
            ->assertRedirect(route('cart'));

        $this->assertSame(3, CartItem::query()->find($mine->id)->quantity);

        $this->withSession([self::GUEST_TOKEN_KEY => 'my-token'])
            ->delete(route('cart.destroy', $mine->id))
            ->assertRedirect(route('cart'));

        $this->assertNull(CartItem::query()->find($mine->id));
    }

    public function test_a_customer_can_edit_their_own_cart(): void
    {
        $customer = $this->signIn();
        $mine = $this->customerCartItem($customer);

        $this->patch(route('cart.update', $mine->id), ['quantity' => 4])
            ->assertRedirect(route('cart'));

        $this->assertSame(4, CartItem::query()->find($mine->id)->quantity);
    }

    private function guestCartItem(string $sessionToken): CartItem
    {
        $cart = Cart::factory()->guest()->create(['session_token' => $sessionToken]);

        return $this->lineOn($cart);
    }

    private function customerCartItem(User $user): CartItem
    {
        $cart = Cart::factory()->create(['user_id' => $user->id]);

        return $this->lineOn($cart);
    }

    private function lineOn(Cart $cart): CartItem
    {
        return CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_variant_id' => ProductVariant::factory(),
            'quantity' => 2,
            'unit_price_paise' => 79500,
        ]);
    }

    /**
     * Still there, still on the same cart, still the same quantity.
     */
    private function assertUnchanged(CartItem $victim): void
    {
        $fresh = CartItem::query()->find($victim->id);

        $this->assertNotNull($fresh, 'The victim\'s cart line was deleted.');
        $this->assertSame($victim->cart_id, $fresh->cart_id);
        $this->assertSame($victim->quantity, $fresh->quantity);
    }
}

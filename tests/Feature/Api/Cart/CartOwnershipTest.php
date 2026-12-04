<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Cart;

use Florex\Cart\Http\Support\CartResolver;
use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;

/**
 * Whose cart is this?
 *
 * The cart is the one place in the API where an unauthenticated caller writes
 * data, so identity is the whole of its security. Two things are held here: a
 * guest cart cannot be reached without its token, and `/cart/items/{id}` cannot
 * touch a line belonging to another cart.
 *
 * The stale-token test is the one that found a real bug: a signed-in customer
 * was being resolved as a guest, because `$request->user()` returns null for a
 * bearer token on a route with no `auth:sanctum` middleware. "A signed-in
 * caller gets a cart" passed the whole time.
 */
class CartOwnershipTest extends CartTestCase
{
    public function test_a_guest_is_issued_a_cart_token_on_the_first_call(): void
    {
        $response = $this->getJson($this->url('cart'))->assertOk();

        $token = $response->json('meta.cart_token');

        $this->assertIsString($token);
        $this->assertSame(40, strlen($token));
        // Offered in both places so a client reads whichever is easier.
        $response->assertHeader(CartResolver::HEADER, $token);
    }

    public function test_a_guest_token_finds_the_same_cart_again(): void
    {
        $token = $this->guestCartWith($this->variant(), 2);

        $this->withHeader(CartResolver::HEADER, $token)
            ->getJson($this->url('cart'))
            ->assertOk()
            ->assertJsonPath('data.items.0.quantity', 2)
            // The token is echoed only on the call that created the cart.
            ->assertJsonPath('meta.cart_token', null);

        $this->assertSame(1, Cart::query()->count());
    }

    public function test_a_guest_cart_cannot_be_reached_without_its_token(): void
    {
        $this->guestCartWith($this->variant());

        $this->flushHeaders();

        // No token: a brand-new, empty cart - not somebody else's.
        $this->getJson($this->url('cart'))
            ->assertOk()
            ->assertJsonPath('data.items', []);

        $this->assertSame(2, Cart::query()->count());
    }

    public function test_a_junk_token_does_not_create_a_cart_keyed_by_garbage(): void
    {
        $this->withHeader(CartResolver::HEADER, 'not-a-real-token')
            ->getJson($this->url('cart'))
            ->assertOk()
            // Rejected as malformed, so a fresh token is issued instead.
            ->assertJsonPath(
                'meta.cart_token',
                fn ($token): bool => is_string($token) && strlen($token) === 40,
            );
    }

    public function test_a_signed_in_caller_gets_their_own_cart_and_a_stale_token_is_ignored(): void
    {
        [$user, $token] = $this->customerWithToken();
        $variant = $this->variant();

        $guestCart = Cart::factory()->create(['user_id' => null, 'session_token' => str_repeat('g', 40)]);
        CartItem::factory()->create([
            'cart_id' => $guestCart->id,
            'product_variant_id' => $variant->id,
            'quantity' => 7,
            'unit_price_paise' => $variant->price_paise->paise,
        ]);

        // A token kept from before sign-in must not redirect reads or writes to
        // the guest cart. This is the case that caught the guard bug.
        $this->withHeader(CartResolver::HEADER, str_repeat('g', 40))
            ->asCustomer($token, 'GET', 'cart')
            ->assertOk()
            ->assertJsonPath('data.items', []);

        $this->assertDatabaseHas('carts', ['user_id' => $user->id]);
    }

    public function test_one_cart_cannot_change_another_carts_line(): void
    {
        $victimToken = $this->guestCartWith($this->variant(), 3);
        $victimItemId = $this->firstItemId($victimToken);

        // A different guest, with their own token, pointing at that line.
        // Headers persist across requests in the test client, so the victim's
        // token is cleared first or the "attacker" would just be the victim.
        $this->flushHeaders();
        $attackerToken = $this->getJson($this->url('cart'))->json('meta.cart_token');
        $this->assertNotSame($victimToken, $attackerToken);

        $this->withHeader(CartResolver::HEADER, $attackerToken)
            ->patchJson($this->url("cart/items/{$victimItemId}"), ['quantity' => 99])
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');

        $this->withHeader(CartResolver::HEADER, $attackerToken)
            ->deleteJson($this->url("cart/items/{$victimItemId}"))
            ->assertStatus(404);

        // Untouched.
        $this->assertDatabaseHas('cart_items', ['id' => $victimItemId, 'quantity' => 3]);
    }

    public function test_signing_in_merges_the_guest_cart(): void
    {
        [$user, $authToken] = $this->customerWithToken();

        $guestToken = $this->guestCartWith($this->variant(), 2);

        $this->withHeader(CartResolver::HEADER, $guestToken)
            ->asCustomer($authToken, 'POST', 'cart/merge')
            ->assertOk()
            ->assertJsonPath('data.items.0.quantity', 2);

        $this->assertDatabaseHas('carts', ['user_id' => $user->id]);
    }

    public function test_merging_without_a_token_is_not_an_error(): void
    {
        [, $authToken] = $this->customerWithToken();

        // Signed in on a device that never built a guest cart.
        $this->asCustomer($authToken, 'POST', 'cart/merge')
            ->assertOk()
            ->assertJsonPath('data.items', []);
    }

    public function test_merging_requires_authentication(): void
    {
        $this->postJson($this->url('cart/merge'))
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Florex\Cart\Models\Wishlist;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;

/**
 * The wishlist. Authenticated only, and scoped to the caller on every call.
 */
class WishlistEndpointsTest extends ApiTestCase
{
    public function test_a_product_can_be_added_and_comes_back_as_a_card(): void
    {
        [$user, $token] = $this->customerWithToken();
        $product = $this->product('Red Rose Bouquet', 79500);

        $this->asCustomer($token, 'POST', 'wishlist', ['product_id' => $product->id])->assertCreated();

        $this->asCustomer($token, 'GET', 'wishlist')
            ->assertOk()
            // Rendered in the same grid as the shop, so it is the same shape.
            ->assertJsonPath('data.0.name', 'Red Rose Bouquet')
            ->assertJsonPath('data.0.price.paise', 79500)
            ->assertJsonStructure(['meta' => ['current_page', 'per_page', 'total', 'last_page']]);

        $this->assertDatabaseHas('wishlists', ['user_id' => $user->id, 'product_id' => $product->id]);
    }

    public function test_adding_twice_is_idempotent(): void
    {
        [$user, $token] = $this->customerWithToken();
        $product = $this->product();

        $this->asCustomer($token, 'POST', 'wishlist', ['product_id' => $product->id])->assertCreated();

        // A double-tapped heart must not become an error the customer reads.
        $this->asCustomer($token, 'POST', 'wishlist', ['product_id' => $product->id])->assertCreated();

        $this->assertSame(1, Wishlist::query()->where('user_id', $user->id)->count());
    }

    public function test_removing_is_idempotent_too(): void
    {
        [, $token] = $this->customerWithToken();
        $product = $this->product();

        $this->asCustomer($token, 'POST', 'wishlist', ['product_id' => $product->id])->assertCreated();

        $this->asCustomer($token, 'DELETE', "wishlist/{$product->id}")->assertOk();
        $this->asCustomer($token, 'DELETE', "wishlist/{$product->id}")->assertOk();

        $this->assertDatabaseMissing('wishlists', ['product_id' => $product->id]);
    }

    public function test_one_customer_cannot_clear_anothers_wishlist(): void
    {
        [$owner, $ownerToken] = $this->customerWithToken();
        [, $attackerToken] = $this->customerWithToken();
        $product = $this->product();

        $this->asCustomer($ownerToken, 'POST', 'wishlist', ['product_id' => $product->id])->assertCreated();

        // Scoped inside the Action, so this removes nothing of theirs.
        $this->asCustomer($attackerToken, 'DELETE', "wishlist/{$product->id}")->assertOk();

        $this->assertDatabaseHas('wishlists', [
            'user_id' => $owner->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_a_customer_only_sees_their_own_wishlist(): void
    {
        [, $ownerToken] = $this->customerWithToken();
        [$other, $otherToken] = $this->customerWithToken();

        $mine = $this->product('Mine');
        $theirs = $this->product('Theirs');

        $this->asCustomer($ownerToken, 'POST', 'wishlist', ['product_id' => $mine->id])->assertCreated();
        $this->asCustomer($otherToken, 'POST', 'wishlist', ['product_id' => $theirs->id])->assertCreated();

        $this->asCustomer($otherToken, 'GET', 'wishlist')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Theirs');

        $this->assertSame(1, Wishlist::query()->where('user_id', $other->id)->count());
    }

    public function test_an_unknown_product_is_a_field_error(): void
    {
        [, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'POST', 'wishlist', ['product_id' => 99999])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.errors.product_id.0', 'That product is no longer available.');
    }

    public function test_the_wishlist_requires_authentication(): void
    {
        $product = $this->product();

        $this->getJson($this->url('wishlist'))
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->postJson($this->url('wishlist'), ['product_id' => $product->id])->assertStatus(401);
        $this->deleteJson($this->url("wishlist/{$product->id}"))->assertStatus(401);
    }

    private function product(string $name = 'Bouquet', int $pricePaise = 79500): Product
    {
        $product = Product::factory()->create(['name' => $name]);
        ProductVariant::factory()->for($product)->create(['price_paise' => $pricePaise]);

        return $product;
    }
}

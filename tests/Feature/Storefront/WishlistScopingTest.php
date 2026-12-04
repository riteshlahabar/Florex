<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Cart\Models\Wishlist;
use Florex\Catalog\Models\Product;
use Florex\Customers\Models\User;

/**
 * IDOR on the wishlist.
 *
 * The shape here differs from addresses and orders, and that difference is
 * the point: `/account/wishlist/{product}` takes a **product** id, not a
 * wishlist-row id. So removing a product the signed-in customer has not
 * saved is a no-op, not a 404 - there is nothing to disclose, because any
 * customer may legitimately name any product.
 *
 * What must hold is that the delete touches only the caller's row. The
 * assertion is therefore on the victim's row surviving, not on a status code:
 * a test expecting 404 here would be asserting the wrong contract and would
 * have to be rewritten the first time it ran.
 */
class WishlistScopingTest extends StorefrontTestCase
{
    public function test_removing_a_product_does_not_clear_it_from_another_customers_wishlist(): void
    {
        $product = $this->product();
        $owner = User::factory()->create();

        Wishlist::query()->create(['user_id' => $owner->id, 'product_id' => $product->id]);

        $attacker = $this->signIn();
        Wishlist::query()->create(['user_id' => $attacker->id, 'product_id' => $product->id]);

        $this->delete(route('account.wishlist.destroy', $product->id))->assertRedirect();

        // The attacker's own row is gone - and only theirs.
        $this->assertSame(0, Wishlist::query()->where('user_id', $attacker->id)->count());
        $this->assertSame(
            1,
            Wishlist::query()->where('user_id', $owner->id)->where('product_id', $product->id)->count(),
            'The victim\'s wishlist row was removed by another customer\'s delete.'
        );
    }

    public function test_a_delete_for_a_product_the_customer_never_saved_changes_nothing(): void
    {
        $product = $this->product();
        $owner = User::factory()->create();

        Wishlist::query()->create(['user_id' => $owner->id, 'product_id' => $product->id]);

        $this->signIn();

        $this->delete(route('account.wishlist.destroy', $product->id))->assertRedirect();

        $this->assertSame(1, Wishlist::query()->count());
    }

    public function test_the_wishlist_lists_only_the_signed_in_customers_saves(): void
    {
        $mine = $this->product(['name' => 'Mine - Crimson Roses', 'slug' => 'mine-crimson-roses']);
        $theirs = $this->product(['name' => 'Theirs - White Lilies', 'slug' => 'theirs-white-lilies']);

        $owner = User::factory()->create();
        Wishlist::query()->create(['user_id' => $owner->id, 'product_id' => $theirs->id]);

        $customer = $this->signIn();
        Wishlist::query()->create(['user_id' => $customer->id, 'product_id' => $mine->id]);

        $this->get(route('account.wishlist'))
            ->assertOk()
            ->assertSee('Mine - Crimson Roses')
            ->assertDontSee('Theirs - White Lilies');
    }

    /**
     * A save is filed against the authenticated user, never against a posted
     * id - so an extra `user_id` field cannot plant a row in someone else's
     * wishlist.
     */
    public function test_a_posted_user_id_cannot_save_into_someone_elses_wishlist(): void
    {
        $product = $this->product();
        $owner = User::factory()->create();
        $attacker = $this->signIn();

        $this->post(route('account.wishlist.store'), [
            'product_id' => $product->id,
            'user_id' => $owner->id,
        ])->assertRedirect();

        $this->assertSame(1, Wishlist::query()->where('user_id', $attacker->id)->count());
        $this->assertSame(0, Wishlist::query()->where('user_id', $owner->id)->count());
    }

    public function test_the_wishlist_routes_turn_a_guest_away(): void
    {
        $product = $this->product();

        $this->get(route('account.wishlist'))->assertRedirect(route('login'));
        $this->post(route('account.wishlist.store'), ['product_id' => $product->id])
            ->assertRedirect(route('login'));
        $this->delete(route('account.wishlist.destroy', $product->id))->assertRedirect(route('login'));

        $this->assertSame(0, Wishlist::query()->count());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function product(array $attributes = []): Product
    {
        return Product::factory()->create($attributes);
    }
}

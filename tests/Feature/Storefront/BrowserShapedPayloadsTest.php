<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Cart\Models\Wishlist;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Models\Address;
use Florex\Delivery\Models\ServicePincode;

/**
 * Every write driven with the types a browser actually sends.
 *
 * A browser posts **strings**, for everything. A hand-written test payload
 * does not: `['quantity' => 3]` is an int that no customer can produce, and
 * `['is_default' => true]` is a boolean that no checkbox can produce. So a
 * test that constructs its own payload also constructs its own types, and is
 * blind to anything that only breaks on a string.
 *
 * That is not hypothetical. Phase 4 hit it on a money field: the `integer`
 * validation rule **accepts** the numeric string `"7500"` without converting
 * it, so validation passed and `MoneyCast` then threw on the string - every
 * delivery charge entered through the real form was a 500, and the test that
 * covered it passed `7500` as an int.
 *
 * The storefront has no money input, so it has no equivalent of that
 * particular 500. What it does have is one accessor that passes validated
 * input through uncast -
 * `AddressRequest::addressAttributes()` intersects rather than casting - so
 * the types the model receives are whatever the form sent, and the protection
 * is the model's own cast rather than the request's.
 *
 * These tests therefore send strings everywhere and assert on the **stored
 * type**, not just the stored value: `assertSame(true, ...)` rather than
 * `assertTrue(...)`, because `"1"` and `1` are both truthy and only one of
 * them is a boolean.
 *
 * All seven pass, so nothing here is live. What the break-it pass showed is
 * where the protection actually sits, and it is worth stating because the
 * answer differs from Phase 4's case:
 *
 * - removing `Address`'s `is_default => 'boolean'` cast reddens the two
 *   checkbox tests - the request hands the string straight through, so the
 *   model's cast is the only thing making it a boolean;
 * - removing the `(int)` from `AddToCartRequest::quantity()` reddens two
 *   others;
 * - removing it from `UpdateCartItemRequest::quantity()` produces a **500**:
 *   the accessor declares `: int` and the file declares `strict_types=1`, so
 *   a string that passed the `integer` rule fails at the boundary with
 *   "Return value must be of type int, string returned".
 *
 * That last one is the shape to prefer. Phase 4's money field broke *deep* -
 * validation passed and the cast threw inside the model, which reads as a
 * mysterious 500 - whereas a declared return type on the accessor fails at
 * the edge, naming the request and the field. **Declare the type at the
 * boundary accessor, not only at the persistence cast.**
 */
class BrowserShapedPayloadsTest extends StorefrontTestCase
{
    /**
     * Saved addresses must use a PIN FLOREX delivers to.
     */
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['422001', '012345'] as $pincode) {
            ServicePincode::factory()->create(['pincode' => $pincode]);
        }
    }

    /**
     * A checked checkbox sends the string `"1"`. `addressAttributes()` hands
     * that straight to the Action, so the boolean the database ends up with
     * comes from `Address`'s own cast. If that cast is removed, this is the
     * test that notices.
     */
    public function test_a_checked_checkbox_string_is_stored_as_a_real_boolean(): void
    {
        $this->signIn();

        $this->post(route('account.addresses.store'), [
            ...$this->addressPayload(),
            // Exactly what the browser sends for `<input type="checkbox" value="1">`.
            'is_default' => '1',
        ])->assertRedirect(route('account.addresses'));

        $stored = Address::query()->firstOrFail();

        $this->assertSame(true, $stored->is_default);
    }

    public function test_an_absent_checkbox_is_stored_as_a_real_boolean_too(): void
    {
        $customer = $this->signIn();

        // First address: the Action makes it the default whatever the form said.
        Address::query()->create([...$this->addressPayload(), 'user_id' => $customer->id, 'is_default' => true]);

        // Second, with the box unticked - so the field is absent entirely.
        $this->post(route('account.addresses.store'), $this->addressPayload(['label' => 'Office']))
            ->assertRedirect(route('account.addresses'));

        $office = Address::query()->where('label', 'Office')->firstOrFail();

        $this->assertSame(false, $office->is_default);
    }

    /**
     * `pincode` is `digits:6`, which passes for both `'422001'` and `422001`.
     * The column is a string, so the string form is the one that must round
     * trip without a leading zero being eaten.
     */
    public function test_a_pincode_with_a_leading_zero_survives_as_a_string(): void
    {
        $this->signIn();

        // Not a Nashik PIN, but a saved address need not be serviceable - and
        // an integer cast anywhere in the path would turn this into 12345.
        $this->post(route('account.addresses.store'), $this->addressPayload(['pincode' => '012345']))
            ->assertRedirect(route('account.addresses'));

        $this->assertSame('012345', Address::query()->firstOrFail()->pincode);
    }

    public function test_a_string_quantity_and_variant_id_add_to_the_cart_as_integers(): void
    {
        $variant = ProductVariant::factory()->for(Product::factory())->create();

        $this->post(route('cart.store'), [
            'variant_id' => (string) $variant->id,
            'quantity' => '3',
        ])->assertRedirect(route('cart'));

        $item = CartItem::query()->firstOrFail();

        $this->assertSame(3, $item->quantity);
        $this->assertSame($variant->id, $item->product_variant_id);
    }

    public function test_a_string_quantity_updates_a_cart_line_as_an_integer(): void
    {
        $item = $this->myCartLine();

        $this->withSession(['florex.cart_token' => 'my-token'])
            ->patch(route('cart.update', $item->id), ['quantity' => '7'])
            ->assertRedirect(route('cart'));

        $this->assertSame(7, $item->fresh()->quantity);
    }

    public function test_a_string_product_id_saves_to_the_wishlist_as_an_integer(): void
    {
        $customer = $this->signIn();
        $product = Product::factory()->create();

        $this->post(route('account.wishlist.store'), ['product_id' => (string) $product->id])
            ->assertRedirect();

        $saved = Wishlist::query()->firstOrFail();

        $this->assertSame($product->id, $saved->product_id);
        $this->assertSame($customer->id, $saved->user_id);
    }

    /**
     * The quantity bump path takes a different route through the Action -
     * `$existing->quantity + $quantity` - so a string arriving there would
     * concatenate rather than add if anything stopped casting.
     */
    public function test_adding_the_same_variant_twice_with_string_quantities_adds_rather_than_concatenates(): void
    {
        $variant = ProductVariant::factory()->for(Product::factory())->create();

        foreach (['2', '3'] as $quantity) {
            $this->withSession(['florex.cart_token' => 'my-token'])
                ->post(route('cart.store'), [
                    'variant_id' => (string) $variant->id,
                    'quantity' => $quantity,
                ])->assertRedirect(route('cart'));
        }

        $this->assertSame(1, CartItem::query()->count(), 'The same variant should be one line.');
        // 5, not "23".
        $this->assertSame(5, CartItem::query()->firstOrFail()->quantity);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function addressPayload(array $overrides = []): array
    {
        return [
            'label' => 'Home',
            'recipient_name' => 'Asha Kulkarni',
            'recipient_phone' => '9822001100',
            'pincode' => '422001',
            'area' => 'College Road',
            'full_address' => '12 Rose Villa, College Road, Nashik',
            'city' => 'Nashik',
            'district' => 'Nashik',
            'state' => 'Maharashtra',
            ...$overrides,
        ];
    }

    private function myCartLine(): CartItem
    {
        $cart = Cart::factory()->guest()->create(['session_token' => 'my-token']);

        return CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_variant_id' => ProductVariant::factory()->for(Product::factory())->create(),
            'quantity' => 2,
            'unit_price_paise' => 79500,
        ]);
    }
}

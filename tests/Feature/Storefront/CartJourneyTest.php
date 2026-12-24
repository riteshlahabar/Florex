<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Cart\Models\CartItem;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Tests\Feature\Storefront\Concerns\SubmitsRenderedForms;

/**
 * Can a customer actually buy a flower?
 *
 * Every other write test in this suite calls `$this->post(route('cart.store'),
 * [...])`. That is the right way to test validation and scoping, and it is
 * blind by construction to the defect that shipped: the routes worked, the
 * Actions worked, and **no page had a form pointing at them**, so the cart was
 * permanently empty and `/checkout` always redirected away. The test *was* the
 * missing form.
 *
 * So nothing here is hand-posted. Each step reads the page, finds the form the
 * customer would use, and submits the fields that form actually contains -
 * including its hidden inputs and its pre-selected radio. A form that
 * disappears, loses its variant input, or points at the wrong route fails here
 * rather than passing because the test knew the payload anyway.
 *
 * `EveryWriteRouteIsReachableTest` is the static half: it proves a form exists
 * for every write route. This is the behavioural half: it proves the form
 * works.
 */
class CartJourneyTest extends StorefrontTestCase
{
    use SubmitsRenderedForms;

    protected function setUp(): void
    {
        parent::setUp();

        // The seeders already ship active delivery slots and serviceable
        // Nashik PIN codes, which checkout needs for rules 1 and 2. Creating
        // them again collides on the unique pincode.
        $this->seedStorefront();
        $this->signIn();
    }

    public function test_a_customer_can_add_a_flower_to_the_cart_from_the_product_page(): void
    {
        $product = $this->sellableProduct();

        $page = $this->get(route('product', $product->slug))->assertOk();

        $this->submitForm($page, route('cart.store'))
            ->assertRedirect(route('cart'));

        $this->get(route('cart'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertDontSee('Your cart is empty');

        $this->assertSame(1, CartItem::query()->count());
    }

    /**
     * The header badge counts units in the cart, and a first visit creates no
     * cart row just to say 0.
     */
    public function test_the_header_badge_counts_what_is_in_the_cart(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('<span class="count">0</span>', false);
        $this->assertDatabaseCount('carts', 0);

        $product = $this->sellableProduct();
        $page = $this->get(route('product', $product->slug))->assertOk();
        $this->submitForm($page, route('cart.store'), ['quantity' => '3']);

        $this->get(route('home'))->assertOk()->assertSee('<span class="count">3</span>', false);
    }

    /**
     * The quantity the form carries is the quantity that lands in the cart -
     * a form whose input is ignored would still pass a hand-posted test.
     */
    public function test_the_quantity_on_the_form_is_the_quantity_added(): void
    {
        $product = $this->sellableProduct();

        $page = $this->get(route('product', $product->slug))->assertOk();

        $this->submitForm($page, route('cart.store'), ['quantity' => '3'])
            ->assertRedirect(route('cart'));

        $this->assertSame(3, CartItem::query()->firstOrFail()->quantity);
    }

    /**
     * The pre-selected variant has to be the one whose price the page quoted.
     * The form is submitted exactly as rendered - no variant is chosen by the
     * test - so this proves the default selection, not just that the field
     * exists.
     */
    public function test_submitting_the_form_unchanged_adds_the_variant_whose_price_was_quoted(): void
    {
        $product = Product::factory()->create(['name' => 'Zz-Journey-Roses', 'slug' => 'zz-journey-roses']);

        // The admin's default is the dearer one, so "cheapest" and "default"
        // disagree and the assertion can tell them apart.
        ProductVariant::factory()->for($product)->create([
            'name' => 'Small',
            'price_paise' => 49500,
            'is_default' => false,
        ]);
        $default = ProductVariant::factory()->for($product)->create([
            'name' => 'Large',
            'price_paise' => 129500,
            'is_default' => true,
        ]);

        $page = $this->get(route('product', $product->slug))->assertOk();

        $this->submitForm($page, route('cart.store'))->assertRedirect(route('cart'));

        $this->assertSame(
            $default->id,
            CartItem::query()->firstOrFail()->product_variant_id,
            'The form pre-selected a different variant from the one the page priced.'
        );
    }

    public function test_a_customer_can_change_a_quantity_from_the_cart_page(): void
    {
        $product = $this->sellableProduct();

        $added = $this->get(route('product', $product->slug))->assertOk();
        $this->submitForm($added, route('cart.store'));

        $item = CartItem::query()->firstOrFail();

        $cart = $this->get(route('cart'))->assertOk();

        $this->submitForm($cart, route('cart.update', $item->id), ['quantity' => '5'], verb: 'PATCH')
            ->assertRedirect(route('cart'));

        $this->assertSame(5, $item->fresh()->quantity);
    }

    public function test_a_customer_can_remove_a_line_from_the_cart_page(): void
    {
        $product = $this->sellableProduct();

        $added = $this->get(route('product', $product->slug))->assertOk();
        $this->submitForm($added, route('cart.store'));

        $item = CartItem::query()->firstOrFail();

        $cart = $this->get(route('cart'))->assertOk();

        $this->submitForm($cart, route('cart.destroy', $item->id), verb: 'DELETE')
            ->assertRedirect(route('cart'));

        $this->assertNull(CartItem::query()->find($item->id));
    }

    /**
     * The whole point of a cart: having filled one, checkout must now render
     * rather than redirect away. This is the assertion that was impossible
     * before, because no form could put anything in the cart.
     */
    public function test_a_filled_cart_reaches_checkout(): void
    {
        $product = $this->sellableProduct();

        $this->get(route('cart'))->assertOk()->assertSee('Your cart is empty');
        $this->get(route('checkout'))->assertRedirect(route('cart'));

        $page = $this->get(route('product', $product->slug))->assertOk();
        $this->submitForm($page, route('cart.store'));

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('Checkout')
            ->assertSee($product->name);
    }

    public function test_a_signed_in_customer_can_save_a_flower_to_their_wishlist_from_the_product_page(): void
    {
        $this->signIn();
        $product = $this->sellableProduct();

        $page = $this->get(route('product', $product->slug))->assertOk();

        $this->submitForm($page, route('account.wishlist.store'))->assertRedirect();

        $this->get(route('account.wishlist'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertDontSee('Your wishlist is empty');
    }

    /**
     * A guest is offered sign-in rather than a form that would bounce them
     * through auth and lose the intent.
     */
    public function test_a_guest_is_offered_sign_in_instead_of_a_wishlist_form(): void
    {
        auth()->logout();
        $product = $this->sellableProduct();

        $page = $this->get(route('product', $product->slug))->assertOk();

        $this->assertNull(
            $this->findForm($page, route('account.wishlist.store')),
            'A guest was shown a wishlist form that would bounce them through sign-in.'
        );

        $page->assertSee(route('login'), false);
    }

    /**
     * No active variant means no price and nothing to add, so no form at all -
     * rather than a button that posts an id the Action will refuse.
     */
    public function test_a_product_with_no_active_variant_offers_no_add_to_cart_form(): void
    {
        $product = Product::factory()->create(['slug' => 'zz-no-variants']);
        ProductVariant::factory()->for($product)->create(['is_active' => false]);

        $page = $this->get(route('product', $product->slug))->assertOk();

        $this->assertNull($this->findForm($page, route('cart.store')));
        $page->assertSee('Currently unavailable');
    }

    /**
     * A seeded product that can actually be bought.
     */
    private function sellableProduct(): Product
    {
        return Product::query()
            ->where('is_active', true)
            ->whereHas('variants', fn ($query) => $query->where('is_active', true))
            ->firstOrFail();
    }
}

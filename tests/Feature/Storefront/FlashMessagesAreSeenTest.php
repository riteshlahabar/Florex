<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Models\Address;
use Florex\Delivery\Models\ServicePincode;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;

/**
 * Every confirmation a write flashes has to reach the page the customer
 * actually lands on.
 *
 * A flash message is output only a human reads, which makes it unguarded by
 * construction: the write succeeds, the database is correct, the redirect is
 * correct, and the suite is green whether or not the customer is ever told.
 * So each test here follows the redirect and asserts the words on the
 * rendered page - `assertSessionHas('status')` alone would pass against a
 * page that renders nothing, which is exactly what shipped.
 *
 * What shipped: `CartController` and `WishlistController` flashed four
 * messages into a session that no view read. Five pages each carried their
 * own copy of the status block and the cart, product and shop pages had none,
 * so "Added to your cart." and "Saved to your wishlist." were written and
 * displayed by nothing. `resources/js/storefront/toast.js` was registered and
 * never called by anything, so there was no client-side path either. The
 * block now lives in the layout, which is what makes these assertions hold
 * for pages nobody has written yet.
 */
class FlashMessagesAreSeenTest extends StorefrontTestCase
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

    public function test_adding_to_the_cart_tells_the_customer_it_worked(): void
    {
        $variant = ProductVariant::factory()->for(Product::factory())->create();

        $this->followingRedirects()
            ->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 1])
            ->assertOk()
            ->assertSee('Added to your cart.');
    }

    public function test_removing_a_cart_line_tells_the_customer_it_worked(): void
    {
        $item = $this->myCartLine();

        $this->withSession(['florex.cart_token' => 'my-token'])
            ->followingRedirects()
            ->delete(route('cart.destroy', $item->id))
            ->assertOk()
            ->assertSee('Item removed.');
    }

    /**
     * The wishlist writes redirect `back()`, so the message has to survive on
     * whatever page the customer was browsing - which is the product page far
     * more often than the wishlist itself.
     */
    public function test_saving_to_the_wishlist_tells_the_customer_from_the_product_page(): void
    {
        $this->signIn();
        $this->seedStorefront();

        $product = Product::query()->where('is_active', true)->firstOrFail();

        $this->from(route('product', $product->slug))
            ->followingRedirects()
            ->post(route('account.wishlist.store'), ['product_id' => $product->id])
            ->assertOk()
            ->assertSee('Saved to your wishlist.');
    }

    public function test_removing_from_the_wishlist_tells_the_customer(): void
    {
        $this->signIn();
        $product = Product::factory()->create();

        $this->from(route('account.wishlist'))
            ->followingRedirects()
            ->delete(route('account.wishlist.destroy', $product->id))
            ->assertOk()
            ->assertSee('Removed from your wishlist.');
    }

    public function test_saving_an_address_tells_the_customer(): void
    {
        $this->signIn();

        $this->followingRedirects()
            ->post(route('account.addresses.store'), $this->addressPayload())
            ->assertOk()
            ->assertSee('Address saved.');
    }

    public function test_each_address_write_announces_what_it_actually_did(): void
    {
        $customer = $this->signIn();

        /** @var Address $home */
        $home = Address::query()->create([
            ...$this->addressPayload(),
            'user_id' => $customer->id,
            'is_default' => true,
        ]);
        /** @var Address $office */
        $office = Address::query()->create([
            ...$this->addressPayload(),
            'user_id' => $customer->id,
            'label' => 'Office',
            'is_default' => false,
        ]);

        // Four writes, four different messages. A shared "Saved." would pass
        // a test that only checked one of them.
        $this->followingRedirects()
            ->patch(route('account.addresses.update', $office->id), $this->addressPayload(['label' => 'Office']))
            ->assertOk()
            ->assertSee('Address updated.');

        $this->followingRedirects()
            ->patch(route('account.addresses.default', $office->id))
            ->assertOk()
            ->assertSee('Default delivery address updated.');

        $this->followingRedirects()
            ->delete(route('account.addresses.destroy', $home->id))
            ->assertOk()
            ->assertSee('Address removed.');
    }

    public function test_updating_the_profile_tells_the_customer(): void
    {
        $this->signIn();

        $this->followingRedirects()
            ->patch(route('account.profile.update'), ['name' => 'Asha Kulkarni', 'email' => 'asha@example.com'])
            ->assertOk()
            ->assertSee('Your profile has been updated.');
    }

    public function test_sending_an_enquiry_tells_the_customer(): void
    {
        $this->setSettings([
            'contact.topics' => (string) json_encode(['Order support']),
        ]);

        $this->followingRedirects()
            ->post(route('contact.store'), [
                'name' => 'Asha Kulkarni',
                'contact' => '9822001100',
                'topic' => 'Order support',
                'message' => 'Please tell me when my bouquet will arrive.',
            ])
            ->assertOk()
            ->assertSee('Thank you - your enquiry has been sent to the FLOREX team.');
    }

    /**
     * Cancelling says it was cancelled, and the page agrees.
     *
     * The message and the rendered status are two separate reads of the same
     * change, which is the pairing that catches a message announcing the
     * opposite of what happened.
     */
    public function test_cancelling_an_order_announces_the_cancellation_the_page_shows(): void
    {
        $this->setSettings([
            'orders.cancellation_cutoff_hours' => '24',
            'orders.status_label.cancelled' => 'SENTINEL-cancelled-label',
        ]);

        $customer = $this->signIn();
        $order = Order::factory()->awaitingConfirmation()->create(['user_id' => $customer->id]);

        $this->followingRedirects()
            ->post(route('account.orders.cancel', $order->order_number))
            ->assertOk()
            ->assertSee('Your order has been cancelled.')
            ->assertSee('SENTINEL-cancelled-label');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    /**
     * A write that fails must not flash a success. The cancel route is the
     * one with a refusal branch: an order past its cutoff comes back with a
     * field error instead.
     */
    public function test_a_refused_cancellation_does_not_announce_success(): void
    {
        $this->setSettings(['orders.cancellation_cutoff_hours' => '24']);

        $customer = $this->signIn();
        // Delivered orders are not cancellable at all.
        $order = Order::factory()->delivered()->create(['user_id' => $customer->id]);

        $this->from(route('account.orders.show', $order->order_number))
            ->followingRedirects()
            ->post(route('account.orders.cancel', $order->order_number))
            ->assertOk()
            ->assertDontSee('Your order has been cancelled.');

        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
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

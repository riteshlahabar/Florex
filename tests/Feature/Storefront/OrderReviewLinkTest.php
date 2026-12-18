<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Catalog\Actions\SubmitReviewAction;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Models\User;
use Florex\Orders\Models\Order;

/**
 * Order details: a delivered order's items invite a review ("Write a review",
 * linking to the product page form) or show "Reviewed". Any other order shows
 * neither - a customer reviews flowers they have received.
 */
class OrderReviewLinkTest extends StorefrontTestCase
{
    private Product $product;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = Product::factory()->create(['slug' => 'white-lily-bunch', 'is_active' => true]);
        $this->variant = ProductVariant::factory()->create(['product_id' => $this->product->id]);
    }

    public function test_a_delivered_order_links_each_item_to_its_review_form(): void
    {
        $customer = $this->signIn();
        $order = $this->orderWithItem(Order::factory()->delivered(), $customer);

        $this->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee(route('product', 'white-lily-bunch').'#write-review', false)
            ->assertSee('Write a review');
    }

    public function test_an_item_already_reviewed_shows_reviewed(): void
    {
        $customer = $this->signIn();
        $order = $this->orderWithItem(Order::factory()->delivered(), $customer);
        app(SubmitReviewAction::class)->handle($this->product, $customer, 5);

        $this->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Reviewed')
            ->assertDontSee('#write-review', false);
    }

    public function test_an_order_not_yet_delivered_offers_no_review(): void
    {
        $customer = $this->signIn();
        $order = $this->orderWithItem(Order::factory()->awaitingConfirmation(), $customer);

        $this->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertDontSee('#write-review', false)
            ->assertDontSee('Write a review');
    }

    private function orderWithItem(mixed $factory, User $customer): Order
    {
        $order = $factory->create(['user_id' => $customer->id]);

        $order->items()->create([
            'product_variant_id' => $this->variant->id,
            'product_name' => $this->product->name,
            'variant_name' => $this->variant->name,
            'sku' => $this->variant->sku,
            'quantity' => 1,
            'unit_price_paise' => $this->variant->price_paise->paise,
            'line_total_paise' => $this->variant->price_paise->paise,
        ]);

        return $order;
    }
}

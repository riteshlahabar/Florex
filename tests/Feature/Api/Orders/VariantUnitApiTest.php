<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Orders;

use Florex\Catalog\Enums\VariantUnit;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;

/**
 * The API contract for the variant unit: `unit` (key), `unit_label` and
 * `unit_label_plural` on product variants, cards, cart lines, quote items and order lines.
 * An order line keeps the unit it was placed with.
 */
class VariantUnitApiTest extends OrderTestCase
{
    public function test_product_variants_and_cards_carry_the_unit(): void
    {
        $product = Product::factory()->create(['slug' => 'rose-bundle']);
        ProductVariant::factory()->for($product)->create(['unit' => 'bundle']);
        ProductVariant::factory()->for($product)->create(['sku' => 'FLO-LOOSE-001', 'unit' => 'kg', 'is_default' => false, 'sort_order' => 1]);

        $this->getJson($this->url('products/rose-bundle'))
            ->assertOk()
            ->assertJsonPath('data.product.unit', 'bundle')
            ->assertJsonPath('data.product.variants.0.unit', 'bundle')
            ->assertJsonPath('data.product.variants.0.unit_label', 'bundle')
            ->assertJsonPath('data.product.variants.0.unit_label_plural', 'bundles')
            ->assertJsonPath('data.product.variants.1.unit', 'kg')
            ->assertJsonPath('data.product.variants.1.unit_label_plural', 'kg');

        $this->getJson($this->url('products'))
            ->assertOk()
            ->assertJsonPath('data.0.unit', 'bundle')
            ->assertJsonPath('data.0.unit_label', 'bundle')
            ->assertJsonPath('data.0.unit_label_plural', 'bundles');
    }

    public function test_cart_lines_carry_the_unit_of_their_variant(): void
    {
        [, $token, $variant] = $this->customerWithCart(quantity: 2);
        $variant->update(['unit' => 'dozen']);

        $this->asCustomer($token, 'GET', 'cart')
            ->assertOk()
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.items.0.variant.unit', 'dozen')
            ->assertJsonPath('data.items.0.variant.unit_label', 'dozen')
            ->assertJsonPath('data.items.0.variant.unit_label_plural', 'dozens');
    }

    public function test_quote_items_carry_the_unit_of_their_variant(): void
    {
        [, $token, $variant] = $this->customerWithCart(quantity: 2);
        $variant->update(['unit' => 'bunch']);

        $this->asCustomer($token, 'POST', 'orders/quote', $this->quotePayload())
            ->assertOk()
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.items.0.unit', 'bunch')
            ->assertJsonPath('data.items.0.unit_label', 'bunch')
            ->assertJsonPath('data.items.0.unit_label_plural', 'bunches');
    }

    public function test_an_order_line_keeps_the_unit_it_was_placed_with(): void
    {
        [, $token, $variant] = $this->customerWithCart(quantity: 2);
        $variant->update(['unit' => 'bunch']);

        $order = $this->placedAndPaidOrder($token, 79500 * 2 + 5000);

        // A later edit to the variant does not rewrite the order.
        $variant->update(['unit' => 'kg']);

        $this->assertSame(VariantUnit::Bunch, $order->items()->firstOrFail()->unit);
        $this->asCustomer($token, 'GET', "orders/{$order->order_number}")
            ->assertOk()
            ->assertJsonPath('data.items.0.unit', 'bunch')
            ->assertJsonPath('data.items.0.unit_label', 'bunch')
            ->assertJsonPath('data.items.0.unit_label_plural', 'bunches');
    }
}

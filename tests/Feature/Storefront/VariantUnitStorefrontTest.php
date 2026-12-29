<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Catalog\Enums\VariantUnit;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;

/**
 * A variant price is for one unit, so the shop says so: "₹500 / bundle", and a
 * cart line counts "2 bundles".
 */
class VariantUnitStorefrontTest extends CheckoutTestCase
{
    public function test_the_product_page_headline_tiles_and_swap_templates_show_the_unit(): void
    {
        $this->signIn();
        $product = Product::factory()->create(['is_active' => true]);
        $bundle = ProductVariant::factory()->for($product)->create(['unit' => 'bundle', 'price_paise' => 50000, 'sort_order' => 1]);
        $kg = ProductVariant::factory()->for($product)->create(['sku' => 'FLO-LOOSE-001', 'unit' => 'kg', 'price_paise' => 35000, 'is_default' => false, 'sort_order' => 2]);

        $html = (string) $this->get(route('product', $product->slug))->assertOk()->getContent();

        $headline = $this->between($html, 'data-variant-price>', '</div>');
        $this->assertMatchesRegularExpression('#₹500</strong>\s*<span class="price-unit">/ bundle</span>#', $headline);
        $this->assertMatchesRegularExpression('#data-price-for="'.$kg->id.'">.*?₹350</strong>\s*<span class="price-unit">/ kg</span>#s', $html);
        $this->assertMatchesRegularExpression('#data-price-for="'.$bundle->id.'">.*?<span class="price-unit">/ bundle</span>#s', $html);
        $this->assertStringContainsString('₹350 <small class="price-unit">/ kg</small>', $html);
    }

    public function test_a_product_card_shows_the_unit(): void
    {
        $this->signIn();
        $product = Product::factory()->create(['is_active' => true]);
        ProductVariant::factory()->for($product)->create(['unit' => 'dozen', 'price_paise' => 50000]);

        $this->get(route('shop'))
            ->assertOk()
            ->assertSee('<span class="price-unit">/ dozen</span>', false);
    }

    public function test_cart_and_checkout_lines_count_in_the_unit(): void
    {
        $cart = $this->signedInCartWith(quantity: 2, pricePaise: 50000);
        $cart->items()->firstOrFail()->variant->update(['unit' => VariantUnit::Bundle, 'price_paise' => 50000]);

        $this->get(route('cart'))
            ->assertOk()
            ->assertSee('₹500 <span class="price-unit">/ bundle</span>', false)
            ->assertSee('<span class="cart-line-qty">2 bundles</span>', false);

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('2 bundles &times; ₹500 <span class="price-unit">/ bundle</span>', false);
    }

    public function test_one_of_a_unit_is_singular_and_kg_has_no_plural(): void
    {
        $this->assertSame('1 bundle', VariantUnit::Bundle->quantity(1));
        $this->assertSame('3 kg', VariantUnit::Kg->quantity(3));
        $this->assertSame('2 bunches', VariantUnit::Bunch->quantity(2));
    }

    private function between(string $html, string $from, string $to): string
    {
        $start = strpos($html, $from);
        $this->assertNotFalse($start);

        return substr($html, $start, (int) strpos($html, $to, $start) - $start);
    }
}

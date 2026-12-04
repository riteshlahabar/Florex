<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Cart;

use Florex\Cart\Http\Support\CartResolver;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Tests\Feature\Api\ApiTestCase;

/**
 * Shared fixture for the cart tests.
 *
 * The cart suite is split by subject - the endpoints themselves, who owns which
 * cart, and the coupon - and they all need the same handful of rows, so the
 * setup lives here rather than being copied three times.
 */
abstract class CartTestCase extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->setSettings([
            'delivery.default_charge_paise' => '5000',
            'delivery.min_lead_days' => '1',
            'delivery.max_advance_days' => '30',
        ]);
    }

    /**
     * A product with one active variant at the given price.
     */
    protected function variant(int $pricePaise = 79500): ProductVariant
    {
        $product = Product::factory()->create();

        return ProductVariant::factory()->for($product)->create(['price_paise' => $pricePaise]);
    }

    /**
     * Adds a line as a guest and returns the issued cart token.
     */
    protected function guestCartWith(ProductVariant $variant, int $quantity = 1): string
    {
        return (string) $this->postJson($this->url('cart/items'), [
            'variant_id' => $variant->id,
            'quantity' => $quantity,
        ])->assertCreated()->json('meta.cart_token');
    }

    /**
     * The id of the first line in the cart that token names.
     */
    protected function firstItemId(string $token): int
    {
        return (int) $this->withHeader(CartResolver::HEADER, $token)
            ->getJson($this->url('cart'))
            ->json('data.items.0.id');
    }

    /**
     * @param  array<string, string>  $values
     */
    protected function setSettings(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'group' => 'test']);
        }

        app(SettingsRepository::class)->forget();
    }
}

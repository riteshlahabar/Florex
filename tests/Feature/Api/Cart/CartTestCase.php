<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Cart;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Customers\Models\User;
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
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setSettings([
            'delivery.default_charge_paise' => '5000',
            'delivery.min_lead_days' => '1',
            'delivery.max_advance_days' => '30',
        ]);

        // The cart is for approved customers, so every call here is signed in.
        [$this->customer, $token] = $this->customerWithToken();
        $this->withToken($token);
    }

    /**
     * A product with one active variant at the given price.
     */
    protected function variant(int $pricePaise = 79500): ProductVariant
    {
        $product = Product::factory()->create();

        return ProductVariant::factory()->for($product)->create(['price_paise' => $pricePaise]);
    }

    protected function addToCart(ProductVariant $variant, int $quantity = 1): void
    {
        $this->postJson($this->url('cart/items'), [
            'variant_id' => $variant->id,
            'quantity' => $quantity,
        ])->assertCreated();
    }

    /**
     * The id of the first line in the signed-in customer's cart.
     */
    protected function firstItemId(): int
    {
        return (int) $this->getJson($this->url('cart'))->json('data.items.0.id');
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

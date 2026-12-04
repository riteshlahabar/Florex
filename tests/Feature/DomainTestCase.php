<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Catalog\Models\ProductVariant;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\ServicePincode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Shared scaffolding for the domain rule tests: the settings rows the delivery
 * window reads, and builders for the handful of records every order needs.
 *
 * The seeders are deliberately not run here - each test states the exact rules
 * it is testing, so a changed seed value can never quietly change what a test
 * proves.
 */
abstract class DomainTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setSettings([
            'delivery.min_lead_days' => '1',
            'delivery.max_advance_days' => '30',
            'delivery.default_charge_paise' => '5000',
            'orders.cancellation_cutoff_hours' => '24',
        ]);

        // PlaceOrderAction allocates from this counter row; the sequence
        // migration seeds it in a real install.
        if (DB::table('order_number_sequence')->count() === 0) {
            DB::table('order_number_sequence')->insert(['next_value' => 10001]);
        }
    }

    /**
     * Switch to a cache store that really serializes, with Laravel's hardened
     * `serializable_classes => false` in force - which is what production runs.
     *
     * The test suite's default `array` store holds values by reference and
     * never serializes, so it cannot see a cached value that fails to come back
     * out. That is exactly how a repository caching Eloquent models shipped
     * green: 200 on a cold cache, 500 on the second request.
     *
     * Any new cached repository read must be exercised through this.
     */
    protected function withSerializingCache(): void
    {
        config([
            'cache.default' => 'database',
            'cache.serializable_classes' => false,
        ]);

        $this->app->forgetInstance('cache');
        $this->app->forgetInstance('cache.store');
        Cache::clearResolvedInstances();
    }

    /**
     * Drop whatever the cache driver is holding, so the next read is a miss.
     */
    protected function forgetCached(string $key): void
    {
        Cache::forget($key);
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

    protected function serviceablePincode(string $pincode = '422001', ?int $chargePaise = 5000): ServicePincode
    {
        return ServicePincode::factory()->create([
            'pincode' => $pincode,
            'delivery_charge_paise' => $chargePaise,
        ]);
    }

    protected function slot(int $capacity = 10): DeliverySlot
    {
        return DeliverySlot::factory()->withCapacity($capacity)->create();
    }

    /**
     * The first date the delivery window allows, given min_lead_days of 1.
     */
    protected function bookableDate(int $daysAhead = 3): CarbonImmutable
    {
        return Dates::today()->addDays($daysAhead);
    }

    /**
     * A cart holding one line of the given variant.
     */
    protected function cartWith(ProductVariant $variant, int $quantity = 1, ?int $userId = null): Cart
    {
        $cart = $userId === null
            ? Cart::factory()->create()
            : Cart::factory()->create(['user_id' => $userId]);

        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
            'unit_price_paise' => $variant->price_paise->paise,
        ]);

        return $cart->load('items');
    }
}

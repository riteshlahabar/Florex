<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Orders;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Customers\Models\User;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\ServicePincode;
use Florex\Orders\Actions\MarkOrderPaidAction;
use Florex\Orders\Models\Order;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Api\ApiTestCase;
use Tests\Support\FakeRazorpay;

/**
 * Shared fixture for the order tests: a serviceable PIN, a slot with capacity,
 * the delivery-window settings and the order-number sequence row.
 *
 * Deliberately explicit rather than seeded, so a changed seed value can never
 * quietly change what these tests prove.
 */
abstract class OrderTestCase extends ApiTestCase
{
    protected const PINCODE = '422001';

    protected ServicePincode $pincode;

    protected DeliverySlot $slot;

    protected FakeRazorpay $razorpay;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setSettings([
            'delivery.min_lead_days' => '1',
            'delivery.max_advance_days' => '30',
            'delivery.default_charge_paise' => '5000',
            'orders.cancellation_cutoff_hours' => '24',
        ]);

        $this->razorpay = FakeRazorpay::install();

        $this->pincode = ServicePincode::factory()->create([
            'pincode' => self::PINCODE,
            'delivery_charge_paise' => 5000,
        ]);

        $this->slot = DeliverySlot::factory()->withCapacity(5)->create();

        // PlaceOrderAction allocates from this counter; the sequence migration
        // seeds it in a real install.
        if (DB::table('order_number_sequence')->count() === 0) {
            DB::table('order_number_sequence')->insert(['next_value' => 10001]);
        }
    }

    /**
     * A customer, their bearer token, and a cart holding one line.
     *
     * The line is added through the API rather than the factory, so the cart
     * the order endpoints resolve is the one that actually has the item in it.
     *
     * @return array{0: User, 1: string, 2: ProductVariant}
     */
    protected function customerWithCart(int $pricePaise = 79500, int $quantity = 1): array
    {
        [$user, $token] = $this->customerWithToken();
        $variant = $this->variant($pricePaise);

        $this->asCustomer($token, 'POST', 'cart/items', [
            'variant_id' => $variant->id,
            'quantity' => $quantity,
        ])->assertCreated();

        return [$user, $token, $variant];
    }

    protected function variant(int $pricePaise = 79500): ProductVariant
    {
        $product = Product::factory()->create();

        return ProductVariant::factory()->for($product)->create(['price_paise' => $pricePaise]);
    }

    /**
     * A date the delivery window allows.
     */
    protected function bookableDate(int $daysAhead = 5): CarbonImmutable
    {
        return Dates::today()->addDays($daysAhead);
    }

    /**
     * The order payload, with the quote's total already in it.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function orderPayload(int $expectedTotalPaise, array $overrides = []): array
    {
        return [
            'pincode' => self::PINCODE,
            'delivery_date' => $this->bookableDate()->format(Dates::DATE),
            'delivery_slot_id' => $this->slot->id,
            'recipient_name' => 'Asha Kulkarni',
            'recipient_phone' => '9822001100',
            'area' => 'College Road',
            'landmark' => 'Near the clock tower',
            'full_address' => '12 Rose Villa, College Road, Nashik',
            'special_instructions' => 'Please ring the bell twice.',
            'expected_total_paise' => $expectedTotalPaise,
            ...$overrides,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function quotePayload(array $overrides = []): array
    {
        return [
            'pincode' => self::PINCODE,
            'delivery_date' => $this->bookableDate()->format(Dates::DATE),
            'delivery_slot_id' => $this->slot->id,
            ...$overrides,
        ];
    }

    /**
     * Places an order and moves it to awaiting_confirmation, which is where a
     * customer may still cancel it.
     */
    protected function placedAndPaidOrder(string $token, int $expectedTotalPaise): Order
    {
        $orderNumber = (string) $this->asCustomer($token, 'POST', 'orders', $this->orderPayload($expectedTotalPaise))
            ->assertCreated()
            ->json('data.order_number');

        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();

        return app(MarkOrderPaidAction::class)->handle($order);
    }

    /**
     * Fake keys, so online payment counts as available; null switches it off.
     */
    protected function setRazorpayKeys(?string $id, ?string $secret): void
    {
        config(['services.razorpay.enabled' => true, 'services.razorpay.key_id' => $id, 'services.razorpay.key_secret' => $secret]);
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

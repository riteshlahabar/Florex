<?php

declare(strict_types=1);

namespace Florex\Orders\Database\Factories;

use App\Support\Dates;
use Florex\Customers\Models\User;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * The default state is a freshly placed order: pending_payment, unpaid. Rules 3
 * and 5 mean that is the only state placement can produce - `paid()`,
 * `awaitingConfirmation()` and `confirmed()` exist for tests that need to start
 * further along the timeline.
 *
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    private static int $sequence = 10000;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_number' => 'FX'.(++self::$sequence),
            'user_id' => User::factory(),
            'status' => OrderStatus::PendingPayment,
            'payment_status' => PaymentStatus::Pending,
            'subtotal_paise' => 79500,
            'discount_paise' => 0,
            'delivery_charge_paise' => 5000,
            'tax_paise' => 0,
            'total_paise' => 84500,
            'coupon_id' => null,
            'delivery_date' => Dates::today()->addDays(3)->format('Y-m-d'),
            'delivery_slot_id' => DeliverySlot::factory(),
            'recipient_name' => fake()->name(),
            'recipient_phone' => '9'.fake()->numerify('#########'),
            'pincode' => '422001',
            'area' => 'College Road',
            'full_address' => fake()->streetAddress(),
            'placed_at' => now(),
        ];
    }

    public function paid(): static
    {
        return $this->state([
            'status' => OrderStatus::Paid,
            'payment_status' => PaymentStatus::Paid,
        ]);
    }

    public function awaitingConfirmation(): static
    {
        return $this->state([
            'status' => OrderStatus::AwaitingConfirmation,
            'payment_status' => PaymentStatus::Paid,
        ]);
    }

    public function confirmed(): static
    {
        return $this->state([
            'status' => OrderStatus::Confirmed,
            'payment_status' => PaymentStatus::Paid,
        ]);
    }

    public function deliveredOn(string $isoDate): static
    {
        return $this->state(['delivery_date' => $isoDate]);
    }

    /**
     * A completed order. `delivered_at` is not mass assignable - only
     * AdvanceOrderStatusAction sets it - so it is forced after creation rather
     * than passed through fill(), where it would be silently dropped.
     */
    public function delivered(): static
    {
        return $this
            ->state([
                'status' => OrderStatus::Delivered,
                'payment_status' => PaymentStatus::Paid,
            ])
            ->afterCreating(
                fn (Order $order) => $order->forceFill(['delivered_at' => now()])->save()
            );
    }
}

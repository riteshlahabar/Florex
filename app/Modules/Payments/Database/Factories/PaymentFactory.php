<?php

declare(strict_types=1);

namespace Florex\Payments\Database\Factories;

use Florex\Orders\Models\Order;
use Florex\Payments\Enums\PaymentStatus;
use Florex\Payments\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * verified_at is the only proof of payment, so the default state is an
 * unverified attempt and `verified()` is what makes it a real payment.
 *
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'razorpay_order_id' => 'order_'.fake()->unique()->bothify('??????????????'),
            'razorpay_payment_id' => null,
            'amount_paise' => 79500,
            'status' => PaymentStatus::Created,
            'verified_at' => null,
        ];
    }

    public function verified(): static
    {
        return $this->state([
            'razorpay_payment_id' => 'pay_'.fake()->unique()->bothify('??????????????'),
            'razorpay_signature' => fake()->sha256(),
            'status' => PaymentStatus::Captured,
            'method' => 'upi',
            'verified_at' => now(),
        ]);
    }
}

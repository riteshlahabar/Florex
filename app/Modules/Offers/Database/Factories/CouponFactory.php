<?php

declare(strict_types=1);

namespace Florex\Offers\Database\Factories;

use Florex\Offers\Enums\CouponType;
use Florex\Offers\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * For a percent coupon `value` is the percentage; for a fixed coupon it is an
 * amount in paise.
 *
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'FX'.fake()->unique()->numerify('####'),
            'type' => CouponType::Percent,
            'value' => 10,
            'min_order_paise' => 0,
            'max_discount_paise' => null,
            'usage_limit' => null,
            'per_user_limit' => null,
            'starts_at' => null,
            'ends_at' => null,
            'is_active' => true,
        ];
    }

    public function percent(int $percent, ?int $capPaise = null): static
    {
        return $this->state([
            'type' => CouponType::Percent,
            'value' => $percent,
            'max_discount_paise' => $capPaise,
        ]);
    }

    public function fixed(int $amountPaise): static
    {
        return $this->state([
            'type' => CouponType::Fixed,
            'value' => $amountPaise,
            'max_discount_paise' => null,
        ]);
    }

    public function expired(): static
    {
        return $this->state([
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->subDay(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}

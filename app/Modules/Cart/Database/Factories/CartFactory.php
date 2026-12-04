<?php

declare(strict_types=1);

namespace Florex\Cart\Database\Factories;

use Florex\Cart\Models\Cart;
use Florex\Customers\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Cart>
 */
class CartFactory extends Factory
{
    protected $model = Cart::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'session_token' => Str::random(40),
            'coupon_id' => null,
        ];
    }

    /**
     * A guest cart, matched by session token and merged on sign-in.
     */
    public function guest(): static
    {
        return $this->state(['user_id' => null]);
    }
}

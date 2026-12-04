<?php

declare(strict_types=1);

namespace Florex\Delivery\Database\Factories;

use Florex\Delivery\Models\ServicePincode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A Nashik PIN code FLOREX delivers to. Rule 2 means anything not in this table
 * is not serviceable.
 *
 * @extends Factory<ServicePincode>
 */
class ServicePincodeFactory extends Factory
{
    protected $model = ServicePincode::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pincode' => (string) fake()->unique()->numberBetween(422001, 422999),
            'area_name' => fake()->city(),
            'delivery_charge_paise' => 5000,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /**
     * Charge taken from the delivery.default_charge_paise setting instead.
     */
    public function withoutOwnCharge(): static
    {
        return $this->state(['delivery_charge_paise' => null]);
    }
}

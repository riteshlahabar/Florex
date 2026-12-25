<?php

declare(strict_types=1);

namespace Florex\Delivery\Database\Factories;

use Florex\Delivery\Models\DeliveryStaff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryStaff>
 */
class DeliveryStaffFactory extends Factory
{
    protected $model = DeliveryStaff::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_code' => fake()->unique()->numerify('E####'),
            'name' => fake()->name(),
            'phone' => fake()->numerify('98########'),
            'vehicle_details' => 'Scooter MH 15 AB 1234',
            'assigned_area' => 'Nashik Road',
            'is_available' => true,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function unavailable(): static
    {
        return $this->state(['is_available' => false]);
    }
}

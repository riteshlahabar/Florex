<?php

declare(strict_types=1);

namespace Florex\Delivery\Database\Factories;

use Florex\Delivery\Models\DeliverySlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliverySlot>
 */
class DeliverySlotFactory extends Factory
{
    protected $model = DeliverySlot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label' => 'Morning (9 AM - 12 PM)',
            'start_time' => '09:00:00',
            'end_time' => '12:00:00',
            'capacity' => 10,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function withCapacity(int $capacity): static
    {
        return $this->state(['capacity' => $capacity]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}

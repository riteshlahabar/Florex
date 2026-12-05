<?php

declare(strict_types=1);

namespace Florex\Catalog\Database\Factories;

use Florex\Catalog\Models\Colour;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Colour>
 */
class ColourFactory extends Factory
{
    protected $model = Colour::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->colorName();

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->randomNumber(4),
            // Lowercase, as ColourRequest stores it - a fixture that differs
            // from what the form writes hides case bugs in search and display.
            'hex' => strtolower(fake()->hexColor()),
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}

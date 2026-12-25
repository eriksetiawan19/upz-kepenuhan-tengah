<?php

namespace Database\Factories;

use App\Models\Mosque;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mosque>
 */
class MosqueFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Masjid ' . fake()->unique()->lastName(),
            'address' => fake()->streetAddress(),
            'rt_rw' => '00' . fake()->numberBetween(1, 9) . '/00' . fake()->numberBetween(1, 9),
            'chairman_name' => fake()->name(),
            'phone' => '+62812' . fake()->numerify('#######'),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}

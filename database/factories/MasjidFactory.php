<?php

namespace Database\Factories;

use App\Models\Masjid;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Masjid>
 */
class MasjidFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Masjid ' . fake()->unique()->lastName(),
            'alamat' => fake()->streetAddress(),
            'rt_rw' => '00' . fake()->numberBetween(1, 9) . '/00' . fake()->numberBetween(1, 9),
            'ketua_takmir' => fake()->name(),
            'phone' => '+62812' . fake()->numerify('#######'),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}

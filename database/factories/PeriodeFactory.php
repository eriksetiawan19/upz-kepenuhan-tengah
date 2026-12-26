<?php

namespace Database\Factories;

use App\Models\Periode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Periode>
 */
class PeriodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tahun_hijriah' => fake()->unique()->numberBetween(1440, 1500),
            'tanggal_buka' => today()->addDays(30),
            'tanggal_tutup' => today()->addDays(60),
            'takaran_beras' => 2.5,
            'harga_fitrah_beras' => 33000,
            'harga_padi' => 10000,
        ];
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes) => ['tanggal_buka' => today()->subDays(5), 'tanggal_tutup' => today()->addDays(5)]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => ['tanggal_buka' => today()->subDays(60), 'tanggal_tutup' => today()->subDays(30)]);
    }
}

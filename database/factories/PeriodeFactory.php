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
            'tanggal_buka' => '2027-02-08',
            'tanggal_tutup' => '2027-03-12',
            'takaran_beras' => 2.5,
            'status' => Periode::STATUS_DRAFT,
        ];
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes) => ['status' => Periode::STATUS_OPEN]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => ['status' => Periode::STATUS_CLOSED]);
    }
}

<?php

namespace Database\Factories;

use App\Models\Masjid;
use App\Models\Periode;
use App\Models\Setoran;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Setoran>
 */
class SetoranFactory extends Factory
{
    public function definition(): array
    {
        return [
            'periode_id' => Periode::factory()->open(),
            'masjid_id' => Masjid::factory(),
            'tahap' => 1,
            'tanggal' => today(),
            'mal_orang' => 1,
            'mal_nominal' => 1000000,
            'status' => Setoran::STATUS_DRAFT,
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn (array $attributes) => ['status' => $status]);
    }
}

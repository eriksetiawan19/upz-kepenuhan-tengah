<?php

namespace Database\Factories;

use App\Models\Masjid;
use App\Models\PetugasMasjid;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<PetugasMasjid>
 */
class PetugasMasjidFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'masjid_id' => Masjid::factory(),
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            'phone' => '+62812' . fake()->numerify('#######'),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\JenisKelamin;
use App\Models\Jamaah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Jamaah>
 */
class JamaahFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'no_wa' => null,
            'jenis_kelamin' => fake()->randomElement(JenisKelamin::cases()),
            'di_bukit_palma' => true,
            'blok' => fake()->randomElement(['A', 'B', 'C', 'D', 'E']).'-'.fake()->numberBetween(1, 30),
            'alamat' => null,
        ];
    }
}

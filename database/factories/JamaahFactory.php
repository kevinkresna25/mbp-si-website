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
            'no_wa' => '62800'.fake()->unique()->numerify('#######'),
            'jenis_kelamin' => fake()->randomElement(JenisKelamin::cases()),
            'alamat' => 'Bukit Palma Blok C5/'.fake()->numberBetween(1, 99),
        ];
    }
}

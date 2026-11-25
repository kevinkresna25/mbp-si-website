<?php

namespace Database\Factories;

use App\Models\Kabar;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kabar>
 */
class KabarFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'judul' => 'Kabar '.fake()->words(4, true),
            'isi' => '<p>'.fake()->paragraph().'</p>',
            'gambar' => null,
            'tautan_album' => null,
            'sematkan_sampai' => null,
            'tampil' => true,
        ];
    }
}

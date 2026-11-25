<?php

namespace Database\Factories;

use App\Enums\JenisKegiatan;
use App\Models\Kegiatan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kegiatan>
 */
class KegiatanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'judul' => 'Kajian '.fake()->words(3, true),
            'jenis' => JenisKegiatan::Kajian,
            'pemateri' => 'Ustadz '.fake()->firstName(),
            'tema' => fake()->sentence(4),
            'tempat' => 'Masjid Bukit Palma',
            'keterangan' => fake()->sentence(),
            'rutin' => false,
            'mulai' => now()->addDays(3)->toDateString(),
            'sampai' => null,
            'hari' => null,
            'pekan' => null,
            'jam' => '05:30',
            'badal' => null,
            'gambar' => null,
            'tautan_album' => null,
            'tampil' => true,
        ];
    }

    /**
     * @param  array<int, int>  $hari
     * @param  array<int, int>|null  $pekan
     */
    public function rutin(array $hari = [7], ?array $pekan = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'rutin' => true,
            'mulai' => now()->toDateString(),
            'hari' => $hari,
            'pekan' => $pekan,
        ]);
    }
}

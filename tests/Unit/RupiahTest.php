<?php

namespace Tests\Unit;

use App\Support\Rupiah;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RupiahTest extends TestCase
{
    public function test_format(): void
    {
        $this->assertSame('Rp1.250.000', Rupiah::format(1250000));
        $this->assertSame('Rp0', Rupiah::format(0));
        $this->assertSame('-Rp5.000', Rupiah::format(-5000));
        $this->assertSame('Rp500', Rupiah::format(500));
        $this->assertSame('-Rp1.250.000', Rupiah::format(-1250000));
    }

    #[DataProvider('singkatProvider')]
    public function test_singkat_juta_dan_miliar_dibulatkan_ke_bawah(int $nominal, string $expected): void
    {
        $this->assertSame($expected, Rupiah::singkat($nominal));
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function singkatProvider(): array
    {
        return [
            'nol' => [0, 'Rp0'],
            'di bawah satu juta' => [950_000, 'Rp950.000'],
            'batas sebelum satu juta' => [999_999, 'Rp999.999'],
            'tepat satu juta' => [1_000_000, 'Rp1 jt'],
            'juta dibulatkan ke bawah buang koma nol' => [1_099_999, 'Rp1 jt'],
            'satu koma satu juta' => [1_100_000, 'Rp1,1 jt'],
            'ratusan juta dibulatkan ke bawah buang koma nol' => [159_073_030, 'Rp159 jt'],
            'ratusan juta satu desimal dibulatkan ke bawah' => [159_190_000, 'Rp159,1 jt'],
            'ratusan juta bulat' => [450_000_000, 'Rp450 jt'],
            'batas sebelum satu miliar' => [999_999_999, 'Rp999,9 jt'],
            'tepat satu miliar' => [1_000_000_000, 'Rp1 M'],
            'miliar dibulatkan ke bawah buang koma nol' => [1_099_999_999, 'Rp1 M'],
            'miliar satu desimal dibulatkan ke bawah' => [1_250_000_000, 'Rp1,2 M'],
        ];
    }
}

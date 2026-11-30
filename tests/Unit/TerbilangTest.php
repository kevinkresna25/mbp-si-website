<?php

namespace Tests\Unit;

use App\Support\Terbilang;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TerbilangTest extends TestCase
{
    #[DataProvider('rupiahProvider')]
    public function test_terbilang_rupiah(int $nominal, string $expected): void
    {
        $this->assertSame($expected, Terbilang::rupiah($nominal));
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function rupiahProvider(): array
    {
        return [
            'nol' => [0, 'nol rupiah'],
            'satuan' => [1, 'satu rupiah'],
            'sebelas' => [11, 'sebelas rupiah'],
            'dua belas' => [12, 'dua belas rupiah'],
            'puluhan' => [25, 'dua puluh lima rupiah'],
            'seratus' => [100, 'seratus rupiah'],
            'seribu' => [1000, 'seribu rupiah'],
            'seribu lima ratus' => [1500, 'seribu lima ratus rupiah'],
            'sebelas ribu' => [11000, 'sebelas ribu rupiah'],
            'dua puluh satu ribu' => [21000, 'dua puluh satu ribu rupiah'],
            'seratus ribu' => [100000, 'seratus ribu rupiah'],
            'satu juta' => [1000000, 'satu juta rupiah'],
            'lima juta' => [5000000, 'lima juta rupiah'],
            'sepuluh juta' => [10000000, 'sepuluh juta rupiah'],
            'ratusan juta kompleks' => [
                123456789,
                'seratus dua puluh tiga juta empat ratus lima puluh enam ribu tujuh ratus delapan puluh sembilan rupiah',
            ],
            'dua miliar lima ratus juta' => [2500000000, 'dua miliar lima ratus juta rupiah'],
            'batas 999 miliar' => [
                999999999999,
                'sembilan ratus sembilan puluh sembilan miliar sembilan ratus sembilan puluh sembilan juta sembilan ratus sembilan puluh sembilan ribu sembilan ratus sembilan puluh sembilan rupiah',
            ],
        ];
    }
}

<?php

namespace Tests\Unit;

use App\Support\Rupiah;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RupiahParseTest extends TestCase
{
    #[DataProvider('nominalDiterimaProvider')]
    public function test_nominal_yang_diterima(string $input, int $expected): void
    {
        $this->assertSame($expected, Rupiah::parse($input));
    }

    #[DataProvider('nominalDitolakProvider')]
    public function test_nominal_yang_ditolak(string $input): void
    {
        $this->assertNull(Rupiah::parse($input));
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function nominalDiterimaProvider(): array
    {
        return [
            'angka polos' => ['50000', 50_000],
            'ribuan titik' => ['50.000', 50_000],
            'awalan Rp tanpa spasi' => ['Rp50.000', 50_000],
            'awalan Rp dan koma nol' => ['Rp 50.000,00', 50_000],
            'awalan Rp titik dan strip' => ['Rp. 50.000,-', 50_000],
            'ribuan koma dan titik nol' => ['50,000.00', 50_000],
            'angka polos dengan titik nol' => ['50000.00', 50_000],
            'spasi di tepi' => ['  50.000  ', 50_000],
            'Rp dengan nbsp' => ["Rp\u{00A0}50.000", 50_000],
            'jutaan dengan Rp' => ['Rp 1.250.000', 1_250_000],
            'empat digit dengan titik nol' => ['5000.00', 5_000],
            'empat digit dengan koma nol' => ['5000,00', 5_000],
            'ribuan koma tanpa akhiran' => ['50,000', 50_000],
            'rp huruf kecil dengan titik' => ['rp. 50.000', 50_000],
            'nbsp di tepi' => ["\u{00A0}50.000\u{00A0}", 50_000],
            'angka polos 15 digit' => ['123456789012345', 123_456_789_012_345],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nominalDitolakProvider(): array
    {
        return [
            'string kosong' => [''],
            'hanya spasi' => ['   '],
            'hanya nbsp' => ["\u{00A0}"],
            'huruf' => ['abc'],
            'desimal bukan nol koma' => ['50.000,50'],
            'desimal bukan nol titik' => ['50,000.50'],
            'negatif' => ['-50000'],
            'pengelompokan titik salah' => ['50.00.000'],
            'satu digit dengan titik nol' => ['5.00'],
            'dua digit dengan koma nol' => ['50,00'],
            'tiga digit dengan titik nol' => ['500.00'],
            'tiga digit dengan koma nol' => ['500,00'],
            'campuran pemisah' => ['1.250,000'],
            'akhiran huruf' => ['50rb'],
            'lebih dari 15 digit' => ['1234567890123456'],
            'awalan Rp saja' => ['Rp'],
            'ribuan koma dengan koma nol' => ['50,000,00'],
            'ribuan titik dengan titik nol' => ['50.000.00'],
        ];
    }
}

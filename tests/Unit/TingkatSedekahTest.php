<?php

namespace Tests\Unit;

use App\Enums\TingkatSedekah;
use PHPUnit\Framework\TestCase;

class TingkatSedekahTest extends TestCase
{
    public function test_daftar_tingkat_minimal_dan_label(): void
    {
        $harapan = [
            ['perunggu', TingkatSedekah::Perunggu, 1, 'Perunggu'],
            ['perak', TingkatSedekah::Perak, 4, 'Perak'],
            ['emas', TingkatSedekah::Emas, 10, 'Emas'],
            ['berlian', TingkatSedekah::Berlian, 20, 'Berlian'],
        ];

        $this->assertCount(count($harapan), TingkatSedekah::cases());

        foreach ($harapan as [$value, $kasus, $minimal, $label]) {
            $this->assertSame($value, $kasus->value);
            $this->assertSame($minimal, $kasus->minimal());
            $this->assertSame($label, $kasus->label());
        }
    }

    public function test_dari_kali_memilih_tingkat_tertinggi(): void
    {
        $this->assertNull(TingkatSedekah::dariKali(-1));
        $this->assertNull(TingkatSedekah::dariKali(0));
        $this->assertSame(TingkatSedekah::Perunggu, TingkatSedekah::dariKali(1));
        $this->assertSame(TingkatSedekah::Perunggu, TingkatSedekah::dariKali(3));
        $this->assertSame(TingkatSedekah::Perak, TingkatSedekah::dariKali(4));
        $this->assertSame(TingkatSedekah::Perak, TingkatSedekah::dariKali(9));
        $this->assertSame(TingkatSedekah::Emas, TingkatSedekah::dariKali(10));
        $this->assertSame(TingkatSedekah::Emas, TingkatSedekah::dariKali(19));
        $this->assertSame(TingkatSedekah::Berlian, TingkatSedekah::dariKali(20));
        $this->assertSame(TingkatSedekah::Berlian, TingkatSedekah::dariKali(500));
    }
}

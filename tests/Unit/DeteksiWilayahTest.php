<?php

namespace Tests\Unit;

use App\Enums\Wilayah;
use App\Support\DeteksiWilayah;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DeteksiWilayahTest extends TestCase
{
    public function test_enum_wilayah_dan_label(): void
    {
        $expected = [
            ['dalam_perum', Wilayah::DalamPerum, 'Dalam perum'],
            ['luar_perum', Wilayah::LuarPerum, 'Luar perum'],
            ['perlu_dicek', Wilayah::PerluDicek, 'Perlu dicek'],
        ];

        $this->assertSame(
            [Wilayah::DalamPerum, Wilayah::LuarPerum, Wilayah::PerluDicek],
            Wilayah::cases(),
        );

        foreach ($expected as [$value, $case, $label]) {
            $this->assertSame($value, $case->value);
            $this->assertSame($label, $case->label());
        }
    }

    #[DataProvider('alamatProvider')]
    public function test_deteksi_wilayah(?string $alamat, Wilayah $expected): void
    {
        $this->assertSame($expected, DeteksiWilayah::dari($alamat));
    }

    /**
     * @return array<string, array{?string, Wilayah}>
     */
    public static function alamatProvider(): array
    {
        return [
            'dalam: Bukit Palma Blok C5 No. 55' => ['Bukit Palma Blok C5 No. 55', Wilayah::DalamPerum],
            'dalam: Bukit Palma Blok C5/55' => ['Bukit Palma Blok C5/55', Wilayah::DalamPerum],
            'dalam: Blok C5/55' => ['Blok C5/55', Wilayah::DalamPerum],
            'dalam: C5/55' => ['C5/55', Wilayah::DalamPerum],
            'dalam: c5 no 55' => ['c5 no 55', Wilayah::DalamPerum],
            'dalam: Perumahan Bukit Palma C5/55, Pakal, Surabaya' => [
                'Perumahan Bukit Palma C5/55, Pakal, Surabaya',
                Wilayah::DalamPerum,
            ],
            'dalam: BUKIT PALMA, BLOK AA-12/7B' => ['BUKIT PALMA, BLOK AA-12/7B', Wilayah::DalamPerum],
            'dalam: Blk C5/55' => ['Blk C5/55', Wilayah::DalamPerum],
            'dalam: spasi ganda dan huruf kecil' => ['  bukit   palma   blok   c5   nomor   55  ', Wilayah::DalamPerum],
            'dalam: Bukit Palma langsung diikuti blok tanpa koma' => ['Bukit Palma C5-55', Wilayah::DalamPerum],
            'dalam: spasi pemisah dan huruf opsional' => ['C 5 55A', Wilayah::DalamPerum],
            'dalam: No. tanpa spasi' => ['C5 No.55', Wilayah::DalamPerum],
            'dalam: empat digit nomor rumah' => ['B12/1234', Wilayah::DalamPerum],
            'dalam: blok awalan k tetap terbaca' => ['K5/12', Wilayah::DalamPerum],
            'dalam: blok awalan d tetap terbaca' => ['D2/10', Wilayah::DalamPerum],

            'luar: Jl. Raya Benowo 12' => ['Jl. Raya Benowo 12', Wilayah::LuarPerum],
            'luar: Jl. Raya Benowo RT 03/05' => ['Jl. Raya Benowo RT 03/05', Wilayah::LuarPerum],
            'luar: Jl. Raya Menganti Km 12 3' => ['Jl. Raya Menganti Km 12 3', Wilayah::LuarPerum],
            'luar: Gg 5/12 Sememi' => ['Gg 5/12 Sememi', Wilayah::LuarPerum],
            'luar: Perumahan Lain No. 8' => ['Perumahan Lain No. 8', Wilayah::LuarPerum],
            'luar: Jalan Sememi Jaya 10' => ['Jalan Sememi Jaya 10', Wilayah::LuarPerum],
            'luar: Jln. Benowo RW 02' => ['Jln. Benowo RW 02', Wilayah::LuarPerum],
            'luar: Gang Mawar 4' => ['Gang Mawar 4', Wilayah::LuarPerum],
            'luar: Perum Griya Indah' => ['Perum Griya Indah', Wilayah::LuarPerum],
            'luar: Apartemen Puncak Permai' => ['Apartemen Puncak Permai', Wilayah::LuarPerum],
            'luar: Rusun Romokalisari' => ['Rusun Romokalisari', Wilayah::LuarPerum],
            'luar: Desa dan Dusun' => ['Desa Kendung Dusun Krajan', Wilayah::LuarPerum],
            'luar: Kelurahan dan Kecamatan' => ['Kelurahan Pakal Kecamatan Pakal', Wilayah::LuarPerum],
            'luar: Kota Surabaya' => ['Kota Surabaya', Wilayah::LuarPerum],
            'luar: Kabupaten Gresik' => ['Kabupaten Gresik', Wilayah::LuarPerum],

            'perlu dicek: string kosong' => ['', Wilayah::PerluDicek],
            'perlu dicek: null' => [null, Wilayah::PerluDicek],
            'perlu dicek: hanya spasi' => ['   ', Wilayah::PerluDicek],
            'perlu dicek: Bukit Palma' => ['Bukit Palma', Wilayah::PerluDicek],
            'perlu dicek: Jl. Bukit Palma 10' => ['Jl. Bukit Palma 10', Wilayah::PerluDicek],
            'perlu dicek: dekat Bukit Palma' => ['dekat Bukit Palma', Wilayah::PerluDicek],
            'perlu dicek: Blok C5' => ['Blok C5', Wilayah::PerluDicek],
            'perlu dicek: Blok C5/55 RT 03 RW 05' => ['Blok C5/55 RT 03 RW 05', Wilayah::PerluDicek],
            'perlu dicek: Jl. Benowo Blok C5/55' => ['Jl. Benowo Blok C5/55', Wilayah::PerluDicek],
            'perlu dicek: Surabaya' => ['Surabaya', Wilayah::PerluDicek],
            'perlu dicek: Bukit Palma diselingi kata lain' => ['Bukit Palma Surabaya C5/55', Wilayah::PerluDicek],
            'perlu dicek: diawali rw bukan blok rumah' => ['RW 03/05', Wilayah::PerluDicek],
            'perlu dicek: diawali no bukan blok rumah' => ['No 03/05', Wilayah::PerluDicek],
            'perlu dicek: diawali kp bukan blok rumah' => ['Kp 12 3', Wilayah::PerluDicek],
            'perlu dicek: diawali ds bukan blok rumah' => ['Ds 2 10', Wilayah::PerluDicek],
            'perlu dicek: diawali km bukan blok rumah' => ['Km 12 3', Wilayah::PerluDicek],
            'perlu dicek: diawali kav bukan blok rumah' => ['Kav 12 3', Wilayah::PerluDicek],
            'perlu dicek: diawali kel bukan blok rumah' => ['Kel 12 3', Wilayah::PerluDicek],
            'perlu dicek: diawali kec bukan blok rumah' => ['Kec 12 3', Wilayah::PerluDicek],
            'perlu dicek: diawali dsn bukan blok rumah' => ['Dsn 2 10', Wilayah::PerluDicek],
            'perlu dicek: lima digit nomor rumah bukan blok rumah' => ['Blok C5/12345', Wilayah::PerluDicek],
            'perlu dicek: dua huruf di belakang nomor bukan blok rumah' => ['Blok C5/7AB', Wilayah::PerluDicek],
        ];
    }
}

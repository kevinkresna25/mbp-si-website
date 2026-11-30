<?php

namespace Tests\Unit;

use App\Support\Rapikan;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RapikanTest extends TestCase
{
    #[DataProvider('namaProvider')]
    public function test_rapikan_nama(string $input, string $expected): void
    {
        $this->assertSame($expected, Rapikan::nama($input));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function namaProvider(): array
    {
        return [
            'huruf kecil tunggal' => ['oxca', 'Oxca'],
            'kapital dan spasi ganda' => ['AHMAD   fauzi', 'Ahmad Fauzi'],
            'bin huruf besar' => ['ahmad BIN ali', 'Ahmad bin Ali'],
            'binti huruf kecil' => ['siti binti umar', 'Siti binti Umar'],
            'apostrof' => ["ma'ruf amin", "Ma'ruf Amin"],
            'singkatan inisial di belakang' => ['kresnayana nanda a.', 'Kresnayana Nanda A.'],
            'gelar depan h.' => ['h. ahmad', 'H. Ahmad'],
            'gelar bertitik ganda' => ['budi s.kom', 'Budi S.Kom'],
            'spasi tepi dan ganda' => ['  nur   aini ', 'Nur Aini'],
            'binti di awal tetap kapital' => ['binti rahmawati', 'Binti Rahmawati'],
            'aksen utf8' => ['café réza', 'Café Réza'],
            'tanda kutip di awal kata' => ['ahmad "abu"', 'Ahmad "Abu"'],
            'tanda hubung huruf kecil' => ['abdul-rahman', 'Abdul-Rahman'],
            'tanda hubung huruf besar' => ['AL-HAFIZ', 'Al-Hafiz'],
            'tanda hubung dengan gelar' => ['h. abdul-rahman s.kom', 'H. Abdul-Rahman S.Kom'],
            'utf8 rusak tidak hilang' => ["\xC3(abc", "\xC3(abc"],
            'utf8 rusak berspasi di-trim' => ["  \xC3(abc  ", "\xC3(abc"],
            'karakter a tilde utf8' => ['Ã(abc', 'Ã(abc'],
            'hanya spasi' => ['   ', ''],
        ];
    }

    #[DataProvider('alamatProvider')]
    public function test_rapikan_alamat(string $input, string $expected): void
    {
        $this->assertSame($expected, Rapikan::alamat($input));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function alamatProvider(): array
    {
        return [
            'blok dan nomor singkat' => ['c5/55', 'Bukit Palma Blok C5 No. 55'],
            'kata blok dan garis miring' => ['Blok C5/55', 'Bukit Palma Blok C5 No. 55'],
            'bukit palma dengan garis miring' => ['Bukit Palma Blok C5/55', 'Bukit Palma Blok C5 No. 55'],
            'sudah baku' => ['Bukit Palma Blok C5 No. 55', 'Bukit Palma Blok C5 No. 55'],
            'bukit palma tanpa blok spasi' => ['bukit palma c5 38', 'Bukit Palma Blok C5 No. 38'],
            'blok dengan no tanpa titik' => ['c5 no 55', 'Bukit Palma Blok C5 No. 55'],
            'blok dan nomor spasi saja' => ['C5 55', 'Bukit Palma Blok C5 No. 55'],
            'perumahan dengan keterangan sesudahnya' => [
                'Perumahan Bukit Palma C5/55, pakal, surabaya',
                'Bukit Palma Blok C5 No. 55, Pakal, Surabaya',
            ],
            'kapital koma dan strip blok' => ['BUKIT PALMA, BLOK AA-12/7B', 'Bukit Palma Blok AA-12 No. 7B'],
            'jalan no rt rw luar perum' => ['jl. raya menganti no 5 rt 3 rw 2', 'Jl. Raya Menganti No. 5 RT 3 RW 2'],
            'jln gg kel kec tanpa titik' => [
                'jln benowo gg 3 kel romokalisari kec benowo',
                'Jl. Benowo Gg. 3 Kel. Romokalisari Kec. Benowo',
            ],
            'meragukan blok tanpa nomor' => ['Blok C5', 'Blok C5'],
            'meragukan hanya bukit palma' => ['bukit palma', 'Bukit Palma'],
            'jalan dengan rt garis miring' => ['Jl. Raya Benowo RT 03/05', 'Jl. Raya Benowo RT 03/05'],
            'bukit palma dengan keterangan dash' => [
                'Bukit Palma Blok C5/10 – Lapangan',
                'Bukit Palma Blok C5 No. 10 – Lapangan',
            ],
            'perlu dicek luar jalan dengan blok' => ['jl. benowo blok c5/55', 'Jl. Benowo Blok C5/55'],
            'blok tanpa nomor bukit palma' => ['bukit palma blok s1', 'Bukit Palma Blok S1'],
            'diawali kp bukan blok rumah' => ['Kp 12 3', 'Kp 12 3'],
            'diawali ds bukan blok rumah' => ['Ds 2 10', 'Ds 2 10'],
            'diawali km bukan blok rumah' => ['km 12 3', 'Km 12 3'],
            'diawali kav bukan blok rumah' => ['kav 12 3', 'Kav 12 3'],
            'diawali dsn bukan blok rumah' => ['dsn 2 10', 'Dsn 2 10'],
            'jalan dengan km tidak ditulis ulang' => ['jl. raya menganti km 12 3', 'Jl. Raya Menganti Km 12 3'],
            'utf8 rusak tidak hilang' => ["\xC3(abc", "\xC3(abc"],
            'utf8 rusak berspasi di-trim' => ["  \xC3(abc  ", "\xC3(abc"],
            'hanya spasi' => ['   ', ''],
        ];
    }
}

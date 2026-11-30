<?php

namespace App\Support;

class Terbilang
{
    /** @var list<string> */
    private const array SATUAN = [
        '',
        'satu',
        'dua',
        'tiga',
        'empat',
        'lima',
        'enam',
        'tujuh',
        'delapan',
        'sembilan',
        'sepuluh',
        'sebelas',
    ];

    /** @var array<int, string> */
    private const array SKALA = [
        1_000_000_000_000 => 'triliun',
        1_000_000_000 => 'miliar',
        1_000_000 => 'juta',
        1_000 => 'ribu',
    ];

    /**
     * Mengubah nominal rupiah menjadi bacaan huruf kecil bahasa Indonesia.
     */
    public static function rupiah(int $nominal): string
    {
        if ($nominal === 0) {
            return 'nol rupiah';
        }

        if ($nominal < 0) {
            return 'minus '.self::kata(-$nominal).' rupiah';
        }

        return self::kata($nominal).' rupiah';
    }

    private static function kata(int $angka): string
    {
        if ($angka < 12) {
            return self::SATUAN[$angka];
        }

        if ($angka < 20) {
            return self::SATUAN[$angka - 10].' belas';
        }

        if ($angka < 100) {
            return self::gabung(
                self::SATUAN[intdiv($angka, 10)].' puluh',
                $angka % 10,
            );
        }

        if ($angka < 200) {
            return self::gabung('seratus', $angka - 100);
        }

        if ($angka < 1_000) {
            return self::gabung(
                self::SATUAN[intdiv($angka, 100)].' ratus',
                $angka % 100,
            );
        }

        if ($angka < 2_000) {
            return self::gabung('seribu', $angka - 1_000);
        }

        foreach (self::SKALA as $nilai => $nama) {
            if ($angka >= $nilai) {
                return self::gabung(
                    self::kata(intdiv($angka, $nilai)).' '.$nama,
                    $angka % $nilai,
                );
            }
        }

        return '';
    }

    private static function gabung(string $depan, int $sisa): string
    {
        return $sisa > 0 ? $depan.' '.self::kata($sisa) : $depan;
    }
}

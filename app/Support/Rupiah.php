<?php

namespace App\Support;

class Rupiah
{
    public static function format(int $nominal): string
    {
        $prefix = $nominal < 0 ? '-Rp' : 'Rp';

        return $prefix.number_format(abs($nominal), 0, ',', '.');
    }

    /**
     * Membaca input nominal rupiah menjadi bilangan bulat, atau null bila format tidak valid.
     */
    public static function parse(string $input): ?int
    {
        $bersih = preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', $input);
        if ($bersih === null || $bersih === '') {
            return null;
        }

        $inti = preg_replace('/^rp\.?[\s\x{00A0}]*/iu', '', $bersih);
        if ($inti === null || $inti === '') {
            return null;
        }

        $angka = match (true) {
            preg_match('/^([0-9]+)$/', $inti, $cocok) === 1 => $cocok[1],
            preg_match('/^([0-9]{4,})(?:,00|\.00)$/', $inti, $cocok) === 1 => $cocok[1],
            preg_match('/^([0-9]{1,3}(?:\.[0-9]{3})+)(?:,00|,-)?$/', $inti, $cocok) === 1 => str_replace('.', '', $cocok[1]),
            preg_match('/^([0-9]{1,3}(?:,[0-9]{3})+)(?:\.00)?$/', $inti, $cocok) === 1 => str_replace(',', '', $cocok[1]),
            default => null,
        };

        if ($angka === null || strlen($angka) > 15) {
            return null;
        }

        return (int) $angka;
    }
}

<?php

namespace App\Support\Qris;

use InvalidArgumentException;

class PayloadQris
{
    /**
     * Menghitung CRC-16/CCITT-FALSE (poly 0x1021, init 0xFFFF) dalam 4 digit hex huruf besar.
     */
    public static function crc16(string $data): string
    {
        $crc = 0xFFFF;
        $panjang = strlen($data);

        for ($i = 0; $i < $panjang; $i++) {
            $crc ^= ord($data[$i]) << 8;

            for ($bit = 0; $bit < 8; $bit++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return sprintf('%04X', $crc);
    }

    /**
     * Menyusun satu blok TLV (tag + panjang 2 digit byte + nilai).
     */
    public static function tlv(string $tag, string $nilai): string
    {
        $panjang = strlen($nilai);

        if ($panjang > 99) {
            throw new InvalidArgumentException("Nilai tag {$tag} melebihi 99 byte.");
        }

        return $tag.sprintf('%02d', $panjang).$nilai;
    }

    /**
     * Menyusun map tag -> nilai (tanpa tag 63) terurut numerik dengan akhiran tag CRC 6304.
     *
     * @param  array<int|string, string>  $tag
     */
    public static function susun(array $tag): string
    {
        unset($tag['63']);

        uksort($tag, static fn (int|string $a, int|string $b): int => (int) $a <=> (int) $b);

        $isi = '';
        foreach ($tag as $kode => $nilai) {
            $isi .= self::tlv(str_pad((string) $kode, 2, '0', STR_PAD_LEFT), $nilai);
        }

        $denganPenandaCrc = $isi.'6304';

        return $denganPenandaCrc.self::crc16($denganPenandaCrc);
    }
}

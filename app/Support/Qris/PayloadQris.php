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

    /**
     * Mengurai teks QRIS EMVCo (tanpa tag 63) dan memvalidasi CRC-16 di akhir.
     *
     * @return array<int|string, string>
     */
    public static function urai(string $payload): array
    {
        if (preg_match('/6304[0-9A-F]{4}$/', $payload) !== 1) {
            throw new InvalidArgumentException('Teks QRIS tidak valid.');
        }

        $batasCrc = strlen($payload) - 4;
        if (substr($payload, $batasCrc) !== self::crc16(substr($payload, 0, $batasCrc))) {
            throw new InvalidArgumentException('Teks QRIS tidak valid.');
        }

        $hasil = [];
        $posisi = 0;
        $panjangTotal = strlen($payload);
        $tagTerakhir = null;

        while ($posisi < $panjangTotal) {
            if ($posisi + 4 > $panjangTotal) {
                throw new InvalidArgumentException('Teks QRIS tidak valid.');
            }

            $tag = substr($payload, $posisi, 2);
            $panjangTeks = substr($payload, $posisi + 2, 2);

            if (preg_match('/^\d{2}$/', $tag) !== 1 || preg_match('/^\d{2}$/', $panjangTeks) !== 1) {
                throw new InvalidArgumentException('Teks QRIS tidak valid.');
            }

            $panjang = (int) $panjangTeks;
            if ($posisi + 4 + $panjang > $panjangTotal) {
                throw new InvalidArgumentException('Teks QRIS tidak valid.');
            }

            $nilai = substr($payload, $posisi + 4, $panjang);
            $tagTerakhir = $tag;

            if ($tag === '63') {
                if ($posisi + 4 + $panjang !== $panjangTotal || $panjang !== 4) {
                    throw new InvalidArgumentException('Teks QRIS tidak valid.');
                }
            } else {
                $hasil[$tag] = $nilai;
            }

            $posisi += 4 + $panjang;
        }

        if ($tagTerakhir !== '63') {
            throw new InvalidArgumentException('Teks QRIS tidak valid.');
        }

        return $hasil;
    }

    /**
     * Membentuk teks QRIS dinamis bernominal dari QRIS statis (tag 01 = 11).
     */
    public static function dariStatis(string $statis, int $nominal): string
    {
        if ($nominal <= 0) {
            throw new InvalidArgumentException('Nominal QRIS tidak valid.');
        }

        $tag = self::urai($statis);

        if (($tag['01'] ?? null) !== '11') {
            throw new InvalidArgumentException('Teks ini bukan QRIS statis.');
        }

        // Tag 62 tidak dipasang karena tanpa API BSI referensi tidak dipakai dan panjangnya (>25) melewati batas subtag 62/05.
        unset($tag['54'], $tag['55'], $tag['56'], $tag['57'], $tag['62']);

        $tag['01'] = '12';
        $tag['54'] = (string) $nominal;

        return self::susun($tag);
    }
}

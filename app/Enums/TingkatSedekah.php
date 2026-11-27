<?php

namespace App\Enums;

/**
 * Tingkat bulanan Papan Sedekah dari jumlah sedekah QRIS lunas pada bulan berjalan.
 */
enum TingkatSedekah: string
{
    case Perunggu = 'perunggu';
    case Perak = 'perak';
    case Emas = 'emas';
    case Berlian = 'berlian';

    public function minimal(): int
    {
        return match ($this) {
            self::Perunggu => 1,
            self::Perak => 4,
            self::Emas => 10,
            self::Berlian => 20,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Perunggu => 'Perunggu',
            self::Perak => 'Perak',
            self::Emas => 'Emas',
            self::Berlian => 'Berlian',
        };
    }

    /**
     * Memilih tingkat tertinggi yang ambang minimalnya terpenuhi, atau null bila di bawah Perunggu.
     */
    public static function dariKali(int $kali): ?self
    {
        $tertinggi = null;

        foreach (self::cases() as $tingkat) {
            if ($kali >= $tingkat->minimal() && ($tertinggi === null || $tingkat->minimal() > $tertinggi->minimal())) {
                $tertinggi = $tingkat;
            }
        }

        return $tertinggi;
    }
}

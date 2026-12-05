<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

/**
 * Rentang waktu penyaringan daftar Donatur pada zona waktu WIB.
 */
enum PeriodeDonatur: string
{
    case Bulan = 'bulan';
    case Semua = 'semua';

    private const string TIMEZONE = 'Asia/Jakarta';

    public function label(): string
    {
        return match ($this) {
            self::Bulan => 'bulan ini',
            self::Semua => 'sepanjang masa',
        };
    }

    /**
     * Mengembalikan rentang tanggal WIB inklusif [mulai, sampai] untuk bulan dari `$kini`, atau null untuk sepanjang masa.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    public function rentang(CarbonImmutable $kini): ?array
    {
        $wib = $kini->setTimezone(self::TIMEZONE);

        return match ($this) {
            self::Bulan => [
                $wib->startOfMonth()->startOfDay(),
                $wib->endOfMonth()->endOfDay(),
            ],
            self::Semua => null,
        };
    }
}

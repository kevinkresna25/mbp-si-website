<?php

namespace App\Enums;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Rentang waktu penyaringan peringkat Papan Sedekah pada zona waktu WIB.
 */
enum PeriodePapan: string
{
    case Pekan = 'pekan';
    case Bulan = 'bulan';
    case Semua = 'semua';

    private const string TIMEZONE = 'Asia/Jakarta';

    public function label(): string
    {
        return match ($this) {
            self::Pekan => 'pekan ini',
            self::Bulan => 'bulan ini',
            self::Semua => 'sepanjang masa',
        };
    }

    /**
     * Mengembalikan rentang tanggal WIB inklusif [mulai, sampai], atau null untuk sepanjang masa.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    public function rentang(CarbonImmutable $kini): ?array
    {
        $wib = $kini->setTimezone(self::TIMEZONE);

        return match ($this) {
            self::Pekan => [
                $wib->startOfWeek(CarbonInterface::MONDAY)->startOfDay(),
                $wib->endOfWeek(CarbonInterface::SUNDAY)->endOfDay(),
            ],
            self::Bulan => [
                $wib->startOfMonth()->startOfDay(),
                $wib->endOfMonth()->endOfDay(),
            ],
            self::Semua => null,
        };
    }
}

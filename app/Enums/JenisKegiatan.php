<?php

namespace App\Enums;

enum JenisKegiatan: string
{
    case Kajian = 'kajian';
    case Sosial = 'sosial';
    case HariBesar = 'hari_besar';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Kajian => 'Kajian',
            self::Sosial => 'Sosial',
            self::HariBesar => 'Peringatan Hari Besar',
            self::Lainnya => 'Lainnya',
        };
    }
}

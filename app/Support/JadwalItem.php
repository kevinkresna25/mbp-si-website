<?php

namespace App\Support;

use App\Models\Kegiatan;
use App\Models\KegiatanLibur;
use Carbon\CarbonImmutable;

readonly class JadwalItem
{
    public function __construct(
        public Kegiatan $kegiatan,
        public CarbonImmutable $mulai,
        public ?KegiatanLibur $libur = null,
    ) {}
}

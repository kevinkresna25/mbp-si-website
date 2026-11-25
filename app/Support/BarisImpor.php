<?php

namespace App\Support;

use App\Enums\JenisKelamin;

readonly class BarisImpor
{
    public const string STATUS_SIAP = 'siap';

    public const string STATUS_SALAH = 'salah';

    public const string STATUS_MUNGKIN_SAMA = 'mungkin_sama';

    /**
     * @param  array<int, string>  $alasan
     */
    public function __construct(
        public int $nomor,
        public string $nama,
        public string $alamat,
        public ?string $noWa,
        public ?JenisKelamin $jenisKelamin,
        public string $status,
        public array $alasan = [],
    ) {}
}

<?php

namespace App\Support;

use App\Enums\Wilayah;

class DeteksiWilayah
{
    public const string POLA_BLOK_RUMAH = '\b(?:(?:blok|blk)\s+)?(?!rt|rw|no|gg|jl|kp|ds|km|kav|kel|kec|dsn)([a-z]{1,2}[-\s]?[0-9]{1,3})(?:\s*[\/-]\s*|\s+(?:nomor|no\.?)\s*|\s+)([0-9]{1,4}[a-z]?)\b';

    private const string POLA_BUKIT_PALMA = '\bbukit\s+palma\b';

    public const string POLA_BUKIT_PALMA_BLOK = '\bbukit\s+palma(?:\s*,\s*|\s+)'.self::POLA_BLOK_RUMAH;

    private const string POLA_KATA_LUAR = '\b(?:jl|jln|jalan|gg|gang|perum|perumahan|apartemen|rusun|desa|dusun|kelurahan|kecamatan|kota|kabupaten)\b';

    /**
     * Menebak Wilayah tempat tinggal dari teks alamat.
     */
    public static function dari(?string $alamat): Wilayah
    {
        if ($alamat === null) {
            return Wilayah::PerluDicek;
        }

        $normal = trim(preg_replace('/\s+/u', ' ', $alamat) ?? '');
        if ($normal === '') {
            return Wilayah::PerluDicek;
        }

        return match (true) {
            preg_match('/'.self::POLA_BUKIT_PALMA_BLOK.'/iu', $normal) === 1 => Wilayah::DalamPerum,
            preg_match('/^'.self::POLA_BLOK_RUMAH.'$/iu', $normal) === 1 => Wilayah::DalamPerum,
            preg_match('/'.self::POLA_BUKIT_PALMA.'/iu', $normal) === 1 => Wilayah::PerluDicek,
            preg_match('/'.self::POLA_BLOK_RUMAH.'/iu', $normal) === 1 => Wilayah::PerluDicek,
            preg_match('/'.self::POLA_KATA_LUAR.'/iu', $normal) === 1 => Wilayah::LuarPerum,
            default => Wilayah::PerluDicek,
        };
    }
}

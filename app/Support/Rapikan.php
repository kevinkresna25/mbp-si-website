<?php

namespace App\Support;

use App\Enums\Wilayah;

class Rapikan
{
    /** @var array<string, string> */
    private const array SINGKATAN_ALAMAT = [
        'jl' => 'Jl.',
        'jl.' => 'Jl.',
        'jln' => 'Jl.',
        'jln.' => 'Jl.',
        'gg' => 'Gg.',
        'gg.' => 'Gg.',
        'no' => 'No.',
        'no.' => 'No.',
        'kel' => 'Kel.',
        'kel.' => 'Kel.',
        'kec' => 'Kec.',
        'kec.' => 'Kec.',
        'rt' => 'RT',
        'rt.' => 'RT',
        'rw' => 'RW',
        'rw.' => 'RW',
    ];

    /**
     * Merapikan nama lengkap: buang spasi ganda, title case (termasuk sesudah tanda hubung), bin/binti kecil, singkatan bertitik.
     */
    public static function nama(string $nama): string
    {
        $asli = trim($nama);
        if ($asli === '') {
            return '';
        }

        $normal = self::rapikanSpasi($nama);
        if ($normal === '') {
            return $asli;
        }

        $kata = explode(' ', $normal);
        $hasil = [];

        foreach ($kata as $indeks => $bagian) {
            $kecil = mb_strtolower($bagian, 'UTF-8');

            if ($indeks > 0 && in_array($kecil, ['bin', 'binti'], true)) {
                $hasil[] = $kecil;

                continue;
            }

            $hasil[] = self::kapitalBagian($bagian);
        }

        $rapih = implode(' ', $hasil);

        return $rapih !== '' ? $rapih : $asli;
    }

    /**
     * Merapikan alamat: membakukan alamat dalam Perumahan Bukit Palma dan merapikan ejaan alamat lain.
     */
    public static function alamat(string $alamat): string
    {
        $asli = trim($alamat);
        if ($asli === '') {
            return '';
        }

        $normal = self::rapikanSpasi($alamat);
        if ($normal === '') {
            return $asli;
        }

        $hasil = self::formatAlamatNormal($normal);

        return $hasil !== '' ? $hasil : $asli;
    }

    private static function formatAlamatNormal(string $normal): string
    {
        if (DeteksiWilayah::dari($normal) !== Wilayah::DalamPerum) {
            return self::rapikanAlamatUmum($normal);
        }

        if (preg_match('/^'.DeteksiWilayah::POLA_BLOK_RUMAH.'$/iu', $normal, $cocok) === 1) {
            return self::formatAlamatPerum($cocok[1], $cocok[2]);
        }

        $polaPerum = '/(?:(?:perumahan|perum\.?)(?:\s*,\s*|\s+))?'.DeteksiWilayah::POLA_BUKIT_PALMA_BLOK.'/iu';
        if (preg_match($polaPerum, $normal, $cocok, PREG_OFFSET_CAPTURE) !== 1) {
            return self::rapikanAlamatUmum($normal);
        }

        $awal = $cocok[0][1];
        $panjang = strlen($cocok[0][0]);
        $sebelum = substr($normal, 0, $awal);
        $sesudah = substr($normal, $awal + $panjang);

        $bagianUtama = self::formatAlamatPerum($cocok[1][0], $cocok[2][0]);

        $sebelumRapih = trim($sebelum) !== '' ? self::rapikanAlamatUmum(trim($sebelum)) : '';
        $hasil = $sebelumRapih !== '' ? "{$sebelumRapih} {$bagianUtama}" : $bagianUtama;

        $sesudahTrim = ltrim($sesudah);
        if ($sesudahTrim === '') {
            return $hasil;
        }

        if (in_array($sesudahTrim[0], [',', ';', ':', '.'], true)) {
            $tanda = $sesudahTrim[0];
            $sisa = trim(substr($sesudahTrim, 1));

            return $sisa !== '' ? $hasil.$tanda.' '.self::rapikanAlamatUmum($sisa) : $hasil;
        }

        return $hasil.' '.self::rapikanAlamatUmum($sesudahTrim);
    }

    private static function rapikanAlamatUmum(string $teks): string
    {
        $denganKoma = preg_replace('/\s*,\s*/u', ', ', trim($teks)) ?? trim($teks);
        $denganSpasiSingkatan = preg_replace(
            '/(?<=^|[\s,(\/])(jl|jln|gg|no|kel|kec|rt|rw)\.(?=[\p{L}\p{N}])/iu',
            '$1. ',
            $denganKoma,
        ) ?? $denganKoma;

        $normal = self::rapikanSpasi($denganSpasiSingkatan);
        if ($normal === '') {
            return '';
        }

        $tokenList = explode(' ', $normal);
        $hasil = array_map(self::formatTokenAlamat(...), $tokenList);

        return implode(' ', $hasil);
    }

    private static function formatTokenAlamat(string $token): string
    {
        if (preg_match('/[\p{L}\p{N}]/u', $token) !== 1) {
            return $token;
        }

        if (preg_match('/^([^\p{L}\p{N}]*)(.*?[\p{L}\p{N}]\.?)([^\p{L}\p{N}]*)$/u', $token, $cocok) !== 1) {
            return self::kapitalAwal($token);
        }

        [, $awal, $inti, $akhir] = $cocok;

        if (str_contains($inti, '/')) {
            $bagian = explode('/', $inti);
            $intiRapih = implode('/', array_map(self::formatBagianAlamat(...), $bagian));
        } else {
            $intiRapih = self::formatBagianAlamat($inti);
        }

        if (str_ends_with($intiRapih, '.') && str_starts_with($akhir, '.')) {
            $akhir = ltrim($akhir, '.');
        }

        return $awal.$intiRapih.$akhir;
    }

    private static function formatBagianAlamat(string $bagian): string
    {
        if ($bagian === '') {
            return '';
        }

        $kecil = mb_strtolower($bagian, 'UTF-8');
        if (isset(self::SINGKATAN_ALAMAT[$kecil])) {
            return self::SINGKATAN_ALAMAT[$kecil];
        }

        if (preg_match('/^(?=.*\p{L})(?=.*[0-9])[\p{L}0-9-]+\.?$/u', $bagian) === 1) {
            return mb_strtoupper($bagian, 'UTF-8');
        }

        return self::kapitalBagian($bagian);
    }

    private static function formatAlamatPerum(string $blok, string $nomor): string
    {
        $blokRapih = preg_replace('/\s+/u', '', mb_strtoupper($blok, 'UTF-8')) ?? mb_strtoupper($blok, 'UTF-8');
        $nomorRapih = mb_strtoupper(trim($nomor), 'UTF-8');

        return "Bukit Palma Blok {$blokRapih} No. {$nomorRapih}";
    }

    private static function kapitalBagian(string $teks): string
    {
        if (str_contains($teks, '-')) {
            return implode('-', array_map(self::kapitalBertitik(...), explode('-', $teks)));
        }

        if (str_contains($teks, '.')) {
            return self::kapitalBertitik($teks);
        }

        return self::kapitalAwal($teks);
    }

    private static function kapitalBertitik(string $teks): string
    {
        $subBagian = explode('.', $teks);

        return implode('.', array_map(self::kapitalAwal(...), $subBagian));
    }

    private static function kapitalAwal(string $teks): string
    {
        if ($teks === '') {
            return '';
        }

        $kecil = mb_strtolower($teks, 'UTF-8');
        $hasil = preg_replace_callback(
            '/\p{L}/u',
            static fn (array $cocok): string => mb_strtoupper($cocok[0], 'UTF-8'),
            $kecil,
            1,
        );

        return $hasil ?? $kecil;
    }

    private static function rapikanSpasi(string $teks): string
    {
        return trim(preg_replace('/\s+/u', ' ', $teks) ?? '');
    }
}

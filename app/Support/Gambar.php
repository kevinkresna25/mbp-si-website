<?php

namespace App\Support;

use App\Exceptions\KontenException;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class Gambar
{
    private const int MAKS_PIKSEL = 24_000_000;

    private const int SISI_MAKS = 1600;

    private const int KUALITAS_WEBP = 80;

    private const string PESAN_BUKAN_GAMBAR = 'Berkas bukan gambar JPG, PNG, atau WebP yang bisa dibaca.';

    private const string PESAN_TERLALU_BESAR = 'Gambar terlalu besar. Paling besar 24 megapiksel.';

    /**
     * Memvalidasi, memutar sesuai EXIF, memperkecil jika perlu, dan menyimpan gambar sebagai WebP di disk local.
     */
    public static function simpan(UploadedFile $berkas, string $direktori): string
    {
        $direktori = trim($direktori, "/\\ \t\n\r\0\x0B");
        if ($direktori === '' || str_contains($direktori, '..') || str_contains($direktori, '\\')) {
            throw new KontenException(self::PESAN_BUKAN_GAMBAR);
        }

        $pathAsli = $berkas->getRealPath();
        if (! is_string($pathAsli) || $pathAsli === '' || ! is_file($pathAsli) || ! is_readable($pathAsli)) {
            throw new KontenException(self::PESAN_BUKAN_GAMBAR);
        }

        $info = self::jalankanAman(static fn (): mixed => getimagesize($pathAsli));
        if (! is_array($info)) {
            throw new KontenException(self::PESAN_BUKAN_GAMBAR);
        }

        $lebar = (int) ($info[0] ?? 0);
        $tinggi = (int) ($info[1] ?? 0);
        $jenis = $info[2] ?? 0;

        if ($lebar <= 0 || $tinggi <= 0 || ! in_array($jenis, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new KontenException(self::PESAN_BUKAN_GAMBAR);
        }

        if ((float) $lebar * (float) $tinggi > self::MAKS_PIKSEL) {
            throw new KontenException(self::PESAN_TERLALU_BESAR);
        }

        $orientasi = $jenis === IMAGETYPE_JPEG ? self::bacaOrientasiExif($pathAsli) : 1;

        $isiWebp = self::jalankanAman(static fn (): string => self::olahKeWebp($pathAsli, $jenis, $orientasi));
        $path = $direktori.'/'.Str::random(40).'.webp';

        if (! Storage::disk('local')->put($path, $isiWebp)) {
            throw new KontenException(self::PESAN_BUKAN_GAMBAR);
        }

        return $path;
    }

    private static function bacaOrientasiExif(string $path): int
    {
        if (! function_exists('exif_read_data')) {
            return 1;
        }

        $exif = self::jalankanAman(static fn (): mixed => exif_read_data($path));
        if (! is_array($exif)) {
            return 1;
        }

        $orientasi = $exif['Orientation'] ?? 1;

        return is_numeric($orientasi) ? (int) $orientasi : 1;
    }

    private static function olahKeWebp(string $pathAsli, int $jenis, int $orientasi): string
    {
        $gambar = null;
        $tujuan = null;

        try {
            $gambar = match ($jenis) {
                IMAGETYPE_JPEG => imagecreatefromjpeg($pathAsli),
                IMAGETYPE_PNG => imagecreatefrompng($pathAsli),
                IMAGETYPE_WEBP => imagecreatefromwebp($pathAsli),
                default => false,
            };

            if (! $gambar instanceof GdImage) {
                throw new KontenException(self::PESAN_BUKAN_GAMBAR);
            }

            if (! imageistruecolor($gambar) && ! imagepalettetotruecolor($gambar)) {
                throw new KontenException(self::PESAN_BUKAN_GAMBAR);
            }

            $lebarAsli = imagesx($gambar);
            $tinggiAsli = imagesy($gambar);

            if (max($lebarAsli, $tinggiAsli) > self::SISI_MAKS) {
                if ($lebarAsli >= $tinggiAsli) {
                    $lebarBaru = self::SISI_MAKS;
                    $tinggiBaru = max(1, (int) round($tinggiAsli * self::SISI_MAKS / $lebarAsli));
                } else {
                    $tinggiBaru = self::SISI_MAKS;
                    $lebarBaru = max(1, (int) round($lebarAsli * self::SISI_MAKS / $tinggiAsli));
                }

                $tujuan = imagecreatetruecolor($lebarBaru, $tinggiBaru);
                if (! $tujuan instanceof GdImage) {
                    throw new KontenException(self::PESAN_BUKAN_GAMBAR);
                }

                imagealphablending($tujuan, false);
                imagesavealpha($tujuan, true);
                $transparan = imagecolorallocatealpha($tujuan, 0, 0, 0, 127);
                imagefilledrectangle($tujuan, 0, 0, $lebarBaru - 1, $tinggiBaru - 1, $transparan === false ? 0 : $transparan);

                if (! imagecopyresampled($tujuan, $gambar, 0, 0, 0, 0, $lebarBaru, $tinggiBaru, $lebarAsli, $tinggiAsli)) {
                    throw new KontenException(self::PESAN_BUKAN_GAMBAR);
                }

                $gambar = $tujuan;
                $tujuan = null;
            } else {
                imagealphablending($gambar, false);
                imagesavealpha($gambar, true);
            }

            // Putar EXIF setelah diperkecil agar gambar 24 MP tidak memakan dua buffer penuh di memori.
            $gambar = self::terapkanOrientasiExif($gambar, $orientasi);

            return self::encodeWebp($gambar);
        } finally {
            // Lepaskan referensi GdImage agar memori GD langsung dibebaskan di PHP 8.4.
            $gambar = null;
            $tujuan = null;
        }
    }

    private static function terapkanOrientasiExif(GdImage $gambar, int $orientasi): GdImage
    {
        return match ($orientasi) {
            2 => self::balik($gambar, IMG_FLIP_HORIZONTAL),
            3 => self::putar($gambar, 180),
            4 => self::balik($gambar, IMG_FLIP_VERTICAL),
            5 => self::balik(self::putar($gambar, -90), IMG_FLIP_HORIZONTAL),
            6 => self::putar($gambar, -90),
            7 => self::balik(self::putar($gambar, 90), IMG_FLIP_HORIZONTAL),
            8 => self::putar($gambar, 90),
            default => $gambar,
        };
    }

    private static function balik(GdImage $gambar, int $mode): GdImage
    {
        imageflip($gambar, $mode);

        return $gambar;
    }

    private static function putar(GdImage $sumber, float $sudut): GdImage
    {
        imagealphablending($sumber, false);
        imagesavealpha($sumber, true);
        $transparan = imagecolorallocatealpha($sumber, 0, 0, 0, 127);

        $hasil = imagerotate($sumber, $sudut, $transparan === false ? 0 : $transparan);
        if (! $hasil instanceof GdImage) {
            throw new KontenException(self::PESAN_BUKAN_GAMBAR);
        }

        imagealphablending($hasil, false);
        imagesavealpha($hasil, true);

        return $hasil;
    }

    private static function encodeWebp(GdImage $gambar): string
    {
        ob_start();
        try {
            $berhasil = imagewebp($gambar, null, self::KUALITAS_WEBP);
            $isi = ob_get_clean();
        } catch (Throwable $e) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }

            throw $e;
        }

        if (! $berhasil || ! is_string($isi) || $isi === '') {
            throw new KontenException(self::PESAN_BUKAN_GAMBAR);
        }

        return $isi;
    }

    /**
     * Menjalankan panggilan GD/EXIF agar galat atau warning tidak berubah menjadi HTTP 500.
     *
     * @template T
     *
     * @param  callable(): T  $aksi
     * @return T
     */
    private static function jalankanAman(callable $aksi): mixed
    {
        set_error_handler(static fn (): bool => true);

        try {
            return $aksi();
        } catch (KontenException $e) {
            throw $e;
        } catch (Throwable) {
            throw new KontenException(self::PESAN_BUKAN_GAMBAR);
        } finally {
            restore_error_handler();
        }
    }
}

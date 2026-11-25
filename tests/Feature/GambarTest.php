<?php

namespace Tests\Feature;

use App\Exceptions\KontenException;
use App\Support\Gambar;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GambarTest extends TestCase
{
    /** @var array<int, string> */
    private array $berkasSementara = [];

    protected function tearDown(): void
    {
        foreach ($this->berkasSementara as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->berkasSementara = [];

        parent::tearDown();
    }

    public function test_simpan_jpeg_dan_perkecil_sisi_terpanjang_ke_1600(): void
    {
        Storage::fake('local');

        $jpegBesar = $this->buatUploadedJpeg(3000, 2000, 'besar.jpg');
        $path = Gambar::simpan($jpegBesar, 'kegiatan');

        $this->assertMatchesRegularExpression('/^kegiatan\/[A-Za-z0-9]{40}\.webp$/', $path);
        Storage::disk('local')->assertExists($path);

        $bytes = Storage::disk('local')->get($path);
        $info = getimagesizefromstring($bytes);
        $this->assertIsArray($info);
        $this->assertSame(1600, $info[0]);
        $this->assertSame(1067, $info[1]);
        $this->assertSame(IMAGETYPE_WEBP, $info[2]);

        $jpegPotret = $this->buatUploadedJpeg(2000, 3000, 'potret.jpg');
        $pathPotret = Gambar::simpan($jpegPotret, 'kegiatan');
        $infoPotret = getimagesizefromstring(Storage::disk('local')->get($pathPotret));
        $this->assertIsArray($infoPotret);
        $this->assertSame(1067, $infoPotret[0]);
        $this->assertSame(1600, $infoPotret[1]);
        $this->assertSame(IMAGETYPE_WEBP, $infoPotret[2]);

        $jpegKecil = $this->buatUploadedJpeg(800, 600, 'kecil.jpg');
        $pathKecil = Gambar::simpan($jpegKecil, 'kabar');
        $this->assertMatchesRegularExpression('/^kabar\/[A-Za-z0-9]{40}\.webp$/', $pathKecil);
        $infoKecil = getimagesizefromstring(Storage::disk('local')->get($pathKecil));
        $this->assertIsArray($infoKecil);
        $this->assertSame(800, $infoKecil[0]);
        $this->assertSame(600, $infoKecil[1]);
    }

    public function test_simpan_png_menjaga_transparansi(): void
    {
        Storage::fake('local');

        $im = imagecreatetruecolor(400, 300);
        imagealphablending($im, false);
        imagesavealpha($im, true);
        $transparan = imagecolorallocatealpha($im, 0, 0, 0, 127);
        $merah = imagecolorallocatealpha($im, 220, 40, 40, 0);
        imagefilledrectangle($im, 0, 0, 399, 299, $transparan);
        imagefilledrectangle($im, 100, 75, 299, 224, $merah);

        $tmp = $this->buatPathSementara();
        imagepng($im, $tmp);
        $im = null;

        $berkas = new UploadedFile($tmp, 'logo.png', 'image/png', null, true);
        $path = Gambar::simpan($berkas, 'kegiatan');

        $this->assertMatchesRegularExpression('/^kegiatan\/[A-Za-z0-9]{40}\.webp$/', $path);
        Storage::disk('local')->assertExists($path);

        $bytes = Storage::disk('local')->get($path);
        $hasil = imagecreatefromstring($bytes);
        $this->assertInstanceOf(GdImage::class, $hasil);
        $this->assertSame(400, imagesx($hasil));
        $this->assertSame(300, imagesy($hasil));

        $alphaSudut = (imagecolorat($hasil, 10, 10) >> 24) & 0x7F;
        $rgbaTengah = imagecolorat($hasil, 200, 150);
        $alphaTengah = ($rgbaTengah >> 24) & 0x7F;
        $merahTengah = ($rgbaTengah >> 16) & 0xFF;

        $this->assertGreaterThanOrEqual(120, $alphaSudut);
        $this->assertSame(0, $alphaTengah);
        $this->assertGreaterThan(180, $merahTengah);

        $hasil = null;

        // PNG palet terindeks dengan transparansi juga terjaga.
        $palet = imagecreate(120, 120);
        $bgTransparan = imagecolorallocate($palet, 0, 0, 0);
        imagecolortransparent($palet, $bgTransparan);
        $hijau = imagecolorallocate($palet, 30, 160, 80);
        imagefilledrectangle($palet, 30, 30, 89, 89, $hijau);

        $tmpPalet = $this->buatPathSementara();
        imagepng($palet, $tmpPalet);
        $palet = null;

        $pathPalet = Gambar::simpan(new UploadedFile($tmpPalet, 'palet.png', 'image/png', null, true), 'kabar');
        $hasilPalet = imagecreatefromstring(Storage::disk('local')->get($pathPalet));
        $this->assertInstanceOf(GdImage::class, $hasilPalet);
        $this->assertGreaterThanOrEqual(120, (imagecolorat($hasilPalet, 5, 5) >> 24) & 0x7F);
        $this->assertSame(0, (imagecolorat($hasilPalet, 60, 60) >> 24) & 0x7F);
        $hasilPalet = null;
    }

    public function test_simpan_webp_asli_diterima(): void
    {
        Storage::fake('local');

        $im = imagecreatetruecolor(1000, 500);
        $warna = imagecolorallocate($im, 40, 100, 180);
        imagefilledrectangle($im, 0, 0, 999, 499, $warna);

        $tmp = $this->buatPathSementara();
        imagewebp($im, $tmp, 90);
        $im = null;

        $path = Gambar::simpan(new UploadedFile($tmp, 'poster.webp', 'image/webp', null, true), 'kabar');

        $this->assertMatchesRegularExpression('/^kabar\/[A-Za-z0-9]{40}\.webp$/', $path);
        Storage::disk('local')->assertExists($path);
        $info = getimagesizefromstring(Storage::disk('local')->get($path));
        $this->assertIsArray($info);
        $this->assertSame(1000, $info[0]);
        $this->assertSame(500, $info[1]);
        $this->assertSame(IMAGETYPE_WEBP, $info[2]);
    }

    public function test_putar_sesuai_exif_dan_hapus_data_lokasi(): void
    {
        Storage::fake('local');

        // Gambar disimpan 400x200: separuh atas merah, separuh bawah biru.
        // Dengan EXIF orientasi 6, tampilan tegak memutar 90° searah jarum jam menjadi 200x400:
        // sisi kanan merah, sisi kiri biru.
        $im = imagecreatetruecolor(400, 200);
        $merah = imagecolorallocate($im, 230, 30, 30);
        $biru = imagecolorallocate($im, 30, 60, 230);
        imagefilledrectangle($im, 0, 0, 399, 99, $merah);
        imagefilledrectangle($im, 0, 100, 399, 199, $biru);

        ob_start();
        imagejpeg($im, null, 90);
        $jpegAsli = (string) ob_get_clean();
        $im = null;

        $jpegDenganExif = $this->sisipkanExifOrientasiDanGps($jpegAsli, 6);
        $tmp = $this->buatPathSementara();
        file_put_contents($tmp, $jpegDenganExif);

        $exifAsli = @exif_read_data($tmp);
        $this->assertIsArray($exifAsli);
        $this->assertSame(6, $exifAsli['Orientation'] ?? null);
        $this->assertSame('S', $exifAsli['GPSLatitudeRef'] ?? null);

        $path = Gambar::simpan(new UploadedFile($tmp, 'kamera.jpg', 'image/jpeg', null, true), 'kegiatan');
        $bytesHasil = Storage::disk('local')->get($path);

        $this->assertStringNotContainsString('Exif', $bytesHasil);
        $this->assertStringNotContainsString('GPSLatitude', $bytesHasil);

        $hasil = imagecreatefromstring($bytesHasil);
        $this->assertInstanceOf(GdImage::class, $hasil);
        $this->assertSame(200, imagesx($hasil));
        $this->assertSame(400, imagesy($hasil));

        $rgbKanan = imagecolorat($hasil, 170, 200);
        $this->assertGreaterThan(180, ($rgbKanan >> 16) & 0xFF);
        $this->assertLessThan(80, $rgbKanan & 0xFF);

        $rgbKiri = imagecolorat($hasil, 30, 200);
        $this->assertGreaterThan(180, $rgbKiri & 0xFF);
        $this->assertLessThan(80, ($rgbKiri >> 16) & 0xFF);

        $hasil = null;
    }

    public function test_berkas_bukan_gambar_atau_rusak_ditolak(): void
    {
        Storage::fake('local');

        $tmpTeks = $this->buatPathSementara();
        file_put_contents($tmpTeks, 'bukan gambar sama sekali');

        try {
            Gambar::simpan(new UploadedFile($tmpTeks, 'palsu.jpg', 'image/jpeg', null, true), 'kegiatan');
            $this->fail('Seharusnya melempar KontenException untuk berkas teks bernama .jpg.');
        } catch (KontenException $e) {
            $this->assertSame('Berkas bukan gambar JPG, PNG, atau WebP yang bisa dibaca.', $e->getMessage());
        }

        // GIF asli dengan ekstensi .jpg juga ditolak.
        $gif = imagecreatetruecolor(50, 50);
        $tmpGif = $this->buatPathSementara();
        imagegif($gif, $tmpGif);
        $gif = null;

        try {
            Gambar::simpan(new UploadedFile($tmpGif, 'animasi.jpg', 'image/jpeg', null, true), 'kegiatan');
            $this->fail('Seharusnya melempar KontenException untuk GIF.');
        } catch (KontenException $e) {
            $this->assertSame('Berkas bukan gambar JPG, PNG, atau WebP yang bisa dibaca.', $e->getMessage());
        }

        // PNG ber-header sah 100x100 namun data korup tidak boleh memicu 500.
        $tmpRusak = $this->buatPathSementara();
        file_put_contents($tmpRusak, $this->buatHeaderPng(100, 100).'data-korup-bukan-idat');

        try {
            Gambar::simpan(new UploadedFile($tmpRusak, 'rusak.png', 'image/png', null, true), 'kegiatan');
            $this->fail('Seharusnya melempar KontenException untuk gambar rusak.');
        } catch (KontenException $e) {
            $this->assertSame('Berkas bukan gambar JPG, PNG, atau WebP yang bisa dibaca.', $e->getMessage());
        }

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_gambar_lebih_dari_24_megapiksel_ditolak(): void
    {
        Storage::fake('local');

        $tmp = $this->buatPathSementara();
        $iend = pack('N', 0).'IEND'.pack('N', crc32('IEND'));
        file_put_contents($tmp, $this->buatHeaderPng(5000, 5000).$iend);

        try {
            Gambar::simpan(new UploadedFile($tmp, 'raksasa.png', 'image/png', null, true), 'kegiatan');
            $this->fail('Seharusnya melempar KontenException untuk gambar > 24 megapiksel.');
        } catch (KontenException $e) {
            $this->assertSame('Gambar terlalu besar. Paling besar 24 megapiksel.', $e->getMessage());
        }

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_batas_unggah_php_ini(): void
    {
        $this->assertSame('12M', ini_get('upload_max_filesize'));
        $this->assertSame('16M', ini_get('post_max_size'));
        $this->assertSame('256M', ini_get('memory_limit'));
    }

    public function test_jpeg_24_megapiksel_orientasi_6_berhasil_dalam_batas_memori_256m(): void
    {
        Storage::fake('local');

        $im = imagecreatetruecolor(6000, 4000);
        $merah = imagecolorallocate($im, 230, 30, 30);
        $biru = imagecolorallocate($im, 30, 60, 230);
        imagefilledrectangle($im, 0, 0, 5999, 1999, $merah);
        imagefilledrectangle($im, 0, 2000, 5999, 3999, $biru);

        ob_start();
        imagejpeg($im, null, 75);
        $jpegAsli = (string) ob_get_clean();
        $im = null;

        $jpegDenganExif = $this->sisipkanExifOrientasiDanGps($jpegAsli, 6);
        $jpegAsli = '';

        $tmp = $this->buatPathSementara();
        file_put_contents($tmp, $jpegDenganExif);
        $jpegDenganExif = '';
        gc_collect_cycles();

        $batasMemoriAsli = ini_get('memory_limit');
        ini_set('memory_limit', '256M');

        try {
            $this->assertSame('256M', ini_get('memory_limit'));
            $memoriAwal = memory_get_usage();
            memory_reset_peak_usage();

            $path = Gambar::simpan(new UploadedFile($tmp, 'kamera-24mp.jpg', 'image/jpeg', null, true), 'kegiatan');
            $puncakMemori = memory_get_peak_usage();
        } finally {
            if (is_string($batasMemoriAsli) && $batasMemoriAsli !== '') {
                ini_set('memory_limit', $batasMemoriAsli);
            }
        }

        // Memperkecil 24 MP sebelum memutar EXIF menjaga lonjakan puncak jauh di bawah 2x buffer 24 MP.
        $this->assertLessThan(150 * 1024 * 1024, $puncakMemori - $memoriAwal);

        Storage::disk('local')->assertExists($path);
        $bytesHasil = Storage::disk('local')->get($path);
        $this->assertStringNotContainsString('Exif', $bytesHasil);
        $this->assertStringNotContainsString('GPSLatitude', $bytesHasil);

        $hasil = imagecreatefromstring($bytesHasil);
        $this->assertInstanceOf(GdImage::class, $hasil);
        $this->assertSame(1067, imagesx($hasil));
        $this->assertSame(1600, imagesy($hasil));

        $rgbKanan = imagecolorat($hasil, 900, 800);
        $this->assertGreaterThan(180, ($rgbKanan >> 16) & 0xFF);
        $this->assertLessThan(80, $rgbKanan & 0xFF);

        $rgbKiri = imagecolorat($hasil, 160, 800);
        $this->assertGreaterThan(180, $rgbKiri & 0xFF);
        $this->assertLessThan(80, ($rgbKiri >> 16) & 0xFF);

        $hasil = null;
    }

    private function buatUploadedJpeg(int $lebar, int $tinggi, string $nama): UploadedFile
    {
        $im = imagecreatetruecolor($lebar, $tinggi);
        $warna = imagecolorallocate($im, 60, 120, 90);
        imagefilledrectangle($im, 0, 0, $lebar - 1, $tinggi - 1, $warna);

        $tmp = $this->buatPathSementara();
        imagejpeg($im, $tmp, 85);
        $im = null;

        return new UploadedFile($tmp, $nama, 'image/jpeg', null, true);
    }

    private function buatPathSementara(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'mbp_gambar_');
        $this->assertIsString($path);
        $this->berkasSementara[] = $path;

        return $path;
    }

    private function buatHeaderPng(int $lebar, int $tinggi): string
    {
        $ihdrData = pack('NNCCCCC', $lebar, $tinggi, 8, 2, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n"
            .pack('N', 13)
            .'IHDR'
            .$ihdrData
            .pack('N', crc32('IHDR'.$ihdrData));
    }

    private function sisipkanExifOrientasiDanGps(string $jpegBytes, int $orientasi): string
    {
        $gpsIfd = pack('v', 1)
            .pack('vvVV', 0x0001, 2, 2, 0x00000053) // GPSLatitudeRef = "S\0"
            .pack('V', 0);

        $offsetGps = 8 + 2 + (2 * 12) + 4;
        $ifd0 = pack('v', 2)
            .pack('vvVv', 0x0112, 3, 1, $orientasi)."\x00\x00"
            .pack('vvVV', 0x8825, 4, 1, $offsetGps)
            .pack('V', 0);

        $tiff = "II\x2A\x00".pack('V', 8).$ifd0.$gpsIfd;
        $exifPayload = "Exif\x00\x00".$tiff;
        $app1 = "\xFF\xE1".pack('n', 2 + strlen($exifPayload)).$exifPayload;

        return substr($jpegBytes, 0, 2).$app1.substr($jpegBytes, 2);
    }
}

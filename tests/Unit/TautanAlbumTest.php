<?php

namespace Tests\Unit;

use App\Rules\TautanAlbum;
use Illuminate\Contracts\Validation\ValidationRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TautanAlbumTest extends TestCase
{
    public function test_mengimplementasikan_validation_rule(): void
    {
        $this->assertInstanceOf(ValidationRule::class, new TautanAlbum);
    }

    #[DataProvider('tautanSahProvider')]
    public function test_tautan_album_sah_diterima(string $url): void
    {
        $galat = null;
        (new TautanAlbum)->validate('tautan_album', $url, function (string $pesan) use (&$galat): void {
            $galat = $pesan;
        });

        $this->assertNull($galat);
    }

    #[DataProvider('tautanDitolakProvider')]
    public function test_tautan_album_tidak_sah_ditolak(mixed $url): void
    {
        $galat = null;
        (new TautanAlbum)->validate('tautan_album', $url, function (string $pesan) use (&$galat): void {
            $galat = $pesan;
        });

        $this->assertSame('Tautan album harus dari Google Photos atau Google Drive.', $galat);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function tautanSahProvider(): array
    {
        return [
            'photos.app.goo.gl' => ['https://photos.app.goo.gl/ContohAlbum123'],
            'photos.google.com share' => ['https://photos.google.com/share/AF1QipContoh?key=abc'],
            'drive.google.com folder' => ['https://drive.google.com/drive/folders/1AbCdEf?usp=sharing'],
            'host huruf kapital' => ['https://PHOTOS.GOOGLE.COM/album/contoh'],
        ];
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function tautanDitolakProvider(): array
    {
        return [
            'bukan string' => [['https://photos.google.com']],
            'string kosong' => [''],
            'http bukan https' => ['http://photos.google.com/share/abc'],
            'javascript scheme' => ['javascript:alert(1)'],
            'data scheme' => ['data:text/html,abc'],
            'tanpa skema' => ['photos.google.com/share/abc'],
            'host mirip akhiran evil' => ['https://photos.google.com.evil.test/share'],
            'host mirip awalan evil' => ['https://evilphotos.google.com/share'],
            'subdomain lain' => ['https://sub.photos.google.com/share'],
            'google docs' => ['https://docs.google.com/document/d/1'],
            'domain lain' => ['https://example.com/album'],
            'userinfo username' => ['https://user@photos.google.com/share/abc'],
            'userinfo user pass' => ['https://user:pass@drive.google.com/drive/folders/1'],
            'userinfo kosong' => ['https://@photos.google.com/share/abc'],
            'port eksplisit' => ['https://photos.google.com:443/share/abc'],
            'port kosong' => ['https://photos.google.com:/share/abc'],
            'spasi di tepi' => [' https://photos.google.com/share/abc'],
            'spasi di dalam' => ['https://photos.google.com/share abc'],
            'backslash' => ['https://photos.google.com\\evil.test'],
        ];
    }
}

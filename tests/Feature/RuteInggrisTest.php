<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RuteInggrisTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, int|string>  $param
     */
    #[DataProvider('rutePublikProvider')]
    public function test_rute_publik_memakai_path_inggris(string $nama, array $param, string $pathDiharapkan): void
    {
        $this->assertSame($pathDiharapkan, parse_url(route($nama, $param), PHP_URL_PATH));
    }

    /**
     * @return array<string, array{string, array<string, int|string>, string}>
     */
    public static function rutePublikProvider(): array
    {
        return [
            'profil' => ['profil', [], '/about'],
            'jadwal-sholat' => ['jadwal-sholat', [], '/prayer-times'],
            'keuangan' => ['keuangan', [], '/finance'],
            'keuangan.cetak' => ['keuangan.cetak', ['tahun' => 2026, 'bulan' => 10], '/finance/print/2026/10'],
            'keuangan.bukti' => ['keuangan.bukti', ['transaksi' => 12], '/finance/attachments/12'],
            'donasi' => ['donasi', [], '/donate'],
            'donasi.kampanye.gambar' => ['donasi.kampanye.gambar', ['kampanye' => 5], '/donate/campaigns/5/image'],
            'papan-sedekah' => ['papan-sedekah', [], '/donors'],
            'kegiatan' => ['kegiatan', [], '/events'],
            'kegiatan.detail' => ['kegiatan.detail', ['kegiatan' => 'kajian-subuh'], '/events/kajian-subuh'],
            'kegiatan.gambar' => ['kegiatan.gambar', ['kegiatan' => 'kajian-subuh'], '/events/kajian-subuh/image'],
            'kabar' => ['kabar', [], '/news'],
            'kabar.detail' => ['kabar.detail', ['kabar' => 'info-ramadhan'], '/news/info-ramadhan'],
            'kabar.gambar' => ['kabar.gambar', ['kabar' => 'info-ramadhan'], '/news/info-ramadhan/image'],
            'galeri' => ['galeri', [], '/gallery'],
            'kontak' => ['kontak', [], '/contact'],
            'struktur' => ['struktur', [], '/organization'],
            'privasi' => ['privasi', [], '/privacy'],
            'login' => ['login', [], '/login'],
            'logout' => ['logout', [], '/logout'],
        ];
    }

    public function test_path_lama_tidak_ada(): void
    {
        foreach ([
            '/profil',
            '/jadwal-sholat',
            '/keuangan',
            '/donasi',
            '/papan-sedekah',
            '/kegiatan',
            '/kabar',
            '/galeri',
            '/kontak',
            '/struktur-organisasi',
            '/kebijakan-privasi',
            '/masuk',
        ] as $pathLama) {
            $this->get($pathLama)->assertNotFound();
        }
    }
}

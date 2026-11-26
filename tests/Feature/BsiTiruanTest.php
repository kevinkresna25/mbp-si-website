<?php

namespace Tests\Feature;

use App\Models\SedekahQris;
use App\Support\Qris\BsiTiruan;
use App\Support\Qris\GerbangQris;
use App\Support\Qris\PayloadQris;
use InvalidArgumentException;
use Tests\TestCase;

class BsiTiruanTest extends TestCase
{
    public function test_qr_berisi_nominal_terkunci(): void
    {
        $sedekah = new SedekahQris([
            'nominal' => 50_000,
            'referensi' => 'SQ-01ABC',
        ]);

        $qr = (new BsiTiruan)->buatQr($sedekah);

        $this->assertStringContainsString('010212', $qr);
        $this->assertStringContainsString('540550000', $qr);
        $this->assertStringContainsString('5303360', $qr);
        $this->assertStringContainsString('5802ID', $qr);
        $this->assertStringContainsString('5923DEMO MASJID BUKIT PALMA', $qr);
        $this->assertStringContainsString('6008SURABAYA', $qr);

        $tags = $this->parseTlv($qr);

        $this->assertSame('01', $tags['00'] ?? null);
        $this->assertSame('12', $tags['01'] ?? null);
        $this->assertSame('8661', $tags['52'] ?? null);
        $this->assertSame('360', $tags['53'] ?? null);
        $this->assertSame('50000', $tags['54'] ?? null);
        $this->assertSame('ID', $tags['58'] ?? null);
        $this->assertSame('DEMO MASJID BUKIT PALMA', $tags['59'] ?? null);
        $this->assertSame('SURABAYA', $tags['60'] ?? null);

        $subTag26 = $this->parseTlv($tags['26'] ?? '');
        $this->assertSame('ID.CO.BSI.DEMO', $subTag26['00'] ?? null);
        $this->assertSame('9360000000000000000', $subTag26['01'] ?? null);

        $subTag62 = $this->parseTlv($tags['62'] ?? '');
        $this->assertSame('SQ-01ABC', $subTag62['05'] ?? null);

        $this->assertSame('63', (string) array_key_last($tags));
        $this->assertMatchesRegularExpression('/^[0-9A-F]{4}$/', $tags['63'] ?? '');
        $this->assertSame(PayloadQris::crc16(substr($qr, 0, -4)), substr($qr, -4));
    }

    public function test_gerbang_terikat_ke_bsi_tiruan(): void
    {
        config(['qris.gerbang' => 'tiruan']);

        $this->assertInstanceOf(BsiTiruan::class, app(GerbangQris::class));

        config(['qris.gerbang' => 'bsi']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Gerbang QRIS tidak dikenal.');

        app(GerbangQris::class);
    }

    /**
     * @return array<int|string, string>
     */
    private function parseTlv(string $data): array
    {
        $hasil = [];
        $posisi = 0;
        $panjangTotal = strlen($data);

        while ($posisi < $panjangTotal) {
            $tag = substr($data, $posisi, 2);
            $panjang = (int) substr($data, $posisi + 2, 2);
            $nilai = substr($data, $posisi + 4, $panjang);
            $hasil[$tag] = $nilai;
            $posisi += 4 + $panjang;
        }

        $this->assertSame($panjangTotal, $posisi);

        return $hasil;
    }
}

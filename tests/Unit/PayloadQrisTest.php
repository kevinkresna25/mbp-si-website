<?php

namespace Tests\Unit;

use App\Support\Qris\PayloadQris;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PayloadQrisTest extends TestCase
{
    public function test_crc16_vektor_baku(): void
    {
        $this->assertSame('29B1', PayloadQris::crc16('123456789'));
        $this->assertSame('FFFF', PayloadQris::crc16(''));
    }

    public function test_susun_menambah_crc_valid(): void
    {
        $hasil = PayloadQris::susun([
            '00' => '01',
            '01' => '12',
        ]);

        $this->assertSame('0002010102126304', substr($hasil, 0, -4));
        $this->assertMatchesRegularExpression('/6304[0-9A-F]{4}$/', $hasil);
        $this->assertSame(PayloadQris::crc16(substr($hasil, 0, -4)), substr($hasil, -4));

        $terurut = PayloadQris::susun([
            '52' => '8661',
            '01' => '12',
            '00' => '01',
        ]);

        $this->assertStringStartsWith('000201010212520486616304', $terurut);
        $this->assertSame(PayloadQris::crc16(substr($terurut, 0, -4)), substr($terurut, -4));
    }

    public function test_tlv_menolak_nilai_terlalu_panjang(): void
    {
        $tepat = str_repeat('A', 99);
        $this->assertSame('5999'.$tepat, PayloadQris::tlv('59', $tepat));

        try {
            PayloadQris::tlv('59', str_repeat('é', 50));
            $this->fail('Nilai UTF-8 100 byte seharusnya ditolak.');
        } catch (InvalidArgumentException) {
        }

        $this->expectException(InvalidArgumentException::class);

        PayloadQris::tlv('59', str_repeat('A', 100));
    }

    public function test_urai_membaca_tag_dan_memeriksa_crc(): void
    {
        $masukan = $this->tagQrisStatisContoh();
        $statis = PayloadQris::susun($masukan);

        $hasil = PayloadQris::urai($statis);

        $this->assertSame($masukan, $hasil);
        $this->assertArrayNotHasKey('63', $hasil);
    }

    public function test_urai_menolak_crc_salah(): void
    {
        $statis = PayloadQris::susun($this->tagQrisStatisContoh());
        $pengganti = substr($statis, -1) === '0' ? '1' : '0';
        $rusak = substr($statis, 0, -1).$pengganti;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Teks QRIS tidak valid.');

        PayloadQris::urai($rusak);
    }

    public function test_urai_menolak_teks_rusak(): void
    {
        $panjangMelebihiSisa = '0005016304'.PayloadQris::crc16('0005016304');
        $nonAngka = 'ab02126304'.PayloadQris::crc16('ab02126304');

        foreach (['abc', '', $panjangMelebihiSisa, $nonAngka] as $teksRusak) {
            try {
                PayloadQris::urai($teksRusak);
                $this->fail("Seharusnya menolak teks QRIS rusak: {$teksRusak}");
            } catch (InvalidArgumentException $e) {
                $this->assertSame('Teks QRIS tidak valid.', $e->getMessage());
            }
        }
    }

    public function test_dari_statis(): void
    {
        $tagStatis = $this->tagQrisStatisContoh();
        $statis = PayloadQris::susun($tagStatis);

        $dinamis = PayloadQris::dariStatis($statis, 25_000);

        $this->assertMatchesRegularExpression('/6304[0-9A-F]{4}$/', $dinamis);
        $this->assertSame(PayloadQris::crc16(substr($dinamis, 0, -4)), substr($dinamis, -4));

        $hasil = PayloadQris::urai($dinamis);

        $this->assertSame('01', $hasil['00'] ?? null);
        $this->assertSame('12', $hasil['01'] ?? null);
        $this->assertSame('25000', $hasil['54'] ?? null);

        foreach (['26', '51', '52', '53', '58', '59', '60', '61'] as $tagTetap) {
            $this->assertSame($tagStatis[$tagTetap], $hasil[$tagTetap] ?? null);
        }

        foreach (['55', '56', '57', '62', '63'] as $tagDibuang) {
            $this->assertArrayNotHasKey($tagDibuang, $hasil);
        }
    }

    public function test_dari_statis_menolak_yang_bukan_statis(): void
    {
        $tagDinamis = $this->tagQrisStatisContoh();
        $tagDinamis['01'] = '12';
        $dinamis = PayloadQris::susun($tagDinamis);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Teks ini bukan QRIS statis.');

        PayloadQris::dariStatis($dinamis, 25_000);
    }

    public function test_dari_statis_membuang_tip_dan_nominal_lama(): void
    {
        $tagStatis = $this->tagQrisStatisContoh();
        $tagStatis['54'] = '1000';
        $tagStatis['55'] = '01';
        $tagStatis['56'] = '500';
        $tagStatis['57'] = '10';
        $tagStatis['62'] = PayloadQris::tlv('05', 'REF-LAMA');

        $statis = PayloadQris::susun($tagStatis);
        $dinamis = PayloadQris::dariStatis($statis, 75_000);
        $hasil = PayloadQris::urai($dinamis);

        $this->assertSame('12', $hasil['01'] ?? null);
        $this->assertSame('75000', $hasil['54'] ?? null);
        $this->assertArrayNotHasKey('55', $hasil);
        $this->assertArrayNotHasKey('56', $hasil);
        $this->assertArrayNotHasKey('57', $hasil);
        $this->assertArrayNotHasKey('62', $hasil);
    }

    /**
     * @return array<int|string, string>
     */
    private function tagQrisStatisContoh(): array
    {
        return [
            '00' => '01',
            '01' => '11',
            '26' => PayloadQris::tlv('00', 'ID.CO.BANKBSI.WWW')
                .PayloadQris::tlv('01', '936004510000000001')
                .PayloadQris::tlv('02', '000000000000001')
                .PayloadQris::tlv('03', 'URE'),
            '51' => PayloadQris::tlv('00', 'ID.CO.QRIS.WWW')
                .PayloadQris::tlv('02', 'ID0000000000001')
                .PayloadQris::tlv('03', 'URE'),
            '52' => '8661',
            '53' => '360',
            '58' => 'ID',
            '59' => 'MASJID CONTOH',
            '60' => 'SURABAYA',
            '61' => '60000',
        ];
    }
}

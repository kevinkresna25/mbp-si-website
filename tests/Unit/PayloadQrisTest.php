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
}

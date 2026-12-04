<?php

namespace Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NamaHariTest extends TestCase
{
    public function test_hari_minggu_ditulis_ahad_lengkap_maupun_singkat(): void
    {
        // 2026-12-06 adalah hari Minggu.
        $ahad = CarbonImmutable::create(2026, 12, 6, 9, 0, 0, 'Asia/Jakarta');

        $this->assertSame('Ahad', $ahad->locale('id')->translatedFormat('D'));
        $this->assertSame('Ahad, 6 Desember', $ahad->locale('id')->translatedFormat('l, j F'));

        // Tanpa locale eksplisit: memakai locale aplikasi.
        $this->assertSame('Ahad Ahad', $ahad->translatedFormat('D l'));
        $this->assertSame('Ahad', Carbon::create(2026, 12, 6)->translatedFormat('D'));

        // Hari lain tidak berubah.
        $this->assertSame('Sen Senin', $ahad->addDay()->locale('id')->translatedFormat('D l'));
    }
}

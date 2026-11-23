<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_put_and_get(): void
    {
        $koreksi = [
            'subuh' => 2,
            'terbit' => -2,
            'dzuhur' => 2,
            'ashar' => 2,
            'maghrib' => 2,
            'isya' => 2,
        ];

        Setting::put('jadwal_sholat.koreksi', $koreksi);

        $this->assertSame($koreksi, Setting::get('jadwal_sholat.koreksi'));

        $updated = [
            'subuh' => 3,
            'terbit' => -1,
            'dzuhur' => 1,
            'ashar' => 0,
            'maghrib' => 4,
            'isya' => 2,
        ];

        Setting::put('jadwal_sholat.koreksi', $updated);

        $this->assertSame($updated, Setting::get('jadwal_sholat.koreksi'));
        $this->assertSame(1, Setting::query()->count());

        Setting::put('masjid.tahun_berdiri', 2008);
        Setting::put('masjid.kosong', []);
        Setting::put('masjid.nol', 0);

        $this->assertSame(2008, Setting::get('masjid.tahun_berdiri'));
        $this->assertSame([], Setting::get('masjid.kosong', ['fallback']));
        $this->assertSame(0, Setting::get('masjid.nol', 99));
    }

    public function test_get_default(): void
    {
        $this->assertNull(Setting::get('kunci.belum_ada'));
        $this->assertSame(['bawaan' => true], Setting::get('kunci.belum_ada', ['bawaan' => true]));
        $this->assertSame('default-teks', Setting::get('kunci.lain', 'default-teks'));
    }
}

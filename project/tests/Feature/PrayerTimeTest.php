<?php

namespace Tests\Feature;

use App\Models\PrayerTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrayerTimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_prayer_time_date_is_stored_without_time_component(): void
    {
        PrayerTime::create([
            'tanggal' => '2026-11-09',
            'subuh' => '04:29:00',
            'terbit' => '05:33:00',
            'dzuhur' => '11:39:00',
            'ashar' => '14:59:00',
            'maghrib' => '17:43:00',
            'isya' => '18:56:00',
            'imsak' => '04:19:00',
        ]);

        $this->assertSame('2026-11-09', PrayerTime::first()->getRawOriginal('tanggal'));
        $this->assertSame(1, PrayerTime::where('tanggal', '2026-11-09')->count());
    }
}

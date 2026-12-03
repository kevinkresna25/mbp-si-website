<?php

namespace Tests\Unit;

use App\Models\Setting;
use App\Support\JadwalSholat;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalSholatTest extends TestCase
{
    use RefreshDatabase;

    public function test_matches_kemenag_reference_dates(): void
    {
        Setting::put('jadwal_sholat.koreksi', [
            'subuh' => 0,
            'terbit' => 0,
            'dzuhur' => 0,
            'ashar' => 0,
            'maghrib' => 0,
            'isya' => 0,
        ]);

        $references = [
            '2026-11-23' => [
                'subuh' => '03:38',
                'terbit' => '05:01',
                'dzuhur' => '11:16',
                'ashar' => '14:40',
                'maghrib' => '17:30',
                'isya' => '18:45',
            ],
            '2026-06-21' => [
                'subuh' => '04:16',
                'terbit' => '05:40',
                'dzuhur' => '11:31',
                'ashar' => '14:52',
                'maghrib' => '17:22',
                'isya' => '18:37',
            ],
            '2026-12-21' => [
                'subuh' => '03:45',
                'terbit' => '05:11',
                'dzuhur' => '11:27',
                'ashar' => '14:55',
                'maghrib' => '17:44',
                'isya' => '19:00',
            ],
        ];

        $expectedKeys = ['imsak', 'subuh', 'terbit', 'dzuhur', 'ashar', 'maghrib', 'isya'];

        foreach ($references as $date => $expected) {
            $jadwal = JadwalSholat::hari(CarbonImmutable::parse($date, 'Asia/Jakarta'));

            $this->assertSame($expectedKeys, array_keys($jadwal));

            foreach ($jadwal as $time) {
                $this->assertMatchesRegularExpression('/^\d{2}:\d{2}$/', $time);
            }

            foreach ($expected as $waktu => $expectedTime) {
                $this->assertWithinOneMinute($expectedTime, $jadwal[$waktu], "{$date} {$waktu}");
            }
        }
    }

    public function test_imsak_is_ten_minutes_before_subuh(): void
    {
        $defaultJadwal = JadwalSholat::hari(CarbonImmutable::parse('2026-11-23', 'Asia/Jakarta'));
        $this->assertSame(
            $this->toMinutes($defaultJadwal['subuh']) - 10,
            $this->toMinutes($defaultJadwal['imsak']),
        );

        Setting::put('jadwal_sholat.koreksi', [
            'subuh' => 5,
            'terbit' => 0,
            'dzuhur' => 0,
            'ashar' => 0,
            'maghrib' => 0,
            'isya' => 0,
        ]);

        $customJadwal = JadwalSholat::hari(CarbonImmutable::parse('2026-11-23', 'Asia/Jakarta'));
        $this->assertSame(
            $this->toMinutes($customJadwal['subuh']) - 10,
            $this->toMinutes($customJadwal['imsak']),
        );
    }

    public function test_default_koreksi_is_applied(): void
    {
        $this->assertSame(0, Setting::query()->count());

        $jadwal = JadwalSholat::hari(CarbonImmutable::parse('2026-11-23', 'Asia/Jakarta'));

        $this->assertWithinOneMinute('11:18', $jadwal['dzuhur'], '2026-11-23 dzuhur dengan ihtiyat default');
        $this->assertWithinOneMinute('03:40', $jadwal['subuh'], '2026-11-23 subuh dengan ihtiyat default');
        $this->assertWithinOneMinute('04:59', $jadwal['terbit'], '2026-11-23 terbit dengan ihtiyat default');
    }

    public function test_month_has_all_days(): void
    {
        $february = JadwalSholat::bulan(2026, 2);

        $this->assertCount(28, $february);
        $this->assertSame('2026-02-01', array_key_first($february));
        $this->assertSame('2026-02-28', array_key_last($february));

        $expectedKeys = ['imsak', 'subuh', 'terbit', 'dzuhur', 'ashar', 'maghrib', 'isya'];

        for ($day = 1; $day <= 28; $day++) {
            $key = sprintf('2026-02-%02d', $day);
            $this->assertArrayHasKey($key, $february);
            $this->assertSame($expectedKeys, array_keys($february[$key]));
        }

        $november = JadwalSholat::bulan(2026, 11);
        $this->assertCount(30, $november);
        $this->assertSame(
            JadwalSholat::hari(CarbonImmutable::parse('2026-11-23', 'Asia/Jakarta')),
            $november['2026-11-23'],
        );
    }

    public function test_stored_koreksi_is_clamped(): void
    {
        $tanggal = CarbonImmutable::parse('2026-11-23', 'Asia/Jakarta');

        Setting::put('jadwal_sholat.koreksi', [
            'subuh' => 30,
            'terbit' => -30,
            'dzuhur' => 10,
            'ashar' => 2,
            'maghrib' => 2,
            'isya' => 2,
        ]);
        $expected = JadwalSholat::hari($tanggal);

        Setting::put('jadwal_sholat.koreksi', [
            'subuh' => 99,
            'terbit' => -99,
            'dzuhur' => '10',
            'imsak' => 25,
            'extra' => 25,
        ]);

        $this->assertSame($expected, JadwalSholat::hari($tanggal));
    }

    public function test_untuk_js_memetakan_tujuh_kunci_dari_hari(): void
    {
        $jadwal = JadwalSholat::hari(CarbonImmutable::parse('2026-11-23', 'Asia/Jakarta'));
        $hasil = JadwalSholat::untukJs($jadwal);

        $this->assertSame(
            ['imsak', 'subuh', 'terbit', 'zuhur', 'asar', 'maghrib', 'isya'],
            array_keys($hasil),
        );
        $this->assertSame([
            'imsak' => $jadwal['imsak'],
            'subuh' => $jadwal['subuh'],
            'terbit' => $jadwal['terbit'],
            'zuhur' => $jadwal['dzuhur'],
            'asar' => $jadwal['ashar'],
            'maghrib' => $jadwal['maghrib'],
            'isya' => $jadwal['isya'],
        ], $hasil);
    }

    private function assertWithinOneMinute(string $expected, string $actual, string $context): void
    {
        $diff = abs($this->toMinutes($actual) - $this->toMinutes($expected));

        $this->assertLessThanOrEqual(
            1,
            $diff,
            "{$context}: diharapkan {$expected} (±1 menit), tetapi mendapat {$actual}.",
        );
    }

    private function toMinutes(string $hhmm): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $hhmm));

        return ($hours * 60) + $minutes;
    }
}

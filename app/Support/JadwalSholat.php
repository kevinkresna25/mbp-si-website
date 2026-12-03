<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonImmutable;

class JadwalSholat
{
    private const string TIMEZONE = 'Asia/Jakarta';

    private const float ZONA = 7.0;

    private const float SUDUT_SUBUH = 20.0;

    private const float SUDUT_TERBIT_MAGHRIB = 0.833;

    private const float SUDUT_ISYA = 18.0;

    private const float FAKTOR_ASHAR = 1.0;

    private const int IMSAK_OFFSET_MENIT = 10;

    private const int MIN_KOREKSI_MENIT = -30;

    private const int MAX_KOREKSI_MENIT = 30;

    /**
     * @var array<string, int>
     */
    public const array DEFAULT_KOREKSI = [
        'subuh' => 2,
        'terbit' => -2,
        'dzuhur' => 2,
        'ashar' => 2,
        'maghrib' => 2,
        'isya' => 2,
    ];

    /**
     * Menghitung tujuh waktu harian (imsak sampai isya) untuk tanggal yang diberikan.
     *
     * @return array{imsak: string, subuh: string, terbit: string, dzuhur: string, ashar: string, maghrib: string, isya: string}
     */
    public static function hari(CarbonImmutable $tanggal): array
    {
        return self::hitungHari($tanggal->setTimezone(self::TIMEZONE), self::koreksi());
    }

    /**
     * Menghitung jadwal sholat untuk seluruh tanggal dalam satu bulan.
     *
     * @return array<string, array{imsak: string, subuh: string, terbit: string, dzuhur: string, ashar: string, maghrib: string, isya: string}>
     */
    public static function bulan(int $tahun, int $bulan): array
    {
        $awal = CarbonImmutable::create($tahun, $bulan, 1, 0, 0, 0, self::TIMEZONE);
        $koreksi = self::koreksi();
        $hasil = [];

        for ($hari = 1; $hari <= $awal->daysInMonth; $hari++) {
            $tanggal = $awal->setDay($hari);
            $hasil[$tanggal->format('Y-m-d')] = self::hitungHari($tanggal, $koreksi);
        }

        return $hasil;
    }

    /**
     * Memetakan tujuh waktu harian dari hari() ke kunci jadwal untuk JS (zuhur/asar).
     *
     * @param  array{imsak: string, subuh: string, terbit: string, dzuhur: string, ashar: string, maghrib: string, isya: string}  $jadwal
     * @return array{imsak: string, subuh: string, terbit: string, zuhur: string, asar: string, maghrib: string, isya: string}
     */
    public static function untukJs(array $jadwal): array
    {
        return [
            'imsak' => $jadwal['imsak'],
            'subuh' => $jadwal['subuh'],
            'terbit' => $jadwal['terbit'],
            'zuhur' => $jadwal['dzuhur'],
            'asar' => $jadwal['ashar'],
            'maghrib' => $jadwal['maghrib'],
            'isya' => $jadwal['isya'],
        ];
    }

    /**
     * @return array<string, int>
     */
    private static function koreksi(): array
    {
        $tersimpan = Setting::get('jadwal_sholat.koreksi');

        if (! is_array($tersimpan)) {
            return self::DEFAULT_KOREKSI;
        }

        $koreksi = [];
        foreach (self::DEFAULT_KOREKSI as $waktu => $default) {
            $nilai = $tersimpan[$waktu] ?? $default;
            $menit = is_scalar($nilai) ? (int) $nilai : $default;
            $koreksi[$waktu] = max(self::MIN_KOREKSI_MENIT, min(self::MAX_KOREKSI_MENIT, $menit));
        }

        return $koreksi;
    }

    /**
     * @param  array<string, int>  $koreksi
     * @return array{imsak: string, subuh: string, terbit: string, dzuhur: string, ashar: string, maghrib: string, isya: string}
     */
    private static function hitungHari(CarbonImmutable $tanggal, array $koreksi): array
    {
        $lat = (float) config('masjid.lat');
        $lng = (float) config('masjid.lng');

        $jDate = self::julianDay($tanggal->year, $tanggal->month, $tanggal->day) - ($lng / (15.0 * 24.0));

        $waktu = [
            'subuh' => 5.0 / 24.0,
            'terbit' => 6.0 / 24.0,
            'dzuhur' => 12.0 / 24.0,
            'ashar' => 13.0 / 24.0,
            'maghrib' => 18.0 / 24.0,
            'isya' => 18.0 / 24.0,
        ];

        $jamLokal = [];
        for ($iterasi = 0; $iterasi < 2; $iterasi++) {
            $jamLokal = [
                'subuh' => self::sunAngleTime($jDate + $waktu['subuh'], $lat, -self::SUDUT_SUBUH, true),
                'terbit' => self::sunAngleTime($jDate + $waktu['terbit'], $lat, -self::SUDUT_TERBIT_MAGHRIB, true),
                'dzuhur' => self::midDay($jDate + $waktu['dzuhur']),
                'ashar' => self::asrTime($jDate + $waktu['ashar'], $lat, self::FAKTOR_ASHAR),
                'maghrib' => self::sunAngleTime($jDate + $waktu['maghrib'], $lat, -self::SUDUT_TERBIT_MAGHRIB, false),
                'isya' => self::sunAngleTime($jDate + $waktu['isya'], $lat, -self::SUDUT_ISYA, false),
            ];

            foreach ($jamLokal as $nama => $jam) {
                $waktu[$nama] = $jam / 24.0;
            }
        }

        $menit = [];
        foreach ($jamLokal as $nama => $jam) {
            $jamWib = $jam + self::ZONA - ($lng / 15.0);
            $menit[$nama] = self::normalizeMinutes((int) round($jamWib * 60.0) + (int) ($koreksi[$nama] ?? 0));
        }

        $menitImsak = self::normalizeMinutes($menit['subuh'] - self::IMSAK_OFFSET_MENIT);

        return [
            'imsak' => self::formatMenit($menitImsak),
            'subuh' => self::formatMenit($menit['subuh']),
            'terbit' => self::formatMenit($menit['terbit']),
            'dzuhur' => self::formatMenit($menit['dzuhur']),
            'ashar' => self::formatMenit($menit['ashar']),
            'maghrib' => self::formatMenit($menit['maghrib']),
            'isya' => self::formatMenit($menit['isya']),
        ];
    }

    private static function julianDay(int $year, int $month, int $day): float
    {
        if ($month <= 2) {
            $year -= 1;
            $month += 12;
        }

        $a = floor($year / 100);
        $b = 2 - $a + floor($a / 4);

        return floor(365.25 * ($year + 4716))
            + floor(30.6001 * ($month + 1))
            + $day
            + $b
            - 1524.5;
    }

    /**
     * @return array{0: float, 1: float} [deklinasi derajat, equation of time jam]
     */
    private static function sunPosition(float $jd): array
    {
        $d = $jd - 2451545.0;
        $g = self::fixAngle(357.529 + 0.98560028 * $d);
        $q = self::fixAngle(280.459 + 0.98564736 * $d);
        $l = self::fixAngle($q + 1.915 * sin(deg2rad($g)) + 0.020 * sin(deg2rad(2.0 * $g)));

        $e = 23.439 - 0.00000036 * $d;

        $raHours = self::fixHour(rad2deg(atan2(cos(deg2rad($e)) * sin(deg2rad($l)), cos(deg2rad($l)))) / 15.0);
        $decl = rad2deg(asin(sin(deg2rad($e)) * sin(deg2rad($l))));

        $eqt = ($q / 15.0) - $raHours;
        // Bungkus ke (-12, 12] jam agar selisih RA dan q tidak melompat 24 jam di sekitar ekuinoks Maret.
        while ($eqt > 12.0) {
            $eqt -= 24.0;
        }
        while ($eqt <= -12.0) {
            $eqt += 24.0;
        }

        return [$decl, $eqt];
    }

    private static function midDay(float $jd): float
    {
        [, $eqt] = self::sunPosition($jd);

        return self::fixHour(12.0 - $eqt);
    }

    private static function sunAngleTime(float $jd, float $lat, float $altitudeDeg, bool $beforeNoon): float
    {
        [$decl, $eqt] = self::sunPosition($jd);
        $noon = self::fixHour(12.0 - $eqt);

        $cosHourAngle = (sin(deg2rad($altitudeDeg)) - sin(deg2rad($lat)) * sin(deg2rad($decl)))
            / (cos(deg2rad($lat)) * cos(deg2rad($decl)));
        $cosHourAngle = max(-1.0, min(1.0, $cosHourAngle));

        $t = rad2deg(acos($cosHourAngle)) / 15.0;

        return $noon + ($beforeNoon ? -$t : $t);
    }

    private static function asrTime(float $jd, float $lat, float $shadowFactor): float
    {
        [$decl] = self::sunPosition($jd);
        $altitudeDeg = rad2deg(atan(1.0 / ($shadowFactor + tan(deg2rad(abs($lat - $decl))))));

        return self::sunAngleTime($jd, $lat, $altitudeDeg, false);
    }

    private static function fixAngle(float $angle): float
    {
        $a = fmod($angle, 360.0);

        return $a < 0 ? $a + 360.0 : $a;
    }

    private static function fixHour(float $hour): float
    {
        $h = fmod($hour, 24.0);

        return $h < 0 ? $h + 24.0 : $h;
    }

    private static function normalizeMinutes(int $minutes): int
    {
        $m = $minutes % 1440;

        return $m < 0 ? $m + 1440 : $m;
    }

    private static function formatMenit(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}

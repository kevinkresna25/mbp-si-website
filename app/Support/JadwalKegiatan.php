<?php

namespace App\Support;

use App\Exceptions\KontenException;
use App\Models\Kegiatan;
use App\Models\KegiatanLibur;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use ValueError;

class JadwalKegiatan
{
    private const string TIMEZONE = 'Asia/Jakarta';

    private const int JAM_TAMBAHAN_BERLANGSUNG = 2;

    private const int HARI_MAKS_BERIKUTNYA = 366;

    private const int MAX_ALASAN_LIBUR = 150;

    /**
     * @var array<int, string>
     */
    private const array NAMA_HARI = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Ahad',
    ];

    /**
     * @var array<int, string>
     */
    private const array NAMA_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * @var array<string, string>
     */
    private const array NAMA_BADAL = [
        'subuh' => 'Subuh',
        'dzuhur' => 'Dzuhur',
        'ashar' => 'Ashar',
        'maghrib' => 'Maghrib',
        'isya' => 'Isya',
    ];

    /**
     * Menghitung seluruh tanggal pelaksanaan Kegiatan dalam rentang inklusif [$dari, $sampai].
     *
     * @return array<int, CarbonImmutable>
     */
    public static function tanggalAntara(Kegiatan $kegiatan, CarbonImmutable $dari, CarbonImmutable $sampai): array
    {
        $awalRentang = $dari->setTimezone(self::TIMEZONE)->startOfDay();
        $akhirRentang = $sampai->setTimezone(self::TIMEZONE)->startOfDay();

        if ($awalRentang->gt($akhirRentang)) {
            return [];
        }

        $mulai = self::keTanggal($kegiatan->mulai);
        if ($mulai === null) {
            return [];
        }

        if (! $kegiatan->rutin) {
            return $mulai->betweenIncluded($awalRentang, $akhirRentang) ? [$mulai] : [];
        }

        $daftarHari = self::normalisasiAngka($kegiatan->hari, 1, 7);
        if ($daftarHari === []) {
            return [];
        }

        $daftarPekan = null;
        if ($kegiatan->pekan !== null) {
            $daftarPekan = self::normalisasiAngka($kegiatan->pekan, 1, 5);
            if ($daftarPekan === []) {
                return [];
            }
        }

        $awal = $awalRentang->max($mulai);
        $akhir = $akhirRentang;
        $sampaiKegiatan = self::keTanggal($kegiatan->sampai);
        if ($sampaiKegiatan !== null) {
            $akhir = $akhir->min($sampaiKegiatan);
        }

        if ($awal->gt($akhir)) {
            return [];
        }

        $hasil = [];
        for ($tanggal = $awal; $tanggal->lte($akhir); $tanggal = $tanggal->addDay()) {
            if (! in_array($tanggal->dayOfWeekIso, $daftarHari, true)) {
                continue;
            }

            if ($daftarPekan !== null) {
                $pekanKe = (int) ceil($tanggal->day / 7);
                if (! in_array($pekanKe, $daftarPekan, true)) {
                    continue;
                }
            }

            $hasil[] = $tanggal;
        }

        return $hasil;
    }

    /**
     * Mengambil daftar jadwal Kegiatan tampil terdekat sejak hari ini, termasuk yang Libur.
     *
     * @return Collection<int, JadwalItem>
     */
    public static function terdekat(int $hari = 14, int $maks = 5): Collection
    {
        if ($hari < 0 || $maks <= 0) {
            return collect();
        }

        $sekarang = self::sekarang();
        $dari = $sekarang->startOfDay();
        $sampai = $dari->addDays($hari);
        $dariStr = $dari->format('Y-m-d');
        $sampaiStr = $sampai->format('Y-m-d');

        $kegiatans = Kegiatan::tampil()
            ->with([
                'libur' => fn (HasMany $query) => $query->whereBetween('tanggal', [$dariStr, $sampaiStr]),
            ])
            ->where(function (Builder $query) use ($dariStr, $sampaiStr): void {
                $query->where(function (Builder $q) use ($dariStr, $sampaiStr): void {
                    $q->where('rutin', false)
                        ->whereBetween('mulai', [$dariStr, $sampaiStr]);
                })->orWhere(function (Builder $q) use ($dariStr, $sampaiStr): void {
                    $q->where('rutin', true)
                        ->where('mulai', '<=', $sampaiStr)
                        ->where(function (Builder $s) use ($dariStr): void {
                            $s->whereNull('sampai')
                                ->orWhere('sampai', '>=', $dariStr);
                        });
                });
            })
            ->orderBy('id')
            ->get();

        $cacheSholat = [];
        $items = [];

        foreach ($kegiatans as $kegiatan) {
            $liburPerTanggal = $kegiatan->libur->keyBy(
                fn (KegiatanLibur $item): string => $item->tanggal->format('Y-m-d'),
            );

            foreach (self::tanggalAntara($kegiatan, $dari, $sampai) as $tanggal) {
                $mulai = self::waktuMulai($kegiatan, $tanggal, $cacheSholat);
                if ($mulai === null || self::sudahMelewatiBatas($mulai, $sekarang)) {
                    continue;
                }

                $libur = $liburPerTanggal->get($tanggal->format('Y-m-d'));
                $items[] = new JadwalItem($kegiatan, $mulai, $libur);
            }
        }

        usort(
            $items,
            fn (JadwalItem $a, JadwalItem $b): int => $a->mulai->getTimestamp() <=> $b->mulai->getTimestamp()
                ?: $a->kegiatan->id <=> $b->kegiatan->id,
        );

        return collect(array_slice($items, 0, $maks));
    }

    /**
     * Mencari jadwal Kegiatan berikutnya yang tidak Libur hingga 366 hari ke depan.
     */
    public static function berikutnya(Kegiatan $kegiatan): ?JadwalItem
    {
        $sekarang = self::sekarang();
        $dari = $sekarang->startOfDay();
        $sampai = $dari->addDays(self::HARI_MAKS_BERIKUTNYA);

        return self::cariBerikutnya($kegiatan, $sekarang, $dari, $sampai);
    }

    /**
     * Menentukan apakah Kegiatan sudah tidak memiliki jadwal lagi.
     */
    public static function sudahLewat(Kegiatan $kegiatan): bool
    {
        $mulai = self::keTanggal($kegiatan->mulai);
        if ($mulai === null) {
            return false;
        }

        $sekarang = self::sekarang();
        $hariIni = $sekarang->startOfDay();

        if (! $kegiatan->rutin) {
            $cacheSholat = [];
            $waktuMulai = self::waktuMulai($kegiatan, $mulai, $cacheSholat);

            return $waktuMulai !== null
                ? self::sudahMelewatiBatas($waktuMulai, $sekarang)
                : $mulai->lt($hariIni);
        }

        $sampai = self::keTanggal($kegiatan->sampai);
        if ($sampai === null) {
            return false;
        }

        if ($sampai->lt($hariIni)) {
            return true;
        }

        $batasCek = $sampai->min($hariIni->max($mulai)->addDays(self::HARI_MAKS_BERIKUTNYA));

        return self::cariBerikutnya($kegiatan, $sekarang, $hariIni, $batasCek) === null;
    }

    /**
     * Menyusun kalimat jadwal Kegiatan yang terbaca manusia, atau string kosong bila data belum lengkap.
     */
    public static function kalimat(Kegiatan $kegiatan): string
    {
        $teksWaktu = self::teksWaktu($kegiatan);
        if ($teksWaktu === null) {
            return '';
        }

        if (! $kegiatan->rutin) {
            $mulai = self::keTanggal($kegiatan->mulai);
            if ($mulai === null) {
                return '';
            }

            return self::formatTanggalDenganHari($mulai).' '.$teksWaktu;
        }

        $daftarHari = self::normalisasiAngka($kegiatan->hari, 1, 7);
        if ($daftarHari === []) {
            return '';
        }

        $daftarPekan = null;
        if ($kegiatan->pekan !== null) {
            $daftarPekan = self::normalisasiAngka($kegiatan->pekan, 1, 5);
            if ($daftarPekan === []) {
                return '';
            }
        }

        $bagianHari = count($daftarHari) === 7
            ? 'hari'
            : self::gabungDaftar(array_map(fn (int $h): string => self::NAMA_HARI[$h], $daftarHari));

        if ($daftarPekan === null) {
            $kalimat = "Setiap {$bagianHari} {$teksWaktu}";
        } else {
            $bagianPekan = self::gabungDaftar(array_map(fn (int $p): string => "ke-{$p}", $daftarPekan));
            $awalan = count($daftarHari) === 7 ? 'Setiap hari' : $bagianHari;
            $kalimat = "{$awalan} pekan {$bagianPekan} {$teksWaktu}";
        }

        $sampai = self::keTanggal($kegiatan->sampai);
        if ($sampai !== null) {
            $kalimat .= ' sampai '.self::formatTanggal($sampai);
        }

        return $kalimat;
    }

    /**
     * Menandai satu tanggal Kegiatan rutin sebagai Libur setelah pemeriksaan wewenang dan jadwal.
     */
    public static function liburkan(Kegiatan $kegiatan, CarbonImmutable $tanggal, ?string $alasan, User $oleh): KegiatanLibur
    {
        Gate::forUser($oleh)->authorize('update', $kegiatan);

        $alasanBersih = self::normalisasiAlasan($alasan);
        $tanggalHari = $tanggal->setTimezone(self::TIMEZONE)->startOfDay();
        $tanggalStr = $tanggalHari->format('Y-m-d');

        $libur = DB::transaction(function () use ($kegiatan, $tanggalHari, $tanggalStr, $alasanBersih): KegiatanLibur {
            $terkunci = Kegiatan::query()->lockForUpdate()->findOrFail($kegiatan->id);

            if (! $terkunci->rutin) {
                throw new KontenException('Hanya Kegiatan rutin yang bisa diliburkan.');
            }

            $hariIni = self::sekarang()->startOfDay();
            if ($tanggalHari->lt($hariIni)) {
                throw new KontenException('Tanggal sudah lewat.');
            }

            if (self::tanggalAntara($terkunci, $tanggalHari, $tanggalHari) === []) {
                throw new KontenException('Kegiatan ini tidak diadakan pada tanggal itu.');
            }

            $sudahAda = KegiatanLibur::query()
                ->where('kegiatan_id', $terkunci->id)
                ->where('tanggal', $tanggalStr)
                ->exists();

            if ($sudahAda) {
                throw new KontenException('Tanggal itu sudah ditandai Libur.');
            }

            return KegiatanLibur::create([
                'kegiatan_id' => $terkunci->id,
                'tanggal' => $tanggalStr,
                'alasan' => $alasanBersih,
            ]);
        });

        $kegiatan->unsetRelation('libur');

        return $libur;
    }

    /**
     * Menghapus tanda Libur pada satu tanggal Kegiatan rutin.
     */
    public static function batalLibur(Kegiatan $kegiatan, CarbonImmutable $tanggal, User $oleh): void
    {
        Gate::forUser($oleh)->authorize('update', $kegiatan);

        $tanggalStr = $tanggal->setTimezone(self::TIMEZONE)->format('Y-m-d');

        DB::transaction(function () use ($kegiatan, $tanggalStr): void {
            Kegiatan::query()->lockForUpdate()->findOrFail($kegiatan->id);

            KegiatanLibur::query()
                ->where('kegiatan_id', $kegiatan->id)
                ->where('tanggal', $tanggalStr)
                ->delete();
        });

        $kegiatan->unsetRelation('libur');
    }

    private static function cariBerikutnya(
        Kegiatan $kegiatan,
        CarbonImmutable $sekarang,
        CarbonImmutable $dari,
        CarbonImmutable $sampai,
    ): ?JadwalItem {
        $tanggalKandidat = self::tanggalAntara($kegiatan, $dari, $sampai);
        if ($tanggalKandidat === []) {
            return null;
        }

        $liburTanggals = [];
        if ($kegiatan->exists) {
            $liburTanggals = KegiatanLibur::query()
                ->where('kegiatan_id', $kegiatan->id)
                ->whereBetween('tanggal', [$dari->format('Y-m-d'), $sampai->format('Y-m-d')])
                ->get(['tanggal'])
                ->mapWithKeys(fn (KegiatanLibur $item): array => [$item->tanggal->format('Y-m-d') => true])
                ->all();
        }

        $cacheSholat = [];
        foreach ($tanggalKandidat as $tanggal) {
            if (isset($liburTanggals[$tanggal->format('Y-m-d')])) {
                continue;
            }

            $mulai = self::waktuMulai($kegiatan, $tanggal, $cacheSholat);
            if ($mulai === null || self::sudahMelewatiBatas($mulai, $sekarang)) {
                continue;
            }

            return new JadwalItem($kegiatan, $mulai, null);
        }

        return null;
    }

    private static function sekarang(): CarbonImmutable
    {
        return now(self::TIMEZONE)->toImmutable();
    }

    private static function sudahMelewatiBatas(CarbonImmutable $mulai, CarbonImmutable $sekarang): bool
    {
        return $mulai->addHours(self::JAM_TAMBAHAN_BERLANGSUNG)->lt($sekarang);
    }

    /**
     * @param  array<string, array{imsak: string, subuh: string, terbit: string, dzuhur: string, ashar: string, maghrib: string, isya: string}>  $cacheSholat
     */
    private static function waktuMulai(Kegiatan $kegiatan, CarbonImmutable $tanggal, array &$cacheSholat): ?CarbonImmutable
    {
        $badal = self::kunciBadal($kegiatan);
        if ($badal !== null) {
            $tanggalKey = $tanggal->format('Y-m-d');
            $cacheSholat[$tanggalKey] ??= JadwalSholat::hari($tanggal);
            $jamSholat = self::parseJam($cacheSholat[$tanggalKey][$badal] ?? null);

            return $jamSholat !== null ? $tanggal->setTime($jamSholat[0], $jamSholat[1]) : null;
        }

        $jam = self::parseJam($kegiatan->jam);

        return $jam !== null ? $tanggal->setTime($jam[0], $jam[1]) : null;
    }

    private static function teksWaktu(Kegiatan $kegiatan): ?string
    {
        $badal = self::kunciBadal($kegiatan);
        if ($badal !== null) {
            return "ba'da ".self::NAMA_BADAL[$badal];
        }

        $jam = self::parseJam($kegiatan->jam);

        return $jam !== null ? sprintf('pukul %02d.%02d', $jam[0], $jam[1]) : null;
    }

    private static function kunciBadal(Kegiatan $kegiatan): ?string
    {
        if (! is_string($kegiatan->badal)) {
            return null;
        }

        $badal = strtolower(trim($kegiatan->badal));

        return $badal !== '' && isset(self::NAMA_BADAL[$badal]) ? $badal : null;
    }

    /**
     * @return array{0: int, 1: int}|null
     */
    private static function parseJam(mixed $jam): ?array
    {
        if (! is_string($jam)) {
            return null;
        }

        if (preg_match('/^([01]?[0-9]|2[0-3]):([0-5][0-9])(?::[0-5][0-9])?$/', trim($jam), $cocok) !== 1) {
            return null;
        }

        return [(int) $cocok[1], (int) $cocok[2]];
    }

    private static function keTanggal(mixed $nilai): ?CarbonImmutable
    {
        if ($nilai instanceof DateTimeInterface) {
            return CarbonImmutable::createFromFormat('!Y-m-d', $nilai->format('Y-m-d'), self::TIMEZONE) ?: null;
        }

        if (! is_string($nilai) || trim($nilai) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse(trim($nilai), self::TIMEZONE)->startOfDay();
        } catch (InvalidFormatException|ValueError) {
            return null;
        }
    }

    /**
     * @param  array<int|string, mixed>|null  $nilai
     * @return list<int>
     */
    private static function normalisasiAngka(?array $nilai, int $min, int $max): array
    {
        if ($nilai === null) {
            return [];
        }

        $hasil = [];
        foreach ($nilai as $item) {
            if (! is_numeric($item)) {
                continue;
            }

            $angka = (int) $item;
            if ($angka >= $min && $angka <= $max) {
                $hasil[$angka] = $angka;
            }
        }

        ksort($hasil);

        return array_values($hasil);
    }

    private static function formatTanggal(CarbonImmutable $tanggal): string
    {
        return $tanggal->day.' '.self::NAMA_BULAN[$tanggal->month].' '.$tanggal->year;
    }

    private static function formatTanggalDenganHari(CarbonImmutable $tanggal): string
    {
        return self::NAMA_HARI[$tanggal->dayOfWeekIso].', '.self::formatTanggal($tanggal);
    }

    /**
     * @param  list<string>  $item
     */
    private static function gabungDaftar(array $item): string
    {
        $jumlah = count($item);

        return match (true) {
            $jumlah === 0 => '',
            $jumlah === 1 => $item[0],
            $jumlah === 2 => "{$item[0]} dan {$item[1]}",
            default => implode(', ', array_slice($item, 0, -1)).', dan '.$item[$jumlah - 1],
        };
    }

    private static function normalisasiAlasan(?string $alasan): ?string
    {
        if ($alasan === null) {
            return null;
        }

        $bersih = trim($alasan);
        if ($bersih === '') {
            return null;
        }

        if (mb_strlen($bersih) > self::MAX_ALASAN_LIBUR) {
            throw new KontenException('Alasan paling banyak 150 karakter.');
        }

        return $bersih;
    }
}

<?php

namespace App\Support;

use App\Exceptions\KontenException;
use App\Models\Kegiatan;
use App\Models\KegiatanLibur;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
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
     * @var array<string, string>
     */
    private const array NAMA_BADAL = [
        'subuh' => 'Subuh',
        'dzuhur' => 'Zuhur',
        'ashar' => 'Asar',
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
        $hariIni = $sekarang->startOfDay();
        $dari = $hariIni->subDay();
        $sampai = $hariIni->addDays($hari);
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
     * Mengambil jadwal agenda ringkas: menyembunyikan Kegiatan rutin pekanan kecuali tanggal Libur.
     *
     * @return Collection<int, JadwalItem>
     */
    public static function agenda(int $hari = 30, int $maks = 60): Collection
    {
        if ($hari < 0 || $maks <= 0) {
            return collect();
        }

        return self::terdekat($hari, PHP_INT_MAX)
            ->reject(function (JadwalItem $item): bool {
                $kegiatan = $item->kegiatan;
                $pekanKosong = $kegiatan->pekan === null || $kegiatan->pekan === [];

                return $kegiatan->rutin && $pekanKosong && $item->libur === null;
            })
            ->take($maks)
            ->values();
    }

    /**
     * Mengurutkan daftar Kegiatan rutin menurut jadwal berikutnya terdekat (tanpa jadwal di akhir), lalu judul, lalu id.
     *
     * @param  Collection<int, Kegiatan>  $kegiatan
     * @return Collection<int, Kegiatan>
     */
    public static function urutRutin(Collection $kegiatan): Collection
    {
        $daftar = $kegiatan->map(fn (Kegiatan $item): array => [
            'kegiatan' => $item,
            'timestamp' => self::berikutnya($item)?->mulai->getTimestamp(),
        ])->all();

        usort(
            $daftar,
            static function (array $a, array $b): int {
                $tsA = $a['timestamp'];
                $tsB = $b['timestamp'];

                if ($tsA !== $tsB) {
                    if ($tsA === null) {
                        return 1;
                    }

                    if ($tsB === null) {
                        return -1;
                    }

                    return $tsA <=> $tsB;
                }

                $judulA = (string) $a['kegiatan']->judul;
                $judulB = (string) $b['kegiatan']->judul;

                return mb_strtolower($judulA, 'UTF-8') <=> mb_strtolower($judulB, 'UTF-8')
                    ?: $judulA <=> $judulB
                    ?: $a['kegiatan']->id <=> $b['kegiatan']->id;
            },
        );

        return collect(array_map(static fn (array $item): Kegiatan => $item['kegiatan'], $daftar));
    }

    /**
     * Mencari jadwal Kegiatan berikutnya yang tidak Libur hingga 366 hari ke depan.
     */
    public static function berikutnya(Kegiatan $kegiatan): ?JadwalItem
    {
        $sekarang = self::sekarang();
        $hariIni = $sekarang->startOfDay();

        return self::kandidatJadwal(
            $kegiatan,
            $sekarang,
            $hariIni->subDay(),
            $hariIni->addDays(self::HARI_MAKS_BERIKUTNYA),
            sertakanLibur: false,
            maks: 1,
        )->first();
    }

    /**
     * Mengambil daftar jadwal Kegiatan mendatang (termasuk yang Libur) hingga 366 hari ke depan.
     *
     * @return Collection<int, JadwalItem>
     */
    public static function daftarBerikutnya(Kegiatan $kegiatan, int $maks = 5): Collection
    {
        if ($maks <= 0) {
            return collect();
        }

        $sekarang = self::sekarang();
        $hariIni = $sekarang->startOfDay();

        return self::kandidatJadwal(
            $kegiatan,
            $sekarang,
            $hariIni->subDay(),
            $hariIni->addDays(self::HARI_MAKS_BERIKUTNYA),
            sertakanLibur: true,
            maks: $maks,
        );
    }

    /**
     * Menentukan apakah Kegiatan sudah tidak memiliki jadwal lagi (tanggal Libur tetap dihitung sebagai jadwal).
     */
    public static function sudahLewat(Kegiatan $kegiatan): bool
    {
        $mulai = self::keTanggal($kegiatan->mulai);
        if ($mulai === null) {
            return false;
        }

        $sekarang = self::sekarang();
        $hariIni = $sekarang->startOfDay();
        $kemarin = $hariIni->subDay();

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

        if ($sampai->lt($kemarin)) {
            return true;
        }

        $batasCek = $sampai->min($hariIni->max($mulai)->addDays(self::HARI_MAKS_BERIKUTNYA));
        $cacheSholat = [];

        foreach (self::tanggalAntara($kegiatan, $kemarin, $batasCek) as $tanggal) {
            $waktuMulai = self::waktuMulai($kegiatan, $tanggal, $cacheSholat);
            if ($waktuMulai !== null && ! self::sudahMelewatiBatas($waktuMulai, $sekarang)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Menyusun bagian pola hari/pekan untuk Kegiatan rutin tanpa teks waktu, atau string kosong untuk Kegiatan sekali/belum lengkap.
     */
    public static function polaHari(Kegiatan $kegiatan): string
    {
        $pola = self::bagianHariRutin($kegiatan);
        if ($pola === null) {
            return '';
        }

        $sampai = self::keTanggal($kegiatan->sampai);
        if ($sampai !== null) {
            $pola .= ' sampai '.self::formatTanggal($sampai);
        }

        return $pola;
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

        $pola = self::bagianHariRutin($kegiatan);
        if ($pola === null) {
            return '';
        }

        $kalimat = "{$pola} {$teksWaktu}";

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

    /**
     * Menghapus Libur mendatang yang tidak lagi jatuh pada tanggal jadwal (atau seluruh Libur mendatang bila rutin -> sekali).
     */
    public static function bersihkanLiburTidakCocok(Kegiatan $kegiatan): void
    {
        $hariIniStr = self::sekarang()->startOfDay()->format('Y-m-d');

        if (! $kegiatan->rutin) {
            $terhapus = KegiatanLibur::query()
                ->where('kegiatan_id', $kegiatan->id)
                ->where('tanggal', '>=', $hariIniStr)
                ->delete();

            if ($terhapus > 0) {
                $kegiatan->unsetRelation('libur');
            }

            return;
        }

        $liburMendatang = KegiatanLibur::query()
            ->where('kegiatan_id', $kegiatan->id)
            ->where('tanggal', '>=', $hariIniStr)
            ->get();

        if ($liburMendatang->isEmpty()) {
            return;
        }

        $hapusIds = [];
        foreach ($liburMendatang as $libur) {
            if (self::tanggalAntara($kegiatan, $libur->tanggal, $libur->tanggal) === []) {
                $hapusIds[] = $libur->id;
            }
        }

        if ($hapusIds !== []) {
            KegiatanLibur::query()->whereIn('id', $hapusIds)->delete();
            $kegiatan->unsetRelation('libur');
        }
    }

    public static function formatTanggal(CarbonInterface $tanggal): string
    {
        return self::keZona($tanggal)->locale('id')->translatedFormat('j F Y');
    }

    public static function formatTanggalDenganHari(CarbonInterface $tanggal): string
    {
        $lokal = self::keZona($tanggal);

        return self::namaHari($lokal->dayOfWeekIso).', '.self::formatTanggal($lokal);
    }

    public static function formatTanggalJam(CarbonInterface $waktu): string
    {
        $lokal = self::keZona($waktu);

        return self::formatTanggalDenganHari($lokal).' pukul '.$lokal->format('H:i');
    }

    public static function formatWaktu(Kegiatan $kegiatan, CarbonInterface $mulai, bool $denganPukul = false): string
    {
        $badal = self::kunciBadal($kegiatan);
        if ($badal !== null) {
            return "ba'da ".self::NAMA_BADAL[$badal];
        }

        $lokal = self::keZona($mulai);

        return ($denganPukul ? 'pukul ' : '').$lokal->format('H:i');
    }

    public static function judulDenganTema(Kegiatan $kegiatan): string
    {
        $judul = trim((string) $kegiatan->judul);
        $tema = trim((string) $kegiatan->tema);

        return $tema !== '' ? "{$judul}: {$tema}" : $judul;
    }

    public static function pemateri(Kegiatan $kegiatan): ?string
    {
        $pemateri = trim((string) $kegiatan->pemateri);

        return $pemateri !== '' ? $pemateri : null;
    }

    public static function tempatLuarMasjid(Kegiatan $kegiatan): ?string
    {
        $tempat = trim((string) $kegiatan->tempat);

        if ($tempat === '') {
            return null;
        }

        $namaMasjid = trim((string) config('masjid.nama'));

        if ($namaMasjid !== '' && mb_strtolower($tempat, 'UTF-8') === mb_strtolower($namaMasjid, 'UTF-8')) {
            return null;
        }

        return $tempat;
    }

    public static function awalanHari(CarbonImmutable $mulai): ?string
    {
        $hariIni = self::sekarang()->startOfDay();
        $lokal = $mulai->setTimezone(self::TIMEZONE);

        if ($lokal->isSameDay($hariIni)) {
            return 'Hari ini';
        }

        if ($lokal->isSameDay($hariIni->addDay())) {
            return 'Besok';
        }

        return null;
    }

    public static function urlPeta(Kegiatan $kegiatan): ?string
    {
        $tempat = self::tempatLuarMasjid($kegiatan);

        if ($tempat === null) {
            return null;
        }

        $kota = trim((string) config('masjid.kota'));
        $kueri = $kota !== '' ? "{$tempat}, {$kota}" : $tempat;

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($kueri);
    }

    private static function bagianHariRutin(Kegiatan $kegiatan): ?string
    {
        if (! $kegiatan->rutin) {
            return null;
        }

        $daftarHari = self::normalisasiAngka($kegiatan->hari, 1, 7);
        if ($daftarHari === []) {
            return null;
        }

        $daftarPekan = null;
        if ($kegiatan->pekan !== null) {
            $daftarPekan = self::normalisasiAngka($kegiatan->pekan, 1, 5);
            if ($daftarPekan === []) {
                return null;
            }
        }

        $bagianHari = count($daftarHari) === 7
            ? 'hari'
            : self::gabungDaftar(array_map(fn (int $h): string => self::namaHari($h), $daftarHari));

        if ($daftarPekan === null) {
            return "Setiap {$bagianHari}";
        }

        $bagianPekan = self::gabungDaftar(array_map(fn (int $p): string => "ke-{$p}", $daftarPekan));
        $awalan = count($daftarHari) === 7 ? 'Setiap hari' : $bagianHari;

        return "{$awalan} pekan {$bagianPekan}";
    }

    /**
     * @return Collection<int, JadwalItem>
     */
    private static function kandidatJadwal(
        Kegiatan $kegiatan,
        CarbonImmutable $sekarang,
        CarbonImmutable $dari,
        CarbonImmutable $sampai,
        bool $sertakanLibur,
        int $maks,
    ): Collection {
        $tanggalKandidat = self::tanggalAntara($kegiatan, $dari, $sampai);
        if ($tanggalKandidat === []) {
            return collect();
        }

        $liburPerTanggal = collect();
        if ($kegiatan->exists) {
            $daftarLibur = $kegiatan->relationLoaded('libur')
                ? $kegiatan->libur
                : KegiatanLibur::query()
                    ->where('kegiatan_id', $kegiatan->id)
                    ->whereBetween('tanggal', [$dari->format('Y-m-d'), $sampai->format('Y-m-d')])
                    ->get();

            $liburPerTanggal = $daftarLibur->keyBy(
                fn (KegiatanLibur $item): string => $item->tanggal->format('Y-m-d'),
            );
        }

        $cacheSholat = [];
        $hasil = [];

        foreach ($tanggalKandidat as $tanggal) {
            $libur = $liburPerTanggal->get($tanggal->format('Y-m-d'));
            if (! $sertakanLibur && $libur !== null) {
                continue;
            }

            $mulai = self::waktuMulai($kegiatan, $tanggal, $cacheSholat);
            if ($mulai === null || self::sudahMelewatiBatas($mulai, $sekarang)) {
                continue;
            }

            $hasil[] = new JadwalItem($kegiatan, $mulai, $sertakanLibur ? $libur : null);
            if (count($hasil) >= $maks) {
                break;
            }
        }

        return collect($hasil);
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

        return $jam !== null ? sprintf('pukul %02d:%02d', $jam[0], $jam[1]) : null;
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

    private static function keZona(CarbonInterface $waktu): CarbonImmutable
    {
        return CarbonImmutable::instance($waktu)->setTimezone(self::TIMEZONE);
    }

    private static function namaHari(int $hariIso): string
    {
        if ($hariIso === 7) {
            return 'Ahad';
        }

        // 2026-11-23 adalah Senin (ISO 1).
        return CarbonImmutable::create(2026, 11, 22 + $hariIso, 0, 0, 0, self::TIMEZONE)
            ->locale('id')
            ->translatedFormat('l');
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

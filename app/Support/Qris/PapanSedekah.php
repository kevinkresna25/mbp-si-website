<?php

namespace App\Support\Qris;

use App\Enums\PeriodePapan;
use App\Enums\StatusSedekahQris;
use App\Enums\TingkatSedekah;
use App\Models\Jamaah;
use App\Models\SedekahQris;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class PapanSedekah
{
    private const string TIMEZONE = 'Asia/Jakarta';

    /**
     * Peringkat Terajin pada periode tertentu menurut jumlah sedekah QRIS lunas.
     *
     * @return Collection<int, array{user_id: int, nama: string, kali: int, tingkat: ?TingkatSedekah}>
     */
    public static function terajin(PeriodePapan $periode, CarbonImmutable $kini, ?int $batas = 10): Collection
    {
        $baris = self::ambilBarisPeringkat($periode, $kini, $batas, 'COUNT(*) as kali', 'kali');
        $tingkat = self::tingkatUntukBaris($baris, $kini);

        return $baris->map(static fn (object $item): array => [
            'user_id' => (int) $item->user_id,
            'nama' => (string) $item->nama,
            'kali' => (int) $item->kali,
            'tingkat' => $tingkat[(int) $item->user_id] ?? null,
        ]);
    }

    /**
     * Peringkat Terbanyak pada periode tertentu menurut total nominal sedekah QRIS lunas.
     *
     * @return Collection<int, array{user_id: int, nama: string, total: int, tingkat: ?TingkatSedekah}>
     */
    public static function terbanyak(PeriodePapan $periode, CarbonImmutable $kini, ?int $batas = 10): Collection
    {
        $baris = self::ambilBarisPeringkat($periode, $kini, $batas, 'SUM(sedekah_qris.nominal) as total', 'total');
        $tingkat = self::tingkatUntukBaris($baris, $kini);

        return $baris->map(static fn (object $item): array => [
            'user_id' => (int) $item->user_id,
            'nama' => (string) $item->nama,
            'total' => (int) $item->total,
            'tingkat' => $tingkat[(int) $item->user_id] ?? null,
        ]);
    }

    /**
     * Peringkat Istiqomah menurut panjang rangkaian pekan berturut-turut (Senin–Ahad WIB).
     *
     * @return Collection<int, array{user_id: int, nama: string, pekan: int, tingkat: ?TingkatSedekah}>
     */
    public static function istiqomah(CarbonImmutable $kini, ?int $batas = 10): Collection
    {
        if ($batas !== null && $batas <= 0) {
            return collect();
        }

        $wib = $kini->setTimezone(self::TIMEZONE);
        $pekanIni = $wib->startOfWeek(CarbonInterface::MONDAY)->startOfDay();
        $pekanLalu = $pekanIni->subWeek();
        $akhirPekanIniEksklusif = $pekanIni->addWeek();

        $sedekah = SedekahQris::query()
            ->where('status', StatusSedekahQris::Lunas)
            ->where('sembunyikan_nama', false)
            ->whereNotNull('lunas_at')
            ->where('lunas_at', '<', $akhirPekanIniEksklusif->format('Y-m-d H:i:s'))
            ->select(['user_id', 'lunas_at'])
            ->toBase()
            ->get();

        /** @var array<int, array<string, true>> $pekanPerUser */
        $pekanPerUser = [];
        foreach ($sedekah as $baris) {
            $kunciPekan = CarbonImmutable::parse((string) $baris->lunas_at, self::TIMEZONE)
                ->setTimezone(self::TIMEZONE)
                ->startOfWeek(CarbonInterface::MONDAY)
                ->toDateString();
            $pekanPerUser[(int) $baris->user_id][$kunciPekan] = true;
        }

        $kunciPekanIni = $pekanIni->toDateString();
        $kunciPekanLalu = $pekanLalu->toDateString();

        /** @var list<array{user_id: int, pekan: int, awal: string}> $kandidat */
        $kandidat = [];
        foreach ($pekanPerUser as $userId => $daftarPekan) {
            $akhir = match (true) {
                isset($daftarPekan[$kunciPekanIni]) => $pekanIni,
                isset($daftarPekan[$kunciPekanLalu]) => $pekanLalu,
                default => null,
            };

            if ($akhir === null) {
                continue;
            }

            [$pekan, $awal] = self::hitungRangkaian($daftarPekan, $akhir);
            $kandidat[] = [
                'user_id' => $userId,
                'pekan' => $pekan,
                'awal' => $awal,
            ];
        }

        usort(
            $kandidat,
            static fn (array $a, array $b): int => [$b['pekan'], $a['awal'], $a['user_id']]
                <=> [$a['pekan'], $b['awal'], $b['user_id']],
        );

        if ($batas !== null) {
            $kandidat = array_slice($kandidat, 0, $batas);
        }

        if ($kandidat === []) {
            return collect();
        }

        $userIds = array_column($kandidat, 'user_id');
        $namaPerUser = self::namaUntukUserIds($userIds);
        $tingkatPerUser = self::tingkatUntukUserIds($userIds, $kini);

        return collect($kandidat)->map(static fn (array $item): array => [
            'user_id' => $item['user_id'],
            'nama' => $namaPerUser[$item['user_id']] ?? '',
            'pekan' => $item['pekan'],
            'tingkat' => $tingkatPerUser[$item['user_id']] ?? null,
        ]);
    }

    /**
     * Posisi dan nilai pengguna pada peringkat lengkap, atau null bila belum masuk peringkat.
     *
     * @return array{peringkat: int, nilai: int}|null
     */
    public static function posisi(string $jenis, PeriodePapan $periode, CarbonImmutable $kini, User $user): ?array
    {
        if (! in_array($jenis, ['terajin', 'terbanyak', 'istiqomah'], true)) {
            throw new InvalidArgumentException("Jenis peringkat tidak dikenal: {$jenis}");
        }

        if ($user->getKey() === null) {
            return null;
        }

        [$daftar, $kolomNilai] = match ($jenis) {
            'terajin' => [self::terajin($periode, $kini, null), 'kali'],
            'terbanyak' => [self::terbanyak($periode, $kini, null), 'total'],
            'istiqomah' => [self::istiqomah($kini, null), 'pekan'],
        };

        $userId = (int) $user->getKey();
        foreach ($daftar->values() as $indeks => $baris) {
            if ($baris['user_id'] === $userId) {
                return [
                    'peringkat' => $indeks + 1,
                    'nilai' => (int) $baris[$kolomNilai],
                ];
            }
        }

        return null;
    }

    /**
     * Data akumulasi harian lima teratas pada bulan `$kini` untuk grafik perlombaan.
     *
     * @return array{hari: int, garis: list<array{nama: string, nilai: list<int>}>}
     */
    public static function grafik(string $jenis, CarbonImmutable $kini): array
    {
        $peringkat = match ($jenis) {
            'terajin' => self::terajin(PeriodePapan::Bulan, $kini, 5),
            'terbanyak' => self::terbanyak(PeriodePapan::Bulan, $kini, 5),
            default => throw new InvalidArgumentException("Jenis grafik tidak dikenal: {$jenis}"),
        };

        $wib = $kini->setTimezone(self::TIMEZONE);
        $hari = $wib->day;

        if ($peringkat->isEmpty()) {
            return [
                'hari' => $hari,
                'garis' => [],
            ];
        }

        /** @var list<int> $userIds */
        $userIds = $peringkat->pluck('user_id')->all();

        /** @var array<int, array<int, int>> $harianPerUser */
        $harianPerUser = [];
        foreach ($userIds as $userId) {
            $harianPerUser[$userId] = array_fill(1, $hari, 0);
        }

        $sedekah = SedekahQris::query()
            ->lunasAntara($wib->startOfMonth(), $wib)
            ->where('sembunyikan_nama', false)
            ->whereIn('user_id', $userIds)
            ->select(['user_id', 'nominal', 'lunas_at'])
            ->toBase()
            ->get();

        foreach ($sedekah as $baris) {
            $tanggal = CarbonImmutable::parse((string) $baris->lunas_at, self::TIMEZONE)
                ->setTimezone(self::TIMEZONE)
                ->day;

            if ($tanggal >= 1 && $tanggal <= $hari) {
                $userId = (int) $baris->user_id;
                $harianPerUser[$userId][$tanggal] += $jenis === 'terajin' ? 1 : (int) $baris->nominal;
            }
        }

        $garis = [];
        foreach ($peringkat as $baris) {
            $userId = $baris['user_id'];
            $akumulasi = 0;
            $nilai = [];

            for ($tanggal = 1; $tanggal <= $hari; $tanggal++) {
                $akumulasi += $harianPerUser[$userId][$tanggal];
                $nilai[] = $akumulasi;
            }

            $garis[] = [
                'nama' => $baris['nama'],
                'nilai' => $nilai,
            ];
        }

        return [
            'hari' => $hari,
            'garis' => $garis,
        ];
    }

    /**
     * Jumlah dan total nominal sedekah QRIS lunas yang namanya disembunyikan pada periode tertentu.
     *
     * @return array{jumlah: int, total: int}
     */
    public static function hambaAllah(PeriodePapan $periode, CarbonImmutable $kini): array
    {
        $ringkasan = self::kueriLunasPeriode($periode, $kini)
            ->where('sedekah_qris.sembunyikan_nama', true)
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(sedekah_qris.nominal), 0) as total')
            ->toBase()
            ->first();

        return [
            'jumlah' => (int) ($ringkasan->jumlah ?? 0),
            'total' => (int) ($ringkasan->total ?? 0),
        ];
    }

    /**
     * Tingkat bulanan jamaah dari sedekah QRIS lunas tidak disembunyikan pada bulan `$kini`.
     */
    public static function tingkat(User $user, CarbonImmutable $kini): ?TingkatSedekah
    {
        if ($user->getKey() === null) {
            return null;
        }

        $kali = self::kueriLunasPeriode(PeriodePapan::Bulan, $kini)
            ->where('sedekah_qris.user_id', $user->id)
            ->where('sedekah_qris.sembunyikan_nama', false)
            ->count();

        return TingkatSedekah::dariKali($kali);
    }

    /**
     * @return Collection<int, object>
     */
    private static function ambilBarisPeringkat(
        PeriodePapan $periode,
        CarbonImmutable $kini,
        ?int $batas,
        string $ekspresiNilai,
        string $kolomUrut,
    ): Collection {
        if ($batas !== null && $batas <= 0) {
            return collect();
        }

        $tabelJamaah = (new Jamaah)->getTable();
        $namaEkspresi = self::ekspresiNama($tabelJamaah);

        $query = self::kueriLunasPeriode($periode, $kini)
            ->where('sedekah_qris.sembunyikan_nama', false)
            ->join('users', 'users.id', '=', 'sedekah_qris.user_id')
            ->leftJoin($tabelJamaah, "{$tabelJamaah}.user_id", '=', 'users.id')
            ->groupBy('sedekah_qris.user_id', 'users.name', "{$tabelJamaah}.nama")
            ->selectRaw("sedekah_qris.user_id, {$namaEkspresi} as nama, {$ekspresiNilai}, MIN(sedekah_qris.lunas_at) as pertama_at")
            ->orderByDesc($kolomUrut)
            ->orderBy('pertama_at')
            ->orderBy('sedekah_qris.user_id');

        if ($batas !== null) {
            $query->limit($batas);
        }

        return $query->toBase()->get();
    }

    /**
     * @param  array<string, true>  $daftarPekan
     * @return array{0: int, 1: string}
     */
    private static function hitungRangkaian(array $daftarPekan, CarbonImmutable $akhir): array
    {
        $pekan = 0;
        $kursor = $akhir;
        $awal = $akhir->toDateString();

        while (isset($daftarPekan[$kursor->toDateString()])) {
            $pekan++;
            $awal = $kursor->toDateString();
            $kursor = $kursor->subWeek();
        }

        return [$pekan, $awal];
    }

    private static function ekspresiNama(string $tabelJamaah): string
    {
        return "COALESCE(NULLIF(TRIM({$tabelJamaah}.nama), ''), users.name)";
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, string>
     */
    private static function namaUntukUserIds(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $tabelJamaah = (new Jamaah)->getTable();
        $namaEkspresi = self::ekspresiNama($tabelJamaah);

        return User::query()
            ->whereIn('users.id', $userIds)
            ->leftJoin($tabelJamaah, "{$tabelJamaah}.user_id", '=', 'users.id')
            ->selectRaw("users.id, {$namaEkspresi} as nama")
            ->toBase()
            ->pluck('nama', 'id')
            ->map(static fn (mixed $nama): string => (string) $nama)
            ->all();
    }

    /**
     * @param  Collection<int, object>  $baris
     * @return array<int, ?TingkatSedekah>
     */
    private static function tingkatUntukBaris(Collection $baris, CarbonImmutable $kini): array
    {
        if ($baris->isEmpty()) {
            return [];
        }

        /** @var list<int> $userIds */
        $userIds = $baris->pluck('user_id')->map(static fn (mixed $id): int => (int) $id)->all();

        return self::tingkatUntukUserIds($userIds, $kini);
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, ?TingkatSedekah>
     */
    private static function tingkatUntukUserIds(array $userIds, CarbonImmutable $kini): array
    {
        if ($userIds === []) {
            return [];
        }

        $kaliPerUser = self::kueriLunasPeriode(PeriodePapan::Bulan, $kini)
            ->where('sedekah_qris.sembunyikan_nama', false)
            ->whereIn('sedekah_qris.user_id', $userIds)
            ->groupBy('sedekah_qris.user_id')
            ->selectRaw('sedekah_qris.user_id, COUNT(*) as kali')
            ->toBase()
            ->pluck('kali', 'user_id');

        $hasil = [];
        foreach ($userIds as $userId) {
            $hasil[$userId] = TingkatSedekah::dariKali((int) ($kaliPerUser[$userId] ?? 0));
        }

        return $hasil;
    }

    /**
     * @return Builder<SedekahQris>
     */
    private static function kueriLunasPeriode(PeriodePapan $periode, CarbonImmutable $kini): Builder
    {
        $query = SedekahQris::query();
        $rentang = $periode->rentang($kini);

        if ($rentang === null) {
            return $query->where('sedekah_qris.status', StatusSedekahQris::Lunas);
        }

        return $query->lunasAntara($rentang[0], $rentang[1]);
    }
}

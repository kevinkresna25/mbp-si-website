<?php

namespace App\Support\Qris;

use App\Enums\PeriodeDonatur;
use App\Enums\StatusSedekahQris;
use App\Models\Jamaah;
use App\Models\SedekahQris;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DaftarDonatur
{
    private const string TIMEZONE = 'Asia/Jakarta';

    /**
     * Daftar sedekah QRIS lunas terbaru pada periode tertentu, menyamarkan nama yang bertanda Hamba Allah.
     *
     * @return Collection<int, array{nama: string, nominal: int, waktu: CarbonImmutable, hamba_allah: bool}>
     */
    public static function terbaru(PeriodeDonatur $periode, CarbonImmutable $kini, int $batas = 20, int $lewati = 0): Collection
    {
        if ($batas <= 0) {
            return collect();
        }

        $tabelJamaah = (new Jamaah)->getTable();
        $namaEkspresi = self::ekspresiNama($tabelJamaah);

        $baris = self::kueriLunasPeriode($periode, $kini)
            ->join('users', 'users.id', '=', 'sedekah_qris.user_id')
            ->leftJoin($tabelJamaah, "{$tabelJamaah}.user_id", '=', 'users.id')
            ->selectRaw("sedekah_qris.sembunyikan_nama, {$namaEkspresi} as nama, sedekah_qris.nominal, sedekah_qris.lunas_at")
            ->orderByDesc('sedekah_qris.lunas_at')
            ->orderByDesc('sedekah_qris.id')
            ->limit($batas)
            ->offset(max(0, $lewati))
            ->toBase()
            ->get();

        return $baris->map(static fn (object $item): array => [
            'nama' => (bool) $item->sembunyikan_nama ? 'Hamba Allah' : (string) $item->nama,
            'nominal' => (int) $item->nominal,
            'waktu' => CarbonImmutable::parse((string) $item->lunas_at, self::TIMEZONE)->setTimezone(self::TIMEZONE),
            'hamba_allah' => (bool) $item->sembunyikan_nama,
        ]);
    }

    /**
     * Jumlah seluruh sedekah QRIS lunas pada periode tertentu, termasuk sedekah bertanda Hamba Allah.
     */
    public static function jumlahSedekah(PeriodeDonatur $periode, CarbonImmutable $kini): int
    {
        return self::kueriLunasPeriode($periode, $kini)->count();
    }

    /**
     * Awal bulan WIB dari sedekah QRIS lunas pertama, atau null bila belum ada sedekah lunas.
     */
    public static function bulanPertama(): ?CarbonImmutable
    {
        $pertama = SedekahQris::query()
            ->where('status', StatusSedekahQris::Lunas)
            ->min('lunas_at');

        if ($pertama === null || $pertama === '') {
            return null;
        }

        return CarbonImmutable::parse((string) $pertama, self::TIMEZONE)
            ->setTimezone(self::TIMEZONE)
            ->startOfMonth()
            ->startOfDay();
    }

    /**
     * Daftar donatur terbesar pada periode tertentu menurut total nominal sedekah QRIS lunas (tanpa Hamba Allah).
     *
     * @return Collection<int, array{urutan: int, nama: string, total: int}>
     */
    public static function terbesar(PeriodeDonatur $periode, CarbonImmutable $kini, ?int $batas = 20): Collection
    {
        $baris = self::ambilBarisUrutan($periode, $kini, $batas, 'SUM(sedekah_qris.nominal) as total', 'total');

        return self::beriUrutan($baris, 'total')->map(static fn (array $item): array => [
            'urutan' => $item['urutan'],
            'nama' => $item['nama'],
            'total' => $item['nilai'],
        ]);
    }

    /**
     * Daftar donatur paling rutin pada periode tertentu menurut jumlah sedekah QRIS lunas (tanpa Hamba Allah).
     *
     * @return Collection<int, array{urutan: int, nama: string, kali: int}>
     */
    public static function palingRutin(PeriodeDonatur $periode, CarbonImmutable $kini, ?int $batas = 20): Collection
    {
        $baris = self::ambilBarisUrutan($periode, $kini, $batas, 'COUNT(*) as kali', 'kali');

        return self::beriUrutan($baris, 'kali')->map(static fn (array $item): array => [
            'urutan' => $item['urutan'],
            'nama' => $item['nama'],
            'kali' => $item['nilai'],
        ]);
    }

    /**
     * Total nominal dan jumlah donatur unik pada periode tertentu, termasuk sedekah bertanda Hamba Allah.
     *
     * @return array{total: int, donatur: int}
     */
    public static function ringkasan(PeriodeDonatur $periode, CarbonImmutable $kini): array
    {
        $ringkasan = self::kueriLunasPeriode($periode, $kini)
            ->selectRaw('COALESCE(SUM(sedekah_qris.nominal), 0) as total, COUNT(DISTINCT sedekah_qris.user_id) as donatur')
            ->toBase()
            ->first();

        return [
            'total' => (int) ($ringkasan->total ?? 0),
            'donatur' => (int) ($ringkasan->donatur ?? 0),
        ];
    }

    /**
     * Jumlah dan total nominal sedekah QRIS lunas yang namanya disembunyikan pada periode tertentu.
     *
     * @return array{jumlah: int, total: int}
     */
    public static function hambaAllah(PeriodeDonatur $periode, CarbonImmutable $kini): array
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
     * Urutan pengguna di daftar Paling Rutin bulan `$kini` beserta total donatur di daftar itu, atau null bila belum ada.
     *
     * @return array{urutan: int, dari: int}|null
     */
    public static function urutanRutin(User $user, CarbonImmutable $kini): ?array
    {
        if ($user->getKey() === null) {
            return null;
        }

        $baris = self::ambilBarisUrutan(PeriodeDonatur::Bulan, $kini, null, 'COUNT(*) as kali', 'kali');
        $daftar = self::beriUrutan($baris, 'kali');
        $dari = $daftar->count();
        $userId = (int) $user->getKey();

        foreach ($daftar as $item) {
            if ($item['user_id'] === $userId) {
                return [
                    'urutan' => $item['urutan'],
                    'dari' => $dari,
                ];
            }
        }

        return null;
    }

    /**
     * @return Collection<int, object>
     */
    private static function ambilBarisUrutan(
        PeriodeDonatur $periode,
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
     * @param  Collection<int, object>  $baris
     * @return Collection<int, array{urutan: int, user_id: int, nama: string, nilai: int}>
     */
    private static function beriUrutan(Collection $baris, string $kolomNilai): Collection
    {
        $urutanAktif = 0;
        $nilaiSebelumnya = null;

        return $baris->values()->map(static function (object $item, int $indeks) use (&$urutanAktif, &$nilaiSebelumnya, $kolomNilai): array {
            $nilai = (int) $item->{$kolomNilai};
            if ($nilai !== $nilaiSebelumnya) {
                $urutanAktif = $indeks + 1;
                $nilaiSebelumnya = $nilai;
            }

            return [
                'urutan' => $urutanAktif,
                'user_id' => (int) $item->user_id,
                'nama' => (string) $item->nama,
                'nilai' => $nilai,
            ];
        });
    }

    private static function ekspresiNama(string $tabelJamaah): string
    {
        return "COALESCE(NULLIF(TRIM({$tabelJamaah}.nama), ''), users.name)";
    }

    /**
     * @return Builder<SedekahQris>
     */
    private static function kueriLunasPeriode(PeriodeDonatur $periode, CarbonImmutable $kini): Builder
    {
        $query = SedekahQris::query();
        $rentang = $periode->rentang($kini);

        if ($rentang === null) {
            return $query->where('sedekah_qris.status', StatusSedekahQris::Lunas);
        }

        return $query->lunasAntara($rentang[0], $rentang[1]);
    }
}

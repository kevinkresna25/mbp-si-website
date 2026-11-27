<?php

namespace App\Support\Qris;

use App\Enums\PeriodePapan;
use App\Enums\StatusSedekahQris;
use App\Enums\TingkatSedekah;
use App\Models\Jamaah;
use App\Models\SedekahQris;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PapanSedekah
{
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
        $namaEkspresi = "COALESCE(NULLIF(TRIM({$tabelJamaah}.nama), ''), users.name)";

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
     * @return array<int, ?TingkatSedekah>
     */
    private static function tingkatUntukBaris(Collection $baris, CarbonImmutable $kini): array
    {
        if ($baris->isEmpty()) {
            return [];
        }

        $userIds = $baris->pluck('user_id')->map(static fn (mixed $id): int => (int) $id)->all();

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

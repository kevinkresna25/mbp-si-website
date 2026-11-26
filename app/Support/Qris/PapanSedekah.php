<?php

namespace App\Support\Qris;

use App\Models\SedekahQris;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class PapanSedekah
{
    /**
     * Peringkat Terajin pada bulan tertentu menurut jumlah hari berbeda bersedekah (WIB).
     *
     * @return Collection<int, array{nama: string, hari: int}>
     */
    public static function terajin(int $tahun, int $bulan, int $batas = 10): Collection
    {
        $query = self::peringkatBulan($tahun, $bulan, $batas);
        if ($query === null) {
            return collect();
        }

        return $query
            ->selectRaw('users.name as nama, COUNT(DISTINCT DATE(sedekah_qris.lunas_at)) as hari, MIN(sedekah_qris.lunas_at) as pertama_at')
            ->orderByDesc('hari')
            ->orderBy('pertama_at')
            ->orderBy('sedekah_qris.user_id')
            ->toBase()
            ->get()
            ->map(static fn (object $baris): array => [
                'nama' => (string) $baris->nama,
                'hari' => (int) $baris->hari,
            ]);
    }

    /**
     * Peringkat Terbanyak pada bulan tertentu menurut total nominal tanpa menampilkan nominalnya.
     *
     * @return Collection<int, array{nama: string}>
     */
    public static function terbanyak(int $tahun, int $bulan, int $batas = 10): Collection
    {
        $query = self::peringkatBulan($tahun, $bulan, $batas);
        if ($query === null) {
            return collect();
        }

        return $query
            ->selectRaw('users.name as nama, SUM(sedekah_qris.nominal) as total, MIN(sedekah_qris.lunas_at) as pertama_at')
            ->orderByDesc('total')
            ->orderBy('pertama_at')
            ->orderBy('sedekah_qris.user_id')
            ->toBase()
            ->get()
            ->map(static fn (object $baris): array => [
                'nama' => (string) $baris->nama,
            ]);
    }

    /**
     * Jumlah sedekah QRIS lunas pada bulan tertentu yang namanya disembunyikan.
     */
    public static function hambaAllah(int $tahun, int $bulan): int
    {
        self::validasiPeriode($tahun, $bulan);

        return SedekahQris::query()
            ->lunasPadaBulan($tahun, $bulan)
            ->where('sembunyikan_nama', true)
            ->count();
    }

    /**
     * @return Builder<SedekahQris>|null
     */
    private static function peringkatBulan(int $tahun, int $bulan, int $batas): ?Builder
    {
        self::validasiPeriode($tahun, $bulan);

        if ($batas <= 0) {
            return null;
        }

        return SedekahQris::query()
            ->lunasPadaBulan($tahun, $bulan)
            ->where('sedekah_qris.sembunyikan_nama', false)
            ->join('users', 'users.id', '=', 'sedekah_qris.user_id')
            ->groupBy('sedekah_qris.user_id', 'users.name')
            ->limit($batas);
    }

    private static function validasiPeriode(int $tahun, int $bulan): void
    {
        if ($tahun < 1 || $tahun > 9999 || $bulan < 1 || $bulan > 12) {
            throw new InvalidArgumentException('Tahun atau bulan Papan Sedekah tidak valid.');
        }
    }
}

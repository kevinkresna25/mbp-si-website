<?php

namespace App\Support;

use App\Enums\Arah;
use App\Enums\JenisKategori;
use App\Enums\JenisTransaksi;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\Transaksi;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class LaporanBulanan
{
    /**
     * Menyusun laporan keuangan bulanan per Dana dan saldo akhir per Rekening.
     *
     * @return array{
     *     periode: string,
     *     dana: list<array{
     *         id: int,
     *         nama: string,
     *         saldo_awal_bulan: int,
     *         saldo_awal_peralihan: int,
     *         pemasukan: list<array{kategori: string, jumlah: int}>,
     *         total_pemasukan: int,
     *         pengeluaran: list<array{kategori: string, jumlah: int}>,
     *         total_pengeluaran: int,
     *         pindah_dana_masuk: int,
     *         pindah_dana_keluar: int,
     *         saldo_akhir_bulan: int,
     *     }>,
     *     rekening: list<array{dana: string, rekening: string, saldo: int}>,
     * }
     */
    public static function buat(int $tahun, int $bulan): array
    {
        if ($tahun < 1 || $tahun > 9999 || $bulan < 1 || $bulan > 12) {
            throw new InvalidArgumentException('Tahun atau bulan laporan tidak valid.');
        }

        $timezone = config('app.timezone');
        $awalBulan = CarbonImmutable::create($tahun, $bulan, 1, 0, 0, 0, $timezone)->startOfDay();
        $akhirBulan = $awalBulan->endOfMonth()->startOfDay();

        $awalStr = $awalBulan->format('Y-m-d');
        $akhirStr = $akhirBulan->format('Y-m-d');

        $danas = Dana::query()->orderBy('id')->get();
        $rekenings = Rekening::query()->orderBy('id')->get();
        $kategoris = Kategori::query()->orderBy('id')->get();

        $saldoAwalPerDana = self::hitungSaldoSebelum($awalStr);
        $ringkasanBulanPerDana = self::ambilRingkasanBulan($awalStr, $akhirStr);
        $saldoRekening = self::hitungSaldoRekeningAkhir($akhirStr, $danas, $rekenings);

        $hasilDana = [];
        foreach ($danas as $dana) {
            $saldoAwalBulan = $saldoAwalPerDana[$dana->id] ?? 0;
            $barisBulan = $ringkasanBulanPerDana->get($dana->id, collect());
            $ringkasan = self::ringkasDanaBulan($barisBulan, $kategoris);

            $saldoAkhirBulan = $saldoAwalBulan
                + $ringkasan['saldo_awal_peralihan']
                + $ringkasan['total_pemasukan']
                - $ringkasan['total_pengeluaran']
                + $ringkasan['pindah_dana_masuk']
                - $ringkasan['pindah_dana_keluar'];

            $punyaAktivitasPeriode = $barisBulan->isNotEmpty() || $saldoAwalBulan !== 0 || $saldoAkhirBulan !== 0;

            if (! $dana->aktif && ! $punyaAktivitasPeriode) {
                continue;
            }

            $hasilDana[] = [
                'id' => $dana->id,
                'nama' => $dana->nama,
                'saldo_awal_bulan' => $saldoAwalBulan,
                'saldo_awal_peralihan' => $ringkasan['saldo_awal_peralihan'],
                'pemasukan' => $ringkasan['pemasukan'],
                'total_pemasukan' => $ringkasan['total_pemasukan'],
                'pengeluaran' => $ringkasan['pengeluaran'],
                'total_pengeluaran' => $ringkasan['total_pengeluaran'],
                'pindah_dana_masuk' => $ringkasan['pindah_dana_masuk'],
                'pindah_dana_keluar' => $ringkasan['pindah_dana_keluar'],
                'saldo_akhir_bulan' => $saldoAkhirBulan,
            ];
        }

        return [
            'periode' => $awalBulan->locale('id')->translatedFormat('F Y'),
            'dana' => $hasilDana,
            'rekening' => $saldoRekening,
        ];
    }

    /**
     * @return array<int, int>
     */
    private static function hitungSaldoSebelum(string $awalBulan): array
    {
        $rows = Transaksi::berlaku()
            ->toBase()
            ->where('tanggal', '<', $awalBulan)
            ->groupBy('dana_id')
            ->selectRaw(
                'dana_id, COALESCE(SUM(CASE WHEN arah = ? THEN nominal ELSE 0 END), 0) as masuk, COALESCE(SUM(CASE WHEN arah = ? THEN nominal ELSE 0 END), 0) as keluar',
                [Arah::Masuk->value, Arah::Keluar->value],
            )
            ->get();

        $hasil = [];
        foreach ($rows as $row) {
            $hasil[(int) $row->dana_id] = (int) $row->masuk - (int) $row->keluar;
        }

        return $hasil;
    }

    /**
     * @return Collection<int, Collection<int, object>>
     */
    private static function ambilRingkasanBulan(string $awalBulan, string $akhirBulan): Collection
    {
        return Transaksi::berlaku()
            ->toBase()
            ->whereBetween('tanggal', [$awalBulan, $akhirBulan])
            ->groupBy('dana_id', 'jenis', 'arah', 'kategori_id')
            ->selectRaw('dana_id, jenis, arah, kategori_id, COALESCE(SUM(nominal), 0) as total')
            ->get()
            ->groupBy(fn (object $row): int => (int) $row->dana_id);
    }

    /**
     * @param  Collection<int, object>  $barisBulan
     * @param  Collection<int, Kategori>  $kategoris
     * @return array{
     *     saldo_awal_peralihan: int,
     *     pemasukan: list<array{kategori: string, jumlah: int}>,
     *     total_pemasukan: int,
     *     pengeluaran: list<array{kategori: string, jumlah: int}>,
     *     total_pengeluaran: int,
     *     pindah_dana_masuk: int,
     *     pindah_dana_keluar: int,
     * }
     */
    private static function ringkasDanaBulan(Collection $barisBulan, Collection $kategoris): array
    {
        $kategoriById = $kategoris->keyBy('id');

        $saldoAwalPeralihan = 0;
        $pindahDanaMasuk = 0;
        $pindahDanaKeluar = 0;
        $jumlahPerKategori = [];

        foreach ($barisBulan as $row) {
            $total = (int) $row->total;
            $jenis = JenisTransaksi::tryFrom((string) $row->jenis);
            $arah = Arah::tryFrom((string) $row->arah);

            if ($jenis === null || $arah === null) {
                continue;
            }

            if ($jenis === JenisTransaksi::SaldoAwal) {
                $saldoAwalPeralihan += $arah === Arah::Masuk ? $total : -$total;

                continue;
            }

            if ($jenis === JenisTransaksi::PindahDana) {
                if ($arah === Arah::Masuk) {
                    $pindahDanaMasuk += $total;
                } else {
                    $pindahDanaKeluar += $total;
                }

                continue;
            }

            if ($jenis === JenisTransaksi::Transfer || $row->kategori_id === null) {
                continue;
            }

            $kategoriId = (int) $row->kategori_id;
            $kategori = $kategoriById->get($kategoriId);
            if ($kategori === null) {
                continue;
            }

            $selisih = match ($kategori->jenis) {
                JenisKategori::Pemasukan => $arah === Arah::Masuk ? $total : -$total,
                JenisKategori::Pengeluaran => $arah === Arah::Keluar ? $total : -$total,
            };

            $jumlahPerKategori[$kategoriId] = ($jumlahPerKategori[$kategoriId] ?? 0) + $selisih;
        }

        $pemasukan = [];
        $pengeluaran = [];
        $totalPemasukan = 0;
        $totalPengeluaran = 0;

        foreach ($kategoris as $kategori) {
            $jumlah = $jumlahPerKategori[$kategori->id] ?? 0;
            if ($jumlah === 0) {
                continue;
            }

            $item = [
                'kategori' => $kategori->nama,
                'jumlah' => $jumlah,
            ];

            if ($kategori->jenis === JenisKategori::Pemasukan) {
                $pemasukan[] = $item;
                $totalPemasukan += $jumlah;
            } else {
                $pengeluaran[] = $item;
                $totalPengeluaran += $jumlah;
            }
        }

        return [
            'saldo_awal_peralihan' => $saldoAwalPeralihan,
            'pemasukan' => $pemasukan,
            'total_pemasukan' => $totalPemasukan,
            'pengeluaran' => $pengeluaran,
            'total_pengeluaran' => $totalPengeluaran,
            'pindah_dana_masuk' => $pindahDanaMasuk,
            'pindah_dana_keluar' => $pindahDanaKeluar,
        ];
    }

    /**
     * @param  Collection<int, Dana>  $danas
     * @param  Collection<int, Rekening>  $rekenings
     * @return list<array{dana: string, rekening: string, saldo: int}>
     */
    private static function hitungSaldoRekeningAkhir(
        string $akhirBulan,
        Collection $danas,
        Collection $rekenings,
    ): array {
        $rows = Transaksi::berlaku()
            ->toBase()
            ->where('tanggal', '<=', $akhirBulan)
            ->groupBy('dana_id', 'rekening_id')
            ->selectRaw(
                'dana_id, rekening_id, COALESCE(SUM(CASE WHEN arah = ? THEN nominal ELSE 0 END), 0) as masuk, COALESCE(SUM(CASE WHEN arah = ? THEN nominal ELSE 0 END), 0) as keluar',
                [Arah::Masuk->value, Arah::Keluar->value],
            )
            ->get();

        $saldoMap = [];
        foreach ($rows as $row) {
            $saldo = (int) $row->masuk - (int) $row->keluar;
            if ($saldo !== 0) {
                $saldoMap[(int) $row->dana_id][(int) $row->rekening_id] = $saldo;
            }
        }

        $hasil = [];
        foreach ($danas as $dana) {
            foreach ($rekenings as $rekening) {
                $saldo = $saldoMap[$dana->id][$rekening->id] ?? 0;
                if ($saldo === 0) {
                    continue;
                }

                $hasil[] = [
                    'dana' => $dana->nama,
                    'rekening' => $rekening->nama,
                    'saldo' => $saldo,
                ];
            }
        }

        return $hasil;
    }
}

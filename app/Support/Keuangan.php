<?php

namespace App\Support;

use App\Enums\Arah;
use App\Enums\JenisKategori;
use App\Enums\JenisTransaksi;
use App\Exceptions\KeuanganException;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\Transaksi;
use App\Models\TutupBuku;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class Keuangan
{
    private const int MAX_NOMINAL = 1_000_000_000_000;

    /**
     * Mencatat Transaksi biasa (pemasukan atau pengeluaran sesuai Kategori).
     *
     * @param  array{tanggal: string, kategori_id: int, dana_id: int, rekening_id: int, nominal: int, keterangan?: ?string, bukti?: ?string}  $data
     */
    public function catat(array $data, User $oleh): Transaksi
    {
        Gate::forUser($oleh)->authorize('catat', Transaksi::class);

        $nominal = (int) ($data['nominal'] ?? 0);
        $this->validasiNominal($nominal);
        $tanggal = $this->parseDanValidasiTanggal((string) ($data['tanggal'] ?? ''));

        return DB::transaction(function () use ($data, $nominal, $tanggal, $oleh): Transaksi {
            $rekeningId = (int) $data['rekening_id'];
            $rekening = $this->kunciRekening([$rekeningId])->get($rekeningId);

            $this->pastikanBulanTerbuka($tanggal);

            $dana = Dana::query()->findOrFail((int) $data['dana_id']);
            $kategori = Kategori::query()->findOrFail((int) $data['kategori_id']);

            $this->pastikanAktif($dana, $rekening, $kategori);

            $arah = $kategori->jenis === JenisKategori::Pemasukan ? Arah::Masuk : Arah::Keluar;
            $pasanganSaldo = $this->catatSaldoSebelum([[$dana, $rekening]]);

            $transaksi = Transaksi::create([
                'tanggal' => $tanggal->format('Y-m-d'),
                'jenis' => JenisTransaksi::Biasa,
                'arah' => $arah,
                'dana_id' => $dana->id,
                'rekening_id' => $rekening->id,
                'kategori_id' => $kategori->id,
                'nominal' => $nominal,
                'keterangan' => $data['keterangan'] ?? null,
                'bukti' => $data['bukti'] ?? null,
                'dibuat_oleh' => $oleh->id,
            ]);

            $this->pastikanSaldoCukup($pasanganSaldo);

            return $transaksi;
        });
    }

    /**
     * Mencatat Saldo Awal peralihan untuk satu pasangan Dana × Rekening.
     */
    public function saldoAwal(int $danaId, int $rekeningId, int $nominal, string $tanggal, User $oleh): Transaksi
    {
        Gate::forUser($oleh)->authorize('saldoAwal', Transaksi::class);

        $this->validasiNominal($nominal);
        $tanggalParsed = $this->parseDanValidasiTanggal($tanggal);

        return DB::transaction(function () use ($danaId, $rekeningId, $nominal, $tanggalParsed, $oleh): Transaksi {
            $rekening = $this->kunciRekening([$rekeningId])->get($rekeningId);

            $this->pastikanBulanTerbuka($tanggalParsed);

            $dana = Dana::query()->findOrFail($danaId);
            $this->pastikanAktif($dana, $rekening);

            $pasanganSaldo = $this->catatSaldoSebelum([[$dana, $rekening]]);

            $transaksi = Transaksi::create([
                'tanggal' => $tanggalParsed->format('Y-m-d'),
                'jenis' => JenisTransaksi::SaldoAwal,
                'arah' => Arah::Masuk,
                'dana_id' => $dana->id,
                'rekening_id' => $rekening->id,
                'kategori_id' => null,
                'nominal' => $nominal,
                'dibuat_oleh' => $oleh->id,
            ]);

            $this->pastikanSaldoCukup($pasanganSaldo);

            return $transaksi;
        });
    }

    /**
     * Memindahkan uang antar-Rekening dalam satu Dana (bukan pemasukan atau pengeluaran).
     *
     * @return array{0: Transaksi, 1: Transaksi}
     */
    public function transfer(
        int $danaId,
        int $dariRekeningId,
        int $keRekeningId,
        int $nominal,
        string $tanggal,
        ?string $keterangan,
        User $oleh,
    ): array {
        Gate::forUser($oleh)->authorize('transfer', Transaksi::class);

        if ($dariRekeningId === $keRekeningId) {
            throw new KeuanganException('Rekening asal dan tujuan harus berbeda.');
        }

        $this->validasiNominal($nominal);
        $tanggalParsed = $this->parseDanValidasiTanggal($tanggal);

        return DB::transaction(function () use (
            $danaId,
            $dariRekeningId,
            $keRekeningId,
            $nominal,
            $tanggalParsed,
            $keterangan,
            $oleh,
        ): array {
            $rekenings = $this->kunciRekening([$dariRekeningId, $keRekeningId]);
            $dariRekening = $rekenings->get($dariRekeningId);
            $keRekening = $rekenings->get($keRekeningId);

            $this->pastikanBulanTerbuka($tanggalParsed);

            $dana = Dana::query()->findOrFail($danaId);
            $this->pastikanAktif($dana, $dariRekening, $keRekening);

            $pasanganSaldo = $this->catatSaldoSebelum([
                [$dana, $dariRekening],
                [$dana, $keRekening],
            ]);

            $dasar = [
                'tanggal' => $tanggalParsed->format('Y-m-d'),
                'jenis' => JenisTransaksi::Transfer,
                'dana_id' => $dana->id,
                'kategori_id' => null,
                'nominal' => $nominal,
                'keterangan' => $keterangan,
                'dibuat_oleh' => $oleh->id,
            ];

            $hasil = $this->buatPasanganTransaksi(
                [...$dasar, 'arah' => Arah::Keluar, 'rekening_id' => $dariRekening->id],
                [...$dasar, 'arah' => Arah::Masuk, 'rekening_id' => $keRekening->id],
            );

            $this->pastikanSaldoCukup($pasanganSaldo);

            return $hasil;
        });
    }

    /**
     * Memindahkan kepemilikan uang antar-Dana dalam satu Rekening (bukan pemasukan atau pengeluaran).
     *
     * @return array{0: Transaksi, 1: Transaksi}
     */
    public function pindahDana(
        int $dariDanaId,
        int $keDanaId,
        int $rekeningId,
        int $nominal,
        string $tanggal,
        string $alasan,
        User $oleh,
    ): array {
        Gate::forUser($oleh)->authorize('pindahDana', Transaksi::class);

        $alasan = trim($alasan);
        if ($alasan === '') {
            throw new KeuanganException('Alasan wajib diisi.');
        }

        if ($dariDanaId === $keDanaId) {
            throw new KeuanganException('Dana asal dan tujuan harus berbeda.');
        }

        $this->validasiNominal($nominal);
        $tanggalParsed = $this->parseDanValidasiTanggal($tanggal);

        return DB::transaction(function () use (
            $dariDanaId,
            $keDanaId,
            $rekeningId,
            $nominal,
            $tanggalParsed,
            $alasan,
            $oleh,
        ): array {
            $rekening = $this->kunciRekening([$rekeningId])->get($rekeningId);

            $this->pastikanBulanTerbuka($tanggalParsed);

            $dariDana = Dana::query()->findOrFail($dariDanaId);
            $keDana = Dana::query()->findOrFail($keDanaId);
            $this->pastikanAktif($dariDana, $keDana, $rekening);

            if ($dariDana->isZakat()) {
                throw new KeuanganException('Dana Zakat tidak bisa dipindahkan ke Dana lain.');
            }

            $pasanganSaldo = $this->catatSaldoSebelum([
                [$dariDana, $rekening],
                [$keDana, $rekening],
            ]);

            $dasar = [
                'tanggal' => $tanggalParsed->format('Y-m-d'),
                'jenis' => JenisTransaksi::PindahDana,
                'rekening_id' => $rekening->id,
                'kategori_id' => null,
                'nominal' => $nominal,
                'keterangan' => $alasan,
                'dibuat_oleh' => $oleh->id,
            ];

            $hasil = $this->buatPasanganTransaksi(
                [...$dasar, 'arah' => Arah::Keluar, 'dana_id' => $dariDana->id],
                [...$dasar, 'arah' => Arah::Masuk, 'dana_id' => $keDana->id],
            );

            $this->pastikanSaldoCukup($pasanganSaldo);

            return $hasil;
        });
    }

    public function saldo(int $danaId, int $rekeningId): int
    {
        return $this->hitungSaldo($danaId, $rekeningId);
    }

    public function saldoDana(int $danaId): int
    {
        return $this->hitungSaldo($danaId, null);
    }

    public function saldoRekening(int $rekeningId): int
    {
        return $this->hitungSaldo(null, $rekeningId);
    }

    public function bulanTerakhirDitutup(): ?CarbonImmutable
    {
        $terakhir = TutupBuku::query()
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->first();

        if ($terakhir === null) {
            return null;
        }

        return CarbonImmutable::create($terakhir->tahun, $terakhir->bulan, 1, 0, 0, 0, config('app.timezone'));
    }

    private function hitungSaldo(?int $danaId, ?int $rekeningId): int
    {
        $query = Transaksi::berlaku()->toBase();

        if ($danaId !== null) {
            $query->where('dana_id', $danaId);
        }

        if ($rekeningId !== null) {
            $query->where('rekening_id', $rekeningId);
        }

        $row = $query
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN arah = ? THEN nominal ELSE 0 END), 0) as masuk, COALESCE(SUM(CASE WHEN arah = ? THEN nominal ELSE 0 END), 0) as keluar',
                [Arah::Masuk->value, Arah::Keluar->value],
            )
            ->first();

        return (int) ($row->masuk ?? 0) - (int) ($row->keluar ?? 0);
    }

    private function validasiNominal(int $nominal): void
    {
        if ($nominal < 1) {
            throw new KeuanganException('Nominal harus lebih dari 0.');
        }

        if ($nominal > self::MAX_NOMINAL) {
            throw new KeuanganException('Nominal terlalu besar.');
        }
    }

    private function parseDanValidasiTanggal(string $tanggal): CarbonImmutable
    {
        $timezone = config('app.timezone');
        $parsed = CarbonImmutable::parse($tanggal, $timezone)
            ->setTimezone($timezone)
            ->startOfDay();

        $hariIni = now()->toImmutable()->startOfDay();

        if ($parsed->greaterThan($hariIni)) {
            throw new KeuanganException('Tanggal tidak boleh setelah hari ini.');
        }

        return $parsed;
    }

    private function pastikanBulanTerbuka(CarbonImmutable $tanggal): void
    {
        $terakhirDitutup = $this->bulanTerakhirDitutup();
        $bulanTanggal = $tanggal->startOfMonth();

        if ($terakhirDitutup !== null && $bulanTanggal->lessThanOrEqualTo($terakhirDitutup)) {
            $namaBulan = $bulanTanggal->locale('id')->translatedFormat('F Y');

            throw new KeuanganException("Bulan {$namaBulan} sudah Tutup Buku.");
        }
    }

    /**
     * Mengunci baris Rekening secara deterministik sebelum menghitung atau mengubah saldo.
     *
     * @param  list<int>  $rekeningIds
     * @return Collection<int, Rekening>
     */
    private function kunciRekening(array $rekeningIds): Collection
    {
        $uniqueIds = array_values(array_unique($rekeningIds));
        sort($uniqueIds);

        $rekenings = Rekening::query()
            ->whereKey($uniqueIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($uniqueIds as $id) {
            if (! $rekenings->has($id)) {
                throw (new ModelNotFoundException)->setModel(Rekening::class, [$id]);
            }
        }

        return $rekenings;
    }

    private function pastikanAktif(Dana|Rekening|Kategori ...$entities): void
    {
        foreach ($entities as $entity) {
            if (! $entity->aktif) {
                throw new KeuanganException("{$entity->nama} sudah nonaktif.");
            }
        }
    }

    /**
     * @param  list<array{0: Dana, 1: Rekening}>  $pasangan
     * @return list<array{dana: Dana, rekening: Rekening, saldo_sebelum: int}>
     */
    private function catatSaldoSebelum(array $pasangan): array
    {
        $hasil = [];
        foreach ($pasangan as [$dana, $rekening]) {
            $hasil[] = [
                'dana' => $dana,
                'rekening' => $rekening,
                'saldo_sebelum' => $this->saldo($dana->id, $rekening->id),
            ];
        }

        return $hasil;
    }

    /**
     * @param  list<array{dana: Dana, rekening: Rekening, saldo_sebelum: int}>  $pasangan
     */
    private function pastikanSaldoCukup(array $pasangan): void
    {
        foreach ($pasangan as $item) {
            $dana = $item['dana'];
            $rekening = $item['rekening'];

            if ($this->saldo($dana->id, $rekening->id) < 0) {
                $tersedia = Rupiah::format($item['saldo_sebelum']);

                throw new KeuanganException("Saldo {$dana->nama} di {$rekening->nama} tidak cukup. Tersedia {$tersedia}.");
            }
        }
    }

    /**
     * @param  array<string, mixed>  $atributKeluar
     * @param  array<string, mixed>  $atributMasuk
     * @return array{0: Transaksi, 1: Transaksi}
     */
    private function buatPasanganTransaksi(array $atributKeluar, array $atributMasuk): array
    {
        $keluar = Transaksi::create($atributKeluar);
        $masuk = Transaksi::create([
            ...$atributMasuk,
            'pasangan_id' => $keluar->id,
        ]);

        $keluar->update(['pasangan_id' => $masuk->id]);

        return [$keluar, $masuk];
    }
}

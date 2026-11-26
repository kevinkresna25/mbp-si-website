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
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use ValueError;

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

        return $this->simpanTransaksiBiasa($data, $oleh);
    }

    /**
     * Mencatat Transaksi biasa oleh sistem tanpa pemeriksaan Gate, khusus untuk pelunasan Sedekah QRIS.
     *
     * @param  array{tanggal: string, kategori_id: int, dana_id: int, rekening_id: int, nominal: int, keterangan?: ?string, bukti?: ?string}  $data
     */
    public function catatSistem(array $data, User $atasNama): Transaksi
    {
        return $this->simpanTransaksiBiasa($data, $atasNama);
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

            $this->pastikanSaldoCukup($pasanganSaldo, $tanggalParsed);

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

            $this->pastikanSaldoCukup($pasanganSaldo, $tanggalParsed);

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

        $alasan = $this->validasiAlasan($alasan);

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

            $this->pastikanSaldoCukup($pasanganSaldo, $tanggalParsed);

            return $hasil;
        });
    }

    /**
     * Membatalkan Transaksi beserta pasangannya (untuk Transfer dan Pindah Dana) tanpa menghapus baris.
     */
    public function batalkan(Transaksi $t, string $alasan, User $oleh): void
    {
        Gate::forUser($oleh)->authorize('batalkan', $t);

        $alasan = $this->validasiAlasan($alasan);

        DB::transaction(function () use ($t, $alasan, $oleh): void {
            $awal = Transaksi::query()->findOrFail($t->id);
            $rekeningIds = [$awal->rekening_id];

            if ($awal->pasangan_id !== null) {
                $pasanganAwal = Transaksi::query()->find($awal->pasangan_id);
                if ($pasanganAwal !== null) {
                    $rekeningIds[] = $pasanganAwal->rekening_id;
                }
            }

            $this->kunciRekening($rekeningIds);

            $transaksi = Transaksi::query()
                ->with(['dana', 'rekening'])
                ->lockForUpdate()
                ->findOrFail($t->id);

            Gate::forUser($oleh)->authorize('batalkan', $transaksi);

            $pasangan = null;
            if ($transaksi->pasangan_id !== null) {
                $pasangan = Transaksi::query()
                    ->with(['dana', 'rekening'])
                    ->lockForUpdate()
                    ->find($transaksi->pasangan_id);
            }

            $pasanganSaldo = [[$transaksi->dana, $transaksi->rekening]];
            if ($pasangan !== null) {
                $pasanganSaldo[] = [$pasangan->dana, $pasangan->rekening];
            }

            $cekSaldo = $this->catatSaldoSebelum($this->pasanganUnik($pasanganSaldo));

            $dataBatal = [
                'dibatalkan_at' => now(),
                'dibatalkan_oleh' => $oleh->id,
                'alasan_batal' => $alasan,
            ];

            $transaksi->update($dataBatal);
            $pasangan?->update($dataBatal);

            $tanggalMulai = $transaksi->tanggal;
            if ($pasangan !== null && $pasangan->tanggal->lessThan($tanggalMulai)) {
                $tanggalMulai = $pasangan->tanggal;
            }

            $this->pastikanSaldoCukup($cekSaldo, $tanggalMulai);
        });

        $t->refresh();
    }

    /**
     * Membatalkan Transaksi biasa lama dan mencatat penggantinya dalam satu transaksi DB.
     *
     * @param  array{tanggal: string, kategori_id: int, dana_id: int, rekening_id: int, nominal: int, keterangan?: ?string, bukti?: ?string}  $dataBaru
     */
    public function koreksi(Transaksi $lama, array $dataBaru, string $alasan, User $oleh): Transaksi
    {
        Gate::forUser($oleh)->authorize('koreksi', $lama);

        $alasan = $this->validasiAlasan($alasan);
        $input = $this->siapkanInputBiasa($dataBaru);

        $baru = DB::transaction(function () use ($lama, $input, $alasan, $oleh): Transaksi {
            $awal = Transaksi::query()->findOrFail($lama->id);
            $rekenings = $this->kunciRekening([$awal->rekening_id, $input['rekening_id']]);
            $rekeningBaru = $rekenings->get($input['rekening_id']);

            $transaksiLama = Transaksi::query()
                ->with(['dana', 'rekening'])
                ->lockForUpdate()
                ->findOrFail($lama->id);

            Gate::forUser($oleh)->authorize('koreksi', $transaksiLama);

            $this->pastikanBulanTerbuka($input['tanggal']);

            [$danaBaru, $kategoriBaru] = $this->muatDanaDanKategoriAktif(
                $input['dana_id'],
                $rekeningBaru,
                $input['kategori_id'],
            );

            $cekSaldo = $this->catatSaldoSebelum($this->pasanganUnik([
                [$transaksiLama->dana, $transaksiLama->rekening],
                [$danaBaru, $rekeningBaru],
            ]));

            $transaksiLama->update([
                'dibatalkan_at' => now(),
                'dibatalkan_oleh' => $oleh->id,
                'alasan_batal' => $alasan,
            ]);

            $transaksiBaru = Transaksi::create([
                'tanggal' => $input['tanggal']->format('Y-m-d'),
                'jenis' => JenisTransaksi::Biasa,
                'arah' => $this->arahDariKategori($kategoriBaru),
                'dana_id' => $danaBaru->id,
                'rekening_id' => $rekeningBaru->id,
                'kategori_id' => $kategoriBaru->id,
                'nominal' => $input['nominal'],
                'keterangan' => $input['keterangan'],
                'bukti' => $input['bukti'],
                'rujukan_id' => $transaksiLama->id,
                'dibuat_oleh' => $oleh->id,
            ]);

            $bulanLama = $this->awalBulan($transaksiLama->tanggal);
            $bulanBaru = $this->awalBulan($input['tanggal']);
            $tanggalMulai = $bulanLama->lessThan($bulanBaru) ? $bulanLama : $bulanBaru;

            $this->pastikanSaldoCukup($cekSaldo, $tanggalMulai);

            return $transaksiBaru;
        });

        $lama->refresh();

        return $baru;
    }

    /**
     * Mencatat Transaksi Penyesuaian di bulan terbuka untuk membetulkan Transaksi di bulan tertutup.
     *
     * @param  array{tanggal: string, kategori_id: int, dana_id: int, rekening_id: int, arah: Arah|string, nominal: int, bukti?: ?string}  $data
     */
    public function penyesuaian(Transaksi $lama, array $data, string $alasan, User $oleh): Transaksi
    {
        Gate::forUser($oleh)->authorize('penyesuaian', Transaksi::class);

        $alasan = $this->validasiAlasan($alasan);

        if (! $this->bulanSudahDitutup($lama->tanggal)) {
            throw new KeuanganException('Transaksi ini belum Tutup Buku. Gunakan Koreksi.');
        }

        $input = $this->siapkanInputBiasa($data);
        $arah = $this->parseArah($data['arah'] ?? null);

        return DB::transaction(function () use ($lama, $input, $arah, $alasan, $oleh): Transaksi {
            $rekening = $this->kunciRekening([$input['rekening_id']])->get($input['rekening_id']);

            $transaksiLama = Transaksi::query()->findOrFail($lama->id);
            if (! $this->bulanSudahDitutup($transaksiLama->tanggal)) {
                throw new KeuanganException('Transaksi ini belum Tutup Buku. Gunakan Koreksi.');
            }

            $this->pastikanBulanTerbuka($input['tanggal']);

            [$dana, $kategori] = $this->muatDanaDanKategoriAktif(
                $input['dana_id'],
                $rekening,
                $input['kategori_id'],
            );

            $pasanganSaldo = $this->catatSaldoSebelum([[$dana, $rekening]]);

            $transaksi = Transaksi::create([
                'tanggal' => $input['tanggal']->format('Y-m-d'),
                'jenis' => JenisTransaksi::Penyesuaian,
                'arah' => $arah,
                'dana_id' => $dana->id,
                'rekening_id' => $rekening->id,
                'kategori_id' => $kategori->id,
                'nominal' => $input['nominal'],
                'keterangan' => $alasan,
                'bukti' => $input['bukti'],
                'rujukan_id' => $transaksiLama->id,
                'dibuat_oleh' => $oleh->id,
            ]);

            $this->pastikanSaldoCukup($pasanganSaldo, $input['tanggal']);

            return $transaksi;
        });
    }

    /**
     * Mengunci satu bulan kalender secara berurutan agar Transaksi di dalamnya tidak bisa diubah lagi.
     */
    public function tutupBuku(int $tahun, int $bulan, User $oleh): TutupBuku
    {
        Gate::forUser($oleh)->authorize('tutupBuku', Transaksi::class);

        return DB::transaction(function () use ($tahun, $bulan, $oleh): TutupBuku {
            // Mengunci seluruh Rekening secara deterministik agar Tutup Buku tidak berpacu dengan penulisan Transaksi.
            Rekening::query()->orderBy('id')->lockForUpdate()->get();

            $bisaDitutup = $this->bulanBisaDitutup();

            if ($bisaDitutup === null) {
                throw new KeuanganException('Belum ada bulan yang bisa ditutup.');
            }

            if ($tahun !== $bisaDitutup->year || $bulan !== $bisaDitutup->month) {
                $namaBulan = $bisaDitutup->locale('id')->translatedFormat('F Y');

                throw new KeuanganException("Bulan yang bisa ditutup sekarang: {$namaBulan}.");
            }

            return TutupBuku::create([
                'tahun' => $tahun,
                'bulan' => $bulan,
                'ditutup_oleh' => $oleh->id,
            ]);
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

    public function bulanBisaDitutup(): ?CarbonImmutable
    {
        $terakhir = $this->bulanTerakhirDitutup();

        if ($terakhir !== null) {
            $kandidat = $terakhir->addMonthNoOverflow()->startOfMonth();
        } else {
            $tanggalAwal = Transaksi::query()->min('tanggal');
            if ($tanggalAwal === null) {
                return null;
            }

            $timezone = config('app.timezone');
            $kandidat = CarbonImmutable::parse((string) $tanggalAwal, $timezone)
                ->setTimezone($timezone)
                ->startOfMonth();
        }

        $bulanBerjalan = now()->toImmutable()->startOfMonth();

        if ($kandidat->greaterThanOrEqualTo($bulanBerjalan)) {
            return null;
        }

        return $kandidat;
    }

    public function bulanSudahDitutup(CarbonImmutable $tanggal): bool
    {
        $terakhirDitutup = $this->bulanTerakhirDitutup();

        if ($terakhirDitutup === null) {
            return false;
        }

        $bulanTanggal = $this->awalBulan($tanggal);

        return $bulanTanggal->lessThanOrEqualTo($terakhirDitutup);
    }

    private function awalBulan(CarbonImmutable $tanggal): CarbonImmutable
    {
        return CarbonImmutable::create(
            $tanggal->year,
            $tanggal->month,
            1,
            0,
            0,
            0,
            config('app.timezone'),
        );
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
            ->selectRaw($this->ekspresiMasukKeluar(), [Arah::Masuk->value, Arah::Keluar->value])
            ->first();

        return (int) ($row->masuk ?? 0) - (int) ($row->keluar ?? 0);
    }

    private function ekspresiMasukKeluar(): string
    {
        return 'COALESCE(SUM(CASE WHEN arah = ? THEN nominal ELSE 0 END), 0) as masuk, COALESCE(SUM(CASE WHEN arah = ? THEN nominal ELSE 0 END), 0) as keluar';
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

        try {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $tanggal, $timezone);
        } catch (InvalidFormatException|ValueError) {
            $parsed = false;
        }

        if (! $parsed instanceof CarbonImmutable || $parsed->format('Y-m-d') !== $tanggal) {
            throw new KeuanganException('Tanggal tidak valid.');
        }

        $parsed = $parsed->startOfDay();
        $hariIni = now()->toImmutable()->startOfDay();

        if ($parsed->greaterThan($hariIni)) {
            throw new KeuanganException('Tanggal tidak boleh setelah hari ini.');
        }

        return $parsed;
    }

    private function pastikanBulanTerbuka(CarbonImmutable $tanggal): void
    {
        if ($this->bulanSudahDitutup($tanggal)) {
            $namaBulan = $tanggal->startOfMonth()->locale('id')->translatedFormat('F Y');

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
    private function pastikanSaldoCukup(array $pasangan, CarbonImmutable $tanggalMulai): void
    {
        foreach ($pasangan as $item) {
            $dana = $item['dana'];
            $rekening = $item['rekening'];

            if ($this->saldo($dana->id, $rekening->id) < 0) {
                $tersedia = Rupiah::format($item['saldo_sebelum']);

                throw new KeuanganException("Saldo {$dana->nama} di {$rekening->nama} tidak cukup. Tersedia {$tersedia}.");
            }
        }

        $bulanMulai = $this->awalBulan($tanggalMulai);
        $bulanBerjalan = $this->awalBulan(now()->toImmutable());

        foreach ($pasangan as $item) {
            $this->pastikanSaldoAkhirBulanTidakMinus(
                $item['dana'],
                $item['rekening'],
                $bulanMulai,
                $bulanBerjalan,
            );
        }
    }

    private function pastikanSaldoAkhirBulanTidakMinus(
        Dana $dana,
        Rekening $rekening,
        CarbonImmutable $bulanMulai,
        CarbonImmutable $bulanBerjalan,
    ): void {
        if ($bulanMulai->greaterThan($bulanBerjalan)) {
            return;
        }

        $awalStr = $bulanMulai->format('Y-m-d');
        $akhirStr = $bulanBerjalan->endOfMonth()->format('Y-m-d');

        $sebelum = Transaksi::berlaku()
            ->toBase()
            ->where('dana_id', $dana->id)
            ->where('rekening_id', $rekening->id)
            ->where('tanggal', '<', $awalStr)
            ->selectRaw($this->ekspresiMasukKeluar(), [Arah::Masuk->value, Arah::Keluar->value])
            ->first();

        $saldoBerjalan = (int) ($sebelum->masuk ?? 0) - (int) ($sebelum->keluar ?? 0);

        $perTanggal = Transaksi::berlaku()
            ->toBase()
            ->where('dana_id', $dana->id)
            ->where('rekening_id', $rekening->id)
            ->whereBetween('tanggal', [$awalStr, $akhirStr])
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->selectRaw('tanggal, '.$this->ekspresiMasukKeluar(), [Arah::Masuk->value, Arah::Keluar->value])
            ->get();

        $selisihPerBulan = [];
        foreach ($perTanggal as $row) {
            $ym = substr((string) $row->tanggal, 0, 7);
            $selisihPerBulan[$ym] = ($selisihPerBulan[$ym] ?? 0) + (int) $row->masuk - (int) $row->keluar;
        }

        $bulan = $bulanMulai;
        while ($bulan->lessThanOrEqualTo($bulanBerjalan)) {
            $saldoBerjalan += $selisihPerBulan[$bulan->format('Y-m')] ?? 0;

            if ($saldoBerjalan < 0) {
                $namaBulan = $bulan->locale('id')->translatedFormat('F Y');

                throw new KeuanganException("Saldo {$dana->nama} di {$rekening->nama} akan minus pada akhir {$namaBulan}.");
            }

            $bulan = $bulan->addMonthNoOverflow();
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

    private function validasiAlasan(string $alasan): string
    {
        $trimmed = trim($alasan);
        if ($trimmed === '') {
            throw new KeuanganException('Alasan wajib diisi.');
        }

        return $trimmed;
    }

    /**
     * @param  array{tanggal: string, kategori_id: int, dana_id: int, rekening_id: int, nominal: int, keterangan?: ?string, bukti?: ?string}  $data
     */
    private function simpanTransaksiBiasa(array $data, User $oleh): Transaksi
    {
        $input = $this->siapkanInputBiasa($data);

        return DB::transaction(function () use ($input, $oleh): Transaksi {
            $rekening = $this->kunciRekening([$input['rekening_id']])->get($input['rekening_id']);

            $this->pastikanBulanTerbuka($input['tanggal']);

            $dana = Dana::query()->findOrFail($input['dana_id']);
            $kategori = Kategori::query()->findOrFail($input['kategori_id']);

            $this->pastikanAktif($dana, $rekening, $kategori);

            $pasanganSaldo = $this->catatSaldoSebelum([[$dana, $rekening]]);

            $transaksi = Transaksi::create([
                'tanggal' => $input['tanggal']->format('Y-m-d'),
                'jenis' => JenisTransaksi::Biasa,
                'arah' => $this->arahDariKategori($kategori),
                'dana_id' => $dana->id,
                'rekening_id' => $rekening->id,
                'kategori_id' => $kategori->id,
                'nominal' => $input['nominal'],
                'keterangan' => $input['keterangan'],
                'bukti' => $input['bukti'],
                'dibuat_oleh' => $oleh->id,
            ]);

            $this->pastikanSaldoCukup($pasanganSaldo, $input['tanggal']);

            return $transaksi;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{nominal: int, tanggal: CarbonImmutable, dana_id: int, rekening_id: int, kategori_id: int, keterangan: ?string, bukti: ?string}
     */
    private function siapkanInputBiasa(array $data): array
    {
        $nominal = (int) ($data['nominal'] ?? 0);
        $this->validasiNominal($nominal);
        $tanggal = $this->parseDanValidasiTanggal((string) ($data['tanggal'] ?? ''));
        $bukti = $this->validasiBukti($data['bukti'] ?? null);

        return [
            'nominal' => $nominal,
            'tanggal' => $tanggal,
            'dana_id' => (int) $data['dana_id'],
            'rekening_id' => (int) $data['rekening_id'],
            'kategori_id' => (int) $data['kategori_id'],
            'keterangan' => $data['keterangan'] ?? null,
            'bukti' => $bukti,
        ];
    }

    private function validasiBukti(mixed $bukti): ?string
    {
        if ($bukti === null) {
            return null;
        }

        if (! is_string($bukti) || ! preg_match('/^(bukti-transaksi|bukti-donasi)\/[A-Za-z0-9]{1,100}\.(jpg|jpeg|png|webp|pdf)$/D', $bukti)) {
            throw new KeuanganException('Berkas bukti tidak valid.');
        }

        return $bukti;
    }

    /**
     * @return array{0: Dana, 1: Kategori}
     */
    private function muatDanaDanKategoriAktif(int $danaId, Rekening $rekening, int $kategoriId): array
    {
        $dana = Dana::query()->findOrFail($danaId);
        $kategori = Kategori::query()->findOrFail($kategoriId);
        $this->pastikanAktif($dana, $rekening, $kategori);

        return [$dana, $kategori];
    }

    private function arahDariKategori(Kategori $kategori): Arah
    {
        return $kategori->jenis === JenisKategori::Pemasukan ? Arah::Masuk : Arah::Keluar;
    }

    private function parseArah(mixed $arah): Arah
    {
        if ($arah instanceof Arah) {
            return $arah;
        }

        $parsed = is_string($arah) ? Arah::tryFrom($arah) : null;
        if ($parsed === null) {
            throw new KeuanganException('Arah transaksi tidak valid.');
        }

        return $parsed;
    }

    /**
     * @param  list<array{0: Dana, 1: Rekening}>  $pasangan
     * @return list<array{0: Dana, 1: Rekening}>
     */
    private function pasanganUnik(array $pasangan): array
    {
        $unik = [];
        foreach ($pasangan as [$dana, $rekening]) {
            $unik["{$dana->id}:{$rekening->id}"] = [$dana, $rekening];
        }

        return array_values($unik);
    }
}

<?php

namespace App\Support\Qris;

use App\Enums\JalurSumbangan;
use App\Exceptions\QrisException;
use App\Exceptions\RelawanException;
use App\Models\Dana;
use App\Models\RekapQris;
use App\Models\Relawan;
use App\Models\SedekahQris;
use App\Models\Setting;
use App\Models\User;
use App\Support\Keuangan;
use App\Support\Relawan\RelawanLayanan;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use ValueError;

class RekapQrisLayanan
{
    private const string TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        private readonly Keuangan $keuangan,
        private readonly SedekahQrisLayanan $sedekahLayanan,
        private readonly RelawanLayanan $relawanLayanan,
    ) {}

    public function mulaiBerikutnya(): ?CarbonImmutable
    {
        $terakhir = RekapQris::query()
            ->orderByDesc('sampai')
            ->first();

        if ($terakhir === null) {
            return null;
        }

        return self::parseTanggal($terakhir->sampai->format('Y-m-d'))
            ?->addDay()
            ->startOfDay();
    }

    public function totalWeb(CarbonImmutable $mulai, CarbonImmutable $sampai): int
    {
        $awal = $mulai->setTimezone(self::TIMEZONE)->startOfDay();
        $akhir = $sampai->setTimezone(self::TIMEZONE)->startOfDay();

        if ($akhir->lessThan($awal)) {
            return 0;
        }

        return (int) SedekahQris::query()
            ->lunasAntara($awal, $akhir)
            ->sum('nominal');
    }

    /**
     * @param  list<array{nominal: int, relawan_id: int}>  $barisRelawan
     */
    public function simpan(
        ?string $mulai,
        string $sampai,
        int $totalAplikasi,
        int $danaId,
        User $oleh,
        array $barisRelawan = [],
    ): RekapQris {
        Gate::forUser($oleh)->authorize('rekap', RekapQris::class);

        if (! $this->sedekahLayanan->siap()) {
            throw new QrisException('QRIS belum disiapkan pengurus.');
        }

        $sampaiTanggal = self::parseTanggal($sampai);
        if ($sampaiTanggal === null) {
            throw new QrisException('Tanggal akhir tidak valid.');
        }

        $kemarin = now(self::TIMEZONE)->toImmutable()->startOfDay()->subDay();
        if ($sampaiTanggal->greaterThan($kemarin)) {
            throw new QrisException('Tanggal akhir paling lambat kemarin.');
        }

        return DB::transaction(function () use ($mulai, $sampaiTanggal, $totalAplikasi, $danaId, $oleh, $barisRelawan): RekapQris {
            $terakhir = RekapQris::query()
                ->orderByDesc('sampai')
                ->lockForUpdate()
                ->first();

            if ($terakhir !== null) {
                $mulaiTanggal = self::parseTanggal($terakhir->sampai->format('Y-m-d'))?->addDay()->startOfDay();
                if ($mulaiTanggal === null) {
                    throw new QrisException('Tanggal awal tidak valid.');
                }
            } else {
                if ($mulai === null || trim($mulai) === '') {
                    throw new QrisException('Tanggal awal wajib diisi.');
                }

                $mulaiTanggal = self::parseTanggal($mulai);
                if ($mulaiTanggal === null) {
                    throw new QrisException('Tanggal awal tidak valid.');
                }
            }

            if ($sampaiTanggal->lessThan($mulaiTanggal)) {
                throw new QrisException('Tanggal akhir tidak boleh sebelum tanggal awal.');
            }

            $dana = Dana::query()->find($danaId);
            if ($dana === null || ! $dana->aktif || $dana->isZakat()) {
                throw new QrisException('Tujuan tidak tersedia.');
            }

            $barisValid = $this->siapkanBarisRelawan($barisRelawan);
            $totalBarisRelawan = array_sum(array_column($barisValid, 'nominal'));

            $totalWeb = $this->totalWeb($mulaiTanggal, $sampaiTanggal);
            $totalMinimal = $totalWeb + $totalBarisRelawan;

            if ($totalAplikasi < $totalMinimal) {
                if ($totalBarisRelawan > 0) {
                    $minimalTeks = Rupiah::format($totalMinimal);

                    throw new QrisException("Total tidak boleh lebih kecil dari Sedekah QRIS yang sudah tercatat ditambah baris relawan ({$minimalTeks}).");
                }

                $totalWebTeks = Rupiah::format($totalWeb);

                throw new QrisException("Total tidak boleh lebih kecil dari Sedekah QRIS yang sudah tercatat ({$totalWebTeks}).");
            }

            $sisa = $totalAplikasi - $totalMinimal;
            $periode = self::formatPeriode($mulaiTanggal, $sampaiTanggal);
            $kategoriId = (int) Setting::get('qris.kategori_id');
            $rekeningId = (int) Setting::get('qris.rekening_id');

            if ($barisValid !== []) {
                $pembangunan = Dana::query()
                    ->where('kode', RelawanLayanan::KODE_DANA)
                    ->firstOrFail();

                foreach ($barisValid as $baris) {
                    $relawan = $baris['relawan'];
                    $nominalBaris = $baris['nominal'];

                    $transaksiRelawan = $this->keuangan->catat([
                        'tanggal' => $sampaiTanggal->format('Y-m-d'),
                        'kategori_id' => $kategoriId,
                        'dana_id' => $pembangunan->id,
                        'rekening_id' => $rekeningId,
                        'nominal' => $nominalBaris,
                        'keterangan' => "QRIS poster/kotak lewat relawan {$relawan->kode()}, {$periode}",
                    ], $oleh);

                    $this->relawanLayanan->catatUntuk(
                        $transaksiRelawan,
                        $relawan,
                        JalurSumbangan::QrisPoster,
                        $oleh,
                    );
                }
            }

            $transaksi = null;

            if ($sisa > 0) {
                $transaksi = $this->keuangan->catat([
                    'tanggal' => $sampaiTanggal->format('Y-m-d'),
                    'kategori_id' => $kategoriId,
                    'dana_id' => $dana->id,
                    'rekening_id' => $rekeningId,
                    'nominal' => $sisa,
                    'keterangan' => "Infaq QRIS poster/kotak, {$periode}",
                ], $oleh);
            }

            try {
                return RekapQris::create([
                    'mulai' => $mulaiTanggal->format('Y-m-d'),
                    'sampai' => $sampaiTanggal->format('Y-m-d'),
                    'total_aplikasi' => $totalAplikasi,
                    'total_web' => $totalWeb,
                    'sisa' => $sisa,
                    'dana_id' => $dana->id,
                    'transaksi_id' => $transaksi?->id,
                    'dibuat_oleh' => $oleh->id,
                ]);
            } catch (QueryException $e) {
                $sqlState = $e->errorInfo[0] ?? $e->getCode();
                if ($sqlState === '23000') {
                    throw new QrisException('Periode ini sudah pernah direkap.', previous: $e);
                }

                throw $e;
            }
        });
    }

    /**
     * Memvalidasi dan mengunci relawan aktif untuk setiap baris sumbangan relawan pada rekap QRIS.
     *
     * @param  array<array-key, mixed>  $barisRelawan
     * @return list<array{nominal: int, relawan: Relawan}>
     */
    private function siapkanBarisRelawan(array $barisRelawan): array
    {
        if ($barisRelawan === []) {
            return [];
        }

        if (! $this->relawanLayanan->programAktif()) {
            throw new RelawanException('Program relawan sedang tidak aktif.');
        }

        $terurai = [];
        $relawanIds = [];

        foreach ($barisRelawan as $baris) {
            if (! is_array($baris)) {
                throw new QrisException('Format baris relawan tidak valid.');
            }

            $nominal = filter_var($baris['nominal'] ?? null, FILTER_VALIDATE_INT);
            if ($nominal === false || $nominal < 1) {
                throw new QrisException('Nominal baris relawan harus lebih dari 0.');
            }

            $relawanId = filter_var($baris['relawan_id'] ?? null, FILTER_VALIDATE_INT);
            if ($relawanId === false || $relawanId < 1) {
                throw new RelawanException('Relawan tidak ditemukan.');
            }

            $terurai[] = [
                'nominal' => $nominal,
                'relawan_id' => $relawanId,
            ];
            $relawanIds[] = $relawanId;
        }

        $uniqueIds = array_values(array_unique($relawanIds));
        sort($uniqueIds);

        $relawanMap = Relawan::query()
            ->whereKey($uniqueIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $hasil = [];
        foreach ($terurai as $item) {
            $relawan = $relawanMap->get($item['relawan_id']);
            if (! $relawan instanceof Relawan) {
                throw new RelawanException('Relawan tidak ditemukan.');
            }

            if ($relawan->isDraf()) {
                throw new RelawanException('Relawan ini belum diverifikasi.');
            }

            if (! $relawan->aktif) {
                throw new RelawanException('Relawan ini sudah nonaktif.');
            }

            $hasil[] = [
                'nominal' => $item['nominal'],
                'relawan' => $relawan,
            ];
        }

        return $hasil;
    }

    public function pesanPengingat(): ?string
    {
        $mulaiBerikutnya = $this->mulaiBerikutnya();
        if ($mulaiBerikutnya === null) {
            return 'QRIS poster/kotak belum pernah direkap.';
        }

        $hariIni = now(self::TIMEZONE)->toImmutable()->startOfDay();
        $kemarin = $hariIni->subDay();

        if ($mulaiBerikutnya->greaterThan($kemarin)) {
            return null;
        }

        $hari = (int) $mulaiBerikutnya->diffInDays($hariIni);
        $tanggalTeks = $mulaiBerikutnya->locale('id')->translatedFormat('j M Y');

        return "QRIS poster/kotak belum direkap sejak {$tanggalTeks} ({$hari} hari).";
    }

    public static function formatPeriode(CarbonImmutable $mulai, CarbonImmutable $sampai): string
    {
        $awal = $mulai->setTimezone(self::TIMEZONE)->locale('id')->translatedFormat('j M Y');
        $akhir = $sampai->setTimezone(self::TIMEZONE)->locale('id')->translatedFormat('j M Y');

        return "{$awal} \u{2013} {$akhir}";
    }

    public static function parseTanggal(mixed $tanggal): ?CarbonImmutable
    {
        if ($tanggal instanceof CarbonImmutable) {
            return $tanggal->setTimezone(self::TIMEZONE)->startOfDay();
        }

        if (! is_string($tanggal) || trim($tanggal) === '') {
            return null;
        }

        $bersih = trim($tanggal);

        try {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $bersih, self::TIMEZONE);
        } catch (InvalidFormatException|ValueError) {
            return null;
        }

        if (! $parsed instanceof CarbonImmutable || $parsed->format('Y-m-d') !== $bersih) {
            return null;
        }

        return $parsed->startOfDay();
    }

    /**
     * @return array<int, string>
     */
    public static function danaAktifOptions(): array
    {
        return Dana::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->get()
            ->reject(fn (Dana $dana): bool => $dana->isZakat())
            ->pluck('nama', 'id')
            ->all();
    }
}

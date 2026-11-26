<?php

namespace App\Support;

use App\Enums\Arah;
use App\Enums\JenisKategori;
use App\Enums\JenisTransaksi;
use App\Enums\StatusKonfirmasi;
use App\Exceptions\DonasiException;
use App\Models\KanalDonasi;
use App\Models\Kategori;
use App\Models\KonfirmasiDonasi;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use ValueError;

class Donasi
{
    private const int MAX_NOMINAL = 1_000_000_000;

    private const int MAX_MENUNGGU = 5;

    private const int MAX_TEKS = 500;

    private const int RENTANG_COCOK_HARI = 14;

    public function __construct(private readonly Keuangan $keuangan) {}

    /**
     * Mengirim Konfirmasi Donasi baru oleh Jamaah yang sudah melengkapi Data Diri.
     *
     * @param  array{kanal_donasi_id: int, nominal: int, tanggal_transfer: string, bukti: string, catatan?: ?string}  $data
     */
    public function kirim(array $data, User $oleh): KonfirmasiDonasi
    {
        if (! $oleh->dataDiriLengkap()) {
            throw new DonasiException('Lengkapi Data Diri dulu.');
        }

        $nominal = (int) ($data['nominal'] ?? 0);
        $this->validasiNominal($nominal);
        $tanggal = $this->parseDanValidasiTanggal((string) ($data['tanggal_transfer'] ?? ''));
        $catatan = $this->validasiCatatan($data['catatan'] ?? null);
        $bukti = $this->validasiBukti($data['bukti'] ?? null);

        return DB::transaction(function () use ($data, $oleh, $nominal, $tanggal, $catatan, $bukti): KonfirmasiDonasi {
            // Mengunci baris User agar batas 5 konfirmasi Menunggu tidak terlewati saat pengiriman bersamaan.
            User::query()->whereKey($oleh->id)->lockForUpdate()->firstOrFail();

            $kanal = KanalDonasi::query()
                ->with('rekening')
                ->findOrFail((int) $data['kanal_donasi_id']);
            if (! $kanal->aktif || ! $kanal->rekening?->aktif) {
                throw new DonasiException('Kanal Donasi ini sudah tidak dipakai.');
            }

            $jumlahMenunggu = KonfirmasiDonasi::query()
                ->where('user_id', $oleh->id)
                ->where('status', StatusKonfirmasi::Menunggu)
                ->count();

            if ($jumlahMenunggu >= self::MAX_MENUNGGU) {
                throw new DonasiException('Masih ada 5 konfirmasi yang menunggu diperiksa. Tunggu sampai Bendahara memeriksanya.');
            }

            return KonfirmasiDonasi::create([
                'user_id' => $oleh->id,
                'kanal_donasi_id' => $kanal->id,
                'nominal' => $nominal,
                'tanggal_transfer' => $tanggal->format('Y-m-d'),
                'bukti' => $bukti,
                'catatan' => $catatan,
                'status' => StatusKonfirmasi::Menunggu,
            ]);
        });
    }

    /**
     * Membatalkan Konfirmasi Donasi milik sendiri selama masih berstatus Menunggu.
     */
    public function batalkan(KonfirmasiDonasi $k, User $oleh): void
    {
        // Penolakan non-pemilik tetap lewat policy; pemilik pada status non-Menunggu mendapat DonasiException.
        if ($k->user_id !== $oleh->id || $k->status === StatusKonfirmasi::Menunggu) {
            Gate::forUser($oleh)->authorize('batalkan', $k);
        }

        DB::transaction(function () use ($k, $oleh): void {
            $konfirmasi = KonfirmasiDonasi::query()
                ->lockForUpdate()
                ->findOrFail($k->id);

            if ($konfirmasi->user_id !== $oleh->id) {
                Gate::forUser($oleh)->authorize('batalkan', $konfirmasi);
            }

            if ($konfirmasi->status !== StatusKonfirmasi::Menunggu) {
                throw new DonasiException('Konfirmasi ini sudah diperiksa atau dibatalkan.');
            }

            $konfirmasi->update([
                'status' => StatusKonfirmasi::Dibatalkan,
            ]);
        });

        $k->refresh();
    }

    /**
     * Menerima Konfirmasi Donasi dan mencatat Transaksi pemasukan melalui Keuangan::catat.
     *
     * @param  array{tanggal: string, nominal: int, kategori_id: int}  $data
     */
    public function terima(KonfirmasiDonasi $k, array $data, User $oleh): Transaksi
    {
        Gate::forUser($oleh)->authorize('verifikasi', KonfirmasiDonasi::class);

        $transaksi = DB::transaction(function () use ($k, $data, $oleh): Transaksi {
            $konfirmasi = $this->kunciMenunggu($k->id, ['kanal']);

            $kategori = Kategori::query()->findOrFail((int) ($data['kategori_id'] ?? 0));
            if ($kategori->jenis !== JenisKategori::Pemasukan) {
                throw new DonasiException('Kategori harus Pemasukan.');
            }

            $transaksi = $this->keuangan->catat([
                'tanggal' => (string) ($data['tanggal'] ?? ''),
                'kategori_id' => $kategori->id,
                'dana_id' => $konfirmasi->kanal->dana_id,
                'rekening_id' => $konfirmasi->kanal->rekening_id,
                'nominal' => (int) ($data['nominal'] ?? 0),
                'keterangan' => "Konfirmasi Donasi #{$konfirmasi->id}",
                'bukti' => $konfirmasi->bukti,
            ], $oleh);

            $konfirmasi->update([
                'status' => StatusKonfirmasi::Diterima,
                'transaksi_id' => $transaksi->id,
                'diverifikasi_oleh' => $oleh->id,
                'diverifikasi_at' => now(),
            ]);

            return $transaksi;
        });

        $k->refresh();

        return $transaksi;
    }

    /**
     * Menolak Konfirmasi Donasi dengan alasan wajib yang terlihat oleh jamaah.
     */
    public function tolak(KonfirmasiDonasi $k, string $alasan, User $oleh): void
    {
        Gate::forUser($oleh)->authorize('verifikasi', KonfirmasiDonasi::class);

        $alasanBersih = $this->validasiAlasanTolak($alasan);

        DB::transaction(function () use ($k, $alasanBersih, $oleh): void {
            $konfirmasi = $this->kunciMenunggu($k->id);

            $konfirmasi->update([
                'status' => StatusKonfirmasi::Ditolak,
                'alasan_tolak' => $alasanBersih,
                'diverifikasi_oleh' => $oleh->id,
                'diverifikasi_at' => now(),
            ]);
        });

        $k->refresh();
    }

    /**
     * Mencocokkan Konfirmasi Donasi ke Transaksi pemasukan mutasi yang sudah tercatat.
     */
    public function cocokkan(KonfirmasiDonasi $k, Transaksi $t, User $oleh): void
    {
        Gate::forUser($oleh)->authorize('verifikasi', KonfirmasiDonasi::class);

        DB::transaction(function () use ($k, $t, $oleh): void {
            $konfirmasi = $this->kunciMenunggu($k->id, ['kanal.dana', 'kanal.rekening']);

            $transaksi = Transaksi::query()
                ->lockForUpdate()
                ->findOrFail($t->id);

            $kanal = $konfirmasi->kanal;
            if (
                $transaksi->isDibatalkan()
                || $transaksi->jenis !== JenisTransaksi::Biasa
                || $transaksi->arah !== Arah::Masuk
                || $transaksi->dana_id !== $kanal->dana_id
                || $transaksi->rekening_id !== $kanal->rekening_id
            ) {
                throw new DonasiException(
                    "Transaksi harus pemasukan ke {$kanal->dana->nama} di {$kanal->rekening->nama}.",
                );
            }

            $sudahDipakai = KonfirmasiDonasi::query()
                ->where('transaksi_id', $transaksi->id)
                ->exists();

            if ($sudahDipakai) {
                throw new DonasiException('Transaksi ini sudah dicocokkan dengan konfirmasi lain.');
            }

            $konfirmasi->update([
                'status' => StatusKonfirmasi::Diterima,
                'transaksi_id' => $transaksi->id,
                'diverifikasi_oleh' => $oleh->id,
                'diverifikasi_at' => now(),
            ]);
        });

        $k->refresh();
    }

    /**
     * Mengambil kandidat Transaksi pemasukan dalam rentang ±14 hari untuk dicocokkan.
     *
     * @return Collection<int, Transaksi>
     */
    public function kandidatCocok(KonfirmasiDonasi $k): Collection
    {
        $k->loadMissing('kanal');
        $kanal = $k->kanal;

        $dari = $k->tanggal_transfer->subDays(self::RENTANG_COCOK_HARI)->format('Y-m-d');
        $sampai = $k->tanggal_transfer->addDays(self::RENTANG_COCOK_HARI)->format('Y-m-d');

        return Transaksi::berlaku()
            ->with('kategori')
            ->where('jenis', JenisTransaksi::Biasa)
            ->where('arah', Arah::Masuk)
            ->where('dana_id', $kanal->dana_id)
            ->where('rekening_id', $kanal->rekening_id)
            ->whereBetween('tanggal', [$dari, $sampai])
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('konfirmasi_donasi')
                    ->whereColumn('konfirmasi_donasi.transaksi_id', 'transaksi.id');
            })
            ->get()
            ->sort(function (Transaksi $a, Transaksi $b) use ($k): int {
                return abs($a->nominal - $k->nominal) <=> abs($b->nominal - $k->nominal)
                    ?: (int) round($a->tanggal->diffInDays($k->tanggal_transfer, true)) <=> (int) round($b->tanggal->diffInDays($k->tanggal_transfer, true))
                    ?: $b->tanggal->timestamp <=> $a->tanggal->timestamp
                    ?: $b->id <=> $a->id;
            })
            ->values();
    }

    /**
     * @param  list<string>  $with
     */
    private function kunciMenunggu(int $id, array $with = []): KonfirmasiDonasi
    {
        $konfirmasi = KonfirmasiDonasi::query()
            ->with($with)
            ->lockForUpdate()
            ->findOrFail($id);

        if ($konfirmasi->status !== StatusKonfirmasi::Menunggu) {
            throw new DonasiException('Konfirmasi ini sudah diperiksa.');
        }

        return $konfirmasi;
    }

    private function validasiNominal(int $nominal): void
    {
        if ($nominal < 1) {
            throw new DonasiException('Nominal harus lebih dari 0.');
        }

        if ($nominal > self::MAX_NOMINAL) {
            throw new DonasiException('Nominal terlalu besar.');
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
            throw new DonasiException('Tanggal tidak valid.');
        }

        $parsed = $parsed->startOfDay();
        $hariIni = now()->toImmutable()->startOfDay();

        if ($parsed->greaterThan($hariIni)) {
            throw new DonasiException('Tanggal tidak boleh setelah hari ini.');
        }

        return $parsed;
    }

    private function validasiCatatan(mixed $catatan): ?string
    {
        if ($catatan === null) {
            return null;
        }

        $trimmed = trim((string) $catatan);
        if ($trimmed === '') {
            return null;
        }

        if (mb_strlen($trimmed) > self::MAX_TEKS) {
            throw new DonasiException('Catatan paling banyak 500 karakter.');
        }

        return $trimmed;
    }

    private function validasiAlasanTolak(string $alasan): string
    {
        $trimmed = trim($alasan);
        if ($trimmed === '') {
            throw new DonasiException('Alasan wajib diisi.');
        }

        if (mb_strlen($trimmed) > self::MAX_TEKS) {
            throw new DonasiException('Alasan paling banyak 500 karakter.');
        }

        return $trimmed;
    }

    private function validasiBukti(mixed $bukti): string
    {
        if (! is_string($bukti) || ! preg_match('/^bukti-donasi\/[A-Za-z0-9]{1,100}\.(jpg|jpeg|png|webp|pdf)$/D', $bukti)) {
            throw new DonasiException('Berkas bukti tidak valid.');
        }

        return $bukti;
    }
}

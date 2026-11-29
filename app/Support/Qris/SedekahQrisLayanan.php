<?php

namespace App\Support\Qris;

use App\Enums\JalurSumbangan;
use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\StatusSedekahQris;
use App\Exceptions\QrisException;
use App\Exceptions\RelawanException;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\SedekahQris;
use App\Models\Setting;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Keuangan;
use App\Support\Relawan\RelawanLayanan;
use App\Support\Rupiah;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SedekahQrisLayanan
{
    private const string TIMEZONE = 'Asia/Jakarta';

    private const string KODE_DANA_PEMBANGUNAN = 'pembangunan';

    /**
     * @var list<string>
     */
    private const array SUMBER_LUNAS = ['simulasi', 'bsi'];

    public function __construct(
        private readonly Keuangan $keuangan,
        private readonly RelawanLayanan $relawanLayanan,
    ) {}

    public function siap(): bool
    {
        if ($this->muatRekeningDanKategoriQris() === null) {
            return false;
        }

        if (config('qris.gerbang') !== 'statis') {
            return true;
        }

        $statis = Setting::get('qris.statis');
        if (! is_string($statis) || $statis === '') {
            return false;
        }

        try {
            $tag = PayloadQris::urai($statis);
        } catch (InvalidArgumentException) {
            return false;
        }

        return ($tag['01'] ?? null) === '11';
    }

    public function buat(User $user, int $danaId, int $nominal, bool $sembunyikanNama): SedekahQris
    {
        if (! $this->siap()) {
            throw new QrisException('QRIS belum disiapkan pengurus.');
        }

        $nominalMin = (int) config('qris.nominal_min', 1000);
        if ($nominal < $nominalMin) {
            $minimalTeks = Rupiah::format($nominalMin);

            throw new QrisException("Nominal minimal {$minimalTeks}.");
        }

        $nominalMax = (int) config('qris.nominal_max', 10_000_000);
        if ($nominal > $nominalMax) {
            $maksimalTeks = Rupiah::format($nominalMax);

            throw new QrisException("Nominal QRIS paling banyak {$maksimalTeks}. Untuk nominal lebih besar, silakan transfer ke rekening di bawah.");
        }

        return DB::transaction(function () use ($user, $danaId, $nominal, $sembunyikanNama): SedekahQris {
            // Mengunci baris User agar batas QRIS Menunggu tidak terlewati saat permintaan bersamaan.
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $dana = Dana::query()->find($danaId);
            if ($dana === null || ! $dana->aktif || $dana->isZakat()) {
                throw new QrisException('Tujuan tidak tersedia.');
            }

            $sekarang = now(self::TIMEZONE)->toImmutable();
            $batasMenunggu = (int) config('qris.batas_menunggu', 3);

            $jumlahMenunggu = SedekahQris::query()
                ->where('user_id', $user->id)
                ->where('status', StatusSedekahQris::Menunggu)
                ->where('kedaluwarsa_at', '>', $sekarang->format('Y-m-d H:i:s'))
                ->count();

            if ($jumlahMenunggu >= $batasMenunggu) {
                throw new QrisException("Masih ada {$batasMenunggu} QRIS yang menunggu pembayaran. Selesaikan atau batalkan dulu.");
            }

            $sedekah = new SedekahQris([
                'referensi' => 'SQ-'.Str::ulid(),
                'user_id' => $user->id,
                'dana_id' => $dana->id,
                'nominal' => $nominal,
                'status' => StatusSedekahQris::Menunggu,
                'sembunyikan_nama' => $sembunyikanNama,
                'kedaluwarsa_at' => $sekarang->addMinutes((int) config('qris.masa_berlaku_menit', 15)),
            ]);

            $sedekah->qr_content = app(GerbangQris::class)->buatQr($sedekah);
            $sedekah->save();

            return $sedekah;
        });
    }

    public function lunasi(SedekahQris $s, string $sumber): Transaksi
    {
        if (! in_array($sumber, self::SUMBER_LUNAS, true)) {
            throw new InvalidArgumentException('Sumber pelunasan tidak valid.');
        }

        $transaksi = DB::transaction(function () use ($s, $sumber): Transaksi {
            $sedekah = SedekahQris::query()
                ->with(['user', 'dana'])
                ->lockForUpdate()
                ->findOrFail($s->id);

            if ($sedekah->status === StatusSedekahQris::Lunas) {
                if ($sedekah->transaksi_id === null) {
                    throw new QrisException('Transaksi pelunasan QRIS ini tidak ditemukan.');
                }

                return Transaksi::query()->findOrFail($sedekah->transaksi_id);
            }

            if ($sedekah->status === StatusSedekahQris::Dibatalkan) {
                throw new QrisException('QRIS ini sudah dibatalkan.');
            }

            if ($sedekah->kedaluwarsa()) {
                throw new QrisException('QRIS ini sudah kedaluwarsa.');
            }

            $konfigurasi = $this->muatRekeningDanKategoriQris();
            if ($konfigurasi === null) {
                throw new QrisException('QRIS belum disiapkan pengurus.');
            }

            [$rekening, $kategori] = $konfigurasi;
            $sekarang = now(self::TIMEZONE);

            $transaksi = $this->keuangan->catatSistem([
                'tanggal' => $sekarang->toDateString(),
                'kategori_id' => $kategori->id,
                'dana_id' => $sedekah->dana_id,
                'rekening_id' => $rekening->id,
                'nominal' => $sedekah->nominal,
                'keterangan' => "Sedekah QRIS {$sedekah->referensi}",
            ], $sedekah->user);

            $sedekah->update([
                'status' => StatusSedekahQris::Lunas,
                'lunas_at' => $sekarang,
                'sumber_lunas' => $sumber,
                'transaksi_id' => $transaksi->id,
            ]);

            $this->catatSumbanganRelawan($sedekah, $transaksi);

            return $transaksi;
        });

        $s->refresh();

        return $transaksi;
    }

    public function batalkan(SedekahQris $s, User $oleh): void
    {
        $this->pastikanPemilik($s, $oleh);

        DB::transaction(function () use ($s, $oleh): void {
            $sedekah = SedekahQris::query()
                ->lockForUpdate()
                ->findOrFail($s->id);

            $this->pastikanPemilik($sedekah, $oleh);

            if ($sedekah->status === StatusSedekahQris::Lunas) {
                throw new QrisException('QRIS ini sudah lunas.');
            }

            if ($sedekah->status === StatusSedekahQris::Dibatalkan) {
                throw new QrisException('QRIS ini sudah dibatalkan.');
            }

            if ($sedekah->kedaluwarsa()) {
                throw new QrisException('QRIS ini sudah kedaluwarsa.');
            }

            $sedekah->update([
                'status' => StatusSedekahQris::Dibatalkan,
            ]);
        });

        $s->refresh();
    }

    public static function simulasiDiizinkan(): bool
    {
        return (bool) config('qris.simulasi') && in_array(config('qris.gerbang'), ['tiruan', 'statis'], true);
    }

    public function simulasikan(SedekahQris $s, User $oleh): Transaksi
    {
        if (! self::simulasiDiizinkan()) {
            throw new QrisException('Simulasi tidak tersedia.');
        }

        $this->pastikanPemilik($s, $oleh);

        return $this->lunasi($s, 'simulasi');
    }

    private function pastikanPemilik(SedekahQris $sedekah, User $oleh): void
    {
        if ($sedekah->user_id !== $oleh->id) {
            throw new AuthorizationException('Anda tidak berhak mengakses sedekah ini.');
        }
    }

    /**
     * @return array{0: Rekening, 1: Kategori}|null
     */
    private function muatRekeningDanKategoriQris(): ?array
    {
        $rekeningId = Setting::get('qris.rekening_id');
        $kategoriId = Setting::get('qris.kategori_id');

        if (! is_numeric($rekeningId) || ! is_numeric($kategoriId)) {
            return null;
        }

        $rekening = Rekening::query()
            ->whereKey((int) $rekeningId)
            ->where('aktif', true)
            ->where('jenis', JenisRekening::Bank)
            ->first();

        if ($rekening === null) {
            return null;
        }

        $kategori = Kategori::query()
            ->whereKey((int) $kategoriId)
            ->where('aktif', true)
            ->where('jenis', JenisKategori::Pemasukan)
            ->first();

        if ($kategori === null) {
            return null;
        }

        return [$rekening, $kategori];
    }

    private function catatSumbanganRelawan(SedekahQris $sedekah, Transaksi $transaksi): void
    {
        if ($sedekah->dana?->kode !== self::KODE_DANA_PEMBANGUNAN) {
            return;
        }

        $relawan = $this->relawanLayanan->cocokkanEkor($sedekah->nominal);
        if ($relawan === null) {
            return;
        }

        try {
            // Savepoint agar kegagalan pencatatan relawan tidak merusak transaksi pelunasan.
            DB::transaction(function () use ($transaksi, $relawan): void {
                $this->relawanLayanan->catatUntuk(
                    $transaksi,
                    $relawan,
                    JalurSumbangan::QrisWeb,
                    null,
                );
            });
        } catch (RelawanException $e) {
            Log::warning('Sedekah QRIS tidak tercatat untuk relawan', [
                'referensi' => $sedekah->referensi,
                'pesan' => $e->getMessage(),
            ]);
        }
    }
}

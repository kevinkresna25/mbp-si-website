<?php

namespace App\Support\Relawan;

use App\Enums\Arah;
use App\Enums\JalurSumbangan;
use App\Enums\JenisTransaksi;
use App\Enums\Role;
use App\Enums\StatusPengajuan;
use App\Enums\StatusSumbanganRelawan;
use App\Exceptions\RelawanException;
use App\Models\PengajuanPencairan;
use App\Models\Relawan;
use App\Models\Setting;
use App\Models\SumbanganRelawan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class RelawanLayanan
{
    private const string TIMEZONE = 'Asia/Jakarta';

    private const string KODE_DANA_PEMBANGUNAN = 'pembangunan';

    private const int MAX_NOMOR = 999;

    private const int DEFAULT_BASIS_POIN = 500;

    public function daftar(User $user, User $oleh): Relawan
    {
        $this->pastikanBendahara($oleh);

        return DB::transaction(function () use ($user): Relawan {
            // Mengunci baris User dan baris nomor terakhir agar pendaftaran bersamaan tidak bentrok.
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (Relawan::query()->where('user_id', $user->id)->lockForUpdate()->exists()) {
                throw new RelawanException('Pengguna ini sudah terdaftar sebagai relawan.');
            }

            $terakhir = Relawan::query()
                ->orderByDesc('nomor')
                ->lockForUpdate()
                ->first();

            $nomorBaru = ($terakhir?->nomor ?? 0) + 1;
            if ($nomorBaru > self::MAX_NOMOR) {
                throw new RelawanException('Nomor relawan sudah habis (999).');
            }

            return Relawan::create([
                'nomor' => $nomorBaru,
                'user_id' => $user->id,
                'aktif' => true,
            ]);
        });
    }

    public function aturAktif(Relawan $r, bool $aktif, User $oleh): void
    {
        $this->pastikanBendahara($oleh);

        DB::transaction(function () use ($r, $aktif): void {
            $relawan = Relawan::query()
                ->lockForUpdate()
                ->findOrFail($r->id);

            $relawan->update([
                'aktif' => $aktif,
            ]);
        });

        $r->refresh();
    }

    public function programAktif(): bool
    {
        return (bool) Setting::get('relawan.aktif', false);
    }

    public function basisPoin(): int
    {
        $nilai = Setting::get('relawan.basis_poin');

        if ($nilai === null || ! is_numeric($nilai)) {
            return self::DEFAULT_BASIS_POIN;
        }

        return max(0, (int) $nilai);
    }

    public function hitungHak(int $nominal): int
    {
        if ($nominal <= 0) {
            return 0;
        }

        return intdiv($nominal * $this->basisPoin(), 10000);
    }

    public function cocokkanEkor(int $nominal): ?Relawan
    {
        if (! $this->programAktif() || $nominal < 1) {
            return null;
        }

        $ekor = $nominal % 1000;
        if ($ekor === 0) {
            return null;
        }

        return Relawan::query()
            ->where('nomor', $ekor)
            ->where('aktif', true)
            ->first();
    }

    /**
     * Mencatat Transaksi pemasukan Dana Pembangunan sebagai sumbangan relawan berstatus Menunggu.
     */
    public function catatUntuk(Transaksi $t, Relawan $r, JalurSumbangan $jalur, ?User $oleh): SumbanganRelawan
    {
        if ($oleh === null) {
            if ($jalur !== JalurSumbangan::QrisWeb) {
                throw new AuthorizationException('Pencatatan jalur ini memerlukan akun pengurus keuangan.');
            }
        } elseif (! $oleh->bisaInputKeuangan()) {
            throw new AuthorizationException('Hanya pengurus keuangan yang berhak mencatat sumbangan relawan.');
        }

        if (! $this->programAktif()) {
            throw new RelawanException('Program relawan sedang tidak aktif.');
        }

        return DB::transaction(function () use ($t, $r, $jalur, $oleh): SumbanganRelawan {
            $relawan = Relawan::query()
                ->lockForUpdate()
                ->findOrFail($r->id);

            if (! $relawan->aktif) {
                throw new RelawanException('Relawan ini sudah nonaktif.');
            }

            $transaksi = Transaksi::query()
                ->with('dana')
                ->lockForUpdate()
                ->findOrFail($t->id);

            if (
                $transaksi->isDibatalkan()
                || $transaksi->jenis !== JenisTransaksi::Biasa
                || $transaksi->arah !== Arah::Masuk
                || $transaksi->dana?->kode !== self::KODE_DANA_PEMBANGUNAN
            ) {
                throw new RelawanException('Hanya pemasukan Dana Pembangunan yang bisa dicatat untuk relawan.');
            }

            if (SumbanganRelawan::query()->where('transaksi_id', $transaksi->id)->lockForUpdate()->exists()) {
                throw new RelawanException('Transaksi ini sudah tercatat untuk relawan.');
            }

            return SumbanganRelawan::create([
                'relawan_id' => $relawan->id,
                'transaksi_id' => $transaksi->id,
                'nominal' => $transaksi->nominal,
                'hak' => $this->hitungHak($transaksi->nominal),
                'jalur' => $jalur,
                'status' => StatusSumbanganRelawan::Menunggu,
                'dicatat_oleh' => $oleh?->id,
                'dijawab_at' => null,
            ]);
        });
    }

    /**
     * Menyimpan konfirmasi terima atau tolak dari relawan pemilik sumbangan.
     */
    public function jawab(SumbanganRelawan $s, bool $terima, User $oleh): void
    {
        DB::transaction(function () use ($s, $terima, $oleh): void {
            $sumbangan = SumbanganRelawan::query()
                ->with('relawan')
                ->lockForUpdate()
                ->findOrFail($s->id);

            if ($sumbangan->relawan?->user_id !== $oleh->id) {
                throw new AuthorizationException('Anda tidak berhak menjawab sumbangan ini.');
            }

            if ($sumbangan->status !== StatusSumbanganRelawan::Menunggu) {
                throw new RelawanException('Sumbangan ini sudah dijawab.');
            }

            $sumbangan->update([
                'status' => $terima ? StatusSumbanganRelawan::Diterima : StatusSumbanganRelawan::Ditolak,
                'dijawab_at' => now(self::TIMEZONE),
            ]);
        });

        $s->refresh();
    }

    /**
     * Mengalihkan sumbangan yang belum diterima ke relawan aktif lain dan menghitung ulang haknya.
     */
    public function ganti(SumbanganRelawan $s, Relawan $baru, User $oleh): void
    {
        $this->pastikanBendahara($oleh);

        DB::transaction(function () use ($s, $baru): void {
            $sumbangan = $this->kunciSumbanganBelumDiterima($s->id);

            $relawanBaru = Relawan::query()
                ->lockForUpdate()
                ->findOrFail($baru->id);

            if (! $relawanBaru->aktif) {
                throw new RelawanException('Relawan ini sudah nonaktif.');
            }

            $sumbangan->update([
                'relawan_id' => $relawanBaru->id,
                'hak' => $this->hitungHak($sumbangan->nominal),
                'status' => StatusSumbanganRelawan::Menunggu,
                'dijawab_at' => null,
            ]);
        });

        $s->refresh();
    }

    /**
     * Menghapus catatan sumbangan relawan yang belum diterima tanpa mengubah Transaksi.
     */
    public function lepas(SumbanganRelawan $s, User $oleh): void
    {
        $this->pastikanBendahara($oleh);

        DB::transaction(function () use ($s): void {
            $sumbangan = $this->kunciSumbanganBelumDiterima($s->id);

            $sumbangan->delete();
        });
    }

    /**
     * Menghitung ringkasan hak, pencairan, sisa, dan antrean konfirmasi relawan.
     *
     * @return array{hak_diterima: int, dicairkan: int, sisa: int, menunggu_konfirmasi: int, pengajuan_menunggu: int}
     */
    public function ringkasan(Relawan $r): array
    {
        $hakDiterima = (int) SumbanganRelawan::query()
            ->where('relawan_id', $r->id)
            ->where('status', StatusSumbanganRelawan::Diterima)
            ->whereHas('transaksi', function (Builder $query): void {
                $query->berlaku();
            })
            ->sum('hak');

        $dicairkan = (int) PengajuanPencairan::query()
            ->where('relawan_id', $r->id)
            ->where('status', StatusPengajuan::Disetujui)
            ->sum('nominal');

        $menungguKonfirmasi = SumbanganRelawan::query()
            ->where('relawan_id', $r->id)
            ->where('status', StatusSumbanganRelawan::Menunggu)
            ->count();

        $pengajuanMenunggu = (int) PengajuanPencairan::query()
            ->where('relawan_id', $r->id)
            ->where('status', StatusPengajuan::Menunggu)
            ->sum('nominal');

        return [
            'hak_diterima' => $hakDiterima,
            'dicairkan' => $dicairkan,
            'sisa' => $hakDiterima - $dicairkan,
            'menunggu_konfirmasi' => $menungguKonfirmasi,
            'pengajuan_menunggu' => $pengajuanMenunggu,
        ];
    }

    private function pastikanBendahara(User $oleh): void
    {
        if (! $oleh->hasRole(Role::Bendahara)) {
            throw new AuthorizationException('Hanya Bendahara yang berhak mengelola relawan.');
        }
    }

    private function kunciSumbanganBelumDiterima(int $sumbanganId): SumbanganRelawan
    {
        $sumbangan = SumbanganRelawan::query()
            ->lockForUpdate()
            ->findOrFail($sumbanganId);

        if ($sumbangan->status === StatusSumbanganRelawan::Diterima) {
            throw new RelawanException('Sumbangan yang sudah diterima relawan tidak bisa diubah.');
        }

        return $sumbangan;
    }
}

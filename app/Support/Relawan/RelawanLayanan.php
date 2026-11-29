<?php

namespace App\Support\Relawan;

use App\Enums\Arah;
use App\Enums\JalurSumbangan;
use App\Enums\JenisKategori;
use App\Enums\JenisTransaksi;
use App\Enums\Role;
use App\Enums\StatusPengajuan;
use App\Enums\StatusSumbanganRelawan;
use App\Exceptions\RelawanException;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\PengajuanPencairan;
use App\Models\Relawan;
use App\Models\Setting;
use App\Models\SumbanganRelawan;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Keuangan;
use App\Support\Rupiah;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class RelawanLayanan
{
    private const string TIMEZONE = 'Asia/Jakarta';

    private const string KODE_DANA_PEMBANGUNAN = 'pembangunan';

    private const int MAX_NOMOR = 999;

    private const int DEFAULT_BASIS_POIN = 500;

    private const int MIN_ALASAN_TOLAK = 3;

    private const int MAX_ALASAN_TOLAK = 255;

    public function __construct(private readonly Keuangan $keuangan) {}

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

    /**
     * Mencatat pengajuan pencairan hak relawan setelah memeriksa sisa hak yang masih bisa diajukan.
     */
    public function ajukanPencairan(Relawan $r, int $nominal, User $oleh): PengajuanPencairan
    {
        if ($r->user_id !== $oleh->id) {
            throw new AuthorizationException('Anda tidak berhak mengajukan pencairan untuk relawan ini.');
        }

        if ($nominal < 1) {
            throw new RelawanException('Nominal harus lebih dari 0.');
        }

        return DB::transaction(function () use ($r, $nominal, $oleh): PengajuanPencairan {
            // Mengunci baris relawan agar pengajuan bersamaan tidak melampaui sisa hak yang bisa diajukan.
            $relawan = Relawan::query()
                ->lockForUpdate()
                ->findOrFail($r->id);

            if ($relawan->user_id !== $oleh->id) {
                throw new AuthorizationException('Anda tidak berhak mengajukan pencairan untuk relawan ini.');
            }

            $ringkasan = $this->ringkasan($relawan);
            $batas = max(0, $ringkasan['sisa'] - $ringkasan['pengajuan_menunggu']);

            if ($nominal > $batas) {
                $batasTeks = Rupiah::format($batas);

                throw new RelawanException("Nominal melebihi sisa hak yang bisa diajukan ({$batasTeks}).");
            }

            return PengajuanPencairan::create([
                'relawan_id' => $relawan->id,
                'nominal' => $nominal,
                'status' => StatusPengajuan::Menunggu,
            ]);
        });
    }

    /**
     * Menyetujui pengajuan pencairan dan mencatat Transaksi keluar dari Dana Pembangunan.
     */
    public function setujuiPencairan(PengajuanPencairan $p, int $rekeningId, User $oleh): Transaksi
    {
        $this->pastikanBendahara($oleh);

        $transaksi = DB::transaction(function () use ($p, $rekeningId, $oleh): Transaksi {
            $awal = PengajuanPencairan::query()->findOrFail($p->id);

            // Mengunci baris relawan terlebih dahulu agar persetujuan bersamaan tidak melampaui sisa hak.
            $relawan = Relawan::query()
                ->lockForUpdate()
                ->findOrFail($awal->relawan_id);

            $pengajuan = $this->kunciPengajuanMenunggu($awal->id);
            $kategori = $this->muatKategoriHakAktif();

            $ringkasan = $this->ringkasan($relawan);
            if ($pengajuan->nominal > $ringkasan['sisa']) {
                $sisaTeks = Rupiah::format($ringkasan['sisa']);

                throw new RelawanException("Nominal pengajuan melebihi sisa hak relawan ({$sisaTeks}).");
            }

            $pembangunan = Dana::query()
                ->where('kode', self::KODE_DANA_PEMBANGUNAN)
                ->firstOrFail();

            $transaksi = $this->keuangan->catat([
                'tanggal' => now(self::TIMEZONE)->toDateString(),
                'kategori_id' => $kategori->id,
                'dana_id' => $pembangunan->id,
                'rekening_id' => $rekeningId,
                'nominal' => $pengajuan->nominal,
                'keterangan' => "Pencairan hak relawan {$relawan->kode()}",
            ], $oleh);

            $pengajuan->update([
                'status' => StatusPengajuan::Disetujui,
                'transaksi_id' => $transaksi->id,
                'diputuskan_oleh' => $oleh->id,
                'diputuskan_at' => now(self::TIMEZONE),
            ]);

            return $transaksi;
        });

        $p->refresh();

        return $transaksi;
    }

    /**
     * Menolak pengajuan pencairan dengan alasan wajib sepanjang 3 sampai 255 karakter.
     */
    public function tolakPencairan(PengajuanPencairan $p, string $alasan, User $oleh): void
    {
        $this->pastikanBendahara($oleh);

        $alasanBersih = $this->validasiAlasanTolak($alasan);

        DB::transaction(function () use ($p, $alasanBersih, $oleh): void {
            $pengajuan = $this->kunciPengajuanMenunggu($p->id);

            $pengajuan->update([
                'status' => StatusPengajuan::Ditolak,
                'alasan_tolak' => $alasanBersih,
                'diputuskan_oleh' => $oleh->id,
                'diputuskan_at' => now(self::TIMEZONE),
            ]);
        });

        $p->refresh();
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

    private function kunciPengajuanMenunggu(int $pengajuanId): PengajuanPencairan
    {
        $pengajuan = PengajuanPencairan::query()
            ->lockForUpdate()
            ->findOrFail($pengajuanId);

        if ($pengajuan->status !== StatusPengajuan::Menunggu) {
            throw new RelawanException('Pengajuan ini sudah diputuskan.');
        }

        return $pengajuan;
    }

    private function muatKategoriHakAktif(): Kategori
    {
        $kategoriId = Setting::get('relawan.kategori_id');
        if (! is_numeric($kategoriId)) {
            throw new RelawanException('Kategori hak relawan belum diatur di Pengaturan Relawan.');
        }

        $kategori = Kategori::query()
            ->whereKey((int) $kategoriId)
            ->where('aktif', true)
            ->where('jenis', JenisKategori::Pengeluaran)
            ->first();

        if ($kategori === null) {
            throw new RelawanException('Kategori hak relawan belum diatur di Pengaturan Relawan.');
        }

        return $kategori;
    }

    private function validasiAlasanTolak(string $alasan): string
    {
        $bersih = trim($alasan);

        if ($bersih === '') {
            throw new RelawanException('Alasan wajib diisi.');
        }

        $panjang = mb_strlen($bersih);

        if ($panjang < self::MIN_ALASAN_TOLAK) {
            throw new RelawanException('Alasan minimal 3 karakter.');
        }

        if ($panjang > self::MAX_ALASAN_TOLAK) {
            throw new RelawanException('Alasan paling banyak 255 karakter.');
        }

        return $bersih;
    }
}

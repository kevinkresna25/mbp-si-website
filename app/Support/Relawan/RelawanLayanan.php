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
use App\Models\Jamaah;
use App\Models\Kategori;
use App\Models\KlaimRelawan;
use App\Models\PengajuanPencairan;
use App\Models\Relawan;
use App\Models\Setting;
use App\Models\SumbanganRelawan;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Keuangan;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ValueError;

class RelawanLayanan
{
    public const string KODE_DANA = 'pembangunan';

    private const string TIMEZONE = 'Asia/Jakarta';

    private const int MAX_NOMOR = 999;

    private const int MAX_PILIHAN_JAMAAH = 50;

    private const int DEFAULT_BASIS_POIN = 500;

    private const int MIN_ALASAN_TOLAK = 3;

    private const int MAX_ALASAN_TOLAK = 255;

    private const int MAX_CATATAN = 500;

    private const int MAX_KLAIM_MENUNGGU = 5;

    private const int RENTANG_KLAIM_HARI = 7;

    public function __construct(private readonly Keuangan $keuangan) {}

    public static function adalahPengelola(User $user): bool
    {
        return $user->hasRole(Role::Bendahara) || $user->hasRole(Role::Sekretariat);
    }

    public static function nomorSah(int $nomor): bool
    {
        if ($nomor < 1 || $nomor > self::MAX_NOMOR) {
            return false;
        }

        $duaDigit = $nomor % 100;

        return $duaDigit !== 0 && $duaDigit !== 50;
    }

    /**
     * Mengembalikan nomor sah terkecil yang belum terpakai oleh baris relawan atau daftar pengecualian.
     *
     * @param  array<array-key, mixed>  $dikecualikan
     */
    public static function saranNomor(array $dikecualikan = []): ?int
    {
        $terpakai = [];
        foreach (Relawan::query()->pluck('nomor') as $nomor) {
            $terpakai[(int) $nomor] = true;
        }

        foreach ($dikecualikan as $nomor) {
            $parsed = self::parseNomor($nomor);
            if ($parsed !== null) {
                $terpakai[$parsed] = true;
            }
        }

        for ($nomor = 1; $nomor <= self::MAX_NOMOR; $nomor++) {
            if (self::nomorSah($nomor) && ! isset($terpakai[$nomor])) {
                return $nomor;
            }
        }

        return null;
    }

    /**
     * Mengambil pilihan Jamaah berakun dengan Data Diri lengkap yang belum terdaftar sebagai relawan.
     *
     * @return array<int, string>
     */
    public static function pilihanJamaah(string $cari = ''): array
    {
        $cariBersih = trim($cari);
        $pola = $cariBersih !== ''
            ? '%'.addcslashes(Str::lower($cariBersih), '\\%_').'%'
            : null;

        return User::query()
            ->with('jamaah')
            ->whereDoesntHave('relawan')
            ->whereHas('jamaah', function (Builder $jamaahQuery) use ($pola): void {
                $jamaahQuery
                    ->whereNotNull('nama')
                    ->whereRaw("TRIM(nama) != ''")
                    ->whereNotNull('no_wa')
                    ->whereRaw("TRIM(no_wa) != ''")
                    ->whereNotNull('jenis_kelamin')
                    ->whereRaw("TRIM(jenis_kelamin) != ''")
                    ->whereNotNull('alamat')
                    ->whereRaw("TRIM(alamat) != ''");

                if ($pola !== null) {
                    $jamaahQuery->whereRaw('LOWER(nama) LIKE ?', [$pola]);
                }
            })
            ->orderBy(
                Jamaah::query()
                    ->select('nama')
                    ->whereColumn('jamaah.user_id', 'users.id')
                    ->limit(1),
            )
            ->orderBy('id')
            ->limit(self::MAX_PILIHAN_JAMAAH)
            ->get()
            ->mapWithKeys(fn (User $user): array => [
                $user->id => "{$user->nama_lengkap} \u{2014} {$user->jamaah?->alamat}",
            ])
            ->all();
    }

    /**
     * Menyimpan pendaftaran massal relawan berstatus Draf dalam satu transaksi DB.
     *
     * @param  array<array-key, mixed>  $baris
     * @return Collection<int, Relawan>
     */
    public function simpanDraf(array $baris, User $oleh): Collection
    {
        $this->pastikanPengelola($oleh);

        if ($baris === []) {
            return collect();
        }

        $terurai = [];
        $nomorDipilih = [];
        $userDipilih = [];

        foreach ($baris as $item) {
            if (! is_array($item)) {
                throw new RelawanException('Nomor relawan harus 1 sampai 999.');
            }

            $nomor = self::parseNomor($item['nomor'] ?? null);
            if ($nomor === null) {
                throw new RelawanException('Nomor relawan harus 1 sampai 999.');
            }

            self::validasiNomor($nomor);

            $userId = self::parseId($item['user_id'] ?? null);
            if ($userId === null) {
                throw new RelawanException('Data Diri jamaah ini belum lengkap.');
            }

            if (isset($nomorDipilih[$nomor])) {
                $kode = self::formatKode($nomor);

                throw new RelawanException("Nomor {$kode} dipilih lebih dari sekali.");
            }

            if (isset($userDipilih[$userId])) {
                throw new RelawanException('Jamaah ini sudah terdaftar sebagai relawan.');
            }

            $nomorDipilih[$nomor] = true;
            $userDipilih[$userId] = true;
            $terurai[] = ['user_id' => $userId, 'nomor' => $nomor];
        }

        return DB::transaction(function () use ($terurai, $userDipilih, $nomorDipilih): Collection {
            $sortedUserIds = array_keys($userDipilih);
            sort($sortedUserIds);

            $sortedNomors = array_keys($nomorDipilih);
            sort($sortedNomors);

            // Mengunci baris User dan Relawan terkait dalam urutan ID yang konsisten untuk mencegah deadlock dan bentrok nomor.
            $users = User::query()
                ->with('jamaah')
                ->whereKey($sortedUserIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $relawanAda = Relawan::query()
                ->where(function (Builder $query) use ($sortedUserIds, $sortedNomors): void {
                    $query->whereIn('user_id', $sortedUserIds)
                        ->orWhereIn('nomor', $sortedNomors);
                })
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $sudahRelawanByUser = $relawanAda->keyBy('user_id');
            $sudahPakaiByNomor = $relawanAda->keyBy('nomor');

            foreach ($terurai as $item) {
                if ($sudahRelawanByUser->has($item['user_id'])) {
                    throw new RelawanException('Jamaah ini sudah terdaftar sebagai relawan.');
                }

                $user = $users->get($item['user_id']);
                if (! $user instanceof User || ! $user->dataDiriLengkap()) {
                    throw new RelawanException('Data Diri jamaah ini belum lengkap.');
                }

                if ($sudahPakaiByNomor->has($item['nomor'])) {
                    $kode = self::formatKode($item['nomor']);

                    throw new RelawanException("Nomor {$kode} sudah dipakai.");
                }
            }

            $hasil = [];
            foreach ($terurai as $item) {
                try {
                    $hasil[] = Relawan::create([
                        'nomor' => $item['nomor'],
                        'user_id' => $item['user_id'],
                        'aktif' => false,
                        'diverifikasi_at' => null,
                        'diverifikasi_oleh' => null,
                    ]);
                } catch (QueryException $e) {
                    $this->tanganiKonflikUnik($e, $item['nomor']);
                }
            }

            return collect($hasil);
        }, attempts: 3); // Ulangi bila deadlock (dua pengelola memilih nomor yang sama); percobaan berikutnya melihat nomor yang sudah dipakai.
    }

    /**
     * Mengubah calon jamaah dan nomor relawan pada baris yang masih berstatus Draf.
     */
    public function ubahDraf(Relawan $r, int $userId, int $nomor, User $oleh): Relawan
    {
        $this->pastikanPengelola($oleh);

        $relawan = DB::transaction(function () use ($r, $userId, $nomor): Relawan {
            $relawan = Relawan::query()
                ->lockForUpdate()
                ->findOrFail($r->id);

            if (! $relawan->isDraf()) {
                throw new RelawanException('Relawan yang sudah diverifikasi tidak bisa diubah atau dihapus.');
            }

            self::validasiNomor($nomor);

            $user = User::query()
                ->with('jamaah')
                ->lockForUpdate()
                ->find($userId);

            if (Relawan::query()
                ->where('user_id', $userId)
                ->whereKeyNot($relawan->id)
                ->lockForUpdate()
                ->exists()) {
                throw new RelawanException('Jamaah ini sudah terdaftar sebagai relawan.');
            }

            if (! $user instanceof User || ! $user->dataDiriLengkap()) {
                throw new RelawanException('Data Diri jamaah ini belum lengkap.');
            }

            if (Relawan::query()
                ->where('nomor', $nomor)
                ->whereKeyNot($relawan->id)
                ->lockForUpdate()
                ->exists()) {
                $kode = self::formatKode($nomor);

                throw new RelawanException("Nomor {$kode} sudah dipakai.");
            }

            try {
                $relawan->update([
                    'user_id' => $userId,
                    'nomor' => $nomor,
                ]);
            } catch (QueryException $e) {
                $this->tanganiKonflikUnik($e, $nomor);
            }

            return $relawan->refresh();
        }, attempts: 3);

        $r->refresh();

        return $relawan;
    }

    /**
     * Menghapus baris relawan yang masih berstatus Draf.
     */
    public function hapusDraf(Relawan $r, User $oleh): void
    {
        $this->pastikanPengelola($oleh);

        DB::transaction(function () use ($r): void {
            $relawan = Relawan::query()
                ->lockForUpdate()
                ->findOrFail($r->id);

            if (! $relawan->isDraf()) {
                throw new RelawanException('Relawan yang sudah diverifikasi tidak bisa diubah atau dihapus.');
            }

            $relawan->delete();
        });
    }

    /**
     * Memverifikasi dan mengaktifkan baris relawan Draf, serta mengembalikan jumlah yang baru diverifikasi.
     *
     * @param  array<array-key, mixed>  $relawanIds
     */
    public function verifikasi(array $relawanIds, User $oleh): int
    {
        $this->pastikanPengelola($oleh);

        $ids = array_values(array_unique(array_filter(
            array_map(self::parseId(...), $relawanIds),
            fn (?int $id): bool => $id !== null,
        )));

        if ($ids === []) {
            return 0;
        }

        sort($ids);

        return DB::transaction(function () use ($ids, $oleh): int {
            $sekarang = now(self::TIMEZONE);
            $jumlah = 0;

            $daftar = Relawan::query()
                ->whereKey($ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($daftar as $relawan) {
                if (! $relawan->isDraf()) {
                    continue;
                }

                $relawan->update([
                    'diverifikasi_at' => $sekarang,
                    'diverifikasi_oleh' => $oleh->id,
                    'aktif' => true,
                ]);
                $jumlah++;
            }

            return $jumlah;
        });
    }

    public function aturAktif(Relawan $r, bool $aktif, User $oleh): void
    {
        $this->pastikanPengelola($oleh);

        DB::transaction(function () use ($r, $aktif): void {
            $relawan = Relawan::query()
                ->lockForUpdate()
                ->findOrFail($r->id);

            $this->pastikanRelawanTerverifikasi($relawan);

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

    public static function nomorDariEkor(int $nominal): ?int
    {
        if ($nominal < 1) {
            return null;
        }

        $ekor = $nominal % 1000;

        return $ekor === 0 ? null : $ekor;
    }

    public function cocokkanEkor(int $nominal): ?Relawan
    {
        if (! $this->programAktif()) {
            return null;
        }

        $nomor = self::nomorDariEkor($nominal);
        if ($nomor === null) {
            return null;
        }

        return Relawan::query()
            ->terverifikasi()
            ->where('nomor', $nomor)
            ->where('aktif', true)
            ->first();
    }

    /**
     * Memeriksa apakah Transaksi berupa pemasukan biasa Dana Pembangunan yang berlaku dan belum tercatat untuk relawan.
     */
    public static function bisaDicatat(Transaksi $t): bool
    {
        if (! self::adalahPemasukanPembangunan($t)) {
            return false;
        }

        if ($t->relationLoaded('sumbanganRelawan')) {
            return $t->getRelation('sumbanganRelawan') === null;
        }

        if ($t->id === null) {
            return true;
        }

        return ! SumbanganRelawan::query()
            ->where('transaksi_id', $t->id)
            ->exists();
    }

    /**
     * Mengambil pilihan relawan aktif berformat "{kode} – {nama lengkap}" terurut berdasarkan nomor.
     *
     * @return array<int, string>
     */
    public static function opsiRelawanAktif(): array
    {
        return Relawan::query()
            ->terverifikasi()
            ->with('user.jamaah')
            ->where('aktif', true)
            ->orderBy('nomor')
            ->get()
            ->mapWithKeys(fn (Relawan $relawan): array => [
                $relawan->id => "{$relawan->kode()} \u{2013} {$relawan->user->nama_lengkap}",
            ])
            ->all();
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

        $this->pastikanProgramAktif();

        return DB::transaction(function () use ($t, $r, $jalur, $oleh): SumbanganRelawan {
            $relawan = Relawan::query()
                ->lockForUpdate()
                ->findOrFail($r->id);

            $this->pastikanRelawanTerverifikasi($relawan);
            $this->pastikanRelawanAktif($relawan);

            $transaksi = Transaksi::query()
                ->with('dana')
                ->lockForUpdate()
                ->findOrFail($t->id);

            if (! self::adalahPemasukanPembangunan($transaksi)) {
                throw new RelawanException('Hanya pemasukan Dana Pembangunan yang bisa dicatat untuk relawan.');
            }

            if (! self::bisaDicatat($transaksi)) {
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
        $this->pastikanProgramAktif();

        DB::transaction(function () use ($s, $baru): void {
            $sumbangan = $this->kunciSumbanganBelumDiterima($s->id);

            $relawanBaru = Relawan::query()
                ->lockForUpdate()
                ->findOrFail($baru->id);

            $this->pastikanRelawanTerverifikasi($relawanBaru);
            $this->pastikanRelawanAktif($relawanBaru);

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

            $this->pastikanRelawanTerverifikasi($relawan);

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

            $pembangunan = $this->danaPembangunan();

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

    /**
     * Mengajukan klaim sumbangan tanpa ekor relawan beserta berkas bukti transfer.
     */
    public function ajukanKlaim(
        Relawan $r,
        string $tanggal,
        int $nominal,
        string $bukti,
        ?string $catatan,
        User $oleh,
    ): KlaimRelawan {
        if ($r->user_id !== $oleh->id) {
            throw new AuthorizationException('Anda tidak berhak mengajukan klaim untuk relawan ini.');
        }

        $this->pastikanProgramAktif();

        $tanggalParsed = $this->parseDanValidasiTanggal($tanggal);

        if ($nominal < 1) {
            throw new RelawanException('Nominal harus lebih dari 0.');
        }

        $buktiBersih = $this->validasiBuktiKlaim($bukti);
        $catatanBersih = $this->validasiCatatan($catatan);

        return DB::transaction(function () use ($r, $tanggalParsed, $nominal, $buktiBersih, $catatanBersih, $oleh): KlaimRelawan {
            $relawan = Relawan::query()
                ->lockForUpdate()
                ->findOrFail($r->id);

            if ($relawan->user_id !== $oleh->id) {
                throw new AuthorizationException('Anda tidak berhak mengajukan klaim untuk relawan ini.');
            }

            $this->pastikanRelawanTerverifikasi($relawan);
            $this->pastikanRelawanAktif($relawan);

            $jumlahMenunggu = KlaimRelawan::query()
                ->where('relawan_id', $relawan->id)
                ->where('status', StatusPengajuan::Menunggu)
                ->count();

            if ($jumlahMenunggu >= self::MAX_KLAIM_MENUNGGU) {
                throw new RelawanException('Masih ada 5 klaim yang menunggu keputusan Bendahara.');
            }

            return KlaimRelawan::create([
                'relawan_id' => $relawan->id,
                'tanggal' => $tanggalParsed->format('Y-m-d'),
                'nominal' => $nominal,
                'bukti' => $buktiBersih,
                'catatan' => $catatanBersih,
                'status' => StatusPengajuan::Menunggu,
            ]);
        });
    }

    /**
     * Mengambil kandidat Transaksi pemasukan Dana Pembangunan dalam ±7 hari yang belum tercatat relawan.
     *
     * @return Collection<int, Transaksi>
     */
    public function kandidatKlaim(KlaimRelawan $k): Collection
    {
        $pembangunan = $this->danaPembangunan();

        $dari = $k->tanggal->subDays(self::RENTANG_KLAIM_HARI)->format('Y-m-d');
        $sampai = $k->tanggal->addDays(self::RENTANG_KLAIM_HARI)->format('Y-m-d');

        return Transaksi::berlaku()
            ->where('jenis', JenisTransaksi::Biasa)
            ->where('arah', Arah::Masuk)
            ->where('dana_id', $pembangunan->id)
            ->where('nominal', $k->nominal)
            ->whereBetween('tanggal', [$dari, $sampai])
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('sumbangan_relawan')
                    ->whereColumn('sumbangan_relawan.transaksi_id', 'transaksi.id');
            })
            ->get()
            ->sort(function (Transaksi $a, Transaksi $b) use ($k): int {
                return (int) round($a->tanggal->diffInDays($k->tanggal, true)) <=> (int) round($b->tanggal->diffInDays($k->tanggal, true))
                    ?: $b->tanggal->timestamp <=> $a->tanggal->timestamp
                    ?: $b->id <=> $a->id;
            })
            ->values();
    }

    /**
     * Menyetujui klaim relawan dengan mencocokkannya ke Transaksi pemasukan Pembangunan yang memenuhi syarat.
     */
    public function setujuiKlaim(KlaimRelawan $k, Transaksi $t, User $oleh): SumbanganRelawan
    {
        $this->pastikanBendahara($oleh);
        $this->pastikanProgramAktif();

        $sumbangan = DB::transaction(function () use ($k, $t, $oleh): SumbanganRelawan {
            $awal = KlaimRelawan::query()->findOrFail($k->id);

            // Mengunci baris relawan terlebih dahulu agar pemeriksaan status aktif konsisten dengan urutan kunci lain.
            $relawan = Relawan::query()
                ->lockForUpdate()
                ->findOrFail($awal->relawan_id);

            $klaim = $this->kunciKlaimMenunggu($awal->id);
            $this->pastikanRelawanTerverifikasi($relawan);
            $this->pastikanRelawanAktif($relawan);

            $transaksi = Transaksi::query()
                ->lockForUpdate()
                ->find($t->id);

            if ($transaksi === null || ! $this->kandidatKlaim($klaim)->contains('id', $transaksi->id)) {
                throw new RelawanException('Transaksi ini tidak cocok dengan klaim.');
            }

            // Kunci cek duplikat transaksi untuk mencegah kondisi balapan persetujuan klaim bersamaan.
            if (SumbanganRelawan::query()->where('transaksi_id', $transaksi->id)->lockForUpdate()->exists()) {
                throw new RelawanException('Transaksi ini tidak cocok dengan klaim.');
            }

            $sekarang = now(self::TIMEZONE);

            $sumbangan = SumbanganRelawan::create([
                'relawan_id' => $klaim->relawan_id,
                'transaksi_id' => $transaksi->id,
                'nominal' => $transaksi->nominal,
                'hak' => $this->hitungHak($transaksi->nominal),
                'jalur' => JalurSumbangan::Klaim,
                'status' => StatusSumbanganRelawan::Diterima,
                'dicatat_oleh' => $oleh->id,
                'dijawab_at' => $sekarang,
            ]);

            $klaim->update([
                'status' => StatusPengajuan::Disetujui,
                'sumbangan_relawan_id' => $sumbangan->id,
                'diputuskan_oleh' => $oleh->id,
                'diputuskan_at' => $sekarang,
            ]);

            return $sumbangan;
        });

        $k->refresh();

        return $sumbangan;
    }

    /**
     * Menolak klaim relawan dengan alasan wajib sepanjang 3 sampai 255 karakter.
     */
    public function tolakKlaim(KlaimRelawan $k, string $alasan, User $oleh): void
    {
        $this->pastikanBendahara($oleh);

        $alasanBersih = $this->validasiAlasanTolak($alasan);

        DB::transaction(function () use ($k, $alasanBersih, $oleh): void {
            $klaim = $this->kunciKlaimMenunggu($k->id);

            $klaim->update([
                'status' => StatusPengajuan::Ditolak,
                'alasan_tolak' => $alasanBersih,
                'diputuskan_oleh' => $oleh->id,
                'diputuskan_at' => now(self::TIMEZONE),
            ]);
        });

        $k->refresh();
    }

    private static function adalahPemasukanPembangunan(Transaksi $t): bool
    {
        return ! $t->isDibatalkan()
            && $t->jenis === JenisTransaksi::Biasa
            && $t->arah === Arah::Masuk
            && $t->dana?->kode === self::KODE_DANA;
    }

    private function danaPembangunan(): Dana
    {
        return Dana::query()
            ->where('kode', self::KODE_DANA)
            ->firstOrFail();
    }

    private function pastikanPengelola(User $oleh): void
    {
        if (! self::adalahPengelola($oleh)) {
            throw new AuthorizationException('Hanya Sekretariat atau Bendahara yang bisa mengelola relawan.');
        }
    }

    private function pastikanBendahara(User $oleh): void
    {
        if (! $oleh->hasRole(Role::Bendahara)) {
            throw new AuthorizationException('Hanya Bendahara yang berhak mengelola relawan.');
        }
    }

    private function pastikanProgramAktif(): void
    {
        if (! $this->programAktif()) {
            throw new RelawanException('Program relawan sedang tidak aktif.');
        }
    }

    private function pastikanRelawanTerverifikasi(Relawan $relawan): void
    {
        if ($relawan->isDraf()) {
            throw new RelawanException('Relawan ini belum diverifikasi.');
        }
    }

    private function pastikanRelawanAktif(Relawan $relawan): void
    {
        if (! $relawan->aktif) {
            throw new RelawanException('Relawan ini sudah nonaktif.');
        }
    }

    private static function validasiNomor(int $nomor): void
    {
        if ($nomor < 1 || $nomor > self::MAX_NOMOR) {
            throw new RelawanException('Nomor relawan harus 1 sampai 999.');
        }

        if (! self::nomorSah($nomor)) {
            throw new RelawanException('Nomor berakhiran 00 atau 50 tidak dipakai.');
        }
    }

    private static function formatKode(int $nomor): string
    {
        return str_pad((string) $nomor, 3, '0', STR_PAD_LEFT);
    }

    private static function parseNomor(mixed $nilai): ?int
    {
        if (is_int($nilai)) {
            return $nilai;
        }

        if (is_string($nilai)) {
            $bersih = trim($nilai);
            if (preg_match('/^-?\d+$/', $bersih) === 1) {
                return (int) $bersih;
            }
        }

        return null;
    }

    private static function parseId(mixed $nilai): ?int
    {
        $angka = self::parseNomor($nilai);

        return $angka !== null && $angka > 0 ? $angka : null;
    }

    private function tanganiKonflikUnik(QueryException $e, int $nomor): never
    {
        $sqlState = $e->errorInfo[0] ?? $e->getCode();
        if ($sqlState === '23000') {
            if (str_contains($e->getMessage(), 'user_id')) {
                throw new RelawanException('Jamaah ini sudah terdaftar sebagai relawan.', previous: $e);
            }

            $kode = self::formatKode($nomor);

            throw new RelawanException("Nomor {$kode} sudah dipakai.", previous: $e);
        }

        throw $e;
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

    private function kunciKlaimMenunggu(int $klaimId): KlaimRelawan
    {
        $klaim = KlaimRelawan::query()
            ->lockForUpdate()
            ->findOrFail($klaimId);

        if ($klaim->status !== StatusPengajuan::Menunggu) {
            throw new RelawanException('Klaim ini sudah diputuskan.');
        }

        return $klaim;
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

    private function parseDanValidasiTanggal(string $tanggal): CarbonImmutable
    {
        try {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $tanggal, self::TIMEZONE);
        } catch (InvalidFormatException|ValueError) {
            $parsed = false;
        }

        if (! $parsed instanceof CarbonImmutable || $parsed->format('Y-m-d') !== $tanggal) {
            throw new RelawanException('Tanggal tidak valid.');
        }

        $parsed = $parsed->startOfDay();
        $hariIni = now(self::TIMEZONE)->toImmutable()->startOfDay();

        if ($parsed->greaterThan($hariIni)) {
            throw new RelawanException('Tanggal tidak boleh setelah hari ini.');
        }

        return $parsed;
    }

    private function validasiBuktiKlaim(string $bukti): string
    {
        if (! preg_match('/^bukti-relawan\/[A-Za-z0-9]{1,100}\.(jpg|jpeg|png|webp|pdf)$/D', $bukti)) {
            throw new RelawanException('Berkas bukti tidak valid.');
        }

        return $bukti;
    }

    private function validasiCatatan(?string $catatan): ?string
    {
        if ($catatan === null) {
            return null;
        }

        $trimmed = trim($catatan);
        if ($trimmed === '') {
            return null;
        }

        if (mb_strlen($trimmed) > self::MAX_CATATAN) {
            throw new RelawanException('Catatan paling banyak 500 karakter.');
        }

        return $trimmed;
    }
}

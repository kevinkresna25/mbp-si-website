<?php

namespace Database\Seeders;

use App\Enums\JalurSumbangan;
use App\Enums\JenisKategori;
use App\Enums\JenisKelamin;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\Setting;
use App\Models\User;
use App\Support\DataJamaah;
use App\Support\Keuangan;
use App\Support\Relawan\RelawanLayanan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RelawanContohSeeder extends Seeder
{
    private const string TIMEZONE = 'Asia/Jakarta';

    private const string EMAIL_RELAWAN = 'relawan@contoh.test';

    private const string NAMA_RELAWAN = 'Relawan Contoh';

    private const string NAMA_KATEGORI_HAK = 'Hak/fee amil';

    private const int BASIS_POIN = 500;

    public function run(): void
    {
        $userSudahAda = User::query()->where('email', self::EMAIL_RELAWAN)->first();
        if ($userSudahAda !== null && $userSudahAda->relawan()->exists()) {
            $this->command?->warn('Data contoh relawan sudah ada. Seeder contoh relawan dilewati tanpa perubahan.');

            return;
        }

        $pembangunan = Dana::query()
            ->where('kode', 'pembangunan')
            ->where('aktif', true)
            ->first();
        $rekening = $this->cariRekeningAktif();
        $kategoriPemasukan = $this->cariKategoriPemasukanAktif();
        $bendahara = $this->cariBendahara();

        if ($pembangunan === null || $rekening === null || $kategoriPemasukan === null || $bendahara === null) {
            $this->command?->warn('KeuanganContohSeeder belum dijalankan (Rekening dan Kategori pemasukan belum tersedia). Seeder contoh relawan dilewati tanpa perubahan.');

            return;
        }

        $dataJamaah = app(DataJamaah::class);
        $keuangan = app(Keuangan::class);
        $relawanLayanan = app(RelawanLayanan::class);

        $nomorRelawan = $relawanLayanan->saranNomor();
        if ($nomorRelawan === null) {
            $this->command?->warn('Nomor relawan sudah habis. Seeder contoh relawan dilewati tanpa perubahan.');

            return;
        }

        DB::transaction(function () use (
            $pembangunan,
            $rekening,
            $kategoriPemasukan,
            $bendahara,
            $dataJamaah,
            $keuangan,
            $relawanLayanan,
            $nomorRelawan,
        ): void {
            $kategoriHak = Kategori::query()->firstOrCreate(
                [
                    'nama' => self::NAMA_KATEGORI_HAK,
                    'jenis' => JenisKategori::Pengeluaran,
                ],
                ['aktif' => true],
            );

            if (! $kategoriHak->aktif) {
                $kategoriHak->update(['aktif' => true]);
            }

            Setting::put('relawan.aktif', true);
            Setting::put('relawan.basis_poin', self::BASIS_POIN);
            Setting::put('relawan.kategori_id', $kategoriHak->id);

            $user = User::query()->firstOrCreate(
                ['email' => self::EMAIL_RELAWAN],
                [
                    'name' => self::NAMA_RELAWAN,
                    'roles' => [],
                ],
            );

            if (! $user->dataDiriLengkap()) {
                $dataJamaah->simpanDataDiri($user, [
                    'nama' => self::NAMA_RELAWAN,
                    'no_wa' => '080000000201',
                    'jenis_kelamin' => JenisKelamin::LakiLaki,
                    'alamat' => 'Bukit Palma Blok R1',
                ]);
            }

            $relawan = $relawanLayanan->simpanDraf([
                ['user_id' => $user->id, 'nomor' => $nomorRelawan],
            ], $bendahara)->firstOrFail();
            $relawanLayanan->verifikasi([$relawan->id], $bendahara);
            $relawan->refresh();

            $hariIni = now(self::TIMEZONE)->toImmutable();
            $awalBulan = $hariIni->startOfMonth();
            $tanggalPertama = ($hariIni->day > 2 ? $hariIni->subDays(2) : $awalBulan)->format('Y-m-d');
            $tanggalKedua = ($hariIni->day > 1 ? $hariIni->subDay() : $awalBulan)->format('Y-m-d');
            $tanggalKetiga = $hariIni->format('Y-m-d');

            $kode = $relawan->kode();
            $daftarSumbangan = [
                [
                    'tanggal' => $tanggalPertama,
                    'nominal' => 2_000_000 + $relawan->nomor,
                    'keterangan' => "Transfer pembangunan lewat relawan {$kode} (contoh diterima)",
                    'terima' => true,
                ],
                [
                    'tanggal' => $tanggalKedua,
                    'nominal' => 500_000 + $relawan->nomor,
                    'keterangan' => "Transfer pembangunan lewat relawan {$kode} (contoh ditolak)",
                    'terima' => false,
                ],
                [
                    'tanggal' => $tanggalKetiga,
                    'nominal' => 1_000_000 + $relawan->nomor,
                    'keterangan' => "Transfer pembangunan lewat relawan {$kode} (contoh menunggu)",
                    'terima' => null,
                ],
            ];

            foreach ($daftarSumbangan as $item) {
                $transaksi = $keuangan->catat([
                    'tanggal' => $item['tanggal'],
                    'kategori_id' => $kategoriPemasukan->id,
                    'dana_id' => $pembangunan->id,
                    'rekening_id' => $rekening->id,
                    'nominal' => $item['nominal'],
                    'keterangan' => $item['keterangan'],
                ], $bendahara);

                $sumbangan = $relawanLayanan->catatUntuk(
                    $transaksi,
                    $relawan,
                    JalurSumbangan::Transfer,
                    $bendahara,
                );

                if ($item['terima'] !== null) {
                    $relawanLayanan->jawab($sumbangan, $item['terima'], $user);
                }
            }

            $ringkasan = $relawanLayanan->ringkasan($relawan);
            $nominalPengajuan = intdiv($ringkasan['sisa'], 2);

            if ($nominalPengajuan > 0) {
                $relawanLayanan->ajukanPencairan($relawan, $nominalPengajuan, $user);
            }
        });

        $this->command?->info('Data contoh relawan berhasil diisi.');
    }

    private function cariRekeningAktif(): ?Rekening
    {
        return Rekening::query()
            ->where('nama', 'BSI (contoh)')
            ->where('aktif', true)
            ->first()
            ?? Rekening::query()
                ->where('jenis', JenisRekening::Bank)
                ->where('aktif', true)
                ->orderBy('id')
                ->first();
    }

    private function cariKategoriPemasukanAktif(): ?Kategori
    {
        return Kategori::query()
            ->where('jenis', JenisKategori::Pemasukan)
            ->where('aktif', true)
            ->orderBy('id')
            ->get()
            ->sortBy(fn (Kategori $kategori): int => match ($kategori->nama) {
                'Donasi Pembangunan' => 0,
                'Infaq Transfer' => 1,
                'Pemasukan Umum' => 2,
                default => 3,
            })
            ->first();
    }

    private function cariBendahara(): ?User
    {
        $contoh = User::query()
            ->where('email', 'bendahara.contoh@example.com')
            ->first();

        if ($contoh !== null && $contoh->hasRole(Role::Bendahara)) {
            return $contoh;
        }

        return User::query()
            ->orderBy('id')
            ->get()
            ->first(fn (User $user): bool => $user->hasRole(Role::Bendahara));
    }
}

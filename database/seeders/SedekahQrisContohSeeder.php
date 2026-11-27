<?php

namespace Database\Seeders;

use App\Enums\JenisKelamin;
use App\Enums\StatusSedekahQris;
use App\Models\Dana;
use App\Models\Jamaah;
use App\Models\SedekahQris;
use App\Models\Setting;
use App\Models\User;
use App\Support\DataJamaah;
use App\Support\Keuangan;
use App\Support\Qris\GerbangQris;
use App\Support\Qris\SedekahQrisLayanan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SedekahQrisContohSeeder extends Seeder
{
    private const string TIMEZONE = 'Asia/Jakarta';

    /**
     * @var list<array{nama: string, jenis_kelamin: JenisKelamin}>
     */
    private const array JAMAAH_CONTOH = [
        ['nama' => 'Ahmad Fauzi', 'jenis_kelamin' => JenisKelamin::LakiLaki],
        ['nama' => 'Siti Rahmawati', 'jenis_kelamin' => JenisKelamin::Perempuan],
        ['nama' => 'Budi Santoso', 'jenis_kelamin' => JenisKelamin::LakiLaki],
        ['nama' => 'Ratna Sari', 'jenis_kelamin' => JenisKelamin::Perempuan],
        ['nama' => 'Rizky Pratama', 'jenis_kelamin' => JenisKelamin::LakiLaki],
        ['nama' => 'Nur Aini', 'jenis_kelamin' => JenisKelamin::Perempuan],
        ['nama' => 'Hendra Wijaya', 'jenis_kelamin' => JenisKelamin::LakiLaki],
        ['nama' => 'Fitri Handayani', 'jenis_kelamin' => JenisKelamin::Perempuan],
        ['nama' => 'Agus Setiawan', 'jenis_kelamin' => JenisKelamin::LakiLaki],
        ['nama' => 'Lina Marlina', 'jenis_kelamin' => JenisKelamin::Perempuan],
    ];

    public function run(): void
    {
        $dataJamaah = app(DataJamaah::class);
        $this->lengkapiJamaahYangBelumAda($dataJamaah);

        if (User::query()->where('email', 'sedekah1.contoh@example.com')->exists()) {
            $this->command?->warn('Data contoh sedekah QRIS sudah ada. Seeder contoh sedekah QRIS dilewati tanpa perubahan.');

            return;
        }

        if (! app(SedekahQrisLayanan::class)->siap()) {
            $this->command?->warn('QRIS belum disiapkan. Seeder contoh sedekah QRIS dilewati tanpa perubahan.');

            return;
        }

        $rekeningId = (int) Setting::get('qris.rekening_id');
        $kategoriId = (int) Setting::get('qris.kategori_id');

        /** @var list<Dana> $daftarDana */
        $daftarDana = Dana::query()
            ->where('aktif', true)
            ->orderBy('id')
            ->get()
            ->reject(fn (Dana $dana): bool => $dana->isZakat())
            ->values()
            ->all();

        if ($daftarDana === []) {
            $this->command?->warn('Belum ada Dana aktif non-zakat. Seeder contoh sedekah QRIS dilewati tanpa perubahan.');

            return;
        }

        $sekarang = now(self::TIMEZONE)->toImmutable();
        $hariIni = $sekarang->day;
        $awalBulan = $sekarang->startOfMonth();
        $keuangan = app(Keuangan::class);
        $gerbang = app(GerbangQris::class);

        DB::transaction(function () use (
            $rekeningId,
            $kategoriId,
            $daftarDana,
            $hariIni,
            $awalBulan,
            $keuangan,
            $gerbang,
            $dataJamaah,
        ): void {
            $indeksDana = 0;

            foreach (self::JAMAAH_CONTOH as $indeks => $data) {
                $nomor = $indeks + 1;
                $user = User::query()->firstOrCreate(
                    ['email' => "sedekah{$nomor}.contoh@example.com"],
                    [
                        'name' => $data['nama'],
                        'roles' => [],
                    ],
                );

                $this->pastikanJamaah($user, $nomor, $data, $dataJamaah);

                $indeksDana = $this->isiSedekahJamaah(
                    $user,
                    $nomor,
                    $hariIni,
                    $awalBulan,
                    $rekeningId,
                    $kategoriId,
                    $daftarDana,
                    $keuangan,
                    $gerbang,
                    $indeksDana,
                );
            }
        });

        $this->command?->info('Data contoh sedekah QRIS berhasil diisi.');
    }

    private function lengkapiJamaahYangBelumAda(DataJamaah $dataJamaah): void
    {
        $adaUserContoh = User::query()
            ->where('email', 'like', 'sedekah%.contoh@example.com')
            ->exists();

        if (! $adaUserContoh) {
            return;
        }

        DB::transaction(function () use ($dataJamaah): void {
            foreach (self::JAMAAH_CONTOH as $indeks => $data) {
                $nomor = $indeks + 1;
                $user = User::query()
                    ->where('email', "sedekah{$nomor}.contoh@example.com")
                    ->first();

                if ($user !== null) {
                    $this->pastikanJamaah($user, $nomor, $data, $dataJamaah);
                }
            }
        });
    }

    /**
     * @param  array{nama: string, jenis_kelamin: JenisKelamin}  $data
     */
    private function pastikanJamaah(User $user, int $nomor, array $data, DataJamaah $dataJamaah): void
    {
        if ($user->jamaah()->exists()) {
            return;
        }

        $email = "sedekah{$nomor}.contoh@example.com";
        $emailSudahDipakai = Jamaah::query()->where('email', $email)->exists();

        Jamaah::create([
            'user_id' => $user->id,
            'nama' => $data['nama'],
            'no_wa' => $dataJamaah->normalisasiWa(sprintf('0800000001%02d', $nomor)),
            'jenis_kelamin' => $data['jenis_kelamin'],
            'alamat' => "Bukit Palma Blok S{$nomor}",
            'email' => $emailSudahDipakai ? null : $email,
        ]);
    }

    /**
     * @param  list<Dana>  $daftarDana
     */
    private function isiSedekahJamaah(
        User $user,
        int $nomor,
        int $hariIni,
        CarbonImmutable $awalBulan,
        int $rekeningId,
        int $kategoriId,
        array $daftarDana,
        Keuangan $keuangan,
        GerbangQris $gerbang,
        int $indeksDana,
    ): int {
        [$tanggalDaftar, $nominal] = $this->polaUntukJamaah($nomor, $hariIni);
        $jumlah = count($tanggalDaftar);
        $jumlahDana = count($daftarDana);

        foreach ($tanggalDaftar as $urutan => $hari) {
            $sembunyikanNama = match (true) {
                $nomor >= 9 => true,
                $nomor === 3 && $jumlah > 1 => $urutan === $jumlah - 1,
                default => false,
            };

            $dana = $daftarDana[$indeksDana % $jumlahDana];
            $indeksDana++;

            $jam = 7 + (($urutan * 3 + $nomor) % 14);
            $menit = 5 + (($urutan * 7 + $nomor * 5) % 55);
            $lunasAt = $awalBulan->day($hari)->setTime($jam, $menit, 0);
            $createdAt = $lunasAt->subMinutes(2);
            $kedaluwarsaAt = $createdAt->addMinutes(15);

            $referensi = 'SQ-'.Str::ulid();

            $transaksi = $keuangan->catatSistem([
                'tanggal' => $lunasAt->toDateString(),
                'kategori_id' => $kategoriId,
                'dana_id' => $dana->id,
                'rekening_id' => $rekeningId,
                'nominal' => $nominal,
                'keterangan' => "Sedekah QRIS {$referensi}",
            ], $user);

            $sedekah = new SedekahQris([
                'referensi' => $referensi,
                'user_id' => $user->id,
                'dana_id' => $dana->id,
                'nominal' => $nominal,
                'status' => StatusSedekahQris::Lunas,
                'sembunyikan_nama' => $sembunyikanNama,
                'kedaluwarsa_at' => $kedaluwarsaAt,
                'lunas_at' => $lunasAt,
                'sumber_lunas' => 'simulasi',
                'transaksi_id' => $transaksi->id,
            ]);

            $sedekah->qr_content = $gerbang->buatQr($sedekah);
            $sedekah->created_at = $createdAt;
            $sedekah->updated_at = $lunasAt;
            $sedekah->save();
        }

        return $indeksDana;
    }

    /**
     * @return array{0: list<int>, 1: int}
     */
    private function polaUntukJamaah(int $nomor, int $hariIni): array
    {
        if ($nomor <= 8) {
            $hariMentah = [];
            for ($k = 0; $k <= 10 - $nomor; $k++) {
                $hariMentah[] = 1 + 2 * $k + (($nomor + 1) % 2);
            }

            $nominal = 5_000 * $nomor * $nomor;
        } else {
            $hariMentah = [2, 4];
            $nominal = 50_000;
        }

        // Tanggal yang melewati hari ini diturunkan ke hari ini lalu digabung agar pada tanggal 1 semua jamaah (termasuk Hamba Allah) tetap punya sedekah.
        $hariUnik = array_values(array_unique(array_map(
            static fn (int $hari): int => min($hari, $hariIni),
            $hariMentah,
        )));
        sort($hariUnik);

        return [$hariUnik, $nominal];
    }
}

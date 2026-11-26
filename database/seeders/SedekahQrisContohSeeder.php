<?php

namespace Database\Seeders;

use App\Enums\StatusSedekahQris;
use App\Models\Dana;
use App\Models\SedekahQris;
use App\Models\Setting;
use App\Models\User;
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
     * @var list<string>
     */
    private const array NAMA_JAMAAH = [
        'Ahmad Fauzi',
        'Siti Rahmawati',
        'Budi Santoso',
        'Ratna Sari',
        'Rizky Pratama',
        'Nur Aini',
        'Hendra Wijaya',
        'Fitri Handayani',
        'Agus Setiawan',
        'Lina Marlina',
    ];

    public function run(): void
    {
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
        ): void {
            $indeksDana = 0;

            for ($nomor = 1; $nomor <= 10; $nomor++) {
                $user = User::query()->firstOrCreate(
                    ['email' => "sedekah{$nomor}.contoh@example.com"],
                    [
                        'name' => self::NAMA_JAMAAH[$nomor - 1],
                        'roles' => [],
                    ],
                );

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

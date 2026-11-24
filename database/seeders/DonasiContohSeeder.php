<?php

namespace Database\Seeders;

use App\Enums\JenisKategori;
use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Models\Dana;
use App\Models\Jamaah;
use App\Models\Kampanye;
use App\Models\KanalDonasi;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\User;
use App\Support\DataJamaah;
use App\Support\Donasi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DonasiContohSeeder extends Seeder
{
    private const string PNG_1X1_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    public function run(): void
    {
        if (KanalDonasi::query()->exists()) {
            $this->command?->warn('Sudah ada kanal donasi. Seeder contoh donasi dilewati tanpa perubahan.');

            return;
        }

        $bsi = Rekening::query()->where('nama', 'BSI (contoh)')->first();
        $bendahara = User::query()->where('email', 'bendahara.contoh@example.com')->first();

        if ($bsi === null || $bendahara === null || ! $bendahara->hasRole(Role::Bendahara)) {
            $this->command?->warn('KeuanganContohSeeder belum dijalankan (Rekening BSI (contoh) belum ada). Seeder contoh donasi dilewati tanpa perubahan.');

            return;
        }

        $donasi = app(Donasi::class);
        $dataJamaah = app(DataJamaah::class);
        $berkasTersimpan = [];

        try {
            DB::transaction(function () use ($bsi, $bendahara, $donasi, $dataJamaah, &$berkasTersimpan): void {
                $operasional = Dana::query()->where('kode', 'operasional')->first()
                    ?? throw new RuntimeException('Dana Operasional tidak ditemukan.');
                $pembangunan = Dana::query()->where('kode', 'pembangunan')->first()
                    ?? throw new RuntimeException('Dana Pembangunan tidak ditemukan.');

                $infaqTransfer = Kategori::query()
                    ->where('jenis', JenisKategori::Pemasukan)
                    ->where('nama', 'Infaq Transfer')
                    ->first()
                    ?? throw new RuntimeException('Kategori Infaq Transfer tidak ditemukan.');

                $donasiPembangunan = Kategori::query()->firstOrCreate(
                    [
                        'nama' => 'Donasi Pembangunan',
                        'jenis' => JenisKategori::Pemasukan,
                    ],
                    ['aktif' => true],
                );

                $kanalInfaq = KanalDonasi::create([
                    'nama' => 'Infaq Masjid (contoh)',
                    'dana_id' => $operasional->id,
                    'rekening_id' => $bsi->id,
                    'kategori_id' => $infaqTransfer->id,
                    'bank' => 'BSI',
                    'nomor_rekening' => '0000000000',
                    'atas_nama' => 'Masjid Bukit Palma (contoh)',
                    'qris' => null,
                    'urutan' => 1,
                    'aktif' => true,
                ]);

                $kanalPembangunan = KanalDonasi::create([
                    'nama' => 'Pembangunan (contoh)',
                    'dana_id' => $pembangunan->id,
                    'rekening_id' => $bsi->id,
                    'kategori_id' => $donasiPembangunan->id,
                    'bank' => 'BSI',
                    'nomor_rekening' => '1111111111',
                    'atas_nama' => 'Masjid Bukit Palma (contoh)',
                    'qris' => null,
                    'urutan' => 2,
                    'aktif' => true,
                ]);

                $mulaiKampanye = now()->toImmutable()->startOfMonth()->subMonth()->format('Y-m-d');

                Kampanye::create([
                    'judul' => 'Atap dan Menara (contoh)',
                    'keterangan' => 'Renovasi atap dan pembangunan menara Masjid Bukit Palma (contoh).',
                    'dana_id' => $pembangunan->id,
                    'target' => 450_000_000,
                    'terkumpul_awal' => 120_000_000,
                    'mulai' => $mulaiKampanye,
                    'selesai' => null,
                    'gambar' => null,
                    'urutan' => 1,
                    'aktif' => true,
                ]);

                $this->isiJamaahTanpaAkun($dataJamaah);

                $jamaah1 = $this->siapkanUserJamaah($dataJamaah, [
                    'email' => 'jamaah1.contoh@example.com',
                    'nama' => 'Akun Jamaah Contoh 1',
                    'no_wa' => '080000000003',
                    'jenis_kelamin' => JenisKelamin::LakiLaki,
                    'di_bukit_palma' => true,
                    'blok' => 'X-02',
                ]);

                $jamaah2 = $this->siapkanUserJamaah($dataJamaah, [
                    'email' => 'jamaah2.contoh@example.com',
                    'nama' => 'Akun Jamaah Contoh 2',
                    'no_wa' => '080000000004',
                    'jenis_kelamin' => JenisKelamin::Perempuan,
                    'di_bukit_palma' => false,
                    'alamat' => 'Jl. Contoh No. 2, Surabaya',
                ]);

                $this->isiKonfirmasiContoh(
                    $donasi,
                    $bendahara,
                    $jamaah1,
                    $jamaah2,
                    $kanalInfaq,
                    $kanalPembangunan,
                    $donasiPembangunan,
                    $berkasTersimpan,
                );
            });
        } catch (Throwable $e) {
            if ($berkasTersimpan !== []) {
                Storage::disk('local')->delete($berkasTersimpan);
            }

            throw $e;
        }

        $this->command?->info('Data contoh donasi dan jamaah berhasil diisi.');
    }

    private function isiJamaahTanpaAkun(DataJamaah $dataJamaah): void
    {
        $waSama = $dataJamaah->normalisasiWa('080000000001');
        $waLain = $dataJamaah->normalisasiWa('080000000002');

        foreach ([
            [
                'nama' => 'Jamaah Contoh Satu',
                'no_wa' => $waSama,
                'jenis_kelamin' => JenisKelamin::LakiLaki,
                'di_bukit_palma' => true,
                'blok' => 'X-01',
                'alamat' => null,
                'catatan' => 'Data contoh jamaah tanpa akun.',
            ],
            [
                'nama' => 'Jamaah Contoh Dua',
                'no_wa' => $waSama,
                'jenis_kelamin' => JenisKelamin::LakiLaki,
                'di_bukit_palma' => true,
                'blok' => 'X-01',
                'alamat' => null,
                'catatan' => 'Data contoh dengan nomor WA sama untuk uji Gabungkan.',
            ],
            [
                'nama' => 'Jamaah Contoh Tiga',
                'no_wa' => $waLain,
                'jenis_kelamin' => JenisKelamin::Perempuan,
                'di_bukit_palma' => false,
                'blok' => null,
                'alamat' => 'Jl. Contoh No. 1, Surabaya',
                'catatan' => 'Data contoh jamaah di luar Bukit Palma.',
            ],
        ] as $atribut) {
            Jamaah::create($atribut);
        }
    }

    /**
     * @param  array{email: string, nama: string, no_wa: string, jenis_kelamin: JenisKelamin, di_bukit_palma: bool, blok?: string, alamat?: string}  $data
     */
    private function siapkanUserJamaah(DataJamaah $dataJamaah, array $data): User
    {
        $user = User::query()->firstOrCreate(
            ['email' => $data['email']],
            [
                'name' => $data['nama'],
                'roles' => [],
            ],
        );

        $dataJamaah->simpanDataDiri($user, $data);

        return $user;
    }

    /**
     * @param  list<string>  $berkasTersimpan
     */
    private function isiKonfirmasiContoh(
        Donasi $donasi,
        User $bendahara,
        User $jamaah1,
        User $jamaah2,
        KanalDonasi $kanalInfaq,
        KanalDonasi $kanalPembangunan,
        Kategori $donasiPembangunan,
        array &$berkasTersimpan,
    ): void {
        $hariIni = now()->toImmutable();
        $tanggalHariIni = $hariIni->format('Y-m-d');
        $tanggalKemarin = ($hariIni->day > 1 ? $hariIni->subDay() : $hariIni)->format('Y-m-d');

        $donasi->kirim([
            'kanal_donasi_id' => $kanalInfaq->id,
            'nominal' => 150_000,
            'tanggal_transfer' => $tanggalHariIni,
            'bukti' => $this->simpanBuktiContoh($berkasTersimpan),
            'catatan' => 'Infaq operasional masjid (contoh).',
        ], $jamaah1);

        $donasi->kirim([
            'kanal_donasi_id' => $kanalPembangunan->id,
            'nominal' => 500_000,
            'tanggal_transfer' => $tanggalHariIni,
            'bukti' => $this->simpanBuktiContoh($berkasTersimpan),
            'catatan' => 'Untuk atap dan menara (contoh).',
        ], $jamaah2);

        $konfirmasiDiterima = $donasi->kirim([
            'kanal_donasi_id' => $kanalPembangunan->id,
            'nominal' => 1_000_000,
            'tanggal_transfer' => $tanggalKemarin,
            'bukti' => $this->simpanBuktiContoh($berkasTersimpan),
            'catatan' => 'Transfer pembangunan (contoh).',
        ], $jamaah1);

        $donasi->terima($konfirmasiDiterima, [
            'tanggal' => $tanggalHariIni,
            'nominal' => 1_000_000,
            'kategori_id' => $donasiPembangunan->id,
        ], $bendahara);

        $konfirmasiDitolak = $donasi->kirim([
            'kanal_donasi_id' => $kanalInfaq->id,
            'nominal' => 250_000,
            'tanggal_transfer' => $tanggalKemarin,
            'bukti' => $this->simpanBuktiContoh($berkasTersimpan),
            'catatan' => 'Konfirmasi contoh yang ditolak.',
        ], $jamaah2);

        $donasi->tolak($konfirmasiDitolak, 'Bukti transfer tidak terbaca (contoh).', $bendahara);
    }

    /**
     * @param  list<string>  $berkasTersimpan
     */
    private function simpanBuktiContoh(array &$berkasTersimpan): string
    {
        $isiPng = base64_decode(self::PNG_1X1_BASE64, true);
        if ($isiPng === false) {
            throw new RuntimeException('Gagal menyiapkan gambar PNG contoh.');
        }

        $path = 'bukti-donasi/'.Str::random(40).'.png';
        if (! Storage::disk('local')->put($path, $isiPng)) {
            throw new RuntimeException("Gagal menyimpan berkas bukti {$path}.");
        }

        $berkasTersimpan[] = $path;

        return $path;
    }
}

<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisKelamin;
use App\Enums\JenisRekening;
use App\Enums\PeriodeDonatur;
use App\Enums\StatusSedekahQris;
use App\Models\Dana;
use App\Models\Jamaah;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\SedekahQris;
use App\Models\Setting;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Qris\DaftarDonatur;
use App\Support\Qris\GerbangQris;
use App\Support\Qris\SedekahQrisLayanan;
use Carbon\Carbon;
use Database\Seeders\SedekahQrisContohSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SedekahQrisContohSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_membuat_jamaah_dan_sedekah_contoh(): void
    {
        Carbon::setTestNow('2026-11-20 10:00:00');
        [$rekening, $kategori] = $this->siapkanQris();

        $danaNonaktif = Dana::create([
            'nama' => 'Dana Nonaktif Contoh',
            'aktif' => false,
        ]);

        $this->artisan('db:seed', ['--class' => SedekahQrisContohSeeder::class])
            ->assertExitCode(0);

        $dataJamaahDiharapkan = [
            1 => ['nama' => 'Ahmad Fauzi', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'no_wa' => '6280000000101', 'alamat' => 'Bukit Palma Blok S1'],
            2 => ['nama' => 'Siti Rahmawati', 'jenis_kelamin' => JenisKelamin::Perempuan, 'no_wa' => '6280000000102', 'alamat' => 'Bukit Palma Blok S2'],
            3 => ['nama' => 'Budi Santoso', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'no_wa' => '6280000000103', 'alamat' => 'Bukit Palma Blok S3'],
            4 => ['nama' => 'Ratna Sari', 'jenis_kelamin' => JenisKelamin::Perempuan, 'no_wa' => '6280000000104', 'alamat' => 'Bukit Palma Blok S4'],
            5 => ['nama' => 'Rizky Pratama', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'no_wa' => '6280000000105', 'alamat' => 'Bukit Palma Blok S5'],
            6 => ['nama' => 'Nur Aini', 'jenis_kelamin' => JenisKelamin::Perempuan, 'no_wa' => '6280000000106', 'alamat' => 'Bukit Palma Blok S6'],
            7 => ['nama' => 'Hendra Wijaya', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'no_wa' => '6280000000107', 'alamat' => 'Bukit Palma Blok S7'],
            8 => ['nama' => 'Fitri Handayani', 'jenis_kelamin' => JenisKelamin::Perempuan, 'no_wa' => '6280000000108', 'alamat' => 'Bukit Palma Blok S8'],
            9 => ['nama' => 'Agus Setiawan', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'no_wa' => '6280000000109', 'alamat' => 'Bukit Palma Blok S9'],
            10 => ['nama' => 'Lina Marlina', 'jenis_kelamin' => JenisKelamin::Perempuan, 'no_wa' => '6280000000110', 'alamat' => 'Bukit Palma Blok S10'],
        ];

        $users = collect(range(1, 10))->mapWithKeys(function (int $nomor) use ($dataJamaahDiharapkan): array {
            $user = User::query()->where('email', "sedekah{$nomor}.contoh@example.com")->first();
            $this->assertNotNull($user, "User sedekah{$nomor}.contoh@example.com harus dibuat.");
            $this->assertTrue($user->roles === null || $user->roles->isEmpty());
            $this->assertFalse($user->isPengurus());

            $jamaah = $user->jamaah;
            $this->assertNotNull($jamaah, "Jamaah untuk sedekah{$nomor}.contoh@example.com harus dibuat.");
            $this->assertTrue($user->dataDiriLengkap());
            $this->assertTrue($jamaah->dataDiriLengkap());
            $this->assertSame($dataJamaahDiharapkan[$nomor]['nama'], $jamaah->nama);
            $this->assertSame($dataJamaahDiharapkan[$nomor]['jenis_kelamin'], $jamaah->jenis_kelamin);
            $this->assertSame($dataJamaahDiharapkan[$nomor]['no_wa'], $jamaah->no_wa);
            $this->assertSame($dataJamaahDiharapkan[$nomor]['alamat'], $jamaah->alamat);

            return [$nomor => $user];
        });

        $semuaSedekah = SedekahQris::query()->with('transaksi')->get();
        $this->assertNotEmpty($semuaSedekah);

        $gerbang = app(GerbangQris::class);
        $danaIdsDipakai = [];

        foreach ($semuaSedekah as $sedekah) {
            $this->assertSame(StatusSedekahQris::Lunas, $sedekah->status);
            $this->assertSame('simulasi', $sedekah->sumber_lunas);
            $this->assertStringStartsWith('SQ-', $sedekah->referensi);
            $this->assertGreaterThan(3, strlen($sedekah->referensi));
            $this->assertSame($gerbang->buatQr($sedekah), $sedekah->qr_content);
            $this->assertNotNull($sedekah->created_at);
            $this->assertNotNull($sedekah->kedaluwarsa_at);
            $this->assertTrue($sedekah->kedaluwarsa_at->equalTo($sedekah->created_at->addMinutes(15)));

            $lunasWib = $sedekah->lunas_at?->setTimezone('Asia/Jakarta');
            $this->assertNotNull($lunasWib);
            $this->assertSame('2026-11', $lunasWib->format('Y-m'));
            $this->assertLessThanOrEqual(20, $lunasWib->day);
            $this->assertGreaterThanOrEqual('07:00', $lunasWib->format('H:i'));
            $this->assertLessThanOrEqual('21:00', $lunasWib->format('H:i'));

            $transaksi = $sedekah->transaksi;
            $this->assertNotNull($transaksi);
            $this->assertSame($lunasWib->format('Y-m-d'), $transaksi->tanggal->format('Y-m-d'));
            $this->assertSame($sedekah->nominal, $transaksi->nominal);
            $this->assertSame($sedekah->dana_id, $transaksi->dana_id);
            $this->assertSame($rekening->id, $transaksi->rekening_id);
            $this->assertSame($kategori->id, $transaksi->kategori_id);
            $this->assertSame($sedekah->user_id, $transaksi->dibuat_oleh);

            $danaIdsDipakai[] = $sedekah->dana_id;
        }

        $danaNonZakatIds = Dana::query()
            ->where('aktif', true)
            ->get()
            ->reject(fn (Dana $dana): bool => $dana->isZakat())
            ->pluck('id')
            ->all();

        $this->assertSame([], array_diff(array_unique($danaIdsDipakai), $danaNonZakatIds));
        $this->assertNotContains($danaNonaktif->id, $danaIdsDipakai);
        $this->assertGreaterThan(1, count(array_unique($danaIdsDipakai)));

        $sedekahJamaah3 = SedekahQris::query()->where('user_id', $users[3]->id)->get();
        $this->assertSame(1, $sedekahJamaah3->where('sembunyikan_nama', true)->count());
        $this->assertGreaterThan(0, $sedekahJamaah3->where('sembunyikan_nama', false)->count());

        foreach ([9, 10] as $nomorRahasia) {
            $sedekahRahasia = SedekahQris::query()->where('user_id', $users[$nomorRahasia]->id)->get();
            $this->assertNotEmpty($sedekahRahasia);
            $this->assertTrue($sedekahRahasia->every(fn (SedekahQris $s): bool => $s->sembunyikan_nama));
        }

        $kini = now('Asia/Jakarta')->toImmutable();
        $palingRutin = DaftarDonatur::palingRutin(PeriodeDonatur::Bulan, $kini);
        $terbesar = DaftarDonatur::terbesar(PeriodeDonatur::Bulan, $kini);

        $this->assertCount(8, $palingRutin);
        $this->assertCount(8, $terbesar);
        $this->assertCount(8, $palingRutin->pluck('nama')->unique());
        $this->assertCount(8, $terbesar->pluck('nama')->unique());

        $namaPalingRutin = $palingRutin->pluck('nama')->all();
        $namaTerbesar = $terbesar->pluck('nama')->all();

        for ($n = 1; $n <= 8; $n++) {
            $this->assertContains($users[$n]->name, $namaPalingRutin);
            $this->assertContains($users[$n]->name, $namaTerbesar);
        }

        foreach ([9, 10] as $nomorRahasia) {
            $this->assertNotContains($users[$nomorRahasia]->name, $namaPalingRutin);
            $this->assertNotContains($users[$nomorRahasia]->name, $namaTerbesar);
        }

        $this->assertSame($users[1]->name, $palingRutin->first()['nama']);
        $this->assertSame($users[7]->name, $terbesar->first()['nama']);
        $this->assertSame(
            980_000,
            (int) SedekahQris::query()
                ->where('user_id', $users[7]->id)
                ->where('sembunyikan_nama', false)
                ->sum('nominal'),
        );
        $this->assertNotSame($namaPalingRutin, $namaTerbesar);
        $hambaAllah = DaftarDonatur::hambaAllah(PeriodeDonatur::Bulan, $kini);
        $this->assertGreaterThan(0, $hambaAllah['jumlah']);

        $this->get(route('donatur', ['tab' => 'terbesar']))
            ->assertOk()
            ->assertSee($users[1]->name)
            ->assertSee($users[7]->name)
            ->assertDontSee($users[9]->name)
            ->assertDontSee($users[10]->name)
            ->assertSee("Hamba Allah<small>{$hambaAllah['jumlah']} sedekah</small>", false);
    }

    public function test_aman_pada_tanggal_satu(): void
    {
        Carbon::setTestNow('2026-11-01 10:00:00');
        $this->siapkanQris();

        $this->artisan('db:seed', ['--class' => SedekahQrisContohSeeder::class])
            ->assertExitCode(0);

        $semuaSedekah = SedekahQris::query()->with('transaksi')->get();
        $this->assertNotEmpty($semuaSedekah);

        foreach ($semuaSedekah as $sedekah) {
            $this->assertSame('2026-11-01', $sedekah->lunas_at?->setTimezone('Asia/Jakarta')->format('Y-m-d'));
            $this->assertSame('2026-11-01', $sedekah->transaksi?->tanggal->format('Y-m-d'));
        }

        $kini = now('Asia/Jakarta')->toImmutable();
        $this->assertGreaterThan(0, DaftarDonatur::hambaAllah(PeriodeDonatur::Bulan, $kini)['jumlah']);

        $namaPalingRutin = DaftarDonatur::palingRutin(PeriodeDonatur::Bulan, $kini)->pluck('nama')->all();
        $namaTerbesar = DaftarDonatur::terbesar(PeriodeDonatur::Bulan, $kini)->pluck('nama')->all();

        $this->assertNotEmpty($namaPalingRutin);
        $this->assertNotEmpty($namaTerbesar);

        foreach ([9, 10] as $nomorRahasia) {
            $userRahasia = User::query()->where('email', "sedekah{$nomorRahasia}.contoh@example.com")->firstOrFail();
            $this->assertNotContains($userRahasia->name, $namaPalingRutin);
            $this->assertNotContains($userRahasia->name, $namaTerbesar);
        }

        $jamaah3 = User::query()->where('email', 'sedekah3.contoh@example.com')->firstOrFail();
        $this->assertContains($jamaah3->name, $namaPalingRutin);
        $this->assertContains($jamaah3->name, $namaTerbesar);
    }

    public function test_dijalankan_dua_kali_tidak_menggandakan(): void
    {
        Carbon::setTestNow('2026-11-20 10:00:00');
        $this->siapkanQris();

        $this->artisan('db:seed', ['--class' => SedekahQrisContohSeeder::class])
            ->assertExitCode(0);

        $jumlahUserContoh = User::query()->where('email', 'like', 'sedekah%.contoh@example.com')->count();
        $jumlahSedekah = SedekahQris::query()->count();
        $jumlahTransaksi = Transaksi::query()->count();

        $this->assertSame(10, $jumlahUserContoh);

        $this->artisan('db:seed', ['--class' => SedekahQrisContohSeeder::class])
            ->expectsOutputToContain('sudah ada')
            ->assertExitCode(0);

        $this->assertSame(10, User::query()->where('email', 'like', 'sedekah%.contoh@example.com')->count());
        $this->assertSame($jumlahSedekah, SedekahQris::query()->count());
        $this->assertSame($jumlahTransaksi, Transaksi::query()->count());
    }

    public function test_tetap_berjalan_bila_sudah_ada_sedekah_pemilik(): void
    {
        Carbon::setTestNow('2026-11-20 10:00:00');
        $this->siapkanQris();

        $pemilik = User::factory()->create(['email' => 'pemilik@example.com']);
        $operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $layanan = app(SedekahQrisLayanan::class);
        $sedekahPemilik = $layanan->buat($pemilik, $operasional->id, 100_000, false);
        $layanan->lunasi($sedekahPemilik, 'simulasi');

        $this->artisan('db:seed', ['--class' => SedekahQrisContohSeeder::class])
            ->assertExitCode(0);

        $this->assertSame(10, User::query()->where('email', 'like', 'sedekah%.contoh@example.com')->count());
        $this->assertGreaterThan(1, SedekahQris::query()->count());
    }

    public function test_dilewati_bila_qris_belum_disiapkan(): void
    {
        Carbon::setTestNow('2026-11-20 10:00:00');

        $this->artisan('db:seed', ['--class' => SedekahQrisContohSeeder::class])
            ->expectsOutputToContain('QRIS belum disiapkan')
            ->assertExitCode(0);

        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, SedekahQris::query()->count());
        $this->assertSame(0, Transaksi::query()->count());

        config(['qris.gerbang' => 'statis']);
        $this->siapkanQris();

        $this->artisan('db:seed', ['--class' => SedekahQrisContohSeeder::class])
            ->expectsOutputToContain('QRIS belum disiapkan')
            ->assertExitCode(0);

        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, SedekahQris::query()->count());
        $this->assertSame(0, Transaksi::query()->count());
    }

    public function test_melengkapi_jamaah_untuk_akun_contoh_lama_tanpa_menambah_sedekah(): void
    {
        Carbon::setTestNow('2026-11-20 10:00:00');
        $this->siapkanQris();

        $daftarNama = [
            1 => 'Ahmad Fauzi',
            2 => 'Siti Rahmawati',
            3 => 'Budi Santoso',
            4 => 'Ratna Sari',
            5 => 'Rizky Pratama',
            6 => 'Nur Aini',
            7 => 'Hendra Wijaya',
            8 => 'Fitri Handayani',
            9 => 'Agus Setiawan',
            10 => 'Lina Marlina',
        ];

        $users = [];
        foreach ($daftarNama as $nomor => $nama) {
            $users[$nomor] = User::factory()->tanpaDataDiri()->create([
                'name' => $nama,
                'email' => "sedekah{$nomor}.contoh@example.com",
            ]);
        }

        $operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $layanan = app(SedekahQrisLayanan::class);
        $sedekahLama = $layanan->buat($users[1], $operasional->id, 25_000, false);
        $layanan->lunasi($sedekahLama, 'simulasi');

        $this->assertSame(0, Jamaah::query()->count());
        $this->assertSame(1, SedekahQris::query()->count());
        $this->assertSame(1, Transaksi::query()->count());

        $this->artisan('db:seed', ['--class' => SedekahQrisContohSeeder::class])
            ->assertExitCode(0);

        $this->assertSame(10, Jamaah::query()->count());
        $this->assertSame(1, SedekahQris::query()->count());
        $this->assertSame(1, Transaksi::query()->count());

        foreach ($daftarNama as $nomor => $nama) {
            $user = $users[$nomor]->fresh();
            $this->assertNotNull($user->jamaah);
            $this->assertTrue($user->dataDiriLengkap());
            $this->assertSame($nama, $user->jamaah->nama);
        }

        $this->artisan('db:seed', ['--class' => SedekahQrisContohSeeder::class])
            ->assertExitCode(0);

        $this->assertSame(10, Jamaah::query()->count());
        $this->assertSame(1, SedekahQris::query()->count());
    }

    /**
     * @return array{0: Rekening, 1: Kategori}
     */
    private function siapkanQris(): array
    {
        $rekening = Rekening::create([
            'nama' => 'BSI QRIS Contoh',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001112223',
            'aktif' => true,
        ]);

        $kategori = $this->kategori('Pemasukan Umum', JenisKategori::Pemasukan);

        Setting::put('qris.rekening_id', $rekening->id);
        Setting::put('qris.kategori_id', $kategori->id);

        return [$rekening, $kategori];
    }
}

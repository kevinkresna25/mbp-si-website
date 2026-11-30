<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\StatusKonfirmasi;
use App\Enums\Wilayah;
use App\Filament\Pages\Dasbor\TransferManual;
use App\Models\Dana;
use App\Models\Jamaah;
use App\Models\Kampanye;
use App\Models\KanalDonasi;
use App\Models\Kategori;
use App\Models\KonfirmasiDonasi;
use App\Models\Rekening;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DonasiContohSeeder;
use Database\Seeders\KeuanganContohSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DonasiContohSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_seeder_mengisi_contoh(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2026-11-24 10:00:00');

        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])
            ->assertExitCode(0);

        $this->artisan('db:seed', ['--class' => DonasiContohSeeder::class])
            ->assertExitCode(0);

        $operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $bsi = Rekening::query()->where('nama', 'BSI (contoh)')->firstOrFail();
        $donasiPembangunan = Kategori::query()
            ->where('jenis', JenisKategori::Pemasukan)
            ->where('nama', 'Donasi Pembangunan')
            ->first();

        $this->assertNotNull($donasiPembangunan);
        $this->assertTrue($donasiPembangunan->aktif);
        $this->assertSame('BSI', $bsi->bank);
        $this->assertSame('0000000000', $bsi->nomor);
        $this->assertSame('Masjid Bukit Palma (contoh)', $bsi->atas_nama);

        $this->assertSame(2, KanalDonasi::query()->count());

        $kanalInfaq = KanalDonasi::query()->where('nama', 'Infaq Masjid (contoh)')->first();
        $this->assertNotNull($kanalInfaq);
        $this->assertSame($operasional->id, $kanalInfaq->dana_id);
        $this->assertSame($bsi->id, $kanalInfaq->rekening_id);
        $this->assertNull($kanalInfaq->qris);
        $this->assertTrue($kanalInfaq->aktif);

        $kanalPembangunan = KanalDonasi::query()->where('nama', 'Pembangunan (contoh)')->first();
        $this->assertNotNull($kanalPembangunan);
        $this->assertSame($pembangunan->id, $kanalPembangunan->dana_id);
        $this->assertSame($bsi->id, $kanalPembangunan->rekening_id);
        $this->assertTrue($kanalPembangunan->aktif);

        $this->assertSame(1, Kampanye::query()->count());

        $kampanye = Kampanye::query()->where('judul', 'Atap dan Menara (contoh)')->first();
        $this->assertNotNull($kampanye);
        $this->assertSame($pembangunan->id, $kampanye->dana_id);
        $this->assertSame(450_000_000, $kampanye->target);
        $this->assertSame(120_000_000, $kampanye->terkumpul_awal);
        $this->assertSame('2026-10-01', $kampanye->mulai->format('Y-m-d'));
        $this->assertNull($kampanye->selesai);
        $this->assertTrue($kampanye->aktif);

        $jamaahTanpaAkun = Jamaah::query()->whereNull('user_id')->get();
        $this->assertCount(3, $jamaahTanpaAkun);
        $this->assertSame(2, Jamaah::mungkinSama()->whereNull('user_id')->count());

        $user1 = User::query()->where('email', 'jamaah1.contoh@example.com')->first();
        $user2 = User::query()->where('email', 'jamaah2.contoh@example.com')->first();
        $this->assertNotNull($user1);
        $this->assertNotNull($user2);
        $this->assertNotNull($user1->jamaah);
        $this->assertNotNull($user2->jamaah);
        $this->assertTrue($user1->jamaah->dataDiriLengkap());
        $this->assertTrue($user2->jamaah->dataDiriLengkap());

        $wilayahTerisi = Jamaah::query()
            ->get()
            ->pluck('wilayah')
            ->map(fn (Wilayah $wilayah): string => $wilayah->value)
            ->unique()
            ->values()
            ->all();
        sort($wilayahTerisi);
        $this->assertSame(['dalam_perum', 'luar_perum', 'perlu_dicek'], $wilayahTerisi);

        $bendahara = User::query()->where('email', 'bendahara.contoh@example.com')->firstOrFail();

        $semuaKonfirmasi = KonfirmasiDonasi::query()->get();
        $this->assertCount(4, $semuaKonfirmasi);
        $this->assertCount(2, $semuaKonfirmasi->where('status', StatusKonfirmasi::Menunggu));
        $this->assertCount(1, $semuaKonfirmasi->where('status', StatusKonfirmasi::Diterima));
        $this->assertCount(1, $semuaKonfirmasi->where('status', StatusKonfirmasi::Ditolak));

        $diterima = $semuaKonfirmasi->firstWhere('status', StatusKonfirmasi::Diterima);
        $this->assertNotNull($diterima);
        $this->assertNotNull($diterima->transaksi_id);
        $this->assertSame($bendahara->id, $diterima->diverifikasi_oleh);

        $ditolak = $semuaKonfirmasi->firstWhere('status', StatusKonfirmasi::Ditolak);
        $this->assertNotNull($ditolak);
        $this->assertNotEmpty($ditolak->alasan_tolak);
        $this->assertSame($bendahara->id, $ditolak->diverifikasi_oleh);

        foreach ($semuaKonfirmasi as $konfirmasi) {
            $this->assertMatchesRegularExpression('/^bukti-donasi\/[A-Za-z0-9]{1,100}\.png$/', $konfirmasi->bukti);
            Storage::disk('local')->assertExists($konfirmasi->bukti);
            $bytes = Storage::disk('local')->get($konfirmasi->bukti);
            $this->assertIsString($bytes);
            $ukuran = getimagesizefromstring($bytes);
            $this->assertIsArray($ukuran);
            $this->assertSame(1, $ukuran[0]);
            $this->assertSame(1, $ukuran[1]);
            $this->assertSame('image/png', $ukuran['mime']);
        }

        $this->get('/donate')
            ->assertOk()
            ->assertSee('Atap dan Menara (contoh)')
            ->assertDontSee('Infaq Masjid (contoh)')
            ->assertDontSee('Pembangunan (contoh)')
            ->assertDontSee('0000000000')
            ->assertDontSee('a.n. Masjid Bukit Palma (contoh)');

        $this->actingAs($user1)
            ->get(TransferManual::getUrl())
            ->assertOk()
            ->assertSee('Infaq Masjid (contoh)')
            ->assertSee('Pembangunan (contoh)')
            ->assertSee('BSI')
            ->assertSee('0000000000')
            ->assertSee('a.n. Masjid Bukit Palma (contoh)');
    }

    public function test_seeder_tanpa_keuangan_contoh_berhenti(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2026-11-24 10:00:00');

        $this->artisan('db:seed', ['--class' => DonasiContohSeeder::class])
            ->expectsOutputToContain('KeuanganContohSeeder')
            ->assertExitCode(0);

        $this->assertSame(0, KanalDonasi::query()->count());
        $this->assertSame(0, Kampanye::query()->count());
        $this->assertSame(0, Jamaah::query()->count());
        $this->assertSame(0, KonfirmasiDonasi::query()->count());
        $this->assertSame(0, User::query()->count());
        $this->assertFalse(Kategori::query()->where('nama', 'Donasi Pembangunan')->exists());
        $this->assertSame([], Storage::disk('local')->allFiles('bukti-donasi'));
    }

    public function test_seeder_tidak_jalan_dua_kali(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2026-11-24 10:00:00');

        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])
            ->assertExitCode(0);
        $this->artisan('db:seed', ['--class' => DonasiContohSeeder::class])
            ->assertExitCode(0);

        $jumlahKanal = KanalDonasi::query()->count();
        $jumlahKampanye = Kampanye::query()->count();
        $jumlahJamaah = Jamaah::query()->count();
        $jumlahUser = User::query()->count();
        $jumlahKonfirmasi = KonfirmasiDonasi::query()->count();
        $jumlahTransaksi = Transaksi::query()->count();
        $jumlahKategori = Kategori::query()->count();
        $jumlahBerkas = count(Storage::disk('local')->allFiles('bukti-donasi'));

        $this->artisan('db:seed', ['--class' => DonasiContohSeeder::class])
            ->expectsOutputToContain('kanal')
            ->assertExitCode(0);

        $this->assertSame($jumlahKanal, KanalDonasi::query()->count());
        $this->assertSame($jumlahKampanye, Kampanye::query()->count());
        $this->assertSame($jumlahJamaah, Jamaah::query()->count());
        $this->assertSame($jumlahUser, User::query()->count());
        $this->assertSame($jumlahKonfirmasi, KonfirmasiDonasi::query()->count());
        $this->assertSame($jumlahTransaksi, Transaksi::query()->count());
        $this->assertSame($jumlahKategori, Kategori::query()->count());
        $this->assertCount($jumlahBerkas, Storage::disk('local')->allFiles('bukti-donasi'));
    }

    public function test_seeder_menolak_bila_sudah_ada_kanal(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2026-11-24 10:00:00');

        $operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $bank = Rekening::create([
            'nama' => 'BSI Operasional',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001234567',
        ]);

        KanalDonasi::create([
            'nama' => 'Kanal Asli',
            'dana_id' => $operasional->id,
            'rekening_id' => $bank->id,
        ]);

        $this->artisan('db:seed', ['--class' => DonasiContohSeeder::class])
            ->expectsOutputToContain('kanal')
            ->assertExitCode(0);

        $this->assertSame(1, KanalDonasi::query()->count());
        $this->assertSame(0, Kampanye::query()->count());
        $this->assertSame(0, Jamaah::query()->count());
        $this->assertSame(0, KonfirmasiDonasi::query()->count());
        $this->assertSame(0, User::query()->count());
        $this->assertFalse(Kategori::query()->where('nama', 'Donasi Pembangunan')->exists());
        $this->assertSame([], Storage::disk('local')->allFiles('bukti-donasi'));
    }

    public function test_seeder_tidak_menimpa_info_bank_rekening_yang_sudah_terisi(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2026-11-24 10:00:00');

        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])
            ->assertExitCode(0);

        $bsi = Rekening::query()->where('nama', 'BSI (contoh)')->firstOrFail();
        $bsi->update([
            'bank' => 'Bank Syariah Indonesia',
            'nomor' => '7778889990',
            'atas_nama' => 'Takmir Sudah Diisi',
        ]);

        $this->artisan('db:seed', ['--class' => DonasiContohSeeder::class])
            ->assertExitCode(0);

        $bsi->refresh();
        $this->assertSame('Bank Syariah Indonesia', $bsi->bank);
        $this->assertSame('7778889990', $bsi->nomor);
        $this->assertSame('Takmir Sudah Diisi', $bsi->atas_nama);
    }

    public function test_seeder_aman_pada_awal_tahun(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2026-01-01 10:00:00');

        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])
            ->assertExitCode(0);

        $this->artisan('db:seed', ['--class' => DonasiContohSeeder::class])
            ->assertExitCode(0);

        $kampanye = Kampanye::query()->where('judul', 'Atap dan Menara (contoh)')->firstOrFail();
        $this->assertSame('2025-12-01', $kampanye->mulai->format('Y-m-d'));
        $this->assertSame(1, KonfirmasiDonasi::query()->where('status', StatusKonfirmasi::Diterima)->count());
    }
}

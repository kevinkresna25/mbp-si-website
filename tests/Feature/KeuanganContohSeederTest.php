<?php

namespace Tests\Feature;

use App\Enums\JenisRekening;
use App\Enums\JenisTransaksi;
use App\Enums\Role;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\Transaksi;
use App\Models\TutupBuku;
use App\Models\User;
use App\Support\Keuangan;
use Carbon\Carbon;
use Database\Seeders\KeuanganContohSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeuanganContohSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_seeder_mengisi_dan_menutup_dua_bulan(): void
    {
        Carbon::setTestNow('2026-11-24 10:00:00');

        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])
            ->assertExitCode(0);

        $bendahara = User::query()->where('email', 'bendahara.contoh@example.com')->first();
        $this->assertNotNull($bendahara);
        $this->assertTrue($bendahara->hasRole(Role::Bendahara));

        $bsi = Rekening::query()->where('nama', 'BSI (contoh)')->first();
        $this->assertNotNull($bsi);
        $this->assertSame(JenisRekening::Bank, $bsi->jenis);
        $this->assertNull($bsi->nomor);

        $kasTunai = Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
        $operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $zakatMal = Dana::query()->where('kode', 'zakat_mal')->firstOrFail();

        $saldoAwal = Transaksi::query()
            ->where('jenis', JenisTransaksi::SaldoAwal)
            ->get();

        $this->assertCount(4, $saldoAwal);
        foreach ($saldoAwal as $item) {
            $this->assertSame('2026-09-01', $item->tanggal->format('Y-m-d'));
            $this->assertSame($bendahara->id, $item->dibuat_oleh);
        }

        $this->assertSame(
            5_000_000,
            $saldoAwal->first(fn (Transaksi $t): bool => $t->dana_id === $operasional->id && $t->rekening_id === $kasTunai->id)?->nominal,
        );
        $this->assertSame(
            20_000_000,
            $saldoAwal->first(fn (Transaksi $t): bool => $t->dana_id === $operasional->id && $t->rekening_id === $bsi->id)?->nominal,
        );
        $this->assertSame(
            50_000_000,
            $saldoAwal->first(fn (Transaksi $t): bool => $t->dana_id === $pembangunan->id && $t->rekening_id === $bsi->id)?->nominal,
        );
        $this->assertSame(
            3_000_000,
            $saldoAwal->first(fn (Transaksi $t): bool => $t->dana_id === $zakatMal->id && $t->rekening_id === $bsi->id)?->nominal,
        );

        $biasa = Transaksi::query()
            ->where('jenis', JenisTransaksi::Biasa)
            ->get();

        $this->assertGreaterThanOrEqual(6, $biasa->count());
        $this->assertLessThanOrEqual(10, $biasa->count());
        $this->assertGreaterThanOrEqual(2, $biasa->pluck('kategori_id')->unique()->count());
        $this->assertTrue($biasa->contains(fn (Transaksi $t): bool => $t->tanggal->format('Y-m') === '2026-09'));
        $this->assertTrue($biasa->contains(fn (Transaksi $t): bool => $t->tanggal->format('Y-m') === '2026-10'));
        $this->assertTrue($biasa->every(fn (Transaksi $t): bool => in_array($t->tanggal->format('Y-m'), ['2026-09', '2026-10'], true)));

        $transfer = Transaksi::query()
            ->where('jenis', JenisTransaksi::Transfer)
            ->get();

        $this->assertCount(2, $transfer);
        $this->assertSame($transfer[0]->id, $transfer[1]->pasangan_id);
        $this->assertSame($transfer[1]->id, $transfer[0]->pasangan_id);

        $this->assertSame(2, TutupBuku::query()->count());
        $this->assertTrue(TutupBuku::query()->where('tahun', 2026)->where('bulan', 9)->exists());
        $this->assertTrue(TutupBuku::query()->where('tahun', 2026)->where('bulan', 10)->exists());

        $this->get('/keuangan')
            ->assertOk()
            ->assertSee('Oktober 2026')
            ->assertSee('September 2026')
            ->assertDontSee('Laporan keuangan belum tersedia.');
    }

    public function test_seeder_tidak_jalan_dua_kali(): void
    {
        Carbon::setTestNow('2026-11-24 10:00:00');

        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])
            ->assertExitCode(0);

        $jumlahTransaksi = Transaksi::query()->count();
        $jumlahTutupBuku = TutupBuku::query()->count();
        $jumlahRekening = Rekening::query()->count();
        $jumlahUser = User::query()->count();

        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])
            ->expectsOutputToContain('transaksi')
            ->assertExitCode(0);

        $this->assertSame($jumlahTransaksi, Transaksi::query()->count());
        $this->assertSame($jumlahTutupBuku, TutupBuku::query()->count());
        $this->assertSame($jumlahRekening, Rekening::query()->count());
        $this->assertSame($jumlahUser, User::query()->count());
    }

    public function test_seeder_menolak_bila_sudah_ada_transaksi(): void
    {
        Carbon::setTestNow('2026-11-24 10:00:00');

        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $kasTunai = Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
        $kategori = Kategori::query()->where('nama', 'Infaq Kotak Jumat')->firstOrFail();

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-10',
            'kategori_id' => $kategori->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100_000,
        ], $staf);

        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])
            ->expectsOutputToContain('transaksi')
            ->assertExitCode(0);

        $this->assertSame(1, Transaksi::query()->count());
        $this->assertSame(0, TutupBuku::query()->count());
        $this->assertFalse(User::query()->where('email', 'bendahara.contoh@example.com')->exists());
        $this->assertFalse(Rekening::query()->where('nama', 'BSI (contoh)')->exists());
    }

    public function test_seeder_aman_pada_tanggal_31_maret(): void
    {
        Carbon::setTestNow('2026-03-31 10:00:00');

        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])
            ->assertExitCode(0);

        $this->assertSame(2, TutupBuku::query()->count());
        $this->assertTrue(TutupBuku::query()->where('tahun', 2026)->where('bulan', 1)->exists());
        $this->assertTrue(TutupBuku::query()->where('tahun', 2026)->where('bulan', 2)->exists());

        $this->get('/keuangan')
            ->assertOk()
            ->assertSee('Februari 2026')
            ->assertSee('Januari 2026');
    }

    public function test_seeder_aman_pada_awal_tahun(): void
    {
        Carbon::setTestNow('2026-01-01 10:00:00');

        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])
            ->assertExitCode(0);

        $this->assertSame(2, TutupBuku::query()->count());
        $this->assertTrue(TutupBuku::query()->where('tahun', 2025)->where('bulan', 11)->exists());
        $this->assertTrue(TutupBuku::query()->where('tahun', 2025)->where('bulan', 12)->exists());

        $this->get('/keuangan')
            ->assertOk()
            ->assertSee('Desember 2025')
            ->assertSee('November 2025');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Support\JadwalSholat;
use App\Support\LaporanBulanan;
use App\Support\Rupiah;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\KeuanganContohSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::put('jadwal_sholat.koreksi', [
            'subuh' => 0,
            'terbit' => 0,
            'dzuhur' => 0,
            'ashar' => 0,
            'maghrib' => 0,
            'isya' => 0,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_menampilkan_sholat_berikutnya_dan_sisa_waktunya(): void
    {
        $hari = CarbonImmutable::parse('2026-11-23', 'Asia/Jakarta');
        $ashar = JadwalSholat::hari($hari)['ashar'];
        $sekarang = CarbonImmutable::parse('2026-11-23 '.$ashar, 'Asia/Jakarta')->subMinutes(72);
        Carbon::setTestNow($sekarang);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Sholat berikutnya');
        $response->assertSee('1 jam 12 menit lagi');
        $this->assertMatchesRegularExpression(
            '/<li\b[^>]*aria-current="time"[^>]*>.*?Ashar.*?'.preg_quote($ashar, '/').'.*?<\/li>/s',
            $response->getContent(),
        );
        $this->assertSame(1, substr_count($response->getContent(), 'aria-current="time"'));
    }

    public function test_sesudah_isya_menampilkan_subuh_besok(): void
    {
        $besok = CarbonImmutable::parse('2026-11-24', 'Asia/Jakarta');
        Carbon::setTestNow(CarbonImmutable::parse('2026-11-23 23:30', 'Asia/Jakarta'));

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Subuh besok');
        $response->assertSee(JadwalSholat::hari($besok)['subuh']);
    }

    public function test_saldo_kas_menyebut_bulan_dan_status_tutup_buku(): void
    {
        Carbon::setTestNow('2026-11-24 10:00:00');
        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])->assertExitCode(0);

        $total = array_sum(array_column(LaporanBulanan::buat(2026, 10)['dana'], 'saldo_akhir_bulan'));

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee(Rupiah::format($total));
        $response->assertSee('31 Oktober 2026');
        $response->assertSee('sudah Tutup Buku');
        $response->assertSee('href="'.route('keuangan').'"', false);
    }

    public function test_tanpa_tutup_buku_tidak_menampilkan_angka_kas(): void
    {
        Carbon::setTestNow('2026-11-24 10:00:00');

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Laporan keuangan tampil sesudah Tutup Buku pertama');
        $response->assertDontSee('sudah Tutup Buku');
    }

    public function test_halaman_mendukung_mode_terang_dan_gelap(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<meta name="color-scheme" content="light dark">', false);
        $response->assertSee('aria-controls="menu-utama"', false);
    }
}

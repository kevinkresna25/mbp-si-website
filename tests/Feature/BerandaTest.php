<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\Role;
use App\Models\Dana;
use App\Models\Kampanye;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\Setting;
use App\Models\User;
use App\Support\JadwalSholat;
use App\Support\Keuangan;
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
        $response->assertDontSee('Saldo semua Dana');
    }

    public function test_halaman_mendukung_mode_terang_dan_gelap(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<meta name="color-scheme" content="light dark">', false);
        $response->assertSee('aria-controls="menu-utama"', false);
    }

    public function test_beranda_memuat_tombol_infaq(): void
    {
        Carbon::setTestNow('2026-11-24 10:00:00');

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSeeInOrder(['Kas Masjid', 'Infaq dan Donasi', 'Infaq sekarang']);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('donasi'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Infaq sekarang\s*<\/a>/',
            $response->getContent(),
        );
    }

    public function test_beranda_menampilkan_kampanye_teratas(): void
    {
        Carbon::setTestNow('2026-11-24 10:00:00');

        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $kasTunai = Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
        $infaqTransfer = Kategori::query()
            ->where('jenis', JenisKategori::Pemasukan)
            ->where('nama', 'Infaq Transfer')
            ->firstOrFail();

        Kampanye::create([
            'judul' => 'Renovasi Tempat Wudhu',
            'dana_id' => $operasional->id,
            'target' => 100_000_000,
            'terkumpul_awal' => 20_000_000,
            'mulai' => '2026-11-01',
            'urutan' => 2,
            'aktif' => true,
        ]);

        Kampanye::create([
            'judul' => 'Atap dan Menara',
            'dana_id' => $pembangunan->id,
            'target' => 450_000_000,
            'terkumpul_awal' => 120_000_000,
            'mulai' => '2026-11-01',
            'urutan' => 1,
            'aktif' => true,
        ]);

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-15',
            'kategori_id' => $infaqTransfer->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 30_000_000,
            'keterangan' => 'Mutasi Hamba Allah',
        ], $bendahara);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSeeInOrder([
                'Kas Masjid',
                'Infaq dan Donasi',
                'Atap dan Menara',
                'Rp150.000.000',
                'terkumpul dari target',
                'Rp450.000.000',
                'Infaq sekarang',
            ])
            ->assertSee('role="progressbar"', false)
            ->assertSee('aria-valuenow="33"', false)
            ->assertSee('aria-valuetext="Rp150.000.000 terkumpul dari target Rp450.000.000"', false)
            ->assertSee('<span class="font-semibold text-neutral-900">Rp150.000.000</span> terkumpul dari target <span class="font-semibold text-neutral-900">Rp450.000.000</span>', false)
            ->assertSee('bg-emas', false)
            ->assertSee('tabular-nums', false)
            ->assertDontSee('Target tercapai')
            ->assertDontSee('Renovasi Tempat Wudhu')
            ->assertDontSee('Mutasi Hamba Allah');

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $infaqTransfer->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 330_000_000,
        ], $bendahara);

        $tercapai = $this->get('/');

        $tercapai->assertOk()
            ->assertSee('aria-valuenow="100"', false)
            ->assertSee('aria-valuetext="Rp480.000.000 terkumpul dari target Rp450.000.000"', false)
            ->assertSee('<span class="font-semibold text-neutral-900">Rp480.000.000</span> terkumpul dari target <span class="font-semibold text-neutral-900">Rp450.000.000</span> · Target tercapai', false);
    }

    public function test_beranda_tanpa_kampanye_hanya_tombol(): void
    {
        Carbon::setTestNow('2026-11-24 10:00:00');

        $pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();

        Kampanye::create([
            'judul' => 'Kampanye Tidak Aktif',
            'dana_id' => $pembangunan->id,
            'target' => 50_000_000,
            'mulai' => '2026-11-01',
            'urutan' => 1,
            'aktif' => false,
        ]);

        Kampanye::create([
            'judul' => 'Kampanye Besok',
            'dana_id' => $pembangunan->id,
            'target' => 50_000_000,
            'mulai' => '2026-11-25',
            'urutan' => 2,
            'aktif' => true,
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Infaq dan Donasi')
            ->assertSee('Infaq sekarang')
            ->assertSee('href="'.route('donasi').'"', false)
            ->assertDontSee('role="progressbar"', false)
            ->assertDontSee('Target tercapai')
            ->assertDontSee('Kampanye Tidak Aktif')
            ->assertDontSee('Kampanye Besok');
    }
}

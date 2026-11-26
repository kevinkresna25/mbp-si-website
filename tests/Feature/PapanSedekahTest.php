<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\StatusSedekahQris;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\SedekahQris;
use App\Models\Setting;
use App\Models\User;
use App\Support\Qris\PapanSedekah;
use App\Support\Qris\SedekahQrisLayanan;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PapanSedekahTest extends TestCase
{
    use RefreshDatabase;

    private Dana $operasional;

    private Dana $pembangunan;

    private Rekening $rekening;

    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-26 10:00:00');

        $this->operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $this->pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();

        $this->rekening = Rekening::create([
            'nama' => 'BSI QRIS Uji',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001112223',
            'aktif' => true,
        ]);

        $this->kategori = $this->kategori('Pemasukan Umum', JenisKategori::Pemasukan);

        Setting::put('qris.rekening_id', $this->rekening->id);
        Setting::put('qris.kategori_id', $this->kategori->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_terajin_menghitung_hari_berbeda(): void
    {
        $jamaahA = User::factory()->create(['name' => 'Jamaah Pertama']);
        $jamaahB = User::factory()->create(['name' => 'Jamaah Kedua']);
        $jamaahC = User::factory()->create(['name' => 'Jamaah Ketiga']);

        // Jamaah Pertama lunas 3 kali di 2 tanggal berbeda.
        $this->buatLunas($jamaahA, 10_000, CarbonImmutable::create(2026, 11, 10, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahA, 15_000, CarbonImmutable::create(2026, 11, 10, 20, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahA, 20_000, CarbonImmutable::create(2026, 11, 12, 8, 0, 0, 'Asia/Jakarta'));

        // Jamaah Kedua & Ketiga sama-sama 1 hari; Ketiga lebih awal sehingga menang seri.
        $this->buatLunas($jamaahB, 50_000, CarbonImmutable::create(2026, 11, 11, 10, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahC, 25_000, CarbonImmutable::create(2026, 11, 9, 7, 0, 0, 'Asia/Jakarta'));

        $peringkat = PapanSedekah::terajin(2026, 11);

        $this->assertSame([
            ['nama' => 'Jamaah Pertama', 'hari' => 2],
            ['nama' => 'Jamaah Ketiga', 'hari' => 1],
            ['nama' => 'Jamaah Kedua', 'hari' => 1],
        ], $peringkat->values()->all());

        $this->assertCount(2, PapanSedekah::terajin(2026, 11, 2));

        $this->get(route('papan-sedekah'))
            ->assertOk()
            ->assertSeeInOrder([
                'Jamaah Pertama',
                '2 hari',
                'Jamaah Ketiga',
                '1 hari',
                'Jamaah Kedua',
                '1 hari',
            ]);
    }

    public function test_terbanyak_urut_total_tanpa_nominal(): void
    {
        $jamaahA = User::factory()->create(['name' => 'Jamaah Pertama']);
        $jamaahB = User::factory()->create(['name' => 'Jamaah Kedua']);
        $jamaahC = User::factory()->create(['name' => 'Jamaah Ketiga']);

        // Jamaah Pertama total 30.000, Jamaah Kedua total 50.000.
        $this->buatLunas($jamaahA, 20_000, CarbonImmutable::create(2026, 11, 5, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahA, 10_000, CarbonImmutable::create(2026, 11, 6, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahB, 50_000, CarbonImmutable::create(2026, 11, 8, 9, 0, 0, 'Asia/Jakarta'));
        // Jamaah Ketiga juga 50.000, tetapi lebih dulu lunas daripada Jamaah Kedua.
        $this->buatLunas($jamaahC, 50_000, CarbonImmutable::create(2026, 11, 7, 9, 0, 0, 'Asia/Jakarta'));

        $peringkat = PapanSedekah::terbanyak(2026, 11);

        $this->assertSame([
            ['nama' => 'Jamaah Ketiga'],
            ['nama' => 'Jamaah Kedua'],
            ['nama' => 'Jamaah Pertama'],
        ], $peringkat->values()->all());

        $response = $this->get(route('papan-sedekah'));

        $response->assertOk()
            ->assertDontSee('30.000')
            ->assertDontSee('50.000')
            ->assertDontSee('30000')
            ->assertDontSee('50000');

        preg_match('/id="panel-terbanyak"[^>]*>(.*?)<\/div>/s', $response->getContent(), $cocokPanel);
        $this->assertNotEmpty($cocokPanel);
        $isiPanel = $cocokPanel[1];
        $posisiKetiga = strpos($isiPanel, 'Jamaah Ketiga');
        $posisiKedua = strpos($isiPanel, 'Jamaah Kedua');
        $posisiPertama = strpos($isiPanel, 'Jamaah Pertama');

        $this->assertNotFalse($posisiKetiga);
        $this->assertNotFalse($posisiKedua);
        $this->assertNotFalse($posisiPertama);
        $this->assertLessThan($posisiKedua, $posisiKetiga);
        $this->assertLessThan($posisiPertama, $posisiKedua);
    }

    public function test_disembunyikan_tidak_ikut_peringkat(): void
    {
        $jamaahA = User::factory()->create(['name' => 'Jamaah Pertama']);
        $jamaahB = User::factory()->create(['name' => 'Jamaah Kedua']);
        $jamaahRahasia = User::factory()->create(['name' => 'Jamaah Rahasia']);

        // Nama tampil: Jamaah Kedua 20.000, Jamaah Pertama 10.000.
        $this->buatLunas($jamaahA, 10_000, CarbonImmutable::create(2026, 11, 10, 9, 0, 0, 'Asia/Jakarta'), false);
        $this->buatLunas($jamaahB, 20_000, CarbonImmutable::create(2026, 11, 11, 9, 0, 0, 'Asia/Jakarta'), false);

        // Disembunyikan: tidak menambah peringkat pemiliknya dan dihitung di Hamba Allah.
        $this->buatLunas($jamaahA, 500_000, CarbonImmutable::create(2026, 11, 12, 9, 0, 0, 'Asia/Jakarta'), true);
        $this->buatLunas($jamaahRahasia, 300_000, CarbonImmutable::create(2026, 11, 13, 9, 0, 0, 'Asia/Jakarta'), true);

        $this->assertSame([
            ['nama' => 'Jamaah Pertama', 'hari' => 1],
            ['nama' => 'Jamaah Kedua', 'hari' => 1],
        ], PapanSedekah::terajin(2026, 11)->values()->all());

        $this->assertSame([
            ['nama' => 'Jamaah Kedua'],
            ['nama' => 'Jamaah Pertama'],
        ], PapanSedekah::terbanyak(2026, 11)->values()->all());

        $this->assertSame(2, PapanSedekah::hambaAllah(2026, 11));

        $this->get(route('papan-sedekah'))
            ->assertOk()
            ->assertDontSee('Jamaah Rahasia')
            ->assertSee('Hamba Allah: 2 sedekah bulan ini');
    }

    public function test_hanya_lunas_bulan_ini(): void
    {
        $jamaahBulanIni = User::factory()->create(['name' => 'Jamaah November']);
        $jamaahBulanLalu = User::factory()->create(['name' => 'Jamaah Oktober']);
        $jamaahMenunggu = User::factory()->create(['name' => 'Jamaah Menunggu']);
        $jamaahBatal = User::factory()->create(['name' => 'Jamaah Batal']);

        // Batas akhir bulan November 2026 WIB masuk.
        $this->buatLunas($jamaahBulanIni, 40_000, CarbonImmutable::create(2026, 11, 30, 23, 30, 0, 'Asia/Jakarta'));

        // Lunas bulan lalu dan bulan depan tidak masuk.
        $this->buatLunas($jamaahBulanLalu, 100_000, CarbonImmutable::create(2026, 10, 31, 23, 55, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahBulanLalu, 100_000, CarbonImmutable::create(2026, 12, 1, 0, 10, 0, 'Asia/Jakarta')->setTimezone('UTC'), true);

        // Status menunggu dan dibatalkan di bulan ini tidak masuk.
        SedekahQris::create([
            'referensi' => 'SQ-01MNG001',
            'user_id' => $jamaahMenunggu->id,
            'dana_id' => $this->operasional->id,
            'nominal' => 250_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Menunggu,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => CarbonImmutable::create(2026, 11, 26, 10, 15, 0, 'Asia/Jakarta'),
        ]);

        SedekahQris::create([
            'referensi' => 'SQ-01BTL001',
            'user_id' => $jamaahBatal->id,
            'dana_id' => $this->operasional->id,
            'nominal' => 250_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Dibatalkan,
            'sembunyikan_nama' => true,
            'kedaluwarsa_at' => CarbonImmutable::create(2026, 11, 26, 10, 15, 0, 'Asia/Jakarta'),
        ]);

        $this->assertSame([
            ['nama' => 'Jamaah November', 'hari' => 1],
        ], PapanSedekah::terajin(2026, 11)->values()->all());

        $this->assertSame([
            ['nama' => 'Jamaah November'],
        ], PapanSedekah::terbanyak(2026, 11)->values()->all());

        $this->assertSame(0, PapanSedekah::hambaAllah(2026, 11));
    }

    public function test_halaman_papan_publik(): void
    {
        $response = $this->get(route('papan-sedekah'));

        $response->assertOk()
            ->assertSee('<title>Papan Sedekah — Masjid Bukit Palma</title>', false)
            ->assertSee('Papan Sedekah')
            ->assertSee('Terajin')
            ->assertSee('Terbanyak')
            ->assertSee('November 2026')
            ->assertSee('Belum ada sedekah QRIS bulan ini.')
            ->assertSee('Hanya Sedekah QRIS di website yang dihitung.')
            ->assertSee('x-data', false)
            ->assertSee('role="tablist"', false);

        // Tautan dari halaman Donasi ke Papan Sedekah tersedia.
        $this->get(route('donasi'))
            ->assertOk()
            ->assertSee('Lihat Papan Sedekah')
            ->assertSee('href="'.route('papan-sedekah').'"', false);

        // Tautan dari halaman bayar QRIS yang sudah lunas memakai route bernama papan-sedekah.
        $jamaah = User::factory()->create();
        $sedekah = app(SedekahQrisLayanan::class)->buat($jamaah, $this->operasional->id, 25_000, false);
        app(SedekahQrisLayanan::class)->lunasi($sedekah, 'bsi');

        $this->actingAs($jamaah)
            ->get(route('sedekah.qris', $sedekah))
            ->assertOk()
            ->assertSee('Lihat Papan Sedekah')
            ->assertSee('href="'.route('papan-sedekah').'"', false);
    }

    public function test_penjelasan_tab(): void
    {
        $kosong = $this->get(route('papan-sedekah'));

        $kosong->assertOk();

        preg_match('/id="panel-terajin"[^>]*>(.*?)<\/div>/s', $kosong->getContent(), $cocokTerajin);
        preg_match('/id="panel-terbanyak"[^>]*>(.*?)<\/div>/s', $kosong->getContent(), $cocokTerbanyak);

        $this->assertNotEmpty($cocokTerajin);
        $this->assertNotEmpty($cocokTerbanyak);
        $this->assertStringContainsString('Diurutkan dari jumlah hari bersedekah bulan ini.', $cocokTerajin[1]);
        $this->assertStringNotContainsString('Diurutkan dari total sedekah bulan ini. Nominal tidak ditampilkan.', $cocokTerajin[1]);
        $this->assertStringContainsString('Diurutkan dari total sedekah bulan ini. Nominal tidak ditampilkan.', $cocokTerbanyak[1]);
        $this->assertStringNotContainsString('Diurutkan dari jumlah hari bersedekah bulan ini.', $cocokTerbanyak[1]);

        $jamaah = User::factory()->create(['name' => 'Jamaah Penjelasan']);
        $this->buatLunas($jamaah, 25_000, CarbonImmutable::create(2026, 11, 10, 9, 0, 0, 'Asia/Jakarta'));

        $terisi = $this->get(route('papan-sedekah'));

        $terisi->assertOk();

        preg_match('/id="panel-terajin"[^>]*>(.*?)<\/div>/s', $terisi->getContent(), $panelTerajinTerisi);
        preg_match('/id="panel-terbanyak"[^>]*>(.*?)<\/div>/s', $terisi->getContent(), $panelTerbanyakTerisi);

        $this->assertNotEmpty($panelTerajinTerisi);
        $this->assertNotEmpty($panelTerbanyakTerisi);

        $posisiPenjelasanTerajin = strpos($panelTerajinTerisi[1], 'Diurutkan dari jumlah hari bersedekah bulan ini.');
        $posisiNamaTerajin = strpos($panelTerajinTerisi[1], 'Jamaah Penjelasan');
        $this->assertNotFalse($posisiPenjelasanTerajin);
        $this->assertNotFalse($posisiNamaTerajin);
        $this->assertLessThan($posisiNamaTerajin, $posisiPenjelasanTerajin);

        $posisiPenjelasanTerbanyak = strpos($panelTerbanyakTerisi[1], 'Diurutkan dari total sedekah bulan ini. Nominal tidak ditampilkan.');
        $posisiNamaTerbanyak = strpos($panelTerbanyakTerisi[1], 'Jamaah Penjelasan');
        $this->assertNotFalse($posisiPenjelasanTerbanyak);
        $this->assertNotFalse($posisiNamaTerbanyak);
        $this->assertLessThan($posisiNamaTerbanyak, $posisiPenjelasanTerbanyak);
    }

    public function test_setelan_akun_sembunyikan_nama(): void
    {
        $user = User::factory()->create(['sembunyikan_nama' => false]);

        $this->actingAs($user)
            ->get(route('akun'))
            ->assertOk()
            ->assertSee('Selalu sembunyikan nama saya di Papan Sedekah');

        Livewire::actingAs($user)
            ->test('pages::akun')
            ->assertSet('sembunyikan_nama', false)
            ->set('sembunyikan_nama', true)
            ->assertHasNoErrors();

        $this->assertTrue($user->fresh()->sembunyikan_nama);

        Livewire::actingAs($user->fresh())
            ->test('pages::donasi')
            ->assertSet('sembunyikan_nama', true);

        Livewire::actingAs($user->fresh())
            ->test('pages::akun')
            ->assertSet('sembunyikan_nama', true)
            ->set('sembunyikan_nama', false)
            ->assertHasNoErrors();

        $this->assertFalse($user->fresh()->sembunyikan_nama);
    }

    public function test_riwayat_sedekah_qris_di_akun(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $layanan = app(SedekahQrisLayanan::class);

        $this->actingAs($userA)
            ->get(route('akun'))
            ->assertOk()
            ->assertSee('Riwayat Sedekah QRIS')
            ->assertSee('Belum ada sedekah QRIS.');

        Carbon::setTestNow('2026-11-26 09:00:00');
        $kedaluwarsa = $layanan->buat($userA, $this->operasional->id, 30_000, false);

        Carbon::setTestNow('2026-11-26 09:30:00');
        $dibatalkan = $layanan->buat($userA, $this->operasional->id, 25_000, false);
        $layanan->batalkan($dibatalkan, $userA);

        Carbon::setTestNow('2026-11-26 09:45:00');
        $lunas = $layanan->buat($userA, $this->pembangunan->id, 75_000, false);
        $layanan->lunasi($lunas, 'bsi');

        Carbon::setTestNow('2026-11-26 10:00:00');
        $menunggu = $layanan->buat($userA, $this->operasional->id, 50_000, false);

        // Milik user lain tidak boleh tampil di halaman Akun userA.
        $milikB = $layanan->buat($userB, $this->operasional->id, 99_000, false);

        $response = $this->actingAs($userA)->get(route('akun'));

        $response->assertOk()
            ->assertSee('Riwayat Sedekah QRIS')
            ->assertDontSee('Belum ada sedekah QRIS.')
            ->assertSee('26 November 2026')
            ->assertSee($this->operasional->nama)
            ->assertSee($this->pembangunan->nama)
            ->assertSee('Rp50.000')
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Rp75.000')
            ->assertSee('Lunas')
            ->assertSee('Rp25.000')
            ->assertSee('Dibatalkan')
            ->assertSee('Rp30.000')
            ->assertSee('Kedaluwarsa')
            ->assertSee('href="'.route('sedekah.qris', $menunggu).'"', false)
            ->assertDontSee('href="'.route('sedekah.qris', $lunas).'"', false)
            ->assertDontSee('href="'.route('sedekah.qris', $dibatalkan).'"', false)
            ->assertDontSee('href="'.route('sedekah.qris', $kedaluwarsa).'"', false)
            ->assertDontSee('99.000')
            ->assertDontSee(route('sedekah.qris', $milikB), false);
    }

    private function buatLunas(
        User $user,
        int $nominal,
        CarbonImmutable $lunasAt,
        bool $sembunyikanNama = false,
    ): SedekahQris {
        static $urutan = 0;
        $urutan++;

        return SedekahQris::create([
            'referensi' => sprintf('SQ-01TEST%04d', $urutan),
            'user_id' => $user->id,
            'dana_id' => $this->operasional->id,
            'nominal' => $nominal,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Lunas,
            'sembunyikan_nama' => $sembunyikanNama,
            'kedaluwarsa_at' => $lunasAt->addMinutes(15),
            'lunas_at' => $lunasAt,
            'sumber_lunas' => 'simulasi',
        ]);
    }
}

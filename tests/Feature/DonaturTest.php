<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\PeriodeDonatur;
use App\Enums\StatusSedekahQris;
use App\Filament\Pages\Dasbor\Sedekah;
use App\Models\Dana;
use App\Models\Jamaah;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\SedekahQris;
use App\Models\Setting;
use App\Models\User;
use App\Support\Qris\DaftarDonatur;
use App\Support\Qris\SedekahQrisLayanan;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DonaturTest extends TestCase
{
    use RefreshDatabase;

    private Dana $operasional;

    private Rekening $rekening;

    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-30 15:00:00');

        $this->operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();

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

    public function test_ringkasan_termasuk_hamba_allah(): void
    {
        $kini = CarbonImmutable::create(2026, 11, 26, 10, 0, 0, 'Asia/Jakarta');

        $this->assertSame(['total' => 0, 'donatur' => 0], DaftarDonatur::ringkasan(PeriodeDonatur::Bulan, $kini));

        $jamaahA = User::factory()->create(['name' => 'Jamaah Pertama']);
        $jamaahB = User::factory()->create(['name' => 'Jamaah Kedua']);
        $jamaahC = User::factory()->create(['name' => 'Jamaah Rahasia']);

        $this->buatLunas($jamaahA, 10_000, CarbonImmutable::create(2026, 11, 10, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahB, 20_000, CarbonImmutable::create(2026, 11, 11, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahC, 5_000, CarbonImmutable::create(2026, 11, 12, 9, 0, 0, 'Asia/Jakarta'), true);

        // Bulan lalu dan menunggu tidak masuk ringkasan bulan ini.
        $this->buatLunas($jamaahA, 100_000, CarbonImmutable::create(2026, 10, 20, 9, 0, 0, 'Asia/Jakarta'));
        SedekahQris::create([
            'referensi' => 'SQ-01MNG999',
            'user_id' => $jamaahB->id,
            'dana_id' => $this->operasional->id,
            'nominal' => 250_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Menunggu,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => CarbonImmutable::create(2026, 11, 26, 10, 15, 0, 'Asia/Jakarta'),
        ]);

        $this->assertSame(
            ['total' => 35_000, 'donatur' => 3],
            DaftarDonatur::ringkasan(PeriodeDonatur::Bulan, $kini),
        );

        // User yang sama bersedekah lagi sebagai Hamba Allah: total bertambah, jumlah donatur unik tetap.
        $this->buatLunas($jamaahA, 15_000, CarbonImmutable::create(2026, 11, 13, 9, 0, 0, 'Asia/Jakarta'), true);

        $this->assertSame(
            ['total' => 50_000, 'donatur' => 3],
            DaftarDonatur::ringkasan(PeriodeDonatur::Bulan, $kini),
        );
    }

    public function test_terbaru_urut_waktu_dan_menyamarkan_nama(): void
    {
        $kini = CarbonImmutable::create(2026, 11, 30, 15, 0, 0, 'Asia/Jakarta');
        $jamaahA = User::factory()->create(['name' => 'Jamaah Pertama']);
        $jamaahRahasia = User::factory()->create(['name' => 'Nama Asli Disembunyikan']);
        $jamaahB = User::factory()->create(['name' => 'Jamaah Kedua']);

        $waktuLama = CarbonImmutable::create(2026, 11, 10, 9, 0, 0, 'Asia/Jakarta');
        $waktuRahasia = CarbonImmutable::create(2026, 11, 26, 8, 15, 0, 'Asia/Jakarta');
        $waktuTerbaru = CarbonImmutable::create(2026, 11, 30, 14, 5, 0, 'Asia/Jakarta');

        $this->buatLunas($jamaahA, 25_000, $waktuLama, false);
        $this->buatLunas($jamaahRahasia, 50_000, $waktuRahasia, true);
        $this->buatLunas($jamaahB, 10_000, $waktuTerbaru, false);
        $this->buatLunas($jamaahA, 90_000, CarbonImmutable::create(2026, 10, 15, 9, 0, 0, 'Asia/Jakarta'), false);

        SedekahQris::create([
            'referensi' => 'SQ-01MNG002',
            'user_id' => $jamaahA->id,
            'dana_id' => $this->operasional->id,
            'nominal' => 250_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Menunggu,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => CarbonImmutable::create(2026, 11, 30, 15, 15, 0, 'Asia/Jakarta'),
        ]);

        $terbaru = DaftarDonatur::terbaru(PeriodeDonatur::Bulan, $kini)->values();

        $this->assertCount(3, $terbaru);

        $this->assertSame('Jamaah Kedua', $terbaru[0]['nama']);
        $this->assertSame(10_000, $terbaru[0]['nominal']);
        $this->assertInstanceOf(CarbonImmutable::class, $terbaru[0]['waktu']);
        $this->assertTrue($terbaru[0]['waktu']->equalTo($waktuTerbaru));
        $this->assertSame(['nama', 'nominal', 'waktu'], array_keys($terbaru[0]));

        $this->assertSame('Hamba Allah', $terbaru[1]['nama']);
        $this->assertSame(50_000, $terbaru[1]['nominal']);
        $this->assertTrue($terbaru[1]['waktu']->equalTo($waktuRahasia));

        $this->assertSame('Jamaah Pertama', $terbaru[2]['nama']);
        $this->assertSame(25_000, $terbaru[2]['nominal']);
        $this->assertTrue($terbaru[2]['waktu']->equalTo($waktuLama));

        // Batas bawaan adalah 20 baris dan batas khusus dihormati.
        for ($i = 1; $i <= 20; $i++) {
            $this->buatLunas($jamaahA, 1_000 * $i, CarbonImmutable::create(2026, 11, 15, 9, $i, 0, 'Asia/Jakarta'));
        }

        $this->assertCount(20, DaftarDonatur::terbaru(PeriodeDonatur::Bulan, $kini));
        $this->assertCount(2, DaftarDonatur::terbaru(PeriodeDonatur::Bulan, $kini, 2));
        $this->assertCount(0, DaftarDonatur::terbaru(PeriodeDonatur::Bulan, $kini, 0));
    }

    public function test_terbesar_tanpa_bertanda(): void
    {
        $kini = CarbonImmutable::create(2026, 11, 26, 10, 0, 0, 'Asia/Jakarta');
        $jamaahA = User::factory()->create(['name' => 'Jamaah Pertama']);
        $jamaahB = User::factory()->create(['name' => 'Jamaah Kedua']);
        $jamaahC = User::factory()->create(['name' => 'Jamaah Ketiga']);
        $jamaahD = User::factory()->create(['name' => 'Jamaah Keempat']);
        $jamaahRahasia = User::factory()->create(['name' => 'Jamaah Rahasia']);

        // Keempat tertinggi (80.000); Kedua & Ketiga seri 50.000 (Ketiga lebih dulu lunas); Pertama 30.000.
        $this->buatLunas($jamaahD, 80_000, CarbonImmutable::create(2026, 11, 9, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahB, 50_000, CarbonImmutable::create(2026, 11, 8, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahC, 50_000, CarbonImmutable::create(2026, 11, 7, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahA, 20_000, CarbonImmutable::create(2026, 11, 5, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahA, 10_000, CarbonImmutable::create(2026, 11, 6, 9, 0, 0, 'Asia/Jakarta'));

        // Disembunyikan: tidak menambah total pemilik dan tidak masuk daftar bernama.
        $this->buatLunas($jamaahA, 500_000, CarbonImmutable::create(2026, 11, 12, 9, 0, 0, 'Asia/Jakarta'), true);
        $this->buatLunas($jamaahRahasia, 300_000, CarbonImmutable::create(2026, 11, 13, 9, 0, 0, 'Asia/Jakarta'), true);

        $daftar = DaftarDonatur::terbesar(PeriodeDonatur::Bulan, $kini);

        $this->assertSame([
            ['urutan' => 1, 'nama' => 'Jamaah Keempat', 'total' => 80_000],
            ['urutan' => 2, 'nama' => 'Jamaah Ketiga', 'total' => 50_000],
            ['urutan' => 2, 'nama' => 'Jamaah Kedua', 'total' => 50_000],
            ['urutan' => 4, 'nama' => 'Jamaah Pertama', 'total' => 30_000],
        ], $daftar->values()->all());

        $this->assertCount(2, DaftarDonatur::terbesar(PeriodeDonatur::Bulan, $kini, 2));
        $this->assertSame(['jumlah' => 2, 'total' => 800_000], DaftarDonatur::hambaAllah(PeriodeDonatur::Bulan, $kini));
    }

    public function test_palingrutin_hitung_kali(): void
    {
        $kini = CarbonImmutable::create(2026, 11, 26, 10, 0, 0, 'Asia/Jakarta');
        $jamaahA = User::factory()->create(['name' => 'Jamaah Pertama']);
        $jamaahB = User::factory()->create(['name' => 'Jamaah Kedua']);
        $jamaahC = User::factory()->create(['name' => 'Jamaah Ketiga']);
        $jamaahD = User::factory()->create(['name' => 'Jamaah Keempat']);

        // Pertama: 3 kali.
        $this->buatLunas($jamaahA, 10_000, CarbonImmutable::create(2026, 11, 10, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahA, 15_000, CarbonImmutable::create(2026, 11, 10, 14, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahA, 20_000, CarbonImmutable::create(2026, 11, 10, 20, 0, 0, 'Asia/Jakarta'));

        // Kedua & Ketiga sama-sama 2 kali; Ketiga lebih awal sehingga tampil lebih dulu dengan urutan sama.
        $this->buatLunas($jamaahB, 50_000, CarbonImmutable::create(2026, 11, 11, 10, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahB, 50_000, CarbonImmutable::create(2026, 11, 12, 10, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahC, 25_000, CarbonImmutable::create(2026, 11, 9, 7, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahC, 25_000, CarbonImmutable::create(2026, 11, 13, 7, 0, 0, 'Asia/Jakarta'));

        // Keempat: 1 kali bernama + 2 kali bertanda Hamba Allah (yang bertanda tidak dihitung).
        $this->buatLunas($jamaahD, 25_000, CarbonImmutable::create(2026, 11, 14, 8, 0, 0, 'Asia/Jakarta'), false);
        $this->buatLunas($jamaahD, 25_000, CarbonImmutable::create(2026, 11, 15, 8, 0, 0, 'Asia/Jakarta'), true);
        $this->buatLunas($jamaahD, 25_000, CarbonImmutable::create(2026, 11, 16, 8, 0, 0, 'Asia/Jakarta'), true);

        $daftar = DaftarDonatur::palingRutin(PeriodeDonatur::Bulan, $kini);

        $this->assertSame([
            ['urutan' => 1, 'nama' => 'Jamaah Pertama', 'kali' => 3],
            ['urutan' => 2, 'nama' => 'Jamaah Ketiga', 'kali' => 2],
            ['urutan' => 2, 'nama' => 'Jamaah Kedua', 'kali' => 2],
            ['urutan' => 4, 'nama' => 'Jamaah Keempat', 'kali' => 1],
        ], $daftar->values()->all());

        $this->assertCount(2, DaftarDonatur::palingRutin(PeriodeDonatur::Bulan, $kini, 2));
    }

    public function test_urutan_rutin_user(): void
    {
        $kini = CarbonImmutable::create(2026, 11, 26, 10, 0, 0, 'Asia/Jakarta');

        $jamaah1 = User::factory()->create(['name' => 'Jamaah Satu']);
        $jamaah2 = User::factory()->create(['name' => 'Jamaah Dua']);
        $jamaah3 = User::factory()->create(['name' => 'Jamaah Tiga']);
        $jamaahKosong = User::factory()->create(['name' => 'Jamaah Kosong']);
        $jamaahHamba = User::factory()->create(['name' => 'Jamaah Hamba']);

        // 3 kali, 2 kali, 1 kali -> user ke-2 dari 3 menjadi {urutan: 2, dari: 3}.
        for ($i = 0; $i < 3; $i++) {
            $this->buatLunas($jamaah1, 10_000, CarbonImmutable::create(2026, 11, 10, 9 + $i, 0, 0, 'Asia/Jakarta'));
        }
        for ($i = 0; $i < 2; $i++) {
            $this->buatLunas($jamaah2, 10_000, CarbonImmutable::create(2026, 11, 11, 9 + $i, 0, 0, 'Asia/Jakarta'));
        }
        $this->buatLunas($jamaah3, 10_000, CarbonImmutable::create(2026, 11, 12, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahHamba, 10_000, CarbonImmutable::create(2026, 11, 13, 9, 0, 0, 'Asia/Jakarta'), true);
        $this->buatLunas($jamaahKosong, 10_000, CarbonImmutable::create(2026, 10, 15, 9, 0, 0, 'Asia/Jakarta'));

        $this->assertSame(['urutan' => 2, 'dari' => 3], DaftarDonatur::urutanRutin($jamaah2, $kini));
        $this->assertSame(['urutan' => 1, 'dari' => 3], DaftarDonatur::urutanRutin($jamaah1, $kini));
        $this->assertSame(['urutan' => 3, 'dari' => 3], DaftarDonatur::urutanRutin($jamaah3, $kini));
        $this->assertNull(DaftarDonatur::urutanRutin($jamaahKosong, $kini));
        $this->assertNull(DaftarDonatur::urutanRutin($jamaahHamba, $kini));
        $this->assertNull(DaftarDonatur::urutanRutin(new User, $kini));

        // Tambah jamaah4 dengan 2 kali (seri dengan jamaah2): peringkat menjadi 1, 2, 2, 4 dari 4 user.
        $jamaah4 = User::factory()->create(['name' => 'Jamaah Empat']);
        $this->buatLunas($jamaah4, 10_000, CarbonImmutable::create(2026, 11, 14, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaah4, 10_000, CarbonImmutable::create(2026, 11, 14, 10, 0, 0, 'Asia/Jakarta'));

        $this->assertSame(['urutan' => 2, 'dari' => 4], DaftarDonatur::urutanRutin($jamaah2, $kini));
        $this->assertSame(['urutan' => 2, 'dari' => 4], DaftarDonatur::urutanRutin($jamaah4, $kini));
        $this->assertSame(['urutan' => 4, 'dari' => 4], DaftarDonatur::urutanRutin($jamaah3, $kini));
    }

    public function test_periode_bulan_dan_semua(): void
    {
        $this->assertSame([PeriodeDonatur::Bulan, PeriodeDonatur::Semua], PeriodeDonatur::cases());
        $this->assertNull(PeriodeDonatur::tryFrom('pekan'));
        $this->assertSame('bulan ini', PeriodeDonatur::Bulan->label());
        $this->assertSame('sepanjang masa', PeriodeDonatur::Semua->label());

        $desember = CarbonImmutable::parse('2025-12-15 10:00', 'Asia/Jakarta');
        $rentangDesember = PeriodeDonatur::Bulan->rentang($desember);
        $this->assertNotNull($rentangDesember);
        $this->assertSame('Asia/Jakarta', $rentangDesember[0]->getTimezone()->getName());
        $this->assertSame('Asia/Jakarta', $rentangDesember[1]->getTimezone()->getName());
        $this->assertSame('2025-12-01 00:00:00', $rentangDesember[0]->format('Y-m-d H:i:s'));
        $this->assertSame('2025-12-31 23:59:59', $rentangDesember[1]->format('Y-m-d H:i:s'));
        $this->assertNull(PeriodeDonatur::Semua->rentang($desember));

        $kini = CarbonImmutable::create(2026, 11, 18, 12, 0, 0, 'Asia/Jakarta');
        $jamaahA = User::factory()->create(['name' => 'Jamaah Periode']);
        $this->buatLunas($jamaahA, 10_000, CarbonImmutable::create(2026, 11, 16, 0, 30, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahA, 20_000, CarbonImmutable::create(2026, 11, 15, 23, 30, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahA, 40_000, CarbonImmutable::create(2026, 10, 5, 10, 0, 0, 'Asia/Jakarta'));

        $this->assertSame([
            ['urutan' => 1, 'nama' => 'Jamaah Periode', 'kali' => 2],
        ], DaftarDonatur::palingRutin(PeriodeDonatur::Bulan, $kini)->values()->all());

        $this->assertSame([
            ['urutan' => 1, 'nama' => 'Jamaah Periode', 'kali' => 3],
        ], DaftarDonatur::palingRutin(PeriodeDonatur::Semua, $kini)->values()->all());

        $this->assertSame([
            ['urutan' => 1, 'nama' => 'Jamaah Periode', 'total' => 30_000],
        ], DaftarDonatur::terbesar(PeriodeDonatur::Bulan, $kini)->values()->all());

        $this->assertSame([
            ['urutan' => 1, 'nama' => 'Jamaah Periode', 'total' => 70_000],
        ], DaftarDonatur::terbesar(PeriodeDonatur::Semua, $kini)->values()->all());

        $this->assertCount(2, DaftarDonatur::terbaru(PeriodeDonatur::Bulan, $kini));
        $this->assertCount(3, DaftarDonatur::terbaru(PeriodeDonatur::Semua, $kini));

        $oktober = CarbonImmutable::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta');
        $this->assertSame([
            ['urutan' => 1, 'nama' => 'Jamaah Periode', 'total' => 40_000],
        ], DaftarDonatur::terbesar(PeriodeDonatur::Bulan, $oktober)->values()->all());
    }

    public function test_terbaru_lewati_dan_jumlah(): void
    {
        $kini = CarbonImmutable::create(2026, 11, 30, 15, 0, 0, 'Asia/Jakarta');
        $jamaah = User::factory()->create(['name' => 'Jamaah Halaman']);
        $hamba = User::factory()->create(['name' => 'Jamaah Rahasia Halaman']);

        // 25 sedekah lunas November 2026 (urutan 1 paling lama, 25 paling baru; ke-1 dan ke-25 Hamba Allah).
        for ($i = 1; $i <= 25; $i++) {
            $sembunyi = $i === 1 || $i === 25;
            $this->buatLunas(
                $sembunyi ? $hamba : $jamaah,
                $i * 1_000,
                CarbonImmutable::create(2026, 11, $i, 9, 0, 0, 'Asia/Jakarta'),
                $sembunyi,
            );
        }

        // Sedekah Oktober dan status belum lunas tidak ikut hitungan November.
        $this->buatLunas($jamaah, 999_000, CarbonImmutable::create(2026, 10, 20, 9, 0, 0, 'Asia/Jakarta'));
        SedekahQris::create([
            'referensi' => 'SQ-01MNGHAL',
            'user_id' => $jamaah->id,
            'dana_id' => $this->operasional->id,
            'nominal' => 500_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Menunggu,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => CarbonImmutable::create(2026, 11, 30, 15, 15, 0, 'Asia/Jakarta'),
        ]);

        $halamanPertama = DaftarDonatur::terbaru(PeriodeDonatur::Bulan, $kini, 20)->values();
        $halamanKedua = DaftarDonatur::terbaru(PeriodeDonatur::Bulan, $kini, 20, 20)->values();

        $this->assertCount(20, $halamanPertama);
        $this->assertSame(25_000, $halamanPertama->first()['nominal']);
        $this->assertSame('Hamba Allah', $halamanPertama->first()['nama']);
        $this->assertSame(6_000, $halamanPertama->last()['nominal']);

        $this->assertCount(5, $halamanKedua);
        $this->assertSame(
            [5_000, 4_000, 3_000, 2_000, 1_000],
            $halamanKedua->pluck('nominal')->all(),
        );
        $this->assertSame('Hamba Allah', $halamanKedua->last()['nama']);

        $this->assertSame(25, DaftarDonatur::jumlahSedekah(PeriodeDonatur::Bulan, $kini));
        $this->assertSame(26, DaftarDonatur::jumlahSedekah(PeriodeDonatur::Semua, $kini));
    }

    public function test_terbesar_dan_rutin_tanpa_batas(): void
    {
        $kini = CarbonImmutable::create(2026, 11, 30, 15, 0, 0, 'Asia/Jakarta');

        for ($i = 1; $i <= 25; $i++) {
            $jamaah = User::factory()->create(['name' => sprintf('Donatur %02d', $i)]);
            // Donatur 20 dan 21 seri di nominal 60.000 agar urutan berbagi lintas batas 20 ikut teruji.
            $nominal = $i === 21 ? 60_000 : (26 - $i) * 10_000;
            $this->buatLunas($jamaah, $nominal, CarbonImmutable::create(2026, 11, $i, 9, 0, 0, 'Asia/Jakarta'));
        }

        $terbesarPenuh = DaftarDonatur::terbesar(PeriodeDonatur::Bulan, $kini, null)->values();
        $rutinPenuh = DaftarDonatur::palingRutin(PeriodeDonatur::Bulan, $kini, null)->values();

        $this->assertCount(25, $terbesarPenuh);
        $this->assertSame(20, $terbesarPenuh[19]['urutan']);
        $this->assertSame(20, $terbesarPenuh[20]['urutan']);
        $this->assertSame(22, $terbesarPenuh[21]['urutan']);
        $this->assertSame(25, $terbesarPenuh[24]['urutan']);

        $this->assertCount(25, $rutinPenuh);
        $this->assertCount(20, DaftarDonatur::terbesar(PeriodeDonatur::Bulan, $kini));
        $this->assertCount(20, DaftarDonatur::palingRutin(PeriodeDonatur::Bulan, $kini));
    }

    public function test_bulan_pertama(): void
    {
        $this->assertNull(DaftarDonatur::bulanPertama());

        $jamaah = User::factory()->create(['name' => 'Jamaah Pertama']);

        // Sedekah belum lunas lebih awal tidak dihitung.
        SedekahQris::create([
            'referensi' => 'SQ-01MNG0901',
            'user_id' => $jamaah->id,
            'dana_id' => $this->operasional->id,
            'nominal' => 10_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Menunggu,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => CarbonImmutable::create(2025, 9, 1, 10, 15, 0, 'Asia/Jakarta'),
        ]);

        SedekahQris::create([
            'referensi' => 'SQ-01BTL0901',
            'user_id' => $jamaah->id,
            'dana_id' => $this->operasional->id,
            'nominal' => 10_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Dibatalkan,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => CarbonImmutable::create(2025, 9, 1, 11, 15, 0, 'Asia/Jakarta'),
            'lunas_at' => CarbonImmutable::create(2025, 9, 1, 11, 0, 0, 'Asia/Jakarta'),
        ]);

        $this->assertNull(DaftarDonatur::bulanPertama());

        $this->buatLunas($jamaah, 25_000, CarbonImmutable::create(2025, 10, 31, 23, 30, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaah, 50_000, CarbonImmutable::create(2026, 11, 10, 9, 0, 0, 'Asia/Jakarta'));

        $bulanPertama = DaftarDonatur::bulanPertama();

        $this->assertInstanceOf(CarbonImmutable::class, $bulanPertama);
        $this->assertSame('Asia/Jakarta', $bulanPertama->getTimezone()->getName());
        $this->assertSame('2025-10-01 00:00:00', $bulanPertama->format('Y-m-d H:i:s'));
    }

    public function test_nama_dari_data_diri(): void
    {
        $kini = CarbonImmutable::create(2026, 11, 26, 10, 0, 0, 'Asia/Jakarta');

        $denganJamaah = User::factory()->tanpaDataDiri()->create(['name' => 'Panggilan Contoh']);
        Jamaah::factory()->create([
            'user_id' => $denganJamaah->id,
            'nama' => 'Nama Lengkap Contoh',
        ]);

        $tanpaJamaah = User::factory()->tanpaDataDiri()->create(['name' => 'Tanpa Data Diri']);

        $namaKosong = User::factory()->tanpaDataDiri()->create(['name' => 'Cadangan Google']);
        Jamaah::factory()->create([
            'user_id' => $namaKosong->id,
            'nama' => '   ',
        ]);

        $this->buatLunas($denganJamaah, 30_000, CarbonImmutable::create(2026, 11, 10, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($tanpaJamaah, 20_000, CarbonImmutable::create(2026, 11, 10, 10, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($namaKosong, 10_000, CarbonImmutable::create(2026, 11, 10, 11, 0, 0, 'Asia/Jakarta'));

        $this->assertSame([
            'Cadangan Google',
            'Tanpa Data Diri',
            'Nama Lengkap Contoh',
        ], DaftarDonatur::terbaru(PeriodeDonatur::Bulan, $kini)->pluck('nama')->all());

        $this->assertSame([
            'Nama Lengkap Contoh',
            'Tanpa Data Diri',
            'Cadangan Google',
        ], DaftarDonatur::palingRutin(PeriodeDonatur::Bulan, $kini)->pluck('nama')->all());

        $this->assertSame([
            'Nama Lengkap Contoh',
            'Tanpa Data Diri',
            'Cadangan Google',
        ], DaftarDonatur::terbesar(PeriodeDonatur::Bulan, $kini)->pluck('nama')->all());
    }

    public function test_hamba_allah_jumlah_dan_total(): void
    {
        $kini = CarbonImmutable::create(2026, 11, 26, 10, 0, 0, 'Asia/Jakarta');
        $jamaah = User::factory()->create(['name' => 'Jamaah Tersembunyi']);

        $this->buatLunas($jamaah, 5_000, CarbonImmutable::create(2026, 11, 10, 9, 0, 0, 'Asia/Jakarta'), true);
        $this->buatLunas($jamaah, 7_000, CarbonImmutable::create(2026, 11, 12, 9, 0, 0, 'Asia/Jakarta'), true);
        $this->buatLunas($jamaah, 15_000, CarbonImmutable::create(2026, 10, 12, 9, 0, 0, 'Asia/Jakarta'), true);

        $this->assertSame(['jumlah' => 2, 'total' => 12_000], DaftarDonatur::hambaAllah(PeriodeDonatur::Bulan, $kini));
        $this->assertSame(['jumlah' => 3, 'total' => 27_000], DaftarDonatur::hambaAllah(PeriodeDonatur::Semua, $kini));
        $this->assertSame(['jumlah' => 0, 'total' => 0], DaftarDonatur::hambaAllah(PeriodeDonatur::Bulan, CarbonImmutable::create(2026, 9, 15, 10, 0, 0, 'Asia/Jakarta')));
        $this->assertSame([], DaftarDonatur::palingRutin(PeriodeDonatur::Bulan, $kini)->values()->all());
        $this->assertSame([], DaftarDonatur::terbesar(PeriodeDonatur::Bulan, $kini)->values()->all());
        $this->assertSame(['total' => 12_000, 'donatur' => 1], DaftarDonatur::ringkasan(PeriodeDonatur::Bulan, $kini));
    }

    public function test_hanya_lunas_dalam_periode(): void
    {
        $kini = CarbonImmutable::create(2026, 11, 26, 10, 0, 0, 'Asia/Jakarta');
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
            ['urutan' => 1, 'nama' => 'Jamaah November', 'kali' => 1],
        ], DaftarDonatur::palingRutin(PeriodeDonatur::Bulan, $kini)->values()->all());

        $this->assertSame([
            ['urutan' => 1, 'nama' => 'Jamaah November', 'total' => 40_000],
        ], DaftarDonatur::terbesar(PeriodeDonatur::Bulan, $kini)->values()->all());

        $this->assertSame(['jumlah' => 0, 'total' => 0], DaftarDonatur::hambaAllah(PeriodeDonatur::Bulan, $kini));
    }

    public function test_halaman_donatur(): void
    {
        $response = $this->get('/donors');

        $response->assertOk()
            ->assertSee('<title>Donatur Masjid Bukit Palma — Masjid Bukit Palma</title>', false)
            ->assertSee('Donatur Masjid Bukit Palma')
            ->assertSee('Terbaru')
            ->assertSee('Terbesar')
            ->assertSee('Paling Rutin')
            ->assertDontSee('Pekan ini')
            ->assertSee('Bulan ini')
            ->assertSee('Sepanjang masa')
            ->assertSee('Rp0 dari 0 donatur · November 2026')
            ->assertSee('Belum ada sedekah pada periode ini.')
            ->assertSee('Hanya sedekah lewat website yang dihitung.')
            ->assertSee('role="tablist"', false)
            ->assertDontSee('Perunggu')
            ->assertDontSee('Perak')
            ->assertDontSee('Emas')
            ->assertDontSee('Berlian')
            ->assertDontSee('Istiqomah')
            ->assertDontSee('Perlombaan')
            ->assertDontSee('Terajin')
            ->assertDontSee('Posisi Anda')
            ->assertDontSee('Papan Sedekah')
            ->assertDontSee('text-emas', false)
            ->assertDontSee('bg-emas', false)
            ->assertDontSee('border-emas', false)
            ->assertDontSee('#d7aa58', false)
            ->assertDontSee('<polyline', false)
            ->assertDontSee('Sedekah lewat QRIS')
            ->assertDontSee('QRIS');

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('donasi'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Sedekah sekarang\s*<\/a>/',
            $response->getContent(),
        );

        $this->assertDoesNotMatchRegularExpression('/[\x{1F300}-\x{1FAFF}]/u', $response->getContent());

        // Tautan dari halaman bayar QRIS yang sudah lunas memakai route bernama donatur.
        $jamaah = User::factory()->create();
        $sedekah = app(SedekahQrisLayanan::class)->buat($jamaah, $this->operasional->id, 25_000, false);
        app(SedekahQrisLayanan::class)->lunasi($sedekah, 'bsi');

        $this->actingAs($jamaah)
            ->get(Sedekah::getUrl(['ref' => $sedekah->referensi]))
            ->assertOk()
            ->assertSee('Lihat Donatur')
            ->assertSee('href="'.route('donatur').'"', false);
    }

    public function test_ringkasan_tampil(): void
    {
        Carbon::setTestNow('2026-11-26 10:00:00');

        $jamaahA = User::factory()->create(['name' => 'Jamaah Pertama']);
        $jamaahB = User::factory()->create(['name' => 'Jamaah Kedua']);
        $jamaahC = User::factory()->create(['name' => 'Jamaah Rahasia']);

        $this->buatLunas($jamaahA, 10_000, CarbonImmutable::create(2026, 11, 24, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahB, 20_000, CarbonImmutable::create(2026, 11, 10, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahC, 5_000, CarbonImmutable::create(2026, 11, 25, 9, 0, 0, 'Asia/Jakarta'), true);

        $this->get(route('donatur'))
            ->assertOk()
            ->assertSee('Rp35.000 dari 3 donatur · November 2026');

        $this->get(route('donatur', ['periode' => 'pekan']))
            ->assertOk()
            ->assertSee('Rp35.000 dari 3 donatur · November 2026');

        $this->get(route('donatur', ['periode' => 'semua']))
            ->assertOk()
            ->assertSee('Rp35.000 dari 3 donatur · sepanjang masa');
    }

    public function test_halaman_donatur_tab_dan_periode(): void
    {
        Carbon::setTestNow('2026-11-30 15:00:00');

        $pertama = User::factory()->create(['name' => 'Jamaah Peringkat Satu']);
        $kedua = User::factory()->create(['name' => 'Jamaah Peringkat Dua']);
        $ketiga = User::factory()->create(['name' => 'Jamaah Peringkat Tiga']);
        $keempat = User::factory()->create(['name' => 'Jamaah Peringkat Empat']);
        $bulanLalu = User::factory()->create(['name' => 'Jamaah Oktober Saja']);
        $rahasia = User::factory()->create(['name' => 'Jamaah Tersembunyi']);

        // Pertama: 3 kali di November (Rp30.000), terakhir 30 Nov 2026 14.05.
        $this->buatLunas($pertama, 10_000, CarbonImmutable::create(2026, 11, 2, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($pertama, 10_000, CarbonImmutable::create(2026, 11, 10, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($pertama, 10_000, CarbonImmutable::create(2026, 11, 30, 14, 5, 0, 'Asia/Jakarta'));

        // Kedua: 2 kali di November, total Rp120.000.
        $this->buatLunas($kedua, 60_000, CarbonImmutable::create(2026, 11, 4, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($kedua, 60_000, CarbonImmutable::create(2026, 11, 12, 9, 0, 0, 'Asia/Jakarta'));

        // Ketiga: 2 kali (seri kali dengan Kedua, seri urutan 2), total Rp75.000.
        $this->buatLunas($ketiga, 50_000, CarbonImmutable::create(2026, 11, 25, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($ketiga, 25_000, CarbonImmutable::create(2026, 11, 26, 9, 0, 0, 'Asia/Jakarta'));

        // Keempat: 1 kali Rp25.000.
        $this->buatLunas($keempat, 25_000, CarbonImmutable::create(2026, 11, 5, 9, 0, 0, 'Asia/Jakarta'));

        // Hanya Oktober.
        $this->buatLunas($bulanLalu, 500_000, CarbonImmutable::create(2026, 10, 15, 9, 0, 0, 'Asia/Jakarta'));

        // Disembunyikan di bulan ini.
        $this->buatLunas($rahasia, 15_000, CarbonImmutable::create(2026, 11, 30, 8, 0, 0, 'Asia/Jakarta'), true);

        // Tab bawaan = Terbaru: hanya panel Terbaru yang dirender, Hamba Allah tampil per baris tanpa ringkasan Hamba Allah.
        $halamanTerbaru = $this->get(route('donatur'))->assertOk();
        $htmlTerbaru = $halamanTerbaru->getContent();

        $halamanTerbaru
            ->assertSee('id="tab-terbaru"', false)
            ->assertSee('id="tab-terbesar"', false)
            ->assertSee('id="tab-rutin"', false)
            ->assertSee('30 Nov 2026, 14:05')
            ->assertSee('Hamba Allah')
            ->assertDontSee('Hamba Allah: 1 sedekah')
            ->assertDontSee('Jamaah Oktober Saja')
            ->assertDontSee('Jamaah Tersembunyi')
            ->assertDontSee('id="panel-terbesar"', false)
            ->assertDontSee('id="panel-rutin"', false)
            ->assertDontSee('sm:grid-cols-3', false)
            ->assertDontSee('<ol start="4"', false);

        $panelTerbaru = $this->isiPanel($htmlTerbaru, 'panel-terbaru');
        $this->assertStringContainsString('Jamaah Peringkat Satu', $panelTerbaru);
        $this->assertStringContainsString('Rp10.000', $panelTerbaru);
        $this->assertStringContainsString('30 Nov 2026, 14:05', $panelTerbaru);
        $this->assertStringContainsString('Hamba Allah', $panelTerbaru);

        // Tab Terbesar: hanya panel Terbesar + baris Hamba Allah tanpa akhiran periode.
        $halamanTerbesar = $this->get(route('donatur', ['tab' => 'terbesar']))->assertOk();
        $htmlTerbesar = $halamanTerbesar->getContent();

        $halamanTerbesar
            ->assertDontSee('id="panel-terbaru"', false)
            ->assertDontSee('id="panel-rutin"', false)
            ->assertSee('Hamba Allah: 1 sedekah, Rp15.000')
            ->assertDontSee('Hamba Allah: 1 sedekah, Rp15.000 bulan ini')
            ->assertDontSee('Jamaah Tersembunyi');

        $panelTerbesar = $this->isiPanel($htmlTerbesar, 'panel-terbesar');
        $this->assertStringContainsString('Jamaah Peringkat Dua', $panelTerbesar);
        $this->assertStringContainsString('Rp120.000', $panelTerbesar);
        $this->assertStringContainsString('Rp75.000', $panelTerbesar);
        $this->assertStringContainsString('Rp30.000', $panelTerbesar);
        $this->assertStringContainsString('Rp25.000', $panelTerbesar);

        // Tab Paling Rutin: hanya panel Paling Rutin + urutan seri + baris Hamba Allah tanpa akhiran periode.
        $halamanRutin = $this->get(route('donatur', ['tab' => 'rutin']))->assertOk();
        $htmlRutin = $halamanRutin->getContent();

        $halamanRutin
            ->assertDontSee('id="panel-terbaru"', false)
            ->assertDontSee('id="panel-terbesar"', false)
            ->assertSee('Hamba Allah: 1 sedekah, Rp15.000')
            ->assertDontSee('Hamba Allah: 1 sedekah, Rp15.000 bulan ini');

        $panelRutin = $this->isiPanel($htmlRutin, 'panel-rutin');
        $this->assertStringContainsString('Jamaah Peringkat Satu', $panelRutin);
        $this->assertStringContainsString('3 kali', $panelRutin);
        $this->assertStringContainsString('2 kali', $panelRutin);
        $this->assertStringContainsString('1 kali', $panelRutin);
        $this->assertStringContainsString('4.', $panelRutin);

        // Periode pekan sudah dihapus dan jatuh ke bawaan (bulan).
        $halamanPekan = $this->get(route('donatur', ['tab' => 'terbesar', 'periode' => 'pekan']))->assertOk();
        $halamanPekan
            ->assertSee('Rp265.000 dari 5 donatur · November 2026')
            ->assertSee('Jamaah Peringkat Dua')
            ->assertDontSee('Jamaah Oktober Saja');

        // Periode sepanjang masa menyertakan Oktober.
        $this->get(route('donatur', ['tab' => 'terbesar', 'periode' => 'semua']))
            ->assertOk()
            ->assertSee('Jamaah Oktober Saja')
            ->assertSee('Rp500.000')
            ->assertSee('sepanjang masa');

        // Nilai tab dan periode tidak valid jatuh ke bawaan (terbaru dan bulan).
        $ngawur = $this->get(route('donatur', ['tab' => 'ngawur', 'periode' => 'ngawur']))->assertOk();
        $ngawur
            ->assertSee('id="panel-terbaru"', false)
            ->assertDontSee('Jamaah Oktober Saja');
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*aria-pressed="true")[^>]*>\s*Bulan ini\s*<\/button>/s', $ngawur->getContent());

        // Pengguna login juga tidak melihat "Posisi Anda".
        $this->actingAs($pertama)
            ->get(route('donatur', ['tab' => 'rutin']))
            ->assertOk()
            ->assertDontSee('Posisi Anda');

        // Interaksi Livewire mengganti tab dan periode.
        Livewire::test('pages::donatur')
            ->assertSet('tab', 'terbaru')
            ->assertSet('periode', 'bulan')
            ->call('pilihTab', 'terbesar')
            ->assertSet('tab', 'terbesar')
            ->assertSee('id="panel-terbesar"', false)
            ->call('pilihPeriode', 'semua')
            ->assertSet('periode', 'semua')
            ->assertSee('sepanjang masa')
            ->call('pilihPeriode', 'pekan')
            ->assertSet('periode', 'bulan');
    }

    public function test_terbaru_tanpa_nomor_urut(): void
    {
        Carbon::setTestNow('2026-11-30 15:00:00');

        $jamaahA = User::factory()->create(['name' => 'Jamaah Pertama']);
        $jamaahB = User::factory()->create(['name' => 'Jamaah Kedua']);

        $this->buatLunas($jamaahA, 15_000, CarbonImmutable::create(2026, 11, 20, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahB, 25_000, CarbonImmutable::create(2026, 11, 30, 14, 5, 0, 'Asia/Jakarta'));

        $htmlTerbaru = $this->get(route('donatur'))
            ->assertOk()
            ->getContent();

        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$htmlTerbaru, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);

        $this->assertSame(1, $xpath->query("//*[@id='panel-terbaru']//ul")->length);
        $this->assertSame(0, $xpath->query("//*[@id='panel-terbaru']//ol")->length);

        $barisTerbaru = $xpath->query("//*[@id='panel-terbaru']//ul/li");
        $this->assertSame(2, $barisTerbaru->length);
        $this->assertStringStartsWith('Jamaah Kedua', trim($barisTerbaru->item(0)->textContent));
        $this->assertStringStartsWith('Jamaah Pertama', trim($barisTerbaru->item(1)->textContent));

        $panelTerbaru = $this->isiPanel($htmlTerbaru, 'panel-terbaru');
        $this->assertDoesNotMatchRegularExpression('/>\s*[12]\.\s*</', $panelTerbaru);

        // Tab Terbesar dan Paling Rutin tetap memakai daftar bernomor (<ol>).
        $htmlTerbesar = $this->get(route('donatur', ['tab' => 'terbesar']))
            ->assertOk()
            ->getContent();
        $panelTerbesar = $this->isiPanel($htmlTerbesar, 'panel-terbesar');
        $this->assertStringContainsString('<ol', $panelTerbesar);
        $this->assertStringContainsString('1.', $panelTerbesar);
        $this->assertStringContainsString('2.', $panelTerbesar);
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

    private function isiPanel(string $html, string $idPanel): string
    {
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);
        $simpul = $xpath->query("//*[@id='{$idPanel}']")->item(0);

        $this->assertNotNull($simpul, "Panel #{$idPanel} tidak ditemukan.");

        return (string) $dom->saveHTML($simpul);
    }
}

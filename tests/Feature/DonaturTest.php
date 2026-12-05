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
use DOMNode;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->assertFalse($terbaru[0]['hamba_allah']);
        $this->assertSame(['nama', 'nominal', 'waktu', 'hamba_allah'], array_keys($terbaru[0]));

        $this->assertSame('Hamba Allah', $terbaru[1]['nama']);
        $this->assertSame(50_000, $terbaru[1]['nominal']);
        $this->assertTrue($terbaru[1]['waktu']->equalTo($waktuRahasia));
        $this->assertTrue($terbaru[1]['hamba_allah']);

        $this->assertSame('Jamaah Pertama', $terbaru[2]['nama']);
        $this->assertSame(25_000, $terbaru[2]['nominal']);
        $this->assertTrue($terbaru[2]['waktu']->equalTo($waktuLama));
        $this->assertFalse($terbaru[2]['hamba_allah']);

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
        Carbon::setTestNow('2026-12-05 15:00:00');

        $response = $this->get('/donors');

        $response->assertOk()
            ->assertSee('<title>Donatur — Masjid Bukit Palma</title>', false)
            ->assertSee('<h1>Donatur</h1>', false)
            ->assertSee('Per bulan')
            ->assertSee('Sepanjang masa')
            ->assertSee('Desember 2026')
            ->assertSee('Terbaru')
            ->assertSee('Terbesar')
            ->assertSee('Paling rutin')
            ->assertSee('Sedekah terbaru Desember 2026')
            ->assertSee('Belum ada sedekah lewat website.')
            ->assertSee('Rp0')
            ->assertSee('Hanya sedekah lewat website yang dihitung.')
            ->assertSee('role="tablist"', false)
            ->assertSee('x-data="tabHalaman(', false)
            ->assertDontSee('Sedekah sekarang')
            ->assertDontSee('Pekan ini')
            ->assertDontSee('neutral-', false)
            ->assertDontSee('Lihat sepanjang masa')
            ->assertDontSee('dari 0 jamaah')
            ->assertDontSee('Perunggu')
            ->assertDontSee('Perak')
            ->assertDontSee('Emas')
            ->assertDontSee('Berlian')
            ->assertDontSee('Istiqomah')
            ->assertDontSee('Perlombaan')
            ->assertDontSee('Peringkat')
            ->assertDontSee('Juara')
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

    public function test_ringkasan_per_bulan_dan_semua(): void
    {
        Carbon::setTestNow('2026-12-05 15:00:00');

        $jamaahA = User::factory()->create(['name' => 'Jamaah Desember']);
        $jamaahRahasia = User::factory()->create(['name' => 'Jamaah Rahasia Desember']);
        $jamaahNov = User::factory()->create(['name' => 'Jamaah November']);

        $this->buatLunas($jamaahA, 200_000, CarbonImmutable::create(2026, 12, 3, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahRahasia, 150_000, CarbonImmutable::create(2026, 12, 4, 10, 0, 0, 'Asia/Jakarta'), true);
        $this->buatLunas($jamaahNov, 1_000_000, CarbonImmutable::create(2026, 11, 20, 8, 0, 0, 'Asia/Jakarta'));

        $this->get('/donors')
            ->assertOk()
            ->assertSee('Desember 2026')
            ->assertSee('Rp350.000')
            ->assertSee('dari 2 jamaah')
            ->assertSee('aria-label="Ringkasan Desember 2026"', false)
            ->assertDontSee('Jamaah Rahasia Desember');

        $this->get('/donors?bulan=2026-11')
            ->assertOk()
            ->assertSee('November 2026')
            ->assertSee('Rp1.000.000')
            ->assertSee('dari 1 jamaah')
            ->assertSee('Sedekah terbaru November 2026');

        $semua = $this->get('/donors?periode=semua')->assertOk();
        $semua
            ->assertSee('Rp1.350.000')
            ->assertSee('dari 3 jamaah')
            ->assertSee('Sedekah terbesar sepanjang masa')
            ->assertSee('Paling rutin sepanjang masa')
            ->assertDontSee('data-pilih="terbaru"', false)
            ->assertDontSee('id="panel-terbaru"', false)
            ->assertDontSee('aria-label="Pilih bulan"', false)
            ->assertDontSee('Jamaah Rahasia Desember');

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*aria-current="true")[^>]*>\s*Sepanjang masa\s*<\/a>/s',
            $semua->getContent(),
        );
    }

    public function test_pemilih_bulan(): void
    {
        Carbon::setTestNow('2026-12-05 15:00:00');

        $jamaah = User::factory()->create(['name' => 'Jamaah Pemilih Bulan']);
        $this->buatLunas($jamaah, 50_000, CarbonImmutable::create(2025, 10, 15, 10, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaah, 100_000, CarbonImmutable::create(2026, 12, 2, 10, 0, 0, 'Asia/Jakarta'));

        $desember = $this->get('/donors')->assertOk();
        $desember
            ->assertSee('Desember 2026')
            ->assertDontSee('Bulan berikutnya');

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*class="donatur-panah")(?=[^>]*href="[^"]*bulan=2026-11")(?=[^>]*wire:navigate)(?=[^>]*aria-label="Bulan sebelumnya: November 2026")[^>]*>/s',
            $desember->getContent(),
        );

        $oktober = $this->get('/donors?bulan=2025-10')->assertOk();
        $oktober
            ->assertSee('Oktober 2025')
            ->assertDontSee('Bulan sebelumnya');

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*class="donatur-panah")(?=[^>]*href="[^"]*bulan=2025-11")(?=[^>]*wire:navigate)(?=[^>]*aria-label="Bulan berikutnya: November 2025")[^>]*>/s',
            $oktober->getContent(),
        );

        $februari = $this->get('/donors?bulan=2026-02')->assertOk();
        $februari
            ->assertSee('Februari 2026')
            ->assertSee('Belum ada sedekah lewat website bulan ini.')
            ->assertSee('Rp0')
            ->assertDontSee('dari 0 jamaah')
            ->assertSee('aria-label="Bulan sebelumnya: Januari 2026"', false)
            ->assertSee('aria-label="Bulan berikutnya: Maret 2026"', false);

        foreach (['2025-09', '2027-01', 'bukan', '2026-13'] as $bulanTidakSah) {
            $this->get('/donors?bulan='.urlencode($bulanTidakSah))
                ->assertOk()
                ->assertSee('Desember 2026')
                ->assertSee('Rp100.000');
        }

        $this->get('/donors?bulan[]=2026-11')
            ->assertOk()
            ->assertSee('Desember 2026')
            ->assertSee('Rp100.000');
    }

    public function test_periode_pekan_jatuh_ke_bulan(): void
    {
        Carbon::setTestNow('2026-12-05 15:00:00');

        $jamaahDes = User::factory()->create(['name' => 'Jamaah Bulan Ini']);
        $jamaahOkt = User::factory()->create(['name' => 'Jamaah Oktober']);

        $this->buatLunas($jamaahDes, 75_000, CarbonImmutable::create(2026, 12, 4, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaahOkt, 500_000, CarbonImmutable::create(2026, 10, 10, 9, 0, 0, 'Asia/Jakarta'));

        $response = $this->get('/donors?periode=pekan')->assertOk();

        $response
            ->assertSee('Desember 2026')
            ->assertSee('data-pilih="terbaru"', false)
            ->assertSee('Terbaru')
            ->assertSee('Jamaah Bulan Ini')
            ->assertDontSee('Jamaah Oktober');

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*aria-current="true")[^>]*>\s*Per bulan\s*<\/a>/s',
            $response->getContent(),
        );
    }

    public function test_pagination(): void
    {
        Carbon::setTestNow('2026-12-05 15:00:00');

        $jamaah = User::factory()->create(['name' => 'Jamaah Paginasi']);

        for ($i = 1; $i <= 45; $i++) {
            $this->buatLunas(
                $jamaah,
                $i * 1_000,
                CarbonImmutable::create(2026, 12, 1, 8, 0, 0, 'Asia/Jakarta')->addHours($i),
            );
        }

        $xInitTerbaru = "try { if (sessionStorage.getItem('donatur-gulir') === 'panel-terbaru') { sessionStorage.removeItem('donatur-gulir'); \$el.scrollIntoView({ block: 'start' }); \$el.focus({ preventScroll: true }) } } catch (e) {}";
        $xKlikTerbaru = "try { sessionStorage.setItem('donatur-gulir', 'panel-terbaru') } catch (e) {}";

        $halaman1 = $this->get('/donors')->assertOk();
        $panel1 = $this->isiPanel($halaman1->getContent(), 'panel-terbaru');

        $this->assertStringContainsString('Halaman 1 dari 3', $panel1);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*class="donatur-hal-ses")(?=[^>]*href="[^"]*halaman=2")(?=[^>]*wire:navigate)[^>]*>.*?Berikutnya.*?<\/a>/s',
            $panel1,
        );
        $this->assertDoesNotMatchRegularExpression('/<a\b[^>]*class="donatur-hal-seb"[^>]*>/s', $panel1);

        $xpath1 = $this->buatXpath($panel1);
        $h2Panel1 = $xpath1->query('//h2')->item(0);
        $this->assertSame('-1', $h2Panel1?->attributes?->getNamedItem('tabindex')?->nodeValue);
        $this->assertSame($xInitTerbaru, $h2Panel1?->attributes?->getNamedItem('x-init')?->nodeValue);
        $this->assertSame($xKlikTerbaru, $xpath1->query('//a[contains(@class, "donatur-hal-ses")]')->item(0)?->attributes?->getNamedItem('x-on:click')?->nodeValue);
        $this->assertSame(20, $xpath1->query('//ul/li')->length);

        $h2Terbesar = $this->buatXpath($this->isiPanel($halaman1->getContent(), 'panel-terbesar'))->query('//h2')->item(0);
        $this->assertSame('-1', $h2Terbesar?->attributes?->getNamedItem('tabindex')?->nodeValue);
        $this->assertSame(
            "try { if (sessionStorage.getItem('donatur-gulir') === 'panel-terbesar') { sessionStorage.removeItem('donatur-gulir'); \$el.scrollIntoView({ block: 'start' }); \$el.focus({ preventScroll: true }) } } catch (e) {}",
            $h2Terbesar?->attributes?->getNamedItem('x-init')?->nodeValue,
        );

        $halaman3 = $this->get('/donors?halaman=3')->assertOk();
        $panel3 = $this->isiPanel($halaman3->getContent(), 'panel-terbaru');

        $this->assertStringContainsString('Halaman 3 dari 3', $panel3);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*class="donatur-hal-seb")(?=[^>]*href="[^"]*halaman=2")(?=[^>]*wire:navigate)[^>]*>.*?Sebelumnya.*?<\/a>/s',
            $panel3,
        );
        $this->assertDoesNotMatchRegularExpression('/<a\b[^>]*class="donatur-hal-ses"[^>]*>/s', $panel3);

        $xpath3 = $this->buatXpath($panel3);
        $h2Panel3 = $xpath3->query('//h2')->item(0);
        $this->assertSame('-1', $h2Panel3?->attributes?->getNamedItem('tabindex')?->nodeValue);
        $this->assertSame($xInitTerbaru, $h2Panel3?->attributes?->getNamedItem('x-init')?->nodeValue);
        $this->assertSame($xKlikTerbaru, $xpath3->query('//a[contains(@class, "donatur-hal-seb")]')->item(0)?->attributes?->getNamedItem('x-on:click')?->nodeValue);
        $this->assertSame(5, $xpath3->query('//ul/li')->length);
        $this->assertStringContainsString('Rp5.000', $panel3);
        $this->assertStringContainsString('Rp1.000', $panel3);

        $halaman2 = $this->get('/donors?halaman=2')->assertOk();
        $panel2 = $this->isiPanel($halaman2->getContent(), 'panel-terbaru');
        $xpath2 = $this->buatXpath($panel2);
        $this->assertSame(route('donatur'), $xpath2->query('//a[contains(@class, "donatur-hal-seb")]')->item(0)?->attributes?->getNamedItem('href')?->nodeValue);
        $this->assertSame(route('donatur', ['halaman' => 3]), $xpath2->query('//a[contains(@class, "donatur-hal-ses")]')->item(0)?->attributes?->getNamedItem('href')?->nodeValue);
        $this->assertSame($xKlikTerbaru, $xpath2->query('//a[contains(@class, "donatur-hal-seb")]')->item(0)?->attributes?->getNamedItem('x-on:click')?->nodeValue);
        $this->assertSame($xKlikTerbaru, $xpath2->query('//a[contains(@class, "donatur-hal-ses")]')->item(0)?->attributes?->getNamedItem('x-on:click')?->nodeValue);

        $halaman9 = $this->get('/donors?halaman=9')->assertOk();
        $panel9 = $this->isiPanel($halaman9->getContent(), 'panel-terbaru');
        $this->assertStringContainsString('Halaman 3 dari 3', $panel9);
        $this->assertSame(5, $this->buatXpath($panel9)->query('//ul/li')->length);

        foreach (['0', 'abc'] as $tidakSah) {
            $panelBawaan = $this->isiPanel($this->get('/donors?halaman='.$tidakSah)->assertOk()->getContent(), 'panel-terbaru');
            $this->assertStringContainsString('Halaman 1 dari 3', $panelBawaan);
            $this->assertSame(20, $this->buatXpath($panelBawaan)->query('//ul/li')->length);
        }

        // 15 sedekah saja: hanya 1 halaman sehingga pagination tidak tampil.
        SedekahQris::query()->delete();
        for ($i = 1; $i <= 15; $i++) {
            $this->buatLunas(
                $jamaah,
                $i * 1_000,
                CarbonImmutable::create(2026, 12, 1, 8, 0, 0, 'Asia/Jakarta')->addHours($i),
            );
        }

        $satuHalaman = $this->get('/donors')->assertOk();
        $satuHalaman->assertDontSee('Halaman 1 dari');
        $this->assertSame(15, $this->buatXpath($this->isiPanel($satuHalaman->getContent(), 'panel-terbaru'))->query('//ul/li')->length);
    }

    public function test_urutan_berlanjut_dan_hamba_allah_di_halaman_terakhir(): void
    {
        Carbon::setTestNow('2026-12-05 15:00:00');

        for ($i = 1; $i <= 21; $i++) {
            $jamaah = User::factory()->create(['name' => sprintf('Donatur Urut %02d', $i)]);
            $this->buatLunas(
                $jamaah,
                (22 - $i) * 10_000,
                CarbonImmutable::create(2026, 12, 1, 8, 0, 0, 'Asia/Jakarta')->addHours($i),
            );
        }

        $pemilikRahasia = User::factory()->create(['name' => 'Nama Rahasia Tidak Boleh Tampil']);
        $this->buatLunas($pemilikRahasia, 40_000, CarbonImmutable::create(2026, 12, 4, 10, 0, 0, 'Asia/Jakarta'), true);
        $this->buatLunas($pemilikRahasia, 60_000, CarbonImmutable::create(2026, 12, 4, 11, 0, 0, 'Asia/Jakarta'), true);

        $halaman1 = $this->get('/donors?tab=terbesar')->assertOk();
        $halaman1->assertDontSee('Nama Rahasia Tidak Boleh Tampil');
        $panel1 = $this->isiPanel($halaman1->getContent(), 'panel-terbesar');
        $xpath1 = $this->buatXpath($panel1);

        $baris1 = $xpath1->query('//ol/li');
        $this->assertSame(20, $baris1->length);
        $this->assertStringNotContainsString('Hamba Allah', $panel1);
        $this->assertSame('1', trim($xpath1->query('//ol/li[1]//span[contains(@class, "donatur-no")]')->item(0)->textContent));
        $this->assertSame('20', trim($xpath1->query('//ol/li[20]//span[contains(@class, "donatur-no")]')->item(0)->textContent));
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*class="donatur-hal-ses")(?=[^>]*href="[^"]*(?:tab=terbesar[^"]*halaman=2|halaman=2[^"]*tab=terbesar)")(?=[^>]*wire:navigate)[^>]*>/s',
            $panel1,
        );
        $this->assertSame(
            "try { sessionStorage.setItem('donatur-gulir', 'panel-terbesar') } catch (e) {}",
            $xpath1->query('//a[contains(@class, "donatur-hal-ses")]')->item(0)?->attributes?->getNamedItem('x-on:click')?->nodeValue,
        );

        $halaman2 = $this->get('/donors?tab=terbesar&halaman=2')->assertOk();
        $halaman2->assertDontSee('Nama Rahasia Tidak Boleh Tampil');
        $panel2 = $this->isiPanel($halaman2->getContent(), 'panel-terbesar');
        $xpath2 = $this->buatXpath($panel2);

        $baris2 = $xpath2->query('//ol/li');
        $this->assertSame(2, $baris2->length);
        $this->assertSame('21', trim($xpath2->query('//ol/li[1]//span[contains(@class, "donatur-no")]')->item(0)->textContent));
        $this->assertStringContainsString('Donatur Urut 21', $baris2->item(0)->textContent);

        $barisHa = $xpath2->query('//ol/li[contains(@class, "donatur-ha")]');
        $this->assertSame(1, $barisHa->length);
        $this->assertStringContainsString('Hamba Allah', $barisHa->item(0)->textContent);
        $this->assertStringContainsString('2 sedekah', $barisHa->item(0)->textContent);
        $this->assertStringContainsString('Rp100.000', $barisHa->item(0)->textContent);

        // Nama asli pemilik sedekah Hamba Allah tidak bocor di tab lain atau halaman lain.
        $this->get('/donors')->assertOk()->assertDontSee('Nama Rahasia Tidak Boleh Tampil');
        $this->get('/donors?halaman=2')->assertOk()->assertDontSee('Nama Rahasia Tidak Boleh Tampil');
        $this->get('/donors?tab=rutin')->assertOk()->assertDontSee('Nama Rahasia Tidak Boleh Tampil');
        $this->get('/donors?tab=rutin&halaman=2')->assertOk()->assertDontSee('Nama Rahasia Tidak Boleh Tampil');
        $this->get('/donors?periode=semua')->assertOk()->assertDontSee('Nama Rahasia Tidak Boleh Tampil');
    }

    public function test_urutan_berbagi_lintas_halaman(): void
    {
        Carbon::setTestNow('2026-12-05 15:00:00');

        for ($i = 1; $i <= 22; $i++) {
            $jamaah = User::factory()->create(['name' => sprintf('Donatur Seri %02d', $i)]);
            $nominal = $i === 21 ? 30_000 : (23 - $i) * 10_000;
            $this->buatLunas(
                $jamaah,
                $nominal,
                CarbonImmutable::create(2026, 12, 1, 8, 0, 0, 'Asia/Jakarta')->addHours($i),
            );
        }

        $panel1 = $this->isiPanel($this->get('/donors?tab=terbesar')->assertOk()->getContent(), 'panel-terbesar');
        $xpath1 = $this->buatXpath($panel1);
        $this->assertSame('20', trim($xpath1->query('//ol/li[20]//span[contains(@class, "donatur-no")]')->item(0)->textContent));

        $panel2 = $this->isiPanel($this->get('/donors?tab=terbesar&halaman=2')->assertOk()->getContent(), 'panel-terbesar');
        $xpath2 = $this->buatXpath($panel2);
        $this->assertSame('20', trim($xpath2->query('//ol/li[1]//span[contains(@class, "donatur-no")]')->item(0)->textContent));
        $this->assertSame('22', trim($xpath2->query('//ol/li[2]//span[contains(@class, "donatur-no")]')->item(0)->textContent));
    }

    public function test_waktu_terbaru(): void
    {
        Carbon::setTestNow('2026-12-05 15:00:00');

        $jamaah = User::factory()->create(['name' => 'Jamaah Waktu']);
        $this->buatLunas($jamaah, 10_000, CarbonImmutable::create(2026, 12, 5, 14, 5, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaah, 20_000, CarbonImmutable::create(2026, 12, 4, 9, 12, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaah, 30_000, CarbonImmutable::create(2026, 12, 3, 9, 12, 0, 'Asia/Jakarta'));

        $panel = $this->isiPanel($this->get('/donors')->assertOk()->getContent(), 'panel-terbaru');

        $this->assertStringContainsString('Hari ini, 14:05', $panel);
        $this->assertStringContainsString('Kemarin, 09:12', $panel);
        $this->assertStringContainsString('3 Des, 09:12', $panel);
        $this->assertStringNotContainsString('3 Des 2026, 09:12', $panel);

        SedekahQris::query()->delete();
        Carbon::setTestNow('2026-01-02 10:00:00');
        $this->buatLunas($jamaah, 40_000, CarbonImmutable::create(2025, 12, 28, 20, 30, 0, 'Asia/Jakarta'));

        $panelTahunLalu = $this->isiPanel($this->get('/donors?bulan=2025-12')->assertOk()->getContent(), 'panel-terbaru');
        $this->assertStringContainsString('28 Des 2025, 20:30', $panelTahunLalu);
    }

    public function test_waktu_hamba_allah_tanpa_jam(): void
    {
        Carbon::setTestNow('2026-12-05 15:00:00');

        $pemilikRahasia = User::factory()->tanpaDataDiri()->create([
            'name' => 'Pemilik Rahasia Akun',
            'email' => 'pemilik-rahasia@contoh.test',
        ]);
        Jamaah::factory()->create([
            'user_id' => $pemilikRahasia->id,
            'nama' => 'Pemilik Rahasia Jamaah',
            'no_wa' => '6281999888777',
            'email' => 'pemilik-rahasia@contoh.test',
        ]);

        $bernama = User::factory()->create([
            'name' => 'Jamaah Bernama Waktu',
            'email' => 'jamaah-bernama@contoh.test',
        ]);

        $haHariIni = $this->buatLunas($pemilikRahasia, 11_000, CarbonImmutable::create(2026, 12, 5, 14, 5, 0, 'Asia/Jakarta'), true);
        $haKemarin = $this->buatLunas($pemilikRahasia, 22_000, CarbonImmutable::create(2026, 12, 4, 9, 12, 0, 'Asia/Jakarta'), true);
        $haTanggal = $this->buatLunas($pemilikRahasia, 33_000, CarbonImmutable::create(2026, 12, 3, 9, 12, 0, 'Asia/Jakarta'), true);

        // Hanya baris Hamba Allah: tidak ada jam sama sekali di panel Terbaru maupun halaman.
        $htmlHaSaja = $this->get('/donors')->assertOk()->getContent();
        $panelHaSaja = $this->isiPanel($htmlHaSaja, 'panel-terbaru');

        $this->assertSame([
            ['Hamba Allah', 'Hari ini', 'Rp11.000'],
            ['Hamba Allah', 'Kemarin', 'Rp22.000'],
            ['Hamba Allah', '3 Des', 'Rp33.000'],
        ], $this->barisTerbaru($panelHaSaja));
        $this->assertStringNotContainsString('14:05', $panelHaSaja);
        $this->assertStringNotContainsString('09:12', $panelHaSaja);
        $this->assertDoesNotMatchRegularExpression('/\d{1,2}:\d{2}/', $panelHaSaja);

        foreach ([
            'Pemilik Rahasia Akun',
            'Pemilik Rahasia Jamaah',
            'pemilik-rahasia@contoh.test',
            '6281999888777',
            $haHariIni->referensi,
            $haKemarin->referensi,
            $haTanggal->referensi,
            'user_id',
            'transaksi_id',
        ] as $rahasia) {
            $this->assertStringNotContainsString($rahasia, $htmlHaSaja);
        }

        $xpathHaSaja = $this->buatXpath($panelHaSaja);
        foreach ($xpathHaSaja->query('//ul/li') as $li) {
            $atribut = [];
            foreach ($li->attributes ?? [] as $attr) {
                $atribut[] = $attr->name;
            }
            $this->assertSame(['wire:key'], $atribut);
            $this->assertMatchesRegularExpression('/^terbaru-1-\d+$/', (string) $li->attributes?->getNamedItem('wire:key')?->nodeValue);
        }

        // Tambah baris bernama pada waktu yang sama: bernama tetap memuat jam, Hamba Allah tetap tanpa jam.
        $bernamaHariIni = $this->buatLunas($bernama, 15_000, CarbonImmutable::create(2026, 12, 5, 14, 5, 0, 'Asia/Jakarta'), false);
        $bernamaKemarin = $this->buatLunas($bernama, 25_000, CarbonImmutable::create(2026, 12, 4, 9, 12, 0, 'Asia/Jakarta'), false);
        $bernamaTanggal = $this->buatLunas($bernama, 35_000, CarbonImmutable::create(2026, 12, 3, 9, 12, 0, 'Asia/Jakarta'), false);

        $htmlCampur = $this->get('/donors')->assertOk()->getContent();
        $panelCampur = $this->isiPanel($htmlCampur, 'panel-terbaru');

        $this->assertSame([
            ['Jamaah Bernama Waktu', 'Hari ini, 14:05', 'Rp15.000'],
            ['Hamba Allah', 'Hari ini', 'Rp11.000'],
            ['Jamaah Bernama Waktu', 'Kemarin, 09:12', 'Rp25.000'],
            ['Hamba Allah', 'Kemarin', 'Rp22.000'],
            ['Jamaah Bernama Waktu', '3 Des, 09:12', 'Rp35.000'],
            ['Hamba Allah', '3 Des', 'Rp33.000'],
        ], $this->barisTerbaru($panelCampur));

        foreach ([
            'Pemilik Rahasia Akun',
            'Pemilik Rahasia Jamaah',
            'pemilik-rahasia@contoh.test',
            'jamaah-bernama@contoh.test',
            '6281999888777',
            $haHariIni->referensi,
            $bernamaHariIni->referensi,
            $bernamaKemarin->referensi,
            $bernamaTanggal->referensi,
            'user_id',
            'transaksi_id',
        ] as $rahasia) {
            $this->assertStringNotContainsString($rahasia, $htmlCampur);
        }

        // Panel lain dan periode sepanjang masa juga tidak memuat jam pada baris Hamba Allah maupun identitas pemiliknya.
        foreach (['/donors?tab=terbesar', '/donors?tab=rutin', '/donors?periode=semua'] as $url) {
            $htmlLain = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('Pemilik Rahasia Akun', $htmlLain);
            $this->assertStringNotContainsString('Pemilik Rahasia Jamaah', $htmlLain);
            $this->assertStringNotContainsString('pemilik-rahasia@contoh.test', $htmlLain);
            $this->assertStringNotContainsString('6281999888777', $htmlLain);

            $xpathLain = $this->buatXpath($htmlLain);
            foreach ($xpathLain->query('//li[contains(@class, "donatur-ha")]') as $barisHa) {
                $this->assertDoesNotMatchRegularExpression('/\d{1,2}:\d{2}/', $barisHa->textContent);
            }
        }

        // Tahun lalu pada halaman bulan Desember: Hamba Allah tanpa jam, bernama dengan jam.
        SedekahQris::query()->delete();
        Carbon::setTestNow('2026-01-02 10:00:00');

        $haTahunLalu = $this->buatLunas($pemilikRahasia, 44_000, CarbonImmutable::create(2025, 12, 28, 20, 30, 0, 'Asia/Jakarta'), true);

        $htmlHaTahunLalu = $this->get('/donors?bulan=2025-12')->assertOk()->getContent();
        $panelHaTahunLalu = $this->isiPanel($htmlHaTahunLalu, 'panel-terbaru');

        $this->assertSame([
            ['Hamba Allah', '28 Des 2025', 'Rp44.000'],
        ], $this->barisTerbaru($panelHaTahunLalu));
        $this->assertStringNotContainsString('20:30', $panelHaTahunLalu);
        $this->assertDoesNotMatchRegularExpression('/\d{1,2}:\d{2}/', $panelHaTahunLalu);
        $this->assertStringNotContainsString('Pemilik Rahasia Akun', $htmlHaTahunLalu);
        $this->assertStringNotContainsString('Pemilik Rahasia Jamaah', $htmlHaTahunLalu);
        $this->assertStringNotContainsString($haTahunLalu->referensi, $htmlHaTahunLalu);

        $this->buatLunas($bernama, 45_000, CarbonImmutable::create(2025, 12, 28, 20, 30, 0, 'Asia/Jakarta'), false);

        $panelTahunLaluCampur = $this->isiPanel($this->get('/donors?bulan=2025-12')->assertOk()->getContent(), 'panel-terbaru');
        $this->assertSame([
            ['Jamaah Bernama Waktu', '28 Des 2025, 20:30', 'Rp45.000'],
            ['Hamba Allah', '28 Des 2025', 'Rp44.000'],
        ], $this->barisTerbaru($panelTahunLaluCampur));
    }

    public function test_tab_awal_dari_url(): void
    {
        Carbon::setTestNow('2026-12-05 15:00:00');

        $htmlRutin = $this->get('/donors?tab=rutin')->assertOk()->getContent();
        $xpathRutin = $this->buatXpath($htmlRutin);

        $this->assertSame('true', $xpathRutin->query("//*[@id='tab-rutin']")->item(0)?->attributes?->getNamedItem('aria-selected')?->nodeValue);
        $this->assertSame('0', $xpathRutin->query("//*[@id='tab-rutin']")->item(0)?->attributes?->getNamedItem('tabindex')?->nodeValue);
        $this->assertSame('false', $xpathRutin->query("//*[@id='tab-terbaru']")->item(0)?->attributes?->getNamedItem('aria-selected')?->nodeValue);
        $this->assertSame('-1', $xpathRutin->query("//*[@id='tab-terbaru']")->item(0)?->attributes?->getNamedItem('tabindex')?->nodeValue);
        $this->assertNull($xpathRutin->query("//*[@id='panel-rutin']")->item(0)?->attributes?->getNamedItem('hidden'));
        $this->assertSame('until-found', $xpathRutin->query("//*[@id='panel-terbaru']")->item(0)?->attributes?->getNamedItem('hidden')?->nodeValue);
        $this->assertSame('until-found', $xpathRutin->query("//*[@id='panel-terbesar']")->item(0)?->attributes?->getNamedItem('hidden')?->nodeValue);

        $htmlSemua = $this->get('/donors?tab=terbaru&periode=semua')->assertOk()->getContent();
        $xpathSemua = $this->buatXpath($htmlSemua);

        $this->assertSame(0, $xpathSemua->query("//*[@id='tab-terbaru']")->length);
        $this->assertSame(0, $xpathSemua->query("//*[@id='panel-terbaru']")->length);
        $this->assertSame('true', $xpathSemua->query("//*[@id='tab-terbesar']")->item(0)?->attributes?->getNamedItem('aria-selected')?->nodeValue);
        $this->assertNull($xpathSemua->query("//*[@id='panel-terbesar']")->item(0)?->attributes?->getNamedItem('hidden'));
        $this->assertSame('until-found', $xpathSemua->query("//*[@id='panel-rutin']")->item(0)?->attributes?->getNamedItem('hidden')?->nodeValue);
    }

    public function test_parameter_url_larik_jatuh_ke_bawaan(): void
    {
        Carbon::setTestNow('2026-12-05 15:00:00');

        $jamaahDes = User::factory()->create(['name' => 'Jamaah Desember']);
        $jamaahNov = User::factory()->create(['name' => 'Jamaah November']);

        for ($i = 1; $i <= 25; $i++) {
            $this->buatLunas(
                $jamaahDes,
                $i * 1_000,
                CarbonImmutable::create(2026, 12, 1, 8, 0, 0, 'Asia/Jakarta')->addHours($i),
            );
        }

        $this->buatLunas($jamaahNov, 500_000, CarbonImmutable::create(2026, 11, 15, 10, 0, 0, 'Asia/Jakarta'));

        $urls = [
            '/donors?halaman[]=1',
            '/donors?halaman[]=2',
            '/donors?tab[]=x',
            '/donors?tab[]=rutin',
            '/donors?periode[]=x',
            '/donors?periode[]=semua',
            '/donors?bulan[]=2026-11&periode[]=semua&tab[]=rutin&halaman[]=2',
        ];

        foreach ($urls as $url) {
            $response = $this->get($url)->assertOk();
            $html = $response->getContent();

            $response
                ->assertSee('Desember 2026')
                ->assertSee('Sedekah terbaru Desember 2026')
                ->assertDontSee('Jamaah November');

            $this->assertMatchesRegularExpression(
                '/<a\b(?=[^>]*aria-current="true")[^>]*>\s*Per bulan\s*<\/a>/s',
                $html,
                "Periode bawaan gagal untuk {$url}",
            );

            $xpath = $this->buatXpath($html);
            $this->assertSame('true', $xpath->query("//*[@id='tab-terbaru']")->item(0)?->attributes?->getNamedItem('aria-selected')?->nodeValue, "Tab bawaan gagal untuk {$url}");
            $this->assertNull($xpath->query("//*[@id='panel-terbaru']")->item(0)?->attributes?->getNamedItem('hidden'), "Panel terbaru tersembunyi untuk {$url}");
            $this->assertSame('until-found', $xpath->query("//*[@id='panel-terbesar']")->item(0)?->attributes?->getNamedItem('hidden')?->nodeValue, "Panel terbesar tidak tersembunyi untuk {$url}");
            $this->assertSame('until-found', $xpath->query("//*[@id='panel-rutin']")->item(0)?->attributes?->getNamedItem('hidden')?->nodeValue, "Panel rutin tidak tersembunyi untuk {$url}");

            $panelTerbaru = $this->isiPanel($html, 'panel-terbaru');
            $this->assertStringContainsString('Halaman 1 dari 2', $panelTerbaru, "Halaman bawaan gagal untuk {$url}");
            $this->assertSame(20, $this->buatXpath($panelTerbaru)->query('//ul/li')->length, "Jumlah baris halaman 1 gagal untuk {$url}");
        }
    }

    public function test_urutan_dom_ringkasan_sebelum_daftar(): void
    {
        Carbon::setTestNow('2026-12-05 15:00:00');

        $jamaah = User::factory()->create(['name' => 'Jamaah Urutan Dom']);
        $this->buatLunas($jamaah, 50_000, CarbonImmutable::create(2025, 10, 15, 10, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($jamaah, 100_000, CarbonImmutable::create(2026, 12, 4, 9, 0, 0, 'Asia/Jakarta'));

        $perBulan = $this->get('/donors')->assertOk();
        $xpathBulan = $this->buatXpath($perBulan->getContent());
        $anakSusun = $xpathBulan->query('//div[@class="donatur-susun"]/div');

        $this->assertSame(2, $anakSusun->length);
        $this->assertSame('donatur-kanan', $anakSusun->item(0)?->attributes?->getNamedItem('class')?->nodeValue);
        $this->assertSame('donatur-kiri', $anakSusun->item(1)?->attributes?->getNamedItem('class')?->nodeValue);
        $this->assertSame(1, $xpathBulan->query('//div[@class="donatur-kanan"]/following-sibling::div[@class="donatur-kiri"]')->length);
        $this->assertSame(1, $xpathBulan->query('//div[@class="donatur-kanan"]//nav[@aria-label="Periode"]')->length);
        $this->assertSame(1, $xpathBulan->query('//div[@class="donatur-kanan"]//nav[@aria-label="Pilih bulan"]')->length);
        $this->assertSame(1, $xpathBulan->query('//div[@class="donatur-kanan"]//section[@class="donatur-total"]')->length);
        $this->assertSame(1, $xpathBulan->query('//div[@class="donatur-kiri"]//div[@role="tablist"]')->length);
        $this->assertSame(3, $xpathBulan->query('//div[@class="donatur-kiri"]//section[@role="tabpanel"]')->length);

        $perBulan->assertSeeInOrder([
            '<h1>Donatur</h1>',
            'aria-label="Periode"',
            'aria-label="Pilih bulan"',
            'Desember 2026',
            'Rp100.000',
            'dari 1 jamaah',
            'Hanya sedekah lewat website yang dihitung.',
            'role="tablist"',
            'Sedekah terbaru Desember 2026',
        ], false);

        $semua = $this->get('/donors?periode=semua')->assertOk();
        $xpathSemua = $this->buatXpath($semua->getContent());
        $anakSusunSemua = $xpathSemua->query('//div[@class="donatur-susun"]/div');

        $this->assertSame(2, $anakSusunSemua->length);
        $this->assertSame('donatur-kanan', $anakSusunSemua->item(0)?->attributes?->getNamedItem('class')?->nodeValue);
        $this->assertSame('donatur-kiri', $anakSusunSemua->item(1)?->attributes?->getNamedItem('class')?->nodeValue);

        $semua->assertSeeInOrder([
            '<h1>Donatur</h1>',
            'aria-label="Periode"',
            'Rp150.000',
            'dari 1 jamaah',
            'Hanya sedekah lewat website yang dihitung.',
            'role="tablist"',
            'Sedekah terbesar sepanjang masa',
        ], false);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertIsString($css);
        $posDonatur = strpos($css, '/* Donatur */');
        $this->assertNotFalse($posDonatur);
        $bagianDonatur = substr($css, $posDonatur);

        $this->assertMatchesRegularExpression('/\.donatur-kanan\s*\{[^}]*display:\s*contents\s*;/s', $bagianDonatur);
        $this->assertMatchesRegularExpression('/\.donatur-ringkas\s*\{[^}]*order:\s*1\s*;/s', $bagianDonatur);
        $this->assertMatchesRegularExpression('/\.donatur-kiri\s*\{[^}]*order:\s*2\s*;/s', $bagianDonatur);
        $this->assertMatchesRegularExpression('/\.donatur-catatan\s*\{[^}]*order:\s*3\s*;/s', $bagianDonatur);

        $posDesktop = strpos($bagianDonatur, '@media (min-width: 1080px)');
        $this->assertNotFalse($posDesktop);
        $cssDesktop = substr($bagianDonatur, $posDesktop);
        $this->assertMatchesRegularExpression('/\.donatur-kiri\s*\{(?=[^}]*grid-column:\s*1\s*;)(?=[^}]*grid-row:\s*1\s*;)[^}]*\}/s', $cssDesktop);
        $this->assertMatchesRegularExpression('/\.donatur-kanan\s*\{(?=[^}]*display:\s*block\s*;)(?=[^}]*grid-column:\s*2\s*;)(?=[^}]*grid-row:\s*1\s*;)(?=[^}]*position:\s*sticky\s*;)[^}]*\}/s', $cssDesktop);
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

        // Pertama: 3 kali di November (Rp30.000), terakhir 30 Nov 2026 14:05.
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

        // Semua panel Per bulan dirender untuk pindah tab di klien; panel tidak aktif bertanda hidden="until-found".
        $halamanTerbaru = $this->get(route('donatur'))->assertOk();
        $htmlTerbaru = $halamanTerbaru->getContent();

        $halamanTerbaru
            ->assertSee('id="tab-terbaru"', false)
            ->assertSee('id="tab-terbesar"', false)
            ->assertSee('id="tab-rutin"', false)
            ->assertSee('Hari ini, 14:05')
            ->assertSee('Hamba Allah')
            ->assertDontSee('Jamaah Oktober Saja')
            ->assertDontSee('Jamaah Tersembunyi')
            ->assertDontSee('sm:grid-cols-3', false)
            ->assertDontSee('<ol start="4"', false);

        $panelTerbaru = $this->isiPanel($htmlTerbaru, 'panel-terbaru');
        $this->assertStringContainsString('Jamaah Peringkat Satu', $panelTerbaru);
        $this->assertStringContainsString('Rp10.000', $panelTerbaru);
        $this->assertStringContainsString('Hari ini, 14:05', $panelTerbaru);
        $this->assertStringContainsString('Hamba Allah', $panelTerbaru);
        $this->assertStringNotContainsString('08:00', $panelTerbaru);
        $this->assertStringNotContainsString('1 sedekah', $panelTerbaru);

        $panelTerbesar = $this->isiPanel($htmlTerbaru, 'panel-terbesar');
        $this->assertStringContainsString('Jamaah Peringkat Dua', $panelTerbesar);
        $this->assertStringContainsString('Rp120.000', $panelTerbesar);
        $this->assertStringContainsString('Rp75.000', $panelTerbesar);
        $this->assertStringContainsString('Rp30.000', $panelTerbesar);
        $this->assertStringContainsString('Rp25.000', $panelTerbesar);
        $this->assertStringContainsString('1 sedekah', $panelTerbesar);
        $this->assertStringContainsString('Rp15.000', $panelTerbesar);

        $panelRutin = $this->isiPanel($htmlTerbaru, 'panel-rutin');
        $this->assertStringContainsString('Jamaah Peringkat Satu', $panelRutin);
        $this->assertStringContainsString('3 kali', $panelRutin);
        $this->assertStringContainsString('2 kali', $panelRutin);
        $this->assertStringContainsString('1 kali', $panelRutin);
        $this->assertStringContainsString('1 sedekah', $panelRutin);
        $xpathRutin = $this->buatXpath($panelRutin);
        $nomorRutin = array_map(
            static fn (DOMNode $node): string => trim($node->textContent),
            iterator_to_array($xpathRutin->query('//ol/li[not(contains(@class, "donatur-ha"))]//span[contains(@class, "donatur-no")]')),
        );
        $this->assertSame(['1', '2', '2', '4'], $nomorRutin);

        // Periode sepanjang masa menyertakan Oktober.
        $this->get(route('donatur', ['tab' => 'terbesar', 'periode' => 'semua']))
            ->assertOk()
            ->assertSee('Jamaah Oktober Saja')
            ->assertSee('Rp500.000')
            ->assertSee('Sedekah terbesar sepanjang masa');

        // Nilai tab dan periode tidak valid jatuh ke bawaan (terbaru dan Per bulan).
        $ngawur = $this->get(route('donatur', ['tab' => 'ngawur', 'periode' => 'ngawur']))->assertOk();
        $ngawur->assertDontSee('Jamaah Oktober Saja');
        $xpathNgawur = $this->buatXpath($ngawur->getContent());
        $this->assertSame('true', $xpathNgawur->query("//*[@id='tab-terbaru']")->item(0)?->attributes?->getNamedItem('aria-selected')?->nodeValue);
        $this->assertNull($xpathNgawur->query("//*[@id='panel-terbaru']")->item(0)?->attributes?->getNamedItem('hidden'));
        $this->assertMatchesRegularExpression('/<a\b(?=[^>]*aria-current="true")[^>]*>\s*Per bulan\s*<\/a>/s', $ngawur->getContent());

        // Pengguna login juga tidak melihat "Posisi Anda".
        $this->actingAs($pertama)
            ->get(route('donatur', ['tab' => 'rutin']))
            ->assertOk()
            ->assertDontSee('Posisi Anda');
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

        $xpath = $this->buatXpath($htmlTerbaru);

        $this->assertSame(1, $xpath->query("//*[@id='panel-terbaru']//ul")->length);
        $this->assertSame(0, $xpath->query("//*[@id='panel-terbaru']//ol")->length);
        $this->assertSame(0, $xpath->query("//*[@id='panel-terbaru']//*[contains(@class, 'donatur-no')]")->length);

        $barisTerbaru = $xpath->query("//*[@id='panel-terbaru']//ul/li");
        $this->assertSame(2, $barisTerbaru->length);
        $this->assertStringStartsWith('Jamaah Kedua', trim($barisTerbaru->item(0)->textContent));
        $this->assertStringStartsWith('Jamaah Pertama', trim($barisTerbaru->item(1)->textContent));

        // Tab Terbesar dan Paling rutin memakai daftar bernomor polos (<ol class="donatur-daftar donatur-urut">).
        $panelTerbesar = $this->isiPanel($htmlTerbaru, 'panel-terbesar');
        $xpathTerbesar = $this->buatXpath($panelTerbesar);
        $this->assertSame(1, $xpathTerbesar->query('//ol[contains(@class, "donatur-urut")]')->length);
        $this->assertSame('1', trim($xpathTerbesar->query('//ol/li[1]//span[contains(@class, "donatur-no")]')->item(0)->textContent));
        $this->assertSame('2', trim($xpathTerbesar->query('//ol/li[2]//span[contains(@class, "donatur-no")]')->item(0)->textContent));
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

    private function buatXpath(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($dom);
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

    /**
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function barisTerbaru(string $panelHtml): array
    {
        $xpath = $this->buatXpath($panelHtml);
        $hasil = [];

        foreach ($xpath->query('//ul/li') as $li) {
            $hasil[] = [
                (string) $xpath->evaluate('normalize-space(.//span[contains(@class, "donatur-nama")]/text()[1])', $li),
                (string) $xpath->evaluate('normalize-space(.//span[contains(@class, "donatur-nama")]/small)', $li),
                (string) $xpath->evaluate('normalize-space(.//span[contains(@class, "donatur-rp")])', $li),
            ];
        }

        return $hasil;
    }
}

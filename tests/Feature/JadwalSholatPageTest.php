<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\PengaturanJadwalSholat;
use App\Models\Setting;
use App\Models\User;
use App\Support\JadwalSholat;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMXPath;
use Filament\Forms\Components\TextInput;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class JadwalSholatPageTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_page_shows_today(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-23 08:00', 'Asia/Jakarta'));

        Setting::put('jadwal_sholat.koreksi', [
            'subuh' => 0,
            'terbit' => 0,
            'dzuhur' => 0,
            'ashar' => 0,
            'maghrib' => 0,
            'isya' => 0,
        ]);

        $response = $this->get('/prayer-times');

        $response->assertOk();
        $this->assertSame(url('/prayer-times'), route('jadwal-sholat'));
        $response->assertSee('<title>Jadwal Sholat — Masjid Bukit Palma</title>', false);
        $response->assertSee('<h1>Jadwal Sholat</h1>', false);
        $response->assertSee(config('masjid.nama').', Surabaya · WIB');

        foreach (['Imsak', 'Subuh', 'Terbit', 'Zuhur', 'Asar', 'Maghrib', 'Isya'] as $waktu) {
            $response->assertSee($waktu);
        }

        $response->assertDontSee('Dzuhur');
        $response->assertDontSee('Ashar');

        $content = $response->getContent();

        $this->assertTrue(
            str_contains($content, '11:16') || str_contains($content, '11:17'),
            'Jadwal dzuhur 2026-11-23 tanpa koreksi harus menampilkan 11:16 atau 11:17.',
        );
        $response->assertSee('<table aria-labelledby="judul-bulan"', false);
        $response->assertSee('scope="col"', false);
        $response->assertSee('scope="row"', false);
        $this->assertSame(1, substr_count($content, 'aria-current="date"'));
        $this->assertMatchesRegularExpression(
            '/<tr\b[^>]*aria-current="date"[^>]*>.*?23\b.*?<\/tr>/s',
            $content,
        );

        $xpath = $this->xpathDariHtml($content);

        $akar = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' jadwal ')]")->item(0);
        $this->assertNotNull($akar);
        $xData = $akar->attributes?->getNamedItem('x-data')?->nodeValue ?? '';
        $this->assertSame(1, preg_match("/^jadwalSholat\(JSON\.parse\('(.*)'\)\)$/", $xData, $cocokJs));
        $dataJs = json_decode(
            (string) json_decode('"'.$cocokJs[1].'"', true, 512, JSON_THROW_ON_ERROR),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        $this->assertSame('2026-11-23', $dataJs['hariIni']);
        $this->assertCount(7, $dataJs['hari']);
        $this->assertSame('2026-11-23', $dataJs['hari'][0]['tanggal']);
        $this->assertSame(
            ['imsak', 'subuh', 'terbit', 'zuhur', 'asar', 'maghrib', 'isya'],
            array_keys($dataJs['hari'][0]['jadwal']),
        );

        $panelHari = $xpath->query("//section[contains(concat(' ', normalize-space(@class), ' '), ' jadwal-hari ')]");
        $this->assertNotFalse($panelHari);
        $this->assertSame(7, $panelHari->length);

        $panelTerbuka = $xpath->query("//section[contains(concat(' ', normalize-space(@class), ' '), ' jadwal-hari ') and not(@hidden)]");
        $this->assertNotFalse($panelTerbuka);
        $this->assertSame(1, $panelTerbuka->length);
        $this->assertSame('2026-11-23', $panelTerbuka->item(0)?->attributes?->getNamedItem('data-tanggal')?->nodeValue);

        $judulHariIni = $xpath->query('.//h2', $panelTerbuka->item(0))->item(0);
        $this->assertNotNull($judulHariIni);
        $this->assertStringContainsString('Senin, 23 November', $judulHariIni->textContent);
        $this->assertSame('Hari ini', trim((string) $xpath->query('.//h2/span', $panelTerbuka->item(0))->item(0)?->textContent));

        $panelBesok = $xpath->query("//section[@data-tanggal='2026-11-24']")->item(0);
        $this->assertNotNull($panelBesok);
        $this->assertSame('Besok', trim((string) $xpath->query('.//h2/span', $panelBesok)->item(0)?->textContent));

        $panelLusa = $xpath->query("//section[@data-tanggal='2026-11-25']")->item(0);
        $this->assertNotNull($panelLusa);
        $this->assertSame(0, $xpath->query('.//h2/span', $panelLusa)->length);

        $daftarWaktu = $xpath->query(".//ol[contains(concat(' ', normalize-space(@class), ' '), ' jadwal-waktu ')]/li", $panelTerbuka->item(0));
        $this->assertNotFalse($daftarWaktu);
        $this->assertSame(7, $daftarWaktu->length);

        $kunciDiharapkan = ['imsak', 'subuh', 'terbit', 'dzuhur', 'ashar', 'maghrib', 'isya'];
        foreach ($kunciDiharapkan as $i => $kunci) {
            $item = $daftarWaktu->item($i);
            $this->assertNotNull($item);
            $this->assertSame($kunci, $item->attributes?->getNamedItem('data-waktu')?->nodeValue);
            $this->assertMatchesRegularExpression('/^\d{2}:\d{2}$/', (string) $item->attributes?->getNamedItem('data-jam')?->nodeValue);

            $kelasItem = ' '.trim((string) $item->attributes?->getNamedItem('class')?->nodeValue).' ';
            if (in_array($kunci, ['imsak', 'terbit'], true)) {
                $this->assertStringContainsString(' tambahan ', $kelasItem);
            } else {
                $this->assertStringNotContainsString(' tambahan ', $kelasItem);
            }

            $this->assertSame(1, $xpath->query(".//span[@class='lampu' and @aria-hidden='true']", $item)->length);
            $this->assertSame(1, $xpath->query(".//span[@class='sisa' and @hidden]", $item)->length);
            $this->assertSame(1, $xpath->query(".//time[contains(concat(' ', normalize-space(@class), ' '), ' jam-w ') and contains(concat(' ', normalize-space(@class), ' '), ' angka ')]", $item)->length);
        }
    }

    public function test_strip_tujuh_hari_menyeberang_tahun(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 08:00', 'Asia/Jakarta'));

        $response = $this->get('/prayer-times');
        $response->assertOk();

        $xpath = $this->xpathDariHtml($response->getContent());
        $tombol = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' jadwal-strip ') and @role='group' and @aria-label='Pilih tanggal']//button[@type='button']");
        $this->assertNotFalse($tombol);
        $this->assertSame(7, $tombol->length);

        $tanggalDiharapkan = [
            '2026-12-28' => '28',
            '2026-12-29' => '29',
            '2026-12-30' => '30',
            '2026-12-31' => '31',
            '2027-01-01' => '1',
            '2027-01-02' => '2',
            '2027-01-03' => '3',
        ];

        $indeks = 0;
        foreach ($tanggalDiharapkan as $tanggal => $angkaHari) {
            $btn = $tombol->item($indeks);
            $this->assertNotNull($btn);
            $this->assertSame($tanggal, $btn->attributes?->getNamedItem('data-tanggal')?->nodeValue);
            $this->assertSame($indeks === 0 ? 'true' : 'false', $btn->attributes?->getNamedItem('aria-pressed')?->nodeValue);

            $kelas = ' '.trim((string) $btn->attributes?->getNamedItem('class')?->nodeValue).' ';
            $labelAria = (string) $btn->attributes?->getNamedItem('aria-label')?->nodeValue;

            if ($indeks === 0) {
                $this->assertStringContainsString(' kini ', $kelas);
                $this->assertStringEndsWith(', hari ini', $labelAria);
            } else {
                $this->assertStringNotContainsString(' kini ', $kelas);
                $this->assertStringNotContainsString(', hari ini', $labelAria);
            }

            $this->assertSame(1, $xpath->query(".//span[@class='h']", $btn)->length);
            $angkaNode = $xpath->query(".//span[contains(concat(' ', normalize-space(@class), ' '), ' t ') and contains(concat(' ', normalize-space(@class), ' '), ' angka ')]", $btn)->item(0);
            $this->assertNotNull($angkaNode);
            $this->assertSame($angkaHari, trim($angkaNode->textContent));

            $indeks++;
        }

        $jadwalTahunBaru = JadwalSholat::hari(CarbonImmutable::parse('2027-01-01', 'Asia/Jakarta'));
        $panelTahunBaru = $xpath->query("//section[contains(concat(' ', normalize-space(@class), ' '), ' jadwal-hari ') and @data-tanggal='2027-01-01']")->item(0);
        $this->assertNotNull($panelTahunBaru);
        $this->assertNotNull($panelTahunBaru->attributes?->getNamedItem('hidden'));
        $this->assertSame(
            $jadwalTahunBaru['subuh'],
            $xpath->query(".//li[@data-waktu='subuh']", $panelTahunBaru)->item(0)?->attributes?->getNamedItem('data-jam')?->nodeValue,
        );
        $this->assertSame(
            $jadwalTahunBaru['isya'],
            $xpath->query(".//li[@data-waktu='isya']", $panelTahunBaru)->item(0)?->attributes?->getNamedItem('data-jam')?->nodeValue,
        );
    }

    public function test_jumat_menamai_zuhur_jumat(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-03 08:00', 'Asia/Jakarta'));

        $response = $this->get('/prayer-times');
        $response->assertOk();
        $response->assertDontSee('Dzuhur');
        $response->assertDontSee('Ashar');

        $xpath = $this->xpathDariHtml($response->getContent());

        $zuhurKamis = $xpath->query("//section[@data-tanggal='2026-12-03']//li[@data-waktu='dzuhur']//span[@class='nama-w']")->item(0);
        $this->assertNotNull($zuhurKamis);
        $this->assertSame('Zuhur', trim($zuhurKamis->textContent));

        $zuhurJumat = $xpath->query("//section[@data-tanggal='2026-12-04']//li[@data-waktu='dzuhur']//span[@class='nama-w']")->item(0);
        $this->assertNotNull($zuhurJumat);
        $this->assertSame('Jumat', trim($zuhurJumat->textContent));

        $headerTabel = $xpath->query("//table[@aria-labelledby='judul-bulan']//thead//th");
        $this->assertNotFalse($headerTabel);
        $namaKolom = [];
        foreach ($headerTabel as $th) {
            $namaKolom[] = trim($th->textContent);
        }
        $this->assertSame(['Tanggal', 'Imsak', 'Subuh', 'Terbit', 'Zuhur', 'Asar', 'Maghrib', 'Isya'], $namaKolom);

        $barisJumat = $xpath->query("//table[@aria-labelledby='judul-bulan']//tbody/tr[.//button[@aria-controls='rinci-2026-12-04']]")->item(0);
        $this->assertNotNull($barisJumat);
        $this->assertStringContainsString(' jumat ', ' '.trim((string) $barisJumat->attributes?->getNamedItem('class')?->nodeValue).' ');

        $barisLalu = $xpath->query("//table[@aria-labelledby='judul-bulan']//tbody/tr[.//button[@aria-controls='rinci-2026-12-02']]")->item(0);
        $this->assertNotNull($barisLalu);
        $this->assertStringContainsString(' lalu ', ' '.trim((string) $barisLalu->attributes?->getNamedItem('class')?->nodeValue).' ');
    }

    public function test_bulan_query_valid_dan_batas(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-03 08:00', 'Asia/Jakarta'));

        $februari = $this->get('/prayer-times?bulan=2027-02');
        $februari->assertOk();
        $xpathFeb = $this->xpathDariHtml($februari->getContent());
        $this->assertSame('Februari 2027', trim((string) $xpathFeb->query("//*[@id='judul-bulan']")->item(0)?->textContent));
        $this->assertStringContainsString('Jadwal Sholat Februari 2027 · WIB', (string) $xpathFeb->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' jadwal-cetak-kepala ')]")->item(0)?->textContent);
        $this->assertSame(0, $xpathFeb->query("//*[@aria-current='date']")->length);

        $tautanSebelum = $xpathFeb->query("//nav[@aria-label='Bulan lain']//a[@href='?bulan=2027-01' and contains(concat(' ', normalize-space(@class), ' '), ' pil ')]")->item(0);
        $this->assertNotNull($tautanSebelum);
        $this->assertNotNull($tautanSebelum->attributes?->getNamedItem('wire:navigate'));
        $this->assertSame('Jadwal Januari 2027', $tautanSebelum->attributes?->getNamedItem('aria-label')?->nodeValue);
        $this->assertStringContainsString('Januari', $tautanSebelum->textContent);

        $tautanSesudah = $xpathFeb->query("//nav[@aria-label='Bulan lain']//a[@href='?bulan=2027-03' and contains(concat(' ', normalize-space(@class), ' '), ' pil ')]")->item(0);
        $this->assertNotNull($tautanSesudah);
        $this->assertNotNull($tautanSesudah->attributes?->getNamedItem('wire:navigate'));
        $this->assertSame('Jadwal Maret 2027', $tautanSesudah->attributes?->getNamedItem('aria-label')?->nodeValue);
        $this->assertStringContainsString('Maret', $tautanSesudah->textContent);

        $lewatAtas = $this->get('/prayer-times?bulan=2028-06');
        $lewatAtas->assertOk();
        $xpathAtas = $this->xpathDariHtml($lewatAtas->getContent());
        $this->assertSame('Desember 2027', trim((string) $xpathAtas->query("//*[@id='judul-bulan']")->item(0)?->textContent));
        $this->assertSame(1, $xpathAtas->query("//nav[@aria-label='Bulan lain']//a[@href='?bulan=2027-11']")->length);
        $spanMatiAtas = $xpathAtas->query("//nav[@aria-label='Bulan lain']//span[contains(concat(' ', normalize-space(@class), ' '), ' pil ') and @aria-disabled='true']")->item(0);
        $this->assertNotNull($spanMatiAtas);
        $this->assertStringContainsString('Januari', $spanMatiAtas->textContent);
        $this->assertSame(0, $xpathAtas->query("//nav[@aria-label='Bulan lain']//a[@href='?bulan=2028-01']")->length);

        $lewatBawah = $this->get('/prayer-times?bulan=2024-01');
        $lewatBawah->assertOk();
        $xpathBawah = $this->xpathDariHtml($lewatBawah->getContent());
        $this->assertSame('Desember 2025', trim((string) $xpathBawah->query("//*[@id='judul-bulan']")->item(0)?->textContent));
        $spanMatiBawah = $xpathBawah->query("//nav[@aria-label='Bulan lain']//span[contains(concat(' ', normalize-space(@class), ' '), ' pil ') and @aria-disabled='true']")->item(0);
        $this->assertNotNull($spanMatiBawah);
        $this->assertStringContainsString('November', $spanMatiBawah->textContent);

        foreach (['/prayer-times?bulan=abc', '/prayer-times?bulan=2026-13', '/prayer-times?bulan='] as $urlSampah) {
            $respSampah = $this->get($urlSampah);
            $respSampah->assertOk();
            $xpathSampah = $this->xpathDariHtml($respSampah->getContent());
            $this->assertSame('Desember 2026', trim((string) $xpathSampah->query("//*[@id='judul-bulan']")->item(0)?->textContent));
        }
    }

    public function test_bulan_berakhiran_baris_baru_menampilkan_bulan_berjalan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-03 08:00', 'Asia/Jakarta'));

        $komponen = Livewire::test('pages::jadwal-sholat')
            ->set('bulan', "2027-01\n")
            ->assertOk()
            ->assertSet('bulan', "2027-01\n");

        $xpath = $this->xpathDariHtml($komponen->html());
        $this->assertSame('Desember 2026', trim((string) $xpath->query("//*[@id='judul-bulan']")->item(0)?->textContent));
    }

    public function test_tabel_baris_rinci_dan_cara_hitung(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-03 08:00', 'Asia/Jakarta'));

        $response = $this->get('/prayer-times');
        $response->assertOk();

        $xpath = $this->xpathDariHtml($response->getContent());
        $jadwalBulan = JadwalSholat::bulan(2026, 12);

        foreach ($jadwalBulan as $tanggal => $jadwal) {
            $tombolTanggal = $xpath->query("//table[@aria-labelledby='judul-bulan']//th[@scope='row']/button[@type='button' and contains(concat(' ', normalize-space(@class), ' '), ' tgl-btn ') and @aria-expanded='false' and @aria-controls='rinci-{$tanggal}']")->item(0);
            $this->assertNotNull($tombolTanggal, "Tombol tanggal untuk {$tanggal} tidak ditemukan.");

            $barisRinci = $xpath->query("//tr[contains(concat(' ', normalize-space(@class), ' '), ' jadwal-rinci ') and @id='rinci-{$tanggal}' and @hidden]/td[@colspan='6']")->item(0);
            $this->assertNotNull($barisRinci, "Baris rinci untuk {$tanggal} tidak ditemukan.");
            $teksRinci = preg_replace('/\s+/', ' ', trim($barisRinci->textContent));
            $this->assertSame("Imsak {$jadwal['imsak']} · Terbit {$jadwal['terbit']}", $teksRinci);
        }

        $kolomEkstra = $xpath->query("//table[@aria-labelledby='judul-bulan']//thead//th[contains(concat(' ', normalize-space(@class), ' '), ' ekstra ')]");
        $this->assertNotFalse($kolomEkstra);
        $this->assertSame(2, $kolomEkstra->length);

        $response->assertSee('Ketuk tanggal untuk melihat Imsak dan Terbit.');
        $response->assertSee(
            'Dihitung untuk lokasi '.config('masjid.nama')." (Subuh 20°, Isya 18°, Asar mazhab Syafi'i), sudah disesuaikan pengurus.",
            false,
        );

        $tombolCetak = $xpath->query("//button[@type='button' and contains(concat(' ', normalize-space(@class), ' '), ' pil ') and @data-cetak]")->item(0);
        $this->assertNotNull($tombolCetak);
        $this->assertStringContainsString('Cetak', $tombolCetak->textContent);
        $this->assertSame(1, $xpath->query('.//svg', $tombolCetak)->length);
        $response->assertDontSee('jadwal-pil', false);

        $kepalaCetak = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' jadwal-cetak-kepala ')]")->item(0);
        $this->assertNotNull($kepalaCetak);
        $this->assertStringContainsString('images/logo-mbp.webp', (string) $xpath->query('.//img/@src', $kepalaCetak)->item(0)?->nodeValue);
        $this->assertStringContainsString(config('masjid.nama'), $kepalaCetak->textContent);
        $this->assertStringContainsString('Jadwal Sholat Desember 2026 · WIB', $kepalaCetak->textContent);
    }

    public function test_beranda_shows_today_summary(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-23 08:00', 'Asia/Jakarta'));

        Setting::put('jadwal_sholat.koreksi', [
            'subuh' => 0,
            'terbit' => 0,
            'dzuhur' => 0,
            'ashar' => 0,
            'maghrib' => 0,
            'isya' => 0,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Lima waktu sholat hari ini');
        $response->assertSee('Subuh');
        $response->assertSee('Zuhur');
        $response->assertSee('href="'.route('jadwal-sholat').'"', false);

        $content = $response->getContent();

        $this->assertTrue(
            str_contains($content, '11:16') || str_contains($content, '11:17'),
            'Ringkasan dzuhur di beranda untuk 2026-11-23 tanpa koreksi harus menampilkan 11:16 atau 11:17.',
        );
    }

    public function test_admin_can_save_koreksi(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-23 08:00', 'Asia/Jakarta'));

        $admin = User::factory()->withRoles(Role::Admin)->create();

        $this->actingAs($admin)
            ->get(PengaturanJadwalSholat::getUrl())
            ->assertOk()
            ->assertSee('Pengaturan Jadwal Sholat');

        Livewire::actingAs($admin)
            ->test(PengaturanJadwalSholat::class)
            ->assertOk()
            ->fillForm([
                'subuh' => 3,
                'terbit' => -1,
                'dzuhur' => 5,
                'ashar' => 4,
                'maghrib' => 2,
                'isya' => 1,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame([
            'subuh' => 3,
            'terbit' => -1,
            'dzuhur' => 5,
            'ashar' => 4,
            'maghrib' => 2,
            'isya' => 1,
        ], Setting::get('jadwal_sholat.koreksi'));

        $jadwal = JadwalSholat::hari(CarbonImmutable::parse('2026-11-23', 'Asia/Jakarta'));
        $this->assertContains($jadwal['dzuhur'], ['11:20', '11:21', '11:22']);

        $this->get('/prayer-times')
            ->assertOk()
            ->assertSee($jadwal['dzuhur']);
    }

    public function test_koreksi_out_of_range_rejected(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create();

        Livewire::actingAs($admin)
            ->test(PengaturanJadwalSholat::class)
            ->fillForm([
                'subuh' => 31,
                'terbit' => 0,
                'dzuhur' => 0,
                'ashar' => 0,
                'maghrib' => 0,
                'isya' => 0,
            ])
            ->call('save')
            ->assertHasFormErrors(['subuh' => 'max'])
            ->assertNotNotified();

        Livewire::actingAs($admin)
            ->test(PengaturanJadwalSholat::class)
            ->fillForm([
                'subuh' => 0,
                'terbit' => 0,
                'dzuhur' => -31,
                'ashar' => 0,
                'maghrib' => 0,
                'isya' => 0,
            ])
            ->call('save')
            ->assertHasFormErrors(['dzuhur' => 'min'])
            ->assertNotNotified();

        $this->assertNull(Setting::get('jadwal_sholat.koreksi'));
    }

    public function test_non_admin_cannot_open_setting_page(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();

        $this->actingAs($bendahara)
            ->get(PengaturanJadwalSholat::getUrl())
            ->assertForbidden();

        Livewire::actingAs($bendahara)
            ->test(PengaturanJadwalSholat::class)
            ->assertForbidden();
    }

    public function test_penjelasan_tanpa_istilah(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create();

        Livewire::actingAs($admin)
            ->test(PengaturanJadwalSholat::class)
            ->assertOk()
            ->assertDontSee('ihtiyat')
            ->assertSee('Tambah menit agar waktu yang tampil lebih lambat, atau tulis angka minus agar lebih awal. Batasnya -30 sampai 30 menit.')
            ->assertSee('Dibuat lebih awal agar batas akhir waktu Subuh aman.');
    }

    public function test_jadwal_hari_ini_tampil(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-23 08:00', 'Asia/Jakarta'));

        $admin = User::factory()->withRoles(Role::Admin)->create();
        $awal = JadwalSholat::hari(CarbonImmutable::now('Asia/Jakarta'));

        $komponen = Livewire::actingAs($admin)
            ->test(PengaturanJadwalSholat::class)
            ->assertOk()
            ->assertSee('Jadwal hari ini')
            ->assertSee("Subuh {$awal['subuh']}")
            ->assertSee("Imsak {$awal['imsak']} · Subuh {$awal['subuh']} · Terbit {$awal['terbit']} · Zuhur {$awal['dzuhur']} · Asar {$awal['ashar']} · Maghrib {$awal['maghrib']} · Isya {$awal['isya']}")
            ->assertFormFieldExists('dzuhur', fn (TextInput $field): bool => $field->getLabel() === 'Zuhur')
            ->assertFormFieldExists('ashar', fn (TextInput $field): bool => $field->getLabel() === 'Asar')
            ->assertDontSee('Dzuhur')
            ->assertDontSee('Ashar');

        $komponen
            ->fillForm([
                'subuh' => 10,
                'terbit' => JadwalSholat::DEFAULT_KOREKSI['terbit'],
                'dzuhur' => JadwalSholat::DEFAULT_KOREKSI['dzuhur'],
                'ashar' => JadwalSholat::DEFAULT_KOREKSI['ashar'],
                'maghrib' => JadwalSholat::DEFAULT_KOREKSI['maghrib'],
                'isya' => JadwalSholat::DEFAULT_KOREKSI['isya'],
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $sesudah = JadwalSholat::hari(CarbonImmutable::now('Asia/Jakarta'));
        $this->assertNotSame($awal['subuh'], $sesudah['subuh']);

        $komponen
            ->assertSee("Subuh {$sesudah['subuh']}")
            ->assertSee("Imsak {$sesudah['imsak']} · Subuh {$sesudah['subuh']} · Terbit {$sesudah['terbit']} · Zuhur {$sesudah['dzuhur']} · Asar {$sesudah['ashar']} · Maghrib {$sesudah['maghrib']} · Isya {$sesudah['isya']}")
            ->assertDontSee("Subuh {$awal['subuh']}");
    }

    private function xpathDariHtml(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($dom);
    }
}

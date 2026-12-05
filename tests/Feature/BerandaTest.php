<?php

namespace Tests\Feature;

use App\Enums\JenisKegiatan;
use App\Enums\Role;
use App\Enums\StatusSedekahQris;
use App\Filament\Pages\Dasbor\Sedekah;
use App\Models\Dana;
use App\Models\Kabar;
use App\Models\Kampanye;
use App\Models\Kegiatan;
use App\Models\KegiatanLibur;
use App\Models\Rekening;
use App\Models\SedekahQris;
use App\Models\Setting;
use App\Models\User;
use App\Support\JadwalSholat;
use App\Support\Keuangan;
use App\Support\LaporanBulanan;
use App\Support\Rupiah;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\KeuanganContohSeeder;
use DOMDocument;
use DOMXPath;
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
        $response->assertSee('Menuju Asar');
        $response->assertSee('1 jam 12 menit lagi');
        $this->assertMatchesRegularExpression(
            '/<li\b[^>]*aria-current="time"[^>]*>.*?Asar.*?'.preg_quote($ashar, '/').'.*?<\/li>/s',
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
        $response->assertSee('Menuju Subuh besok');
        $response->assertSee(JadwalSholat::hari($besok)['subuh']);
    }

    public function test_hari_jumat_zuhur_menjadi_jumat(): void
    {
        $hari = CarbonImmutable::parse('2026-11-27', 'Asia/Jakarta');
        $zuhur = JadwalSholat::hari($hari)['dzuhur'];
        Carbon::setTestNow(CarbonImmutable::parse('2026-11-27 10:00', 'Asia/Jakarta'));

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Menuju Jumat');
        $this->assertSame(
            1,
            preg_match('/<ol\b[^>]*class="[^"]*\blima-waktu\b[^"]*"[^>]*>(.*?)<\/ol>/s', $response->getContent(), $daftar),
        );
        $this->assertStringContainsString('Jumat', $daftar[1]);
        $this->assertStringContainsString($zuhur, $daftar[1]);
        $this->assertStringNotContainsString('Zuhur', $daftar[1]);
    }

    public function test_waktu_yang_lewat_ditandai(): void
    {
        Carbon::setTestNow(CarbonImmutable::parse('2026-11-23 15:00', 'Asia/Jakarta'));

        $response = $this->get('/');

        $response->assertOk();
        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<li\b[^>]*class="[^"]*\blewat\b[^"]*"[^>]*>\s*Subuh\b/s', $html);
        $this->assertMatchesRegularExpression('/<li\b[^>]*class="[^"]*\blewat\b[^"]*"[^>]*>\s*Zuhur\b/s', $html);
    }

    public function test_data_langit_untuk_js(): void
    {
        $hari = CarbonImmutable::parse('2026-11-23', 'Asia/Jakarta');
        $jadwal = JadwalSholat::hari($hari);
        $subuhBesok = JadwalSholat::hari($hari->addDay())['subuh'];
        Carbon::setTestNow(CarbonImmutable::parse('2026-11-23 13:30', 'Asia/Jakarta'));

        $response = $this->get('/');

        $response->assertOk();
        $this->assertSame(
            1,
            preg_match('/<div\b[^>]*class="[^"]*\blangit\b[^"]*"[^>]*\bx-data="([^"]*)"/s', $response->getContent(), $cocok),
        );
        $atribut = html_entity_decode($cocok[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $this->assertStringStartsWith('atapSujud(', $atribut);
        $this->assertStringContainsString($jadwal['terbit'], $atribut);
        $this->assertStringContainsString($subuhBesok, $atribut);
        $this->assertStringContainsString('2026-11-23', $atribut);
    }

    public function test_jam_sekarang_dirender_server(): void
    {
        Carbon::setTestNow(CarbonImmutable::parse('2026-11-23 13:30', 'Asia/Jakarta'));

        $response = $this->get('/');

        $response->assertOk();
        $this->assertMatchesRegularExpression('/<time\b[^>]*>13:30<\/time>/', $response->getContent());
    }

    public function test_daftar_lima_waktu_mempertahankan_semantik_daftar(): void
    {
        Carbon::setTestNow(CarbonImmutable::parse('2026-11-23 13:30', 'Asia/Jakarta'));

        $response = $this->get('/');

        $response->assertOk();
        $this->assertMatchesRegularExpression(
            '/<ol\b(?=[^>]*\sclass="[^"]*\blima-waktu\b[^"]*")(?=[^>]*\srole="list")(?=[^>]*\saria-label="Lima waktu sholat hari ini")[^>]*>/',
            $response->getContent(),
        );
    }

    public function test_waktu_yang_lewat_memakai_warna_redup_tanpa_opacity(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertIsString($css);
        $this->assertDoesNotMatchRegularExpression(
            '/\.titik\.lewat(?![:\w-])[^{};]*\{[^}]*\bopacity\s*:/',
            $css,
        );
        $this->assertMatchesRegularExpression(
            '/\.titik\.lewat(?:\s*,[^{};]*)?\s*\{[^}]*color:\s*var\(--color-redup\)\s*;/',
            $css,
        );
        $this->assertMatchesRegularExpression(
            '/\.titik\.lewat\s+b(?:\s*,[^{};]*)?\s*\{[^}]*color:\s*var\(--color-redup\)\s*;/',
            $css,
        );
        $this->assertMatchesRegularExpression(
            '/\.titik\.lewat::before\s*\{[^}]*background:\s*var\(--color-emas\)\s*;[^}]*opacity:\s*0\.8\s*;/',
            $css,
        );
    }

    public function test_tanggal_di_langit_memakai_warna_penuh_tanpa_color_mix(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertIsString($css);
        $this->assertMatchesRegularExpression('/\.jam\s+\.tanggal\s*\{[^}]*\}/', $css);
        $this->assertDoesNotMatchRegularExpression(
            '/\.jam\s+\.tanggal\s*\{[^}]*\bcolor-mix\s*\(/',
            $css,
        );
    }

    public function test_pintasan_tampil_selama_bilah_bawah_tampil(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        // Bilah bawah hilang di 1080 px; pintasan harus ada di semua lebar yang memakai bilah (HP dan tablet).
        $this->assertMatchesRegularExpression('/@media \(min-width: 1080px\) \{[^@]*\.bilah \{\s*display: none;/', $css);
        $this->assertMatchesRegularExpression('/@media \(max-width: 1079px\) \{\s*\.pintas \{[^}]*display: grid;[^}]*grid-column: 1 \/ -1;/', $css);
        $this->assertDoesNotMatchRegularExpression('/@media \(max-width: 719px\) \{\s*\.pintas \{/', $css);
    }

    public function test_pita_sedekah_terang_di_mode_terang_dan_gelap_di_mode_gelap(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertIsString($css);

        $tanpaKomentar = (string) preg_replace('/\/\*.*?\*\//s', '', $css);

        $this->assertSame(
            1,
            preg_match('/^\.sedekah\s*\{([^}]*)\}/m', $tanpaKomentar, $blokSedekah),
        );

        $isiSedekah = $blokSedekah[1];

        $this->assertMatchesRegularExpression(
            '/--pita:\s*light-dark\(color-mix\(in srgb,\s*var\(--lantai,\s*#e9e5de\)\s*40%,\s*#fbfaf7\),\s*#1f2129\)\s*;/',
            $isiSedekah,
        );
        $this->assertMatchesRegularExpression('/\bbackground:\s*var\(--pita\)\s*;/', $isiSedekah);
        $this->assertMatchesRegularExpression(
            '/\bborder:\s*1px\s+solid\s+light-dark\(\s*rgb\(16 33 58 \/ 0\.1\)\s*,\s*transparent\s*\)\s*;/',
            $isiSedekah,
        );
        $this->assertMatchesRegularExpression(
            '/--pita-teks:\s*light-dark\(var\(--color-grafit\),\s*var\(--color-gading\)\)\s*;/',
            $isiSedekah,
        );
        $this->assertMatchesRegularExpression(
            '/--pita-redup:\s*light-dark\(#5a5650,\s*#c9c4ba\)\s*;/',
            $isiSedekah,
        );
        $this->assertMatchesRegularExpression(
            '/--pita-tautan:\s*light-dark\(var\(--color-emas-teks\),\s*var\(--color-emas\)\)\s*;/',
            $isiSedekah,
        );
        $this->assertMatchesRegularExpression(
            '/--pita-garis:\s*light-dark\(rgb\(16 33 58 \/ 0\.1\),\s*rgb\(244 241 234 \/ 0\.16\)\)\s*;/',
            $isiSedekah,
        );
        $this->assertMatchesRegularExpression(
            '/--pita-jalur:\s*light-dark\(rgb\(16 33 58 \/ 0\.12\),\s*color-mix\(in srgb,\s*var\(--color-gading\)\s*20%,\s*transparent\)\)\s*;/',
            $isiSedekah,
        );
        $this->assertMatchesRegularExpression(
            '/--pita-isi:\s*light-dark\(#b08850,\s*var\(--color-emas\)\)\s*;/',
            $isiSedekah,
        );

        $jumlahAturan = preg_match_all('/^\s*(\.sedekah[^{]*)\{([^}]*)\}/m', $tanpaKomentar, $aturanSedekah, PREG_SET_ORDER);
        $this->assertGreaterThan(0, $jumlahAturan);

        $ditemukanFokus = false;
        $ditemukanTombol = false;

        foreach ($aturanSedekah as [, $selektorMentah, $isiAturan]) {
            $selektor = trim((string) preg_replace('/\s+/', ' ', $selektorMentah));

            if ($selektor === '.sedekah :focus-visible') {
                $ditemukanFokus = true;
            }

            if ($selektor === '.sedekah .tombol') {
                $ditemukanTombol = true;
                $this->assertMatchesRegularExpression('/\bbackground:\s*light-dark\(var\(--color-grafit\),\s*var\(--color-emas\)\)\s*;/', $isiAturan);
                $this->assertMatchesRegularExpression('/\bcolor:\s*light-dark\(var\(--color-emas-terang\),\s*#1a1612\)\s*;/', $isiAturan);

                continue;
            }

            foreach (explode(';', $isiAturan) as $deklarasi) {
                if (! str_contains($deklarasi, ':')) {
                    continue;
                }

                [$propertiMentah, $nilaiMentah] = explode(':', $deklarasi, 2);
                $properti = strtolower(trim($propertiMentah));
                $nilai = trim($nilaiMentah);

                if (str_starts_with($properti, '--pita')) {
                    continue;
                }

                if (in_array($properti, ['color', 'background', 'border-top', 'outline-color'], true)) {
                    $this->assertDoesNotMatchRegularExpression(
                        '/#c9c4ba\b|var\(--color-(?:gading|emas)\)|rgb\(244 241 234 \/ 0\.16\)/i',
                        $nilai,
                        "Aturan {$selektor} memakai warna tetap pada properti {$properti}: {$nilai}",
                    );
                }
            }
        }

        $this->assertTrue($ditemukanFokus, 'Aturan .sedekah :focus-visible tidak ditemukan.');
        $this->assertTrue($ditemukanTombol, 'Aturan .sedekah .tombol tidak ditemukan.');
    }

    public function test_beranda_tidak_menampilkan_saldo_kas_dan_tutup_buku(): void
    {
        Carbon::setTestNow('2026-11-24 10:00:00');

        $tanpaTutupBuku = $this->get('/');

        $tanpaTutupBuku->assertOk()
            ->assertDontSee('Laporan keuangan tampil sesudah Tutup Buku pertama.')
            ->assertDontSee('sudah Tutup Buku')
            ->assertDontSee('Kas masjid per');

        $sedekahTanpaTutupBuku = $this->ambilBagianSedekah($tanpaTutupBuku->getContent());
        $this->assertStringNotContainsString('class="bukti"', $sedekahTanpaTutupBuku);
        $this->assertStringNotContainsString('class="kas"', $sedekahTanpaTutupBuku);
        $this->assertStringNotContainsString(route('keuangan'), $sedekahTanpaTutupBuku);

        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])->assertExitCode(0);

        $total = array_sum(array_column(LaporanBulanan::buat(2026, 10)['dana'], 'saldo_akhir_bulan'));

        $denganTutupBuku = $this->get('/');

        $denganTutupBuku->assertOk()
            ->assertDontSee(Rupiah::format($total))
            ->assertDontSee(Rupiah::singkat($total))
            ->assertDontSee('31 Oktober 2026')
            ->assertDontSee('sudah Tutup Buku')
            ->assertDontSee('Kas masjid per')
            ->assertDontSee('Laporan keuangan tampil sesudah Tutup Buku pertama.');

        $sedekahDenganTutupBuku = $this->ambilBagianSedekah($denganTutupBuku->getContent());
        $this->assertStringNotContainsString('class="bukti"', $sedekahDenganTutupBuku);
        $this->assertStringNotContainsString('class="kas"', $sedekahDenganTutupBuku);
        $this->assertStringNotContainsString(route('keuangan'), $sedekahDenganTutupBuku);
    }

    public function test_halaman_mendukung_mode_terang_dan_gelap(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<meta name="color-scheme" content="light dark">', false);
        $response->assertSee('popovertarget="lainnya"', false);
        $response->assertSee('data-ganti-tema', false);
    }

    public function test_beranda_memuat_tombol_infaq(): void
    {
        Carbon::setTestNow('2026-11-24 10:00:00');

        $response = $this->get('/');

        $response->assertOk()
            ->assertSeeInOrder(['Sedekah', 'Sedekah sekarang'])
            ->assertDontSee('Sedekah lewat QRIS')
            ->assertDontSee('Infaq sekarang')
            ->assertDontSee('Kas Masjid')
            ->assertDontSee('Pilih nominal')
            ->assertDontSee('Lanjut ke QRIS');

        $sedekah = $this->ambilBagianSedekah($response->getContent());

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(Sedekah::getUrl(), '/').'")(?![^>]*wire:navigate)[^>]*>\s*Sedekah sekarang\s*<\/a>/',
            $sedekah,
        );
        $this->assertStringNotContainsString('href="'.route('donasi').'"', $sedekah);
    }

    public function test_tamu_melihat_catatan_masuk_google(): void
    {
        $tamu = $this->get('/');
        $tamu->assertOk()
            ->assertDontSee('Perlu masuk dengan akun Google.')
            ->assertDontSee('QRIS');

        $sedekahTamu = $this->ambilBagianSedekah($tamu->getContent());
        $this->assertMatchesRegularExpression(
            '/<p\b[^>]*class="[^"]*\bcatatan\b[^"]*"[^>]*>\s*Masuk dengan akun Google dulu\.\s*<\/p>/',
            $sedekahTamu,
        );

        $user = User::factory()->create();

        $login = $this->actingAs($user)->get('/');
        $login->assertOk()
            ->assertDontSee('Masuk dengan akun Google dulu.')
            ->assertDontSee('Perlu masuk dengan akun Google.')
            ->assertDontSee('QRIS');

        $sedekahLogin = $this->ambilBagianSedekah($login->getContent());
        $this->assertDoesNotMatchRegularExpression(
            '/class="[^"]*\bcatatan\b[^"]*"/',
            $sedekahLogin,
        );
    }

    public function test_beranda_menampilkan_tiga_donatur_terbaru(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $pertama = User::factory()->create(['name' => 'Donatur Pertama']);
        $rahasia = User::factory()->create(['name' => 'Donatur Rahasia']);
        $ketiga = User::factory()->create(['name' => 'Donatur Ketiga']);
        $tertua = User::factory()->create(['name' => 'Donatur Tertua']);
        $menunggu = User::factory()->create(['name' => 'Donatur Menunggu']);

        $this->buatSedekahLunas($tertua, $operasional, 15_000, CarbonImmutable::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
        $this->buatSedekahLunas($ketiga, $operasional, 25_000, CarbonImmutable::parse('2026-11-22 10:00:00', 'Asia/Jakarta'));
        $this->buatSedekahLunas($rahasia, $operasional, 50_000, CarbonImmutable::parse('2026-11-23 11:00:00', 'Asia/Jakarta'), true);
        $this->buatSedekahLunas($pertama, $operasional, 100_000, CarbonImmutable::parse('2026-11-24 09:00:00', 'Asia/Jakarta'));

        SedekahQris::create([
            'referensi' => 'SQ-01BRDMNG01',
            'user_id' => $menunggu->id,
            'dana_id' => $operasional->id,
            'nominal' => 200_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Menunggu,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => CarbonImmutable::parse('2026-11-25 10:15:00', 'Asia/Jakarta'),
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSeeInOrder([
                'Donatur terbaru',
                'Semua',
                'Donatur Pertama',
                'Rp100.000',
                'Hamba Allah',
                'Rp50.000',
                'Donatur Ketiga',
                'Rp25.000',
            ])
            ->assertDontSee('Donatur Tertua')
            ->assertDontSee('Rp15.000')
            ->assertDontSee('Donatur Rahasia')
            ->assertDontSee('Donatur Menunggu');

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('donatur'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Semua\s*<\/a>/',
            $response->getContent(),
        );

        $bagianDonatur = $this->ambilBagianDonatur($response->getContent());
        $this->assertDoesNotMatchRegularExpression('/\d{1,2}:\d{2}/', $bagianDonatur);
    }

    public function test_donatur_kosong_tidak_tampil(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $menunggu = User::factory()->create(['name' => 'Jamaah Menunggu']);

        SedekahQris::create([
            'referensi' => 'SQ-01BRDMNG02',
            'user_id' => $menunggu->id,
            'dana_id' => $operasional->id,
            'nominal' => 50_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Menunggu,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => CarbonImmutable::parse('2026-11-25 10:15:00', 'Asia/Jakarta'),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Donatur terbaru')
            ->assertDontSee('aria-labelledby="donatur-terbaru"', false);
    }

    public function test_beranda_menampilkan_kampanye_teratas(): void
    {
        Carbon::setTestNow('2026-11-24 10:00:00');

        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $kasTunai = Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
        $infaqTransfer = $this->kategori('Infaq Transfer');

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
            'terkumpul_awal' => 129_190_000,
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
                'Sedekah',
                'Atap dan Menara',
                'Rp159,1 jt',
                'dari',
                'Rp450 jt',
                'Sedekah sekarang',
            ])
            ->assertSee('role="progressbar"', false)
            ->assertSee('aria-valuenow="35"', false)
            ->assertSee('aria-valuetext="Rp159.190.000 dari Rp450.000.000"', false)
            ->assertSee('<b>Rp159,1 jt</b> dari Rp450 jt', false)
            ->assertSee('progres-isi', false)
            ->assertSee('angka', false)
            ->assertDontSee('Target tercapai')
            ->assertDontSee('Renovasi Tempat Wudhu')
            ->assertDontSee('Mutasi Hamba Allah');

        $sedekah = $this->ambilBagianSedekah($response->getContent());
        $this->assertStringNotContainsString('href="'.route('donasi').'"', $sedekah);
        $this->assertStringNotContainsString('kampanye-kepala', $sedekah);
        $this->assertStringNotContainsString('kampanye-gambar', $sedekah);
        $this->assertStringNotContainsString('<img', $sedekah);
        $this->assertStringNotContainsString('jamaah', $sedekah);

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $infaqTransfer->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 320_810_000,
        ], $bendahara);

        $tercapai = $this->get('/');

        $tercapai->assertOk()
            ->assertSee('aria-valuenow="100"', false)
            ->assertSee('aria-valuetext="Rp480.000.000 dari Rp450.000.000 · Target tercapai"', false)
            ->assertSee('<b>Rp480 jt</b> dari Rp450 jt · Target tercapai', false);
    }

    public function test_kampanye_beranda_menampilkan_gambar_dan_jumlah_jamaah_unik(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-24 10:00:00', 'Asia/Jakarta'));

        $pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();

        $kampanye = Kampanye::create([
            'judul' => 'Atap dan Menara',
            'dana_id' => $pembangunan->id,
            'target' => 450_000_000,
            'terkumpul_awal' => 150_000_000,
            'mulai' => '2026-11-01',
            'gambar' => 'kampanye/bangunan.webp',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $userSatu = User::factory()->create(['name' => 'Jamaah Pertama']);
        $userDua = User::factory()->create(['name' => 'Jamaah Kedua']);
        $userMenunggu = User::factory()->create(['name' => 'Jamaah Menunggu']);

        $this->buatSedekahLunas($userSatu, $pembangunan, 50_000, CarbonImmutable::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
        $this->buatSedekahLunas($userSatu, $operasional, 75_000, CarbonImmutable::parse('2026-11-21 09:00:00', 'Asia/Jakarta'));
        $this->buatSedekahLunas($userDua, $pembangunan, 100_000, CarbonImmutable::parse('2026-11-22 09:00:00', 'Asia/Jakarta'), true);

        SedekahQris::create([
            'referensi' => 'SQ-01BRDJMH01',
            'user_id' => $userMenunggu->id,
            'dana_id' => $pembangunan->id,
            'nominal' => 25_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Menunggu,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => CarbonImmutable::parse('2026-11-24 10:15:00', 'Asia/Jakarta'),
        ]);

        $response = $this->get('/');
        $response->assertOk();

        $sedekah = $this->ambilBagianSedekah($response->getContent());
        $urlGambar = route('donasi.kampanye.gambar', $kampanye);

        $this->assertMatchesRegularExpression(
            '/<img\b(?=[^>]*src="'.preg_quote($urlGambar, '/').'")(?=[^>]*class="[^"]*\bkampanye-gambar\b[^"]*")(?=[^>]*alt="")[^>]*>/',
            $sedekah,
        );
        $this->assertMatchesRegularExpression(
            '/<img\b[^>]*class="[^"]*\bkampanye-gambar\b[^"]*"[^>]*>.*?<h3\b[^>]*>\s*Atap dan Menara\s*<\/h3>/s',
            $sedekah,
        );
        $this->assertStringContainsString('<b>Rp150 jt</b> dari Rp450 jt · 2 jamaah', $sedekah);
        $this->assertStringNotContainsString('href="'.route('donasi').'"', $sedekah);

        $kampanye->update(['terkumpul_awal' => 480_000_000]);

        $tercapai = $this->get('/');
        $tercapai->assertOk();

        $sedekahTercapai = $this->ambilBagianSedekah($tercapai->getContent());
        $this->assertStringContainsString('<b>Rp480 jt</b> dari Rp450 jt · 2 jamaah · Target tercapai', $sedekahTercapai);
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
            ->assertSee('Sedekah')
            ->assertSee('Sedekah sekarang')
            ->assertSee('href="'.Sedekah::getUrl().'"', false)
            ->assertDontSee('Sedekah lewat QRIS')
            ->assertDontSee('role="progressbar"', false)
            ->assertDontSee('Target tercapai')
            ->assertDontSee('Kampanye Tidak Aktif')
            ->assertDontSee('Kampanye Besok');

        $sedekah = $this->ambilBagianSedekah($response->getContent());
        $this->assertStringNotContainsString('kampanye-gambar', $sedekah);
        $this->assertStringNotContainsString('href="'.route('donasi').'"', $sedekah);
    }

    public function test_kegiatan_terdekat_dan_kabar_kosong_tidak_tampil_di_beranda(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        Kegiatan::factory()->create([
            'judul' => 'Kegiatan Tersembunyi Beranda',
            'mulai' => '2026-11-26',
            'jam' => '08:00',
            'tampil' => false,
        ]);

        Kabar::factory()->create([
            'judul' => 'Kabar Tersembunyi Beranda',
            'sematkan_sampai' => '2026-12-01',
            'tampil' => false,
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertDontSee('Kegiatan terdekat')
            ->assertDontSee('Kabar terbaru')
            ->assertDontSee('Semua kegiatan')
            ->assertDontSee('Semua kabar')
            ->assertDontSee('Kegiatan Tersembunyi Beranda')
            ->assertDontSee('Kabar Tersembunyi Beranda');

        $this->assertDoesNotMatchRegularExpression('/<h2\b[^>]*>.*?Kegiatan terdekat\s*<\/h2>/s', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/<h2\b[^>]*>.*?Kabar terbaru\s*<\/h2>/s', $response->getContent());
    }

    public function test_kegiatan_terdekat_tampil_sebelum_kas_masjid_dengan_hari_ini_besok_libur_dan_batas_5(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $lewatHariIni = Kegiatan::factory()->create([
            'judul' => 'Kajian Subuh Sudah Lewat',
            'mulai' => '2026-11-25',
            'jam' => '06:00',
            'tampil' => true,
        ]);

        $tersembunyi = Kegiatan::factory()->create([
            'judul' => 'Rapat Internal Tersembunyi',
            'mulai' => '2026-11-25',
            'jam' => '13:00',
            'tampil' => false,
        ]);

        $hariIni = Kegiatan::factory()->create([
            'judul' => 'Kajian Maghrib Hari Ini',
            'jenis' => JenisKegiatan::Kajian,
            'pemateri' => 'Ustadz Ahmad',
            'tempat' => 'Masjid Bukit Palma',
            'mulai' => '2026-11-25',
            'jam' => '18:30',
            'tampil' => true,
        ]);

        $besok = Kegiatan::factory()->create([
            'judul' => 'Kerja Bakti Besok',
            'jenis' => JenisKegiatan::Sosial,
            'pemateri' => null,
            'tema' => null,
            'tempat' => 'Halaman Masjid',
            'mulai' => '2026-11-26',
            'jam' => '09:00',
            'tampil' => true,
        ]);

        $jumat = Kegiatan::factory()->create([
            'judul' => 'Kajian Jumat Pagi',
            'tempat' => null,
            'pemateri' => 'Ustadz Fulan',
            'mulai' => '2026-11-27',
            'jam' => '08:00',
            'tampil' => true,
        ]);

        $sabtu = Kegiatan::factory()->create([
            'judul' => 'Santunan Sabtu Pagi',
            'jenis' => JenisKegiatan::Sosial,
            'pemateri' => null,
            'tema' => null,
            'mulai' => '2026-11-28',
            'jam' => '08:00',
            'tampil' => true,
        ]);

        $ahadLibur = Kegiatan::factory()->rutin([7])->create([
            'judul' => 'Kajian Subuh Ahad',
            'jenis' => JenisKegiatan::Kajian,
            'pemateri' => 'Ustadz Hasan',
            'tempat' => 'Ruang Utama',
            'mulai' => '2026-11-01',
            'jam' => null,
            'badal' => 'subuh',
            'tampil' => true,
        ]);

        KegiatanLibur::create([
            'kegiatan_id' => $ahadLibur->id,
            'tanggal' => '2026-11-29',
            'alasan' => 'Pemateri berhalangan',
        ]);

        $keenam = Kegiatan::factory()->create([
            'judul' => 'Kegiatan Keenam Terpotong',
            'mulai' => '2026-11-30',
            'jam' => '08:00',
            'tampil' => true,
        ]);

        $jauh = Kegiatan::factory()->create([
            'judul' => 'Kegiatan Bulan Depan Jauh',
            'mulai' => '2026-12-15',
            'jam' => '08:00',
            'tampil' => true,
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSeeInOrder([
                'Lima waktu sholat hari ini',
                'Kegiatan terdekat',
                '25',
                'Rab',
                $hariIni->judul,
                'Hari ini',
                '18:30',
                'Ustadz Ahmad',
                '26',
                'Kam',
                $besok->judul,
                'Besok',
                '09:00',
                'Halaman Masjid',
                '27',
                'Jum',
                $jumat->judul,
                '08:00',
                'Ustadz Fulan',
                '28',
                'Sab',
                $sabtu->judul,
                '29',
                'Ahad',
                $ahadLibur->judul,
                'Libur',
                'Ruang Utama',
                'Alasan Libur: Pemateri berhalangan',
                'Sedekah',
            ])
            ->assertDontSee("ba'da Subuh")
            ->assertDontSee($keenam->judul)
            ->assertDontSee($lewatHariIni->judul)
            ->assertDontSee($tersembunyi->judul)
            ->assertDontSee($jauh->judul)
            ->assertDontSee('Minggu');

        $this->assertSame(1, preg_match_all('/>\s*Libur\s*</', $response->getContent()));

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('kegiatan.detail', $hariIni), '/').'")(?=[^>]*wire:navigate)[^>]*>/',
            $response->getContent(),
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('kegiatan'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Semua\s*<\/a>/',
            $response->getContent(),
        );
    }

    public function test_kabar_untuk_beranda_urutan_sematkan_terbaru_dan_batas_3(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 09:30:00', 'Asia/Jakarta'));
        $tersembunyi = Kabar::factory()->create([
            'judul' => 'Kabar Tersembunyi Disematkan',
            'sematkan_sampai' => '2026-12-10',
            'tampil' => false,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-10 09:00:00', 'Asia/Jakarta'));
        $sematLama = Kabar::factory()->create([
            'judul' => 'Kabar Disematkan Lebih Lama',
            'sematkan_sampai' => '2026-12-10',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
        $sematHariIni = Kabar::factory()->create([
            'judul' => 'Kabar Disematkan Hari Ini',
            'sematkan_sampai' => '2026-11-25',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-25 08:00:00', 'Asia/Jakarta'));
        $sematLewatTerbaru = Kabar::factory()->create([
            'judul' => 'Kabar Sematan Berakhir Kemarin',
            'sematkan_sampai' => '2026-11-24',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-24 12:00:00', 'Asia/Jakarta'));
        $biasaKeempat = Kabar::factory()->create([
            'judul' => 'Kabar Biasa Keempat',
            'sematkan_sampai' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-01 09:00:00', 'Asia/Jakarta'));
        $biasaLama = Kabar::factory()->create([
            'judul' => 'Kabar Biasa Lama',
            'sematkan_sampai' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $this->assertSame(
            [$sematHariIni->judul, $sematLama->judul, $sematLewatTerbaru->judul],
            Kabar::untukBeranda()->pluck('judul')->all(),
        );

        Kegiatan::factory()->create([
            'judul' => 'Kajian Pengantar Beranda',
            'mulai' => '2026-11-26',
            'jam' => '08:00',
            'tampil' => true,
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSeeInOrder([
                'Lima waktu sholat hari ini',
                'Kegiatan terdekat',
                'Kabar terbaru',
                '20',
                'Nov',
                $sematHariIni->judul,
                '10',
                'Nov',
                $sematLama->judul,
                '25',
                'Nov',
                $sematLewatTerbaru->judul,
                'Sedekah',
            ])
            ->assertSee('<time class="angka" datetime="2026-11-20T09:00:00+07:00">', false)
            ->assertDontSee($biasaKeempat->judul)
            ->assertDontSee($biasaLama->judul)
            ->assertDontSee($tersembunyi->judul);

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('kabar.detail', $sematHariIni), '/').'")(?=[^>]*wire:navigate)[^>]*>/',
            $response->getContent(),
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('kabar'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Semua\s*<\/a>/',
            $response->getContent(),
        );

        // Jika ada lebih dari 3 kabar yang disematkan aktif, tetap dibatasi 3 terbaru yang disematkan.
        Carbon::setTestNow(Carbon::parse('2026-11-24 18:00:00', 'Asia/Jakarta'));
        $sematBaruSatu = Kabar::factory()->create([
            'judul' => 'Kabar Semat Baru Satu',
            'sematkan_sampai' => '2026-11-28',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-25 09:00:00', 'Asia/Jakarta'));
        $sematBaruDua = Kabar::factory()->create([
            'judul' => 'Kabar Semat Baru Dua',
            'sematkan_sampai' => '2026-11-29',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $this->assertSame(
            [$sematBaruDua->judul, $sematBaruSatu->judul, $sematHariIni->judul],
            Kabar::untukBeranda()->pluck('judul')->all(),
        );
    }

    public function test_beranda_menyertakan_kegiatan_kemarin_dalam_batas_dua_jam(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 00:10:00', 'Asia/Jakarta'));

        Kegiatan::factory()->create([
            'judul' => 'Qiyamul Lail Kemarin',
            'rutin' => false,
            'mulai' => '2026-11-24',
            'jam' => '23:30',
            'badal' => null,
            'tampil' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder([
                'Kegiatan terdekat',
                '24',
                'Sel',
                'Qiyamul Lail Kemarin',
                '23:30',
            ]);
    }

    public function test_kegiatan_rutin_tampil_sekali_di_beranda_pada_jadwal_terdekat(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $rutin = Kegiatan::factory()->rutin([5])->create([
            'judul' => 'Kajian Rutin Jumat Maghrib',
            'tempat' => 'Masjid Bukit Palma',
            'jam' => '18:30',
            'badal' => null,
            'tampil' => true,
        ]);

        $sekali = Kegiatan::factory()->create([
            'judul' => 'Tabligh Akbar Awal Desember',
            'tempat' => 'Masjid Bukit Palma',
            'rutin' => false,
            'mulai' => '2026-12-06',
            'jam' => '09:00',
            'badal' => null,
            'tampil' => true,
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSeeInOrder([
                'Kegiatan terdekat',
                '27',
                'Jum',
                $rutin->judul,
                '18:30',
                '06',
                'Ahad',
                $sekali->judul,
                '09:00',
            ]);

        $this->assertSame(
            1,
            preg_match('/<section\b[^>]*aria-labelledby="kegiatan-terdekat"[^>]*>(.*?)<\/section>/s', $response->getContent(), $bagianKegiatan),
        );
        $this->assertSame(1, substr_count($bagianKegiatan[1], $rutin->judul));
        $this->assertSame(1, substr_count($bagianKegiatan[1], $sekali->judul));
        $this->assertStringContainsString('<b>27</b>', $bagianKegiatan[1]);
        $this->assertStringNotContainsString('<b>04</b>', $bagianKegiatan[1]);
    }

    public function test_kegiatan_rutin_libur_terdekat_tampil_libur_dan_jadwal_berikutnya_tidak_tampil(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $rutin = Kegiatan::factory()->rutin([5])->create([
            'judul' => 'Kajian Rutin Jumat Libur',
            'tempat' => 'Masjid Bukit Palma',
            'jam' => '18:30',
            'badal' => null,
            'tampil' => true,
        ]);

        KegiatanLibur::create([
            'kegiatan_id' => $rutin->id,
            'tanggal' => '2026-11-27',
            'alasan' => 'Pemateri berhalangan hadir',
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSeeInOrder([
                'Kegiatan terdekat',
                '27',
                'Jum',
                $rutin->judul,
                'Libur',
                'Alasan Libur: Pemateri berhalangan hadir',
            ]);

        $this->assertSame(
            1,
            preg_match('/<section\b[^>]*aria-labelledby="kegiatan-terdekat"[^>]*>(.*?)<\/section>/s', $response->getContent(), $bagianKegiatan),
        );
        $this->assertSame(1, substr_count($bagianKegiatan[1], $rutin->judul));
        $this->assertStringContainsString('<b>27</b>', $bagianKegiatan[1]);
        $this->assertStringContainsString('<span class="status">Libur</span>', $bagianKegiatan[1]);
        $this->assertStringNotContainsString('<b>04</b>', $bagianKegiatan[1]);
        $this->assertStringNotContainsString('18:30', $bagianKegiatan[1]);
    }

    public function test_kegiatan_beranda_menampilkan_pemateri_menyembunyikan_nama_masjid_dan_menggabungkan_tema(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        Kegiatan::factory()->create([
            'judul' => 'Kajian Fiqih Muamalah',
            'tema' => 'Jual Beli Online',
            'pemateri' => 'Ust. Ahmad Fauzi',
            'tempat' => 'Masjid Bukit Palma',
            'mulai' => '2026-11-25',
            'jam' => '18:30',
            'tampil' => true,
        ]);

        Kegiatan::factory()->create([
            'judul' => 'Kajian Subuh',
            'tema' => null,
            'pemateri' => 'Ust. Hasan Basri',
            'tempat' => ' masjid bukit palma ',
            'mulai' => '2026-11-26',
            'jam' => '05:30',
            'tampil' => true,
        ]);

        Kegiatan::factory()->create([
            'judul' => 'Kerja Bakti Warga',
            'jenis' => JenisKegiatan::Sosial,
            'tema' => '',
            'pemateri' => 'Pak RT',
            'tempat' => 'Aula RW 05',
            'mulai' => '2026-11-27',
            'jam' => '08:00',
            'tampil' => true,
        ]);

        $response = $this->get('/');
        $response->assertOk();

        $bagianKegiatan = $this->ambilBagianKegiatan($response->getContent());

        $this->assertStringContainsString('<h3>Kajian Fiqih Muamalah: Jual Beli Online</h3>', $bagianKegiatan);
        $this->assertStringContainsString('<h3>Kajian Subuh</h3>', $bagianKegiatan);
        $this->assertStringContainsString('<h3>Kerja Bakti Warga</h3>', $bagianKegiatan);

        $this->assertStringContainsString('<span class="pemateri">Ust. Ahmad Fauzi</span>', $bagianKegiatan);
        $this->assertStringContainsString('<span class="pemateri">Ust. Hasan Basri</span>', $bagianKegiatan);
        $this->assertStringContainsString('<span class="pemateri">Pak RT</span>', $bagianKegiatan);

        $this->assertStringNotContainsString('masjid bukit palma', mb_strtolower($bagianKegiatan, 'UTF-8'));
        $this->assertMatchesRegularExpression(
            '/<span class="pemateri">Pak RT<\/span>.*?Aula RW 05/s',
            $bagianKegiatan,
        );
    }

    public function test_kabar_pertama_bergambar_tampil_sebagai_sorotan_dan_lainnya_tetap_baris(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-18 09:00:00', 'Asia/Jakarta'));
        $ketiga = Kabar::factory()->create([
            'judul' => 'Kabar Ketiga Polos',
            'gambar' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
        $kedua = Kabar::factory()->create([
            'judul' => 'Kabar Kedua Bergambar',
            'gambar' => 'kabar/kedua.webp',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-24 09:00:00', 'Asia/Jakarta'));
        $pertama = Kabar::factory()->create([
            'judul' => 'Survei Pengukuran Lahan',
            'gambar' => 'kabar/survei.webp',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $response = $this->get('/');
        $response->assertOk();

        $bagianKabar = $this->ambilBagianKabar($response->getContent());
        $urlGambarPertama = $pertama->urlGambar();
        $urlGambarKedua = $kedua->urlGambar();
        $this->assertNotNull($urlGambarPertama);
        $this->assertNotNull($urlGambarKedua);

        $this->assertSame(1, preg_match_all('/<a\b[^>]*class="[^"]*\bsorotan\b[^"]*"[^>]*>/', $bagianKabar));
        $this->assertSame(2, preg_match_all('/<a\b[^>]*class="[^"]*\bbaris\b[^"]*"[^>]*>/', $bagianKabar));
        $this->assertSame(2, preg_match_all('/<img\b/', $bagianKabar));

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('kabar.detail', $pertama), '/').'")(?=[^>]*wire:navigate)(?=[^>]*wire:key="beranda-kabar-'.$pertama->id.'")(?=[^>]*class="[^"]*\bsorotan\b[^"]*")[^>]*>.*?<img\b(?=[^>]*src="'.preg_quote($urlGambarPertama, '/').'")(?=[^>]*alt="")(?=[^>]*loading="lazy")[^>]*>.*?<span\b[^>]*class="[^"]*\bmeta\b[^"]*"[^>]*>.*?<time\b[^>]*datetime="2026-11-24T09:00:00\+07:00"[^>]*>\s*24 November 2026\s*<\/time>.*?<\/span>.*?<h3>\s*Survei Pengukuran Lahan\s*<\/h3>.*?<\/a>/s',
            $bagianKabar,
        );

        $this->assertSame(
            1,
            preg_match(
                '/<a\b(?=[^>]*href="'.preg_quote(route('kabar.detail', $kedua), '/').'")(?=[^>]*wire:navigate)(?=[^>]*wire:key="beranda-kabar-'.$kedua->id.'")(?=[^>]*class="[^"]*\bbaris\b[^"]*\bberfoto\b[^"]*")[^>]*>.*?<\/a>/s',
                $bagianKabar,
                $barisKedua,
            ),
        );
        $this->assertMatchesRegularExpression(
            '/<time\b(?=[^>]*class="[^"]*\bangka\b[^"]*")(?=[^>]*datetime="2026-11-20T09:00:00\+07:00")[^>]*>\s*<b>20<\/b>\s*<span>Nov<\/span>\s*<\/time>.*?<div>(?:\s|<!--.*?-->)*<h3>\s*Kabar Kedua Bergambar\s*<\/h3>(?:\s|<!--.*?-->)*<img\b(?=[^>]*class="baris-foto")(?=[^>]*src="'.preg_quote($urlGambarKedua, '/').'")(?=[^>]*alt="")(?=[^>]*loading="lazy")[^>]*>(?:\s|<!--.*?-->)*<\/div>/s',
            $barisKedua[0],
        );

        $this->assertSame(
            1,
            preg_match(
                '/<a\b(?=[^>]*href="'.preg_quote(route('kabar.detail', $ketiga), '/').'")(?=[^>]*wire:navigate)(?=[^>]*wire:key="beranda-kabar-'.$ketiga->id.'")(?=[^>]*class="[^"]*\bbaris\b[^"]*")[^>]*>.*?<\/a>/s',
                $bagianKabar,
                $barisKetiga,
            ),
        );
        $this->assertMatchesRegularExpression('/<h3>\s*Kabar Ketiga Polos\s*<\/h3>/', $barisKetiga[0]);
        $this->assertStringNotContainsString('<img', $barisKetiga[0]);
        $this->assertStringNotContainsString('berfoto', $barisKetiga[0]);
        $this->assertStringContainsString($urlGambarKedua, $bagianKabar);
    }

    public function test_kabar_pertama_tanpa_gambar_tidak_tampil_sebagai_sorotan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
        $kedua = Kabar::factory()->create([
            'judul' => 'Kabar Kedua Bergambar',
            'gambar' => 'kabar/kedua.webp',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-24 09:00:00', 'Asia/Jakarta'));
        $pertama = Kabar::factory()->create([
            'judul' => 'Kabar Pertama Tanpa Gambar',
            'gambar' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $response = $this->get('/');
        $response->assertOk();

        $bagianKabar = $this->ambilBagianKabar($response->getContent());
        $urlGambarKedua = $kedua->urlGambar();
        $this->assertNotNull($urlGambarKedua);

        $this->assertStringNotContainsString('sorotan', $bagianKabar);
        $this->assertSame(1, preg_match_all('/<img\b/', $bagianKabar));
        $this->assertSame(2, preg_match_all('/<a\b[^>]*class="[^"]*\bbaris\b[^"]*"[^>]*>/', $bagianKabar));

        $this->assertSame(
            1,
            preg_match(
                '/<a\b(?=[^>]*href="'.preg_quote(route('kabar.detail', $pertama), '/').'")(?=[^>]*wire:navigate)(?=[^>]*wire:key="beranda-kabar-'.$pertama->id.'")(?=[^>]*class="[^"]*\bbaris\b[^"]*")[^>]*>.*?<\/a>/s',
                $bagianKabar,
                $barisPertama,
            ),
        );
        $this->assertMatchesRegularExpression('/<h3>\s*Kabar Pertama Tanpa Gambar\s*<\/h3>/', $barisPertama[0]);
        $this->assertStringNotContainsString('<img', $barisPertama[0]);
        $this->assertStringNotContainsString('berfoto', $barisPertama[0]);

        $this->assertSame(
            1,
            preg_match(
                '/<a\b(?=[^>]*href="'.preg_quote(route('kabar.detail', $kedua), '/').'")(?=[^>]*wire:navigate)(?=[^>]*wire:key="beranda-kabar-'.$kedua->id.'")(?=[^>]*class="[^"]*\bbaris\b[^"]*\bberfoto\b[^"]*")[^>]*>.*?<\/a>/s',
                $bagianKabar,
                $barisKedua,
            ),
        );
        $this->assertMatchesRegularExpression(
            '/<div>(?:\s|<!--.*?-->)*<h3>\s*Kabar Kedua Bergambar\s*<\/h3>(?:\s|<!--.*?-->)*<img\b(?=[^>]*class="baris-foto")(?=[^>]*src="'.preg_quote($urlGambarKedua, '/').'")(?=[^>]*alt="")(?=[^>]*loading="lazy")[^>]*>(?:\s|<!--.*?-->)*<\/div>/s',
            $barisKedua[0],
        );
    }

    public function test_beranda_menampilkan_pintasan_hp_sebelum_kegiatan_di_dalam_isi(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        Kegiatan::factory()->create([
            'judul' => 'Kajian Pengantar Pintasan',
            'mulai' => '2026-11-26',
            'jam' => '08:00',
            'tampil' => true,
        ]);

        $response = $this->get('/');
        $response->assertOk();

        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);

        $pintasan = $xpath->query(
            "//main[@id='isi']//div[contains(concat(' ', normalize-space(@class), ' '), ' isi ')]"
            ."/nav[contains(concat(' ', normalize-space(@class), ' '), ' pintas ') and @aria-label='Pintasan']",
        );
        $this->assertNotFalse($pintasan);
        $this->assertSame(1, $pintasan->length);

        $kegiatanSesudahPintasan = $xpath->query(
            "//main[@id='isi']//div[contains(concat(' ', normalize-space(@class), ' '), ' isi ')]"
            ."/nav[contains(concat(' ', normalize-space(@class), ' '), ' pintas ')]"
            ."/following-sibling::div[contains(concat(' ', normalize-space(@class), ' '), ' kolom-utama ')]"
            ."//section[@aria-labelledby='kegiatan-terdekat']",
        );
        $this->assertNotFalse($kegiatanSesudahPintasan);
        $this->assertSame(1, $kegiatanSesudahPintasan->length);

        $daftarTautan = $xpath->query('.//a', $pintasan->item(0));
        $this->assertNotFalse($daftarTautan);
        $this->assertSame(4, $daftarTautan->length);

        $diharapkan = [
            ['Keuangan', route('keuangan')],
            ['Galeri', route('galeri')],
            ['Profil', route('profil')],
            ['Kontak', route('kontak')],
        ];

        foreach ($diharapkan as $i => [$label, $href]) {
            $tautan = $daftarTautan->item($i);
            $this->assertNotNull($tautan);
            $this->assertSame($href, $tautan->attributes?->getNamedItem('href')?->nodeValue);
            $this->assertNotNull($tautan->attributes?->getNamedItem('wire:navigate'));
            $this->assertNull($tautan->attributes?->getNamedItem('aria-current'));
            $this->assertSame($label, trim((string) preg_replace('/\s+/', ' ', $tautan->textContent)));
            $this->assertSame(
                1,
                $xpath->query(".//span[contains(concat(' ', normalize-space(@class), ' '), ' ikon ')]/svg[@aria-hidden='true']", $tautan)->length,
            );
        }
    }

    private function ambilBagianKegiatan(string $html): string
    {
        $this->assertSame(
            1,
            preg_match('/<section\b[^>]*aria-labelledby="kegiatan-terdekat"[^>]*>(.*?)<\/section>/s', $html, $cocok),
        );

        return $cocok[0];
    }

    private function ambilBagianKabar(string $html): string
    {
        $this->assertSame(
            1,
            preg_match('/<section\b[^>]*aria-labelledby="kabar-beranda"[^>]*>(.*?)<\/section>/s', $html, $cocok),
        );

        return $cocok[0];
    }

    private function ambilBagianSedekah(string $html): string
    {
        $this->assertSame(
            1,
            preg_match('/<section\b[^>]*class="[^"]*\bsedekah\b[^"]*"[^>]*>(.*?)<\/section>/s', $html, $cocok),
        );

        return $cocok[0];
    }

    private function ambilBagianDonatur(string $html): string
    {
        $this->assertSame(
            1,
            preg_match('/<section\b[^>]*aria-labelledby="donatur-terbaru"[^>]*>(.*?)<\/section>/s', $html, $cocok),
        );

        return $cocok[0];
    }

    private function buatSedekahLunas(
        User $user,
        Dana $dana,
        int $nominal,
        CarbonImmutable $lunasAt,
        bool $sembunyikanNama = false,
    ): SedekahQris {
        static $urutan = 0;
        $urutan++;

        return SedekahQris::create([
            'referensi' => sprintf('SQ-01BRDLNS%04d', $urutan),
            'user_id' => $user->id,
            'dana_id' => $dana->id,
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

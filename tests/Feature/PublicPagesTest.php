<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\Dasbor\Ringkasan;
use App\Models\Kabar;
use App\Models\Kegiatan;
use App\Models\Setting;
use App\Models\User;
use App\Support\JadwalSholat;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_beranda_shows_masjid_name(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Masjid Bukit Palma');
        $response->assertSee('Jl. Bukit Palma, Citraland Utara, Pakal, Surabaya 60197');
        $response->assertSee('lang="id"', false);
        $response->assertSee('<title>Masjid Bukit Palma</title>', false);
    }

    public function test_profil_shows_facts(): void
    {
        $response = $this->get('/about');

        $response->assertOk();
        $response->assertSee('2008');
        $response->assertSee('720');
        $response->assertSee('350');
        $response->assertSee('Hibah dari Citraland');
        $response->assertSee('<title>Profil — Masjid Bukit Palma</title>', false);
    }

    public function test_navigation_uses_wire_navigate(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('href="'.route('profil').'"', false);
        $response->assertSee('wire:navigate', false);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('profil'), '/').'")(?=[^>]*wire:navigate)[^>]*>/',
            $response->getContent(),
        );
    }

    public function test_active_navigation_link_marks_current_page(): void
    {
        $beranda = $this->get('/');
        $beranda->assertOk();
        $this->assertAriaCurrentHanyaUntukRute(
            $beranda->getContent(),
            route('beranda'),
            'page',
            ['menu-atas', 'bilah'],
        );

        $struktur = $this->get(route('struktur'));
        $struktur->assertOk();
        $this->assertAriaCurrentHanyaUntukRute(
            $struktur->getContent(),
            route('struktur'),
            'page',
            ['lainnya'],
        );

        $profil = $this->get('/about');
        $profil->assertOk();
        $this->assertAriaCurrentHanyaUntukRute(
            $profil->getContent(),
            route('profil'),
            'page',
            [],
        );
    }

    public function test_urutan_menu_utama_untuk_tamu_dan_pengurus(): void
    {
        $tamu = $this->get('/');
        $tamu->assertOk();

        $htmlTamu = $tamu->getContent();
        $this->assertStringNotContainsString('menu-tombol', $htmlTamu);
        $this->assertStringNotContainsString('aria-controls="menu-utama"', $htmlTamu);

        $menuAtas = $this->ambilBagian($htmlTamu, 'menu-atas');
        $this->assertUrutanTeks($menuAtas, [
            'Beranda',
            'Jadwal',
            'Kegiatan',
            'Donasi',
            'Keuangan',
            'Lainnya',
        ]);

        foreach ([
            'Beranda' => route('beranda'),
            'Jadwal' => route('jadwal-sholat'),
            'Kegiatan' => route('kegiatan'),
            'Donasi' => route('donasi'),
            'Keuangan' => route('keuangan'),
        ] as $label => $url) {
            $this->assertMatchesRegularExpression(
                '/<a\b(?=[^>]*href="'.preg_quote($url, '/').'")(?=[^>]*wire:navigate)[^>]*>\s*'.preg_quote($label, '/').'\s*<\/a>/',
                $menuAtas,
            );
        }

        $this->assertMatchesRegularExpression(
            '/<button\b(?=[^>]*type="button")(?=[^>]*popovertarget="lainnya")[^>]*>\s*Lainnya\s*<\/button>/',
            $menuAtas,
        );

        $pengurus = User::factory()->withRoles(Role::Sekretariat)->create();
        $halamanPengurus = $this->actingAs($pengurus)->get('/');
        $halamanPengurus->assertOk();

        $htmlPengurus = $halamanPengurus->getContent();
        $kopPengurus = $this->ambilBagian($htmlPengurus, 'header');
        $lainnyaPengurus = $this->ambilBagian($htmlPengurus, 'lainnya');

        $this->assertStringNotContainsString('Panel', $kopPengurus.$lainnyaPengurus);
        $this->assertStringNotContainsString('Akun Saya', $kopPengurus.$lainnyaPengurus);
        $this->assertStringNotContainsString('Relawan', $kopPengurus.$lainnyaPengurus);
    }

    public function test_bilah_bawah_berisi_lima_tujuan_berurutan(): void
    {
        $response = $this->get('/');
        $response->assertOk();

        $bilah = $this->ambilBagian($response->getContent(), 'bilah');
        $this->assertUrutanTeks($bilah, [
            'Beranda',
            'Jadwal',
            'Kegiatan',
            'Donasi',
            'Lainnya',
        ]);

        foreach ([
            'Beranda' => route('beranda'),
            'Jadwal' => route('jadwal-sholat'),
            'Kegiatan' => route('kegiatan'),
            'Donasi' => route('donasi'),
        ] as $label => $url) {
            $this->assertMatchesRegularExpression(
                '/<a\b(?=[^>]*href="'.preg_quote($url, '/').'")(?=[^>]*wire:navigate)[^>]*>.*?'.preg_quote($label, '/').'\s*<\/a>/s',
                $bilah,
            );
        }

        $this->assertMatchesRegularExpression(
            '/<button\b(?=[^>]*type="button")(?=[^>]*popovertarget="lainnya")[^>]*>.*?Lainnya\s*<\/button>/s',
            $bilah,
        );
    }

    public function test_lainnya_berisi_tautan_dan_tombol_tema(): void
    {
        $response = $this->get('/');
        $response->assertOk();

        $lainnya = $this->ambilBagian($response->getContent(), 'lainnya');
        $this->assertUrutanTeks($lainnya, [
            'Kabar',
            'Donatur',
            'Struktur',
            'Mode gelap',
        ]);

        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$lainnya, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);
        $daftarTautan = $xpath->query("//nav[@aria-label='Menu lainnya']//a");
        $this->assertNotFalse($daftarTautan);
        $this->assertSame(3, $daftarTautan->length);

        $diharapkan = [
            ['Kabar', route('kabar')],
            ['Donatur', route('donatur')],
            ['Struktur', route('struktur')],
        ];

        foreach ($diharapkan as $i => [$label, $url]) {
            $tautan = $daftarTautan->item($i);
            $this->assertNotNull($tautan);
            $this->assertSame($url, $tautan->attributes?->getNamedItem('href')?->nodeValue);
            $this->assertNotNull($tautan->attributes?->getNamedItem('wire:navigate'));
            $this->assertSame($label, trim($tautan->textContent));
        }

        foreach ([
            'Keuangan' => route('keuangan'),
            'Galeri' => route('galeri'),
            'Profil' => route('profil'),
            'Kontak' => route('kontak'),
            'Privasi' => route('privasi'),
        ] as $label => $url) {
            $this->assertStringNotContainsString($label, $lainnya);
            $this->assertStringNotContainsString('href="'.$url.'"', $lainnya);
        }

        $this->assertMatchesRegularExpression(
            '/<button\b(?=[^>]*type="button")(?=[^>]*data-ganti-tema)[^>]*>.*?Mode gelap.*?Mode terang.*?<\/button>/s',
            $lainnya,
        );
    }

    public function test_tamu_melihat_masuk_akun_melihat_dasbor(): void
    {
        $tamu = $this->get('/');
        $tamu->assertOk();

        $kopTamu = $this->ambilBagian($tamu->getContent(), 'header');
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('login'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Masuk\s*<\/a>/',
            $kopTamu,
        );
        $this->assertStringNotContainsString('Dasbor', $kopTamu);
        $this->assertStringNotContainsString(Ringkasan::getUrl(), $kopTamu);

        $akun = User::factory()->create(['name' => 'Budi Santoso']);
        $login = $this->actingAs($akun)->get('/');
        $login->assertOk();

        $kopLogin = $this->ambilBagian($login->getContent(), 'header');
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(Ringkasan::getUrl(), '/').'")(?![^>]*wire:navigate)[^>]*>\s*<span\b[^>]*aria-hidden="true"[^>]*>\s*B\s*<\/span>\s*<span>\s*Dasbor\s*<\/span>\s*<\/a>/s',
            $kopLogin,
        );
        $this->assertStringNotContainsString('Masuk', $kopLogin);
        $this->assertStringNotContainsString(route('login'), $kopLogin);
    }

    public function test_keluar_hanya_untuk_akun_login(): void
    {
        $tamu = $this->get('/');
        $tamu->assertOk();
        $tamu->assertDontSee('Keluar');
        $tamu->assertDontSee('action="'.route('logout').'"', false);

        $akun = User::factory()->create(['name' => 'Siti Aminah']);
        $login = $this->actingAs($akun)->get('/');
        $login->assertOk();

        $lainnya = $this->ambilBagian($login->getContent(), 'lainnya');
        $this->assertMatchesRegularExpression(
            '/<form\b(?=[^>]*method="POST")(?=[^>]*action="'.preg_quote(route('logout'), '/').'")[^>]*>.*?<button\b[^>]*type="submit"[^>]*>\s*Keluar\s*<\/button>.*?<\/form>/is',
            $lainnya,
        );
    }

    public function test_penutup_berisi_alamat_dan_tautan(): void
    {
        $response = $this->get('/');
        $response->assertOk();

        $footer = $this->ambilBagian($response->getContent(), 'footer');
        $this->assertStringContainsString(config('masjid.nama'), $footer);
        $this->assertStringContainsString('Jl. Bukit Palma, Citraland Utara, Pakal, Surabaya 60197', $footer);
        $this->assertStringNotContainsString('aria-current', $footer);
        $this->assertStringNotContainsString('Donatur', $footer);
        $this->assertMatchesRegularExpression('/<nav\b[^>]*aria-label="Tautan penutup"[^>]*>/', $footer);

        $this->assertUrutanTeks($footer, [
            'Keuangan',
            'Galeri',
            'Profil',
            'Struktur',
            'Kontak',
            'Privasi',
        ]);

        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$footer, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);
        $daftarTautan = $xpath->query("//nav[@aria-label='Tautan penutup']//a");
        $this->assertNotFalse($daftarTautan);
        $this->assertSame(6, $daftarTautan->length);

        foreach ([
            ['Keuangan', route('keuangan')],
            ['Galeri', route('galeri')],
            ['Profil', route('profil')],
            ['Struktur', route('struktur')],
            ['Kontak', route('kontak')],
            ['Privasi', route('privasi')],
        ] as $i => [$label, $url]) {
            $tautan = $daftarTautan->item($i);
            $this->assertNotNull($tautan);
            $this->assertSame($url, $tautan->attributes?->getNamedItem('href')?->nodeValue);
            $this->assertNotNull($tautan->attributes?->getNamedItem('wire:navigate'));
            $this->assertSame($label, trim($tautan->textContent));
        }

        Setting::put('profil', [
            'alamat' => null,
        ]);

        $tanpaAlamat = $this->get('/');
        $tanpaAlamat->assertOk();
        $footerTanpaAlamat = $this->ambilBagian($tanpaAlamat->getContent(), 'footer');
        $this->assertStringNotContainsString('Jl. Bukit Palma, Citraland Utara, Pakal, Surabaya 60197', $footerTanpaAlamat);
    }

    public function test_aria_current_aktif_untuk_halaman_kegiatan_kabar_dan_detail(): void
    {
        $kegiatan = Kegiatan::factory()->create(['tampil' => true]);
        $kabar = Kabar::factory()->create(['tampil' => true]);

        foreach ([
            [route('kegiatan'), route('kegiatan'), 'Kegiatan', 'page', ['menu-atas', 'bilah']],
            [route('kegiatan.detail', $kegiatan), route('kegiatan'), 'Kegiatan', 'true', ['menu-atas', 'bilah']],
            [route('kabar'), route('kabar'), 'Kabar', 'page', ['lainnya']],
            [route('kabar.detail', $kabar), route('kabar'), 'Kabar', 'true', ['lainnya']],
            [route('donatur'), route('donatur'), 'Donatur', 'page', ['lainnya']],
            [route('struktur'), route('struktur'), 'Struktur', 'page', ['lainnya']],
        ] as [$url, $hrefAktif, $labelAktif, $nilaiAria, $wadahWajib]) {
            $response = $this->get($url);
            $response->assertOk();

            $html = $response->getContent();
            $this->assertAriaCurrentHanyaUntukRute($html, $hrefAktif, $nilaiAria, $wadahWajib);
            $this->assertMatchesRegularExpression(
                '/<a\b(?=[^>]*href="'.preg_quote($hrefAktif, '/').'")(?=[^>]*aria-current="'.$nilaiAria.'")[^>]*>(?:(?!<\/a>).)*?\b'.preg_quote($labelAktif, '/').'\b(?:(?!<\/a>).)*?<\/a>/s',
                $html,
            );
        }
    }

    public function test_kaki_halaman_menampilkan_tautan_profil_dan_route_opsional(): void
    {
        $response = $this->get('/');
        $response->assertOk();

        $footer = $this->ambilBagian($response->getContent(), 'footer');
        $this->assertUrutanTeks($footer, [
            'Keuangan',
            'Galeri',
            'Profil',
            'Struktur',
            'Kontak',
            'Privasi',
        ]);
        foreach (['keuangan', 'galeri', 'profil', 'struktur', 'kontak', 'privasi'] as $namaRoute) {
            $this->assertMatchesRegularExpression(
                '/<a\b(?=[^>]*href="'.preg_quote(route($namaRoute), '/').'")(?=[^>]*wire:navigate)[^>]*>/',
                $footer,
            );
        }
        $this->assertStringNotContainsString('aria-current="page"', $footer);
    }

    public function test_kaki_halaman_menggunakan_alamat_dari_profil_masjid(): void
    {
        Setting::put('profil', [
            'alamat' => 'Jl. Bukit Palma Blok E9 No. 1, Surabaya',
        ]);

        $response = $this->get('/');
        $response->assertOk();

        $footer = $this->ambilBagian($response->getContent(), 'footer');
        $this->assertStringContainsString('Jl. Bukit Palma Blok E9 No. 1, Surabaya', $footer);
        $this->assertStringNotContainsString('Jl. Bukit Palma, Citraland Utara, Pakal, Surabaya 60197', $footer);
        $this->assertMatchesRegularExpression(
            '/<p\b(?![^>]*\btruncate\b)[^>]*>\s*Jl\. Bukit Palma Blok E9 No\. 1, Surabaya\s*<\/p>/s',
            $footer,
        );
    }

    public function test_halaman_publik_memuat_huruf_atap_sujud(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertIsString($css);
        $this->assertStringContainsString("font-family: 'Schibsted Grotesk'", $css);
        $this->assertStringContainsString("font-family: 'Atkinson Hyperlegible Next'", $css);
        $this->assertStringContainsString('--color-batu:', $css);
        $this->assertStringNotContainsString("'Plus Jakarta Sans'", $css);
    }

    public function test_cincin_fokus_memiliki_kontras_di_batu_langit_dan_sedekah(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertIsString($css);
        $this->assertStringNotContainsString('outline: 3px solid var(--color-emas);', $css);
        $this->assertMatchesRegularExpression(
            '/^\s*:focus-visible\s*\{[^}]*outline:\s*3px\s+solid\s+var\(--color-emas-teks\)\s*;/m',
            $css,
        );
        $this->assertMatchesRegularExpression(
            '/^\s*\.langit\s+:focus-visible\s*\{[^}]*outline-color:\s*var\(--teks-langit\)\s*;/m',
            $css,
        );
        $this->assertMatchesRegularExpression(
            '/^\s*\.sedekah\s+:focus-visible\s*\{[^}]*outline-color:\s*var\(--pita-tautan\)\s*;/m',
            $css,
        );
    }

    public function test_halaman_publik_memuat_data_jadwal_pada_body(): void
    {
        $hari = CarbonImmutable::parse('2026-12-03 10:00', 'Asia/Jakarta');
        Carbon::setTestNow($hari);

        $jadwal = JadwalSholat::hari($hari);
        $diharapkan = [
            'imsak' => $jadwal['imsak'],
            'subuh' => $jadwal['subuh'],
            'terbit' => $jadwal['terbit'],
            'zuhur' => $jadwal['dzuhur'],
            'asar' => $jadwal['ashar'],
            'maghrib' => $jadwal['maghrib'],
            'isya' => $jadwal['isya'],
        ];

        foreach (['/prayer-times', '/contact'] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertSee('data-jadwal=', false);

            $dom = new DOMDocument;
            $dom->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new DOMXPath($dom);
            $body = $xpath->query('//body')->item(0);

            $this->assertNotNull($body, "Elemen body tidak ditemukan di {$url}.");
            $mentah = $body->attributes?->getNamedItem('data-jadwal')?->nodeValue;
            $this->assertIsString($mentah, "Atribut data-jadwal tidak ditemukan di {$url}.");
            $this->assertStringContainsString($jadwal['subuh'], $mentah);
            $this->assertSame($diharapkan, json_decode($mentah, true, 512, JSON_THROW_ON_ERROR));
        }
    }

    /**
     * @param  list<string>  $wadahWajib
     */
    private function assertAriaCurrentHanyaUntukRute(
        string $html,
        string $hrefAktif,
        string $nilaiAria,
        array $wadahWajib,
    ): void {
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);

        $aktif = $xpath->query(
            "//header[contains(concat(' ', normalize-space(@class), ' '), ' kop ')]//*[@aria-current]"
            ." | //nav[contains(concat(' ', normalize-space(@class), ' '), ' bilah ')]//*[@aria-current]"
            ." | //*[@id='lainnya']//*[@aria-current]"
            .' | //footer//*[@aria-current]'
            .' | //a[@aria-current and not(ancestor::main)]',
        );
        $this->assertNotFalse($aktif);
        $this->assertSame(count($wadahWajib), $aktif->length, "Jumlah aria-current untuk {$hrefAktif} harus ".count($wadahWajib).'.');

        foreach ($aktif as $simpul) {
            $this->assertSame('a', $simpul->nodeName);
            $this->assertSame($hrefAktif, $simpul->attributes?->getNamedItem('href')?->nodeValue);
            $this->assertSame($nilaiAria, $simpul->attributes?->getNamedItem('aria-current')?->nodeValue);
        }

        foreach (['menu-atas', 'bilah', 'lainnya'] as $wadah) {
            $kueriWadah = $wadah === 'lainnya'
                ? "//*[@id='lainnya']//a[@href='{$hrefAktif}' and @aria-current='{$nilaiAria}']"
                : "//nav[contains(concat(' ', normalize-space(@class), ' '), ' {$wadah} ')]//a[@href='{$hrefAktif}' and @aria-current='{$nilaiAria}']";

            $jumlahDiharapkan = in_array($wadah, $wadahWajib, true) ? 1 : 0;
            $this->assertSame($jumlahDiharapkan, $xpath->query($kueriWadah)->length, "Wadah {$wadah} tidak sesuai untuk {$hrefAktif}.");
        }

        $this->assertSame(0, $xpath->query('//footer//*[@aria-current]')->length);
    }

    private function ambilBagian(string $html, string $bagian): string
    {
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);

        $kueri = match ($bagian) {
            'header' => "//header[contains(concat(' ', normalize-space(@class), ' '), ' kop ')]",
            'menu-atas' => "//nav[contains(concat(' ', normalize-space(@class), ' '), ' menu-atas ')]",
            'bilah' => "//nav[contains(concat(' ', normalize-space(@class), ' '), ' bilah ')]",
            'lainnya' => "//*[@id='lainnya']",
            default => '//footer',
        };

        $hasil = $xpath->query($kueri);
        $this->assertNotFalse($hasil);
        $this->assertGreaterThan(0, $hasil->length, "Elemen {$bagian} tidak ditemukan.");

        return (string) $dom->saveHTML($hasil->item(0));
    }

    /**
     * @param  list<string>  $daftarTeks
     */
    private function assertUrutanTeks(string $html, array $daftarTeks): void
    {
        $teks = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $posisiSebelumnya = -1;

        foreach ($daftarTeks as $item) {
            $posisi = mb_strpos($teks, $item, max(0, $posisiSebelumnya + 1));
            $this->assertNotFalse($posisi, "Teks \"{$item}\" tidak ditemukan sesuai urutan pada bagian HTML.");
            $posisiSebelumnya = $posisi;
        }
    }
}

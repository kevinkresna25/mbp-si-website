<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Kabar;
use App\Models\Kegiatan;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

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
        $this->assertSame(1, substr_count($beranda->getContent(), 'aria-current="page"'));
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('beranda'), '/').'")(?=[^>]*aria-current="page")[^>]*>/',
            $beranda->getContent(),
        );

        $profil = $this->get('/about');
        $profil->assertOk();
        $this->assertSame(1, substr_count($profil->getContent(), 'aria-current="page"'));
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('profil'), '/').'")(?=[^>]*aria-current="page")[^>]*>/',
            $profil->getContent(),
        );
    }

    public function test_urutan_menu_utama_untuk_tamu_dan_pengurus(): void
    {
        $tamu = $this->get('/');
        $tamu->assertOk();

        $navTamu = $this->ambilBagian($tamu->getContent(), 'nav');
        $this->assertUrutanTeks($navTamu, [
            'Beranda',
            'Kegiatan',
            'Kabar',
            'Jadwal Sholat',
            'Keuangan',
            'Donasi',
            'Profil',
            'Kontak',
            'Masuk',
            'Mode gelap',
        ]);
        $this->assertMatchesRegularExpression('/<button\b[^>]*class="[^"]*\bmenu-tombol\b[^"]*\blg:hidden\b[^"]*"[^>]*>.*?Menu/s', $navTamu);
        $this->assertMatchesRegularExpression('/<nav\b[^>]*aria-label="Navigasi utama"[^>]*class="[^"]*\blg:w-full\b/', $navTamu);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('kegiatan'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Kegiatan\s*<\/a>/',
            $navTamu,
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('kabar'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Kabar\s*<\/a>/',
            $navTamu,
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('kontak'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Kontak\s*<\/a>/',
            $navTamu,
        );

        $pengurus = User::factory()->withRoles(Role::Sekretariat)->create();
        $halamanPengurus = $this->actingAs($pengurus)->get('/');
        $halamanPengurus->assertOk();

        $navPengurus = $this->ambilBagian($halamanPengurus->getContent(), 'nav');
        $this->assertUrutanTeks($navPengurus, [
            'Beranda',
            'Kegiatan',
            'Kabar',
            'Jadwal Sholat',
            'Keuangan',
            'Donasi',
            'Profil',
            'Kontak',
            'Dasbor',
            'Keluar',
            'Mode gelap',
        ]);
        $this->assertStringNotContainsString('Panel', $navPengurus);
        $this->assertStringNotContainsString('Akun Saya', $navPengurus);
        $this->assertStringNotContainsString('Relawan', $navPengurus);
    }

    public function test_aria_current_aktif_untuk_halaman_kegiatan_kabar_dan_detail(): void
    {
        $kegiatan = Kegiatan::factory()->create(['tampil' => true]);
        $kabar = Kabar::factory()->create(['tampil' => true]);

        foreach ([
            [route('kegiatan'), route('kegiatan'), 'Kegiatan', 'page'],
            [route('kegiatan.detail', $kegiatan), route('kegiatan'), 'Kegiatan', 'true'],
            [route('kabar'), route('kabar'), 'Kabar', 'page'],
            [route('kabar.detail', $kabar), route('kabar'), 'Kabar', 'true'],
            [route('kontak'), route('kontak'), 'Kontak', 'page'],
        ] as [$url, $hrefAktif, $labelAktif, $nilaiAria]) {
            $response = $this->get($url);
            $response->assertOk();

            $html = $response->getContent();
            $nilaiLain = $nilaiAria === 'page' ? 'true' : 'page';
            $this->assertSame(1, substr_count($html, 'aria-current="'.$nilaiAria.'"'), "URL {$url} harus memiliki tepat satu aria-current={$nilaiAria}.");
            $this->assertSame(0, substr_count($html, 'aria-current="'.$nilaiLain.'"'), "URL {$url} tidak boleh memiliki aria-current={$nilaiLain}.");
            $this->assertMatchesRegularExpression(
                '/<a\b(?=[^>]*href="'.preg_quote($hrefAktif, '/').'")(?=[^>]*aria-current="'.$nilaiAria.'")[^>]*>\s*'.preg_quote($labelAktif, '/').'\s*<\/a>/',
                $html,
            );
        }
    }

    public function test_kaki_halaman_menampilkan_tautan_profil_dan_route_opsional(): void
    {
        $response = $this->get('/');
        $response->assertOk();

        $footer = $this->ambilBagian($response->getContent(), 'footer');
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('profil'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Profil\s*<\/a>/',
            $footer,
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('galeri'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Galeri\s*<\/a>/',
            $footer,
        );
        $this->assertStringNotContainsString('aria-current="page"', $footer);

        Route::get('/__uji-struktur', fn (): string => 'ok')->name('struktur');
        Route::get('/__uji-kontak', fn (): string => 'ok')->name('kontak');
        Route::get('/__uji-privasi', fn (): string => 'ok')->name('privasi');
        app('router')->getRoutes()->refreshNameLookups();

        $denganRoute = $this->get('/');
        $denganRoute->assertOk();

        $footerLengkap = $this->ambilBagian($denganRoute->getContent(), 'footer');
        $this->assertUrutanTeks($footerLengkap, [
            'Profil',
            'Donatur',
            'Galeri',
            'Struktur Organisasi',
            'Kontak',
            'Kebijakan Privasi',
        ]);
        foreach (['profil', 'donatur', 'galeri', 'struktur', 'kontak', 'privasi'] as $namaRoute) {
            $this->assertMatchesRegularExpression(
                '/<a\b(?=[^>]*href="'.preg_quote(route($namaRoute), '/').'")(?=[^>]*wire:navigate)[^>]*>/',
                $footerLengkap,
            );
        }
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
    }

    public function test_subjudul_header_menggunakan_alamat_dari_profil_masjid(): void
    {
        $bawaan = $this->get('/');
        $bawaan->assertOk();

        $headerBawaan = $this->ambilBagian($bawaan->getContent(), 'header');
        $this->assertStringContainsString('Jl. Bukit Palma, Citraland Utara, Pakal, Surabaya 60197', $headerBawaan);

        Setting::put('profil', [
            'alamat' => 'Jl. Bukit Palma Blok E9 No. 1, Surabaya',
        ]);

        $diubah = $this->get('/');
        $diubah->assertOk();

        $headerDiubah = $this->ambilBagian($diubah->getContent(), 'header');
        $this->assertStringContainsString('Jl. Bukit Palma Blok E9 No. 1, Surabaya', $headerDiubah);
        $this->assertStringNotContainsString('Citraland Utara, Surabaya', $headerDiubah);
        $this->assertMatchesRegularExpression(
            '/<span\b(?=[^>]*class="[^"]*\btruncate\b[^"]*")(?![^>]*\[overflow-wrap:anywhere\])[^>]*>\s*Jl\. Bukit Palma Blok E9 No\. 1, Surabaya\s*<\/span>/s',
            $headerDiubah,
        );

        $footerDiubah = $this->ambilBagian($diubah->getContent(), 'footer');
        $this->assertMatchesRegularExpression(
            '/<p\b(?![^>]*\btruncate\b)[^>]*>\s*Jl\. Bukit Palma Blok E9 No\. 1, Surabaya\s*<\/p>/s',
            $footerDiubah,
        );

        Setting::put('profil', [
            'alamat' => null,
        ]);

        $kosong = $this->get('/');
        $kosong->assertOk();

        $headerKosong = $this->ambilBagian($kosong->getContent(), 'header');
        $this->assertStringNotContainsString('Citraland Utara, Surabaya', $headerKosong);
        $this->assertStringNotContainsString('Jl. Bukit Palma Blok E9 No. 1, Surabaya', $headerKosong);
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

    private function ambilBagian(string $html, string $tag): string
    {
        $cocok = [];
        $pola = match ($tag) {
            'header' => '/<header\b[^>]*>.*?<\/header>/s',
            'nav' => '/<nav\b[^>]*aria-label="Navigasi utama"[^>]*>.*?<\/nav>/s',
            default => '/<footer\b[^>]*>.*?<\/footer>/s',
        };

        $this->assertSame(1, preg_match($pola, $html, $cocok), "Elemen {$tag} tidak ditemukan.");

        return $cocok[0];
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

<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfilHalamanTest extends TestCase
{
    use RefreshDatabase;

    public function test_kepala_visi_dan_urutan_bagian(): void
    {
        Setting::put('profil', [
            'alamat' => 'Jl. Bukit Palma Blok A1, Surabaya',
            'visi' => '<p>Menjadi masjid yang memakmurkan jamaah Bukit Palma.</p>',
            'misi' => '<ul><li><p>Menyelenggarakan sholat berjamaah.</p></li></ul>',
            'sejarah' => '<p>Masjid berdiri pada tahun 2008.</p>',
            'tautan_peta' => 'https://maps.app.goo.gl/MasjidBukitPalma',
        ]);

        $response = $this->get('/about');
        $response->assertOk()
            ->assertDontSee('Struktur Organisasi')
            ->assertDontSee('<nav aria-label="Tautan terkait profil"', false);

        $html = $response->getContent();

        $this->assertMatchesRegularExpression('/<h1\b[^>]*>\s*Profil\s*<\/h1>/', $html);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('struktur'), '/').'")(?=[^>]*wire:navigate)(?=[^>]*class="[^"]*\bprofil-tautan\b[^"]*")[^>]*>.*?Struktur.*?<\/a>/s',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/<figure\b[^>]*class="[^"]*\bprofil-visi\b[^"]*"[^>]*>.*?<blockquote>.*?Menjadi masjid yang memakmurkan jamaah Bukit Palma\..*?<\/blockquote>.*?<figcaption>Visi Masjid Bukit Palma<\/figcaption>.*?<\/figure>/s',
            $html,
        );

        $posVisi = strpos($html, 'profil-visi');
        $posFakta = strpos($html, 'profil-fakta');
        $posLokasi = strpos($html, 'profil-lokasi');
        $posMisi = strpos($html, 'profil-misi');
        $posSejarah = strpos($html, 'profil-sejarah');

        $this->assertNotFalse($posVisi);
        $this->assertNotFalse($posFakta);
        $this->assertNotFalse($posLokasi);
        $this->assertNotFalse($posMisi);
        $this->assertNotFalse($posSejarah);

        $this->assertLessThan($posFakta, $posVisi);
        $this->assertLessThan($posLokasi, $posFakta);
        $this->assertLessThan($posMisi, $posLokasi);
        $this->assertLessThan($posSejarah, $posMisi);
    }

    public function test_visi_kosong_tanpa_figure(): void
    {
        $this->get('/about')
            ->assertOk()
            ->assertDontSee('profil-visi')
            ->assertDontSee('Visi Masjid Bukit Palma');

        Setting::put('profil', [
            'visi' => '<p>   </p>',
        ]);

        $this->get('/about')
            ->assertOk()
            ->assertDontSee('profil-visi')
            ->assertDontSee('Visi Masjid Bukit Palma');
    }

    public function test_angka_fakta(): void
    {
        // Bawaan config: tiga angka besar + baris status tanah, tanpa alamat di bagian fakta.
        $bawaan = $this->get('/about');
        $bawaan->assertOk()
            ->assertSee('<dl class="profil-angka" style="--n: 3">', false)
            ->assertSee('<dd class="angka">2008</dd>', false)
            ->assertSee('<dd class="angka">720<small>m²</small></dd>', false)
            ->assertSee('<dd class="angka">350<small>m²</small></dd>', false)
            ->assertSee('<dl class="profil-baris">', false)
            ->assertSee('<dt>Status tanah</dt>', false)
            ->assertSee('<dd>Hibah dari Citraland</dd>', false);

        $htmlBawaan = $bawaan->getContent();
        $this->assertSame(1, preg_match('/<section\b[^>]*class="[^"]*\bprofil-fakta\b[^"]*"[^>]*>(.*?)<\/section>/s', $htmlBawaan, $cocokFakta));
        $this->assertStringNotContainsString('Jl. Bukit Palma', $cocokFakta[1]);

        // Luas >= 1000 diformat dengan titik ribuan dan 2 angka memakai --n: 2.
        Setting::put('profil', [
            'tahun_berdiri' => 2008,
            'luas_tanah_m2' => 1250,
            'luas_bangunan_m2' => null,
            'status_tanah' => 'Wakaf',
        ]);

        $this->get('/about')
            ->assertOk()
            ->assertSee('<dl class="profil-angka" style="--n: 2">', false)
            ->assertSee('<dd class="angka">2008</dd>', false)
            ->assertSee('<dd class="angka">1.250<small>m²</small></dd>', false);

        // Hanya tahun berdiri terisi: tanpa profil-angka, masuk profil-baris.
        Setting::put('profil', [
            'tahun_berdiri' => 2008,
            'luas_tanah_m2' => null,
            'luas_bangunan_m2' => null,
            'status_tanah' => 'Hibah dari Citraland',
        ]);

        $satuTahun = $this->get('/about');
        $satuTahun->assertOk()
            ->assertDontSee('profil-angka')
            ->assertSee('<dl class="profil-baris">', false)
            ->assertSee('<dt>Berdiri</dt>', false)
            ->assertSee('<dd>2008</dd>', false)
            ->assertSee('<dt>Status tanah</dt>', false)
            ->assertSee('<dd>Hibah dari Citraland</dd>', false);

        // Hanya luas tanah terisi: masuk profil-baris dengan spasi sebelum m².
        Setting::put('profil', [
            'tahun_berdiri' => null,
            'luas_tanah_m2' => 720,
            'luas_bangunan_m2' => null,
            'status_tanah' => null,
        ]);

        $this->get('/about')
            ->assertOk()
            ->assertDontSee('profil-angka')
            ->assertSee('<dl class="profil-baris">', false)
            ->assertSee('<dt>Luas tanah</dt>', false)
            ->assertSee('<dd>720 m²</dd>', false);

        // Semua angka dan status tanah null: bagian fakta hilang seluruhnya.
        Setting::put('profil', [
            'alamat' => 'Jl. Bukit Palma Tetap Ada',
            'tahun_berdiri' => null,
            'luas_tanah_m2' => null,
            'luas_bangunan_m2' => null,
            'status_tanah' => null,
        ]);

        $this->get('/about')
            ->assertOk()
            ->assertDontSee('profil-fakta')
            ->assertDontSee('<dl', false);
    }

    public function test_lokasi_dan_kontak(): void
    {
        Setting::put('profil', [
            'alamat' => 'Jl. Bukit Palma Blok C2, Surabaya',
            'tautan_peta' => 'https://maps.app.goo.gl/MasjidBukitPalma',
            'no_wa' => '0812-3456-7890',
            'email' => 'takmir@masjidbukitpalma.or.id',
        ]);

        $response = $this->get('/about');
        $response->assertOk()
            ->assertSee('Jl. Bukit Palma Blok C2, Surabaya')
            ->assertSee('Buka di Google Maps')
            ->assertSee('Hubungi pengurus')
            ->assertSee('WhatsApp, email, atau kirim pesan')
            ->assertDontSee('wa.me', false)
            ->assertDontSee('mailto:', false);

        $html = $response->getContent();

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="https:\/\/maps\.app\.goo\.gl\/MasjidBukitPalma")(?=[^>]*target="_blank")(?=[^>]*rel="noopener noreferrer")[^>]*>.*?Jl\. Bukit Palma Blok C2, Surabaya.*?Buka di Google Maps.*?\(buka di tab baru\).*?<\/a>/s',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('kontak'), '/').'")(?=[^>]*wire:navigate)[^>]*>.*?Hubungi pengurus.*?WhatsApp, email, atau kirim pesan.*?<\/a>/s',
            $html,
        );

        // Alamat kosong tetapi peta sah: judul langsung "Buka di Google Maps" tanpa baris kecil kedua.
        Setting::put('profil', [
            'alamat' => null,
            'tautan_peta' => 'https://maps.app.goo.gl/MasjidBukitPalma',
        ]);

        $tanpaAlamat = $this->get('/about');
        $tanpaAlamat->assertOk()
            ->assertSee('<b>Buka di Google Maps</b>', false);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="https:\/\/maps\.app\.goo\.gl\/MasjidBukitPalma")(?=[^>]*target="_blank")(?=[^>]*rel="noopener noreferrer")[^>]*>.*?<b>Buka di Google Maps<\/b>.*?<\/a>/s',
            $tanpaAlamat->getContent(),
        );

        // Peta tidak sah: alamat tampil tanpa tautan peta.
        Setting::put('profil', [
            'alamat' => 'Jl. Bukit Palma Tanpa Peta Sah',
            'tautan_peta' => 'https://evil.example',
        ]);

        $petaTidakSah = $this->get('/about');
        $petaTidakSah->assertOk()
            ->assertSee('Jl. Bukit Palma Tanpa Peta Sah')
            ->assertDontSee('https://evil.example', false)
            ->assertDontSee('Buka di Google Maps');

        $this->assertSame(1, preg_match('/<ul\b[^>]*class="[^"]*\bprofil-kontak\b[^"]*"[^>]*>(.*?)<\/ul>/s', $petaTidakSah->getContent(), $cocokKontak));
        $this->assertMatchesRegularExpression('/<li>\s*<div>.*?<b>Jl\. Bukit Palma Tanpa Peta Sah<\/b>.*?<\/div>\s*<\/li>/s', $cocokKontak[1]);
    }

    public function test_misi_dan_sejarah_html_bersih(): void
    {
        Setting::put('profil', [
            'misi' => '<ul><li><p>Satu</p></li><li><p>Dua</p></li></ul>',
            'sejarah' => '<script>alert(1)</script><p><img src="x" onerror="alert(2)">Sejarah masjid yang aman.</p>',
        ]);

        $response = $this->get('/about');
        $response->assertOk()
            ->assertSee('Sejarah masjid yang aman.')
            ->assertDontSee('alert(1)', false)
            ->assertDontSee('onerror', false);

        $html = $response->getContent();

        $this->assertSame(1, preg_match('/<section\b[^>]*class="[^"]*\bprofil-misi\b[^"]*"[^>]*>(.*?)<\/section>/s', $html, $cocokMisi));
        $this->assertMatchesRegularExpression(
            '/<div\b[^>]*class="isi-tulisan"[^>]*>\s*<ul><li><p>Satu<\/p><\/li><li><p>Dua<\/p><\/li><\/ul>\s*<\/div>/s',
            $cocokMisi[1],
        );

        $this->assertSame(1, preg_match('/<section\b[^>]*class="[^"]*\bprofil-sejarah\b[^"]*"[^>]*>(.*?)<\/section>/s', $html, $cocokSejarah));
        $this->assertStringContainsString('Sejarah masjid yang aman.', $cocokSejarah[1]);
        $this->assertStringNotContainsString('<script', strtolower($cocokSejarah[1]));
        $this->assertStringNotContainsString('onerror', strtolower($cocokSejarah[1]));

        // Misi berbentuk paragraf tetap tercetak sebagai paragraf biasa.
        Setting::put('profil', [
            'misi' => '<p>Menghidupkan masjid sebagai pusat ibadah warga.</p>',
        ]);

        $paragraf = $this->get('/about');
        $paragraf->assertOk();
        $this->assertSame(1, preg_match('/<section\b[^>]*class="[^"]*\bprofil-misi\b[^"]*"[^>]*>(.*?)<\/section>/s', $paragraf->getContent(), $cocokParagraf));
        $this->assertStringContainsString('<p>Menghidupkan masjid sebagai pusat ibadah warga.</p>', $cocokParagraf[1]);
        $this->assertStringNotContainsString('<ul', $cocokParagraf[1]);
        $this->assertStringNotContainsString('<ol', $cocokParagraf[1]);
    }
}

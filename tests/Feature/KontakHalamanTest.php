<?php

namespace Tests\Feature;

use App\Models\Jamaah;
use App\Models\PesanKontak;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KontakHalamanTest extends TestCase
{
    use RefreshDatabase;

    public function test_kirim_sukses_menampilkan_panel_dan_tulis_lagi(): void
    {
        Livewire::test('pages::kontak')
            ->set('nama', 'Budi Santoso')
            ->set('kontak', '081200000001')
            ->set('pesan', 'Mohon info jadwal kajian pekan depan.')
            ->call('kirim')
            ->assertHasNoErrors()
            ->assertSet('terkirim', true, true)
            ->assertSee('Pesan terkirim')
            ->assertSee('Pengurus akan membalas ke WhatsApp atau email yang Anda tulis.')
            ->assertSee('Tulis pesan lain')
            ->assertDontSee('name="pesan"', false)
            ->assertJs("document.getElementById('status-kontak')?.focus()")
            ->call('tulisLagi')
            ->assertSet('terkirim', false, true)
            ->assertSet('nama', '')
            ->assertSet('kontak', '')
            ->assertSet('pesan', '')
            ->assertHasNoErrors()
            ->assertSee('name="pesan"', false)
            ->assertJs("document.getElementById('nama')?.focus()");

        $this->assertSame(1, PesanKontak::query()->count());
    }

    public function test_tulis_lagi_jamaah_lengkap_fokus_ke_pesan(): void
    {
        $pengguna = User::factory()->tanpaDataDiri()->create();
        Jamaah::factory()->create([
            'user_id' => $pengguna->id,
            'nama' => 'Ahmad Jamaah',
            'no_wa' => '6281234567890',
        ]);

        Livewire::actingAs($pengguna)
            ->test('pages::kontak')
            ->set('pesan', 'Mohon info jadwal pengajian.')
            ->call('kirim')
            ->assertHasNoErrors()
            ->assertSet('terkirim', true, true)
            ->assertSee('Pesan terkirim')
            ->assertDontSee('name="pesan"', false)
            ->assertJs("document.getElementById('status-kontak')?.focus()")
            ->call('tulisLagi')
            ->assertSet('terkirim', false, true)
            ->assertSet('pesan', '')
            ->assertHasNoErrors()
            ->assertSee('name="pesan"', false)
            ->assertJs("document.getElementById('pesan')?.focus()");

        $this->assertSame(1, PesanKontak::query()->count());
    }

    public function test_jebakan_bot_menampilkan_panel_tanpa_menyimpan(): void
    {
        Livewire::test('pages::kontak')
            ->set('nama', 'Bot Pengirim')
            ->set('kontak', 'bot@example.test')
            ->set('pesan', 'Tawaran iklan.')
            ->set('situs', 'https://spam.example')
            ->call('kirim')
            ->assertHasNoErrors()
            ->assertSet('terkirim', true, true)
            ->assertSee('Pesan terkirim')
            ->assertSee('Pengurus akan membalas ke WhatsApp atau email yang Anda tulis.')
            ->assertSee('Tulis pesan lain')
            ->assertDontSee('name="pesan"', false)
            ->assertJs("document.getElementById('status-kontak')?.focus()");

        $this->assertSame(0, PesanKontak::query()->count());
    }

    public function test_galat_tidak_menampilkan_panel(): void
    {
        Livewire::test('pages::kontak')
            ->call('kirim')
            ->assertSet('terkirim', false, true)
            ->assertHasErrors(['nama', 'kontak', 'pesan'])
            ->assertSee('role="alert"', false)
            ->assertDontSee('Pesan terkirim')
            ->assertDontSee('Tulis pesan lain')
            ->assertSee('name="pesan"', false);

        $this->assertSame(0, PesanKontak::query()->count());
    }

    public function test_markup_lengkap(): void
    {
        Setting::put('profil', [
            'no_wa' => '0812-0000-0002',
            'email' => 'sekretariat@masjid.example',
            'tautan_peta' => 'https://maps.app.goo.gl/MasjidBukitPalma',
            'alamat' => 'Jl. Bukit Palma Blok E9 No. 1, Surabaya',
        ]);

        $response = $this->get(route('kontak'));
        $response->assertOk()
            ->assertSee('WhatsApp Masjid')
            ->assertSee('0812-0000-0002')
            ->assertSee('Paling cepat untuk pertanyaan singkat.')
            ->assertSee('mailto:sekretariat@masjid.example', false)
            ->assertSee('sekretariat@<wbr>masjid.example', false)
            ->assertSee('Atau kirim pesan lewat situs')
            ->assertSee('Untuk pesan panjang atau bila tidak memakai WhatsApp.')
            ->assertSee('Pengurus membalas ke nomor atau email ini.')
            ->assertSee('2.000 karakter tersisa')
            ->assertSee('Pesan disimpan 1 tahun lalu dihapus otomatis.')
            ->assertDontSee('neutral-', false)
            ->assertDontSee('Kontak dan Lokasi')
            ->assertDontSee('Pesan dihapus otomatis sesudah 1 tahun.')
            ->assertDontSee('Buka di Google Maps');

        $html = $response->getContent();

        $this->assertMatchesRegularExpression('/<h1\b[^>]*>\s*Kontak\s*<\/h1>/', $html);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('profil'), '/').'")(?=[^>]*wire:navigate)[^>]*>.*?Profil.*?<\/a>/s',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="https:\/\/wa\.me\/6281200000002")(?=[^>]*target="_blank")(?=[^>]*rel="noopener noreferrer")[^>]*>.*?Chat di WhatsApp.*?tab baru.*?<\/a>/s',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/<address\b[^>]*>\s*Jl\. Bukit Palma Blok E9 No\. 1, Surabaya\s*<\/address>/',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="https:\/\/maps\.app\.goo\.gl\/MasjidBukitPalma")(?=[^>]*target="_blank")(?=[^>]*rel="noopener noreferrer")[^>]*>.*?Petunjuk arah.*?tab baru.*?<\/a>/s',
            $html,
        );

        $posWa = strpos($html, 'WhatsApp Masjid');
        $posEmail = strpos($html, 'Email');
        $posArah = strpos($html, 'Petunjuk arah');
        $posForm = strpos($html, 'Atau kirim pesan');

        $this->assertNotFalse($posWa);
        $this->assertNotFalse($posEmail);
        $this->assertNotFalse($posArah);
        $this->assertNotFalse($posForm);

        $this->assertLessThan($posEmail, $posWa);
        $this->assertLessThan($posArah, $posEmail);
        $this->assertLessThan($posForm, $posArah);
    }

    public function test_tanpa_wa_dan_email(): void
    {
        $response = $this->get(route('kontak'));
        $response->assertOk()
            ->assertSee('Jl. Bukit Palma, Citraland Utara, Pakal, Surabaya 60197')
            ->assertSee('Atau kirim pesan lewat situs')
            ->assertDontSee('WhatsApp Masjid')
            ->assertDontSee('wa.me', false)
            ->assertDontSee('mailto:', false)
            ->assertDontSee('kontak-tanpa-saluran', false);
    }

    public function test_tanpa_data_kontak(): void
    {
        Setting::put('profil', [
            'alamat' => '',
        ]);

        $response = $this->get(route('kontak'));
        $response->assertOk()
            ->assertSee('kontak-tanpa-saluran', false)
            ->assertSee('Kirim pesan')
            ->assertSee('Pengurus akan membalas ke WhatsApp atau email yang Anda tulis.')
            ->assertDontSee('kontak-saluran', false)
            ->assertDontSee('Atau kirim pesan lewat situs');

        Setting::put('profil', [
            'alamat' => '',
            'tautan_peta' => 'https://maps.app.goo.gl/MasjidBukitPalma',
        ]);

        $this->get(route('kontak'))
            ->assertOk()
            ->assertSee('kontak-tanpa-saluran', false)
            ->assertDontSee('kontak-saluran', false)
            ->assertDontSee('Petunjuk arah');
    }

    public function test_isian_kontak_dan_hitungan(): void
    {
        $html = $this->get(route('kontak'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<input\b(?=[^>]*name="kontak")(?=[^>]*autocorrect="off")(?=[^>]*autocapitalize="none")(?=[^>]*spellcheck="false")[^>]*>/',
            $html,
        );

        $cocokTextarea = [];
        $this->assertSame(
            1,
            preg_match('/<textarea\b(?=[^>]*name="pesan")(?=[^>]*x-ref="pesan")(?=[^>]*rows="5")(?=[^>]*maxlength="2000")(?=[^>]*aria-describedby="([^"]+)")[^>]*>/', $html, $cocokTextarea),
            'Textarea pesan harus memuat x-ref, rows, maxlength, dan aria-describedby.',
        );

        $daftarId = preg_split('/\s+/', trim($cocokTextarea[1])) ?: [];
        $idHitungan = $daftarId[0] ?? '';
        $this->assertNotSame('', $idHitungan);

        $this->assertMatchesRegularExpression(
            '/<p\b(?=[^>]*id="'.preg_quote($idHitungan, '/').'")(?![^>]*aria-live)[^>]*>\s*2\.000 karakter tersisa\s*<\/p>/',
            $html,
        );
    }
}

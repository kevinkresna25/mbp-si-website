<?php

namespace Tests\Feature;

use App\Models\Jamaah;
use App\Models\PesanKontak;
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
}

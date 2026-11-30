<?php

namespace Tests\Feature;

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Filament\Pages\Dasbor\Akun;
use App\Models\Jamaah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class DasborDataDiriTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_diri_belum_lengkap_diarahkan_ke_akun(): void
    {
        $jamaah = User::factory()->tanpaDataDiri()->create();

        $this->actingAs($jamaah)
            ->get('/dashboard')
            ->assertRedirect(Akun::getUrl())
            ->assertSessionHas('status', 'Lengkapi Data Diri dulu untuk melanjutkan.');

        $bendahara = User::factory()->withRoles(Role::Bendahara)->tanpaDataDiri()->create();

        $this->actingAs($bendahara)
            ->get('/dashboard/transactions')
            ->assertRedirect(Akun::getUrl())
            ->assertSessionHas('status', 'Lengkapi Data Diri dulu untuk melanjutkan.')
            ->assertSessionHas('url.intended', url('/dashboard/transactions'));
    }

    public function test_halaman_akun_terbuka_saat_belum_lengkap(): void
    {
        $user = User::factory()->tanpaDataDiri()->create();

        $this->assertSame('/dashboard/profile', parse_url(Akun::getUrl(), PHP_URL_PATH));

        $this->actingAs($user)
            ->get('/dashboard/profile')
            ->assertOk()
            ->assertSee('Akun')
            ->assertSee('Data Diri')
            ->assertSee('Kunjungi Situs')
            ->assertSee('href="'.route('beranda').'"', false)
            ->assertSee('Keluar')
            ->assertSee('action="'.route('filament.panel.auth.logout').'"', false);

        $this->actingAs($user)
            ->post(route('filament.panel.auth.logout'))
            ->assertRedirect();

        $this->assertGuest();
    }

    public function test_simpan_data_diri_lalu_kembali_ke_tujuan(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->tanpaDataDiri()->create();

        $this->actingAs($bendahara)
            ->get('/dashboard/transactions')
            ->assertRedirect(Akun::getUrl());

        Livewire::actingAs($bendahara)
            ->test(Akun::class)
            ->set('nama', 'Nama Contoh')
            ->set('no_wa', '081234567890')
            ->set('jenis_kelamin', JenisKelamin::LakiLaki->value)
            ->set('alamat', 'Bukit Palma Blok C5 No. 55')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(url('/dashboard/transactions'));

        $this->assertTrue($bendahara->fresh()->dataDiriLengkap());

        $jamaah = Jamaah::query()->where('user_id', $bendahara->id)->firstOrFail();
        $this->assertSame('Nama Contoh', $jamaah->nama);
        $this->assertSame('6281234567890', $jamaah->no_wa);

        Livewire::actingAs($bendahara->fresh())
            ->test(Akun::class)
            ->set('nama', 'Nama Contoh Baru')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertSee('Data Diri diperbarui.');

        $this->assertSame('Nama Contoh Baru', $jamaah->fresh()->nama);
    }

    public function test_nama_lengkap_tidak_diisi_dari_google(): void
    {
        $user = User::factory()->tanpaDataDiri()->create([
            'name' => 'Nama Google',
        ]);

        Livewire::actingAs($user)
            ->test(Akun::class)
            ->assertSet('nama', '');
    }

    public function test_kolom_sembunyikan_nama_users_dihapus(): void
    {
        $this->assertFalse(Schema::hasColumn('users', 'sembunyikan_nama'));
    }

    public function test_rute_akun_lama_hilang(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/akun')
            ->assertNotFound();
    }
}

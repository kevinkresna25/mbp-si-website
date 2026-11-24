<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_masuk(): void
    {
        $this->assertSame(url('/masuk'), route('login'));

        $this->get('/panel')
            ->assertRedirect(route('login'));
    }

    public function test_jamaah_gets_403(): void
    {
        $jamaah = User::factory()->create();

        $this->actingAs($jamaah)
            ->get('/panel')
            ->assertForbidden();
    }

    public function test_pengurus_can_open_panel(): void
    {
        $pengurus = User::factory()->withRoles(Role::Bendahara)->create();

        $response = $this->actingAs($pengurus)->get('/panel');

        $response->assertOk();
        $response->assertSee('Masjid Bukit Palma');
        $this->assertSame(url('/panel'), route('filament.panel.pages.dashboard'));
    }

    public function test_panel_logout_logs_out(): void
    {
        $pengurus = User::factory()->withRoles(Role::Bendahara)->create();

        $response = $this->actingAs($pengurus)
            ->withSession(['marker' => 'aktif'])
            ->post(route('filament.panel.auth.logout'));

        $response->assertRedirect();
        $response->assertSessionMissing('marker');
        $this->assertGuest();
    }

    public function test_panel_memuat_logo_masjid(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create();

        $response = $this->actingAs($admin)->get('/panel');

        $response->assertOk();
        $response->assertSee(asset('images/logo-mbp.webp'), false);
        $response->assertSee(asset('favicon.ico'), false);
    }

    public function test_panel_tidak_memuat_font_dari_luar(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create();

        $response = $this->actingAs($admin)->get('/panel');

        $response->assertOk();
        $response->assertDontSee('fonts.bunny.net', false);
        $response->assertDontSee('fonts.googleapis.com', false);
        $response->assertSee('Plus Jakarta Sans', false);
    }

    public function test_panel_memakai_palet_masjid_dan_kontras_tombol_utama(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();

        $this->actingAs($bendahara)->get('/panel/kanal-donasi')->assertOk();

        $colors = FilamentColor::getColors();
        $this->assertArrayHasKey('primary', $colors);
        $this->assertArrayHasKey('gray', $colors);
        $this->assertStringStartsWith('oklch(', (string) ($colors['gray'][50] ?? ''));

        $button = Blade::render('<x-filament::button color="primary">Simpan</x-filament::button>');
        $this->assertMatchesRegularExpression('/fi-bg-color-(\d+)/', $button, $button);
        $this->assertMatchesRegularExpression('/fi-text-color-(\d+)/', $button, $button);
    }
}

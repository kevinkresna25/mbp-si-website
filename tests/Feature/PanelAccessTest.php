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
        $this->assertSame(url('/login'), route('login'));

        $this->get('/dashboard')
            ->assertRedirect(route('login'));
    }

    public function test_jamaah_can_open_dashboard(): void
    {
        $jamaah = User::factory()->create();

        $this->actingAs($jamaah)
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_pengurus_can_open_panel(): void
    {
        $pengurus = User::factory()->withRoles(Role::Bendahara)->create();

        $response = $this->actingAs($pengurus)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Masjid Bukit Palma');
        $this->assertSame(url('/dashboard'), route('filament.panel.pages.dashboard'));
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

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee(asset('images/logo-mbp.webp'), false);
        $response->assertSee(asset('favicon.ico'), false);
    }

    public function test_panel_tidak_memuat_font_dari_luar(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create();

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee('fonts.bunny.net', false);
        $response->assertDontSee('fonts.googleapis.com', false);
        $response->assertSee('Atkinson Hyperlegible Next', false);
    }

    public function test_panel_memakai_palet_masjid_dan_kontras_tombol_utama(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();

        $this->actingAs($bendahara)->get('/dashboard/donation-channels')->assertOk();

        $colors = FilamentColor::getColors();
        $this->assertArrayHasKey('primary', $colors);
        $this->assertArrayHasKey('gray', $colors);
        $this->assertStringStartsWith('oklch(', (string) ($colors['gray'][50] ?? ''));

        $button = Blade::render('<x-filament::button color="primary">Simpan</x-filament::button>');
        $primary = $colors['primary'];

        $this->assertKontrasTombol($button, $primary, '(?:^|[\s"])fi-bg-color-(\d+)', '(?:^|[\s"])fi-text-color-(\d+)');
        $this->assertKontrasTombol($button, $primary, '(?:^|[\s"])hover:fi-bg-color-(\d+)', '(?:^|[\s"])hover:fi-text-color-(\d+)', wajib: false);
        $this->assertKontrasTombol($button, $primary, 'dark:fi-bg-color-(\d+)', 'dark:fi-text-color-(\d+)', wajib: false);
        $this->assertKontrasTombol($button, $primary, 'dark:hover:fi-bg-color-(\d+)', 'dark:hover:fi-text-color-(\d+)', wajib: false);
    }

    /**
     * @param  array<int, string>  $palet
     */
    private function assertKontrasTombol(
        string $button,
        array $palet,
        string $polaBg,
        string $polaTeks,
        bool $wajib = true,
    ): void {
        $adaBg = preg_match('/'.$polaBg.'/', $button, $bgMatch) === 1;
        $adaTeks = preg_match('/'.$polaTeks.'/', $button, $textMatch) === 1;

        if (! $wajib && (! $adaBg || ! $adaTeks)) {
            return;
        }

        $this->assertTrue($adaBg && $adaTeks, "Kelas warna tombol tidak ditemukan:\n{$button}");

        $bgShade = (int) $bgMatch[1];
        $textShade = (int) $textMatch[1];

        $bgLum = $bgShade === 0 ? 1.0 : $this->luminansiOklch((string) ($palet[$bgShade] ?? ''));
        $textLum = $textShade === 0 ? 1.0 : $this->luminansiOklch((string) ($palet[$textShade] ?? ''));
        $kontras = (max($bgLum, $textLum) + 0.05) / (min($bgLum, $textLum) + 0.05);

        $this->assertGreaterThanOrEqual(
            4.5,
            $kontras,
            "Kontras tombol utama ({$bgShade} vs {$textShade}) hanya {$kontras}:1\n{$button}",
        );
    }

    private function luminansiOklch(string $nilai): float
    {
        if (! preg_match('/^oklch\(\s*([\d.]+%?)\s+([\d.]+)\s+([\d.]+|none)\s*\)$/', trim($nilai), $cocok)) {
            $this->fail("Format warna tidak dikenali: {$nilai}");
        }

        $l = str_ends_with($cocok[1], '%') ? ((float) rtrim($cocok[1], '%')) / 100.0 : (float) $cocok[1];
        $c = (float) $cocok[2];
        $h = $cocok[3] === 'none' ? 0.0 : (float) $cocok[3];

        $hRad = deg2rad($h);
        $a = $c * cos($hRad);
        $b = $c * sin($hRad);

        $l_ = $l + 0.3963377774 * $a + 0.2158037573 * $b;
        $m_ = $l - 0.1055613458 * $a - 0.0638541728 * $b;
        $s_ = $l - 0.0894841775 * $a - 1.2914855480 * $b;

        $lm = $l_ ** 3;
        $mm = $m_ ** 3;
        $sm = $s_ ** 3;

        $r = max(0.0, min(1.0, +4.0767416621 * $lm - 3.3077115913 * $mm + 0.2309699292 * $sm));
        $g = max(0.0, min(1.0, -1.2684380046 * $lm + 2.6097574011 * $mm - 0.3413193965 * $sm));
        $bl = max(0.0, min(1.0, -0.0041960863 * $lm - 0.7034186147 * $mm + 1.7076147010 * $sm));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $bl;
    }
}

<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DasborTemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_dasbor_memakai_huruf_atap_sujud(): void
    {
        $pengurus = User::factory()->withRoles(Role::Bendahara)->create();

        $this->assertTrue($pengurus->dataDiriLengkap());

        $response = $this->actingAs($pengurus)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Atkinson Hyperlegible Next', false);
        $response->assertDontSee('Plus Jakarta Sans', false);

        $fontCss = file_get_contents(resource_path('css/panel-font.css'));

        $this->assertIsString($fontCss);
        $this->assertStringContainsString('Schibsted Grotesk', $fontCss);
        $this->assertStringContainsString('Atkinson Hyperlegible Next', $fontCss);
        $this->assertStringNotContainsString('Plus Jakarta Sans', $fontCss);
        $this->assertFileDoesNotExist(resource_path('fonts/plus-jakarta-sans-latin.woff2'));
        $this->assertFileDoesNotExist(resource_path('fonts/plus-jakarta-sans-latin-ext.woff2'));
    }

    public function test_tema_memakai_token_batu(): void
    {
        $css = file_get_contents(resource_path('css/filament/panel/theme.css'));

        $this->assertIsString($css);
        $this->assertStringContainsString('--dsb-batu', $css);
        $this->assertStringContainsString('light-dark(#ece8e1, #14151c)', $css);
        $this->assertStringContainsString(':root.dark', $css);
        $this->assertStringNotContainsString('--lantai', $css);

        $tanpaKomentar = preg_replace('/\/\*.*?\*\//s', '', $css) ?? $css;
        preg_match_all('/box-shadow\s*:\s*([^;}]+)/i', $tanpaKomentar, $cocok);

        foreach ($cocok[1] as $nilai) {
            $bersih = trim($nilai);
            $diizinkan = preg_match('/^none(?:\s*!important)?$/i', $bersih) === 1
                || preg_match('/^0\s+0\s+0\s+[\d.]+(?:px|rem)\s+.*--dsb-emas-teks/i', $bersih) === 1;

            $this->assertTrue($diizinkan, "box-shadow selain none atau cincin fokus ditemukan: {$bersih}");
        }
    }
}

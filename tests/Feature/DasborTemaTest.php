<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Kegiatan\Pages\CreateKegiatan;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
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

    public function test_tombol_sekunder_dan_tautan_abu_cocok_dengan_kelas_filament(): void
    {
        $pengurus = User::factory()->withRoles(Role::Bendahara)->create();

        $this->actingAs($pengurus)->get('/dashboard')->assertOk();

        $tombolAbu = Blade::render('<x-filament::button color="gray">Batal</x-filament::button>');
        $tautanAbu = Blade::render('<x-filament::link color="gray">Bukti</x-filament::link>');
        $tautanUtama = Blade::render('<x-filament::link color="primary">Lihat</x-filament::link>');

        $kelasTombolAbu = $this->kelasTagPertama($tombolAbu, 'button');
        $this->assertContains('fi-btn', $kelasTombolAbu);
        $this->assertNotContains('fi-color', $kelasTombolAbu);
        $this->assertNotContains('fi-color-gray', $kelasTombolAbu);

        $kelasTautanAbu = $this->kelasTagPertama($tautanAbu, 'a');
        $this->assertContains('fi-link', $kelasTautanAbu);
        $this->assertNotContains('fi-color', $kelasTautanAbu);
        $this->assertNotContains('fi-color-gray', $kelasTautanAbu);

        $kelasTautanUtama = $this->kelasTagPertama($tautanUtama, 'a');
        $this->assertContains('fi-link', $kelasTautanUtama);
        $this->assertContains('fi-color', $kelasTautanUtama);
        $this->assertContains('fi-color-primary', $kelasTautanUtama);

        $css = file_get_contents(resource_path('css/filament/panel/theme.css'));

        $this->assertIsString($css);

        $tanpaKomentar = preg_replace('/\/\*.*?\*\//s', '', $css) ?? $css;

        $this->assertStringNotContainsString('.fi-btn:not(.fi-outlined).fi-color-gray', $tanpaKomentar);
        $this->assertStringNotContainsString('.fi-link.fi-color-gray', $tanpaKomentar);

        $this->assertMatchesRegularExpression(
            '/\.fi-btn:not\(\.fi-outlined\):not\(\.fi-color\):not\(label\):not\(\[aria-pressed\]\)\s*\{[^}]*background-color\s*:\s*transparent\s*;[^}]*color\s*:\s*var\(--dsb-teks\)\s*;[^}]*border\s*:\s*1\.5px\s+solid\s+color-mix\(in\s+srgb,\s*var\(--dsb-teks\)\s+55%,\s*transparent\)/s',
            $tanpaKomentar,
        );
        $this->assertMatchesRegularExpression(
            '/\.fi-btn:not\(\.fi-outlined\):not\(\.fi-color\):not\(label\):not\(\[aria-pressed\]\)\s*>\s*\.fi-icon\s*\{[^}]*color\s*:\s*var\(--dsb-teks\)/s',
            $tanpaKomentar,
        );
        $this->assertMatchesRegularExpression(
            '/\.fi-btn:not\(\.fi-outlined\):not\(\.fi-color\):not\(label\):not\(\[aria-pressed\]\):not\(\.fi-disabled\):not\(\[disabled\]\):hover\s*\{[^}]*background-color\s*:\s*color-mix\(in\s+srgb,\s*var\(--dsb-teks\)\s+10%,\s*transparent\)/s',
            $tanpaKomentar,
        );

        $this->assertMatchesRegularExpression(
            '/\.fi-link:not\(\.fi-color\)\s*,\s*\.fi-link:not\(\.fi-color\)\s*>\s*\.fi-icon\s*\{[^}]*color\s*:\s*var\(--dsb-teks\)/s',
            $tanpaKomentar,
        );
        $this->assertMatchesRegularExpression(
            '/\.fi-link\.fi-color-primary(?:\s*,\s*\.fi-link\.fi-color-primary\s*>\s*\.fi-icon)?\s*\{[^}]*color\s*:\s*var\(--dsb-emas-teks\)/s',
            $tanpaKomentar,
        );
        $this->assertDoesNotMatchRegularExpression(
            '/(?:^|\})\s*\.fi-link\s*\{[^}]*(?<![-\w])color\s*:/s',
            $tanpaKomentar,
        );
    }

    public function test_padding_select_dan_input_inline_menjaga_ruang_filament(): void
    {
        $selectPrefix = Blade::render('<x-filament::input.select :inline-prefix="true"><option value="10">10</option></x-filament::input.select>');
        $inputPrefix = Blade::render('<x-filament::input :inline-prefix="true" />');
        $inputSuffix = Blade::render('<x-filament::input :inline-suffix="true" />');

        $kelasSelectPrefix = $this->kelasTagPertama($selectPrefix, 'select');
        $this->assertContains('fi-select-input', $kelasSelectPrefix);
        $this->assertContains('fi-select-input-has-inline-prefix', $kelasSelectPrefix);

        $kelasInputPrefix = $this->kelasTagPertama($inputPrefix, 'input');
        $this->assertContains('fi-input', $kelasInputPrefix);
        $this->assertContains('fi-input-has-inline-prefix', $kelasInputPrefix);

        $kelasInputSuffix = $this->kelasTagPertama($inputSuffix, 'input');
        $this->assertContains('fi-input', $kelasInputSuffix);
        $this->assertContains('fi-input-has-inline-suffix', $kelasInputSuffix);

        $css = file_get_contents(resource_path('css/filament/panel/theme.css'));

        $this->assertIsString($css);

        $tanpaKomentar = preg_replace('/\/\*.*?\*\//s', '', $css) ?? $css;

        $this->assertDoesNotMatchRegularExpression(
            '/(?:^|\})\s*[^{}]*\bselect\.fi-select-input\b[^{}]*\{[^}]*(?<![-\w])padding-inline\s*:/s',
            $tanpaKomentar,
        );

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*[^{}]*\binput\.fi-input\b(?![.:-])[^{}]*\{[^}]*(?<![-\w])padding-inline\s*:\s*12px\b/s',
            $tanpaKomentar,
        );

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*select\.fi-select-input\s*\{[^}]*(?<![-\w])padding-inline-start\s*:\s*12px\s*;[^}]*(?<![-\w])padding-inline-end\s*:\s*2\.25rem\b/s',
            $tanpaKomentar,
        );

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*[^{}]*\binput\.fi-input\.fi-input-has-inline-prefix\b[^{}]*\{[^}]*(?<![-\w])padding-inline-start\s*:\s*0(?:\s*;|(?=\s*\}))/s',
            $tanpaKomentar,
        );

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*[^{}]*\bselect\.fi-select-input\.fi-select-input-has-inline-prefix\b[^{}]*\{[^}]*(?<![-\w])padding-inline-start\s*:\s*0(?:\s*;|(?=\s*\}))/s',
            $tanpaKomentar,
        );

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*[^{}]*\binput\.fi-input\.fi-input-has-inline-suffix\b[^{}]*\{[^}]*(?<![-\w])padding-inline-end\s*:\s*0(?:\s*;|(?=\s*\}))/s',
            $tanpaKomentar,
        );
    }

    public function test_toggle_buttons_terkelompok_lepas_dan_opsional_cocok_dengan_filament(): void
    {
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        $halamanKegiatan = $this->actingAs($sekretariat)
            ->get(CreateKegiatan::getUrl())
            ->assertOk()
            ->getContent();

        $this->assertIsString($halamanKegiatan);

        $xpathKegiatan = $this->xpathDariHtml($halamanKegiatan);

        $this->assertGreaterThan(
            0,
            $xpathKegiatan->query(
                "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-fo-toggle-buttons ') and contains(concat(' ', normalize-space(@class), ' '), ' fi-btn-group ')]//input[@type='radio']/following-sibling::label[1][contains(concat(' ', normalize-space(@class), ' '), ' fi-btn ')]",
            )->length,
            'CreateKegiatan harus memuat ToggleButtons terkelompok (input + label.fi-btn).',
        );

        $this->assertGreaterThan(
            0,
            $xpathKegiatan->query(
                "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-fo-toggle-buttons ') and not(contains(concat(' ', normalize-space(@class), ' '), ' fi-btn-group '))]//input[@type='radio']/following-sibling::label[1][contains(concat(' ', normalize-space(@class), ' '), ' fi-btn ')]",
            )->length,
            'CreateKegiatan harus memuat ToggleButtons tak terkelompok (input + label.fi-btn).',
        );

        $komponen = Livewire::test(CreateKegiatan::class)->instance();

        $htmlOpsional = Schema::make($komponen)
            ->statePath('data')
            ->rawState(['opsi_lepas' => 'a', 'opsi_grup' => 'a'])
            ->components([
                ToggleButtons::make('opsi_lepas')
                    ->options(['a' => 'Pilihan A', 'b' => 'Pilihan B'])
                    ->inline(),
                ToggleButtons::make('opsi_grup')
                    ->options(['a' => 'Pilihan A', 'b' => 'Pilihan B'])
                    ->grouped(),
            ])
            ->toHtml();

        $xpathOpsional = $this->xpathDariHtml($htmlOpsional);

        $this->assertSame(
            1,
            $xpathOpsional->query(
                "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-fo-toggle-buttons ') and not(contains(concat(' ', normalize-space(@class), ' '), ' fi-btn-group '))]//button[contains(concat(' ', normalize-space(@class), ' '), ' fi-btn ') and @aria-pressed='true']",
            )->length,
        );
        $this->assertSame(
            1,
            $xpathOpsional->query(
                "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-fo-toggle-buttons ') and not(contains(concat(' ', normalize-space(@class), ' '), ' fi-btn-group '))]//button[contains(concat(' ', normalize-space(@class), ' '), ' fi-btn ') and @aria-pressed='false']",
            )->length,
        );
        $this->assertSame(
            1,
            $xpathOpsional->query(
                "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-fo-toggle-buttons ') and contains(concat(' ', normalize-space(@class), ' '), ' fi-btn-group ')]//button[contains(concat(' ', normalize-space(@class), ' '), ' fi-btn ') and @aria-pressed='true']",
            )->length,
        );
        $this->assertSame(
            1,
            $xpathOpsional->query(
                "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-fo-toggle-buttons ') and contains(concat(' ', normalize-space(@class), ' '), ' fi-btn-group ')]//button[contains(concat(' ', normalize-space(@class), ' '), ' fi-btn ') and @aria-pressed='false']",
            )->length,
        );

        $css = file_get_contents(resource_path('css/filament/panel/theme.css'));

        $this->assertIsString($css);

        $tanpaKomentar = preg_replace('/\/\*.*?\*\//s', '', $css) ?? $css;

        $this->assertDoesNotMatchRegularExpression(
            '/(?:^|\})\s*\.fi-fo-toggle-buttons\s+label\.fi-btn\s*\{/s',
            $tanpaKomentar,
            'Aturan dasar label.fi-btn tidak boleh berlaku tanpa batas ke semua .fi-fo-toggle-buttons.',
        );
        $this->assertDoesNotMatchRegularExpression(
            '/(?:^|\})\s*\.fi-fo-toggle-buttons\s+input:checked\s*\+\s*label\.fi-btn\s*\{/s',
            $tanpaKomentar,
            'Aturan aktif input:checked + label.fi-btn tidak boleh berlaku tanpa batas ke semua .fi-fo-toggle-buttons.',
        );

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*\.fi-fo-toggle-buttons\.fi-btn-group\s+label\.fi-btn\s*,\s*\.fi-fo-toggle-buttons\.fi-btn-group\s+button\.fi-btn\[aria-pressed\]\s*\{[^}]*background-color\s*:\s*transparent\s*;[^}]*color\s*:\s*var\(--dsb-redup\)/s',
            $tanpaKomentar,
        );
        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*\.fi-fo-toggle-buttons\.fi-btn-group\s+input:checked\s*\+\s*label\.fi-btn\s*,\s*\.fi-fo-toggle-buttons\.fi-btn-group\s+button\.fi-btn\[aria-pressed=[\'"]true[\'"]\]\s*\{[^}]*background-color\s*:\s*var\(--dsb-kartu\)\s*;[^}]*color\s*:\s*var\(--dsb-teks\)\s*;[^}]*border\s*:\s*1px\s+solid\s+var\(--dsb-kartu-garis\)/s',
            $tanpaKomentar,
        );

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*\.fi-fo-toggle-buttons:not\(\.fi-btn-group\)\s+label\.fi-btn\s*,\s*\.fi-fo-toggle-buttons:not\(\.fi-btn-group\)\s+button\.fi-btn\[aria-pressed\]\s*\{[^}]*min-height\s*:\s*44px\s*;[^}]*border\s*:\s*1\.5px\s+solid\s+[^;]+;[^}]*border-radius\s*:\s*999px\s*;[^}]*background-color\s*:\s*transparent\s*;[^}]*color\s*:\s*var\(--dsb-teks\)/s',
            $tanpaKomentar,
        );
        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*\.fi-fo-toggle-buttons:not\(\.fi-btn-group\)\s+input:checked\s*\+\s*label\.fi-btn\s*,\s*\.fi-fo-toggle-buttons:not\(\.fi-btn-group\)\s+button\.fi-btn\[aria-pressed=[\'"]true[\'"]\]\s*\{[^}]*background-color\s*:\s*var\(--dsb-aksi\)\s*;[^}]*color\s*:\s*var\(--dsb-aksi-teks\)\s*;[^}]*border\s*:\s*1\.5px\s+solid\s+var\(--dsb-aksi\)/s',
            $tanpaKomentar,
        );

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*\.fi-fo-toggle-buttons\s+input:focus-visible\s*\+\s*label\.fi-btn\s*,\s*\.fi-fo-toggle-buttons\s+button\.fi-btn\[aria-pressed\]:focus-visible\s*\{[^}]*outline\s*:\s*3px\s+solid\s+var\(--dsb-emas-teks\)/s',
            $tanpaKomentar,
        );
        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*\.fi-fo-toggle-buttons\s+label\.fi-btn\s*>\s*\.fi-icon\s*,\s*\.fi-fo-toggle-buttons\s+button\.fi-btn\[aria-pressed\]\s*>\s*\.fi-icon\s*\{[^}]*color\s*:\s*currentColor/s',
            $tanpaKomentar,
        );
    }

    /**
     * @return list<string>
     */
    private function kelasTagPertama(string $html, string $tag): array
    {
        $this->assertSame(1, preg_match("/<{$tag}\\b[^>]*\\sclass=\"([^\"]*)\"/", $html, $cocok));

        return preg_split('/\s+/', trim($cocok[1])) ?: [];
    }

    private function xpathDariHtml(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($dom);
    }
}

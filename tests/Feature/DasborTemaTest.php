<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\Dasbor\Akun;
use App\Filament\Resources\Kegiatan\Pages\CreateKegiatan;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Filament\Forms\Components\Select;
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

    public function test_lencana_angka_icon_button_dan_link_tidak_memakai_titik_status(): void
    {
        $pengurus = User::factory()->withRoles(Role::Bendahara)->create();

        $this->actingAs($pengurus)->get('/dashboard')->assertOk();

        $tombolIkon = Blade::render('<x-filament::icon-button icon="heroicon-o-globe-alt" badge="2" label="Filter" />');
        $tautanBerlencana = Blade::render('<x-filament::link badge="3">Notifikasi</x-filament::link>');

        $this->assertSame(
            1,
            $this->xpathDariHtml($tombolIkon)->query(
                "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-icon-btn-badge-ctn ')]//span[contains(concat(' ', normalize-space(@class), ' '), ' fi-badge ')]",
            )->length,
        );
        $this->assertSame(
            1,
            $this->xpathDariHtml($tautanBerlencana)->query(
                "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-link-badge-ctn ')]//span[contains(concat(' ', normalize-space(@class), ' '), ' fi-badge ')]",
            )->length,
        );

        $tanpaKomentar = $this->cssTemaTanpaKomentar();

        $this->assertSame(
            1,
            preg_match('/(?:^|\})\s*([^{}]*\.fi-badge[^{}]*::before)\s*\{/s', $tanpaKomentar, $cocokTitik),
            'Aturan titik .fi-badge::before harus ada di theme.css.',
        );

        $selectorTitik = $cocokTitik[1];
        $this->assertStringContainsString(':not(.fi-icon-btn-badge-ctn .fi-badge)', $selectorTitik);
        $this->assertStringContainsString(':not(.fi-link-badge-ctn .fi-badge)', $selectorTitik);

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*[^{}]*\.fi-icon-btn-badge-ctn\s+\.fi-badge[^{}]*\{[^}]*font-variant-numeric\s*:\s*tabular-nums/s',
            $tanpaKomentar,
        );
        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*[^{}]*\.fi-link-badge-ctn\s+\.fi-badge[^{}]*\{[^}]*font-variant-numeric\s*:\s*tabular-nums/s',
            $tanpaKomentar,
        );
    }

    public function test_select_searchable_menjaga_tinggi_fokus_tunggal_dan_latar_cari(): void
    {
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        $this->actingAs($sekretariat)->get(CreateKegiatan::getUrl())->assertOk();

        $komponen = Livewire::test(CreateKegiatan::class)->instance();

        $htmlSelect = Schema::make($komponen)
            ->statePath('data')
            ->components([
                Select::make('kategori')
                    ->options(['a' => 'Pilihan A', 'b' => 'Pilihan B'])
                    ->searchable(),
            ])
            ->toHtml();

        $this->assertSame(
            1,
            $this->xpathDariHtml($htmlSelect)->query(
                "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-input-wrp ')]//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-select-input ')]",
            )->length,
        );
        $this->assertStringContainsString('.fi-select-input-btn', $htmlSelect);

        $tanpaKomentar = $this->cssTemaTanpaKomentar();

        $this->assertSame(
            1,
            preg_match('/(?:^|\})\s*[^{}:]*\.fi-select-input-btn\s*\{([^}]*)\}/s', $tanpaKomentar, $cocokBtn),
            'Aturan .fi-select-input-btn harus ada di theme.css.',
        );
        $this->assertSame(
            1,
            preg_match('/(?<![-\w])min-height\s*:\s*([\d.]+)px\b/', $cocokBtn[1], $cocokTinggi),
            '.fi-select-input-btn harus menetapkan min-height dalam px.',
        );
        $this->assertGreaterThanOrEqual(44.0, (float) $cocokTinggi[1]);

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*\.fi-input-wrp\s+[^{}]*\.fi-select-input-btn[^{}]*:focus-visible\s*\{[^}]*(?<![-\w])outline\s*:\s*(?:none|0)\b/s',
            $tanpaKomentar,
        );

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*[^{}]*\.fi-select-input-search-ctn\b[^{}]*\{[^}]*(?<![-\w])background-color\s*:\s*var\(--dsb-(?:kartu|isian)\)/s',
            $tanpaKomentar,
        );
    }

    public function test_tombol_warning_penuh_memenuhi_kontras_wcag(): void
    {
        $pengurus = User::factory()->withRoles(Role::Bendahara)->create();

        $this->actingAs($pengurus)->get('/dashboard')->assertOk();

        $tombolWarning = Blade::render('<x-filament::button color="warning">Perhatian</x-filament::button>');
        $kelasWarning = $this->kelasTagPertama($tombolWarning, 'button');

        $this->assertContains('fi-btn', $kelasWarning);
        $this->assertContains('fi-color', $kelasWarning);
        $this->assertContains('fi-color-warning', $kelasWarning);
        $this->assertNotContains('fi-outlined', $kelasWarning);

        $tanpaKomentar = $this->cssTemaTanpaKomentar();
        $token = $this->ekstrakTokenRoot($tanpaKomentar);

        $this->assertSame(
            1,
            preg_match(
                '/(?:^|\})\s*\.fi-btn:not\(\.fi-outlined\)\.fi-color-warning:not\(label\):not\(\[aria-pressed\]\)\s*\{([^}]*)\}/s',
                $tanpaKomentar,
                $cocokTombol,
            ),
            'Aturan tombol penuh .fi-btn.fi-color-warning harus ada di theme.css.',
        );
        $this->assertSame(
            1,
            preg_match('/(?<![-\w])background-color\s*:\s*([^;]+);/', $cocokTombol[1], $cocokLatar),
        );
        $this->assertSame(
            1,
            preg_match('/(?<![-\w])color\s*:\s*([^;]+);/', $cocokTombol[1], $cocokTeks),
        );

        $this->assertSame(
            1,
            preg_match(
                '/(?:^|\})\s*\.fi-btn:not\(\.fi-outlined\)\.fi-color-warning:not\(label\):not\(\[aria-pressed\]\)\s*>\s*\.fi-icon\s*\{([^}]*)\}/s',
                $tanpaKomentar,
                $cocokIkon,
            ),
        );
        $this->assertSame(
            1,
            preg_match('/(?<![-\w])color\s*:\s*([^;]+);/', $cocokIkon[1], $cocokWarnaIkon),
        );
        $this->assertSame(trim($cocokTeks[1]), trim($cocokWarnaIkon[1]));

        $latar = $this->uraiWarnaLightDark(trim($cocokLatar[1]), $token);
        $teks = $this->uraiWarnaLightDark(trim($cocokTeks[1]), $token);

        $kontrasTerang = $this->rasioKontras($teks['light'], $latar['light']);
        $kontrasGelap = $this->rasioKontras($teks['dark'], $latar['dark']);

        $this->assertGreaterThanOrEqual(
            4.5,
            $kontrasTerang,
            sprintf('Kontras tombol warning mode terang (%s di atas %s) = %.2f:1, kurang dari 4.5:1.', $teks['light'], $latar['light'], $kontrasTerang),
        );
        $this->assertGreaterThanOrEqual(
            4.5,
            $kontrasGelap,
            sprintf('Kontras tombol warning mode gelap (%s di atas %s) = %.2f:1, kurang dari 4.5:1.', $teks['dark'], $latar['dark'], $kontrasGelap),
        );
    }

    public function test_menu_samping_dan_kaki_menu_pengurus_bendahara(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create([
            'name' => 'Ahmad Fauzi',
        ]);

        $response = $this->actingAs($bendahara)->get('/dashboard');

        $response->assertOk();

        $html = $response->getContent();
        $this->assertIsString($html);

        $xpath = $this->xpathDariHtml($html);
        $labelGrup = $this->labelGrupMenuSamping($xpath);

        $this->assertContains('Milik saya', $labelGrup);
        $this->assertContains('Keuangan', $labelGrup);
        $this->assertLessThan(
            array_search('Keuangan', $labelGrup, true),
            array_search('Milik saya', $labelGrup, true),
            'Kelompok Milik saya harus tampil sebelum Keuangan.',
        );

        $navSamping = $xpath->query("//div[@id='fi-main-sidebar']//nav[contains(concat(' ', normalize-space(@class), ' '), ' fi-sidebar-nav ')]");
        $this->assertSame(1, $navSamping->length);
        $this->assertStringNotContainsString(
            'Kunjungi Situs',
            (string) $navSamping->item(0)?->textContent,
            'Kunjungi Situs harus dipindah dari daftar navigasi ke kaki menu samping.',
        );

        $kakiNodes = $xpath->query("//div[@id='fi-main-sidebar']/nav[contains(concat(' ', normalize-space(@class), ' '), ' fi-sidebar-nav ')]/following-sibling::*");
        $this->assertGreaterThan(0, $kakiNodes->length, 'Kaki menu samping harus dirender sesudah nav sidebar.');

        $htmlKaki = '';
        $teksKaki = '';
        foreach ($kakiNodes as $node) {
            $htmlKaki .= (string) $node->ownerDocument?->saveHTML($node);
            $teksKaki .= ' '.$node->textContent;
        }

        $this->assertStringContainsString('Ahmad Fauzi', $teksKaki);
        $this->assertStringContainsString('AF', $teksKaki);
        $this->assertStringContainsString('Bendahara', $teksKaki);

        $xpathKaki = $this->xpathDariHtml($htmlKaki);
        $this->assertSame(1, $xpathKaki->query("//*[@role='group' and @aria-label='Tampilan']//button[@type='button' and @data-dsb-tema='perangkat']")->length);
        $this->assertSame(1, $xpathKaki->query("//*[@role='group' and @aria-label='Tampilan']//button[@type='button' and @data-dsb-tema='light']")->length);
        $this->assertSame(1, $xpathKaki->query("//*[@role='group' and @aria-label='Tampilan']//button[@type='button' and @data-dsb-tema='dark']")->length);

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(url('/'), '/').'")(?![^>]*wire:navigate)[^>]*>(?:(?!<\/a>).)*?Kunjungi Situs(?:(?!<\/a>).)*?<\/a>/s',
            $htmlKaki,
        );

        $logoutUrl = route('filament.panel.auth.logout');
        $formKeluar = $xpathKaki->query("//form[translate(@method, 'post', 'POST')='POST' and @action='{$logoutUrl}']");
        $this->assertSame(1, $formKeluar->length, 'Kaki menu samping harus memuat form POST ke URL logout.');
        $this->assertSame(1, $xpathKaki->query("//form[@action='{$logoutUrl}']//input[@type='hidden' and @name='_token']")->length);
        $this->assertSame(1, $xpathKaki->query("//form[@action='{$logoutUrl}']//button[@type='submit' and contains(normalize-space(.), 'Keluar')]")->length);
    }

    public function test_menu_samping_jamaah_tanpa_peran(): void
    {
        $jamaah = User::factory()->create([
            'name' => 'Siti Aminah',
        ]);

        $response = $this->actingAs($jamaah)->get('/dashboard');

        $response->assertOk();

        $html = $response->getContent();
        $this->assertIsString($html);

        $xpath = $this->xpathDariHtml($html);
        $labelGrup = $this->labelGrupMenuSamping($xpath);

        $this->assertContains('Milik saya', $labelGrup);
        $this->assertNotContains('Keuangan', $labelGrup);

        $kakiNodes = $xpath->query("//div[@id='fi-main-sidebar']/nav[contains(concat(' ', normalize-space(@class), ' '), ' fi-sidebar-nav ')]/following-sibling::*");
        $this->assertGreaterThan(0, $kakiNodes->length, 'Kaki menu samping harus tampil untuk jamaah.');

        $teksKaki = '';
        foreach ($kakiNodes as $node) {
            $teksKaki .= ' '.$node->textContent;
        }

        $this->assertStringContainsString('Siti Aminah', $teksKaki);
        $this->assertStringContainsString('Jamaah', $teksKaki);
    }

    public function test_jembatan_tema_dan_tanpa_pengalih_atau_menu_akun_bawaan(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();

        $response = $this->actingAs($bendahara)->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee('fi-theme-switcher', false);
        $response->assertDontSee('fi-user-menu', false);

        $html = $response->getContent();
        $this->assertIsString($html);

        $xpath = $this->xpathDariHtml($html);
        $skripHead = $xpath->query('//head/script');

        $indeksJembatan = null;
        $indeksLoadDarkMode = null;

        foreach ($skripHead as $indeks => $skrip) {
            $isi = (string) $skrip->textContent;

            if (str_contains($isi, 'color-scheme') && str_contains($isi, 'filament:theme:mode')) {
                $indeksJembatan ??= $indeks;
            }

            if (str_contains($isi, 'loadDarkMode')) {
                $indeksLoadDarkMode ??= $indeks;
            }
        }

        $this->assertNotNull($indeksJembatan, 'Head harus memuat skrip jembatan tema yang membaca color-scheme dan menulis filament:theme:mode.');
        $this->assertNotNull($indeksLoadDarkMode, 'Head harus tetap memuat skrip loadDarkMode bawaan Filament.');
        $this->assertLessThan($indeksLoadDarkMode, $indeksJembatan, 'Skrip jembatan tema harus dijalankan sebelum loadDarkMode Filament.');
    }

    public function test_halaman_akun_memuat_pengalih_tema(): void
    {
        $jamaah = User::factory()->create();

        Livewire::actingAs($jamaah)
            ->test(Akun::class)
            ->assertOk()
            ->assertSeeHtml('data-dsb-tema="perangkat"')
            ->assertSeeHtml('data-dsb-tema="light"')
            ->assertSeeHtml('data-dsb-tema="dark"');

        $html = $this->actingAs($jamaah)
            ->get(Akun::getUrl())
            ->assertOk()
            ->getContent();

        $this->assertIsString($html);

        $xpath = $this->xpathDariHtml($html);
        $this->assertSame(1, $xpath->query("//main[@id='fi-main-content']//button[@type='button' and @data-dsb-tema='perangkat']")->length);
        $this->assertSame(1, $xpath->query("//main[@id='fi-main-content']//button[@type='button' and @data-dsb-tema='light']")->length);
        $this->assertSame(1, $xpath->query("//main[@id='fi-main-content']//button[@type='button' and @data-dsb-tema='dark']")->length);
    }

    public function test_kop_hp_memuat_tautan_akun_berinisial(): void
    {
        $jamaah = User::factory()->create([
            'name' => 'Ahmad Fauzi',
        ]);

        $html = $this->actingAs($jamaah)
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertIsString($html);

        $xpath = $this->xpathDariHtml($html);
        $urlAkun = Akun::getUrl();
        $tautanAkun = $xpath->query(
            "//nav[contains(concat(' ', normalize-space(@class), ' '), ' fi-topbar ')]//a[@href='{$urlAkun}' and starts-with(@aria-label, 'Akun:')]",
        );

        $this->assertSame(1, $tautanAkun->length, 'Kop harus memuat tautan ke halaman Akun dengan aria-label berawalan Akun:.');
        $this->assertSame('Akun: Ahmad Fauzi', $tautanAkun->item(0)?->attributes?->getNamedItem('aria-label')?->nodeValue);
        $this->assertSame('AF', trim((string) $tautanAkun->item(0)?->textContent));
    }

    public function test_skrip_head_mengosongkan_kelompok_menu_terlipat(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();

        $html = $this->actingAs($bendahara)
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertIsString($html);

        $xpath = $this->xpathDariHtml($html);

        $this->assertGreaterThan(
            0,
            $xpath->query("//div[@id='fi-main-sidebar']//li[contains(concat(' ', normalize-space(@class), ' '), ' fi-sidebar-group ')]")->length,
            'Menu samping harus memuat kelompok navigasi.',
        );
        $this->assertSame(
            0,
            $xpath->query("//div[@id='fi-main-sidebar']//li[contains(concat(' ', normalize-space(@class), ' '), ' fi-sidebar-group ') and contains(concat(' ', normalize-space(@class), ' '), ' fi-collapsible ')]")->length,
            'Kelompok menu samping tidak boleh bisa dilipat.',
        );

        $skripSidebar = $xpath->query("//div[@id='fi-main-sidebar']//script");
        $sidebarMembacaCollapsedGroups = false;

        foreach ($skripSidebar as $skrip) {
            if (str_contains((string) $skrip->textContent, 'filament:sidebar:collapsed_groups')) {
                $sidebarMembacaCollapsedGroups = true;
                break;
            }
        }

        $this->assertTrue(
            $sidebarMembacaCollapsedGroups,
            'Skrip sidebar bawaan Filament tetap membaca filament:sidebar:collapsed_groups sehingga reset di HEAD_START wajib ada.',
        );

        $skripHead = $xpath->query('//head/script');
        $indeksReset = null;
        $indeksLoadDarkMode = null;
        $isiSkripReset = null;

        foreach ($skripHead as $indeks => $skrip) {
            $isi = (string) $skrip->textContent;

            if (str_contains($isi, 'filament:sidebar:collapsed_groups')) {
                $indeksReset ??= $indeks;
                $isiSkripReset ??= $isi;
            }

            if (str_contains($isi, 'loadDarkMode')) {
                $indeksLoadDarkMode ??= $indeks;
            }
        }

        $this->assertNotNull(
            $indeksReset,
            'Head harus memuat skrip HEAD_START yang mereset filament:sidebar:collapsed_groups.',
        );
        $this->assertNotNull(
            $indeksLoadDarkMode,
            'Head harus tetap memuat skrip loadDarkMode bawaan Filament.',
        );
        $this->assertLessThan(
            $indeksLoadDarkMode,
            $indeksReset,
            'Reset filament:sidebar:collapsed_groups harus berjalan di HEAD_START sebelum skrip Filament lain.',
        );
        $this->assertMatchesRegularExpression(
            '/try\s*\{[^}]*localStorage\.setItem\(\s*[\'"]filament:sidebar:collapsed_groups[\'"]\s*,\s*[\'"]\[\][\'"]\s*\)\s*;?[^}]*\}\s*catch\b/s',
            (string) $isiSkripReset,
            'Reset filament:sidebar:collapsed_groups harus menyetel array kosong [] di dalam blok try/catch.',
        );
    }

    public function test_tautan_info_memakai_warna_emas_teks(): void
    {
        $pengurus = User::factory()->withRoles(Role::Bendahara)->create();

        $this->actingAs($pengurus)->get('/dashboard')->assertOk();

        $tautanInfo = Blade::render('<x-filament::link color="info" icon="heroicon-o-arrows-right-left">Ganti relawan</x-filament::link>');

        $kelasTautanInfo = $this->kelasTagPertama($tautanInfo, 'a');
        $this->assertContains('fi-link', $kelasTautanInfo);
        $this->assertContains('fi-color', $kelasTautanInfo);
        $this->assertContains('fi-color-info', $kelasTautanInfo);
        $this->assertSame(
            1,
            $this->xpathDariHtml($tautanInfo)->query(
                "//a[contains(concat(' ', normalize-space(@class), ' '), ' fi-link ') and contains(concat(' ', normalize-space(@class), ' '), ' fi-color-info ')]/*[contains(concat(' ', normalize-space(@class), ' '), ' fi-icon ')]",
            )->length,
        );

        $tanpaKomentar = $this->cssTemaTanpaKomentar();

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*(?:[^{}]*,\s*)?\.fi-link\.fi-color-info\s*(?:,[^{}]*)?\{[^}]*(?<![-\w])color\s*:\s*var\(--dsb-emas-teks\)/s',
            $tanpaKomentar,
            'Aturan .fi-link.fi-color-info harus memakai var(--dsb-emas-teks).',
        );
        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*(?:[^{}]*,\s*)?\.fi-link\.fi-color-info\s*>\s*\.fi-icon\s*(?:,[^{}]*)?\{[^}]*(?<![-\w])color\s*:\s*var\(--dsb-emas-teks\)/s',
            $tanpaKomentar,
            'Aturan .fi-link.fi-color-info > .fi-icon harus memakai var(--dsb-emas-teks).',
        );
    }

    public function test_topbar_end_kosong_disembunyikan_dengan_not_has(): void
    {
        $jamaah = User::factory()->create();

        $html = $this->actingAs($jamaah)
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertIsString($html);

        $xpath = $this->xpathDariHtml($html);
        $topbarEnd = $xpath->query(
            "//nav[contains(concat(' ', normalize-space(@class), ' '), ' fi-topbar ')]//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-topbar-end ')]",
        );

        $this->assertSame(1, $topbarEnd->length);
        $nodeTopbarEnd = $topbarEnd->item(0);
        $this->assertNotNull($nodeTopbarEnd);
        $this->assertSame(
            0,
            $xpath->query('.//*', $nodeTopbarEnd)->length,
            'Untuk jamaah tanpa pencarian global dan tanpa menu akun, .fi-topbar-end tidak punya elemen anak.',
        );
        $this->assertGreaterThan(
            0,
            $nodeTopbarEnd->childNodes->length,
            'Vendor topbar menyisakan spasi di dalam .fi-topbar-end sehingga pseudo-class :empty tidak cocok.',
        );
        $this->assertSame('', trim((string) $nodeTopbarEnd->textContent));

        $tanpaKomentar = $this->cssTemaTanpaKomentar();

        $this->assertStringNotContainsString('.fi-topbar-end:empty', $tanpaKomentar);
        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*(?:[^{}]*,\s*)?\.fi-topbar-end:not\(:has\(\*\)\)\s*(?:,[^{}]*)?\{[^}]*(?<![-\w])display\s*:\s*none\b/s',
            $tanpaKomentar,
            '.fi-topbar-end kosong harus disembunyikan memakai :not(:has(*)).',
        );
    }

    public function test_topbar_height_dinolkan_pada_layar_pc(): void
    {
        $jamaah = User::factory()->create();

        $html = $this->actingAs($jamaah)
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertIsString($html);

        $xpath = $this->xpathDariHtml($html);
        $this->assertSame(
            1,
            $xpath->query("//body[contains(concat(' ', normalize-space(@class), ' '), ' fi-body ')]")->length,
        );

        $tanpaKomentar = $this->cssTemaTanpaKomentar();

        $jumlahBlokPc = preg_match_all(
            '/@media\s*\(\s*min-width\s*:\s*1024px\s*\)\s*\{((?:[^{}]|\{[^{}]*\})*)\}/s',
            $tanpaKomentar,
            $blokPc,
        );

        $this->assertGreaterThan(0, $jumlahBlokPc);

        $isiMediaPc = implode("\n", $blokPc[1]);

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*(?:[^{}]*,\s*)?\.fi-body\s*(?:,[^{}]*)?\{[^}]*(?<![-\w])--topbar-height\s*:\s*0px\s*;?/s',
            $isiMediaPc,
            'Di @media (min-width: 1024px), .fi-body harus menyetel --topbar-height: 0px.',
        );

        $diLuarMediaPc = preg_replace(
            '/@media\s*\(\s*min-width\s*:\s*1024px\s*\)\s*\{(?:[^{}]|\{[^{}]*\})*\}/s',
            '',
            $tanpaKomentar,
        ) ?? $tanpaKomentar;

        $this->assertDoesNotMatchRegularExpression(
            '/(?<![-\w])--topbar-height\s*:\s*0(?:px)?\b/s',
            $diLuarMediaPc,
            '--topbar-height: 0px hanya boleh berlaku pada layar PC (>=1024px).',
        );
    }

    /**
     * @return list<string>
     */
    private function labelGrupMenuSamping(DOMXPath $xpath): array
    {
        $nodes = $xpath->query(
            "//div[@id='fi-main-sidebar']//span[contains(concat(' ', normalize-space(@class), ' '), ' fi-sidebar-group-label ')]",
        );

        $label = [];
        foreach ($nodes as $node) {
            $label[] = trim($node->textContent);
        }

        return $label;
    }

    private function cssTemaTanpaKomentar(): string
    {
        $css = file_get_contents(resource_path('css/filament/panel/theme.css'));

        $this->assertIsString($css);

        return preg_replace('/\/\*.*?\*\//s', '', $css) ?? $css;
    }

    /**
     * @return array<string, string>
     */
    private function ekstrakTokenRoot(string $css): array
    {
        $this->assertSame(1, preg_match('/:root\s*\{([^}]*)\}/s', $css, $cocokRoot));

        preg_match_all('/(--dsb-[a-z0-9-]+)\s*:\s*([^;]+);/i', $cocokRoot[1], $cocokToken, PREG_SET_ORDER);

        $hasil = [];

        foreach ($cocokToken as $pasangan) {
            $hasil[$pasangan[1]] = trim($pasangan[2]);
        }

        return $hasil;
    }

    /**
     * @param  array<string, string>  $token
     * @return array{light: string, dark: string}
     */
    private function uraiWarnaLightDark(string $nilai, array $token): array
    {
        if (preg_match('/^var\((--dsb-[a-z0-9-]+)\)$/i', $nilai, $cocokVar) === 1) {
            $this->assertArrayHasKey($cocokVar[1], $token);
            $nilai = $token[$cocokVar[1]];
        }

        if (preg_match('/^light-dark\(\s*(#[0-9a-f]{6})\s*,\s*(#[0-9a-f]{6})\s*\)$/i', $nilai, $cocokPasang) === 1) {
            return [
                'light' => strtolower($cocokPasang[1]),
                'dark' => strtolower($cocokPasang[2]),
            ];
        }

        $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', $nilai);
        $hex = strtolower($nilai);

        return [
            'light' => $hex,
            'dark' => $hex,
        ];
    }

    private function rasioKontras(string $hexA, string $hexB): float
    {
        $lumA = $this->luminansiRelatif($hexA);
        $lumB = $this->luminansiRelatif($hexB);
        $terang = max($lumA, $lumB);
        $gelap = min($lumA, $lumB);

        return ($terang + 0.05) / ($gelap + 0.05);
    }

    private function luminansiRelatif(string $hex): float
    {
        $kanan = ltrim($hex, '#');
        $kanal = [
            hexdec(substr($kanan, 0, 2)) / 255,
            hexdec(substr($kanan, 2, 2)) / 255,
            hexdec(substr($kanan, 4, 2)) / 255,
        ];

        $linier = array_map(
            fn (float $nilai): float => $nilai <= 0.04045
                ? $nilai / 12.92
                : (($nilai + 0.055) / 1.055) ** 2.4,
            $kanal,
        );

        return 0.2126 * $linier[0] + 0.7152 * $linier[1] + 0.0722 * $linier[2];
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

<?php

namespace Tests\Feature;

use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Enums\StatusKonfirmasi;
use App\Filament\Pages\Dasbor\Akun;
use App\Filament\Pages\Dasbor\Relawan;
use App\Filament\Pages\Dasbor\Ringkasan;
use App\Filament\Pages\Dasbor\Riwayat;
use App\Filament\Pages\Dasbor\Sedekah;
use App\Filament\Pages\Dasbor\TransferManual;
use App\Filament\Resources\Dana\Pages\CreateDana;
use App\Filament\Resources\Kegiatan\Pages\CreateKegiatan;
use App\Filament\Resources\KonfirmasiDonasi\KonfirmasiDonasiResource;
use App\Filament\Resources\Transaksi\TransaksiResource;
use App\Models\Dana;
use App\Models\KanalDonasi;
use App\Models\KonfirmasiDonasi;
use App\Models\Rekening;
use App\Models\Relawan as RelawanModel;
use App\Models\User;
use App\Providers\Filament\PengurusPanelProvider;
use DOMDocument;
use DOMXPath;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Navigation\NavigationItem;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Livewire\Livewire;
use ReflectionClass;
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

    public function test_bilah_bawah_jamaah_memuat_empat_tab_tanpa_kelola_dan_dialog(): void
    {
        $jamaah = User::factory()->create();

        $html = $this->actingAs($jamaah)
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertIsString($html);

        $xpath = $this->xpathDariHtml($html);
        $bilah = $xpath->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' dsb-bilah ')]");

        $this->assertSame(1, $bilah->length, 'Bilah bawah .dsb-bilah harus tampil untuk jamaah.');

        $nodeBilah = $bilah->item(0);
        $this->assertNotNull($nodeBilah);

        $tautan = $xpath->query('.//a', $nodeBilah);
        $diharapkan = [
            ['Ringkasan', Ringkasan::getUrl()],
            ['Sedekah', Sedekah::getUrl()],
            ['Riwayat', Riwayat::getUrl()],
            ['Akun', Akun::getUrl()],
        ];

        $this->assertSame(count($diharapkan), $tautan->length, 'Bilah bawah jamaah harus memuat tepat 4 tab.');

        foreach ($diharapkan as $indeks => [$label, $url]) {
            $node = $tautan->item($indeks);
            $this->assertNotNull($node);
            $this->assertSame($label, trim((string) $node->textContent));
            $this->assertSame($url, $node->attributes?->getNamedItem('href')?->nodeValue);
        }

        $this->assertSame(0, $xpath->query('.//button', $nodeBilah)->length, 'Jamaah tidak boleh melihat tombol Kelola.');
        $this->assertStringNotContainsString('Kelola', (string) $nodeBilah->textContent);
        $this->assertSame(0, $xpath->query('//dialog')->length, 'Jamaah tidak boleh memiliki elemen <dialog>.');
    }

    public function test_bilah_bawah_dan_lembar_kelola_bendahara_dibangun_dari_navigasi_filament(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();

        $html = $this->actingAs($bendahara)
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertIsString($html);

        $panel = Filament::getPanel('panel');
        Filament::setCurrentPanel($panel);
        $navigasi = filament()->getNavigation();

        $xpath = $this->xpathDariHtml($html);
        $bilah = $xpath->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' dsb-bilah ')]");
        $this->assertSame(1, $bilah->length, 'Bilah bawah .dsb-bilah harus tampil untuk Bendahara.');

        $nodeBilah = $bilah->item(0);
        $this->assertNotNull($nodeBilah);

        $tombolKelola = $xpath->query(".//button[@type='button' and @aria-haspopup='dialog' and contains(normalize-space(.), 'Kelola')]", $nodeBilah);
        $this->assertSame(1, $tombolKelola->length, 'Bendahara harus melihat tombol Kelola dengan aria-haspopup="dialog".');

        $lembar = $xpath->query("//dialog[contains(concat(' ', normalize-space(@class), ' '), ' dsb-lembar ')]");
        $this->assertSame(1, $lembar->length, 'Bendahara harus memiliki <dialog class="dsb-lembar">.');

        $nodeLembar = $lembar->item(0);
        $this->assertNotNull($nodeLembar);

        $idJudul = $nodeLembar->attributes?->getNamedItem('aria-labelledby')?->nodeValue;
        $this->assertNotEmpty($idJudul, 'Dialog lembar Kelola harus memiliki aria-labelledby.');
        $judulLembar = $xpath->query(".//*[@id='{$idJudul}']", $nodeLembar);
        $this->assertSame(1, $judulLembar->length);
        $this->assertSame('Kelola', trim((string) $judulLembar->item(0)?->textContent));

        $tombolTutup = $xpath->query(".//button[@type='button' and @aria-label='Tutup']", $nodeLembar);
        $this->assertSame(1, $tombolTutup->length, 'Lembar Kelola harus memuat tombol tutup ber-aria-label="Tutup".');

        $jumlahGrupKerja = 0;
        $jumlahButirKerja = 0;

        foreach ($navigasi as $grup) {
            $labelMentah = $grup->getLabel();
            $labelGrup = $labelMentah instanceof Htmlable
                ? trim(html_entity_decode(strip_tags($labelMentah->toHtml()), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
                : (is_string($labelMentah) ? trim($labelMentah) : null);

            if ($labelGrup === 'Milik saya') {
                continue;
            }

            $butirGrup = $grup->getItems();
            if ($butirGrup === []) {
                continue;
            }

            $jumlahGrupKerja++;

            if (filled($labelGrup)) {
                $this->assertStringContainsString(
                    $labelGrup,
                    (string) $nodeLembar->textContent,
                    "Label grup kerja {$labelGrup} harus tampil di lembar Kelola.",
                );
            }

            foreach ($butirGrup as $butir) {
                $url = (string) $butir->getUrl();
                $labelMentahButir = $butir->getLabel();
                $labelButir = $labelMentahButir instanceof Htmlable
                    ? trim(html_entity_decode(strip_tags($labelMentahButir->toHtml()), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
                    : trim((string) $labelMentahButir);

                $tautanButir = $xpath->query(".//a[@href='{$url}']", $nodeLembar);
                $this->assertSame(
                    1,
                    $tautanButir->length,
                    "Butir navigasi {$labelButir} ({$url}) harus ada di dalam lembar Kelola.",
                );
                $this->assertStringContainsString(
                    $labelButir,
                    trim((string) $tautanButir->item(0)?->textContent),
                );
                $jumlahButirKerja++;
            }
        }

        $this->assertGreaterThan(0, $jumlahGrupKerja, 'Bendahara harus memiliki minimal satu grup menu kerja.');
        $this->assertGreaterThan(0, $jumlahButirKerja, 'Bendahara harus memiliki butir menu kerja di lembar Kelola.');

        $urlRingkasan = Ringkasan::getUrl();
        $this->assertSame(
            0,
            $xpath->query(".//a[@href='{$urlRingkasan}']", $nodeLembar)->length,
            'Butir Milik saya tidak boleh diduplikasi di dalam lembar Kelola.',
        );
    }

    public function test_status_aktif_bilah_bawah_mengikuti_halaman_aktif(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        RelawanModel::create([
            'nomor' => 1,
            'user_id' => $bendahara->id,
            'aktif' => true,
            'diverifikasi_at' => now(),
            'diverifikasi_oleh' => $bendahara->id,
        ]);

        // 1. Di /dashboard: tab Ringkasan ber-aria-current="page", yang lain tidak aktif.
        $xpathRingkasan = $this->xpathDariHtml(
            (string) $this->actingAs($bendahara)->get('/dashboard')->assertOk()->getContent(),
        );
        $urlRingkasan = Ringkasan::getUrl();
        $this->assertSame(
            1,
            $xpathRingkasan->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' dsb-bilah ')]//a[@href='{$urlRingkasan}' and @aria-current='page']")->length,
            'Di /dashboard, tab Ringkasan harus ber-aria-current="page".',
        );
        $this->assertSame(
            0,
            $xpathRingkasan->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' dsb-bilah ')]//a[@href!='{$urlRingkasan}' and @aria-current]")->length,
        );
        $this->assertSame(
            0,
            $xpathRingkasan->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' dsb-bilah ')]//button[@aria-current or contains(concat(' ', normalize-space(@class), ' '), ' dsb-aktif ')]")->length,
        );

        // 2. Di halaman daftar Transaksi: tombol Kelola bertanda aktif, butir Transaksi di lembar ber-aria-current="page".
        $urlTransaksi = TransaksiResource::getUrl('index');
        $xpathTransaksi = $this->xpathDariHtml(
            (string) $this->actingAs($bendahara)->get($urlTransaksi)->assertOk()->getContent(),
        );
        $this->assertSame(
            1,
            $xpathTransaksi->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' dsb-bilah ')]//button[contains(normalize-space(.), 'Kelola') and (@aria-current or contains(concat(' ', normalize-space(@class), ' '), ' dsb-aktif '))]")->length,
            'Di halaman daftar Transaksi, tombol Kelola harus bertanda aktif.',
        );
        $this->assertSame(
            0,
            $xpathTransaksi->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' dsb-bilah ')]//a[@aria-current]")->length,
            'Di halaman kelompok kerja, tidak ada tab Milik saya yang aktif.',
        );
        $this->assertSame(
            1,
            $xpathTransaksi->query("//dialog[contains(concat(' ', normalize-space(@class), ' '), ' dsb-lembar ')]//a[@href='{$urlTransaksi}' and @aria-current='page']")->length,
            'Di halaman daftar Transaksi, butir Transaksi di dalam lembar Kelola harus ber-aria-current="page".',
        );

        // 3. Di halaman Transfer Manual: tab Sedekah aktif.
        $urlSedekah = Sedekah::getUrl();
        $xpathTransfer = $this->xpathDariHtml(
            (string) $this->actingAs($bendahara)->get(TransferManual::getUrl())->assertOk()->getContent(),
        );
        $this->assertSame(
            1,
            $xpathTransfer->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' dsb-bilah ')]//a[@href='{$urlSedekah}' and @aria-current='page']")->length,
            'Di halaman Transfer Manual, tab Sedekah harus aktif dengan aria-current="page".',
        );
        $this->assertSame(
            0,
            $xpathTransfer->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' dsb-bilah ')]//button[@aria-current or contains(concat(' ', normalize-space(@class), ' '), ' dsb-aktif ')]")->length,
        );

        // 4. Di halaman Relawan (Dasbor): tab Akun aktif.
        $urlAkun = Akun::getUrl();
        $xpathRelawan = $this->xpathDariHtml(
            (string) $this->actingAs($bendahara)->get(Relawan::getUrl())->assertOk()->getContent(),
        );
        $this->assertSame(
            1,
            $xpathRelawan->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' dsb-bilah ')]//a[@href='{$urlAkun}' and @aria-current='page']")->length,
            'Di halaman Relawan Dasbor, tab Akun harus aktif dengan aria-current="page".',
        );
        $this->assertSame(
            0,
            $xpathRelawan->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' dsb-bilah ')]//button[@aria-current or contains(concat(' ', normalize-space(@class), ' '), ' dsb-aktif ')]")->length,
        );
    }

    public function test_badge_konfirmasi_donasi_menunggu_tampil_di_lembar_kelola(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $jamaah = User::factory()->create();

        $dana = Dana::query()->firstOrFail();
        $rekening = Rekening::create([
            'nama' => 'BSI Masjid',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001234567',
        ]);
        $kanal = KanalDonasi::create([
            'nama' => 'Infaq Pembangunan BSI',
            'dana_id' => $dana->id,
            'rekening_id' => $rekening->id,
            'urutan' => 1,
            'aktif' => true,
        ]);

        foreach ([100_000, 250_000] as $nominal) {
            KonfirmasiDonasi::create([
                'user_id' => $jamaah->id,
                'kanal_donasi_id' => $kanal->id,
                'nominal' => $nominal,
                'tanggal_transfer' => now()->toDateString(),
                'bukti' => 'bukti-donasi/contoh.jpg',
                'status' => StatusKonfirmasi::Menunggu,
            ]);
        }

        $html = $this->actingAs($bendahara)
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertIsString($html);

        $xpath = $this->xpathDariHtml($html);
        $urlKonfirmasi = KonfirmasiDonasiResource::getUrl('index');
        $butirKonfirmasi = $xpath->query(
            "//dialog[contains(concat(' ', normalize-space(@class), ' '), ' dsb-lembar ')]//a[@href='{$urlKonfirmasi}']",
        );

        $this->assertSame(1, $butirKonfirmasi->length, 'Butir Konfirmasi Donasi harus ada di lembar Kelola.');

        $lencana = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-lembar-hitung ')]", $butirKonfirmasi->item(0));
        $this->assertSame(1, $lencana->length, 'Badge jumlah antrean Konfirmasi Donasi harus tampil di butir lembar.');
        $this->assertSame('2', trim((string) $lencana->item(0)?->textContent));
    }

    public function test_css_bilah_bawah_dan_lembar_kelola_responsif(): void
    {
        $tanpaKomentar = $this->cssTemaTanpaKomentar();

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*(?:dialog)?\.dsb-lembar\b[^{}]*\{[^}]*max-height\s*:\s*82vh\b/s',
            $tanpaKomentar,
            'Lembar Kelola harus menetapkan max-height: 82vh.',
        );

        $this->assertMatchesRegularExpression(
            '/@media\s*\(\s*min-width\s*:\s*420px\s*\)\s*\{(?:[^{}]|\{[^{}]*\})*\.dsb-lembar-kisi\s*\{[^}]*grid-template-columns\s*:\s*(?:repeat\(\s*2\s*,|1fr\s+1fr)/s',
            $tanpaKomentar,
            'Kisi menu lembar Kelola harus menjadi dua kolom pada layar >=420px.',
        );

        $jumlahBlokPc = preg_match_all(
            '/@media\s*\(\s*min-width\s*:\s*1024px\s*\)\s*\{((?:[^{}]|\{[^{}]*\})*)\}/s',
            $tanpaKomentar,
            $blokPc,
        );
        $this->assertGreaterThan(0, $jumlahBlokPc);

        $isiMediaPc = implode("\n", $blokPc[1]);
        $this->assertMatchesRegularExpression(
            '/\.dsb-bilah\b[^{}]*\{[^}]*display\s*:\s*none\b/s',
            $isiMediaPc,
            'Bilah bawah .dsb-bilah harus disembunyikan pada layar PC (>=1024px).',
        );
    }

    public function test_z_index_bilah_bawah_di_bawah_panel_mengambang_filament(): void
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
            $xpath->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' dsb-bilah ')]")->length,
        );

        $tanpaKomentar = $this->cssTemaTanpaKomentar();
        $nilaiZIndex = [];

        if (preg_match_all('/([^{}@;]+)\{([^{}]*)\}/s', $tanpaKomentar, $aturan, PREG_SET_ORDER)) {
            foreach ($aturan as $blok) {
                $daftarSelector = array_map('trim', explode(',', $blok[1]));
                $menargetBilah = false;

                foreach ($daftarSelector as $selector) {
                    if (preg_match('/\.dsb-bilah$/', $selector) === 1) {
                        $menargetBilah = true;
                        break;
                    }
                }

                if (! $menargetBilah) {
                    continue;
                }

                if (preg_match_all('/(?<![-\w])z-index\s*:\s*([^;]+)/i', $blok[2], $cocokZ)) {
                    foreach ($cocokZ[1] as $nilai) {
                        $nilaiZIndex[] = trim($nilai);
                    }
                }
            }
        }

        $this->assertNotEmpty($nilaiZIndex, 'Aturan .dsb-bilah harus menetapkan z-index.');

        foreach ($nilaiZIndex as $nilai) {
            $this->assertMatchesRegularExpression(
                '/^\d+$/',
                $nilai,
                "z-index .dsb-bilah harus berupa angka bulat positif, ditemukan: {$nilai}.",
            );

            $zIndex = (int) $nilai;

            $this->assertGreaterThan(
                5,
                $zIndex,
                "z-index .dsb-bilah ({$zIndex}) harus di atas elemen dalam halaman (z-1 sampai z-5).",
            );
            $this->assertLessThan(
                20,
                $zIndex,
                "z-index .dsb-bilah ({$zIndex}) harus di bawah panel mengambang Filament (z-20).",
            );
        }
    }

    public function test_overscroll_behavior_contain_pada_wadah_gulir_lembar_kelola(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();

        $html = $this->actingAs($bendahara)
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertIsString($html);

        $xpath = $this->xpathDariHtml($html);
        $this->assertSame(
            1,
            $xpath->query(
                "//dialog[contains(concat(' ', normalize-space(@class), ' '), ' dsb-lembar ')]//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-lembar-daftar ')]",
            )->length,
            'Lembar Kelola harus memiliki wadah gulir .dsb-lembar-daftar di dalam dialog.dsb-lembar.',
        );

        $tanpaKomentar = $this->cssTemaTanpaKomentar();
        $blokDialogDitemukan = 0;
        $overscrollPadaDialog = [];
        $blokDaftarDitemukan = 0;
        $daftarBisaDigulir = false;
        $overscrollPadaDaftar = [];

        if (preg_match_all('/([^{}@;]+)\{([^{}]*)\}/s', $tanpaKomentar, $aturan, PREG_SET_ORDER)) {
            foreach ($aturan as $blok) {
                $daftarSelector = array_map('trim', explode(',', $blok[1]));
                $menargetDialog = false;
                $menargetDaftar = false;

                foreach ($daftarSelector as $selector) {
                    if (preg_match('/(?:^|[\s>+~])(?:dialog)?\.dsb-lembar(?:\[[^\]]*\])?$/', $selector) === 1) {
                        $menargetDialog = true;
                    }

                    if (preg_match('/(?:^|[\s>+~])(?:div)?\.dsb-lembar-daftar$/', $selector) === 1) {
                        $menargetDaftar = true;
                    }
                }

                if ($menargetDialog) {
                    $blokDialogDitemukan++;

                    if (preg_match_all('/(?<![-\w])overscroll-behavior(?:-[xy]|-inline|-block)?\s*:\s*([^;]+)/i', $blok[2], $cocokDialog)) {
                        foreach ($cocokDialog[1] as $nilai) {
                            $overscrollPadaDialog[] = trim($nilai);
                        }
                    }
                }

                if ($menargetDaftar) {
                    $blokDaftarDitemukan++;

                    if (preg_match('/(?<![-\w])overflow(?:-y)?\s*:\s*(?:auto|scroll)\b/i', $blok[2]) === 1) {
                        $daftarBisaDigulir = true;
                    }

                    if (preg_match_all('/(?<![-\w])overscroll-behavior\s*:\s*([^;]+)/i', $blok[2], $cocokDaftar)) {
                        foreach ($cocokDaftar[1] as $nilai) {
                            $overscrollPadaDaftar[] = strtolower(trim($nilai));
                        }
                    }
                }
            }
        }

        $this->assertGreaterThan(0, $blokDialogDitemukan, 'Aturan dialog.dsb-lembar harus ada di theme.css.');
        $this->assertSame(
            [],
            $overscrollPadaDialog,
            'dialog.dsb-lembar bukan wadah gulir sehingga tidak boleh menyetel overscroll-behavior.',
        );

        $this->assertGreaterThan(0, $blokDaftarDitemukan, 'Aturan .dsb-lembar-daftar harus ada di theme.css.');
        $this->assertTrue(
            $daftarBisaDigulir,
            '.dsb-lembar-daftar harus menjadi wadah gulir (overflow-y: auto/scroll).',
        );
        $this->assertContains(
            'contain',
            $overscrollPadaDaftar,
            'Wadah gulir .dsb-lembar-daftar harus menetapkan overscroll-behavior: contain.',
        );
    }

    public function test_label_tombol_form_buat_rekaman_memakai_bahasa_dasbor(): void
    {
        $this->assertSame('id', app()->getLocale());

        $halamanBuat = [
            [User::factory()->withRoles(Role::Bendahara)->create(), CreateDana::getUrl()],
            [User::factory()->withRoles(Role::Sekretariat)->create(), CreateKegiatan::getUrl()],
        ];

        foreach ($halamanBuat as [$pengguna, $url]) {
            $response = $this->actingAs($pengguna)->get($url);

            $response->assertOk();
            $response->assertDontSee('Buat &amp; buat lainnya', false);
            $response->assertDontSee('Buat & buat lainnya', false);

            $html = $response->getContent();
            $this->assertIsString($html);

            $xpath = $this->xpathDariHtml($html);
            $tombolAksi = $xpath->query(
                "//form[@id='form']//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-sc-actions ')]//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-ac ')]//*[self::button or self::a][contains(concat(' ', normalize-space(@class), ' '), ' fi-btn ')]",
            );

            $labelTombol = [];
            foreach ($tombolAksi as $tombol) {
                $labelTombol[] = trim((string) preg_replace('/\s+/', ' ', (string) $tombol->textContent));
            }

            $this->assertSame(
                ['Simpan', 'Simpan dan catat lagi', 'Batal'],
                $labelTombol,
                "Tombol aksi form pada {$url} harus berlabel Simpan, Simpan dan catat lagi, dan Batal.",
            );
        }

        $this->assertSame('Simpan', __('filament-panels::resources/pages/create-record.form.actions.create.label'));
        $this->assertSame('Simpan dan catat lagi', __('filament-panels::resources/pages/create-record.form.actions.create_another.label'));
        $this->assertSame('Batal', __('filament-panels::resources/pages/create-record.form.actions.cancel.label'));
        $this->assertSame('Buat Dana', __('filament-panels::resources/pages/create-record.title', ['label' => 'Dana']));
        $this->assertSame('Data berhasil dibuat', __('filament-panels::resources/pages/create-record.notifications.created.title'));
    }

    public function test_semua_warna_tema_di_luar_root_merujuk_token_dsb(): void
    {
        $tanpaKomentar = $this->cssTemaTanpaKomentar();
        $token = $this->ekstrakTokenRoot($tanpaKomentar);

        $this->assertSame(
            1,
            preg_match_all('/:root\s*\{[^}]*\}/s', $tanpaKomentar),
            'theme.css harus memiliki tepat satu blok :root untuk definisi token.',
        );

        $tanpaRoot = preg_replace('/:root\s*\{[^}]*\}/s', '', $tanpaKomentar, 1);
        $this->assertIsString($tanpaRoot);

        $warnaDiLuarToken = [];
        $aturanPerSelector = [];

        if (preg_match_all('/([^{}@;]+)\{([^{}]*)\}/s', $tanpaRoot, $aturan, PREG_SET_ORDER)) {
            foreach ($aturan as $blok) {
                $selectorUtuh = trim((string) preg_replace('/\s+/', ' ', $blok[1]));
                $deklarasiTanpaUrl = (string) preg_replace('/url\([^)]*\)/i', 'url()', $blok[2]);

                if (preg_match_all('/(?:light-dark\s*\(|#[0-9a-f]{3,8}\b|(?<![a-z-])(?:rgba?|hsla?|hwb|lab|lch|oklab|oklch)\s*\()/i', $deklarasiTanpaUrl, $warnaMentah)) {
                    $warnaDiLuarToken[] = $selectorUtuh.' => '.implode(', ', $warnaMentah[0]);
                }

                if (preg_match_all('/var\(\s*(--dsb-[a-z0-9-]+)\s*(?:,|\))/i', $deklarasiTanpaUrl, $cocokVar)) {
                    foreach ($cocokVar[1] as $namaToken) {
                        $this->assertArrayHasKey(
                            $namaToken,
                            $token,
                            "Token {$namaToken} pada {$selectorUtuh} harus terdefinisi di blok :root.",
                        );
                    }
                }

                $daftarSelector = preg_split('/,(?![^()]*\))/', $selectorUtuh) ?: [];

                foreach ($daftarSelector as $selector) {
                    $selectorBersih = trim($selector);
                    if ($selectorBersih === '') {
                        continue;
                    }

                    if (preg_match_all('/(?<![-\w])([a-z-]+)\s*:\s*([^;]+);?/i', $deklarasiTanpaUrl, $cocokProperti, PREG_SET_ORDER)) {
                        foreach ($cocokProperti as $entri) {
                            $aturanPerSelector[$selectorBersih][strtolower(trim($entri[1]))] = trim($entri[2]);
                        }
                    }
                }
            }
        }

        $this->assertNotEmpty($aturanPerSelector, 'Aturan CSS di luar :root harus terbaca.');
        $this->assertSame(
            [],
            $warnaDiLuarToken,
            'Semua warna di luar blok :root pada theme.css harus merujuk token --dsb-* (ditemukan: '.implode('; ', $warnaDiLuarToken).').',
        );

        $diharapkanSamaDenganAksiTeks = [
            '.fi-btn:not(.fi-outlined).fi-color-danger:not(label):not([aria-pressed])',
            '.fi-btn:not(.fi-outlined).fi-color-danger:not(label):not([aria-pressed]) > .fi-icon',
            '.fi-btn:not(.fi-outlined).fi-color-success:not(label):not([aria-pressed])',
            '.fi-btn:not(.fi-outlined).fi-color-success:not(label):not([aria-pressed]) > .fi-icon',
            '.fi-btn:not(.fi-outlined).fi-color-warning:not(label):not([aria-pressed])',
            '.fi-btn:not(.fi-outlined).fi-color-warning:not(label):not([aria-pressed]) > .fi-icon',
        ];

        foreach ($diharapkanSamaDenganAksiTeks as $selector) {
            $this->assertArrayHasKey($selector, $aturanPerSelector, "Selector {$selector} harus ada di theme.css.");
            $this->assertSame(
                'var(--dsb-aksi-teks)',
                $aturanPerSelector[$selector]['color'] ?? null,
                "{$selector} harus memakai var(--dsb-aksi-teks).",
            );
        }

        $nilaiTeruraiDiharapkan = [
            ['.fi-body ::selection', 'color', '#1a1612'],
            ['.fi-btn:not(.fi-outlined).fi-color-warning:not(label):not([aria-pressed])', 'background-color', 'light-dark(#82590d, #e0b65c)'],
            ['.fi-btn:not(.fi-outlined).fi-color-primary:not(label):not([aria-pressed]):not(.fi-disabled):not([disabled]):hover', 'background-color', 'light-dark(#343740, #e4c9a0)'],
            ['.fi-btn:not(.fi-outlined).fi-color-danger:not(label):not([aria-pressed]):not(.fi-disabled):not([disabled]):hover', 'background-color', 'light-dark(#8f2922, #f5b4ad)'],
            ['.fi-btn:not(.fi-outlined).fi-color-warning:not(label):not([aria-pressed]):not(.fi-disabled):not([disabled]):hover', 'background-color', 'light-dark(#6f4b09, #e9c577)'],
            ['.fi-fo-toggle-buttons:not(.fi-btn-group) input:checked:not(:disabled) + label.fi-btn:not(.fi-disabled):hover', 'background-color', 'light-dark(#343740, #e4c9a0)'],
            ['.fi-fo-toggle-buttons:not(.fi-btn-group) input:checked:not(:disabled) + label.fi-btn:not(.fi-disabled):hover', 'border-color', 'light-dark(#343740, #e4c9a0)'],
            [".fi-fo-toggle-buttons:not(.fi-btn-group) button.fi-btn[aria-pressed='true']:not(.fi-disabled):not([disabled]):hover", 'background-color', 'light-dark(#343740, #e4c9a0)'],
            [".fi-fo-toggle-buttons:not(.fi-btn-group) button.fi-btn[aria-pressed='true']:not(.fi-disabled):not([disabled]):hover", 'border-color', 'light-dark(#343740, #e4c9a0)'],
            ['.dsb-logo', 'background-color', '#fbfaf7'],
            ['dialog.dsb-lembar::backdrop', 'background-color', 'rgb(10 10 14 / 0.45)'],
        ];

        foreach ($nilaiTeruraiDiharapkan as [$selector, $properti, $nilaiAsli]) {
            $this->assertArrayHasKey($selector, $aturanPerSelector, "Selector {$selector} harus ada di theme.css.");
            $nilaiMentah = $aturanPerSelector[$selector][$properti] ?? null;
            $this->assertIsString($nilaiMentah, "{$selector} harus menetapkan {$properti}.");
            $this->assertSame(
                1,
                preg_match('/^var\(\s*(--dsb-[a-z0-9-]+)\s*\)$/i', $nilaiMentah, $cocokToken),
                "{$selector} ({$properti}) harus merujuk token var(--dsb-*), ditemukan: {$nilaiMentah}.",
            );
            $this->assertSame(
                $nilaiAsli,
                $token[$cocokToken[1]] ?? null,
                "Nilai warna {$selector} ({$properti}) lewat {$cocokToken[1]} tidak boleh berubah.",
            );
        }
    }

    public function test_kelas_mati_dsb_angka_dan_dsb_rupiah_dihapus_dari_tema(): void
    {
        $tanpaKomentar = $this->cssTemaTanpaKomentar();

        $this->assertDoesNotMatchRegularExpression(
            '/\.dsb-angka\b/',
            $tanpaKomentar,
            'Kelas mati .dsb-angka tidak boleh ada lagi di theme.css.',
        );
        $this->assertDoesNotMatchRegularExpression(
            '/\.dsb-rupiah\b/',
            $tanpaKomentar,
            'Kelas mati .dsb-rupiah tidak boleh ada lagi di theme.css.',
        );
    }

    public function test_user_inisial_dipakai_di_kaki_samping_dan_kop_akun(): void
    {
        $kasus = [
            'dua kata' => ['Ahmad Fauzi', 'AF'],
            'satu kata' => ['Fauzi', 'F'],
            'lebih dari dua kata' => ['Muhammad Ahmad Fauzi', 'MA'],
            'spasi berlebih dan huruf kecil' => ["  siti\t  nurhaliza  ", 'SN'],
            'huruf non-ascii' => ['éka pratiwi', 'ÉP'],
            'kata pertama diawali tanda baca' => ['(Contoh) Ahmad Fauzi', 'CA'],
            'tanda kutip di awal kata' => ['"Budi" Santoso', 'BS'],
            'token tanda baca saja dilewati' => ['- Ahmad Fauzi', 'AF'],
            'angka nol tetap dianggap alfanumerik' => ['07 Putra', '0P'],
            'tanda baca saja' => ['((())) ---', ''],
            'kosong atau spasi saja' => ['   ', ''],
        ];

        foreach ($kasus as $label => [$nama, $diharapkan]) {
            $pengguna = User::factory()->tanpaDataDiri()->create([
                'name' => $nama,
            ]);

            $this->assertSame($diharapkan, $pengguna->inisial(), "Inisial kasus '{$label}' tidak sesuai.");
        }

        $penggunaDenganJamaah = User::factory()->create([
            'name' => 'Akun Google',
        ]);
        $penggunaDenganJamaah->jamaah()->update([
            'nama' => 'Budi Santoso',
        ]);
        $penggunaDenganJamaah->refresh();

        $this->assertSame('BS', $penggunaDenganJamaah->inisial());

        $html = $this->actingAs($penggunaDenganJamaah)
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertIsString($html);

        $xpath = $this->xpathDariHtml($html);
        $inisialKaki = $xpath->query(
            "//div[@id='fi-main-sidebar']//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-kaki ')]//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-inisial ')]",
        );
        $inisialKop = $xpath->query(
            "//nav[contains(concat(' ', normalize-space(@class), ' '), ' fi-topbar ')]//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-kop-akun ')]//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-inisial ')]",
        );

        $this->assertSame(1, $inisialKaki->length);
        $this->assertSame('BS', trim((string) $inisialKaki->item(0)?->textContent));
        $this->assertSame(1, $inisialKop->length);
        $this->assertSame('BS', trim((string) $inisialKop->item(0)?->textContent));

        foreach (['kaki-samping.blade.php', 'kop-akun.blade.php'] as $berkasView) {
            $isiView = file_get_contents(resource_path("views/filament/kerangka/{$berkasView}"));

            $this->assertIsString($isiView);
            $this->assertStringContainsString('$user->inisial()', $isiView, "{$berkasView} harus memakai User::inisial().");
            $this->assertStringNotContainsString('preg_split', $isiView, "{$berkasView} tidak boleh menyalin logika inisial.");
        }
    }

    public function test_grup_milik_saya_memakai_konstanta_panel_provider(): void
    {
        $konstanta = (new ReflectionClass(PengurusPanelProvider::class))->getReflectionConstant('GRUP_MILIK_SAYA');

        $this->assertNotFalse($konstanta, 'PengurusPanelProvider harus mendefinisikan konstanta GRUP_MILIK_SAYA.');
        $this->assertTrue($konstanta->isPublic(), 'PengurusPanelProvider::GRUP_MILIK_SAYA harus publik.');
        $this->assertSame('Milik saya', $konstanta->getValue());

        $halamanDasbor = [
            Ringkasan::class => app_path('Filament/Pages/Dasbor/Ringkasan.php'),
            Sedekah::class => app_path('Filament/Pages/Dasbor/Sedekah.php'),
            Riwayat::class => app_path('Filament/Pages/Dasbor/Riwayat.php'),
            TransferManual::class => app_path('Filament/Pages/Dasbor/TransferManual.php'),
            Relawan::class => app_path('Filament/Pages/Dasbor/Relawan.php'),
            Akun::class => app_path('Filament/Pages/Dasbor/Akun.php'),
        ];

        foreach ($halamanDasbor as $kelas => $path) {
            $this->assertSame('Milik saya', $kelas::getNavigationGroup());

            $isi = file_get_contents($path);
            $this->assertIsString($isi);
            $this->assertStringContainsString(
                'PengurusPanelProvider::GRUP_MILIK_SAYA',
                $isi,
                "{$kelas} harus merujuk PengurusPanelProvider::GRUP_MILIK_SAYA.",
            );
            $this->assertStringNotContainsString(
                "'Milik saya'",
                $isi,
                "{$kelas} tidak boleh menulis literal 'Milik saya'.",
            );
        }

        $isiProvider = file_get_contents(app_path('Providers/Filament/PengurusPanelProvider.php'));
        $this->assertIsString($isiProvider);
        $this->assertSame(
            1,
            substr_count($isiProvider, "'Milik saya'"),
            "Literal 'Milik saya' di PengurusPanelProvider hanya boleh ada pada definisi konstanta GRUP_MILIK_SAYA.",
        );
        $this->assertMatchesRegularExpression(
            '/->navigationGroups\(\s*\[[^\]]*(?:self|PengurusPanelProvider)::GRUP_MILIK_SAYA/s',
            $isiProvider,
        );

        $isiMenuBawah = file_get_contents(resource_path('views/filament/kerangka/menu-bawah.blade.php'));
        $this->assertIsString($isiMenuBawah);
        $this->assertStringContainsString('PengurusPanelProvider::GRUP_MILIK_SAYA', $isiMenuBawah);
        $this->assertStringNotContainsString("'Milik saya'", $isiMenuBawah);
    }

    public function test_lembar_kelola_menormalisasi_label_dan_badge_butir(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();

        Filament::getPanel('panel')->navigationItems([
            NavigationItem::make('Uji HTML')
                ->group('Keuangan')
                ->url('/dashboard/uji-normalisasi-html')
                ->label(new HtmlString('<strong>Audit &amp; Kas</strong><img src="x" onerror="alert(1)">'))
                ->badge('  5  '),
            NavigationItem::make('Uji Entitas')
                ->group('Keuangan')
                ->url('/dashboard/uji-normalisasi-entitas')
                ->label(new HtmlString('<em>&lt;b&gt;Aman&lt;/b&gt;</em>'))
                ->badge('   '),
        ]);

        $html = $this->actingAs($bendahara)
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertIsString($html);

        $xpath = $this->xpathDariHtml($html);
        $lembar = $xpath->query("//dialog[contains(concat(' ', normalize-space(@class), ' '), ' dsb-lembar ')]");
        $this->assertSame(1, $lembar->length);

        $nodeLembar = $lembar->item(0);
        $this->assertNotNull($nodeLembar);

        $htmlLembar = (string) $nodeLembar->ownerDocument?->saveHTML($nodeLembar);
        $this->assertStringNotContainsString('onerror="alert(1)"', $htmlLembar);

        $butirHtml = $xpath->query(".//a[@href='/dashboard/uji-normalisasi-html']", $nodeLembar);
        $this->assertSame(1, $butirHtml->length);

        $labelHtml = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-lembar-butir-label ')]", $butirHtml->item(0));
        $this->assertSame(1, $labelHtml->length);
        $this->assertSame(
            0,
            $xpath->query('.//*', $labelHtml->item(0))->length,
            'Label Htmlable di lembar Kelola tidak boleh merender tag HTML mentah.',
        );
        $this->assertSame('Audit & Kas', (string) $labelHtml->item(0)?->textContent);

        $badgeHtml = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-lembar-hitung ')]", $butirHtml->item(0));
        $this->assertSame(1, $badgeHtml->length);
        $this->assertSame('5', (string) $badgeHtml->item(0)?->textContent);

        $butirEntitas = $xpath->query(".//a[@href='/dashboard/uji-normalisasi-entitas']", $nodeLembar);
        $this->assertSame(1, $butirEntitas->length);

        $labelEntitas = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-lembar-butir-label ')]", $butirEntitas->item(0));
        $this->assertSame(1, $labelEntitas->length);
        $this->assertSame(
            0,
            $xpath->query('.//*', $labelEntitas->item(0))->length,
            'Entitas HTML di dalam Htmlable harus tetap ter-escape sebagai teks biasa.',
        );
        $this->assertSame('<b>Aman</b>', (string) $labelEntitas->item(0)?->textContent);
        $this->assertSame(
            0,
            $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-lembar-hitung ')]", $butirEntitas->item(0))->length,
            'Badge berisi spasi saja tidak boleh dirender.',
        );

        $isiMenuBawah = file_get_contents(resource_path('views/filament/kerangka/menu-bawah.blade.php'));
        $this->assertIsString($isiMenuBawah);
        $this->assertMatchesRegularExpression('/\$itemLabel\s*=\s*\$normalisasiTeks\(\$item->getLabel\(\)\)/', $isiMenuBawah);
        $this->assertMatchesRegularExpression('/\$itemBadge\s*=\s*\$normalisasiTeks\(\$item->getBadge\(\)\)/', $isiMenuBawah);
    }

    public function test_pencarian_global_tampil_di_atas_menu_samping_pc_dan_tidak_ganda(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();

        $htmlBendahara = $this->actingAs($bendahara)
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertIsString($htmlBendahara);

        $xpathBendahara = $this->xpathDariHtml($htmlBendahara);

        $cariSamping = $xpathBendahara->query(
            "//div[@id='fi-main-sidebar']//nav[contains(concat(' ', normalize-space(@class), ' '), ' fi-sidebar-nav ')]//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-cari-samping ')]",
        );
        $this->assertSame(1, $cariSamping->length, 'Pengurus yang punya pencarian global harus memiliki wadah .dsb-cari-samping di dalam .fi-sidebar-nav.');

        $inputSamping = $xpathBendahara->query(
            ".//*[contains(concat(' ', normalize-space(@class), ' '), ' fi-global-search-ctn ')]//input[@type='search']",
            $cariSamping->item(0),
        );
        $this->assertSame(1, $inputSamping->length, 'Wadah .dsb-cari-samping harus merender komponen GlobalSearch Filament beserta input pencarian.');

        $posisiSebelumGrup = $xpathBendahara->query(
            "//div[@id='fi-main-sidebar']//nav[contains(concat(' ', normalize-space(@class), ' '), ' fi-sidebar-nav ')]//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-cari-samping ')]/following-sibling::ul[contains(concat(' ', normalize-space(@class), ' '), ' fi-sidebar-nav-groups ')]",
        );
        $this->assertSame(1, $posisiSebelumGrup->length, 'Pencarian global sidebar harus ditempatkan di atas daftar kelompok menu samping.');

        $cariKop = $xpathBendahara->query(
            "//nav[contains(concat(' ', normalize-space(@class), ' '), ' fi-topbar ')]//*[contains(concat(' ', normalize-space(@class), ' '), ' fi-global-search-ctn ')]//input[@type='search']",
        );
        $this->assertSame(1, $cariKop->length, 'Pencarian global di kop HP tetap ada untuk pengurus.');

        $jamaah = User::factory()->create();

        $htmlJamaah = $this->actingAs($jamaah)
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertIsString($htmlJamaah);

        $xpathJamaah = $this->xpathDariHtml($htmlJamaah);
        $this->assertSame(
            0,
            $xpathJamaah->query("//div[@id='fi-main-sidebar']//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-cari-samping ')]")->length,
            'Jamaah tanpa Resource pencarian global tidak boleh melihat kotak pencarian di menu samping.',
        );
        $this->assertSame(
            0,
            $xpathJamaah->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' fi-topbar ')]//*[contains(concat(' ', normalize-space(@class), ' '), ' fi-global-search-ctn ')]")->length,
        );

        $tanpaKomentar = $this->cssTemaTanpaKomentar();
        $jumlahBlokPc = preg_match_all(
            '/@media\s*\(\s*min-width\s*:\s*1024px\s*\)\s*\{((?:[^{}]|\{[^{}]*\})*)\}/s',
            $tanpaKomentar,
            $blokPc,
        );
        $this->assertGreaterThan(0, $jumlahBlokPc);

        $isiMediaPc = implode("\n", $blokPc[1]);
        $diLuarMediaPc = preg_replace(
            '/@media\s*\(\s*min-width\s*:\s*1024px\s*\)\s*\{(?:[^{}]|\{[^{}]*\})*\}/s',
            '',
            $tanpaKomentar,
        ) ?? $tanpaKomentar;

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*(?:[^{}]*,\s*)?\.dsb-cari-samping\s*(?:,[^{}]*)?\{[^}]*(?<![-\w])display\s*:\s*none\b/s',
            $diLuarMediaPc,
            'Di bawah 1024px, .dsb-cari-samping harus disembunyikan agar pencarian tidak tampil dua kali.',
        );
        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*(?:[^{}]*,\s*)?\.fi-topbar-ctn\s*(?:,[^{}]*)?\{[^}]*(?<![-\w])display\s*:\s*none\b/s',
            $isiMediaPc,
            'Di PC (>=1024px), topbar tetap disembunyikan agar pencarian tidak tampil dua kali.',
        );
        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*(?:[^{}]*,\s*)?\.dsb-cari-samping\s*(?:,[^{}]*)?\{[^}]*(?<![-\w])display\s*:\s*block\b/s',
            $isiMediaPc,
            'Di PC (>=1024px), .dsb-cari-samping harus tampil di atas menu samping.',
        );
        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*\.dsb-cari-samping\s+\.fi-global-search-ctn\s*\{[^}]*(?<![-\w])width\s*:\s*100%/s',
            $isiMediaPc,
            'Pencarian global di sidebar PC harus selebar menu samping.',
        );
        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*\.dsb-cari-samping\s+\.fi-input-wrp\s*\{[^}]*(?<![-\w])min-height\s*:\s*44px\b[^}]*(?<![-\w])background-color\s*:\s*var\(--dsb-isian\)/s',
            $isiMediaPc,
            'Isian pencarian global sidebar PC harus setinggi 44px dan memakai latar --dsb-isian.',
        );
    }

    public function test_kop_hp_menyembunyikan_teks_merek_secara_visual_saat_pencarian_global_ada(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();

        $htmlBendahara = $this->actingAs($bendahara)
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertIsString($htmlBendahara);

        $xpathBendahara = $this->xpathDariHtml($htmlBendahara);
        $this->assertSame(
            1,
            $xpathBendahara->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' fi-topbar ')]//*[contains(concat(' ', normalize-space(@class), ' '), ' fi-global-search-ctn ')]")->length,
        );
        $namaMerek = $xpathBendahara->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' fi-topbar ')]//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-merek-nama ')]");
        $this->assertSame(1, $namaMerek->length);
        $this->assertSame('Masjid Bukit Palma', trim((string) $namaMerek->item(0)?->textContent));

        $tanpaKomentar = $this->cssTemaTanpaKomentar();
        $diLuarMediaPc = preg_replace(
            '/@media\s*\(\s*min-width\s*:\s*1024px\s*\)\s*\{(?:[^{}]|\{[^{}]*\})*\}/s',
            '',
            $tanpaKomentar,
        ) ?? $tanpaKomentar;

        $this->assertSame(
            1,
            preg_match(
                '/(?:^|\})\s*\.fi-topbar:has\(\.fi-global-search-ctn\)\s+\.dsb-merek-nama\s*\{([^}]*)\}/s',
                $diLuarMediaPc,
                $cocokNama,
            ),
            'Kop HP harus memiliki aturan .fi-topbar:has(.fi-global-search-ctn) .dsb-merek-nama agar hanya berlaku bila kotak Cari ada.',
        );
        $this->assertDoesNotMatchRegularExpression(
            '/(?<![-\w])display\s*:\s*none\b/i',
            $cocokNama[1],
            'Teks merek di kop HP harus disembunyikan secara sr-only (bukan display: none) agar tautan logo tetap punya nama aksesibel.',
        );
        $this->assertMatchesRegularExpression('/(?<![-\w])position\s*:\s*absolute\b/i', $cocokNama[1]);
        $this->assertMatchesRegularExpression('/(?<![-\w])width\s*:\s*1px\b/i', $cocokNama[1]);
        $this->assertMatchesRegularExpression('/(?<![-\w])height\s*:\s*1px\b/i', $cocokNama[1]);
        $this->assertMatchesRegularExpression('/(?<![-\w])overflow\s*:\s*hidden\b/i', $cocokNama[1]);

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*\.fi-topbar:has\(\.fi-global-search-ctn\)\s+\.fi-topbar-start\s*\{[^}]*(?<![-\w])margin-inline-end\s*:\s*0\b/s',
            $diLuarMediaPc,
        );
        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*\.fi-topbar:has\(\.fi-global-search-ctn\)\s+\.fi-topbar-end\s*\{[^}]*(?<![-\w])flex\s*:\s*1(?:\s+1\s+auto)?\s*;[^}]*(?<![-\w])min-width\s*:\s*0\b/s',
            $diLuarMediaPc,
            'Saat pencarian global ada di kop HP, wadah .fi-topbar-end harus mengisi sisa lebar baris.',
        );
    }

    public function test_halaman_dan_widget_dasbor_kustom_merender_pembungkus_dsb_kustom(): void
    {
        $pengurus = User::factory()->withRoles(Role::Bendahara)->create();
        RelawanModel::create([
            'nomor' => 1,
            'user_id' => $pengurus->id,
            'aktif' => true,
            'diverifikasi_at' => now(),
            'diverifikasi_oleh' => $pengurus->id,
        ]);

        $halamanKustom = [
            'Akun' => Akun::getUrl(),
            'Sedekah' => Sedekah::getUrl(),
            'Riwayat' => Riwayat::getUrl(),
            'Relawan' => Relawan::getUrl(),
            'Transfer Manual' => TransferManual::getUrl(),
        ];

        foreach ($halamanKustom as $nama => $url) {
            $html = $this->actingAs($pengurus)
                ->get($url)
                ->assertOk()
                ->getContent();

            $this->assertIsString($html);

            $xpath = $this->xpathDariHtml($html);
            $akarKustom = $xpath->query(
                "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-page ') and contains(concat(' ', normalize-space(@class), ' '), ' dsb-kustom ')]",
            );

            $this->assertSame(
                1,
                $akarKustom->length,
                "Halaman kustom {$nama} ({$url}) harus merender kelas pembungkus dsb-kustom pada elemen akar halaman.",
            );
        }

        $htmlRingkasan = $this->actingAs($pengurus)
            ->get(Ringkasan::getUrl())
            ->assertOk()
            ->getContent();

        $this->assertIsString($htmlRingkasan);

        $xpathRingkasan = $this->xpathDariHtml($htmlRingkasan);
        $widgetSedekah = $xpathRingkasan->query(
            "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-wi-widget ') and contains(concat(' ', normalize-space(@class), ' '), ' dsb-kustom ') and .//*[normalize-space(.)='Sedekah Saya']]",
        );
        $widgetRelawan = $xpathRingkasan->query(
            "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-wi-widget ') and contains(concat(' ', normalize-space(@class), ' '), ' dsb-kustom ') and .//*[contains(normalize-space(.), 'Buka halaman Relawan')]]",
        );

        $this->assertSame(
            1,
            $widgetSedekah->length,
            'Widget sedekah-saya harus merender kelas pembungkus dsb-kustom pada elemen akar widget.',
        );
        $this->assertSame(
            1,
            $widgetRelawan->length,
            'Widget relawan-saya harus merender kelas pembungkus dsb-kustom pada elemen akar widget.',
        );

        $htmlTransaksi = $this->actingAs($pengurus)
            ->get(TransaksiResource::getUrl('index'))
            ->assertOk()
            ->getContent();

        $this->assertIsString($htmlTransaksi);

        $xpathTransaksi = $this->xpathDariHtml($htmlTransaksi);
        $this->assertSame(
            0,
            $xpathTransaksi->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-kustom ')]")->length,
            'Halaman bawaan Filament (Transaksi) tidak boleh memakai kelas pembungkus dsb-kustom.',
        );
    }

    public function test_tema_memetakan_skala_neutral_di_theme_dan_putih_kustom_di_dsb_kustom(): void
    {
        $tanpaKomentar = $this->cssTemaTanpaKomentar();
        $token = $this->ekstrakTokenRoot($tanpaKomentar);

        $this->assertStringNotContainsString('--lantai', $tanpaKomentar);
        $this->assertDoesNotMatchRegularExpression(
            '/--color-white\s*:/i',
            $tanpaKomentar,
            'theme.css tidak boleh menimpa --color-white secara global agar utilitas dark:*/white bawaan Filament tetap #fff.',
        );
        $this->assertDoesNotMatchRegularExpression(
            '/\.dark\\\\:text-white\b/i',
            $tanpaKomentar,
            'theme.css tidak boleh menimpa utilitas .dark:text-white.',
        );

        $this->assertSame(
            1,
            preg_match('/@theme(?:\s+inline)?\s*\{([^}]*)\}/s', $tanpaKomentar, $cocokTheme),
            'theme.css harus memiliki blok @theme untuk memetakan skala --color-neutral-*.',
        );

        preg_match_all('/(--color-[a-z0-9-]+)\s*:\s*([^;]+);/i', $cocokTheme[1], $pasanganTheme, PREG_SET_ORDER);
        $petaTheme = [];
        foreach ($pasanganTheme as $entri) {
            $petaTheme[$entri[1]] = trim($entri[2]);
        }

        $this->assertArrayNotHasKey('--color-white', $petaTheme, 'Blok @theme tidak boleh memetakan --color-white.');

        $netralDiharapkan = [
            '--color-neutral-50' => 'light-dark(#ece8e1, #14151c)',
            '--color-neutral-100' => 'light-dark(#dcd6cc, #1d1f28)',
            '--color-neutral-200' => 'light-dark(#c9c2b6, #30333f)',
            '--color-neutral-300' => 'light-dark(#b5ad9f, #454857)',
            '--color-neutral-400' => 'light-dark(#8f897f, #6c6e7a)',
            '--color-neutral-500' => 'light-dark(#6b675f, #8d8e99)',
            '--color-neutral-600' => 'light-dark(#5a5650, #a8a8b4)',
            '--color-neutral-700' => 'light-dark(#44423d, #c9c5bd)',
            '--color-neutral-800' => 'light-dark(#2f3036, #ddd8cf)',
            '--color-neutral-900' => 'light-dark(#23252b, #ece6dc)',
            '--color-neutral-950' => 'light-dark(#16171b, #f7f3ec)',
        ];

        foreach ($netralDiharapkan as $namaWarna => $nilaiLightDark) {
            $this->assertArrayHasKey($namaWarna, $petaTheme, "Blok @theme harus memetakan {$namaWarna}.");

            $nilaiMentah = $petaTheme[$namaWarna];
            $nilaiTerurai = $nilaiMentah;
            if (preg_match('/^var\(\s*(--dsb-[a-z0-9-]+)\s*\)$/i', $nilaiMentah, $cocokToken) === 1) {
                $this->assertArrayHasKey($cocokToken[1], $token, "Token {$cocokToken[1]} untuk {$namaWarna} harus ada di :root.");
                $nilaiTerurai = $token[$cocokToken[1]];
            }

            $this->assertStringStartsWith(
                'light-dark(',
                $nilaiTerurai,
                "Pemetaan {$namaWarna} harus menghasilkan nilai light-dark(.",
            );
            $this->assertSame(
                $nilaiLightDark,
                $nilaiTerurai,
                "Nilai {$namaWarna} harus sama dengan palet situs (kecuali neutral-50 tanpa --lantai).",
            );
        }

        $this->assertSame(
            1,
            preg_match('/(?:^|\})\s*\.dsb-kustom\s+\.bg-white\s*\{([^}]*)\}/s', $tanpaKomentar, $cocokBgWhite),
            'theme.css harus memiliki aturan .dsb-kustom .bg-white.',
        );
        $this->assertSame(
            1,
            preg_match('/(?<![-\w])background-color\s*:\s*var\(\s*(--dsb-[a-z0-9-]+)\s*\)/i', $cocokBgWhite[1], $tokenBgWhite),
            '.dsb-kustom .bg-white harus menetapkan background-color lewat token var(--dsb-*).',
        );
        $this->assertSame('light-dark(#f4f1ea, #1d1f28)', $token[$tokenBgWhite[1]] ?? null);

        $this->assertSame(
            1,
            preg_match('/(?:^|\})\s*\.dsb-kustom\s+\.text-white\s*\{([^}]*)\}/s', $tanpaKomentar, $cocokTextWhite),
            'theme.css harus memiliki aturan .dsb-kustom .text-white.',
        );
        $this->assertSame(
            1,
            preg_match('/(?<![-\w])color\s*:\s*var\(\s*(--dsb-[a-z0-9-]+)\s*\)/i', $cocokTextWhite[1], $tokenTextWhite),
            '.dsb-kustom .text-white harus menetapkan color lewat token var(--dsb-*).',
        );
        $this->assertSame('light-dark(#f4f1ea, #1d1f28)', $token[$tokenTextWhite[1]] ?? null);

        $this->assertSame(
            1,
            preg_match('/@media\s*\(\s*hover\s*:\s*hover\s*\)\s*\{[^}]*\.dsb-kustom\s+\.bg-white\.hover\\\\:bg-neutral-100:hover\s*\{([^}]*)\}/s', $tanpaKomentar, $cocokHoverWhite),
            'Tombol bg-white hover:bg-neutral-100 di dalam .dsb-kustom harus mempertahankan warna hover di dalam @media (hover: hover).',
        );
        $this->assertSame(
            1,
            preg_match('/(?<![-\w])background-color\s*:\s*var\(\s*(--dsb-[a-z0-9-]+)\s*\)/i', $cocokHoverWhite[1], $tokenHoverWhite),
        );
        $this->assertSame('light-dark(#dcd6cc, #1d1f28)', $token[$tokenHoverWhite[1]] ?? null);

        $this->assertDoesNotMatchRegularExpression(
            '/(?:^|\})\s*\.(?:bg|text)-white\b/s',
            $tanpaKomentar,
            'Utilitas .bg-white/.text-white tidak boleh ditimpa di luar .dsb-kustom.',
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

<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Filament\Resources\Kampanye\Pages\CreateKampanye;
use App\Filament\Resources\KonfirmasiDonasi\Pages\ListKonfirmasiDonasi;
use App\Filament\Resources\RekapQris\Pages\ListRekapQris;
use App\Filament\Resources\Transaksi\Pages\ListTransaksi;
use App\Models\Dana;
use App\Models\KanalDonasi;
use App\Models\Kampanye;
use App\Models\Kategori;
use App\Models\KonfirmasiDonasi;
use App\Models\RekapQris;
use App\Models\Rekening;
use App\Models\Relawan;
use App\Models\Setting;
use App\Models\SumbanganRelawan;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class IsianRupiahPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private Dana $operasional;

    private Dana $pembangunan;

    private Rekening $kasTunai;

    private Rekening $bsi;

    private Kategori $kategoriPemasukan;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-30 10:00:00');

        $this->bendahara = User::factory()->withRoles(Role::Bendahara)->create(['name' => 'Bendahara Uji']);
        $this->operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $this->pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $this->kasTunai = Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
        $this->bsi = Rekening::create([
            'nama' => 'BSI Uji',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7001112223',
            'atas_nama' => 'Masjid Bukit Palma',
            'aktif' => true,
        ]);
        $this->kategoriPemasukan = $this->kategori('Infaq Transfer');

        Setting::put('qris.rekening_id', $this->bsi->id);
        Setting::put('qris.kategori_id', $this->kategori('Pemasukan Umum', JenisKategori::Pemasukan)->id);
        Setting::put('qris.dana_rekap_id', $this->operasional->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_semua_isian_uang_memakai_mask_dan_strip_titik(): void
    {
        Setting::put('relawan.aktif', true);

        Livewire::actingAs($this->bendahara)
            ->test(ListTransaksi::class)
            ->mountAction('catat')
            ->assertFormFieldExists('nominal', fn (TextInput $field): bool => $this->assertIsianRupiah($field));

        Livewire::actingAs($this->bendahara)
            ->test(CreateKampanye::class)
            ->assertFormFieldExists('target', fn (TextInput $field): bool => $this->assertIsianRupiah($field))
            ->assertFormFieldExists('terkumpul_awal', fn (TextInput $field): bool => $this->assertIsianRupiah($field));

        $undoRepeaterFake = Repeater::fake();

        try {
            Livewire::actingAs($this->bendahara)
                ->test(ListRekapQris::class)
                ->mountAction('rekap')
                ->fillForm([
                    'baris_relawan' => [
                        ['nominal' => 100_003],
                    ],
                ])
                ->assertFormFieldExists('total_aplikasi', fn (TextInput $field): bool => $this->assertIsianRupiah($field))
                ->assertFormFieldExists('baris_relawan.0.nominal', fn (TextInput $field): bool => $this->assertIsianRupiah($field));
        } finally {
            $undoRepeaterFake();
        }

        $kanal = KanalDonasi::create([
            'nama' => 'Infaq Pembangunan Uji',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'urutan' => 1,
            'aktif' => true,
        ]);
        $jamaah = User::factory()->create(['name' => 'Jamaah Uji']);
        $konfirmasi = KonfirmasiDonasi::create([
            'user_id' => $jamaah->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 50_000,
            'tanggal_transfer' => '2026-11-29',
            'bukti' => 'bukti-donasi/uji.jpg',
        ]);

        Livewire::actingAs($this->bendahara)
            ->test(ListKonfirmasiDonasi::class)
            ->mountAction(TestAction::make('terima')->table($konfirmasi))
            ->assertFormFieldExists('nominal', fn (TextInput $field): bool => $this->assertIsianRupiah($field));
    }

    public function test_transaksi_menerima_format_ribuan_terbilang_dan_mbanking(): void
    {
        Livewire::actingAs($this->bendahara)
            ->test(ListTransaksi::class)
            ->mountAction('catat')
            ->fillForm([
                'tanggal' => '2026-11-30',
                'kategori_id' => $this->kategoriPemasukan->id,
                'dana_id' => $this->operasional->id,
                'rekening_id' => $this->kasTunai->id,
                'nominal' => '5.000.000',
            ])
            ->assertMountedActionModalSee('lima juta rupiah')
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified();

        $transaksiPertama = Transaksi::query()->latest('id')->firstOrFail();
        $this->assertSame(5_000_000, $transaksiPertama->nominal);

        Livewire::actingAs($this->bendahara)
            ->test(ListTransaksi::class)
            ->mountAction('catat')
            ->fillForm([
                'tanggal' => '2026-11-30',
                'kategori_id' => $this->kategoriPemasukan->id,
                'dana_id' => $this->operasional->id,
                'rekening_id' => $this->kasTunai->id,
                'nominal' => 'Rp50.000,00',
            ])
            ->assertMountedActionModalSee('lima puluh ribu rupiah')
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified();

        $transaksiKedua = Transaksi::query()->latest('id')->firstOrFail();
        $this->assertSame(50_000, $transaksiKedua->nominal);

        foreach (['50.00.000', '50.000,50', '0', 'abc'] as $tidakValid) {
            Livewire::actingAs($this->bendahara)
                ->test(ListTransaksi::class)
                ->callAction('catat', data: [
                    'tanggal' => '2026-11-30',
                    'kategori_id' => $this->kategoriPemasukan->id,
                    'dana_id' => $this->operasional->id,
                    'rekening_id' => $this->kasTunai->id,
                    'nominal' => $tidakValid,
                ])
                ->assertHasFormErrors(['nominal']);
        }
    }

    public function test_kampanye_menampilkan_terbilang_bantuan_dan_simpan_format_ribuan(): void
    {
        Livewire::actingAs($this->bendahara)
            ->test(CreateKampanye::class)
            ->fillForm([
                'judul' => 'Renovasi Atap Uji',
                'dana_id' => $this->pembangunan->id,
                'target' => '15.000.000',
                'terkumpul_awal' => '2.500.000',
                'mulai' => '2026-11-30',
            ])
            ->assertSee('lima belas juta rupiah')
            ->assertSee('dua juta lima ratus ribu rupiah')
            ->assertSee('Uang kampanye ini yang sudah masuk sebelum pencatatan di website.')
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $kampanye = Kampanye::query()->where('judul', 'Renovasi Atap Uji')->firstOrFail();
        $this->assertSame(15_000_000, $kampanye->target);
        $this->assertSame(2_500_000, $kampanye->terkumpul_awal);
    }

    public function test_rekap_qris_dan_konfirmasi_donasi_menerima_format_ribuan_dan_mbanking(): void
    {
        Setting::put('relawan.aktif', true);

        $userRelawan = User::factory()->create(['name' => 'Relawan Tiga Contoh']);
        $relawan3 = Relawan::create([
            'nomor' => 3,
            'user_id' => $userRelawan->id,
            'aktif' => true,
        ]);

        $undoRepeaterFake = Repeater::fake();

        try {
            Livewire::actingAs($this->bendahara)
                ->test(ListRekapQris::class)
                ->mountAction('rekap')
                ->fillForm([
                    'mulai' => '2026-11-20',
                    'sampai' => '2026-11-29',
                    'total_aplikasi' => '5.000.000',
                    'dana_id' => $this->operasional->id,
                    'baris_relawan' => [
                        ['nominal' => '100.003'],
                    ],
                ])
                ->assertMountedActionModalSee('lima juta rupiah')
                ->assertMountedActionModalSee('seratus ribu tiga rupiah')
                ->assertSchemaStateSet([
                    'baris_relawan' => [
                        [
                            'nominal' => 100_003,
                            'relawan_id' => $relawan3->id,
                        ],
                    ],
                ])
                ->assertMountedActionModalSee('Rp4.899.997')
                ->callMountedAction()
                ->assertHasNoFormErrors()
                ->assertNotified();
        } finally {
            $undoRepeaterFake();
        }

        $rekap = RekapQris::query()->firstOrFail();
        $this->assertSame(5_000_000, $rekap->total_aplikasi);
        $this->assertSame(4_899_997, $rekap->sisa);

        $sumbangan = SumbanganRelawan::query()->firstOrFail();
        $this->assertSame(100_003, $sumbangan->nominal);
        $this->assertSame($relawan3->id, $sumbangan->relawan_id);

        $kanal = KanalDonasi::create([
            'nama' => 'Infaq Pembangunan Uji',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'urutan' => 1,
            'aktif' => true,
        ]);
        $jamaah = User::factory()->create(['name' => 'Jamaah Uji']);
        $konfirmasi = KonfirmasiDonasi::create([
            'user_id' => $jamaah->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 50_000,
            'tanggal_transfer' => '2026-11-29',
            'bukti' => 'bukti-donasi/uji.jpg',
        ]);

        Livewire::actingAs($this->bendahara)
            ->test(ListKonfirmasiDonasi::class)
            ->mountAction(TestAction::make('terima')->table($konfirmasi))
            ->assertMountedActionModalSee('lima puluh ribu rupiah')
            ->fillForm([
                'tanggal' => '2026-11-29',
                'nominal' => 'Rp75.000,00',
                'kategori_id' => $this->kategoriPemasukan->id,
            ])
            ->assertMountedActionModalSee('tujuh puluh lima ribu rupiah')
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified();

        $transaksi = Transaksi::query()->findOrFail($konfirmasi->fresh()->transaksi_id);
        $this->assertSame(75_000, $transaksi->nominal);
    }

    private function assertIsianRupiah(TextInput $field): bool
    {
        $this->assertNotNull($field->getMask());
        $this->assertContains('.', $field->getStripCharacters());
        $this->assertSame('Rp', $field->getPrefixLabel());
        $this->assertTrue($field->isNumeric());
        $this->assertTrue($field->isInteger());

        return true;
    }
}

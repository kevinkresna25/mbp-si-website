<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Filament\Pages\Dasbor\Relawan;
use App\Filament\Pages\Dasbor\Sedekah;
use App\Filament\Pages\Dasbor\TransferManual;
use App\Models\Dana;
use App\Models\KanalDonasi;
use App\Models\Kategori;
use App\Models\KonfirmasiDonasi;
use App\Models\Rekening;
use App\Models\SedekahQris;
use App\Models\Setting;
use App\Models\User;
use App\Support\Relawan\RelawanLayanan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class IsianRupiahTest extends TestCase
{
    use RefreshDatabase;

    private User $jamaah;

    private Dana $operasional;

    private Dana $pembangunan;

    private Rekening $rekening;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-30 10:00:00');

        $this->jamaah = User::factory()->create(['name' => 'Jamaah Uji Contoh']);
        $this->operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $this->pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $this->rekening = Rekening::create([
            'nama' => 'BSI Uji',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7001112223',
            'atas_nama' => 'Masjid Bukit Palma',
            'aktif' => true,
        ]);

        $kategori = Kategori::query()
            ->where('nama', 'Pemasukan Umum')
            ->where('jenis', JenisKategori::Pemasukan)
            ->firstOrFail();

        Setting::put('qris.rekening_id', $this->rekening->id);
        Setting::put('qris.kategori_id', $kategori->id);
        Setting::put('relawan.aktif', true);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_sedekah_menampilkan_mask_terbilang_dan_terima_format_mbanking(): void
    {
        $halaman = $this->actingAs($this->jamaah)
            ->get(Sedekah::getUrl())
            ->assertOk();

        $this->assertInputBermask($halaman->getContent(), 'nominal');

        $komponen = Livewire::actingAs($this->jamaah)
            ->test(Sedekah::class)
            ->set('nominal', '5.000.000')
            ->assertSee('lima juta rupiah');

        $this->assertMatchesRegularExpression(
            '/<p\b[^>]*aria-live="polite"[^>]*>\s*lima juta rupiah\s*<\/p>/s',
            $komponen->html(),
        );

        $komponenTidakTerbaca = Livewire::actingAs($this->jamaah)
            ->test(Sedekah::class)
            ->set('nominal', 'abc');

        $this->assertMatchesRegularExpression(
            '/<p\b[^>]*aria-live="polite"[^>]*>\s*<\/p>/s',
            $komponenTidakTerbaca->html(),
        );

        Livewire::actingAs($this->jamaah)
            ->test(Sedekah::class)
            ->set('dana_id', (string) $this->operasional->id)
            ->set('nominal', 'Rp50.000,00')
            ->call('buatQris')
            ->assertHasNoErrors();

        $sedekah = SedekahQris::query()->latest('id')->firstOrFail();
        $this->assertSame(50_000, $sedekah->nominal);
    }

    public function test_transfer_manual_menampilkan_mask_terbilang_dan_simpan_format_mbanking(): void
    {
        Storage::fake('local');

        $kanal = KanalDonasi::create([
            'nama' => 'Infaq Pembangunan',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->rekening->id,
            'urutan' => 1,
            'aktif' => true,
        ]);

        $halaman = $this->actingAs($this->jamaah)
            ->get(TransferManual::getUrl())
            ->assertOk();

        $this->assertInputBermask($halaman->getContent(), 'nominal');

        Livewire::actingAs($this->jamaah)
            ->test(TransferManual::class)
            ->set('nominal', '5.000.000')
            ->assertSee('lima juta rupiah');

        Livewire::actingAs($this->jamaah)
            ->test(TransferManual::class)
            ->set('kanal_donasi_id', (string) $kanal->id)
            ->set('nominal', 'Rp50.000,00')
            ->set('tanggal_transfer', '2026-11-30')
            ->set('bukti', UploadedFile::fake()->image('struk.jpg'))
            ->call('simpan')
            ->assertHasNoErrors();

        $konfirmasi = KonfirmasiDonasi::query()->latest('id')->firstOrFail();
        $this->assertSame(50_000, $konfirmasi->nominal);
    }

    public function test_relawan_pencairan_dan_klaim_menampilkan_mask_dan_terbilang(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create(['name' => 'Bendahara Contoh']);
        $layanan = app(RelawanLayanan::class);
        $relawan = $layanan->simpanDraf([
            ['user_id' => $this->jamaah->id, 'nomor' => 1],
        ], $bendahara)->firstOrFail();
        $layanan->verifikasi([$relawan->id], $bendahara);

        $halaman = $this->actingAs($this->jamaah)
            ->get(Relawan::getUrl())
            ->assertOk();

        $konten = $halaman->getContent();
        $this->assertInputBermask($konten, 'nominal_pencairan');
        $this->assertInputBermask($konten, 'nominal_klaim');

        Livewire::actingAs($this->jamaah)
            ->test(Relawan::class)
            ->set('nominal_pencairan', '150.000')
            ->set('nominal_klaim', '2.500.000')
            ->assertSee('seratus lima puluh ribu rupiah')
            ->assertSee('dua juta lima ratus ribu rupiah');
    }

    private function assertInputBermask(string $html, string $id): void
    {
        $polaId = preg_quote($id, '/');

        $this->assertMatchesRegularExpression(
            '/<input\b(?=[^>]*id="'.$polaId.'")(?=[^>]*inputmode="numeric")(?=[^>]*x-mask:dynamic="\$money\(\$input, \',\', \'\.\', 0\)")(?=[^>]*wire:model\.live\.debounce\.400ms="'.$polaId.'")[^>]*>/',
            $html,
        );
    }
}

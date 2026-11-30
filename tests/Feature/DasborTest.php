<?php

namespace Tests\Feature;

use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Filament\Resources\Jamaah\JamaahResource;
use App\Filament\Resources\Kabar\KabarResource;
use App\Filament\Resources\Kegiatan\KegiatanResource;
use App\Filament\Resources\KonfirmasiDonasi\KonfirmasiDonasiResource;
use App\Filament\Resources\PesanKontak\PesanKontakResource;
use App\Filament\Resources\Transaksi\Pages\ListTransaksi;
use App\Filament\Resources\Transaksi\TransaksiResource;
use App\Filament\Widgets\Pintasan;
use App\Filament\Widgets\TugasBendahara;
use App\Filament\Widgets\WilayahJamaah;
use App\Models\Dana;
use App\Models\KanalDonasi;
use App\Models\KonfirmasiDonasi;
use App\Models\Rekening;
use App\Models\User;
use App\Support\Donasi;
use App\Support\Keuangan;
use Carbon\Carbon;
use Filament\Widgets\AccountWidget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DasborTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-26 09:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_bendahara_melihat_tugas(): void
    {
        Storage::fake('local');

        $bendahara = User::factory()->withRoles(Role::Bendahara)->create([
            'name' => 'Bendahara Contoh',
        ]);
        $jamaah = User::factory()->create([
            'name' => 'Donatur Contoh',
        ]);

        $operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        Dana::create([
            'nama' => 'Dana Nonaktif Contoh',
            'aktif' => false,
        ]);

        $kasTunai = Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
        $bank = Rekening::create([
            'nama' => 'Bank Contoh',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7001234567',
            'atas_nama' => 'Masjid Contoh',
            'aktif' => true,
        ]);

        $keuangan = app(Keuangan::class);
        $keuangan->saldoAwal($operasional->id, $kasTunai->id, 1_500_000, '2026-11-26', $bendahara);
        $keuangan->saldoAwal($pembangunan->id, $bank->id, 250_000, '2026-11-26', $bendahara);

        $kanal = KanalDonasi::create([
            'nama' => 'Infaq Pembangunan',
            'dana_id' => $pembangunan->id,
            'rekening_id' => $bank->id,
            'aktif' => true,
        ]);

        $this->buatKonfirmasi($jamaah, $kanal, nominal: 100_000);
        $this->buatKonfirmasi($jamaah, $kanal, nominal: 200_000);
        $ditolak = $this->buatKonfirmasi($jamaah, $kanal, nominal: 50_000);
        app(Donasi::class)->tolak($ditolak, 'Bukti kurang jelas', $bendahara);

        $this->actingAs($bendahara);
        $this->assertTrue(TugasBendahara::canView());
        $this->assertGreaterThan(AccountWidget::getSort(), TugasBendahara::getSort());

        $widget = Livewire::actingAs($bendahara)
            ->test(TugasBendahara::class)
            ->assertOk()
            ->assertSeeInOrder([
                'Konfirmasi Donasi menunggu',
                '2',
            ])
            ->assertSeeInOrder([
                'Saldo Operasional',
                'Rp1.500.000',
            ])
            ->assertSeeInOrder([
                'Saldo Pembangunan',
                'Rp250.000',
            ])
            ->assertSeeInOrder([
                'Saldo Zakat Fitrah',
                'Rp0',
            ])
            ->assertSeeInOrder([
                'Saldo Zakat Mal',
                'Rp0',
            ])
            ->assertDontSee('Saldo Dana Nonaktif Contoh')
            ->assertDontSee('wire:poll', false);

        $tautanKonfirmasi = $this->ekstrakTautanDenganTeks(
            $widget->html(),
            'Konfirmasi Donasi menunggu',
        );

        $this->assertSame(KonfirmasiDonasiResource::getUrl('index'), $tautanKonfirmasi);

        $this->actingAs($bendahara)
            ->get($tautanKonfirmasi)
            ->assertOk();

        $this->actingAs($bendahara)
            ->get('/dashboard')
            ->assertOk()
            ->assertSeeLivewire(TugasBendahara::class)
            ->assertSeeInOrder([
                $bendahara->name,
                'Konfirmasi Donasi menunggu',
                'Saldo Operasional',
            ]);
    }

    public function test_tanpa_peran_bendahara_tidak_melihat_tugas(): void
    {
        $peranLain = [
            Role::Admin,
            Role::Pimpinan,
            Role::StafKeuangan,
            Role::PanitiaZakat,
            Role::Sekretariat,
            Role::Publikasi,
            Role::DataJamaah,
            Role::Inventaris,
        ];

        foreach ($peranLain as $role) {
            $pengurus = User::factory()->withRoles($role)->create();
            $this->actingAs($pengurus);
            $this->assertFalse(TugasBendahara::canView());
        }

        $jamaah = User::factory()->create();
        $this->actingAs($jamaah);
        $this->assertFalse(TugasBendahara::canView());

        foreach ([Role::Admin, Role::StafKeuangan, Role::Pimpinan] as $rolePanel) {
            $pengurus = User::factory()->withRoles($rolePanel)->create();
            $this->actingAs($pengurus)
                ->get('/dashboard')
                ->assertOk()
                ->assertDontSeeLivewire(TugasBendahara::class)
                ->assertDontSee('Konfirmasi Donasi menunggu');
        }
    }

    public function test_pintasan_sesuai_peran(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $stafKeuangan = User::factory()->withRoles(Role::StafKeuangan)->create();
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();
        $publikasi = User::factory()->withRoles(Role::Publikasi)->create();
        $dataJamaah = User::factory()->withRoles(Role::DataJamaah)->create();
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $panitiaZakat = User::factory()->withRoles(Role::PanitiaZakat)->create();
        $inventaris = User::factory()->withRoles(Role::Inventaris)->create();
        $jamaah = User::factory()->create();

        $urlCatat = TransaksiResource::getUrl('index', ['action' => 'catat']);
        $urlKonfirmasi = KonfirmasiDonasiResource::getUrl('index');
        $urlKegiatan = KegiatanResource::getUrl('create');
        $urlKabar = KabarResource::getUrl('create');
        $urlPesanKontak = PesanKontakResource::getUrl('index');
        $urlJamaah = JamaahResource::getUrl('index');

        $this->actingAs($bendahara);
        $this->assertTrue(Pintasan::canView());
        $widgetBendahara = Livewire::actingAs($bendahara)
            ->test(Pintasan::class)
            ->assertOk()
            ->assertSee('Catat Transaksi')
            ->assertSee('Periksa Konfirmasi Donasi')
            ->assertDontSee('Tambah Kegiatan')
            ->assertDontSee('Tulis Kabar')
            ->assertDontSee('Baca Pesan Kontak')
            ->assertDontSee('Data Jamaah');

        $htmlBendahara = $widgetBendahara->html();
        $this->assertSame($urlCatat, $this->ekstrakTautanDenganTeks($htmlBendahara, 'Catat Transaksi'));
        $this->assertSame($urlKonfirmasi, $this->ekstrakTautanDenganTeks($htmlBendahara, 'Periksa Konfirmasi Donasi'));
        $this->assertStringContainsString('fi-ac', $htmlBendahara);
        $this->assertStringContainsString('fi-btn', $htmlBendahara);

        $this->actingAs($bendahara)
            ->get($urlCatat)
            ->assertOk()
            ->assertSee('wire:init="mountDefaultActions"', false);

        Livewire::actingAs($bendahara)
            ->withQueryParams(['action' => 'catat'])
            ->test(ListTransaksi::class)
            ->call('mountDefaultActions')
            ->assertSet('mountedActions.0.name', 'catat')
            ->assertSet('mountedActions.0.context.mountedFromUrl', true)
            ->assertMountedActionModalSee('Uang masuk atau keluar sehari-hari, misalnya infaq Jumat atau bayar listrik.');

        $this->actingAs($stafKeuangan);
        $this->assertTrue(Pintasan::canView());
        Livewire::actingAs($stafKeuangan)
            ->test(Pintasan::class)
            ->assertOk()
            ->assertSee('Catat Transaksi')
            ->assertDontSee('Periksa Konfirmasi Donasi')
            ->assertDontSee('Tambah Kegiatan')
            ->assertDontSee('Tulis Kabar')
            ->assertDontSee('Baca Pesan Kontak')
            ->assertDontSee('Data Jamaah');

        $this->actingAs($sekretariat);
        $this->assertTrue(Pintasan::canView());
        $widgetSekretariat = Livewire::actingAs($sekretariat)
            ->test(Pintasan::class)
            ->assertOk()
            ->assertSee('Tambah Kegiatan')
            ->assertSee('Tulis Kabar')
            ->assertSee('Baca Pesan Kontak')
            ->assertDontSee('Catat Transaksi')
            ->assertDontSee('Periksa Konfirmasi Donasi')
            ->assertDontSee('Data Jamaah');

        $htmlSekretariat = $widgetSekretariat->html();
        $this->assertSame($urlKegiatan, $this->ekstrakTautanDenganTeks($htmlSekretariat, 'Tambah Kegiatan'));
        $this->assertSame($urlKabar, $this->ekstrakTautanDenganTeks($htmlSekretariat, 'Tulis Kabar'));
        $this->assertSame($urlPesanKontak, $this->ekstrakTautanDenganTeks($htmlSekretariat, 'Baca Pesan Kontak'));

        $this->actingAs($publikasi);
        $this->assertTrue(Pintasan::canView());
        Livewire::actingAs($publikasi)
            ->test(Pintasan::class)
            ->assertOk()
            ->assertSee('Tambah Kegiatan')
            ->assertSee('Tulis Kabar')
            ->assertDontSee('Baca Pesan Kontak')
            ->assertDontSee('Catat Transaksi');

        $this->actingAs($dataJamaah);
        $this->assertTrue(Pintasan::canView());
        $widgetDataJamaah = Livewire::actingAs($dataJamaah)
            ->test(Pintasan::class)
            ->assertOk()
            ->assertSee('Data Jamaah')
            ->assertDontSee('Catat Transaksi')
            ->assertDontSee('Tambah Kegiatan');
        $this->assertSame($urlJamaah, $this->ekstrakTautanDenganTeks($widgetDataJamaah->html(), 'Data Jamaah'));

        $this->actingAs($dataJamaah)
            ->get('/dashboard')
            ->assertOk()
            ->assertSeeLivewire(Pintasan::class)
            ->assertSeeLivewire(WilayahJamaah::class);

        $this->actingAs($pimpinan);
        $this->assertTrue(Pintasan::canView());
        Livewire::actingAs($pimpinan)
            ->test(Pintasan::class)
            ->assertOk()
            ->assertSee('Baca Pesan Kontak')
            ->assertSee('Data Jamaah')
            ->assertDontSee('Catat Transaksi')
            ->assertDontSee('Periksa Konfirmasi Donasi')
            ->assertDontSee('Tambah Kegiatan')
            ->assertDontSee('Tulis Kabar');

        foreach ([$admin, $panitiaZakat, $inventaris] as $tanpaPintasan) {
            $this->actingAs($tanpaPintasan);
            $this->assertFalse(Pintasan::canView());

            $this->actingAs($tanpaPintasan)
                ->get('/dashboard')
                ->assertOk()
                ->assertDontSeeLivewire(Pintasan::class);
        }

        $this->actingAs($jamaah);
        $this->assertFalse(Pintasan::canView());
    }

    private function buatKonfirmasi(User $user, KanalDonasi $kanal, int $nominal): KonfirmasiDonasi
    {
        $path = UploadedFile::fake()->image('bukti.jpg')->store('bukti-donasi', 'local');

        return app(Donasi::class)->kirim([
            'kanal_donasi_id' => $kanal->id,
            'nominal' => $nominal,
            'tanggal_transfer' => '2026-11-26',
            'bukti' => $path,
        ], $user);
    }

    private function ekstrakTautanDenganTeks(string $html, string $teks): ?string
    {
        preg_match_all('/<a\b[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>/s', $html, $cocok, PREG_SET_ORDER);

        foreach ($cocok as $item) {
            if (str_contains(strip_tags($item[2]), $teks)) {
                return html_entity_decode($item[1], ENT_QUOTES);
            }
        }

        return null;
    }
}

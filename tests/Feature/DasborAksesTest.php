<?php

namespace Tests\Feature;

use App\Filament\Pages\LaporanKeuangan;
use App\Filament\Pages\PengaturanJadwalSholat;
use App\Filament\Pages\PengaturanProfil;
use App\Filament\Pages\PengaturanQris;
use App\Filament\Pages\PengaturanRelawan;
use App\Filament\Pages\TutupBukuPage;
use App\Filament\Resources\Dana\DanaResource;
use App\Filament\Resources\Jamaah\JamaahResource;
use App\Filament\Resources\Kabar\KabarResource;
use App\Filament\Resources\Kampanye\KampanyeResource;
use App\Filament\Resources\KanalDonasi\KanalDonasiResource;
use App\Filament\Resources\Kategori\KategoriResource;
use App\Filament\Resources\Kegiatan\KegiatanResource;
use App\Filament\Resources\KlaimRelawan\KlaimRelawanResource;
use App\Filament\Resources\KonfirmasiDonasi\KonfirmasiDonasiResource;
use App\Filament\Resources\PengajuanPencairan\PengajuanPencairanResource;
use App\Filament\Resources\PesanKontak\PesanKontakResource;
use App\Filament\Resources\RekapQris\RekapQrisResource;
use App\Filament\Resources\Rekening\RekeningResource;
use App\Filament\Resources\Relawan\RelawanResource;
use App\Filament\Resources\SedekahQris\SedekahQrisResource;
use App\Filament\Resources\SumbanganRelawan\SumbanganRelawanResource;
use App\Filament\Resources\Transaksi\TransaksiResource;
use App\Filament\Resources\Unit\UnitResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Support\Facades\FilamentView;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DasborAksesTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/dashboard')
            ->assertRedirect(route('login'));
    }

    public function test_jamaah_biasa_bisa_membuka_ringkasan(): void
    {
        $jamaah = User::factory()->create();

        $this->assertTrue($jamaah->dataDiriLengkap());
        $this->assertFalse($jamaah->isPengurus());

        $response = $this->actingAs($jamaah)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Ringkasan');
        $response->assertSee('Kunjungi Situs');
        $response->assertSee('href="'.route('beranda').'"', false);
        $response->assertDontSeeText('Panel');
    }

    public function test_kunjungi_situs_bukan_navigasi_spa(): void
    {
        $jamaah = User::factory()->create();

        $response = $this->actingAs($jamaah)->get('/dashboard');

        $response->assertOk();
        $this->assertFalse(FilamentView::hasSpaMode(url('/')));
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(url('/'), '/').'")(?![^>]*wire:navigate)[^>]*>(?:(?!<\/a>).)*?Kunjungi Situs(?:(?!<\/a>).)*?<\/a>/s',
            $response->getContent(),
        );
    }

    public function test_jamaah_biasa_ditolak_di_setiap_menu_pengurus(): void
    {
        $jamaah = User::factory()->create();
        $panel = Filament::getPanel('panel');
        $resources = $panel->getResources();
        $pages = array_values(array_filter(
            $panel->getPages(),
            fn (string $page): bool => ! str_starts_with($page, 'App\\Filament\\Pages\\Dasbor\\'),
        ));

        $this->assertNotEmpty($resources);
        $this->assertNotEmpty($pages);

        foreach ($resources as $resource) {
            $this->actingAs($jamaah)
                ->get($resource::getUrl('index', panel: 'panel'))
                ->assertForbidden();
        }

        foreach ($pages as $page) {
            $this->actingAs($jamaah)
                ->get($page::getUrl(panel: 'panel'))
                ->assertForbidden();
        }

        $this->actingAs($jamaah)
            ->get(JamaahResource::getUrl('impor', panel: 'panel'))
            ->assertForbidden();
    }

    #[DataProvider('slugInggrisProvider')]
    public function test_slug_inggris(string $kelas, ?string $halaman, string $pathDiharapkan): void
    {
        $url = $halaman !== null
            ? $kelas::getUrl($halaman, panel: 'panel')
            : $kelas::getUrl(panel: 'panel');

        $this->assertSame($pathDiharapkan, parse_url($url, PHP_URL_PATH));
    }

    /**
     * @return array<string, array{class-string, ?string, string}>
     */
    public static function slugInggrisProvider(): array
    {
        return [
            'dana' => [DanaResource::class, 'index', '/dashboard/funds'],
            'jamaah' => [JamaahResource::class, 'index', '/dashboard/members'],
            'impor jamaah' => [JamaahResource::class, 'impor', '/dashboard/members/import'],
            'kabar' => [KabarResource::class, 'index', '/dashboard/news'],
            'kampanye' => [KampanyeResource::class, 'index', '/dashboard/campaigns'],
            'kanal donasi' => [KanalDonasiResource::class, 'index', '/dashboard/donation-channels'],
            'kategori' => [KategoriResource::class, 'index', '/dashboard/categories'],
            'kegiatan' => [KegiatanResource::class, 'index', '/dashboard/events'],
            'klaim relawan' => [KlaimRelawanResource::class, 'index', '/dashboard/volunteer-claims'],
            'konfirmasi donasi' => [KonfirmasiDonasiResource::class, 'index', '/dashboard/donation-confirmations'],
            'pengajuan pencairan' => [PengajuanPencairanResource::class, 'index', '/dashboard/payout-requests'],
            'pesan kontak' => [PesanKontakResource::class, 'index', '/dashboard/messages'],
            'rekap qris' => [RekapQrisResource::class, 'index', '/dashboard/qris-recaps'],
            'rekening' => [RekeningResource::class, 'index', '/dashboard/accounts'],
            'relawan' => [RelawanResource::class, 'index', '/dashboard/volunteers'],
            'sedekah qris' => [SedekahQrisResource::class, 'index', '/dashboard/qris-donations'],
            'sumbangan relawan' => [SumbanganRelawanResource::class, 'index', '/dashboard/volunteer-donations'],
            'transaksi' => [TransaksiResource::class, 'index', '/dashboard/transactions'],
            'unit' => [UnitResource::class, 'index', '/dashboard/organization-units'],
            'users' => [UserResource::class, 'index', '/dashboard/users'],
            'laporan keuangan' => [LaporanKeuangan::class, null, '/dashboard/finance-report'],
            'pengaturan jadwal sholat' => [PengaturanJadwalSholat::class, null, '/dashboard/settings/prayer-times'],
            'pengaturan profil' => [PengaturanProfil::class, null, '/dashboard/settings/mosque-profile'],
            'pengaturan qris' => [PengaturanQris::class, null, '/dashboard/settings/qris'],
            'pengaturan relawan' => [PengaturanRelawan::class, null, '/dashboard/settings/volunteers'],
            'tutup buku' => [TutupBukuPage::class, null, '/dashboard/closing'],
        ];
    }
}

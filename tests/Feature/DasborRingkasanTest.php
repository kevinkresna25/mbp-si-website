<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Enums\StatusSedekahQris;
use App\Filament\Pages\Dasbor\Relawan as RelawanPage;
use App\Filament\Pages\Dasbor\Ringkasan;
use App\Filament\Pages\Dasbor\Sedekah;
use App\Filament\Widgets\RelawanSaya;
use App\Filament\Widgets\SedekahSaya;
use App\Models\Dana;
use App\Models\Jamaah;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\SedekahQris;
use App\Models\Setting;
use App\Models\User;
use App\Support\Qris\DaftarDonatur;
use App\Support\Relawan\RelawanLayanan;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Filament\Widgets\AccountWidget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DasborRingkasanTest extends TestCase
{
    use RefreshDatabase;

    private Dana $operasional;

    private Rekening $rekening;

    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(CarbonImmutable::create(2026, 11, 30, 10, 0, 0, 'Asia/Jakarta'));

        $this->operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();

        $this->rekening = Rekening::create([
            'nama' => 'BSI QRIS Uji',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001112223',
            'aktif' => true,
        ]);

        $this->kategori = $this->kategori('Pemasukan Umum', JenisKategori::Pemasukan);

        Setting::put('qris.rekening_id', $this->rekening->id);
        Setting::put('qris.kategori_id', $this->kategori->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_sedekah_saya(): void
    {
        $kini = now('Asia/Jakarta')->toImmutable();
        $user = User::factory()->create(['name' => 'Jamaah Utama Contoh']);
        $peringkatSatu = User::factory()->create(['name' => 'Jamaah Rutin Pertama']);
        $peringkatTiga = User::factory()->create(['name' => 'Jamaah Rutin Ketiga']);
        $hambaSaja = User::factory()->create(['name' => 'Jamaah Hamba Saja']);

        // User utama: 4 sedekah lunas bulan ini total Rp350.000.
        $this->buatLunas($user, 100_000, CarbonImmutable::create(2026, 11, 2, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($user, 100_000, CarbonImmutable::create(2026, 11, 8, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($user, 100_000, CarbonImmutable::create(2026, 11, 15, 9, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($user, 50_000, CarbonImmutable::create(2026, 11, 25, 9, 0, 0, 'Asia/Jakarta'));

        // Bulan lalu & status menunggu tidak ikut dihitung bulan ini.
        $this->buatLunas($user, 500_000, CarbonImmutable::create(2026, 10, 31, 23, 0, 0, 'Asia/Jakarta'));
        SedekahQris::create([
            'referensi' => 'SQ-01MNG001',
            'user_id' => $user->id,
            'dana_id' => $this->operasional->id,
            'nominal' => 250_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Menunggu,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => $kini->addMinutes(15),
        ]);

        // Donatur lain untuk menentukan urutan Paling Rutin bulan ini (user = ke-2 dari 3).
        for ($i = 1; $i <= 5; $i++) {
            $this->buatLunas($peringkatSatu, 10_000, CarbonImmutable::create(2026, 11, $i, 8, 0, 0, 'Asia/Jakarta'));
        }
        $this->buatLunas($peringkatTiga, 10_000, CarbonImmutable::create(2026, 11, 10, 8, 0, 0, 'Asia/Jakarta'));
        $this->buatLunas($peringkatTiga, 10_000, CarbonImmutable::create(2026, 11, 11, 8, 0, 0, 'Asia/Jakarta'));

        // User yang hanya bersedekah sebagai Hamba Allah tetap melihat ringkasan pribadinya, tanpa urutan.
        $this->buatLunas($hambaSaja, 50_000, CarbonImmutable::create(2026, 11, 12, 8, 0, 0, 'Asia/Jakarta'), true);
        $this->buatLunas($hambaSaja, 50_000, CarbonImmutable::create(2026, 11, 13, 8, 0, 0, 'Asia/Jakarta'), true);

        $urutan = DaftarDonatur::urutanRutin($user, $kini);
        $this->assertSame(['urutan' => 2, 'dari' => 3], $urutan);
        $this->assertSame(1, SedekahSaya::getSort());

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk()
            ->assertSeeLivewire(SedekahSaya::class)
            ->assertSee('Bulan ini: 4 kali sedekah · Rp350.000')
            ->assertSee("Urutan Anda di Paling Rutin bulan ini: ke-{$urutan['urutan']} dari {$urutan['dari']}")
            ->assertSee('Sedekah Sekarang')
            ->assertSee('href="'.Sedekah::getUrl().'"', false);

        $this->assertMatchesRegularExpression(
            '/<a\b[^>]*href="'.preg_quote(Sedekah::getUrl(), '/').'"[^>]*>.*?Sedekah Sekarang.*?<\/a>/s',
            $response->getContent(),
        );

        $this->actingAs($hambaSaja)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Bulan ini: 2 kali sedekah · Rp100.000')
            ->assertDontSee('Urutan Anda di Paling Rutin bulan ini:');
    }

    public function test_belum_sedekah(): void
    {
        $user = User::factory()->create(['name' => 'Jamaah Baru Contoh']);

        // Bulan lalu dan status menunggu tidak dihitung bulan ini.
        $this->buatLunas($user, 100_000, CarbonImmutable::create(2026, 10, 15, 9, 0, 0, 'Asia/Jakarta'));
        SedekahQris::create([
            'referensi' => 'SQ-01MNG002',
            'user_id' => $user->id,
            'dana_id' => $this->operasional->id,
            'nominal' => 50_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Menunggu,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => now('Asia/Jakarta')->toImmutable()->addMinutes(15),
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk()
            ->assertSeeLivewire(SedekahSaya::class)
            ->assertSee('Anda belum bersedekah lewat website bulan ini.')
            ->assertDontSee('Bulan ini:')
            ->assertDontSee('Urutan Anda di Paling Rutin bulan ini:')
            ->assertSee('Sedekah Sekarang')
            ->assertSee('href="'.Sedekah::getUrl().'"', false);
    }

    public function test_kartu_relawan(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create(['name' => 'Bendahara Uji']);
        $relawanSatu = User::factory()->create(['name' => 'Relawan Satu Contoh']);
        $relawanDua = User::factory()->create(['name' => 'Relawan Dua Contoh']);
        $relawanTiga = User::factory()->create(['name' => 'Relawan Tiga Contoh']);
        $jamaahBiasa = User::factory()->create(['name' => 'Jamaah Biasa Contoh']);

        $layanan = app(RelawanLayanan::class);
        $draf = $layanan->simpanDraf([
            ['user_id' => $relawanSatu->id, 'nomor' => 1],
            ['user_id' => $relawanDua->id, 'nomor' => 2],
            ['user_id' => $relawanTiga->id, 'nomor' => 3],
        ], $bendahara);
        $layanan->verifikasi($draf->pluck('id')->all(), $bendahara);

        $this->assertSame(2, RelawanSaya::getSort());

        $this->actingAs($relawanTiga);
        $this->assertTrue(RelawanSaya::canView());

        $halamanRelawan = $this->actingAs($relawanTiga)->get('/dashboard');
        $halamanRelawan->assertOk()
            ->assertSeeLivewire(RelawanSaya::class)
            ->assertSee('Anda terdaftar sebagai Relawan 003.')
            ->assertSee('Buka halaman Relawan')
            ->assertSee('href="'.RelawanPage::getUrl().'"', false)
            ->assertSeeInOrder(['Sedekah Saya', 'Anda terdaftar sebagai Relawan 003.']);

        $this->assertMatchesRegularExpression(
            '/<a\b[^>]*href="'.preg_quote(RelawanPage::getUrl(), '/').'"[^>]*>.*?Buka halaman Relawan.*?<\/a>/s',
            $halamanRelawan->getContent(),
        );

        $this->actingAs($jamaahBiasa);
        $this->assertFalse(RelawanSaya::canView());

        $this->actingAs($jamaahBiasa)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSeeLivewire(RelawanSaya::class)
            ->assertDontSee('Anda terdaftar sebagai Relawan')
            ->assertDontSee('Buka halaman Relawan');
    }

    public function test_menu_publik_tamu_dan_login(): void
    {
        $tamu = $this->get('/');
        $tamu->assertOk()
            ->assertSee('Masuk')
            ->assertSee('href="'.route('login').'"', false)
            ->assertDontSee('Dasbor')
            ->assertDontSee('Keluar')
            ->assertDontSee('Akun Saya')
            ->assertDontSeeText('Panel');

        $this->assertMatchesRegularExpression(
            '/<div\b[^>]*id="lainnya"[^>]*>.*?<a\b(?=[^>]*href="'.preg_quote(route('donatur'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Donatur\s*<\/a>.*?<\/div>/s',
            $tamu->getContent(),
        );

        $user = User::factory()->tanpaDataDiri()->create(['name' => 'Akun Google Contoh']);
        Jamaah::factory()->create([
            'user_id' => $user->id,
            'nama' => 'zahra contoh',
            'email' => $user->email,
        ]);

        $login = $this->actingAs($user)->get('/');
        $login->assertOk()
            ->assertSee('Dasbor')
            ->assertSee('href="'.Ringkasan::getUrl().'"', false)
            ->assertSee('Keluar')
            ->assertSee('action="'.route('logout').'"', false)
            ->assertDontSee('href="'.route('login').'"', false)
            ->assertDontSee('Masuk')
            ->assertDontSee('Akun Saya')
            ->assertDontSee('Relawan')
            ->assertDontSeeText('Panel')
            ->assertDontSee('zahra contoh')
            ->assertDontSee('Akun Google Contoh');

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(Ringkasan::getUrl(), '/').'")(?![^>]*wire:navigate)[^>]*>\s*<span\b[^>]*aria-hidden="true"[^>]*>\s*Z\s*<\/span>\s*<span>\s*Dasbor\s*<\/span>\s*<\/a>/s',
            $login->getContent(),
        );

        // Pengurus yang juga Relawan tetap hanya melihat Dasbor dan Keluar di menu publik.
        $pengurusRelawan = User::factory()->withRoles(Role::Bendahara)->create(['name' => 'Pengurus Relawan Contoh']);
        $layananRelawan = app(RelawanLayanan::class);
        $nomorPengurus = $layananRelawan->saranNomor();
        $this->assertNotNull($nomorPengurus);
        $drafPengurus = $layananRelawan->simpanDraf([
            ['user_id' => $pengurusRelawan->id, 'nomor' => $nomorPengurus],
        ], $pengurusRelawan)->firstOrFail();
        $layananRelawan->verifikasi([$drafPengurus->id], $pengurusRelawan);

        $this->actingAs($pengurusRelawan)
            ->get('/')
            ->assertOk()
            ->assertSee('Dasbor')
            ->assertSee('Keluar')
            ->assertDontSee('Akun Saya')
            ->assertDontSee('Relawan')
            ->assertDontSeeText('Panel');
    }

    public function test_nama_dari_data_diri(): void
    {
        $user = User::factory()->tanpaDataDiri()->create([
            'name' => 'Nama Google',
        ]);
        Jamaah::factory()->create([
            'user_id' => $user->id,
            'nama' => 'Nama Lengkap Contoh',
            'email' => $user->email,
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSeeLivewire(AccountWidget::class)
            ->assertSee('Nama Lengkap Contoh')
            ->assertDontSee('Nama Google');
    }

    private function buatLunas(
        User $user,
        int $nominal,
        CarbonImmutable $lunasAt,
        bool $sembunyikanNama = false,
    ): SedekahQris {
        static $urutan = 0;
        $urutan++;

        return SedekahQris::create([
            'referensi' => sprintf('SQ-01RING%04d', $urutan),
            'user_id' => $user->id,
            'dana_id' => $this->operasional->id,
            'nominal' => $nominal,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Lunas,
            'sembunyikan_nama' => $sembunyikanNama,
            'kedaluwarsa_at' => $lunasAt->addMinutes(15),
            'lunas_at' => $lunasAt,
            'sumber_lunas' => 'simulasi',
        ]);
    }
}

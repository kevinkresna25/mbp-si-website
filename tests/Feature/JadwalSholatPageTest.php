<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Pages\PengaturanJadwalSholat;
use App\Models\Setting;
use App\Models\User;
use App\Support\JadwalSholat;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\TextInput;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class JadwalSholatPageTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_page_shows_today(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-23 08:00', 'Asia/Jakarta'));

        Setting::put('jadwal_sholat.koreksi', [
            'subuh' => 0,
            'terbit' => 0,
            'dzuhur' => 0,
            'ashar' => 0,
            'maghrib' => 0,
            'isya' => 0,
        ]);

        $response = $this->get('/prayer-times');

        $response->assertOk();
        $this->assertSame(url('/prayer-times'), route('jadwal-sholat'));
        $response->assertSee('<title>Jadwal Sholat — Masjid Bukit Palma</title>', false);

        foreach (['Imsak', 'Subuh', 'Terbit', 'Dzuhur', 'Ashar', 'Maghrib', 'Isya'] as $waktu) {
            $response->assertSee($waktu);
        }

        $content = $response->getContent();

        $this->assertTrue(
            str_contains($content, '11:16') || str_contains($content, '11:17'),
            'Jadwal dzuhur 2026-11-23 tanpa koreksi harus menampilkan 11:16 atau 11:17.',
        );
        $response->assertSee('<table', false);
        $response->assertSee('<caption', false);
        $response->assertSee('scope="col"', false);
        $response->assertSee('scope="row"', false);
        $this->assertSame(1, substr_count($content, 'aria-current="date"'));
        $this->assertMatchesRegularExpression(
            '/<tr\b[^>]*aria-current="date"[^>]*>.*?23\b.*?<\/tr>/s',
            $content,
        );
    }

    public function test_beranda_shows_today_summary(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-23 08:00', 'Asia/Jakarta'));

        Setting::put('jadwal_sholat.koreksi', [
            'subuh' => 0,
            'terbit' => 0,
            'dzuhur' => 0,
            'ashar' => 0,
            'maghrib' => 0,
            'isya' => 0,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Lima waktu sholat hari ini');
        $response->assertSee('Subuh');
        $response->assertSee('Zuhur');
        $response->assertSee('href="'.route('jadwal-sholat').'"', false);

        $content = $response->getContent();

        $this->assertTrue(
            str_contains($content, '11:16') || str_contains($content, '11:17'),
            'Ringkasan dzuhur di beranda untuk 2026-11-23 tanpa koreksi harus menampilkan 11:16 atau 11:17.',
        );
    }

    public function test_admin_can_save_koreksi(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-23 08:00', 'Asia/Jakarta'));

        $admin = User::factory()->withRoles(Role::Admin)->create();

        $this->actingAs($admin)
            ->get(PengaturanJadwalSholat::getUrl())
            ->assertOk()
            ->assertSee('Pengaturan Jadwal Sholat');

        Livewire::actingAs($admin)
            ->test(PengaturanJadwalSholat::class)
            ->assertOk()
            ->fillForm([
                'subuh' => 3,
                'terbit' => -1,
                'dzuhur' => 5,
                'ashar' => 4,
                'maghrib' => 2,
                'isya' => 1,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame([
            'subuh' => 3,
            'terbit' => -1,
            'dzuhur' => 5,
            'ashar' => 4,
            'maghrib' => 2,
            'isya' => 1,
        ], Setting::get('jadwal_sholat.koreksi'));

        $jadwal = JadwalSholat::hari(CarbonImmutable::parse('2026-11-23', 'Asia/Jakarta'));
        $this->assertContains($jadwal['dzuhur'], ['11:20', '11:21', '11:22']);

        $this->get('/prayer-times')
            ->assertOk()
            ->assertSee($jadwal['dzuhur']);
    }

    public function test_koreksi_out_of_range_rejected(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create();

        Livewire::actingAs($admin)
            ->test(PengaturanJadwalSholat::class)
            ->fillForm([
                'subuh' => 31,
                'terbit' => 0,
                'dzuhur' => 0,
                'ashar' => 0,
                'maghrib' => 0,
                'isya' => 0,
            ])
            ->call('save')
            ->assertHasFormErrors(['subuh' => 'max'])
            ->assertNotNotified();

        Livewire::actingAs($admin)
            ->test(PengaturanJadwalSholat::class)
            ->fillForm([
                'subuh' => 0,
                'terbit' => 0,
                'dzuhur' => -31,
                'ashar' => 0,
                'maghrib' => 0,
                'isya' => 0,
            ])
            ->call('save')
            ->assertHasFormErrors(['dzuhur' => 'min'])
            ->assertNotNotified();

        $this->assertNull(Setting::get('jadwal_sholat.koreksi'));
    }

    public function test_non_admin_cannot_open_setting_page(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();

        $this->actingAs($bendahara)
            ->get(PengaturanJadwalSholat::getUrl())
            ->assertForbidden();

        Livewire::actingAs($bendahara)
            ->test(PengaturanJadwalSholat::class)
            ->assertForbidden();
    }

    public function test_penjelasan_tanpa_istilah(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create();

        Livewire::actingAs($admin)
            ->test(PengaturanJadwalSholat::class)
            ->assertOk()
            ->assertDontSee('ihtiyat')
            ->assertSee('Tambah menit agar waktu yang tampil lebih lambat, atau tulis angka minus agar lebih awal. Batasnya -30 sampai 30 menit.')
            ->assertSee('Dibuat lebih awal agar batas akhir waktu Subuh aman.');
    }

    public function test_jadwal_hari_ini_tampil(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-23 08:00', 'Asia/Jakarta'));

        $admin = User::factory()->withRoles(Role::Admin)->create();
        $awal = JadwalSholat::hari(CarbonImmutable::now('Asia/Jakarta'));

        $komponen = Livewire::actingAs($admin)
            ->test(PengaturanJadwalSholat::class)
            ->assertOk()
            ->assertSee('Jadwal hari ini')
            ->assertSee("Subuh {$awal['subuh']}")
            ->assertSee("Imsak {$awal['imsak']} · Subuh {$awal['subuh']} · Terbit {$awal['terbit']} · Zuhur {$awal['dzuhur']} · Asar {$awal['ashar']} · Maghrib {$awal['maghrib']} · Isya {$awal['isya']}")
            ->assertFormFieldExists('dzuhur', fn (TextInput $field): bool => $field->getLabel() === 'Zuhur')
            ->assertFormFieldExists('ashar', fn (TextInput $field): bool => $field->getLabel() === 'Asar')
            ->assertDontSee('Dzuhur')
            ->assertDontSee('Ashar');

        $komponen
            ->fillForm([
                'subuh' => 10,
                'terbit' => JadwalSholat::DEFAULT_KOREKSI['terbit'],
                'dzuhur' => JadwalSholat::DEFAULT_KOREKSI['dzuhur'],
                'ashar' => JadwalSholat::DEFAULT_KOREKSI['ashar'],
                'maghrib' => JadwalSholat::DEFAULT_KOREKSI['maghrib'],
                'isya' => JadwalSholat::DEFAULT_KOREKSI['isya'],
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $sesudah = JadwalSholat::hari(CarbonImmutable::now('Asia/Jakarta'));
        $this->assertNotSame($awal['subuh'], $sesudah['subuh']);

        $komponen
            ->assertSee("Subuh {$sesudah['subuh']}")
            ->assertSee("Imsak {$sesudah['imsak']} · Subuh {$sesudah['subuh']} · Terbit {$sesudah['terbit']} · Zuhur {$sesudah['dzuhur']} · Asar {$sesudah['ashar']} · Maghrib {$sesudah['maghrib']} · Isya {$sesudah['isya']}")
            ->assertDontSee("Subuh {$awal['subuh']}");
    }
}

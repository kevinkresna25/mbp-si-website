<?php

namespace Tests\Feature;

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Filament\Pages\Dasbor\Akun;
use App\Filament\Pages\Dasbor\Ringkasan;
use App\Models\Jamaah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_masuk_page_has_google_button(): void
    {
        $this->assertSame(url('/login'), route('login'));

        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('<title>Masuk — Masjid Bukit Palma</title>', false);
        $response->assertSee('Masuk dengan Google');
        $response->assertSee('href="'.route('auth.google').'"', false);
        $this->assertDoesNotMatchRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('auth.google'), '/').'")(?=[^>]*wire:navigate)[^>]*>/',
            $response->getContent(),
        );
    }

    public function test_redirect_goes_to_google(): void
    {
        Socialite::fake('google');
        $this->assertSame(url('/auth/google'), route('auth.google'));

        $response = $this->get(route('auth.google'));

        $response->assertRedirect('https://socialite.fake/google/authorize');
    }

    public function test_new_google_user_becomes_jamaah(): void
    {
        Socialite::fake('google', $this->fakeGoogleUser([
            'id' => 'google-123',
            'name' => 'Ahmad Jamaah',
            'email' => 'ahmad@gmail.com',
            'avatar' => 'https://example.com/ahmad.jpg',
            'email_verified' => true,
        ]));
        $this->assertSame(url('/auth/google/callback'), route('auth.google.callback'));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(Akun::getUrl());

        $user = User::query()->where('email', 'ahmad@gmail.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('google-123', $user->google_id);
        $this->assertSame('Ahmad Jamaah', $user->name);
        $this->assertSame('https://example.com/ahmad.jpg', $user->avatar);
        $this->assertCount(0, $user->roles);
        $this->assertFalse($user->isPengurus());
        $this->assertNotNull($user->remember_token);
        $this->assertAuthenticatedAs($user);
    }

    public function test_existing_email_is_linked_not_duplicated(): void
    {
        $existing = User::factory()->create([
            'name' => 'ali',
            'email' => 'Ali@Gmail.com',
            'google_id' => null,
        ]);

        Socialite::fake('google', $this->fakeGoogleUser([
            'id' => 'google-456',
            'name' => 'Ali Hasan',
            'email' => 'ali@gmail.com',
            'avatar' => 'https://example.com/ali.jpg',
            'email_verified' => true,
        ]));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(Ringkasan::getUrl());
        $this->assertSame(1, User::query()->count());

        $existing->refresh();

        $this->assertSame('google-456', $existing->google_id);
        $this->assertSame('Ali Hasan', $existing->name);
        $this->assertSame('https://example.com/ali.jpg', $existing->avatar);
        $this->assertAuthenticatedAs($existing);
    }

    public function test_existing_google_id_user_logs_in_and_updates_profile(): void
    {
        $existing = User::factory()->withRoles(Role::Publikasi)->create([
            'name' => 'Nama Lama',
            'email' => 'publikasi@gmail.com',
            'google_id' => 'google-777',
            'avatar' => 'https://example.com/old.jpg',
        ]);

        Socialite::fake('google', $this->fakeGoogleUser([
            'id' => 'google-777',
            'name' => 'Nama Baru',
            'email' => 'publikasi@gmail.com',
            'avatar' => 'https://example.com/new.jpg',
            'email_verified' => true,
        ]));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(Ringkasan::getUrl());
        $this->assertSame(1, User::query()->count());

        $existing->refresh();

        $this->assertSame('Nama Baru', $existing->name);
        $this->assertSame('https://example.com/new.jpg', $existing->avatar);
        $this->assertTrue($existing->hasRole(Role::Publikasi));
        $this->assertAuthenticatedAs($existing);
    }

    public function test_email_linked_to_other_google_account_is_rejected(): void
    {
        $existing = User::factory()->create([
            'name' => 'Pemilik Asli',
            'email' => 'ketua@masjid.or.id',
            'google_id' => 'google-asli',
            'avatar' => 'https://example.com/asli.jpg',
        ]);

        Socialite::fake('google', $this->fakeGoogleUser([
            'id' => 'google-penyerang',
            'name' => 'Penyerang',
            'email' => 'Ketua@Masjid.or.id',
            'avatar' => 'https://example.com/penyerang.jpg',
            'email_verified' => true,
        ]));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Email ini sudah tertaut ke akun Google lain. Hubungi Admin.');
        $this->assertSame(1, User::query()->count());
        $this->assertGuest();

        $existing->refresh();

        $this->assertSame('google-asli', $existing->google_id);
        $this->assertSame('Pemilik Asli', $existing->name);
        $this->assertSame('https://example.com/asli.jpg', $existing->avatar);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Email ini sudah tertaut ke akun Google lain. Hubungi Admin.');
    }

    public function test_pengurus_is_redirected_to_panel(): void
    {
        $pengurus = User::factory()->withRoles(Role::Bendahara)->create([
            'email' => 'bendahara@gmail.com',
        ]);

        Socialite::fake('google', $this->fakeGoogleUser([
            'id' => 'google-789',
            'name' => 'Bendahara Masjid',
            'email' => 'bendahara@gmail.com',
            'email_verified' => true,
        ]));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(Ringkasan::getUrl());
        $this->assertAuthenticatedAs($pengurus);
        $this->assertTrue($pengurus->fresh()->hasRole(Role::Bendahara));
    }

    public function test_intended_url_is_respected_after_login(): void
    {
        User::factory()->create([
            'email' => 'intended@gmail.com',
        ]);

        Socialite::fake('google', $this->fakeGoogleUser([
            'id' => 'google-intended',
            'email' => 'intended@gmail.com',
        ]));

        $response = $this->withSession(['url.intended' => url('/dashboard/donate')])
            ->get(route('auth.google.callback'));

        $response->assertRedirect(url('/dashboard/donate'));
        $this->assertAuthenticated();
    }

    public function test_user_tanpa_data_diri_diarahkan_ke_akun_dengan_intended_tersimpan(): void
    {
        Socialite::fake('google', $this->fakeGoogleUser([
            'id' => 'google-intended-baru',
            'email' => 'intended-baru@gmail.com',
        ]));

        $response = $this->withSession(['url.intended' => route('profil')])
            ->get(route('auth.google.callback'));

        $response->assertRedirect(Akun::getUrl());
        $response->assertSessionHas('url.intended', route('profil'));
        $this->assertAuthenticated();
    }

    public function test_tertaut_email_lengkap_langsung_masuk(): void
    {
        $catatan = Jamaah::create([
            'user_id' => null,
            'nama' => 'Siti Lengkap',
            'no_wa' => '6281234567890',
            'jenis_kelamin' => JenisKelamin::Perempuan,
            'alamat' => 'Bukit Palma Blok C5/55',
            'email' => 'Siti.Lengkap@Gmail.com',
        ]);

        Socialite::fake('google', $this->fakeGoogleUser([
            'id' => 'google-siti-lengkap',
            'name' => 'Siti Google',
            'email' => 'siti.lengkap@gmail.com',
        ]));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(Ringkasan::getUrl());

        $user = User::query()->where('email', 'siti.lengkap@gmail.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->dataDiriLengkap());
        $this->assertSame($user->id, $catatan->fresh()->user_id);
        $this->assertSame(1, Jamaah::query()->count());
    }

    public function test_unverified_email_is_rejected(): void
    {
        Socialite::fake('google', $this->fakeGoogleUser([
            'id' => 'google-unverified',
            'email' => 'belum@gmail.com',
            'email_verified' => false,
        ]));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Email akun Google ini belum terverifikasi.');
        $this->assertSame(0, User::query()->count());
        $this->assertGuest();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Email akun Google ini belum terverifikasi.');
    }

    public function test_missing_email_verified_is_rejected(): void
    {
        $googleUser = SocialiteUser::fake([
            'id' => 'google-missing-verified',
            'name' => 'Tanpa Kunci Verifikasi',
            'email' => 'tanpa-verifikasi@gmail.com',
            'avatar' => 'https://example.com/avatar.jpg',
        ]);
        $this->assertArrayNotHasKey('email_verified', $googleUser->getRaw());

        Socialite::fake('google', $googleUser);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Email akun Google ini belum terverifikasi.');
        $this->assertSame(0, User::query()->count());
        $this->assertGuest();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Email akun Google ini belum terverifikasi.');
    }

    public function test_cancelled_login_returns_to_masuk(): void
    {
        $response = $this->get(route('auth.google.callback', ['error' => 'access_denied']));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Login Google dibatalkan atau gagal. Silakan coba lagi.');
        $this->assertSame(0, User::query()->count());
        $this->assertGuest();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Login Google dibatalkan atau gagal. Silakan coba lagi.');
    }

    public function test_invalid_state_exception_returns_to_masuk(): void
    {
        Socialite::fake('google', function (): never {
            throw new InvalidStateException('State mismatch');
        });

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Login Google dibatalkan atau gagal. Silakan coba lagi.');
        $this->assertSame(0, User::query()->count());
        $this->assertGuest();
    }

    public function test_logout(): void
    {
        $user = User::factory()->create();
        $this->assertSame(url('/logout'), route('logout'));

        $response = $this->actingAs($user)
            ->withSession(['marker' => 'aktif'])
            ->post(route('logout'));

        $response->assertRedirect(route('beranda'));
        $response->assertSessionMissing('marker');
        $this->assertGuest();
    }

    public function test_layout_shows_masuk_for_guest_and_keluar_for_user(): void
    {
        $guest = $this->get(route('beranda'));

        $guest->assertOk();
        $guest->assertSee('Masuk');
        $guest->assertSee('href="'.route('login').'"', false);
        $guest->assertDontSee('Dasbor');
        $guest->assertDontSee('Akun Saya');
        $guest->assertDontSee('Keluar');

        $user = User::factory()->create(['name' => 'Budi Santoso']);

        $authenticated = $this->actingAs($user)->get(route('beranda'));

        $authenticated->assertOk();
        $authenticated->assertSee('Dasbor');
        $authenticated->assertSee('href="'.Ringkasan::getUrl().'"', false);
        $authenticated->assertDontSee('Akun Saya');
        $authenticated->assertDontSeeText('Panel');
        $authenticated->assertDontSee('Relawan');
        $authenticated->assertDontSee('Budi Santoso');
        $authenticated->assertSee('Keluar');
        $authenticated->assertSee('action="'.route('logout').'"', false);
        $authenticated->assertDontSee('href="'.route('login').'"', false);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function fakeGoogleUser(array $overrides = []): SocialiteUser
    {
        $attributes = array_merge([
            'id' => '123456789',
            'name' => 'Jamaah Uji',
            'email' => 'jamaah@gmail.com',
            'avatar' => 'https://example.com/avatar.jpg',
            'email_verified' => true,
        ], $overrides);

        return SocialiteUser::fake($attributes);
    }
}

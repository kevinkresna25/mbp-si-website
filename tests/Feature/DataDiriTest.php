<?php

namespace Tests\Feature;

use App\Enums\JenisKelamin;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Enums\StatusKonfirmasi;
use App\Enums\Wilayah;
use App\Models\Dana;
use App\Models\Jamaah;
use App\Models\KanalDonasi;
use App\Models\KonfirmasiDonasi;
use App\Models\Rekening;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;
use Tests\TestCase;

class DataDiriTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-24 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_login_pertama_tanpa_data_diri_ke_akun(): void
    {
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-baru-1',
            'name' => 'Jamaah Baru',
            'email' => 'baru@gmail.com',
            'avatar' => 'https://example.com/baru.jpg',
            'email_verified' => true,
        ]));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('akun'));

        $user = User::query()->where('email', 'baru@gmail.com')->firstOrFail();
        $this->assertNull($user->jamaah);

        $this->actingAs($user)
            ->get(route('akun'))
            ->assertOk()
            ->assertSee('<title>Lengkapi Data Diri — Masjid Bukit Palma</title>', false)
            ->assertSee('Lengkapi Data Diri')
            ->assertSee('Isi sekali saja. Data ini dipakai pengurus untuk mengenal dan menghubungi jamaah.')
            ->assertDontSee('Riwayat Donasi');
    }

    public function test_panel_dikunci_sampai_data_diri_terisi(): void
    {
        $pengurus = User::factory()->withRoles(Role::Bendahara)->tanpaDataDiri()->create([
            'name' => 'Bendahara Baru',
        ]);
        $jamaahBiasa = User::factory()->tanpaDataDiri()->create();

        $this->get('/dashboard')
            ->assertRedirect(route('login'));

        $this->actingAs($jamaahBiasa)
            ->get('/dashboard')
            ->assertRedirect(route('akun'));

        $terkunci = $this->actingAs($pengurus)->get('/dashboard');

        $terkunci->assertRedirect(route('akun'));
        $terkunci->assertSessionHas('status', 'Lengkapi Data Diri dulu untuk melanjutkan.');
        $terkunci->assertSessionHas('url.intended', url('/dashboard'));

        $this->actingAs($pengurus)
            ->get('/dashboard/transactions')
            ->assertRedirect(route('akun'))
            ->assertSessionHas('url.intended', url('/dashboard/transactions'));

        session()->put('url.intended', url('/dashboard'));

        Livewire::actingAs($pengurus)
            ->test('pages::akun')
            ->set('nama', 'Bendahara Baru')
            ->set('no_wa', '081234567890')
            ->set('jenis_kelamin', JenisKelamin::LakiLaki->value)
            ->set('alamat', 'Bukit Palma Blok A3/1')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(url('/dashboard'));

        $this->actingAs($pengurus->fresh())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Masjid Bukit Palma');
    }

    public function test_pengurus_belum_lengkap_tidak_masuk_panel(): void
    {
        $pengurus = User::factory()->withRoles(Role::Bendahara)->tanpaDataDiri()->create([
            'name' => 'Bendahara Staf',
            'email' => 'bendahara.staf@gmail.com',
        ]);

        $jamaah = Jamaah::create([
            'user_id' => $pengurus->id,
            'nama' => 'Bendahara Staf',
            'no_wa' => null,
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'Bukit Palma Blok B1/1',
            'email' => 'bendahara.staf@gmail.com',
        ]);

        $this->assertFalse($pengurus->dataDiriLengkap());

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-bendahara-staf',
            'name' => 'Bendahara Staf',
            'email' => 'bendahara.staf@gmail.com',
            'avatar' => 'https://example.com/bendahara.jpg',
            'email_verified' => true,
        ]));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('akun'));

        $this->actingAs($pengurus)
            ->get('/dashboard')
            ->assertRedirect(route('akun'))
            ->assertSessionHas('status', 'Lengkapi Data Diri dulu untuk melanjutkan.')
            ->assertSessionHas('url.intended', url('/dashboard'));

        $this->actingAs($pengurus)
            ->get('/dashboard/transactions')
            ->assertRedirect(route('akun'))
            ->assertSessionHas('url.intended', url('/dashboard/transactions'));

        session()->put('url.intended', url('/dashboard'));

        Livewire::actingAs($pengurus)
            ->test('pages::akun')
            ->set('no_wa', '081234567890')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(url('/dashboard'));

        $this->assertTrue($pengurus->dataDiriLengkap());
        $this->assertSame(1, Jamaah::query()->count());
        $this->assertSame($jamaah->id, $pengurus->jamaah()->firstOrFail()->id);

        $this->actingAs($pengurus)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Masjid Bukit Palma');
    }

    public function test_akun_lama_tanpa_wa_diminta_melengkapi(): void
    {
        $kanal = $this->buatKanal();
        $user = User::factory()->tanpaDataDiri()->create([
            'name' => 'Jamaah Lama',
            'email' => 'lama@gmail.com',
        ]);

        $jamaah = Jamaah::create([
            'user_id' => $user->id,
            'nama' => 'Jamaah Lama',
            'no_wa' => null,
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'Bukit Palma Blok C5/10',
            'email' => 'lama@gmail.com',
        ]);

        KonfirmasiDonasi::create([
            'user_id' => $user->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 150_000,
            'tanggal_transfer' => '2026-11-20',
            'bukti' => 'bukti-donasi/lama150.jpg',
            'status' => StatusKonfirmasi::Menunggu,
        ]);

        // Pastikan pengecekan memakai query segar meskipun relasi jamaah sudah ter-cache.
        $user->load('jamaah');
        $this->assertFalse($user->dataDiriLengkap());

        $this->actingAs($user)
            ->get(route('donasi.konfirmasi'))
            ->assertRedirect(route('akun'))
            ->assertSessionHas('status', 'Lengkapi Data Diri dulu untuk melanjutkan.')
            ->assertSessionHas('url.intended', route('donasi.konfirmasi'));

        $this->actingAs($user)
            ->get(route('akun'))
            ->assertOk()
            ->assertSee('<title>Lengkapi Data Diri — Masjid Bukit Palma</title>', false)
            ->assertSee('Lengkapi Data Diri')
            ->assertDontSee('Riwayat Donasi')
            ->assertDontSee('150.000');

        session()->put('url.intended', route('donasi.konfirmasi'));

        Livewire::actingAs($user)
            ->test('pages::akun')
            ->assertSet('nama', 'Jamaah Lama')
            ->assertSet('no_wa', '')
            ->assertSet('jenis_kelamin', JenisKelamin::LakiLaki->value)
            ->assertSet('alamat', 'Bukit Palma Blok C5/10')
            ->set('no_wa', '081234567891')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('donasi.konfirmasi'));

        $this->assertSame(1, Jamaah::query()->count());
        $this->assertSame($jamaah->id, $user->jamaah()->firstOrFail()->id);
        $this->assertTrue($user->dataDiriLengkap());

        $this->actingAs($user)
            ->get(route('akun'))
            ->assertOk()
            ->assertSee('<title>Akun Saya — Masjid Bukit Palma</title>', false)
            ->assertSee('Akun Saya')
            ->assertSee('Riwayat Donasi')
            ->assertSee('Rp150.000');
    }

    public function test_catatan_tanpa_jenis_kelamin_membuka_akun(): void
    {
        $catatanStaf = Jamaah::create([
            'user_id' => null,
            'nama' => 'Siti Catatan',
            'no_wa' => '6281234567899',
            'jenis_kelamin' => null,
            'alamat' => 'Jl. Raya Benowo 10',
            'email' => 'siti.staf@gmail.com',
        ]);

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-siti-staf',
            'name' => 'Siti Google',
            'email' => 'siti.staf@gmail.com',
            'avatar' => 'https://example.com/siti.jpg',
            'email_verified' => true,
        ]));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('akun'));

        $user = User::query()->where('email', 'siti.staf@gmail.com')->firstOrFail();

        $this->actingAs($user)
            ->get(route('akun'))
            ->assertOk()
            ->assertSee('<title>Lengkapi Data Diri — Masjid Bukit Palma</title>', false)
            ->assertSee('Lengkapi Data Diri')
            ->assertSee('Siti Catatan')
            ->assertDontSee('Siti Google')
            ->assertSee('6281234567899')
            ->assertSee('Jl. Raya Benowo 10')
            ->assertDontSee('Riwayat Donasi');

        Livewire::actingAs($user)
            ->test('pages::akun')
            ->assertSet('nama', 'Siti Catatan')
            ->assertSet('no_wa', '6281234567899')
            ->assertSet('jenis_kelamin', '')
            ->assertSet('alamat', 'Jl. Raya Benowo 10')
            ->call('simpan')
            ->assertHasErrors(['jenis_kelamin'])
            ->set('jenis_kelamin', JenisKelamin::Perempuan->value)
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('akun'));

        $this->assertSame(1, Jamaah::query()->count());
        $catatanStaf->refresh();
        $this->assertSame($user->id, $catatanStaf->user_id);
        $this->assertSame(JenisKelamin::Perempuan, $catatanStaf->jenis_kelamin);
        $this->assertTrue($user->dataDiriLengkap());
    }

    public function test_kalimat_pengantar_lengkapi_data_diri_sesuai_keberadaan_catatan(): void
    {
        $tanpaCatatan = User::factory()->tanpaDataDiri()->create();

        $this->actingAs($tanpaCatatan)
            ->get(route('akun'))
            ->assertOk()
            ->assertSee('Lengkapi Data Diri')
            ->assertSee('Isi sekali saja. Data ini dipakai pengurus untuk mengenal dan menghubungi jamaah.')
            ->assertDontSee('Lengkapi data yang masih kosong, lalu periksa data yang sudah terisi.');

        $denganCatatan = User::factory()->tanpaDataDiri()->create();
        Jamaah::create([
            'user_id' => $denganCatatan->id,
            'nama' => 'Warga Tertaut',
            'no_wa' => null,
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'Bukit Palma Blok C5/10',
        ]);

        $this->actingAs($denganCatatan)
            ->get(route('akun'))
            ->assertOk()
            ->assertSee('Lengkapi Data Diri')
            ->assertSee('Lengkapi data yang masih kosong, lalu periksa data yang sudah terisi.')
            ->assertDontSee('Isi sekali saja. Data ini dipakai pengurus untuk mengenal dan menghubungi jamaah.');
    }

    public function test_halaman_publik_tetap_terbuka_bila_belum_lengkap(): void
    {
        $user = User::factory()->tanpaDataDiri()->create();
        Jamaah::create([
            'user_id' => $user->id,
            'nama' => 'Warga Belum Lengkap',
            'no_wa' => null,
            'jenis_kelamin' => null,
            'alamat' => 'Bukit Palma Blok A1/2',
        ]);

        $this->actingAs($user)->get('/')->assertOk();
        $this->actingAs($user)->get('/donate')->assertOk();
        $this->actingAs($user)->get('/about')->assertOk();
        $this->actingAs($user)->get('/finance')->assertOk();
        $this->actingAs($user)->get('/prayer-times')->assertOk();
    }

    public function test_halaman_publik_tetap_terbuka_tanpa_data_diri(): void
    {
        $user = User::factory()->tanpaDataDiri()->create();

        $this->actingAs($user)->get('/')->assertOk();
        $this->actingAs($user)->get('/about')->assertOk();
        $this->actingAs($user)->get('/finance')->assertOk();
        $this->actingAs($user)->get('/prayer-times')->assertOk();
    }

    public function test_keluar_tetap_bisa(): void
    {
        $user = User::factory()->tanpaDataDiri()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('beranda'));
        $this->assertGuest();
    }

    public function test_simpan_data_diri_lewat_form(): void
    {
        $user = User::factory()->tanpaDataDiri()->create([
            'name' => 'Ahmad Fauzi',
            'email' => 'ahmad@gmail.com',
        ]);

        Livewire::actingAs($user)
            ->test('pages::akun')
            ->set('nama', 'Ahmad Fauzi')
            ->set('no_wa', '0812-3456-7890')
            ->set('jenis_kelamin', JenisKelamin::LakiLaki->value)
            ->set('alamat', 'Bukit Palma Blok C5/55')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('akun'));

        $jamaah = Jamaah::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertSame('Ahmad Fauzi', $jamaah->nama);
        $this->assertSame('6281234567890', $jamaah->no_wa);
        $this->assertSame(JenisKelamin::LakiLaki, $jamaah->jenis_kelamin);
        $this->assertSame('Bukit Palma Blok C5/55', $jamaah->alamat);
        $this->assertSame(Wilayah::DalamPerum, $jamaah->wilayah);
        $this->assertFalse($jamaah->wilayah_manual);
        $this->assertSame('ahmad@gmail.com', $jamaah->email);

        $this->actingAs($user->fresh())
            ->get(route('akun'))
            ->assertOk()
            ->assertSee('<title>Akun Saya — Masjid Bukit Palma</title>', false)
            ->assertSee('Akun Saya')
            ->assertSee('Data Diri')
            ->assertSee('Riwayat Donasi')
            ->assertSee('Simpan')
            ->assertSee('Belum ada konfirmasi donasi.');

        Livewire::actingAs($user->fresh())
            ->test('pages::akun')
            ->set('nama', 'Ahmad Fauzi S.')
            ->set('alamat', 'Jl. Raya Menganti No. 10')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertSee('Data Diri diperbarui.');

        $jamaah->refresh();
        $this->assertSame('Ahmad Fauzi S.', $jamaah->nama);
        $this->assertSame('Jl. Raya Menganti No. 10', $jamaah->alamat);
        $this->assertSame(Wilayah::LuarPerum, $jamaah->wilayah);
        $this->assertFalse($jamaah->wilayah_manual);
    }

    public function test_nama_lengkap_kosong_saat_pertama(): void
    {
        $userBaru = User::factory()->tanpaDataDiri()->create([
            'name' => 'Nama Google Contoh',
        ]);

        Livewire::actingAs($userBaru)
            ->test('pages::akun')
            ->assertSet('nama', '');

        $halaman = $this->actingAs($userBaru)
            ->get(route('akun'))
            ->assertOk()
            ->assertSee('Nama Lengkap')
            ->assertSee('Sesuai kartu identitas.')
            ->assertSee('id="nama-petunjuk"', false)
            ->assertDontSee('Nama Google Contoh');

        $konten = $halaman->getContent();
        $this->assertMatchesRegularExpression(
            '/<label\b[^>]*for="nama"[^>]*>\s*Nama Lengkap\s*<\/label>/',
            $konten,
        );
        $this->assertMatchesRegularExpression(
            '/<input\b(?=[^>]*id="nama")(?=[^>]*aria-describedby="nama-petunjuk")[^>]*>/',
            $konten,
        );
        $this->assertMatchesRegularExpression(
            '/<p\b[^>]*id="nama-petunjuk"[^>]*>\s*Sesuai kartu identitas\.\s*<\/p>/',
            $konten,
        );

        $galatNama = Livewire::actingAs($userBaru)
            ->test('pages::akun')
            ->set('nama', '')
            ->call('simpan')
            ->assertHasErrors(['nama']);
        $this->assertMatchesRegularExpression(
            '/<input\b(?=[^>]*id="nama")(?=[^>]*aria-invalid="true")(?=[^>]*aria-describedby="nama-petunjuk nama-error")[^>]*>/',
            $galatNama->html(),
        );

        $userDenganJamaah = User::factory()->tanpaDataDiri()->create([
            'name' => 'Nama Google Contoh',
        ]);
        Jamaah::factory()->create([
            'user_id' => $userDenganJamaah->id,
            'nama' => 'Nama Lengkap Jamaah',
        ]);

        Livewire::actingAs($userDenganJamaah)
            ->test('pages::akun')
            ->assertSet('nama', 'Nama Lengkap Jamaah');

        $this->actingAs($userDenganJamaah)
            ->get(route('akun'))
            ->assertOk()
            ->assertSee('Nama Lengkap Jamaah')
            ->assertDontSee('Nama Google Contoh');

        $userJamaahNamaKosong = User::factory()->tanpaDataDiri()->create([
            'name' => 'Nama Google Contoh',
        ]);
        Jamaah::factory()->create([
            'user_id' => $userJamaahNamaKosong->id,
            'nama' => '   ',
        ]);

        Livewire::actingAs($userJamaahNamaKosong)
            ->test('pages::akun')
            ->assertSet('nama', '');
    }

    public function test_wa_tidak_valid_ditolak(): void
    {
        $user = User::factory()->tanpaDataDiri()->create([
            'name' => 'Siti Aisyah',
        ]);

        Livewire::actingAs($user)
            ->test('pages::akun')
            ->set('nama', 'Siti Aisyah')
            ->set('no_wa', '12345')
            ->set('jenis_kelamin', JenisKelamin::Perempuan->value)
            ->set('alamat', 'Jl. Menganti 12')
            ->call('simpan')
            ->assertHasErrors(['no_wa'])
            ->assertSee('Nomor WhatsApp tidak valid. Tulis nomor HP, mis. 0812xxxxxxxx, atau nomor luar negeri diawali +, mis. +65xxxxxxxx.');

        $this->assertSame(0, Jamaah::query()->count());
    }

    public function test_wa_luar_negeri_membuka_gerbang(): void
    {
        $user = User::factory()->tanpaDataDiri()->create([
            'name' => 'Jamaah Singapura',
        ]);

        $this->actingAs($user)
            ->get(route('donasi.konfirmasi'))
            ->assertRedirect(route('akun'));

        Livewire::actingAs($user)
            ->test('pages::akun')
            ->set('nama', 'Jamaah Singapura')
            ->set('no_wa', '+65 8123 4567')
            ->set('jenis_kelamin', JenisKelamin::LakiLaki->value)
            ->set('alamat', 'Bukit Palma Blok C5/55')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(route('donasi.konfirmasi'));

        $jamaah = Jamaah::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('+6581234567', $jamaah->no_wa);

        $this->actingAs($user->fresh())
            ->get(route('donasi.konfirmasi'))
            ->assertOk();

        $this->actingAs($user->fresh())
            ->get(route('akun'))
            ->assertOk()
            ->assertSee('Akun Saya')
            ->assertSee('+6581234567');

        Livewire::actingAs($user->fresh())
            ->test('pages::akun')
            ->assertSet('no_wa', '+6581234567')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertSee('Data Diri diperbarui.');

        $this->assertSame('+6581234567', $jamaah->fresh()->no_wa);
    }

    public function test_data_diri_wajib_keempat_isian(): void
    {
        $user = User::factory()->tanpaDataDiri()->create([
            'name' => 'Ahmad Fauzi',
        ]);

        Livewire::actingAs($user)
            ->test('pages::akun')
            ->set('nama', '   ')
            ->set('no_wa', '081234567890')
            ->set('jenis_kelamin', JenisKelamin::LakiLaki->value)
            ->set('alamat', 'Bukit Palma Blok C5/55')
            ->call('simpan')
            ->assertHasErrors(['nama'])
            ->assertSee('Nama wajib diisi.');

        Livewire::actingAs($user)
            ->test('pages::akun')
            ->set('nama', 'Ahmad Fauzi')
            ->set('no_wa', '   ')
            ->set('jenis_kelamin', JenisKelamin::LakiLaki->value)
            ->set('alamat', 'Bukit Palma Blok C5/55')
            ->call('simpan')
            ->assertHasErrors(['no_wa'])
            ->assertSee('Nomor WhatsApp wajib diisi.');

        Livewire::actingAs($user)
            ->test('pages::akun')
            ->set('nama', 'Ahmad Fauzi')
            ->set('no_wa', '081234567890')
            ->set('jenis_kelamin', '')
            ->set('alamat', 'Bukit Palma Blok C5/55')
            ->call('simpan')
            ->assertHasErrors(['jenis_kelamin'])
            ->assertSee('Jenis kelamin wajib dipilih.');

        Livewire::actingAs($user)
            ->test('pages::akun')
            ->set('nama', 'Ahmad Fauzi')
            ->set('no_wa', '081234567890')
            ->set('jenis_kelamin', JenisKelamin::LakiLaki->value)
            ->set('alamat', '   ')
            ->call('simpan')
            ->assertHasErrors(['alamat'])
            ->assertSee('Alamat wajib diisi.');

        $this->assertSame(0, Jamaah::query()->count());
    }

    public function test_riwayat_hanya_milik_sendiri(): void
    {
        $kanal = $this->buatKanal();
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        Carbon::setTestNow('2026-11-23 09:00:00');
        KonfirmasiDonasi::create([
            'user_id' => $userA->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 150_000,
            'tanggal_transfer' => '2026-11-20',
            'bukti' => 'bukti-donasi/lama123.jpg',
            'status' => StatusKonfirmasi::Diterima,
        ]);

        Carbon::setTestNow('2026-11-24 09:00:00');
        KonfirmasiDonasi::create([
            'user_id' => $userA->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 75_000,
            'tanggal_transfer' => '2026-11-22',
            'bukti' => 'bukti-donasi/baru123.jpg',
            'status' => StatusKonfirmasi::Ditolak,
            'alasan_tolak' => 'Foto bukti buram',
        ]);

        KonfirmasiDonasi::create([
            'user_id' => $userB->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 999_000,
            'tanggal_transfer' => '2026-11-23',
            'bukti' => 'bukti-donasi/milikb123.jpg',
            'status' => StatusKonfirmasi::Menunggu,
        ]);

        $response = $this->actingAs($userA)->get(route('akun'));

        $response->assertOk()
            ->assertSee('Infaq Pembangunan')
            ->assertSeeInOrder(['Rp75.000', 'Ditolak', 'Foto bukti buram', 'Rp150.000', 'Diterima'])
            ->assertDontSee('999.000')
            ->assertDontSee('Belum ada konfirmasi donasi.');
    }

    public function test_batalkan_dari_riwayat(): void
    {
        $kanal = $this->buatKanal();
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $menunggu = KonfirmasiDonasi::create([
            'user_id' => $userA->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 100_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'bukti-donasi/menunggu1.jpg',
            'status' => StatusKonfirmasi::Menunggu,
        ]);

        $diterima = KonfirmasiDonasi::create([
            'user_id' => $userA->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 200_000,
            'tanggal_transfer' => '2026-11-21',
            'bukti' => 'bukti-donasi/diterima1.jpg',
            'status' => StatusKonfirmasi::Diterima,
        ]);

        $milikB = KonfirmasiDonasi::create([
            'user_id' => $userB->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 300_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'bukti-donasi/milikb1.jpg',
            'status' => StatusKonfirmasi::Menunggu,
        ]);

        $this->actingAs($userA)
            ->get(route('akun'))
            ->assertOk()
            ->assertSee('Batalkan')
            ->assertSee('wire:confirm', false);

        Livewire::actingAs($userA)
            ->test('pages::akun')
            ->call('batalkan', $menunggu->id)
            ->assertHasNoErrors();

        $this->assertSame(StatusKonfirmasi::Dibatalkan, $menunggu->fresh()->status);

        Livewire::actingAs($userA)
            ->test('pages::akun')
            ->call('batalkan', $milikB->id)
            ->assertForbidden();

        $this->assertSame(StatusKonfirmasi::Menunggu, $milikB->fresh()->status);

        Livewire::actingAs($userA)
            ->test('pages::akun')
            ->call('batalkan', $diterima->id)
            ->assertSee('Konfirmasi ini sudah diperiksa atau dibatalkan.');

        $this->assertSame(StatusKonfirmasi::Diterima, $diterima->fresh()->status);
    }

    public function test_kop_menampilkan_akun_saya(): void
    {
        $tamu = $this->get(route('beranda'));
        $tamu->assertOk();
        $tamu->assertSee('href="'.route('login').'"', false);
        $tamu->assertDontSee('href="'.route('akun').'"', false);
        $tamu->assertDontSee('Akun Saya');
        $tamu->assertDontSee('Keluar');

        $user = User::factory()->create(['name' => 'Siti Aminah']);

        $beranda = $this->actingAs($user)->get(route('beranda'));
        $beranda->assertOk();
        $beranda->assertSee('Keluar');
        $beranda->assertDontSee('Siti Aminah');
        $beranda->assertDontSee('href="'.route('login').'"', false);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('akun'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Akun Saya\s*<\/a>/',
            $beranda->getContent(),
        );

        $akun = $this->actingAs($user)->get(route('akun'));
        $akun->assertOk();
        $this->assertSame(1, substr_count($akun->getContent(), 'aria-current="page"'));
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('akun'), '/').'")(?=[^>]*aria-current="page")[^>]*>\s*Akun Saya\s*<\/a>/',
            $akun->getContent(),
        );
    }

    public function test_tamu_ke_akun_diarahkan_ke_masuk(): void
    {
        $this->get(route('akun'))
            ->assertRedirect(route('login'));
    }

    public function test_aksesibilitas_loading_dan_ringkasan_galat_akun(): void
    {
        $user = User::factory()->tanpaDataDiri()->create([
            'name' => 'Ahmad Fauzi',
        ]);

        $halaman = $this->actingAs($user)
            ->get(route('akun'))
            ->assertOk()
            ->assertDontSee('wire:loading.attr="aria-disabled"', false);

        $konten = $halaman->getContent();

        $this->assertMatchesRegularExpression(
            '/<button\b(?=[^>]*type="submit")(?=[^>]*wire:loading\.attr="disabled")(?=[^>]*wire:target="simpan")(?=[^>]*disabled:opacity-60)(?=[^>]*disabled:cursor-wait)[^>]*>.*?<span\b(?=[^>]*wire:loading\.remove)(?=[^>]*wire:target="simpan")[^>]*>\s*Simpan\s*<\/span>.*?<span\b(?=[^>]*wire:loading)(?=[^>]*wire:target="simpan")[^>]*>\s*Menyimpan…\s*<\/span>.*?<\/button>/s',
            $konten,
        );

        $this->assertMatchesRegularExpression(
            '/<form\b[^>]*wire:submit="simpan"[^>]*>\s*<div\b[^>]*role="alert"[^>]*>(?:\s|<!--.*?-->)*<\/div>/s',
            $konten,
        );

        $komponen = Livewire::actingAs($user)
            ->test('pages::akun')
            ->set('nama', 'Ahmad Fauzi')
            ->set('no_wa', '12345')
            ->set('jenis_kelamin', JenisKelamin::LakiLaki->value)
            ->set('alamat', 'Bukit Palma Blok C5/55')
            ->call('simpan')
            ->assertHasErrors(['no_wa']);

        $html = $komponen->html();

        $this->assertMatchesRegularExpression(
            '/<form\b[^>]*wire:submit="simpan"[^>]*>\s*<div\b[^>]*role="alert"[^>]*>(.*?)<\/div>/s',
            $html,
        );

        preg_match('/<form\b[^>]*wire:submit="simpan"[^>]*>\s*<div\b[^>]*role="alert"[^>]*>(.*?)<\/div>/s', $html, $cocok);
        $this->assertStringContainsString('Nomor WhatsApp tidak valid. Tulis nomor HP, mis. 0812xxxxxxxx, atau nomor luar negeri diawali +, mis. +65xxxxxxxx.', $cocok[1]);

        $komponen->assertSeeHtml('id="no_wa-error"');
    }

    public function test_label_bantuan_dan_ukuran_teks_galat_akun(): void
    {
        $user = User::factory()->tanpaDataDiri()->create([
            'name' => 'Ahmad Fauzi',
        ]);

        $halaman = $this->actingAs($user)
            ->get(route('akun'))
            ->assertOk()
            ->assertSee('id="no_wa-help"', false)
            ->assertSee('Dipakai pengurus untuk menghubungi Anda. Contoh: 0812xxxxxxxx')
            ->assertDontSee('(opsional)')
            ->assertDontSee('Disarankan diisi agar pengurus bisa menghubungi Anda.')
            ->assertDontSee('placeholder=', false)
            ->assertSee('id="alamat-help"', false)
            ->assertSee('Contoh: Bukit Palma Blok C5 No. 55');

        $konten = $halaman->getContent();

        $this->assertMatchesRegularExpression(
            '/<input\b(?=[^>]*id="nama")(?=[^>]*class="[^"]*\bkolom-isian\b)(?![^>]*border-neutral-300)[^>]*>/',
            $konten,
        );
        $this->assertMatchesRegularExpression(
            '/<input\b(?=[^>]*id="no_wa")(?=[^>]*required)(?=[^>]*aria-describedby="no_wa-help")(?=[^>]*class="[^"]*\bkolom-isian\b)(?![^>]*border-neutral-300)[^>]*>/',
            $konten,
        );
        $this->assertMatchesRegularExpression(
            '/<p\b[^>]*id="no_wa-help"[^>]*>\s*Dipakai pengurus untuk menghubungi Anda\. Contoh: 0812xxxxxxxx\s*<\/p>/',
            $konten,
        );

        foreach (JenisKelamin::cases() as $pilihan) {
            $this->assertMatchesRegularExpression(
                '/<input\b(?=[^>]*type="radio")(?=[^>]*name="jenis_kelamin")(?=[^>]*value="'.preg_quote($pilihan->value, '/').'")(?=[^>]*required)[^>]*>/',
                $konten,
            );
        }

        $this->assertMatchesRegularExpression(
            '/<input\b(?=[^>]*id="alamat")(?=[^>]*autocomplete="street-address")(?=[^>]*required)(?=[^>]*aria-describedby="alamat-help")(?=[^>]*class="[^"]*\bkolom-isian\b)(?![^>]*border-neutral-300)[^>]*>/',
            $konten,
        );

        $galatNama = Livewire::actingAs($user)
            ->test('pages::akun')
            ->set('nama', '')
            ->call('simpan')
            ->assertHasErrors(['nama']);
        $this->assertMatchesRegularExpression(
            '/<p\b(?=[^>]*id="nama-error")(?=[^>]*\btext-base\b)(?![^>]*\btext-sm\b)[^>]*>/',
            $galatNama->html(),
        );

        $galatWa = Livewire::actingAs($user)
            ->test('pages::akun')
            ->set('nama', 'Ahmad Fauzi')
            ->set('no_wa', '12345')
            ->call('simpan')
            ->assertHasErrors(['no_wa']);
        $this->assertMatchesRegularExpression(
            '/<p\b(?=[^>]*id="no_wa-error")(?=[^>]*\btext-base\b)(?![^>]*\btext-sm\b)[^>]*>/',
            $galatWa->html(),
        );

        $galatJenisKelamin = Livewire::actingAs($user)
            ->test('pages::akun')
            ->set('nama', 'Ahmad Fauzi')
            ->set('no_wa', '081234567890')
            ->set('jenis_kelamin', '')
            ->call('simpan')
            ->assertHasErrors(['jenis_kelamin']);
        $this->assertMatchesRegularExpression(
            '/<p\b(?=[^>]*id="jenis_kelamin-error")(?=[^>]*\btext-base\b)(?![^>]*\btext-sm\b)[^>]*>/',
            $galatJenisKelamin->html(),
        );

        $galatAlamat = Livewire::actingAs($user)
            ->test('pages::akun')
            ->set('nama', 'Ahmad Fauzi')
            ->set('no_wa', '081234567890')
            ->set('jenis_kelamin', JenisKelamin::LakiLaki->value)
            ->set('alamat', '')
            ->call('simpan')
            ->assertHasErrors(['alamat']);
        $this->assertMatchesRegularExpression(
            '/<input\b(?=[^>]*id="alamat")(?=[^>]*aria-invalid="true")(?=[^>]*aria-describedby="alamat-help alamat-error")[^>]*>/',
            $galatAlamat->html(),
        );
        $this->assertMatchesRegularExpression(
            '/<p\b(?=[^>]*id="alamat-error")(?=[^>]*\btext-base\b)(?![^>]*\btext-sm\b)[^>]*>/',
            $galatAlamat->html(),
        );
    }

    public function test_aksesibilitas_batalkan_dan_fokus_status_akun(): void
    {
        $kanal = $this->buatKanal();
        $user = User::factory()->create();

        $pertama = KonfirmasiDonasi::create([
            'user_id' => $user->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 125_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'bukti-donasi/batal1.jpg',
            'status' => StatusKonfirmasi::Menunggu,
        ]);

        KonfirmasiDonasi::create([
            'user_id' => $user->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 50_000,
            'tanggal_transfer' => '2026-11-20',
            'bukti' => 'bukti-donasi/batal2.jpg',
            'status' => StatusKonfirmasi::Menunggu,
        ]);

        $diterima = KonfirmasiDonasi::create([
            'user_id' => $user->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 200_000,
            'tanggal_transfer' => '2026-11-19',
            'bukti' => 'bukti-donasi/diterima2.jpg',
            'status' => StatusKonfirmasi::Diterima,
        ]);

        $halaman = $this->actingAs($user)
            ->get(route('akun'))
            ->assertOk();

        $konten = $halaman->getContent();

        $this->assertMatchesRegularExpression(
            '/<div\b(?=[^>]*id="status-akun")(?=[^>]*tabindex="-1")(?=[^>]*role="status")[^>]*>(?:\s|<!--.*?-->)*<\/div>/s',
            $konten,
        );

        $this->assertMatchesRegularExpression(
            '/<button\b(?=[^>]*wire:click="batalkan\('.$pertama->id.'\)")(?=[^>]*wire:confirm="Batalkan konfirmasi donasi ini\?")(?=[^>]*aria-label="Batalkan konfirmasi donasi Rp125\.000, 24 November 2026")[^>]*>\s*Batalkan\s*<\/button>/s',
            $konten,
        );

        $this->assertMatchesRegularExpression(
            '/<button\b(?=[^>]*wire:confirm="Batalkan konfirmasi donasi ini\?")(?=[^>]*aria-label="Batalkan konfirmasi donasi Rp50\.000, 20 November 2026")[^>]*>\s*Batalkan\s*<\/button>/s',
            $konten,
        );

        $batalBerhasil = Livewire::actingAs($user)
            ->test('pages::akun')
            ->call('batalkan', $pertama->id)
            ->assertHasNoErrors()
            ->assertJs("document.getElementById('status-akun')?.focus()");

        $this->assertMatchesRegularExpression(
            '/<div\b(?=[^>]*id="status-akun")(?=[^>]*tabindex="-1")(?=[^>]*role="status")[^>]*>.*?Konfirmasi donasi dibatalkan\..*?<\/div>/s',
            $batalBerhasil->html(),
        );

        Livewire::actingAs($user)
            ->test('pages::akun')
            ->call('batalkan', $diterima->id)
            ->assertNoJs()
            ->assertSee('Konfirmasi ini sudah diperiksa atau dibatalkan.');
    }

    private function buatKanal(): KanalDonasi
    {
        $dana = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $rekening = Rekening::create([
            'nama' => 'BSI Masjid',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7001234567',
            'atas_nama' => 'Masjid Bukit Palma',
        ]);

        return KanalDonasi::create([
            'nama' => 'Infaq Pembangunan',
            'dana_id' => $dana->id,
            'rekening_id' => $rekening->id,
            'aktif' => true,
        ]);
    }
}

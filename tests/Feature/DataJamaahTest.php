<?php

namespace Tests\Feature;

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Enums\Wilayah;
use App\Exceptions\DonasiException;
use App\Filament\Pages\Dasbor\Akun;
use App\Filament\Pages\Dasbor\Ringkasan;
use App\Models\Jamaah;
use App\Models\User;
use App\Support\DataJamaah;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DataJamaahTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('nomorIndonesiaProvider')]
    public function test_normalisasi_wa_indonesia(string $input): void
    {
        $this->assertSame('628123456789', app(DataJamaah::class)->normalisasiWa($input));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nomorIndonesiaProvider(): array
    {
        return [
            'awalan 08' => ['08123456789'],
            'awalan +62 tanpa pemisah' => ['+628123456789'],
            'awalan +62 spasi' => ['+62 812 3456 789'],
            'awalan +62 strip' => ['+62 812-3456-789'],
            'awalan 62' => ['628123456789'],
            'awalan 8' => ['8123456789'],
            'pemisah titik' => ['0812.3456.789'],
            'kurung kode area' => ['(0812) 3456 789'],
            'pemisah garis miring' => ['0812/3456/789'],
            '+62 diikuti 0' => ['+62 0812 3456 789'],
            '+62 (0)' => ['+62 (0)812-3456-789'],
            '(+62)' => ['(+62) 812 3456 789'],
            '0062' => ['0062 812 3456 789'],
            '+08' => ['+08123456789'],
            'awalan WA:' => ['WA: 08123456789'],
            'tautan wa.me' => ['https://wa.me/628123456789'],
            'catatan di belakang' => ['08123456789 (istri)'],
            'karakter arah tepi dan nbsp/non-breaking hyphen dengan +62' => ["\u{202A}+62\u{00A0}812\u{2011}3456\u{2011}789\u{202C}"],
            'karakter arah tepi dan nbsp/non-breaking hyphen lokal' => ["\u{202A}0812\u{00A0}3456\u{2011}789\u{202C}"],
            'awalan teks mengandung + sebelum huruf' => ['WA+Telegram: 8123456789'],
        ];
    }

    #[DataProvider('nomorLuarNegeriProvider')]
    public function test_normalisasi_wa_luar_negeri(string $input, string $expected): void
    {
        $this->assertSame($expected, app(DataJamaah::class)->normalisasiWa($input));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function nomorLuarNegeriProvider(): array
    {
        return [
            'singapura +' => ['+65 8123 4567', '+6581234567'],
            'singapura 00' => ['0065 8123 4567', '+6581234567'],
            'malaysia' => ['+60 12-345 6789', '+60123456789'],
            'jepang' => ['+81 90-1234-5678', '+819012345678'],
            'arab saudi' => ['+966 50 123 4567', '+966501234567'],
            'inggris +44 (0)' => ['+44 (0)7911 123456', '+447911123456'],
            'inggris +44 ( 0 ) berspasi' => ['+44 ( 0 ) 7911 123456', '+447911123456'],
        ];
    }

    #[DataProvider('nomorIdempotenProvider')]
    public function test_normalisasi_wa_idempoten(string $input): void
    {
        $this->assertSame($input, app(DataJamaah::class)->normalisasiWa($input));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nomorIdempotenProvider(): array
    {
        return [
            'indonesia tersimpan' => ['628123456789'],
            'luar negeri tersimpan' => ['+6581234567'],
        ];
    }

    #[DataProvider('nomorDitolakProvider')]
    public function test_normalisasi_wa_ditolak(string $input): void
    {
        try {
            app(DataJamaah::class)->normalisasiWa($input);
            $this->fail("Nomor '{$input}' seharusnya ditolak.");
        } catch (DonasiException $e) {
            $this->assertSame(
                'Nomor WhatsApp tidak valid. Tulis nomor HP, mis. 0812xxxxxxxx, atau nomor luar negeri diawali +, mis. +65xxxxxxxx.',
                $e->getMessage(),
            );
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nomorDitolakProvider(): array
    {
        return [
            'telepon rumah lokal' => ['031 7412345'],
            'telepon rumah +62' => ['+62 31 7412345'],
            'hp terlalu pendek' => ['0812345'],
            'angka acak pendek' => ['12345'],
            'hanya huruf' => ['abc'],
            'hanya tanda hubung' => ['---'],
            'hp terlalu panjang' => ['62812345678901234'],
            'huruf O di antara angka' => ['08O123456789'],
            'dua nomor dipisah garis miring' => ['08123456789 / 08129876543'],
            'dua nomor dipisah kata atau' => ['08123456789 atau 08129876543'],
            'luar negeri tanpa + atau 00' => ['6581234567'],
            'luar negeri terlalu pendek' => ['+1234567'],
            'luar negeri terlalu panjang' => ['+1234567890123456'],
            'dua nomor pendek dipisah garis miring' => ['08123456789/90'],
            'dua nomor pendek dalam kurung' => ['08123456789 (2)'],
            'dua nomor pendek dipisah koma' => ['08123456789, 2'],
            'dua nomor pendek dipisah titik koma' => ['08123456789; 2'],
            'dua nomor pendek dipisah dan' => ['08123456789 & 2'],
            'luar negeri dua nomor pendek dipisah garis miring' => ['+6581234567/68'],
            'awalan 00 diikuti 8' => ['008123456789'],
            'awalan 00 diikuti 8 berspasi' => ['0081 90 1234 5678'],
            'terlalu panjang dengan huruf' => ['08O123456789'.str_repeat('a', 2000)],
            'terlalu panjang 101 angka' => [str_repeat('8', 101)],
            'terlalu panjang 101 spasi' => [str_repeat(' ', 101)],
            'utf-8 tidak valid' => ["08123456789\xFF"],
        ];
    }

    #[DataProvider('nomorKosongProvider')]
    public function test_normalisasi_wa_kosong(?string $input): void
    {
        $this->assertNull(app(DataJamaah::class)->normalisasiWa($input));
    }

    /**
     * @return array<string, array{?string}>
     */
    public static function nomorKosongProvider(): array
    {
        return [
            'null' => [null],
            'string kosong' => [''],
            'hanya spasi' => ['   '],
        ];
    }

    public function test_simpan_data_diri_membuat_jamaah_dengan_email_akun(): void
    {
        $user = User::factory()->tanpaDataDiri()->create([
            'name' => 'Ahmad Fauzi',
            'email' => 'Ahmad.Fauzi@Gmail.com',
        ]);

        $jamaah = app(DataJamaah::class)->simpanDataDiri($user, [
            'nama' => '  Ahmad Fauzi  ',
            'no_wa' => '0812-3456-7890',
            'jenis_kelamin' => 'laki_laki',
            'alamat' => '  Bukit Palma Blok C5/55  ',
        ]);

        $this->assertSame($user->id, $jamaah->user_id);
        $this->assertSame('Ahmad Fauzi', $jamaah->nama);
        $this->assertSame('6281234567890', $jamaah->no_wa);
        $this->assertSame(JenisKelamin::LakiLaki, $jamaah->jenis_kelamin);
        $this->assertSame('Bukit Palma Blok C5 No. 55', $jamaah->alamat);
        $this->assertSame(Wilayah::DalamPerum, $jamaah->wilayah);
        $this->assertFalse($jamaah->wilayah_manual);
        $this->assertSame('ahmad.fauzi@gmail.com', $jamaah->email);
        $this->assertTrue($user->fresh()->jamaah->is($jamaah));
    }

    public function test_simpan_data_diri_tidak_mengubah_catatan(): void
    {
        $user = User::factory()->tanpaDataDiri()->create([
            'email' => 'siti@gmail.com',
        ]);

        $awal = Jamaah::factory()->create([
            'user_id' => $user->id,
            'nama' => 'Siti Lama',
            'no_wa' => '6281111111111',
            'jenis_kelamin' => JenisKelamin::Perempuan,
            'alamat' => 'Bukit Palma Blok A1/1',
            'email' => 'email.pengurus@gmail.com',
            'catatan' => 'Catatan rahasia pengurus',
        ]);

        $diperbarui = app(DataJamaah::class)->simpanDataDiri($user, [
            'nama' => 'Siti Rahmawati',
            'no_wa' => '0822-2222-2222',
            'jenis_kelamin' => JenisKelamin::Perempuan,
            'alamat' => 'Jl. Raya Menganti No. 10',
            'email' => 'ubah@gmail.com',
            'catatan' => 'Usaha ubah catatan',
        ]);

        $this->assertSame($awal->id, $diperbarui->id);
        $this->assertSame(1, Jamaah::query()->count());
        $this->assertSame('Siti Rahmawati', $diperbarui->nama);
        $this->assertSame('6282222222222', $diperbarui->no_wa);
        $this->assertSame('Jl. Raya Menganti No. 10', $diperbarui->alamat);
        $this->assertSame(Wilayah::LuarPerum, $diperbarui->wilayah);
        $this->assertSame('email.pengurus@gmail.com', $diperbarui->email);
        $this->assertSame('Catatan rahasia pengurus', $diperbarui->catatan);
    }

    public function test_simpan_data_diri_validasi_wajib_dan_batas_panjang(): void
    {
        $user = User::factory()->tanpaDataDiri()->create();
        $dataJamaah = app(DataJamaah::class);

        $dasar = [
            'nama' => 'Budi Santoso',
            'no_wa' => '081234567890',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'Bukit Palma Blok B12/1',
        ];

        $kasusPesanPersis = [
            ['data' => [...$dasar, 'nama' => '   '], 'pesan' => 'Nama wajib diisi.'],
            ['data' => [...$dasar, 'no_wa' => null], 'pesan' => 'Nomor WhatsApp wajib diisi.'],
            ['data' => [...$dasar, 'no_wa' => '   '], 'pesan' => 'Nomor WhatsApp wajib diisi.'],
            ['data' => [...$dasar, 'no_wa' => '12345'], 'pesan' => 'Nomor WhatsApp tidak valid. Tulis nomor HP, mis. 0812xxxxxxxx, atau nomor luar negeri diawali +, mis. +65xxxxxxxx.'],
            ['data' => [...$dasar, 'jenis_kelamin' => null], 'pesan' => 'Jenis kelamin wajib dipilih.'],
            ['data' => [...$dasar, 'jenis_kelamin' => 'lainnya'], 'pesan' => 'Jenis kelamin wajib dipilih.'],
            ['data' => [...$dasar, 'alamat' => '   '], 'pesan' => 'Alamat wajib diisi.'],
        ];

        foreach ($kasusPesanPersis as $kasus) {
            try {
                $dataJamaah->simpanDataDiri($user, $kasus['data']);
                $this->fail("Seharusnya melempar DonasiException: {$kasus['pesan']}");
            } catch (DonasiException $e) {
                $this->assertSame($kasus['pesan'], $e->getMessage());
            }
        }

        $kasusPanjang = [
            [...$dasar, 'nama' => str_repeat('a', 101)],
            [...$dasar, 'alamat' => str_repeat('c', 256)],
        ];

        foreach ($kasusPanjang as $payload) {
            try {
                $dataJamaah->simpanDataDiri($user, $payload);
                $this->fail('Isian melebihi batas karakter seharusnya ditolak.');
            } catch (DonasiException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(0, Jamaah::query()->count());
    }

    public function test_login_menautkan_jamaah_dengan_email_sama(): void
    {
        $jamaahLama = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Ahmad Lama',
            'email' => 'Ahmad@Gmail.com',
            'alamat' => 'Bukit Palma Blok D12/1',
            'catatan' => 'Pengurus sudah mencatat sebelumnya',
        ]);

        Socialite::fake('google', $this->fakeGoogleUser([
            'id' => 'google-ahmad-1',
            'name' => 'Ahmad Google',
            'email' => 'ahmad@gmail.com',
        ]));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(Ringkasan::getUrl());

        $user = User::query()->where('email', 'ahmad@gmail.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->jamaah);
        $this->assertTrue($user->jamaah->is($jamaahLama));
        $this->assertSame(1, Jamaah::query()->count());
        $this->assertSame('Pengurus sudah mencatat sebelumnya', $jamaahLama->fresh()->catatan);
    }

    public function test_tertaut_email_belum_lengkap_diarahkan_ke_akun(): void
    {
        $catatanStaf = Jamaah::create([
            'user_id' => null,
            'nama' => 'Ahmad Staf',
            'no_wa' => null,
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'Bukit Palma Blok D12/1',
            'wilayah' => Wilayah::DalamPerum,
            'wilayah_manual' => true,
            'email' => 'Ahmad@Gmail.com',
            'catatan' => 'Dicatat pengurus di posko',
        ]);

        Socialite::fake('google', $this->fakeGoogleUser([
            'id' => 'google-ahmad-belum-lengkap',
            'name' => 'Ahmad Google',
            'email' => 'ahmad@gmail.com',
        ]));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(Akun::getUrl());

        $user = User::query()->where('email', 'ahmad@gmail.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->dataDiriLengkap());

        $halaman = $this->actingAs($user)
            ->get(Akun::getUrl())
            ->assertOk()
            ->assertSee('Akun')
            ->assertSee('Data Diri')
            ->assertSee('Ahmad Staf');

        $this->assertSame(1, preg_match('/<form\b[^>]*wire:submit="simpan"[^>]*>.*?<\/form>/s', $halaman->getContent(), $cocokForm));
        $this->assertStringNotContainsString('Ahmad Google', $cocokForm[0]);

        Livewire::actingAs($user)
            ->test(Akun::class)
            ->assertSet('nama', 'Ahmad Staf')
            ->assertSet('no_wa', '')
            ->assertSet('jenis_kelamin', JenisKelamin::LakiLaki->value)
            ->assertSet('alamat', 'Bukit Palma Blok D12 No. 1')
            ->set('no_wa', '0812-3456-7890')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(Ringkasan::getUrl());

        $this->assertSame(1, Jamaah::query()->count());
        $catatanStaf->refresh();
        $this->assertSame($user->id, $catatanStaf->user_id);
        $this->assertSame('6281234567890', $catatanStaf->no_wa);
        $this->assertSame('Ahmad Staf', $catatanStaf->nama);
        $this->assertSame('Bukit Palma Blok D12 No. 1', $catatanStaf->alamat);
        $this->assertSame(Wilayah::DalamPerum, $catatanStaf->wilayah);
        $this->assertTrue($catatanStaf->wilayah_manual);
        $this->assertSame('Dicatat pengurus di posko', $catatanStaf->catatan);
        $this->assertTrue($user->dataDiriLengkap());
    }

    public function test_login_tidak_menautkan_lewat_wa_atau_nama(): void
    {
        $jamaahWa = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Ahmad Jamaah',
            'no_wa' => '6281234567890',
            'email' => null,
        ]);

        $jamaahEmailBeda = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Ahmad Jamaah',
            'no_wa' => null,
            'email' => 'lain@gmail.com',
        ]);

        Socialite::fake('google', $this->fakeGoogleUser([
            'id' => 'google-ahmad-2',
            'name' => 'Ahmad Jamaah',
            'email' => 'ahmad.baru@gmail.com',
        ]));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(Akun::getUrl());

        $user = User::query()->where('email', 'ahmad.baru@gmail.com')->firstOrFail();
        $this->assertNull($user->jamaah);
        $this->assertNull($jamaahWa->fresh()->user_id);
        $this->assertNull($jamaahEmailBeda->fresh()->user_id);
    }

    public function test_login_tidak_mengambil_jamaah_yang_sudah_punya_akun(): void
    {
        $pemilikLama = User::factory()->tanpaDataDiri()->create([
            'email' => 'pemilik.lama@gmail.com',
        ]);

        $jamaahSudahBertaut = Jamaah::factory()->create([
            'user_id' => $pemilikLama->id,
            'nama' => 'Pemilik Lama',
            'email' => 'target@gmail.com',
        ]);

        Socialite::fake('google', $this->fakeGoogleUser([
            'id' => 'google-target',
            'name' => 'Pengguna Baru',
            'email' => 'target@gmail.com',
        ]));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(Akun::getUrl());

        $userBaru = User::query()->where('email', 'target@gmail.com')->firstOrFail();
        $this->assertNull($userBaru->jamaah);
        $this->assertSame($pemilikLama->id, $jamaahSudahBertaut->fresh()->user_id);

        // User yang sudah punya Jamaah juga tidak menautkan catatan lain meski email cocok.
        $penggunaLain = User::factory()->create([
            'email' => 'ganda@gmail.com',
        ]);
        $penggunaLain->jamaah->update(['email' => null]);

        $catatanTanpaAkun = Jamaah::factory()->create([
            'user_id' => null,
            'email' => 'ganda@gmail.com',
        ]);

        $this->assertNull(app(DataJamaah::class)->tautkanLewatEmail($penggunaLain));
        $this->assertNull($catatanTanpaAkun->fresh()->user_id);
    }

    public function test_gabungkan_memindahkan_akun_dan_mengisi_kosong(): void
    {
        $petugas = User::factory()->withRoles(Role::DataJamaah)->create();
        $userAkun = User::factory()->tanpaDataDiri()->create([
            'email' => 'budi@gmail.com',
        ]);

        $tetap = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Budi Santoso',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'Bukit Palma Blok B2/2',
            'no_wa' => null,
            'email' => null,
            'catatan' => 'Catatan lama',
        ]);

        $lain = Jamaah::factory()->create([
            'user_id' => $userAkun->id,
            'nama' => 'Budi S.',
            'jenis_kelamin' => JenisKelamin::Perempuan,
            'alamat' => 'Jl. Luar 5',
            'no_wa' => '6281234567890',
            'email' => 'budi@gmail.com',
            'catatan' => 'Catatan dari akun',
        ]);

        $dataJamaah = app(DataJamaah::class);
        $hasil = $dataJamaah->gabungkan($tetap, $lain, $petugas);

        $this->assertSame($tetap->id, $hasil->id);
        $this->assertDatabaseMissing('jamaah', ['id' => $lain->id]);

        $this->assertSame($userAkun->id, $hasil->user_id);
        $this->assertSame('Budi Santoso', $hasil->nama);
        $this->assertSame(JenisKelamin::LakiLaki, $hasil->jenis_kelamin);
        $this->assertSame('Bukit Palma Blok B2 No. 2', $hasil->alamat);
        $this->assertSame(Wilayah::DalamPerum, $hasil->wilayah);
        $this->assertSame('6281234567890', $hasil->no_wa);
        $this->assertSame('budi@gmail.com', $hasil->email);
        $this->assertSame("Catatan lama\nCatatan dari akun", $hasil->catatan);
        $this->assertTrue($userAkun->fresh()->jamaah->is($hasil));

        try {
            $dataJamaah->gabungkan($hasil, $hasil, $petugas);
            $this->fail('Menggabungkan catatan dengan dirinya sendiri seharusnya ditolak.');
        } catch (DonasiException $e) {
            $this->assertSame('Pilih dua data yang berbeda.', $e->getMessage());
        }

        // Isian yang sudah terisi di catatan tetap tidak tertimpa, dan catatan tunggal tidak menambah baris baru.
        $cadangan = Jamaah::factory()->create([
            'user_id' => null,
            'no_wa' => '6289999999999',
            'email' => 'lain@gmail.com',
            'catatan' => null,
        ]);

        $hasilKedua = $dataJamaah->gabungkan($hasil, $cadangan, $petugas);
        $this->assertSame('6281234567890', $hasilKedua->no_wa);
        $this->assertSame('budi@gmail.com', $hasilKedua->email);
        $this->assertSame("Catatan lama\nCatatan dari akun", $hasilKedua->catatan);
    }

    public function test_gabungkan_dua_akun_ditolak(): void
    {
        $petugas = User::factory()->withRoles(Role::DataJamaah)->create();
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $jamaahA = $userA->jamaah;
        $jamaahB = $userB->jamaah;

        try {
            app(DataJamaah::class)->gabungkan($jamaahA, $jamaahB, $petugas);
            $this->fail('Menggabungkan dua catatan yang sama-sama punya akun seharusnya ditolak.');
        } catch (DonasiException $e) {
            $this->assertSame('Kedua data sudah punya akun; tidak bisa digabung.', $e->getMessage());
        }

        $this->assertDatabaseHas('jamaah', ['id' => $jamaahA->id, 'user_id' => $userA->id]);
        $this->assertDatabaseHas('jamaah', ['id' => $jamaahB->id, 'user_id' => $userB->id]);
    }

    public function test_gabungkan_hanya_data_jamaah(): void
    {
        $dataJamaahUser = User::factory()->withRoles(Role::DataJamaah)->create();
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $jamaahBiasa = User::factory()->create();

        $tetap = Jamaah::factory()->create(['user_id' => null]);
        $lain = Jamaah::factory()->create(['user_id' => null]);

        $this->assertTrue(Gate::forUser($dataJamaahUser)->allows('viewAny', Jamaah::class));
        $this->assertTrue(Gate::forUser($dataJamaahUser)->allows('view', $tetap));
        $this->assertTrue(Gate::forUser($dataJamaahUser)->allows('create', Jamaah::class));
        $this->assertTrue(Gate::forUser($dataJamaahUser)->allows('update', $tetap));
        $this->assertTrue(Gate::forUser($dataJamaahUser)->allows('delete', $tetap));
        $this->assertTrue(Gate::forUser($dataJamaahUser)->allows('gabungkan', $tetap));
        $this->assertFalse(Gate::forUser($dataJamaahUser)->allows('deleteAny', Jamaah::class));

        $this->assertTrue(Gate::forUser($pimpinan)->allows('viewAny', Jamaah::class));
        $this->assertTrue(Gate::forUser($pimpinan)->allows('view', $tetap));
        $this->assertFalse(Gate::forUser($pimpinan)->allows('create', Jamaah::class));
        $this->assertFalse(Gate::forUser($pimpinan)->allows('update', $tetap));
        $this->assertFalse(Gate::forUser($pimpinan)->allows('delete', $tetap));
        $this->assertFalse(Gate::forUser($pimpinan)->allows('gabungkan', $tetap));
        $this->assertFalse(Gate::forUser($pimpinan)->allows('deleteAny', Jamaah::class));

        foreach ([$bendahara, $admin, $jamaahBiasa] as $tanpaAkses) {
            $this->assertFalse(Gate::forUser($tanpaAkses)->allows('viewAny', Jamaah::class));
            $this->assertFalse(Gate::forUser($tanpaAkses)->allows('view', $tetap));
            $this->assertFalse(Gate::forUser($tanpaAkses)->allows('create', Jamaah::class));
            $this->assertFalse(Gate::forUser($tanpaAkses)->allows('update', $tetap));
            $this->assertFalse(Gate::forUser($tanpaAkses)->allows('delete', $tetap));
            $this->assertFalse(Gate::forUser($tanpaAkses)->allows('gabungkan', $tetap));
            $this->assertFalse(Gate::forUser($tanpaAkses)->allows('deleteAny', Jamaah::class));
        }

        try {
            app(DataJamaah::class)->gabungkan($tetap, $lain, $pimpinan);
            $this->fail('Pimpinan seharusnya ditolak menggabungkan Jamaah.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        $this->assertDatabaseHas('jamaah', ['id' => $lain->id]);
    }

    public function test_mungkin_sama_wa_atau_nama(): void
    {
        $namaA = Jamaah::factory()->create(['nama' => 'Ahmad Sutrisno', 'no_wa' => null]);
        $namaB = Jamaah::factory()->create(['nama' => 'ahmad sutrisno ', 'no_wa' => null]);

        $waA = Jamaah::factory()->create(['nama' => 'Citra Dewi', 'no_wa' => '6281111222233']);
        $waB = Jamaah::factory()->create(['nama' => 'C. Dewi', 'no_wa' => '6281111222233']);

        $unikTanpaWa1 = Jamaah::factory()->create(['nama' => 'Unik Satu', 'no_wa' => null]);
        $unikTanpaWa2 = Jamaah::factory()->create(['nama' => 'Unik Dua', 'no_wa' => null]);
        $unikDenganWa = Jamaah::factory()->create(['nama' => 'Unik Tiga', 'no_wa' => '6289999888877']);

        $hasil = Jamaah::query()->mungkinSama()->orderBy('id')->pluck('id')->all();

        $diharapkan = [$namaA->id, $namaB->id, $waA->id, $waB->id];
        sort($diharapkan);

        $this->assertSame($diharapkan, $hasil);
        $this->assertNotContains($unikTanpaWa1->id, $hasil);
        $this->assertNotContains($unikTanpaWa2->id, $hasil);
        $this->assertNotContains($unikDenganWa->id, $hasil);
    }

    public function test_wilayah_dihitung_saat_alamat_berubah(): void
    {
        $user = User::factory()->tanpaDataDiri()->create();
        $dataJamaah = app(DataJamaah::class);

        $jamaah = $dataJamaah->simpanDataDiri($user, [
            'nama' => 'Ahmad Fauzi',
            'no_wa' => '081234567890',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'Bukit Palma Blok C5/55',
        ]);

        $this->assertSame(Wilayah::DalamPerum, $jamaah->wilayah);
        $this->assertFalse($jamaah->wilayah_manual);

        $diperbarui = $dataJamaah->simpanDataDiri($user, [
            'nama' => 'Ahmad Fauzi',
            'no_wa' => '081234567890',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'Jl. Raya Benowo RT 03/05',
        ]);

        $this->assertSame(Wilayah::LuarPerum, $diperbarui->wilayah);
        $this->assertFalse($diperbarui->wilayah_manual);

        $diperbarui->update(['alamat' => 'Bukit Palma']);
        $diperbarui->refresh();

        $this->assertSame(Wilayah::PerluDicek, $diperbarui->wilayah);
        $this->assertFalse($diperbarui->wilayah_manual);
    }

    public function test_wilayah_manual_bertahan_bila_alamat_sama(): void
    {
        $user = User::factory()->tanpaDataDiri()->create();
        $dataJamaah = app(DataJamaah::class);

        $jamaah = $dataJamaah->simpanDataDiri($user, [
            'nama' => 'Ahmad Fauzi',
            'no_wa' => '081234567890',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'Bukit Palma',
        ]);
        $this->assertSame(Wilayah::PerluDicek, $jamaah->wilayah);

        $jamaah->update([
            'wilayah' => Wilayah::DalamPerum,
            'wilayah_manual' => true,
        ]);

        $diperbarui = $dataJamaah->simpanDataDiri($user, [
            'nama' => 'Ahmad Fauzi S.',
            'no_wa' => '081299998888',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'Bukit Palma',
        ]);

        $this->assertSame('Ahmad Fauzi S.', $diperbarui->nama);
        $this->assertSame(Wilayah::DalamPerum, $diperbarui->wilayah);
        $this->assertTrue($diperbarui->wilayah_manual);
    }

    public function test_wilayah_manual_dihitung_ulang_bila_alamat_berubah(): void
    {
        $user = User::factory()->tanpaDataDiri()->create();
        $dataJamaah = app(DataJamaah::class);

        $jamaah = $dataJamaah->simpanDataDiri($user, [
            'nama' => 'Ahmad Fauzi',
            'no_wa' => '081234567890',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'Bukit Palma',
        ]);

        $jamaah->update([
            'wilayah' => Wilayah::DalamPerum,
            'wilayah_manual' => true,
        ]);

        $diperbarui = $dataJamaah->simpanDataDiri($user, [
            'nama' => 'Ahmad Fauzi',
            'no_wa' => '081234567890',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'Jl. Raya Benowo 12',
        ]);

        $this->assertSame(Wilayah::LuarPerum, $diperbarui->wilayah);
        $this->assertFalse($diperbarui->wilayah_manual);
    }

    public function test_gabungkan_membawa_wilayah_dan_jenis_kelamin(): void
    {
        $petugas = User::factory()->withRoles(Role::DataJamaah)->create();
        $dataJamaah = app(DataJamaah::class);

        $tetap = Jamaah::create([
            'nama' => 'Siti Aminah',
            'jenis_kelamin' => null,
            'alamat' => null,
        ]);

        $lain = Jamaah::create([
            'nama' => 'Siti A.',
            'jenis_kelamin' => JenisKelamin::Perempuan,
            'alamat' => 'Bukit Palma',
            'wilayah' => Wilayah::DalamPerum,
            'wilayah_manual' => true,
        ]);

        $hasil = $dataJamaah->gabungkan($tetap, $lain, $petugas);

        $this->assertSame(JenisKelamin::Perempuan, $hasil->jenis_kelamin);
        $this->assertSame('Bukit Palma', $hasil->alamat);
        $this->assertSame(Wilayah::DalamPerum, $hasil->wilayah);
        $this->assertTrue($hasil->wilayah_manual);

        // Bila wilayah kebetulan bernilai sama dengan milik catatan tetap sebelum digabung, wilayah_manual milik $lain tetap terbawa.
        $tetapSamaWilayah = Jamaah::create([
            'nama' => 'Budi Santoso',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => null,
            'wilayah' => Wilayah::DalamPerum,
            'wilayah_manual' => false,
        ]);

        $lainSamaWilayah = Jamaah::create([
            'nama' => 'Budi S.',
            'jenis_kelamin' => JenisKelamin::Perempuan,
            'alamat' => 'Alamat Khusus',
            'wilayah' => Wilayah::DalamPerum,
            'wilayah_manual' => true,
        ]);

        $hasilSamaWilayah = $dataJamaah->gabungkan($tetapSamaWilayah, $lainSamaWilayah, $petugas);

        $this->assertSame(JenisKelamin::LakiLaki, $hasilSamaWilayah->jenis_kelamin);
        $this->assertSame('Alamat Khusus', $hasilSamaWilayah->alamat);
        $this->assertSame(Wilayah::DalamPerum, $hasilSamaWilayah->wilayah);
        $this->assertTrue($hasilSamaWilayah->wilayah_manual);

        // Bila catatan tetap sudah punya alamat, wilayah tetap milik catatan tetap.
        $tetapBerisi = Jamaah::create([
            'nama' => 'Hasan Basri',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'Jl. Tetap 1',
            'wilayah' => Wilayah::LuarPerum,
            'wilayah_manual' => true,
        ]);

        $lainBerisi = Jamaah::create([
            'nama' => 'Hasan B.',
            'jenis_kelamin' => JenisKelamin::Perempuan,
            'alamat' => 'Bukit Palma Blok C5/55',
            'wilayah' => Wilayah::DalamPerum,
            'wilayah_manual' => false,
        ]);

        $hasilBerisi = $dataJamaah->gabungkan($tetapBerisi, $lainBerisi, $petugas);

        $this->assertSame('Jl. Tetap 1', $hasilBerisi->alamat);
        $this->assertSame(Wilayah::LuarPerum, $hasilBerisi->wilayah);
        $this->assertTrue($hasilBerisi->wilayah_manual);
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

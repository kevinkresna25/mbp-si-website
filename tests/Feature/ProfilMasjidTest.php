<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Exceptions\KontenException;
use App\Filament\Pages\PengaturanProfil;
use App\Models\Setting;
use App\Models\User;
use App\Support\ProfilMasjid;
use DomainException;
use Filament\Forms\Components\RichEditor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class ProfilMasjidTest extends TestCase
{
    use RefreshDatabase;

    public function test_bawaan_dari_config_dan_sisanya_null(): void
    {
        $profil = ProfilMasjid::ambil();

        $this->assertSame([
            'alamat' => 'Jl. Bukit Palma, Citraland Utara, Pakal, Surabaya 60197',
            'tahun_berdiri' => 2008,
            'luas_tanah_m2' => 720,
            'luas_bangunan_m2' => 350,
            'status_tanah' => 'Hibah dari Citraland',
            'sejarah' => null,
            'visi' => null,
            'misi' => null,
            'tautan_peta' => null,
            'no_wa' => null,
            'email' => null,
        ], $profil);

        $this->assertNull(ProfilMasjid::nomorWaMe());

        $response = $this->get('/about');
        $response->assertOk()
            ->assertSee('Masjid Bukit Palma')
            ->assertSee('Jl. Bukit Palma, Citraland Utara, Pakal, Surabaya 60197')
            ->assertSee('2008')
            ->assertSee('720<small>m²</small>', false)
            ->assertSee('350<small>m²</small>', false)
            ->assertSee('Hibah dari Citraland')
            ->assertDontSee('Nama Masjid')
            ->assertDontSee('Sejarah')
            ->assertDontSee('Visi')
            ->assertDontSee('Misi')
            ->assertDontSee('Buka di Google Maps')
            ->assertDontSee('wa.me', false)
            ->assertDontSee('mailto:', false);
    }

    public function test_sekretariat_menyimpan_profil_dan_menampilkannya(): void
    {
        $this->assertSame('Konten', PengaturanProfil::getNavigationGroup());
        $this->assertSame('Profil Masjid', PengaturanProfil::getNavigationLabel());

        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        $this->actingAs($sekretariat)
            ->get(PengaturanProfil::getUrl())
            ->assertOk()
            ->assertSee('Profil Masjid')
            ->assertSee('Nomor resmi masjid, bukan nomor pribadi pengurus.');

        $komponen = Livewire::actingAs($sekretariat)->test(PengaturanProfil::class);

        $komponen->assertFormFieldExists('sejarah', function (RichEditor $editor): bool {
            $tombol = collect($editor->getToolbarButtons())->flatten()->all();

            $wajibAda = [
                'bold',
                'italic',
                'h2',
                'h3',
                'bulletList',
                'orderedList',
                'blockquote',
                'link',
                'undo',
                'redo',
            ];

            sort($wajibAda);
            $aktual = $tombol;
            sort($aktual);

            $this->assertSame($wajibAda, $aktual);
            $this->assertNotContains('attachFiles', $tombol);
            $this->assertFalse($editor->hasFileAttachments());

            return true;
        });

        $komponen
            ->fillForm([
                'alamat' => '  Jl. Bukit Palma Blok C1, Surabaya  ',
                'tahun_berdiri' => 2009,
                'luas_tanah_m2' => 800,
                'luas_bangunan_m2' => 420,
                'status_tanah' => 'Wakaf',
                'sejarah' => '<p>Masjid dibangun warga pada <strong>2009</strong>.</p>',
                'visi' => '<p>Menjadi masjid yang makmur dan menenangkan.</p>',
                'misi' => '<ul><li>Menyelenggarakan sholat berjamaah</li><li>Membina kajian rutin</li></ul>',
                'tautan_peta' => 'https://maps.app.goo.gl/MasjidBukitPalma',
                'no_wa' => '0812-3456-7890',
                'email' => '  Sekretariat@Masjid.Example  ',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $profil = ProfilMasjid::ambil();
        $this->assertSame('Jl. Bukit Palma Blok C1, Surabaya', $profil['alamat']);
        $this->assertSame(2009, $profil['tahun_berdiri']);
        $this->assertSame(800, $profil['luas_tanah_m2']);
        $this->assertSame(420, $profil['luas_bangunan_m2']);
        $this->assertSame('Wakaf', $profil['status_tanah']);
        $this->assertSame('<p>Masjid dibangun warga pada <strong>2009</strong>.</p>', $profil['sejarah']);
        $this->assertSame('<p>Menjadi masjid yang makmur dan menenangkan.</p>', $profil['visi']);
        $this->assertSame('<ul><li>Menyelenggarakan sholat berjamaah</li><li>Membina kajian rutin</li></ul>', $profil['misi']);
        $this->assertSame('https://maps.app.goo.gl/MasjidBukitPalma', $profil['tautan_peta']);
        $this->assertSame('6281234567890', $profil['no_wa']);
        $this->assertSame('sekretariat@masjid.example', $profil['email']);
        $this->assertSame('6281234567890', ProfilMasjid::nomorWaMe());

        // Kunci asing dibuang saat menyimpan lewat layanan, dan nomor luar negeri menghasilkan digit saja di nomorWaMe.
        ProfilMasjid::simpan([
            'no_wa' => '+65 8123 4567',
            'kunci_asing' => 'tidak boleh tersimpan',
        ], $sekretariat);

        $tersimpan = Setting::get('profil');
        $this->assertIsArray($tersimpan);
        $this->assertArrayNotHasKey('kunci_asing', $tersimpan);
        $this->assertSame('+6581234567', ProfilMasjid::ambil()['no_wa']);
        $this->assertSame('6581234567', ProfilMasjid::nomorWaMe());

        // Kembalikan nomor Indonesia untuk memeriksa halaman publik.
        ProfilMasjid::simpan(['no_wa' => '081234567890'], $sekretariat);

        $halaman = $this->get('/about');
        $halaman->assertOk()
            ->assertSee('Jl. Bukit Palma Blok C1, Surabaya')
            ->assertSee('2009')
            ->assertSee('800<small>m²</small>', false)
            ->assertSee('420<small>m²</small>', false)
            ->assertSee('Wakaf')
            ->assertSee('Sejarah')
            ->assertSee('Masjid dibangun warga pada <strong>2009</strong>.', false)
            ->assertSee('Visi')
            ->assertSee('Menjadi masjid yang makmur dan menenangkan.')
            ->assertSee('Misi')
            ->assertSee('Menyelenggarakan sholat berjamaah')
            ->assertSee('Buka di Google Maps')
            ->assertSee('href="https://maps.app.goo.gl/MasjidBukitPalma"', false)
            ->assertDontSee('wa.me', false)
            ->assertDontSee('mailto:', false);

        $html = $halaman->getContent();
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="https:\/\/maps\.app\.goo\.gl\/MasjidBukitPalma")(?=[^>]*target="_blank")(?=[^>]*rel="noopener noreferrer")[^>]*>.*?Buka di Google Maps.*?tab baru.*?<\/a>/s',
            $html,
        );

        // Kaki halaman ikut menampilkan alamat yang diperbarui.
        $this->get('/')
            ->assertOk()
            ->assertSee('Jl. Bukit Palma Blok C1, Surabaya');
    }

    public function test_xss_dibersihkan_saat_simpan_dan_saat_tampil_dari_database(): void
    {
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        Livewire::actingAs($sekretariat)
            ->test(PengaturanProfil::class)
            ->fillForm([
                'sejarah' => '<p onclick="alert(1)" style="color:red">Sejarah <a href="javascript:alert(2)">klik</a> dan <a href="https://example.com/sejarah">tautan</a>.</p><script>alert(3)</script><iframe src="https://evil.test"></iframe><img src="x" onerror="alert(4)">',
                'visi' => '<p style="font-size:99px">Visi masjid.</p><script>alert(5)</script>',
                'misi' => '<p>Misi masjid.</p><iframe src="https://evil.test"></iframe>',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $profil = ProfilMasjid::ambil();
        foreach (['sejarah', 'visi', 'misi'] as $bagian) {
            $nilai = (string) $profil[$bagian];
            $this->assertStringNotContainsString('<script', $nilai);
            $this->assertStringNotContainsString('onerror', $nilai);
            $this->assertStringNotContainsString('onclick', $nilai);
            $this->assertStringNotContainsString('<iframe', $nilai);
            $this->assertStringNotContainsString('style=', $nilai);
            $this->assertStringNotContainsString('javascript:', strtolower($nilai));
        }

        $this->assertStringContainsString('href="https://example.com/sejarah"', (string) $profil['sejarah']);
        $this->assertStringContainsString('rel="noopener noreferrer"', (string) $profil['sejarah']);
        $this->assertStringContainsString('target="_blank"', (string) $profil['sejarah']);

        // HTML berbahaya yang ditulis langsung ke database tetap dibersihkan saat tampil.
        Setting::put('profil', [
            'alamat' => 'Jl. Aman',
            'sejarah' => '<script>alert(9)</script><p style="color:red" onerror="alert(10)">Sejarah langsung DB <a href="javascript:alert(11)">bahaya</a></p>',
            'visi' => '<iframe src="https://evil.test"></iframe>',
            'misi' => '<p>Misi bersih</p><img src="x" onerror="alert(12)">',
            'tautan_peta' => 'javascript:alert(13)',
        ]);

        $response = $this->get('/about');
        $response->assertOk()
            ->assertSee('Sejarah langsung DB')
            ->assertSee('Misi bersih')
            ->assertDontSee('Visi')
            ->assertDontSee('Buka di Google Maps')
            ->assertDontSee('alert(', false)
            ->assertDontSee('onerror=', false)
            ->assertDontSee('<iframe', false)
            ->assertDontSee('color:red', false)
            ->assertDontSee('javascript:', false);

        $this->assertSame(1, preg_match('/<main\b[^>]*>(.*?)<\/main>/s', $response->getContent(), $cocok));
        $this->assertStringNotContainsString('<script', strtolower($cocok[1]));
        $this->assertStringNotContainsString('style=', str_replace('style="--n: 3"', '', $cocok[1]));
    }

    public function test_tautan_peta_sah_dan_salah_ditolak(): void
    {
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        foreach ([
            'https://maps.app.goo.gl/ContohLokasi123',
            'https://www.google.com/maps/place/Masjid+Bukit+Palma/@-7.2515,112.6316,17z',
            'https://google.com/maps?q=-7.2515,112.6316',
            'https://goo.gl/maps/ContohLokasi456',
        ] as $tautanSah) {
            Livewire::actingAs($sekretariat)
                ->test(PengaturanProfil::class)
                ->fillForm(['tautan_peta' => $tautanSah])
                ->call('save')
                ->assertHasNoFormErrors();

            $this->assertSame($tautanSah, ProfilMasjid::ambil()['tautan_peta']);
        }

        foreach ([
            'http://maps.app.goo.gl/Contoh123',
            'https://www.google.com/search?q=masjid',
            'https://google.com/',
            'https://goo.gl/abc123',
            'https://www.google.com/maps-palsu',
            'https://maps.app.goo.gl.evil.test/abc',
            'https://user@maps.app.goo.gl/abc',
            'https://maps.app.goo.gl:443/abc',
            'https://example.com/maps',
            'javascript:alert(1)',
        ] as $tautanSalah) {
            Livewire::actingAs($sekretariat)
                ->test(PengaturanProfil::class)
                ->fillForm(['tautan_peta' => $tautanSalah])
                ->call('save')
                ->assertHasFormErrors(['tautan_peta']);

            try {
                ProfilMasjid::simpan(['tautan_peta' => $tautanSalah], $sekretariat);
                $this->fail("Tautan peta tidak sah harus ditolak: {$tautanSalah}");
            } catch (KontenException) {
                $this->addToAssertionCount(1);
            }
        }

        // Nomor WA dan email salah juga ditolak.
        Livewire::actingAs($sekretariat)
            ->test(PengaturanProfil::class)
            ->fillForm([
                'no_wa' => '6.28E+11',
                'email' => 'bukan-email',
            ])
            ->call('save')
            ->assertHasFormErrors(['no_wa', 'email']);

        $this->expectException(DomainException::class);
        ProfilMasjid::simpan(['no_wa' => '6.28E+11'], $sekretariat);
    }

    public function test_hanya_sekretariat_yang_bisa_mengakses_dan_menyimpan_profil(): void
    {
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        $this->assertTrue(Gate::forUser($sekretariat)->allows('ubahProfilMasjid'));

        $this->actingAs($sekretariat)
            ->get(PengaturanProfil::getUrl())
            ->assertOk();

        $penggunaDitolak = [
            User::factory()->withRoles(Role::Pimpinan)->create(),
            User::factory()->withRoles(Role::Publikasi)->create(),
            User::factory()->withRoles(Role::Admin)->create(),
            User::factory()->withRoles(Role::Bendahara)->create(),
            User::factory()->withRoles(Role::StafKeuangan)->create(),
            User::factory()->withRoles(Role::PanitiaZakat)->create(),
            User::factory()->withRoles(Role::DataJamaah)->create(),
            User::factory()->withRoles(Role::Inventaris)->create(),
            User::factory()->create(),
        ];

        foreach ($penggunaDitolak as $pengguna) {
            $this->assertFalse(Gate::forUser($pengguna)->allows('ubahProfilMasjid'));

            $this->actingAs($pengguna)
                ->get(PengaturanProfil::getUrl())
                ->assertForbidden();

            Livewire::actingAs($pengguna)
                ->test(PengaturanProfil::class)
                ->assertForbidden();

            try {
                ProfilMasjid::simpan(['alamat' => 'Jl. Palsu'], $pengguna);
                $this->fail('Peran selain Sekretariat tidak boleh menyimpan profil.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        // Bila Gate menolak ubahProfilMasjid, Sekretariat pun ditolak oleh ProfilMasjid::simpan dan halaman pengaturan.
        $tolakUbahProfil = true;
        Gate::before(function (User $user, string $ability) use (&$tolakUbahProfil): ?bool {
            return $tolakUbahProfil && $ability === 'ubahProfilMasjid' ? false : null;
        });

        try {
            $this->actingAs($sekretariat)->get(PengaturanProfil::getUrl())->assertForbidden();
            Livewire::actingAs($sekretariat)->test(PengaturanProfil::class)->assertForbidden();

            try {
                ProfilMasjid::simpan(['alamat' => 'Jl. Ditolak Gate'], $sekretariat);
                $this->fail('ProfilMasjid::simpan harus memakai Gate ubahProfilMasjid.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        } finally {
            $tolakUbahProfil = false;
        }
    }

    public function test_bagian_kosong_hilang_di_halaman_profil_dan_tautan_opsional_tampil(): void
    {
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        Livewire::actingAs($sekretariat)
            ->test(PengaturanProfil::class)
            ->fillForm([
                'alamat' => null,
                'tahun_berdiri' => null,
                'luas_tanah_m2' => null,
                'luas_bangunan_m2' => null,
                'status_tanah' => null,
                'sejarah' => '<p></p>',
                'visi' => null,
                'misi' => '<p>Misi tetap tampil.</p>',
                'tautan_peta' => null,
                'no_wa' => null,
                'email' => null,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $response = $this->get('/about');
        $response->assertOk()
            ->assertSee('Masjid Bukit Palma')
            ->assertSee('Misi')
            ->assertSee('Misi tetap tampil.')
            ->assertDontSee('<dl', false)
            ->assertDontSee('Nama Masjid')
            ->assertDontSee('Alamat')
            ->assertDontSee('Berdiri')
            ->assertDontSee('Luas tanah')
            ->assertDontSee('Luas bangunan')
            ->assertDontSee('Status tanah')
            ->assertDontSee('Sejarah')
            ->assertDontSee('Visi')
            ->assertDontSee('Buka di Google Maps')
            ->assertDontSee('wa.me', false)
            ->assertDontSee('mailto:', false);

        // Tautan Struktur dan Hubungi pengurus tampil ketika route-nya tersedia.
        Route::get('/__uji-struktur', fn (): string => 'ok')->name('struktur');
        Route::get('/__uji-kontak', fn (): string => 'ok')->name('kontak');
        app('router')->getRoutes()->refreshNameLookups();

        $denganRoute = $this->get('/about');
        $denganRoute->assertOk()
            ->assertSee('Struktur')
            ->assertSee('Hubungi pengurus');

        $html = $denganRoute->getContent();
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('struktur'), '/').'")(?=[^>]*wire:navigate)[^>]*>.*?Struktur.*?<\/a>/s',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('kontak'), '/').'")(?=[^>]*wire:navigate)[^>]*>.*?Hubungi pengurus.*?<\/a>/s',
            $html,
        );
    }

    public function test_status_tanah_ada_contoh(): void
    {
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        Livewire::actingAs($sekretariat)
            ->test(PengaturanProfil::class)
            ->assertOk()
            ->assertFormFieldExists('status_tanah')
            ->assertSee('Contoh: Wakaf bersertifikat.');
    }

    public function test_editor_visi_misi_ringkas(): void
    {
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();
        $komponen = Livewire::actingAs($sekretariat)->test(PengaturanProfil::class);

        $ringkas = ['bold', 'italic', 'bulletList', 'orderedList'];
        sort($ringkas);

        foreach (['visi', 'misi'] as $kolom) {
            $komponen->assertFormFieldExists($kolom, function (RichEditor $editor) use ($ringkas): bool {
                $tombol = collect($editor->getToolbarButtons())->flatten()->all();
                sort($tombol);

                $this->assertSame($ringkas, $tombol);
                $this->assertFalse($editor->hasFileAttachments());

                return true;
            });
        }

        $komponen->assertFormFieldExists('sejarah', function (RichEditor $editor): bool {
            $tombol = collect($editor->getToolbarButtons())->flatten()->all();
            $lengkap = [
                'bold',
                'italic',
                'h2',
                'h3',
                'bulletList',
                'orderedList',
                'blockquote',
                'link',
                'undo',
                'redo',
            ];
            sort($lengkap);
            sort($tombol);

            $this->assertSame($lengkap, $tombol);
            $this->assertFalse($editor->hasFileAttachments());

            return true;
        });
    }

    public function test_nomor_wa_tampil(): void
    {
        $this->assertNull(ProfilMasjid::nomorWaTampil());

        Setting::put('profil', ['no_wa' => '0812-0000-0002']);
        $this->assertSame('0812-0000-0002', ProfilMasjid::nomorWaTampil());

        Setting::put('profil', ['no_wa' => '0812345678']);
        $this->assertSame('0812-3456-78', ProfilMasjid::nomorWaTampil());

        Setting::put('profil', ['no_wa' => '08123456789']);
        $this->assertSame('0812-3456-789', ProfilMasjid::nomorWaTampil());

        Setting::put('profil', ['no_wa' => '0812345678901']);
        $this->assertSame('0812-3456-7890-1', ProfilMasjid::nomorWaTampil());

        Setting::put('profil', ['no_wa' => '+65 9123 4567']);
        $tersimpan = ProfilMasjid::ambil()['no_wa'];
        $this->assertSame('+6591234567', $tersimpan);
        $this->assertSame($tersimpan, ProfilMasjid::nomorWaTampil());

        Setting::put('profil', ['no_wa' => '']);
        $this->assertNull(ProfilMasjid::nomorWaTampil());
    }
}

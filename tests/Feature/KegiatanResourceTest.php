<?php

namespace Tests\Feature;

use App\Enums\JenisKegiatan;
use App\Enums\Role;
use App\Filament\Resources\Kegiatan\KegiatanResource;
use App\Filament\Resources\Kegiatan\Pages\CreateKegiatan;
use App\Filament\Resources\Kegiatan\Pages\EditKegiatan;
use App\Filament\Resources\Kegiatan\Pages\ListKegiatan;
use App\Models\Kegiatan;
use App\Models\KegiatanLibur;
use App\Models\Setting;
use App\Models\User;
use App\Support\JadwalKegiatan;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class KegiatanResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $sekretariat;

    private User $publikasi;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));
        Setting::put('jadwal_sholat.koreksi', [
            'subuh' => 0,
            'terbit' => 0,
            'dzuhur' => 0,
            'ashar' => 0,
            'maghrib' => 0,
            'isya' => 0,
        ]);

        $this->sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();
        $this->publikasi = User::factory()->withRoles(Role::Publikasi)->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_sekretariat_dan_publikasi_membuat_kegiatan_sekali(): void
    {
        $this->assertSame('Konten', KegiatanResource::getNavigationGroup());
        $this->assertSame('Kegiatan', KegiatanResource::getNavigationLabel());
        $this->assertSame('Kegiatan', KegiatanResource::getModelLabel());
        $this->assertSame('Kegiatan', KegiatanResource::getPluralModelLabel());
        $this->assertSame('kegiatan', KegiatanResource::getSlug());
        $this->assertArrayHasKey('index', KegiatanResource::getPages());
        $this->assertArrayHasKey('create', KegiatanResource::getPages());
        $this->assertArrayHasKey('edit', KegiatanResource::getPages());
        $this->assertArrayNotHasKey('view', KegiatanResource::getPages());

        $this->actingAs($this->sekretariat)
            ->get(KegiatanResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Kegiatan');

        $this->actingAs($this->sekretariat)
            ->get(KegiatanResource::getUrl('create'))
            ->assertOk()
            ->assertSee('Masjid Bukit Palma')
            ->assertSee('Pakai akun Google masjid. Siapa pun yang punya tautan bisa melihat semua foto di album.');

        Livewire::actingAs($this->sekretariat)
            ->test(CreateKegiatan::class)
            ->fillForm([
                'judul' => 'Kajian Akbar Desember',
                'jenis' => JenisKegiatan::Kajian->value,
                'pemateri' => 'Ustadz Fulan',
                'tema' => 'Menyambut Bulan Mulia',
                'tempat' => 'Masjid Bukit Palma',
                'mode_waktu' => 'jam',
                'jam' => '09:00',
                'rutin' => false,
                'mulai' => '2026-12-12',
                'keterangan' => "Hadirilah bersama keluarga.\nTerbuka untuk umum.",
                'tautan_album' => 'https://photos.app.goo.gl/abc123',
                'tampil' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect();

        $sekali = Kegiatan::query()->where('judul', 'Kajian Akbar Desember')->firstOrFail();
        $this->assertSame('kajian-akbar-desember', $sekali->slug);
        $this->assertSame(JenisKegiatan::Kajian, $sekali->jenis);
        $this->assertSame('Ustadz Fulan', $sekali->pemateri);
        $this->assertSame('Menyambut Bulan Mulia', $sekali->tema);
        $this->assertSame('Masjid Bukit Palma', $sekali->tempat);
        $this->assertFalse($sekali->rutin);
        $this->assertSame('2026-12-12', $sekali->mulai->format('Y-m-d'));
        $this->assertNull($sekali->sampai);
        $this->assertNull($sekali->hari);
        $this->assertNull($sekali->pekan);
        $this->assertSame('09:00', $sekali->jam);
        $this->assertNull($sekali->badal);
        $this->assertSame("Hadirilah bersama keluarga.\nTerbuka untuk umum.", $sekali->keterangan);
        $this->assertSame('https://photos.app.goo.gl/abc123', $sekali->tautan_album);
        $this->assertTrue($sekali->tampil);

        // Publikasi membuat Kegiatan sekali dengan waktu ba'da sholat.
        Livewire::actingAs($this->publikasi)
            ->test(CreateKegiatan::class)
            ->fillForm([
                'judul' => 'Buka Bersama Warga',
                'jenis' => JenisKegiatan::Sosial->value,
                'mode_waktu' => 'badal',
                'badal' => 'maghrib',
                'rutin' => false,
                'mulai' => '2026-12-20',
                'tampil' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $sosial = Kegiatan::query()->where('judul', 'Buka Bersama Warga')->firstOrFail();
        $this->assertSame(JenisKegiatan::Sosial, $sosial->jenis);
        $this->assertNull($sosial->pemateri);
        $this->assertNull($sosial->tema);
        $this->assertNull($sosial->jam);
        $this->assertSame('maghrib', $sosial->badal);
    }

    public function test_buat_rutin_beberapa_hari_pekan_ke_n_dan_pratinjau(): void
    {
        $komponen = Livewire::actingAs($this->sekretariat)
            ->test(CreateKegiatan::class)
            ->fillForm([
                'judul' => 'Kajian Subuh Rutin',
                'jenis' => JenisKegiatan::Kajian->value,
                'pemateri' => 'Ustadz Fulan',
                'rutin' => true,
                'hari' => [1, 4],
                'mode_pekan' => 'semua',
                'mode_waktu' => 'jam',
                'jam' => '05:30',
            ])
            ->assertFormSet(['mulai' => '2026-11-25'])
            ->assertSee('Setiap Senin dan Kamis pukul 05.30')
            ->assertSee('Berikutnya: Kamis, 26 November 2026 pukul 05.30');

        // Ubah ke pekan ke-2 dan ke-4 serta ba'da Subuh, pastikan pratinjau ikut berubah dan memakai Ahad.
        $komponen
            ->fillForm([
                'hari' => [7],
                'mode_pekan' => 'pilihan',
                'pekan' => [2, 4],
                'mode_waktu' => 'badal',
                'badal' => 'subuh',
            ])
            ->assertSee("Ahad pekan ke-2 dan ke-4 ba'da Subuh")
            ->assertSee('Berikutnya: Ahad, 13 Desember 2026')
            ->assertDontSee('Minggu')
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $pekan = Kegiatan::query()->where('judul', 'Kajian Subuh Rutin')->firstOrFail();
        $this->assertTrue($pekan->rutin);
        $this->assertSame([7], $pekan->hari);
        $this->assertSame([2, 4], $pekan->pekan);
        $this->assertSame('2026-11-25', $pekan->mulai->format('Y-m-d'));
        $this->assertNull($pekan->sampai);
        $this->assertNull($pekan->jam);
        $this->assertSame('subuh', $pekan->badal);

        // Rutin beberapa hari setiap pekan dengan tanggal sampai.
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKegiatan::class)
            ->fillForm([
                'judul' => 'Tahsin Malam',
                'jenis' => JenisKegiatan::Lainnya->value,
                'rutin' => true,
                'hari' => [1, 3, 5],
                'mode_pekan' => 'semua',
                'mulai' => '2026-11-25',
                'sampai' => '2027-01-31',
                'mode_waktu' => 'jam',
                'jam' => '19:30',
            ])
            ->assertSee('Setiap Senin, Rabu, dan Jumat pukul 19.30 sampai 31 Januari 2027')
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $beberapaHari = Kegiatan::query()->where('judul', 'Tahsin Malam')->firstOrFail();
        $this->assertSame([1, 3, 5], $beberapaHari->hari);
        $this->assertNull($beberapaHari->pekan);
        $this->assertSame('2027-01-31', $beberapaHari->sampai?->format('Y-m-d'));
    }

    public function test_jam_dan_bada_saling_mengosongkan_serta_kolom_tak_berlaku_null(): void
    {
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKegiatan::class)
            ->fillForm([
                'mode_waktu' => 'jam',
                'jam' => '05:30',
            ])
            ->fillForm([
                'mode_waktu' => 'badal',
            ])
            ->assertFormSet(['jam' => null])
            ->fillForm([
                'badal' => 'subuh',
            ])
            ->fillForm([
                'mode_waktu' => 'jam',
            ])
            ->assertFormSet(['badal' => null]);

        // Mengubah kegiatan ba'da sholat menjadi jam, dan rutin menjadi sekali.
        $kegiatan = Kegiatan::factory()->rutin([7], [2, 4])->create([
            'judul' => 'Kajian Dwi Pekan',
            'jenis' => JenisKegiatan::Kajian,
            'mulai' => '2026-11-01',
            'sampai' => '2027-03-31',
            'jam' => null,
            'badal' => 'subuh',
        ]);

        Livewire::actingAs($this->sekretariat)
            ->test(EditKegiatan::class, ['record' => $kegiatan->getRouteKey()])
            ->assertOk()
            ->assertFormSet([
                'mode_waktu' => 'badal',
                'badal' => 'subuh',
                'jam' => null,
                'rutin' => true,
                'mode_pekan' => 'pilihan',
                'pekan' => [2, 4],
            ])
            ->fillForm([
                'mode_waktu' => 'jam',
                'jam' => '19:30',
                'rutin' => false,
                'mulai' => '2026-12-05',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $kegiatan->refresh();
        $this->assertSame('19:30', $kegiatan->jam);
        $this->assertNull($kegiatan->badal);
        $this->assertFalse($kegiatan->rutin);
        $this->assertNull($kegiatan->hari);
        $this->assertNull($kegiatan->pekan);
        $this->assertNull($kegiatan->sampai);

        // Mengubah pekan pilihan ke setiap pekan mengosongkan kolom pekan.
        $rutinPekan = Kegiatan::factory()->rutin([5], [1, 3])->create([
            'mulai' => '2026-11-01',
            'jam' => '19:00',
            'badal' => null,
        ]);

        Livewire::actingAs($this->sekretariat)
            ->test(EditKegiatan::class, ['record' => $rutinPekan->getRouteKey()])
            ->fillForm([
                'mode_pekan' => 'semua',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($rutinPekan->fresh()->pekan);

        // Nilai kolom tak berlaku yang disuntikkan ke form tetap disimpan null di server.
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKegiatan::class)
            ->fillForm([
                'judul' => 'Sekali Bersih',
                'jenis' => JenisKegiatan::Sosial->value,
                'pemateri' => 'Harusnya Hilang',
                'tema' => 'Harusnya Hilang',
                'rutin' => false,
                'mulai' => '2026-12-01',
                'sampai' => '2026-12-31',
                'hari' => [1, 2],
                'pekan' => [1],
                'mode_waktu' => 'badal',
                'jam' => '05:30',
                'badal' => 'subuh',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $bersih = Kegiatan::query()->where('judul', 'Sekali Bersih')->firstOrFail();
        $this->assertNull($bersih->pemateri);
        $this->assertNull($bersih->tema);
        $this->assertNull($bersih->sampai);
        $this->assertNull($bersih->hari);
        $this->assertNull($bersih->pekan);
        $this->assertNull($bersih->jam);
        $this->assertSame('subuh', $bersih->badal);
    }

    public function test_validasi_server_hari_pekan_waktu_sampai_dan_keterangan(): void
    {
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKegiatan::class)
            ->fillForm([
                'judul' => 'Rutin Tanpa Hari',
                'jenis' => JenisKegiatan::Sosial->value,
                'rutin' => true,
                'hari' => [],
                'mode_pekan' => 'pilihan',
                'pekan' => [],
                'mulai' => '2026-12-10',
                'sampai' => '2026-12-09',
                'mode_waktu' => 'jam',
                'jam' => null,
                'keterangan' => str_repeat('a', 2001),
            ])
            ->call('create')
            ->assertHasFormErrors([
                'hari',
                'pekan',
                'sampai',
                'jam',
                'keterangan' => 'max',
            ]);

        Livewire::actingAs($this->sekretariat)
            ->test(CreateKegiatan::class)
            ->fillForm([
                'judul' => 'Badal Tidak Sah',
                'jenis' => JenisKegiatan::Sosial->value,
                'rutin' => false,
                'mulai' => '2026-12-10',
                'mode_waktu' => 'badal',
                'badal' => 'terbit',
            ])
            ->call('create')
            ->assertHasFormErrors(['badal']);

        $this->assertSame(0, Kegiatan::query()->count());
    }

    public function test_pemateri_dan_tema_hilang_bila_bukan_kajian(): void
    {
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKegiatan::class)
            ->assertFormFieldHidden('pemateri')
            ->assertFormFieldHidden('tema')
            ->fillForm([
                'jenis' => JenisKegiatan::Kajian->value,
            ])
            ->assertFormFieldVisible('pemateri')
            ->assertFormFieldVisible('tema')
            ->fillForm([
                'pemateri' => 'Ustadz Fulan',
                'tema' => 'Tazkiyatun Nafs',
                'jenis' => JenisKegiatan::Sosial->value,
            ])
            ->assertFormFieldHidden('pemateri')
            ->assertFormFieldHidden('tema')
            ->assertFormSet([
                'pemateri' => null,
                'tema' => null,
            ]);

        $kajian = Kegiatan::factory()->create([
            'judul' => 'Kajian Awal',
            'jenis' => JenisKegiatan::Kajian,
            'pemateri' => 'Ustadz Awal',
            'tema' => 'Tema Awal',
        ]);

        Livewire::actingAs($this->sekretariat)
            ->test(EditKegiatan::class, ['record' => $kajian->getRouteKey()])
            ->fillForm([
                'jenis' => JenisKegiatan::HariBesar->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $kajian->refresh();
        $this->assertSame(JenisKegiatan::HariBesar, $kajian->jenis);
        $this->assertNull($kajian->pemateri);
        $this->assertNull($kajian->tema);
    }

    public function test_tautan_album_salah_ditolak(): void
    {
        foreach ([
            'https://photos.google.com.evil.test/album',
            'http://photos.app.goo.gl/abc',
            'javascript:alert(1)',
            'https://user@drive.google.com/drive/folders/123',
            'bukan-tautan',
        ] as $tautanSalah) {
            Livewire::actingAs($this->sekretariat)
                ->test(CreateKegiatan::class)
                ->fillForm([
                    'judul' => 'Kegiatan Album Salah',
                    'jenis' => JenisKegiatan::Sosial->value,
                    'rutin' => false,
                    'mulai' => '2026-12-12',
                    'mode_waktu' => 'jam',
                    'jam' => '08:00',
                    'tautan_album' => $tautanSalah,
                ])
                ->call('create')
                ->assertHasFormErrors(['tautan_album'])
                ->assertHasNoFormErrors(['judul', 'jenis', 'rutin', 'mulai', 'jam'])
                ->assertSee('Tautan album harus dari Google Photos atau Google Drive.');
        }

        $this->assertSame(0, Kegiatan::query()->count());
    }

    public function test_gambar_tersimpan_webp_dan_galat_menjadi_pesan_validasi(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        Livewire::actingAs($this->sekretariat)
            ->test(CreateKegiatan::class)
            ->fillForm([
                'judul' => 'Kajian Poster Besar',
                'jenis' => JenisKegiatan::Kajian->value,
                'pemateri' => 'Ustadz Fulan',
                'rutin' => false,
                'mulai' => '2026-12-12',
                'mode_waktu' => 'jam',
                'jam' => '08:00',
                'gambar' => UploadedFile::fake()->image('poster.jpg', 2000, 1000),
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $besar = Kegiatan::query()->where('judul', 'Kajian Poster Besar')->firstOrFail();
        $this->assertNotNull($besar->gambar);
        $this->assertMatchesRegularExpression('/^kegiatan\/[A-Za-z0-9]{40}\.webp$/', $besar->gambar);
        Storage::disk('local')->assertExists($besar->gambar);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $infoBesar = getimagesizefromstring(Storage::disk('local')->get($besar->gambar));
        $this->assertIsArray($infoBesar);
        $this->assertSame(1600, $infoBesar[0]);
        $this->assertSame(800, $infoBesar[1]);
        $this->assertSame(IMAGETYPE_WEBP, $infoBesar[2]);

        // Gambar kecil tidak diperbesar.
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKegiatan::class)
            ->fillForm([
                'judul' => 'Kajian Poster Kecil',
                'jenis' => JenisKegiatan::Sosial->value,
                'rutin' => false,
                'mulai' => '2026-12-13',
                'mode_waktu' => 'jam',
                'jam' => '08:00',
                'gambar' => UploadedFile::fake()->image('kecil.png', 600, 400),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $kecil = Kegiatan::query()->where('judul', 'Kajian Poster Kecil')->firstOrFail();
        $infoKecil = getimagesizefromstring(Storage::disk('local')->get($kecil->gambar));
        $this->assertIsArray($infoKecil);
        $this->assertSame(600, $infoKecil[0]);
        $this->assertSame(400, $infoKecil[1]);
        $this->assertSame(IMAGETYPE_WEBP, $infoKecil[2]);

        // Gambar PNG dengan header sah namun data rusak menjadi error validasi, bukan 500.
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKegiatan::class)
            ->fillForm([
                'judul' => 'Poster Rusak',
                'jenis' => JenisKegiatan::Sosial->value,
                'rutin' => false,
                'mulai' => '2026-12-14',
                'mode_waktu' => 'jam',
                'jam' => '08:00',
                'gambar' => UploadedFile::fake()->createWithContent('rusak.png', $this->buatHeaderPng(100, 100).'data-korup'),
            ])
            ->call('create')
            ->assertHasFormErrors(['gambar'])
            ->assertSee('Berkas bukan gambar JPG, PNG, atau WebP yang bisa dibaca.');

        // Gambar > 24 megapiksel menjadi error validasi.
        $iend = pack('N', 0).'IEND'.pack('N', crc32('IEND'));
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKegiatan::class)
            ->fillForm([
                'judul' => 'Poster Raksasa',
                'jenis' => JenisKegiatan::Sosial->value,
                'rutin' => false,
                'mulai' => '2026-12-15',
                'mode_waktu' => 'jam',
                'jam' => '08:00',
                'gambar' => UploadedFile::fake()->createWithContent('raksasa.png', $this->buatHeaderPng(5000, 5000).$iend),
            ])
            ->call('create')
            ->assertHasFormErrors(['gambar'])
            ->assertSee('Gambar terlalu besar. Paling besar 24 megapiksel.');

        // Berkas non-gambar ditolak.
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKegiatan::class)
            ->fillForm([
                'judul' => 'Poster PDF',
                'jenis' => JenisKegiatan::Sosial->value,
                'rutin' => false,
                'mulai' => '2026-12-16',
                'mode_waktu' => 'jam',
                'jam' => '08:00',
                'gambar' => UploadedFile::fake()->create('poster.pdf', 100, 'application/pdf'),
            ])
            ->call('create')
            ->assertHasFormErrors(['gambar']);

        // Path palsu di state Livewire ditolak preventFilePathTampering().
        Storage::disk('local')->put('bukti-donasi/rahasia.jpg', 'rahasia');
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKegiatan::class)
            ->fillForm([
                'judul' => 'Poster Path Palsu',
                'jenis' => JenisKegiatan::Sosial->value,
                'rutin' => false,
                'mulai' => '2026-12-17',
                'mode_waktu' => 'jam',
                'jam' => '08:00',
                'gambar' => ['palsu' => 'bukti-donasi/rahasia.jpg'],
            ])
            ->call('create');

        $pathPalsu = Kegiatan::query()->where('judul', 'Poster Path Palsu')->first();
        $this->assertNotSame('bukti-donasi/rahasia.jpg', $pathPalsu?->gambar);

        // Hapus lewat tabel meminta konfirmasi dan menghapus gambar permanen.
        $pathGambarHapus = $besar->gambar;
        Livewire::actingAs($this->sekretariat)
            ->test(ListKegiatan::class)
            ->mountAction(TestAction::make('delete')->table($besar))
            ->assertMountedActionModalSee('Kegiatan dan gambarnya dihapus permanen.')
            ->callMountedAction()
            ->assertNotified();

        $this->assertDatabaseMissing('kegiatan', ['id' => $besar->id]);
        Storage::disk('local')->assertMissing($pathGambarHapus);

        // Hapus lewat halaman Edit juga menampilkan konfirmasi yang sama.
        $pathGambarKecil = $kecil->gambar;
        Livewire::actingAs($this->sekretariat)
            ->test(EditKegiatan::class, ['record' => $kecil->getRouteKey()])
            ->mountAction('delete')
            ->assertMountedActionModalSee('Kegiatan dan gambarnya dihapus permanen.')
            ->callMountedAction()
            ->assertNotified();

        $this->assertDatabaseMissing('kegiatan', ['id' => $kecil->id]);
        Storage::disk('local')->assertMissing($pathGambarKecil);
    }

    public function test_tabel_kolom_filter_akan_datang_sudah_lewat_dan_jenis(): void
    {
        // Sekarang 2026-11-25 10:00:00 (Rabu).
        $sekaliDatang = Kegiatan::factory()->create([
            'judul' => 'Kajian Pekan Depan',
            'jenis' => JenisKegiatan::Kajian,
            'rutin' => false,
            'mulai' => '2026-12-01',
            'jam' => '08:00',
        ]);
        $hariIniMasihBerlangsung = Kegiatan::factory()->create([
            'judul' => 'Dhuha Hari Ini',
            'jenis' => JenisKegiatan::Kajian,
            'rutin' => false,
            'mulai' => '2026-11-25',
            'jam' => '09:00',
        ]);
        $hariIniSudahLewat = Kegiatan::factory()->create([
            'judul' => 'Subuh Hari Ini Lewat',
            'jenis' => JenisKegiatan::Sosial,
            'rutin' => false,
            'mulai' => '2026-11-25',
            'jam' => '07:00',
        ]);
        $sekaliLewat = Kegiatan::factory()->create([
            'judul' => 'Bakti Sosial Kemarin',
            'jenis' => JenisKegiatan::Sosial,
            'rutin' => false,
            'mulai' => '2026-11-20',
            'jam' => '08:00',
        ]);
        $rutinDatang = Kegiatan::factory()->rutin([7])->create([
            'judul' => 'Kajian Ahad Rutin',
            'jenis' => JenisKegiatan::Kajian,
            'mulai' => '2026-11-01',
            'jam' => null,
            'badal' => 'subuh',
        ]);
        $rutinLewat = Kegiatan::factory()->rutin([7])->create([
            'judul' => 'Kajian Rutin Selesai',
            'jenis' => JenisKegiatan::Lainnya,
            'mulai' => '2026-10-01',
            'sampai' => '2026-11-22',
            'jam' => '05:30',
        ]);

        Livewire::actingAs($this->sekretariat)
            ->test(ListKegiatan::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$sekaliDatang, $hariIniMasihBerlangsung, $rutinDatang])
            ->assertCanNotSeeTableRecords([$hariIniSudahLewat, $sekaliLewat, $rutinLewat])
            ->assertSee("Setiap Ahad ba'da Subuh")
            ->assertSee('Ahad, 29 November 2026')
            ->assertDontSee('Minggu')
            ->filterTable('jenis', JenisKegiatan::Sosial->value)
            ->assertCanNotSeeTableRecords([$sekaliDatang, $hariIniMasihBerlangsung, $rutinDatang])
            ->removeTableFilter('jenis')
            ->filterTable('jadwal_status', 'sudah_lewat')
            ->assertCanSeeTableRecords([$hariIniSudahLewat, $sekaliLewat, $rutinLewat])
            ->assertCanNotSeeTableRecords([$sekaliDatang, $hariIniMasihBerlangsung, $rutinDatang])
            ->filterTable('jenis', JenisKegiatan::Sosial->value)
            ->assertCanSeeTableRecords([$hariIniSudahLewat, $sekaliLewat])
            ->assertCanNotSeeTableRecords([$rutinLewat]);
    }

    public function test_liburkan_dan_batalkan_libur_lewat_aksi(): void
    {
        $sekali = Kegiatan::factory()->create([
            'judul' => 'Acara Sekali',
            'rutin' => false,
            'mulai' => '2026-11-29',
            'jam' => '08:00',
        ]);

        $rutin = Kegiatan::factory()->rutin([7])->create([
            'judul' => 'Kajian Ahad Pagi',
            'mulai' => '2026-11-01',
            'jam' => '05:30',
            'badal' => null,
        ]);

        $rutinLiburLampau = Kegiatan::factory()->rutin([3])->create([
            'judul' => 'Kajian Rabu Malam',
            'mulai' => '2026-11-01',
            'jam' => '19:30',
            'badal' => null,
        ]);
        KegiatanLibur::create([
            'kegiatan_id' => $rutinLiburLampau->id,
            'tanggal' => '2026-11-18',
            'alasan' => 'Libur minggu lalu',
        ]);

        Livewire::actingAs($this->sekretariat)
            ->test(ListKegiatan::class)
            ->assertActionHidden(TestAction::make('liburkan')->table($sekali))
            ->assertActionHidden(TestAction::make('batalkanLibur')->table($sekali))
            ->assertActionVisible(TestAction::make('liburkan')->table($rutin))
            ->assertActionHidden(TestAction::make('batalkanLibur')->table($rutin))
            ->assertActionHidden(TestAction::make('batalkanLibur')->table($rutinLiburLampau))
            ->mountAction(TestAction::make('liburkan')->table($rutin))
            ->assertFormFieldExists('tanggal', function (Select $select): bool {
                $opsi = $select->getOptions();
                $this->assertCount(8, $opsi);
                $this->assertSame(
                    [
                        '2026-11-29',
                        '2026-12-06',
                        '2026-12-13',
                        '2026-12-20',
                        '2026-12-27',
                        '2027-01-03',
                        '2027-01-10',
                        '2027-01-17',
                    ],
                    array_keys($opsi),
                );
                $this->assertStringStartsWith('Ahad,', $opsi['2026-11-29']);
                $this->assertStringNotContainsString('Minggu', $opsi['2026-11-29']);

                return true;
            })
            ->fillForm([
                'tanggal' => '2026-11-29',
                'alasan' => 'Renovasi aula',
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertActionVisible(TestAction::make('batalkanLibur')->table($rutin));

        $this->assertDatabaseHas('kegiatan_libur', [
            'kegiatan_id' => $rutin->id,
            'tanggal' => '2026-11-29',
            'alasan' => 'Renovasi aula',
        ]);

        // Setelah 2026-11-29 diliburkan, berikutnya melompat ke 2026-12-06.
        $this->assertSame('2026-12-06 05:30', JadwalKegiatan::berikutnya($rutin)?->mulai->format('Y-m-d H:i'));

        Livewire::actingAs($this->publikasi)
            ->test(ListKegiatan::class)
            ->assertActionVisible(TestAction::make('batalkanLibur')->table($rutin))
            ->callAction(TestAction::make('batalkanLibur')->table($rutin), data: [
                'tanggal' => '2026-11-29',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertActionHidden(TestAction::make('batalkanLibur')->table($rutin));

        $this->assertDatabaseMissing('kegiatan_libur', [
            'kegiatan_id' => $rutin->id,
            'tanggal' => '2026-11-29',
        ]);
    }

    public function test_pimpinan_hanya_melihat(): void
    {
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $kegiatan = Kegiatan::factory()->rutin([7])->create([
            'judul' => 'Kajian Terlihat Pimpinan',
            'mulai' => '2026-11-01',
            'jam' => '05:30',
        ]);
        KegiatanLibur::create([
            'kegiatan_id' => $kegiatan->id,
            'tanggal' => '2026-11-29',
            'alasan' => 'Renovasi',
        ]);

        $this->actingAs($pimpinan)
            ->get(KegiatanResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Kajian Terlihat Pimpinan');

        $this->actingAs($pimpinan)
            ->get(KegiatanResource::getUrl('create'))
            ->assertForbidden();

        $this->actingAs($pimpinan)
            ->get(KegiatanResource::getUrl('edit', ['record' => $kegiatan]))
            ->assertForbidden();

        $komponen = Livewire::actingAs($pimpinan)
            ->test(ListKegiatan::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$kegiatan])
            ->assertActionHidden('create')
            ->assertActionHidden(TestAction::make('edit')->table($kegiatan))
            ->assertActionHidden(TestAction::make('delete')->table($kegiatan))
            ->assertActionHidden(TestAction::make('liburkan')->table($kegiatan))
            ->assertActionHidden(TestAction::make('batalkanLibur')->table($kegiatan));

        foreach (['liburkan', 'batalkanLibur', 'delete'] as $namaAksi) {
            try {
                $komponen->call('mountAction', $namaAksi, [], [
                    'table' => true,
                    'recordKey' => (string) $kegiatan->getKey(),
                ]);
            } catch (AuthorizationException) {
            }

            $this->assertSame([], $komponen->get('mountedActions'));
        }

        Livewire::actingAs($pimpinan)->test(CreateKegiatan::class)->assertForbidden();
        Livewire::actingAs($pimpinan)->test(EditKegiatan::class, ['record' => $kegiatan->getRouteKey()])->assertForbidden();
    }

    public function test_peran_lain_403(): void
    {
        $kegiatan = Kegiatan::factory()->create();

        $penggunaDitolak = [
            User::factory()->withRoles(Role::Admin)->create(),
            User::factory()->withRoles(Role::Bendahara)->create(),
            User::factory()->withRoles(Role::StafKeuangan)->create(),
            User::factory()->withRoles(Role::PanitiaZakat)->create(),
            User::factory()->withRoles(Role::DataJamaah)->create(),
            User::factory()->withRoles(Role::Inventaris)->create(),
            User::factory()->create(),
        ];

        foreach ($penggunaDitolak as $pengguna) {
            $this->actingAs($pengguna)
                ->get(KegiatanResource::getUrl('index'))
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->get(KegiatanResource::getUrl('create'))
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->get(KegiatanResource::getUrl('edit', ['record' => $kegiatan]))
                ->assertForbidden();

            Livewire::actingAs($pengguna)->test(ListKegiatan::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(CreateKegiatan::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(EditKegiatan::class, ['record' => $kegiatan->getRouteKey()])->assertForbidden();
        }
    }

    public function test_edit_jadwal_panel_membersihkan_libur_mendatang_dan_filter_sisa_libur(): void
    {
        $kegiatan = Kegiatan::factory()->rutin([5, 7])->create([
            'judul' => 'Kajian Dwi Hari',
            'mulai' => '2026-11-01',
            'sampai' => '2026-11-29',
            'jam' => '05:30',
            'badal' => null,
        ]);

        KegiatanLibur::create([
            'kegiatan_id' => $kegiatan->id,
            'tanggal' => '2026-11-20',
            'alasan' => 'Libur lampau',
        ]);
        KegiatanLibur::create([
            'kegiatan_id' => $kegiatan->id,
            'tanggal' => '2026-11-27',
            'alasan' => 'Libur Jumat',
        ]);
        KegiatanLibur::create([
            'kegiatan_id' => $kegiatan->id,
            'tanggal' => '2026-11-29',
            'alasan' => 'Libur Ahad',
        ]);

        // Ubah ke hanya Ahad: 2026-11-27 terhapus, 2026-11-29 dan lampau tetap.
        Livewire::actingAs($this->sekretariat)
            ->test(EditKegiatan::class, ['record' => $kegiatan->getRouteKey()])
            ->fillForm(['hari' => [7]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseMissing('kegiatan_libur', ['kegiatan_id' => $kegiatan->id, 'tanggal' => '2026-11-27']);
        $this->assertDatabaseHas('kegiatan_libur', ['kegiatan_id' => $kegiatan->id, 'tanggal' => '2026-11-29']);
        $this->assertDatabaseHas('kegiatan_libur', ['kegiatan_id' => $kegiatan->id, 'tanggal' => '2026-11-20']);

        // Satu-satunya tanggal tersisa (2026-11-29) adalah Libur: tetap di filter Akan datang, tidak di Sudah lewat.
        Livewire::actingAs($this->sekretariat)
            ->test(ListKegiatan::class)
            ->assertCanSeeTableRecords([$kegiatan])
            ->filterTable('jadwal_status', 'sudah_lewat')
            ->assertCanNotSeeTableRecords([$kegiatan]);

        // Ubah rutin -> sekali: semua Libur mendatang terhapus, lampau tetap.
        Livewire::actingAs($this->sekretariat)
            ->test(EditKegiatan::class, ['record' => $kegiatan->getRouteKey()])
            ->fillForm([
                'rutin' => false,
                'mulai' => '2026-12-06',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseMissing('kegiatan_libur', ['kegiatan_id' => $kegiatan->id, 'tanggal' => '2026-11-29']);
        $this->assertDatabaseHas('kegiatan_libur', ['kegiatan_id' => $kegiatan->id, 'tanggal' => '2026-11-20']);
    }

    public function test_opsi_ahad_dan_bantuan_tampil_pada_form_kegiatan(): void
    {
        $this->actingAs($this->sekretariat)
            ->get(KegiatanResource::getUrl('create'))
            ->assertOk()
            ->assertSee('Bila dimatikan, Kegiatan tidak tampil di halaman publik.');

        Livewire::actingAs($this->sekretariat)
            ->test(CreateKegiatan::class)
            ->fillForm(['rutin' => true])
            ->assertSee('Ahad')
            ->assertFormFieldExists('hari', function (ToggleButtons $field): bool {
                $this->assertSame([
                    1 => 'Sen',
                    2 => 'Sel',
                    3 => 'Rab',
                    4 => 'Kam',
                    5 => 'Jum',
                    6 => 'Sab',
                    7 => 'Ahad',
                ], $field->getOptions());

                return true;
            });
    }

    public function test_jenis_kegiatan_baru_bawaan_lainnya(): void
    {
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKegiatan::class)
            ->assertFormSet(['jenis' => 'lainnya'])
            ->assertFormFieldExists('tempat', fn (TextInput $field): bool => $field->getPlaceholder() === 'Contoh: Aula lantai 2')
            ->assertSee('Kosongkan bila di masjid.')
            ->fillForm([
                'judul' => 'Kerja Bakti Masjid',
                'mulai' => '2026-12-12',
                'jam' => '07:00',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $kegiatan = Kegiatan::query()->where('judul', 'Kerja Bakti Masjid')->firstOrFail();
        $this->assertSame(JenisKegiatan::Lainnya, $kegiatan->jenis);
    }

    public function test_modal_liburkan_dijelaskan(): void
    {
        $rutin = Kegiatan::factory()->rutin([7])->create([
            'judul' => 'Kajian Ahad Pagi',
            'mulai' => '2026-11-01',
            'jam' => '05:30',
            'badal' => null,
        ]);
        KegiatanLibur::create([
            'kegiatan_id' => $rutin->id,
            'tanggal' => '2026-11-29',
            'alasan' => 'Renovasi',
        ]);

        Livewire::actingAs($this->sekretariat)
            ->test(ListKegiatan::class)
            ->assertActionExists(
                TestAction::make('liburkan')->table($rutin),
                fn (Action $action): bool => $action->getModalDescription() === 'Tanggal yang dipilih tampil sebagai Libur di jadwal publik. Tanggal lain tetap berjalan seperti biasa.',
            )
            ->assertActionExists(
                TestAction::make('batalkanLibur')->table($rutin),
                fn (Action $action): bool => $action->getModalDescription() === 'Tanggal yang dipilih kembali tampil sebagai jadwal biasa.',
            );
    }

    public function test_aksi_jarang_di_menu_titik_tiga(): void
    {
        $kegiatan = Kegiatan::factory()->rutin([7])->create([
            'judul' => 'Kajian Ahad',
            'mulai' => '2026-11-01',
            'jam' => '05:30',
            'badal' => null,
        ]);

        $komponen = Livewire::actingAs($this->sekretariat)
            ->test(ListKegiatan::class)
            ->assertTableColumnExists('judul', fn (TextColumn $column): bool => $column->getVisibleFrom() === null, $kegiatan)
            ->assertTableColumnExists('berikutnya', fn (TextColumn $column): bool => $column->getVisibleFrom() === null, $kegiatan)
            ->assertTableColumnExists('jenis', fn (TextColumn $column): bool => $column->getVisibleFrom() === 'md', $kegiatan)
            ->assertTableColumnExists('jadwal', fn (TextColumn $column): bool => $column->getVisibleFrom() === 'md', $kegiatan);

        $recordActions = array_values($komponen->instance()->getTable()->getRecordActions());
        $this->assertCount(2, $recordActions);
        $this->assertInstanceOf(EditAction::class, $recordActions[0]);
        $this->assertSame('edit', $recordActions[0]->getName());
        $this->assertInstanceOf(ActionGroup::class, $recordActions[1]);
        $this->assertSame(
            ['liburkan', 'batalkanLibur', 'delete'],
            array_keys($recordActions[1]->getFlatActions()),
        );
    }

    private function buatHeaderPng(int $lebar, int $tinggi): string
    {
        $ihdrData = pack('NNCCCCC', $lebar, $tinggi, 8, 2, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n"
            .pack('N', 13)
            .'IHDR'
            .$ihdrData
            .pack('N', crc32('IHDR'.$ihdrData));
    }
}

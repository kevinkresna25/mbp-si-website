<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\Kabar\KabarResource;
use App\Filament\Resources\Kabar\Pages\CreateKabar;
use App\Filament\Resources\Kabar\Pages\EditKabar;
use App\Filament\Resources\Kabar\Pages\ListKabar;
use App\Filament\Resources\Kabar\Schemas\KabarForm;
use App\Models\Kabar;
use App\Models\User;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class KabarResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $sekretariat;

    private User $publikasi;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $this->sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();
        $this->publikasi = User::factory()->withRoles(Role::Publikasi)->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_sekretariat_dan_publikasi_membuat_dan_mengubah_kabar(): void
    {
        $this->assertSame('Konten', KabarResource::getNavigationGroup());
        $this->assertSame('Kabar', KabarResource::getNavigationLabel());
        $this->assertSame('Kabar', KabarResource::getModelLabel());
        $this->assertSame('Kabar', KabarResource::getPluralModelLabel());
        $this->assertSame('kabar', KabarResource::getSlug());
        $this->assertArrayHasKey('index', KabarResource::getPages());
        $this->assertArrayHasKey('create', KabarResource::getPages());
        $this->assertArrayHasKey('edit', KabarResource::getPages());
        $this->assertArrayNotHasKey('view', KabarResource::getPages());

        $this->actingAs($this->sekretariat)
            ->get(KabarResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Kabar');

        $this->actingAs($this->sekretariat)
            ->get(KabarResource::getUrl('create'))
            ->assertOk()
            ->assertSee('Tampilkan paling atas di beranda sampai tanggal')
            ->assertSee('Kosongkan bila tidak perlu.')
            ->assertDontSee('Sematkan di urutan teratas beranda sampai')
            ->assertDontSee('Kabar terbaru tetap tampil di beranda.')
            ->assertSee('Bila dimatikan, Kabar tidak tampil di halaman publik.')
            ->assertDontSee('Tampilkan di beranda sampai')
            ->assertSee('Pakai akun Google masjid. Siapa pun yang punya tautan bisa melihat semua foto di album.');

        Livewire::actingAs($this->sekretariat)
            ->test(CreateKabar::class)
            ->assertFormFieldExists('isi', function (RichEditor $editor): bool {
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
            })
            ->fillForm([
                'judul' => '  Kerja Bakti Menjelang Ramadhan  ',
                'isi' => '<h2>Persiapan</h2><p>Mari hadir <strong>bersama</strong> dan <em>tepat waktu</em>.</p><ul><li>Bawa alat</li></ul><ol><li>Kumpul halaman</li></ol><blockquote><p>Kebersihan sebagian dari iman.</p></blockquote><p><a href="https://example.com/info">Info lengkap</a></p>',
                'tautan_album' => 'https://drive.google.com/drive/folders/abc123',
                'sematkan_sampai' => '2026-11-30',
                'tampil' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect();

        $kabar = Kabar::query()->where('judul', 'Kerja Bakti Menjelang Ramadhan')->firstOrFail();
        $this->assertSame('kerja-bakti-menjelang-ramadhan', $kabar->slug);
        $this->assertStringContainsString('<h2>Persiapan</h2>', $kabar->isi);
        $this->assertStringContainsString('<strong>bersama</strong>', $kabar->isi);
        $this->assertStringContainsString('rel="noopener noreferrer"', $kabar->isi);
        $this->assertStringContainsString('target="_blank"', $kabar->isi);
        $this->assertSame('https://drive.google.com/drive/folders/abc123', $kabar->tautan_album);
        $this->assertSame('2026-11-30', $kabar->sematkan_sampai?->format('Y-m-d'));
        $this->assertTrue($kabar->tampil);

        // Publikasi membuat kabar sederhana tanpa sematkan_sampai.
        Livewire::actingAs($this->publikasi)
            ->test(CreateKabar::class)
            ->fillForm([
                'judul' => 'Pengumuman Parkir Ahad',
                'isi' => '<p>Area timur digunakan untuk jamaah sepeda.</p>',
                'sematkan_sampai' => null,
                'tautan_album' => null,
                'tampil' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $singkat = Kabar::query()->where('judul', 'Pengumuman Parkir Ahad')->firstOrFail();
        $this->assertNull($singkat->sematkan_sampai);
        $this->assertNull($singkat->tautan_album);
        $this->assertTrue($singkat->tampil);

        // Publikasi mengubah Kabar yang ada; slug tidak berubah.
        Livewire::actingAs($this->publikasi)
            ->test(EditKabar::class, ['record' => $kabar->getRouteKey()])
            ->assertOk()
            ->fillForm([
                'judul' => 'Kerja Bakti Masjid Agung',
                'isi' => '<p>Jadwal digeser pukul 07.00.</p>',
                'sematkan_sampai' => '2026-12-05',
                'tampil' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $kabar->refresh();
        $this->assertSame('Kerja Bakti Masjid Agung', $kabar->judul);
        $this->assertSame('kerja-bakti-menjelang-ramadhan', $kabar->slug);
        $this->assertSame('<p>Jadwal digeser pukul 07.00.</p>', $kabar->isi);
        $this->assertSame('2026-12-05', $kabar->sematkan_sampai?->format('Y-m-d'));
        $this->assertFalse($kabar->tampil);

        // Tanggal sematkan_sampai sebelum hari ini ditolak saat diisi baru atau diubah ke tanggal lampau.
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKabar::class)
            ->fillForm([
                'judul' => 'Tanggal Lampau',
                'isi' => '<p>Isi kabar.</p>',
                'sematkan_sampai' => '2026-11-24',
            ])
            ->call('create')
            ->assertHasFormErrors(['sematkan_sampai'])
            ->assertSee('Tanggal sematan tidak boleh sebelum hari ini.')
            ->assertDontSee('Tanggal tampil di beranda tidak boleh sebelum hari ini.');

        // Tanggal hari ini diperbolehkan.
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKabar::class)
            ->fillForm([
                'judul' => 'Sematkan Hari Ini',
                'isi' => '<p>Isi kabar hari ini.</p>',
                'sematkan_sampai' => '2026-11-25',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        // Kabar lama yang sematkan_sampai-nya sudah lewat tetap boleh diubah bagian lain tanpa mengubah tanggal itu.
        $kabarLampau = Kabar::factory()->create([
            'judul' => 'Kabar Lama',
            'isi' => '<p>Isi lama.</p>',
            'sematkan_sampai' => '2026-11-20',
        ]);

        Livewire::actingAs($this->sekretariat)
            ->test(EditKabar::class, ['record' => $kabarLampau->getRouteKey()])
            ->fillForm([
                'judul' => 'Kabar Lama Diperbarui',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Kabar Lama Diperbarui', $kabarLampau->fresh()->judul);
        $this->assertSame('2026-11-20', $kabarLampau->fresh()->sematkan_sampai?->format('Y-m-d'));

        // Mengubah sematkan_sampai menjadi tanggal lewat lain tetap ditolak.
        Livewire::actingAs($this->sekretariat)
            ->test(EditKabar::class, ['record' => $kabarLampau->getRouteKey()])
            ->fillForm([
                'sematkan_sampai' => '2026-11-22',
            ])
            ->call('save')
            ->assertHasFormErrors(['sematkan_sampai'])
            ->assertSee('Tanggal sematan tidak boleh sebelum hari ini.');

        // Mengosongkan sematkan_sampai saat ubah diperbolehkan.
        Livewire::actingAs($this->sekretariat)
            ->test(EditKabar::class, ['record' => $kabarLampau->getRouteKey()])
            ->fillForm([
                'sematkan_sampai' => null,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($kabarLampau->fresh()->sematkan_sampai);
    }

    public function test_isi_kosong_dan_xss_ditolak_atau_dibersihkan(): void
    {
        foreach ([
            '',
            null,
            '<p>   </p>',
            '<p></p>',
            '<p><br></p>',
            '<p>&nbsp;</p>',
            '<p><script>alert(1)</script></p>',
            '<p><iframe src="https://evil.test"></iframe></p>',
        ] as $isiKosong) {
            Livewire::actingAs($this->sekretariat)
                ->test(CreateKabar::class)
                ->fillForm([
                    'judul' => 'Kabar Isi Kosong',
                    'isi' => $isiKosong,
                ])
                ->call('create')
                ->assertHasFormErrors(['isi']);
        }

        $this->assertSame(0, Kabar::query()->count());

        // HTML berisi tag berbahaya bersama teks nyata dibersihkan saat simpan.
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKabar::class)
            ->fillForm([
                'judul' => 'Kabar Aman',
                'isi' => '<p onclick="alert(1)" style="color:red">Pengumuman <a href="javascript:alert(2)">klik</a> dan <a href="https://example.com/resmi">resmi</a>.</p><script>alert(3)</script><iframe src="https://evil.test"></iframe><img src="x" onerror="alert(4)">',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $kabar = Kabar::query()->where('judul', 'Kabar Aman')->firstOrFail();
        $this->assertStringContainsString('<p>Pengumuman', $kabar->isi);
        $this->assertStringContainsString('href="https://example.com/resmi"', $kabar->isi);
        $this->assertStringContainsString('rel="noopener noreferrer"', $kabar->isi);
        $this->assertStringContainsString('target="_blank"', $kabar->isi);
        $this->assertStringNotContainsString('<script', $kabar->isi);
        $this->assertStringNotContainsString('alert(', $kabar->isi);
        $this->assertStringNotContainsString('onclick', $kabar->isi);
        $this->assertStringNotContainsString('onerror', $kabar->isi);
        $this->assertStringNotContainsString('<iframe', $kabar->isi);
        $this->assertStringNotContainsString('<img', $kabar->isi);
        $this->assertStringNotContainsString('style=', $kabar->isi);
        $this->assertStringNotContainsString('javascript:', strtolower($kabar->isi));

        // Mengubah isi menjadi kosong ditolak dan isi lama tetap terjaga.
        Livewire::actingAs($this->sekretariat)
            ->test(EditKabar::class, ['record' => $kabar->getRouteKey()])
            ->fillForm([
                'isi' => '<p></p>',
            ])
            ->call('save')
            ->assertHasFormErrors(['isi']);

        $this->assertStringContainsString('<p>Pengumuman', $kabar->fresh()->isi);

        // Mengubah isi dengan script baru juga dibersihkan saat simpan.
        Livewire::actingAs($this->sekretariat)
            ->test(EditKabar::class, ['record' => $kabar->getRouteKey()])
            ->fillForm([
                'isi' => '<p>Pembaruan resmi.</p><script>alert(99)</script>',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('<p>Pembaruan resmi.</p>', $kabar->fresh()->isi);
        $this->assertSame('', KabarForm::normalisasiData(['isi' => '<script>alert(1)</script>'])['isi']);

        // Judul melebihi 150 karakter dan tautan album tidak sah ditolak.
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKabar::class)
            ->fillForm([
                'judul' => str_repeat('a', 151),
                'isi' => '<p>Isi valid.</p>',
                'tautan_album' => 'https://photos.google.com.evil.test/album',
            ])
            ->call('create')
            ->assertHasFormErrors([
                'judul' => 'max',
                'tautan_album',
            ])
            ->assertSee('Tautan album harus dari Google Photos atau Google Drive.');
    }

    public function test_gambar_tersimpan_webp_dan_hapus_menghapus_gambar(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        Livewire::actingAs($this->sekretariat)
            ->test(CreateKabar::class)
            ->fillForm([
                'judul' => 'Laporan Renovasi',
                'isi' => '<p>Pemasangan kanopi selesai.</p>',
                'gambar' => UploadedFile::fake()->image('kanopi.jpg', 2000, 1000),
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $kabar = Kabar::query()->where('judul', 'Laporan Renovasi')->firstOrFail();
        $this->assertNotNull($kabar->gambar);
        $this->assertMatchesRegularExpression('/^kabar\/[A-Za-z0-9]{40}\.webp$/', $kabar->gambar);
        Storage::disk('local')->assertExists($kabar->gambar);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $info = getimagesizefromstring(Storage::disk('local')->get($kabar->gambar));
        $this->assertIsArray($info);
        $this->assertSame(1600, $info[0]);
        $this->assertSame(800, $info[1]);
        $this->assertSame(IMAGETYPE_WEBP, $info[2]);

        // Mengganti gambar menghapus gambar lama di disk local.
        $gambarLama = $kabar->gambar;
        Livewire::actingAs($this->sekretariat)
            ->test(EditKabar::class, ['record' => $kabar->getRouteKey()])
            ->fillForm(['gambar' => []])
            ->fillForm([
                'gambar' => UploadedFile::fake()->image('kanopi-baru.png', 600, 400),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $kabar->refresh();
        $this->assertNotSame($gambarLama, $kabar->gambar);
        Storage::disk('local')->assertMissing($gambarLama);
        Storage::disk('local')->assertExists($kabar->gambar);

        $infoBaru = getimagesizefromstring(Storage::disk('local')->get($kabar->gambar));
        $this->assertIsArray($infoBaru);
        $this->assertSame(600, $infoBaru[0]);
        $this->assertSame(400, $infoBaru[1]);
        $this->assertSame(IMAGETYPE_WEBP, $infoBaru[2]);

        // Gambar korup menjadi error validasi, bukan 500.
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKabar::class)
            ->fillForm([
                'judul' => 'Gambar Rusak',
                'isi' => '<p>Isi.</p>',
                'gambar' => UploadedFile::fake()->createWithContent('rusak.png', $this->buatHeaderPng(100, 100).'korup'),
            ])
            ->call('create')
            ->assertHasFormErrors(['gambar'])
            ->assertSee('Berkas bukan gambar JPG, PNG, atau WebP yang bisa dibaca.');

        // Path palsu di state Livewire ditolak preventFilePathTampering().
        Storage::disk('local')->put('bukti-donasi/rahasia.jpg', 'rahasia');
        Livewire::actingAs($this->sekretariat)
            ->test(CreateKabar::class)
            ->fillForm([
                'judul' => 'Path Palsu',
                'isi' => '<p>Isi.</p>',
                'gambar' => ['palsu' => 'bukti-donasi/rahasia.jpg'],
            ])
            ->call('create');

        $pathPalsu = Kabar::query()->where('judul', 'Path Palsu')->first();
        $this->assertNotSame('bukti-donasi/rahasia.jpg', $pathPalsu?->gambar);

        // Hapus lewat tabel meminta konfirmasi dan menghapus gambar.
        $pathHapus = $kabar->gambar;
        Livewire::actingAs($this->sekretariat)
            ->test(ListKabar::class)
            ->mountAction(TestAction::make('delete')->table($kabar))
            ->assertMountedActionModalSee('Kabar dan gambarnya dihapus permanen.')
            ->callMountedAction()
            ->assertNotified();

        $this->assertDatabaseMissing('kabar', ['id' => $kabar->id]);
        Storage::disk('local')->assertMissing($pathHapus);

        // Hapus lewat halaman Edit juga meminta konfirmasi dan menghapus gambar.
        Storage::disk('local')->put('kabar/dari-edit.webp', 'webp');
        $kabarEdit = Kabar::factory()->create([
            'judul' => 'Kabar Hapus Edit',
            'gambar' => 'kabar/dari-edit.webp',
        ]);

        Livewire::actingAs($this->publikasi)
            ->test(EditKabar::class, ['record' => $kabarEdit->getRouteKey()])
            ->mountAction('delete')
            ->assertMountedActionModalSee('Kabar dan gambarnya dihapus permanen.')
            ->callMountedAction()
            ->assertNotified();

        $this->assertDatabaseMissing('kabar', ['id' => $kabarEdit->id]);
        Storage::disk('local')->assertMissing('kabar/dari-edit.webp');
    }

    public function test_tabel_menampilkan_kolom_dan_urutan_terbaru_dulu(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-24 09:15:00', 'Asia/Jakarta'));
        $kabarLama = Kabar::factory()->create([
            'judul' => 'Pengumuman Kemarin',
            'sematkan_sampai' => null,
            'tampil' => false,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));
        $kabarBaru = Kabar::factory()->create([
            'judul' => 'Kabar Hari Ini',
            'sematkan_sampai' => '2026-12-05',
            'tampil' => true,
        ]);

        Livewire::actingAs($this->sekretariat)
            ->test(ListKabar::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$kabarBaru, $kabarLama], inOrder: true)
            ->assertSee('Kabar Hari Ini')
            ->assertSee('Pengumuman Kemarin')
            ->assertSee('25 Nov 2026 10:00')
            ->assertSee('24 Nov 2026 09:15')
            ->assertSee('05 Des 2026')
            ->assertSee('—')
            ->searchTable('Pengumuman Kemarin')
            ->assertCanSeeTableRecords([$kabarLama])
            ->assertCanNotSeeTableRecords([$kabarBaru]);
    }

    public function test_pimpinan_hanya_melihat(): void
    {
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $kabar = Kabar::factory()->create([
            'judul' => 'Kabar Terlihat Pimpinan',
        ]);

        $this->actingAs($pimpinan)
            ->get(KabarResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Kabar Terlihat Pimpinan');

        $this->actingAs($pimpinan)
            ->get(KabarResource::getUrl('create'))
            ->assertForbidden();

        $this->actingAs($pimpinan)
            ->get(KabarResource::getUrl('edit', ['record' => $kabar]))
            ->assertForbidden();

        $komponen = Livewire::actingAs($pimpinan)
            ->test(ListKabar::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$kabar])
            ->assertActionHidden('create')
            ->assertActionHidden(TestAction::make('edit')->table($kabar))
            ->assertActionHidden(TestAction::make('delete')->table($kabar));

        try {
            $komponen->call('mountAction', 'delete', [], [
                'table' => true,
                'recordKey' => (string) $kabar->getKey(),
            ]);
        } catch (AuthorizationException) {
        }

        $this->assertSame([], $komponen->get('mountedActions'));

        Livewire::actingAs($pimpinan)->test(CreateKabar::class)->assertForbidden();
        Livewire::actingAs($pimpinan)->test(EditKabar::class, ['record' => $kabar->getRouteKey()])->assertForbidden();
    }

    public function test_peran_lain_dan_jamaah_403(): void
    {
        $kabar = Kabar::factory()->create();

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
                ->get(KabarResource::getUrl('index'))
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->get(KabarResource::getUrl('create'))
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->get(KabarResource::getUrl('edit', ['record' => $kabar]))
                ->assertForbidden();

            Livewire::actingAs($pengguna)->test(ListKabar::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(CreateKabar::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(EditKabar::class, ['record' => $kabar->getRouteKey()])->assertForbidden();
        }
    }

    public function test_label_tampil_paling_atas(): void
    {
        $kabar = Kabar::factory()->create([
            'judul' => 'Kabar Paling Atas',
            'sematkan_sampai' => '2026-12-05',
        ]);

        Livewire::actingAs($this->sekretariat)
            ->test(CreateKabar::class)
            ->assertOk()
            ->assertFormFieldExists(
                'sematkan_sampai',
                fn (DatePicker $field): bool => $field->getLabel() === 'Tampilkan paling atas di beranda sampai tanggal',
            )
            ->assertSee('Tampilkan paling atas di beranda sampai tanggal')
            ->assertSee('Kosongkan bila tidak perlu.')
            ->assertDontSee('Sematkan di urutan teratas beranda sampai')
            ->assertDontSee('Kabar terbaru tetap tampil di beranda.');

        Livewire::actingAs($this->sekretariat)
            ->test(ListKabar::class)
            ->assertOk()
            ->assertTableColumnExists(
                'sematkan_sampai',
                fn (TextColumn $column): bool => $column->getLabel() === 'Paling atas sampai'
                    && $column->getVisibleFrom() === 'md',
                $kabar,
            )
            ->assertSee('Paling atas sampai')
            ->assertDontSee('Disematkan sampai');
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

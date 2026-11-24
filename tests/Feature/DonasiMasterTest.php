<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Enums\StatusKonfirmasi;
use App\Filament\Resources\Kampanye\KampanyeResource;
use App\Filament\Resources\Kampanye\Pages\CreateKampanye;
use App\Filament\Resources\Kampanye\Pages\EditKampanye;
use App\Filament\Resources\Kampanye\Pages\ListKampanye;
use App\Filament\Resources\KanalDonasi\KanalDonasiResource;
use App\Filament\Resources\KanalDonasi\Pages\CreateKanalDonasi;
use App\Filament\Resources\KanalDonasi\Pages\EditKanalDonasi;
use App\Filament\Resources\KanalDonasi\Pages\ListKanalDonasi;
use App\Models\Dana;
use App\Models\Kampanye;
use App\Models\KanalDonasi;
use App\Models\Kategori;
use App\Models\KonfirmasiDonasi;
use App\Models\Rekening;
use App\Models\User;
use App\Support\Keuangan;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DonasiMasterTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private Dana $pembangunan;

    private Dana $operasional;

    private Rekening $bsi;

    private Rekening $kasTunai;

    private Kategori $infaqTransfer;

    private Kategori $listrik;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-24 10:00:00');

        $this->bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $this->pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $this->operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $this->kasTunai = Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
        $this->bsi = Rekening::create([
            'nama' => 'BSI Masjid',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001234567',
        ]);
        $this->infaqTransfer = Kategori::query()
            ->where('jenis', JenisKategori::Pemasukan)
            ->where('nama', 'Infaq Transfer')
            ->firstOrFail();
        $this->listrik = Kategori::query()
            ->where('jenis', JenisKategori::Pengeluaran)
            ->where('nama', 'Listrik dan Air')
            ->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_bendahara_membuat_kanal_dengan_qris(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->assertSame('Donasi', KanalDonasiResource::getNavigationGroup());
        $this->assertSame('Kanal Donasi', KanalDonasiResource::getNavigationLabel());
        $this->assertSame('Kanal Donasi', KanalDonasiResource::getPluralModelLabel());

        $this->actingAs($this->bendahara)
            ->get(KanalDonasiResource::getUrl('index'))
            ->assertOk();

        $this->actingAs($this->bendahara)
            ->get(KanalDonasiResource::getUrl('create'))
            ->assertOk();

        $qrisFile = UploadedFile::fake()->image('qris-pembangunan.png');

        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Infaq Pembangunan BSI',
                'dana_id' => $this->pembangunan->id,
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $this->infaqTransfer->id,
                'bank' => 'BSI',
                'nomor_rekening' => '7001 2345 67',
                'atas_nama' => 'Masjid Bukit Palma',
                'qris' => $qrisFile,
                'urutan' => 1,
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect();

        $kanalLengkap = KanalDonasi::query()->where('nama', 'Infaq Pembangunan BSI')->firstOrFail();
        $this->assertSame($this->pembangunan->id, $kanalLengkap->dana_id);
        $this->assertSame($this->bsi->id, $kanalLengkap->rekening_id);
        $this->assertSame($this->infaqTransfer->id, $kanalLengkap->kategori_id);
        $this->assertSame('BSI', $kanalLengkap->bank);
        $this->assertSame('7001 2345 67', $kanalLengkap->nomor_rekening);
        $this->assertSame('Masjid Bukit Palma', $kanalLengkap->atas_nama);
        $this->assertSame(1, $kanalLengkap->urutan);
        $this->assertTrue($kanalLengkap->aktif);
        $this->assertNotNull($kanalLengkap->qris);
        $this->assertStringStartsWith('kanal-qris/', $kanalLengkap->qris);
        $this->assertStringNotContainsString('qris-pembangunan.png', $kanalLengkap->qris);
        Storage::disk('local')->assertExists($kanalLengkap->qris);
        $this->assertSame([], Storage::disk('public')->allFiles());

        // Kanal dengan QRIS saja (tanpa nomor rekening) diperbolehkan.
        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'QRIS Operasional',
                'dana_id' => $this->operasional->id,
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $this->infaqTransfer->id,
                'nomor_rekening' => null,
                'qris' => UploadedFile::fake()->image('qris-ops.jpg'),
                'urutan' => 2,
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $kanalQrisSaja = KanalDonasi::query()->where('nama', 'QRIS Operasional')->firstOrFail();
        $this->assertNull($kanalQrisSaja->nomor_rekening);
        $this->assertNotNull($kanalQrisSaja->qris);

        // Kanal dengan nomor rekening saja (tanpa QRIS) diperbolehkan.
        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Transfer Operasional',
                'dana_id' => $this->operasional->id,
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $this->infaqTransfer->id,
                'bank' => 'BSI',
                'nomor_rekening' => '7009876543',
                'atas_nama' => 'Masjid Bukit Palma',
                'qris' => null,
                'urutan' => 3,
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $kanalRekeningSaja = KanalDonasi::query()->where('nama', 'Transfer Operasional')->firstOrFail();
        $this->assertNull($kanalRekeningSaja->qris);

        // Nama unik dan format nomor rekening divalidasi.
        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Infaq Pembangunan BSI',
                'dana_id' => $this->pembangunan->id,
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $this->infaqTransfer->id,
                'nomor_rekening' => 'ABC-123',
            ])
            ->call('create')
            ->assertHasFormErrors(['nama' => 'unique', 'nomor_rekening']);

        Livewire::actingAs($this->bendahara)
            ->test(ListKanalDonasi::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$kanalLengkap, $kanalQrisSaja, $kanalRekeningSaja], inOrder: true)
            ->assertSee('Infaq Pembangunan BSI')
            ->assertSee('7001 2345 67')
            ->assertSee('Ya')
            ->assertSee('Tidak');

        Livewire::actingAs($this->bendahara)
            ->test(EditKanalDonasi::class, ['record' => $kanalRekeningSaja->getRouteKey()])
            ->assertOk()
            ->fillForm([
                'nama' => 'Transfer Operasional BSI',
                'urutan' => 4,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame('Transfer Operasional BSI', $kanalRekeningSaja->fresh()->nama);
        $this->assertSame(4, $kanalRekeningSaja->fresh()->urutan);

        // Mengubah Kanal yang hanya memakai QRIS tetap mempertahankan berkas QRIS.
        $qrisLama = $kanalQrisSaja->qris;
        Livewire::actingAs($this->bendahara)
            ->test(EditKanalDonasi::class, ['record' => $kanalQrisSaja->getRouteKey()])
            ->assertOk()
            ->fillForm([
                'nama' => 'QRIS Operasional Masjid',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame('QRIS Operasional Masjid', $kanalQrisSaja->fresh()->nama);
        $this->assertSame($qrisLama, $kanalQrisSaja->fresh()->qris);

        // Tipe berkas QRIS tidak diizinkan dan ukuran > 2048 KB ditolak.
        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Kanal QRIS PDF',
                'dana_id' => $this->operasional->id,
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $this->infaqTransfer->id,
                'qris' => UploadedFile::fake()->create('qris.pdf', 100, 'application/pdf'),
            ])
            ->call('create')
            ->assertHasFormErrors(['qris']);

        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Kanal QRIS Terlalu Besar',
                'dana_id' => $this->operasional->id,
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $this->infaqTransfer->id,
                'qris' => UploadedFile::fake()->create('qris.png', 2500, 'image/png'),
            ])
            ->call('create')
            ->assertHasFormErrors(['qris']);

        // Path palsu di state Livewire ditolak/dibuang oleh preventFilePathTampering().
        Storage::disk('local')->put('bukti-donasi/rahasia.jpg', 'rahasia');
        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Kanal Path Palsu',
                'dana_id' => $this->operasional->id,
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $this->infaqTransfer->id,
                'nomor_rekening' => '7005556667',
                'qris' => ['palsu' => 'bukti-donasi/rahasia.jpg'],
            ])
            ->call('create');

        $kanalPathPalsu = KanalDonasi::query()->where('nama', 'Kanal Path Palsu')->first();
        $this->assertNotSame('bukti-donasi/rahasia.jpg', $kanalPathPalsu?->qris);
    }

    public function test_kanal_tanpa_nomor_dan_qris_ditolak(): void
    {
        Storage::fake('local');

        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Kanal Kosong',
                'dana_id' => $this->pembangunan->id,
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $this->infaqTransfer->id,
                'nomor_rekening' => null,
                'qris' => null,
            ])
            ->call('create')
            ->assertHasFormErrors(['nomor_rekening'])
            ->assertSee('Isi nomor rekening atau QRIS.');

        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Kanal Spasi',
                'dana_id' => $this->pembangunan->id,
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $this->infaqTransfer->id,
                'nomor_rekening' => '   ',
                'qris' => null,
            ])
            ->call('create')
            ->assertHasFormErrors(['nomor_rekening'])
            ->assertSee('Isi nomor rekening atau QRIS.');

        $this->assertSame(0, KanalDonasi::query()->count());

        $kanal = KanalDonasi::create([
            'nama' => 'Kanal Awal',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'kategori_id' => $this->infaqTransfer->id,
            'nomor_rekening' => '7001234567',
        ]);

        Livewire::actingAs($this->bendahara)
            ->test(EditKanalDonasi::class, ['record' => $kanal->getRouteKey()])
            ->fillForm([
                'nomor_rekening' => '',
                'qris' => [],
            ])
            ->call('save')
            ->assertHasFormErrors(['nomor_rekening'])
            ->assertSee('Isi nomor rekening atau QRIS.');

        $this->assertSame('7001234567', $kanal->fresh()->nomor_rekening);
    }

    public function test_kanal_hanya_rekening_bank_dan_kategori_pemasukan(): void
    {
        $danaNonaktif = Dana::create(['nama' => 'Dana Lama', 'aktif' => false]);
        $bankNonaktif = Rekening::create([
            'nama' => 'Bank Lama',
            'jenis' => JenisRekening::Bank,
            'aktif' => false,
        ]);
        $pemasukanNonaktif = Kategori::create([
            'nama' => 'Infaq Lama',
            'jenis' => JenisKategori::Pemasukan,
            'aktif' => false,
        ]);

        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Kanal Tunai',
                'dana_id' => $this->pembangunan->id,
                'rekening_id' => $this->kasTunai->id,
                'kategori_id' => $this->infaqTransfer->id,
                'nomor_rekening' => '7001234567',
            ])
            ->call('create')
            ->assertHasFormErrors(['rekening_id']);

        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Kanal Bank Nonaktif',
                'dana_id' => $this->pembangunan->id,
                'rekening_id' => $bankNonaktif->id,
                'kategori_id' => $this->infaqTransfer->id,
                'nomor_rekening' => '7001234567',
            ])
            ->call('create')
            ->assertHasFormErrors(['rekening_id']);

        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Kanal Kategori Pengeluaran',
                'dana_id' => $this->pembangunan->id,
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $this->listrik->id,
                'nomor_rekening' => '7001234567',
            ])
            ->call('create')
            ->assertHasFormErrors(['kategori_id']);

        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Kanal Kategori Nonaktif',
                'dana_id' => $this->pembangunan->id,
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $pemasukanNonaktif->id,
                'nomor_rekening' => '7001234567',
            ])
            ->call('create')
            ->assertHasFormErrors(['kategori_id']);

        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Kanal Dana Nonaktif',
                'dana_id' => $danaNonaktif->id,
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $this->infaqTransfer->id,
                'nomor_rekening' => '7001234567',
            ])
            ->call('create')
            ->assertHasFormErrors(['dana_id']);

        $this->assertSame(0, KanalDonasi::query()->count());
    }

    public function test_kanal_terpakai_tidak_bisa_dihapus(): void
    {
        $jamaah = User::factory()->create();

        $kanalTerpakai = KanalDonasi::create([
            'nama' => 'Kanal Terpakai',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'kategori_id' => $this->infaqTransfer->id,
            'nomor_rekening' => '7001234567',
        ]);

        $kanalKosong = KanalDonasi::create([
            'nama' => 'Kanal Kosong',
            'dana_id' => $this->operasional->id,
            'rekening_id' => $this->bsi->id,
            'kategori_id' => $this->infaqTransfer->id,
            'nomor_rekening' => '7007654321',
        ]);

        KonfirmasiDonasi::create([
            'user_id' => $jamaah->id,
            'kanal_donasi_id' => $kanalTerpakai->id,
            'nominal' => 100_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'bukti-donasi/uji123.jpg',
            'status' => StatusKonfirmasi::Menunggu,
        ]);

        $this->assertFalse(Gate::forUser($this->bendahara)->allows('delete', $kanalTerpakai));
        $this->assertTrue(Gate::forUser($this->bendahara)->allows('delete', $kanalKosong));
        $this->assertFalse(Gate::forUser($this->bendahara)->allows('deleteAny', KanalDonasi::class));

        Livewire::actingAs($this->bendahara)
            ->test(EditKanalDonasi::class, ['record' => $kanalTerpakai->getRouteKey()])
            ->assertOk()
            ->assertActionHidden('delete');

        Livewire::actingAs($this->bendahara)
            ->test(ListKanalDonasi::class)
            ->assertOk()
            ->assertActionHidden(TestAction::make('delete')->table($kanalTerpakai))
            ->assertActionVisible(TestAction::make('delete')->table($kanalKosong))
            ->callAction(TestAction::make('delete')->table($kanalKosong))
            ->assertNotified();

        $this->assertDatabaseMissing('kanal_donasi', ['id' => $kanalKosong->id]);
        $this->assertDatabaseHas('kanal_donasi', ['id' => $kanalTerpakai->id]);
    }

    public function test_bendahara_membuat_kampanye(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->assertSame('Donasi', KampanyeResource::getNavigationGroup());
        $this->assertSame('Kampanye', KampanyeResource::getNavigationLabel());
        $this->assertSame('Kampanye', KampanyeResource::getPluralModelLabel());

        $this->actingAs($this->bendahara)
            ->get(KampanyeResource::getUrl('index'))
            ->assertOk();

        $this->actingAs($this->bendahara)
            ->get(KampanyeResource::getUrl('create'))
            ->assertOk();

        $gambar = UploadedFile::fake()->image('atap-menara.jpg');

        Livewire::actingAs($this->bendahara)
            ->test(CreateKampanye::class)
            ->assertSee('Terkumpul sebelum website')
            ->assertSee('Uang kampanye ini yang sudah masuk sebelum pencatatan di website.')
            ->fillForm([
                'judul' => 'Atap dan Menara',
                'keterangan' => 'Pembangunan atap dan menara masjid.',
                'dana_id' => $this->pembangunan->id,
                'target' => 450_000_000,
                'terkumpul_awal' => 120_000_000,
                'mulai' => '2026-11-01',
                'selesai' => '2026-12-31',
                'gambar' => $gambar,
                'urutan' => 1,
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect();

        $kampanye = Kampanye::query()->where('judul', 'Atap dan Menara')->firstOrFail();
        $this->assertSame('Pembangunan atap dan menara masjid.', $kampanye->keterangan);
        $this->assertSame($this->pembangunan->id, $kampanye->dana_id);
        $this->assertSame(450_000_000, $kampanye->target);
        $this->assertSame(120_000_000, $kampanye->terkumpul_awal);
        $this->assertSame('2026-11-01', $kampanye->mulai->format('Y-m-d'));
        $this->assertSame('2026-12-31', $kampanye->selesai?->format('Y-m-d'));
        $this->assertNotNull($kampanye->gambar);
        $this->assertStringStartsWith('kampanye/', $kampanye->gambar);
        $this->assertStringNotContainsString('atap-menara.jpg', $kampanye->gambar);
        Storage::disk('local')->assertExists($kampanye->gambar);
        $this->assertSame([], Storage::disk('public')->allFiles());

        // Validasi input kampanye.
        $danaNonaktif = Dana::create(['nama' => 'Dana Arsip', 'aktif' => false]);

        Livewire::actingAs($this->bendahara)
            ->test(CreateKampanye::class)
            ->fillForm([
                'judul' => str_repeat('a', 121),
                'keterangan' => str_repeat('b', 501),
                'dana_id' => $danaNonaktif->id,
                'target' => 0,
                'terkumpul_awal' => -1,
                'mulai' => '2026-11-10',
                'selesai' => '2026-11-09',
                'gambar' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->call('create')
            ->assertHasFormErrors([
                'judul' => 'max',
                'keterangan' => 'max',
                'dana_id',
                'target',
                'terkumpul_awal',
                'selesai',
                'gambar',
            ]);

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-15',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 10_000_000,
        ], $this->bendahara);

        Livewire::actingAs($this->bendahara)
            ->test(ListKampanye::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$kampanye])
            ->assertSee('Atap dan Menara')
            ->assertSee('Pembangunan')
            ->assertSee('Rp450.000.000')
            ->assertSee('Rp130.000.000')
            ->assertSee('28%');

        Livewire::actingAs($this->bendahara)
            ->test(EditKampanye::class, ['record' => $kampanye->getRouteKey()])
            ->assertOk()
            ->fillForm([
                'judul' => 'Atap dan Menara Utama',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame('Atap dan Menara Utama', $kampanye->fresh()->judul);
        $this->assertSame($kampanye->gambar, $kampanye->fresh()->gambar);

        Livewire::actingAs($this->bendahara)
            ->test(CreateKampanye::class)
            ->fillForm([
                'judul' => 'Kampanye Gambar Terlalu Besar',
                'dana_id' => $this->pembangunan->id,
                'target' => 10_000_000,
                'mulai' => '2026-11-10',
                'gambar' => UploadedFile::fake()->create('besar.jpg', 2500, 'image/jpeg'),
            ])
            ->call('create')
            ->assertHasFormErrors(['gambar']);

        Storage::disk('local')->put('bukti-donasi/rahasia.jpg', 'rahasia');
        Livewire::actingAs($this->bendahara)
            ->test(CreateKampanye::class)
            ->fillForm([
                'judul' => 'Kampanye Path Palsu',
                'dana_id' => $this->pembangunan->id,
                'target' => 10_000_000,
                'mulai' => '2026-11-10',
                'gambar' => ['palsu' => 'bukti-donasi/rahasia.jpg'],
            ])
            ->call('create');

        $kampanyePathPalsu = Kampanye::query()->where('judul', 'Kampanye Path Palsu')->first();
        $this->assertNotSame('bukti-donasi/rahasia.jpg', $kampanyePathPalsu?->gambar);

        Livewire::actingAs($this->bendahara)
            ->test(ListKampanye::class)
            ->callAction(TestAction::make('delete')->table($kampanye))
            ->assertNotified();

        $this->assertDatabaseMissing('kampanye', ['id' => $kampanye->id]);
    }

    public function test_staf_dan_pimpinan_hanya_melihat(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();

        $kanal = KanalDonasi::create([
            'nama' => 'Kanal Utama',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'kategori_id' => $this->infaqTransfer->id,
            'nomor_rekening' => '7001234567',
        ]);
        $kampanye = Kampanye::create([
            'judul' => 'Renovasi Masjid',
            'dana_id' => $this->pembangunan->id,
            'target' => 100_000_000,
            'mulai' => '2026-11-01',
        ]);

        foreach ([$staf, $pimpinan] as $pengguna) {
            $this->assertTrue(Gate::forUser($pengguna)->allows('viewAny', KanalDonasi::class));
            $this->assertTrue(Gate::forUser($pengguna)->allows('view', $kanal));
            $this->assertFalse(Gate::forUser($pengguna)->allows('create', KanalDonasi::class));
            $this->assertFalse(Gate::forUser($pengguna)->allows('update', $kanal));
            $this->assertFalse(Gate::forUser($pengguna)->allows('delete', $kanal));
            $this->assertFalse(Gate::forUser($pengguna)->allows('deleteAny', KanalDonasi::class));

            $this->assertTrue(Gate::forUser($pengguna)->allows('viewAny', Kampanye::class));
            $this->assertTrue(Gate::forUser($pengguna)->allows('view', $kampanye));
            $this->assertFalse(Gate::forUser($pengguna)->allows('create', Kampanye::class));
            $this->assertFalse(Gate::forUser($pengguna)->allows('update', $kampanye));
            $this->assertFalse(Gate::forUser($pengguna)->allows('delete', $kampanye));
            $this->assertFalse(Gate::forUser($pengguna)->allows('deleteAny', Kampanye::class));

            $this->actingAs($pengguna)->get(KanalDonasiResource::getUrl('index'))->assertOk();
            $this->actingAs($pengguna)->get(KampanyeResource::getUrl('index'))->assertOk();

            $this->actingAs($pengguna)->get(KanalDonasiResource::getUrl('create'))->assertForbidden();
            $this->actingAs($pengguna)->get(KampanyeResource::getUrl('create'))->assertForbidden();

            $this->actingAs($pengguna)->get(KanalDonasiResource::getUrl('edit', ['record' => $kanal]))->assertForbidden();
            $this->actingAs($pengguna)->get(KampanyeResource::getUrl('edit', ['record' => $kampanye]))->assertForbidden();

            Livewire::actingAs($pengguna)
                ->test(ListKanalDonasi::class)
                ->assertOk()
                ->assertCanSeeTableRecords([$kanal])
                ->assertActionHidden('create')
                ->assertActionHidden(TestAction::make('edit')->table($kanal))
                ->assertActionHidden(TestAction::make('delete')->table($kanal));

            Livewire::actingAs($pengguna)
                ->test(ListKampanye::class)
                ->assertOk()
                ->assertCanSeeTableRecords([$kampanye])
                ->assertActionHidden('create')
                ->assertActionHidden(TestAction::make('edit')->table($kampanye))
                ->assertActionHidden(TestAction::make('delete')->table($kampanye));

            Livewire::actingAs($pengguna)->test(CreateKanalDonasi::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(CreateKampanye::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(EditKanalDonasi::class, ['record' => $kanal->getRouteKey()])->assertForbidden();
            Livewire::actingAs($pengguna)->test(EditKampanye::class, ['record' => $kampanye->getRouteKey()])->assertForbidden();
        }
    }

    public function test_jamaah_dan_admin_403(): void
    {
        $jamaah = User::factory()->create();
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $panitiaZakat = User::factory()->withRoles(Role::PanitiaZakat)->create();

        $kanal = KanalDonasi::create([
            'nama' => 'Kanal Utama',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'kategori_id' => $this->infaqTransfer->id,
            'nomor_rekening' => '7001234567',
        ]);
        $kampanye = Kampanye::create([
            'judul' => 'Renovasi Masjid',
            'dana_id' => $this->pembangunan->id,
            'target' => 100_000_000,
            'mulai' => '2026-11-01',
        ]);

        foreach ([$jamaah, $admin, $panitiaZakat] as $pengguna) {
            $this->assertFalse(Gate::forUser($pengguna)->allows('viewAny', KanalDonasi::class));
            $this->assertFalse(Gate::forUser($pengguna)->allows('viewAny', Kampanye::class));

            $this->actingAs($pengguna)->get(KanalDonasiResource::getUrl('index'))->assertForbidden();
            $this->actingAs($pengguna)->get(KampanyeResource::getUrl('index'))->assertForbidden();
            $this->actingAs($pengguna)->get(KanalDonasiResource::getUrl('create'))->assertForbidden();
            $this->actingAs($pengguna)->get(KampanyeResource::getUrl('create'))->assertForbidden();
            $this->actingAs($pengguna)->get(KanalDonasiResource::getUrl('edit', ['record' => $kanal]))->assertForbidden();
            $this->actingAs($pengguna)->get(KampanyeResource::getUrl('edit', ['record' => $kampanye]))->assertForbidden();

            Livewire::actingAs($pengguna)->test(ListKanalDonasi::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(ListKampanye::class)->assertForbidden();
        }
    }

    public function test_qris_bisa_dibuka_publik(): void
    {
        Storage::fake('local');

        $path = UploadedFile::fake()->image('qris.png')->store('kanal-qris', 'local');

        $kanal = KanalDonasi::create([
            'nama' => 'QRIS Masjid',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'kategori_id' => $this->infaqTransfer->id,
            'qris' => $path,
            'aktif' => true,
        ]);

        $response = $this->get(route('donasi.qris', $kanal));
        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('public', $cacheControl);
        $this->assertStringContainsString('max-age=3600', $cacheControl);

        // User baru tanpa Data Diri tetap bisa mengakses gambar QRIS publik.
        $tanpaDataDiri = User::factory()->tanpaDataDiri()->create();
        $this->actingAs($tanpaDataDiri)
            ->get(route('donasi.qris', $kanal))
            ->assertOk();

        $kanalTanpaQris = KanalDonasi::create([
            'nama' => 'Tanpa QRIS',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'kategori_id' => $this->infaqTransfer->id,
            'nomor_rekening' => '7001234567',
            'qris' => null,
            'aktif' => true,
        ]);
        $this->get(route('donasi.qris', $kanalTanpaQris))->assertNotFound();

        $kanalBerkasHilang = KanalDonasi::create([
            'nama' => 'Berkas Hilang',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'kategori_id' => $this->infaqTransfer->id,
            'qris' => 'kanal-qris/tidak-ada.png',
            'aktif' => true,
        ]);
        $this->get(route('donasi.qris', $kanalBerkasHilang))->assertNotFound();
    }

    public function test_qris_kanal_nonaktif_404(): void
    {
        Storage::fake('local');

        $path = UploadedFile::fake()->image('qris.png')->store('kanal-qris', 'local');

        $kanal = KanalDonasi::create([
            'nama' => 'QRIS Nonaktif',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'kategori_id' => $this->infaqTransfer->id,
            'qris' => $path,
            'aktif' => false,
        ]);

        $this->get(route('donasi.qris', $kanal))->assertNotFound();
    }

    public function test_gambar_kampanye_publik(): void
    {
        Storage::fake('local');

        $path = UploadedFile::fake()->image('kampanye.jpg')->store('kampanye', 'local');
        Storage::disk('local')->put('bukti-donasi/rahasia.jpg', 'rahasia');

        $kampanye = Kampanye::create([
            'judul' => 'Atap dan Menara',
            'dana_id' => $this->pembangunan->id,
            'target' => 450_000_000,
            'mulai' => '2026-11-01',
            'gambar' => $path,
            'aktif' => true,
        ]);

        $response = $this->get(route('donasi.kampanye.gambar', $kampanye));
        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('public', $cacheControl);
        $this->assertStringContainsString('max-age=3600', $cacheControl);

        $kampanyeNonaktif = Kampanye::create([
            'judul' => 'Kampanye Nonaktif',
            'dana_id' => $this->pembangunan->id,
            'target' => 100_000_000,
            'mulai' => '2026-11-01',
            'gambar' => $path,
            'aktif' => false,
        ]);
        $this->get(route('donasi.kampanye.gambar', $kampanyeNonaktif))->assertNotFound();

        $kampanyeTanpaGambar = Kampanye::create([
            'judul' => 'Tanpa Gambar',
            'dana_id' => $this->pembangunan->id,
            'target' => 100_000_000,
            'mulai' => '2026-11-01',
            'gambar' => null,
            'aktif' => true,
        ]);
        $this->get(route('donasi.kampanye.gambar', $kampanyeTanpaGambar))->assertNotFound();

        $kampanyePathLuar = Kampanye::create([
            'judul' => 'Path Di Luar Direktori',
            'dana_id' => $this->pembangunan->id,
            'target' => 100_000_000,
            'mulai' => '2026-11-01',
            'gambar' => 'bukti-donasi/rahasia.jpg',
            'aktif' => true,
        ]);
        $this->get(route('donasi.kampanye.gambar', $kampanyePathLuar))->assertNotFound();
    }
}

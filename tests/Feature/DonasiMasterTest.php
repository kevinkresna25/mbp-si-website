<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Enums\StatusKonfirmasi;
use App\Filament\Pages\Dasbor\TransferManual;
use App\Filament\Resources\Kampanye\KampanyeResource;
use App\Filament\Resources\Kampanye\Pages\CreateKampanye;
use App\Filament\Resources\Kampanye\Pages\EditKampanye;
use App\Filament\Resources\Kampanye\Pages\ListKampanye;
use App\Filament\Resources\KanalDonasi\KanalDonasiResource;
use App\Filament\Resources\KanalDonasi\Pages\CreateKanalDonasi;
use App\Filament\Resources\KanalDonasi\Pages\EditKanalDonasi;
use App\Filament\Resources\KanalDonasi\Pages\ListKanalDonasi;
use App\Filament\Resources\Rekening\Pages\CreateRekening;
use App\Filament\Resources\Rekening\Pages\ListRekening;
use App\Models\Dana;
use App\Models\Kampanye;
use App\Models\KanalDonasi;
use App\Models\Kategori;
use App\Models\KonfirmasiDonasi;
use App\Models\Rekening;
use App\Models\User;
use App\Support\Keuangan;
use Carbon\Carbon;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Select;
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
            'bank' => 'BSI',
            'nomor' => '7001234567',
            'atas_nama' => 'Masjid Bukit Palma',
        ]);
        $this->infaqTransfer = $this->kategori('Infaq Transfer');
        $this->listrik = $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_kanal_cukup_nama_dana_rekening(): void
    {
        $rekeningTanpaBank = Rekening::create([
            'nama' => 'BCA Tanpa Bank',
            'jenis' => JenisRekening::Bank,
            'bank' => null,
            'nomor' => '8001234567',
        ]);
        $rekeningTanpaNomor = Rekening::create([
            'nama' => 'Mandiri Tanpa Nomor',
            'jenis' => JenisRekening::Bank,
            'bank' => 'Mandiri',
            'nomor' => null,
        ]);
        $rekeningKosong = Rekening::create([
            'nama' => 'Rekening Kosong',
            'jenis' => JenisRekening::Bank,
            'bank' => null,
            'nomor' => null,
        ]);

        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->assertOk()
            ->assertSee('Nomor rekening yang tampil di halaman Donasi diambil dari sini.')
            ->assertFormFieldDoesNotExist('bank')
            ->assertFormFieldDoesNotExist('nomor_rekening')
            ->assertFormFieldDoesNotExist('atas_nama')
            ->assertFormFieldDoesNotExist('kategori_id')
            ->assertFormFieldDoesNotExist('urutan')
            ->assertFormFieldExists('rekening_id', function (Select $select) use ($rekeningTanpaBank, $rekeningTanpaNomor, $rekeningKosong): bool {
                $opsi = $select->getOptions();
                $this->assertSame('BSI Masjid — BSI 7001234567', $opsi[$this->bsi->id] ?? null);
                $this->assertSame('BCA Tanpa Bank — 8001234567', $opsi[$rekeningTanpaBank->id] ?? null);
                $this->assertSame('Mandiri Tanpa Nomor — Mandiri', $opsi[$rekeningTanpaNomor->id] ?? null);
                $this->assertSame('Rekening Kosong', $opsi[$rekeningKosong->id] ?? null);

                return true;
            })
            ->fillForm([
                'nama' => 'Infaq Pembangunan',
                'dana_id' => $this->pembangunan->id,
                'rekening_id' => $this->bsi->id,
                'qris' => null,
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect();

        $kanal = KanalDonasi::query()->where('nama', 'Infaq Pembangunan')->firstOrFail();
        $this->assertSame($this->pembangunan->id, $kanal->dana_id);
        $this->assertSame($this->bsi->id, $kanal->rekening_id);
        $this->assertNull($kanal->qris);
        $this->assertTrue($kanal->aktif);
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

        $rekeningTanpaNomor = Rekening::create([
            'nama' => 'QRIS Bank',
            'jenis' => JenisRekening::Bank,
            'nomor' => null,
        ]);
        $rekeningOps = Rekening::create([
            'nama' => 'BSI Operasional',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7009876543',
            'atas_nama' => 'Masjid Bukit Palma',
        ]);

        $qrisFile = UploadedFile::fake()->image('qris-pembangunan.png');

        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Infaq Pembangunan BSI',
                'dana_id' => $this->pembangunan->id,
                'rekening_id' => $this->bsi->id,
                'qris' => $qrisFile,
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect();

        $kanalLengkap = KanalDonasi::query()->where('nama', 'Infaq Pembangunan BSI')->firstOrFail();
        $this->assertSame($this->pembangunan->id, $kanalLengkap->dana_id);
        $this->assertSame($this->bsi->id, $kanalLengkap->rekening_id);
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
                'rekening_id' => $rekeningTanpaNomor->id,
                'qris' => UploadedFile::fake()->image('qris-ops.jpg'),
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $kanalQrisSaja = KanalDonasi::query()->where('nama', 'QRIS Operasional')->firstOrFail();
        $this->assertNotNull($kanalQrisSaja->qris);

        // Kanal dengan nomor rekening saja (tanpa QRIS) diperbolehkan.
        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Transfer Operasional',
                'dana_id' => $this->operasional->id,
                'rekening_id' => $rekeningOps->id,
                'qris' => null,
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $kanalRekeningSaja = KanalDonasi::query()->where('nama', 'Transfer Operasional')->firstOrFail();
        $this->assertNull($kanalRekeningSaja->qris);

        // Nama unik divalidasi.
        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Infaq Pembangunan BSI',
                'dana_id' => $this->pembangunan->id,
                'rekening_id' => $this->bsi->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['nama' => 'unique']);

        Livewire::actingAs($this->bendahara)
            ->test(ListKanalDonasi::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$kanalLengkap, $kanalQrisSaja, $kanalRekeningSaja], inOrder: true)
            ->assertSee('Infaq Pembangunan BSI')
            ->assertSee('7001234567')
            ->assertSee('7009876543')
            ->assertSee('Ya')
            ->assertSee('Tidak');

        Livewire::actingAs($this->bendahara)
            ->test(EditKanalDonasi::class, ['record' => $kanalRekeningSaja->getRouteKey()])
            ->assertOk()
            ->fillForm([
                'nama' => 'Transfer Operasional BSI',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame('Transfer Operasional BSI', $kanalRekeningSaja->fresh()->nama);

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
                'qris' => ['palsu' => 'bukti-donasi/rahasia.jpg'],
            ])
            ->call('create');

        $kanalPathPalsu = KanalDonasi::query()->where('nama', 'Kanal Path Palsu')->first();
        $this->assertNotSame('bukti-donasi/rahasia.jpg', $kanalPathPalsu?->qris);
    }

    public function test_kanal_tanpa_nomor_dan_qris_ditolak(): void
    {
        Storage::fake('local');

        $rekeningTanpaNomor = Rekening::create([
            'nama' => 'Bank Tanpa Nomor',
            'jenis' => JenisRekening::Bank,
            'nomor' => null,
        ]);

        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Kanal Kosong',
                'dana_id' => $this->pembangunan->id,
                'rekening_id' => $rekeningTanpaNomor->id,
                'qris' => null,
            ])
            ->call('create')
            ->assertHasFormErrors(['rekening_id'])
            ->assertSee('Rekening ini belum punya nomor. Isi nomornya di menu Rekening, atau unggah QRIS.');

        $this->assertSame(0, KanalDonasi::query()->count());

        $kanal = KanalDonasi::create([
            'nama' => 'Kanal Awal QRIS',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $rekeningTanpaNomor->id,
            'qris' => UploadedFile::fake()->image('qris.png')->store('kanal-qris', 'local'),
        ]);

        Livewire::actingAs($this->bendahara)
            ->test(EditKanalDonasi::class, ['record' => $kanal->getRouteKey()])
            ->fillForm([
                'qris' => [],
            ])
            ->call('save')
            ->assertHasFormErrors(['rekening_id'])
            ->assertSee('Rekening ini belum punya nomor. Isi nomornya di menu Rekening, atau unggah QRIS.');

        $this->assertNotNull($kanal->fresh()->qris);
    }

    public function test_nomor_rekening_hanya_angka_dan_spasi(): void
    {
        Livewire::actingAs($this->bendahara)
            ->test(CreateRekening::class)
            ->assertFormFieldHidden('bank')
            ->assertFormFieldHidden('nomor')
            ->assertFormFieldHidden('atas_nama')
            ->fillForm([
                'jenis' => JenisRekening::Tunai->value,
            ])
            ->assertFormFieldHidden('bank')
            ->assertFormFieldHidden('nomor')
            ->assertFormFieldHidden('atas_nama')
            ->fillForm([
                'nama' => 'BSI Uji',
                'jenis' => JenisRekening::Bank->value,
                'bank' => 'BSI',
                'nomor' => '12-34',
                'atas_nama' => 'Masjid Contoh',
            ])
            ->assertFormFieldVisible('bank')
            ->assertFormFieldVisible('nomor')
            ->assertFormFieldVisible('atas_nama')
            ->call('create')
            ->assertHasFormErrors(['nomor'])
            ->assertSee('Nomor rekening hanya boleh berisi angka dan spasi.')
            ->fillForm([
                'nomor' => '7123 456 789',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $rekening = Rekening::query()->where('nama', 'BSI Uji')->firstOrFail();
        $this->assertSame('BSI', $rekening->bank);
        $this->assertSame('7123 456 789', $rekening->nomor);
        $this->assertSame('Masjid Contoh', $rekening->atas_nama);

        Livewire::actingAs($this->bendahara)
            ->test(ListRekening::class)
            ->assertOk()
            ->assertSee('Bank')
            ->assertSee('Nomor rekening')
            ->assertSee('BSI')
            ->assertSee('7123 456 789');
    }

    public function test_kanal_hanya_rekening_bank_dan_dana_aktif(): void
    {
        $danaNonaktif = Dana::create(['nama' => 'Dana Lama', 'aktif' => false]);
        $bankNonaktif = Rekening::create([
            'nama' => 'Bank Lama',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001112223',
            'aktif' => false,
        ]);

        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Kanal Tunai',
                'dana_id' => $this->pembangunan->id,
                'rekening_id' => $this->kasTunai->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['rekening_id']);

        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Kanal Bank Nonaktif',
                'dana_id' => $this->pembangunan->id,
                'rekening_id' => $bankNonaktif->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['rekening_id']);

        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Kanal Dana Nonaktif',
                'dana_id' => $danaNonaktif->id,
                'rekening_id' => $this->bsi->id,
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
        ]);

        $kanalKosong = KanalDonasi::create([
            'nama' => 'Kanal Kosong',
            'dana_id' => $this->operasional->id,
            'rekening_id' => $this->bsi->id,
        ]);

        KonfirmasiDonasi::create([
            'user_id' => $jamaah->id,
            'kanal_donasi_id' => $kanalTerpakai->id,
            'nominal' => 100_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'bukti-donasi/uji123.jpg',
            'status' => StatusKonfirmasi::Menunggu,
        ]);

        $responsHapus = Gate::forUser($this->bendahara)->inspect('delete', $kanalTerpakai);
        $this->assertTrue($responsHapus->denied());
        $this->assertSame('Sudah dipakai di Konfirmasi Donasi. Nonaktifkan lewat Ubah.', $responsHapus->message());

        $this->assertFalse(Gate::forUser($this->bendahara)->allows('delete', $kanalTerpakai));
        $this->assertTrue(Gate::forUser($this->bendahara)->allows('delete', $kanalKosong));
        $this->assertFalse(Gate::forUser($this->bendahara)->allows('deleteAny', KanalDonasi::class));

        Livewire::actingAs($this->bendahara)
            ->test(EditKanalDonasi::class, ['record' => $kanalTerpakai->getRouteKey()])
            ->assertOk()
            ->assertActionVisible('delete')
            ->assertActionDisabled('delete')
            ->callAction(DeleteAction::class);

        $this->assertModelExists($kanalTerpakai);

        Livewire::actingAs($this->bendahara)
            ->test(EditKanalDonasi::class, ['record' => $kanalKosong->getRouteKey()])
            ->assertOk()
            ->assertActionVisible('delete')
            ->assertActionEnabled('delete');

        Livewire::actingAs($this->bendahara)
            ->test(ListKanalDonasi::class)
            ->assertOk()
            ->assertActionVisible(TestAction::make('delete')->table($kanalTerpakai))
            ->assertActionDisabled(TestAction::make('delete')->table($kanalTerpakai))
            ->callTableAction(DeleteAction::class, $kanalTerpakai)
            ->assertActionVisible(TestAction::make('delete')->table($kanalKosong))
            ->assertActionEnabled(TestAction::make('delete')->table($kanalKosong))
            ->callAction(TestAction::make('delete')->table($kanalKosong))
            ->assertNotified();

        $this->assertDatabaseMissing('kanal_donasi', ['id' => $kanalKosong->id]);
        $this->assertModelExists($kanalTerpakai);

        foreach ([Role::StafKeuangan, Role::Pimpinan] as $role) {
            $pengguna = User::factory()->withRoles($role)->create();
            $responsNonBendahara = Gate::forUser($pengguna)->inspect('delete', $kanalTerpakai);

            $this->assertTrue($responsNonBendahara->denied());
            $this->assertNull($responsNonBendahara->message());

            Livewire::actingAs($pengguna)
                ->test(ListKanalDonasi::class)
                ->assertOk()
                ->assertActionHidden(TestAction::make('delete')->table($kanalTerpakai));
        }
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
            $this->assertFalse(Gate::forUser($pengguna)->allows('reorder', KanalDonasi::class));

            $this->assertTrue(Gate::forUser($pengguna)->allows('viewAny', Kampanye::class));
            $this->assertTrue(Gate::forUser($pengguna)->allows('view', $kampanye));
            $this->assertFalse(Gate::forUser($pengguna)->allows('create', Kampanye::class));
            $this->assertFalse(Gate::forUser($pengguna)->allows('update', $kampanye));
            $this->assertFalse(Gate::forUser($pengguna)->allows('delete', $kampanye));
            $this->assertFalse(Gate::forUser($pengguna)->allows('deleteAny', Kampanye::class));
            $this->assertFalse(Gate::forUser($pengguna)->allows('reorder', Kampanye::class));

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

    public function test_hanya_bendahara_yang_bisa_mengurutkan_kanal_dan_kampanye(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();

        $kanalPertama = KanalDonasi::create([
            'nama' => 'Kanal Pertama',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'urutan' => 1,
        ]);
        $kanalKedua = KanalDonasi::create([
            'nama' => 'Kanal Kedua',
            'dana_id' => $this->operasional->id,
            'rekening_id' => $this->bsi->id,
            'urutan' => 2,
        ]);

        $kampanyePertama = Kampanye::create([
            'judul' => 'Kampanye Pertama',
            'dana_id' => $this->pembangunan->id,
            'target' => 100_000_000,
            'mulai' => '2026-11-01',
            'urutan' => 1,
        ]);
        $kampanyeKedua = Kampanye::create([
            'judul' => 'Kampanye Kedua',
            'dana_id' => $this->operasional->id,
            'target' => 50_000_000,
            'mulai' => '2026-11-01',
            'urutan' => 2,
        ]);

        $this->assertTrue(Gate::forUser($this->bendahara)->allows('reorder', KanalDonasi::class));
        $this->assertTrue(Gate::forUser($this->bendahara)->allows('reorder', Kampanye::class));

        $komponenKanalBendahara = Livewire::actingAs($this->bendahara)
            ->test(ListKanalDonasi::class)
            ->assertOk();
        $this->assertTrue($komponenKanalBendahara->instance()->getTable()->isReorderable());

        $komponenKampanyeBendahara = Livewire::actingAs($this->bendahara)
            ->test(ListKampanye::class)
            ->assertOk();
        $this->assertTrue($komponenKampanyeBendahara->instance()->getTable()->isReorderable());

        foreach ([$staf, $pimpinan] as $pengguna) {
            $this->assertFalse(Gate::forUser($pengguna)->allows('reorder', KanalDonasi::class));
            $this->assertFalse(Gate::forUser($pengguna)->allows('reorder', Kampanye::class));

            $komponenKanal = Livewire::actingAs($pengguna)
                ->test(ListKanalDonasi::class)
                ->assertOk();
            $this->assertFalse($komponenKanal->instance()->getTable()->isReorderable());

            $komponenKanal->call('reorderTable', [(string) $kanalKedua->getKey(), (string) $kanalPertama->getKey()]);
            $this->assertSame(1, $kanalPertama->fresh()->urutan);
            $this->assertSame(2, $kanalKedua->fresh()->urutan);

            $komponenKampanye = Livewire::actingAs($pengguna)
                ->test(ListKampanye::class)
                ->assertOk();
            $this->assertFalse($komponenKampanye->instance()->getTable()->isReorderable());

            $komponenKampanye->call('reorderTable', [(string) $kampanyeKedua->getKey(), (string) $kampanyePertama->getKey()]);
            $this->assertSame(1, $kampanyePertama->fresh()->urutan);
            $this->assertSame(2, $kampanyeKedua->fresh()->urutan);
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

    public function test_qris_butuh_login(): void
    {
        Storage::fake('local');

        $path = UploadedFile::fake()->image('qris.png')->store('kanal-qris', 'local');

        $kanal = KanalDonasi::create([
            'nama' => 'QRIS Masjid',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'qris' => $path,
            'aktif' => true,
        ]);

        $this->get(route('donasi.qris', $kanal))
            ->assertRedirect(route('login'));

        // User baru tanpa Data Diri tetap bisa mengakses gambar QRIS sesudah masuk.
        $tanpaDataDiri = User::factory()->tanpaDataDiri()->create();
        $response = $this->actingAs($tanpaDataDiri)
            ->get(route('donasi.qris', $kanal));
        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('max-age=3600', $cacheControl);
        $this->assertStringNotContainsString('public', $cacheControl);

        $kanalTanpaQris = KanalDonasi::create([
            'nama' => 'Tanpa QRIS',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'qris' => null,
            'aktif' => true,
        ]);
        $this->actingAs($tanpaDataDiri)->get(route('donasi.qris', $kanalTanpaQris))->assertNotFound();

        $kanalBerkasHilang = KanalDonasi::create([
            'nama' => 'Berkas Hilang',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'qris' => 'kanal-qris/tidak-ada.png',
            'aktif' => true,
        ]);
        $this->actingAs($tanpaDataDiri)->get(route('donasi.qris', $kanalBerkasHilang))->assertNotFound();
    }

    public function test_qris_kanal_nonaktif_404(): void
    {
        Storage::fake('local');

        $path = UploadedFile::fake()->image('qris.png')->store('kanal-qris', 'local');

        $kanal = KanalDonasi::create([
            'nama' => 'QRIS Nonaktif',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'qris' => $path,
            'aktif' => false,
        ]);

        $this->actingAs($this->bendahara)
            ->get(route('donasi.qris', $kanal))
            ->assertNotFound();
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

    public function test_form_kampanye_tanpa_urutan_dan_tabel_bisa_diurutkan_seret_geser(): void
    {
        $kanalPertama = KanalDonasi::create([
            'nama' => 'Kanal Pertama',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'urutan' => 1,
            'aktif' => true,
        ]);
        $kanalKedua = KanalDonasi::create([
            'nama' => 'Kanal Kedua',
            'dana_id' => $this->operasional->id,
            'rekening_id' => $this->bsi->id,
            'urutan' => 2,
            'aktif' => true,
        ]);

        $kampanyePertama = Kampanye::create([
            'judul' => 'Kampanye Pertama',
            'dana_id' => $this->pembangunan->id,
            'target' => 100_000_000,
            'mulai' => '2026-11-01',
            'urutan' => 1,
            'aktif' => true,
        ]);
        $kampanyeKedua = Kampanye::create([
            'judul' => 'Kampanye Kedua',
            'dana_id' => $this->operasional->id,
            'target' => 50_000_000,
            'mulai' => '2026-11-01',
            'urutan' => 2,
            'aktif' => true,
        ]);

        Livewire::actingAs($this->bendahara)
            ->test(CreateKampanye::class)
            ->assertOk()
            ->assertFormFieldDoesNotExist('urutan');

        Livewire::actingAs($this->bendahara)
            ->test(EditKampanye::class, ['record' => $kampanyePertama->getRouteKey()])
            ->assertOk()
            ->assertFormFieldDoesNotExist('urutan');

        $komponenKanal = Livewire::actingAs($this->bendahara)
            ->test(ListKanalDonasi::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$kanalPertama, $kanalKedua], inOrder: true);

        $tabelKanal = $komponenKanal->instance()->getTable();
        $this->assertTrue($tabelKanal->isReorderable());
        $this->assertSame('urutan', $tabelKanal->getReorderColumn());
        $this->assertNull($tabelKanal->getColumn('urutan'));

        $komponenKanal->call('reorderTable', [(string) $kanalKedua->getKey(), (string) $kanalPertama->getKey()]);

        $this->assertLessThan($kanalPertama->fresh()->urutan, $kanalKedua->fresh()->urutan);

        Livewire::actingAs($this->bendahara)
            ->test(ListKanalDonasi::class)
            ->assertCanSeeTableRecords([$kanalKedua->fresh(), $kanalPertama->fresh()], inOrder: true);

        $komponenKampanye = Livewire::actingAs($this->bendahara)
            ->test(ListKampanye::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$kampanyePertama, $kampanyeKedua], inOrder: true);

        $tabelKampanye = $komponenKampanye->instance()->getTable();
        $this->assertTrue($tabelKampanye->isReorderable());
        $this->assertSame('urutan', $tabelKampanye->getReorderColumn());
        $this->assertNull($tabelKampanye->getColumn('urutan'));

        $komponenKampanye->call('reorderTable', [(string) $kampanyeKedua->getKey(), (string) $kampanyePertama->getKey()]);

        $this->assertLessThan($kampanyePertama->fresh()->urutan, $kampanyeKedua->fresh()->urutan);

        Livewire::actingAs($this->bendahara)
            ->test(ListKampanye::class)
            ->assertCanSeeTableRecords([$kampanyeKedua->fresh(), $kampanyePertama->fresh()], inOrder: true);

        $this->get(route('donasi'))
            ->assertOk()
            ->assertSeeInOrder(['Kampanye Kedua', 'Kampanye Pertama']);

        $this->actingAs($this->bendahara)
            ->get(TransferManual::getUrl())
            ->assertOk()
            ->assertSeeInOrder(['Kanal Kedua', 'Kanal Pertama']);
    }

    public function test_urutan_otomatis_bertambah_saat_membuat_kanal_dan_kampanye(): void
    {
        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Kanal Pertama',
                'dana_id' => $this->pembangunan->id,
                'rekening_id' => $this->bsi->id,
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        Livewire::actingAs($this->bendahara)
            ->test(CreateKanalDonasi::class)
            ->fillForm([
                'nama' => 'Kanal Kedua',
                'dana_id' => $this->operasional->id,
                'rekening_id' => $this->bsi->id,
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $kanal1 = KanalDonasi::query()->where('nama', 'Kanal Pertama')->firstOrFail();
        $kanal2 = KanalDonasi::query()->where('nama', 'Kanal Kedua')->firstOrFail();
        $kanal3 = KanalDonasi::create([
            'nama' => 'Kanal Seeder',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'urutan' => 5,
            'aktif' => true,
        ]);
        $kanal4 = KanalDonasi::create([
            'nama' => 'Kanal Nol',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'urutan' => 0,
            'aktif' => true,
        ]);
        $kanal5 = KanalDonasi::create([
            'nama' => 'Kanal Null',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'urutan' => null,
            'aktif' => true,
        ]);

        $this->assertSame(1, $kanal1->urutan);
        $this->assertSame(2, $kanal2->urutan);
        $this->assertSame(5, $kanal3->urutan);
        $this->assertSame(6, $kanal4->urutan);
        $this->assertSame(7, $kanal5->urutan);

        Livewire::actingAs($this->bendahara)
            ->test(CreateKampanye::class)
            ->fillForm([
                'judul' => 'Kampanye Pertama',
                'dana_id' => $this->pembangunan->id,
                'target' => 100_000_000,
                'mulai' => '2026-11-01',
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        Livewire::actingAs($this->bendahara)
            ->test(CreateKampanye::class)
            ->fillForm([
                'judul' => 'Kampanye Kedua',
                'dana_id' => $this->operasional->id,
                'target' => 50_000_000,
                'mulai' => '2026-11-01',
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $kampanye1 = Kampanye::query()->where('judul', 'Kampanye Pertama')->firstOrFail();
        $kampanye2 = Kampanye::query()->where('judul', 'Kampanye Kedua')->firstOrFail();
        $kampanye3 = Kampanye::create([
            'judul' => 'Kampanye Seeder',
            'dana_id' => $this->pembangunan->id,
            'target' => 50_000_000,
            'mulai' => '2026-11-01',
            'urutan' => 5,
            'aktif' => true,
        ]);
        $kampanye4 = Kampanye::create([
            'judul' => 'Kampanye Nol',
            'dana_id' => $this->pembangunan->id,
            'target' => 50_000_000,
            'mulai' => '2026-11-01',
            'urutan' => 0,
            'aktif' => true,
        ]);
        $kampanye5 = Kampanye::create([
            'judul' => 'Kampanye Null',
            'dana_id' => $this->pembangunan->id,
            'target' => 50_000_000,
            'mulai' => '2026-11-01',
            'urutan' => null,
            'aktif' => true,
        ]);

        $this->assertSame(1, $kampanye1->urutan);
        $this->assertSame(2, $kampanye2->urutan);
        $this->assertSame(5, $kampanye3->urutan);
        $this->assertSame(6, $kampanye4->urutan);
        $this->assertSame(7, $kampanye5->urutan);

        // Urutan sama di halaman Dasbor/publik tetap diurutkan berdasarkan id menaik.
        $kanalSama = KanalDonasi::create([
            'nama' => 'Kanal Urutan Sama',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'urutan' => 1,
            'aktif' => true,
        ]);
        $kampanyeSama = Kampanye::create([
            'judul' => 'Kampanye Urutan Sama',
            'dana_id' => $this->pembangunan->id,
            'target' => 50_000_000,
            'mulai' => '2026-11-01',
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->assertGreaterThan($kanal1->id, $kanalSama->id);
        $this->assertGreaterThan($kampanye1->id, $kampanyeSama->id);

        $this->get(route('donasi'))
            ->assertOk()
            ->assertSeeInOrder(['Kampanye Pertama', 'Kampanye Urutan Sama', 'Kampanye Kedua']);

        $this->actingAs($this->bendahara)
            ->get(TransferManual::getUrl())
            ->assertOk()
            ->assertSeeInOrder(['Kanal Pertama', 'Kanal Urutan Sama', 'Kanal Kedua']);
    }
}

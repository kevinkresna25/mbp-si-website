<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Filament\Resources\Dana\DanaResource;
use App\Filament\Resources\Dana\Pages\CreateDana;
use App\Filament\Resources\Dana\Pages\EditDana;
use App\Filament\Resources\Dana\Pages\ListDana;
use App\Filament\Resources\Kategori\KategoriResource;
use App\Filament\Resources\Kategori\Pages\CreateKategori;
use App\Filament\Resources\Kategori\Pages\EditKategori;
use App\Filament\Resources\Kategori\Pages\ListKategori;
use App\Filament\Resources\Rekening\Pages\CreateRekening;
use App\Filament\Resources\Rekening\Pages\EditRekening;
use App\Filament\Resources\Rekening\Pages\ListRekening;
use App\Filament\Resources\Rekening\RekeningResource;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\User;
use App\Support\Keuangan;
use Carbon\Carbon;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class KeuanganMasterTest extends TestCase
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

    public function test_bendahara_membuat_rekening_bsi(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();

        $this->assertSame('Keuangan', DanaResource::getNavigationGroup());
        $this->assertSame('Keuangan', RekeningResource::getNavigationGroup());
        $this->assertSame('Keuangan', KategoriResource::getNavigationGroup());
        $this->assertSame('Dana', DanaResource::getPluralModelLabel());
        $this->assertSame('Rekening', RekeningResource::getPluralModelLabel());
        $this->assertSame('Kategori', KategoriResource::getPluralModelLabel());

        $this->actingAs($bendahara)
            ->get(RekeningResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Rekening')
            ->assertSee('Kas Tunai')
            ->assertSee('Tunai')
            ->assertSee('Rp0');

        $this->actingAs($bendahara)
            ->get(RekeningResource::getUrl('create'))
            ->assertOk();

        Livewire::actingAs($bendahara)
            ->test(CreateRekening::class)
            ->fillForm([
                'nama' => 'BSI',
                'jenis' => JenisRekening::Bank->value,
                'nomor' => '7001234567',
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect();

        $bsi = Rekening::query()->where('nama', 'BSI')->firstOrFail();
        $this->assertSame(JenisRekening::Bank, $bsi->jenis);
        $this->assertSame('7001234567', $bsi->nomor);
        $this->assertTrue($bsi->aktif);

        Livewire::actingAs($bendahara)
            ->test(CreateRekening::class)
            ->fillForm([
                'nama' => 'BSI Pembangunan',
                'jenis' => JenisRekening::Bank->value,
                'nomor' => null,
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $bsiPembangunan = Rekening::query()->where('nama', 'BSI Pembangunan')->firstOrFail();
        $this->assertNull($bsiPembangunan->nomor);

        Livewire::actingAs($bendahara)
            ->test(CreateRekening::class)
            ->fillForm([
                'nama' => 'BSI',
                'jenis' => JenisRekening::Bank->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['nama' => 'unique']);

        Livewire::actingAs($bendahara)
            ->test(ListRekening::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$this->kasTunai(), $bsi, $bsiPembangunan])
            ->assertSee('BSI')
            ->assertSee('7001234567');
    }

    public function test_staf_dan_pimpinan_melihat_tanpa_edit(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $kategori = $this->kategori('Infaq Kotak Jumat');

        foreach ([$staf, $pimpinan] as $pengguna) {
            $this->assertTrue(Gate::forUser($pengguna)->allows('viewAny', Dana::class));
            $this->assertTrue(Gate::forUser($pengguna)->allows('view', $operasional));
            $this->assertFalse(Gate::forUser($pengguna)->allows('create', Dana::class));
            $this->assertFalse(Gate::forUser($pengguna)->allows('update', $operasional));
            $this->assertFalse(Gate::forUser($pengguna)->allows('delete', $operasional));
            $this->assertFalse(Gate::forUser($pengguna)->allows('deleteAny', Dana::class));

            $this->assertTrue(Gate::forUser($pengguna)->allows('viewAny', Rekening::class));
            $this->assertFalse(Gate::forUser($pengguna)->allows('create', Rekening::class));
            $this->assertFalse(Gate::forUser($pengguna)->allows('update', $kasTunai));
            $this->assertFalse(Gate::forUser($pengguna)->allows('delete', $kasTunai));
            $this->assertFalse(Gate::forUser($pengguna)->allows('deleteAny', Rekening::class));

            $this->assertTrue(Gate::forUser($pengguna)->allows('viewAny', Kategori::class));
            $this->assertFalse(Gate::forUser($pengguna)->allows('create', Kategori::class));
            $this->assertFalse(Gate::forUser($pengguna)->allows('update', $kategori));
            $this->assertFalse(Gate::forUser($pengguna)->allows('delete', $kategori));
            $this->assertFalse(Gate::forUser($pengguna)->allows('deleteAny', Kategori::class));

            $this->actingAs($pengguna)->get(DanaResource::getUrl('index'))->assertOk();
            $this->actingAs($pengguna)->get(RekeningResource::getUrl('index'))->assertOk();
            $this->actingAs($pengguna)->get(KategoriResource::getUrl('index'))->assertOk();

            $this->actingAs($pengguna)->get(DanaResource::getUrl('create'))->assertForbidden();
            $this->actingAs($pengguna)->get(RekeningResource::getUrl('create'))->assertForbidden();
            $this->actingAs($pengguna)->get(KategoriResource::getUrl('create'))->assertForbidden();

            $this->actingAs($pengguna)->get(DanaResource::getUrl('edit', ['record' => $operasional]))->assertForbidden();
            $this->actingAs($pengguna)->get(RekeningResource::getUrl('edit', ['record' => $kasTunai]))->assertForbidden();
            $this->actingAs($pengguna)->get(KategoriResource::getUrl('edit', ['record' => $kategori]))->assertForbidden();

            Livewire::actingAs($pengguna)
                ->test(ListDana::class)
                ->assertOk()
                ->assertCanSeeTableRecords([$operasional])
                ->assertActionHidden('create')
                ->assertActionHidden(TestAction::make('edit')->table($operasional))
                ->assertActionHidden(TestAction::make('delete')->table($operasional));

            Livewire::actingAs($pengguna)
                ->test(ListRekening::class)
                ->assertOk()
                ->assertCanSeeTableRecords([$kasTunai])
                ->assertActionHidden('create')
                ->assertActionHidden(TestAction::make('edit')->table($kasTunai))
                ->assertActionHidden(TestAction::make('delete')->table($kasTunai));

            Livewire::actingAs($pengguna)
                ->test(ListKategori::class)
                ->assertOk()
                ->assertCanSeeTableRecords([$kategori])
                ->assertActionHidden('create')
                ->assertActionHidden(TestAction::make('edit')->table($kategori))
                ->assertActionHidden(TestAction::make('delete')->table($kategori));

            Livewire::actingAs($pengguna)->test(CreateDana::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(CreateRekening::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(CreateKategori::class)->assertForbidden();
        }
    }

    public function test_admin_tanpa_peran_keuangan_403(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $panitiaZakat = User::factory()->withRoles(Role::PanitiaZakat)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $kategori = $this->kategori('Infaq Kotak Jumat');

        foreach ([$admin, $panitiaZakat] as $pengguna) {
            $this->assertFalse(Gate::forUser($pengguna)->allows('viewAny', Dana::class));
            $this->assertFalse(Gate::forUser($pengguna)->allows('viewAny', Rekening::class));
            $this->assertFalse(Gate::forUser($pengguna)->allows('viewAny', Kategori::class));

            $this->actingAs($pengguna)->get(DanaResource::getUrl('index'))->assertForbidden();
            $this->actingAs($pengguna)->get(RekeningResource::getUrl('index'))->assertForbidden();
            $this->actingAs($pengguna)->get(KategoriResource::getUrl('index'))->assertForbidden();

            $this->actingAs($pengguna)->get(DanaResource::getUrl('create'))->assertForbidden();
            $this->actingAs($pengguna)->get(RekeningResource::getUrl('create'))->assertForbidden();
            $this->actingAs($pengguna)->get(KategoriResource::getUrl('create'))->assertForbidden();

            $this->actingAs($pengguna)->get(DanaResource::getUrl('edit', ['record' => $operasional]))->assertForbidden();
            $this->actingAs($pengguna)->get(RekeningResource::getUrl('edit', ['record' => $kasTunai]))->assertForbidden();
            $this->actingAs($pengguna)->get(KategoriResource::getUrl('edit', ['record' => $kategori]))->assertForbidden();

            Livewire::actingAs($pengguna)->test(ListDana::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(ListRekening::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(ListKategori::class)->assertForbidden();
        }
    }

    public function test_dana_bawaan_tidak_bisa_dihapus_atau_dinonaktifkan(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $daftarBawaan = [
            $this->dana('operasional'),
            $this->dana('pembangunan'),
            $this->dana('zakat_fitrah'),
            $this->dana('zakat_mal'),
        ];
        $operasional = $daftarBawaan[0];
        $sosial = Dana::create(['nama' => 'Sosial']);

        foreach ($daftarBawaan as $danaBawaan) {
            $responsHapus = Gate::forUser($bendahara)->inspect('delete', $danaBawaan);
            $this->assertTrue($responsHapus->denied());
            $this->assertSame('Dana bawaan tidak bisa dihapus.', $responsHapus->message());
            $this->assertFalse(Gate::forUser($bendahara)->allows('delete', $danaBawaan));
        }

        $this->assertTrue(Gate::forUser($bendahara)->allows('delete', $sosial));

        $daftarTest = Livewire::actingAs($bendahara)
            ->test(ListDana::class)
            ->assertOk()
            ->assertCanSeeTableRecords([...$daftarBawaan, $sosial])
            ->assertSee('Ya')
            ->assertSee('Tidak')
            ->assertActionVisible(TestAction::make('delete')->table($sosial))
            ->assertActionEnabled(TestAction::make('delete')->table($sosial));

        foreach ($daftarBawaan as $danaBawaan) {
            $daftarTest
                ->assertActionVisible(TestAction::make('delete')->table($danaBawaan))
                ->assertActionDisabled(TestAction::make('delete')->table($danaBawaan))
                ->callTableAction(DeleteAction::class, $danaBawaan);

            $this->assertModelExists($danaBawaan);
        }

        Livewire::actingAs($bendahara)
            ->test(EditDana::class, ['record' => $operasional->getRouteKey()])
            ->assertOk()
            ->assertActionVisible('delete')
            ->assertActionDisabled('delete')
            ->callAction(DeleteAction::class)
            ->fillForm([
                'aktif' => false,
            ])
            ->call('save')
            ->assertHasFormErrors(['aktif'])
            ->assertSee('Dana Bawaan tidak bisa dinonaktifkan.');

        $this->assertModelExists($operasional);

        $operasional->refresh();
        $this->assertTrue($operasional->aktif);

        Livewire::actingAs($bendahara)
            ->test(EditDana::class, ['record' => $operasional->getRouteKey()])
            ->fillForm([
                'nama' => 'Operasional Utama',
                'aktif' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $operasional->refresh();
        $this->assertSame('Operasional Utama', $operasional->nama);
        $this->assertTrue($operasional->aktif);

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $this->kategori('Pemasukan Umum')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $this->kasTunai()->id,
            'nominal' => 100000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);

        $responsDipakai = Gate::forUser($bendahara)->inspect('delete', $operasional);
        $this->assertTrue($responsDipakai->denied());
        $this->assertSame('Dana bawaan tidak bisa dihapus.', $responsDipakai->message());

        foreach ([$staf, $pimpinan] as $nonBendahara) {
            $responsNonBendahara = Gate::forUser($nonBendahara)->inspect('delete', $operasional);
            $this->assertTrue($responsNonBendahara->denied());
            $this->assertNull($responsNonBendahara->message());

            Livewire::actingAs($nonBendahara)
                ->test(ListDana::class)
                ->assertOk()
                ->assertActionHidden(TestAction::make('delete')->table($operasional));
        }
    }

    public function test_kategori_terpakai_tidak_bisa_dihapus(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $listrik = $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran);

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 150000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);

        $responsHapus = Gate::forUser($bendahara)->inspect('delete', $infaqJumat);
        $this->assertTrue($responsHapus->denied());
        $this->assertSame('Sudah dipakai di Transaksi. Nonaktifkan lewat Ubah.', $responsHapus->message());
        $this->assertFalse(Gate::forUser($bendahara)->allows('delete', $infaqJumat));
        $this->assertFalse(Gate::forUser($bendahara)->allows('deleteAny', Kategori::class));

        Livewire::actingAs($bendahara)
            ->test(ListKategori::class)
            ->assertOk()
            ->assertActionVisible(TestAction::make('delete')->table($infaqJumat))
            ->assertActionDisabled(TestAction::make('delete')->table($infaqJumat))
            ->assertActionVisible(TestAction::make('delete')->table($listrik))
            ->assertActionEnabled(TestAction::make('delete')->table($listrik))
            ->filterTable('jenis', JenisKategori::Pemasukan->value)
            ->assertCanSeeTableRecords([$infaqJumat])
            ->assertCanNotSeeTableRecords([$listrik]);

        Livewire::actingAs($bendahara)
            ->test(EditKategori::class, ['record' => $infaqJumat->getRouteKey()])
            ->assertOk()
            ->assertActionVisible('delete')
            ->assertActionDisabled('delete')
            ->assertFormFieldDisabled('jenis')
            ->fillForm([
                'nama' => 'Infaq Kotak Jumat',
                'aktif' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $infaqJumat->refresh();
        $this->assertFalse($infaqJumat->aktif);
        $this->assertSame(JenisKategori::Pemasukan, $infaqJumat->jenis);

        Livewire::actingAs($bendahara)
            ->test(ListKategori::class)
            ->filterTable('aktif', false)
            ->assertCanSeeTableRecords([$infaqJumat])
            ->assertCanNotSeeTableRecords([$listrik]);
    }

    public function test_kategori_belum_terpakai_bisa_dihapus(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();

        Livewire::actingAs($bendahara)
            ->test(CreateKategori::class)
            ->fillForm([
                'nama' => 'Donasi Khusus',
                'jenis' => JenisKategori::Pemasukan->value,
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $kategori = Kategori::query()->where('nama', 'Donasi Khusus')->firstOrFail();

        Livewire::actingAs($bendahara)
            ->test(CreateKategori::class)
            ->fillForm([
                'nama' => 'Donasi Khusus',
                'jenis' => JenisKategori::Pemasukan->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['nama' => 'unique']);

        Livewire::actingAs($bendahara)
            ->test(CreateKategori::class)
            ->fillForm([
                'nama' => 'Donasi Khusus',
                'jenis' => JenisKategori::Pengeluaran->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $kategoriPengeluaran = Kategori::query()
            ->where('nama', 'Donasi Khusus')
            ->where('jenis', JenisKategori::Pengeluaran)
            ->firstOrFail();

        $this->assertTrue(Gate::forUser($bendahara)->allows('delete', $kategori));

        Livewire::actingAs($bendahara)
            ->test(EditKategori::class, ['record' => $kategori->getRouteKey()])
            ->assertOk()
            ->assertActionVisible('delete')
            ->assertFormFieldEnabled('jenis')
            ->fillForm([
                'nama' => 'Donasi Khusus Diubah',
                'jenis' => JenisKategori::Pengeluaran->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $kategori->refresh();
        $this->assertSame('Donasi Khusus Diubah', $kategori->nama);
        $this->assertSame(JenisKategori::Pengeluaran, $kategori->jenis);

        Livewire::actingAs($bendahara)
            ->test(ListKategori::class)
            ->assertActionVisible(TestAction::make('delete')->table($kategori))
            ->callAction(TestAction::make('delete')->table($kategori))
            ->assertNotified();

        $this->assertDatabaseMissing('kategori', ['id' => $kategori->id]);
        $this->assertDatabaseHas('kategori', ['id' => $kategoriPengeluaran->id]);
    }

    public function test_rekening_bersaldo_tidak_bisa_dinonaktifkan(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $listrik = $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran);
        $bsi = Rekening::create([
            'nama' => 'BSI',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001234567',
        ]);

        $keuangan = app(Keuangan::class);
        $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $bsi->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);

        $responsHapus = Gate::forUser($bendahara)->inspect('delete', $bsi);
        $this->assertTrue($responsHapus->denied());
        $this->assertSame('Sudah dipakai di Transaksi. Nonaktifkan lewat Ubah.', $responsHapus->message());

        Livewire::actingAs($bendahara)
            ->test(ListRekening::class)
            ->assertSee('Rp500.000')
            ->assertActionVisible(TestAction::make('delete')->table($bsi))
            ->assertActionDisabled(TestAction::make('delete')->table($bsi));

        Livewire::actingAs($bendahara)
            ->test(EditRekening::class, ['record' => $bsi->getRouteKey()])
            ->assertOk()
            ->assertActionVisible('delete')
            ->assertActionDisabled('delete')
            ->fillForm([
                'aktif' => false,
            ])
            ->call('save')
            ->assertHasFormErrors(['aktif'])
            ->assertSee('Saldo masih Rp500.000; kosongkan dulu sebelum dinonaktifkan.');

        $bsi->refresh();
        $this->assertTrue($bsi->aktif);

        $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $listrik->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $bsi->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);

        Livewire::actingAs($bendahara)
            ->test(EditRekening::class, ['record' => $bsi->getRouteKey()])
            ->fillForm([
                'aktif' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $bsi->refresh();
        $this->assertFalse($bsi->aktif);
        $this->assertFalse(Gate::forUser($bendahara)->allows('delete', $bsi));
    }

    public function test_dana_tanpa_saldo_bisa_dinonaktifkan(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $konsumsi = $this->kategori('Konsumsi', JenisKategori::Pengeluaran);

        Livewire::actingAs($bendahara)
            ->test(CreateDana::class)
            ->fillForm([
                'nama' => 'Dana Acara',
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $danaAcara = Dana::query()->where('nama', 'Dana Acara')->firstOrFail();

        $keuangan = app(Keuangan::class);
        $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $danaAcara->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 250000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);

        Livewire::actingAs($bendahara)
            ->test(ListDana::class)
            ->assertSee('Rp250.000')
            ->assertActionVisible(TestAction::make('delete')->table($danaAcara))
            ->assertActionDisabled(TestAction::make('delete')->table($danaAcara));

        Livewire::actingAs($bendahara)
            ->test(EditDana::class, ['record' => $danaAcara->getRouteKey()])
            ->fillForm([
                'aktif' => false,
            ])
            ->call('save')
            ->assertHasFormErrors(['aktif'])
            ->assertSee('Saldo masih Rp250.000; kosongkan dulu sebelum dinonaktifkan.');

        $danaAcara->refresh();
        $this->assertTrue($danaAcara->aktif);

        $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $konsumsi->id,
            'dana_id' => $danaAcara->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 250000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);

        Livewire::actingAs($bendahara)
            ->test(EditDana::class, ['record' => $danaAcara->getRouteKey()])
            ->fillForm([
                'aktif' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $danaAcara->refresh();
        $this->assertFalse($danaAcara->aktif);

        $danaKosong = Dana::create(['nama' => 'Dana Cadangan']);

        Livewire::actingAs($bendahara)
            ->test(EditDana::class, ['record' => $danaKosong->getRouteKey()])
            ->fillForm([
                'aktif' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $danaKosong->refresh();
        $this->assertFalse($danaKosong->aktif);

        Livewire::actingAs($bendahara)
            ->test(ListDana::class)
            ->assertActionVisible(TestAction::make('delete')->table($danaKosong))
            ->callAction(TestAction::make('delete')->table($danaKosong))
            ->assertNotified();

        $this->assertDatabaseMissing('dana', ['id' => $danaKosong->id]);
    }

    public function test_tombol_hapus_terpakai_nonaktif_dengan_alasan(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();

        $danaDipakai = Dana::create(['nama' => 'Dana Kegiatan']);
        $danaKosong = Dana::create(['nama' => 'Dana Kosong']);
        $rekeningDipakai = Rekening::create([
            'nama' => 'BSI Dipakai',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001112223',
        ]);
        $rekeningKosong = Rekening::create([
            'nama' => 'BSI Kosong',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7004445556',
        ]);
        $kategoriDipakai = Kategori::create([
            'nama' => 'Kategori Dipakai',
            'jenis' => JenisKategori::Pemasukan,
        ]);
        $kategoriKosong = Kategori::create([
            'nama' => 'Kategori Kosong',
            'jenis' => JenisKategori::Pemasukan,
        ]);

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $kategoriDipakai->id,
            'dana_id' => $danaDipakai->id,
            'rekening_id' => $rekeningDipakai->id,
            'nominal' => 100000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);

        $pasangan = [
            [ListDana::class, EditDana::class, $danaDipakai, $danaKosong],
            [ListRekening::class, EditRekening::class, $rekeningDipakai, $rekeningKosong],
            [ListKategori::class, EditKategori::class, $kategoriDipakai, $kategoriKosong],
        ];

        foreach ($pasangan as [$halamanDaftar, $halamanEdit, $dipakai, $kosong]) {
            $respons = Gate::forUser($bendahara)->inspect('delete', $dipakai);
            $this->assertTrue($respons->denied());
            $this->assertSame('Sudah dipakai di Transaksi. Nonaktifkan lewat Ubah.', $respons->message());
            $this->assertTrue(Gate::forUser($bendahara)->allows('delete', $kosong));

            Livewire::actingAs($bendahara)
                ->test($halamanDaftar)
                ->assertOk()
                ->assertActionVisible(TestAction::make('delete')->table($dipakai))
                ->assertActionDisabled(TestAction::make('delete')->table($dipakai))
                ->callTableAction(DeleteAction::class, $dipakai)
                ->assertActionVisible(TestAction::make('delete')->table($kosong))
                ->assertActionEnabled(TestAction::make('delete')->table($kosong));

            $this->assertModelExists($dipakai);

            Livewire::actingAs($bendahara)
                ->test($halamanEdit, ['record' => $dipakai->getRouteKey()])
                ->assertOk()
                ->assertActionVisible('delete')
                ->assertActionDisabled('delete')
                ->callAction(DeleteAction::class);

            $this->assertModelExists($dipakai);

            Livewire::actingAs($bendahara)
                ->test($halamanEdit, ['record' => $kosong->getRouteKey()])
                ->assertOk()
                ->assertActionVisible('delete')
                ->assertActionEnabled('delete');

            foreach ([$staf, $pimpinan] as $nonBendahara) {
                $responsLain = Gate::forUser($nonBendahara)->inspect('delete', $dipakai);
                $this->assertTrue($responsLain->denied());
                $this->assertNull($responsLain->message());

                Livewire::actingAs($nonBendahara)
                    ->test($halamanDaftar)
                    ->assertOk()
                    ->assertActionHidden(TestAction::make('delete')->table($dipakai))
                    ->assertActionHidden(TestAction::make('delete')->table($kosong));
            }
        }
    }

    private function dana(string $kode): Dana
    {
        return Dana::query()->where('kode', $kode)->firstOrFail();
    }

    private function kasTunai(): Rekening
    {
        return Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
    }
}

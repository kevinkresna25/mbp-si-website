<?php

namespace Tests\Feature;

use App\Enums\Arah;
use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\JenisTransaksi;
use App\Enums\Role;
use App\Filament\Resources\Transaksi\Pages\ListTransaksi;
use App\Filament\Resources\Transaksi\TransaksiResource;
use App\Models\Dana;
use App\Models\Rekening;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Keuangan;
use Carbon\Carbon;
use DOMDocument;
use DOMXPath;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Select;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TransaksiResourceTest extends TestCase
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

    public function test_staf_mencatat_lewat_aksi(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create(['name' => 'Staf Amanah']);
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $this->assertSame('Keuangan', TransaksiResource::getNavigationGroup());
        $this->assertSame(1, TransaksiResource::getNavigationSort());
        $this->assertSame('Transaksi', TransaksiResource::getPluralModelLabel());
        $this->assertArrayHasKey('index', TransaksiResource::getPages());
        $this->assertArrayNotHasKey('create', TransaksiResource::getPages());
        $this->assertArrayNotHasKey('edit', TransaksiResource::getPages());
        $this->assertArrayNotHasKey('view', TransaksiResource::getPages());

        $this->actingAs($staf)
            ->get(TransaksiResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Transaksi');

        Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->assertOk()
            ->callAction('catat', data: [
                'tanggal' => '2026-11-24',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 500000,
                'keterangan' => 'Infaq Jumat pekan 4',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertSee('Infaq Kotak Jumat')
            ->assertSee('Rp500.000')
            ->assertCanNotRenderTableColumn('pembuat.name');

        $transaksi = Transaksi::query()->firstOrFail();
        $this->assertSame(JenisTransaksi::Biasa, $transaksi->jenis);
        $this->assertSame(Arah::Masuk, $transaksi->arah);
        $this->assertSame(500000, $transaksi->nominal);
        $this->assertSame($staf->id, $transaksi->dibuat_oleh);
        $this->assertSame('Infaq Jumat pekan 4', $transaksi->keterangan);
        $this->assertSame(500000, app(Keuangan::class)->saldo($operasional->id, $kasTunai->id));
    }

    public function test_pesan_saldo_tidak_cukup_tampil(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $listrik = $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran);

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 300000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->callAction('catat', data: [
                'tanggal' => '2026-11-24',
                'kategori_id' => $listrik->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 500000,
                'keterangan' => 'Tagihan PLN',
            ])
            ->assertOk()
            ->assertActionHalted('catat')
            ->assertNotified('Saldo Operasional di Kas Tunai tidak cukup. Tersedia Rp300.000.');

        $this->assertSame(1, Transaksi::query()->count());
        $this->assertSame(300000, app(Keuangan::class)->saldo($operasional->id, $kasTunai->id));
    }

    public function test_staf_tidak_melihat_aksi_saldo_awal_dan_pindah_dana(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();

        Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->assertActionVisible('catat')
            ->assertActionVisible('transfer')
            ->assertActionHidden('saldoAwal')
            ->assertActionHidden('pindahDana');

        Livewire::actingAs($bendahara)
            ->test(ListTransaksi::class)
            ->assertActionVisible('catat')
            ->assertActionVisible('transfer')
            ->assertActionVisible('saldoAwal')
            ->assertActionVisible('pindahDana');
    }

    public function test_pimpinan_tidak_melihat_aksi_tulis(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $transaksi = app(Keuangan::class)->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => 'Infaq Oktober',
            'bukti' => null,
        ], $bendahara);

        app(Keuangan::class)->tutupBuku(2026, 10, $bendahara);

        $this->actingAs($pimpinan)
            ->get(TransaksiResource::getUrl('index'))
            ->assertOk();

        Livewire::actingAs($pimpinan)
            ->test(ListTransaksi::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$transaksi])
            ->assertActionHidden('catat')
            ->assertActionHidden('transfer')
            ->assertActionHidden('pindahDana')
            ->assertActionHidden('saldoAwal')
            ->assertActionHidden(TestAction::make('koreksi')->table($transaksi))
            ->assertActionHidden(TestAction::make('batalkan')->table($transaksi))
            ->assertActionHidden(TestAction::make('penyesuaian')->table($transaksi));
    }

    public function test_batalkan_lewat_aksi_baris(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $transaksi = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 250000,
            'keterangan' => 'Salah catat nominal',
            'bukti' => null,
        ], $staf);

        Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->assertCanSeeTableRecords([$transaksi])
            ->callAction(TestAction::make('batalkan')->table($transaksi), data: [
                'alasan' => 'Input ganda',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertCanNotSeeTableRecords([$transaksi])
            ->filterTable('tampilkan_dibatalkan')
            ->assertCanSeeTableRecords([$transaksi])
            ->assertSee('Dibatalkan');

        $transaksi->refresh();
        $this->assertTrue($transaksi->isDibatalkan());
        $this->assertSame('Input ganda', $transaksi->alasan_batal);
        $this->assertSame($staf->id, $transaksi->dibatalkan_oleh);
        $this->assertSame(0, app(Keuangan::class)->saldo($operasional->id, $kasTunai->id));
    }

    public function test_koreksi_lewat_aksi_baris(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $infaqHarian = $this->kategori('Infaq Kotak Harian');

        $lama = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-22',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 400000,
            'keterangan' => 'Catatan awal',
            'bukti' => null,
        ], $staf);

        Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->mountAction(TestAction::make('koreksi')->table($lama))
            ->assertSchemaStateSet([
                'tanggal' => '2026-11-22',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 400000,
                'keterangan' => 'Catatan awal',
            ])
            ->fillForm([
                'tanggal' => '2026-11-23',
                'kategori_id' => $infaqHarian->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 450000,
                'keterangan' => 'Catatan setelah koreksi',
                'alasan' => 'Salah kategori dan nominal',
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified();

        $lama->refresh();
        $this->assertTrue($lama->isDibatalkan());
        $this->assertSame('Salah kategori dan nominal', $lama->alasan_batal);

        $pengganti = Transaksi::query()->where('rujukan_id', $lama->id)->firstOrFail();
        $this->assertFalse($pengganti->isDibatalkan());
        $this->assertSame($infaqHarian->id, $pengganti->kategori_id);
        $this->assertSame(450000, $pengganti->nominal);
        $this->assertSame('2026-11-23', $pengganti->tanggal->format('Y-m-d'));
        $this->assertSame(450000, app(Keuangan::class)->saldo($operasional->id, $kasTunai->id));
    }

    public function test_batalkan_tersembunyi_untuk_milik_orang_lain(): void
    {
        $stafA = User::factory()->withRoles(Role::StafKeuangan)->create();
        $stafB = User::factory()->withRoles(Role::StafKeuangan)->create();
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $transaksi = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 150000,
            'keterangan' => 'Input Staf A',
            'bukti' => null,
        ], $stafA);

        Livewire::actingAs($stafB)
            ->test(ListTransaksi::class)
            ->assertActionHidden(TestAction::make('batalkan')->table($transaksi))
            ->assertActionHidden(TestAction::make('koreksi')->table($transaksi));

        Livewire::actingAs($bendahara)
            ->test(ListTransaksi::class)
            ->assertActionVisible(TestAction::make('batalkan')->table($transaksi))
            ->assertActionVisible(TestAction::make('koreksi')->table($transaksi));
    }

    public function test_staf_memanggil_batalkan_milik_orang_lain_ditolak(): void
    {
        $stafA = User::factory()->withRoles(Role::StafKeuangan)->create();
        $stafB = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $transaksi = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 200000,
            'keterangan' => 'Input Staf A',
            'bukti' => null,
        ], $stafA);

        $komponen = Livewire::actingAs($stafB)->test(ListTransaksi::class);

        try {
            $komponen->call('mountAction', 'batalkan', [], [
                'table' => true,
                'recordKey' => (string) $transaksi->getKey(),
            ]);
        } catch (AuthorizationException) {
        }

        $this->assertSame([], $komponen->get('mountedActions'));
        $this->assertFalse($transaksi->fresh()->isDibatalkan());

        $ditolakKeuangan = false;
        try {
            app(Keuangan::class)->batalkan($transaksi, 'Coba batalkan milik orang lain', $stafB);
        } catch (AuthorizationException) {
            $ditolakKeuangan = true;
        }

        $this->assertTrue($ditolakKeuangan);
        $this->assertFalse($transaksi->fresh()->isDibatalkan());
    }

    public function test_upload_bukti_tersimpan_di_disk_local(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $file = UploadedFile::fake()->image('nota.jpg');

        Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->callAction('catat', data: [
                'tanggal' => '2026-11-24',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 300000,
                'keterangan' => 'Dengan foto nota',
                'bukti' => $file,
            ])
            ->assertHasNoFormErrors()
            ->assertNotified();

        $transaksi = Transaksi::query()->firstOrFail();
        $this->assertNotNull($transaksi->bukti);
        $this->assertStringStartsWith('bukti-transaksi/', $transaksi->bukti);
        $this->assertStringNotContainsString('nota.jpg', $transaksi->bukti);
        Storage::disk('local')->assertExists($transaksi->bukti);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_bukti_pdf_diterima_dan_exe_ditolak(): void
    {
        Storage::fake('local');

        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $pdf = UploadedFile::fake()->create('kwitansi.pdf', 100, 'application/pdf');
        $exe = UploadedFile::fake()->create('virus.exe', 100, 'application/x-msdownload');
        $terlaluBesar = UploadedFile::fake()->create('besar.pdf', 2500, 'application/pdf');

        Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->callAction('catat', data: [
                'tanggal' => '2026-11-24',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 150000,
                'bukti' => $pdf,
            ])
            ->assertHasNoFormErrors()
            ->assertNotified();

        $transaksi = Transaksi::query()->firstOrFail();
        $this->assertNotNull($transaksi->bukti);
        $this->assertStringEndsWith('.pdf', $transaksi->bukti);
        Storage::disk('local')->assertExists($transaksi->bukti);

        Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->callAction('catat', data: [
                'tanggal' => '2026-11-24',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 150000,
                'bukti' => $exe,
            ])
            ->assertHasFormErrors(['bukti']);

        Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->callAction('catat', data: [
                'tanggal' => '2026-11-24',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 150000,
                'bukti' => $terlaluBesar,
            ])
            ->assertHasFormErrors(['bukti']);

        $this->assertSame(1, Transaksi::query()->count());
    }

    public function test_catat_dengan_bukti_gagal_keuangan_tidak_meninggalkan_berkas_yatim_dan_bisa_dikirim_ulang(): void
    {
        Storage::fake('local');

        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $listrik = $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran);

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 300000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $file = UploadedFile::fake()->image('nota.jpg');

        $komponen = Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->callAction('catat', data: [
                'tanggal' => '2026-11-24',
                'kategori_id' => $listrik->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 500000,
                'keterangan' => 'Tagihan PLN',
                'bukti' => $file,
            ])
            ->assertHasNoFormErrors()
            ->assertActionHalted('catat')
            ->assertNotified('Saldo Operasional di Kas Tunai tidak cukup. Tersedia Rp300.000.');

        $this->assertSame([], Storage::disk('local')->allFiles('bukti-transaksi'));
        $this->assertSame(1, Transaksi::query()->count());

        $komponen
            ->fillForm(['nominal' => 200000])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified('Transaksi berhasil dicatat.');

        $this->assertSame(2, Transaksi::query()->count());
        $pengeluaran = Transaksi::query()->where('kategori_id', $listrik->id)->firstOrFail();
        $this->assertNotNull($pengeluaran->bukti);
        $this->assertStringStartsWith('bukti-transaksi/', $pengeluaran->bukti);
        $this->assertStringNotContainsString('nota.jpg', $pengeluaran->bukti);
        Storage::disk('local')->assertExists($pengeluaran->bukti);
        $this->assertCount(1, Storage::disk('local')->allFiles('bukti-transaksi'));
        $this->assertSame(100000, app(Keuangan::class)->saldo($operasional->id, $kasTunai->id));
    }

    public function test_koreksi_mempertahankan_bukti_lama_dan_bukti_baru_gagal_bisa_dikirim_ulang(): void
    {
        Storage::fake('local');

        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $listrik = $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran);
        $pathLama = UploadedFile::fake()->image('lama.jpg')->store('bukti-transaksi', 'local');

        $keuangan = app(Keuangan::class);
        $lama = $keuangan->catat([
            'tanggal' => '2026-11-22',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => 'Infaq awal',
            'bukti' => $pathLama,
        ], $staf);

        $keuangan->catat([
            'tanggal' => '2026-11-23',
            'kategori_id' => $listrik->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 400000,
            'keterangan' => 'Listrik',
            'bukti' => null,
        ], $staf);

        $komponenPertama = Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->mountAction(TestAction::make('koreksi')->table($lama))
            ->fillForm([
                'nominal' => 300000,
                'alasan' => 'Koreksi nominal',
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertActionHalted(TestAction::make('koreksi')->table($lama))
            ->assertNotified('Saldo Operasional di Kas Tunai tidak cukup. Tersedia Rp100.000.');

        Storage::disk('local')->assertExists($pathLama);
        $this->assertFalse($lama->fresh()->isDibatalkan());

        $komponenPertama
            ->fillForm(['nominal' => 450000])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified('Transaksi berhasil dikoreksi.');

        $pengganti = Transaksi::query()->where('rujukan_id', $lama->id)->firstOrFail();
        $this->assertSame($pathLama, $pengganti->bukti);
        Storage::disk('local')->assertExists($pathLama);
        $this->assertCount(1, Storage::disk('local')->allFiles('bukti-transaksi'));

        $fileBaru = UploadedFile::fake()->image('baru.jpg');

        $komponenKedua = Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->mountAction(TestAction::make('koreksi')->table($pengganti))
            ->fillForm(['bukti' => []])
            ->fillForm([
                'nominal' => 300000,
                'alasan' => 'Ganti bukti dan nominal',
                'bukti' => $fileBaru,
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertActionHalted(TestAction::make('koreksi')->table($pengganti))
            ->assertNotified('Saldo Operasional di Kas Tunai tidak cukup. Tersedia Rp50.000.');

        Storage::disk('local')->assertExists($pathLama);
        $this->assertCount(1, Storage::disk('local')->allFiles('bukti-transaksi'));

        $komponenKedua
            ->fillForm(['nominal' => 480000])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified('Transaksi berhasil dikoreksi.');

        $penggantiKedua = Transaksi::query()->where('rujukan_id', $pengganti->id)->firstOrFail();
        $this->assertNotNull($penggantiKedua->bukti);
        $this->assertNotSame($pathLama, $penggantiKedua->bukti);
        $this->assertStringStartsWith('bukti-transaksi/', $penggantiKedua->bukti);
        $this->assertStringNotContainsString('baru.jpg', $penggantiKedua->bukti);
        Storage::disk('local')->assertExists($pathLama);
        Storage::disk('local')->assertExists($penggantiKedua->bukti);
        $this->assertCount(2, Storage::disk('local')->allFiles('bukti-transaksi'));
    }

    public function test_penyesuaian_dengan_bukti_gagal_keuangan_tidak_meninggalkan_berkas_yatim_dan_bisa_dikirim_ulang(): void
    {
        Storage::fake('local');

        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $lamaOktober = $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => 'Infaq Oktober',
            'bukti' => null,
        ], $bendahara);
        $keuangan->tutupBuku(2026, 10, $bendahara);

        $pdf = UploadedFile::fake()->create('berita-acara.pdf', 50, 'application/pdf');

        $komponen = Livewire::actingAs($bendahara)
            ->test(ListTransaksi::class)
            ->mountAction(TestAction::make('penyesuaian')->table($lamaOktober))
            ->fillForm([
                'tanggal' => '2026-11-24',
                'arah' => Arah::Keluar->value,
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 700000,
                'alasan' => 'Selisih hitung Oktober',
                'bukti' => $pdf,
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertActionHalted(TestAction::make('penyesuaian')->table($lamaOktober))
            ->assertNotified('Saldo Operasional di Kas Tunai tidak cukup. Tersedia Rp500.000.');

        $this->assertSame([], Storage::disk('local')->allFiles('bukti-transaksi'));

        $komponen
            ->fillForm(['nominal' => 100000])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified('Transaksi Penyesuaian berhasil dicatat.');

        $penyesuaian = Transaksi::query()->where('jenis', JenisTransaksi::Penyesuaian)->firstOrFail();
        $this->assertNotNull($penyesuaian->bukti);
        $this->assertStringStartsWith('bukti-transaksi/', $penyesuaian->bukti);
        $this->assertStringEndsWith('.pdf', $penyesuaian->bukti);
        Storage::disk('local')->assertExists($penyesuaian->bukti);
        $this->assertCount(1, Storage::disk('local')->allFiles('bukti-transaksi'));
    }

    public function test_path_bukti_palsu_ditolak(): void
    {
        Storage::fake('local');

        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        Storage::disk('local')->put('livewire-tmp/x.jpg', 'rahasia');
        Storage::disk('local')->put('bukti-transaksi/lain.pdf', 'pdf-orang-lain');

        foreach (['livewire-tmp/x.jpg', 'bukti-transaksi/lain.pdf'] as $pathPalsu) {
            Livewire::actingAs($staf)
                ->test(ListTransaksi::class)
                ->callAction('catat', data: [
                    'tanggal' => '2026-11-24',
                    'kategori_id' => $infaqJumat->id,
                    'dana_id' => $operasional->id,
                    'rekening_id' => $kasTunai->id,
                    'nominal' => 100000,
                    'keterangan' => 'Coba path palsu',
                    'bukti' => ['palsu' => $pathPalsu],
                ])
                ->assertActionHalted('catat')
                ->assertNotified('Berkas bukti tidak valid.');
        }

        $this->assertSame(0, Transaksi::query()->count());

        $keuangan = app(Keuangan::class);
        $lamaOktober = $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => 'Infaq Oktober',
            'bukti' => null,
        ], $bendahara);
        $keuangan->tutupBuku(2026, 10, $bendahara);

        foreach (['livewire-tmp/x.jpg', 'bukti-transaksi/lain.pdf'] as $pathPalsu) {
            Livewire::actingAs($bendahara)
                ->test(ListTransaksi::class)
                ->callAction(TestAction::make('penyesuaian')->table($lamaOktober), data: [
                    'tanggal' => '2026-11-24',
                    'arah' => Arah::Masuk->value,
                    'kategori_id' => $infaqJumat->id,
                    'dana_id' => $operasional->id,
                    'rekening_id' => $kasTunai->id,
                    'nominal' => 50000,
                    'alasan' => 'Coba path palsu penyesuaian',
                    'bukti' => ['palsu' => $pathPalsu],
                ])
                ->assertActionHalted(TestAction::make('penyesuaian')->table($lamaOktober))
                ->assertNotified('Berkas bukti tidak valid.');
        }

        $this->assertSame(0, Transaksi::query()->where('jenis', JenisTransaksi::Penyesuaian)->count());
    }

    public function test_koreksi_mempertahankan_bukti_lama(): void
    {
        Storage::fake('local');

        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $pathLama = UploadedFile::fake()->image('lama.jpg')->store('bukti-transaksi', 'local');
        Storage::disk('local')->put('bukti-transaksi/lain.pdf', 'pdf-orang-lain');

        $lama = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-22',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 400000,
            'keterangan' => 'Infaq awal',
            'bukti' => $pathLama,
        ], $staf);

        Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->mountAction(TestAction::make('koreksi')->table($lama))
            ->fillForm([
                'nominal' => 450000,
                'alasan' => 'Perbaiki nominal tanpa ganti bukti',
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified('Transaksi berhasil dikoreksi.');

        $pengganti = Transaksi::query()->where('rujukan_id', $lama->id)->firstOrFail();
        $this->assertSame($pathLama, $pengganti->bukti);
        Storage::disk('local')->assertExists($pathLama);

        $this->actingAs($staf)
            ->get(route('keuangan.bukti', $pengganti))
            ->assertOk();

        Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->mountAction(TestAction::make('koreksi')->table($pengganti))
            ->fillForm(['bukti' => []])
            ->fillForm([
                'nominal' => 475000,
                'keterangan' => 'Coba path palsu saat koreksi',
                'alasan' => 'Coba ganti bukti dengan string lain',
                'bukti' => ['palsu' => 'bukti-transaksi/lain.pdf'],
            ])
            ->callMountedAction()
            ->assertActionHalted(TestAction::make('koreksi')->table($pengganti))
            ->assertNotified('Berkas bukti tidak valid.');

        $this->assertFalse($pengganti->fresh()->isDibatalkan());
        $this->assertSame(2, Transaksi::query()->count());
    }

    public function test_bukti_bisa_dibuka_pengurus_keuangan(): void
    {
        Storage::fake('local');

        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $path = UploadedFile::fake()->create('nota.pdf', 50, 'application/pdf')->store('bukti-transaksi', 'local');

        $keuangan = app(Keuangan::class);
        $transaksiDenganBukti = $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100000,
            'keterangan' => null,
            'bukti' => $path,
        ], $staf);

        $transaksiTanpaBukti = $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $transaksiHilangBerkas = $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100000,
            'keterangan' => null,
            'bukti' => 'bukti-transaksi/tidakada.pdf',
        ], $staf);

        foreach ([$staf, $bendahara, $pimpinan] as $pengguna) {
            $this->actingAs($pengguna)
                ->get(route('keuangan.bukti', $transaksiDenganBukti))
                ->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff');
        }

        $this->actingAs($bendahara)
            ->get(route('keuangan.bukti', $transaksiTanpaBukti))
            ->assertNotFound();

        $this->actingAs($bendahara)
            ->get(route('keuangan.bukti', $transaksiHilangBerkas))
            ->assertNotFound();
    }

    public function test_bukti_ditolak_untuk_jamaah_dan_admin(): void
    {
        Storage::fake('local');

        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $jamaah = User::factory()->create();
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $panitiaZakat = User::factory()->withRoles(Role::PanitiaZakat)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $path = UploadedFile::fake()->image('nota.jpg')->store('bukti-transaksi', 'local');

        $transaksi = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100000,
            'keterangan' => null,
            'bukti' => $path,
        ], $staf);

        foreach ([$jamaah, $admin, $panitiaZakat] as $pengguna) {
            $this->actingAs($pengguna)
                ->get(route('keuangan.bukti', $transaksi))
                ->assertForbidden();
        }
    }

    public function test_bukti_tamu_diarahkan_ke_masuk(): void
    {
        Storage::fake('local');

        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $path = UploadedFile::fake()->image('nota.jpg')->store('bukti-transaksi', 'local');

        $transaksi = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100000,
            'keterangan' => null,
            'bukti' => $path,
        ], $staf);

        $this->get(route('keuangan.bukti', $transaksi))
            ->assertRedirect('/login');
    }

    public function test_transfer_pindah_dana_saldo_awal_dan_penyesuaian_lewat_aksi(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();
        $bsi = Rekening::create([
            'nama' => 'BSI',
            'jenis' => JenisRekening::Bank,
        ]);
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $lamaOktober = $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => 'Infaq Oktober',
            'bukti' => null,
        ], $staf);

        Livewire::actingAs($bendahara)
            ->test(ListTransaksi::class)
            ->callAction('saldoAwal', data: [
                'tanggal' => '2026-11-01',
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 1000000,
            ])
            ->assertHasNoFormErrors()
            ->assertNotified();

        $keuangan->tutupBuku(2026, 10, $bendahara);

        Livewire::actingAs($bendahara)
            ->test(ListTransaksi::class)
            ->assertActionVisible(TestAction::make('penyesuaian')->table($lamaOktober))
            ->callAction('transfer', data: [
                'tanggal' => '2026-11-10',
                'dana_id' => $operasional->id,
                'dari_rekening_id' => $kasTunai->id,
                'ke_rekening_id' => $bsi->id,
                'nominal' => 400000,
                'keterangan' => 'Setor ke bank',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->callAction('pindahDana', data: [
                'tanggal' => '2026-11-15',
                'dari_dana_id' => $operasional->id,
                'ke_dana_id' => $pembangunan->id,
                'rekening_id' => $bsi->id,
                'nominal' => 150000,
                'alasan' => 'Talangan material',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->callAction(TestAction::make('penyesuaian')->table($lamaOktober), data: [
                'tanggal' => '2026-11-24',
                'arah' => Arah::Keluar->value,
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 50000,
                'alasan' => 'Kelebihan hitung Oktober',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame(1050000, $keuangan->saldo($operasional->id, $kasTunai->id));
        $this->assertSame(250000, $keuangan->saldo($operasional->id, $bsi->id));
        $this->assertSame(150000, $keuangan->saldo($pembangunan->id, $bsi->id));

        $penyesuaian = Transaksi::query()
            ->where('jenis', JenisTransaksi::Penyesuaian)
            ->firstOrFail();
        $this->assertSame($lamaOktober->id, $penyesuaian->rujukan_id);
        $this->assertSame(Arah::Keluar, $penyesuaian->arah);

        Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->assertActionHidden(TestAction::make('penyesuaian')->table($lamaOktober));

        Livewire::actingAs($bendahara)
            ->test(ListTransaksi::class)
            ->assertActionHidden(TestAction::make('penyesuaian')->table($penyesuaian));
    }

    public function test_tabel_urut_filter_dan_aksi_bukti(): void
    {
        Storage::fake('local');

        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();
        $bsi = Rekening::create([
            'nama' => 'BSI',
            'jenis' => JenisRekening::Bank,
        ]);
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $path = UploadedFile::fake()->image('bukti.jpg')->store('bukti-transaksi', 'local');

        $keuangan = app(Keuangan::class);
        $t1 = $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100000,
            'keterangan' => 'Pertama Oktober',
            'bukti' => null,
        ], $bendahara);

        $t2 = $keuangan->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $bsi->id,
            'nominal' => 200000,
            'keterangan' => 'Kedua November',
            'bukti' => $path,
        ], $bendahara);

        $t3 = $keuangan->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 300000,
            'keterangan' => 'Ketiga November',
            'bukti' => null,
        ], $bendahara);

        $this->actingAs($admin)
            ->get(TransaksiResource::getUrl('index'))
            ->assertForbidden();

        Livewire::actingAs($admin)
            ->test(ListTransaksi::class)
            ->assertForbidden();

        Livewire::actingAs($bendahara)
            ->test(ListTransaksi::class)
            ->assertCanSeeTableRecords([$t3, $t2, $t1], inOrder: true)
            ->assertActionHidden(TestAction::make('bukti')->table($t1))
            ->assertActionVisible(TestAction::make('bukti')->table($t2))
            ->assertActionHasUrl(TestAction::make('bukti')->table($t2), route('keuangan.bukti', $t2))
            ->filterTable('dana_id', $pembangunan->id)
            ->assertCanSeeTableRecords([$t2])
            ->assertCanNotSeeTableRecords([$t1, $t3])
            ->resetTableFilters()
            ->filterTable('rekening_id', $bsi->id)
            ->assertCanSeeTableRecords([$t2])
            ->assertCanNotSeeTableRecords([$t1, $t3])
            ->resetTableFilters()
            ->filterTable('bulan', '2026-10')
            ->assertCanSeeTableRecords([$t1])
            ->assertCanNotSeeTableRecords([$t2, $t3])
            ->resetTableFilters()
            ->filterTable('jenis', JenisTransaksi::Biasa->value)
            ->assertCanSeeTableRecords([$t1, $t2, $t3]);
    }

    public function test_filter_bulan_benar_di_akhir_bulan(): void
    {
        Carbon::setTestNow('2026-03-31 10:00');

        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $februari = $keuangan->catat([
            'tanggal' => '2026-02-10',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100000,
            'keterangan' => 'Infaq Februari',
            'bukti' => null,
        ], $bendahara);

        $maret = $keuangan->catat([
            'tanggal' => '2026-03-05',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 200000,
            'keterangan' => 'Infaq Maret',
            'bukti' => null,
        ], $bendahara);

        Livewire::actingAs($bendahara)
            ->test(ListTransaksi::class)
            ->filterTable('bulan', '2026-02')
            ->assertCanSeeTableRecords([$februari])
            ->assertCanNotSeeTableRecords([$maret]);
    }

    public function test_kolom_jenis_menampilkan_arah(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();
        $bsi = Rekening::create([
            'nama' => 'BSI',
            'jenis' => JenisRekening::Bank,
        ]);
        $pemasukan = $this->kategori('Pemasukan Umum');
        $pengeluaran = $this->kategori('Pengeluaran Umum', JenisKategori::Pengeluaran);

        $keuangan = app(Keuangan::class);
        $saldoAwal = $keuangan->saldoAwal($operasional->id, $kasTunai->id, 1_000_000, '2026-10-01', $bendahara);
        $biasaMasuk = $keuangan->catat([
            'tanggal' => '2026-10-10',
            'kategori_id' => $pemasukan->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500_000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $biasaKeluar = $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $pengeluaran->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100_000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->tutupBuku(2026, 10, $bendahara);

        [$transferKeluar] = $keuangan->transfer(
            $operasional->id,
            $kasTunai->id,
            $bsi->id,
            200_000,
            '2026-11-10',
            null,
            $bendahara,
        );
        [$pindahKeluar] = $keuangan->pindahDana(
            $operasional->id,
            $pembangunan->id,
            $bsi->id,
            50_000,
            '2026-11-15',
            'Talangan',
            $bendahara,
        );
        $penyesuaian = $keuangan->penyesuaian($biasaMasuk, [
            'tanggal' => '2026-11-20',
            'arah' => Arah::Keluar->value,
            'kategori_id' => $pemasukan->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 25_000,
        ], 'Koreksi Oktober', $bendahara);

        Livewire::actingAs($bendahara)
            ->test(ListTransaksi::class)
            ->assertTableColumnFormattedStateSet('jenis', 'Masuk', record: $biasaMasuk)
            ->assertTableColumnFormattedStateSet('jenis', 'Keluar', record: $biasaKeluar)
            ->assertTableColumnFormattedStateSet('jenis', 'Transfer', record: $transferKeluar)
            ->assertTableColumnFormattedStateSet('jenis', 'Pindah Dana', record: $pindahKeluar)
            ->assertTableColumnFormattedStateSet('jenis', 'Saldo Awal', record: $saldoAwal)
            ->assertTableColumnFormattedStateSet('jenis', 'Penyesuaian', record: $penyesuaian);
    }

    public function test_satu_kolom_nominal(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $pemasukan = $this->kategori('Pemasukan Umum');
        $pengeluaran = $this->kategori('Pengeluaran Umum', JenisKategori::Pengeluaran);

        $keuangan = app(Keuangan::class);
        $saldoAwal = $keuangan->saldoAwal($operasional->id, $kasTunai->id, 100_000, '2026-11-01', $bendahara);
        $masuk = $keuangan->catat([
            'tanggal' => '2026-11-10',
            'kategori_id' => $pemasukan->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 1_000,
            'keterangan' => 'Infaq contoh',
            'bukti' => null,
        ], $bendahara);
        $keluar = $keuangan->catat([
            'tanggal' => '2026-11-11',
            'kategori_id' => $pengeluaran->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 1_000,
            'keterangan' => 'Belanja contoh',
            'bukti' => null,
        ], $bendahara);

        $komponen = Livewire::actingAs($bendahara)
            ->test(ListTransaksi::class)
            ->assertTableColumnFormattedStateSet('nominal', '+Rp1.000', record: $masuk)
            ->assertTableColumnFormattedStateSet('nominal', "\u{2212}Rp1.000", record: $keluar)
            ->assertTableColumnExists('nominal', fn (TextColumn $column): bool => $column->getColor($column->getState()) === 'success' && $column->getAlignment() === Alignment::End, $masuk)
            ->assertTableColumnExists('nominal', fn (TextColumn $column): bool => $column->getColor($column->getState()) === 'danger' && $column->getAlignment() === Alignment::End, $keluar)
            ->assertSee('+Rp1.000')
            ->assertSee("\u{2212}Rp1.000")
            ->assertTableColumnHasDescription('tanggal', 'Pemasukan Umum', $masuk)
            ->assertTableColumnHasDescription('tanggal', '—', $saldoAwal)
            ->assertTableColumnExists('dana.nama', fn (TextColumn $column): bool => $column->getVisibleFrom() === 'md', $masuk)
            ->assertTableColumnExists('keterangan', fn (TextColumn $column): bool => $column->getVisibleFrom() === 'md', $masuk)
            ->assertTableColumnExists('rekening.nama', fn (TextColumn $column): bool => $column->isToggledHiddenByDefault(), $masuk)
            ->assertTableColumnExists('pembuat.name', fn (TextColumn $column): bool => $column->isToggledHiddenByDefault(), $masuk);

        $table = $komponen->instance()->getTable();
        $this->assertNull($table->getColumn('kategori.nama'));
        $this->assertNull($table->getColumn('masuk'));
        $this->assertNull($table->getColumn('keluar'));
        $this->assertNotNull($table->getColumn('nominal'));

        $recordActions = array_values($table->getRecordActions());
        $this->assertCount(2, $recordActions);
        $this->assertInstanceOf(Action::class, $recordActions[0]);
        $this->assertSame('bukti', $recordActions[0]->getName());
        $this->assertInstanceOf(ActionGroup::class, $recordActions[1]);
        $this->assertSame(
            ['koreksi', 'batalkan', 'penyesuaian', 'catatRelawan'],
            array_keys($recordActions[1]->getFlatActions()),
        );
    }

    public function test_saldo_awal_hilang_sesudah_tutup_buku_pertama(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $pemasukan = $this->kategori('Pemasukan Umum');

        $keuangan = app(Keuangan::class);

        Livewire::actingAs($bendahara)
            ->test(ListTransaksi::class)
            ->assertActionVisible('saldoAwal');

        $this->assertTrue(Gate::forUser($bendahara)->allows('saldoAwal', Transaksi::class));

        $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $pemasukan->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500_000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->tutupBuku(2026, 10, $bendahara);

        Livewire::actingAs($bendahara)
            ->test(ListTransaksi::class)
            ->assertActionHidden('saldoAwal');

        $this->assertFalse(Gate::forUser($bendahara)->allows('saldoAwal', Transaksi::class));

        $this->expectException(AuthorizationException::class);

        $keuangan->saldoAwal($operasional->id, $kasTunai->id, 1_000_000, '2026-11-01', $bendahara);
    }

    public function test_penjelasan_tombol(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $bsi = Rekening::create([
            'nama' => 'BSI',
            'jenis' => JenisRekening::Bank,
        ]);
        $pemasukan = $this->kategori('Pemasukan Umum');

        $keuangan = app(Keuangan::class);
        $biasaOktober = $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $pemasukan->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500_000,
            'keterangan' => 'Oktober',
            'bukti' => null,
        ], $bendahara);
        $biasaNovember = $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $pemasukan->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 300_000,
            'keterangan' => 'November',
            'bukti' => null,
        ], $bendahara);
        [$transfer] = $keuangan->transfer(
            $operasional->id,
            $kasTunai->id,
            $bsi->id,
            100_000,
            '2026-11-24',
            null,
            $bendahara,
        );

        Livewire::actingAs($bendahara)
            ->test(ListTransaksi::class)
            ->assertActionExists('catat', fn (Action $action): bool => $action->getModalDescription() === 'Uang masuk atau keluar sehari-hari, misalnya infaq Jumat atau bayar listrik.')
            ->assertActionExists('transfer', fn (Action $action): bool => $action->getModalDescription() === 'Memindahkan uang antar-Rekening dalam Dana yang sama, misalnya setor kas tunai ke bank. Bukan pemasukan atau pengeluaran.')
            ->assertActionExists('pindahDana', fn (Action $action): bool => $action->getModalDescription() === 'Mengalihkan uang dari satu Dana ke Dana lain tanpa memindahkan uangnya, misalnya Operasional menalangi Pembangunan.')
            ->assertActionExists('saldoAwal', fn (Action $action): bool => $action->getModalDescription() === 'Saldo tiap Dana dan Rekening pada hari mulai memakai website. Tombol ini hilang sesudah Tutup Buku pertama.')
            ->assertActionExists(TestAction::make('koreksi')->table($biasaNovember), fn (Action $action): bool => $action->getModalDescription() === 'Membatalkan Transaksi ini dan langsung mencatat penggantinya yang benar. Hanya untuk bulan yang belum Tutup Buku.')
            ->assertActionExists(TestAction::make('batalkan')->table($biasaNovember), fn (Action $action): bool => $action->getModalDescription() === 'Transaksi yang dibatalkan tetap tersimpan sebagai jejak dan tidak dihitung dalam saldo.')
            ->assertActionExists(TestAction::make('batalkan')->table($transfer), fn (Action $action): bool => $action->getModalDescription() === 'Kedua sisi Transfer / Pindah Dana akan dibatalkan dan tetap tersimpan sebagai jejak.');

        $keuangan->tutupBuku(2026, 10, $bendahara);

        Livewire::actingAs($bendahara)
            ->test(ListTransaksi::class)
            ->assertActionExists(TestAction::make('penyesuaian')->table($biasaOktober), fn (Action $action): bool => $action->getModalDescription() === 'Membetulkan kesalahan dari bulan yang sudah Tutup Buku. Dicatat di bulan berjalan.');
    }

    public function test_isian_pilihan_menyebut_namanya(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();

        Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->mountAction('catat')
            ->assertFormFieldExists('dana_id', fn (Select $select): bool => $select->getPlaceholder() === 'Pilih dana')
            ->assertMountedActionModalSee('Pilih dana');
    }

    public function test_tabel_transaksi_bertumpuk_di_hp_dan_nominal_dibatalkan_berkelas_dsb_batal(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $aktif = $keuangan->catat([
            'tanggal' => '2026-11-23',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500_000,
            'keterangan' => 'Infaq aktif',
            'bukti' => null,
        ], $staf);
        $dibatalkan = $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 250_000,
            'keterangan' => 'Salah catat nominal',
            'bukti' => null,
        ], $staf);
        $keuangan->batalkan($dibatalkan, 'Input ganda', $staf);

        $komponen = Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$aktif])
            ->assertCanNotSeeTableRecords([$dibatalkan])
            ->assertSeeHtml('fi-ta-table-stacked-on-mobile')
            ->assertDontSeeHtml('dsb-batal');

        $this->assertTrue($komponen->instance()->getTable()->isStackedOnMobile());

        $komponen
            ->filterTable('tampilkan_dibatalkan')
            ->assertCanSeeTableRecords([$dibatalkan, $aktif])
            ->assertSeeHtml('dsb-batal');

        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$komponen->html(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);

        $baris = $xpath->query("//tbody[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-records ')]/tr[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-row ')]");
        $this->assertSame(2, $baris->length);

        $barisDibatalkan = null;
        $barisAktif = null;

        foreach ($baris as $tr) {
            $teks = $tr->textContent;

            if (str_contains($teks, '+Rp250.000')) {
                $barisDibatalkan = $tr;
            }

            if (str_contains($teks, '+Rp500.000')) {
                $barisAktif = $tr;
            }
        }

        $this->assertNotNull($barisDibatalkan, 'Baris transaksi dibatalkan harus tampil saat filter tampilkan_dibatalkan aktif.');
        $this->assertNotNull($barisAktif, 'Baris transaksi biasa harus tampil.');

        $nominalBatal = $xpath->query(
            ".//td[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-cell-nominal ')]//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-batal ')]",
            $barisDibatalkan,
        );
        $this->assertGreaterThan(0, $nominalBatal->length, 'Nominal transaksi yang dibatalkan harus memakai kelas dsb-batal.');
        $this->assertStringContainsString('+Rp250.000', (string) $nominalBatal->item(0)?->textContent);

        $batalDiBarisAktif = $xpath->query(
            ".//*[contains(concat(' ', normalize-space(@class), ' '), ' dsb-batal ')]",
            $barisAktif,
        );
        $this->assertSame(0, $batalDiBarisAktif->length, 'Baris transaksi biasa tidak boleh memakai kelas dsb-batal.');

        $css = file_get_contents(resource_path('css/filament/panel/theme.css'));
        $this->assertIsString($css);
        $tanpaKomentar = preg_replace('/\/\*.*?\*\//s', '', $css) ?? $css;

        $this->assertMatchesRegularExpression(
            '/\.dsb-batal[^{]*\{[^}]*color\s*:\s*var\(--dsb-redup\)[^}]*text-decoration\s*:\s*line-through/s',
            $tanpaKomentar,
            'Kelas .dsb-batal di theme.css harus meredupkan warna dan mencoret teks.',
        );
        $this->assertMatchesRegularExpression(
            '/@media\s*\(\s*max-width\s*:\s*767px\s*\)\s*\{.*fi-ta-table-stacked-on-mobile.*display\s*:\s*grid/s',
            $tanpaKomentar,
            'theme.css harus mengatur susunan grid dua baris (<768px) untuk tabel Transaksi bertumpuk di HP.',
        );
    }

    public function test_sel_aksi_hp_transaksi_tidak_menumpuk_margin_negatif_pada_td(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $aktif = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500_000,
            'keterangan' => 'Infaq aktif tanpa bukti',
            'bukti' => null,
        ], $staf);

        $komponen = Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$aktif]);

        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$komponen->html(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);

        $selAksi = $xpath->query(
            "//tbody[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-records ')]/tr[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-row ')]/td[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-cell ')][./*[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-actions ')]]",
        );
        $this->assertSame(1, $selAksi->length, 'Baris transaksi aktif tanpa bukti harus memiliki tepat satu sel aksi.');

        $wadahAksi = $xpath->query(
            "./*[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-actions ')]",
            $selAksi->item(0),
        );
        $this->assertSame(1, $wadahAksi->length);
        $this->assertSame(
            1,
            $xpath->query('./*', $wadahAksi->item(0))->length,
            'Baris aktif tanpa bukti hanya memiliki satu anak aksi (ActionGroup).',
        );
        $this->assertSame(
            0,
            $xpath->query('./a', $wadahAksi->item(0))->length,
            'Baris tanpa bukti tidak memiliki tautan aksi Bukti.',
        );
        $this->assertSame(
            1,
            $xpath->query(".//button[contains(concat(' ', normalize-space(@class), ' '), ' fi-icon-btn ')]", $wadahAksi->item(0))->length,
            'Tombol pemicu ActionGroup adalah .fi-icon-btn yang sudah membawa margin negatif bawaan Filament (-m-2).',
        );

        $css = file_get_contents(resource_path('css/filament/panel/theme.css'));
        $this->assertIsString($css);
        $tanpaKomentar = preg_replace('/\/\*.*?\*\//s', '', $css) ?? $css;

        $jumlahBlokHp = preg_match_all(
            '/@media\s*\(\s*max-width\s*:\s*767px\s*\)\s*\{((?:[^{}]|\{[^{}]*\})*)\}/s',
            $tanpaKomentar,
            $blokHp,
        );
        $this->assertGreaterThan(0, $jumlahBlokHp, 'Blok @media (max-width: 767px) untuk tabel Transaksi HP harus ada.');

        $isiMediaHp = implode("\n", $blokHp[1]);
        $jumlahAturanSelAksiTd = 0;
        $jumlahAturanAksiGrupTunggal = 0;
        $marginNegatifPadaTd = [];
        $alignSelfAksiGrupTunggal = [];

        if (preg_match_all('/([^{}@;]+)\{([^{}]*)\}/s', $isiMediaHp, $aturan, PREG_SET_ORDER)) {
            foreach ($aturan as $blok) {
                $daftarSelector = array_map('trim', explode(',', $blok[1]));
                $menargetSelAksiTd = false;

                foreach ($daftarSelector as $selector) {
                    if (
                        str_contains($selector, '.dsb-tabel-transaksi')
                        && preg_match('/>\s*(?:td)?\.fi-ta-cell:has\(\s*>\s*\.fi-ta-actions(?:\s*>\s*\*)?\s*\)$/', $selector) === 1
                    ) {
                        $menargetSelAksiTd = true;
                    }
                }

                if (! $menargetSelAksiTd) {
                    continue;
                }

                $jumlahAturanSelAksiTd++;
                $deklarasi = $blok[2];

                if (preg_match_all('/(?<![-\w])(margin(?:-(?:top|right|bottom|left|block|block-start|block-end|inline|inline-start|inline-end))?)\s*:\s*([^;]+)/i', $deklarasi, $cocokMargin, PREG_SET_ORDER)) {
                    foreach ($cocokMargin as $entri) {
                        if (preg_match('/(?:^|[\s(])-(?:\d|\.\d)/', trim($entri[2])) === 1) {
                            $marginNegatifPadaTd[] = trim($entri[1]).': '.trim($entri[2]);
                        }
                    }
                }

                $diKolomTiga = preg_match('/(?<![-\w])grid-column\s*:\s*3\s*(?:;|$)/im', $deklarasi) === 1;
                $diBarisDua = preg_match('/(?<![-\w])grid-row\s*:\s*2\s*(?:;|$)/im', $deklarasi) === 1;

                if ($diKolomTiga && $diBarisDua) {
                    $jumlahAturanAksiGrupTunggal++;

                    if (preg_match_all('/(?<![-\w])align-self\s*:\s*([^;]+)/i', $deklarasi, $cocokAlign)) {
                        foreach ($cocokAlign[1] as $nilai) {
                            $alignSelfAksiGrupTunggal[] = strtolower(trim($nilai));
                        }
                    }
                }
            }
        }

        $this->assertGreaterThan(0, $jumlahAturanSelAksiTd, 'Aturan sel aksi td untuk tabel Transaksi HP harus ada di theme.css.');
        $this->assertSame(
            [],
            $marginNegatifPadaTd,
            'Aturan sel aksi td tabel Transaksi HP tidak boleh menumpuk margin negatif di atas .fi-icon-btn (-m-2).',
        );
        $this->assertGreaterThan(0, $jumlahAturanAksiGrupTunggal, 'Aturan sel aksi satu tombol ActionGroup (grid-column: 3; grid-row: 2) harus ada di theme.css.');
        $this->assertSame(
            ['center'],
            $alignSelfAksiGrupTunggal,
            'Sel aksi satu tombol ActionGroup di baris 2 harus memakai align-self: center agar sejajar tengah dengan tanggal dan lencana.',
        );
    }

    public function test_lencana_filter_tabel_transaksi_disembunyikan_saat_nol_dan_tampil_saat_aktif(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();

        $komponen = Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->assertOk();

        $this->assertSame(0, $komponen->instance()->getTable()->getActiveFiltersCount());

        $domAwal = new DOMDocument;
        $domAwal->loadHTML('<?xml encoding="utf-8" ?>'.$komponen->html(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpathAwal = new DOMXPath($domAwal);

        $tombolFilterAwal = $xpathAwal->query(
            "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-filters-dropdown ')]//button[contains(concat(' ', normalize-space(@class), ' '), ' fi-icon-btn ')]",
        );
        $this->assertSame(1, $tombolFilterAwal->length, 'Tabel Transaksi harus memuat tombol ikon Saring.');
        $this->assertSame(
            'true',
            $tombolFilterAwal->item(0)?->attributes?->getNamedItem('data-dsb-filter-kosong')?->nodeValue,
            'Saat tidak ada filter aktif (0), tombol Saring harus ditandai data-dsb-filter-kosong="true" agar lencana 0 disembunyikan.',
        );

        $komponen->filterTable('tampilkan_dibatalkan');
        $this->assertSame(1, $komponen->instance()->getTable()->getActiveFiltersCount());

        $domAktif = new DOMDocument;
        $domAktif->loadHTML('<?xml encoding="utf-8" ?>'.$komponen->html(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpathAktif = new DOMXPath($domAktif);

        $tombolFilterAktif = $xpathAktif->query(
            "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-filters-dropdown ')]//button[contains(concat(' ', normalize-space(@class), ' '), ' fi-icon-btn ')]",
        );
        $this->assertSame(1, $tombolFilterAktif->length);
        $this->assertNull(
            $tombolFilterAktif->item(0)?->attributes?->getNamedItem('data-dsb-filter-kosong'),
            'Saat ada filter aktif (>0), tombol Saring tidak boleh menyembunyikan lencana angka.',
        );

        $lencanaAktif = $xpathAktif->query(
            ".//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-icon-btn-badge-ctn ')]//span[contains(concat(' ', normalize-space(@class), ' '), ' fi-badge ')]",
            $tombolFilterAktif->item(0),
        );
        $this->assertSame(1, $lencanaAktif->length);
        $this->assertSame('1', trim((string) $lencanaAktif->item(0)?->textContent));

        $komponen->resetTableFilters();
        $this->assertSame(0, $komponen->instance()->getTable()->getActiveFiltersCount());

        $domReset = new DOMDocument;
        $domReset->loadHTML('<?xml encoding="utf-8" ?>'.$komponen->html(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpathReset = new DOMXPath($domReset);

        $tombolFilterReset = $xpathReset->query(
            "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-filters-dropdown ')]//button[contains(concat(' ', normalize-space(@class), ' '), ' fi-icon-btn ')]",
        );
        $this->assertSame(1, $tombolFilterReset->length);
        $this->assertSame(
            'true',
            $tombolFilterReset->item(0)?->attributes?->getNamedItem('data-dsb-filter-kosong')?->nodeValue,
            'Sesudah filter direset ke 0, tanda data-dsb-filter-kosong="true" harus kembali terpasang.',
        );

        $css = file_get_contents(resource_path('css/filament/panel/theme.css'));
        $this->assertIsString($css);
        $tanpaKomentar = preg_replace('/\/\*.*?\*\//s', '', $css) ?? $css;

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*\.fi-icon-btn\[data-dsb-filter-kosong=[\'"]true[\'"]\]\s*>\s*\.fi-icon-btn-badge-ctn\s*\{[^}]*(?<![-\w])display\s*:\s*none\b/s',
            $tanpaKomentar,
            'theme.css harus menyembunyikan .fi-icon-btn-badge-ctn saat data-dsb-filter-kosong="true".',
        );
    }

    public function test_bilah_alat_tabel_transaksi_hp_menyembunyikan_wadah_aksi_kosong_tanpa_ubah_pc(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();

        $komponen = Livewire::actingAs($staf)
            ->test(ListTransaksi::class)
            ->assertOk();

        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$komponen->html(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);

        $wadahAksiToolbar = $xpath->query(
            "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-ctn ')]//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-header-toolbar ')]/div[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-actions ')]",
        );
        $this->assertSame(1, $wadahAksiToolbar->length, 'Bilah alat kepala tabel Transaksi memiliki wadah .fi-ta-actions.');
        $this->assertSame(
            0,
            $xpath->query('./*', $wadahAksiToolbar->item(0))->length,
            'Wadah .fi-ta-actions di bilah alat Transaksi kosong sehingga di HP memicu ruang kosong di atas baris Cari/Saring.',
        );
        $this->assertSame(
            1,
            $xpath->query(
                "//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-ctn ')]//div[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-header-toolbar ')]/div[.//*[contains(concat(' ', normalize-space(@class), ' '), ' fi-ta-search-field ')]]",
            )->length,
        );

        $css = file_get_contents(resource_path('css/filament/panel/theme.css'));
        $this->assertIsString($css);
        $tanpaKomentar = preg_replace('/\/\*.*?\*\//s', '', $css) ?? $css;

        $jumlahBlokHp = preg_match_all(
            '/@media\s*\(\s*max-width\s*:\s*767px\s*\)\s*\{((?:[^{}]|\{[^{}]*\})*)\}/s',
            $tanpaKomentar,
            $blokHp,
        );
        $this->assertGreaterThan(0, $jumlahBlokHp);

        $isiMediaHp = implode("\n", $blokHp[1]);
        $diLuarMediaHp = preg_replace(
            '/@media\s*\(\s*max-width\s*:\s*767px\s*\)\s*\{(?:[^{}]|\{[^{}]*\})*\}/s',
            '',
            $tanpaKomentar,
        ) ?? $tanpaKomentar;

        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*\.fi-ta-ctn\s+\.fi-ta-header-toolbar\s*>\s*\.fi-ta-actions:not\(:has\(\*\)\)\s*\{[^}]*(?<![-\w])display\s*:\s*none\b/s',
            $isiMediaHp,
            'Di HP (<768px), .fi-ta-actions kosong pada bilah alat kepala tabel harus disembunyikan agar tidak menciptakan ruang kosong.',
        );
        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*\.fi-ta-ctn\s+\.fi-ta-header-toolbar\s*>\s*div:has\(\.fi-ta-search-field\)\s*\{[^}]*(?<![-\w])width\s*:\s*100%\s*;[^}]*(?<![-\w])min-width\s*:\s*0\b/s',
            $isiMediaHp,
            'Di HP (<768px), baris Cari/Saring harus mengisi lebar penuh tanpa meluber.',
        );
        $this->assertMatchesRegularExpression(
            '/(?:^|\})\s*\.fi-ta-ctn\s+\.fi-ta-header-toolbar\s+\.fi-ta-search-field\s*\{[^}]*(?<![-\w])flex\s*:\s*1(?:\s+1\s+auto)?\s*;[^}]*(?<![-\w])min-width\s*:\s*0\b/s',
            $isiMediaHp,
        );
        $this->assertDoesNotMatchRegularExpression(
            '/\.fi-ta-header-toolbar\s*>\s*\.fi-ta-actions:not\(:has\(\*\)\)/s',
            $diLuarMediaHp,
            'Penghapusan ruang kosong bilah alat kepala tabel hanya boleh berlaku di HP (<768px) tanpa mengubah PC.',
        );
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

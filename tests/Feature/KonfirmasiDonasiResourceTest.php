<?php

namespace Tests\Feature;

use App\Enums\Arah;
use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\JenisTransaksi;
use App\Enums\Role;
use App\Enums\StatusKonfirmasi;
use App\Filament\Pages\Dasbor\Akun;
use App\Filament\Resources\KonfirmasiDonasi\KonfirmasiDonasiResource;
use App\Filament\Resources\KonfirmasiDonasi\Pages\ListKonfirmasiDonasi;
use App\Models\Dana;
use App\Models\Jamaah;
use App\Models\KanalDonasi;
use App\Models\Kategori;
use App\Models\KonfirmasiDonasi;
use App\Models\Rekening;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Donasi;
use App\Support\Keuangan;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class KonfirmasiDonasiResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private User $stafKeuangan;

    private User $pimpinan;

    private User $jamaahA;

    private User $jamaahB;

    private Dana $pembangunan;

    private Dana $operasional;

    private Rekening $bsi;

    private Kategori $infaqTransfer;

    private Kategori $donasiPembangunan;

    private Kategori $listrik;

    private KanalDonasi $kanal;

    private KanalDonasi $kanalOperasional;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-24 10:00:00');

        $this->bendahara = User::factory()->withRoles(Role::Bendahara)->create(['name' => 'Bendahara Utama']);
        $this->stafKeuangan = User::factory()->withRoles(Role::StafKeuangan)->create();
        $this->pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $this->jamaahA = User::factory()->create(['name' => 'Ahmad Donatur']);
        $this->jamaahA->jamaah()->update(['no_wa' => '6281234567890']);
        $this->jamaahB = User::factory()->create(['name' => 'Budi Tanpa Wa']);

        $this->pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $this->operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $this->bsi = Rekening::create([
            'nama' => 'BSI Masjid',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001234567',
        ]);
        $this->infaqTransfer = $this->kategori('Infaq Transfer');
        $this->donasiPembangunan = Kategori::create([
            'nama' => 'Donasi Pembangunan',
            'jenis' => JenisKategori::Pemasukan,
            'aktif' => true,
        ]);
        $this->listrik = $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran);

        $this->kanal = KanalDonasi::create([
            'nama' => 'Infaq Pembangunan BSI',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->kanalOperasional = KanalDonasi::create([
            'nama' => 'Infaq Operasional BSI',
            'dana_id' => $this->operasional->id,
            'rekening_id' => $this->bsi->id,
            'urutan' => 2,
            'aktif' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_bendahara_melihat_antrean_dan_badge(): void
    {
        Storage::fake('local');

        $this->assertSame('Donasi', KonfirmasiDonasiResource::getNavigationGroup());
        $this->assertSame(1, KonfirmasiDonasiResource::getNavigationSort());
        $this->assertSame('Konfirmasi Donasi', KonfirmasiDonasiResource::getNavigationLabel());
        $this->assertSame('Konfirmasi Donasi', KonfirmasiDonasiResource::getPluralModelLabel());
        $this->assertArrayHasKey('index', KonfirmasiDonasiResource::getPages());
        $this->assertArrayNotHasKey('create', KonfirmasiDonasiResource::getPages());
        $this->assertArrayNotHasKey('edit', KonfirmasiDonasiResource::getPages());
        $this->assertArrayNotHasKey('view', KonfirmasiDonasiResource::getPages());
        $this->assertNull(KonfirmasiDonasiResource::getNavigationBadge());

        $catatanPanjang = 'Catatan donasi sangat panjang sekali untuk memastikan pemotongan kolom catatan di tabel';

        $menungguLama = $this->buatKonfirmasi(
            $this->jamaahA,
            nominal: 250_000,
            tanggalTransfer: '2026-11-22',
            catatan: $catatanPanjang,
            kanal: $this->kanal,
        );

        Carbon::setTestNow('2026-11-24 10:05:00');
        $menungguBaru = $this->buatKonfirmasi(
            $this->jamaahB,
            nominal: 150_000,
            tanggalTransfer: '2026-11-23',
            catatan: 'Untuk operasional',
            kanal: $this->kanalOperasional,
        );

        Carbon::setTestNow('2026-11-24 10:10:00');
        $sudahDiterima = $this->buatKonfirmasi($this->jamaahA, nominal: 500_000);
        app(Donasi::class)->terima($sudahDiterima, [
            'tanggal' => '2026-11-24',
            'nominal' => 500_000,
            'kategori_id' => $this->infaqTransfer->id,
        ], $this->bendahara);

        Carbon::setTestNow('2026-11-24 10:15:00');
        $sudahDitolak = $this->buatKonfirmasi($this->jamaahB, nominal: 100_000);
        app(Donasi::class)->tolak($sudahDitolak, 'Bukti tidak jelas', $this->bendahara);

        $this->assertSame('2', KonfirmasiDonasiResource::getNavigationBadge());

        $this->actingAs($this->bendahara)
            ->get(KonfirmasiDonasiResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Konfirmasi Donasi');

        Livewire::actingAs($this->bendahara)
            ->test(ListKonfirmasiDonasi::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$menungguBaru, $menungguLama], inOrder: true)
            ->assertCanNotSeeTableRecords([$sudahDiterima, $sudahDitolak])
            ->assertSee('Ahmad Donatur')
            ->assertSee('6281234567890')
            ->assertSee('Budi Tanpa Wa')
            ->assertSee('Infaq Pembangunan BSI')
            ->assertSee('Rp250.000')
            ->assertSee(Str::limit($catatanPanjang, 40))
            ->assertSee('Menunggu')
            ->assertActionVisible(TestAction::make('lihatBukti')->table($menungguLama))
            ->assertActionHasUrl(TestAction::make('lihatBukti')->table($menungguLama), route('donasi.bukti', $menungguLama))
            ->filterTable('kanal_donasi_id', $this->kanal->id)
            ->assertCanSeeTableRecords([$menungguLama])
            ->assertCanNotSeeTableRecords([$menungguBaru])
            ->removeTableFilters()
            ->assertCanSeeTableRecords([$menungguBaru, $menungguLama, $sudahDitolak, $sudahDiterima], inOrder: true)
            ->assertSee('Bendahara Utama')
            ->assertSee('Diterima')
            ->assertSee('Ditolak')
            ->assertActionHidden(TestAction::make('terima')->table($sudahDiterima))
            ->assertActionHidden(TestAction::make('tolak')->table($sudahDiterima))
            ->assertActionHidden(TestAction::make('cocokkan')->table($sudahDiterima));
    }

    public function test_terima_lewat_aksi(): void
    {
        Storage::fake('local');

        $kategoriNonaktif = Kategori::create([
            'nama' => 'Infaq Arsip',
            'jenis' => JenisKategori::Pemasukan,
            'aktif' => false,
        ]);

        $konfirmasi = $this->buatKonfirmasi(
            $this->jamaahA,
            nominal: 300_000,
            tanggalTransfer: '2026-11-22',
        );

        $this->assertSame('1', KonfirmasiDonasiResource::getNavigationBadge());

        // Kategori pengeluaran atau nonaktif tidak diterima.
        Livewire::actingAs($this->bendahara)
            ->test(ListKonfirmasiDonasi::class)
            ->callAction(TestAction::make('terima')->table($konfirmasi), data: [
                'tanggal' => '2026-11-22',
                'nominal' => 300_000,
                'kategori_id' => $this->listrik->id,
            ])
            ->assertHasFormErrors(['kategori_id']);

        Livewire::actingAs($this->bendahara)
            ->test(ListKonfirmasiDonasi::class)
            ->callAction(TestAction::make('terima')->table($konfirmasi), data: [
                'tanggal' => '2026-11-22',
                'nominal' => 300_000,
                'kategori_id' => $kategoriNonaktif->id,
            ])
            ->assertHasFormErrors(['kategori_id']);

        $pemasukanUmum = Kategori::query()
            ->where('jenis', JenisKategori::Pemasukan)
            ->where('nama', 'Pemasukan Umum')
            ->firstOrFail();

        Livewire::actingAs($this->bendahara)
            ->test(ListKonfirmasiDonasi::class)
            ->mountAction(TestAction::make('terima')->table($konfirmasi))
            ->assertSchemaStateSet([
                'tanggal' => '2026-11-22',
                'nominal' => 300_000,
                'kategori_id' => $pemasukanUmum->id,
            ])
            ->fillForm([
                'tanggal' => '2026-11-23',
                'nominal' => 295_000,
                'kategori_id' => $this->donasiPembangunan->id,
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertCanNotSeeTableRecords([$konfirmasi]);

        $konfirmasi->refresh();
        $this->assertSame(StatusKonfirmasi::Diterima, $konfirmasi->status);
        $this->assertSame($this->bendahara->id, $konfirmasi->diverifikasi_oleh);
        $this->assertNotNull($konfirmasi->diverifikasi_at);
        $this->assertNotNull($konfirmasi->transaksi_id);
        $this->assertNull(KonfirmasiDonasiResource::getNavigationBadge());

        $transaksi = Transaksi::query()->findOrFail($konfirmasi->transaksi_id);
        $this->assertSame(JenisTransaksi::Biasa, $transaksi->jenis);
        $this->assertSame(Arah::Masuk, $transaksi->arah);
        $this->assertSame($this->pembangunan->id, $transaksi->dana_id);
        $this->assertSame($this->bsi->id, $transaksi->rekening_id);
        $this->assertSame($this->donasiPembangunan->id, $transaksi->kategori_id);
        $this->assertSame(295_000, $transaksi->nominal);
        $this->assertSame('2026-11-23', $transaksi->tanggal->format('Y-m-d'));
        $this->assertSame("Konfirmasi Donasi #{$konfirmasi->id}", $transaksi->keterangan);
        $this->assertSame($konfirmasi->bukti, $transaksi->bukti);
    }

    public function test_terima_bulan_tutup_buku_tampil_notifikasi(): void
    {
        Storage::fake('local');

        $keuangan = app(Keuangan::class);
        $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 500_000,
        ], $this->bendahara);
        $keuangan->tutupBuku(2026, 10, $this->bendahara);

        $konfirmasi = $this->buatKonfirmasi(
            $this->jamaahA,
            nominal: 200_000,
            tanggalTransfer: '2026-10-20',
        );

        $pemasukanUmum = Kategori::query()
            ->where('jenis', JenisKategori::Pemasukan)
            ->where('nama', 'Pemasukan Umum')
            ->firstOrFail();

        $komponen = Livewire::actingAs($this->bendahara)
            ->test(ListKonfirmasiDonasi::class)
            ->mountAction(TestAction::make('terima')->table($konfirmasi))
            ->assertSchemaStateSet([
                'tanggal' => '2026-11-24',
                'nominal' => 200_000,
                'kategori_id' => $pemasukanUmum->id,
            ])
            ->fillForm([
                'tanggal' => '2026-10-20',
                'kategori_id' => $this->infaqTransfer->id,
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertActionHalted(TestAction::make('terima')->table($konfirmasi))
            ->assertNotified('Bulan Oktober 2026 sudah Tutup Buku.');

        $konfirmasi->refresh();
        $this->assertSame(StatusKonfirmasi::Menunggu, $konfirmasi->status);
        $this->assertNull($konfirmasi->transaksi_id);
        $this->assertSame(1, Transaksi::query()->count());

        // Modal tetap terbuka dan bisa dikirim ulang dengan tanggal bulan berjalan.
        $komponen
            ->fillForm([
                'tanggal' => '2026-11-24',
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame(StatusKonfirmasi::Diterima, $konfirmasi->fresh()->status);
        $this->assertSame(2, Transaksi::query()->count());
    }

    public function test_terima_isian_awal_pemasukan_umum(): void
    {
        Storage::fake('local');

        $pemasukanUmum = Kategori::query()
            ->where('jenis', JenisKategori::Pemasukan)
            ->where('nama', 'Pemasukan Umum')
            ->firstOrFail();

        $konfirmasi = $this->buatKonfirmasi(
            $this->jamaahA,
            nominal: 250_000,
            tanggalTransfer: '2026-11-22',
        );

        Livewire::actingAs($this->bendahara)
            ->test(ListKonfirmasiDonasi::class)
            ->mountAction(TestAction::make('terima')->table($konfirmasi))
            ->assertSchemaStateSet([
                'tanggal' => '2026-11-22',
                'nominal' => 250_000,
                'kategori_id' => $pemasukanUmum->id,
            ]);

        $pemasukanUmum->update(['aktif' => false]);

        Livewire::actingAs($this->bendahara)
            ->test(ListKonfirmasiDonasi::class)
            ->mountAction(TestAction::make('terima')->table($konfirmasi))
            ->assertSchemaStateSet([
                'tanggal' => '2026-11-22',
                'nominal' => 250_000,
                'kategori_id' => null,
            ]);
    }

    public function test_tolak_lewat_aksi(): void
    {
        Storage::fake('local');

        $konfirmasi = $this->buatKonfirmasi($this->jamaahA, nominal: 175_000);

        Livewire::actingAs($this->bendahara)
            ->test(ListKonfirmasiDonasi::class)
            ->callAction(TestAction::make('tolak')->table($konfirmasi), data: [
                'alasan' => '',
            ])
            ->assertHasFormErrors(['alasan']);

        Livewire::actingAs($this->bendahara)
            ->test(ListKonfirmasiDonasi::class)
            ->callAction(TestAction::make('tolak')->table($konfirmasi), data: [
                'alasan' => '   ',
            ])
            ->assertHasFormErrors(['alasan']);

        $this->assertSame(StatusKonfirmasi::Menunggu, $konfirmasi->fresh()->status);

        Livewire::actingAs($this->bendahara)
            ->test(ListKonfirmasiDonasi::class)
            ->callAction(TestAction::make('tolak')->table($konfirmasi), data: [
                'alasan' => 'Bukti transfer terpotong dan nominal tidak terlihat',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertCanNotSeeTableRecords([$konfirmasi]);

        $konfirmasi->refresh();
        $this->assertSame(StatusKonfirmasi::Ditolak, $konfirmasi->status);
        $this->assertSame('Bukti transfer terpotong dan nominal tidak terlihat', $konfirmasi->alasan_tolak);
        $this->assertSame($this->bendahara->id, $konfirmasi->diverifikasi_oleh);
        $this->assertNotNull($konfirmasi->diverifikasi_at);
        $this->assertNull($konfirmasi->transaksi_id);
        $this->assertNull(KonfirmasiDonasiResource::getNavigationBadge());
    }

    public function test_cocokkan_lewat_aksi(): void
    {
        Storage::fake('local');

        $konfirmasi = $this->buatKonfirmasi(
            $this->jamaahA,
            nominal: 300_000,
            tanggalTransfer: '2026-11-23',
        );

        // Belum ada kandidat: modal menampilkan teks kosong.
        Livewire::actingAs($this->bendahara)
            ->test(ListKonfirmasiDonasi::class)
            ->mountAction(TestAction::make('cocokkan')->table($konfirmasi))
            ->assertMountedActionModalSee('Belum ada Transaksi yang cocok.');

        $keteranganPanjang = 'Mutasi QRIS BSI masuk rekening pembangunan masjid akhir pekan ini';
        $transaksi = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-23',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 300_000,
            'keterangan' => $keteranganPanjang,
        ], $this->bendahara);

        Livewire::actingAs($this->bendahara)
            ->test(ListKonfirmasiDonasi::class)
            ->mountAction(TestAction::make('cocokkan')->table($konfirmasi))
            ->assertMountedActionModalSee('23 Nov 2026 · Rp300.000 · Infaq Transfer · '.Str::limit($keteranganPanjang, 40))
            ->assertMountedActionModalDontSee('akhir pekan ini')
            ->fillForm([
                'transaksi_id' => $transaksi->id,
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertCanNotSeeTableRecords([$konfirmasi]);

        $konfirmasi->refresh();
        $this->assertSame(StatusKonfirmasi::Diterima, $konfirmasi->status);
        $this->assertSame($transaksi->id, $konfirmasi->transaksi_id);
        $this->assertSame($this->bendahara->id, $konfirmasi->diverifikasi_oleh);
        $this->assertNotNull($konfirmasi->diverifikasi_at);
        $this->assertSame(1, Transaksi::query()->count());
        $this->assertNull(KonfirmasiDonasiResource::getNavigationBadge());
    }

    public function test_pimpinan_melihat_tanpa_aksi(): void
    {
        Storage::fake('local');

        $konfirmasi = $this->buatKonfirmasi($this->jamaahA, nominal: 250_000);

        $this->actingAs($this->pimpinan)
            ->get(KonfirmasiDonasiResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Ahmad Donatur');

        Livewire::actingAs($this->pimpinan)
            ->test(ListKonfirmasiDonasi::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$konfirmasi])
            ->assertActionVisible(TestAction::make('lihatBukti')->table($konfirmasi))
            ->assertActionHasUrl(TestAction::make('lihatBukti')->table($konfirmasi), route('donasi.bukti', $konfirmasi))
            ->assertActionHidden(TestAction::make('terima')->table($konfirmasi))
            ->assertActionHidden(TestAction::make('tolak')->table($konfirmasi))
            ->assertActionHidden(TestAction::make('cocokkan')->table($konfirmasi));
    }

    public function test_staf_keuangan_dan_jamaah_403(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $panitiaZakat = User::factory()->withRoles(Role::PanitiaZakat)->create();

        foreach ([$this->stafKeuangan, $this->jamaahA, $admin, $panitiaZakat] as $pengguna) {
            $this->actingAs($pengguna)
                ->get(KonfirmasiDonasiResource::getUrl('index'))
                ->assertForbidden();

            Livewire::actingAs($pengguna)
                ->test(ListKonfirmasiDonasi::class)
                ->assertForbidden();
        }
    }

    public function test_staf_memanggil_terima_langsung_ditolak(): void
    {
        Storage::fake('local');

        $konfirmasi = $this->buatKonfirmasi($this->jamaahA, nominal: 200_000);
        $transaksi = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 200_000,
        ], $this->bendahara);

        // Pimpinan bisa membuka tabel, namun memanggil mountAction verifikasi langsung ditolak policy.
        $komponen = Livewire::actingAs($this->pimpinan)->test(ListKonfirmasiDonasi::class);

        foreach (['terima', 'tolak', 'cocokkan'] as $aksi) {
            try {
                $komponen->call('mountAction', $aksi, [], [
                    'table' => true,
                    'recordKey' => (string) $konfirmasi->getKey(),
                ]);
            } catch (AuthorizationException) {
            }

            $this->assertSame([], $komponen->get('mountedActions'));
        }

        // Staf Keuangan memanggil pintu tulis Donasi secara langsung juga ditolak policy.
        $ditolakTerima = false;
        try {
            app(Donasi::class)->terima($konfirmasi, [
                'tanggal' => '2026-11-24',
                'nominal' => 200_000,
                'kategori_id' => $this->infaqTransfer->id,
            ], $this->stafKeuangan);
        } catch (AuthorizationException) {
            $ditolakTerima = true;
        }
        $this->assertTrue($ditolakTerima);

        $ditolakCocokkan = false;
        try {
            app(Donasi::class)->cocokkan($konfirmasi, $transaksi, $this->stafKeuangan);
        } catch (AuthorizationException) {
            $ditolakCocokkan = true;
        }
        $this->assertTrue($ditolakCocokkan);

        $this->assertSame(StatusKonfirmasi::Menunggu, $konfirmasi->fresh()->status);
        $this->assertNull($konfirmasi->fresh()->transaksi_id);
        $this->assertSame(1, Transaksi::query()->count());
    }

    public function test_bukti_untuk_pemilik_bendahara_pimpinan(): void
    {
        Storage::fake('local');

        $konfirmasi = $this->buatKonfirmasi($this->jamaahA);

        foreach ([$this->jamaahA, $this->bendahara, $this->pimpinan] as $pengguna) {
            $this->actingAs($pengguna)
                ->get(route('donasi.bukti', $konfirmasi))
                ->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff');
        }

        $konfirmasiHilang = $this->buatKonfirmasi($this->jamaahA, pathSudahDisimpan: 'bukti-donasi/hilang999.jpg');
        $this->actingAs($this->bendahara)
            ->get(route('donasi.bukti', $konfirmasiHilang))
            ->assertNotFound();

        Storage::disk('local')->put('kanal-qris/bukan-bukti.jpg', 'rahasia');
        $konfirmasiPathLuar = KonfirmasiDonasi::create([
            'user_id' => $this->jamaahA->id,
            'kanal_donasi_id' => $this->kanal->id,
            'nominal' => 100_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'kanal-qris/bukan-bukti.jpg',
            'status' => StatusKonfirmasi::Menunggu,
        ]);
        $this->actingAs($this->bendahara)
            ->get(route('donasi.bukti', $konfirmasiPathLuar))
            ->assertNotFound();
    }

    public function test_bukti_ditolak_untuk_jamaah_lain_dan_staf(): void
    {
        Storage::fake('local');

        $konfirmasi = $this->buatKonfirmasi($this->jamaahA);
        $admin = User::factory()->withRoles(Role::Admin)->create();

        foreach ([$this->jamaahB, $this->stafKeuangan, $admin] as $pengguna) {
            $this->actingAs($pengguna)
                ->get(route('donasi.bukti', $konfirmasi))
                ->assertForbidden();
        }

        $tanpaDataDiri = User::factory()->withRoles(Role::Bendahara)->tanpaDataDiri()->create();
        $this->actingAs($tanpaDataDiri)
            ->get(route('donasi.bukti', $konfirmasi))
            ->assertRedirect(Akun::getUrl());
    }

    public function test_bukti_tamu_ke_masuk(): void
    {
        Storage::fake('local');

        $konfirmasi = $this->buatKonfirmasi($this->jamaahA);

        $this->get(route('donasi.bukti', $konfirmasi))
            ->assertRedirect(route('login'));
    }

    public function test_tabel_konfirmasi_siap_untuk_hp(): void
    {
        Storage::fake('local');

        $konfirmasi = $this->buatKonfirmasi($this->jamaahA, catatan: 'Transfer untuk infaq pembangunan');

        $komponen = Livewire::actingAs($this->bendahara)
            ->test(ListKonfirmasiDonasi::class)
            ->assertTableColumnHasDescription('user.nama_lengkap', '6281234567890', $konfirmasi)
            ->assertTableColumnExists('tanggal_transfer', fn (TextColumn $column): bool => $column->getVisibleFrom() === 'md', $konfirmasi)
            ->assertTableColumnExists('catatan', fn (TextColumn $column): bool => $column->getVisibleFrom() === 'md' && $column->getCharacterLimit() === 40, $konfirmasi)
            ->assertActionVisible(TestAction::make('terima')->table($konfirmasi))
            ->assertActionVisible(TestAction::make('lihatBukti')->table($konfirmasi))
            ->assertActionVisible(TestAction::make('cocokkan')->table($konfirmasi))
            ->assertActionVisible(TestAction::make('tolak')->table($konfirmasi))
            ->mountAction(TestAction::make('terima')->table($konfirmasi))
            ->assertFormFieldExists('kategori_id', fn (Select $select): bool => $select->getPlaceholder() === 'Pilih kategori');

        $recordActions = array_values($komponen->instance()->getTable()->getRecordActions());
        $this->assertCount(2, $recordActions);
        $this->assertInstanceOf(Action::class, $recordActions[0]);
        $this->assertSame('terima', $recordActions[0]->getName());
        $this->assertInstanceOf(ActionGroup::class, $recordActions[1]);
        $this->assertSame(
            ['lihatBukti', 'cocokkan', 'tolak'],
            array_keys($recordActions[1]->getFlatActions()),
        );
    }

    public function test_kolom_pengirim_menampilkan_nama_lengkap_dan_cari_keduanya(): void
    {
        Storage::fake('local');

        $userDenganJamaah = User::factory()->tanpaDataDiri()->create([
            'name' => 'Google Pengirim Contoh',
        ]);
        Jamaah::factory()->create([
            'user_id' => $userDenganJamaah->id,
            'nama' => 'Nama Lengkap Pengirim',
        ]);

        $userTanpaJamaah = User::factory()->tanpaDataDiri()->create([
            'name' => 'Google Pengirim Tanpa Data',
        ]);

        $konfirmasiDenganJamaah = $this->buatKonfirmasi($userDenganJamaah, nominal: 200_000);
        $konfirmasiTanpaJamaah = KonfirmasiDonasi::create([
            'user_id' => $userTanpaJamaah->id,
            'kanal_donasi_id' => $this->kanal->id,
            'nominal' => 150_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => UploadedFile::fake()->image('bukti2.jpg')->store('bukti-donasi', 'local'),
            'status' => StatusKonfirmasi::Menunggu,
        ]);

        Livewire::actingAs($this->bendahara)
            ->test(ListKonfirmasiDonasi::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$konfirmasiDenganJamaah, $konfirmasiTanpaJamaah])
            ->assertSee('Nama Lengkap Pengirim')
            ->assertDontSee('Google Pengirim Contoh')
            ->assertSee('Google Pengirim Tanpa Data')
            ->assertTableColumnStateSet('user.nama_lengkap', 'Nama Lengkap Pengirim', record: $konfirmasiDenganJamaah)
            ->assertTableColumnStateSet('user.nama_lengkap', 'Google Pengirim Tanpa Data', record: $konfirmasiTanpaJamaah)
            ->searchTable('Lengkap Pengirim')
            ->assertCanSeeTableRecords([$konfirmasiDenganJamaah])
            ->assertCanNotSeeTableRecords([$konfirmasiTanpaJamaah])
            ->searchTable('Google Pengirim Contoh')
            ->assertCanSeeTableRecords([$konfirmasiDenganJamaah])
            ->assertCanNotSeeTableRecords([$konfirmasiTanpaJamaah])
            ->searchTable('Tanpa Data')
            ->assertCanSeeTableRecords([$konfirmasiTanpaJamaah])
            ->assertCanNotSeeTableRecords([$konfirmasiDenganJamaah]);
    }

    private function buatKonfirmasi(
        User $user,
        int $nominal = 200_000,
        string $tanggalTransfer = '2026-11-24',
        ?string $catatan = null,
        ?KanalDonasi $kanal = null,
        ?string $pathSudahDisimpan = null,
    ): KonfirmasiDonasi {
        $path = $pathSudahDisimpan ?? UploadedFile::fake()->image('bukti.jpg')->store('bukti-donasi', 'local');

        return app(Donasi::class)->kirim([
            'kanal_donasi_id' => ($kanal ?? $this->kanal)->id,
            'nominal' => $nominal,
            'tanggal_transfer' => $tanggalTransfer,
            'bukti' => $path,
            'catatan' => $catatan,
        ], $user);
    }
}

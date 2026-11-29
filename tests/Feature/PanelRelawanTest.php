<?php

namespace Tests\Feature;

use App\Enums\JalurSumbangan;
use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\JenisTransaksi;
use App\Enums\Role;
use App\Enums\StatusPengajuan;
use App\Enums\StatusSumbanganRelawan;
use App\Filament\Pages\PengaturanRelawan;
use App\Filament\Resources\Relawan\Pages\ListRelawan;
use App\Filament\Resources\Relawan\RelawanResource;
use App\Filament\Resources\Transaksi\Pages\ListTransaksi;
use App\Models\Dana;
use App\Models\Jamaah;
use App\Models\Kategori;
use App\Models\PengajuanPencairan;
use App\Models\Rekening;
use App\Models\Relawan;
use App\Models\Setting;
use App\Models\SumbanganRelawan;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Keuangan;
use App\Support\Relawan\RelawanLayanan;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PanelRelawanTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private User $stafKeuangan;

    private User $pimpinan;

    private User $jamaah;

    private Dana $operasional;

    private Dana $pembangunan;

    private Rekening $kasTunai;

    private Rekening $bsi;

    private Kategori $pemasukanUmum;

    private Kategori $pengeluaranUmum;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-29 10:00:00');

        $this->bendahara = User::factory()->withRoles(Role::Bendahara)->create(['name' => 'Bendahara Masjid']);
        $this->stafKeuangan = User::factory()->withRoles(Role::StafKeuangan)->create(['name' => 'Staf Keuangan']);
        $this->pimpinan = User::factory()->withRoles(Role::Pimpinan)->create(['name' => 'Pimpinan Takmir']);
        $this->jamaah = User::factory()->create(['name' => 'Jamaah Biasa']);

        $this->operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $this->pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();

        $this->kasTunai = Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
        $this->bsi = Rekening::create([
            'nama' => 'BSI Pembangunan',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7001234567',
            'aktif' => true,
        ]);

        $this->pemasukanUmum = Kategori::query()
            ->where('nama', 'Pemasukan Umum')
            ->where('jenis', JenisKategori::Pemasukan)
            ->firstOrFail();
        $this->pengeluaranUmum = Kategori::query()
            ->where('nama', 'Pengeluaran Umum')
            ->where('jenis', JenisKategori::Pengeluaran)
            ->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_bendahara_mendaftarkan_dan_menonaktifkan_relawan(): void
    {
        Setting::put('relawan.aktif', true);

        $userRelawanSatu = User::factory()->create(['name' => 'Relawan Satu Contoh']);
        $relawanSatu = app(RelawanLayanan::class)->daftar($userRelawanSatu, $this->bendahara);

        $keuangan = app(Keuangan::class);
        $layanan = app(RelawanLayanan::class);

        $tDiterima = $keuangan->catat([
            'tanggal' => '2026-11-28',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 100_001,
            'keterangan' => 'Transfer relawan satu',
            'bukti' => null,
        ], $this->bendahara);
        $sDiterima = $layanan->catatUntuk($tDiterima, $relawanSatu, JalurSumbangan::Transfer, $this->bendahara);
        $layanan->jawab($sDiterima, true, $userRelawanSatu);

        $tMenunggu = $keuangan->catat([
            'tanggal' => '2026-11-29',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 40_001,
            'keterangan' => 'Transfer menunggu satu',
            'bukti' => null,
        ], $this->bendahara);
        $layanan->catatUntuk($tMenunggu, $relawanSatu, JalurSumbangan::Transfer, $this->bendahara);

        PengajuanPencairan::create([
            'relawan_id' => $relawanSatu->id,
            'nominal' => 1_500,
            'status' => StatusPengajuan::Disetujui,
            'diputuskan_oleh' => $this->bendahara->id,
            'diputuskan_at' => now('Asia/Jakarta'),
        ]);

        $calonDenganJamaah = User::factory()->tanpaDataDiri()->create([
            'name' => 'Google Calon Relawan',
        ]);
        Jamaah::factory()->create([
            'user_id' => $calonDenganJamaah->id,
            'nama' => 'Nama Lengkap Calon',
        ]);

        $this->assertSame('Relawan', RelawanResource::getNavigationGroup());
        $this->assertSame('Relawan', RelawanResource::getNavigationLabel());
        $this->assertSame('Relawan', RelawanResource::getPluralModelLabel());
        $this->assertArrayHasKey('index', RelawanResource::getPages());
        $this->assertArrayNotHasKey('create', RelawanResource::getPages());
        $this->assertArrayNotHasKey('edit', RelawanResource::getPages());
        $this->assertArrayNotHasKey('view', RelawanResource::getPages());

        $this->actingAs($this->bendahara);
        $this->assertFalse(RelawanResource::canCreate());
        $this->assertFalse(RelawanResource::canEdit($relawanSatu));
        $this->assertFalse(RelawanResource::canDelete($relawanSatu));
        $this->assertFalse(RelawanResource::canDeleteAny());

        $this->get(RelawanResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Relawan')
            ->assertSee('001')
            ->assertSee('Relawan Satu Contoh')
            ->assertSee('Rp3.500');

        $komponen = Livewire::actingAs($this->bendahara)
            ->test(ListRelawan::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$relawanSatu])
            ->assertTableColumnFormattedStateSet('nomor', '001', record: $relawanSatu)
            ->assertTableColumnStateSet('user.nama_lengkap', 'Relawan Satu Contoh', record: $relawanSatu)
            ->assertTableColumnFormattedStateSet('aktif', 'Aktif', record: $relawanSatu)
            ->assertTableColumnFormattedStateSet('sisa_hak', 'Rp3.500', record: $relawanSatu)
            ->assertTableColumnStateSet('menunggu_konfirmasi', 1, record: $relawanSatu)
            ->assertActionVisible('daftar')
            ->assertActionExists('daftar', fn (Action $action): bool => $action->getLabel() === 'Daftarkan relawan')
            ->mountAction('daftar')
            ->assertFormFieldExists('user_id', function (Select $select) use ($calonDenganJamaah, $userRelawanSatu): bool {
                $hasilNamaLengkap = $select->getSearchResults('Lengkap Calon');
                $hasilNamaGoogle = $select->getSearchResults('Google Calon');
                $hasilSudahRelawan = $select->getSearchResults('Relawan Satu');

                $this->assertArrayHasKey($calonDenganJamaah->id, $hasilNamaLengkap);
                $this->assertArrayHasKey($calonDenganJamaah->id, $hasilNamaGoogle);
                $this->assertArrayNotHasKey($userRelawanSatu->id, $hasilSudahRelawan);

                return true;
            });

        // Pengguna yang sudah menjadi relawan ditolak bila dikirim langsung.
        Livewire::actingAs($this->bendahara)
            ->test(ListRelawan::class)
            ->callAction('daftar', data: [
                'user_id' => $userRelawanSatu->id,
            ])
            ->assertHasFormErrors(['user_id'])
            ->assertNotNotified();

        $komponen
            ->fillForm([
                'user_id' => $calonDenganJamaah->id,
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified();

        $relawanBaru = Relawan::query()->where('user_id', $calonDenganJamaah->id)->firstOrFail();
        $this->assertSame(2, $relawanBaru->nomor);
        $this->assertTrue($relawanBaru->aktif);

        $komponen
            ->assertCanSeeTableRecords([$relawanSatu, $relawanBaru])
            ->assertTableColumnFormattedStateSet('nomor', '002', record: $relawanBaru)
            ->assertTableColumnStateSet('user.nama_lengkap', 'Nama Lengkap Calon', record: $relawanBaru)
            ->assertTableColumnFormattedStateSet('aktif', 'Aktif', record: $relawanBaru)
            ->assertActionVisible(TestAction::make('nonaktifkan')->table($relawanBaru))
            ->assertActionHidden(TestAction::make('aktifkan')->table($relawanBaru))
            ->assertActionExists(
                TestAction::make('nonaktifkan')->table($relawanBaru),
                fn (Action $action): bool => $action->getLabel() === 'Nonaktifkan' && $action->isConfirmationRequired(),
            )
            ->callAction(TestAction::make('nonaktifkan')->table($relawanBaru))
            ->assertNotified();

        $relawanBaru->refresh();
        $this->assertFalse($relawanBaru->aktif);

        $komponen
            ->assertTableColumnFormattedStateSet('aktif', 'Nonaktif', record: $relawanBaru)
            ->assertActionHidden(TestAction::make('nonaktifkan')->table($relawanBaru))
            ->assertActionVisible(TestAction::make('aktifkan')->table($relawanBaru))
            ->assertActionExists(
                TestAction::make('aktifkan')->table($relawanBaru),
                fn (Action $action): bool => $action->getLabel() === 'Aktifkan' && $action->isConfirmationRequired(),
            )
            ->callAction(TestAction::make('aktifkan')->table($relawanBaru))
            ->assertNotified();

        $relawanBaru->refresh();
        $this->assertTrue($relawanBaru->aktif);
    }

    public function test_staf_dan_pimpinan_tidak_melihat_aksi_bendahara(): void
    {
        $userAktif = User::factory()->create(['name' => 'Relawan Aktif Uji']);
        $userNonaktif = User::factory()->create(['name' => 'Relawan Nonaktif Uji']);
        $relawanAktif = app(RelawanLayanan::class)->daftar($userAktif, $this->bendahara);
        $relawanNonaktif = app(RelawanLayanan::class)->daftar($userNonaktif, $this->bendahara);
        app(RelawanLayanan::class)->aturAktif($relawanNonaktif, false, $this->bendahara);

        foreach ([$this->stafKeuangan, $this->pimpinan] as $pengguna) {
            $this->actingAs($pengguna)
                ->get(RelawanResource::getUrl('index'))
                ->assertOk()
                ->assertSee('Relawan Aktif Uji');

            $komponen = Livewire::actingAs($pengguna)
                ->test(ListRelawan::class)
                ->assertOk()
                ->assertCanSeeTableRecords([$relawanAktif, $relawanNonaktif])
                ->assertActionHidden('daftar')
                ->assertActionHidden(TestAction::make('nonaktifkan')->table($relawanAktif))
                ->assertActionHidden(TestAction::make('aktifkan')->table($relawanNonaktif));

            try {
                $komponen->call('mountAction', 'daftar');
            } catch (AuthorizationException) {
            }

            $this->assertSame([], $komponen->get('mountedActions'));

            try {
                $komponen->call('mountAction', 'nonaktifkan', [], [
                    'record' => $relawanAktif->getKey(),
                ]);
            } catch (AuthorizationException) {
            }

            $this->assertSame([], $komponen->get('mountedActions'));
        }

        $admin = User::factory()->withRoles(Role::Admin)->create();
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        foreach ([$this->jamaah, $admin, $sekretariat] as $ditolak) {
            $this->actingAs($ditolak)
                ->get(RelawanResource::getUrl('index'))
                ->assertForbidden();

            Livewire::actingAs($ditolak)
                ->test(ListRelawan::class)
                ->assertForbidden();
        }
    }

    public function test_pengaturan_relawan_menyimpan_setelan(): void
    {
        $this->assertSame('Relawan', PengaturanRelawan::getNavigationGroup());
        $this->assertSame('Pengaturan Relawan', PengaturanRelawan::getNavigationLabel());

        $kategoriHak = Kategori::create([
            'nama' => 'Hak/fee amil',
            'jenis' => JenisKategori::Pengeluaran,
            'aktif' => true,
        ]);

        $kategoriNonaktif = Kategori::create([
            'nama' => 'Pengeluaran Nonaktif',
            'jenis' => JenisKategori::Pengeluaran,
            'aktif' => false,
        ]);

        $this->actingAs($this->bendahara)
            ->get(PengaturanRelawan::getUrl())
            ->assertOk()
            ->assertSee('Pengaturan Relawan')
            ->assertSee('Buat dulu Kategori, misalnya Hak/fee amil, di menu Kategori.');

        $komponen = Livewire::actingAs($this->bendahara)
            ->test(PengaturanRelawan::class)
            ->assertOk()
            ->assertSchemaStateSet([
                'aktif' => false,
                'persen_hak' => 5,
                'kategori_id' => null,
            ])
            ->assertFormFieldExists('aktif', function (Toggle $toggle): bool {
                $this->assertSame('Program relawan aktif', $toggle->getLabel());

                return true;
            })
            ->assertFormFieldExists('persen_hak', function (TextInput $input): bool {
                $this->assertSame('Besaran hak (%)', $input->getLabel());

                return true;
            })
            ->assertFormFieldExists('kategori_id', function (Select $select) use ($kategoriHak, $kategoriNonaktif): bool {
                $opsi = $select->getOptions();

                $this->assertSame('Kategori pengeluaran hak relawan', $select->getLabel());
                $this->assertArrayHasKey($kategoriHak->id, $opsi);
                $this->assertArrayHasKey($this->pengeluaranUmum->id, $opsi);
                $this->assertArrayNotHasKey($this->pemasukanUmum->id, $opsi);
                $this->assertArrayNotHasKey($kategoriNonaktif->id, $opsi);

                return true;
            });

        $this->assertSame('Pengaturan Relawan', $komponen->instance()->getTitle());

        // Kategori pemasukan dan persentase di luar aturan ditolak validasi form.
        $komponen
            ->fillForm([
                'aktif' => true,
                'persen_hak' => 5.5,
                'kategori_id' => $this->pemasukanUmum->id,
            ])
            ->call('save')
            ->assertHasFormErrors(['kategori_id'])
            ->assertNotNotified();

        $komponen
            ->fillForm([
                'aktif' => true,
                'persen_hak' => 5.555,
                'kategori_id' => $kategoriHak->id,
            ])
            ->call('save')
            ->assertHasFormErrors(['persen_hak'])
            ->assertNotNotified();

        $komponen
            ->fillForm([
                'aktif' => true,
                'persen_hak' => 5.5,
                'kategori_id' => $kategoriHak->id,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertTrue((bool) Setting::get('relawan.aktif'));
        $this->assertSame(550, Setting::get('relawan.basis_poin'));
        $this->assertSame($kategoriHak->id, Setting::get('relawan.kategori_id'));

        Livewire::actingAs($this->bendahara)
            ->test(PengaturanRelawan::class)
            ->assertSchemaStateSet([
                'aktif' => true,
                'persen_hak' => 5.5,
                'kategori_id' => $kategoriHak->id,
            ]);

        $admin = User::factory()->withRoles(Role::Admin)->create();

        foreach ([$this->stafKeuangan, $this->pimpinan, $this->jamaah, $admin] as $ditolak) {
            $this->actingAs($ditolak)
                ->get(PengaturanRelawan::getUrl())
                ->assertForbidden();

            Livewire::actingAs($ditolak)
                ->test(PengaturanRelawan::class)
                ->assertForbidden();
        }
    }

    public function test_transaksi_berekor_ditandai_dan_dicatat_untuk_relawan(): void
    {
        Setting::put('relawan.aktif', true);

        $layanan = app(RelawanLayanan::class);
        $keuangan = app(Keuangan::class);

        $user1 = User::factory()->create(['name' => 'Relawan Satu Uji']);
        $relawan1 = $layanan->daftar($user1, $this->bendahara);

        $user2 = User::factory()->create(['name' => 'Relawan Dua Nonaktif']);
        $relawan2 = $layanan->daftar($user2, $this->bendahara);
        $layanan->aturAktif($relawan2, false, $this->bendahara);

        $user3 = User::factory()->tanpaDataDiri()->create(['name' => 'Google Relawan Tiga']);
        Jamaah::factory()->create([
            'user_id' => $user3->id,
            'nama' => 'Relawan Tiga Lengkap',
        ]);
        $relawan3 = $layanan->daftar($user3, $this->bendahara);

        $masukEkorCocok = $keuangan->catat([
            'tanggal' => '2026-11-28',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 100_003,
            'keterangan' => 'Transfer Pembangunan berekor 003',
            'bukti' => null,
        ], $this->stafKeuangan);

        $masukTanpaEkor = $keuangan->catat([
            'tanggal' => '2026-11-28',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 100_000,
            'keterangan' => 'Transfer Pembangunan genap',
            'bukti' => null,
        ], $this->stafKeuangan);

        $masukEkorNonaktif = $keuangan->catat([
            'tanggal' => '2026-11-28',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 100_002,
            'keterangan' => 'Transfer berekor relawan nonaktif',
            'bukti' => null,
        ], $this->stafKeuangan);

        $masukSudahTercatat = $keuangan->catat([
            'tanggal' => '2026-11-28',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 50_001,
            'keterangan' => 'Transfer sudah tercatat 001',
            'bukti' => null,
        ], $this->stafKeuangan);
        $layanan->catatUntuk($masukSudahTercatat, $relawan1, JalurSumbangan::Transfer, $this->bendahara);

        $masukOperasional = $keuangan->catat([
            'tanggal' => '2026-11-28',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->operasional->id,
            'rekening_id' => $this->kasTunai->id,
            'nominal' => 100_003,
            'keterangan' => 'Operasional berekor 003',
            'bukti' => null,
        ], $this->stafKeuangan);

        $keluarPembangunan = $keuangan->catat([
            'tanggal' => '2026-11-29',
            'kategori_id' => $this->pengeluaranUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 20_003,
            'keterangan' => 'Pengeluaran pembangunan berekor',
            'bukti' => null,
        ], $this->bendahara);

        $dibatalkan = $keuangan->catat([
            'tanggal' => '2026-11-29',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 75_003,
            'keterangan' => 'Pembangunan dibatalkan',
            'bukti' => null,
        ], $this->bendahara);
        $keuangan->batalkan($dibatalkan, 'Salah input nominal', $this->bendahara);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $komponen = Livewire::actingAs($this->bendahara)
            ->test(ListTransaksi::class)
            ->assertOk();

        $records = $komponen->instance()->getTableRecords();
        $queries = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();

        $this->assertTrue($records->every(fn (Transaksi $t): bool => $t->relationLoaded('sumbanganRelawan')));

        $jumlahQuerySumbanganRelawan = $queries->filter(
            fn (string $sql): bool => str_contains(strtolower($sql), 'sumbangan_relawan'),
        )->count();
        $this->assertSame(1, $jumlahQuerySumbanganRelawan);

        $jumlahQueryRelawan = $queries->filter(
            fn (string $sql): bool => str_contains(strtolower($sql), 'from `relawan`'),
        )->count();
        $this->assertLessThanOrEqual(2, $jumlahQueryRelawan);

        $komponen
            ->assertTableColumnStateSet('relawan', 'Ekor cocok 003?', record: $masukEkorCocok)
            ->assertTableColumnStateSet('relawan', null, record: $masukTanpaEkor)
            ->assertTableColumnStateSet('relawan', null, record: $masukEkorNonaktif)
            ->assertTableColumnStateSet('relawan', '001 · Menunggu konfirmasi', record: $masukSudahTercatat)
            ->assertTableColumnStateSet('relawan', null, record: $masukOperasional)
            ->assertTableColumnStateSet('relawan', null, record: $keluarPembangunan)
            ->assertSee('Ekor cocok 003?')
            ->assertSee('001 · Menunggu konfirmasi')
            ->assertActionVisible(TestAction::make('catatRelawan')->table($masukEkorCocok))
            ->assertActionVisible(TestAction::make('catatRelawan')->table($masukTanpaEkor))
            ->assertActionVisible(TestAction::make('catatRelawan')->table($masukEkorNonaktif))
            ->assertActionHidden(TestAction::make('catatRelawan')->table($masukSudahTercatat))
            ->assertActionHidden(TestAction::make('catatRelawan')->table($masukOperasional))
            ->assertActionHidden(TestAction::make('catatRelawan')->table($keluarPembangunan));

        $komponen
            ->filterTable('tampilkan_dibatalkan')
            ->assertTableColumnStateSet('relawan', null, record: $dibatalkan)
            ->assertActionHidden(TestAction::make('catatRelawan')->table($dibatalkan))
            ->resetTableFilters();

        $komponen
            ->mountAction(TestAction::make('catatRelawan')->table($masukEkorCocok))
            ->assertSchemaStateSet([
                'relawan_id' => $relawan3->id,
            ])
            ->assertFormFieldExists('relawan_id', function (Select $select) use ($relawan1, $relawan2, $relawan3): bool {
                $opsi = $select->getOptions();

                $this->assertSame('Relawan', $select->getLabel());
                $this->assertSame("001 \u{2013} Relawan Satu Uji", $opsi[$relawan1->id] ?? null);
                $this->assertSame("003 \u{2013} Relawan Tiga Lengkap", $opsi[$relawan3->id] ?? null);
                $this->assertArrayNotHasKey($relawan2->id, $opsi);

                return true;
            })
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified();

        $sumbanganBaru = SumbanganRelawan::query()
            ->where('transaksi_id', $masukEkorCocok->id)
            ->firstOrFail();

        $this->assertSame($relawan3->id, $sumbanganBaru->relawan_id);
        $this->assertSame(100_003, $sumbanganBaru->nominal);
        $this->assertSame(5_000, $sumbanganBaru->hak);
        $this->assertSame(JalurSumbangan::Transfer, $sumbanganBaru->jalur);
        $this->assertSame(StatusSumbanganRelawan::Menunggu, $sumbanganBaru->status);
        $this->assertSame($this->bendahara->id, $sumbanganBaru->dicatat_oleh);

        $komponen
            ->assertTableColumnStateSet('relawan', '003 · Menunggu konfirmasi', record: $masukEkorCocok)
            ->assertActionHidden(TestAction::make('catatRelawan')->table($masukEkorCocok));

        // Setelah relawan menerima sumbangan, label kolom mengikuti status terbaru.
        $layanan->jawab($sumbanganBaru, true, $user3);

        Livewire::actingAs($this->bendahara)
            ->test(ListTransaksi::class)
            ->assertTableColumnStateSet('relawan', '003 · Diterima', record: $masukEkorCocok);

        // Staf Keuangan dan Pimpinan tidak melihat atau bisa menjalankan aksi Catat untuk relawan.
        foreach ([$this->stafKeuangan, $this->pimpinan] as $nonBendahara) {
            $komponenLain = Livewire::actingAs($nonBendahara)
                ->test(ListTransaksi::class)
                ->assertActionHidden(TestAction::make('catatRelawan')->table($masukTanpaEkor));

            try {
                $komponenLain->call('mountAction', 'catatRelawan', [], [
                    'record' => $masukTanpaEkor->getKey(),
                ]);
            } catch (AuthorizationException) {
            }

            $this->assertSame([], $komponenLain->get('mountedActions'));
        }

        // Saat program dimatikan, transaksi belum tercatat tidak menandai ekor dan aksi disembunyikan.
        Setting::put('relawan.aktif', false);

        Livewire::actingAs($this->bendahara)
            ->test(ListTransaksi::class)
            ->assertTableColumnStateSet('relawan', '001 · Menunggu konfirmasi', record: $masukSudahTercatat)
            ->assertTableColumnStateSet('relawan', null, record: $masukEkorNonaktif)
            ->assertActionHidden(TestAction::make('catatRelawan')->table($masukTanpaEkor));
    }
}

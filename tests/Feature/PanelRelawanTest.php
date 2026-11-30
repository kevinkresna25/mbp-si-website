<?php

namespace Tests\Feature;

use App\Enums\JalurSumbangan;
use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Enums\StatusPengajuan;
use App\Enums\StatusSumbanganRelawan;
use App\Filament\Pages\PengaturanRelawan;
use App\Filament\Resources\KlaimRelawan\KlaimRelawanResource;
use App\Filament\Resources\KlaimRelawan\Pages\ListKlaimRelawan;
use App\Filament\Resources\PengajuanPencairan\Pages\ListPengajuanPencairan;
use App\Filament\Resources\PengajuanPencairan\PengajuanPencairanResource;
use App\Filament\Resources\Relawan\Pages\ListRelawan;
use App\Filament\Resources\Relawan\RelawanResource;
use App\Filament\Resources\SumbanganRelawan\Pages\ListSumbanganRelawan;
use App\Filament\Resources\SumbanganRelawan\SumbanganRelawanResource;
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
use Filament\Actions\BulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
        $relawanSatu = $this->daftarkanRelawan($userRelawanSatu);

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
            'alamat' => 'c5/55',
        ]);

        $calonTanpaDataDiri = User::factory()->tanpaDataDiri()->create([
            'name' => 'Tanpa Data Lengkap',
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
            ->assertSee('Terverifikasi')
            ->assertSee('Rp3.500');

        $undoRepeaterFake = Repeater::fake();

        try {
            $komponen = Livewire::actingAs($this->bendahara)
                ->test(ListRelawan::class)
                ->assertOk()
                ->assertCanSeeTableRecords([$relawanSatu])
                ->assertTableColumnFormattedStateSet('nomor', '001', record: $relawanSatu)
                ->assertTableColumnStateSet('user.nama_lengkap', 'Relawan Satu Contoh', record: $relawanSatu)
                ->assertTableColumnStateSet('status', 'Terverifikasi', record: $relawanSatu)
                ->assertTableColumnFormattedStateSet('aktif', 'Aktif', record: $relawanSatu)
                ->assertTableColumnFormattedStateSet('sisa_hak', 'Rp3.500', record: $relawanSatu)
                ->assertTableColumnStateSet('menunggu_konfirmasi', 1, record: $relawanSatu)
                ->assertActionVisible('daftar')
                ->assertActionExists('daftar', fn (Action $action): bool => $action->getLabel() === 'Daftarkan Relawan')
                ->mountAction('daftar')
                ->assertSchemaComponentExists('baris', checkComponentUsing: function (Repeater $repeater): bool {
                    $this->assertSame('Tambah baris', $repeater->getAddActionLabel());

                    return true;
                })
                ->assertFormFieldExists('baris.0.user_id', function (Select $select) use ($calonDenganJamaah, $calonTanpaDataDiri, $userRelawanSatu): bool {
                    $this->assertSame('Jamaah', $select->getLabel());
                    $this->assertTrue($select->isSearchable());

                    $hasilNamaLengkap = $select->getSearchResults('Lengkap Calon');
                    $hasilTanpaLengkap = $select->getSearchResults('Tanpa Data');
                    $hasilSudahRelawan = $select->getSearchResults('Relawan Satu');

                    $this->assertSame('Nama Lengkap Calon — Bukit Palma Blok C5 No. 55', $hasilNamaLengkap[$calonDenganJamaah->id] ?? null);
                    $this->assertArrayNotHasKey($calonTanpaDataDiri->id, $hasilTanpaLengkap);
                    $this->assertArrayNotHasKey($userRelawanSatu->id, $hasilSudahRelawan);

                    return true;
                })
                ->assertSchemaStateSet([
                    'baris' => [
                        ['user_id' => null, 'nomor' => 2],
                    ],
                ])
                ->callAction(TestAction::make('add')->schemaComponent('baris'))
                ->assertSchemaStateSet([
                    'baris' => [
                        ['user_id' => null, 'nomor' => 2],
                        ['user_id' => null, 'nomor' => 3],
                    ],
                ]);

            // Pengguna yang sudah menjadi relawan ditolak bila dikirim langsung.
            Livewire::actingAs($this->bendahara)
                ->test(ListRelawan::class)
                ->callAction('daftar', data: [
                    'baris' => [
                        ['user_id' => $userRelawanSatu->id, 'nomor' => 2],
                    ],
                ])
                ->assertHasFormErrors(['baris.0.user_id'])
                ->assertNotNotified();

            $komponen
                ->fillForm([
                    'baris' => [
                        ['user_id' => $calonDenganJamaah->id, 'nomor' => 2],
                    ],
                ])
                ->callMountedAction()
                ->assertHasNoFormErrors()
                ->assertNotified();
        } finally {
            $undoRepeaterFake();
        }

        $relawanBaru = Relawan::query()->where('user_id', $calonDenganJamaah->id)->firstOrFail();
        $this->assertSame(2, $relawanBaru->nomor);
        $this->assertTrue($relawanBaru->isDraf());
        $this->assertFalse($relawanBaru->aktif);

        $komponen
            ->assertCanSeeTableRecords([$relawanSatu, $relawanBaru])
            ->assertTableColumnFormattedStateSet('nomor', '002', record: $relawanBaru)
            ->assertTableColumnStateSet('user.nama_lengkap', 'Nama Lengkap Calon', record: $relawanBaru)
            ->assertTableColumnStateSet('status', 'Draf', record: $relawanBaru)
            ->assertActionVisible(TestAction::make('ubah')->table($relawanBaru))
            ->assertActionVisible(TestAction::make('hapus')->table($relawanBaru))
            ->assertActionVisible(TestAction::make('verifikasi')->table($relawanBaru))
            ->assertActionHidden(TestAction::make('nonaktifkan')->table($relawanBaru))
            ->assertActionHidden(TestAction::make('aktifkan')->table($relawanBaru))
            ->callAction(TestAction::make('verifikasi')->table($relawanBaru))
            ->assertNotified();

        $relawanBaru->refresh();
        $this->assertFalse($relawanBaru->isDraf());
        $this->assertTrue($relawanBaru->aktif);

        $komponen
            ->assertTableColumnStateSet('status', 'Terverifikasi', record: $relawanBaru)
            ->assertTableColumnFormattedStateSet('aktif', 'Aktif', record: $relawanBaru)
            ->assertActionHidden(TestAction::make('ubah')->table($relawanBaru))
            ->assertActionHidden(TestAction::make('hapus')->table($relawanBaru))
            ->assertActionHidden(TestAction::make('verifikasi')->table($relawanBaru))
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

    public function test_sekretariat_mendaftar_massal_draf_mengubah_menghapus_dan_memverifikasi(): void
    {
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create(['name' => 'Sekretariat Uji']);

        $calon1 = User::factory()->tanpaDataDiri()->create();
        Jamaah::factory()->create([
            'user_id' => $calon1->id,
            'nama' => 'Calon Satu Massal',
            'alamat' => 'c5/11',
        ]);

        $calon2 = User::factory()->tanpaDataDiri()->create();
        Jamaah::factory()->create([
            'user_id' => $calon2->id,
            'nama' => 'Calon Dua Massal',
            'alamat' => 'c5/12',
        ]);

        $calon3 = User::factory()->tanpaDataDiri()->create();
        Jamaah::factory()->create([
            'user_id' => $calon3->id,
            'nama' => 'Calon Tiga Ubah',
            'alamat' => 'c5/13',
        ]);

        $calon4 = User::factory()->tanpaDataDiri()->create();
        Jamaah::factory()->create([
            'user_id' => $calon4->id,
            'nama' => 'Calon Empat Massal',
            'alamat' => 'c5/14',
        ]);

        $this->actingAs($sekretariat)
            ->get('/dashboard/volunteers')
            ->assertOk()
            ->assertSee('Relawan');

        $undoRepeaterFake = Repeater::fake();

        try {
            $komponen = Livewire::actingAs($sekretariat)
                ->test(ListRelawan::class)
                ->assertOk()
                ->mountAction('daftar')
                ->fillForm([
                    'baris' => [
                        ['user_id' => $calon1->id, 'nomor' => 6],
                        ['user_id' => $calon2->id, 'nomor' => 7],
                    ],
                ])
                ->callMountedAction()
                ->assertHasNoFormErrors()
                ->assertNotified();
        } finally {
            $undoRepeaterFake();
        }

        $draf1 = Relawan::query()->where('user_id', $calon1->id)->firstOrFail();
        $draf2 = Relawan::query()->where('user_id', $calon2->id)->firstOrFail();
        $this->assertSame(6, $draf1->nomor);
        $this->assertSame(7, $draf2->nomor);
        $this->assertTrue($draf1->isDraf());
        $this->assertTrue($draf2->isDraf());
        $this->assertFalse($draf1->aktif);
        $this->assertFalse($draf2->aktif);

        $komponen
            ->assertCanSeeTableRecords([$draf1, $draf2])
            ->assertTableColumnStateSet('status', 'Draf', record: $draf1)
            ->assertTableColumnStateSet('status', 'Draf', record: $draf2)
            ->assertActionVisible(TestAction::make('ubah')->table($draf1))
            ->assertActionVisible(TestAction::make('hapus')->table($draf1))
            ->assertActionVisible(TestAction::make('verifikasi')->table($draf1))
            ->assertActionHidden(TestAction::make('aktifkan')->table($draf1))
            ->assertActionHidden(TestAction::make('nonaktifkan')->table($draf1));

        // Ubah Draf pertama: ganti calon ke calon3 dan nomor ke 8.
        $komponen
            ->mountAction(TestAction::make('ubah')->table($draf1))
            ->assertSchemaStateSet([
                'user_id' => $calon1->id,
                'nomor' => 6,
            ])
            ->fillForm([
                'user_id' => $calon3->id,
                'nomor' => 8,
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified();

        $draf1->refresh();
        $this->assertSame($calon3->id, $draf1->user_id);
        $this->assertSame(8, $draf1->nomor);

        // Hapus Draf kedua: baris terhapus, calon2 dan nomor 7 bebas lagi.
        $komponen
            ->callAction(TestAction::make('hapus')->table($draf2))
            ->assertNotified()
            ->assertCanNotSeeTableRecords([$draf2]);

        $this->assertNull(Relawan::query()->find($draf2->id));

        // Daftarkan 2 Draf lagi untuk menguji verifikasi massal, lalu verifikasi Draf pertama per baris.
        $undoRepeaterFake = Repeater::fake();

        try {
            $komponen
                ->callAction('daftar', data: [
                    'baris' => [
                        ['user_id' => $calon1->id, 'nomor' => 6],
                        ['user_id' => $calon4->id, 'nomor' => 7],
                    ],
                ])
                ->assertHasNoFormErrors()
                ->assertNotified();
        } finally {
            $undoRepeaterFake();
        }

        $drafEnam = Relawan::query()->where('user_id', $calon1->id)->firstOrFail();
        $drafTujuh = Relawan::query()->where('user_id', $calon4->id)->firstOrFail();

        // Konfirmasi aksi baris Verifikasi.
        $komponen
            ->mountAction(TestAction::make('verifikasi')->table($drafEnam))
            ->assertMountedActionModalSee('Verifikasi relawan')
            ->assertMountedActionModalSee('Sesudah diverifikasi, nomor tidak bisa diubah lagi. Periksa daftar ini:')
            ->assertMountedActionModalSee("006 \u{2192} Calon Satu Massal")
            ->callMountedAction()
            ->assertNotified();

        $drafEnam->refresh();
        $this->assertFalse($drafEnam->isDraf());
        $this->assertTrue($drafEnam->aktif);
        $this->assertSame($sekretariat->id, $drafEnam->diverifikasi_oleh);

        $komponen
            ->assertTableColumnStateSet('status', 'Terverifikasi', record: $drafEnam)
            ->assertActionHidden(TestAction::make('ubah')->table($drafEnam))
            ->assertActionHidden(TestAction::make('hapus')->table($drafEnam))
            ->assertActionHidden(TestAction::make('verifikasi')->table($drafEnam))
            ->assertActionVisible(TestAction::make('nonaktifkan')->table($drafEnam));

        // Aksi massal Verifikasi terpilih untuk sisa Draf (007 dan 008).
        $komponen
            ->assertTableBulkActionExists('verifikasiTerpilih', fn (BulkAction $action): bool => $action->getLabel() === 'Verifikasi terpilih')
            ->mountTableBulkAction('verifikasiTerpilih', [$drafTujuh, $draf1])
            ->assertMountedActionModalSee('Verifikasi relawan')
            ->assertMountedActionModalSee('Sesudah diverifikasi, nomor tidak bisa diubah lagi. Periksa daftar ini:')
            ->assertMountedActionModalSee("007 \u{2192} Calon Empat Massal")
            ->assertMountedActionModalSee("008 \u{2192} Calon Tiga Ubah")
            ->callMountedTableBulkAction()
            ->assertNotified();

        $drafTujuh->refresh();
        $draf1->refresh();
        $this->assertFalse($drafTujuh->isDraf());
        $this->assertFalse($draf1->isDraf());
        $this->assertTrue($drafTujuh->aktif);
        $this->assertTrue($draf1->aktif);

        $komponen
            ->assertTableColumnStateSet('status', 'Terverifikasi', record: $drafTujuh)
            ->assertTableColumnStateSet('status', 'Terverifikasi', record: $draf1);
    }

    public function test_galat_layanan_relawan_tampil_sebagai_notifikasi(): void
    {
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create(['name' => 'Sekretariat Galat']);
        $sudahAda = User::factory()->create(['name' => 'Relawan Nomor Satu']);
        $this->daftarkanRelawan($sudahAda);

        $calon1 = User::factory()->create(['name' => 'Calon Galat Satu']);
        $calon2 = User::factory()->create(['name' => 'Calon Galat Dua']);

        $undoRepeaterFake = Repeater::fake();

        try {
            $komponen = Livewire::actingAs($sekretariat)
                ->test(ListRelawan::class)
                ->mountAction('daftar');

            foreach ([
                [
                    [['user_id' => $calon1->id, 'nomor' => 0]],
                    'Nomor relawan harus 1 sampai 999.',
                ],
                [
                    [['user_id' => $calon1->id, 'nomor' => 50]],
                    'Nomor berakhiran 00 atau 50 tidak dipakai.',
                ],
                [
                    [['user_id' => $calon1->id, 'nomor' => 1]],
                    'Nomor 001 sudah dipakai.',
                ],
                [
                    [
                        ['user_id' => $calon1->id, 'nomor' => 6],
                        ['user_id' => $calon2->id, 'nomor' => 6],
                    ],
                    'Nomor 006 dipilih lebih dari sekali.',
                ],
                [
                    [
                        ['user_id' => $calon1->id, 'nomor' => 6],
                        ['user_id' => $calon1->id, 'nomor' => 7],
                    ],
                    'Jamaah ini sudah terdaftar sebagai relawan.',
                ],
            ] as [$baris, $pesan]) {
                $komponen
                    ->fillForm(['baris' => $baris])
                    ->callMountedAction()
                    ->assertActionHalted('daftar')
                    ->assertNotified($pesan);

                $this->assertSame(1, Relawan::query()->count());
            }

            $komponen->unmountAction();
        } finally {
            $undoRepeaterFake();
        }

        // Galat saat Ubah draf (nomor terlarang / sudah dipakai) tampil sebagai notifikasi.
        $layanan = app(RelawanLayanan::class);
        $draf = $layanan->simpanDraf([
            ['user_id' => $calon1->id, 'nomor' => 6],
        ], $sekretariat)->firstOrFail();

        $komponen = Livewire::actingAs($sekretariat)
            ->test(ListRelawan::class)
            ->mountAction(TestAction::make('ubah')->table($draf))
            ->fillForm(['user_id' => $calon1->id, 'nomor' => 1])
            ->callMountedAction()
            ->assertActionHalted(TestAction::make('ubah')->table($draf))
            ->assertNotified('Nomor 001 sudah dipakai.')
            ->fillForm(['user_id' => $calon1->id, 'nomor' => 100])
            ->callMountedAction()
            ->assertActionHalted(TestAction::make('ubah')->table($draf))
            ->assertNotified('Nomor berakhiran 00 atau 50 tidak dipakai.');

        // Bila Draf keburu diverifikasi sebelum Ubah dikirim, aksi ditahan dan data tidak berubah.
        $layanan->verifikasi([$draf->id], $this->bendahara);

        $komponen
            ->fillForm(['user_id' => $calon2->id, 'nomor' => 8])
            ->callMountedAction()
            ->assertActionHalted(TestAction::make('ubah')->table($draf));

        $this->assertSame(6, $draf->fresh()->nomor);
        $this->assertSame($calon1->id, $draf->fresh()->user_id);
    }

    public function test_staf_dan_pimpinan_tidak_melihat_aksi_bendahara(): void
    {
        $userAktif = User::factory()->create(['name' => 'Relawan Aktif Uji']);
        $userNonaktif = User::factory()->create(['name' => 'Relawan Nonaktif Uji']);
        $userDraf = User::factory()->create(['name' => 'Relawan Draf Uji']);
        $relawanAktif = $this->daftarkanRelawan($userAktif);
        $relawanNonaktif = $this->daftarkanRelawan($userNonaktif);
        $layanan = app(RelawanLayanan::class);
        $layanan->aturAktif($relawanNonaktif, false, $this->bendahara);
        $draf = $layanan->simpanDraf([
            ['user_id' => $userDraf->id, 'nomor' => 6],
        ], $this->bendahara)->firstOrFail();

        foreach ([$this->stafKeuangan, $this->pimpinan] as $pengguna) {
            $this->actingAs($pengguna)
                ->get(RelawanResource::getUrl('index'))
                ->assertOk()
                ->assertSee('Relawan Aktif Uji');

            $komponen = Livewire::actingAs($pengguna)
                ->test(ListRelawan::class)
                ->assertOk()
                ->assertCanSeeTableRecords([$relawanAktif, $relawanNonaktif, $draf])
                ->assertActionHidden('daftar')
                ->assertTableBulkActionHidden('verifikasiTerpilih')
                ->assertActionHidden(TestAction::make('ubah')->table($draf))
                ->assertActionHidden(TestAction::make('hapus')->table($draf))
                ->assertActionHidden(TestAction::make('verifikasi')->table($draf))
                ->assertActionHidden(TestAction::make('nonaktifkan')->table($relawanAktif))
                ->assertActionHidden(TestAction::make('aktifkan')->table($relawanNonaktif));

            try {
                $komponen->call('mountAction', 'daftar');
            } catch (AuthorizationException) {
            }

            $this->assertSame([], $komponen->get('mountedActions'));

            foreach (['ubah', 'hapus', 'verifikasi'] as $aksiDraf) {
                try {
                    $komponen->call('mountAction', $aksiDraf, [], [
                        'table' => true,
                        'recordKey' => (string) $draf->getKey(),
                    ]);
                } catch (AuthorizationException) {
                }

                $this->assertSame([], $komponen->get('mountedActions'));
            }

            try {
                $komponen->call('mountAction', 'nonaktifkan', [], [
                    'table' => true,
                    'recordKey' => (string) $relawanAktif->getKey(),
                ]);
            } catch (AuthorizationException) {
            }

            $this->assertSame([], $komponen->get('mountedActions'));
        }

        $admin = User::factory()->withRoles(Role::Admin)->create();
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        $this->actingAs($sekretariat)
            ->get(RelawanResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Relawan Aktif Uji');

        Livewire::actingAs($sekretariat)
            ->test(ListRelawan::class)
            ->assertOk()
            ->assertActionVisible('daftar')
            ->assertTableBulkActionVisible('verifikasiTerpilih')
            ->assertActionVisible(TestAction::make('ubah')->table($draf))
            ->assertActionVisible(TestAction::make('hapus')->table($draf))
            ->assertActionVisible(TestAction::make('verifikasi')->table($draf))
            ->assertActionHidden(TestAction::make('nonaktifkan')->table($draf))
            ->assertActionHidden(TestAction::make('aktifkan')->table($draf))
            ->assertActionVisible(TestAction::make('nonaktifkan')->table($relawanAktif))
            ->assertActionVisible(TestAction::make('aktifkan')->table($relawanNonaktif));

        foreach ([$this->jamaah, $admin] as $ditolak) {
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
        $relawan1 = $this->daftarkanRelawan($user1);

        $user2 = User::factory()->create(['name' => 'Relawan Dua Nonaktif']);
        $relawan2 = $this->daftarkanRelawan($user2);
        $layanan->aturAktif($relawan2, false, $this->bendahara);

        $user3 = User::factory()->tanpaDataDiri()->create(['name' => 'Google Relawan Tiga']);
        Jamaah::factory()->create([
            'user_id' => $user3->id,
            'nama' => 'Relawan Tiga Lengkap',
        ]);
        $relawan3 = $this->daftarkanRelawan($user3);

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

    public function test_bendahara_mengganti_dan_melepas_sumbangan(): void
    {
        Setting::put('relawan.aktif', true);

        $layanan = app(RelawanLayanan::class);
        $keuangan = app(Keuangan::class);

        $user1 = User::factory()->tanpaDataDiri()->create(['name' => 'Google Relawan Satu']);
        Jamaah::factory()->create([
            'user_id' => $user1->id,
            'nama' => 'Relawan Satu Lengkap',
        ]);
        $relawan1 = $this->daftarkanRelawan($user1);

        $user2 = User::factory()->create(['name' => 'Relawan Dua Uji']);
        $relawan2 = $this->daftarkanRelawan($user2);

        $user3 = User::factory()->create(['name' => 'Relawan Tiga Nonaktif']);
        $relawanNonaktif = $this->daftarkanRelawan($user3);
        $layanan->aturAktif($relawanNonaktif, false, $this->bendahara);

        $tMenunggu = $keuangan->catat([
            'tanggal' => '2026-11-28',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 100_001,
            'keterangan' => 'Transfer menunggu relawan 1',
            'bukti' => null,
        ], $this->bendahara);
        $sMenunggu = $layanan->catatUntuk($tMenunggu, $relawan1, JalurSumbangan::Transfer, $this->bendahara);

        $tDitolak = $keuangan->catat([
            'tanggal' => '2026-11-28',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 80_002,
            'keterangan' => 'QRIS ditolak relawan 1',
            'bukti' => null,
        ], $this->bendahara);
        $sDitolak = $layanan->catatUntuk($tDitolak, $relawan1, JalurSumbangan::QrisWeb, null);
        $layanan->jawab($sDitolak, false, $user1);

        $tDiterima = $keuangan->catat([
            'tanggal' => '2026-11-28',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 60_001,
            'keterangan' => 'QRIS diterima relawan 1',
            'bukti' => null,
        ], $this->bendahara);
        $sDiterima = $layanan->catatUntuk($tDiterima, $relawan1, JalurSumbangan::QrisPoster, $this->bendahara);
        $layanan->jawab($sDiterima, true, $user1);

        $this->assertSame('Relawan', SumbanganRelawanResource::getNavigationGroup());
        $this->assertSame('Sumbangan relawan', SumbanganRelawanResource::getNavigationLabel());
        $this->assertSame('Sumbangan relawan', SumbanganRelawanResource::getPluralModelLabel());
        $this->assertArrayHasKey('index', SumbanganRelawanResource::getPages());
        $this->assertArrayNotHasKey('create', SumbanganRelawanResource::getPages());
        $this->assertArrayNotHasKey('edit', SumbanganRelawanResource::getPages());
        $this->assertArrayNotHasKey('view', SumbanganRelawanResource::getPages());

        $this->actingAs($this->bendahara);
        $this->assertFalse(SumbanganRelawanResource::canCreate());
        $this->assertFalse(SumbanganRelawanResource::canEdit($sMenunggu));
        $this->assertFalse(SumbanganRelawanResource::canDelete($sMenunggu));
        $this->assertFalse(SumbanganRelawanResource::canDeleteAny());

        $this->get(SumbanganRelawanResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Sumbangan relawan')
            ->assertSee("001 \u{2013} Relawan Satu Lengkap")
            ->assertSee('Transfer bank')
            ->assertSee('Rp100.001')
            ->assertSee('Rp5.000')
            ->assertSee('Menunggu konfirmasi');

        $komponen = Livewire::actingAs($this->bendahara)
            ->test(ListSumbanganRelawan::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$sMenunggu])
            ->assertCanNotSeeTableRecords([$sDitolak, $sDiterima])
            ->assertTableColumnStateSet('relawan', "001 \u{2013} Relawan Satu Lengkap", record: $sMenunggu)
            ->assertTableColumnFormattedStateSet('jalur', 'Transfer bank', record: $sMenunggu)
            ->assertTableColumnFormattedStateSet('nominal', 'Rp100.001', record: $sMenunggu)
            ->assertTableColumnFormattedStateSet('hak', 'Rp5.000', record: $sMenunggu)
            ->assertTableColumnFormattedStateSet('status', 'Menunggu konfirmasi', record: $sMenunggu)
            ->assertActionVisible(TestAction::make('gantiRelawan')->table($sMenunggu))
            ->assertActionVisible(TestAction::make('lepas')->table($sMenunggu))
            ->assertActionExists(
                TestAction::make('gantiRelawan')->table($sMenunggu),
                fn (Action $action): bool => $action->getLabel() === 'Ganti relawan',
            )
            ->assertActionExists(
                TestAction::make('lepas')->table($sMenunggu),
                fn (Action $action): bool => $action->getLabel() === 'Lepas' && $action->isConfirmationRequired(),
            );

        // Lepas sumbangan Menunggu: baris sumbangan terhapus, Transaksi tetap utuh.
        $komponen
            ->callAction(TestAction::make('lepas')->table($sMenunggu))
            ->assertNotified()
            ->assertCanNotSeeTableRecords([$sMenunggu]);

        $this->assertNull(SumbanganRelawan::query()->find($sMenunggu->id));
        $this->assertNotNull(Transaksi::query()->find($tMenunggu->id));

        // Tampilkan semua status: Diterima tidak punya aksi ganti/lepas; Ditolak bisa diganti.
        $komponen
            ->removeTableFilters()
            ->assertCanSeeTableRecords([$sDitolak, $sDiterima])
            ->assertActionHidden(TestAction::make('gantiRelawan')->table($sDiterima))
            ->assertActionHidden(TestAction::make('lepas')->table($sDiterima))
            ->assertActionVisible(TestAction::make('gantiRelawan')->table($sDitolak))
            ->assertActionVisible(TestAction::make('lepas')->table($sDitolak));

        Setting::put('relawan.basis_poin', 1000);

        $komponen
            ->mountAction(TestAction::make('gantiRelawan')->table($sDitolak))
            ->assertFormFieldExists('relawan_id', function (Select $select) use ($relawan1, $relawan2, $relawanNonaktif): bool {
                $opsi = $select->getOptions();

                $this->assertSame("001 \u{2013} Relawan Satu Lengkap", $opsi[$relawan1->id] ?? null);
                $this->assertSame("002 \u{2013} Relawan Dua Uji", $opsi[$relawan2->id] ?? null);
                $this->assertArrayNotHasKey($relawanNonaktif->id, $opsi);

                return true;
            })
            ->fillForm([
                'relawan_id' => $relawan2->id,
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified();

        $sDitolak->refresh();
        $this->assertSame($relawan2->id, $sDitolak->relawan_id);
        $this->assertSame(StatusSumbanganRelawan::Menunggu, $sDitolak->status);
        $this->assertNull($sDitolak->dijawab_at);
        $this->assertSame(8_000, $sDitolak->hak);

        // Jika relawan keburu menerima sebelum modal dikirim, aksi ditahan dan catatan tidak berubah.
        $komponen->mountAction(TestAction::make('gantiRelawan')->table($sDitolak));
        $layanan->jawab($sDitolak, true, $user2);

        $komponen
            ->fillForm([
                'relawan_id' => $relawan1->id,
            ])
            ->callMountedAction()
            ->assertActionHalted(TestAction::make('gantiRelawan')->table($sDitolak));

        $this->assertSame($relawan2->id, $sDitolak->fresh()->relawan_id);
        $this->assertSame(StatusSumbanganRelawan::Diterima, $sDitolak->fresh()->status);

        Livewire::actingAs($this->bendahara)
            ->test(ListSumbanganRelawan::class)
            ->removeTableFilters()
            ->assertActionHidden(TestAction::make('gantiRelawan')->table($sDitolak))
            ->assertActionHidden(TestAction::make('lepas')->table($sDitolak));
    }

    public function test_bendahara_menyetujui_dan_menolak_klaim(): void
    {
        Setting::put('relawan.aktif', true);
        Storage::fake('local');

        $layanan = app(RelawanLayanan::class);
        $keuangan = app(Keuangan::class);

        $user1 = User::factory()->tanpaDataDiri()->create(['name' => 'Google Klaim Satu']);
        Jamaah::factory()->create([
            'user_id' => $user1->id,
            'nama' => 'Relawan Klaim Satu',
        ]);
        $relawan1 = $this->daftarkanRelawan($user1);

        Storage::disk('local')->put('bukti-relawan/klaim01.jpg', 'bukti-satu');
        Storage::disk('local')->put('bukti-relawan/klaim02.pdf', 'bukti-dua');
        Storage::disk('local')->put('bukti-relawan/klaim03.png', 'bukti-tiga');

        $klaimSetuju = $layanan->ajukanKlaim(
            $relawan1,
            '2026-11-26',
            200_000,
            'bukti-relawan/klaim01.jpg',
            'Sumbangan teman kantor',
            $user1,
        );
        $klaimTolak = $layanan->ajukanKlaim(
            $relawan1,
            '2026-11-27',
            150_000,
            'bukti-relawan/klaim02.pdf',
            null,
            $user1,
        );
        $klaimLama = $layanan->ajukanKlaim(
            $relawan1,
            '2026-11-25',
            100_000,
            'bukti-relawan/klaim03.png',
            'Sudah diputuskan',
            $user1,
        );
        $layanan->tolakKlaim($klaimLama, 'Nominal tidak cocok mutasi', $this->bendahara);

        $this->assertSame('Relawan', KlaimRelawanResource::getNavigationGroup());
        $this->assertSame('Klaim relawan', KlaimRelawanResource::getNavigationLabel());
        $this->assertSame('Klaim relawan', KlaimRelawanResource::getPluralModelLabel());
        $this->assertArrayHasKey('index', KlaimRelawanResource::getPages());
        $this->assertArrayNotHasKey('create', KlaimRelawanResource::getPages());
        $this->assertArrayNotHasKey('edit', KlaimRelawanResource::getPages());
        $this->assertArrayNotHasKey('view', KlaimRelawanResource::getPages());

        $this->actingAs($this->bendahara);
        $this->assertFalse(KlaimRelawanResource::canCreate());
        $this->assertFalse(KlaimRelawanResource::canEdit($klaimSetuju));
        $this->assertFalse(KlaimRelawanResource::canDelete($klaimSetuju));
        $this->assertFalse(KlaimRelawanResource::canDeleteAny());

        $this->get(KlaimRelawanResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Klaim relawan')
            ->assertSee("001 \u{2013} Relawan Klaim Satu")
            ->assertSee('Rp200.000')
            ->assertSee('Sumbangan teman kantor')
            ->assertSee('Menunggu');

        Livewire::actingAs($this->bendahara)
            ->test(ListKlaimRelawan::class)
            ->mountAction(TestAction::make('setujui')->table($klaimSetuju))
            ->assertMountedActionModalSee('Belum ada Transaksi Pembangunan yang cocok. Catat dulu Transaksi-nya dari mutasi.');

        // Transaksi Operasional bukan kandidat; Transaksi Pembangunan dalam ±7 hari muncul sebagai kandidat.
        $transaksiOperasional = $keuangan->catat([
            'tanggal' => '2026-11-26',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->operasional->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 200_000,
            'keterangan' => 'Operasional bukan kandidat',
        ], $this->bendahara);

        $transaksiCocok = $keuangan->catat([
            'tanggal' => '2026-11-25',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 200_000,
            'keterangan' => 'Transfer pembangunan tanpa ekor',
        ], $this->bendahara);

        $komponen = Livewire::actingAs($this->bendahara)
            ->test(ListKlaimRelawan::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$klaimTolak, $klaimSetuju], inOrder: true)
            ->assertCanNotSeeTableRecords([$klaimLama])
            ->assertActionVisible(TestAction::make('lihatBukti')->table($klaimSetuju))
            ->assertActionHasUrl(TestAction::make('lihatBukti')->table($klaimSetuju), route('relawan.bukti', $klaimSetuju))
            ->assertActionExists(
                TestAction::make('lihatBukti')->table($klaimSetuju),
                fn (Action $action): bool => $action->getLabel() === 'Lihat bukti' && $action->shouldOpenUrlInNewTab(),
            )
            ->mountAction(TestAction::make('setujui')->table($klaimSetuju))
            ->assertFormFieldExists('transaksi_id', function (Select $select) use ($transaksiCocok, $transaksiOperasional): bool {
                $opsi = $select->getOptions();

                $this->assertSame(
                    "25 Nov 2026 \u{00B7} Rp200.000 \u{00B7} Transfer pembangunan tanpa ekor",
                    $opsi[$transaksiCocok->id] ?? null,
                );
                $this->assertArrayNotHasKey($transaksiOperasional->id, $opsi);

                return true;
            })
            ->fillForm([
                'transaksi_id' => $transaksiCocok->id,
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertCanNotSeeTableRecords([$klaimSetuju]);

        $klaimSetuju->refresh();
        $this->assertSame(StatusPengajuan::Disetujui, $klaimSetuju->status);
        $this->assertSame($this->bendahara->id, $klaimSetuju->diputuskan_oleh);
        $this->assertNotNull($klaimSetuju->sumbangan_relawan_id);

        $sumbangan = SumbanganRelawan::query()->findOrFail($klaimSetuju->sumbangan_relawan_id);
        $this->assertSame(JalurSumbangan::Klaim, $sumbangan->jalur);
        $this->assertSame(StatusSumbanganRelawan::Diterima, $sumbangan->status);
        $this->assertSame(10_000, $sumbangan->hak);

        // Tolak klaim: alasan kosong/terlalu pendek ditolak, alasan sah menyimpan alasan_tolak.
        $komponen
            ->callAction(TestAction::make('tolak')->table($klaimTolak), data: [
                'alasan' => 'ab',
            ])
            ->assertHasFormErrors(['alasan']);

        $komponen
            ->mountAction(TestAction::make('tolak')->table($klaimTolak))
            ->assertFormFieldExists('alasan', fn (Textarea $input): bool => $input->isRequired())
            ->fillForm([
                'alasan' => 'Bukti transfer buram',
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertCanNotSeeTableRecords([$klaimTolak]);

        $klaimTolak->refresh();
        $this->assertSame(StatusPengajuan::Ditolak, $klaimTolak->status);
        $this->assertSame('Bukti transfer buram', $klaimTolak->alasan_tolak);
        $this->assertSame($this->bendahara->id, $klaimTolak->diputuskan_oleh);

        $komponen
            ->removeTableFilters()
            ->assertCanSeeTableRecords([$klaimSetuju, $klaimTolak, $klaimLama])
            ->assertActionHidden(TestAction::make('setujui')->table($klaimSetuju))
            ->assertActionHidden(TestAction::make('tolak')->table($klaimSetuju))
            ->assertActionVisible(TestAction::make('lihatBukti')->table($klaimSetuju));
    }

    public function test_bendahara_menyetujui_pengajuan_mencatat_transaksi(): void
    {
        Setting::put('relawan.aktif', true);

        $layanan = app(RelawanLayanan::class);
        $keuangan = app(Keuangan::class);

        $user1 = User::factory()->tanpaDataDiri()->create(['name' => 'Google Pencairan Uji']);
        Jamaah::factory()->create([
            'user_id' => $user1->id,
            'nama' => 'Relawan Pencairan Uji',
        ]);
        $relawan1 = $this->daftarkanRelawan($user1);

        $transaksiMasuk = $keuangan->catat([
            'tanggal' => '2026-11-28',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 200_001,
            'keterangan' => 'Pemasukan pembangunan uji',
        ], $this->bendahara);
        $sumbangan = $layanan->catatUntuk($transaksiMasuk, $relawan1, JalurSumbangan::Transfer, $this->bendahara);
        $layanan->jawab($sumbangan, true, $user1);

        $pengajuanSetuju = $layanan->ajukanPencairan($relawan1, 6_000, $user1);
        $pengajuanTolak = $layanan->ajukanPencairan($relawan1, 2_000, $user1);

        $rekeningNonaktif = Rekening::create([
            'nama' => 'Rekening Nonaktif Uji',
            'jenis' => JenisRekening::Bank,
            'bank' => 'Mandiri',
            'nomor' => '1400099999',
            'aktif' => false,
        ]);

        $this->assertSame('Relawan', PengajuanPencairanResource::getNavigationGroup());
        $this->assertSame('Pengajuan pencairan', PengajuanPencairanResource::getNavigationLabel());
        $this->assertSame('Pengajuan pencairan', PengajuanPencairanResource::getPluralModelLabel());
        $this->assertArrayHasKey('index', PengajuanPencairanResource::getPages());
        $this->assertArrayNotHasKey('create', PengajuanPencairanResource::getPages());
        $this->assertArrayNotHasKey('edit', PengajuanPencairanResource::getPages());
        $this->assertArrayNotHasKey('view', PengajuanPencairanResource::getPages());

        $this->actingAs($this->bendahara);
        $this->assertFalse(PengajuanPencairanResource::canCreate());
        $this->assertFalse(PengajuanPencairanResource::canEdit($pengajuanSetuju));
        $this->assertFalse(PengajuanPencairanResource::canDelete($pengajuanSetuju));
        $this->assertFalse(PengajuanPencairanResource::canDeleteAny());

        $this->get(PengajuanPencairanResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Pengajuan pencairan')
            ->assertSee("001 \u{2013} Relawan Pencairan Uji")
            ->assertSee('Rp6.000')
            ->assertSee('Rp10.000')
            ->assertSee('Menunggu');

        $komponen = Livewire::actingAs($this->bendahara)
            ->test(ListPengajuanPencairan::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$pengajuanTolak, $pengajuanSetuju], inOrder: true)
            ->assertTableColumnFormattedStateSet('nominal', 'Rp6.000', record: $pengajuanSetuju)
            ->assertTableColumnFormattedStateSet('sisa_hak', 'Rp10.000', record: $pengajuanSetuju)
            ->assertTableColumnFormattedStateSet('status', 'Menunggu', record: $pengajuanSetuju)
            ->mountAction(TestAction::make('setujui')->table($pengajuanSetuju))
            ->assertMountedActionModalSee('Sistem akan mencatat Transaksi keluar dari Dana Pembangunan.')
            ->assertFormFieldExists('rekening_id', function (Select $select) use ($rekeningNonaktif): bool {
                $opsi = $select->getOptions();

                $this->assertArrayHasKey($this->bsi->id, $opsi);
                $this->assertArrayHasKey($this->kasTunai->id, $opsi);
                $this->assertArrayNotHasKey($rekeningNonaktif->id, $opsi);

                return true;
            })
            ->fillForm([
                'rekening_id' => $this->bsi->id,
            ])
            ->callMountedAction()
            ->assertActionHalted(TestAction::make('setujui')->table($pengajuanSetuju))
            ->assertNotified('Kategori hak relawan belum diatur di Pengaturan Relawan.');

        $this->assertSame(StatusPengajuan::Menunggu, $pengajuanSetuju->fresh()->status);

        $kategoriHak = Kategori::create([
            'nama' => 'Hak/fee amil',
            'jenis' => JenisKategori::Pengeluaran,
            'aktif' => true,
        ]);
        Setting::put('relawan.kategori_id', $kategoriHak->id);

        $komponen
            ->fillForm([
                'rekening_id' => $this->bsi->id,
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertCanNotSeeTableRecords([$pengajuanSetuju]);

        $pengajuanSetuju->refresh();
        $this->assertSame(StatusPengajuan::Disetujui, $pengajuanSetuju->status);
        $this->assertSame($this->bendahara->id, $pengajuanSetuju->diputuskan_oleh);
        $this->assertNotNull($pengajuanSetuju->transaksi_id);

        $transaksiKeluar = Transaksi::query()->findOrFail($pengajuanSetuju->transaksi_id);
        $this->assertSame($this->pembangunan->id, $transaksiKeluar->dana_id);
        $this->assertSame($this->bsi->id, $transaksiKeluar->rekening_id);
        $this->assertSame($kategoriHak->id, $transaksiKeluar->kategori_id);
        $this->assertSame(6_000, $transaksiKeluar->nominal);
        $this->assertSame('Pencairan hak relawan 001', $transaksiKeluar->keterangan);
        $this->assertSame(194_001, $keuangan->saldo($this->pembangunan->id, $this->bsi->id));

        // Tolak pengajuan pencairan kedua.
        $komponen
            ->callAction(TestAction::make('tolak')->table($pengajuanTolak), data: [
                'alasan' => 'Rekening bank belum dikonfirmasi',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertCanNotSeeTableRecords([$pengajuanTolak]);

        $pengajuanTolak->refresh();
        $this->assertSame(StatusPengajuan::Ditolak, $pengajuanTolak->status);
        $this->assertSame('Rekening bank belum dikonfirmasi', $pengajuanTolak->alasan_tolak);

        // Hapus filter: sisa hak saat ini terbaru (Rp4.000) tampil dan aksi disembunyikan.
        $komponen
            ->removeTableFilters()
            ->assertCanSeeTableRecords([$pengajuanSetuju, $pengajuanTolak])
            ->assertTableColumnFormattedStateSet('sisa_hak', 'Rp4.000', record: $pengajuanSetuju)
            ->assertActionHidden(TestAction::make('setujui')->table($pengajuanSetuju))
            ->assertActionHidden(TestAction::make('tolak')->table($pengajuanSetuju));
    }

    public function test_pimpinan_melihat_tanpa_aksi(): void
    {
        Setting::put('relawan.aktif', true);
        Storage::fake('local');

        $layanan = app(RelawanLayanan::class);
        $keuangan = app(Keuangan::class);

        $user1 = User::factory()->create(['name' => 'Relawan Pantau Uji']);
        $relawan1 = $this->daftarkanRelawan($user1);

        $tMasuk = $keuangan->catat([
            'tanggal' => '2026-11-28',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 100_001,
            'keterangan' => 'Transfer pantau',
        ], $this->bendahara);
        $sDiterima = $layanan->catatUntuk($tMasuk, $relawan1, JalurSumbangan::Transfer, $this->bendahara);
        $layanan->jawab($sDiterima, true, $user1);

        $tMenunggu = $keuangan->catat([
            'tanggal' => '2026-11-29',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 50_001,
            'keterangan' => 'Transfer pantau menunggu',
        ], $this->bendahara);
        $sMenunggu = $layanan->catatUntuk($tMenunggu, $relawan1, JalurSumbangan::Transfer, $this->bendahara);

        Storage::disk('local')->put('bukti-relawan/pantau01.jpg', 'isi-bukti');
        $klaim = $layanan->ajukanKlaim(
            $relawan1,
            '2026-11-29',
            100_000,
            'bukti-relawan/pantau01.jpg',
            'Klaim pantau',
            $user1,
        );
        $pengajuan = $layanan->ajukanPencairan($relawan1, 3_000, $user1);

        foreach ([$this->pimpinan, $this->stafKeuangan] as $pengguna) {
            $this->actingAs($pengguna)
                ->get(SumbanganRelawanResource::getUrl('index'))
                ->assertOk()
                ->assertSee('Relawan Pantau Uji');

            $komponenSumbangan = Livewire::actingAs($pengguna)
                ->test(ListSumbanganRelawan::class)
                ->assertOk()
                ->assertCanSeeTableRecords([$sMenunggu])
                ->assertActionHidden(TestAction::make('gantiRelawan')->table($sMenunggu))
                ->assertActionHidden(TestAction::make('lepas')->table($sMenunggu));

            foreach (['gantiRelawan', 'lepas'] as $aksi) {
                try {
                    $komponenSumbangan->call('mountAction', $aksi, [], [
                        'table' => true,
                        'recordKey' => (string) $sMenunggu->getKey(),
                    ]);
                } catch (AuthorizationException) {
                }

                $this->assertSame([], $komponenSumbangan->get('mountedActions'));
            }

            $this->actingAs($pengguna)
                ->get(KlaimRelawanResource::getUrl('index'))
                ->assertOk()
                ->assertSee('Klaim pantau');

            $komponenKlaim = Livewire::actingAs($pengguna)
                ->test(ListKlaimRelawan::class)
                ->assertOk()
                ->assertCanSeeTableRecords([$klaim])
                ->assertActionVisible(TestAction::make('lihatBukti')->table($klaim))
                ->assertActionHasUrl(TestAction::make('lihatBukti')->table($klaim), route('relawan.bukti', $klaim))
                ->assertActionHidden(TestAction::make('setujui')->table($klaim))
                ->assertActionHidden(TestAction::make('tolak')->table($klaim));

            foreach (['setujui', 'tolak'] as $aksi) {
                try {
                    $komponenKlaim->call('mountAction', $aksi, [], [
                        'table' => true,
                        'recordKey' => (string) $klaim->getKey(),
                    ]);
                } catch (AuthorizationException) {
                }

                $this->assertSame([], $komponenKlaim->get('mountedActions'));
            }

            $this->actingAs($pengguna)
                ->get(PengajuanPencairanResource::getUrl('index'))
                ->assertOk()
                ->assertSee('Rp3.000');

            $komponenPengajuan = Livewire::actingAs($pengguna)
                ->test(ListPengajuanPencairan::class)
                ->assertOk()
                ->assertCanSeeTableRecords([$pengajuan])
                ->assertActionHidden(TestAction::make('setujui')->table($pengajuan))
                ->assertActionHidden(TestAction::make('tolak')->table($pengajuan));

            foreach (['setujui', 'tolak'] as $aksi) {
                try {
                    $komponenPengajuan->call('mountAction', $aksi, [], [
                        'table' => true,
                        'recordKey' => (string) $pengajuan->getKey(),
                    ]);
                } catch (AuthorizationException) {
                }

                $this->assertSame([], $komponenPengajuan->get('mountedActions'));
            }
        }

        $admin = User::factory()->withRoles(Role::Admin)->create();
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        foreach ([$this->jamaah, $admin, $sekretariat] as $ditolak) {
            foreach ([
                [SumbanganRelawanResource::getUrl('index'), ListSumbanganRelawan::class],
                [KlaimRelawanResource::getUrl('index'), ListKlaimRelawan::class],
                [PengajuanPencairanResource::getUrl('index'), ListPengajuanPencairan::class],
            ] as [$url, $komponenClass]) {
                $this->actingAs($ditolak)
                    ->get($url)
                    ->assertForbidden();

                Livewire::actingAs($ditolak)
                    ->test($komponenClass)
                    ->assertForbidden();
            }
        }
    }

    public function test_kolom_uang_relawan_hanya_terlihat_oleh_keuangan(): void
    {
        Setting::put('relawan.aktif', true);

        $userRelawan = User::factory()->create(['name' => 'Relawan Uang Uji']);
        $relawan = $this->daftarkanRelawan($userRelawan);

        $keuangan = app(Keuangan::class);
        $layanan = app(RelawanLayanan::class);

        $tDiterima = $keuangan->catat([
            'tanggal' => '2026-11-28',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 100_001,
            'keterangan' => 'Transfer relawan uang uji',
            'bukti' => null,
        ], $this->bendahara);
        $sDiterima = $layanan->catatUntuk($tDiterima, $relawan, JalurSumbangan::Transfer, $this->bendahara);
        $layanan->jawab($sDiterima, true, $userRelawan);

        $tMenunggu = $keuangan->catat([
            'tanggal' => '2026-11-29',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 40_001,
            'keterangan' => 'Transfer menunggu uang uji',
            'bukti' => null,
        ], $this->bendahara);
        $layanan->catatUntuk($tMenunggu, $relawan, JalurSumbangan::Transfer, $this->bendahara);

        PengajuanPencairan::create([
            'relawan_id' => $relawan->id,
            'nominal' => 1_500,
            'status' => StatusPengajuan::Disetujui,
            'diputuskan_oleh' => $this->bendahara->id,
            'diputuskan_at' => now('Asia/Jakarta'),
        ]);

        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        $this->actingAs($sekretariat)
            ->get(RelawanResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Relawan Uang Uji')
            ->assertDontSeeText('Sisa hak')
            ->assertDontSeeText('Menunggu konfirmasi')
            ->assertDontSee('Rp3.500');

        Livewire::actingAs($sekretariat)
            ->test(ListRelawan::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$relawan])
            ->assertTableColumnHidden('sisa_hak')
            ->assertTableColumnHidden('menunggu_konfirmasi')
            ->assertCanNotRenderTableColumn('sisa_hak')
            ->assertCanNotRenderTableColumn('menunggu_konfirmasi')
            ->assertDontSee('Sisa hak')
            ->assertDontSee('Menunggu konfirmasi')
            ->assertDontSee('Rp3.500');

        foreach ([$this->bendahara, $this->stafKeuangan, $this->pimpinan] as $penggunaKeuangan) {
            $this->actingAs($penggunaKeuangan)
                ->get(RelawanResource::getUrl('index'))
                ->assertOk()
                ->assertSee('Sisa hak')
                ->assertSee('Menunggu konfirmasi')
                ->assertSee('Rp3.500');

            Livewire::actingAs($penggunaKeuangan)
                ->test(ListRelawan::class)
                ->assertOk()
                ->assertCanSeeTableRecords([$relawan])
                ->assertTableColumnVisible('sisa_hak')
                ->assertTableColumnVisible('menunggu_konfirmasi')
                ->assertTableColumnFormattedStateSet('sisa_hak', 'Rp3.500', record: $relawan)
                ->assertTableColumnStateSet('menunggu_konfirmasi', 1, record: $relawan)
                ->assertSee('Sisa hak')
                ->assertSee('Menunggu konfirmasi');
        }
    }

    private function daftarkanRelawan(User $user): Relawan
    {
        $layanan = app(RelawanLayanan::class);
        $nomor = $layanan->saranNomor();
        $this->assertNotNull($nomor);

        $relawan = $layanan->simpanDraf([
            ['user_id' => $user->id, 'nomor' => $nomor],
        ], $this->bendahara)->firstOrFail();

        $layanan->verifikasi([$relawan->id], $this->bendahara);

        return $relawan->fresh();
    }
}

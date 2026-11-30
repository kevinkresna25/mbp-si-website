<?php

namespace Tests\Feature;

use App\Enums\Arah;
use App\Enums\JalurSumbangan;
use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\JenisTransaksi;
use App\Enums\Role;
use App\Enums\StatusSedekahQris;
use App\Enums\StatusSumbanganRelawan;
use App\Exceptions\QrisException;
use App\Exceptions\RelawanException;
use App\Filament\Resources\RekapQris\Pages\ListRekapQris;
use App\Filament\Resources\RekapQris\RekapQrisResource;
use App\Filament\Widgets\PengingatRekapQris;
use App\Models\Dana;
use App\Models\Jamaah;
use App\Models\Kategori;
use App\Models\RekapQris;
use App\Models\Rekening;
use App\Models\Relawan;
use App\Models\SedekahQris;
use App\Models\Setting;
use App\Models\SumbanganRelawan;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Keuangan;
use App\Support\Qris\RekapQrisLayanan;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class RekapQrisTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private User $stafKeuangan;

    private User $pimpinan;

    private User $jamaah;

    private Dana $operasional;

    private Dana $pembangunan;

    private Dana $zakatFitrah;

    private Rekening $bsi;

    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-27 10:00:00');

        $this->bendahara = User::factory()->withRoles(Role::Bendahara)->create(['name' => 'Bendahara Uji']);
        $this->stafKeuangan = User::factory()->withRoles(Role::StafKeuangan)->create(['name' => 'Staf Keuangan Uji']);
        $this->pimpinan = User::factory()->withRoles(Role::Pimpinan)->create(['name' => 'Pimpinan Uji']);
        $this->jamaah = User::factory()->create(['name' => 'Jamaah Uji']);

        $this->operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $this->pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $this->zakatFitrah = Dana::query()->where('kode', 'zakat_fitrah')->firstOrFail();

        $this->bsi = Rekening::create([
            'nama' => 'BSI QRIS Uji',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7001234567',
            'aktif' => true,
        ]);

        $this->kategori = Kategori::query()
            ->where('nama', 'Pemasukan Umum')
            ->where('jenis', JenisKategori::Pemasukan)
            ->firstOrFail();

        Setting::put('qris.rekening_id', $this->bsi->id);
        Setting::put('qris.kategori_id', $this->kategori->id);
        Setting::put('qris.dana_rekap_id', $this->operasional->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_rekap_pertama_bebas_memilih_mulai(): void
    {
        $layanan = app(RekapQrisLayanan::class);

        $this->assertNull($layanan->mulaiBerikutnya());

        try {
            $layanan->simpan(null, '2026-11-19', 400_000, $this->operasional->id, $this->bendahara);
            $this->fail('Rekap pertama tanpa tanggal mulai seharusnya ditolak.');
        } catch (QrisException) {
        }

        $rekap = $layanan->simpan('2026-11-10', '2026-11-19', 400_000, $this->operasional->id, $this->bendahara);

        $this->assertSame('2026-11-10', $rekap->mulai->format('Y-m-d'));
        $this->assertSame('2026-11-19', $rekap->sampai->format('Y-m-d'));
        $this->assertSame(400_000, $rekap->total_aplikasi);
        $this->assertSame(0, $rekap->total_web);
        $this->assertSame(400_000, $rekap->sisa);
        $this->assertSame($this->operasional->id, $rekap->dana_id);
        $this->assertSame($this->bendahara->id, $rekap->dibuat_oleh);
        $this->assertNotNull($rekap->transaksi_id);
        $this->assertSame('2026-11-19', $rekap->transaksi->tanggal->format('Y-m-d'));
        $this->assertSame(400_000, $rekap->transaksi->nominal);
    }

    public function test_rekap_berikutnya_mulai_otomatis(): void
    {
        $layanan = app(RekapQrisLayanan::class);

        $layanan->simpan('2026-11-10', '2026-11-19', 150_000, $this->operasional->id, $this->bendahara);

        $mulaiBerikutnya = $layanan->mulaiBerikutnya();
        $this->assertInstanceOf(CarbonImmutable::class, $mulaiBerikutnya);
        $this->assertSame('2026-11-20', $mulaiBerikutnya->format('Y-m-d'));

        // Mengirim mulai lain diabaikan; yang dipakai tetap sehari sesudah rekap terakhir.
        $kedua = $layanan->simpan('2026-11-01', '2026-11-25', 250_000, $this->operasional->id, $this->stafKeuangan);

        $this->assertSame('2026-11-20', $kedua->mulai->format('Y-m-d'));
        $this->assertSame('2026-11-25', $kedua->sampai->format('Y-m-d'));
        $this->assertSame('2026-11-26', $layanan->mulaiBerikutnya()?->format('Y-m-d'));
    }

    public function test_sampai_paling_lambat_kemarin(): void
    {
        $layanan = app(RekapQrisLayanan::class);

        try {
            $layanan->simpan('2026-11-20', '2026-11-27', 100_000, $this->operasional->id, $this->bendahara);
            $this->fail('Tanggal akhir hari ini seharusnya ditolak.');
        } catch (QrisException $e) {
            $this->assertSame('Tanggal akhir paling lambat kemarin.', $e->getMessage());
        }

        try {
            $layanan->simpan('2026-11-20', '2026-11-28', 100_000, $this->operasional->id, $this->bendahara);
            $this->fail('Tanggal akhir besok seharusnya ditolak.');
        } catch (QrisException $e) {
            $this->assertSame('Tanggal akhir paling lambat kemarin.', $e->getMessage());
        }

        try {
            $layanan->simpan('2026-11-20', '2026-11-19', 100_000, $this->operasional->id, $this->bendahara);
            $this->fail('Tanggal akhir sebelum tanggal awal seharusnya ditolak.');
        } catch (QrisException $e) {
            $this->assertSame('Tanggal akhir tidak boleh sebelum tanggal awal.', $e->getMessage());
        }

        // Jika sudah direkap sampai kemarin (26 Nov), rekap baru sampai 26 Nov juga ditolak.
        $layanan->simpan('2026-11-20', '2026-11-26', 100_000, $this->operasional->id, $this->bendahara);

        try {
            $layanan->simpan(null, '2026-11-26', 100_000, $this->operasional->id, $this->bendahara);
            $this->fail('Rekap baru saat sudah direkap sampai kemarin seharusnya ditolak.');
        } catch (QrisException $e) {
            $this->assertSame('Tanggal akhir tidak boleh sebelum tanggal awal.', $e->getMessage());
        }

        $this->assertSame(1, RekapQris::query()->count());
        $this->assertSame(1, Transaksi::query()->count());
    }

    public function test_total_web_dikurangkan(): void
    {
        $layanan = app(RekapQrisLayanan::class);

        $this->buatSedekah('SQ-01MASUK1', 2_120_000, '2026-11-20 00:05:00');
        $this->buatSedekah('SQ-02MASUK2', 3_000_000, '2026-11-26 23:55:00');

        // Di luar periode atau bukan status lunas tidak dihitung.
        $this->buatSedekah('SQ-03SEBELUM', 500_000, '2026-11-19 23:55:00');
        $this->buatSedekah('SQ-04SESUDAH', 600_000, '2026-11-27 00:05:00');
        $this->buatSedekah('SQ-05MENUNGGU', 700_000, '2026-11-22 12:00:00', StatusSedekahQris::Menunggu);
        $this->buatSedekah('SQ-06BATAL', 800_000, '2026-11-22 13:00:00', StatusSedekahQris::Dibatalkan);

        $mulai = CarbonImmutable::createFromFormat('!Y-m-d', '2026-11-20', 'Asia/Jakarta');
        $sampai = CarbonImmutable::createFromFormat('!Y-m-d', '2026-11-26', 'Asia/Jakarta');

        $this->assertSame(5_120_000, $layanan->totalWeb($mulai, $sampai));

        $rekap = $layanan->simpan('2026-11-20', '2026-11-26', 8_450_000, $this->operasional->id, $this->bendahara);

        $this->assertSame(8_450_000, $rekap->total_aplikasi);
        $this->assertSame(5_120_000, $rekap->total_web);
        $this->assertSame(3_330_000, $rekap->sisa);

        $transaksi = $rekap->transaksi;
        $this->assertNotNull($transaksi);
        $this->assertSame(JenisTransaksi::Biasa, $transaksi->jenis);
        $this->assertSame(Arah::Masuk, $transaksi->arah);
        $this->assertSame($this->operasional->id, $transaksi->dana_id);
        $this->assertSame($this->bsi->id, $transaksi->rekening_id);
        $this->assertSame($this->kategori->id, $transaksi->kategori_id);
        $this->assertSame(3_330_000, $transaksi->nominal);
        $this->assertSame('2026-11-26', $transaksi->tanggal->format('Y-m-d'));
        $this->assertSame('Infaq QRIS poster/kotak, 20 Nov 2026 – 26 Nov 2026', $transaksi->keterangan);
        $this->assertSame($this->bendahara->id, $transaksi->dibuat_oleh);
        $this->assertSame(3_330_000, app(Keuangan::class)->saldo($this->operasional->id, $this->bsi->id));
    }

    public function test_total_lebih_kecil_ditolak(): void
    {
        $layanan = app(RekapQrisLayanan::class);
        $this->buatSedekah('SQ-01WEB', 5_120_000, '2026-11-21 10:00:00');

        try {
            $layanan->simpan('2026-11-20', '2026-11-26', 5_119_999, $this->operasional->id, $this->bendahara);
            $this->fail('Total aplikasi lebih kecil dari total web seharusnya ditolak.');
        } catch (QrisException $e) {
            $this->assertSame(
                'Total tidak boleh lebih kecil dari Sedekah QRIS yang sudah tercatat (Rp5.120.000).',
                $e->getMessage(),
            );
        }

        $this->assertSame(0, RekapQris::query()->count());
        $this->assertSame(0, Transaksi::query()->count());
    }

    public function test_sisa_nol_tanpa_transaksi(): void
    {
        $layanan = app(RekapQrisLayanan::class);
        $this->buatSedekah('SQ-01WEB', 5_120_000, '2026-11-21 10:00:00');

        $rekap = $layanan->simpan('2026-11-20', '2026-11-26', 5_120_000, $this->operasional->id, $this->bendahara);

        $this->assertSame(5_120_000, $rekap->total_aplikasi);
        $this->assertSame(5_120_000, $rekap->total_web);
        $this->assertSame(0, $rekap->sisa);
        $this->assertNull($rekap->transaksi_id);
        $this->assertSame(0, Transaksi::query()->count());
    }

    public function test_izin_rekap(): void
    {
        $this->assertSame('Donasi', RekapQrisResource::getNavigationGroup());
        $this->assertSame('Rekap QRIS', RekapQrisResource::getNavigationLabel());
        $this->assertSame('Rekap QRIS', RekapQrisResource::getPluralModelLabel());
        $this->assertArrayHasKey('index', RekapQrisResource::getPages());
        $this->assertArrayNotHasKey('create', RekapQrisResource::getPages());
        $this->assertArrayNotHasKey('edit', RekapQrisResource::getPages());
        $this->assertArrayNotHasKey('view', RekapQrisResource::getPages());

        $this->assertTrue(Gate::forUser($this->bendahara)->allows('rekap', RekapQris::class));
        $this->assertTrue(Gate::forUser($this->stafKeuangan)->allows('rekap', RekapQris::class));
        $this->assertFalse(Gate::forUser($this->pimpinan)->allows('rekap', RekapQris::class));
        $this->assertTrue(Gate::forUser($this->pimpinan)->allows('viewAny', RekapQris::class));

        $rekapAwal = app(RekapQrisLayanan::class)->simpan(
            '2026-11-10',
            '2026-11-15',
            200_000,
            $this->operasional->id,
            $this->bendahara,
        );

        foreach ([$this->bendahara, $this->stafKeuangan] as $perekap) {
            $this->actingAs($perekap);
            $this->assertFalse(RekapQrisResource::canCreate());
            $this->assertFalse(RekapQrisResource::canEdit($rekapAwal));
            $this->assertFalse(RekapQrisResource::canDelete($rekapAwal));
            $this->assertFalse(RekapQrisResource::canDeleteAny());

            $this->get(RekapQrisResource::getUrl('index'))
                ->assertOk()
                ->assertSee('Rekap QRIS');

            $komponen = Livewire::actingAs($perekap)
                ->test(ListRekapQris::class)
                ->assertOk()
                ->assertCanSeeTableRecords([$rekapAwal])
                ->assertActionVisible('rekap')
                ->assertActionExists(
                    'rekap',
                    fn (Action $action): bool => $action->getLabel() === 'Rekap periode baru'
                        && $action->getModalDescription() === 'Rekap tidak bisa diubah. Bila salah ketik, koreksi Transaksi-nya di menu Transaksi.',
                );

            $this->assertSame([], $komponen->instance()->getTable()->getRecordActions());
            $this->assertSame([], $komponen->instance()->getTable()->getToolbarActions());
        }

        // Staf Keuangan dapat merekap dari aksi panel.
        Livewire::actingAs($this->stafKeuangan)
            ->test(ListRekapQris::class)
            ->callAction('rekap', data: [
                'sampai' => '2026-11-19',
                'total_aplikasi' => 300_000,
                'dana_id' => $this->operasional->id,
            ])
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame(2, RekapQris::query()->count());

        // Pimpinan hanya melihat; aksi rekap tersembunyi dan ditolak bila dipanggil langsung.
        $this->actingAs($this->pimpinan)
            ->get(RekapQrisResource::getUrl('index'))
            ->assertOk()
            ->assertSee('10 Nov 2026 – 15 Nov 2026');

        $komponenPimpinan = Livewire::actingAs($this->pimpinan)
            ->test(ListRekapQris::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$rekapAwal])
            ->assertActionHidden('rekap');

        try {
            $komponenPimpinan->call('mountAction', 'rekap');
        } catch (AuthorizationException) {
        }

        $this->assertSame([], $komponenPimpinan->get('mountedActions'));

        try {
            app(RekapQrisLayanan::class)->simpan(null, '2026-11-20', 0, $this->operasional->id, $this->pimpinan);
            $this->fail('Pimpinan seharusnya ditolak di layanan rekap meskipun sisa 0.');
        } catch (AuthorizationException) {
        }

        $admin = User::factory()->withRoles(Role::Admin)->create();
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        foreach ([$this->jamaah, $admin, $sekretariat] as $ditolak) {
            $this->actingAs($ditolak)
                ->get(RekapQrisResource::getUrl('index'))
                ->assertForbidden();

            Livewire::actingAs($ditolak)
                ->test(ListRekapQris::class)
                ->assertForbidden();

            try {
                app(RekapQrisLayanan::class)->simpan(null, '2026-11-20', 0, $this->operasional->id, $ditolak);
                $this->fail('Pengguna tanpa Peran keuangan seharusnya ditolak.');
            } catch (AuthorizationException) {
            }
        }
    }

    public function test_halaman_menampilkan_hitungan(): void
    {
        Setting::put('qris.dana_rekap_id', $this->pembangunan->id);

        $danaNonaktif = Dana::create([
            'nama' => 'Dana Arsip Rekap',
            'aktif' => false,
        ]);

        $this->buatSedekah('SQ-01HITUNG1', 2_000_000, '2026-11-21 09:00:00');
        $this->buatSedekah('SQ-02HITUNG2', 3_120_000, '2026-11-25 14:00:00');
        $this->buatSedekah('SQ-03HITUNG3', 1_000_000, '2026-11-26 16:00:00');

        $komponen = Livewire::actingAs($this->bendahara)
            ->test(ListRekapQris::class)
            ->mountAction('rekap')
            ->assertFormFieldExists('mulai', function (DatePicker $field): bool {
                $this->assertSame('Mulai', $field->getLabel());
                $this->assertFalse($field->isDisabled());

                return true;
            })
            ->assertFormFieldExists('dana_id', function (Select $select) use ($danaNonaktif): bool {
                $opsi = $select->getOptions();

                $this->assertSame('Dicatat ke Dana', $select->getLabel());
                $this->assertSame($this->pembangunan->id, $select->getState());
                $this->assertArrayHasKey($this->operasional->id, $opsi);
                $this->assertArrayHasKey($this->pembangunan->id, $opsi);
                $this->assertArrayNotHasKey($this->zakatFitrah->id, $opsi);
                $this->assertArrayNotHasKey($danaNonaktif->id, $opsi);

                return true;
            });

        // Mulai > 7 hari lalu memunculkan peringatan; hitungan berubah saat sampai & total diisi.
        $komponen
            ->fillForm([
                'mulai' => '2026-11-18',
                'sampai' => '2026-11-25',
                'total_aplikasi' => 8_450_000,
            ])
            ->assertMountedActionModalSee('Tanggal awal sudah lebih dari 7 hari lalu. Pastikan histori aplikasi merchant masih mencakup tanggal itu.')
            ->assertMountedActionModalSee('Sudah tercatat dari web')
            ->assertMountedActionModalSee('Rp5.120.000')
            ->assertMountedActionModalSee('Sisa = QRIS poster/kotak')
            ->assertMountedActionModalSee('Rp3.330.000');

        $komponen
            ->fillForm([
                'sampai' => '2026-11-26',
                'total_aplikasi' => 9_000_000,
            ])
            ->assertMountedActionModalSee('Rp6.120.000')
            ->assertMountedActionModalSee('Rp2.880.000');

        // Tepat 7 hari lalu (20 Nov saat hari ini 27 Nov) tidak memicu peringatan > 7 hari.
        $komponen
            ->fillForm([
                'mulai' => '2026-11-20',
                'sampai' => '2026-11-24',
                'total_aplikasi' => 5_000_000,
            ])
            ->assertMountedActionModalDontSee('Tanggal awal sudah lebih dari 7 hari lalu. Pastikan histori aplikasi merchant masih mencakup tanggal itu.')
            ->assertMountedActionModalSee('Rp2.000.000')
            ->assertMountedActionModalSee('Rp3.000.000')
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified();

        $rekap = RekapQris::query()->firstOrFail();
        $this->assertSame('2026-11-20', $rekap->mulai->format('Y-m-d'));
        $this->assertSame('2026-11-24', $rekap->sampai->format('Y-m-d'));
        $this->assertSame(5_000_000, $rekap->total_aplikasi);
        $this->assertSame(2_000_000, $rekap->total_web);
        $this->assertSame(3_000_000, $rekap->sisa);
        $this->assertSame($this->pembangunan->id, $rekap->dana_id);

        $komponen
            ->assertCanSeeTableRecords([$rekap])
            ->assertSee('20 Nov 2026 – 24 Nov 2026')
            ->assertSee('Rp5.000.000')
            ->assertSee('Rp2.000.000')
            ->assertSee('Rp3.000.000')
            ->assertSee('Pembangunan')
            ->assertSee('Bendahara Uji');

        // Rekap berikutnya: mulai otomatis nonaktif + helperText; > 7 hari lalu tetap muncul bila otomatis > 7 hari.
        Carbon::setTestNow('2026-12-05 10:00:00');

        Livewire::actingAs($this->bendahara)
            ->test(ListRekapQris::class)
            ->mountAction('rekap')
            ->assertFormFieldExists('mulai', function (DatePicker $field): bool {
                $this->assertTrue($field->isDisabled());
                $this->assertSame('2026-11-25', $field->getState());

                return true;
            })
            ->assertMountedActionModalSee('Otomatis: sehari sesudah rekap terakhir.')
            ->assertMountedActionModalSee('Tanggal awal sudah lebih dari 7 hari lalu. Pastikan histori aplikasi merchant masih mencakup tanggal itu.');
    }

    public function test_pengingat_dasbor(): void
    {
        // Belum pernah rekap: Bendahara & Staf Keuangan melihat pengingat.
        foreach ([$this->bendahara, $this->stafKeuangan] as $perekap) {
            $this->actingAs($perekap);
            $this->assertTrue(PengingatRekapQris::canView());

            Livewire::actingAs($perekap)
                ->test(PengingatRekapQris::class)
                ->assertOk()
                ->assertSee('QRIS poster/kotak belum pernah direkap.');

            $this->actingAs($perekap)
                ->get('/dashboard')
                ->assertOk()
                ->assertSeeLivewire(PengingatRekapQris::class)
                ->assertSee('QRIS poster/kotak belum pernah direkap.');
        }

        $admin = User::factory()->withRoles(Role::Admin)->create();
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        foreach ([$this->pimpinan, $admin, $sekretariat] as $nonPerekap) {
            $this->actingAs($nonPerekap);
            $this->assertFalse(PengingatRekapQris::canView());

            $this->actingAs($nonPerekap)
                ->get('/dashboard')
                ->assertOk()
                ->assertDontSeeLivewire(PengingatRekapQris::class)
                ->assertDontSee('QRIS poster/kotak belum');
        }

        $this->actingAs($this->jamaah);
        $this->assertFalse(PengingatRekapQris::canView());

        // Rekap terakhir sampai 20 Nov dan hari ini 27 Nov -> sejak 21 Nov 2026 (6 hari).
        app(RekapQrisLayanan::class)->simpan('2026-11-10', '2026-11-20', 100_000, $this->operasional->id, $this->bendahara);

        foreach ([$this->bendahara, $this->stafKeuangan] as $perekap) {
            $this->actingAs($perekap);
            $this->assertTrue(PengingatRekapQris::canView());

            Livewire::actingAs($perekap)
                ->test(PengingatRekapQris::class)
                ->assertOk()
                ->assertSee('QRIS poster/kotak belum direkap sejak 21 Nov 2026 (6 hari).');

            $this->actingAs($perekap)
                ->get('/dashboard')
                ->assertOk()
                ->assertSeeLivewire(PengingatRekapQris::class)
                ->assertSee('QRIS poster/kotak belum direkap sejak 21 Nov 2026 (6 hari).');
        }

        $this->actingAs($this->pimpinan);
        $this->assertFalse(PengingatRekapQris::canView());

        $this->actingAs($this->pimpinan)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSeeLivewire(PengingatRekapQris::class);

        // Sudah direkap sampai kemarin (26 Nov) -> widget tidak tampil.
        app(RekapQrisLayanan::class)->simpan(null, '2026-11-26', 200_000, $this->operasional->id, $this->bendahara);

        foreach ([$this->bendahara, $this->stafKeuangan] as $perekap) {
            $this->actingAs($perekap);
            $this->assertFalse(PengingatRekapQris::canView());

            $this->actingAs($perekap)
                ->get('/dashboard')
                ->assertOk()
                ->assertDontSeeLivewire(PengingatRekapQris::class)
                ->assertDontSee('QRIS poster/kotak belum');
        }
    }

    public function test_rekap_dengan_baris_relawan(): void
    {
        Setting::put('relawan.aktif', true);

        $userRelawan = User::factory()->create(['name' => 'Relawan Tiga Uji']);
        $relawan3 = Relawan::create([
            'nomor' => 3,
            'user_id' => $userRelawan->id,
            'aktif' => true,
            'diverifikasi_at' => now('Asia/Jakarta'),
        ]);

        $rekap = app(RekapQrisLayanan::class)->simpan(
            '2026-11-20',
            '2026-11-26',
            300_000,
            $this->operasional->id,
            $this->bendahara,
            [
                ['nominal' => 100_003, 'relawan_id' => $relawan3->id],
            ],
        );

        $this->assertSame(300_000, $rekap->total_aplikasi);
        $this->assertSame(0, $rekap->total_web);
        $this->assertSame(199_997, $rekap->sisa);
        $this->assertSame($this->operasional->id, $rekap->dana_id);

        $transaksiSisa = $rekap->transaksi;
        $this->assertNotNull($transaksiSisa);
        $this->assertSame($this->operasional->id, $transaksiSisa->dana_id);
        $this->assertSame(199_997, $transaksiSisa->nominal);
        $this->assertSame('Infaq QRIS poster/kotak, 20 Nov 2026 – 26 Nov 2026', $transaksiSisa->keterangan);

        $this->assertSame(1, SumbanganRelawan::query()->count());

        $sumbangan = SumbanganRelawan::query()->with('transaksi')->firstOrFail();
        $this->assertSame($relawan3->id, $sumbangan->relawan_id);
        $this->assertSame(100_003, $sumbangan->nominal);
        $this->assertSame(5_000, $sumbangan->hak);
        $this->assertSame(JalurSumbangan::QrisPoster, $sumbangan->jalur);
        $this->assertSame(StatusSumbanganRelawan::Menunggu, $sumbangan->status);
        $this->assertSame($this->bendahara->id, $sumbangan->dicatat_oleh);

        $transaksiRelawan = $sumbangan->transaksi;
        $this->assertSame($this->pembangunan->id, $transaksiRelawan->dana_id);
        $this->assertSame($this->bsi->id, $transaksiRelawan->rekening_id);
        $this->assertSame($this->kategori->id, $transaksiRelawan->kategori_id);
        $this->assertSame('2026-11-26', $transaksiRelawan->tanggal->format('Y-m-d'));
        $this->assertSame(100_003, $transaksiRelawan->nominal);
        $this->assertSame(
            'QRIS poster/kotak lewat relawan 003, 20 Nov 2026 – 26 Nov 2026',
            $transaksiRelawan->keterangan,
        );
        $this->assertSame($this->bendahara->id, $transaksiRelawan->dibuat_oleh);

        $keuangan = app(Keuangan::class);
        $this->assertSame(100_003, $keuangan->saldo($this->pembangunan->id, $this->bsi->id));
        $this->assertSame(199_997, $keuangan->saldo($this->operasional->id, $this->bsi->id));
    }

    public function test_rekap_baris_relawan_melebihi_total_ditolak(): void
    {
        Setting::put('relawan.aktif', true);

        $userRelawan = User::factory()->create(['name' => 'Relawan Tiga Uji']);
        $relawan3 = Relawan::create([
            'nomor' => 3,
            'user_id' => $userRelawan->id,
            'aktif' => true,
            'diverifikasi_at' => now('Asia/Jakarta'),
        ]);

        $this->buatSedekah('SQ-01WEB', 50_000, '2026-11-21 10:00:00');

        try {
            app(RekapQrisLayanan::class)->simpan(
                '2026-11-20',
                '2026-11-26',
                150_002,
                $this->operasional->id,
                $this->bendahara,
                [
                    ['nominal' => 100_003, 'relawan_id' => $relawan3->id],
                ],
            );
            $this->fail('Total aplikasi lebih kecil dari total web ditambah baris relawan seharusnya ditolak.');
        } catch (QrisException $e) {
            $this->assertSame(
                'Total tidak boleh lebih kecil dari Sedekah QRIS yang sudah tercatat ditambah baris relawan (Rp150.003).',
                $e->getMessage(),
            );
        }

        $this->assertSame(0, RekapQris::query()->count());
        $this->assertSame(0, Transaksi::query()->count());
        $this->assertSame(0, SumbanganRelawan::query()->count());

        // Saat program relawan nonaktif, pengiriman baris relawan juga ditolak.
        Setting::put('relawan.aktif', false);

        try {
            app(RekapQrisLayanan::class)->simpan(
                '2026-11-20',
                '2026-11-26',
                300_000,
                $this->operasional->id,
                $this->bendahara,
                [
                    ['nominal' => 100_003, 'relawan_id' => $relawan3->id],
                ],
            );
            $this->fail('Baris relawan saat program mati seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Program relawan sedang tidak aktif.', $e->getMessage());
        }

        $this->assertSame(0, RekapQris::query()->count());
        $this->assertSame(0, Transaksi::query()->count());
    }

    public function test_form_rekap_baris_relawan_dan_isi_otomatis_ekor(): void
    {
        // Saat program mati, bagian baris relawan disembunyikan.
        Livewire::actingAs($this->bendahara)
            ->test(ListRekapQris::class)
            ->mountAction('rekap')
            ->assertMountedActionModalDontSee('Sumbangan pembangunan lewat relawan')
            ->assertMountedActionModalDontSee('Salin baris berekor relawan dari histori aplikasi merchant.');

        Setting::put('relawan.aktif', true);

        $userSatu = User::factory()->create(['name' => 'Relawan Satu Uji']);
        $relawan1 = Relawan::create([
            'nomor' => 1,
            'user_id' => $userSatu->id,
            'aktif' => true,
            'diverifikasi_at' => now('Asia/Jakarta'),
        ]);

        $userDua = User::factory()->create(['name' => 'Relawan Nonaktif Uji']);
        $relawan2 = Relawan::create([
            'nomor' => 2,
            'user_id' => $userDua->id,
            'aktif' => false,
            'diverifikasi_at' => now('Asia/Jakarta'),
        ]);

        $userTiga = User::factory()->tanpaDataDiri()->create(['name' => 'Google Relawan Tiga']);
        Jamaah::factory()->create([
            'user_id' => $userTiga->id,
            'nama' => 'Relawan Tiga Lengkap',
        ]);
        $relawan3 = Relawan::create([
            'nomor' => 3,
            'user_id' => $userTiga->id,
            'aktif' => true,
            'diverifikasi_at' => now('Asia/Jakarta'),
        ]);

        $undoRepeaterFake = Repeater::fake();

        try {
            $komponen = Livewire::actingAs($this->bendahara)
                ->test(ListRekapQris::class)
                ->mountAction('rekap')
                ->assertMountedActionModalSee('Sumbangan pembangunan lewat relawan')
                ->assertMountedActionModalSee('Salin baris berekor relawan dari histori aplikasi merchant.')
                ->fillForm([
                    'mulai' => '2026-11-20',
                    'sampai' => '2026-11-26',
                    'total_aplikasi' => 300_000,
                    'dana_id' => $this->operasional->id,
                    'baris_relawan' => [
                        ['nominal' => 100_003],
                    ],
                ])
                ->assertSchemaStateSet([
                    'baris_relawan' => [
                        [
                            'nominal' => 100_003,
                            'relawan_id' => $relawan3->id,
                        ],
                    ],
                ])
                ->assertMountedActionModalSee('Rp199.997')
                ->assertFormFieldExists('baris_relawan.0.relawan_id', function (Select $select) use ($relawan1, $relawan2, $relawan3): bool {
                    $opsi = $select->getOptions();

                    $this->assertSame('Relawan', $select->getLabel());
                    $this->assertSame("001 \u{2013} Relawan Satu Uji", $opsi[$relawan1->id] ?? null);
                    $this->assertSame("003 \u{2013} Relawan Tiga Lengkap", $opsi[$relawan3->id] ?? null);
                    $this->assertArrayNotHasKey($relawan2->id, $opsi);

                    return true;
                });

            // Relawan tetap bisa diganti secara manual sebelum dikirim.
            $komponen
                ->fillForm([
                    'baris_relawan' => [
                        [
                            'nominal' => 100_003,
                            'relawan_id' => $relawan1->id,
                        ],
                    ],
                ])
                ->callMountedAction()
                ->assertHasNoFormErrors()
                ->assertNotified();
        } finally {
            $undoRepeaterFake();
        }

        $rekap = RekapQris::query()->firstOrFail();
        $this->assertSame(199_997, $rekap->sisa);

        $sumbangan = SumbanganRelawan::query()->with('transaksi')->firstOrFail();
        $this->assertSame($relawan1->id, $sumbangan->relawan_id);
        $this->assertSame(100_003, $sumbangan->nominal);
        $this->assertSame(JalurSumbangan::QrisPoster, $sumbangan->jalur);
        $this->assertSame(
            'QRIS poster/kotak lewat relawan 001, 20 Nov 2026 – 26 Nov 2026',
            $sumbangan->transaksi->keterangan,
        );
    }

    private function buatSedekah(
        string $referensi,
        int $nominal,
        string $lunasAtWib,
        StatusSedekahQris $status = StatusSedekahQris::Lunas,
    ): SedekahQris {
        $waktu = CarbonImmutable::createFromFormat('Y-m-d H:i:s', $lunasAtWib, 'Asia/Jakarta');

        return SedekahQris::create([
            'referensi' => $referensi,
            'user_id' => $this->jamaah->id,
            'dana_id' => $this->operasional->id,
            'nominal' => $nominal,
            'qr_content' => '000201010212',
            'status' => $status,
            'kedaluwarsa_at' => $waktu->addMinutes(15),
            'lunas_at' => $waktu,
            'sumber_lunas' => $status === StatusSedekahQris::Lunas ? 'bsi' : null,
        ]);
    }
}

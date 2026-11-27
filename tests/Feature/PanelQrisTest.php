<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Enums\StatusSedekahQris;
use App\Filament\Pages\PengaturanQris;
use App\Filament\Resources\SedekahQris\Pages\ListSedekahQris;
use App\Filament\Resources\SedekahQris\SedekahQrisResource;
use App\Models\Dana;
use App\Models\Jamaah;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\SedekahQris;
use App\Models\Setting;
use App\Models\User;
use App\Support\Qris\PayloadQris;
use Carbon\Carbon;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PanelQrisTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private User $stafKeuangan;

    private User $pimpinan;

    private User $jamaah;

    private Dana $operasional;

    private Dana $pembangunan;

    private Dana $zakatFitrah;

    private Dana $zakatMal;

    private Rekening $bsi;

    private Rekening $kasTunai;

    private Kategori $pemasukanUmum;

    private Kategori $pengeluaranUmum;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-26 10:00:00');

        $this->bendahara = User::factory()->withRoles(Role::Bendahara)->create(['name' => 'Bendahara Masjid']);
        $this->stafKeuangan = User::factory()->withRoles(Role::StafKeuangan)->create(['name' => 'Staf Keuangan']);
        $this->pimpinan = User::factory()->withRoles(Role::Pimpinan)->create(['name' => 'Pimpinan Takmir']);
        $this->jamaah = User::factory()->create(['name' => 'Ahmad Jamaah']);

        $this->operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $this->pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $this->zakatFitrah = Dana::query()->where('kode', 'zakat_fitrah')->firstOrFail();
        $this->zakatMal = Dana::query()->where('kode', 'zakat_mal')->firstOrFail();

        $this->kasTunai = Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
        $this->bsi = Rekening::create([
            'nama' => 'BSI QRIS Masjid',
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

    public function test_pengaturan_qris_hanya_bendahara(): void
    {
        $this->assertSame('Donasi', PengaturanQris::getNavigationGroup());
        $this->assertSame('Pengaturan QRIS', PengaturanQris::getNavigationLabel());

        $this->actingAs($this->bendahara)
            ->get(PengaturanQris::getUrl())
            ->assertOk()
            ->assertSee('Pengaturan QRIS')
            ->assertSee('Sedekah QRIS dicatat ke Rekening dan Kategori ini. Rekap QRIS poster/kotak masuk ke Dana yang dipilih.');

        $komponen = Livewire::actingAs($this->bendahara)
            ->test(PengaturanQris::class)
            ->assertOk();

        $this->assertSame('Pengaturan QRIS', $komponen->instance()->getTitle());

        $komponen
            ->fillForm([
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $this->pemasukanUmum->id,
                'dana_rekap_id' => $this->operasional->id,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Pengaturan QRIS disimpan.');

        $admin = User::factory()->withRoles(Role::Admin)->create();

        foreach ([$this->stafKeuangan, $this->pimpinan, $this->jamaah, $admin] as $pengguna) {
            $this->actingAs($pengguna)
                ->get(PengaturanQris::getUrl())
                ->assertForbidden();

            Livewire::actingAs($pengguna)
                ->test(PengaturanQris::class)
                ->assertForbidden();
        }
    }

    public function test_pengaturan_menyimpan_setting(): void
    {
        $rekeningNonaktif = Rekening::create([
            'nama' => 'BSI Lama Nonaktif',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7009998887',
            'aktif' => false,
        ]);

        $kategoriAktifLain = Kategori::create([
            'nama' => 'Infaq QRIS',
            'jenis' => JenisKategori::Pemasukan,
            'aktif' => true,
        ]);

        $kategoriNonaktif = Kategori::create([
            'nama' => 'Pemasukan Nonaktif',
            'jenis' => JenisKategori::Pemasukan,
            'aktif' => false,
        ]);

        $danaNonaktif = Dana::create([
            'nama' => 'Dana Arsip',
            'aktif' => false,
        ]);

        $komponen = Livewire::actingAs($this->bendahara)
            ->test(PengaturanQris::class)
            ->assertOk()
            ->assertFormFieldExists('rekening_id', function (Select $select) use ($rekeningNonaktif): bool {
                $opsi = $select->getOptions();

                $this->assertSame('Rekening penerima QRIS', $select->getLabel());
                $this->assertArrayHasKey($this->bsi->id, $opsi);
                $this->assertArrayNotHasKey($this->kasTunai->id, $opsi);
                $this->assertArrayNotHasKey($rekeningNonaktif->id, $opsi);

                return true;
            })
            ->assertFormFieldExists('kategori_id', function (Select $select) use ($kategoriAktifLain, $kategoriNonaktif): bool {
                $opsi = $select->getOptions();

                $this->assertSame('Kategori pemasukan', $select->getLabel());
                $this->assertArrayHasKey($this->pemasukanUmum->id, $opsi);
                $this->assertArrayHasKey($kategoriAktifLain->id, $opsi);
                $this->assertArrayNotHasKey($this->pengeluaranUmum->id, $opsi);
                $this->assertArrayNotHasKey($kategoriNonaktif->id, $opsi);

                return true;
            })
            ->assertFormFieldExists('dana_rekap_id', function (Select $select) use ($danaNonaktif): bool {
                $opsi = $select->getOptions();

                $this->assertSame('Dana untuk Rekap QRIS', $select->getLabel());
                $this->assertArrayHasKey($this->operasional->id, $opsi);
                $this->assertArrayHasKey($this->pembangunan->id, $opsi);
                $this->assertArrayNotHasKey($this->zakatFitrah->id, $opsi);
                $this->assertArrayNotHasKey($this->zakatMal->id, $opsi);
                $this->assertArrayNotHasKey($danaNonaktif->id, $opsi);

                return true;
            });

        // Opsi di luar syarat ditolak validasi form.
        $komponen
            ->fillForm([
                'rekening_id' => $this->kasTunai->id,
                'kategori_id' => $this->pengeluaranUmum->id,
                'dana_rekap_id' => $this->zakatFitrah->id,
            ])
            ->call('save')
            ->assertHasFormErrors(['rekening_id', 'kategori_id', 'dana_rekap_id'])
            ->assertNotNotified();

        $komponen
            ->fillForm([
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $kategoriAktifLain->id,
                'dana_rekap_id' => $this->pembangunan->id,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Pengaturan QRIS disimpan.');

        $this->assertSame($this->bsi->id, Setting::get('qris.rekening_id'));
        $this->assertSame($kategoriAktifLain->id, Setting::get('qris.kategori_id'));
        $this->assertSame($this->pembangunan->id, Setting::get('qris.dana_rekap_id'));

        Livewire::actingAs($this->bendahara)
            ->test(PengaturanQris::class)
            ->assertSchemaStateSet([
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $kategoriAktifLain->id,
                'dana_rekap_id' => $this->pembangunan->id,
            ]);
    }

    public function test_daftar_sedekah_qris(): void
    {
        $this->assertSame('Donasi', SedekahQrisResource::getNavigationGroup());
        $this->assertSame('Sedekah QRIS', SedekahQrisResource::getNavigationLabel());
        $this->assertSame('Sedekah QRIS', SedekahQrisResource::getPluralModelLabel());
        $this->assertArrayHasKey('index', SedekahQrisResource::getPages());
        $this->assertArrayNotHasKey('create', SedekahQrisResource::getPages());
        $this->assertArrayNotHasKey('edit', SedekahQrisResource::getPages());
        $this->assertArrayNotHasKey('view', SedekahQrisResource::getPages());

        Carbon::setTestNow('2026-11-26 09:00:00');
        $kedaluwarsa = SedekahQris::create([
            'referensi' => 'SQ-01KEDALUWARSA',
            'user_id' => $this->jamaah->id,
            'dana_id' => $this->operasional->id,
            'nominal' => 25_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Menunggu,
            'kedaluwarsa_at' => '2026-11-26 09:15:00',
        ]);

        Carbon::setTestNow('2026-11-26 09:30:00');
        $dibatalkan = SedekahQris::create([
            'referensi' => 'SQ-02BATAL',
            'user_id' => $this->jamaah->id,
            'dana_id' => $this->pembangunan->id,
            'nominal' => 50_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Dibatalkan,
            'kedaluwarsa_at' => '2026-11-26 09:45:00',
        ]);

        Carbon::setTestNow('2026-11-26 09:50:00');
        $lunas = SedekahQris::create([
            'referensi' => 'SQ-03LUNAS',
            'user_id' => $this->jamaah->id,
            'dana_id' => $this->operasional->id,
            'nominal' => 100_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Lunas,
            'kedaluwarsa_at' => '2026-11-26 10:05:00',
            'lunas_at' => '2026-11-26 09:52:00',
            'sumber_lunas' => 'bsi',
        ]);

        Carbon::setTestNow('2026-11-26 10:00:00');
        $menunggu = SedekahQris::create([
            'referensi' => 'SQ-04MENUNGGU',
            'user_id' => $this->jamaah->id,
            'dana_id' => $this->pembangunan->id,
            'nominal' => 75_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Menunggu,
            'kedaluwarsa_at' => '2026-11-26 10:15:00',
        ]);

        foreach ([$this->bendahara, $this->stafKeuangan, $this->pimpinan] as $pengurus) {
            $this->actingAs($pengurus);
            $this->assertFalse(SedekahQrisResource::canCreate());
            $this->assertFalse(SedekahQrisResource::canEdit($menunggu));
            $this->assertFalse(SedekahQrisResource::canDelete($menunggu));
            $this->assertFalse(SedekahQrisResource::canDeleteAny());

            $this->get(SedekahQrisResource::getUrl('index'))
                ->assertOk()
                ->assertSee('Sedekah QRIS');

            $komponen = Livewire::actingAs($pengurus)
                ->test(ListSedekahQris::class)
                ->assertOk()
                ->assertCanSeeTableRecords([$menunggu, $lunas, $dibatalkan, $kedaluwarsa], inOrder: true)
                ->assertSee('26 Nov 2026 09:50')
                ->assertSee('Operasional')
                ->assertSee('Pembangunan')
                ->assertSee('Rp100.000')
                ->assertSee('Rp75.000')
                ->assertSee('Menunggu pembayaran')
                ->assertSee('Lunas')
                ->assertSee('Dibatalkan')
                ->assertSee('Kedaluwarsa')
                ->assertSee('BSI')
                ->assertTableColumnFormattedStateSet('nominal', 'Rp100.000', record: $lunas)
                ->assertTableColumnStateSet('status', 'Lunas', record: $lunas)
                ->assertTableColumnStateSet('status', 'Kedaluwarsa', record: $kedaluwarsa)
                ->assertTableColumnFormattedStateSet('sumber_lunas', 'BSI', record: $lunas)
                ->assertTableColumnExists('status', fn (TextColumn $column): bool => $column->isBadge(), $lunas)
                ->assertTableColumnExists('sumber_lunas', fn (TextColumn $column): bool => $column->getVisibleFrom() === 'md', $lunas)
                ->filterTable('status', StatusSedekahQris::Lunas->value)
                ->assertCanSeeTableRecords([$lunas])
                ->assertCanNotSeeTableRecords([$menunggu, $dibatalkan, $kedaluwarsa])
                ->filterTable('status', 'kedaluwarsa')
                ->assertCanSeeTableRecords([$kedaluwarsa])
                ->assertCanNotSeeTableRecords([$menunggu, $lunas, $dibatalkan])
                ->filterTable('status', StatusSedekahQris::Menunggu->value)
                ->assertCanSeeTableRecords([$menunggu])
                ->assertCanNotSeeTableRecords([$kedaluwarsa, $lunas, $dibatalkan]);

            $this->assertSame([], $komponen->instance()->getTable()->getRecordActions());
            $this->assertSame([], $komponen->instance()->getTable()->getToolbarActions());
        }

        $admin = User::factory()->withRoles(Role::Admin)->create();
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        foreach ([$this->jamaah, $admin, $sekretariat] as $ditolak) {
            $this->actingAs($ditolak)
                ->get(SedekahQrisResource::getUrl('index'))
                ->assertForbidden();

            Livewire::actingAs($ditolak)
                ->test(ListSedekahQris::class)
                ->assertForbidden();
        }
    }

    public function test_nama_asli_terlihat_di_panel(): void
    {
        $jamaahTersembunyi = User::factory()->create(['name' => 'Ahmad Muzakki']);
        $jamaahTerbuka = User::factory()->create(['name' => 'Budi Santoso']);

        $sedekahTersembunyi = SedekahQris::create([
            'referensi' => 'SQ-01SEMBUNYI',
            'user_id' => $jamaahTersembunyi->id,
            'dana_id' => $this->operasional->id,
            'nominal' => 50_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Lunas,
            'sembunyikan_nama' => true,
            'kedaluwarsa_at' => '2026-11-26 10:15:00',
            'lunas_at' => '2026-11-26 10:02:00',
            'sumber_lunas' => 'simulasi',
        ]);

        $sedekahTerbuka = SedekahQris::create([
            'referensi' => 'SQ-02TERBUKA',
            'user_id' => $jamaahTerbuka->id,
            'dana_id' => $this->operasional->id,
            'nominal' => 25_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Menunggu,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => '2026-11-26 10:15:00',
        ]);

        Livewire::actingAs($this->bendahara)
            ->test(ListSedekahQris::class)
            ->assertOk()
            ->assertSee('Ahmad Muzakki')
            ->assertSee('Budi Santoso')
            ->assertSee('Disembunyikan')
            ->assertSee('Simulasi')
            ->assertTableColumnHasDescription('user.nama_lengkap', 'Disembunyikan', $sedekahTersembunyi)
            ->assertTableColumnDoesNotHaveDescription('user.nama_lengkap', 'Disembunyikan', $sedekahTerbuka);
    }

    public function test_kolom_nama_menampilkan_nama_lengkap_dan_cari_keduanya(): void
    {
        $userDenganJamaah = User::factory()->tanpaDataDiri()->create([
            'name' => 'Google Satu Contoh',
        ]);
        Jamaah::factory()->create([
            'user_id' => $userDenganJamaah->id,
            'nama' => 'Nama Lengkap Satu',
        ]);

        $userTanpaJamaah = User::factory()->tanpaDataDiri()->create([
            'name' => 'Google Tanpa Data',
        ]);

        $sedekahDenganJamaah = SedekahQris::create([
            'referensi' => 'SQ-01LENGKAP',
            'user_id' => $userDenganJamaah->id,
            'dana_id' => $this->operasional->id,
            'nominal' => 50_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Lunas,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => '2026-11-26 10:15:00',
            'lunas_at' => '2026-11-26 10:02:00',
            'sumber_lunas' => 'simulasi',
        ]);

        $sedekahTanpaJamaah = SedekahQris::create([
            'referensi' => 'SQ-02CADANGAN',
            'user_id' => $userTanpaJamaah->id,
            'dana_id' => $this->operasional->id,
            'nominal' => 25_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Menunggu,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => '2026-11-26 10:15:00',
        ]);

        Livewire::actingAs($this->bendahara)
            ->test(ListSedekahQris::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$sedekahDenganJamaah, $sedekahTanpaJamaah])
            ->assertSee('Nama Lengkap Satu')
            ->assertDontSee('Google Satu Contoh')
            ->assertSee('Google Tanpa Data')
            ->assertTableColumnStateSet('user.nama_lengkap', 'Nama Lengkap Satu', record: $sedekahDenganJamaah)
            ->assertTableColumnStateSet('user.nama_lengkap', 'Google Tanpa Data', record: $sedekahTanpaJamaah)
            ->searchTable('Lengkap Satu')
            ->assertCanSeeTableRecords([$sedekahDenganJamaah])
            ->assertCanNotSeeTableRecords([$sedekahTanpaJamaah])
            ->searchTable('Google Satu')
            ->assertCanSeeTableRecords([$sedekahDenganJamaah])
            ->assertCanNotSeeTableRecords([$sedekahTanpaJamaah])
            ->searchTable('Tanpa Data')
            ->assertCanSeeTableRecords([$sedekahTanpaJamaah])
            ->assertCanNotSeeTableRecords([$sedekahDenganJamaah]);
    }

    public function test_simpan_teks_qris_statis(): void
    {
        $statis = $this->qrisStatisContoh();
        $dinamis = PayloadQris::susun([
            '00' => '01',
            '01' => '12',
            '52' => '8661',
            '53' => '360',
            '54' => '25000',
            '58' => 'ID',
            '59' => 'MASJID CONTOH',
            '60' => 'SURABAYA',
        ]);

        $komponen = Livewire::actingAs($this->bendahara)
            ->test(PengaturanQris::class)
            ->assertOk()
            ->assertFormFieldExists('statis', function (Textarea $textarea): bool {
                $this->assertSame('Teks QRIS statis masjid', $textarea->getLabel());

                return true;
            })
            ->assertSee('Pindai QR poster QRIS masjid dengan aplikasi pemindai QR biasa (bukan aplikasi bank), lalu tempel teksnya di sini. Diawali 000201.')
            ->assertSee('rows="3"', false)
            ->assertDontSee('Terbaca:');

        $statisDenganBarisBaru = "  \n".substr($statis, 0, 24)."\r\n".substr($statis, 24).'  ';

        $komponen
            ->fillForm([
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $this->pemasukanUmum->id,
                'dana_rekap_id' => $this->operasional->id,
                'statis' => $statisDenganBarisBaru,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Pengaturan QRIS disimpan.')
            ->assertSee('Terbaca: MASJID CONTOH, SURABAYA');

        $this->assertSame($statis, Setting::get('qris.statis'));

        Livewire::actingAs($this->bendahara)
            ->test(PengaturanQris::class)
            ->assertSchemaStateSet(['statis' => $statis])
            ->assertSee('Terbaca: MASJID CONTOH, SURABAYA');

        Livewire::actingAs($this->bendahara)
            ->test(PengaturanQris::class)
            ->fillForm([
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $this->pemasukanUmum->id,
                'dana_rekap_id' => $this->operasional->id,
                'statis' => 'teks-rusak',
            ])
            ->call('save')
            ->assertHasFormErrors(['statis'])
            ->assertSee('Teks QRIS tidak terbaca. Salin ulang dari aplikasi pemindai QR.')
            ->assertNotNotified();

        $this->assertSame($statis, Setting::get('qris.statis'));

        Livewire::actingAs($this->bendahara)
            ->test(PengaturanQris::class)
            ->fillForm([
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $this->pemasukanUmum->id,
                'dana_rekap_id' => $this->operasional->id,
                'statis' => $dinamis,
            ])
            ->call('save')
            ->assertHasFormErrors(['statis'])
            ->assertSee('Teks ini bukan QRIS statis.')
            ->assertNotNotified();

        $this->assertSame($statis, Setting::get('qris.statis'));

        Livewire::actingAs($this->bendahara)
            ->test(PengaturanQris::class)
            ->fillForm([
                'rekening_id' => $this->bsi->id,
                'kategori_id' => $this->pemasukanUmum->id,
                'dana_rekap_id' => $this->operasional->id,
                'statis' => '',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Pengaturan QRIS disimpan.')
            ->assertDontSee('Terbaca:');

        $this->assertNull(Setting::get('qris.statis'));
    }

    private function qrisStatisContoh(): string
    {
        return PayloadQris::susun([
            '00' => '01',
            '01' => '11',
            '26' => PayloadQris::tlv('00', 'ID.CO.BANKBSI.WWW')
                .PayloadQris::tlv('01', '936004510000000001')
                .PayloadQris::tlv('02', '000000000000001')
                .PayloadQris::tlv('03', 'URE'),
            '51' => PayloadQris::tlv('00', 'ID.CO.QRIS.WWW')
                .PayloadQris::tlv('02', 'ID0000000000001')
                .PayloadQris::tlv('03', 'URE'),
            '52' => '8661',
            '53' => '360',
            '58' => 'ID',
            '59' => 'MASJID CONTOH',
            '60' => 'SURABAYA',
            '61' => '60000',
        ]);
    }
}

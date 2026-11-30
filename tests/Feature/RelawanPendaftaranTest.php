<?php

namespace Tests\Feature;

use App\Enums\JalurSumbangan;
use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Exceptions\RelawanException;
use App\Filament\Pages\Dasbor\Relawan as HalamanRelawan;
use App\Filament\Resources\Transaksi\Pages\ListTransaksi;
use App\Filament\Widgets\RelawanSaya;
use App\Models\Dana;
use App\Models\Jamaah;
use App\Models\KlaimRelawan;
use App\Models\PengajuanPencairan;
use App\Models\Rekening;
use App\Models\Relawan;
use App\Models\Setting;
use App\Models\SumbanganRelawan;
use App\Models\User;
use App\Support\Keuangan;
use App\Support\Qris\RekapQrisLayanan;
use App\Support\Qris\SedekahQrisLayanan;
use App\Support\Relawan\RelawanLayanan;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class RelawanPendaftaranTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private User $sekretariat;

    private User $stafKeuangan;

    private User $pimpinan;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-30 10:00:00');
    }

    private function siapkanPenggunaPeran(): void
    {
        $this->bendahara = User::factory()->withRoles(Role::Bendahara)->create(['name' => 'Bendahara Uji']);
        $this->sekretariat = User::factory()->withRoles(Role::Sekretariat)->create(['name' => 'Sekretariat Uji']);
        $this->stafKeuangan = User::factory()->withRoles(Role::StafKeuangan)->create(['name' => 'Staf Keuangan Uji']);
        $this->pimpinan = User::factory()->withRoles(Role::Pimpinan)->create(['name' => 'Pimpinan Uji']);
        $this->admin = User::factory()->withRoles(Role::Admin)->create(['name' => 'Admin Uji']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_sekretariat_dan_bendahara_bisa_simpan_draf_dan_non_pengelola_ditolak(): void
    {
        $this->siapkanPenggunaPeran();
        $layanan = app(RelawanLayanan::class);

        $calon1 = User::factory()->create(['name' => 'Calon Satu Uji']);
        $calon2 = User::factory()->create(['name' => 'Calon Dua Uji']);
        $calon3 = User::factory()->create(['name' => 'Calon Tiga Uji']);
        $calon4 = User::factory()->create(['name' => 'Calon Empat Uji']);
        $calon5 = User::factory()->create(['name' => 'Calon Lima Uji']);

        $hasilSekretariat = $layanan->simpanDraf([
            ['user_id' => $calon1->id, 'nomor' => 6],
            ['user_id' => $calon2->id, 'nomor' => 7],
            ['user_id' => $calon3->id, 'nomor' => 12],
        ], $this->sekretariat);

        $this->assertCount(3, $hasilSekretariat);
        $this->assertSame([6, 7, 12], $hasilSekretariat->pluck('nomor')->all());

        foreach ($hasilSekretariat as $draf) {
            $this->assertTrue($draf->isDraf());
            $this->assertNull($draf->diverifikasi_at);
            $this->assertNull($draf->diverifikasi_oleh);
            $this->assertFalse($draf->aktif);
        }

        $hasilBendahara = $layanan->simpanDraf([
            ['user_id' => $calon4->id, 'nomor' => 15],
        ], $this->bendahara);

        $this->assertCount(1, $hasilBendahara);
        $this->assertSame(15, $hasilBendahara->firstOrFail()->nomor);
        $this->assertTrue($hasilBendahara->firstOrFail()->isDraf());

        foreach ([$this->stafKeuangan, $this->pimpinan, $this->admin, $calon5] as $pelaku) {
            try {
                $layanan->simpanDraf([
                    ['user_id' => $calon5->id, 'nomor' => 21],
                ], $pelaku);
                $this->fail('Selain Sekretariat atau Bendahara seharusnya ditolak.');
            } catch (AuthorizationException $e) {
                $this->assertSame('Hanya Sekretariat atau Bendahara yang bisa mengelola relawan.', $e->getMessage());
            }
        }

        $this->assertSame(4, Relawan::query()->count());
    }

    public function test_validasi_nomor_sah_duplikat_dan_data_diri_pada_simpan_draf(): void
    {
        $this->siapkanPenggunaPeran();
        $layanan = app(RelawanLayanan::class);

        $this->assertFalse(RelawanLayanan::nomorSah(0));
        $this->assertFalse(RelawanLayanan::nomorSah(50));
        $this->assertFalse(RelawanLayanan::nomorSah(100));
        $this->assertFalse(RelawanLayanan::nomorSah(150));
        $this->assertFalse(RelawanLayanan::nomorSah(950));
        $this->assertFalse(RelawanLayanan::nomorSah(1000));
        $this->assertTrue(RelawanLayanan::nomorSah(1));
        $this->assertTrue(RelawanLayanan::nomorSah(49));
        $this->assertTrue(RelawanLayanan::nomorSah(51));
        $this->assertTrue(RelawanLayanan::nomorSah(999));

        $calon1 = User::factory()->create(['name' => 'Calon Valid Satu']);
        $calon2 = User::factory()->create(['name' => 'Calon Valid Dua']);

        foreach ([0, 1000, -1] as $nomorLuarBatas) {
            try {
                $layanan->simpanDraf([
                    ['user_id' => $calon1->id, 'nomor' => 6],
                    ['user_id' => $calon2->id, 'nomor' => $nomorLuarBatas],
                ], $this->sekretariat);
                $this->fail("Nomor {$nomorLuarBatas} seharusnya ditolak.");
            } catch (RelawanException $e) {
                $this->assertSame('Nomor relawan harus 1 sampai 999.', $e->getMessage());
            }

            $this->assertSame(0, Relawan::query()->count());
        }

        foreach ([50, 100, 150, 950] as $nomorTerlarang) {
            try {
                $layanan->simpanDraf([
                    ['user_id' => $calon1->id, 'nomor' => 6],
                    ['user_id' => $calon2->id, 'nomor' => $nomorTerlarang],
                ], $this->sekretariat);
                $this->fail("Nomor {$nomorTerlarang} seharusnya ditolak.");
            } catch (RelawanException $e) {
                $this->assertSame('Nomor berakhiran 00 atau 50 tidak dipakai.', $e->getMessage());
            }

            $this->assertSame(0, Relawan::query()->count());
        }

        // Dua baris dengan nomor sama dalam satu batch ditolak dan tidak ada baris tersimpan.
        try {
            $layanan->simpanDraf([
                ['user_id' => $calon1->id, 'nomor' => 6],
                ['user_id' => $calon2->id, 'nomor' => 6],
            ], $this->sekretariat);
            $this->fail('Nomor kembar dalam satu batch seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Nomor 006 dipilih lebih dari sekali.', $e->getMessage());
        }
        $this->assertSame(0, Relawan::query()->count());

        // User tanpa Data Diri lengkap ditolak dan batch dibatalkan seluruhnya.
        $tanpaJamaah = User::factory()->tanpaDataDiri()->create(['name' => 'Tanpa Jamaah']);
        $tanpaWa = User::factory()->tanpaDataDiri()->create(['name' => 'Tanpa WA']);
        Jamaah::factory()->create([
            'user_id' => $tanpaWa->id,
            'no_wa' => null,
        ]);

        foreach ([$tanpaJamaah, $tanpaWa] as $calonTidakLengkap) {
            try {
                $layanan->simpanDraf([
                    ['user_id' => $calon1->id, 'nomor' => 6],
                    ['user_id' => $calonTidakLengkap->id, 'nomor' => 8],
                ], $this->sekretariat);
                $this->fail('Calon tanpa Data Diri lengkap seharusnya ditolak.');
            } catch (RelawanException $e) {
                $this->assertSame('Data Diri jamaah ini belum lengkap.', $e->getMessage());
            }

            $this->assertSame(0, Relawan::query()->count());
        }

        // Nomor yang dipakai draf lain atau relawan terverifikasi nonaktif ditolak.
        $draf = $layanan->simpanDraf([
            ['user_id' => $calon1->id, 'nomor' => 6],
        ], $this->sekretariat)->firstOrFail();

        try {
            $layanan->simpanDraf([
                ['user_id' => $calon2->id, 'nomor' => 6],
            ], $this->bendahara);
            $this->fail('Nomor yang dipakai draf lain seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Nomor 006 sudah dipakai.', $e->getMessage());
        }

        $layanan->verifikasi([$draf->id], $this->bendahara);
        $layanan->aturAktif($draf->fresh(), false, $this->sekretariat);

        try {
            $layanan->simpanDraf([
                ['user_id' => $calon2->id, 'nomor' => 6],
            ], $this->bendahara);
            $this->fail('Nomor relawan terverifikasi nonaktif seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Nomor 006 sudah dipakai.', $e->getMessage());
        }

        // Jamaah yang sudah punya baris relawan ditolak.
        try {
            $layanan->simpanDraf([
                ['user_id' => $calon1->id, 'nomor' => 9],
            ], $this->bendahara);
            $this->fail('Jamaah yang sudah terdaftar seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Jamaah ini sudah terdaftar sebagai relawan.', $e->getMessage());
        }
    }

    public function test_saran_nomor_melewati_nomor_terpakai_dan_kelipatan_00_50(): void
    {
        $this->siapkanPenggunaPeran();
        $layanan = app(RelawanLayanan::class);

        $this->assertSame(1, $layanan->saranNomor());
        $this->assertSame(3, $layanan->saranNomor([1, 2]));

        $baris = [];
        for ($nomor = 1; $nomor <= 49; $nomor++) {
            $user = User::factory()->create();
            $baris[] = ['user_id' => $user->id, 'nomor' => $nomor];
        }
        $layanan->simpanDraf($baris, $this->sekretariat);

        // Nomor 50 dilewati karena berakhiran 50 -> 51.
        $this->assertSame(51, $layanan->saranNomor());
        $this->assertSame(52, $layanan->saranNomor([51]));

        // Isi nomor tersisa 51..999 kecuali kelipatan 00/50 -> habis (null).
        $sisaBaris = [];
        for ($nomor = 51; $nomor <= 999; $nomor++) {
            if (! RelawanLayanan::nomorSah($nomor)) {
                continue;
            }
            $sisaBaris[] = [
                'user_id' => User::factory()->create()->id,
                'nomor' => $nomor,
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        foreach (array_chunk($sisaBaris, 200) as $potongan) {
            DB::table('relawan')->insert($potongan);
        }

        $this->assertNull($layanan->saranNomor());
    }

    public function test_ubah_hapus_draf_dan_verifikasi_mengunci(): void
    {
        $this->siapkanPenggunaPeran();
        $layanan = app(RelawanLayanan::class);

        $calon1 = User::factory()->create(['name' => 'Calon Ubah Satu']);
        $calon2 = User::factory()->create(['name' => 'Calon Ubah Dua']);
        $calon3 = User::factory()->create(['name' => 'Calon Ubah Tiga']);

        $draf = $layanan->simpanDraf([
            ['user_id' => $calon1->id, 'nomor' => 6],
        ], $this->sekretariat)->firstOrFail();

        $diubah = $layanan->ubahDraf($draf, $calon2->id, 14, $this->bendahara);
        $this->assertSame($calon2->id, $diubah->user_id);
        $this->assertSame(14, $diubah->nomor);
        $this->assertTrue($diubah->isDraf());

        // Nomor 6 yang dilepas dari ubahDraf sekarang bisa dipakai lagi.
        $drafLain = $layanan->simpanDraf([
            ['user_id' => $calon1->id, 'nomor' => 6],
        ], $this->sekretariat)->firstOrFail();

        // Hapus draf membebaskan nomor dan user-nya.
        $layanan->hapusDraf($drafLain, $this->sekretariat);
        $this->assertNull(Relawan::query()->find($drafLain->id));

        $drafBaru = $layanan->simpanDraf([
            ['user_id' => $calon1->id, 'nomor' => 6],
        ], $this->sekretariat)->firstOrFail();

        // Verifikasi mengunci, mengaktifkan, dan mencatat verifikator.
        $jumlah = $layanan->verifikasi([$diubah->id, $drafBaru->id], $this->sekretariat);
        $this->assertSame(2, $jumlah);

        $diubah->refresh();
        $this->assertFalse($diubah->isDraf());
        $this->assertTrue($diubah->aktif);
        $this->assertNotNull($diubah->diverifikasi_at);
        $this->assertSame($this->sekretariat->id, $diubah->diverifikasi_oleh);

        // Verifikasi ulang bersamaan tidak menimpa atau menghitung ulang.
        $this->assertSame(0, $layanan->verifikasi([$diubah->id], $this->bendahara));
        $this->assertSame($this->sekretariat->id, $diubah->fresh()->diverifikasi_oleh);

        // Terverifikasi tidak bisa diubah atau dihapus.
        try {
            $layanan->ubahDraf($diubah, $calon3->id, 19, $this->bendahara);
            $this->fail('Relawan terverifikasi tidak boleh diubah.');
        } catch (RelawanException $e) {
            $this->assertSame('Relawan yang sudah diverifikasi tidak bisa diubah atau dihapus.', $e->getMessage());
        }

        try {
            $layanan->hapusDraf($diubah, $this->bendahara);
            $this->fail('Relawan terverifikasi tidak boleh dihapus.');
        } catch (RelawanException $e) {
            $this->assertSame('Relawan yang sudah diverifikasi tidak bisa diubah atau dihapus.', $e->getMessage());
        }

        $this->assertSame($calon2->id, $diubah->fresh()->user_id);
        $this->assertSame(14, $diubah->fresh()->nomor);
    }

    public function test_draf_tidak_tercatat_dari_ekor_tidak_muncul_di_opsi_dan_tidak_bisa_buka_halaman_relawan(): void
    {
        $this->siapkanPenggunaPeran();
        Setting::put('relawan.aktif', true);
        config(['qris.gerbang' => 'tiruan']);

        $pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $bsi = Rekening::create([
            'nama' => 'BSI Uji Relawan',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7001234567',
            'aktif' => true,
        ]);
        $pemasukan = $this->kategori('Pemasukan Umum', JenisKategori::Pemasukan);
        Setting::put('qris.rekening_id', $bsi->id);
        Setting::put('qris.kategori_id', $pemasukan->id);

        $calonDraf = User::factory()->create(['name' => 'Calon Draf Enam']);
        $layanan = app(RelawanLayanan::class);
        $draf = $layanan->simpanDraf([
            ['user_id' => $calonDraf->id, 'nomor' => 6],
        ], $this->sekretariat)->firstOrFail();

        // Sekalipun kolom aktif bernilai true di DB, status Draf tidak pernah berfungsi sebagai relawan.
        DB::table('relawan')->where('id', $draf->id)->update(['aktif' => true]);
        $draf->refresh();

        $this->assertNull($layanan->cocokkanEkor(100_006));
        $this->assertSame([], RelawanLayanan::opsiRelawanAktif());

        $this->actingAs($calonDraf);
        $this->assertFalse(HalamanRelawan::canAccess());
        $this->assertFalse(RelawanSaya::canView());
        $this->get(HalamanRelawan::getUrl())->assertForbidden();
        $this->actingAs($calonDraf)->get('/dashboard')->assertOk()->assertDontSeeLivewire(RelawanSaya::class);

        $penyumbang = User::factory()->create();
        $qris = app(SedekahQrisLayanan::class);
        $sedekahSebelum = $qris->buat($penyumbang, $pembangunan->id, 100_006, false);
        $qris->lunasi($sedekahSebelum, 'bsi');

        $transaksiManual = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-30',
            'kategori_id' => $pemasukan->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $bsi->id,
            'nominal' => 250_006,
            'keterangan' => 'Transfer Pembangunan berekor 006 saat draf',
        ], $this->bendahara);

        Livewire::actingAs($this->bendahara)
            ->test(ListTransaksi::class)
            ->assertTableColumnStateSet('relawan', null, record: $transaksiManual)
            ->mountAction(TestAction::make('catatRelawan')->table($transaksiManual))
            ->assertSchemaStateSet(['relawan_id' => null]);

        try {
            $layanan->catatUntuk($transaksiManual, $draf, JalurSumbangan::Transfer, $this->bendahara);
            $this->fail('Mencatat sumbangan untuk draf seharusnya ditolak.');
        } catch (RelawanException) {
        }

        try {
            app(RekapQrisLayanan::class)->simpan(
                '2026-11-28',
                '2026-11-29',
                300_000,
                $pembangunan->id,
                $this->bendahara,
                [['nominal' => 100_006, 'relawan_id' => $draf->id]],
            );
            $this->fail('Rekap QRIS ke relawan draf seharusnya ditolak.');
        } catch (RelawanException) {
        }

        $this->assertSame(0, SumbanganRelawan::query()->count());

        // Setelah diverifikasi, relawan 006 aktif dan ekor 006 tercatat.
        $layanan->verifikasi([$draf->id], $this->sekretariat);

        $cocok = $layanan->cocokkanEkor(100_006);
        $this->assertNotNull($cocok);
        $this->assertTrue($cocok->is($draf));
        $this->assertArrayHasKey($draf->id, RelawanLayanan::opsiRelawanAktif());

        $this->actingAs($calonDraf);
        $this->assertTrue(HalamanRelawan::canAccess());
        $this->assertTrue(RelawanSaya::canView());
        $this->get(HalamanRelawan::getUrl())->assertOk()->assertSee('Relawan 006');

        $sedekahSesudah = $qris->buat($penyumbang, $pembangunan->id, 100_006, false);
        $qris->lunasi($sedekahSesudah, 'bsi');

        $this->assertSame(1, SumbanganRelawan::query()->count());
        $this->assertSame($draf->id, SumbanganRelawan::query()->firstOrFail()->relawan_id);
    }

    public function test_pilihan_jamaah_hanya_data_diri_lengkap_belum_relawan_maks_50(): void
    {
        $this->siapkanPenggunaPeran();
        $layanan = app(RelawanLayanan::class);

        $tidakLengkap = User::factory()->tanpaDataDiri()->create(['name' => 'Ahmad Tanpa Jamaah']);
        $sudahRelawan = User::factory()->tanpaDataDiri()->create(['name' => 'Google Ahmad Relawan']);
        Jamaah::factory()->create([
            'user_id' => $sudahRelawan->id,
            'nama' => 'Ahmad Sudah Relawan',
            'alamat' => 'c5/10',
        ]);
        $layanan->simpanDraf([
            ['user_id' => $sudahRelawan->id, 'nomor' => 6],
        ], $this->sekretariat);

        $kandidat = User::factory()->tanpaDataDiri()->create(['name' => 'Google Kandidat']);
        Jamaah::factory()->create([
            'user_id' => $kandidat->id,
            'nama' => 'ahmad fauzi',
            'alamat' => 'c5/55',
        ]);

        $opsi = RelawanLayanan::pilihanJamaah('ahmad');
        $this->assertSame([
            $kandidat->id => 'Ahmad Fauzi — Bukit Palma Blok C5 No. 55',
        ], $opsi);
        $this->assertArrayNotHasKey($tidakLengkap->id, $opsi);
        $this->assertArrayNotHasKey($sudahRelawan->id, $opsi);

        for ($i = 1; $i <= 55; $i++) {
            $u = User::factory()->tanpaDataDiri()->create();
            Jamaah::factory()->create([
                'user_id' => $u->id,
                'nama' => sprintf('Jamaah Uji %02d', $i),
                'alamat' => "Bukit Palma Blok B1 No. {$i}",
            ]);
        }

        $this->assertCount(50, RelawanLayanan::pilihanJamaah('Jamaah Uji'));
        $this->assertCount(50, RelawanLayanan::pilihanJamaah(''));
    }

    public function test_policy_sekretariat_dan_bendahara(): void
    {
        $this->siapkanPenggunaPeran();
        $layanan = app(RelawanLayanan::class);
        $userDraf = User::factory()->create();
        $userTerverifikasi = User::factory()->create();

        $draf = $layanan->simpanDraf([['user_id' => $userDraf->id, 'nomor' => 6]], $this->sekretariat)->firstOrFail();
        $terverifikasi = $layanan->simpanDraf([['user_id' => $userTerverifikasi->id, 'nomor' => 7]], $this->sekretariat)->firstOrFail();
        $layanan->verifikasi([$terverifikasi->id], $this->sekretariat);
        $terverifikasi->refresh();

        foreach ([$this->bendahara, $this->sekretariat] as $pengelola) {
            $this->assertTrue(Gate::forUser($pengelola)->allows('viewAny', Relawan::class));
            $this->assertTrue(Gate::forUser($pengelola)->allows('view', $draf));
            $this->assertTrue(Gate::forUser($pengelola)->allows('daftar', Relawan::class));
            $this->assertTrue(Gate::forUser($pengelola)->allows('verifikasi', Relawan::class));
            $this->assertTrue(Gate::forUser($pengelola)->allows('verifikasi', $draf));
            $this->assertFalse(Gate::forUser($pengelola)->allows('verifikasi', $terverifikasi));
            $this->assertFalse(Gate::forUser($pengelola)->allows('aturAktif', $draf));
            $this->assertTrue(Gate::forUser($pengelola)->allows('aturAktif', $terverifikasi));
        }

        foreach ([$this->stafKeuangan, $this->pimpinan] as $pemantau) {
            $this->assertTrue(Gate::forUser($pemantau)->allows('viewAny', Relawan::class));
            $this->assertTrue(Gate::forUser($pemantau)->allows('view', $draf));
            $this->assertFalse(Gate::forUser($pemantau)->allows('daftar', Relawan::class));
            $this->assertFalse(Gate::forUser($pemantau)->allows('verifikasi', $draf));
            $this->assertFalse(Gate::forUser($pemantau)->allows('aturAktif', $terverifikasi));
        }

        $this->assertFalse(Gate::forUser($this->admin)->allows('viewAny', Relawan::class));

        // Sekretariat tidak bisa menyetujui pencairan atau memutuskan klaim.
        $this->assertFalse(Gate::forUser($this->sekretariat)->allows('viewAny', PengajuanPencairan::class));
        $this->assertFalse(Gate::forUser($this->sekretariat)->allows('viewAny', KlaimRelawan::class));
    }

    public function test_migrasi_mengisi_diverifikasi_at_baris_lama(): void
    {
        $this->assertTrue(Schema::hasColumns('relawan', ['diverifikasi_at', 'diverifikasi_oleh']));

        $migrasi = require database_path('migrations/2026_11_30_000015_add_verifikasi_to_relawan.php');
        $migrasi->down();

        $userId = null;
        $relawanId = null;

        try {
            $waktuLama = '2026-11-20 08:45:00';
            $userId = DB::table('users')->insertGetId([
                'name' => 'Relawan Migrasi Uji',
                'email' => 'migrasi-relawan-uji@example.test',
                'roles' => '[]',
                'created_at' => $waktuLama,
                'updated_at' => $waktuLama,
            ]);
            $relawanId = DB::table('relawan')->insertGetId([
                'nomor' => 3,
                'user_id' => $userId,
                'aktif' => true,
                'created_at' => $waktuLama,
                'updated_at' => $waktuLama,
            ]);

            $migrasi->up();

            $baris = DB::table('relawan')->where('id', $relawanId)->first();
            $this->assertNotNull($baris);
            $this->assertSame($waktuLama, $baris->diverifikasi_at);
            $this->assertNull($baris->diverifikasi_oleh);
            $this->assertSame($waktuLama, $baris->updated_at);
        } finally {
            if (! Schema::hasColumn('relawan', 'diverifikasi_at')) {
                $migrasi->up();
            }

            if ($relawanId !== null) {
                DB::table('relawan')->where('id', $relawanId)->delete();
            }

            if ($userId !== null) {
                DB::table('users')->where('id', $userId)->delete();
            }
        }
    }
}

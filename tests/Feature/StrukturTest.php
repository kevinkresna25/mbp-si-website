<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Exceptions\KontenException;
use App\Filament\Resources\Unit\Pages\CreateUnit;
use App\Filament\Resources\Unit\Pages\EditUnit;
use App\Filament\Resources\Unit\Pages\ListUnit;
use App\Filament\Resources\Unit\UnitResource;
use App\Models\AnggotaUnit;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Support\Struktur;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class StrukturTest extends TestCase
{
    use RefreshDatabase;

    private User $sekretariat;

    private User $pimpinan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();
        $this->pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
    }

    public function test_skema_dan_sekretariat_membuat_mengubah_dan_mengurutkan_unit_serta_anggota(): void
    {
        $this->assertTrue(Schema::hasTable('unit'));
        $this->assertTrue(Schema::hasTable('anggota_unit'));

        foreach (['id', 'parent_id', 'nama', 'urutan', 'created_at', 'updated_at'] as $kolom) {
            $this->assertContains($kolom, Schema::getColumnListing('unit'));
        }

        foreach (['id', 'unit_id', 'nama', 'jabatan', 'urutan', 'created_at', 'updated_at'] as $kolom) {
            $this->assertContains($kolom, Schema::getColumnListing('anggota_unit'));
        }

        $this->assertSame('Konten', UnitResource::getNavigationGroup());
        $this->assertSame('Struktur Organisasi', UnitResource::getNavigationLabel());
        $this->assertSame('Unit', UnitResource::getModelLabel());
        $this->assertSame('organization-units', UnitResource::getSlug());
        $this->assertArrayHasKey('index', UnitResource::getPages());
        $this->assertArrayHasKey('create', UnitResource::getPages());
        $this->assertArrayHasKey('edit', UnitResource::getPages());
        $this->assertArrayNotHasKey('view', UnitResource::getPages());

        $this->actingAs($this->sekretariat)
            ->get(UnitResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Struktur Organisasi');

        $this->actingAs($this->sekretariat)
            ->get(UnitResource::getUrl('create'))
            ->assertOk();

        $undoRepeaterFake = Repeater::fake();

        try {
            Livewire::actingAs($this->sekretariat)
                ->test(CreateUnit::class)
                ->fillForm([
                    'nama' => '  Dewan Pembina  ',
                    'parent_id' => null,
                    'anggota' => [
                        [
                            'jabatan' => '  Ketua Dewan  ',
                            'nama' => '  Budi Santoso  ',
                        ],
                    ],
                ])
                ->call('create')
                ->assertHasNoFormErrors()
                ->assertNotified()
                ->assertRedirect();

            $dewan = Unit::query()->where('nama', 'Dewan Pembina')->firstOrFail();
            $this->assertNull($dewan->parent_id);
            $this->assertSame(1, $dewan->urutan);
            $this->assertCount(1, $dewan->anggota);
            $this->assertSame('Ketua Dewan', $dewan->anggota[0]->jabatan);
            $this->assertSame('Budi Santoso', $dewan->anggota[0]->nama);

            Livewire::actingAs($this->sekretariat)
                ->test(CreateUnit::class)
                ->fillForm([
                    'nama' => 'Departemen Dakwah',
                    'parent_id' => $dewan->id,
                    'anggota' => [
                        [
                            'jabatan' => 'Koordinator',
                            'nama' => 'Ahmad Fauzi',
                        ],
                        [
                            'jabatan' => 'Wakil Koordinator',
                            'nama' => '   ',
                        ],
                        [
                            'jabatan' => 'Sekretaris',
                            'nama' => 'Siti Aminah',
                        ],
                    ],
                ])
                ->call('create')
                ->assertHasNoFormErrors()
                ->assertNotified();

            $departemen = Unit::query()->where('nama', 'Departemen Dakwah')->firstOrFail();
            $this->assertSame($dewan->id, $departemen->parent_id);

            $anggotaAwal = $departemen->anggota()->get();
            $this->assertCount(3, $anggotaAwal);
            $this->assertSame(['Koordinator', 'Wakil Koordinator', 'Sekretaris'], $anggotaAwal->pluck('jabatan')->all());
            $this->assertNull($anggotaAwal[1]->nama);

            // Ubah urutan anggota lewat EditUnit (Repeater orderColumn).
            Livewire::actingAs($this->sekretariat)
                ->test(EditUnit::class, ['record' => $departemen->getRouteKey()])
                ->fillForm([
                    'nama' => 'Departemen Dakwah',
                    'parent_id' => $dewan->id,
                    'anggota' => [
                        [
                            'jabatan' => 'Sekretaris',
                            'nama' => 'Siti Aminah',
                        ],
                        [
                            'jabatan' => 'Koordinator',
                            'nama' => 'Ahmad Fauzi',
                        ],
                    ],
                ])
                ->call('save')
                ->assertHasNoFormErrors()
                ->assertNotified();

            $anggotaSesudah = $departemen->anggota()->get();
            $this->assertCount(2, $anggotaSesudah);
            $this->assertSame(['Sekretaris', 'Koordinator'], $anggotaSesudah->pluck('jabatan')->all());
            $this->assertLessThan($anggotaSesudah[1]->urutan, $anggotaSesudah[0]->urutan);
        } finally {
            $undoRepeaterFake();
        }

        Livewire::actingAs($this->sekretariat)
            ->test(ListUnit::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$dewan, $departemen]);
    }

    public function test_siklus_induk_ditolak_di_form_dan_model(): void
    {
        $induk = Unit::create(['nama' => 'Dewan Pengurus', 'urutan' => 1]);
        $anak = Unit::create(['nama' => 'Departemen Sosial', 'parent_id' => $induk->id, 'urutan' => 1]);
        $cucu = Unit::create(['nama' => 'Biro Santunan', 'parent_id' => $anak->id, 'urutan' => 1]);

        // Diri sendiri, anak langsung, dan cucu tidak boleh menjadi Unit induk.
        foreach ([$induk->id, $anak->id, $cucu->id] as $calonIndukSalah) {
            Livewire::actingAs($this->sekretariat)
                ->test(EditUnit::class, ['record' => $induk->getRouteKey()])
                ->fillForm([
                    'nama' => $induk->nama,
                    'parent_id' => $calonIndukSalah,
                ])
                ->call('save')
                ->assertHasFormErrors(['parent_id'])
                ->assertSee('Unit induk tidak boleh dirinya sendiri atau Unit di bawahnya.');

            $this->assertNull($induk->fresh()->parent_id);

            try {
                $induk->update(['parent_id' => $calonIndukSalah]);
                $this->fail('Siklus Unit induk harus ditolak di model.');
            } catch (KontenException $e) {
                $this->assertSame('Unit induk tidak boleh dirinya sendiri atau Unit di bawahnya.', $e->getMessage());
            }

            $this->assertNull($induk->fresh()->parent_id);
        }

        // Memindahkan cucu langsung ke bawah induk (tanpa siklus) diizinkan.
        Livewire::actingAs($this->sekretariat)
            ->test(EditUnit::class, ['record' => $cucu->getRouteKey()])
            ->fillForm([
                'nama' => $cucu->nama,
                'parent_id' => $induk->id,
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame($induk->id, $cucu->fresh()->parent_id);
    }

    public function test_hapus_unit_ber_anak_ditolak_dan_unit_tanpa_anak_bisa_dihapus(): void
    {
        $induk = Unit::create(['nama' => 'Departemen Pendidikan', 'urutan' => 1]);
        $anak = Unit::create(['nama' => 'Biro TPA', 'parent_id' => $induk->id, 'urutan' => 1]);
        $anggotaInduk = AnggotaUnit::create([
            'unit_id' => $induk->id,
            'jabatan' => 'Ketua',
            'nama' => 'Budi Santoso',
            'urutan' => 1,
        ]);

        // Dari tabel dan halaman Edit, tombol Hapus Unit yang masih punya Unit di bawahnya nonaktif dan tidak menghapus data.
        Livewire::actingAs($this->sekretariat)
            ->test(ListUnit::class)
            ->assertActionVisible(TestAction::make('delete')->table($induk))
            ->assertActionDisabled(TestAction::make('delete')->table($induk))
            ->callTableAction(DeleteAction::class, $induk);

        $this->assertDatabaseHas('unit', ['id' => $induk->id]);

        Livewire::actingAs($this->sekretariat)
            ->test(EditUnit::class, ['record' => $induk->getRouteKey()])
            ->assertActionVisible('delete')
            ->assertActionDisabled('delete')
            ->callAction(DeleteAction::class);

        $this->assertDatabaseHas('unit', ['id' => $induk->id]);

        try {
            $induk->delete();
            $this->fail('Unit yang punya anak tidak boleh dihapus.');
        } catch (KontenException $e) {
            $this->assertSame('Hapus atau pindahkan Unit di bawahnya dulu.', $e->getMessage());
        }

        $this->assertDatabaseHas('unit', ['id' => $induk->id]);

        // Setelah Unit anak dihapus, Unit induk dapat dihapus dan anggotanya ikut terhapus (cascade).
        Livewire::actingAs($this->sekretariat)
            ->test(ListUnit::class)
            ->mountAction(TestAction::make('delete')->table($anak))
            ->callMountedAction()
            ->assertNotified();

        $this->assertDatabaseMissing('unit', ['id' => $anak->id]);

        Livewire::actingAs($this->sekretariat)
            ->test(EditUnit::class, ['record' => $induk->getRouteKey()])
            ->callAction(DeleteAction::class)
            ->assertNotified()
            ->assertRedirect();

        $this->assertDatabaseMissing('unit', ['id' => $induk->id]);
        $this->assertDatabaseMissing('anggota_unit', ['id' => $anggotaInduk->id]);
    }

    public function test_ubah_periode_hanya_sekretariat_dan_maksimal_40_huruf(): void
    {
        $this->assertNull(Struktur::periode());

        // Melebihi 40 huruf ditolak di form dan layanan.
        Livewire::actingAs($this->sekretariat)
            ->test(ListUnit::class)
            ->mountAction('ubahPeriode')
            ->fillForm(['periode' => str_repeat('a', 41)])
            ->callMountedAction()
            ->assertHasFormErrors(['periode']);

        $this->assertNull(Struktur::periode());

        try {
            Struktur::simpanPeriode(str_repeat('b', 41), $this->sekretariat);
            $this->fail('Periode lebih dari 40 huruf harus ditolak.');
        } catch (KontenException) {
            $this->addToAssertionCount(1);
        }

        // Periode valid tersimpan rapi di Setting struktur.periode.
        Livewire::actingAs($this->sekretariat)
            ->test(ListUnit::class)
            ->mountAction('ubahPeriode')
            ->fillForm(['periode' => '  2026–2029  '])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame('2026–2029', Setting::get('struktur.periode'));
        $this->assertSame('2026–2029', Struktur::periode());

        // Tepat 40 huruf diterima, dan mengosongkan menghapus nilai periode.
        Struktur::simpanPeriode(str_repeat('p', 40), $this->sekretariat);
        $this->assertSame(str_repeat('p', 40), Struktur::periode());

        Livewire::actingAs($this->sekretariat)
            ->test(ListUnit::class)
            ->mountAction('ubahPeriode')
            ->assertSchemaStateSet(['periode' => str_repeat('p', 40)])
            ->fillForm(['periode' => '   '])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $this->assertNull(Struktur::periode());

        // Pimpinan tidak boleh mengubah periode.
        Livewire::actingAs($this->pimpinan)
            ->test(ListUnit::class)
            ->assertActionHidden('ubahPeriode');

        try {
            Struktur::simpanPeriode('2026–2029', $this->pimpinan);
            $this->fail('Pimpinan tidak boleh mengubah periode.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_ubah_periode_memakai_ability_ubah_periode_bukan_create(): void
    {
        $tolakCreate = true;
        $tolakUbahPeriode = false;

        Gate::before(function (User $user, string $ability) use (&$tolakCreate, &$tolakUbahPeriode): ?bool {
            if ($tolakCreate && $ability === 'create') {
                return false;
            }

            if ($tolakUbahPeriode && $ability === 'ubahPeriode') {
                return false;
            }

            return null;
        });

        try {
            // Ability create ditolak tidak menghalangi aksi ubahPeriode maupun Struktur::simpanPeriode.
            Livewire::actingAs($this->sekretariat)
                ->test(ListUnit::class)
                ->assertActionHidden('create')
                ->assertActionVisible('ubahPeriode')
                ->mountAction('ubahPeriode')
                ->fillForm(['periode' => '2027–2030'])
                ->callMountedAction()
                ->assertHasNoFormErrors();

            $this->assertSame('2027–2030', Struktur::periode());

            Struktur::simpanPeriode('2028–2031', $this->sekretariat);
            $this->assertSame('2028–2031', Struktur::periode());

            // Ability ubahPeriode ditolak lewat Gate menyembunyikan aksi dan menolak simpanPeriode walau Sekretariat.
            $tolakCreate = false;
            $tolakUbahPeriode = true;

            Livewire::actingAs($this->sekretariat)
                ->test(ListUnit::class)
                ->assertActionVisible('create')
                ->assertActionHidden('ubahPeriode');

            try {
                Struktur::simpanPeriode('2029–2032', $this->sekretariat);
                $this->fail('Struktur::simpanPeriode harus mengikuti Gate ability ubahPeriode.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }

            $this->assertSame('2028–2031', Struktur::periode());
        } finally {
            $tolakCreate = false;
            $tolakUbahPeriode = false;
        }
    }

    public function test_akses_peran_dan_policy_unit(): void
    {
        $unit = Unit::create(['nama' => 'Bidang Ibadah', 'urutan' => 1]);

        $this->assertTrue(Gate::forUser($this->sekretariat)->allows('viewAny', Unit::class));
        $this->assertTrue(Gate::forUser($this->sekretariat)->allows('view', $unit));
        $this->assertTrue(Gate::forUser($this->sekretariat)->allows('create', Unit::class));
        $this->assertTrue(Gate::forUser($this->sekretariat)->allows('update', $unit));
        $this->assertTrue(Gate::forUser($this->sekretariat)->allows('delete', $unit));
        $this->assertTrue(Gate::forUser($this->sekretariat)->allows('ubahPeriode', Unit::class));
        $this->assertFalse(Gate::forUser($this->sekretariat)->allows('deleteAny', Unit::class));

        // Pimpinan hanya bisa melihat.
        $this->assertTrue(Gate::forUser($this->pimpinan)->allows('viewAny', Unit::class));
        $this->assertTrue(Gate::forUser($this->pimpinan)->allows('view', $unit));
        $this->assertFalse(Gate::forUser($this->pimpinan)->allows('create', Unit::class));
        $this->assertFalse(Gate::forUser($this->pimpinan)->allows('update', $unit));
        $this->assertFalse(Gate::forUser($this->pimpinan)->allows('delete', $unit));
        $this->assertFalse(Gate::forUser($this->pimpinan)->allows('ubahPeriode', Unit::class));
        $this->assertFalse(Gate::forUser($this->pimpinan)->allows('deleteAny', Unit::class));

        $this->actingAs($this->pimpinan)
            ->get(UnitResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Bidang Ibadah');

        $this->actingAs($this->pimpinan)->get(UnitResource::getUrl('create'))->assertForbidden();
        $this->actingAs($this->pimpinan)->get(UnitResource::getUrl('edit', ['record' => $unit]))->assertForbidden();

        Livewire::actingAs($this->pimpinan)
            ->test(ListUnit::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$unit])
            ->assertActionHidden('create')
            ->assertActionHidden('ubahPeriode')
            ->assertActionHidden(TestAction::make('edit')->table($unit))
            ->assertActionHidden(TestAction::make('delete')->table($unit));

        Livewire::actingAs($this->pimpinan)->test(CreateUnit::class)->assertForbidden();
        Livewire::actingAs($this->pimpinan)->test(EditUnit::class, ['record' => $unit->getRouteKey()])->assertForbidden();

        // Peran lain (termasuk Publikasi) dan Jamaah biasa mendapat 403.
        $penggunaDitolak = [
            User::factory()->withRoles(Role::Publikasi)->create(),
            User::factory()->withRoles(Role::Admin)->create(),
            User::factory()->withRoles(Role::Bendahara)->create(),
            User::factory()->withRoles(Role::StafKeuangan)->create(),
            User::factory()->withRoles(Role::PanitiaZakat)->create(),
            User::factory()->withRoles(Role::DataJamaah)->create(),
            User::factory()->withRoles(Role::Inventaris)->create(),
            User::factory()->create(),
        ];

        foreach ($penggunaDitolak as $pengguna) {
            $this->assertFalse(Gate::forUser($pengguna)->allows('viewAny', Unit::class));
            $this->assertFalse(Gate::forUser($pengguna)->allows('view', $unit));
            $this->assertFalse(Gate::forUser($pengguna)->allows('create', Unit::class));
            $this->assertFalse(Gate::forUser($pengguna)->allows('update', $unit));
            $this->assertFalse(Gate::forUser($pengguna)->allows('delete', $unit));
            $this->assertFalse(Gate::forUser($pengguna)->allows('ubahPeriode', Unit::class));

            $this->actingAs($pengguna)->get(UnitResource::getUrl('index'))->assertForbidden();
            $this->actingAs($pengguna)->get(UnitResource::getUrl('create'))->assertForbidden();
            $this->actingAs($pengguna)->get(UnitResource::getUrl('edit', ['record' => $unit]))->assertForbidden();

            Livewire::actingAs($pengguna)->test(ListUnit::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(CreateUnit::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(EditUnit::class, ['record' => $unit->getRouteKey()])->assertForbidden();
        }
    }

    public function test_pohon_urutan_kursi_kosong_unit_kosong_dan_jumlah_query_tetap(): void
    {
        $dewanKedua = Unit::create(['nama' => 'Dewan Kedua', 'urutan' => 2]);
        $dewanPertama = Unit::create(['nama' => 'Dewan Pertama', 'urutan' => 1]);
        $dewanSamaUrutanLebihAkhirId = Unit::create(['nama' => 'Dewan Pertama B', 'urutan' => 1]);

        AnggotaUnit::create(['unit_id' => $dewanPertama->id, 'jabatan' => 'Anggota 2', 'nama' => 'Nama 2', 'urutan' => 2]);
        AnggotaUnit::create(['unit_id' => $dewanPertama->id, 'jabatan' => 'Anggota 1', 'nama' => 'Nama 1', 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $dewanPertama->id, 'jabatan' => 'Anggota 1B', 'nama' => 'Nama 1B', 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $dewanPertama->id, 'jabatan' => 'Kursi Kosong Null', 'nama' => null, 'urutan' => 0]);
        AnggotaUnit::create(['unit_id' => $dewanPertama->id, 'jabatan' => 'Kursi Kosong Spasi', 'nama' => '   ', 'urutan' => 0]);

        AnggotaUnit::create(['unit_id' => $dewanKedua->id, 'jabatan' => 'Ketua Dua', 'nama' => 'Nama Dua', 'urutan' => 1]);

        // Unit tanpa anggota langsung tetapi punya anak tampil harus tetap tampil.
        $indukTanpaAnggotaTapiAnakTampil = Unit::create(['nama' => 'Departemen Induk', 'urutan' => 3]);
        $anakTampil = Unit::create(['nama' => 'Biro Tampil', 'parent_id' => $indukTanpaAnggotaTapiAnakTampil->id, 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $anakTampil->id, 'jabatan' => 'PJ Biro', 'nama' => 'Pengurus Biro', 'urutan' => 1]);

        // Unit yang hanya punya kursi kosong atau anak yang semuanya kosong dibuang.
        $unitHanyaKursiKosong = Unit::create(['nama' => 'Unit Kursi Kosong', 'urutan' => 4]);
        AnggotaUnit::create(['unit_id' => $unitHanyaKursiKosong->id, 'jabatan' => 'Kursi Saja', 'nama' => null, 'urutan' => 1]);

        $unitIndukKosongTotal = Unit::create(['nama' => 'Departemen Kosong', 'urutan' => 5]);
        $unitAnakKosongTotal = Unit::create(['nama' => 'Biro Kosong', 'parent_id' => $unitIndukKosongTotal->id, 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $unitAnakKosongTotal->id, 'jabatan' => 'Lowong', 'nama' => '', 'urutan' => 1]);

        // Dewan Pertama B tidak punya anggota -> ikut dibuang.
        $this->assertGreaterThan($dewanPertama->id, $dewanSamaUrutanLebihAkhirId->id);

        // Bila Dewan Pertama B diberi anggota, urutannya sesudah Dewan Pertama (karena id lebih besar pada urutan=1) dan sebelum Dewan Kedua.
        AnggotaUnit::create(['unit_id' => $dewanSamaUrutanLebihAkhirId->id, 'jabatan' => 'Ketua B', 'nama' => 'Nama B', 'urutan' => 1]);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $pohonAwal = Struktur::pohon();
        $queryAwal = DB::getQueryLog();

        DB::disableQueryLog();

        $this->assertCount(2, $queryAwal);
        $this->assertSame(
            ['Dewan Pertama', 'Dewan Pertama B', 'Dewan Kedua', 'Departemen Induk'],
            array_column($pohonAwal, 'nama'),
        );

        $this->assertSame(
            [
                ['jabatan' => 'Anggota 1', 'nama' => 'Nama 1'],
                ['jabatan' => 'Anggota 1B', 'nama' => 'Nama 1B'],
                ['jabatan' => 'Anggota 2', 'nama' => 'Nama 2'],
            ],
            array_map(
                fn (array $a): array => ['jabatan' => $a['jabatan'], 'nama' => $a['nama']],
                $pohonAwal[0]['anggota'],
            ),
        );

        $this->assertSame('Biro Tampil', $pohonAwal[3]['turunan'][0]['nama']);

        // Tambah banyak Unit bertingkat dan anggota; jumlah query tetap 2.
        $parentDinamis = $anakTampil;
        for ($i = 1; $i <= 12; $i++) {
            $baru = Unit::create([
                'nama' => "Unit Tambahan {$i}",
                'parent_id' => $i % 3 === 0 ? $parentDinamis->id : null,
                'urutan' => 10 + $i,
            ]);
            AnggotaUnit::create([
                'unit_id' => $baru->id,
                'jabatan' => "Jabatan {$i}",
                'nama' => "Pengurus {$i}",
                'urutan' => 1,
            ]);
            $parentDinamis = $baru;
        }

        DB::enableQueryLog();
        DB::flushQueryLog();

        $pohonBanyak = Struktur::pohon();
        $queryBanyak = DB::getQueryLog();

        DB::disableQueryLog();

        $this->assertCount(2, $queryBanyak);
        $this->assertGreaterThan(count($pohonAwal), count($pohonBanyak));
    }

    public function test_halaman_publik_struktur_kosong_bertingkat_heading_dan_periode(): void
    {
        $this->assertSame(url('/organization'), route('struktur'));

        // Keadaan kosong (termasuk bila hanya ada Unit kosong / kursi kosong).
        $unitKosong = Unit::create(['nama' => 'Unit Belum Terisi', 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $unitKosong->id, 'jabatan' => 'Jabatan Kosong', 'nama' => null, 'urutan' => 1]);

        $kosong = $this->get(route('struktur'));
        $kosong->assertOk()
            ->assertSee('<title>Struktur Organisasi — Masjid Bukit Palma</title>', false)
            ->assertSee('Struktur Organisasi')
            ->assertSee('Susunan pengurus belum diisi.')
            ->assertDontSee('Unit Belum Terisi')
            ->assertDontSee('Jabatan Kosong');

        // Pohon 6 tingkat untuk memeriksa indentasi sampai tingkat 5, heading h2/h3/h4, dan nama induk kecil pada tingkat >= 4.
        Setting::put('struktur.periode', '2026–2029');

        $tingkat1 = Unit::create(['nama' => 'Dewan Harian', 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $tingkat1->id, 'jabatan' => 'Ketua Umum', 'nama' => 'Ahmad Fauzi', 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $tingkat1->id, 'jabatan' => 'Bendahara Kosong', 'nama' => null, 'urutan' => 2]);

        $tingkat2 = Unit::create(['nama' => 'Departemen Dakwah', 'parent_id' => $tingkat1->id, 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $tingkat2->id, 'jabatan' => 'Koordinator', 'nama' => 'Budi Santoso', 'urutan' => 1]);

        $tingkat3 = Unit::create(['nama' => 'Biro Kajian', 'parent_id' => $tingkat2->id, 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $tingkat3->id, 'jabatan' => 'PJ Kajian', 'nama' => 'Siti Aminah', 'urutan' => 1]);

        $tingkat4 = Unit::create(['nama' => 'Sie Perlengkapan', 'parent_id' => $tingkat3->id, 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $tingkat4->id, 'jabatan' => 'Anggota Sie', 'nama' => 'Hendra Wijaya', 'urutan' => 1]);

        $tingkat5 = Unit::create(['nama' => 'Tim Audio', 'parent_id' => $tingkat4->id, 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $tingkat5->id, 'jabatan' => 'Operator', 'nama' => 'Rizky Pratama', 'urutan' => 1]);

        $tingkat6 = Unit::create(['nama' => 'Sub Audio Masjid', 'parent_id' => $tingkat5->id, 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $tingkat6->id, 'jabatan' => 'Asisten', 'nama' => 'Dian Saputra', 'urutan' => 1]);

        $response = $this->get(route('struktur'));
        $response->assertOk()
            ->assertSee('Struktur Organisasi')
            ->assertSee('2026–2029')
            ->assertSee('Ketua Umum — Ahmad Fauzi')
            ->assertSee('Koordinator — Budi Santoso')
            ->assertSee('PJ Kajian — Siti Aminah')
            ->assertSee('Anggota Sie — Hendra Wijaya')
            ->assertSee('Operator — Rizky Pratama')
            ->assertSee('Asisten — Dian Saputra')
            ->assertDontSee('Susunan pengurus belum diisi.')
            ->assertDontSee('Bendahara Kosong')
            ->assertDontSee('Unit Belum Terisi');

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<h1\b[^>]*>\s*Struktur Organisasi\s*<\/h1>/', $html);
        $this->assertMatchesRegularExpression('/<h2\b[^>]*>.*?Dewan Harian\s*<\/h2>/s', $html);
        $this->assertMatchesRegularExpression('/<h3\b[^>]*>\s*Departemen Dakwah\s*<\/h3>/', $html);
        $this->assertMatchesRegularExpression('/<h4\b[^>]*>(?:\s|<!--.*?-->)*Biro Kajian\s*<\/h4>/s', $html);
        $this->assertMatchesRegularExpression('/<h4\b[^>]*>(?:\s|<!--.*?-->)*<span\b[^>]*\btext-sm\b[^>]*>.*?Biro Kajian.*?<\/span>(?:\s|<!--.*?-->)*Sie Perlengkapan\s*<\/h4>/s', $html);
        $this->assertMatchesRegularExpression('/<h4\b[^>]*>(?:\s|<!--.*?-->)*<span\b[^>]*\btext-sm\b[^>]*>.*?Sie Perlengkapan.*?<\/span>(?:\s|<!--.*?-->)*Tim Audio\s*<\/h4>/s', $html);
        $this->assertMatchesRegularExpression('/<h4\b[^>]*>(?:\s|<!--.*?-->)*<span\b[^>]*\btext-sm\b[^>]*>.*?Tim Audio.*?<\/span>(?:\s|<!--.*?-->)*Sub Audio Masjid\s*<\/h4>/s', $html);
        $this->assertStringNotContainsString('<h5', $html);

        $indent = function (Unit $unit) use ($html): int {
            $cocok = [];
            $this->assertSame(1, preg_match('/<section\b[^>]*wire:key="unit-'.$unit->id.'"[^>]*class="([^"]*)"/', $html, $cocok));
            $kelas = $cocok[1];
            preg_match('/(?:^|\s)ml-(\d+)/', $kelas, $ml);
            preg_match('/(?:^|\s)pl-(\d+)/', $kelas, $pl);

            return ((int) ($ml[1] ?? 0)) + ((int) ($pl[1] ?? 0));
        };

        $i1 = $indent($tingkat1);
        $i2 = $indent($tingkat2);
        $i3 = $indent($tingkat3);
        $i4 = $indent($tingkat4);
        $i5 = $indent($tingkat5);
        $i6 = $indent($tingkat6);

        $this->assertLessThan($i2, $i1);
        $this->assertLessThan($i3, $i2);
        $this->assertLessThan($i4, $i3);
        $this->assertLessThan($i5, $i4);
        $this->assertSame($i5, $i6);

        // Tautan di halaman Profil menuju Struktur Organisasi tampil.
        $this->get(route('profil'))
            ->assertOk()
            ->assertSee('href="'.route('struktur').'"', false)
            ->assertSee('Struktur Organisasi');
    }

    public function test_opsi_unit_induk_memuat_jalur_bantuan_form_dan_kolom_induk_tidak_sortable(): void
    {
        $bidangA = Unit::create(['nama' => 'Bidang A', 'urutan' => 1]);
        $sieAcara = Unit::create(['nama' => 'Sie Acara', 'parent_id' => $bidangA->id, 'urutan' => 1]);
        $timDekor = Unit::create(['nama' => 'Tim Dekor', 'parent_id' => $sieAcara->id, 'urutan' => 1]);
        $bidangB = Unit::create(['nama' => 'Bidang B', 'urutan' => 2]);
        $sieAcaraB = Unit::create(['nama' => 'Sie Acara', 'parent_id' => $bidangB->id, 'urutan' => 1]);

        AnggotaUnit::create([
            'unit_id' => $bidangA->id,
            'jabatan' => 'Ketua Bidang',
            'nama' => null,
            'urutan' => 1,
        ]);

        $diharapkan = [
            $bidangA->id => 'Bidang A',
            $sieAcara->id => 'Bidang A › Sie Acara',
            $timDekor->id => 'Bidang A › Sie Acara › Tim Dekor',
            $bidangB->id => 'Bidang B',
            $sieAcaraB->id => 'Bidang B › Sie Acara',
        ];

        $this->assertSame($diharapkan, Struktur::opsiInduk());

        $this->actingAs($this->sekretariat)
            ->get(UnitResource::getUrl('create'))
            ->assertOk()
            ->assertSee('Kosongkan bila Unit berada di tingkat paling atas.');

        $this->actingAs($this->sekretariat)
            ->get(UnitResource::getUrl('edit', ['record' => $bidangA]))
            ->assertOk()
            ->assertSee('Kosongkan bila kursi belum terisi. Kursi kosong tidak tampil di halaman publik.');

        Livewire::actingAs($this->sekretariat)
            ->test(CreateUnit::class)
            ->assertFormFieldExists('parent_id', function (Select $select) use ($diharapkan): bool {
                $this->assertSame($diharapkan, $select->getOptions());

                return true;
            });

        Livewire::actingAs($this->sekretariat)
            ->test(ListUnit::class)
            ->assertTableColumnExists('induk.nama', fn (TextColumn $column): bool => ! $column->isSortable())
            ->assertTableColumnExists('nama', fn (TextColumn $column): bool => $column->isSortable());
    }

    public function test_unit_punya_anak_tidak_bisa_dihapus_dengan_alasan(): void
    {
        $unitInduk = Unit::create(['nama' => 'Departemen Dakwah', 'urutan' => 1]);
        $unitAnak = Unit::create(['nama' => 'Biro Kajian', 'parent_id' => $unitInduk->id, 'urutan' => 1]);

        $responsInduk = Gate::forUser($this->sekretariat)->inspect('delete', $unitInduk);
        $this->assertTrue($responsInduk->denied());
        $this->assertSame('Masih ada Unit di bawahnya. Hapus atau pindahkan dulu.', $responsInduk->message());
        $this->assertFalse(Gate::forUser($this->sekretariat)->allows('delete', $unitInduk));

        $this->assertTrue(Gate::forUser($this->sekretariat)->allows('delete', $unitAnak));

        $responsPimpinan = Gate::forUser($this->pimpinan)->inspect('delete', $unitInduk);
        $this->assertTrue($responsPimpinan->denied());
        $this->assertNull($responsPimpinan->message());
    }

    public function test_hapus_unit_punya_anak_nonaktif_di_tabel(): void
    {
        $unitInduk = Unit::create(['nama' => 'Departemen Dakwah', 'urutan' => 1]);
        $unitAnak = Unit::create(['nama' => 'Biro Kajian', 'parent_id' => $unitInduk->id, 'urutan' => 1]);

        Livewire::actingAs($this->sekretariat)
            ->test(ListUnit::class)
            ->assertOk()
            ->assertActionVisible(TestAction::make('delete')->table($unitInduk))
            ->assertActionDisabled(TestAction::make('delete')->table($unitInduk))
            ->callTableAction(DeleteAction::class, $unitInduk)
            ->assertActionVisible(TestAction::make('delete')->table($unitAnak))
            ->assertActionEnabled(TestAction::make('delete')->table($unitAnak));

        $this->assertModelExists($unitInduk);

        Livewire::actingAs($this->sekretariat)
            ->test(EditUnit::class, ['record' => $unitInduk->getRouteKey()])
            ->assertOk()
            ->assertActionVisible('delete')
            ->assertActionDisabled('delete')
            ->callAction(DeleteAction::class);

        $this->assertModelExists($unitInduk);

        Livewire::actingAs($this->pimpinan)
            ->test(ListUnit::class)
            ->assertOk()
            ->assertActionHidden(TestAction::make('delete')->table($unitInduk))
            ->assertActionHidden(TestAction::make('delete')->table($unitAnak));
    }

    public function test_hanya_sekretariat_boleh_mengurutkan_unit(): void
    {
        $unitPertama = Unit::create(['nama' => 'Unit Pertama', 'urutan' => 1]);
        $unitKedua = Unit::create(['nama' => 'Unit Kedua', 'urutan' => 2]);

        $this->assertTrue(Gate::forUser($this->sekretariat)->allows('reorder', Unit::class));
        $this->assertFalse(Gate::forUser($this->pimpinan)->allows('reorder', Unit::class));

        $komponenSekretariat = Livewire::actingAs($this->sekretariat)
            ->test(ListUnit::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$unitPertama, $unitKedua], inOrder: true);

        $tabel = $komponenSekretariat->instance()->getTable();
        $this->assertTrue($tabel->isReorderable());
        $this->assertSame('urutan', $tabel->getReorderColumn());
        $this->assertNull($tabel->getColumn('urutan'));

        $komponenSekretariat->call('reorderTable', [(string) $unitKedua->getKey(), (string) $unitPertama->getKey()]);

        $this->assertLessThan($unitPertama->fresh()->urutan, $unitKedua->fresh()->urutan);

        Livewire::actingAs($this->sekretariat)
            ->test(ListUnit::class)
            ->assertCanSeeTableRecords([$unitKedua->fresh(), $unitPertama->fresh()], inOrder: true);

        $komponenPimpinan = Livewire::actingAs($this->pimpinan)
            ->test(ListUnit::class)
            ->assertOk();
        $this->assertFalse($komponenPimpinan->instance()->getTable()->isReorderable());

        $urutanPertama = $unitPertama->fresh()->urutan;
        $urutanKedua = $unitKedua->fresh()->urutan;

        $komponenPimpinan->call('reorderTable', [(string) $unitPertama->getKey(), (string) $unitKedua->getKey()]);

        $this->assertSame($urutanPertama, $unitPertama->fresh()->urutan);
        $this->assertSame($urutanKedua, $unitKedua->fresh()->urutan);
    }

    public function test_unit_baru_masuk_paling_bawah(): void
    {
        Unit::create(['nama' => 'Unit Satu', 'urutan' => 1]);
        Unit::create(['nama' => 'Unit Lima', 'urutan' => 5]);

        $unitBaru = Unit::create(['nama' => 'Unit Baru']);
        $this->assertSame(6, $unitBaru->urutan);

        Livewire::actingAs($this->sekretariat)
            ->test(CreateUnit::class)
            ->fillForm([
                'nama' => 'Unit Lewat Form',
                'parent_id' => null,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $unitForm = Unit::query()->where('nama', 'Unit Lewat Form')->firstOrFail();
        $this->assertSame(7, $unitForm->urutan);

        $unitNull = Unit::create(['nama' => 'Unit Null', 'urutan' => null]);
        $this->assertSame(8, $unitNull->urutan);
    }

    public function test_form_unit_tanpa_isian_urutan(): void
    {
        $unit = Unit::create(['nama' => 'Unit Contoh', 'urutan' => 1]);

        Livewire::actingAs($this->sekretariat)
            ->test(CreateUnit::class)
            ->assertOk()
            ->assertFormFieldDoesNotExist('urutan');

        Livewire::actingAs($this->sekretariat)
            ->test(EditUnit::class, ['record' => $unit->getRouteKey()])
            ->assertOk()
            ->assertFormFieldDoesNotExist('urutan');
    }
}

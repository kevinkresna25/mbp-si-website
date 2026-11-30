<?php

namespace Tests\Feature;

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Enums\Wilayah;
use App\Filament\Resources\Jamaah\JamaahResource;
use App\Filament\Resources\Jamaah\Pages\CreateJamaah;
use App\Filament\Resources\Jamaah\Pages\EditJamaah;
use App\Filament\Resources\Jamaah\Pages\ListJamaah;
use App\Models\Jamaah;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class JamaahResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $petugas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->petugas = User::factory()->withRoles(Role::DataJamaah)->create([
            'name' => 'Petugas Jamaah',
        ]);
    }

    public function test_data_jamaah_membuat_jamaah_tanpa_akun(): void
    {
        $this->assertSame('Jamaah', JamaahResource::getNavigationGroup());
        $this->assertSame('Jamaah', JamaahResource::getNavigationLabel());
        $this->assertSame('Jamaah', JamaahResource::getModelLabel());
        $this->assertSame('Jamaah', JamaahResource::getPluralModelLabel());
        $this->assertArrayHasKey('index', JamaahResource::getPages());
        $this->assertArrayHasKey('create', JamaahResource::getPages());
        $this->assertArrayHasKey('edit', JamaahResource::getPages());
        $this->assertArrayNotHasKey('view', JamaahResource::getPages());

        $this->actingAs($this->petugas)
            ->get(JamaahResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Jamaah');

        $this->actingAs($this->petugas)
            ->get(JamaahResource::getUrl('create'))
            ->assertOk()
            ->assertSee('Bila diisi dengan Gmail jamaah, akunnya tertaut otomatis saat ia login.')
            ->assertSee('Hanya terlihat pengurus.');

        Livewire::actingAs($this->petugas)
            ->test(CreateJamaah::class)
            ->fillForm([
                'nama' => '  Ahmad Fauzi  ',
                'no_wa' => null,
                'jenis_kelamin' => JenisKelamin::LakiLaki->value,
                'alamat' => 'Bukit Palma Blok C5/55',
                'email' => 'Ahmad.Fauzi@Gmail.com',
                'catatan' => 'Pengurus aktif sejak 2024',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect();

        $ahmad = Jamaah::query()->where('nama', 'Ahmad Fauzi')->firstOrFail();
        $this->assertNull($ahmad->user_id);
        $this->assertNull($ahmad->no_wa);
        $this->assertSame(JenisKelamin::LakiLaki, $ahmad->jenis_kelamin);
        $this->assertSame('Bukit Palma Blok C5 No. 55', $ahmad->alamat);
        $this->assertSame(Wilayah::DalamPerum, $ahmad->wilayah);
        $this->assertFalse($ahmad->wilayah_manual);
        $this->assertSame('ahmad.fauzi@gmail.com', $ahmad->email);
        $this->assertSame('Pengurus aktif sejak 2024', $ahmad->catatan);

        // Membuat jamaah yang tinggal di luar Bukit Palma.
        Livewire::actingAs($this->petugas)
            ->test(CreateJamaah::class)
            ->fillForm([
                'nama' => 'Siti Aminah',
                'no_wa' => '6281355556666',
                'jenis_kelamin' => JenisKelamin::Perempuan->value,
                'alamat' => 'Jl. Raya Menganti No. 12',
                'email' => null,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $siti = Jamaah::query()->where('nama', 'Siti Aminah')->firstOrFail();
        $this->assertSame('Jl. Raya Menganti No. 12', $siti->alamat);
        $this->assertSame(Wilayah::LuarPerum, $siti->wilayah);

        // Validasi email unik dan alamat wajib.
        Livewire::actingAs($this->petugas)
            ->test(CreateJamaah::class)
            ->fillForm([
                'nama' => 'Duplikat Email',
                'jenis_kelamin' => JenisKelamin::LakiLaki->value,
                'alamat' => '',
                'email' => 'Ahmad.Fauzi@Gmail.com',
            ])
            ->call('create')
            ->assertHasFormErrors(['alamat', 'email' => 'unique']);

        // Mengubah alamat memperbarui Wilayah otomatis.
        Livewire::actingAs($this->petugas)
            ->test(EditJamaah::class, ['record' => $ahmad->getRouteKey()])
            ->assertOk()
            ->fillForm([
                'alamat' => 'Jl. CitraLand Utama 8',
                'email' => 'ahmad.baru@gmail.com',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $ahmad->refresh();
        $this->assertSame('Jl. Citraland Utama 8', $ahmad->alamat);
        $this->assertSame(Wilayah::LuarPerum, $ahmad->wilayah);
        $this->assertSame('ahmad.baru@gmail.com', $ahmad->email);

        // Tabel menampilkan data, pencarian nama/WA, dan filter Punya akun.
        Livewire::actingAs($this->petugas)
            ->test(ListJamaah::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$this->petugas->jamaah, $ahmad, $siti])
            ->assertSee('Jl. Citraland Utama 8')
            ->assertSee('Jl. Raya Menganti No. 12')
            ->assertSee('6281355556666')
            ->assertCanNotRenderTableColumn('jenis_kelamin')
            ->assertCanNotRenderTableColumn('punya_akun')
            ->assertTableColumnStateSet('punya_akun', 'Ya', record: $this->petugas->jamaah)
            ->assertTableColumnStateSet('punya_akun', 'Tidak', record: $ahmad)
            ->searchTable('Siti Aminah')
            ->assertCanSeeTableRecords([$siti])
            ->assertCanNotSeeTableRecords([$ahmad, $this->petugas->jamaah])
            ->searchTable('081355556666')
            ->assertCanSeeTableRecords([$siti])
            ->assertCanNotSeeTableRecords([$ahmad])
            ->searchTable()
            ->filterTable('punya_akun', true)
            ->assertCanSeeTableRecords([$this->petugas->jamaah])
            ->assertCanNotSeeTableRecords([$ahmad, $siti])
            ->filterTable('punya_akun', false)
            ->assertCanSeeTableRecords([$ahmad, $siti])
            ->assertCanNotSeeTableRecords([$this->petugas->jamaah]);

        // Menghapus catatan jamaah tanpa akun lewat aksi baris.
        Livewire::actingAs($this->petugas)
            ->test(ListJamaah::class)
            ->callAction(TestAction::make('delete')->table($siti))
            ->assertNotified();

        $this->assertDatabaseMissing('jamaah', ['id' => $siti->id]);
    }

    public function test_wa_dinormalisasi(): void
    {
        Livewire::actingAs($this->petugas)
            ->test(CreateJamaah::class)
            ->fillForm([
                'nama' => 'Hasan Basri',
                'no_wa' => '0812-3456-7890',
                'jenis_kelamin' => JenisKelamin::LakiLaki->value,
                'alamat' => 'Bukit Palma Blok A1/1',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $hasan = Jamaah::query()->where('nama', 'Hasan Basri')->firstOrFail();
        $this->assertSame('6281234567890', $hasan->no_wa);

        Livewire::actingAs($this->petugas)
            ->test(EditJamaah::class, ['record' => $hasan->getRouteKey()])
            ->fillForm([
                'no_wa' => '+62 813 9876 5432',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('6281398765432', $hasan->fresh()->no_wa);

        Livewire::actingAs($this->petugas)
            ->test(EditJamaah::class, ['record' => $hasan->getRouteKey()])
            ->fillForm([
                'no_wa' => '   ',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($hasan->fresh()->no_wa);

        Livewire::actingAs($this->petugas)
            ->test(CreateJamaah::class)
            ->fillForm([
                'nama' => 'Nomor Salah',
                'no_wa' => '12345',
                'jenis_kelamin' => JenisKelamin::LakiLaki->value,
                'alamat' => 'Bukit Palma Blok A2/2',
            ])
            ->call('create')
            ->assertHasFormErrors(['no_wa']);

        $this->assertDatabaseMissing('jamaah', ['nama' => 'Nomor Salah']);
    }

    public function test_form_panel_menerima_gaya_tulis_wa(): void
    {
        Livewire::actingAs($this->petugas)
            ->test(CreateJamaah::class)
            ->fillForm([
                'nama' => 'Gaya Kurung',
                'no_wa' => '+62 (0)812-3456-789',
                'jenis_kelamin' => JenisKelamin::LakiLaki->value,
                'alamat' => 'Bukit Palma Blok C1/1',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $kurung = Jamaah::query()->where('nama', 'Gaya Kurung')->firstOrFail();
        $this->assertSame('628123456789', $kurung->no_wa);

        Livewire::actingAs($this->petugas)
            ->test(CreateJamaah::class)
            ->fillForm([
                'nama' => 'Gaya Awalan WA',
                'no_wa' => 'WA: 08123456789',
                'jenis_kelamin' => JenisKelamin::Perempuan->value,
                'alamat' => 'Bukit Palma Blok C1/2',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $awalanWa = Jamaah::query()->where('nama', 'Gaya Awalan WA')->firstOrFail();
        $this->assertSame('628123456789', $awalanWa->no_wa);

        Livewire::actingAs($this->petugas)
            ->test(CreateJamaah::class)
            ->fillForm([
                'nama' => 'Jamaah Singapura',
                'no_wa' => '+65 8123 4567',
                'jenis_kelamin' => JenisKelamin::LakiLaki->value,
                'alamat' => 'Bukit Palma Blok C1/3',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $singapura = Jamaah::query()->where('nama', 'Jamaah Singapura')->firstOrFail();
        $this->assertSame('+6581234567', $singapura->no_wa);

        Livewire::actingAs($this->petugas)
            ->test(EditJamaah::class, ['record' => $singapura->getRouteKey()])
            ->assertFormSet(['no_wa' => '+6581234567'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame('+6581234567', $singapura->fresh()->no_wa);
    }

    public function test_cari_wa_gaya_tulis(): void
    {
        $indonesia = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Jamaah Lokal',
            'no_wa' => '628123456789',
        ]);
        $singapura = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Jamaah Singapura',
            'no_wa' => '+6581234567',
        ]);
        $lain = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Jamaah Lain',
            'no_wa' => '6289999888877',
        ]);
        $akhiran620 = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Jamaah Akhiran 620',
            'no_wa' => '628512345620',
        ]);
        $akhiran000 = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Jamaah Akhiran 000',
            'no_wa' => '628512345000',
        ]);
        $akhiran008 = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Jamaah Akhiran 008',
            'no_wa' => '628512345008',
        ]);
        $punya6200 = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Jamaah Tengah 6200',
            'no_wa' => '628562001234',
        ]);
        $punya6208 = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Jamaah Tengah 6208',
            'no_wa' => '628562081234',
        ]);

        Livewire::actingAs($this->petugas)
            ->test(ListJamaah::class)
            ->searchTable('+62 0812 3456 789')
            ->assertCanSeeTableRecords([$indonesia])
            ->assertCanNotSeeTableRecords([$singapura, $lain, $akhiran620, $akhiran000, $akhiran008, $punya6200, $punya6208])
            ->searchTable('0062 812 3456 789')
            ->assertCanSeeTableRecords([$indonesia])
            ->assertCanNotSeeTableRecords([$singapura, $lain, $akhiran620, $akhiran000, $akhiran008, $punya6200, $punya6208])
            ->searchTable('+65 8123')
            ->assertCanSeeTableRecords([$singapura])
            ->assertCanNotSeeTableRecords([$indonesia, $lain, $akhiran620, $akhiran000, $akhiran008, $punya6200, $punya6208])
            ->searchTable('620')
            ->assertCanSeeTableRecords([$akhiran620])
            ->assertCanNotSeeTableRecords([$indonesia, $singapura, $lain, $akhiran000, $akhiran008])
            ->searchTable('000')
            ->assertCanSeeTableRecords([$akhiran000])
            ->assertCanNotSeeTableRecords([$indonesia, $singapura, $lain, $akhiran620, $akhiran008, $punya6200])
            ->searchTable('008')
            ->assertCanSeeTableRecords([$akhiran008])
            ->assertCanNotSeeTableRecords([$indonesia, $singapura, $lain, $akhiran620, $akhiran000, $punya6208])
            ->searchTable('00620')
            ->assertCanSeeTableRecords([$akhiran620])
            ->assertCanNotSeeTableRecords([$indonesia, $singapura, $lain])
            ->searchTable('0062 812')
            ->assertCanSeeTableRecords([$indonesia])
            ->assertCanNotSeeTableRecords([$singapura, $lain])
            ->searchTable('00658123')
            ->assertCanSeeTableRecords([$singapura])
            ->assertCanNotSeeTableRecords([$indonesia, $lain])
            ->searchTable('0065812')
            ->assertCanNotSeeTableRecords([$indonesia, $singapura, $lain]);
    }

    public function test_form_panel_wa_dan_jenis_kelamin_opsional_alamat_wajib(): void
    {
        $this->actingAs($this->petugas)
            ->get(JamaahResource::getUrl('create'))
            ->assertOk()
            ->assertSee('Contoh: Bukit Palma Blok C5/55');

        Livewire::actingAs($this->petugas)
            ->test(CreateJamaah::class)
            ->assertFormFieldExists('alamat')
            ->assertFormFieldDoesNotExist('di_bukit_palma')
            ->assertFormFieldDoesNotExist('blok')
            ->assertFormFieldDoesNotExist('wilayah')
            ->fillForm([
                'nama' => 'Warga Panel Minimal',
                'no_wa' => null,
                'jenis_kelamin' => null,
                'alamat' => 'Bukit Palma Blok C5/55',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $jamaah = Jamaah::query()->where('nama', 'Warga Panel Minimal')->firstOrFail();
        $this->assertNull($jamaah->no_wa);
        $this->assertNull($jamaah->jenis_kelamin);
        $this->assertSame('Bukit Palma Blok C5 No. 55', $jamaah->alamat);
        $this->assertSame(Wilayah::DalamPerum, $jamaah->wilayah);
        $this->assertFalse($jamaah->wilayah_manual);

        Livewire::actingAs($this->petugas)
            ->test(CreateJamaah::class)
            ->fillForm([
                'nama' => 'Tanpa Alamat',
                'no_wa' => null,
                'jenis_kelamin' => null,
                'alamat' => '   ',
            ])
            ->call('create')
            ->assertHasFormErrors(['alamat']);

        $this->assertDatabaseMissing('jamaah', ['nama' => 'Tanpa Alamat']);

        $jamaah->update([
            'no_wa' => '6281234567890',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
        ]);

        Livewire::actingAs($this->petugas)
            ->test(EditJamaah::class, ['record' => $jamaah->getRouteKey()])
            ->fillForm([
                'no_wa' => '   ',
                'jenis_kelamin' => null,
                'alamat' => 'Jl. Raya Benowo 12',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $jamaah->refresh();
        $this->assertNull($jamaah->no_wa);
        $this->assertNull($jamaah->jenis_kelamin);
        $this->assertSame('Jl. Raya Benowo 12', $jamaah->alamat);
        $this->assertSame(Wilayah::LuarPerum, $jamaah->wilayah);
        $this->assertFalse($jamaah->wilayah_manual);
    }

    public function test_pimpinan_hanya_melihat(): void
    {
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $jamaah = Jamaah::factory()->create(['user_id' => null, 'nama' => 'Jamaah Terlihat']);

        $this->actingAs($pimpinan)
            ->get(JamaahResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Jamaah Terlihat');

        $this->actingAs($pimpinan)
            ->get(JamaahResource::getUrl('create'))
            ->assertForbidden();

        $this->actingAs($pimpinan)
            ->get(JamaahResource::getUrl('edit', ['record' => $jamaah]))
            ->assertForbidden();

        $komponen = Livewire::actingAs($pimpinan)
            ->test(ListJamaah::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$jamaah])
            ->assertActionHidden('create')
            ->assertActionHidden(TestAction::make('edit')->table($jamaah))
            ->assertActionHidden(TestAction::make('delete')->table($jamaah))
            ->assertActionHidden(TestAction::make('gabungkan')->table($jamaah));

        // Memanggil mountAction gabungkan secara langsung sebagai Pimpinan ditolak policy.
        try {
            $komponen->call('mountAction', 'gabungkan', [], [
                'table' => true,
                'recordKey' => (string) $jamaah->getKey(),
            ]);
        } catch (AuthorizationException) {
        }

        $this->assertSame([], $komponen->get('mountedActions'));

        Livewire::actingAs($pimpinan)->test(CreateJamaah::class)->assertForbidden();
        Livewire::actingAs($pimpinan)->test(EditJamaah::class, ['record' => $jamaah->getRouteKey()])->assertForbidden();
    }

    public function test_peran_lain_403(): void
    {
        $jamaahTarget = Jamaah::factory()->create(['user_id' => null]);

        $penggunaDitolak = [
            User::factory()->withRoles(Role::Bendahara)->create(),
            User::factory()->withRoles(Role::StafKeuangan)->create(),
            User::factory()->withRoles(Role::Admin)->create(),
            User::factory()->withRoles(Role::PanitiaZakat)->create(),
            User::factory()->create(),
        ];

        foreach ($penggunaDitolak as $pengguna) {
            $this->actingAs($pengguna)
                ->get(JamaahResource::getUrl('index'))
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->get(JamaahResource::getUrl('create'))
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->get(JamaahResource::getUrl('edit', ['record' => $jamaahTarget]))
                ->assertForbidden();

            Livewire::actingAs($pengguna)->test(ListJamaah::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(CreateJamaah::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(EditJamaah::class, ['record' => $jamaahTarget->getRouteKey()])->assertForbidden();
        }
    }

    public function test_badge_mungkin_sama(): void
    {
        $samaNamaA = Jamaah::factory()->create(['user_id' => null, 'nama' => 'Ahmad Sutrisno', 'no_wa' => null]);
        $samaNamaB = Jamaah::factory()->create(['user_id' => null, 'nama' => 'ahmad sutrisno ', 'no_wa' => null]);

        $samaWaA = Jamaah::factory()->create(['user_id' => null, 'nama' => 'Citra Dewi', 'no_wa' => '6281111222233']);
        $samaWaB = Jamaah::factory()->create(['user_id' => null, 'nama' => 'C. Dewi', 'no_wa' => '6281111222233']);

        $unik = Jamaah::factory()->create(['user_id' => null, 'nama' => 'Unik Sendiri', 'no_wa' => '6289999888877']);

        Livewire::actingAs($this->petugas)
            ->test(ListJamaah::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$samaNamaA, $samaNamaB, $samaWaA, $samaWaB, $unik])
            ->assertTableColumnStateSet('mungkin_sama', 'Mungkin sama', record: $samaNamaA)
            ->assertTableColumnStateSet('mungkin_sama', 'Mungkin sama', record: $samaNamaB)
            ->assertTableColumnStateSet('mungkin_sama', 'Mungkin sama', record: $samaWaA)
            ->assertTableColumnStateSet('mungkin_sama', 'Mungkin sama', record: $samaWaB)
            ->assertTableColumnStateSet('mungkin_sama', null, record: $unik)
            ->assertTableColumnStateSet('mungkin_sama', null, record: $this->petugas->jamaah)
            ->filterTable('mungkin_sama')
            ->assertCanSeeTableRecords([$samaNamaA, $samaNamaB, $samaWaA, $samaWaB])
            ->assertCanNotSeeTableRecords([$unik, $this->petugas->jamaah]);
    }

    public function test_gabungkan_lewat_aksi(): void
    {
        $userAkun = User::factory()->tanpaDataDiri()->create(['email' => 'budi@gmail.com']);

        $tetap = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Budi Santoso',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => null,
            'no_wa' => null,
            'email' => null,
            'catatan' => 'Catatan lama',
        ]);

        // Nama secara alfabetis lebih awal, namun tidak cocok dengan $tetap sehingga harus di bawah kandidat yang cocok.
        $tidakCocok = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'AAA Alfabet Awal',
            'no_wa' => '6285555555555',
        ]);

        $cocok = Jamaah::factory()->create([
            'user_id' => $userAkun->id,
            'nama' => 'budi santoso',
            'jenis_kelamin' => JenisKelamin::Perempuan,
            'alamat' => 'Jl. Luar 5',
            'no_wa' => '6281234567890',
            'email' => 'budi@gmail.com',
            'catatan' => 'Catatan akun',
        ]);

        $komponen = Livewire::actingAs($this->petugas)
            ->test(ListJamaah::class)
            ->mountAction(TestAction::make('gabungkan')->table($tetap))
            ->assertMountedActionModalSee("Gabungkan data dobel ke {$tetap->nama}")
            ->assertMountedActionModalSee("{$tetap->nama} tetap ada. Data yang dipilih di bawah dihapus; isian yang kosong di {$tetap->nama} diisi dari data itu, dan akunnya (bila ada) pindah ke {$tetap->nama}.")
            ->assertFormFieldExists('lain_id', function (Select $select) use ($tetap, $cocok, $tidakCocok): bool {
                $opsiAwal = $select->getOptions();
                $kunciOpsi = array_keys($opsiAwal);
                $this->assertNotContains($tetap->id, $kunciOpsi);
                $this->assertContains($cocok->id, $kunciOpsi);
                $this->assertContains($tidakCocok->id, $kunciOpsi);
                $this->assertLessThan(
                    array_search($tidakCocok->id, $kunciOpsi, true),
                    array_search($cocok->id, $kunciOpsi, true),
                );

                $hasilCariWa = $select->getSearchResults('081234567890');
                $this->assertArrayHasKey($cocok->id, $hasilCariWa);
                $this->assertArrayNotHasKey($tidakCocok->id, $hasilCariWa);

                $hasilCariWaGayaTulis = $select->getSearchResults('+62 0812 3456 789');
                $this->assertArrayHasKey($cocok->id, $hasilCariWaGayaTulis);
                $this->assertArrayNotHasKey($tidakCocok->id, $hasilCariWaGayaTulis);

                $this->assertArrayNotHasKey($cocok->id, $select->getSearchResults('620'));
                $this->assertArrayNotHasKey($cocok->id, $select->getSearchResults('000'));
                $this->assertArrayNotHasKey($cocok->id, $select->getSearchResults('008'));

                $hasilCariNama = $select->getSearchResults('Alfabet');
                $this->assertArrayHasKey($tidakCocok->id, $hasilCariNama);
                $this->assertArrayNotHasKey($cocok->id, $hasilCariNama);

                return true;
            });

        $komponen
            ->fillForm([
                'lain_id' => $cocok->id,
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertCanNotSeeTableRecords([$cocok]);

        $this->assertDatabaseMissing('jamaah', ['id' => $cocok->id]);

        $tetap->refresh();
        $this->assertSame($userAkun->id, $tetap->user_id);
        $this->assertSame('Budi Santoso', $tetap->nama);
        $this->assertSame('Jl. Luar 5', $tetap->alamat);
        $this->assertSame(Wilayah::LuarPerum, $tetap->wilayah);
        $this->assertSame('6281234567890', $tetap->no_wa);
        $this->assertSame('budi@gmail.com', $tetap->email);
        $this->assertSame("Catatan lama\nCatatan akun", $tetap->catatan);
    }

    public function test_gabungkan_dua_akun_tampil_notifikasi(): void
    {
        $userA = User::factory()->create(['name' => 'Jamaah Akun A']);
        $userB = User::factory()->create(['name' => 'Jamaah Akun B']);

        $jamaahA = $userA->jamaah;
        $jamaahB = $userB->jamaah;

        Livewire::actingAs($this->petugas)
            ->test(ListJamaah::class)
            ->callAction(TestAction::make('gabungkan')->table($jamaahA), data: [
                'lain_id' => $jamaahB->id,
            ])
            ->assertHasNoFormErrors()
            ->assertActionHalted(TestAction::make('gabungkan')->table($jamaahA))
            ->assertNotified('Kedua data sudah punya akun; tidak bisa digabung.');

        $this->assertDatabaseHas('jamaah', ['id' => $jamaahA->id, 'user_id' => $userA->id]);
        $this->assertDatabaseHas('jamaah', ['id' => $jamaahB->id, 'user_id' => $userB->id]);
    }

    public function test_email_terkunci_bila_punya_akun(): void
    {
        $userAkun = User::factory()->create(['email' => 'asli@gmail.com']);
        $jamaahDenganAkun = $userAkun->jamaah;

        Livewire::actingAs($this->petugas)
            ->test(EditJamaah::class, ['record' => $jamaahDenganAkun->getRouteKey()])
            ->assertOk()
            ->assertFormFieldDisabled('email')
            ->fillForm([
                'nama' => 'Nama Diubah Pengurus',
                'email' => 'palsu@gmail.com',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $jamaahDenganAkun->refresh();
        $this->assertSame('Nama Diubah Pengurus', $jamaahDenganAkun->nama);
        $this->assertSame('asli@gmail.com', $jamaahDenganAkun->email);

        $jamaahTanpaAkun = Jamaah::factory()->create([
            'user_id' => null,
            'email' => 'lama@gmail.com',
        ]);

        Livewire::actingAs($this->petugas)
            ->test(EditJamaah::class, ['record' => $jamaahTanpaAkun->getRouteKey()])
            ->assertOk()
            ->assertFormFieldEnabled('email')
            ->fillForm([
                'email' => 'Baru@Gmail.com',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('baru@gmail.com', $jamaahTanpaAkun->fresh()->email);
    }

    public function test_tidak_ada_ekspor(): void
    {
        $jamaah = Jamaah::factory()->create(['user_id' => null]);

        $komponen = Livewire::actingAs($this->petugas)
            ->test(ListJamaah::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$jamaah])
            ->assertActionDoesNotExist('export')
            ->assertActionDoesNotExist('ekspor')
            ->assertDontSee('Ekspor')
            ->assertDontSee('Export')
            ->assertDontSeeHtml('fi-ta-selection-checkbox');

        $this->assertSame([], $komponen->instance()->getTable()->getToolbarActions());
        $this->assertSame([], $komponen->instance()->getTable()->getHeaderActions());
        $this->assertFalse(Gate::forUser($this->petugas)->allows('deleteAny', Jamaah::class));
    }

    public function test_aksi_jamaah_di_menu_titik_tiga(): void
    {
        $jamaah = Jamaah::factory()->create(['user_id' => null, 'nama' => 'Ahmad Contoh']);

        $komponen = Livewire::actingAs($this->petugas)
            ->test(ListJamaah::class)
            ->assertOk()
            ->assertTableColumnExists('nama', fn (TextColumn $column): bool => $column->getVisibleFrom() === null && ! $column->isToggledHiddenByDefault(), $jamaah)
            ->assertTableColumnExists('no_wa', fn (TextColumn $column): bool => $column->getVisibleFrom() === null && ! $column->isToggledHiddenByDefault(), $jamaah)
            ->assertTableColumnExists('wilayah', fn (TextColumn $column): bool => $column->getVisibleFrom() === null && ! $column->isToggledHiddenByDefault(), $jamaah)
            ->assertTableColumnExists('mungkin_sama', fn (TextColumn $column): bool => $column->getVisibleFrom() === null && ! $column->isToggledHiddenByDefault(), $jamaah)
            ->assertTableColumnExists('alamat', fn (TextColumn $column): bool => $column->getVisibleFrom() === 'md', $jamaah)
            ->assertTableColumnExists('jenis_kelamin', fn (TextColumn $column): bool => $column->isToggledHiddenByDefault(), $jamaah)
            ->assertTableColumnExists('punya_akun', fn (TextColumn $column): bool => $column->isToggledHiddenByDefault(), $jamaah);

        $recordActions = array_values($komponen->instance()->getTable()->getRecordActions());
        $this->assertCount(2, $recordActions);
        $this->assertInstanceOf(EditAction::class, $recordActions[0]);
        $this->assertSame('edit', $recordActions[0]->getName());
        $this->assertInstanceOf(ActionGroup::class, $recordActions[1]);
        $this->assertSame(
            ['ubahWilayah', 'gabungkan', 'delete'],
            array_keys($recordActions[1]->getFlatActions()),
        );
    }

    public function test_hapus_jamaah_dijelaskan(): void
    {
        $jamaah = Jamaah::factory()->create(['user_id' => null, 'nama' => 'Ahmad Contoh']);
        $penjelasan = 'Data jamaah ini dihapus permanen. Akun login-nya (bila ada) tidak ikut terhapus.';

        Livewire::actingAs($this->petugas)
            ->test(ListJamaah::class)
            ->assertActionExists(
                TestAction::make('delete')->table($jamaah),
                fn (DeleteAction $action): bool => $action->getModalDescription() === $penjelasan,
            )
            ->mountAction(TestAction::make('delete')->table($jamaah))
            ->assertMountedActionModalSee($penjelasan);

        Livewire::actingAs($this->petugas)
            ->test(EditJamaah::class, ['record' => $jamaah->getRouteKey()])
            ->assertActionExists(
                'delete',
                fn (DeleteAction $action): bool => $action->getModalDescription() === $penjelasan,
            )
            ->mountAction('delete')
            ->assertMountedActionModalSee($penjelasan);
    }

    public function test_gabungkan_menjelaskan_arah(): void
    {
        $ahmad = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Ahmad Contoh',
        ]);
        Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Ahmad Dobel',
        ]);

        Livewire::actingAs($this->petugas)
            ->test(ListJamaah::class)
            ->mountAction(TestAction::make('gabungkan')->table($ahmad))
            ->assertMountedActionModalSee('Gabungkan data dobel ke Ahmad Contoh')
            ->assertMountedActionModalSee('Ahmad Contoh tetap ada. Data yang dipilih di bawah dihapus; isian yang kosong di Ahmad Contoh diisi dari data itu, dan akunnya (bila ada) pindah ke Ahmad Contoh.')
            ->assertFormFieldExists('lain_id', fn (Select $field): bool => $field->getLabel() === 'Data dobel yang akan dihapus')
            ->assertMountedActionModalSee('Data dobel yang akan dihapus');
    }

    public function test_kolom_tanda_bernama_kemungkinan_dobel(): void
    {
        $jamaah = Jamaah::factory()->create(['user_id' => null, 'nama' => 'Ahmad Contoh']);

        Livewire::actingAs($this->petugas)
            ->test(ListJamaah::class)
            ->assertOk()
            ->assertTableColumnExists('mungkin_sama', fn (TextColumn $column): bool => $column->getLabel() === 'Kemungkinan dobel', $jamaah)
            ->assertSee('Kemungkinan dobel');
    }

    public function test_email_terkunci_dijelaskan(): void
    {
        $userAkun = User::factory()->create(['email' => 'akun@contoh.test']);
        $jamaahDenganAkun = $userAkun->jamaah;
        $jamaahTanpaAkun = Jamaah::factory()->create([
            'user_id' => null,
            'email' => 'tanpa.akun@contoh.test',
        ]);

        Livewire::actingAs($this->petugas)
            ->test(EditJamaah::class, ['record' => $jamaahDenganAkun->getRouteKey()])
            ->assertOk()
            ->assertFormFieldDisabled('email')
            ->assertSee('Terkunci karena sudah tertaut ke akun jamaah.')
            ->assertDontSee('Bila diisi dengan Gmail jamaah, akunnya tertaut otomatis saat ia login.');

        Livewire::actingAs($this->petugas)
            ->test(EditJamaah::class, ['record' => $jamaahTanpaAkun->getRouteKey()])
            ->assertOk()
            ->assertFormFieldEnabled('email')
            ->assertSee('Bila diisi dengan Gmail jamaah, akunnya tertaut otomatis saat ia login.')
            ->assertDontSee('Terkunci karena sudah tertaut ke akun jamaah.');
    }

    public function test_nama_akun_google_di_tabel_dan_form(): void
    {
        $userAkun = User::factory()->tanpaDataDiri()->create([
            'name' => 'Google Contoh',
        ]);
        $jamaahBerAkun = Jamaah::factory()->create([
            'user_id' => $userAkun->id,
            'nama' => 'Nama Lengkap Contoh',
        ]);
        $jamaahTanpaAkun = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Tanpa Akun Contoh',
        ]);

        Livewire::actingAs($this->petugas)
            ->test(ListJamaah::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$jamaahBerAkun, $jamaahTanpaAkun])
            ->assertCanNotRenderTableColumn('user.name')
            ->assertDontSee('Google Contoh')
            ->assertTableColumnExists(
                'user.name',
                fn (TextColumn $column): bool => $column->getLabel() === 'Nama akun Google'
                    && $column->getPlaceholder() === '—'
                    && $column->isToggleable()
                    && $column->isToggledHiddenByDefault(),
                $jamaahBerAkun,
            )
            ->assertTableColumnStateSet('user.name', 'Google Contoh', record: $jamaahBerAkun)
            ->assertTableColumnStateSet('user.name', null, record: $jamaahTanpaAkun);

        $this->actingAs($this->petugas)
            ->get(JamaahResource::getUrl('edit', ['record' => $jamaahBerAkun]))
            ->assertOk()
            ->assertSee('Nama akun Google')
            ->assertSee('Google Contoh');

        Livewire::actingAs($this->petugas)
            ->test(EditJamaah::class, ['record' => $jamaahBerAkun->getRouteKey()])
            ->assertOk()
            ->assertSee('Nama akun Google')
            ->assertSee('Google Contoh')
            ->assertFormFieldDoesNotExist('user.name')
            ->assertFormFieldDoesNotExist('nama_akun_google')
            ->fillForm(['nama' => 'Nama Lengkap Diubah'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Google Contoh', $userAkun->fresh()->name);

        $this->actingAs($this->petugas)
            ->get(JamaahResource::getUrl('edit', ['record' => $jamaahTanpaAkun]))
            ->assertOk()
            ->assertDontSee('Nama akun Google');

        Livewire::actingAs($this->petugas)
            ->test(EditJamaah::class, ['record' => $jamaahTanpaAkun->getRouteKey()])
            ->assertOk()
            ->assertDontSee('Nama akun Google');

        Livewire::actingAs($this->petugas)
            ->test(CreateJamaah::class)
            ->assertOk()
            ->assertDontSee('Nama akun Google');
    }
}

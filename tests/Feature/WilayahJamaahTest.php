<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\Wilayah;
use App\Exceptions\DonasiException;
use App\Filament\Resources\Jamaah\JamaahResource;
use App\Filament\Resources\Jamaah\Pages\ListJamaah;
use App\Filament\Widgets\WilayahJamaah;
use App\Models\Jamaah;
use App\Models\User;
use App\Support\DataJamaah;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class WilayahJamaahTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_jamaah_membetulkan_wilayah(): void
    {
        $petugas = User::factory()->withRoles(Role::DataJamaah)->create([
            'name' => 'Petugas Jamaah',
        ]);

        $jamaah = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Warga Perbatasan',
            'alamat' => 'Bukit Palma',
        ]);

        $this->assertSame(Wilayah::PerluDicek, $jamaah->wilayah);
        $this->assertFalse($jamaah->wilayah_manual);

        $hasil = app(DataJamaah::class)->tetapkanWilayah($jamaah, Wilayah::DalamPerum, $petugas);

        $this->assertSame(Wilayah::DalamPerum, $hasil->wilayah);
        $this->assertTrue($hasil->wilayah_manual);
        $this->assertSame(Wilayah::DalamPerum, $jamaah->fresh()->wilayah);
        $this->assertTrue($jamaah->fresh()->wilayah_manual);

        $jamaahLuar = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Warga Dekat Masjid',
            'alamat' => 'Bukit Palma',
        ]);

        $komponen = Livewire::actingAs($petugas)
            ->test(ListJamaah::class)
            ->assertOk()
            ->assertTableColumnFormattedStateSet('wilayah', 'Dalam perum', record: $jamaah)
            ->assertTableColumnFormattedStateSet('wilayah', 'Perlu dicek', record: $jamaahLuar)
            ->assertTableColumnHasDescription('wilayah', 'Dibetulkan pengurus', $jamaah)
            ->assertTableColumnDoesNotHaveDescription('wilayah', 'Dibetulkan pengurus', $jamaahLuar)
            ->assertActionVisible(TestAction::make('ubahWilayah')->table($jamaahLuar));

        $kolomWilayah = $komponen->instance()->getTable()->getColumn('wilayah');
        $this->assertInstanceOf(TextColumn::class, $kolomWilayah);
        $this->assertSame('success', $kolomWilayah->record($jamaah)->getColor($jamaah->wilayah));
        $this->assertSame('warning', $kolomWilayah->record($jamaahLuar)->getColor($jamaahLuar->wilayah));

        $komponen
            ->mountAction(TestAction::make('ubahWilayah')->table($jamaahLuar))
            ->assertFormFieldExists('wilayah', function (Select $select): bool {
                $opsi = $select->getOptions();

                $this->assertSame([
                    Wilayah::DalamPerum->value => 'Dalam perum',
                    Wilayah::LuarPerum->value => 'Luar perum',
                    'otomatis' => 'Ikuti deteksi alamat',
                ], $opsi);
                $this->assertArrayNotHasKey(Wilayah::PerluDicek->value, $opsi);

                return true;
            })
            ->fillForm([
                'wilayah' => Wilayah::LuarPerum->value,
            ])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified();

        $jamaahLuar->refresh();
        $this->assertSame(Wilayah::LuarPerum, $jamaahLuar->wilayah);
        $this->assertTrue($jamaahLuar->wilayah_manual);
        $this->assertSame('gray', $kolomWilayah->record($jamaahLuar)->getColor($jamaahLuar->wilayah));

        $komponen
            ->assertTableColumnFormattedStateSet('wilayah', 'Luar perum', record: $jamaahLuar)
            ->assertTableColumnHasDescription('wilayah', 'Dibetulkan pengurus', $jamaahLuar);
    }

    public function test_ikuti_deteksi_mengembalikan_tebakan(): void
    {
        $petugas = User::factory()->withRoles(Role::DataJamaah)->create();

        $jamaah = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Warga Menganti',
            'alamat' => 'Jl. Raya Benowo 12',
        ]);

        app(DataJamaah::class)->tetapkanWilayah($jamaah, Wilayah::DalamPerum, $petugas);
        $this->assertSame(Wilayah::DalamPerum, $jamaah->fresh()->wilayah);
        $this->assertTrue($jamaah->fresh()->wilayah_manual);

        $dikembalikan = app(DataJamaah::class)->tetapkanWilayah($jamaah, null, $petugas);
        $this->assertSame(Wilayah::LuarPerum, $dikembalikan->wilayah);
        $this->assertFalse($dikembalikan->wilayah_manual);

        // Kembalikan lagi lewat aksi panel "Ikuti deteksi alamat".
        app(DataJamaah::class)->tetapkanWilayah($jamaah, Wilayah::DalamPerum, $petugas);

        Livewire::actingAs($petugas)
            ->test(ListJamaah::class)
            ->callAction(TestAction::make('ubahWilayah')->table($jamaah), data: [
                'wilayah' => 'otomatis',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertTableColumnFormattedStateSet('wilayah', 'Luar perum', record: $jamaah)
            ->assertTableColumnDoesNotHaveDescription('wilayah', 'Dibetulkan pengurus', $jamaah);

        $jamaah->refresh();
        $this->assertSame(Wilayah::LuarPerum, $jamaah->wilayah);
        $this->assertFalse($jamaah->wilayah_manual);
    }

    public function test_pimpinan_dan_peran_lain_tidak_bisa_ubah_wilayah(): void
    {
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $jamaahBiasa = User::factory()->create();

        $target = Jamaah::factory()->create([
            'user_id' => null,
            'alamat' => 'Bukit Palma',
        ]);

        $dataJamaah = app(DataJamaah::class);

        foreach ([$pimpinan, $bendahara, $admin, $jamaahBiasa] as $pengguna) {
            try {
                $dataJamaah->tetapkanWilayah($target, Wilayah::DalamPerum, $pengguna);
                $this->fail('Pengguna tanpa hak update seharusnya ditolak mengubah Wilayah.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $target->refresh();
        $this->assertSame(Wilayah::PerluDicek, $target->wilayah);
        $this->assertFalse($target->wilayah_manual);

        $komponen = Livewire::actingAs($pimpinan)
            ->test(ListJamaah::class)
            ->assertOk()
            ->assertActionHidden(TestAction::make('ubahWilayah')->table($target));

        try {
            $komponen->call('mountAction', 'ubahWilayah', [], [
                'table' => true,
                'recordKey' => (string) $target->getKey(),
            ]);
        } catch (AuthorizationException) {
        }

        $this->assertSame([], $komponen->get('mountedActions'));
    }

    public function test_perlu_dicek_tidak_bisa_dipilih_manual(): void
    {
        $petugas = User::factory()->withRoles(Role::DataJamaah)->create();
        $jamaah = Jamaah::factory()->create([
            'user_id' => null,
            'alamat' => 'Jl. Raya Benowo 12',
        ]);

        try {
            app(DataJamaah::class)->tetapkanWilayah($jamaah, Wilayah::PerluDicek, $petugas);
            $this->fail('Wilayah Perlu dicek seharusnya ditolak saat ditetapkan manual.');
        } catch (DonasiException $e) {
            $this->assertSame('Pilih Dalam perum atau Luar perum.', $e->getMessage());
        }

        $jamaah->refresh();
        $this->assertSame(Wilayah::LuarPerum, $jamaah->wilayah);
        $this->assertFalse($jamaah->wilayah_manual);

        Livewire::actingAs($petugas)
            ->test(ListJamaah::class)
            ->callAction(TestAction::make('ubahWilayah')->table($jamaah), data: [
                'wilayah' => Wilayah::PerluDicek->value,
            ])
            ->assertHasFormErrors(['wilayah']);

        $this->assertSame(Wilayah::LuarPerum, $jamaah->fresh()->wilayah);
    }

    public function test_filter_wilayah(): void
    {
        $petugas = User::factory()->withRoles(Role::DataJamaah)->create([
            'name' => 'Petugas Filter',
        ]);

        $dalam = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Warga Dalam Perum',
            'alamat' => 'Bukit Palma Blok C5/55',
        ]);
        $luar = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Warga Luar Perum',
            'alamat' => 'Jl. Raya Benowo 12',
        ]);
        $perluDicek = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Warga Perlu Dicek',
            'alamat' => 'Bukit Palma',
        ]);

        Livewire::actingAs($petugas)
            ->test(ListJamaah::class)
            ->assertCanSeeTableRecords([$petugas->jamaah, $dalam, $luar, $perluDicek])
            ->filterTable('wilayah', Wilayah::DalamPerum->value)
            ->assertCanSeeTableRecords([$petugas->jamaah, $dalam])
            ->assertCanNotSeeTableRecords([$luar, $perluDicek])
            ->filterTable('wilayah', Wilayah::LuarPerum->value)
            ->assertCanSeeTableRecords([$luar])
            ->assertCanNotSeeTableRecords([$petugas->jamaah, $dalam, $perluDicek])
            ->filterTable('wilayah', Wilayah::PerluDicek->value)
            ->assertCanSeeTableRecords([$perluDicek])
            ->assertCanNotSeeTableRecords([$petugas->jamaah, $dalam, $luar]);
    }

    public function test_widget_jumlah_per_wilayah(): void
    {
        $petugasTanpaJamaah = User::factory()->withRoles(Role::DataJamaah)->tanpaDataDiri()->create();

        Livewire::actingAs($petugasTanpaJamaah)
            ->test(WilayahJamaah::class)
            ->assertOk()
            ->assertSeeInOrder(['Dalam perum', '0', 'Luar perum', '0', 'Perlu dicek', '0']);

        $petugas = User::factory()->withRoles(Role::DataJamaah)->create([
            'name' => 'Petugas Widget',
        ]);

        $dalam = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Ahmad Dalam',
            'alamat' => 'Bukit Palma Blok C5/55',
        ]);
        $luar = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Budi Luar',
            'alamat' => 'Jl. Raya Benowo 12',
        ]);
        $perluDicek1 = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Citra Dicek',
            'alamat' => 'Bukit Palma',
        ]);
        $perluDicek2 = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Dedi Dicek',
            'alamat' => 'Surabaya',
        ]);
        $perluDicek3 = Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Eko Dicek',
            'alamat' => 'Blok C5',
        ]);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $widget = Livewire::actingAs($petugas)
            ->test(WilayahJamaah::class)
            ->assertOk()
            ->assertSeeInOrder([
                'Wilayah Jamaah',
                'Dalam perum',
                '2',
                'Luar perum',
                '1',
                'Perlu dicek',
                '3',
                'Alamat belum terbaca. Periksa lalu tetapkan.',
            ]);

        $queryJamaah = collect(DB::getQueryLog())
            ->filter(fn (array $item): bool => str_contains(strtolower($item['query']), 'jamaah'))
            ->values();

        DB::disableQueryLog();

        $this->assertCount(1, $queryJamaah);
        $this->assertMatchesRegularExpression('/\bgroup\s+by\b/i', $queryJamaah->first()['query']);

        $html = $widget->html();
        $indexUrl = JamaahResource::getUrl('index');

        preg_match_all('/<a\b[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>/s', $html, $cocok, PREG_SET_ORDER);

        $tautanPerLabel = [];
        foreach ($cocok as $item) {
            $href = html_entity_decode($item[1], ENT_QUOTES);
            if (! str_starts_with($href, $indexUrl)) {
                continue;
            }

            foreach (Wilayah::cases() as $wilayah) {
                if (str_contains($item[2], $wilayah->label())) {
                    $tautanPerLabel[$wilayah->value] = $href;
                }
            }
        }

        $this->assertCount(3, $tautanPerLabel);

        $this->actingAs($petugas)
            ->get($tautanPerLabel[Wilayah::DalamPerum->value])
            ->assertOk()
            ->assertSee($dalam->nama)
            ->assertDontSee($luar->nama)
            ->assertDontSee($perluDicek1->nama);

        $this->actingAs($petugas)
            ->get($tautanPerLabel[Wilayah::LuarPerum->value])
            ->assertOk()
            ->assertSee($luar->nama)
            ->assertDontSee($dalam->nama)
            ->assertDontSee($perluDicek1->nama);

        $this->actingAs($petugas)
            ->get($tautanPerLabel[Wilayah::PerluDicek->value])
            ->assertOk()
            ->assertSee($perluDicek1->nama)
            ->assertSee($perluDicek2->nama)
            ->assertSee($perluDicek3->nama)
            ->assertDontSee($dalam->nama)
            ->assertDontSee($luar->nama);
    }

    public function test_widget_hanya_data_jamaah_dan_pimpinan(): void
    {
        $dataJamaah = User::factory()->withRoles(Role::DataJamaah)->create();
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();
        $jamaahBiasa = User::factory()->create();

        foreach ([$dataJamaah, $pimpinan] as $diizinkan) {
            $this->actingAs($diizinkan);
            $this->assertTrue(WilayahJamaah::canView());

            $this->actingAs($diizinkan)
                ->get('/dashboard')
                ->assertOk()
                ->assertSeeLivewire(WilayahJamaah::class)
                ->assertSee('Dalam perum')
                ->assertSee('Luar perum')
                ->assertSee('Perlu dicek');
        }

        foreach ([$admin, $bendahara, $sekretariat, $jamaahBiasa] as $ditolak) {
            $this->actingAs($ditolak);
            $this->assertFalse(WilayahJamaah::canView());
        }

        foreach ([$admin, $bendahara, $sekretariat] as $pengurusLain) {
            $this->actingAs($pengurusLain)
                ->get('/dashboard')
                ->assertOk()
                ->assertDontSeeLivewire(WilayahJamaah::class)
                ->assertDontSee('Dalam perum')
                ->assertDontSee('Luar perum')
                ->assertDontSee('Perlu dicek');
        }
    }
}

<?php

namespace Tests\Feature;

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Enums\Wilayah;
use App\Filament\Resources\Jamaah\Pages\CreateJamaah;
use App\Filament\Resources\Jamaah\Pages\EditJamaah;
use App\Models\Jamaah;
use App\Models\User;
use App\Support\DataJamaah;
use App\Support\ImporJamaah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class RapikanJamaahTest extends TestCase
{
    use RefreshDatabase;

    public function test_jamaah_create_dan_update_merapikan_nama_alamat_dan_menjaga_null(): void
    {
        $jamaah = Jamaah::create([
            'nama' => '  ahmad   BIN ali  ',
            'alamat' => 'c5/55',
        ]);

        $this->assertSame('Ahmad bin Ali', $jamaah->nama);
        $this->assertSame('Bukit Palma Blok C5 No. 55', $jamaah->alamat);
        $this->assertSame(Wilayah::DalamPerum, $jamaah->wilayah);

        $jamaah->update([
            'nama' => 'budi s.kom',
            'alamat' => null,
        ]);
        $jamaah->refresh();

        $this->assertSame('Budi S.Kom', $jamaah->nama);
        $this->assertNull($jamaah->alamat);
        $this->assertSame(Wilayah::PerluDicek, $jamaah->wilayah);
    }

    public function test_simpan_data_diri_merapikan_nama_dan_alamat(): void
    {
        $user = User::factory()->tanpaDataDiri()->create();

        $jamaah = app(DataJamaah::class)->simpanDataDiri($user, [
            'nama' => "ma'ruf   amin",
            'no_wa' => '081234567890',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'Perumahan Bukit Palma C5/55, pakal, surabaya',
        ]);

        $this->assertSame("Ma'ruf Amin", $jamaah->nama);
        $this->assertSame('Bukit Palma Blok C5 No. 55, Pakal, Surabaya', $jamaah->alamat);
        $this->assertSame(Wilayah::DalamPerum, $jamaah->wilayah);

        $diperbarui = app(DataJamaah::class)->simpanDataDiri($user, [
            'nama' => 'kresnayana nanda a.',
            'no_wa' => '081234567890',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'jln benowo gg 3 kel romokalisari kec benowo',
        ]);

        $this->assertSame('Kresnayana Nanda A.', $diperbarui->nama);
        $this->assertSame('Jl. Benowo Gg. 3 Kel. Romokalisari Kec. Benowo', $diperbarui->alamat);
        $this->assertSame(Wilayah::LuarPerum, $diperbarui->wilayah);
    }

    public function test_form_jamaah_pengurus_merapikan_nama_dan_alamat(): void
    {
        $petugas = User::factory()->withRoles(Role::DataJamaah)->create();

        Livewire::actingAs($petugas)
            ->test(CreateJamaah::class)
            ->fillForm([
                'nama' => 'h. ahmad',
                'no_wa' => null,
                'jenis_kelamin' => JenisKelamin::LakiLaki->value,
                'alamat' => 'BUKIT PALMA, BLOK AA-12/7B',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $jamaah = Jamaah::query()->where('nama', 'H. Ahmad')->firstOrFail();
        $this->assertSame('H. Ahmad', $jamaah->nama);
        $this->assertSame('Bukit Palma Blok AA-12 No. 7B', $jamaah->alamat);
        $this->assertSame(Wilayah::DalamPerum, $jamaah->wilayah);

        Livewire::actingAs($petugas)
            ->test(EditJamaah::class, ['record' => $jamaah->getRouteKey()])
            ->fillForm([
                'nama' => 'siti binti umar',
                'alamat' => 'jl. raya menganti no 5 rt 3 rw 2',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $jamaah->refresh();
        $this->assertSame('Siti binti Umar', $jamaah->nama);
        $this->assertSame('Jl. Raya Menganti No. 5 RT 3 RW 2', $jamaah->alamat);
        $this->assertSame(Wilayah::LuarPerum, $jamaah->wilayah);
    }

    public function test_impor_jamaah_merapikan_nama_dan_alamat(): void
    {
        $petugas = User::factory()->withRoles(Role::DataJamaah)->tanpaDataDiri()->create();

        $csv = "nama;alamat;wa;jenis kelamin\n"
            ."  nur   aini ;bukit palma c5 38;081200000081;Perempuan\n";

        $jumlah = ImporJamaah::simpan($csv, [2], $petugas);

        $this->assertSame(1, $jumlah);
        $jamaah = Jamaah::query()->where('nama', 'Nur Aini')->firstOrFail();
        $this->assertSame('Bukit Palma Blok C5 No. 38', $jamaah->alamat);
        $this->assertSame(Wilayah::DalamPerum, $jamaah->wilayah);
    }

    public function test_wilayah_pengurus_bertahan_bila_alamat_sama_maknanya(): void
    {
        $petugas = User::factory()->withRoles(Role::DataJamaah)->create();
        $user = User::factory()->tanpaDataDiri()->create();
        $dataJamaah = app(DataJamaah::class);

        $jamaah = $dataJamaah->simpanDataDiri($user, [
            'nama' => 'Ahmad Fauzi',
            'no_wa' => '081234567890',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'Bukit Palma Blok C5 No. 55',
        ]);

        $dataJamaah->tetapkanWilayah($jamaah, Wilayah::LuarPerum, $petugas);
        $jamaah->refresh();
        $this->assertSame(Wilayah::LuarPerum, $jamaah->wilayah);
        $this->assertTrue($jamaah->wilayah_manual);

        $disimpanUlang = $dataJamaah->simpanDataDiri($user, [
            'nama' => 'Ahmad Fauzi',
            'no_wa' => '081234567890',
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'c5/55',
        ]);

        $this->assertSame('Bukit Palma Blok C5 No. 55', $disimpanUlang->alamat);
        $this->assertSame(Wilayah::LuarPerum, $disimpanUlang->wilayah);
        $this->assertTrue($disimpanUlang->wilayah_manual);
    }

    public function test_migrasi_merapikan_tanpa_mengubah_wilayah_dan_updated_at(): void
    {
        $waktuLama = '2026-11-15 09:30:00';

        $idDalamManualLuar = DB::table('jamaah')->insertGetId([
            'nama' => 'AHMAD   fauzi',
            'alamat' => 'c5/55',
            'wilayah' => Wilayah::LuarPerum->value,
            'wilayah_manual' => true,
            'created_at' => $waktuLama,
            'updated_at' => $waktuLama,
        ]);

        $idLuarPerluDicek = DB::table('jamaah')->insertGetId([
            'nama' => 'siti binti umar',
            'alamat' => 'jl. raya menganti no 5 rt 3 rw 2',
            'wilayah' => Wilayah::PerluDicek->value,
            'wilayah_manual' => false,
            'created_at' => $waktuLama,
            'updated_at' => $waktuLama,
        ]);

        $idAlamatNull = DB::table('jamaah')->insertGetId([
            'nama' => "ma'ruf amin",
            'alamat' => null,
            'wilayah' => Wilayah::PerluDicek->value,
            'wilayah_manual' => false,
            'created_at' => $waktuLama,
            'updated_at' => $waktuLama,
        ]);

        $migrasi = require database_path('migrations/2026_11_30_000013_rapikan_nama_alamat_jamaah.php');
        $migrasi->up();

        $barisPertama = DB::table('jamaah')->where('id', $idDalamManualLuar)->first();
        $this->assertNotNull($barisPertama);
        $this->assertSame('Ahmad Fauzi', $barisPertama->nama);
        $this->assertSame('Bukit Palma Blok C5 No. 55', $barisPertama->alamat);
        $this->assertSame(Wilayah::LuarPerum->value, $barisPertama->wilayah);
        $this->assertTrue((bool) $barisPertama->wilayah_manual);
        $this->assertSame($waktuLama, $barisPertama->updated_at);

        $barisKedua = DB::table('jamaah')->where('id', $idLuarPerluDicek)->first();
        $this->assertNotNull($barisKedua);
        $this->assertSame('Siti binti Umar', $barisKedua->nama);
        $this->assertSame('Jl. Raya Menganti No. 5 RT 3 RW 2', $barisKedua->alamat);
        $this->assertSame(Wilayah::PerluDicek->value, $barisKedua->wilayah);
        $this->assertFalse((bool) $barisKedua->wilayah_manual);
        $this->assertSame($waktuLama, $barisKedua->updated_at);

        $barisKetiga = DB::table('jamaah')->where('id', $idAlamatNull)->first();
        $this->assertNotNull($barisKetiga);
        $this->assertSame("Ma'ruf Amin", $barisKetiga->nama);
        $this->assertNull($barisKetiga->alamat);
        $this->assertSame(Wilayah::PerluDicek->value, $barisKetiga->wilayah);
        $this->assertSame($waktuLama, $barisKetiga->updated_at);

        $migrasi->down();

        $this->assertSame('Ahmad Fauzi', DB::table('jamaah')->where('id', $idDalamManualLuar)->value('nama'));
        $this->assertSame('Bukit Palma Blok C5 No. 55', DB::table('jamaah')->where('id', $idDalamManualLuar)->value('alamat'));
    }

    public function test_migrasi_melewati_baris_yang_hasil_perapiannya_kosong(): void
    {
        $waktuLama = '2026-11-15 09:30:00';

        $idNamaSpasi = DB::table('jamaah')->insertGetId([
            'nama' => '   ',
            'alamat' => 'c5/55',
            'wilayah' => Wilayah::PerluDicek->value,
            'wilayah_manual' => false,
            'created_at' => $waktuLama,
            'updated_at' => $waktuLama,
        ]);

        $idAlamatSpasi = DB::table('jamaah')->insertGetId([
            'nama' => 'ahmad fauzi',
            'alamat' => '   ',
            'wilayah' => Wilayah::PerluDicek->value,
            'wilayah_manual' => false,
            'created_at' => $waktuLama,
            'updated_at' => $waktuLama,
        ]);

        $migrasi = require database_path('migrations/2026_11_30_000013_rapikan_nama_alamat_jamaah.php');
        $migrasi->up();

        $barisNamaSpasi = DB::table('jamaah')->where('id', $idNamaSpasi)->first();
        $this->assertNotNull($barisNamaSpasi);
        $this->assertSame('   ', $barisNamaSpasi->nama);
        $this->assertSame('c5/55', $barisNamaSpasi->alamat);
        $this->assertSame($waktuLama, $barisNamaSpasi->updated_at);

        $barisAlamatSpasi = DB::table('jamaah')->where('id', $idAlamatSpasi)->first();
        $this->assertNotNull($barisAlamatSpasi);
        $this->assertSame('ahmad fauzi', $barisAlamatSpasi->nama);
        $this->assertSame('   ', $barisAlamatSpasi->alamat);
        $this->assertSame($waktuLama, $barisAlamatSpasi->updated_at);
    }
}

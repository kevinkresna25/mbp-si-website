<?php

namespace Tests\Feature;

use App\Models\AnggotaUnit;
use App\Models\Setting;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StrukturHalamanTest extends TestCase
{
    use RefreshDatabase;

    public function test_unit_utama_jumlah_dan_jalur(): void
    {
        $dewan = Unit::create(['nama' => 'Dewan Harian', 'urutan' => 1]);
        $ahmad = AnggotaUnit::create(['unit_id' => $dewan->id, 'jabatan' => 'Ketua Umum', 'nama' => 'Ahmad Fauzi', 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $dewan->id, 'jabatan' => 'Sekretaris Kosong', 'nama' => null, 'urutan' => 2]);

        $departemen = Unit::create(['nama' => 'Departemen Dakwah', 'parent_id' => $dewan->id, 'urutan' => 1]);
        $budi = AnggotaUnit::create(['unit_id' => $departemen->id, 'jabatan' => 'Koordinator', 'nama' => 'Budi Santoso', 'urutan' => 1]);

        $biro = Unit::create(['nama' => 'Biro Kajian', 'parent_id' => $departemen->id, 'urutan' => 1]);
        $siti = AnggotaUnit::create(['unit_id' => $biro->id, 'jabatan' => 'PJ Kajian', 'nama' => 'Siti Aminah', 'urutan' => 1]);

        $sie = Unit::create(['nama' => 'Sie Perlengkapan', 'parent_id' => $biro->id, 'urutan' => 1]);
        $hendra = AnggotaUnit::create(['unit_id' => $sie->id, 'jabatan' => 'Anggota Sie', 'nama' => 'Hendra Wijaya', 'urutan' => 1]);

        $remaja = Unit::create(['nama' => 'Remaja', 'urutan' => 2]);
        $naufal = AnggotaUnit::create(['unit_id' => $remaja->id, 'jabatan' => 'Ketua', 'nama' => 'Naufal Hidayat', 'urutan' => 1]);
        $salsabila = AnggotaUnit::create(['unit_id' => $remaja->id, 'jabatan' => 'Sekretaris', 'nama' => 'Salsabila Putri', 'urutan' => 2]);

        $unitUtama = Livewire::test('pages::struktur')->instance()->unitUtama;

        $this->assertCount(2, $unitUtama);

        $this->assertSame($dewan->id, $unitUtama[0]['id']);
        $this->assertSame('Dewan Harian', $unitUtama[0]['nama']);
        $this->assertSame(4, $unitUtama[0]['jumlah']);
        $this->assertSame([
            ['id' => $ahmad->id, 'jabatan' => 'Ketua Umum', 'nama' => 'Ahmad Fauzi'],
        ], $unitUtama[0]['anggota']);
        $this->assertSame([
            [
                'id' => $departemen->id,
                'nama' => 'Departemen Dakwah',
                'jalur' => [],
                'anggota' => [['id' => $budi->id, 'jabatan' => 'Koordinator', 'nama' => 'Budi Santoso']],
            ],
            [
                'id' => $biro->id,
                'nama' => 'Biro Kajian',
                'jalur' => ['Departemen Dakwah'],
                'anggota' => [['id' => $siti->id, 'jabatan' => 'PJ Kajian', 'nama' => 'Siti Aminah']],
            ],
            [
                'id' => $sie->id,
                'nama' => 'Sie Perlengkapan',
                'jalur' => ['Departemen Dakwah', 'Biro Kajian'],
                'anggota' => [['id' => $hendra->id, 'jabatan' => 'Anggota Sie', 'nama' => 'Hendra Wijaya']],
            ],
        ], $unitUtama[0]['sub']);

        $this->assertSame($remaja->id, $unitUtama[1]['id']);
        $this->assertSame('Remaja', $unitUtama[1]['nama']);
        $this->assertSame(2, $unitUtama[1]['jumlah']);
        $this->assertSame([
            ['id' => $naufal->id, 'jabatan' => 'Ketua', 'nama' => 'Naufal Hidayat'],
            ['id' => $salsabila->id, 'jabatan' => 'Sekretaris', 'nama' => 'Salsabila Putri'],
        ], $unitUtama[1]['anggota']);
        $this->assertSame([], $unitUtama[1]['sub']);
    }

    public function test_markup_unit_bernomor_dan_baris_anggota(): void
    {
        Setting::put('struktur.periode', '2026–2029');

        $dewan = Unit::create(['nama' => 'Dewan Harian', 'urutan' => 1]);
        $ahmad = AnggotaUnit::create(['unit_id' => $dewan->id, 'jabatan' => 'Ketua Umum', 'nama' => 'Ahmad Fauzi', 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $dewan->id, 'jabatan' => 'Sekretaris Kosong', 'nama' => null, 'urutan' => 2]);

        $departemen = Unit::create(['nama' => 'Departemen Dakwah', 'parent_id' => $dewan->id, 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $departemen->id, 'jabatan' => 'Koordinator', 'nama' => 'Budi Santoso', 'urutan' => 1]);

        $biro = Unit::create(['nama' => 'Biro Kajian', 'parent_id' => $departemen->id, 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $biro->id, 'jabatan' => 'PJ Kajian', 'nama' => 'Siti Aminah', 'urutan' => 1]);

        $sie = Unit::create(['nama' => 'Sie Perlengkapan', 'parent_id' => $biro->id, 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $sie->id, 'jabatan' => 'Anggota Sie', 'nama' => 'Hendra Wijaya', 'urutan' => 1]);

        $remaja = Unit::create(['nama' => 'Remaja', 'urutan' => 2]);
        AnggotaUnit::create(['unit_id' => $remaja->id, 'jabatan' => 'Ketua', 'nama' => 'Naufal Hidayat', 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $remaja->id, 'jabatan' => 'Sekretaris', 'nama' => 'Salsabila Putri', 'urutan' => 2]);

        $response = $this->get(route('struktur'));
        $response->assertOk()
            ->assertSee('<span class="struktur-no" aria-hidden="true">01</span>', false)
            ->assertSee('<span class="struktur-no" aria-hidden="true">02</span>', false)
            ->assertSee('<h2 id="unit-'.$dewan->id.'">Dewan Harian</h2>', false)
            ->assertSee('<span class="struktur-jumlah">4 orang</span>', false)
            ->assertSee('<h2 id="unit-'.$remaja->id.'">Remaja</h2>', false)
            ->assertSee('<span class="struktur-jumlah">2 orang</span>', false)
            ->assertSee('<h3 id="unit-'.$departemen->id.'">Departemen Dakwah</h3>', false)
            ->assertSee('<h3 id="unit-'.$biro->id.'"><span class="struktur-jalur">Departemen Dakwah › </span>Biro Kajian</h3>', false)
            ->assertSee('<h3 id="unit-'.$sie->id.'"><span class="struktur-jalur">Departemen Dakwah › Biro Kajian › </span>Sie Perlengkapan</h3>', false)
            ->assertSee('Periode 2026–2029')
            ->assertDontSee('<h4', false)
            ->assertDontSee('Ketua Umum — Ahmad Fauzi');

        $html = $response->getContent();

        $this->assertMatchesRegularExpression('/<h1\b[^>]*>\s*Struktur Organisasi\s*<\/h1>/', $html);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('profil'), '/').'")(?=[^>]*wire:navigate)(?=[^>]*class="[^"]*\bstruktur-tautan\b[^"]*")[^>]*>.*?Profil.*?<\/a>/s',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/<div\b[^>]*wire:key="anggota-'.$ahmad->id.'"[^>]*>\s*<dt>Ketua Umum<\/dt>\s*<dd>Ahmad Fauzi<\/dd>\s*<\/div>/s',
            $html,
        );

        $this->assertSame(1, preg_match('/<main\b[^>]*>(.*?)<\/main>/s', $html, $cocokMain));
        $this->assertDoesNotMatchRegularExpression('/\b(?:ml|pl)-\d+|\bborder-l-2\b/', $cocokMain[1]);
    }

    public function test_kosong(): void
    {
        $unitKosong = Unit::create(['nama' => 'Unit Belum Terisi', 'urutan' => 1]);
        AnggotaUnit::create(['unit_id' => $unitKosong->id, 'jabatan' => 'Ketua Kosong', 'nama' => null, 'urutan' => 1]);

        $this->get(route('struktur'))
            ->assertOk()
            ->assertSee('<p class="struktur-kosong">Susunan pengurus belum diisi.</p>', false)
            ->assertDontSee('struktur-daftar');
    }
}

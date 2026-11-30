<?php

namespace Tests\Feature;

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Enums\Wilayah;
use App\Filament\Resources\Jamaah\JamaahResource;
use App\Filament\Resources\Jamaah\Pages\ImporJamaahPage;
use App\Filament\Resources\Jamaah\Pages\ListJamaah;
use App\Models\Jamaah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Livewire;
use Tests\TestCase;

class ImporJamaahPageTest extends TestCase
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

    public function test_akses_halaman_impor_hanya_data_jamaah_dan_aksi_di_daftar(): void
    {
        $this->assertArrayHasKey('impor', JamaahResource::getPages());
        $urlImpor = JamaahResource::getUrl('impor');
        $this->assertStringEndsWith('/dashboard/members/import', $urlImpor);

        Livewire::actingAs($this->petugas)
            ->test(ListJamaah::class)
            ->assertOk()
            ->assertActionVisible('impor')
            ->assertActionHasUrl('impor', $urlImpor);

        $this->actingAs($this->petugas)
            ->get($urlImpor)
            ->assertOk()
            ->assertSee('Di Excel: Simpan Sebagai → CSV.');

        Livewire::actingAs($this->petugas)
            ->test(ImporJamaahPage::class)
            ->assertOk()
            ->call('unduhContoh')
            ->assertFileDownloaded('contoh-impor-jamaah.csv');

        $penggunaDitolak = [
            User::factory()->withRoles(Role::Pimpinan)->create(),
            User::factory()->withRoles(Role::Sekretariat)->create(),
            User::factory()->withRoles(Role::Publikasi)->create(),
            User::factory()->withRoles(Role::Bendahara)->create(),
            User::factory()->withRoles(Role::StafKeuangan)->create(),
            User::factory()->withRoles(Role::PanitiaZakat)->create(),
            User::factory()->withRoles(Role::Inventaris)->create(),
            User::factory()->withRoles(Role::Admin)->create(),
            User::factory()->create(),
        ];

        Livewire::actingAs($penggunaDitolak[0])
            ->test(ListJamaah::class)
            ->assertOk()
            ->assertActionHidden('impor');

        foreach ($penggunaDitolak as $pengguna) {
            $this->actingAs($pengguna)
                ->get($urlImpor)
                ->assertForbidden();

            Livewire::actingAs($pengguna)
                ->test(ImporJamaahPage::class)
                ->assertForbidden();
        }
    }

    public function test_periksa_menampilkan_status_tabel_pilihan_bawaan_dan_label_kotak_pilih(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Ahmad Lama',
            'alamat' => 'Bukit Palma Blok A1/1',
            'no_wa' => '6281200000099',
        ]);

        $csv = "\xEF\xBB\xBFnama;alamat;wa;jenis kelamin\r\n"
            ."Budi Santoso;Bukit Palma Blok C5/55;081200000001;Laki-laki\r\n"
            ."Siti Aminah;Jl. Raya Menganti No. 12;;Perempuan\r\n"
            ."ahmad lama;Bukit Palma Blok B2/3;081300000002;L\r\n"
            ."Budi Santoso;Bukit Palma Blok D1/4;081400000003;P\r\n"
            ."Nomor Rusak;Bukit Palma Blok E1/5;6.28E+11;L\r\n"
            .";Bukit Palma Blok E1/6;081500000004;P\r\n";

        $berkas = UploadedFile::fake()->createWithContent('warga.csv', $csv);
        $jumlahSebelumPeriksa = Jamaah::query()->count();

        $komponen = Livewire::actingAs($this->petugas)
            ->test(ImporJamaahPage::class)
            ->fillForm(['berkas' => $berkas])
            ->call('periksa')
            ->assertHasNoFormErrors()
            ->assertSee('Siap: 2')
            ->assertSee('Mungkin sama: 2')
            ->assertSee('Salah: 2')
            ->assertSee('Budi Santoso')
            ->assertSee('Bukit Palma Blok C5/55')
            ->assertSee('6281200000001')
            ->assertSee('Laki-laki')
            ->assertSee('Siti Aminah')
            ->assertSee('Perempuan')
            ->assertSee('Nama sama dengan data yang sudah ada')
            ->assertSee('Nama sama dengan baris 2')
            ->assertSee('Nama wajib diisi.')
            ->assertSee('Impor 2 jamaah');

        $this->assertSame([2, 3], $komponen->get('barisDipilih'));
        $this->assertSame($jumlahSebelumPeriksa, Jamaah::query()->count());
        $this->assertDatabaseMissing('jamaah', ['nama' => 'Budi Santoso']);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $html = $komponen->html();
        $this->assertMatchesRegularExpression('/<label\b[^>]*for="impor-baris-2"[^>]*>.*?Budi Santoso.*?<\/label>/s', $html);
        $this->assertMatchesRegularExpression('/<label\b[^>]*for="impor-baris-4"[^>]*>.*?ahmad lama.*?<\/label>/s', $html);
        $this->assertMatchesRegularExpression('/<input\b[^>]*id="impor-baris-6"[^>]*disabled/s', $html);
        $this->assertMatchesRegularExpression('/<input\b[^>]*id="impor-baris-7"[^>]*disabled/s', $html);

        $this->assertMatchesRegularExpression('/<thead>\s*<tr>\s*<th\b[^>]*>Pilih<\/th>\s*<th\b[^>]*>Baris<\/th>/s', $html);
        $this->assertMatchesRegularExpression('/<tbody>(?:\s|<!--.*?-->)*<tr\b[^>]*>\s*<td>\s*<label\b[^>]*for="impor-baris-2"/s', $html);
        $this->assertStringNotContainsString('wire:model.live', $html);
        $this->assertMatchesRegularExpression('/<input\b[^>]*id="impor-baris-2"[^>]*wire:model="barisDipilih"/s', $html);
        $this->assertMatchesRegularExpression('/<button\b[^>]*wire:click="impor"[^>]*>.*?x-text="[^"]*\$wire\.barisDipilih[^"]*"[^>]*>.*?Impor 2 jamaah/s', $html);
        $this->assertMatchesRegularExpression('/<div\b(?=[^>]*class="[^"]*\bimpor-jamaah-tabel-bungkus\b[^"]*")(?=[^>]*role="region")(?=[^>]*tabindex="0")(?=[^>]*aria-label="[^"]+")[^>]*>/s', $html);

        $this->assertSame(1, preg_match('/\.dark\s+\.impor-jamaah-caption\s*\{[^}]*color:\s*(#[0-9a-fA-F]{6})\s*;/s', $html, $cocokWarna));
        $this->assertGreaterThanOrEqual(4.5, $this->rasioKontras($cocokWarna[1], '#1f2126'));
        $this->assertGreaterThanOrEqual(4.5, $this->rasioKontras($cocokWarna[1], '#2b2d33'));
    }

    public function test_berkas_sementara_dihapus_saat_diganti_dan_saat_baca_gagal(): void
    {
        Storage::fake('local');

        $komponen = Livewire::actingAs($this->petugas)
            ->test(ImporJamaahPage::class);

        $tmpStorage = FileUploadConfiguration::storage();
        $tmpDir = FileUploadConfiguration::directory();
        $tmpStorage->delete($tmpStorage->allFiles($tmpDir));

        $komponen->fillForm([
            'berkas' => UploadedFile::fake()->createWithContent('awal.csv', "nama;alamat\nSatu;Blok A1/1"),
        ]);

        $berkasAwal = $tmpStorage->allFiles($tmpDir);
        $this->assertNotEmpty($berkasAwal);

        // Mengganti berkas sebelum diperiksa menghapus berkas sementara lama.
        $komponen->fillForm([
            'berkas' => UploadedFile::fake()->createWithContent('kedua.csv', "nama;alamat\nDua;Blok A1/2"),
        ]);

        $berkasKedua = $tmpStorage->allFiles($tmpDir);
        $this->assertCount(count($berkasAwal), $berkasKedua);
        foreach ($berkasAwal as $pathLama) {
            $tmpStorage->assertMissing($pathLama);
        }

        // Mengganti berkas sesudah diperiksa menghapus berkas yang sudah diperiksa.
        $komponen->call('periksa')->assertHasNoFormErrors();
        $komponen->fillForm([
            'berkas' => UploadedFile::fake()->createWithContent('tanpa-alamat.csv', "nama;wa\nAhmad;081200000001"),
        ]);

        $berkasKetiga = $tmpStorage->allFiles($tmpDir);
        $this->assertCount(count($berkasAwal), $berkasKetiga);
        foreach ($berkasKedua as $pathLama) {
            $tmpStorage->assertMissing($pathLama);
        }

        // Saat ImporJamaah::baca gagal, berkas sementara dihapus.
        $komponen
            ->call('periksa')
            ->assertHasFormErrors(['berkas'])
            ->assertNotified('Kolom "nama" dan "alamat" harus ada di baris pertama.');

        $this->assertSame([], $tmpStorage->allFiles($tmpDir));
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_impor_membaca_ulang_berkas_sementara_notifikasi_dan_kembali_ke_daftar(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        Jamaah::factory()->create([
            'user_id' => null,
            'nama' => 'Impor Dua',
            'alamat' => 'Alamat Lama',
            'no_wa' => null,
        ]);

        // Memakai Windows-1252 sekaligus memastikan berkas Excel Indonesia diterima.
        $csv = "nama;alamat;wa;jenis kelamin\r\n"
            ."Caf\xE9 R\xE9za;Bukit Palma Blok C5/10 \x96 Lapangan;81200000011;Laki-laki\r\n"
            ."Impor Dua;Jl. Raya Menganti No. 20;081300000012;Perempuan\r\n"
            ."Tidak Dipilih;Bukit Palma Blok C5/11;081400000013;L\r\n";

        $berkas = UploadedFile::fake()->createWithContent('data-jamaah.csv', $csv);
        $jumlahAwal = Jamaah::query()->count();

        $komponen = Livewire::actingAs($this->petugas)
            ->test(ImporJamaahPage::class)
            ->fillForm(['berkas' => $berkas])
            ->call('periksa')
            ->assertHasNoFormErrors();

        // Hanya baris 2 dan 4 yang Siap; user mengaktifkan baris 3 (mungkin_sama) dan melepas baris 4.
        $this->assertSame([2, 4], $komponen->get('barisDipilih'));
        $this->assertSame($jumlahAwal, Jamaah::query()->count());

        $komponen
            ->set('barisDipilih', [2, 3])
            ->assertSee('Impor 2 jamaah')
            ->call('impor')
            ->assertNotified('2 jamaah ditambahkan.')
            ->assertRedirect(JamaahResource::getUrl('index'));

        $this->assertSame($jumlahAwal + 2, Jamaah::query()->count());

        $reza = Jamaah::query()->where('nama', 'Café Réza')->firstOrFail();
        $this->assertSame('Bukit Palma Blok C5 No. 10 – Lapangan', $reza->alamat);
        $this->assertSame('6281200000011', $reza->no_wa);
        $this->assertSame(JenisKelamin::LakiLaki, $reza->jenis_kelamin);
        $this->assertSame(Wilayah::DalamPerum, $reza->wilayah);

        $duaBaru = Jamaah::query()
            ->where('nama', 'Impor Dua')
            ->where('alamat', 'Jl. Raya Menganti No. 20')
            ->firstOrFail();
        $this->assertSame('6281300000012', $duaBaru->no_wa);
        $this->assertSame(JenisKelamin::Perempuan, $duaBaru->jenis_kelamin);
        $this->assertSame(Wilayah::LuarPerum, $duaBaru->wilayah);

        $this->assertDatabaseMissing('jamaah', ['nama' => 'Tidak Dipilih']);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_baris_salah_yang_dipalsukan_terpilih_tetap_ditolak(): void
    {
        Storage::fake('local');
        $jumlahAwal = Jamaah::query()->count();

        $csv = "nama;alamat;wa;jenis kelamin\n"
            ."Warga Sah;Bukit Palma Blok A1/1;081200000021;L\n"
            ."Warga Salah;Bukit Palma Blok A1/2;6.28E+11;L\n";

        $komponen = Livewire::actingAs($this->petugas)
            ->test(ImporJamaahPage::class)
            ->fillForm(['berkas' => UploadedFile::fake()->createWithContent('campur.csv', $csv)])
            ->call('periksa')
            ->assertHasNoFormErrors();

        $this->assertSame([2], $komponen->get('barisDipilih'));

        // Memalsukan hanya baris salah → tidak ada yang disimpan dan tidak redirect.
        $komponen
            ->set('barisDipilih', [3])
            ->call('impor')
            ->assertNoRedirect()
            ->assertNotified('Tidak ada baris sah yang dipilih untuk diimpor.');

        $this->assertSame($jumlahAwal, Jamaah::query()->count());
        $this->assertDatabaseMissing('jamaah', ['nama' => 'Warga Sah']);
        $this->assertDatabaseMissing('jamaah', ['nama' => 'Warga Salah']);

        // Memalsukan baris salah bersama baris siap → hanya baris siap yang disimpan.
        $komponen
            ->set('barisDipilih', [2, 3])
            ->call('impor')
            ->assertNotified('1 jamaah ditambahkan.')
            ->assertRedirect(JamaahResource::getUrl('index'));

        $this->assertSame($jumlahAwal + 1, Jamaah::query()->count());
        $this->assertDatabaseHas('jamaah', ['nama' => 'Warga Sah']);
        $this->assertDatabaseMissing('jamaah', ['nama' => 'Warga Salah']);
    }

    public function test_berkas_bukan_csv_dan_melebihi_satu_mb_ditolak(): void
    {
        Storage::fake('local');

        $berkasDitolak = [
            UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->image('foto.jpg', 100, 100),
            UploadedFile::fake()->createWithContent('catatan.txt', "nama;alamat\nBudi;Blok A1/1"),
            UploadedFile::fake()->createWithContent('palsu.csv', "%PDF-1.4\n1 0 obj\n"),
            UploadedFile::fake()->create('besar.csv', 1025, 'text/csv'),
        ];

        foreach ($berkasDitolak as $berkas) {
            $komponen = Livewire::actingAs($this->petugas)
                ->test(ImporJamaahPage::class)
                ->fillForm(['berkas' => $berkas])
                ->call('periksa')
                ->assertHasFormErrors(['berkas']);

            $this->assertFalse($komponen->get('sudahDiperiksa'));
        }

        // Tanpa berkas juga ditolak.
        Livewire::actingAs($this->petugas)
            ->test(ImporJamaahPage::class)
            ->call('periksa')
            ->assertHasFormErrors(['berkas']);
    }

    public function test_galat_konten_exception_tampil_dan_mengosongkan_pratinjau(): void
    {
        Storage::fake('local');

        $komponen = Livewire::actingAs($this->petugas)
            ->test(ImporJamaahPage::class)
            ->fillForm([
                'berkas' => UploadedFile::fake()->createWithContent('sah.csv', "nama;alamat\nBudi;Blok A1/1"),
            ])
            ->call('periksa')
            ->assertHasNoFormErrors();

        $this->assertTrue($komponen->get('sudahDiperiksa'));

        // Mengunggah berkas yang memicu KontenException membersihkan pratinjau lama dan menampilkan pesan galat.
        $komponen
            ->fillForm([
                'berkas' => UploadedFile::fake()->createWithContent('tanpa-alamat.csv', "nama;wa\nAhmad;081200000031"),
            ])
            ->call('periksa')
            ->assertHasFormErrors(['berkas'])
            ->assertNotified('Kolom "nama" dan "alamat" harus ada di baris pertama.')
            ->assertSee('Kolom "nama" dan "alamat" harus ada di baris pertama.');

        $this->assertFalse($komponen->get('sudahDiperiksa'));
        $this->assertSame([], $komponen->get('pratinjau'));

        // Berkas tanpa baris data.
        Livewire::actingAs($this->petugas)
            ->test(ImporJamaahPage::class)
            ->fillForm([
                'berkas' => UploadedFile::fake()->createWithContent('kosong.csv', "nama;alamat\r\n"),
            ])
            ->call('periksa')
            ->assertHasFormErrors(['berkas'])
            ->assertNotified('Berkas tidak berisi data.')
            ->assertSee('Berkas tidak berisi data.');
    }

    public function test_isi_berkas_tidak_ditulis_ke_log(): void
    {
        Storage::fake('local');

        $catatanLog = [];
        Log::listen(function (MessageLogged $event) use (&$catatanLog): void {
            $catatanLog[] = $event->message.' '.json_encode($event->context);
        });

        $penandaRahasia = 'RahasiaImporUnik991122';
        $csv = "nama;alamat;wa\n{$penandaRahasia};Bukit Palma Blok Z9/99;081299998888\n";

        Livewire::actingAs($this->petugas)
            ->test(ImporJamaahPage::class)
            ->fillForm(['berkas' => UploadedFile::fake()->createWithContent('rahasia.csv', $csv)])
            ->call('periksa')
            ->call('impor')
            ->assertRedirect(JamaahResource::getUrl('index'));

        foreach ($catatanLog as $entri) {
            $this->assertStringNotContainsString($penandaRahasia, $entri);
            $this->assertStringNotContainsString('081299998888', $entri);
        }
    }

    private function rasioKontras(string $hexA, string $hexB): float
    {
        $lumA = $this->luminansiRelatif($hexA);
        $lumB = $this->luminansiRelatif($hexB);
        $terang = max($lumA, $lumB);
        $gelap = min($lumA, $lumB);

        return ($terang + 0.05) / ($gelap + 0.05);
    }

    private function luminansiRelatif(string $hex): float
    {
        $bersih = ltrim($hex, '#');
        $komponen = array_map(function (string $pasang): float {
            $srgb = hexdec($pasang) / 255;

            return $srgb <= 0.03928
                ? $srgb / 12.92
                : (($srgb + 0.055) / 1.055) ** 2.4;
        }, str_split($bersih, 2));

        return (0.2126 * $komponen[0]) + (0.7152 * $komponen[1]) + (0.0722 * $komponen[2]);
    }
}

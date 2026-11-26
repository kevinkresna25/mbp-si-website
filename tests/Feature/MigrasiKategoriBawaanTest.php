<?php

namespace Tests\Feature;

use App\Enums\Arah;
use App\Enums\JenisKategori;
use App\Enums\JenisTransaksi;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MigrasiKategoriBawaanTest extends TestCase
{
    use RefreshDatabase;

    private const string MIGRASI_PATH = 'migrations/2026_11_26_000009_sederhanakan_kategori_bawaan.php';

    /**
     * @var list<string>
     */
    private const array KATEGORI_LAMA_PEMASUKAN = [
        'Infaq Kotak Jumat',
        'Infaq Kotak Harian',
        'Infaq Transfer',
        'Zakat Fitrah',
        'Zakat Mal',
        'Pemasukan Lain-lain',
    ];

    /**
     * @var list<string>
     */
    private const array KATEGORI_LAMA_PENGELUARAN = [
        'Listrik dan Air',
        'Honor Imam dan Khatib',
        'Honor Marbot',
        'Kebersihan dan Perawatan',
        'Kegiatan Dakwah',
        'Konsumsi',
        'ATK dan Administrasi',
        'Penyaluran Zakat',
        'Pembangunan dan Renovasi',
        'Pengeluaran Lain-lain',
    ];

    public function test_basis_data_baru_hanya_dua_kategori(): void
    {
        $semua = Kategori::query()->orderBy('jenis')->orderBy('nama')->get();

        $this->assertCount(2, $semua);

        $pemasukan = $semua->firstWhere('jenis', JenisKategori::Pemasukan);
        $this->assertNotNull($pemasukan);
        $this->assertSame('Pemasukan Umum', $pemasukan->nama);
        $this->assertTrue($pemasukan->aktif);

        $pengeluaran = $semua->firstWhere('jenis', JenisKategori::Pengeluaran);
        $this->assertNotNull($pengeluaran);
        $this->assertSame('Pengeluaran Umum', $pengeluaran->nama);
        $this->assertTrue($pengeluaran->aktif);
    }

    public function test_kategori_lama_yang_tidak_dipakai_dihapus(): void
    {
        $path = database_path(self::MIGRASI_PATH);
        $this->assertFileExists($path);

        $migrasi = require $path;

        // Simulasikan kondisi tepat sesudah 000008 pada database lama yang memiliki 16 kategori awal.
        DB::table('kategori')->delete();

        $waktu = '2026-11-24 08:00:00';
        $baris = [];

        foreach (self::KATEGORI_LAMA_PEMASUKAN as $nama) {
            $baris[] = [
                'nama' => $nama,
                'jenis' => JenisKategori::Pemasukan->value,
                'aktif' => true,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ];
        }

        foreach (self::KATEGORI_LAMA_PENGELUARAN as $nama) {
            $baris[] = [
                'nama' => $nama,
                'jenis' => JenisKategori::Pengeluaran->value,
                'aktif' => true,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ];
        }

        DB::table('kategori')->insert($baris);

        $user = User::factory()->create();
        $danaId = Dana::query()->where('kode', 'operasional')->value('id');
        $rekeningId = Rekening::query()->where('nama', 'Kas Tunai')->value('id');
        $infaqJumatId = DB::table('kategori')
            ->where('nama', 'Infaq Kotak Jumat')
            ->where('jenis', JenisKategori::Pemasukan->value)
            ->value('id');

        DB::table('transaksi')->insert([
            'tanggal' => '2026-11-24',
            'jenis' => JenisTransaksi::Biasa->value,
            'arah' => Arah::Masuk->value,
            'dana_id' => $danaId,
            'rekening_id' => $rekeningId,
            'kategori_id' => $infaqJumatId,
            'nominal' => 100_000,
            'dibuat_oleh' => $user->id,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        $migrasi->up();

        $this->assertSame(3, Kategori::query()->count());

        $infaqJumat = Kategori::query()
            ->where('nama', 'Infaq Kotak Jumat')
            ->where('jenis', JenisKategori::Pemasukan)
            ->first();
        $this->assertNotNull($infaqJumat);
        $this->assertTrue($infaqJumat->aktif);

        $namaLamaLain = array_values(array_diff(
            [...self::KATEGORI_LAMA_PEMASUKAN, ...self::KATEGORI_LAMA_PENGELUARAN],
            ['Infaq Kotak Jumat'],
        ));
        $this->assertSame(0, Kategori::query()->whereIn('nama', $namaLamaLain)->count());

        $this->assertDatabaseHas('kategori', [
            'nama' => 'Pemasukan Umum',
            'jenis' => JenisKategori::Pemasukan->value,
            'aktif' => true,
        ]);
        $this->assertDatabaseHas('kategori', [
            'nama' => 'Pengeluaran Umum',
            'jenis' => JenisKategori::Pengeluaran->value,
            'aktif' => true,
        ]);

        $migrasi->down();

        $this->assertSame(3, Kategori::query()->count());
    }

    public function test_kategori_umum_tidak_digandakan(): void
    {
        $path = database_path(self::MIGRASI_PATH);
        $this->assertFileExists($path);

        $migrasi = require $path;

        DB::table('kategori')->where('nama', 'Pengeluaran Umum')->delete();
        $this->assertSame(1, Kategori::query()
            ->where('nama', 'Pemasukan Umum')
            ->where('jenis', JenisKategori::Pemasukan)
            ->count());

        $migrasi->up();
        $migrasi->up();

        $this->assertSame(1, Kategori::query()
            ->where('nama', 'Pemasukan Umum')
            ->where('jenis', JenisKategori::Pemasukan)
            ->count());
        $this->assertSame(1, Kategori::query()
            ->where('nama', 'Pengeluaran Umum')
            ->where('jenis', JenisKategori::Pengeluaran)
            ->count());
        $this->assertSame(2, Kategori::query()->count());
    }
}

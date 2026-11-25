<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrasiAlamatJamaahTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrasi_mengubah_kolom_alamat_dan_mengisi_wilayah_manual(): void
    {
        $this->assertTrue(Schema::hasColumn('jamaah', 'wilayah'));

        $migrasi = require database_path('migrations/2026_11_25_000004_ubah_alamat_jamaah.php');
        $migrasi->down();

        $idBarisLama = [];
        $idTanpaJenisKelamin = null;

        try {
            $this->assertTrue(Schema::hasColumns('jamaah', ['di_bukit_palma', 'blok', 'alamat', 'jenis_kelamin']));
            $this->assertFalse(Schema::hasColumn('jamaah', 'wilayah'));
            $this->assertFalse(Schema::hasColumn('jamaah', 'wilayah_manual'));

            $waktuLama = '2026-11-20 08:00:00';

            $idBlok = DB::table('jamaah')->insertGetId([
                'nama' => 'Jamaah Blok C5',
                'jenis_kelamin' => 'laki_laki',
                'di_bukit_palma' => true,
                'blok' => 'C-5',
                'alamat' => null,
                'created_at' => $waktuLama,
                'updated_at' => $waktuLama,
            ]);
            $idBarisLama[] = $idBlok;

            $idBlokNull = DB::table('jamaah')->insertGetId([
                'nama' => 'Jamaah Tanpa Blok Null',
                'jenis_kelamin' => 'perempuan',
                'di_bukit_palma' => true,
                'blok' => null,
                'alamat' => null,
                'created_at' => $waktuLama,
                'updated_at' => $waktuLama,
            ]);
            $idBarisLama[] = $idBlokNull;

            $idBlokKosong = DB::table('jamaah')->insertGetId([
                'nama' => 'Jamaah Tanpa Blok Kosong',
                'jenis_kelamin' => 'laki_laki',
                'di_bukit_palma' => true,
                'blok' => '   ',
                'alamat' => null,
                'created_at' => $waktuLama,
                'updated_at' => $waktuLama,
            ]);
            $idBarisLama[] = $idBlokKosong;

            $idLuar = DB::table('jamaah')->insertGetId([
                'nama' => 'Jamaah Luar Perum',
                'jenis_kelamin' => 'perempuan',
                'di_bukit_palma' => false,
                'blok' => null,
                'alamat' => 'Jl. Raya Benowo 12',
                'created_at' => $waktuLama,
                'updated_at' => $waktuLama,
            ]);
            $idBarisLama[] = $idLuar;

            $migrasi->up();

            $this->assertTrue(Schema::hasColumns('jamaah', ['wilayah', 'wilayah_manual', 'alamat', 'jenis_kelamin']));
            $this->assertTrue(Schema::hasIndex('jamaah', ['wilayah']));
            $this->assertFalse(Schema::hasColumn('jamaah', 'di_bukit_palma'));
            $this->assertFalse(Schema::hasColumn('jamaah', 'blok'));

            $barisBlok = DB::table('jamaah')->where('id', $idBlok)->first();
            $this->assertNotNull($barisBlok);
            $this->assertSame('Bukit Palma Blok C-5', $barisBlok->alamat);
            $this->assertSame('dalam_perum', $barisBlok->wilayah);
            $this->assertTrue((bool) $barisBlok->wilayah_manual);
            $this->assertSame($waktuLama, $barisBlok->updated_at);

            $barisBlokNull = DB::table('jamaah')->where('id', $idBlokNull)->first();
            $this->assertNotNull($barisBlokNull);
            $this->assertSame('Bukit Palma', $barisBlokNull->alamat);
            $this->assertSame('dalam_perum', $barisBlokNull->wilayah);
            $this->assertTrue((bool) $barisBlokNull->wilayah_manual);
            $this->assertSame($waktuLama, $barisBlokNull->updated_at);

            $barisBlokKosong = DB::table('jamaah')->where('id', $idBlokKosong)->first();
            $this->assertNotNull($barisBlokKosong);
            $this->assertSame('Bukit Palma', $barisBlokKosong->alamat);
            $this->assertSame('dalam_perum', $barisBlokKosong->wilayah);
            $this->assertTrue((bool) $barisBlokKosong->wilayah_manual);
            $this->assertSame($waktuLama, $barisBlokKosong->updated_at);

            $barisLuar = DB::table('jamaah')->where('id', $idLuar)->first();
            $this->assertNotNull($barisLuar);
            $this->assertSame('Jl. Raya Benowo 12', $barisLuar->alamat);
            $this->assertSame('luar_perum', $barisLuar->wilayah);
            $this->assertTrue((bool) $barisLuar->wilayah_manual);
            $this->assertSame($waktuLama, $barisLuar->updated_at);

            $idTanpaJenisKelamin = DB::table('jamaah')->insertGetId([
                'nama' => 'Tanpa Jenis Kelamin',
                'jenis_kelamin' => null,
                'alamat' => 'Surabaya',
                'created_at' => $waktuLama,
                'updated_at' => $waktuLama,
            ]);

            $barisTanpaJenisKelamin = DB::table('jamaah')->where('id', $idTanpaJenisKelamin)->first();
            $this->assertNotNull($barisTanpaJenisKelamin);
            $this->assertNull($barisTanpaJenisKelamin->jenis_kelamin);
            $this->assertSame('perlu_dicek', $barisTanpaJenisKelamin->wilayah);
            $this->assertFalse((bool) $barisTanpaJenisKelamin->wilayah_manual);
        } finally {
            if (! Schema::hasColumn('jamaah', 'wilayah')) {
                $migrasi->up();
            }

            $semuaId = array_filter([...$idBarisLama, $idTanpaJenisKelamin]);
            if ($semuaId !== []) {
                DB::table('jamaah')->whereIn('id', $semuaId)->delete();
            }
        }
    }

    public function test_rollback_migrasi_mengembalikan_kolom_lama(): void
    {
        $this->assertTrue(Schema::hasColumn('jamaah', 'wilayah'));

        $waktuLama = '2026-11-20 08:00:00';

        $idDalam = DB::table('jamaah')->insertGetId([
            'nama' => 'Jamaah Dalam',
            'jenis_kelamin' => null,
            'alamat' => 'Bukit Palma Blok C5/55',
            'wilayah' => 'dalam_perum',
            'wilayah_manual' => false,
            'created_at' => $waktuLama,
            'updated_at' => $waktuLama,
        ]);

        $idLuar = DB::table('jamaah')->insertGetId([
            'nama' => 'Jamaah Luar',
            'jenis_kelamin' => 'perempuan',
            'alamat' => 'Jl. Raya Benowo 12',
            'wilayah' => 'luar_perum',
            'wilayah_manual' => true,
            'created_at' => $waktuLama,
            'updated_at' => $waktuLama,
        ]);

        $idPerlu = DB::table('jamaah')->insertGetId([
            'nama' => 'Jamaah Perlu Dicek',
            'jenis_kelamin' => null,
            'alamat' => 'Surabaya',
            'wilayah' => 'perlu_dicek',
            'wilayah_manual' => false,
            'created_at' => $waktuLama,
            'updated_at' => $waktuLama,
        ]);

        $migrasi = require database_path('migrations/2026_11_25_000004_ubah_alamat_jamaah.php');

        try {
            $migrasi->down();

            $this->assertTrue(Schema::hasColumns('jamaah', ['di_bukit_palma', 'blok', 'alamat', 'jenis_kelamin']));
            $this->assertFalse(Schema::hasColumn('jamaah', 'wilayah'));
            $this->assertFalse(Schema::hasColumn('jamaah', 'wilayah_manual'));

            $barisDalam = DB::table('jamaah')->where('id', $idDalam)->first();
            $this->assertNotNull($barisDalam);
            $this->assertTrue((bool) $barisDalam->di_bukit_palma);
            $this->assertNull($barisDalam->blok);
            $this->assertSame('Bukit Palma Blok C5/55', $barisDalam->alamat);
            $this->assertSame('laki_laki', $barisDalam->jenis_kelamin);

            $barisLuar = DB::table('jamaah')->where('id', $idLuar)->first();
            $this->assertNotNull($barisLuar);
            $this->assertFalse((bool) $barisLuar->di_bukit_palma);
            $this->assertNull($barisLuar->blok);
            $this->assertSame('Jl. Raya Benowo 12', $barisLuar->alamat);
            $this->assertSame('perempuan', $barisLuar->jenis_kelamin);

            $barisPerlu = DB::table('jamaah')->where('id', $idPerlu)->first();
            $this->assertNotNull($barisPerlu);
            $this->assertFalse((bool) $barisPerlu->di_bukit_palma);
            $this->assertNull($barisPerlu->blok);
            $this->assertSame('Surabaya', $barisPerlu->alamat);
            $this->assertSame('laki_laki', $barisPerlu->jenis_kelamin);
        } finally {
            DB::table('jamaah')->whereIn('id', [$idDalam, $idLuar, $idPerlu])->delete();
            if (! Schema::hasColumn('jamaah', 'wilayah')) {
                $migrasi->up();
            }
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\Dana;
use App\Models\Kategori;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrasiInfoBankTest extends TestCase
{
    use RefreshDatabase;

    private const string MIGRASI_PATH = 'migrations/2026_11_26_000008_pindah_info_bank_ke_rekening.php';

    public function test_info_bank_kanal_disalin_ke_rekening(): void
    {
        $path = database_path(self::MIGRASI_PATH);
        $this->assertFileExists($path);

        $migrasi = require $path;
        $migrasi->down();

        $rekeningIds = [];
        $kanalIds = [];

        try {
            $waktu = '2026-11-24 08:00:00';
            $danaId = Dana::query()->where('kode', 'operasional')->value('id');
            $kategoriId = Kategori::query()->value('id');

            $rekeningKosongId = DB::table('rekening')->insertGetId([
                'nama' => 'BSI Migrasi Satu',
                'jenis' => 'bank',
                'nomor' => null,
                'aktif' => true,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
            $rekeningIds[] = $rekeningKosongId;

            $kanalIds[] = DB::table('kanal_donasi')->insertGetId([
                'nama' => 'Kanal Migrasi Satu',
                'dana_id' => $danaId,
                'rekening_id' => $rekeningKosongId,
                'kategori_id' => $kategoriId,
                'bank' => 'BSI',
                'nomor_rekening' => '7123 456 789',
                'atas_nama' => 'Masjid Contoh',
                'qris' => null,
                'urutan' => 1,
                'aktif' => true,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);

            // Nilai Kanal yang terisi menimpa Rekening; kolom Kanal yang kosong tidak menimpa.
            $rekeningLamaId = DB::table('rekening')->insertGetId([
                'nama' => 'BRI Migrasi Dua',
                'jenis' => 'bank',
                'nomor' => '0000 1111',
                'aktif' => true,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
            $rekeningIds[] = $rekeningLamaId;

            $kanalIds[] = DB::table('kanal_donasi')->insertGetId([
                'nama' => 'Kanal Migrasi Dua',
                'dana_id' => $danaId,
                'rekening_id' => $rekeningLamaId,
                'kategori_id' => $kategoriId,
                'bank' => null,
                'nomor_rekening' => '8888 9999',
                'atas_nama' => '',
                'qris' => null,
                'urutan' => 2,
                'aktif' => true,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);

            $migrasi->up();

            $rekeningSatu = DB::table('rekening')->where('id', $rekeningKosongId)->first();
            $this->assertNotNull($rekeningSatu);
            $this->assertSame('BSI', $rekeningSatu->bank);
            $this->assertSame('7123 456 789', $rekeningSatu->nomor);
            $this->assertSame('Masjid Contoh', $rekeningSatu->atas_nama);

            $rekeningDua = DB::table('rekening')->where('id', $rekeningLamaId)->first();
            $this->assertNotNull($rekeningDua);
            $this->assertNull($rekeningDua->bank);
            $this->assertSame('8888 9999', $rekeningDua->nomor);
            $this->assertNull($rekeningDua->atas_nama);
        } finally {
            if (! Schema::hasColumn('rekening', 'bank')) {
                $migrasi->up();
            }

            if ($kanalIds !== []) {
                DB::table('kanal_donasi')->whereIn('id', $kanalIds)->delete();
            }

            if ($rekeningIds !== []) {
                DB::table('rekening')->whereIn('id', $rekeningIds)->delete();
            }
        }
    }

    public function test_kanal_pertama_menang(): void
    {
        $path = database_path(self::MIGRASI_PATH);
        $this->assertFileExists($path);

        $migrasi = require $path;
        $migrasi->down();

        $rekeningId = null;
        $kanalIds = [];

        try {
            $waktu = '2026-11-24 08:00:00';
            $danaId = Dana::query()->where('kode', 'operasional')->value('id');
            $kategoriId = Kategori::query()->value('id');

            $rekeningId = DB::table('rekening')->insertGetId([
                'nama' => 'Bank Multi Kanal',
                'jenis' => 'bank',
                'nomor' => null,
                'aktif' => true,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);

            // Kanal tanpa nomor_rekening dilewati meski id-nya paling kecil.
            $kanalIds[] = DB::table('kanal_donasi')->insertGetId([
                'nama' => 'Kanal QRIS Tanpa Nomor',
                'dana_id' => $danaId,
                'rekening_id' => $rekeningId,
                'kategori_id' => $kategoriId,
                'bank' => 'BCA',
                'nomor_rekening' => null,
                'atas_nama' => 'Bukan Ini',
                'qris' => 'kanal-qris/qris.png',
                'urutan' => 1,
                'aktif' => true,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);

            $kanalIds[] = DB::table('kanal_donasi')->insertGetId([
                'nama' => 'Kanal Pertama Bernomor',
                'dana_id' => $danaId,
                'rekening_id' => $rekeningId,
                'kategori_id' => $kategoriId,
                'bank' => 'BSI',
                'nomor_rekening' => '7001112223',
                'atas_nama' => 'Masjid Pertama',
                'qris' => null,
                'urutan' => 2,
                'aktif' => true,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);

            $kanalIds[] = DB::table('kanal_donasi')->insertGetId([
                'nama' => 'Kanal Kedua Bernomor',
                'dana_id' => $danaId,
                'rekening_id' => $rekeningId,
                'kategori_id' => $kategoriId,
                'bank' => 'Mandiri',
                'nomor_rekening' => '9009998887',
                'atas_nama' => 'Masjid Kedua',
                'qris' => null,
                'urutan' => 3,
                'aktif' => true,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);

            $migrasi->up();

            $rekening = DB::table('rekening')->where('id', $rekeningId)->first();
            $this->assertNotNull($rekening);
            $this->assertSame('BSI', $rekening->bank);
            $this->assertSame('7001112223', $rekening->nomor);
            $this->assertSame('Masjid Pertama', $rekening->atas_nama);
        } finally {
            if (! Schema::hasColumn('rekening', 'bank')) {
                $migrasi->up();
            }

            if ($kanalIds !== []) {
                DB::table('kanal_donasi')->whereIn('id', $kanalIds)->delete();
            }

            if ($rekeningId !== null) {
                DB::table('rekening')->where('id', $rekeningId)->delete();
            }
        }
    }

    public function test_kolom_kanal_lama_dihapus(): void
    {
        $this->assertFalse(Schema::hasColumn('kanal_donasi', 'bank'));
        $this->assertFalse(Schema::hasColumn('kanal_donasi', 'nomor_rekening'));
        $this->assertFalse(Schema::hasColumn('kanal_donasi', 'atas_nama'));
        $this->assertFalse(Schema::hasColumn('kanal_donasi', 'kategori_id'));
        $this->assertTrue(Schema::hasColumns('rekening', ['bank', 'atas_nama']));
    }

    public function test_down_mengembalikan_kolom(): void
    {
        $path = database_path(self::MIGRASI_PATH);
        $this->assertFileExists($path);

        $waktu = '2026-11-24 08:00:00';
        $danaId = Dana::query()->where('kode', 'operasional')->value('id');

        $rekeningId = DB::table('rekening')->insertGetId([
            'nama' => 'BSI Rollback',
            'jenis' => 'bank',
            'bank' => 'BSI',
            'nomor' => '7001234567',
            'atas_nama' => 'Masjid Bukit Palma',
            'aktif' => true,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        $kanalId = DB::table('kanal_donasi')->insertGetId([
            'nama' => 'Kanal Rollback',
            'dana_id' => $danaId,
            'rekening_id' => $rekeningId,
            'qris' => null,
            'urutan' => 1,
            'aktif' => true,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        $kanalNullableId = null;
        $migrasi = require $path;

        try {
            $migrasi->down();

            $this->assertTrue(Schema::hasColumns('kanal_donasi', ['kategori_id', 'bank', 'nomor_rekening', 'atas_nama']));
            $this->assertFalse(Schema::hasColumn('rekening', 'bank'));
            $this->assertFalse(Schema::hasColumn('rekening', 'atas_nama'));

            $barisKanal = DB::table('kanal_donasi')->where('id', $kanalId)->first();
            $this->assertNotNull($barisKanal);
            $this->assertNull($barisKanal->kategori_id);
            $this->assertSame('BSI', $barisKanal->bank);
            $this->assertSame('7001234567', $barisKanal->nomor_rekening);
            $this->assertSame('Masjid Bukit Palma', $barisKanal->atas_nama);

            $kanalNullableId = DB::table('kanal_donasi')->insertGetId([
                'nama' => 'Kanal Nullable Uji',
                'dana_id' => $danaId,
                'rekening_id' => $rekeningId,
                'kategori_id' => null,
                'bank' => null,
                'nomor_rekening' => null,
                'atas_nama' => null,
                'qris' => null,
                'urutan' => 2,
                'aktif' => true,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);

            $this->assertNotNull($kanalNullableId);
        } finally {
            $hapusKanalIds = array_filter([$kanalId, $kanalNullableId]);
            if ($hapusKanalIds !== []) {
                DB::table('kanal_donasi')->whereIn('id', $hapusKanalIds)->delete();
            }

            DB::table('rekening')->where('id', $rekeningId)->delete();

            if (! Schema::hasColumn('rekening', 'bank')) {
                $migrasi->up();
            }
        }
    }
}

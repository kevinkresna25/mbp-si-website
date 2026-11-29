<?php

namespace Tests\Feature;

use App\Enums\JalurSumbangan;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Enums\StatusPengajuan;
use App\Enums\StatusSumbanganRelawan;
use App\Models\Dana;
use App\Models\KlaimRelawan;
use App\Models\PengajuanPencairan;
use App\Models\Rekening;
use App\Models\Relawan;
use App\Models\SumbanganRelawan;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Keuangan;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RelawanSkemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-29 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_tabel_dan_kolom_relawan_ada(): void
    {
        $this->assertTrue(Schema::hasTable('relawan'));
        $this->assertTrue(Schema::hasColumns('relawan', [
            'id',
            'nomor',
            'user_id',
            'aktif',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasTable('sumbangan_relawan'));
        $this->assertTrue(Schema::hasColumns('sumbangan_relawan', [
            'id',
            'relawan_id',
            'transaksi_id',
            'nominal',
            'hak',
            'jalur',
            'status',
            'dicatat_oleh',
            'dijawab_at',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasTable('klaim_relawan'));
        $this->assertTrue(Schema::hasColumns('klaim_relawan', [
            'id',
            'relawan_id',
            'tanggal',
            'nominal',
            'bukti',
            'catatan',
            'status',
            'alasan_tolak',
            'sumbangan_relawan_id',
            'diputuskan_oleh',
            'diputuskan_at',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasTable('pengajuan_pencairan'));
        $this->assertTrue(Schema::hasColumns('pengajuan_pencairan', [
            'id',
            'relawan_id',
            'nominal',
            'status',
            'alasan_tolak',
            'transaksi_id',
            'diputuskan_oleh',
            'diputuskan_at',
            'created_at',
            'updated_at',
        ]));

        $this->assertSame('Menunggu konfirmasi', StatusSumbanganRelawan::Menunggu->label());
        $this->assertSame('Diterima', StatusSumbanganRelawan::Diterima->label());
        $this->assertSame('Ditolak', StatusSumbanganRelawan::Ditolak->label());

        $this->assertSame('Menunggu', StatusPengajuan::Menunggu->label());
        $this->assertSame('Disetujui', StatusPengajuan::Disetujui->label());
        $this->assertSame('Ditolak', StatusPengajuan::Ditolak->label());

        $this->assertSame('QRIS website', JalurSumbangan::QrisWeb->label());
        $this->assertSame('Transfer bank', JalurSumbangan::Transfer->label());
        $this->assertSame('QRIS poster/kotak', JalurSumbangan::QrisPoster->label());
        $this->assertSame('Klaim bukti transfer', JalurSumbangan::Klaim->label());

        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $user = User::factory()->create();
        $transaksi = $this->buatTransaksiPembangunan($bendahara, 100_003);

        $relawan = Relawan::create([
            'nomor' => 3,
            'user_id' => $user->id,
        ]);

        $this->assertTrue($relawan->aktif);
        $this->assertSame('003', $relawan->kode());
        $this->assertTrue($relawan->user->is($user));
        $this->assertTrue($user->relawan->is($relawan));

        $sumbangan = SumbanganRelawan::create([
            'relawan_id' => $relawan->id,
            'transaksi_id' => $transaksi->id,
            'nominal' => 100_003,
            'hak' => 5_000,
            'jalur' => JalurSumbangan::QrisWeb,
            'dicatat_oleh' => null,
        ]);

        $this->assertSame(StatusSumbanganRelawan::Menunggu, $sumbangan->status);
        $this->assertSame(1, $relawan->sumbangan()->count());
        $this->assertTrue($sumbangan->relawan->is($relawan));
        $this->assertTrue($sumbangan->transaksi->is($transaksi));

        // Beberapa klaim dengan sumbangan_relawan_id null tetap diperbolehkan.
        $klaimSatu = KlaimRelawan::create([
            'relawan_id' => $relawan->id,
            'tanggal' => '2026-11-28',
            'nominal' => 50_000,
            'bukti' => 'bukti-relawan/tes1.jpg',
        ]);
        $klaimDua = KlaimRelawan::create([
            'relawan_id' => $relawan->id,
            'tanggal' => '2026-11-29',
            'nominal' => 75_000,
            'bukti' => 'bukti-relawan/tes2.jpg',
            'sumbangan_relawan_id' => $sumbangan->id,
            'status' => StatusPengajuan::Disetujui,
            'diputuskan_oleh' => $bendahara->id,
            'diputuskan_at' => now('Asia/Jakarta'),
        ]);

        $this->assertSame(StatusPengajuan::Menunggu, $klaimSatu->status);
        $this->assertSame(2, $relawan->klaim()->count());
        $this->assertTrue($klaimDua->sumbangan->is($sumbangan));

        // Beberapa pengajuan dengan transaksi_id null tetap diperbolehkan.
        $pengajuanSatu = PengajuanPencairan::create([
            'relawan_id' => $relawan->id,
            'nominal' => 2_500,
        ]);
        $pengajuanDua = PengajuanPencairan::create([
            'relawan_id' => $relawan->id,
            'nominal' => 2_500,
        ]);

        $this->assertSame(StatusPengajuan::Menunggu, $pengajuanSatu->status);
        $this->assertSame(StatusPengajuan::Menunggu, $pengajuanDua->status);
        $this->assertSame(2, $relawan->pengajuan()->count());
    }

    public function test_nomor_relawan_unik(): void
    {
        $userSatu = User::factory()->create();
        $userDua = User::factory()->create();

        Relawan::create([
            'nomor' => 1,
            'user_id' => $userSatu->id,
        ]);

        // User yang sama tidak boleh terdaftar dua kali.
        try {
            Relawan::create([
                'nomor' => 2,
                'user_id' => $userSatu->id,
            ]);
            $this->fail('Duplikat user_id seharusnya ditolak.');
        } catch (QueryException) {
        }

        // Nomor relawan tidak boleh kembar.
        $this->expectException(QueryException::class);

        Relawan::create([
            'nomor' => 1,
            'user_id' => $userDua->id,
        ]);
    }

    public function test_satu_transaksi_hanya_satu_sumbangan_relawan(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $relawanSatu = Relawan::create([
            'nomor' => 1,
            'user_id' => User::factory()->create()->id,
        ]);
        $relawanDua = Relawan::create([
            'nomor' => 2,
            'user_id' => User::factory()->create()->id,
        ]);

        $transaksi = $this->buatTransaksiPembangunan($bendahara, 100_001);

        SumbanganRelawan::create([
            'relawan_id' => $relawanSatu->id,
            'transaksi_id' => $transaksi->id,
            'nominal' => 100_001,
            'hak' => 5_000,
            'jalur' => JalurSumbangan::Transfer,
            'dicatat_oleh' => $bendahara->id,
        ]);

        $this->expectException(QueryException::class);

        SumbanganRelawan::create([
            'relawan_id' => $relawanDua->id,
            'transaksi_id' => $transaksi->id,
            'nominal' => 100_001,
            'hak' => 5_000,
            'jalur' => JalurSumbangan::Transfer,
            'dicatat_oleh' => $bendahara->id,
        ]);
    }

    private function buatTransaksiPembangunan(User $bendahara, int $nominal): Transaksi
    {
        $pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $rekening = Rekening::query()->firstOrCreate(
            ['nama' => 'BSI Uji'],
            ['jenis' => JenisRekening::Bank, 'nomor' => '7000000001'],
        );
        $kategori = $this->kategori('Pemasukan Umum');

        return app(Keuangan::class)->catat([
            'tanggal' => '2026-11-29',
            'kategori_id' => $kategori->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $rekening->id,
            'nominal' => $nominal,
        ], $bendahara);
    }
}

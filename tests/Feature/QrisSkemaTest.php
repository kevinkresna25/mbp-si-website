<?php

namespace Tests\Feature;

use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Enums\StatusSedekahQris;
use App\Models\Dana;
use App\Models\RekapQris;
use App\Models\Rekening;
use App\Models\SedekahQris;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Keuangan;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class QrisSkemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-26 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_tabel_sedekah_qris_lengkap(): void
    {
        $this->assertTrue(Schema::hasTable('sedekah_qris'));
        $this->assertTrue(Schema::hasColumns('sedekah_qris', [
            'id',
            'referensi',
            'user_id',
            'dana_id',
            'nominal',
            'qr_content',
            'status',
            'sembunyikan_nama',
            'kedaluwarsa_at',
            'lunas_at',
            'sumber_lunas',
            'transaksi_id',
            'created_at',
            'updated_at',
        ]));

        $user = User::factory()->create();
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $dana = $this->operasional();
        $transaksi = $this->buatTransaksi($bendahara, $dana, 50_000);

        $sedekahSatu = SedekahQris::create([
            'referensi' => 'SQ-01TEST0001',
            'user_id' => $user->id,
            'dana_id' => $dana->id,
            'nominal' => 50_000,
            'qr_content' => '000201010212',
            'status' => StatusSedekahQris::Lunas,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => now('Asia/Jakarta')->addMinutes(15),
            'lunas_at' => now('Asia/Jakarta'),
            'sumber_lunas' => 'simulasi',
            'transaksi_id' => $transaksi->id,
        ]);

        // Banyak baris menunggu dengan transaksi_id null tetap diperbolehkan.
        $sedekahDua = SedekahQris::create([
            'referensi' => 'SQ-01TEST0002',
            'user_id' => $user->id,
            'dana_id' => $dana->id,
            'nominal' => 25_000,
            'qr_content' => '000201010212',
            'kedaluwarsa_at' => now('Asia/Jakarta')->addMinutes(15),
            'transaksi_id' => null,
        ]);

        $this->assertSame('referensi', $sedekahSatu->getRouteKeyName());
        $this->assertTrue($sedekahSatu->user->is($user));
        $this->assertTrue($sedekahSatu->dana->is($dana));
        $this->assertTrue($sedekahSatu->transaksi->is($transaksi));
        $this->assertSame(StatusSedekahQris::Menunggu, $sedekahDua->status);
        $this->assertFalse($sedekahDua->sembunyikan_nama);
        $this->assertSame(1, $user->sedekahQris()->whereKey($sedekahSatu->id)->count());

        // Referensi harus unik.
        try {
            SedekahQris::create([
                'referensi' => 'SQ-01TEST0001',
                'user_id' => $user->id,
                'dana_id' => $dana->id,
                'nominal' => 10_000,
                'qr_content' => '000201010212',
                'kedaluwarsa_at' => now('Asia/Jakarta')->addMinutes(15),
            ]);
            $this->fail('Duplikat referensi seharusnya ditolak.');
        } catch (QueryException) {
        }

        // transaksi_id tidak boleh dipakai lebih dari satu sedekah.
        $this->expectException(QueryException::class);

        SedekahQris::create([
            'referensi' => 'SQ-01TEST0003',
            'user_id' => $user->id,
            'dana_id' => $dana->id,
            'nominal' => 50_000,
            'qr_content' => '000201010212',
            'status' => StatusSedekahQris::Lunas,
            'kedaluwarsa_at' => now('Asia/Jakarta')->addMinutes(15),
            'lunas_at' => now('Asia/Jakarta'),
            'sumber_lunas' => 'simulasi',
            'transaksi_id' => $transaksi->id,
        ]);
    }

    public function test_tabel_rekap_qris_lengkap(): void
    {
        $this->assertTrue(Schema::hasTable('rekap_qris'));
        $this->assertTrue(Schema::hasColumns('rekap_qris', [
            'id',
            'mulai',
            'sampai',
            'total_aplikasi',
            'total_web',
            'sisa',
            'dana_id',
            'transaksi_id',
            'dibuat_oleh',
            'created_at',
            'updated_at',
        ]));

        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $dana = $this->operasional();
        $transaksi = $this->buatTransaksi($bendahara, $dana, 300_000);

        $rekapSatu = RekapQris::create([
            'mulai' => '2026-11-10',
            'sampai' => '2026-11-16',
            'total_aplikasi' => 500_000,
            'total_web' => 200_000,
            'sisa' => 300_000,
            'dana_id' => $dana->id,
            'transaksi_id' => $transaksi->id,
            'dibuat_oleh' => $bendahara->id,
        ]);

        // Rekap dengan sisa 0 boleh memiliki transaksi_id null.
        $rekapDua = RekapQris::create([
            'mulai' => '2026-11-17',
            'sampai' => '2026-11-23',
            'total_aplikasi' => 100_000,
            'total_web' => 100_000,
            'sisa' => 0,
            'dana_id' => $dana->id,
            'transaksi_id' => null,
            'dibuat_oleh' => $bendahara->id,
        ]);

        $this->assertInstanceOf(CarbonImmutable::class, $rekapSatu->mulai);
        $this->assertInstanceOf(CarbonImmutable::class, $rekapSatu->sampai);
        $this->assertSame(500_000, $rekapSatu->total_aplikasi);
        $this->assertSame(200_000, $rekapSatu->total_web);
        $this->assertSame(300_000, $rekapSatu->sisa);
        $this->assertTrue($rekapSatu->dana->is($dana));
        $this->assertTrue($rekapSatu->transaksi->is($transaksi));
        $this->assertTrue($rekapSatu->pembuat->is($bendahara));
        $this->assertNull($rekapDua->transaksi_id);

        // mulai harus unik.
        try {
            RekapQris::create([
                'mulai' => '2026-11-10',
                'sampai' => '2026-11-18',
                'total_aplikasi' => 100_000,
                'total_web' => 100_000,
                'sisa' => 0,
                'dana_id' => $dana->id,
                'transaksi_id' => null,
                'dibuat_oleh' => $bendahara->id,
            ]);
            $this->fail('Duplikat mulai seharusnya ditolak.');
        } catch (QueryException) {
        }

        // transaksi_id tidak boleh dipakai ulang.
        $this->expectException(QueryException::class);

        RekapQris::create([
            'mulai' => '2026-11-24',
            'sampai' => '2026-11-25',
            'total_aplikasi' => 300_000,
            'total_web' => 0,
            'sisa' => 300_000,
            'dana_id' => $dana->id,
            'transaksi_id' => $transaksi->id,
            'dibuat_oleh' => $bendahara->id,
        ]);
    }

    public function test_user_punya_setelan_sembunyikan_nama(): void
    {
        $this->assertTrue(Schema::hasColumn('users', 'sembunyikan_nama'));

        $user = User::factory()->create();

        $this->assertIsBool($user->sembunyikan_nama);
        $this->assertFalse($user->sembunyikan_nama);
        $this->assertFalse($user->fresh()->sembunyikan_nama);

        $user->update(['sembunyikan_nama' => true]);

        $this->assertIsBool($user->fresh()->sembunyikan_nama);
        $this->assertTrue($user->fresh()->sembunyikan_nama);

        $this->assertSame('tiruan', config('qris.gerbang'));
        $this->assertIsBool(config('qris.simulasi'));
        $this->assertSame(1000, config('qris.nominal_min'));
        $this->assertSame(10_000_000, config('qris.nominal_max'));
        $this->assertSame(15, config('qris.masa_berlaku_menit'));
        $this->assertSame(3, config('qris.batas_menunggu'));
    }

    public function test_status_tampil(): void
    {
        $user = User::factory()->create();
        $dana = $this->operasional();

        $kedaluwarsa = SedekahQris::create([
            'referensi' => 'SQ-01KDL0001',
            'user_id' => $user->id,
            'dana_id' => $dana->id,
            'nominal' => 10_000,
            'qr_content' => '000201010212',
            'status' => StatusSedekahQris::Menunggu,
            'kedaluwarsa_at' => now('Asia/Jakarta')->subMinute(),
        ]);

        $menunggu = SedekahQris::create([
            'referensi' => 'SQ-01MNG0001',
            'user_id' => $user->id,
            'dana_id' => $dana->id,
            'nominal' => 10_000,
            'qr_content' => '000201010212',
            'status' => StatusSedekahQris::Menunggu,
            'kedaluwarsa_at' => now('Asia/Jakarta')->addMinutes(10),
        ]);

        $lunas = SedekahQris::create([
            'referensi' => 'SQ-01LNS0001',
            'user_id' => $user->id,
            'dana_id' => $dana->id,
            'nominal' => 10_000,
            'qr_content' => '000201010212',
            'status' => StatusSedekahQris::Lunas,
            'kedaluwarsa_at' => now('Asia/Jakarta')->subHour(),
            'lunas_at' => now('Asia/Jakarta')->subMinutes(70),
            'sumber_lunas' => 'simulasi',
        ]);

        $dibatalkan = SedekahQris::create([
            'referensi' => 'SQ-01BTL0001',
            'user_id' => $user->id,
            'dana_id' => $dana->id,
            'nominal' => 10_000,
            'qr_content' => '000201010212',
            'status' => StatusSedekahQris::Dibatalkan,
            'kedaluwarsa_at' => now('Asia/Jakarta')->subHour(),
        ]);

        $this->assertTrue($kedaluwarsa->kedaluwarsa());
        $this->assertSame('Kedaluwarsa', $kedaluwarsa->statusTampil());

        $this->assertFalse($menunggu->kedaluwarsa());
        $this->assertSame('Menunggu pembayaran', $menunggu->statusTampil());

        $this->assertFalse($lunas->kedaluwarsa());
        $this->assertSame('Lunas', $lunas->statusTampil());

        $this->assertFalse($dibatalkan->kedaluwarsa());
        $this->assertSame('Dibatalkan', $dibatalkan->statusTampil());
    }

    public function test_scope_lunas_bulan(): void
    {
        $user = User::factory()->create();
        $dana = $this->operasional();

        $awalBulan = SedekahQris::create([
            'referensi' => 'SQ-01BLN0001',
            'user_id' => $user->id,
            'dana_id' => $dana->id,
            'nominal' => 10_000,
            'qr_content' => '000201010212',
            'status' => StatusSedekahQris::Lunas,
            'kedaluwarsa_at' => CarbonImmutable::create(2026, 11, 1, 0, 15, 0, 'Asia/Jakarta'),
            'lunas_at' => CarbonImmutable::create(2026, 11, 1, 0, 0, 0, 'Asia/Jakarta'),
            'sumber_lunas' => 'simulasi',
        ]);

        $batasAkhirMasuk = SedekahQris::create([
            'referensi' => 'SQ-01BLN0002',
            'user_id' => $user->id,
            'dana_id' => $dana->id,
            'nominal' => 20_000,
            'qr_content' => '000201010212',
            'status' => StatusSedekahQris::Lunas,
            'kedaluwarsa_at' => CarbonImmutable::create(2026, 11, 30, 23, 45, 0, 'Asia/Jakarta'),
            'lunas_at' => CarbonImmutable::create(2026, 11, 30, 23, 30, 0, 'Asia/Jakarta'),
            'sumber_lunas' => 'simulasi',
        ]);

        // 1 Des 00:10 WIB (= 30 Nov 17:10 UTC) tidak boleh masuk November WIB.
        SedekahQris::create([
            'referensi' => 'SQ-01BLN0003',
            'user_id' => $user->id,
            'dana_id' => $dana->id,
            'nominal' => 30_000,
            'qr_content' => '000201010212',
            'status' => StatusSedekahQris::Lunas,
            'kedaluwarsa_at' => CarbonImmutable::create(2026, 12, 1, 0, 25, 0, 'Asia/Jakarta'),
            'lunas_at' => CarbonImmutable::create(2026, 12, 1, 0, 10, 0, 'Asia/Jakarta')->setTimezone('UTC'),
            'sumber_lunas' => 'simulasi',
        ]);

        // Bulan sebelumnya tidak masuk.
        SedekahQris::create([
            'referensi' => 'SQ-01BLN0004',
            'user_id' => $user->id,
            'dana_id' => $dana->id,
            'nominal' => 40_000,
            'qr_content' => '000201010212',
            'status' => StatusSedekahQris::Lunas,
            'kedaluwarsa_at' => CarbonImmutable::create(2026, 10, 31, 23, 59, 0, 'Asia/Jakarta'),
            'lunas_at' => CarbonImmutable::create(2026, 10, 31, 23, 55, 0, 'Asia/Jakarta'),
            'sumber_lunas' => 'simulasi',
        ]);

        // Bukan status lunas tidak masuk.
        SedekahQris::create([
            'referensi' => 'SQ-01BLN0005',
            'user_id' => $user->id,
            'dana_id' => $dana->id,
            'nominal' => 50_000,
            'qr_content' => '000201010212',
            'status' => StatusSedekahQris::Menunggu,
            'kedaluwarsa_at' => CarbonImmutable::create(2026, 11, 15, 12, 15, 0, 'Asia/Jakarta'),
            'lunas_at' => CarbonImmutable::create(2026, 11, 15, 12, 0, 0, 'Asia/Jakarta'),
        ]);

        SedekahQris::create([
            'referensi' => 'SQ-01BLN0006',
            'user_id' => $user->id,
            'dana_id' => $dana->id,
            'nominal' => 60_000,
            'qr_content' => '000201010212',
            'status' => StatusSedekahQris::Dibatalkan,
            'kedaluwarsa_at' => CarbonImmutable::create(2026, 11, 15, 12, 15, 0, 'Asia/Jakarta'),
            'lunas_at' => CarbonImmutable::create(2026, 11, 15, 12, 0, 0, 'Asia/Jakarta'),
        ]);

        $hasilBulan = SedekahQris::lunasPadaBulan(2026, 11)->orderBy('id')->pluck('id')->all();
        $this->assertSame([$awalBulan->id, $batasAkhirMasuk->id], $hasilBulan);

        $hasilAntara = SedekahQris::lunasAntara(
            CarbonImmutable::create(2026, 11, 30, 0, 0, 0, 'Asia/Jakarta'),
            CarbonImmutable::create(2026, 11, 30, 0, 0, 0, 'Asia/Jakarta'),
        )->pluck('id')->all();
        $this->assertSame([$batasAkhirMasuk->id], $hasilAntara);
    }

    private function operasional(): Dana
    {
        return Dana::query()->where('kode', 'operasional')->firstOrFail();
    }

    private function buatTransaksi(User $bendahara, Dana $dana, int $nominal): Transaksi
    {
        $rekening = Rekening::query()->firstOrCreate(
            ['nama' => 'BSI Uji'],
            ['jenis' => JenisRekening::Bank, 'nomor' => '7000000001'],
        );
        $kategori = $this->kategori('Pemasukan Umum');

        return app(Keuangan::class)->catat([
            'tanggal' => '2026-11-26',
            'kategori_id' => $kategori->id,
            'dana_id' => $dana->id,
            'rekening_id' => $rekening->id,
            'nominal' => $nominal,
        ], $bendahara);
    }
}

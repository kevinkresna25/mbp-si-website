<?php

namespace Tests\Feature;

use App\Enums\Arah;
use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\JenisTransaksi;
use App\Enums\Role;
use App\Exceptions\KeuanganException;
use App\Models\Dana;
use App\Models\Rekening;
use App\Models\Transaksi;
use App\Models\TutupBuku;
use App\Models\User;
use App\Support\Keuangan;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class KeuanganKoreksiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-24 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_staf_membatalkan_transaksi_sendiri(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $listrik = $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran);

        $keuangan = app(Keuangan::class);
        $keuangan->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $keluar = $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $listrik->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 200000,
            'keterangan' => 'Tagihan PLN',
            'bukti' => null,
        ], $staf);

        $this->assertSame(300000, $keuangan->saldo($operasional->id, $kasTunai->id));

        try {
            $keuangan->batalkan($keluar, '   ', $staf);
            $this->fail('Pembatalan tanpa alasan seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Alasan wajib diisi.', $e->getMessage());
        }

        $keuangan->batalkan($keluar, 'Salah input tagihan', $staf);

        $this->assertSame(2, Transaksi::query()->count());
        $this->assertTrue($keluar->isDibatalkan());
        $this->assertNotNull($keluar->dibatalkan_at);
        $this->assertSame($staf->id, $keluar->dibatalkan_oleh);
        $this->assertSame('Salah input tagihan', $keluar->alasan_batal);
        $this->assertSame(500000, $keuangan->saldo($operasional->id, $kasTunai->id));
        $this->assertFalse(Gate::forUser($staf)->allows('batalkan', $keluar));

        $this->expectException(AuthorizationException::class);

        $keuangan->batalkan($keluar, 'Coba batal ulang', $staf);
    }

    public function test_staf_tidak_bisa_membatalkan_milik_orang_lain(): void
    {
        $stafA = User::factory()->withRoles(Role::StafKeuangan)->create();
        $stafB = User::factory()->withRoles(Role::StafKeuangan)->create();
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $transaksiStafA = $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $stafA);

        $saldoAwal = $keuangan->saldoAwal($operasional->id, $kasTunai->id, 1000000, '2026-11-01', $bendahara);
        [$pindahKeluar] = $keuangan->pindahDana(
            $operasional->id,
            $pembangunan->id,
            $kasTunai->id,
            100000,
            '2026-11-24',
            'Talangan pembangunan',
            $bendahara,
        );

        $saldoAwalMilikStaf = Transaksi::create([
            'tanggal' => '2026-11-01',
            'jenis' => JenisTransaksi::SaldoAwal,
            'arah' => Arah::Masuk,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 50000,
            'dibuat_oleh' => $stafA->id,
        ]);

        $pindahMilikStaf = Transaksi::create([
            'tanggal' => '2026-11-24',
            'jenis' => JenisTransaksi::PindahDana,
            'arah' => Arah::Keluar,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 25000,
            'dibuat_oleh' => $stafA->id,
        ]);

        $this->assertFalse(Gate::forUser($stafB)->allows('batalkan', $transaksiStafA));
        $this->assertFalse(Gate::forUser($pimpinan)->allows('batalkan', $transaksiStafA));
        $this->assertFalse(Gate::forUser($stafA)->allows('batalkan', $saldoAwal));
        $this->assertFalse(Gate::forUser($stafA)->allows('batalkan', $pindahKeluar));
        $this->assertFalse(Gate::forUser($stafA)->allows('batalkan', $saldoAwalMilikStaf));
        $this->assertFalse(Gate::forUser($stafA)->allows('batalkan', $pindahMilikStaf));

        try {
            $keuangan->batalkan($transaksiStafA, 'Salah input', $stafB);
            $this->fail('Staf lain seharusnya tidak bisa membatalkan.');
        } catch (AuthorizationException) {
        }

        try {
            $keuangan->batalkan($transaksiStafA, 'Salah input', $pimpinan);
            $this->fail('Pimpinan seharusnya tidak bisa membatalkan.');
        } catch (AuthorizationException) {
        }

        $this->assertFalse($transaksiStafA->fresh()->isDibatalkan());
    }

    public function test_bendahara_membatalkan_milik_siapa_pun(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $transaksiStaf = $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $this->assertTrue(Gate::forUser($bendahara)->allows('batalkan', $transaksiStaf));
        $keuangan->batalkan($transaksiStaf, 'Duplikat input staf', $bendahara);

        $this->assertTrue($transaksiStaf->isDibatalkan());
        $this->assertSame($bendahara->id, $transaksiStaf->dibatalkan_oleh);
        $this->assertSame('Duplikat input staf', $transaksiStaf->alasan_batal);
        $this->assertSame(0, $keuangan->saldo($operasional->id, $kasTunai->id));

        $saldoAwal = $keuangan->saldoAwal($operasional->id, $kasTunai->id, 400000, '2026-11-01', $bendahara);
        [$pindahKeluar, $pindahMasuk] = $keuangan->pindahDana(
            $operasional->id,
            $pembangunan->id,
            $kasTunai->id,
            150000,
            '2026-11-24',
            'Talangan',
            $bendahara,
        );

        $keuangan->batalkan($pindahKeluar, 'Batal pindah dana', $bendahara);
        $this->assertTrue($pindahKeluar->fresh()->isDibatalkan());
        $this->assertTrue($pindahMasuk->fresh()->isDibatalkan());
        $this->assertSame(400000, $keuangan->saldo($operasional->id, $kasTunai->id));
        $this->assertSame(0, $keuangan->saldo($pembangunan->id, $kasTunai->id));

        $keuangan->batalkan($saldoAwal, 'Revisi saldo awal', $bendahara);
        $this->assertTrue($saldoAwal->fresh()->isDibatalkan());
        $this->assertSame(0, $keuangan->saldo($operasional->id, $kasTunai->id));
    }

    public function test_batal_pemasukan_yang_sudah_terpakai_ditolak(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $listrik = $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran);

        $keuangan = app(Keuangan::class);
        $pemasukan = $keuangan->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $listrik->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 200000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        try {
            $keuangan->batalkan($pemasukan, 'Salah catat', $staf);
            $this->fail('Pembatalan pemasukan yang sudah terpakai seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Saldo Operasional di Kas Tunai tidak cukup. Tersedia Rp300.000.', $e->getMessage());
        }

        $this->assertFalse($pemasukan->isDibatalkan());
        $this->assertFalse($pemasukan->fresh()->isDibatalkan());
        $this->assertSame(300000, $keuangan->saldo($operasional->id, $kasTunai->id));
    }

    public function test_batal_transfer_membatalkan_kedua_sisi(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $bsi = Rekening::create([
            'nama' => 'BSI',
            'jenis' => JenisRekening::Bank,
        ]);
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $listrik = $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran);

        $keuangan = app(Keuangan::class);
        $keuangan->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        [$keluar, $masuk] = $keuangan->transfer(
            $operasional->id,
            $kasTunai->id,
            $bsi->id,
            200000,
            '2026-11-24',
            'Setor tunai',
            $staf,
        );

        $this->assertFalse(Gate::forUser($staf)->allows('koreksi', $keluar));

        $keuangan->batalkan($keluar, 'Salah rekening tujuan', $staf);

        $this->assertTrue($keluar->fresh()->isDibatalkan());
        $this->assertTrue($masuk->fresh()->isDibatalkan());
        $this->assertSame($staf->id, $masuk->fresh()->dibatalkan_oleh);
        $this->assertSame('Salah rekening tujuan', $masuk->fresh()->alasan_batal);
        $this->assertSame(500000, $keuangan->saldo($operasional->id, $kasTunai->id));
        $this->assertSame(0, $keuangan->saldo($operasional->id, $bsi->id));

        [$keluar2, $masuk2] = $keuangan->transfer(
            $operasional->id,
            $kasTunai->id,
            $bsi->id,
            200000,
            '2026-11-24',
            'Setor tunai ulang',
            $staf,
        );

        $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $listrik->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $bsi->id,
            'nominal' => 150000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        try {
            $keuangan->batalkan($keluar2, 'Coba batal setelah terpakai', $staf);
            $this->fail('Pembatalan transfer yang uangnya sudah dipakai di rekening tujuan seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Saldo Operasional di BSI tidak cukup. Tersedia Rp50.000.', $e->getMessage());
        }

        $this->assertFalse($keluar2->fresh()->isDibatalkan());
        $this->assertFalse($masuk2->fresh()->isDibatalkan());
    }

    public function test_koreksi_membatalkan_dan_membuat_pengganti(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $stafLain = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $infaqHarian = $this->kategori('Infaq Kotak Harian');

        $keuangan = app(Keuangan::class);
        $lama = $keuangan->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => 'Catatan awal',
            'bukti' => null,
        ], $staf);

        $this->assertTrue(Gate::forUser($staf)->allows('koreksi', $lama));
        $this->assertFalse(Gate::forUser($stafLain)->allows('koreksi', $lama));

        try {
            $keuangan->koreksi($lama, [
                'tanggal' => '2026-11-20',
                'kategori_id' => $infaqHarian->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 650000,
                'keterangan' => 'Pengganti',
                'bukti' => null,
            ], '   ', $staf);
            $this->fail('Koreksi tanpa alasan seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Alasan wajib diisi.', $e->getMessage());
        }

        $baru = $keuangan->koreksi($lama, [
            'tanggal' => '2026-11-23',
            'kategori_id' => $infaqHarian->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 650000,
            'keterangan' => 'Koreksi kategori dan nominal',
            'bukti' => null,
        ], 'Salah kategori dan nominal', $staf);

        $this->assertTrue($lama->isDibatalkan());
        $this->assertSame($staf->id, $lama->dibatalkan_oleh);
        $this->assertSame('Salah kategori dan nominal', $lama->alasan_batal);

        $this->assertFalse($baru->isDibatalkan());
        $this->assertSame(JenisTransaksi::Biasa, $baru->jenis);
        $this->assertSame(Arah::Masuk, $baru->arah);
        $this->assertSame($lama->id, $baru->rujukan_id);
        $this->assertSame(650000, $baru->nominal);
        $this->assertSame($infaqHarian->id, $baru->kategori_id);
        $this->assertSame('2026-11-23', $baru->tanggal->format('Y-m-d'));
        $this->assertSame($staf->id, $baru->dibuat_oleh);
        $this->assertSame(650000, $keuangan->saldo($operasional->id, $kasTunai->id));

        $this->expectException(AuthorizationException::class);

        $keuangan->koreksi($baru, [
            'tanggal' => '2026-11-23',
            'kategori_id' => $infaqHarian->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 700000,
            'keterangan' => null,
            'bukti' => null,
        ], 'Tidak berhak', $stafLain);
    }

    public function test_koreksi_nominal_lebih_kecil_dicek_sesudah_pengganti(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $listrik = $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran);

        $keuangan = app(Keuangan::class);
        $pemasukan = $keuangan->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $keuangan->catat([
            'tanggal' => '2026-11-22',
            'kategori_id' => $listrik->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 400000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $pengganti = $keuangan->koreksi($pemasukan, [
            'tanggal' => '2026-11-20',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 450000,
            'keterangan' => null,
            'bukti' => null,
        ], 'Nominal sebenarnya Rp450.000', $staf);

        $this->assertTrue($pemasukan->isDibatalkan());
        $this->assertSame($pemasukan->id, $pengganti->rujukan_id);
        $this->assertSame(50000, $keuangan->saldo($operasional->id, $kasTunai->id));

        try {
            $keuangan->koreksi($pengganti, [
                'tanggal' => '2026-11-20',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 300000,
                'keterangan' => null,
                'bukti' => null,
            ], 'Terlalu kecil', $staf);
            $this->fail('Koreksi yang membuat saldo minus seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Saldo Operasional di Kas Tunai tidak cukup. Tersedia Rp50.000.', $e->getMessage());
        }

        $this->assertFalse($pengganti->fresh()->isDibatalkan());
        $this->assertSame(3, Transaksi::query()->count());
        $this->assertSame(50000, $keuangan->saldo($operasional->id, $kasTunai->id));
    }

    public function test_tidak_bisa_batal_di_bulan_tutup_buku(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $transaksiOktober = $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $keuangan->tutupBuku(2026, 10, $bendahara);

        $this->assertFalse(Gate::forUser($bendahara)->allows('batalkan', $transaksiOktober));
        $this->assertFalse(Gate::forUser($bendahara)->allows('koreksi', $transaksiOktober));
        $this->assertFalse(Gate::forUser($staf)->allows('batalkan', $transaksiOktober));

        try {
            $keuangan->batalkan($transaksiOktober, 'Salah input Oktober', $bendahara);
            $this->fail('Pembatalan transaksi di bulan Tutup Buku seharusnya ditolak.');
        } catch (AuthorizationException) {
        }

        try {
            $keuangan->koreksi($transaksiOktober, [
                'tanggal' => '2026-10-15',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 600000,
                'keterangan' => null,
                'bukti' => null,
            ], 'Koreksi Oktober', $bendahara);
            $this->fail('Koreksi transaksi di bulan Tutup Buku seharusnya ditolak.');
        } catch (AuthorizationException) {
        }

        $this->assertFalse($transaksiOktober->fresh()->isDibatalkan());
    }

    public function test_tutup_buku_harus_berurutan(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $this->assertNull($keuangan->bulanBisaDitutup());

        try {
            $keuangan->tutupBuku(2026, 9, $bendahara);
            $this->fail('Tutup buku tanpa transaksi seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Belum ada bulan yang bisa ditutup.', $e->getMessage());
        }

        $keuangan->catat([
            'tanggal' => '2026-09-10',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 300000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 400000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $bisaDitutup = $keuangan->bulanBisaDitutup();
        $this->assertInstanceOf(CarbonImmutable::class, $bisaDitutup);
        $this->assertSame('2026-09-01', $bisaDitutup->format('Y-m-d'));

        try {
            $keuangan->tutupBuku(2026, 10, $bendahara);
            $this->fail('Menutup Oktober sebelum September seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Bulan yang bisa ditutup sekarang: September 2026.', $e->getMessage());
        }

        $tutupSeptember = $keuangan->tutupBuku(2026, 9, $bendahara);
        $this->assertSame(2026, $tutupSeptember->tahun);
        $this->assertSame(9, $tutupSeptember->bulan);
        $this->assertSame($bendahara->id, $tutupSeptember->ditutup_oleh);

        $bisaDitutupBerikutnya = $keuangan->bulanBisaDitutup();
        $this->assertInstanceOf(CarbonImmutable::class, $bisaDitutupBerikutnya);
        $this->assertSame('2026-10-01', $bisaDitutupBerikutnya->format('Y-m-d'));

        $tutupOktober = $keuangan->tutupBuku(2026, 10, $bendahara);
        $this->assertSame(2026, $tutupOktober->tahun);
        $this->assertSame(10, $tutupOktober->bulan);
        $this->assertSame('2026-10-01', $keuangan->bulanTerakhirDitutup()?->format('Y-m-d'));
        $this->assertNull($keuangan->bulanBisaDitutup());
    }

    public function test_bulan_berjalan_tidak_bisa_ditutup(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $keuangan->catat([
            'tanggal' => '2026-11-05',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 250000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $this->assertNull($keuangan->bulanBisaDitutup());

        try {
            $keuangan->tutupBuku(2026, 11, $bendahara);
            $this->fail('Bulan berjalan seharusnya tidak bisa ditutup.');
        } catch (KeuanganException $e) {
            $this->assertSame('Belum ada bulan yang bisa ditutup.', $e->getMessage());
        }

        $this->assertSame(0, TutupBuku::query()->count());
    }

    public function test_tutup_buku_hanya_bendahara(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        foreach ([$staf, $pimpinan, $admin] as $user) {
            try {
                $keuangan->tutupBuku(2026, 10, $user);
                $this->fail('Selain Bendahara seharusnya tidak bisa menutup buku.');
            } catch (AuthorizationException) {
            }
        }

        $this->assertSame(0, TutupBuku::query()->count());
    }

    public function test_penyesuaian_merujuk_bulan_tertutup(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $lama = $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => 'Infaq Oktober',
            'bukti' => null,
        ], $staf);

        $keuangan->tutupBuku(2026, 10, $bendahara);

        try {
            $keuangan->penyesuaian($lama, [
                'tanggal' => '2026-11-24',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'arah' => Arah::Keluar,
                'nominal' => 50000,
                'bukti' => null,
            ], '   ', $bendahara);
            $this->fail('Penyesuaian tanpa alasan seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Alasan wajib diisi.', $e->getMessage());
        }

        try {
            $keuangan->penyesuaian($lama, [
                'tanggal' => '2026-10-20',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'arah' => Arah::Keluar,
                'nominal' => 50000,
                'bukti' => null,
            ], 'Tanggal masih di bulan tertutup', $bendahara);
            $this->fail('Tanggal penyesuaian di bulan tertutup seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Bulan Oktober 2026 sudah Tutup Buku.', $e->getMessage());
        }

        $penyesuaian = $keuangan->penyesuaian($lama, [
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'arah' => Arah::Keluar,
            'nominal' => 50000,
            'bukti' => null,
        ], 'Kelebihan catat kotak Jumat Oktober', $bendahara);

        $this->assertSame(JenisTransaksi::Penyesuaian, $penyesuaian->jenis);
        $this->assertSame(Arah::Keluar, $penyesuaian->arah);
        $this->assertSame($lama->id, $penyesuaian->rujukan_id);
        $this->assertSame('Kelebihan catat kotak Jumat Oktober', $penyesuaian->keterangan);
        $this->assertSame($infaqJumat->id, $penyesuaian->kategori_id);
        $this->assertSame($bendahara->id, $penyesuaian->dibuat_oleh);
        $this->assertFalse($lama->fresh()->isDibatalkan());
        $this->assertSame(450000, $keuangan->saldo($operasional->id, $kasTunai->id));
    }

    public function test_penyesuaian_untuk_bulan_terbuka_ditolak(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $lama = $keuangan->catat([
            'tanggal' => '2026-11-10',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        try {
            $keuangan->penyesuaian($lama, [
                'tanggal' => '2026-11-24',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'arah' => Arah::Keluar,
                'nominal' => 50000,
                'bukti' => null,
            ], 'Kurangi salah catat', $bendahara);
            $this->fail('Penyesuaian untuk bulan terbuka seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Transaksi ini belum Tutup Buku. Gunakan Koreksi.', $e->getMessage());
        }

        $this->assertSame(1, Transaksi::query()->count());
    }

    public function test_penyesuaian_hanya_bendahara(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $lama = $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $keuangan->tutupBuku(2026, 10, $bendahara);

        foreach ([$staf, $pimpinan, $admin] as $user) {
            try {
                $keuangan->penyesuaian($lama, [
                    'tanggal' => '2026-11-24',
                    'kategori_id' => $infaqJumat->id,
                    'dana_id' => $operasional->id,
                    'rekening_id' => $kasTunai->id,
                    'arah' => Arah::Keluar,
                    'nominal' => 50000,
                    'bukti' => null,
                ], 'Mencoba penyesuaian', $user);
                $this->fail('Selain Bendahara seharusnya tidak bisa membuat penyesuaian.');
            } catch (AuthorizationException) {
            }
        }

        $this->assertSame(1, Transaksi::query()->count());
    }

    public function test_batal_pemasukan_bulan_lalu_yang_membuat_akhir_bulan_minus_ditolak(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $listrik = $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran);

        $keuangan = app(Keuangan::class);
        $pemasukanOktober = $keuangan->catat([
            'tanggal' => '2026-10-05',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $keuangan->catat([
            'tanggal' => '2026-10-10',
            'kategori_id' => $listrik->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 300000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $keuangan->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 400000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        try {
            $keuangan->batalkan($pemasukanOktober, 'Salah catat bulan lalu', $staf);
            $this->fail('Pembatalan pemasukan bulan lalu yang membuat akhir bulan minus seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Saldo Operasional di Kas Tunai akan minus pada akhir Oktober 2026.', $e->getMessage());
        }

        try {
            $keuangan->koreksi($pemasukanOktober, [
                'tanggal' => '2026-10-05',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 200000,
                'keterangan' => null,
                'bukti' => null,
            ], 'Nominal dikurangi terlalu kecil', $staf);
            $this->fail('Koreksi pemasukan bulan lalu yang membuat akhir bulan minus seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Saldo Operasional di Kas Tunai akan minus pada akhir Oktober 2026.', $e->getMessage());
        }

        try {
            $keuangan->koreksi($pemasukanOktober, [
                'tanggal' => '2026-11-01',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 500000,
                'keterangan' => null,
                'bukti' => null,
            ], 'Geser tanggal ke November', $staf);
            $this->fail('Koreksi yang menggeser pemasukan ke bulan berikutnya dan membuat bulan lama minus seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Saldo Operasional di Kas Tunai akan minus pada akhir Oktober 2026.', $e->getMessage());
        }

        $this->assertFalse($pemasukanOktober->fresh()->isDibatalkan());
        $this->assertSame(3, Transaksi::query()->count());
        $this->assertSame(600000, $keuangan->saldo($operasional->id, $kasTunai->id));

        $pengganti = $keuangan->koreksi($pemasukanOktober, [
            'tanggal' => '2026-10-05',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 350000,
            'keterangan' => null,
            'bukti' => null,
        ], 'Nominal yang benar Rp350.000', $staf);

        $this->assertTrue($pemasukanOktober->fresh()->isDibatalkan());
        $this->assertSame($pemasukanOktober->id, $pengganti->rujukan_id);
        $this->assertSame(450000, $keuangan->saldo($operasional->id, $kasTunai->id));
    }

    private function dana(string $kode): Dana
    {
        return Dana::query()->where('kode', $kode)->firstOrFail();
    }

    private function kasTunai(): Rekening
    {
        return Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
    }
}

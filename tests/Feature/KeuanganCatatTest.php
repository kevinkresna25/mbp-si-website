<?php

namespace Tests\Feature;

use App\Enums\Arah;
use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\JenisTransaksi;
use App\Enums\Role;
use App\Exceptions\KeuanganException;
use App\Models\Dana;
use App\Models\Kategori;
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

class KeuanganCatatTest extends TestCase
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

    public function test_staf_catat_pemasukan_menambah_saldo(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $transaksi = $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => 'Infaq Jumat pekan 4',
            'bukti' => null,
        ], $staf);

        $this->assertSame(JenisTransaksi::Biasa, $transaksi->jenis);
        $this->assertSame(Arah::Masuk, $transaksi->arah);
        $this->assertSame(500000, $transaksi->nominal);
        $this->assertSame($staf->id, $transaksi->dibuat_oleh);
        $this->assertSame(500000, $keuangan->saldo($operasional->id, $kasTunai->id));
        $this->assertSame(500000, $keuangan->saldoDana($operasional->id));
        $this->assertSame(500000, $keuangan->saldoRekening($kasTunai->id));
    }

    public function test_pengeluaran_mengurangi_saldo(): void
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
            'nominal' => 175000,
            'keterangan' => 'Tagihan PLN November',
            'bukti' => null,
        ], $staf);

        $this->assertSame(JenisTransaksi::Biasa, $keluar->jenis);
        $this->assertSame(Arah::Keluar, $keluar->arah);
        $this->assertSame(325000, $keuangan->saldo($operasional->id, $kasTunai->id));
    }

    public function test_pengeluaran_melebihi_saldo_ditolak(): void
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
            'nominal' => 300000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        try {
            $keuangan->catat([
                'tanggal' => '2026-11-24',
                'kategori_id' => $listrik->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 500000,
                'keterangan' => null,
                'bukti' => null,
            ], $staf);
            $this->fail('Seharusnya melempar KeuanganException.');
        } catch (KeuanganException $e) {
            $this->assertSame('Saldo Operasional di Kas Tunai tidak cukup. Tersedia Rp300.000.', $e->getMessage());
        }

        $this->assertSame(1, Transaksi::query()->count());
        $this->assertSame(300000, $keuangan->saldo($operasional->id, $kasTunai->id));
    }

    public function test_pengeluaran_kedua_ditolak_bila_saldo_habis(): void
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

        $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $listrik->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 300000,
            'keterangan' => 'Pengeluaran 1',
            'bukti' => null,
        ], $staf);

        try {
            $keuangan->catat([
                'tanggal' => '2026-11-24',
                'kategori_id' => $listrik->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 300000,
                'keterangan' => 'Pengeluaran 2',
                'bukti' => null,
            ], $staf);
            $this->fail('Pengeluaran kedua seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Saldo Operasional di Kas Tunai tidak cukup. Tersedia Rp200.000.', $e->getMessage());
        }

        $this->assertSame(2, Transaksi::query()->count());
        $this->assertSame(200000, $keuangan->saldo($operasional->id, $kasTunai->id));
    }

    public function test_saldo_dihitung_per_dana_dan_rekening(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();
        $bsi = Rekening::create([
            'nama' => 'BSI',
            'jenis' => JenisRekening::Bank,
        ]);
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $listrik = $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran);

        $keuangan = app(Keuangan::class);
        $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $bsi->id,
            'nominal' => 250000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $this->assertSame(0, $keuangan->saldo($operasional->id, $kasTunai->id));
        $this->assertSame(250000, $keuangan->saldoDana($operasional->id));
        $this->assertSame(500000, $keuangan->saldoDana($pembangunan->id));
        $this->assertSame(500000, $keuangan->saldoRekening($kasTunai->id));
        $this->assertSame(250000, $keuangan->saldoRekening($bsi->id));

        try {
            $keuangan->catat([
                'tanggal' => '2026-11-24',
                'kategori_id' => $listrik->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 100000,
                'keterangan' => null,
                'bukti' => null,
            ], $staf);
            $this->fail('Pengeluaran Operasional di Kas Tunai seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Saldo Operasional di Kas Tunai tidak cukup. Tersedia Rp0.', $e->getMessage());
        }
    }

    public function test_tanggal_masa_depan_ditolak(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);

        try {
            $keuangan->catat([
                'tanggal' => '2026-11-25',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 100000,
                'keterangan' => null,
                'bukti' => null,
            ], $staf);
            $this->fail('Tanggal masa depan seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Tanggal tidak boleh setelah hari ini.', $e->getMessage());
        }

        $this->assertSame(0, Transaksi::query()->count());
    }

    public function test_tanggal_tidak_valid_ditolak(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);

        foreach (['2026-02-30', 'besok', 'today', '2026-2-5'] as $tanggal) {
            try {
                $keuangan->catat([
                    'tanggal' => $tanggal,
                    'kategori_id' => $infaqJumat->id,
                    'dana_id' => $operasional->id,
                    'rekening_id' => $kasTunai->id,
                    'nominal' => 100000,
                    'keterangan' => null,
                    'bukti' => null,
                ], $staf);
                $this->fail("Tanggal {$tanggal} seharusnya ditolak.");
            } catch (KeuanganException $e) {
                $this->assertSame('Tanggal tidak valid.', $e->getMessage());
            }
        }

        $this->assertSame(0, Transaksi::query()->count());
    }

    public function test_tanggal_di_bulan_tutup_buku_ditolak(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $this->assertNull($keuangan->bulanTerakhirDitutup());

        TutupBuku::create([
            'tahun' => 2026,
            'bulan' => 10,
            'ditutup_oleh' => $bendahara->id,
        ]);

        $terakhir = $keuangan->bulanTerakhirDitutup();
        $this->assertInstanceOf(CarbonImmutable::class, $terakhir);
        $this->assertSame('2026-10-01', $terakhir->format('Y-m-d'));

        try {
            $keuangan->catat([
                'tanggal' => '2026-10-15',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 100000,
                'keterangan' => null,
                'bukti' => null,
            ], $staf);
            $this->fail('Tanggal di bulan tutup buku seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Bulan Oktober 2026 sudah Tutup Buku.', $e->getMessage());
        }

        try {
            $keuangan->catat([
                'tanggal' => '2026-09-10',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 100000,
                'keterangan' => null,
                'bukti' => null,
            ], $staf);
            $this->fail('Tanggal sebelum bulan tutup buku terakhir seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertStringContainsString('sudah Tutup Buku.', $e->getMessage());
        }

        $this->assertSame(0, Transaksi::query()->count());
    }

    public function test_kategori_nonaktif_ditolak(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $kategori = Kategori::create([
            'nama' => 'Donasi Lama',
            'jenis' => JenisKategori::Pemasukan,
            'aktif' => false,
        ]);

        $keuangan = app(Keuangan::class);

        try {
            $keuangan->catat([
                'tanggal' => '2026-11-24',
                'kategori_id' => $kategori->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 100000,
                'keterangan' => null,
                'bukti' => null,
            ], $staf);
            $this->fail('Kategori nonaktif seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Donasi Lama sudah nonaktif.', $e->getMessage());
        }

        $danaNonaktif = Dana::create(['nama' => 'Dana Lama', 'aktif' => false]);
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        try {
            $keuangan->catat([
                'tanggal' => '2026-11-24',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $danaNonaktif->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 100000,
                'keterangan' => null,
                'bukti' => null,
            ], $staf);
            $this->fail('Dana nonaktif seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Dana Lama sudah nonaktif.', $e->getMessage());
        }

        $rekeningNonaktif = Rekening::create([
            'nama' => 'Bank Lama',
            'jenis' => JenisRekening::Bank,
            'aktif' => false,
        ]);

        try {
            $keuangan->catat([
                'tanggal' => '2026-11-24',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $rekeningNonaktif->id,
                'nominal' => 100000,
                'keterangan' => null,
                'bukti' => null,
            ], $staf);
            $this->fail('Rekening nonaktif seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Bank Lama sudah nonaktif.', $e->getMessage());
        }

        $this->assertSame(0, Transaksi::query()->count());
    }

    public function test_nominal_nol_ditolak(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);

        foreach ([0, -5000] as $nominal) {
            try {
                $keuangan->catat([
                    'tanggal' => '2026-11-24',
                    'kategori_id' => $infaqJumat->id,
                    'dana_id' => $operasional->id,
                    'rekening_id' => $kasTunai->id,
                    'nominal' => $nominal,
                    'keterangan' => null,
                    'bukti' => null,
                ], $staf);
                $this->fail("Nominal {$nominal} seharusnya ditolak.");
            } catch (KeuanganException $e) {
                $this->assertSame('Nominal harus lebih dari 0.', $e->getMessage());
            }
        }

        try {
            $keuangan->catat([
                'tanggal' => '2026-11-24',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 1_000_000_000_001,
                'keterangan' => null,
                'bukti' => null,
            ], $staf);
            $this->fail('Nominal terlalu besar seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Nominal terlalu besar.', $e->getMessage());
        }

        $this->assertSame(0, Transaksi::query()->count());
    }

    public function test_pimpinan_tidak_bisa_catat(): void
    {
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $this->assertTrue($pimpinan->bisaLihatKeuangan());
        $this->assertFalse($pimpinan->bisaInputKeuangan());
        $this->assertTrue(Gate::forUser($pimpinan)->allows('viewAny', Transaksi::class));

        $this->expectException(AuthorizationException::class);

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100000,
            'keterangan' => null,
            'bukti' => null,
        ], $pimpinan);
    }

    public function test_admin_tanpa_peran_keuangan_tidak_bisa_catat(): void
    {
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $panitiaZakat = User::factory()->withRoles(Role::PanitiaZakat)->create();
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();

        $this->assertFalse($admin->bisaLihatKeuangan());
        $this->assertFalse($admin->bisaInputKeuangan());
        $this->assertFalse($panitiaZakat->bisaLihatKeuangan());
        $this->assertTrue($bendahara->bisaLihatKeuangan());
        $this->assertTrue($bendahara->bisaInputKeuangan());
        $this->assertTrue($staf->bisaLihatKeuangan());
        $this->assertTrue($staf->bisaInputKeuangan());

        $this->assertFalse(Gate::forUser($admin)->allows('viewAny', Transaksi::class));
        $this->assertFalse(Gate::forUser($bendahara)->allows('create', Transaksi::class));
        $this->assertFalse(Gate::forUser($bendahara)->allows('deleteAny', Transaksi::class));
        $this->assertTrue(Gate::forUser($bendahara)->allows('penyesuaian', Transaksi::class));
        $this->assertTrue(Gate::forUser($bendahara)->allows('tutupBuku', Transaksi::class));
        $this->assertFalse(Gate::forUser($staf)->allows('penyesuaian', Transaksi::class));
        $this->assertFalse(Gate::forUser($staf)->allows('tutupBuku', Transaksi::class));

        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $this->expectException(AuthorizationException::class);

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100000,
            'keterangan' => null,
            'bukti' => null,
        ], $admin);
    }

    public function test_saldo_awal_hanya_bendahara(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();

        $this->expectException(AuthorizationException::class);

        app(Keuangan::class)->saldoAwal($operasional->id, $kasTunai->id, 1000000, '2026-11-01', $staf);
    }

    public function test_saldo_awal_bukan_kategori(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();

        $keuangan = app(Keuangan::class);
        $saldoAwal = $keuangan->saldoAwal($operasional->id, $kasTunai->id, 2500000, '2026-11-01', $bendahara);

        $this->assertSame(JenisTransaksi::SaldoAwal, $saldoAwal->jenis);
        $this->assertSame(Arah::Masuk, $saldoAwal->arah);
        $this->assertNull($saldoAwal->kategori_id);
        $this->assertSame(2500000, $saldoAwal->nominal);
        $this->assertSame($bendahara->id, $saldoAwal->dibuat_oleh);
        $this->assertSame(2500000, $keuangan->saldo($operasional->id, $kasTunai->id));
    }

    public function test_transfer_memindahkan_saldo_antar_rekening(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $bsi = Rekening::create([
            'nama' => 'BSI',
            'jenis' => JenisRekening::Bank,
        ]);
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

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

        try {
            $keuangan->transfer($operasional->id, $kasTunai->id, $kasTunai->id, 100000, '2026-11-24', null, $staf);
            $this->fail('Transfer ke rekening yang sama seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Rekening asal dan tujuan harus berbeda.', $e->getMessage());
        }

        [$keluar, $masuk] = $keuangan->transfer(
            $operasional->id,
            $kasTunai->id,
            $bsi->id,
            200000,
            '2026-11-24',
            'Setor tunai ke BSI',
            $staf,
        );

        $this->assertSame(JenisTransaksi::Transfer, $keluar->jenis);
        $this->assertSame(Arah::Keluar, $keluar->arah);
        $this->assertSame($kasTunai->id, $keluar->rekening_id);
        $this->assertNull($keluar->kategori_id);

        $this->assertSame(JenisTransaksi::Transfer, $masuk->jenis);
        $this->assertSame(Arah::Masuk, $masuk->arah);
        $this->assertSame($bsi->id, $masuk->rekening_id);
        $this->assertNull($masuk->kategori_id);

        $this->assertSame($masuk->id, $keluar->pasangan_id);
        $this->assertSame($keluar->id, $masuk->pasangan_id);
        $this->assertSame(300000, $keuangan->saldo($operasional->id, $kasTunai->id));
        $this->assertSame(200000, $keuangan->saldo($operasional->id, $bsi->id));
        $this->assertSame(500000, $keuangan->saldoDana($operasional->id));
    }

    public function test_transfer_melebihi_saldo_ditolak(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $bsi = Rekening::create([
            'nama' => 'BSI',
            'jenis' => JenisRekening::Bank,
        ]);
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $keuangan->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        try {
            $keuangan->transfer($operasional->id, $kasTunai->id, $bsi->id, 150000, '2026-11-24', null, $staf);
            $this->fail('Transfer melebihi saldo seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Saldo Operasional di Kas Tunai tidak cukup. Tersedia Rp100.000.', $e->getMessage());
        }

        $this->assertSame(1, Transaksi::query()->count());
        $this->assertSame(100000, $keuangan->saldo($operasional->id, $kasTunai->id));
        $this->assertSame(0, $keuangan->saldo($operasional->id, $bsi->id));
    }

    public function test_pindah_dana_hanya_bendahara(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();

        $this->expectException(AuthorizationException::class);

        app(Keuangan::class)->pindahDana(
            $operasional->id,
            $pembangunan->id,
            $kasTunai->id,
            100000,
            '2026-11-24',
            'Talangan',
            $staf,
        );
    }

    public function test_pindah_dana_dari_zakat_ditolak(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $zakatFitrah = $this->dana('zakat_fitrah');
        $zakatMal = $this->dana('zakat_mal');
        $kasTunai = $this->kasTunai();

        $keuangan = app(Keuangan::class);
        $keuangan->saldoAwal($zakatFitrah->id, $kasTunai->id, 500000, '2026-11-01', $bendahara);
        $keuangan->saldoAwal($zakatMal->id, $kasTunai->id, 500000, '2026-11-01', $bendahara);

        foreach ([$zakatFitrah, $zakatMal] as $danaZakat) {
            try {
                $keuangan->pindahDana(
                    $danaZakat->id,
                    $operasional->id,
                    $kasTunai->id,
                    100000,
                    '2026-11-24',
                    'Uji pindah zakat',
                    $bendahara,
                );
                $this->fail('Pindah dana dari Zakat seharusnya ditolak.');
            } catch (KeuanganException $e) {
                $this->assertSame('Dana Zakat tidak bisa dipindahkan ke Dana lain.', $e->getMessage());
            }
        }

        try {
            $keuangan->pindahDana($operasional->id, $operasional->id, $kasTunai->id, 100000, '2026-11-24', 'Sama', $bendahara);
            $this->fail('Pindah dana ke dana yang sama seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Dana asal dan tujuan harus berbeda.', $e->getMessage());
        }

        try {
            $keuangan->pindahDana($operasional->id, $this->dana('pembangunan')->id, $kasTunai->id, 100000, '2026-11-24', '   ', $bendahara);
            $this->fail('Pindah dana tanpa alasan seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Alasan wajib diisi.', $e->getMessage());
        }

        $this->assertSame(2, Transaksi::query()->count());
    }

    public function test_pindah_dana_memindahkan_saldo_antar_dana(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();

        $keuangan = app(Keuangan::class);
        $keuangan->saldoAwal($operasional->id, $kasTunai->id, 500000, '2026-11-01', $bendahara);

        [$keluar, $masuk] = $keuangan->pindahDana(
            $operasional->id,
            $pembangunan->id,
            $kasTunai->id,
            150000,
            '2026-11-24',
            'Talangan renovasi atap',
            $bendahara,
        );

        $this->assertSame(JenisTransaksi::PindahDana, $keluar->jenis);
        $this->assertSame(Arah::Keluar, $keluar->arah);
        $this->assertSame($operasional->id, $keluar->dana_id);
        $this->assertSame('Talangan renovasi atap', $keluar->keterangan);
        $this->assertNull($keluar->kategori_id);

        $this->assertSame(JenisTransaksi::PindahDana, $masuk->jenis);
        $this->assertSame(Arah::Masuk, $masuk->arah);
        $this->assertSame($pembangunan->id, $masuk->dana_id);
        $this->assertSame('Talangan renovasi atap', $masuk->keterangan);
        $this->assertNull($masuk->kategori_id);

        $this->assertSame($masuk->id, $keluar->pasangan_id);
        $this->assertSame($keluar->id, $masuk->pasangan_id);
        $this->assertSame(350000, $keuangan->saldo($operasional->id, $kasTunai->id));
        $this->assertSame(150000, $keuangan->saldo($pembangunan->id, $kasTunai->id));
        $this->assertSame(500000, $keuangan->saldoRekening($kasTunai->id));
    }

    public function test_path_bukti_di_luar_folder_ditolak(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);

        $pathTidakValid = [
            'livewire-tmp/x.jpg',
            '../rahasia.pdf',
            'bukti-transaksi/../rahasia.pdf',
            'bukti-transaksi/sub/nota.jpg',
            'bukti-transaksi/nota.php',
            'bukti-transaksi/nota.jpg.php',
            'bukti-transaksi/tidak-ada.pdf',
            'bukti-transaksi/.jpg',
            '',
            "bukti-transaksi/abc123.jpg\n",
            'bukti-transaksi/'.str_repeat('a', 101).'.jpg',
        ];

        foreach ($pathTidakValid as $path) {
            try {
                $keuangan->catat([
                    'tanggal' => '2026-11-24',
                    'kategori_id' => $infaqJumat->id,
                    'dana_id' => $operasional->id,
                    'rekening_id' => $kasTunai->id,
                    'nominal' => 100000,
                    'keterangan' => null,
                    'bukti' => $path,
                ], $staf);
                $this->fail("Path bukti '{$path}' seharusnya ditolak.");
            } catch (KeuanganException $e) {
                $this->assertSame('Berkas bukti tidak valid.', $e->getMessage());
            }
        }

        $this->assertSame(0, Transaksi::query()->count());

        $lamaOktober = $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 200000,
            'keterangan' => null,
            'bukti' => 'bukti-transaksi/abc123XYZ.pdf',
        ], $staf);

        $keuangan->tutupBuku(2026, 10, $bendahara);

        $lamaNovember = $keuangan->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 150000,
            'keterangan' => null,
            'bukti' => 'bukti-transaksi/nota01.jpg',
        ], $staf);

        try {
            $keuangan->koreksi($lamaNovember, [
                'tanggal' => '2026-11-20',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 175000,
                'keterangan' => null,
                'bukti' => 'livewire-tmp/x.jpg',
            ], 'Coba path tidak valid di koreksi', $staf);
            $this->fail('Koreksi dengan path bukti di luar folder seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Berkas bukti tidak valid.', $e->getMessage());
        }

        try {
            $keuangan->penyesuaian($lamaOktober, [
                'tanggal' => '2026-11-24',
                'kategori_id' => $infaqJumat->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'arah' => Arah::Masuk,
                'nominal' => 50000,
                'bukti' => 'livewire-tmp/x.jpg',
            ], 'Coba path tidak valid di penyesuaian', $bendahara);
            $this->fail('Penyesuaian dengan path bukti di luar folder seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Berkas bukti tidak valid.', $e->getMessage());
        }

        $this->assertFalse($lamaNovember->fresh()->isDibatalkan());
        $this->assertSame(2, Transaksi::query()->count());
    }

    public function test_pengeluaran_mundur_yang_membuat_bulan_lalu_minus_ditolak(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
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

        try {
            $keuangan->catat([
                'tanggal' => '2026-10-10',
                'kategori_id' => $listrik->id,
                'dana_id' => $operasional->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 300000,
                'keterangan' => null,
                'bukti' => null,
            ], $staf);
            $this->fail('Pengeluaran mundur yang membuat bulan lalu minus seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Saldo Operasional di Kas Tunai akan minus pada akhir Oktober 2026.', $e->getMessage());
        }

        try {
            $keuangan->transfer(
                $operasional->id,
                $kasTunai->id,
                $bsi->id,
                300000,
                '2026-10-10',
                null,
                $staf,
            );
            $this->fail('Transfer mundur yang membuat bulan lalu minus seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Saldo Operasional di Kas Tunai akan minus pada akhir Oktober 2026.', $e->getMessage());
        }

        // Pengeluaran di September yang masih menyisakan saldo September >= 0 namun membuat akhir Oktober minus juga ditolak.
        $keuangan->catat([
            'tanggal' => '2026-09-05',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        $keuangan->catat([
            'tanggal' => '2026-10-10',
            'kategori_id' => $listrik->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 400000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        $keuangan->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 300000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        try {
            $keuangan->catat([
                'tanggal' => '2026-09-15',
                'kategori_id' => $listrik->id,
                'dana_id' => $pembangunan->id,
                'rekening_id' => $kasTunai->id,
                'nominal' => 200000,
                'keterangan' => null,
                'bukti' => null,
            ], $staf);
            $this->fail('Pengeluaran September yang membuat akhir Oktober minus seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Saldo Pembangunan di Kas Tunai akan minus pada akhir Oktober 2026.', $e->getMessage());
        }

        $this->assertSame(4, Transaksi::query()->count());
        $this->assertSame(500000, $keuangan->saldo($operasional->id, $kasTunai->id));
        $this->assertSame(400000, $keuangan->saldo($pembangunan->id, $kasTunai->id));
    }

    public function test_pengeluaran_mundur_yang_tertutup_pemasukan_sebelumnya_lolos(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $listrik = $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran);

        $keuangan = app(Keuangan::class);
        $keuangan->catat([
            'tanggal' => '2026-10-05',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $pengeluaran = $keuangan->catat([
            'tanggal' => '2026-10-10',
            'kategori_id' => $listrik->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 300000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $this->assertSame(Arah::Keluar, $pengeluaran->arah);
        $this->assertSame(2, Transaksi::query()->count());
        $this->assertSame(200000, $keuangan->saldo($operasional->id, $kasTunai->id));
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

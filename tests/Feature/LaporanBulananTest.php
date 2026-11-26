<?php

namespace Tests\Feature;

use App\Enums\Arah;
use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Filament\Pages\LaporanKeuangan;
use App\Filament\Pages\TutupBukuPage;
use App\Models\Dana;
use App\Models\Rekening;
use App\Models\Setting;
use App\Models\TutupBuku;
use App\Models\User;
use App\Support\Keuangan;
use App\Support\LaporanBulanan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LaporanBulananTest extends TestCase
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

    public function test_laporan_mengelompokkan_per_kategori(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();

        $danaNonaktifKosong = Dana::create([
            'nama' => 'Dana Lama Kosong',
            'aktif' => false,
        ]);
        $danaNonaktifAdaTransaksi = Dana::create([
            'nama' => 'Dana Kegiatan Khusus',
            'aktif' => true,
        ]);

        $keuangan = app(Keuangan::class);

        $keuangan->catat([
            'tanggal' => '2026-11-06',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => 'Jumat 1',
            'bukti' => null,
        ], $staf);
        $keuangan->catat([
            'tanggal' => '2026-11-13',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 250000,
            'keterangan' => 'Jumat 2',
            'bukti' => null,
        ], $staf);
        $keuangan->catat([
            'tanggal' => '2026-11-14',
            'kategori_id' => $this->kategori('Infaq Transfer')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 300000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        $keuangan->catat([
            'tanggal' => '2026-11-15',
            'kategori_id' => $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran)->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 150000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        $keuangan->catat([
            'tanggal' => '2026-11-16',
            'kategori_id' => $this->kategori('Honor Marbot', JenisKategori::Pengeluaran)->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 200000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $keuangan->catat([
            'tanggal' => '2026-11-18',
            'kategori_id' => $this->kategori('Infaq Kotak Harian')->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 1000000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        $keuangan->catat([
            'tanggal' => '2026-11-19',
            'kategori_id' => $this->kategori('Pembangunan dan Renovasi', JenisKategori::Pengeluaran)->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 400000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        // Dana aktif memiliki transaksi di November lalu dinonaktifkan (saldo 0) tetap tampil di laporan November.
        $keuangan->catat([
            'tanggal' => '2026-11-05',
            'kategori_id' => $this->kategori('Pemasukan Lain-lain')->id,
            'dana_id' => $danaNonaktifAdaTransaksi->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 120000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->catat([
            'tanggal' => '2026-11-08',
            'kategori_id' => $this->kategori('Pengeluaran Lain-lain', JenisKategori::Pengeluaran)->id,
            'dana_id' => $danaNonaktifAdaTransaksi->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 120000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $danaNonaktifAdaTransaksi->update(['aktif' => false]);

        $laporan = LaporanBulanan::buat(2026, 11);

        $this->assertSame('November 2026', $laporan['periode']);

        $danaKoleksi = collect($laporan['dana']);
        $this->assertNull($danaKoleksi->firstWhere('id', $danaNonaktifKosong->id));
        $this->assertNotNull($danaKoleksi->firstWhere('id', $danaNonaktifAdaTransaksi->id));

        $op = $danaKoleksi->firstWhere('id', $operasional->id);
        $this->assertNotNull($op);
        $this->assertSame('Operasional', $op['nama']);
        $this->assertSame(0, $op['saldo_awal_bulan']);
        $this->assertSame(0, $op['saldo_awal_peralihan']);
        $this->assertSame(1050000, $op['total_pemasukan']);
        $this->assertSame(350000, $op['total_pengeluaran']);
        $this->assertSame(700000, $op['saldo_akhir_bulan']);

        $pemasukanOp = collect($op['pemasukan'])->pluck('jumlah', 'kategori')->all();
        $this->assertSame([
            'Infaq Kotak Jumat' => 750000,
            'Infaq Transfer' => 300000,
        ], $pemasukanOp);

        $pengeluaranOp = collect($op['pengeluaran'])->pluck('jumlah', 'kategori')->all();
        $this->assertSame([
            'Listrik dan Air' => 150000,
            'Honor Marbot' => 200000,
        ], $pengeluaranOp);

        $pemb = $danaKoleksi->firstWhere('id', $pembangunan->id);
        $this->assertNotNull($pemb);
        $this->assertSame(1000000, $pemb['total_pemasukan']);
        $this->assertSame(400000, $pemb['total_pengeluaran']);
        $this->assertSame(600000, $pemb['saldo_akhir_bulan']);

        $zakatFitrah = $danaKoleksi->firstWhere('nama', 'Zakat Fitrah');
        $this->assertNotNull($zakatFitrah);
        $this->assertSame(0, $zakatFitrah['saldo_akhir_bulan']);
        $this->assertSame([], $zakatFitrah['pemasukan']);

        $rekeningKoleksi = collect($laporan['rekening']);
        $this->assertCount(2, $rekeningKoleksi);
        $this->assertSame(700000, $rekeningKoleksi->firstWhere('dana', 'Operasional')['saldo']);
        $this->assertSame(600000, $rekeningKoleksi->firstWhere('dana', 'Pembangunan')['saldo']);
    }

    public function test_saldo_awal_peralihan_bukan_pemasukan(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $keuangan = app(Keuangan::class);

        $keuangan->saldoAwal($operasional->id, $kasTunai->id, 5000000, '2026-10-01', $bendahara);
        $keuangan->catat([
            'tanggal' => '2026-10-10',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);

        $laporanOktober = LaporanBulanan::buat(2026, 10);
        $opOktober = collect($laporanOktober['dana'])->firstWhere('id', $operasional->id);

        $this->assertSame(0, $opOktober['saldo_awal_bulan']);
        $this->assertSame(5000000, $opOktober['saldo_awal_peralihan']);
        $this->assertSame(500000, $opOktober['total_pemasukan']);
        $this->assertCount(1, $opOktober['pemasukan']);
        $this->assertSame(5500000, $opOktober['saldo_akhir_bulan']);

        $laporanNovember = LaporanBulanan::buat(2026, 11);
        $opNovember = collect($laporanNovember['dana'])->firstWhere('id', $operasional->id);

        $this->assertSame(5500000, $opNovember['saldo_awal_bulan']);
        $this->assertSame(0, $opNovember['saldo_awal_peralihan']);
        $this->assertSame(0, $opNovember['total_pemasukan']);
        $this->assertSame(5500000, $opNovember['saldo_akhir_bulan']);
    }

    public function test_transfer_tidak_mengubah_bagian_dana(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $bsi = Rekening::create(['nama' => 'BSI', 'jenis' => JenisRekening::Bank]);

        $keuangan = app(Keuangan::class);
        $keuangan->catat([
            'tanggal' => '2026-11-05',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 1000000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        $keuangan->transfer($operasional->id, $kasTunai->id, $bsi->id, 400000, '2026-11-10', 'Setor bank', $staf);

        $laporan = LaporanBulanan::buat(2026, 11);
        $op = collect($laporan['dana'])->firstWhere('id', $operasional->id);

        $this->assertSame(1000000, $op['total_pemasukan']);
        $this->assertSame(0, $op['total_pengeluaran']);
        $this->assertSame(0, $op['pindah_dana_masuk']);
        $this->assertSame(0, $op['pindah_dana_keluar']);
        $this->assertSame(1000000, $op['saldo_akhir_bulan']);

        $rekening = collect($laporan['rekening']);
        $this->assertSame(600000, $rekening->firstWhere('rekening', 'Kas Tunai')['saldo']);
        $this->assertSame(400000, $rekening->firstWhere('rekening', 'BSI')['saldo']);
    }

    public function test_pindah_dana_tercatat_di_kedua_dana(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();

        $keuangan = app(Keuangan::class);
        $keuangan->catat([
            'tanggal' => '2026-11-05',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 1000000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->pindahDana($operasional->id, $pembangunan->id, $kasTunai->id, 350000, '2026-11-12', 'Talangan semen', $bendahara);

        $laporan = LaporanBulanan::buat(2026, 11);
        $danaKoleksi = collect($laporan['dana']);
        $op = $danaKoleksi->firstWhere('id', $operasional->id);
        $pemb = $danaKoleksi->firstWhere('id', $pembangunan->id);

        $this->assertSame(1000000, $op['total_pemasukan']);
        $this->assertSame(0, $op['total_pengeluaran']);
        $this->assertSame(0, $op['pindah_dana_masuk']);
        $this->assertSame(350000, $op['pindah_dana_keluar']);
        $this->assertSame(650000, $op['saldo_akhir_bulan']);

        $this->assertSame(0, $pemb['total_pemasukan']);
        $this->assertSame(0, $pemb['total_pengeluaran']);
        $this->assertSame(350000, $pemb['pindah_dana_masuk']);
        $this->assertSame(0, $pemb['pindah_dana_keluar']);
        $this->assertSame(350000, $pemb['saldo_akhir_bulan']);
    }

    public function test_penyesuaian_arah_berlawanan_mengurangi_kategori(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');
        $infaqTransfer = $this->kategori('Infaq Transfer');
        $listrik = $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran);

        $keuangan = app(Keuangan::class);
        $lamaInfaq = $keuangan->catat([
            'tanggal' => '2026-10-10',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $lamaListrik = $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $listrik->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 200000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->tutupBuku(2026, 10, $bendahara);

        $keuangan->catat([
            'tanggal' => '2026-11-05',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 400000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->catat([
            'tanggal' => '2026-11-06',
            'kategori_id' => $listrik->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 300000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->catat([
            'tanggal' => '2026-11-07',
            'kategori_id' => $infaqTransfer->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);

        // Penyesuaian arah berlawanan: Keluar mengurangi kategori Pemasukan; Masuk mengurangi kategori Pengeluaran.
        $keuangan->penyesuaian($lamaInfaq, [
            'tanggal' => '2026-11-10',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'arah' => Arah::Keluar,
            'nominal' => 100000,
        ], 'Kelebihan catat infaq Oktober', $bendahara);
        $keuangan->penyesuaian($lamaListrik, [
            'tanggal' => '2026-11-11',
            'kategori_id' => $listrik->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'arah' => Arah::Masuk,
            'nominal' => 50000,
        ], 'Kelebihan catat listrik Oktober', $bendahara);
        $keuangan->penyesuaian($lamaInfaq, [
            'tanggal' => '2026-11-12',
            'kategori_id' => $infaqTransfer->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'arah' => Arah::Keluar,
            'nominal' => 100000,
        ], 'Koreksi penuh infaq transfer', $bendahara);

        $laporan = LaporanBulanan::buat(2026, 11);
        $op = collect($laporan['dana'])->firstWhere('id', $operasional->id);

        $this->assertSame(300000, $op['saldo_awal_bulan']);
        $this->assertSame([
            ['kategori' => 'Infaq Kotak Jumat', 'jumlah' => 300000],
        ], $op['pemasukan']);
        $this->assertSame(300000, $op['total_pemasukan']);
        $this->assertSame([
            ['kategori' => 'Listrik dan Air', 'jumlah' => 250000],
        ], $op['pengeluaran']);
        $this->assertSame(250000, $op['total_pengeluaran']);
        $this->assertSame(350000, $op['saldo_akhir_bulan']);
    }

    public function test_transaksi_dibatalkan_tidak_dihitung(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $bsi = Rekening::create(['nama' => 'BSI', 'jenis' => JenisRekening::Bank]);

        $keuangan = app(Keuangan::class);
        $keuangan->catat([
            'tanggal' => '2026-11-05',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        $batalMasuk = $keuangan->catat([
            'tanggal' => '2026-11-06',
            'kategori_id' => $this->kategori('Infaq Transfer')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 200000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        $batalKeluar = $keuangan->catat([
            'tanggal' => '2026-11-07',
            'kategori_id' => $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran)->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        [$batalTransfer] = $keuangan->transfer($operasional->id, $kasTunai->id, $bsi->id, 150000, '2026-11-08', null, $staf);

        $keuangan->batalkan($batalMasuk, 'Salah catat', $staf);
        $keuangan->batalkan($batalKeluar, 'Salah catat', $staf);
        $keuangan->batalkan($batalTransfer, 'Salah rekening', $staf);

        $laporan = LaporanBulanan::buat(2026, 11);
        $op = collect($laporan['dana'])->firstWhere('id', $operasional->id);

        $this->assertSame([
            ['kategori' => 'Infaq Kotak Jumat', 'jumlah' => 500000],
        ], $op['pemasukan']);
        $this->assertSame(500000, $op['total_pemasukan']);
        $this->assertSame([], $op['pengeluaran']);
        $this->assertSame(0, $op['total_pengeluaran']);
        $this->assertSame(500000, $op['saldo_akhir_bulan']);

        $rekening = collect($laporan['rekening']);
        $this->assertCount(1, $rekening);
        $this->assertSame('Kas Tunai', $rekening->first()['rekening']);
        $this->assertSame(500000, $rekening->first()['saldo']);
    }

    public function test_invarian_saldo_akhir(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();
        $bsi = Rekening::create(['nama' => 'BSI', 'jenis' => JenisRekening::Bank]);

        $keuangan = app(Keuangan::class);

        // Oktober 2026
        $keuangan->saldoAwal($operasional->id, $kasTunai->id, 1000000, '2026-10-01', $bendahara);
        $keuangan->catat([
            'tanggal' => '2026-10-05',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 600000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $lamaListrik = $keuangan->catat([
            'tanggal' => '2026-10-12',
            'kategori_id' => $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran)->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 200000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->transfer($operasional->id, $kasTunai->id, $bsi->id, 300000, '2026-10-15', null, $bendahara);
        $keuangan->pindahDana($operasional->id, $pembangunan->id, $bsi->id, 150000, '2026-10-20', 'Bantuan', $bendahara);
        $keuangan->saldoAwal($pembangunan->id, $kasTunai->id, 2000000, '2026-11-01', $bendahara);
        $keuangan->tutupBuku(2026, 10, $bendahara);

        // November 2026
        $keuangan->catat([
            'tanggal' => '2026-11-05',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 800000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->catat([
            'tanggal' => '2026-11-06',
            'kategori_id' => $this->kategori('Honor Marbot', JenisKategori::Pengeluaran)->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 250000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->transfer($operasional->id, $kasTunai->id, $bsi->id, 200000, '2026-11-10', null, $bendahara);
        $keuangan->pindahDana($operasional->id, $pembangunan->id, $bsi->id, 100000, '2026-11-15', 'Tambahan', $bendahara);
        $keuangan->penyesuaian($lamaListrik, [
            'tanggal' => '2026-11-18',
            'kategori_id' => $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran)->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'arah' => Arah::Masuk,
            'nominal' => 50000,
        ], 'Koreksi listrik', $bendahara);
        $batal = $keuangan->catat([
            'tanggal' => '2026-11-19',
            'kategori_id' => $this->kategori('Infaq Transfer')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $bsi->id,
            'nominal' => 999000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->batalkan($batal, 'Salah nominal', $bendahara);

        foreach ([[2026, 10], [2026, 11]] as [$tahun, $bulan]) {
            $laporan = LaporanBulanan::buat($tahun, $bulan);
            $rekeningPerDana = collect($laporan['rekening'])->groupBy('dana');

            foreach ($laporan['dana'] as $dana) {
                $expected = $dana['saldo_awal_bulan']
                    + $dana['saldo_awal_peralihan']
                    + $dana['total_pemasukan']
                    - $dana['total_pengeluaran']
                    + $dana['pindah_dana_masuk']
                    - $dana['pindah_dana_keluar'];

                $this->assertSame($expected, $dana['saldo_akhir_bulan']);

                $jumlahRekening = (int) ($rekeningPerDana->get($dana['nama'])?->sum('saldo') ?? 0);
                $this->assertSame($dana['saldo_akhir_bulan'], $jumlahRekening);
            }
        }

        $november = LaporanBulanan::buat(2026, 11);
        $opNov = collect($november['dana'])->firstWhere('id', $operasional->id);
        $pembNov = collect($november['dana'])->firstWhere('id', $pembangunan->id);

        // Operasional Okt: 1.000.000 + 600.000 - 200.000 - 150.000 = 1.250.000
        // Operasional Nov: 1.250.000 + 800.000 - (250.000 - 50.000) - 100.000 = 1.750.000
        $this->assertSame(1250000, $opNov['saldo_awal_bulan']);
        $this->assertSame(1750000, $opNov['saldo_akhir_bulan']);

        // Pembangunan Okt: 150.000; Nov: 150.000 + 2.000.000 + 100.000 = 2.250.000
        $this->assertSame(150000, $pembNov['saldo_awal_bulan']);
        $this->assertSame(2000000, $pembNov['saldo_awal_peralihan']);
        $this->assertSame(2250000, $pembNov['saldo_akhir_bulan']);
    }

    public function test_halaman_laporan_untuk_pimpinan_200_dan_jamaah_403(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $jamaah = User::factory()->create();

        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $keuangan = app(Keuangan::class);

        $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 450000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->tutupBuku(2026, 10, $bendahara);

        $keuangan->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $this->kategori('Infaq Kotak Harian')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 775000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);

        $url = LaporanKeuangan::getUrl();

        $this->get($url)->assertRedirect('/masuk');
        $this->actingAs($jamaah)->get($url)->assertForbidden();
        $this->actingAs($admin)->get($url)->assertForbidden();
        $this->actingAs($staf)->get($url)->assertOk();
        $this->actingAs($pimpinan)->get($url)->assertOk();

        Livewire::actingAs($jamaah)
            ->test(LaporanKeuangan::class)
            ->assertForbidden();

        Livewire::actingAs($pimpinan)
            ->test(LaporanKeuangan::class)
            ->assertOk()
            ->assertSee('November 2026')
            ->assertSee('Belum Tutup Buku')
            ->assertSee('Rp775.000')
            ->assertActionHasUrl('cetak', route('keuangan.cetak', ['tahun' => 2026, 'bulan' => 11]))
            ->fillForm(['bulan' => '2026-10'])
            ->assertSee('Oktober 2026')
            ->assertSee('Sudah Tutup Buku')
            ->assertSee('Rp450.000')
            ->assertActionHasUrl('cetak', route('keuangan.cetak', ['tahun' => 2026, 'bulan' => 10]));
    }

    public function test_versi_cetak_200_untuk_staf_403_untuk_admin(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $jamaah = User::factory()->create();

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-20',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $this->dana('operasional')->id,
            'rekening_id' => $this->kasTunai()->id,
            'nominal' => 625000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $url = route('keuangan.cetak', ['tahun' => 2026, 'bulan' => 11]);

        $this->get($url)->assertRedirect('/masuk');
        $this->actingAs($admin)->get($url)->assertForbidden();
        $this->actingAs($jamaah)->get($url)->assertForbidden();
        $this->actingAs($pimpinan)->get($url)->assertOk();

        $response = $this->actingAs($staf)->get($url);
        $response->assertOk()
            ->assertSee('lang="id"', false)
            ->assertSee('<title>Laporan Keuangan November 2026 — Masjid Bukit Palma</title>', false)
            ->assertSee('Infaq Kotak Jumat')
            ->assertSee('Rp625.000')
            ->assertSee('window.print()', false)
            ->assertSee('@media print', false)
            ->assertDontSee('@vite', false)
            ->assertDontSee('fi-sidebar', false);

        $this->actingAs($staf)->get('/keuangan/cetak/2026/13')->assertNotFound();
        $this->actingAs($staf)->get('/keuangan/cetak/bukan/11')->assertNotFound();
    }

    public function test_versi_cetak_memakai_alamat_dari_profil_masjid(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $url = route('keuangan.cetak', ['tahun' => 2026, 'bulan' => 11]);

        $this->actingAs($staf)->get($url)
            ->assertOk()
            ->assertSee('Jl. Bukit Palma, Citraland Utara, Pakal, Surabaya 60197');

        Setting::put('profil', [
            'alamat' => 'Jl. Bukit Palma Blok E9 No. 1, Surabaya',
        ]);

        $this->actingAs($staf)->get($url)
            ->assertOk()
            ->assertSee('Jl. Bukit Palma Blok E9 No. 1, Surabaya')
            ->assertDontSee('Jl. Bukit Palma, Citraland Utara, Pakal, Surabaya 60197');

        Setting::put('profil', [
            'alamat' => null,
        ]);

        $this->actingAs($staf)->get($url)
            ->assertOk()
            ->assertDontSee('class="cetak-alamat"', false);
    }

    public function test_dana_kosong_satu_baris(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
        $zakatFitrah = $this->dana('zakat_fitrah');
        $zakatMal = $this->dana('zakat_mal');
        $kasTunai = $this->kasTunai();
        $pemasukanUmum = $this->kategori('Pemasukan Umum');
        $pengeluaranUmum = $this->kategori('Pengeluaran Umum', JenisKategori::Pengeluaran);

        $keuangan = app(Keuangan::class);

        // Operasional hanya punya saldo awal bulan dari transaksi Oktober (tanpa transaksi di November).
        $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $pemasukanUmum->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 200000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        // Pembangunan punya pemasukan dan pengeluaran seimbang di November (saldo akhir 0).
        $keuangan->catat([
            'tanggal' => '2026-11-10',
            'kategori_id' => $pemasukanUmum->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        $keuangan->catat([
            'tanggal' => '2026-11-12',
            'kategori_id' => $pengeluaranUmum->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        Livewire::actingAs($staf)
            ->test(LaporanKeuangan::class)
            ->assertOk()
            ->assertSee('Ringkasan keuangan Operasional bulan November 2026')
            ->assertSee('Ringkasan keuangan Pembangunan bulan November 2026')
            ->assertDontSee('Operasional: tidak ada transaksi bulan ini.')
            ->assertDontSee('Pembangunan: tidak ada transaksi bulan ini.')
            ->assertSeeHtml('<p class="laporan-nihil">Zakat Fitrah: tidak ada transaksi bulan ini.</p>')
            ->assertSeeHtml('<p class="laporan-nihil">Zakat Mal: tidak ada transaksi bulan ini.</p>')
            ->assertDontSee('Ringkasan keuangan Zakat Fitrah')
            ->assertDontSee('Ringkasan keuangan Zakat Mal')
            ->assertDontSeeHtml('id="laporan-dana-'.$zakatFitrah->id.'"')
            ->assertDontSeeHtml('id="laporan-dana-'.$zakatMal->id.'"');

        $this->actingAs($staf)
            ->get(route('keuangan.cetak', ['tahun' => 2026, 'bulan' => 11]))
            ->assertOk()
            ->assertSee('Ringkasan keuangan Operasional bulan November 2026')
            ->assertSee('Ringkasan keuangan Pembangunan bulan November 2026')
            ->assertDontSee('Operasional: tidak ada transaksi bulan ini.')
            ->assertDontSee('Pembangunan: tidak ada transaksi bulan ini.')
            ->assertSee('<p class="laporan-nihil">Zakat Fitrah: tidak ada transaksi bulan ini.</p>', false)
            ->assertSee('<p class="laporan-nihil">Zakat Mal: tidak ada transaksi bulan ini.</p>', false)
            ->assertDontSee('Ringkasan keuangan Zakat Fitrah')
            ->assertDontSee('Ringkasan keuangan Zakat Mal')
            ->assertDontSee('id="laporan-dana-'.$zakatFitrah->id.'"', false)
            ->assertDontSee('id="laporan-dana-'.$zakatMal->id.'"', false);
    }

    public function test_tutup_buku_lewat_halaman(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create(['name' => 'Bendahara Amanah']);
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $keuangan->catat([
            'tanggal' => '2026-09-10',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 300000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 400000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);

        $this->actingAs($bendahara)
            ->get(TutupBukuPage::getUrl())
            ->assertOk()
            ->assertSee('September 2026');

        Livewire::actingAs($bendahara)
            ->test(TutupBukuPage::class)
            ->assertActionVisible('tutupBuku')
            ->assertSee('Tutup Buku September 2026')
            ->mountAction('tutupBuku')
            ->assertMountedActionModalSee('Sesudah ditutup, Transaksi September 2026 tidak bisa dibatalkan atau dikoreksi lagi. Kesalahan dicatat sebagai Transaksi Penyesuaian.')
            ->callMountedAction()
            ->assertNotified()
            ->assertSee('Bendahara Amanah')
            ->assertSee('Oktober 2026')
            ->assertSee('Tutup Buku Oktober 2026')
            ->callAction('tutupBuku')
            ->assertNotified()
            ->assertSee('Belum ada bulan yang bisa ditutup.')
            ->assertActionHidden('tutupBuku');

        $this->assertDatabaseHas('tutup_buku', [
            'tahun' => 2026,
            'bulan' => 9,
            'ditutup_oleh' => $bendahara->id,
        ]);
        $this->assertDatabaseHas('tutup_buku', [
            'tahun' => 2026,
            'bulan' => 10,
            'ditutup_oleh' => $bendahara->id,
        ]);
        $this->assertSame(2, TutupBuku::query()->count());
    }

    public function test_tutup_buku_memakai_periode_di_modal(): void
    {
        $bendaharaA = User::factory()->withRoles(Role::Bendahara)->create(['name' => 'Bendahara Pertama']);
        $bendaharaB = User::factory()->withRoles(Role::Bendahara)->create(['name' => 'Bendahara Kedua']);
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $infaqJumat = $this->kategori('Infaq Kotak Jumat');

        $keuangan = app(Keuangan::class);
        $keuangan->catat([
            'tanggal' => '2026-09-10',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 300000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendaharaA);
        $keuangan->catat([
            'tanggal' => '2026-10-15',
            'kategori_id' => $infaqJumat->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 400000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendaharaA);

        $halaman = Livewire::actingAs($bendaharaA)
            ->test(TutupBukuPage::class)
            ->assertActionVisible('tutupBuku')
            ->assertSee('Tutup Buku September 2026');

        $keuangan->tutupBuku(2026, 9, $bendaharaB);

        $halaman
            ->mountAction('tutupBuku')
            ->assertMountedActionModalSee('Sesudah ditutup, Transaksi September 2026 tidak bisa dibatalkan atau dikoreksi lagi. Kesalahan dicatat sebagai Transaksi Penyesuaian.')
            ->callMountedAction()
            ->assertNotified('Bulan yang bisa ditutup sekarang: Oktober 2026.');

        $this->assertSame(1, TutupBuku::query()->count());
        $this->assertDatabaseHas('tutup_buku', [
            'tahun' => 2026,
            'bulan' => 9,
            'ditutup_oleh' => $bendaharaB->id,
        ]);
        $this->assertDatabaseMissing('tutup_buku', [
            'tahun' => 2026,
            'bulan' => 10,
        ]);
    }

    public function test_staf_tidak_bisa_membuka_tutup_buku(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $jamaah = User::factory()->create();

        $url = TutupBukuPage::getUrl();

        $this->get($url)->assertRedirect('/masuk');

        foreach ([$staf, $pimpinan, $admin, $jamaah] as $pengguna) {
            $this->actingAs($pengguna)->get($url)->assertForbidden();
        }

        foreach ([$staf, $pimpinan, $admin] as $pengurus) {
            Livewire::actingAs($pengurus)
                ->test(TutupBukuPage::class)
                ->assertForbidden();
        }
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

<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Models\Dana;
use App\Models\Rekening;
use App\Models\User;
use App\Support\Keuangan;
use Carbon\Carbon;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeuanganPublikTest extends TestCase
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

    public function test_belum_ada_tutup_buku(): void
    {
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-10',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $this->dana('operasional')->id,
            'rekening_id' => $this->kasTunai()->id,
            'nominal' => 555000,
            'keterangan' => 'Infaq November',
            'bukti' => null,
        ], $staf);

        $this->get('/finance')
            ->assertOk()
            ->assertSee('Laporan pertama tampil sesudah Bendahara menutup buku bulan pertama.')
            ->assertDontSee('555.000')
            ->assertDontSee('Laporan bulan lain')
            ->assertDontSee('Uang masjid di akhir bulan');

        $this->get('/finance?bulan=2026-11')
            ->assertOk()
            ->assertSee('Laporan pertama tampil sesudah Bendahara menutup buku bulan pertama.')
            ->assertDontSee('555.000')
            ->assertDontSee('Laporan bulan lain')
            ->assertDontSee('Uang masjid di akhir bulan');
    }

    public function test_halaman_keuangan_memuat_kalimat_kunci_tutup_buku(): void
    {
        $this->get('/finance')
            ->assertOk()
            ->assertSee('Laporan tiap bulan sesudah Tutup Buku; angkanya dikunci, koreksi dicatat di bulan berikutnya.');
    }

    public function test_menampilkan_bulan_tertutup_terakhir(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();
        $bsi = Rekening::create(['nama' => 'BSI Operasional Rahasia', 'jenis' => JenisRekening::Bank]);

        $keuangan = app(Keuangan::class);

        $keuangan->saldoAwal($operasional->id, $kasTunai->id, 5000000, '2026-10-01', $bendahara);
        $keuangan->catat([
            'tanggal' => '2026-10-09',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 1200000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        $keuangan->catat([
            'tanggal' => '2026-10-12',
            'kategori_id' => $this->kategori('Honor Marbot', JenisKategori::Pengeluaran)->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 300000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        $keuangan->transfer($operasional->id, $kasTunai->id, $bsi->id, 500000, '2026-10-15', null, $staf);
        $keuangan->pindahDana($operasional->id, $pembangunan->id, $kasTunai->id, 200000, '2026-10-20', 'Talangan renovasi', $bendahara);
        $keuangan->tutupBuku(2026, 10, $bendahara);

        // Bulan November belum Tutup Buku: angkanya tidak boleh bocor ke halaman publik.
        $keuangan->catat([
            'tanggal' => '2026-11-15',
            'kategori_id' => $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran)->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 777777,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);

        $response = $this->get('/finance');

        $response->assertOk()
            ->assertSee('Oktober 2026')
            ->assertSee('Uang masjid di akhir bulan')
            ->assertSee('Rp5.900.000')
            ->assertSee('bertambah Rp900.000')
            ->assertSee('Masuk')
            ->assertSee('Rp1.200.000')
            ->assertSee('Keluar')
            ->assertSee('Rp300.000')
            ->assertSee('Dipakai untuk')
            ->assertSee('Honor Marbot')
            ->assertSee('Uang per dana')
            ->assertSee('Operasional')
            ->assertSee('Rp5.700.000')
            ->assertSee('Pembangunan')
            ->assertSee('Rp200.000')
            ->assertSee('Saldo dari catatan lama Rp5.000.000.')
            ->assertSee('Dipindah ke dana lain Rp200.000.')
            ->assertSee('Pindahan dari dana lain Rp200.000.')
            ->assertSee('Tidak ada transaksi bulan ini.')
            ->assertSee('Lihat rincian')
            ->assertSee('Tutup rincian')
            ->assertSee('Infaq Kotak Jumat')
            ->assertSee('Zakat Fitrah')
            ->assertSee('Zakat Mal')
            ->assertDontSee('777.777')
            ->assertDontSee('777777')
            ->assertDontSee('Kas Tunai')
            ->assertDontSee('BSI Operasional Rahasia')
            ->assertDontSee('bulan=2026-11')
            ->assertDontSee('<table', false)
            ->assertDontSee('emerald')
            ->assertDontSee('neutral-')
            ->assertDontSee('Saldo per Dana')
            ->assertDontSee('Grafik')
            ->assertDontSee('Belum Tutup Buku')
            ->assertDontSee('Ingin ikut bersedekah')
            ->assertDontSee('Pilih tahun');

        $xpath = $this->parseXpath($response->getContent());

        $terbuka = $xpath->query('//details[@open]');
        $this->assertNotFalse($terbuka);
        $this->assertSame(1, $terbuka->length);
        $this->assertStringContainsString('Operasional', $terbuka->item(0)?->textContent ?? '');

        $tertutup = $xpath->query('//details[not(@open)]');
        $this->assertNotFalse($tertutup);
        $this->assertSame(1, $tertutup->length);
        $this->assertStringContainsString('Pembangunan', $tertutup->item(0)?->textContent ?? '');

        $zakatDiDetails = $xpath->query("//details[contains(., 'Zakat Fitrah') or contains(., 'Zakat Mal')]");
        $this->assertNotFalse($zakatDiDetails);
        $this->assertSame(0, $zakatDiDetails->length);
    }

    public function test_tidak_memuat_keterangan_dan_nama_pembuat(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create(['name' => 'Bendahara Rahasia']);
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create(['name' => 'Staf Rahasia']);
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();

        $keuangan = app(Keuangan::class);

        $keuangan->catat([
            'tanggal' => '2026-10-05',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500000,
            'keterangan' => 'Titipan keluarga Pak Budi',
            'bukti' => null,
        ], $staf);
        $keuangan->catat([
            'tanggal' => '2026-10-10',
            'kategori_id' => $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran)->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 150000,
            'keterangan' => 'Bayar ke Pak Ahmad',
            'bukti' => null,
        ], $staf);
        $keuangan->tutupBuku(2026, 10, $bendahara);

        $keuangan->catat([
            'tanggal' => '2026-11-05',
            'kategori_id' => $this->kategori('Honor Marbot', JenisKategori::Pengeluaran)->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 125000,
            'keterangan' => 'Keterangan November Rahasia',
            'bukti' => null,
        ], $staf);

        $this->get('/finance')
            ->assertOk()
            ->assertDontSee('Bayar ke Pak Ahmad')
            ->assertDontSee('Titipan keluarga Pak Budi')
            ->assertDontSee('Keterangan November Rahasia')
            ->assertDontSee('Staf Rahasia')
            ->assertDontSee('Bendahara Rahasia');
    }

    public function test_bulan_belum_ditutup_di_query_kembali_ke_default(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $kasTunai = $this->kasTunai();
        $keuangan = app(Keuangan::class);

        $keuangan->catat([
            'tanggal' => '2026-09-10',
            'kategori_id' => $this->kategori('Infaq Kotak Harian')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 450000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->tutupBuku(2026, 9, $bendahara);

        $keuangan->catat([
            'tanggal' => '2026-10-10',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 650000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->tutupBuku(2026, 10, $bendahara);

        $keuangan->catat([
            'tanggal' => '2026-11-12',
            'kategori_id' => $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran)->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 777777,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);

        // Bulan tertutup lama bisa dipilih via query ?bulan=YYYY-MM.
        $september = $this->get('/finance?bulan=2026-09');
        $september->assertOk()
            ->assertSee('September 2026')
            ->assertSee('Infaq Kotak Harian')
            ->assertSee('Rp450.000')
            ->assertDontSee('Rp1.100.000')
            ->assertDontSee('777.777')
            ->assertDontSee('Bulan sebelumnya');

        $kontenSeptember = $september->getContent();

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="[^"]*bulan=2026-10")(?=[^>]*wire:navigate)(?=[^>]*aria-label="Bulan berikutnya: Oktober 2026")[^>]*>/',
            $kontenSeptember,
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="[^"]*bulan=2026-09")(?=[^>]*wire:navigate)[^>]*>/',
            $kontenSeptember,
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="[^"]*bulan=2026-10")(?=[^>]*wire:navigate)[^>]*>/',
            $kontenSeptember,
        );

        $xpathSeptember = $this->parseXpath($kontenSeptember);
        $this->assertSame(
            1,
            $xpathSeptember->query("//nav[@aria-label='Bulan tahun 2026']//a[contains(@href, 'bulan=2026-09') and @aria-current='page']")->length,
        );

        foreach (['2026-11', 'bukan-bulan', '2026-13', '2026-00'] as $invalid) {
            $this->get('/finance?bulan='.urlencode($invalid))
                ->assertOk()
                ->assertSee('Oktober 2026')
                ->assertSee('Infaq Kotak Jumat')
                ->assertSee('Rp650.000')
                ->assertDontSee('777.777');
        }

        $this->get('/finance?bulan[]=2026-10')
            ->assertOk()
            ->assertSee('Oktober 2026')
            ->assertDontSee('777.777');
    }

    public function test_urutan_terbesar_dulu(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $staf = User::factory()->withRoles(Role::StafKeuangan)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();
        $keuangan = app(Keuangan::class);

        $keuangan->saldoAwal($operasional->id, $kasTunai->id, 2_000_000, '2026-10-01', $bendahara);
        $keuangan->saldoAwal($pembangunan->id, $kasTunai->id, 1_000_000, '2026-10-01', $bendahara);

        $keuangan->catat([
            'tanggal' => '2026-10-05',
            'kategori_id' => $this->kategori('Infaq Kotak Harian')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 100_000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        $keuangan->catat([
            'tanggal' => '2026-10-06',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 700_000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        $keuangan->catat([
            'tanggal' => '2026-10-07',
            'kategori_id' => $this->kategori('Listrik dan Air', JenisKategori::Pengeluaran)->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 400_000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        $keuangan->catat([
            'tanggal' => '2026-10-08',
            'kategori_id' => $this->kategori('Honor Marbot', JenisKategori::Pengeluaran)->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 900_000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        $keuangan->catat([
            'tanggal' => '2026-10-09',
            'kategori_id' => $this->kategori('Material Bangunan', JenisKategori::Pengeluaran)->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 650_000,
            'keterangan' => null,
            'bukti' => null,
        ], $staf);
        $keuangan->tutupBuku(2026, 10, $bendahara);

        $this->get('/finance')
            ->assertOk()
            ->assertSee('berkurang Rp1.150.000')
            ->assertSeeInOrder([
                'Dipakai untuk',
                'Honor Marbot',
                'Material Bangunan',
                'Listrik dan Air',
                'Uang per dana',
            ])
            ->assertSeeInOrder([
                'Uang per dana',
                'Operasional',
                'Infaq Kotak Jumat',
                'Infaq Kotak Harian',
                'Honor Marbot',
                'Listrik dan Air',
            ]);
    }

    public function test_pilihan_tahun_bila_lebih_dari_satu_tahun(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();
        $keuangan = app(Keuangan::class);

        $keuangan->catat([
            'tanggal' => '2025-11-10',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 250_000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->tutupBuku(2025, 11, $bendahara);

        $keuangan->catat([
            'tanggal' => '2025-12-10',
            'kategori_id' => $this->kategori('Infaq Kotak Jumat')->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 300_000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->tutupBuku(2025, 12, $bendahara);

        $keuangan->catat([
            'tanggal' => '2026-01-10',
            'kategori_id' => $this->kategori('Infaq Pembangunan')->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 500_000,
            'keterangan' => null,
            'bukti' => null,
        ], $bendahara);
        $keuangan->tutupBuku(2026, 1, $bendahara);

        $januari = $this->get('/finance');
        $januari->assertOk()
            ->assertSee('Januari 2026')
            ->assertSee('Tahun')
            ->assertSee('Bulan di tahun 2026');

        $kontenJanuari = $januari->getContent();
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="[^"]*bulan=2025-12")(?=[^>]*wire:navigate)(?=[^>]*aria-label="Bulan sebelumnya: Desember 2025")[^>]*>/',
            $kontenJanuari,
        );

        $xpathJanuari = $this->parseXpath($kontenJanuari);
        $this->assertSame(
            1,
            $xpathJanuari->query("//nav[@aria-label='Pilih tahun']//a[contains(@href, 'bulan=2026-01') and @aria-current='true' and normalize-space(.)='2026']")->length,
        );
        $this->assertSame(
            1,
            $xpathJanuari->query("//nav[@aria-label='Pilih tahun']//a[contains(@href, 'bulan=2025-12') and not(@aria-current) and normalize-space(.)='2025']")->length,
        );

        // Operasional tidak bergerak di Januari 2026, jadi Pembangunan (Dana bergerak pertama) yang terbuka.
        $terbukaJanuari = $xpathJanuari->query('//details[@open]');
        $this->assertNotFalse($terbukaJanuari);
        $this->assertSame(1, $terbukaJanuari->length);
        $this->assertStringContainsString('Pembangunan', $terbukaJanuari->item(0)?->textContent ?? '');
        $this->assertSame(
            0,
            $xpathJanuari->query("//details[contains(., 'Operasional')]")->length,
        );

        $desember = $this->get('/finance?bulan=2025-12');
        $desember->assertOk()
            ->assertSee('Desember 2025')
            ->assertSee('Bulan di tahun 2025')
            ->assertSeeInOrder(['Bulan di tahun 2025', 'November', 'Desember']);

        $xpathDesember = $this->parseXpath($desember->getContent());
        $this->assertSame(
            1,
            $xpathDesember->query("//nav[@aria-label='Bulan tahun 2025']//a[contains(@href, 'bulan=2025-12') and @aria-current='page' and normalize-space(.)='Desember']")->length,
        );
        $this->assertSame(
            1,
            $xpathDesember->query("//nav[@aria-label='Pilih tahun']//a[contains(@href, 'bulan=2025-12') and @aria-current='true' and normalize-space(.)='2025']")->length,
        );
        $this->assertSame(
            0,
            $xpathDesember->query("//nav[@aria-label='Bulan tahun 2025']//a[normalize-space(.)='Januari']")->length,
        );
    }

    public function test_bulan_tanpa_pemasukan_dan_pengeluaran(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $keuangan = app(Keuangan::class);

        $keuangan->saldoAwal($this->dana('operasional')->id, $this->kasTunai()->id, 2_000_000, '2026-10-01', $bendahara);
        $keuangan->tutupBuku(2026, 10, $bendahara);

        $this->get('/finance')
            ->assertOk()
            ->assertSee('Rp2.000.000')
            ->assertSee('Bulan ini <b>tetap</b>.', false)
            ->assertSee('Tidak ada pengeluaran bulan ini.')
            ->assertSee('Saldo dari catatan lama Rp2.000.000.')
            ->assertDontSee('Bulan sebelumnya')
            ->assertDontSee('Bulan berikutnya')
            ->assertDontSee('bertambah')
            ->assertDontSee('berkurang');
    }

    public function test_navigasi_memuat_link_keuangan(): void
    {
        $beranda = $this->get('/');
        $beranda->assertOk();

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('keuangan'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Keuangan\s*<\/a>/',
            $beranda->getContent(),
        );

        $keuangan = $this->get('/finance');
        $keuangan->assertOk();

        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$keuangan->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);

        $aktif = $xpath->query(
            "//header[contains(concat(' ', normalize-space(@class), ' '), ' kop ')]//*[@aria-current]"
            ." | //nav[contains(concat(' ', normalize-space(@class), ' '), ' bilah ')]//*[@aria-current]"
            ." | //*[@id='lainnya']//*[@aria-current]"
            .' | //footer//*[@aria-current]'
            .' | //a[@aria-current and not(ancestor::main)]',
        );
        $this->assertNotFalse($aktif);
        $this->assertSame(1, $aktif->length);

        foreach ($aktif as $simpul) {
            $this->assertSame('a', $simpul->nodeName);
            $this->assertSame(route('keuangan'), $simpul->attributes?->getNamedItem('href')?->nodeValue);
            $this->assertSame('page', $simpul->attributes?->getNamedItem('aria-current')?->nodeValue);
        }

        $this->assertSame(
            1,
            $xpath->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' menu-atas ')]//a[@href='".route('keuangan')."' and @aria-current='page']")->length,
        );
        $this->assertSame(
            0,
            $xpath->query("//*[@id='lainnya']//a[@href='".route('keuangan')."']")->length,
        );
    }

    private function dana(string $kode): Dana
    {
        return Dana::query()->where('kode', $kode)->firstOrFail();
    }

    private function kasTunai(): Rekening
    {
        return Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
    }

    private function parseXpath(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($dom);
    }
}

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
            ->assertSee('Laporan keuangan belum tersedia.')
            ->assertDontSee('555.000');

        $this->get('/finance?bulan=2026-11')
            ->assertOk()
            ->assertSee('Laporan keuangan belum tersedia.')
            ->assertDontSee('555.000');
    }

    public function test_halaman_keuangan_memuat_kalimat_kunci_tutup_buku(): void
    {
        $this->get('/finance')
            ->assertOk()
            ->assertSee(
                'Ringkasan keuangan '.config('masjid.nama').' berdasarkan bulan yang sudah Tutup Buku. Angka bulan yang sudah Tutup Buku dikunci dan tidak berubah lagi; koreksi dicatat di bulan berikutnya.'
            );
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
            ->assertSee('Operasional')
            ->assertSee('Rp5.700.000')
            ->assertSee('Pembangunan')
            ->assertSee('Rp200.000')
            ->assertSee('Infaq Kotak Jumat')
            ->assertSee('Rp1.200.000')
            ->assertSee('Honor Marbot')
            ->assertSee('Rp300.000')
            ->assertDontSee('777.777')
            ->assertDontSee('777777')
            ->assertDontSee('Kas Tunai')
            ->assertDontSee('BSI Operasional Rahasia')
            ->assertDontSee('bulan=2026-11');

        $konten = $response->getContent();
        $this->assertMatchesRegularExpression('/<table\b[^>]*>.*?<caption\b/s', $konten);
        $this->assertMatchesRegularExpression('/<th\b[^>]*scope="(col|row)"/s', $konten);
        $this->assertMatchesRegularExpression('/style="[^"]*(width|height):\s*100(\.0+)?%[^"]*"/', $konten);
        $this->assertMatchesRegularExpression('/style="[^"]*(width|height):\s*25(\.0+)?%[^"]*"/', $konten);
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
            ->assertSee('Rp1.100.000') // Saldo per Dana akhir bulan terakhir ditutup (Oktober 2026)
            ->assertDontSee('777.777');

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="[^"]*bulan=2026-09")(?=[^>]*wire:navigate)[^>]*>/',
            $september->getContent(),
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="[^"]*bulan=2026-10")(?=[^>]*wire:navigate)[^>]*>/',
            $september->getContent(),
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
}

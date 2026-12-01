<?php

namespace Tests\Feature;

use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Filament\Pages\Dasbor\Sedekah;
use App\Filament\Pages\Dasbor\TransferManual;
use App\Models\Dana;
use App\Models\Kampanye;
use App\Models\KanalDonasi;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\User;
use App\Support\Donasi;
use App\Support\Keuangan;
use Carbon\Carbon;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DonasiPublikTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private Dana $pembangunan;

    private Dana $operasional;

    private Rekening $bsi;

    private Kategori $infaqTransfer;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-24 10:00:00');

        $this->bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $this->pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $this->operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $this->bsi = Rekening::create([
            'nama' => 'BSI Masjid',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001234567',
        ]);
        $this->infaqTransfer = $this->kategori('Infaq Transfer');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_donasi_tanpa_kampanye_dan_kanal(): void
    {
        $response = $this->get(route('donasi'));

        $response->assertOk()
            ->assertSee('<title>Infaq dan Donasi — Masjid Bukit Palma</title>', false)
            ->assertSee('Infaq dan Donasi')
            ->assertSee('Sedekah lewat QRIS')
            ->assertSee('Sedekah Anda tercatat atas nama Anda dan tampil di daftar Donatur.')
            ->assertSee('Sedekah Sekarang')
            ->assertSee('href="'.Sedekah::getUrl().'"', false)
            ->assertSee('Ingin transfer manual? Nomor rekening masjid tersedia di Dasbor sesudah Anda masuk.')
            ->assertSee('Transfer Manual')
            ->assertSee('href="'.TransferManual::getUrl().'"', false)
            ->assertDontSee('Kanal donasi belum tersedia.')
            ->assertDontSee('Sudah transfer?')
            ->assertDontSee('Konfirmasi Donasi')
            ->assertDontSee('Salin nomor')
            ->assertDontSee('Target tercapai, alhamdulillah.')
            ->assertDontSee('Angka diperbarui setiap ada donasi tercatat, sebelum Tutup Buku.');
    }

    public function test_menampilkan_kampanye_dan_target_tercapai(): void
    {
        Storage::fake('local');

        $gambarKampanye = UploadedFile::fake()->image('atap-menara.jpg')->store('kampanye', 'local');

        $kampanyeTercapai = Kampanye::create([
            'judul' => 'Atap dan Menara',
            'keterangan' => 'Pembangunan atap dan menara masjid.',
            'dana_id' => $this->pembangunan->id,
            'target' => 450_000_000,
            'terkumpul_awal' => 440_000_000,
            'mulai' => '2026-11-01',
            'selesai' => null,
            'gambar' => $gambarKampanye,
            'urutan' => 1,
            'aktif' => true,
        ]);

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-15',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 15_000_000,
        ], $this->bendahara);

        Kampanye::create([
            'judul' => 'Renovasi Tempat Wudhu',
            'keterangan' => 'Perbaikan keran dan lantai wudhu.',
            'dana_id' => $this->operasional->id,
            'target' => 100_000_000,
            'terkumpul_awal' => 25_000_000,
            'mulai' => '2026-11-01',
            'selesai' => '2026-12-31',
            'gambar' => null,
            'urutan' => 2,
            'aktif' => true,
        ]);

        Kampanye::create([
            'judul' => 'Kampanye Tidak Aktif',
            'dana_id' => $this->pembangunan->id,
            'target' => 50_000_000,
            'mulai' => '2026-11-01',
            'aktif' => false,
        ]);

        $response = $this->get(route('donasi'));

        $response->assertOk()
            ->assertSeeInOrder(['Atap dan Menara', 'Renovasi Tempat Wudhu'])
            ->assertSee('Pembangunan atap dan menara masjid.')
            ->assertSee(route('donasi.kampanye.gambar', $kampanyeTercapai), false)
            ->assertSee('alt="Atap dan Menara"', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('role="progressbar"', false)
            ->assertSee('aria-valuenow="100"', false)
            ->assertSee('aria-valuetext="Rp455.000.000 terkumpul dari target Rp450.000.000"', false)
            ->assertSee('Rp455.000.000 terkumpul dari target Rp450.000.000')
            ->assertSee('Target tercapai, alhamdulillah.')
            ->assertSee('Angka diperbarui setiap ada donasi tercatat, sebelum Tutup Buku.')
            ->assertSee('aria-valuenow="25"', false)
            ->assertSee('aria-valuetext="Rp25.000.000 terkumpul dari target Rp100.000.000"', false)
            ->assertSee('Rp25.000.000 terkumpul dari target Rp100.000.000')
            ->assertDontSee('Kampanye Tidak Aktif');
    }

    public function test_tidak_memuat_nama_donatur_dan_catatan(): void
    {
        Storage::fake('local');

        $donatur = User::factory()->create(['name' => 'Pak Rahasia']);
        $kanal = $this->buatKanal();

        Kampanye::create([
            'judul' => 'Atap dan Menara',
            'dana_id' => $this->pembangunan->id,
            'target' => 450_000_000,
            'mulai' => '2026-11-01',
            'aktif' => true,
        ]);

        $konfirmasi = app(Donasi::class)->kirim([
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 500_000,
            'tanggal_transfer' => '2026-11-23',
            'bukti' => 'bukti-donasi/rahasia1.jpg',
            'catatan' => 'Untuk almarhum X',
        ], $donatur);

        app(Donasi::class)->terima($konfirmasi, [
            'tanggal' => '2026-11-23',
            'nominal' => 500_000,
            'kategori_id' => $this->infaqTransfer->id,
        ], $this->bendahara);

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 250_000,
            'keterangan' => 'Mutasi Bu Y',
        ], $this->bendahara);

        $response = $this->get(route('donasi'));

        $response->assertOk()
            ->assertSee('Rp750.000 terkumpul dari target Rp450.000.000')
            ->assertDontSee('Pak Rahasia')
            ->assertDontSee('Untuk almarhum X')
            ->assertDontSee('Mutasi Bu Y')
            ->assertDontSee('Konfirmasi Donasi #');
    }

    public function test_kop_memuat_tautan_donasi(): void
    {
        $beranda = $this->get(route('beranda'));
        $beranda->assertOk();
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('donasi'), '/').'")(?=[^>]*wire:navigate)[^>]*>(?:(?!<\/a>).)*?\bDonasi\b(?:(?!<\/a>).)*?<\/a>/s',
            $beranda->getContent(),
        );

        $halamanDonasi = $this->get(route('donasi'));
        $halamanDonasi->assertOk();

        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$halamanDonasi->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);

        $aktif = $xpath->query(
            "//header[contains(concat(' ', normalize-space(@class), ' '), ' kop ')]//*[@aria-current]"
            ." | //nav[contains(concat(' ', normalize-space(@class), ' '), ' bilah ')]//*[@aria-current]"
            ." | //*[@id='lainnya']//*[@aria-current]"
            .' | //footer//*[@aria-current]'
            .' | //a[@aria-current and not(ancestor::main)]',
        );
        $this->assertNotFalse($aktif);
        $this->assertSame(2, $aktif->length);

        foreach ($aktif as $simpul) {
            $this->assertSame('a', $simpul->nodeName);
            $this->assertSame(route('donasi'), $simpul->attributes?->getNamedItem('href')?->nodeValue);
            $this->assertSame('page', $simpul->attributes?->getNamedItem('aria-current')?->nodeValue);
        }

        $this->assertSame(
            1,
            $xpath->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' menu-atas ')]//a[@href='".route('donasi')."' and @aria-current='page']")->length,
        );
        $this->assertSame(
            1,
            $xpath->query("//nav[contains(concat(' ', normalize-space(@class), ' '), ' bilah ')]//a[@href='".route('donasi')."' and @aria-current='page']")->length,
        );
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function buatKanal(array $atribut = []): KanalDonasi
    {
        return KanalDonasi::create(array_merge([
            'nama' => 'Infaq Pembangunan',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'urutan' => 1,
            'aktif' => true,
        ], $atribut));
    }
}

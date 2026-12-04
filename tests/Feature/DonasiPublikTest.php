<?php

namespace Tests\Feature;

use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Enums\StatusKonfirmasi;
use App\Enums\StatusSedekahQris;
use App\Filament\Pages\Dasbor\Sedekah;
use App\Filament\Pages\Dasbor\TransferManual;
use App\Models\Dana;
use App\Models\Kampanye;
use App\Models\KanalDonasi;
use App\Models\Kategori;
use App\Models\KonfirmasiDonasi;
use App\Models\Rekening;
use App\Models\SedekahQris;
use App\Models\User;
use App\Support\Donasi;
use App\Support\Keuangan;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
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
            ->assertSee('Infaq untuk masjid')
            ->assertSee('Tujuan sedekah Anda pilih di langkah berikutnya.')
            ->assertSee('Sedekah sekarang')
            ->assertSee('href="'.Sedekah::getUrl().'"', false)
            ->assertSee('Laporan terbuka')
            ->assertSee('Laporan keuangan')
            ->assertSee('href="'.route('keuangan').'"', false)
            ->assertSee('Daftar donatur')
            ->assertSee('href="'.route('donatur').'"', false)
            ->assertSee('Masuk dengan akun Google dulu.')
            ->assertDontSee('QRIS')
            ->assertDontSee('QRIS', false)
            ->assertDontSee('Virtual Account')
            ->assertDontSee('Virtual Account', false)
            ->assertDontSee('Transfer Manual')
            ->assertDontSee('Transfer Manual', false)
            ->assertDontSee(TransferManual::getUrl(), false)
            ->assertDontSee('rekening')
            ->assertDontSee('rekening', false)
            ->assertDontSee('Tutup Buku')
            ->assertDontSee('Tutup Buku', false)
            ->assertDontSee('Kampanye lain')
            ->assertDontSee('Kampanye lain', false)
            ->assertDontSee('Terkumpul')
            ->assertDontSee('Terkumpul', false)
            ->assertDontSee('M2 12V8a6 6 0 0 1 12 0v4', false)
            ->assertDontSee('Kanal donasi belum tersedia.')
            ->assertDontSee('Sudah transfer?')
            ->assertDontSee('Konfirmasi Donasi')
            ->assertDontSee('Salin nomor')
            ->assertDontSee('Target tercapai, alhamdulillah.')
            ->assertDontSee('Angka diperbarui setiap ada sedekah tercatat.')
            ->assertDontSee('Angka diperbarui setiap ada donasi tercatat, sebelum Tutup Buku.');

        $html = $response->getContent();

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(Sedekah::getUrl(), '/').'")(?![^>]*wire:navigate)[^>]*>\s*Sedekah sekarang\s*<\/a>/',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('keuangan'), '/').'")(?=[^>]*wire:navigate)[^>]*>.*?Laporan keuangan.*?<\/a>/s',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('donatur'), '/').'")(?=[^>]*wire:navigate)[^>]*>.*?Daftar donatur.*?<\/a>/s',
            $html,
        );
    }

    public function test_pengguna_masuk_tidak_melihat_catatan_masuk(): void
    {
        $jamaah = User::factory()->create();

        $tanpaKampanye = $this->actingAs($jamaah)->get(route('donasi'));

        $tanpaKampanye->assertOk()
            ->assertSee('Sedekah sekarang')
            ->assertSee('href="'.Sedekah::getUrl().'"', false)
            ->assertDontSee('Masuk dengan akun Google dulu.')
            ->assertDontSee('QRIS', false)
            ->assertDontSee('Virtual Account', false)
            ->assertDontSee('Transfer Manual', false)
            ->assertDontSee('rekening', false)
            ->assertDontSee('Tutup Buku', false);

        Kampanye::create([
            'judul' => 'Atap dan Menara',
            'dana_id' => $this->pembangunan->id,
            'target' => 450_000_000,
            'mulai' => '2026-11-01',
            'aktif' => true,
        ]);

        $denganKampanye = $this->actingAs($jamaah)->get(route('donasi'));

        $denganKampanye->assertOk()
            ->assertSee('Sedekah sekarang')
            ->assertSee('href="'.Sedekah::getUrl().'"', false)
            ->assertDontSee('Masuk dengan akun Google dulu.')
            ->assertDontSee('QRIS', false)
            ->assertDontSee('Virtual Account', false)
            ->assertDontSee('Transfer Manual', false)
            ->assertDontSee('rekening', false)
            ->assertDontSee('Tutup Buku', false);
    }

    public function test_menampilkan_kampanye_dan_target_tercapai(): void
    {
        Storage::fake('local');

        $gambarUtama = UploadedFile::fake()->image('atap-menara.jpg')->store('kampanye', 'local');
        $gambarKedua = UploadedFile::fake()->image('wudhu.jpg')->store('kampanye', 'local');
        $danaSumur = Dana::create(['nama' => 'Sumur Bor']);

        $kampanyeUtama = Kampanye::create([
            'judul' => 'Atap dan Menara',
            'keterangan' => "Pembangunan atap dan menara masjid.\nPenggunaan dana dilaporkan tiap bulan.",
            'dana_id' => $this->pembangunan->id,
            'target' => 450_000_000,
            'terkumpul_awal' => 144_250_000,
            'mulai' => '2026-11-01',
            'selesai' => '2027-12-31',
            'gambar' => $gambarUtama,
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

        $jamaah1 = User::factory()->create();
        $jamaah2 = User::factory()->create();
        $jamaah3 = User::factory()->create();
        $jamaah4 = User::factory()->create();

        $kanalPembangunan = $this->buatKanal();
        $this->buatQrisLunas($jamaah1, $this->pembangunan, '2026-11-10 09:00:00');
        KonfirmasiDonasi::create([
            'user_id' => $jamaah1->id,
            'kanal_donasi_id' => $kanalPembangunan->id,
            'nominal' => 250_000,
            'tanggal_transfer' => '2026-11-12',
            'bukti' => 'bukti-donasi/uji1.jpg',
            'status' => StatusKonfirmasi::Diterima,
        ]);
        $this->buatQrisLunas($jamaah2, $this->pembangunan, '2026-11-18 11:00:00');

        $kampanyeKedua = Kampanye::create([
            'judul' => 'Renovasi Tempat Wudhu',
            'keterangan' => 'Perbaikan keran dan lantai wudhu.',
            'dana_id' => $this->operasional->id,
            'target' => 100_000_000,
            'terkumpul_awal' => 25_000_000,
            'mulai' => '2026-11-01',
            'selesai' => '2026-12-31',
            'gambar' => $gambarKedua,
            'urutan' => 2,
            'aktif' => true,
        ]);
        $this->buatQrisLunas($jamaah3, $this->operasional, '2026-11-19 10:00:00');

        Kampanye::create([
            'judul' => 'Sumur Bor dan Tandon Air',
            'keterangan' => 'Pengadaan sumber air bersih masjid.',
            'dana_id' => $danaSumur->id,
            'target' => 30_000_000,
            'terkumpul_awal' => 30_000_000,
            'mulai' => '2026-11-01',
            'selesai' => null,
            'gambar' => null,
            'urutan' => 3,
            'aktif' => true,
        ]);
        $this->buatQrisLunas($jamaah4, $danaSumur, '2026-11-20 08:00:00');

        Kampanye::create([
            'judul' => 'Kampanye Tidak Aktif',
            'dana_id' => $this->pembangunan->id,
            'target' => 50_000_000,
            'mulai' => '2026-11-01',
            'aktif' => false,
        ]);

        $response = $this->get(route('donasi'));

        $response->assertOk()
            ->assertSeeInOrder(['Atap dan Menara', 'Kampanye lain', 'Renovasi Tempat Wudhu', 'Sumur Bor dan Tandon Air'])
            ->assertSee('Pembangunan atap dan menara masjid.')
            ->assertSee('Penggunaan dana dilaporkan tiap bulan.')
            ->assertSee('Terkumpul')
            ->assertSee('Rp159.250.000')
            ->assertSee('Target')
            ->assertSee('Rp450.000.000')
            ->assertSee('Jamaah')
            ->assertSee('role="progressbar"', false)
            ->assertSee('aria-valuenow="35"', false)
            ->assertSee('aria-valuetext="Rp159.250.000 dari Rp450.000.000"', false)
            ->assertSee('aria-label="Progres Atap dan Menara"', false)
            ->assertSee('Sampai 31 Desember 2027')
            ->assertSee('Angka diperbarui setiap ada sedekah tercatat.')
            ->assertDontSee('Target tercapai, alhamdulillah.')
            ->assertSee('aria-valuenow="25"', false)
            ->assertSee('aria-valuetext="Rp25.000.000 dari Rp100.000.000"', false)
            ->assertSee('Rp25.000.000')
            ->assertSee('dari Rp100.000.000')
            ->assertSee('1 jamaah')
            ->assertSee('aria-valuenow="100"', false)
            ->assertSee('aria-valuetext="Rp30.000.000 dari Rp30.000.000 · Target tercapai"', false)
            ->assertSee('Rp30.000.000')
            ->assertSee('dari Rp30.000.000')
            ->assertSee('Target tercapai')
            ->assertDontSee('Kampanye Tidak Aktif')
            ->assertDontSee('QRIS', false)
            ->assertDontSee('Virtual Account', false)
            ->assertDontSee('Transfer Manual', false)
            ->assertDontSee('rekening', false)
            ->assertDontSee('Tutup Buku', false)
            ->assertDontSee('M2 12V8a6 6 0 0 1 12 0v4', false);

        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);

        $judulUtama = $xpath->query("//article[contains(concat(' ', normalize-space(@class), ' '), ' donasi-cerita ')]//h2");
        $this->assertNotFalse($judulUtama);
        $this->assertSame(1, $judulUtama->length);
        $this->assertSame('Atap dan Menara', trim((string) $judulUtama->item(0)?->textContent));

        $imgUtama = $xpath->query("//article[contains(concat(' ', normalize-space(@class), ' '), ' donasi-cerita ')]//img");
        $this->assertNotFalse($imgUtama);
        $this->assertSame(1, $imgUtama->length);
        $this->assertSame(route('donasi.kampanye.gambar', $kampanyeUtama), $imgUtama->item(0)?->attributes?->getNamedItem('src')?->nodeValue);
        $this->assertSame('Atap dan Menara', $imgUtama->item(0)?->attributes?->getNamedItem('alt')?->nodeValue);
        $this->assertNull($imgUtama->item(0)?->attributes?->getNamedItem('loading'));

        $ddJamaah = $xpath->query("//section[contains(concat(' ', normalize-space(@class), ' '), ' donasi-pita ')]//dl//dt[normalize-space(.)='Jamaah']/following-sibling::dd[1]");
        $this->assertNotFalse($ddJamaah);
        $this->assertSame(1, $ddJamaah->length);
        $this->assertSame('2', trim((string) $ddJamaah->item(0)?->textContent));

        $progresDiDalamDl = $xpath->query("//section[contains(concat(' ', normalize-space(@class), ' '), ' donasi-pita ')]//dl//*[@role='progressbar']");
        $this->assertNotFalse($progresDiDalamDl);
        $this->assertSame(0, $progresDiDalamDl->length);

        $imgLain = $xpath->query("//section[contains(concat(' ', normalize-space(@class), ' '), ' donasi-lain ')]//img");
        $this->assertNotFalse($imgLain);
        $this->assertSame(1, $imgLain->length);
        $this->assertSame(route('donasi.kampanye.gambar', $kampanyeKedua), $imgLain->item(0)?->attributes?->getNamedItem('src')?->nodeValue);
        $this->assertSame('', $imgLain->item(0)?->attributes?->getNamedItem('alt')?->nodeValue);
        $this->assertSame('lazy', $imgLain->item(0)?->attributes?->getNamedItem('loading')?->nodeValue);

        $kampanyeUtama->update([
            'terkumpul_awal' => 440_000_000,
            'selesai' => null,
        ]);

        $tercapaiResponse = $this->get(route('donasi'));

        $tercapaiResponse->assertOk()
            ->assertSee('Rp455.000.000')
            ->assertSee('aria-valuenow="100"', false)
            ->assertSee('aria-valuetext="Rp455.000.000 dari Rp450.000.000 · Target tercapai"', false)
            ->assertSee('Target tercapai, alhamdulillah.')
            ->assertDontSee('Sampai ');
    }

    public function test_satu_kampanye_tanpa_bagian_kampanye_lain(): void
    {
        Kampanye::create([
            'judul' => 'Atap dan Menara',
            'keterangan' => 'Pembangunan atap dan menara masjid.',
            'dana_id' => $this->pembangunan->id,
            'target' => 450_000_000,
            'terkumpul_awal' => 100_000_000,
            'mulai' => '2026-11-01',
            'selesai' => null,
            'gambar' => null,
            'urutan' => 1,
            'aktif' => true,
        ]);

        $response = $this->get(route('donasi'));

        $response->assertOk()
            ->assertSee('Atap dan Menara')
            ->assertSee('Terkumpul')
            ->assertSee('Rp100.000.000')
            ->assertDontSee('Kampanye lain')
            ->assertDontSee('Sampai ');

        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);

        $imgUtama = $xpath->query("//article[contains(concat(' ', normalize-space(@class), ' '), ' donasi-cerita ')]//img");
        $this->assertNotFalse($imgUtama);
        $this->assertSame(0, $imgUtama->length);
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
            ->assertSee('Rp750.000')
            ->assertSee('Rp450.000.000')
            ->assertSee('aria-valuetext="Rp750.000 dari Rp450.000.000"', false)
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

    private function buatQrisLunas(User $user, Dana $dana, string $lunasAt): SedekahQris
    {
        static $urutan = 0;
        $urutan++;

        $waktu = CarbonImmutable::parse($lunasAt, 'Asia/Jakarta');

        return SedekahQris::create([
            'referensi' => sprintf('SQ-01DP%06d', $urutan),
            'user_id' => $user->id,
            'dana_id' => $dana->id,
            'nominal' => 50_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Lunas,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => $waktu->addMinutes(15),
            'lunas_at' => $waktu,
            'sumber_lunas' => 'simulasi',
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\StatusSedekahQris;
use App\Exceptions\QrisException;
use App\Filament\Pages\Dasbor\Sedekah;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\SedekahQris;
use App\Models\Setting;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Qris\GerbangQris;
use App\Support\Qris\PayloadQris;
use App\Support\Qris\QrisStatisMasjid;
use App\Support\Qris\SedekahQrisLayanan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class QrisStatisMasjidTest extends TestCase
{
    use RefreshDatabase;

    private User $jamaah;

    private Dana $operasional;

    private Rekening $rekening;

    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-26 10:00:00');

        $this->jamaah = User::factory()->create();
        $this->operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();

        $this->rekening = Rekening::create([
            'nama' => 'BSI QRIS Uji',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001112223',
            'aktif' => true,
        ]);

        $this->kategori = $this->kategori('Pemasukan Umum', JenisKategori::Pemasukan);

        Setting::put('qris.rekening_id', $this->rekening->id);
        Setting::put('qris.kategori_id', $this->kategori->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_membuat_qr_dari_setelan(): void
    {
        $statis = $this->qrisStatisContoh();

        Setting::put('qris.statis', $statis);
        config(['qris.gerbang' => 'statis']);

        $gerbang = app(GerbangQris::class);
        $this->assertInstanceOf(QrisStatisMasjid::class, $gerbang);

        $sedekah = new SedekahQris([
            'nominal' => 50_000,
            'referensi' => 'SQ-01STATIS',
        ]);

        $this->assertSame(
            PayloadQris::dariStatis($statis, 50_000),
            $gerbang->buatQr($sedekah),
        );

        Setting::put('qris.statis', null);

        try {
            $gerbang->buatQr($sedekah);
            $this->fail('Seharusnya menolak saat setelan qris.statis kosong.');
        } catch (QrisException $e) {
            $this->assertSame('QRIS belum disiapkan pengurus.', $e->getMessage());
        }

        Setting::put('qris.statis', 'teks-rusak');

        try {
            $gerbang->buatQr($sedekah);
            $this->fail('Seharusnya menolak saat setelan qris.statis tidak valid.');
        } catch (QrisException $e) {
            $this->assertSame('QRIS belum disiapkan pengurus.', $e->getMessage());
        }
    }

    public function test_layanan_belum_siap_tanpa_teks_statis(): void
    {
        config(['qris.gerbang' => 'statis']);
        $layanan = app(SedekahQrisLayanan::class);

        $this->assertFalse($layanan->siap());

        try {
            $layanan->buat($this->jamaah, $this->operasional->id, 25_000, false);
            $this->fail('Seharusnya menolak buat() saat qris.statis belum diisi.');
        } catch (QrisException $e) {
            $this->assertSame('QRIS belum disiapkan pengurus.', $e->getMessage());
        }

        Setting::put('qris.statis', PayloadQris::dariStatis($this->qrisStatisContoh(), 10_000));
        $this->assertFalse($layanan->siap());

        $statis = $this->qrisStatisContoh();
        Setting::put('qris.statis', $statis);
        $this->assertTrue($layanan->siap());

        $sedekah = $layanan->buat($this->jamaah, $this->operasional->id, 25_000, false);
        $this->assertSame(PayloadQris::dariStatis($statis, 25_000), $sedekah->qr_content);
    }

    public function test_simulasi_boleh_di_gerbang_statis(): void
    {
        $statis = $this->qrisStatisContoh();
        Setting::put('qris.statis', $statis);
        config(['qris.simulasi' => false, 'qris.gerbang' => 'statis']);

        $layanan = app(SedekahQrisLayanan::class);
        $sedekah = $layanan->buat($this->jamaah, $this->operasional->id, 50_000, false);

        $this->actingAs($this->jamaah)
            ->get(Sedekah::getUrl(['ref' => $sedekah->referensi]))
            ->assertOk()
            ->assertDontSee('Simulasikan pembayaran (demo)');

        try {
            $layanan->simulasikan($sedekah, $this->jamaah);
            $this->fail('Simulasi harus ditolak saat qris.simulasi false.');
        } catch (QrisException $e) {
            $this->assertSame('Simulasi tidak tersedia.', $e->getMessage());
        }

        config(['qris.simulasi' => true, 'qris.gerbang' => 'statis']);

        $this->actingAs($this->jamaah)
            ->get(Sedekah::getUrl(['ref' => $sedekah->referensi]))
            ->assertOk()
            ->assertSee('Simulasikan pembayaran (demo)')
            ->assertSee('Hanya di situs uji: menandai QR ini sudah dibayar tanpa uang sungguhan.');

        Livewire::actingAs($this->jamaah)
            ->test(Sedekah::class, ['ref' => $sedekah->referensi])
            ->call('simulasikan')
            ->assertHasNoErrors()
            ->assertSee('Jazakallah khair, sedekah Anda sudah tercatat.');

        $sedekahSegar = $sedekah->fresh();
        $this->assertSame(StatusSedekahQris::Lunas, $sedekahSegar->status);
        $this->assertSame('simulasi', $sedekahSegar->sumber_lunas);
        $this->assertSame(1, Transaksi::query()->count());
    }

    private function qrisStatisContoh(): string
    {
        return PayloadQris::susun([
            '00' => '01',
            '01' => '11',
            '26' => PayloadQris::tlv('00', 'ID.CO.BANKBSI.WWW')
                .PayloadQris::tlv('01', '936004510000000001')
                .PayloadQris::tlv('02', '000000000000001')
                .PayloadQris::tlv('03', 'URE'),
            '51' => PayloadQris::tlv('00', 'ID.CO.QRIS.WWW')
                .PayloadQris::tlv('02', 'ID0000000000001')
                .PayloadQris::tlv('03', 'URE'),
            '52' => '8661',
            '53' => '360',
            '58' => 'ID',
            '59' => 'MASJID CONTOH',
            '60' => 'SURABAYA',
            '61' => '60000',
        ]);
    }
}

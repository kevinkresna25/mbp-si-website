<?php

namespace Tests\Feature;

use App\Enums\Arah;
use App\Enums\JalurSumbangan;
use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\JenisTransaksi;
use App\Enums\StatusSedekahQris;
use App\Enums\StatusSumbanganRelawan;
use App\Exceptions\QrisException;
use App\Exceptions\RelawanException;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\Relawan;
use App\Models\SedekahQris;
use App\Models\Setting;
use App\Models\SumbanganRelawan;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Keuangan;
use App\Support\Qris\GerbangQris;
use App\Support\Qris\SedekahQrisLayanan;
use App\Support\Relawan\RelawanLayanan;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Tests\TestCase;

class SedekahQrisLayananTest extends TestCase
{
    use RefreshDatabase;

    private User $jamaah;

    private User $jamaahLain;

    private Dana $operasional;

    private Dana $pembangunan;

    private Dana $zakatFitrah;

    private Dana $zakatMal;

    private Rekening $rekening;

    private Rekening $kasTunai;

    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-26 10:00:00');

        $this->jamaah = User::factory()->create();
        $this->jamaahLain = User::factory()->create();

        $this->operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $this->pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $this->zakatFitrah = Dana::query()->where('kode', 'zakat_fitrah')->firstOrFail();
        $this->zakatMal = Dana::query()->where('kode', 'zakat_mal')->firstOrFail();
        $this->kasTunai = Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();

        $this->rekening = Rekening::create([
            'nama' => 'BSI QRIS Uji',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001112223',
            'aktif' => true,
        ]);

        $this->kategori = $this->kategori('Pemasukan Umum');

        Setting::put('qris.rekening_id', $this->rekening->id);
        Setting::put('qris.kategori_id', $this->kategori->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_buat_menyimpan_qr_dan_kedaluwarsa(): void
    {
        $layanan = app(SedekahQrisLayanan::class);

        $this->assertTrue($layanan->siap());

        $sedekah = $layanan->buat($this->jamaah, $this->operasional->id, 50_000, true);

        $this->assertSame(StatusSedekahQris::Menunggu, $sedekah->status);
        $this->assertStringStartsWith('SQ-', $sedekah->referensi);
        $this->assertGreaterThan(3, strlen($sedekah->referensi));
        $this->assertSame($this->jamaah->id, $sedekah->user_id);
        $this->assertSame($this->operasional->id, $sedekah->dana_id);
        $this->assertSame(50_000, $sedekah->nominal);
        $this->assertTrue($sedekah->sembunyikan_nama);
        $this->assertSame(app(GerbangQris::class)->buatQr($sedekah), $sedekah->qr_content);
        $this->assertTrue($sedekah->kedaluwarsa_at->equalTo(now('Asia/Jakarta')->addMinutes(15)));
        $this->assertFalse($sedekah->kedaluwarsa());
    }

    public function test_buat_menolak(): void
    {
        $layanan = app(SedekahQrisLayanan::class);

        // QRIS belum siap bila setting kosong.
        Setting::query()->delete();
        $this->assertFalse($layanan->siap());

        try {
            $layanan->buat($this->jamaah, $this->operasional->id, 10_000, false);
            $this->fail('Seharusnya menolak saat pengaturan QRIS belum diisi.');
        } catch (QrisException $e) {
            $this->assertSame('QRIS belum disiapkan pengurus.', $e->getMessage());
        }

        // Rekening bukan Bank atau nonaktif -> tidak siap.
        Setting::put('qris.rekening_id', $this->kasTunai->id);
        Setting::put('qris.kategori_id', $this->kategori->id);
        $this->assertFalse($layanan->siap());

        $rekeningNonaktif = Rekening::create([
            'nama' => 'BSI Nonaktif',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7009990001',
            'aktif' => false,
        ]);
        Setting::put('qris.rekening_id', $rekeningNonaktif->id);
        $this->assertFalse($layanan->siap());

        // Kategori Pengeluaran atau nonaktif -> tidak siap.
        Setting::put('qris.rekening_id', $this->rekening->id);
        $kategoriKeluar = $this->kategori('Pengeluaran Umum', JenisKategori::Pengeluaran);
        Setting::put('qris.kategori_id', $kategoriKeluar->id);
        $this->assertFalse($layanan->siap());

        $kategoriNonaktif = Kategori::create([
            'nama' => 'Pemasukan Nonaktif',
            'jenis' => JenisKategori::Pemasukan,
            'aktif' => false,
        ]);
        Setting::put('qris.kategori_id', $kategoriNonaktif->id);
        $this->assertFalse($layanan->siap());

        // Kembalikan pengaturan siap.
        Setting::put('qris.rekening_id', $this->rekening->id);
        Setting::put('qris.kategori_id', $this->kategori->id);
        $this->assertTrue($layanan->siap());

        // Dana zakat atau nonaktif ditolak.
        $danaNonaktif = Dana::create([
            'nama' => 'Dana Nonaktif Uji',
            'aktif' => false,
        ]);

        foreach ([$this->zakatFitrah->id, $this->zakatMal->id, $danaNonaktif->id, 999_999] as $danaId) {
            try {
                $layanan->buat($this->jamaah, $danaId, 10_000, false);
                $this->fail("Dana ID {$danaId} seharusnya ditolak.");
            } catch (QrisException $e) {
                $this->assertSame('Tujuan tidak tersedia.', $e->getMessage());
            }
        }

        // Nominal di bawah minimal.
        try {
            $layanan->buat($this->jamaah, $this->operasional->id, 999, false);
            $this->fail('Nominal 999 seharusnya ditolak.');
        } catch (QrisException $e) {
            $this->assertSame('Nominal minimal Rp1.000.', $e->getMessage());
        }

        // Nominal di atas maksimal.
        try {
            $layanan->buat($this->jamaah, $this->operasional->id, 10_000_001, false);
            $this->fail('Nominal 10.000.001 seharusnya ditolak.');
        } catch (QrisException $e) {
            $this->assertSame(
                'Nominal QRIS paling banyak Rp10.000.000. Untuk nominal lebih besar, silakan transfer ke rekening di bawah.',
                $e->getMessage(),
            );
        }

        // Sudah ada 3 yang menunggu dan belum kedaluwarsa.
        SedekahQris::create([
            'referensi' => 'SQ-01EXPIRED01',
            'user_id' => $this->jamaah->id,
            'dana_id' => $this->operasional->id,
            'nominal' => 5_000,
            'qr_content' => '000201',
            'status' => StatusSedekahQris::Menunggu,
            'kedaluwarsa_at' => now('Asia/Jakarta')->subMinute(),
        ]);

        for ($i = 1; $i <= 3; $i++) {
            $layanan->buat($this->jamaah, $this->operasional->id, 10_000 * $i, false);
        }

        try {
            $layanan->buat($this->jamaah, $this->operasional->id, 50_000, false);
            $this->fail('QRIS ke-4 yang masih menunggu seharusnya ditolak.');
        } catch (QrisException $e) {
            $this->assertSame(
                'Masih ada 3 QRIS yang menunggu pembayaran. Selesaikan atau batalkan dulu.',
                $e->getMessage(),
            );
        }

        // Jamaah lain tidak terpengaruh batas menunggu milik jamaah pertama.
        $sedekahLain = $layanan->buat($this->jamaahLain, $this->operasional->id, 10_000, false);
        $this->assertSame(StatusSedekahQris::Menunggu, $sedekahLain->status);
    }

    public function test_lunasi_mencatat_transaksi(): void
    {
        Carbon::setTestNow('2026-11-27 00:05:00');

        $layanan = app(SedekahQrisLayanan::class);
        $sedekah = $layanan->buat($this->jamaah, $this->operasional->id, 75_000, false);

        Carbon::setTestNow('2026-11-27 00:10:00');
        $transaksi = $layanan->lunasi($sedekah, 'bsi');

        $this->assertSame(JenisTransaksi::Biasa, $transaksi->jenis);
        $this->assertSame(Arah::Masuk, $transaksi->arah);
        $this->assertSame($this->operasional->id, $transaksi->dana_id);
        $this->assertSame($this->rekening->id, $transaksi->rekening_id);
        $this->assertSame($this->kategori->id, $transaksi->kategori_id);
        $this->assertSame(75_000, $transaksi->nominal);
        $this->assertSame('2026-11-27', $transaksi->tanggal->format('Y-m-d'));
        $this->assertSame("Sedekah QRIS {$sedekah->referensi}", $transaksi->keterangan);
        $this->assertSame($this->jamaah->id, $transaksi->dibuat_oleh);

        $sedekahSegar = $sedekah->fresh();
        $this->assertSame(StatusSedekahQris::Lunas, $sedekahSegar->status);
        $this->assertTrue($sedekahSegar->lunas_at->equalTo(now('Asia/Jakarta')));
        $this->assertSame('bsi', $sedekahSegar->sumber_lunas);
        $this->assertSame($transaksi->id, $sedekahSegar->transaksi_id);
        $this->assertSame(75_000, app(Keuangan::class)->saldo($this->operasional->id, $this->rekening->id));
    }

    public function test_lunasi_dua_kali_tidak_dobel(): void
    {
        $layanan = app(SedekahQrisLayanan::class);
        $sedekah = $layanan->buat($this->jamaah, $this->operasional->id, 100_000, false);

        $pertama = $layanan->lunasi($sedekah, 'bsi');
        $kedua = $layanan->lunasi($sedekah->fresh(), 'bsi');

        $this->assertSame($pertama->id, $kedua->id);
        $this->assertSame(1, Transaksi::query()->count());
    }

    public function test_lunasi_menolak_kedaluwarsa_dan_batal(): void
    {
        $layanan = app(SedekahQrisLayanan::class);
        $sedekahKedaluwarsa = $layanan->buat($this->jamaah, $this->operasional->id, 25_000, false);
        $sedekahBatal = $layanan->buat($this->jamaah, $this->operasional->id, 30_000, false);

        $layanan->batalkan($sedekahBatal, $this->jamaah);

        try {
            $layanan->lunasi($sedekahBatal, 'bsi');
            $this->fail('Sedekah yang sudah dibatalkan tidak boleh dilunasi.');
        } catch (QrisException $e) {
            $this->assertSame('QRIS ini sudah dibatalkan.', $e->getMessage());
        }

        Carbon::setTestNow('2026-11-26 10:15:00');

        try {
            $layanan->lunasi($sedekahKedaluwarsa, 'bsi');
            $this->fail('Sedekah yang sudah kedaluwarsa tidak boleh dilunasi.');
        } catch (QrisException $e) {
            $this->assertSame('QRIS ini sudah kedaluwarsa.', $e->getMessage());
        }

        try {
            $layanan->lunasi($sedekahKedaluwarsa, 'lainnya');
            $this->fail('Sumber pelunasan selain simulasi dan bsi seharusnya ditolak.');
        } catch (InvalidArgumentException) {
        }

        $this->assertSame(0, Transaksi::query()->count());
    }

    public function test_batalkan_hanya_pemilik_dan_menunggu(): void
    {
        $layanan = app(SedekahQrisLayanan::class);
        $sedekah = $layanan->buat($this->jamaah, $this->operasional->id, 20_000, false);

        try {
            $layanan->batalkan($sedekah, $this->jamaahLain);
            $this->fail('User lain tidak boleh membatalkan QRIS orang lain.');
        } catch (AuthorizationException) {
        }

        $this->assertSame(StatusSedekahQris::Menunggu, $sedekah->fresh()->status);

        $layanan->batalkan($sedekah, $this->jamaah);
        $this->assertSame(StatusSedekahQris::Dibatalkan, $sedekah->fresh()->status);

        $sedekahLunas = $layanan->buat($this->jamaah, $this->operasional->id, 40_000, false);
        $layanan->lunasi($sedekahLunas, 'bsi');

        try {
            $layanan->batalkan($sedekahLunas->fresh(), $this->jamaah);
            $this->fail('QRIS yang sudah lunas tidak boleh dibatalkan.');
        } catch (QrisException $e) {
            $this->assertSame('QRIS ini sudah lunas.', $e->getMessage());
        }
    }

    public function test_simulasi_hanya_bila_diizinkan(): void
    {
        $layanan = app(SedekahQrisLayanan::class);
        $sedekah = $layanan->buat($this->jamaah, $this->operasional->id, 50_000, false);

        config(['qris.simulasi' => false]);

        try {
            $layanan->simulasikan($sedekah, $this->jamaah);
            $this->fail('Simulasi harus ditolak saat qris.simulasi false.');
        } catch (QrisException $e) {
            $this->assertSame('Simulasi tidak tersedia.', $e->getMessage());
        }

        config(['qris.simulasi' => true, 'qris.gerbang' => 'bsi']);

        try {
            $layanan->simulasikan($sedekah, $this->jamaah);
            $this->fail('Simulasi harus ditolak saat gerbang bukan tiruan.');
        } catch (QrisException $e) {
            $this->assertSame('Simulasi tidak tersedia.', $e->getMessage());
        }

        config(['qris.simulasi' => true, 'qris.gerbang' => 'tiruan']);

        try {
            $layanan->simulasikan($sedekah, $this->jamaahLain);
            $this->fail('User lain tidak boleh menyimulasikan QRIS milik orang lain.');
        } catch (AuthorizationException) {
        }

        $transaksi = $layanan->simulasikan($sedekah, $this->jamaah);

        $sedekahSegar = $sedekah->fresh();
        $this->assertSame(StatusSedekahQris::Lunas, $sedekahSegar->status);
        $this->assertSame('simulasi', $sedekahSegar->sumber_lunas);
        $this->assertSame($transaksi->id, $sedekahSegar->transaksi_id);
        $this->assertSame(1, Transaksi::query()->count());
    }

    public function test_catat_tetap_butuh_izin(): void
    {
        $this->expectException(AuthorizationException::class);

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-26',
            'kategori_id' => $this->kategori->id,
            'dana_id' => $this->operasional->id,
            'rekening_id' => $this->rekening->id,
            'nominal' => 50_000,
        ], $this->jamaah);
    }

    public function test_lunas_berekor_relawan_tercatat_untuk_relawan(): void
    {
        Setting::put('relawan.aktif', true);

        $userRelawan = User::factory()->create(['name' => 'Relawan Tiga Uji']);
        $relawan = Relawan::create([
            'nomor' => 3,
            'user_id' => $userRelawan->id,
            'aktif' => true,
            'diverifikasi_at' => now('Asia/Jakarta'),
        ]);

        $layanan = app(SedekahQrisLayanan::class);
        $sedekah = $layanan->buat($this->jamaah, $this->pembangunan->id, 50_003, false);
        $transaksi = $layanan->lunasi($sedekah, 'bsi');

        $this->assertSame(1, SumbanganRelawan::query()->count());

        $sumbangan = SumbanganRelawan::query()->firstOrFail();
        $this->assertSame($relawan->id, $sumbangan->relawan_id);
        $this->assertSame($transaksi->id, $sumbangan->transaksi_id);
        $this->assertSame(50_003, $sumbangan->nominal);
        $this->assertSame(2_500, $sumbangan->hak);
        $this->assertSame(JalurSumbangan::QrisWeb, $sumbangan->jalur);
        $this->assertSame(StatusSumbanganRelawan::Menunggu, $sumbangan->status);
        $this->assertNull($sumbangan->dicatat_oleh);

        // Pelunasan ulang bersifat idempoten dan tidak menggandakan sumbangan relawan.
        $layanan->lunasi($sedekah->fresh(), 'bsi');
        $this->assertSame(1, SumbanganRelawan::query()->count());
    }

    public function test_lunas_ke_dana_lain_atau_tanpa_relawan_tidak_tercatat(): void
    {
        Setting::put('relawan.aktif', true);

        $userRelawan = User::factory()->create(['name' => 'Relawan Tiga Uji']);
        $relawan = Relawan::create([
            'nomor' => 3,
            'user_id' => $userRelawan->id,
            'aktif' => true,
            'diverifikasi_at' => now('Asia/Jakarta'),
        ]);

        $layanan = app(SedekahQrisLayanan::class);

        // Dana Operasional berekor 003 -> tidak tercatat untuk relawan.
        $operasional = $layanan->buat($this->jamaah, $this->operasional->id, 50_003, false);
        $layanan->lunasi($operasional, 'bsi');

        // Dana Pembangunan berekor 009 tanpa relawan 9 -> tidak tercatat.
        $tanpaRelawan = $layanan->buat($this->jamaah, $this->pembangunan->id, 50_009, false);
        $layanan->lunasi($tanpaRelawan, 'bsi');

        // Dana Pembangunan berekor 000 -> tidak tercatat.
        $ekorNol = $layanan->buat($this->jamaah, $this->pembangunan->id, 50_000, false);
        $layanan->lunasi($ekorNol, 'bsi');

        // Relawan nonaktif -> tidak tercatat.
        $relawan->update(['aktif' => false]);
        $relawanNonaktif = $layanan->buat($this->jamaah, $this->pembangunan->id, 50_003, false);
        $layanan->lunasi($relawanNonaktif, 'bsi');

        // Program nonaktif -> tidak tercatat.
        $relawan->update(['aktif' => true]);
        Setting::put('relawan.aktif', false);
        $programMati = $layanan->buat($this->jamaah, $this->pembangunan->id, 50_003, false);
        $layanan->lunasi($programMati, 'bsi');

        $this->assertSame(0, SumbanganRelawan::query()->count());
        $this->assertSame(5, Transaksi::query()->count());
    }

    public function test_gagal_catat_relawan_tidak_membatalkan_pelunasan(): void
    {
        Setting::put('relawan.aktif', true);

        $userRelawan = User::factory()->create(['name' => 'Relawan Tiga Uji']);
        Relawan::create([
            'nomor' => 3,
            'user_id' => $userRelawan->id,
            'aktif' => true,
            'diverifikasi_at' => now('Asia/Jakarta'),
        ]);

        $this->app->bind(RelawanLayanan::class, fn ($app): RelawanLayanan => new class($app->make(Keuangan::class)) extends RelawanLayanan
        {
            public function catatUntuk(Transaksi $t, Relawan $r, JalurSumbangan $jalur, ?User $oleh): SumbanganRelawan
            {
                Setting::put('uji.savepoint', 'seharusnya_batal');

                throw new RelawanException('Relawan ini sudah nonaktif.');
            }
        });

        $logPeringatan = [];
        Log::listen(function (MessageLogged $event) use (&$logPeringatan): void {
            if ($event->level === 'warning') {
                $logPeringatan[] = $event;
            }
        });

        $layanan = app(SedekahQrisLayanan::class);
        $sedekah = $layanan->buat($this->jamaah, $this->pembangunan->id, 50_003, false);
        $transaksi = $layanan->lunasi($sedekah, 'bsi');

        $this->assertInstanceOf(Transaksi::class, $transaksi);
        $this->assertSame(1, Transaksi::query()->count());

        $sedekahSegar = $sedekah->fresh();
        $this->assertSame(StatusSedekahQris::Lunas, $sedekahSegar->status);
        $this->assertSame($transaksi->id, $sedekahSegar->transaksi_id);
        $this->assertSame(0, SumbanganRelawan::query()->count());
        $this->assertNull(Setting::get('uji.savepoint'));

        $this->assertCount(1, $logPeringatan);
        $this->assertSame('Sedekah QRIS tidak tercatat untuk relawan', $logPeringatan[0]->message);
        $this->assertSame($sedekah->referensi, $logPeringatan[0]->context['referensi']);
        $this->assertSame('Relawan ini sudah nonaktif.', $logPeringatan[0]->context['pesan']);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\JalurSumbangan;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Enums\StatusPengajuan;
use App\Enums\StatusSumbanganRelawan;
use App\Filament\Pages\Dasbor\Akun;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\KlaimRelawan;
use App\Models\PengajuanPencairan;
use App\Models\Rekening;
use App\Models\Relawan;
use App\Models\Setting;
use App\Models\SumbanganRelawan;
use App\Models\User;
use App\Support\Keuangan;
use App\Support\Qris\SedekahQrisLayanan;
use App\Support\Relawan\RelawanLayanan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class RelawanPublikTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private User $jamaahRelawanSatu;

    private User $jamaahRelawanDua;

    private User $jamaahBiasa;

    private Dana $pembangunan;

    private Rekening $bsi;

    private Kategori $pemasukanUmum;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-29 10:00:00');

        $this->bendahara = User::factory()->withRoles(Role::Bendahara)->create(['name' => 'Bendahara Uji']);
        $this->jamaahRelawanSatu = User::factory()->create(['name' => 'Relawan Satu Contoh']);
        $this->jamaahRelawanDua = User::factory()->create(['name' => 'Relawan Dua Contoh']);
        $this->jamaahBiasa = User::factory()->create(['name' => 'Jamaah Biasa Contoh']);

        $this->pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $this->bsi = Rekening::create([
            'nama' => 'BSI Pembangunan Uji',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7001234567',
            'aktif' => true,
        ]);
        $this->pemasukanUmum = $this->kategori('Pemasukan Umum');

        Setting::put('relawan.aktif', true);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_halaman_relawan_hanya_untuk_relawan(): void
    {
        $layanan = app(RelawanLayanan::class);
        $relawanSatu = $layanan->daftar($this->jamaahRelawanSatu, $this->bendahara);

        $userTanpaDataDiri = User::factory()->tanpaDataDiri()->create(['name' => 'Relawan Tanpa Data Diri']);
        $layanan->daftar($userTanpaDataDiri, $this->bendahara);

        $this->get('/relawan')
            ->assertRedirect(route('login'));

        $this->actingAs($userTanpaDataDiri)
            ->get('/relawan')
            ->assertRedirect(Akun::getUrl());

        $this->actingAs($this->jamaahBiasa)
            ->get('/relawan')
            ->assertNotFound();

        $this->actingAs($this->bendahara)
            ->get('/relawan')
            ->assertNotFound();

        Livewire::actingAs($this->jamaahBiasa)
            ->test('pages::relawan')
            ->assertNotFound();

        $this->actingAs($this->jamaahRelawanSatu)
            ->get(route('relawan'))
            ->assertOk()
            ->assertSee('<title>Relawan 001 — Masjid Bukit Palma</title>', false)
            ->assertSee('Relawan 001')
            ->assertSee('Hak diterima')
            ->assertSee('Sudah dicairkan')
            ->assertSee('Sisa hak')
            ->assertSee('Pengajuan menunggu')
            ->assertSee('Tidak ada sumbangan yang menunggu.')
            ->assertDontSee('Status Anda nonaktif. Sumbangan baru tidak lagi tercatat, tetapi sisa hak tetap bisa dicairkan.');

        $layanan->aturAktif($relawanSatu, false, $this->bendahara);

        $this->actingAs($this->jamaahRelawanSatu)
            ->get(route('relawan'))
            ->assertOk()
            ->assertSee('Status Anda nonaktif. Sumbangan baru tidak lagi tercatat, tetapi sisa hak tetap bisa dicairkan.');
    }

    public function test_menu_relawan_dan_jumlah_menunggu(): void
    {
        $layanan = app(RelawanLayanan::class);
        $relawanSatu = $layanan->daftar($this->jamaahRelawanSatu, $this->bendahara);

        $navTamu = $this->ambilNavigasi($this->get('/')->assertOk()->getContent());
        $this->assertStringNotContainsString('Relawan', $navTamu);
        $this->assertStringNotContainsString('/relawan', $navTamu);

        $navJamaah = $this->ambilNavigasi($this->actingAs($this->jamaahBiasa)->get('/')->assertOk()->getContent());
        $this->assertStringNotContainsString('Relawan', $navJamaah);

        $navBendahara = $this->ambilNavigasi($this->actingAs($this->bendahara)->get('/')->assertOk()->getContent());
        $this->assertStringNotContainsString('Relawan', $navBendahara);

        $navTanpaMenunggu = $this->ambilNavigasi($this->actingAs($this->jamaahRelawanSatu)->get('/')->assertOk()->getContent());
        $this->assertStringContainsString('href="'.route('relawan').'"', $navTanpaMenunggu);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('relawan'), '/').'")(?=[^>]*wire:navigate)[^>]*>.*?Relawan.*?<\/a>/s',
            $navTanpaMenunggu,
        );
        $this->assertStringNotContainsString('sumbangan menunggu konfirmasi', $navTanpaMenunggu);
        $posAkun = mb_strpos($navTanpaMenunggu, 'Akun Saya');
        $posRelawan = mb_strpos($navTanpaMenunggu, 'Relawan');
        $posKeluar = mb_strpos($navTanpaMenunggu, 'Keluar');
        $this->assertNotFalse($posAkun);
        $this->assertNotFalse($posRelawan);
        $this->assertNotFalse($posKeluar);
        $this->assertGreaterThan($posAkun, $posRelawan);
        $this->assertLessThan($posKeluar, $posRelawan);

        $s1 = $this->catatSumbangan($relawanSatu, 100_001, JalurSumbangan::QrisWeb);
        $this->catatSumbangan($relawanSatu, 200_001, JalurSumbangan::Transfer);
        $s3 = $this->catatSumbangan($relawanSatu, 300_001, JalurSumbangan::QrisPoster);
        $layanan->jawab($s3, true, $this->jamaahRelawanSatu);

        $halamanRelawan = $this->actingAs($this->jamaahRelawanSatu)->get(route('relawan'))->assertOk();
        $navDenganMenunggu = $this->ambilNavigasi($halamanRelawan->getContent());

        $this->assertStringContainsString('2 sumbangan menunggu konfirmasi', $navDenganMenunggu);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('relawan'), '/').'")(?=[^>]*aria-current="page")[^>]*>.*?<span\b[^>]*aria-hidden="true"[^>]*>2<\/span>.*?<span\b[^>]*class="[^"]*\bsr-only\b[^"]*"[^>]*>.*?2 sumbangan menunggu konfirmasi<\/span>.*?<\/a>/s',
            $navDenganMenunggu,
        );
        $this->assertSame(1, substr_count($halamanRelawan->getContent(), 'aria-current="page"'));

        $layanan->jawab($s1, false, $this->jamaahRelawanSatu);
        $navSatuMenunggu = $this->ambilNavigasi($this->actingAs($this->jamaahRelawanSatu)->get('/')->assertOk()->getContent());
        $this->assertStringContainsString('1 sumbangan menunggu konfirmasi', $navSatuMenunggu);
    }

    public function test_relawan_menerima_dan_menolak_dari_halaman(): void
    {
        $layanan = app(RelawanLayanan::class);
        $relawanSatu = $layanan->daftar($this->jamaahRelawanSatu, $this->bendahara);
        $layanan->daftar($this->jamaahRelawanDua, $this->bendahara);

        $s1 = $this->catatSumbangan($relawanSatu, 100_001, JalurSumbangan::QrisWeb);
        $s2 = $this->catatSumbangan($relawanSatu, 200_001, JalurSumbangan::Transfer);

        $response = $this->actingAs($this->jamaahRelawanSatu)
            ->get(route('relawan'))
            ->assertOk()
            ->assertSee('Menunggu konfirmasi Anda')
            ->assertSee('Periksa apakah sumbangan ini memang dari relasi Anda. Tiga digit terakhir nominal bisa saja kebetulan sama.')
            ->assertSee('29 November 2026')
            ->assertSee('QRIS website')
            ->assertSee('Transfer bank')
            ->assertSee('Rp100.001')
            ->assertSee('Rp5.000')
            ->assertSee('Rp200.001')
            ->assertSee('Rp10.000')
            ->assertSee('Terima')
            ->assertSee('Tolak')
            ->assertSee('wire:confirm="Tolak sumbangan ini? Hak untuk sumbangan ini menjadi Rp0."', false);

        $this->assertStringNotContainsString('Tidak ada sumbangan yang menunggu.', $response->getContent());

        Livewire::actingAs($this->jamaahRelawanDua)
            ->test('pages::relawan')
            ->call('terima', $s1->id)
            ->assertForbidden();

        Livewire::actingAs($this->jamaahRelawanDua)
            ->test('pages::relawan')
            ->call('tolak', $s1->id)
            ->assertForbidden();

        $this->assertSame(StatusSumbanganRelawan::Menunggu, $s1->fresh()->status);

        $komponen = Livewire::actingAs($this->jamaahRelawanSatu)
            ->test('pages::relawan')
            ->call('terima', $s1->id)
            ->assertHasNoErrors();

        $this->assertSame(StatusSumbanganRelawan::Diterima, $s1->fresh()->status);
        $this->assertSame(5_000, $layanan->ringkasan($relawanSatu)['hak_diterima']);
        $komponen->assertSee('Rp5.000');

        $komponen->call('tolak', $s2->id)
            ->assertHasNoErrors()
            ->assertSee('Tidak ada sumbangan yang menunggu.')
            ->assertSee('Diterima')
            ->assertSee('Ditolak');

        $this->assertSame(StatusSumbanganRelawan::Ditolak, $s2->fresh()->status);
        $this->assertSame(5_000, $layanan->ringkasan($relawanSatu)['hak_diterima']);
    }

    public function test_riwayat_sumbangan_paginasi_dua_puluh_per_halaman(): void
    {
        $layanan = app(RelawanLayanan::class);
        $relawanSatu = $layanan->daftar($this->jamaahRelawanSatu, $this->bendahara);

        for ($i = 1; $i <= 22; $i++) {
            Carbon::setTestNow(Carbon::parse('2026-11-29 08:00:00')->addMinutes($i));
            $sumbangan = $this->catatSumbangan($relawanSatu, 10_001 + ($i * 1_000), JalurSumbangan::Transfer);
            $layanan->jawab($sumbangan, true, $this->jamaahRelawanSatu);
        }

        $halamanSatu = $this->actingAs($this->jamaahRelawanSatu)
            ->get(route('relawan'))
            ->assertOk()
            ->assertSee('Riwayat sumbangan')
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('Rp32.001')
            ->assertSee('Rp13.001')
            ->assertDontSee('Rp12.001')
            ->assertDontSee('Rp11.001');

        $this->assertMatchesRegularExpression(
            '/<h2\b[^>]*id="riwayat-sumbangan-heading"[^>]*\bscroll-mt-/',
            $halamanSatu->getContent(),
        );

        Livewire::actingAs($this->jamaahRelawanSatu)
            ->test('pages::relawan')
            ->call('nextPage')
            ->assertSee('Halaman 2 dari 2')
            ->assertSee('Rp12.001')
            ->assertSee('Rp11.001')
            ->assertDontSee('Rp32.001')
            ->call('previousPage')
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('Rp32.001');
    }

    public function test_ajukan_pencairan_dari_halaman(): void
    {
        $layanan = app(RelawanLayanan::class);
        $relawanSatu = $layanan->daftar($this->jamaahRelawanSatu, $this->bendahara);

        $sumbangan = $this->catatSumbangan($relawanSatu, 1_000_001, JalurSumbangan::Transfer);
        $layanan->jawab($sumbangan, true, $this->jamaahRelawanSatu);

        $this->actingAs($this->jamaahRelawanSatu)
            ->get(route('relawan'))
            ->assertOk()
            ->assertSee('Ajukan pencairan')
            ->assertSee('Paling banyak Rp50.000.')
            ->assertSee('Ajukan');

        Livewire::actingAs($this->jamaahRelawanSatu)
            ->test('pages::relawan')
            ->set('nominal_pencairan', 'abc')
            ->call('ajukanPencairan')
            ->assertHasErrors(['nominal_pencairan']);

        Livewire::actingAs($this->jamaahRelawanSatu)
            ->test('pages::relawan')
            ->set('nominal_pencairan', '50.001')
            ->call('ajukanPencairan')
            ->assertHasErrors(['nominal_pencairan'])
            ->assertSee('Nominal melebihi sisa hak yang bisa diajukan (Rp50.000).');

        $this->assertSame(0, PengajuanPencairan::query()->count());

        Livewire::actingAs($this->jamaahRelawanSatu)
            ->test('pages::relawan')
            ->set('nominal_pencairan', 'Rp 30.000')
            ->call('ajukanPencairan')
            ->assertHasNoErrors()
            ->assertSet('nominal_pencairan', '')
            ->assertSee('Paling banyak Rp20.000.')
            ->assertSee('Rp30.000')
            ->assertSee('Menunggu');

        $pengajuan = PengajuanPencairan::query()->firstOrFail();
        $this->assertSame(30_000, $pengajuan->nominal);
        $this->assertSame(StatusPengajuan::Menunggu, $pengajuan->status);

        Livewire::actingAs($this->jamaahRelawanSatu)
            ->test('pages::relawan')
            ->set('nominal_pencairan', '20.001')
            ->call('ajukanPencairan')
            ->assertHasErrors(['nominal_pencairan'])
            ->assertSee('Nominal melebihi sisa hak yang bisa diajukan (Rp20.000).');

        $layanan->tolakPencairan($pengajuan, 'Nomor rekening belum jelas', $this->bendahara);

        $this->actingAs($this->jamaahRelawanSatu)
            ->get(route('relawan'))
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertSee('Alasan penolakan: Nomor rekening belum jelas');
    }

    public function test_kirim_klaim_dengan_bukti(): void
    {
        Storage::fake('local');

        $layanan = app(RelawanLayanan::class);
        $layanan->daftar($this->jamaahRelawanSatu, $this->bendahara);

        $this->actingAs($this->jamaahRelawanSatu)
            ->get(route('relawan'))
            ->assertOk()
            ->assertSee('Klaim sumbangan tanpa ekor')
            ->assertSee('Kirim klaim');

        $exe = UploadedFile::fake()->create('virus.exe', 100, 'application/x-msdownload');
        $terlaluBesar = UploadedFile::fake()->create('besar.jpg', 5500, 'image/jpeg');

        Livewire::actingAs($this->jamaahRelawanSatu)
            ->test('pages::relawan')
            ->set('tanggal_transfer', '2026-11-28')
            ->set('nominal_klaim', '250.000')
            ->set('bukti', $exe)
            ->call('kirimKlaim')
            ->assertHasErrors(['bukti']);

        Livewire::actingAs($this->jamaahRelawanSatu)
            ->test('pages::relawan')
            ->set('tanggal_transfer', '2026-11-28')
            ->set('nominal_klaim', '250.000')
            ->set('bukti', $terlaluBesar)
            ->call('kirimKlaim')
            ->assertHasErrors(['bukti']);

        $this->assertSame(0, KlaimRelawan::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('bukti-relawan'));

        $komponen = Livewire::actingAs($this->jamaahRelawanSatu)
            ->test('pages::relawan')
            ->set('tanggal_transfer', '2026-11-28')
            ->set('nominal_klaim', 'Rp 250.000')
            ->set('bukti', UploadedFile::fake()->image('struk.jpg'))
            ->set('catatan', 'Transfer tanpa ekor')
            ->call('kirimKlaim')
            ->assertHasNoErrors()
            ->assertSet('nominal_klaim', '')
            ->assertSet('catatan', '')
            ->assertSee('28 November 2026')
            ->assertSee('Rp250.000')
            ->assertSee('Menunggu')
            ->assertSee('Lihat bukti');

        $klaim = KlaimRelawan::query()->firstOrFail();
        $this->assertSame(250_000, $klaim->nominal);
        $this->assertSame('2026-11-28', $klaim->tanggal->format('Y-m-d'));
        $this->assertSame('Transfer tanpa ekor', $klaim->catatan);
        $this->assertStringStartsWith('bukti-relawan/', $klaim->bukti);
        Storage::disk('local')->assertExists($klaim->bukti);
        $komponen->assertSeeHtml('href="'.route('relawan.bukti', $klaim).'"');

        Setting::put('relawan.aktif', false);

        Livewire::actingAs($this->jamaahRelawanSatu)
            ->test('pages::relawan')
            ->set('tanggal_transfer', '2026-11-29')
            ->set('nominal_klaim', '150.000')
            ->set('bukti', UploadedFile::fake()->image('gagal.png'))
            ->call('kirimKlaim')
            ->assertHasErrors()
            ->assertSee('Program relawan sedang tidak aktif.');

        $this->assertSame(1, KlaimRelawan::query()->count());
        $this->assertSame([$klaim->bukti], Storage::disk('local')->allFiles('bukti-relawan'));

        $layanan->tolakKlaim($klaim, 'Bukti buram', $this->bendahara);

        $this->actingAs($this->jamaahRelawanSatu)
            ->get(route('relawan'))
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertSee('Alasan penolakan: Bukti buram');
    }

    public function test_kirim_klaim_ditolak_saat_lima_menunggu_dan_hapus_bukti_bila_gagal_non_domain(): void
    {
        Storage::fake('local');

        $layanan = app(RelawanLayanan::class);
        $relawanSatu = $layanan->daftar($this->jamaahRelawanSatu, $this->bendahara);

        for ($i = 1; $i <= 5; $i++) {
            $layanan->ajukanKlaim(
                $relawanSatu,
                '2026-11-29',
                100_000 + $i,
                "bukti-relawan/sudahAda0{$i}.jpg",
                null,
                $this->jamaahRelawanSatu,
            );
        }

        Livewire::actingAs($this->jamaahRelawanSatu)
            ->test('pages::relawan')
            ->set('tanggal_transfer', '2026-11-29')
            ->set('nominal_klaim', '150.000')
            ->set('bukti', UploadedFile::fake()->image('keenam.jpg'))
            ->call('kirimKlaim')
            ->assertHasErrors(['klaim'])
            ->assertSee('Masih ada 5 klaim yang menunggu keputusan Bendahara.');

        $this->assertSame(5, KlaimRelawan::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('bukti-relawan'));

        $this->app->bind(RelawanLayanan::class, fn ($app): RelawanLayanan => new class($app->make(Keuangan::class)) extends RelawanLayanan
        {
            public function ajukanKlaim(
                Relawan $r,
                string $tanggal,
                int $nominal,
                string $bukti,
                ?string $catatan,
                User $oleh,
            ): KlaimRelawan {
                throw new RuntimeException('Kegagalan sistem tiruan');
            }
        });

        try {
            Livewire::actingAs($this->jamaahRelawanSatu)
                ->test('pages::relawan')
                ->set('tanggal_transfer', '2026-11-29')
                ->set('nominal_klaim', '200.000')
                ->set('bukti', UploadedFile::fake()->image('gagal-sistem.jpg'))
                ->call('kirimKlaim');
            $this->fail('Pengecualian non-domain seharusnya dilempar ulang.');
        } catch (RuntimeException $e) {
            $this->assertSame('Kegagalan sistem tiruan', $e->getMessage());
        }

        $this->assertSame(5, KlaimRelawan::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('bukti-relawan'));
    }

    public function test_halaman_tidak_menampilkan_nama_penyumbang(): void
    {
        $layanan = app(RelawanLayanan::class);
        $relawanSatu = $layanan->daftar($this->jamaahRelawanSatu, $this->bendahara);

        Setting::put('qris.rekening_id', $this->bsi->id);
        Setting::put('qris.kategori_id', $this->pemasukanUmum->id);
        config(['qris.gerbang' => 'tiruan']);

        $penyumbang = User::factory()->create(['name' => 'Penyumbang Rahasia Contoh']);
        $qrisLayanan = app(SedekahQrisLayanan::class);
        $sedekah = $qrisLayanan->buat($penyumbang, $this->pembangunan->id, 100_001, false);
        $qrisLayanan->lunasi($sedekah, 'bsi');

        $transaksiManual = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-29',
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 200_001,
            'keterangan' => 'Titipan dari Penyumbang Rahasia Contoh',
        ], $this->bendahara);
        $layanan->catatUntuk($transaksiManual, $relawanSatu, JalurSumbangan::Transfer, $this->bendahara);

        $this->actingAs($this->jamaahRelawanSatu)
            ->get(route('relawan'))
            ->assertOk()
            ->assertSee('Rp100.001')
            ->assertSee('Rp200.001')
            ->assertDontSee('Penyumbang Rahasia Contoh');

        $sumbanganQris = SumbanganRelawan::query()
            ->where('transaksi_id', $sedekah->fresh()->transaksi_id)
            ->firstOrFail();
        $layanan->jawab($sumbanganQris, true, $this->jamaahRelawanSatu);

        $this->actingAs($this->jamaahRelawanSatu)
            ->get(route('relawan'))
            ->assertOk()
            ->assertSee('Rp100.001')
            ->assertDontSee('Penyumbang Rahasia Contoh');
    }

    private function catatSumbangan(Relawan $relawan, int $nominal, JalurSumbangan $jalur): SumbanganRelawan
    {
        $transaksi = app(Keuangan::class)->catat([
            'tanggal' => now('Asia/Jakarta')->toDateString(),
            'kategori_id' => $this->pemasukanUmum->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => $nominal,
        ], $this->bendahara);

        return app(RelawanLayanan::class)->catatUntuk($transaksi, $relawan, $jalur, $this->bendahara);
    }

    private function ambilNavigasi(string $html): string
    {
        $cocok = [];
        $this->assertSame(
            1,
            preg_match('/<nav\b[^>]*aria-label="Navigasi utama"[^>]*>.*?<\/nav>/s', $html, $cocok),
            'Elemen navigasi utama tidak ditemukan.',
        );

        return $cocok[0];
    }
}

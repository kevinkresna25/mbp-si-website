<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\StatusKonfirmasi;
use App\Filament\Pages\Dasbor\Akun;
use App\Filament\Pages\Dasbor\Riwayat;
use App\Filament\Pages\Dasbor\Sedekah;
use App\Filament\Pages\Dasbor\TransferManual;
use App\Models\Dana;
use App\Models\Kampanye;
use App\Models\KanalDonasi;
use App\Models\Kategori;
use App\Models\KonfirmasiDonasi;
use App\Models\Rekening;
use App\Models\Setting;
use App\Models\User;
use App\Support\Donasi;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DasborTransferTest extends TestCase
{
    use RefreshDatabase;

    private Dana $pembangunan;

    private Dana $operasional;

    private Rekening $bsi;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-24 10:00:00');

        $this->pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $this->operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $this->bsi = Rekening::create([
            'nama' => 'BSI Masjid',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7001234567',
            'atas_nama' => 'Masjid Bukit Palma',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_donasi_publik_tanpa_rekening_dan_qris(): void
    {
        Storage::fake('local');

        $qris = UploadedFile::fake()->image('qris-masjid.png')->store('kanal-qris', 'local');
        $rekening = Rekening::create([
            'nama' => 'BSI Pembangunan',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7123 456 789',
            'atas_nama' => 'Masjid Contoh',
        ]);

        $kanal = KanalDonasi::create([
            'nama' => 'Infaq Pembangunan',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $rekening->id,
            'qris' => $qris,
            'aktif' => true,
        ]);

        Kampanye::create([
            'judul' => 'Atap dan Menara',
            'dana_id' => $this->pembangunan->id,
            'target' => 450_000_000,
            'mulai' => '2026-11-01',
            'aktif' => true,
        ]);

        $response = $this->get('/donate');

        $response->assertOk()
            ->assertSee('Sedekah lewat QRIS')
            ->assertSee('Sedekah Anda tercatat atas nama Anda dan tampil di daftar Donatur.')
            ->assertSee('Sedekah Sekarang')
            ->assertSee('href="'.Sedekah::getUrl().'"', false)
            ->assertSee('Atap dan Menara')
            ->assertSee('Ingin transfer manual? Nomor rekening masjid tersedia di Dasbor sesudah Anda masuk.')
            ->assertSee('Transfer Manual')
            ->assertSee('href="'.TransferManual::getUrl().'"', false)
            ->assertDontSee('7123 456 789')
            ->assertDontSee('Masjid Contoh')
            ->assertDontSee('Salin nomor')
            ->assertDontSee('Infaq Pembangunan')
            ->assertDontSee(route('donasi.qris', $kanal), false)
            ->assertDontSee('Sudah transfer?')
            ->assertDontSee('Konfirmasi Donasi');

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(Sedekah::getUrl(), '/').'")(?![^>]*wire:navigate)[^>]*>\s*Sedekah Sekarang\s*<\/a>/',
            $response->getContent(),
        );
    }

    public function test_sedekah_sekarang_sebagai_tamu(): void
    {
        $this->get(Sedekah::getUrl())
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', Sedekah::getUrl());
    }

    public function test_transfer_menampilkan_kanal_dan_form(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->assertSame('/dashboard/transfer', parse_url(TransferManual::getUrl(), PHP_URL_PATH));

        $jamaah = User::factory()->create();
        $rekening = Rekening::create([
            'nama' => 'BSI Pembangunan',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7123 456 789',
            'atas_nama' => 'Masjid Contoh',
        ]);

        $kanal = KanalDonasi::create([
            'nama' => 'Infaq Pembangunan',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $rekening->id,
            'aktif' => true,
        ]);

        $this->actingAs($jamaah)
            ->get('/dashboard/transfer')
            ->assertOk()
            ->assertSee('Transfer Manual')
            ->assertSee('Kanal Donasi')
            ->assertSeeText('Untuk nominal sampai Rp10.000.000, Sedekah lewat QRIS lebih cepat karena tercatat otomatis.')
            ->assertSee('href="'.Sedekah::getUrl().'"', false)
            ->assertSee('Infaq Pembangunan')
            ->assertSee('BSI')
            ->assertSee('7123 456 789')
            ->assertSee('a.n. Masjid Contoh')
            ->assertSee('Salin nomor')
            ->assertSee('aria-label="Salin nomor BSI 7123 456 789"', false)
            ->assertSee('Konfirmasi Donasi')
            ->assertSee('Kirim bukti transfer atau QRIS agar Bendahara mudah mencocokkannya.');

        $bukti = UploadedFile::fake()->image('bukti-transfer.jpg');

        Livewire::actingAs($jamaah)
            ->test(TransferManual::class)
            ->set('kanal_donasi_id', (string) $kanal->id)
            ->set('nominal', '150000')
            ->set('tanggal_transfer', '2026-11-24')
            ->set('bukti', $bukti)
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(Riwayat::getUrl())
            ->assertSessionHas('status', 'Konfirmasi terkirim. Bendahara akan memeriksanya.');

        $konfirmasi = KonfirmasiDonasi::query()->firstOrFail();
        $this->assertSame($jamaah->id, $konfirmasi->user_id);
        $this->assertSame($kanal->id, $konfirmasi->kanal_donasi_id);
        $this->assertSame(150_000, $konfirmasi->nominal);
        Storage::disk('local')->assertExists($konfirmasi->bukti);
    }

    public function test_tautan_transfer_manual_di_sedekah_dan_riwayat(): void
    {
        $kategoriUmum = Kategori::query()
            ->where('nama', 'Pemasukan Umum')
            ->where('jenis', JenisKategori::Pemasukan)
            ->firstOrFail();

        Setting::put('qris.rekening_id', $this->bsi->id);
        Setting::put('qris.kategori_id', $kategoriUmum->id);

        $jamaah = User::factory()->create();

        $this->actingAs($jamaah)
            ->get(Sedekah::getUrl())
            ->assertOk()
            ->assertSeeText('Rp1.000 sampai Rp10.000.000. Untuk nominal lebih besar, gunakan Transfer Manual.')
            ->assertSee('href="'.TransferManual::getUrl().'"', false)
            ->assertDontSee('silakan transfer ke rekening di bawah');

        $this->actingAs($jamaah)
            ->get(Riwayat::getUrl())
            ->assertOk()
            ->assertSee('Kirim Konfirmasi Donasi')
            ->assertSee('href="'.TransferManual::getUrl().'"', false);
    }

    public function test_gambar_qris_kanal_butuh_login(): void
    {
        Storage::fake('local');

        $qris = UploadedFile::fake()->image('qris-kanal.png')->store('kanal-qris', 'local');
        $kanal = $this->buatKanal(['qris' => $qris]);

        $this->assertSame("/donate/qris/{$kanal->id}", parse_url(route('donasi.qris', $kanal), PHP_URL_PATH));

        $this->get(route('donasi.qris', $kanal))
            ->assertRedirect(route('login'));

        $jamaah = User::factory()->create();
        $respon = $this->actingAs($jamaah)
            ->get(route('donasi.qris', $kanal))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $cacheControl = (string) $respon->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('max-age=3600', $cacheControl);
        $this->assertStringNotContainsString('public', $cacheControl);

        $konfirmasi = KonfirmasiDonasi::create([
            'user_id' => $jamaah->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 50_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'bukti-donasi/uji123.jpg',
            'status' => StatusKonfirmasi::Menunggu,
        ]);

        $this->assertSame("/donate/attachments/{$konfirmasi->id}", parse_url(route('donasi.bukti', $konfirmasi), PHP_URL_PATH));
    }

    public function test_qris_kanal_tanpa_data_diri_ke_akun(): void
    {
        Storage::fake('local');

        $qris = UploadedFile::fake()->image('qris-kanal.png')->store('kanal-qris', 'local');
        $kanal = $this->buatKanal(['qris' => $qris]);
        $user = User::factory()->tanpaDataDiri()->create();
        $url = route('donasi.qris', $kanal);

        $this->actingAs($user)
            ->get($url)
            ->assertRedirect(Akun::getUrl())
            ->assertSessionHas('status', 'Lengkapi Data Diri dulu untuk melanjutkan.')
            ->assertSessionHas('url.intended', $url);
    }

    public function test_qris_kanal_dengan_rekening_nonaktif_404(): void
    {
        Storage::fake('local');

        $jamaah = User::factory()->create();
        $rekening = Rekening::create([
            'nama' => 'BSI Tutup QRIS',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7008889990',
            'atas_nama' => 'Masjid Tutup',
            'aktif' => true,
        ]);

        $qris = UploadedFile::fake()->image('qris-rekening-nonaktif.png')->store('kanal-qris', 'local');
        $kanal = $this->buatKanal([
            'nama' => 'Kanal QRIS Rekening Tutup',
            'rekening_id' => $rekening->id,
            'qris' => $qris,
            'aktif' => true,
        ]);

        $this->actingAs($jamaah)
            ->get(route('donasi.qris', $kanal))
            ->assertOk();

        $rekening->update(['aktif' => false]);

        $this->actingAs($jamaah)
            ->get(route('donasi.qris', $kanal))
            ->assertNotFound();
    }

    public function test_rute_konfirmasi_lama_hilang(): void
    {
        $jamaah = User::factory()->create();

        $this->get('/donasi/konfirmasi')->assertNotFound();
        $this->actingAs($jamaah)->get('/donasi/konfirmasi')->assertNotFound();
        $this->actingAs($jamaah)->get('/donasi/qris/1')->assertNotFound();
        $this->actingAs($jamaah)->get('/donasi/bukti/1')->assertNotFound();
    }

    public function test_menampilkan_kanal_aktif_saja(): void
    {
        Storage::fake('local');

        $jamaah = User::factory()->create();

        $qrisPembangunan = UploadedFile::fake()->image('qris-pembangunan.png')->store('kanal-qris', 'local');
        $qrisSaja = UploadedFile::fake()->image('qris-saja.png')->store('kanal-qris', 'local');

        $rekeningOperasional = Rekening::create([
            'nama' => 'BSI Operasional',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7009998887',
            'atas_nama' => 'Masjid Bukit Palma',
        ]);
        $rekeningPembangunan = Rekening::create([
            'nama' => 'BSI Pembangunan',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7001234567',
            'atas_nama' => 'Takmir Bukit Palma',
        ]);
        $rekeningLama = Rekening::create([
            'nama' => 'BSI Lama',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7000000000',
            'atas_nama' => 'Rekening Lama',
        ]);
        $rekeningQrisSaja = Rekening::create([
            'nama' => 'Rekening QRIS',
            'jenis' => JenisRekening::Bank,
            'bank' => null,
            'nomor' => null,
            'atas_nama' => 'Masjid Bukit Palma',
        ]);

        $kanalUrutanDua = $this->buatKanal([
            'nama' => 'Transfer Operasional',
            'dana_id' => $this->operasional->id,
            'rekening_id' => $rekeningOperasional->id,
            'urutan' => 2,
            'aktif' => true,
        ]);

        $kanalUrutanSatu = $this->buatKanal([
            'nama' => 'Infaq Pembangunan',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $rekeningPembangunan->id,
            'qris' => $qrisPembangunan,
            'urutan' => 1,
            'aktif' => true,
        ]);

        $this->buatKanal([
            'nama' => 'Kanal Lama Nonaktif',
            'dana_id' => $this->operasional->id,
            'rekening_id' => $rekeningLama->id,
            'urutan' => 0,
            'aktif' => false,
        ]);

        $kanalQrisSaja = $this->buatKanal([
            'nama' => 'QRIS Operasional',
            'dana_id' => $this->operasional->id,
            'rekening_id' => $rekeningQrisSaja->id,
            'qris' => $qrisSaja,
            'urutan' => 3,
            'aktif' => true,
        ]);

        $response = $this->actingAs($jamaah)->get(TransferManual::getUrl());

        $response->assertOk()
            ->assertSeeInOrder([$kanalUrutanSatu->nama, $kanalUrutanDua->nama, $kanalQrisSaja->nama])
            ->assertSee('<p class="text-base text-neutral-600">Untuk Dana Pembangunan</p>', false)
            ->assertSee('<p class="text-base text-neutral-600">Untuk Dana Operasional</p>', false)
            ->assertSee('BSI')
            ->assertSee('7001234567')
            ->assertSee('7009998887')
            ->assertSee('<p class="text-base text-neutral-600">a.n. Takmir Bukit Palma</p>', false)
            ->assertSee('<p class="text-base text-neutral-600">a.n. Masjid Bukit Palma</p>', false)
            ->assertSee('Salin nomor')
            ->assertSee('Nomor tersalin')
            ->assertSee('aria-label="Salin nomor BSI 7001234567"', false)
            ->assertSee('aria-label="Salin nomor BSI 7009998887"', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('navigator.clipboard.writeText', false)
            ->assertSee(route('donasi.qris', $kanalUrutanSatu), false)
            ->assertSee('alt="QRIS Infaq Pembangunan"', false)
            ->assertSee(route('donasi.qris', $kanalQrisSaja), false)
            ->assertSee('alt="QRIS QRIS Operasional"', false)
            ->assertDontSee('Kanal Lama Nonaktif')
            ->assertDontSee('7000000000')
            ->assertDontSee('Rekening Lama')
            ->assertDontSee('Kanal donasi belum tersedia.');

        $this->assertMatchesRegularExpression(
            '/<button\b(?=[^>]*aria-label="Salin nomor BSI 7001234567")(?=[^>]*min-w-40)(?=[^>]*justify-center)[^>]*>.*?Salin nomor.*?<\/button>/s',
            $response->getContent(),
        );
    }

    public function test_kanal_dengan_rekening_nonaktif_tidak_tampil_dan_ditolak(): void
    {
        Storage::fake('local');

        $jamaah = User::factory()->create();

        $rekeningAktif = Rekening::create([
            'nama' => 'BSI Aktif',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7001112221',
            'atas_nama' => 'Masjid Aktif',
            'aktif' => true,
        ]);

        $rekeningNonaktif = Rekening::create([
            'nama' => 'BSI Tutup',
            'jenis' => JenisRekening::Bank,
            'bank' => 'Mandiri',
            'nomor' => '7009998881',
            'atas_nama' => 'Masjid Tutup',
            'aktif' => true,
        ]);

        $this->buatKanal([
            'nama' => 'Kanal Rekening Aktif',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $rekeningAktif->id,
            'urutan' => 1,
            'aktif' => true,
        ]);

        $kanalRekeningNonaktif = $this->buatKanal([
            'nama' => 'Kanal Rekening Tutup',
            'dana_id' => $this->operasional->id,
            'rekening_id' => $rekeningNonaktif->id,
            'urutan' => 2,
            'aktif' => true,
        ]);

        $rekeningNonaktif->update(['aktif' => false]);

        $this->actingAs($jamaah)
            ->get(TransferManual::getUrl(['kanal' => $kanalRekeningNonaktif->id]))
            ->assertOk()
            ->assertSee('Kanal Rekening Aktif')
            ->assertSee('7001112221')
            ->assertSee('a.n. Masjid Aktif')
            ->assertSee('Kanal Rekening Aktif (Dana Pembangunan)')
            ->assertDontSee('Kanal Rekening Tutup')
            ->assertDontSee('7009998881')
            ->assertDontSee('a.n. Masjid Tutup');

        Livewire::actingAs($jamaah)
            ->withQueryParams(['kanal' => (string) $kanalRekeningNonaktif->id])
            ->test(TransferManual::class)
            ->assertSet('kanal_donasi_id', '')
            ->set('kanal_donasi_id', (string) $kanalRekeningNonaktif->id)
            ->set('nominal', '100000')
            ->set('tanggal_transfer', '2026-11-24')
            ->set('bukti', UploadedFile::fake()->image('bukti-tutup.jpg'))
            ->call('simpan')
            ->assertHasErrors(['kanal_donasi_id'])
            ->assertSee('Kanal Donasi ini sudah tidak dipakai.')
            ->assertNoRedirect();

        $this->assertSame(0, KonfirmasiDonasi::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('bukti-donasi'));

        $rekeningAktif->update(['aktif' => false]);

        $this->actingAs($jamaah)
            ->get(TransferManual::getUrl())
            ->assertOk()
            ->assertSee('Kanal donasi belum tersedia.')
            ->assertDontSee('Kanal Rekening Aktif');
    }

    public function test_transfer_tamu_ke_masuk(): void
    {
        $this->get(TransferManual::getUrl())
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', TransferManual::getUrl());
    }

    public function test_transfer_tanpa_data_diri_ke_akun(): void
    {
        $user = User::factory()->tanpaDataDiri()->create();
        $kanal = $this->buatKanal();

        $url = TransferManual::getUrl(['kanal' => $kanal->id]);

        $response = $this->actingAs($user)->get($url);

        $response->assertRedirect(Akun::getUrl())
            ->assertSessionHas('status', 'Lengkapi Data Diri dulu untuk melanjutkan.')
            ->assertSessionHas('url.intended', $url);
    }

    public function test_kirim_konfirmasi_dengan_bukti(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $jamaah = User::factory()->create();

        $kanalSatu = $this->buatKanal([
            'nama' => 'Kanal Pertama',
            'urutan' => 1,
            'aktif' => true,
        ]);
        $kanalDua = $this->buatKanal([
            'nama' => 'Kanal Kedua',
            'dana_id' => $this->operasional->id,
            'urutan' => 2,
            'aktif' => true,
        ]);
        $kanalNonaktif = $this->buatKanal([
            'nama' => 'Kanal Nonaktif',
            'aktif' => false,
        ]);

        $this->actingAs($jamaah)
            ->get(TransferManual::getUrl(['kanal' => $kanalDua->id]))
            ->assertOk()
            ->assertSee('Transfer Manual')
            ->assertSee('Konfirmasi Donasi')
            ->assertSee('<option value="">Pilih kanal yang Anda pakai</option>', false)
            ->assertSee($kanalSatu->nama.' (Dana Pembangunan)')
            ->assertSee($kanalDua->nama.' (Dana Operasional)')
            ->assertDontSee($kanalSatu->nama.' — Pembangunan')
            ->assertDontSee($kanalNonaktif->nama)
            ->assertSee('Foto atau tangkapan layar bukti transfer. JPG, PNG, WebP, atau PDF, paling besar 5 MB.')
            ->assertSee('Mis. atas nama siapa donasi ini. Hanya dibaca Bendahara.');

        $buktiJpg = UploadedFile::fake()->image('struk-transfer.jpg');

        Livewire::actingAs($jamaah)
            ->withQueryParams(['kanal' => (string) $kanalDua->id])
            ->test(TransferManual::class)
            ->assertSet('kanal_donasi_id', (string) $kanalDua->id)
            ->assertSet('tanggal_transfer', '2026-11-24')
            ->set('nominal', '250000')
            ->set('tanggal_transfer', '2026-11-23')
            ->set('bukti', $buktiJpg)
            ->set('catatan', 'Infaq dari keluarga')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(Riwayat::getUrl())
            ->assertSessionHas('status', 'Konfirmasi terkirim. Bendahara akan memeriksanya.');

        $konfirmasi = KonfirmasiDonasi::query()->firstOrFail();
        $this->assertSame($jamaah->id, $konfirmasi->user_id);
        $this->assertSame($kanalDua->id, $konfirmasi->kanal_donasi_id);
        $this->assertSame(250_000, $konfirmasi->nominal);
        $this->assertSame('2026-11-23', $konfirmasi->tanggal_transfer->format('Y-m-d'));
        $this->assertSame('Infaq dari keluarga', $konfirmasi->catatan);
        $this->assertSame(StatusKonfirmasi::Menunggu, $konfirmasi->status);
        $this->assertStringStartsWith('bukti-donasi/', $konfirmasi->bukti);
        $this->assertStringNotContainsString('struk-transfer.jpg', $konfirmasi->bukti);
        Storage::disk('local')->assertExists($konfirmasi->bukti);
        $this->assertSame([], Storage::disk('public')->allFiles());

        // Tanpa ?kanal=, kanal tidak dipilih otomatis; memilih kanal lalu mengirim PDF tetap berhasil.
        $buktiPdf = UploadedFile::fake()->create('resi.pdf', 200, 'application/pdf');

        Livewire::actingAs($jamaah)
            ->withQueryParams([])
            ->test(TransferManual::class)
            ->assertSet('kanal_donasi_id', '')
            ->set('nominal', '100000')
            ->set('bukti', $buktiPdf)
            ->call('simpan')
            ->assertHasErrors(['kanal_donasi_id' => 'required'])
            ->assertSee('Kanal Donasi wajib dipilih.')
            ->set('kanal_donasi_id', (string) $kanalSatu->id)
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(Riwayat::getUrl());

        $konfirmasiPdf = KonfirmasiDonasi::query()->latest('id')->firstOrFail();
        $this->assertStringEndsWith('.pdf', $konfirmasiPdf->bukti);
        Storage::disk('local')->assertExists($konfirmasiPdf->bukti);
    }

    public function test_bukti_exe_dan_terlalu_besar_ditolak(): void
    {
        Storage::fake('local');

        $jamaah = User::factory()->create();
        $kanal = $this->buatKanal();

        $exe = UploadedFile::fake()->create('virus.exe', 100, 'application/x-msdownload');
        $terlaluBesar = UploadedFile::fake()->create('besar.jpg', 5500, 'image/jpeg');

        Livewire::actingAs($jamaah)
            ->test(TransferManual::class)
            ->set('kanal_donasi_id', (string) $kanal->id)
            ->set('nominal', '100000')
            ->set('tanggal_transfer', '2026-11-24')
            ->set('bukti', $exe)
            ->call('simpan')
            ->assertHasErrors(['bukti']);

        Livewire::actingAs($jamaah)
            ->test(TransferManual::class)
            ->set('kanal_donasi_id', (string) $kanal->id)
            ->set('nominal', '100000')
            ->set('tanggal_transfer', '2026-11-24')
            ->set('bukti', $terlaluBesar)
            ->call('simpan')
            ->assertHasErrors(['bukti']);

        Livewire::actingAs($jamaah)
            ->test(TransferManual::class)
            ->set('kanal_donasi_id', (string) $kanal->id)
            ->set('nominal', '100000')
            ->set('tanggal_transfer', '2026-11-24')
            ->call('simpan')
            ->assertHasErrors(['bukti']);

        $this->assertSame(0, KonfirmasiDonasi::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('bukti-donasi'));
    }

    public function test_batas_lima_menghapus_berkas_yang_baru_disimpan(): void
    {
        Storage::fake('local');

        $jamaah = User::factory()->create();
        $kanal = $this->buatKanal();
        $donasi = app(Donasi::class);

        for ($i = 1; $i <= 5; $i++) {
            $donasi->kirim([
                'kanal_donasi_id' => $kanal->id,
                'nominal' => 50_000 * $i,
                'tanggal_transfer' => '2026-11-24',
                'bukti' => "bukti-donasi/awal{$i}.jpg",
                'catatan' => null,
            ], $jamaah);
        }

        $buktiBaru = UploadedFile::fake()->image('keenam.jpg');

        Livewire::actingAs($jamaah)
            ->test(TransferManual::class)
            ->set('kanal_donasi_id', (string) $kanal->id)
            ->set('nominal', '300000')
            ->set('tanggal_transfer', '2026-11-24')
            ->set('bukti', $buktiBaru)
            ->call('simpan')
            ->assertHasErrors()
            ->assertNoRedirect()
            ->assertSee('Masih ada 5 konfirmasi yang menunggu diperiksa. Tunggu sampai Bendahara memeriksanya.');

        $this->assertSame(5, KonfirmasiDonasi::query()->where('user_id', $jamaah->id)->count());
        $this->assertSame([], Storage::disk('local')->allFiles('bukti-donasi'));
    }

    public function test_nominal_format_rupiah_diterima_dan_non_angka_ditolak(): void
    {
        Storage::fake('local');

        $jamaah = User::factory()->create();
        $kanal = $this->buatKanal();

        $halaman = $this->actingAs($jamaah)
            ->get(TransferManual::getUrl())
            ->assertOk()
            ->assertSee('Nominal (Rp)')
            ->assertSee('Contoh: 50000 atau 50.000')
            ->assertSee('id="nominal-bantuan"', false)
            ->assertDontSee('type="number"', false);

        $konten = $halaman->getContent();
        $this->assertMatchesRegularExpression(
            '/<select\b(?=[^>]*id="kanal_donasi_id")(?=[^>]*class="[^"]*\bkolom-isian\b)(?![^>]*border-neutral-300)[^>]*>/',
            $konten,
        );
        $this->assertMatchesRegularExpression(
            '/<div\b(?=[^>]*class="[^"]*\bkolom-isian\b)(?![^>]*border-neutral-300)[^>]*>\s*<span[^>]*>Rp<\/span>\s*<input\b[^>]*id="nominal"/s',
            $konten,
        );
        $this->assertMatchesRegularExpression(
            '/<input\b(?=[^>]*id="tanggal_transfer")(?=[^>]*class="[^"]*\bkolom-isian\b)(?![^>]*border-neutral-300)[^>]*>/',
            $konten,
        );
        $this->assertMatchesRegularExpression(
            '/<input\b(?=[^>]*id="bukti")(?=[^>]*class="[^"]*\bkolom-isian\b)(?![^>]*border-neutral-300)[^>]*>/',
            $konten,
        );
        $this->assertMatchesRegularExpression(
            '/<textarea\b(?=[^>]*id="catatan")(?=[^>]*class="[^"]*\bkolom-isian\b)(?![^>]*border-neutral-300)[^>]*>/',
            $konten,
        );
        $this->assertMatchesRegularExpression(
            '/<input\b(?=[^>]*id="nominal")(?=[^>]*type="text")(?=[^>]*inputmode="numeric")(?=[^>]*autocomplete="off")(?=[^>]*aria-describedby="nominal-bantuan")[^>]*>/',
            $konten,
        );

        Livewire::actingAs($jamaah)
            ->test(TransferManual::class)
            ->set('kanal_donasi_id', (string) $kanal->id)
            ->set('nominal', '50.000')
            ->set('tanggal_transfer', '2026-11-24')
            ->set('bukti', UploadedFile::fake()->image('struk-1.jpg'))
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(Riwayat::getUrl());

        $this->assertSame(50_000, KonfirmasiDonasi::query()->latest('id')->firstOrFail()->nominal);

        Livewire::actingAs($jamaah)
            ->test(TransferManual::class)
            ->set('kanal_donasi_id', (string) $kanal->id)
            ->set('nominal', 'Rp 1.250.000')
            ->set('tanggal_transfer', '2026-11-24')
            ->set('bukti', UploadedFile::fake()->image('struk-2.jpg'))
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(Riwayat::getUrl());

        $this->assertSame(1_250_000, KonfirmasiDonasi::query()->latest('id')->firstOrFail()->nominal);

        Livewire::actingAs($jamaah)
            ->test(TransferManual::class)
            ->set('kanal_donasi_id', (string) $kanal->id)
            ->set('nominal', '50,000')
            ->set('tanggal_transfer', '2026-11-24')
            ->set('bukti', UploadedFile::fake()->image('struk-3.jpg'))
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(Riwayat::getUrl());

        $this->assertSame(50_000, KonfirmasiDonasi::query()->latest('id')->firstOrFail()->nominal);

        Livewire::actingAs($jamaah)
            ->test(TransferManual::class)
            ->set('kanal_donasi_id', (string) $kanal->id)
            ->set('nominal', 'abc')
            ->set('tanggal_transfer', '2026-11-24')
            ->set('bukti', UploadedFile::fake()->image('struk-4.jpg'))
            ->call('simpan')
            ->assertHasErrors(['nominal'])
            ->assertSee('Nominal tidak terbaca. Tulis angka bulat, mis. 50000 atau 50.000.')
            ->assertSet('nominal', 'abc')
            ->assertHasNoErrors(['kanal_donasi_id', 'tanggal_transfer', 'bukti', 'catatan'])
            ->assertSeeHtml('aria-invalid="true"')
            ->assertSeeHtml('aria-describedby="nominal-bantuan nominal-error"')
            ->assertSeeHtml('id="nominal-error"');

        Livewire::actingAs($jamaah)
            ->test(TransferManual::class)
            ->set('kanal_donasi_id', (string) $kanal->id)
            ->set('nominal', '')
            ->set('tanggal_transfer', '2026-11-24')
            ->set('bukti', UploadedFile::fake()->image('struk-5.jpg'))
            ->call('simpan')
            ->assertHasErrors(['nominal' => 'required'])
            ->assertHasNoErrors(['kanal_donasi_id', 'tanggal_transfer', 'bukti', 'catatan']);

        $this->assertSame(3, KonfirmasiDonasi::query()->count());
        $this->assertCount(3, Storage::disk('local')->allFiles('bukti-donasi'));
    }

    public function test_nominal_desimal_nol_diterima_dan_desimal_pecahan_ditolak(): void
    {
        Storage::fake('local');

        $jamaah = User::factory()->create();
        $kanal = $this->buatKanal();

        Livewire::actingAs($jamaah)
            ->test(TransferManual::class)
            ->set('kanal_donasi_id', (string) $kanal->id)
            ->set('nominal', 'Rp50.000,00')
            ->set('tanggal_transfer', '2026-11-24')
            ->set('bukti', UploadedFile::fake()->image('struk-desimal-nol.jpg'))
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(Riwayat::getUrl());

        $this->assertSame(1, KonfirmasiDonasi::query()->count());
        $this->assertSame(50_000, KonfirmasiDonasi::query()->latest('id')->firstOrFail()->nominal);

        Livewire::actingAs($jamaah)
            ->test(TransferManual::class)
            ->set('kanal_donasi_id', (string) $kanal->id)
            ->set('nominal', '50.000,50')
            ->set('tanggal_transfer', '2026-11-24')
            ->set('bukti', UploadedFile::fake()->image('struk-pecahan.jpg'))
            ->call('simpan')
            ->assertHasErrors(['nominal'])
            ->assertSee('Nominal tidak terbaca. Tulis angka bulat, mis. 50000 atau 50.000.')
            ->assertSet('nominal', '50.000,50')
            ->assertHasNoErrors(['kanal_donasi_id', 'tanggal_transfer', 'bukti', 'catatan']);

        $this->assertSame(1, KonfirmasiDonasi::query()->count());
        $this->assertCount(1, Storage::disk('local')->allFiles('bukti-donasi'));
    }

    public function test_aksesibilitas_loading_unggah_dan_ringkasan_galat_konfirmasi(): void
    {
        Storage::fake('local');

        $jamaah = User::factory()->create();
        $this->buatKanal();

        $halaman = $this->actingAs($jamaah)
            ->get(TransferManual::getUrl())
            ->assertOk();

        $konten = $halaman->getContent();
        $this->assertSame(1, preg_match('/<form\b[^>]*wire:submit="simpan"[^>]*>.*?<\/form>/s', $konten, $formCocok));
        $this->assertStringNotContainsString('wire:loading.attr="aria-disabled"', $formCocok[0]);

        $this->assertMatchesRegularExpression(
            '/<button\b(?=[^>]*type="submit")(?=[^>]*wire:loading\.attr="disabled")(?=[^>]*wire:target="simpan,bukti")(?=[^>]*disabled:opacity-60)(?=[^>]*disabled:cursor-wait)[^>]*>.*?<span\b(?=[^>]*wire:loading\.remove)(?=[^>]*wire:target="simpan")[^>]*>\s*Kirim Konfirmasi\s*<\/span>.*?<span\b(?=[^>]*wire:loading)(?=[^>]*wire:target="simpan")[^>]*>\s*Mengirim…\s*<\/span>.*?<\/button>/s',
            $konten,
        );

        $this->assertMatchesRegularExpression(
            '/<p\b[^>]*role="status"[^>]*>\s*<span\b(?=[^>]*wire:loading)(?=[^>]*wire:target="bukti")[^>]*>\s*Mengunggah berkas…\s*<\/span>\s*<\/p>/s',
            $konten,
        );

        $komponen = Livewire::actingAs($jamaah)
            ->test(TransferManual::class)
            ->set('nominal', '')
            ->set('tanggal_transfer', '')
            ->set('catatan', str_repeat('a', 501))
            ->call('simpan')
            ->assertHasErrors(['kanal_donasi_id', 'nominal', 'tanggal_transfer', 'bukti', 'catatan']);

        $html = $komponen->html();

        $this->assertMatchesRegularExpression(
            '/<form\b[^>]*wire:submit="simpan"[^>]*>\s*<div\b[^>]*role="alert"[^>]*>(.*?)<\/div>/s',
            $html,
        );

        preg_match('/<form\b[^>]*wire:submit="simpan"[^>]*>\s*<div\b[^>]*role="alert"[^>]*>(.*?)<\/div>/s', $html, $cocok);
        $this->assertStringContainsString('Nominal wajib diisi.', $cocok[1]);
        $this->assertStringContainsString('Bukti transfer wajib diunggah.', $cocok[1]);

        foreach (['kanal_donasi_id-error', 'nominal-error', 'tanggal_transfer-error', 'bukti-error', 'catatan-error'] as $errorId) {
            $this->assertMatchesRegularExpression(
                '/<p\b(?=[^>]*id="'.preg_quote($errorId, '/').'")(?=[^>]*\btext-base\b)(?![^>]*\btext-sm\b)[^>]*>/',
                $html,
            );
        }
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

<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisKelamin;
use App\Enums\JenisRekening;
use App\Enums\StatusKonfirmasi;
use App\Enums\StatusSedekahQris;
use App\Filament\Pages\Dasbor\Akun;
use App\Filament\Pages\Dasbor\Riwayat;
use App\Filament\Pages\Dasbor\Sedekah;
use App\Models\Dana;
use App\Models\KanalDonasi;
use App\Models\Kategori;
use App\Models\KonfirmasiDonasi;
use App\Models\Rekening;
use App\Models\SedekahQris;
use App\Models\Setting;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Qris\SedekahQrisLayanan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class DasborSedekahTest extends TestCase
{
    use RefreshDatabase;

    private User $jamaah;

    private User $jamaahLain;

    private Dana $operasional;

    private Dana $pembangunan;

    private Dana $zakatFitrah;

    private Dana $zakatMal;

    private Rekening $rekening;

    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-26 10:00:00');

        $this->jamaah = User::factory()->create(['name' => 'Ahmad QRIS']);
        $this->jamaahLain = User::factory()->create(['name' => 'Budi Jamaah Lain']);

        $this->operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $this->pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $this->zakatFitrah = Dana::query()->where('kode', 'zakat_fitrah')->firstOrFail();
        $this->zakatMal = Dana::query()->where('kode', 'zakat_mal')->firstOrFail();

        $this->rekening = Rekening::create([
            'nama' => 'BSI QRIS Uji',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001112223',
            'aktif' => true,
        ]);

        $this->kategori = Kategori::query()
            ->where('nama', 'Pemasukan Umum')
            ->where('jenis', JenisKategori::Pemasukan)
            ->firstOrFail();

        Setting::put('qris.rekening_id', $this->rekening->id);
        Setting::put('qris.kategori_id', $this->kategori->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_tamu_dan_user_belum_lengkap_diarahkan(): void
    {
        $this->get('/dashboard/donate')
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', Sedekah::getUrl());

        $this->get('/dashboard/donations')
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', Riwayat::getUrl());

        $belumLengkap = User::factory()->tanpaDataDiri()->create();

        $this->actingAs($belumLengkap)
            ->get('/dashboard/donate')
            ->assertRedirect(Akun::getUrl())
            ->assertSessionHas('status', 'Lengkapi Data Diri dulu untuk melanjutkan.')
            ->assertSessionHas('url.intended', Sedekah::getUrl());

        $this->actingAs($belumLengkap)
            ->get('/dashboard/donations')
            ->assertRedirect(Akun::getUrl())
            ->assertSessionHas('status', 'Lengkapi Data Diri dulu untuk melanjutkan.')
            ->assertSessionHas('url.intended', Riwayat::getUrl());

        Livewire::actingAs($belumLengkap)
            ->test(Akun::class)
            ->set('nama', 'Jamaah Lengkap Contoh')
            ->set('no_wa', '081234567890')
            ->set('jenis_kelamin', JenisKelamin::LakiLaki->value)
            ->set('alamat', 'Bukit Palma Blok C5 No. 55')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertRedirect(Riwayat::getUrl());
    }

    public function test_qris_belum_siap(): void
    {
        Setting::query()->delete();

        $this->actingAs($this->jamaah)
            ->get(Sedekah::getUrl())
            ->assertOk()
            ->assertSee('Sedekah lewat QRIS')
            ->assertSee('QRIS belum disiapkan pengurus.')
            ->assertDontSee('wire:submit="buatQris"', false)
            ->assertDontSee('Buat QRIS');
    }

    public function test_buat_sedekah_menampilkan_qr(): void
    {
        $this->assertSame('/dashboard/donate', parse_url(Sedekah::getUrl(), PHP_URL_PATH));

        $danaNonaktif = Dana::create([
            'nama' => 'Dana Nonaktif QRIS',
            'aktif' => false,
        ]);

        $halaman = $this->actingAs($this->jamaah)
            ->get(Sedekah::getUrl())
            ->assertOk()
            ->assertSee('Sedekah')
            ->assertSee('Sedekah lewat QRIS')
            ->assertSee('Tujuan')
            ->assertSee('Nominal')
            ->assertSee('Tampilkan sebagai Hamba Allah')
            ->assertDontSee('Sembunyikan nama saya di Papan Sedekah')
            ->assertSee('Buat QRIS')
            ->assertSee($this->operasional->nama)
            ->assertSee($this->pembangunan->nama)
            ->assertDontSee($this->zakatFitrah->nama)
            ->assertDontSee($this->zakatMal->nama)
            ->assertDontSee($danaNonaktif->nama);

        $konten = $halaman->getContent();
        $this->assertMatchesRegularExpression(
            '/<select\b(?=[^>]*id="dana_id")(?=[^>]*wire:model="dana_id")[^>]*>.*?<\/select>/s',
            $konten,
        );
        preg_match('/<select\b[^>]*id="dana_id"[^>]*>(.*?)<\/select>/s', $konten, $cocokSelect);
        $this->assertStringContainsString($this->operasional->nama, $cocokSelect[1]);
        $this->assertStringContainsString($this->pembangunan->nama, $cocokSelect[1]);
        $this->assertStringNotContainsString($this->zakatFitrah->nama, $cocokSelect[1]);
        $this->assertStringNotContainsString($this->zakatMal->nama, $cocokSelect[1]);
        $this->assertStringNotContainsString($danaNonaktif->nama, $cocokSelect[1]);

        $komponen = Livewire::actingAs($this->jamaah)
            ->test(Sedekah::class)
            ->assertSet('sembunyikan_nama', false)
            ->set('dana_id', (string) $this->operasional->id)
            ->set('nominal', '25000')
            ->call('buatQris')
            ->assertHasNoErrors();

        $sedekah = SedekahQris::query()->latest('id')->firstOrFail();
        $this->assertSame($this->jamaah->id, $sedekah->user_id);
        $this->assertSame($this->operasional->id, $sedekah->dana_id);
        $this->assertSame(25_000, $sedekah->nominal);
        $this->assertFalse($sedekah->sembunyikan_nama);
        $this->assertSame(StatusSedekahQris::Menunggu, $sedekah->status);

        $urlBayar = Sedekah::getUrl(['ref' => $sedekah->referensi]);
        $this->assertSame('/dashboard/donate', parse_url($urlBayar, PHP_URL_PATH));
        $this->assertSame("ref={$sedekah->referensi}", parse_url($urlBayar, PHP_URL_QUERY));
        $komponen->assertRedirect($urlBayar);

        $response = $this->actingAs($this->jamaah)->get($urlBayar);

        $response->assertOk()
            ->assertSee('Bayar Sedekah')
            ->assertSee('Untuk Operasional')
            ->assertSee('role="img"', false)
            ->assertSee('aria-label="QR sedekah Rp25.000"', false)
            ->assertSee('<svg', false)
            ->assertSee('Rp25.000')
            ->assertSee('Pindai QR ini dengan aplikasi bank atau dompet digital.')
            ->assertSee('Menunggu pembayaran…')
            ->assertSee('Berlaku sampai 10:15')
            ->assertSee('wire:poll.5s', false)
            ->assertSee('data-kedaluwarsa="'.$sedekah->kedaluwarsa_at->setTimezone('Asia/Jakarta')->toIso8601String().'"', false)
            ->assertDontSee('wire:submit="buatQris"', false);

        $this->assertMatchesRegularExpression(
            '/<svg\b(?=[^>]*role="img")(?=[^>]*aria-label="QR sedekah Rp25\.000")[^>]*>/',
            $response->getContent(),
        );
    }

    public function test_toggle_hamba_allah(): void
    {
        $halaman = $this->actingAs($this->jamaah)
            ->get(Sedekah::getUrl())
            ->assertOk()
            ->assertSee('Tampilkan sebagai Hamba Allah');

        $this->assertMatchesRegularExpression(
            '/<(?:button|input)\b(?=[^>]*role="switch")(?=[^>]*aria-checked="false")[^>]*>/',
            $halaman->getContent(),
        );

        $komponen = Livewire::actingAs($this->jamaah)
            ->test(Sedekah::class)
            ->assertSet('sembunyikan_nama', false)
            ->call('$toggle', 'sembunyikan_nama')
            ->assertSet('sembunyikan_nama', true)
            ->assertSeeHtml('aria-checked="true"')
            ->set('dana_id', (string) $this->pembangunan->id)
            ->set('nominal', '75.000')
            ->call('buatQris')
            ->assertHasNoErrors();

        $sedekah = SedekahQris::query()->latest('id')->firstOrFail();
        $this->assertTrue($sedekah->sembunyikan_nama);
        $this->assertSame(75_000, $sedekah->nominal);
        $komponen->assertRedirect(Sedekah::getUrl(['ref' => $sedekah->referensi]));

        // Bawaan kembali mati saat form dibuka lagi.
        Livewire::actingAs($this->jamaah)
            ->test(Sedekah::class)
            ->assertSet('sembunyikan_nama', false);
    }

    public function test_galat_nominal_dan_tujuan_ditampilkan(): void
    {
        $komponenBesar = Livewire::actingAs($this->jamaah)
            ->test(Sedekah::class)
            ->set('dana_id', (string) $this->operasional->id)
            ->set('nominal', '10.000.001')
            ->call('buatQris')
            ->assertHasErrors(['nominal'])
            ->assertSee('Nominal QRIS paling banyak Rp10.000.000.')
            ->assertNoRedirect();

        $this->assertMatchesRegularExpression(
            '/<p\b(?=[^>]*id="nominal-error")(?=[^>]*\btext-base\b)(?![^>]*\btext-sm\b)[^>]*>/',
            $komponenBesar->html(),
        );

        Livewire::actingAs($this->jamaah)
            ->test(Sedekah::class)
            ->set('dana_id', (string) $this->operasional->id)
            ->set('nominal', '999')
            ->call('buatQris')
            ->assertHasErrors(['nominal'])
            ->assertSee('Nominal minimal Rp1.000.')
            ->assertNoRedirect();

        Livewire::actingAs($this->jamaah)
            ->test(Sedekah::class)
            ->set('dana_id', (string) $this->zakatFitrah->id)
            ->set('nominal', '25000')
            ->call('buatQris')
            ->assertHasErrors(['dana_id'])
            ->assertSee('Tujuan tidak tersedia.')
            ->assertNoRedirect();

        Livewire::actingAs($this->jamaah)
            ->test(Sedekah::class)
            ->call('buatQris')
            ->assertHasErrors(['dana_id', 'nominal'])
            ->assertNoRedirect();

        $this->assertSame(0, SedekahQris::query()->count());
    }

    public function test_ref_milik_orang_lain_403(): void
    {
        $sedekah = app(SedekahQrisLayanan::class)->buat($this->jamaah, $this->operasional->id, 50_000, false);

        $this->get(Sedekah::getUrl(['ref' => $sedekah->referensi]))
            ->assertRedirect(route('login'));

        $this->actingAs($this->jamaahLain)
            ->get(Sedekah::getUrl(['ref' => $sedekah->referensi]))
            ->assertForbidden();

        Livewire::actingAs($this->jamaahLain)
            ->test(Sedekah::class, ['ref' => $sedekah->referensi])
            ->assertForbidden();
    }

    public function test_ref_tidak_ada_404(): void
    {
        $this->actingAs($this->jamaah)
            ->get(Sedekah::getUrl(['ref' => 'SQ-TIDAKADA999']))
            ->assertNotFound();

        Livewire::actingAs($this->jamaah)
            ->test(Sedekah::class, ['ref' => 'SQ-TIDAKADA999'])
            ->assertNotFound();
    }

    public function test_status_lunas_kedaluwarsa_dan_batalkan(): void
    {
        $layanan = app(SedekahQrisLayanan::class);

        $sedekahLunas = $layanan->buat($this->jamaah, $this->operasional->id, 50_000, false);
        $layanan->lunasi($sedekahLunas, 'bsi');

        $this->actingAs($this->jamaah)
            ->get(Sedekah::getUrl(['ref' => $sedekahLunas->referensi]))
            ->assertOk()
            ->assertSee('Jazakallah khair, sedekah Anda sudah tercatat.')
            ->assertSee('Lihat Papan Sedekah')
            ->assertSee('href="'.route('papan-sedekah').'"', false)
            ->assertDontSee('wire:poll.5s', false)
            ->assertDontSee('Menunggu pembayaran…')
            ->assertDontSee('aria-label="QR sedekah', false)
            ->assertDontSee('Batalkan');

        $sedekahBatal = $layanan->buat($this->jamaah, $this->operasional->id, 25_000, false);

        $this->actingAs($this->jamaah)
            ->get(Sedekah::getUrl(['ref' => $sedekahBatal->referensi]))
            ->assertOk()
            ->assertSee('Batalkan')
            ->assertSee('wire:confirm', false);

        Livewire::actingAs($this->jamaah)
            ->test(Sedekah::class, ['ref' => $sedekahBatal->referensi])
            ->call('batalkan')
            ->assertHasNoErrors()
            ->assertSee('Sedekah ini dibatalkan.')
            ->assertSee('Buat QRIS baru')
            ->assertSee('href="'.Sedekah::getUrl().'"', false)
            ->assertDontSee('wire:poll.5s', false)
            ->assertDontSee('Menunggu pembayaran…')
            ->assertDontSee('aria-label="QR sedekah', false);

        $this->assertSame(StatusSedekahQris::Dibatalkan, $sedekahBatal->fresh()->status);

        $sedekahKedaluwarsa = $layanan->buat($this->jamaah, $this->operasional->id, 30_000, false);

        Carbon::setTestNow('2026-11-26 10:15:00');

        $this->actingAs($this->jamaah)
            ->get(Sedekah::getUrl(['ref' => $sedekahKedaluwarsa->referensi]))
            ->assertOk()
            ->assertSee('QR ini sudah kedaluwarsa. Silakan buat QRIS baru.')
            ->assertSee('Buat QRIS baru')
            ->assertSee('href="'.Sedekah::getUrl().'"', false)
            ->assertDontSee('wire:poll.5s', false)
            ->assertDontSee('Menunggu pembayaran…')
            ->assertDontSee('aria-label="QR sedekah', false)
            ->assertDontSee('Batalkan');
    }

    public function test_tombol_simulasi(): void
    {
        $sedekah = app(SedekahQrisLayanan::class)->buat($this->jamaah, $this->operasional->id, 50_000, false);

        config(['qris.simulasi' => false, 'qris.gerbang' => 'tiruan']);

        $this->actingAs($this->jamaah)
            ->get(Sedekah::getUrl(['ref' => $sedekah->referensi]))
            ->assertOk()
            ->assertDontSee('Simulasikan pembayaran (demo)')
            ->assertDontSee('Hanya di situs uji: menandai QR ini sudah dibayar tanpa uang sungguhan.');

        Livewire::actingAs($this->jamaah)
            ->test(Sedekah::class, ['ref' => $sedekah->referensi])
            ->call('simulasikan')
            ->assertSee('Simulasi tidak tersedia.');

        $this->assertSame(StatusSedekahQris::Menunggu, $sedekah->fresh()->status);
        $this->assertSame(0, Transaksi::query()->count());

        config(['qris.simulasi' => true, 'qris.gerbang' => 'tiruan']);

        $this->actingAs($this->jamaah)
            ->get(Sedekah::getUrl(['ref' => $sedekah->referensi]))
            ->assertOk()
            ->assertSee('Simulasikan pembayaran (demo)')
            ->assertSee('Hanya di situs uji: menandai QR ini sudah dibayar tanpa uang sungguhan.');

        Livewire::actingAs($this->jamaah)
            ->test(Sedekah::class, ['ref' => $sedekah->referensi])
            ->call('simulasikan')
            ->assertHasNoErrors()
            ->assertSee('Jazakallah khair, sedekah Anda sudah tercatat.')
            ->assertSee('Lihat Papan Sedekah');

        $sedekahSegar = $sedekah->fresh();
        $this->assertSame(StatusSedekahQris::Lunas, $sedekahSegar->status);
        $this->assertSame('simulasi', $sedekahSegar->sumber_lunas);
        $this->assertSame(1, Transaksi::query()->count());
    }

    public function test_riwayat_menampilkan_sedekah_dan_konfirmasi_milik_sendiri(): void
    {
        $this->assertSame('/dashboard/donations', parse_url(Riwayat::getUrl(), PHP_URL_PATH));

        $kanal = $this->buatKanal();
        $layanan = app(SedekahQrisLayanan::class);

        $this->actingAs($this->jamaah)
            ->get('/dashboard/donations')
            ->assertOk()
            ->assertSee('Riwayat')
            ->assertSee('Riwayat Sedekah QRIS')
            ->assertSee('Belum ada sedekah QRIS.')
            ->assertSee('Riwayat Donasi')
            ->assertSee('Belum ada konfirmasi donasi.')
            ->assertSee('href="'.Sedekah::getUrl().'"', false);

        Carbon::setTestNow('2026-11-26 09:00:00');
        $kedaluwarsa = $layanan->buat($this->jamaah, $this->operasional->id, 30_000, false);

        Carbon::setTestNow('2026-11-26 09:30:00');
        $dibatalkan = $layanan->buat($this->jamaah, $this->operasional->id, 25_000, false);
        $layanan->batalkan($dibatalkan, $this->jamaah);

        Carbon::setTestNow('2026-11-26 09:45:00');
        $lunas = $layanan->buat($this->jamaah, $this->pembangunan->id, 75_000, false);
        $layanan->lunasi($lunas, 'bsi');

        Carbon::setTestNow('2026-11-26 10:00:00');
        $menunggu = $layanan->buat($this->jamaah, $this->operasional->id, 50_000, false);

        $milikLainSedekah = $layanan->buat($this->jamaahLain, $this->operasional->id, 99_000, false);

        Carbon::setTestNow('2026-11-23 09:00:00');
        KonfirmasiDonasi::create([
            'user_id' => $this->jamaah->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 150_000,
            'tanggal_transfer' => '2026-11-20',
            'bukti' => 'bukti-donasi/lama123.jpg',
            'status' => StatusKonfirmasi::Diterima,
        ]);

        Carbon::setTestNow('2026-11-24 09:00:00');
        KonfirmasiDonasi::create([
            'user_id' => $this->jamaah->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 85_000,
            'tanggal_transfer' => '2026-11-22',
            'bukti' => 'bukti-donasi/baru123.jpg',
            'status' => StatusKonfirmasi::Ditolak,
            'alasan_tolak' => 'Foto bukti buram',
        ]);

        KonfirmasiDonasi::create([
            'user_id' => $this->jamaahLain->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 999_000,
            'tanggal_transfer' => '2026-11-23',
            'bukti' => 'bukti-donasi/miliklain123.jpg',
            'status' => StatusKonfirmasi::Menunggu,
        ]);

        Carbon::setTestNow('2026-11-26 10:00:00');

        $response = $this->actingAs($this->jamaah)->get('/dashboard/donations');

        $response->assertOk()
            ->assertSee('Riwayat Sedekah QRIS')
            ->assertDontSee('Belum ada sedekah QRIS.')
            ->assertSee('26 November 2026')
            ->assertSee('Rp50.000')
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Rp75.000')
            ->assertSee('Lunas')
            ->assertSee('Rp25.000')
            ->assertSee('Dibatalkan')
            ->assertSee('Rp30.000')
            ->assertSee('Kedaluwarsa')
            ->assertSee('href="'.Sedekah::getUrl(['ref' => $menunggu->referensi]).'"', false)
            ->assertDontSee('href="'.Sedekah::getUrl(['ref' => $lunas->referensi]).'"', false)
            ->assertDontSee('href="'.Sedekah::getUrl(['ref' => $dibatalkan->referensi]).'"', false)
            ->assertDontSee('href="'.Sedekah::getUrl(['ref' => $kedaluwarsa->referensi]).'"', false)
            ->assertDontSee('99.000')
            ->assertDontSee(Sedekah::getUrl(['ref' => $milikLainSedekah->referensi]), false)
            ->assertSee('Riwayat Donasi')
            ->assertDontSee('Belum ada konfirmasi donasi.')
            ->assertSee('Infaq Pembangunan')
            ->assertSeeInOrder(['Rp85.000', 'Ditolak', 'Foto bukti buram', 'Rp150.000', 'Diterima'])
            ->assertDontSee('999.000');
    }

    public function test_batalkan_konfirmasi_dari_riwayat(): void
    {
        $kanal = $this->buatKanal();

        $menunggu = KonfirmasiDonasi::create([
            'user_id' => $this->jamaah->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 125_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'bukti-donasi/batal1.jpg',
            'status' => StatusKonfirmasi::Menunggu,
        ]);

        $diterima = KonfirmasiDonasi::create([
            'user_id' => $this->jamaah->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 200_000,
            'tanggal_transfer' => '2026-11-21',
            'bukti' => 'bukti-donasi/diterima1.jpg',
            'status' => StatusKonfirmasi::Diterima,
        ]);

        $milikLain = KonfirmasiDonasi::create([
            'user_id' => $this->jamaahLain->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 300_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'bukti-donasi/miliklain1.jpg',
            'status' => StatusKonfirmasi::Menunggu,
        ]);

        $halaman = $this->actingAs($this->jamaah)
            ->get('/dashboard/donations')
            ->assertOk()
            ->assertSee('Batalkan')
            ->assertSee('wire:confirm', false);

        $konten = $halaman->getContent();
        $this->assertMatchesRegularExpression(
            '/<div\b(?=[^>]*id="status-riwayat")(?=[^>]*tabindex="-1")(?=[^>]*role="status")[^>]*>(?:\s|<!--.*?-->)*<\/div>/s',
            $konten,
        );
        $this->assertMatchesRegularExpression(
            '/<button\b(?=[^>]*wire:click="batalkan\('.$menunggu->id.'\)")(?=[^>]*wire:confirm="Batalkan konfirmasi donasi ini\?")(?=[^>]*aria-label="Batalkan konfirmasi donasi Rp125\.000, 24 November 2026")[^>]*>\s*Batalkan\s*<\/button>/s',
            $konten,
        );

        $batalBerhasil = Livewire::actingAs($this->jamaah)
            ->test(Riwayat::class)
            ->call('batalkan', $menunggu->id)
            ->assertHasNoErrors()
            ->assertJs("document.getElementById('status-riwayat')?.focus()");

        $this->assertMatchesRegularExpression(
            '/<div\b(?=[^>]*id="status-riwayat")(?=[^>]*tabindex="-1")(?=[^>]*role="status")[^>]*>.*?Konfirmasi donasi dibatalkan\..*?<\/div>/s',
            $batalBerhasil->html(),
        );
        $this->assertSame(StatusKonfirmasi::Dibatalkan, $menunggu->fresh()->status);

        Livewire::actingAs($this->jamaah)
            ->test(Riwayat::class)
            ->call('batalkan', $milikLain->id)
            ->assertForbidden();
        $this->assertSame(StatusKonfirmasi::Menunggu, $milikLain->fresh()->status);

        Livewire::actingAs($this->jamaah)
            ->test(Riwayat::class)
            ->call('batalkan', $diterima->id)
            ->assertNoJs()
            ->assertSee('Konfirmasi ini sudah diperiksa atau dibatalkan.');
        $this->assertSame(StatusKonfirmasi::Diterima, $diterima->fresh()->status);
    }

    public function test_rute_sedekah_lama_hilang(): void
    {
        $sedekah = app(SedekahQrisLayanan::class)->buat($this->jamaah, $this->operasional->id, 50_000, false);

        $this->assertFalse(Route::has('sedekah.qris'));

        $this->actingAs($this->jamaah)
            ->get("/sedekah/{$sedekah->referensi}")
            ->assertNotFound();

        $this->actingAs($this->jamaah)
            ->get('/sedekah/SQ-TIDAKADA')
            ->assertNotFound();
    }

    private function buatKanal(): KanalDonasi
    {
        $rekening = Rekening::create([
            'nama' => 'BSI Masjid',
            'jenis' => JenisRekening::Bank,
            'bank' => 'BSI',
            'nomor' => '7001234567',
            'atas_nama' => 'Masjid Bukit Palma',
        ]);

        return KanalDonasi::create([
            'nama' => 'Infaq Pembangunan',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $rekening->id,
            'aktif' => true,
        ]);
    }
}

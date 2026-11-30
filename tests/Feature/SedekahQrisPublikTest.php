<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\StatusSedekahQris;
use App\Models\Dana;
use App\Models\Kampanye;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\SedekahQris;
use App\Models\Setting;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Qris\SedekahQrisLayanan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;
use Tests\TestCase;

class SedekahQrisPublikTest extends TestCase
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

    public function test_tamu_melihat_ajakan_masuk(): void
    {
        Kampanye::create([
            'judul' => 'Atap dan Menara',
            'dana_id' => $this->pembangunan->id,
            'target' => 100_000_000,
            'mulai' => '2026-11-01',
            'aktif' => true,
        ]);

        $response = $this->get(route('donasi'));

        $response->assertOk()
            ->assertSeeInOrder(['Sedekah lewat QRIS', 'Kampanye', 'Kanal Donasi'])
            ->assertSee('Masuk dengan Google untuk bersedekah lewat QRIS. Sedekah Anda tercatat atas nama Anda.')
            ->assertSee('Masuk')
            ->assertSee('href="'.route('login').'"', false)
            ->assertDontSee('wire:submit="buatQris"', false)
            ->assertDontSee('Buat QRIS')
            ->assertSessionHas('url.intended', route('donasi'));

        $pengguna = User::factory()->create([
            'email' => 'tamu.qris@example.com',
            'google_id' => 'google-tamu-qris',
        ]);

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-tamu-qris',
            'name' => $pengguna->name,
            'email' => $pengguna->email,
            'avatar' => 'https://example.com/avatar.jpg',
            'email_verified' => true,
        ]));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('donasi'));
    }

    public function test_qris_belum_siap(): void
    {
        Setting::query()->delete();

        $this->actingAs($this->jamaah)
            ->get(route('donasi'))
            ->assertOk()
            ->assertSee('Sedekah lewat QRIS')
            ->assertSee('QRIS belum disiapkan pengurus.')
            ->assertDontSee('wire:submit="buatQris"', false)
            ->assertDontSee('Buat QRIS');
    }

    public function test_form_buat_qris(): void
    {
        $danaNonaktif = Dana::create([
            'nama' => 'Dana Nonaktif QRIS',
            'aktif' => false,
        ]);

        $halaman = $this->actingAs($this->jamaah)
            ->get(route('donasi'))
            ->assertOk()
            ->assertSee('Sedekah lewat QRIS')
            ->assertSee('Tujuan')
            ->assertSee('Nominal')
            ->assertSee('Rp1.000 sampai Rp10.000.000. Untuk nominal lebih besar, silakan transfer ke rekening di bawah.')
            ->assertSee('Sembunyikan nama saya di Papan Sedekah')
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

        $jamaahKedua = User::factory()->create();

        Livewire::actingAs($this->jamaah)
            ->test('pages::donasi')
            ->assertSet('sembunyikan_nama', false)
            ->set('dana_id', (string) $this->operasional->id)
            ->set('nominal', '50.000')
            ->call('buatQris')
            ->assertHasNoErrors();

        $sedekahPertama = SedekahQris::query()->latest('id')->firstOrFail();
        $this->assertSame($this->jamaah->id, $sedekahPertama->user_id);
        $this->assertSame($this->operasional->id, $sedekahPertama->dana_id);
        $this->assertSame(50_000, $sedekahPertama->nominal);
        $this->assertFalse($sedekahPertama->sembunyikan_nama);
        $this->assertSame(StatusSedekahQris::Menunggu, $sedekahPertama->status);
        $this->assertSame(url("/sedekah/{$sedekahPertama->referensi}"), route('sedekah.qris', $sedekahPertama));

        $komponen = Livewire::actingAs($jamaahKedua)
            ->test('pages::donasi')
            ->assertSet('sembunyikan_nama', false)
            ->set('sembunyikan_nama', true)
            ->set('dana_id', (string) $this->pembangunan->id)
            ->set('nominal', '75000')
            ->call('buatQris')
            ->assertHasNoErrors();

        $sedekahKedua = SedekahQris::query()->latest('id')->firstOrFail();
        $this->assertTrue($sedekahKedua->sembunyikan_nama);
        $komponen->assertRedirect(route('sedekah.qris', $sedekahKedua));
    }

    public function test_galat_nominal_ditampilkan(): void
    {
        $komponenBesar = Livewire::actingAs($this->jamaah)
            ->test('pages::donasi')
            ->set('dana_id', (string) $this->operasional->id)
            ->set('nominal', '10.000.001')
            ->call('buatQris')
            ->assertHasErrors(['nominal'])
            ->assertSee('Nominal QRIS paling banyak Rp10.000.000. Untuk nominal lebih besar, silakan transfer ke rekening di bawah.')
            ->assertNoRedirect();

        $this->assertMatchesRegularExpression(
            '/<p\b(?=[^>]*id="nominal-error")(?=[^>]*\btext-base\b)(?![^>]*\btext-sm\b)[^>]*>/',
            $komponenBesar->html(),
        );

        Livewire::actingAs($this->jamaah)
            ->test('pages::donasi')
            ->set('dana_id', (string) $this->operasional->id)
            ->set('nominal', '999')
            ->call('buatQris')
            ->assertHasErrors(['nominal'])
            ->assertSee('Nominal minimal Rp1.000.')
            ->assertNoRedirect();

        Livewire::actingAs($this->jamaah)
            ->test('pages::donasi')
            ->set('dana_id', (string) $this->zakatFitrah->id)
            ->set('nominal', '25000')
            ->call('buatQris')
            ->assertHasErrors(['dana_id'])
            ->assertSee('Tujuan tidak tersedia.')
            ->assertNoRedirect();

        $this->assertSame(0, SedekahQris::query()->count());
    }

    public function test_halaman_bayar_hanya_pemilik(): void
    {
        $sedekah = app(SedekahQrisLayanan::class)->buat($this->jamaah, $this->operasional->id, 50_000, false);

        $this->get(route('sedekah.qris', $sedekah))
            ->assertRedirect(route('login'));

        $this->actingAs($this->jamaahLain)
            ->get(route('sedekah.qris', $sedekah))
            ->assertForbidden();

        Livewire::actingAs($this->jamaahLain)
            ->test('pages::sedekah-qris', ['sedekah' => $sedekah])
            ->assertForbidden();
    }

    public function test_halaman_bayar_menampilkan_qr(): void
    {
        $sedekah = app(SedekahQrisLayanan::class)->buat($this->jamaah, $this->operasional->id, 50_000, false);

        $response = $this->actingAs($this->jamaah)
            ->get(route('sedekah.qris', $sedekah));

        $response->assertOk()
            ->assertSee('<title>Bayar Sedekah — Masjid Bukit Palma</title>', false)
            ->assertSee('Bayar Sedekah')
            ->assertSee('<svg', false)
            ->assertSee('aria-label="QR sedekah Rp50.000"', false)
            ->assertSee('Rp50.000')
            ->assertSee('Untuk Operasional')
            ->assertSee('Pindai QR ini dengan aplikasi bank atau dompet digital.')
            ->assertSee('Menunggu pembayaran…')
            ->assertSee('Berlaku sampai 10:15')
            ->assertSee('wire:poll.5s', false)
            ->assertSee('data-kedaluwarsa="'.$sedekah->kedaluwarsa_at->setTimezone('Asia/Jakarta')->toIso8601String().'"', false);

        $this->assertMatchesRegularExpression(
            '/<svg\b[^>]*aria-label="QR sedekah Rp50\.000"[^>]*>/',
            $response->getContent(),
        );
    }

    public function test_status_lunas_dan_kedaluwarsa(): void
    {
        $layanan = app(SedekahQrisLayanan::class);

        $sedekahLunas = $layanan->buat($this->jamaah, $this->operasional->id, 50_000, false);
        $layanan->lunasi($sedekahLunas, 'bsi');

        $this->actingAs($this->jamaah)
            ->get(route('sedekah.qris', $sedekahLunas))
            ->assertOk()
            ->assertSee('Jazakallah khair, sedekah Anda sudah tercatat.')
            ->assertSee('Lihat Papan Sedekah')
            ->assertSee('href="'.url('/donors').'"', false)
            ->assertDontSee('wire:poll.5s', false)
            ->assertDontSee('Menunggu pembayaran…')
            ->assertDontSee('aria-label="QR sedekah', false)
            ->assertDontSee('Batalkan');

        $sedekahBatal = $layanan->buat($this->jamaah, $this->operasional->id, 25_000, false);
        $layanan->batalkan($sedekahBatal, $this->jamaah);

        $this->actingAs($this->jamaah)
            ->get(route('sedekah.qris', $sedekahBatal))
            ->assertOk()
            ->assertSee('Sedekah ini dibatalkan.')
            ->assertDontSee('wire:poll.5s', false)
            ->assertDontSee('Menunggu pembayaran…')
            ->assertDontSee('aria-label="QR sedekah', false)
            ->assertDontSee('Batalkan');

        $sedekahKedaluwarsa = $layanan->buat($this->jamaah, $this->operasional->id, 30_000, false);

        Carbon::setTestNow('2026-11-26 10:15:00');

        $this->actingAs($this->jamaah)
            ->get(route('sedekah.qris', $sedekahKedaluwarsa))
            ->assertOk()
            ->assertSee('QR ini sudah kedaluwarsa. Silakan buat QRIS baru.')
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
            ->get(route('sedekah.qris', $sedekah))
            ->assertOk()
            ->assertDontSee('Simulasikan pembayaran (demo)')
            ->assertDontSee('Hanya di situs uji: menandai QR ini sudah dibayar tanpa uang sungguhan.');

        Livewire::actingAs($this->jamaah)
            ->test('pages::sedekah-qris', ['sedekah' => $sedekah])
            ->call('simulasikan')
            ->assertSee('Simulasi tidak tersedia.');

        $this->assertSame(StatusSedekahQris::Menunggu, $sedekah->fresh()->status);
        $this->assertSame(0, Transaksi::query()->count());

        config(['qris.simulasi' => true, 'qris.gerbang' => 'tiruan']);

        $this->actingAs($this->jamaah)
            ->get(route('sedekah.qris', $sedekah))
            ->assertOk()
            ->assertSee('Simulasikan pembayaran (demo)')
            ->assertSee('Hanya di situs uji: menandai QR ini sudah dibayar tanpa uang sungguhan.');

        Livewire::actingAs($this->jamaah)
            ->test('pages::sedekah-qris', ['sedekah' => $sedekah])
            ->call('simulasikan')
            ->assertHasNoErrors()
            ->assertSee('Jazakallah khair, sedekah Anda sudah tercatat.')
            ->assertSee('Lihat Papan Sedekah');

        $sedekahSegar = $sedekah->fresh();
        $this->assertSame(StatusSedekahQris::Lunas, $sedekahSegar->status);
        $this->assertSame('simulasi', $sedekahSegar->sumber_lunas);
        $this->assertSame(1, Transaksi::query()->count());
    }

    public function test_batalkan_dari_halaman_bayar(): void
    {
        $sedekah = app(SedekahQrisLayanan::class)->buat($this->jamaah, $this->operasional->id, 50_000, false);

        $this->actingAs($this->jamaah)
            ->get(route('sedekah.qris', $sedekah))
            ->assertOk()
            ->assertSee('Batalkan')
            ->assertSee('wire:confirm', false);

        Livewire::actingAs($this->jamaah)
            ->test('pages::sedekah-qris', ['sedekah' => $sedekah])
            ->call('batalkan')
            ->assertHasNoErrors()
            ->assertSee('Sedekah ini dibatalkan.');

        $this->assertSame(StatusSedekahQris::Dibatalkan, $sedekah->fresh()->status);
        $this->assertSame(0, Transaksi::query()->count());
    }
}

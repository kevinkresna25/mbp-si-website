<?php

namespace Tests\Feature;

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Exceptions\KontenException;
use App\Filament\Pages\Dasbor\Akun;
use App\Filament\Resources\PesanKontak\Pages\ListPesanKontak;
use App\Filament\Resources\PesanKontak\Pages\ViewPesanKontak;
use App\Filament\Resources\PesanKontak\PesanKontakResource;
use App\Models\Jamaah;
use App\Models\PesanKontak;
use App\Models\Setting;
use App\Models\User;
use App\Support\Kontak;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class KontakTest extends TestCase
{
    use RefreshDatabase;

    private User $sekretariat;

    private User $pimpinan;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $this->sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();
        $this->pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_kirim_pesan_kontak_valid_trim_dan_tanpa_kolom_ip(): void
    {
        $this->assertTrue(Schema::hasTable('pesan_kontak'));
        $kolom = Schema::getColumnListing('pesan_kontak');

        foreach (['id', 'nama', 'kontak', 'pesan', 'dibaca_pada', 'created_at', 'updated_at'] as $wajib) {
            $this->assertContains($wajib, $kolom);
        }

        $this->assertNotContains('ip', $kolom);
        $this->assertNotContains('ip_address', $kolom);
        $this->assertNotContains('alamat_ip', $kolom);

        $pesan = Kontak::kirim([
            'nama' => '  Budi Santoso  ',
            'kontak' => '  081200000001  ',
            'pesan' => "  Assalamualaikum.\r\nMohon info jadwal kajian pekan depan.  ",
        ], '203.0.113.10');

        $this->assertInstanceOf(PesanKontak::class, $pesan);
        $this->assertSame('Budi Santoso', $pesan->nama);
        $this->assertSame('081200000001', $pesan->kontak);
        $this->assertSame("Assalamualaikum.\nMohon info jadwal kajian pekan depan.", $pesan->pesan);
        $this->assertNull($pesan->dibaca_pada);

        $this->assertDatabaseHas('pesan_kontak', [
            'id' => $pesan->id,
            'nama' => 'Budi Santoso',
            'kontak' => '081200000001',
            'pesan' => "Assalamualaikum.\nMohon info jadwal kajian pekan depan.",
            'dibaca_pada' => null,
        ]);
    }

    public function test_validasi_wajib_isi_dan_terlalu_panjang(): void
    {
        $kasusGagal = [
            ['nama' => '', 'kontak' => '081200000001', 'pesan' => 'Halo'],
            ['nama' => "   \t ", 'kontak' => '081200000001', 'pesan' => 'Halo'],
            ['nama' => 'Budi', 'kontak' => '', 'pesan' => 'Halo'],
            ['nama' => 'Budi', 'kontak' => '   ', 'pesan' => 'Halo'],
            ['nama' => 'Budi', 'kontak' => '081200000001', 'pesan' => ''],
            ['nama' => 'Budi', 'kontak' => '081200000001', 'pesan' => " \n "],
            ['nama' => str_repeat('a', 101), 'kontak' => '081200000001', 'pesan' => 'Halo'],
            ['nama' => 'Budi', 'kontak' => str_repeat('b', 101), 'pesan' => 'Halo'],
            ['nama' => 'Budi', 'kontak' => '081200000001', 'pesan' => str_repeat('c', 2001)],
        ];

        foreach ($kasusGagal as $index => $data) {
            try {
                Kontak::kirim($data, '203.0.113.'.(20 + $index));
                $this->fail("Input tidak valid pada kasus #{$index} harus ditolak.");
            } catch (KontenException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(0, PesanKontak::query()->count());

        $batasMaks = Kontak::kirim([
            'nama' => str_repeat('a', 100),
            'kontak' => str_repeat('b', 100),
            'pesan' => str_repeat('c', 2000),
        ], '203.0.113.50');

        $this->assertSame(100, mb_strlen($batasMaks->nama));
        $this->assertSame(100, mb_strlen($batasMaks->kontak));
        $this->assertSame(2000, mb_strlen($batasMaks->pesan));

        // Nama atau kontak berisi angka saja tetap diperlakukan sebagai string panjang karakter.
        $angkaTeks = Kontak::kirim([
            'nama' => '12345',
            'kontak' => '081200000001',
            'pesan' => '2026',
        ], '203.0.113.51');
        $this->assertSame('12345', $angkaTeks->nama);

        // Semua galat kolom dikembalikan dalam satu KontenException::galat tanpa melempar hanya kolom pertama.
        try {
            Kontak::kirim([
                'nama' => '',
                'kontak' => '',
                'pesan' => '',
            ], '203.0.113.52');
            $this->fail('Semua kolom kosong harus ditolak.');
        } catch (KontenException $e) {
            $this->assertNotNull($e->galat);
            $this->assertSame(['nama', 'kontak', 'pesan'], $e->galat->keys());
            $this->assertSame('Nama wajib diisi.', $e->galat->first('nama'));
            $this->assertSame('WhatsApp atau email wajib diisi.', $e->galat->first('kontak'));
            $this->assertSame('Pesan wajib diisi.', $e->galat->first('pesan'));
        }
    }

    public function test_batas_kirim_per_ip_dan_global_dengan_kunci_ip_dihash(): void
    {
        $ipSatu = '198.51.100.10';
        $ipDua = '198.51.100.11';
        $kunciIpSatu = 'kontak:ip:'.hash('sha256', $ipSatu);

        for ($i = 1; $i <= 3; $i++) {
            Kontak::kirim([
                'nama' => "Pengirim {$i}",
                'kontak' => '081200000001',
                'pesan' => "Pesan ke-{$i}.",
            ], $ipSatu);
        }

        // Kunci RateLimiter tidak menyimpan IP mentah secara polos.
        $this->assertSame(0, RateLimiter::attempts($ipSatu));
        $this->assertSame(0, RateLimiter::attempts('kontak:'.$ipSatu));
        $this->assertSame(3, RateLimiter::attempts($kunciIpSatu));
        $this->assertSame(3, RateLimiter::attempts('kontak:semua'));

        try {
            Kontak::kirim([
                'nama' => 'Pengirim 4',
                'kontak' => '081200000001',
                'pesan' => 'Pesan ke-4.',
            ], $ipSatu);
            $this->fail('Pesan ke-4 dari IP yang sama dalam 10 menit harus ditolak.');
        } catch (KontenException $e) {
            $this->assertSame('Terlalu banyak pesan. Coba lagi beberapa menit lagi.', $e->getMessage());
            $this->assertNull($e->galat);
        }

        // hit dijalankan sebelum memeriksa jumlah agar kiriman serentak tidak lolos; IP ditolak tidak menghabiskan kuota global.
        $this->assertSame(4, RateLimiter::attempts($kunciIpSatu));
        $this->assertSame(3, RateLimiter::attempts('kontak:semua'));

        // IP lain masih diizinkan.
        Kontak::kirim([
            'nama' => 'Pengirim IP Lain',
            'kontak' => '081200000002',
            'pesan' => 'Dari IP berbeda.',
        ], $ipDua);

        // Setelah 10 menit lewat, IP pertama bisa mengirim lagi.
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:11:00', 'Asia/Jakarta'));

        Kontak::kirim([
            'nama' => 'Pengirim Sesudah 10 Menit',
            'kontak' => '081200000001',
            'pesan' => 'Sudah lewat 10 menit.',
        ], $ipSatu);

        // Batas global: 200 pesan per jam untuk semua IP.
        Carbon::setTestNow(Carbon::parse('2026-11-25 12:00:00', 'Asia/Jakarta'));

        for ($i = 1; $i <= 200; $i++) {
            Kontak::kirim([
                'nama' => "Pengirim Global {$i}",
                'kontak' => '081200000099',
                'pesan' => "Pesan global {$i}.",
            ], '203.0.114.'.$i);
        }

        $this->assertSame(200, RateLimiter::attempts('kontak:semua'));

        try {
            Kontak::kirim([
                'nama' => 'Pengirim Global 201',
                'kontak' => '081200000099',
                'pesan' => 'Melebihi batas 200 per jam.',
            ], '203.0.114.250');
            $this->fail('Pesan ke-201 dalam 1 jam harus ditolak oleh batas global.');
        } catch (KontenException $e) {
            $this->assertSame('Terlalu banyak pesan. Coba lagi beberapa menit lagi.', $e->getMessage());
        }

        $this->assertSame(201, RateLimiter::attempts('kontak:semua'));

        Carbon::setTestNow(Carbon::parse('2026-11-25 13:01:00', 'Asia/Jakarta'));

        $setelahSatuJam = Kontak::kirim([
            'nama' => 'Pengirim Sesudah 1 Jam',
            'kontak' => '081200000099',
            'pesan' => 'Sudah lewat 1 jam.',
        ], '203.0.114.250');

        $this->assertSame('Pengirim Sesudah 1 Jam', $setelahSatuJam->nama);
    }

    public function test_halaman_kontak_menampilkan_form_jebakan_catatan_dan_info_profil(): void
    {
        $this->assertSame(url('/contact'), route('kontak'));

        // Kaki halaman dan Profil menautkan ke halaman Kontak.
        $this->get('/')
            ->assertOk()
            ->assertSee('href="'.route('kontak').'"', false);

        $this->get('/about')
            ->assertOk()
            ->assertSee('href="'.route('kontak').'"', false);

        // Bila nomor WA, email, dan peta belum diisi di ProfilMasjid, tombol/tautan tersebut tidak tampil.
        $kosong = $this->get(route('kontak'));
        $kosong->assertOk()
            ->assertSee('<title>Kontak — Masjid Bukit Palma</title>', false)
            ->assertSee('Nama')
            ->assertSee('WhatsApp atau email')
            ->assertSee('Pesan')
            ->assertSee('Pesan disimpan 1 tahun lalu dihapus otomatis.')
            ->assertSee('Jl. Bukit Palma, Citraland Utara, Pakal, Surabaya 60197')
            ->assertDontSee('WhatsApp Masjid')
            ->assertDontSee('https://wa.me/', false)
            ->assertDontSee('Petunjuk arah')
            ->assertDontSee('mailto:', false);

        $htmlKosong = $kosong->getContent();
        $this->assertMatchesRegularExpression(
            '/<div\b(?=[^>]*\bhidden\b)(?=[^>]*aria-hidden="true")[^>]*>.*?<input\b(?=[^>]*name="situs")(?=[^>]*tabindex="-1")(?=[^>]*autocomplete="off")[^>]*>.*?<\/div>/s',
            $htmlKosong,
        );
        $this->assertMatchesRegularExpression(
            '/<form\b[^>]*>.*?<a\b(?=[^>]*href="'.preg_quote(route('privasi'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Kebijakan Privasi\s*<\/a>.*?<button\b[^>]*type="submit"[^>]*>.*?Kirim Pesan.*?<\/button>.*?<\/form>/s',
            $htmlKosong,
        );

        // Bila data profil lengkap, alamat, email, peta, dan tombol WhatsApp Masjid tampil.
        Setting::put('profil', [
            'alamat' => 'Jl. Bukit Palma Blok E9 No. 1, Surabaya',
            'no_wa' => '0812-0000-0002',
            'email' => 'sekretariat@masjid.example',
            'tautan_peta' => 'https://maps.app.goo.gl/MasjidBukitPalma',
        ]);

        $lengkap = $this->get(route('kontak'));
        $lengkap->assertOk()
            ->assertSee('Jl. Bukit Palma Blok E9 No. 1, Surabaya')
            ->assertSee('WhatsApp Masjid')
            ->assertSee('href="https://wa.me/6281200000002"', false)
            ->assertSee('sekretariat@masjid.example')
            ->assertSee('href="mailto:sekretariat@masjid.example"', false)
            ->assertSee('Petunjuk arah')
            ->assertSee('href="https://maps.app.goo.gl/MasjidBukitPalma"', false);

        $htmlLengkap = $lengkap->getContent();
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="https:\/\/wa\.me\/6281200000002")(?=[^>]*target="_blank")(?=[^>]*rel="noopener noreferrer")[^>]*>.*?Chat di WhatsApp.*?tab baru.*?<\/a>/s',
            $htmlLengkap,
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="https:\/\/maps\.app\.goo\.gl\/MasjidBukitPalma")(?=[^>]*target="_blank")(?=[^>]*rel="noopener noreferrer")[^>]*>.*?Petunjuk arah.*?tab baru.*?<\/a>/s',
            $htmlLengkap,
        );
    }

    public function test_kirim_lewat_halaman_kontak_validasi_status_fokus_dan_jebakan(): void
    {
        // Validasi per kolom dan ringkasan saat kosong.
        $galatKosong = Livewire::test('pages::kontak')
            ->call('kirim')
            ->assertHasErrors(['nama', 'kontak', 'pesan'])
            ->assertSee('role="alert"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby=', false);

        $this->assertSame(0, PesanKontak::query()->count());
        $galatKosong->assertDontSee('Pesan terkirim');

        // Pesan terlalu panjang ditolak.
        Livewire::test('pages::kontak')
            ->set('nama', 'Budi Santoso')
            ->set('kontak', '081200000001')
            ->set('pesan', str_repeat('x', 2001))
            ->call('kirim')
            ->assertHasErrors(['pesan']);

        $this->assertSame(0, PesanKontak::query()->count());

        // Jebakan situs terisi → tampak berhasil, form kosong, tidak disimpan, dan tidak memakan jatah batas kirim.
        Livewire::test('pages::kontak')
            ->set('nama', 'Bot Pengirim')
            ->set('kontak', 'bot@example.test')
            ->set('pesan', 'Tawaran iklan.')
            ->set('situs', 'https://spam.example')
            ->call('kirim')
            ->assertHasNoErrors()
            ->assertSet('nama', '')
            ->assertSet('kontak', '')
            ->assertSet('pesan', '')
            ->assertSet('situs', '')
            ->assertSee('Pesan terkirim')
            ->assertSee('Pengurus akan membalas ke WhatsApp atau email yang Anda tulis.');

        $this->assertSame(0, PesanKontak::query()->count());

        // Kirim valid berhasil, status diumumkan + difokus, form kosong.
        Livewire::test('pages::kontak')
            ->set('nama', '  Siti Aminah  ')
            ->set('kontak', '  siti@example.test  ')
            ->set('pesan', '  Mohon info pendaftaran TPA anak.  ')
            ->call('kirim')
            ->assertHasNoErrors()
            ->assertSet('nama', '')
            ->assertSet('kontak', '')
            ->assertSet('pesan', '')
            ->assertSee('role="status"', false)
            ->assertSee('id="status-kontak"', false)
            ->assertSee('Pesan terkirim')
            ->assertSee('Pengurus akan membalas ke WhatsApp atau email yang Anda tulis.');

        $this->assertDatabaseHas('pesan_kontak', [
            'nama' => 'Siti Aminah',
            'kontak' => 'siti@example.test',
            'pesan' => 'Mohon info pendaftaran TPA anak.',
        ]);

        // Kiriman ke-2 dan ke-3 dari IP yang sama berhasil; ke-4 menampilkan galat batas kirim.
        for ($i = 2; $i <= 3; $i++) {
            Livewire::test('pages::kontak')
                ->set('nama', "Jamaah {$i}")
                ->set('kontak', '081200000003')
                ->set('pesan', "Pertanyaan {$i}.")
                ->call('kirim')
                ->assertHasNoErrors();
        }

        Livewire::test('pages::kontak')
            ->set('nama', 'Jamaah 4')
            ->set('kontak', '081200000003')
            ->set('pesan', 'Pertanyaan 4.')
            ->call('kirim')
            ->assertHasErrors(['form'])
            ->assertSee('Terlalu banyak pesan. Coba lagi beberapa menit lagi.');

        $this->assertSame(3, PesanKontak::query()->count());
    }

    public function test_ringkasan_galat_tampil_hanya_dua_atau_lebih_dan_kolom_salah_berborder_merah(): void
    {
        // Satu galat kolom: ringkasan #galat-kontak kosong, galat inline tampil, hanya kolom salah bertanda aria-invalid.
        $satuGalatPesan = Livewire::test('pages::kontak')
            ->set('nama', 'Budi Santoso')
            ->set('kontak', '081200000001')
            ->set('pesan', str_repeat('x', 2001))
            ->call('kirim')
            ->assertHasErrors(['pesan'])
            ->assertSee('Pesan paling banyak 2000 karakter.');

        $htmlPesanSalah = $satuGalatPesan->html();
        $isiGalatPesan = $this->ambilIsiGalatKontak($htmlPesanSalah);
        $this->assertSame('', trim(strip_tags($isiGalatPesan)));
        $this->assertStringNotContainsString('<ul', $isiGalatPesan);
        $this->assertStringNotContainsString('<p', $isiGalatPesan);
        $this->assertStringContainsString('kontak-isian', $this->ambilTagKolom($htmlPesanSalah, 'textarea', 'pesan'));
        $this->assertStringContainsString('aria-invalid="true"', $this->ambilTagKolom($htmlPesanSalah, 'textarea', 'pesan'));
        $this->assertStringNotContainsString('border-neutral-300', $this->ambilTagKolom($htmlPesanSalah, 'textarea', 'pesan'));
        $this->assertStringContainsString('kontak-isian', $this->ambilTagKolom($htmlPesanSalah, 'input', 'nama'));
        $this->assertStringNotContainsString('border-neutral-300', $this->ambilTagKolom($htmlPesanSalah, 'input', 'nama'));
        $this->assertStringNotContainsString('aria-invalid="true"', $this->ambilTagKolom($htmlPesanSalah, 'input', 'nama'));
        $this->assertStringContainsString('kontak-isian', $this->ambilTagKolom($htmlPesanSalah, 'input', 'kontak'));
        $this->assertStringNotContainsString('border-neutral-300', $this->ambilTagKolom($htmlPesanSalah, 'input', 'kontak'));
        $this->assertStringNotContainsString('aria-invalid="true"', $this->ambilTagKolom($htmlPesanSalah, 'input', 'kontak'));

        $satuGalatNama = Livewire::test('pages::kontak')
            ->set('nama', '')
            ->set('kontak', '081200000001')
            ->set('pesan', 'Pertanyaan singkat.')
            ->call('kirim')
            ->assertHasErrors(['nama']);

        $htmlNamaSalah = $satuGalatNama->html();
        $this->assertSame('', trim(strip_tags($this->ambilIsiGalatKontak($htmlNamaSalah))));
        $this->assertStringContainsString('kontak-isian', $this->ambilTagKolom($htmlNamaSalah, 'input', 'nama'));
        $this->assertStringContainsString('aria-invalid="true"', $this->ambilTagKolom($htmlNamaSalah, 'input', 'nama'));
        $this->assertStringNotContainsString('border-neutral-300', $this->ambilTagKolom($htmlNamaSalah, 'input', 'nama'));

        $satuGalatKontak = Livewire::test('pages::kontak')
            ->set('nama', 'Budi Santoso')
            ->set('kontak', '')
            ->set('pesan', 'Pertanyaan singkat.')
            ->call('kirim')
            ->assertHasErrors(['kontak']);

        $htmlKontakSalah = $satuGalatKontak->html();
        $this->assertSame('', trim(strip_tags($this->ambilIsiGalatKontak($htmlKontakSalah))));
        $this->assertStringContainsString('kontak-isian', $this->ambilTagKolom($htmlKontakSalah, 'input', 'kontak'));
        $this->assertStringContainsString('aria-invalid="true"', $this->ambilTagKolom($htmlKontakSalah, 'input', 'kontak'));
        $this->assertStringNotContainsString('border-neutral-300', $this->ambilTagKolom($htmlKontakSalah, 'input', 'kontak'));

        // Dua galat atau lebih: ringkasan tampil sebagai daftar dan kedua kolom salah bertanda aria-invalid.
        $duaGalat = Livewire::test('pages::kontak')
            ->set('nama', '')
            ->set('kontak', '')
            ->set('pesan', 'Pertanyaan singkat.')
            ->call('kirim')
            ->assertHasErrors(['nama', 'kontak']);

        $htmlDuaSalah = $duaGalat->html();
        $isiRingkasan = $this->ambilIsiGalatKontak($htmlDuaSalah);
        $this->assertStringContainsString('<ul', $isiRingkasan);
        $this->assertStringContainsString('Nama wajib diisi.', $isiRingkasan);
        $this->assertStringContainsString('WhatsApp atau email wajib diisi.', $isiRingkasan);
        $this->assertStringContainsString('aria-invalid="true"', $this->ambilTagKolom($htmlDuaSalah, 'input', 'nama'));
        $this->assertStringContainsString('aria-invalid="true"', $this->ambilTagKolom($htmlDuaSalah, 'input', 'kontak'));
        $this->assertStringContainsString('kontak-isian', $this->ambilTagKolom($htmlDuaSalah, 'textarea', 'pesan'));
        $this->assertStringNotContainsString('aria-invalid="true"', $this->ambilTagKolom($htmlDuaSalah, 'textarea', 'pesan'));
    }

    public function test_prune_pesan_lebih_dari_satu_tahun_dan_jadwal_harian(): void
    {
        $lamaSekali = new PesanKontak([
            'nama' => 'Pengirim Lama',
            'kontak' => '081200000010',
            'pesan' => 'Pesan lebih dari satu tahun.',
        ]);
        $lamaSekali->created_at = Carbon::parse('2025-11-24 09:59:59', 'Asia/Jakarta');
        $lamaSekali->updated_at = $lamaSekali->created_at;
        $lamaSekali->save();

        $tepatSatuTahun = new PesanKontak([
            'nama' => 'Pengirim Tepat Setahun',
            'kontak' => '081200000011',
            'pesan' => 'Pesan tepat satu tahun.',
        ]);
        $tepatSatuTahun->created_at = Carbon::parse('2025-11-25 10:00:00', 'Asia/Jakarta');
        $tepatSatuTahun->updated_at = $tepatSatuTahun->created_at;
        $tepatSatuTahun->save();

        $baru = new PesanKontak([
            'nama' => 'Pengirim Baru',
            'kontak' => '081200000012',
            'pesan' => 'Pesan enam bulan lalu.',
        ]);
        $baru->created_at = Carbon::parse('2026-05-25 10:00:00', 'Asia/Jakarta');
        $baru->updated_at = $baru->created_at;
        $baru->save();

        $this->artisan('model:prune', [
            '--model' => [PesanKontak::class],
        ])->assertSuccessful();

        $this->assertDatabaseMissing('pesan_kontak', ['id' => $lamaSekali->id]);
        $this->assertDatabaseHas('pesan_kontak', ['id' => $tepatSatuTahun->id]);
        $this->assertDatabaseHas('pesan_kontak', ['id' => $baru->id]);

        $jadwal = collect(app(Schedule::class)->events())->first(
            fn ($event): bool => str_contains((string) $event->command, 'model:prune')
                && str_contains((string) $event->command, 'PesanKontak'),
        );

        $this->assertNotNull($jadwal);
        $this->assertSame('0 0 * * *', $jadwal->expression);
    }

    public function test_panel_pesan_kontak_sekretariat_pimpinan_lencana_dibaca_pada_dan_xss(): void
    {
        $this->assertSame('Konten', PesanKontakResource::getNavigationGroup());
        $this->assertSame('Pesan Kontak', PesanKontakResource::getNavigationLabel());
        $this->assertSame('Pesan Kontak', PesanKontakResource::getModelLabel());
        $this->assertSame('Pesan Kontak', PesanKontakResource::getPluralModelLabel());
        $this->assertSame('messages', PesanKontakResource::getSlug());
        $this->assertArrayHasKey('index', PesanKontakResource::getPages());
        $this->assertArrayHasKey('view', PesanKontakResource::getPages());
        $this->assertArrayNotHasKey('create', PesanKontakResource::getPages());
        $this->assertArrayNotHasKey('edit', PesanKontakResource::getPages());
        $this->assertNull(PesanKontakResource::getNavigationBadge());

        $pesanXss = PesanKontak::create([
            'nama' => 'Pengirim <b>Uji</b>',
            'kontak' => 'pengirim@example.test',
            'pesan' => "<script>alert(1)</script><img src=\"x\" onerror=\"alert(2)\">\nBaris kedua teks polos.",
        ]);

        $pesanKedua = PesanKontak::create([
            'nama' => 'Ahmad Warga',
            'kontak' => '081200000020',
            'pesan' => 'Usulan kegiatan Ramadhan.',
        ]);

        $this->assertSame('2', PesanKontakResource::getNavigationBadge());

        // Policy: tidak ada yang bisa membuat atau mengubah; hanya Sekretariat yang bisa menghapus dan menandai dibaca.
        $this->assertFalse(Gate::forUser($this->sekretariat)->allows('create', PesanKontak::class));
        $this->assertFalse(Gate::forUser($this->sekretariat)->allows('update', $pesanXss));
        $this->assertTrue(Gate::forUser($this->sekretariat)->allows('delete', $pesanXss));
        $this->assertTrue(Gate::forUser($this->sekretariat)->allows('tandaiDibaca', $pesanXss));
        $this->assertFalse(Gate::forUser($this->sekretariat)->allows('deleteAny', PesanKontak::class));
        $this->assertFalse(Gate::forUser($this->pimpinan)->allows('create', PesanKontak::class));
        $this->assertFalse(Gate::forUser($this->pimpinan)->allows('update', $pesanXss));
        $this->assertFalse(Gate::forUser($this->pimpinan)->allows('delete', $pesanXss));
        $this->assertFalse(Gate::forUser($this->pimpinan)->allows('tandaiDibaca', $pesanXss));

        try {
            $pesanXss->tandaiDibaca($this->pimpinan);
            $this->fail('Pimpinan tidak boleh memanggil tandaiDibaca secara langsung.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        $this->assertNull($pesanXss->fresh()->dibaca_pada);

        // Pimpinan bisa melihat daftar dan detail, tetapi tidak mengisi dibaca_pada dan tidak bisa menghapus.
        $this->actingAs($this->pimpinan)
            ->get(PesanKontakResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Pesan Kontak');

        $responPimpinan = $this->actingAs($this->pimpinan)
            ->get(PesanKontakResource::getUrl('view', ['record' => $pesanXss]));

        $responPimpinan->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('Baris kedua teks polos.')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src="x" onerror="alert(2)">', false);

        $this->assertNull($pesanXss->fresh()->dibaca_pada);
        $this->assertSame('2', PesanKontakResource::getNavigationBadge());

        $komponenPimpinanList = Livewire::actingAs($this->pimpinan)
            ->test(ListPesanKontak::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$pesanXss, $pesanKedua])
            ->assertActionHidden(TestAction::make('delete')->table($pesanXss));

        try {
            $komponenPimpinanList->call('mountAction', 'delete', [], [
                'table' => true,
                'recordKey' => (string) $pesanXss->getKey(),
            ]);
        } catch (AuthorizationException) {
        }

        $this->assertSame([], $komponenPimpinanList->get('mountedActions'));

        Livewire::actingAs($this->pimpinan)
            ->test(ViewPesanKontak::class, ['record' => $pesanXss->getRouteKey()])
            ->assertOk()
            ->assertActionHidden('delete');

        $this->assertNull($pesanXss->fresh()->dibaca_pada);

        // Sekretariat melihat daftar dan isi pesan sebagai teks polos (XSS di-escape).
        Livewire::actingAs($this->sekretariat)
            ->test(ListPesanKontak::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$pesanXss, $pesanKedua])
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src="x" onerror="alert(2)">', false);

        // Membuka pesan sebagai Sekretariat mengisi dibaca_pada dan mengurangi lencana.
        $responSekretariat = $this->actingAs($this->sekretariat)
            ->get(PesanKontakResource::getUrl('view', ['record' => $pesanXss]));

        $responSekretariat->assertOk()
            ->assertSee('Pengirim &lt;b&gt;Uji&lt;/b&gt;', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('Baris kedua teks polos.')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src="x" onerror="alert(2)">', false)
            ->assertDontSee('<b>Uji</b>', false);

        $waktuBacaPertama = $pesanXss->fresh()->dibaca_pada;
        $this->assertNotNull($waktuBacaPertama);
        $this->assertSame('2026-11-25 10:00:00', $waktuBacaPertama->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'));
        $this->assertSame('1', PesanKontakResource::getNavigationBadge());

        // Membuka ulang di waktu berbeda mempertahankan dibaca_pada pertama.
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:15:00', 'Asia/Jakarta'));

        Livewire::actingAs($this->sekretariat)
            ->test(ViewPesanKontak::class, ['record' => $pesanXss->getRouteKey()])
            ->assertOk();

        $this->assertSame(
            $waktuBacaPertama->format('Y-m-d H:i:s'),
            $pesanXss->fresh()->dibaca_pada?->format('Y-m-d H:i:s'),
        );

        // Sekretariat menghapus dari halaman View dan dari Tabel (lencana menjadi null saat semua terhapus/terbaca).
        Livewire::actingAs($this->sekretariat)
            ->test(ViewPesanKontak::class, ['record' => $pesanXss->getRouteKey()])
            ->mountAction('delete')
            ->callMountedAction()
            ->assertNotified()
            ->assertRedirect();

        $this->assertDatabaseMissing('pesan_kontak', ['id' => $pesanXss->id]);
        $this->assertSame('1', PesanKontakResource::getNavigationBadge());

        Livewire::actingAs($this->sekretariat)
            ->test(ListPesanKontak::class)
            ->mountAction(TestAction::make('delete')->table($pesanKedua))
            ->callMountedAction()
            ->assertNotified();

        $this->assertDatabaseMissing('pesan_kontak', ['id' => $pesanKedua->id]);
        $this->assertNull(PesanKontakResource::getNavigationBadge());
    }

    public function test_peran_lain_dan_jamaah_403_di_panel_pesan_kontak(): void
    {
        $pesan = PesanKontak::create([
            'nama' => 'Pengirim Rahasia',
            'kontak' => '081200000030',
            'pesan' => 'Isi pesan pribadi.',
        ]);

        $penggunaDitolak = [
            User::factory()->withRoles(Role::Publikasi)->create(),
            User::factory()->withRoles(Role::Admin)->create(),
            User::factory()->withRoles(Role::Bendahara)->create(),
            User::factory()->withRoles(Role::StafKeuangan)->create(),
            User::factory()->withRoles(Role::PanitiaZakat)->create(),
            User::factory()->withRoles(Role::DataJamaah)->create(),
            User::factory()->withRoles(Role::Inventaris)->create(),
            User::factory()->create(),
        ];

        foreach ($penggunaDitolak as $pengguna) {
            $this->assertFalse(Gate::forUser($pengguna)->allows('tandaiDibaca', $pesan));

            try {
                $pesan->tandaiDibaca($pengguna);
                $this->fail('Pengguna tanpa hak tidak boleh memanggil tandaiDibaca.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }

            $this->actingAs($pengguna)
                ->get(PesanKontakResource::getUrl('index'))
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->get(PesanKontakResource::getUrl('view', ['record' => $pesan]))
                ->assertForbidden();

            Livewire::actingAs($pengguna)->test(ListPesanKontak::class)->assertForbidden();
            Livewire::actingAs($pengguna)->test(ViewPesanKontak::class, ['record' => $pesan->getRouteKey()])->assertForbidden();
        }

        // Bila Gate menolak tandaiDibaca, pemanggilan langsung oleh Sekretariat juga ditolak.
        $tolakTandaiDibaca = true;
        Gate::before(function (User $user, string $ability) use (&$tolakTandaiDibaca): ?bool {
            return $tolakTandaiDibaca && $ability === 'tandaiDibaca' ? false : null;
        });

        try {
            try {
                $pesan->tandaiDibaca($this->sekretariat);
                $this->fail('PesanKontak::tandaiDibaca harus melalui Gate::forUser($oleh)->authorize.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }

            $this->assertNull($pesan->fresh()->dibaca_pada);
        } finally {
            $tolakTandaiDibaca = false;
        }
    }

    public function test_tautan_balas_email(): void
    {
        $pesan = new PesanKontak([
            'nama' => 'Ahmad Contoh',
            'kontak' => 'jamaah@contoh.test',
            'pesan' => 'Assalamualaikum.',
        ]);

        $this->assertSame('mailto:jamaah@contoh.test', $pesan->tautanBalas());
    }

    public function test_tautan_balas_email_dengan_parameter_mailto_tidak_ditautkan(): void
    {
        foreach (['a?cc=lain@contoh.test', 'a&b@contoh.test', 'a%3Fcc@contoh.test', 'a=b@contoh.test', 'a#b@contoh.test'] as $kontak) {
            $pesan = new PesanKontak([
                'nama' => 'Ahmad Contoh',
                'kontak' => $kontak,
                'pesan' => 'Assalamualaikum.',
            ]);

            $this->assertNull($pesan->tautanBalas(), $kontak);
        }
    }

    public function test_tautan_balas_wa(): void
    {
        $lokal = new PesanKontak([
            'nama' => 'Ahmad Contoh',
            'kontak' => '0812-3456-7890',
            'pesan' => 'Assalamualaikum.',
        ]);
        $luarNegeri = new PesanKontak([
            'nama' => 'Budi Contoh',
            'kontak' => '+65 8123 4567',
            'pesan' => 'Assalamualaikum.',
        ]);

        $this->assertSame('https://wa.me/6281234567890', $lokal->tautanBalas());
        $this->assertSame('https://wa.me/6581234567', $luarNegeri->tautanBalas());
    }

    public function test_tautan_balas_tidak_dikenali(): void
    {
        $tidakDikenali = new PesanKontak([
            'nama' => 'Ahmad Contoh',
            'kontak' => 'hubungi saya di masjid',
            'pesan' => 'Assalamualaikum.',
        ]);
        $kosong = new PesanKontak([
            'nama' => 'Ahmad Contoh',
            'kontak' => '   ',
            'pesan' => 'Assalamualaikum.',
        ]);

        $this->assertNull($tidakDikenali->tautanBalas());
        $this->assertNull($kosong->tautanBalas());
    }

    public function test_kolom_kontak_berupa_tautan(): void
    {
        $pesanWa = PesanKontak::create([
            'nama' => 'Ahmad Contoh',
            'kontak' => '081234567890',
            'pesan' => 'Mohon info jadwal sholat.',
        ]);
        $pesanEmail = PesanKontak::create([
            'nama' => 'Budi Contoh',
            'kontak' => 'jamaah@contoh.test',
            'pesan' => 'Mohon info kajian.',
        ]);
        $pesanPolos = PesanKontak::create([
            'nama' => 'Siti Contoh',
            'kontak' => 'hubungi saya di masjid',
            'pesan' => 'Mohon info pendaftaran TPA.',
        ]);

        Livewire::actingAs($this->sekretariat)
            ->test(ListPesanKontak::class)
            ->assertOk()
            ->assertSee('href="https://wa.me/6281234567890"', false)
            ->assertSee('href="mailto:jamaah@contoh.test"', false)
            ->assertTableColumnExists('kontak', fn (TextColumn $column): bool => $column->shouldOpenUrlInNewTab(), $pesanWa)
            ->assertTableColumnExists('pesan', fn (TextColumn $column): bool => $column->getVisibleFrom() === 'md', $pesanWa);

        Livewire::actingAs($this->sekretariat)
            ->test(ViewPesanKontak::class, ['record' => $pesanWa->getRouteKey()])
            ->assertOk()
            ->assertSee('href="https://wa.me/6281234567890"', false)
            ->assertSee('target="_blank"', false);

        Livewire::actingAs($this->sekretariat)
            ->test(ViewPesanKontak::class, ['record' => $pesanEmail->getRouteKey()])
            ->assertOk()
            ->assertSee('href="mailto:jamaah@contoh.test"', false)
            ->assertSee('target="_blank"', false);

        Livewire::actingAs($this->sekretariat)
            ->test(ViewPesanKontak::class, ['record' => $pesanPolos->getRouteKey()])
            ->assertOk()
            ->assertSee('hubungi saya di masjid')
            ->assertDontSee('https://wa.me/', false)
            ->assertDontSee('mailto:', false);
    }

    public function test_login_lengkap_hanya_pesan(): void
    {
        $pengguna = User::factory()->tanpaDataDiri()->create([
            'name' => 'Akun Google Lain',
        ]);
        Jamaah::factory()->create([
            'user_id' => $pengguna->id,
            'nama' => 'Nama Contoh',
            'no_wa' => '6281234567890',
        ]);

        $respon = $this->actingAs($pengguna)->get(route('kontak'));
        $respon->assertOk()
            ->assertSeeText('Dikirim atas nama Nama Contoh · 6281234567890')
            ->assertSee('Ubah di Akun')
            ->assertSee('Pesan')
            ->assertDontSee('WhatsApp atau email');

        $html = $respon->getContent();
        $this->assertDoesNotMatchRegularExpression('/<input\b[^>]*name="nama"/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input\b[^>]*name="kontak"/', $html);
        $this->assertMatchesRegularExpression('/<textarea\b[^>]*name="pesan"/', $html);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(Akun::getUrl(), '/').'")(?![^>]*wire:navigate)[^>]*>\s*Ubah di Akun\s*<\/a>/',
            $html,
        );

        // Validasi hanya pada kolom pesan; nama dan kontak tidak diminta.
        Livewire::actingAs($pengguna)
            ->test('pages::kontak')
            ->call('kirim')
            ->assertHasErrors(['pesan'])
            ->assertHasNoErrors(['nama', 'kontak']);

        // Honeypot tetap mencegah penyimpanan dan tidak menghabiskan jatah batas kirim.
        Livewire::actingAs($pengguna)
            ->test('pages::kontak')
            ->set('pesan', 'Iklan spam.')
            ->set('situs', 'https://spam.example')
            ->call('kirim')
            ->assertHasNoErrors()
            ->assertSet('pesan', '')
            ->assertSee('Pesan terkirim')
            ->assertSee('Pengurus akan membalas ke WhatsApp atau email yang Anda tulis.');

        $this->assertSame(0, PesanKontak::query()->count());

        // Isian nama dan kontak dari klien diabaikan; data diambil dari Jamaah akun.
        Livewire::actingAs($pengguna)
            ->test('pages::kontak')
            ->set('nama', 'Nama Palsu')
            ->set('kontak', '089999999999')
            ->set('pesan', '  Mohon info kegiatan akhir pekan.  ')
            ->call('kirim')
            ->assertHasNoErrors()
            ->assertSet('pesan', '')
            ->assertSee('Pesan terkirim')
            ->assertSee('Pengurus akan membalas ke WhatsApp atau email yang Anda tulis.');

        $pesan = PesanKontak::query()->firstOrFail();
        $this->assertSame($pengguna->id, $pesan->user_id);
        $this->assertSame('Nama Contoh', $pesan->nama);
        $this->assertSame('6281234567890', $pesan->kontak);
        $this->assertSame('Mohon info kegiatan akhir pekan.', $pesan->pesan);
        $this->assertTrue($pesan->user->is($pengguna));

        // Batas kirim per IP tetap berlaku untuk akun login lengkap.
        for ($i = 2; $i <= 3; $i++) {
            Livewire::actingAs($pengguna)
                ->test('pages::kontak')
                ->set('pesan', "Pesan akun {$i}.")
                ->call('kirim')
                ->assertHasNoErrors();
        }

        Livewire::actingAs($pengguna)
            ->test('pages::kontak')
            ->set('pesan', 'Pesan akun ke-4.')
            ->call('kirim')
            ->assertHasErrors(['form'])
            ->assertSee('Terlalu banyak pesan. Coba lagi beberapa menit lagi.');

        $this->assertSame(3, PesanKontak::query()->count());

        // Pemanggilan layanan langsung juga memakai data Jamaah akun.
        $langsung = Kontak::kirim([
            'nama' => 'Nama Klien',
            'kontak' => 'klien@contoh.test',
            'pesan' => 'Pesan langsung lewat layanan.',
        ], '203.0.113.80', $pengguna);

        $this->assertSame($pengguna->id, $langsung->user_id);
        $this->assertSame('Nama Contoh', $langsung->nama);
        $this->assertSame('6281234567890', $langsung->kontak);
    }

    public function test_login_belum_lengkap_form_lengkap(): void
    {
        $tanpaJamaah = User::factory()->tanpaDataDiri()->create([
            'name' => 'Akun Tanpa Data Diri',
        ]);

        $responTanpaJamaah = $this->actingAs($tanpaJamaah)->get(route('kontak'));
        $responTanpaJamaah->assertOk()
            ->assertDontSee('Dikirim atas nama')
            ->assertDontSee('Ubah di Akun');

        $htmlTanpaJamaah = $responTanpaJamaah->getContent();
        $this->assertMatchesRegularExpression('/<input\b[^>]*name="nama"/', $htmlTanpaJamaah);
        $this->assertMatchesRegularExpression('/<input\b[^>]*name="kontak"/', $htmlTanpaJamaah);
        $this->assertMatchesRegularExpression('/<textarea\b[^>]*name="pesan"/', $htmlTanpaJamaah);

        Livewire::actingAs($tanpaJamaah)
            ->test('pages::kontak')
            ->set('nama', 'Pengirim Tanpa Data Diri')
            ->set('kontak', '081200000044')
            ->set('pesan', 'Pesan sebelum melengkapi Data Diri.')
            ->call('kirim')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('pesan_kontak', [
            'user_id' => null,
            'nama' => 'Pengirim Tanpa Data Diri',
            'kontak' => '081200000044',
            'pesan' => 'Pesan sebelum melengkapi Data Diri.',
        ]);

        $sebagian = User::factory()->tanpaDataDiri()->create([
            'name' => 'Akun Sebagian',
        ]);
        Jamaah::create([
            'user_id' => $sebagian->id,
            'nama' => 'Nama Sebagian',
            'no_wa' => null,
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => null,
        ]);

        $responSebagian = $this->actingAs($sebagian)->get(route('kontak'));
        $responSebagian->assertOk()
            ->assertDontSee('Dikirim atas nama')
            ->assertDontSee('Ubah di Akun');

        $htmlSebagian = $responSebagian->getContent();
        $this->assertMatchesRegularExpression('/<input\b[^>]*name="nama"/', $htmlSebagian);
        $this->assertMatchesRegularExpression('/<input\b[^>]*name="kontak"/', $htmlSebagian);

        $pesanSebagian = Kontak::kirim([
            'nama' => 'Nama Sebagian Form',
            'kontak' => 'sebagian@contoh.test',
            'pesan' => 'Pesan dengan data diri belum lengkap.',
        ], '203.0.113.81', $sebagian);

        $this->assertNull($pesanSebagian->user_id);
        $this->assertSame('Nama Sebagian Form', $pesanSebagian->nama);
        $this->assertSame('sebagian@contoh.test', $pesanSebagian->kontak);
    }

    public function test_tamu_form_lengkap(): void
    {
        $this->assertGuest();

        $respon = $this->get(route('kontak'));
        $respon->assertOk()
            ->assertDontSee('Dikirim atas nama')
            ->assertDontSee('Ubah di Akun');

        $html = $respon->getContent();
        $this->assertMatchesRegularExpression('/<input\b[^>]*name="nama"/', $html);
        $this->assertMatchesRegularExpression('/<input\b[^>]*name="kontak"/', $html);
        $this->assertMatchesRegularExpression('/<textarea\b[^>]*name="pesan"/', $html);

        Livewire::test('pages::kontak')
            ->set('nama', 'Tamu Masjid')
            ->set('kontak', 'tamu@contoh.test')
            ->set('pesan', 'Pertanyaan dari tamu.')
            ->call('kirim')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('pesan_kontak', [
            'user_id' => null,
            'nama' => 'Tamu Masjid',
            'kontak' => 'tamu@contoh.test',
            'pesan' => 'Pertanyaan dari tamu.',
        ]);
    }

    public function test_pesan_dari_akun_ditandai_di_dasbor(): void
    {
        $this->assertContains('user_id', Schema::getColumnListing('pesan_kontak'));

        $pengguna = User::factory()->tanpaDataDiri()->create([
            'name' => 'Akun Pengirim',
        ]);
        Jamaah::factory()->create([
            'user_id' => $pengguna->id,
            'nama' => 'Nama Contoh',
            'no_wa' => '6281234567890',
        ]);

        $pesanAkun = PesanKontak::create([
            'user_id' => $pengguna->id,
            'nama' => 'Nama Contoh',
            'kontak' => '6281234567890',
            'pesan' => 'Pesan dari akun terdaftar.',
        ]);

        $pesanTamu = PesanKontak::create([
            'nama' => 'Tamu Polos',
            'kontak' => '081200000055',
            'pesan' => 'Pesan dari tamu biasa.',
        ]);

        $this->actingAs($this->sekretariat)
            ->get(PesanKontakResource::getUrl('view', ['record' => $pesanAkun]))
            ->assertOk()
            ->assertSee('Dikirim dari akun terdaftar');

        $this->actingAs($this->sekretariat)
            ->get(PesanKontakResource::getUrl('view', ['record' => $pesanTamu]))
            ->assertOk()
            ->assertDontSee('Dikirim dari akun terdaftar');

        Livewire::actingAs($this->sekretariat)
            ->test(ListPesanKontak::class)
            ->assertOk()
            ->assertSee('Dikirim dari akun terdaftar');

        // Menghapus akun mengosongkan user_id tanpa menghapus pesan.
        $pengguna->delete();
        $pesanAkun->refresh();
        $this->assertNull($pesanAkun->user_id);

        $this->actingAs($this->sekretariat)
            ->get(PesanKontakResource::getUrl('view', ['record' => $pesanAkun]))
            ->assertOk()
            ->assertDontSee('Dikirim dari akun terdaftar');
    }

    private function ambilIsiGalatKontak(string $html): string
    {
        $cocok = [];
        $this->assertSame(
            1,
            preg_match('/<div\b[^>]*\bid="galat-kontak"[^>]*>(.*?)<\/div>/s', $html, $cocok),
            'Elemen #galat-kontak tidak ditemukan.',
        );

        return $cocok[1];
    }

    private function ambilTagKolom(string $html, string $tag, string $id): string
    {
        $cocok = [];
        $this->assertSame(
            1,
            preg_match('/<'.preg_quote($tag, '/').'\b[^>]*\bid="'.preg_quote($id, '/').'"[^>]*>/s', $html, $cocok),
            "Elemen {$tag}#{$id} tidak ditemukan.",
        );

        return $cocok[0];
    }
}

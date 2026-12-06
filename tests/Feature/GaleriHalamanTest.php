<?php

namespace Tests\Feature;

use App\Models\Kabar;
use App\Models\Kegiatan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class GaleriHalamanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_24_per_halaman_dan_urutan_gabungan(): void
    {
        $dasar = Carbon::parse('2026-10-01 08:00:00', 'Asia/Jakarta');
        $daftarKegiatan = [];
        $daftarKabar = [];

        for ($i = 1; $i <= 30; $i++) {
            $jamKegiatan = $i >= 29 ? 59 : ($i * 2) - 1;
            Carbon::setTestNow($dasar->copy()->addHours($jamKegiatan));
            $daftarKegiatan[$i] = Kegiatan::factory()->create([
                'judul' => sprintf('Album Kegiatan %02d', $i),
                'tautan_album' => 'https://photos.app.goo.gl/kegiatan-'.$i,
                'tampil' => true,
            ]);

            $jamKabar = $i >= 29 ? 60 : $i * 2;
            Carbon::setTestNow($dasar->copy()->addHours($jamKabar));
            $daftarKabar[$i] = Kabar::factory()->create([
                'judul' => sprintf('Album Kabar %02d', $i),
                'tautan_album' => 'https://drive.google.com/drive/folders/kabar-'.$i,
                'tampil' => true,
            ]);
        }

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $urutanDiharapkan = [
            'kabar-'.$daftarKabar[30]->id,
            'kabar-'.$daftarKabar[29]->id,
            'kegiatan-'.$daftarKegiatan[30]->id,
            'kegiatan-'.$daftarKegiatan[29]->id,
        ];

        for ($i = 28; $i >= 1; $i--) {
            $urutanDiharapkan[] = 'kabar-'.$daftarKabar[$i]->id;
            $urutanDiharapkan[] = 'kegiatan-'.$daftarKegiatan[$i]->id;
        }

        $komponen = Livewire::test('pages::galeri');
        $halamanSatu = $komponen->instance()->daftarAlbum;

        $this->assertInstanceOf(LengthAwarePaginator::class, $halamanSatu);
        $this->assertCount(24, $halamanSatu);
        $this->assertSame(60, $halamanSatu->total());
        $this->assertSame(3, $halamanSatu->lastPage());
        $this->assertSame(1, $halamanSatu->currentPage());
        $this->assertSame(
            array_slice($urutanDiharapkan, 0, 24),
            array_column($halamanSatu->items(), 'kunci'),
        );

        $komponen->call('nextPage');
        $komponen->assertJs("document.getElementById('galeri-heading')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })");
        $halamanDua = $komponen->instance()->daftarAlbum;

        $this->assertSame(2, $halamanDua->currentPage());
        $this->assertCount(24, $halamanDua);
        $this->assertSame(
            array_slice($urutanDiharapkan, 24, 24),
            array_column($halamanDua->items(), 'kunci'),
        );

        $komponen->call('nextPage');
        $halamanTiga = $komponen->instance()->daftarAlbum;

        $this->assertSame(3, $halamanTiga->currentPage());
        $this->assertCount(12, $halamanTiga);
        $this->assertSame(
            array_slice($urutanDiharapkan, 48, 12),
            array_column($halamanTiga->items(), 'kunci'),
        );

        Carbon::setTestNow($dasar->copy()->subHour());
        $keEnamPuluhSatu = Kegiatan::factory()->create([
            'judul' => 'Album Tertua Ke-61',
            'tautan_album' => 'https://photos.app.goo.gl/kegiatan-61',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $halamanTigaPenuh = Livewire::withQueryParams(['page' => 3])
            ->test('pages::galeri')
            ->instance()
            ->daftarAlbum;

        $this->assertSame(61, $halamanTigaPenuh->total());
        $this->assertSame(3, $halamanTigaPenuh->lastPage());
        $this->assertCount(13, $halamanTigaPenuh);
        $this->assertSame('kegiatan-'.$keEnamPuluhSatu->id, $halamanTigaPenuh->items()[12]['kunci']);
    }

    public function test_halaman_di_luar_batas_jatuh_ke_halaman_terakhir(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            Kegiatan::factory()->create([
                'judul' => 'Album Kegiatan '.$i,
                'tautan_album' => 'https://photos.app.goo.gl/batas-k-'.$i,
                'tampil' => true,
            ]);
        }

        for ($i = 1; $i <= 2; $i++) {
            Kabar::factory()->create([
                'judul' => 'Album Kabar '.$i,
                'tautan_album' => 'https://drive.google.com/drive/folders/batas-b-'.$i,
                'tampil' => true,
            ]);
        }

        $daftar = Livewire::withQueryParams(['page' => 9])
            ->test('pages::galeri')
            ->instance()
            ->daftarAlbum;

        $this->assertInstanceOf(LengthAwarePaginator::class, $daftar);
        $this->assertSame(1, $daftar->currentPage());
        $this->assertSame(1, $daftar->lastPage());
        $this->assertSame(5, $daftar->total());
        $this->assertCount(5, $daftar);

        for ($i = 4; $i <= 23; $i++) {
            Kegiatan::factory()->create([
                'judul' => 'Album Kegiatan '.$i,
                'tautan_album' => 'https://photos.app.goo.gl/batas-k-'.$i,
                'tampil' => true,
            ]);
        }

        $komponen = Livewire::withQueryParams(['page' => 9])->test('pages::galeri');
        $halamanAkhir = $komponen->instance()->daftarAlbum;

        $this->assertSame(2, $halamanAkhir->currentPage());
        $this->assertSame(2, $halamanAkhir->lastPage());
        $this->assertSame(25, $halamanAkhir->total());
        $this->assertCount(1, $halamanAkhir);

        $komponen->call('previousPage');
        $halamanSebelumnya = $komponen->instance()->daftarAlbum;

        $this->assertSame(1, $halamanSebelumnya->currentPage());
        $this->assertCount(24, $halamanSebelumnya);
    }

    public function test_bulan_indonesia(): void
    {
        Storage::fake('local');

        $pathSampul = UploadedFile::fake()->image('sampul.png', 800, 1000)->store('kegiatan', 'local');

        Carbon::setTestNow(Carbon::parse('2026-08-15 10:00:00', 'Asia/Jakarta'));
        $kegiatanAgustus = Kegiatan::factory()->create([
            'judul' => 'Lomba Kemerdekaan',
            'gambar' => $pathSampul,
            'tautan_album' => 'https://photos.app.goo.gl/agustus',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-31 17:30:00', 'UTC'));
        $kabarBatasUtc = Kabar::factory()->create([
            'judul' => 'Kabar Awal November WIB',
            'gambar' => null,
            'tautan_album' => 'https://drive.google.com/drive/folders/november-utc',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-03 23:30:00', 'Asia/Jakarta'));
        $kabarNovember = Kabar::factory()->create([
            'judul' => 'Kabar Malam November',
            'gambar' => null,
            'tautan_album' => 'https://drive.google.com/drive/folders/november-wib',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $daftar = Livewire::test('pages::galeri')->instance()->daftarAlbum;

        $this->assertInstanceOf(LengthAwarePaginator::class, $daftar);
        $this->assertSame([
            [
                'kunci' => 'kabar-'.$kabarNovember->id,
                'judul' => 'Kabar Malam November',
                'url_gambar' => null,
                'tautan_album' => 'https://drive.google.com/drive/folders/november-wib',
                'bulan' => 'November 2026',
                'bulan_iso' => '2026-11',
            ],
            [
                'kunci' => 'kabar-'.$kabarBatasUtc->id,
                'judul' => 'Kabar Awal November WIB',
                'url_gambar' => null,
                'tautan_album' => 'https://drive.google.com/drive/folders/november-utc',
                'bulan' => 'November 2026',
                'bulan_iso' => '2026-11',
            ],
            [
                'kunci' => 'kegiatan-'.$kegiatanAgustus->id,
                'judul' => 'Lomba Kemerdekaan',
                'url_gambar' => $kegiatanAgustus->urlGambar(),
                'tautan_album' => 'https://photos.app.goo.gl/agustus',
                'bulan' => 'Agustus 2026',
                'bulan_iso' => '2026-08',
            ],
        ], $daftar->items());
    }

    public function test_syarat_album_tetap(): void
    {
        Kegiatan::factory()->create([
            'judul' => 'Kegiatan Tersembunyi',
            'tautan_album' => 'https://photos.app.goo.gl/sembunyi-k',
            'tampil' => false,
        ]);

        Kabar::factory()->create([
            'judul' => 'Kabar Tersembunyi',
            'tautan_album' => 'https://drive.google.com/drive/folders/sembunyi-b',
            'tampil' => false,
        ]);

        Kegiatan::factory()->create([
            'judul' => 'Kegiatan Tanpa Album',
            'tautan_album' => null,
            'tampil' => true,
        ]);

        Kegiatan::factory()->create([
            'judul' => 'Kegiatan Tautan Kosong',
            'tautan_album' => '',
            'tampil' => true,
        ]);

        Kabar::factory()->create([
            'judul' => 'Kabar Tautan Spasi',
            'tautan_album' => '   ',
            'tampil' => true,
        ]);

        Kegiatan::factory()->create([
            'judul' => 'Kegiatan Http Biasa',
            'tautan_album' => 'http://photos.app.goo.gl/tidak-aman',
            'tampil' => true,
        ]);

        Kabar::factory()->create([
            'judul' => 'Kabar Http Biasa',
            'tautan_album' => 'http://drive.google.com/drive/folders/tidak-aman',
            'tampil' => true,
        ]);

        Kabar::factory()->create([
            'judul' => 'Kabar Skema Jahat',
            'tautan_album' => 'javascript:alert(1)',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00', 'Asia/Jakarta'));
        $kegiatanSah = Kegiatan::factory()->create([
            'judul' => 'Kegiatan Album Sah',
            'tautan_album' => 'https://photos.app.goo.gl/sah',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-21 10:00:00', 'Asia/Jakarta'));
        $kabarSah = Kabar::factory()->create([
            'judul' => 'Kabar Album Sah',
            'tautan_album' => 'https://drive.google.com/drive/folders/sah',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $daftar = Livewire::test('pages::galeri')->instance()->daftarAlbum;

        $this->assertInstanceOf(LengthAwarePaginator::class, $daftar);
        $this->assertSame(2, $daftar->total());
        $this->assertCount(2, $daftar);
        $this->assertSame(
            ['kabar-'.$kabarSah->id, 'kegiatan-'.$kegiatanSah->id],
            array_column($daftar->items(), 'kunci'),
        );
    }

    public function test_markup_kisi_sampul(): void
    {
        Storage::fake('local');

        $pathSampul = UploadedFile::fake()->image('maulid.png', 800, 1000)->store('kegiatan', 'local');

        Carbon::setTestNow(Carbon::parse('2026-11-12 09:00:00', 'Asia/Jakarta'));
        $denganGambar = Kegiatan::factory()->create([
            'judul' => 'Peringatan Maulid Nabi',
            'gambar' => $pathSampul,
            'tautan_album' => 'https://photos.app.goo.gl/maulid-2026',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-20 14:00:00', 'Asia/Jakarta'));
        $tanpaGambar = Kabar::factory()->create([
            'judul' => 'Rapat Warga Masjid',
            'gambar' => null,
            'tautan_album' => 'https://drive.google.com/drive/folders/rapat-warga',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $urlGambar = $denganGambar->urlGambar();
        $this->assertNotNull($urlGambar);

        $response = $this->get(route('galeri'));
        $response->assertOk()
            ->assertDontSee('neutral-', false)
            ->assertDontSee('max-w-3xl', false);

        $html = $response->getContent();

        $this->assertMatchesRegularExpression('/<div\b[^>]*\bclass="galeri"[^>]*>/', $html);
        $this->assertMatchesRegularExpression(
            '/<header\b[^>]*class="galeri-judul"[^>]*>.*?<h1\b(?=[^>]*id="galeri-heading")(?=[^>]*tabindex="-1")[^>]*>\s*Galeri\s*<\/h1>.*?<a\b(?=[^>]*href="'.preg_quote(route('kegiatan'), '/').'")(?=[^>]*wire:navigate)(?=[^>]*class="[^"]*\bgaleri-tautan\b[^"]*")[^>]*>\s*Kegiatan\s*<svg\b[^>]*aria-hidden="true"[^>]*>.*?<\/svg>\s*<\/a>.*?<\/header>/s',
            $html,
        );
        $this->assertMatchesRegularExpression('/<ul\b[^>]*\bclass="galeri-kisi"[^>]*>/', $html);

        $this->assertSame(
            1,
            preg_match(
                '/<li\b(?=[^>]*wire:key="kegiatan-'.$denganGambar->id.'")(?=[^>]*class="galeri-album")[^>]*>(.*?)<\/li>/s',
                $html,
                $itemGambar,
            ),
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="https:\/\/photos\.app\.goo\.gl\/maulid-2026")(?=[^>]*target="_blank")(?=[^>]*rel="noopener noreferrer")[^>]*>(?:\s|<!--.*?-->)*<span\b[^>]*class="galeri-sampul"[^>]*>\s*<img\b(?=[^>]*src="'.preg_quote($urlGambar, '/').'")(?=[^>]*alt="")(?=[^>]*loading="lazy")[^>]*>\s*<\/span>(?:\s|<!--.*?-->)*<span\b[^>]*class="galeri-judul-album"[^>]*>\s*Peringatan Maulid Nabi\s*<\/span>(?:\s|<!--.*?-->)*<span\b[^>]*class="galeri-waktu"[^>]*>\s*<time\b[^>]*datetime="2026-11"[^>]*>\s*November 2026\s*<\/time>\s*<svg\b(?=[^>]*class="galeri-keluar")(?=[^>]*aria-hidden="true")[^>]*>.*?<\/svg>\s*<\/span>(?:\s|<!--.*?-->)*<span\b[^>]*class="sr-only"[^>]*>\s*\(buka album di tab baru\)\s*<\/span>\s*<\/a>/s',
            $itemGambar[1],
        );
        $this->assertStringNotContainsString('galeri-tanpa', $itemGambar[1]);

        $this->assertSame(
            1,
            preg_match(
                '/<li\b(?=[^>]*wire:key="kabar-'.$tanpaGambar->id.'")(?=[^>]*class="galeri-album")[^>]*>(.*?)<\/li>/s',
                $html,
                $itemTanpa,
            ),
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="https:\/\/drive\.google\.com\/drive\/folders\/rapat-warga")(?=[^>]*target="_blank")(?=[^>]*rel="noopener noreferrer")[^>]*>(?:\s|<!--.*?-->)*<span\b[^>]*class="galeri-tanpa"[^>]*>\s*<svg\b[^>]*aria-hidden="true"[^>]*>.*?<\/svg>\s*<\/span>(?:\s|<!--.*?-->)*<span\b[^>]*class="galeri-judul-album"[^>]*>\s*Rapat Warga Masjid\s*<\/span>(?:\s|<!--.*?-->)*<span\b[^>]*class="galeri-waktu"[^>]*>\s*<time\b[^>]*datetime="2026-11"[^>]*>\s*November 2026\s*<\/time>\s*<svg\b(?=[^>]*class="galeri-keluar")(?=[^>]*aria-hidden="true")[^>]*>.*?<\/svg>\s*<\/span>(?:\s|<!--.*?-->)*<span\b[^>]*class="sr-only"[^>]*>\s*\(buka album di tab baru\)\s*<\/span>\s*<\/a>/s',
            $itemTanpa[1],
        );
        $this->assertStringNotContainsString('<img', $itemTanpa[1]);
        $this->assertStringNotContainsString('galeri-sampul', $itemTanpa[1]);
    }

    public function test_kosong(): void
    {
        $response = $this->get(route('galeri'));
        $response->assertOk()
            ->assertSee('Belum ada album foto. Foto kegiatan masjid akan tampil di sini.')
            ->assertSee('Lihat kegiatan')
            ->assertDontSee('galeri-kisi', false)
            ->assertDontSee('neutral-', false);

        $this->assertMatchesRegularExpression(
            '/<p\b[^>]*class="galeri-kosong"[^>]*>\s*Belum ada album foto\. Foto kegiatan masjid akan tampil di sini\.<br>\s*<a\b(?=[^>]*href="'.preg_quote(route('kegiatan'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Lihat kegiatan\s*<\/a>\s*<\/p>/s',
            $response->getContent(),
        );
    }

    public function test_paginasi_tampil_bila_lebih_dari_24(): void
    {
        $dasar = Carbon::parse('2026-10-01 08:00:00', 'Asia/Jakarta');

        for ($i = 1; $i <= 24; $i++) {
            Carbon::setTestNow($dasar->copy()->addHours($i));
            Kegiatan::factory()->create([
                'judul' => sprintf('Album Galeri %02d', $i),
                'tautan_album' => 'https://photos.app.goo.gl/paginasi-'.$i,
                'tampil' => true,
            ]);
        }

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $this->get(route('galeri'))
            ->assertOk()
            ->assertDontSee('Halaman 1 dari')
            ->assertDontSee('Navigasi halaman galeri', false);

        Carbon::setTestNow($dasar->copy()->addHours(25));
        Kabar::factory()->create([
            'judul' => 'Album Galeri 25',
            'tautan_album' => 'https://drive.google.com/drive/folders/paginasi-25',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $this->get(route('galeri'))
            ->assertOk()
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('aria-label="Navigasi halaman galeri"', false)
            ->assertSee('Berikutnya');
    }
}

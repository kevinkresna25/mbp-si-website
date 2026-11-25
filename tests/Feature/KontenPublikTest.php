<?php

namespace Tests\Feature;

use App\Enums\JenisKegiatan;
use App\Models\Kabar;
use App\Models\Kegiatan;
use App\Models\KegiatanLibur;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class KontenPublikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        Setting::put('jadwal_sholat.koreksi', [
            'subuh' => 0,
            'terbit' => 0,
            'dzuhur' => 0,
            'ashar' => 0,
            'maghrib' => 0,
            'isya' => 0,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_halaman_kegiatan_menampilkan_akan_datang_libur_rutin_dan_lewat(): void
    {
        $rutinAhad = Kegiatan::factory()->rutin([7])->create([
            'judul' => 'Kajian Subuh Ahad',
            'jenis' => JenisKegiatan::Kajian,
            'pemateri' => 'Ustadz Ahmad',
            'tempat' => 'Masjid Bukit Palma',
            'mulai' => '2026-11-01',
            'jam' => null,
            'badal' => 'subuh',
            'tampil' => true,
        ]);

        KegiatanLibur::create([
            'kegiatan_id' => $rutinAhad->id,
            'tanggal' => '2026-11-29',
            'alasan' => 'Renovasi aula',
        ]);

        $rutinSisaLibur = Kegiatan::factory()->rutin([7])->create([
            'judul' => 'Kajian Rutin Sisa Libur',
            'mulai' => '2026-11-01',
            'sampai' => '2026-11-29',
            'jam' => '06:30',
            'badal' => null,
            'tampil' => true,
        ]);

        KegiatanLibur::create([
            'kegiatan_id' => $rutinSisaLibur->id,
            'tanggal' => '2026-11-29',
            'alasan' => 'Khusus internal',
        ]);

        $rutinBerakhir = Kegiatan::factory()->rutin([5])->create([
            'judul' => 'Kajian Rutin Berakhir',
            'mulai' => '2026-10-01',
            'sampai' => '2026-11-20',
            'jam' => '05:30',
            'badal' => null,
            'tampil' => true,
        ]);

        $sekaliDatang = Kegiatan::factory()->create([
            'judul' => 'Kerja Bakti Halaman',
            'jenis' => JenisKegiatan::Sosial,
            'pemateri' => null,
            'tema' => null,
            'tempat' => 'Halaman Masjid',
            'rutin' => false,
            'mulai' => '2026-11-28',
            'jam' => '09:00',
            'badal' => null,
            'tampil' => true,
        ]);

        Kegiatan::factory()->create([
            'judul' => 'Kajian Bulan Depan Jauh',
            'rutin' => false,
            'mulai' => '2027-01-10',
            'jam' => '08:00',
            'tampil' => true,
        ]);

        $lewatHariIni = Kegiatan::factory()->create([
            'judul' => 'Subuh Hari Ini Lewat',
            'rutin' => false,
            'mulai' => '2026-11-25',
            'jam' => '07:00',
            'tampil' => true,
        ]);

        $lewatKemarin = Kegiatan::factory()->create([
            'judul' => 'Baksos Pekan Lalu',
            'jenis' => JenisKegiatan::Sosial,
            'pemateri' => null,
            'tema' => null,
            'rutin' => false,
            'mulai' => '2026-11-20',
            'jam' => '19:30',
            'tampil' => true,
        ]);

        Kegiatan::factory()->create([
            'judul' => 'Kegiatan Rahasia',
            'rutin' => false,
            'mulai' => '2026-11-27',
            'jam' => '08:00',
            'tampil' => false,
        ]);

        $response = $this->get(route('kegiatan'));

        $response->assertOk()
            ->assertSee('<title>Kegiatan — Masjid Bukit Palma</title>', false)
            ->assertSee('Akan datang')
            ->assertSee('Kegiatan rutin')
            ->assertSee('Sudah lewat')
            ->assertSee('href="'.route('galeri').'"', false)
            ->assertSee('Galeri')
            ->assertSee('Sabtu, 28 November 2026')
            ->assertSee('09.00')
            ->assertSee('Kerja Bakti Halaman')
            ->assertSee('href="'.route('kegiatan.detail', $sekaliDatang).'"', false)
            ->assertSee('Ahad, 29 November 2026')
            ->assertSee('Libur')
            ->assertSee('Renovasi aula')
            ->assertSee("Setiap Ahad ba'da Subuh")
            ->assertSee('href="'.route('kegiatan.detail', $rutinAhad).'"', false)
            ->assertSeeInOrder([
                'Akan datang',
                $rutinSisaLibur->judul,
                'Kegiatan rutin',
                $rutinSisaLibur->judul,
                'Sudah lewat',
                $lewatHariIni->judul,
                $lewatKemarin->judul,
                $rutinBerakhir->judul,
            ])
            ->assertSee('href="'.route('kegiatan.detail', $lewatKemarin).'"', false)
            ->assertSee('href="'.route('kegiatan.detail', $rutinBerakhir).'"', false)
            ->assertDontSee('Minggu')
            ->assertDontSee('Kegiatan Rahasia')
            ->assertDontSee('Kajian Bulan Depan Jauh');

        $htmlKegiatan = $response->getContent();
        $this->assertSame(1, substr_count($htmlKegiatan, $rutinBerakhir->judul));
        $this->assertSame(1, preg_match('/id="akan-datang-heading".*?id="kegiatan-rutin-heading"/s', $htmlKegiatan, $bagianAkanDatang));
        $this->assertStringNotContainsString("ba'da Subuh", $bagianAkanDatang[0]);
        $this->assertStringNotContainsString('06.30', $bagianAkanDatang[0]);
    }

    public function test_paginasi_dan_keadaan_kosong_kegiatan(): void
    {
        $kosong = $this->get(route('kegiatan'));

        $kosong->assertOk()
            ->assertSee('Belum ada kegiatan dalam 30 hari ke depan.')
            ->assertSee('Belum ada kegiatan rutin.')
            ->assertSee('Belum ada kegiatan yang sudah lewat.');

        for ($i = 1; $i <= 15; $i++) {
            $hari = 9 + $i;
            Kegiatan::factory()->create([
                'judul' => sprintf('Arsip Kegiatan %02d', $i),
                'rutin' => false,
                'mulai' => sprintf('2026-11-%02d', $hari),
                'jam' => '08:00',
                'tampil' => true,
            ]);
        }

        $halamanSatu = $this->get(route('kegiatan'));
        $halamanSatu->assertOk()
            ->assertSee('Arsip Kegiatan 15')
            ->assertSee('Arsip Kegiatan 04')
            ->assertDontSee('Arsip Kegiatan 03')
            ->assertDontSee('Arsip Kegiatan 01');

        $htmlSatu = $halamanSatu->getContent();
        $this->assertMatchesRegularExpression('/<h2\b[^>]*id="sudah-lewat-heading"[^>]*\bscroll-mt-/', $htmlSatu);
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*aria-disabled="true")(?![^>]*\sdisabled\b)(?![^>]*wire:click)[^>]*>\s*Sebelumnya\s*<\/button>/s', $htmlSatu);
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*wire:click="nextPage")(?![^>]*aria-disabled)[^>]*>\s*Berikutnya\s*<\/button>/s', $htmlSatu);

        $halamanDua = $this->get(route('kegiatan', ['page' => 2]));
        $halamanDua->assertOk()
            ->assertSee('Arsip Kegiatan 03')
            ->assertSee('Arsip Kegiatan 01')
            ->assertDontSee('Arsip Kegiatan 15')
            ->assertDontSee('Arsip Kegiatan 04');

        $htmlDua = $halamanDua->getContent();
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*wire:click="previousPage")(?![^>]*aria-disabled)[^>]*>\s*Sebelumnya\s*<\/button>/s', $htmlDua);
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*aria-disabled="true")(?![^>]*\sdisabled\b)(?![^>]*wire:click)[^>]*>\s*Berikutnya\s*<\/button>/s', $htmlDua);

        $halamanLewatBatas = $this->get(route('kegiatan', ['page' => 99]));
        $halamanLewatBatas->assertOk()
            ->assertSee('Halaman 2 dari 2')
            ->assertSee('Arsip Kegiatan 03')
            ->assertSee('Arsip Kegiatan 01')
            ->assertDontSee('Arsip Kegiatan 15')
            ->assertDontSee('Arsip Kegiatan 04');

        $htmlLewatBatas = $halamanLewatBatas->getContent();
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*wire:click="previousPage")(?![^>]*aria-disabled)[^>]*>\s*Sebelumnya\s*<\/button>/s', $htmlLewatBatas);
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*aria-disabled="true")(?![^>]*\sdisabled\b)(?![^>]*wire:click)[^>]*>\s*Berikutnya\s*<\/button>/s', $htmlLewatBatas);

        Livewire::withQueryParams(['page' => 99])
            ->test('pages::kegiatan')
            ->assertSee('Halaman 2 dari 2')
            ->assertSee('Arsip Kegiatan 03')
            ->call('previousPage')
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('Arsip Kegiatan 15');

        Livewire::test('pages::kegiatan')
            ->call('nextPage')
            ->assertSee('Arsip Kegiatan 03')
            ->assertDontSee('Arsip Kegiatan 15')
            ->assertJs("document.getElementById('sudah-lewat-heading')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })")
            ->call('previousPage')
            ->assertSee('Arsip Kegiatan 15')
            ->assertJs("document.getElementById('sudah-lewat-heading')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })");
    }

    public function test_detail_kegiatan_menampilkan_semua_isian_dan_404_bila_tersembunyi(): void
    {
        Storage::fake('local');

        $pathPoster = UploadedFile::fake()->image('poster.png', 800, 600)->store('kegiatan', 'local');

        $rutin = Kegiatan::factory()->rutin([7])->create([
            'judul' => 'Kajian Tafsir Ahad',
            'jenis' => JenisKegiatan::Kajian,
            'pemateri' => 'Ustadz Hasan',
            'tema' => 'Tadabbur Surah Al-Kahfi',
            'tempat' => 'Ruang Utama Masjid',
            'keterangan' => "Terbuka untuk jamaah.\nMembawa mushaf.\n<b>teks polos</b>",
            'mulai' => '2026-11-01',
            'jam' => null,
            'badal' => 'subuh',
            'gambar' => $pathPoster,
            'tautan_album' => 'https://photos.app.goo.gl/albumkajian1',
            'tampil' => true,
        ]);

        KegiatanLibur::create([
            'kegiatan_id' => $rutin->id,
            'tanggal' => '2026-11-29',
            'alasan' => 'Pemateri berhalangan',
        ]);

        $response = $this->get(route('kegiatan.detail', $rutin));

        $response->assertOk()
            ->assertSee('<title>Kajian Tafsir Ahad — Masjid Bukit Palma</title>', false)
            ->assertSee('Kajian Tafsir Ahad')
            ->assertSee('Kajian')
            ->assertSee('Ustadz Hasan')
            ->assertSee('Tadabbur Surah Al-Kahfi')
            ->assertSee('Ruang Utama Masjid')
            ->assertSee("Setiap Ahad ba'da Subuh")
            ->assertSee('Terbuka untuk jamaah.')
            ->assertSee('Membawa mushaf.')
            ->assertSee('&lt;b&gt;teks polos&lt;/b&gt;', false)
            ->assertDontSee('<b>teks polos</b>', false)
            ->assertSee('5 jadwal berikutnya')
            ->assertSeeInOrder([
                'Ahad, 29 November 2026',
                'Libur',
                'Pemateri berhalangan',
                'Ahad, 6 Desember 2026',
                'Ahad, 13 Desember 2026',
                'Ahad, 20 Desember 2026',
                'Ahad, 27 Desember 2026',
            ])
            ->assertDontSee('Minggu')
            ->assertSee($rutin->urlGambar(), false)
            ->assertSee('alt=""', false)
            ->assertDontSee('alt="Kajian Tafsir Ahad"', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('max-h-[80vh]', false)
            ->assertDontSee('aspect-[4/3]', false)
            ->assertSee('href="https://photos.app.goo.gl/albumkajian1"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('tab baru');

        $htmlDetail = $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/<header\b[^>]*>.*?Kajian\s*<\/p>/s', $htmlDetail);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote($rutin->urlGambar(), '/').'")[^>]*>\s*<img\b(?=[^>]*src="'.preg_quote($rutin->urlGambar(), '/').'")(?=[^>]*alt="")(?=[^>]*max-h-\[80vh\])[^>]*>/s',
            $htmlDetail,
        );
        $this->assertSame(1, preg_match('/<li\b[^>]*wire:key="berikutnya-0"[^>]*>(.*?)<\/li>/s', $htmlDetail, $barisLibur));
        $teksBarisLibur = html_entity_decode($barisLibur[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $this->assertStringContainsString('Libur', $teksBarisLibur);
        $this->assertStringNotContainsString("ba'da Subuh", $teksBarisLibur);
        $this->assertSame(1, preg_match('/<li\b[^>]*wire:key="berikutnya-1"[^>]*>(.*?)<\/li>/s', $htmlDetail, $barisNormal));
        $teksBarisNormal = html_entity_decode($barisNormal[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $this->assertStringContainsString("ba'da Subuh", $teksBarisNormal);

        $sekali = Kegiatan::factory()->create([
            'judul' => 'Santunan Anak Yatim',
            'jenis' => JenisKegiatan::Sosial,
            'pemateri' => null,
            'tema' => null,
            'rutin' => false,
            'mulai' => '2026-12-12',
            'jam' => '09:00',
            'gambar' => null,
            'tautan_album' => null,
            'tampil' => true,
        ]);

        $this->get(route('kegiatan.detail', $sekali))
            ->assertOk()
            ->assertSee('<title>Santunan Anak Yatim — Masjid Bukit Palma</title>', false)
            ->assertSee('Sabtu, 12 Desember 2026 pukul 09.00')
            ->assertDontSee('5 jadwal berikutnya')
            ->assertDontSee('Buka album foto');

        $tersembunyi = Kegiatan::factory()->create([
            'judul' => 'Kegiatan Internal',
            'tampil' => false,
        ]);

        $this->get(route('kegiatan.detail', $tersembunyi))->assertNotFound();
        $this->get('/kegiatan/'.$rutin->id)->assertNotFound();
    }

    public function test_halaman_kabar_daftar_paginasi_dan_keadaan_kosong(): void
    {
        $this->get(route('kabar'))
            ->assertOk()
            ->assertSee('<title>Kabar — Masjid Bukit Palma</title>', false)
            ->assertSee('Belum ada kabar.');

        for ($i = 1; $i <= 12; $i++) {
            Carbon::setTestNow(Carbon::parse(sprintf('2026-11-%02d 09:00:00', $i), 'Asia/Jakarta'));
            Kabar::factory()->create([
                'judul' => sprintf('Kabar Nomor %02d', $i),
                'isi' => sprintf('<p>Ringkasan kabar ke-%02d untuk jamaah masjid.</p>', $i),
                'tampil' => true,
            ]);
        }

        Carbon::setTestNow(Carbon::parse('2026-11-24 10:00:00', 'Asia/Jakarta'));
        DB::table('kabar')->insert([
            'judul' => 'Kabar Terbaru Dengan HTML',
            'slug' => 'kabar-terbaru-dengan-html',
            'isi' => '<h2>Judul Bagian</h2><p>Kalimat <strong>penting</strong>.</p><script>alert(999)</script><p>'.str_repeat('kata ', 45).'akhir-terpotong</p>',
            'tampil' => true,
            'created_at' => '2026-11-24 10:00:00',
            'updated_at' => '2026-11-24 10:00:00',
        ]);

        Kabar::factory()->create([
            'judul' => 'Kabar Tersembunyi Terbaru',
            'tampil' => false,
            'created_at' => '2026-11-25 10:00:00',
        ]);

        $halamanSatu = $this->get(route('kabar'));

        $halamanSatu->assertOk()
            ->assertSeeInOrder(['Kabar Terbaru Dengan HTML', '24 November 2026', 'Kabar Nomor 12', 'Kabar Nomor 04'])
            ->assertSee('Judul Bagian Kalimat penting.')
            ->assertDontSee('<script>alert(999)</script>', false)
            ->assertDontSee('alert(999)')
            ->assertDontSee('<strong>penting</strong>', false)
            ->assertDontSee('akhir-terpotong')
            ->assertDontSee('Kabar Nomor 03')
            ->assertDontSee('Kabar Nomor 01')
            ->assertDontSee('Kabar Tersembunyi Terbaru');

        $htmlKabarSatu = $halamanSatu->getContent();
        $this->assertMatchesRegularExpression('/<h1\b[^>]*id="kabar-heading"[^>]*\bscroll-mt-/', $htmlKabarSatu);
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*aria-disabled="true")(?![^>]*\sdisabled\b)(?![^>]*wire:click)[^>]*>\s*Sebelumnya\s*<\/button>/s', $htmlKabarSatu);
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*wire:click="nextPage")(?![^>]*aria-disabled)[^>]*>\s*Berikutnya\s*<\/button>/s', $htmlKabarSatu);

        $halamanDua = $this->get(route('kabar', ['page' => 2]));

        $halamanDua->assertOk()
            ->assertSeeInOrder(['Kabar Nomor 03', 'Kabar Nomor 02', 'Kabar Nomor 01'])
            ->assertDontSee('Kabar Terbaru Dengan HTML')
            ->assertDontSee('Kabar Nomor 04');

        $htmlKabarDua = $halamanDua->getContent();
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*wire:click="previousPage")(?![^>]*aria-disabled)[^>]*>\s*Sebelumnya\s*<\/button>/s', $htmlKabarDua);
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*aria-disabled="true")(?![^>]*\sdisabled\b)(?![^>]*wire:click)[^>]*>\s*Berikutnya\s*<\/button>/s', $htmlKabarDua);

        $halamanKabarLewatBatas = $this->get(route('kabar', ['page' => 99]));
        $halamanKabarLewatBatas->assertOk()
            ->assertSee('Halaman 2 dari 2')
            ->assertSeeInOrder(['Kabar Nomor 03', 'Kabar Nomor 02', 'Kabar Nomor 01'])
            ->assertDontSee('Kabar Terbaru Dengan HTML')
            ->assertDontSee('Kabar Nomor 04');

        $htmlKabarLewatBatas = $halamanKabarLewatBatas->getContent();
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*wire:click="previousPage")(?![^>]*aria-disabled)[^>]*>\s*Sebelumnya\s*<\/button>/s', $htmlKabarLewatBatas);
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*aria-disabled="true")(?![^>]*\sdisabled\b)(?![^>]*wire:click)[^>]*>\s*Berikutnya\s*<\/button>/s', $htmlKabarLewatBatas);

        Livewire::withQueryParams(['page' => 99])
            ->test('pages::kabar')
            ->assertSee('Halaman 2 dari 2')
            ->assertSee('Kabar Nomor 03')
            ->call('previousPage')
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('Kabar Terbaru Dengan HTML');

        Livewire::test('pages::kabar')
            ->call('nextPage')
            ->assertSee('Kabar Nomor 03')
            ->assertDontSee('Kabar Nomor 12')
            ->assertJs("document.getElementById('kabar-heading')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })")
            ->call('previousPage')
            ->assertSee('Kabar Nomor 12')
            ->assertJs("document.getElementById('kabar-heading')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })");
    }

    public function test_detail_kabar_membersihkan_xss_dari_database_dan_404_tersembunyi(): void
    {
        Storage::fake('local');

        $pathFoto = UploadedFile::fake()->image('kabar.png', 900, 600)->store('kabar', 'local');

        DB::table('kabar')->insert([
            'judul' => 'Laporan Penyaluran Zakat',
            'slug' => 'laporan-penyaluran-zakat',
            'isi' => '<p onclick="alert(1)" style="color:red">Pengumuman <a href="javascript:alert(2)">tautan jahat</a> dan <a href="https://example.com/resmi">info resmi</a>.</p><script>alert(3)</script><iframe src="https://evil.test"></iframe><img src="x" onerror="alert(4)">',
            'gambar' => $pathFoto,
            'tautan_album' => 'https://drive.google.com/drive/folders/zakat123',
            'tampil' => true,
            'created_at' => '2026-11-24 08:30:00',
            'updated_at' => '2026-11-24 08:30:00',
        ]);

        $kabar = Kabar::query()->where('slug', 'laporan-penyaluran-zakat')->firstOrFail();

        $response = $this->get(route('kabar.detail', $kabar));

        $response->assertOk()
            ->assertSee('<title>Laporan Penyaluran Zakat — Masjid Bukit Palma</title>', false)
            ->assertSee('Laporan Penyaluran Zakat')
            ->assertSee('24 November 2026')
            ->assertSee('<p>Pengumuman', false)
            ->assertSee('href="https://example.com/resmi"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee($kabar->urlGambar(), false)
            ->assertSee('alt=""', false)
            ->assertDontSee('alt="Laporan Penyaluran Zakat"', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('max-h-[80vh]', false)
            ->assertDontSee('aspect-[4/3]', false)
            ->assertSee('href="https://drive.google.com/drive/folders/zakat123"', false)
            ->assertSee('tab baru')
            ->assertDontSee('<script>alert(3)</script>', false)
            ->assertDontSee('onerror=', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('javascript:', false)
            ->assertDontSee('<iframe', false)
            ->assertDontSee('style=', false)
            ->assertDontSee('alert(', false);

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote($kabar->urlGambar(), '/').'")[^>]*>\s*<img\b(?=[^>]*src="'.preg_quote($kabar->urlGambar(), '/').'")(?=[^>]*alt="")(?=[^>]*max-h-\[80vh\])[^>]*>/s',
            $response->getContent(),
        );

        $this->assertMatchesRegularExpression('/<div class="isi-tulisan[^"]*">(.*?)<\/div>/s', $response->getContent());
        preg_match('/<div class="isi-tulisan[^"]*">(.*?)<\/div>/s', $response->getContent(), $cocok);
        $this->assertStringNotContainsString('<script', $cocok[1]);
        $this->assertStringNotContainsString('onerror=', $cocok[1]);
        $this->assertStringNotContainsString('onclick=', $cocok[1]);
        $this->assertStringNotContainsString('javascript:', $cocok[1]);
        $this->assertStringNotContainsString('<iframe', $cocok[1]);
        $this->assertStringNotContainsString('style=', $cocok[1]);

        $tersembunyi = Kabar::factory()->create([
            'judul' => 'Kabar Rahasia',
            'tampil' => false,
        ]);

        $this->get(route('kabar.detail', $tersembunyi))->assertNotFound();
        $this->get('/kabar/'.$kabar->id)->assertNotFound();
    }

    public function test_halaman_galeri_gabungan_sampul_tanpa_gambar_batas_60_dan_keadaan_kosong(): void
    {
        Storage::fake('local');

        Kegiatan::factory()->create([
            'judul' => 'Kegiatan Tanpa Album',
            'tautan_album' => null,
            'tampil' => true,
        ]);

        Kabar::factory()->create([
            'judul' => 'Kabar Album Tersembunyi',
            'tautan_album' => 'https://photos.app.goo.gl/tersembunyi',
            'tampil' => false,
        ]);

        $this->get(route('galeri'))
            ->assertOk()
            ->assertSee('<title>Galeri — Masjid Bukit Palma</title>', false)
            ->assertSee('Belum ada foto.');

        $sampulKegiatan = UploadedFile::fake()->image('sampul.png', 800, 600)->store('kegiatan', 'local');

        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00', 'Asia/Jakarta'));
        $kegiatanDenganGambar = Kegiatan::factory()->create([
            'judul' => 'Dokumentasi Maulid Nabi',
            'gambar' => $sampulKegiatan,
            'tautan_album' => 'https://photos.app.goo.gl/maulid1',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-22 10:00:00', 'Asia/Jakarta'));
        Kabar::factory()->create([
            'judul' => 'Foto Kerja Bakti Warga',
            'gambar' => null,
            'tautan_album' => 'https://drive.google.com/drive/folders/kerjabakti',
            'tampil' => true,
        ]);

        $response = $this->get(route('galeri'));

        $response->assertOk()
            ->assertSeeInOrder(['Foto Kerja Bakti Warga', 'Dokumentasi Maulid Nabi'])
            ->assertSee('href="https://drive.google.com/drive/folders/kerjabakti"', false)
            ->assertSee('href="https://photos.app.goo.gl/maulid1"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('tab baru')
            ->assertSee($kegiatanDenganGambar->urlGambar(), false)
            ->assertSee('alt=""', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('aspect-', false)
            ->assertDontSee('alt="Dokumentasi Maulid Nabi"', false)
            ->assertDontSee('alt="Foto Kerja Bakti Warga"', false)
            ->assertDontSee('Kegiatan Tanpa Album')
            ->assertDontSee('Kabar Album Tersembunyi')
            ->assertDontSee('Belum ada foto.');

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="https:\/\/photos\.app\.goo\.gl\/maulid1")[^>]*>(?:\s|<!--.*?-->)*<img\b(?=[^>]*src="'.preg_quote($kegiatanDenganGambar->urlGambar(), '/').'")(?=[^>]*alt="")[^>]*>.*?Dokumentasi Maulid Nabi.*?<\/a>/s',
            $response->getContent(),
        );

        // Batas maksimal 60 album terbaru.
        Kegiatan::query()->delete();
        Kabar::query()->delete();

        for ($i = 1; $i <= 35; $i++) {
            Carbon::setTestNow(Carbon::parse('2026-10-01 08:00:00', 'Asia/Jakarta')->addHours($i));
            Kegiatan::factory()->create([
                'judul' => sprintf('Album Kegiatan %02d', $i),
                'tautan_album' => 'https://photos.app.goo.gl/k'.$i,
                'tampil' => true,
            ]);
        }

        for ($i = 1; $i <= 35; $i++) {
            Carbon::setTestNow(Carbon::parse('2026-10-10 08:00:00', 'Asia/Jakarta')->addHours($i));
            Kabar::factory()->create([
                'judul' => sprintf('Album Kabar %02d', $i),
                'tautan_album' => 'https://drive.google.com/drive/folders/b'.$i,
                'tampil' => true,
            ]);
        }

        $halamanMaks = $this->get(route('galeri'));

        $halamanMaks->assertOk()
            ->assertSee('Album Kabar 35')
            ->assertSee('Album Kabar 01')
            ->assertSee('Album Kegiatan 35')
            ->assertSee('Album Kegiatan 11')
            ->assertDontSee('Album Kegiatan 10')
            ->assertDontSee('Album Kegiatan 01');
    }
}

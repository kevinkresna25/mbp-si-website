<?php

namespace Tests\Feature;

use App\Models\Kabar;
use Carbon\Carbon;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\TestCase;

class KabarHalamanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_urutan_sematan_dulu_lalu_terbaru(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 09:00:00', 'Asia/Jakarta'));
        $kabarA = Kabar::factory()->create([
            'judul' => 'Kabar A Disematkan Aktif',
            'sematkan_sampai' => '2026-12-10',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
        $kabarB = Kabar::factory()->create([
            'judul' => 'Kabar B Biasa',
            'sematkan_sampai' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-25 09:00:00', 'Asia/Jakarta'));
        $kabarC = Kabar::factory()->create([
            'judul' => 'Kabar C Terbaru',
            'sematkan_sampai' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-01 09:00:00', 'Asia/Jakarta'));
        $kabarD = Kabar::factory()->create([
            'judul' => 'Kabar D Sematan Kedaluwarsa',
            'sematkan_sampai' => '2026-12-01',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-04 09:00:00', 'Asia/Jakarta'));
        Kabar::factory()->create([
            'judul' => 'Kabar E Tersembunyi',
            'sematkan_sampai' => '2026-12-10',
            'tampil' => false,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        $daftar = Livewire::test('pages::kabar')->instance()->daftarKabar;

        $urutanDiharapkan = [$kabarA->id, $kabarC->id, $kabarB->id, $kabarD->id];

        $this->assertSame(
            $urutanDiharapkan,
            array_map(static fn (Kabar $item): int => $item->id, $daftar->items()),
        );
        $this->assertSame(
            [$kabarA->id, $kabarC->id, $kabarB->id],
            Kabar::untukBeranda()->pluck('id')->all(),
        );
        $this->assertSame(
            $urutanDiharapkan,
            Kabar::untukBeranda(4)->pluck('id')->all(),
        );
    }

    public function test_sematan_lintas_halaman(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-01 09:00:00', 'Asia/Jakarta'));
        $tersemat = Kabar::factory()->create([
            'judul' => 'Kabar Paling Lama Disematkan',
            'sematkan_sampai' => '2026-12-10',
            'tampil' => true,
        ]);

        for ($i = 1; $i <= 11; $i++) {
            Carbon::setTestNow(Carbon::parse(sprintf('2026-11-%02d 09:00:00', $i), 'Asia/Jakarta'));
            Kabar::factory()->create([
                'judul' => sprintf('Kabar Biasa %02d', $i),
                'sematkan_sampai' => null,
                'tampil' => true,
            ]);
        }

        Carbon::setTestNow(Carbon::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        $halamanSatu = Livewire::withQueryParams(['page' => 1])
            ->test('pages::kabar')
            ->instance()
            ->daftarKabar;

        $halamanDua = Livewire::withQueryParams(['page' => 2])
            ->test('pages::kabar')
            ->instance()
            ->daftarKabar;

        $idHalamanSatu = array_map(static fn (Kabar $item): int => $item->id, $halamanSatu->items());
        $idHalamanDua = array_map(static fn (Kabar $item): int => $item->id, $halamanDua->items());

        $this->assertCount(10, $idHalamanSatu);
        $this->assertSame($tersemat->id, $idHalamanSatu[0]);
        $this->assertCount(2, $idHalamanDua);
        $this->assertNotContains($tersemat->id, $idHalamanDua);
    }

    public function test_susunan_sorotan_hanya_kabar_pertama_berfoto_di_halaman_satu(): void
    {
        // (d) Tanpa kabar.
        $kosong = Livewire::test('pages::kabar')->instance()->susunan;
        $this->assertNull($kosong['sorotan']);
        $this->assertSame([], $kosong['kelompok']);

        // (a) Kabar pertama berfoto menjadi sorotan dan tidak masuk kelompok.
        Carbon::setTestNow(Carbon::parse('2026-11-10 09:00:00', 'Asia/Jakarta'));
        $kedua = Kabar::factory()->create([
            'judul' => 'Kabar Kedua Tanpa Foto',
            'gambar' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
        $pertama = Kabar::factory()->create([
            'judul' => 'Kabar Pertama Berfoto',
            'gambar' => 'kabar/pertama.webp',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        $susunanA = Livewire::test('pages::kabar')->instance()->susunan;
        $this->assertSame($pertama->id, $susunanA['sorotan']?->id);
        $this->assertSame(
            [['tahun' => null, 'ids' => [$kedua->id]]],
            $this->ringkasKelompok($susunanA['kelompok']),
        );

        // (b) Kabar pertama tanpa foto, kedua berfoto: sorotan null, keduanya di kelompok.
        Kabar::query()->delete();

        Carbon::setTestNow(Carbon::parse('2026-11-10 09:00:00', 'Asia/Jakarta'));
        $keduaBerfoto = Kabar::factory()->create([
            'judul' => 'Kabar Kedua Berfoto',
            'gambar' => 'kabar/kedua.webp',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
        $pertamaPolos = Kabar::factory()->create([
            'judul' => 'Kabar Pertama Tanpa Foto',
            'gambar' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        $susunanB = Livewire::test('pages::kabar')->instance()->susunan;
        $this->assertNull($susunanB['sorotan']);
        $this->assertSame(
            [['tahun' => null, 'ids' => [$pertamaPolos->id, $keduaBerfoto->id]]],
            $this->ringkasKelompok($susunanB['kelompok']),
        );

        // (c) Halaman 2: sorotan null walau kabar pertama halaman 2 berfoto.
        Kabar::query()->delete();

        $daftarBuat = [];
        for ($i = 1; $i <= 12; $i++) {
            Carbon::setTestNow(Carbon::parse(sprintf('2026-11-%02d 09:00:00', $i), 'Asia/Jakarta'));
            $daftarBuat[$i] = Kabar::factory()->create([
                'judul' => sprintf('Kabar Berfoto %02d', $i),
                'gambar' => sprintf('kabar/foto-%02d.webp', $i),
                'tampil' => true,
            ]);
        }

        Carbon::setTestNow(Carbon::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        $susunanHalamanDua = Livewire::withQueryParams(['page' => 2])
            ->test('pages::kabar')
            ->instance()
            ->susunan;

        $this->assertNull($susunanHalamanDua['sorotan']);
        $this->assertSame(
            [['tahun' => null, 'ids' => [$daftarBuat[2]->id, $daftarBuat[1]->id]]],
            $this->ringkasKelompok($susunanHalamanDua['kelompok']),
        );
    }

    public function test_susunan_label_tahun(): void
    {
        // 2026 x2, 2025 x2, 2024 x1 -> [null: 2], [2025: 2], [2024: 1].
        Carbon::setTestNow(Carbon::parse('2024-08-15 09:00:00', 'Asia/Jakarta'));
        $k2024 = Kabar::factory()->create(['judul' => 'Kabar 2024', 'gambar' => null]);

        Carbon::setTestNow(Carbon::parse('2025-05-10 09:00:00', 'Asia/Jakarta'));
        $k2025a = Kabar::factory()->create(['judul' => 'Kabar 2025 Lama', 'gambar' => null]);

        Carbon::setTestNow(Carbon::parse('2025-11-20 09:00:00', 'Asia/Jakarta'));
        $k2025b = Kabar::factory()->create(['judul' => 'Kabar 2025 Baru', 'gambar' => null]);

        Carbon::setTestNow(Carbon::parse('2026-03-10 09:00:00', 'Asia/Jakarta'));
        $k2026a = Kabar::factory()->create(['judul' => 'Kabar 2026 Lama', 'gambar' => null]);

        Carbon::setTestNow(Carbon::parse('2026-11-25 09:00:00', 'Asia/Jakarta'));
        $k2026b = Kabar::factory()->create(['judul' => 'Kabar 2026 Baru', 'gambar' => null]);

        Carbon::setTestNow(Carbon::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        $susunanCampur = Livewire::test('pages::kabar')->instance()->susunan;
        $this->assertSame([
            ['tahun' => null, 'ids' => [$k2026b->id, $k2026a->id]],
            ['tahun' => 2025, 'ids' => [$k2025b->id, $k2025a->id]],
            ['tahun' => 2024, 'ids' => [$k2024->id]],
        ], $this->ringkasKelompok($susunanCampur['kelompok']));

        // Semua kabar tahun 2025 -> satu kelompok bertahun 2025.
        Kabar::query()->delete();

        Carbon::setTestNow(Carbon::parse('2025-04-01 09:00:00', 'Asia/Jakarta'));
        $hanya2025a = Kabar::factory()->create(['judul' => 'Arsip 2025 A', 'gambar' => null]);

        Carbon::setTestNow(Carbon::parse('2025-09-01 09:00:00', 'Asia/Jakarta'));
        $hanya2025b = Kabar::factory()->create(['judul' => 'Arsip 2025 B', 'gambar' => null]);

        Carbon::setTestNow(Carbon::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        $susunan2025 = Livewire::test('pages::kabar')->instance()->susunan;
        $this->assertSame([
            ['tahun' => 2025, 'ids' => [$hanya2025b->id, $hanya2025a->id]],
        ], $this->ringkasKelompok($susunan2025['kelompok']));

        // Semua kabar tahun 2026 -> satu kelompok bertahun null.
        Kabar::query()->delete();

        Carbon::setTestNow(Carbon::parse('2026-06-01 09:00:00', 'Asia/Jakarta'));
        $hanya2026a = Kabar::factory()->create(['judul' => 'Kabar 2026 A', 'gambar' => null]);

        Carbon::setTestNow(Carbon::parse('2026-10-01 09:00:00', 'Asia/Jakarta'));
        $hanya2026b = Kabar::factory()->create(['judul' => 'Kabar 2026 B', 'gambar' => null]);

        Carbon::setTestNow(Carbon::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        $susunan2026 = Livewire::test('pages::kabar')->instance()->susunan;
        $this->assertSame([
            ['tahun' => null, 'ids' => [$hanya2026b->id, $hanya2026a->id]],
        ], $this->ringkasKelompok($susunan2026['kelompok']));

        // Kabar tersemat 2025 di atas kabar 2026 -> [2025: [tersemat]], [2026: ...].
        Kabar::query()->delete();

        Carbon::setTestNow(Carbon::parse('2025-07-01 09:00:00', 'Asia/Jakarta'));
        $tersemat2025 = Kabar::factory()->create([
            'judul' => 'Tersemat 2025',
            'gambar' => null,
            'sematkan_sampai' => '2026-12-10',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-08-01 09:00:00', 'Asia/Jakarta'));
        $biasa2026a = Kabar::factory()->create(['judul' => 'Biasa 2026 A', 'gambar' => null]);

        Carbon::setTestNow(Carbon::parse('2026-11-01 09:00:00', 'Asia/Jakarta'));
        $biasa2026b = Kabar::factory()->create(['judul' => 'Biasa 2026 B', 'gambar' => null]);

        Carbon::setTestNow(Carbon::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        $susunanTersemat = Livewire::test('pages::kabar')->instance()->susunan;
        $this->assertSame([
            ['tahun' => 2025, 'ids' => [$tersemat2025->id]],
            ['tahun' => 2026, 'ids' => [$biasa2026b->id, $biasa2026a->id]],
        ], $this->ringkasKelompok($susunanTersemat['kelompok']));

        // Tahun dihitung di Asia/Jakarta: 2025-12-31 20:00 UTC = 2026-01-01 03:00 WIB.
        Kabar::query()->delete();

        Carbon::setTestNow(Carbon::parse('2025-12-31 16:00:00', 'UTC'));
        $akhir2025Wib = Kabar::factory()->create(['judul' => 'Akhir 2025 WIB', 'gambar' => null]);

        Carbon::setTestNow(Carbon::parse('2025-12-31 20:00:00', 'UTC'));
        $awal2026Wib = Kabar::factory()->create(['judul' => 'Awal 2026 WIB', 'gambar' => null]);

        Carbon::setTestNow(Carbon::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        $susunanWib = Livewire::test('pages::kabar')->instance()->susunan;
        $this->assertSame([
            ['tahun' => null, 'ids' => [$awal2026Wib->id]],
            ['tahun' => 2025, 'ids' => [$akhir2025Wib->id]],
        ], $this->ringkasKelompok($susunanWib['kelompok']));
    }

    public function test_markup_daftar(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
        $barisPolos = Kabar::factory()->create([
            'judul' => 'Jadwal Imam Desember',
            'isi' => '<p>Cuplikan baris polos tidak boleh tampil di daftar.</p>',
            'gambar' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-28 08:00:00', 'Asia/Jakarta'));
        $barisBerfoto = Kabar::factory()->create([
            'judul' => 'Rancangan Masjid Dipamerkan',
            'isi' => '<p>Cuplikan baris berfoto tidak boleh tampil di daftar.</p>',
            'gambar' => 'kabar/rancangan.webp',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-28 10:00:00', 'Asia/Jakarta'));
        $sorotan = Kabar::factory()->create([
            'judul' => 'Survei Pengukuran Lahan',
            'isi' => '<p>Cuplikan sorotan tidak boleh tampil di daftar.</p>',
            'gambar' => 'kabar/survei.webp',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        $response = $this->get(route('kabar'));
        $response->assertOk()
            ->assertDontSee('Cuplikan sorotan tidak boleh tampil di daftar.')
            ->assertDontSee('Cuplikan baris berfoto tidak boleh tampil di daftar.')
            ->assertDontSee('Cuplikan baris polos tidak boleh tampil di daftar.')
            ->assertDontSee('scroll-mt-', false)
            ->assertDontSee('neutral-', false)
            ->assertDontSee('max-w-3xl', false);

        $html = $response->getContent();

        $this->assertMatchesRegularExpression('/<div\b[^>]*\bclass="kabar-halaman"[^>]*>/', $html);
        $this->assertDoesNotMatchRegularExpression('/<div\b[^>]*\bclass="(?:[^"]*\s)?kabar(?:\s[^"]*)?"/', $html);
        $this->assertMatchesRegularExpression(
            '/<header\b[^>]*class="kabar-judul"[^>]*>.*?<h1\b(?=[^>]*id="kabar-heading")(?=[^>]*tabindex="-1")[^>]*>\s*Kabar\s*<\/h1>.*?<a\b(?=[^>]*href="'.preg_quote(route('galeri'), '/').'")(?=[^>]*wire:navigate)(?=[^>]*class="[^"]*\bkabar-tautan\b[^"]*")[^>]*>\s*Galeri\s*<svg\b[^>]*aria-hidden="true"[^>]*>.*?<\/svg>\s*<\/a>.*?<\/header>/s',
            $html,
        );

        $urlSorotan = $sorotan->urlGambar();
        $urlBarisBerfoto = $barisBerfoto->urlGambar();
        $this->assertNotNull($urlSorotan);
        $this->assertNotNull($urlBarisBerfoto);

        $this->assertSame(1, preg_match_all('/<a\b[^>]*class="[^"]*\bsorotan\b[^"]*"[^>]*>/', $html));
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('kabar.detail', $sorotan), '/').'")(?=[^>]*wire:navigate)(?=[^>]*class="sorotan")[^>]*>(?:\s|<!--.*?-->)*<img\b(?=[^>]*src="'.preg_quote($urlSorotan, '/').'")(?=[^>]*alt="")(?=[^>]*loading="lazy")[^>]*>(?:\s|<!--.*?-->)*<span\b[^>]*class="meta"[^>]*>(?:\s|<!--.*?-->)*<time\b[^>]*datetime="2026-11-28T10:00:00\+07:00"[^>]*>\s*28 November 2026\s*<\/time>(?:\s|<!--.*?-->)*<\/span>(?:\s|<!--.*?-->)*<h2>\s*Survei Pengukuran Lahan\s*<\/h2>(?:\s|<!--.*?-->)*<\/a>/s',
            $html,
        );

        $this->assertSame(2, preg_match_all('/<a\b[^>]*class="[^"]*\bbaris\b[^"]*"[^>]*>/', $html));

        $this->assertSame(
            1,
            preg_match(
                '/<li\b[^>]*wire:key="kabar-'.$barisBerfoto->id.'"[^>]*>(.*?)<\/li>/s',
                $html,
                $itemBerfoto,
            ),
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('kabar.detail', $barisBerfoto), '/').'")(?=[^>]*wire:navigate)(?=[^>]*class="[^"]*\bbaris\b[^"]*\bberfoto\b[^"]*")[^>]*>(?:\s|<!--.*?-->)*<div\b[^>]*class="tgl"[^>]*>(?:\s|<!--.*?-->)*<time\b(?=[^>]*class="angka")(?=[^>]*datetime="2026-11-28T08:00:00\+07:00")[^>]*>\s*<b>28<\/b>\s*<span>Nov<\/span>\s*<\/time>(?:\s|<!--.*?-->)*<\/div>(?:\s|<!--.*?-->)*<div>(?:\s|<!--.*?-->)*<h2>\s*Rancangan Masjid Dipamerkan\s*<\/h2>(?:\s|<!--.*?-->)*<img\b(?=[^>]*class="baris-foto")(?=[^>]*src="'.preg_quote($urlBarisBerfoto, '/').'")(?=[^>]*alt="")(?=[^>]*loading="lazy")[^>]*>(?:\s|<!--.*?-->)*<\/div>(?:\s|<!--.*?-->)*<\/a>/s',
            $itemBerfoto[1],
        );

        $this->assertSame(
            1,
            preg_match(
                '/<li\b[^>]*wire:key="kabar-'.$barisPolos->id.'"[^>]*>(.*?)<\/li>/s',
                $html,
                $itemPolos,
            ),
        );
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote(route('kabar.detail', $barisPolos), '/').'")(?=[^>]*wire:navigate)(?=[^>]*class="baris")[^>]*>(?:\s|<!--.*?-->)*<div\b[^>]*class="tgl"[^>]*>(?:\s|<!--.*?-->)*<time\b(?=[^>]*class="angka")(?=[^>]*datetime="2026-11-20T09:00:00\+07:00")[^>]*>\s*<b>20<\/b>\s*<span>Nov<\/span>\s*<\/time>(?:\s|<!--.*?-->)*<\/div>(?:\s|<!--.*?-->)*<div>(?:\s|<!--.*?-->)*<h2>\s*Jadwal Imam Desember\s*<\/h2>(?:\s|<!--.*?-->)*<\/div>(?:\s|<!--.*?-->)*<\/a>/s',
            $itemPolos[1],
        );
        $this->assertStringNotContainsString('<img', $itemPolos[1]);
    }

    public function test_label_tahun_markup(): void
    {
        Carbon::setTestNow(Carbon::parse('2025-05-10 09:00:00', 'Asia/Jakarta'));
        $kabar2025 = Kabar::factory()->create([
            'judul' => 'Kabar Mei 2025',
            'gambar' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
        $kabar2026 = Kabar::factory()->create([
            'judul' => 'Kabar November 2026',
            'gambar' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        $response = $this->get(route('kabar'));
        $response->assertOk()
            ->assertSeeInOrder(['Kabar November 2026', '2025', 'Kabar Mei 2025']);

        $html = $response->getContent();

        $this->assertSame(1, preg_match_all('/<p\b[^>]*class="[^"]*\bkabar-tahun\b[^"]*"[^>]*>/', $html));
        $this->assertDoesNotMatchRegularExpression('/<p\b[^>]*class="[^"]*\bkabar-tahun\b[^"]*"[^>]*>\s*2026\s*<\/p>/', $html);
        $this->assertMatchesRegularExpression(
            '/<p\b(?=[^>]*class="kabar-tahun")(?=[^>]*id="kabar-tahun-2025")[^>]*>\s*2025\s*<\/p>(?:\s|<!--.*?-->)*<ul\b(?=[^>]*class="kabar-daftar")(?=[^>]*aria-labelledby="kabar-tahun-2025")[^>]*>/s',
            $html,
        );

        $this->assertSame(
            1,
            preg_match(
                '/<li\b[^>]*wire:key="kabar-'.$kabar2025->id.'"[^>]*>(.*?)<\/li>/s',
                $html,
                $item2025,
            ),
        );
        $this->assertMatchesRegularExpression('/<b>10<\/b>\s*<span>Mei<\/span>/', $item2025[1]);
        $this->assertDoesNotMatchRegularExpression('/<span\b[^>]*>[^<]*2025[^<]*<\/span>/', $item2025[1]);

        $this->assertSame(
            1,
            preg_match(
                '/<ul\b[^>]*class="kabar-daftar"[^>]*>(.*?)<\/ul>/s',
                $html,
                $daftarPertama,
            ),
        );
        $this->assertStringContainsString($kabar2026->judul, $daftarPertama[1]);
        $this->assertStringNotContainsString('aria-labelledby', $daftarPertama[0]);
    }

    public function test_kosong(): void
    {
        $response = $this->get(route('kabar'));
        $response->assertOk()
            ->assertSee('Belum ada kabar. Pengumuman dan berita masjid akan tampil di sini.')
            ->assertSee('Lihat kegiatan')
            ->assertDontSee('kabar-kolom', false)
            ->assertDontSee('Halaman 1 dari');

        $this->assertMatchesRegularExpression(
            '/<p\b[^>]*class="kabar-kosong"[^>]*>\s*Belum ada kabar\. Pengumuman dan berita masjid akan tampil di sini\.<br>\s*<a\b(?=[^>]*href="'.preg_quote(route('kegiatan'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Lihat kegiatan\s*<\/a>\s*<\/p>/s',
            $response->getContent(),
        );
    }

    public function test_komponen_baris_tahun_opsional(): void
    {
        Carbon::setTestNow(Carbon::parse('2025-05-10 09:00:00', 'Asia/Jakarta'));
        $kabarTahunLalu = Kabar::factory()->create([
            'judul' => 'Laporan Qurban 2025',
            'gambar' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-05-12 09:00:00', 'Asia/Jakarta'));
        $kabarTahunIni = Kabar::factory()->create([
            'judul' => 'Kajian Mei 2026',
            'gambar' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        $htmlTahunLalu = Blade::render(
            '<x-kabar-baris :kabar="$kabar" tingkat="h3" :dengan-tahun="true" />',
            ['kabar' => $kabarTahunLalu],
        );

        $this->assertMatchesRegularExpression('/<time\b(?=[^>]*class="angka")[^>]*>.*?<b>10<\/b>\s*<span>Mei 2025<\/span>.*?<\/time>/s', $htmlTahunLalu);
        $this->assertMatchesRegularExpression('/<h3>\s*Laporan Qurban 2025\s*<\/h3>/', $htmlTahunLalu);
        $this->assertStringNotContainsString('<h2>', $htmlTahunLalu);

        $htmlTahunIni = Blade::render(
            '<x-kabar-baris :kabar="$kabar" tingkat="h3" :dengan-tahun="true" />',
            ['kabar' => $kabarTahunIni],
        );

        $this->assertMatchesRegularExpression('/<b>12<\/b>\s*<span>Mei<\/span>/', $htmlTahunIni);
        $this->assertDoesNotMatchRegularExpression('/<span\b[^>]*>[^<]*2026[^<]*<\/span>/', $htmlTahunIni);
        $this->assertMatchesRegularExpression('/<h3>\s*Kajian Mei 2026\s*<\/h3>/', $htmlTahunIni);

        $htmlTingkatLain = Blade::render(
            '<x-kabar-baris :kabar="$kabar" tingkat="h1" />',
            ['kabar' => $kabarTahunIni],
        );

        $this->assertMatchesRegularExpression('/<h3>\s*Kajian Mei 2026\s*<\/h3>/', $htmlTingkatLain);
        $this->assertStringNotContainsString('<h1>', $htmlTingkatLain);
    }

    public function test_css_kabar(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertIsString($css);

        $posKabar = strpos($css, '/* Kabar */');
        $this->assertNotFalse($posKabar);
        $bagianKabar = substr($css, $posKabar);

        $this->assertMatchesRegularExpression(
            '/main:has\(>\s*\.kegiatan\)[^{}]*main:has\(>\s*\.kabar-halaman\)[^{}]*main:has\(>\s*\.kabar-detail\)(?:,[^{}]*)?\s*\{/s',
            $css,
        );
        $this->assertMatchesRegularExpression('/\.kegiatan-judul,\s*\.kabar-judul(?:,[^{}]*)?\s*\{/', $css);
        $this->assertMatchesRegularExpression('/\.kegiatan-judul\s+h1,\s*\.kabar-judul\s+h1(?:,[^{}]*)?\s*\{/', $css);
        $this->assertMatchesRegularExpression('/\.kegiatan-tautan,\s*\.kabar-tautan(?:,[^{}]*)?\s*\{/', $css);
        $this->assertMatchesRegularExpression('/\.kegiatan-tautan\s+svg,\s*\.kabar-tautan\s+svg(?:,[^{}]*)?\s*\{/', $css);
        $this->assertMatchesRegularExpression(
            '/\.kegiatan-judul,\s*\.kabar-judul(?:,[^{}]*)?\s*\{[^}]*padding-block:\s*20px\s+8px\s*;/s',
            $css,
        );
        $this->assertMatchesRegularExpression(
            '/\.kegiatan-judul\s+h1,\s*\.kabar-judul\s+h1(?:,[^{}]*)?\s*\{[^}]*font-size:\s*2\.1rem\s*;/s',
            $css,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-judul\s+h1\s*\{[^}]*scroll-margin-top:\s*0\.5rem\s*;/s',
            $bagianKabar,
        );

        // Selektor Beranda .baris/.sorotan h3 sudah diperluas ke :is(h2, h3).
        $this->assertDoesNotMatchRegularExpression('/\.(?:baris|sorotan)(?::hover)?\s+h3\b/', $css);
        $this->assertMatchesRegularExpression('/^\.baris:hover\s+:is\(h2,\s*h3\)\s*\{/m', $css);
        $this->assertMatchesRegularExpression('/^\.baris\s+:is\(h2,\s*h3\)\s*\{/m', $css);
        $this->assertMatchesRegularExpression('/^\.sorotan:hover\s+:is\(h2,\s*h3\)\s*\{/m', $css);
        $this->assertSame(2, preg_match_all('/^\s*\.sorotan\s+:is\(h2,\s*h3\)\s*\{/m', $css));

        // Sorotan, daftar, baris, foto baris, label tahun, kosong, dan hover di bagian /* Kabar */.
        $this->assertMatchesRegularExpression(
            '/\.kabar-halaman\s+\.sorotan\s*\{(?=[^}]*border-bottom:\s*0\s*;)(?=[^}]*padding-block:\s*4px\s+14px\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-halaman\s+\.sorotan\s+\.meta\s*\{[^}]*font-size:\s*0\.85rem\s*;/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-halaman\s+\.sorotan\s+:is\(h2,\s*h3\)\s*\{(?=[^}]*font:\s*700\s+1\.25rem\s*\/\s*1\.3\s+var\(--font-judul\)\s*;)(?=[^}]*text-wrap:\s*balance\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-daftar\s*\{(?=[^}]*list-style:\s*none\s*;)(?=[^}]*padding:\s*0\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-daftar\s+li\s*\+\s*li\s*\{[^}]*border-top:\s*1px\s+solid\s+var\(--color-garis\)\s*;/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-halaman\s+\.sorotan\s*\+\s*\.kabar-kolom\s*>\s*\.kabar-daftar:first-child\s*\{[^}]*border-top:\s*1px\s+solid\s+var\(--color-garis\)\s*;/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-halaman\s+\.baris(?:,\s*\.kabar-daftar\s+\.baris)?\s*\{(?=[^}]*align-items:\s*center\s*;)(?=[^}]*min-height:\s*44px\s*;)(?=[^}]*padding-block:\s*12px\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.baris\.berfoto\s*\{[^}]*align-items:\s*start\s*;/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.baris\.berfoto\s+\.tgl\s*\{[^}]*padding-top:\s*2px\s*;/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.baris\.berfoto\s+:is\(h2,\s*h3\)\s*\{[^}]*text-wrap:\s*pretty\s*;/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/^\.baris-foto\s*\{(?=[^}]*display:\s*block\s*;)(?=[^}]*width:\s*100%\s*;)(?=[^}]*max-width:\s*400px\s*;)(?=[^}]*height:\s*auto\s*;)(?=[^}]*max-height:\s*280px\s*;)(?=[^}]*margin-top:\s*10px\s*;)(?=[^}]*object-fit:\s*cover\s*;)(?=[^}]*border-radius:\s*14px\s*;)(?=[^}]*background:\s*var\(--color-batu-2\)\s*;)[^}]*\}/ms',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-tahun\s*\{(?=[^}]*display:\s*flex\s*;)(?=[^}]*align-items:\s*center\s*;)(?=[^}]*gap:\s*12px\s*;)(?=[^}]*padding-block:\s*28px\s+10px\s*;)(?=[^}]*font:\s*800\s+1\.35rem\s*\/\s*1\s+var\(--font-judul\)\s*;)(?=[^}]*letter-spacing:\s*-0\.01em\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-tahun::after\s*\{(?=[^}]*content:\s*\'\'\s*;)(?=[^}]*flex:\s*1\s*;)(?=[^}]*border-top:\s*1px\s+solid\s+var\(--color-garis\)\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-tahun\s*\+\s*\.kabar-daftar\s*\{[^}]*border-top:\s*0\s*;/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-kosong\s*\{(?=[^}]*padding-block:\s*20px\s+8px\s*;)(?=[^}]*font-size:\s*1rem\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-kosong\s+a\s*\{(?=[^}]*display:\s*inline-flex\s*;)(?=[^}]*min-height:\s*44px\s*;)(?=[^}]*font-weight:\s*700\s*;)(?=[^}]*color:\s*var\(--color-emas-teks\)\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/@media\s*\(hover:\s*hover\)\s*\{[^@]*\.kabar-halaman\s+\.sorotan:hover\s+:is\(h2,\s*h3\)[^}]*text-decoration:\s*underline\s*;/s',
            $bagianKabar,
        );

        // Responsif tablet >=720px dan desktop >=1080px di bagian /* Kabar */.
        $posTablet = strpos($bagianKabar, '@media (min-width: 720px)');
        $this->assertNotFalse($posTablet);
        $posDesktop = strpos($bagianKabar, '@media (min-width: 1080px)');
        $this->assertNotFalse($posDesktop);

        $cssTablet = substr($bagianKabar, $posTablet, $posDesktop - $posTablet);
        $this->assertMatchesRegularExpression('/\.kabar-halaman\s+\.sorotan\s*\{[^}]*padding-block:\s*8px\s+16px\s*;/s', $cssTablet);
        $this->assertMatchesRegularExpression('/\.kabar-halaman\s+\.sorotan\s+:is\(h2,\s*h3\)\s*\{[^}]*font-size:\s*1\.35rem\s*;/s', $cssTablet);
        $this->assertMatchesRegularExpression('/\.kabar-halaman\s+\.baris\s+:is\(h2,\s*h3\)(?:,\s*\.kabar-daftar\s+\.baris\s+:is\(h2,\s*h3\))?\s*\{[^}]*font-size:\s*1\.1rem\s*;/s', $cssTablet);

        $cssDesktop = substr($bagianKabar, $posDesktop);
        $this->assertMatchesRegularExpression(
            '/\.kabar-halaman\s+\.sorotan\s*\{(?=[^}]*grid-template-columns:\s*minmax\(0,\s*520px\)\s+minmax\(0,\s*1fr\)\s*;)(?=[^}]*gap:\s*40px\s*;)(?=[^}]*padding-block:\s*8px\s+24px\s*;)[^}]*\}/s',
            $cssDesktop,
        );
        $this->assertMatchesRegularExpression('/\.kabar-halaman\s+\.sorotan\s+img\s*\{[^}]*aspect-ratio:\s*16\s*\/\s*9\s*;/s', $cssDesktop);
        $this->assertMatchesRegularExpression(
            '/\.kabar-halaman\s+\.sorotan\s+:is\(h2,\s*h3\)\s*\{(?=[^}]*font-size:\s*1\.75rem\s*;)(?=[^}]*max-width:\s*22ch\s*;)[^}]*\}/s',
            $cssDesktop,
        );
        $this->assertMatchesRegularExpression('/\.kabar-halaman\s+\.sorotan\s+\.meta\s*\{[^}]*font-size:\s*0\.95rem\s*;/s', $cssDesktop);
        $this->assertMatchesRegularExpression(
            '/\.kabar-kolom\s*\{(?=[^}]*column-count:\s*2\s*;)(?=[^}]*column-gap:\s*64px\s*;)(?=[^}]*border-top:\s*1px\s+solid\s+var\(--color-garis\)\s*;)[^}]*\}/s',
            $cssDesktop,
        );
        $this->assertMatchesRegularExpression('/\.kabar-kolom\s+li,\s*\.kabar-kolom\s+\.kabar-tahun\s*\{[^}]*break-inside:\s*avoid\s*;/s', $cssDesktop);
        $this->assertMatchesRegularExpression(
            '/\.kabar-kolom\s+\.kabar-daftar\s+li\s*\{(?=[^}]*border-top:\s*0\s*;)(?=[^}]*border-bottom:\s*1px\s+solid\s+var\(--color-garis\)\s*;)[^}]*\}/s',
            $cssDesktop,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-kolom\s+\.kabar-tahun\s*\{(?=[^}]*column-span:\s*all\s*;)(?=[^}]*padding-top:\s*32px\s*;)[^}]*\}/s',
            $cssDesktop,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-halaman\s+\.sorotan\s*\+\s*\.kabar-kolom\s*>\s*\.kabar-daftar:first-child\s*\{[^}]*border-top:\s*0\s*;/s',
            $cssDesktop,
        );

        // Aturan desain: tidak menambah color-aktif, grafit-garis, box-shadow, atau .kabar { baru.
        $this->assertSame(2, substr_count($css, 'color-aktif'));
        $this->assertStringNotContainsString('grafit-garis', $bagianKabar);
        $this->assertStringNotContainsString('box-shadow', $bagianKabar);
        $this->assertSame(1, preg_match_all('/\.kabar\s*\{/', $css));
    }

    public function test_paginasi_pola_donatur(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            Carbon::setTestNow(Carbon::parse(sprintf('2026-11-%02d 09:00:00', $i), 'Asia/Jakarta'));
            Kabar::factory()->create([
                'judul' => sprintf('Kabar Paginasi %02d', $i),
                'gambar' => null,
                'tampil' => true,
            ]);
        }

        Carbon::setTestNow(Carbon::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        // Halaman 1: hanya Berikutnya, tanpa Sebelumnya, kelas pola Donatur, tanpa kelas lama.
        $halamanSatu = $this->get(route('kabar'));
        $halamanSatu->assertOk()
            ->assertSee('Halaman 1 dari 3')
            ->assertDontSee('Sebelumnya');

        $navSatu = $this->ambilNavPaginasi($halamanSatu->getContent(), 'Navigasi halaman kabar');
        $this->assertStringNotContainsString('Sebelumnya', $navSatu);
        $this->assertStringNotContainsString('wire:click="previousPage"', $navSatu);
        $this->assertStringNotContainsString('aria-disabled', $navSatu);
        $this->assertStringNotContainsString('bg-white', $navSatu);
        $this->assertStringNotContainsString('neutral-', $navSatu);
        $this->assertStringNotContainsString('rounded-lg', $navSatu);
        $this->assertStringNotContainsString('text-teks', $navSatu);
        $this->assertStringNotContainsString('border-garis', $navSatu);
        $this->assertStringNotContainsString('--color-', $navSatu);
        $this->assertStringNotContainsString('font-judul', $navSatu);
        $this->assertDoesNotMatchRegularExpression('/\border-/', $navSatu);

        $this->assertMatchesRegularExpression(
            '/<p\b[^>]*>\s*Halaman 1 dari 3\s*<\/p>.*?<button\b(?=[^>]*type="button")(?=[^>]*wire:click="nextPage")(?=[^>]*\bmin-h-\[48px\])(?=[^>]*\brounded-full\b)(?=[^>]*\bborder-\[1\.5px\])(?=[^>]*\bborder-current\/55\b)(?=[^>]*\bcol-start-2\b)(?=[^>]*\bjustify-self-end\b)(?=[^>]*min-\[720px\]:col-start-3\b)(?=[^>]*min-\[720px\]:row-start-1\b)[^>]*>\s*Berikutnya\s*<svg\b[^>]*aria-hidden="true"[^>]*>.*?M9 6l6 6-6 6.*?<\/svg>\s*<\/button>/s',
            $navSatu,
        );

        // Halaman 2: urutan DOM info -> Sebelumnya -> Berikutnya, keduanya aktif.
        $halamanDua = $this->get(route('kabar', ['page' => 2]));
        $halamanDua->assertOk()
            ->assertSee('Halaman 2 dari 3');

        $navDua = $this->ambilNavPaginasi($halamanDua->getContent(), 'Navigasi halaman kabar');
        $this->assertStringNotContainsString('aria-disabled', $navDua);
        $this->assertStringNotContainsString('bg-white', $navDua);
        $this->assertStringNotContainsString('neutral-', $navDua);
        $this->assertStringNotContainsString('rounded-lg', $navDua);

        $this->assertMatchesRegularExpression(
            '/<p\b[^>]*>\s*Halaman 2 dari 3\s*<\/p>.*?<button\b(?=[^>]*type="button")(?=[^>]*wire:click="previousPage")(?=[^>]*\bmin-h-\[48px\])(?=[^>]*\brounded-full\b)(?=[^>]*\bborder-\[1\.5px\])(?=[^>]*\bborder-current\/55\b)(?=[^>]*\bcol-start-1\b)(?=[^>]*\bjustify-self-start\b)(?=[^>]*min-\[720px\]:row-start-1\b)[^>]*>\s*<svg\b[^>]*aria-hidden="true"[^>]*>.*?M15 6l-6 6 6 6.*?<\/svg>\s*Sebelumnya\s*<\/button>.*?<button\b(?=[^>]*type="button")(?=[^>]*wire:click="nextPage")(?=[^>]*\bmin-h-\[48px\])(?=[^>]*\brounded-full\b)(?=[^>]*\bborder-\[1\.5px\])(?=[^>]*\bborder-current\/55\b)(?=[^>]*\bcol-start-2\b)(?=[^>]*\bjustify-self-end\b)(?=[^>]*min-\[720px\]:col-start-3\b)(?=[^>]*min-\[720px\]:row-start-1\b)[^>]*>\s*Berikutnya\s*<svg\b[^>]*aria-hidden="true"[^>]*>.*?M9 6l6 6-6 6.*?<\/svg>\s*<\/button>/s',
            $navDua,
        );

        // Halaman 3: hanya Sebelumnya, tanpa Berikutnya.
        $halamanTiga = $this->get(route('kabar', ['page' => 3]));
        $halamanTiga->assertOk()
            ->assertSee('Halaman 3 dari 3')
            ->assertDontSee('Berikutnya');

        $navTiga = $this->ambilNavPaginasi($halamanTiga->getContent(), 'Navigasi halaman kabar');
        $this->assertStringNotContainsString('Berikutnya', $navTiga);
        $this->assertStringNotContainsString('wire:click="nextPage"', $navTiga);
        $this->assertStringNotContainsString('aria-disabled', $navTiga);
        $this->assertMatchesRegularExpression(
            '/<p\b[^>]*>\s*Halaman 3 dari 3\s*<\/p>.*?<button\b(?=[^>]*type="button")(?=[^>]*wire:click="previousPage")(?=[^>]*\bmin-h-\[48px\])(?=[^>]*\brounded-full\b)(?=[^>]*\bborder-\[1\.5px\])(?=[^>]*\bborder-current\/55\b)[^>]*>\s*<svg\b[^>]*aria-hidden="true"[^>]*>.*?M15 6l-6 6 6 6.*?<\/svg>\s*Sebelumnya\s*<\/button>/s',
            $navTiga,
        );

        // Perilaku Livewire tetap menggulir ke judul kabar.
        $skripGulir = "document.getElementById('kabar-heading')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })";
        Livewire::test('pages::kabar')
            ->assertSee('Halaman 1 dari 3')
            ->call('nextPage')
            ->assertSee('Halaman 2 dari 3')
            ->assertJs($skripGulir)
            ->call('previousPage')
            ->assertSee('Halaman 1 dari 3')
            ->assertJs($skripGulir);

        // Satu halaman saja: tidak ada elemen <nav di dalam isi halaman.
        Kabar::query()->delete();

        for ($i = 1; $i <= 3; $i++) {
            Carbon::setTestNow(Carbon::parse(sprintf('2026-11-%02d 09:00:00', $i), 'Asia/Jakarta'));
            Kabar::factory()->create([
                'judul' => sprintf('Kabar Tunggal %02d', $i),
                'gambar' => null,
                'tampil' => true,
            ]);
        }

        Carbon::setTestNow(Carbon::parse('2026-12-05 15:00:00', 'Asia/Jakarta'));

        $satuHalaman = $this->get(route('kabar'));
        $satuHalaman->assertOk()
            ->assertDontSee('Navigasi halaman kabar')
            ->assertDontSee('Halaman 1 dari');

        $this->assertSame(
            1,
            preg_match('/<main\b[^>]*id="isi"[^>]*>(.*?)<\/main>/s', $satuHalaman->getContent(), $mainCocok),
        );
        $this->assertStringNotContainsString('<nav', $mainCocok[1]);
    }

    public function test_detail_susunan_dan_tanggal(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 09:00:00', 'Asia/Jakarta'));
        $kabarJumat = Kabar::factory()->create([
            'judul' => 'Rancangan Masjid Dipamerkan',
            'isi' => '<p>Gambar rancangan dan maket masjid baru bisa dilihat di serambi selatan.</p>',
            'gambar' => 'kabar/rancangan.webp',
            'tautan_album' => 'https://drive.google.com/drive/folders/rancangan2026',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-06 08:00:00', 'Asia/Jakarta'));
        $kabarAhad = Kabar::factory()->create([
            'judul' => 'Tabligh Akbar Ahad Pagi',
            'isi' => '<p>Kajian pekan ini diganti tabligh akbar di ruang utama.</p>',
            'gambar' => null,
            'tautan_album' => 'http://tidak-aman.example.com/album',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-06 10:00:00', 'Asia/Jakarta'));

        $responseJumat = $this->get(route('kabar.detail', $kabarJumat));
        $responseJumat->assertOk()
            ->assertDontSee('neutral-', false)
            ->assertDontSee('max-w-3xl', false);

        $htmlJumat = $responseJumat->getContent();

        $this->assertMatchesRegularExpression(
            '/<nav\b[^>]*aria-label="Navigasi kembali"[^>]*>(?:\s|<!--.*?-->)*<a\b(?=[^>]*href="'.preg_quote(route('kabar'), '/').'")(?=[^>]*wire:navigate)(?=[^>]*class="[^"]*\bkabar-kembali\b[^"]*")[^>]*>(?:\s|<!--.*?-->)*<svg\b[^>]*aria-hidden="true"[^>]*>.*?M13 4 7 10l6 6.*?<\/svg>\s*Kabar\s*<\/a>(?:\s|<!--.*?-->)*<\/nav>/s',
            $htmlJumat,
        );

        $this->assertMatchesRegularExpression(
            '/<p\b[^>]*class="[^"]*\bkabar-tanggal\b[^"]*"[^>]*>(?:\s|<!--.*?-->)*<time\b(?![^>]*\bangka\b)[^>]*datetime="2026-12-04T09:00:00\+07:00"(?![^>]*\bangka\b)[^>]*>\s*Jumat, 4 Desember 2026\s*<\/time>(?:\s|<!--.*?-->)*<\/p>/s',
            $htmlJumat,
        );

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="https:\/\/drive\.google\.com\/drive\/folders\/rancangan2026")(?=[^>]*target="_blank")(?=[^>]*rel="noopener noreferrer")[^>]*>.*?Buka album foto.*?<span\b[^>]*class="[^"]*\bsr-only\b[^"]*"[^>]*>\s*\(buka di tab baru\)\s*<\/span>.*?<\/a>/s',
            $htmlJumat,
        );

        $posisiKembali = strpos($htmlJumat, 'aria-label="Navigasi kembali"');
        $posisiJudul = strpos($htmlJumat, '<h1>Rancangan Masjid Dipamerkan</h1>');
        $posisiTanggal = strpos($htmlJumat, 'Jumat, 4 Desember 2026');
        $posisiBagikan = strpos($htmlJumat, 'data-bagikan');
        $posisiFoto = strpos($htmlJumat, 'class="kabar-foto"');
        $posisiIsi = strpos($htmlJumat, 'class="isi-tulisan"');
        $posisiAlbum = strpos($htmlJumat, 'Buka album foto');
        $posisiLainnya = strpos($htmlJumat, 'Kabar lainnya');

        foreach ([
            'kembali' => $posisiKembali,
            'judul' => $posisiJudul,
            'tanggal' => $posisiTanggal,
            'bagikan' => $posisiBagikan,
            'foto' => $posisiFoto,
            'isi' => $posisiIsi,
            'album' => $posisiAlbum,
            'lainnya' => $posisiLainnya,
        ] as $nama => $pos) {
            $this->assertNotFalse($pos, "Bagian {$nama} tidak ditemukan pada detail kabar.");
        }

        $this->assertLessThan($posisiJudul, $posisiKembali);
        $this->assertLessThan($posisiTanggal, $posisiJudul);
        $this->assertLessThan($posisiBagikan, $posisiTanggal);
        $this->assertLessThan($posisiFoto, $posisiBagikan);
        $this->assertLessThan($posisiIsi, $posisiFoto);
        $this->assertLessThan($posisiAlbum, $posisiIsi);
        $this->assertLessThan($posisiLainnya, $posisiAlbum);

        $responseAhad = $this->get(route('kabar.detail', $kabarAhad));
        $responseAhad->assertOk()
            ->assertDontSee('Buka album foto')
            ->assertDontSee('http://tidak-aman.example.com/album', false);

        $this->assertMatchesRegularExpression(
            '/<p\b[^>]*class="[^"]*\bkabar-tanggal\b[^"]*"[^>]*>(?:\s|<!--.*?-->)*<time\b(?![^>]*\bangka\b)[^>]*datetime="2026-12-06T08:00:00\+07:00"(?![^>]*\bangka\b)[^>]*>\s*Ahad, 6 Desember 2026\s*<\/time>(?:\s|<!--.*?-->)*<\/p>/s',
            $responseAhad->getContent(),
        );
    }

    public function test_detail_foto_dialog(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-06 10:00:00', 'Asia/Jakarta'));

        $berfoto = Kabar::factory()->create([
            'judul' => 'Pameran Maket Masjid',
            'gambar' => 'kabar/pameran.webp',
            'tampil' => true,
        ]);

        $tanpaFoto = Kabar::factory()->create([
            'judul' => 'Pengumuman Tanpa Foto',
            'gambar' => null,
            'tampil' => true,
        ]);

        $urlGambar = $berfoto->urlGambar();
        $this->assertNotNull($urlGambar);

        $htmlBerfoto = $this->get(route('kabar.detail', $berfoto))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<div\b(?=[^>]*class="[^"]*\bkabar-foto\b[^"]*")(?=[^>]*\bx-data\b)[^>]*>(.*?)<\/div>/s',
            $htmlBerfoto,
        );
        $this->assertSame(
            1,
            preg_match('/<div\b(?=[^>]*class="[^"]*\bkabar-foto\b[^"]*")(?=[^>]*\bx-data\b)[^>]*>(.*?)<\/div>/s', $htmlBerfoto, $bagianFoto),
        );

        $this->assertStringNotContainsString('target="_blank"', $bagianFoto[1]);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*class="[^"]*\bkabar-foto-buka\b[^"]*")(?=[^>]*href="'.preg_quote($urlGambar, '/').'")(?=[^>]*aria-label="Lihat foto layar penuh")(?=[^>]*x-on:click\.prevent="\$refs\.dialog\.showModal\(\)")(?![^>]*target="_blank")[^>]*>(?:\s|<!--.*?-->)*<img\b(?=[^>]*src="'.preg_quote($urlGambar, '/').'")(?=[^>]*alt="")(?=[^>]*loading="lazy")[^>]*>(?:\s|<!--.*?-->)*<\/a>/s',
            $bagianFoto[1],
        );
        $this->assertMatchesRegularExpression(
            '/<dialog\b(?=[^>]*x-ref="dialog")(?=[^>]*class="[^"]*\bkabar-dialog\b[^"]*")(?=[^>]*aria-label="Foto kabar: Pameran Maket Masjid")(?=[^>]*x-on:click="if \(\$event\.target === \$el\) \$el\.close\(\)")[^>]*>(?:\s|<!--.*?-->)*<img\b(?=[^>]*src="'.preg_quote($urlGambar, '/').'")(?=[^>]*alt="")(?=[^>]*loading="lazy")[^>]*>(?:\s|<!--.*?-->)*<button\b(?=[^>]*type="button")(?=[^>]*class="[^"]*\bkabar-dialog-tutup\b[^"]*")(?=[^>]*x-on:click="\$refs\.dialog\.close\(\)")[^>]*>\s*Tutup\s*<\/button>(?:\s|<!--.*?-->)*<\/dialog>/s',
            $bagianFoto[1],
        );

        $this->get(route('kabar.detail', $tanpaFoto))
            ->assertOk()
            ->assertDontSee('kabar-foto', false)
            ->assertDontSee('<dialog', false);
    }

    public function test_kabar_lainnya(): void
    {
        Carbon::setTestNow(Carbon::parse('2025-05-10 09:00:00', 'Asia/Jakarta'));
        $tersemat2025 = Kabar::factory()->create([
            'judul' => 'Arsip Qurban 2025 Disematkan',
            'gambar' => null,
            'sematkan_sampai' => '2026-12-20',
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-10-01 09:00:00', 'Asia/Jakarta'));
        $kabarKedua = Kabar::factory()->create([
            'judul' => 'Kabar Oktober 2026',
            'gambar' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-10 09:00:00', 'Asia/Jakarta'));
        $kabarKetiga = Kabar::factory()->create([
            'judul' => 'Kabar November Awal',
            'gambar' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-20 09:00:00', 'Asia/Jakarta'));
        $kabarKeempat = Kabar::factory()->create([
            'judul' => 'Kabar November Akhir',
            'gambar' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-05 09:00:00', 'Asia/Jakarta'));
        $kabarKelima = Kabar::factory()->create([
            'judul' => 'Kabar Yang Sedang Dibuka',
            'gambar' => null,
            'tampil' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-06 08:00:00', 'Asia/Jakarta'));
        Kabar::factory()->create([
            'judul' => 'Kabar Tersembunyi Paling Baru',
            'gambar' => null,
            'tampil' => false,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-06 10:00:00', 'Asia/Jakarta'));

        $response = $this->get(route('kabar.detail', $kabarKelima));
        $response->assertOk();
        $html = $response->getContent();

        $this->assertMatchesRegularExpression('/<div\b[^>]*\bclass="kabar-detail"[^>]*>/', $html);
        $this->assertDoesNotMatchRegularExpression('/<div\b[^>]*\bclass="(?:[^"]*\s)?kabar(?:\s[^"]*)?"/', $html);

        $xpath = $this->xpathDariHtml($html);
        $susun = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' kabar-detail ')]/div[contains(concat(' ', normalize-space(@class), ' '), ' kabar-susun ')]");
        $this->assertNotFalse($susun);
        $this->assertSame(1, $susun->length);

        $anakSusun = $xpath->query('./article|./aside', $susun->item(0));
        $this->assertNotFalse($anakSusun);
        $this->assertSame(2, $anakSusun->length);
        $this->assertSame('article', $anakSusun->item(0)?->nodeName);
        $this->assertSame('kabar-artikel', trim((string) $anakSusun->item(0)?->attributes?->getNamedItem('class')?->nodeValue));
        $this->assertSame('aside', $anakSusun->item(1)?->nodeName);
        $this->assertSame('kabar-lainnya', trim((string) $anakSusun->item(1)?->attributes?->getNamedItem('class')?->nodeValue));

        $asideNode = $anakSusun->item(1);
        $labelledBy = $asideNode?->attributes?->getNamedItem('aria-labelledby')?->nodeValue;
        $this->assertNotNull($labelledBy);
        $this->assertNotSame('', $labelledBy);

        $judulAside = $xpath->query("./h2[@id='{$labelledBy}']", $asideNode);
        $this->assertNotFalse($judulAside);
        $this->assertSame(1, $judulAside->length);
        $this->assertSame('Kabar lainnya', trim((string) $judulAside->item(0)?->textContent));

        $this->assertSame(1, preg_match('/<aside\b[^>]*class="[^"]*\bkabar-lainnya\b[^"]*"[^>]*>(.*?)<\/aside>/s', $html, $bagianAside));
        $this->assertSame(3, preg_match_all('/<a\b[^>]*class="[^"]*\bbaris\b[^"]*"[^>]*>/', $bagianAside[1]));
        $this->assertSame(3, preg_match_all('/<h3>.*?<\/h3>/s', $bagianAside[1]));
        $this->assertStringNotContainsString($kabarKelima->judul, $bagianAside[1]);
        $this->assertStringNotContainsString('Kabar Tersembunyi Paling Baru', $bagianAside[1]);
        $this->assertStringNotContainsString($tersemat2025->judul, $bagianAside[1]);

        $posKeempat = strpos($bagianAside[1], $kabarKeempat->judul);
        $posKetiga = strpos($bagianAside[1], $kabarKetiga->judul);
        $posKedua = strpos($bagianAside[1], $kabarKedua->judul);
        $this->assertNotFalse($posKeempat);
        $this->assertNotFalse($posKetiga);
        $this->assertNotFalse($posKedua);
        $this->assertLessThan($posKetiga, $posKeempat);
        $this->assertLessThan($posKedua, $posKetiga);

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*class="[^"]*\bkabar-tautan\b[^"]*")(?=[^>]*href="'.preg_quote(route('kabar'), '/').'")(?=[^>]*wire:navigate)[^>]*>\s*Semua kabar\s*<svg\b[^>]*aria-hidden="true"[^>]*>.*?<\/svg>\s*<\/a>/s',
            $bagianAside[1],
        );

        // Baris tahun lalu memuat tahun (Mei 2025); baris tahun ini tanpa tahun.
        $kabarKedua->delete();
        $kabarKetiga->delete();

        $htmlDenganTahunLalu = $this->get(route('kabar.detail', $kabarKelima))
            ->assertOk()
            ->getContent();
        $this->assertSame(1, preg_match('/<aside\b[^>]*class="[^"]*\bkabar-lainnya\b[^"]*"[^>]*>(.*?)<\/aside>/s', $htmlDenganTahunLalu, $asideTahunLalu));
        $this->assertMatchesRegularExpression('/<b>10<\/b>\s*<span>Mei 2025<\/span>/', $asideTahunLalu[1]);
        $this->assertMatchesRegularExpression('/<b>20<\/b>\s*<span>Nov<\/span>/', $asideTahunLalu[1]);

        // Hanya 1 kabar tampil -> tidak ada Kabar lainnya dan tidak ada <aside.
        $tersemat2025->delete();
        $kabarKeempat->delete();

        $this->get(route('kabar.detail', $kabarKelima))
            ->assertOk()
            ->assertDontSee('Kabar lainnya')
            ->assertDontSee('<aside', false);
    }

    public function test_data_bagikan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-06 10:00:00', 'Asia/Jakarta'));

        $kabar = Kabar::factory()->create([
            'judul' => 'Pembangunan Menara Masjid',
            'tampil' => true,
        ]);

        $html = $this->get(route('kabar.detail', $kabar))
            ->assertOk()
            ->getContent();

        $xpath = $this->xpathDariHtml($html);
        $wadah = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' kabar-bagikan ')]")->item(0);
        $this->assertNotNull($wadah);

        $xData = $wadah->attributes?->getNamedItem('x-data')?->nodeValue ?? '';
        $this->assertSame(1, preg_match("/^bagikan\(JSON\.parse\('(.*)'\)\)$/", $xData, $cocokJs));
        $dataBagikan = json_decode(
            (string) json_decode('"'.$cocokJs[1].'"', true, 512, JSON_THROW_ON_ERROR),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        $this->assertSame([
            'judul' => 'Pembangunan Menara Masjid',
            'teks' => 'Kabar Masjid Bukit Palma: Pembangunan Menara Masjid',
            'url' => route('kabar.detail', $kabar),
            'cadangan' => 'salin',
        ], $dataBagikan);

        $this->assertSame(1, preg_match('/<div\b[^>]*class="[^"]*\bkabar-bagikan\b[^"]*"[^>]*>(.*?)<\/div>/s', $html, $isiBagikan));
        $this->assertMatchesRegularExpression(
            '/<button\b(?=[^>]*type="button")(?=[^>]*class="[^"]*\bpil\b[^"]*")(?=[^>]*\bdata-bagikan\b)[^>]*>(?:\s|<!--.*?-->)*<svg\b[^>]*aria-hidden="true"[^>]*>.*?<\/svg>\s*Bagikan\s*<\/button>/s',
            $isiBagikan[1],
        );
        $this->assertMatchesRegularExpression(
            '/<span\b(?=[^>]*class="[^"]*\bkabar-bagikan-status\b[^"]*")(?=[^>]*role="status")(?=[^>]*x-text="status")[^>]*><\/span>/s',
            $isiBagikan[1],
        );
    }

    public function test_css_detail_kabar(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertIsString($css);

        $posKabar = strpos($css, '/* Kabar */');
        $this->assertNotFalse($posKabar);
        $sebelumKabar = substr($css, 0, $posKabar);
        $bagianKabar = substr($css, $posKabar);

        // Selektor .isi-tulisan global (dipakai Profil) tidak diubah.
        $this->assertMatchesRegularExpression(
            '/^\.isi-tulisan\s*\{\s*color:\s*var\(--color-neutral-700\);\s*line-height:\s*1\.65;\s*overflow-wrap:\s*anywhere;/m',
            $sebelumKabar,
        );
        $this->assertStringContainsString('border-inline-start: 3px solid var(--color-neutral-300);', $sebelumKabar);
        $this->assertStringContainsString('text-decoration-color: var(--color-neutral-300);', $sebelumKabar);
        $this->assertDoesNotMatchRegularExpression('/^\.isi-tulisan\s*\{[^@]*font-size:\s*1\.1rem/m', $sebelumKabar);

        // Navigasi kembali, judul, tanggal, Bagikan, foto detail, isi tulisan, album, Kabar lainnya.
        $this->assertMatchesRegularExpression(
            '/\.kabar-kembali\s*\{(?=[^}]*display:\s*inline-flex\s*;)(?=[^}]*align-items:\s*center\s*;)(?=[^}]*gap:\s*2px\s*;)(?=[^}]*min-height:\s*48px\s*;)(?=[^}]*margin-inline-start:\s*-6px\s*;)(?=[^}]*padding-inline-end:\s*8px\s*;)(?=[^}]*font:\s*700\s+1rem\s+var\(--font-judul\)\s*;)(?=[^}]*text-decoration:\s*none\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-kembali\s+svg\s*\{(?=[^}]*width:\s*22px\s*;)(?=[^}]*height:\s*22px\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-artikel\s+h1\s*\{(?=[^}]*font:\s*800\s+1\.75rem\s*\/\s*1\.2\s+var\(--font-judul\)\s*;)(?=[^}]*letter-spacing:\s*-0\.015em\s*;)(?=[^}]*text-wrap:\s*balance\s*;)(?=[^}]*overflow-wrap:\s*anywhere\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-tanggal\s*\{(?=[^}]*margin-top:\s*8px\s*;)(?=[^}]*font-size:\s*1rem\s*;)(?=[^}]*color:\s*var\(--color-redup\)\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-bagikan\s*\{(?=[^}]*display:\s*flex\s*;)(?=[^}]*flex-wrap:\s*wrap\s*;)(?=[^}]*align-items:\s*center\s*;)(?=[^}]*gap:\s*8px\s+14px\s*;)(?=[^}]*margin-top:\s*14px\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-bagikan\s+\.pil(?:,\s*\.kabar-album\s+\.pil)?\s*\{(?=[^}]*min-height:\s*48px\s*;)(?=[^}]*padding-inline:\s*18px\s*;)(?=[^}]*font-size:\s*1rem\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-bagikan-status\s*\{(?=[^}]*font-size:\s*0\.95rem\s*;)(?=[^}]*color:\s*var\(--color-redup\)\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression('/\.kabar-foto\s*\{[^}]*margin-top:\s*20px\s*;/s', $bagianKabar);
        $this->assertMatchesRegularExpression('/\.kabar-foto-buka\s*\{[^}]*display:\s*block\s*;/s', $bagianKabar);
        $this->assertMatchesRegularExpression(
            '/\.kabar-foto-buka\s+img\s*\{(?=[^}]*display:\s*block\s*;)(?=[^}]*width:\s*100%\s*;)(?=[^}]*height:\s*auto\s*;)(?=[^}]*max-height:\s*80vh\s*;)(?=[^}]*object-fit:\s*cover\s*;)(?=[^}]*border-radius:\s*16px\s*;)(?=[^}]*background:\s*var\(--color-batu-2\)\s*;)[^}]*\}/s',
            $bagianKabar,
        );

        // Isi tulisan khusus detail kabar.
        $this->assertMatchesRegularExpression(
            '/\.kabar-artikel\s+\.isi-tulisan(?:,[^{}]*)?\s*\{(?=[^}]*margin-top:\s*22px\s*;)(?=[^}]*font-size:\s*1\.1rem\s*;)(?=[^}]*line-height:\s*1\.7\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-artikel\s+\.isi-tulisan\s*>\s*\*\s*\+\s*\*(?:,[^{}]*)?\s*\{[^}]*margin-top:\s*1\.1rem\s*;/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-artikel\s+\.isi-tulisan\s+h2(?:,[^{}]*)?\s*\{(?=[^}]*margin-top:\s*1\.8rem\s*;)(?=[^}]*font:\s*700\s+1\.3rem\s*\/\s*1\.35\s+var\(--font-judul\)\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-artikel\s+\.isi-tulisan\s+blockquote(?:,[^{}]*)?\s*\{(?=[^}]*(?:border-left|border-inline-start):\s*3px\s+solid\s+var\(--color-garis\)\s*;)(?=[^}]*color:\s*var\(--color-redup\)\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertDoesNotMatchRegularExpression(
            '/\.kabar-artikel\s+\.isi-tulisan\s+blockquote(?:,[^{}]*)?\s*\{[^}]*--color-emas\b/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-artikel\s+\.isi-tulisan\s+a(?:,[^{}]*)?\s*\{(?=[^}]*font-weight:\s*700\s*;)(?=[^}]*text-decoration-color:\s*var\(--color-emas-teks\)\s*;)(?=[^}]*text-decoration-thickness:\s*2px\s*;)[^}]*\}/s',
            $bagianKabar,
        );

        // Album dan Kabar lainnya.
        $this->assertMatchesRegularExpression('/\.kabar-album\s*\{[^}]*margin-top:\s*24px\s*;/s', $bagianKabar);
        $this->assertMatchesRegularExpression(
            '/\.kabar-lainnya\s*\{(?=[^}]*margin-top:\s*32px\s*;)(?=[^}]*padding-top:\s*20px\s*;)(?=[^}]*border-top:\s*1px\s+solid\s+var\(--color-garis\)\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-lainnya\s*(?:>\s*)?h2\s*\{(?=[^}]*font:\s*700\s+1\.25rem\s*\/\s*1\.3\s+var\(--font-judul\)\s*;)(?=[^}]*margin-bottom:\s*4px\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression('/\.kabar-lainnya\s+\.kabar-tautan\s*\{[^}]*margin-top:\s*4px\s*;/s', $bagianKabar);

        // Dialog foto layar penuh: display: grid hanya pada .kabar-dialog[open], bukan .kabar-dialog polos.
        $this->assertSame(1, preg_match('/\.kabar-dialog\s*\{([^}]*)\}/s', $bagianKabar, $blokDialog));
        $this->assertStringNotContainsString('display:', $blokDialog[1]);
        $this->assertStringNotContainsString('transition', $blokDialog[1]);
        $this->assertStringNotContainsString('animation', $blokDialog[1]);
        $this->assertMatchesRegularExpression(
            '/\.kabar-dialog\s*\{(?=[^}]*margin:\s*0\s*;)(?=[^}]*padding:\s*0\s*;)(?=[^}]*border:\s*0\s*;)(?=[^}]*width:\s*100vw\s*;)(?=[^}]*max-width:\s*none\s*;)(?=[^}]*height:\s*100dvh\s*;)(?=[^}]*max-height:\s*none\s*;)(?=[^}]*background:\s*var\(--color-grafit\)\s*;)(?=[^}]*color:\s*var\(--color-gading\)\s*;)(?=[^}]*overscroll-behavior:\s*contain\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-dialog\[open\]\s*\{(?=[^}]*display:\s*grid\s*;)(?=[^}]*grid-template-rows:\s*minmax\(0,\s*1fr\)\s+auto\s*;)(?=[^}]*justify-items:\s*center\s*;)(?=[^}]*align-items:\s*center\s*;)(?=[^}]*gap:\s*12px\s*;)(?=[^}]*padding:\s*12px\s+16px\s+max\(16px,\s*env\(safe-area-inset-bottom\)\)\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-dialog::backdrop\s*\{[^}]*background:\s*rgb\(0\s+0\s+0\s*\/\s*0\.9\)\s*;/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-dialog\s+img\s*\{(?=[^}]*max-width:\s*100%\s*;)(?=[^}]*max-height:\s*100%\s*;)(?=[^}]*width:\s*auto\s*;)(?=[^}]*height:\s*auto\s*;)(?=[^}]*object-fit:\s*contain\s*;)(?=[^}]*border-radius:\s*8px\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-dialog-tutup\s*\{(?=[^}]*min-height:\s*52px\s*;)(?=[^}]*width:\s*min\(100%,\s*320px\)\s*;)(?=[^}]*border-radius:\s*999px\s*;)(?=[^}]*border:\s*1\.5px\s+solid\s+color-mix\(in\s+srgb,\s*currentColor\s+55%,\s*transparent\)\s*;)(?=[^}]*background:\s*none\s*;)(?=[^}]*color:\s*inherit\s*;)(?=[^}]*font:\s*800\s+1\.05rem\s+var\(--font-judul\)\s*;)(?=[^}]*cursor:\s*pointer\s*;)[^}]*\}/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/@media\s*\(hover:\s*hover\)\s*\{[^@]*\.kabar-dialog-tutup:hover\s*\{[^}]*background:\s*color-mix\(in\s+srgb,\s*currentColor\s+8%,\s*transparent\)\s*;/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-dialog\s+:focus-visible\s*\{[^}]*outline-color:\s*var\(--color-emas-terang\)\s*;/s',
            $bagianKabar,
        );
        $this->assertMatchesRegularExpression(
            '/html:has\(\.kabar-dialog\[open\]\)\s*\{[^}]*overflow:\s*hidden\s*;/s',
            $bagianKabar,
        );

        // Desktop >=1080px: detail dua kolom, tulisan maks 720px, Kabar lainnya menempel.
        $posDesktop = strpos($bagianKabar, '@media (min-width: 1080px)');
        $this->assertNotFalse($posDesktop);
        $cssDesktop = substr($bagianKabar, $posDesktop);

        $this->assertMatchesRegularExpression(
            '/\.kabar-susun\s*\{(?=[^}]*display:\s*grid\s*;)(?=[^}]*grid-template-columns:\s*minmax\(0,\s*1\.6fr\)\s+minmax\(320px,\s*1fr\)\s*;)(?=[^}]*column-gap:\s*64px\s*;)(?=[^}]*align-items:\s*start\s*;)[^}]*\}/s',
            $cssDesktop,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-artikel\s*\{[^}]*max-width:\s*720px\s*;/s',
            $cssDesktop,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-artikel\s+h1\s*\{[^}]*font-size:\s*2\.1rem\s*;/s',
            $cssDesktop,
        );
        $this->assertMatchesRegularExpression(
            '/\.kabar-lainnya\s*\{(?=[^}]*position:\s*sticky\s*;)(?=[^}]*top:\s*20px\s*;)(?=[^}]*margin-top:\s*0\s*;)(?=[^}]*padding-top:\s*56px\s*;)(?=[^}]*border-top:\s*0\s*;)[^}]*\}/s',
            $cssDesktop,
        );

        // Aturan desain tetap terjaga.
        $this->assertSame(2, substr_count($css, 'color-aktif'));
        $this->assertStringNotContainsString('grafit-garis', $bagianKabar);
        $this->assertStringNotContainsString('box-shadow', $bagianKabar);
        $this->assertSame(1, preg_match_all('/\.kabar\s*\{/', $css));
    }

    public function test_meta_detail_berfoto(): void
    {
        $kabar = Kabar::factory()->create([
            'judul' => 'Pameran Maket Masjid Baru',
            'isi' => '<p>Pameran dibuka hari ini di serambi selatan. Jamaah dipersilakan hadir bersama keluarga.</p>',
            'gambar' => 'kabar/pameran-og.webp',
            'tampil' => true,
        ]);

        $urlGambar = $kabar->urlGambar();
        $urlDetail = route('kabar.detail', $kabar);
        $this->assertNotNull($urlGambar);
        $this->assertStringStartsWith('http', $urlGambar);

        $html = $this->get($urlDetail)
            ->assertOk()
            ->getContent();

        $head = $this->ambilHead($html);
        $this->assertStringNotContainsString('twitter:', $head);

        $xpath = $this->xpathDariHtml($html);
        $this->assertSame('Pameran Maket Masjid Baru', $this->nilaiMeta($xpath, 'property', 'og:title'));
        $this->assertSame('Pameran dibuka hari ini di serambi selatan.', $this->nilaiMeta($xpath, 'property', 'og:description'));
        $this->assertSame('Pameran dibuka hari ini di serambi selatan.', $this->nilaiMeta($xpath, 'name', 'description'));
        $this->assertSame($urlGambar, $this->nilaiMeta($xpath, 'property', 'og:image'));
        $this->assertSame($urlDetail, $this->nilaiMeta($xpath, 'property', 'og:url'));
        $this->assertSame('article', $this->nilaiMeta($xpath, 'property', 'og:type'));
        $this->assertSame('Masjid Bukit Palma', $this->nilaiMeta($xpath, 'property', 'og:site_name'));
    }

    public function test_meta_detail_tanpa_foto_memakai_logo(): void
    {
        $kabar = Kabar::factory()->create([
            'judul' => 'Pengumuman Tanpa Foto',
            'isi' => '<p>Kerja bakti dilaksanakan Ahad pagi.</p>',
            'gambar' => null,
            'tampil' => true,
        ]);

        $urlLogo = asset('images/logo-mbp.webp');
        $this->assertStringStartsWith('http', $urlLogo);

        $html = $this->get(route('kabar.detail', $kabar))
            ->assertOk()
            ->getContent();

        $xpath = $this->xpathDariHtml($html);
        $this->assertSame($urlLogo, $this->nilaiMeta($xpath, 'property', 'og:image'));
    }

    public function test_kalimat_pertama(): void
    {
        $kabarDuaKalimat = new Kabar(['isi' => '<p>Pameran dibuka hari ini. Datang ya.</p>']);
        $this->assertSame('Pameran dibuka hari ini.', $kabarDuaKalimat->kalimatPertama());

        $kabarTanya = new Kabar(['isi' => '<p>Apakah besok kajian? InsyaAllah pukul 05.30.</p>']);
        $this->assertSame('Apakah besok kajian?', $kabarTanya->kalimatPertama());

        $kabarSeru = new Kabar(['isi' => '<p>Alhamdulillah selesai! Mari bersyukur.</p>']);
        $this->assertSame('Alhamdulillah selesai!', $kabarSeru->kalimatPertama());

        $kabarTanpaTandaBaca = new Kabar(['isi' => '<p>Pengumuman kerja bakti pekan ini bersama seluruh warga</p>']);
        $this->assertSame('Pengumuman kerja bakti pekan ini bersama seluruh warga', $kabarTanpaTandaBaca->kalimatPertama());

        $isiPanjang = str_repeat('a', 220);
        $kabarPanjang = new Kabar(['isi' => "<p>{$isiPanjang}</p>"]);
        $potong = $kabarPanjang->kalimatPertama();
        $this->assertSame(str_repeat('a', 199).'…', $potong);
        $this->assertSame(200, mb_strlen($potong));

        $kabarBlok = new Kabar(['isi' => '<h2>Judul</h2><p>Isi.</p>']);
        $this->assertSame('Judul Isi.', $kabarBlok->teksPolos());
        $this->assertSame('Judul Isi.', $kabarBlok->kalimatPertama());

        $kabarEntitas = Kabar::factory()->create([
            'judul' => 'Kajian Pekan Ini',
            'isi' => '<p>Kajian <strong>Subuh</strong> &amp; <em>diskusi</em>. Hadir ya.</p>',
            'gambar' => null,
            'tampil' => true,
        ]);
        $this->assertSame('Kajian Subuh & diskusi.', $kabarEntitas->kalimatPertama());

        $headEntitas = $this->ambilHead(
            $this->get(route('kabar.detail', $kabarEntitas))
                ->assertOk()
                ->getContent(),
        );
        $this->assertStringContainsString('<meta property="og:description" content="Kajian Subuh &amp; diskusi.">', $headEntitas);
        $this->assertStringContainsString('<meta name="description" content="Kajian Subuh &amp; diskusi.">', $headEntitas);

        $this->assertSame('', (new Kabar(['isi' => '']))->kalimatPertama());
        $this->assertSame('', (new Kabar(['isi' => null]))->kalimatPertama());

        $kabarKosong = Kabar::factory()->create([
            'judul' => 'Kabar Isi Kosong',
            'isi' => '<p>   </p>',
            'gambar' => null,
            'tampil' => true,
        ]);
        $this->assertSame('', $kabarKosong->kalimatPertama());

        $htmlKosong = $this->get(route('kabar.detail', $kabarKosong))
            ->assertOk()
            ->getContent();
        $xpathKosong = $this->xpathDariHtml($htmlKosong);
        $this->assertSame('Kabar terbaru dari Masjid Bukit Palma.', $this->nilaiMeta($xpathKosong, 'property', 'og:description'));
        $this->assertSame('Kabar terbaru dari Masjid Bukit Palma.', $this->nilaiMeta($xpathKosong, 'name', 'description'));
    }

    public function test_meta_aman(): void
    {
        $kabar = Kabar::factory()->create([
            'judul' => 'Ahad "Spesial" <b>&',
            'isi' => '<p>"><script>alert(1)</script> Halo.</p>',
            'gambar' => null,
            'tampil' => true,
        ]);

        $html = $this->get(route('kabar.detail', $kabar))
            ->assertOk()
            ->getContent();

        $head = $this->ambilHead($html);
        $this->assertStringNotContainsString('<script>alert', $head);
        $this->assertStringNotContainsString('"><', $head);
        $this->assertStringContainsString(
            '<meta property="og:title" content="Ahad &quot;Spesial&quot; &lt;b&gt;&amp;">',
            $head,
        );
        $this->assertStringContainsString(
            '<meta property="og:description" content="&quot;&gt; Halo.">',
            $head,
        );
        $this->assertStringContainsString(
            '<meta name="description" content="&quot;&gt; Halo.">',
            $head,
        );

        foreach ([route('beranda'), route('kabar'), route('kegiatan')] as $urlLain) {
            $htmlLain = $this->get($urlLain)
                ->assertOk()
                ->getContent();

            $headLain = $this->ambilHead($htmlLain);
            $this->assertStringNotContainsString('og:', $headLain, "Halaman {$urlLain} tidak boleh memuat meta og:.");
            $this->assertStringNotContainsString('<meta name="description"', $headLain, "Halaman {$urlLain} tidak boleh memuat meta description.");
        }
    }

    private function ambilHead(string $html): string
    {
        $cocok = [];
        $this->assertSame(1, preg_match('/<head\b[^>]*>(.*?)<\/head>/is', $html, $cocok));

        return $cocok[1];
    }

    private function nilaiMeta(DOMXPath $xpath, string $atribut, string $nama): ?string
    {
        $daftar = $xpath->query("//head/meta[@{$atribut}='{$nama}']");
        $this->assertNotFalse($daftar);
        $this->assertSame(1, $daftar->length, "Meta {$atribut}=\"{$nama}\" harus ada tepat satu.");

        return $daftar->item(0)?->attributes?->getNamedItem('content')?->nodeValue;
    }

    private function xpathDariHtml(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($dom);
    }

    private function ambilNavPaginasi(string $html, string $label): string
    {
        $cocok = [];
        $this->assertSame(
            1,
            preg_match('/<nav\b[^>]*aria-label="'.preg_quote($label, '/').'"[^>]*>.*?<\/nav>/s', $html, $cocok),
            "Navigasi paginasi \"{$label}\" tidak ditemukan.",
        );

        return $cocok[0];
    }

    /**
     * @param  list<array{tahun: ?int, kabar: list<Kabar>}>  $kelompok
     * @return list<array{tahun: ?int, ids: list<int>}>
     */
    private function ringkasKelompok(array $kelompok): array
    {
        return array_map(
            static fn (array $grup): array => [
                'tahun' => $grup['tahun'],
                'ids' => array_map(static fn (Kabar $item): int => $item->id, $grup['kabar']),
            ],
            $kelompok,
        );
    }
}

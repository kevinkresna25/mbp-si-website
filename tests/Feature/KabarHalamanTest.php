<?php

namespace Tests\Feature;

use App\Models\Kabar;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

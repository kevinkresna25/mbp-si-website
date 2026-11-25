<?php

namespace Tests\Feature;

use App\Models\Kabar;
use App\Models\Kegiatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KontenGambarRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_gambar_kegiatan_tampil_dapat_diakses_publik(): void
    {
        Storage::fake('local');

        $path = UploadedFile::fake()->image('poster.png')->store('kegiatan', 'local');

        $kegiatan = Kegiatan::factory()->create([
            'judul' => 'Kajian Subuh',
            'gambar' => $path,
            'tampil' => true,
        ]);

        $url = route('kegiatan.gambar', $kegiatan);
        $this->assertSame(url('/kegiatan/'.$kegiatan->slug.'/gambar'), $url);

        $response = $this->get($url);
        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('max-age=300', $cacheControl);
        $this->assertStringNotContainsString('public', $cacheControl);

        // Jamaah yang belum melengkapi Data Diri tetap bisa melihat gambar publik.
        $tanpaDataDiri = User::factory()->tanpaDataDiri()->create();
        $this->actingAs($tanpaDataDiri)->get($url)->assertOk();
    }

    public function test_gambar_kegiatan_tersembunyi_atau_tidak_valid_404(): void
    {
        Storage::fake('local');

        $pathSah = UploadedFile::fake()->image('poster.png')->store('kegiatan', 'local');
        $pathKabar = UploadedFile::fake()->image('kabar.png')->store('kabar', 'local');

        $tersembunyi = Kegiatan::factory()->create([
            'gambar' => $pathSah,
            'tampil' => false,
        ]);
        $this->get(route('kegiatan.gambar', $tersembunyi))->assertNotFound();

        $tanpaGambar = Kegiatan::factory()->create([
            'gambar' => null,
            'tampil' => true,
        ]);
        $this->get(route('kegiatan.gambar', $tanpaGambar))->assertNotFound();

        $berkasHilang = Kegiatan::factory()->create([
            'gambar' => 'kegiatan/tidak-ada.webp',
            'tampil' => true,
        ]);
        $this->get(route('kegiatan.gambar', $berkasHilang))->assertNotFound();

        $direktoriSalah = Kegiatan::factory()->create([
            'gambar' => $pathKabar,
            'tampil' => true,
        ]);
        $this->get(route('kegiatan.gambar', $direktoriSalah))->assertNotFound();

        $pathTraversal = Kegiatan::factory()->create([
            'gambar' => 'kegiatan/../'.$pathKabar,
            'tampil' => true,
        ]);
        $this->get(route('kegiatan.gambar', $pathTraversal))->assertNotFound();

        // Akses memakai ID alih-alih slug harus 404.
        $aktif = Kegiatan::factory()->create([
            'gambar' => $pathSah,
            'tampil' => true,
        ]);
        $this->get('/kegiatan/'.$aktif->id.'/gambar')->assertNotFound();
    }

    public function test_gambar_kabar_tampil_dapat_diakses_publik(): void
    {
        Storage::fake('local');

        $path = UploadedFile::fake()->image('kabar.png')->store('kabar', 'local');

        $kabar = Kabar::factory()->create([
            'judul' => 'Persiapan Ramadhan',
            'gambar' => $path,
            'tampil' => true,
        ]);

        $url = route('kabar.gambar', $kabar);
        $this->assertSame(url('/kabar/'.$kabar->slug.'/gambar'), $url);

        $response = $this->get($url);
        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('max-age=300', $cacheControl);
        $this->assertStringNotContainsString('public', $cacheControl);
    }

    public function test_gambar_kabar_tersembunyi_atau_tidak_valid_404(): void
    {
        Storage::fake('local');

        $pathSah = UploadedFile::fake()->image('kabar.png')->store('kabar', 'local');
        $pathKegiatan = UploadedFile::fake()->image('kegiatan.png')->store('kegiatan', 'local');

        $tersembunyi = Kabar::factory()->create([
            'gambar' => $pathSah,
            'tampil' => false,
        ]);
        $this->get(route('kabar.gambar', $tersembunyi))->assertNotFound();

        $tanpaGambar = Kabar::factory()->create([
            'gambar' => null,
            'tampil' => true,
        ]);
        $this->get(route('kabar.gambar', $tanpaGambar))->assertNotFound();

        $berkasHilang = Kabar::factory()->create([
            'gambar' => 'kabar/tidak-ada.webp',
            'tampil' => true,
        ]);
        $this->get(route('kabar.gambar', $berkasHilang))->assertNotFound();

        $direktoriSalah = Kabar::factory()->create([
            'gambar' => $pathKegiatan,
            'tampil' => true,
        ]);
        $this->get(route('kabar.gambar', $direktoriSalah))->assertNotFound();

        $pathTraversal = Kabar::factory()->create([
            'gambar' => 'kabar/../'.$pathKegiatan,
            'tampil' => true,
        ]);
        $this->get(route('kabar.gambar', $pathTraversal))->assertNotFound();

        $aktif = Kabar::factory()->create([
            'gambar' => $pathSah,
            'tampil' => true,
        ]);
        $this->get('/kabar/'.$aktif->id.'/gambar')->assertNotFound();
    }
}

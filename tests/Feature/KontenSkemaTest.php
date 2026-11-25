<?php

namespace Tests\Feature;

use App\Enums\JenisKegiatan;
use App\Enums\Role;
use App\Models\Kabar;
use App\Models\Kegiatan;
use App\Models\KegiatanLibur;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class KontenSkemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-25 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_slug_unik_dan_tetap(): void
    {
        $kegiatanSatu = Kegiatan::factory()->create(['judul' => 'Kajian Ahad Pagi']);
        $kegiatanDua = Kegiatan::factory()->create(['judul' => 'Kajian Ahad Pagi']);
        $kegiatanTiga = Kegiatan::factory()->create(['judul' => 'Kajian Ahad Pagi']);
        $kegiatanSimbol = Kegiatan::factory()->create(['judul' => '!!!']);
        $kegiatanSimbolDua = Kegiatan::factory()->create(['judul' => '   ']);

        $this->assertSame('kajian-ahad-pagi', $kegiatanSatu->slug);
        $this->assertSame('kajian-ahad-pagi-2', $kegiatanDua->slug);
        $this->assertSame('kajian-ahad-pagi-3', $kegiatanTiga->slug);
        $this->assertSame('kegiatan', $kegiatanSimbol->slug);
        $this->assertSame('kegiatan-2', $kegiatanSimbolDua->slug);

        $kegiatanSatu->update(['judul' => 'Kajian Sabtu Malam']);
        $this->assertSame('kajian-ahad-pagi', $kegiatanSatu->fresh()->slug);

        $kabarSatu = Kabar::factory()->create(['judul' => 'Jadwal Tarawih 1448 H']);
        $kabarDua = Kabar::factory()->create(['judul' => 'Jadwal Tarawih 1448 H']);
        $kabarTiga = Kabar::factory()->create(['judul' => 'Jadwal Tarawih 1448 H']);
        $kabarSimbol = Kabar::factory()->create(['judul' => '---']);
        $kabarSimbolDua = Kabar::factory()->create(['judul' => '@@@']);

        $this->assertSame('jadwal-tarawih-1448-h', $kabarSatu->slug);
        $this->assertSame('jadwal-tarawih-1448-h-2', $kabarDua->slug);
        $this->assertSame('jadwal-tarawih-1448-h-3', $kabarTiga->slug);
        $this->assertSame('kabar', $kabarSimbol->slug);
        $this->assertSame('kabar-2', $kabarSimbolDua->slug);

        $kabarSatu->update(['judul' => 'Pengumuman Baru']);
        $this->assertSame('jadwal-tarawih-1448-h', $kabarSatu->fresh()->slug);
    }

    public function test_gambar_lama_terhapus_saat_diganti_dan_dihapus(): void
    {
        Storage::fake('local');

        Storage::disk('local')->put('kegiatan/lama.webp', 'lama');
        Storage::disk('local')->put('kegiatan/baru.webp', 'baru');
        Storage::disk('local')->put('kegiatan/akhir.webp', 'akhir');
        Storage::disk('local')->put('kegiatan/rollback.webp', 'rollback');

        $kegiatan = Kegiatan::factory()->create(['gambar' => 'kegiatan/lama.webp']);

        $kegiatan->update(['gambar' => 'kegiatan/baru.webp']);
        Storage::disk('local')->assertMissing('kegiatan/lama.webp');
        Storage::disk('local')->assertExists('kegiatan/baru.webp');

        $kegiatan->update(['judul' => 'Judul Berubah']);
        Storage::disk('local')->assertExists('kegiatan/baru.webp');

        $kegiatan->update(['gambar' => null]);
        Storage::disk('local')->assertMissing('kegiatan/baru.webp');

        $kegiatan->update(['gambar' => 'kegiatan/akhir.webp']);
        $kegiatan->delete();
        Storage::disk('local')->assertMissing('kegiatan/akhir.webp');

        // Rollback transaksi tidak menghapus berkas lama.
        $kegiatanRollback = Kegiatan::factory()->create(['gambar' => 'kegiatan/rollback.webp']);
        try {
            DB::transaction(function () use ($kegiatanRollback): void {
                $kegiatanRollback->update(['gambar' => null]);
                throw new RuntimeException('Batalkan transaksi');
            });
        } catch (RuntimeException) {
        }
        Storage::disk('local')->assertExists('kegiatan/rollback.webp');

        Storage::disk('local')->put('kabar/lama.webp', 'lama');
        Storage::disk('local')->put('kabar/baru.webp', 'baru');

        $kabar = Kabar::factory()->create(['gambar' => 'kabar/lama.webp']);
        $kabar->update(['gambar' => 'kabar/baru.webp']);
        Storage::disk('local')->assertMissing('kabar/lama.webp');
        Storage::disk('local')->assertExists('kabar/baru.webp');

        $kabar->delete();
        Storage::disk('local')->assertMissing('kabar/baru.webp');
    }

    public function test_policy_konten(): void
    {
        $kegiatan = Kegiatan::factory()->create();
        $kabar = Kabar::factory()->create();

        $peranTulis = [Role::Sekretariat, Role::Publikasi];
        $peranLihat = [Role::Sekretariat, Role::Publikasi, Role::Pimpinan];

        foreach (Role::cases() as $role) {
            $pengguna = User::factory()->withRoles($role)->create();
            $bolehLihat = in_array($role, $peranLihat, true);
            $bolehTulis = in_array($role, $peranTulis, true);

            foreach ([[Kegiatan::class, $kegiatan], [Kabar::class, $kabar]] as [$kelas, $model]) {
                $this->assertSame($bolehLihat, Gate::forUser($pengguna)->allows('viewAny', $kelas), $role->value);
                $this->assertSame($bolehLihat, Gate::forUser($pengguna)->allows('view', $model), $role->value);
                $this->assertSame($bolehTulis, Gate::forUser($pengguna)->allows('create', $kelas), $role->value);
                $this->assertSame($bolehTulis, Gate::forUser($pengguna)->allows('update', $model), $role->value);
                $this->assertSame($bolehTulis, Gate::forUser($pengguna)->allows('delete', $model), $role->value);
                $this->assertFalse(Gate::forUser($pengguna)->allows('deleteAny', $kelas), $role->value);
            }
        }

        $jamaah = User::factory()->create();
        foreach ([[Kegiatan::class, $kegiatan], [Kabar::class, $kabar]] as [$kelas, $model]) {
            $this->assertFalse(Gate::forUser($jamaah)->allows('viewAny', $kelas));
            $this->assertFalse(Gate::forUser($jamaah)->allows('view', $model));
            $this->assertFalse(Gate::forUser($jamaah)->allows('create', $kelas));
            $this->assertFalse(Gate::forUser($jamaah)->allows('update', $model));
            $this->assertFalse(Gate::forUser($jamaah)->allows('delete', $model));
            $this->assertFalse(Gate::forUser($jamaah)->allows('deleteAny', $kelas));
        }
    }

    public function test_libur_unik_per_tanggal(): void
    {
        $kegiatanA = Kegiatan::factory()->rutin()->create();
        $kegiatanB = Kegiatan::factory()->rutin()->create();

        $libur = KegiatanLibur::create([
            'kegiatan_id' => $kegiatanA->id,
            'tanggal' => '2026-11-29',
            'alasan' => 'Renovasi aula',
        ]);

        $this->assertInstanceOf(CarbonImmutable::class, $libur->tanggal);
        $this->assertSame('2026-11-29', $libur->tanggal->format('Y-m-d'));
        $this->assertTrue($libur->kegiatan->is($kegiatanA));
        $this->assertCount(1, $kegiatanA->libur);

        // Tanggal yang sama untuk Kegiatan berbeda diperbolehkan.
        $liburLain = KegiatanLibur::create([
            'kegiatan_id' => $kegiatanB->id,
            'tanggal' => '2026-11-29',
            'alasan' => null,
        ]);
        $this->assertSame(1, $kegiatanB->libur()->count());

        $kegiatanB->delete();
        $this->assertDatabaseMissing('kegiatan_libur', ['id' => $liburLain->id]);

        $this->expectException(QueryException::class);

        KegiatanLibur::create([
            'kegiatan_id' => $kegiatanA->id,
            'tanggal' => '2026-11-29',
            'alasan' => 'Duplikat',
        ]);
    }

    public function test_enum_cast_scope_dan_url_gambar(): void
    {
        $this->assertSame('kajian', JenisKegiatan::Kajian->value);
        $this->assertSame('Kajian', JenisKegiatan::Kajian->label());
        $this->assertSame('sosial', JenisKegiatan::Sosial->value);
        $this->assertSame('Sosial', JenisKegiatan::Sosial->label());
        $this->assertSame('hari_besar', JenisKegiatan::HariBesar->value);
        $this->assertSame('Peringatan Hari Besar', JenisKegiatan::HariBesar->label());
        $this->assertSame('lainnya', JenisKegiatan::Lainnya->value);
        $this->assertSame('Lainnya', JenisKegiatan::Lainnya->label());

        $kegiatanTampil = Kegiatan::factory()->rutin([1, 4], [2, 4])->create([
            'jenis' => JenisKegiatan::HariBesar,
            'mulai' => '2026-11-25',
            'sampai' => '2026-12-31',
            'gambar' => null,
            'tampil' => true,
        ]);
        Kegiatan::factory()->create(['tampil' => false]);

        $this->assertSame(JenisKegiatan::HariBesar, $kegiatanTampil->jenis);
        $this->assertTrue($kegiatanTampil->rutin);
        $this->assertInstanceOf(CarbonImmutable::class, $kegiatanTampil->mulai);
        $this->assertInstanceOf(CarbonImmutable::class, $kegiatanTampil->sampai);
        $this->assertSame([1, 4], $kegiatanTampil->hari);
        $this->assertSame([2, 4], $kegiatanTampil->pekan);
        $this->assertTrue($kegiatanTampil->tampil);
        $this->assertNull($kegiatanTampil->urlGambar());
        $this->assertSame([$kegiatanTampil->id], Kegiatan::tampil()->pluck('id')->all());

        $kabarTampil = Kabar::factory()->create([
            'sematkan_sampai' => '2026-12-01',
            'gambar' => 'kabar/foto.webp',
            'tampil' => true,
        ]);
        Kabar::factory()->create(['tampil' => false]);

        $this->assertInstanceOf(CarbonImmutable::class, $kabarTampil->sematkan_sampai);
        $this->assertTrue($kabarTampil->tampil);
        $this->assertSame([$kabarTampil->id], Kabar::tampil()->pluck('id')->all());

        // Uji format urlGambar() memakai route Task 3 saat route terdaftar.
        Route::get('/kegiatan/{kegiatan:slug}/gambar', fn () => '')->name('kegiatan.gambar');
        Route::get('/kabar/{kabar:slug}/gambar', fn () => '')->name('kabar.gambar');
        Route::getRoutes()->refreshNameLookups();

        $kegiatanTampil->update(['gambar' => 'kegiatan/poster.webp']);
        $this->assertSame(
            route('kegiatan.gambar', $kegiatanTampil).'?v='.substr(md5('kegiatan/poster.webp'), 0, 8),
            $kegiatanTampil->urlGambar(),
        );
        $this->assertSame(
            route('kabar.gambar', $kabarTampil).'?v='.substr(md5('kabar/foto.webp'), 0, 8),
            $kabarTampil->urlGambar(),
        );
    }
}

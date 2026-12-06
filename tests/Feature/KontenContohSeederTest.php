<?php

namespace Tests\Feature;

use App\Models\AnggotaUnit;
use App\Models\Kabar;
use App\Models\Kegiatan;
use App\Models\KegiatanLibur;
use App\Models\Setting;
use App\Models\Unit;
use App\Support\HtmlBersih;
use App\Support\JadwalItem;
use App\Support\JadwalKegiatan;
use App\Support\Struktur;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\KontenContohSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KontenContohSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_seeder_mengisi_contoh(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $this->artisan('db:seed', ['--class' => KontenContohSeeder::class])
            ->assertExitCode(0);

        $semuaKegiatan = Kegiatan::query()->orderBy('id')->get();
        $this->assertCount(4, $semuaKegiatan);

        foreach ($semuaKegiatan as $kegiatan) {
            $this->assertStringStartsWith('(Contoh) ', $kegiatan->judul);
            $this->assertTrue($kegiatan->tampil);
            $this->assertNull($kegiatan->gambar);
            $this->assertNull($kegiatan->tautan_album);
        }

        $rutin = $semuaKegiatan->where('rutin', true)->values();
        $this->assertCount(2, $rutin);

        $kajianAhad = $rutin->first(
            fn (Kegiatan $k): bool => JadwalKegiatan::kalimat($k) === "Ahad pekan ke-2 dan ke-4 ba'da Subuh",
        );
        $this->assertNotNull($kajianAhad);
        $this->assertSame([7], $kajianAhad->hari);
        $this->assertSame([2, 4], $kajianAhad->pekan);
        $this->assertSame('subuh', $kajianAhad->badal);
        $this->assertNull($kajianAhad->jam);
        $this->assertSame(0, $kajianAhad->libur()->count());

        $kajianJumat = $rutin->first(
            fn (Kegiatan $k): bool => JadwalKegiatan::kalimat($k) === "Setiap Jumat ba'da Maghrib",
        );
        $this->assertNotNull($kajianJumat);
        $this->assertSame([5], $kajianJumat->hari);
        $this->assertNull($kajianJumat->pekan);
        $this->assertSame('maghrib', $kajianJumat->badal);
        $this->assertNull($kajianJumat->jam);

        $liburJumat = $kajianJumat->libur()->get();
        $this->assertCount(1, $liburJumat);
        $tanggalLibur = $liburJumat->firstOrFail()->tanggal;
        $this->assertSame(5, $tanggalLibur->dayOfWeekIso);
        $this->assertSame('2026-11-27', $tanggalLibur->format('Y-m-d'));

        $terdekat = JadwalKegiatan::terdekat();
        $itemLiburTerdekat = $terdekat->first(
            fn (JadwalItem $item): bool => $item->kegiatan->is($kajianJumat) && $item->libur !== null,
        );
        $this->assertNotNull($itemLiburTerdekat);

        $sekali = $semuaKegiatan->where('rutin', false)->values();
        $this->assertCount(2, $sekali);

        $sekaliAkanDatang = $sekali->first(
            fn (Kegiatan $k): bool => $k->mulai->format('Y-m-d') === '2026-12-02',
        );
        $this->assertNotNull($sekaliAkanDatang);
        $this->assertFalse(JadwalKegiatan::sudahLewat($sekaliAkanDatang));

        $sekaliLewat = $sekali->first(
            fn (Kegiatan $k): bool => $k->mulai->lt(CarbonImmutable::parse('2026-11-25', 'Asia/Jakarta')),
        );
        $this->assertNotNull($sekaliLewat);
        $this->assertTrue(JadwalKegiatan::sudahLewat($sekaliLewat));

        $semuaKabar = Kabar::query()->orderBy('id')->get();
        $this->assertCount(2, $semuaKabar);

        foreach ($semuaKabar as $kabar) {
            $this->assertStringStartsWith('(Contoh) ', $kabar->judul);
            $this->assertTrue($kabar->tampil);
            $this->assertNull($kabar->gambar);
            $this->assertNull($kabar->tautan_album);
            $this->assertFalse(HtmlBersih::kosong($kabar->isi));
        }

        $kabarDisematkan = $semuaKabar->first(
            fn (Kabar $k): bool => $k->sematkan_sampai?->format('Y-m-d') === '2026-12-02',
        );
        $kabarBiasa = $semuaKabar->first(fn (Kabar $k): bool => $k->sematkan_sampai === null);
        $this->assertNotNull($kabarDisematkan);
        $this->assertNotNull($kabarBiasa);

        $kabarBeranda = Kabar::untukBeranda();
        $this->assertCount(2, $kabarBeranda);
        $this->assertTrue($kabarBeranda[0]->is($kabarDisematkan));

        $semuaUnit = Unit::query()->orderBy('id')->get();
        $this->assertCount(3, $semuaUnit);

        foreach ($semuaUnit as $unit) {
            $this->assertStringStartsWith('(Contoh) ', $unit->nama);
        }

        $pohon = Struktur::pohon();
        $this->assertCount(1, $pohon);
        $this->assertCount(1, $pohon[0]['turunan']);
        $this->assertCount(1, $pohon[0]['turunan'][0]['turunan']);

        $semuaAnggota = AnggotaUnit::query()->orderBy('id')->get();
        $this->assertGreaterThanOrEqual(3, $semuaAnggota->count());
        $urutanNama = array_map(
            fn (int $nomor): string => "Nama Contoh {$nomor}",
            range(1, $semuaAnggota->count()),
        );
        $this->assertSame($urutanNama, $semuaAnggota->pluck('nama')->all());

        $this->assertSame('Contoh', Setting::get('struktur.periode'));
        $this->assertSame('Contoh', Struktur::periode());

        $this->get('/')
            ->assertOk()
            ->assertSee($kabarDisematkan->judul)
            ->assertSee('Libur');

        $this->get(route('kegiatan'))
            ->assertOk()
            ->assertSee("Ahad pekan ke-2 dan ke-4 ba'da Subuh")
            ->assertSee("Setiap Jumat ba'da Maghrib")
            ->assertSee($kajianAhad->judul)
            ->assertSee($kajianJumat->judul)
            ->assertSee($sekaliAkanDatang->judul)
            ->assertSee($sekaliLewat->judul)
            ->assertSee('Libur');

        $this->get(route('kabar'))
            ->assertOk()
            ->assertSee($kabarDisematkan->judul)
            ->assertSee($kabarBiasa->judul);

        $this->get(route('struktur'))
            ->assertOk()
            ->assertSee('Periode Contoh')
            ->assertSee($semuaUnit[0]->nama)
            ->assertSee($semuaUnit[1]->nama)
            ->assertSee($semuaUnit[2]->nama)
            ->assertSee('Nama Contoh 1');

        $this->get(route('galeri'))
            ->assertOk()
            ->assertSee('Belum ada album foto. Foto kegiatan masjid akan tampil di sini.');
    }

    public function test_seeder_tidak_jalan_dua_kali(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        $this->artisan('db:seed', ['--class' => KontenContohSeeder::class])
            ->assertExitCode(0);

        $jumlahKegiatan = Kegiatan::query()->count();
        $jumlahLibur = KegiatanLibur::query()->count();
        $jumlahKabar = Kabar::query()->count();
        $jumlahUnit = Unit::query()->count();
        $jumlahAnggota = AnggotaUnit::query()->count();

        $this->artisan('db:seed', ['--class' => KontenContohSeeder::class])
            ->expectsOutputToContain('Sudah ada')
            ->assertExitCode(0);

        $this->assertSame($jumlahKegiatan, Kegiatan::query()->count());
        $this->assertSame($jumlahLibur, KegiatanLibur::query()->count());
        $this->assertSame($jumlahKabar, Kabar::query()->count());
        $this->assertSame($jumlahUnit, Unit::query()->count());
        $this->assertSame($jumlahAnggota, AnggotaUnit::query()->count());
    }

    public function test_seeder_menolak_bila_sudah_ada_kegiatan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        Kegiatan::factory()->create(['judul' => 'Kajian Asli']);

        $this->artisan('db:seed', ['--class' => KontenContohSeeder::class])
            ->expectsOutputToContain('Sudah ada')
            ->assertExitCode(0);

        $this->assertSame(1, Kegiatan::query()->count());
        $this->assertSame(0, KegiatanLibur::query()->count());
        $this->assertSame(0, Kabar::query()->count());
        $this->assertSame(0, Unit::query()->count());
        $this->assertSame(0, AnggotaUnit::query()->count());
        $this->assertNull(Struktur::periode());
    }

    public function test_seeder_menolak_bila_sudah_ada_kabar(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        Kabar::factory()->create(['judul' => 'Kabar Asli']);

        $this->artisan('db:seed', ['--class' => KontenContohSeeder::class])
            ->expectsOutputToContain('Sudah ada')
            ->assertExitCode(0);

        $this->assertSame(0, Kegiatan::query()->count());
        $this->assertSame(0, KegiatanLibur::query()->count());
        $this->assertSame(1, Kabar::query()->count());
        $this->assertSame(0, Unit::query()->count());
        $this->assertSame(0, AnggotaUnit::query()->count());
        $this->assertNull(Struktur::periode());
    }

    public function test_seeder_menolak_bila_sudah_ada_unit(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        Unit::create([
            'nama' => 'Dewan Pembina',
            'urutan' => 1,
        ]);

        $this->artisan('db:seed', ['--class' => KontenContohSeeder::class])
            ->expectsOutputToContain('Sudah ada')
            ->assertExitCode(0);

        $this->assertSame(0, Kegiatan::query()->count());
        $this->assertSame(0, KegiatanLibur::query()->count());
        $this->assertSame(0, Kabar::query()->count());
        $this->assertSame(1, Unit::query()->count());
        $this->assertSame(0, AnggotaUnit::query()->count());
        $this->assertNull(Struktur::periode());
    }

    public function test_seeder_menolak_bila_periode_struktur_terisi(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        Setting::put('struktur.periode', '2026–2029');

        $this->artisan('db:seed', ['--class' => KontenContohSeeder::class])
            ->expectsOutputToContain('Sudah ada')
            ->assertExitCode(0);

        $this->assertSame(0, Kegiatan::query()->count());
        $this->assertSame(0, KegiatanLibur::query()->count());
        $this->assertSame(0, Kabar::query()->count());
        $this->assertSame(0, Unit::query()->count());
        $this->assertSame(0, AnggotaUnit::query()->count());
        $this->assertSame('2026–2029', Struktur::periode());
    }

    public function test_seeder_aman_pada_jumat_malam(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-27 22:00:00', 'Asia/Jakarta'));

        $this->artisan('db:seed', ['--class' => KontenContohSeeder::class])
            ->assertExitCode(0);

        $kajianJumat = Kegiatan::query()
            ->where('rutin', true)
            ->get()
            ->first(fn (Kegiatan $k): bool => JadwalKegiatan::kalimat($k) === "Setiap Jumat ba'da Maghrib");

        $this->assertNotNull($kajianJumat);
        $libur = $kajianJumat->libur()->firstOrFail();
        $this->assertSame('2026-12-04', $libur->tanggal->format('Y-m-d'));

        $terdekat = JadwalKegiatan::terdekat();
        $this->assertTrue(
            $terdekat->contains(
                fn (JadwalItem $item): bool => $item->kegiatan->is($kajianJumat) && $item->libur !== null,
            ),
        );
    }

    public function test_seeder_aman_pada_akhir_tahun(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', 'Asia/Jakarta'));

        $this->artisan('db:seed', ['--class' => KontenContohSeeder::class])
            ->assertExitCode(0);

        $sekaliAkanDatang = Kegiatan::query()
            ->where('rutin', false)
            ->get()
            ->first(fn (Kegiatan $k): bool => ! JadwalKegiatan::sudahLewat($k));

        $this->assertNotNull($sekaliAkanDatang);
        $this->assertSame('2027-01-04', $sekaliAkanDatang->mulai->format('Y-m-d'));

        $kabarDisematkan = Kabar::query()->whereNotNull('sematkan_sampai')->firstOrFail();
        $this->assertSame('2027-01-04', $kabarDisematkan->sematkan_sampai->format('Y-m-d'));

        $terdekat = JadwalKegiatan::terdekat();
        $this->assertTrue(
            $terdekat->contains(fn (JadwalItem $item): bool => $item->kegiatan->is($sekaliAkanDatang)),
        );
    }
}

<?php

namespace Tests\Feature;

use App\Enums\JenisKegiatan;
use App\Enums\Role;
use App\Exceptions\KontenException;
use App\Filament\Resources\Kegiatan\Pages\CreateKegiatan;
use App\Models\Kegiatan;
use App\Models\KegiatanLibur;
use App\Models\Setting;
use App\Models\User;
use App\Support\JadwalItem;
use App\Support\JadwalKegiatan;
use App\Support\JadwalSholat;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\Select;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class JadwalKegiatanTest extends TestCase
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

    public function test_sekali(): void
    {
        $akanDatang = Kegiatan::factory()->create([
            'judul' => 'Tabligh Akbar',
            'rutin' => false,
            'mulai' => '2026-11-28',
            'jam' => '09:00',
            'badal' => null,
        ]);
        $lewat = Kegiatan::factory()->create([
            'judul' => 'Kajian Kemarin',
            'rutin' => false,
            'mulai' => '2026-11-24',
            'jam' => '19:30',
            'badal' => null,
        ]);
        $tahunDepanJauh = Kegiatan::factory()->create([
            'judul' => 'Muktamar Mendatang',
            'rutin' => false,
            'mulai' => '2028-01-10',
            'jam' => '08:00',
            'badal' => null,
        ]);

        // Rentang inklusif di batas awal dan akhir.
        $tepat = JadwalKegiatan::tanggalAntara(
            $akanDatang,
            CarbonImmutable::parse('2026-11-28', 'Asia/Jakarta'),
            CarbonImmutable::parse('2026-11-28', 'Asia/Jakarta'),
        );
        $this->assertCount(1, $tepat);
        $this->assertSame('2026-11-28', $tepat[0]->format('Y-m-d'));

        $diLuar = JadwalKegiatan::tanggalAntara(
            $akanDatang,
            CarbonImmutable::parse('2026-11-29', 'Asia/Jakarta'),
            CarbonImmutable::parse('2026-12-05', 'Asia/Jakarta'),
        );
        $this->assertSame([], $diLuar);

        $terbalik = JadwalKegiatan::tanggalAntara(
            $akanDatang,
            CarbonImmutable::parse('2026-12-05', 'Asia/Jakarta'),
            CarbonImmutable::parse('2026-11-25', 'Asia/Jakarta'),
        );
        $this->assertSame([], $terbalik);

        $itemBerikutnya = JadwalKegiatan::berikutnya($akanDatang);
        $this->assertInstanceOf(JadwalItem::class, $itemBerikutnya);
        $this->assertTrue($itemBerikutnya->kegiatan->is($akanDatang));
        $this->assertSame('2026-11-28 09:00', $itemBerikutnya->mulai->format('Y-m-d H:i'));
        $this->assertNull($itemBerikutnya->libur);

        $this->assertFalse(JadwalKegiatan::sudahLewat($akanDatang));
        $this->assertNull(JadwalKegiatan::berikutnya($lewat));
        $this->assertTrue(JadwalKegiatan::sudahLewat($lewat));
        $this->assertFalse(JadwalKegiatan::sudahLewat($tahunDepanJauh));
    }

    public function test_rutin_beberapa_hari(): void
    {
        $kegiatan = Kegiatan::factory()->rutin([1, 4])->create([
            'mulai' => '2026-11-25',
            'jam' => '05:30',
            'badal' => null,
        ]);

        $tanggal = JadwalKegiatan::tanggalAntara(
            $kegiatan,
            CarbonImmutable::parse('2026-11-25', 'Asia/Jakarta'),
            CarbonImmutable::parse('2026-12-07', 'Asia/Jakarta'),
        );

        $this->assertSame(
            ['2026-11-26', '2026-11-30', '2026-12-03', '2026-12-07'],
            array_map(fn (CarbonImmutable $t): string => $t->format('Y-m-d'), $tanggal),
        );

        $setiapHari = Kegiatan::factory()->rutin([1, 2, 3, 4, 5, 6, 7])->create([
            'mulai' => '2026-11-25',
            'jam' => null,
            'badal' => 'isya',
        ]);

        $tujuhHari = JadwalKegiatan::tanggalAntara(
            $setiapHari,
            CarbonImmutable::parse('2026-11-25', 'Asia/Jakarta'),
            CarbonImmutable::parse('2026-12-01', 'Asia/Jakarta'),
        );
        $this->assertCount(7, $tujuhHari);
    }

    public function test_pekan_ke_n_termasuk_pekan_lima(): void
    {
        // Ahad pekan ke-2 dan ke-4 (Nov 2026: 8, 22; Des 2026: 13, 27).
        $duaEmpat = Kegiatan::factory()->rutin([7], [2, 4])->create([
            'mulai' => '2026-11-01',
            'jam' => null,
            'badal' => 'subuh',
        ]);

        $tanggalDuaEmpat = JadwalKegiatan::tanggalAntara(
            $duaEmpat,
            CarbonImmutable::parse('2026-11-01', 'Asia/Jakarta'),
            CarbonImmutable::parse('2026-12-31', 'Asia/Jakarta'),
        );

        $this->assertSame(
            ['2026-11-08', '2026-11-22', '2026-12-13', '2026-12-27'],
            array_map(fn (CarbonImmutable $t): string => $t->format('Y-m-d'), $tanggalDuaEmpat),
        );

        // Ahad pekan ke-5: Nov 2026 punya 29 Nov (hari ke-29), Des 2026 tidak ada, Jan 2027 punya 31 Jan (hari ke-31).
        $pekanLima = Kegiatan::factory()->rutin([7], [5])->create([
            'mulai' => '2026-11-01',
            'jam' => '06:00',
            'badal' => null,
        ]);

        $tanggalLima = JadwalKegiatan::tanggalAntara(
            $pekanLima,
            CarbonImmutable::parse('2026-11-01', 'Asia/Jakarta'),
            CarbonImmutable::parse('2027-02-28', 'Asia/Jakarta'),
        );

        $this->assertSame(
            ['2026-11-29', '2027-01-31'],
            array_map(fn (CarbonImmutable $t): string => $t->format('Y-m-d'), $tanggalLima),
        );
    }

    public function test_mulai_dan_sampai(): void
    {
        // Mulai di tengah bulan: pekan ke-2 (8 Nov) sebelum mulai (15 Nov) tidak ikut.
        $kegiatan = Kegiatan::factory()->rutin([7], [2, 4])->create([
            'mulai' => '2026-11-15',
            'sampai' => '2026-12-13',
            'jam' => '05:30',
            'badal' => null,
        ]);

        $tanggal = JadwalKegiatan::tanggalAntara(
            $kegiatan,
            CarbonImmutable::parse('2026-11-01', 'Asia/Jakarta'),
            CarbonImmutable::parse('2026-12-31', 'Asia/Jakarta'),
        );

        $this->assertSame(
            ['2026-11-22', '2026-12-13'],
            array_map(fn (CarbonImmutable $t): string => $t->format('Y-m-d'), $tanggal),
        );
        $this->assertFalse(JadwalKegiatan::sudahLewat($kegiatan));

        $rutinLewat = Kegiatan::factory()->rutin([7])->create([
            'mulai' => '2026-10-01',
            'sampai' => '2026-11-24',
            'jam' => '05:30',
            'badal' => null,
        ]);
        $this->assertTrue(JadwalKegiatan::sudahLewat($rutinLewat));
        $this->assertNull(JadwalKegiatan::berikutnya($rutinLewat));

        $rutinBerakhirHariIniLewat = Kegiatan::factory()->rutin([3])->create([
            'mulai' => '2026-11-04',
            'sampai' => '2026-11-25',
            'jam' => '05:30',
            'badal' => null,
        ]);
        // Rabu 25 Nov 2026 pukul 05.30 sudah lewat > 2 jam pada pukul 10.00.
        $this->assertTrue(JadwalKegiatan::sudahLewat($rutinBerakhirHariIniLewat));

        $rutinTanpaSampai = Kegiatan::factory()->rutin([7])->create([
            'mulai' => '2026-11-01',
            'sampai' => null,
            'jam' => '05:30',
            'badal' => null,
        ]);
        $this->assertFalse(JadwalKegiatan::sudahLewat($rutinTanpaSampai));
    }

    public function test_lintas_tahun(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 10:00:00', 'Asia/Jakarta'));

        $kegiatan = Kegiatan::factory()->rutin([5], [1, 4])->create([
            'judul' => 'Kajian Jumat Pekan 1 dan 4',
            'mulai' => '2026-12-01',
            'jam' => '19:30',
            'badal' => null,
        ]);

        $tanggal = JadwalKegiatan::tanggalAntara(
            $kegiatan,
            CarbonImmutable::parse('2026-12-20', 'Asia/Jakarta'),
            CarbonImmutable::parse('2027-01-31', 'Asia/Jakarta'),
        );

        // Des 2026: 25 (pekan 4); Jan 2027: 1 (pekan 1), 22 (pekan 4).
        $this->assertSame(
            ['2026-12-25', '2027-01-01', '2027-01-22'],
            array_map(fn (CarbonImmutable $t): string => $t->format('Y-m-d'), $tanggal),
        );

        $terdekat = JadwalKegiatan::terdekat();
        $this->assertSame(
            ['2026-12-25 19:30', '2027-01-01 19:30'],
            $terdekat->map(fn (JadwalItem $item): string => $item->mulai->format('Y-m-d H:i'))->all(),
        );

        Carbon::setTestNow(Carbon::parse('2026-12-30 10:00:00', 'Asia/Jakarta'));
        $berikutnya = JadwalKegiatan::berikutnya($kegiatan);
        $this->assertNotNull($berikutnya);
        $this->assertSame('2027-01-01 19:30', $berikutnya->mulai->format('Y-m-d H:i'));
    }

    public function test_jam_lewat_hari_ini_dibuang_sesudah_dua_jam(): void
    {
        // Sekarang 2026-11-25 10:00:00 (Rabu).
        $lewatDuaJamLebih = Kegiatan::factory()->create([
            'judul' => 'Subuh Pagi',
            'rutin' => false,
            'mulai' => '2026-11-25',
            'jam' => '07:59',
            'badal' => null,
        ]);
        $belumDuaJam = Kegiatan::factory()->create([
            'judul' => 'Dhuha Pagi',
            'rutin' => false,
            'mulai' => '2026-11-25',
            'jam' => '08:30',
            'badal' => null,
        ]);
        $nantiMalam = Kegiatan::factory()->create([
            'judul' => 'Kajian Malam',
            'rutin' => false,
            'mulai' => '2026-11-25',
            'jam' => '19:30',
            'badal' => null,
        ]);
        $rutinRabuPagi = Kegiatan::factory()->rutin([3])->create([
            'judul' => 'Rutin Rabu Pagi',
            'mulai' => '2026-11-04',
            'jam' => '05:30',
            'badal' => null,
        ]);

        $terdekat = JadwalKegiatan::terdekat(14, 10);

        $this->assertSame(
            ['Dhuha Pagi', 'Kajian Malam', 'Rutin Rabu Pagi', 'Rutin Rabu Pagi'],
            $terdekat->map(fn (JadwalItem $item): string => $item->kegiatan->judul)->all(),
        );
        $this->assertSame('2026-12-02 05:30', $terdekat[2]->mulai->format('Y-m-d H:i'));
        $this->assertSame('2026-12-09 05:30', $terdekat[3]->mulai->format('Y-m-d H:i'));

        $this->assertTrue(JadwalKegiatan::sudahLewat($lewatDuaJamLebih));
        $this->assertFalse(JadwalKegiatan::sudahLewat($belumDuaJam));
        $this->assertFalse(JadwalKegiatan::sudahLewat($nantiMalam));

        $berikutnyaRutin = JadwalKegiatan::berikutnya($rutinRabuPagi);
        $this->assertNotNull($berikutnyaRutin);
        $this->assertSame('2026-12-02 05:30', $berikutnyaRutin->mulai->format('Y-m-d H:i'));

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:31:00', 'Asia/Jakarta'));
        $this->assertTrue(JadwalKegiatan::sudahLewat($belumDuaJam));
        $this->assertSame(
            ['Kajian Malam', 'Rutin Rabu Pagi', 'Rutin Rabu Pagi'],
            JadwalKegiatan::terdekat(14, 10)->map(fn (JadwalItem $item): string => $item->kegiatan->judul)->all(),
        );
    }

    public function test_badal_memakai_jadwal_sholat(): void
    {
        $ahadSubuh = Kegiatan::factory()->rutin([7])->create([
            'judul' => 'Kajian Subuh Ahad',
            'mulai' => '2026-11-25',
            'jam' => null,
            'badal' => 'subuh',
        ]);

        $rabuMaghrib = Kegiatan::factory()->create([
            'judul' => 'Kajian Maghrib',
            'rutin' => false,
            'mulai' => '2026-11-25',
            'jam' => null,
            'badal' => 'maghrib',
        ]);

        $tanggalAhad = CarbonImmutable::parse('2026-11-29', 'Asia/Jakarta');
        $tanggalRabu = CarbonImmutable::parse('2026-11-25', 'Asia/Jakarta');
        $subuhAhad = JadwalSholat::hari($tanggalAhad)['subuh'];
        $maghribRabu = JadwalSholat::hari($tanggalRabu)['maghrib'];

        $terdekat = JadwalKegiatan::terdekat(14, 5);
        $this->assertSame('2026-11-25 '.$maghribRabu, $terdekat[0]->mulai->format('Y-m-d H:i'));
        $this->assertSame('2026-11-29 '.$subuhAhad, $terdekat[1]->mulai->format('Y-m-d H:i'));

        // Pastikan mengikuti koreksi jadwal sholat yang berubah.
        Setting::put('jadwal_sholat.koreksi', [
            'subuh' => 10,
            'terbit' => 0,
            'dzuhur' => 0,
            'ashar' => 0,
            'maghrib' => 0,
            'isya' => 0,
        ]);

        $subuhTerkoreksi = JadwalSholat::hari($tanggalAhad)['subuh'];
        $this->assertNotSame($subuhAhad, $subuhTerkoreksi);
        $this->assertSame('2026-11-29 '.$subuhTerkoreksi, JadwalKegiatan::berikutnya($ahadSubuh)?->mulai->format('Y-m-d H:i'));
    }

    public function test_terdekat_urut_dan_maks(): void
    {
        // Sekarang 2026-11-25 10:00. Batas 14 hari = 2026-12-09.
        Kegiatan::factory()->create([
            'judul' => 'Hari Ke-15',
            'mulai' => '2026-12-10',
            'jam' => '08:00',
        ]);
        Kegiatan::factory()->create([
            'judul' => 'Hari Ke-14',
            'mulai' => '2026-12-09',
            'jam' => '08:00',
        ]);
        Kegiatan::factory()->create([
            'judul' => 'Besok Siang',
            'mulai' => '2026-11-26',
            'jam' => '13:00',
        ]);
        Kegiatan::factory()->create([
            'judul' => 'Besok Pagi',
            'mulai' => '2026-11-26',
            'jam' => '06:00',
        ]);
        Kegiatan::factory()->create([
            'judul' => 'Hari Ini Malam',
            'mulai' => '2026-11-25',
            'jam' => '20:00',
        ]);
        Kegiatan::factory()->create([
            'judul' => 'Lusa Pagi',
            'mulai' => '2026-11-27',
            'jam' => '07:00',
        ]);
        Kegiatan::factory()->create([
            'judul' => 'Pekan Depan',
            'mulai' => '2026-12-03',
            'jam' => '09:00',
        ]);

        $lima = JadwalKegiatan::terdekat();
        $this->assertCount(5, $lima);
        $this->assertSame(
            ['Hari Ini Malam', 'Besok Pagi', 'Besok Siang', 'Lusa Pagi', 'Pekan Depan'],
            $lima->map(fn (JadwalItem $item): string => $item->kegiatan->judul)->all(),
        );

        $semua = JadwalKegiatan::terdekat(14, 50);
        $this->assertSame(
            ['Hari Ini Malam', 'Besok Pagi', 'Besok Siang', 'Lusa Pagi', 'Pekan Depan', 'Hari Ke-14'],
            $semua->map(fn (JadwalItem $item): string => $item->kegiatan->judul)->all(),
        );
    }

    public function test_tersembunyi_tidak_muncul(): void
    {
        $tersembunyiSekali = Kegiatan::factory()->create([
            'judul' => 'Tersembunyi Sekali',
            'mulai' => '2026-11-26',
            'jam' => '08:00',
            'tampil' => false,
        ]);
        $tersembunyiRutin = Kegiatan::factory()->rutin([7])->create([
            'judul' => 'Tersembunyi Rutin',
            'mulai' => '2026-11-25',
            'jam' => '05:30',
            'tampil' => false,
        ]);
        $tampil = Kegiatan::factory()->create([
            'judul' => 'Tampil Publik',
            'mulai' => '2026-11-27',
            'jam' => '09:00',
            'tampil' => true,
        ]);

        $terdekat = JadwalKegiatan::terdekat();
        $this->assertSame(
            ['Tampil Publik'],
            $terdekat->map(fn (JadwalItem $item): string => $item->kegiatan->judul)->all(),
        );

        // berikutnya() pada model tersembunyi masih bisa dipakai pratinjau panel.
        $this->assertNotNull(JadwalKegiatan::berikutnya($tersembunyiSekali));
        $this->assertNotNull(JadwalKegiatan::berikutnya($tersembunyiRutin));
        $this->assertNotNull(JadwalKegiatan::berikutnya($tampil));
    }

    public function test_libur_tampil_dan_berikutnya_melewati_libur(): void
    {
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();
        $kegiatan = Kegiatan::factory()->rutin([7])->create([
            'judul' => 'Kajian Ahad',
            'mulai' => '2026-11-01',
            'jam' => '05:30',
            'badal' => null,
        ]);

        $libur = JadwalKegiatan::liburkan(
            $kegiatan,
            CarbonImmutable::parse('2026-11-29', 'Asia/Jakarta'),
            '  Renovasi aula  ',
            $sekretariat,
        );

        $this->assertInstanceOf(KegiatanLibur::class, $libur);
        $this->assertSame('2026-11-29', $libur->tanggal->format('Y-m-d'));
        $this->assertSame('Renovasi aula', $libur->alasan);

        $terdekat = JadwalKegiatan::terdekat(14, 5);
        $this->assertCount(2, $terdekat);
        $this->assertSame('2026-11-29 05:30', $terdekat[0]->mulai->format('Y-m-d H:i'));
        $this->assertNotNull($terdekat[0]->libur);
        $this->assertSame('Renovasi aula', $terdekat[0]->libur->alasan);

        $this->assertSame('2026-12-06 05:30', $terdekat[1]->mulai->format('Y-m-d H:i'));
        $this->assertNull($terdekat[1]->libur);

        $berikutnya = JadwalKegiatan::berikutnya($kegiatan);
        $this->assertNotNull($berikutnya);
        $this->assertSame('2026-12-06 05:30', $berikutnya->mulai->format('Y-m-d H:i'));
        $this->assertNull($berikutnya->libur);

        $publikasi = User::factory()->withRoles(Role::Publikasi)->create();
        JadwalKegiatan::batalLibur(
            $kegiatan,
            CarbonImmutable::parse('2026-11-29', 'Asia/Jakarta'),
            $publikasi,
        );

        $this->assertDatabaseCount('kegiatan_libur', 0);
        $this->assertSame('2026-11-29 05:30', JadwalKegiatan::berikutnya($kegiatan)?->mulai->format('Y-m-d H:i'));
        $this->assertNull(JadwalKegiatan::terdekat(14, 5)[0]->libur);
    }

    public function test_liburkan_ditolak(): void
    {
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        $sekali = Kegiatan::factory()->create([
            'rutin' => false,
            'mulai' => '2026-11-29',
            'jam' => '05:30',
        ]);

        try {
            JadwalKegiatan::liburkan($sekali, CarbonImmutable::parse('2026-11-29', 'Asia/Jakarta'), null, $sekretariat);
            $this->fail('Seharusnya menolak Kegiatan non-rutin.');
        } catch (KontenException $e) {
            $this->assertSame('Hanya Kegiatan rutin yang bisa diliburkan.', $e->getMessage());
        }

        $rutin = Kegiatan::factory()->rutin([7])->create([
            'mulai' => '2026-11-01',
            'jam' => '05:30',
        ]);

        try {
            JadwalKegiatan::liburkan($rutin, CarbonImmutable::parse('2026-11-22', 'Asia/Jakarta'), null, $sekretariat);
            $this->fail('Seharusnya menolak tanggal yang sudah lewat.');
        } catch (KontenException $e) {
            $this->assertSame('Tanggal sudah lewat.', $e->getMessage());
        }

        try {
            JadwalKegiatan::liburkan($rutin, CarbonImmutable::parse('2026-11-26', 'Asia/Jakarta'), null, $sekretariat);
            $this->fail('Seharusnya menolak tanggal yang bukan jadwal Kegiatan.');
        } catch (KontenException $e) {
            $this->assertSame('Kegiatan ini tidak diadakan pada tanggal itu.', $e->getMessage());
        }

        JadwalKegiatan::liburkan($rutin, CarbonImmutable::parse('2026-11-29', 'Asia/Jakarta'), 'Alasan awal', $sekretariat);

        try {
            JadwalKegiatan::liburkan($rutin, CarbonImmutable::parse('2026-11-29', 'Asia/Jakarta'), 'Dobel', $sekretariat);
            $this->fail('Seharusnya menolak tanggal yang sudah ditandai Libur.');
        } catch (KontenException $e) {
            $this->assertSame('Tanggal itu sudah ditandai Libur.', $e->getMessage());
        }

        $this->assertDatabaseCount('kegiatan_libur', 1);
    }

    public function test_liburkan_hanya_peran_konten(): void
    {
        $kegiatan = Kegiatan::factory()->rutin([7])->create([
            'mulai' => '2026-11-01',
            'jam' => '05:30',
        ]);
        $tanggal = CarbonImmutable::parse('2026-11-29', 'Asia/Jakarta');
        $peranBoleh = [Role::Sekretariat, Role::Publikasi];

        foreach (Role::cases() as $role) {
            $pengguna = User::factory()->withRoles($role)->create();
            $diizinkan = in_array($role, $peranBoleh, true);

            if ($diizinkan) {
                JadwalKegiatan::liburkan($kegiatan, $tanggal, null, $pengguna);
                $this->assertDatabaseHas('kegiatan_libur', [
                    'kegiatan_id' => $kegiatan->id,
                    'tanggal' => '2026-11-29',
                ]);
                JadwalKegiatan::batalLibur($kegiatan, $tanggal, $pengguna);
                $this->assertDatabaseCount('kegiatan_libur', 0);

                continue;
            }

            try {
                JadwalKegiatan::liburkan($kegiatan, $tanggal, null, $pengguna);
                $this->fail("Peran {$role->value} seharusnya ditolak liburkan.");
            } catch (AuthorizationException) {
            }

            try {
                JadwalKegiatan::batalLibur($kegiatan, $tanggal, $pengguna);
                $this->fail("Peran {$role->value} seharusnya ditolak batalLibur.");
            } catch (AuthorizationException) {
            }
        }

        $jamaah = User::factory()->create();
        try {
            JadwalKegiatan::liburkan($kegiatan, $tanggal, null, $jamaah);
            $this->fail('Jamaah tanpa peran seharusnya ditolak.');
        } catch (AuthorizationException) {
        }

        $this->assertDatabaseCount('kegiatan_libur', 0);
    }

    public function test_kalimat(): void
    {
        $this->assertSame(
            "Setiap Ahad ba'da Subuh",
            JadwalKegiatan::kalimat(new Kegiatan([
                'jenis' => JenisKegiatan::Kajian,
                'rutin' => true,
                'hari' => [7],
                'pekan' => null,
                'badal' => 'subuh',
            ])),
        );

        $this->assertSame(
            'Setiap Senin dan Kamis pukul 05:30',
            JadwalKegiatan::kalimat(new Kegiatan([
                'rutin' => true,
                'hari' => [4, 1],
                'pekan' => null,
                'jam' => '05:30',
            ])),
        );

        $this->assertSame(
            'Setiap Senin, Rabu, dan Jumat pukul 19:30',
            JadwalKegiatan::kalimat(new Kegiatan([
                'rutin' => true,
                'hari' => [1, 3, 5],
                'pekan' => null,
                'jam' => '19:30',
            ])),
        );

        $this->assertSame(
            "Setiap hari ba'da Isya",
            JadwalKegiatan::kalimat(new Kegiatan([
                'rutin' => true,
                'hari' => [1, 2, 3, 4, 5, 6, 7],
                'pekan' => null,
                'badal' => 'isya',
            ])),
        );

        $this->assertSame(
            "Ahad pekan ke-2 dan ke-4 ba'da Subuh",
            JadwalKegiatan::kalimat(new Kegiatan([
                'rutin' => true,
                'hari' => [7],
                'pekan' => [2, 4],
                'badal' => 'subuh',
            ])),
        );

        $this->assertSame(
            'Sabtu, 12 Desember 2026 pukul 05:30',
            JadwalKegiatan::kalimat(new Kegiatan([
                'rutin' => false,
                'mulai' => '2026-12-12',
                'jam' => '05:30',
            ])),
        );

        $this->assertSame(
            "Ahad, 29 November 2026 ba'da Maghrib",
            JadwalKegiatan::kalimat(new Kegiatan([
                'rutin' => false,
                'mulai' => '2026-11-29',
                'badal' => 'maghrib',
            ])),
        );

        $this->assertSame(
            "Setiap Ahad ba'da Subuh sampai 31 Januari 2027",
            JadwalKegiatan::kalimat(new Kegiatan([
                'rutin' => true,
                'hari' => [7],
                'pekan' => null,
                'badal' => 'subuh',
                'sampai' => '2027-01-31',
            ])),
        );

        // Data belum lengkap -> string kosong.
        $this->assertSame('', JadwalKegiatan::kalimat(new Kegiatan(['rutin' => false, 'jam' => '05:30'])));
        $this->assertSame('', JadwalKegiatan::kalimat(new Kegiatan(['rutin' => false, 'mulai' => '2026-12-12'])));
        $this->assertSame('', JadwalKegiatan::kalimat(new Kegiatan(['rutin' => true, 'hari' => [], 'jam' => '05:30'])));
        $this->assertSame('', JadwalKegiatan::kalimat(new Kegiatan(['rutin' => true, 'hari' => [7], 'pekan' => [], 'jam' => '05:30'])));
        $this->assertSame('', JadwalKegiatan::kalimat(new Kegiatan(['rutin' => true, 'hari' => [7]])));
    }

    public function test_terdekat_jumlah_query_tetap(): void
    {
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        $kegiatanAwal = Kegiatan::factory()->rutin([7, 3])->create([
            'mulai' => '2026-11-01',
            'jam' => null,
            'badal' => 'subuh',
        ]);
        Kegiatan::factory()->create([
            'rutin' => false,
            'mulai' => '2026-11-28',
            'jam' => '19:30',
            'badal' => null,
        ]);
        JadwalKegiatan::liburkan(
            $kegiatanAwal,
            CarbonImmutable::parse('2026-11-29', 'Asia/Jakarta'),
            'Libur awal',
            $sekretariat,
        );

        DB::enableQueryLog();
        DB::flushQueryLog();

        $hasilAwal = JadwalKegiatan::terdekat(14, 50);
        $logAwal = DB::getQueryLog();

        DB::disableQueryLog();

        for ($i = 0; $i < 20; $i++) {
            $k = Kegiatan::factory()->rutin([7, 3])->create([
                'mulai' => '2026-11-01',
                'jam' => null,
                'badal' => 'subuh',
            ]);
            if ($i % 2 === 0) {
                JadwalKegiatan::liburkan(
                    $k,
                    CarbonImmutable::parse('2026-12-06', 'Asia/Jakarta'),
                    'Libur ke-'.$i,
                    $sekretariat,
                );
            }
        }

        DB::enableQueryLog();
        DB::flushQueryLog();

        $hasilBanyak = JadwalKegiatan::terdekat(14, 50);
        $logBanyak = DB::getQueryLog();

        DB::disableQueryLog();

        $this->assertGreaterThan($hasilAwal->count(), $hasilBanyak->count());
        $this->assertSame(count($logAwal), count($logBanyak));

        $queryKegiatan = collect($logBanyak)->filter(
            fn (array $q): bool => str_contains(strtolower($q['query']), 'from `kegiatan`') || str_contains(strtolower($q['query']), 'from "kegiatan"'),
        );
        $queryLibur = collect($logBanyak)->filter(
            fn (array $q): bool => str_contains(strtolower($q['query']), 'kegiatan_libur'),
        );

        $this->assertCount(1, $queryKegiatan);
        $this->assertCount(1, $queryLibur);
    }

    public function test_sudah_lewat_rutin_dengan_sisa_tanggal_hanya_libur(): void
    {
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        $kegiatan = Kegiatan::factory()->rutin([7])->create([
            'judul' => 'Kajian Ahad Sisa Libur',
            'mulai' => '2026-11-01',
            'sampai' => '2026-11-29',
            'jam' => '05:30',
            'badal' => null,
        ]);

        JadwalKegiatan::liburkan(
            $kegiatan,
            CarbonImmutable::parse('2026-11-29', 'Asia/Jakarta'),
            'Renovasi masjid',
            $sekretariat,
        );

        $this->assertNull(JadwalKegiatan::berikutnya($kegiatan));
        $this->assertFalse(JadwalKegiatan::sudahLewat($kegiatan));

        // Sesudah tanggal terakhir (29 Nov 05.30 + 2 jam = 07.30) lewat, barulah dianggap sudah lewat.
        Carbon::setTestNow(Carbon::parse('2026-11-29 07:31:00', 'Asia/Jakarta'));
        $this->assertTrue(JadwalKegiatan::sudahLewat($kegiatan));
    }

    public function test_terdekat_menyertakan_kegiatan_kemarin_dalam_batas_dua_jam(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 00:10:00', 'Asia/Jakarta'));

        $sekaliKemarinLarut = Kegiatan::factory()->create([
            'judul' => 'Mabit Malam Kemarin',
            'rutin' => false,
            'mulai' => '2026-11-24',
            'jam' => '23:30',
            'badal' => null,
        ]);

        $rutinKemarinLarut = Kegiatan::factory()->rutin([2])->create([
            'judul' => 'Rutin Selasa Larut',
            'mulai' => '2026-11-03',
            'sampai' => '2026-11-24',
            'jam' => '23:30',
            'badal' => null,
        ]);

        $sekaliKemarinLewat = Kegiatan::factory()->create([
            'judul' => 'Kajian Kemarin Selesai',
            'rutin' => false,
            'mulai' => '2026-11-24',
            'jam' => '22:00',
            'badal' => null,
        ]);

        $terdekat = JadwalKegiatan::terdekat(14, 10);

        $this->assertSame(
            ['Mabit Malam Kemarin', 'Rutin Selasa Larut'],
            $terdekat->map(fn (JadwalItem $item): string => $item->kegiatan->judul)->all(),
        );
        $this->assertFalse(JadwalKegiatan::sudahLewat($sekaliKemarinLarut));
        $this->assertFalse(JadwalKegiatan::sudahLewat($rutinKemarinLarut));
        $this->assertTrue(JadwalKegiatan::sudahLewat($sekaliKemarinLewat));
        $this->assertSame('2026-11-24 23:30', JadwalKegiatan::berikutnya($rutinKemarinLarut)?->mulai->format('Y-m-d H:i'));

        Carbon::setTestNow(Carbon::parse('2026-11-25 01:31:00', 'Asia/Jakarta'));
        $this->assertCount(0, JadwalKegiatan::terdekat(14, 10));
        $this->assertTrue(JadwalKegiatan::sudahLewat($sekaliKemarinLarut));
        $this->assertTrue(JadwalKegiatan::sudahLewat($rutinKemarinLarut));
    }

    public function test_ubah_jadwal_membersihkan_libur_mendatang_tidak_cocok(): void
    {
        $kegiatan = Kegiatan::factory()->rutin([5, 7])->create([
            'mulai' => '2026-11-01',
            'jam' => '05:30',
            'badal' => null,
        ]);

        foreach ([
            '2026-11-22', // Ahad lampau — tetap dipertahankan.
            '2026-11-27', // Jumat mendatang.
            '2026-11-29', // Ahad pekan 5 mendatang.
            '2026-12-06', // Ahad pekan 1 mendatang.
            '2026-12-13', // Ahad pekan 2 mendatang.
        ] as $tanggal) {
            KegiatanLibur::create([
                'kegiatan_id' => $kegiatan->id,
                'tanggal' => $tanggal,
                'alasan' => 'Libur '.$tanggal,
            ]);
        }

        // Hapus hari Jumat: hanya 2026-11-27 terhapus.
        $kegiatan->update(['hari' => [7]]);

        $this->assertSame(
            ['2026-11-22', '2026-11-29', '2026-12-06', '2026-12-13'],
            $kegiatan->libur()->orderBy('tanggal')->get()->map(fn (KegiatanLibur $item): string => $item->tanggal->format('Y-m-d'))->all(),
        );

        // Batasi ke pekan 2 dan 4 serta sampai 2026-12-15: 2026-11-29 dan 2026-12-06 terhapus; 2026-11-22 (lampau) dan 2026-12-13 tetap.
        $kegiatan->update([
            'pekan' => [2, 4],
            'sampai' => '2026-12-15',
        ]);

        $this->assertSame(
            ['2026-11-22', '2026-12-13'],
            $kegiatan->libur()->orderBy('tanggal')->get()->map(fn (KegiatanLibur $item): string => $item->tanggal->format('Y-m-d'))->all(),
        );

        // Ubah rutin -> sekali: semua Libur mendatang terhapus, lampau tetap.
        $kegiatan->update([
            'rutin' => false,
            'mulai' => '2026-12-13',
            'sampai' => null,
            'hari' => null,
            'pekan' => null,
        ]);

        $this->assertSame(
            ['2026-11-22'],
            $kegiatan->libur()->orderBy('tanggal')->get()->map(fn (KegiatanLibur $item): string => $item->tanggal->format('Y-m-d'))->all(),
        );
    }

    public function test_metode_format_dan_daftar_berikutnya_terpusat(): void
    {
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        $this->assertSame('29 November 2026', JadwalKegiatan::formatTanggal(CarbonImmutable::parse('2026-11-29', 'Asia/Jakarta')));
        $this->assertSame('Senin, 23 November 2026', JadwalKegiatan::formatTanggalDenganHari(CarbonImmutable::parse('2026-11-23', 'Asia/Jakarta')));
        $this->assertSame('Selasa, 24 November 2026', JadwalKegiatan::formatTanggalDenganHari(CarbonImmutable::parse('2026-11-24', 'Asia/Jakarta')));
        $this->assertSame('Rabu, 25 November 2026', JadwalKegiatan::formatTanggalDenganHari(CarbonImmutable::parse('2026-11-25', 'Asia/Jakarta')));
        $this->assertSame('Kamis, 26 November 2026', JadwalKegiatan::formatTanggalDenganHari(CarbonImmutable::parse('2026-11-26', 'Asia/Jakarta')));
        $this->assertSame('Jumat, 27 November 2026', JadwalKegiatan::formatTanggalDenganHari(CarbonImmutable::parse('2026-11-27', 'Asia/Jakarta')));
        $this->assertSame('Sabtu, 28 November 2026', JadwalKegiatan::formatTanggalDenganHari(CarbonImmutable::parse('2026-11-28', 'Asia/Jakarta')));
        $this->assertSame('Ahad, 29 November 2026', JadwalKegiatan::formatTanggalDenganHari(CarbonImmutable::parse('2026-11-29', 'Asia/Jakarta')));
        $this->assertSame('Ahad, 29 November 2026 pukul 05:30', JadwalKegiatan::formatTanggalJam(CarbonImmutable::parse('2026-11-29 05:30', 'Asia/Jakarta')));

        $kegiatanJam = new Kegiatan(['jam' => '05:30', 'badal' => null]);
        $kegiatanBadal = new Kegiatan(['jam' => null, 'badal' => 'subuh']);
        $waktu = CarbonImmutable::parse('2026-11-29 05:30', 'Asia/Jakarta');

        $this->assertSame('05:30', JadwalKegiatan::formatWaktu($kegiatanJam, $waktu));
        $this->assertSame('pukul 05:30', JadwalKegiatan::formatWaktu($kegiatanJam, $waktu, denganPukul: true));
        $this->assertSame("ba'da Subuh", JadwalKegiatan::formatWaktu($kegiatanBadal, $waktu));
        $this->assertSame("ba'da Subuh", JadwalKegiatan::formatWaktu($kegiatanBadal, $waktu, denganPukul: true));

        $rutin = Kegiatan::factory()->rutin([7])->create([
            'mulai' => '2026-11-01',
            'jam' => '05:30',
            'badal' => null,
        ]);
        JadwalKegiatan::liburkan($rutin, CarbonImmutable::parse('2026-11-29', 'Asia/Jakarta'), 'Renovasi', $sekretariat);

        $daftar = JadwalKegiatan::daftarBerikutnya($rutin, 5);
        $this->assertCount(5, $daftar);
        $this->assertSame(
            ['2026-11-29', '2026-12-06', '2026-12-13', '2026-12-20', '2026-12-27'],
            $daftar->map(fn (JadwalItem $item): string => $item->mulai->format('Y-m-d'))->all(),
        );
        $this->assertSame('Renovasi', $daftar[0]->libur?->alasan);
        $this->assertNull($daftar[1]->libur);
    }

    public function test_waktu_badal_memakai_ejaan_zuhur_asar(): void
    {
        $kegiatanZuhur = new Kegiatan([
            'rutin' => true,
            'hari' => [7],
            'pekan' => null,
            'badal' => 'dzuhur',
        ]);
        $kegiatanAsar = new Kegiatan([
            'rutin' => true,
            'hari' => [7],
            'pekan' => null,
            'badal' => 'ashar',
        ]);
        $waktu = CarbonImmutable::parse('2026-11-29 12:00', 'Asia/Jakarta');

        $this->assertSame("Setiap Ahad ba'da Zuhur", JadwalKegiatan::kalimat($kegiatanZuhur));
        $this->assertSame("Setiap Ahad ba'da Asar", JadwalKegiatan::kalimat($kegiatanAsar));
        $this->assertSame("ba'da Zuhur", JadwalKegiatan::formatWaktu($kegiatanZuhur, $waktu));
        $this->assertSame("ba'da Zuhur", JadwalKegiatan::formatWaktu($kegiatanZuhur, $waktu, denganPukul: true));
        $this->assertSame("ba'da Asar", JadwalKegiatan::formatWaktu($kegiatanAsar, $waktu));
        $this->assertSame("ba'da Asar", JadwalKegiatan::formatWaktu($kegiatanAsar, $waktu, denganPukul: true));

        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create();

        Livewire::actingAs($sekretariat)
            ->test(CreateKegiatan::class)
            ->fillForm(['mode_waktu' => 'badal'])
            ->assertFormFieldExists('badal', function (Select $field): bool {
                $this->assertSame([
                    'subuh' => 'Subuh',
                    'dzuhur' => 'Zuhur',
                    'ashar' => 'Asar',
                    'maghrib' => 'Maghrib',
                    'isya' => 'Isya',
                ], $field->getOptions());

                return true;
            });
    }

    public function test_agenda_ringkas_menyembunyikan_rutin_pekanan_kecuali_libur(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:00:00', 'Asia/Jakarta'));

        $rutinPekanan = Kegiatan::factory()->rutin([1, 3])->create([
            'judul' => 'TPQ Anak',
            'mulai' => '2026-12-01',
            'jam' => null,
            'badal' => 'ashar',
            'tampil' => true,
        ]);

        Kegiatan::factory()->rutin([7], [2, 4])->create([
            'judul' => 'Kajian Ahad Pagi',
            'mulai' => '2026-12-01',
            'jam' => null,
            'badal' => 'subuh',
            'tampil' => true,
        ]);

        Kegiatan::factory()->create([
            'judul' => 'Bakti Sosial Kampung Lontar',
            'rutin' => false,
            'mulai' => '2026-12-20',
            'jam' => '08:00',
            'badal' => null,
            'tampil' => true,
        ]);

        KegiatanLibur::create([
            'kegiatan_id' => $rutinPekanan->id,
            'tanggal' => '2026-12-09',
            'alasan' => 'Pengurus rapat',
        ]);

        $agenda = JadwalKegiatan::agenda();

        $this->assertSame(
            [
                ['TPQ Anak', '2026-12-09', 'Pengurus rapat'],
                ['Kajian Ahad Pagi', '2026-12-13', null],
                ['Bakti Sosial Kampung Lontar', '2026-12-20', null],
                ['Kajian Ahad Pagi', '2026-12-27', null],
            ],
            $agenda->map(fn (JadwalItem $item): array => [
                $item->kegiatan->judul,
                $item->mulai->format('Y-m-d'),
                $item->libur?->alasan,
            ])->all(),
        );
        $this->assertNotNull($agenda[0]->libur);
    }

    public function test_agenda_memotong_jumlah_sesudah_penyaringan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:00:00', 'Asia/Jakarta'));

        foreach (['19:00', '19:30', '20:00'] as $indeks => $jam) {
            Kegiatan::factory()->rutin([1, 2, 3, 4, 5, 6, 7])->create([
                'judul' => 'Rutin Harian '.($indeks + 1),
                'mulai' => '2026-12-01',
                'jam' => $jam,
                'badal' => null,
                'tampil' => true,
            ]);
        }

        $sekali = Kegiatan::factory()->create([
            'judul' => 'Tabligh Hari Ke-25',
            'rutin' => false,
            'mulai' => '2026-12-28',
            'jam' => '08:00',
            'badal' => null,
            'tampil' => true,
        ]);

        // Tanpa penyaringan lebih dulu, 60 slot habis oleh rutin harian sebelum hari ke-25.
        $this->assertCount(60, JadwalKegiatan::terdekat(30, 60));
        $this->assertFalse(
            JadwalKegiatan::terdekat(30, 60)->contains(fn (JadwalItem $item): bool => $item->kegiatan->is($sekali)),
        );

        $agenda = JadwalKegiatan::agenda();

        $this->assertCount(1, $agenda);
        $this->assertTrue($agenda[0]->kegiatan->is($sekali));
        $this->assertSame('2026-12-28 08:00', $agenda[0]->mulai->format('Y-m-d H:i'));
    }

    public function test_rutin_urut_kemunculan_berikutnya(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:00:00', 'Asia/Jakarta'));

        $jumat = Kegiatan::factory()->rutin([5])->create([
            'judul' => 'Kajian Jumat Maghrib',
            'mulai' => '2026-12-01',
            'jam' => '18:30',
            'badal' => null,
        ]);

        $senin = Kegiatan::factory()->rutin([1])->create([
            'judul' => 'TPQ Senin',
            'mulai' => '2026-12-01',
            'jam' => '15:30',
            'badal' => null,
        ]);

        $ahadPekanDua = Kegiatan::factory()->rutin([7], [2])->create([
            'judul' => 'Kajian Ahad Pekan Kedua',
            'mulai' => '2026-12-01',
            'jam' => null,
            'badal' => 'subuh',
        ]);

        $tanpaJadwal = Kegiatan::factory()->rutin([7])->create([
            'judul' => 'Kajian Ahad Hanya Libur',
            'mulai' => '2026-11-01',
            'sampai' => '2026-12-06',
            'jam' => '05:30',
            'badal' => null,
        ]);

        KegiatanLibur::create([
            'kegiatan_id' => $tanpaJadwal->id,
            'tanggal' => '2026-12-06',
            'alasan' => 'Libur terakhir',
        ]);

        $terurut = JadwalKegiatan::urutRutin(collect([$tanpaJadwal, $ahadPekanDua, $senin, $jumat]));

        $this->assertSame(
            [$jumat->id, $senin->id, $ahadPekanDua->id, $tanpaJadwal->id],
            $terurut->pluck('id')->all(),
        );

        // Waktu sama -> urut menurut judul, lalu id.
        $seninBeta = Kegiatan::factory()->rutin([1])->create([
            'judul' => 'Beta Senin',
            'mulai' => '2026-12-01',
            'jam' => '15:30',
            'badal' => null,
        ]);
        $seninAlfaPertama = Kegiatan::factory()->rutin([1])->create([
            'judul' => 'Alfa Senin',
            'mulai' => '2026-12-01',
            'jam' => '15:30',
            'badal' => null,
        ]);
        $seninAlfaKedua = Kegiatan::factory()->rutin([1])->create([
            'judul' => 'Alfa Senin',
            'mulai' => '2026-12-01',
            'jam' => '15:30',
            'badal' => null,
        ]);

        $terurutSeri = JadwalKegiatan::urutRutin(collect([$seninBeta, $seninAlfaKedua, $seninAlfaPertama]));

        $this->assertSame(
            [$seninAlfaPertama->id, $seninAlfaKedua->id, $seninBeta->id],
            $terurutSeri->pluck('id')->all(),
        );
    }

    public function test_pola_hari_tanpa_waktu(): void
    {
        $this->assertSame(
            'Setiap Ahad',
            JadwalKegiatan::polaHari(new Kegiatan([
                'rutin' => true,
                'hari' => [7],
                'pekan' => null,
                'badal' => 'subuh',
            ])),
        );

        $this->assertSame(
            'Ahad pekan ke-2 dan ke-4',
            JadwalKegiatan::polaHari(new Kegiatan([
                'rutin' => true,
                'hari' => [7],
                'pekan' => [2, 4],
                'badal' => 'subuh',
            ])),
        );

        $this->assertSame(
            'Setiap hari',
            JadwalKegiatan::polaHari(new Kegiatan([
                'rutin' => true,
                'hari' => [1, 2, 3, 4, 5, 6, 7],
                'pekan' => null,
                'badal' => 'isya',
            ])),
        );

        $denganSampai = new Kegiatan([
            'rutin' => true,
            'hari' => [1, 3],
            'pekan' => null,
            'jam' => '15:30',
            'sampai' => '2026-10-28',
        ]);

        $this->assertSame(
            'Setiap Senin dan Rabu sampai 28 Oktober 2026',
            JadwalKegiatan::polaHari($denganSampai),
        );
        $this->assertSame(
            'Setiap Senin dan Rabu pukul 15:30 sampai 28 Oktober 2026',
            JadwalKegiatan::kalimat($denganSampai),
        );

        $this->assertSame(
            '',
            JadwalKegiatan::polaHari(new Kegiatan([
                'rutin' => false,
                'mulai' => '2026-12-20',
                'jam' => '08:00',
            ])),
        );

        $this->assertSame('', JadwalKegiatan::polaHari(new Kegiatan(['rutin' => true, 'hari' => []])));
        $this->assertSame('', JadwalKegiatan::polaHari(new Kegiatan(['rutin' => true, 'hari' => [7], 'pekan' => []])));
    }

    public function test_helper_baris_kegiatan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-03 10:00:00', 'Asia/Jakarta'));

        $this->assertSame(
            'Kajian Fiqih: Bab Thaharah',
            JadwalKegiatan::judulDenganTema(new Kegiatan(['judul' => ' Kajian Fiqih ', 'tema' => ' Bab Thaharah '])),
        );
        $this->assertSame(
            'Kajian Subuh',
            JadwalKegiatan::judulDenganTema(new Kegiatan(['judul' => 'Kajian Subuh', 'tema' => null])),
        );
        $this->assertSame(
            'Kajian Subuh',
            JadwalKegiatan::judulDenganTema(new Kegiatan(['judul' => 'Kajian Subuh', 'tema' => '   '])),
        );

        $this->assertSame(
            'Ustadz Ahmad',
            JadwalKegiatan::pemateri(new Kegiatan(['pemateri' => ' Ustadz Ahmad '])),
        );
        $this->assertNull(JadwalKegiatan::pemateri(new Kegiatan(['pemateri' => null])));
        $this->assertNull(JadwalKegiatan::pemateri(new Kegiatan(['pemateri' => '   '])));

        $this->assertNull(JadwalKegiatan::tempatLuarMasjid(new Kegiatan(['tempat' => null])));
        $this->assertNull(JadwalKegiatan::tempatLuarMasjid(new Kegiatan(['tempat' => '   '])));
        $this->assertNull(JadwalKegiatan::tempatLuarMasjid(new Kegiatan(['tempat' => 'Masjid Bukit Palma'])));
        $this->assertNull(JadwalKegiatan::tempatLuarMasjid(new Kegiatan(['tempat' => '  masjid bukit palma  '])));
        $this->assertSame(
            'Balai RW 05 Kelurahan Lontar',
            JadwalKegiatan::tempatLuarMasjid(new Kegiatan(['tempat' => ' Balai RW 05 Kelurahan Lontar '])),
        );

        $this->assertSame('Hari ini', JadwalKegiatan::awalanHari(CarbonImmutable::parse('2026-12-03 18:30', 'Asia/Jakarta')));
        $this->assertSame('Besok', JadwalKegiatan::awalanHari(CarbonImmutable::parse('2026-12-04 05:30', 'Asia/Jakarta')));
        $this->assertNull(JadwalKegiatan::awalanHari(CarbonImmutable::parse('2026-12-05 08:00', 'Asia/Jakarta')));
        $this->assertNull(JadwalKegiatan::awalanHari(CarbonImmutable::parse('2026-12-02 23:30', 'Asia/Jakarta')));

        $this->assertSame('Surabaya', config('masjid.kota'));
        $this->assertSame(
            'https://www.google.com/maps/search/?api=1&query=Balai%20RW%2005%20Kelurahan%20Lontar%2C%20Surabaya',
            JadwalKegiatan::urlPeta(new Kegiatan(['tempat' => ' Balai RW 05 Kelurahan Lontar '])),
        );
        $this->assertNull(JadwalKegiatan::urlPeta(new Kegiatan(['tempat' => 'Masjid Bukit Palma'])));
        $this->assertNull(JadwalKegiatan::urlPeta(new Kegiatan(['tempat' => ''])));

        config(['masjid.kota' => 'Sidoarjo']);
        $this->assertSame(
            'https://www.google.com/maps/search/?api=1&query=Balai%20RW%2005%2C%20Sidoarjo',
            JadwalKegiatan::urlPeta(new Kegiatan(['tempat' => 'Balai RW 05'])),
        );
    }
}

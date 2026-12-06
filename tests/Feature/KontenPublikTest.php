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
        $rutinJumat = Kegiatan::factory()->rutin([5])->create([
            'judul' => 'Kajian Rutin Jumat Pekanan',
            'jenis' => JenisKegiatan::Kajian,
            'pemateri' => 'Ustadz Rizal',
            'tempat' => 'Masjid Bukit Palma',
            'mulai' => '2026-11-01',
            'jam' => null,
            'badal' => 'maghrib',
            'tampil' => true,
        ]);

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

        $rutinPekan = Kegiatan::factory()->rutin([7], [2])->create([
            'judul' => 'Kajian Ahad Pekan Kedua',
            'jenis' => JenisKegiatan::Kajian,
            'pemateri' => 'Ustadz Faiz',
            'tempat' => 'Aula Masjid',
            'mulai' => '2026-11-01',
            'jam' => '08:30',
            'badal' => null,
            'tampil' => true,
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

        $sekaliHariIni = Kegiatan::factory()->create([
            'judul' => 'Kajian Malam Hari Ini',
            'jenis' => JenisKegiatan::Kajian,
            'pemateri' => 'Ustadz Bilal',
            'tema' => 'Adab Majelis',
            'tempat' => 'Masjid Bukit Palma',
            'rutin' => false,
            'mulai' => '2026-11-25',
            'jam' => '19:30',
            'badal' => null,
            'tampil' => true,
        ]);

        $sekaliBesok = Kegiatan::factory()->create([
            'judul' => 'Gotong Royong Besok',
            'jenis' => JenisKegiatan::Sosial,
            'pemateri' => null,
            'tema' => null,
            'tempat' => 'Balai RW 05',
            'rutin' => false,
            'mulai' => '2026-11-26',
            'jam' => '08:00',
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

        $lewatOktober = Kegiatan::factory()->create([
            'judul' => 'Pengajian Oktober Lalu',
            'jenis' => JenisKegiatan::Kajian,
            'pemateri' => null,
            'tema' => null,
            'rutin' => false,
            'mulai' => '2026-10-15',
            'jam' => '08:00',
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
            ->assertSee('Agenda')
            ->assertSee('30 hari ke depan')
            ->assertSee('Kegiatan rutin')
            ->assertSee('Sudah lewat')
            ->assertSee('href="'.route('galeri').'"', false)
            ->assertSee('Galeri')
            ->assertSee('Kajian Malam Hari Ini: Adab Majelis')
            ->assertSee('19:30')
            ->assertSee('Gotong Royong Besok')
            ->assertSee('Besok')
            ->assertSee('09:00')
            ->assertSee('Kerja Bakti Halaman')
            ->assertSee('href="'.route('kegiatan.detail', $sekaliDatang).'"', false)
            ->assertSee('Libur')
            ->assertSee('Alasan: Renovasi aula')
            ->assertDontSee('Alasan Libur:')
            ->assertSee("Setiap Ahad ba'da Subuh")
            ->assertSee('href="'.route('kegiatan.detail', $rutinAhad).'"', false)
            ->assertSeeInOrder([
                'Agenda',
                '30 hari ke depan',
                'Kajian Malam Hari Ini: Adab Majelis',
                $sekaliBesok->judul,
                $sekaliDatang->judul,
                $rutinAhad->judul,
                $rutinSisaLibur->judul,
                'Desember 2026',
                $rutinPekan->judul,
                'Kegiatan rutin',
                $rutinJumat->judul,
                $rutinAhad->judul,
                $rutinPekan->judul,
                $rutinSisaLibur->judul,
                'Sudah lewat',
                'November 2026',
                $lewatHariIni->judul,
                $lewatKemarin->judul,
                $rutinBerakhir->judul,
                'Oktober 2026',
                $lewatOktober->judul,
            ])
            ->assertSee('href="'.route('kegiatan.detail', $lewatKemarin).'"', false)
            ->assertSee('href="'.route('kegiatan.detail', $rutinBerakhir).'"', false)
            ->assertDontSee('Minggu')
            ->assertDontSee('Kegiatan Rahasia')
            ->assertDontSee('Kajian Bulan Depan Jauh')
            ->assertDontSee('M2 12V8a6 6 0 0 1 12 0v4', false)
            ->assertDontSee('max-w-3xl', false)
            ->assertDontSee('neutral-', false)
            ->assertDontSee('class="meta"', false)
            ->assertDontSee('scroll-mt-', false);

        $htmlKegiatan = $response->getContent();
        $this->assertSame(1, substr_count($htmlKegiatan, $rutinBerakhir->judul));
        $this->assertSame(1, preg_match('/id="agenda-heading".*?id="kegiatan-rutin-heading"/s', $htmlKegiatan, $bagianAgenda));
        $this->assertStringNotContainsString("ba'da Subuh", $bagianAgenda[0]);
        $this->assertStringNotContainsString('06:30', $bagianAgenda[0]);
        $this->assertStringNotContainsString($rutinJumat->judul, $bagianAgenda[0]);
        $this->assertStringContainsString('Alasan: Renovasi aula', $bagianAgenda[0]);
        $this->assertMatchesRegularExpression('/<li\b[^>]*class="[^"]*\bbulan-label\b[^"]*"[^>]*>\s*Desember 2026\s*<\/li>/', $bagianAgenda[0]);

        $this->assertSame(1, preg_match('/<li\b[^>]*wire:key="grup-2026-11-25"[^>]*>.*?<\/ul>\s*<\/li>/s', $bagianAgenda[0], $grupHariIni));
        $this->assertMatchesRegularExpression('/<li\b(?=[^>]*class="[^"]*\bkini\b[^"]*")(?=[^>]*aria-current="date")[^>]*>/', $grupHariIni[0]);
        $this->assertStringContainsString('Hari ini', $grupHariIni[0]);
        $this->assertStringContainsString('Kajian Malam Hari Ini: Adab Majelis', $grupHariIni[0]);
        $this->assertMatchesRegularExpression('/<p\b[^>]*class="(?:[^"]*\s)?baris-meta(?:\s[^"]*)?"[^>]*>.*?<span\b[^>]*class="[^"]*\bkegiatan-waktu\b[^"]*"[^>]*>\s*19:30\s*<\/span>.*?<span\b[^>]*class="[^"]*\bpemateri\b[^"]*"[^>]*>\s*Ustadz Bilal\s*<\/span>.*?<\/p>/s', $grupHariIni[0]);
        $this->assertStringContainsString('Ustadz Bilal', $grupHariIni[0]);
        $this->assertStringNotContainsString('Masjid Bukit Palma', $grupHariIni[0]);

        $this->assertSame(1, preg_match('/<li\b[^>]*wire:key="grup-2026-11-26"[^>]*>.*?<\/ul>\s*<\/li>/s', $bagianAgenda[0], $grupBesok));
        $this->assertMatchesRegularExpression('/<li\b[^>]*class="[^"]*\bbesok\b[^"]*"[^>]*>/', $grupBesok[0]);
        $this->assertStringContainsString('Besok', $grupBesok[0]);
        $this->assertStringContainsString('Gotong Royong Besok', $grupBesok[0]);
        $this->assertStringContainsString('Balai RW 05', $grupBesok[0]);

        $this->assertSame(1, preg_match('/<li\b[^>]*wire:key="grup-2026-11-29"[^>]*>.*?<\/ul>\s*<\/li>/s', $bagianAgenda[0], $grupDuaKegiatan));
        $this->assertSame(1, substr_count($grupDuaKegiatan[0], 'class="tgl"'));
        $this->assertStringContainsString($rutinAhad->judul, $grupDuaKegiatan[0]);
        $this->assertStringContainsString($rutinSisaLibur->judul, $grupDuaKegiatan[0]);

        $this->assertSame(1, preg_match('/id="kegiatan-rutin-heading".*?id="sudah-lewat-heading"/s', $htmlKegiatan, $bagianRutin));
        $this->assertMatchesRegularExpression('/<p\b[^>]*class="(?:[^"]*\s)?baris-meta(?:\s[^"]*)?"[^>]*>.*?<span\b[^>]*class="[^"]*\bpemateri\b[^"]*"[^>]*>\s*Ustadz Faiz\s*<\/span>.*?<span>\s*Aula Masjid\s*<\/span>.*?<\/p>/s', $bagianRutin[0]);

        $this->assertSame(1, preg_match('/id="sudah-lewat-heading".*/s', $htmlKegiatan, $bagianSudahLewat));
        $this->assertMatchesRegularExpression('/<h3\b[^>]*>\s*November 2026\s*<\/h3>/', $bagianSudahLewat[0]);
        $this->assertMatchesRegularExpression('/<h3\b[^>]*>\s*Oktober 2026\s*<\/h3>/', $bagianSudahLewat[0]);
        $this->assertMatchesRegularExpression('/<p\b[^>]*class="(?:[^"]*\s)?baris-meta(?:\s[^"]*)?"[^>]*>\s*Jumat, 20 November 2026\s*<\/p>/', $bagianSudahLewat[0]);
        $this->assertStringContainsString('Jumat, 20 November 2026', $bagianSudahLewat[0]);
        $this->assertStringContainsString('Setiap Jumat pukul 05:30 sampai 20 November 2026', $bagianSudahLewat[0]);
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
            ->assertSeeInOrder(['November 2026', 'Arsip Kegiatan 15', 'Arsip Kegiatan 04'])
            ->assertDontSee('Arsip Kegiatan 03')
            ->assertDontSee('Arsip Kegiatan 01');

        $htmlSatu = $halamanSatu->getContent();
        $this->assertMatchesRegularExpression('/<section\b[^>]*class="[^"]*\bkegiatan-lewat\b[^"]*"[^>]*>\s*<h2\b(?![^>]*\bscroll-mt-)[^>]*id="sudah-lewat-heading"(?![^>]*\bscroll-mt-)[^>]*>\s*Sudah lewat\s*<\/h2>/s', $htmlSatu);
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertIsString($css);
        $this->assertMatchesRegularExpression('/\.kegiatan-lewat\s*>\s*h2\s*\{[^}]*scroll-margin-top:\s*1\.5rem\s*;/s', $css);
        $this->assertMatchesRegularExpression('/html:has\(main\s*>\s*\.kegiatan\)\s*\{[^}]*scroll-padding-block:\s*calc\(var\(--tinggi-bilah\)\s*\+\s*12px\)(?:\s+calc\(var\(--tinggi-bilah\)\s*\+\s*12px\))?\s*;/s', $css);
        $this->assertStringNotContainsString('scroll-padding-block: 84px 84px', $css);
        $halamanSatu->assertDontSee('Sebelumnya');
        $this->assertSame(1, preg_match('/<nav\b[^>]*aria-label="Navigasi halaman arsip kegiatan"[^>]*>.*?<\/nav>/s', $htmlSatu, $navSatu));
        $this->assertStringNotContainsString('Sebelumnya', $navSatu[0]);
        $this->assertStringNotContainsString('wire:click="previousPage"', $navSatu[0]);
        $this->assertStringNotContainsString('aria-disabled', $navSatu[0]);
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*wire:click="nextPage")(?![^>]*aria-disabled)[^>]*>\s*Berikutnya\s*<svg\b[^>]*>.*?<\/svg>\s*<\/button>/s', $navSatu[0]);

        $halamanDua = $this->get(route('kegiatan', ['page' => 2]));
        $halamanDua->assertOk()
            ->assertSeeInOrder(['November 2026', 'Arsip Kegiatan 03', 'Arsip Kegiatan 01'])
            ->assertDontSee('Arsip Kegiatan 15')
            ->assertDontSee('Arsip Kegiatan 04')
            ->assertDontSee('Berikutnya');

        $htmlDua = $halamanDua->getContent();
        $this->assertSame(1, preg_match('/<nav\b[^>]*aria-label="Navigasi halaman arsip kegiatan"[^>]*>.*?<\/nav>/s', $htmlDua, $navDua));
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*wire:click="previousPage")(?![^>]*aria-disabled)[^>]*>\s*<svg\b[^>]*>.*?<\/svg>\s*Sebelumnya\s*<\/button>/s', $navDua[0]);
        $this->assertStringNotContainsString('Berikutnya', $navDua[0]);
        $this->assertStringNotContainsString('wire:click="nextPage"', $navDua[0]);
        $this->assertStringNotContainsString('aria-disabled', $navDua[0]);

        $halamanLewatBatas = $this->get(route('kegiatan', ['page' => 99]));
        $halamanLewatBatas->assertOk()
            ->assertSee('Halaman 2 dari 2')
            ->assertSee('Arsip Kegiatan 03')
            ->assertSee('Arsip Kegiatan 01')
            ->assertDontSee('Arsip Kegiatan 15')
            ->assertDontSee('Arsip Kegiatan 04')
            ->assertDontSee('Berikutnya');

        $htmlLewatBatas = $halamanLewatBatas->getContent();
        $this->assertSame(1, preg_match('/<nav\b[^>]*aria-label="Navigasi halaman arsip kegiatan"[^>]*>.*?<\/nav>/s', $htmlLewatBatas, $navLewatBatas));
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*wire:click="previousPage")(?![^>]*aria-disabled)[^>]*>\s*<svg\b[^>]*>.*?<\/svg>\s*Sebelumnya\s*<\/button>/s', $navLewatBatas[0]);
        $this->assertStringNotContainsString('Berikutnya', $navLewatBatas[0]);
        $this->assertStringNotContainsString('wire:click="nextPage"', $navLewatBatas[0]);
        $this->assertStringNotContainsString('aria-disabled', $navLewatBatas[0]);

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

    public function test_agenda_kosong_menampilkan_tautan_kegiatan_rutin_hanya_bila_ada_rutin(): void
    {
        $tanpaKegiatan = $this->get(route('kegiatan'));

        $tanpaKegiatan->assertOk()
            ->assertSee('Belum ada kegiatan dalam 30 hari ke depan.')
            ->assertDontSee('Lihat kegiatan rutin')
            ->assertDontSee('?bagian=rutin#kegiatan-rutin-heading', false);

        Kegiatan::factory()->rutin([5])->create([
            'judul' => 'Kajian Rutin Jumat Saja',
            'jenis' => JenisKegiatan::Kajian,
            'pemateri' => 'Ustadz Rizal',
            'tempat' => 'Masjid Bukit Palma',
            'mulai' => '2026-11-01',
            'jam' => null,
            'badal' => 'maghrib',
            'tampil' => true,
        ]);

        $rutinSaja = $this->get(route('kegiatan'));

        $rutinSaja->assertOk()
            ->assertSee('Belum ada kegiatan dalam 30 hari ke depan.')
            ->assertSee('Lihat kegiatan rutin')
            ->assertSee('Kajian Rutin Jumat Saja');

        $htmlRutinSaja = $rutinSaja->getContent();
        $this->assertSame(1, preg_match('/id="agenda-heading".*?id="kegiatan-rutin-heading"/s', $htmlRutinSaja, $bagianAgenda));
        $this->assertMatchesRegularExpression(
            '/Belum ada kegiatan dalam 30 hari ke depan\..*?<a\b(?=[^>]*href="\?bagian=rutin#kegiatan-rutin-heading")(?![^>]*\bwire:navigate\b)[^>]*>\s*Lihat kegiatan rutin\s*<\/a>/s',
            $bagianAgenda[0],
        );

        Kegiatan::factory()->create([
            'judul' => 'Kerja Bakti Terjadwal',
            'rutin' => false,
            'mulai' => '2026-11-28',
            'jam' => '08:00',
            'tampil' => true,
        ]);

        $agendaTerisi = $this->get(route('kegiatan'));

        $agendaTerisi->assertOk()
            ->assertSee('Kerja Bakti Terjadwal')
            ->assertDontSee('Belum ada kegiatan dalam 30 hari ke depan.')
            ->assertDontSee('Lihat kegiatan rutin');
    }

    public function test_tab_kegiatan_dirender_server_sesuai_bagian(): void
    {
        $periksaKeadaanTab = function (string $html, string $aktif): void {
            $this->assertMatchesRegularExpression(
                '/<[a-z]+\b(?=[^>]*role="tablist")(?=[^>]*aria-label="Bagian halaman Kegiatan")[^>]*>/i',
                $html,
            );

            $daftarTab = [
                'agenda' => 'Agenda',
                'rutin' => 'Rutin',
                'lewat' => 'Sudah lewat',
            ];

            foreach ($daftarTab as $kunci => $label) {
                $terpilih = $kunci === $aktif;
                $ariaSelected = $terpilih ? 'true' : 'false';
                $tabIndex = $terpilih ? '0' : '-1';

                $this->assertMatchesRegularExpression(
                    '/<button\b(?=[^>]*type="button")(?=[^>]*role="tab")(?=[^>]*id="tab-'.$kunci.'")(?=[^>]*aria-selected="'.$ariaSelected.'")(?=[^>]*tabindex="'.$tabIndex.'")[^>]*>\s*'.preg_quote($label, '/').'\s*<\/button>/s',
                    $html,
                );

                if ($terpilih) {
                    $this->assertMatchesRegularExpression(
                        '/<section\b(?=[^>]*id="panel-'.$kunci.'")(?=[^>]*role="tabpanel")(?=[^>]*aria-labelledby="tab-'.$kunci.'")(?![^>]*\bhidden\b)[^>]*>/',
                        $html,
                    );
                } else {
                    $this->assertMatchesRegularExpression(
                        '/<section\b(?=[^>]*id="panel-'.$kunci.'")(?=[^>]*role="tabpanel")(?=[^>]*aria-labelledby="tab-'.$kunci.'")(?=[^>]*hidden="until-found")[^>]*>/',
                        $html,
                    );
                }
            }
        };

        $tanpaQuery = $this->get(route('kegiatan'));
        $tanpaQuery->assertOk()
            ->assertSee('x-data="tabHalaman({ sah: [\'agenda\', \'rutin\', \'lewat\'], bawaan: \'agenda\', param: \'bagian\', penuhDesktop: true, judul: \'.kegiatan-judul\', wadah: \'.kegiatan-pilih-wadah\' })"', false);
        $periksaKeadaanTab($tanpaQuery->getContent(), 'agenda');

        $rutin = $this->get(route('kegiatan', ['bagian' => 'rutin']));
        $rutin->assertOk();
        $periksaKeadaanTab($rutin->getContent(), 'rutin');

        $lewat = $this->get(route('kegiatan', ['bagian' => 'lewat']));
        $lewat->assertOk();
        $periksaKeadaanTab($lewat->getContent(), 'lewat');

        $sampah = $this->get(route('kegiatan', ['bagian' => 'abc']));
        $sampah->assertOk();
        $periksaKeadaanTab($sampah->getContent(), 'agenda');

        $kosong = $this->get(route('kegiatan').'?bagian=');
        $kosong->assertOk();
        $periksaKeadaanTab($kosong->getContent(), 'agenda');

        $hurufBesar = $this->get(route('kegiatan', ['bagian' => 'LEWAT']));
        $hurufBesar->assertOk();
        $periksaKeadaanTab($hurufBesar->getContent(), 'agenda');

        for ($i = 1; $i <= 15; $i++) {
            Kegiatan::factory()->create([
                'judul' => sprintf('Arsip Tab %02d', $i),
                'rutin' => false,
                'mulai' => sprintf('2026-11-%02d', 9 + $i),
                'jam' => '08:00',
                'tampil' => true,
            ]);
        }

        $komponen = Livewire::test('pages::kegiatan')
            ->assertSet('bagian', 'agenda')
            ->call('nextPage')
            ->assertSet('bagian', 'lewat');

        $periksaKeadaanTab($komponen->html(), 'lewat');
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
            ->assertSee('href="'.route('kegiatan').'"', false)
            ->assertSee('Kajian Tafsir Ahad')
            ->assertSee('Kajian')
            ->assertSee('Ustadz Hasan')
            ->assertSee('Tadabbur Surah Al-Kahfi')
            ->assertSee('Ruang Utama Masjid')
            ->assertSee("ba'da Subuh")
            ->assertSee('Setiap Ahad')
            ->assertDontSee("Setiap Ahad ba'da Subuh")
            ->assertSee('Buka di peta')
            ->assertSee('href="https://www.google.com/maps/search/?api=1&amp;query=Ruang%20Utama%20Masjid%2C%20Surabaya"', false)
            ->assertSee('Bagikan')
            ->assertSee('Terbuka untuk jamaah.')
            ->assertSee('Membawa mushaf.')
            ->assertSee('&lt;b&gt;teks polos&lt;/b&gt;', false)
            ->assertDontSee('<b>teks polos</b>', false)
            ->assertSee('5 jadwal berikutnya')
            ->assertSeeInOrder([
                'Ahad, 29 November 2026',
                'Libur',
                'Alasan: Pemateri berhalangan',
                'Ahad, 6 Desember 2026',
                'Ahad, 13 Desember 2026',
                'Ahad, 20 Desember 2026',
                'Ahad, 27 Desember 2026',
            ])
            ->assertDontSee('Alasan Libur:')
            ->assertDontSee('Minggu')
            ->assertSee($rutin->urlGambar(), false)
            ->assertSee('alt=""', false)
            ->assertDontSee('alt="Kajian Tafsir Ahad"', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('kegiatan-poster-gambar', false)
            ->assertSee('Buka poster ukuran penuh (buka di tab baru)')
            ->assertDontSee('aspect-[4/3]', false)
            ->assertSee('href="https://photos.app.goo.gl/albumkajian1"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('tab baru')
            ->assertDontSee('M2 12V8a6 6 0 0 1 12 0v4', false)
            ->assertDontSee('max-w-3xl', false)
            ->assertDontSee('neutral-', false)
            ->assertDontSee('kegiatan-pil', false)
            ->assertDontSee('whitespace-pre-line', false);

        $cssDetail = file_get_contents(resource_path('css/app.css'));
        $this->assertIsString($cssDetail);
        $this->assertMatchesRegularExpression('/\.kegiatan-detail\s+\.keterangan\s+p\s*\{[^}]*white-space:\s*pre-line\s*;/s', $cssDetail);

        $htmlDetail = $response->getContent();
        $this->assertMatchesRegularExpression('/<article\b[^>]*class="[^"]*\bkegiatan-detail\b[^"]*\bberposter\b[^"]*"[^>]*>/', $htmlDetail);
        $this->assertSame(1, preg_match('/<header\b[^>]*class="[^"]*\bkepala-detail\b[^"]*"[^>]*>(.*?)<\/header>/s', $htmlDetail, $kepalaDetail));
        $this->assertMatchesRegularExpression('/<p\b[^>]*>\s*Kajian\s*<\/p>.*?<h1\b[^>]*>\s*Kajian Tafsir Ahad\s*<\/h1>/s', $kepalaDetail[1]);
        $this->assertSame(1, preg_match('/<div\b[^>]*class="[^"]*\btumpuk\b(?![^"]*\blalu\b)[^"]*"[^>]*>(.*?)<\/div>/s', $kepalaDetail[1], $blokTanggal));
        $this->assertMatchesRegularExpression('/Ahad.*?<b\b[^>]*class="[^"]*\bangka\b[^"]*"[^>]*>\s*6\s*<\/b>.*?Des/s', $blokTanggal[1]);
        $this->assertSame(1, preg_match('/<div\b[^>]*class="[^"]*\bkapan\b[^"]*"[^>]*>(.*?)<\/div>/s', $kepalaDetail[1], $bagianKapan));
        $teksKapan = html_entity_decode($bagianKapan[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $this->assertStringContainsString("ba'da Subuh", $teksKapan);
        $this->assertStringContainsString('Setiap Ahad', $teksKapan);

        $this->assertSame(1, preg_match('/<dl\b[^>]*class="[^"]*\binfo\b[^"]*"[^>]*>(.*?)<\/dl>/s', $htmlDetail, $daftarInfo));
        $this->assertStringContainsString('<dt>Pemateri</dt>', $daftarInfo[1]);
        $this->assertStringContainsString('<dt>Tema</dt>', $daftarInfo[1]);
        $this->assertStringContainsString('<dt>Tempat</dt>', $daftarInfo[1]);
        $this->assertStringNotContainsString('<dt>Jenis</dt>', $daftarInfo[1]);
        $this->assertStringNotContainsString('<dt>Jadwal</dt>', $daftarInfo[1]);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="https:\/\/www\.google\.com\/maps\/search\/\?api=1&(?:amp;)?query=Ruang%20Utama%20Masjid%2C%20Surabaya")(?=[^>]*target="_blank")(?=[^>]*rel="noopener noreferrer")[^>]*>\s*Buka di peta\s*<span\b[^>]*class="[^"]*\bsr-only\b[^"]*"[^>]*>\s*\(buka di tab baru\)\s*<\/span>\s*<\/a>/s',
            $daftarInfo[1],
        );

        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*type="button")(?=[^>]*class="(?:[^"]*\s)?pil(?:\s[^"]*)?")[^>]*>.*?Bagikan\s*<\/button>/s', $htmlDetail);
        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="'.preg_quote($rutin->urlGambar(), '/').'")(?=[^>]*target="_blank")(?=[^>]*rel="noopener noreferrer")[^>]*>\s*<img\b(?=[^>]*src="'.preg_quote($rutin->urlGambar(), '/').'")(?=[^>]*alt="")(?=[^>]*loading="lazy")(?=[^>]*kegiatan-poster-gambar)[^>]*>/s',
            $htmlDetail,
        );
        $this->assertSame(1, preg_match('/<li\b([^>]*wire:key="berikutnya-0"[^>]*)>(.*?)<\/li>/s', $htmlDetail, $barisLibur));
        $this->assertDoesNotMatchRegularExpression('/\bclass="[^"]*\bpertama\b/', $barisLibur[1]);
        $teksBarisLibur = html_entity_decode($barisLibur[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $this->assertStringContainsString('Libur', $teksBarisLibur);
        $this->assertStringContainsString('Alasan: Pemateri berhalangan', $teksBarisLibur);
        $this->assertStringNotContainsString("ba'da Subuh", $teksBarisLibur);

        $this->assertSame(1, preg_match('/<li\b([^>]*wire:key="berikutnya-1"[^>]*)>(.*?)<\/li>/s', $htmlDetail, $barisNormal));
        $this->assertMatchesRegularExpression('/\bclass="[^"]*\bpertama\b/', $barisNormal[1]);
        $teksBarisNormal = html_entity_decode($barisNormal[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $this->assertStringContainsString('Ahad, 6 Desember 2026', $teksBarisNormal);
        $this->assertStringContainsString("ba'da Subuh", $teksBarisNormal);

        $this->assertSame(1, preg_match('/<li\b([^>]*wire:key="berikutnya-2"[^>]*)>(.*?)<\/li>/s', $htmlDetail, $barisKetiga));
        $this->assertDoesNotMatchRegularExpression('/\bclass="[^"]*\bpertama\b/', $barisKetiga[1]);

        $sekali = Kegiatan::factory()->create([
            'judul' => 'Santunan Anak Yatim',
            'jenis' => JenisKegiatan::Sosial,
            'pemateri' => null,
            'tema' => null,
            'tempat' => 'Masjid Bukit Palma',
            'rutin' => false,
            'mulai' => '2026-12-12',
            'jam' => '09:00',
            'badal' => null,
            'gambar' => null,
            'tautan_album' => null,
            'tampil' => true,
        ]);

        $responseSekali = $this->get(route('kegiatan.detail', $sekali));
        $responseSekali->assertOk()
            ->assertSee('<title>Santunan Anak Yatim — Masjid Bukit Palma</title>', false)
            ->assertSee('09:00')
            ->assertSee('Sabtu, 12 Desember 2026')
            ->assertDontSee('pukul 09:00')
            ->assertDontSee('Sudah berlangsung')
            ->assertDontSee('Buka di peta')
            ->assertDontSee('5 jadwal berikutnya')
            ->assertDontSee('Buka album foto');

        $htmlSekali = $responseSekali->getContent();
        $this->assertMatchesRegularExpression('/<article\b[^>]*class="[^"]*\bkegiatan-detail\b(?![^"]*\bberposter\b)[^"]*"[^>]*>/', $htmlSekali);
        $this->assertSame(1, preg_match('/<div\b[^>]*class="[^"]*\btumpuk\b(?![^"]*\blalu\b)[^"]*"[^>]*>(.*?)<\/div>/s', $htmlSekali, $blokTanggalSekali));
        $this->assertMatchesRegularExpression('/Sabtu.*?<b\b[^>]*class="[^"]*\bangka\b[^"]*"[^>]*>\s*12\s*<\/b>.*?Des/s', $blokTanggalSekali[1]);
        $this->assertSame(1, preg_match('/<div\b[^>]*class="[^"]*\bkapan\b[^"]*"[^>]*>(.*?)<\/div>/s', $htmlSekali, $kapanSekali));
        $this->assertMatchesRegularExpression('/<p\b[^>]*class="[^"]*\bw\b[^"]*"[^>]*>\s*09:00\s*<\/p>(?:\s|<!--.*?-->)*<p\b[^>]*class="[^"]*\bp\b[^"]*"[^>]*>\s*Sabtu, 12 Desember 2026\s*<\/p>/s', $kapanSekali[1]);

        $tersembunyi = Kegiatan::factory()->create([
            'judul' => 'Kegiatan Internal',
            'tampil' => false,
        ]);

        $this->get(route('kegiatan.detail', $tersembunyi))->assertNotFound();
        $this->get('/events/'.$rutin->id)->assertNotFound();
    }

    public function test_detail_kegiatan_sudah_berlangsung_hari_ini_dan_peta_tempat(): void
    {
        $sekaliLewat = Kegiatan::factory()->create([
            'judul' => 'Bakti Sosial November',
            'jenis' => JenisKegiatan::Sosial,
            'pemateri' => null,
            'tema' => null,
            'tempat' => 'masjid bukit palma',
            'rutin' => false,
            'mulai' => '2026-11-15',
            'jam' => '08:00',
            'badal' => null,
            'tampil' => true,
        ]);

        $responseLewat = $this->get(route('kegiatan.detail', $sekaliLewat));
        $responseLewat->assertOk()
            ->assertSee('Sudah berlangsung')
            ->assertSee('Ahad, 15 November 2026')
            ->assertSee('08:00')
            ->assertSee('Bagikan')
            ->assertDontSee('Buka di peta')
            ->assertDontSee('5 jadwal berikutnya');

        $htmlLewat = $responseLewat->getContent();
        $this->assertSame(1, preg_match('/<div\b[^>]*class="[^"]*\btumpuk\b[^"]*\blalu\b[^"]*"[^>]*>(.*?)<\/div>/s', $htmlLewat, $blokLewat));
        $this->assertMatchesRegularExpression('/Ahad.*?<b\b[^>]*class="[^"]*\bangka\b[^"]*"[^>]*>\s*15\s*<\/b>.*?Nov/s', $blokLewat[1]);
        $this->assertDoesNotMatchRegularExpression('/\bclass="[^"]*\bpertama\b/', $htmlLewat);

        $rutinLewat = Kegiatan::factory()->rutin([5])->create([
            'judul' => 'Kajian Tafsir Berakhir',
            'jenis' => JenisKegiatan::Kajian,
            'tempat' => '',
            'mulai' => '2026-10-01',
            'sampai' => '2026-11-20',
            'jam' => '05:30',
            'badal' => null,
            'tampil' => true,
        ]);

        $responseRutinLewat = $this->get(route('kegiatan.detail', $rutinLewat));
        $responseRutinLewat->assertOk()
            ->assertSee('Sudah berlangsung')
            ->assertSee('Setiap Jumat pukul 05:30 sampai 20 November 2026')
            ->assertDontSee('Buka di peta')
            ->assertDontSee('<dt>Tempat</dt>', false)
            ->assertDontSee('5 jadwal berikutnya');

        $htmlRutinLewat = $responseRutinLewat->getContent();
        $this->assertSame(1, preg_match('/<div\b[^>]*class="[^"]*\btumpuk\b[^"]*\blalu\b[^"]*"[^>]*>(.*?)<\/div>/s', $htmlRutinLewat, $blokRutinLewat));
        $this->assertMatchesRegularExpression('/Jumat.*?<b\b[^>]*class="[^"]*\bangka\b[^"]*"[^>]*>\s*20\s*<\/b>.*?Nov/s', $blokRutinLewat[1]);
        $this->assertDoesNotMatchRegularExpression('/\bclass="[^"]*\bpertama\b/', $htmlRutinLewat);

        $hariIni = Kegiatan::factory()->create([
            'judul' => 'Kajian Malam Ini',
            'jenis' => JenisKegiatan::Kajian,
            'tempat' => 'Balai RW 05 Kelurahan Lontar',
            'rutin' => false,
            'mulai' => '2026-11-25',
            'jam' => '19:30',
            'badal' => null,
            'tampil' => true,
        ]);

        $responseHariIni = $this->get(route('kegiatan.detail', $hariIni));
        $responseHariIni->assertOk()
            ->assertSee('Hari ini')
            ->assertSee('19:30')
            ->assertSee('Rabu, 25 November 2026')
            ->assertSee('Buka di peta')
            ->assertSee('href="https://www.google.com/maps/search/?api=1&amp;query=Balai%20RW%2005%20Kelurahan%20Lontar%2C%20Surabaya"', false)
            ->assertDontSee('Sudah berlangsung');

        $htmlHariIni = $responseHariIni->getContent();
        $this->assertSame(1, preg_match('/<div\b[^>]*class="[^"]*\btumpuk\b(?![^"]*\blalu\b)[^"]*"[^>]*>(.*?)<\/div>/s', $htmlHariIni, $blokHariIni));
        $this->assertMatchesRegularExpression('/Hari ini.*?<b\b[^>]*class="[^"]*\bangka\b[^"]*"[^>]*>\s*25\s*<\/b>.*?Nov/s', $blokHariIni[1]);
    }

    public function test_halaman_kabar_daftar_paginasi_dan_keadaan_kosong(): void
    {
        $this->get(route('kabar'))
            ->assertOk()
            ->assertSee('<title>Kabar — Masjid Bukit Palma</title>', false)
            ->assertSee('Belum ada kabar. Pengumuman dan berita masjid akan tampil di sini.')
            ->assertSee('Lihat kegiatan');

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
            ->assertSeeInOrder(['Kabar Terbaru Dengan HTML', 'Kabar Nomor 12', 'Kabar Nomor 04'])
            ->assertDontSee('<script>alert(999)</script>', false)
            ->assertDontSee('alert(999)')
            ->assertDontSee('Kabar Nomor 03')
            ->assertDontSee('Kabar Nomor 01')
            ->assertDontSee('Kabar Tersembunyi Terbaru');

        $htmlKabarSatu = $halamanSatu->getContent();
        $this->assertMatchesRegularExpression('/<h1\b(?![^>]*\bscroll-mt-)[^>]*id="kabar-heading"(?![^>]*\bscroll-mt-)[^>]*>\s*Kabar\s*<\/h1>/s', $htmlKabarSatu);
        $halamanSatu->assertDontSee('Sebelumnya');
        $this->assertSame(1, preg_match('/<nav\b[^>]*aria-label="Navigasi halaman kabar"[^>]*>.*?<\/nav>/s', $htmlKabarSatu, $navKabarSatu));
        $this->assertStringNotContainsString('Sebelumnya', $navKabarSatu[0]);
        $this->assertStringNotContainsString('wire:click="previousPage"', $navKabarSatu[0]);
        $this->assertStringNotContainsString('aria-disabled', $navKabarSatu[0]);
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*wire:click="nextPage")(?![^>]*aria-disabled)[^>]*>\s*Berikutnya\s*<svg\b[^>]*>.*?<\/svg>\s*<\/button>/s', $navKabarSatu[0]);

        $halamanDua = $this->get(route('kabar', ['page' => 2]));

        $halamanDua->assertOk()
            ->assertSeeInOrder(['Kabar Nomor 03', 'Kabar Nomor 02', 'Kabar Nomor 01'])
            ->assertDontSee('Kabar Terbaru Dengan HTML')
            ->assertDontSee('Kabar Nomor 04')
            ->assertDontSee('Berikutnya');

        $htmlKabarDua = $halamanDua->getContent();
        $this->assertSame(1, preg_match('/<nav\b[^>]*aria-label="Navigasi halaman kabar"[^>]*>.*?<\/nav>/s', $htmlKabarDua, $navKabarDua));
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*wire:click="previousPage")(?![^>]*aria-disabled)[^>]*>\s*<svg\b[^>]*>.*?<\/svg>\s*Sebelumnya\s*<\/button>/s', $navKabarDua[0]);
        $this->assertStringNotContainsString('Berikutnya', $navKabarDua[0]);
        $this->assertStringNotContainsString('wire:click="nextPage"', $navKabarDua[0]);
        $this->assertStringNotContainsString('aria-disabled', $navKabarDua[0]);

        $halamanKabarLewatBatas = $this->get(route('kabar', ['page' => 99]));
        $halamanKabarLewatBatas->assertOk()
            ->assertSee('Halaman 2 dari 2')
            ->assertSeeInOrder(['Kabar Nomor 03', 'Kabar Nomor 02', 'Kabar Nomor 01'])
            ->assertDontSee('Kabar Terbaru Dengan HTML')
            ->assertDontSee('Kabar Nomor 04')
            ->assertDontSee('Berikutnya');

        $htmlKabarLewatBatas = $halamanKabarLewatBatas->getContent();
        $this->assertSame(1, preg_match('/<nav\b[^>]*aria-label="Navigasi halaman kabar"[^>]*>.*?<\/nav>/s', $htmlKabarLewatBatas, $navKabarLewatBatas));
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*wire:click="previousPage")(?![^>]*aria-disabled)[^>]*>\s*<svg\b[^>]*>.*?<\/svg>\s*Sebelumnya\s*<\/button>/s', $navKabarLewatBatas[0]);
        $this->assertStringNotContainsString('Berikutnya', $navKabarLewatBatas[0]);
        $this->assertStringNotContainsString('wire:click="nextPage"', $navKabarLewatBatas[0]);
        $this->assertStringNotContainsString('aria-disabled', $navKabarLewatBatas[0]);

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
            ->assertSee('Selasa, 24 November 2026')
            ->assertSee('<p>Pengumuman', false)
            ->assertSee('href="https://example.com/resmi"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee($kabar->urlGambar(), false)
            ->assertSee('alt=""', false)
            ->assertDontSee('alt="Laporan Penyaluran Zakat"', false)
            ->assertSee('loading="lazy"', false)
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
        $this->get('/news/'.$kabar->id)->assertNotFound();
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
            ->assertSee('Belum ada album foto. Foto kegiatan masjid akan tampil di sini.');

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
            ->assertSee('galeri-sampul', false)
            ->assertDontSee('alt="Dokumentasi Maulid Nabi"', false)
            ->assertDontSee('alt="Foto Kerja Bakti Warga"', false)
            ->assertDontSee('Kegiatan Tanpa Album')
            ->assertDontSee('Kabar Album Tersembunyi')
            ->assertDontSee('Belum ada album foto. Foto kegiatan masjid akan tampil di sini.');

        $this->assertMatchesRegularExpression(
            '/<a\b(?=[^>]*href="https:\/\/photos\.app\.goo\.gl\/maulid1")[^>]*>(?:\s|<!--.*?-->)*<span\b[^>]*class="galeri-sampul"[^>]*>\s*<img\b(?=[^>]*src="'.preg_quote($kegiatanDenganGambar->urlGambar(), '/').'")(?=[^>]*alt="")[^>]*>\s*<\/span>.*?Dokumentasi Maulid Nabi.*?<\/a>/s',
            $response->getContent(),
        );

        // Tanpa batas 60: 24 per halaman, album ke-61 (Album Kegiatan 10) sampai ke-70 ada di halaman 3.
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

        $halamanSatu = $this->get(route('galeri'));

        $halamanSatu->assertOk()
            ->assertSee('Album Kabar 35')
            ->assertSee('Album Kabar 12')
            ->assertDontSee('Album Kabar 11')
            ->assertDontSee('Album Kegiatan 10');

        $halamanTiga = $this->get(route('galeri', ['page' => 3]));

        $halamanTiga->assertOk()
            ->assertSee('Album Kegiatan 22')
            ->assertSee('Album Kegiatan 11')
            ->assertSee('Album Kegiatan 10')
            ->assertSee('Album Kegiatan 01')
            ->assertDontSee('Album Kabar 35')
            ->assertDontSee('Album Kegiatan 23');
    }
}

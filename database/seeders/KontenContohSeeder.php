<?php

namespace Database\Seeders;

use App\Enums\JenisKegiatan;
use App\Models\AnggotaUnit;
use App\Models\Kabar;
use App\Models\Kegiatan;
use App\Models\KegiatanLibur;
use App\Models\Setting;
use App\Models\Unit;
use App\Support\HtmlBersih;
use App\Support\JadwalKegiatan;
use App\Support\Struktur;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KontenContohSeeder extends Seeder
{
    public function run(): void
    {
        if (
            Kegiatan::query()->exists()
            || Kabar::query()->exists()
            || Unit::query()->exists()
            || Struktur::periode() !== null
        ) {
            $this->command?->warn('Sudah ada kegiatan, kabar, atau struktur organisasi. Seeder contoh konten dilewati tanpa perubahan.');

            return;
        }

        $hariIni = now('Asia/Jakarta')->toImmutable()->startOfDay();

        DB::transaction(function () use ($hariIni): void {
            $this->isiKegiatanContoh($hariIni);
            $this->isiKabarContoh($hariIni);
            $this->isiStrukturContoh();
        });

        $this->command?->info('Data contoh konten dan struktur organisasi berhasil diisi.');
    }

    private function isiKegiatanContoh(CarbonImmutable $hariIni): void
    {
        $hariIniStr = $hariIni->format('Y-m-d');

        Kegiatan::create([
            'judul' => '(Contoh) Kajian Ahad Pagi',
            'jenis' => JenisKegiatan::Kajian,
            'pemateri' => 'Ustadz Contoh 1',
            'tema' => 'Kajian Tafsir Tematik (Contoh)',
            'tempat' => 'Masjid Bukit Palma',
            'keterangan' => 'Contoh kegiatan kajian rutin pekan kedua dan keempat setiap Ahad setelah sholat Subuh.',
            'rutin' => true,
            'mulai' => $hariIniStr,
            'sampai' => null,
            'hari' => [7],
            'pekan' => [2, 4],
            'jam' => null,
            'badal' => 'subuh',
            'gambar' => null,
            'tautan_album' => null,
            'tampil' => true,
        ]);

        $kajianJumat = Kegiatan::create([
            'judul' => '(Contoh) Kajian Rutin Jumat Maghrib',
            'jenis' => JenisKegiatan::Kajian,
            'pemateri' => 'Ustadz Contoh 2',
            'tema' => 'Fiqih Ibadah Sehari-hari (Contoh)',
            'tempat' => 'Masjid Bukit Palma',
            'keterangan' => 'Contoh kegiatan kajian rutin setiap Jumat setelah sholat Maghrib.',
            'rutin' => true,
            'mulai' => $hariIniStr,
            'sampai' => null,
            'hari' => [5],
            'pekan' => null,
            'jam' => null,
            'badal' => 'maghrib',
            'gambar' => null,
            'tautan_album' => null,
            'tampil' => true,
        ]);

        $jadwalLibur = JadwalKegiatan::berikutnya($kajianJumat);
        if ($jadwalLibur !== null) {
            KegiatanLibur::create([
                'kegiatan_id' => $kajianJumat->id,
                'tanggal' => $jadwalLibur->mulai->format('Y-m-d'),
                'alasan' => 'Contoh jadwal libur pekan ini.',
            ]);
        }

        Kegiatan::create([
            'judul' => '(Contoh) Kerja Bakti Lingkungan Masjid',
            'jenis' => JenisKegiatan::Sosial,
            'pemateri' => null,
            'tema' => null,
            'tempat' => 'Masjid Bukit Palma',
            'keterangan' => 'Contoh kegiatan sekali yang akan datang tujuh hari lagi.',
            'rutin' => false,
            'mulai' => $hariIni->addDays(7)->format('Y-m-d'),
            'sampai' => null,
            'hari' => null,
            'pekan' => null,
            'jam' => '08:00',
            'badal' => null,
            'gambar' => null,
            'tautan_album' => null,
            'tampil' => true,
        ]);

        Kegiatan::create([
            'judul' => '(Contoh) Peringatan Hari Besar Islam',
            'jenis' => JenisKegiatan::HariBesar,
            'pemateri' => null,
            'tema' => null,
            'tempat' => 'Masjid Bukit Palma',
            'keterangan' => 'Contoh arsip kegiatan yang waktunya sudah lewat.',
            'rutin' => false,
            'mulai' => $hariIni->subDays(7)->format('Y-m-d'),
            'sampai' => null,
            'hari' => null,
            'pekan' => null,
            'jam' => '19:30',
            'badal' => null,
            'gambar' => null,
            'tautan_album' => null,
            'tampil' => true,
        ]);
    }

    private function isiKabarContoh(CarbonImmutable $hariIni): void
    {
        Kabar::create([
            'judul' => '(Contoh) Pengumuman Jadwal Kegiatan Bulan Ini',
            'isi' => HtmlBersih::dari('<p>Ini adalah contoh kabar pengumuman yang disematkan di beranda selama tujuh hari.</p><p>Pengurus dapat menulis pengumuman, artikel singkat, atau laporan kegiatan melalui panel.</p>'),
            'gambar' => null,
            'tautan_album' => null,
            'sematkan_sampai' => $hariIni->addDays(7)->format('Y-m-d'),
            'tampil' => true,
        ]);

        Kabar::create([
            'judul' => '(Contoh) Ringkasan Program Masjid',
            'isi' => HtmlBersih::dari('<p>Ini adalah contoh kabar biasa tanpa sematan. Tulisan terbaru tampil pada daftar kabar dan beranda.</p>'),
            'gambar' => null,
            'tautan_album' => null,
            'sematkan_sampai' => null,
            'tampil' => true,
        ]);
    }

    private function isiStrukturContoh(): void
    {
        $tingkatan = [
            [
                'nama' => '(Contoh) Dewan Pengurus',
                'anggota' => [
                    ['jabatan' => 'Ketua Umum', 'nama' => 'Nama Contoh 1'],
                    ['jabatan' => 'Sekretaris', 'nama' => 'Nama Contoh 2'],
                ],
            ],
            [
                'nama' => '(Contoh) Departemen Dakwah',
                'anggota' => [
                    ['jabatan' => 'Koordinator', 'nama' => 'Nama Contoh 3'],
                ],
            ],
            [
                'nama' => '(Contoh) Biro Kajian',
                'anggota' => [
                    ['jabatan' => 'PJ Kajian', 'nama' => 'Nama Contoh 4'],
                ],
            ],
        ];

        $indukId = null;

        foreach ($tingkatan as $urutanUnit => $dataUnit) {
            $unit = Unit::create([
                'parent_id' => $indukId,
                'nama' => $dataUnit['nama'],
                'urutan' => $urutanUnit + 1,
            ]);

            foreach ($dataUnit['anggota'] as $urutanAnggota => $anggota) {
                AnggotaUnit::create([
                    'unit_id' => $unit->id,
                    'jabatan' => $anggota['jabatan'],
                    'nama' => $anggota['nama'],
                    'urutan' => $urutanAnggota + 1,
                ]);
            }

            $indukId = $unit->id;
        }

        Setting::put('struktur.periode', 'Contoh');
    }
}

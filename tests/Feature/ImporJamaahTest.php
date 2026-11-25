<?php

namespace Tests\Feature;

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Enums\Wilayah;
use App\Exceptions\KontenException;
use App\Models\Jamaah;
use App\Models\User;
use App\Support\BarisImpor;
use App\Support\ImporJamaah;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImporJamaahTest extends TestCase
{
    use RefreshDatabase;

    public function test_baca_csv_utf8_bom_dan_tiga_pemisah_tanpa_menulis_database(): void
    {
        $csvTitikKoma = "\xEF\xBB\xBFnama;alamat;wa;jenis kelamin\r\n"
            ."Ahmad Contoh;Bukit Palma Blok C5/55;081200000001;Laki-laki\r\n"
            ."Siti Contoh;Jl. Raya Menganti No. 12;081200000002;Perempuan\r\n";

        $hasilTitikKoma = ImporJamaah::baca($csvTitikKoma);

        $this->assertCount(2, $hasilTitikKoma);
        $this->assertContainsOnlyInstancesOf(BarisImpor::class, $hasilTitikKoma);

        $this->assertSame(2, $hasilTitikKoma[0]->nomor);
        $this->assertSame('Ahmad Contoh', $hasilTitikKoma[0]->nama);
        $this->assertSame('Bukit Palma Blok C5/55', $hasilTitikKoma[0]->alamat);
        $this->assertSame('6281200000001', $hasilTitikKoma[0]->noWa);
        $this->assertSame(JenisKelamin::LakiLaki, $hasilTitikKoma[0]->jenisKelamin);
        $this->assertSame('siap', $hasilTitikKoma[0]->status);
        $this->assertSame([], $hasilTitikKoma[0]->alasan);

        $this->assertSame(3, $hasilTitikKoma[1]->nomor);
        $this->assertSame('Siti Contoh', $hasilTitikKoma[1]->nama);
        $this->assertSame('Jl. Raya Menganti No. 12', $hasilTitikKoma[1]->alamat);
        $this->assertSame('6281200000002', $hasilTitikKoma[1]->noWa);
        $this->assertSame(JenisKelamin::Perempuan, $hasilTitikKoma[1]->jenisKelamin);
        $this->assertSame('siap', $hasilTitikKoma[1]->status);

        $csvKoma = "nama,alamat,wa,jenis kelamin\n"
            ."Budi Santoso,\"Bukit Palma, Blok A1/2\",081300000003,pria\n";

        $hasilKoma = ImporJamaah::baca($csvKoma);
        $this->assertCount(1, $hasilKoma);
        $this->assertSame('Bukit Palma, Blok A1/2', $hasilKoma[0]->alamat);
        $this->assertSame('6281300000003', $hasilKoma[0]->noWa);
        $this->assertSame(JenisKelamin::LakiLaki, $hasilKoma[0]->jenisKelamin);
        $this->assertSame('siap', $hasilKoma[0]->status);

        $csvTab = "nama\talamat\twa\tjk\n"
            ."Dewi Lestari\tBukit Palma Blok B2/3\t081500000004\twanita\n";

        $hasilTab = ImporJamaah::baca($csvTab);
        $this->assertCount(1, $hasilTab);
        $this->assertSame('Dewi Lestari', $hasilTab[0]->nama);
        $this->assertSame('6281500000004', $hasilTab[0]->noWa);
        $this->assertSame(JenisKelamin::Perempuan, $hasilTab[0]->jenisKelamin);
        $this->assertSame('siap', $hasilTab[0]->status);

        $this->assertSame(0, Jamaah::query()->count());
    }

    public function test_baca_csv_windows_1252_dikonversi_ke_utf8(): void
    {
        $csvWin1252 = "nama;alamat\r\n"
            ."Caf\xE9 R\xE9za;Jl. Palma \x96 Blok \x93C5\x94\r\n";

        $hasil = ImporJamaah::baca($csvWin1252);

        $this->assertCount(1, $hasil);
        $this->assertSame('Café Réza', $hasil[0]->nama);
        $this->assertSame('Jl. Palma – Blok “C5”', $hasil[0]->alamat);
        $this->assertSame('siap', $hasil[0]->status);
    }

    public function test_baca_kutip_ganda_baris_baru_di_dalam_kutip_dan_lewati_baris_kosong(): void
    {
        $csv = "nama;alamat;wa;jenis kelamin\r\n"
            ."\"Ahmad \"\"Abu\"\"\";\"Bukit Palma\r\nBlok C5/55\";081200000010;lk\r\n"
            ."\r\n"
            ."   ;   ;   ;   \r\n"
            ."Hasan;Bukit Palma Blok D1/9;;\r\n";

        $hasil = ImporJamaah::baca($csv);

        $this->assertCount(2, $hasil);
        $this->assertSame(2, $hasil[0]->nomor);
        $this->assertSame('Ahmad "Abu"', $hasil[0]->nama);
        $this->assertSame("Bukit Palma\nBlok C5/55", $hasil[0]->alamat);
        $this->assertSame('6281200000010', $hasil[0]->noWa);
        $this->assertSame(JenisKelamin::LakiLaki, $hasil[0]->jenisKelamin);
        $this->assertSame('siap', $hasil[0]->status);

        $this->assertSame(6, $hasil[1]->nomor);
        $this->assertSame('Hasan', $hasil[1]->nama);
        $this->assertNull($hasil[1]->noWa);
        $this->assertNull($hasil[1]->jenisKelamin);
        $this->assertSame('siap', $hasil[1]->status);
    }

    public function test_baca_variasi_header_urutan_bebas_dan_kolom_asing_diabaikan(): void
    {
        $daftarHeader = [
            "  JK ; Nomor_WhatsApp ; RT_RW ; ALAMAT ; Nama \nL;081200000021;01/02;Blok A1/1;Warga Satu",
            "whatsapp;alamat;nama;jenis   kelamin\n081200000022;Blok A1/2;Warga Dua;pr",
            "Nomor  WA;NAMA;catatan;Alamat\n081200000023;Warga Tiga;info lain;Blok A1/3",
            "no_wa;alamat;nama\n081200000024;Blok A1/4;Warga Empat",
            "nama;alamat\nWarga Lima;Blok A1/5",
        ];

        foreach ($daftarHeader as $indeks => $csv) {
            $hasil = ImporJamaah::baca($csv);
            $this->assertCount(1, $hasil, "Header kasus #{$indeks} harus terbaca.");
            $this->assertSame('siap', $hasil[0]->status);
        }

        $wargaSatu = ImporJamaah::baca($daftarHeader[0])[0];
        $this->assertSame('Warga Satu', $wargaSatu->nama);
        $this->assertSame('Blok A1/1', $wargaSatu->alamat);
        $this->assertSame('6281200000021', $wargaSatu->noWa);
        $this->assertSame(JenisKelamin::LakiLaki, $wargaSatu->jenisKelamin);

        $wargaLima = ImporJamaah::baca($daftarHeader[4])[0];
        $this->assertSame('Warga Lima', $wargaLima->nama);
        $this->assertNull($wargaLima->noWa);
        $this->assertNull($wargaLima->jenisKelamin);
    }

    public function test_baca_menolak_header_kurang_kosong_dan_melebihi_2000_baris(): void
    {
        foreach (["nama;wa\nAhmad;081200000031", "alamat;wa\nBlok A1/1;081200000032", "kolom_a;kolom_b\n1;2"] as $csvTanpaHeader) {
            try {
                ImporJamaah::baca($csvTanpaHeader);
                $this->fail('CSV tanpa kolom nama dan alamat harus ditolak.');
            } catch (KontenException $e) {
                $this->assertSame('Kolom "nama" dan "alamat" harus ada di baris pertama.', $e->getMessage());
            }
        }

        foreach (['', "\xEF\xBB\xBF\r\n", "nama;alamat\r\n\r\n"] as $csvKosong) {
            try {
                ImporJamaah::baca($csvKosong);
                $this->fail('CSV tanpa data harus ditolak.');
            } catch (KontenException $e) {
                $this->assertSame('Berkas tidak berisi data.', $e->getMessage());
            }
        }

        $baris2000 = ['nama;alamat'];
        for ($i = 1; $i <= 2000; $i++) {
            $baris2000[] = "Jamaah {$i};Blok A1/{$i}";
        }
        $hasil2000 = ImporJamaah::baca(implode("\n", $baris2000));
        $this->assertCount(2000, $hasil2000);

        $baris2001 = $baris2000;
        $baris2001[] = 'Jamaah 2001;Blok A1/2001';
        try {
            ImporJamaah::baca(implode("\n", $baris2001));
            $this->fail('CSV lebih dari 2000 baris harus ditolak.');
        } catch (KontenException $e) {
            $this->assertSame('Paling banyak 2000 baris sekali impor.', $e->getMessage());
        }
    }

    public function test_baca_wa_hilang_nol_depan_diterima_dan_notasi_ilmiah_ditolak(): void
    {
        $csv = "nama;alamat;wa\n"
            ."Hilang Nol;Blok C1/1;81200000041\n"
            ."Luar Negeri;Blok C1/2;+65 8123 4567\n"
            ."Notasi Ilmiah Titik;Blok C1/3;6.28E+11\n"
            ."Notasi Ilmiah Koma;Blok C1/4;\"6,28E+11\"\n"
            ."Terlalu Pendek;Blok C1/5;12345\n";

        $hasil = ImporJamaah::baca($csv);

        $this->assertCount(5, $hasil);
        $this->assertSame('siap', $hasil[0]->status);
        $this->assertSame('6281200000041', $hasil[0]->noWa);

        $this->assertSame('siap', $hasil[1]->status);
        $this->assertSame('+6581234567', $hasil[1]->noWa);

        $pesanWaSalah = 'Nomor WhatsApp tidak valid. Tulis nomor HP, mis. 0812xxxxxxxx, atau nomor luar negeri diawali +, mis. +65xxxxxxxx.';
        foreach ([2, 3, 4] as $indeks) {
            $this->assertSame('salah', $hasil[$indeks]->status);
            $this->assertNull($hasil[$indeks]->noWa);
            $this->assertContains($pesanWaSalah, $hasil[$indeks]->alasan);
        }
    }

    public function test_baca_validasi_nama_alamat_dan_semua_variasi_jenis_kelamin(): void
    {
        $csv = "nama;alamat;jenis kelamin\n"
            ."Nama L1;Blok B1/1;l\n"
            ."Nama L2;Blok B1/2;LK\n"
            ."Nama L3;Blok B1/3;laki-laki\n"
            ."Nama L4;Blok B1/4;Laki Laki\n"
            ."Nama L5;Blok B1/5;Pria\n"
            ."Nama P1;Blok B1/6;p\n"
            ."Nama P2;Blok B1/7;PR\n"
            ."Nama P3;Blok B1/8;perempuan\n"
            ."Nama P4;Blok B1/9;Wanita\n"
            ."Nama Kosong JK;Blok B1/10;\n"
            .";Blok B1/11;l\n"
            ."Tanpa Alamat;;p\n"
            .str_repeat('a', 101).";Blok B1/13;l\n"
            .'Alamat Panjang;'.str_repeat('b', 256).";p\n"
            ."JK Asing;Blok B1/15;robot\n"
            .str_repeat('c', 100).';'.str_repeat('d', 255).";l\n";

        $hasil = ImporJamaah::baca($csv);

        $this->assertCount(16, $hasil);

        for ($i = 0; $i <= 4; $i++) {
            $this->assertSame('siap', $hasil[$i]->status);
            $this->assertSame(JenisKelamin::LakiLaki, $hasil[$i]->jenisKelamin);
        }
        for ($i = 5; $i <= 8; $i++) {
            $this->assertSame('siap', $hasil[$i]->status);
            $this->assertSame(JenisKelamin::Perempuan, $hasil[$i]->jenisKelamin);
        }

        $this->assertSame('siap', $hasil[9]->status);
        $this->assertNull($hasil[9]->jenisKelamin);

        foreach ([10, 11, 12, 13, 14] as $indeksSalah) {
            $this->assertSame('salah', $hasil[$indeksSalah]->status);
            $this->assertNotEmpty($hasil[$indeksSalah]->alasan);
        }
        $this->assertNull($hasil[14]->jenisKelamin);

        $this->assertSame('siap', $hasil[15]->status);
    }

    public function test_baca_mungkin_sama_database_dan_baris_dobel_dengan_query_tetap(): void
    {
        Jamaah::factory()->create([
            'nama' => 'Ahmad Fauzi',
            'no_wa' => '6281200000051',
            'alamat' => 'Bukit Palma Blok C5/1',
        ]);

        $csvLimaBaris = "nama;alamat;wa\n"
            ."  ahmad fauzi  ;Bukit Palma Blok C5/2;081300000052\n"
            ."Nama Berbeda;Bukit Palma Blok C5/3;81200000051\n"
            ."Siti Rahma;Bukit Palma Blok C5/4;081500000053\n"
            ."SITI RAHMA;Bukit Palma Blok C5/5;081600000054\n"
            ."Dewi Sartika;Bukit Palma Blok C5/6;081500000053\n"
            ."Tanpa WA Satu;Bukit Palma Blok C5/7;\n"
            ."Tanpa WA Dua;Bukit Palma Blok C5/8;\n"
            ."Ahmad Fauzi;;081700000055\n";

        DB::flushQueryLog();
        DB::enableQueryLog();
        $hasil = ImporJamaah::baca($csvLimaBaris);
        $queryTujuhBaris = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertCount(8, $hasil);

        $this->assertSame('mungkin_sama', $hasil[0]->status);
        $this->assertContains('Nama sama dengan data yang sudah ada', $hasil[0]->alasan);

        $this->assertSame('mungkin_sama', $hasil[1]->status);
        $this->assertContains('Nomor sama dengan data yang sudah ada', $hasil[1]->alasan);

        $this->assertSame('siap', $hasil[2]->status);

        $this->assertSame('mungkin_sama', $hasil[3]->status);
        $this->assertContains('Nama sama dengan baris 4', $hasil[3]->alasan);

        $this->assertSame('mungkin_sama', $hasil[4]->status);
        $this->assertContains('Nomor sama dengan baris 4', $hasil[4]->alasan);

        $this->assertSame('siap', $hasil[5]->status);
        $this->assertSame('siap', $hasil[6]->status);
        $this->assertSame('salah', $hasil[7]->status);

        $barisBanyak = ['nama;alamat;wa'];
        for ($i = 1; $i <= 40; $i++) {
            $barisBanyak[] = "Jamaah Unik {$i};Blok E/{$i};08190000".str_pad((string) $i, 4, '0', STR_PAD_LEFT);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        ImporJamaah::baca(implode("\n", $barisBanyak));
        $queryEmpatPuluhBaris = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(2, $queryTujuhBaris);
        $this->assertSame($queryTujuhBaris, $queryEmpatPuluhBaris);
    }

    public function test_simpan_hanya_data_jamaah_melewati_baris_salah_dan_tidak_dipilih(): void
    {
        $csv = "nama;alamat;wa;jenis kelamin\n"
            ."Impor Satu;Bukit Palma Blok C5/55;081200000061;Laki-laki\n"
            ."Impor Dua;Jl. Raya Menganti No. 9;;Perempuan\n"
            ."Tidak Dipilih;Bukit Palma Blok A1/1;081200000062;L\n"
            ."Baris Salah;Bukit Palma Blok A1/2;6.28E+11;L\n";

        foreach ([
            Role::Pimpinan,
            Role::Sekretariat,
            Role::Bendahara,
            Role::StafKeuangan,
            Role::PanitiaZakat,
            Role::Publikasi,
            Role::Inventaris,
            Role::Admin,
        ] as $peran) {
            $userLain = User::factory()->tanpaDataDiri()->withRoles($peran)->create();
            try {
                ImporJamaah::simpan($csv, [2, 3], $userLain);
                $this->fail("Peran {$peran->value} tidak boleh mengimpor Jamaah.");
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $jamaahBiasa = User::factory()->tanpaDataDiri()->create();
        try {
            ImporJamaah::simpan($csv, [2], $jamaahBiasa);
            $this->fail('Jamaah biasa tidak boleh mengimpor Jamaah.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame(0, Jamaah::query()->count());

        $petugas = User::factory()->tanpaDataDiri()->withRoles(Role::DataJamaah)->create();
        Jamaah::factory()->create([
            'nama' => 'Impor Dua',
            'no_wa' => null,
            'alamat' => 'Alamat Lama',
        ]);

        // Baris 2 siap, baris 3 mungkin_sama (dipilih), baris 4 siap (tidak dipilih), baris 5 salah (dipalsukan dipilih).
        $jumlah = ImporJamaah::simpan($csv, [2, 3, 5], $petugas);

        $this->assertSame(2, $jumlah);
        $this->assertSame(3, Jamaah::query()->count());

        $satu = Jamaah::query()->where('nama', 'Impor Satu')->firstOrFail();
        $this->assertNull($satu->user_id);
        $this->assertSame('6281200000061', $satu->no_wa);
        $this->assertSame(JenisKelamin::LakiLaki, $satu->jenis_kelamin);
        $this->assertSame(Wilayah::DalamPerum, $satu->wilayah);
        $this->assertFalse($satu->wilayah_manual);

        $duaBaru = Jamaah::query()
            ->where('nama', 'Impor Dua')
            ->where('alamat', 'Jl. Raya Menganti No. 9')
            ->firstOrFail();
        $this->assertSame(Wilayah::LuarPerum, $duaBaru->wilayah);
        $this->assertSame(JenisKelamin::Perempuan, $duaBaru->jenis_kelamin);

        $this->assertDatabaseMissing('jamaah', ['nama' => 'Tidak Dipilih']);
        $this->assertDatabaseMissing('jamaah', ['nama' => 'Baris Salah']);
    }

    public function test_contoh_ber_bom_pemisah_titik_koma_dan_valid_dibaca(): void
    {
        $contoh = ImporJamaah::contoh();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $contoh);

        $tanpaBom = substr($contoh, 3);
        $baris = preg_split("/\r\n|\n|\r/", trim($tanpaBom));
        $this->assertIsArray($baris);
        $this->assertCount(3, $baris);
        $this->assertSame('nama;alamat;wa;jenis kelamin', $baris[0]);

        $terbaca = ImporJamaah::baca($contoh);
        $this->assertCount(2, $terbaca);
        $this->assertSame('siap', $terbaca[0]->status);
        $this->assertSame('siap', $terbaca[1]->status);
    }

    public function test_baca_baris_salah_tidak_dipakai_sebagai_pembanding_duplikat(): void
    {
        $csv = "nama;alamat;wa\n"
            ."Siti Aminah;;081200000077\n"
            ."Siti Aminah;Bukit Palma Blok C1/1;081200000077\n"
            ."Siti Aminah;Bukit Palma Blok C1/2;081200000077\n";

        $hasil = ImporJamaah::baca($csv);

        $this->assertCount(3, $hasil);
        $this->assertSame(BarisImpor::STATUS_SALAH, $hasil[0]->status);
        $this->assertSame(BarisImpor::STATUS_SIAP, $hasil[1]->status);
        $this->assertSame([], $hasil[1]->alasan);
        $this->assertSame(BarisImpor::STATUS_MUNGKIN_SAMA, $hasil[2]->status);
        $this->assertContains('Nama sama dengan baris 3', $hasil[2]->alasan);
        $this->assertContains('Nomor sama dengan baris 3', $hasil[2]->alasan);
        $this->assertNotContains('Nama sama dengan baris 2', $hasil[2]->alasan);
        $this->assertNotContains('Nomor sama dengan baris 2', $hasil[2]->alasan);
    }

    public function test_baca_berkas_satu_mb_berisi_baris_kosong_tidak_menghabiskan_memori(): void
    {
        $barisKosong = str_repeat(";;;\n", 250_000);
        $csv = $barisKosong."nama;alamat\nBudi Santoso;Bukit Palma Blok A1/1\n";

        gc_collect_cycles();
        $memoriAwal = memory_get_usage();
        memory_reset_peak_usage();

        $hasil = ImporJamaah::baca($csv);

        $puncakTambahan = memory_get_peak_usage() - $memoriAwal;

        $this->assertCount(1, $hasil);
        $this->assertSame(250_002, $hasil[0]->nomor);
        $this->assertSame('Budi Santoso', $hasil[0]->nama);
        $this->assertLessThan(16 * 1024 * 1024, $puncakTambahan);

        gc_collect_cycles();
        $memoriAwalKosong = memory_get_usage();
        memory_reset_peak_usage();

        try {
            ImporJamaah::baca($barisKosong);
            $this->fail('Berkas 1 MB berisi baris kosong saja harus ditolak.');
        } catch (KontenException $e) {
            $this->assertSame('Berkas tidak berisi data.', $e->getMessage());
        }

        $puncakTambahanKosong = memory_get_peak_usage() - $memoriAwalKosong;
        $this->assertLessThan(16 * 1024 * 1024, $puncakTambahanKosong);
    }
}

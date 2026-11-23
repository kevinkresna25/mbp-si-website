<?php

namespace Tests\Feature;

use App\Enums\Arah;
use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\JenisTransaksi;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\Transaksi;
use App\Models\TutupBuku;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeuanganSkemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_dana_bawaan_ada(): void
    {
        $expected = [
            'operasional' => ['nama' => 'Operasional', 'zakat' => false],
            'pembangunan' => ['nama' => 'Pembangunan', 'zakat' => false],
            'zakat_fitrah' => ['nama' => 'Zakat Fitrah', 'zakat' => true],
            'zakat_mal' => ['nama' => 'Zakat Mal', 'zakat' => true],
        ];

        $this->assertSame(4, Dana::query()->count());

        foreach ($expected as $kode => $detail) {
            $dana = Dana::query()->where('kode', $kode)->firstOrFail();

            $this->assertSame($detail['nama'], $dana->nama);
            $this->assertTrue($dana->aktif);
            $this->assertTrue($dana->isBawaan());
            $this->assertSame($detail['zakat'], $dana->isZakat());
        }

        $danaTambahan = Dana::create(['nama' => 'Sosial']);
        $this->assertTrue($danaTambahan->aktif);
        $this->assertFalse($danaTambahan->isBawaan());
        $this->assertFalse($danaTambahan->isZakat());
    }

    public function test_kas_tunai_ada(): void
    {
        $this->assertSame(1, Rekening::query()->count());

        $kasTunai = Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();

        $this->assertSame(JenisRekening::Tunai, $kasTunai->jenis);
        $this->assertNull($kasTunai->nomor);
        $this->assertTrue($kasTunai->aktif);
    }

    public function test_kategori_awal_ada(): void
    {
        $expectedPemasukan = [
            'Infaq Kotak Jumat',
            'Infaq Kotak Harian',
            'Infaq Transfer',
            'Zakat Fitrah',
            'Zakat Mal',
            'Pemasukan Lain-lain',
        ];

        $expectedPengeluaran = [
            'Listrik dan Air',
            'Honor Imam dan Khatib',
            'Honor Marbot',
            'Kebersihan dan Perawatan',
            'Kegiatan Dakwah',
            'Konsumsi',
            'ATK dan Administrasi',
            'Penyaluran Zakat',
            'Pembangunan dan Renovasi',
            'Pengeluaran Lain-lain',
        ];

        $pemasukan = Kategori::query()
            ->where('jenis', JenisKategori::Pemasukan)
            ->orderBy('id')
            ->get();

        $pengeluaran = Kategori::query()
            ->where('jenis', JenisKategori::Pengeluaran)
            ->orderBy('id')
            ->get();

        $this->assertCount(6, $pemasukan);
        $this->assertSame($expectedPemasukan, $pemasukan->pluck('nama')->all());
        $this->assertTrue($pemasukan->every(fn (Kategori $k): bool => $k->aktif === true));

        $this->assertCount(10, $pengeluaran);
        $this->assertSame($expectedPengeluaran, $pengeluaran->pluck('nama')->all());
        $this->assertTrue($pengeluaran->every(fn (Kategori $k): bool => $k->aktif === true));
    }

    public function test_transaksi_berlaku_scope(): void
    {
        $user = User::factory()->create();
        $dana = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $rekening = Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
        $kategori = Kategori::query()->where('nama', 'Infaq Kotak Jumat')->firstOrFail();

        $berlaku = Transaksi::create([
            'tanggal' => '2026-11-24',
            'jenis' => JenisTransaksi::Biasa,
            'arah' => Arah::Masuk,
            'dana_id' => $dana->id,
            'rekening_id' => $rekening->id,
            'kategori_id' => $kategori->id,
            'nominal' => 150000,
            'keterangan' => 'Infaq Jumat',
            'dibuat_oleh' => $user->id,
        ]);

        $dibatalkan = Transaksi::create([
            'tanggal' => '2026-11-24',
            'jenis' => JenisTransaksi::Biasa,
            'arah' => Arah::Masuk,
            'dana_id' => $dana->id,
            'rekening_id' => $rekening->id,
            'kategori_id' => $kategori->id,
            'nominal' => 50000,
            'dibuat_oleh' => $user->id,
            'dibatalkan_at' => now(),
            'dibatalkan_oleh' => $user->id,
            'alasan_batal' => 'Salah catat',
        ]);

        $this->assertSame(1, Transaksi::berlaku()->count());
        $this->assertSame($berlaku->id, Transaksi::berlaku()->firstOrFail()->id);
        $this->assertFalse($berlaku->isDibatalkan());
        $this->assertTrue($dibatalkan->isDibatalkan());

        $this->assertInstanceOf(CarbonImmutable::class, $berlaku->tanggal);
        $this->assertSame('2026-11-24', $berlaku->tanggal->format('Y-m-d'));
        $this->assertSame(JenisTransaksi::Biasa, $berlaku->jenis);
        $this->assertSame(Arah::Masuk, $berlaku->arah);
        $this->assertTrue($berlaku->dana->is($dana));
        $this->assertTrue($berlaku->rekening->is($rekening));
        $this->assertTrue($berlaku->kategori->is($kategori));
        $this->assertTrue($berlaku->pembuat->is($user));
        $this->assertTrue($dibatalkan->pembatal->is($user));
    }

    public function test_is_dipakai(): void
    {
        $user = User::factory()->create();
        $dana = Dana::create(['nama' => 'Sosial']);
        $rekening = Rekening::create([
            'nama' => 'BSI Operasional',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001234567',
        ]);
        $kategori = Kategori::create([
            'nama' => 'Donasi Khusus',
            'jenis' => JenisKategori::Pemasukan,
        ]);

        $this->assertFalse($dana->isDipakai());
        $this->assertFalse($rekening->isDipakai());
        $this->assertFalse($kategori->isDipakai());

        Transaksi::create([
            'tanggal' => '2026-11-24',
            'jenis' => JenisTransaksi::Biasa,
            'arah' => Arah::Masuk,
            'dana_id' => $dana->id,
            'rekening_id' => $rekening->id,
            'kategori_id' => $kategori->id,
            'nominal' => 250000,
            'dibuat_oleh' => $user->id,
            'dibatalkan_at' => now(),
            'dibatalkan_oleh' => $user->id,
            'alasan_batal' => 'Batal uji',
        ]);

        $this->assertTrue($dana->isDipakai());
        $this->assertTrue($rekening->isDipakai());
        $this->assertTrue($kategori->isDipakai());
    }

    public function test_enum_labels_dan_tutup_buku(): void
    {
        $this->assertSame('Tunai', JenisRekening::Tunai->label());
        $this->assertSame('Bank', JenisRekening::Bank->label());
        $this->assertSame('Pemasukan', JenisKategori::Pemasukan->label());
        $this->assertSame('Pengeluaran', JenisKategori::Pengeluaran->label());
        $this->assertSame('Masuk', Arah::Masuk->label());
        $this->assertSame('Keluar', Arah::Keluar->label());
        $this->assertSame('Transaksi', JenisTransaksi::Biasa->label());
        $this->assertSame('Saldo Awal', JenisTransaksi::SaldoAwal->label());
        $this->assertSame('Transfer', JenisTransaksi::Transfer->label());
        $this->assertSame('Pindah Dana', JenisTransaksi::PindahDana->label());
        $this->assertSame('Penyesuaian', JenisTransaksi::Penyesuaian->label());

        $user = User::factory()->create();
        $dana = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $rekening = Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();

        $tutupBuku = TutupBuku::create([
            'tahun' => 2026,
            'bulan' => 10,
            'ditutup_oleh' => $user->id,
        ]);

        $this->assertSame(2026, $tutupBuku->tahun);
        $this->assertSame(10, $tutupBuku->bulan);

        $asal = Transaksi::create([
            'tanggal' => '2026-11-24',
            'jenis' => JenisTransaksi::Transfer,
            'arah' => Arah::Keluar,
            'dana_id' => $dana->id,
            'rekening_id' => $rekening->id,
            'nominal' => 100000,
            'dibuat_oleh' => $user->id,
        ]);

        $tujuan = Transaksi::create([
            'tanggal' => '2026-11-24',
            'jenis' => JenisTransaksi::Transfer,
            'arah' => Arah::Masuk,
            'dana_id' => $dana->id,
            'rekening_id' => $rekening->id,
            'nominal' => 100000,
            'pasangan_id' => $asal->id,
            'rujukan_id' => $asal->id,
            'dibuat_oleh' => $user->id,
        ]);

        $this->assertTrue($tujuan->pasangan->is($asal));
        $this->assertTrue($tujuan->rujukan->is($asal));
    }
}

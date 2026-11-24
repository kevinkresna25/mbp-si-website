<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisKelamin;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Enums\StatusKonfirmasi;
use App\Enums\Wilayah;
use App\Models\Dana;
use App\Models\Jamaah;
use App\Models\Kampanye;
use App\Models\KanalDonasi;
use App\Models\Kategori;
use App\Models\KonfirmasiDonasi;
use App\Models\Rekening;
use App\Models\User;
use App\Support\Keuangan;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonasiSkemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-24 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_user_factory_membuat_jamaah(): void
    {
        $user = User::factory()->create([
            'name' => 'Ahmad Fauzi',
            'email' => 'Ahmad.Fauzi@Gmail.com',
        ]);

        $jamaah = $user->jamaah;

        $this->assertInstanceOf(Jamaah::class, $jamaah);
        $this->assertSame($user->id, $jamaah->user_id);
        $this->assertSame('Ahmad Fauzi', $jamaah->nama);
        $this->assertSame('ahmad.fauzi@gmail.com', $jamaah->email);
        $this->assertTrue($jamaah->user->is($user));
        $this->assertSame(1, Jamaah::query()->count());
    }

    public function test_state_tanpa_data_diri(): void
    {
        $jamaah = User::factory()->tanpaDataDiri()->create();
        $pengurusA = User::factory()->tanpaDataDiri()->withRoles(Role::Bendahara)->create();
        $pengurusB = User::factory()->withRoles(Role::Bendahara)->tanpaDataDiri()->create();

        $this->assertNull($jamaah->jamaah);
        $this->assertNull($pengurusA->jamaah);
        $this->assertNull($pengurusB->jamaah);
        $this->assertTrue($pengurusA->hasRole(Role::Bendahara));
        $this->assertTrue($pengurusB->hasRole(Role::Bendahara));
        $this->assertSame(0, Jamaah::query()->count());
    }

    public function test_kampanye_terkumpul_hanya_pemasukan_biasa_sejak_mulai(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();
        $bsi = Rekening::create([
            'nama' => 'BSI Masjid',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001234567',
        ]);
        $infaqTransfer = $this->kategoriPemasukan('Infaq Transfer');
        $renovasi = $this->kategoriPengeluaran('Pembangunan dan Renovasi');

        $kampanye = Kampanye::create([
            'judul' => 'Atap dan Menara',
            'dana_id' => $pembangunan->id,
            'target' => 450_000_000,
            'terkumpul_awal' => 120_000_000,
            'mulai' => '2026-11-10',
            'selesai' => null,
        ]);

        $keuangan = app(Keuangan::class);

        // Pemasukan Pembangunan sebelum mulai: tidak dihitung.
        $keuangan->catat([
            'tanggal' => '2026-11-05',
            'kategori_id' => $infaqTransfer->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $bsi->id,
            'nominal' => 5_000_000,
        ], $bendahara);

        // Pemasukan Pembangunan tepat pada dan sesudah mulai: dihitung.
        $keuangan->catat([
            'tanggal' => '2026-11-10',
            'kategori_id' => $infaqTransfer->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $bsi->id,
            'nominal' => 10_000_000,
        ], $bendahara);
        $keuangan->catat([
            'tanggal' => '2026-11-15',
            'kategori_id' => $infaqTransfer->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $bsi->id,
            'nominal' => 15_000_000,
        ], $bendahara);

        // Pengeluaran Pembangunan sesudah mulai: tidak mengurangi terkumpul.
        $keuangan->catat([
            'tanggal' => '2026-11-16',
            'kategori_id' => $renovasi->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $bsi->id,
            'nominal' => 3_000_000,
        ], $bendahara);

        // Saldo Awal ke Pembangunan: tidak dihitung.
        $keuangan->saldoAwal($pembangunan->id, $kasTunai->id, 50_000_000, '2026-11-11', $bendahara);

        // Transfer Pembangunan antar-rekening: tidak dihitung.
        $keuangan->transfer($pembangunan->id, $kasTunai->id, $bsi->id, 20_000_000, '2026-11-12', 'Setor bank', $bendahara);

        // Pemasukan Operasional: tidak dihitung (sekaligus memberi saldo untuk Pindah Dana).
        $keuangan->catat([
            'tanggal' => '2026-11-12',
            'kategori_id' => $infaqTransfer->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 40_000_000,
        ], $bendahara);

        // Pindah Dana masuk ke Pembangunan: tidak dihitung.
        $keuangan->pindahDana($operasional->id, $pembangunan->id, $kasTunai->id, 30_000_000, '2026-11-13', 'Talangan', $bendahara);

        // Pemasukan Pembangunan yang dibatalkan: tidak dihitung.
        $dibatalkan = $keuangan->catat([
            'tanggal' => '2026-11-14',
            'kategori_id' => $infaqTransfer->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $bsi->id,
            'nominal' => 7_000_000,
        ], $bendahara);
        $keuangan->batalkan($dibatalkan, 'Salah input', $bendahara);

        $this->assertSame(145_000_000, $kampanye->terkumpul());
    }

    public function test_kampanye_selesai_tidak_menghitung_sesudahnya(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();
        $infaqTransfer = $this->kategoriPemasukan('Infaq Transfer');

        $kampanye = Kampanye::create([
            'judul' => 'Renovasi Wudhu',
            'dana_id' => $pembangunan->id,
            'target' => 10_000_000,
            'terkumpul_awal' => 1_000_000,
            'mulai' => '2026-11-01',
            'selesai' => '2026-11-15',
        ]);

        $keuangan = app(Keuangan::class);
        $keuangan->catat([
            'tanggal' => '2026-11-15',
            'kategori_id' => $infaqTransfer->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 2_000_000,
        ], $bendahara);
        $keuangan->catat([
            'tanggal' => '2026-11-16',
            'kategori_id' => $infaqTransfer->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 3_000_000,
        ], $bendahara);

        $this->assertSame(3_000_000, $kampanye->terkumpul());
    }

    public function test_kampanye_persen_dibatasi_100(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $pembangunan = $this->dana('pembangunan');
        $kasTunai = $this->kasTunai();
        $infaqTransfer = $this->kategoriPemasukan('Infaq Transfer');

        $kampanye = Kampanye::create([
            'judul' => 'Atap dan Menara',
            'dana_id' => $pembangunan->id,
            'target' => 450_000_000,
            'terkumpul_awal' => 120_000_000,
            'mulai' => '2026-11-01',
            'selesai' => null,
        ]);

        app(Keuangan::class)->catat([
            'tanggal' => '2026-11-10',
            'kategori_id' => $infaqTransfer->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $kasTunai->id,
            'nominal' => 360_000_000,
        ], $bendahara);

        $this->assertSame(480_000_000, $kampanye->terkumpul());
        $this->assertTrue($kampanye->tercapai());
        $this->assertSame(100, $kampanye->persen());
    }

    public function test_kampanye_tampil_scope(): void
    {
        $pembangunan = $this->dana('pembangunan');

        $tampilKedua = Kampanye::create([
            'judul' => 'Tampil Urutan 2',
            'dana_id' => $pembangunan->id,
            'target' => 10_000_000,
            'mulai' => '2026-11-01',
            'selesai' => null,
            'urutan' => 2,
            'aktif' => true,
        ]);

        $tampilPertama = Kampanye::create([
            'judul' => 'Tampil Urutan 1',
            'dana_id' => $pembangunan->id,
            'target' => 10_000_000,
            'mulai' => '2026-11-24',
            'selesai' => '2026-11-24',
            'urutan' => 1,
            'aktif' => true,
        ]);

        Kampanye::create([
            'judul' => 'Nonaktif',
            'dana_id' => $pembangunan->id,
            'target' => 10_000_000,
            'mulai' => '2026-11-01',
            'selesai' => null,
            'urutan' => 0,
            'aktif' => false,
        ]);

        Kampanye::create([
            'judul' => 'Belum Mulai',
            'dana_id' => $pembangunan->id,
            'target' => 10_000_000,
            'mulai' => '2026-11-25',
            'selesai' => null,
            'urutan' => 0,
            'aktif' => true,
        ]);

        Kampanye::create([
            'judul' => 'Sudah Selesai',
            'dana_id' => $pembangunan->id,
            'target' => 10_000_000,
            'mulai' => '2026-11-01',
            'selesai' => '2026-11-23',
            'urutan' => 0,
            'aktif' => true,
        ]);

        $hasil = Kampanye::tampil()->pluck('id')->all();

        $this->assertSame([$tampilPertama->id, $tampilKedua->id], $hasil);
        $this->assertInstanceOf(CarbonImmutable::class, $tampilPertama->mulai);
        $this->assertInstanceOf(CarbonImmutable::class, $tampilPertama->selesai);
        $this->assertTrue($tampilPertama->dana->is($pembangunan));
    }

    public function test_transaksi_id_konfirmasi_unik(): void
    {
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $jamaah = User::factory()->create();
        $pembangunan = $this->dana('pembangunan');
        $bank = Rekening::create([
            'nama' => 'BSI Pembangunan',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001112223',
        ]);
        $infaqTransfer = $this->kategoriPemasukan('Infaq Transfer');

        $kanal = KanalDonasi::create([
            'nama' => 'Infaq Pembangunan',
            'dana_id' => $pembangunan->id,
            'rekening_id' => $bank->id,
            'kategori_id' => $infaqTransfer->id,
            'bank' => 'BSI',
            'nomor_rekening' => '7001112223',
            'atas_nama' => 'Masjid Bukit Palma',
        ]);

        $transaksi = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqTransfer->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $bank->id,
            'nominal' => 250_000,
        ], $bendahara);

        KonfirmasiDonasi::create([
            'user_id' => $jamaah->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 250_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'bukti-donasi/satu.jpg',
            'status' => StatusKonfirmasi::Diterima,
            'transaksi_id' => $transaksi->id,
            'diverifikasi_oleh' => $bendahara->id,
            'diverifikasi_at' => now(),
        ]);

        // Banyak konfirmasi Menunggu dengan transaksi_id null tetap diperbolehkan.
        KonfirmasiDonasi::create([
            'user_id' => $jamaah->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 100_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'bukti-donasi/dua.jpg',
            'status' => StatusKonfirmasi::Menunggu,
            'transaksi_id' => null,
        ]);

        $this->expectException(QueryException::class);

        KonfirmasiDonasi::create([
            'user_id' => $jamaah->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 250_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'bukti-donasi/tiga.jpg',
            'status' => StatusKonfirmasi::Diterima,
            'transaksi_id' => $transaksi->id,
            'diverifikasi_oleh' => $bendahara->id,
            'diverifikasi_at' => now(),
        ]);
    }

    public function test_data_diri_lengkap_jamaah(): void
    {
        $user = User::factory()->create();
        $jamaah = $user->jamaah;

        $this->assertNotNull($jamaah);
        $this->assertTrue($jamaah->dataDiriLengkap());
        $this->assertMatchesRegularExpression('/^62\d{8,13}$/', (string) $jamaah->no_wa);
        $this->assertStringStartsWith('Bukit Palma Blok C5/', (string) $jamaah->alamat);
        $this->assertSame(Wilayah::DalamPerum, $jamaah->wilayah);

        $tanpaWa = Jamaah::factory()->create(['no_wa' => null]);
        $tanpaJenisKelamin = Jamaah::factory()->create(['jenis_kelamin' => null]);
        $tanpaAlamat = Jamaah::factory()->create(['alamat' => null]);
        $alamatSpasi = Jamaah::factory()->create(['alamat' => '   ']);
        $namaSpasi = Jamaah::factory()->create(['nama' => '   ']);

        $this->assertFalse($tanpaWa->dataDiriLengkap());
        $this->assertFalse($tanpaJenisKelamin->dataDiriLengkap());
        $this->assertFalse($tanpaAlamat->dataDiriLengkap());
        $this->assertFalse($alamatSpasi->dataDiriLengkap());
        $this->assertFalse($namaSpasi->dataDiriLengkap());
    }

    public function test_enum_dan_relasi_kanal_konfirmasi(): void
    {
        $this->assertSame('Menunggu', StatusKonfirmasi::Menunggu->label());
        $this->assertSame('Diterima', StatusKonfirmasi::Diterima->label());
        $this->assertSame('Ditolak', StatusKonfirmasi::Ditolak->label());
        $this->assertSame('Dibatalkan', StatusKonfirmasi::Dibatalkan->label());
        $this->assertSame('Laki-laki', JenisKelamin::LakiLaki->label());
        $this->assertSame('Perempuan', JenisKelamin::Perempuan->label());

        $jamaahUser = User::factory()->create();
        $bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $operasional = $this->dana('operasional');
        $bank = Rekening::create([
            'nama' => 'BSI Operasional',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7009998887',
        ]);
        $infaqTransfer = $this->kategoriPemasukan('Infaq Transfer');

        $kanalAktif = KanalDonasi::create([
            'nama' => 'Infaq Operasional',
            'dana_id' => $operasional->id,
            'rekening_id' => $bank->id,
            'kategori_id' => $infaqTransfer->id,
            'nomor_rekening' => '7009998887',
            'aktif' => true,
        ]);
        $kanalNonaktif = KanalDonasi::create([
            'nama' => 'Kanal Lama',
            'dana_id' => $operasional->id,
            'rekening_id' => $bank->id,
            'kategori_id' => $infaqTransfer->id,
            'nomor_rekening' => '7000000000',
            'aktif' => false,
        ]);

        $this->assertSame([$kanalAktif->id], KanalDonasi::aktif()->pluck('id')->all());
        $this->assertFalse($kanalAktif->isDipakai());
        $this->assertTrue($kanalAktif->dana->is($operasional));
        $this->assertTrue($kanalAktif->rekening->is($bank));
        $this->assertTrue($kanalAktif->kategori->is($infaqTransfer));

        $transaksi = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $infaqTransfer->id,
            'dana_id' => $operasional->id,
            'rekening_id' => $bank->id,
            'nominal' => 100_000,
        ], $bendahara);

        $konfirmasi = KonfirmasiDonasi::create([
            'user_id' => $jamaahUser->id,
            'kanal_donasi_id' => $kanalAktif->id,
            'nominal' => 100_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'bukti-donasi/uji.jpg',
            'status' => StatusKonfirmasi::Diterima,
            'transaksi_id' => $transaksi->id,
            'diverifikasi_oleh' => $bendahara->id,
            'diverifikasi_at' => now(),
        ]);

        $this->assertTrue($kanalAktif->isDipakai());
        $this->assertCount(1, $kanalAktif->konfirmasi);
        $this->assertCount(1, $jamaahUser->konfirmasiDonasi);
        $this->assertTrue($konfirmasi->user->is($jamaahUser));
        $this->assertTrue($konfirmasi->kanal->is($kanalAktif));
        $this->assertTrue($konfirmasi->transaksi->is($transaksi));
        $this->assertTrue($konfirmasi->pemeriksa->is($bendahara));
        $this->assertSame(StatusKonfirmasi::Diterima, $konfirmasi->status);
        $this->assertInstanceOf(CarbonImmutable::class, $konfirmasi->tanggal_transfer);
        $this->assertFalse($kanalNonaktif->aktif);
    }

    private function dana(string $kode): Dana
    {
        return Dana::query()->where('kode', $kode)->firstOrFail();
    }

    private function kasTunai(): Rekening
    {
        return Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
    }

    private function kategoriPemasukan(string $nama): Kategori
    {
        return Kategori::query()
            ->where('jenis', JenisKategori::Pemasukan)
            ->where('nama', $nama)
            ->firstOrFail();
    }

    private function kategoriPengeluaran(string $nama): Kategori
    {
        return Kategori::query()
            ->where('jenis', JenisKategori::Pengeluaran)
            ->where('nama', $nama)
            ->firstOrFail();
    }
}

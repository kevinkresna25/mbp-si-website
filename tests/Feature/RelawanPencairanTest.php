<?php

namespace Tests\Feature;

use App\Enums\Arah;
use App\Enums\JalurSumbangan;
use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\JenisTransaksi;
use App\Enums\Role;
use App\Enums\StatusPengajuan;
use App\Exceptions\RelawanException;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\PengajuanPencairan;
use App\Models\Rekening;
use App\Models\Relawan;
use App\Models\Setting;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Keuangan;
use App\Support\Relawan\RelawanLayanan;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelawanPencairanTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private User $stafKeuangan;

    private User $pimpinan;

    private User $jamaahSatu;

    private User $jamaahDua;

    private User $jamaahBiasa;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-29 10:00:00');

        $this->bendahara = User::factory()->withRoles(Role::Bendahara)->create(['name' => 'Bendahara Uji']);
        $this->stafKeuangan = User::factory()->withRoles(Role::StafKeuangan)->create(['name' => 'Staf Keuangan Uji']);
        $this->pimpinan = User::factory()->withRoles(Role::Pimpinan)->create(['name' => 'Pimpinan Uji']);
        $this->jamaahSatu = User::factory()->create(['name' => 'Jamaah Satu Uji']);
        $this->jamaahDua = User::factory()->create(['name' => 'Jamaah Dua Uji']);
        $this->jamaahBiasa = User::factory()->create(['name' => 'Jamaah Biasa Uji']);

        Setting::put('relawan.aktif', true);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_ajukan_dalam_batas_sisa(): void
    {
        $layanan = app(RelawanLayanan::class);
        [$relawan] = $this->siapkanRelawanDenganHak($this->jamaahSatu, 100_001);

        foreach ([0, -500] as $nominalTidakValid) {
            try {
                $layanan->ajukanPencairan($relawan, $nominalTidakValid, $this->jamaahSatu);
                $this->fail('Nominal kurang dari 1 seharusnya ditolak.');
            } catch (RelawanException) {
            }
        }

        $pertama = $layanan->ajukanPencairan($relawan, 3_000, $this->jamaahSatu);

        $this->assertSame($relawan->id, $pertama->relawan_id);
        $this->assertSame(3_000, $pertama->nominal);
        $this->assertSame(StatusPengajuan::Menunggu, $pertama->status);
        $this->assertNull($pertama->transaksi_id);
        $this->assertNull($pertama->diputuskan_oleh);
        $this->assertNull($pertama->diputuskan_at);

        $this->assertSame([
            'hak_diterima' => 5_000,
            'dicairkan' => 0,
            'sisa' => 5_000,
            'menunggu_konfirmasi' => 0,
            'pengajuan_menunggu' => 3_000,
        ], $layanan->ringkasan($relawan));

        try {
            $layanan->ajukanPencairan($relawan, 2_001, $this->jamaahSatu);
            $this->fail('Pengajuan kedua melebihi batas sisa seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Nominal melebihi sisa hak yang bisa diajukan (Rp2.000).', $e->getMessage());
        }

        $kedua = $layanan->ajukanPencairan($relawan, 2_000, $this->jamaahSatu);
        $this->assertSame(2_000, $kedua->nominal);
        $this->assertSame(StatusPengajuan::Menunggu, $kedua->status);

        try {
            $layanan->ajukanPencairan($relawan, 1, $this->jamaahSatu);
            $this->fail('Pengajuan saat sisa pengajuan habis seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Nominal melebihi sisa hak yang bisa diajukan (Rp0).', $e->getMessage());
        }

        $this->assertSame(2, PengajuanPencairan::query()->count());
        $this->assertSame(5_000, $layanan->ringkasan($relawan)['pengajuan_menunggu']);
    }

    public function test_relawan_nonaktif_tetap_bisa_mengajukan(): void
    {
        $layanan = app(RelawanLayanan::class);
        [$relawan] = $this->siapkanRelawanDenganHak($this->jamaahSatu, 100_001);

        $layanan->aturAktif($relawan, false, $this->bendahara);
        Setting::put('relawan.aktif', false);
        Setting::put('relawan.kategori_id', $this->kategoriHakUji()->id);

        $pengajuan = $layanan->ajukanPencairan($relawan, 5_000, $this->jamaahSatu);
        $this->assertSame(StatusPengajuan::Menunggu, $pengajuan->status);

        $transaksi = $layanan->setujuiPencairan($pengajuan, $this->rekeningUji()->id, $this->bendahara);

        $this->assertSame(5_000, $transaksi->nominal);
        $this->assertSame(StatusPengajuan::Disetujui, $pengajuan->fresh()->status);
        $this->assertSame(5_000, $layanan->ringkasan($relawan)['dicairkan']);
        $this->assertSame(0, $layanan->ringkasan($relawan)['sisa']);
    }

    public function test_relawan_lain_tidak_bisa_mengajukan(): void
    {
        $layanan = app(RelawanLayanan::class);
        [$relawanSatu] = $this->siapkanRelawanDenganHak($this->jamaahSatu, 100_001);
        $this->daftarkanRelawan($this->jamaahDua);

        foreach ([$this->jamaahDua, $this->bendahara, $this->stafKeuangan, $this->jamaahBiasa] as $pelaku) {
            try {
                $layanan->ajukanPencairan($relawanSatu, 1_000, $pelaku);
                $this->fail('Selain relawan pemilik seharusnya ditolak saat mengajukan pencairan.');
            } catch (AuthorizationException) {
            }
        }

        $pengajuan = $layanan->ajukanPencairan($relawanSatu, 1_000, $this->jamaahSatu);
        $rekening = $this->rekeningUji();

        foreach ([$this->jamaahSatu, $this->stafKeuangan, $this->pimpinan, $this->jamaahBiasa] as $pelaku) {
            try {
                $layanan->setujuiPencairan($pengajuan, $rekening->id, $pelaku);
                $this->fail('Selain Bendahara seharusnya ditolak saat menyetujui pencairan.');
            } catch (AuthorizationException) {
            }

            try {
                $layanan->tolakPencairan($pengajuan, 'Alasan uji sah', $pelaku);
                $this->fail('Selain Bendahara seharusnya ditolak saat menolak pencairan.');
            } catch (AuthorizationException) {
            }
        }

        $this->assertSame(StatusPengajuan::Menunggu, $pengajuan->fresh()->status);
    }

    public function test_bendahara_menyetujui_membuat_transaksi_keluar_pembangunan(): void
    {
        $layanan = app(RelawanLayanan::class);
        [$relawan] = $this->siapkanRelawanDenganHak($this->jamaahSatu, 100_001);

        $kategoriHak = $this->kategoriHakUji();
        $rekening = $this->rekeningUji();
        $pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();

        Setting::put('relawan.kategori_id', $kategoriHak->id);

        $pengajuan = $layanan->ajukanPencairan($relawan, 3_500, $this->jamaahSatu);
        $transaksi = $layanan->setujuiPencairan($pengajuan, $rekening->id, $this->bendahara);

        $this->assertSame(JenisTransaksi::Biasa, $transaksi->jenis);
        $this->assertSame(Arah::Keluar, $transaksi->arah);
        $this->assertSame($pembangunan->id, $transaksi->dana_id);
        $this->assertSame($rekening->id, $transaksi->rekening_id);
        $this->assertSame($kategoriHak->id, $transaksi->kategori_id);
        $this->assertSame(3_500, $transaksi->nominal);
        $this->assertSame('2026-11-29', $transaksi->tanggal->format('Y-m-d'));
        $this->assertSame('Pencairan hak relawan 001', $transaksi->keterangan);
        $this->assertSame($this->bendahara->id, $transaksi->dibuat_oleh);

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Disetujui, $pengajuan->status);
        $this->assertSame($transaksi->id, $pengajuan->transaksi_id);
        $this->assertSame($this->bendahara->id, $pengajuan->diputuskan_oleh);
        $this->assertNotNull($pengajuan->diputuskan_at);
        $this->assertTrue($pengajuan->diputuskan_at->equalTo(now('Asia/Jakarta')));
        $this->assertNull($pengajuan->alasan_tolak);

        $this->assertSame([
            'hak_diterima' => 5_000,
            'dicairkan' => 3_500,
            'sisa' => 1_500,
            'menunggu_konfirmasi' => 0,
            'pengajuan_menunggu' => 0,
        ], $layanan->ringkasan($relawan));

        $this->assertSame(96_501, app(Keuangan::class)->saldo($pembangunan->id, $rekening->id));
    }

    public function test_setujui_tanpa_kategori_ditolak(): void
    {
        $layanan = app(RelawanLayanan::class);
        [$relawan] = $this->siapkanRelawanDenganHak($this->jamaahSatu, 100_001);
        $rekening = $this->rekeningUji();
        $pengajuan = $layanan->ajukanPencairan($relawan, 2_000, $this->jamaahSatu);

        // Belum diatur sama sekali.
        try {
            $layanan->setujuiPencairan($pengajuan, $rekening->id, $this->bendahara);
            $this->fail('Persetujuan tanpa kategori setelan seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Kategori hak relawan belum diatur di Pengaturan Relawan.', $e->getMessage());
        }

        // Kategori Pemasukan tidak boleh dipakai untuk pencairan pengeluaran.
        $kategoriPemasukan = $this->kategori('Pemasukan Umum', JenisKategori::Pemasukan);
        Setting::put('relawan.kategori_id', $kategoriPemasukan->id);

        try {
            $layanan->setujuiPencairan($pengajuan, $rekening->id, $this->bendahara);
            $this->fail('Persetujuan dengan kategori pemasukan seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Kategori hak relawan belum diatur di Pengaturan Relawan.', $e->getMessage());
        }

        // Kategori Pengeluaran nonaktif juga tidak boleh dipakai.
        $kategoriNonaktif = Kategori::create([
            'nama' => 'Hak Nonaktif Uji',
            'jenis' => JenisKategori::Pengeluaran,
            'aktif' => false,
        ]);
        Setting::put('relawan.kategori_id', $kategoriNonaktif->id);

        try {
            $layanan->setujuiPencairan($pengajuan, $rekening->id, $this->bendahara);
            $this->fail('Persetujuan dengan kategori nonaktif seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Kategori hak relawan belum diatur di Pengaturan Relawan.', $e->getMessage());
        }

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Menunggu, $pengajuan->status);
        $this->assertNull($pengajuan->transaksi_id);
        $this->assertSame(0, Transaksi::query()->where('arah', Arah::Keluar)->count());
    }

    public function test_setujui_dua_kali_ditolak(): void
    {
        $layanan = app(RelawanLayanan::class);
        [$relawan] = $this->siapkanRelawanDenganHak($this->jamaahSatu, 100_001);
        $rekening = $this->rekeningUji();
        Setting::put('relawan.kategori_id', $this->kategoriHakUji()->id);

        $disetujui = $layanan->ajukanPencairan($relawan, 2_000, $this->jamaahSatu);
        $layanan->setujuiPencairan($disetujui, $rekening->id, $this->bendahara);

        try {
            $layanan->setujuiPencairan($disetujui, $rekening->id, $this->bendahara);
            $this->fail('Menyetujui pengajuan yang sudah disetujui seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Pengajuan ini sudah diputuskan.', $e->getMessage());
        }

        try {
            $layanan->tolakPencairan($disetujui, 'Terlambat ditolak', $this->bendahara);
            $this->fail('Menolak pengajuan yang sudah disetujui seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Pengajuan ini sudah diputuskan.', $e->getMessage());
        }

        $ditolak = $layanan->ajukanPencairan($relawan, 1_000, $this->jamaahSatu);
        $layanan->tolakPencairan($ditolak, 'Belum sesuai catatan', $this->bendahara);

        try {
            $layanan->setujuiPencairan($ditolak, $rekening->id, $this->bendahara);
            $this->fail('Menyetujui pengajuan yang sudah ditolak seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Pengajuan ini sudah diputuskan.', $e->getMessage());
        }

        try {
            $layanan->tolakPencairan($ditolak, 'Alasan ulang', $this->bendahara);
            $this->fail('Menolak pengajuan yang sudah ditolak seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Pengajuan ini sudah diputuskan.', $e->getMessage());
        }
    }

    public function test_setujui_ditolak_bila_sisa_berkurang_setelah_pengajuan(): void
    {
        $layanan = app(RelawanLayanan::class);
        [$relawan, $transaksiMasuk] = $this->siapkanRelawanDenganHak($this->jamaahSatu, 100_001);
        Setting::put('relawan.kategori_id', $this->kategoriHakUji()->id);

        $pengajuan = $layanan->ajukanPencairan($relawan, 4_000, $this->jamaahSatu);

        app(Keuangan::class)->batalkan($transaksiMasuk, 'Pembatalan mutasi uji', $this->bendahara);

        try {
            $layanan->setujuiPencairan($pengajuan, $this->rekeningUji()->id, $this->bendahara);
            $this->fail('Persetujuan yang melebihi sisa hak terkini seharusnya ditolak.');
        } catch (RelawanException) {
        }

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Menunggu, $pengajuan->status);
        $this->assertNull($pengajuan->transaksi_id);
        $this->assertSame(0, Transaksi::query()->where('arah', Arah::Keluar)->count());
    }

    public function test_tolak_wajib_alasan(): void
    {
        $layanan = app(RelawanLayanan::class);
        [$relawan] = $this->siapkanRelawanDenganHak($this->jamaahSatu, 100_001);
        $pengajuan = $layanan->ajukanPencairan($relawan, 2_000, $this->jamaahSatu);

        foreach (['', '   ', 'ab', '  ab  ', str_repeat('a', 256)] as $alasanSalah) {
            try {
                $layanan->tolakPencairan($pengajuan, $alasanSalah, $this->bendahara);
                $this->fail('Alasan penolakan tidak valid seharusnya ditolak.');
            } catch (RelawanException) {
            }
        }

        $this->assertSame(StatusPengajuan::Menunggu, $pengajuan->fresh()->status);

        $layanan->tolakPencairan($pengajuan, '  Rekening tujuan belum lengkap  ', $this->bendahara);

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Ditolak, $pengajuan->status);
        $this->assertSame('Rekening tujuan belum lengkap', $pengajuan->alasan_tolak);
        $this->assertSame($this->bendahara->id, $pengajuan->diputuskan_oleh);
        $this->assertNotNull($pengajuan->diputuskan_at);
        $this->assertTrue($pengajuan->diputuskan_at->equalTo(now('Asia/Jakarta')));
        $this->assertNull($pengajuan->transaksi_id);

        $this->assertSame([
            'hak_diterima' => 5_000,
            'dicairkan' => 0,
            'sisa' => 5_000,
            'menunggu_konfirmasi' => 0,
            'pengajuan_menunggu' => 0,
        ], $layanan->ringkasan($relawan));

        // Batas tepat 3 karakter dan 255 karakter diterima.
        $pengajuanTiga = $layanan->ajukanPencairan($relawan, 1_000, $this->jamaahSatu);
        $layanan->tolakPencairan($pengajuanTiga, 'abc', $this->bendahara);
        $this->assertSame('abc', $pengajuanTiga->fresh()->alasan_tolak);

        $pengajuanMaks = $layanan->ajukanPencairan($relawan, 1_000, $this->jamaahSatu);
        $alasanMaks = str_repeat('a', 255);
        $layanan->tolakPencairan($pengajuanMaks, $alasanMaks, $this->bendahara);
        $this->assertSame($alasanMaks, $pengajuanMaks->fresh()->alasan_tolak);
    }

    /**
     * @return array{0: Relawan, 1: Transaksi}
     */
    private function siapkanRelawanDenganHak(User $user, int $nominalSumbangan): array
    {
        $layanan = app(RelawanLayanan::class);
        $relawan = $this->daftarkanRelawan($user);

        $pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $kategori = $this->kategori('Pemasukan Umum', JenisKategori::Pemasukan);
        $transaksi = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-29',
            'kategori_id' => $kategori->id,
            'dana_id' => $pembangunan->id,
            'rekening_id' => $this->rekeningUji()->id,
            'nominal' => $nominalSumbangan,
        ], $this->bendahara);

        $sumbangan = $layanan->catatUntuk($transaksi, $relawan, JalurSumbangan::Transfer, $this->bendahara);
        $layanan->jawab($sumbangan, true, $user);

        return [$relawan, $transaksi];
    }

    private function daftarkanRelawan(User $user): Relawan
    {
        $layanan = app(RelawanLayanan::class);
        $nomor = $layanan->saranNomor();
        $this->assertNotNull($nomor);

        $relawan = $layanan->simpanDraf([
            ['user_id' => $user->id, 'nomor' => $nomor],
        ], $this->bendahara)->firstOrFail();

        $layanan->verifikasi([$relawan->id], $this->bendahara);

        return $relawan->fresh();
    }

    private function rekeningUji(): Rekening
    {
        return Rekening::query()->firstOrCreate(
            ['nama' => 'BSI Uji'],
            ['jenis' => JenisRekening::Bank, 'nomor' => '7000000001'],
        );
    }

    private function kategoriHakUji(): Kategori
    {
        return $this->kategori('Hak Amil Uji', JenisKategori::Pengeluaran);
    }
}

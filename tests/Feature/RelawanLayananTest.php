<?php

namespace Tests\Feature;

use App\Enums\JalurSumbangan;
use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Enums\StatusPengajuan;
use App\Enums\StatusSumbanganRelawan;
use App\Exceptions\RelawanException;
use App\Models\Dana;
use App\Models\Jamaah;
use App\Models\PengajuanPencairan;
use App\Models\Rekening;
use App\Models\Relawan;
use App\Models\Setting;
use App\Models\SumbanganRelawan;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Keuangan;
use App\Support\Relawan\RelawanLayanan;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelawanLayananTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private User $stafKeuangan;

    private User $pimpinan;

    private User $jamaahSatu;

    private User $jamaahDua;

    private User $jamaahTiga;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-29 10:00:00');

        $this->bendahara = User::factory()->withRoles(Role::Bendahara)->create(['name' => 'Bendahara Uji']);
        $this->stafKeuangan = User::factory()->withRoles(Role::StafKeuangan)->create(['name' => 'Staf Keuangan Uji']);
        $this->pimpinan = User::factory()->withRoles(Role::Pimpinan)->create(['name' => 'Pimpinan Uji']);
        $this->jamaahSatu = User::factory()->create(['name' => 'Jamaah Satu Uji']);
        $this->jamaahDua = User::factory()->create(['name' => 'Jamaah Dua Uji']);
        $this->jamaahTiga = User::factory()->create(['name' => 'Jamaah Tiga Uji']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_pengelola_mendaftarkan_relawan_lewat_draf_dan_verifikasi(): void
    {
        $layanan = app(RelawanLayanan::class);

        $pertama = $this->daftarkanRelawan($this->jamaahSatu);
        $kedua = $this->daftarkanRelawan($this->jamaahDua);

        $this->assertSame(1, $pertama->nomor);
        $this->assertSame('001', $pertama->kode());
        $this->assertTrue($pertama->aktif);
        $this->assertFalse($pertama->isDraf());
        $this->assertSame($this->jamaahSatu->id, $pertama->user_id);

        $this->assertSame(2, $kedua->nomor);
        $this->assertSame('002', $kedua->kode());
        $this->assertTrue($kedua->aktif);
        $this->assertFalse($kedua->isDraf());
        $this->assertSame($this->jamaahDua->id, $kedua->user_id);
    }

    public function test_nomor_tidak_dipakai_ulang(): void
    {
        $layanan = app(RelawanLayanan::class);

        $pertama = $this->daftarkanRelawan($this->jamaahSatu);
        $layanan->aturAktif($pertama, false, $this->bendahara);

        $this->assertFalse($pertama->fresh()->aktif);
        $this->assertSame(2, $layanan->saranNomor());

        $kedua = $this->daftarkanRelawan($this->jamaahDua);

        $this->assertSame(2, $kedua->nomor);
        $this->assertSame('002', $kedua->kode());
    }

    public function test_bukan_pengelola_tidak_bisa_mengelola(): void
    {
        $layanan = app(RelawanLayanan::class);
        $sekretariat = User::factory()->withRoles(Role::Sekretariat)->create(['name' => 'Sekretariat Uji']);

        foreach ([$this->stafKeuangan, $this->pimpinan, $this->jamaahSatu] as $pelaku) {
            try {
                $layanan->simpanDraf([['user_id' => $this->jamaahDua->id, 'nomor' => 1]], $pelaku);
                $this->fail('Bukan pengelola seharusnya ditolak saat mendaftarkan relawan.');
            } catch (AuthorizationException) {
            }
        }

        $relawan = $this->daftarkanRelawan($this->jamaahSatu);

        foreach ([$this->stafKeuangan, $this->jamaahDua] as $pelaku) {
            try {
                $layanan->aturAktif($relawan, false, $pelaku);
                $this->fail('Bukan pengelola seharusnya ditolak saat mengubah status aktif relawan.');
            } catch (AuthorizationException) {
            }
        }

        $this->assertTrue($relawan->fresh()->aktif);

        $layanan->aturAktif($relawan, false, $sekretariat);
        $this->assertFalse($relawan->fresh()->aktif);
    }

    public function test_nomor_di_atas_999_ditolak(): void
    {
        Relawan::create([
            'nomor' => 999,
            'user_id' => $this->jamaahSatu->id,
            'aktif' => true,
            'diverifikasi_at' => now('Asia/Jakarta'),
        ]);

        $layanan = app(RelawanLayanan::class);

        try {
            $layanan->simpanDraf([['user_id' => $this->jamaahDua->id, 'nomor' => 1000]], $this->bendahara);
            $this->fail('Nomor di atas 999 seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Nomor relawan harus 1 sampai 999.', $e->getMessage());
        }
    }

    public function test_user_sudah_relawan_ditolak(): void
    {
        $layanan = app(RelawanLayanan::class);
        $this->daftarkanRelawan($this->jamaahSatu);

        try {
            $layanan->simpanDraf([['user_id' => $this->jamaahSatu->id, 'nomor' => 2]], $this->bendahara);
            $this->fail('User yang sudah relawan seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Jamaah ini sudah terdaftar sebagai relawan.', $e->getMessage());
        }
    }

    public function test_cocokkan_ekor(): void
    {
        $layanan = app(RelawanLayanan::class);

        $this->assertFalse($layanan->programAktif());

        $this->daftarkanRelawan($this->jamaahSatu);
        $this->daftarkanRelawan($this->jamaahDua);
        $relawanTiga = $this->daftarkanRelawan($this->jamaahTiga);

        // Program masih mati -> null.
        $this->assertNull($layanan->cocokkanEkor(100_000_003));

        Setting::put('relawan.aktif', true);
        $this->assertTrue($layanan->programAktif());

        $cocok = $layanan->cocokkanEkor(100_000_003);
        $this->assertNotNull($cocok);
        $this->assertTrue($cocok->is($relawanTiga));

        // Ekor 0 tidak pernah cocok.
        $this->assertNull($layanan->cocokkanEkor(100_000_000));

        // Nomor tidak terdaftar -> null.
        $this->assertNull($layanan->cocokkanEkor(100_000_004));

        // Relawan dinonaktifkan -> null.
        $layanan->aturAktif($relawanTiga, false, $this->bendahara);
        $this->assertNull($layanan->cocokkanEkor(100_000_003));

        // Relawan aktif kembali namun program dimatikan -> null.
        $layanan->aturAktif($relawanTiga, true, $this->bendahara);
        Setting::put('relawan.aktif', false);
        $this->assertNull($layanan->cocokkanEkor(100_000_003));
    }

    public function test_hitung_hak_dibulatkan_ke_bawah(): void
    {
        $layanan = app(RelawanLayanan::class);

        $this->assertSame(500, $layanan->basisPoin());
        $this->assertSame(5_000, $layanan->hitungHak(100_003));

        Setting::put('relawan.basis_poin', 250);

        $this->assertSame(250, $layanan->basisPoin());
        $this->assertSame(49, $layanan->hitungHak(1_999));
    }

    public function test_catat_untuk_relawan_menunggu_dengan_hak(): void
    {
        Setting::put('relawan.aktif', true);

        $layanan = app(RelawanLayanan::class);
        $relawan = $this->daftarkanRelawan($this->jamaahSatu);

        $transaksiSatu = $this->buatTransaksi('pembangunan', 100_003);
        $sumbanganSatu = $layanan->catatUntuk($transaksiSatu, $relawan, JalurSumbangan::Transfer, $this->bendahara);

        $this->assertSame($relawan->id, $sumbanganSatu->relawan_id);
        $this->assertSame($transaksiSatu->id, $sumbanganSatu->transaksi_id);
        $this->assertSame(100_003, $sumbanganSatu->nominal);
        $this->assertSame(5_000, $sumbanganSatu->hak);
        $this->assertSame(JalurSumbangan::Transfer, $sumbanganSatu->jalur);
        $this->assertSame(StatusSumbanganRelawan::Menunggu, $sumbanganSatu->status);
        $this->assertSame($this->bendahara->id, $sumbanganSatu->dicatat_oleh);
        $this->assertNull($sumbanganSatu->dijawab_at);

        // Staf Keuangan bisa mencatat (misalnya untuk Rekap QRIS) dan pemanggil sistem QRIS web memakai null.
        $transaksiDua = $this->buatTransaksi('pembangunan', 50_001);
        $sumbanganDua = $layanan->catatUntuk($transaksiDua, $relawan, JalurSumbangan::QrisPoster, $this->stafKeuangan);
        $this->assertSame($this->stafKeuangan->id, $sumbanganDua->dicatat_oleh);

        $transaksiTiga = $this->buatTransaksi('pembangunan', 40_001);
        $sumbanganTiga = $layanan->catatUntuk($transaksiTiga, $relawan, JalurSumbangan::QrisWeb, null);
        $this->assertNull($sumbanganTiga->dicatat_oleh);

        $transaksiEmpat = $this->buatTransaksi('pembangunan', 20_001);
        foreach ([$this->pimpinan, $this->jamaahDua] as $pelaku) {
            try {
                $layanan->catatUntuk($transaksiEmpat, $relawan, JalurSumbangan::Transfer, $pelaku);
                $this->fail('Pengguna tanpa izin input keuangan seharusnya ditolak.');
            } catch (AuthorizationException) {
            }
        }

        try {
            $layanan->catatUntuk($transaksiEmpat, $relawan, JalurSumbangan::Transfer, null);
            $this->fail('Pemanggil null di luar jalur QRIS web seharusnya ditolak.');
        } catch (AuthorizationException) {
        }

        $this->assertSame([
            'hak_diterima' => 0,
            'dicairkan' => 0,
            'sisa' => 0,
            'menunggu_konfirmasi' => 3,
            'pengajuan_menunggu' => 0,
        ], $layanan->ringkasan($relawan));
    }

    public function test_catat_ditolak_untuk_dana_lain_dibatalkan_atau_ganda(): void
    {
        Setting::put('relawan.aktif', true);

        $layanan = app(RelawanLayanan::class);
        $relawanSatu = $this->daftarkanRelawan($this->jamaahSatu);
        $relawanDua = $this->daftarkanRelawan($this->jamaahDua);

        // Dana selain Pembangunan.
        $transaksiOperasional = $this->buatTransaksi('operasional', 100_001);

        try {
            $layanan->catatUntuk($transaksiOperasional, $relawanSatu, JalurSumbangan::Transfer, $this->bendahara);
            $this->fail('Dana selain Pembangunan seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Hanya pemasukan Dana Pembangunan yang bisa dicatat untuk relawan.', $e->getMessage());
        }

        // Saldo awal (bukan pemasukan biasa) ke Dana Pembangunan.
        $pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $rekening = $this->rekeningUji();
        $saldoAwal = app(Keuangan::class)->saldoAwal($pembangunan->id, $rekening->id, 500_001, '2026-11-29', $this->bendahara);

        try {
            $layanan->catatUntuk($saldoAwal, $relawanSatu, JalurSumbangan::Transfer, $this->bendahara);
            $this->fail('Transaksi non-biasa seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Hanya pemasukan Dana Pembangunan yang bisa dicatat untuk relawan.', $e->getMessage());
        }

        // Pengeluaran biasa ke Dana Pembangunan.
        $pengeluaran = $this->buatTransaksi('pembangunan', 100_001, JenisKategori::Pengeluaran);

        try {
            $layanan->catatUntuk($pengeluaran, $relawanSatu, JalurSumbangan::Transfer, $this->bendahara);
            $this->fail('Pengeluaran seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Hanya pemasukan Dana Pembangunan yang bisa dicatat untuk relawan.', $e->getMessage());
        }

        // Transaksi pemasukan Pembangunan yang dibatalkan.
        $transaksiBatal = $this->buatTransaksi('pembangunan', 100_001);
        app(Keuangan::class)->batalkan($transaksiBatal, 'Salah catat uji', $this->bendahara);

        try {
            $layanan->catatUntuk($transaksiBatal, $relawanSatu, JalurSumbangan::Transfer, $this->bendahara);
            $this->fail('Transaksi yang dibatalkan seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Hanya pemasukan Dana Pembangunan yang bisa dicatat untuk relawan.', $e->getMessage());
        }

        // Transaksi yang sudah tercatat tidak boleh dicatat lagi.
        $transaksiSah = $this->buatTransaksi('pembangunan', 100_001);
        $layanan->catatUntuk($transaksiSah, $relawanSatu, JalurSumbangan::Transfer, $this->bendahara);

        try {
            $layanan->catatUntuk($transaksiSah, $relawanDua, JalurSumbangan::Transfer, $this->bendahara);
            $this->fail('Transaksi yang sudah tercatat seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Transaksi ini sudah tercatat untuk relawan.', $e->getMessage());
        }
    }

    public function test_catat_ditolak_saat_program_mati_atau_relawan_nonaktif(): void
    {
        $layanan = app(RelawanLayanan::class);
        $relawan = $this->daftarkanRelawan($this->jamaahSatu);
        $transaksi = $this->buatTransaksi('pembangunan', 100_001);

        try {
            $layanan->catatUntuk($transaksi, $relawan, JalurSumbangan::Transfer, $this->bendahara);
            $this->fail('Pencatatan saat program mati seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Program relawan sedang tidak aktif.', $e->getMessage());
        }

        Setting::put('relawan.aktif', true);
        $layanan->aturAktif($relawan, false, $this->bendahara);

        try {
            $layanan->catatUntuk($transaksi, $relawan, JalurSumbangan::Transfer, $this->bendahara);
            $this->fail('Pencatatan untuk relawan nonaktif seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Relawan ini sudah nonaktif.', $e->getMessage());
        }
    }

    public function test_relawan_menerima_dan_menolak(): void
    {
        Setting::put('relawan.aktif', true);

        $layanan = app(RelawanLayanan::class);
        $relawan = $this->daftarkanRelawan($this->jamaahSatu);

        $sumbanganSatu = $layanan->catatUntuk($this->buatTransaksi('pembangunan', 100_001), $relawan, JalurSumbangan::QrisWeb, null);
        $sumbanganDua = $layanan->catatUntuk($this->buatTransaksi('pembangunan', 50_001), $relawan, JalurSumbangan::Transfer, $this->bendahara);

        $layanan->jawab($sumbanganSatu, true, $this->jamaahSatu);
        $sumbanganSatu->refresh();

        $this->assertSame(StatusSumbanganRelawan::Diterima, $sumbanganSatu->status);
        $this->assertNotNull($sumbanganSatu->dijawab_at);
        $this->assertTrue($sumbanganSatu->dijawab_at->equalTo(now('Asia/Jakarta')));

        $layanan->jawab($sumbanganDua, false, $this->jamaahSatu);
        $sumbanganDua->refresh();

        $this->assertSame(StatusSumbanganRelawan::Ditolak, $sumbanganDua->status);
        $this->assertNotNull($sumbanganDua->dijawab_at);

        foreach ([$sumbanganSatu, $sumbanganDua] as $sudahDijawab) {
            try {
                $layanan->jawab($sudahDijawab, true, $this->jamaahSatu);
                $this->fail('Sumbangan yang sudah dijawab seharusnya tidak bisa dijawab lagi.');
            } catch (RelawanException $e) {
                $this->assertSame('Sumbangan ini sudah dijawab.', $e->getMessage());
            }
        }
    }

    public function test_relawan_lain_tidak_bisa_menjawab(): void
    {
        Setting::put('relawan.aktif', true);

        $layanan = app(RelawanLayanan::class);
        $relawanSatu = $this->daftarkanRelawan($this->jamaahSatu);
        $this->daftarkanRelawan($this->jamaahDua);

        $sumbangan = $layanan->catatUntuk($this->buatTransaksi('pembangunan', 100_001), $relawanSatu, JalurSumbangan::Transfer, $this->bendahara);

        foreach ([$this->jamaahDua, $this->bendahara, $this->jamaahTiga] as $pelaku) {
            try {
                $layanan->jawab($sumbangan, true, $pelaku);
                $this->fail('Selain relawan pemilik seharusnya ditolak saat menjawab.');
            } catch (AuthorizationException) {
            }
        }

        $sumbangan->refresh();
        $this->assertSame(StatusSumbanganRelawan::Menunggu, $sumbangan->status);
        $this->assertNull($sumbangan->dijawab_at);
    }

    public function test_bendahara_mengganti_dan_melepas(): void
    {
        Setting::put('relawan.aktif', true);

        $layanan = app(RelawanLayanan::class);
        $relawanSatu = $this->daftarkanRelawan($this->jamaahSatu);
        $relawanDua = $this->daftarkanRelawan($this->jamaahDua);
        $relawanNonaktif = $this->daftarkanRelawan($this->jamaahTiga);
        $layanan->aturAktif($relawanNonaktif, false, $this->bendahara);

        $sumbanganSatu = $layanan->catatUntuk($this->buatTransaksi('pembangunan', 100_001), $relawanSatu, JalurSumbangan::Transfer, $this->bendahara);
        $layanan->jawab($sumbanganSatu, false, $this->jamaahSatu);

        foreach ([$this->stafKeuangan, $this->jamaahSatu] as $pelaku) {
            try {
                $layanan->ganti($sumbanganSatu, $relawanDua, $pelaku);
                $this->fail('Selain Bendahara seharusnya ditolak saat mengganti relawan.');
            } catch (AuthorizationException) {
            }

            try {
                $layanan->lepas($sumbanganSatu, $pelaku);
                $this->fail('Selain Bendahara seharusnya ditolak saat melepas sumbangan.');
            } catch (AuthorizationException) {
            }
        }

        // Ganti ke relawan nonaktif ditolak.
        try {
            $layanan->ganti($sumbanganSatu, $relawanNonaktif, $this->bendahara);
            $this->fail('Mengganti ke relawan nonaktif seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Relawan ini sudah nonaktif.', $e->getMessage());
        }

        // Besaran diubah -> hak dihitung ulang saat ganti.
        Setting::put('relawan.basis_poin', 1000);
        $layanan->ganti($sumbanganSatu, $relawanDua, $this->bendahara);
        $sumbanganSatu->refresh();

        $this->assertSame($relawanDua->id, $sumbanganSatu->relawan_id);
        $this->assertSame(StatusSumbanganRelawan::Menunggu, $sumbanganSatu->status);
        $this->assertNull($sumbanganSatu->dijawab_at);
        $this->assertSame(10_000, $sumbanganSatu->hak);

        // Lepas baris Menunggu -> baris hilang, Transaksi tetap.
        $transaksiDua = $this->buatTransaksi('pembangunan', 80_001);
        $sumbanganDua = $layanan->catatUntuk($transaksiDua, $relawanSatu, JalurSumbangan::Transfer, $this->bendahara);
        $sumbanganDuaId = $sumbanganDua->id;

        $layanan->lepas($sumbanganDua, $this->bendahara);

        $this->assertNull(SumbanganRelawan::query()->find($sumbanganDuaId));
        $this->assertNotNull(Transaksi::query()->find($transaksiDua->id));

        // Ganti dan lepas baris Diterima ditolak.
        $layanan->jawab($sumbanganSatu, true, $this->jamaahDua);

        try {
            $layanan->ganti($sumbanganSatu, $relawanSatu, $this->bendahara);
            $this->fail('Sumbangan diterima seharusnya tidak bisa diganti.');
        } catch (RelawanException $e) {
            $this->assertSame('Sumbangan yang sudah diterima relawan tidak bisa diubah.', $e->getMessage());
        }

        try {
            $layanan->lepas($sumbanganSatu, $this->bendahara);
            $this->fail('Sumbangan diterima seharusnya tidak bisa dilepas.');
        } catch (RelawanException $e) {
            $this->assertSame('Sumbangan yang sudah diterima relawan tidak bisa diubah.', $e->getMessage());
        }
    }

    public function test_ganti_ditolak_saat_program_mati(): void
    {
        Setting::put('relawan.aktif', true);

        $layanan = app(RelawanLayanan::class);
        $relawanSatu = $this->daftarkanRelawan($this->jamaahSatu);
        $relawanDua = $this->daftarkanRelawan($this->jamaahDua);

        $sumbangan = $layanan->catatUntuk(
            $this->buatTransaksi('pembangunan', 100_001),
            $relawanSatu,
            JalurSumbangan::Transfer,
            $this->bendahara,
        );

        Setting::put('relawan.aktif', false);

        try {
            $layanan->ganti($sumbangan, $relawanDua, $this->bendahara);
            $this->fail('Pengalihan relawan saat program mati seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Program relawan sedang tidak aktif.', $e->getMessage());
        }

        $sumbangan->refresh();
        $this->assertSame($relawanSatu->id, $sumbangan->relawan_id);
        $this->assertSame(StatusSumbanganRelawan::Menunggu, $sumbangan->status);
    }

    public function test_besaran_berubah_hak_lama_tetap(): void
    {
        Setting::put('relawan.aktif', true);
        Setting::put('relawan.basis_poin', 500);

        $layanan = app(RelawanLayanan::class);
        $relawan = $this->daftarkanRelawan($this->jamaahSatu);

        $pertama = $layanan->catatUntuk($this->buatTransaksi('pembangunan', 100_001), $relawan, JalurSumbangan::Transfer, $this->bendahara);
        Setting::put('relawan.basis_poin', 1000);
        $kedua = $layanan->catatUntuk($this->buatTransaksi('pembangunan', 100_001), $relawan, JalurSumbangan::Transfer, $this->bendahara);

        $this->assertSame(5_000, $pertama->fresh()->hak);
        $this->assertSame(10_000, $kedua->fresh()->hak);
    }

    public function test_ringkasan_mengabaikan_transaksi_dibatalkan(): void
    {
        Setting::put('relawan.aktif', true);

        $layanan = app(RelawanLayanan::class);
        $relawan = $this->daftarkanRelawan($this->jamaahSatu);

        $transaksiSatu = $this->buatTransaksi('pembangunan', 100_001);
        $transaksiDua = $this->buatTransaksi('pembangunan', 50_001);
        $transaksiMenunggu = $this->buatTransaksi('pembangunan', 20_001);
        $transaksiDitolak = $this->buatTransaksi('pembangunan', 40_001);

        $sumbanganSatu = $layanan->catatUntuk($transaksiSatu, $relawan, JalurSumbangan::Transfer, $this->bendahara);
        $sumbanganDua = $layanan->catatUntuk($transaksiDua, $relawan, JalurSumbangan::Transfer, $this->bendahara);
        $layanan->catatUntuk($transaksiMenunggu, $relawan, JalurSumbangan::Transfer, $this->bendahara);
        $sumbanganDitolak = $layanan->catatUntuk($transaksiDitolak, $relawan, JalurSumbangan::Transfer, $this->bendahara);

        $layanan->jawab($sumbanganSatu, true, $this->jamaahSatu);
        $layanan->jawab($sumbanganDua, true, $this->jamaahSatu);
        $layanan->jawab($sumbanganDitolak, false, $this->jamaahSatu);

        PengajuanPencairan::create([
            'relawan_id' => $relawan->id,
            'nominal' => 3_000,
            'status' => StatusPengajuan::Disetujui,
            'diputuskan_oleh' => $this->bendahara->id,
            'diputuskan_at' => now('Asia/Jakarta'),
        ]);
        PengajuanPencairan::create([
            'relawan_id' => $relawan->id,
            'nominal' => 1_000,
            'status' => StatusPengajuan::Menunggu,
        ]);
        PengajuanPencairan::create([
            'relawan_id' => $relawan->id,
            'nominal' => 5_000,
            'status' => StatusPengajuan::Ditolak,
            'alasan_tolak' => 'Uji ditolak',
            'diputuskan_oleh' => $this->bendahara->id,
            'diputuskan_at' => now('Asia/Jakarta'),
        ]);

        $this->assertSame([
            'hak_diterima' => 7_500,
            'dicairkan' => 3_000,
            'sisa' => 4_500,
            'menunggu_konfirmasi' => 1,
            'pengajuan_menunggu' => 1_000,
        ], $layanan->ringkasan($relawan));

        app(Keuangan::class)->batalkan($transaksiSatu, 'Pembatalan uji', $this->bendahara);

        $this->assertSame([
            'hak_diterima' => 2_500,
            'dicairkan' => 3_000,
            'sisa' => -500,
            'menunggu_konfirmasi' => 1,
            'pengajuan_menunggu' => 1_000,
        ], $layanan->ringkasan($relawan));
    }

    public function test_nomor_dari_ekor(): void
    {
        $this->assertSame('pembangunan', RelawanLayanan::KODE_DANA);
        $this->assertNull(RelawanLayanan::nomorDariEkor(0));
        $this->assertNull(RelawanLayanan::nomorDariEkor(-103));
        $this->assertNull(RelawanLayanan::nomorDariEkor(100_000));
        $this->assertSame(1, RelawanLayanan::nomorDariEkor(1));
        $this->assertSame(3, RelawanLayanan::nomorDariEkor(100_003));
        $this->assertSame(999, RelawanLayanan::nomorDariEkor(1_999));
    }

    public function test_bisa_dicatat_memeriksa_jenis_dana_pembatalan_dan_pencatatan(): void
    {
        Setting::put('relawan.aktif', true);

        $layanan = app(RelawanLayanan::class);
        $relawan = $this->daftarkanRelawan($this->jamaahSatu);

        $pemasukanPembangunan = $this->buatTransaksi('pembangunan', 100_001);
        $this->assertTrue(RelawanLayanan::bisaDicatat($pemasukanPembangunan));

        // Tidak bergantung pada status program aktif/nonaktif.
        Setting::put('relawan.aktif', false);
        $this->assertTrue(RelawanLayanan::bisaDicatat($pemasukanPembangunan));
        Setting::put('relawan.aktif', true);

        $operasional = $this->buatTransaksi('operasional', 100_001);
        $this->assertFalse(RelawanLayanan::bisaDicatat($operasional));

        $pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $saldoAwal = app(Keuangan::class)->saldoAwal(
            $pembangunan->id,
            $this->rekeningUji()->id,
            500_001,
            '2026-11-29',
            $this->bendahara,
        );
        $this->assertFalse(RelawanLayanan::bisaDicatat($saldoAwal));

        $pengeluaran = $this->buatTransaksi('pembangunan', 100_001, JenisKategori::Pengeluaran);
        $this->assertFalse(RelawanLayanan::bisaDicatat($pengeluaran));

        $dibatalkan = $this->buatTransaksi('pembangunan', 100_001);
        app(Keuangan::class)->batalkan($dibatalkan, 'Salah catat uji', $this->bendahara);
        $this->assertFalse(RelawanLayanan::bisaDicatat($dibatalkan));

        $layanan->catatUntuk($pemasukanPembangunan, $relawan, JalurSumbangan::Transfer, $this->bendahara);
        $this->assertFalse(RelawanLayanan::bisaDicatat($pemasukanPembangunan));
    }

    public function test_opsi_relawan_aktif_urut_nomor_dan_nama_lengkap(): void
    {
        $this->assertSame([], RelawanLayanan::opsiRelawanAktif());

        $userSepuluh = User::factory()->tanpaDataDiri()->create(['name' => 'Google Relawan Sepuluh']);
        Jamaah::factory()->create([
            'user_id' => $userSepuluh->id,
            'nama' => 'Relawan Sepuluh Lengkap',
        ]);
        $relawanSepuluh = Relawan::create([
            'nomor' => 10,
            'user_id' => $userSepuluh->id,
            'aktif' => true,
            'diverifikasi_at' => now('Asia/Jakarta'),
        ]);

        $relawanNonaktif = Relawan::create([
            'nomor' => 5,
            'user_id' => $this->jamaahSatu->id,
            'aktif' => false,
            'diverifikasi_at' => now('Asia/Jakarta'),
        ]);

        $relawanDua = Relawan::create([
            'nomor' => 2,
            'user_id' => $this->jamaahDua->id,
            'aktif' => true,
            'diverifikasi_at' => now('Asia/Jakarta'),
        ]);

        $opsi = RelawanLayanan::opsiRelawanAktif();

        $this->assertSame([
            $relawanDua->id => "002 \u{2013} Jamaah Dua Uji",
            $relawanSepuluh->id => "010 \u{2013} Relawan Sepuluh Lengkap",
        ], $opsi);
        $this->assertArrayNotHasKey($relawanNonaktif->id, $opsi);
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

    private function buatTransaksi(
        string $kodeDana,
        int $nominal,
        JenisKategori $jenisKategori = JenisKategori::Pemasukan,
    ): Transaksi {
        $dana = Dana::query()->where('kode', $kodeDana)->firstOrFail();
        $rekening = $this->rekeningUji();
        $namaKategori = $jenisKategori === JenisKategori::Pemasukan ? 'Pemasukan Umum' : 'Pengeluaran Uji';
        $kategori = $this->kategori($namaKategori, $jenisKategori);

        return app(Keuangan::class)->catat([
            'tanggal' => '2026-11-29',
            'kategori_id' => $kategori->id,
            'dana_id' => $dana->id,
            'rekening_id' => $rekening->id,
            'nominal' => $nominal,
        ], $this->bendahara);
    }

    private function rekeningUji(): Rekening
    {
        return Rekening::query()->firstOrCreate(
            ['nama' => 'BSI Uji'],
            ['jenis' => JenisRekening::Bank, 'nomor' => '7000000001'],
        );
    }
}

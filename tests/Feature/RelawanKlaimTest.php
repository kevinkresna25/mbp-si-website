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
use App\Models\KlaimRelawan;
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
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RelawanKlaimTest extends TestCase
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

    public function test_ajukan_klaim_valid(): void
    {
        $layanan = app(RelawanLayanan::class);
        $relawan = $this->daftarkanRelawan($this->jamaahSatu);

        $klaim = $layanan->ajukanKlaim(
            $relawan,
            '2026-11-26',
            250_000,
            'bukti-relawan/buktiTransfer01.jpg',
            '  Transfer dari kenalan blok C  ',
            $this->jamaahSatu,
        );

        $this->assertSame($relawan->id, $klaim->relawan_id);
        $this->assertSame('2026-11-26', $klaim->tanggal->format('Y-m-d'));
        $this->assertSame(250_000, $klaim->nominal);
        $this->assertSame('bukti-relawan/buktiTransfer01.jpg', $klaim->bukti);
        $this->assertSame('Transfer dari kenalan blok C', $klaim->catatan);
        $this->assertSame(StatusPengajuan::Menunggu, $klaim->status);
        $this->assertNull($klaim->sumbangan_relawan_id);
        $this->assertNull($klaim->alasan_tolak);
        $this->assertNull($klaim->diputuskan_oleh);
        $this->assertNull($klaim->diputuskan_at);

        // Semua ekstensi yang diizinkan diterima, dan catatan kosong dinormalkan ke null.
        foreach (['jpeg', 'png', 'webp', 'pdf'] as $index => $ext) {
            $klaimLain = $layanan->ajukanKlaim(
                $relawan,
                '2026-11-29',
                100_000 + $index,
                "bukti-relawan/berkas{$index}.{$ext}",
                $index % 2 === 0 ? null : '   ',
                $this->jamaahSatu,
            );

            $this->assertNull($klaimLain->catatan);
        }

        // Batas tepat 500 karakter catatan diterima.
        $relawanDua = $this->daftarkanRelawan($this->jamaahDua);
        $catatanMaks = str_repeat('a', 500);
        $klaimMaks = $layanan->ajukanKlaim(
            $relawanDua,
            '2026-11-29',
            50_000,
            'bukti-relawan/maks500.png',
            $catatanMaks,
            $this->jamaahDua,
        );
        $this->assertSame($catatanMaks, $klaimMaks->catatan);
    }

    public function test_klaim_menunggu_dibatasi_lima(): void
    {
        $layanan = app(RelawanLayanan::class);
        $relawanSatu = $this->daftarkanRelawan($this->jamaahSatu);
        $relawanDua = $this->daftarkanRelawan($this->jamaahDua);

        $klaimPertama = null;
        $klaimKedua = null;

        for ($i = 1; $i <= 5; $i++) {
            $klaim = $layanan->ajukanKlaim(
                $relawanSatu,
                '2026-11-29',
                100_000 + $i,
                "bukti-relawan/antre0{$i}.jpg",
                null,
                $this->jamaahSatu,
            );

            if ($i === 1) {
                $klaimPertama = $klaim;
            } elseif ($i === 2) {
                $klaimKedua = $klaim;
            }
        }

        $this->assertSame(5, KlaimRelawan::query()->where('relawan_id', $relawanSatu->id)->count());

        try {
            $layanan->ajukanKlaim(
                $relawanSatu,
                '2026-11-29',
                100_006,
                'bukti-relawan/antre06.jpg',
                null,
                $this->jamaahSatu,
            );
            $this->fail('Klaim ke-6 yang masih menunggu seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Masih ada 5 klaim yang menunggu keputusan Bendahara.', $e->getMessage());
        }

        $this->assertSame(5, KlaimRelawan::query()->where('relawan_id', $relawanSatu->id)->count());

        // Batas berlaku per relawan, bukan lintas relawan.
        $klaimRelawanDua = $layanan->ajukanKlaim(
            $relawanDua,
            '2026-11-29',
            150_000,
            'bukti-relawan/relawanDua01.jpg',
            null,
            $this->jamaahDua,
        );
        $this->assertSame($relawanDua->id, $klaimRelawanDua->relawan_id);

        // Setelah salah satu klaim ditolak, relawan bisa mengajukan klaim baru hingga 5 Menunggu lagi.
        $layanan->tolakKlaim($klaimPertama, 'Bukti kurang jelas', $this->bendahara);

        $klaimKeenam = $layanan->ajukanKlaim(
            $relawanSatu,
            '2026-11-29',
            100_007,
            'bukti-relawan/antre07.jpg',
            null,
            $this->jamaahSatu,
        );
        $this->assertSame(StatusPengajuan::Menunggu, $klaimKeenam->status);

        try {
            $layanan->ajukanKlaim(
                $relawanSatu,
                '2026-11-29',
                100_008,
                'bukti-relawan/antre08.jpg',
                null,
                $this->jamaahSatu,
            );
            $this->fail('Klaim menunggu ke-6 setelah penolakan seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Masih ada 5 klaim yang menunggu keputusan Bendahara.', $e->getMessage());
        }

        // Setelah salah satu klaim disetujui, ruang klaim Menunggu terbuka kembali.
        $transaksi = $this->buatTransaksi('pembangunan', 100_002, '2026-11-29');
        $layanan->setujuiKlaim($klaimKedua, $transaksi, $this->bendahara);

        $klaimKetujuh = $layanan->ajukanKlaim(
            $relawanSatu,
            '2026-11-29',
            100_009,
            'bukti-relawan/antre09.jpg',
            null,
            $this->jamaahSatu,
        );
        $this->assertSame(StatusPengajuan::Menunggu, $klaimKetujuh->status);
    }

    public function test_ajukan_klaim_tanggal_masa_depan_atau_bukti_salah_ditolak(): void
    {
        $layanan = app(RelawanLayanan::class);
        $relawan = $this->daftarkanRelawan($this->jamaahSatu);

        foreach (['2026-02-30', 'besok', '2026-11-2', '2026-11-30'] as $tanggalSalah) {
            try {
                $layanan->ajukanKlaim(
                    $relawan,
                    $tanggalSalah,
                    100_000,
                    'bukti-relawan/valid01.jpg',
                    null,
                    $this->jamaahSatu,
                );
                $this->fail("Tanggal '{$tanggalSalah}' seharusnya ditolak.");
            } catch (RelawanException) {
            }
        }

        $buktiPalsu = [
            'livewire-tmp/x.jpg',
            'bukti-donasi/x.jpg',
            'bukti-relawan/../x.jpg',
            'bukti-relawan/sub/x.jpg',
            'bukti-relawan/x.php',
            'bukti-relawan/x.JPG',
            "bukti-relawan/abc123.jpg\n",
            '',
            'bukti-relawan/'.str_repeat('a', 101).'.jpg',
        ];

        foreach ($buktiPalsu as $path) {
            try {
                $layanan->ajukanKlaim(
                    $relawan,
                    '2026-11-29',
                    100_000,
                    $path,
                    null,
                    $this->jamaahSatu,
                );
                $this->fail("Path '{$path}' seharusnya ditolak.");
            } catch (RelawanException $e) {
                $this->assertSame('Berkas bukti tidak valid.', $e->getMessage());
            }
        }

        foreach ([0, -1_000] as $nominalSalah) {
            try {
                $layanan->ajukanKlaim(
                    $relawan,
                    '2026-11-29',
                    $nominalSalah,
                    'bukti-relawan/valid02.jpg',
                    null,
                    $this->jamaahSatu,
                );
                $this->fail("Nominal {$nominalSalah} seharusnya ditolak.");
            } catch (RelawanException) {
            }
        }

        try {
            $layanan->ajukanKlaim(
                $relawan,
                '2026-11-29',
                100_000,
                'bukti-relawan/valid03.jpg',
                str_repeat('a', 501),
                $this->jamaahSatu,
            );
            $this->fail('Catatan lebih dari 500 karakter seharusnya ditolak.');
        } catch (RelawanException) {
        }

        $this->assertSame(0, KlaimRelawan::query()->count());
    }

    public function test_ajukan_klaim_ditolak_bila_bukan_pemilik_program_mati_atau_nonaktif(): void
    {
        $layanan = app(RelawanLayanan::class);
        $relawanSatu = $this->daftarkanRelawan($this->jamaahSatu);
        $this->daftarkanRelawan($this->jamaahDua);

        foreach ([$this->jamaahDua, $this->bendahara, $this->stafKeuangan, $this->jamaahBiasa] as $pelaku) {
            try {
                $layanan->ajukanKlaim(
                    $relawanSatu,
                    '2026-11-29',
                    100_000,
                    'bukti-relawan/oranglain.jpg',
                    null,
                    $pelaku,
                );
                $this->fail('Selain relawan pemilik seharusnya ditolak.');
            } catch (AuthorizationException) {
            }
        }

        Setting::put('relawan.aktif', false);

        try {
            $layanan->ajukanKlaim(
                $relawanSatu,
                '2026-11-29',
                100_000,
                'bukti-relawan/programmati.jpg',
                null,
                $this->jamaahSatu,
            );
            $this->fail('Klaim saat program mati seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Program relawan sedang tidak aktif.', $e->getMessage());
        }

        Setting::put('relawan.aktif', true);
        $layanan->aturAktif($relawanSatu, false, $this->bendahara);

        try {
            $layanan->ajukanKlaim(
                $relawanSatu,
                '2026-11-29',
                100_000,
                'bukti-relawan/nonaktif.jpg',
                null,
                $this->jamaahSatu,
            );
            $this->fail('Klaim relawan nonaktif seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Relawan ini sudah nonaktif.', $e->getMessage());
        }

        $this->assertSame(0, KlaimRelawan::query()->count());
    }

    public function test_kandidat_klaim(): void
    {
        $layanan = app(RelawanLayanan::class);
        $relawanSatu = $this->daftarkanRelawan($this->jamaahSatu);
        $relawanDua = $this->daftarkanRelawan($this->jamaahDua);

        $klaim = $layanan->ajukanKlaim(
            $relawanSatu,
            '2026-11-20',
            250_000,
            'bukti-relawan/klaim01.jpg',
            null,
            $this->jamaahSatu,
        );

        $cocokTigaHariSebelum = $this->buatTransaksi('pembangunan', 250_000, '2026-11-17');
        $cocokHariSama = $this->buatTransaksi('pembangunan', 250_000, '2026-11-20');
        $cocokTujuhHariSesudah = $this->buatTransaksi('pembangunan', 250_000, '2026-11-27');

        // Bukan kandidat: nominal beda, Dana lain, lebih dari 7 hari, pengeluaran, non-biasa, dibatalkan, sudah tercatat.
        $this->buatTransaksi('pembangunan', 250_001, '2026-11-20');
        $this->buatTransaksi('operasional', 250_000, '2026-11-20');
        $this->buatTransaksi('pembangunan', 250_000, '2026-11-12');
        $this->buatTransaksi('pembangunan', 250_000, '2026-11-28');
        $this->buatTransaksi('pembangunan', 50_000, '2026-11-20', JenisKategori::Pengeluaran);

        $pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $rekening = $this->rekeningUji();
        $kasTunai = Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
        $keuangan = app(Keuangan::class);

        $keuangan->saldoAwal($pembangunan->id, $rekening->id, 250_000, '2026-11-20', $this->bendahara);
        $keuangan->pindahDana($operasional->id, $pembangunan->id, $rekening->id, 250_000, '2026-11-20', 'Talangan', $this->bendahara);
        $keuangan->transfer($pembangunan->id, $rekening->id, $kasTunai->id, 250_000, '2026-11-20', 'Setor', $this->bendahara);

        $dibatalkan = $this->buatTransaksi('pembangunan', 250_000, '2026-11-20');
        $keuangan->batalkan($dibatalkan, 'Salah catat uji', $this->bendahara);

        $sudahTercatat = $this->buatTransaksi('pembangunan', 250_000, '2026-11-20');
        $layanan->catatUntuk($sudahTercatat, $relawanDua, JalurSumbangan::Transfer, $this->bendahara);

        $kandidatIds = $layanan->kandidatKlaim($klaim)->pluck('id')->all();

        $this->assertSame([
            $cocokHariSama->id,
            $cocokTigaHariSebelum->id,
            $cocokTujuhHariSesudah->id,
        ], $kandidatIds);
    }

    public function test_setujui_klaim_membuat_sumbangan_diterima(): void
    {
        $layanan = app(RelawanLayanan::class);
        $relawan = $this->daftarkanRelawan($this->jamaahSatu);

        $klaim = $layanan->ajukanKlaim(
            $relawan,
            '2026-11-26',
            200_000,
            'bukti-relawan/setuju01.pdf',
            null,
            $this->jamaahSatu,
        );

        $transaksi = $this->buatTransaksi('pembangunan', 200_000, '2026-11-26');
        $sumbangan = $layanan->setujuiKlaim($klaim, $transaksi, $this->bendahara);

        $this->assertSame($relawan->id, $sumbangan->relawan_id);
        $this->assertSame($transaksi->id, $sumbangan->transaksi_id);
        $this->assertSame(200_000, $sumbangan->nominal);
        $this->assertSame(10_000, $sumbangan->hak);
        $this->assertSame(JalurSumbangan::Klaim, $sumbangan->jalur);
        $this->assertSame(StatusSumbanganRelawan::Diterima, $sumbangan->status);
        $this->assertSame($this->bendahara->id, $sumbangan->dicatat_oleh);
        $this->assertNotNull($sumbangan->dijawab_at);
        $this->assertTrue($sumbangan->dijawab_at->equalTo(now('Asia/Jakarta')));

        $klaim->refresh();
        $this->assertSame(StatusPengajuan::Disetujui, $klaim->status);
        $this->assertSame($sumbangan->id, $klaim->sumbangan_relawan_id);
        $this->assertSame($this->bendahara->id, $klaim->diputuskan_oleh);
        $this->assertNotNull($klaim->diputuskan_at);
        $this->assertTrue($klaim->diputuskan_at->equalTo(now('Asia/Jakarta')));

        $this->assertSame([
            'hak_diterima' => 10_000,
            'dicairkan' => 0,
            'sisa' => 10_000,
            'menunggu_konfirmasi' => 0,
            'pengajuan_menunggu' => 0,
        ], $layanan->ringkasan($relawan));

        // Memutuskan ulang klaim yang sudah disetujui ditolak.
        $transaksiLain = $this->buatTransaksi('pembangunan', 200_000, '2026-11-26');
        try {
            $layanan->setujuiKlaim($klaim, $transaksiLain, $this->bendahara);
            $this->fail('Klaim yang sudah disetujui seharusnya tidak bisa disetujui ulang.');
        } catch (RelawanException) {
        }

        try {
            $layanan->tolakKlaim($klaim, 'Terlambat ditolak', $this->bendahara);
            $this->fail('Klaim yang sudah disetujui seharusnya tidak bisa ditolak.');
        } catch (RelawanException) {
        }
    }

    public function test_setujui_klaim_transaksi_tidak_cocok_ditolak(): void
    {
        $layanan = app(RelawanLayanan::class);
        $relawanSatu = $this->daftarkanRelawan($this->jamaahSatu);
        $relawanDua = $this->daftarkanRelawan($this->jamaahDua);

        $klaim = $layanan->ajukanKlaim(
            $relawanSatu,
            '2026-11-20',
            200_000,
            'bukti-relawan/cocok01.jpg',
            null,
            $this->jamaahSatu,
        );

        $nominalBeda = $this->buatTransaksi('pembangunan', 200_001, '2026-11-20');
        $danaLain = $this->buatTransaksi('operasional', 200_000, '2026-11-20');
        $delapanHari = $this->buatTransaksi('pembangunan', 200_000, '2026-11-12');
        $dibatalkan = $this->buatTransaksi('pembangunan', 200_000, '2026-11-20');
        app(Keuangan::class)->batalkan($dibatalkan, 'Salah catat', $this->bendahara);

        $sudahTercatat = $this->buatTransaksi('pembangunan', 200_000, '2026-11-20');
        $layanan->catatUntuk($sudahTercatat, $relawanDua, JalurSumbangan::Transfer, $this->bendahara);

        foreach ([$nominalBeda, $danaLain, $delapanHari, $dibatalkan, $sudahTercatat] as $transaksiSalah) {
            try {
                $layanan->setujuiKlaim($klaim, $transaksiSalah, $this->bendahara);
                $this->fail("Transaksi #{$transaksiSalah->id} seharusnya tidak cocok dengan klaim.");
            } catch (RelawanException $e) {
                $this->assertSame('Transaksi ini tidak cocok dengan klaim.', $e->getMessage());
            }
        }

        $klaim->refresh();
        $this->assertSame(StatusPengajuan::Menunggu, $klaim->status);
        $this->assertNull($klaim->sumbangan_relawan_id);
    }

    public function test_setujui_klaim_ditolak_saat_program_mati_atau_relawan_nonaktif(): void
    {
        $layanan = app(RelawanLayanan::class);
        $relawan = $this->daftarkanRelawan($this->jamaahSatu);

        $klaim = $layanan->ajukanKlaim(
            $relawan,
            '2026-11-26',
            200_000,
            'bukti-relawan/klaimNonaktif01.jpg',
            null,
            $this->jamaahSatu,
        );
        $transaksi = $this->buatTransaksi('pembangunan', 200_000, '2026-11-26');

        Setting::put('relawan.aktif', false);

        try {
            $layanan->setujuiKlaim($klaim, $transaksi, $this->bendahara);
            $this->fail('Persetujuan klaim saat program mati seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Program relawan sedang tidak aktif.', $e->getMessage());
        }

        Setting::put('relawan.aktif', true);
        $layanan->aturAktif($relawan, false, $this->bendahara);

        try {
            $layanan->setujuiKlaim($klaim, $transaksi, $this->bendahara);
            $this->fail('Persetujuan klaim untuk relawan nonaktif seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Relawan ini sudah nonaktif.', $e->getMessage());
        }

        $klaim->refresh();
        $this->assertSame(StatusPengajuan::Menunggu, $klaim->status);
        $this->assertNull($klaim->sumbangan_relawan_id);
        $this->assertNull($klaim->diputuskan_oleh);
        $this->assertNull($klaim->diputuskan_at);
        $this->assertSame(0, SumbanganRelawan::query()->count());
    }

    public function test_tolak_dan_otorisasi_keputusan_klaim(): void
    {
        $layanan = app(RelawanLayanan::class);
        $relawan = $this->daftarkanRelawan($this->jamaahSatu);

        $klaim = $layanan->ajukanKlaim(
            $relawan,
            '2026-11-28',
            150_000,
            'bukti-relawan/tolak01.jpg',
            null,
            $this->jamaahSatu,
        );
        $transaksi = $this->buatTransaksi('pembangunan', 150_000, '2026-11-28');

        foreach ([$this->jamaahSatu, $this->stafKeuangan, $this->pimpinan, $this->jamaahBiasa] as $pelaku) {
            try {
                $layanan->setujuiKlaim($klaim, $transaksi, $pelaku);
                $this->fail('Selain Bendahara seharusnya ditolak saat menyetujui klaim.');
            } catch (AuthorizationException) {
            }

            try {
                $layanan->tolakKlaim($klaim, 'Alasan sah', $pelaku);
                $this->fail('Selain Bendahara seharusnya ditolak saat menolak klaim.');
            } catch (AuthorizationException) {
            }
        }

        foreach (['', '   ', 'ab', '  ab  ', str_repeat('a', 256)] as $alasanSalah) {
            try {
                $layanan->tolakKlaim($klaim, $alasanSalah, $this->bendahara);
                $this->fail('Alasan penolakan tidak valid seharusnya ditolak.');
            } catch (RelawanException) {
            }
        }

        $layanan->tolakKlaim($klaim, '  Bukti tidak terbaca  ', $this->bendahara);

        $klaim->refresh();
        $this->assertSame(StatusPengajuan::Ditolak, $klaim->status);
        $this->assertSame('Bukti tidak terbaca', $klaim->alasan_tolak);
        $this->assertNull($klaim->sumbangan_relawan_id);
        $this->assertSame($this->bendahara->id, $klaim->diputuskan_oleh);
        $this->assertTrue($klaim->diputuskan_at->equalTo(now('Asia/Jakarta')));

        try {
            $layanan->setujuiKlaim($klaim, $transaksi, $this->bendahara);
            $this->fail('Klaim yang sudah ditolak seharusnya tidak bisa disetujui.');
        } catch (RelawanException) {
        }

        try {
            $layanan->tolakKlaim($klaim, 'Alasan ulang', $this->bendahara);
            $this->fail('Klaim yang sudah ditolak seharusnya tidak bisa ditolak ulang.');
        } catch (RelawanException) {
        }

        $klaimBatasTiga = $layanan->ajukanKlaim($relawan, '2026-11-28', 10_000, 'bukti-relawan/tolak02.jpg', null, $this->jamaahSatu);
        $layanan->tolakKlaim($klaimBatasTiga, 'abc', $this->bendahara);
        $this->assertSame('abc', $klaimBatasTiga->fresh()->alasan_tolak);

        $klaimBatasMaks = $layanan->ajukanKlaim($relawan, '2026-11-28', 10_000, 'bukti-relawan/tolak03.jpg', null, $this->jamaahSatu);
        $alasanMaks = str_repeat('a', 255);
        $layanan->tolakKlaim($klaimBatasMaks, $alasanMaks, $this->bendahara);
        $this->assertSame($alasanMaks, $klaimBatasMaks->fresh()->alasan_tolak);
    }

    public function test_bukti_klaim_hanya_untuk_pemilik_dan_keuangan(): void
    {
        Storage::fake('local');

        $layanan = app(RelawanLayanan::class);
        $relawanSatu = $this->daftarkanRelawan($this->jamaahSatu);
        $this->daftarkanRelawan($this->jamaahDua);

        Storage::disk('local')->put('bukti-relawan/bukti01.jpg', 'isi-bukti-uji');

        $klaim = $layanan->ajukanKlaim(
            $relawanSatu,
            '2026-11-29',
            150_000,
            'bukti-relawan/bukti01.jpg',
            null,
            $this->jamaahSatu,
        );

        $admin = User::factory()->withRoles(Role::Admin)->create(['name' => 'Admin Uji']);

        $this->assertTrue(Gate::forUser($this->jamaahSatu)->allows('view', $klaim));
        $this->assertTrue(Gate::forUser($this->bendahara)->allows('view', $klaim));
        $this->assertTrue(Gate::forUser($this->stafKeuangan)->allows('view', $klaim));
        $this->assertTrue(Gate::forUser($this->pimpinan)->allows('view', $klaim));
        $this->assertFalse(Gate::forUser($this->jamaahDua)->allows('view', $klaim));
        $this->assertFalse(Gate::forUser($this->jamaahBiasa)->allows('view', $klaim));
        $this->assertFalse(Gate::forUser($admin)->allows('view', $klaim));

        $this->get(route('relawan.bukti', $klaim))
            ->assertRedirect(route('login'));

        foreach ([$this->jamaahSatu, $this->bendahara, $this->stafKeuangan, $this->pimpinan] as $diizinkan) {
            $this->actingAs($diizinkan)
                ->get(route('relawan.bukti', $klaim))
                ->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff');
        }

        foreach ([$this->jamaahDua, $this->jamaahBiasa, $admin] as $ditolak) {
            $this->actingAs($ditolak)
                ->get(route('relawan.bukti', $klaim))
                ->assertForbidden();
        }

        // Berkas hilang atau path di luar folder bukti-relawan mengembalikan 404.
        $klaimHilang = $layanan->ajukanKlaim(
            $relawanSatu,
            '2026-11-29',
            100_000,
            'bukti-relawan/hilang999.jpg',
            null,
            $this->jamaahSatu,
        );
        $this->actingAs($this->bendahara)
            ->get(route('relawan.bukti', $klaimHilang))
            ->assertNotFound();

        Storage::disk('local')->put('kanal-qris/bukan-bukti.jpg', 'rahasia');
        $klaimPathLuar = KlaimRelawan::create([
            'relawan_id' => $relawanSatu->id,
            'tanggal' => '2026-11-29',
            'nominal' => 100_000,
            'bukti' => 'kanal-qris/bukan-bukti.jpg',
            'status' => StatusPengajuan::Menunggu,
        ]);
        $this->actingAs($this->bendahara)
            ->get(route('relawan.bukti', $klaimPathLuar))
            ->assertNotFound();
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
        string $tanggal,
        JenisKategori $jenisKategori = JenisKategori::Pemasukan,
    ): Transaksi {
        $dana = Dana::query()->where('kode', $kodeDana)->firstOrFail();
        $rekening = $this->rekeningUji();
        $namaKategori = $jenisKategori === JenisKategori::Pemasukan ? 'Pemasukan Umum' : 'Pengeluaran Uji';
        $kategori = $this->kategori($namaKategori, $jenisKategori);

        return app(Keuangan::class)->catat([
            'tanggal' => $tanggal,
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

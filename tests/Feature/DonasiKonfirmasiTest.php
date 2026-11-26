<?php

namespace Tests\Feature;

use App\Enums\JenisKategori;
use App\Enums\JenisKelamin;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Enums\StatusKonfirmasi;
use App\Exceptions\DonasiException;
use App\Exceptions\KeuanganException;
use App\Models\Dana;
use App\Models\Jamaah;
use App\Models\Kampanye;
use App\Models\KanalDonasi;
use App\Models\Kategori;
use App\Models\KonfirmasiDonasi;
use App\Models\Rekening;
use App\Models\Transaksi;
use App\Models\TutupBuku;
use App\Models\User;
use App\Support\Donasi;
use App\Support\Keuangan;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class DonasiKonfirmasiTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private User $stafKeuangan;

    private User $pimpinan;

    private User $jamaahA;

    private User $jamaahB;

    private Dana $pembangunan;

    private Dana $operasional;

    private Rekening $bsi;

    private Rekening $kasTunai;

    private Kategori $infaqTransfer;

    private Kategori $renovasi;

    private KanalDonasi $kanal;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-24 10:00:00');

        $this->bendahara = User::factory()->withRoles(Role::Bendahara)->create();
        $this->stafKeuangan = User::factory()->withRoles(Role::StafKeuangan)->create();
        $this->pimpinan = User::factory()->withRoles(Role::Pimpinan)->create();
        $this->jamaahA = User::factory()->create();
        $this->jamaahB = User::factory()->create();

        $this->pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $this->operasional = Dana::query()->where('kode', 'operasional')->firstOrFail();
        $this->kasTunai = Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
        $this->bsi = Rekening::create([
            'nama' => 'BSI Masjid',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001234567',
        ]);
        $this->infaqTransfer = $this->kategori('Infaq Transfer');
        $this->renovasi = $this->kategori('Pembangunan dan Renovasi', JenisKategori::Pengeluaran);

        $this->kanal = KanalDonasi::create([
            'nama' => 'Infaq Pembangunan',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'aktif' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_jamaah_mengirim_konfirmasi(): void
    {
        $donasi = app(Donasi::class);

        $konfirmasi = $donasi->kirim([
            'kanal_donasi_id' => $this->kanal->id,
            'nominal' => 250_000,
            'tanggal_transfer' => '2026-11-23',
            'bukti' => 'bukti-donasi/abc123XYZ.jpg',
            'catatan' => 'Atas nama keluarga',
        ], $this->jamaahA);

        $this->assertSame($this->jamaahA->id, $konfirmasi->user_id);
        $this->assertSame($this->kanal->id, $konfirmasi->kanal_donasi_id);
        $this->assertSame(250_000, $konfirmasi->nominal);
        $this->assertSame('2026-11-23', $konfirmasi->tanggal_transfer->format('Y-m-d'));
        $this->assertSame('bukti-donasi/abc123XYZ.jpg', $konfirmasi->bukti);
        $this->assertSame('Atas nama keluarga', $konfirmasi->catatan);
        $this->assertSame(StatusKonfirmasi::Menunggu, $konfirmasi->status);

        $konfirmasiWebp = $donasi->kirim([
            'kanal_donasi_id' => $this->kanal->id,
            'nominal' => 100_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'bukti-donasi/file999.webp',
            'catatan' => null,
        ], $this->jamaahA);
        $this->assertNull($konfirmasiWebp->catatan);

        try {
            $donasi->kirim([
                'kanal_donasi_id' => $this->kanal->id,
                'nominal' => 100_000,
                'tanggal_transfer' => '2026-11-24',
                'bukti' => 'bukti-donasi/catatanpanjang.pdf',
                'catatan' => str_repeat('a', 501),
            ], $this->jamaahA);
            $this->fail('Catatan lebih dari 500 karakter seharusnya ditolak.');
        } catch (DonasiException $e) {
            $this->assertSame('Catatan paling banyak 500 karakter.', $e->getMessage());
        }

        $this->assertTrue(Gate::forUser($this->bendahara)->allows('viewAny', KonfirmasiDonasi::class));
        $this->assertTrue(Gate::forUser($this->pimpinan)->allows('viewAny', KonfirmasiDonasi::class));
        $this->assertFalse(Gate::forUser($this->stafKeuangan)->allows('viewAny', KonfirmasiDonasi::class));
        $this->assertFalse(Gate::forUser($this->jamaahA)->allows('viewAny', KonfirmasiDonasi::class));

        $this->assertTrue(Gate::forUser($this->jamaahA)->allows('view', $konfirmasi));
        $this->assertTrue(Gate::forUser($this->bendahara)->allows('view', $konfirmasi));
        $this->assertTrue(Gate::forUser($this->pimpinan)->allows('view', $konfirmasi));
        $this->assertFalse(Gate::forUser($this->jamaahB)->allows('view', $konfirmasi));
        $this->assertFalse(Gate::forUser($this->stafKeuangan)->allows('view', $konfirmasi));

        $this->assertFalse(Gate::forUser($this->bendahara)->allows('create', KonfirmasiDonasi::class));
        $this->assertFalse(Gate::forUser($this->bendahara)->allows('update', $konfirmasi));
        $this->assertFalse(Gate::forUser($this->bendahara)->allows('delete', $konfirmasi));
        $this->assertFalse(Gate::forUser($this->bendahara)->allows('deleteAny', KonfirmasiDonasi::class));
    }

    public function test_tanpa_data_diri_ditolak(): void
    {
        $tanpaDataDiri = User::factory()->tanpaDataDiri()->create();

        try {
            app(Donasi::class)->kirim([
                'kanal_donasi_id' => $this->kanal->id,
                'nominal' => 150_000,
                'tanggal_transfer' => '2026-11-24',
                'bukti' => 'bukti-donasi/bukti01.jpg',
                'catatan' => null,
            ], $tanpaDataDiri);
            $this->fail('User tanpa Data Diri seharusnya ditolak.');
        } catch (DonasiException $e) {
            $this->assertSame('Lengkapi Data Diri dulu.', $e->getMessage());
        }

        $this->assertSame(0, KonfirmasiDonasi::query()->count());
    }

    public function test_kirim_konfirmasi_butuh_data_diri_lengkap(): void
    {
        $kasusTidakLengkap = [
            ['no_wa' => null, 'jenis_kelamin' => JenisKelamin::LakiLaki, 'alamat' => 'Bukit Palma Blok C5/1'],
            ['no_wa' => '6281234567890', 'jenis_kelamin' => null, 'alamat' => 'Bukit Palma Blok C5/1'],
            ['no_wa' => '6281234567890', 'jenis_kelamin' => JenisKelamin::Perempuan, 'alamat' => null],
        ];

        foreach ($kasusTidakLengkap as $index => $atribut) {
            $user = User::factory()->tanpaDataDiri()->create();
            Jamaah::create([
                'user_id' => $user->id,
                'nama' => "Jamaah Tidak Lengkap {$index}",
                ...$atribut,
            ]);

            try {
                app(Donasi::class)->kirim([
                    'kanal_donasi_id' => $this->kanal->id,
                    'nominal' => 150_000,
                    'tanggal_transfer' => '2026-11-24',
                    'bukti' => "bukti-donasi/belumlengkap{$index}.jpg",
                    'catatan' => null,
                ], $user);
                $this->fail('User dengan Data Diri belum lengkap seharusnya ditolak.');
            } catch (DonasiException $e) {
                $this->assertSame('Lengkapi Data Diri dulu.', $e->getMessage());
            }
        }

        $this->assertSame(0, KonfirmasiDonasi::query()->count());

        // Pastikan pembaruan DB terdeteksi oleh query segar tanpa refresh relasi pada $user.
        $userDiperbarui = User::factory()->tanpaDataDiri()->create();
        $jamaah = Jamaah::create([
            'user_id' => $userDiperbarui->id,
            'nama' => 'Jamaah Akan Lengkap',
            'no_wa' => null,
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'alamat' => 'Bukit Palma Blok C5/2',
        ]);
        $userDiperbarui->load('jamaah');

        Jamaah::query()->whereKey($jamaah->id)->update(['no_wa' => '6281234567899']);

        $konfirmasi = app(Donasi::class)->kirim([
            'kanal_donasi_id' => $this->kanal->id,
            'nominal' => 150_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'bukti-donasi/sudahlengkap.jpg',
            'catatan' => null,
        ], $userDiperbarui);

        $this->assertSame(StatusKonfirmasi::Menunggu, $konfirmasi->status);
        $this->assertSame(1, KonfirmasiDonasi::query()->count());
    }

    public function test_kanal_nonaktif_ditolak(): void
    {
        $kanalNonaktif = KanalDonasi::create([
            'nama' => 'Kanal Lama',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'aktif' => false,
        ]);

        try {
            app(Donasi::class)->kirim([
                'kanal_donasi_id' => $kanalNonaktif->id,
                'nominal' => 100_000,
                'tanggal_transfer' => '2026-11-24',
                'bukti' => 'bukti-donasi/bukti02.png',
                'catatan' => null,
            ], $this->jamaahA);
            $this->fail('Kanal nonaktif seharusnya ditolak.');
        } catch (DonasiException $e) {
            $this->assertSame('Kanal Donasi ini sudah tidak dipakai.', $e->getMessage());
        }

        $this->assertSame(0, KonfirmasiDonasi::query()->count());
    }

    public function test_kanal_dengan_rekening_nonaktif_ditolak(): void
    {
        $rekeningNonaktif = Rekening::create([
            'nama' => 'BSI Ditutup',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7008889990',
            'aktif' => true,
        ]);

        $kanal = KanalDonasi::create([
            'nama' => 'Kanal Rekening Ditutup',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $rekeningNonaktif->id,
            'aktif' => true,
        ]);

        $rekeningNonaktif->update(['aktif' => false]);

        try {
            app(Donasi::class)->kirim([
                'kanal_donasi_id' => $kanal->id,
                'nominal' => 100_000,
                'tanggal_transfer' => '2026-11-24',
                'bukti' => 'bukti-donasi/bukti-rekening-nonaktif.png',
                'catatan' => null,
            ], $this->jamaahA);
            $this->fail('Kanal dengan Rekening nonaktif seharusnya ditolak.');
        } catch (DonasiException $e) {
            $this->assertSame('Kanal Donasi ini sudah tidak dipakai.', $e->getMessage());
        }

        $this->assertSame(0, KonfirmasiDonasi::query()->count());
    }

    public function test_nominal_dan_tanggal_divalidasi(): void
    {
        $donasi = app(Donasi::class);

        foreach ([0, -10_000] as $nominal) {
            try {
                $donasi->kirim([
                    'kanal_donasi_id' => $this->kanal->id,
                    'nominal' => $nominal,
                    'tanggal_transfer' => '2026-11-24',
                    'bukti' => 'bukti-donasi/a1.jpg',
                    'catatan' => null,
                ], $this->jamaahA);
                $this->fail("Nominal {$nominal} seharusnya ditolak.");
            } catch (DonasiException $e) {
                $this->assertSame('Nominal harus lebih dari 0.', $e->getMessage());
            }
        }

        try {
            $donasi->kirim([
                'kanal_donasi_id' => $this->kanal->id,
                'nominal' => 1_000_000_001,
                'tanggal_transfer' => '2026-11-24',
                'bukti' => 'bukti-donasi/a2.jpg',
                'catatan' => null,
            ], $this->jamaahA);
            $this->fail('Nominal di atas 1 miliar seharusnya ditolak.');
        } catch (DonasiException $e) {
            $this->assertSame('Nominal terlalu besar.', $e->getMessage());
        }

        foreach (['2026-02-30', 'besok', '2026-11-2'] as $tanggalTidakValid) {
            try {
                $donasi->kirim([
                    'kanal_donasi_id' => $this->kanal->id,
                    'nominal' => 50_000,
                    'tanggal_transfer' => $tanggalTidakValid,
                    'bukti' => 'bukti-donasi/a3.jpg',
                    'catatan' => null,
                ], $this->jamaahA);
                $this->fail("Tanggal '{$tanggalTidakValid}' seharusnya ditolak.");
            } catch (DonasiException $e) {
                $this->assertSame('Tanggal tidak valid.', $e->getMessage());
            }
        }

        try {
            $donasi->kirim([
                'kanal_donasi_id' => $this->kanal->id,
                'nominal' => 50_000,
                'tanggal_transfer' => '2026-11-25',
                'bukti' => 'bukti-donasi/a4.jpg',
                'catatan' => null,
            ], $this->jamaahA);
            $this->fail('Tanggal setelah hari ini seharusnya ditolak.');
        } catch (DonasiException $e) {
            $this->assertSame('Tanggal tidak boleh setelah hari ini.', $e->getMessage());
        }

        $maksimal = $donasi->kirim([
            'kanal_donasi_id' => $this->kanal->id,
            'nominal' => 1_000_000_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'bukti-donasi/max1.jpg',
            'catatan' => null,
        ], $this->jamaahA);

        $this->assertSame(1_000_000_000, $maksimal->nominal);
        $this->assertSame(1, KonfirmasiDonasi::query()->count());
    }

    public function test_path_bukti_palsu_ditolak(): void
    {
        $donasi = app(Donasi::class);

        $pathPalsu = [
            'livewire-tmp/x.jpg',
            'bukti-transaksi/a.jpg',
            'bukti-donasi/../x.jpg',
            'bukti-donasi/sub/x.jpg',
            'bukti-donasi/x.php',
            "bukti-donasi/abc123.jpg\n",
            '',
            'bukti-donasi/'.str_repeat('a', 101).'.jpg',
        ];

        foreach ($pathPalsu as $path) {
            try {
                $donasi->kirim([
                    'kanal_donasi_id' => $this->kanal->id,
                    'nominal' => 100_000,
                    'tanggal_transfer' => '2026-11-24',
                    'bukti' => $path,
                    'catatan' => null,
                ], $this->jamaahA);
                $this->fail("Path '{$path}' seharusnya ditolak.");
            } catch (DonasiException $e) {
                $this->assertSame('Berkas bukti tidak valid.', $e->getMessage());
            }
        }

        $this->assertSame(0, KonfirmasiDonasi::query()->count());
    }

    public function test_batas_lima_menunggu(): void
    {
        $donasi = app(Donasi::class);
        $daftar = [];

        for ($i = 1; $i <= 5; $i++) {
            $daftar[] = $donasi->kirim([
                'kanal_donasi_id' => $this->kanal->id,
                'nominal' => 50_000 * $i,
                'tanggal_transfer' => '2026-11-24',
                'bukti' => "bukti-donasi/kirim{$i}.jpg",
                'catatan' => null,
            ], $this->jamaahA);
        }

        try {
            $donasi->kirim([
                'kanal_donasi_id' => $this->kanal->id,
                'nominal' => 300_000,
                'tanggal_transfer' => '2026-11-24',
                'bukti' => 'bukti-donasi/kirim6.jpg',
                'catatan' => null,
            ], $this->jamaahA);
            $this->fail('Konfirmasi ke-6 saat masih 5 menunggu seharusnya ditolak.');
        } catch (DonasiException $e) {
            $this->assertSame(
                'Masih ada 5 konfirmasi yang menunggu diperiksa. Tunggu sampai Bendahara memeriksanya.',
                $e->getMessage(),
            );
        }

        $this->assertSame(5, KonfirmasiDonasi::query()->where('user_id', $this->jamaahA->id)->count());

        $donasi->tolak($daftar[0], 'Bukti buram', $this->bendahara);

        $keenam = $donasi->kirim([
            'kanal_donasi_id' => $this->kanal->id,
            'nominal' => 300_000,
            'tanggal_transfer' => '2026-11-24',
            'bukti' => 'bukti-donasi/kirim6.jpg',
            'catatan' => null,
        ], $this->jamaahA);

        $this->assertSame(StatusKonfirmasi::Menunggu, $keenam->status);
    }

    public function test_jamaah_membatalkan_miliknya(): void
    {
        $donasi = app(Donasi::class);
        $konfirmasi = $this->buatKonfirmasi($this->jamaahA);

        $this->assertTrue(Gate::forUser($this->jamaahA)->allows('batalkan', $konfirmasi));

        $donasi->batalkan($konfirmasi, $this->jamaahA);

        $this->assertSame(StatusKonfirmasi::Dibatalkan, $konfirmasi->status);
        $this->assertSame(StatusKonfirmasi::Dibatalkan, $konfirmasi->fresh()->status);
        $this->assertFalse(Gate::forUser($this->jamaahA)->allows('batalkan', $konfirmasi));

        try {
            $donasi->batalkan($konfirmasi, $this->jamaahA);
            $this->fail('Membatalkan konfirmasi yang sudah dibatalkan seharusnya ditolak.');
        } catch (DonasiException $e) {
            $this->assertSame('Konfirmasi ini sudah diperiksa atau dibatalkan.', $e->getMessage());
        }
    }

    public function test_jamaah_tidak_bisa_membatalkan_milik_orang_lain(): void
    {
        $konfirmasi = $this->buatKonfirmasi($this->jamaahA);

        $this->assertFalse(Gate::forUser($this->jamaahB)->allows('batalkan', $konfirmasi));
        $this->assertFalse(Gate::forUser($this->bendahara)->allows('batalkan', $konfirmasi));

        try {
            app(Donasi::class)->batalkan($konfirmasi, $this->jamaahB);
            $this->fail('Jamaah lain seharusnya tidak bisa membatalkan.');
        } catch (AuthorizationException) {
        }

        $this->assertSame(StatusKonfirmasi::Menunggu, $konfirmasi->fresh()->status);
    }

    public function test_tidak_bisa_membatalkan_yang_sudah_diterima(): void
    {
        $donasi = app(Donasi::class);
        $konfirmasi = $this->buatKonfirmasi($this->jamaahA);

        $donasi->terima($konfirmasi, [
            'tanggal' => '2026-11-24',
            'nominal' => $konfirmasi->nominal,
            'kategori_id' => $this->infaqTransfer->id,
        ], $this->bendahara);

        $this->assertFalse(Gate::forUser($this->jamaahA)->allows('batalkan', $konfirmasi->fresh()));

        try {
            $donasi->batalkan($konfirmasi->fresh(), $this->jamaahA);
            $this->fail('Konfirmasi yang sudah diterima seharusnya tidak bisa dibatalkan.');
        } catch (DonasiException $e) {
            $this->assertSame('Konfirmasi ini sudah diperiksa atau dibatalkan.', $e->getMessage());
        }

        $this->assertSame(StatusKonfirmasi::Diterima, $konfirmasi->fresh()->status);
    }

    public function test_bendahara_menerima_membuat_transaksi(): void
    {
        $kampanye = Kampanye::create([
            'judul' => 'Atap dan Menara',
            'dana_id' => $this->pembangunan->id,
            'target' => 450_000_000,
            'terkumpul_awal' => 1_000_000,
            'mulai' => '2026-11-01',
        ]);

        $donasi = app(Donasi::class);
        $konfirmasi = $donasi->kirim([
            'kanal_donasi_id' => $this->kanal->id,
            'nominal' => 250_000,
            'tanggal_transfer' => '2026-11-20',
            'bukti' => 'bukti-donasi/terima01.webp',
            'catatan' => 'Mohon doa',
        ], $this->jamaahA);

        $transaksi = $donasi->terima($konfirmasi, [
            'tanggal' => '2026-11-21',
            'nominal' => 255_000,
            'kategori_id' => $this->infaqTransfer->id,
        ], $this->bendahara);

        $this->assertSame($this->pembangunan->id, $transaksi->dana_id);
        $this->assertSame($this->bsi->id, $transaksi->rekening_id);
        $this->assertSame($this->infaqTransfer->id, $transaksi->kategori_id);
        $this->assertSame(255_000, $transaksi->nominal);
        $this->assertSame('2026-11-21', $transaksi->tanggal->format('Y-m-d'));
        $this->assertSame('bukti-donasi/terima01.webp', $transaksi->bukti);
        $this->assertSame("Konfirmasi Donasi #{$konfirmasi->id}", $transaksi->keterangan);
        $this->assertSame($this->bendahara->id, $transaksi->dibuat_oleh);

        $konfirmasi->refresh();
        $this->assertSame(StatusKonfirmasi::Diterima, $konfirmasi->status);
        $this->assertSame($transaksi->id, $konfirmasi->transaksi_id);
        $this->assertSame($this->bendahara->id, $konfirmasi->diverifikasi_oleh);
        $this->assertNotNull($konfirmasi->diverifikasi_at);

        $this->assertSame(1_255_000, $kampanye->terkumpul());
    }

    public function test_terima_kedua_kali_ditolak(): void
    {
        $donasi = app(Donasi::class);
        $konfirmasi = $this->buatKonfirmasi($this->jamaahA);

        $donasi->terima($konfirmasi, [
            'tanggal' => '2026-11-24',
            'nominal' => $konfirmasi->nominal,
            'kategori_id' => $this->infaqTransfer->id,
        ], $this->bendahara);

        try {
            $donasi->terima($konfirmasi->fresh(), [
                'tanggal' => '2026-11-24',
                'nominal' => $konfirmasi->nominal,
                'kategori_id' => $this->infaqTransfer->id,
            ], $this->bendahara);
            $this->fail('Terima kedua kali seharusnya ditolak.');
        } catch (DonasiException $e) {
            $this->assertSame('Konfirmasi ini sudah diperiksa.', $e->getMessage());
        }

        $this->assertSame(1, Transaksi::query()->count());
    }

    public function test_terima_di_bulan_tutup_buku_ditolak_status_tetap_menunggu(): void
    {
        TutupBuku::create([
            'tahun' => 2026,
            'bulan' => 10,
            'ditutup_oleh' => $this->bendahara->id,
        ]);

        $konfirmasi = $this->buatKonfirmasi($this->jamaahA, tanggalTransfer: '2026-10-15');

        try {
            app(Donasi::class)->terima($konfirmasi, [
                'tanggal' => '2026-10-15',
                'nominal' => $konfirmasi->nominal,
                'kategori_id' => $this->infaqTransfer->id,
            ], $this->bendahara);
            $this->fail('Terima di bulan Tutup Buku seharusnya ditolak.');
        } catch (KeuanganException $e) {
            $this->assertSame('Bulan Oktober 2026 sudah Tutup Buku.', $e->getMessage());
        }

        $konfirmasi->refresh();
        $this->assertSame(StatusKonfirmasi::Menunggu, $konfirmasi->status);
        $this->assertNull($konfirmasi->transaksi_id);
        $this->assertSame(0, Transaksi::query()->count());
    }

    public function test_terima_kategori_pengeluaran_ditolak(): void
    {
        $konfirmasi = $this->buatKonfirmasi($this->jamaahA);

        try {
            app(Donasi::class)->terima($konfirmasi, [
                'tanggal' => '2026-11-24',
                'nominal' => $konfirmasi->nominal,
                'kategori_id' => $this->renovasi->id,
            ], $this->bendahara);
            $this->fail('Kategori pengeluaran seharusnya ditolak.');
        } catch (DonasiException $e) {
            $this->assertSame('Kategori harus Pemasukan.', $e->getMessage());
        }

        $this->assertSame(StatusKonfirmasi::Menunggu, $konfirmasi->fresh()->status);
        $this->assertSame(0, Transaksi::query()->count());
    }

    public function test_staf_keuangan_dan_pimpinan_tidak_bisa_verifikasi(): void
    {
        $donasi = app(Donasi::class);
        $admin = User::factory()->withRoles(Role::Admin)->create();
        $konfirmasi = $this->buatKonfirmasi($this->jamaahA);
        $transaksi = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 200_000,
        ], $this->bendahara);

        $this->assertTrue(Gate::forUser($this->bendahara)->allows('verifikasi', KonfirmasiDonasi::class));
        $this->assertFalse(Gate::forUser($this->stafKeuangan)->allows('verifikasi', KonfirmasiDonasi::class));
        $this->assertFalse(Gate::forUser($this->pimpinan)->allows('verifikasi', KonfirmasiDonasi::class));

        $this->assertFalse(Gate::forUser($admin)->allows('verifikasi', KonfirmasiDonasi::class));

        foreach ([$this->stafKeuangan, $this->pimpinan, $admin, $this->jamaahA] as $pelaku) {
            try {
                $donasi->terima($konfirmasi, [
                    'tanggal' => '2026-11-24',
                    'nominal' => 200_000,
                    'kategori_id' => $this->infaqTransfer->id,
                ], $pelaku);
                $this->fail('Seharusnya ditolak AuthorizationException untuk terima.');
            } catch (AuthorizationException) {
            }

            try {
                $donasi->tolak($konfirmasi, 'Alasan', $pelaku);
                $this->fail('Seharusnya ditolak AuthorizationException untuk tolak.');
            } catch (AuthorizationException) {
            }

            try {
                $donasi->cocokkan($konfirmasi, $transaksi, $pelaku);
                $this->fail('Seharusnya ditolak AuthorizationException untuk cocokkan.');
            } catch (AuthorizationException) {
            }
        }

        $this->assertSame(StatusKonfirmasi::Menunggu, $konfirmasi->fresh()->status);
    }

    public function test_tolak_dengan_alasan(): void
    {
        $donasi = app(Donasi::class);
        $konfirmasi = $this->buatKonfirmasi($this->jamaahA);

        $donasi->tolak($konfirmasi, 'Bukti transfer tidak terbaca', $this->bendahara);

        $konfirmasi->refresh();
        $this->assertSame(StatusKonfirmasi::Ditolak, $konfirmasi->status);
        $this->assertSame('Bukti transfer tidak terbaca', $konfirmasi->alasan_tolak);
        $this->assertSame($this->bendahara->id, $konfirmasi->diverifikasi_oleh);
        $this->assertNotNull($konfirmasi->diverifikasi_at);
        $this->assertNull($konfirmasi->transaksi_id);

        try {
            $donasi->tolak($konfirmasi, 'Coba lagi', $this->bendahara);
            $this->fail('Tolak ulang seharusnya ditolak.');
        } catch (DonasiException $e) {
            $this->assertSame('Konfirmasi ini sudah diperiksa.', $e->getMessage());
        }
    }

    public function test_tolak_tanpa_alasan_ditolak(): void
    {
        $donasi = app(Donasi::class);
        $konfirmasi = $this->buatKonfirmasi($this->jamaahA);

        try {
            $donasi->tolak($konfirmasi, '   ', $this->bendahara);
            $this->fail('Tolak tanpa alasan seharusnya ditolak.');
        } catch (DonasiException $e) {
            $this->assertSame('Alasan wajib diisi.', $e->getMessage());
        }

        try {
            $donasi->tolak($konfirmasi, str_repeat('a', 501), $this->bendahara);
            $this->fail('Alasan lebih dari 500 karakter seharusnya ditolak.');
        } catch (DonasiException $e) {
            $this->assertSame('Alasan paling banyak 500 karakter.', $e->getMessage());
        }

        $this->assertSame(StatusKonfirmasi::Menunggu, $konfirmasi->fresh()->status);
    }

    public function test_cocokkan_ke_transaksi_mutasi(): void
    {
        $transaksi = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-23',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 300_000,
            'keterangan' => 'Mutasi QRIS BSI',
            'bukti' => null,
        ], $this->bendahara);

        $konfirmasi = $this->buatKonfirmasi($this->jamaahA, nominal: 300_000);

        app(Donasi::class)->cocokkan($konfirmasi, $transaksi, $this->bendahara);

        $konfirmasi->refresh();
        $transaksi->refresh();

        $this->assertSame(StatusKonfirmasi::Diterima, $konfirmasi->status);
        $this->assertSame($transaksi->id, $konfirmasi->transaksi_id);
        $this->assertSame($this->bendahara->id, $konfirmasi->diverifikasi_oleh);
        $this->assertNotNull($konfirmasi->diverifikasi_at);
        $this->assertSame(1, Transaksi::query()->count());
        $this->assertSame('Mutasi QRIS BSI', $transaksi->keterangan);
        $this->assertNull($transaksi->bukti);
    }

    public function test_cocokkan_transaksi_yang_sama_dua_kali_ditolak(): void
    {
        $transaksi = app(Keuangan::class)->catat([
            'tanggal' => '2026-11-23',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 300_000,
        ], $this->bendahara);

        $donasi = app(Donasi::class);
        $konfirmasi1 = $this->buatKonfirmasi($this->jamaahA, nominal: 300_000, bukti: 'bukti-donasi/c1.jpg');
        $konfirmasi2 = $this->buatKonfirmasi($this->jamaahB, nominal: 300_000, bukti: 'bukti-donasi/c2.jpg');

        $donasi->cocokkan($konfirmasi1, $transaksi, $this->bendahara);

        try {
            $donasi->cocokkan($konfirmasi2, $transaksi, $this->bendahara);
            $this->fail('Transaksi yang sudah dicocokkan seharusnya ditolak.');
        } catch (DonasiException $e) {
            $this->assertSame('Transaksi ini sudah dicocokkan dengan konfirmasi lain.', $e->getMessage());
        }

        $this->assertSame(StatusKonfirmasi::Menunggu, $konfirmasi2->fresh()->status);
        $this->assertNull($konfirmasi2->fresh()->transaksi_id);
    }

    public function test_cocokkan_dana_berbeda_ditolak(): void
    {
        $keuangan = app(Keuangan::class);
        $konfirmasi = $this->buatKonfirmasi($this->jamaahA);

        $danaLain = $keuangan->catat([
            'tanggal' => '2026-11-23',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->operasional->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 200_000,
        ], $this->bendahara);

        $rekeningLain = $keuangan->catat([
            'tanggal' => '2026-11-23',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->kasTunai->id,
            'nominal' => 200_000,
        ], $this->bendahara);

        $pengeluaran = $keuangan->catat([
            'tanggal' => '2026-11-24',
            'kategori_id' => $this->renovasi->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->kasTunai->id,
            'nominal' => 50_000,
        ], $this->bendahara);

        $saldoAwal = $keuangan->saldoAwal($this->pembangunan->id, $this->bsi->id, 500_000, '2026-11-01', $this->bendahara);

        $dibatalkan = $keuangan->catat([
            'tanggal' => '2026-11-23',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 200_000,
        ], $this->bendahara);
        $keuangan->batalkan($dibatalkan, 'Salah catat', $this->bendahara);

        foreach ([$danaLain, $rekeningLain, $pengeluaran, $saldoAwal, $dibatalkan] as $transaksiSalah) {
            try {
                app(Donasi::class)->cocokkan($konfirmasi, $transaksiSalah, $this->bendahara);
                $this->fail("Transaksi #{$transaksiSalah->id} seharusnya ditolak.");
            } catch (DonasiException $e) {
                $this->assertSame('Transaksi harus pemasukan ke Pembangunan di BSI Masjid.', $e->getMessage());
            }
        }

        $this->assertSame(StatusKonfirmasi::Menunggu, $konfirmasi->fresh()->status);
    }

    public function test_kandidat_cocok(): void
    {
        $keuangan = app(Keuangan::class);

        $konfirmasi = $this->buatKonfirmasi($this->jamaahA, nominal: 500_000, tanggalTransfer: '2026-11-08');

        $cocokBedaNominalDekat = $keuangan->catat([
            'tanggal' => '2026-11-08',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 505_000,
        ], $this->bendahara);

        $cocokBatasMinus14 = $keuangan->catat([
            'tanggal' => '2026-10-25',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 500_000,
        ], $this->bendahara);

        $cocokExact = $keuangan->catat([
            'tanggal' => '2026-11-08',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 500_000,
        ], $this->bendahara);

        $cocokBatasPlus14 = $keuangan->catat([
            'tanggal' => '2026-11-22',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 500_000,
        ], $this->bendahara);

        // Di luar rentang ±14 hari: tidak masuk.
        $keuangan->catat([
            'tanggal' => '2026-10-24',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 500_000,
        ], $this->bendahara);
        $keuangan->catat([
            'tanggal' => '2026-11-23',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 500_000,
        ], $this->bendahara);

        // Jenis/arah/dana/rekening/status tidak memenuhi syarat: tidak masuk.
        $dibatalkan = $keuangan->catat([
            'tanggal' => '2026-11-08',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 500_000,
        ], $this->bendahara);
        $keuangan->batalkan($dibatalkan, 'Batal', $this->bendahara);

        $keuangan->saldoAwal($this->pembangunan->id, $this->bsi->id, 500_000, '2026-11-08', $this->bendahara);

        $keuangan->catat([
            'tanggal' => '2026-11-08',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->operasional->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 500_000,
        ], $this->bendahara);
        $keuangan->catat([
            'tanggal' => '2026-11-08',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->kasTunai->id,
            'nominal' => 500_000,
        ], $this->bendahara);

        $keuangan->catat([
            'tanggal' => '2026-11-08',
            'kategori_id' => $this->renovasi->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 100_000,
        ], $this->bendahara);

        $keuangan->pindahDana(
            $this->operasional->id,
            $this->pembangunan->id,
            $this->bsi->id,
            200_000,
            '2026-11-08',
            'Talangan',
            $this->bendahara,
        );
        $keuangan->transfer(
            $this->pembangunan->id,
            $this->kasTunai->id,
            $this->bsi->id,
            200_000,
            '2026-11-08',
            'Setor',
            $this->bendahara,
        );

        $sudahDipakai = $keuangan->catat([
            'tanggal' => '2026-11-08',
            'kategori_id' => $this->infaqTransfer->id,
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $this->bsi->id,
            'nominal' => 500_000,
        ], $this->bendahara);
        $konfirmasiLain = $this->buatKonfirmasi($this->jamaahB, nominal: 500_000, tanggalTransfer: '2026-11-08', bukti: 'bukti-donasi/lain.jpg');
        app(Donasi::class)->cocokkan($konfirmasiLain, $sudahDipakai, $this->bendahara);

        $kandidatIds = app(Donasi::class)->kandidatCocok($konfirmasi)->pluck('id')->all();

        $this->assertCount(4, $kandidatIds);
        $this->assertSame($cocokExact->id, $kandidatIds[0]);
        $this->assertEqualsCanonicalizing(
            [$cocokBatasMinus14->id, $cocokBatasPlus14->id],
            [$kandidatIds[1], $kandidatIds[2]],
        );
        $this->assertSame($cocokBedaNominalDekat->id, $kandidatIds[3]);
    }

    private function buatKonfirmasi(
        User $user,
        int $nominal = 200_000,
        string $tanggalTransfer = '2026-11-24',
        string $bukti = 'bukti-donasi/bukti01.jpg',
    ): KonfirmasiDonasi {
        return app(Donasi::class)->kirim([
            'kanal_donasi_id' => $this->kanal->id,
            'nominal' => $nominal,
            'tanggal_transfer' => $tanggalTransfer,
            'bukti' => $bukti,
            'catatan' => null,
        ], $user);
    }
}

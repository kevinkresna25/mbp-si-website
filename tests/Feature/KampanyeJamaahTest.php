<?php

namespace Tests\Feature;

use App\Enums\JenisRekening;
use App\Enums\StatusKonfirmasi;
use App\Enums\StatusSedekahQris;
use App\Models\Dana;
use App\Models\Kampanye;
use App\Models\KanalDonasi;
use App\Models\KonfirmasiDonasi;
use App\Models\Rekening;
use App\Models\SedekahQris;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KampanyeJamaahTest extends TestCase
{
    use RefreshDatabase;

    private Dana $pembangunan;

    private Dana $infaq;

    private KanalDonasi $kanalPembangunan;

    private KanalDonasi $kanalInfaq;

    private Kampanye $kampanyeA;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-04 10:00:00', 'Asia/Jakarta'));

        $this->pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $this->infaq = Dana::create(['nama' => 'Infaq']);

        $rekening = Rekening::create([
            'nama' => 'BSI Masjid',
            'jenis' => JenisRekening::Bank,
            'nomor' => '7001234567',
        ]);

        $this->kanalPembangunan = KanalDonasi::create([
            'nama' => 'Transfer Pembangunan',
            'dana_id' => $this->pembangunan->id,
            'rekening_id' => $rekening->id,
            'aktif' => true,
        ]);

        $this->kanalInfaq = KanalDonasi::create([
            'nama' => 'Transfer Infaq',
            'dana_id' => $this->infaq->id,
            'rekening_id' => $rekening->id,
            'aktif' => true,
        ]);

        $this->kampanyeA = Kampanye::create([
            'judul' => 'Kampanye Pembangunan',
            'dana_id' => $this->pembangunan->id,
            'target' => 450_000_000,
            'mulai' => '2026-11-01',
            'selesai' => '2026-12-31',
            'aktif' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_menghitung_jamaah_berbeda_dari_qris_dan_transfer(): void
    {
        $u1 = User::factory()->create();
        $u2 = User::factory()->create();
        $u3 = User::factory()->create();

        $this->buatQris($u1, $this->pembangunan, StatusSedekahQris::Lunas, CarbonImmutable::parse('2026-11-10 09:00:00', 'Asia/Jakarta'));
        $this->buatQris($u1, $this->pembangunan, StatusSedekahQris::Lunas, CarbonImmutable::parse('2026-12-01 14:30:00', 'Asia/Jakarta'));
        $this->buatQris($u2, $this->pembangunan, StatusSedekahQris::Lunas, CarbonImmutable::parse('2026-11-15 10:00:00', 'Asia/Jakarta'));

        $this->buatKonfirmasi($u1, $this->kanalPembangunan, StatusKonfirmasi::Diterima, '2026-11-20');
        $this->buatKonfirmasi($u3, $this->kanalPembangunan, StatusKonfirmasi::Diterima, '2026-11-25');

        $this->assertSame(3, $this->kampanyeA->jumlahJamaah());
    }

    public function test_tidak_menghitung_dana_lain_status_lain_dan_di_luar_rentang(): void
    {
        $u4 = User::factory()->create();
        $u5 = User::factory()->create();
        $u6 = User::factory()->create();
        $u7 = User::factory()->create();
        $u8 = User::factory()->create();
        $u9 = User::factory()->create();
        $u10 = User::factory()->create();
        $u11 = User::factory()->create();
        $u12 = User::factory()->create();
        $u13 = User::factory()->create();

        $this->buatQris($u4, $this->infaq, StatusSedekahQris::Lunas, CarbonImmutable::parse('2026-11-15 10:00:00', 'Asia/Jakarta'));
        $this->buatQris($u5, $this->pembangunan, StatusSedekahQris::Menunggu);
        $this->buatQris($u6, $this->pembangunan, StatusSedekahQris::Dibatalkan);
        $this->buatKonfirmasi($u7, $this->kanalPembangunan, StatusKonfirmasi::Menunggu, '2026-11-15');
        $this->buatKonfirmasi($u8, $this->kanalPembangunan, StatusKonfirmasi::Ditolak, '2026-11-15');
        $this->buatQris($u9, $this->pembangunan, StatusSedekahQris::Lunas, CarbonImmutable::parse('2026-10-31 23:59:59', 'Asia/Jakarta'));

        $this->buatKonfirmasi($u10, $this->kanalInfaq, StatusKonfirmasi::Diterima, '2026-11-15');
        $this->buatKonfirmasi($u11, $this->kanalPembangunan, StatusKonfirmasi::Dibatalkan, '2026-11-15');
        $this->buatKonfirmasi($u12, $this->kanalPembangunan, StatusKonfirmasi::Diterima, '2026-10-31');
        $this->buatKonfirmasi($u13, $this->kanalPembangunan, StatusKonfirmasi::Diterima, '2027-01-01');

        $this->assertSame(0, $this->kampanyeA->jumlahJamaah());
    }

    public function test_akhir_hari_selesai_ikut_dihitung(): void
    {
        $kampanyeB = Kampanye::create([
            'judul' => 'Kampanye November',
            'dana_id' => $this->pembangunan->id,
            'target' => 100_000_000,
            'mulai' => '2026-11-01',
            'selesai' => '2026-11-30',
            'aktif' => true,
        ]);

        $userTepatAkhir = User::factory()->create();
        $userLewatAkhir = User::factory()->create();

        $this->buatQris($userTepatAkhir, $this->pembangunan, StatusSedekahQris::Lunas, CarbonImmutable::parse('2026-11-30 23:30:00', 'Asia/Jakarta'));
        $this->buatQris($userLewatAkhir, $this->pembangunan, StatusSedekahQris::Lunas, CarbonImmutable::parse('2026-12-01 00:00:00', 'Asia/Jakarta'));

        $this->assertSame(1, $kampanyeB->jumlahJamaah());

        $kampanyeTanpaSelesai = Kampanye::create([
            'judul' => 'Kampanye Berkelanjutan',
            'dana_id' => $this->pembangunan->id,
            'target' => 200_000_000,
            'mulai' => '2026-11-01',
            'selesai' => null,
            'aktif' => true,
        ]);

        $userHariIni = User::factory()->create();
        $userBesok = User::factory()->create();
        $userTransferHariIni = User::factory()->create();
        $userTransferBesok = User::factory()->create();

        $this->buatQris($userHariIni, $this->pembangunan, StatusSedekahQris::Lunas, CarbonImmutable::parse('2026-12-04 09:30:00', 'Asia/Jakarta'));
        $this->buatQris($userBesok, $this->pembangunan, StatusSedekahQris::Lunas, CarbonImmutable::parse('2026-12-05 00:00:00', 'Asia/Jakarta'));
        $this->buatKonfirmasi($userTransferHariIni, $this->kanalPembangunan, StatusKonfirmasi::Diterima, '2026-12-04');
        $this->buatKonfirmasi($userTransferBesok, $this->kanalPembangunan, StatusKonfirmasi::Diterima, '2026-12-05');

        $this->assertSame(1, $kampanyeB->jumlahJamaah());
        $this->assertSame(4, $kampanyeTanpaSelesai->jumlahJamaah());
    }

    private function buatQris(
        User $user,
        Dana $dana,
        StatusSedekahQris $status,
        ?CarbonImmutable $lunasAt = null,
    ): SedekahQris {
        static $urutan = 0;
        $urutan++;

        $basisWaktu = $lunasAt ?? CarbonImmutable::parse('2026-12-04 10:00:00', 'Asia/Jakarta');

        return SedekahQris::create([
            'referensi' => sprintf('SQ-01KJ%06d', $urutan),
            'user_id' => $user->id,
            'dana_id' => $dana->id,
            'nominal' => 50_000,
            'qr_content' => '000201',
            'status' => $status,
            'sembunyikan_nama' => false,
            'kedaluwarsa_at' => $basisWaktu->addMinutes(15),
            'lunas_at' => $lunasAt,
            'sumber_lunas' => $status === StatusSedekahQris::Lunas ? 'simulasi' : null,
        ]);
    }

    private function buatKonfirmasi(
        User $user,
        KanalDonasi $kanal,
        StatusKonfirmasi $status,
        string $tanggalTransfer,
    ): KonfirmasiDonasi {
        return KonfirmasiDonasi::create([
            'user_id' => $user->id,
            'kanal_donasi_id' => $kanal->id,
            'nominal' => 100_000,
            'tanggal_transfer' => $tanggalTransfer,
            'bukti' => 'bukti-donasi/uji.jpg',
            'status' => $status,
            'alasan_tolak' => $status === StatusKonfirmasi::Ditolak ? 'Bukti tidak jelas' : null,
        ]);
    }
}

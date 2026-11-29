<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Exceptions\RelawanException;
use App\Models\Relawan;
use App\Models\Setting;
use App\Models\User;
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

    public function test_bendahara_mendaftarkan_relawan_nomor_berurutan(): void
    {
        $layanan = app(RelawanLayanan::class);

        $pertama = $layanan->daftar($this->jamaahSatu, $this->bendahara);
        $kedua = $layanan->daftar($this->jamaahDua, $this->bendahara);

        $this->assertSame(1, $pertama->nomor);
        $this->assertSame('001', $pertama->kode());
        $this->assertTrue($pertama->aktif);
        $this->assertSame($this->jamaahSatu->id, $pertama->user_id);

        $this->assertSame(2, $kedua->nomor);
        $this->assertSame('002', $kedua->kode());
        $this->assertTrue($kedua->aktif);
        $this->assertSame($this->jamaahDua->id, $kedua->user_id);
    }

    public function test_nomor_tidak_dipakai_ulang(): void
    {
        $layanan = app(RelawanLayanan::class);

        $pertama = $layanan->daftar($this->jamaahSatu, $this->bendahara);
        $layanan->aturAktif($pertama, false, $this->bendahara);

        $this->assertFalse($pertama->fresh()->aktif);

        $kedua = $layanan->daftar($this->jamaahDua, $this->bendahara);

        $this->assertSame(2, $kedua->nomor);
        $this->assertSame('002', $kedua->kode());
    }

    public function test_bukan_bendahara_tidak_bisa_mendaftar(): void
    {
        $layanan = app(RelawanLayanan::class);

        foreach ([$this->stafKeuangan, $this->pimpinan, $this->jamaahSatu] as $pelaku) {
            try {
                $layanan->daftar($this->jamaahDua, $pelaku);
                $this->fail('Bukan Bendahara seharusnya ditolak saat mendaftarkan relawan.');
            } catch (AuthorizationException) {
            }
        }

        $relawan = $layanan->daftar($this->jamaahSatu, $this->bendahara);

        foreach ([$this->stafKeuangan, $this->jamaahDua] as $pelaku) {
            try {
                $layanan->aturAktif($relawan, false, $pelaku);
                $this->fail('Bukan Bendahara seharusnya ditolak saat mengubah status aktif relawan.');
            } catch (AuthorizationException) {
            }
        }

        $this->assertTrue($relawan->fresh()->aktif);
    }

    public function test_nomor_habis_di_999(): void
    {
        Relawan::create([
            'nomor' => 999,
            'user_id' => $this->jamaahSatu->id,
            'aktif' => true,
        ]);

        $layanan = app(RelawanLayanan::class);

        try {
            $layanan->daftar($this->jamaahDua, $this->bendahara);
            $this->fail('Pendaftaran ke-1000 seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Nomor relawan sudah habis (999).', $e->getMessage());
        }
    }

    public function test_user_sudah_relawan_ditolak(): void
    {
        $layanan = app(RelawanLayanan::class);
        $layanan->daftar($this->jamaahSatu, $this->bendahara);

        try {
            $layanan->daftar($this->jamaahSatu, $this->bendahara);
            $this->fail('User yang sudah relawan seharusnya ditolak.');
        } catch (RelawanException $e) {
            $this->assertSame('Pengguna ini sudah terdaftar sebagai relawan.', $e->getMessage());
        }
    }

    public function test_cocokkan_ekor(): void
    {
        $layanan = app(RelawanLayanan::class);

        $this->assertFalse($layanan->programAktif());

        $layanan->daftar($this->jamaahSatu, $this->bendahara);
        $layanan->daftar($this->jamaahDua, $this->bendahara);
        $relawanTiga = $layanan->daftar($this->jamaahTiga, $this->bendahara);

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
}

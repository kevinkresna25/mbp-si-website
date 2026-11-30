<?php

namespace Tests\Feature;

use App\Enums\Arah;
use App\Enums\JalurSumbangan;
use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\JenisTransaksi;
use App\Enums\StatusPengajuan;
use App\Enums\StatusSumbanganRelawan;
use App\Filament\Pages\Dasbor\Relawan as HalamanRelawan;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\PengajuanPencairan;
use App\Models\Rekening;
use App\Models\Relawan;
use App\Models\Setting;
use App\Models\SumbanganRelawan;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Relawan\RelawanLayanan;
use Carbon\Carbon;
use Database\Seeders\KeuanganContohSeeder;
use Database\Seeders\RelawanContohSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelawanContohSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_seeder_relawan_contoh_idempoten(): void
    {
        Carbon::setTestNow('2026-11-29 10:00:00');

        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])
            ->assertExitCode(0);

        $this->artisan('db:seed', ['--class' => RelawanContohSeeder::class])
            ->assertExitCode(0);

        $kategoriHak = Kategori::query()
            ->where('nama', 'Hak/fee amil')
            ->where('jenis', JenisKategori::Pengeluaran)
            ->first();

        $this->assertNotNull($kategoriHak);
        $this->assertTrue($kategoriHak->aktif);

        $this->assertTrue((bool) Setting::get('relawan.aktif'));
        $this->assertSame(500, Setting::get('relawan.basis_poin'));
        $this->assertSame($kategoriHak->id, Setting::get('relawan.kategori_id'));

        $user = User::query()->where('email', 'relawan@contoh.test')->first();
        $this->assertNotNull($user);
        $this->assertSame('Relawan Contoh', $user->name);
        $this->assertFalse($user->isPengurus());
        $this->assertTrue($user->dataDiriLengkap());
        $this->assertSame('Relawan Contoh', $user->jamaah?->nama);
        $this->assertNotEmpty($user->jamaah?->no_wa);
        $this->assertNotNull($user->jamaah?->jenis_kelamin);
        $this->assertNotEmpty($user->jamaah?->alamat);

        $this->assertSame(1, Relawan::query()->count());
        $relawan = $user->relawan;
        $this->assertNotNull($relawan);
        $this->assertSame(1, $relawan->nomor);
        $this->assertSame('001', $relawan->kode());
        $this->assertTrue($relawan->aktif);
        $this->assertFalse($relawan->isDraf());
        $this->assertNotNull($relawan->diverifikasi_at);

        $pembangunan = Dana::query()->where('kode', 'pembangunan')->firstOrFail();
        $semuaSumbangan = SumbanganRelawan::query()->with('transaksi')->get();
        $this->assertCount(3, $semuaSumbangan);

        $this->assertCount(1, $semuaSumbangan->where('status', StatusSumbanganRelawan::Menunggu));
        $this->assertCount(1, $semuaSumbangan->where('status', StatusSumbanganRelawan::Diterima));
        $this->assertCount(1, $semuaSumbangan->where('status', StatusSumbanganRelawan::Ditolak));

        foreach ($semuaSumbangan as $sumbangan) {
            $this->assertSame($relawan->id, $sumbangan->relawan_id);
            $this->assertSame(JalurSumbangan::Transfer, $sumbangan->jalur);
            $this->assertSame(1, $sumbangan->nominal % 1000);
            $this->assertSame(intdiv($sumbangan->nominal * 500, 10000), $sumbangan->hak);
            $this->assertGreaterThan(0, $sumbangan->hak);

            $transaksi = $sumbangan->transaksi;
            $this->assertNotNull($transaksi);
            $this->assertSame($pembangunan->id, $transaksi->dana_id);
            $this->assertSame(JenisTransaksi::Biasa, $transaksi->jenis);
            $this->assertSame(Arah::Masuk, $transaksi->arah);
            $this->assertSame($sumbangan->nominal, $transaksi->nominal);
            $this->assertSame('2026-11', $transaksi->tanggal->format('Y-m'));

            if ($sumbangan->status === StatusSumbanganRelawan::Menunggu) {
                $this->assertNull($sumbangan->dijawab_at);
            } else {
                $this->assertNotNull($sumbangan->dijawab_at);
            }
        }

        $diterima = $semuaSumbangan->firstWhere('status', StatusSumbanganRelawan::Diterima);
        $this->assertNotNull($diterima);

        $ringkasan = app(RelawanLayanan::class)->ringkasan($relawan);
        $this->assertSame($diterima->hak, $ringkasan['hak_diterima']);
        $this->assertSame(0, $ringkasan['dicairkan']);
        $this->assertSame($diterima->hak, $ringkasan['sisa']);
        $this->assertSame(1, $ringkasan['menunggu_konfirmasi']);

        $semuaPengajuan = PengajuanPencairan::query()->get();
        $this->assertCount(1, $semuaPengajuan);

        $pengajuan = $semuaPengajuan->firstOrFail();
        $this->assertSame($relawan->id, $pengajuan->relawan_id);
        $this->assertSame(StatusPengajuan::Menunggu, $pengajuan->status);
        $this->assertSame(intdiv($ringkasan['sisa'], 2), $pengajuan->nominal);
        $this->assertGreaterThan(0, $pengajuan->nominal);
        $this->assertSame($pengajuan->nominal, $ringkasan['pengajuan_menunggu']);

        $this->actingAs($user)
            ->get(HalamanRelawan::getUrl())
            ->assertOk()
            ->assertSee('Relawan 001');

        $jumlahUser = User::query()->count();
        $jumlahTransaksi = Transaksi::query()->count();
        $jumlahKategori = Kategori::query()->count();

        $this->artisan('db:seed', ['--class' => RelawanContohSeeder::class])
            ->expectsOutputToContain('sudah ada')
            ->assertExitCode(0);

        $this->assertSame(1, Relawan::query()->count());
        $this->assertSame(3, SumbanganRelawan::query()->count());
        $this->assertSame(1, PengajuanPencairan::query()->count());
        $this->assertSame($jumlahUser, User::query()->count());
        $this->assertSame($jumlahTransaksi, Transaksi::query()->count());
        $this->assertSame($jumlahKategori, Kategori::query()->count());
    }

    public function test_seeder_relawan_contoh_memakai_nomor_berikutnya_dan_kategori_yang_sudah_ada(): void
    {
        Carbon::setTestNow('2026-11-29 10:00:00');

        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])
            ->assertExitCode(0);

        $kategoriHakLama = $this->kategori('Hak/fee amil', JenisKategori::Pengeluaran);
        $bendahara = User::query()->where('email', 'bendahara.contoh@example.com')->firstOrFail();
        $relawanPertamaUser = User::factory()->create(['name' => 'Relawan Pertama Uji']);

        $layanan = app(RelawanLayanan::class);
        $relawanPertama = $layanan->simpanDraf([
            ['user_id' => $relawanPertamaUser->id, 'nomor' => 1],
        ], $bendahara)->firstOrFail();
        $layanan->verifikasi([$relawanPertama->id], $bendahara);

        $this->artisan('db:seed', ['--class' => RelawanContohSeeder::class])
            ->assertExitCode(0);

        $this->assertSame(
            1,
            Kategori::query()
                ->where('nama', 'Hak/fee amil')
                ->where('jenis', JenisKategori::Pengeluaran)
                ->count(),
        );
        $this->assertSame($kategoriHakLama->id, Setting::get('relawan.kategori_id'));

        $userContoh = User::query()->where('email', 'relawan@contoh.test')->firstOrFail();
        $relawanContoh = $userContoh->relawan;
        $this->assertNotNull($relawanContoh);
        $this->assertSame(2, $relawanContoh->nomor);
        $this->assertSame('002', $relawanContoh->kode());

        $sumbanganContoh = SumbanganRelawan::query()
            ->where('relawan_id', $relawanContoh->id)
            ->get();

        $this->assertCount(3, $sumbanganContoh);
        foreach ($sumbanganContoh as $sumbangan) {
            $this->assertSame(2, $sumbangan->nominal % 1000);
            $this->assertSame($relawanContoh->id, $layanan->cocokkanEkor($sumbangan->nominal)?->id);
        }

        $ringkasan = $layanan->ringkasan($relawanContoh);
        $pengajuan = PengajuanPencairan::query()->where('relawan_id', $relawanContoh->id)->firstOrFail();
        $this->assertSame(intdiv($ringkasan['sisa'], 2), $pengajuan->nominal);
        $this->assertGreaterThan(0, $pengajuan->nominal);
    }

    public function test_seeder_berhenti_bila_keuangan_contoh_belum_jalan(): void
    {
        Carbon::setTestNow('2026-11-29 10:00:00');

        $this->artisan('db:seed', ['--class' => RelawanContohSeeder::class])
            ->expectsOutputToContain('KeuanganContohSeeder')
            ->assertExitCode(0);

        $this->assertSame(0, Relawan::query()->count());
        $this->assertSame(0, SumbanganRelawan::query()->count());
        $this->assertSame(0, PengajuanPencairan::query()->count());
        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, Transaksi::query()->count());
        $this->assertFalse(Kategori::query()->where('nama', 'Hak/fee amil')->exists());
        $this->assertNull(Setting::get('relawan.aktif'));
    }

    public function test_seeder_berhenti_bila_rekening_bank_aktif_tidak_ada(): void
    {
        Carbon::setTestNow('2026-11-29 10:00:00');

        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])
            ->assertExitCode(0);

        Rekening::query()
            ->where('jenis', JenisRekening::Bank)
            ->update(['aktif' => false]);

        $jumlahTransaksiSebelum = Transaksi::query()->count();

        $this->artisan('db:seed', ['--class' => RelawanContohSeeder::class])
            ->expectsOutputToContain('KeuanganContohSeeder')
            ->assertExitCode(0);

        $this->assertSame(0, Relawan::query()->count());
        $this->assertSame(0, SumbanganRelawan::query()->count());
        $this->assertSame(0, PengajuanPencairan::query()->count());
        $this->assertSame($jumlahTransaksiSebelum, Transaksi::query()->count());
    }

    public function test_seeder_berhenti_bila_kategori_pemasukan_aktif_tidak_ada(): void
    {
        Carbon::setTestNow('2026-11-29 10:00:00');

        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])
            ->assertExitCode(0);

        Kategori::query()
            ->where('jenis', JenisKategori::Pemasukan)
            ->update(['aktif' => false]);

        $jumlahTransaksiSebelum = Transaksi::query()->count();

        $this->artisan('db:seed', ['--class' => RelawanContohSeeder::class])
            ->expectsOutputToContain('KeuanganContohSeeder')
            ->assertExitCode(0);

        $this->assertSame(0, Relawan::query()->count());
        $this->assertSame(0, SumbanganRelawan::query()->count());
        $this->assertSame(0, PengajuanPencairan::query()->count());
        $this->assertSame($jumlahTransaksiSebelum, Transaksi::query()->count());
    }

    public function test_seeder_aman_pada_awal_bulan(): void
    {
        Carbon::setTestNow('2026-01-01 10:00:00');

        $this->artisan('db:seed', ['--class' => KeuanganContohSeeder::class])
            ->assertExitCode(0);

        $this->artisan('db:seed', ['--class' => RelawanContohSeeder::class])
            ->assertExitCode(0);

        $this->assertSame(1, Relawan::query()->count());
        $this->assertSame(3, SumbanganRelawan::query()->count());
        $this->assertSame(1, PengajuanPencairan::query()->count());

        $semuaSumbangan = SumbanganRelawan::query()->with('transaksi')->get();
        foreach ($semuaSumbangan as $sumbangan) {
            $this->assertSame('2026-01-01', $sumbangan->transaksi?->tanggal->format('Y-m-d'));
        }
    }
}

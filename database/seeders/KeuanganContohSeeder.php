<?php

namespace Database\Seeders;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Enums\Role;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\Rekening;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Keuangan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KeuanganContohSeeder extends Seeder
{
    public function run(): void
    {
        if (Transaksi::query()->exists()) {
            $this->command?->warn('Sudah ada transaksi. Seeder contoh dilewati tanpa perubahan.');

            return;
        }

        $keuangan = app(Keuangan::class);

        DB::transaction(function () use ($keuangan): void {
            $oleh = $this->siapkanBendaharaContoh();
            $kasTunai = Rekening::query()->where('nama', 'Kas Tunai')->firstOrFail();
            $bsi = Rekening::query()->firstOrCreate(
                ['nama' => 'BSI (contoh)'],
                ['jenis' => JenisRekening::Bank, 'nomor' => null, 'aktif' => true],
            );

            $danas = Dana::query()
                ->whereIn('kode', ['operasional', 'pembangunan', 'zakat_mal'])
                ->get()
                ->keyBy('kode');

            $operasional = $danas->get('operasional') ?? throw new RuntimeException('Dana Operasional tidak ditemukan.');
            $pembangunan = $danas->get('pembangunan') ?? throw new RuntimeException('Dana Pembangunan tidak ditemukan.');
            $zakatMal = $danas->get('zakat_mal') ?? throw new RuntimeException('Dana Zakat Mal tidak ditemukan.');

            $bulanIni = now()->toImmutable()->startOfMonth();
            $duaBulanLalu = $bulanIni->subMonths(2);
            $bulanLalu = $bulanIni->subMonth();

            $this->isiSaldoAwal($keuangan, $duaBulanLalu, $oleh, [
                [$operasional, $kasTunai, 5_000_000],
                [$operasional, $bsi, 20_000_000],
                [$pembangunan, $bsi, 50_000_000],
                [$zakatMal, $bsi, 3_000_000],
            ]);

            $kategoris = Kategori::query()->get()->keyBy(
                fn (Kategori $k): string => "{$k->jenis->value}:{$k->nama}",
            );

            $this->catatDaftar($keuangan, $kategoris, $oleh, [
                [$duaBulanLalu->day(6), JenisKategori::Pemasukan, 'Infaq Kotak Jumat', $operasional, $kasTunai, 2_500_000, 'Infaq kotak Jumat pekan pertama'],
                [$duaBulanLalu->day(10), JenisKategori::Pengeluaran, 'Listrik dan Air', $operasional, $bsi, 1_250_000, 'Tagihan listrik dan air masjid'],
                [$duaBulanLalu->day(15), JenisKategori::Pengeluaran, 'Honor Marbot', $operasional, $kasTunai, 1_500_000, 'Honor marbot bulanan'],
            ]);

            $keuangan->transfer(
                $operasional->id,
                $kasTunai->id,
                $bsi->id,
                2_000_000,
                $duaBulanLalu->day(20)->format('Y-m-d'),
                'Setor saldo tunai ke rekening bank',
                $oleh,
            );

            $this->catatDaftar($keuangan, $kategoris, $oleh, [
                [$duaBulanLalu->day(25), JenisKategori::Pengeluaran, 'Pembangunan dan Renovasi', $pembangunan, $bsi, 8_500_000, 'Pembelian material perbaikan tempat wudhu'],
                [$bulanLalu->day(4), JenisKategori::Pemasukan, 'Infaq Kotak Jumat', $operasional, $kasTunai, 3_200_000, 'Infaq kotak Jumat awal bulan'],
                [$bulanLalu->day(9), JenisKategori::Pemasukan, 'Infaq Transfer', $pembangunan, $bsi, 4_000_000, 'Donasi pembangunan via transfer bank'],
                [$bulanLalu->day(14), JenisKategori::Pemasukan, 'Zakat Mal', $zakatMal, $bsi, 2_500_000, 'Penerimaan zakat mal jamaah'],
                [$bulanLalu->day(18), JenisKategori::Pengeluaran, 'Honor Imam dan Khatib', $operasional, $kasTunai, 1_200_000, 'Honor imam dan khatib'],
                [$bulanLalu->day(24), JenisKategori::Pengeluaran, 'Penyaluran Zakat', $zakatMal, $bsi, 2_000_000, 'Penyaluran zakat mal kepada mustahik'],
            ]);

            $keuangan->tutupBuku($duaBulanLalu->year, $duaBulanLalu->month, $oleh);
            $keuangan->tutupBuku($bulanLalu->year, $bulanLalu->month, $oleh);
        });

        $this->command?->info('Data contoh keuangan berhasil diisi.');
    }

    private function siapkanBendaharaContoh(): User
    {
        $user = User::query()->where('email', 'bendahara.contoh@example.com')->first();

        if ($user === null) {
            return User::create([
                'name' => 'Bendahara Contoh',
                'email' => 'bendahara.contoh@example.com',
                'roles' => [Role::Bendahara],
            ]);
        }

        if (! $user->hasRole(Role::Bendahara)) {
            $user->roles = collect($user->roles ?? [])
                ->push(Role::Bendahara)
                ->unique(fn (Role $role): string => $role->value)
                ->values();
            $user->save();
        }

        return $user;
    }

    /**
     * @param  list<array{0: Dana, 1: Rekening, 2: int}>  $daftarSaldoAwal
     */
    private function isiSaldoAwal(
        Keuangan $keuangan,
        CarbonImmutable $duaBulanLalu,
        User $oleh,
        array $daftarSaldoAwal,
    ): void {
        $tanggalSaldoAwal = $duaBulanLalu->format('Y-m-d');

        foreach ($daftarSaldoAwal as [$dana, $rekening, $nominal]) {
            $keuangan->saldoAwal($dana->id, $rekening->id, $nominal, $tanggalSaldoAwal, $oleh);
        }
    }

    /**
     * @param  Collection<string, Kategori>  $kategoris
     * @param  list<array{0: CarbonImmutable, 1: JenisKategori, 2: string, 3: Dana, 4: Rekening, 5: int, 6: string}>  $daftar
     */
    private function catatDaftar(
        Keuangan $keuangan,
        Collection $kategoris,
        User $oleh,
        array $daftar,
    ): void {
        foreach ($daftar as [$tanggal, $jenisKategori, $namaKategori, $dana, $rekening, $nominal, $keterangan]) {
            $kategori = $kategoris->get("{$jenisKategori->value}:{$namaKategori}")
                ?? throw new RuntimeException("Kategori {$namaKategori} tidak ditemukan.");

            $keuangan->catat([
                'tanggal' => $tanggal->format('Y-m-d'),
                'kategori_id' => $kategori->id,
                'dana_id' => $dana->id,
                'rekening_id' => $rekening->id,
                'nominal' => $nominal,
                'keterangan' => $keterangan,
            ], $oleh);
        }
    }
}

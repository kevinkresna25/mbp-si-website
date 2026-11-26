<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @var list<array{nama: string, jenis: string}>
     */
    private const array KATEGORI_UMUM = [
        ['nama' => 'Pemasukan Umum', 'jenis' => 'pemasukan'],
        ['nama' => 'Pengeluaran Umum', 'jenis' => 'pengeluaran'],
    ];

    /**
     * @var list<string>
     */
    private const array KATEGORI_LAMA_PEMASUKAN = [
        'Infaq Kotak Jumat',
        'Infaq Kotak Harian',
        'Infaq Transfer',
        'Zakat Fitrah',
        'Zakat Mal',
        'Pemasukan Lain-lain',
    ];

    /**
     * @var list<string>
     */
    private const array KATEGORI_LAMA_PENGELUARAN = [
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

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();

        foreach (self::KATEGORI_UMUM as $umum) {
            $sudahAda = DB::table('kategori')
                ->where('nama', $umum['nama'])
                ->where('jenis', $umum['jenis'])
                ->exists();

            if (! $sudahAda) {
                DB::table('kategori')->insert([
                    'nama' => $umum['nama'],
                    'jenis' => $umum['jenis'],
                    'aktif' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        DB::table('kategori')
            ->where(function (Builder $query): void {
                $query
                    ->where(function (Builder $q): void {
                        $q->where('jenis', 'pemasukan')
                            ->whereIn('nama', self::KATEGORI_LAMA_PEMASUKAN);
                    })
                    ->orWhere(function (Builder $q): void {
                        $q->where('jenis', 'pengeluaran')
                            ->whereIn('nama', self::KATEGORI_LAMA_PENGELUARAN);
                    });
            })
            ->whereNotExists(function (Builder $query): void {
                $query->selectRaw('1')
                    ->from('transaksi')
                    ->whereColumn('transaksi.kategori_id', 'kategori.id');
            })
            ->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Penghapusan kategori lama yang tidak dipakai tidak dikembalikan.
    }
};

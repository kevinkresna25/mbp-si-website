<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @var list<array{nama: string, kode: string}>
     */
    private const array DANA_BAWAAN = [
        ['nama' => 'Operasional', 'kode' => 'operasional'],
        ['nama' => 'Pembangunan', 'kode' => 'pembangunan'],
        ['nama' => 'Zakat Fitrah', 'kode' => 'zakat_fitrah'],
        ['nama' => 'Zakat Mal', 'kode' => 'zakat_mal'],
    ];

    /**
     * @var list<string>
     */
    private const array KATEGORI_PEMASUKAN = [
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
    private const array KATEGORI_PENGELUARAN = [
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

        DB::table('dana')->insert(array_map(
            fn (array $dana): array => [
                'nama' => $dana['nama'],
                'kode' => $dana['kode'],
                'aktif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            self::DANA_BAWAAN,
        ));

        DB::table('rekening')->insert([
            'nama' => 'Kas Tunai',
            'jenis' => 'tunai',
            'nomor' => null,
            'aktif' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $kategori = [];
        foreach (self::KATEGORI_PEMASUKAN as $nama) {
            $kategori[] = [
                'nama' => $nama,
                'jenis' => 'pemasukan',
                'aktif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach (self::KATEGORI_PENGELUARAN as $nama) {
            $kategori[] = [
                'nama' => $nama,
                'jenis' => 'pengeluaran',
                'aktif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('kategori')->insert($kategori);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('kategori')
            ->where('jenis', 'pemasukan')
            ->whereIn('nama', self::KATEGORI_PEMASUKAN)
            ->delete();

        DB::table('kategori')
            ->where('jenis', 'pengeluaran')
            ->whereIn('nama', self::KATEGORI_PENGELUARAN)
            ->delete();

        DB::table('rekening')->where('nama', 'Kas Tunai')->delete();

        DB::table('dana')
            ->whereIn('kode', array_column(self::DANA_BAWAAN, 'kode'))
            ->delete();
    }
};

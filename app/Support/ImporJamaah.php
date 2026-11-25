<?php

namespace App\Support;

use App\Enums\JenisKelamin;
use App\Exceptions\DonasiException;
use App\Exceptions\KontenException;
use App\Models\Jamaah;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ImporJamaah
{
    private const int MAKS_BARIS = 2000;

    private const int MAKS_NAMA = 100;

    private const int MAKS_ALAMAT = 255;

    private const string UTF8_BOM = "\xEF\xBB\xBF";

    /** @var array<string, string> */
    private const array PETA_KOLOM = [
        'nama' => 'nama',
        'alamat' => 'alamat',
        'wa' => 'wa',
        'nowa' => 'wa',
        'nomorwa' => 'wa',
        'whatsapp' => 'wa',
        'nomorwhatsapp' => 'wa',
        'jeniskelamin' => 'jenis_kelamin',
        'jk' => 'jenis_kelamin',
    ];

    /** @var array<string, JenisKelamin> */
    private const array PETA_JENIS_KELAMIN = [
        'l' => JenisKelamin::LakiLaki,
        'lk' => JenisKelamin::LakiLaki,
        'laki-laki' => JenisKelamin::LakiLaki,
        'laki laki' => JenisKelamin::LakiLaki,
        'pria' => JenisKelamin::LakiLaki,
        'p' => JenisKelamin::Perempuan,
        'pr' => JenisKelamin::Perempuan,
        'perempuan' => JenisKelamin::Perempuan,
        'wanita' => JenisKelamin::Perempuan,
    ];

    /**
     * Membaca berkas CSV Jamaah menjadi daftar pratinjau tanpa menulis ke database.
     *
     * @return array<int, BarisImpor>
     */
    public static function baca(string $isi): array
    {
        $teks = self::normalisasiTeksBerkas($isi);
        if (trim($teks) === '') {
            throw new KontenException('Berkas tidak berisi data.');
        }

        $pemisah = self::tebakPemisah($teks);
        $barisIsi = self::parseCsv($teks, $pemisah);

        if ($barisIsi === []) {
            throw new KontenException('Berkas tidak berisi data.');
        }

        $petaKolom = self::petakanHeader($barisIsi[0]['sel']);
        if (! isset($petaKolom['nama'], $petaKolom['alamat'])) {
            throw new KontenException('Kolom "nama" dan "alamat" harus ada di baris pertama.');
        }

        $barisData = array_slice($barisIsi, 1);
        if ($barisData === []) {
            throw new KontenException('Berkas tidak berisi data.');
        }

        if (count($barisData) > self::MAKS_BARIS) {
            throw new KontenException('Paling banyak 2000 baris sekali impor.');
        }

        [$terurai, $daftarNama, $daftarWa] = self::validasiBaris($barisData, $petaKolom);
        [$dbNama, $dbWa] = self::muatDataSudahAda($daftarNama, $daftarWa);

        return self::susunHasil($terurai, $dbNama, $dbWa);
    }

    /**
     * Menyimpan baris terpilih yang tidak berstatus salah dalam satu transaksi.
     *
     * @param  array<int, int|string>  $nomorDipilih
     */
    public static function simpan(string $isi, array $nomorDipilih, User $oleh): int
    {
        Gate::forUser($oleh)->authorize('create', Jamaah::class);

        $daftarBaris = self::baca($isi);
        $dipilih = [];
        foreach ($nomorDipilih as $nomor) {
            if (is_int($nomor) || (is_string($nomor) && ctype_digit($nomor))) {
                $dipilih[(int) $nomor] = true;
            }
        }

        return DB::transaction(function () use ($daftarBaris, $dipilih): int {
            $jumlah = 0;

            foreach ($daftarBaris as $baris) {
                if ($baris->status === BarisImpor::STATUS_SALAH || ! isset($dipilih[$baris->nomor])) {
                    continue;
                }

                Jamaah::create([
                    'nama' => $baris->nama,
                    'alamat' => $baris->alamat,
                    'no_wa' => $baris->noWa,
                    'jenis_kelamin' => $baris->jenisKelamin,
                ]);

                $jumlah++;
            }

            return $jumlah;
        });
    }

    /**
     * Menghasilkan contoh berkas CSV ber-BOM dengan pemisah titik koma.
     */
    public static function contoh(): string
    {
        return self::UTF8_BOM
            ."nama;alamat;wa;jenis kelamin\r\n"
            ."Ahmad Contoh;Bukit Palma Blok C5/55;081200000001;Laki-laki\r\n"
            ."Siti Contoh;Jl. Raya Menganti No. 12;081200000002;Perempuan\r\n";
    }

    private static function normalisasiTeksBerkas(string $isi): string
    {
        if (str_starts_with($isi, self::UTF8_BOM)) {
            $isi = substr($isi, strlen(self::UTF8_BOM));
        }

        if (! mb_check_encoding($isi, 'UTF-8')) {
            $dikonversi = mb_convert_encoding($isi, 'UTF-8', 'Windows-1252');
            if (is_string($dikonversi)) {
                $isi = $dikonversi;
            }
        }

        return str_replace(["\r\n", "\r"], "\n", $isi);
    }

    private static function tebakPemisah(string $teks): string
    {
        $panjang = strlen($teks);
        $awal = 0;
        for ($i = 0; $i < $panjang; $i++) {
            $kar = $teks[$i];
            if ($kar === "\n") {
                $awal = $i + 1;
            } elseif ($kar === ' ') {
                continue;
            } elseif ($i + 1 < $panjang && $kar === "\xC2" && $teks[$i + 1] === "\xA0") {
                $i++;
            } else {
                break;
            }
        }

        $hitungan = [
            ';' => 0,
            ',' => 0,
            "\t" => 0,
        ];

        $dalamKutip = false;

        for ($i = $awal; $i < $panjang; $i++) {
            $kar = $teks[$i];

            if ($dalamKutip) {
                if ($kar === '"') {
                    if ($i + 1 < $panjang && $teks[$i + 1] === '"') {
                        $i++;
                    } else {
                        $dalamKutip = false;
                    }
                }

                continue;
            }

            if ($kar === '"') {
                $dalamKutip = true;

                continue;
            }

            if ($kar === "\n") {
                break;
            }

            if (isset($hitungan[$kar])) {
                $hitungan[$kar]++;
            }
        }

        $terbaik = ';';
        $maks = 0;
        foreach ([';', ',', "\t"] as $kandidat) {
            if ($hitungan[$kandidat] > $maks) {
                $maks = $hitungan[$kandidat];
                $terbaik = $kandidat;
            }
        }

        return $terbaik;
    }

    /**
     * Mengurai CSV bergaya RFC 4180 sambil melacak nomor baris fisik awal tiap rekaman.
     *
     * @return list<array{nomor: int, sel: list<string>}>
     */
    private static function parseCsv(string $teks, string $pemisah): array
    {
        $barisList = [];
        $panjang = strlen($teks);
        $sel = '';
        $baris = [];
        $dalamKutip = false;
        $awalSel = true;
        $nomorBaris = 1;
        $nomorBarisMulai = 1;

        for ($i = 0; $i < $panjang; $i++) {
            $kar = $teks[$i];

            if ($dalamKutip) {
                if ($kar === '"') {
                    if ($i + 1 < $panjang && $teks[$i + 1] === '"') {
                        $sel .= '"';
                        $i++;
                    } else {
                        $dalamKutip = false;
                    }
                } else {
                    if ($kar === "\n") {
                        $nomorBaris++;
                    }

                    $sel .= $kar;
                }

                continue;
            }

            if ($awalSel && $kar === '"') {
                $dalamKutip = true;
                $awalSel = false;

                continue;
            }

            if ($kar === $pemisah) {
                $baris[] = $sel;
                $sel = '';
                $awalSel = true;

                continue;
            }

            if ($kar === "\n") {
                $baris[] = $sel;
                if (! self::barisKosong($baris)) {
                    $barisList[] = ['nomor' => $nomorBarisMulai, 'sel' => $baris];
                    if (count($barisList) > self::MAKS_BARIS + 1) {
                        return $barisList;
                    }
                }
                $baris = [];
                $sel = '';
                $awalSel = true;
                $nomorBaris++;
                $nomorBarisMulai = $nomorBaris;

                continue;
            }

            $sel .= $kar;
            $awalSel = false;
        }

        if ($baris !== [] || $sel !== '' || ! $awalSel) {
            $baris[] = $sel;
            if (! self::barisKosong($baris)) {
                $barisList[] = ['nomor' => $nomorBarisMulai, 'sel' => $baris];
            }
        }

        return $barisList;
    }

    /**
     * @param  list<string>  $sel
     */
    private static function barisKosong(array $sel): bool
    {
        foreach ($sel as $isiSel) {
            if (self::rapikanTeks($isiSel) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<string>  $headerSel
     * @return array<string, int>
     */
    private static function petakanHeader(array $headerSel): array
    {
        $peta = [];

        foreach ($headerSel as $indeks => $judul) {
            $dibersihkan = preg_replace('/[\s_]+/u', '', self::rapikanTeks($judul));
            $kunci = mb_strtolower(is_string($dibersihkan) ? $dibersihkan : '', 'UTF-8');

            if (isset(self::PETA_KOLOM[$kunci])) {
                $kolom = self::PETA_KOLOM[$kunci];
                $peta[$kolom] ??= $indeks;
            }
        }

        return $peta;
    }

    /**
     * @param  list<array{nomor: int, sel: list<string>}>  $barisData
     * @param  array<string, int>  $petaKolom
     * @return array{
     *     0: list<array{
     *         nomor: int,
     *         nama: string,
     *         alamat: string,
     *         noWa: ?string,
     *         jenisKelamin: ?JenisKelamin,
     *         kunciNama: ?string,
     *         galat: list<string>,
     *     }>,
     *     1: list<string>,
     *     2: list<string>,
     * }
     */
    private static function validasiBaris(array $barisData, array $petaKolom): array
    {
        $dataJamaah = app(DataJamaah::class);
        $terurai = [];
        $kandidatNama = [];
        $kandidatWa = [];

        foreach ($barisData as $item) {
            $sel = $item['sel'];
            $nama = self::rapikanTeks($sel[$petaKolom['nama']] ?? '');
            $alamat = self::rapikanTeks($sel[$petaKolom['alamat']] ?? '');
            $mentahWa = isset($petaKolom['wa']) ? self::rapikanTeks($sel[$petaKolom['wa']] ?? '') : '';
            $mentahJk = isset($petaKolom['jenis_kelamin']) ? self::rapikanTeks($sel[$petaKolom['jenis_kelamin']] ?? '') : '';

            $galat = [];

            if ($nama === '') {
                $galat[] = 'Nama wajib diisi.';
            } elseif (mb_strlen($nama, 'UTF-8') > self::MAKS_NAMA) {
                $galat[] = 'Nama paling banyak 100 karakter.';
            }

            if ($alamat === '') {
                $galat[] = 'Alamat wajib diisi.';
            } elseif (mb_strlen($alamat, 'UTF-8') > self::MAKS_ALAMAT) {
                $galat[] = 'Alamat paling banyak 255 karakter.';
            }

            $noWa = null;
            if ($mentahWa !== '') {
                try {
                    $noWa = $dataJamaah->normalisasiWa($mentahWa);
                } catch (DonasiException $e) {
                    $galat[] = $e->getMessage();
                }
            }

            [$jenisKelamin, $jkValid] = self::parseJenisKelamin($mentahJk);
            if (! $jkValid) {
                $galat[] = 'Jenis kelamin tidak dikenali.';
            }

            $kunciNama = $nama !== '' ? mb_strtolower($nama, 'UTF-8') : null;
            if ($galat === []) {
                if ($kunciNama !== null) {
                    $kandidatNama[$kunciNama] = true;
                }
                if ($noWa !== null) {
                    $kandidatWa[$noWa] = true;
                }
            }

            $terurai[] = [
                'nomor' => $item['nomor'],
                'nama' => $nama,
                'alamat' => $alamat,
                'noWa' => $noWa,
                'jenisKelamin' => $jenisKelamin,
                'kunciNama' => $kunciNama,
                'galat' => $galat,
            ];
        }

        return [$terurai, array_keys($kandidatNama), array_keys($kandidatWa)];
    }

    /**
     * @return array{0: ?JenisKelamin, 1: bool}
     */
    private static function parseJenisKelamin(string $mentah): array
    {
        if ($mentah === '') {
            return [null, true];
        }

        $dirapikan = preg_replace('/\s+/u', ' ', $mentah);
        $kunci = mb_strtolower(is_string($dirapikan) ? $dirapikan : $mentah, 'UTF-8');

        if (! isset(self::PETA_JENIS_KELAMIN[$kunci])) {
            return [null, false];
        }

        return [self::PETA_JENIS_KELAMIN[$kunci], true];
    }

    /**
     * Memuat nama dan nomor WA yang mungkin cocok dari database dalam satu query tetap.
     *
     * @param  list<string>  $daftarNama
     * @param  list<string>  $daftarWa
     * @return array{0: array<string, true>, 1: array<string, true>}
     */
    private static function muatDataSudahAda(array $daftarNama, array $daftarWa): array
    {
        if ($daftarNama === [] && $daftarWa === []) {
            return [[], []];
        }

        $barisDb = Jamaah::query()
            ->select(['nama', 'no_wa'])
            ->where(function (Builder $query) use ($daftarNama, $daftarWa): void {
                if ($daftarNama !== []) {
                    $placeholders = implode(', ', array_fill(0, count($daftarNama), '?'));
                    $query->whereRaw("LOWER(TRIM(nama)) IN ({$placeholders})", $daftarNama);
                }

                if ($daftarWa !== []) {
                    if ($daftarNama !== []) {
                        $query->orWhereIn('no_wa', $daftarWa);
                    } else {
                        $query->whereIn('no_wa', $daftarWa);
                    }
                }
            })
            ->get();

        $dbNama = [];
        $dbWa = [];

        foreach ($barisDb as $jamaah) {
            $namaKecil = mb_strtolower(self::rapikanTeks((string) $jamaah->nama), 'UTF-8');
            if ($namaKecil !== '') {
                $dbNama[$namaKecil] = true;
            }

            if (is_string($jamaah->no_wa) && $jamaah->no_wa !== '') {
                $dbWa[$jamaah->no_wa] = true;
            }
        }

        return [$dbNama, $dbWa];
    }

    /**
     * @param  list<array{
     *     nomor: int,
     *     nama: string,
     *     alamat: string,
     *     noWa: ?string,
     *     jenisKelamin: ?JenisKelamin,
     *     kunciNama: ?string,
     *     galat: list<string>,
     * }>  $terurai
     * @param  array<string, true>  $dbNama
     * @param  array<string, true>  $dbWa
     * @return array<int, BarisImpor>
     */
    private static function susunHasil(array $terurai, array $dbNama, array $dbWa): array
    {
        $hasil = [];
        $terlihatNama = [];
        $terlihatWa = [];

        foreach ($terurai as $row) {
            $kunciNama = $row['kunciNama'];
            $noWa = $row['noWa'];

            if ($row['galat'] !== []) {
                $status = BarisImpor::STATUS_SALAH;
                $alasan = $row['galat'];
            } else {
                $duplikat = [];

                if ($kunciNama !== null) {
                    if (isset($dbNama[$kunciNama])) {
                        $duplikat[] = 'Nama sama dengan data yang sudah ada';
                    }
                    if (isset($terlihatNama[$kunciNama])) {
                        $duplikat[] = "Nama sama dengan baris {$terlihatNama[$kunciNama]}";
                    }
                }

                if ($noWa !== null) {
                    if (isset($dbWa[$noWa])) {
                        $duplikat[] = 'Nomor sama dengan data yang sudah ada';
                    }
                    if (isset($terlihatWa[$noWa])) {
                        $duplikat[] = "Nomor sama dengan baris {$terlihatWa[$noWa]}";
                    }
                }

                $status = $duplikat !== [] ? BarisImpor::STATUS_MUNGKIN_SAMA : BarisImpor::STATUS_SIAP;
                $alasan = $duplikat;

                if ($kunciNama !== null) {
                    $terlihatNama[$kunciNama] ??= $row['nomor'];
                }
                if ($noWa !== null) {
                    $terlihatWa[$noWa] ??= $row['nomor'];
                }
            }

            $hasil[] = new BarisImpor(
                nomor: $row['nomor'],
                nama: $row['nama'],
                alamat: $row['alamat'],
                noWa: $noWa,
                jenisKelamin: $row['jenisKelamin'],
                status: $status,
                alasan: $alasan,
            );
        }

        return $hasil;
    }

    private static function rapikanTeks(string $teks): string
    {
        $hasil = preg_replace('/\A\s+|\s+\z/u', '', $teks);

        return is_string($hasil) ? $hasil : trim($teks);
    }
}

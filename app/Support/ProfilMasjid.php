<?php

namespace App\Support;

use App\Exceptions\DonasiException;
use App\Exceptions\KontenException;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ProfilMasjid
{
    private const string KUNCI_SETTING = 'profil';

    /** @var array<int, string> */
    private const array HOST_PETA_DIIZINKAN_DENGAN_PATH = [
        'www.google.com',
        'google.com',
        'goo.gl',
    ];

    /**
     * Mengambil seluruh data profil masjid dari pengaturan dengan bawaan config untuk lima kolom awal.
     *
     * @return array{
     *     alamat: ?string,
     *     tahun_berdiri: ?int,
     *     luas_tanah_m2: ?int,
     *     luas_bangunan_m2: ?int,
     *     status_tanah: ?string,
     *     sejarah: ?string,
     *     visi: ?string,
     *     misi: ?string,
     *     tautan_peta: ?string,
     *     no_wa: ?string,
     *     email: ?string,
     * }
     */
    public static function ambil(): array
    {
        $bawaan = [
            'alamat' => self::normalisasiTeks(config('masjid.alamat')),
            'tahun_berdiri' => self::normalisasiAngkaDariDb(config('masjid.tahun_berdiri')),
            'luas_tanah_m2' => self::normalisasiAngkaDariDb(config('masjid.luas_tanah_m2')),
            'luas_bangunan_m2' => self::normalisasiAngkaDariDb(config('masjid.luas_bangunan_m2')),
            'status_tanah' => self::normalisasiTeks(config('masjid.status_tanah')),
            'sejarah' => null,
            'visi' => null,
            'misi' => null,
            'tautan_peta' => null,
            'no_wa' => null,
            'email' => null,
        ];

        $tersimpan = Setting::get(self::KUNCI_SETTING);
        if (! is_array($tersimpan)) {
            return $bawaan;
        }

        if (array_key_exists('alamat', $tersimpan)) {
            $bawaan['alamat'] = self::normalisasiTeks($tersimpan['alamat']);
        }

        if (array_key_exists('tahun_berdiri', $tersimpan)) {
            $bawaan['tahun_berdiri'] = self::normalisasiAngkaDariDb($tersimpan['tahun_berdiri']);
        }

        if (array_key_exists('luas_tanah_m2', $tersimpan)) {
            $bawaan['luas_tanah_m2'] = self::normalisasiAngkaDariDb($tersimpan['luas_tanah_m2']);
        }

        if (array_key_exists('luas_bangunan_m2', $tersimpan)) {
            $bawaan['luas_bangunan_m2'] = self::normalisasiAngkaDariDb($tersimpan['luas_bangunan_m2']);
        }

        if (array_key_exists('status_tanah', $tersimpan)) {
            $bawaan['status_tanah'] = self::normalisasiTeks($tersimpan['status_tanah']);
        }

        foreach (['sejarah', 'visi', 'misi'] as $kolomHtml) {
            if (array_key_exists($kolomHtml, $tersimpan)) {
                $bawaan[$kolomHtml] = self::normalisasiHtml($tersimpan[$kolomHtml]);
            }
        }

        if (array_key_exists('tautan_peta', $tersimpan)) {
            $peta = self::normalisasiTeks($tersimpan['tautan_peta']);
            $bawaan['tautan_peta'] = $peta !== null && self::tautanPetaSah($peta) ? $peta : null;
        }

        if (array_key_exists('no_wa', $tersimpan)) {
            $bawaan['no_wa'] = self::normalisasiWaDariDb($tersimpan['no_wa']);
        }

        if (array_key_exists('email', $tersimpan)) {
            $email = self::normalisasiEmail($tersimpan['email']);
            $bawaan['email'] = $email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
                ? $email
                : null;
        }

        return $bawaan;
    }

    /**
     * Menyimpan perubahan profil masjid oleh Sekretariat dan membuang kunci asing.
     *
     * @param  array<string, mixed>  $data
     */
    public static function simpan(array $data, User $oleh): void
    {
        Gate::forUser($oleh)->authorize('ubahProfilMasjid');

        $profil = self::ambil();

        if (array_key_exists('alamat', $data)) {
            $profil['alamat'] = self::normalisasiTeks($data['alamat']);
        }

        if (array_key_exists('tahun_berdiri', $data)) {
            $profil['tahun_berdiri'] = self::normalisasiAngkaInput($data['tahun_berdiri']);
        }

        if (array_key_exists('luas_tanah_m2', $data)) {
            $profil['luas_tanah_m2'] = self::normalisasiAngkaInput($data['luas_tanah_m2']);
        }

        if (array_key_exists('luas_bangunan_m2', $data)) {
            $profil['luas_bangunan_m2'] = self::normalisasiAngkaInput($data['luas_bangunan_m2']);
        }

        if (array_key_exists('status_tanah', $data)) {
            $profil['status_tanah'] = self::normalisasiTeks($data['status_tanah']);
        }

        foreach (['sejarah', 'visi', 'misi'] as $kolomHtml) {
            if (array_key_exists($kolomHtml, $data)) {
                $profil[$kolomHtml] = self::normalisasiHtml($data[$kolomHtml]);
            }
        }

        if (array_key_exists('tautan_peta', $data)) {
            $peta = self::normalisasiTeks($data['tautan_peta']);
            if ($peta !== null && ! self::tautanPetaSah($peta)) {
                throw new KontenException('Tautan peta harus berasal dari Google Maps (https).');
            }

            $profil['tautan_peta'] = $peta;
        }

        if (array_key_exists('no_wa', $data)) {
            $profil['no_wa'] = app(DataJamaah::class)->normalisasiWa(
                is_scalar($data['no_wa']) ? (string) $data['no_wa'] : null,
            );
        }

        if (array_key_exists('email', $data)) {
            $email = self::normalisasiEmail($data['email']);
            if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw new KontenException('Alamat email tidak valid.');
            }

            $profil['email'] = $email;
        }

        Setting::put(self::KUNCI_SETTING, $profil);
    }

    /**
     * Mengembalikan nomor WhatsApp resmi masjid dalam bentuk digit saja untuk tautan wa.me.
     */
    public static function nomorWaMe(): ?string
    {
        $noWa = self::ambil()['no_wa'];
        if ($noWa === null) {
            return null;
        }

        $digit = preg_replace('/[^0-9]+/', '', $noWa);

        return is_string($digit) && $digit !== '' ? $digit : null;
    }

    /**
     * Mengembalikan nomor WhatsApp resmi masjid dalam format tampil (08xx-xxxx-xxxx atau +…).
     */
    public static function nomorWaTampil(): ?string
    {
        $noWa = self::ambil()['no_wa'];
        if ($noWa === null) {
            return null;
        }

        if (str_starts_with($noWa, '62')) {
            return implode('-', str_split('0'.substr($noWa, 2), 4));
        }

        return $noWa;
    }

    /**
     * Memeriksa apakah tautan peta berasal dari Google Maps berprotokol https tanpa userinfo atau port.
     */
    public static function tautanPetaSah(mixed $nilai): bool
    {
        if (! is_string($nilai) || $nilai === '') {
            return false;
        }

        if ($nilai !== trim($nilai) || preg_match('/[\x00-\x20\x7F]/', $nilai) === 1) {
            return false;
        }

        if (! str_starts_with(strtolower($nilai), 'https://')) {
            return false;
        }

        $tanpaSkema = substr($nilai, 8);
        if (! preg_match('/^([^\/?#]+)(?:[\/?#].*)?$/', $tanpaSkema, $cocok)) {
            return false;
        }

        $authority = $cocok[1];
        if (str_contains($authority, '@') || str_contains($authority, ':') || str_contains($authority, '\\')) {
            return false;
        }

        if (filter_var($nilai, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $bagian = parse_url($nilai);
        if (! is_array($bagian) || isset($bagian['user']) || isset($bagian['pass']) || isset($bagian['port'])) {
            return false;
        }

        $skema = strtolower((string) ($bagian['scheme'] ?? ''));
        $host = strtolower((string) ($bagian['host'] ?? ''));
        $path = (string) ($bagian['path'] ?? '');

        if ($skema !== 'https') {
            return false;
        }

        if ($host === 'maps.app.goo.gl') {
            return true;
        }

        if (in_array($host, self::HOST_PETA_DIIZINKAN_DENGAN_PATH, true)) {
            return $path === '/maps' || str_starts_with($path, '/maps/');
        }

        return false;
    }

    private static function normalisasiTeks(mixed $nilai): ?string
    {
        if (! is_scalar($nilai)) {
            return null;
        }

        $hasil = trim((string) $nilai);

        return $hasil !== '' ? $hasil : null;
    }

    private static function normalisasiAngkaInput(mixed $nilai): ?int
    {
        if ($nilai === null || (is_string($nilai) && trim($nilai) === '')) {
            return null;
        }

        if (is_int($nilai)) {
            if ($nilai < 1) {
                throw new KontenException('Nilai angka harus lebih dari nol.');
            }

            return $nilai;
        }

        if (is_string($nilai) && preg_match('/^\d+$/', trim($nilai)) === 1) {
            $angka = (int) trim($nilai);
            if ($angka < 1) {
                throw new KontenException('Nilai angka harus lebih dari nol.');
            }

            return $angka;
        }

        throw new KontenException('Nilai harus berupa bilangan bulat positif.');
    }

    private static function normalisasiAngkaDariDb(mixed $nilai): ?int
    {
        if (is_int($nilai)) {
            return $nilai > 0 ? $nilai : null;
        }

        if (is_string($nilai) && preg_match('/^\d+$/', trim($nilai)) === 1) {
            $angka = (int) trim($nilai);

            return $angka > 0 ? $angka : null;
        }

        return null;
    }

    private static function normalisasiHtml(mixed $nilai): ?string
    {
        if (! is_string($nilai) || trim($nilai) === '') {
            return null;
        }

        $bersih = HtmlBersih::dari($nilai);

        return HtmlBersih::kosong($bersih) ? null : $bersih;
    }

    private static function normalisasiWaDariDb(mixed $nilai): ?string
    {
        if (! is_scalar($nilai)) {
            return null;
        }

        try {
            return app(DataJamaah::class)->normalisasiWa((string) $nilai);
        } catch (DonasiException) {
            return null;
        }
    }

    private static function normalisasiEmail(mixed $nilai): ?string
    {
        $teks = self::normalisasiTeks($nilai);

        return $teks !== null ? Str::lower($teks) : null;
    }
}

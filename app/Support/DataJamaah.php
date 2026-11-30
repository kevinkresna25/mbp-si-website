<?php

namespace App\Support;

use App\Enums\JenisKelamin;
use App\Enums\Wilayah;
use App\Exceptions\DonasiException;
use App\Models\Jamaah;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class DataJamaah
{
    private const int MAX_NAMA = 100;

    private const int MAX_ALAMAT = 255;

    private const int MAX_WA_INPUT = 100;

    private const string PESAN_WA_TIDAK_VALID = 'Nomor WhatsApp tidak valid. Tulis nomor HP, mis. 0812xxxxxxxx, atau nomor luar negeri diawali +, mis. +65xxxxxxxx.';

    /**
     * Menormalkan nomor WhatsApp ke format 62…, +… untuk nomor luar negeri, atau null bila kosong.
     */
    public function normalisasiWa(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        if (mb_strlen($input) > self::MAX_WA_INPUT) {
            throw new DonasiException(self::PESAN_WA_TIDAK_VALID);
        }

        if ($this->cocokRegex('/^\s*$/u', $input)) {
            return null;
        }

        if ($this->cocokRegex('/[0-9].*\p{L}.*[0-9]/su', $input)) {
            throw new DonasiException(self::PESAN_WA_TIDAK_VALID);
        }

        if ($this->cocokRegex('/[\/(,;&][^0-9]*[0-9]{1,2}[^0-9]*$/u', $input)) {
            throw new DonasiException(self::PESAN_WA_TIDAK_VALID);
        }

        $adaPlus = $this->cocokRegex('/^[^0-9]*\+[^\p{L}0-9]*[0-9]/u', $input);
        $angka = $this->ambilAngka($input);

        $luar = str_starts_with($angka, '00') || ($adaPlus && ! str_starts_with($angka, '0'));
        if ($luar) {
            $tanpaNolKurung = preg_replace('/\(\s*0\s*\)/u', '', $input);
            if ($tanpaNolKurung === null) {
                throw new DonasiException(self::PESAN_WA_TIDAK_VALID);
            }

            $angka = $this->ambilAngka($tanpaNolKurung);
        }

        $dari00 = false;
        if (str_starts_with($angka, '00')) {
            $angka = substr($angka, 2);
            $dari00 = true;
        }

        if ($dari00 && str_starts_with($angka, '8')) {
            throw new DonasiException(self::PESAN_WA_TIDAK_VALID);
        }

        $nasional = null;
        if (str_starts_with($angka, '62')) {
            $sisa = substr($angka, 2);
            $nasional = str_starts_with($sisa, '0') ? substr($sisa, 1) : $sisa;
        } elseif (! $luar) {
            if (str_starts_with($angka, '0')) {
                $nasional = substr($angka, 1);
            } elseif (str_starts_with($angka, '8')) {
                $nasional = $angka;
            }
        }

        if ($nasional !== null && $this->cocokRegex('/^8[0-9]{7,12}$/', $nasional)) {
            return '62'.$nasional;
        }

        if ($luar && ! str_starts_with($angka, '62') && $this->cocokRegex('/^[1-9][0-9]{7,14}$/', $angka)) {
            return '+'.$angka;
        }

        throw new DonasiException(self::PESAN_WA_TIDAK_VALID);
    }

    /**
     * Merapikan alamat dan memastikan wajib diisi serta tidak melebihi 255 karakter sesudah dirapikan.
     */
    public function validasiAlamat(?string $input): string
    {
        $alamat = Rapikan::alamat($input ?? '');
        if ($alamat === '') {
            throw new DonasiException('Alamat wajib diisi.');
        }
        if (mb_strlen($alamat, 'UTF-8') > self::MAX_ALAMAT) {
            throw new DonasiException('Alamat paling banyak 255 karakter.');
        }

        return $alamat;
    }

    /**
     * Membuat atau memperbarui Data Diri Jamaah milik pengguna tanpa mengubah email maupun catatan pengurus.
     *
     * @param  array{nama?: ?string, no_wa?: ?string, jenis_kelamin?: JenisKelamin|string|null, alamat?: ?string}  $data
     */
    public function simpanDataDiri(User $oleh, array $data): Jamaah
    {
        $nama = trim((string) ($data['nama'] ?? ''));
        if ($nama === '') {
            throw new DonasiException('Nama wajib diisi.');
        }
        if (mb_strlen($nama) > self::MAX_NAMA) {
            throw new DonasiException('Nama paling banyak 100 karakter.');
        }

        $noWa = $this->normalisasiWa(isset($data['no_wa']) ? (string) $data['no_wa'] : null);
        if ($noWa === null) {
            throw new DonasiException('Nomor WhatsApp wajib diisi.');
        }

        $jenisKelamin = $this->parseJenisKelamin($data['jenis_kelamin'] ?? null);

        $alamat = $this->validasiAlamat(isset($data['alamat']) ? (string) $data['alamat'] : null);

        $jamaah = DB::transaction(function () use ($oleh, $nama, $noWa, $jenisKelamin, $alamat): Jamaah {
            User::query()->whereKey($oleh->id)->lockForUpdate()->firstOrFail();

            $atribut = [
                'nama' => $nama,
                'no_wa' => $noWa,
                'jenis_kelamin' => $jenisKelamin,
                'alamat' => $alamat,
            ];

            $existing = Jamaah::query()->where('user_id', $oleh->id)->lockForUpdate()->first();
            if ($existing !== null) {
                $existing->update($atribut);

                return $existing->refresh();
            }

            $emailAkun = Str::lower(trim((string) $oleh->email));
            $emailSudahDipakai = $emailAkun !== '' && Jamaah::query()->where('email', $emailAkun)->exists();

            return Jamaah::create([
                ...$atribut,
                'user_id' => $oleh->id,
                'email' => $emailSudahDipakai || $emailAkun === '' ? null : $emailAkun,
            ]);
        });

        $oleh->setRelation('jamaah', $jamaah);

        return $jamaah;
    }

    /**
     * Menautkan akun ke catatan Jamaah tanpa akun yang memiliki email Google yang sama persis.
     */
    public function tautkanLewatEmail(User $user): ?Jamaah
    {
        $email = Str::lower(trim((string) $user->email));
        if ($email === '') {
            return null;
        }

        $tertaut = DB::transaction(function () use ($user, $email): ?Jamaah {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (Jamaah::query()->where('user_id', $user->id)->exists()) {
                return null;
            }

            $jamaah = Jamaah::query()
                ->whereNull('user_id')
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if ($jamaah === null) {
                return null;
            }

            $jamaah->update(['user_id' => $user->id]);

            return $jamaah->refresh();
        });

        if ($tertaut !== null) {
            $user->setRelation('jamaah', $tertaut);
        }

        return $tertaut;
    }

    /**
     * Menggabungkan dua catatan Jamaah oleh pengurus Data Jamaah; catatan lain dihapus sebelum catatan tetap disimpan.
     */
    public function gabungkan(Jamaah $tetap, Jamaah $lain, User $oleh): Jamaah
    {
        Gate::forUser($oleh)->authorize('gabungkan', $tetap);

        if ($tetap->id === $lain->id) {
            throw new DonasiException('Pilih dua data yang berbeda.');
        }

        $hasil = DB::transaction(function () use ($tetap, $lain): Jamaah {
            // Mengunci kedua baris dalam urutan ID menaik agar penggabungan bersamaan tidak deadlock.
            $urutanKunci = $tetap->id < $lain->id ? [$tetap->id, $lain->id] : [$lain->id, $tetap->id];
            $baris = [];
            foreach ($urutanKunci as $id) {
                $baris[$id] = Jamaah::query()->lockForUpdate()->findOrFail($id);
            }

            $tetapKunci = $baris[$tetap->id];
            $lainKunci = $baris[$lain->id];

            if ($tetapKunci->user_id !== null && $lainKunci->user_id !== null) {
                throw new DonasiException('Kedua data sudah punya akun; tidak bisa digabung.');
            }

            $catatanGabung = collect([$tetapKunci->catatan, $lainKunci->catatan])
                ->filter(fn (?string $item): bool => filled($item))
                ->implode("\n");

            $ambilAlamatLain = ! filled($tetapKunci->alamat) && filled($lainKunci->alamat);

            $atribut = [
                'user_id' => $tetapKunci->user_id ?? $lainKunci->user_id,
                'no_wa' => filled($tetapKunci->no_wa) ? $tetapKunci->no_wa : $lainKunci->no_wa,
                'jenis_kelamin' => $tetapKunci->jenis_kelamin ?? $lainKunci->jenis_kelamin,
                'alamat' => $ambilAlamatLain ? $lainKunci->alamat : $tetapKunci->alamat,
                'wilayah' => $ambilAlamatLain ? $lainKunci->wilayah : $tetapKunci->wilayah,
                'wilayah_manual' => $ambilAlamatLain ? $lainKunci->wilayah_manual : $tetapKunci->wilayah_manual,
                'email' => filled($tetapKunci->email) ? $tetapKunci->email : $lainKunci->email,
                'catatan' => $catatanGabung !== '' ? $catatanGabung : null,
            ];

            // Hapus catatan lain terlebih dahulu agar pemindahan user_id dan email tidak bentrok dengan indeks unik.
            $lainKunci->delete();
            $tetapKunci->updateQuietly($atribut);

            return $tetapKunci->refresh();
        });

        $tetap->refresh();

        return $hasil;
    }

    /**
     * Menetapkan Wilayah Jamaah secara manual oleh pengurus Data Jamaah, atau mengembalikannya ke deteksi alamat.
     */
    public function tetapkanWilayah(Jamaah $jamaah, ?Wilayah $wilayah, User $oleh): Jamaah
    {
        Gate::forUser($oleh)->authorize('update', $jamaah);

        if ($wilayah === Wilayah::PerluDicek) {
            throw new DonasiException('Pilih Dalam perum atau Luar perum.');
        }

        $hasil = DB::transaction(function () use ($jamaah, $wilayah): Jamaah {
            $terkunci = Jamaah::query()->lockForUpdate()->findOrFail($jamaah->id);

            $terkunci->update($wilayah === null
                ? [
                    'wilayah' => DeteksiWilayah::dari($terkunci->alamat),
                    'wilayah_manual' => false,
                ]
                : [
                    'wilayah' => $wilayah,
                    'wilayah_manual' => true,
                ]);

            return $terkunci->refresh();
        });

        $jamaah->refresh();

        return $hasil;
    }

    private function parseJenisKelamin(mixed $nilai): JenisKelamin
    {
        if ($nilai instanceof JenisKelamin) {
            return $nilai;
        }

        $parsed = is_string($nilai) ? JenisKelamin::tryFrom($nilai) : null;
        if ($parsed === null) {
            throw new DonasiException('Jenis kelamin wajib dipilih.');
        }

        return $parsed;
    }

    private function cocokRegex(string $pola, string $subjek): bool
    {
        $hasil = preg_match($pola, $subjek);
        if ($hasil === false) {
            throw new DonasiException(self::PESAN_WA_TIDAK_VALID);
        }

        return $hasil === 1;
    }

    private function ambilAngka(string $teks): string
    {
        $angka = preg_replace('/[^0-9]+/u', '', $teks);
        if ($angka === null) {
            throw new DonasiException(self::PESAN_WA_TIDAK_VALID);
        }

        return $angka;
    }
}

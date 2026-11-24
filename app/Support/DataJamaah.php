<?php

namespace App\Support;

use App\Enums\JenisKelamin;
use App\Exceptions\DonasiException;
use App\Models\Jamaah;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class DataJamaah
{
    private const int MAX_NAMA = 100;

    private const int MAX_BLOK = 20;

    private const int MAX_ALAMAT = 255;

    /**
     * Menormalkan nomor WhatsApp ke format 62… atau null bila kosong.
     */
    public function normalisasiWa(?string $input): ?string
    {
        if ($input === null || trim($input) === '') {
            return null;
        }

        $angka = preg_replace('/\D+/', '', $input) ?? '';

        if (str_starts_with($angka, '0')) {
            $angka = '62'.substr($angka, 1);
        } elseif (str_starts_with($angka, '8')) {
            $angka = '62'.$angka;
        }

        if (preg_match('/^62\d{8,13}$/', $angka) !== 1) {
            throw new DonasiException('Nomor WhatsApp tidak valid.');
        }

        return $angka;
    }

    /**
     * Membuat atau memperbarui Data Diri Jamaah milik pengguna tanpa mengubah email maupun catatan pengurus.
     *
     * @param  array{nama?: ?string, no_wa?: ?string, jenis_kelamin?: JenisKelamin|string|null, di_bukit_palma?: mixed, blok?: ?string, alamat?: ?string}  $data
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
        $jenisKelamin = $this->parseJenisKelamin($data['jenis_kelamin'] ?? null);
        $diBukitPalma = filter_var($data['di_bukit_palma'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $blok = null;
        $alamat = null;

        if ($diBukitPalma) {
            $blok = trim((string) ($data['blok'] ?? ''));
            if ($blok === '') {
                throw new DonasiException('Blok dan nomor rumah wajib diisi.');
            }
            if (mb_strlen($blok) > self::MAX_BLOK) {
                throw new DonasiException('Blok dan nomor rumah paling banyak 20 karakter.');
            }
        } else {
            $alamat = trim((string) ($data['alamat'] ?? ''));
            if ($alamat === '') {
                throw new DonasiException('Alamat wajib diisi.');
            }
            if (mb_strlen($alamat) > self::MAX_ALAMAT) {
                throw new DonasiException('Alamat paling banyak 255 karakter.');
            }
        }

        $jamaah = DB::transaction(function () use ($oleh, $nama, $noWa, $jenisKelamin, $diBukitPalma, $blok, $alamat): Jamaah {
            User::query()->whereKey($oleh->id)->lockForUpdate()->firstOrFail();

            $atribut = [
                'nama' => $nama,
                'no_wa' => $noWa,
                'jenis_kelamin' => $jenisKelamin,
                'di_bukit_palma' => $diBukitPalma,
                'blok' => $blok,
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

            $atribut = [
                'user_id' => $tetapKunci->user_id ?? $lainKunci->user_id,
                'no_wa' => filled($tetapKunci->no_wa) ? $tetapKunci->no_wa : $lainKunci->no_wa,
                'blok' => filled($tetapKunci->blok) ? $tetapKunci->blok : $lainKunci->blok,
                'alamat' => filled($tetapKunci->alamat) ? $tetapKunci->alamat : $lainKunci->alamat,
                'email' => filled($tetapKunci->email) ? $tetapKunci->email : $lainKunci->email,
                'catatan' => $catatanGabung !== '' ? $catatanGabung : null,
            ];

            // Hapus catatan lain terlebih dahulu agar pemindahan user_id dan email tidak bentrok dengan indeks unik.
            $lainKunci->delete();
            $tetapKunci->update($atribut);

            return $tetapKunci->refresh();
        });

        $tetap->refresh();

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
}

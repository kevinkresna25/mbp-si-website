<?php

namespace App\Support;

use App\Exceptions\KontenException;
use App\Models\PesanKontak;
use Illuminate\Support\Facades\RateLimiter;

class Kontak
{
    private const int MAX_NAMA = 100;

    private const int MAX_KONTAK = 100;

    private const int MAX_PESAN = 2000;

    private const int BATAS_PER_IP = 3;

    private const int JENDELA_IP_DETIK = 600;

    private const int BATAS_GLOBAL = 30;

    private const int JENDELA_GLOBAL_DETIK = 3600;

    private const string KUNCI_GLOBAL = 'kontak:semua';

    /**
     * Memvalidasi, membatasi laju pengiriman berdasarkan hash kunci IP dan global, lalu menyimpan pesan kontak.
     *
     * @param  array{nama?: mixed, kontak?: mixed, pesan?: mixed}  $data
     */
    public static function kirim(array $data, string $kunciBatas): PesanKontak
    {
        $nama = self::bersihkanTeks($data['nama'] ?? null);
        if ($nama === '') {
            throw new KontenException('Nama wajib diisi.');
        }
        if (mb_strlen($nama) > self::MAX_NAMA) {
            throw new KontenException('Nama paling banyak 100 karakter.');
        }

        $kontak = self::bersihkanTeks($data['kontak'] ?? null);
        if ($kontak === '') {
            throw new KontenException('WhatsApp atau email wajib diisi.');
        }
        if (mb_strlen($kontak) > self::MAX_KONTAK) {
            throw new KontenException('WhatsApp atau email paling banyak 100 karakter.');
        }

        $pesan = self::bersihkanTeks($data['pesan'] ?? null);
        if ($pesan === '') {
            throw new KontenException('Pesan wajib diisi.');
        }
        if (mb_strlen($pesan) > self::MAX_PESAN) {
            throw new KontenException('Pesan paling banyak 2000 karakter.');
        }

        $kunciIp = 'kontak:ip:'.hash('sha256', $kunciBatas);

        if (
            RateLimiter::tooManyAttempts($kunciIp, self::BATAS_PER_IP)
            || RateLimiter::tooManyAttempts(self::KUNCI_GLOBAL, self::BATAS_GLOBAL)
        ) {
            throw new KontenException('Terlalu banyak pesan. Coba lagi beberapa menit lagi.');
        }

        RateLimiter::hit($kunciIp, self::JENDELA_IP_DETIK);
        RateLimiter::hit(self::KUNCI_GLOBAL, self::JENDELA_GLOBAL_DETIK);

        return PesanKontak::create([
            'nama' => $nama,
            'kontak' => $kontak,
            'pesan' => $pesan,
        ]);
    }

    private static function bersihkanTeks(mixed $nilai): string
    {
        if (! is_scalar($nilai)) {
            return '';
        }

        $normal = str_replace(["\r\n", "\r"], "\n", (string) $nilai);

        return trim($normal);
    }
}

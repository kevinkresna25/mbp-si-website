<?php

namespace App\Support;

use App\Exceptions\KontenException;
use App\Models\PesanKontak;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

class Kontak
{
    private const int MAX_NAMA = 100;

    private const int MAX_KONTAK = 100;

    private const int MAX_PESAN = 2000;

    private const int BATAS_PER_IP = 3;

    private const int JENDELA_IP_DETIK = 600;

    private const int BATAS_GLOBAL = 200;

    private const int JENDELA_GLOBAL_DETIK = 3600;

    private const string KUNCI_GLOBAL = 'kontak:semua';

    /**
     * Memvalidasi, membatasi laju pengiriman berdasarkan hash kunci IP dan global, lalu menyimpan pesan kontak.
     *
     * @param  array{nama?: mixed, kontak?: mixed, pesan?: mixed}  $data
     */
    public static function kirim(array $data, string $kunciBatas, ?User $pengirim = null): PesanKontak
    {
        $jamaahPengirim = ($pengirim !== null && $pengirim->dataDiriLengkap())
            ? $pengirim->jamaah()->first()
            : null;
        $pakaiDataDiri = $jamaahPengirim !== null && $jamaahPengirim->dataDiriLengkap();

        $dibersihkan = [
            'nama' => self::bersihkanTeks($pakaiDataDiri ? $jamaahPengirim->nama : ($data['nama'] ?? null)),
            'kontak' => self::bersihkanTeks($pakaiDataDiri ? $jamaahPengirim->no_wa : ($data['kontak'] ?? null)),
            'pesan' => self::bersihkanTeks($data['pesan'] ?? null),
        ];

        $validator = Validator::make($dibersihkan, [
            'nama' => ['required', 'string', 'max:'.self::MAX_NAMA],
            'kontak' => ['required', 'string', 'max:'.self::MAX_KONTAK],
            'pesan' => ['required', 'string', 'max:'.self::MAX_PESAN],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'nama.max' => 'Nama paling banyak '.self::MAX_NAMA.' karakter.',
            'kontak.required' => 'WhatsApp atau email wajib diisi.',
            'kontak.max' => 'WhatsApp atau email paling banyak '.self::MAX_KONTAK.' karakter.',
            'pesan.required' => 'Pesan wajib diisi.',
            'pesan.max' => 'Pesan paling banyak '.self::MAX_PESAN.' karakter.',
        ]);

        if ($validator->fails()) {
            throw KontenException::dariValidasi($validator->errors());
        }

        $kunciIp = 'kontak:ip:'.hash('sha256', $kunciBatas);

        if (RateLimiter::hit($kunciIp, self::JENDELA_IP_DETIK) > self::BATAS_PER_IP) {
            throw new KontenException('Terlalu banyak pesan. Coba lagi beberapa menit lagi.');
        }

        if (RateLimiter::hit(self::KUNCI_GLOBAL, self::JENDELA_GLOBAL_DETIK) > self::BATAS_GLOBAL) {
            throw new KontenException('Terlalu banyak pesan. Coba lagi beberapa menit lagi.');
        }

        return PesanKontak::create([
            ...$dibersihkan,
            'user_id' => $pakaiDataDiri ? $pengirim?->getKey() : null,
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

<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class TautanAlbum implements ValidationRule
{
    private const string PESAN = 'Tautan album harus dari Google Photos atau Google Drive.';

    /** @var array<int, string> */
    private const array HOST_DIIZINKAN = [
        'photos.app.goo.gl',
        'photos.google.com',
        'drive.google.com',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->tautanSah($value)) {
            $fail(self::PESAN);
        }
    }

    private function tautanSah(mixed $nilai): bool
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

        if (! in_array(strtolower($authority), self::HOST_DIIZINKAN, true)) {
            return false;
        }

        if (filter_var($nilai, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $bagian = parse_url($nilai);
        if (! is_array($bagian)) {
            return false;
        }

        if (isset($bagian['user']) || isset($bagian['pass']) || isset($bagian['port'])) {
            return false;
        }

        $skema = strtolower((string) ($bagian['scheme'] ?? ''));
        $host = strtolower((string) ($bagian['host'] ?? ''));

        return $skema === 'https' && in_array($host, self::HOST_DIIZINKAN, true);
    }
}

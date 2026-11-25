<?php

namespace App\Http\Controllers;

use App\Models\Kabar;
use App\Models\Kegiatan;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KontenController extends Controller
{
    public function gambarKegiatan(Kegiatan $kegiatan): StreamedResponse
    {
        if (! $kegiatan->tampil) {
            abort(404);
        }

        return $this->responGambarPublik($kegiatan->gambar, 'kegiatan');
    }

    public function gambarKabar(Kabar $kabar): StreamedResponse
    {
        if (! $kabar->tampil) {
            abort(404);
        }

        return $this->responGambarPublik($kabar->gambar, 'kabar');
    }

    private function responGambarPublik(?string $path, string $direktori): StreamedResponse
    {
        if (! $this->pathBerkasValid($path, $direktori)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function pathBerkasValid(?string $path, string $direktori): bool
    {
        return ! blank($path)
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\')
            && str_starts_with($path, $direktori.'/')
            && Storage::disk('local')->exists($path);
    }
}

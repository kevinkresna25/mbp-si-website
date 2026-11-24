<?php

namespace App\Http\Controllers;

use App\Models\Kampanye;
use App\Models\KanalDonasi;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DonasiController extends Controller
{
    public function qris(KanalDonasi $kanal): StreamedResponse
    {
        if (! $kanal->aktif) {
            abort(404);
        }

        return $this->responGambarPublik($kanal->qris, 'kanal-qris');
    }

    public function gambarKampanye(Kampanye $kampanye): StreamedResponse
    {
        if (! $kampanye->aktif) {
            abort(404);
        }

        return $this->responGambarPublik($kampanye->gambar, 'kampanye');
    }

    private function responGambarPublik(?string $path, string $direktori): StreamedResponse
    {
        if (
            blank($path)
            || str_contains($path, '..')
            || str_contains($path, '\\')
            || ! str_starts_with($path, $direktori.'/')
            || ! Storage::disk('local')->exists($path)
        ) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}

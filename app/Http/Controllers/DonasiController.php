<?php

namespace App\Http\Controllers;

use App\Models\Kampanye;
use App\Models\KanalDonasi;
use App\Models\KonfirmasiDonasi;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DonasiController extends Controller
{
    public function qris(KanalDonasi $kanal): StreamedResponse
    {
        if (! $kanal->aktif || ! $kanal->rekening?->aktif) {
            abort(404);
        }

        return $this->responGambar($kanal->qris, 'kanal-qris', 'private, max-age=3600');
    }

    public function gambarKampanye(Kampanye $kampanye): StreamedResponse
    {
        if (! $kampanye->aktif) {
            abort(404);
        }

        return $this->responGambar($kampanye->gambar, 'kampanye', 'public, max-age=3600');
    }

    public function bukti(KonfirmasiDonasi $konfirmasi): StreamedResponse
    {
        Gate::authorize('view', $konfirmasi);

        $path = $konfirmasi->bukti;

        if (! $this->pathBerkasValid($path, 'bukti-donasi')) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function responGambar(?string $path, string $direktori, string $cacheControl): StreamedResponse
    {
        if (! $this->pathBerkasValid($path, $direktori)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $cacheControl,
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

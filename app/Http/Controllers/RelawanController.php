<?php

namespace App\Http\Controllers;

use App\Models\KlaimRelawan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RelawanController extends Controller
{
    public function bukti(KlaimRelawan $klaim): StreamedResponse
    {
        Gate::authorize('view', $klaim);

        $path = $klaim->bukti;

        if (! $this->pathBerkasValid($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function pathBerkasValid(?string $path): bool
    {
        return ! blank($path)
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\')
            && str_starts_with($path, 'bukti-relawan/')
            && Storage::disk('local')->exists($path);
    }
}

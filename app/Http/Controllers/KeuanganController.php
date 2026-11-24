<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KeuanganController extends Controller
{
    public function bukti(Transaksi $transaksi): StreamedResponse
    {
        Gate::authorize('view', $transaksi);

        $path = $transaksi->bukti;

        if (blank($path) || str_contains($path, '..') || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

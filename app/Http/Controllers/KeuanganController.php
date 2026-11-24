<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Support\Keuangan;
use App\Support\LaporanBulanan;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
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

    public function cetak(int $tahun, int $bulan): View
    {
        Gate::authorize('viewAny', Transaksi::class);

        if ($tahun < 1 || $tahun > 9999 || $bulan < 1 || $bulan > 12) {
            abort(404);
        }

        $laporan = LaporanBulanan::buat($tahun, $bulan);
        $awalBulan = CarbonImmutable::create($tahun, $bulan, 1, 0, 0, 0, config('app.timezone'))->startOfDay();
        $sudahTutupBuku = app(Keuangan::class)->bulanSudahDitutup($awalBulan);

        return view('keuangan.cetak', [
            'laporan' => $laporan,
            'sudahTutupBuku' => $sudahTutupBuku,
        ]);
    }
}

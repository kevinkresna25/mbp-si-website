<?php

namespace App\Http\Middleware;

use App\Filament\Pages\Dasbor\Akun;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PastikanDataDiri
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->dataDiriLengkap() || $request->routeIs(Akun::getRouteName(), 'filament.panel.auth.logout')) {
            return $next($request);
        }

        if ($request->isMethod('GET')) {
            redirect()->setIntendedUrl($request->fullUrl());
        }

        return redirect()
            ->to(Akun::getUrl())
            ->with('status', 'Lengkapi Data Diri dulu untuk melanjutkan.');
    }
}

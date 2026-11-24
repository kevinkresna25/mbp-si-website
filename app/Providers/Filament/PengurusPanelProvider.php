<?php

namespace App\Providers\Filament;

use App\Http\Middleware\PastikanDataDiri;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PengurusPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('panel')
            ->path('panel')
            ->spa()
            ->brandName('Masjid Bukit Palma')
            ->brandLogo(asset('images/logo-mbp.webp'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('favicon.ico'))
            ->colors([
                // Digeser dari #d7aa58 agar kontras teks tombol utama Filament di mode gelap >= 4.5:1.
                'primary' => '#c2943e',
                'gray' => [
                    50 => '#f6f3ee',
                    100 => '#ece8e1',
                    200 => '#e4dfd6',
                    300 => '#cdc7bc',
                    400 => '#9a968e',
                    500 => '#686660',
                    600 => '#5e6066',
                    700 => '#44464c',
                    800 => '#2b2d33',
                    900 => '#1f2126',
                    950 => '#15161a',
                ],
            ])
            ->font(
                'Plus Jakarta Sans',
                url: fn (): string => Vite::asset('resources/css/panel-font.css'),
                provider: LocalFontProvider::class,
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                PastikanDataDiri::class,
            ]);
    }
}

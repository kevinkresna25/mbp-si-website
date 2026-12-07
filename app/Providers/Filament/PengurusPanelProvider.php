<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dasbor\Ringkasan;
use App\Http\Middleware\PastikanDataDiri;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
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
            ->path('dashboard')
            ->spa()
            ->spaUrlExceptions(fn (): array => [url('/')])
            ->brandName('Masjid Bukit Palma')
            ->brandLogo(asset('images/logo-mbp.webp'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('favicon.ico'))
            ->colors([
                // Palet emas Atap Sujud (400 = #d9b98c emas pasir; 600 = #6e4f2a emas tulisan agar kontras >= 4.5:1 di terang & gelap).
                'primary' => [
                    50 => '#fbf7ee',
                    100 => '#f5ecda',
                    200 => '#ebd9b3',
                    300 => '#e2c79d',
                    400 => '#d9b98c',
                    500 => '#8c6417',
                    600 => '#6e4f2a',
                    700 => '#583e20',
                    800 => '#432f18',
                    900 => '#2f2111',
                    950 => '#1a1612',
                ],
                'gray' => [
                    50 => '#f6f4f0',
                    100 => '#ece8e1',
                    200 => '#dcd6cc',
                    300 => '#d3ccc1',
                    400 => '#a8a8b4',
                    500 => '#857f75',
                    600 => '#5a5650',
                    700 => '#2c2f3a',
                    800 => '#22242e',
                    900 => '#1c1e26',
                    950 => '#14151c',
                ],
            ])
            ->font(
                'Atkinson Hyperlegible Next',
                url: fn (): string => Vite::asset('resources/css/panel-font.css'),
                provider: LocalFontProvider::class,
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverPages(in: app_path('Filament/Pages/Dasbor'), for: 'App\Filament\Pages\Dasbor')
            ->pages([
                Ringkasan::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->navigationItems([
                NavigationItem::make('Kunjungi Situs')
                    ->url(fn (): string => route('beranda'))
                    ->icon('heroicon-o-globe-alt')
                    ->sort(99),
            ])
            ->viteTheme('resources/css/filament/panel/theme.css')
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

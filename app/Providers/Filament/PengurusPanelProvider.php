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
            ->path('dashboard')
            ->spa()
            ->brandName('Masjid Bukit Palma')
            ->brandLogo(asset('images/logo-mbp.webp'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('favicon.ico'))
            ->colors([
                // Palet emas eksplisit (400 = #d7aa58; 600 = #8c6417 agar kontras tombol >= 4.5:1 di terang & gelap).
                'primary' => [
                    50 => '#fbf7ee',
                    100 => '#f5ecda',
                    200 => '#ebd9b3',
                    300 => '#e2c385',
                    400 => '#d7aa58',
                    500 => '#c49540',
                    600 => '#8c6417',
                    700 => '#735110',
                    800 => '#593e0c',
                    900 => '#422e09',
                    950 => '#2b1e05',
                ],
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
            ->discoverPages(in: app_path('Filament/Pages/Dasbor'), for: 'App\Filament\Pages\Dasbor')
            ->pages([
                Ringkasan::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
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

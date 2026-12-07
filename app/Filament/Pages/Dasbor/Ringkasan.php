<?php

namespace App\Filament\Pages\Dasbor;

use App\Filament\Widgets\RelawanSaya;
use App\Filament\Widgets\SedekahSaya;
use App\Providers\Filament\PengurusPanelProvider;
use Filament\Pages\Dashboard;
use Filament\Widgets\Widget;
use UnitEnum;

class Ringkasan extends Dashboard
{
    protected static ?string $slug = 'dashboard';

    protected static ?string $title = 'Ringkasan';

    protected static ?string $navigationLabel = 'Ringkasan';

    protected static string|UnitEnum|null $navigationGroup = PengurusPanelProvider::GRUP_MILIK_SAYA;

    protected static ?int $navigationSort = 1;

    /**
     * @return array<class-string<Widget>>
     */
    public function getWidgets(): array
    {
        $widgets = parent::getWidgets();

        foreach ([SedekahSaya::class, RelawanSaya::class] as $widget) {
            if (! in_array($widget, $widgets, true)) {
                $widgets[] = $widget;
            }
        }

        return $widgets;
    }
}

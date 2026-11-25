<?php

namespace App\Filament\Resources\Jamaah\Pages;

use App\Filament\Resources\Jamaah\JamaahResource;
use App\Models\Jamaah;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;

class ListJamaah extends ListRecords
{
    protected static string $resource = JamaahResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('impor')
                ->label('Impor CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('create', Jamaah::class))
                ->authorize(fn (): bool => Gate::allows('create', Jamaah::class))
                ->url(fn (): string => JamaahResource::getUrl('impor')),
            CreateAction::make(),
        ];
    }
}

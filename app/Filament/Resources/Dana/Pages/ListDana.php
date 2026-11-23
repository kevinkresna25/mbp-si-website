<?php

namespace App\Filament\Resources\Dana\Pages;

use App\Filament\Resources\Dana\DanaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDana extends ListRecords
{
    protected static string $resource = DanaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

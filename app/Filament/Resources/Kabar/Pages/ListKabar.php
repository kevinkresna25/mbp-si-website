<?php

namespace App\Filament\Resources\Kabar\Pages;

use App\Filament\Resources\Kabar\KabarResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKabar extends ListRecords
{
    protected static string $resource = KabarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

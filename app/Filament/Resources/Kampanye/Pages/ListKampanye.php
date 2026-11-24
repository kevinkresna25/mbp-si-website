<?php

namespace App\Filament\Resources\Kampanye\Pages;

use App\Filament\Resources\Kampanye\KampanyeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKampanye extends ListRecords
{
    protected static string $resource = KampanyeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

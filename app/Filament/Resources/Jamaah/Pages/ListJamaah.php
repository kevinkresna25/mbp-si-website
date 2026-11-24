<?php

namespace App\Filament\Resources\Jamaah\Pages;

use App\Filament\Resources\Jamaah\JamaahResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListJamaah extends ListRecords
{
    protected static string $resource = JamaahResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

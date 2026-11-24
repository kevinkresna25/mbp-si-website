<?php

namespace App\Filament\Resources\KanalDonasi\Pages;

use App\Filament\Resources\KanalDonasi\KanalDonasiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKanalDonasi extends ListRecords
{
    protected static string $resource = KanalDonasiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

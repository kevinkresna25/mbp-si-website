<?php

namespace App\Filament\Resources\KanalDonasi\Pages;

use App\Filament\Resources\KanalDonasi\KanalDonasiResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKanalDonasi extends EditRecord
{
    protected static string $resource = KanalDonasiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->authorizationTooltip(),
        ];
    }
}

<?php

namespace App\Filament\Resources\Dana\Pages;

use App\Filament\Resources\Dana\DanaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDana extends EditRecord
{
    protected static string $resource = DanaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->authorizationTooltip(),
        ];
    }
}

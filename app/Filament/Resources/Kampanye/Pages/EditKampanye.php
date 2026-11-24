<?php

namespace App\Filament\Resources\Kampanye\Pages;

use App\Filament\Resources\Kampanye\KampanyeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKampanye extends EditRecord
{
    protected static string $resource = KampanyeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

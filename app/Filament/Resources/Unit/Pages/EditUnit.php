<?php

namespace App\Filament\Resources\Unit\Pages;

use App\Filament\Resources\Unit\Tables\UnitTable;
use App\Filament\Resources\Unit\UnitResource;
use Filament\Resources\Pages\EditRecord;

class EditUnit extends EditRecord
{
    protected static string $resource = UnitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UnitTable::hapusAction(),
        ];
    }
}

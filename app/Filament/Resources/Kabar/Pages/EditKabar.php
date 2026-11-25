<?php

namespace App\Filament\Resources\Kabar\Pages;

use App\Filament\Resources\Kabar\KabarResource;
use App\Filament\Resources\Kabar\Schemas\KabarForm;
use App\Filament\Resources\Kabar\Tables\KabarTable;
use Filament\Resources\Pages\EditRecord;

class EditKabar extends EditRecord
{
    protected static string $resource = KabarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            KabarTable::hapusAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return KabarForm::normalisasiData($data);
    }
}

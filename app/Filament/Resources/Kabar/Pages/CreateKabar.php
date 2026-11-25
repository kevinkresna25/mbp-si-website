<?php

namespace App\Filament\Resources\Kabar\Pages;

use App\Filament\Resources\Kabar\KabarResource;
use App\Filament\Resources\Kabar\Schemas\KabarForm;
use Filament\Resources\Pages\CreateRecord;

class CreateKabar extends CreateRecord
{
    protected static string $resource = KabarResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return KabarForm::normalisasiData($data);
    }
}

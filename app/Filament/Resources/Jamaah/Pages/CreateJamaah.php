<?php

namespace App\Filament\Resources\Jamaah\Pages;

use App\Filament\Resources\Jamaah\JamaahResource;
use App\Filament\Resources\Jamaah\Schemas\JamaahForm;
use Filament\Resources\Pages\CreateRecord;

class CreateJamaah extends CreateRecord
{
    protected static string $resource = JamaahResource::class;

    protected function beforeValidate(): void
    {
        $this->data = JamaahForm::normalisasiInput($this->data ?? []);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return JamaahForm::bersihkanAlamat($data);
    }
}

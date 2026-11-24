<?php

namespace App\Filament\Resources\Jamaah\Pages;

use App\Filament\Resources\Jamaah\JamaahResource;
use App\Filament\Resources\Jamaah\Schemas\JamaahForm;
use App\Models\Jamaah;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditJamaah extends EditRecord
{
    protected static string $resource = JamaahResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function beforeValidate(): void
    {
        $this->data = JamaahForm::normalisasiInput($this->data ?? []);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();
        if ($record instanceof Jamaah && $record->user_id !== null) {
            unset($data['email']);
        }

        return JamaahForm::bersihkanAlamat($data);
    }
}

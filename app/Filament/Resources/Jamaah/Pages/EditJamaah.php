<?php

namespace App\Filament\Resources\Jamaah\Pages;

use App\Filament\Resources\Jamaah\JamaahResource;
use App\Filament\Resources\Jamaah\Tables\JamaahTable;
use App\Models\Jamaah;
use Filament\Resources\Pages\EditRecord;

class EditJamaah extends EditRecord
{
    protected static string $resource = JamaahResource::class;

    protected function getHeaderActions(): array
    {
        return [
            JamaahTable::hapusAction(),
        ];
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

        return $data;
    }
}

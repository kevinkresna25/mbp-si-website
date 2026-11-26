<?php

namespace App\Filament\Resources\Kategori\Pages;

use App\Filament\Resources\Kategori\KategoriResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKategori extends EditRecord
{
    protected static string $resource = KategoriResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->authorizationTooltip(),
        ];
    }
}

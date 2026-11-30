<?php

namespace App\Filament\Resources\KlaimRelawan;

use App\Filament\Resources\KlaimRelawan\Pages\ListKlaimRelawan;
use App\Filament\Resources\KlaimRelawan\Tables\KlaimRelawanTable;
use App\Models\KlaimRelawan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use UnitEnum;

class KlaimRelawanResource extends Resource
{
    protected static ?string $model = KlaimRelawan::class;

    protected static string|UnitEnum|null $navigationGroup = 'Relawan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Klaim relawan';

    protected static ?string $modelLabel = 'Klaim relawan';

    protected static ?string $pluralModelLabel = 'Klaim relawan';

    protected static ?string $slug = 'volunteer-claims';

    public static function table(Table $table): Table
    {
        return KlaimRelawanTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKlaimRelawan::route('/'),
        ];
    }
}

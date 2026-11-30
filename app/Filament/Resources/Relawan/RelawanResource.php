<?php

namespace App\Filament\Resources\Relawan;

use App\Filament\Resources\Relawan\Pages\ListRelawan;
use App\Filament\Resources\Relawan\Tables\RelawanTable;
use App\Models\Relawan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use UnitEnum;

class RelawanResource extends Resource
{
    protected static ?string $model = Relawan::class;

    protected static string|UnitEnum|null $navigationGroup = 'Relawan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Relawan';

    protected static ?string $modelLabel = 'Relawan';

    protected static ?string $pluralModelLabel = 'Relawan';

    protected static ?string $slug = 'volunteers';

    public static function table(Table $table): Table
    {
        return RelawanTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRelawan::route('/'),
        ];
    }
}

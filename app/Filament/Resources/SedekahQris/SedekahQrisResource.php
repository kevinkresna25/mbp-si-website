<?php

namespace App\Filament\Resources\SedekahQris;

use App\Filament\Resources\SedekahQris\Pages\ListSedekahQris;
use App\Filament\Resources\SedekahQris\Tables\SedekahQrisTable;
use App\Models\SedekahQris;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use UnitEnum;

class SedekahQrisResource extends Resource
{
    protected static ?string $model = SedekahQris::class;

    protected static string|UnitEnum|null $navigationGroup = 'Donasi';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Sedekah QRIS';

    protected static ?string $modelLabel = 'Sedekah QRIS';

    protected static ?string $pluralModelLabel = 'Sedekah QRIS';

    protected static ?string $slug = 'qris-donations';

    public static function table(Table $table): Table
    {
        return SedekahQrisTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSedekahQris::route('/'),
        ];
    }
}

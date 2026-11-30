<?php

namespace App\Filament\Resources\SumbanganRelawan;

use App\Filament\Resources\SumbanganRelawan\Pages\ListSumbanganRelawan;
use App\Filament\Resources\SumbanganRelawan\Tables\SumbanganRelawanTable;
use App\Models\SumbanganRelawan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use UnitEnum;

class SumbanganRelawanResource extends Resource
{
    protected static ?string $model = SumbanganRelawan::class;

    protected static string|UnitEnum|null $navigationGroup = 'Relawan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Sumbangan relawan';

    protected static ?string $modelLabel = 'Sumbangan relawan';

    protected static ?string $pluralModelLabel = 'Sumbangan relawan';

    protected static ?string $slug = 'volunteer-donations';

    public static function table(Table $table): Table
    {
        return SumbanganRelawanTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSumbanganRelawan::route('/'),
        ];
    }
}

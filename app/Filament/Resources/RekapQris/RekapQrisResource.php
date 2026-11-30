<?php

namespace App\Filament\Resources\RekapQris;

use App\Filament\Resources\RekapQris\Pages\ListRekapQris;
use App\Filament\Resources\RekapQris\Tables\RekapQrisTable;
use App\Models\RekapQris;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use UnitEnum;

class RekapQrisResource extends Resource
{
    protected static ?string $model = RekapQris::class;

    protected static string|UnitEnum|null $navigationGroup = 'Donasi';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calculator';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Rekap QRIS';

    protected static ?string $modelLabel = 'Rekap QRIS';

    protected static ?string $pluralModelLabel = 'Rekap QRIS';

    protected static ?string $slug = 'qris-recaps';

    public static function table(Table $table): Table
    {
        return RekapQrisTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRekapQris::route('/'),
        ];
    }
}

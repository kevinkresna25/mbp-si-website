<?php

namespace App\Filament\Resources\Transaksi;

use App\Filament\Resources\Transaksi\Pages\ListTransaksi;
use App\Filament\Resources\Transaksi\Tables\TransaksiTable;
use App\Models\Transaksi;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use UnitEnum;

class TransaksiResource extends Resource
{
    protected static ?string $model = Transaksi::class;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Transaksi';

    protected static ?string $modelLabel = 'Transaksi';

    protected static ?string $pluralModelLabel = 'Transaksi';

    protected static ?string $slug = 'transactions';

    public static function table(Table $table): Table
    {
        return TransaksiTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTransaksi::route('/'),
        ];
    }
}

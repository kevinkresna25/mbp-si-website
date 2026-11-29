<?php

namespace App\Filament\Resources\PengajuanPencairan;

use App\Filament\Resources\PengajuanPencairan\Pages\ListPengajuanPencairan;
use App\Filament\Resources\PengajuanPencairan\Tables\PengajuanPencairanTable;
use App\Models\PengajuanPencairan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use UnitEnum;

class PengajuanPencairanResource extends Resource
{
    protected static ?string $model = PengajuanPencairan::class;

    protected static string|UnitEnum|null $navigationGroup = 'Relawan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wallet';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Pengajuan pencairan';

    protected static ?string $modelLabel = 'Pengajuan pencairan';

    protected static ?string $pluralModelLabel = 'Pengajuan pencairan';

    protected static ?string $slug = 'pengajuan-pencairan';

    public static function table(Table $table): Table
    {
        return PengajuanPencairanTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPengajuanPencairan::route('/'),
        ];
    }
}

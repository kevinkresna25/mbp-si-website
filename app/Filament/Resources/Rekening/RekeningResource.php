<?php

namespace App\Filament\Resources\Rekening;

use App\Filament\Resources\Rekening\Pages\CreateRekening;
use App\Filament\Resources\Rekening\Pages\EditRekening;
use App\Filament\Resources\Rekening\Pages\ListRekening;
use App\Filament\Resources\Rekening\Schemas\RekeningForm;
use App\Filament\Resources\Rekening\Tables\RekeningTable;
use App\Models\Rekening;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class RekeningResource extends Resource
{
    protected static ?string $model = Rekening::class;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-library';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Rekening';

    protected static ?string $modelLabel = 'Rekening';

    protected static ?string $pluralModelLabel = 'Rekening';

    protected static ?string $slug = 'rekening';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return RekeningForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RekeningTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRekening::route('/'),
            'create' => CreateRekening::route('/create'),
            'edit' => EditRekening::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources\Unit;

use App\Filament\Resources\Unit\Pages\CreateUnit;
use App\Filament\Resources\Unit\Pages\EditUnit;
use App\Filament\Resources\Unit\Pages\ListUnit;
use App\Filament\Resources\Unit\Schemas\UnitForm;
use App\Filament\Resources\Unit\Tables\UnitTable;
use App\Models\Unit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class UnitResource extends Resource
{
    protected static ?string $model = Unit::class;

    protected static string|UnitEnum|null $navigationGroup = 'Konten';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Struktur Organisasi';

    protected static ?string $modelLabel = 'Unit';

    protected static ?string $pluralModelLabel = 'Struktur Organisasi';

    protected static ?string $slug = 'organization-units';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return UnitForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UnitTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUnit::route('/'),
            'create' => CreateUnit::route('/create'),
            'edit' => EditUnit::route('/{record}/edit'),
        ];
    }
}

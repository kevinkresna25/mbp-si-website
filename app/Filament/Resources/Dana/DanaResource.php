<?php

namespace App\Filament\Resources\Dana;

use App\Filament\Resources\Dana\Pages\CreateDana;
use App\Filament\Resources\Dana\Pages\EditDana;
use App\Filament\Resources\Dana\Pages\ListDana;
use App\Filament\Resources\Dana\Schemas\DanaForm;
use App\Filament\Resources\Dana\Tables\DanaTable;
use App\Models\Dana;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class DanaResource extends Resource
{
    protected static ?string $model = Dana::class;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wallet';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Dana';

    protected static ?string $modelLabel = 'Dana';

    protected static ?string $pluralModelLabel = 'Dana';

    protected static ?string $slug = 'funds';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return DanaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DanaTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDana::route('/'),
            'create' => CreateDana::route('/create'),
            'edit' => EditDana::route('/{record}/edit'),
        ];
    }
}

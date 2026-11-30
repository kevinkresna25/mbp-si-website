<?php

namespace App\Filament\Resources\Kampanye;

use App\Filament\Resources\Kampanye\Pages\CreateKampanye;
use App\Filament\Resources\Kampanye\Pages\EditKampanye;
use App\Filament\Resources\Kampanye\Pages\ListKampanye;
use App\Filament\Resources\Kampanye\Schemas\KampanyeForm;
use App\Filament\Resources\Kampanye\Tables\KampanyeTable;
use App\Models\Kampanye;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class KampanyeResource extends Resource
{
    protected static ?string $model = Kampanye::class;

    protected static string|UnitEnum|null $navigationGroup = 'Donasi';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Kampanye';

    protected static ?string $modelLabel = 'Kampanye';

    protected static ?string $pluralModelLabel = 'Kampanye';

    protected static ?string $slug = 'campaigns';

    protected static ?string $recordTitleAttribute = 'judul';

    public static function form(Schema $schema): Schema
    {
        return KampanyeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KampanyeTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKampanye::route('/'),
            'create' => CreateKampanye::route('/create'),
            'edit' => EditKampanye::route('/{record}/edit'),
        ];
    }
}

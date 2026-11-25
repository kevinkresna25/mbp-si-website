<?php

namespace App\Filament\Resources\Kabar;

use App\Filament\Resources\Kabar\Pages\CreateKabar;
use App\Filament\Resources\Kabar\Pages\EditKabar;
use App\Filament\Resources\Kabar\Pages\ListKabar;
use App\Filament\Resources\Kabar\Schemas\KabarForm;
use App\Filament\Resources\Kabar\Tables\KabarTable;
use App\Models\Kabar;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class KabarResource extends Resource
{
    protected static ?string $model = Kabar::class;

    protected static string|UnitEnum|null $navigationGroup = 'Konten';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Kabar';

    protected static ?string $modelLabel = 'Kabar';

    protected static ?string $pluralModelLabel = 'Kabar';

    protected static ?string $slug = 'kabar';

    protected static ?string $recordTitleAttribute = 'judul';

    public static function form(Schema $schema): Schema
    {
        return KabarForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KabarTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKabar::route('/'),
            'create' => CreateKabar::route('/create'),
            'edit' => EditKabar::route('/{record}/edit'),
        ];
    }
}

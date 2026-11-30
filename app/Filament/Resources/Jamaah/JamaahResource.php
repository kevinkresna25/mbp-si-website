<?php

namespace App\Filament\Resources\Jamaah;

use App\Filament\Resources\Jamaah\Pages\CreateJamaah;
use App\Filament\Resources\Jamaah\Pages\EditJamaah;
use App\Filament\Resources\Jamaah\Pages\ImporJamaahPage;
use App\Filament\Resources\Jamaah\Pages\ListJamaah;
use App\Filament\Resources\Jamaah\Schemas\JamaahForm;
use App\Filament\Resources\Jamaah\Tables\JamaahTable;
use App\Models\Jamaah;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class JamaahResource extends Resource
{
    protected static ?string $model = Jamaah::class;

    protected static string|UnitEnum|null $navigationGroup = 'Jamaah';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Jamaah';

    protected static ?string $modelLabel = 'Jamaah';

    protected static ?string $pluralModelLabel = 'Jamaah';

    protected static ?string $slug = 'members';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return JamaahForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JamaahTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJamaah::route('/'),
            'create' => CreateJamaah::route('/create'),
            'impor' => ImporJamaahPage::route('/import'),
            'edit' => EditJamaah::route('/{record}/edit'),
        ];
    }
}

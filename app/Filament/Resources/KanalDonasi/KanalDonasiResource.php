<?php

namespace App\Filament\Resources\KanalDonasi;

use App\Filament\Resources\KanalDonasi\Pages\CreateKanalDonasi;
use App\Filament\Resources\KanalDonasi\Pages\EditKanalDonasi;
use App\Filament\Resources\KanalDonasi\Pages\ListKanalDonasi;
use App\Filament\Resources\KanalDonasi\Schemas\KanalDonasiForm;
use App\Filament\Resources\KanalDonasi\Tables\KanalDonasiTable;
use App\Models\KanalDonasi;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class KanalDonasiResource extends Resource
{
    protected static ?string $model = KanalDonasi::class;

    protected static string|UnitEnum|null $navigationGroup = 'Donasi';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-qr-code';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Kanal Donasi';

    protected static ?string $modelLabel = 'Kanal Donasi';

    protected static ?string $pluralModelLabel = 'Kanal Donasi';

    protected static ?string $slug = 'donation-channels';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return KanalDonasiForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KanalDonasiTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKanalDonasi::route('/'),
            'create' => CreateKanalDonasi::route('/create'),
            'edit' => EditKanalDonasi::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources\Kegiatan;

use App\Filament\Resources\Kegiatan\Pages\CreateKegiatan;
use App\Filament\Resources\Kegiatan\Pages\EditKegiatan;
use App\Filament\Resources\Kegiatan\Pages\ListKegiatan;
use App\Filament\Resources\Kegiatan\Schemas\KegiatanForm;
use App\Filament\Resources\Kegiatan\Tables\KegiatanTable;
use App\Models\Kegiatan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class KegiatanResource extends Resource
{
    protected static ?string $model = Kegiatan::class;

    protected static string|UnitEnum|null $navigationGroup = 'Konten';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Kegiatan';

    protected static ?string $modelLabel = 'Kegiatan';

    protected static ?string $pluralModelLabel = 'Kegiatan';

    protected static ?string $slug = 'kegiatan';

    protected static ?string $recordTitleAttribute = 'judul';

    public static function form(Schema $schema): Schema
    {
        return KegiatanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KegiatanTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKegiatan::route('/'),
            'create' => CreateKegiatan::route('/create'),
            'edit' => EditKegiatan::route('/{record}/edit'),
        ];
    }
}

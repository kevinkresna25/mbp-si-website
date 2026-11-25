<?php

namespace App\Filament\Resources\PesanKontak;

use App\Filament\Resources\PesanKontak\Pages\ListPesanKontak;
use App\Filament\Resources\PesanKontak\Pages\ViewPesanKontak;
use App\Filament\Resources\PesanKontak\Schemas\PesanKontakInfolist;
use App\Filament\Resources\PesanKontak\Tables\PesanKontakTable;
use App\Models\PesanKontak;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PesanKontakResource extends Resource
{
    protected static ?string $model = PesanKontak::class;

    protected static string|UnitEnum|null $navigationGroup = 'Konten';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Pesan Kontak';

    protected static ?string $modelLabel = 'Pesan Kontak';

    protected static ?string $pluralModelLabel = 'Pesan Kontak';

    protected static ?string $slug = 'pesan-kontak';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function getNavigationBadge(): ?string
    {
        $jumlah = PesanKontak::query()->belumDibaca()->count();

        return $jumlah > 0 ? (string) $jumlah : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function infolist(Schema $schema): Schema
    {
        return PesanKontakInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PesanKontakTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPesanKontak::route('/'),
            'view' => ViewPesanKontak::route('/{record}'),
        ];
    }
}

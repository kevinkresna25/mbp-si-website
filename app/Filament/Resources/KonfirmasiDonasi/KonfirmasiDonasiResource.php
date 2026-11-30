<?php

namespace App\Filament\Resources\KonfirmasiDonasi;

use App\Enums\StatusKonfirmasi;
use App\Filament\Resources\KonfirmasiDonasi\Pages\ListKonfirmasiDonasi;
use App\Filament\Resources\KonfirmasiDonasi\Tables\KonfirmasiDonasiTable;
use App\Models\KonfirmasiDonasi;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use UnitEnum;

class KonfirmasiDonasiResource extends Resource
{
    protected static ?string $model = KonfirmasiDonasi::class;

    protected static string|UnitEnum|null $navigationGroup = 'Donasi';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Konfirmasi Donasi';

    protected static ?string $modelLabel = 'Konfirmasi Donasi';

    protected static ?string $pluralModelLabel = 'Konfirmasi Donasi';

    protected static ?string $slug = 'donation-confirmations';

    public static function getNavigationBadge(): ?string
    {
        $jumlah = KonfirmasiDonasi::query()
            ->where('status', StatusKonfirmasi::Menunggu)
            ->count();

        return $jumlah > 0 ? (string) $jumlah : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return KonfirmasiDonasiTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKonfirmasiDonasi::route('/'),
        ];
    }
}

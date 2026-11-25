<?php

namespace App\Filament\Resources\Kegiatan;

use App\Filament\Resources\Kegiatan\Pages\CreateKegiatan;
use App\Filament\Resources\Kegiatan\Pages\EditKegiatan;
use App\Filament\Resources\Kegiatan\Pages\ListKegiatan;
use App\Filament\Resources\Kegiatan\Schemas\KegiatanForm;
use App\Filament\Resources\Kegiatan\Tables\KegiatanTable;
use App\Models\Kegiatan;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class KegiatanResource extends Resource
{
    /**
     * @var array<int, string>
     */
    private const array NAMA_HARI = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Ahad',
    ];

    /**
     * @var array<int, string>
     */
    private const array NAMA_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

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

    public static function formatTanggalDenganHari(CarbonImmutable $tanggal): string
    {
        $hari = self::NAMA_HARI[$tanggal->dayOfWeekIso];
        $bulan = self::NAMA_BULAN[$tanggal->month];

        return "{$hari}, {$tanggal->day} {$bulan} {$tanggal->year}";
    }

    public static function formatTanggalJam(CarbonImmutable $waktu): string
    {
        return self::formatTanggalDenganHari($waktu).' pukul '.$waktu->format('H.i');
    }
}

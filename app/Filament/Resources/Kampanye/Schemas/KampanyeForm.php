<?php

namespace App\Filament\Resources\Kampanye\Schemas;

use App\Models\Dana;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class KampanyeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('judul')
                    ->label('Judul')
                    ->required()
                    ->maxLength(120),
                Textarea::make('keterangan')
                    ->label('Keterangan')
                    ->rows(3)
                    ->maxLength(500)
                    ->nullable(),
                Select::make('dana_id')
                    ->label('Dana')
                    ->options(fn (): array => Dana::query()
                        ->where('aktif', true)
                        ->orderBy('nama')
                        ->pluck('nama', 'id')
                        ->all())
                    ->searchable()
                    ->required(),
                TextInput::make('target')
                    ->label('Target')
                    ->integer()
                    ->minValue(1)
                    ->prefix('Rp')
                    ->required(),
                TextInput::make('terkumpul_awal')
                    ->label('Terkumpul sebelum website')
                    ->helperText('Uang kampanye ini yang sudah masuk sebelum pencatatan di website.')
                    ->integer()
                    ->minValue(0)
                    ->default(0)
                    ->prefix('Rp')
                    ->required(),
                DatePicker::make('mulai')
                    ->label('Mulai')
                    ->required(),
                DatePicker::make('selesai')
                    ->label('Selesai')
                    ->afterOrEqual('mulai')
                    ->nullable(),
                FileUpload::make('gambar')
                    ->label('Gambar')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(2048)
                    ->disk('local')
                    ->directory('kampanye')
                    ->visibility('private')
                    ->preventFilePathTampering()
                    ->nullable(),
                TextInput::make('urutan')
                    ->label('Urutan')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(65535)
                    ->default(0)
                    ->required(),
                Toggle::make('aktif')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }
}

<?php

namespace App\Filament\Resources\Kategori\Schemas;

use App\Enums\JenisKategori;
use App\Models\Kategori;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class KategoriForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama')
                    ->label('Nama')
                    ->required()
                    ->maxLength(255)
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: function (Unique $rule, Get $get, ?Kategori $record): Unique {
                            $jenis = $get('jenis') ?? $record?->jenis;
                            $nilaiJenis = $jenis instanceof JenisKategori ? $jenis->value : $jenis;

                            return $rule->where('jenis', $nilaiJenis);
                        },
                    ),
                Select::make('jenis')
                    ->label('Jenis')
                    ->options(self::jenisOptions())
                    ->required(fn (?Kategori $record): bool => $record === null || ! $record->isDipakai())
                    ->disabled(fn (?Kategori $record): bool => $record !== null && $record->isDipakai()),
                Toggle::make('aktif')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function jenisOptions(): array
    {
        return collect(JenisKategori::cases())
            ->mapWithKeys(fn (JenisKategori $jenis): array => [$jenis->value => $jenis->label()])
            ->all();
    }
}

<?php

namespace App\Filament\Resources\Rekening\Schemas;

use App\Enums\JenisRekening;
use App\Models\Rekening;
use App\Support\Keuangan;
use App\Support\Rupiah;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class RekeningForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama')
                    ->label('Nama')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Select::make('jenis')
                    ->label('Jenis')
                    ->options(self::jenisOptions())
                    ->required(),
                TextInput::make('nomor')
                    ->label('Nomor')
                    ->maxLength(255)
                    ->nullable(),
                Toggle::make('aktif')
                    ->label('Aktif')
                    ->default(true)
                    ->rules([
                        fn (?Rekening $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                            if (filter_var($value, FILTER_VALIDATE_BOOLEAN) || $record === null) {
                                return;
                            }

                            $saldo = app(Keuangan::class)->saldoRekening($record->id);
                            if ($saldo !== 0) {
                                $rupiah = Rupiah::format($saldo);
                                $fail("Saldo masih {$rupiah}; kosongkan dulu sebelum dinonaktifkan.");
                            }
                        },
                    ]),
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function jenisOptions(): array
    {
        return collect(JenisRekening::cases())
            ->mapWithKeys(fn (JenisRekening $jenis): array => [$jenis->value => $jenis->label()])
            ->all();
    }
}

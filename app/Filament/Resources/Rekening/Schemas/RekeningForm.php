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
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
                    ->formatStateUsing(fn (JenisRekening|string|null $state): ?string => $state instanceof JenisRekening ? $state->value : $state)
                    ->dehydrateStateUsing(fn (JenisRekening|string|null $state): ?string => $state instanceof JenisRekening ? $state->value : $state)
                    ->live()
                    ->afterStateUpdated(function (Set $set, JenisRekening|string|null $state): void {
                        if (! self::adalahBank($state)) {
                            $set('bank', null);
                            $set('nomor', null);
                            $set('atas_nama', null);
                        }
                    })
                    ->required(),
                self::textFieldBank('bank', 'Bank'),
                self::textFieldBank('nomor', 'Nomor rekening', 30)
                    ->rules([
                        fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            $trimmed = is_string($value) ? trim($value) : '';

                            if ($trimmed !== '' && ! preg_match('/^[0-9 ]+$/', $trimmed)) {
                                $fail('Nomor rekening hanya boleh berisi angka dan spasi.');
                            }
                        },
                    ]),
                self::textFieldBank('atas_nama', 'Atas nama'),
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

    private static function textFieldBank(string $name, string $label, int $maxLength = 255): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->trim()
            ->maxLength($maxLength)
            ->nullable()
            ->visible(fn (Get $get): bool => self::adalahBank($get('jenis')))
            ->dehydratedWhenHidden()
            ->dehydrateStateUsing(fn (Get $get, ?string $state): ?string => self::adalahBank($get('jenis')) && filled($state)
                ? trim($state)
                : null);
    }

    private static function adalahBank(JenisRekening|string|null $jenis): bool
    {
        return $jenis === JenisRekening::Bank || $jenis === JenisRekening::Bank->value;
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

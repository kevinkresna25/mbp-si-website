<?php

namespace App\Filament\Resources\Dana\Schemas;

use App\Models\Dana;
use App\Support\Keuangan;
use App\Support\Rupiah;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class DanaForm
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
                Toggle::make('aktif')
                    ->label('Aktif')
                    ->default(true)
                    ->rules([
                        fn (?Dana $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                            if (filter_var($value, FILTER_VALIDATE_BOOLEAN) || $record === null) {
                                return;
                            }

                            if ($record->isBawaan()) {
                                $fail('Dana Bawaan tidak bisa dinonaktifkan.');

                                return;
                            }

                            $saldo = app(Keuangan::class)->saldoDana($record->id);
                            if ($saldo !== 0) {
                                $rupiah = Rupiah::format($saldo);
                                $fail("Saldo masih {$rupiah}; kosongkan dulu sebelum dinonaktifkan.");
                            }
                        },
                    ]),
            ]);
    }
}

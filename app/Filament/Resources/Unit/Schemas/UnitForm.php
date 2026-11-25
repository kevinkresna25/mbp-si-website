<?php

namespace App\Filament\Resources\Unit\Schemas;

use App\Exceptions\KontenException;
use App\Models\Unit;
use App\Support\Struktur;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Unit')
                    ->schema([
                        TextInput::make('nama')
                            ->label('Nama')
                            ->required()
                            ->trim()
                            ->maxLength(120),
                        Select::make('parent_id')
                            ->label('Unit induk')
                            ->placeholder('Tidak ada (tingkat paling atas)')
                            ->options(fn (): array => Unit::query()
                                ->orderBy('urutan')
                                ->orderBy('id')
                                ->pluck('nama', 'id')
                                ->all())
                            ->searchable()
                            ->nullable()
                            ->helperText('Kosongkan bila Unit berada di tingkat paling atas.')
                            ->dehydrateStateUsing(fn (mixed $state): ?int => is_numeric($state) ? (int) $state : null)
                            ->rules([
                                'nullable',
                                'integer',
                                'exists:unit,id',
                                fn (?Unit $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                    if (! is_numeric($value)) {
                                        return;
                                    }

                                    try {
                                        Struktur::validasiInduk($record, (int) $value);
                                    } catch (KontenException $e) {
                                        $fail($e->getMessage());
                                    }
                                },
                            ]),
                        TextInput::make('urutan')
                            ->label('Urutan')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(32767)
                            ->default(0)
                            ->dehydrateStateUsing(fn (mixed $state): int => is_numeric($state) ? (int) $state : 0)
                            ->required(),
                    ])
                    ->columns(['default' => 1, 'md' => 2]),

                Section::make('Anggota')
                    ->schema([
                        Repeater::make('anggota')
                            ->label('Daftar anggota')
                            ->relationship()
                            ->orderColumn('urutan')
                            ->defaultItems(0)
                            ->addActionLabel('Tambah anggota')
                            ->schema([
                                TextInput::make('jabatan')
                                    ->label('Jabatan')
                                    ->required()
                                    ->trim()
                                    ->maxLength(100),
                                TextInput::make('nama')
                                    ->label('Nama')
                                    ->trim()
                                    ->maxLength(100)
                                    ->nullable()
                                    ->helperText('Kosongkan bila kursi belum terisi.')
                                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null),
                            ])
                            ->columns(['default' => 1, 'sm' => 2])
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}

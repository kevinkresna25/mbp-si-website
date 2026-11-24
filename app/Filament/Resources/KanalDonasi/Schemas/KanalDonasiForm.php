<?php

namespace App\Filament\Resources\KanalDonasi\Schemas;

use App\Enums\JenisKategori;
use App\Enums\JenisRekening;
use App\Models\Dana;
use App\Models\Kategori;
use App\Models\Rekening;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Validation\ValidationRule;

class KanalDonasiForm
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
                Select::make('dana_id')
                    ->label('Dana')
                    ->options(fn (): array => Dana::query()
                        ->where('aktif', true)
                        ->orderBy('nama')
                        ->pluck('nama', 'id')
                        ->all())
                    ->searchable()
                    ->required(),
                Select::make('rekening_id')
                    ->label('Rekening')
                    ->options(fn (): array => Rekening::query()
                        ->where('aktif', true)
                        ->where('jenis', JenisRekening::Bank)
                        ->orderBy('nama')
                        ->pluck('nama', 'id')
                        ->all())
                    ->searchable()
                    ->required(),
                Select::make('kategori_id')
                    ->label('Kategori bawaan')
                    ->options(fn (): array => Kategori::query()
                        ->where('aktif', true)
                        ->where('jenis', JenisKategori::Pemasukan)
                        ->orderBy('nama')
                        ->pluck('nama', 'id')
                        ->all())
                    ->searchable()
                    ->required(),
                TextInput::make('bank')
                    ->label('Bank')
                    ->maxLength(255)
                    ->nullable(),
                TextInput::make('nomor_rekening')
                    ->label('Nomor rekening')
                    ->trim()
                    ->maxLength(30)
                    ->nullable()
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
                    ->rules([
                        fn (Get $get): ValidationRule => new class($get('qris')) implements ValidationRule
                        {
                            public bool $implicit = true;

                            public function __construct(private readonly mixed $qris) {}

                            public function validate(string $attribute, mixed $value, Closure $fail): void
                            {
                                $trimmed = is_string($value) ? trim($value) : '';

                                if ($trimmed === '') {
                                    if (blank($this->qris)) {
                                        $fail('Isi nomor rekening atau QRIS.');
                                    }

                                    return;
                                }

                                if (! preg_match('/^[0-9 ]+$/', $trimmed)) {
                                    $fail('Nomor rekening hanya boleh berisi angka dan spasi.');
                                }
                            }
                        },
                    ]),
                TextInput::make('atas_nama')
                    ->label('Atas nama')
                    ->maxLength(255)
                    ->nullable(),
                FileUpload::make('qris')
                    ->label('QRIS')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(2048)
                    ->disk('local')
                    ->directory('kanal-qris')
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

<?php

namespace App\Filament\Resources\KanalDonasi\Schemas;

use App\Enums\JenisRekening;
use App\Models\Dana;
use App\Models\Rekening;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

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
                    ->options(fn (): array => self::rekeningBankOptions())
                    ->helperText('Nomor rekening yang tampil di halaman Donasi diambil dari sini.')
                    ->searchable()
                    ->required()
                    ->rules([
                        fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                            if (blank($value)) {
                                return;
                            }

                            $rekening = Rekening::query()->find((int) $value);
                            if ($rekening === null || $rekening->jenis !== JenisRekening::Bank || ! $rekening->aktif) {
                                return;
                            }

                            if (blank($rekening->nomor) && blank($get('qris'))) {
                                $fail('Rekening ini belum punya nomor. Isi nomornya di menu Rekening, atau unggah QRIS.');
                            }
                        },
                    ]),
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
                Toggle::make('aktif')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function rekeningBankOptions(): array
    {
        return Rekening::query()
            ->where('aktif', true)
            ->where('jenis', JenisRekening::Bank)
            ->orderBy('nama')
            ->get()
            ->mapWithKeys(function (Rekening $rekening): array {
                $detail = collect([$rekening->bank, $rekening->nomor])
                    ->map(fn (?string $bagian): ?string => filled($bagian) ? trim($bagian) : null)
                    ->filter()
                    ->implode(' ');

                $label = $detail !== '' ? "{$rekening->nama} — {$detail}" : $rekening->nama;

                return [$rekening->id => $label];
            })
            ->all();
    }
}

<?php

namespace App\Filament\Resources\Jamaah\Schemas;

use App\Enums\JenisKelamin;
use App\Exceptions\DonasiException;
use App\Models\Jamaah;
use App\Support\DataJamaah;
use Closure;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class JamaahForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama')
                    ->label('Nama')
                    ->required()
                    ->trim()
                    ->maxLength(100),
                TextInput::make('no_wa')
                    ->label('Nomor WhatsApp')
                    ->tel()
                    ->nullable()
                    ->helperText('Opsional. Disarankan, supaya pengurus bisa menghubungi jamaah.')
                    ->dehydrateStateUsing(function (?string $state): ?string {
                        try {
                            return app(DataJamaah::class)->normalisasiWa($state);
                        } catch (DonasiException) {
                            return $state;
                        }
                    })
                    ->rules([
                        fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            try {
                                app(DataJamaah::class)->normalisasiWa(is_string($value) ? $value : null);
                            } catch (DonasiException $e) {
                                $fail($e->getMessage());
                            }
                        },
                    ]),
                Radio::make('jenis_kelamin')
                    ->label('Jenis kelamin')
                    ->options(collect(JenisKelamin::cases())
                        ->mapWithKeys(fn (JenisKelamin $jenisKelamin): array => [$jenisKelamin->value => $jenisKelamin->label()])
                        ->all())
                    ->formatStateUsing(fn (JenisKelamin|string|null $state): ?string => $state instanceof JenisKelamin ? $state->value : $state)
                    ->inline()
                    ->required(),
                Radio::make('di_bukit_palma')
                    ->label('Tempat tinggal')
                    ->boolean(
                        trueLabel: 'Perumahan Bukit Palma',
                        falseLabel: 'Di luar Bukit Palma',
                    )
                    ->inline()
                    ->default(1)
                    ->live()
                    ->required(),
                TextInput::make('blok')
                    ->label('Blok dan nomor rumah')
                    ->placeholder('Mis. C-5')
                    ->trim()
                    ->maxLength(20)
                    ->visible(fn (Get $get): bool => self::adalahBukitPalma($get('di_bukit_palma')))
                    ->required(fn (Get $get): bool => self::adalahBukitPalma($get('di_bukit_palma')))
                    ->dehydrateStateUsing(fn (?string $state, Get $get): ?string => self::adalahBukitPalma($get('di_bukit_palma')) && filled($state)
                        ? trim($state)
                        : null),
                TextInput::make('alamat')
                    ->label('Alamat')
                    ->trim()
                    ->maxLength(255)
                    ->visible(fn (Get $get): bool => ! self::adalahBukitPalma($get('di_bukit_palma')))
                    ->required(fn (Get $get): bool => ! self::adalahBukitPalma($get('di_bukit_palma')))
                    ->dehydrateStateUsing(fn (?string $state, Get $get): ?string => ! self::adalahBukitPalma($get('di_bukit_palma')) && filled($state)
                        ? trim($state)
                        : null),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->trim()
                    ->maxLength(255)
                    ->nullable()
                    ->extraInputAttributes(['autocapitalize' => 'none'])
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Str::lower(trim($state)) : null)
                    ->unique(ignoreRecord: true)
                    ->helperText('Bila diisi dengan Gmail jamaah, akunnya tertaut otomatis saat ia login.')
                    ->disabled(fn (?Jamaah $record): bool => $record?->user_id !== null),
                Textarea::make('catatan')
                    ->label('Catatan')
                    ->rows(3)
                    ->nullable()
                    ->helperText('Hanya terlihat pengurus.'),
            ]);
    }

    /**
     * Menormalkan nilai input form sebelum validasi (boolean ke nilai radio 1/0).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalisasiInput(array $data): array
    {
        if (is_bool($data['di_bukit_palma'] ?? null)) {
            $data['di_bukit_palma'] = $data['di_bukit_palma'] ? 1 : 0;
        }

        return $data;
    }

    /**
     * Memastikan hanya kolom alamat sesuai pilihan tempat tinggal yang terisi.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function bersihkanAlamat(array $data): array
    {
        $diBukitPalma = self::adalahBukitPalma($data['di_bukit_palma'] ?? false);
        $data['di_bukit_palma'] = $diBukitPalma;

        if ($diBukitPalma) {
            $data['alamat'] = null;
        } else {
            $data['blok'] = null;
        }

        return $data;
    }

    private static function adalahBukitPalma(mixed $nilai): bool
    {
        return filter_var($nilai, FILTER_VALIDATE_BOOLEAN);
    }
}

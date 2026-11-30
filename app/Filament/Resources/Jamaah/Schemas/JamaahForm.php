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
use Filament\Infolists\Components\TextEntry;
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
                TextEntry::make('user.name')
                    ->label('Nama akun Google')
                    ->state(fn (?Jamaah $record): ?string => $record?->user?->name)
                    ->visible(fn (?Jamaah $record): bool => $record?->user_id !== null),
                TextInput::make('no_wa')
                    ->label('Nomor WhatsApp')
                    ->type('tel')
                    ->inputMode('tel')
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
                        self::aturanDataJamaah(static fn (DataJamaah $dj, ?string $nilai): ?string => $dj->normalisasiWa($nilai)),
                    ]),
                Radio::make('jenis_kelamin')
                    ->label('Jenis kelamin')
                    ->options(collect(JenisKelamin::cases())
                        ->mapWithKeys(fn (JenisKelamin $jenisKelamin): array => [$jenisKelamin->value => $jenisKelamin->label()])
                        ->all())
                    ->formatStateUsing(fn (JenisKelamin|string|null $state): ?string => $state instanceof JenisKelamin ? $state->value : $state)
                    ->dehydrateStateUsing(fn (JenisKelamin|string|null $state): ?string => filled($state)
                        ? ($state instanceof JenisKelamin ? $state->value : $state)
                        : null)
                    ->inline()
                    ->nullable(),
                TextInput::make('alamat')
                    ->label('Alamat')
                    ->required()
                    ->trim()
                    ->rules([
                        self::aturanDataJamaah(static fn (DataJamaah $dj, ?string $nilai): string => $dj->validasiAlamat($nilai)),
                    ])
                    ->helperText('Contoh: Bukit Palma Blok C5/55'),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->trim()
                    ->maxLength(255)
                    ->nullable()
                    ->extraInputAttributes(['autocapitalize' => 'none'])
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Str::lower(trim($state)) : null)
                    ->unique(ignoreRecord: true)
                    ->helperText(fn (?Jamaah $record): string => $record?->user_id !== null
                        ? 'Terkunci karena sudah tertaut ke akun jamaah.'
                        : 'Bila diisi dengan Gmail jamaah, akunnya tertaut otomatis saat ia login.')
                    ->disabled(fn (?Jamaah $record): bool => $record?->user_id !== null),
                Textarea::make('catatan')
                    ->label('Catatan')
                    ->rows(3)
                    ->nullable()
                    ->helperText('Hanya terlihat pengurus.'),
            ]);
    }

    /**
     * @param  Closure(DataJamaah, ?string): mixed  $validasi
     */
    private static function aturanDataJamaah(Closure $validasi): Closure
    {
        return static fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($validasi): void {
            try {
                $validasi(app(DataJamaah::class), is_string($value) ? $value : null);
            } catch (DonasiException $e) {
                $fail($e->getMessage());
            }
        };
    }
}

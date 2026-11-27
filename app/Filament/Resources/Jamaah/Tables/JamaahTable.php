<?php

namespace App\Filament\Resources\Jamaah\Tables;

use App\Enums\JenisKelamin;
use App\Enums\Wilayah;
use App\Models\Jamaah;
use App\Models\User;
use App\Support\DataJamaah;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class JamaahTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('user'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('nama')->orderBy('id'))
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('no_wa')
                    ->label('Nomor WhatsApp')
                    ->placeholder('—')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $angka = preg_replace('/\D+/', '', $search) ?? '';

                        if ($angka === '') {
                            return $query->whereRaw('1 = 0');
                        }

                        $angkaNormal = self::normalisasiPencarianWa($angka);

                        return $query->where(function (Builder $sub) use ($angka, $angkaNormal): void {
                            $sub->where('no_wa', 'like', "%{$angka}%");

                            if ($angkaNormal !== '' && $angkaNormal !== $angka) {
                                $sub->orWhere('no_wa', 'like', "%{$angkaNormal}%");
                            }
                        });
                    }),
                TextColumn::make('jenis_kelamin')
                    ->label('Jenis kelamin')
                    ->formatStateUsing(fn (JenisKelamin|string|null $state): string => self::parseJenisKelamin($state)?->label() ?? '—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('alamat')
                    ->label('Alamat')
                    ->placeholder('—')
                    ->visibleFrom('md'),
                TextColumn::make('wilayah')
                    ->label('Wilayah')
                    ->badge()
                    ->formatStateUsing(fn (Wilayah|string|null $state): string => self::parseWilayah($state)?->label() ?? '—')
                    ->color(fn (Wilayah|string|null $state): string => match (self::parseWilayah($state)) {
                        Wilayah::DalamPerum => 'success',
                        Wilayah::LuarPerum => 'gray',
                        Wilayah::PerluDicek => 'warning',
                        default => 'gray',
                    })
                    ->description(fn (Jamaah $record): ?string => $record->wilayah_manual ? 'Dibetulkan pengurus' : null),
                TextColumn::make('punya_akun')
                    ->label('Punya akun')
                    ->badge()
                    ->state(fn (Jamaah $record): string => $record->user_id !== null ? 'Ya' : 'Tidak')
                    ->color(fn (string $state): string => $state === 'Ya' ? 'success' : 'gray')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user.name')
                    ->label('Nama akun Google')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('mungkin_sama')
                    ->label('Kemungkinan dobel')
                    ->badge()
                    ->state(fn (Jamaah $record): ?string => Jamaah::query()->whereKey($record->id)->mungkinSama()->exists()
                        ? 'Mungkin sama'
                        : null)
                    ->color('warning'),
            ])
            ->filters([
                SelectFilter::make('wilayah')
                    ->label('Wilayah')
                    ->options(collect(Wilayah::cases())
                        ->mapWithKeys(fn (Wilayah $wilayah): array => [$wilayah->value => $wilayah->label()])
                        ->all()),
                Filter::make('mungkin_sama')
                    ->label('Mungkin sama')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->mungkinSama()),
                TernaryFilter::make('punya_akun')
                    ->label('Punya akun')
                    ->placeholder('Semua')
                    ->trueLabel('Ya')
                    ->falseLabel('Tidak')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('user_id'),
                        false: fn (Builder $query): Builder => $query->whereNull('user_id'),
                        blank: fn (Builder $query): Builder => $query,
                    ),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('ubahWilayah')
                        ->label('Ubah Wilayah')
                        ->icon('heroicon-o-map-pin')
                        ->color('gray')
                        ->visible(fn (Jamaah $record): bool => Gate::allows('update', $record))
                        ->authorize('update')
                        ->modalHeading(fn (Jamaah $record): string => "Ubah Wilayah {$record->nama}")
                        ->modalSubmitActionLabel('Simpan')
                        ->fillForm(fn (Jamaah $record): array => [
                            'wilayah' => $record->wilayah_manual && $record->wilayah !== Wilayah::PerluDicek
                                ? $record->wilayah?->value
                                : 'otomatis',
                        ])
                        ->schema([
                            Select::make('wilayah')
                                ->label('Wilayah')
                                ->options([
                                    Wilayah::DalamPerum->value => Wilayah::DalamPerum->label(),
                                    Wilayah::LuarPerum->value => Wilayah::LuarPerum->label(),
                                    'otomatis' => 'Ikuti deteksi alamat',
                                ])
                                ->selectablePlaceholder(false)
                                ->required(),
                        ])
                        ->action(function (array $data, Jamaah $record, Action $action): void {
                            $user = auth()->user();

                            if (! $user instanceof User) {
                                $action->halt();

                                return;
                            }

                            $pilihan = is_string($data['wilayah'] ?? null) ? $data['wilayah'] : null;

                            if ($pilihan === 'otomatis') {
                                $wilayah = null;
                            } else {
                                $wilayah = $pilihan !== null ? Wilayah::tryFrom($pilihan) : null;

                                if ($wilayah === null) {
                                    Notification::make()
                                        ->danger()
                                        ->title('Pilihan Wilayah tidak valid.')
                                        ->send();

                                    $action->halt();

                                    return;
                                }
                            }

                            try {
                                app(DataJamaah::class)->tetapkanWilayah($record, $wilayah, $user);
                            } catch (DomainException $e) {
                                Notification::make()
                                    ->danger()
                                    ->title($e->getMessage())
                                    ->send();

                                $action->halt();

                                return;
                            }

                            Notification::make()
                                ->success()
                                ->title('Wilayah jamaah diperbarui.')
                                ->send();
                        }),
                    Action::make('gabungkan')
                        ->label('Gabungkan')
                        ->icon('heroicon-o-arrows-pointing-in')
                        ->color('warning')
                        ->visible(fn (Jamaah $record): bool => Gate::allows('gabungkan', $record))
                        ->authorize('gabungkan')
                        ->requiresConfirmation()
                        ->modalHeading(fn (Jamaah $record): string => "Gabungkan data dobel ke {$record->nama}")
                        ->modalDescription(fn (Jamaah $record): string => "{$record->nama} tetap ada. Data yang dipilih di bawah dihapus; isian yang kosong di {$record->nama} diisi dari data itu, dan akunnya (bila ada) pindah ke {$record->nama}.")
                        ->modalSubmitActionLabel('Gabungkan')
                        ->schema([
                            Select::make('lain_id')
                                ->label('Data dobel yang akan dihapus')
                                ->options(fn (Jamaah $record): array => self::kandidatGabungOptions($record))
                                ->searchable()
                                ->getSearchResultsUsing(fn (string $search, Jamaah $record): array => self::kandidatGabungOptions($record, $search))
                                ->getOptionLabelUsing(function (mixed $value, Jamaah $record): ?string {
                                    if (! is_numeric($value)) {
                                        return null;
                                    }

                                    $calon = Jamaah::query()
                                        ->whereKeyNot($record->id)
                                        ->find((int) $value);

                                    return $calon !== null ? self::labelKandidatGabung($calon) : null;
                                })
                                ->required(),
                        ])
                        ->action(function (array $data, Jamaah $record, Action $action): void {
                            $user = auth()->user();

                            if (! $user instanceof User) {
                                $action->halt();

                                return;
                            }

                            $lain = Jamaah::query()->find((int) ($data['lain_id'] ?? 0));

                            if ($lain === null) {
                                Notification::make()
                                    ->danger()
                                    ->title('Catatan yang dipilih tidak ditemukan.')
                                    ->send();

                                $action->halt();

                                return;
                            }

                            try {
                                app(DataJamaah::class)->gabungkan($record, $lain, $user);
                            } catch (DomainException $e) {
                                Notification::make()
                                    ->danger()
                                    ->title($e->getMessage())
                                    ->send();

                                $action->halt();

                                return;
                            }

                            Notification::make()
                                ->success()
                                ->title('Data jamaah berhasil digabung.')
                                ->send();
                        }),
                    self::hapusAction(),
                ]),
            ])
            ->toolbarActions([]);
    }

    public static function hapusAction(): DeleteAction
    {
        return DeleteAction::make()
            ->modalDescription('Data jamaah ini dihapus permanen. Akun login-nya (bila ada) tidak ikut terhapus.');
    }

    /**
     * @return array<int, string>
     */
    private static function kandidatGabungOptions(Jamaah $record, ?string $search = null): array
    {
        $namaNormal = Str::lower(trim($record->nama));

        $query = Jamaah::query()->whereKeyNot($record->id);

        if ($search !== null && trim($search) !== '') {
            $cari = trim($search);
            $polaTeks = '%'.Str::lower($cari).'%';
            $angka = preg_replace('/\D+/', '', $cari) ?? '';
            $angkaNormal = $angka !== '' ? self::normalisasiPencarianWa($angka) : '';

            $query->where(function (Builder $sub) use ($polaTeks, $angka, $angkaNormal): void {
                $sub->whereRaw('LOWER(nama) LIKE ?', [$polaTeks]);

                if ($angka !== '') {
                    $sub->orWhere('no_wa', 'like', "%{$angka}%");
                }

                if ($angkaNormal !== '' && $angkaNormal !== $angka) {
                    $sub->orWhere('no_wa', 'like', "%{$angkaNormal}%");
                }
            });
        }

        if (filled($record->no_wa)) {
            $query->orderByRaw(
                'CASE WHEN no_wa = ? OR LOWER(TRIM(nama)) = ? THEN 0 ELSE 1 END',
                [$record->no_wa, $namaNormal],
            );
        } else {
            $query->orderByRaw(
                'CASE WHEN LOWER(TRIM(nama)) = ? THEN 0 ELSE 1 END',
                [$namaNormal],
            );
        }

        return $query
            ->orderBy('nama')
            ->orderBy('id')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (Jamaah $calon): array => [
                $calon->id => self::labelKandidatGabung($calon),
            ])
            ->all();
    }

    private static function labelKandidatGabung(Jamaah $calon): string
    {
        $bagian = [$calon->nama];

        if (filled($calon->no_wa)) {
            $bagian[] = $calon->no_wa;
        }

        if (filled($calon->alamat)) {
            $bagian[] = $calon->alamat;
        }

        if ($calon->user_id !== null) {
            $bagian[] = 'Punya akun';
        }

        return implode(' · ', $bagian);
    }

    private static function normalisasiPencarianWa(string $angka): string
    {
        if (str_starts_with($angka, '0062')) {
            $angka = substr($angka, 2);
        } elseif (str_starts_with($angka, '00') && strlen($angka) >= 8) {
            $angka = substr($angka, 2);
        }

        if (str_starts_with($angka, '620') && strlen($angka) >= 8) {
            $angka = '62'.substr($angka, 3);
        }

        return match (true) {
            str_starts_with($angka, '00') => $angka,
            str_starts_with($angka, '0') => '62'.substr($angka, 1),
            str_starts_with($angka, '8') => '62'.$angka,
            default => $angka,
        };
    }

    private static function parseJenisKelamin(JenisKelamin|string|null $state): ?JenisKelamin
    {
        if ($state instanceof JenisKelamin) {
            return $state;
        }

        return JenisKelamin::tryFrom((string) $state);
    }

    private static function parseWilayah(Wilayah|string|null $state): ?Wilayah
    {
        if ($state instanceof Wilayah) {
            return $state;
        }

        return Wilayah::tryFrom((string) $state);
    }
}

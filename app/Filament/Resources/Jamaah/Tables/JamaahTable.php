<?php

namespace App\Filament\Resources\Jamaah\Tables;

use App\Enums\JenisKelamin;
use App\Models\Jamaah;
use App\Models\User;
use App\Support\DataJamaah;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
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

                            if ($angkaNormal !== $angka) {
                                $sub->orWhere('no_wa', 'like', "%{$angkaNormal}%");
                            }
                        });
                    }),
                TextColumn::make('jenis_kelamin')
                    ->label('Jenis kelamin')
                    ->formatStateUsing(fn (JenisKelamin|string|null $state): string => self::parseJenisKelamin($state)?->label() ?? '—'),
                TextColumn::make('alamat_lengkap')
                    ->label('Alamat')
                    ->state(fn (Jamaah $record): string => $record->alamatLengkap())
                    ->placeholder('—'),
                TextColumn::make('punya_akun')
                    ->label('Punya akun')
                    ->badge()
                    ->state(fn (Jamaah $record): string => $record->user_id !== null ? 'Ya' : 'Tidak')
                    ->color(fn (string $state): string => $state === 'Ya' ? 'success' : 'gray'),
                TextColumn::make('mungkin_sama')
                    ->label('Tanda')
                    ->badge()
                    ->state(fn (Jamaah $record): ?string => Jamaah::query()->whereKey($record->id)->mungkinSama()->exists()
                        ? 'Mungkin sama'
                        : null)
                    ->color('warning'),
            ])
            ->filters([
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
                Action::make('gabungkan')
                    ->label('Gabungkan')
                    ->icon('heroicon-o-arrows-pointing-in')
                    ->color('warning')
                    ->visible(fn (Jamaah $record): bool => Gate::allows('gabungkan', $record))
                    ->authorize('gabungkan')
                    ->requiresConfirmation()
                    ->modalHeading(fn (Jamaah $record): string => "Gabungkan ke {$record->nama}")
                    ->modalDescription(fn (Jamaah $record): string => "Data yang dipilih akan dihapus. Isian yang kosong di {$record->nama} diisi dari data itu, dan akunnya (bila ada) pindah ke {$record->nama}.")
                    ->modalSubmitActionLabel('Gabungkan')
                    ->schema([
                        Select::make('lain_id')
                            ->label('Catatan yang digabungkan')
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
                DeleteAction::make(),
            ])
            ->toolbarActions([]);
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

        $alamat = $calon->alamatLengkap();
        if ($alamat !== '') {
            $bagian[] = $alamat;
        }

        if ($calon->user_id !== null) {
            $bagian[] = 'Punya akun';
        }

        return implode(' · ', $bagian);
    }

    private static function normalisasiPencarianWa(string $angka): string
    {
        return match (true) {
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
}

<?php

namespace App\Filament\Resources\SumbanganRelawan\Tables;

use App\Enums\JalurSumbangan;
use App\Enums\StatusSumbanganRelawan;
use App\Models\Relawan;
use App\Models\SumbanganRelawan;
use App\Models\User;
use App\Support\Relawan\RelawanLayanan;
use App\Support\Rupiah;
use Closure;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class SumbanganRelawanTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'transaksi',
                'relawan.user.jamaah',
            ]))
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [StatusSumbanganRelawan::Menunggu->value])
                ->orderByDesc('created_at')
                ->orderByDesc('id'))
            ->columns([
                TextColumn::make('transaksi.tanggal')
                    ->label('Tanggal Transaksi')
                    ->date('d M Y'),
                TextColumn::make('relawan')
                    ->label('Relawan')
                    ->state(function (SumbanganRelawan $record): string {
                        $relawan = $record->relawan;
                        if ($relawan === null) {
                            return '—';
                        }

                        $nama = $relawan->user?->nama_lengkap ?? '—';

                        return "{$relawan->kode()} \u{2013} {$nama}";
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $cari = trim($search);
                        if ($cari === '') {
                            return $query;
                        }

                        return $query->whereHas('relawan', function (Builder $relawanQuery) use ($cari): void {
                            if (ctype_digit($cari)) {
                                $relawanQuery->where(function (Builder $sub) use ($cari): void {
                                    $sub->where('nomor', (int) $cari)
                                        ->orWhereHas('user', fn (Builder $userQuery): Builder => $userQuery->cariNamaLengkap($cari));
                                });

                                return;
                            }

                            $relawanQuery->whereHas('user', fn (Builder $userQuery): Builder => $userQuery->cariNamaLengkap($cari));
                        });
                    }),
                TextColumn::make('jalur')
                    ->label('Jalur')
                    ->formatStateUsing(fn (JalurSumbangan|string|null $state): string => self::parseJalur($state)?->label() ?? (string) $state),
                TextColumn::make('nominal')
                    ->label('Nominal')
                    ->formatStateUsing(fn (int $state): string => Rupiah::format($state))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('hak')
                    ->label('Hak')
                    ->formatStateUsing(fn (int $state): string => Rupiah::format($state))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (StatusSumbanganRelawan|string|null $state): string => self::parseStatus($state)?->label() ?? (string) $state)
                    ->color(fn (StatusSumbanganRelawan|string|null $state): string => match (self::parseStatus($state)) {
                        StatusSumbanganRelawan::Menunggu => 'warning',
                        StatusSumbanganRelawan::Diterima => 'success',
                        StatusSumbanganRelawan::Ditolak => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(StatusSumbanganRelawan::cases())
                        ->mapWithKeys(fn (StatusSumbanganRelawan $status): array => [$status->value => $status->label()])
                        ->all())
                    ->default(StatusSumbanganRelawan::Menunggu->value),
            ])
            ->recordActions([
                Action::make('gantiRelawan')
                    ->label('Ganti relawan')
                    ->icon('heroicon-o-arrows-right-left')
                    ->color('info')
                    ->modalHeading('Ganti relawan')
                    ->modalSubmitActionLabel('Simpan')
                    ->visible(fn (SumbanganRelawan $record): bool => $record->status !== StatusSumbanganRelawan::Diterima && Gate::allows('ganti', $record))
                    ->authorize('ganti')
                    ->schema([
                        Select::make('relawan_id')
                            ->label('Relawan')
                            ->options(fn (): array => self::relawanAktifOptions())
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (array $data, SumbanganRelawan $record, Action $action): void {
                        $baru = Relawan::query()->find((int) ($data['relawan_id'] ?? 0));

                        if ($baru === null) {
                            Notification::make()
                                ->danger()
                                ->title('Relawan tidak ditemukan.')
                                ->send();

                            $action->halt();

                            return;
                        }

                        self::jalankan(
                            $action,
                            fn (User $user) => app(RelawanLayanan::class)->ganti($record, $baru, $user),
                            "Sumbangan dialihkan ke relawan {$baru->kode()}.",
                        );
                    }),
                Action::make('lepas')
                    ->label('Lepas')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Lepas sumbangan dari relawan?')
                    ->modalDescription('Catatan relawan akan dilepas, sedangkan Transaksi keuangannya tetap ada.')
                    ->modalSubmitActionLabel('Lepas')
                    ->visible(fn (SumbanganRelawan $record): bool => $record->status !== StatusSumbanganRelawan::Diterima && Gate::allows('lepas', $record))
                    ->authorize('lepas')
                    ->action(function (SumbanganRelawan $record, Action $action): void {
                        self::jalankan(
                            $action,
                            fn (User $user) => app(RelawanLayanan::class)->lepas($record, $user),
                            'Sumbangan dilepas dari relawan.',
                        );
                    }),
            ])
            ->toolbarActions([]);
    }

    /**
     * Menjalankan aksi pengelolaan sumbangan relawan dengan penanganan error domain terpusat.
     *
     * @param  Closure(User): mixed  $operasi
     */
    private static function jalankan(Action $action, Closure $operasi, string $pesanSukses): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            $action->halt();

            return;
        }

        try {
            $operasi($user);
        } catch (DomainException|AuthorizationException $e) {
            Notification::make()
                ->danger()
                ->title($e->getMessage())
                ->send();

            $action->halt();

            return;
        }

        Notification::make()
            ->success()
            ->title($pesanSukses)
            ->send();
    }

    /**
     * @return array<int, string>
     */
    private static function relawanAktifOptions(): array
    {
        return Relawan::query()
            ->with('user.jamaah')
            ->where('aktif', true)
            ->orderBy('nomor')
            ->get()
            ->mapWithKeys(fn (Relawan $relawan): array => [
                $relawan->id => "{$relawan->kode()} \u{2013} {$relawan->user->nama_lengkap}",
            ])
            ->all();
    }

    private static function parseJalur(JalurSumbangan|string|null $state): ?JalurSumbangan
    {
        if ($state instanceof JalurSumbangan) {
            return $state;
        }

        return JalurSumbangan::tryFrom((string) $state);
    }

    private static function parseStatus(StatusSumbanganRelawan|string|null $state): ?StatusSumbanganRelawan
    {
        if ($state instanceof StatusSumbanganRelawan) {
            return $state;
        }

        return StatusSumbanganRelawan::tryFrom((string) $state);
    }
}

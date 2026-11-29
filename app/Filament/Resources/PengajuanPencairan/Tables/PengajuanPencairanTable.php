<?php

namespace App\Filament\Resources\PengajuanPencairan\Tables;

use App\Enums\StatusPengajuan;
use App\Enums\StatusSumbanganRelawan;
use App\Models\PengajuanPencairan;
use App\Models\Rekening;
use App\Models\User;
use App\Support\Relawan\RelawanLayanan;
use App\Support\Rupiah;
use Closure;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Gate;

class PengajuanPencairanTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'relawan' => fn (BelongsTo $relawan): BelongsTo => $relawan
                    ->with(['user.jamaah'])
                    ->withSum([
                        'sumbangan as hak_diterima_sum' => fn (Builder $sub): Builder => $sub
                            ->where('status', StatusSumbanganRelawan::Diterima)
                            ->whereHas('transaksi', fn (Builder $transaksi): Builder => $transaksi->berlaku()),
                    ], 'hak')
                    ->withSum([
                        'pengajuan as dicairkan_sum' => fn (Builder $sub): Builder => $sub
                            ->where('status', StatusPengajuan::Disetujui),
                    ], 'nominal'),
            ]))
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [StatusPengajuan::Menunggu->value])
                ->orderByDesc('created_at')
                ->orderByDesc('id'))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Tanggal ajuan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('relawan')
                    ->label('Relawan')
                    ->state(function (PengajuanPencairan $record): string {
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
                TextColumn::make('nominal')
                    ->label('Nominal')
                    ->formatStateUsing(fn (int $state): string => Rupiah::format($state))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('sisa_hak')
                    ->label('Sisa hak saat ini')
                    ->state(fn (PengajuanPencairan $record): int => (int) ($record->relawan?->getAttribute('hak_diterima_sum') ?? 0) - (int) ($record->relawan?->getAttribute('dicairkan_sum') ?? 0))
                    ->formatStateUsing(fn (int $state): string => Rupiah::format($state))
                    ->alignEnd(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (StatusPengajuan|string|null $state): string => self::parseStatus($state)?->label() ?? (string) $state)
                    ->color(fn (StatusPengajuan|string|null $state): string => match (self::parseStatus($state)) {
                        StatusPengajuan::Menunggu => 'warning',
                        StatusPengajuan::Disetujui => 'success',
                        StatusPengajuan::Ditolak => 'danger',
                        default => 'gray',
                    })
                    ->tooltip(fn (PengajuanPencairan $record): ?string => $record->status === StatusPengajuan::Ditolak
                        ? $record->alasan_tolak
                        : null),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(StatusPengajuan::cases())
                        ->mapWithKeys(fn (StatusPengajuan $status): array => [$status->value => $status->label()])
                        ->all())
                    ->default(StatusPengajuan::Menunggu->value),
            ])
            ->recordActions([
                Action::make('setujui')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Setujui pengajuan pencairan')
                    ->modalDescription('Sistem akan mencatat Transaksi keluar dari Dana Pembangunan.')
                    ->modalSubmitActionLabel('Setujui')
                    ->visible(fn (PengajuanPencairan $record): bool => self::bisaDiputuskan($record))
                    ->authorize('putuskan')
                    ->schema([
                        Select::make('rekening_id')
                            ->label('Rekening')
                            ->options(fn (): array => self::rekeningAktifOptions())
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (array $data, PengajuanPencairan $record, Action $action): void {
                        self::jalankan(
                            $action,
                            fn (User $user) => app(RelawanLayanan::class)->setujuiPencairan(
                                $record,
                                (int) $data['rekening_id'],
                                $user,
                            ),
                            'Pengajuan pencairan disetujui dan Transaksi keluar dicatat.',
                        );
                    }),
                Action::make('tolak')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->modalHeading('Tolak pengajuan pencairan')
                    ->modalSubmitActionLabel('Tolak')
                    ->visible(fn (PengajuanPencairan $record): bool => self::bisaDiputuskan($record))
                    ->authorize('putuskan')
                    ->schema([
                        Textarea::make('alasan')
                            ->label('Alasan Penolakan')
                            ->rows(3)
                            ->minLength(3)
                            ->maxLength(255)
                            ->required(),
                    ])
                    ->action(function (array $data, PengajuanPencairan $record, Action $action): void {
                        self::jalankan(
                            $action,
                            fn (User $user) => app(RelawanLayanan::class)->tolakPencairan($record, (string) $data['alasan'], $user),
                            'Pengajuan pencairan ditolak.',
                        );
                    }),
            ])
            ->toolbarActions([]);
    }

    /**
     * Menjalankan aksi keputusan pengajuan pencairan dengan penanganan error domain terpusat.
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
    private static function rekeningAktifOptions(): array
    {
        return Rekening::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->pluck('nama', 'id')
            ->all();
    }

    private static function bisaDiputuskan(PengajuanPencairan $record): bool
    {
        return $record->status === StatusPengajuan::Menunggu
            && Gate::allows('putuskan', $record);
    }

    private static function parseStatus(StatusPengajuan|string|null $state): ?StatusPengajuan
    {
        if ($state instanceof StatusPengajuan) {
            return $state;
        }

        return StatusPengajuan::tryFrom((string) $state);
    }
}

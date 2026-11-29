<?php

namespace App\Filament\Resources\KlaimRelawan\Tables;

use App\Enums\StatusPengajuan;
use App\Models\KlaimRelawan;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Relawan\RelawanLayanan;
use App\Support\Rupiah;
use Closure;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class KlaimRelawanTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'relawan.user.jamaah',
            ]))
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [StatusPengajuan::Menunggu->value])
                ->orderByDesc('created_at')
                ->orderByDesc('id'))
            ->columns([
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('relawan')
                    ->label('Relawan')
                    ->state(function (KlaimRelawan $record): string {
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
                TextColumn::make('catatan')
                    ->label('Catatan')
                    ->limit(40)
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();

                        if (! is_string($state) || mb_strlen($state) <= $column->getCharacterLimit()) {
                            return null;
                        }

                        return $state;
                    })
                    ->placeholder('—')
                    ->visibleFrom('md'),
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
                    ->tooltip(fn (KlaimRelawan $record): ?string => $record->status === StatusPengajuan::Ditolak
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
                Action::make('lihatBukti')
                    ->label('Lihat bukti')
                    ->icon('heroicon-o-paper-clip')
                    ->color('gray')
                    ->url(fn (KlaimRelawan $record): string => route('relawan.bukti', $record), shouldOpenInNewTab: true)
                    ->visible(fn (KlaimRelawan $record): bool => filled($record->bukti) && Gate::allows('view', $record)),
                Action::make('setujui')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->modalHeading('Setujui klaim relawan')
                    ->modalSubmitActionLabel('Setujui')
                    ->visible(fn (KlaimRelawan $record): bool => self::bisaDiputuskan($record))
                    ->authorize('putuskan')
                    ->schema(function (KlaimRelawan $record): array {
                        $opsi = self::kandidatOptions($record);

                        if ($opsi === []) {
                            return [
                                TextEntry::make('tidak_ada_kandidat')
                                    ->hiddenLabel()
                                    ->state('Belum ada Transaksi Pembangunan yang cocok. Catat dulu Transaksi-nya dari mutasi.'),
                            ];
                        }

                        return [
                            Select::make('transaksi_id')
                                ->label('Transaksi')
                                ->options($opsi)
                                ->required(),
                        ];
                    })
                    ->modalSubmitAction(fn (Action $action, ?KlaimRelawan $record): Action => ($record === null || self::kandidatOptions($record) === [])
                        ? $action->hidden()
                        : $action)
                    ->action(function (array $data, KlaimRelawan $record, Action $action): void {
                        if (blank($data['transaksi_id'] ?? null)) {
                            Notification::make()
                                ->danger()
                                ->title('Belum ada Transaksi Pembangunan yang cocok. Catat dulu Transaksi-nya dari mutasi.')
                                ->send();

                            $action->halt();

                            return;
                        }

                        $transaksi = Transaksi::query()->find((int) $data['transaksi_id']);

                        if ($transaksi === null) {
                            Notification::make()
                                ->danger()
                                ->title('Transaksi tidak ditemukan.')
                                ->send();

                            $action->halt();

                            return;
                        }

                        self::jalankan(
                            $action,
                            fn (User $user) => app(RelawanLayanan::class)->setujuiKlaim($record, $transaksi, $user),
                            'Klaim relawan disetujui.',
                        );
                    }),
                Action::make('tolak')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->modalHeading('Tolak klaim relawan')
                    ->modalSubmitActionLabel('Tolak')
                    ->visible(fn (KlaimRelawan $record): bool => self::bisaDiputuskan($record))
                    ->authorize('putuskan')
                    ->schema([
                        Textarea::make('alasan')
                            ->label('Alasan Penolakan')
                            ->rows(3)
                            ->minLength(3)
                            ->maxLength(255)
                            ->required(),
                    ])
                    ->action(function (array $data, KlaimRelawan $record, Action $action): void {
                        self::jalankan(
                            $action,
                            fn (User $user) => app(RelawanLayanan::class)->tolakKlaim($record, (string) $data['alasan'], $user),
                            'Klaim relawan ditolak.',
                        );
                    }),
            ])
            ->toolbarActions([]);
    }

    /**
     * Menjalankan aksi keputusan klaim relawan dengan penanganan error domain terpusat.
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
    private static function kandidatOptions(KlaimRelawan $record): array
    {
        return app(RelawanLayanan::class)->kandidatKlaim($record)
            ->mapWithKeys(function (Transaksi $transaksi): array {
                $tanggal = $transaksi->tanggal->locale('id')->translatedFormat('j M Y');
                $nominal = Rupiah::format($transaksi->nominal);
                $keterangan = filled($transaksi->keterangan)
                    ? Str::limit((string) $transaksi->keterangan, 40)
                    : '—';

                return [
                    $transaksi->id => "{$tanggal} \u{00B7} {$nominal} \u{00B7} {$keterangan}",
                ];
            })
            ->all();
    }

    private static function bisaDiputuskan(KlaimRelawan $record): bool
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

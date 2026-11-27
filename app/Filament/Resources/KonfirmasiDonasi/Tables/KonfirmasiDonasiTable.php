<?php

namespace App\Filament\Resources\KonfirmasiDonasi\Tables;

use App\Enums\JenisKategori;
use App\Enums\StatusKonfirmasi;
use App\Models\KanalDonasi;
use App\Models\Kategori;
use App\Models\KonfirmasiDonasi;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Donasi;
use App\Support\Keuangan;
use App\Support\Rupiah;
use Closure;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class KonfirmasiDonasiTable
{
    private const int MAX_NOMINAL_TRANSAKSI = 1_000_000_000_000;

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'user.jamaah',
                'kanal',
                'pemeriksa',
            ]))
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [StatusKonfirmasi::Menunggu->value])
                ->orderByDesc('created_at')
                ->orderByDesc('id'))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Tanggal kirim')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('user.nama_lengkap')
                    ->label('Pengirim')
                    ->description(fn (KonfirmasiDonasi $record): ?string => $record->user?->jamaah?->no_wa)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas(
                        'user',
                        fn (Builder $userQuery): Builder => $userQuery->cariNamaLengkap($search),
                    )),
                TextColumn::make('kanal.nama')
                    ->label('Kanal'),
                TextColumn::make('nominal')
                    ->label('Nominal')
                    ->formatStateUsing(fn (int $state): string => Rupiah::format($state))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('tanggal_transfer')
                    ->label('Tanggal transfer')
                    ->date('d M Y')
                    ->visibleFrom('md')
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
                    ->formatStateUsing(fn (StatusKonfirmasi|string|null $state): string => self::parseStatus($state)?->label() ?? (string) $state)
                    ->color(fn (StatusKonfirmasi|string|null $state): string => match (self::parseStatus($state)) {
                        StatusKonfirmasi::Menunggu => 'warning',
                        StatusKonfirmasi::Diterima => 'success',
                        StatusKonfirmasi::Ditolak => 'danger',
                        StatusKonfirmasi::Dibatalkan => 'gray',
                        default => 'gray',
                    })
                    ->tooltip(fn (KonfirmasiDonasi $record): ?string => $record->status === StatusKonfirmasi::Ditolak
                        ? $record->alasan_tolak
                        : null),
                TextColumn::make('pemeriksa.name')
                    ->label('Pemeriksa')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(StatusKonfirmasi::cases())
                        ->mapWithKeys(fn (StatusKonfirmasi $status): array => [$status->value => $status->label()])
                        ->all())
                    ->default(StatusKonfirmasi::Menunggu->value),
                SelectFilter::make('kanal_donasi_id')
                    ->label('Kanal')
                    ->options(fn (): array => KanalDonasi::query()
                        ->orderBy('urutan')
                        ->orderBy('id')
                        ->pluck('nama', 'id')
                        ->all()),
            ])
            ->recordActions([
                Action::make('terima')
                    ->label('Terima')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->modalHeading('Terima Konfirmasi Donasi')
                    ->visible(fn (KonfirmasiDonasi $record): bool => self::bolehVerifikasi($record))
                    ->authorize('verifikasi')
                    ->fillForm(fn (KonfirmasiDonasi $record): array => [
                        'tanggal' => app(Keuangan::class)->bulanSudahDitutup($record->tanggal_transfer)
                            ? now()->format('Y-m-d')
                            : $record->tanggal_transfer->format('Y-m-d'),
                        'nominal' => $record->nominal,
                        'kategori_id' => self::kategoriDefaultTerima(),
                    ])
                    ->schema([
                        DatePicker::make('tanggal')
                            ->label('Tanggal')
                            ->maxDate(fn (): string => now()->format('Y-m-d'))
                            ->required(),
                        TextInput::make('nominal')
                            ->label('Nominal')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(self::MAX_NOMINAL_TRANSAKSI)
                            ->prefix('Rp')
                            ->required(),
                        Select::make('kategori_id')
                            ->label('Kategori')
                            ->options(fn (): array => self::kategoriPemasukanAktifOptions())
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (array $data, KonfirmasiDonasi $record, Action $action): void {
                        self::jalankan(
                            $action,
                            fn (User $user): Transaksi => app(Donasi::class)->terima($record, [
                                'tanggal' => (string) $data['tanggal'],
                                'nominal' => (int) $data['nominal'],
                                'kategori_id' => (int) $data['kategori_id'],
                            ], $user),
                            'Konfirmasi donasi diterima dan Transaksi dicatat.',
                        );
                    }),
                ActionGroup::make([
                    Action::make('lihatBukti')
                        ->label('Lihat bukti')
                        ->icon('heroicon-o-paper-clip')
                        ->color('gray')
                        ->url(fn (KonfirmasiDonasi $record): string => route('donasi.bukti', $record), shouldOpenInNewTab: true)
                        ->visible(fn (KonfirmasiDonasi $record): bool => filled($record->bukti) && Gate::allows('view', $record)),
                    Action::make('cocokkan')
                        ->label('Cocokkan')
                        ->icon('heroicon-o-link')
                        ->color('info')
                        ->modalHeading('Cocokkan Konfirmasi Donasi')
                        ->visible(fn (KonfirmasiDonasi $record): bool => self::bolehVerifikasi($record))
                        ->authorize('verifikasi')
                        ->schema(function (KonfirmasiDonasi $record): array {
                            $opsi = self::kandidatOptions($record);

                            if ($opsi === []) {
                                return [
                                    TextEntry::make('tidak_ada_kandidat')
                                        ->hiddenLabel()
                                        ->state('Belum ada Transaksi yang cocok.'),
                                ];
                            }

                            return [
                                Select::make('transaksi_id')
                                    ->label('Transaksi')
                                    ->options($opsi)
                                    ->required(),
                            ];
                        })
                        ->modalSubmitAction(fn (Action $action, ?KonfirmasiDonasi $record): Action => ($record === null || self::kandidatOptions($record) === [])
                            ? $action->hidden()
                            : $action)
                        ->action(function (array $data, KonfirmasiDonasi $record, Action $action): void {
                            if (blank($data['transaksi_id'] ?? null)) {
                                Notification::make()
                                    ->danger()
                                    ->title('Belum ada Transaksi yang cocok.')
                                    ->send();

                                $action->halt();

                                return;
                            }

                            self::jalankan(
                                $action,
                                fn (User $user) => app(Donasi::class)->cocokkan(
                                    $record,
                                    Transaksi::query()->findOrFail((int) $data['transaksi_id']),
                                    $user,
                                ),
                                'Konfirmasi donasi dicocokkan ke Transaksi.',
                            );
                        }),
                    Action::make('tolak')
                        ->label('Tolak')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->modalHeading('Tolak Konfirmasi Donasi')
                        ->visible(fn (KonfirmasiDonasi $record): bool => self::bolehVerifikasi($record))
                        ->authorize('verifikasi')
                        ->schema([
                            Textarea::make('alasan')
                                ->label('Alasan Penolakan')
                                ->rows(3)
                                ->maxLength(500)
                                ->required(),
                        ])
                        ->action(function (array $data, KonfirmasiDonasi $record, Action $action): void {
                            self::jalankan(
                                $action,
                                fn (User $user) => app(Donasi::class)->tolak($record, (string) $data['alasan'], $user),
                                'Konfirmasi donasi ditolak.',
                            );
                        }),
                ]),
            ]);
    }

    /**
     * Menjalankan aksi verifikasi Donasi dengan penanganan DomainException terpusat.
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
            ->title($pesanSukses)
            ->send();
    }

    private static function kategoriDefaultTerima(): ?int
    {
        $id = Kategori::query()
            ->where('nama', 'Pemasukan Umum')
            ->where('jenis', JenisKategori::Pemasukan)
            ->where('aktif', true)
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * @return array<int, string>
     */
    private static function kategoriPemasukanAktifOptions(): array
    {
        return Kategori::query()
            ->where('aktif', true)
            ->where('jenis', JenisKategori::Pemasukan)
            ->orderBy('nama')
            ->pluck('nama', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private static function kandidatOptions(KonfirmasiDonasi $record): array
    {
        return app(Donasi::class)->kandidatCocok($record)
            ->mapWithKeys(function (Transaksi $transaksi): array {
                $tanggal = $transaksi->tanggal->locale('id')->translatedFormat('j M Y');
                $nominal = Rupiah::format($transaksi->nominal);
                $kategori = $transaksi->kategori?->nama ?? '—';
                $keterangan = filled($transaksi->keterangan)
                    ? Str::limit((string) $transaksi->keterangan, 40)
                    : '—';

                return [
                    $transaksi->id => "{$tanggal} · {$nominal} · {$kategori} · {$keterangan}",
                ];
            })
            ->all();
    }

    private static function bolehVerifikasi(KonfirmasiDonasi $record): bool
    {
        return $record->status === StatusKonfirmasi::Menunggu
            && Gate::allows('verifikasi', KonfirmasiDonasi::class);
    }

    private static function parseStatus(StatusKonfirmasi|string|null $state): ?StatusKonfirmasi
    {
        if ($state instanceof StatusKonfirmasi) {
            return $state;
        }

        return StatusKonfirmasi::tryFrom((string) $state);
    }
}

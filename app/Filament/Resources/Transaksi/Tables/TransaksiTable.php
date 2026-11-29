<?php

namespace App\Filament\Resources\Transaksi\Tables;

use App\Enums\Arah;
use App\Enums\JalurSumbangan;
use App\Enums\JenisTransaksi;
use App\Enums\Role;
use App\Exceptions\RelawanException;
use App\Filament\Resources\Transaksi\Schemas\TransaksiForm;
use App\Models\Dana;
use App\Models\Rekening;
use App\Models\Relawan;
use App\Models\SumbanganRelawan;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Keuangan;
use App\Support\Relawan\RelawanLayanan;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Gate;

class TransaksiTable
{
    public static function configure(Table $table): Table
    {
        Transaksi::resolveRelationUsing(
            'sumbanganRelawan',
            fn (Transaksi $transaksi): HasOne => $transaksi->hasOne(SumbanganRelawan::class, 'transaksi_id'),
        );

        $programAktif = null;
        $relawanAktifByNomor = null;

        $cekProgramAktif = static function () use (&$programAktif): bool {
            return $programAktif ??= app(RelawanLayanan::class)->programAktif();
        };

        $cocokkanEkor = static function (int $nominal) use ($cekProgramAktif, &$relawanAktifByNomor): ?Relawan {
            if (! $cekProgramAktif() || $nominal < 1) {
                return null;
            }

            $ekor = $nominal % 1000;
            if ($ekor === 0) {
                return null;
            }

            $relawanAktifByNomor ??= Relawan::query()
                ->where('aktif', true)
                ->get()
                ->keyBy('nomor');

            return $relawanAktifByNomor->get($ekor);
        };

        return $table
            ->modifyQueryUsing(function (Builder $query) use ($table): Builder {
                $query->with(['kategori', 'dana', 'rekening', 'pembuat', 'sumbanganRelawan.relawan']);

                $tampilkanDibatalkan = (bool) data_get(
                    $table->getLivewire()->getTableFilterState('tampilkan_dibatalkan'),
                    'isActive',
                    false,
                );

                if (! $tampilkanDibatalkan) {
                    $query->whereNull('dibatalkan_at');
                }

                return $query;
            })
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('tanggal')->orderByDesc('id'))
            ->columns([
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->description(fn (Transaksi $record): string => $record->kategori?->nama ?? '—')
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('tanggal', $direction)->orderBy('id', $direction)),
                TextColumn::make('jenis')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(function (JenisTransaksi|string|null $state, Transaksi $record): string {
                        $jenis = self::parseJenis($state);

                        if ($jenis === JenisTransaksi::Biasa) {
                            return $record->arah->label();
                        }

                        return $jenis?->label() ?? (string) $state;
                    })
                    ->color(fn (JenisTransaksi|string|null $state): string => match (self::parseJenis($state)) {
                        JenisTransaksi::Biasa => 'gray',
                        JenisTransaksi::SaldoAwal => 'info',
                        JenisTransaksi::Transfer, JenisTransaksi::PindahDana => 'warning',
                        JenisTransaksi::Penyesuaian => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('dana.nama')
                    ->label('Dana')
                    ->visibleFrom('md'),
                TextColumn::make('rekening.nama')
                    ->label('Rekening')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('nominal')
                    ->label('Nominal')
                    ->formatStateUsing(fn (Transaksi $record): string => ($record->arah === Arah::Masuk ? '+' : "\u{2212}").Rupiah::format($record->nominal))
                    ->color(fn (Transaksi $record): string => $record->arah === Arah::Masuk ? 'success' : 'danger')
                    ->alignEnd(),
                TextColumn::make('keterangan')
                    ->label('Keterangan')
                    ->limit(40)
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();

                        if (! is_string($state) || mb_strlen($state) <= $column->getCharacterLimit()) {
                            return null;
                        }

                        return $state;
                    })
                    ->placeholder('—')
                    ->visibleFrom('md')
                    ->searchable(),
                TextColumn::make('pembuat.name')
                    ->label('Pembuat')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('relawan')
                    ->label('Relawan')
                    ->state(function (Transaksi $record) use ($cocokkanEkor): ?string {
                        $sumbangan = $record->sumbanganRelawan;

                        if ($sumbangan instanceof SumbanganRelawan) {
                            $kode = $sumbangan->relawan?->kode() ?? '—';

                            return "{$kode} \u{00B7} {$sumbangan->status->label()}";
                        }

                        if (! self::bisaDicatatUntukRelawan($record)) {
                            return null;
                        }

                        $relawan = $cocokkanEkor($record->nominal);

                        return $relawan !== null ? "Ekor cocok {$relawan->kode()}?" : null;
                    })
                    ->visibleFrom('md'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Transaksi $record): ?string => $record->isDibatalkan() ? 'Dibatalkan' : null)
                    ->color('danger')
                    ->tooltip(fn (Transaksi $record): ?string => $record->isDibatalkan() ? $record->alasan_batal : null),
            ])
            ->filters([
                SelectFilter::make('dana_id')
                    ->label('Dana')
                    ->options(fn (): array => Dana::query()->orderBy('nama')->pluck('nama', 'id')->all()),
                SelectFilter::make('rekening_id')
                    ->label('Rekening')
                    ->options(fn (): array => Rekening::query()->orderBy('nama')->pluck('nama', 'id')->all()),
                SelectFilter::make('jenis')
                    ->label('Jenis')
                    ->options(collect(JenisTransaksi::cases())->mapWithKeys(fn (JenisTransaksi $jenis): array => [$jenis->value => $jenis->label()])->all()),
                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options(fn (): array => self::bulanOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        $nilai = $data['value'] ?? null;

                        if (! is_string($nilai) || ! preg_match('/^\d{4}-\d{2}$/', $nilai)) {
                            return $query;
                        }

                        $awal = CarbonImmutable::createFromFormat('!Y-m', $nilai, config('app.timezone'))->startOfMonth();
                        $akhir = $awal->endOfMonth();

                        return $query->whereBetween('tanggal', [$awal->format('Y-m-d'), $akhir->format('Y-m-d')]);
                    }),
                Filter::make('tampilkan_dibatalkan')
                    ->label('Tampilkan yang dibatalkan')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query),
            ])
            ->recordActions([
                Action::make('bukti')
                    ->label('Bukti')
                    ->icon('heroicon-o-paper-clip')
                    ->color('gray')
                    ->url(fn (Transaksi $record): string => route('keuangan.bukti', $record), shouldOpenInNewTab: true)
                    ->visible(fn (Transaksi $record): bool => filled($record->bukti)),
                ActionGroup::make([
                    Action::make('koreksi')
                        ->label('Koreksi')
                        ->icon('heroicon-o-pencil-square')
                        ->modalHeading('Koreksi Transaksi')
                        ->modalDescription('Membatalkan Transaksi ini dan langsung mencatat penggantinya yang benar. Hanya untuk bulan yang belum Tutup Buku.')
                        ->visible(fn (Transaksi $record): bool => Gate::allows('koreksi', $record))
                        ->authorize('koreksi')
                        ->fillForm(fn (Transaksi $record): array => [
                            'tanggal' => $record->tanggal->format('Y-m-d'),
                            'kategori_id' => $record->kategori_id,
                            'dana_id' => $record->dana_id,
                            'rekening_id' => $record->rekening_id,
                            'nominal' => $record->nominal,
                            'keterangan' => $record->keterangan,
                            'bukti' => $record->bukti,
                        ])
                        ->schema(TransaksiForm::koreksiFields())
                        ->action(function (array $data, Transaksi $record, Action $action): void {
                            TransaksiForm::jalankan(
                                $action,
                                fn (User $user): Transaksi => app(Keuangan::class)->koreksi(
                                    $record,
                                    TransaksiForm::ekstrakDataBiasa($data, $record->bukti),
                                    (string) $data['alasan'],
                                    $user,
                                ),
                                'Transaksi berhasil dikoreksi.',
                            );
                        }),
                    Action::make('batalkan')
                        ->label('Batalkan')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Batalkan Transaksi')
                        ->modalDescription(fn (Transaksi $record): string => $record->pasangan_id !== null
                            ? 'Kedua sisi Transfer / Pindah Dana akan dibatalkan dan tetap tersimpan sebagai jejak.'
                            : 'Transaksi yang dibatalkan tetap tersimpan sebagai jejak dan tidak dihitung dalam saldo.')
                        ->modalSubmitActionLabel('Batalkan Transaksi')
                        ->visible(fn (Transaksi $record): bool => Gate::allows('batalkan', $record))
                        ->authorize('batalkan')
                        ->schema([
                            Textarea::make('alasan')
                                ->label('Alasan Pembatalan')
                                ->rows(2)
                                ->required(),
                        ])
                        ->action(function (array $data, Transaksi $record, Action $action): void {
                            TransaksiForm::jalankan(
                                $action,
                                fn (User $user) => app(Keuangan::class)->batalkan($record, (string) $data['alasan'], $user),
                                'Transaksi berhasil dibatalkan.',
                            );
                        }),
                    Action::make('penyesuaian')
                        ->label('Penyesuaian')
                        ->icon('heroicon-o-adjustments-horizontal')
                        ->modalHeading('Transaksi Penyesuaian')
                        ->modalDescription('Membetulkan kesalahan dari bulan yang sudah Tutup Buku. Dicatat di bulan berjalan.')
                        ->visible(fn (Transaksi $record): bool => Gate::allows('penyesuaian', Transaksi::class)
                            && app(Keuangan::class)->bulanSudahDitutup($record->tanggal))
                        ->authorize('penyesuaian')
                        ->schema(TransaksiForm::penyesuaianFields())
                        ->action(function (array $data, Transaksi $record, Action $action): void {
                            TransaksiForm::jalankan(
                                $action,
                                fn (User $user): Transaksi => app(Keuangan::class)->penyesuaian(
                                    $record,
                                    TransaksiForm::ekstrakDataPenyesuaian($data, null),
                                    (string) $data['alasan'],
                                    $user,
                                ),
                                'Transaksi Penyesuaian berhasil dicatat.',
                            );
                        }),
                    Action::make('catatRelawan')
                        ->label('Catat untuk relawan')
                        ->icon('heroicon-o-user-plus')
                        ->color('info')
                        ->modalHeading('Catat sumbangan untuk relawan')
                        ->modalSubmitActionLabel('Catat')
                        ->visible(fn (Transaksi $record): bool => self::bolehCatatRelawan($record, $cekProgramAktif()))
                        ->authorize(fn (Transaksi $record): bool => self::bolehCatatRelawan($record, $cekProgramAktif()))
                        ->fillForm(fn (Transaksi $record): array => [
                            'relawan_id' => $cocokkanEkor($record->nominal)?->id,
                        ])
                        ->schema([
                            Select::make('relawan_id')
                                ->label('Relawan')
                                ->options(fn (): array => self::relawanAktifOptions())
                                ->searchable()
                                ->required(),
                        ])
                        ->action(function (array $data, Transaksi $record, Action $action): void {
                            $user = auth()->user();

                            if (! $user instanceof User) {
                                $action->halt();

                                return;
                            }

                            $relawan = Relawan::query()->find((int) ($data['relawan_id'] ?? 0));

                            if ($relawan === null) {
                                Notification::make()
                                    ->danger()
                                    ->title('Relawan tidak ditemukan.')
                                    ->send();

                                $action->halt();

                                return;
                            }

                            try {
                                app(RelawanLayanan::class)->catatUntuk($record, $relawan, JalurSumbangan::Transfer, $user);
                            } catch (RelawanException|AuthorizationException $e) {
                                Notification::make()
                                    ->danger()
                                    ->title($e->getMessage())
                                    ->send();

                                $action->halt();

                                return;
                            }

                            $record->unsetRelation('sumbanganRelawan');

                            Notification::make()
                                ->success()
                                ->title("Sumbangan dicatat untuk relawan {$relawan->kode()}.")
                                ->send();
                        }),
                ]),
            ]);
    }

    private static function bisaDicatatUntukRelawan(Transaksi $record): bool
    {
        return ! $record->isDibatalkan()
            && $record->jenis === JenisTransaksi::Biasa
            && $record->arah === Arah::Masuk
            && $record->dana?->kode === 'pembangunan'
            && $record->sumbanganRelawan === null;
    }

    private static function bolehCatatRelawan(Transaksi $record, bool $programAktif): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->hasRole(Role::Bendahara)
            && $programAktif
            && self::bisaDicatatUntukRelawan($record);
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

    private static function parseJenis(JenisTransaksi|string|null $state): ?JenisTransaksi
    {
        if ($state instanceof JenisTransaksi) {
            return $state;
        }

        return JenisTransaksi::tryFrom((string) $state);
    }

    /**
     * @return array<string, string>
     */
    private static function bulanOptions(): array
    {
        $opsi = [];
        $tanggals = Transaksi::query()
            ->select('tanggal')
            ->distinct()
            ->orderByDesc('tanggal')
            ->pluck('tanggal');

        foreach ($tanggals as $tanggal) {
            if (! $tanggal instanceof CarbonInterface) {
                continue;
            }

            $kunci = $tanggal->format('Y-m');
            $opsi[$kunci] ??= $tanggal->locale('id')->translatedFormat('F Y');
        }

        return $opsi;
    }
}

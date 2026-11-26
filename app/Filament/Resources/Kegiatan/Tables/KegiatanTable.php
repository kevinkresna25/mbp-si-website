<?php

namespace App\Filament\Resources\Kegiatan\Tables;

use App\Enums\JenisKegiatan;
use App\Models\Kegiatan;
use App\Models\KegiatanLibur;
use App\Models\User;
use App\Support\JadwalKegiatan;
use Carbon\CarbonImmutable;
use Closure;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class KegiatanTable
{
    private const int MAKS_OPSI_LIBUR = 8;

    private const int RENTANG_HARI_OPSI_LIBUR = 366;

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('libur'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('mulai')->orderBy('id'))
            ->columns([
                TextColumn::make('judul')
                    ->label('Judul')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('jenis')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (JenisKegiatan|string|null $state): string => self::parseJenis($state)?->label() ?? (string) $state)
                    ->color(fn (JenisKegiatan|string|null $state): string => match (self::parseJenis($state)) {
                        JenisKegiatan::Kajian => 'primary',
                        JenisKegiatan::Sosial => 'success',
                        JenisKegiatan::HariBesar => 'warning',
                        default => 'gray',
                    })
                    ->visibleFrom('md'),
                TextColumn::make('jadwal')
                    ->label('Jadwal')
                    ->state(fn (Kegiatan $record): string => JadwalKegiatan::kalimat($record))
                    ->visibleFrom('md'),
                TextColumn::make('berikutnya')
                    ->label('Berikutnya')
                    ->state(function (Kegiatan $record): string {
                        $item = JadwalKegiatan::berikutnya($record);

                        return $item !== null
                            ? JadwalKegiatan::formatTanggalJam($item->mulai)
                            : '—';
                    }),
                IconColumn::make('tampil')
                    ->label('Tampil')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('jadwal_status')
                    ->label('Status jadwal')
                    ->options([
                        'akan_datang' => 'Akan datang',
                        'sudah_lewat' => 'Sudah lewat',
                    ])
                    ->default('akan_datang')
                    ->placeholder('Semua')
                    ->query(fn (Builder $query, array $data): Builder => self::terapkanFilterJadwal($query, $data['value'] ?? null)),
                SelectFilter::make('jenis')
                    ->label('Jenis')
                    ->options(collect(JenisKegiatan::cases())
                        ->mapWithKeys(fn (JenisKegiatan $jenis): array => [$jenis->value => $jenis->label()])
                        ->all()),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('liburkan')
                        ->label('Liburkan tanggal')
                        ->icon('heroicon-o-pause-circle')
                        ->color('warning')
                        ->modalHeading(fn (Kegiatan $record): string => "Liburkan {$record->judul}")
                        ->modalDescription('Tanggal yang dipilih tampil sebagai Libur di jadwal publik. Tanggal lain tetap berjalan seperti biasa.')
                        ->modalSubmitActionLabel('Liburkan')
                        ->visible(fn (Kegiatan $record): bool => $record->rutin
                            && Gate::allows('update', $record)
                            && self::opsiLiburkan($record) !== [])
                        ->authorize('update')
                        ->schema([
                            Select::make('tanggal')
                                ->label('Tanggal')
                                ->options(fn (Kegiatan $record): array => self::opsiLiburkan($record))
                                ->required(),
                            Textarea::make('alasan')
                                ->label('Alasan (opsional)')
                                ->rows(2)
                                ->maxLength(150)
                                ->nullable(),
                        ])
                        ->action(function (array $data, Kegiatan $record, Action $action): void {
                            self::jalankan(
                                $action,
                                function (User $user) use ($data, $record): void {
                                    $tanggal = CarbonImmutable::createFromFormat('!Y-m-d', (string) $data['tanggal'], 'Asia/Jakarta');
                                    if (! $tanggal instanceof CarbonImmutable) {
                                        return;
                                    }

                                    JadwalKegiatan::liburkan(
                                        $record,
                                        $tanggal,
                                        filled($data['alasan'] ?? null) ? (string) $data['alasan'] : null,
                                        $user,
                                    );
                                },
                                'Tanggal kegiatan ditandai Libur.',
                            );
                        }),
                    Action::make('batalkanLibur')
                        ->label('Batalkan Libur')
                        ->icon('heroicon-o-arrow-uturn-left')
                        ->color('gray')
                        ->modalHeading(fn (Kegiatan $record): string => "Batalkan Libur {$record->judul}")
                        ->modalDescription('Tanggal yang dipilih kembali tampil sebagai jadwal biasa.')
                        ->modalSubmitActionLabel('Batalkan Libur')
                        ->visible(fn (Kegiatan $record): bool => Gate::allows('update', $record)
                            && self::opsiBatalkanLibur($record) !== [])
                        ->authorize('update')
                        ->schema([
                            Select::make('tanggal')
                                ->label('Tanggal Libur')
                                ->options(fn (Kegiatan $record): array => self::opsiBatalkanLibur($record))
                                ->required(),
                        ])
                        ->action(function (array $data, Kegiatan $record, Action $action): void {
                            self::jalankan(
                                $action,
                                function (User $user) use ($data, $record): void {
                                    $tanggal = CarbonImmutable::createFromFormat('!Y-m-d', (string) $data['tanggal'], 'Asia/Jakarta');
                                    if (! $tanggal instanceof CarbonImmutable) {
                                        return;
                                    }

                                    JadwalKegiatan::batalLibur($record, $tanggal, $user);
                                },
                                'Tanda Libur dibatalkan.',
                            );
                        }),
                    self::hapusAction(),
                ]),
            ])
            ->toolbarActions([]);
    }

    public static function hapusAction(): DeleteAction
    {
        return DeleteAction::make()
            ->modalDescription('Kegiatan dan gambarnya dihapus permanen.')
            ->authorizationTooltip();
    }

    /**
     * Memfilter Kegiatan Akan datang vs Sudah lewat secara konsisten dengan JadwalKegiatan::sudahLewat.
     *
     * @param  Builder<Kegiatan>  $query
     * @return Builder<Kegiatan>
     */
    private static function terapkanFilterJadwal(Builder $query, mixed $status): Builder
    {
        if (! is_string($status) || ! in_array($status, ['akan_datang', 'sudah_lewat'], true)) {
            return $query;
        }

        $sekarang = now('Asia/Jakarta');
        $hariIni = $sekarang->toDateString();
        $kemarin = $sekarang->subDay()->toDateString();

        // Baris kemarin..hari ini (Sekali) atau rutin berbatas >= kemarin perlu evaluasi jam/libur lewat JadwalKegiatan::sudahLewat.
        $kandidatBatas = Kegiatan::query()
            ->where(function (Builder $q) use ($kemarin, $hariIni): void {
                $q->where(fn (Builder $s) => $s->where('rutin', false)->whereBetween('mulai', [$kemarin, $hariIni]))
                    ->orWhere(fn (Builder $s) => $s->where('rutin', true)->whereNotNull('sampai')->where('sampai', '>=', $kemarin));
            })
            ->get();

        $datangBatasIds = [];
        $lewatBatasIds = [];

        foreach ($kandidatBatas as $kandidat) {
            if (JadwalKegiatan::sudahLewat($kandidat)) {
                $lewatBatasIds[] = $kandidat->id;
            } else {
                $datangBatasIds[] = $kandidat->id;
            }
        }

        if ($status === 'akan_datang') {
            return $query->where(function (Builder $q) use ($hariIni, $datangBatasIds): void {
                $q->where(fn (Builder $s) => $s->where('rutin', false)->where('mulai', '>', $hariIni))
                    ->orWhere(fn (Builder $s) => $s->where('rutin', true)->whereNull('sampai'));

                if ($datangBatasIds !== []) {
                    $q->orWhereIn('id', $datangBatasIds);
                }
            });
        }

        return $query->where(function (Builder $q) use ($kemarin, $lewatBatasIds): void {
            $q->where(fn (Builder $s) => $s->where('rutin', false)->where('mulai', '<', $kemarin))
                ->orWhere(fn (Builder $s) => $s->where('rutin', true)->whereNotNull('sampai')->where('sampai', '<', $kemarin));

            if ($lewatBatasIds !== []) {
                $q->orWhereIn('id', $lewatBatasIds);
            }
        });
    }

    /**
     * Mengambil maksimal 8 jadwal rutin mendatang yang belum ditandai Libur.
     *
     * @return array<string, string>
     */
    private static function opsiLiburkan(Kegiatan $record): array
    {
        if (! $record->rutin) {
            return [];
        }

        $sekarang = now('Asia/Jakarta')->toImmutable();
        $dari = $sekarang->startOfDay();
        $sampai = $dari->addDays(self::RENTANG_HARI_OPSI_LIBUR);

        $sudahLibur = $record->libur
            ->mapWithKeys(fn (KegiatanLibur $item): array => [$item->tanggal->format('Y-m-d') => true])
            ->all();

        $opsi = [];
        foreach (JadwalKegiatan::tanggalAntara($record, $dari, $sampai) as $tanggal) {
            $tanggalStr = $tanggal->format('Y-m-d');
            if (isset($sudahLibur[$tanggalStr])) {
                continue;
            }

            if ($tanggal->isSameDay($sekarang) && self::sudahLewatHariIni($record, $tanggal, $sekarang)) {
                continue;
            }

            $opsi[$tanggalStr] = JadwalKegiatan::formatTanggalDenganHari($tanggal);
            if (count($opsi) >= self::MAKS_OPSI_LIBUR) {
                break;
            }
        }

        return $opsi;
    }

    /**
     * Mengambil daftar tanggal Libur mendatang (hari ini atau sesudahnya) pada Kegiatan ini.
     *
     * @return array<string, string>
     */
    private static function opsiBatalkanLibur(Kegiatan $record): array
    {
        if (! $record->rutin) {
            return [];
        }

        $hariIni = now('Asia/Jakarta')->startOfDay()->toImmutable();

        return $record->libur
            ->filter(fn (KegiatanLibur $item): bool => $item->tanggal->gte($hariIni))
            ->sortBy(fn (KegiatanLibur $item): string => $item->tanggal->format('Y-m-d'))
            ->mapWithKeys(function (KegiatanLibur $item): array {
                $label = JadwalKegiatan::formatTanggalDenganHari($item->tanggal);
                if (filled($item->alasan)) {
                    $label .= " — {$item->alasan}";
                }

                return [$item->tanggal->format('Y-m-d') => $label];
            })
            ->all();
    }

    private static function sudahLewatHariIni(Kegiatan $record, CarbonImmutable $tanggal, CarbonImmutable $sekarang): bool
    {
        $salinan = new Kegiatan([
            'rutin' => false,
            'mulai' => $tanggal->format('Y-m-d'),
            'jam' => $record->jam,
            'badal' => $record->badal,
        ]);

        return JadwalKegiatan::sudahLewat($salinan);
    }

    /**
     * Menjalankan aksi Libur dengan penanganan DomainException terpusat.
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

    private static function parseJenis(JenisKegiatan|string|null $state): ?JenisKegiatan
    {
        if ($state instanceof JenisKegiatan) {
            return $state;
        }

        return JenisKegiatan::tryFrom((string) $state);
    }
}

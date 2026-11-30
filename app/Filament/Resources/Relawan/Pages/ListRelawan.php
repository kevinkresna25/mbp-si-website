<?php

namespace App\Filament\Resources\Relawan\Pages;

use App\Exceptions\RelawanException;
use App\Filament\Resources\Relawan\RelawanResource;
use App\Models\Relawan;
use App\Models\User;
use App\Support\Relawan\RelawanLayanan;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

class ListRelawan extends ListRecords
{
    protected static string $resource = RelawanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('daftar')
                ->label('Daftarkan relawan')
                ->icon('heroicon-o-plus')
                ->modalHeading('Daftarkan relawan')
                ->modalSubmitActionLabel('Daftarkan')
                ->visible(fn (): bool => Gate::allows('daftar', Relawan::class))
                ->authorize(fn (): bool => Gate::allows('daftar', Relawan::class))
                ->schema([
                    Select::make('user_id')
                        ->label('Pengguna')
                        ->options(fn (): array => self::kandidatPenggunaOptions())
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => self::kandidatPenggunaOptions($search))
                        ->getOptionLabelUsing(function (mixed $value): ?string {
                            if (! is_numeric($value)) {
                                return null;
                            }

                            $pengguna = User::query()
                                ->with('jamaah')
                                ->whereDoesntHave('relawan')
                                ->find((int) $value);

                            return $pengguna !== null ? self::labelPengguna($pengguna) : null;
                        })
                        ->required(),
                ])
                ->action(function (array $data, Action $action): void {
                    $oleh = auth()->user();

                    if (! $oleh instanceof User) {
                        $action->halt();

                        return;
                    }

                    $calon = User::query()->find((int) ($data['user_id'] ?? 0));

                    if ($calon === null) {
                        Notification::make()
                            ->danger()
                            ->title('Pengguna tidak ditemukan.')
                            ->send();

                        $action->halt();

                        return;
                    }

                    try {
                        $layanan = app(RelawanLayanan::class);
                        $nomor = $layanan->saranNomor();
                        if ($nomor === null) {
                            throw new RelawanException('Nomor relawan sudah habis.');
                        }

                        $relawan = $layanan->simpanDraf([
                            ['user_id' => $calon->id, 'nomor' => $nomor],
                        ], $oleh)->firstOrFail();

                        $layanan->verifikasi([$relawan->id], $oleh);
                        $relawan->refresh();
                    } catch (RelawanException|AuthorizationException $e) {
                        Notification::make()
                            ->danger()
                            ->title($e->getMessage())
                            ->send();

                        $action->halt();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title("Relawan {$relawan->kode()} berhasil didaftarkan.")
                        ->send();
                }),
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function kandidatPenggunaOptions(?string $search = null): array
    {
        $query = User::query()
            ->with('jamaah')
            ->whereDoesntHave('relawan');

        if ($search !== null && trim($search) !== '') {
            $query->cariNamaLengkap($search);
        }

        return $query
            ->orderBy('name')
            ->orderBy('id')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (User $pengguna): array => [
                $pengguna->id => self::labelPengguna($pengguna),
            ])
            ->all();
    }

    private static function labelPengguna(User $pengguna): string
    {
        return filled($pengguna->email)
            ? "{$pengguna->nama_lengkap} ({$pengguna->email})"
            : $pengguna->nama_lengkap;
    }
}

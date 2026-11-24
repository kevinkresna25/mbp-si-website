<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Exceptions\KeuanganException;
use App\Models\TutupBuku;
use App\Models\User;
use App\Support\Keuangan;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use UnitEnum;

/**
 * @property-read CarbonImmutable|null $periodeBisaDitutup
 * @property-read string|null $namaPeriodeBisaDitutup
 * @property-read Collection<int, TutupBuku> $riwayatTutupBuku
 */
class TutupBukuPage extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-lock-closed';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Tutup Buku';

    protected static ?string $title = 'Tutup Buku';

    protected static ?string $slug = 'tutup-buku';

    protected string $view = 'filament.pages.tutup-buku-page';

    #[Locked]
    public ?int $tahunTutupBuku = null;

    #[Locked]
    public ?int $bulanTutupBuku = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole(Role::Bendahara);
    }

    public function mount(): void
    {
        $this->muatPeriodeBisaDitutup();
    }

    #[Computed]
    public function periodeBisaDitutup(): ?CarbonImmutable
    {
        if ($this->tahunTutupBuku === null || $this->bulanTutupBuku === null) {
            return null;
        }

        return CarbonImmutable::create(
            $this->tahunTutupBuku,
            $this->bulanTutupBuku,
            1,
            0,
            0,
            0,
            config('app.timezone'),
        );
    }

    #[Computed]
    public function namaPeriodeBisaDitutup(): ?string
    {
        return $this->periodeBisaDitutup?->locale('id')->translatedFormat('F Y');
    }

    /**
     * @return Collection<int, TutupBuku>
     */
    #[Computed]
    public function riwayatTutupBuku(): Collection
    {
        return TutupBuku::query()
            ->with('penutup')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('tutupBuku')
                ->label(fn (): string => 'Tutup Buku '.($this->namaPeriodeBisaDitutup ?? ''))
                ->icon('heroicon-o-lock-closed')
                ->color('danger')
                ->visible(fn (): bool => $this->periodeBisaDitutup !== null)
                ->requiresConfirmation()
                ->modalHeading(fn (): string => 'Tutup Buku '.($this->namaPeriodeBisaDitutup ?? ''))
                ->modalDescription(fn (): string => "Sesudah ditutup, Transaksi {$this->namaPeriodeBisaDitutup} tidak bisa dibatalkan atau dikoreksi lagi. Kesalahan dicatat sebagai Transaksi Penyesuaian.")
                ->modalSubmitActionLabel('Tutup Buku')
                ->action(function (Action $action): void {
                    $user = auth()->user();
                    $tahun = $this->tahunTutupBuku;
                    $bulan = $this->bulanTutupBuku;
                    $namaPeriode = $this->namaPeriodeBisaDitutup;

                    if (! $user instanceof User || $tahun === null || $bulan === null || $namaPeriode === null) {
                        $action->halt();

                        return;
                    }

                    try {
                        app(Keuangan::class)->tutupBuku($tahun, $bulan, $user);
                    } catch (KeuanganException $e) {
                        Notification::make()
                            ->danger()
                            ->title($e->getMessage())
                            ->send();

                        $this->muatPeriodeBisaDitutup();

                        return;
                    }

                    $this->muatPeriodeBisaDitutup();

                    Notification::make()
                        ->success()
                        ->title("Tutup Buku {$namaPeriode} selesai.")
                        ->send();
                }),
        ];
    }

    private function muatPeriodeBisaDitutup(): void
    {
        $periode = app(Keuangan::class)->bulanBisaDitutup();

        $this->tahunTutupBuku = $periode?->year;
        $this->bulanTutupBuku = $periode?->month;

        unset($this->periodeBisaDitutup, $this->namaPeriodeBisaDitutup, $this->riwayatTutupBuku);
    }
}

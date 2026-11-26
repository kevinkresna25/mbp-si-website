<?php

namespace App\Filament\Widgets;

use App\Enums\StatusKonfirmasi;
use App\Filament\Resources\KonfirmasiDonasi\KonfirmasiDonasiResource;
use App\Models\Dana;
use App\Models\KonfirmasiDonasi;
use App\Support\Keuangan;
use App\Support\Rupiah;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Gate;

class TugasBendahara extends StatsOverviewWidget
{
    protected static ?int $sort = -2;

    protected static ?bool $isLazyLoaded = false;

    protected ?string $heading = 'Tugas Bendahara';

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return Gate::allows('verifikasi', KonfirmasiDonasi::class);
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $konfirmasiMenunggu = KonfirmasiDonasi::query()
            ->where('status', StatusKonfirmasi::Menunggu)
            ->count();

        $keuangan = app(Keuangan::class);

        $saldoPerDana = Dana::query()
            ->where('aktif', true)
            ->orderBy('id')
            ->get()
            ->map(fn (Dana $dana): Stat => Stat::make(
                "Saldo {$dana->nama}",
                Rupiah::format($keuangan->saldoDana($dana->id)),
            ))
            ->all();

        return [
            Stat::make('Konfirmasi Donasi menunggu', $konfirmasiMenunggu)
                ->color($konfirmasiMenunggu > 0 ? 'warning' : 'success')
                ->url(KonfirmasiDonasiResource::getUrl('index')),
            ...$saldoPerDana,
        ];
    }
}

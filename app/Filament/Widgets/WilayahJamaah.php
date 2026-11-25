<?php

namespace App\Filament\Widgets;

use App\Enums\Wilayah;
use App\Filament\Resources\Jamaah\JamaahResource;
use App\Models\Jamaah;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Gate;

class WilayahJamaah extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected ?string $heading = 'Wilayah Jamaah';

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return Gate::allows('viewAny', Jamaah::class);
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $jumlahPerWilayah = Jamaah::query()
            ->toBase()
            ->selectRaw('wilayah, COUNT(*) as jumlah')
            ->groupBy('wilayah')
            ->pluck('jumlah', 'wilayah');

        return collect(Wilayah::cases())
            ->map(function (Wilayah $wilayah) use ($jumlahPerWilayah): Stat {
                $jumlah = (int) ($jumlahPerWilayah[$wilayah->value] ?? 0);

                $stat = Stat::make($wilayah->label(), $jumlah)
                    ->color(match ($wilayah) {
                        Wilayah::DalamPerum => 'success',
                        Wilayah::LuarPerum => 'gray',
                        Wilayah::PerluDicek => 'warning',
                    })
                    ->url(JamaahResource::getUrl('index', [
                        'filters' => [
                            'wilayah' => [
                                'value' => $wilayah->value,
                            ],
                        ],
                    ]));

                return $wilayah === Wilayah::PerluDicek
                    ? $stat->description('Alamat belum terbaca. Periksa lalu tetapkan.')
                    : $stat;
            })
            ->all();
    }
}

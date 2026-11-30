<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Dasbor\Sedekah;
use App\Models\SedekahQris;
use App\Models\User;
use App\Support\Qris\DaftarDonatur;
use App\Support\Rupiah;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class SedekahSaya extends Widget
{
    protected static ?int $sort = 1;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.sedekah-saya';

    public static function canView(): bool
    {
        return Auth::user() instanceof User;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return [
                'kali' => 0,
                'totalRupiah' => Rupiah::format(0),
                'urutanRutin' => null,
                'sedekahUrl' => Sedekah::getUrl(),
            ];
        }

        $kini = now('Asia/Jakarta')->toImmutable();
        $ringkasan = SedekahQris::query()
            ->lunasPadaBulan($kini->year, $kini->month)
            ->where('user_id', $user->id)
            ->selectRaw('COUNT(*) as kali, COALESCE(SUM(nominal), 0) as total')
            ->toBase()
            ->first();

        $kali = (int) ($ringkasan->kali ?? 0);
        $total = (int) ($ringkasan->total ?? 0);

        return [
            'kali' => $kali,
            'totalRupiah' => Rupiah::format($total),
            'urutanRutin' => $kali > 0 ? DaftarDonatur::urutanRutin($user, $kini) : null,
            'sedekahUrl' => Sedekah::getUrl(),
        ];
    }
}

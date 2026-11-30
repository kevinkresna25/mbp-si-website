<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Dasbor\Relawan as RelawanPage;
use App\Models\Relawan;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class RelawanSaya extends Widget
{
    protected static ?int $sort = 2;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.relawan-saya';

    public static function canView(): bool
    {
        return RelawanPage::canAccess();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        $relawan = $user instanceof User
            ? Relawan::query()->terverifikasi()->where('user_id', $user->id)->first()
            : null;

        return [
            'kode' => $relawan?->kode(),
            'relawanUrl' => RelawanPage::getUrl(),
        ];
    }
}

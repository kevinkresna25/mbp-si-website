<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\RekapQris\RekapQrisResource;
use App\Models\RekapQris;
use App\Support\Qris\RekapQrisLayanan;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;

class PengingatRekapQris extends Widget
{
    protected static ?int $sort = 0;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.pengingat-rekap-qris';

    public static function canView(): bool
    {
        return Gate::allows('rekap', RekapQris::class)
            && app(RekapQrisLayanan::class)->pesanPengingat() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $pesan = Gate::allows('rekap', RekapQris::class)
            ? app(RekapQrisLayanan::class)->pesanPengingat()
            : null;

        return [
            'pesan' => $pesan,
            'rekapUrl' => RekapQrisResource::getUrl('index', ['action' => 'rekap']),
        ];
    }
}

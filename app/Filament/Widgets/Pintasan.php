<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Jamaah\JamaahResource;
use App\Filament\Resources\Kabar\KabarResource;
use App\Filament\Resources\Kegiatan\KegiatanResource;
use App\Filament\Resources\KonfirmasiDonasi\KonfirmasiDonasiResource;
use App\Filament\Resources\PesanKontak\PesanKontakResource;
use App\Filament\Resources\Transaksi\TransaksiResource;
use App\Models\KonfirmasiDonasi;
use App\Models\Transaksi;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;

class Pintasan extends Widget
{
    protected static ?int $sort = -1;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.pintasan';

    public static function canView(): bool
    {
        return self::daftarPintasan() !== [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'pintasan' => self::daftarPintasan(),
        ];
    }

    /**
     * @return list<array{label: string, url: string, icon: string}>
     */
    private static function daftarPintasan(): array
    {
        $kandidat = [
            [
                'izin' => Gate::allows('catat', Transaksi::class),
                'label' => 'Catat Transaksi',
                'url' => fn (): string => TransaksiResource::getUrl('index', ['action' => 'catat']),
                'icon' => 'heroicon-o-plus',
            ],
            [
                'izin' => Gate::allows('verifikasi', KonfirmasiDonasi::class),
                'label' => 'Periksa Konfirmasi Donasi',
                'url' => fn (): string => KonfirmasiDonasiResource::getUrl('index'),
                'icon' => 'heroicon-o-clipboard-document-check',
            ],
            [
                'izin' => KegiatanResource::canCreate(),
                'label' => 'Tambah Kegiatan',
                'url' => fn (): string => KegiatanResource::getUrl('create'),
                'icon' => 'heroicon-o-calendar-days',
            ],
            [
                'izin' => KabarResource::canCreate(),
                'label' => 'Tulis Kabar',
                'url' => fn (): string => KabarResource::getUrl('create'),
                'icon' => 'heroicon-o-newspaper',
            ],
            [
                'izin' => PesanKontakResource::canViewAny(),
                'label' => 'Baca Pesan Kontak',
                'url' => fn (): string => PesanKontakResource::getUrl('index'),
                'icon' => 'heroicon-o-inbox',
            ],
            [
                'izin' => JamaahResource::canViewAny(),
                'label' => 'Data Jamaah',
                'url' => fn (): string => JamaahResource::getUrl('index'),
                'icon' => 'heroicon-o-user-group',
            ],
        ];

        $hasil = [];
        foreach ($kandidat as $item) {
            if (! $item['izin']) {
                continue;
            }

            $hasil[] = [
                'label' => $item['label'],
                'url' => $item['url'](),
                'icon' => $item['icon'],
            ];
        }

        return $hasil;
    }
}

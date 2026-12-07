<?php

namespace App\Filament\Pages\Dasbor;

use App\Models\KonfirmasiDonasi;
use App\Models\SedekahQris;
use App\Models\User;
use App\Providers\Filament\PengurusPanelProvider;
use App\Support\Donasi;
use BackedEnum;
use DomainException;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use UnitEnum;

/**
 * @property-read Collection<int, SedekahQris> $riwayatSedekahQris
 * @property-read Collection<int, KonfirmasiDonasi> $riwayatDonasi
 */
class Riwayat extends Page
{
    protected static ?string $slug = 'donations';

    protected static ?string $title = 'Riwayat';

    protected static ?string $navigationLabel = 'Riwayat';

    protected static string|UnitEnum|null $navigationGroup = PengurusPanelProvider::GRUP_MILIK_SAYA;

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected string $view = 'filament.pages.dasbor.riwayat';

    public string $pesanStatus = '';

    public string $pesanGalat = '';

    /**
     * @return Collection<int, SedekahQris>
     */
    #[Computed]
    public function riwayatSedekahQris(): Collection
    {
        return SedekahQris::query()
            ->with('dana')
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return Collection<int, KonfirmasiDonasi>
     */
    #[Computed]
    public function riwayatDonasi(): Collection
    {
        return KonfirmasiDonasi::query()
            ->with('kanal')
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function batalkan(int $id): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403);
        }

        $this->pesanStatus = '';
        $this->pesanGalat = '';

        $konfirmasi = KonfirmasiDonasi::query()->findOrFail($id);

        try {
            app(Donasi::class)->batalkan($konfirmasi, $user);
        } catch (DomainException $e) {
            $this->pesanGalat = $e->getMessage();

            return;
        }

        unset($this->riwayatDonasi);
        $this->pesanStatus = 'Konfirmasi donasi dibatalkan.';
        $this->js("document.getElementById('status-riwayat')?.focus()");
    }
}

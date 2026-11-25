<?php

namespace App\Filament\Resources\PesanKontak\Pages;

use App\Filament\Resources\PesanKontak\PesanKontakResource;
use App\Filament\Resources\PesanKontak\Tables\PesanKontakTable;
use App\Models\PesanKontak;
use App\Models\User;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Gate;

class ViewPesanKontak extends ViewRecord
{
    protected static string $resource = PesanKontakResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $pengguna = auth()->user();
        $pesan = $this->getRecord();

        if ($pengguna instanceof User && $pesan instanceof PesanKontak && Gate::forUser($pengguna)->allows('tandaiDibaca', $pesan)) {
            $pesan->tandaiDibaca($pengguna);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            PesanKontakTable::hapusAction(),
        ];
    }
}

<?php

namespace App\Filament\Pages\Dasbor;

use App\Exceptions\DonasiException;
use App\Models\Jamaah;
use App\Models\User;
use App\Providers\Filament\PengurusPanelProvider;
use App\Support\DataJamaah;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use UnitEnum;

/**
 * @property-read Jamaah|null $jamaah
 * @property-read bool $dataDiriLengkap
 */
class Akun extends Page
{
    protected static ?string $slug = 'profile';

    protected static ?string $title = 'Akun';

    protected static ?string $navigationLabel = 'Akun';

    protected static string|UnitEnum|null $navigationGroup = PengurusPanelProvider::GRUP_MILIK_SAYA;

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user';

    protected string $view = 'filament.pages.dasbor.akun';

    public string $nama = '';

    public string $no_wa = '';

    public string $jenis_kelamin = '';

    public string $alamat = '';

    public string $pesanStatus = '';

    public function mount(): void
    {
        $jamaah = $this->jamaah;

        if ($jamaah !== null) {
            $this->nama = filled($jamaah->nama) ? $jamaah->nama : '';
            $this->no_wa = $jamaah->no_wa ?? '';
            $this->jenis_kelamin = $jamaah->jenis_kelamin?->value ?? '';
            $this->alamat = $jamaah->alamat ?? '';
        }
    }

    #[Computed]
    public function jamaah(): ?Jamaah
    {
        return Jamaah::query()
            ->where('user_id', Auth::id())
            ->first();
    }

    #[Computed]
    public function dataDiriLengkap(): bool
    {
        return $this->jamaah?->dataDiriLengkap() ?? false;
    }

    public function simpan(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403);
        }

        $this->resetValidation();
        $this->pesanStatus = '';

        $belumLengkap = ! $this->dataDiriLengkap;

        try {
            $jamaah = app(DataJamaah::class)->simpanDataDiri($user, [
                'nama' => $this->nama,
                'no_wa' => $this->no_wa,
                'jenis_kelamin' => $this->jenis_kelamin,
                'alamat' => $this->alamat,
            ]);
        } catch (DonasiException $e) {
            $this->addError($this->kolomUntukGalat($e->getMessage()), $e->getMessage());

            return;
        }

        $this->nama = $jamaah->nama;
        $this->no_wa = $jamaah->no_wa ?? '';
        $this->jenis_kelamin = $jamaah->jenis_kelamin?->value ?? '';
        $this->alamat = $jamaah->alamat ?? '';
        unset($this->jamaah, $this->dataDiriLengkap);

        if ($belumLengkap) {
            session()->flash('status', 'Data Diri tersimpan.');
            $this->redirectIntended(Ringkasan::getUrl());

            return;
        }

        $this->pesanStatus = 'Data Diri diperbarui.';
    }

    private function kolomUntukGalat(string $pesan): string
    {
        return match (true) {
            str_starts_with($pesan, 'Nama ') => 'nama',
            str_contains($pesan, 'WhatsApp') => 'no_wa',
            str_starts_with($pesan, 'Jenis kelamin') => 'jenis_kelamin',
            str_starts_with($pesan, 'Alamat') => 'alamat',
            default => 'nama',
        };
    }
}

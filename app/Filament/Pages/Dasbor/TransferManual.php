<?php

namespace App\Filament\Pages\Dasbor;

use App\Models\KanalDonasi;
use App\Models\User;
use App\Providers\Filament\PengurusPanelProvider;
use App\Support\Donasi;
use App\Support\Rupiah;
use BackedEnum;
use DomainException;
use Filament\Pages\Page;
use Filament\Support\Facades\FilamentView;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\WithFileUploads;
use UnitEnum;

/**
 * @property-read Collection<int, KanalDonasi> $daftarKanal
 */
class TransferManual extends Page
{
    use WithFileUploads;

    protected static ?string $slug = 'transfer';

    protected static ?string $title = 'Transfer Manual';

    protected static ?string $navigationLabel = 'Transfer Manual';

    protected static string|UnitEnum|null $navigationGroup = PengurusPanelProvider::GRUP_MILIK_SAYA;

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-library';

    protected string $view = 'filament.pages.dasbor.transfer-manual';

    public string $kanal_donasi_id = '';

    public string $nominal = '';

    public string $tanggal_transfer = '';

    public mixed $bukti = null;

    public string $catatan = '';

    public function mount(): void
    {
        $this->tanggal_transfer = now()->toDateString();

        $daftarKanal = $this->daftarKanal;
        if ($daftarKanal->isEmpty()) {
            return;
        }

        $kanalQuery = request()->query('kanal');
        if (is_scalar($kanalQuery) && ctype_digit((string) $kanalQuery)) {
            $cocok = $daftarKanal->firstWhere('id', (int) $kanalQuery);
            if ($cocok !== null) {
                $this->kanal_donasi_id = (string) $cocok->id;
            }
        }
    }

    /**
     * @return Collection<int, KanalDonasi>
     */
    #[Computed]
    public function daftarKanal(): Collection
    {
        return KanalDonasi::aktif()
            ->whereHas('rekening', fn (Builder $query): Builder => $query->where('aktif', true))
            ->with(['dana', 'rekening'])
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();
    }

    public function simpan(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403);
        }

        $this->resetValidation();

        $nominalTerbaca = null;
        $nominalKosong = preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', $this->nominal) === '';

        if (! $nominalKosong) {
            $nominalTerbaca = Rupiah::parse($this->nominal);

            if ($nominalTerbaca === null) {
                $this->addError('nominal', 'Nominal tidak terbaca. Tulis angka bulat, mis. 50000 atau 50.000.');

                return;
            }
        }

        $validated = Validator::make([
            'kanal_donasi_id' => $this->kanal_donasi_id,
            'nominal' => $nominalTerbaca,
            'tanggal_transfer' => $this->tanggal_transfer,
            'bukti' => $this->bukti,
            'catatan' => $this->catatan,
        ], [
            'kanal_donasi_id' => ['required', 'integer', 'exists:kanal_donasi,id'],
            'nominal' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'tanggal_transfer' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now()->toDateString()],
            'bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'kanal_donasi_id.required' => 'Kanal Donasi wajib dipilih.',
            'kanal_donasi_id.integer' => 'Kanal Donasi tidak valid.',
            'kanal_donasi_id.exists' => 'Kanal Donasi tidak valid.',
            'nominal.required' => 'Nominal wajib diisi.',
            'nominal.integer' => 'Nominal harus berupa angka bulat.',
            'nominal.min' => 'Nominal harus lebih dari 0.',
            'nominal.max' => 'Nominal terlalu besar.',
            'tanggal_transfer.required' => 'Tanggal transfer wajib diisi.',
            'tanggal_transfer.date_format' => 'Tanggal tidak valid.',
            'tanggal_transfer.before_or_equal' => 'Tanggal tidak boleh setelah hari ini.',
            'bukti.required' => 'Bukti transfer wajib diunggah.',
            'bukti.file' => 'Berkas bukti tidak valid.',
            'bukti.mimes' => 'Bukti transfer harus berformat JPG, PNG, WebP, atau PDF.',
            'bukti.max' => 'Ukuran bukti transfer paling besar 5 MB.',
            'catatan.max' => 'Catatan paling banyak 500 karakter.',
        ])->validate();

        $path = $this->bukti->store('bukti-donasi', 'local');

        if (! is_string($path) || $path === '') {
            $this->addError('bukti', 'Berkas bukti gagal disimpan.');

            return;
        }

        try {
            app(Donasi::class)->kirim([
                'kanal_donasi_id' => (int) $validated['kanal_donasi_id'],
                'nominal' => (int) $validated['nominal'],
                'tanggal_transfer' => $this->tanggal_transfer,
                'bukti' => $path,
                'catatan' => $this->catatan,
            ], $user);
        } catch (DomainException $e) {
            Storage::disk('local')->delete($path);
            $this->addError($this->kolomUntukGalat($e->getMessage()), $e->getMessage());

            return;
        }

        session()->flash('status', 'Konfirmasi terkirim. Bendahara akan memeriksanya.');
        $url = Riwayat::getUrl();
        $this->redirect($url, navigate: FilamentView::hasSpaMode($url));
    }

    private function kolomUntukGalat(string $pesan): string
    {
        return match (true) {
            str_contains($pesan, 'Kanal') => 'kanal_donasi_id',
            str_starts_with($pesan, 'Nominal') => 'nominal',
            str_starts_with($pesan, 'Tanggal') => 'tanggal_transfer',
            str_starts_with($pesan, 'Catatan') => 'catatan',
            str_contains($pesan, 'bukti') => 'bukti',
            default => 'form',
        };
    }
}

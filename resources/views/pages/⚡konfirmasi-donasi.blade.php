<?php

use App\Models\KanalDonasi;
use App\Support\Donasi;
use App\Support\Rupiah;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Konfirmasi Donasi')] class extends Component
{
    use WithFileUploads;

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
            ->with('dana')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();
    }

    public function simpan(): void
    {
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
            ], Auth::user());
        } catch (DomainException $e) {
            Storage::disk('local')->delete($path);
            $this->addError($this->kolomUntukGalat($e->getMessage()), $e->getMessage());

            return;
        }

        session()->flash('status', 'Konfirmasi terkirim. Bendahara akan memeriksanya.');
        $this->redirect(route('akun'));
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
};
?>

@php
    $kelasInput = 'mt-1.5 block min-h-11 w-full rounded-lg border border-neutral-300 bg-white px-3.5 py-2.5 text-base text-neutral-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900';
@endphp

<div class="mx-auto max-w-2xl space-y-8">
    <header class="space-y-2">
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
            Konfirmasi Donasi
        </h1>
        <p class="text-neutral-600">
            Kirim bukti transfer atau QRIS agar Bendahara mudah mencocokkannya.
        </p>
    </header>

    @if ($this->daftarKanal->isEmpty())
        <p class="border-y border-neutral-200 py-5 text-neutral-600">
            Kanal donasi belum tersedia.
        </p>
    @else
        <form wire:submit="simpan" novalidate class="space-y-5 border-y border-neutral-200 py-6">
            <div role="alert" aria-atomic="true">
                @if ($errors->any())
                    @if ($errors->count() === 1)
                        <p class="border-y border-[color:light-dark(#b91c1c,#fca5a5)] bg-white px-4 py-3 text-[color:light-dark(#b91c1c,#fca5a5)]">
                            {{ $errors->first() }}
                        </p>
                    @else
                        <ul class="list-disc space-y-1 border-y border-[color:light-dark(#b91c1c,#fca5a5)] bg-white py-3 pr-4 pl-9 text-[color:light-dark(#b91c1c,#fca5a5)]">
                            @foreach ($errors->all() as $galat)
                                <li>{{ $galat }}</li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            </div>

            <div>
                <label for="kanal_donasi_id" class="block font-semibold text-neutral-900">
                    Kanal Donasi
                </label>
                <select
                    id="kanal_donasi_id"
                    name="kanal_donasi_id"
                    required
                    wire:model="kanal_donasi_id"
                    @error('kanal_donasi_id') aria-invalid="true" aria-describedby="kanal_donasi_id-error" @enderror
                    class="{{ $kelasInput }}"
                >
                    <option value="">Pilih kanal yang Anda pakai</option>
                    @foreach ($this->daftarKanal as $kanal)
                        <option value="{{ $kanal->id }}" @selected((string) $kanal->id === $kanal_donasi_id)>
                            {{ $kanal->nama }} (Dana {{ $kanal->dana->nama }})
                        </option>
                    @endforeach
                </select>
                @error('kanal_donasi_id')
                    <p id="kanal_donasi_id-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="nominal" class="block font-semibold text-neutral-900">
                    Nominal (Rp)
                </label>
                <div class="mt-1.5 flex min-h-11 items-center rounded-lg border border-neutral-300 bg-white focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-neutral-900">
                    <span class="pl-3.5 font-semibold text-neutral-600 select-none" aria-hidden="true">Rp</span>
                    <input
                        id="nominal"
                        name="nominal"
                        type="text"
                        inputmode="numeric"
                        autocomplete="off"
                        required
                        wire:model="nominal"
                        aria-describedby="{{ $errors->has('nominal') ? 'nominal-bantuan nominal-error' : 'nominal-bantuan' }}"
                        @error('nominal') aria-invalid="true" @enderror
                        class="min-h-11 w-full bg-transparent px-2.5 py-2.5 text-base tabular-nums text-neutral-900 focus:outline-none"
                    >
                </div>
                <p id="nominal-bantuan" class="mt-1.5 text-sm text-neutral-600">
                    Contoh: 50000 atau 50.000
                </p>
                @error('nominal')
                    <p id="nominal-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="tanggal_transfer" class="block font-semibold text-neutral-900">
                    Tanggal transfer
                </label>
                <input
                    id="tanggal_transfer"
                    name="tanggal_transfer"
                    type="date"
                    max="{{ now()->toDateString() }}"
                    required
                    wire:model="tanggal_transfer"
                    @error('tanggal_transfer') aria-invalid="true" aria-describedby="tanggal_transfer-error" @enderror
                    class="{{ $kelasInput }} tabular-nums"
                >
                @error('tanggal_transfer')
                    <p id="tanggal_transfer-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="bukti" class="block font-semibold text-neutral-900">
                    Bukti transfer
                </label>
                <input
                    id="bukti"
                    name="bukti"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf"
                    required
                    wire:model="bukti"
                    aria-describedby="{{ $errors->has('bukti') ? 'bukti-help bukti-error' : 'bukti-help' }}"
                    @error('bukti') aria-invalid="true" @enderror
                    class="mt-1.5 block min-h-11 w-full cursor-pointer rounded-lg border border-neutral-300 bg-white px-3.5 py-2 text-base text-neutral-900 file:mr-3 file:rounded-md file:border-0 file:bg-neutral-100 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-neutral-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                >
                <p id="bukti-help" class="mt-1.5 text-sm text-neutral-600">
                    Foto atau tangkapan layar bukti transfer. JPG, PNG, WebP, atau PDF, paling besar 5 MB.
                </p>
                <p role="status" class="mt-1.5 text-sm text-neutral-600">
                    <span wire:loading wire:target="bukti">Mengunggah berkas…</span>
                </p>
                @error('bukti')
                    <p id="bukti-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="catatan" class="block font-semibold text-neutral-900">
                    Catatan <span class="font-normal text-neutral-600">(opsional)</span>
                </label>
                <textarea
                    id="catatan"
                    name="catatan"
                    rows="3"
                    maxlength="500"
                    wire:model="catatan"
                    aria-describedby="{{ $errors->has('catatan') ? 'catatan-help catatan-error' : 'catatan-help' }}"
                    @error('catatan') aria-invalid="true" @enderror
                    class="{{ $kelasInput }}"
                ></textarea>
                <p id="catatan-help" class="mt-1.5 text-sm text-neutral-600">
                    Mis. atas nama siapa donasi ini. Hanya dibaca Bendahara.
                </p>
                @error('catatan')
                    <p id="catatan-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div class="pt-2">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="simpan,bukti"
                    class="flex min-h-12 w-full cursor-pointer items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:opacity-60 disabled:cursor-wait sm:w-fit"
                >
                    <span wire:loading.remove wire:target="simpan">Kirim Konfirmasi</span>
                    <span wire:loading wire:target="simpan">Mengirim…</span>
                </button>
            </div>
        </form>
    @endif
</div>

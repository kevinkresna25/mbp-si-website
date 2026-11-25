<?php

use App\Support\Kontak;
use App\Support\ProfilMasjid;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Kontak')] class extends Component
{
    public string $nama = '';

    public string $kontak = '';

    public string $pesan = '';

    public string $situs = '';

    public string $pesanStatus = '';

    /**
     * @return array{
     *     alamat: ?string,
     *     tahun_berdiri: ?int,
     *     luas_tanah_m2: ?int,
     *     luas_bangunan_m2: ?int,
     *     status_tanah: ?string,
     *     sejarah: ?string,
     *     visi: ?string,
     *     misi: ?string,
     *     tautan_peta: ?string,
     *     no_wa: ?string,
     *     email: ?string,
     * }
     */
    #[Computed]
    public function profil(): array
    {
        return ProfilMasjid::ambil();
    }

    #[Computed]
    public function nomorWaMe(): ?string
    {
        return ProfilMasjid::nomorWaMe();
    }

    public function kirim(): void
    {
        $this->resetValidation();
        $this->pesanStatus = '';

        // Jebakan bot: bila terisi, tampil seolah berhasil tanpa menyimpan atau mengurangi batas kirim.
        if ($this->situs !== '') {
            $this->reset(['nama', 'kontak', 'pesan', 'situs']);
            $this->pesanStatus = 'Pesan terkirim. Pengurus akan menghubungi Anda.';
            $this->fokusElemen('status-kontak');

            return;
        }

        $namaBersih = trim($this->nama);
        $kontakBersih = trim($this->kontak);
        $pesanBersih = trim(str_replace(["\r\n", "\r"], "\n", $this->pesan));

        $validator = Validator::make([
            'nama' => $namaBersih,
            'kontak' => $kontakBersih,
            'pesan' => $pesanBersih,
        ], [
            'nama' => ['required', 'string', 'max:100'],
            'kontak' => ['required', 'string', 'max:100'],
            'pesan' => ['required', 'string', 'max:2000'],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'nama.max' => 'Nama paling banyak 100 karakter.',
            'kontak.required' => 'WhatsApp atau email wajib diisi.',
            'kontak.max' => 'WhatsApp atau email paling banyak 100 karakter.',
            'pesan.required' => 'Pesan wajib diisi.',
            'pesan.max' => 'Pesan paling banyak 2000 karakter.',
        ]);

        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());
            $kolomPertama = $validator->errors()->keys()[0] ?? null;
            if (is_string($kolomPertama) && in_array($kolomPertama, ['nama', 'kontak', 'pesan'], true)) {
                $this->fokusElemen($kolomPertama);
            }

            return;
        }

        try {
            Kontak::kirim([
                'nama' => $namaBersih,
                'kontak' => $kontakBersih,
                'pesan' => $pesanBersih,
            ], (string) request()->ip());
        } catch (DomainException $e) {
            $kolom = $this->kolomUntukGalat($e->getMessage());
            $this->addError($kolom, $e->getMessage());
            $this->fokusElemen($kolom === 'form' ? 'galat-kontak' : $kolom);

            return;
        }

        $this->reset(['nama', 'kontak', 'pesan', 'situs']);
        $this->pesanStatus = 'Pesan terkirim. Pengurus akan menghubungi Anda.';
        $this->fokusElemen('status-kontak');
    }

    private function kolomUntukGalat(string $pesan): string
    {
        return match (true) {
            str_starts_with($pesan, 'Nama') => 'nama',
            str_starts_with($pesan, 'WhatsApp atau email') => 'kontak',
            str_starts_with($pesan, 'Pesan') => 'pesan',
            default => 'form',
        };
    }

    private function fokusElemen(string $id): void
    {
        $this->js("document.getElementById('{$id}')?.focus()");
    }
};
?>

@php
    $lengkung = '<svg aria-hidden="true" viewBox="0 0 16 12" class="mr-2 inline size-[0.8em] align-[-0.05em]" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12V8a6 6 0 0 1 12 0v4"/></svg>';
    $kelasInput = 'mt-1.5 block min-h-11 w-full rounded-lg border border-neutral-300 bg-white px-3.5 py-2.5 text-base text-neutral-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900';
    $tautanGaris = 'inline-flex min-h-11 items-center gap-1.5 font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 [overflow-wrap:anywhere]';
    $profil = $this->profil;
    $petaSah = filled($profil['tautan_peta']) && ProfilMasjid::tautanPetaSah($profil['tautan_peta']);
    $adaWa = filled($profil['no_wa']) && $this->nomorWaMe !== null;
    $adaAlamat = filled($profil['alamat']);
    $adaEmail = filled($profil['email']);
    $adaInfo = $adaWa || $adaAlamat || $adaEmail || $petaSah;
@endphp

<div class="mx-auto max-w-3xl space-y-10">
    <header class="space-y-2">
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
            Kontak
        </h1>
        <p class="text-neutral-600">
            Kirim pesan atau pertanyaan kepada pengurus {{ config('masjid.nama') }}.
        </p>
    </header>

    <div
        id="status-kontak"
        tabindex="-1"
        role="status"
        aria-live="polite"
        aria-atomic="true"
        class="focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
    >
        @if ($pesanStatus !== '')
            <p class="border-y border-neutral-200 bg-white px-4 py-3 text-neutral-900">
                {{ $pesanStatus }}
            </p>
        @endif
    </div>

    <section aria-labelledby="kirim-pesan-heading" class="space-y-5">
        <h2 id="kirim-pesan-heading" class="text-xl font-bold text-neutral-900">
            {!! $lengkung !!}Kirim Pesan
        </h2>

        <form wire:submit="kirim" novalidate class="space-y-5 border-y border-neutral-200 py-6">
            <div
                id="galat-kontak"
                tabindex="-1"
                role="alert"
                aria-atomic="true"
                class="focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
            >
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
                <label for="nama" class="block font-semibold text-neutral-900">
                    Nama
                </label>
                <input
                    id="nama"
                    name="nama"
                    type="text"
                    maxlength="100"
                    autocomplete="name"
                    required
                    wire:model="nama"
                    @error('nama') aria-invalid="true" aria-describedby="nama-error" @enderror
                    class="{{ $kelasInput }}"
                >
                @error('nama')
                    <p id="nama-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="kontak" class="block font-semibold text-neutral-900">
                    WhatsApp atau email
                </label>
                <input
                    id="kontak"
                    name="kontak"
                    type="text"
                    maxlength="100"
                    required
                    wire:model="kontak"
                    aria-describedby="{{ $errors->has('kontak') ? 'kontak-help kontak-error' : 'kontak-help' }}"
                    @error('kontak') aria-invalid="true" @enderror
                    class="{{ $kelasInput }}"
                >
                <p id="kontak-help" class="mt-1.5 text-sm text-neutral-600">
                    Dipakai pengurus untuk membalas pesan Anda.
                </p>
                @error('kontak')
                    <p id="kontak-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="pesan" class="block font-semibold text-neutral-900">
                    Pesan
                </label>
                <textarea
                    id="pesan"
                    name="pesan"
                    rows="5"
                    maxlength="2000"
                    required
                    wire:model="pesan"
                    aria-describedby="{{ $errors->has('pesan') ? 'pesan-help pesan-error' : 'pesan-help' }}"
                    @error('pesan') aria-invalid="true" @enderror
                    class="{{ $kelasInput }}"
                ></textarea>
                <p id="pesan-help" class="mt-1.5 text-sm text-neutral-600">
                    Maksimal 2.000 karakter.
                </p>
                @error('pesan')
                    <p id="pesan-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div hidden aria-hidden="true" class="hidden">
                <label for="situs">Situs</label>
                <input
                    id="situs"
                    name="situs"
                    type="text"
                    tabindex="-1"
                    autocomplete="off"
                    wire:model="situs"
                >
            </div>

            <div class="pt-2">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="kirim"
                    class="flex min-h-12 w-full cursor-pointer items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:cursor-wait disabled:opacity-60 sm:w-fit"
                >
                    <span wire:loading.remove wire:target="kirim">Kirim Pesan</span>
                    <span wire:loading wire:target="kirim">Mengirim…</span>
                </button>
            </div>
        </form>

        <p class="text-sm text-neutral-600">
            Pesan dihapus otomatis sesudah 1 tahun.
        </p>
    </section>

    @if ($adaInfo)
        <section aria-labelledby="kontak-resmi-heading" class="space-y-5">
            <h2 id="kontak-resmi-heading" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Kontak dan Lokasi
            </h2>

            @if ($adaWa)
                <div>
                    <a
                        href="https://wa.me/{{ $this->nomorWaMe }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex min-h-12 w-full items-center justify-center gap-2 rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 sm:w-fit"
                    >
                        <span>WhatsApp Masjid</span>
                        <span class="sr-only"> (buka di tab baru)</span>
                        <svg aria-hidden="true" viewBox="0 0 20 20" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 3h6v6M10 10 17 3M17 13v4a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h4"/></svg>
                    </a>
                </div>
            @endif

            @if ($adaAlamat || $adaEmail || $petaSah)
                <dl class="divide-y divide-neutral-200 border-y border-neutral-200">
                    @if ($adaAlamat)
                        <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                            <dt class="text-sm font-medium text-neutral-600">Alamat</dt>
                            <dd class="mt-1 text-neutral-900 sm:col-span-2 sm:mt-0 [overflow-wrap:anywhere]">{{ $profil['alamat'] }}</dd>
                        </div>
                    @endif

                    @if ($adaEmail)
                        <div class="py-4 sm:grid sm:grid-cols-3 sm:items-center sm:gap-4">
                            <dt class="text-sm font-medium text-neutral-600">Email</dt>
                            <dd class="mt-1 sm:col-span-2 sm:mt-0">
                                <a href="mailto:{{ $profil['email'] }}" class="{{ $tautanGaris }}">
                                    {{ $profil['email'] }}
                                </a>
                            </dd>
                        </div>
                    @endif

                    @if ($petaSah)
                        <div class="py-4 sm:grid sm:grid-cols-3 sm:items-center sm:gap-4">
                            <dt class="text-sm font-medium text-neutral-600">Peta</dt>
                            <dd class="mt-1 sm:col-span-2 sm:mt-0">
                                <a
                                    href="{{ $profil['tautan_peta'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="{{ $tautanGaris }}"
                                >
                                    <span>Buka di Google Maps</span>
                                    <span class="sr-only"> (buka di tab baru)</span>
                                    <svg aria-hidden="true" viewBox="0 0 20 20" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 3h6v6M10 10 17 3M17 13v4a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h4"/></svg>
                                </a>
                            </dd>
                        </div>
                    @endif
                </dl>
            @endif
        </section>
    @endif
</div>

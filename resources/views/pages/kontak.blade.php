<?php

use App\Exceptions\KontenException;
use App\Filament\Pages\Dasbor\Akun;
use App\Models\Jamaah;
use App\Models\User;
use App\Support\Kontak;
use App\Support\ProfilMasjid;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Kontak')] class extends Component
{
    public string $nama = '';

    public string $kontak = '';

    public string $pesan = '';

    public string $situs = '';

    public bool $terkirim = false;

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

    #[Computed]
    public function pengirimLengkap(): ?Jamaah
    {
        $pengguna = Auth::user();
        if (! $pengguna instanceof User || $pengguna->getKey() === null) {
            return null;
        }

        $jamaah = $pengguna->jamaah()->first();

        return $jamaah !== null && $jamaah->dataDiriLengkap() ? $jamaah : null;
    }

    public function kirim(): void
    {
        $this->resetValidation();
        $this->terkirim = false;

        // Jebakan bot: bila terisi, tampil seolah berhasil tanpa menyimpan atau mengurangi batas kirim.
        if ($this->situs !== '') {
            $this->reset(['nama', 'kontak', 'pesan', 'situs']);
            $this->terkirim = true;
            $this->fokusElemen('status-kontak');

            return;
        }

        $pengguna = Auth::user();
        $pengirim = $pengguna instanceof User ? $pengguna : null;

        try {
            Kontak::kirim([
                'nama' => $this->nama,
                'kontak' => $this->kontak,
                'pesan' => $this->pesan,
            ], (string) request()->ip(), $pengirim);
        } catch (DomainException $e) {
            if ($e instanceof KontenException && $e->galat !== null) {
                $this->setErrorBag($e->galat);
                $kolomPertama = $e->galat->keys()[0] ?? null;
                if (is_string($kolomPertama) && in_array($kolomPertama, ['nama', 'kontak', 'pesan'], true)) {
                    $this->fokusElemen($kolomPertama);
                }

                return;
            }

            $this->addError('form', $e->getMessage());
            $this->fokusElemen('galat-kontak');

            return;
        }

        $this->reset(['nama', 'kontak', 'pesan', 'situs']);
        $this->terkirim = true;
        $this->fokusElemen('status-kontak');
    }

    public function tulisLagi(): void
    {
        $this->reset(['nama', 'kontak', 'pesan', 'situs']);
        $this->terkirim = false;
        $this->resetValidation();
        $this->fokusElemen($this->pengirimLengkap !== null ? 'pesan' : 'nama');
    }

    private function fokusElemen(string $id): void
    {
        $this->js("document.getElementById('{$id}')?.focus()");
    }
};
?>

@php
    $lengkung = '<svg aria-hidden="true" viewBox="0 0 16 12" class="mr-2 inline size-[0.8em] align-[-0.05em]" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12V8a6 6 0 0 1 12 0v4"/></svg>';
    $borderGalat = 'border-[color:light-dark(#b91c1c,#fca5a5)]';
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

    <section aria-labelledby="kirim-pesan-heading" class="space-y-5">
        <h2 id="kirim-pesan-heading" class="text-xl font-bold text-neutral-900">
            {!! $lengkung !!}Kirim Pesan
        </h2>

        @if ($terkirim)
            <div
                id="status-kontak"
                tabindex="-1"
                role="status"
                class="space-y-3 border-y border-neutral-200 bg-white px-4 py-4 text-neutral-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
            >
                <h3 class="text-lg font-bold text-neutral-900">Pesan terkirim</h3>
                <p class="text-neutral-600">Pengurus akan membalas ke WhatsApp atau email yang Anda tulis.</p>
                <button
                    type="button"
                    wire:click="tulisLagi"
                    class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-full border border-neutral-300 px-5 text-base font-bold text-neutral-900"
                >
                    Tulis pesan lain
                </button>
            </div>
        @else
            <form wire:submit="kirim" novalidate class="space-y-5 border-y border-neutral-200 py-6">
            <div
                id="galat-kontak"
                tabindex="-1"
                role="alert"
                aria-atomic="true"
                class="focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
            >
                @if ($errors->count() >= 2)
                    <ul class="list-disc space-y-1 border-y border-[color:light-dark(#b91c1c,#fca5a5)] bg-white py-3 pr-4 pl-9 text-[color:light-dark(#b91c1c,#fca5a5)]">
                        @foreach ($errors->all() as $galat)
                            <li>{{ $galat }}</li>
                        @endforeach
                    </ul>
                @elseif ($errors->has('form'))
                    <p class="border-y border-[color:light-dark(#b91c1c,#fca5a5)] bg-white px-4 py-3 text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $errors->first('form') }}
                    </p>
                @endif
            </div>

            @if ($this->pengirimLengkap !== null)
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 rounded-lg border border-neutral-200 bg-white px-4 py-3 text-neutral-900">
                    <p class="[overflow-wrap:anywhere]">Dikirim atas nama {{ $this->pengirimLengkap->nama }} · {{ $this->pengirimLengkap->no_wa }}</p>
                    <a
                        href="{{ Akun::getUrl() }}"
                        class="{{ $tautanGaris }}"
                    >Ubah di Akun</a>
                </div>
            @else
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
                        class="kolom-isian{{ $errors->has('nama') ? ' '.$borderGalat : '' }}"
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
                        class="kolom-isian{{ $errors->has('kontak') ? ' '.$borderGalat : '' }}"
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
            @endif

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
                    class="kolom-isian{{ $errors->has('pesan') ? ' '.$borderGalat : '' }}"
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

            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 pt-2">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="kirim"
                    class="flex min-h-12 w-full cursor-pointer items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:cursor-wait disabled:opacity-60 sm:w-fit"
                >
                    <span wire:loading.remove wire:target="kirim">Kirim Pesan</span>
                    <span wire:loading wire:target="kirim">Mengirim…</span>
                </button>

                @if (Route::has('privasi'))
                    <a
                        href="{{ route('privasi') }}"
                        wire:navigate
                        class="{{ $tautanGaris }}"
                    >
                        Kebijakan Privasi
                    </a>
                @endif
            </div>
            </form>
        @endif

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

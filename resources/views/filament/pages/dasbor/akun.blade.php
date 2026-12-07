@use('App\Enums\JenisKelamin')
@use('App\Filament\Pages\Dasbor\Relawan')

@php
    $lengkung = '<svg aria-hidden="true" viewBox="0 0 16 12" class="mr-2 inline size-[0.8em] align-[-0.05em]" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12V8a6 6 0 0 1 12 0v4"/></svg>';
    $statusTampil = $pesanStatus !== '' ? $pesanStatus : (string) session('status', '');
@endphp

<x-filament-panels::page class="dsb-kustom">
    <div class="mx-auto max-w-2xl space-y-10">
        @if (! $this->dataDiriLengkap)
            <p class="text-neutral-600">
                @if ($this->jamaah !== null)
                    Lengkapi data yang masih kosong, lalu periksa data yang sudah terisi.
                @else
                    Isi sekali saja. Data ini dipakai pengurus untuk mengenal dan menghubungi jamaah.
                @endif
            </p>
        @endif

        <div id="status-akun" tabindex="-1" role="status" aria-live="polite" aria-atomic="true" class="focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900">
            @if ($statusTampil !== '')
                <p class="border-y border-neutral-200 bg-white px-4 py-3 text-neutral-900">
                    {{ $statusTampil }}
                </p>
            @endif
        </div>

        <section aria-labelledby="data-diri-heading" class="space-y-5">
            <h2 id="data-diri-heading" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Data Diri
            </h2>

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
                    <label for="nama" class="block font-semibold text-neutral-900">
                        Nama Lengkap
                    </label>
                    <input
                        id="nama"
                        name="nama"
                        type="text"
                        autocomplete="name"
                        required
                        wire:model="nama"
                        aria-describedby="{{ $errors->has('nama') ? 'nama-petunjuk nama-error' : 'nama-petunjuk' }}"
                        @error('nama') aria-invalid="true" @enderror
                        class="kolom-isian"
                    >
                    <p id="nama-petunjuk" class="mt-1.5 text-sm text-neutral-600">
                        Sesuai kartu identitas.
                    </p>
                    @error('nama')
                        <p id="nama-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="no_wa" class="block font-semibold text-neutral-900">
                        Nomor WhatsApp
                    </label>
                    <input
                        id="no_wa"
                        name="no_wa"
                        type="tel"
                        inputmode="tel"
                        autocomplete="tel"
                        required
                        wire:model="no_wa"
                        aria-describedby="{{ $errors->has('no_wa') ? 'no_wa-help no_wa-error' : 'no_wa-help' }}"
                        @error('no_wa') aria-invalid="true" @enderror
                        class="kolom-isian"
                    >
                    <p id="no_wa-help" class="mt-1.5 text-sm text-neutral-600">
                        Dipakai pengurus untuk menghubungi Anda. Contoh: 0812xxxxxxxx
                    </p>
                    @error('no_wa')
                        <p id="no_wa-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <fieldset @error('jenis_kelamin') aria-describedby="jenis_kelamin-error" @enderror>
                    <legend class="font-semibold text-neutral-900">Jenis kelamin</legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        @foreach (JenisKelamin::cases() as $pilihan)
                            <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border border-neutral-300 bg-white px-3.5 py-2.5 text-neutral-900 has-[:checked]:border-neutral-900 has-[:checked]:font-semibold">
                                <input
                                    type="radio"
                                    name="jenis_kelamin"
                                    value="{{ $pilihan->value }}"
                                    required
                                    wire:model="jenis_kelamin"
                                    class="size-4"
                                >
                                <span>{{ $pilihan->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('jenis_kelamin')
                        <p id="jenis_kelamin-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                            {{ $message }}
                        </p>
                    @enderror
                </fieldset>

                <div>
                    <label for="alamat" class="block font-semibold text-neutral-900">
                        Alamat
                    </label>
                    <input
                        id="alamat"
                        name="alamat"
                        type="text"
                        autocomplete="street-address"
                        required
                        wire:model="alamat"
                        aria-describedby="{{ $errors->has('alamat') ? 'alamat-help alamat-error' : 'alamat-help' }}"
                        @error('alamat') aria-invalid="true" @enderror
                        class="kolom-isian"
                    >
                    <p id="alamat-help" class="mt-1.5 text-sm text-neutral-600">
                        Contoh: Bukit Palma Blok C5 No. 55
                    </p>
                    @error('alamat')
                        <p id="alamat-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="simpan"
                        class="flex min-h-12 w-full cursor-pointer items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:opacity-60 disabled:cursor-wait sm:w-fit"
                    >
                        <span wire:loading.remove wire:target="simpan">Simpan</span>
                        <span wire:loading wire:target="simpan">Menyimpan…</span>
                    </button>
                </div>
            </form>
        </section>

        <section aria-labelledby="tampilan-heading" class="dsb-akun-tampilan">
            <h2 id="tampilan-heading" class="dsb-akun-tampilan-judul">
                Tampilan
            </h2>

            <x-dasbor.pengalih-tema class="dsb-tema-akun" />
        </section>

        <div class="flex flex-wrap items-center gap-6 border-t border-neutral-200 pt-6">
            @if (Relawan::canAccess())
                <a
                    href="{{ Relawan::getUrl() }}"
                    class="inline-flex min-h-11 items-center font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                >
                    Relawan
                </a>
            @endif

            <a
                href="{{ route('beranda') }}"
                class="inline-flex min-h-11 items-center font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
            >
                Kunjungi Situs
            </a>

            <form method="POST" action="{{ route('filament.panel.auth.logout') }}">
                @csrf
                <button
                    type="submit"
                    class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-neutral-300 bg-white px-4 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                >
                    Keluar
                </button>
            </form>
        </div>
    </div>
</x-filament-panels::page>

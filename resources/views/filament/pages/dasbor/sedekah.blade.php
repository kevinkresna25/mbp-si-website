@use('App\Enums\StatusSedekahQris')
@use('App\Filament\Pages\Dasbor\Sedekah')
@use('App\Filament\Pages\Dasbor\TransferManual')
@use('App\Support\Rupiah')

@php
    $lengkung = '<svg aria-hidden="true" viewBox="0 0 16 12" class="mr-2 inline size-[0.8em] align-[-0.05em]" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12V8a6 6 0 0 1 12 0v4"/></svg>';
@endphp

<x-filament-panels::page>
    @if ($this->sedekah === null)
        <div class="mx-auto max-w-3xl space-y-10">
            <section aria-labelledby="sedekah-qris-heading" class="space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="sedekah-qris-heading" class="text-xl font-bold text-neutral-900">
                        {!! $lengkung !!}Sedekah lewat QRIS
                    </h2>

                    <a
                        href="{{ route('papan-sedekah') }}"
                        class="inline-flex min-h-11 items-center font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                    >
                        Lihat Papan Sedekah
                    </a>
                </div>

                @if (! $this->qrisSiap)
                    <p class="border-y border-neutral-200 py-5 text-neutral-600">
                        QRIS belum disiapkan pengurus.
                    </p>
                @else
                    <form wire:submit="buatQris" novalidate class="space-y-5 border-y border-neutral-200 py-6">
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
                            <label for="dana_id" class="block font-semibold text-neutral-900">
                                Tujuan
                            </label>
                            <select
                                id="dana_id"
                                name="dana_id"
                                required
                                wire:model="dana_id"
                                @error('dana_id') aria-invalid="true" aria-describedby="dana_id-error" @enderror
                                class="kolom-isian"
                            >
                                <option value="">Pilih tujuan sedekah</option>
                                @foreach ($this->daftarDanaQris as $dana)
                                    <option value="{{ $dana->id }}" @selected((string) $dana->id === $dana_id)>
                                        {{ $dana->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('dana_id')
                                <p id="dana_id-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="nominal" class="block font-semibold text-neutral-900">
                                Nominal
                            </label>
                            <div class="kolom-isian flex items-center px-0 py-0 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-neutral-900">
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
                                Rp1.000 sampai Rp10.000.000. Untuk nominal lebih besar, gunakan <a href="{{ TransferManual::getUrl() }}" class="rounded-sm font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-4 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900">Transfer Manual</a>.
                            </p>
                            @error('nominal')
                                <p id="nominal-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <div class="flex min-h-11 items-center justify-between gap-3 rounded-lg border border-neutral-300 bg-white px-3.5 py-2.5 text-neutral-900">
                                <label for="sembunyikan_nama" class="cursor-pointer font-medium text-neutral-900">
                                    Tampilkan sebagai Hamba Allah
                                </label>
                                <button
                                    id="sembunyikan_nama"
                                    type="button"
                                    role="switch"
                                    aria-checked="{{ $sembunyikan_nama ? 'true' : 'false' }}"
                                    wire:click="$toggle('sembunyikan_nama')"
                                    @class([
                                        'relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900',
                                        'bg-neutral-900' => $sembunyikan_nama,
                                        'bg-neutral-300' => ! $sembunyikan_nama,
                                    ])
                                >
                                    <span
                                        aria-hidden="true"
                                        @class([
                                            'pointer-events-none inline-block size-5 rounded-full bg-white shadow transition-transform',
                                            'translate-x-5' => $sembunyikan_nama,
                                            'translate-x-0' => ! $sembunyikan_nama,
                                        ])
                                    ></span>
                                </button>
                            </div>
                        </div>

                        <div class="pt-2">
                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                wire:target="buatQris"
                                class="flex min-h-12 w-full cursor-pointer items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:cursor-wait disabled:opacity-60 sm:w-fit"
                            >
                                <span wire:loading.remove wire:target="buatQris">Buat QRIS</span>
                                <span wire:loading wire:target="buatQris">Membuat QRIS…</span>
                            </button>
                        </div>
                    </form>
                @endif
            </section>
        </div>
    @else
        @php
            $kedaluwarsa = $this->sedekah->kedaluwarsa();
            $lunas = $this->sedekah->status === StatusSedekahQris::Lunas;
            $dibatalkan = $this->sedekah->status === StatusSedekahQris::Dibatalkan;
            $menungguAktif = $this->sedekah->status === StatusSedekahQris::Menunggu && ! $kedaluwarsa;
        @endphp

        <div class="mx-auto max-w-xl space-y-8">
            <div role="alert" aria-atomic="true">
                @if ($pesanGalat !== '')
                    <p class="border-y border-[color:light-dark(#b91c1c,#fca5a5)] bg-white px-4 py-3 text-[color:light-dark(#b91c1c,#fca5a5)]">
                        {{ $pesanGalat }}
                    </p>
                @endif
            </div>

            @if ($menungguAktif)
                <div wire:key="sedekah-menunggu-{{ $this->sedekah->id }}" wire:poll.5s class="space-y-6 border-y border-neutral-200 py-6">
                    <div class="space-y-1 text-center">
                        <p class="text-[clamp(1.75rem,8vw,2.5rem)] font-bold tracking-tight tabular-nums text-neutral-900">
                            {{ Rupiah::format($this->sedekah->nominal) }}
                        </p>
                        <p class="font-semibold text-neutral-900" role="status" aria-live="polite">
                            Menunggu pembayaran…
                        </p>
                    </div>

                    <div class="mx-auto w-full max-w-[18rem] rounded-lg border border-neutral-200 bg-[#ffffff] p-3 [&>svg]:block [&>svg]:h-auto [&>svg]:w-full">
                        {!! $this->qrSvg !!}
                    </div>

                    <div class="space-y-1 text-center text-neutral-700">
                        <p>
                            Pindai QR ini dengan aplikasi bank atau dompet digital.
                        </p>
                        <p class="text-sm text-neutral-600 tabular-nums">
                            Berlaku sampai {{ $this->sedekah->kedaluwarsa_at->setTimezone('Asia/Jakarta')->format('H:i') }} WIB
                        </p>
                        <p
                            data-kedaluwarsa="{{ $this->sedekah->kedaluwarsa_at->setTimezone('Asia/Jakarta')->toIso8601String() }}"
                            x-data="{
                                tenggat: Date.parse($el.dataset.kedaluwarsa),
                                sisa: @js($this->sisaWaktuAwal),
                                timer: null,
                                init() {
                                    this.perbarui();
                                    this.timer = setInterval(() => this.perbarui(), 1000);
                                },
                                destroy() {
                                    clearInterval(this.timer);
                                },
                                perbarui() {
                                    const detik = Math.max(0, Math.floor((this.tenggat - Date.now()) / 1000));
                                    const menit = Math.floor(detik / 60);
                                    const sisaDetik = detik % 60;
                                    this.sisa = String(menit).padStart(2, '0') + ':' + String(sisaDetik).padStart(2, '0');
                                    if (detik === 0) {
                                        clearInterval(this.timer);
                                        this.$wire.$refresh();
                                    }
                                },
                            }"
                            class="text-sm text-neutral-600 tabular-nums"
                        >
                            Sisa waktu <span class="font-semibold text-neutral-900" x-text="sisa">{{ $this->sisaWaktuAwal }}</span>
                        </p>
                    </div>

                    @if ($this->bisaSimulasi)
                        <div class="space-y-3 border-t border-neutral-200 pt-5 text-center">
                            <button
                                type="button"
                                wire:click="simulasikan"
                                wire:loading.attr="disabled"
                                wire:target="simulasikan,batalkan"
                                class="flex min-h-12 w-full cursor-pointer items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:cursor-wait disabled:opacity-60 sm:mx-auto sm:w-fit"
                            >
                                <span wire:loading.remove wire:target="simulasikan">Simulasikan pembayaran (demo)</span>
                                <span wire:loading wire:target="simulasikan">Memproses…</span>
                            </button>
                            <p class="text-sm text-neutral-600">
                                Hanya di situs uji: menandai QR ini sudah dibayar tanpa uang sungguhan.
                            </p>
                        </div>
                    @endif

                    <div class="flex justify-center pt-1">
                        <button
                            type="button"
                            wire:click="batalkan"
                            wire:confirm="Batalkan sedekah QRIS ini?"
                            wire:loading.attr="disabled"
                            wire:target="batalkan,simulasikan"
                            class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-lg border border-neutral-300 bg-white px-4 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:cursor-wait disabled:opacity-60"
                        >
                            Batalkan
                        </button>
                    </div>
                </div>
            @elseif ($lunas)
                <div wire:key="sedekah-lunas-{{ $this->sedekah->id }}" class="space-y-5 border-y border-neutral-200 py-6" role="status" aria-live="polite">
                    <p class="text-2xl font-bold tracking-tight tabular-nums text-neutral-900">
                        {{ Rupiah::format($this->sedekah->nominal) }}
                    </p>
                    <p class="font-semibold text-neutral-900">
                        Jazakallah khair, sedekah Anda sudah tercatat.
                    </p>
                    @if ($this->sedekah->lunas_at !== null)
                        <p class="text-sm text-neutral-600 tabular-nums">
                            Lunas pada {{ $this->sedekah->lunas_at->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H:i') }} WIB
                        </p>
                    @endif
                    <div class="flex flex-wrap items-center gap-6 pt-1">
                        <a
                            href="{{ route('papan-sedekah') }}"
                            class="flex min-h-12 w-full items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 sm:w-fit"
                        >
                            Lihat Papan Sedekah
                        </a>
                        <a
                            href="{{ route('donasi') }}"
                            class="inline-flex min-h-11 items-center font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                        >
                            Kembali ke Donasi
                        </a>
                    </div>
                </div>
            @elseif ($kedaluwarsa)
                <div wire:key="sedekah-kedaluwarsa-{{ $this->sedekah->id }}" class="space-y-5 border-y border-neutral-200 py-6" role="status" aria-live="polite">
                    <p class="text-2xl font-bold tracking-tight tabular-nums text-neutral-900">
                        {{ Rupiah::format($this->sedekah->nominal) }}
                    </p>
                    <p class="text-neutral-700">
                        QR ini sudah kedaluwarsa. Silakan buat QRIS baru.
                    </p>
                    <div>
                        <a
                            href="{{ Sedekah::getUrl() }}"
                            class="flex min-h-12 w-full items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 sm:w-fit"
                        >
                            Buat QRIS baru
                        </a>
                    </div>
                </div>
            @elseif ($dibatalkan)
                <div wire:key="sedekah-batal-{{ $this->sedekah->id }}" class="space-y-5 border-y border-neutral-200 py-6" role="status" aria-live="polite">
                    <p class="text-2xl font-bold tracking-tight tabular-nums text-neutral-900">
                        {{ Rupiah::format($this->sedekah->nominal) }}
                    </p>
                    <p class="text-neutral-700">
                        Sedekah ini dibatalkan.
                    </p>
                    <div>
                        <a
                            href="{{ Sedekah::getUrl() }}"
                            class="flex min-h-12 w-full items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 sm:w-fit"
                        >
                            Buat QRIS baru
                        </a>
                    </div>
                </div>
            @endif
        </div>
    @endif
</x-filament-panels::page>

@use('App\Filament\Pages\Dasbor\Sedekah')

@php
    $lengkung = '<svg aria-hidden="true" viewBox="0 0 16 12" class="mr-2 inline size-[0.8em] align-[-0.05em]" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12V8a6 6 0 0 1 12 0v4"/></svg>';
    $tautanInline = 'rounded-sm font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-4 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900';
@endphp

<x-filament-panels::page>
    <div class="mx-auto max-w-3xl space-y-10">
        <section aria-labelledby="kanal-heading" class="space-y-5">
            <h2 id="kanal-heading" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Kanal Donasi
            </h2>

            <p class="text-neutral-700">
                Untuk nominal sampai Rp10.000.000, <a href="{{ Sedekah::getUrl() }}" class="{{ $tautanInline }}">Sedekah</a> lewat QRIS lebih cepat karena tercatat otomatis.
            </p>

            @if ($this->daftarKanal->isEmpty())
                <p class="border-y border-neutral-200 py-5 text-neutral-600">
                    Kanal donasi belum tersedia.
                </p>
            @else
                <ul class="divide-y divide-neutral-200 border-y border-neutral-200">
                    @foreach ($this->daftarKanal as $kanal)
                        @php
                            $rekening = $kanal->rekening;
                        @endphp
                        <li wire:key="kanal-{{ $kanal->id }}" class="space-y-3 py-6">
                            <div class="space-y-1">
                                <h3 class="text-lg font-bold text-neutral-900">{{ $kanal->nama }}</h3>
                                <p class="text-base text-neutral-600">Untuk Dana {{ $kanal->dana->nama }}</p>
                            </div>

                            @if (filled($rekening?->nomor))
                                <div
                                    class="flex flex-wrap items-center justify-between gap-3"
                                    x-data="{
                                        nomor: @js($rekening->nomor),
                                        bisaSalin: false,
                                        tersalin: false,
                                        timer: null,
                                        init() {
                                            this.bisaSalin = typeof navigator !== 'undefined' && Boolean(navigator.clipboard?.writeText);
                                        },
                                        destroy() {
                                            clearTimeout(this.timer);
                                        },
                                        async salin() {
                                            if (!navigator.clipboard?.writeText) return;
                                            try {
                                                await navigator.clipboard.writeText(this.nomor);
                                                this.tersalin = true;
                                                clearTimeout(this.timer);
                                                this.timer = setTimeout(() => { this.tersalin = false; }, 3000);
                                            } catch {
                                                // Clipboard ditolak peramban: biarkan teks tombol pada keadaan awal.
                                            }
                                        },
                                    }"
                                >
                                    <div class="space-y-0.5">
                                        <p class="text-lg font-bold text-neutral-900">
                                            @if (filled($rekening->bank))
                                                <span>{{ $rekening->bank }}</span>
                                            @endif
                                            <span class="tabular-nums">{{ $rekening->nomor }}</span>
                                        </p>
                                        @if (filled($rekening->atas_nama))
                                            <p class="text-base text-neutral-600">a.n. {{ $rekening->atas_nama }}</p>
                                        @endif
                                    </div>

                                    <div class="flex items-center">
                                        <button
                                            type="button"
                                            hidden
                                            x-bind:hidden="!bisaSalin"
                                            x-on:click="salin()"
                                            aria-label="Salin nomor {{ filled($rekening->bank) ? $rekening->bank.' '.$rekening->nomor : $rekening->nomor }}"
                                            class="inline-flex min-h-11 min-w-40 cursor-pointer items-center justify-center rounded-lg border border-neutral-300 bg-white px-4 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                                        >
                                            <span x-text="tersalin ? 'Nomor tersalin' : 'Salin nomor'">Salin nomor</span>
                                        </button>
                                        <span role="status" aria-live="polite" class="sr-only" x-text="tersalin ? 'Nomor tersalin' : ''"></span>
                                    </div>
                                </div>
                            @elseif (filled($rekening?->bank) || filled($rekening?->atas_nama))
                                <div class="space-y-0.5">
                                    @if (filled($rekening->bank))
                                        <p class="font-semibold text-neutral-900">{{ $rekening->bank }}</p>
                                    @endif
                                    @if (filled($rekening->atas_nama))
                                        <p class="text-base text-neutral-600">a.n. {{ $rekening->atas_nama }}</p>
                                    @endif
                                </div>
                            @endif

                            @if (filled($kanal->qris))
                                <div class="pt-1">
                                    <img
                                        src="{{ route('donasi.qris', $kanal) }}"
                                        alt="QRIS {{ $kanal->nama }}"
                                        loading="lazy"
                                        class="w-full max-w-[18rem] rounded-lg border border-neutral-200 bg-[#ffffff] p-2"
                                    >
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-labelledby="konfirmasi-heading" class="space-y-5">
            <div class="space-y-2">
                <h2 id="konfirmasi-heading" class="text-xl font-bold text-neutral-900">
                    {!! $lengkung !!}Konfirmasi Donasi
                </h2>
                <p class="text-neutral-600">
                    Kirim bukti transfer atau QRIS agar Bendahara mudah mencocokkannya.
                </p>
            </div>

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
                            class="kolom-isian"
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
                            class="kolom-isian tabular-nums"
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
                            class="kolom-isian cursor-pointer py-2 file:mr-3 file:rounded-md file:border-0 file:bg-neutral-100 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-neutral-900"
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
                            class="kolom-isian"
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
        </section>
    </div>
</x-filament-panels::page>

<?php

use App\Models\Kampanye;
use App\Models\KanalDonasi;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Infaq dan Donasi')] class extends Component
{
    /**
     * @return Collection<int, array{model: Kampanye, terkumpul: int, tercapai: bool, persen: int}>
     */
    #[Computed]
    public function daftarKampanye(): Collection
    {
        return Kampanye::tampil()
            ->get()
            ->map(function (Kampanye $kampanye): array {
                $terkumpul = $kampanye->terkumpul();

                return [
                    'model' => $kampanye,
                    'terkumpul' => $terkumpul,
                    'tercapai' => $kampanye->tercapai($terkumpul),
                    'persen' => $kampanye->persen($terkumpul),
                ];
            });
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
};
?>

@php
    $lengkung = '<svg aria-hidden="true" viewBox="0 0 16 12" class="mr-2 inline size-[0.8em] align-[-0.05em]" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12V8a6 6 0 0 1 12 0v4"/></svg>';
@endphp

<div class="mx-auto max-w-3xl space-y-10">
    <header class="space-y-2">
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
            Infaq dan Donasi
        </h1>
    </header>

    @if ($this->daftarKampanye->isNotEmpty())
        <section aria-labelledby="kampanye-heading" class="space-y-5">
            <h2 id="kampanye-heading" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Kampanye
            </h2>

            <div class="divide-y divide-neutral-200 border-y border-neutral-200">
                @foreach ($this->daftarKampanye as $item)
                    @php
                        $kampanye = $item['model'];
                    @endphp
                    <article wire:key="kampanye-{{ $kampanye->id }}" aria-labelledby="kampanye-{{ $kampanye->id }}-judul" class="space-y-4 py-6">
                        @if (filled($kampanye->gambar))
                            <img
                                src="{{ route('donasi.kampanye.gambar', $kampanye) }}"
                                alt="{{ $kampanye->judul }}"
                                loading="lazy"
                                class="w-full rounded-lg border border-neutral-200 object-cover"
                            >
                        @endif

                        <div class="space-y-2">
                            <h3 id="kampanye-{{ $kampanye->id }}-judul" class="text-xl font-bold text-neutral-900">
                                {{ $kampanye->judul }}
                            </h3>

                            @if (filled($kampanye->keterangan))
                                <p class="whitespace-pre-line text-neutral-700">
                                    {{ $kampanye->keterangan }}
                                </p>
                            @endif
                        </div>

                        <div class="space-y-2">
                            <div
                                role="progressbar"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-valuenow="{{ $item['persen'] }}"
                                aria-valuetext="{{ Rupiah::format($item['terkumpul']) }} terkumpul dari target {{ Rupiah::format($kampanye->target) }}"
                                aria-labelledby="kampanye-{{ $kampanye->id }}-judul"
                                class="h-2 w-full overflow-hidden rounded-full bg-neutral-200"
                            >
                                <div class="h-full rounded-full bg-emas" style="width: {{ $item['persen'] }}%"></div>
                            </div>

                            <p class="font-semibold tabular-nums text-neutral-900">
                                {{ Rupiah::format($item['terkumpul']) }} terkumpul dari target {{ Rupiah::format($kampanye->target) }}
                            </p>

                            @if ($item['tercapai'])
                                <p class="font-semibold text-neutral-900">
                                    Target tercapai, alhamdulillah.
                                </p>
                            @endif

                            <p class="text-sm text-neutral-600">
                                Angka diperbarui setiap ada donasi tercatat, sebelum Tutup Buku.
                            </p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section aria-labelledby="kanal-heading" class="space-y-5">
        <h2 id="kanal-heading" class="text-xl font-bold text-neutral-900">
            {!! $lengkung !!}Kanal Donasi
        </h2>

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

    <section aria-labelledby="sudah-transfer-heading" class="space-y-4">
        <h2 id="sudah-transfer-heading" class="text-xl font-bold text-neutral-900">
            {!! $lengkung !!}Sudah transfer?
        </h2>
        <p class="text-neutral-700">
            Konfirmasi membantu Bendahara mencocokkan donasi Anda. Tidak wajib.
        </p>
        <div>
            <a
                href="{{ route('donasi.konfirmasi') }}"
                wire:navigate
                class="flex min-h-12 w-full items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 sm:w-fit"
            >
                Konfirmasi Donasi
            </a>
        </div>
    </section>
</div>

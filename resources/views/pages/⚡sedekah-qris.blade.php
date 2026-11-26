<?php

use App\Enums\StatusSedekahQris;
use App\Exceptions\QrisException;
use App\Models\SedekahQris;
use App\Support\Qris\SedekahQrisLayanan;
use App\Support\Rupiah;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Bayar Sedekah')] class extends Component
{
    public SedekahQris $sedekah;

    public string $pesanGalat = '';

    public function mount(SedekahQris $sedekah): void
    {
        abort_unless($sedekah->user_id === Auth::id(), 403);

        $this->sedekah = $sedekah;
        $this->sedekah->loadMissing('dana');
    }

    public function hydrate(): void
    {
        $this->sedekah->loadMissing('dana');
    }

    #[Computed]
    public function bisaSimulasi(): bool
    {
        return (bool) config('qris.simulasi') && config('qris.gerbang') === 'tiruan';
    }

    #[Computed]
    public function qrSvg(): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'drawLightModules' => false,
            'connectPaths' => true,
            'cssClass' => '',
        ]);

        $svg = (new QRCode($options))->render($this->sedekah->qr_content);
        $label = e('QR sedekah '.Rupiah::format($this->sedekah->nominal));

        return preg_replace('/^<svg\b/', "<svg role=\"img\" aria-label=\"{$label}\"", $svg, 1) ?? $svg;
    }

    #[Computed]
    public function sisaWaktuAwal(): string
    {
        $kedaluwarsa = $this->sedekah->kedaluwarsa_at;
        if ($kedaluwarsa === null) {
            return '00:00';
        }

        $detik = max(0, $kedaluwarsa->getTimestamp() - now('Asia/Jakarta')->getTimestamp());
        $menit = intdiv($detik, 60);
        $sisaDetik = $detik % 60;

        return sprintf('%02d:%02d', $menit, $sisaDetik);
    }

    public function batalkan(): void
    {
        $this->pesanGalat = '';

        try {
            app(SedekahQrisLayanan::class)->batalkan($this->sedekah, Auth::user());
        } catch (QrisException $e) {
            $this->pesanGalat = $e->getMessage();
        }

        $this->sedekah->refresh();
        $this->sedekah->loadMissing('dana');
    }

    public function simulasikan(): void
    {
        $this->pesanGalat = '';

        try {
            app(SedekahQrisLayanan::class)->simulasikan($this->sedekah, Auth::user());
        } catch (QrisException $e) {
            $this->pesanGalat = $e->getMessage();
        }

        $this->sedekah->refresh();
        $this->sedekah->loadMissing('dana');
    }
};
?>

@php
    $kedaluwarsa = $this->sedekah->kedaluwarsa();
    $lunas = $this->sedekah->status === StatusSedekahQris::Lunas;
    $dibatalkan = $this->sedekah->status === StatusSedekahQris::Dibatalkan;
    $menungguAktif = $this->sedekah->status === StatusSedekahQris::Menunggu && ! $kedaluwarsa;
@endphp

<div class="mx-auto max-w-xl space-y-8">
    <header class="space-y-2">
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
            Bayar Sedekah
        </h1>
        <p class="text-neutral-600">
            Untuk {{ $this->sedekah->dana->nama }}
        </p>
    </header>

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
                    wire:navigate
                    class="flex min-h-12 w-full items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 sm:w-fit"
                >
                    Lihat Papan Sedekah
                </a>
                <a
                    href="{{ route('donasi') }}"
                    wire:navigate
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
                    href="{{ route('donasi') }}"
                    wire:navigate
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
                    href="{{ route('donasi') }}"
                    wire:navigate
                    class="flex min-h-12 w-full items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 sm:w-fit"
                >
                    Buat QRIS baru
                </a>
            </div>
        </div>
    @endif
</div>

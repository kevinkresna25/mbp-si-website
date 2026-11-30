@use('App\Enums\StatusKonfirmasi')
@use('App\Enums\StatusSedekahQris')
@use('App\Filament\Pages\Dasbor\Sedekah')
@use('App\Support\Rupiah')
@use('Illuminate\Support\Facades\Route')

@php
    $lengkung = '<svg aria-hidden="true" viewBox="0 0 16 12" class="mr-2 inline size-[0.8em] align-[-0.05em]" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12V8a6 6 0 0 1 12 0v4"/></svg>';
    $statusTampil = $pesanStatus !== '' ? $pesanStatus : (string) session('status', '');
@endphp

<x-filament-panels::page>
    <div class="mx-auto max-w-2xl space-y-10">
        <div id="status-riwayat" tabindex="-1" role="status" aria-live="polite" aria-atomic="true" class="focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900">
            @if ($statusTampil !== '')
                <p class="border-y border-neutral-200 bg-white px-4 py-3 text-neutral-900">
                    {{ $statusTampil }}
                </p>
            @endif
        </div>

        <div role="alert" aria-atomic="true">
            @if ($pesanGalat !== '')
                <p class="border-y border-[color:light-dark(#b91c1c,#fca5a5)] bg-white px-4 py-3 text-[color:light-dark(#b91c1c,#fca5a5)]">
                    {{ $pesanGalat }}
                </p>
            @endif
        </div>

        <section aria-labelledby="riwayat-sedekah-qris-heading" class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="riwayat-sedekah-qris-heading" class="text-xl font-bold text-neutral-900">
                    {!! $lengkung !!}Riwayat Sedekah QRIS
                </h2>

                <a
                    href="{{ Sedekah::getUrl() }}"
                    class="inline-flex min-h-11 items-center font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                >
                    Sedekah lewat QRIS
                </a>
            </div>

            @if ($this->riwayatSedekahQris->isEmpty())
                <p class="border-y border-neutral-200 py-5 text-neutral-600">
                    Belum ada sedekah QRIS.
                </p>
            @else
                <ul class="divide-y divide-neutral-200 border-y border-neutral-200">
                    @foreach ($this->riwayatSedekahQris as $sedekah)
                        @php
                            $statusSedekah = $sedekah->statusTampil();
                            $menungguAktif = $sedekah->status === StatusSedekahQris::Menunggu && ! $sedekah->kedaluwarsa();
                        @endphp
                        <li wire:key="sedekah-qris-{{ $sedekah->id }}" class="py-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <p class="text-lg font-bold tabular-nums text-neutral-900">
                                        {{ Rupiah::format($sedekah->nominal) }}
                                    </p>
                                    <p class="text-sm text-neutral-700">
                                        {{ $sedekah->dana->nama }} · {{ $sedekah->created_at->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H:i') }} WIB
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-3">
                                    <span @class([
                                        'inline-flex items-center rounded-md border px-2.5 py-1 text-sm font-semibold',
                                        'border-neutral-900 bg-neutral-900 text-white' => $statusSedekah === 'Lunas',
                                        'border-neutral-400 bg-white text-neutral-900' => $statusSedekah === 'Menunggu pembayaran',
                                        'border-neutral-300 text-neutral-600' => $statusSedekah === 'Kedaluwarsa' || $statusSedekah === 'Dibatalkan',
                                    ])>
                                        {{ $statusSedekah }}
                                    </span>

                                    @if ($menungguAktif)
                                        <a
                                            href="{{ Sedekah::getUrl(['ref' => $sedekah->referensi]) }}"
                                            aria-label="Bayar sedekah {{ Rupiah::format($sedekah->nominal) }} untuk {{ $sedekah->dana->nama }}"
                                            class="inline-flex min-h-11 items-center font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                                        >
                                            Bayar sekarang
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-labelledby="riwayat-donasi-heading" class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="riwayat-donasi-heading" class="text-xl font-bold text-neutral-900">
                    {!! $lengkung !!}Riwayat Donasi
                </h2>

                @if (Route::has('donasi.konfirmasi'))
                    <a
                        href="{{ route('donasi.konfirmasi') }}"
                        class="inline-flex min-h-11 items-center font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                    >
                        Kirim Konfirmasi Donasi
                    </a>
                @endif
            </div>

            @if ($this->riwayatDonasi->isEmpty())
                <p class="border-y border-neutral-200 py-5 text-neutral-600">
                    Belum ada konfirmasi donasi.
                </p>
            @else
                <ul class="divide-y divide-neutral-200 border-y border-neutral-200">
                    @foreach ($this->riwayatDonasi as $konfirmasi)
                        <li wire:key="konfirmasi-{{ $konfirmasi->id }}" class="py-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <p class="text-lg font-bold tabular-nums text-neutral-900">
                                        {{ Rupiah::format($konfirmasi->nominal) }}
                                    </p>
                                    <p class="text-sm text-neutral-700">
                                        {{ $konfirmasi->kanal->nama }} · {{ $konfirmasi->tanggal_transfer->locale('id')->translatedFormat('j F Y') }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-3">
                                    <span @class([
                                        'inline-flex items-center rounded-md border px-2.5 py-1 text-sm font-semibold',
                                        'border-neutral-900 bg-neutral-900 text-white' => $konfirmasi->status === StatusKonfirmasi::Diterima,
                                        'border-[color:light-dark(#b91c1c,#fca5a5)] text-[color:light-dark(#b91c1c,#fca5a5)]' => $konfirmasi->status === StatusKonfirmasi::Ditolak,
                                        'border-neutral-400 bg-white text-neutral-900' => $konfirmasi->status === StatusKonfirmasi::Menunggu,
                                        'border-neutral-300 text-neutral-600' => $konfirmasi->status === StatusKonfirmasi::Dibatalkan,
                                    ])>
                                        {{ $konfirmasi->status->label() }}
                                    </span>

                                    @if (auth()->user()?->can('batalkan', $konfirmasi))
                                        <button
                                            type="button"
                                            wire:click="batalkan({{ $konfirmasi->id }})"
                                            wire:confirm="Batalkan konfirmasi donasi ini?"
                                            aria-label="Batalkan konfirmasi donasi {{ Rupiah::format($konfirmasi->nominal) }}, {{ $konfirmasi->tanggal_transfer->locale('id')->translatedFormat('j F Y') }}"
                                            class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-neutral-300 bg-white px-4 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                                        >
                                            Batalkan
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @if ($konfirmasi->status === StatusKonfirmasi::Ditolak && filled($konfirmasi->alasan_tolak))
                                <p class="mt-2 text-sm text-neutral-700">
                                    Alasan penolakan: {{ $konfirmasi->alasan_tolak }}
                                </p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-filament-panels::page>

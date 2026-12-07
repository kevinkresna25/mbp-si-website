<x-filament-widgets::widget class="dsb-kustom">
    <x-filament::section heading="Sedekah Saya">
        <div class="space-y-4">
            @if ($kali > 0)
                <div class="space-y-1">
                    <p class="text-base font-semibold tabular-nums text-gray-950 dark:text-white">
                        Bulan ini: {{ $kali }} kali sedekah · {{ $totalRupiah }}
                    </p>

                    @if ($urutanRutin !== null)
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            Urutan Anda di Paling Rutin bulan ini: ke-{{ $urutanRutin['urutan'] }} dari {{ $urutanRutin['dari'] }}
                        </p>
                    @endif
                </div>
            @else
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    Anda belum bersedekah lewat website bulan ini.
                </p>
            @endif

            <div>
                <x-filament::button
                    tag="a"
                    :href="$sedekahUrl"
                    icon="heroicon-o-qr-code"
                >
                    Sedekah Sekarang
                </x-filament::button>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

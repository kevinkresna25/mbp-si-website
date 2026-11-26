<x-filament-widgets::widget>
    @if ($pesan !== null)
        <x-filament::section
            icon="heroicon-o-exclamation-triangle"
            icon-color="warning"
            heading="Pengingat Rekap QRIS"
        >
            <p style="margin: 0 0 0.75rem 0; font-size: 0.9rem;">
                {{ $pesan }}
            </p>

            <x-filament::button
                tag="a"
                :href="$rekapUrl"
                icon="heroicon-o-calculator"
                color="warning"
            >
                Rekap periode baru
            </x-filament::button>
        </x-filament::section>
    @endif
</x-filament-widgets::widget>

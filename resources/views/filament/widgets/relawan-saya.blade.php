<x-filament-widgets::widget class="dsb-kustom">
    @if ($kode !== null)
        <x-filament::section heading="Relawan">
            <div class="space-y-4">
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    Anda terdaftar sebagai Relawan {{ $kode }}.
                </p>

                <div>
                    <x-filament::button
                        tag="a"
                        :href="$relawanUrl"
                        icon="heroicon-o-user-group"
                        color="gray"
                    >
                        Buka halaman Relawan
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>
    @endif
</x-filament-widgets::widget>

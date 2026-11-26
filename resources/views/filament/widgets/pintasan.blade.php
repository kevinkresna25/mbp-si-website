<x-filament-widgets::widget>
    <x-filament::section heading="Pintasan">
        <x-filament::actions>
            @foreach ($pintasan as $item)
                <x-filament::button
                    tag="a"
                    :href="$item['url']"
                    :icon="$item['icon']"
                    color="gray"
                >
                    {{ $item['label'] }}
                </x-filament::button>
            @endforeach
        </x-filament::actions>
    </x-filament::section>
</x-filament-widgets::widget>

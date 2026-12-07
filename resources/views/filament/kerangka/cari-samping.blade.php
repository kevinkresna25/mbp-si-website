@php
    use Filament\Enums\GlobalSearchPosition;
    use Filament\Livewire\GlobalSearch;
@endphp

@if (filament()->isGlobalSearchEnabled() && filament()->getGlobalSearchPosition() === GlobalSearchPosition::Topbar)
    <div class="dsb-cari-samping">
        @livewire(GlobalSearch::class, key('dsb-cari-samping'))
    </div>
@endif

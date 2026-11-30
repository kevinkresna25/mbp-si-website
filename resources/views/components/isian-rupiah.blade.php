@use('App\Support\Rupiah')
@use('App\Support\Terbilang')

@props([
    'model',
    'id',
    'label',
    'describedby' => null,
])

@php
    $nilai = isset($__livewire) ? (string) data_get($__livewire, $model, '') : '';
    $nominalTerbaca = Rupiah::parse($nilai);
    $terbilang = $nominalTerbaca !== null ? Terbilang::rupiah($nominalTerbaca) : '';
    $daftarDescribedBy = array_values(array_filter([
        filled($describedby) ? $describedby : null,
        $errors->has($model) ? "{$id}-error" : null,
    ]));
@endphp

<div>
    <label for="{{ $id }}" class="block font-semibold text-neutral-900">
        {{ $label }}
    </label>
    <div class="kolom-isian flex items-center px-0 py-0 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-neutral-900">
        <span class="pl-3.5 font-semibold text-neutral-600 select-none" aria-hidden="true">Rp</span>
        <input
            id="{{ $id }}"
            name="{{ $id }}"
            type="text"
            inputmode="numeric"
            autocomplete="off"
            required
            wire:model.live.debounce.400ms="{{ $model }}"
            x-mask:dynamic="$money($input, ',', '.', 0)"
            @if ($daftarDescribedBy !== []) aria-describedby="{{ implode(' ', $daftarDescribedBy) }}" @endif
            @error($model) aria-invalid="true" @enderror
            class="min-h-11 w-full bg-transparent px-2.5 py-2.5 text-base tabular-nums text-neutral-900 focus:outline-none"
        >
    </div>
    <p aria-live="polite" @class(['text-sm text-neutral-600', 'mt-1.5' => $terbilang !== ''])>{{ $terbilang }}</p>
    {{ $slot }}
    @error($model)
        <p id="{{ $id }}-error" class="mt-1.5 text-base font-medium text-[color:light-dark(#b91c1c,#fca5a5)]">
            {{ $message }}
        </p>
    @enderror
</div>

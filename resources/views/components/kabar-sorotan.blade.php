@props([
    'kabar',
    'tingkat' => 'h3',
])

@php
    $tagJudul = in_array($tingkat, ['h2', 'h3'], true) ? $tingkat : 'h3';
    $waktuKabar = $kabar->created_at?->copy()->setTimezone('Asia/Jakarta');
    $urlGambar = filled($kabar->gambar) ? $kabar->urlGambar() : null;
@endphp

<a
    href="{{ route('kabar.detail', $kabar) }}"
    wire:navigate
    {{ $attributes->class(['sorotan']) }}
>
    @if ($urlGambar !== null)
        <img src="{{ $urlGambar }}" alt="" loading="lazy">
    @endif
    @if ($waktuKabar !== null)
        <span class="meta">
            <time datetime="{{ $waktuKabar->toIso8601String() }}">{{ $waktuKabar->locale('id')->translatedFormat('j F Y') }}</time>
        </span>
    @endif
    <{{ $tagJudul }}>{{ $kabar->judul }}</{{ $tagJudul }}>
</a>

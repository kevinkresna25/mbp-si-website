@props([
    'kabar',
    'tingkat' => 'h3',
    'denganTahun' => false,
])

@php
    $tagJudul = in_array($tingkat, ['h2', 'h3'], true) ? $tingkat : 'h3';
    $waktuKabar = $kabar->created_at?->copy()->setTimezone('Asia/Jakarta');
    $tampilTahun = (bool) $denganTahun && $waktuKabar !== null && $waktuKabar->year !== now('Asia/Jakarta')->year;
    $urlGambar = filled($kabar->gambar) ? $kabar->urlGambar() : null;
@endphp

<a
    href="{{ route('kabar.detail', $kabar) }}"
    wire:navigate
    {{ $attributes->class(['baris', 'berfoto' => $urlGambar !== null]) }}
>
    <div class="tgl">
        @if ($waktuKabar !== null)
            <time class="angka" datetime="{{ $waktuKabar->toIso8601String() }}">
                <b>{{ $waktuKabar->format('d') }}</b>
                <span>{{ $waktuKabar->locale('id')->translatedFormat('M') }}{{ $tampilTahun ? ' '.$waktuKabar->year : '' }}</span>
            </time>
        @endif
    </div>
    <div>
        <{{ $tagJudul }}>{{ $kabar->judul }}</{{ $tagJudul }}>
        @if ($urlGambar !== null)
            {{-- shortcut: foto daftar memakai gambar penuh (sisi terpanjang 1600px) tanpa width/height, layout bergeser saat dimuat; buat versi kecil + simpan dimensi bila halaman berat (E21 no. 13) --}}
            <img class="baris-foto" src="{{ $urlGambar }}" alt="" loading="lazy">
        @endif
    </div>
</a>

<header class="kop">
    <div class="wadah">
        <a href="{{ route('beranda') }}" wire:navigate class="kop-jenama">
            {{-- Logo selalu warna aslinya; di mode gelap diberi alas terang. --}}
            <span aria-hidden="true" class="grid size-11 shrink-0 place-items-center rounded-full bg-[#fbfaf7]">
                <img src="{{ asset('images/logo-mbp.webp') }}" alt="" width="40" height="40" class="size-10">
            </span>
            <span class="kop-nama">{{ config('masjid.nama') }}</span>
        </a>

        <nav class="menu-atas" aria-label="Utama">
            <a
                href="{{ route('beranda') }}"
                wire:navigate
                @if (request()->routeIs('beranda')) aria-current="page" @endif
            >
                Beranda
            </a>
            @if (Route::has('jadwal-sholat'))
                <a
                    href="{{ route('jadwal-sholat') }}"
                    wire:navigate
                    @if (request()->routeIs('jadwal-sholat')) aria-current="page" @endif
                >
                    Jadwal
                </a>
            @endif
            @if (Route::has('kegiatan'))
                <a
                    href="{{ route('kegiatan') }}"
                    wire:navigate
                    @if (request()->routeIs('kegiatan')) aria-current="page" @elseif (request()->routeIs('kegiatan.detail')) aria-current="true" @endif
                >
                    Kegiatan
                </a>
            @endif
            @if (Route::has('donasi'))
                <a
                    href="{{ route('donasi') }}"
                    wire:navigate
                    @if (request()->routeIs('donasi*')) aria-current="page" @endif
                >
                    Donasi
                </a>
            @endif
            @if (Route::has('keuangan'))
                <a
                    href="{{ route('keuangan') }}"
                    wire:navigate
                    @if (request()->routeIs('keuangan')) aria-current="page" @endif
                >
                    Keuangan
                </a>
            @endif
            <button type="button" popovertarget="lainnya">Lainnya</button>
        </nav>

        @auth
            @php
                $inisialDasbor = \Illuminate\Support\Str::upper(
                    \Illuminate\Support\Str::substr(trim((string) auth()->user()->nama_lengkap), 0, 1)
                );
            @endphp
            @if (Route::has(\App\Filament\Pages\Dasbor\Ringkasan::getRouteName()))
                @if ($inisialDasbor !== '')
                    <a href="{{ \App\Filament\Pages\Dasbor\Ringkasan::getUrl() }}" class="masuk kop-dasbor">
                        <span aria-hidden="true" class="kop-inisial">{{ $inisialDasbor }}</span>
                        <span>Dasbor</span>
                    </a>
                @else
                    <a href="{{ \App\Filament\Pages\Dasbor\Ringkasan::getUrl() }}" class="masuk">
                        <span>Dasbor</span>
                    </a>
                @endif
            @endif
        @else
            @if (Route::has('login'))
                <a
                    href="{{ route('login') }}"
                    wire:navigate
                    @if (request()->routeIs('login')) aria-current="page" @endif
                    class="masuk"
                >
                    Masuk
                </a>
            @endif
        @endauth
    </div>
</header>

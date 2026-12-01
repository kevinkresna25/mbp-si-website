@php
    $alamatMasjid = \App\Support\ProfilMasjid::ambil()['alamat'];
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="color-scheme" content="light dark">
        <script>
            try { document.querySelector('meta[name="color-scheme"]').content = localStorage.getItem('color-scheme') ?? 'light dark'; } catch {}
        </script>

        <title>{{ filled($title ?? null) && $title !== config('masjid.nama') ? $title.' — '.config('masjid.nama') : config('masjid.nama') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="flex min-h-screen flex-col bg-batu text-teks antialiased">
        <a href="#isi" class="sr-only rounded-lg bg-white px-4 py-3 font-semibold text-teks focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50">
            Langsung ke isi
        </a>

        @if (request()->routeIs('beranda'))
            {{ $slot }}
        @else
            <x-kop />

            <main id="isi" class="mx-auto w-full max-w-5xl flex-1 px-4 py-8 sm:px-6">
                {{ $slot }}
            </main>
        @endif

        <footer class="kaki">
            <div class="wadah">
                <p class="kaki-nama">
                    <span aria-hidden="true" class="grid size-7 shrink-0 place-items-center rounded-full bg-[#fbfaf7]">
                        <img src="{{ asset('images/logo-mbp.webp') }}" alt="" width="24" height="24" class="size-6">
                    </span>
                    <span>{{ config('masjid.nama') }}</span>
                </p>
                @if (filled($alamatMasjid))
                    <p>{{ $alamatMasjid }}</p>
                @endif

                @if (Route::has('kontak') || Route::has('struktur') || Route::has('profil') || Route::has('privasi'))
                    <nav aria-label="Tautan penutup">
                        @if (Route::has('kontak'))
                            <a href="{{ route('kontak') }}" wire:navigate>Kontak</a>
                        @endif
                        @if (Route::has('struktur'))
                            <a href="{{ route('struktur') }}" wire:navigate>Struktur</a>
                        @endif
                        @if (Route::has('profil'))
                            <a href="{{ route('profil') }}" wire:navigate>Profil</a>
                        @endif
                        @if (Route::has('privasi'))
                            <a href="{{ route('privasi') }}" wire:navigate>Privasi</a>
                        @endif
                    </nav>
                @endif
            </div>
        </footer>

        <nav class="bilah" aria-label="Navigasi utama">
            <a
                href="{{ route('beranda') }}"
                wire:navigate
                @if (request()->routeIs('beranda')) aria-current="page" @endif
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M3 18c5 0 8-12 18-13"/>
                    <path d="M3 21h18"/>
                </svg>
                Beranda
            </a>
            @if (Route::has('jadwal-sholat'))
                <a
                    href="{{ route('jadwal-sholat') }}"
                    wire:navigate
                    @if (request()->routeIs('jadwal-sholat')) aria-current="page" @endif
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="8"/>
                        <path d="M12 8v4l3 2"/>
                    </svg>
                    Jadwal
                </a>
            @endif
            @if (Route::has('kegiatan'))
                <a
                    href="{{ route('kegiatan') }}"
                    wire:navigate
                    @if (request()->routeIs('kegiatan')) aria-current="page" @elseif (request()->routeIs('kegiatan.detail')) aria-current="true" @endif
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="4" y="5" width="16" height="15" rx="2"/>
                        <path d="M4 10h16M9 3v4M15 3v4"/>
                    </svg>
                    Kegiatan
                </a>
            @endif
            @if (Route::has('donasi'))
                <a
                    href="{{ route('donasi') }}"
                    wire:navigate
                    @if (request()->routeIs('donasi*')) aria-current="page" @endif
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.5-7 10-7 10z"/>
                    </svg>
                    Donasi
                </a>
            @endif
            <button type="button" popovertarget="lainnya">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M5 7h14M5 12h14M5 17h14"/>
                </svg>
                Lainnya
            </button>
        </nav>

        <div id="lainnya" popover class="lainnya">
            <nav aria-label="Menu lainnya">
                <ul class="lainnya-daftar">
                    @if (Route::has('keuangan'))
                        <li>
                            <a href="{{ route('keuangan') }}" wire:navigate @if (request()->routeIs('keuangan')) aria-current="page" @endif>Keuangan</a>
                        </li>
                    @endif
                    @if (Route::has('kabar'))
                        <li>
                            <a href="{{ route('kabar') }}" wire:navigate @if (request()->routeIs('kabar')) aria-current="page" @elseif (request()->routeIs('kabar.detail')) aria-current="true" @endif>Kabar</a>
                        </li>
                    @endif
                    @if (Route::has('donatur'))
                        <li>
                            <a href="{{ route('donatur') }}" wire:navigate @if (request()->routeIs('donatur')) aria-current="page" @endif>Donatur</a>
                        </li>
                    @endif
                    @if (Route::has('galeri'))
                        <li>
                            <a href="{{ route('galeri') }}" wire:navigate @if (request()->routeIs('galeri')) aria-current="page" @endif>Galeri</a>
                        </li>
                    @endif
                    @if (Route::has('profil'))
                        <li>
                            <a href="{{ route('profil') }}" wire:navigate @if (request()->routeIs('profil')) aria-current="page" @endif>Profil</a>
                        </li>
                    @endif
                    @if (Route::has('struktur'))
                        <li>
                            <a href="{{ route('struktur') }}" wire:navigate @if (request()->routeIs('struktur')) aria-current="page" @endif>Struktur</a>
                        </li>
                    @endif
                    @if (Route::has('kontak'))
                        <li>
                            <a href="{{ route('kontak') }}" wire:navigate @if (request()->routeIs('kontak')) aria-current="page" @endif>Kontak</a>
                        </li>
                    @endif
                    @if (Route::has('privasi'))
                        <li>
                            <a href="{{ route('privasi') }}" wire:navigate @if (request()->routeIs('privasi')) aria-current="page" @endif>Privasi</a>
                        </li>
                    @endif
                </ul>
            </nav>

            <ul class="lainnya-daftar lainnya-pemisah">
                <li>
                    <button type="button" data-ganti-tema class="lainnya-tombol">
                        <span class="tema-ke-gelap inline-flex items-center gap-2">
                            <svg aria-hidden="true" viewBox="0 0 20 20" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M16 12.5A6.5 6.5 0 0 1 7.5 4a6.5 6.5 0 1 0 8.5 8.5Z"/></svg>
                            Mode gelap
                        </span>
                        <span class="tema-ke-terang items-center gap-2">
                            <svg aria-hidden="true" viewBox="0 0 20 20" class="inline size-5 align-[-0.2em]" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="10" cy="10" r="3.5"/><path d="M10 1.5v2M10 16.5v2M1.5 10h2M16.5 10h2M4 4l1.4 1.4M14.6 14.6 16 16M4 16l1.4-1.4M14.6 5.4 16 4"/></svg>
                            Mode terang
                        </span>
                    </button>
                </li>
                @auth
                    @if (Route::has('logout'))
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="lainnya-tombol">
                                    Keluar
                                </button>
                            </form>
                        </li>
                    @endif
                @endauth
            </ul>
        </div>

        @livewireScripts
    </body>
</html>

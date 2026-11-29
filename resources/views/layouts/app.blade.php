@php
    $tautan = 'block rounded-lg px-3 py-2.5 text-neutral-700 hover:bg-neutral-100 hover:text-neutral-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900';
    $tautanKaki = 'inline-flex min-h-11 items-center text-neutral-700 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:text-neutral-900 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900';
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
    <body class="flex min-h-screen flex-col bg-neutral-50 text-neutral-900 antialiased">
        <a href="#isi" class="sr-only rounded-lg bg-white px-4 py-3 font-semibold focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50">
            Langsung ke isi
        </a>

        <header class="bg-white">
            <div class="mx-auto flex max-w-5xl flex-wrap items-center gap-x-3 gap-y-2 px-4 py-3 sm:px-6">
                <a
                    href="{{ route('beranda') }}"
                    wire:navigate
                    class="flex min-w-32 flex-1 basis-0 items-center gap-2.5 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-neutral-900"
                >
                    {{-- Logo selalu warna aslinya; di mode gelap diberi alas terang. --}}
                    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-[#fbfaf7]">
                        <img src="{{ asset('images/logo-mbp.webp') }}" alt="" width="40" height="40" class="size-10">
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[1.05rem] leading-tight font-bold">{{ config('masjid.nama') }}</span>
                        @if (filled($alamatMasjid))
                            <span class="hidden truncate text-sm text-neutral-600 min-[400px]:block">{{ $alamatMasjid }}</span>
                        @endif
                    </span>
                </a>

                <nav aria-label="Navigasi utama" class="ml-auto shrink-0 lg:ml-0 lg:w-full lg:min-w-0">
                    <button
                        type="button"
                        popovertarget="menu-utama"
                        aria-controls="menu-utama"
                        class="menu-tombol flex min-h-11 cursor-pointer items-center gap-2 rounded-full border-2 border-neutral-900 px-3.5 font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 lg:hidden"
                    >
                        <svg aria-hidden="true" viewBox="0 0 20 20" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h14M3 10h14M3 14h14"/></svg>
                        <span>Menu</span>
                    </button>

                    <ul id="menu-utama" popover="auto" class="menu-utama">
                        <li>
                            <a href="{{ route('beranda') }}" wire:navigate @if (request()->routeIs('beranda')) aria-current="page" @endif class="{{ $tautan }}">Beranda</a>
                        </li>
                        @if (Route::has('kegiatan'))
                            <li>
                                <a href="{{ route('kegiatan') }}" wire:navigate @if (request()->routeIs('kegiatan')) aria-current="page" @elseif (request()->routeIs('kegiatan.detail')) aria-current="true" @endif class="{{ $tautan }}">Kegiatan</a>
                            </li>
                        @endif
                        @if (Route::has('kabar'))
                            <li>
                                <a href="{{ route('kabar') }}" wire:navigate @if (request()->routeIs('kabar')) aria-current="page" @elseif (request()->routeIs('kabar.detail')) aria-current="true" @endif class="{{ $tautan }}">Kabar</a>
                            </li>
                        @endif
                        @if (Route::has('jadwal-sholat'))
                            <li>
                                <a href="{{ route('jadwal-sholat') }}" wire:navigate @if (request()->routeIs('jadwal-sholat')) aria-current="page" @endif class="{{ $tautan }}">Jadwal Sholat</a>
                            </li>
                        @endif
                        @if (Route::has('keuangan'))
                            <li>
                                <a href="{{ route('keuangan') }}" wire:navigate @if (request()->routeIs('keuangan')) aria-current="page" @endif class="{{ $tautan }}">Keuangan</a>
                            </li>
                        @endif
                        @if (Route::has('donasi'))
                            <li>
                                <a href="{{ route('donasi') }}" wire:navigate @if (request()->routeIs('donasi*')) aria-current="page" @endif class="{{ $tautan }}">Donasi</a>
                            </li>
                        @endif
                        <li>
                            <a href="{{ route('profil') }}" wire:navigate @if (request()->routeIs('profil')) aria-current="page" @endif class="{{ $tautan }}">Profil</a>
                        </li>
                        @if (Route::has('kontak'))
                            <li>
                                <a href="{{ route('kontak') }}" wire:navigate @if (request()->routeIs('kontak')) aria-current="page" @endif class="{{ $tautan }}">Kontak</a>
                            </li>
                        @endif

                        @auth
                            @if (auth()->user()->isPengurus() && Route::has('filament.panel.pages.dashboard'))
                                <li>
                                    <a href="{{ route('filament.panel.pages.dashboard') }}" wire:navigate class="{{ $tautan }}">Panel</a>
                                </li>
                            @endif

                            @if (Route::has('akun'))
                                <li>
                                    <a href="{{ route('akun') }}" wire:navigate @if (request()->routeIs('akun')) aria-current="page" @endif class="{{ $tautan }}">Akun Saya</a>
                                </li>
                            @endif

                            @php
                                $relawanMenu = auth()->user()->relawan()->first();
                                $relawanMenunggu = $relawanMenu !== null
                                    ? $relawanMenu->sumbangan()->where('status', \App\Enums\StatusSumbanganRelawan::Menunggu)->count()
                                    : 0;
                            @endphp

                            @if ($relawanMenu !== null && Route::has('relawan'))
                                <li>
                                    <a
                                        href="{{ route('relawan') }}"
                                        wire:navigate
                                        @if (request()->routeIs('relawan')) aria-current="page" @endif
                                        class="{{ $tautan }}"
                                    >
                                        <span @if ($relawanMenunggu > 0) class="mr-2" @endif>Relawan</span>
                                        @if ($relawanMenunggu > 0)
                                            <span class="inline-flex items-center justify-center rounded-full border border-neutral-900 bg-neutral-900 px-2 py-0.5 text-xs font-bold tabular-nums text-white"><span aria-hidden="true">{{ $relawanMenunggu }}</span><span class="sr-only">{{ $relawanMenunggu }} sumbangan menunggu konfirmasi</span></span>
                                        @endif
                                    </a>
                                </li>
                            @endif

                            @if (Route::has('logout'))
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="{{ $tautan }} w-full cursor-pointer text-left">
                                            Keluar
                                        </button>
                                    </form>
                                </li>
                            @endif
                        @else
                            @if (Route::has('login'))
                                <li>
                                    <a href="{{ route('login') }}" wire:navigate @if (request()->routeIs('login')) aria-current="page" @endif class="{{ $tautan }}">Masuk</a>
                                </li>
                            @endif
                        @endauth

                        <li class="menu-pemisah">
                            <button type="button" data-ganti-tema class="{{ $tautan }} flex w-full cursor-pointer items-center gap-2 text-left">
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
                    </ul>
                </nav>
            </div>
        </header>

        <main id="isi" class="mx-auto w-full max-w-5xl flex-1 px-4 py-8 sm:px-6">
            {{ $slot }}
        </main>

        <footer class="border-t border-neutral-200 bg-white">
            <div class="mx-auto max-w-5xl px-4 py-8 text-neutral-600 sm:px-6">
                <p class="font-bold text-neutral-900">{{ config('masjid.nama') }}</p>
                @if (filled($alamatMasjid))
                    <p class="mt-1">{{ $alamatMasjid }}</p>
                @endif

                @if (Route::has('profil') || Route::has('galeri') || Route::has('struktur') || Route::has('kontak') || Route::has('privasi'))
                    <nav aria-label="Tautan lainnya" class="mt-4">
                        <ul class="flex flex-wrap gap-x-6 gap-y-1">
                            @if (Route::has('profil'))
                                <li>
                                    <a href="{{ route('profil') }}" wire:navigate class="{{ $tautanKaki }}">Profil</a>
                                </li>
                            @endif
                            @if (Route::has('galeri'))
                                <li>
                                    <a href="{{ route('galeri') }}" wire:navigate class="{{ $tautanKaki }}">Galeri</a>
                                </li>
                            @endif
                            @if (Route::has('struktur'))
                                <li>
                                    <a href="{{ route('struktur') }}" wire:navigate class="{{ $tautanKaki }}">Struktur Organisasi</a>
                                </li>
                            @endif
                            @if (Route::has('kontak'))
                                <li>
                                    <a href="{{ route('kontak') }}" wire:navigate class="{{ $tautanKaki }}">Kontak</a>
                                </li>
                            @endif
                            @if (Route::has('privasi'))
                                <li>
                                    <a href="{{ route('privasi') }}" wire:navigate class="{{ $tautanKaki }}">Kebijakan Privasi</a>
                                </li>
                            @endif
                        </ul>
                    </nav>
                @endif
            </div>
        </footer>

        @livewireScripts
    </body>
</html>

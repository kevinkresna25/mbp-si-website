<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ filled($title ?? null) && $title !== config('masjid.nama') ? $title.' — '.config('masjid.nama') : config('masjid.nama') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="flex min-h-screen flex-col bg-white text-neutral-900 antialiased">
        <header class="border-b border-neutral-200">
            <div class="mx-auto flex max-w-4xl flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <a
                    href="{{ route('beranda') }}"
                    wire:navigate
                    class="rounded-sm text-base font-semibold tracking-tight text-neutral-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                >
                    {{ config('masjid.nama') }}
                </a>

                <nav aria-label="Navigasi utama" class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
                    <a
                        href="{{ route('beranda') }}"
                        wire:navigate
                        @if (request()->routeIs('beranda')) aria-current="page" @endif
                        class="rounded-sm py-1 text-neutral-600 hover:text-neutral-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 aria-[current=page]:font-semibold aria-[current=page]:text-neutral-900 aria-[current=page]:underline aria-[current=page]:underline-offset-4"
                    >
                        Beranda
                    </a>

                    <a
                        href="{{ route('profil') }}"
                        wire:navigate
                        @if (request()->routeIs('profil')) aria-current="page" @endif
                        class="rounded-sm py-1 text-neutral-600 hover:text-neutral-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 aria-[current=page]:font-semibold aria-[current=page]:text-neutral-900 aria-[current=page]:underline aria-[current=page]:underline-offset-4"
                    >
                        Profil
                    </a>

                    @if (Route::has('jadwal-sholat'))
                        <a
                            href="{{ route('jadwal-sholat') }}"
                            wire:navigate
                            @if (request()->routeIs('jadwal-sholat')) aria-current="page" @endif
                            class="rounded-sm py-1 text-neutral-600 hover:text-neutral-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 aria-[current=page]:font-semibold aria-[current=page]:text-neutral-900 aria-[current=page]:underline aria-[current=page]:underline-offset-4"
                        >
                            Jadwal Sholat
                        </a>
                    @endif

                    @if (Route::has('keuangan'))
                        <a
                            href="{{ route('keuangan') }}"
                            wire:navigate
                            @if (request()->routeIs('keuangan')) aria-current="page" @endif
                            class="rounded-sm py-1 text-neutral-600 hover:text-neutral-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 aria-[current=page]:font-semibold aria-[current=page]:text-neutral-900 aria-[current=page]:underline aria-[current=page]:underline-offset-4"
                        >
                            Keuangan
                        </a>
                    @endif

                    @auth
                        <span class="text-neutral-700">{{ auth()->user()->name }}</span>

                        @if (auth()->user()->isPengurus() && Route::has('filament.panel.pages.dashboard'))
                            <a
                                href="{{ route('filament.panel.pages.dashboard') }}"
                                wire:navigate
                                class="rounded-sm py-1 text-neutral-600 hover:text-neutral-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                            >
                                Panel
                            </a>
                        @endif

                        @if (Route::has('logout'))
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button
                                    type="submit"
                                    class="cursor-pointer rounded-sm py-1 text-neutral-600 hover:text-neutral-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                                >
                                    Keluar
                                </button>
                            </form>
                        @endif
                    @else
                        @if (Route::has('login'))
                            <a
                                href="{{ route('login') }}"
                                wire:navigate
                                @if (request()->routeIs('login')) aria-current="page" @endif
                                class="rounded-sm py-1 text-neutral-600 hover:text-neutral-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 aria-[current=page]:font-semibold aria-[current=page]:text-neutral-900 aria-[current=page]:underline aria-[current=page]:underline-offset-4"
                            >
                                Masuk
                            </a>
                        @endif
                    @endauth
                </nav>
            </div>
        </header>

        <main class="mx-auto w-full max-w-4xl flex-1 px-4 py-8 sm:px-6">
            {{ $slot }}
        </main>

        <footer class="border-t border-neutral-200 bg-neutral-50">
            <div class="mx-auto max-w-4xl px-4 py-6 text-sm text-neutral-600 sm:px-6">
                <p class="font-medium text-neutral-900">{{ config('masjid.nama') }}</p>
                <p class="mt-1">{{ config('masjid.alamat') }}</p>
            </div>
        </footer>

        @livewireScripts
    </body>
</html>

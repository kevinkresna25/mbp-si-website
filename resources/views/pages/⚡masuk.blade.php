<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Masuk')] class extends Component
{
    //
};
?>

<div class="mx-auto max-w-md space-y-6 py-4">
    <header class="space-y-2">
        <h1 class="text-2xl font-semibold tracking-tight text-neutral-900 sm:text-3xl">
            Masuk
        </h1>
        <p class="text-sm text-neutral-600">
            Masuk menggunakan akun Google untuk melanjutkan sebagai Jamaah {{ config('masjid.nama') }}.
        </p>
    </header>

    @if (session('error'))
        <div
            role="alert"
            class="rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-900"
        >
            {{ session('error') }}
        </div>
    @endif

    <div>
        <a
            href="{{ route('auth.google') }}"
            class="inline-flex min-h-11 w-full items-center justify-center rounded-md border border-neutral-900 bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-neutral-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
        >
            Masuk dengan Google
        </a>
    </div>
</div>

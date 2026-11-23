<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="space-y-8">
    <section class="space-y-2">
        <h1 class="text-2xl font-semibold tracking-tight text-neutral-900 sm:text-3xl">
            {{ config('masjid.nama') }}
        </h1>
        <p class="text-neutral-600">
            {{ config('masjid.alamat') }}
        </p>
    </section>

    <section aria-labelledby="jadwal-hari-ini-heading" class="rounded-lg border border-neutral-200 p-6">
        <h2 id="jadwal-hari-ini-heading" class="text-lg font-semibold text-neutral-900">
            Jadwal Sholat Hari Ini
        </h2>
        <p class="mt-2 text-sm text-neutral-600">
            Ringkasan jadwal sholat hari ini akan ditampilkan di sini.
        </p>
    </section>
</div>

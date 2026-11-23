<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profil')] class extends Component
{
    //
};
?>

<div class="space-y-6">
    <header class="space-y-2">
        <h1 class="text-2xl font-semibold tracking-tight text-neutral-900 sm:text-3xl">
            Profil {{ config('masjid.nama') }}
        </h1>
    </header>

    <dl class="divide-y divide-neutral-200 border-y border-neutral-200">
        <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
            <dt class="text-sm font-medium text-neutral-600">Nama Masjid</dt>
            <dd class="mt-1 text-sm text-neutral-900 sm:col-span-2 sm:mt-0">{{ config('masjid.nama') }}</dd>
        </div>
        <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
            <dt class="text-sm font-medium text-neutral-600">Alamat</dt>
            <dd class="mt-1 text-sm text-neutral-900 sm:col-span-2 sm:mt-0">{{ config('masjid.alamat') }}</dd>
        </div>
        <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
            <dt class="text-sm font-medium text-neutral-600">Tahun Berdiri</dt>
            <dd class="mt-1 text-sm text-neutral-900 sm:col-span-2 sm:mt-0">{{ config('masjid.tahun_berdiri') }}</dd>
        </div>
        <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
            <dt class="text-sm font-medium text-neutral-600">Luas Tanah</dt>
            <dd class="mt-1 text-sm text-neutral-900 sm:col-span-2 sm:mt-0">{{ config('masjid.luas_tanah_m2') }} m²</dd>
        </div>
        <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
            <dt class="text-sm font-medium text-neutral-600">Luas Bangunan</dt>
            <dd class="mt-1 text-sm text-neutral-900 sm:col-span-2 sm:mt-0">{{ config('masjid.luas_bangunan_m2') }} m²</dd>
        </div>
        <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
            <dt class="text-sm font-medium text-neutral-600">Status Tanah</dt>
            <dd class="mt-1 text-sm text-neutral-900 sm:col-span-2 sm:mt-0">{{ config('masjid.status_tanah') }}</dd>
        </div>
    </dl>
</div>

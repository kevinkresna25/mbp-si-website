<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Kebijakan Privasi')] class extends Component
{
    //
};
?>

@php
    $lengkung = '<svg aria-hidden="true" viewBox="0 0 16 12" class="mr-2 inline size-[0.8em] align-[-0.05em]" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12V8a6 6 0 0 1 12 0v4"/></svg>';
    $tautanInline = 'rounded-sm font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-4 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900';
@endphp

<article class="mx-auto max-w-3xl space-y-10">
    <header class="space-y-2">
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
            Kebijakan Privasi
        </h1>
        <p class="text-neutral-600">
            Berlaku sejak <time datetime="2026-11-25">25 November 2026</time>
        </p>
    </header>

    <div class="divide-y divide-neutral-200 border-y border-neutral-200">
        <section aria-labelledby="privasi-data-disimpan" class="space-y-3 py-6">
            <h2 id="privasi-data-disimpan" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Data yang kami simpan
            </h2>
            <p class="leading-relaxed text-neutral-700 [overflow-wrap:anywhere]">
                Saat Anda masuk dengan Google: nama, alamat email, tanda pengenal akun Google, dan foto profil. Dari Data Diri: nama, nomor WhatsApp, jenis kelamin, dan alamat; pengurus dapat mencatat data jamaah yang sama dari catatan masjid. Bila Anda mengirim Konfirmasi Donasi: nominal, tanggal, bukti transfer, dan catatan. Bila Anda mengirim pesan lewat <a href="{{ route('kontak') }}" wire:navigate class="{{ $tautanInline }}">halaman Kontak</a>: nama, kontak, dan isi pesan. Untuk menjaga keamanan sesi masuk, server mencatat alamat IP dan jenis peramban.
            </p>
        </section>

        <section aria-labelledby="privasi-untuk-apa" class="space-y-3 py-6">
            <h2 id="privasi-untuk-apa" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Untuk apa
            </h2>
            <p class="leading-relaxed text-neutral-700 [overflow-wrap:anywhere]">
                Mengenali dan menghubungi jamaah, mencocokkan donasi, membalas pesan, dan menyusun laporan masjid. Laporan keuangan yang tampil untuk umum tidak memuat nama donatur.
            </p>
        </section>

        <section aria-labelledby="privasi-siapa-melihat" class="space-y-3 py-6">
            <h2 id="privasi-siapa-melihat" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Siapa yang bisa melihat
            </h2>
            <p class="leading-relaxed text-neutral-700 [overflow-wrap:anywhere]">
                Hanya pengurus yang diberi tugas terkait. Kami tidak menjual atau membagikan data Anda kepada pihak lain. Website ini berjalan di layanan hosting, dan masuk memakai layanan Google.
            </p>
        </section>

        <section aria-labelledby="privasi-berapa-lama" class="space-y-3 py-6">
            <h2 id="privasi-berapa-lama" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Berapa lama
            </h2>
            <p class="leading-relaxed text-neutral-700 [overflow-wrap:anywhere]">
                Pesan kontak dihapus otomatis sesudah 1 tahun. Data Diri disimpan selama Anda tercatat sebagai jamaah. Catatan keuangan, termasuk bukti donasi, disimpan sebagai arsip masjid.
            </p>
        </section>

        <section aria-labelledby="privasi-cookie" class="space-y-3 py-6">
            <h2 id="privasi-cookie" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Cookie
            </h2>
            <p class="leading-relaxed text-neutral-700 [overflow-wrap:anywhere]">
                Kami hanya memakai cookie yang diperlukan agar Anda tetap masuk dan formulir aman, tanpa iklan dan pelacak. Pilihan tampilan terang atau gelap disimpan di peramban Anda.
            </p>
        </section>

        <section aria-labelledby="privasi-album-foto" class="space-y-3 py-6">
            <h2 id="privasi-album-foto" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Album foto
            </h2>
            <p class="leading-relaxed text-neutral-700 [overflow-wrap:anywhere]">
                Tautan album di Galeri membuka Google Photos atau Google Drive, yang punya kebijakan privasi sendiri. Bila ada foto Anda yang ingin diturunkan, sampaikan lewat <a href="{{ route('kontak') }}" wire:navigate class="{{ $tautanInline }}">halaman Kontak</a>.
            </p>
        </section>

        <section aria-labelledby="privasi-hak-anda" class="space-y-3 py-6">
            <h2 id="privasi-hak-anda" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Hak Anda
            </h2>
            <p class="leading-relaxed text-neutral-700 [overflow-wrap:anywhere]">
                Anda bisa melihat dan mengubah Data Diri di halaman <a href="{{ route('akun') }}" wire:navigate class="{{ $tautanInline }}">Akun Saya</a>. Untuk meminta data dihapus, hubungi kami lewat <a href="{{ route('kontak') }}" wire:navigate class="{{ $tautanInline }}">halaman Kontak</a>.
            </p>
        </section>
    </div>
</article>

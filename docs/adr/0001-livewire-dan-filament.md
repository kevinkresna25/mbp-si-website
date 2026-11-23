# Livewire 4 untuk halaman publik, Filament 5 untuk panel pengurus

Produksi di Hostinger Premium tidak punya Node.js, sehingga Inertia + Vue tidak bisa SSR dan halaman publik
akan kosong sebelum JavaScript jalan (buruk untuk SEO dan HP jamaah). Livewire 4 merender di server dan
`wire:navigate` memberi navigasi tanpa reload penuh. Panel pengurus yang mirip ERP memakai Filament 5
(dibangun di atas Livewire 4) supaya tabel, form, filter, dan hak akses tidak ditulis sendiri. Satu bahasa
(PHP/Blade), satu Tailwind (4).

## Considered Options

- Inertia + Vue: rasa SPA paling kuat, tetapi SSR butuh proses Node di server (dokumentasi Inertia v3).

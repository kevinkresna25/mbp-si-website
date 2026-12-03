import atapSujud from './atap-sujud.js';
import bagikan from './bagikan.js';
import jadwalSholat from './jadwal-sholat.js';
import { mulaiLantai } from './lantai.js';
import tabKegiatan from './tab-kegiatan.js';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('atapSujud', atapSujud);
    window.Alpine.data('bagikan', bagikan);
    window.Alpine.data('jadwalSholat', jadwalSholat);
    window.Alpine.data('tabKegiatan', tabKegiatan);
});

// Tema: tanpa nilai tersimpan = ikut perangkat; 'light' / 'dark' = pilihan jamaah di perangkat ini.
const KUNCI_TEMA = 'color-scheme';
const sistemGelap = window.matchMedia('(prefers-color-scheme: dark)');

function bacaTema() {
    try {
        return localStorage.getItem(KUNCI_TEMA);
    } catch {
        return null;
    }
}

function terapkanTema(tersimpan = bacaTema()) {
    const meta = document.querySelector('meta[name="color-scheme"]');
    if (meta) meta.content = tersimpan ?? 'light dark';
}

document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-ganti-tema]')) return;

    const tampil = bacaTema() ?? (sistemGelap.matches ? 'dark' : 'light');
    const tujuan = tampil === 'dark' ? 'light' : 'dark';
    const sistem = sistemGelap.matches ? 'dark' : 'light';
    const simpan = tujuan === sistem ? null : tujuan;

    try {
        if (simpan) localStorage.setItem(KUNCI_TEMA, simpan);
        else localStorage.removeItem(KUNCI_TEMA);
    } catch {
        // Penyimpanan diblokir: tema tetap berganti untuk halaman ini.
    }

    terapkanTema(simpan);
});

window.addEventListener('storage', (event) => {
    if (event.key === KUNCI_TEMA) terapkanTema();
});

let hentikanLantai = mulaiLantai(window);

// wire:navigate menukar isi <head>; terapkan lagi pilihan tema dan lantai sesudah tiap navigasi.
document.addEventListener('livewire:navigated', () => {
    terapkanTema();
    hentikanLantai();
    hentikanLantai = mulaiLantai(window);
});

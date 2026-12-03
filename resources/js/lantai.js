import { menit, tinggiMatahari, waktuWib, warnaLangit, warnaLantai } from './langit.js';

const KUNCI_WAJIB = ['subuh', 'terbit', 'zuhur', 'maghrib', 'isya'];

function parseJam(teks) {
    if (!teks) return null;
    const cocok = /^(\d{1,2}):(\d{2})$/.exec(teks.trim());
    if (!cocok) return null;

    const jam = Number(cocok[1]);
    const m = Number(cocok[2]);
    if (jam < 0 || jam > 23 || m < 0 || m > 59) return null;

    return jam * 60 + m;
}

function jadwalSah(jadwal) {
    if (!jadwal || typeof jadwal !== 'object') return false;

    return KUNCI_WAJIB.every((kunci) => typeof jadwal[kunci] === 'string' && parseJam(jadwal[kunci]) !== null);
}

/** Hitung warna lantai mode terang untuk jadwal harian dan menit sejak 00:00 WIB. */
export function warnaLantaiPada(jadwal, n) {
    const alt = tinggiMatahari(n, jadwal);
    const pagi = n < menit(jadwal.zuhur);
    return warnaLantai(alt, warnaLangit(alt, pagi));
}

/** Pasang variabel CSS --lantai pada akar dokumen, opsional tanpa transisi pada muatan pertama. */
export function pasangLantai(doc, jadwal, n, { tanpaTransisi = false } = {}) {
    const root = doc?.documentElement;
    if (!root?.style) return;

    const warna = warnaLantaiPada(jadwal, n);
    if (!tanpaTransisi) {
        root.style.setProperty('--lantai', warna);
        return;
    }

    const transisiSemula = root.style.transition ?? '';
    root.style.transition = 'none';
    root.style.setProperty('--lantai', warna);
    void root.offsetHeight;
    root.style.transition = transisiSemula;
}

/** Mulai pembaruan warna lantai dari data-jadwal pada body untuk halaman publik selain Beranda. */
export function mulaiLantai(win = globalThis.window) {
    const doc = win?.document;
    if (!doc?.body) return () => {};
    if (doc.querySelector?.('[x-data^="atapSujud"]')) return () => {};

    const mentah = doc.body.getAttribute?.('data-jadwal') ?? doc.body.dataset?.jadwal ?? '';
    if (!mentah) return () => {};

    let jadwal;
    try {
        jadwal = JSON.parse(mentah);
    } catch {
        return () => {};
    }
    if (!jadwalSah(jadwal)) return () => {};

    const params = new URLSearchParams(win.location?.search ?? '');
    const jamUji = parseJam(params.get('jam'));
    const menitSekarang = () => {
        if (jamUji !== null) return jamUji;
        const w = waktuWib(new Date());
        return w.jam * 60 + w.menit;
    };

    pasangLantai(doc, jadwal, menitSekarang(), { tanpaTransisi: true });

    if (jamUji !== null) {
        return () => {};
    }

    const pasangInterval = typeof win.setInterval === 'function' ? win.setInterval.bind(win) : setInterval;
    const hapusInterval = typeof win.clearInterval === 'function' ? win.clearInterval.bind(win) : clearInterval;
    const id = pasangInterval(() => {
        pasangLantai(doc, jadwal, menitSekarang());
    }, 60_000);

    return () => {
        hapusInterval(id);
    };
}

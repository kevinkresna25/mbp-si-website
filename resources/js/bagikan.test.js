import assert from 'node:assert/strict';
import test from 'node:test';
import bagikan, { bagikanTautan, urlWhatsapp } from './bagikan.js';

const CONTOH = {
    judul: 'Kajian Ahad Pagi',
    teks: "Kajian Ahad Pagi — Ahad, 6 Desember 2026 · ba'da Subuh, Masjid Bukit Palma",
    url: 'https://masjid.test/events/kajian-ahad-pagi',
};

function buatTombol() {
    const pendengar = new Map();

    return {
        addEventListener(jenis, fn) {
            if (!pendengar.has(jenis)) pendengar.set(jenis, new Set());
            pendengar.get(jenis).add(fn);
        },
        removeEventListener(jenis, fn) {
            pendengar.get(jenis)?.delete(fn);
        },
        click() {
            const daftar = pendengar.get('click');
            if (!daftar) return;
            for (const fn of [...daftar]) {
                fn({ type: 'click', target: this, currentTarget: this });
            }
        },
        jumlahPendengar(jenis) {
            return pendengar.get(jenis)?.size ?? 0;
        },
    };
}

async function denganLingkungan({ nav, href = CONTOH.url } = {}, jalankan) {
    const windowSebelum = Object.getOwnPropertyDescriptor(globalThis, 'window');
    const navigatorSebelum = Object.getOwnPropertyDescriptor(globalThis, 'navigator');

    const panggilanOpen = [];
    const win = {
        location: { href },
        open(url, target, fitur) {
            panggilanOpen.push({ url, target, fitur });
        },
    };

    Object.defineProperty(globalThis, 'window', {
        value: win,
        configurable: true,
        writable: true,
    });
    Object.defineProperty(globalThis, 'navigator', {
        value: nav,
        configurable: true,
        writable: true,
    });

    try {
        return await jalankan({ win, panggilanOpen });
    } finally {
        if (windowSebelum) Object.defineProperty(globalThis, 'window', windowSebelum);
        else delete globalThis.window;

        if (navigatorSebelum) Object.defineProperty(globalThis, 'navigator', navigatorSebelum);
        else delete globalThis.navigator;
    }
}

test('urlWhatsapp menyusun tautan wa.me dari teks dan url dipisah baris baru', () => {
    assert.equal(
        urlWhatsapp(CONTOH.teks, CONTOH.url),
        'https://wa.me/?text=' + encodeURIComponent(CONTOH.teks + '\n' + CONTOH.url),
    );
    assert.equal(
        urlWhatsapp('', CONTOH.url),
        'https://wa.me/?text=' + encodeURIComponent(CONTOH.url),
    );
});

test('bagikanTautan memanggil navigator.share dengan title, text, dan url tanpa membuka WhatsApp', async () => {
    const panggilanShare = [];
    let konteksShare = null;
    const nav = {
        async share(muatan) {
            konteksShare = this;
            panggilanShare.push(muatan);
        },
    };
    const panggilanOpen = [];
    const win = {
        location: { href: CONTOH.url },
        open(url, target, fitur) {
            panggilanOpen.push({ url, target, fitur });
        },
    };

    const hasil = await bagikanTautan(CONTOH, { nav, win });

    assert.equal(hasil, 'share');
    assert.equal(konteksShare, nav);
    assert.deepEqual(panggilanShare, [
        {
            title: CONTOH.judul,
            text: CONTOH.teks,
            url: CONTOH.url,
        },
    ]);
    assert.equal(panggilanOpen.length, 0);
});

test('bagikanTautan mengabaikan AbortError dari navigator.share tanpa membuka WhatsApp', async () => {
    const panggilanShare = [];
    const nav = {
        async share(muatan) {
            panggilanShare.push(muatan);
            const batal = new Error('Pengguna membatalkan berbagi');
            batal.name = 'AbortError';
            throw batal;
        },
    };
    const panggilanOpen = [];
    const win = {
        location: { href: CONTOH.url },
        open(url, target, fitur) {
            panggilanOpen.push({ url, target, fitur });
        },
    };

    const hasil = await bagikanTautan(CONTOH, { nav, win });

    assert.equal(hasil, 'batal');
    assert.equal(panggilanShare.length, 1);
    assert.equal(panggilanOpen.length, 0);
});

test('bagikanTautan jatuh ke WhatsApp saat navigator.share gagal selain AbortError', async () => {
    const nav = {
        async share() {
            const gagal = new Error('Berbagi tidak diizinkan');
            gagal.name = 'NotAllowedError';
            throw gagal;
        },
    };
    const panggilanOpen = [];
    const win = {
        location: { href: CONTOH.url },
        open(url, target, fitur) {
            panggilanOpen.push({ url, target, fitur });
        },
    };

    const hasil = await bagikanTautan(CONTOH, { nav, win });

    assert.equal(hasil, 'whatsapp');
    assert.deepEqual(panggilanOpen, [
        {
            url: 'https://wa.me/?text=' + encodeURIComponent(CONTOH.teks + '\n' + CONTOH.url),
            target: '_blank',
            fitur: 'noopener',
        },
    ]);
});

test('bagikanTautan membuka WhatsApp dengan _blank dan noopener bila navigator.share tidak ada', async () => {
    const panggilanOpen = [];
    const win = {
        location: { href: CONTOH.url },
        open(url, target, fitur) {
            panggilanOpen.push({ url, target, fitur });
        },
    };

    const hasil = await bagikanTautan(CONTOH, { nav: {}, win });

    assert.equal(hasil, 'whatsapp');
    assert.deepEqual(panggilanOpen, [
        {
            url: 'https://wa.me/?text=' + encodeURIComponent(CONTOH.teks + '\n' + CONTOH.url),
            target: '_blank',
            fitur: 'noopener',
        },
    ]);
});

test('komponen Alpine bagikan memanggil navigator.share saat tombol diklik, menolak klik ganda saat berbagi, dan melepas pendengar di destroy', async () => {
    const panggilanShare = [];
    let selesaikanShare = null;
    const nav = {
        share(muatan) {
            panggilanShare.push(muatan);
            return new Promise((resolve) => {
                selesaikanShare = resolve;
            });
        },
    };

    await denganLingkungan({ nav }, async ({ panggilanOpen }) => {
        const tombol = buatTombol();
        const komponen = bagikan(CONTOH);
        komponen.$el = tombol;
        komponen.init();

        assert.equal(tombol.jumlahPendengar('click'), 1);

        tombol.click();
        tombol.click();

        assert.equal(panggilanShare.length, 1);
        assert.deepEqual(panggilanShare[0], {
            title: CONTOH.judul,
            text: CONTOH.teks,
            url: CONTOH.url,
        });
        assert.equal(panggilanOpen.length, 0);

        selesaikanShare();
        await new Promise((resolve) => setTimeout(resolve, 0));

        komponen.destroy();
        assert.equal(tombol.jumlahPendengar('click'), 0);

        tombol.click();
        assert.equal(panggilanShare.length, 1);
    });
});

test('komponen Alpine bagikan membuka WhatsApp saat tombol diklik tanpa navigator.share', async () => {
    await denganLingkungan({ nav: {} }, async ({ panggilanOpen }) => {
        const tombol = buatTombol();
        const komponen = bagikan(CONTOH);
        komponen.$el = tombol;
        komponen.init();

        tombol.click();
        await new Promise((resolve) => setTimeout(resolve, 0));

        assert.deepEqual(panggilanOpen, [
            {
                url: 'https://wa.me/?text=' + encodeURIComponent(CONTOH.teks + '\n' + CONTOH.url),
                target: '_blank',
                fitur: 'noopener',
            },
        ]);

        komponen.destroy();
    });
});

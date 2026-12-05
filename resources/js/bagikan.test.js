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

const CONTOH_KABAR = {
    judul: 'Pembangunan Menara Masjid',
    teks: 'Kabar Masjid Bukit Palma: Pembangunan Menara Masjid',
    url: 'https://masjid.test/news/pembangunan-menara-masjid',
    cadangan: 'salin',
};

function buatWadah(tombolBagikan) {
    const wadah = buatTombol();
    const spanStatus = buatTombol();

    return {
        wadah: {
            ...wadah,
            querySelector(selektor) {
                return selektor === '[data-bagikan]' ? tombolBagikan : null;
            },
        },
        spanStatus: {
            ...spanStatus,
            click() {
                spanStatus.click();
                wadah.click();
            },
        },
    };
}

test('bagikanTautan dengan cadangan salin menyalin url lewat clipboard saat navigator.share tidak ada', async () => {
    const panggilanSalin = [];
    let konteksClipboard = null;
    const nav = {
        clipboard: {
            async writeText(teks) {
                konteksClipboard = this;
                panggilanSalin.push(teks);
            },
        },
    };
    const panggilanOpen = [];
    const win = {
        location: { href: CONTOH_KABAR.url },
        open(url, target, fitur) {
            panggilanOpen.push({ url, target, fitur });
        },
    };

    const hasil = await bagikanTautan(CONTOH_KABAR, { nav, win });

    assert.equal(hasil, 'salin');
    assert.equal(konteksClipboard, nav.clipboard);
    assert.deepEqual(panggilanSalin, [CONTOH_KABAR.url]);
    assert.equal(panggilanOpen.length, 0);
});

test('bagikanTautan dengan cadangan salin mengembalikan gagal tanpa membuka WhatsApp bila clipboard tidak tersedia', async () => {
    const panggilanOpen = [];
    const win = {
        location: { href: CONTOH_KABAR.url },
        open(url, target, fitur) {
            panggilanOpen.push({ url, target, fitur });
        },
    };

    const hasil = await bagikanTautan(CONTOH_KABAR, { nav: {}, win });

    assert.equal(hasil, 'gagal');
    assert.equal(panggilanOpen.length, 0);
});

test('bagikanTautan dengan cadangan salin mengembalikan gagal tanpa membuka WhatsApp bila clipboard.writeText gagal', async () => {
    const nav = {
        clipboard: {
            async writeText() {
                throw new Error('Izin papan klip ditolak');
            },
        },
    };
    const panggilanOpen = [];
    const win = {
        location: { href: CONTOH_KABAR.url },
        open(url, target, fitur) {
            panggilanOpen.push({ url, target, fitur });
        },
    };

    const hasil = await bagikanTautan(CONTOH_KABAR, { nav, win });

    assert.equal(hasil, 'gagal');
    assert.equal(panggilanOpen.length, 0);
});

test('bagikanTautan dengan cadangan salin tetap memakai navigator.share bila tersedia', async () => {
    const panggilanShare = [];
    const panggilanSalin = [];
    const nav = {
        async share(muatan) {
            panggilanShare.push(muatan);
        },
        clipboard: {
            async writeText(teks) {
                panggilanSalin.push(teks);
            },
        },
    };
    const panggilanOpen = [];
    const win = {
        location: { href: CONTOH_KABAR.url },
        open(url, target, fitur) {
            panggilanOpen.push({ url, target, fitur });
        },
    };

    const hasil = await bagikanTautan(CONTOH_KABAR, { nav, win });

    assert.equal(hasil, 'share');
    assert.deepEqual(panggilanShare, [
        {
            title: CONTOH_KABAR.judul,
            text: CONTOH_KABAR.teks,
            url: CONTOH_KABAR.url,
        },
    ]);
    assert.equal(panggilanSalin.length, 0);
    assert.equal(panggilanOpen.length, 0);
});

test('bagikanTautan dengan cadangan salin mengembalikan batal pada AbortError tanpa menyalin', async () => {
    const panggilanSalin = [];
    const nav = {
        async share() {
            const batal = new Error('Pengguna membatalkan berbagi');
            batal.name = 'AbortError';
            throw batal;
        },
        clipboard: {
            async writeText(teks) {
                panggilanSalin.push(teks);
            },
        },
    };
    const panggilanOpen = [];
    const win = {
        location: { href: CONTOH_KABAR.url },
        open(url, target, fitur) {
            panggilanOpen.push({ url, target, fitur });
        },
    };

    const hasil = await bagikanTautan(CONTOH_KABAR, { nav, win });

    assert.equal(hasil, 'batal');
    assert.equal(panggilanSalin.length, 0);
    assert.equal(panggilanOpen.length, 0);
});

test('bagikanTautan dengan cadangan salin jatuh ke salin saat navigator.share gagal selain AbortError', async () => {
    const panggilanSalin = [];
    const nav = {
        async share() {
            const gagal = new Error('Berbagi tidak diizinkan');
            gagal.name = 'NotAllowedError';
            throw gagal;
        },
        clipboard: {
            async writeText(teks) {
                panggilanSalin.push(teks);
            },
        },
    };
    const panggilanOpen = [];
    const win = {
        location: { href: CONTOH_KABAR.url },
        open(url, target, fitur) {
            panggilanOpen.push({ url, target, fitur });
        },
    };

    const hasil = await bagikanTautan(CONTOH_KABAR, { nav, win });

    assert.equal(hasil, 'salin');
    assert.deepEqual(panggilanSalin, [CONTOH_KABAR.url]);
    assert.equal(panggilanOpen.length, 0);
});

test('komponen Alpine bagikan memasang dan melepas pendengar klik pada anak data-bagikan atau elemen sendiri', async () => {
    const panggilanSalin = [];
    const navSalin = {
        clipboard: {
            async writeText(teks) {
                panggilanSalin.push(teks);
            },
        },
    };

    await denganLingkungan({ nav: navSalin, href: CONTOH_KABAR.url }, async ({ panggilanOpen }) => {
        const tombolBagikan = buatTombol();
        const { wadah, spanStatus } = buatWadah(tombolBagikan);
        const komponen = bagikan(CONTOH_KABAR);
        komponen.$el = wadah;
        komponen.init();

        assert.equal(tombolBagikan.jumlahPendengar('click'), 1);
        assert.equal(wadah.jumlahPendengar('click'), 0);

        spanStatus.click();
        wadah.click();
        await new Promise((resolve) => setTimeout(resolve, 0));

        assert.equal(panggilanSalin.length, 0);
        assert.equal(komponen.status, '');

        tombolBagikan.click();
        await new Promise((resolve) => setTimeout(resolve, 0));

        assert.deepEqual(panggilanSalin, [CONTOH_KABAR.url]);
        assert.equal(komponen.status, 'Tautan disalin.');
        assert.equal(panggilanOpen.length, 0);

        komponen.destroy();
        assert.equal(tombolBagikan.jumlahPendengar('click'), 0);

        tombolBagikan.click();
        await new Promise((resolve) => setTimeout(resolve, 0));
        assert.equal(panggilanSalin.length, 1);
    });

    await denganLingkungan({ nav: {} }, async ({ panggilanOpen }) => {
        const tombolKegiatan = {
            ...buatTombol(),
            querySelector() {
                return null;
            },
        };
        const komponen = bagikan(CONTOH);
        komponen.$el = tombolKegiatan;
        komponen.init();

        assert.equal(tombolKegiatan.jumlahPendengar('click'), 1);

        tombolKegiatan.click();
        await new Promise((resolve) => setTimeout(resolve, 0));

        assert.equal(panggilanOpen.length, 1);

        komponen.destroy();
        assert.equal(tombolKegiatan.jumlahPendengar('click'), 0);

        tombolKegiatan.click();
        await new Promise((resolve) => setTimeout(resolve, 0));
        assert.equal(panggilanOpen.length, 1);
    });
});

test('komponen Alpine bagikan mengatur status sesuai hasil salin, gagal, share, batal, dan menolak klik ganda saat berbagi', async () => {
    const panggilanSalin = [];
    let selesaikanSalin = null;
    const navSalinTertunda = {
        clipboard: {
            writeText(teks) {
                panggilanSalin.push(teks);
                return new Promise((resolve) => {
                    selesaikanSalin = resolve;
                });
            },
        },
    };

    await denganLingkungan({ nav: navSalinTertunda, href: CONTOH_KABAR.url }, async () => {
        const komponen = bagikan(CONTOH_KABAR);
        assert.equal(komponen.status, '');

        const pertama = komponen.kirim();
        const kedua = await komponen.kirim();

        assert.equal(kedua, null);
        assert.equal(panggilanSalin.length, 1);

        selesaikanSalin();
        assert.equal(await pertama, 'salin');
        assert.equal(komponen.status, 'Tautan disalin.');
    });

    await denganLingkungan({ nav: {}, href: CONTOH_KABAR.url }, async () => {
        const komponen = bagikan(CONTOH_KABAR);
        assert.equal(komponen.status, '');

        assert.equal(await komponen.kirim(), 'gagal');
        assert.equal(komponen.status, 'Salin alamat dari bilah alamat.');
    });

    await denganLingkungan(
        {
            nav: {
                async share() {},
            },
            href: CONTOH_KABAR.url,
        },
        async () => {
            const komponen = bagikan(CONTOH_KABAR);
            komponen.status = 'Tautan disalin.';

            assert.equal(await komponen.kirim(), 'share');
            assert.equal(komponen.status, '');
        },
    );

    await denganLingkungan(
        {
            nav: {
                async share() {
                    const batal = new Error('Pengguna membatalkan berbagi');
                    batal.name = 'AbortError';
                    throw batal;
                },
            },
            href: CONTOH_KABAR.url,
        },
        async () => {
            const komponen = bagikan(CONTOH_KABAR);
            komponen.status = 'Tautan disalin.';

            assert.equal(await komponen.kirim(), 'batal');
            assert.equal(komponen.status, '');
        },
    );
});

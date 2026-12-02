import assert from 'node:assert/strict';
import test from 'node:test';
import atapSujud from './atap-sujud.js';
import { waktuWib } from './langit.js';

const JADWAL = {
    subuh: '03:52',
    terbit: '05:10',
    zuhur: '11:21',
    asar: '14:46',
    maghrib: '17:49',
    isya: '19:03',
};

function denganWindow(windowPalsu, jalankan) {
    const sebelum = Object.getOwnPropertyDescriptor(globalThis, 'window');
    Object.defineProperty(globalThis, 'window', {
        value: windowPalsu,
        configurable: true,
        writable: true,
    });

    try {
        jalankan();
    } finally {
        if (sebelum) Object.defineProperty(globalThis, 'window', sebelum);
        else delete globalThis.window;
    }
}

test('perbarui memuat ulang halaman saat tanggal WIB berganti tanpa Livewire.navigate', () => {
    let jumlahReload = 0;

    denganWindow(
        {
            location: {
                href: 'https://masjid.test/',
                reload() {
                    jumlahReload += 1;
                },
            },
        },
        () => {
            const komponen = atapSujud({
                jadwal: JADWAL,
                subuhBesok: '03:52',
                jumat: false,
                tanggal: '2000-01-01',
            });

            komponen.perbarui();
            komponen.perbarui();
        },
    );

    assert.equal(jumlahReload, 1);
});

test('perbarui memakai Livewire.navigate saat tanggal WIB berganti dan Livewire tersedia', () => {
    const tujuan = [];
    let jumlahReload = 0;

    denganWindow(
        {
            location: {
                href: 'https://masjid.test/',
                reload() {
                    jumlahReload += 1;
                },
            },
            Livewire: {
                navigate(url) {
                    tujuan.push(url);
                },
            },
        },
        () => {
            const komponen = atapSujud({
                jadwal: JADWAL,
                subuhBesok: '03:52',
                jumat: false,
                tanggal: '2000-01-01',
            });

            komponen.perbarui();
            komponen.perbarui();
        },
    );

    assert.deepEqual(tujuan, ['https://masjid.test/']);
    assert.equal(jumlahReload, 0);
});

function buatElemen(tag, anakAwal = []) {
    const kelas = new Set();
    const atribut = new Map();
    const gaya = {
        setProperty(kunci, nilai) {
            this[kunci] = nilai;
        },
    };

    return {
        tagName: tag.toUpperCase(),
        childNodes: [...anakAwal],
        classList: {
            add(nama) {
                kelas.add(nama);
            },
            remove(nama) {
                kelas.delete(nama);
            },
            contains(nama) {
                return kelas.has(nama);
            },
            toggle(nama, aktif) {
                if (aktif) kelas.add(nama);
                else kelas.delete(nama);
            },
        },
        style: gaya,
        setAttribute(kunci, nilai) {
            atribut.set(kunci, String(nilai));
        },
        getAttribute(kunci) {
            return atribut.get(kunci) ?? null;
        },
        removeAttribute(kunci) {
            atribut.delete(kunci);
        },
        append(...nodes) {
            this.childNodes.push(...nodes);
        },
        prepend(...nodes) {
            this.childNodes.unshift(...nodes);
        },
        replaceChildren(...nodes) {
            this.childNodes = [...nodes];
        },
        remove() {},
        querySelector(selektor) {
            if (selektor === 'b') {
                return this.childNodes.find((n) => n.tagName === 'B') ?? null;
            }
            if (selektor === ':scope > svg') {
                return this.childNodes.find((n) => n.tagName === 'SVG') ?? null;
            }
            return null;
        },
        get textContent() {
            return this.childNodes.map((n) => n.textContent ?? '').join('');
        },
        set textContent(nilai) {
            this.childNodes = [{ nodeType: 3, textContent: String(nilai) }];
        },
    };
}

function denganDom(search, jalankan) {
    const windowSebelum = Object.getOwnPropertyDescriptor(globalThis, 'window');
    const documentSebelum = Object.getOwnPropertyDescriptor(globalThis, 'document');

    Object.defineProperty(globalThis, 'window', {
        value: {
            location: {
                href: `https://masjid.test/${search}`,
                search,
                reload() {},
            },
        },
        configurable: true,
        writable: true,
    });

    Object.defineProperty(globalThis, 'document', {
        value: {
            createElement(tag) {
                return buatElemen(tag);
            },
            createElementNS(_ns, tag) {
                const svgEl = buatElemen(tag);
                svgEl.getTotalLength = () => 1200;
                svgEl.getPointAtLength = (len) => ({ x: len, y: 100 });
                return svgEl;
            },
            createTextNode(teks) {
                return { nodeType: 3, textContent: String(teks) };
            },
        },
        configurable: true,
        writable: true,
    });

    try {
        jalankan();
    } finally {
        if (windowSebelum) Object.defineProperty(globalThis, 'window', windowSebelum);
        else delete globalThis.window;

        if (documentSebelum) Object.defineProperty(globalThis, 'document', documentSebelum);
        else delete globalThis.document;
    }
}

function jalankanBeranda({ search, jumat, tanggal = '2026-12-02' }) {
    const namaAwal = [
        ['Subuh', JADWAL.subuh],
        [jumat ? 'Jumat' : 'Zuhur', JADWAL.zuhur],
        ['Asar', JADWAL.asar],
        ['Maghrib', JADWAL.maghrib],
        ['Isya', JADWAL.isya],
    ];
    const daftar = namaAwal.map(([nama, jam]) => {
        const b = buatElemen('b');
        b.textContent = jam;
        return buatElemen('li', [{ nodeType: 3, textContent: `${nama} ` }, b]);
    });
    const atap = buatElemen('div');
    atap.clientWidth = 1200;
    atap.clientHeight = 320;
    atap.querySelectorAll = (selektor) => (selektor === '.lima-waktu > li' ? daftar : []);

    const refs = {
        jam: buatElemen('time'),
        detik: buatElemen('small'),
        nama: buatElemen('span'),
        sisa: buatElemen('span'),
        atap,
    };

    const el = buatElemen('div');
    let hasil = null;

    denganDom(search, () => {
        const komponen = atapSujud({
            jadwal: JADWAL,
            subuhBesok: '03:52',
            jumat,
            tanggal,
        });
        komponen.$el = el;
        komponen.$refs = refs;

        try {
            komponen.init();
            hasil = {
                namaMenuju: refs.nama.textContent,
                daftar,
                teksKedua: daftar[1].textContent,
                jamKedua: daftar[1].querySelector('b')?.textContent ?? null,
            };
        } finally {
            komponen.destroy();
        }
    });

    return hasil;
}

test('parameter ?hari=5 mengubah label Menuju dan daftar lima waktu menjadi Jumat', () => {
    const hasil = jalankanBeranda({ search: '?jam=10:00&hari=5', jumat: false });

    assert.equal(hasil.namaMenuju, 'Menuju Jumat');
    assert.equal(hasil.teksKedua, 'Jumat 11:21');
    assert.equal(hasil.jamKedua, '11:21');
});

test('parameter ?hari=0 sampai 4 dan 6 mengubah Jumat menjadi Zuhur', () => {
    for (const hari of [0, 1, 2, 3, 4, 6]) {
        const hasil = jalankanBeranda({ search: `?jam=10:00&hari=${hari}`, jumat: true });

        assert.equal(hasil.namaMenuju, 'Menuju Zuhur', `hari=${hari} harus memakai Zuhur`);
        assert.equal(hasil.teksKedua, 'Zuhur 11:21', `hari=${hari} harus memperbarui daftar ke Zuhur`);
        assert.equal(hasil.jamKedua, '11:21', `hari=${hari} harus mempertahankan jam di elemen <b>`);
    }
});

test('parameter ?hari tidak valid diabaikan dan mengikuti data.jumat', () => {
    for (const nilai of ['', '7', '-1', 'abc', '5.5', '05']) {
        const saatJumat = jalankanBeranda({ search: `?jam=10:00&hari=${nilai}`, jumat: true });
        assert.equal(saatJumat.namaMenuju, 'Menuju Jumat', `hari=${nilai} tidak boleh menimpa data.jumat=true`);
        assert.equal(saatJumat.teksKedua, 'Jumat 11:21');

        const bukanJumat = jalankanBeranda({ search: `?jam=10:00&hari=${nilai}`, jumat: false });
        assert.equal(bukanJumat.namaMenuju, 'Menuju Zuhur', `hari=${nilai} tidak boleh menimpa data.jumat=false`);
        assert.equal(bukanJumat.teksKedua, 'Zuhur 11:21');
    }
});

test('parameter ?hari=5 tetap berlaku pada daftar lima waktu tanpa parameter ?jam', () => {
    const hasil = jalankanBeranda({
        search: '?hari=5',
        jumat: false,
        tanggal: waktuWib(new Date()).tanggal,
    });

    assert.equal(hasil.teksKedua, 'Jumat 11:21');
    assert.equal(hasil.jamKedua, '11:21');
});

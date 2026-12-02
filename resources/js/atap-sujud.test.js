import assert from 'node:assert/strict';
import test from 'node:test';
import atapSujud from './atap-sujud.js';
import { menit, pilihTeks, tinggiMatahari, waktuWib, warnaLangit, warnaLantai } from './langit.js';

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
        removeProperty(kunci) {
            const nilaiLama = this[kunci] ?? '';
            delete this[kunci];
            return nilaiLama;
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

function denganDom(search, jalankan, { titikGaris = (len) => ({ x: len, y: 100 }) } = {}) {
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
            documentElement: buatElemen('html'),
            createElement(tag) {
                return buatElemen(tag);
            },
            createElementNS(_ns, tag) {
                const svgEl = buatElemen(tag);
                svgEl.getTotalLength = () => 1200;
                svgEl.getPointAtLength = titikGaris;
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

function jalankanBeranda({
    search,
    jumat,
    tanggal = '2026-12-02',
    lebarAtap = 1200,
    tinggiAtap = 320,
    ukurLabel = null,
    titikGaris = undefined,
}) {
    const namaAwal = [
        ['Subuh', JADWAL.subuh],
        [jumat ? 'Jumat' : 'Zuhur', JADWAL.zuhur],
        ['Asar', JADWAL.asar],
        ['Maghrib', JADWAL.maghrib],
        ['Isya', JADWAL.isya],
    ];
    const daftar = namaAwal.map(([nama, jam], i) => {
        const b = buatElemen('b');
        b.textContent = jam;
        const item = buatElemen('li', [{ nodeType: 3, textContent: `${nama} ` }, b]);
        if (ukurLabel) {
            Object.defineProperty(item, 'offsetWidth', {
                get: () => ukurLabel(item, i),
                configurable: true,
            });
        }
        return item;
    });
    const atap = buatElemen('div');
    atap.clientWidth = lebarAtap;
    atap.clientHeight = tinggiAtap;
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

    denganDom(
        search,
        () => {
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
                    gayaLangit: el.style,
                    lantaiSaatAktif: document.documentElement.style['--lantai'],
                };
            } finally {
                komponen.destroy();
                if (hasil) {
                    hasil.lantaiSesudahDestroy = document.documentElement.style['--lantai'];
                }
            }
        },
        titikGaris ? { titikGaris } : undefined,
    );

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

test('gambar menjepit posisi titik pertama di layar 320px sesudah kelas berikut terpasang', () => {
    const hasil = jalankanBeranda({
        search: '?jam=20:00',
        jumat: false,
        lebarAtap: 320,
        tinggiAtap: 200,
        ukurLabel: (item) => (item.classList.contains('berikut') ? 64 : 44),
        titikGaris: (len) => ({ x: len, y: 200 - len * 0.25 }),
    });

    const subuh = hasil.daftar[0];
    assert.equal(subuh.classList.contains('berikut'), true);
    assert.equal(subuh.getAttribute('aria-current'), 'time');

    const kiri = Number.parseFloat(subuh.style.left);
    const atas = Number.parseFloat(subuh.style.top);
    assert.ok(Math.abs(kiri - 36) < 0.01, `left Subuh diharapkan ~36px, didapat ${subuh.style.left}`);
    assert.ok(Math.abs(atas - 191) < 0.01, `top Subuh diharapkan mengikuti titik garis di x=36 (~191px), didapat ${subuh.style.top}`);
});

test('gambar menjepit posisi titik terakhir di tepi kanan layar sempit', () => {
    const hasil = jalankanBeranda({
        search: '?jam=18:30',
        jumat: false,
        lebarAtap: 320,
        tinggiAtap: 200,
        ukurLabel: (item) => (item.classList.contains('berikut') ? 110 : 44),
        titikGaris: (len) => ({ x: len, y: 200 - len * 0.25 }),
    });

    const isya = hasil.daftar[4];
    assert.equal(isya.classList.contains('berikut'), true);

    const kiri = Number.parseFloat(isya.style.left);
    const atas = Number.parseFloat(isya.style.top);
    assert.ok(Math.abs(kiri - 261) < 0.01, `left Isya diharapkan ~261px, didapat ${isya.style.left}`);
    assert.ok(Math.abs(atas - 134.75) < 0.01, `top Isya diharapkan mengikuti titik garis di x=261 (~134.75px), didapat ${isya.style.top}`);
});

test('terapkanLangit memilih teks langit dari stop atas dan tengah serta mempertahankan label dari stop bawah', () => {
    const hasil = jalankanBeranda({ search: '?jam=13:30', jumat: false });
    const { gayaLangit } = hasil;

    assert.equal(gayaLangit['--teks-langit'], pilihTeks([gayaLangit['--l1'], gayaLangit['--l2']]));
    assert.equal(gayaLangit['--teks-label'], pilihTeks(gayaLangit['--l3']));
    assert.equal(gayaLangit['--teks-langit'], '#f4f1ea');
    assert.equal(gayaLangit['--teks-label'], '#10213a');
    assert.equal(gayaLangit['--aksen-langit'], '#f0d3a0');
});

test('terapkanLangit memasang --lantai pada document.documentElement sesuai warnaLantai', () => {
    denganDom('', () => {
        const komponen = atapSujud({
            jadwal: JADWAL,
            subuhBesok: '03:52',
            jumat: false,
            tanggal: '2026-12-02',
        });
        komponen.$el = buatElemen('div');

        for (const waktu of [
            { jam: 5, menit: 10 },
            { jam: 13, menit: 30 },
            { jam: 21, menit: 30 },
        ]) {
            const n = waktu.jam * 60 + waktu.menit;
            const alt = tinggiMatahari(n, JADWAL);
            const pagi = n < menit(JADWAL.zuhur);
            const diharapkan = warnaLantai(alt, warnaLangit(alt, pagi));

            komponen.terapkanLangit(waktu);

            assert.equal(document.documentElement.style['--lantai'], diharapkan);
        }
    });
});

test('destroy menghapus --lantai dari document.documentElement dengan removeProperty', () => {
    const propertiDihapus = [];

    denganDom('', () => {
        const rootStyle = document.documentElement.style;
        const removeAsli = rootStyle.removeProperty.bind(rootStyle);
        rootStyle.removeProperty = (kunci) => {
            propertiDihapus.push(kunci);
            return removeAsli(kunci);
        };

        const komponen = atapSujud({
            jadwal: JADWAL,
            subuhBesok: '03:52',
            jumat: false,
            tanggal: '2026-12-02',
        });
        komponen.$el = buatElemen('div');

        rootStyle.setProperty('--lantai', '#cdc7be');
        komponen.destroy();

        assert.deepEqual(propertiDihapus, ['--lantai']);
        assert.equal('--lantai' in rootStyle, false);
        assert.equal(rootStyle['--lantai'], undefined);
    });
});

test('init memasang --lantai dan destroy membersihkannya saat meninggalkan Beranda', () => {
    const hasil = jalankanBeranda({ search: '?jam=21:30', jumat: false });
    const n = 21 * 60 + 30;
    const alt = tinggiMatahari(n, JADWAL);
    const diharapkan = warnaLantai(alt, warnaLangit(alt, false));

    assert.equal(hasil.lantaiSaatAktif, diharapkan);
    assert.equal(hasil.lantaiSesudahDestroy, undefined);
});

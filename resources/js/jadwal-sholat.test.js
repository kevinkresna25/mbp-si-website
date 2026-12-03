import assert from 'node:assert/strict';
import test from 'node:test';
import jadwalSholat, { keadaanHari } from './jadwal-sholat.js';
import { menit, teksSisa, waktuWib } from './langit.js';

const HARI = [
    {
        tanggal: '2026-12-03',
        jadwal: {
            imsak: '03:31',
            subuh: '03:41',
            terbit: '05:02',
            zuhur: '11:21',
            asar: '14:47',
            maghrib: '17:37',
            isya: '18:53',
        },
    },
    {
        tanggal: '2026-12-04',
        jadwal: {
            imsak: '03:32',
            subuh: '03:42',
            terbit: '05:03',
            zuhur: '11:22',
            asar: '14:48',
            maghrib: '17:37',
            isya: '18:54',
        },
    },
    {
        tanggal: '2026-12-05',
        jadwal: {
            imsak: '03:32',
            subuh: '03:42',
            terbit: '05:03',
            zuhur: '11:22',
            asar: '14:48',
            maghrib: '17:38',
            isya: '18:54',
        },
    },
];

const URUTAN_DOM = [
    ['imsak', 'imsak', 'Imsak', true],
    ['subuh', 'subuh', 'Subuh', false],
    ['terbit', 'terbit', 'Terbit', true],
    ['dzuhur', 'zuhur', 'Zuhur', false],
    ['ashar', 'asar', 'Asar', false],
    ['maghrib', 'maghrib', 'Maghrib', false],
    ['isya', 'isya', 'Isya', false],
];

function cocokBagian(el, bagian) {
    if (!el || el.nodeType !== 1) return false;

    const notCocok = [];
    const tanpaNot = bagian.replace(/:not\(([^)]+)\)/g, (_m, isi) => {
        notCocok.push(isi.trim());
        return '';
    });

    for (const larangan of notCocok) {
        if (cocokBagian(el, larangan)) return false;
    }

    const token = tanpaNot.match(/^[a-zA-Z0-9-]+|#[a-zA-Z0-9_-]+|\.[a-zA-Z0-9_-]+|\[[^\]]+\]/g);
    if (!token || token.join('') !== tanpaNot) return false;

    for (const t of token) {
        if (t.startsWith('#')) {
            if (el.getAttribute('id') !== t.slice(1)) return false;
        } else if (t.startsWith('.')) {
            if (!el.classList.contains(t.slice(1))) return false;
        } else if (t.startsWith('[')) {
            const isi = t.slice(1, -1);
            const sama = isi.indexOf('=');
            if (sama < 0) {
                if (!el.hasAttribute(isi)) return false;
            } else {
                const nama = isi.slice(0, sama);
                const nilai = isi.slice(sama + 1).replace(/^["']|["']$/g, '');
                if (el.getAttribute(nama) !== nilai) return false;
            }
        } else if (el.tagName !== t.toUpperCase()) {
            return false;
        }
    }

    return true;
}

function cocokSelektor(el, selektor) {
    const bagian = selektor.trim().split(/\s+/);
    if (!cocokBagian(el, bagian[bagian.length - 1])) return false;

    let posisi = bagian.length - 2;
    let induk = el.parentNode;
    while (posisi >= 0 && induk) {
        if (cocokBagian(induk, bagian[posisi])) {
            posisi -= 1;
        }
        induk = induk.parentNode;
    }

    return posisi < 0;
}

function buatElemen(tag, { kelas = [], atribut = {}, teks = null } = {}) {
    const daftarKelas = new Set(kelas);
    const petaAtribut = new Map(Object.entries(atribut).map(([k, v]) => [k, String(v)]));
    const pendengar = new Map();

    const el = {
        nodeType: 1,
        tagName: tag.toUpperCase(),
        parentNode: null,
        get parentElement() {
            return this.parentNode;
        },
        childNodes: [],
        classList: {
            add(nama) {
                daftarKelas.add(nama);
            },
            remove(nama) {
                daftarKelas.delete(nama);
            },
            contains(nama) {
                return daftarKelas.has(nama);
            },
            toggle(nama, aktif) {
                if (aktif === undefined) {
                    if (daftarKelas.has(nama)) {
                        daftarKelas.delete(nama);
                        return false;
                    }
                    daftarKelas.add(nama);
                    return true;
                }
                if (aktif) daftarKelas.add(nama);
                else daftarKelas.delete(nama);
                return Boolean(aktif);
            },
        },
        get hidden() {
            return petaAtribut.has('hidden');
        },
        set hidden(nilai) {
            if (nilai) petaAtribut.set('hidden', '');
            else petaAtribut.delete('hidden');
        },
        getAttribute(kunci) {
            return petaAtribut.has(kunci) ? petaAtribut.get(kunci) : null;
        },
        hasAttribute(kunci) {
            return petaAtribut.has(kunci);
        },
        setAttribute(kunci, nilai) {
            petaAtribut.set(kunci, String(nilai));
        },
        removeAttribute(kunci) {
            petaAtribut.delete(kunci);
        },
        append(...anak) {
            for (const node of anak) {
                if (node && typeof node === 'object') {
                    node.parentNode = this;
                    this.childNodes.push(node);
                }
            }
            return this;
        },
        addEventListener(jenis, fn) {
            if (!pendengar.has(jenis)) pendengar.set(jenis, new Set());
            pendengar.get(jenis).add(fn);
        },
        removeEventListener(jenis, fn) {
            pendengar.get(jenis)?.delete(fn);
        },
        dispatchEvent(event) {
            const ev = { ...event, target: event.target ?? this };
            let kini = this;
            while (kini) {
                const daftar = kini._pendengar?.get(ev.type);
                if (daftar) {
                    for (const fn of [...daftar]) {
                        fn({ ...ev, currentTarget: kini });
                    }
                }
                kini = kini.parentNode;
            }
        },
        click() {
            this.dispatchEvent({ type: 'click', target: this });
        },
        closest(selektor) {
            let kini = this;
            while (kini) {
                if (cocokSelektor(kini, selektor)) return kini;
                kini = kini.parentNode;
            }
            return null;
        },
        querySelectorAll(selektor) {
            const hasil = [];
            const telusuri = (node) => {
                for (const anak of node.childNodes ?? []) {
                    if (anak.nodeType === 1) {
                        if (cocokSelektor(anak, selektor)) hasil.push(anak);
                        telusuri(anak);
                    }
                }
            };
            telusuri(this);
            return hasil;
        },
        querySelector(selektor) {
            return this.querySelectorAll(selektor)[0] ?? null;
        },
        get textContent() {
            return this.childNodes.map((n) => n.textContent ?? '').join('');
        },
        set textContent(nilai) {
            this.childNodes = [{ nodeType: 3, textContent: String(nilai) }];
        },
        _pendengar: pendengar,
    };

    if (teks !== null) {
        el.textContent = teks;
    }

    return el;
}

function buatDomJadwal(hari = HARI) {
    const akar = buatElemen('div', { kelas: ['jadwal'] });
    const strip = buatElemen('div', { kelas: ['jadwal-strip'] });
    const harian = buatElemen('section', { kelas: ['jadwal-harian'] });
    harian.append(strip);

    const tombolStrip = new Map();
    const panelHari = new Map();

    hari.forEach((item, indeks) => {
        const tombol = buatElemen('button', {
            kelas: indeks === 0 ? ['kini'] : [],
            atribut: {
                type: 'button',
                'data-tanggal': item.tanggal,
                'aria-pressed': indeks === 0 ? 'true' : 'false',
            },
        });
        const labelAngka = buatElemen('span', { kelas: ['t', 'angka'], teks: String(Number(item.tanggal.slice(8))) });
        tombol.append(buatElemen('span', { kelas: ['h'], teks: 'Har' }), labelAngka);
        strip.append(tombol);
        tombolStrip.set(item.tanggal, { tombol, labelAngka });

        const panel = buatElemen('section', {
            kelas: ['jadwal-hari'],
            atribut: {
                'data-tanggal': item.tanggal,
                ...(indeks > 0 ? { hidden: '' } : {}),
            },
        });
        const ol = buatElemen('ol', { kelas: ['jadwal-waktu'] });
        const butir = new Map();

        URUTAN_DOM.forEach(([kunciDom, kunciJadwal, nama, tambahan]) => {
            const jam = item.jadwal[kunciJadwal];
            const li = buatElemen('li', {
                kelas: tambahan ? ['tambahan'] : [],
                atribut: {
                    'data-waktu': kunciDom,
                    'data-jam': jam,
                },
            });
            const lampu = buatElemen('span', { kelas: ['lampu'] });
            const bungkus = buatElemen('span');
            const namaEl = buatElemen('span', { kelas: ['nama-w'], teks: nama });
            const sisaEl = buatElemen('span', { kelas: ['sisa'], atribut: { hidden: '' } });
            bungkus.append(namaEl, sisaEl);
            const jamEl = buatElemen('time', { kelas: ['jam-w', 'angka'], teks: jam });
            li.append(lampu, bungkus, jamEl);
            ol.append(li);
            butir.set(kunciDom, { li, sisaEl });
        });

        panel.append(ol);
        harian.append(panel);
        panelHari.set(item.tanggal, { panel, ol, butir });
    });

    const bulan = buatElemen('section', { kelas: ['jadwal-bulan'] });
    const tombolCetak = buatElemen('button', { kelas: ['jadwal-pil'], atribut: { type: 'button', 'data-cetak': '' } });
    const ikonCetak = buatElemen('svg');
    tombolCetak.append(ikonCetak);
    bulan.append(tombolCetak);

    const tabel = buatElemen('table');
    const thead = buatElemen('thead');
    const barisKepala = buatElemen('tr');
    barisKepala.append(buatElemen('th', { teks: 'Tanggal' }));
    thead.append(barisKepala);
    const tbody = buatElemen('tbody');
    const barisTabel = new Map();

    hari.forEach((item) => {
        const idRinci = `rinci-${item.tanggal}`;
        const tr = buatElemen('tr');
        const th = buatElemen('th');
        const tglBtn = buatElemen('button', {
            kelas: ['tgl-btn'],
            atribut: {
                type: 'button',
                'aria-expanded': 'false',
                'aria-controls': idRinci,
            },
        });
        tglBtn.append(buatElemen('b', { teks: String(Number(item.tanggal.slice(8))) }));
        th.append(tglBtn);
        const tdSubuh = buatElemen('td', { kelas: ['angka'], teks: item.jadwal.subuh });
        tr.append(th, tdSubuh);

        const trRinci = buatElemen('tr', {
            kelas: ['jadwal-rinci'],
            atribut: {
                id: idRinci,
                hidden: '',
            },
        });
        const tdRinci = buatElemen('td', { teks: `Imsak ${item.jadwal.imsak} · Terbit ${item.jadwal.terbit}` });
        trRinci.append(tdRinci);

        tbody.append(tr, trRinci);
        barisTabel.set(item.tanggal, { tr, tglBtn, tdSubuh, trRinci, tdRinci });
    });

    tabel.append(thead, tbody);
    bulan.append(tabel);
    akar.append(harian, bulan);

    return { akar, tombolStrip, panelHari, tombolCetak, ikonCetak, barisTabel };
}

function denganLingkungan(
    { search = '', lebar = false, livewire = false } = {},
    dom,
    jalankan,
) {
    const windowSebelum = Object.getOwnPropertyDescriptor(globalThis, 'window');
    const documentSebelum = Object.getOwnPropertyDescriptor(globalThis, 'document');

    const intervalTerdaftar = [];
    const intervalDihapus = [];
    const mediaQueries = [];
    const navigasiLivewire = [];
    let jumlahReload = 0;
    let jumlahCetak = 0;
    let idBerikutnya = 1;

    const pendengarMedia = new Set();
    const media = {
        matches: lebar,
        addEventListener(jenis, fn) {
            if (jenis === 'change') pendengarMedia.add(fn);
        },
        removeEventListener(jenis, fn) {
            if (jenis === 'change') pendengarMedia.delete(fn);
        },
    };
    const ubahLebar = (nilai) => {
        media.matches = nilai;
        for (const fn of [...pendengarMedia]) fn({ matches: nilai });
    };

    const win = {
        location: {
            href: `https://masjid.test/prayer-times${search}`,
            search,
            reload() {
                jumlahReload += 1;
            },
        },
        matchMedia(query) {
            mediaQueries.push(query);
            return media;
        },
        print() {
            jumlahCetak += 1;
        },
        setInterval(fn, ms) {
            const id = idBerikutnya++;
            intervalTerdaftar.push({ id, fn, ms });
            return id;
        },
        clearInterval(id) {
            intervalDihapus.push(id);
        },
    };

    if (livewire) {
        win.Livewire = {
            navigate(url) {
                navigasiLivewire.push(url);
            },
        };
    }

    const doc = {
        getElementById(id) {
            return dom.akar.querySelector(`#${id}`);
        },
    };

    Object.defineProperty(globalThis, 'window', {
        value: win,
        configurable: true,
        writable: true,
    });
    Object.defineProperty(globalThis, 'document', {
        value: doc,
        configurable: true,
        writable: true,
    });

    try {
        return jalankan({
            win,
            doc,
            intervalTerdaftar,
            intervalDihapus,
            mediaQueries,
            ubahLebar,
            pendengarMedia,
            navigasiLivewire,
            jumlahReload: () => jumlahReload,
            jumlahCetak: () => jumlahCetak,
        });
    } finally {
        if (windowSebelum) Object.defineProperty(globalThis, 'window', windowSebelum);
        else delete globalThis.window;

        if (documentSebelum) Object.defineProperty(globalThis, 'document', documentSebelum);
        else delete globalThis.document;
    }
}

test('keadaanHari pada jam 12:30 memilih hari ini, berikut ashar, dan lewat imsak..dzuhur', () => {
    const hasil = keadaanHari(HARI, '2026-12-03', menit('12:30'));

    assert.equal(hasil.pilihan, '2026-12-03');
    assert.equal(hasil.berikut, 'ashar');
    assert.equal(hasil.sisa, 137);
    assert.equal(teksSisa(hasil.sisa), '2 jam 17 menit lagi');
    assert.deepEqual(hasil.lewat, ['imsak', 'subuh', 'terbit', 'dzuhur']);
});

test('keadaanHari melewati Terbit sebagai waktu non-wajib dan menyorot dzuhur pada jam 04:00', () => {
    const hasil = keadaanHari(HARI, '2026-12-03', menit('04:00'));

    assert.equal(hasil.pilihan, '2026-12-03');
    assert.equal(hasil.berikut, 'dzuhur');
    assert.equal(hasil.sisa, menit('11:21') - menit('04:00'));
    assert.deepEqual(hasil.lewat, ['imsak', 'subuh']);
});

test('keadaanHari pada jam 02:00 memilih subuh hari ini dengan daftar lewat kosong', () => {
    const hasil = keadaanHari(HARI, '2026-12-03', menit('02:00'));

    assert.equal(hasil.pilihan, '2026-12-03');
    assert.equal(hasil.berikut, 'subuh');
    assert.equal(hasil.sisa, menit('03:41') - menit('02:00'));
    assert.deepEqual(hasil.lewat, []);
});

test('keadaanHari tepat pada menit Isya (18:53) memindahkan pilihan ke hari kedua dengan berikut subuh', () => {
    const hasil = keadaanHari(HARI, '2026-12-03', menit('18:53'));

    assert.equal(hasil.pilihan, '2026-12-04');
    assert.equal(hasil.berikut, 'subuh');
    assert.equal(hasil.sisa, menit('03:42') + 1440 - menit('18:53'));
    assert.deepEqual(hasil.lewat, []);
});

test('keadaanHari pada jam 21:30 menghitung sisa ke subuh besok (subuh besok + 1440 - 1290)', () => {
    const hasil = keadaanHari(HARI, '2026-12-03', 1290);

    assert.equal(hasil.pilihan, '2026-12-04');
    assert.equal(hasil.berikut, 'subuh');
    assert.equal(hasil.sisa, menit('03:42') + 1440 - 1290);
    assert.deepEqual(hasil.lewat, []);
});

test('init dengan ?jam=12:30 menandai lewat, berikut, aria-current, dan sisa tanpa interval', () => {
    const dom = buatDomJadwal(HARI);

    denganLingkungan({ search: '?jam=12:30' }, dom, ({ intervalTerdaftar }) => {
        const komponen = jadwalSholat({ hariIni: '2026-12-03', hari: HARI });
        komponen.$el = dom.akar;
        komponen.init();

        assert.equal(intervalTerdaftar.length, 0);
        assert.equal(dom.tombolStrip.get('2026-12-03').tombol.getAttribute('aria-pressed'), 'true');
        assert.equal(dom.tombolStrip.get('2026-12-04').tombol.getAttribute('aria-pressed'), 'false');
        assert.equal(dom.panelHari.get('2026-12-03').panel.hidden, false);
        assert.equal(dom.panelHari.get('2026-12-04').panel.hidden, true);
        assert.equal(dom.panelHari.get('2026-12-03').ol.classList.contains('ganti'), false);

        const butir = dom.panelHari.get('2026-12-03').butir;
        for (const kunci of ['imsak', 'subuh', 'terbit', 'dzuhur']) {
            assert.equal(butir.get(kunci).li.classList.contains('lewat'), true, `${kunci} harus lewat`);
            assert.equal(butir.get(kunci).li.classList.contains('berikut'), false);
            assert.equal(butir.get(kunci).li.getAttribute('aria-current'), null);
            assert.equal(butir.get(kunci).sisaEl.hidden, true);
        }
        assert.equal(butir.get('imsak').li.classList.contains('tambahan'), true);
        assert.equal(butir.get('terbit').li.classList.contains('tambahan'), true);

        const ashar = butir.get('ashar');
        assert.equal(ashar.li.classList.contains('berikut'), true);
        assert.equal(ashar.li.classList.contains('lewat'), false);
        assert.equal(ashar.li.getAttribute('aria-current'), 'time');
        assert.equal(ashar.sisaEl.hidden, false);
        assert.equal(ashar.sisaEl.textContent, '2 jam 17 menit lagi');

        for (const kunci of ['maghrib', 'isya']) {
            assert.equal(butir.get(kunci).li.classList.contains('lewat'), false);
            assert.equal(butir.get(kunci).li.classList.contains('berikut'), false);
            assert.equal(butir.get(kunci).li.getAttribute('aria-current'), null);
            assert.equal(butir.get(kunci).sisaEl.hidden, true);
        }

        komponen.destroy();
    });
});

test('init sesudah Isya (?jam=21:30) otomatis membuka panel besok dengan Subuh sebagai berikutnya', () => {
    const dom = buatDomJadwal(HARI);

    denganLingkungan({ search: '?jam=21:30' }, dom, () => {
        const komponen = jadwalSholat({ hariIni: '2026-12-03', hari: HARI });
        komponen.$el = dom.akar;
        komponen.init();

        assert.equal(dom.tombolStrip.get('2026-12-03').tombol.getAttribute('aria-pressed'), 'false');
        assert.equal(dom.tombolStrip.get('2026-12-04').tombol.getAttribute('aria-pressed'), 'true');
        assert.equal(dom.panelHari.get('2026-12-03').panel.hidden, true);
        assert.equal(dom.panelHari.get('2026-12-04').panel.hidden, false);

        const besokSubuh = dom.panelHari.get('2026-12-04').butir.get('subuh');
        assert.equal(besokSubuh.li.classList.contains('berikut'), true);
        assert.equal(besokSubuh.li.getAttribute('aria-current'), 'time');
        assert.equal(besokSubuh.sisaEl.hidden, false);
        assert.equal(besokSubuh.sisaEl.textContent, teksSisa(menit('03:42') + 1440 - 1290));

        for (const { li } of dom.panelHari.get('2026-12-04').butir.values()) {
            assert.equal(li.classList.contains('lewat'), false);
        }

        komponen.destroy();
    });
});

test('klik tombol strip menampilkan panel lain, memindahkan aria-pressed, dan menghilangkan sorotan di luar hari otomatis', () => {
    const dom = buatDomJadwal(HARI);

    denganLingkungan({ search: '?jam=12:30' }, dom, () => {
        const komponen = jadwalSholat({ hariIni: '2026-12-03', hari: HARI });
        komponen.$el = dom.akar;
        komponen.init();

        dom.tombolStrip.get('2026-12-04').labelAngka.click();

        assert.equal(dom.tombolStrip.get('2026-12-03').tombol.getAttribute('aria-pressed'), 'false');
        assert.equal(dom.tombolStrip.get('2026-12-04').tombol.getAttribute('aria-pressed'), 'true');
        assert.equal(dom.panelHari.get('2026-12-03').panel.hidden, true);
        assert.equal(dom.panelHari.get('2026-12-04').panel.hidden, false);
        assert.equal(dom.panelHari.get('2026-12-04').ol.classList.contains('ganti'), true);

        for (const { li, sisaEl } of dom.panelHari.get('2026-12-04').butir.values()) {
            assert.equal(li.classList.contains('berikut'), false);
            assert.equal(li.classList.contains('lewat'), false);
            assert.equal(li.getAttribute('aria-current'), null);
            assert.equal(sisaEl.hidden, true);
        }
        assert.equal(dom.akar.querySelector('.berikut'), null);
        assert.equal(dom.akar.querySelector('[aria-current="time"]'), null);

        dom.tombolStrip.get('2026-12-03').tombol.click();

        assert.equal(dom.panelHari.get('2026-12-03').panel.hidden, false);
        assert.equal(dom.panelHari.get('2026-12-04').panel.hidden, true);
        assert.equal(dom.panelHari.get('2026-12-03').ol.classList.contains('ganti'), true);
        assert.equal(dom.panelHari.get('2026-12-04').ol.classList.contains('ganti'), false);
        assert.equal(dom.panelHari.get('2026-12-03').butir.get('ashar').li.classList.contains('berikut'), true);
        assert.equal(dom.panelHari.get('2026-12-03').butir.get('ashar').li.getAttribute('aria-current'), 'time');

        komponen.destroy();
    });
});

test('sesudah Isya memilih hari ini secara manual tetap meredupkan ketujuh waktu tanpa sorotan berikut', () => {
    const dom = buatDomJadwal(HARI);

    denganLingkungan({ search: '?jam=18:53' }, dom, () => {
        const komponen = jadwalSholat({ hariIni: '2026-12-03', hari: HARI });
        komponen.$el = dom.akar;
        komponen.init();

        dom.tombolStrip.get('2026-12-03').tombol.click();

        assert.equal(dom.panelHari.get('2026-12-03').panel.hidden, false);
        for (const [kunci, { li, sisaEl }] of dom.panelHari.get('2026-12-03').butir.entries()) {
            assert.equal(li.classList.contains('lewat'), true, `${kunci} pada hari ini sesudah Isya harus lewat`);
            assert.equal(li.classList.contains('berikut'), false);
            assert.equal(li.getAttribute('aria-current'), null);
            assert.equal(sisaEl.hidden, true);
        }

        komponen.destroy();
    });
});

test('pilihan manual tidak ditimpa interval 30 detik dan destroy membersihkan interval', () => {
    const hariSekarang = waktuWib(new Date()).tanggal;
    const hariDinamis = [
        { ...HARI[0], tanggal: hariSekarang },
        { ...HARI[1], tanggal: '2099-01-02' },
        { ...HARI[2], tanggal: '2099-01-03' },
    ];
    const dom = buatDomJadwal(hariDinamis);

    denganLingkungan({}, dom, ({ intervalTerdaftar, intervalDihapus }) => {
        const komponen = jadwalSholat({ hariIni: hariSekarang, hari: hariDinamis });
        komponen.$el = dom.akar;
        komponen.init();

        assert.equal(intervalTerdaftar.length, 1);
        assert.equal(intervalTerdaftar[0].ms, 30_000);

        dom.tombolStrip.get('2099-01-03').tombol.click();
        assert.equal(dom.panelHari.get('2099-01-03').panel.hidden, false);
        assert.equal(dom.tombolStrip.get('2099-01-03').tombol.getAttribute('aria-pressed'), 'true');

        intervalTerdaftar[0].fn();

        assert.equal(dom.panelHari.get('2099-01-03').panel.hidden, false);
        assert.equal(dom.tombolStrip.get('2099-01-03').tombol.getAttribute('aria-pressed'), 'true');

        komponen.destroy();
        assert.deepEqual(intervalDihapus, [intervalTerdaftar[0].id]);

        dom.tombolStrip.get(hariSekarang).tombol.click();
        assert.equal(dom.panelHari.get('2099-01-03').panel.hidden, false);
    });
});

test('perbarui memanggil Livewire.navigate saat tanggal WIB berganti dari data.hariIni', () => {
    const dom = buatDomJadwal(HARI);

    denganLingkungan({ livewire: true }, dom, ({ navigasiLivewire, jumlahReload }) => {
        const komponen = jadwalSholat({ hariIni: '2000-01-01', hari: HARI });
        komponen.$el = dom.akar;
        komponen.init();
        komponen.perbarui();

        assert.deepEqual(navigasiLivewire, ['https://masjid.test/prayer-times']);
        assert.equal(jumlahReload(), 0);
        komponen.destroy();
    });
});

test('perbarui memuat ulang halaman saat tanggal WIB berganti tanpa Livewire.navigate', () => {
    const dom = buatDomJadwal(HARI);

    denganLingkungan({ livewire: false }, dom, ({ jumlahReload }) => {
        const komponen = jadwalSholat({ hariIni: '2000-01-01', hari: HARI });
        komponen.$el = dom.akar;
        komponen.init();
        komponen.perbarui();

        assert.equal(jumlahReload(), 1);
        komponen.destroy();
    });
});

test('klik baris tabel membuka dan menutup baris rinci saat matchMedia (min-width: 720px) false', () => {
    const dom = buatDomJadwal(HARI);

    denganLingkungan({ search: '?jam=12:30', lebar: false }, dom, ({ mediaQueries }) => {
        const komponen = jadwalSholat({ hariIni: '2026-12-03', hari: HARI });
        komponen.$el = dom.akar;
        komponen.init();

        const baris = dom.barisTabel.get('2026-12-03');
        assert.equal(baris.trRinci.hidden, true);
        assert.equal(baris.tglBtn.getAttribute('aria-expanded'), 'false');

        baris.tdSubuh.click();
        assert.equal(baris.trRinci.hidden, false);
        assert.equal(baris.tglBtn.getAttribute('aria-expanded'), 'true');
        assert.ok(mediaQueries.includes('(min-width: 720px)'));

        baris.tdRinci.click();
        assert.equal(baris.trRinci.hidden, false);
        assert.equal(baris.tglBtn.getAttribute('aria-expanded'), 'true');

        baris.tglBtn.click();
        assert.equal(baris.trRinci.hidden, true);
        assert.equal(baris.tglBtn.getAttribute('aria-expanded'), 'false');

        komponen.destroy();
    });
});

test('klik baris tabel tidak melakukan apa pun saat matchMedia (min-width: 720px) true', () => {
    const dom = buatDomJadwal(HARI);

    denganLingkungan({ search: '?jam=12:30', lebar: true }, dom, ({ mediaQueries }) => {
        const komponen = jadwalSholat({ hariIni: '2026-12-03', hari: HARI });
        komponen.$el = dom.akar;
        komponen.init();

        const baris = dom.barisTabel.get('2026-12-03');
        baris.tdSubuh.click();
        baris.tglBtn.click();

        assert.equal(baris.trRinci.hidden, true);
        assert.equal(baris.tglBtn.hasAttribute('aria-expanded'), false);
        assert.ok(mediaQueries.includes('(min-width: 720px)'));

        komponen.destroy();
    });
});

test('di layar >= 720px tombol tanggal tabel keluar dari urutan Tab tanpa status buka-tutup, dan pulih di HP', () => {
    const dom = buatDomJadwal(HARI);

    denganLingkungan({ search: '?jam=12:30', lebar: true }, dom, ({ ubahLebar, pendengarMedia }) => {
        const komponen = jadwalSholat({ hariIni: '2026-12-03', hari: HARI });
        komponen.$el = dom.akar;
        komponen.init();

        for (const baris of dom.barisTabel.values()) {
            assert.equal(baris.tglBtn.disabled, true);
            assert.equal(baris.tglBtn.getAttribute('role'), 'none');
            assert.equal(baris.tglBtn.hasAttribute('aria-expanded'), false);
        }

        ubahLebar(false);
        for (const baris of dom.barisTabel.values()) {
            assert.equal(baris.tglBtn.disabled, false);
            assert.equal(baris.tglBtn.hasAttribute('role'), false);
            assert.equal(baris.tglBtn.getAttribute('aria-expanded'), 'false');
        }

        const kini = dom.barisTabel.get('2026-12-03');
        kini.tdSubuh.click();
        assert.equal(kini.tglBtn.getAttribute('aria-expanded'), 'true');

        ubahLebar(true);
        assert.equal(kini.tglBtn.disabled, true);
        ubahLebar(false);
        assert.equal(kini.tglBtn.getAttribute('aria-expanded'), 'true', 'status rinci yang terbuka dipertahankan');

        komponen.destroy();
        assert.equal(pendengarMedia.size, 0);
    });
});

test('klik tombol [data-cetak] dan ikon di dalamnya memanggil window.print', () => {
    const dom = buatDomJadwal(HARI);

    denganLingkungan({ search: '?jam=12:30' }, dom, ({ jumlahCetak }) => {
        const komponen = jadwalSholat({ hariIni: '2026-12-03', hari: HARI });
        komponen.$el = dom.akar;
        komponen.init();

        dom.tombolCetak.click();
        assert.equal(jumlahCetak(), 1);

        dom.ikonCetak.click();
        assert.equal(jumlahCetak(), 2);

        komponen.destroy();
    });
});

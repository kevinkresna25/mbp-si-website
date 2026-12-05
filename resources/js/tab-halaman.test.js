import assert from 'node:assert/strict';
import test from 'node:test';
import tabHalaman, { indeksBerikutnya, normalisasiBagian, urlDenganBagian } from './tab-halaman.js';

function cocokBagian(el, bagian) {
    if (!el || el.nodeType !== 1) return false;

    const token = bagian.match(/^[a-zA-Z0-9-]+|#[a-zA-Z0-9_-]+|\.[a-zA-Z0-9_-]+|\[[^\]]+\]/g);
    if (!token || token.join('') !== bagian) return false;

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

function buatElemen(tag, { kelas = [], atribut = {}, teks = null } = {}, konteks = {}) {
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
        },
        get hidden() {
            if (!petaAtribut.has('hidden')) return false;
            const nilai = petaAtribut.get('hidden');
            return nilai === 'until-found' ? 'until-found' : true;
        },
        set hidden(nilai) {
            if (nilai === 'until-found') petaAtribut.set('hidden', 'until-found');
            else if (nilai) petaAtribut.set('hidden', '');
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
            let defaultPrevented = false;
            const ev = {
                ...event,
                target: event.target ?? this,
                get defaultPrevented() {
                    return defaultPrevented;
                },
                preventDefault() {
                    defaultPrevented = true;
                },
            };

            let kini = this;
            while (kini) {
                const daftar = kini._pendengar?.get(ev.type);
                if (daftar) {
                    for (const fn of [...daftar]) {
                        fn(Object.assign(Object.create(ev), { currentTarget: kini }));
                    }
                }
                kini = kini.parentNode;
            }

            return ev;
        },
        click() {
            return this.dispatchEvent({ type: 'click', target: this });
        },
        focus() {
            konteks.onFokus?.(this);
        },
        scrollIntoView() {
            konteks.onGulir?.(this);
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

function buatDomKegiatan({ aktif = 'agenda', topWadahTab = 40 } = {}) {
    const fokusLog = [];
    const gulirLog = [];
    const konteks = {
        onFokus: (el) => {
            fokusLog.push(el);
        },
        onGulir: (el) => {
            gulirLog.push(el);
        },
    };

    const akar = buatElemen('div', { kelas: ['kegiatan'] }, konteks);
    const judul = buatElemen('header', { kelas: ['kegiatan-judul'] }, konteks);
    judul.append(buatElemen('h1', { teks: 'Kegiatan' }, konteks));

    const pilihWadah = buatElemen('div', { kelas: ['kegiatan-pilih-wadah'] }, konteks);
    pilihWadah.getBoundingClientRect = () => ({ top: topWadahTab });

    const tablist = buatElemen(
        'div',
        { kelas: ['kegiatan-pilih'], atribut: { role: 'tablist', 'aria-label': 'Bagian halaman Kegiatan' } },
        konteks,
    );

    const definisi = [
        ['agenda', 'Agenda', 'agenda-heading'],
        ['rutin', 'Rutin', 'kegiatan-rutin-heading'],
        ['lewat', 'Sudah lewat', 'sudah-lewat-heading'],
    ];

    const tabs = new Map();
    for (const [kunci, label] of definisi) {
        const terpilih = kunci === aktif;
        const tombol = buatElemen(
            'button',
            {
                atribut: {
                    type: 'button',
                    role: 'tab',
                    id: `tab-${kunci}`,
                    'aria-controls': `panel-${kunci}`,
                    'aria-selected': terpilih ? 'true' : 'false',
                    tabindex: terpilih ? '0' : '-1',
                    'data-pilih': kunci,
                },
                teks: label,
            },
            konteks,
        );
        tablist.append(tombol);
        tabs.set(kunci, tombol);
    }

    pilihWadah.append(tablist);

    const susun = buatElemen('div', { kelas: ['kegiatan-susun'] }, konteks);
    const panels = new Map();
    const isiPanel = new Map();

    for (const [kunci, label, headingId] of definisi) {
        const terpilih = kunci === aktif;
        const panel = buatElemen(
            'section',
            {
                kelas: kunci === 'agenda' ? ['kegiatan-bagian'] : ['kegiatan-bagian', `kegiatan-${kunci}`],
                atribut: {
                    id: `panel-${kunci}`,
                    role: 'tabpanel',
                    'aria-labelledby': `tab-${kunci}`,
                    'data-panel': kunci,
                    'data-heading': headingId,
                    ...(terpilih ? {} : { hidden: 'until-found' }),
                },
            },
            konteks,
        );
        const h2 = buatElemen('h2', { atribut: { id: headingId }, teks: label }, konteks);
        const p = buatElemen('p', { teks: `Isi ${kunci}` }, konteks);
        panel.append(h2, p);
        panels.set(kunci, panel);
        isiPanel.set(kunci, p);
    }

    susun.append(panels.get('agenda'), panels.get('rutin'));
    akar.append(judul, pilihWadah, susun, panels.get('lewat'));

    return { akar, judul, pilihWadah, tablist, tabs, panels, isiPanel, fokusLog, gulirLog };
}

const OPSI_KEGIATAN = {
    sah: ['agenda', 'rutin', 'lewat'],
    bawaan: 'agenda',
    param: 'bagian',
    penuhDesktop: true,
    judul: '.kegiatan-judul',
    wadah: '.kegiatan-pilih-wadah',
};

const OPSI_DONATUR = {
    sah: ['terbaru', 'terbesar', 'rutin'],
    bawaan: 'terbaru',
    param: 'tab',
    penuhDesktop: false,
    judul: '.donatur-judul',
    wadah: '.donatur-pilih-wadah',
    hapus: ['halaman'],
};

function buatDomDonatur({ aktif = 'terbaru', topWadahTab = 40 } = {}) {
    const fokusLog = [];
    const gulirLog = [];
    const konteks = {
        onFokus: (el) => {
            fokusLog.push(el);
        },
        onGulir: (el) => {
            gulirLog.push(el);
        },
    };

    const akar = buatElemen('div', { kelas: ['donatur'] }, konteks);
    const judul = buatElemen('div', { kelas: ['donatur-judul'] }, konteks);
    judul.append(buatElemen('h1', { teks: 'Donatur' }, konteks));

    const pilihWadah = buatElemen('div', { kelas: ['donatur-pilih-wadah'] }, konteks);
    pilihWadah.getBoundingClientRect = () => ({ top: topWadahTab });

    const tablist = buatElemen(
        'div',
        { kelas: ['donatur-pilih'], atribut: { role: 'tablist', 'aria-label': 'Daftar donatur' } },
        konteks,
    );

    const definisi = [
        ['terbaru', 'Terbaru'],
        ['terbesar', 'Terbesar'],
        ['rutin', 'Paling rutin'],
    ];

    const tabs = new Map();
    for (const [kunci, label] of definisi) {
        const terpilih = kunci === aktif;
        const tombol = buatElemen(
            'button',
            {
                atribut: {
                    type: 'button',
                    role: 'tab',
                    id: `tab-${kunci}`,
                    'aria-controls': `panel-${kunci}`,
                    'aria-selected': terpilih ? 'true' : 'false',
                    tabindex: terpilih ? '0' : '-1',
                    'data-pilih': kunci,
                },
                teks: label,
            },
            konteks,
        );
        tablist.append(tombol);
        tabs.set(kunci, tombol);
    }

    pilihWadah.append(tablist);

    const panels = new Map();
    for (const [kunci, label] of definisi) {
        const terpilih = kunci === aktif;
        const panel = buatElemen(
            'section',
            {
                kelas: ['donatur-panel'],
                atribut: {
                    id: `panel-${kunci}`,
                    role: 'tabpanel',
                    'aria-labelledby': `tab-${kunci}`,
                    'data-panel': kunci,
                    ...(terpilih ? {} : { hidden: 'until-found' }),
                },
            },
            konteks,
        );
        panel.append(buatElemen('h2', { teks: label }, konteks));
        panels.set(kunci, panel);
    }

    akar.append(judul, pilihWadah, ...panels.values());

    return { akar, judul, pilihWadah, tablist, tabs, panels, fokusLog, gulirLog };
}

function denganLingkungan(
    { pathname = '/events', search = '', hash = '', desktop = false, historyState = null, livewire = false } = {},
    dom,
    jalankan,
) {
    const windowSebelum = Object.getOwnPropertyDescriptor(globalThis, 'window');
    const documentSebelum = Object.getOwnPropertyDescriptor(globalThis, 'document');

    const mediaQueries = [];
    const riwayatReplace = [];
    const navigasiLivewire = [];
    const lokasiAssign = [];
    const pendengarMedia = new Set();

    const media = {
        matches: desktop,
        addEventListener(jenis, fn) {
            if (jenis === 'change') pendengarMedia.add(fn);
        },
        removeEventListener(jenis, fn) {
            if (jenis === 'change') pendengarMedia.delete(fn);
        },
    };

    const ubahDesktop = (nilai) => {
        media.matches = nilai;
        for (const fn of [...pendengarMedia]) fn({ matches: nilai });
    };

    const win = {
        location: {
            pathname,
            search,
            hash,
            assign(url) {
                lokasiAssign.push(url);
            },
        },
        history: {
            state: historyState,
            replaceState(state, unused, url) {
                riwayatReplace.push({ state, unused, url });
                const parsed = new URL(url, 'https://masjid.test');
                win.location.pathname = parsed.pathname;
                win.location.search = parsed.search;
                win.location.hash = parsed.hash;
                win.history.state = state;
            },
        },
        matchMedia(query) {
            mediaQueries.push(query);
            return media;
        },
    };

    if (livewire === true) {
        win.Livewire = {
            navigate(url) {
                navigasiLivewire.push(url);
            },
        };
    } else if (livewire && typeof livewire === 'object') {
        win.Livewire = livewire;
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
            mediaQueries,
            riwayatReplace,
            navigasiLivewire,
            lokasiAssign,
            ubahDesktop,
            pendengarMedia,
        });
    } finally {
        if (windowSebelum) Object.defineProperty(globalThis, 'window', windowSebelum);
        else delete globalThis.window;

        if (documentSebelum) Object.defineProperty(globalThis, 'document', documentSebelum);
        else delete globalThis.document;
    }
}

test('normalisasiBagian hanya meloloskan nilai dalam daftar sah dan mengembalikan bawaan untuk nilai lain', () => {
    assert.equal(normalisasiBagian('agenda', OPSI_KEGIATAN.sah, 'agenda'), 'agenda');
    assert.equal(normalisasiBagian('rutin', OPSI_KEGIATAN.sah, 'agenda'), 'rutin');
    assert.equal(normalisasiBagian('lewat', OPSI_KEGIATAN.sah, 'agenda'), 'lewat');
    assert.equal(normalisasiBagian('abc', OPSI_KEGIATAN.sah, 'agenda'), 'agenda');
    assert.equal(normalisasiBagian('', OPSI_KEGIATAN.sah, 'agenda'), 'agenda');
    assert.equal(normalisasiBagian('LEWAT', OPSI_KEGIATAN.sah, 'agenda'), 'agenda');
    assert.equal(normalisasiBagian(null, OPSI_KEGIATAN.sah, 'agenda'), 'agenda');

    assert.equal(normalisasiBagian('rutin', ['terbaru', 'terbesar', 'rutin'], 'terbaru'), 'rutin');
    assert.equal(normalisasiBagian('terbaru', ['terbaru', 'terbesar', 'rutin'], 'terbaru'), 'terbaru');
    assert.equal(normalisasiBagian('terbesar', ['terbaru', 'terbesar', 'rutin'], 'terbaru'), 'terbesar');
    assert.equal(normalisasiBagian('lain', ['terbaru', 'terbesar', 'rutin'], 'terbaru'), 'terbaru');
    assert.equal(normalisasiBagian('', ['terbaru', 'terbesar', 'rutin'], 'terbaru'), 'terbaru');
    assert.equal(normalisasiBagian(null, ['terbaru', 'terbesar', 'rutin'], 'terbaru'), 'terbaru');
});

test('indeksBerikutnya menghitung pergerakan fokus melingkar untuk ArrowRight, ArrowLeft, Home, End', () => {
    assert.equal(indeksBerikutnya(0, 3, 'ArrowRight'), 1);
    assert.equal(indeksBerikutnya(2, 3, 'ArrowRight'), 0);
    assert.equal(indeksBerikutnya(0, 3, 'ArrowLeft'), 2);
    assert.equal(indeksBerikutnya(1, 3, 'ArrowLeft'), 0);
    assert.equal(indeksBerikutnya(2, 3, 'Home'), 0);
    assert.equal(indeksBerikutnya(0, 3, 'End'), 2);
    assert.equal(indeksBerikutnya(1, 3, 'Enter'), null);
    assert.equal(indeksBerikutnya(1, 3, ' '), null);
    assert.equal(indeksBerikutnya(1, 3, 'Tab'), null);
});

test('urlDenganBagian mengganti parameter tab, mempertahankan query lain dan hash, serta membuang parameter di hapus', () => {
    assert.equal(
        urlDenganBagian({ pathname: '/events', search: '?page=2&uji=1', hash: '#arsip' }, 'rutin', {
            param: 'bagian',
            sah: ['agenda', 'rutin', 'lewat'],
            bawaan: 'agenda',
        }),
        '/events?page=2&uji=1&bagian=rutin#arsip',
    );
    assert.equal(
        urlDenganBagian({ pathname: '/events', search: '?bagian=agenda&page=2', hash: '' }, 'lewat', {
            param: 'bagian',
            sah: ['agenda', 'rutin', 'lewat'],
            bawaan: 'agenda',
        }),
        '/events?bagian=lewat&page=2',
    );
    assert.equal(
        urlDenganBagian({ pathname: '/donors', search: '?bulan=2026-11&tab=terbaru&halaman=3', hash: '' }, 'terbesar', {
            param: 'tab',
            sah: ['terbaru', 'terbesar', 'rutin'],
            bawaan: 'terbaru',
            hapus: ['halaman'],
        }),
        '/donors?bulan=2026-11&tab=terbesar',
    );
    assert.equal(
        urlDenganBagian({ pathname: '/donors', search: '?bulan=2026-11&halaman=2', hash: '#atas' }, 'salah', {
            param: 'tab',
            sah: ['terbaru', 'terbesar', 'rutin'],
            bawaan: 'terbaru',
            hapus: ['halaman'],
        }),
        '/donors?bulan=2026-11&tab=terbaru#atas',
    );
});

test('pilih("rutin") memperbarui aria-selected, tabindex, hidden="until-found", dan history.replaceState tanpa menghapus parameter lain', () => {
    const dom = buatDomKegiatan({ aktif: 'agenda' });
    const stateAwal = { livewire: 'contoh' };

    denganLingkungan({ search: '?page=2&uji=1', desktop: false, historyState: stateAwal }, dom, ({ riwayatReplace }) => {
        const komponen = tabHalaman(OPSI_KEGIATAN);
        komponen.$el = dom.akar;
        komponen.init();

        komponen.pilih('rutin');

        assert.equal(dom.tabs.get('agenda').getAttribute('aria-selected'), 'false');
        assert.equal(dom.tabs.get('agenda').getAttribute('tabindex'), '-1');
        assert.equal(dom.tabs.get('rutin').getAttribute('aria-selected'), 'true');
        assert.equal(dom.tabs.get('rutin').getAttribute('tabindex'), '0');
        assert.equal(dom.tabs.get('lewat').getAttribute('aria-selected'), 'false');
        assert.equal(dom.tabs.get('lewat').getAttribute('tabindex'), '-1');

        assert.equal(dom.panels.get('rutin').hasAttribute('hidden'), false);
        assert.equal(dom.panels.get('agenda').getAttribute('hidden'), 'until-found');
        assert.equal(dom.panels.get('lewat').getAttribute('hidden'), 'until-found');

        assert.equal(riwayatReplace.length, 1);
        assert.deepEqual(riwayatReplace[0].state, stateAwal);
        assert.equal(riwayatReplace[0].url, '/events?page=2&uji=1&bagian=rutin');

        komponen.destroy();
    });
});

test('ArrowRight, ArrowLeft melingkar, Home, dan End memindah fokus dan tabindex tanpa memilih; Enter/Space lewat klik memilih', () => {
    const dom = buatDomKegiatan({ aktif: 'agenda' });

    denganLingkungan({ desktop: false }, dom, ({ riwayatReplace }) => {
        const komponen = tabHalaman(OPSI_KEGIATAN);
        komponen.$el = dom.akar;
        komponen.init();

        const tabAgenda = dom.tabs.get('agenda');
        const tabRutin = dom.tabs.get('rutin');
        const tabLewat = dom.tabs.get('lewat');

        const evKanan1 = tabAgenda.dispatchEvent({ type: 'keydown', key: 'ArrowRight' });
        assert.equal(evKanan1.defaultPrevented, true);
        assert.equal(dom.fokusLog.at(-1), tabRutin);
        assert.equal(tabAgenda.getAttribute('tabindex'), '-1');
        assert.equal(tabRutin.getAttribute('tabindex'), '0');
        assert.equal(tabLewat.getAttribute('tabindex'), '-1');
        assert.equal(tabAgenda.getAttribute('aria-selected'), 'true');
        assert.equal(tabRutin.getAttribute('aria-selected'), 'false');
        assert.equal(dom.panels.get('agenda').hasAttribute('hidden'), false);
        assert.equal(dom.panels.get('rutin').getAttribute('hidden'), 'until-found');
        assert.equal(riwayatReplace.length, 0);

        tabRutin.dispatchEvent({ type: 'keydown', key: 'ArrowRight' });
        assert.equal(dom.fokusLog.at(-1), tabLewat);
        assert.equal(tabLewat.getAttribute('tabindex'), '0');

        tabLewat.dispatchEvent({ type: 'keydown', key: 'ArrowRight' });
        assert.equal(dom.fokusLog.at(-1), tabAgenda);
        assert.equal(tabAgenda.getAttribute('tabindex'), '0');

        tabAgenda.dispatchEvent({ type: 'keydown', key: 'ArrowLeft' });
        assert.equal(dom.fokusLog.at(-1), tabLewat);
        assert.equal(tabLewat.getAttribute('tabindex'), '0');

        tabLewat.dispatchEvent({ type: 'keydown', key: 'Home' });
        assert.equal(dom.fokusLog.at(-1), tabAgenda);
        assert.equal(tabAgenda.getAttribute('tabindex'), '0');

        tabAgenda.dispatchEvent({ type: 'keydown', key: 'End' });
        assert.equal(dom.fokusLog.at(-1), tabLewat);
        assert.equal(tabLewat.getAttribute('tabindex'), '0');
        assert.equal(riwayatReplace.length, 0);

        const evEnter = tabLewat.dispatchEvent({ type: 'keydown', key: 'Enter' });
        const evSpace = tabLewat.dispatchEvent({ type: 'keydown', key: ' ' });
        assert.equal(evEnter.defaultPrevented, false);
        assert.equal(evSpace.defaultPrevented, false);

        tabLewat.click();
        assert.equal(tabLewat.getAttribute('aria-selected'), 'true');
        assert.equal(tabLewat.getAttribute('tabindex'), '0');
        assert.equal(dom.panels.get('lewat').hasAttribute('hidden'), false);
        assert.equal(dom.panels.get('agenda').getAttribute('hidden'), 'until-found');
        assert.equal(dom.panels.get('rutin').getAttribute('hidden'), 'until-found');
        assert.equal(riwayatReplace.at(-1).url, '/events?bagian=lewat');

        komponen.destroy();
    });
});

test('event beforematch pada panel tersembunyi memilih tab panel itu tanpa memindah fokus', () => {
    const dom = buatDomKegiatan({ aktif: 'agenda' });

    denganLingkungan({ desktop: false }, dom, ({ riwayatReplace }) => {
        const komponen = tabHalaman(OPSI_KEGIATAN);
        komponen.$el = dom.akar;
        komponen.init();

        dom.isiPanel.get('lewat').dispatchEvent({ type: 'beforematch' });

        assert.equal(dom.tabs.get('lewat').getAttribute('aria-selected'), 'true');
        assert.equal(dom.tabs.get('lewat').getAttribute('tabindex'), '0');
        assert.equal(dom.tabs.get('agenda').getAttribute('aria-selected'), 'false');
        assert.equal(dom.tabs.get('agenda').getAttribute('tabindex'), '-1');
        assert.equal(dom.panels.get('lewat').hasAttribute('hidden'), false);
        assert.equal(dom.panels.get('agenda').getAttribute('hidden'), 'until-found');
        assert.equal(dom.panels.get('rutin').getAttribute('hidden'), 'until-found');
        assert.equal(riwayatReplace.length, 1);
        assert.equal(riwayatReplace[0].url, '/events?bagian=lewat');
        assert.equal(dom.fokusLog.length, 0);
        assert.equal(dom.gulirLog.length, 0);

        komponen.destroy();
    });
});

test('dengan penuhDesktop true, saat matchMedia (min-width: 1080px) cocok semua panel tanpa hidden dan role, lalu pulih saat <1080px', () => {
    const dom = buatDomKegiatan({ aktif: 'agenda' });

    denganLingkungan({ desktop: true }, dom, ({ mediaQueries, ubahDesktop, pendengarMedia }) => {
        const komponen = tabHalaman(OPSI_KEGIATAN);
        komponen.$el = dom.akar;
        komponen.init();

        assert.ok(mediaQueries.includes('(min-width: 1080px)'));

        for (const [kunci, heading] of [
            ['agenda', 'agenda-heading'],
            ['rutin', 'kegiatan-rutin-heading'],
            ['lewat', 'sudah-lewat-heading'],
        ]) {
            const panel = dom.panels.get(kunci);
            assert.equal(panel.hasAttribute('hidden'), false, `${kunci} tidak boleh hidden di desktop`);
            assert.equal(panel.hasAttribute('role'), false, `${kunci} tidak boleh punya role di desktop`);
            assert.equal(panel.getAttribute('aria-labelledby'), heading);
        }

        ubahDesktop(false);
        assert.equal(dom.panels.get('agenda').getAttribute('role'), 'tabpanel');
        assert.equal(dom.panels.get('agenda').getAttribute('aria-labelledby'), 'tab-agenda');
        assert.equal(dom.panels.get('agenda').hasAttribute('hidden'), false);
        assert.equal(dom.panels.get('rutin').getAttribute('role'), 'tabpanel');
        assert.equal(dom.panels.get('rutin').getAttribute('aria-labelledby'), 'tab-rutin');
        assert.equal(dom.panels.get('rutin').getAttribute('hidden'), 'until-found');
        assert.equal(dom.panels.get('lewat').getAttribute('role'), 'tabpanel');
        assert.equal(dom.panels.get('lewat').getAttribute('aria-labelledby'), 'tab-lewat');
        assert.equal(dom.panels.get('lewat').getAttribute('hidden'), 'until-found');

        dom.tabs.get('rutin').click();
        ubahDesktop(true);
        for (const panel of dom.panels.values()) {
            assert.equal(panel.hasAttribute('hidden'), false);
            assert.equal(panel.hasAttribute('role'), false);
        }

        ubahDesktop(false);
        assert.equal(dom.panels.get('rutin').hasAttribute('hidden'), false);
        assert.equal(dom.panels.get('agenda').getAttribute('hidden'), 'until-found');
        assert.equal(dom.panels.get('lewat').getAttribute('hidden'), 'until-found');
        assert.equal(dom.panels.get('rutin').getAttribute('role'), 'tabpanel');

        komponen.destroy();
        assert.equal(pendengarMedia.size, 0);
    });
});

test('klik tab saat wadah tab menempel menggulir judul ke tampilan, dan destroy melepas semua pendengar', () => {
    const dom = buatDomKegiatan({ aktif: 'agenda', topWadahTab: 0 });

    denganLingkungan({ desktop: false }, dom, ({ riwayatReplace }) => {
        const komponen = tabHalaman(OPSI_KEGIATAN);
        komponen.$el = dom.akar;
        komponen.init();

        dom.tabs.get('rutin').click();
        assert.equal(dom.gulirLog.length, 1);
        assert.equal(dom.gulirLog[0], dom.judul);

        komponen.destroy();

        dom.tabs.get('lewat').click();
        assert.equal(dom.tabs.get('rutin').getAttribute('aria-selected'), 'true');
        assert.equal(riwayatReplace.length, 1);
    });
});

test('dengan penuhDesktop false, di media >=1080px panel nonaktif tetap hidden dan ber-role tabpanel serta pindah tab tanpa parameter hapus berjalan di klien', () => {
    const dom = buatDomDonatur({ aktif: 'terbaru' });

    denganLingkungan(
        { pathname: '/donors', search: '?bulan=2026-11&tab=terbaru', desktop: true, livewire: true },
        dom,
        ({ riwayatReplace, navigasiLivewire, lokasiAssign, ubahDesktop, pendengarMedia }) => {
            const komponen = tabHalaman(OPSI_DONATUR);
            komponen.$el = dom.akar;
            komponen.init();

            assert.equal(dom.panels.get('terbaru').hasAttribute('hidden'), false);
            assert.equal(dom.panels.get('terbaru').getAttribute('role'), 'tabpanel');
            assert.equal(dom.panels.get('terbaru').getAttribute('aria-labelledby'), 'tab-terbaru');

            for (const nonaktif of ['terbesar', 'rutin']) {
                const panel = dom.panels.get(nonaktif);
                assert.equal(panel.getAttribute('hidden'), 'until-found');
                assert.equal(panel.getAttribute('role'), 'tabpanel');
                assert.equal(panel.getAttribute('aria-labelledby'), `tab-${nonaktif}`);
            }

            dom.tabs.get('terbesar').click();
            assert.equal(dom.panels.get('terbesar').hasAttribute('hidden'), false);
            assert.equal(dom.panels.get('terbesar').getAttribute('role'), 'tabpanel');
            assert.equal(dom.panels.get('terbaru').getAttribute('hidden'), 'until-found');
            assert.equal(dom.panels.get('terbaru').getAttribute('role'), 'tabpanel');
            assert.equal(dom.panels.get('rutin').getAttribute('hidden'), 'until-found');
            assert.equal(dom.panels.get('rutin').getAttribute('role'), 'tabpanel');
            assert.equal(riwayatReplace.at(-1).url, '/donors?bulan=2026-11&tab=terbesar');
            assert.deepEqual(navigasiLivewire, []);
            assert.deepEqual(lokasiAssign, []);

            ubahDesktop(false);
            ubahDesktop(true);
            assert.equal(dom.panels.get('terbesar').hasAttribute('hidden'), false);
            assert.equal(dom.panels.get('terbaru').getAttribute('hidden'), 'until-found');
            assert.equal(dom.panels.get('terbaru').getAttribute('role'), 'tabpanel');

            komponen.destroy();
            assert.equal(pendengarMedia.size, 0);
        },
    );
});

test('pilih memanggil Livewire.navigate tanpa mengganti panel di klien saat salah satu parameter hapus ada di query', () => {
    const dom = buatDomDonatur({ aktif: 'terbaru', topWadahTab: 0 });

    denganLingkungan(
        {
            pathname: '/donors',
            search: '?bulan=2026-11&tab=terbaru&halaman=3',
            hash: '#daftar',
            desktop: false,
            livewire: true,
        },
        dom,
        ({ riwayatReplace, navigasiLivewire, lokasiAssign }) => {
            const komponen = tabHalaman(OPSI_DONATUR);
            komponen.$el = dom.akar;
            komponen.init();

            dom.tabs.get('terbesar').click();

            assert.deepEqual(navigasiLivewire, ['/donors?bulan=2026-11&tab=terbesar#daftar']);
            assert.deepEqual(lokasiAssign, []);
            assert.deepEqual(riwayatReplace, []);
            assert.equal(komponen.bagian, 'terbaru');
            assert.equal(dom.tabs.get('terbaru').getAttribute('aria-selected'), 'true');
            assert.equal(dom.tabs.get('terbaru').getAttribute('tabindex'), '0');
            assert.equal(dom.tabs.get('terbesar').getAttribute('aria-selected'), 'false');
            assert.equal(dom.tabs.get('terbesar').getAttribute('tabindex'), '-1');
            assert.equal(dom.panels.get('terbaru').hasAttribute('hidden'), false);
            assert.equal(dom.panels.get('terbesar').getAttribute('hidden'), 'until-found');
            assert.equal(dom.fokusLog.length, 0);
            assert.equal(dom.gulirLog.length, 0);

            komponen.destroy();
        },
    );
});

test('pilih memakai window.location.assign tanpa mengganti panel di klien saat parameter hapus ada dan Livewire.navigate tidak tersedia', () => {
    const dom = buatDomDonatur({ aktif: 'terbaru', topWadahTab: 0 });

    denganLingkungan(
        { pathname: '/donors', search: '?bulan=2026-11&tab=terbaru&halaman=2', desktop: true, livewire: false },
        dom,
        ({ riwayatReplace, navigasiLivewire, lokasiAssign }) => {
            const komponen = tabHalaman(OPSI_DONATUR);
            komponen.$el = dom.akar;
            komponen.init();

            dom.tabs.get('rutin').click();

            assert.deepEqual(lokasiAssign, ['/donors?bulan=2026-11&tab=rutin']);
            assert.deepEqual(navigasiLivewire, []);
            assert.deepEqual(riwayatReplace, []);
            assert.equal(komponen.bagian, 'terbaru');
            assert.equal(dom.tabs.get('terbaru').getAttribute('aria-selected'), 'true');
            assert.equal(dom.tabs.get('rutin').getAttribute('aria-selected'), 'false');
            assert.equal(dom.panels.get('terbaru').hasAttribute('hidden'), false);
            assert.equal(dom.panels.get('rutin').getAttribute('hidden'), 'until-found');
            assert.equal(dom.fokusLog.length, 0);
            assert.equal(dom.gulirLog.length, 0);

            komponen.destroy();
        },
    );

    const domTanpaNavigate = buatDomDonatur({ aktif: 'terbaru' });

    denganLingkungan(
        { pathname: '/donors', search: '?saring=1', desktop: false, livewire: {} },
        domTanpaNavigate,
        ({ riwayatReplace, lokasiAssign }) => {
            const komponen = tabHalaman({ ...OPSI_DONATUR, hapus: ['halaman', 'saring'] });
            komponen.$el = domTanpaNavigate.akar;
            komponen.init();

            domTanpaNavigate.tabs.get('terbesar').click();

            assert.deepEqual(lokasiAssign, ['/donors?tab=terbesar']);
            assert.deepEqual(riwayatReplace, []);
            assert.equal(komponen.bagian, 'terbaru');
            assert.equal(domTanpaNavigate.panels.get('terbaru').hasAttribute('hidden'), false);
            assert.equal(domTanpaNavigate.panels.get('terbesar').getAttribute('hidden'), 'until-found');

            komponen.destroy();
        },
    );
});

test('pilih tetap mengganti panel di klien tanpa navigasi server saat parameter hapus tidak ada atau hapus kosong', () => {
    const domDonatur = buatDomDonatur({ aktif: 'terbaru' });

    denganLingkungan(
        { pathname: '/donors', search: '?bulan=2026-11&halaman_lain=2', desktop: false, livewire: true },
        domDonatur,
        ({ riwayatReplace, navigasiLivewire, lokasiAssign }) => {
            const komponen = tabHalaman(OPSI_DONATUR);
            komponen.$el = domDonatur.akar;
            komponen.init();

            domDonatur.tabs.get('terbesar').click();

            assert.deepEqual(navigasiLivewire, []);
            assert.deepEqual(lokasiAssign, []);
            assert.equal(riwayatReplace.at(-1).url, '/donors?bulan=2026-11&halaman_lain=2&tab=terbesar');
            assert.equal(komponen.bagian, 'terbesar');
            assert.equal(domDonatur.panels.get('terbesar').hasAttribute('hidden'), false);
            assert.equal(domDonatur.panels.get('terbaru').getAttribute('hidden'), 'until-found');

            komponen.destroy();
        },
    );

    const domKegiatan = buatDomKegiatan({ aktif: 'agenda' });

    denganLingkungan(
        { pathname: '/events', search: '?halaman=2&page=3', desktop: false, livewire: true },
        domKegiatan,
        ({ riwayatReplace, navigasiLivewire, lokasiAssign }) => {
            const komponen = tabHalaman(OPSI_KEGIATAN);
            komponen.$el = domKegiatan.akar;
            komponen.init();

            domKegiatan.tabs.get('rutin').click();

            assert.deepEqual(navigasiLivewire, []);
            assert.deepEqual(lokasiAssign, []);
            assert.equal(riwayatReplace.at(-1).url, '/events?halaman=2&page=3&bagian=rutin');
            assert.equal(komponen.bagian, 'rutin');
            assert.equal(domKegiatan.panels.get('rutin').hasAttribute('hidden'), false);
            assert.equal(domKegiatan.panels.get('agenda').getAttribute('hidden'), 'until-found');

            komponen.destroy();
        },
    );
});

test('gulir sesudah klik memakai selector judul dan wadah dari konfigurasi, dan aman bila keduanya null', () => {
    const domDonatur = buatDomDonatur({ aktif: 'terbaru', topWadahTab: 0 });

    denganLingkungan({ pathname: '/donors', desktop: false }, domDonatur, () => {
        const komponen = tabHalaman(OPSI_DONATUR);
        komponen.$el = domDonatur.akar;
        komponen.init();

        domDonatur.tabs.get('rutin').click();
        assert.equal(domDonatur.gulirLog.length, 1);
        assert.equal(domDonatur.gulirLog[0], domDonatur.judul);

        komponen.destroy();
    });

    const domTanpaSelector = buatDomDonatur({ aktif: 'terbaru', topWadahTab: 0 });

    denganLingkungan({ pathname: '/donors', desktop: true }, domTanpaSelector, () => {
        const komponen = tabHalaman({
            sah: ['terbaru', 'terbesar', 'rutin'],
            bawaan: 'terbaru',
            param: 'tab',
        });
        komponen.$el = domTanpaSelector.akar;
        komponen.init();

        assert.equal(domTanpaSelector.panels.get('terbesar').getAttribute('hidden'), 'until-found');
        assert.equal(domTanpaSelector.panels.get('terbesar').getAttribute('role'), 'tabpanel');

        domTanpaSelector.tabs.get('terbesar').click();
        assert.equal(domTanpaSelector.gulirLog.length, 0);

        komponen.destroy();
    });
});

test('bagianDariDom memakai parameter query sesuai opsi param saat tidak ada tab aria-selected="true"', () => {
    const dom = buatDomDonatur({ aktif: null });

    denganLingkungan({ pathname: '/donors', search: '?tab=rutin', desktop: false }, dom, () => {
        const komponen = tabHalaman(OPSI_DONATUR);
        komponen.$el = dom.akar;
        komponen.init();

        assert.equal(komponen.bagian, 'rutin');
        assert.equal(dom.panels.get('rutin').hasAttribute('hidden'), false);
        assert.equal(dom.panels.get('terbaru').getAttribute('hidden'), 'until-found');

        komponen.destroy();
    });
});

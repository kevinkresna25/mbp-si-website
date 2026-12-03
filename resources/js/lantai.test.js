import assert from 'node:assert/strict';
import test from 'node:test';
import { menit, tinggiMatahari, warnaLangit, warnaLantai } from './langit.js';
import { mulaiLantai, pasangLantai, warnaLantaiPada } from './lantai.js';

const JADWAL = {
    subuh: '03:41',
    terbit: '05:02',
    zuhur: '11:21',
    asar: '14:47',
    maghrib: '17:37',
    isya: '18:53',
};

function buatLingkungan({
    dataJadwal = JSON.stringify(JADWAL),
    adaBeranda = false,
    search = '',
    transisiAwal = '',
} = {}) {
    const jejak = [];
    const properti = {};
    let nilaiTransisi = transisiAwal;

    const style = {
        get transition() {
            return nilaiTransisi;
        },
        set transition(v) {
            nilaiTransisi = v;
            jejak.push(['transition', v]);
        },
        setProperty(kunci, nilai) {
            properti[kunci] = nilai;
            this[kunci] = nilai;
            jejak.push(['setProperty', kunci, nilai, nilaiTransisi]);
        },
    };

    const documentElement = {
        style,
        get offsetHeight() {
            jejak.push(['offsetHeight', nilaiTransisi]);
            return 800;
        },
    };

    const body = {
        getAttribute(nama) {
            if (nama === 'data-jadwal') return dataJadwal;
            return null;
        },
    };

    const intervalTerdaftar = [];
    const intervalDihapus = [];
    let idBerikutnya = 1;

    const win = {
        location: { search },
        document: {
            documentElement,
            body,
            querySelector(selektor) {
                if (selektor === '[x-data^="atapSujud"]' && adaBeranda) {
                    return { tagName: 'DIV' };
                }
                return null;
            },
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

    return { win, jejak, properti, style, intervalTerdaftar, intervalDihapus };
}

test('warnaLantaiPada cocok dengan warnaLantai dan warnaLangit pada pagi, siang, dan malam', () => {
    for (const jam of ['06:00', '12:30', '21:30']) {
        const n = menit(jam);
        const alt = tinggiMatahari(n, JADWAL);
        const pagi = n < menit(JADWAL.zuhur);
        const diharapkan = warnaLantai(alt, warnaLangit(alt, pagi));

        assert.equal(warnaLantaiPada(JADWAL, n), diharapkan);
    }

    assert.notEqual(warnaLantaiPada(JADWAL, menit('12:30')), warnaLantaiPada(JADWAL, menit('21:30')));
});

test('pasangLantai tanpa tanpaTransisi memasang --lantai tanpa menyentuh transition atau offsetHeight', () => {
    const { win, jejak, properti } = buatLingkungan();
    const n = menit('12:30');
    const diharapkan = warnaLantaiPada(JADWAL, n);

    pasangLantai(win.document, JADWAL, n);

    assert.equal(properti['--lantai'], diharapkan);
    assert.deepEqual(jejak, [['setProperty', '--lantai', diharapkan, '']]);
});

test('pasangLantai dengan tanpaTransisi mematikan transition, membaca offsetHeight, lalu mengembalikan nilai semula', () => {
    const { win, jejak, properti, style } = buatLingkungan({ transisiAwal: 'opacity 0.2s' });
    const n = menit('21:30');
    const diharapkan = warnaLantaiPada(JADWAL, n);

    pasangLantai(win.document, JADWAL, n, { tanpaTransisi: true });

    assert.equal(properti['--lantai'], diharapkan);
    assert.equal(style.transition, 'opacity 0.2s');
    assert.deepEqual(jejak, [
        ['transition', 'none'],
        ['setProperty', '--lantai', diharapkan, 'none'],
        ['offsetHeight', 'none'],
        ['transition', 'opacity 0.2s'],
    ]);
});

test('mulaiLantai memasang --lantai dari data-jadwal tanpa transisi pertama kali dan mengulang tiap 60 detik', () => {
    const { win, jejak, properti, style, intervalTerdaftar, intervalDihapus } = buatLingkungan();

    const hentikan = mulaiLantai(win);

    assert.match(properti['--lantai'], /^#[0-9a-f]{6}$/);
    assert.equal(style.transition, '');
    assert.deepEqual(jejak, [
        ['transition', 'none'],
        ['setProperty', '--lantai', properti['--lantai'], 'none'],
        ['offsetHeight', 'none'],
        ['transition', ''],
    ]);
    assert.equal(intervalTerdaftar.length, 1);
    assert.equal(intervalTerdaftar[0].ms, 60_000);

    jejak.length = 0;
    intervalTerdaftar[0].fn();
    assert.equal(jejak.length, 1);
    assert.equal(jejak[0][0], 'setProperty');
    assert.equal(jejak[0][1], '--lantai');
    assert.equal(jejak[0][3], '');

    hentikan();
    assert.deepEqual(intervalDihapus, [intervalTerdaftar[0].id]);
});

test('mulaiLantai tidak memasang apa pun bila ada elemen [x-data^="atapSujud"]', () => {
    const { win, jejak, properti, intervalTerdaftar } = buatLingkungan({ adaBeranda: true });

    const hentikan = mulaiLantai(win);

    assert.equal(typeof hentikan, 'function');
    assert.equal(properti['--lantai'], undefined);
    assert.deepEqual(jejak, []);
    assert.equal(intervalTerdaftar.length, 0);
    assert.doesNotThrow(() => hentikan());
});

test('mulaiLantai tidak melempar dan tidak memasang apa pun bila data-jadwal kosong atau rusak', () => {
    const kasus = [
        null,
        '',
        '   ',
        '{rusak',
        'null',
        '{}',
        '{"subuh":"99:99","terbit":"05:02","zuhur":"11:21","maghrib":"17:37","isya":"18:53"}',
    ];

    for (const dataJadwal of kasus) {
        const { win, jejak, properti, intervalTerdaftar } = buatLingkungan({ dataJadwal });
        let hentikan;

        assert.doesNotThrow(() => {
            hentikan = mulaiLantai(win);
        });
        assert.equal(typeof hentikan, 'function');
        assert.equal(properti['--lantai'], undefined);
        assert.deepEqual(jejak, []);
        assert.equal(intervalTerdaftar.length, 0);
    }
});

test('mulaiLantai memakai menit 1290 untuk parameter ?jam=21:30', () => {
    const { win, jejak, properti, style, intervalTerdaftar } = buatLingkungan({ search: '?jam=21:30' });
    const diharapkan = warnaLantaiPada(JADWAL, 1290);

    const hentikan = mulaiLantai(win);

    assert.equal(typeof hentikan, 'function');
    assert.equal(properti['--lantai'], diharapkan);
    assert.equal(style.transition, '');
    assert.deepEqual(jejak, [
        ['transition', 'none'],
        ['setProperty', '--lantai', diharapkan, 'none'],
        ['offsetHeight', 'none'],
        ['transition', ''],
    ]);
    assert.equal(intervalTerdaftar.length, 0);
});

test('mulaiLantai mengabaikan parameter ?jam yang tidak valid dan memakai waktuWib', () => {
    const { win, properti, intervalTerdaftar } = buatLingkungan({ search: '?jam=25:99' });

    const hentikan = mulaiLantai(win);

    assert.match(properti['--lantai'], /^#[0-9a-f]{6}$/);
    assert.equal(intervalTerdaftar.length, 1);
    hentikan();
});

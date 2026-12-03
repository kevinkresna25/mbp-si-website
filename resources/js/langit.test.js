import assert from 'node:assert/strict';
import test from 'node:test';
import {
    jepitX,
    keadaan,
    menit,
    menitWib,
    parseJam,
    pilihTeks,
    teksSisa,
    tinggiMatahari,
    tinggiMenara,
    waktuWib,
    warnaLangit,
    warnaLantai,
    BATU,
    BATU_MALAM,
} from './langit.js';

const JADWAL = {
    subuh: '03:52',
    terbit: '05:10',
    zuhur: '11:21',
    asar: '14:46',
    maghrib: '17:49',
    isya: '19:03',
};

const hexKeRgb = (h) => [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16));

const luminansi = (h) => {
    const [r, g, b] = hexKeRgb(h).map((v) => {
        const s = v / 255;
        return s <= 0.03928 ? s / 12.92 : ((s + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
};

const rasioKontras = (a, b) => {
    const x = luminansi(a);
    const y = luminansi(b);
    return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
};

test('menit mengonversi jam HH:MM menjadi menit sejak tengah malam', () => {
    assert.equal(menit('00:00'), 0);
    assert.equal(menit('03:52'), 232);
    assert.equal(menit('13:30'), 810);
});

test('parseJam mengurai string jam HH:MM menjadi menit dan mengembalikan null bila tidak valid', () => {
    assert.equal(parseJam('05:07'), 307);
    assert.equal(parseJam(' 5:07 '), 307);
    assert.equal(parseJam('00:00'), 0);
    assert.equal(parseJam('23:59'), 1439);
    assert.equal(parseJam('24:00'), null);
    assert.equal(parseJam('7:60'), null);
    assert.equal(parseJam('abc'), null);
    assert.equal(parseJam(''), null);
    assert.equal(parseJam(null), null);
    assert.equal(parseJam(undefined), null);
});

test('tinggiMatahari mengikuti titik acuan jadwal sholat', () => {
    const titik = [
        ['subuh', -20],
        ['terbit', -1],
        ['zuhur', 75],
        ['maghrib', -1],
        ['isya', -18],
    ];

    for (const [kunci, target] of titik) {
        const hasil = tinggiMatahari(menit(JADWAL[kunci]), JADWAL);
        assert.ok(
            Math.abs(hasil - target) <= 0.01,
            `${kunci}: diharapkan ~${target}, didapat ${hasil}`,
        );
    }

    const tengahMalam = tinggiMatahari(0, JADWAL);
    assert.ok(tengahMalam >= -60 && tengahMalam <= -18);
});

test('warnaLangit membedakan pagi dan petang serta mengembalikan tiga hex', () => {
    assert.deepEqual(warnaLangit(-60, true), ['#03050f', '#070b1f', '#0f1733']);
    assert.deepEqual(warnaLangit(75, false), ['#1767b8', '#3171a6', '#86c1ee']);

    const pagi = warnaLangit(-1, true);
    const petang = warnaLangit(-1, false);
    assert.equal(pagi[2], '#f2a37e');
    assert.equal(petang[2], '#e86a3a');

    const antara = warnaLangit(13, true);
    assert.equal(antara.length, 3);
    for (const warna of antara) {
        assert.match(warna, /^#[0-9a-f]{6}$/);
    }
});

test('warnaLangit menjepit ketinggian di luar rentang tabel', () => {
    assert.deepEqual(warnaLangit(80, true), warnaLangit(75, true));
    assert.deepEqual(warnaLangit(-70, false), warnaLangit(-60, false));
});

test('pilihTeks memilih gading pada latar gelap dan tinta pada latar terang', () => {
    assert.equal(pilihTeks('#03050f'), '#f4f1ea');
    assert.equal(pilihTeks('#f5cf9c'), '#10213a');
});

test('pilihTeks dengan array memilih warna teks dengan kontras minimum terbesar', () => {
    // Pada #3d6aa6 gading lebih kontras, tetapi bersama #f5cf9c kontras minimum tinta lebih besar.
    assert.equal(pilihTeks(['#3d6aa6', '#f5cf9c']), '#10213a');
    // Pada #90a8c0 tinta lebih kontras, tetapi bersama #03050f kontras minimum gading lebih besar.
    assert.equal(pilihTeks(['#90a8c0', '#03050f']), '#f4f1ea');
    assert.equal(pilihTeks(['#03050f']), '#f4f1ea');
    assert.equal(pilihTeks(['#f5cf9c']), '#10213a');
});

test('langit ketinggian 6..75 derajat memenuhi kontras teks >= 4.5 dan aksen >= 3', () => {
    for (const pagi of [true, false]) {
        const fase = pagi ? 'PAGI' : 'PETANG';

        for (const stop of [6, 20, 40, 75]) {
            const [atas, tengah] = warnaLangit(stop, pagi);
            const kontrasAtas = rasioKontras('#f4f1ea', atas);
            const kontrasTengah = rasioKontras('#f4f1ea', tengah);

            assert.ok(
                kontrasAtas >= 4.6,
                `${fase} stop=${stop}: kontras gading terhadap atas ${atas} hanya ${kontrasAtas.toFixed(3)}:1 (< 4.6)`,
            );
            assert.ok(
                kontrasTengah >= 4.6,
                `${fase} stop=${stop}: kontras gading terhadap tengah ${tengah} hanya ${kontrasTengah.toFixed(3)}:1 (< 4.6)`,
            );
        }

        for (let alt = 6; alt <= 75; alt += 1) {
            const [atas, tengah] = warnaLangit(alt, pagi);
            const teks = pilihTeks([atas, tengah]);
            const aksen = teks === '#f4f1ea' ? '#f0d3a0' : '#6e4a12';

            const kontrasAtas = rasioKontras(teks, atas);
            const kontrasTengah = rasioKontras(teks, tengah);
            const kontrasAksen = rasioKontras(aksen, tengah);

            assert.ok(
                kontrasAtas >= 4.5,
                `${fase} alt=${alt}: kontras ${teks} terhadap atas ${atas} hanya ${kontrasAtas.toFixed(2)}:1`,
            );
            assert.ok(
                kontrasTengah >= 4.5,
                `${fase} alt=${alt}: kontras ${teks} terhadap tengah ${tengah} hanya ${kontrasTengah.toFixed(2)}:1`,
            );
            assert.ok(
                kontrasAksen >= 3,
                `${fase} alt=${alt}: kontras aksen ${aksen} terhadap tengah ${tengah} hanya ${kontrasAksen.toFixed(2)}:1`,
            );
        }
    }
});

test('langit semua ketinggian (fajar dan senja juga) memenuhi kontras teks >= 4.5 dan aksen >= 3', () => {
    for (const pagi of [true, false]) {
        for (let alt = -60; alt <= 75; alt += 0.25) {
            const [atas, tengah] = warnaLangit(alt, pagi);
            const teks = pilihTeks([atas, tengah]);
            const aksen = teks === '#f4f1ea' ? '#f0d3a0' : '#6e4a12';
            const fase = `${pagi ? 'PAGI' : 'PETANG'} alt=${alt}`;

            for (const [nama, latar] of [['atas', atas], ['tengah', tengah]]) {
                const r = rasioKontras(teks, latar);
                assert.ok(r >= 4.5, `${fase}: teks ${teks} terhadap ${nama} ${latar} hanya ${r.toFixed(2)}:1`);
                const ra = rasioKontras(aksen, latar);
                assert.ok(ra >= 3, `${fase}: aksen ${aksen} terhadap ${nama} ${latar} hanya ${ra.toFixed(2)}:1`);
            }
        }
    }
});

test('keadaan menghitung waktu berikutnya, sisa menit, langit, dan label Jumat', () => {
    const siang = keadaan(menit('13:30'), JADWAL, false);
    assert.equal(siang.berikut, 2);
    assert.deepEqual(siang.lima[siang.berikut], ['Asar', '14:46']);
    assert.equal(siang.besok, false);
    assert.equal(siang.sisa, 76);
    assert.equal(siang.langit, 'siang');
    assert.equal(siang.lima[1][0], 'Zuhur');
    assert.equal(teksSisa(siang.sisa), '1 jam 16 menit lagi');

    const malam = keadaan(menit('20:00'), JADWAL, false);
    assert.equal(malam.besok, true);
    assert.equal(malam.berikut, 0);
    assert.deepEqual(malam.lima[malam.berikut], ['Subuh', '03:52']);
    assert.equal(malam.langit, 'isya');

    const jumat = keadaan(menit('10:00'), JADWAL, true);
    assert.equal(jumat.lima[1][0], 'Jumat');
});

test('teksSisa menyamai format server termasuk kurang dari 1 menit dan jam bulat', () => {
    assert.equal(teksSisa(0), 'kurang dari 1 menit lagi');
    assert.equal(teksSisa(1), '1 menit lagi');
    assert.equal(teksSisa(45), '45 menit lagi');
    assert.equal(teksSisa(60), '1 jam lagi');
    assert.equal(teksSisa(76), '1 jam 16 menit lagi');
});

test('menitWib mengonversi Date ke menit Asia/Jakarta', () => {
    assert.equal(menitWib(new Date('2026-12-01T06:30:00Z')), 810);
    assert.equal(menitWib(new Date('2026-12-01T17:00:00Z')), 0);
});

test('waktuWib mengembalikan tanggal, jam, menit, dan detik dalam Asia/Jakarta', () => {
    assert.deepEqual(waktuWib(new Date('2026-12-01T06:30:45Z')), {
        tanggal: '2026-12-01',
        jam: 13,
        menit: 30,
        detik: 45,
    });
    assert.deepEqual(waktuWib(new Date('2026-12-01T17:00:05Z')), {
        tanggal: '2026-12-02',
        jam: 0,
        menit: 0,
        detik: 5,
    });
});

test('jepitX menjaga label waktu tetap di dalam tepi kiri dan kanan atap', () => {
    assert.equal(jepitX(28.8, 64, 320), 36);
    assert.equal(jepitX(300, 64, 320), 284);
    assert.equal(jepitX(160, 50, 320), 160);
    assert.equal(jepitX(36, 64, 320), 36);
    assert.equal(jepitX(284, 64, 320), 284);
    assert.equal(jepitX(10, 100, 80), 40);
});

test('tinggiMenara menjepit jarak alas ke batas atas di antara min dan maks', () => {
    assert.equal(tinggiMenara(240, 40, 150, 96), 150);
    assert.equal(tinggiMenara(240, 110, 150, 96), 130);
    assert.equal(tinggiMenara(240, 200, 150, 96), 96);
    assert.equal(tinggiMenara(240, -Infinity, 150, 96), 150);
    assert.equal(tinggiMenara(110, -20, 150, 96), 130);
    assert.equal(tinggiMenara(140, -Infinity, 110, 72), 110);
});

test('warnaLantai mengembalikan hex #rrggbb dan cocok dengan campuran puncak siang', () => {
    assert.equal(BATU, '#ece8e1');
    assert.equal(BATU_MALAM, '#cdc7be');

    const puncak = warnaLantai(75, warnaLangit(75, true));
    assert.match(puncak, /^#[0-9a-f]{6}$/);
    // Pada alt 75 (PAGI), terang = 1 sehingga dasar = #ece8e1; campur(#ece8e1, #86c1ee, 0.14) = #dee3e3 (kontras >= 4.5).
    assert.equal(puncak, '#dee3e3');
});

test('warnaLantai lebih gelap pada malam (alt -40) dibandingkan siang (alt 40)', () => {
    for (const pagi of [true, false]) {
        const fase = pagi ? 'PAGI' : 'PETANG';
        const malam = warnaLantai(-40, warnaLangit(-40, pagi));
        const siang = warnaLantai(40, warnaLangit(40, pagi));

        assert.ok(
            luminansi(malam) < luminansi(siang),
            `${fase}: luminans malam ${malam} (${luminansi(malam).toFixed(4)}) harus lebih kecil dari siang ${siang} (${luminansi(siang).toFixed(4)})`,
        );
    }
});

test('warnaLantai memenuhi kontras redup, emas-teks, dan teks utama di seluruh ketinggian -60..75', () => {
    for (const pagi of [true, false]) {
        const fase = pagi ? 'PAGI' : 'PETANG';

        for (let alt = -60; alt <= 75; alt += 1) {
            const lantai = warnaLantai(alt, warnaLangit(alt, pagi));
            assert.match(lantai, /^#[0-9a-f]{6}$/, `${fase} alt=${alt}: hasil ${lantai} bukan hex #rrggbb`);

            const kontrasRedup = rasioKontras('#5a5650', lantai);
            const kontrasEmas = rasioKontras('#6e4f2a', lantai);
            const kontrasTeks = rasioKontras('#23252b', lantai);

            assert.ok(
                kontrasRedup >= 4.5,
                `${fase} alt=${alt}: kontras redup #5a5650 terhadap ${lantai} hanya ${kontrasRedup.toFixed(2)}:1`,
            );
            assert.ok(
                kontrasEmas >= 4.5,
                `${fase} alt=${alt}: kontras emas-teks #6e4f2a terhadap ${lantai} hanya ${kontrasEmas.toFixed(2)}:1`,
            );
            assert.ok(
                kontrasTeks >= 7,
                `${fase} alt=${alt}: kontras teks #23252b terhadap ${lantai} hanya ${kontrasTeks.toFixed(2)}:1`,
            );
        }
    }
});

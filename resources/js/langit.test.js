import assert from 'node:assert/strict';
import test from 'node:test';
import {
    jepitX,
    keadaan,
    menit,
    menitWib,
    pilihTeks,
    teksSisa,
    tinggiMatahari,
    waktuWib,
    warnaLangit,
} from './langit.js';

const JADWAL = {
    subuh: '03:52',
    terbit: '05:10',
    zuhur: '11:21',
    asar: '14:46',
    maghrib: '17:49',
    isya: '19:03',
};

test('menit mengonversi jam HH:MM menjadi menit sejak tengah malam', () => {
    assert.equal(menit('00:00'), 0);
    assert.equal(menit('03:52'), 232);
    assert.equal(menit('13:30'), 810);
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
    assert.deepEqual(warnaLangit(75, false), ['#1767b8', '#3f92d6', '#86c1ee']);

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

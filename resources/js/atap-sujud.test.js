import assert from 'node:assert/strict';
import test from 'node:test';
import atapSujud from './atap-sujud.js';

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

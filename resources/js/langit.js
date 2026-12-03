// Puncak matahari Desember di Surabaya hampir tegak lurus.
export const PUNCAK = 75;

// Warna dasar lantai mode terang (siang hangat, malam redup).
export const BATU = '#ece8e1';
export const BATU_MALAM = '#cdc7be';

// Warna [atas, tengah, bawah] per ketinggian matahari. Pagi lebih jernih; petang lebih merah (syafaq ahmar).
export const PAGI = [
    [-60, '#03050f', '#070b1f', '#0f1733'],
    [-20, '#060a1c', '#111a3d', '#2a3366'],
    [-12, '#0d1636', '#283066', '#5d568a'],
    [-6, '#1b2a5c', '#4a4f8a', '#b07a9e'],
    [-1, '#2c4a85', '#7f86b8', '#f2a37e'],
    [6, '#3d6ea9', '#576f88', '#f5cf9c'],
    [20, '#2c6fb2', '#427198', '#a9cfee'],
    [40, '#1f6ebc', '#3771a1', '#94c7ef'],
    [75, '#1767b8', '#3171a6', '#86c1ee'],
];

export const PETANG = [
    [-60, '#03050f', '#070b1f', '#0f1733'],
    [-18, '#050816', '#0e1430', '#1d2246'],
    [-12, '#0a0f26', '#241d40', '#4a2a3a'],
    [-6, '#1a2050', '#4a2f5c', '#a8483a'],
    [-1, '#2a3a72', '#7a5378', '#e86a3a'],
    [6, '#3d6aa6', '#836663', '#f2a65a'],
    [20, '#2c6fb2', '#427198', '#a9cfee'],
    [40, '#1f6ebc', '#3771a1', '#94c7ef'],
    [75, '#1767b8', '#3171a6', '#86c1ee'],
];

const FORMAT_WIB = new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Asia/Jakarta',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hourCycle: 'h23',
});

const hex = (h) => [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16));
const keHex = (c) => `#${c.map((v) => Math.round(v).toString(16).padStart(2, '0')).join('')}`;
const lerp = (a, b, f) => a + (b - a) * f;
const campur = (a, b, f) => {
    const x = hex(a);
    const y = hex(b);
    return keHex(x.map((v, i) => lerp(v, y[i], f)));
};

const lum = (h) => {
    const c = hex(h).map((v) => {
        const s = v / 255;
        return s <= 0.03928 ? s / 12.92 : ((s + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
};

const kontras = (a, b) => {
    const x = lum(a);
    const y = lum(b);
    return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
};

/** Konversi string 'HH:MM' menjadi jumlah menit sejak 00:00. */
export function menit(jam) {
    const [h, m] = jam.split(':').map(Number);
    return h * 60 + m;
}

/** Urai string jam 'H:MM' atau 'HH:MM' menjadi menit sejak 00:00, atau null bila tidak valid. */
export function parseJam(teks) {
    if (typeof teks !== 'string') return null;
    const cocok = /^(\d{1,2}):(\d{2})$/.exec(teks.trim());
    if (!cocok) return null;

    const jam = Number(cocok[1]);
    const m = Number(cocok[2]);
    if (jam < 0 || jam > 23 || m < 0 || m > 59) return null;

    return jam * 60 + m;
}

/** Bagian tanggal dan waktu WIB (Asia/Jakarta), terlepas dari zona perangkat. */
export function waktuWib(date = new Date()) {
    const peta = {};
    for (const part of FORMAT_WIB.formatToParts(date)) {
        if (part.type !== 'literal') peta[part.type] = part.value;
    }

    return {
        tanggal: `${peta.year}-${peta.month}-${peta.day}`,
        jam: Number(peta.hour),
        menit: Number(peta.minute),
        detik: Number(peta.second),
    };
}

/** Menit sejak 00:00 WIB (Asia/Jakarta), terlepas dari zona perangkat. */
export function menitWib(date = new Date()) {
    const w = waktuWib(date);
    return w.jam * 60 + w.menit;
}

/** Perkiraan ketinggian matahari (derajat) dari jadwal sholat hari ini. */
export function tinggiMatahari(n, jadwal) {
    const S = menit(jadwal.subuh);
    const T = menit(jadwal.terbit);
    const Z = menit(jadwal.zuhur);
    const M = menit(jadwal.maghrib);
    const I = menit(jadwal.isya);
    const tengahMalam = (I + S + 1440) / 2;

    if (n < S) {
        const m = n + 1440;
        return m < tengahMalam
            ? lerp(-18, -60, (m - I) / (tengahMalam - I))
            : lerp(-60, -20, (m - tengahMalam) / (S + 1440 - tengahMalam));
    }
    if (n < T) return lerp(-20, -1, (n - S) / (T - S));
    if (n < Z) return -1 + (PUNCAK + 1) * Math.sin(((n - T) / (Z - T)) * (Math.PI / 2));
    if (n < M) return -1 + (PUNCAK + 1) * Math.cos(((n - Z) / (M - Z)) * (Math.PI / 2));
    if (n < I) return lerp(-1, -18, (n - M) / (I - M));

    return n < tengahMalam ? lerp(-18, -60, (n - I) / (tengahMalam - I)) : -60;
}

/** Gradien langit [atas, tengah, bawah] berdasarkan ketinggian matahari dan fase pagi/petang. */
export function warnaLangit(alt, pagi) {
    const tabel = pagi ? PAGI : PETANG;
    const tinggi = Math.min(Math.max(alt, tabel[0][0]), tabel[tabel.length - 1][0]);
    const i = tabel.findIndex((r) => r[0] >= tinggi);
    if (i <= 0) return tabel[0].slice(1);

    const a = tabel[i - 1];
    const b = tabel[i];
    const f = (tinggi - a[0]) / (b[0] - a[0]);

    return [1, 2, 3].map((k) => {
        const x = hex(a[k]);
        const y = hex(b[k]);
        return keHex(x.map((v, j) => v + (y[j] - v) * f));
    });
}

function jagaKontras(warna) {
    let hasil = warna;
    for (
        let langkah = 0;
        langkah < 20 && (kontras('#5a5650', hasil) < 4.5 || kontras('#6e4f2a', hasil) < 4.5);
        langkah += 1
    ) {
        hasil = campur(hasil, BATU, 0.05);
    }
    return hasil;
}

/** Hitung warna lantai mode terang dari ketinggian matahari dan gradien langit. */
export function warnaLantai(alt, w3) {
    const terang = Math.min(Math.max((alt + 18) / 30, 0), 1);
    const dasar = campur(BATU_MALAM, BATU, terang);
    return jagaKontras(campur(dasar, w3[2], 0.14));
}

/** Pilih warna teks gading atau tinta dengan kontras minimum terbesar terhadap satu atau lebih warna latar. */
export function pilihTeks(bg) {
    const daftar = Array.isArray(bg) ? bg : [bg];
    const minGading = Math.min(...daftar.map((w) => kontras('#f4f1ea', w)));
    const minTinta = Math.min(...daftar.map((w) => kontras('#10213a', w)));
    return minGading >= minTinta ? '#f4f1ea' : '#10213a';
}

/** Hitung daftar lima waktu, indeks sholat berikutnya, sisa menit, dan fallback fase langit. */
export function keadaan(n, jadwal, jumat = false) {
    const lima = [
        ['Subuh', jadwal.subuh],
        [jumat ? 'Jumat' : 'Zuhur', jadwal.zuhur],
        ['Asar', jadwal.asar],
        ['Maghrib', jadwal.maghrib],
        ['Isya', jadwal.isya],
    ];
    let berikut = lima.findIndex(([, j]) => menit(j) > n);
    const besok = berikut < 0;
    if (besok) berikut = 0;

    const sisa = Math.ceil(menit(lima[berikut][1]) + (besok ? 1440 : 0) - n);
    const langit =
        n < menit(jadwal.subuh) || n >= menit(jadwal.isya)
            ? 'isya'
            : n < menit(jadwal.terbit)
              ? 'subuh'
              : n < menit(jadwal.asar)
                ? 'siang'
                : n < menit(jadwal.maghrib)
                  ? 'asar'
                  : 'maghrib';

    return { lima, berikut, besok, sisa, langit };
}

/** Format sisa menit menuju sholat berikutnya agar identik dengan sisaWaktu di server. */
export function teksSisa(m) {
    if (m < 1) return 'kurang dari 1 menit lagi';
    const total = Math.floor(m);
    const jam = Math.floor(total / 60);
    const sisa = total % 60;

    if (jam === 0) return `${sisa} menit lagi`;
    if (sisa === 0) return `${jam} jam lagi`;
    return `${jam} jam ${sisa} menit lagi`;
}

/** Jepit posisi horizontal titik waktu agar label tidak terpotong di tepi atap. */
export function jepitX(x, lebarLabel, lebarAtap) {
    const min = lebarLabel / 2 + 4;
    const maks = lebarAtap - lebarLabel / 2 - 4;
    if (min >= maks) return lebarAtap / 2;

    return Math.min(Math.max(x, min), maks);
}

/** Hitung tinggi menara agar ujungnya tidak melewati batas atas, dijepit ke [min, maks]. */
export function tinggiMenara(alas, batasAtas, maks, min) {
    return Math.min(Math.max(alas - batasAtas, min), maks);
}

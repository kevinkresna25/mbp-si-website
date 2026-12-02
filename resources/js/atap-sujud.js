import { jepitX, keadaan, menit, pilihTeks, teksSisa, tinggiMatahari, tinggiMenara, waktuWib, warnaLangit, warnaLantai } from './langit.js';

const SVG_NS = 'http://www.w3.org/2000/svg';
const DEMO = ['02:30', '04:05', '04:45', '05:12', '06:30', '09:30', '11:25', '14:50', '16:50', '17:50', '18:20', '19:05', '21:30'];

const dua = (n) => String(n).padStart(2, '0');

function mk(tag, attrs = {}) {
    const el = document.createElementNS(SVG_NS, tag);
    for (const [k, v] of Object.entries(attrs)) {
        el.setAttribute(k, String(v));
    }
    return el;
}

function parseJam(teks) {
    if (!teks) return null;
    const cocok = /^(\d{1,2}):(\d{2})$/.exec(teks.trim());
    if (!cocok) return null;

    const jam = Number(cocok[1]);
    const m = Number(cocok[2]);
    if (jam < 0 || jam > 23 || m < 0 || m > 59) return null;

    return { jam, menit: m, detik: 0 };
}

function parseHari(teks) {
    if (teks === null || teks === undefined) return null;
    const cocok = /^([0-6])$/.exec(String(teks).trim());
    if (!cocok) return null;

    return Number(cocok[1]);
}

/** Komponen Alpine untuk langit dinamis, garis atap SVG, menara, lima lampu sholat, dan jam Beranda. */
export default function atapSujud(data) {
    return {
        data,
        demoKe: 0,
        hasDemo: false,
        jamUji: null,
        hariUji: null,
        modeUji: false,
        elTanggal: null,
        teksTanggalDasar: '',
        kunciWaktuTerakhir: '',
        kunciUkuranTerakhir: '',
        menitTerakhir: -1,
        sudahNavigasi: false,
        intervalDetik: null,
        intervalSinkron: null,
        intervalDemo: null,
        timeoutBuka: null,
        timeoutGanti: null,
        pengamatUkuran: null,

        init() {
            const params = new URLSearchParams(window.location.search);
            this.hasDemo = params.has('demo');
            this.jamUji = parseJam(params.get('jam'));
            this.hariUji = parseHari(params.get('hari'));
            this.modeUji = this.hasDemo || this.jamUji !== null;

            this.elTanggal = this.$el.querySelector('.tanggal');
            this.teksTanggalDasar = this.elTanggal?.textContent ?? '';

            this.perbarui();

            const atap = this.$refs.atap;
            if (atap) {
                this.timeoutBuka = setTimeout(() => atap.classList.remove('buka'), 3200);
                if (typeof ResizeObserver !== 'undefined') {
                    this.pengamatUkuran = new ResizeObserver(() => this.perbarui());
                    this.pengamatUkuran.observe(atap);
                }
            }

            if (!this.modeUji) {
                this.intervalDetik = setInterval(() => {
                    const w = waktuWib(new Date());
                    this.detak(w);
                    if (w.menit !== this.menitTerakhir || (this.data.tanggal && w.tanggal !== this.data.tanggal)) {
                        this.perbarui();
                    }
                }, 1000);
                this.intervalSinkron = setInterval(() => this.perbarui(), 20000);
            } else if (this.hasDemo) {
                const jeda = Number(params.get('demo'));
                const ms = (Number.isFinite(jeda) && jeda > 0 ? jeda : 5) * 1000;
                this.intervalDemo = setInterval(() => {
                    this.demoKe = (this.demoKe + 1) % DEMO.length;
                    this.perbarui();
                }, ms);
            }
        },

        destroy() {
            clearInterval(this.intervalDetik);
            clearInterval(this.intervalSinkron);
            clearInterval(this.intervalDemo);
            clearTimeout(this.timeoutBuka);
            clearTimeout(this.timeoutGanti);
            this.pengamatUkuran?.disconnect();
            this.intervalDetik = null;
            this.intervalSinkron = null;
            this.intervalDemo = null;
            this.timeoutBuka = null;
            this.timeoutGanti = null;
            this.pengamatUkuran = null;
            document.documentElement.style.removeProperty('--lantai');
        },

        sekarangWib() {
            const wib = waktuWib(new Date());
            if (this.hasDemo) {
                const [jamStr, menitStr] = DEMO[this.demoKe].split(':');
                return { tanggal: wib.tanggal, jam: Number(jamStr), menit: Number(menitStr), detik: 0 };
            }
            if (this.jamUji) {
                return { tanggal: wib.tanggal, ...this.jamUji };
            }
            return wib;
        },

        detak(w) {
            if (this.$refs.jam) this.$refs.jam.textContent = `${dua(w.jam)}:${dua(w.menit)}`;
            if (this.$refs.detik) this.$refs.detik.textContent = `:${dua(w.detik)}`;
        },

        terapkanLangit(w) {
            const n = w.jam * 60 + w.menit;
            const alt = tinggiMatahari(n, this.data.jadwal);
            const pagi = n < menit(this.data.jadwal.zuhur);
            const w3 = warnaLangit(alt, pagi);
            const teks = pilihTeks([w3[0], w3[1]]);
            const label = pilihTeks(w3[2]);
            const style = this.$el.style;

            style.setProperty('--l1', w3[0]);
            style.setProperty('--l2', w3[1]);
            style.setProperty('--l3', w3[2]);
            style.setProperty('--teks-langit', teks);
            style.setProperty('--teks-label', label);
            style.setProperty('--aksen-langit', teks === '#f4f1ea' ? '#f0d3a0' : '#6e4a12');
            document.documentElement.style.setProperty('--lantai', warnaLantai(alt, w3));
        },

        perbarui() {
            const w = this.sekarangWib();
            if (!this.modeUji && this.data.tanggal && w.tanggal !== this.data.tanggal) {
                if (!this.sudahNavigasi) {
                    this.sudahNavigasi = true;
                    if (typeof window.Livewire?.navigate === 'function') {
                        window.Livewire.navigate(window.location.href);
                    } else {
                        window.location.reload();
                    }
                }
                return;
            }

            const n = w.jam * 60 + w.menit + w.detik / 60;
            const jumat = this.hariUji !== null ? this.hariUji === 5 : Boolean(this.data.jumat);
            const k = keadaan(n, this.data.jadwal, jumat);
            const [nama] = k.lima[k.berikut];
            const sisaMenit =
                k.besok && this.data.subuhBesok
                    ? Math.ceil(menit(this.data.subuhBesok) + 1440 - n)
                    : k.sisa;

            this.terapkanLangit(w);
            if (this.$refs.nama) {
                this.$refs.nama.textContent = `Menuju ${nama}${k.besok ? ' besok' : ''}`;
            }
            if (this.$refs.sisa) {
                this.$refs.sisa.textContent = teksSisa(sisaMenit);
            }

            this.detak(w);
            this.menitTerakhir = w.menit;

            if (this.hasDemo && this.elTanggal) {
                const lencana = document.createElement('span');
                lencana.className = 'demo';
                lencana.textContent = `Demo · jam ${DEMO[this.demoKe]}`;
                this.elTanggal.replaceChildren(document.createTextNode(this.teksTanggalDasar), lencana);
            }

            const atap = this.$refs.atap;
            if (!atap) return;

            const kunciWaktu = `${k.berikut}|${k.besok}|${k.lima[1][0]}`;
            const pertama = this.kunciWaktuTerakhir === '';
            const belumDigambar = !atap.classList.contains('digambar');
            const waktuBerubah = !pertama && kunciWaktu !== this.kunciWaktuTerakhir;
            const perluGambar =
                pertama ||
                belumDigambar ||
                waktuBerubah ||
                `${atap.clientWidth}x${atap.clientHeight}` !== this.kunciUkuranTerakhir;

            if (!perluGambar) return;

            const ukuranDigambar = this.gambar(k);
            if (!ukuranDigambar) return;

            this.kunciWaktuTerakhir = kunciWaktu;
            this.kunciUkuranTerakhir = ukuranDigambar;

            if (waktuBerubah && !atap.classList.contains('buka')) {
                atap.classList.add('ganti');
                clearTimeout(this.timeoutGanti);
                this.timeoutGanti = setTimeout(() => atap.classList.remove('ganti'), 1600);
            }
        },

        gambar(k) {
            const atap = this.$refs.atap;
            if (!atap) return null;

            // Tambah kelas digambar sebelum mengukur agar tinggi responsif (200/240/320px) ikut terhitung.
            atap.classList.add('digambar');
            const w = atap.clientWidth;
            const h = atap.clientHeight;
            if (w <= 0 || h <= 0) {
                atap.classList.remove('digambar');
                return null;
            }

            atap.querySelector(':scope > svg')?.remove();

            const svg = mk('svg', { viewBox: `0 0 ${w} ${h}`, 'aria-hidden': 'true' });
            const lebar = w >= 1080;
            const d = `M0 ${h * (lebar ? 0.95 : 0.72)} C ${w * 0.38} ${h * (lebar ? 0.95 : 0.72)}, ${w * 0.6} ${h * (lebar ? 0.42 : 0.26)}, ${w} ${h * (lebar ? 0.3 : 0.14)}`;
            const garis = mk('path', {
                d,
                fill: 'none',
                stroke: '#f7f5f0',
                'stroke-width': 2.5,
                class: 'garis-atap',
            });
            svg.append(garis);

            // Pasang SVG sebelum <ol> agar warna batu tidak menutupi lima label waktu, dan agar getTotalLength akurat.
            atap.prepend(svg);

            const L = garis.getTotalLength();
            garis.style.setProperty('--panjang', String(L));
            const cariX = (x) => {
                let a = 0;
                let b = L;
                for (let i = 0; i < 28; i++) {
                    const m = (a + b) / 2;
                    if (garis.getPointAtLength(m).x < x) a = m;
                    else b = m;
                }
                return a;
            };

            const kiri = Math.max(16, (w - 1200) / 2 + 32);
            const kanan = w - kiri;

            // Menara: ramping, putih, dengan lengkung emas; berdiri di ujung kanan atap.
            const mx = lebar ? kanan - 24 : w * 0.955;
            const alas = garis.getPointAtLength(cariX(mx)).y;
            const kop = atap.closest?.('.langit')?.querySelector('.kop');
            const batasAtas =
                typeof kop?.getBoundingClientRect === 'function' && typeof atap.getBoundingClientRect === 'function'
                    ? kop.getBoundingClientRect().bottom - atap.getBoundingClientRect().top + 24
                    : -Infinity;
            const tinggi = tinggiMenara(alas, batasAtas, lebar ? 150 : 110, lebar ? 96 : 72);
            const lb = lebar ? 28 : 18;
            const g = mk('g', { class: 'menara' });
            const x0 = mx - lb / 2;
            const x1 = mx + lb / 2;
            const top = alas - tinggi;
            const ax = x0 + lb * 0.2;
            const kx = x1;
            const ky = top + tinggi * 0.28;
            const busurBawah = `M${kx} ${ky} C ${x0 + lb * 0.15} ${top + tinggi * 0.42}, ${ax} ${top + tinggi * 0.7}, ${ax + lb * 0.12} ${alas}`;
            const id = `kisi${Math.round(mx)}`;
            const cp = mk('clipPath', { id });
            cp.append(mk('path', { d: `${busurBawah} L${x1} ${alas} Z` }));
            g.append(cp);
            g.append(
                mk('path', {
                    d: `M${x0} ${alas + 4} L${x0} ${top + lb * 0.35} L${ax} ${top} C ${ax + lb * 0.2} ${top + tinggi * 0.12}, ${x1 - lb * 0.25} ${ky - tinggi * 0.06}, ${kx} ${ky} L${x1} ${alas + 4}Z`,
                    fill: 'var(--color-menara)',
                }),
            );

            const kisi = mk('g', { 'clip-path': `url(#${id})`, stroke: '#9aa0b0', 'stroke-width': 1 });
            for (let y = ky + 3; y < alas; y += Math.max(4, tinggi / 26)) {
                kisi.append(mk('line', { x1: x0, x2: x1, y1: y, y2: y }));
            }
            g.append(kisi);

            const lampu = {
                fill: 'none',
                stroke: 'var(--color-emas-terang)',
                'stroke-width': 1.8,
                'stroke-linecap': 'round',
            };
            g.append(
                mk('path', {
                    ...lampu,
                    d: `M${ax} ${top} C ${ax + lb * 0.2} ${top + tinggi * 0.12}, ${x1 - lb * 0.25} ${ky - tinggi * 0.06}, ${kx} ${ky}`,
                }),
            );
            g.append(mk('path', { ...lampu, d: busurBawah }));
            g.append(mk('path', { ...lampu, d: `M${ax} ${top + 2} L${ax} ${alas}` }));
            svg.append(g);

            svg.append(mk('path', { d: `${d} L${w} ${h + 2} L0 ${h + 2}Z`, fill: 'var(--color-batu)' }));
            svg.append(garis);

            const ujung = 0.86;
            const daftar = atap.querySelectorAll('.lima-waktu > li');
            k.lima.forEach(([nama, jam], i) => {
                const item = daftar[i];
                if (!item) return;

                const elJam = item.querySelector('b') ?? document.createElement('b');
                elJam.textContent = jam;
                item.replaceChildren(document.createTextNode(`${nama} `), elJam);

                item.classList.toggle('lewat', !k.besok && i < k.berikut);
                item.classList.toggle('berikut', i === k.berikut);
                if (i === k.berikut) item.setAttribute('aria-current', 'time');
                else item.removeAttribute('aria-current');

                const xAwal = lebar
                    ? kiri + (kanan - kiri) * (0.44 + (i * (ujung - 0.44)) / 4)
                    : w * (0.09 + (i * (0.84 - 0.09)) / 4);
                const x = jepitX(xAwal, item.offsetWidth ?? 0, w);
                const f = cariX(x);
                const p = garis.getPointAtLength(f);
                const r = garis.getPointAtLength(Math.min(L, f + 4));

                item.style.left = `${p.x}px`;
                item.style.top = `${p.y}px`;
                item.style.setProperty('--miring', `${Math.atan2(r.y - p.y, r.x - p.x)}rad`);
                item.style.setProperty('--urut', String(i));
            });

            return `${w}x${h}`;
        },
    };
}

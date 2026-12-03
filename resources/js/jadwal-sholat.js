import { menit, parseJam, teksSisa, waktuWib } from './langit.js';

const URUTAN_WAKTU = [
    ['imsak', 'imsak', false],
    ['subuh', 'subuh', true],
    ['terbit', 'terbit', false],
    ['dzuhur', 'zuhur', true],
    ['ashar', 'asar', true],
    ['maghrib', 'maghrib', true],
    ['isya', 'isya', true],
];

function jamWaktu(jadwal, kunci, kunciJadwal) {
    return jadwal?.[kunciJadwal] ?? jadwal?.[kunci] ?? null;
}

function waktuLewat(jadwal, n) {
    if (!jadwal) return [];

    return URUTAN_WAKTU.filter(([kunci, kunciJadwal]) => {
        const jam = jamWaktu(jadwal, kunci, kunciJadwal);
        return typeof jam === 'string' && menit(jam) <= n;
    }).map(([kunci]) => kunci);
}

/** Hitung hari terpilih otomatis, waktu wajib berikutnya, sisa menit, dan daftar waktu yang sudah lewat. */
export function keadaanHari(hari, hariIni, n) {
    if (!Array.isArray(hari) || hari.length === 0) {
        return { pilihan: hariIni, berikut: null, sisa: null, lewat: [] };
    }

    const indeks = hari.findIndex((item) => item?.tanggal === hariIni);
    if (indeks < 0) {
        return { pilihan: hariIni, berikut: null, sisa: null, lewat: [] };
    }

    const jadwalHariIni = hari[indeks]?.jadwal;
    const jamIsya = jamWaktu(jadwalHariIni, 'isya', 'isya');
    if (typeof jamIsya !== 'string') {
        return { pilihan: hariIni, berikut: null, sisa: null, lewat: [] };
    }

    if (n >= menit(jamIsya)) {
        const besok = hari[indeks + 1];
        const jamSubuhBesok = jamWaktu(besok?.jadwal, 'subuh', 'subuh');
        if (besok && typeof jamSubuhBesok === 'string') {
            return {
                pilihan: besok.tanggal,
                berikut: 'subuh',
                sisa: menit(jamSubuhBesok) + 1440 - n,
                lewat: [],
            };
        }

        return {
            pilihan: hariIni,
            berikut: null,
            sisa: null,
            lewat: waktuLewat(jadwalHariIni, n),
        };
    }

    const ketemu = URUTAN_WAKTU.find(([kunci, kunciJadwal, wajib]) => {
        if (!wajib) return false;
        const jam = jamWaktu(jadwalHariIni, kunci, kunciJadwal);
        return typeof jam === 'string' && menit(jam) > n;
    });

    const berikut = ketemu ? ketemu[0] : null;
    const sisa = ketemu ? menit(jamWaktu(jadwalHariIni, ketemu[0], ketemu[1])) - n : null;

    return {
        pilihan: hariIni,
        berikut,
        sisa,
        lewat: waktuLewat(jadwalHariIni, n),
    };
}

/** Komponen Alpine untuk strip 7 hari, sorotan waktu berikutnya, baris rinci tabel di HP, dan cetak. */
export default function jadwalSholat(data) {
    return {
        data,
        jamUji: null,
        modeUji: false,
        pilihan: null,
        pilihanManual: false,
        keadaanTerakhir: null,
        menitTerakhir: null,
        sudahNavigasi: false,
        interval: null,
        tanganiKlik: null,
        media: null,
        tanganiLebar: null,

        init() {
            const params = new URLSearchParams(window.location?.search ?? '');
            this.jamUji = parseJam(params.get('jam'));
            this.modeUji = this.jamUji !== null;

            this.tanganiKlik = (event) => this.saatKlik(event);
            this.$el?.addEventListener?.('click', this.tanganiKlik);

            this.media = window.matchMedia?.('(min-width: 720px)') ?? null;
            this.tanganiLebar = (event) => this.aturTombolTabel(event.matches);
            this.media?.addEventListener?.('change', this.tanganiLebar);
            this.aturTombolTabel(Boolean(this.media?.matches));

            this.perbarui();

            if (!this.modeUji && !this.sudahNavigasi) {
                const pasangInterval =
                    typeof window?.setInterval === 'function' ? window.setInterval.bind(window) : setInterval;
                this.interval = pasangInterval(() => this.perbarui(), 30_000);
            }
        },

        destroy() {
            if (this.interval !== null) {
                const hapusInterval =
                    typeof window?.clearInterval === 'function' ? window.clearInterval.bind(window) : clearInterval;
                hapusInterval(this.interval);
                this.interval = null;
            }

            if (this.tanganiKlik) {
                this.$el?.removeEventListener?.('click', this.tanganiKlik);
                this.tanganiKlik = null;
            }

            if (this.tanganiLebar) {
                this.media?.removeEventListener?.('change', this.tanganiLebar);
                this.tanganiLebar = null;
            }
        },

        perbarui() {
            const w = waktuWib(new Date());
            if (!this.modeUji && this.data?.hariIni && w.tanggal !== this.data.hariIni) {
                if (!this.sudahNavigasi) {
                    this.sudahNavigasi = true;
                    if (typeof window.Livewire?.navigate === 'function') {
                        window.Livewire.navigate(window.location.href);
                    } else {
                        window.location?.reload?.();
                    }
                }
                return;
            }

            const n = this.modeUji ? this.jamUji : w.jam * 60 + w.menit;
            const hari = this.data?.hari ?? [];
            const hariIni = this.data?.hariIni ?? w.tanggal;
            const k = keadaanHari(hari, hariIni, n);

            const pilihanSebelum = this.pilihan;
            if (!this.pilihanManual) {
                this.pilihan = k.pilihan;
            }

            this.keadaanTerakhir = k;
            this.menitTerakhir = n;

            const animasi = pilihanSebelum !== null && this.pilihan !== pilihanSebelum;
            this.terapkan(k, n, animasi);
        },

        terapkan(k, n, animasi = false) {
            if (!this.$el || !k) return;

            const hariIni = this.data?.hariIni ?? '';
            const itemHariIni = (this.data?.hari ?? []).find((item) => item?.tanggal === hariIni);
            const lewatHariIni = new Set(k.pilihan === hariIni ? k.lewat : waktuLewat(itemHariIni?.jadwal, n));

            for (const tombol of this.$el.querySelectorAll('.jadwal-strip button[data-tanggal]')) {
                const tanggal = tombol.getAttribute('data-tanggal');
                tombol.setAttribute('aria-pressed', tanggal === this.pilihan ? 'true' : 'false');
            }

            for (const panel of this.$el.querySelectorAll('.jadwal-hari[data-tanggal]')) {
                const tanggal = panel.getAttribute('data-tanggal');
                const aktif = tanggal === this.pilihan;
                panel.hidden = !aktif;

                const daftar = panel.querySelector('.jadwal-waktu');
                if (daftar) {
                    if (!aktif) {
                        daftar.classList.remove('ganti');
                    } else if (animasi) {
                        daftar.classList.add('ganti');
                    }
                }

                const sorotPanel = aktif && tanggal === k.pilihan;
                const panelHariIni = aktif && tanggal === hariIni;

                for (const item of panel.querySelectorAll('li[data-waktu]')) {
                    const waktu = item.getAttribute('data-waktu');
                    const adalahBerikut = sorotPanel && waktu === k.berikut;
                    const adalahLewat = panelHariIni && lewatHariIni.has(waktu);

                    item.classList.toggle('lewat', adalahLewat);
                    item.classList.toggle('berikut', adalahBerikut);
                    if (adalahBerikut) item.setAttribute('aria-current', 'time');
                    else item.removeAttribute('aria-current');

                    const elSisa = item.querySelector('.sisa');
                    if (elSisa) {
                        if (adalahBerikut && k.sisa !== null) {
                            elSisa.textContent = teksSisa(k.sisa);
                            elSisa.hidden = false;
                        } else {
                            elSisa.textContent = '';
                            elSisa.hidden = true;
                        }
                    }
                }
            }
        },

        saatKlik(event) {
            const target = event?.target?.nodeType === 3 ? event.target.parentElement : event?.target;
            if (typeof target?.closest !== 'function') return;

            const tombolStrip = target.closest('.jadwal-strip button[data-tanggal]');
            if (tombolStrip) {
                this.pilihTanggal(tombolStrip.getAttribute('data-tanggal'));
                return;
            }

            const tombolCetak = target.closest('[data-cetak]');
            if (tombolCetak) {
                window.print?.();
                return;
            }

            const baris = target.closest('tbody tr:not(.jadwal-rinci)');
            if (baris) {
                this.ubahRinci(baris);
            }
        },

        pilihTanggal(tanggal) {
            if (!tanggal) return;

            const berubah = tanggal !== this.pilihan;
            this.pilihanManual = true;
            this.pilihan = tanggal;

            if (this.keadaanTerakhir !== null && this.menitTerakhir !== null) {
                this.terapkan(this.keadaanTerakhir, this.menitTerakhir, berubah);
            } else {
                this.perbarui();
            }
        },

        /**
         * Di layar >= 720px Imsak dan Terbit sudah tampil sebagai kolom, jadi tombol tanggal tidak berguna:
         * keluarkan dari urutan Tab dan dari pembaca layar sebagai tombol (role none butuh tanpa atribut ARIA global).
         */
        aturTombolTabel(lebar) {
            for (const tombol of this.$el?.querySelectorAll?.('.tgl-btn') ?? []) {
                const idRinci = tombol.getAttribute('aria-controls') ?? tombol.getAttribute('data-rinci');

                if (lebar) {
                    if (idRinci) tombol.setAttribute('data-rinci', idRinci);
                    tombol.removeAttribute('aria-controls');
                    tombol.removeAttribute('aria-expanded');
                    tombol.setAttribute('role', 'none');
                    tombol.disabled = true;
                } else {
                    tombol.disabled = false;
                    tombol.removeAttribute('role');
                    if (idRinci) tombol.setAttribute('aria-controls', idRinci);
                    const rinci = this.cariRinci(idRinci);
                    tombol.setAttribute('aria-expanded', rinci && !rinci.hidden ? 'true' : 'false');
                }
            }
        },

        cariRinci(idRinci) {
            if (!idRinci) return null;

            return (
                (typeof document !== 'undefined' && document.getElementById?.(idRinci)) ||
                this.$el?.querySelector?.(`[id="${idRinci}"]`) ||
                null
            );
        },

        ubahRinci(baris) {
            if (window.matchMedia?.('(min-width: 720px)')?.matches) return;

            const tombol = baris.querySelector('.tgl-btn');
            if (!tombol) return;

            const rinci = this.cariRinci(tombol.getAttribute('aria-controls'));
            if (!rinci) return;

            const terbuka = tombol.getAttribute('aria-expanded') === 'true';
            tombol.setAttribute('aria-expanded', terbuka ? 'false' : 'true');
            rinci.hidden = terbuka;
        },
    };
}

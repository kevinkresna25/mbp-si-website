/** Pastikan nilai bagian termasuk daftar yang sah; selain itu kembali ke nilai bawaan. */
export function normalisasiBagian(nilai, sah, bawaan = sah?.[0]) {
    return typeof nilai === 'string' && Array.isArray(sah) && sah.includes(nilai) ? nilai : bawaan;
}

/** Hitung indeks tab tujuan untuk navigasi papan ketik melingkar; null bila tombol bukan navigasi fokus. */
export function indeksBerikutnya(indeksSekarang, jumlah, tombol) {
    if (jumlah <= 0 || indeksSekarang < 0) return null;

    if (tombol === 'ArrowRight') return (indeksSekarang + 1) % jumlah;
    if (tombol === 'ArrowLeft') return (indeksSekarang - 1 + jumlah) % jumlah;
    if (tombol === 'Home') return 0;
    if (tombol === 'End') return jumlah - 1;

    return null;
}

/** Susun URL baru dengan parameter tab diperbarui sambil mempertahankan query lain dan hash. */
export function urlDenganBagian(lokasi, bagian, { param = 'bagian', sah, bawaan, hapus = [] } = {}) {
    const nilai = normalisasiBagian(bagian, sah, bawaan);
    const params = new URLSearchParams(lokasi?.search ?? '');
    for (const kunci of hapus) {
        params.delete(kunci);
    }
    params.set(param, nilai);

    const pathname = lokasi?.pathname ?? '';
    const hash = lokasi?.hash ?? '';

    return `${pathname}?${params.toString()}${hash}`;
}

/** Komponen Alpine tab halaman umum dengan dukungan ARIA, papan ketik, sinkronisasi URL, dan mode penuh desktop opsional. */
export default function tabHalaman({
    sah = [],
    bawaan = sah[0],
    param = 'bagian',
    penuhDesktop = false,
    judul = null,
    wadah = null,
    hapus = [],
} = {}) {
    return {
        bagian: bawaan,
        media: null,
        tanganiKlik: null,
        tanganiTombol: null,
        tanganiBeforeMatch: null,
        tanganiLebar: null,
        hapusMorph: null,

        init() {
            this.bagian = this.bagianDariDom();

            this.tanganiKlik = (event) => this.saatKlik(event);
            this.tanganiTombol = (event) => this.saatTekanTombol(event);
            this.tanganiBeforeMatch = (event) => this.saatBeforeMatch(event);

            this.$el?.addEventListener?.('click', this.tanganiKlik);
            this.$el?.addEventListener?.('keydown', this.tanganiTombol);
            this.$el?.addEventListener?.('beforematch', this.tanganiBeforeMatch);

            this.media = window.matchMedia?.('(min-width: 1080px)') ?? null;
            this.tanganiLebar = (event) => this.terapkanLebar(Boolean(event?.matches));
            this.media?.addEventListener?.('change', this.tanganiLebar);
            this.terapkanLebar(Boolean(this.media?.matches));

            if (typeof window.Livewire?.hook === 'function') {
                this.hapusMorph = window.Livewire.hook('morphed', ({ el }) => {
                    if (el === this.$el) {
                        this.bagian = this.bagianDariDom();
                        this.terapkanLebar(Boolean(this.media?.matches));
                    }
                });
            }
        },

        destroy() {
            if (this.tanganiKlik) {
                this.$el?.removeEventListener?.('click', this.tanganiKlik);
                this.tanganiKlik = null;
            }

            if (this.tanganiTombol) {
                this.$el?.removeEventListener?.('keydown', this.tanganiTombol);
                this.tanganiTombol = null;
            }

            if (this.tanganiBeforeMatch) {
                this.$el?.removeEventListener?.('beforematch', this.tanganiBeforeMatch);
                this.tanganiBeforeMatch = null;
            }

            if (this.tanganiLebar) {
                this.media?.removeEventListener?.('change', this.tanganiLebar);
                this.tanganiLebar = null;
            }

            if (typeof this.hapusMorph === 'function') {
                this.hapusMorph();
                this.hapusMorph = null;
            }
        },

        bagianDariDom() {
            const tabTerpilih = this.$el?.querySelector?.('[role="tab"][aria-selected="true"]');
            if (tabTerpilih) {
                return normalisasiBagian(tabTerpilih.getAttribute('data-pilih'), sah, bawaan);
            }

            const params = new URLSearchParams(window.location?.search ?? '');
            return normalisasiBagian(params.get(param), sah, bawaan);
        },

        pilih(bagian, { fokus = false, gulir = false } = {}) {
            const tujuan = normalisasiBagian(bagian, sah, bawaan);
            const urlBaru = urlDenganBagian(window.location, tujuan, { param, sah, bawaan, hapus });
            const params = new URLSearchParams(window.location?.search ?? '');

            if (Array.isArray(hapus) && hapus.some((kunci) => params.has(kunci))) {
                if (typeof window.Livewire?.navigate === 'function') {
                    window.Livewire.navigate(urlBaru);
                } else {
                    window.location?.assign?.(urlBaru);
                }

                return;
            }

            this.bagian = tujuan;

            for (const tab of this.$el?.querySelectorAll?.('[role="tab"]') ?? []) {
                const aktif = tab.getAttribute('data-pilih') === tujuan;
                tab.setAttribute('aria-selected', aktif ? 'true' : 'false');
                tab.setAttribute('tabindex', aktif ? '0' : '-1');
            }

            this.terapkanLebar(Boolean(this.media?.matches));

            window.history?.replaceState?.(window.history?.state ?? null, '', urlBaru);

            if (fokus) {
                const tabAktif = this.$el?.querySelector?.(`[role="tab"][data-pilih="${tujuan}"]`);
                tabAktif?.focus?.();
            }

            if (gulir && wadah && judul) {
                const wadahTab = this.$el?.querySelector?.(wadah);
                if (typeof wadahTab?.getBoundingClientRect === 'function' && wadahTab.getBoundingClientRect().top <= 0) {
                    this.$el?.querySelector?.(judul)?.scrollIntoView?.();
                }
            }
        },

        terapkanLebar(desktop) {
            const tampilPenuh = Boolean(penuhDesktop) && Boolean(desktop);

            for (const panel of this.$el?.querySelectorAll?.('[data-panel]') ?? []) {
                const kunci = panel.getAttribute('data-panel');

                if (tampilPenuh) {
                    panel.removeAttribute('hidden');
                    panel.removeAttribute('role');
                    const headingId = panel.getAttribute('data-heading') ?? panel.querySelector?.('h2')?.getAttribute?.('id');
                    if (headingId) {
                        panel.setAttribute('aria-labelledby', headingId);
                    }
                } else {
                    panel.setAttribute('role', 'tabpanel');
                    if (kunci) {
                        panel.setAttribute('aria-labelledby', `tab-${kunci}`);
                    }
                    if (kunci === this.bagian) {
                        panel.removeAttribute('hidden');
                    } else {
                        panel.setAttribute('hidden', 'until-found');
                    }
                }
            }
        },

        saatKlik(event) {
            const target = event?.target?.nodeType === 3 ? event.target.parentElement : event?.target;
            if (typeof target?.closest !== 'function') return;

            const tab = target.closest('[role="tab"][data-pilih]');
            if (!tab) return;

            this.pilih(tab.getAttribute('data-pilih'), { fokus: true, gulir: true });
        },

        saatTekanTombol(event) {
            const target = event?.target?.nodeType === 3 ? event.target.parentElement : event?.target;
            if (typeof target?.closest !== 'function') return;

            const tab = target.closest('[role="tab"]');
            if (!tab) return;

            const semua = [...(this.$el?.querySelectorAll?.('[role="tab"]') ?? [])];
            const indeks = semua.indexOf(tab);
            const tujuan = indeksBerikutnya(indeks, semua.length, event.key);
            if (tujuan === null) return;

            event.preventDefault?.();
            semua.forEach((item, i) => {
                item.setAttribute('tabindex', i === tujuan ? '0' : '-1');
            });
            semua[tujuan].focus?.();
        },

        saatBeforeMatch(event) {
            const target = event?.target?.nodeType === 3 ? event.target.parentElement : event?.target;
            if (typeof target?.closest !== 'function') return;

            const panel = target.closest('[data-panel]');
            const kunci = panel?.getAttribute('data-panel');
            if (!kunci || kunci === this.bagian) return;

            this.pilih(kunci, { fokus: false, gulir: false });
        },
    };
}

/** Susun tautan WhatsApp berisi teks kegiatan dan URL halaman. */
export function urlWhatsapp(teks = '', url = '') {
    const isi = [teks, url]
        .map((bagian) => String(bagian ?? '').trim())
        .filter(Boolean)
        .join('\n');

    return `https://wa.me/?text=${encodeURIComponent(isi)}`;
}

/** Jalankan Web Share API bila tersedia, atau buka WhatsApp sebagai cadangan. */
export async function bagikanTautan(data = {}, lingkungan = {}) {
    const win = 'win' in lingkungan ? lingkungan.win : typeof window !== 'undefined' ? window : undefined;
    const nav =
        'nav' in lingkungan
            ? lingkungan.nav
            : win?.navigator ?? (typeof navigator !== 'undefined' ? navigator : undefined);

    const judul = String(data?.judul ?? '');
    const teks = String(data?.teks ?? '');
    const url = String(data?.url || win?.location?.href || '');

    if (typeof nav?.share === 'function') {
        try {
            await nav.share({ title: judul, text: teks, url });
            return 'share';
        } catch (galat) {
            if (galat?.name === 'AbortError') {
                return 'batal';
            }
        }
    }

    win?.open?.(urlWhatsapp(teks, url), '_blank', 'noopener');

    return 'whatsapp';
}

/** Komponen Alpine untuk tombol Bagikan pada halaman detail Kegiatan. */
export default function bagikan(data = {}) {
    return {
        data,
        sedangBerbagi: false,
        tanganiKlik: null,

        init() {
            this.tanganiKlik = () => {
                void this.kirim();
            };
            this.$el?.addEventListener?.('click', this.tanganiKlik);
        },

        destroy() {
            if (this.tanganiKlik) {
                this.$el?.removeEventListener?.('click', this.tanganiKlik);
                this.tanganiKlik = null;
            }
        },

        async kirim() {
            if (this.sedangBerbagi) return null;

            this.sedangBerbagi = true;
            try {
                return await bagikanTautan(this.data);
            } finally {
                this.sedangBerbagi = false;
            }
        },
    };
}

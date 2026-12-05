/** Susun tautan WhatsApp berisi teks kegiatan dan URL halaman. */
export function urlWhatsapp(teks = '', url = '') {
    const isi = [teks, url]
        .map((bagian) => String(bagian ?? '').trim())
        .filter(Boolean)
        .join('\n');

    return `https://wa.me/?text=${encodeURIComponent(isi)}`;
}

/** Jalankan Web Share API bila tersedia, atau cadangan WhatsApp / salin tautan. */
export async function bagikanTautan(data = {}, lingkungan = {}) {
    const win = 'win' in lingkungan ? lingkungan.win : typeof window !== 'undefined' ? window : undefined;
    const nav =
        'nav' in lingkungan
            ? lingkungan.nav
            : win?.navigator ?? (typeof navigator !== 'undefined' ? navigator : undefined);

    const judul = String(data?.judul ?? '');
    const teks = String(data?.teks ?? '');
    const url = String(data?.url || win?.location?.href || '');
    const cadangan = data?.cadangan;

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

    if (cadangan === 'salin') {
        if (typeof nav?.clipboard?.writeText === 'function') {
            try {
                await nav.clipboard.writeText(url);
                return 'salin';
            } catch {
                return 'gagal';
            }
        }

        return 'gagal';
    }

    win?.open?.(urlWhatsapp(teks, url), '_blank', 'noopener');

    return 'whatsapp';
}

/** Komponen Alpine untuk tombol Bagikan pada halaman detail Kegiatan dan Kabar. */
export default function bagikan(data = {}) {
    return {
        data,
        status: '',
        sedangBerbagi: false,
        tanganiKlik: null,
        targetKlik: null,

        init() {
            this.tanganiKlik = () => {
                void this.kirim();
            };
            this.targetKlik = this.$el?.querySelector?.('[data-bagikan]') ?? this.$el ?? null;
            this.targetKlik?.addEventListener?.('click', this.tanganiKlik);
        },

        destroy() {
            if (this.tanganiKlik) {
                this.targetKlik?.removeEventListener?.('click', this.tanganiKlik);
                this.tanganiKlik = null;
                this.targetKlik = null;
            }
        },

        async kirim() {
            if (this.sedangBerbagi) return null;

            this.sedangBerbagi = true;
            try {
                const hasil = await bagikanTautan(this.data);
                // Pesan status hanya untuk salin karena menu bawaan sudah memberi umpan balik sendiri.
                if (hasil === 'salin') {
                    this.status = 'Tautan disalin.';
                } else if (hasil === 'gagal') {
                    this.status = 'Salin alamat dari bilah alamat.';
                } else {
                    this.status = '';
                }

                return hasil;
            } finally {
                this.sedangBerbagi = false;
            }
        },
    };
}

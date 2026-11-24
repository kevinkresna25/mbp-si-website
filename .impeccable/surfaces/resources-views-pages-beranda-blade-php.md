---
version: 1
slug: "resources-views-pages-beranda-blade-php"
primary_target: "resources/views/pages/⚡beranda.blade.php"
related_targets: []
---

MODE: persuade (beranda publik; tugas utama tetap cepat: cek jadwal sholat, kas, lalu donasi saat tahap 3)

## Direction contract

THESIS: Halaman disusun seperti shaf: tiap lengkung satu waktu sholat, tiap baris satu urusan. Warnanya dari bangunan baru Masjid Bukit Palma: fasad putih hangat berkisi, dinding grafit, dan satu garis lampu emas untuk hal yang sedang berlaku. Menolak susunan baku website masjid (foto besar + sapaan + kartu menu ikon).

OWN-WORLD: Render bangunan baru (IMG/Referensi, poster progres pembangunan November 2026): fasad putih bergelombang dengan kisi horizontal, dinding grafit berkaligrafi emas, garis lampu emas, menara ramping, tanpa kubah. Token: putih hangat #f6f3ee, grafit #1f2126, emas lampu #d7aa58 (garis, isian dengan teks grafit, atau teks di atas grafit; tidak pernah teks emas di atas terang), redup #5e6066, kisi #e4dfd6. Hijau logo (#009840) hanya di logo, warna asli, di atas alas terang. Skala neutral Tailwind dipetakan ke skala hangat dan dibalik di mode gelap.

STORY: Jamaah membuka HP, langsung melihat sholat berikutnya dan sisa waktunya, lima waktu hari ini berjajar sebagai lengkung, lalu saldo kas yang menyebut tanggal akhir bulan dan status Tutup Buku. Kajian dan tombol Infaq menyusul saat modulnya ada (tahap 3); tidak ada isi karangan.

FIRST VIEWPORT: Kop putih berlogo dan tombol Menu (popover; baris biasa di layar lebar); panel grafit bertepi atas melengkung (atap gelombang) dengan garis kisi tipis, berisi nama waktu, jam sangat besar (angka tabular), dan sisa waktu dalam emas; shaf lima lengkung (yang lewat redup, berikutnya terisi grafit) di atas garis ambang; tombol "Lihat jadwal bulan ini" (aksi utama). Desktop: panel kiri, shaf dan kas kanan.

FORM: seed:e057125a27879da0. Bentuk: arah undian "Shaf" (urutan pertama) dengan palet dari arah "Fasad Gelombang" atas permintaan pemilik. Interaksi khas: lampu emas di garis ambang menyala dari tengah saat halaman dibuka, lalu bergeser ke lengkung berikutnya saat waktu sholat lewat (hitung ulang tiap 20 detik, tanpa reload). Tata gerak: satu gerakan saja, translate/scale ease-out eksponensial 0,6–0,8 detik, dibungkus prefers-reduced-motion; menu popover memudar 0,18 detik. Mode mengikuti prefers-color-scheme, tombol ganti di menu, pilihan disimpan di perangkat; versi cetak laporan selalu terang. Huruf Plus Jakarta Sans (dipilih pemilik 2026-11-24), di-host sendiri, root 112,5% (18px). Prinsip: hierarki lewat ukuran; hanya satu yang menyala (emas) per layar; tiap angka keuangan menyebut bulan dan status Tutup Buku; tiap bagian dibuka penanda lengkung kecil yang sama.

FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance

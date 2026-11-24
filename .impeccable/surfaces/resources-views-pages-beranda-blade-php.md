---
version: 1
slug: "resources-views-pages-beranda-blade-php"
primary_target: "resources/views/pages/⚡beranda.blade.php"
related_targets: []
---

MODE: persuade (beranda publik; tugas utama tetap cepat: cek jadwal sholat, kegiatan, kas, infaq)

THESIS: Halaman disusun seperti shaf: tiap lengkung satu waktu sholat, tiap baris satu urusan. Warnanya dari bangunan baru Masjid Bukit Palma: fasad putih hangat berkisi, dinding grafit, dan satu garis lampu emas untuk hal yang sedang berlaku.

OWN-WORLD: Render bangunan baru (IMG/Referensi, poster progres pembangunan November 2026): fasad putih bergelombang dengan kisi horizontal, dinding grafit berkaligrafi emas, garis lampu emas, menara putih ramping bergaris emas, tanpa kubah. Logo resmi hijau (#009840, tua #006838) tetap identitas dan tampil dengan warna aslinya. Keputusan pemilik 2026-11-24: susunan Shaf + warna Fasad, mode terang dan gelap.

STORY: Jamaah membuka HP, langsung melihat sholat berikutnya dan sisa waktunya, lima waktu hari ini berjajar sebagai lengkung, lalu kajian terdekat dan saldo kas yang menyebut bulan dan status Tutup Buku, lalu tombol Infaq.

FIRST VIEWPORT: Kop berlogo dan tombol Menu; panel grafit bertepi atas melengkung (atap gelombang) dengan garis kisi tipis, berisi label "Sholat berikutnya · <waktu>", jam sangat besar (~92px, angka tabular), dan sisa waktu; satu shaf lima lengkung (yang lewat redup, berikutnya terisi grafit/terang dengan garis bawah emas); garis ambang; baris kajian dan kas; tombol Infaq lebar di bawah.

FORM: seed:e057125a27879da0. Token: putih hangat #f6f3ee, grafit #1f2126, emas lampu #d7aa58 (hanya garis, isian dengan teks grafit, atau teks di atas grafit; tidak pernah teks emas di atas terang), redup #5e6066, kisi #e4dfd6, hijau logo hanya di logo. Mode gelap: latar grafit, teks putih hangat, logo versi putih; pasangan warna dicek kontras terpisah. Mode mengikuti prefers-color-scheme, tombol ganti di menu, pilihan disimpan di perangkat; versi cetak laporan selalu terang. Huruf Plus Jakarta Sans di-host sendiri, teks dasar 18px, hierarki terutama lewat ukuran. Lima prinsip dari arah yang ditolak: hierarki lewat ukuran; hanya satu yang menyala (emas) per layar; donasi tampil sebagai tahap bernomor; tiap angka keuangan menyebut bulan dan status Tutup Buku; tiap bagian dibuka penanda lengkung kecil yang sama.

FINISH: WCAG 2.2 AA di kedua mode, terbaca di 200% zoom dan lebar 320px, target sentuh minimal 44px, status tidak hanya dibedakan warna, gerak dibungkus prefers-reduced-motion. Panel Filament: logo, warna utama emas (tombol pakai emas lebih tua bila kontras putih tidak lolos), abu-abu hangat, mode terang/gelap; tata letak bawaan Filament. Sketsa acuan: .impeccable/mocks/decision/shaf-terang.html dan shaf-gelap.html.

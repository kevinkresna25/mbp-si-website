---
version: 1
slug: "resources-views-pages-beranda-blade-php"
primary_target: "resources/views/pages/⚡beranda.blade.php"
related_targets: []
---

MODE: persuade (beranda publik; tugas utama tetap cepat: cek waktu sholat berikutnya, kegiatan, kas, lalu Sedekah)

Audiens: jamaah semua usia, kebanyakan di HP. Aksi utama: Sedekah lewat QRIS (wajib login). Bukti: jadwal sholat dari server, kas per bulan dengan status Tutup Buku, kegiatan dan kabar asli, daftar Donatur. Batasan: tanpa foto stok atau klaim karangan; hijau hanya di logo; mode terang dan gelap ikut perangkat.

## Direction contract

THESIS: Satu garis atap sujud (konsep ASC "Ibadah kepada Allah": abu-abu naik menjadi putih) membelah layar; lima waktu sholat menempel di garis itu sebagai celah lampu fasad, yang berikutnya menyala. Menolak susunan baku website masjid (foto besar + sapaan + kartu menu ikon) dan gelombang hiasan di tiap bagian: hanya satu garis atap, di Beranda.

OWN-WORLD: Langit di atas garis mengikuti waktu sekarang (subuh nila, siang biru, asar kekuningan, maghrib ungu-jingga, isya gelap; dasar senja `#46536f`→`#6c7390`), teks di langit gading `#f4f1ea`. Di bawah garis satu permukaan batu hangat `#e9e5de` (gelap: `#14151c`), tanpa kartu; bagian dipisah jarak dan garis tipis `#c9c2b6`. Lampu emas pasir `#d9b98c`/`#f0d3a0` hanya untuk yang berlaku. Aksi utama grafit `#23252b` (gelap: emas). Huruf Schibsted Grotesk (judul, angka tabular) + Atkinson Hyperlegible Next (teks), root 18px.

STORY: Jamaah membuka HP, langsung tahu sholat apa berikutnya, jam berapa, dan sisa waktunya; melihat posisi hari ini di garis atap; menggulir ke kegiatan pekan ini, kabar, lalu Sedekah (nominal siap pilih, lanjut ke QRIS), kas bertanggal dengan status Tutup Buku, dan Donatur terbaru.

FIRST VIEWPORT: HP: kop (logo, nama, Masuk) di langit; nama waktu berikutnya lalu jam raksasa (±9rem), sisa waktu, tanggal, tautan Jadwal bulan ini; garis atap selebar layar naik dari kiri bawah ke kanan atas dengan lima titik bernama + jam; awal Kegiatan di batu; bilah bawah Beranda · Jadwal · Kegiatan · Donasi · Lainnya. Desktop: menu atas; garis atap naik di sisi kanan jam; isi dua kolom, Sedekah + Kas + Donatur di kolom kanan yang menempel.

FORM: Atap Sujud, urutan ke-6 dari daftar undian ulang 2 (hasil undian), diperhalus atas permintaan pemilik dengan referensi Mobbin (Tide Guide, Apple/Not Boring Weather, GoFundMe/Meetup, Circle) dan `ui-ux-pro-max`. seed:cc7323eed82a8ac3. Interaksi khas: jam hidup tanpa muat ulang, celah lampu pindah saat waktu lewat, Zuhur menjadi Jumat di hari Jumat. Tata gerak: satu momen pembuka (garis atap tergambar kiri ke kanan, lampu menyala berurutan), ease-out eksponensial, hanya bila `prefers-reduced-motion: no-preference`; selebihnya diam. Siluet menara di ujung kanan atap: percobaan, menunggu penilaian pemilik. Raise: bingkai tetap (kop dan bilah tidak berpindah); hanya Sedekah bertombol penuh; angka berposisi digit tetap; satu permukaan tanpa kartu; pilihan terpilih bergaris utuh, lainnya putus-putus; satu urusan per layar di HP.

FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance

## Belum diputuskan

- Siluet menara (menunggu pemilik melihat).
- Referensi animasi dari pemilik: https://designed-to-scale.vercel.app/#/request-lifecycle/6 (pemilik mungkin mencari skill animasi; belum dibahas cakupannya).
- Prototipe: `.impeccable/mocks/decision/atap-sujud-v2.html` (lokal).

---
version: 1
slug: "resources-views-pages-beranda-blade-php"
primary_target: "resources/views/pages/⚡beranda.blade.php"
related_targets: []
---

MODE: persuade (beranda publik; tugas utama tetap cepat: cek waktu sholat berikutnya, kegiatan, kas, lalu Sedekah)

Audiens: jamaah semua usia, kebanyakan di HP. Aksi utama: Sedekah lewat QRIS (wajib login). Bukti: jadwal sholat dari server, kas per bulan dengan status Tutup Buku, kegiatan dan kabar asli, daftar Donatur. Batasan: tanpa foto stok atau klaim karangan; hijau hanya di logo; mode terang dan gelap ikut perangkat.

## Direction contract

THESIS: Satu garis atap sujud (konsep ASC "Ibadah kepada Allah": abu-abu naik menjadi putih) membelah layar; lima waktu sholat menempel di garis itu sebagai celah lampu fasad (yang berikutnya menyala) dengan jamnya tertulis di bawah garis mengikuti lengkungan. Menolak susunan baku website masjid (foto besar + sapaan + kartu menu ikon) dan gelombang hiasan di tiap bagian: hanya satu garis atap, di Beranda.

OWN-WORLD: Langit di atas garis mengikuti ketinggian matahari yang diperkirakan dari jadwal Kemenag (subuh -20° fajar shadiq, terbit/maghrib -1°, isya -18° syafaq hilang, zuhur puncak); warna per ketinggian, pagi lebih bersih/merah muda, petang lebih merah (syafaq ahmar); teks di langit memilih gading `#f4f1ea` atau tinta `#10213a` menurut kontras. Tanpa matahari dan bulan (dicoba, ditolak pemilik karena mengganggu). Di bawah garis satu permukaan batu hangat `#e9e5de` (gelap: `#14151c`), tanpa kartu; bagian dipisah jarak dan garis tipis `#c9c2b6`. Lampu emas pasir `#d9b98c`/`#f0d3a0` hanya untuk yang berlaku. Aksi utama grafit `#23252b` (gelap: emas). Huruf Schibsted Grotesk (judul, angka tabular) + Atkinson Hyperlegible Next (teks), root 18px.

STORY: Jamaah membuka HP, melihat jam sekarang, sholat berikutnya dan sisa waktunya, lalu jam kelima waktu di garis atap; menggulir ke kegiatan pekan ini, lalu pita Sedekah (bukti kas bertanggal + status Tutup Buku, baris progres kampanye pembangunan, satu tombol "Sedekah lewat QRIS"), kabar terbaru, 3 Donatur terbaru, dan penutup (alamat, Kontak · Struktur · Profil · Privasi).

FIRST VIEWPORT: HP (acuan 360x760): kop (logo, nama, Masuk) di langit; jam sekarang raksasa (HH:MM, detik hanya di desktop); "Menuju Asar" emas + sisa waktu ("1 jam 16 menit lagi") dua baris; tanggal; tanpa tautan lain. Garis atap selebar layar, landai, lima lampu berjarak rata (9%-84%), jam di bawah garis dimiringkan mengikuti garis singgung, yang tidak terpilih lebih kecil (±11/14px), berikutnya besar + nama emas, yang lewat redup; menara ASC (tiang, puncak runcing kiri, lengkung lampu, kisi) di tepi kanan atap. Awal Kegiatan di batu; bilah bawah Beranda · Jadwal · Kegiatan · Donasi · Lainnya. Urutan HP di bawah atap: Kegiatan, pita Sedekah grafit selebar layar (satu-satunya bidang gelap di bawah atap), Kabar, Donatur, penutup. Desktop: menu atas; garis atap naik di sisi kanan jam; isi dua kolom, kolom kanan menempel berisi panel Sedekah grafit lalu Donatur.

FORM: Atap Sujud, urutan ke-6 dari daftar undian ulang 2 (hasil undian), diperhalus atas permintaan pemilik dengan referensi Mobbin (Tide Guide, Apple/Not Boring Weather, GoFundMe/Meetup, Circle) dan `ui-ux-pro-max`. seed:cc7323eed82a8ac3. Interaksi khas: jam berdetak tanpa muat ulang, lampu, "Menuju …", dan langit pindah saat waktu lewat (transisi 1,6 detik), Zuhur menjadi Jumat di hari Jumat, sesudah Isya "Menuju Subuh besok". Tata gerak: satu momen pembuka (garis atap tergambar kiri ke kanan, lampu menyala berurutan), ease-out eksponensial, hanya bila `prefers-reduced-motion: no-preference`; selebihnya diam. Menara dipakai (pemilik: "lucu juga kalau ada menara", bentuk tidak harus persis). Raise: bingkai tetap (kop dan bilah tidak berpindah); hanya Sedekah bertombol penuh; angka berposisi digit tetap; satu permukaan tanpa kartu; satu urusan per layar di HP.

FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance

## Belum diputuskan

- Referensi animasi dari pemilik: https://designed-to-scale.vercel.app/#/request-lifecycle/6 (pemilik mungkin mencari skill animasi; belum dibahas cakupannya).
- Prototipe acuan seluruh Beranda (disetujui 2026-12-01): `.impeccable/mocks/decision/atap-sujud-v10.html` (lokal, gitignored; `?demo=3` berganti waktu tiap 3 detik, `?jam=HH:MM`, `?tema=gelap`). Keputusan lengkap: spek `2026-11-30-publik-dasbor-redesain-design.md` bagian E9–E11.

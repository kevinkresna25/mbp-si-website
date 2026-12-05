# Grilling halaman Kabar (arah Atap Sujud)

- **Status:** selesai 2026-12-06, tabel akhir dikonfirmasi pemilik, dicatat sebagai **E21** di `2026-11-30-publik-dasbor-redesain-design.md`; prototipe acuan `kabar-v7.html`. Dikerjakan `autopilot`: merge + deploy uji `9846e2a` (2026-12-06, Hasil di `docs/implementation/2026-12-06-kabar-plan.md`). Berkas ini riwayat: jawaban ronde awal (mis. Q1 foto kecil persegi, Q9 kolom 720px, Q16 foto kecil di kanan) digantikan ronde sesudahnya; keputusan akhir hanya baris E21 di spek. Riwayat: Pemilik setuju Kabar dulu, cara mulai sama dengan Donatur, dan baris Hamba Allah tanpa jam
  (bawaan dari laporan tahap Donatur, lihat "Keputusan bawaan").

## Keputusan bawaan

- **Hamba Allah tanpa jam** (pemilik, 2026-12-05): baris Hamba Allah di tab Terbaru `/donors` dan di Beranda "Donatur terbaru" hanya
  menampilkan tanggal ("3 Des"), tanpa jam menit. Nominal tetap. Dikerjakan sebagai perapian kecil di rencana tahap Kabar (data donasi
  publik → review keamanan).

## Fakta (dicek 2026-12-05)

- Rute: `/news` → `pages::kabar` (`resources/views/pages/kabar.blade.php`), `/news/{slug}` → `pages::kabar-detail`, gambar lewat
  `/news/{slug}/image`. `/kabar` sengaja 404.
- Daftar sekarang: h1 "Kabar", lalu per kabar judul bertaut, tanggal "5 Desember 2026" (`created_at`, WIB), cuplikan teks polos ≤160
  karakter. Tanpa foto, kategori, filter, pencarian. Urut `created_at` terbaru (sematan **tidak** dipakai di sini). 10 per halaman,
  `<x-paginasi>`, halaman lewat batas dijepit. Kosong: "Belum ada kabar."
- Detail sekarang: tautan kembali "Kabar", judul, tanggal, gambar opsional (`alt=""`, maks 80vh, bertaut ke ukuran penuh di tab baru),
  isi HTML `.isi-tulisan` (dipakai bersama Profil), tombol "Buka album foto" bila ada tautan album. Kabar tersembunyi = 404.
- Data: `judul` (150), `slug` tetap, `isi` (HTML bersih: p, h2, h3, tebal, miring, daftar, kutipan, tautan), satu `gambar` opsional (WebP,
  sisi terpanjang 1600px, **satu ukuran**, tanpa thumbnail), `tautan_album`, `sematkan_sampai`, `tampil`. Tanpa penulis, kategori,
  ringkasan, jadwal terbit. Kabar = pengumuman, artikel singkat, laporan kegiatan sekaligus.
- Ditaut dari: Beranda "Kabar terbaru" (3 item: sematan dulu lalu terbaru; item pertama berfoto jadi sorotan besar, sisanya baris tanggal
  + judul; tautan "Semua"), lembar Lainnya. Tidak di bilah bawah dan penutup. Galeri ikut mengambil kabar bertautan album.
- CSS: utilitas Tailwind `neutral-*` (sudah dipetakan ke token), belum ada kelas Atap Sujud khusus. Beranda `.bagian.kabar` sudah Atap
  Sujud.
- Data contoh deploy uji: 2 kabar tanpa foto (seeder) + satu kabar contoh berfoto di luar seeder (`kabar/contoh-survei.webp`).
- Pola rumah: pagination Donatur ("Halaman x dari y", dua tombol besar), format waktu Donatur ("Hari ini", "Kemarin", "3 Des"), sorotan
  Beranda, tata letak desktop dua kolom Kegiatan/Donasi/Keuangan.

## Referensi Mobbin (20)

Profesional:
1. [Public](https://mobbin.com/screens/25e92a0c-7016-483f-8346-a0c4589f6183): judul tebal, "sumber · Kemarin", foto kecil persegi di kanan, garis tipis.
2. [Fidelity](https://mobbin.com/screens/0875366d-26dc-46ba-a41c-95b26a1ca9be): pola sama, waktu relatif di bawah judul.
3. [Yahoo Finance](https://mobbin.com/screens/218ad372-b95a-4d02-9e9e-937220c6825d): satu sorotan foto penuh dengan judul di atasnya, lalu daftar.
4. [Realtor.com](https://mobbin.com/screens/605337a2-bbfe-4f63-b387-122c0208f6dd): sorotan besar (foto, judul, tanggal), lalu baris foto kiri.
5. [NYT web](https://mobbin.com/screens/9239f156-16b4-4dc7-acb2-91215afcbe68): kolom baca sempit, judul, dek, foto, keterangan.

Rapi:
6. [Weverse Notice](https://mobbin.com/screens/d31f7bc1-9b97-44e5-b078-a384fc7014b3): pengumuman teks saja, judul + tanggal, tanpa foto.
7. [Binance](https://mobbin.com/screens/bda43ef4-7c9b-43df-b597-0b51abc293eb): ikon pengumuman + judul tebal + waktu.
8. [Substack web](https://mobbin.com/screens/748e369a-1f0e-444f-a010-dd66dafd23bb): kolom baca sempit, tanggal kecil, serif lega.
9. [Medium](https://mobbin.com/screens/4f107d9f-d517-421c-b4e4-f336f9b71fbc): badan teks besar, foto dengan keterangan.
10. [Obvious](https://mobbin.com/screens/48ebdb36-0d47-4585-8e92-fee7b45133f8): judul, dek, tanggal, foto, daftar isi di samping (desktop).

Unik/menarik:
11. [The Atlantic](https://mobbin.com/screens/a5a84d83-acea-47ce-9a9d-645419a3f9f9): judul serif, foto kecil kiri, nama penulis huruf mesin tik.
12. [Tolan](https://mobbin.com/screens/2ba3c2f7-b444-4218-82ac-619701090aa5): foto penuh di atas, tanggal kecil, badan hangat, kutipan besar.
13. [Formula 1](https://mobbin.com/screens/11a7bec2-741a-4700-8747-9915c1c0c4c4): foto sepenuh layar, judul tebal di atas foto, tombol "READ".
14. [NYT iOS](https://mobbin.com/screens/f69f81ed-df43-4403-a6db-edb017b7e76a): foto tepi ke tepi, keterangan, label rubrik kecil.
15. [HYPE](https://mobbin.com/screens/852f121d-5a1c-446e-8475-2c62706305f6): rubrik, judul, dek, sumber · waktu, lalu foto.

Modern:
16. [Apple News](https://mobbin.com/screens/803100e6-407e-4c0d-8d88-5377389055f3): foto persegi kiri, judul tebal, waktu relatif.
17. [NBA](https://mobbin.com/screens/9eafc8f4-2cb1-4b39-9d8a-8a2a9b0bfade): "Top headlines", foto kiri lebar, judul dua baris.
18. [Going web](https://mobbin.com/screens/11e20868-bb75-4ff5-92bc-9e7dc5dbc9ff): desktop, sorotan besar kiri + 3 baris kanan.
19. [Quartz web](https://mobbin.com/screens/f4c1e482-190b-41f3-ac26-832048c1d524): kolom berita padat, waktu baca.
20. [GetYourGuide web](https://mobbin.com/screens/0a6966e7-6efe-4341-aee0-eb16cdedbb94): judul sangat besar, dek, foto lebar membulat.

## Ronde 1

Pemilik: "yaa aku ikut saranmu deh" (semua saran Claude, 2026-12-05).

| No | Keputusan |
|---|---|
| Q1 | Baris daftar: tanggal kecil, judul tebal, cuplikan ≤2 baris; foto kecil persegi di kanan hanya bila berfoto (tanpa kotak kosong); pemisah garis tipis, tanpa kartu. |
| Q2 | Urutan seperti Beranda (sematan dulu, lalu terbaru). Halaman 1: kabar pertama tampil besar (foto lebar, tanggal, judul, cuplikan) bila berfoto, kalau tidak jadi baris biasa. Tanpa label "Disematkan". |
| Q3 | Tanggal daftar "Hari ini" / "Kemarin" / "3 Des" / "3 Des 2025", tanpa jam; detail "Jumat, 5 Desember 2026". |
| Q4 | Pagination pola Donatur ("Halaman x dari y", Sebelumnya/Berikutnya), 10 per halaman, gulir ke judul daftar. |
| Q5 | Tanpa filter, kategori, pencarian. |
| Q6 | Detail: kembali → judul besar → tanggal lengkap → foto selebar kolom (ketuk = ukuran penuh) → isi huruf besar lega → "Buka album foto". |
| Q7 | Akhir detail: "Kabar lainnya", 3 kabar terbaru selain yang dibuka, pola baris Q1. |
| Q8 | Tombol "Bagikan" di bawah judul detail: menu bagikan bawaan di HP, salin tautan bila tidak ada (fitur baru, disetujui). |
| Q9 | Desktop: daftar dan detail satu kolom ±720px di tengah; foto kecil daftar sedikit lebih besar. |
| Q10 | Foto daftar memakai gambar yang ada, dimuat malas, tanpa ukuran kecil baru (catat sebagai jalan pintas). |

## Prototipe dan ronde 2

- **v1** (`kabar-v1.html`, baris ala Public/Fidelity): pemilik "agak kureng", minta referensi yang rapi dan unik. Referensi tambahan:
  [Nike Run Club](https://mobbin.com/screens/c20a7fbc-a50f-4f54-8d4f-4fec4bf84ca1),
  [Monzo](https://mobbin.com/screens/8f921563-4da7-4e2b-98ea-e3e5e47b9229),
  [Gumloop](https://mobbin.com/screens/48782b0a-881f-44cf-81cf-c4bcbc6b8e30),
  [Tally](https://mobbin.com/screens/cd537297-7313-4098-ad1a-0595d1781b81),
  [Garmin Connect](https://mobbin.com/screens/ca2f0e62-6df9-45b5-8276-283e6c6ae7c9),
  [Stoic](https://mobbin.com/screens/3b75b9c1-6d60-43c7-b03b-53efaab5a62f) (Arah A linimasa, dipilih);
  New Yorker/Atlantic/HBX/Bloomberg (Arah B majalah), Retro (Arah C sampul bulanan).
- **v2** (`kabar-v2.html`, Arah A: judul bulan menempel, kotak tanggal, foto lebar; mode `?banyak=1` 150 kabar). Pemilik bertanya apakah
  kabar lama tetap tampil (ya, 10 per halaman mundur) dan bagaimana Kegiatan bila banyak (Agenda ≤30 hari/60 jadwal, Rutin pendek,
  Sudah lewat 12 per halaman per bulan; tombol halaman masih gaya lama). Jawaban Q11–Q13 "ikut saranmu semua":
  - **Q11** `x-paginasi` (Kabar + Kegiatan "Sudah lewat") diubah ke pola Donatur di tahap ini; susunan Kegiatan tidak diubah.
  - **Q12** tanpa "lompat ke bulan" dulu; ditambah bila kabar sudah ratusan dan pengurus sulit mencari.
  - **Q13** kabar disematkan tetap besar di atas halaman 1, di luar urutan bulan.
- Pemilik: v2 "masih belum konsisten". **v3** (`kabar-v3.html`): linimasa disalin dari Agenda Kegiatan (garis + titik kiri, kolom tanggal
  angka + hari "Sen"/"Hari ini"/"Kemarin", label bulan kecil, pita sorot hari ini, kabar sehari dikelompokkan); sorotan tetap pola Beranda.
- Pemilik: v3 "tambah kureng banget", minta dicek dengan skill desain. Kritik `impeccable critique` dua agen (A desain, B detektor):
  akar masalah v1–v3 = membuat umpan berita, padahal Kabar yang disetujui di Beranda hanya tanggal + judul. Temuan utama: cuplikan
  abu-abu terpotong di semua butir (tidak bisa dikendalikan pengurus), pola jadwal (Agenda) untuk bacaan masa lalu (tanggal mengalahkan
  judul, kolom judul ±236px di 360px, "Kemarin" meluber), alat pemisah berlebih dan dua sistem tanggal, foto tanpa aturan tunggal, emas
  di atas batu di detail. Detektor: tanpa anti-pola, hanya nilai ukuran/radius literal. Skor heuristik v3 23/40.
- **v4** (`kabar-v4.html`): daftar = pola "Kabar terbaru" Beranda apa adanya (sorotan foto + "28 November 2026" + judul; baris kolom
  tanggal 56px angka + bulan, tahun bila bukan tahun ini, judul saja); tanpa cuplikan, foto baris, linimasa, label bulan, kata relatif;
  desktop sorotan foto 4:3 kiri seperti Beranda; kosong "Belum ada kabar. Pengumuman dan berita masjid akan tampil di sini." + "Lihat
  kegiatan"; detail tetap, "Kabar lainnya" pakai baris yang sama, kutipan bergaris `garis`, tautan bergaris `emas-teks`.
- Pemilik: v4 baik tetapi tahun lalu "polos banget". **v5** (`kabar-v5.html`): label tahun besar ("2025" + garis) saat tahun berganti
  (kolom tanggal di bawahnya tanpa tahun), foto kecil persegi 56px di kanan baris berfoto (80px di PC). Pemilik: "masih oke", tanya
  ide perbaikan, dan tampilan PC tidak konsisten (kolom 720px di tengah, judul tidak sejajar logo; halaman lain selebar 1200 dua kolom).
- **v6** (`kabar-v6.html`): kepala seperti Kegiatan (judul + tautan "Galeri ›"); PC selebar wadah 1200: sorotan foto 16:9 kiri + judul
  besar kanan, daftar dua kolom (urut ke bawah, seperti "Sudah lewat" Kegiatan), label tahun membentang; detail PC dua kolom: tulisan
  kiri (±720px), "Kabar lainnya" + "Semua kabar ›" menempel di kanan. HP tetap seperti v5 + tautan Galeri.
- Q14–Q17 "ikut saranmu dah" (2026-12-06): **Q14** pratinjau tautan (Open Graph) di detail Kabar: foto kabar, judul, kalimat pertama;
  tanpa foto pakai logo masjid (render ASC belum boleh di produksi). **Q15** pesan Bagikan "Kabar Masjid Bukit Palma: <judul>" + tautan.
  **Q16** baris "Kabar terbaru" Beranda ikut foto kecil kanan. **Q17** foto detail dibuka penuh layar di halaman yang sama, tombol Tutup
  besar. Tidak disarankan: tanda "Baru".
- Pemilik: foto di baris "kok kecil", minta dicek di berbagai perangkat dan warna. **v7** (`kabar-v7.html`) dua varian, dicek di 360 terang,
  430 gelap, 768 Maghrib, 1440 gelap (`.impeccable/review/kabar-v7/lembar-A.png`, `lembar-B.png`, `lembar-pc.png`): B foto kanan 4:3
  lebih besar (104×78 HP, 160×120 tablet, 144×108 PC) menjepit judul jadi 4 baris di 360px; A (`?foto=lebar`) foto 16:9 selebar kolom
  judul (maks 400px) di bawah judul, judul utuh 2 baris di semua lebar. Saran Claude: A.
- Pemilik: gambar kabar 4 Des "agak gimana". Penyebab: `kabar-v7.html` terbuka di varian B; foto panorama (±2,2:1) dipotong jadi 4:3
  kecil (bangunan terpotong kiri-kanan) dan judul terjepit 4 baris. Perbaikan v7: varian A jadi bawaan (`?foto=kanan` = B), foto baris
  memakai **rasio asli** (panorama utuh), lebar kolom judul maks 400px, tinggi maks 280px (foto tegak dipotong tengah).
  Perbandingan: `.impeccable/review/kabar-v7/banding-4des.png`.

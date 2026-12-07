---
name: Masjid Bukit Palma
description: Website jamaah Masjid Bukit Palma, Surabaya — arah visual Atap Sujud
colors:
  batu: "light-dark(#e9e5de, #14151c)"
  batu-2: "light-dark(#dcd6cc, #1d1f28)"
  garis: "light-dark(#c9c2b6, #30333f)"
  teks: "light-dark(#23252b, #ece6dc)"
  redup: "light-dark(#5a5650, #a8a8b4)"
  gading: "#f4f1ea"
  gading-redup: "#c9c4ba"
  emas: "#d9b98c"
  emas-terang: "#f0d3a0"
  emas-teks: "light-dark(#6e4f2a, #d9b98c)"
  aksi: "light-dark(#23252b, #d9b98c)"
  aksi-teks: "light-dark(#f4f1ea, #1a1612)"
  tinta-di-emas: "#1a1612"
  grafit: "#23252b"
  pita: "light-dark(color-mix(in srgb, var(--lantai) 40%, #fbfaf7), #1f2129)"
  menara: "light-dark(#f7f5f0, #cfd2dc)"
  garis-atap: "#f7f5f0"
  tinta-langit: "#10213a"
  aksen-langit-tinta: "#6e4a12"
  alas-logo: "#fbfaf7"
typography:
  display:
    fontFamily: "Schibsted Grotesk, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(5.5rem, 27vw, 9rem)"
    fontWeight: 800
    lineHeight: 0.95
    letterSpacing: "-0.035em"
    fontFeature: "tnum"
  headline:
    fontFamily: "Schibsted Grotesk, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.2rem"
    fontWeight: 700
    lineHeight: 1.3
  title:
    fontFamily: "Schibsted Grotesk, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.25rem"
    fontWeight: 700
  figure:
    fontFamily: "Schibsted Grotesk, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.6rem"
    fontWeight: 800
    lineHeight: 1
    fontFeature: "tnum"
  body:
    fontFamily: "Atkinson Hyperlegible Next, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.5
  button:
    fontFamily: "Schibsted Grotesk, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 800
  label:
    fontFamily: "Schibsted Grotesk, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.85rem"
    fontWeight: 700
  label-kecil:
    fontFamily: "Schibsted Grotesk, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.72rem"
    fontWeight: 700
    lineHeight: 1.15
rounded:
  lampu: "3px"
  status: "6px"
  butir: "0.625rem"
  popover: "1rem"
  lembar: "1.25rem"
  panel: "24px"
  penuh: "999px"
spacing:
  tepi: "16px"
  tepi-lebar: "32px"
  baris: "12px"
  bagian: "28px"
  kolom: "40px"
  kolom-lebar: "64px"
  bilah: "72px"
  maks: "1200px"
components:
  tombol-aksi:
    backgroundColor: "{colors.aksi}"
    textColor: "{colors.aksi-teks}"
    typography: "{typography.button}"
    rounded: "{rounded.penuh}"
    height: "52px"
    width: "100%"
  tombol-sedekah:
    backgroundColor: "{colors.emas}"
    textColor: "{colors.tinta-di-emas}"
    typography: "{typography.button}"
    rounded: "{rounded.penuh}"
    height: "52px"
    width: "100%"
  tombol-masuk:
    typography: "{typography.label}"
    rounded: "{rounded.penuh}"
    padding: "9px 16px"
    height: "44px"
  menu-atas-tautan:
    typography: "{typography.label}"
    rounded: "{rounded.penuh}"
    padding: "10px 12px"
    height: "44px"
  bilah:
    backgroundColor: "{colors.batu}"
    textColor: "{colors.redup}"
    height: "{spacing.bilah}"
  bilah-aktif:
    textColor: "{colors.teks}"
  lainnya:
    backgroundColor: "{colors.batu}"
    textColor: "{colors.teks}"
    rounded: "{rounded.lembar}"
  lainnya-butir:
    textColor: "{colors.teks}"
    rounded: "{rounded.butir}"
    padding: "0.5rem 0.75rem"
    height: "44px"
  lainnya-butir-aktif:
    backgroundColor: "{colors.batu-2}"
  pita-sedekah:
    backgroundColor: "{colors.pita}"
    textColor: "light-dark({colors.grafit}, {colors.gading})"
    rounded: "{rounded.panel}"
    padding: "28px"
  lencana-status:
    backgroundColor: "{colors.batu-2}"
    textColor: "{colors.teks}"
    rounded: "{rounded.status}"
    padding: "1px 7px"
---

# Design System: Masjid Bukit Palma

## Overview

**Creative North Star: "Atap Sujud"**

Satu garis atap sujud (konsep ASC "Ibadah kepada Allah": abu-abu naik menjadi putih) membelah Beranda. Di atas garis ada langit yang warnanya mengikuti ketinggian matahari hari ini, dihitung dari jadwal sholat Kemenag; di bawahnya satu permukaan batu hangat tempat seluruh isi berdiri. Lima waktu sholat menempel di garis itu sebagai celah lampu fasad: yang berikutnya menyala emas, yang sudah lewat redup, jamnya ditulis miring mengikuti garis singgung. Menara ramping putih dengan lengkung lampu emas berdiri di ujung kanan atap.

Kepadatannya rendah dan pembacanya jamaah semua usia, kebanyakan di HP: akar huruf 18px, target sentuh minimal 44px, satu urusan per layar di HP. Hierarki dibangun dengan ukuran dan bobot dua keluarga huruf, bukan dengan kartu, bingkai, atau bayangan. Bagian dipisah jarak dan garis tipis; satu-satunya wadah berlatar di bawah atap adalah pita Sedekah (kartu terang di mode terang, bidang grafit di mode gelap), satu-satunya tempat bertombol penuh. Gerak hanya satu momen pembuka (garis atap tergambar, menara muncul, lampu menyala berurutan) dan pergantian waktu; selebihnya diam.

Mode terang dan gelap mengikuti perangkat dan bisa diganti dari lembar Lainnya. Batu dan teks berbalik lewat `light-dark()`; langit tidak berbalik, karena langit milik matahari, bukan milik tema. Yang ditolak: susunan baku website masjid (foto besar, sapaan, kartu menu berikon), gelombang hiasan di tiap bagian, gambar matahari atau bulan di langit (dicoba, ditolak pemilik), foto stok, dan hijau di luar logo. Arah lama "Shaf" (lengkung beratap bulat, panel jam grafit, Plus Jakarta Sans) sudah tidak berlaku dan tidak boleh dihidupkan lagi.

**Cakupan saat ini.** Sistem ini lahir dari Beranda (`resources/views/pages/beranda.blade.php`) dan kerangka publik (`layouts/app.blade.php`, `components/kop.blade.php`). Halaman publik lain baru mewarisi token dan bingkainya (kop, bilah bawah, lembar Lainnya, penutup, skala `neutral-*` yang dipetakan ulang ke batu); tampilannya masih markup lama dan akan ditata ulang satu halaman demi satu halaman. Dasbor (panel Filament) punya tema sendiri (Plus Jakarta Sans, `resources/css/panel-font.css`) dan belum tercakup dokumen ini.

**Key Characteristics:**
- Langit dinamis di atas, batu hangat di bawah, satu garis atap putih di antaranya.
- Emas berarti cahaya: lampu yang berlaku, menara, dan aksi Sedekah di pita.
- Dua suara huruf: Schibsted Grotesk untuk judul, angka, dan navigasi; Atkinson Hyperlegible Next untuk teks; akar 18px.
- Datar dan tanpa kartu; bagian dipisah jarak dan garis tipis.
- Bingkai tetap: kop di atas, bilah lima tujuan di bawah (HP), menu atas (desktop).

## Colors

Batu hangat dan tinta sebagai bahan dasar, langit yang dihitung, dan emas pasir yang hanya menyala.

### Primary
- **Emas Pasir** (`emas`): lampu yang sudah lewat, garis aktif di bilah bawah, tombol "Sedekah sekarang" di pita gelap (mode gelap), isian progres dan cincin fokus di pita gelap, aksi utama di mode gelap, warna seleksi teks dan `accent-color`.
- **Emas Lampu Menyala** (`emas-terang`): lampu waktu berikutnya beserta pendarnya, lengkung lampu menara, nama waktu di langit saat teks langit gading, huruf tombol Sedekah di pita terang.
- **Emas Tulisan** (`emas-teks`): satu-satunya bentuk emas sebagai teks di atas batu: tautan "Semua", label waktu berikutnya di bawah garis, titik lencana status, garis bawah halaman aktif di Lainnya, hover tautan penutup, dan cincin fokus bawaan. Di mode gelap ia kembali menjadi emas pasir.

### Secondary
- **Grafit Fasad** (`grafit`): teks di pita terang, aksi utama di mode terang (`aksi`), dan bidang tombol Sedekah di pita terang (huruf `emas-terang`, meniru dinding grafit berkaligrafi emas; emas pasir di kartu pucat hanya ~1,6:1, keputusan pemilik 2026-12-04).
- **Pita** (`pita`): di mode terang kartu sedikit lebih cerah dari lantai, `color-mix(in srgb, var(--lantai) 40%, #fbfaf7)`, sehingga ikut langit dan transisinya; garis tepi `rgb(16 33 58 / 0.1)`, keterangan `#5a5650`, tautan dan cincin fokus `emas-teks`, isian progres `#b08850`. Di mode gelap bidang `#1f2129` (sedikit lebih biru dari grafit agar terbaca di atas batu gelap).
- **Gading** (`gading`): teks di atas pita gelap dan di atas langit gelap; juga teks tombol aksi di mode terang (`aksi-teks`).
- **Gading Redup** (`gading-redup`): keterangan di pita gelap (bukti kas, angka kampanye, catatan login).
- **Tinta di Emas** (`tinta-di-emas`): teks di atas isian emas (tombol Sedekah, seleksi, tombol aksi gelap).

### Tertiary
- **Langit**: tidak punya satu nilai. `resources/js/langit.js` memegang dua tabel warna [atas, tengah, bawah] per ketinggian matahari, `PAGI` (lebih jernih, merah muda di horizon) dan `PETANG` (lebih merah, syafaq ahmar), dari -60° sampai puncak 75°. Ketinggian diperkirakan dari jadwal: Subuh -20° (fajar shadiq), terbit dan Maghrib -1°, Isya -18° (syafaq hilang), Zuhur puncak, tengah malam -60°. Tanpa JS, `data-waktu` (subuh, siang, asar, maghrib, isya) memberi lima gradien cadangan di `app.css`. Tabel itu sumber kebenaran; jangan disalin ke tempat lain.
- **Tinta Langit** (`tinta-langit`) dan **Aksen Langit Tinta** (`aksen-langit-tinta`): pasangan teks dan nama waktu saat langit cukup terang sehingga tinta mengalahkan gading.
- **Putih Atap** (`garis-atap`, `menara`): garis atap 2,5px dan badan menara; garis tetap putih di kedua mode, menara sedikit meredup di mode gelap.

### Neutral
- **Batu** (`batu`): satu-satunya permukaan halaman, juga bilah bawah dan lembar Lainnya. Di **semua halaman publik, mode terang**, batu ikut langit (`--lantai`, `warnaLantai` di `resources/js/langit.js`): batu siang `#ece8e1` ↔ batu malam `#cdc7be` menurut ketinggian matahari, dicampur 14% warna bawah langit, dijaga agar Tinta Redup ≥ 4,5:1, transisi 1,6 detik di `:root`. Di Beranda warnanya dipasang `atap-sujud.js`; di halaman lain oleh `resources/js/lantai.js` dari jadwal hari ini di `body[data-jadwal]`, tanpa transisi saat halaman dibuka langsung, dan warnanya tetap saat pindah halaman dengan `wire:navigate` supaya lantai tidak berganti warna. Mode gelap memakai batu tetap.
- **Batu Tua** (`batu-2`): hover dan butir aktif di Lainnya, latar lencana status.
- **Garis Batu** (`garis`): pemisah bagian dan baris, batas atas bilah dan penutup, garis bawah tautan penutup.
- **Tinta** (`teks`): teks utama dan label aktif.
- **Tinta Redup** (`redup`): keterangan, nama hari pada tanggal, label bilah tak aktif, waktu yang sudah lewat.
- **Alas Logo** (`alas-logo`): lingkaran terang di belakang logo agar logo hijau tampil dalam warna aslinya di kedua mode.

Skala Tailwind `neutral-50…950` dan `white` dipetakan ulang ke nilai batu dan tinta di `@theme` (dan berbalik di mode gelap) supaya halaman yang belum ditata ulang ikut tema tanpa diubah. Token `grafit-garis`, `aktif`, `aktif-teks` adalah sisa sementara untuk halaman lama dan beberapa tampilan Dasbor; jangan dipakai di permukaan baru.

### Named Rules
**Aturan Langit Milik Matahari.** Langit hanya ada di atas garis atap Beranda, warnanya dihitung dari ketinggian matahari, dan sama di mode terang maupun gelap. Teks di langit memilih gading atau tinta yang kontras minimumnya terbesar terhadap stop atas dan tengah (label di garis: terhadap stop bawah); stop disetel agar teks tetap ≥4,5:1 dan aksen ≥3:1 di **semua** ketinggian matahari (tes `langit.test.js`), termasuk stop tengah dan atas siang yang digelapkan (disetujui pemilik 2026-12-02) dan tengah fajar `#5f669c` (2026-12-03). Karena kontras hanya dijamin terhadap stop atas dan tengah, titik `--l2` di gradien diletakkan di bawah baris tanggal: 66% di bawah 1080px, 85% di desktop (`--l2-di`).

**Aturan Emas Adalah Cahaya.** `emas` dan `emas-terang` hanya muncul sebagai cahaya: lampu, menara, aksen nama waktu di langit, garis aktif bilah, tombol Sedekah di pita (isian emas di mode gelap, huruf emas di atas grafit di mode terang), dan progres di pita gelap. Di atas batu terang emas tidak pernah menjadi teks; tulisan emas di batu selalu `emas-teks` (sekitar 6:1).

**Aturan Satu Wadah.** Di bawah atap hanya pita yang berlatar (pita Sedekah; pengecualian per halaman yang disetujui: pita Donasi, kartu WhatsApp Masjid di Kontak; Dasbor memakai kartu untuk tabel, form, dan widget, lihat Cards): kartu terang yang ikut lantai di mode terang, satu-satunya bidang gelap di mode gelap. Bagian lain berdiri langsung di batu.

**Aturan Hijau Milik Logo.** Hijau hanya ada di logo, dalam warna aslinya, di atas alas terang. Hijau bukan warna halaman.

## Typography

**Display Font:** Schibsted Grotesk (dengan ui-sans-serif, system-ui, sans-serif), di-host sendiri, bobot 400–800
**Body Font:** Atkinson Hyperlegible Next (dengan ui-sans-serif, system-ui, sans-serif), di-host sendiri, bobot 200–800

**Character:** Schibsted Grotesk memberi angka jam yang padat dan tegas serta judul yang bersuara; Atkinson Hyperlegible Next menjaga teks berjalan tetap terbaca bagi jamaah lansia. Akar huruf `112.5%` (1rem = 18px), dengan `font-size-adjust: from-font`.

### Hierarchy
- **Display** (800, `clamp(5.5rem, 27vw, 9rem)`, 0.95, -0.035em, tabular): jam sekarang di langit, satu per halaman. Detik tampil hanya ≥720px sebagai `0.3em` bobot 700.
- **Headline** (700, 1.2rem, 1.3): "Menuju … · sisa waktu" di bawah jam; nama waktu di dalamnya 800, 1.35rem, warna aksen langit. Di HP sisa waktu turun ke baris kedua.
- **Title** (700, 1.25rem): judul bagian (Kegiatan terdekat, Sedekah, Kabar terbaru, Donatur terbaru).
- **Figure** (800, 1.6rem, 1, tabular): angka tanggal di kolom kiri baris; nama hari/bulan di bawahnya 0.72rem huruf biasa ("Jum", "Nov"), redup. Jam ditulis `HH:MM` dengan titik dua di semua tempat (waktu sholat, kegiatan, donatur), keputusan 2026-12-03.
- **Body** (400, 1rem, 1.5): teks berjalan. Judul baris 700, 1rem, 1.3, `text-wrap: balance`; keterangan baris 0.85rem redup.
- **Button** (800, 1rem): tombol aksi penuh.
- **Label** (700, 0.85rem): menu atas, Masuk/Dasbor, tautan "Semua".
- **Label kecil** (700, 0.72rem, 1.15): nama lima waktu di garis atap (jamnya 0.98rem, berikutnya 1.12rem); bilah bawah 0.7rem. Di HP nama waktu turun ke 0.6rem dan jam ke 0.8rem; waktu berikutnya 0.74rem/1.1rem. Ini batas bawah, jangan lebih kecil.

### Named Rules
**Aturan Dua Suara.** Schibsted Grotesk untuk judul, angka, navigasi, tombol, dan label; Atkinson Hyperlegible Next untuk teks berjalan. Tidak ada keluarga ketiga di halaman publik.

**Aturan Digit Tetap.** Setiap jam, tanggal, dan nominal memakai kelas `angka` (Schibsted, `tabular-nums`) agar tidak bergoyang saat berganti. Pengecualian: rupiah statis di halaman Donasi (angka pita dan Kampanye lain) dan Keuangan tanpa tabular, karena titik ribuan tabular di Schibsted terlihat renggang ("Rp159 . 250 . 000"), keputusan 2026-12-04.

## Layout

Satu kolom isi selebar `maks` dengan tepi `tepi` (16px, menjadi 32px ≥720px) di dalam `.wadah`. Beranda tersusun dari atas: langit (kop, jam), garis atap (tinggi 200px di HP, 240px ≥720px, 320px ≥1080px), lalu isi di batu.

- **Pintasan (<1080px, selama bilah bawah tampil):** satu baris empat lingkaran di bawah garis atap: Keuangan, Galeri, Profil, Kontak. Desktop tidak memakainya karena ada menu atas dan penutup.
- **HP (<720px):** satu kolom, urutan Pintasan, Kegiatan, pita Sedekah selebar layar (keluar dari tepi), Kabar, Donatur, penutup. Bilah bawah tetap setinggi 72px; `body` dan `scroll-padding-bottom` memberi ruang untuknya. Lima lampu berjarak rata dari 9% sampai 84% lebar atap.
- **Tablet (≥720px):** pintasan selebar isi, lalu dua kolom sama lebar, jarak kolom 40px; pita menjadi panel membulat 24px dengan padding 28px.
- **Desktop (≥1080px):** menu atas menggantikan bilah; garis atap naik di sisi kanan jam (ditarik ke atas 215px) dan lampu tersebar dari 44% sampai 86% lebar isi; isi `1.6fr / 1fr` dengan jarak 64px, kolom kanan (Sedekah lalu Donatur) menempel saat digulir.
- **Ritme:** bagian berjarak 28px vertikal dengan garis atas tipis (kecuali yang pertama); baris berjarak 12px dengan garis atas; kolom tanggal baris 56px, jarak 14px.
- **Label di tepi:** posisi lampu dijepit agar labelnya tidak terpotong di tepi atap.

Halaman publik lain memakai bingkai yang sama (kop di batu, `main` `max-w-5xl` dengan padding 16–24px, penutup, bilah, Lainnya) sampai ditata ulang.

### Named Rules
**Aturan Bingkai Tetap.** Kop dan bilah tidak berpindah antarhalaman; navigasi `wire:navigate` hanya mengganti isi.

## Elevation & Depth

Datar. Kedalaman datang dari pertemuan langit dan batu di garis atap, dari satu wadah (pita Sedekah), dan dari garis tipis, bukan dari bayangan.

### Shadow Vocabulary
- **Lembar melayang** (`box-shadow: 0 -12px 32px -8px rgb(0 0 0 / 0.25)` di HP, `0 12px 32px -8px rgb(0 0 0 / 0.25)` ≥1080px): hanya lembar Lainnya. Di HP disertai tirai `rgb(0 0 0 / 0.35)`; di desktop tanpa tirai.
- **Pendar lampu** (`box-shadow: 0 2px 16px 3px #f0d3a080`): hanya lampu waktu berikutnya di garis atap.
- **Pengecualian halaman Kegiatan (E17, prototipe disetujui pemilik):** bayangan tipis `0 6px 12px -8px rgb(0 0 0 / 0.35)` pada tab Agenda · Rutin · Sudah lewat hanya saat menempel (`scroll-state(stuck: top)`), dan pendar emas 4px pada titik hari ini di garis waktu agenda (lampu hari ini).

### Named Rules
**Aturan Datar di Bawah Atap.** Tidak ada bayangan pada bagian, baris, tombol, atau pita. Bayangan hanya untuk lapisan yang benar-benar melayang (Lainnya) dan untuk cahaya lampu yang menyala.

## Shapes

Satu kurva besar dan selebihnya bentuk tenang. Garis atap adalah kurva Bézier kubik yang landai di kiri dan naik ke kanan, digambar ulang mengikuti lebar layar; batu mengisi area di bawahnya. Menara: tiang ramping dengan puncak runcing ke kiri, lengkung lampu emas, dan kisi horizontal tipis yang dipotong lengkung bawah. Lampu waktu berupa kapsul kecil (22×5px, berikutnya 34×7px, sudut 3px) yang ikut miring bersama labelnya.

Komponen interaktif berbentuk pil (999px): menu atas, Masuk/Dasbor, tombol aksi, jalur progres. Bidang yang lebih besar memakai sudut lembut: pita Sedekah 24px (≥720px), lembar Lainnya 1.25rem di sisi atas (HP) atau 1rem penuh (desktop), butir Lainnya 0.625rem, lencana status 6px. Garis pemisah 1px; garis atap 2.5px; garis tepi Masuk 1.5px dari warna teks 55%.

### Named Rules
**Aturan Satu Garis Atap.** Kurva atap besar hanya muncul sekali, di Beranda. Ia bukan hiasan pemisah bagian di halaman lain; siluetnya boleh hadir sebagai ikon Beranda di bilah bawah.

## Components

### Buttons
- **Shape:** pil penuh (999px), tinggi 52px, selebar wadahnya.
- **Aksi:** grafit dengan teks gading di mode terang, emas dengan teks tinta di mode gelap; Schibsted 800 1rem.
- **Sedekah (di pita):** selalu emas dengan teks tinta di kedua mode; satu-satunya tombol penuh di Beranda.
- **Hover / Focus:** hover `filter: brightness(1.12)`; fokus memakai cincin global (lihat Navigation).
- **Masuk / Dasbor:** pil bergaris 1.5px dari warna teks 55%, padding 9px 16px, tinggi 44px; hover isian warna teks 12%. Versi Dasbor membawa lingkaran inisial 1.5rem.

### Chips
- **Lencana status:** latar batu tua, garis 1px `garis`, sudut 6px, teks 0.78rem 700, didahului kotak kecil 8px emas tulisan. Dipakai untuk keadaan seperti "Libur".

### Cards / Containers
- **Tanpa kartu.** Bagian berdiri langsung di batu, dipisah garis atas 1px dan padding 28px.
- **Pita Sedekah:** satu-satunya wadah berlatar. Mode terang: kartu `pita` yang ikut lantai, garis tepi 1px `rgb(16 33 58 / 0.1)`, teks grafit, pemisah internal dan jalur progres tinta 10–12%, isian `#b08850`. Mode gelap: bidang `#1f2129` tanpa garis tepi, teks gading, pemisah `rgb(244 241 234 / 0.16)`, jalur gading 20%, isian emas. Di HP selebar layar tanpa sudut, ≥720px panel 24px dengan padding 28px. Warna per peran ada di variabel `--pita-*` pada `.sedekah`. Isinya gambar kampanye (2:1, sudut 12px, bila ada), judul kampanye, jalur progres 8px, angka singkat (`Rupiah::singkat`, dibulatkan ke bawah: "Rp159 jt dari Rp450 jt · 11 jamaah"; nilai progres untuk pembaca layar memakai rupiah penuh), tombol "Sedekah sekarang", dan untuk tamu saja catatan "Masuk dengan akun Google dulu.". Halaman publik tidak pernah menyebut cara bayar (QRIS, Virtual Account, transfer); itu hanya di Dasbor (E18 no. 13). Saldo kas dan Tutup Buku tidak tampil di Beranda, hanya di halaman Keuangan.
- **Pita Donasi (`/donate`):** pita yang sama tanpa gambar dan judul (keduanya di batu di atasnya, bersama keterangan penuh). Isinya tiga angka rupiah penuh: Terkumpul besar sebaris, Target dan Jamaah sejajar di bawahnya dipisah garis `--pita-garis`; tiga sejajar bila lebar pita ≥520px (container query, bukan lebar layar, sehingga di kolom kanan desktop tetap 1 + 2). Lalu jalur progres, "Sampai 31 Desember 2026" bila Kampanye punya tanggal selesai, "Target tercapai, alhamdulillah." tebal bila tercapai, tombol, catatan tamu, dan "Angka diperbarui setiap ada sedekah tercatat." kecil di bawah garis. ≥1080px pita menempel (sticky) di kolom kanan. Tanpa Kampanye: pita "Infaq untuk masjid" + "Tujuan sedekah Anda pilih di langkah berikutnya." + tombol, satu kolom 720px. "Jamaah" = jamaah unik dari sedekah lunas dan transfer diterima ke Dana Kampanye dalam rentang tanggalnya (`Kampanye::jumlahJamaah`, juga dipakai pita Beranda). Kampanye lain berupa baris bergaris tanpa tombol: judul, jalur 6px (isian `#b08850` terang, gading di mode gelap karena di luar pita emas bukan cahaya), angka, gambar 84px di kanan bila ada.
- **Laporan Keuangan (`/finance`, E19):** laporan untuk jamaah awam, angka berdiri di batu tanpa wadah. Kepala + satu kalimat Tutup Buku; pemilih bulan dengan panah bulat 48px bergaris (tempat panah tetap terisi di bulan tertua/terbaru); "Uang masjid di akhir bulan" + angka besar (2.1rem, 2.5rem ≥720px), kalimat "Bulan ini **bertambah/berkurang Rp…**" atau "**tetap**" (kata dan tebal, tanpa hijau/merah), dua baris Masuk dan Keluar. "Dipakai untuk" = semua pengeluaran bulan itu, terbesar dulu, nama Dana kecil di bawah. "Uang per dana" = satu baris per Dana; rincian di `<details>` berlabel kata "Lihat rincian"/"Tutup rincian" (emas-teks bergaris bawah + chevron), Dana pertama yang punya gerak terbuka sejak awal agar terlihat bahwa baris bisa dibuka; Dana tanpa gerak satu baris tanpa `<details>`. "Laporan bulan lain" = kotak bergaris 48px radius 10px: baris "Tahun" (4 per baris, hanya bila lebih dari satu tahun) lalu nama bulan tahun terpilih (3 kolom; 2 di <360px; 6 di 720–1079px), terpilih berbidang `aksi`. ≥1080px dua kolom seperti Donasi, kanan "Laporan bulan lain" menempel.
- **Donatur (`/donors`, E20):** ucapan terima kasih, bukan lomba: tanpa medali, lingkaran nomor, warna emas/perak/perunggu, atau kata "peringkat"/"juara"/"top"; nomor urut polos. Atas ke bawah di HP: judul, **Per bulan · Sepanjang masa** (dua tautan; terpilih tebal 800 + garis bawah 4px `teks`, sengaja beda bentuk dari tab pil supaya dua kontrol tidak tertukar; pengecualian dari aturan bidang penuh, keputusan pemilik), pemilih bulan (pola Keuangan, satu sumber CSS), total besar + "dari N jamaah" tanpa wadah, tab pil pola Kegiatan (tetap tampil dan tidak menempel di desktop), daftar bergaris, pagination berkata ("Halaman 2 dari 7" + "Sebelumnya"/"Berikutnya" 48px, tanpa deret nomor), catatan kecil. Baris Hamba Allah di akhir daftar tanpa nomor. ≥1080px dua kolom seperti Donasi/Keuangan, kanan (periode, bulan, ringkasan, catatan) menempel.
- **Kabar (`/news`, E21):** pola Beranda "Kabar terbaru" dipakai ulang lewat `x-kabar-sorotan` dan `x-kabar-baris` (satu sumber untuk Beranda, daftar, dan "Kabar lainnya"). Halaman 1: sorotan bila kabar pertama (sematan dulu, lalu terbaru) berfoto; baris lain kolom tanggal 56px (angka + bulan) dan judul tanpa cuplikan; foto baris di bawah judul dengan rasio asli (maks lebar 400px, tinggi 280px, `object-fit: cover`), panorama tidak dipaksa ke kotak kecil. Label tahun ("2025" + garis) saat tahun berganti, kolom tanggal di bawahnya tanpa tahun. 10 per halaman, pagination berkata pola Donatur (`x-paginasi`, juga Kegiatan "Sudah lewat" dan Dasbor Relawan). ≥1080px selebar `--maks`: sorotan foto 16:9 kiri (maks 520px), daftar dua kolom (`column-count`), label tahun melintang. Detail: kembali, judul, tanggal berhari ("Ahad" untuk Minggu), Bagikan pil (Web Share, cadangan salin tautan + "Tautan disalin."), foto membuka `<dialog>` layar penuh berlatar `grafit` dengan tombol Tutup 52px, isi 1.1rem/1.7, album, "Kabar lainnya" (3) + "Semua kabar"; ≥1080px dua kolom, aside menempel.
- **Profil (`/about`, E22):** kepala "Profil" + "Struktur ›". Visi = kalimat besar huruf judul (1.5 → 2.2rem) dengan `<figcaption>` "Visi Masjid Bukit Palma" di **bawah**; angka fakta (Berdiri, Luas tanah, Luas bangunan) besar rata atas dengan label di bawah, sisa satu angka jadi baris biasa, lalu baris Status tanah; Misi berupa daftar = baris bergaris bernomor 01… (`emas-teks`, `decimal-leading-zero`), paragraf tetap tulisan; Sejarah memakai tulisan `.kabar-artikel` (maks 70ch); "Lokasi dan kontak" = baris berikon 56px: alamat (tautan Google Maps bila ada) dan "Hubungi pengurus" ke `/contact` (WA/email hanya di Kontak). HP: Visi → angka → Misi → Sejarah → lokasi (`display: contents` + `order`); ≥1080px dua kolom `1.6fr / 1fr`, kanan angka + lokasi menempel; tanpa Visi/Misi/Sejarah kolom kanan pindah ke kiri (maks 560px).
- **Struktur (`/organization`, E22):** kepala "Struktur Organisasi" + "Periode …" + "Profil ›". Unit tingkat 1 = "01 · Nama · N orang" (nomor `emas-teks`, N termasuk turunan); baris anggota jabatan kecil kiri (2fr) dan nama tebal huruf judul kanan (3fr), bergaris tipis; sub-Unit = h3 tanpa indentasi, tingkat ≥3 diawali jalur induk redup ("Biro Kajian › "); antar-Unit dipisah jarak, tanpa garis. ≥1080px dua kolom `column-count`, Unit tidak terbelah.
- **Galeri (`/gallery`, E23):** pintu ke album Google Photos/Drive (situs tidak mengambil isi album). Kisi sampul 2 / 3 (≥720px) / 4 (≥1080px) kolom selebar `--maks`; sampul 4:5 sudut 16px `object-fit: cover`; tanpa gambar = kotak 4:5 bergaris `garis` tanpa latar dengan ikon foto; di bawah sampul judul huruf judul (HP 3 baris, ≥720px 2 baris) lalu "November 2026" redup + ikon panah keluar; seluruh album satu tautan tab baru; 24 per halaman `x-paginasi`; kepala "Galeri" + "Kegiatan ›".
- **Kontak (`/contact`, E24):** pengecualian Aturan Satu Wadah yang disetujui pemilik: satu kartu **WhatsApp Masjid** berwarna `pita` (garis tepi pita, sudut 16px di semua lebar, padding 20/24px) berisi judul berikon, nomor besar `angka`, keterangan, dan tombol `aksi` "Chat di WhatsApp". Email dan Alamat baris bergaris (ikon 24px | label redup, isi tebal huruf judul), "Petunjuk arah" tautan `emas-teks`. Form di batu; isian `.kontak-isian` latar `light-dark(#fbfaf7, #1d1f28)`, garis 1.5px `light-dark(#857f75, #6b6e7c)` (≥3:1), sudut 12px; panel "Pesan terkirim" dan kotak "Dikirim atas nama" bergaris dengan latar isian. PC ≥1080px dua kolom: kiri saluran menempel, kanan form.
- **Dasbor (`/dashboard`, Filament, E25):** tema bersama seluruh panel di `resources/css/filament/panel/theme.css` (token `--dsb-*` dengan `light-dark()`, mode lewat kelas `.dark`). Latar batu tetap `light-dark(#ece8e1, #14151c)` tanpa langit, garis atap, atau menara; tabel, form, dan widget di kartu `light-dark(#f6f4f0, #1c1e26)`, garis tipis, sudut 12px, tanpa bayangan (pengecualian Satu Wadah khusus Dasbor). Akar 16px, teks terkecil 14px kecuali label bilah bawah dan label kelompok menu. Tombol utama pil grafit/emas, sekunder pil bergaris, status titik + teks redam. PC: menu samping 264px berkelompok "Milik saya" lalu kelompok kerja, aktif = batu tua + garis `emas-teks` 3px, kotak Cari di atas menu, kaki menu berisi nama, peran, pengalih Perangkat · Terang · Gelap (kunci `color-scheme` bersama situs), Kunjungi Situs, Keluar; tanpa topbar. HP: kop logo · Cari · inisial, bilah bawah Ringkasan · Sedekah · Riwayat · Akun (+ Kelola), lembar Kelola `<dialog>`. **Menambah fitur:** pakai komponen Filament biasa (otomatis bertema); menu baru cukup didaftarkan di Filament (bilah dan Kelola dibangun dari `filament()->getNavigation()`); halaman kustom memakai kelas `dsb-*`/token yang ada, dan halaman jamaah lama ditandai `dsb-kustom` agar skala `neutral-*` dan putihnya berbalik di mode gelap. Grup "Milik saya" = `PengurusPanelProvider::GRUP_MILIK_SAYA`.
- **Kabar sorotan:** kabar teratas yang punya gambar tampil dengan foto 16:9 sudut 16px di HP; ≥720px foto 4:3 di kiri (`min(260px, 45%)`) dan tanggal + judul di kanan. Kabar lain tetap baris bertanggal. Foto bukan wadah berlatar, jadi Aturan Satu Wadah tetap berlaku.
- **Kegiatan terdekat:** judul "Judul: Tema" bila ada tema; baris meta waktu, pemateri tebal warna teks, lalu tempat (disembunyikan bila kosong atau sama dengan nama masjid).

### Inputs / Fields
- Belum ditata ulang ke Atap Sujud. Isian bersama `.kolom-isian` masih bentuk lama (sudut lg, garis `neutral-500`, latar `white`); dicatat, bukan acuan.

### Navigation
- **Kop:** logo dalam lingkaran alas terang 44px dan nama 700 1rem; di Beranda berdiri di langit dan mewarisi warna teks langit, di halaman lain di batu.
- **Menu atas (≥1080px):** tautan pil 700 0.85rem, padding 10px 12px; hover isian warna teks 12%, halaman aktif 18%; tombol "Lainnya" membuka lembar.
- **Bilah bawah (<1080px):** lima tujuan sama lebar (Beranda, Jadwal, Kegiatan, Donasi, Lainnya), ikon garis 22px dan label 0.7rem; tak aktif redup, aktif tinta dengan garis emas 3px di tepi atas.
- **Pintasan Beranda (<1080px):** empat tautan, masing-masing lingkaran 52px bergaris 2px `emas-teks` (sewarna ikon, supaya terbaca sebagai tombol; garis `garis` 1px terlalu samar, keputusan pemilik 2026-12-03) dengan ikon garis 22px `emas-teks` dan label 700 0.78rem di bawahnya; hover isian warna teks 6%. Satu-satunya ikon berlingkaran di halaman: maksimal empat, monokrom, tanpa warna per ikon. Ikon Kontak gelembung pesan, bukan penanda lokasi.
- **Lembar Lainnya:** hanya Kabar, Donatur, Struktur, lalu ganti tema dan Keluar. Tujuan lain ada di bilah, pintasan, atau penutup.
- **Penutup:** alamat lalu tautan Keuangan, Galeri, Profil, Struktur, Kontak, Privasi.
- **Lembar Lainnya (bentuk):** popover asli; di HP lembar dari bawah tepat di atas bilah, di desktop kotak 20rem di bawah kanan kop. Butir 44px; aktif berlatar batu tua dengan garis bawah emas tulisan 2px. Bagian bawah memuat ganti tema dan Keluar.
- **Penutup:** garis atas, nama dan alamat, tautan Kontak · Struktur · Profil · Privasi bergaris bawah `garis` yang menjadi emas tulisan saat hover.
- **Fokus:** `outline: 3px solid` dengan offset 3px; emas tulisan di batu dan di pita terang, warna teks langit di langit, emas di pita gelap.

### Lima Waktu di Garis Atap
Daftar berurutan lima waktu (Zuhur menjadi Jumat di hari Jumat). Tiap waktu duduk di titik garis dengan label miring mengikuti garis singgung. Berikutnya: lampu `emas-terang` lebih besar berpendar, label emas tulisan lebih besar, `aria-current="time"`. Tanpa kotak atau pita sorotan di garis atap (keputusan pemilik 2026-12-03; pita hanya di halaman Jadwal Sholat). Sudah lewat: lampu emas 80%, teks redup lewat warna (bukan opasitas) dan huruf 400. Sesudah Isya semuanya lewat dan judul berbunyi "Menuju Subuh besok". Tanpa JS, daftar tampil sebagai lima kolom rata di atas batu dengan garis atap lurus.

### Jam Langit
Jam berdetak tanpa muat ulang (waktu WIB, terlepas dari zona perangkat), "Menuju …" dan sisa waktu diperbarui tiap menit, langit dan lampu berpindah saat waktu lewat, dan halaman memuat ulang lewat `Livewire.navigate` saat tanggal berganti.

### Jadwal Sholat (halaman `/prayer-times`)
Halaman untuk melihat ke depan, tanpa jam besar dan tanpa garis atap.

- **Strip 7 hari:** tombol `aria-pressed`, hari ini bertitik emas.
- **Daftar tujuh waktu:** bergaris tanpa kotak. Imsak dan Terbit lebih kecil, Zuhur hari Jumat menjadi "Jumat".
  - Saat hari ini dipilih, waktu wajib berikutnya duduk di pita sorotan (`--sorot` di `:root`: terang = lantai 35% + `#fbfaf7` seperti pita Sedekah, gelap = emas 24% + batu, sudut 14px) dengan label hitam "Berikutnya", lampu `emas-teks`, teks warna penuh, dan sisa waktu ("2 jam 17 menit lagi").
    Waktu yang lewat diredupkan lewat warna.
  - Sesudah Isya pilihan pindah ke besok dengan Subuh sebagai waktu berikutnya.
- **Tabel bulan:**
  - di HP tanggal + 5 waktu wajib; mengetuk baris membuka baris "Imsak · Terbit";
  - ≥720px 8 kolom;
  - hari ini memakai pita sorotan yang sama satu baris penuh (sudut 10px) dan angka 800, tanpa garis kiri;
  - tanggal yang sudah lewat memakai huruf 400 + redup (beda jelas tanpa turun di bawah 4,5:1), tanggal Jumat sedikit tebal;
  - angka tabular, kolom tetap (tanggal 3,4rem, kolom waktu sama lebar), ukuran angka `clamp(0.72rem, 3.9vw, 0.95rem)` supaya muat 320px.
- **Bulan lain:** lewat `?bulan=YYYY-MM`, dibatasi ±12 bulan; tombol di ujung batas `aria-disabled`.
- **≥1080px:** dua kolom. Kiri strip + daftar yang menempel, kanan bulan + tabel + cara hitung + Cetak.
- **Cetak:** satu halaman A4 hitam putih berisi logo, nama masjid, bulan, tabel 8 kolom, dan cara hitung, tanpa kop, bilah,
  dan penutup.

### Gerak
Semua gerak memakai `cubic-bezier(0.16, 1, 0.3, 1)` dan hanya berjalan bila `prefers-reduced-motion: no-preference`: garis atap tergambar kiri ke kanan 1.4s, menara naik 0.9s mulai 1.1s, lampu muncul berurutan 0.7s dengan jeda 0.16s, lampu berikutnya menyala 1.2s; saat waktu berganti lampu baru menyala 1.4s. Lembar Lainnya masuk 0.18s ease-out. Pergantian warna langit adalah transisi warna 1.6s, bukan gerak.

## Do's and Don'ts

### Do:
- **Do** pakai token `batu`, `teks`, `redup`, `garis`, atau skala `neutral-*` yang sudah dipetakan untuk setiap bidang dan teks yang ikut tema.
- **Do** tulis emas di atas batu hanya sebagai `emas-teks`; `emas` dan `emas-terang` hanya untuk cahaya, lampu, tombol Sedekah, dan isian di pita gelap.
- **Do** pilih teks di langit lewat `pilihTeks` di `langit.js`, dan uji ulang kontras ≥4,5:1 bila tabel langit diubah.
- **Do** pakai kelas `angka` untuk setiap jam, tanggal, dan nominal; setiap angka kas (halaman Keuangan) disertai tanggal dan status Tutup Buku.
- **Do** jaga target sentuh minimal 44px dan cincin fokus 3px dengan warna yang sesuai bidangnya.
- **Do** bungkus setiap gerak dengan `prefers-reduced-motion: no-preference` dan pakai kurva `keluar`.
- **Do** redupkan keadaan "sudah lewat" dengan warna, bukan opasitas.
- **Do** tampilkan logo dalam warna aslinya di atas alas terang, di kedua mode.

### Don't:
- **Don't** susun halaman sebagai foto besar, sapaan, dan kartu menu berikon. Pengecualian satu-satunya: baris Pintasan Beranda (empat ikon garis monokrom, tanpa kartu).
- **Don't** ulang kurva atap sebagai gelombang hiasan di bagian atau halaman lain.
- **Don't** gambar matahari atau bulan di langit.
- **Don't** pakai kartu atau wadah berlatar kedua di bawah atap; pita Sedekah satu-satunya. Pengecualian: pita sorotan `--sorot` (E16/E17) dan lintasan tab Kegiatan di HP (E17; di mode terang tinta 8% tembus pandang supaya ikut lantai, di mode gelap `batu-2`).
- **Don't** pakai bayangan selain lembar Lainnya, pendar lampu, dan pengecualian Kegiatan di Shadow Vocabulary.
- **Don't** pakai hijau logo sebagai warna halaman.
- **Don't** pakai foto stok atau gambar kubah.
- **Don't** pakai `grafit-garis`, `aktif`, atau `aktif-teks` di permukaan baru; itu sisa arah Shaf.

---
name: Masjid Bukit Palma
description: Website jamaah dan panel pengurus Masjid Bukit Palma, Surabaya
colors:
  emas: "#d7aa58"
  grafit: "light-dark(#1f2126, #111215)"
  grafit-garis: "light-dark(#1f2126, #3a3d44)"
  grafit-hover: "#33363c"
  teks-di-grafit: "#f6f3ee"
  teks-di-grafit-redup: "#c9c5bd"
  ambang: "light-dark(#1f2126, #5a5d64)"
  aktif: "light-dark(#1f2126, #f2efe9)"
  aktif-teks: "light-dark(#f6f3ee, #1f2126)"
  gelombang-garis: "light-dark(transparent, #5a5d64)"
  white: "light-dark(#ffffff, #1a1b1f)"
  neutral-50: "light-dark(#f6f3ee, #202227)"
  neutral-100: "light-dark(#ece8e1, #282a30)"
  neutral-200: "light-dark(#e4dfd6, #33363c)"
  neutral-300: "light-dark(#cdc7bc, #4a4d54)"
  neutral-400: "light-dark(#9a968e, #7d7f85)"
  neutral-600: "light-dark(#5e6066, #b9b6b0)"
  neutral-700: "light-dark(#44464c, #d3cfc8)"
  neutral-900: "light-dark(#1f2126, #f2efe9)"
  alas-logo: "#fbfaf7"
typography:
  display:
    fontFamily: "Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(2.75rem, 23vw, 5.5rem)"
    fontWeight: 700
    lineHeight: 1
    letterSpacing: "-0.025em"
    fontFeature: "tnum"
  figure:
    fontFamily: "Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(1.25rem, 10vw, 2.25rem)"
    fontWeight: 700
    letterSpacing: "-0.025em"
    fontFeature: "tnum"
  headline:
    fontFamily: "Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 700
    lineHeight: 1.333
  title:
    fontFamily: "Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.25rem"
    fontWeight: 700
    lineHeight: 1.4
  body:
    fontFamily: "Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.5
  label:
    fontFamily: "Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 700
    lineHeight: 1.556
rounded:
  tautan: "0.5rem"
  kaki: "0.75rem"
  popover: "1rem"
  panel: "1.5rem"
  atap: "1.75rem"
  lengkung: "999px"
spacing:
  celah: "0.375rem"
  tepi: "1rem"
  tepi-lebar: "1.5rem"
  bagian: "2.5rem"
  kolom: "3rem"
components:
  button-primary:
    backgroundColor: "{colors.grafit}"
    textColor: "{colors.teks-di-grafit}"
    typography: "{typography.label}"
    rounded: "1.75rem 1.75rem 0.75rem 0.75rem"
    padding: "0 1.5rem"
    height: "3rem"
  button-primary-hover:
    backgroundColor: "{colors.grafit-hover}"
  button-menu:
    textColor: "{colors.neutral-900}"
    rounded: "{rounded.lengkung}"
    padding: "0 0.875rem"
    height: "2.75rem"
  nav-link:
    textColor: "{colors.neutral-700}"
    rounded: "{rounded.tautan}"
    padding: "0.625rem 0.75rem"
  nav-link-hover:
    backgroundColor: "{colors.neutral-100}"
    textColor: "{colors.neutral-900}"
  menu-popover:
    backgroundColor: "{colors.white}"
    textColor: "{colors.neutral-900}"
    rounded: "{rounded.popover}"
    padding: "0.5rem"
  lengkung:
    backgroundColor: "{colors.white}"
    textColor: "{colors.neutral-900}"
    rounded: "999px 999px 0 0"
    padding: "1.75rem 0 0.75rem"
  lengkung-lewat:
    textColor: "{colors.neutral-600}"
  lengkung-aktif:
    backgroundColor: "{colors.aktif}"
    textColor: "{colors.aktif-teks}"
  panel-jam:
    backgroundColor: "{colors.grafit}"
    textColor: "{colors.teks-di-grafit}"
    rounded: "0 0 1.5rem 1.5rem"
    padding: "4rem 2.25rem 2.25rem"
---

# Design System: Masjid Bukit Palma

## Overview

**Creative North Star: "Shaf di Bawah Satu Lampu"**

Halaman disusun seperti shaf: tiap lengkung satu waktu sholat, tiap baris satu urusan, semuanya berdiri di atas satu garis ambang. Warnanya diambil dari bangunan baru masjid, bukan dari logo: fasad putih hangat berkisi, dinding grafit, dan satu garis lampu emas yang hanya menyala untuk hal yang sedang berlaku. Hasilnya tenang dan jarang hiasan; perhatian jatuh ke angka (jam, sisa waktu, saldo) karena hampir tidak ada hal lain yang bersaing.

Kepadatannya rendah dan hierarkinya dibangun dengan ukuran, bukan warna atau bingkai. Satu keluarga huruf, satu warna aksen, satu bentuk khas (lengkung beratap bulat yang berdiri di atas garis), dan satu gerakan (lampu bergeser). Pembacanya semua umur, kebanyakan lansia dan keluarga di HP, jadi teks dasar 18px, target sentuh lebar, dan keadaan tidak pernah dibedakan oleh warna saja (lengkung yang lewat juga memudar, yang aktif juga terisi penuh).

Mode terang dan gelap sama-sama kelas satu. Skala `neutral-*` dan `white` dari Tailwind dipetakan ulang ke skala hangat dan dibalik di mode gelap, sehingga halaman yang hanya memakai skala itu (profil, jadwal sholat, keuangan, masuk) ikut tema tanpa diubah. Panel grafit tetap gelap di kedua mode. Laporan versi cetak (`resources/views/keuangan/cetak.blade.php`) berdiri sendiri dan selalu terang. Susunan baku website masjid (foto besar, sapaan, kartu menu berikon) ditolak.

**Key Characteristics:**
- Putih hangat dan grafit sebagai dua bidang; emas hanya untuk satu hal yang sedang berlaku.
- Bentuk lengkung (atas bulat, kaki berdiri di garis) dipakai ulang di shaf, tombol utama, dan penanda judul bagian.
- Satu keluarga huruf, Plus Jakarta Sans, dengan angka tabular untuk setiap jam dan nominal.
- Datar: kedalaman dari bidang grafit dan garis tipis, bukan bayangan.
- Tema mengikuti perangkat, bisa diganti dari menu, pilihan disimpan di perangkat.

## Colors

Dua bidang dari bangunan (putih hangat dan grafit) dan satu lampu emas; sisanya skala abu hangat yang berbalik di mode gelap.

### Primary
- **Emas Lampu** (`emas`): garis lampu di bawah lengkung waktu berikutnya, teks sisa waktu di panel grafit, warna seleksi teks (dengan teks `#1f2126`), `accent-color` dan kursor ketik, garis bawah tautan saat disorot. Nilainya sama di kedua mode.

### Secondary
- **Dinding Grafit** (`grafit`): bidang panel jam dan isian tombol utama. Di mode gelap sedikit lebih dalam dari latar halaman supaya panel tetap terbaca sebagai bidang.
- **Garis Grafit** (`grafit-garis`): tepi tipis tombol utama; di mode terang menyatu dengan grafit, di mode gelap memberi batas.
- **Grafit Sorot** (`grafit-hover`): isian tombol utama saat disorot.
- **Teks di Grafit** (`teks-di-grafit`) dan **Teks Redup di Grafit** (`teks-di-grafit-redup`): teks di atas grafit. Ditulis tetap (tidak berbalik) karena grafit tidak berbalik.

### Neutral
- **Putih Permukaan** (`white`): kop, kaki, popover menu, isian lengkung. Di mode gelap justru sedikit lebih gelap dari latar.
- **Putih Hangat** (`neutral-50`): latar halaman.
- **Kisi** (`neutral-100`, `neutral-200`): sorot tautan menu, garis pemisah, garis atas-bawah ringkasan kas.
- **Batu** (`neutral-300`, `neutral-400`): tepi lengkung yang lewat dan yang belum, garis bawah tautan diam, scrollbar.
- **Redup** (`neutral-600`): teks keterangan (tanggal, "sudah Tutup Buku", alamat).
- **Tinta** (`neutral-700`, `neutral-900`): teks tautan menu dan teks utama; `neutral-900` juga warna garis fokus umum dan penanda halaman aktif di menu.
- **Shaf** (`ambang`, `aktif`, `aktif-teks`, `gelombang-garis`): garis ambang di bawah shaf, isian dan teks lengkung yang sedang berlaku (grafit di terang, putih hangat paling terang di gelap), dan garis tipis di tepi atap gelombang yang hanya muncul di mode gelap.
- **Alas Logo** (`alas-logo`): lingkaran terang di belakang logo, di kedua mode.

Skala `neutral-*` lengkap (50 sampai 950) didefinisikan ulang di `resources/css/app.css`; yang dicantumkan di atas adalah langkah yang dipakai berulang.

### Named Rules
**Aturan Satu Lampu.** Emas menandai satu hal saja per layar: yang sedang berlaku (sekarang, waktu sholat berikutnya: lampu di ambang dan sisa waktunya). Emas bukan warna tombol, bukan hiasan, bukan latar kartu.

**Aturan Emas Tidak Menjadi Teks di Atas Terang.** Emas tampil sebagai garis, sebagai isian dengan teks grafit, atau sebagai teks di atas grafit. Teks emas di atas putih hangat hanya mencapai sekitar 1,9:1.

**Aturan Hijau Milik Logo.** Hijau logo (#009840, #006838) hanya muncul di logo, dalam warna aslinya, di atas alas terang. Hijau bukan warna halaman.

**Aturan Skala yang Berbalik.** Bidang dan teks yang ikut tema memakai `neutral-*` atau `white`, bukan hex tetap. Hex tetap hanya untuk yang tidak berbalik: teks di atas grafit dan alas logo.

## Typography

**Display Font:** Plus Jakarta Sans (dengan ui-sans-serif, system-ui, sans-serif)
**Body Font:** Plus Jakarta Sans (sama)

**Character:** Satu sans geometris yang hangat, di-host sendiri (latin dan latin-ext, bobot 200–800), dengan `font-size-adjust: from-font`. Akar halaman 112,5% (18px), jadi `1rem` di seluruh sistem berarti 18px.

### Hierarchy
- **Display** (700, `clamp(2.75rem, 23vw, 5.5rem)`, 1, rapat -0,025em, angka tabular): jam sholat berikutnya di panel grafit. Hanya satu per halaman.
- **Figure** (700, `clamp(1.25rem, 10vw, 2.25rem)`, rapat, angka tabular, boleh patah di mana saja): nominal kas. Selalu didampingi keterangan bulan dan status Tutup Buku.
- **Headline** (700, 1.5rem, 1.333): nama waktu sholat di panel.
- **Title** (700, 1.25rem, 1.4): judul bagian, didahului penanda lengkung.
- **Body** (400, 1rem = 18px, 1.5): teks dan keterangan.
- **Label** (700, 1.125rem, 1.556): teks tombol utama. Sisa waktu memakai ukuran yang sama dengan bobot 600.
- Jam di lengkung shaf: 700, `clamp(0.95rem, 5vw, 1.3rem)`, angka tabular; nama waktunya `clamp(0.75rem, 3.6vw, 0.95rem)`.

### Named Rules
**Aturan Hierarki Lewat Ukuran.** Tingkatan dibedakan oleh ukuran dan bobot dari satu keluarga huruf. Tidak ada huruf kedua, tidak ada teks huruf besar semua sebagai label.

**Aturan Angka Tabular.** Setiap jam dan nominal memakai angka tabular supaya tidak bergoyang saat berganti.

## Layout

Satu kolom selebar layar di HP, wadah `max-w-5xl` (64rem) di tengah, tepi 1rem (1.5rem mulai 640px). Bagian dipisah 2.5rem. Mulai 1024px beranda menjadi dua kolom (sekitar 1.05 : 1, jarak 3rem): panel jam di kiri merentang dua baris, shaf dan kas di kanan. Di HP panel jam menempel ke kop dan selebar layar; mulai 640px ia masuk ke wadah dan sudut bawahnya membulat.

Shaf punya tiga keadaan lebar: di bawah 340px lima waktu bertumpuk sebagai baris (nama kiri, jam kanan); mulai 340px menjadi lima lengkung sejajar dengan celah 0.375rem di atas garis ambang. Menu adalah satu pohon navigasi: popover di layar sempit, baris biasa di kop mulai 1024px. Tata letak diuji sampai lebar 320px dan perbesaran 200%: angka besar menyusut dengan `clamp()`, nominal boleh patah, tidak ada gulir mendatar.

## Elevation & Depth

Sistem ini datar. Kedalaman datang dari bidang grafit yang berdiri di atas putih hangat, dari garis tipis (pemisah `neutral-200`, garis ambang 4px), dan dari kisi mendatar halus di panel (garis putih 5% tiap 18px). Di mode gelap urutan bidangnya: grafit paling dalam, lalu permukaan `white`, lalu latar `neutral-50`.

### Shadow Vocabulary
- **Popover** (`box-shadow: 0 12px 32px -8px rgb(0 0 0 / 0.25)`): hanya untuk menu yang melayang di layar sempit; hilang saat menu menjadi baris.

### Named Rules
**Aturan Datar Kecuali yang Melayang.** Bayangan hanya untuk lapisan yang benar-benar melayang di atas halaman (popover). Kartu, tombol, dan panel tidak berbayang.

## Shapes

Bentuk khasnya adalah lengkung: atas bulat penuh (999px), kaki tegak berdiri di garis. Lengkung shaf tidak punya tepi bawah karena garis ambang yang menjadi kakinya. Tombol utama mengulang bentuk itu dalam skala kecil: sudut atas 1.75rem, sudut bawah 0.75rem. Panel jam bertepi atas gelombang (SVG yang diisi warna permukaan di atasnya, mengikuti atap bangunan) dan bersudut bawah 1.5rem mulai 640px. Tautan menu bersudut 0.5rem, popover 1rem, tombol Menu dan alas logo bulat penuh. Tepi lengkung 1.5px; garis lain 1px, kecuali tepi tombol Menu 2px.

### Named Rules
**Aturan Lengkung.** Yang bulat adalah atap, bukan seluruh kotak. Bentuk baru yang ingin terasa satu keluarga mengambil atas bulat dengan kaki yang lebih tegas, bukan pil atau kotak membulat rata.

## Components

### Buttons
Tegas dan berat, satu aksi utama per bagian.
- **Shape:** atap lengkung (sudut atas 1.75rem, bawah 0.75rem).
- **Primary:** isian grafit, teks putih hangat, Label (700, 1.125rem), tinggi minimal 3rem, padding samping 1.5rem, tepi 1px `grafit-garis`. Selebar kolom di HP, selebar isi mulai 640px.
- **Hover / Focus:** isian `grafit-hover`; garis fokus 3px `neutral-900` berjarak 2px (emas di atas latar terang hanya sekitar 1,9:1).
- **Tombol Menu:** bulat penuh, tepi 2px `neutral-900`, tanpa isian, tinggi 2.75rem, ikon tiga garis SVG plus kata "Menu".

### Navigation
- **Kop:** permukaan `white`, logo dalam lingkaran `alas-logo` 44px, nama masjid 700 dan lokasi `neutral-600` (lokasi tampil mulai 400px).
- **Tautan:** teks `neutral-700`, padding 0.625rem 0.75rem, sudut 0.5rem; disorot berlatar `neutral-100`. Halaman aktif: bobot 700, `neutral-900`, garis bawah grafit 2px berjarak 8px (bukan emas).
- **Mobile:** popover 20rem (maks. 85dvw) di bawah tombol Menu lewat anchor positioning, muncul memudar dan turun 0.5rem dalam 0.18s. Tombol tema dipisah oleh garis di bagian bawah menu.
- **Tombol tema:** dua keadaan, menampilkan aksi kebalikan dari skema yang tampil ("Mode gelap" / "Mode terang" dengan ikon bulan / matahari SVG). Pilihan disimpan di `localStorage` kunci `color-scheme` hanya bila berbeda dari perangkat, diterapkan lewat `<meta name="color-scheme">` sebelum halaman tergambar dan sesudah tiap `wire:navigate`.
- **Kaki:** permukaan `white`, garis atas `neutral-200`, nama 700 dan alamat `neutral-600`.

### Cards / Containers
Tidak ada kartu. Ringkasan dibatasi garis atas dan bawah `neutral-200` dengan padding vertikal 1.25rem, tanpa latar dan tanpa sudut.

### Panel Jam (signature)
Bidang grafit dengan kisi mendatar halus dan atap gelombang. Isinya: nama waktu (Headline), jam (Display), sisa waktu (Label 600, emas), lalu hari dan tanggal dengan "WIB" dalam teks redup di grafit. Padding atas 4rem memberi ruang bagi gelombang.

### Shaf dan Lampu (signature)
Lima lengkung (daftar berurutan) di atas garis ambang 4px.
- **Belum:** permukaan `white`, tepi 1.5px `neutral-400`.
- **Lewat:** tanpa isian, tepi `neutral-300`, teks `neutral-600`.
- **Aktif** (`aria-current="time"`): isian `aktif`, teks `aktif-teks`.
- **Lampu:** batang emas selebar satu lengkung di garis ambang, tepat di bawah lengkung aktif; disembunyikan bila semua waktu hari ini lewat. Saat halaman dibuka ia menyala dari tengah (`scale` 0→1, 0.6s), lalu bergeser ke lengkung berikutnya (`translate`, 0.8s, `cubic-bezier(0.16, 1, 0.3, 1)`) saat waktu sholat lewat; dihitung ulang tiap 20 detik tanpa reload. Kedua gerakan dibungkus `prefers-reduced-motion: no-preference`.

### Penanda Lengkung
Lengkung kecil SVG (garis 2px, 0.8em) di depan setiap judul bagian. Satu-satunya hiasan judul; menggantikan ikon dan label kecil di atas judul.

### Ringkasan Kas
Nominal (Figure), lalu keterangan `neutral-600` "Saldo semua Dana per [tanggal akhir bulan] · sudah Tutup Buku", lalu tautan bergaris bawah `neutral-300` 2px yang menjadi emas saat disorot, dengan panah SVG. Bila belum ada Tutup Buku, tampil kalimat keterangan di tempat nominal, bukan angka nol.

### Belum dibangun
- **Panel pengurus (Filament):** masih tampilan bawaan. Rencana: logo, warna utama emas (dengan emas lebih tua bila kontras teks putih di atas emas tidak cukup), abu hangat, terang/gelap, tata letak bawaan Filament.
- **Daftar kajian dan tombol Infaq:** menyusul di tahap 3.

## Do's and Don'ts

### Do:
- **Do** pakai `neutral-*` dan `white` untuk semua bidang dan teks yang ikut tema, supaya halaman baru ikut mode gelap tanpa kerja tambahan.
- **Do** pakai emas hanya untuk satu hal yang sedang berlaku di layar, sebagai garis, isian dengan teks grafit, atau teks di atas grafit.
- **Do** buka setiap judul bagian dengan penanda lengkung yang sama.
- **Do** tulis setiap jam dan nominal dengan angka tabular, dan setiap angka keuangan dengan bulan dan status Tutup Buku-nya.
- **Do** bungkus setiap gerakan dengan `prefers-reduced-motion: no-preference`; gerakan memakai `translate`/`scale` ease-out eksponensial 0.6–0.8s, menu 0.18s.
- **Do** tampilkan logo dalam warna aslinya di atas alas terang, di kedua mode.

### Don't:
- **Don't** susun beranda sebagai foto besar, sapaan, dan kartu menu berikon.
- **Don't** pakai teks emas di atas latar terang, atau emas sebagai warna tombol dan hiasan.
- **Don't** pakai hijau logo sebagai warna halaman.
- **Don't** pakai bayangan pada kartu, tombol, atau panel; bayangan hanya untuk popover.
- **Don't** pakai hex tetap untuk bidang atau teks yang seharusnya berbalik di mode gelap.
- **Don't** pakai foto stok atau gambar kubah; bangunan masjid ini tidak berkubah dan belum ada foto asli.

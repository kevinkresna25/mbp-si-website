# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Jamaah, semua usia** (dikonfirmasi pemilik 2026-11-24): warga Perumahan Bukit Palma dan sekitarnya, dari
  remaja dan keluarga muda sampai orang tua. Kebanyakan membuka lewat HP. Pekerjaan utama: cek jadwal sholat,
  lihat kegiatan dan kajian, lihat laporan keuangan, berdonasi.
- **Pengurus (takmir)**: Bendahara, Sekretariat, Publikasi, dan Peran lain bekerja di panel `/panel` untuk
  mencatat keuangan, mengisi konten, dan mengelola data jamaah.

## Product Purpose

Website publik dan panel pengurus Masjid Bukit Palma Surabaya yang menggantikan masjidku.net. Berhasil bila
jamaah memakai website ini sebagai sumber resmi informasi masjid, dan pengurus mengelola masjid sepenuhnya
dari panel.

## Positioning

Masjid perumahan yang guyub (jamaahnya saling kenal), terbuka soal keuangan (laporan bulanan per Dana tampil
untuk publik sesudah Tutup Buku), dengan kegiatan dan kajian yang aktif. Bangunannya sendiri punya ciri yang
ingin ditampilkan: bangunan baru (sedang dibangun, November 2026) bergaya modern tanpa kubah, dengan fasad
putih bergelombang berkisi horizontal, dinding grafit berkaligrafi emas, garis lampu emas, dan menara ramping.

## Operating Context

- Alamat: Jl. Bukit Palma, Citraland Utara, Pakal, Surabaya 60197. Berdiri 2008.
- Jadwal sholat dihitung di server dari koordinat masjid (parameter Kemenag).
- Donasi lewat transfer rekening dan QRIS ke Kanal Donasi; jamaah mengunggah Konfirmasi Donasi, Bendahara
  memverifikasi.
- Pamflet masjid biasanya menampilkan rekening BSI.
- Ada kampanye donasi pembangunan (lantai 3, atap, dan menara) dengan target dan rekening BSI khusus
  pembangunan; dibahas di grilling tahap 3 Donasi.

## Capabilities and Constraints

- Laravel 13 + Livewire 4 (halaman publik, `wire:navigate`) + Filament 5 (panel) + Tailwind 4. Hosting
  Hostinger Premium: PHP saja, tanpa Node di server.
- Pemilik ingin rasa aplikasi yang mulus: tanpa reload penuh, tanpa lag.
- Bahasa antarmuka: Indonesia. Istilah domain mengikuti `CONTEXT.md`.
- Mode terang dan gelap (keputusan pemilik 2026-11-24): mengikuti pengaturan perangkat, ada tombol ganti,
  versi cetak laporan selalu terang.

## Brand Commitments

- Logo resmi diterima 2026-11-24 (`IMG/Logo/MBP.png`, `MBP_Transparant.png`): hijau #009840, hijau tua
  #006838. Logo selalu tampil dengan warna aslinya (versi putih hanya di latar gelap).
- Warna halaman diambil dari bangunan baru (grafit, putih hangat, lampu emas), bukan dari hijau logo;
  disetujui pemilik 2026-11-24.
- Permintaan pemilik: modern dan terkini, tapi tidak ribet untuk orang tua.

## Evidence on Hand

- Data keuangan contoh (`KeuanganContohSeeder`), bukan data asli.
- Logo resmi (di luar repo, folder `IMG/Logo`). Render bangunan baru dan poster progres pembangunan
  (`IMG/Referensi`).
- Belum ada foto asli masjid, foto kegiatan, atau teks profil resmi. Foto stok dan klaim yang dikarang tidak
  dipakai.

## Product Principles

1. Satu sumber resmi: informasi masjid yang tampil di website adalah yang berlaku.
2. Terbuka tanpa membuka privasi: angka keuangan tampil, nama donatur dan rincian tidak.
3. Bisa dipakai semua umur tanpa diajari.
4. Pengurus bekerja cepat; panel mengutamakan rapi dan konsisten.

## Accessibility & Inclusion

Pembaca semua usia termasuk lansia, kebanyakan di HP: teks tetap terbaca saat diperbesar 200%, kontras WCAG
2.2 AA, target sentuh lebar, tanpa informasi yang hanya dibedakan warna.

# CLAUDE.md — mbp-si-website

## Proyek

Website Masjid Bukit Palma: halaman publik untuk jamaah (profil, kegiatan, pengumuman, artikel, kajian,
keuangan, kontak) dan panel pengurus. Versi lama (dibuat tanpa memahami lingkungannya) disimpan di tag
`legacy-v1` dan ditulis ulang dari nol mulai 2026-11-23. Belum ada data asli; pengelolaan masjid saat ini
masih di masjidku.net, dan website ini disiapkan untuk menggantikannya.

## Stack

- **Laravel 13 + PHP 8.4 + MariaDB 11.8** (baru, di root repo). Hostinger (dicek 2026-11-23): MariaDB 11.8.9,
  Composer 2.9.8, PHP 8.3 → disetel ke 8.4 lewat hPanel saat build pertama. Container tes di vmtest memakai
  PHP 8.4 dan `mariadb:11.8`. Deploy produksi: `composer install` lewat SSH (tanpa upload `vendor/`).
- Frontend: Livewire 4 + `wire:navigate` untuk halaman publik, Filament 5 untuk panel pengurus (ADR 0001).
- Pemilik ingin UI terasa mulus seperti aplikasi (tanpa reload penuh, tanpa lag).
- Hanya teknologi yang jalan di Hostinger Premium: PHP, MariaDB, file statis. **Tanpa Node.js di server**
  (aset dibangun saat build, bukan di Hostinger).

## Lingkungan

| Tempat | Fungsi |
|---|---|
| Windows (repo ini) | Menyunting berkas saja. Hasil tes di Windows tidak dipakai sebagai bukti. |
| vmtest (`ssh -p 22222 vmtest`) | Tes (skill `vm-test`, folder `~/test/mbp`) dan deploy uji Docker (skill `vm-deploy`, `https://masjid.thelol.me`). VM dipakai bersama layanan lain yang tidak boleh disentuh. |
| Hostinger Premium (`masjidbukitpalma.or.id`) | Produksi. Ada akses SSH dan MariaDB; alamat dan username di memori Claude, **tidak di repo**; password hanya dipegang pemilik. Deploy ke `public_html`, tanpa Docker. Hanya oleh pemilik, atau oleh Claude atas perintah langsung. |

## Aturan

- **Git:** tanpa `git push` (wewenang pemilik). Pesan commit tanpa atribusi AI (`Co-Authored-By`,
  `Generated with`, dan sejenisnya), format conventional commits.
- **Tes dulu:** perilaku baru dibuktikan dengan tes yang gagal lalu lulus, di VM.
- **Rahasia** (`.env`, kunci OAuth, kredensial FTP/hosting) tidak pernah di-commit, dicetak, atau ditulis ke log.
- **Satu cara per hal:** satu versi Tailwind, satu pola komponen, tanpa dependensi untuk hal yang bisa
  dikerjakan beberapa baris.
- **Cakupan:** perubahan hanya yang diminta rencana; temuan lain dicatat.
- Dokumen, rencana, dan skill ditulis dalam bahasa Indonesia.

## Review keamanan

Wajib `security-review` sebelum merge bila perubahan menyentuh: login/OAuth dan peran pengurus, data
keuangan (transaksi, donasi, laporan), upload berkas, form publik (kontak, permohonan), atau HTML dari
pengguna.

## Alur kerja

Grilling dengan pemilik → skill `autopilot`: rencana → AG lewat `ag-delegate` (`run-sd.ps1`, model
`gemini-4-neon-xhigh`) → pemeriksaan Claude di VM → code review + review keamanan → merge lokal → deploy
uji → catat → grilling berikutnya. AG membaca `AGENTS.md` dan `.agents/skills/ag-execute/`, bukan berkas ini.

## Peta skill

**Wajib**: bila sebuah tahap di tabel ini sedang dikerjakan, skill-nya dipanggil sebelum mulai, walau
tugasnya terasa kecil. Satu fungsi = satu skill; skill yang fungsinya tumpang tindih tercantum di "Tidak
dipakai". Peta AG ada di `AGENTS.md`. Saat menulis rencana untuk AG, sebut skill AG yang dibutuhkan task.

| Tahap | Skill / MCP |
|---|---|
| Diskusi fitur, keputusan, perubahan perilaku | `mattpocock-skills:grilling` (+ `codebase-design` bila menyentuh struktur modul) |
| Istilah domain (ZISWAF, infaq, kegiatan, dll.), ADR | `mattpocock-skills:domain-modeling` (glosarium `CONTEXT.md`, `docs/adr/`) |
| API pustaka (Laravel, Livewire/Inertia, Tailwind) | MCP `context7` |
| Riset sumber primer di luar dokumentasi pustaka | `mattpocock-skills:research` |
| Percobaan sekali pakai untuk menguji rasa atau ide | `mattpocock-skills:prototype` |
| Arah desain dan `DESIGN.md` (pemilik tunggal arah visual) | `impeccable`; contoh aplikasi nyata dari MCP `mobbin`; palet dan pasangan font dari `ui-ux-pro-max` |
| Token desain (warna, jarak, tipografi sebagai variabel) | `design-system` |
| HTML/CSS/JS sisi klien | `modern-web-guidance` (dipanggil pertama untuk tugas frontend) |
| Struktur kode, pemanggil, dampak perubahan | MCP `codebase-memory` |
| Menulis rencana untuk AG | `superpowers:writing-plans` + `.claude/skills/ag-delegate/plan-template.md` |
| Delegasi dan pemeriksaan hasil AG | `ag-delegate`, `vm-test` |
| AG mentok dua putaran, bug | `mattpocock-skills:diagnosing-bugs` |
| Sebelum klaim selesai | `superpowers:verification-before-completion` |
| Review kode sebelum merge | `mattpocock-skills:code-review` |
| Review keamanan (area di "Review keamanan") | `security-review` (butuh `origin/HEAD`; bila belum ada, satu agen review keamanan dengan diff `main...<branch>`) |
| Review UI sebelum merge | `better-interface` (laporan berperingkat), `better-accessibility`, `antislop-ui` |
| Merge dan deploy uji | `autopilot`, `vm-deploy` |
| Mengubah CLAUDE.md, AGENTS.md, skill | `mattpocock-skills:writing-for-agents`, `superpowers:writing-skills` |
| Aset di luar website (poster kajian, banner media sosial, slide rapat) | `banner-design`, `brand`, `design`, `slides`, hanya bila pemilik meminta |

**Tidak dipakai di alur ini** (tumpang tindih dengan pilihan di atas): `superpowers:brainstorming` (→
grilling), `superpowers:systematic-debugging` (→ diagnosing-bugs), `/code-review` dan `ponytail-review` (→
`mattpocock-skills:code-review`), `interface-review` (→ `better-interface`), `design-taste-frontend` (→
`impeccable` memegang arah visual), `ui-styling` (shadcn/React, tidak cocok dengan Blade/Livewire).

MCP `burp` hanya untuk uji keamanan atas permintaan pemilik, dan hanya terhadap `masjid.thelol.me`. Laravel
Boost (MCP resmi Laravel) belum dicoba; putuskan saat menulis rencana tahap 2.

Desain alur kerja ini: `docs/superpowers/specs/2026-11-23-claude-ag-workflow-design.md`.

## Status

- **Posisi:** `main` = hari Minggu ditulis "Ahad" juga dalam singkatan (terjemahan Carbon ditimpa di `AppServiceProvider`, `72f0209` + kolom tabel Jadwal `c4ebec2`) di atas warna mode terang tombol Sedekah (grafit berhuruf emas) dan lintasan tab Kegiatan (tinta tembus pandang, ikut lantai) `a163a44` (2026-12-04) di atas halaman Kegiatan (2026-12-04, spek E17, merge `8e276e6` + perbaikan baris jadwal `9435971`: agenda 30 hari ringkas bergaris waktu, Kegiatan rutin urut kemunculan berikutnya, Sudah lewat per bulan, tab Agenda · Rutin · Sudah lewat <1080px (`resources/js/tab-kegiatan.js`), detail tanggal bertumpuk + Bagikan (`resources/js/bagikan.js`) + Buka di peta; fungsi bersama di `JadwalKegiatan`, kelas `.pil` dan `.baris-meta` bersama; rincian dan temuan tertunda di Hasil rencana `2026-12-03-kegiatan-plan.md`) di atas halaman Jadwal Sholat (merge `f600e80` + perbaikan cetak `3ad58ad` + tabel HP `938ec99` + pita sorotan untuk jamaah sepuh `d207e3f`; Beranda: garis atap tanpa kotak sorotan, waktu lewat huruf 400 `f19e13e`, lingkaran pintasan 2px `emas-teks` `10809fe`; review UI (kontras teks langit semua jam, tombol tabel Jadwal di ≥720px, jam `HH:MM`, label tanggal huruf biasa) `5b5c467`; nama file halaman tanpa ⚡ sejak `74aa322`; 2026-12-03, spek E16: strip 7 hari, daftar tujuh
  waktu dengan waktu berikutnya emas + sisa, sesudah Isya pindah ke besok, tabel bulan `?bulan` ±12, HP 5 kolom + ketuk baris
  Imsak · Terbit, desktop dua kolom, Cetak A4; ejaan Zuhur/Asar di semua tempat (E12); lantai mode terang ikut langit di semua
  halaman publik lewat `resources/js/lantai.js` + `body[data-jadwal]`, `JadwalSholat::untukJs()`, `parseJam` di `langit.js`) di
  atas isi Beranda (merge `fb3c5a9`, 2026-12-03, spek E15: pintasan Keuangan/Galeri/Profil/Kontak <1080px, pita
  Sedekah ringkas tanpa kas dengan gambar kampanye dan angka singkat, pemateri kegiatan, kabar teratas berfoto, Lainnya hanya
  Kabar/Donatur/Struktur, kas dan Tutup Buku hanya di Keuangan) di atas pita Sedekah kartu terang (`3197fcb`, E14) dan perapian Beranda (`0d7b1d2`: ujung menara ≥24 px di bawah kop, nominal kas di baris sendiri,
  tiap Kegiatan sekali di "Kegiatan terdekat"), lantai mode terang ikut langit (`af5b449`, spek E13) dan redesain 1 Beranda Atap Sujud + kerangka publik (`daecd09`): Beranda baru (langit dari
  ketinggian matahari menurut jadwal sholat, garis atap dengan lima lampu waktu, menara, jam berdetak, pita Sedekah satu tombol QRIS,
  3 Donatur terbaru), kerangka semua halaman publik (kop, menu atas desktop, bilah bawah HP, lembar Lainnya, penutup), token batu +
  huruf Schibsted Grotesk/Atkinson Hyperlegible Next di-host sendiri; JS `resources/js/langit.js` (+ `node:test`, `vm-test.sh --js`)
  dan `atap-sujud.js`; uji tampilan `?jam=HH:MM`, `?hari=0-6`, `?demo=N`. `DESIGN.md` = Atap Sujud. Halaman publik lain hanya ikut
  token; Dasbor (Filament) belum diubah. Sebelumnya: perapian data + Relawan (`96c94e7`), struktur publik vs Dasbor (`dc709a1`),
  tahap 1–5. Perapian Kecil tertunda: rencana `2026-11-30-*`, R1–R4 `2026-11-27-papan-sedekah-v2-plan.md`, navigasi publik diulang
  di 5 tempat (kop, bilah, Lainnya, penutup, pintasan Beranda), warna langit di JS (review standar redesain 1), dan "N jamaah" di pita
  Sedekah yang masih menghitung semua Sedekah QRIS, belum per Kampanye (benar selama QRIS web hanya untuk Pembangunan).
- **Deploy uji:** `c4ebec2` di `https://masjid.thelol.me` (2026-12-04; redesain 1 sampai halaman Kegiatan, tanpa migrasi) + data contoh
  `KeuanganContohSeeder`, `DonasiContohSeeder`, `KontenContohSeeder`, `SedekahQrisContohSeeder`, `RelawanContohSeeder` (+ gambar
  Kampanye/Kabar dan Sholat Jumat contoh di luar seeder, lihat `vm-deploy`); `.env` deploy
  uji berisi `QRIS_SIMULASI=true` dan `QRIS_GERBANG=statis`; Setting `qris.statis` = QRIS poster Pembangunan. Login Google jalan (OAuth
  client milik pemilik, mode *Testing*: akun lain harus didaftarkan sebagai test user; redirect URI tetap `/auth/google/callback`).
- **Rollback terbaru:** image `mbp-website:pre-hari-ahad` (= `a163a44`), `mbp-website:pre-warna-sedekah` (= `9435971`), `mbp-website:pre-kegiatan` (= `5b5c467`), `mbp-website:pre-review-ui` (= `10809fe`), `mbp-website:pre-sorot-beranda` (= `d207e3f`), `mbp-website:pre-jadwal-sholat` (= `fb3c5a9`) atau
  `mbp-website:pre-redesain-1-beranda` (= `96c94e7`, sebelum redesain); tanpa migrasi, cukup image. Cadangan
  `~/backups/mbp-*-pre-redesain-1-beranda-20261202-124837.*` (resep di skill `vm-deploy`).
- **AG:** agy 1.5.18 kadang tidak mengenali perintah shell yang sudah selesai dan menunggu sampai batas waktu 30 menit
  (2026-11-27). Bila macet, berhenti dan tanya pemilik; review task boleh dikerjakan Claude atas persetujuan pemilik.
- **▶ Berikutnya:** grilling halaman publik berikutnya dalam arah Atap Sujud, usulan Claude: **Donasi** (`/donasi`, satu-satunya halaman
  bilah bawah yang belum Atap Sujud; masih `neutral-*` dan judul berikon lengkung). Belum diajukan (sesi Kegiatan sudah diringkas otomatis);
  pemilik membuka sesi baru dengan "lanjut grilling Donasi". Mulai dengan
  `docs/superpowers/specs/<tanggal>-donasi-grilling.md` (fakta + ronde 1) meniru berkas grilling Kegiatan, lalu jawaban → baris E18 di
  spek redesain → prototipe (render 360px di beberapa jam langit, terang + gelap) → `autopilot` (Donasi = area review keamanan bila kode
  form/transaksi tersentuh). Sesudah halaman publik satu
  per satu: tema Dasbor. Render ASC sebagai gambar Kampanye di produksi menunggu izin ASC/pengurus (**Butuh pemilik**).
- **Pembayaran:** menunggu pemilik (keputusan 2026-11-30 di spek bagian "Penyedia pembayaran" dan "Donasi
  lewat Virtual Account BSI", revisi paling atas berlaku):
  - **QRIS BSI langsung:** pemilik mengurus ke BSI awal Desember 2026 (API SNAP, biaya, nego bila berbayar; juga QRIS kedua untuk
    infaq umum, bila tidak ada tujuan QRIS web dibatasi ke Pembangunan). Sesudah kredensial keluar: rencana gerbang BSI asli
    menggantikan gerbang `statis` (perhatikan R2 rencana QRIS). Pengajuan ke cabang = **Butuh pemilik**.
  - **VA:** banyak bank lewat payment gateway, VA BSI lewat API BSI bila lebih murah/gratis; VA hanya untuk nominal di atas
    Rp10.000.000 (sampai itu hanya QRIS, dipilih otomatis). Pemilik memilih gateway (riset `docs/riset/2026-11-30-payment-gateway.md`:
    Midtrans lalu Xendit) dan mengirim pertanyaan bagian 5; kode VA sesudah sandbox keluar.
- **Antrean:** Inventaris, Mustahik, modul Zakat (ditunda pemilik 2026-11-26; Zakat butuh foto buku zakat); go-live (Saldo
  Awal, domain utama). **Butuh
  pemilik:** periksa teks Kebijakan Privasi; label "data contoh" di deploy uji; Kanal Donasi, Kampanye, Rekening asli diisi
  Bendahara lewat panel; uji sekali di subdomain Hostinger; cron `schedule:run`, batas unggah, dan IP pengunjung (CDN) di
  Hostinger saat go-live; Sedekah QRIS di produksi menunggu BSI asli (`QRIS_SIMULASI` jangan diisi); `git push` (lokal jauh di depan `origin`).

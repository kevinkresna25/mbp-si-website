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
`gemini-4-hydrogen-xhigh`) → pemeriksaan Claude di VM → code review + review keamanan → merge lokal → deploy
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

- **Posisi:** `main` = perapian data + pendaftaran Relawan (merge `96c94e7`, 2026-11-30): nama dan alamat Jamaah dirapikan di satu
  pintu (`App\Support\Rapikan`, mutator `Jamaah`), alamat perum berbentuk baku `Bukit Palma Blok C5 No. 55`; isian uang bertitik
  ribuan + terbilang (`<x-isian-rupiah>` di Dasbor, `IsianRupiah` di Filament); Kontak untuk akun lengkap hanya Pesan; Relawan
  didaftarkan Sekretariat/Bendahara sebagai Draf massal dengan nomor pilihan (bukan berakhiran 00/50) lalu diverifikasi. Sebelumnya:
  struktur publik vs Dasbor (`dc709a1`): URL Inggris (ADR 0007), Dasbor `/dashboard` untuk semua akun (ADR 0006), Donatur, Hamba Allah
  per transaksi; Relawan, QRIS dinamis dari QRIS statis, Rekap QRIS, tahap 1–5, `DESIGN.md`. Tampilan halaman Dasbor masih markup lama
  (sementara). Perapian Kecil tertunda: catatan di rencana `2026-11-30-*` dan R1–R4 `2026-11-27-papan-sedekah-v2-plan.md`.
- **Deploy uji:** `96c94e7` di `https://masjid.thelol.me` (2026-11-30; perapian data + pendaftaran Relawan, migrasi `000013`–`000015`) + data contoh
  `KeuanganContohSeeder`, `DonasiContohSeeder`, `KontenContohSeeder`, `SedekahQrisContohSeeder`, `RelawanContohSeeder`; `.env` deploy
  uji berisi `QRIS_SIMULASI=true` dan `QRIS_GERBANG=statis`; Setting `qris.statis` = QRIS poster Pembangunan. Login Google jalan (OAuth
  client milik pemilik, mode *Testing*: akun lain harus didaftarkan sebagai test user; redirect URI tetap `/auth/google/callback`).
- **Rollback terbaru:** image `mbp-website:pre-perapian-data-relawan` (= `dc709a1`) + pulihkan DB (migrasi `000013` merapikan data
  tanpa `down`); cadangan `~/backups/mbp-*-pre-perapian-data-relawan-20261130-125614.*` (resep di skill `vm-deploy`).
- **AG:** agy 1.5.18 kadang tidak mengenali perintah shell yang sudah selesai dan menunggu sampai batas waktu 30 menit
  (2026-11-27). Bila macet, berhenti dan tanya pemilik; review task boleh dikerjakan Claude atas persetujuan pemilik.
- **▶ Berikutnya:** tahap **redesain 1: Beranda Atap Sujud + kerangka publik** (grilling selesai 2026-12-01, autopilot berjalan;
  mulai di sesi baru dari `ag-delegate` langkah 1–2: branch, rencana). Keputusan: spek `2026-11-30-publik-dasbor-redesain-design.md`
  bagian E (E1–E11); kontrak arah `.impeccable/surfaces/resources-views-pages-beranda-blade-php.md`; prototipe acuan (lokal,
  gitignored) `.impeccable/mocks/decision/atap-sujud-v10.html` (`?demo=3` berganti waktu tiap 3 detik). Kode yang disentuh:
  `resources/views/layouts/app.blade.php`, `resources/views/pages/⚡beranda.blade.php` (punya kas, kampanye, kegiatan, kabar),
  `resources/css/app.css`, `App\Support\JadwalSholat` (sudah ada terbit). Huruf di-host sendiri (`impeccable font-fetch`).
  **Sumber visual tahap ini = kontrak arah + prototipe**, juga di "Konteks untuk AG" rencana; `DESIGN.md` masih arah lama "Shaf"
  (anti-referensi) sampai documenter impeccable menulis ulang di akhir tahap (sesudah finish review). Berikutnya lagi: halaman
  publik lain per halaman, lalu tema Dasbor.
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

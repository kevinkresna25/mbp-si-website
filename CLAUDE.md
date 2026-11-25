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
| Review keamanan (area di "Review keamanan") | `security-review` |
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

- **Posisi:** tahap 3 (Donasi + Jamaah) + revisi Data Diri + normalisasi WA selesai di `main` (`461cf0e`, 2026-11-25): Kanal Donasi, Kampanye,
  Konfirmasi Donasi (verifikasi Bendahara), Jamaah + Gabungkan (ADR 0005), gerbang Data Diri (empat isian wajib) + `/akun`, Wilayah, `/donasi`,
  bagian Infaq di beranda, panel Filament ikut warna emas + font lokal. Tahap 1–2 dan arah visual (`DESIGN.md`)
  sudah lebih dulu.
- **Deploy uji:** `461cf0e` di `https://masjid.thelol.me` (2026-11-25) + data contoh `KeuanganContohSeeder` dan
  `DonasiContohSeeder`. Login Google jalan (OAuth client milik pemilik, mode *Testing*: akun lain harus didaftarkan
  sebagai test user); akun pemilik Admin, belum punya Peran Bendahara, dan akan diminta melengkapi Data Diri.
- **Rollback terbaru:** image `mbp-website:pre-normalisasi-wa` (= `c71e0dc`, skema sama) + cadangan
  `~/backups/mbp-*-pre-normalisasi-wa-20261125-043353.*` (resep di skill `vm-deploy`).
- **▶ Berikutnya:** grilling **tahap 4 Konten + Struktur Organisasi** (ronde 1 Q1–Q8 menunggu jawaban pemilik; profil, kegiatan, pengumuman,
  artikel/kajian termasuk daftar kajian di beranda, galeri, kontak, Struktur Organisasi bertingkat, halaman
  Kebijakan Privasi untuk Publish OAuth Google). Bahan: modul Konten dan Struktur Organisasi di
  `docs/superpowers/specs/2026-11-23-rilis-1-design.md`, `CONTEXT.md` (Struktur Organisasi, Unit, Jabatan),
  `DESIGN.md`. **Butuh pemilik:** label "data contoh" di deploy uji; Kanal Donasi dan Kampanye asli (nomor BSI,
  QRIS, target) diisi Bendahara lewat panel; jumlah Jamaah di buku/Excel (menentukan impor CSV).
- **Antrean:** penyesuaian atau redesain UI/UX sesudah semua fitur rilis 1 ada (keputusan pemilik 2026-11-24;
  `DESIGN.md` dianggap hidup). **Butuh pemilik:** daftar Rekening asli dan nomornya dari Bendahara (lewat panel);
  uji sekali di subdomain Hostinger; `git push` (lokal jauh di depan `origin`).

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

Grilling dengan pemilik → skill `autopilot`: rencana → AG lewat `ag-delegate` (`delegate_task` T3 Code,
Antigravity `gemini-4-neon` xhigh) → pemeriksaan Claude di VM → code review + review keamanan → merge lokal → deploy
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
| Menunjukkan prototipe ke pemilik; melihat deploy uji di peramban | Prototipe: `html_render` di thread + tab `preview_open`; deploy uji: `vm-deploy` "Cek tampilan di peramban" (preview T3, Camofox cadangan) |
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

- **Posisi (2026-12-07):** kode terakhir di `main` = `49928ed`. Halaman publik yang sudah Atap Sujud: Beranda (E13–E15), Jadwal Sholat (E16),
  Kegiatan (E17), Donasi (E18), Keuangan (E19), Donatur (E20: Per bulan · Sepanjang masa, pemilih bulan seperti Keuangan, tab pola Kegiatan
  lewat `tab-halaman.js` umum, pagination 20 baris), Kabar (E21: pola Beranda via `x-kabar-sorotan`/`x-kabar-baris`, label tahun, `x-paginasi`
  pola Donatur, detail dua kolom, Bagikan, Open Graph), Profil + Struktur (E22: Visi pembuka, angka fakta, Misi bernomor CSS, WA/email hanya di
  Kontak; Unit bernomor "N orang", dua kolom), Galeri (E23: kisi sampul 4:5, 24 per halaman, pintu ke album Google Photos/Drive), Kontak (E24: kartu WhatsApp
  Masjid berpita, Email/Alamat baris seragam, form jalan kedua dengan hitungan karakter, panel "Pesan terkirim"). Semua halaman publik sudah Atap Sujud;
  Dasbor punya tema bersama E25 (menu samping berkelompok, bilah bawah HP + Kelola, mode tema bersama situs; aturan di `DESIGN.md` Cards "Dasbor"), isi halaman jamaah belum didesain ulang. `DESIGN.md` = Atap Sujud; uji tampilan `?jam=HH:MM`, `?hari=0-6`, `?demo=N`. Rincian per tahap (SHA, berkas,
  keputusan): `docs/implementation/status-history.md`; temuan tertunda Kegiatan di Hasil rencana `2026-12-03-kegiatan-plan.md`.
- **Perapian kecil tertunda:** rencana `2026-11-30-*`; R1–R4 `2026-11-27-papan-sedekah-v2-plan.md`; navigasi publik diulang di 5
  tempat (kop, bilah, Lainnya, penutup, pintasan Beranda); warna langit di JS (review standar redesain 1); temuan kecil Donasi di Hasil `2026-12-04-donasi-plan.md`; kasus khusus "Ahad" di
  `JadwalKegiatan::namaHari` dan `kegiatan-detail.blade.php` kini berlebih; `/impeccable doctor` melaporkan surface brief Beranda
  yang menunjuk nama file lama (⚡) dan sidecar `.impeccable/design.json` lebih tua dari `DESIGN.md`; yang dibiarkan di Review rencana
  `2026-12-05-donatur-plan.md` (daftar Terbesar/Paling rutin dimuat penuh, nama `bagian` di `tab-halaman.js`) dan di Hasil
  `2026-12-06-kabar-plan.md` (CSS/pembuka komponen Kabar berulang, `scrollIntoView` 3 salinan, sorotan `/news` lazy) dan di Review `2026-12-06-kontak-plan.md` (rumus `--pita` disalin, `.kontak-isian` vs `.kolom-isian`,
  dua asersi `border-neutral-300` mati). Temuan Kontak di luar E24: pesan masuk tanpa pemberitahuan ke pengurus, belum ada kolom jam pelayanan.
- **Deploy uji:** `49928ed` di `https://masjid.thelol.me` (2026-12-07; redesain 1 sampai Kontak E24 + tema Dasbor E25, tanpa migrasi; 7 album contoh lewat tinker; profil tanpa WA/email) + data contoh
  `KeuanganContohSeeder`, `DonasiContohSeeder`, `KontenContohSeeder`, `SedekahQrisContohSeeder`, `RelawanContohSeeder` (+ gambar
  Kampanye/Kabar dan Sholat Jumat contoh di luar seeder, lihat `vm-deploy`); `.env` deploy
  uji berisi `QRIS_SIMULASI=true` dan `QRIS_GERBANG=statis`; Setting `qris.statis` = QRIS poster Pembangunan. Login Google jalan (OAuth
  client milik pemilik, mode *Testing*: akun lain harus didaftarkan sebagai test user; redirect URI tetap `/auth/google/callback`).
- **Rollback terbaru:** image `mbp-website:pre-dasbor-tema-r13` (= `91ca5a9`), `mbp-website:pre-dasbor-tema` (= `918d0b3`), `mbp-website:pre-kontak` (= `2506181`), `mbp-website:pre-galeri` (= `5eb3d25`), `mbp-website:pre-profil-struktur` (= `9846e2a`), `mbp-website:pre-kabar` (= `e7088ae`), `mbp-website:pre-donatur` (= `a38fa31`), `mbp-website:pre-keuangan` (= `2f68298`) atau
  `mbp-website:pre-redesain-1-beranda` (= `96c94e7`, sebelum redesain); tanpa migrasi, cukup image. Cadangan
  `~/backups/mbp-*-pre-redesain-1-beranda-20261202-124837.*` (resep di skill `vm-deploy`).
- **AG:** sejak 2026-12-08 dipanggil lewat `delegate_task` T3 Code (uji baca-saja lulus: `AGENTS.md` dan `ag-execute` termuat,
  model `gemini-4-neon` + `thought_level: xhigh`); tahap pertama lewat T3 belum dijalankan. Dulu lewat CLI agy 1.5.18, yang kadang tidak mengenali perintah shell
  yang sudah selesai (2026-11-27). Bila macet, berhenti dan tanya pemilik; review task boleh dikerjakan Claude atas persetujuan pemilik. Kuota AG bisa habis
  di tengah run ("Individual quota reached", terakhir 2026-12-07); sejak 2026-12-08 ada beberapa akun AG di T3 (3, bisa bertambah): kuota habis atau
  galat → pindah ke akun berikutnya; semua akun habis → berhenti dan lapor pemilik (`ag-delegate` langkah 5).
- **▶ Berikutnya:** grilling **E26 = desain ulang isi halaman jamaah di Dasbor** (Ringkasan, Sedekah, Riwayat, Akun, Relawan, Transfer Manual;
  berkas baru `docs/superpowers/specs/<tanggal>-dasbor-jamaah-grilling.md`, contoh format `2026-12-07-dasbor-grilling.md`). Ronde 1 sudah diajukan
  2026-12-07 tetapi **belum dijawab** pemilik: Q1 urutan (saran: tahap ini Ringkasan + Sedekah, lalu Riwayat + Akun, lalu Relawan + Transfer Manual);
  Q2 gaya (saran: ukuran dan pola halaman publik, akar 18px, bagian di batu dipisah garis tipis, satu pita untuk aksi utama, tanpa kartu pengurus; kerangka
  menu samping/kop/bilah bawah tetap E25). Mulai dengan fakta halaman sekarang + 20 referensi Mobbin, lalu ajukan ulang Q1–Q2. Alur: ronde → prototipe HTML
  statis `.impeccable/mocks/decision/<halaman>-vN.html` (gitignored; dicek sendiri dengan `~/.claude/skills/impeccable/scripts/impeccable shot` di
  360/430/768/1440, terang dan gelap; lembar kontak ffmpeg; tunjukkan ke pemilik dengan `html_render` di thread + tab `preview_open`) → tabel konfirmasi → baris spek E26 di
  `2026-11-30-publik-dasbor-redesain-design.md` → `autopilot`. Pelajaran: pakai ulang pola yang sudah disetujui; bila pemilik bilang "kurang rapi", poles
  dengan `unslop` + `modern-web-guidance`; sesudah deploy uji Dasbor, **cek tampilan sendiri dengan sesi login** (`vm-deploy` "Cek tampilan di peramban"), karena
  R13–R14 E25 hanya ketahuan di peramban. Temuan Dasbor tersisa (isian Nominal Sedekah tanpa garis di mode gelap, ikon lengkung lama, tombol modal Transaksi
  "Kirim") di Hasil `2026-12-07-dasbor-tema-plan.md`. Belum teruji: pratinjau WhatsApp asli (Kabar), pagination Dasbor Relawan, Profil dengan
  Visi/Misi/Sejarah asli, akun Jamaah Dasbor di peramban. Render ASC sebagai gambar Kampanye di produksi menunggu izin ASC/pengurus (**Butuh pemilik**).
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
  Hostinger saat go-live; Sedekah QRIS di produksi menunggu BSI asli (`QRIS_SIMULASI` jangan diisi).

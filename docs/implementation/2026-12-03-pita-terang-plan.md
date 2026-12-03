# Pita Sedekah mode terang jadi kartu terang (Beranda) — rencana

- **Branch:** `pita-terang` (dibuat Claude dari `main` `a2c7c06`)
- **Status:** selesai (suite VM `e6dc2da`: JS 28, PHP 975, Pint bersih; deploy uji `3197fcb`)
- **Keputusan sumber:** spek `docs/superpowers/specs/2026-11-30-publik-dasbor-redesain-design.md` baris **E14** (pemilik memilih
  varian A dari prototipe `.impeccable/mocks/decision/atap-sujud-v12.html`, 2026-12-03).

## Konteks untuk AG

Di Beranda (`resources/views/pages/⚡beranda.blade.php`, `<section class="bagian sedekah">`) pita Sedekah selalu grafit gelap
(`#23252b`). Di **mode terang** lantai batu kini berganti warna mengikuti langit (variabel CSS `--lantai`, di-set
`resources/js/atap-sujud.js` pada `document.documentElement`, transisi 1,6 detik di `:root`), sehingga pita grafit terlihat seperti
balok yang ditempel. Keputusan: di **mode terang** pita menjadi **kartu terang** sedikit lebih cerah dari lantai, garis tepi tipis,
teks gelap, tautan emas-teks, tombol "Sedekah lewat QRIS" tetap emas dengan teks tinta. **Mode gelap tidak berubah** (latar
`#1f2129`, teks gading, keterangan `#c9c4ba`, tautan/isian/fokus emas). Hanya CSS; markup dan JS tidak diubah.

Nilai (salin persis; sumber prototipe varian `a`):

| Peran | Mode terang | Mode gelap (sama dengan sekarang) |
|---|---|---|
| Latar pita `--pita` | `color-mix(in srgb, var(--lantai, #e9e5de) 40%, #fbfaf7)` | `#1f2129` |
| Teks utama (h2, h3 kampanye, nominal kas, angka kampanye tebal) | `var(--color-grafit)` | `var(--color-gading)` |
| Teks redup (`.bukti`, `.kampanye-angka`, `.catatan`) | `#5a5650` | `#c9c4ba` |
| Tautan (Laporan, tautan kampanye) dan cincin fokus | `var(--color-emas-teks)` (`#6e4f2a`) | `var(--color-emas)` |
| Garis tepi pita | `1px solid rgb(16 33 58 / 0.1)` | tanpa garis (transparan) |
| Pemisah `.kampanye` (border-top) | `rgb(16 33 58 / 0.1)` | `rgb(244 241 234 / 0.16)` |
| Jalur progres `.progres-jalur` | `rgb(16 33 58 / 0.12)` | `color-mix(in srgb, var(--color-gading) 20%, transparent)` |
| Isian progres `.progres-isi` | `#b08850` | `var(--color-emas)` |
| Tombol `.sedekah .tombol` | emas, teks `#1a1612` (tidak berubah) | sama |

Cara yang diminta: definisikan variabel peran di blok `.sedekah` (mis. `--pita`, `--pita-teks`, `--pita-redup`,
`--pita-tautan`, `--pita-garis`, `--pita-jalur`, `--pita-isi`) dengan `light-dark(<terang>, <gelap>)`, lalu aturan
`.sedekah ...` lain memakai variabel itu, bukan warna tetap. `light-dark()` dan `color-mix()` sudah dipakai di `app.css`.
Karena `--pita` bergantung pada `var(--lantai)`, latar pita ikut bertransisi bersama lantai tanpa transisi tambahan.

Berkas wajib dibaca dulu: `resources/css/app.css` (blok `@theme` baris ~50–80, `.sedekah :focus-visible` di `@layer base`,
blok `/* Pita Sedekah ... */` sampai `.sedekah .catatan`, media query `.sedekah`), `tests/Feature/BerandaTest.php` (pola tes
yang membaca `app.css`, mis. `test_waktu_yang_lewat_memakai_warna_redup_tanpa_opacity`).

**Aturan repo:**

- Git: hanya `git add` + `git commit` di branch `pita-terang`; conventional commits; tanpa `Co-Authored-By`/`Generated
  with`/atribusi AI. Tanpa push, merge, rebase, reset, amend.
- Tes hanya di VM lewat `scripts/vm-test.sh` (skill `ag-execute`, "Tes di VM"): `--filter X` untuk PHP, tanpa argumen = suite
  penuh.
- Tanpa dependensi baru. Komentar CSS bahasa Indonesia, satu baris, hanya alasan yang tidak terlihat dari kode.
- Skill AG: hanya `C:\Users\Kevin Kresna\.gemini\config\skills\better-accessibility\SKILL.md` bila perlu. Folder
  `~/.gemini/skills/`, semua skill `antislop*`, `modern-web-guidance`, dan perintah yang memuat `$` (mis. `$env:`,
  `-CaseSensitive:$false`) ditolak izin dan menghentikan run; untuk mencari teks pakai `rg "pola" <path>` atau
  `git grep -n "pola"`.
- Tes lama yang hanya memeriksa teks/markup boleh disesuaikan dengan maksud yang sama (sebut berkas:baris di log); tes
  perilaku tidak dilemahkan.

## Task

### Task 1: Warna pita Sedekah per mode

- **Tujuan:** di mode terang pita Sedekah menjadi kartu terang yang ikut lantai; mode gelap tetap.
- **Berkas:** `resources/css/app.css` (ubah), `tests/Feature/BerandaTest.php` (tes).
- **Langkah:**
  1. Tulis tes `test_pita_sedekah_terang_di_mode_terang_dan_gelap_di_mode_gelap` yang membaca `app.css` dan memeriksa:
     (a) blok `.sedekah {` berisi `--pita: light-dark(color-mix(in srgb, var(--lantai, #e9e5de) 40%, #fbfaf7), #1f2129)`;
     (b) blok `.sedekah {` memakai `background: var(--pita)` dan punya `border:` 1px yang di mode gelap transparan;
     (c) tidak ada aturan yang selektornya diawali `.sedekah` (termasuk `.sedekah :focus-visible`) memakai warna tetap
     `#c9c4ba`, `var(--color-gading)`, atau `var(--color-emas)` langsung di properti `color`, `background`, `border-top`,
     atau `outline-color`, kecuali di dalam definisi variabel `--pita-*` dan di `.sedekah .tombol` (tetap emas).
     Jalankan `sh scripts/vm-test.sh --filter test_pita_sedekah`; harus GAGAL karena `--pita` masih `light-dark(#23252b, #1f2129)`.
  2. Ubah `app.css` sesuai tabel di Konteks: variabel peran di `.sedekah`, aturan `.sedekah h2`, `.bukti`, `.kas b`,
     `.kas a`, `.kampanye`, `.kampanye-kepala h3`, `.kampanye-kepala a`, `.progres-jalur`, `.progres-isi`,
     `.kampanye-angka`, `.kampanye-angka b`, `.catatan`, dan `.sedekah :focus-visible` memakai variabel. Ganti komentar
     `/* Pita Sedekah: satu-satunya bidang gelap ... */` menjadi
     `/* Pita Sedekah: kartu terang yang ikut lantai di mode terang, bidang grafit di mode gelap. */`.
  3. Tes yang sama LULUS; `sh scripts/vm-test.sh --filter "BerandaTest|PublicPagesTest"` tetap lulus.
- **Kriteria selesai:** tes baru lulus; `BerandaTest` dan `PublicPagesTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "BerandaTest|PublicPagesTest"`
- **Di luar cakupan:** markup Blade, JS, tombol `.tombol` di luar pita, halaman selain Beranda, `DESIGN.md` (dikerjakan Claude).

### Task 2: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (tes JS + PHP + Pint).
- **Kriteria selesai:** 0 failed, Pint bersih; angka dicatat di log.

### Langkah Claude sesudah AG (bukan untuk AG)

- Render Camoufox 360 px mode terang jam 05:00/13:30/17:50/21:30 dan desktop 1440 jam 13:30, bandingkan dengan kolom A
  `.impeccable/review/atap-v12/kisi-hp.png` dan `kisi-desk.png`; mode gelap 21:30 harus sama dengan sebelumnya; cek fokus
  keyboard pada Laporan/tombol di pita terang.
- Perbarui `DESIGN.md` (token `pita`, aturan Satu Bidang Gelap jadi khusus mode gelap, komponen Pita Sedekah) dan spek E14.

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->
- Task 1: SELESAI | commit 27b7c55 | `sh scripts/vm-test.sh --filter "BerandaTest|PublicPagesTest"` → Tests: 42 passed (407 assertions) | merah dulu (commit 891f251): `--pita` masih `light-dark(#23252b, #1f2129)`; sesuaikan `tests/Feature/PublicPagesTest.php:374` ke `var(--pita-tautan)` dan kecualikan `.sedekah` di `.bagian:first-child` agar `border-top` pita tampil
- Task 2: SELESAI | commit 7d687f2 | `sh scripts/vm-test.sh` → JS: tests 28, pass 28, fail 0; PHP: Tests: 975 passed (13212 assertions); Pint: PASS 337 files | verifikasi suite penuh pada SHA 7d687f2 (cocok lokal), tanpa perubahan kode

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->

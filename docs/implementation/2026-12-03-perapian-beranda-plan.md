# Perapian Beranda sesudah review scroll penuh — rencana

- **Branch:** `perapian-beranda` (dibuat Claude dari `main` `5533970`)
- **Status:** selesai (suite VM `0d7b1d2`: JS 28, PHP 974, Pint bersih; R1 oleh Claude; deploy uji `0d7b1d2`)
- **Keputusan sumber:** review scroll penuh Beranda oleh Claude (HP 360 px mode terang 05:00/13:30/17:50/21:30, mode gelap
  21:30, desktop 1440 px), disetujui pemilik 2026-12-03: perbaiki (1) menara vs tombol Masuk, (2) teks kas Sedekah, (3) kegiatan
  rutin tampil dua kali; biarkan ruang kosong kolom kiri desktop dan nominal Donatur berkode unik.

## Konteks untuk AG

Beranda (`resources/views/pages/⚡beranda.blade.php`) memakai arah visual Atap Sujud (`DESIGN.md`). Tiga hal kecil diperbaiki,
tanpa mengubah arah visual, warna, atau urutan bagian:

1. **Menara menabrak tombol "Masuk" di desktop.** Di lebar ≥1080 px, atap ditarik ke atas (`margin-top: -215px`,
   `resources/css/app.css` blok `@media (min-width: 1080px)`), dan menara (digambar `resources/js/atap-sujud.js`, metode
   `gambar`, tinggi tetap 150 px) berdiri di ujung kanan, tepat di bawah tombol "Masuk" di kop. Di 1440 px ujungnya hanya
   ±4 px dari tombol. Aturan baru: **ujung menara selalu ≥ 24 px di bawah tepi bawah kop** (`.kop`), di semua lebar; tinggi
   maksimum tetap 150 (desktop) / 110 (HP); tinggi minimum 96 (desktop) / 72 (HP) supaya menara tidak jadi tunggul.
2. **Teks kas di pita Sedekah terbungkus janggal di HP** ("…sudah Tutup / Buku: Rp75.750.000 · Laporan"). Disusun jadi dua
   baris: keterangan ("Kas masjid per 31 Oktober 2026 · sudah Tutup Buku") lalu nominal di baris sendiri diikuti tautan
   "Laporan".
3. **Kegiatan rutin tampil dua kali** di "Kegiatan terdekat" (mis. "Kajian Rutin Jumat Maghrib" tgl 04 dan 11). Di Beranda,
   tiap Kegiatan tampil **sekali**, pada jadwal terdekatnya (bila jadwal terdekat itu Libur, tetap tampil sebagai Libur
   seperti sekarang). Batas tetap 5 baris. Halaman Kegiatan (`⚡kegiatan.blade.php`) dan `JadwalKegiatan::terdekat` tidak
   berubah.

Berkas wajib dibaca dulu: `resources/views/pages/⚡beranda.blade.php`, `resources/js/atap-sujud.js` (metode `gambar`),
`resources/js/langit.js`, `resources/js/langit.test.js`, `resources/css/app.css` (`.kop`, `.atap`, `.sedekah .bukti`),
`app/Support/JadwalKegiatan.php` (`terdekat`), `tests/Feature/BerandaTest.php`.

**Aturan repo:**

- Git: hanya `git add` + `git commit` di branch `perapian-beranda`; conventional commits; tanpa `Co-Authored-By`/`Generated
  with`/atribusi AI. Tanpa push, merge, rebase, reset, amend.
- Tes hanya di VM lewat `scripts/vm-test.sh` (skill `ag-execute`, "Tes di VM"): `--js` untuk tes JS, `--filter X` untuk PHP,
  tanpa argumen = suite penuh.
- Tanpa dependensi baru. Teks bahasa Indonesia. Jarak kelipatan 4 px.
- Skill AG: hanya `C:\Users\Kevin Kresna\.gemini\config\skills\better-accessibility\SKILL.md` bila perlu. Folder
  `~/.gemini/skills/`, semua skill `antislop*`, `modern-web-guidance`, dan perintah yang memuat `$` (mis. `$env:`,
  `-CaseSensitive:$false`) ditolak izin dan menghentikan run; untuk mencari teks pakai `rg "pola" <path>` atau
  `git grep -n "pola"`.
- Tes lama yang hanya memeriksa teks/markup boleh disesuaikan dengan maksud yang sama (sebut berkas:baris di log); tes
  perilaku tidak dilemahkan. Tes lama yang mengandalkan Kegiatan rutin tampil berulang di Beranda boleh disesuaikan dengan
  perilaku baru (sebut di log).

## Task

### Task 1: Tinggi menara menghindari kop

- **Tujuan:** ujung menara tidak pernah lebih dekat dari 24 px ke tepi bawah kop.
- **Berkas:** `resources/js/langit.js` (ubah), `resources/js/langit.test.js` (tes), `resources/js/atap-sujud.js` (ubah).
- **Langkah:**
  1. Tes di `langit.test.js` (merah dulu karena fungsi belum ada): `tinggiMenara(alas, batasAtas, maks, min)` mengembalikan
     `alas - batasAtas` dijepit ke `[min, maks]`. Kasus: `(240, 40, 150, 96)` → 150; `(240, 110, 150, 96)` → 130;
     `(240, 200, 150, 96)` → 96; `batasAtas = -Infinity` → `maks`.
  2. Implementasi dan ekspor `tinggiMenara` di `langit.js` (pakai `jepitX` atau `Math.min/max` yang sudah ada).
  3. Di `atap-sujud.js` `gambar(k)`: ukur batas atas = `kop.getBoundingClientRect().bottom - atap.getBoundingClientRect().top +
     24`, dengan `kop = atap.closest?.('.langit')?.querySelector('.kop')`; bila kop tidak ada (atau `getBoundingClientRect` tidak tersedia
     di tes), batas atas = `-Infinity`. Ganti `const tinggi = lebar ? 150 : 110` dengan
     `tinggiMenara(alas, batasAtas, lebar ? 150 : 110, lebar ? 96 : 72)`.
  4. `sh scripts/vm-test.sh --js` LULUS (tes lama `atap-sujud.test.js` tetap lulus).
- **Kriteria selesai:** `--js` 0 fail.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --js`
- **Di luar cakupan:** bentuk/lebar menara, kurva atap, posisi lampu, CSS.

### Task 2: Teks kas Sedekah dua baris

- **Tujuan:** nominal kas berdiri di baris sendiri; keterangan tidak terpotong di tengah "Tutup Buku".
- **Berkas:** `resources/views/pages/⚡beranda.blade.php`, `resources/css/app.css`, `tests/Feature/BerandaTest.php`.
- **Langkah:**
  1. Tes (merah dulu) di `BerandaTest`: dengan `KeuanganContohSeeder` (pola `test_pita_sedekah_berisi_bukti_kas_dan_tombol_qris`),
     HTML memuat `<p class="bukti">` berisi "Kas masjid per 31 Oktober 2026 · sudah Tutup Buku" (tanpa titik dua) dan, sesudahnya,
     `<p class="kas">` yang berisi `<b class="angka">` dengan nominal lalu tautan "Laporan" (`href` route `keuangan`,
     `wire:navigate`). Urutan `assertSeeInOrder` di tes lama tetap berlaku.
  2. Markup: ganti `<p class="bukti">…</p>` (cabang `@if ($this->kas)`) menjadi
     `<p class="bukti">Kas masjid per {{ per }} · sudah Tutup Buku</p>` dan
     `<p class="kas"><b class="angka">{{ total }}</b> <a …>Laporan</a></p>`. Cabang tanpa Tutup Buku tidak berubah.
  3. CSS: `.sedekah .bukti` tambah `text-wrap: pretty`; gaya `b` dan `a` pindah dari `.sedekah .bukti b/a` ke `.sedekah .kas b/a`
     (termasuk `::after` area sentuh); `.sedekah .kas` = `display: flex; align-items: baseline; flex-wrap: wrap; gap: 4px 12px;
     margin-bottom: 4px`; nominal `font-size: 1.25rem`. Warna tidak berubah.
  4. Tes LULUS; `--filter BerandaTest` lulus.
- **Kriteria selesai:** `sh scripts/vm-test.sh --filter BerandaTest` 0 failed.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter BerandaTest`
- **Di luar cakupan:** kampanye, tombol QRIS, cabang tanpa Tutup Buku.

### Task 3: Kegiatan tampil sekali di Beranda

- **Tujuan:** "Kegiatan terdekat" berisi Kegiatan yang berbeda-beda, masing-masing pada jadwal terdekatnya.
- **Berkas:** `resources/views/pages/⚡beranda.blade.php` (computed `kegiatanTerdekat`), `tests/Feature/BerandaTest.php`.
- **Langkah:**
  1. Tes (merah dulu): `Carbon::setTestNow` pada suatu Rabu; satu Kegiatan rutin mingguan (factory `rutin([5])`, Jumat, tampil)
     dan satu Kegiatan sekali dalam 14 hari. Beranda memuat judul Kegiatan rutin **tepat sekali** (`substr_count` pada isi
     bagian kegiatan = 1) pada tanggal Jumat terdekat, dan Kegiatan sekali tetap tampil. Tes kedua: bila Jumat terdekat
     Libur (`KegiatanLibur`), baris yang tampil adalah tanggal itu dengan status "Libur", dan Jumat berikutnya tidak tampil.
  2. Implementasi: `JadwalKegiatan::terdekat(14, 50)->unique(fn (JadwalItem $item): int => $item->kegiatan->id)->take(5)->values()`.
  3. Tes LULUS; `--filter "BerandaTest|JadwalKegiatanTest|KontenContohSeederTest"` lulus.
- **Kriteria selesai:** ketiga filter 0 failed.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "BerandaTest|JadwalKegiatanTest|KontenContohSeederTest"`
- **Di luar cakupan:** halaman Kegiatan, `JadwalKegiatan`.

### Task 4: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (tes JS + PHP + Pint).
- **Kriteria selesai:** 0 failed, Pint bersih; angka dicatat di log.

### Langkah Claude sesudah AG (bukan untuk AG)

- Build Vite di VM, deploy uji, render Camoufox desktop 1440 px (mode terang 17:50) dan HP 360 px (05:00, 21:30, gelap 21:30):
  ujung menara ≥ 24 px di bawah kop, nominal kas di baris sendiri, kegiatan tidak berulang.

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->

- Task 1: SELESAI | commit 6783ddf | `sh scripts/vm-test.sh --js` → tests 28, pass 28, fail 0 | merah dulu (731ca52): The requested module './langit.js' does not provide an export named 'tinggiMenara'
- Task 2: SELESAI | commit 21cfb81 | `sh scripts/vm-test.sh --filter BerandaTest` → Tests: 24 passed (134 assertions) | merah dulu (eb472f6): Failed asserting that HTML matches PCRE pattern for `<p class="bukti">` + `<p class="kas">`
- Task 3: SELESAI | commit 8fc9918 | `sh scripts/vm-test.sh --filter "BerandaTest|JadwalKegiatanTest|KontenContohSeederTest"` → Tests: 52 passed (406 assertions) | merah dulu (472c4ca): Failed asserting that 2 is identical to 1. (substr_count judul kegiatan rutin di bagian kegiatan = 2)
- Task 4: SELESAI | commit 6cbe855 | `sh scripts/vm-test.sh` → JS: tests 28, pass 28, fail 0; PHP: Tests: 974 passed (13180 assertions); Pint: PASS 337 files | verifikasi suite penuh pada SHA 6cbe855 (cocok lokal), tanpa perubahan kode

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->
- R1 (Kecil, Claude): render Camoufox 360 px masih memotong "sudah Tutup / Buku", karena Firefox belum mendukung `text-wrap: pretty` → "sudah Tutup Buku" dibungkus `whitespace-nowrap` (tes `test_kas_sedekah_tersusun_dua_baris` disesuaikan) | status: selesai (14785cf)

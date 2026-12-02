# Lantai mode terang ikut langit (Beranda) — rencana

- **Branch:** `lantai-langit` (dibuat Claude dari `main` `0bbe897`)
- **Status:** selesai (suite VM `c8659a2`: JS 27, PHP 971, Pint bersih, build Vite; R1 oleh Claude)
- **Keputusan sumber:** spek `docs/superpowers/specs/2026-11-30-publik-dasbor-redesain-design.md` baris **E13** (pemilik memilih
  varian C dari prototipe `.impeccable/mocks/decision/atap-sujud-v11.html`, 2026-12-02).

## Konteks untuk AG

Beranda (`resources/views/pages/⚡beranda.blade.php`) punya langit yang warnanya mengikuti ketinggian matahari
(`resources/js/langit.js`, diterapkan oleh komponen Alpine `resources/js/atap-sujud.js`, metode `terapkanLangit`). Di bawah
garis atap ada lantai batu; di **mode terang** warnanya tetap krem `#e9e5de`, dan pemilik merasa itu terpisah dari langit
yang berganti. Keputusan: di mode terang, **hanya di Beranda**, warna lantai ikut langit (varian C). Mode gelap tidak berubah
(`#14151c`). Halaman lain tetap `#e9e5de`.

Rumus varian C (salin persis; sumber di prototipe `atap-sujud-v11.html`, fungsi `warnaLantai` varian `c` dan `jagaKontras`):

```
BATU = '#ece8e1'; BATU_MALAM = '#cdc7be'
terang = jepit((alt + 18) / 30, 0, 1)            // alt = tinggiMatahari(...), derajat
dasar  = campur(BATU_MALAM, BATU, terang)        // campur(a, b, f) = a + (b - a) * f per kanal RGB, dibulatkan
lantai = campur(dasar, w3[2], 0.14)              // w3 = warnaLangit(alt, pagi); w3[2] = warna bawah langit
selama kontras('#5a5650', lantai) < 4.5 dan langkah < 20: lantai = campur(lantai, BATU, 0.05)
```

Berkas wajib dibaca dulu: `resources/js/langit.js`, `resources/js/langit.test.js`, `resources/js/atap-sujud.js`,
`resources/js/atap-sujud.test.js` (pola `window` palsu untuk tes komponen), `resources/css/app.css` (`@theme` baris
`--color-batu` dan `--color-neutral-50`, blok `@property --l1..--l3`), prototipe di atas (berkas lokal, gitignored).

**Aturan repo:**

- Git: hanya `git add` + `git commit` di branch `lantai-langit`; conventional commits; tanpa `Co-Authored-By`/`Generated
  with`/atribusi AI. Tanpa push, merge, rebase, reset, amend.
- Tes hanya di VM lewat `scripts/vm-test.sh` (skill `ag-execute`, "Tes di VM"): `--js` untuk tes JS, `--filter X` untuk PHP,
  tanpa argumen = suite penuh.
- Tanpa dependensi baru. Teks bahasa Indonesia. Gerak/transisi warna boleh (1,6 detik seperti langit).
- Skill AG: hanya `C:\Users\Kevin Kresna\.gemini\config\skills\better-accessibility\SKILL.md` bila perlu. Folder
  `~/.gemini/skills/`, semua skill `antislop*`, `modern-web-guidance`, dan perintah yang memuat `$` (mis. `$env:`,
  `-CaseSensitive:$false`) ditolak izin dan menghentikan run; untuk mencari teks pakai `rg "pola" <path>` atau
  `git grep -n "pola"`.
- Tes lama yang hanya memeriksa teks/markup boleh disesuaikan dengan maksud yang sama (sebut berkas:baris di log); tes
  perilaku tidak dilemahkan.

## Task

### Task 1: `warnaLantai` di `langit.js`

- **Tujuan:** fungsi murni yang menghitung warna lantai mode terang dari ketinggian matahari dan warna langit.
- **Berkas:** `resources/js/langit.js` (ubah), `resources/js/langit.test.js` (tes).
- **Langkah:**
  1. Tulis tes (merah dulu, `ERR`/`undefined` karena fungsi belum ada): `warnaLantai(alt, w3)` mengembalikan hex `#rrggbb`;
     untuk setiap ketinggian bulat -60..75 pada `PAGI` dan `PETANG` (`w3 = warnaLangit(alt, pagi)`): kontras `#5a5650`
     terhadap lantai ≥ 4,5, kontras `#6e4f2a` (emas-teks) ≥ 4,5, kontras `#23252b` ≥ 7; pada alt 75 (`PAGI`) hasil sama
     dengan `campur('#ece8e1', w3[2], 0.14)` setelah jaga kontras; pada alt -40 lantai lebih gelap (luminans lebih kecil)
     daripada pada alt 40.
  2. Implementasi sesuai rumus di Konteks. Ekspor `warnaLantai` (dan `BATU`, `BATU_MALAM` sebagai konstanta). Bila
     `#6e4f2a` gagal 4,5 di suatu ketinggian, jaga kontras juga untuk warna itu (syarat: kedua warna ≥ 4,5).
  3. Tes LULUS.
- **Kriteria selesai:** `sh scripts/vm-test.sh --js` 0 fail.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --js`
- **Di luar cakupan:** DOM, CSS.

### Task 2: Terapkan lantai di Beranda (mode terang saja)

- **Tujuan:** lantai Beranda berganti warna bersama langit; halaman lain dan mode gelap tidak berubah.
- **Berkas:** `resources/css/app.css`, `resources/js/atap-sujud.js`, `resources/js/atap-sujud.test.js`.
- **Langkah:**
  1. Tes di `atap-sujud.test.js` (merah dulu), memakai pola `window`/`document` palsu yang sudah ada: sesudah
     `terapkanLangit(...)`, `document.documentElement.style` berisi `--lantai` = `warnaLantai(...)` untuk waktu itu; sesudah
     `destroy()`, `--lantai` dihapus (`removeProperty`), supaya halaman lain sesudah `wire:navigate` kembali krem.
  2. `app.css`: daftarkan `@property --lantai { syntax: '<color>'; inherits: true; initial-value: #e9e5de; }` di dekat
     `@property --l1..--l3`; ubah `--color-batu` dan `--color-neutral-50` menjadi `light-dark(var(--lantai, #e9e5de), #14151c)`;
     beri `body` transisi `--lantai 1.6s` dengan kurva yang sama dengan langit, hanya di
     `@media (prefers-reduced-motion: no-preference)`.
  3. `atap-sujud.js` `terapkanLangit`: hitung `warnaLantai(alt, w3)` dan set `--lantai` di `document.documentElement.style`;
     `destroy()`: `removeProperty('--lantai')`.
  4. Tes LULUS; `--filter BerandaTest` dan `--filter PublicPagesTest` tetap lulus.
- **Kriteria selesai:** `--js` 0 fail; `BerandaTest`, `PublicPagesTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --js`, lalu `sh scripts/vm-test.sh --filter "BerandaTest|PublicPagesTest"`
- **Di luar cakupan:** mode gelap, halaman selain Beranda, Dasbor.

### Task 3: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (tes JS + PHP + Pint).
- **Kriteria selesai:** 0 failed, Pint bersih; angka dicatat di log.

### Langkah Claude sesudah AG (bukan untuk AG)

- Build Vite di VM, deploy uji, render Camoufox 360 px mode terang jam 05:00/13:30/17:50/21:30 dan bandingkan dengan
  `.impeccable/review/atap-v11/kisi.png` kolom C; cek halaman lain tetap krem sesudah navigasi dari Beranda; perbarui
  `DESIGN.md` (bagian lantai/langit).

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->

- Task 1: SELESAI | commit 00fd171 | `sh scripts/vm-test.sh --js` → tests 24, pass 24, fail 0 | merah dulu (cb0bb8b): SyntaxError: The requested module './langit.js' does not provide an export named 'BATU'
- Task 2: SELESAI | commit f2fe965 | `sh scripts/vm-test.sh --js` → tests 27, pass 27, fail 0; `sh scripts/vm-test.sh --filter BerandaTest` → Tests: 23 passed (130 assertions); `sh scripts/vm-test.sh --filter PublicPagesTest` → Tests: 15 passed (226 assertions) | merah dulu (f2a4375): AssertionError (`--lantai` undefined & `removeProperty` tidak dipanggil)
- Di luar cakupan terlihat: resources/css/app.css:143 (transisi `--lantai` dipasang di `body` sesuai rencana; karena Tailwind `@theme` menaruh `--color-batu`/`--color-neutral-50` di `:root` tempat `var(--lantai)` disubstitusi, peralihan halus 1,6s mungkin perlu `:root` juga — tidak disentuh)
- Task 3: SELESAI | commit 0001b0c | `sh scripts/vm-test.sh` → JS: tests 27, pass 27, fail 0; PHP: Tests: 971 passed (13161 assertions); Pint: PASS 337 files | verifikasi suite penuh pada SHA 0001b0c (cocok lokal), tanpa perubahan kode

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->
- R1 (Kecil, Claude): transisi `--lantai` dipasang di `body`, padahal `--color-batu`/`--color-neutral-50` (Tailwind `@theme`) dihitung di `:root`, sehingga lantai berganti tanpa transisi → transisi dipindah ke `:root` | status: selesai (047dc1e)

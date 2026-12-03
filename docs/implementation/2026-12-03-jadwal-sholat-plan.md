# Halaman Jadwal Sholat (Atap Sujud) + lantai ikut langit di semua halaman — rencana

- **Branch:** `jadwal-sholat` (dibuat Claude dari `main` `e876207`)
- **Status:** selesai, merge lokal `3ad58ad`, deploy uji 2026-12-03
- **Keputusan sumber:** spek `docs/superpowers/specs/2026-11-30-publik-dasbor-redesain-design.md` baris **E16** (no. 1–13) dan
  **E12** (ejaan Zuhur/Asar); grilling `docs/superpowers/specs/2026-12-03-jadwal-sholat-grilling.md`. Prototipe yang disetujui
  pemilik: `.impeccable/mocks/decision/jadwal-sholat-v1.html` (berkas lokal, gitignored, ada di working tree; buka dengan
  `Get-Content` untuk membaca CSS dan markup).

## Konteks untuk AG

Halaman `/prayer-times` (`resources/views/pages/⚡jadwal-sholat.blade.php`, komponen Livewire satu berkas) masih gaya lama: kotak
"Jadwal Hari Ini" dan tabel 8 kolom. Ditulis ulang mengikuti prototipe: judul, **strip 7 hari** (hari ini + 6), **daftar 7 waktu
bergaris** untuk hari terpilih (waktu berikutnya emas + sisa waktu, waktu lewat diredupkan), lalu **tabel bulan** dengan tombol
bulan sebelum/sesudah (batas ±12 bulan), keterangan cara hitung, dan tombol **Cetak** (satu halaman A4 lewat `@media print`).
Desktop ≥1080px dua kolom (kiri strip + daftar menempel, kanan tabel). Di HP tabel hanya Tanggal + 5 waktu wajib; mengetuk baris
membuka baris kecil "Imsak · Terbit".

Bersamaan: **mode terang semua halaman publik memakai lantai yang ikut langit** (hari ini hanya Beranda). Saat jamaah pindah dari
Beranda ke halaman lain, `atap-sujud.js` `destroy()` menghapus `--lantai`, sehingga lantai berganti warna; pemilik menilai itu
merusak pengalaman. Warna dihitung dengan fungsi yang sudah ada di `resources/js/langit.js` (`tinggiMatahari`, `warnaLangit`,
`warnaLantai`), tidak disalin. Mode gelap tidak berubah. Langit dan garis atap tetap hanya di Beranda.

Ejaan nama waktu yang **terlihat** = **Zuhur** dan **Asar** di semua tempat (E12); kunci data `dzuhur`/`ashar` tetap.

**Berkas wajib dibaca dulu:** `DESIGN.md` (bagian Colors, Typography, Layout, Do's and Don'ts), prototipe di atas,
`resources/views/pages/⚡jadwal-sholat.blade.php`, `resources/views/pages/⚡beranda.blade.php` (pola komponen, `dataLangit`,
`x-data="atapSujud(...)"`), `resources/views/layouts/app.blade.php`, `resources/js/app.js`, `resources/js/langit.js`,
`resources/js/atap-sujud.js` + `resources/js/atap-sujud.test.js` (pola `window`/`document` palsu untuk tes JS),
`resources/css/app.css` (`@theme` token `--color-*`, `--keluar`, `.wadah`, `.angka`), `app/Support/JadwalSholat.php`,
`tests/Feature/JadwalSholatPageTest.php`.

**Aturan desain yang mengikat (DESIGN.md):** tanpa kartu atau wadah berlatar (pita Sedekah satu-satunya); emas sebagai teks di atas
batu hanya `--color-emas-teks`, `--color-emas`/`--color-emas-terang` hanya untuk lampu/cahaya; setiap jam/tanggal memakai kelas
`angka`; "sudah lewat" diredupkan dengan warna, bukan opasitas; target sentuh ≥44px; gerak hanya di dalam
`@media (prefers-reduced-motion: no-preference)` dengan `var(--keluar)`; tanpa bayangan; kurva atap tidak muncul di halaman ini.

**Aturan repo:**

- Git: hanya `git add` + `git commit` di branch `jadwal-sholat`; conventional commits; tanpa `Co-Authored-By`/`Generated with`/
  atribusi AI. Tanpa push, merge, rebase, reset, amend.
- Tes hanya di VM lewat `scripts/vm-test.sh` (skill `ag-execute`, "Tes di VM"): `--js` untuk tes JS (`node:test`), `--filter X`
  untuk PHP, tanpa argumen = suite penuh. Hasil tes di Windows tidak dipakai.
- Tanpa dependensi baru (Composer/npm). Teks bahasa Indonesia, salin persis dari rencana ini.
- `modern-web-guidance` dilewati (menggantung di sesi AG); review UI oleh Claude. Skill AG yang boleh: hanya
  `C:\Users\Kevin Kresna\.gemini\config\skills\better-accessibility\SKILL.md` bila perlu. Folder `~/.gemini/skills/`, semua skill
  `antislop*`, dan perintah yang memuat `$` (mis. `$env:`) ditolak izin dan menghentikan run; untuk mencari teks pakai
  `rg "pola" <path>` atau `git grep -n "pola"`.
- Tes lama yang hanya memeriksa teks/markup lama boleh disesuaikan dengan maksud yang sama (sebut berkas:baris di log); tes perilaku
  tidak dilemahkan, kecuali yang perilakunya sengaja diubah rencana ini (disebut di task).
- Berkas di luar daftar "Berkas" tiap task tidak disentuh; temuan lain dicatat di Log sebagai "Di luar cakupan terlihat".

## Review Focus

- `?bulan=` berisi sampah (`abc`, `2026-13`, `2030-01`, kosong) → halaman tetap 200 dan menampilkan bulan berjalan; di luar ±12 bulan
  dijepit ke batas terdekat (Task 3).
- Strip 7 hari yang menyeberang bulan/tahun (mis. 28 Desember → 3 Januari) → 7 tombol berurutan dengan jadwal benar (Task 3).
- Sesudah Isya → pilihan pindah ke besok dengan Subuh besok sebagai berikutnya; tepat pada menit Isya, Isya sudah "lewat" (Task 4).
- Halaman dibuka langsung (bukan dari Beranda) di mode terang → lantai langsung berwarna jam itu tanpa animasi dari krem (Task 2).
- Halaman tanpa JS → daftar hari ini dan tabel tetap tampil (hanya tanpa sorotan berikutnya dan tanpa ketuk baris) (Task 3).

## Task

### Task 1: Ejaan Zuhur/Asar di kegiatan dan panel pengurus (E12)

- **Tujuan:** nama waktu yang terlihat di luar halaman Jadwal memakai Zuhur/Asar.
- **Berkas:** `app/Support/JadwalKegiatan.php` (`NAMA_BADAL` baris 34–40), `app/Filament/Resources/Kegiatan/Schemas/KegiatanForm.php`
  (baris 57–58), `app/Filament/Pages/PengaturanJadwalSholat.php` (label baris 63 dan ringkasan baris 84),
  `tests/Feature/JadwalSholatPageTest.php` (baris 211, 231), tes kegiatan yang memeriksa "ba'da Dzuhur" bila ada (`rg "Dzuhur|Ashar" tests`).
- **Langkah:**
  1. Ubah tes dulu: ringkasan Pengaturan Jadwal Sholat berbunyi `... · Zuhur {$awal['dzuhur']} · Asar {$awal['ashar']} · ...`;
     tambah tes `test_waktu_badal_memakai_ejaan_zuhur_asar` (di tes `JadwalKegiatan` yang sudah ada, atau di
     `JadwalSholatPageTest`) yang memastikan kegiatan ba'da dzuhur tampil sebagai "ba'da Zuhur" dan ba'da ashar "ba'da Asar".
     Jalankan; harus GAGAL.
  2. Ganti nilai tampilan: `'dzuhur' => 'Zuhur'`, `'ashar' => 'Asar'` di `NAMA_BADAL` dan `KegiatanForm`; di
     `PengaturanJadwalSholat` label dari peta `['imsak' => 'Imsak', 'subuh' => 'Subuh', 'terbit' => 'Terbit', 'dzuhur' => 'Zuhur',
     'ashar' => 'Asar', 'maghrib' => 'Maghrib', 'isya' => 'Isya']` (bukan `ucfirst`), ringkasan memakai Zuhur/Asar.
  3. Tes LULUS.
- **Kriteria selesai:** `rg "Dzuhur|Ashar" app resources/views` tidak menemukan teks tampilan (kunci `'dzuhur'`/`'ashar'` boleh).
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "JadwalSholatPageTest|JadwalKegiatan|Kegiatan"`
- **Di luar cakupan:** halaman Jadwal (Task 3), Beranda (sudah benar).

### Task 2: Lantai ikut langit di semua halaman publik (E16 no. 13)

- **Tujuan:** di mode terang `--lantai` dihitung di setiap halaman publik dan tidak dihapus saat meninggalkan Beranda.
- **Berkas:** `resources/js/lantai.js` (baru), `resources/js/lantai.test.js` (baru), `resources/js/app.js`,
  `resources/js/atap-sujud.js`, `resources/js/atap-sujud.test.js`, `resources/views/layouts/app.blade.php`,
  `tests/Feature/PublicPagesTest.php`.
- **Interfaces (dihasilkan):**
  - Layout: `<body ... data-jadwal='{"subuh":"03:41","terbit":"05:02","zuhur":"11:21","asar":"14:47","maghrib":"17:37","isya":"18:53"}'>`
    dari `JadwalSholat::hari(now('Asia/Jakarta')->toImmutable())` (kunci sama dengan `dataLangit()['jadwal']` di Beranda), di
    semua halaman yang memakai layout ini.
  - `lantai.js`: `export function warnaLantaiPada(jadwal, n): string` (n = menit sejak 00:00 WIB; `pagi = n < menit(jadwal.zuhur)`;
    hasil `warnaLantai(alt, warnaLangit(alt, pagi))`), `export function pasangLantai(doc, jadwal, n, { tanpaTransisi } = {}): void`
    (set `--lantai` di `doc.documentElement.style`; bila `tanpaTransisi`, set `style.transition = 'none'`, pasang warna, baca
    `offsetHeight`, lalu kembalikan `transition` ke nilai semula), `export function mulaiLantai(win): () => void` (baca
    `data-jadwal` dari `win.document.body`; lewati bila tidak ada atau JSON rusak; lewati bila ada `[x-data^="atapSujud"]` karena
    Beranda mengatur lantainya sendiri; menit dari `waktuWib` atau `?jam=HH:MM` di URL; pemasangan pertama `tanpaTransisi: true`;
    ulang tiap 60 detik; kembalikan fungsi penghenti).
- **Langkah:**
  1. Tes JS (`lantai.test.js`, pola `window`/`document` palsu seperti `atap-sujud.test.js`), harus GAGAL dulu:
     `warnaLantaiPada` sama dengan `warnaLantai(alt, warnaLangit(alt, pagi))` untuk n = 12:30 dan 21:30 dengan jadwal contoh di
     atas; `mulaiLantai` memasang `--lantai` dari `data-jadwal`; tidak memasang apa pun bila ada elemen `[x-data^="atapSujud"]`;
     tidak melempar bila `data-jadwal` kosong/rusak; pemasangan pertama memakai `transition = 'none'` lalu dikembalikan;
     `?jam=21:30` memakai menit 1290.
  2. Ubah tes `atap-sujud.test.js` (perilaku sengaja diubah): `destroy()` **tidak lagi** menghapus `--lantai` (tes baris ~408–443
     dibalik: sesudah destroy nilai tetap ada). Harus GAGAL dulu.
  3. Implementasi `lantai.js`; `app.js` memanggil `mulaiLantai(window)` saat dimuat dan sesudah tiap `livewire:navigated`
     (hentikan pemanggilan sebelumnya dulu); `atap-sujud.js` `destroy()` tanpa `removeProperty('--lantai')`; layout menambah
     `data-jadwal`.
  4. Tes PHP di `PublicPagesTest`: `/prayer-times` dan `/contact` berisi
     `data-jadwal=` dengan jam Subuh hari itu (`Carbon::setTestNow`).
  5. Semua tes LULUS.
- **Kriteria selesai:** `--js` 0 fail; `PublicPagesTest`, `BerandaTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --js`, lalu `sh scripts/vm-test.sh --filter "PublicPagesTest|BerandaTest"`
- **Di luar cakupan:** warna/rumus lantai (sudah ada), mode gelap, Dasbor (Filament tidak memakai layout ini).

### Task 3: Halaman Jadwal: komponen dan markup (tanpa JS)

- **Tujuan:** halaman baru dirender server dan sudah benar tanpa JS.
- **Berkas:** `resources/views/pages/⚡jadwal-sholat.blade.php` (tulis ulang), `tests/Feature/JadwalSholatPageTest.php`.
- **Interfaces (dihasilkan, dipakai Task 4 dan 5):**
  - `#[Url] public ?string $bulan = null` (format `YYYY-MM`); properti terhitung `bulanTampil(): CarbonImmutable` = awal bulan dari
    `$bulan` bila valid, dijepit ke [bulan berjalan − 12, bulan berjalan + 12], selain itu bulan berjalan.
  - Akar: `<div class="jadwal" x-data="jadwalSholat(@js($dataJs))">` dengan `$dataJs = ['hariIni' => 'Y-m-d', 'hari' => [7 × ['tanggal' => 'Y-m-d', 'jadwal' => [imsak..isya]]]]`
    (kunci jadwal `imsak, subuh, terbit, zuhur, asar, maghrib, isya`).
  - Strip: `<div class="jadwal-strip" role="group" aria-label="Pilih tanggal">` berisi 7 `<button type="button" data-tanggal="Y-m-d" aria-pressed="true|false">`
    (`<span class="h">Kam</span><span class="t angka">3</span>`; tombol hari ini juga kelas `kini` dan `aria-label` diakhiri
    ", hari ini"). Tanpa JS: hari ini `aria-pressed="true"`.
  - 7 panel `<section class="jadwal-hari" data-tanggal="Y-m-d" aria-labelledby="...">`, hanya hari ini tanpa `hidden`. Judul
    `<h2>Kamis, 3 Desember <span>Hari ini|Besok</span></h2>` (label hanya untuk hari ini dan besok). Daftar
    `<ol class="jadwal-waktu">` 7 `<li data-waktu="imsak|subuh|terbit|dzuhur|ashar|maghrib|isya" data-jam="HH:MM">` berisi
    `<span class="lampu" aria-hidden="true"></span><span><span class="nama-w">Subuh</span><span class="sisa" hidden></span></span><time class="jam-w angka">03:41</time>`.
    Imsak dan Terbit juga kelas `tambahan`. Nama tampilan: Imsak, Subuh, Terbit, Zuhur (hari Jumat: **Jumat**), Asar, Maghrib, Isya.
  - Bulan: `<h2 id="judul-bulan">Desember 2026</h2>`, tombol `<button type="button" class="jadwal-pil" data-cetak>` berikon printer
    (SVG garis dari prototipe) teks "Cetak"; `<nav aria-label="Bulan lain">` dengan tautan `‹ November` / `Januari ›`
    (`href="?bulan=2026-11"`, `wire:navigate`, `aria-label="Jadwal November 2026"`); di batas ±12 bulan tautan diganti `<span class="jadwal-pil" aria-disabled="true">`.
  - Petunjuk `<p class="jadwal-petunjuk">Ketuk tanggal untuk melihat Imsak dan Terbit.</p>`.
  - Tabel `<table aria-labelledby="judul-bulan">`, `thead` kolom: Tanggal, Imsak, Subuh, Terbit, Zuhur, Asar, Maghrib, Isya
    (Imsak/Terbit `th` dan `td` berkelas `ekstra`). Tiap hari: `<tr class="[jumat] [kini] [lalu]" [aria-current="date"]>` dengan
    `<th scope="row"><button type="button" class="tgl-btn" aria-expanded="false" aria-controls="rinci-Y-m-d"><b class="angka">3</b><span>Kam</span></button></th>`
    lalu 7 `<td class="angka">`; diikuti `<tr class="jadwal-rinci" id="rinci-Y-m-d" hidden><td colspan="8">Imsak <b>03:31</b> · Terbit <b>05:02</b></td></tr>`.
    `kini` = hari ini, `lalu` = sebelum hari ini, `jumat` = hari Jumat.
  - Kepala cetak (tersembunyi di layar): `<div class="jadwal-cetak-kepala">` logo `asset('images/logo-mbp.webp')` + `<b>{{ config('masjid.nama') }}</b>` +
    `<span>Jadwal Sholat Desember 2026 · WIB</span>`.
  - Teks tetap (salin persis): judul `<h1>Jadwal Sholat</h1>`, sub `{{ config('masjid.nama') }}, Surabaya · WIB`, cara hitung
    `Dihitung untuk lokasi {{ config('masjid.nama') }} (Subuh 20°, Isya 18°, Asar mazhab Syafi'i), sudah disesuaikan pengurus.`
  - Susunan: `<div class="jadwal-susun">` berisi `<section class="jadwal-harian">` (strip + 7 panel) lalu
    `<section class="jadwal-bulan">` (kepala cetak, judul + Cetak, nav, petunjuk, tabel, cara hitung).
- **Langkah:**
  1. Tulis/ubah tes di `JadwalSholatPageTest` (GAGAL dulu): `test_page_shows_today` disesuaikan (nama Zuhur/Asar; tetap tepat satu
    `aria-current="date"`, `scope="row"`); `test_strip_tujuh_hari_menyeberang_tahun` (setTestNow 2026-12-28 → 7 tombol
    `data-tanggal` 2026-12-28..2027-01-03, hanya yang pertama `aria-pressed="true"`); `test_jumat_menamai_zuhur_jumat` (panel hari
    Jumat berisi `Jumat`, tabel tetap kolom `Zuhur`); `test_bulan_query_valid_dan_batas` (`?bulan=2027-02` menampilkan
    "Februari 2027"; `?bulan=2028-06` dijepit ke Desember 2027 dengan "Januari" sebagai `aria-disabled`; `?bulan=abc` dan
    `?bulan=2026-13` → bulan berjalan, status 200); `test_tabel_baris_rinci_dan_cara_hitung` (tiap hari punya `id="rinci-..."`
    berisi Imsak dan Terbit; teks cara hitung tampil; tombol Cetak ada).
  2. Tulis ulang komponen dan markup sesuai Interfaces. Tanpa kelas Tailwind gaya lama (`rounded-lg border bg-neutral-50` dst.);
     gaya datang dari Task 5.
  3. Tes LULUS.
- **Kriteria selesai:** `--filter JadwalSholatPageTest` lulus; tidak ada `Dzuhur`/`Ashar` di keluaran halaman.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "JadwalSholatPageTest|PublicPagesTest|RuteInggrisTest"`
- **Di luar cakupan:** CSS (Task 5), perilaku JS (Task 4).

### Task 4: Perilaku halaman Jadwal (Alpine `jadwalSholat`)

- **Tujuan:** pilih tanggal, sorotan berikutnya + sisa waktu, pindah ke besok sesudah Isya, ketuk baris di HP, Cetak.
- **Berkas:** `resources/js/jadwal-sholat.js` (baru), `resources/js/jadwal-sholat.test.js` (baru), `resources/js/app.js`.
- **Interfaces:**
  - Konsumsi: markup Task 3; dari `langit.js`: `menit`, `waktuWib`, `teksSisa` (format sisa sama dengan Beranda, mis.
    "2 jam 17 menit lagi").
  - Hasil: `export function keadaanHari(hari, hariIni, n): { pilihan: string, berikut: string|null, sisa: number|null, lewat: string[] }`
    (fungsi murni; `hari` = `data.hari`; `berikut` = kunci waktu wajib `subuh|dzuhur|ashar|maghrib|isya`; `lewat` = kunci semua
    7 waktu yang `menit(jam) <= n` pada hari ini). Aturan: bila `n < menit(isya hari ini)` → `pilihan = hariIni`, `berikut` =
    waktu wajib pertama dengan `menit > n`, `sisa = menit(berikut) - n`; bila `n >= menit(isya)` → `pilihan` = hari kedua,
    `berikut = 'subuh'`, `sisa = menit(subuh besok) + 1440 - n`, `lewat = []` untuk hari besok. Default export
    `jadwalSholat(data)` untuk `Alpine.data('jadwalSholat', ...)` di `app.js`.
- **Langkah:**
  1. Tes `node:test` (GAGAL dulu) untuk `keadaanHari`: jam 12:30 → berikut `ashar`, lewat berisi imsak..dzuhur; tepat 18:53
    (= isya) → pilihan hari kedua, berikut `subuh`; 21:30 → sisa = subuh besok + 1440 − 1290; 02:00 → berikut `subuh` hari ini,
    lewat kosong. Tes komponen dengan DOM palsu: klik tombol strip → panel lain tampil, `aria-pressed` pindah, sorotan hilang bila
    bukan hari `pilihan` otomatis; klik baris tabel saat `matchMedia('(min-width: 720px)')` false → `hidden` baris rinci
    hilang dan `aria-expanded="true"`, klik lagi menutup; saat true tidak terjadi apa-apa; klik `[data-cetak]` memanggil
    `window.print`.
  2. Implementasi: `init()` pasang keadaan; kelas `lewat`/`berikut` dan `aria-current="time"` pada `li` panel terpilih otomatis,
    isi `.sisa` (`hidden` dilepas) dengan `teksSisa(sisa)`; pilihan manual jamaah tidak ditimpa sampai halaman dimuat ulang.
    Perbarui tiap 30 detik; bila tanggal WIB berganti dari `data.hariIni`, `Livewire.navigate(location.href)` (pola Beranda).
    `?jam=HH:MM` di URL menggantikan jam (mode uji, tanpa interval), seperti `parseJam` di `atap-sujud.js`. `destroy()` membersihkan
    interval.
  3. Tes LULUS.
- **Kriteria selesai:** `--js` 0 fail.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --js`
- **Di luar cakupan:** gaya (Task 5), animasi selain kelas `ganti` saat panel berganti.

### Task 5: Gaya layar dan cetak

- **Tujuan:** tampilan sama dengan prototipe di HP 360, tablet 760, desktop 1440, terang dan gelap, dan cetak A4 satu halaman.
- **Berkas:** `resources/css/app.css` (bagian baru `/* Jadwal Sholat */` di akhir berkas).
- **Langkah:**
  1. Salin CSS halaman dari prototipe (`<style>` di `jadwal-sholat-v1.html`, bagian "Halaman", "Strip", "Daftar harian", "Bulan",
     media 720/1080, gerak, dan `@media print`), dengan penyesuaian: selektor diberi awalan sesuai kelas Task 3 (`.jadwal-strip`,
     `.jadwal-waktu`, `.jadwal-bulan`, `.jadwal-pil`, `.jadwal-rinci`, `.jadwal-petunjuk`, `.jadwal-cetak-kepala`, `.jadwal-susun`,
     `.jadwal-harian`, `.jadwal .tgl-btn`, dll.); variabel prototipe diganti token: `--batu`→`--color-batu`, `--batu-2`→`--color-batu-2`,
     `--garis`→`--color-garis`, `--teks`→`--color-teks`, `--redup`→`--color-redup`, `--emas`→`--color-emas`,
     `--emas-terang`→`--color-emas-terang`, `--emas-teks`→`--color-emas-teks`, `--aksi`→`--color-aksi`, `--aksi-teks`→`--color-aksi-teks`;
     `--keluar` sudah ada. Nilai warna lampu (sudah final di prototipe): lampu belum = teks 45%, lewat = `--color-garis`,
     berikutnya 28×7px `--color-emas-terang` dengan garis 1px `--color-emas-teks` 35%.
  2. `@media print`: sembunyikan kop (`header` dari `<x-kop>`), `.bilah`, `footer.kaki`, judul halaman, `.jadwal-harian`, nav bulan,
     tombol Cetak, petunjuk, `.jadwal-rinci`; tampilkan `.ekstra` dan `.jadwal-cetak-kepala`; `@page { size: A4 portrait; margin: 12mm 14mm }`.
     Bila `main` layout punya padding Tailwind, nolkan di print.
  3. Pastikan CSS valid (kurung seimbang, tanpa `@apply` kelas yang tidak ada). Build Vite dan pemeriksaan visual dilakukan Claude.
- **Kriteria selesai:** `JadwalSholatPageTest` tetap lulus; tidak ada warna hex baru di bagian Jadwal selain yang ada di prototipe untuk cetak
  (`#000`, `#555`, `#bbb`, `#fff`).
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter JadwalSholatPageTest`. Build Vite dan pemeriksaan visual oleh Claude.
- **Di luar cakupan:** gaya halaman lain, `DESIGN.md` (diperbarui Claude).

### Task 6: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh PHP + JS + Pint).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed/skipped dicatat di log.

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->

- Task 1: SELESAI | commit f49552b | `sh scripts/vm-test.sh --filter "JadwalSholatPageTest|JadwalKegiatan|Kegiatan"` → Tests: 60 passed (935 assertions) | merah dulu (commit 0f10a7b): 2 failed (`Setiap Ahad ba'da Dzuhur` vs `Zuhur` dan ringkasan PengaturanJadwalSholat belum memakai Zuhur/Asar); `tests/Feature/JadwalSholatPageTest.php:211,231` disesuaikan ke Zuhur/Asar; `git grep -n -E "Dzuhur|Ashar" app resources/views` nihil
- Task 2: SELESAI | commit fcf0767 | `sh scripts/vm-test.sh --js` → tests 36, pass 36, fail 0; `sh scripts/vm-test.sh --filter "PublicPagesTest|BerandaTest"` → Tests: 46 passed (558 assertions) | merah dulu (commit 6252c7e): JS 3 fail (`ERR_MODULE_NOT_FOUND` untuk `lantai.js` + 2 asersi `destroy()` pada `resources/js/atap-sujud.test.js:408-443` yang dibalik karena perilaku sengaja diubah) dan PHP 1 failed (`data-jadwal=` belum ada di layout)
- Task 3: SELESAI | commit a712052 | `sh scripts/vm-test.sh --filter "JadwalSholatPageTest|PublicPagesTest|RuteInggrisTest"` → Tests: 48 passed (684 assertions) | merah dulu (commit 7d98903): 5 failed (`<h1>Jadwal Sholat</h1>`, strip 7 hari, `Dzuhur` masih tampil, `#judul-bulan`, dan tombol/baris rinci belum ada); `tests/Feature/JadwalSholatPageTest.php:47,58` disesuaikan ke Zuhur/Asar dan `<table aria-labelledby="judul-bulan"`; `git grep -n -E "Dzuhur|Ashar" resources/views/pages/⚡jadwal-sholat.blade.php` nihil
- Task 4: SELESAI | commit a390042 | `sh scripts/vm-test.sh --js` → tests 51, pass 51, fail 0 | merah dulu (commit a1e9a0f): JS 1 fail (`ERR_MODULE_NOT_FOUND` untuk `resources/js/jadwal-sholat.js`); `keadaanHari`, komponen Alpine `jadwalSholat` (strip 7 hari + kelas `ganti`, sorotan berikutnya + `.sisa`, pindah ke besok tepat/sesudah Isya, baris rinci tabel HP `<720px`, `[data-cetak]`, `?jam=HH:MM`, interval 30 dtk + ganti tanggal WIB via `Livewire.navigate`), dan registrasi di `resources/js/app.js`
- Task 5: SELESAI | commit 85e7f1f | `sh scripts/vm-test.sh --filter JadwalSholatPageTest` → Tests: 11 passed (358 assertions) | bagian `/* Jadwal Sholat */` ditambahkan di `resources/css/app.css` (layar 360/760/1440 terang/gelap, `main:has(.jadwal)` mengikuti `.wadah`, `@keyframes jadwal-muncul` agar tidak menimpa `muncul` Beranda, `@page` A4 & `@media print` dengan reset padding `main` dan `:root` light/10pt); `git grep` hex di bagian Jadwal hanya `#fff`, `#000`, `#bbb`, `#555` di cetak, tanpa `@apply`, kurung seimbang
- Task 6: SELESAI | commit 6dbe071 | `sh scripts/vm-test.sh` → JS: tests 51, pass 51, fail 0, skipped 0; PHP: Tests: 998 passed (13675 assertions), 0 failed, 0 skipped (Duration: 80.31s); Pint: PASS 337 files | verifikasi suite penuh pada HEAD `6dbe071` (cocok dengan SHA VM); tidak ada perubahan kode
- R1: SELESAI | commit 02c18fa | `sh scripts/vm-test.sh --js` → tests 52, pass 52, fail 0, skipped 0 | merah dulu (commit 787b4c6): JS 1 fail (`SyntaxError: The requested module './langit.js' does not provide an export named 'parseJam'`); `parseJam` dipindah ke `resources/js/langit.js` dan dipakai oleh `lantai.js`, `jadwal-sholat.js`, dan `atap-sujud.js` (membentuk objek `{ jam, menit, detik: 0 }` atau `null`)
- R2: SELESAI | commit c1594aa | `sh scripts/vm-test.sh --filter "JadwalSholatTest|JadwalSholatPageTest|BerandaTest|PublicPagesTest"` → Tests: 63 passed (1049 assertions) | merah dulu (commit 263fc47): 2 failed (`Call to undefined method App\Support\JadwalSholat::untukJs()` dan `data-jadwal` belum memuat `imsak`); `JadwalSholat::untukJs()` ditambahkan di `app/Support/JadwalSholat.php` dan dipakai di `resources/views/layouts/app.blade.php`, `resources/views/pages/⚡jadwal-sholat.blade.php`, serta `resources/views/pages/⚡beranda.blade.php`; `tests/Feature/PublicPagesTest.php:429-436` disesuaikan menambahkan kunci `imsak`
- R3: SELESAI | commit b54ecc3 | `sh scripts/vm-test.sh --filter JadwalSholatPageTest` → Tests: 12 passed (361 assertions) | merah dulu (commit 30d93f0): 1 failed (`bulan = "2027-01\n"` menghasilkan `Januari 2027` alih-alih `Desember 2026`); jangkar akhir regex di `bulanTampil()` (`resources/views/pages/⚡jadwal-sholat.blade.php:46`) diganti dari `$` ke `\z`
- R4: SELESAI | commit e52713c | `sh scripts/vm-test.sh --filter JadwalSholatPageTest` → Tests: 12 passed (361 assertions) | tanpa tes (CSS); pemilih cetak Jumat di `resources/css/app.css` diganti dari `.jadwal-bulan .jumat td` ke `.jadwal-bulan .jumat th`, ditambahkan `display: block;` pada `body` di `@media print`; `git grep -n "jumat td" resources/css/app.css` nihil

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->

Dari code review Claude (2026-12-03). Tiap butir: tes merah dulu bila ada perilaku, commit `fix:`/`refactor:` sendiri, baris
Log eksekusi.

- R1 (Kecil): `parseJam` ada tiga salinan (`resources/js/lantai.js:5`, `resources/js/jadwal-sholat.js:13`,
  `resources/js/atap-sujud.js:16`, yang terakhir mengembalikan objek) → pindahkan ke `resources/js/langit.js` sebagai
  `export function parseJam(teks): number|null` (menit sejak 00:00, perilaku sama dengan salinan di `lantai.js`: trim,
  `^(\d{1,2}):(\d{2})$`, jam 0–23, menit 0–59, selain itu `null`). `lantai.js` dan `jadwal-sholat.js` mengimpornya;
  `atap-sujud.js` memakai `parseJam` lalu membentuk `{ jam: Math.floor(m / 60), menit: m % 60, detik: 0 }` (atau `null`)
  di pemanggilnya. Tes di `resources/js/langit.test.js`: `parseJam('05:07') === 307`, `parseJam(' 5:07 ') === 307`,
  `parseJam('24:00') === null`, `parseJam('7:60') === null`, `parseJam('abc') === null`, `parseJam(null) === null`.
  Verifikasi: `sh scripts/vm-test.sh --js`. | status: selesai (02c18fa)
- R2 (Kecil): peta kunci jadwal untuk JS (`'zuhur' => $jadwal['dzuhur']`, `'asar' => $jadwal['ashar']`) ditulis tiga kali:
  `resources/views/layouts/app.blade.php` (`$jadwalLantai`), `⚡jadwal-sholat.blade.php` (`dataJs`), `⚡beranda.blade.php`
  (`dataLangit`) → tambah `JadwalSholat::untukJs(array $jadwal): array` di `app/Support/JadwalSholat.php` yang mengembalikan
  tujuh kunci berurutan `imsak, subuh, terbit, zuhur, asar, maghrib, isya` dari hasil `hari()`, lalu ketiga tempat
  memakainya (tambahan `imsak` di layout/Beranda aman: JS hanya membaca kunci bernama). Tes di
  `tests/Unit/JadwalSholatTest.php`: `untukJs` atas `hari()` sebuah tanggal menghasilkan tepat tujuh kunci itu dengan
  `zuhur` = nilai `dzuhur` dan `asar` = nilai `ashar`. Verifikasi:
  `sh scripts/vm-test.sh --filter "JadwalSholatTest|JadwalSholatPageTest|BerandaTest|PublicPagesTest"`. | status: selesai (c1594aa)
- R3 (Kecil): `bulanTampil()` di `⚡jadwal-sholat.blade.php:46` memakai `$` tanpa modifier `D`, sehingga `?bulan=2027-01`
  diakhiri baris baru (`%0A`) diterima → ganti jangkar akhir dengan `\z`. Tes di `tests/Feature/JadwalSholatPageTest.php`
  dengan gaya tes `?bulan` yang ada: `bulan` = `"2027-01\n"` menampilkan judul bulan berjalan (bukan Januari 2027).
  Verifikasi: `sh scripts/vm-test.sh --filter JadwalSholatPageTest`. | status: selesai (b54ecc3)
- R4 (Kecil): cetak di `resources/css/app.css` (`@media print`, bagian Jadwal Sholat): `.jadwal-bulan .jumat td
  { font-weight: 800 }` menebalkan seluruh baris Jumat, padahal E16 no. 5 dan tampilan layar hanya menebalkan tanggal →
  ganti pemilih menjadi tanggal saja (`.jadwal-bulan .jumat th`). Di blok `body` cetak yang sama tambahkan
  `display: block;` (body memakai kelas `flex flex-col` dari layout). Tanpa tes (CSS); verifikasi:
  `git grep -n "jumat td" resources/css/app.css` nihil dan `sh scripts/vm-test.sh --filter JadwalSholatPageTest` lulus.
  | status: selesai (e52713c, 918888e)

## Hasil

- AG: Task 1–6 + R1–R4, semua `approve`. Kuota AG habis sekali di Task 5 (sesudah commit), dilanjutkan sesudah pemilik mengisi kuota.
- Claude: `DESIGN.md` (lantai semua halaman publik, komponen Jadwal Sholat), hapus aturan cetak Jumat tanpa efek (`918888e`), garis judul tabel cetak tanpa celah (`3ad58ad`).
- Suite VM `f600e80`: PHP 1000 lulus (13680 asersi), Pint 337 berkas, JS 52 lulus. `3ad58ad` hanya CSS cetak.
- Render Playwright (Edge) di deploy uji: HP 360 terang 13:30 (Asar berikut, 1 jam 17 menit lagi), HP gelap 20:00 (pindah ke besok, Subuh 7 jam 41 menit lagi), ketuk baris → Imsak · Terbit, 760, 1440 terang/gelap, PDF A4 satu halaman; lantai Beranda → Jadwal → Kontak sama `rgb(227, 229, 227)`; tanpa error JS.
- Temuan lain (tidak dikerjakan): angka di tabel tampak tidak tabular (`11:21` lebih sempit dari `11:20`) karena huruf Schibsted yang di-host sendiri mungkin tanpa fitur `tnum`; berlaku juga di Beranda.
- Sesudah deploy, pemilik menilai tabel HP kurang rapi; review `better-interface` (Claude, `938ec99`): shorthand `font:` di sel mereset `tabular-nums` (`11:20` 38,9px vs `11:21` 34,7px), lebar kolom otomatis membuat jarak tidak rata dan tabel 351px di layar 320px, baris rinci `colspan=8` membuat 2 kolom hantu di HP. Perbaikan: `table-layout: fixed`, kolom tanggal 3,4rem, angka `clamp(0.72rem, 3.9vw, 0.95rem)` + `tabular-nums` sesudah shorthand, judul kolom `clamp(0.6rem, 3.3vw, 0.72rem)`, `colspan=6`. `JadwalSholatPageTest` 12 lulus di VM; deploy uji `938ec99`.
- Masukan pemilik berikutnya (jamaah sepuh sulit membedakan warna samar): Imsak/Terbit dan waktu lewat memakai redup yang sama, waktu berikutnya hanya cokelat-emas, hari ini di tabel hanya garis 3px. Prototipe 3 warna pita di 4 jam dibandingkan; dipilih pita terang ikut lantai (gelap: cokelat hangat) + label "Berikutnya", pita yang sama untuk hari ini di tabel, tanggal lalu huruf 400 + redup (`d207e3f`). Nama file halaman tanpa ⚡ (`74aa322`). Suite VM `d207e3f`: 1000 lulus, Pint bersih; deploy uji `d207e3f`.

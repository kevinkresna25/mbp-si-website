# Tema Dasbor Atap Sujud (E25): huruf, batu, menu samping, bilah bawah HP, komponen — rencana

- **Branch:** `dasbor-tema` (dibuat Claude dari `main` `7b60e09`)
- **Status:** selesai 2026-12-07 (lihat Hasil)
- **Keputusan sumber:** spek `docs/superpowers/specs/2026-11-30-publik-dasbor-redesain-design.md` baris **E25** (no. 1–14; sumber kebenaran) dan A7, A13; riwayat
  `docs/superpowers/specs/2026-12-07-dasbor-grilling.md`. Prototipe yang disetujui: `.impeccable/mocks/decision/dasbor-v1.html` (berkas lokal, gitignored, ada di
  working tree; baca dengan `Get-Content`: blok `<style>` untuk nilai, fungsi JS untuk susunan; data di dalamnya contoh). Nama kelas prototipe hanya sementara.

## Konteks untuk AG

Dasbor = satu panel Filament 5 (`app/Providers/Filament/PengurusPanelProvider.php`, path `/dashboard`, `spa()`), dipakai semua akun; menu mengikuti Peran. Tema
sekarang: huruf Plus Jakarta Sans (arah lama, dilarang), palet `primary` emas dan `gray` batu di provider, `resources/css/filament/panel/theme.css` hanya `@import`
tema Filament + `@source`. E25 memasang **tema bersama** (bukan mendesain ulang isi halaman jamaah). Logika, kebijakan akses, dan isi halaman tidak berubah, kecuali
yang disebut di task.

Ringkasan E25 (nilai persis di prototipe):

- **Huruf:** Schibsted Grotesk (judul halaman/bagian, angka, menu, tombol, judul kolom, lencana) + Atkinson Hyperlegible Next (isi, label isian, sel tabel). Akar
  16px bawaan Filament; teks terkecil 14px (0.875rem). Rupiah **tanpa** `tabular-nums`; tanggal dengan.
- **Permukaan:** latar batu tetap `light-dark(#ece8e1, #14151c)` (tidak ikut langit; tanpa `--lantai`). Kartu (section, widget, wadah tabel, form) `light-dark(#f6f4f0,
  #1c1e26)`, garis `light-dark(rgb(16 33 58 / .1), #2c2f3a)` 1px, sudut 12px, **tanpa bayangan**. Garis antarbaris `light-dark(#d3ccc1, #2c2f3a)`. Batu tua (hover,
  aktif) `light-dark(#dcd6cc, #22242e)`. Teks `light-dark(#23252b, #ece6dc)`, redup `light-dark(#5a5650, #a8a8b4)`, emas tulisan `light-dark(#6e4f2a, #d9b98c)`.
- **Tombol:** utama pil (999px), tinggi 44px, grafit `#23252b` teks `#f4f1ea` (terang) / emas `#d9b98c` teks `#1a1612` (gelap), Schibsted 800. Sekunder: pil bergaris
  1.5px warna teks 55%, tanpa isian. Tautan teks tanpa bingkai. Hapus/berbahaya: merah redam `light-dark(#a8322a, #f0a097)`.
- **Status/lencana:** titik 8px + teks tebal berwarna, **tanpa latar pil**: hijau `light-dark(#3f7a4f, #8cc79c)`, kuning `light-dark(#9a6b12, #e0b65c)`, merah
  `light-dark(#a8322a, #f0a097)`, abu = redup.
- **Isian:** latar `light-dark(#fbfaf7, #16171e)`, garis 1px `light-dark(#857f75, #6b6e7c)` (≥3:1), radius 10px, tinggi ≥44px, fokus garis + cincin `emas-teks`;
  galat garis merah 2px + pesan merah tebal berikon. Label tebal 0.92rem.
- **PC (≥1024px, `lg`):** menu samping 264px, latar batu, garis kanan. Kepala: logo dalam lingkaran terang + "Masjid Bukit Palma". Kelompok: "Milik saya" (halaman
  `app/Filament/Pages/Dasbor/*`) lalu kelompok kerja yang ada (Keuangan, Donasi, Konten, Jamaah, Relawan). Label kelompok Schibsted 700 0.8rem redup. Butir 38px,
  bobot 500, ikon 18px redup; aktif = latar batu tua, bobot 700, garis `emas-teks` 3px di kiri (bukan emas pasir: ±1,6:1 di batu terang). Angka antrean (badge) kecil
  redup tanpa pil. Kaki menu: inisial + nama + peran, pengalih **Perangkat · Terang · Gelap**, "Kunjungi Situs", "Keluar". Tanpa topbar di PC.
- **HP (<1024px):** kop = logo + "Masjid Bukit Palma" + lingkaran inisial (tautan ke Akun). Bilah bawah tetap 72px: Ringkasan · Sedekah · Riwayat · Akun, + **Kelola**
  untuk akun yang punya menu kerja. Aktif = teks penuh + garis `emas-teks` 3px di atas. Kelola membuka lembar (sudut atas 20px) berisi menu kerja per kelompok.
  Tombol hamburger Filament tidak tampil.
- **Mode tema:** satu pilihan bersama situs: kunci `localStorage` **`color-scheme`** (`'light'`/`'dark'`/tidak ada = ikut perangkat), sama dengan
  `resources/js/app.js` situs. Pengalih tema bawaan Filament tidak tampil.
- **Tanpa** langit, garis atap, menara di Dasbor.

**Keputusan teknis (dibuat Claude; jangan diubah tanpa BLOCKED):**

- **Huruf**: provider `->font('Atkinson Hyperlegible Next', url: fn () => Vite::asset('resources/css/panel-font.css'), provider: LocalFontProvider::class)`.
  `resources/css/panel-font.css` diisi ulang dengan `@font-face` Atkinson dan Schibsted **disalin** dari `resources/css/app.css` baris 6–45 (path `../fonts/...` sama).
  Hapus `resources/fonts/plus-jakarta-sans-latin.woff2` dan `-latin-ext.woff2` (`git rm`). Schibsted dipakai lewat CSS di theme.css (`font-family: "Schibsted
  Grotesk", ui-sans-serif, system-ui, sans-serif`) pada kelas Filament judul/menu/tombol/kolom/lencana/nilai widget.
- **Token dan mode**: semua token di `resources/css/filament/panel/theme.css` sebagai variabel berawalan `--dsb-` dengan `light-dark()`, plus
  `:root { color-scheme: light } :root.dark { color-scheme: dark }` (Filament memakai kelas `.dark` di `<html>`). Gaya kustom ditulis **pada kelas komponen Filament**
  (`.fi-*`, cek nama persis di `~/test/mbp/vendor/filament/*/resources/views` lewat `ssh -p 22222 vmtest "grep -rn ..."`) dan kelas baru berawalan `dsb-`. Palet
  `gray`/`primary` di provider boleh disetel ulang agar cocok dengan token. Jangan menyunting berkas di `vendor/`.
- **Render hook** (didaftarkan di provider dengan `->renderHook(PanelsRenderHook::X, fn (): View => view('...'))`), view baru di `resources/views/filament/kerangka/`:
  - `HEAD_START` → `jembatan-tema.blade.php`: skrip sebaris yang membaca `color-scheme` lalu `localStorage.setItem('filament:theme:mode', nilai ?? 'system')`
    **sebelum** skrip `loadDarkMode` Filament (base layout baris ~102–124, dijalankan di head sesudah gaya). Sertakan fungsi global kecil `window.dsbTema(pilihan)`
    (`'perangkat'|'light'|'dark'`): simpan/hapus `color-scheme`, set `filament:theme:mode`, tambah/hapus kelas `dark` sesuai pilihan atau `matchMedia`, perbarui
    `aria-pressed` tombol `[data-dsb-tema]`. Dengarkan `matchMedia(...).change` dan `storage` (kunci `color-scheme`). Bungkus akses `localStorage` dengan `try`.
  - `SIDEBAR_FOOTER` → `kaki-samping.blade.php`: inisial + nama (`getFilamentName()`) + peran (label `Role::label()` pertama, atau "Jamaah" bila tanpa peran),
    `<x-dasbor.pengalih-tema />`, tautan "Kunjungi Situs" ke `route('beranda')` **tanpa** `wire:navigate`, form POST "Keluar" ke `filament()->getLogoutUrl()` dengan `@csrf`.
  - `TOPBAR_END` → `kop-akun.blade.php`: lingkaran inisial, tautan ke `Akun::getUrl()`, `aria-label="Akun: <nama>"`, hanya tampil <1024px.
  - `BODY_END` → `menu-bawah.blade.php` (Task 3).
- **Pengalih tema**: komponen `resources/views/components/dasbor/pengalih-tema.blade.php`: `role="group" aria-label="Tampilan"`, tiga `<button type="button"
  data-dsb-tema="perangkat|light|dark" aria-pressed>` "Perangkat"/"Terang"/"Gelap", `onclick="dsbTema('…')"`. Dipakai di kaki menu samping **dan** di halaman Akun
  (`resources/views/filament/pages/dasbor/akun.blade.php`, tepat di atas tautan "Kunjungi Situs" ~baris 175) agar terjangkau di HP.
- **Menu**: `userMenu(false)` (menghilangkan menu akun + pengalih bawaan). Hapus `NavigationItem` "Kunjungi Situs" dari provider (pindah ke kaki menu). Halaman
  `app/Filament/Pages/Dasbor/{Ringkasan,Sedekah,Riwayat,TransferManual,Relawan,Akun}.php` diberi `protected static string|UnitEnum|null $navigationGroup = 'Milik saya';`
  (cek tipe properti di kelas induk Filament). Urutan kelompok lewat `->navigationGroups(['Milik saya', 'Keuangan', 'Donasi', 'Konten', 'Jamaah', 'Relawan'])`.
  Hamburger (`.fi-topbar-open-sidebar-btn`) disembunyikan dengan CSS; topbar disembunyikan ≥1024px.
- **Bilah bawah dan Kelola diambil dari `filament()->getNavigation()`** (grup → `getItems()`, `getLabel()`, `getUrl()`, `isActive()`, `getBadge()`, `getIcon()`), bukan
  daftar tulisan tangan, supaya menu baru otomatis muncul (E25 no. 13). Empat tab tetap dicocokkan dengan kelas halaman (`Ringkasan::getUrl()`, `Sedekah::getUrl()`,
  `Riwayat::getUrl()`, `Akun::getUrl()`). Tab aktif: halaman itu sendiri; `TransferManual` → Sedekah; `Relawan` (Dasbor) → Akun; halaman di kelompok kerja → Kelola.
  Kelola tampil hanya bila ada grup selain "Milik saya" yang berbutir (jamaah biasa tidak punya). Lembar = `<dialog class="dsb-lembar">` dibuka `showModal()` dari
  tombol Kelola (`aria-haspopup="dialog"`), judul "Kelola", tombol tutup `aria-label="Tutup"`, tutup juga dengan Esc (bawaan) dan klik latar. Ikon butir memakai
  `<x-filament::icon :icon="$item->getIcon()" />` atau `svg()` yang setara (cek di vendor). Tanpa ketergantungan baru.
- **Tabel Transaksi di HP**: `->stackedOnMobile()` di `app/Filament/Resources/Transaksi/Tables/TransaksiTable.php` + CSS seperlunya agar satu data = dua baris
  (keterangan/kategori dan nominal di baris pertama; tanggal dan status/jenis di baris kedua) seperti prototipe. Nominal transaksi yang dibatalkan (`dibatalkan_at`
  tidak null, tampil saat filter "tampilkan dibatalkan") dicoret dan redup lewat kelas `dsb-batal` (`extraAttributes`/`extraCellAttributes`). Warna nominal
  hijau/merah sekarang boleh tetap (warna status redam).
- **Form PC maks 880px**: lewat CSS pada halaman buat/sunting (cek kelas pembungkus form Filament), bukan per Resource.
- `DESIGN.md` **tidak** disentuh AG (Claude menulis bagian Dasbor sesudah merge).

**Berkas wajib dibaca dulu:** prototipe di atas; `DESIGN.md` (Colors, Typography, Do's and Don'ts); `app/Providers/Filament/PengurusPanelProvider.php`;
`resources/css/filament/panel/theme.css`; `resources/css/panel-font.css`; `resources/css/app.css` baris 1–60 (font-face); `resources/js/app.js` baris 14–60 (tema situs);
`resources/views/filament/pages/dasbor/akun.blade.php`; `app/Filament/Pages/Dasbor/*.php`; tes `tests/Feature/PanelAccessTest.php`, `tests/Feature/DasborAksesTest.php`,
`tests/Feature/DasborDataDiriTest.php`, `tests/Feature/TransaksiResourceTest.php`. Sumber Filament hanya di VM: `~/test/mbp/vendor/filament/` (mis.
`filament/resources/views/livewire/sidebar.blade.php`, `filament/resources/views/livewire/topbar.blade.php`, `filament/resources/views/components/layout/base.blade.php`,
`filament/src/View/PanelsRenderHook.php`, `tables/src/Table/Concerns/CanBeStackedOnMobile.php`).

**Aturan repo:**

- Git: hanya `git add`/`git rm` + `git commit` di branch `dasbor-tema`; conventional commits; tanpa `Co-Authored-By`/`Generated with`/atribusi AI. Tanpa push, merge,
  rebase, reset, amend.
- Tes hanya di VM lewat `scripts/vm-test.sh` (skill `ag-execute`, "Tes di VM"): `--filter X` untuk PHP, tanpa argumen = suite penuh + Pint. Hasil Windows tidak dipakai.
- Tanpa dependensi baru. Teks bahasa Indonesia, salin persis dari rencana ini.
- `modern-web-guidance` dilewati (menggantung di sesi AG); review UI oleh Claude. Skill AG yang boleh: `tdd`. Folder `~/.gemini/skills/`, semua skill `antislop*`, dan
  perintah yang memuat `$` (mis. `$env:`) ditolak izin dan menghentikan run; untuk mencari teks pakai `git grep -n "pola"`.
- Tes lama yang memeriksa hal yang **sengaja diubah** rencana ini (huruf Plus Jakarta Sans di `PanelAccessTest.php:77`, "Kunjungi Situs" sebagai butir navigasi
  Filament, menu akun/pengalih bawaan) boleh disesuaikan dengan maksud yang sama (sebut berkas:baris di log). Tes akses, Data Diri, keuangan **tidak dilemahkan**.
- Aksesibilitas: target sentuh ≥44px (butir bilah, tombol lembar, pengalih ≥32px tinggi dalam kelompok 38px boleh), fokus terlihat (`outline` `emas-teks`),
  `aria-current="page"` pada butir aktif bilah bawah, `:hover` dibungkus `@media (hover: hover)`, transisi hanya warna.

## Task

### Task 1: huruf dan token dasar

- **Tujuan:** Dasbor memakai Schibsted + Atkinson, latar batu, kartu, teks, tombol, isian, lencana sesuai token; Plus Jakarta hilang.
- **Berkas:** `app/Providers/Filament/PengurusPanelProvider.php`, `resources/css/panel-font.css`, `resources/css/filament/panel/theme.css`,
  `resources/fonts/plus-jakarta-sans-*.woff2` (hapus), `tests/Feature/PanelAccessTest.php`, `tests/Feature/DasborTemaTest.php` (baru).
- **Langkah:**
  1. Tes baru `DasborTemaTest::test_dasbor_memakai_huruf_atap_sujud`: GET `/dashboard` sebagai pengurus berdata diri lengkap → HTML memuat `Atkinson Hyperlegible Next`
     dan tidak memuat `Plus Jakarta Sans`; isi `resources/css/panel-font.css` memuat `Schibsted Grotesk` dan `Atkinson Hyperlegible Next`; berkas
     `resources/fonts/plus-jakarta-sans-latin.woff2` tidak ada. `test_tema_memakai_token_batu`: isi `theme.css` memuat `--dsb-batu`, `light-dark(#ece8e1, #14151c)`,
     `:root.dark` dan tidak memuat `box-shadow` selain `none`/cincin fokus (cek kata `--lantai` tidak ada). Jalankan di VM → GAGAL.
  2. Implementasi sesuai Keputusan teknis (font, token, gaya dasar latar/kartu/teks/tombol/isian/lencana/tabel/pagination/form 880px). Sesuaikan
     `PanelAccessTest.php:77` ke `Atkinson Hyperlegible Next`.
  3. Tes yang sama di VM → LULUS; `--filter Panel` dan `--filter Dasbor` tetap hijau.
- **Kriteria selesai:** tes baru lulus; tidak ada `Plus Jakarta` di `git grep` selain `.impeccable/` dan dokumen; aset dasbor dibangun (`npm run build` di VM bila
  skrip tes memintanya) tanpa galat.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DasborTema|PanelAccess|Dasbor"`
- **Di luar cakupan:** menu samping, bilah bawah, tabel Transaksi HP.

### Task 2: menu samping, kop HP, mode tema

- **Tujuan:** menu samping berkelompok dengan kaki menu, kop HP berinisial, satu pilihan tema bersama situs.
- **Berkas:** provider, `app/Filament/Pages/Dasbor/*.php` (enam halaman, hanya `$navigationGroup`), `resources/views/filament/kerangka/{jembatan-tema,kaki-samping,kop-akun}.blade.php`
  (baru), `resources/views/components/dasbor/pengalih-tema.blade.php` (baru), `resources/views/filament/pages/dasbor/akun.blade.php` (sisip pengalih), theme.css,
  `tests/Feature/DasborTemaTest.php`, tes lama yang terdampak.
- **Langkah:**
  1. Tes: (a) pengurus Bendahara di `/dashboard` melihat label grup `Milik saya` dan `Keuangan`, kaki menu memuat nama, `Bendahara`, `data-dsb-tema="perangkat"`,
     `data-dsb-tema="light"`, `data-dsb-tema="dark"`, tautan `Kunjungi Situs` ke `url('/')` tanpa `wire:navigate` (pola tes `DasborAksesTest.php:72`), form ke URL
     logout; (b) jamaah tanpa peran melihat `Milik saya`, peran `Jamaah`, **tidak** melihat `Keuangan`; (c) HTML memuat skrip yang menulis `filament:theme:mode` dan
     membaca kunci `color-scheme`; (d) tidak ada pengalih tema bawaan Filament (`fi-theme-switcher`) dan tidak ada menu akun bawaan (`fi-user-menu`); (e) halaman Akun
     memuat `data-dsb-tema`; (f) kop memuat tautan ke `Akun::getUrl()` dengan `aria-label` berawalan `Akun:`. Jalankan → GAGAL.
  2. Implementasi sesuai Keputusan teknis + CSS menu samping/kaki/kop.
  3. Tes → LULUS; `--filter Dasbor` hijau.
- **Kriteria selesai:** tes baru lulus; tes `DasborAksesTest` dan `DasborDataDiriTest` tetap lulus (boleh disesuaikan hanya letak "Kunjungi Situs").
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DasborTema|Dasbor|PanelAccess"`
- **Di luar cakupan:** bilah bawah dan lembar Kelola.

### Task 3: bilah bawah HP dan lembar Kelola

- **Tujuan:** bilah bawah empat/lima tab dan lembar Kelola yang dibangun dari daftar menu Filament.
- **Berkas:** provider (hook `BODY_END`), `resources/views/filament/kerangka/menu-bawah.blade.php` (baru), theme.css, `tests/Feature/DasborTemaTest.php`.
- **Langkah:**
  1. Tes: (a) jamaah: bilah memuat Ringkasan, Sedekah, Riwayat, Akun (URL halaman masing-masing), tanpa `Kelola` dan tanpa `<dialog`; (b) Bendahara: ada tombol
     `Kelola` dan `<dialog` berjudul `Kelola`; **untuk setiap** grup di `filament()->getNavigation()` selain `Milik saya` (dihitung dalam tes sesudah login, pada
     panel `panel`), label dan URL tiap butirnya ada di dalam lembar (bukti menu baru otomatis ikut); (c) di `/dashboard` tab Ringkasan ber-`aria-current="page"`; di
     halaman daftar Transaksi tombol Kelola bertanda aktif; di halaman Transfer Manual tab Sedekah aktif; (d) badge Konfirmasi Donasi (bila ada data menunggu) tampil
     di butir lembar. Jalankan → GAGAL.
  2. Implementasi sesuai Keputusan teknis + CSS (bilah hanya <1024px, `padding-bottom` isi halaman agar tidak tertutup bilah, lembar `max-height: 82vh`, satu kolom
     <420px, dua kolom ≥420px).
  3. Tes → LULUS.
- **Kriteria selesai:** tes baru lulus; tidak ada daftar menu kerja yang ditulis tangan di view (cek dengan `git grep -n "Laporan Keuangan" resources/views/filament/kerangka`
  → kosong).
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter DasborTema`
- **Di luar cakupan:** isi halaman Ringkasan/Sedekah/Riwayat/Akun.

### Task 4: tabel Transaksi di HP dan nominal dibatalkan

- **Tujuan:** Transaksi tampil dua baris per data di HP; nominal transaksi dibatalkan dicoret.
- **Berkas:** `app/Filament/Resources/Transaksi/Tables/TransaksiTable.php`, theme.css, `tests/Feature/TransaksiResourceTest.php` (atau tes baru di berkas itu).
- **Langkah:**
  1. Tes: Livewire tabel daftar Transaksi `->assertSee` atribut/kelas `dsb-batal` pada baris transaksi yang dibatalkan saat filter `tampilkan_dibatalkan` aktif dan
     tidak pada baris biasa; tabel `isStackedOnMobile()` bernilai `true`. Jalankan → GAGAL.
  2. Implementasi `->stackedOnMobile()`, kelas `dsb-batal`, CSS susunan dua baris (<768px).
  3. Tes → LULUS; `--filter Transaksi` hijau.
- **Kriteria selesai:** tes baru lulus, tes Transaksi lain tidak berubah maksudnya.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter Transaksi`
- **Di luar cakupan:** tabel lain.

### Task 5: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh + Pint).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed dicatat di log.

## Log eksekusi

- Task 1: SELESAI | commit e6e46f5 | `sh scripts/vm-test.sh --filter "DasborTema|PanelAccess|Dasbor"` → Tests: 87 passed (858 assertions) | merah dulu: 2 failed (`DasborTemaTest` pada df1193e: HTML belum memuat `Atkinson Hyperlegible Next`, `theme.css` belum memuat `--dsb-batu`); penyesuaian tes lama: `tests/Feature/PanelAccessTest.php:77` ke `Atkinson Hyperlegible Next`; `git grep "Plus Jakarta"` hanya tersisa di `.impeccable/`, dokumen, dan asersi negatif tes; catatan: `scripts/vm-test.sh` tidak menjalankan `npm run build` (node host VM tidak mendukung Vite 8)
- R1: SELESAI | commit 6a733ff | `sh scripts/vm-test.sh --filter "DasborTema|PanelAccess|Dasbor"` → Tests: 88 passed (880 assertions) | merah dulu: 1 failed (`DasborTemaTest::test_tombol_sekunder_dan_tautan_abu_cocok_dengan_kelas_filament` pada 3dd1fa2: `theme.css` masih memakai `.fi-btn:not(.fi-outlined).fi-color-gray`); selector `gray` tombol sekunder dan tautan diganti ke `:not(.fi-color)` serta warna tautan utama dipindah ke `.fi-link.fi-color-primary`
- R2: SELESAI | commit 06a7145 | `sh scripts/vm-test.sh --filter "DasborTema|PanelAccess|Dasbor"` → Tests: 89 passed (896 assertions) | merah dulu: 1 failed (`DasborTemaTest::test_padding_select_dan_input_inline_menjaga_ruang_filament` pada 8897eb8: `select.fi-select-input` masih terkena `padding-inline: 12px` di `theme.css`); `padding-inline: 12px` dipisah ke `input.fi-input` dan `.fi-fo-textarea textarea`, `select.fi-select-input` diberi `padding-inline-start: 12px; padding-inline-end: 2.25rem`, serta `padding-inline-start: 0` untuk `.fi-input-has-inline-prefix`/`.fi-select-input-has-inline-prefix` dan `padding-inline-end: 0` untuk `.fi-input-has-inline-suffix`
- R3: SELESAI | commit 4c3b845 | `sh scripts/vm-test.sh --filter "DasborTema|PanelAccess|Dasbor"` → Tests: 90 passed (916 assertions) | merah dulu: 1 failed (`DasborTemaTest::test_toggle_buttons_terkelompok_lepas_dan_opsional_cocok_dengan_filament` pada a9e233b: aturan `.fi-fo-toggle-buttons label.fi-btn` masih berlaku tanpa batas ke semua `ToggleButtons`); gaya jalur transparan/kartu dibatasi pada `.fi-fo-toggle-buttons.fi-btn-group`, varian `.fi-fo-toggle-buttons:not(.fi-btn-group)` diberi pil bergaris 1.5px transparan (min 44×44px) saat tak terpilih dan `--dsb-aksi`/`--dsb-aksi-teks` saat terpilih, serta `button.fi-btn[aria-pressed]` / `[aria-pressed='true']`, fokus, hover (`@media (hover: hover)`), dan `> .fi-icon` didukung di kedua varian
- R4: SELESAI | commit f1d1e54 | `sh scripts/vm-test.sh --filter "DasborTema|PanelAccess|Dasbor"` → Tests: 93 passed (953 assertions) | merah dulu: 3 failed (`DasborTemaTest` pada 4509d3b: `.fi-badge::before` belum mengecualikan `.fi-icon-btn-badge-ctn`/`.fi-link-badge-ctn`, belum ada aturan `.fi-select-input-btn`, kontras tombol penuh `.fi-btn.fi-color-warning` mode terang `#f4f1ea` di atas `#9a6b12` = 4.15:1); perbaikan di `theme.css`: (a) `.fi-icon-btn-badge-ctn .fi-badge` dan `.fi-link-badge-ctn .fi-badge` dikecualikan dari titik `::before` dan memakai `tabular-nums`, (b) `.fi-select-input-btn` (`min-height: 44px`, ikut pengecualian `.fi-input-wrp :is(...):focus-visible`), `.fi-select-input-ctn-multiple .fi-select-input-value-ctn` (`min-height: 44px`), dan `.fi-select-input-search-ctn` berlatar `var(--dsb-isian)`, (c) tombol penuh `.fi-btn.fi-color-warning` memakai `light-dark(#82590d, #e0b65c)` dengan teks `light-dark(#f4f1ea, #1a1612)` (kontras terang 5.50:1, gelap 9.43:1) serta hover `light-dark(#6f4b09, #e9c577)`
- Task 2: SELESAI | commit b9966df | `sh scripts/vm-test.sh --filter "DasborTema|Dasbor|PanelAccess"` → Tests: 98 passed (1004 assertions) | merah dulu: 5 failed (`DasborTemaTest` pada bb55a8d: grup `Milik saya` belum ada, `fi-theme-switcher` masih tampil, halaman Akun belum memuat `data-dsb-tema`, kop belum memuat tautan ke `Akun`); penyesuaian tes lama: tidak perlu (`DasborAksesTest`, `DasborDataDiriTest`, dan `PanelAccessTest` tetap hijau tanpa diubah)
- R5: SELESAI | commit 054edd1 | `sh scripts/vm-test.sh --filter "DasborTema|Dasbor|PanelAccess"` → Tests: 99 passed (1013 assertions) | merah dulu: 1 failed (`DasborTemaTest::test_skrip_head_mengosongkan_kelompok_menu_terlipat` pada c69b217: Head belum memuat skrip `HEAD_START` yang mereset `filament:sidebar:collapsed_groups`); `resources/views/filament/kerangka/jembatan-tema.blade.php` menambahkan `localStorage.setItem('filament:sidebar:collapsed_groups', '[]')` di dalam blok `try` sebelum skrip sidebar dan Alpine berjalan
- R6: SELESAI | commit b7c173d | `sh scripts/vm-test.sh --filter "DasborTema|Dasbor|PanelAccess"` → Tests: 102 passed (1039 assertions) | merah dulu: 3 failed (`DasborTemaTest` pada 59cc54d: belum ada aturan `.fi-link.fi-color-info`, `theme.css` masih memakai `.fi-topbar-end:empty`, belum ada `.fi-body { --topbar-height: 0px; }` di `@media (min-width: 1024px)`); perbaikan di `resources/css/filament/panel/theme.css`: (a) `.fi-link.fi-color-info` dan `.fi-link.fi-color-info > .fi-icon` memakai `var(--dsb-emas-teks)`, (b) `.fi-topbar-end:empty` diganti ke `.fi-topbar-end:not(:has(*))`, (c) `.fi-body { --topbar-height: 0px; }` ditambahkan di dalam `@media (min-width: 1024px)`
- Task 3: SELESAI | commit 5873f82 | `sh scripts/vm-test.sh --filter DasborTema` → Tests: 22 passed (305 assertions) | merah dulu: 5 failed (`DasborTemaTest` pada 1b12952 / tes 2f9ba6b: `.dsb-bilah` belum tampil dan `dialog.dsb-lembar` belum ada di `theme.css`); regresi `sh scripts/vm-test.sh --filter Dasbor` → Tests: 100 passed (1102 assertions); `git grep -n "Laporan Keuangan" resources/views/filament/kerangka` kosong
- R7: SELESAI | commit 264e32d | `sh scripts/vm-test.sh --filter DasborTema` → Tests: 23 passed (313 assertions) | merah dulu: 1 failed (`DasborTemaTest::test_z_index_bilah_bawah_di_bawah_panel_mengambang_filament` pada 59ee9f7: `z-index` `.dsb-bilah` masih `25`, tidak `< 20`); `z-index` `.dsb-bilah` di `resources/css/filament/panel/theme.css` diturunkan ke `15`
- R8: SELESAI | commit d1374c4 | `sh scripts/vm-test.sh --filter DasborTema` → Tests: 24 passed (322 assertions) | merah dulu: 1 failed (`DasborTemaTest::test_overscroll_behavior_contain_pada_wadah_gulir_lembar_kelola` pada e3b0a44: `dialog.dsb-lembar` masih menyetel `overscroll-behavior: contain`); `overscroll-behavior: contain` di `resources/css/filament/panel/theme.css` dipindahkan dari `dialog.dsb-lembar` ke `.dsb-lembar-daftar`
- Task 4: SELESAI | commit 7a7f31a | `sh scripts/vm-test.sh --filter Transaksi` → Tests: 45 passed (802 assertions) | merah dulu: 1 failed (`TransaksiResourceTest::test_tabel_transaksi_bertumpuk_di_hp_dan_nominal_dibatalkan_berkelas_dsb_batal` pada 8b7de00: HTML tabel belum memuat `fi-ta-table-stacked-on-mobile`); `TransaksiTable.php` menambah `->stackedOnMobile()`, `extraAttributes(['class' => 'dsb-tabel-transaksi'], merge: true)`, dan kelas `dsb-batal` pada kolom `nominal` saat `$record->isDibatalkan()` (4f73fb6); `theme.css` menambah gaya tanggal (`tabular-nums`), nominal (Schibsted 800 tanpa `tabular-nums`), `.dsb-batal` (redup + coret), dan susunan grid dua baris `<768px` (4f73fb6, perbaikan selector nested `:has()` pada 7a7f31a); regresi `sh scripts/vm-test.sh --filter DasborTema` pada 4f73fb6 → Tests: 24 passed (322 assertions)
- R9: SELESAI | commit 87d43c9 | `sh scripts/vm-test.sh --filter Transaksi` → Tests: 46 passed (815 assertions) | merah dulu: 1 failed (`TransaksiResourceTest::test_sel_aksi_hp_transaksi_tidak_menumpuk_margin_negatif_pada_td` pada 30652d4: aturan sel aksi `td` masih menuliskan `margin-block: -8px` dan `margin-inline-end: -8px`); `margin-block: -8px` dan `margin-inline-end: -8px` dihapus dari aturan sel aksi satu tombol `ActionGroup` di `resources/css/filament/panel/theme.css` serta `align-self: end` diganti ke `align-self: center`; regresi `sh scripts/vm-test.sh --filter DasborTema` pada 87d43c9 → Tests: 24 passed (322 assertions)
- Task 5: SELESAI | commit 0be7bbf | `sh scripts/vm-test.sh` → Tests: 1099 passed (15438 assertions), JS: 83 passed (0 failed), Pint: PASS 346 files | tanpa perubahan kode; verifikasi suite penuh dan Pint pada HEAD `0be7bbf` lulus 0 failed dan Pint bersih
- R10: SELESAI | commit 244ed9b | `sh scripts/vm-test.sh --filter DasborTema` → Tests: 25 passed (338 assertions); `sh scripts/vm-test.sh` → Tests: 1100 passed (15454 assertions), JS: 83 passed (0 failed), Pint: PASS 346 files | merah dulu: 1 failed (`DasborTemaTest::test_label_tombol_form_buat_rekaman_memakai_bahasa_dasbor` pada c160f83: HTML masih memuat `Buat &amp; buat lainnya`); override terjemahan dibuat di `lang/vendor/filament-panels/id/resources/pages/create-record.php` (`form.actions.create.label` → `Simpan`, `form.actions.create_another.label` → `Simpan dan catat lagi`, `cancel.label` tetap `Batal` dari vendor); catatan: `TransaksiResource` hanya punya halaman `index` tanpa halaman `create`, sehingga tes memverifikasi halaman `CreateRecord` yang ada (`CreateDana` di grup Keuangan dan `CreateKegiatan` di grup Konten) untuk membuktikan override berlaku seluruh panel
- Di luar cakupan terlihat: app/Filament/Resources/Transaksi/Pages/ListTransaksi.php:21-101 memakai modal Action tanpa halaman CreateRecord dan tanpa modalSubmitActionLabel (tombol kirim memakai bawaan Filament "Kirim", tidak disentuh karena R10 hanya override halaman CreateRecord lewat terjemahan panel)
- R11: SELESAI | commit a7283c5 | `sh scripts/vm-test.sh --filter DasborTema` → Tests: 27 passed (654 assertions); `sh scripts/vm-test.sh` → Tests: 1102 passed (15770 assertions), JS: 83 passed (0 failed), Pint: PASS 346 files | merah dulu: 2 failed (`DasborTemaTest` pada a6c09a9: 13 aturan masih memakai warna literal di luar `:root` dan kelas mati `.dsb-angka`/`.dsb-rupiah` masih ada); di `resources/css/filament/panel/theme.css`: tambah token `--dsb-tinta-di-emas`, `--dsb-alas-logo`, `--dsb-aksi-hover`, `--dsb-kuning-aksi`, `--dsb-kuning-hover`, `--dsb-merah-hover`, `--dsb-tirai` di `:root` (nilai warna tetap), alihkan 6 warna tombol/ikon `light-dark(#f4f1ea, #1a1612)` ke `var(--dsb-aksi-teks)` dan seluruh warna literal lain ke token baru, serta hapus kelas mati `.dsb-angka` dan `.dsb-rupiah`; tidak ada tes CSS lama yang gagal
- R12: SELESAI | commit df4defa | `sh scripts/vm-test.sh --filter DasborTema` → Tests: 30 passed (725 assertions); `sh scripts/vm-test.sh` → Tests: 1105 passed (15841 assertions), JS: 83 passed (0 failed), Pint: PASS 346 files | merah dulu: 3 failed (`DasborTemaTest` pada 7dff9f3: `User::inisial()` belum ada, konstanta `PengurusPanelProvider::GRUP_MILIK_SAYA` belum ada, label `Htmlable` di lembar Kelola merender `onerror="alert(1)"`); implementasi: (a) tambah `User::inisial(): string` di `app/Models/User.php` dan pakai di `kaki-samping.blade.php` serta `kop-akun.blade.php` (hapus duplikasi `preg_split` dan import `Str` tak terpakai); (b) tambah `PengurusPanelProvider::GRUP_MILIK_SAYA = 'Milik saya'` dan rujuk di provider, 6 halaman `app/Filament/Pages/Dasbor/*.php`, dan `menu-bawah.blade.php`; (c) di lembar Kelola `menu-bawah.blade.php`, `$itemLabel` dan `$itemBadge` melewati `$normalisasiTeks` sehingga selalu ter-escape

## Review

- R1 (Penting): Selector tombol sekunder `.fi-btn:not(.fi-outlined).fi-color-gray:not(label):not([aria-pressed])` (`resources/css/filament/panel/theme.css:253,261,312`) dan tautan abu `.fi-link.fi-color-gray` (`resources/css/filament/panel/theme.css:342`) tidak pernah cocok pada komponen Filament 5 berwarna `gray`. Di Filament 5, `ButtonComponent` (`vendor/filament/support/src/View/Components/ButtonComponent.php:12`) dan `LinkComponent` (`LinkComponent.php:10`) mengimplementasikan `HasDefaultGrayColor`, sehingga `ColorManager::getComponentClasses()` (`vendor/filament/support/src/Colors/ColorManager.php:127-129`) mengembalikan array kosong (tanpa `.fi-color` dan tanpa `.fi-color-gray`). Akibatnya, karena `.fi-btn` (`theme.css:230`) menulis `box-shadow: none` yang menghapus `ring-1` bawaan Filament, seluruh tombol sekunder `color="gray"` (`Batal`, `Simpan dan buat lagi`, paginasi Sebelumnya/Berikutnya, `Transfer`/`Pindah Dana`/`Saldo Awal` di `ListTransaksi.php`) tampil sebagai pil putih/transparan tanpa garis tepi — meleset dari spek ("Sekunder: pil bergaris 1.5px warna teks 55%, tanpa isian") — dan tautan `color="gray"` (seperti aksi `Bukti` di `TransaksiTable.php:203`) tampil berwarna `--dsb-emas-teks` alih-alih `--dsb-teks` → ganti target `gray` pada tombol dan tautan agar memakai `:not(.fi-color)` (`.fi-btn:not(.fi-outlined):not(.fi-color):not(label):not([aria-pressed])` beserta `> .fi-icon` dan `:hover`; serta `.fi-link:not(.fi-color)` dan `.fi-link:not(.fi-color) > .fi-icon`, dengan `.fi-link.fi-color-primary` memegang `var(--dsb-emas-teks)`) | status: selesai
- R2 (Penting): Aturan unlayered `padding-inline: 12px` pada `select.fi-select-input` (`resources/css/filament/panel/theme.css:512-520`) menimpa `@layer components` `pe-8` (`2rem`) milik Filament (`vendor/filament/support/resources/css/components/input/select.css:1-14`), sehingga ruang panah dropdown `1.5em` di sisi kanan (`right: 0.5rem`) menyempit menjadi `12px` dan teks opsi bertabrakan dengan ikon panah pada semua `<select>` bawaan (pemilih "Per halaman" paginasi, filter tabel, dan `Select` non-searchable seperti `Arah` di `TransaksiForm.php:73` dan `Ba'da sholat` di `KegiatanForm.php:168`). Aturan yang sama juga menimpa `ps-0` pada `input.fi-input.fi-input-has-inline-prefix` (kolom cari tabel) dan `.fi-select-input-has-inline-prefix` → beri `select.fi-select-input` `padding-inline-start: 12px; padding-inline-end: 2.25rem;` (setara/lebih lega dari `pe-8`), serta pertahankan `padding-inline-start: 0` untuk `.fi-input-has-inline-prefix`/`.fi-select-input-has-inline-prefix` dan `padding-inline-end: 0` untuk `.fi-input-has-inline-suffix` | status: selesai
- R3 (Penting): Aturan `.fi-fo-toggle-buttons label.fi-btn` dan `.fi-fo-toggle-buttons input:checked + label.fi-btn` (`resources/css/filament/panel/theme.css:564-584`) berlaku untuk semua `ToggleButtons`, bukan hanya yang berkelompok (`.fi-btn-group`). Di `app/Filament/Resources/Kegiatan/Schemas/KegiatanForm.php`, empat dari lima `ToggleButtons` (`mode_waktu`, `hari`, `mode_pekan`, `pekan`) memakai `->inline()` tanpa `->grouped()` sehingga duduk langsung di atas permukaan kartu (`--dsb-kartu`) tanpa jalur `--dsb-batu-2`: pilihan tak terpilih tampil transparan tanpa garis tepi (karena `ring-1` terhapus oleh `.fi-btn { box-shadow: none }`), sedangkan pilihan terpilih berlatar `var(--dsb-kartu)` yang sama persis dengan kartu di belakangnya dan hanya bergaris 1px `rgb(16 33 58 / 0.1)`, membuat status aktif dan nonaktif hampir tidak dapat dibedakan; selain itu varian opsional `<button aria-pressed="true|false" class="fi-btn">` (`vendor/filament/forms/src/Components/ToggleButtons.php:242,331`) belum ditangani → batasi gaya jalur terkelompok (latar transparan/kartu) pada `.fi-fo-toggle-buttons.fi-btn-group`, beri `.fi-fo-toggle-buttons:not(.fi-btn-group)` pil bergaris saat tak terpilih dan latar/teks kontras saat terpilih (mis. `--dsb-aksi`/`--dsb-aksi-teks` atau `--dsb-batu-2` + garis `--dsb-emas-teks`), serta dukung `button.fi-btn[aria-pressed]` / `[aria-pressed="true"]` di kedua varian | status: selesai
- R4 (Kecil, dari reviewer Task 1): (a) `.fi-badge::before` titik 8px jangan muncul di `.fi-icon-btn-badge-ctn .fi-badge` dan `.fi-link-badge-ctn .fi-badge` (lencana angka); (b) `.fi-select-input-btn` (Select searchable) tinggi ≥44px seperti isian lain, masuk pengecualian `:focus-visible` agar hanya satu cincin fokus, dan `.fi-select-input-search-ctn` berlatar `--dsb-kartu`/`--dsb-isian` bukan putih; (c) tombol penuh `.fi-btn.fi-color-warning` mode terang: pakai teks gelap `#1a1612` di atas kuning yang lebih terang, atau kuning lebih gelap, sampai kontras ≥4,5:1 → perbaiki di `theme.css` | status: selesai
- R5 (Penting): `PengurusPanelProvider::panel()` (`app/Providers/Filament/PengurusPanelProvider.php:49`) menyetel `->collapsibleNavigationGroups(false)` (sebelumnya bawaan Filament `true`). Di Filament 5, menonaktifkan lipat kelompok menghapus handler klik dan tombol panah di `vendor/filament/filament/resources/views/components/sidebar/group.blade.php:40,57`, tetapi **tidak** menonaktifkan pembacaan status terlipat: `sidebar/group.blade.php:174` tetap mengevaluasi `x-show="! $store.sidebar.groupIsCollapsed(label)"` dan skrip di `vendor/filament/filament/resources/views/livewire/sidebar.blade.php:151-182` tetap membaca `localStorage['filament:sidebar:collapsed_groups']` lalu memberi `display: none` pada `.fi-sidebar-group-items`. Akibatnya, pengurus lama yang sebelumnya pernah melipat kelompok menu (`Keuangan`, `Donasi`, `Konten`, `Jamaah`, `Relawan`) akan kehilangan seluruh butir kelompok tersebut di menu samping PC tanpa ada tombol untuk membukanya kembali → kosongkan `localStorage.setItem('filament:sidebar:collapsed_groups', '[]')` (di dalam `try`) pada `resources/views/filament/kerangka/jembatan-tema.blade.php` sebelum skrip sidebar dan Alpine berjalan, lalu pastikan skrip `HEAD_START` memuat reset kunci itu di `tests/Feature/DasborTemaTest.php` | status: selesai
- R6 (Kecil, dari reviewer R1 dan Task 2): (a) `.fi-link.fi-color-info` ikut `var(--dsb-emas-teks)` seperti `.fi-link.fi-color-primary` (contoh `SumbanganRelawanTable.php:108`), jangan jatuh ke biru bawaan; (b) `.fi-topbar-end:empty` tidak pernah cocok (spasi di vendor topbar) → pakai `.fi-topbar-end:not(:has(*))`; (c) di `@media (min-width: 1024px)` setel `.fi-body { --topbar-height: 0px; }` karena topbar disembunyikan → perbaiki di `theme.css` | status: selesai
- R7 (Penting): `.dsb-bilah` (`resources/css/filament/panel/theme.css:1321`) memakai `z-index: 25`, lebih tinggi daripada seluruh panel mengambang (`z-20`) bawaan Filament 5: `.fi-dropdown-panel` (`vendor/filament/support/resources/css/components/dropdown/index.css:6` — filter tabel, menu aksi baris/kepala, dan daftar opsi `Select` searchable di `select.css:100`), `.fi-ta-filters-before-content-ctn`/`.fi-ta-filters-after-content-ctn` (`vendor/filament/tables/resources/css/container.css:225`), `.fi-fo-date-time-picker-panel` (`vendor/filament/forms/resources/css/components/date-time-picker.css:33`), dan `.fi-fo-color-picker-panel` (`color-picker.css:22`). Karena pembungkus halaman (`.fi-layout`, `.fi-main-ctn`, `.fi-main`, `.fi-dropdown`) tidak membuat stacking context ber-`z-index` dan Floating UI tidak memperhitungkan tinggi bilah bawah 72px, panel `z-20` yang turun ke 72px terbawah layar HP (<1024px) tertutup `.dsb-bilah` sehingga opsi, tanggal, atau tombol bawahnya tidak terlihat dan tidak bisa diketuk → turunkan `z-index` `.dsb-bilah` di `resources/css/filament/panel/theme.css:1321` ke `15` (di atas elemen dalam halaman `z-1`–`z-5`, di bawah dropdown/datepicker/filter `z-20`, topbar `z-30`, modal `z-40`/`z-50`, dan notifikasi `z-50`; `dialog.dsb-lembar` tetap di top layer via `showModal()`), lalu pastikan aturan `z-index` `.dsb-bilah` (< 20) diuji di `tests/Feature/DasborTemaTest.php` | status: selesai
- R8 (Kecil, dari reviewer Task 3): pindahkan `overscroll-behavior: contain` dari `dialog.dsb-lembar` ke `.dsb-lembar-daftar` (wadah gulir) di `theme.css` | status: selesai
- R9 (Penting): Aturan sel aksi satu tombol `ActionGroup` pada baris Transaksi HP (`resources/css/filament/panel/theme.css:1021-1029`) menuliskan `margin-block: -8px; margin-inline-end: -8px;` pada `<td>` (`grid-column: 3; grid-row: 2; align-self: end;`), padahal tombol pemicu `ActionGroup` (`vendor/filament/actions/src/ActionGroup.php:134,703-717`) adalah `.fi-icon-btn` yang di Filament 5 (`vendor/filament/support/resources/css/components/icon-button.css:2`) **sudah** membawa `-m-2` (`margin: -8px` di keempat sisi) dan tidak direset di `theme.css:376-383` (`min-width: 44px; min-height: 44px;`). Akibat margin negatif ganda (`-16px`), pada setiap baris aktif tanpa `Bukti` (baris paling umum di HP untuk Staf Keuangan/Bendahara): (a) kotak tata letak `<td>` menyusut dari `28×28px` (`44 − 16`) menjadi `12px` tinggi lalu menempel bawah baris 2 (`28px`), menggeser pusat ikon tiga titik **8px lebih rendah** dari pusat tanggal dan lencana `Masuk`/`Keluar`; (b) tepi bawah tombol `44×44px` menonjol `16px` di bawah baris 2, melewati `padding-bottom: 14px` pada `tr.fi-ta-row` (`theme.css:886`) sebesar 2px (7px bersama cincin `:focus-visible` `3px + 2px` di `theme.css:62-65`) sehingga menabrak pembatas baris berikutnya dan terpotong/memicu gulir pada baris terakhir di dalam `.fi-ta-content-ctn` (`overflow-x: auto`, `vendor/filament/tables/resources/css/content.css:19`); (c) tepi kanan tombol menonjol `16px` menyentuh tepi luar `tr` (`padding-inline-end: 16px`), sehingga cincin `:focus-visible` meluber 5px ke luar kanan dan terpotong → hapus `margin-block: -8px;` dan `margin-inline-end: -8px;` dari aturan `resources/css/filament/panel/theme.css:1021-1029` (dan pakai `align-self: center;` agar tombol `28×28px` tetap sejajar tengah di baris 2 dengan ruang `6px` bawah dan `8px` kanan untuk cincin fokus), lalu uji di `tests/Feature/TransaksiResourceTest.php` bahwa aturan sel aksi HP tidak menumpuk margin negatif di `<td>` | status: selesai
- R10 (Penting, review spek Claude): E25 no. 10 meminta tombol form buat "Simpan · Simpan dan catat lagi · Batal"; sekarang masih label bawaan Filament ("Buat", "Buat & buat lainnya"). Ubah label aksi halaman buat-rekaman untuk **seluruh** panel lewat override terjemahan Laravel `lang/vendor/<paket>/id/...` (cari kunci persis di `~/test/mbp/vendor/filament/filament/resources/lang/id/` di VM, mis. `resources/pages/create-record.php` → label aksi `create` dan `create_another`), bukan per Resource. Tes: halaman buat Transaksi memuat `Simpan`, `Simpan dan catat lagi`, `Batal` dan tidak memuat `Buat &amp; buat lainnya` / `Buat & buat lainnya` | status: selesai
- R11 (Penting, review standar Claude): `theme.css` memakai warna di luar token `--dsb-` (`light-dark(#f4f1ea, #1a1612)` ditulis ulang ~6x padahal = `--dsb-aksi-teks`; hover `#343740/#e4c9a0`, `#8f2922/#f5b4ad`, `#6f4b09/#e9c577`; `#82590d/#e0b65c`; `#fbfaf7`; `#1a1612`; `rgb(10 10 14 / 0.45)`). Pakai token yang ada atau tambah token `--dsb-*` bernama (mis. `--dsb-aksi-hover`, `--dsb-merah-hover`, `--dsb-kuning-hover`, `--dsb-tirai`) di blok `:root`, lalu rujuk token itu; nilai warna tidak berubah. Hapus kelas mati `.dsb-angka` dan `.dsb-rupiah` (tidak dipakai di mana pun). Sesuaikan tes CSS yang terdampak | status: selesai
- R12 (Kecil, review standar + keamanan Claude): (a) logika inisial yang disalin di `kaki-samping.blade.php` dan `kop-akun.blade.php` → satu metode `User::inisial(): string` (+ tes kecil), dipakai kedua view; (b) string `'Milik saya'` (6 halaman Dasbor, provider, `menu-bawah.blade.php`) → satu konstanta publik `PengurusPanelProvider::GRUP_MILIK_SAYA`, dirujuk semua tempat; (c) di lembar Kelola `menu-bawah.blade.php`, label dan badge butir lewat `$normalisasiTeks` yang sama dengan tab (selalu di-escape walau suatu saat `Htmlable`) | status: selesai

Dibiarkan (dicatat Claude, bukan butir R): selector CSS tabel Transaksi HP panjang dan bergantung pada struktur HTML Filament (cek ulang saat Filament naik versi);
sekitar separuh `DasborTemaTest` hanya membaca isi `theme.css`; `onclick` inline di pengalih tema (repo tanpa CSP); label bilah bawah 12px dan label kelompok menu
0.8rem (mengikuti prototipe dan bilah publik, di bawah "teks terkecil 14px" E25 no. 4); peran di kaki menu hanya peran pertama; form Transaksi berupa modal di
`ListTransaksi.php` dengan tombol kirim bawaan "Kirim" (R10 hanya halaman CreateRecord); modal `CreateAction`/`createOptionForm` lain belum ada di repo.

## Hasil

- AG: Task 1–5 + R1–R12 (reviewer AG menyetujui semua). Review Claude: keamanan tanpa temuan High/Medium (catatan Low → R12c); spek → R10; standar → R11, R12.
- VM (Claude, SHA cocok `203b1de`): `sh scripts/vm-test.sh` → 1105 passed (15841 assertions), Pint PASS 346 berkas.
- R13 (Penting, cek tampilan Claude di deploy uji `91ca5a9`, Camoufox 1440 dan 390): (a) **pencarian global Filament hilang di PC** karena topbar disembunyikan ≥1024px (Resource dengan `$recordTitleAttribute` seperti Jamaah, Kabar, Dana bisa dicari lewat kotak "Cari" di topbar). Pulihkan di PC tanpa memunculkan topbar lagi: tampilkan komponen pencarian global yang sama di atas menu samping (mis. render hook `PanelsRenderHook::SIDEBAR_NAV_START` dengan komponen Livewire pencarian global Filament; cek nama kelas/komponen di `~/test/mbp/vendor/filament/filament/resources/views/livewire/topbar.blade.php` dan `src/Livewire/GlobalSearch.php` di VM), selebar menu, tinggi isian 44px gaya `--dsb-isian`. Jangan tampil dua kali di satu lebar layar. (b) **kop HP sesak**: logo + "Masjid Bukit Palma" (patah 3 baris) + kotak Cari + inisial. Di <1024px, bila kotak pencarian global ada, sembunyikan teks nama (logo tetap, `aria-label`/teks sr-only tetap ada) sehingga kop satu baris: logo · Cari (mengisi sisa) · inisial; bila tidak ada pencarian (jamaah), kop tetap logo + nama + inisial. (c) `User::inisial()` mengambil huruf dari kata pertama yang diawali tanda baca: "(Contoh) Ahmad Fauzi" → "(A". Abaikan karakter bukan huruf/angka saat mengambil inisial (hasil "CA"), tambah kasus di tes. (d) Di tabel Transaksi, lencana angka "0" tampil di atas ikon Saring padahal tidak ada filter aktif (PC dan HP): lencana angka filter hanya tampil bila nilainya > 0 (cek apakah ini akibat CSS tema, mis. aturan R4 untuk `.fi-icon-btn-badge-ctn`, atau perilaku bawaan; bila bawaan Filament menampilkan 0 karena filter `tampilkan_dibatalkan` dihitung aktif, sembunyikan lencana bernilai 0 lewat CSS/konfigurasi yang aman). (e) Di HP (<768px) wadah tabel Transaksi punya ruang kosong ±60px di atas baris Cari/Saring (bilah alat kepala tabel). Hilangkan ruang kosong itu tanpa mengubah PC | status: terbuka

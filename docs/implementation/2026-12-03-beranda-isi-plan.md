# Isi Beranda: pintasan, Sedekah ringkas, pemateri, kabar berfoto — rencana

- **Branch:** `beranda-isi` (dibuat Claude dari `main` `f1267e1`)
- **Status:** selesai (suite VM `fb3c5a9`: JS 28, PHP 992, Pint bersih; deploy uji `fb3c5a9`)
- **Keputusan sumber:** spek `docs/superpowers/specs/2026-11-30-publik-dasbor-redesain-design.md` baris **E15** (grilling
  2026-12-03, prototipe `.impeccable/mocks/decision/atap-sujud-v14.html?sedekah=a`, varian pintasan B).

## Konteks untuk AG

Pemilik menilai bagian bawah Beranda terlalu polos dan pita Sedekah terlalu banyak info. Keputusan:

1. **Pintasan (HP saja, <720px):** satu baris 4 tombol ikon bulat tepat di bawah garis atap, sebelum Kegiatan: Keuangan · Galeri ·
   Profil · Kontak. Disembunyikan di ≥720px (desktop punya menu atas).
2. **Lainnya** (popover `#lainnya` di `resources/views/layouts/app.blade.php`, dipakai bilah HP dan menu atas desktop) tinggal 3
   tautan: **Kabar · Donatur · Struktur**, ditambah blok Mode gelap yang sudah ada (tidak diubah). Keuangan, Galeri, Profil,
   Kontak, Privasi keluar dari Lainnya.
3. **Penutup** (`<footer>` di layout yang sama, `nav aria-label="Tautan penutup"`): urutan **Keuangan · Galeri · Profil ·
   Struktur · Kontak · Privasi**.
4. **Kegiatan terdekat:** baris meta menampilkan **pemateri** dalam `<span class="pemateri">` (tebal); **tempat tidak tampil bila
   kosong atau sama dengan `config('masjid.nama')`** (bandingkan setelah `trim`, tanpa beda huruf besar-kecil); tempat lain tetap
   tampil. Bila `tema` terisi, judul menjadi `"{judul}: {tema}"`.
5. **Kabar terbaru:** bila kabar **pertama** punya `gambar`, ia tampil sebagai sorotan: `<a class="sorotan">` berisi
   `<img src="{{ route('kabar.gambar', $kabar) }}" alt="" loading="lazy">`, tanggal (`<span class="meta">`), lalu `<h3>` judul. Kabar
   lain (dan kabar pertama tanpa gambar) tetap baris `.baris` seperti sekarang.
6. **Pita Sedekah:** saldo kas **dihapus dari Beranda** (computed `kas()` dan markup `.bukti`/`.kas`, termasuk teks "Laporan
   keuangan tampil sesudah Tutup Buku pertama."). Judul tetap `Sedekah`. Bila ada Kampanye: gambar Kampanye (bila `gambar` terisi,
   `route('donasi.kampanye.gambar', $kampanye)`, `class="kampanye-gambar"`, alt `""`), `<h3>` judul Kampanye, progressbar yang
   sudah ada, lalu baris angka **singkat**: `Rp159,1 jt dari Rp450 jt · 212 jamaah` (bagian `· N jamaah` hanya bila N > 0;
   akhiran ` · Target tercapai` tetap bila tercapai). Tautan "Donasi" di kepala kampanye **dihapus**. Tombol menjadi
   **"Sedekah sekarang"** (tujuan tetap `Sedekah::getUrl()`). Di bawahnya `<p class="catatan">`: `Lewat QRIS.` dan, untuk tamu
   (`@guest`), ditambah ` Masuk dengan akun Google dulu.`
7. **N jamaah** = `DaftarDonatur::ringkasan(PeriodeDonatur::Semua, $kini)['donatur']` (jamaah unik dengan Sedekah QRIS lunas, sama
   dengan halaman Donatur).
8. **Halaman Keuangan** (`resources/views/pages/⚡keuangan.blade.php`): tepat sesudah kalimat pembuka "Ringkasan keuangan … berdasarkan
   bulan yang sudah Tutup Buku." tambahkan kalimat: `Angka bulan yang sudah Tutup Buku dikunci dan tidak berubah lagi; koreksi
   dicatat di bulan berikutnya.`

Format angka singkat (fungsi baru `Rupiah::singkat(int $nominal): string` di `app/Support/Rupiah.php`):

| Nominal | Hasil |
|---|---|
| < 1.000.000 | sama dengan `Rupiah::format` (mis. `Rp950.000`) |
| 1.000.000 – < 1.000.000.000 | juta, satu desimal dibulatkan ke bawah, koma desimal, `,0` dibuang: `Rp1 jt`, `Rp159,1 jt`, `Rp450 jt` |
| ≥ 1.000.000.000 | miliar dengan aturan yang sama: `Rp1 M`, `Rp1,2 M` |

Contoh tes: 159_073_030 (159,07 jt) → `Rp159 jt` (dibulatkan ke bawah ke 159,0, lalu `,0` dibuang); 159_190_000 → `Rp159,1 jt`. 450_000_000 → `Rp450 jt`. 1_250_000_000 → `Rp1,2 M`. 999_999 → `Rp999.999`.
Dibulatkan ke bawah supaya angka tidak pernah terlihat lebih besar dari aslinya.

Ikon pintasan (SVG `viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
stroke-linejoin="round" aria-hidden="true"`, salin persis):

- Keuangan: `<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>`
- Galeri: `<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-5-5-9 8"/>`
- Profil: `<path d="M3 20h18"/><path d="M5 20V10c3 0 5-4 7-6 2 2 4 6 7 6v10"/><path d="M10 20v-4a2 2 0 0 1 4 0v4"/>`
- Kontak: `<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9.5h8M8 12.5h5"/>`

CSS (di `resources/css/app.css`, dekat aturan Beranda bagian bawah; nilai dari prototipe):

- `.pintas`: `display: none`; di `@media (max-width: 719px)`: `display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px;
  order: 0; padding-block: 20px 4px`. Tautan: kolom (ikon di atas label), `gap: 6px`, `font: 700 0.78rem var(--font-judul)`,
  `color: var(--color-teks)`, tanpa garis bawah, `min-height: 44px`. Lingkaran ikon `span.ikon`: `52px × 52px`, `border: 1px solid
  var(--color-garis)`, `border-radius: 50%`, ikon `22px` berwarna `var(--color-emas-teks)`. Hover: latar lingkaran
  `color-mix(in srgb, var(--color-teks) 6%, transparent)`.
- `.baris-meta .pemateri`: `color: var(--color-teks); font-weight: 700`.
- `.sorotan`: `display: block; padding-block: 4px 14px`, tanpa garis bawah; `img`: `display: block; width: 100%; height: auto;
  aspect-ratio: 16 / 9; object-fit: cover; object-position: 50% 25%; border-radius: 16px; background: var(--color-batu-2)`;
  `.meta`: `display: block; margin-top: 10px; font-size: 0.8rem; color: var(--color-redup)`; `h3`: `font: 700 1.1rem/1.3
  var(--font-judul); margin-top: 2px; text-wrap: balance`; hover: garis bawah `h3`. `.sorotan + .baris`: `border-top: 1px solid
  var(--color-garis)`. Di `@media (min-width: 720px)`: grid `minmax(0, 260px) 1fr`, `gap: 20px`, `align-items: center`; `img`
  `aspect-ratio: 4 / 3; grid-row: span 2`; `.meta` `margin-top: 0; align-self: end`; `h3` `align-self: start; font-size: 1.2rem`.
- `.sedekah .kampanye-gambar`: `display: block; width: 100%; height: auto; aspect-ratio: 2 / 1; object-fit: cover; object-position:
  50% 30%; border-radius: 12px; margin-bottom: 12px; background: var(--color-batu-2)`.
- `.sedekah .kampanye`: tanpa `border-top`/`padding-top` lagi (blok kas di atasnya sudah tidak ada); `margin-top: 4px`.
- Hapus aturan yang tidak dipakai lagi: `.sedekah .bukti`, `.sedekah .kas`, `.sedekah .kas b`, `.sedekah .kas a`,
  `.sedekah .kas a::after`, `.sedekah .kampanye-kepala` (+ `h3`/`a` di dalamnya; ganti dengan `.sedekah .kampanye h3 { font-size:
  0.95rem; font-weight: 700; color: var(--pita-teks); overflow-wrap: anywhere; }`).

Berkas wajib dibaca dulu: `resources/views/pages/⚡beranda.blade.php`, `resources/views/layouts/app.blade.php` (penutup, bilah,
`#lainnya`), `resources/css/app.css` (bagian `/* Beranda Atap Sujud bagian bawah */`, `.sedekah`, `.lainnya`),
`app/Support/Rupiah.php`, `app/Support/Qris/DaftarDonatur.php` (`ringkasan`), `app/Models/Kampanye.php`, `app/Models/Kabar.php`
(`untukBeranda`), `tests/Feature/BerandaTest.php`, `tests/Feature/PublicPagesTest.php`, prototipe di atas (lokal, gitignored).

**Aturan repo:**

- Git: hanya `git add` + `git commit` di branch `beranda-isi`; conventional commits; tanpa `Co-Authored-By`/`Generated
  with`/atribusi AI. Tanpa push, merge, rebase, reset, amend.
- Tes hanya di VM lewat `scripts/vm-test.sh` (skill `ag-execute`, "Tes di VM"): `--filter X` untuk PHP, tanpa argumen = suite penuh.
- Tanpa dependensi baru, tanpa migrasi. Teks antarmuka bahasa Indonesia persis seperti di rencana.
- Tes lama yang memeriksa saldo kas, "sudah Tutup Buku", "Sedekah lewat QRIS", "Perlu masuk dengan akun Google", tautan
  "Donasi" di kampanye Beranda, atau isi Lainnya/penutup **boleh diubah atau dihapus** karena perilakunya sengaja berubah (sebut
  berkas:nama tes di log). Tes lain tidak dilemahkan.
- Skill AG: `C:\Users\Kevin Kresna\.gemini\config\skills\better-accessibility\SKILL.md` bila perlu. Folder `~/.gemini/skills/`,
  semua skill `antislop*`, `modern-web-guidance`, dan perintah yang memuat `$` (mis. `$env:`, `-CaseSensitive:$false`) ditolak izin
  dan menghentikan run; untuk mencari teks pakai `rg "pola" <path>` atau `git grep -n "pola"`.

## Task

### Task 1: `Rupiah::singkat`

- **Tujuan:** format nominal singkat untuk Beranda.
- **Berkas:** `app/Support/Rupiah.php` (ubah), `tests/Unit/RupiahTest.php` (tambah tes; buat bila belum ada, ikuti pola tes Unit
  lain).
- **Langkah:**
  1. Tes `test_singkat_juta_dan_miliar_dibulatkan_ke_bawah` dengan semua contoh di tabel dan paragraf contoh (termasuk 0 → `Rp0`,
     1_000_000 → `Rp1 jt`, 1_099_999 → `Rp1 jt`, 1_100_000 → `Rp1,1 jt`, 999_999_999 → `Rp999,9 jt`). Harus GAGAL (metode belum ada).
  2. Implementasi dengan aritmetika bilangan bulat (tanpa float).
  3. Tes LULUS.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter RupiahTest`
- **Di luar cakupan:** pemakaian di halaman lain.

### Task 2: Pita Sedekah ringkas

- **Tujuan:** butir 6–7 di Konteks.
- **Berkas:** `resources/views/pages/⚡beranda.blade.php`, `resources/css/app.css`, `tests/Feature/BerandaTest.php`.
- **Langkah:**
  1. Tes (merah dulu): (a) Beranda tidak memuat saldo kas, "sudah Tutup Buku", maupun "Laporan keuangan tampil sesudah Tutup
     Buku pertama." walau ada bulan Tutup Buku; (b) dengan Kampanye ber-`gambar`, ada `<img` ber-`src` `route('donasi.kampanye.gambar',
     …)` dengan kelas `kampanye-gambar`; tanpa `gambar` tidak ada; (c) baris angka memakai `Rupiah::singkat` untuk terkumpul dan
     target; (d) `· N jamaah` muncul dengan N = jumlah user unik Sedekah QRIS lunas, dan tidak muncul bila 0; (e) tidak ada tautan
     `route('donasi')` di dalam `.sedekah`; (f) tombol berteks "Sedekah sekarang" ke `Sedekah::getUrl()`; (g) tamu melihat
     "Lewat QRIS. Masuk dengan akun Google dulu.", user login hanya "Lewat QRIS.". Sesuaikan/hapus tes lama yang bertentangan
     (lihat Aturan repo).
  2. Implementasi markup, computed (hapus `kas()`; kampanye mengembalikan juga `gambar` (url atau null), angka singkat, `jamaah`),
     dan CSS sesuai Konteks.
  3. Tes LULUS; `--filter "BerandaTest|PublicPagesTest"` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "BerandaTest|PublicPagesTest"`
- **Di luar cakupan:** halaman Donasi, Dasbor Sedekah, Virtual Account.

### Task 3: Kegiatan dengan pemateri, kabar teratas berfoto

- **Tujuan:** butir 4–5 di Konteks.
- **Berkas:** `resources/views/pages/⚡beranda.blade.php`, `resources/css/app.css`, `tests/Feature/BerandaTest.php`.
- **Langkah:**
  1. Tes (merah dulu): kegiatan ber-pemateri menampilkan `<span class="pemateri">Nama</span>`; tempat "Masjid Bukit Palma" (juga
     ` masjid bukit palma `) tidak tampil, tempat "Aula RW 05" tampil; tema terisi → judul `"Judul: Tema"`; kabar pertama ber-gambar
     tampil sebagai `.sorotan` dengan `<img` ber-`src` `route('kabar.gambar', …)` dan `alt=""`, kabar kedua tetap `.baris`; kabar
     pertama tanpa gambar → tidak ada `.sorotan`.
  2. Implementasi (ganti `tempatAtauPemateri` dengan logika baru; markup + CSS sesuai Konteks).
  3. Tes LULUS; `--filter "BerandaTest|PublicPagesTest"` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "BerandaTest|PublicPagesTest"`
- **Di luar cakupan:** halaman Kegiatan dan Kabar.

### Task 4: Pintasan HP, Lainnya, penutup, kalimat Tutup Buku

- **Tujuan:** butir 1–3 dan 8 di Konteks.
- **Berkas:** `resources/views/pages/⚡beranda.blade.php`, `resources/views/layouts/app.blade.php`,
  `resources/views/pages/⚡keuangan.blade.php`, `resources/css/app.css`, `tests/Feature/BerandaTest.php`,
  `tests/Feature/PublicPagesTest.php` (atau berkas tes Keuangan yang sudah ada).
- **Langkah:**
  1. Tes (merah dulu): Beranda punya `<nav class="pintas" aria-label="Pintasan">` berisi tautan berurutan Keuangan, Galeri,
     Profil, Kontak ke route `keuangan`, `galeri`, `profil`, `kontak` dengan `wire:navigate`, letaknya sebelum bagian Kegiatan di
     dalam `.isi`; popover `#lainnya` berisi tepat tautan Kabar, Donatur, Struktur (urut) dan tidak berisi Keuangan, Galeri,
     Profil, Kontak, Privasi; penutup berisi Keuangan, Galeri, Profil, Struktur, Kontak, Privasi (urut); halaman Keuangan memuat
     kalimat Tutup Buku baru.
  2. Implementasi markup + CSS `.pintas` (ikon dan nilai persis di Konteks; `.pintas` di dalam `.isi` sebelum `.kolom-utama`, dan di
     HP `order: 0` agar tetap paling atas karena `.kolom-*` memakai `display: contents`).
  3. Tes LULUS; `--filter "BerandaTest|PublicPagesTest|Keuangan"` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "BerandaTest|PublicPagesTest|Keuangan"`
- **Di luar cakupan:** bilah bawah (5 tab tetap), menu atas desktop, blok Mode gelap di Lainnya.

### Task 5: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (tes JS + PHP + Pint).
- **Kriteria selesai:** 0 failed, Pint bersih; angka dicatat di log.

### Langkah Claude sesudah AG (bukan untuk AG)

- Data contoh deploy uji lewat tinker/penyimpanan (tidak di-commit): render ASC sebagai gambar Kampanye contoh, foto survei
  sebagai gambar kabar teratas, khatib Jumat. Render tidak masuk repo dan produksi menunggu izin ASC dan pengurus (**Butuh pemilik**).
- Render Camoufox HP 360 terang/gelap dan desktop 1440, bandingkan dengan v14 (`.impeccable/review/atap-v14/`).
- `DESIGN.md`: aturan kas di Beranda (angka kas + Tutup Buku kini di halaman Keuangan), pintasan HP (pengecualian terukur dari
  "kartu menu berikon": maksimal 4 ikon garis satu warna), komponen Kabar sorotan dan gambar Kampanye.
- Catatan lanjutan: saat Virtual Account dibangun, keterangan tombol menjadi "Lewat QRIS atau Virtual Account."

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->

- Task 1: SELESAI | commit f0e0afc | `sh scripts/vm-test.sh --filter RupiahTest` → Tests: 17 passed (35 assertions) | merah dulu (fb3b291): Call to undefined method App\Support\Rupiah::singkat()
- Task 2: SELESAI | commit 1b2311d | `sh scripts/vm-test.sh --filter "BerandaTest|PublicPagesTest"` → Tests: 40 passed (433 assertions) | impl 780fadc; merah dulu (31924a0): 6 failed (kas/Tutup Buku masih tampil, tombol/catatan lama, angka belum singkat, tanpa gambar/jamaah); tes lama dihapus di tests/Feature/BerandaTest.php: test_saldo_kas_menyebut_bulan_dan_status_tutup_buku, test_tanpa_tutup_buku_tidak_menampilkan_angka_kas, test_pita_sedekah_berisi_bukti_kas_dan_tombol_qris, test_kas_sedekah_tersusun_dua_baris; diubah: test_beranda_memuat_tombol_infaq, test_tamu_melihat_catatan_masuk_google, test_beranda_menampilkan_kampanye_teratas, test_beranda_tanpa_kampanye_hanya_tombol
- Task 3: SELESAI | commit ef511bf | `sh scripts/vm-test.sh --filter "BerandaTest|PublicPagesTest"` → Tests: 43 passed (458 assertions) | merah dulu (0f22b44): 3 failed (pemateri/tema belum tampil, Masjid Bukit Palma masih tampil, tanpa .sorotan); tes lama diubah di tests/Feature/BerandaTest.php: test_kegiatan_terdekat_tampil_sebelum_kas_masjid_dengan_hari_ini_besok_libur_dan_batas_5
- Task 4: SELESAI | commit 08b9549 | `sh scripts/vm-test.sh --filter "BerandaTest|PublicPagesTest|Keuangan"` → Tests: 120 passed (1705 assertions) | merah dulu (401ff56): 7 failed (tanpa .pintas, Lainnya masih 8 tautan, penutup belum memuat Keuangan/Galeri dan urutan baru, kalimat Tutup Buku belum ada); tes lama diubah di tests/Feature/PublicPagesTest.php: test_active_navigation_link_marks_current_page, test_lainnya_berisi_tautan_dan_tombol_tema, test_penutup_berisi_alamat_dan_tautan, test_aria_current_aktif_untuk_halaman_kegiatan_kabar_dan_detail, test_kaki_halaman_menampilkan_tautan_profil_dan_route_opsional; dan tests/Feature/KeuanganPublikTest.php: test_navigasi_memuat_link_keuangan
- Task 5: SELESAI | commit 3b7dc7d | `sh scripts/vm-test.sh` → JS: 28 passed (0 failed), PHP: Tests: 991 passed (13362 assertions), Pint: PASS (337 files) | suite penuh bersih di VM

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->
- R1 (Kecil, code review Claude): `.sorotan` ≥720px memakai kolom foto 260px tetap, sehingga di 720–850px judul terjepit ±44px → kolom
  `minmax(0, min(260px, 45%))` | status: selesai (cef28c8)
- R2 (Kecil, code review Claude): `aria-valuetext` progres ikut disingkat ("Rp159 jt"), pembaca layar mengeja "jt" → nilai progres
  memakai `Rupiah::format` penuh, baris angka yang terlihat tetap singkat | status: selesai (aa80fe1 merah, cef28c8)
- R3 (Penting, render Claude): pintasan hanya <720px, padahal bilah bawah tampil sampai 1079px; di tablet Keuangan/Galeri/Profil/Kontak
  hanya ada di penutup karena sudah keluar dari Lainnya → pintasan tampil <1080px, selebar isi (`grid-column: 1 / -1`) | status:
  selesai (41c0f71 merah, fb3c5a9)
- Dicatat, tidak diubah: "· N jamaah" adalah donatur unik semua Sedekah QRIS (sama dengan halaman Donatur), bukan per Kampanye; benar
  selama QRIS web hanya untuk Pembangunan. Bila ada Kampanye bukan pembangunan, hitungan perlu per Dana. Ukuran 0.78rem/0.8rem dan
  sudut 12px di luar skala token mengikuti prototipe v14.

## Hasil

- Merge lokal ff `fb3c5a9`; deploy uji tanpa migrasi, image `mbp-website:pre-beranda-isi` (= `3197fcb`), cadangan
  `~/backups/mbp-{db,storage}-pre-beranda-isi-20261203-050433.*`.
- Data contoh deploy uji (tidak di-commit): render ASC siang sebagai gambar Kampanye 1, foto survei sebagai gambar Kabar 2, Kegiatan
  "(Contoh) Sholat Jumat" tiap Jumat 11.45 dengan khatib "Ustadz Contoh 3 (khatib)". Render ASC di produksi menunggu izin ASC/pengurus
  (**Butuh pemilik**).
- Render Camoufox `.impeccable/review/build/beranda-isi/` (HP 360 terang 13:30 dan gelap 21:30, 760 terang, desktop 1440 terang):
  sesuai v14.

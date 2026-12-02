# Redesain 1: Beranda Atap Sujud + kerangka publik — rencana

- **Branch:** `redesain-1-beranda` (perbaikan R5–R7: `redesain-1-perbaikan` dari `main` `a19b3dd`) (dibuat Claude dari `main` `0fa1fc2`)
- **Status:** selesai (perbaikan finish review R5–R8 di `redesain-1-perbaikan`; suite VM `bd998f9` JS 21, PHP 971, Pint bersih). Sebelumnya: selesai (review akhir Claude 2026-12-02: suite VM `9d2c089` JS 15, PHP 968, Pint bersih, build Vite; code review Standards + Spec, review keamanan tanpa temuan; R1–R4 selesai)
- **Keputusan sumber:** spek `docs/superpowers/specs/2026-11-30-publik-dasbor-redesain-design.md` bagian C (#12)
  dan E9–E11 (grilling 2026-12-01, disetujui pemilik); kontrak arah
  `.impeccable/surfaces/resources-views-pages-beranda-blade-php.md`.

## Konteks untuk AG

Website Masjid Bukit Palma (Laravel 13, Livewire 4 dengan `wire:navigate`, Tailwind 4, Alpine bawaan Livewire)
mendapat identitas visual baru bernama **Atap Sujud**. Tahap ini membangun (a) **kerangka bersama semua halaman
publik**: kop, menu atas desktop, bilah bawah HP, lembar "Lainnya", penutup, token warna batu, dua huruf baru,
mode terang/gelap; dan (b) **Beranda baru penuh**. Halaman publik lain hanya ikut token (warna dan huruf) tanpa
ditata ulang; Dasbor (Filament) tidak diubah.

**Sumber visual = prototipe yang disetujui pemilik:** `.impeccable/mocks/decision/atap-sujud-v10.html` (berkas
lokal, tidak di git; buka dan baca seluruhnya sebelum task UI). CSS dan JS di prototipe itu adalah acuan yang
dipindahkan ke aplikasi, bukan dirancang ulang: nilai warna, ukuran, kurva garis atap, menara, jarak lampu,
mesin langit, dan animasi pembuka disalin apa adanya kecuali rencana ini menyebut lain. Yang **tidak** disalin
dari prototipe: pilihan nominal Sedekah (`.nominal`, diganti satu tombol), tautan demo di penutup, paragraf
"Prototipe — ... data contoh", parameter `?menara=` dan `?tema=`, logo palsu (`.logo` lingkaran CSS; pakai
`public/images/logo-mbp.webp` seperti layout sekarang), Google Fonts (huruf sudah di-host sendiri).

Isi kontrak arah yang mengikat (ringkas): satu garis atap membelah layar Beranda; di atasnya langit yang
warnanya mengikuti ketinggian matahari menurut jadwal sholat; lima waktu sholat menempel di garis sebagai lampu,
yang berikutnya menyala emas dan jamnya lebih besar, yang lewat redup; di bawah garis satu permukaan batu tanpa
kartu, bagian dipisah jarak dan garis tipis; satu-satunya bidang gelap di bawah atap adalah pita Sedekah grafit;
hijau hanya di logo; tanpa foto stok, tanpa matahari/bulan, tanpa gelombang hiasan di bagian lain.

**Berkas wajib dibaca dulu:** prototipe di atas, `resources/views/layouts/app.blade.php`,
`resources/views/pages/⚡beranda.blade.php`, `resources/css/app.css`, `resources/js/app.js`,
`tests/Feature/BerandaTest.php`, `tests/Feature/PublicPagesTest.php`.

**Aturan repo:**

- Git: hanya `git add` + `git commit` di branch `redesain-1-beranda` (Task 1–7, R1–R4) atau `redesain-1-perbaikan` (R5 dan seterusnya); conventional commits; tanpa
  `Co-Authored-By`/`Generated with`/atribusi AI. Tanpa push, merge, rebase, reset, amend.
- Tes, lint, dan build hanya di VM lewat `scripts/vm-test.sh` (skill `ag-execute`, "Tes di VM"). `--js`
  menjalankan tes JS (`node --test resources/js/*.test.js`, Node 22, tanpa dependensi npm baru). Suite penuh
  (tanpa argumen) = tes JS + `php artisan test` + Pint.
- Satu cara per hal: Tailwind 4 yang sudah ada, tanpa dependensi baru (npm maupun composer). CSS khusus
  ditulis di `resources/css/app.css` memakai token `@theme`; JS di `resources/js/`.
- Teks antarmuka bahasa Indonesia. Waktu selalu WIB (`Asia/Jakarta`), juga di JS (`Intl.DateTimeFormat` dengan
  `timeZone: 'Asia/Jakarta'`), karena perangkat jamaah bisa salah zona.
- Aksesibilitas: target sentuh ≥ 44px, fokus terlihat (`outline` emas 3px seperti prototipe), kontras teks
  ≥ 4.5:1, gerak hanya dalam `@media (prefers-reduced-motion: no-preference)`, jam yang berdetak **tanpa**
  `aria-live`.
- Nama waktu di Beranda mengikuti prototipe: **Subuh, Zuhur, Asar, Maghrib, Isya**; Zuhur menjadi **Jumat** pada
  hari Jumat. Kunci data `JadwalSholat::hari()` tetap `subuh, terbit, dzuhur, ashar, maghrib, isya`.
- `modern-web-guidance` dan semua skill `antislop*` **tidak dipakai** di rencana ini (yang pertama menggantung
  di sesi AG; `antislop` memeriksa berkas pengaturan dengan perintah yang ditolak izin); review UI oleh Claude.
  Untuk Task 2, 3, 5, 6 baca hanya
  `C:\Users\Kevin Kresna\.gemini\config\skills\better-accessibility\SKILL.md`. Task 1 dan 4 tanpa skill UI.
  Folder `~/.gemini/skills/` dan perintah yang memuat `$` (mis. `$env:`, `-CaseSensitive:$false`) ditolak
  izin dan menghentikan run; untuk mencari teks pakai `rg "pola" <path>` atau `git grep -n "pola"`.
- Review Task 1 dikerjakan Claude (reviewer AG terhenti oleh perintah yang ditolak izin).
- **Tes lama yang memeriksa teks atau markup Beranda/kerangka lama** (judul bagian lama, nama Dzuhur/Ashar di Beranda, menu/penutup lama, urutan bagian lama) **boleh disesuaikan di task mana pun**, di berkas tes mana pun, ke susunan rencana ini dengan maksud tes yang sama; sebut berkas:baris yang diubah di baris log. Tidak perlu BLOCKED untuk ini. Tes yang memeriksa perilaku (data, hak akses, perhitungan) tidak dilemahkan.
- Alpine: komponen didaftarkan di `resources/js/app.js` lewat `document.addEventListener('alpine:init', () =>
  window.Alpine.data(...))`. Cek urutan muat dengan MCP `context7` (Livewire 4, "Alpine.data with
  livewire:init/alpine:init"); bila dokumentasi meminta cara lain, ikuti dokumentasi dan catat di log.
  Interval dan `ResizeObserver` dihentikan di `destroy()` (penting untuk `wire:navigate`).

## Task

### Task 1: Token warna batu dan dua huruf

- **Tujuan:** semua halaman publik memakai permukaan batu, teks tinta, emas pasir, dan huruf Schibsted Grotesk
  (judul, angka) + Atkinson Hyperlegible Next (teks).
- **Berkas:** `resources/css/app.css` (ubah), `tests/Feature/PublicPagesTest.php` (tes). Berkas huruf sudah ada
  di `resources/fonts/` (`schibsted-grotesk-latin{,-ext}.woff2`, `atkinson-hyperlegible-next-latin{,-ext}.woff2`,
  keduanya huruf variabel: satu berkas per subset untuk semua ketebalan).
- **Langkah:**
  1. Tulis tes `test_halaman_publik_memuat_huruf_atap_sujud`. Container tes tidak membangun aset, jadi tes
     membaca `resources/css/app.css` langsung dan memeriksa ada
     `font-family: 'Schibsted Grotesk'`, `font-family: 'Atkinson Hyperlegible Next'`, `--color-batu:` dan tidak
     ada lagi `'Plus Jakarta Sans'`. Harus GAGAL (huruf lama masih dipakai).
  2. Di `app.css`: ganti dua `@font-face` Plus Jakarta Sans dengan empat `@font-face` (dua keluarga × subset
     latin/latin-ext, `font-weight: 400 800` untuk Schibsted, `200 800` untuk Atkinson, `font-display: swap`,
     `unicode-range` sama dengan blok lama untuk subset yang sama). Berkas `plus-jakarta-sans-*.woff2` **tidak
     dihapus** (dipakai panel Filament lewat `resources/css/panel-font.css`).
  3. `@theme`: `--font-sans: 'Atkinson Hyperlegible Next', ui-sans-serif, system-ui, sans-serif;`,
     `--font-judul: 'Schibsted Grotesk', ui-sans-serif, system-ui, sans-serif;`. Tambah token (nilai
     `light-dark(terang, gelap)`): `--color-batu: light-dark(#e9e5de, #14151c)`,
     `--color-batu-2: light-dark(#dcd6cc, #1d1f28)`, `--color-garis: light-dark(#c9c2b6, #30333f)`,
     `--color-teks: light-dark(#23252b, #ece6dc)`, `--color-redup: light-dark(#5a5650, #a8a8b4)`,
     `--color-gading: #f4f1ea`, `--color-emas: #d9b98c` (mengganti `#d7aa58`), `--color-emas-terang: #f0d3a0`,
     `--color-emas-teks: light-dark(#6e4f2a, #d9b98c)`, `--color-aksi: light-dark(#23252b, #d9b98c)`,
     `--color-aksi-teks: light-dark(#f4f1ea, #1a1612)`, `--color-grafit: #23252b`,
     `--color-menara: light-dark(#f7f5f0, #cfd2dc)`.
  4. Petakan ulang skala neutral (agar halaman lain ikut tanpa diubah):
     `white #f4f1ea/#1d1f28`, `50 #e9e5de/#14151c`, `100 #dcd6cc/#1d1f28`, `200 #c9c2b6/#30333f`,
     `300 #b5ad9f/#454857`, `400 #8f897f/#6c6e7a`, `500 #6b675f/#8d8e99`, `600 #5a5650/#a8a8b4`,
     `700 #44423d/#c9c5bd`, `800 #2f3036/#ddd8cf`, `900 #23252b/#ece6dc`, `950 #16171b/#f7f3ec`
     (format `light-dark(terang, gelap)`).
  5. `@layer base`: `h1, h2, h3, .angka { font-family: var(--font-judul); }`, `.angka { font-variant-numeric:
     tabular-nums; }`, `:focus-visible { outline: 3px solid var(--color-emas); outline-offset: 3px; }`,
     `::selection` memakai emas dengan teks `#1a1612`.
  6. Token lama `--color-grafit-garis`, `--color-ambang`, `--color-aktif`, `--color-aktif-teks`,
     `--color-gelombang-garis` dibiarkan di task ini (dihapus di Task 3 bersama CSS Shaf).
  7. Tes LULUS.
- **Kriteria selesai:** tes baru lulus; `--filter PublicPagesTest` dan `--filter BerandaTest` tetap lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter PublicPagesTest` lalu `--filter BerandaTest`.
- **Di luar cakupan:** tata letak apa pun; panel Filament.

### Task 2: Kerangka publik (kop, menu atas, bilah bawah, Lainnya, penutup)

- **Tujuan:** layout publik baru sesuai prototipe dan spek C#12, dipakai semua halaman publik.
- **Berkas:** `resources/views/layouts/app.blade.php` (ubah), `resources/views/components/kop.blade.php` (baru),
  `resources/css/app.css` (ubah), `tests/Feature/PublicPagesTest.php` dan `tests/Feature/BerandaTest.php`
  (sesuaikan tes yang memeriksa menu lama).
- **Struktur yang dibangun:**
  - **Kop** (`<x-kop />`): tautan logo (`images/logo-mbp.webp` di alas bulat terang, seperti sekarang) + nama
    masjid (`config('masjid.nama')`) ke Beranda; menu atas (hanya ≥1080px): Beranda · Jadwal · Kegiatan ·
    Donasi · Keuangan · Lainnya (tombol); di kanan: tamu → tautan **Masuk** (`route('login')`, gaya `.masuk`
    prototipe); login → tautan **Dasbor** (inisial nama di lingkaran + "Dasbor",
    `\App\Filament\Pages\Dasbor\Ringkasan::getUrl()`, tanpa `wire:navigate`). Warna kop memakai
    `var(--teks-langit, var(--color-teks))` sehingga di Beranda (di dalam langit) ia ikut warna langit dan di
    halaman lain memakai teks biasa di atas batu.
  - **Layout:** pada rute `beranda` layout **tidak** merender kop dan tidak membungkus `$slot` (Beranda
    merender `<x-kop />` sendiri di dalam langit dan mengatur lebarnya sendiri). Rute lain: kop di atas, lalu
    `<main id="isi">` dengan pembungkus lama (`mx-auto w-full max-w-5xl px-4 py-8 sm:px-6`). Tautan "Langsung ke
    isi" tetap; Beranda memberi `id="isi"` pada `<main>` miliknya.
  - **Bilah bawah HP** (`<nav class="bilah" aria-label="Navigasi utama">`, tampil <1080px, fixed bawah, tinggi
    72px, ikon SVG dari prototipe): Beranda (`beranda`), Jadwal (`jadwal-sholat`), Kegiatan (`kegiatan`, juga
    aktif di `kegiatan.detail`), Donasi (`donasi*`), Lainnya (tombol `popovertarget="lainnya"`). Tautan pakai
    `wire:navigate`; yang aktif `aria-current="page"` (detail: `aria-current="true"`). `body` diberi
    `padding-bottom` setinggi bilah di <1080px.
  - **Lembar Lainnya** (`<div id="lainnya" popover>`; satu elemen, dibuka dari bilah dan dari menu atas):
    Keuangan, Kabar, Donatur, Galeri, Profil, Struktur, Kontak, Privasi (masing-masing hanya bila
    `Route::has(...)`), pemisah, tombol tema (`data-ganti-tema`, markup `.tema-ke-gelap`/`.tema-ke-terang` yang
    ada sekarang, perilaku di `resources/js/app.js` tidak diubah), lalu untuk akun login tombol **Keluar** (form
    POST `logout` seperti sekarang). Posisi: <1080px lembar menempel di atas bilah selebar layar (sudut atas
    membulat); ≥1080px menggantung di bawah kop di kanan, lebar 20rem. Permukaan `--color-batu`, garis
    `--color-garis`, tautan min-height 44px. Transisi buka/tutup memakai pola `@starting-style` yang sudah ada
    untuk `.menu-utama` (pindahkan, lalu hapus CSS `.menu-utama`/`.menu-tombol`).
  - **Penutup** (`<footer class="kaki">`): logo kecil + nama, alamat (`ProfilMasjid::ambil()['alamat']`, hanya
    bila terisi), `<nav aria-label="Tautan penutup">` Kontak · Struktur · Profil · Privasi (masing-masing bila
    rute ada). Gaya `.kaki` prototipe.
- **Langkah:**
  1. Sesuaikan tes lama dan tulis tes baru di `PublicPagesTest`:
     `test_bilah_bawah_berisi_lima_tujuan_berurutan` (urutan teks Beranda, Jadwal, Kegiatan, Donasi, Lainnya di
     dalam `nav.bilah`), `test_lainnya_berisi_tautan_dan_tombol_tema` (Keuangan sebelum Kabar sebelum Donatur
     ... Privasi; ada `data-ganti-tema`), `test_tamu_melihat_masuk_akun_melihat_dasbor`,
     `test_keluar_hanya_untuk_akun_login`, `test_penutup_berisi_alamat_dan_tautan`. Tes lama yang memeriksa
     `aria-controls="menu-utama"`, urutan menu lama, atau tautan penutup lama (Donatur, Galeri di penutup)
     diubah ke struktur baru dengan maksud yang sama (`wire:navigate`, `aria-current`, alamat dari Profil).
     Jalankan; harus GAGAL karena markup belum ada.
  2. Implementasi sesuai struktur di atas. Beranda sementara (sebelum Task 3) harus tetap jalan: di task ini
     tambahkan `<x-kop />` dan `<main id="isi">` di Beranda lama agar halamannya tidak kehilangan kop.
  3. Tes LULUS.
- **Kriteria selesai:** semua tes `PublicPagesTest` lulus; `BerandaTest` lulus (tes menu disesuaikan);
  `KontenPublikTest`, `KeuanganPublikTest`, `DonasiPublikTest`, `JadwalSholatPageTest`, `PrivasiTest`,
  `StrukturTest`, `KontakTest`, `DonaturTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "PublicPagesTest|BerandaTest|KontenPublikTest|KeuanganPublikTest|DonasiPublikTest|JadwalSholatPageTest|PrivasiTest|StrukturTest|KontakTest|DonaturTest"`
- **Di luar cakupan:** isi halaman selain Beranda; Dasbor.

### Task 3: Beranda bagian atas (server): langit, jam, "Menuju …", lima waktu

- **Tujuan:** HTML Beranda bagian atas lengkap dan benar tanpa JS; JS (Task 5) hanya menghidupkannya.
- **Berkas:** `resources/views/pages/⚡beranda.blade.php` (tulis ulang bagian atas), `resources/css/app.css`
  (hapus CSS Shaf lama: `.panel-jam`, `.shaf`, `.ambang`, `.lengkung`, `.lampu`, token lama Task 1 langkah 6
  bila tidak dipakai di tempat lain — cek dengan grep di `resources/` dan `app/`), `tests/Feature/BerandaTest.php`.
- **Markup** (kelas dari prototipe):
  ```
  <div class="langit" data-waktu="…" x-data="atapSujud(@js($this->dataLangit))">
    <x-kop />
    <div class="wadah"><section class="jam" aria-labelledby="menuju">
      <p class="besar angka"><span class="sr-only">Jam sekarang </span><time x-ref="jam">HH:MM</time><small x-ref="detik" aria-hidden="true"></small></p>
      <h1 class="menuju" id="menuju"><span class="waktu-nama" x-ref="nama">Menuju Asar</span> <span class="sisa" x-ref="sisa">1 jam 12 menit lagi</span></h1>
      <p class="tanggal">Senin, 23 November 2026 · Surabaya</p>
    </section></div>
    <div class="atap buka" x-ref="atap"><ol class="lima-waktu" aria-label="Lima waktu sholat hari ini"> 5 × <li class="titik [lewat|berikut]" [aria-current="time"]>Asar<b>14:46</b></li> </ol></div>
  </div>
  <main id="isi"> … (Task 6) </main>
  ```
  `data-waktu` = fallback langit tanpa JS (`subuh|siang|asar|maghrib|isya`, aturan sama dengan fungsi `keadaan`
  prototipe; warna fallback `.langit[data-waktu=…]` dari prototipe baris 21–25). Kota di tanggal: "Surabaya".
- **Data (Livewire computed):** `dataLangit()` mengembalikan `{ jadwal: {subuh, terbit, zuhur, asar, maghrib,
  isya} (HH:MM hari ini), subuhBesok: 'HH:MM', jumat: bool, tanggal: 'Y-m-d' }` dari
  `JadwalSholat::hari()` hari ini dan besok (WIB). Pertahankan logika server yang ada untuk indeks berikutnya,
  "Subuh besok", dan teks sisa (`sisaWaktu`), dengan nama baru (Zuhur/Jumat, Asar) dan label "Menuju {nama}"
  (sesudah Isya: "Menuju Subuh besok").
- **Tanpa JS:** `.lima-waktu` tampil sebagai baris lima kolom rata di bawah garis datar (CSS sederhana: grid 5
  kolom, nama kecil + jam tebal, berikut emas). Task 5 menambah kelas `digambar` pada `.atap` sesudah SVG
  terpasang; CSS posisi absolut titik di sepanjang garis hanya berlaku pada `.atap.digambar`.
- **Langkah:**
  1. Ubah/tulis tes di `BerandaTest`: `test_menampilkan_sholat_berikutnya_dan_sisa_waktunya` (kini
     "Menuju Asar", `1 jam 12 menit lagi`, tepat satu `aria-current="time"` pada `<li>` berisi Asar dan jamnya),
     `test_sesudah_isya_menampilkan_subuh_besok` ("Menuju Subuh besok" + jam subuh besok),
     `test_hari_jumat_zuhur_menjadi_jumat` (Jumat 2026-11-27: ada "Jumat", tidak ada "Zuhur" di daftar),
     `test_waktu_yang_lewat_ditandai` (pada jam 15:00: Subuh dan Zuhur ber-kelas `lewat`),
     `test_data_langit_untuk_js` (atribut `x-data` memuat jam terbit dan subuh besok dari `JadwalSholat`),
     `test_jam_sekarang_dirender_server` (`<time` berisi HH:MM waktu tes). Harus GAGAL.
  2. Implementasi. CSS bagian atas (`.langit`, `.jam`, `.atap`, `.titik`, media query 719/720/1080px) disalin
     dari prototipe ke `app.css`, memakai token Task 1 (mis. `var(--color-batu)` untuk `--batu`). Variabel
     langit `--l1/--l2/--l3` tetap memakai `@property` seperti prototipe (transisi 1,6 detik).
  3. Tes LULUS.
- **Kriteria selesai:** tes di atas lulus; tidak ada lagi kelas `shaf`/`lengkung`/`ambang`/`panel-jam` di
  `resources/`.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter BerandaTest`
- **Di luar cakupan:** SVG garis atap, menara, jam berdetak (Task 5); bagian bawah (Task 6).

### Task 4: Mesin langit (JS murni) + tes node

- **Tujuan:** logika langit dan keadaan lima waktu dari prototipe menjadi modul JS murni yang teruji.
- **Berkas:** `resources/js/langit.js` (baru), `resources/js/langit.test.js` (baru).
- **Isi `langit.js`** (ESM, tanpa DOM; salin dari prototipe baris 239–293 lalu jadikan fungsi murni yang
  menerima jadwal sebagai argumen, bukan konstanta global): `menit('HH:MM')`, `tinggiMatahari(n, jadwal)`,
  `warnaLangit(alt, pagi)`, `pilihTeks(bg)` (gading `#f4f1ea` atau tinta `#10213a`), `keadaan(menitWib,
  jadwal, jumat)` → `{ lima, berikut, besok, sisa, langit }` (nama Subuh, Zuhur/Jumat, Asar, Maghrib, Isya),
  `teksSisa(m)` (format sama dengan server: "kurang dari 1 menit lagi", "N menit lagi", "N jam lagi",
  "N jam M menit lagi" — samakan dengan `sisaWaktu` di Beranda, bukan "Sebentar lagi" prototipe), dan
  `menitWib(date)` (jam:menit `Asia/Jakarta` lewat `Intl.DateTimeFormat`). Tabel warna `PAGI`/`PETANG` dan
  `PUNCAK = 75` disalin persis.
- **Langkah:**
  1. Tulis `langit.test.js` (`node:test` + `node:assert/strict`) dengan jadwal contoh prototipe
     (`subuh 03:52, terbit 05:10, zuhur 11:21, asar 14:46, maghrib 17:49, isya 19:03`):
     `tinggiMatahari` = -20 di subuh, -1 di terbit dan maghrib, 75 di zuhur, -18 di isya (toleransi 0,01);
     `pilihTeks` memberi gading untuk `#03050f` dan tinta untuk `#f5cf9c`; `keadaan` pada 13:30 → berikut
     Asar, sisa 76, `teksSisa(76)` = "1 jam 16 menit lagi"; pada 20:00 → `besok` true dan berikut Subuh; dengan
     `jumat` true nama kedua "Jumat"; `menitWib(new Date('2026-12-01T06:30:00Z'))` = 810.
     Jalankan `--js`; harus GAGAL (modul belum ada).
  2. Implementasi `langit.js`.
  3. Tes LULUS.
- **Kriteria selesai:** `sh scripts/vm-test.sh --js` → semua lulus, 0 fail.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --js`
- **Di luar cakupan:** DOM, SVG, Alpine.

### Task 5: Komponen Alpine `atapSujud`: garis atap, menara, lampu, jam berdetak, gerak pembuka

- **Tujuan:** Beranda hidup seperti prototipe: jam berdetak, langit dan lampu berpindah saat waktu lewat,
  garis atap dan menara tergambar, satu momen pembuka.
- **Berkas:** `resources/js/atap-sujud.js` (baru), `resources/js/app.js` (impor + daftar komponen),
  `resources/css/app.css` (CSS `.atap.digambar`, `.titik`, `.buka`/`.ganti`, animasi dari prototipe).
- **Perilaku** (port dari prototipe baris 295–356, memakai `langit.js`):
  - `init()`: hitung keadaan dari `menitWib(new Date())`, terapkan langit (`--l1/--l2/--l3`, `--teks-langit`,
    `--teks-label`, `--aksen-langit` di elemen `.langit`), gambar SVG garis atap + menara di `x-ref="atap"`,
    pindahkan lima `<li>` yang sudah ada ke posisi di sepanjang garis (`left/top/--miring/--urut`, kelas
    `lewat`/`berikut`, `aria-current="time"` pada berikutnya) lalu tambah kelas `digambar`. Elemen `<li>`
    dipakai ulang, tidak dibuat ulang dari string HTML.
  - Tiap detik: perbarui `HH:MM` dan `:SS` (detik hanya tampil ≥720px lewat CSS). Tiap pergantian menit:
    perbarui sisa, "Menuju …", langit; bila waktu berikutnya berubah, gambar ulang dan beri kelas `ganti`
    1,6 detik. Bila tanggal WIB berganti: `Livewire.navigate(location.href)` (jadwal hari baru dari server).
  - `ResizeObserver` pada `.atap` → gambar ulang. Kelas `buka` dilepas 3,2 detik sesudah init.
  - Parameter uji di URL (hanya sisi klien, untuk pemeriksaan visual): `?jam=HH:MM` membekukan jam;
    `?demo=N` berganti waktu tiap N detik melalui daftar `DEMO` prototipe dan menampilkan label "Demo · jam …".
  - `destroy()`: hentikan semua interval, timeout, dan `ResizeObserver`.
  - Gerak hanya di `@media (prefers-reduced-motion: no-preference)` (prototipe baris 155–166).
- **Langkah:**
  1. Task tanpa tes otomatis baru (perilaku DOM/visual; diperiksa Claude di browser). Pastikan `--js` dan
     `BerandaTest` tetap lulus dan build Vite berhasil.
  2. Implementasi.
- **Kriteria selesai:** `--js` lulus; `--filter BerandaTest` lulus; build berhasil (lihat Verifikasi).
- **Verifikasi (VM):** `sh scripts/vm-test.sh --js`, `sh scripts/vm-test.sh --filter BerandaTest`, dan build:
  `ssh -p 22222 vmtest 'cd ~/test/mbp && docker run --rm -u "$(id -u):$(id -g)" -e HOME=/tmp -v "$PWD":/app -w /app node:22-alpine sh -c "npm ci --no-audit --no-fund -q && npm run build"'`
  — **perintah ini ditolak izin untuk AG (docker langsung)**; jangan jalankan, tulis di log "build: diperiksa
  Claude".
- **Di luar cakupan:** bagian bawah Beranda.

### Task 6: Beranda bagian bawah: Kegiatan, pita Sedekah, Kabar, Donatur

- **Tujuan:** isi di bawah garis atap sesuai prototipe dan E10–E11.
- **Berkas:** `resources/views/pages/⚡beranda.blade.php`, `resources/css/app.css`, `tests/Feature/BerandaTest.php`.
- **Susunan:** `<main id="isi" class="wadah"><div class="isi"><div class="kolom-utama">` Kegiatan, Kabar
  `</div><aside class="kolom-samping">` Sedekah, Donatur `</aside></div></main>`. HP (<720px): urutan tampil
  Kegiatan → Sedekah → Kabar → Donatur (`display: contents` + `order`, seperti prototipe); ≥720px dua kolom;
  ≥1080px kolom samping `position: sticky`. Penutup datang dari layout (Task 2).
  - **Kegiatan terdekat** (`JadwalKegiatan::terdekat()` seperti sekarang; judul bagian "Kegiatan terdekat" +
    tautan "Semua" ke `kegiatan`): tiap baris `<a class="baris">` ke `kegiatan.detail` dengan blok tanggal
    (angka tanggal + hari singkat, mis. `03` / `Rab`) dan isi: judul (h3), lalu baris kecil
    `[Hari ini · |Besok · ]{waktu} · {tempat atau pemateri}`; libur: lencana "Libur" menggantikan waktu dan
    "Alasan Libur: …" bila ada. Bagian tidak tampil bila kosong.
  - **Pita Sedekah** (`<section class="sedekah" aria-labelledby="judul-sedekah">`, grafit `#23252b` di terang,
    `#1f2129` di gelap, teks gading): judul "Sedekah"; bukti kas: "Kas masjid per {31 Oktober 2026}, sudah Tutup
    Buku: **{Rp…}** · Laporan" (tautan `keuangan`), atau bila belum ada Tutup Buku "Laporan keuangan tampil
    sesudah Tutup Buku pertama."; bila ada kampanye: satu baris progres (judul kampanye, `progressbar` emas di
    atas jalur gading 20%, "{Rp terkumpul} dari {Rp target}" dan " · Target tercapai" bila tercapai, tautan
    "Donasi" ke `donasi`); tombol penuh emas **"Sedekah lewat QRIS"** ke
    `\App\Filament\Pages\Dasbor\Sedekah::getUrl()` (tanpa `wire:navigate`); untuk tamu catatan kecil "Perlu
    masuk dengan akun Google." Tanpa pilihan nominal.
  - **Kabar terbaru** (`Kabar::untukBeranda()`; tautan "Semua" ke `kabar`): baris dengan blok tanggal (angka +
    bulan singkat dari `created_at` WIB) dan judul; `<time datetime>` tetap ada. Tidak tampil bila kosong.
  - **Donatur terbaru**: `DaftarDonatur::terbaru(PeriodeDonatur::Semua, now('Asia/Jakarta')->toImmutable(), 3)`;
    daftar nama (sudah "Hamba Allah" bila disembunyikan) + `Rupiah::format(nominal)`; tautan "Semua" ke
    `donatur`. Tidak tampil bila kosong.
- **Langkah:**
  1. Ubah tes lama yang memeriksa susunan lama (`Kas Masjid`, `Infaq dan Donasi`, `Infaq sekarang`,
     `Kegiatan Terdekat` sebelum `Kas Masjid`) ke susunan baru dengan maksud yang sama, dan tulis:
     `test_pita_sedekah_berisi_bukti_kas_dan_tombol_qris` (urutan "Sedekah", tanggal kas, "sudah Tutup Buku",
     "Sedekah lewat QRIS"; `href` = `Sedekah::getUrl()`), `test_tamu_melihat_catatan_masuk_google`,
     `test_beranda_menampilkan_tiga_donatur_terbaru` (4 sedekah QRIS lunas → 3 terbaru tampil, yang tertua
     tidak; satu disembunyikan → "Hamba Allah"; pakai factory/seeder yang dipakai `DonaturTest`),
     `test_donatur_kosong_tidak_tampil`. Tes kegiatan/kabar/kampanye lama tetap memeriksa perilaku yang sama
     (Hari ini, Besok, Libur, batas 5, kabar sematkan, batas 3, kampanye teratas). Harus GAGAL.
  2. Implementasi; CSS dari prototipe (`.isi`, `.bagian`, `.baris`, `.tgl`, `.sedekah`, `.tombol`, `.donatur`,
     `.status`) memakai token Task 1. Hapus computed/fungsi Beranda yang tidak dipakai lagi.
  3. Tes LULUS.
- **Kriteria selesai:** `BerandaTest` lulus seluruhnya; `DonaturTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "BerandaTest|DonaturTest"`
- **Di luar cakupan:** halaman Donasi, Donatur, Kegiatan, Kabar (tidak ditata ulang).

### Task 7: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (tes JS + suite penuh + Pint).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed/skipped PHP dan pass JS dicatat di log.

### Langkah Claude sesudah AG (bukan untuk AG)

- Build Vite di VM, render Camoufox 360×760, 390×844, 820×1180, 1440×900, terang/gelap, `?jam=` beberapa
  waktu dan hari Jumat; bandingkan dengan prototipe v10; `better-interface`, `better-accessibility`,
  `antislop-ui`; finish review impeccable (`impeccable-finish-reviewer`) lalu `DESIGN.md` ditulis ulang oleh
  `impeccable-documenter` (mengganti arah lama "Shaf").

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->
- Task 1: BLOCKED | Tes merah `test_halaman_publik_memuat_huruf_atap_sujud` (`7abd3ce`) sudah gagal sesuai rencana dan implementasi `resources/css/app.css` sudah di-commit (`611965e`), tetapi `sh scripts/vm-test.sh --filter PublicPagesTest` gagal 3x berturut-turut di tahap `docker build` karena `registry-1.docker.io:443: i/o timeout`; apakah `scripts/vm-test.sh` boleh memakai `--pull=false`, atau jalankan ulang sesudah koneksi VM ke Docker Hub pulih?
  - Jawaban Claude: koneksi Docker Hub sudah pulih; `scripts/vm-test.sh` kini memakai image `mbp-test:php84` yang ada bila `docker build` gagal. Lanjutkan Task 1 dari langkah verifikasi (tes merah dan implementasi sudah ada di `7abd3ce`, `611965e`), lalu tulis baris SELESAI baru.
- Di luar cakupan terlihat: scripts/vm-test.sh:22 selalu menjalankan `docker build` tanpa `--pull=false` sehingga gagal `dial tcp ...:443: i/o timeout` ke `registry-1.docker.io` (tidak disentuh)
- Task 1: BLOCKED | `git status` menunjukkan perubahan belum di-commit yang bukan milik sesi ini pada `.impeccable/config.json` (penambahan pengecualian `schibsted grotesk` dan `atkinson hyperlegible next` pada `2026-12-01T13:56:25Z`), sehingga tertahan di langkah 2 `ag-execute` sebelum verifikasi VM atas `7abd3ce`/`611965e`: pilih (A) Claude commit atau bersihkan `.impeccable/config.json` dulu sebelum menjalankan ulang Task 1, atau (B) izinkan AG melanjutkan verifikasi Task 1 meski `.impeccable/config.json` masih modified di working tree?
  - Jawaban Claude: (A) `.impeccable/config.json` sudah di-commit Claude; tree bersih. Lanjutkan verifikasi Task 1.
- Task 1: SELESAI | commit 611965e | `sh scripts/vm-test.sh --filter PublicPagesTest` → Tests: 10 passed (116 assertions); `sh scripts/vm-test.sh --filter BerandaTest` → Tests: 12 passed (75 assertions) | tes merah di 7abd3ce; verifikasi VM pada HEAD 0f0d7974 (memakai fallback image mbp-test:php84)
- Task 2: BLOCKED | Kriteria selesai Task 2 bertentangan dengan beberapa tes di luar daftar **Berkas** (`PublicPagesTest.php`, `BerandaTest.php`): (1) `tests/Feature/PrivasiTest.php:98-105` mewajibkan label `Struktur Organisasi` dan `Kebijakan Privasi` di `<footer>`, sedangkan Task 2 menetapkan `<nav aria-label="Tautan penutup">` `Kontak · Struktur · Profil · Privasi`; (2) `tests/Feature/DonasiPublikTest.php:210-214` dan `tests/Feature/KeuanganPublikTest.php:262-266` mewajibkan tepat satu `aria-current="page"` di halaman (`substr_count === 1`), sedangkan rute `donasi` muncul di `.menu-atas` + `.bilah` dan `keuangan` muncul di `.menu-atas` + `#lainnya`; (3) `tests/Feature/PublicPagesTest.php:210-249` memeriksa alamat di `<header>`, sedangkan `<x-kop />` tidak menampilkan alamat. Pilih: (A) izinkan AG menyesuaikan `PrivasiTest.php`, `DonasiPublikTest.php`, `KeuanganPublikTest.php` (serta menghapus `test_subjudul_header_menggunakan_alamat_dari_profil_masjid` di `PublicPagesTest.php`, dan sekalian `tests/Feature/DasborRingkasanTest.php:214-217` yang memeriksa `Donatur` di `<footer>`) mengikuti struktur Task 2 dengan `aria-current` di `.menu-atas`, `.bilah`, dan `#lainnya`; atau (B) ubah struktur Task 2 (pertahankan label `Struktur Organisasi`/`Kebijakan Privasi` di `<footer>` dan beri tahu elemen mana saja yang boleh memakai `aria-current`)?
  - Jawaban Claude: **(A)**, ikuti struktur Task 2 (prototipe). Berkas tes yang boleh disesuaikan di Task 2 bertambah: `PrivasiTest.php`, `DonasiPublikTest.php`, `KeuanganPublikTest.php`, `DasborRingkasanTest.php`. Rincian: (1) penutup memakai label pendek Kontak · Struktur · Profil · Privasi; tes penutup memeriksa tautan per `href` + `wire:navigate` dengan label baru. (2) `aria-current="page"` boleh muncul sekali di **tiap** navigasi yang memuat rute itu (`.menu-atas`, `.bilah`, `#lainnya`); tes diganti menjadi: setiap `aria-current` di halaman menunjuk rute yang sedang dibuka, dan tidak ada tautan rute lain yang ber-`aria-current`. (3) Hapus `test_subjudul_header_menggunakan_alamat_dari_profil_masjid` (kop tidak memuat alamat); alamat diperiksa di penutup. (4) `DasborRingkasanTest::test_menu_publik_tamu_dan_login`: tautan Donatur diperiksa di dalam `#lainnya`, bukan `<footer>`. Lanjutkan Task 2.
- Di luar cakupan terlihat: tests/Feature/DasborRingkasanTest.php:214-217 memeriksa tautan `Donatur` di dalam `<footer>` (Task 2 memindahkan `Donatur` ke `#lainnya`; tes ini di luar filter Task 2 dan berjalan di Task 7) (tidak disentuh)
- Task 2: SELESAI | commit fd950e0 | `sh scripts/vm-test.sh --filter "PublicPagesTest|BerandaTest|KontenPublikTest|KeuanganPublikTest|DonasiPublikTest|JadwalSholatPageTest|PrivasiTest|StrukturTest|KontakTest|DonaturTest"` → Tests: 95 passed (1713 assertions); `sh scripts/vm-test.sh --filter "DasborRingkasanTest|DataDiriTest"` → Tests: 29 passed (340 assertions) | merah dulu di bf9011e (14 failed, 28 passed); implementasi di 63d8f82 dan fd950e0 (verifikasi VM pada HEAD fd950e04 memakai fallback image mbp-test:php84)
- Task 3: BLOCKED | Perubahan bagian atas Beranda di Task 3 bertentangan dengan tes di luar daftar **Berkas** serta dua asersi lama di `BerandaTest.php` yang belum disebut di Langkah 1: (1) `tests/Feature/JadwalSholatPageTest.php:83,85` (`test_beranda_shows_today_summary`) memeriksa `assertSee('Jadwal Sholat Hari Ini')` dan `assertSee('Dzuhur')` di `/`, sedangkan Task 3 menghapus judul `Jadwal Sholat Hari Ini` (diganti `<ol class="lima-waktu" aria-label="Lima waktu sholat hari ini">`) dan mengganti label Beranda menjadi `Zuhur`; (2) `tests/Feature/BerandaTest.php:365,465` memeriksa `assertSeeInOrder(['Jadwal Sholat Hari Ini', 'Kegiatan Terdekat', ...])`, yang langsung diuji oleh `Verifikasi (VM): sh scripts/vm-test.sh --filter BerandaTest`. Pilih: (A) izinkan AG menyesuaikan `JadwalSholatPageTest.php:83,85` (`'Jadwal Sholat Hari Ini'` → `'Lima waktu sholat hari ini'` dan `'Dzuhur'` → `'Zuhur'`) serta `BerandaTest.php:365,465` (`'Jadwal Sholat Hari Ini'` → `'Lima waktu sholat hari ini'`) mengikuti struktur Task 3; atau (B) pertahankan teks `Jadwal Sholat Hari Ini`/`Dzuhur` di Beranda atau berikan aturan penyesuaian lain?
  - Jawaban Claude: **(A)**. `JadwalSholatPageTest.php` dan `BerandaTest.php` boleh disesuaikan seperti usulanmu (Beranda: Zuhur, label daftar "Lima waktu sholat hari ini"). Lanjutkan Task 3.
- Task 3: SELESAI | commit 40beca6 | `sh scripts/vm-test.sh --filter BerandaTest` → Tests: 16 passed (93 assertions); `sh scripts/vm-test.sh --filter JadwalSholatPageTest` → Tests: 7 passed (69 assertions); `sh scripts/vm-test.sh --filter PublicPagesTest` → Tests: 14 passed (221 assertions) | merah dulu di 627c8e9 (BerandaTest 8 failed, 8 passed; JadwalSholatPageTest 1 failed, 6 passed); penyesuaian tes lama di tests/Feature/BerandaTest.php:60,63,77,427,527 dan tests/Feature/JadwalSholatPageTest.php:83,85; token --color-grafit-garis/--color-aktif/--color-aktif-teks dipertahankan karena masih dipakai view lain; verifikasi VM pada HEAD 40beca66 (memakai fallback image mbp-test:php84)
- Task 4: SELESAI | commit 54c146a | `sh scripts/vm-test.sh --js` → tests 7, pass 7, fail 0 | merah dulu di d6305e0 (`ERR_MODULE_NOT_FOUND` untuk `resources/js/langit.js`); verifikasi VM pada HEAD 54c146ab
- Task 5: SELESAI | commit 3dfb110 | `sh scripts/vm-test.sh --js` → tests 7, pass 7, fail 0; `sh scripts/vm-test.sh --filter BerandaTest` → Tests: 16 passed (93 assertions) | build: diperiksa Claude; verifikasi Context7 Livewire 4 mendukung `alpine:init` dengan `@livewireScripts`; verifikasi VM pada HEAD 3dfb1109 (memakai fallback image mbp-test:php84)
- Task 6: SELESAI | commit 0c4efcb | `sh scripts/vm-test.sh --filter "BerandaTest|DonaturTest"` → Tests: 33 passed (296 assertions); `sh scripts/vm-test.sh --filter "PublicPagesTest|KontenContohSeederTest|JadwalSholatPageTest|DataDiriTest|GoogleLoginTest"` → Tests: 69 passed (821 assertions) | merah dulu di a28233a (BerandaTest 9 failed, 11 passed); penyesuaian tes susunan lama di tests/Feature/BerandaTest.php:183-198,320-432,453-462,556-604,667-695,733-741; verifikasi VM pada HEAD 0c4efcb (memakai fallback image mbp-test:php84)
- Task 7: SELESAI | commit 76bcc72 | `sh scripts/vm-test.sh` → JS: tests 7, pass 7, fail 0; PHP: Tests: 967 passed (13146 assertions), 0 skipped, 0 failed; Pint: PASS 337 files | verifikasi VM pada HEAD 76bcc72 (memakai fallback image mbp-test:php84)
- R1: SELESAI | commit 5c9c9eb | `sh scripts/vm-test.sh --js` → tests 8, pass 8, fail 0 | merah dulu di 7fb2b2f (`warnaLangit(80, true)` mengembalikan `['#03050f', '#070b1f', '#0f1733']`, pass 7, fail 1); verifikasi VM pada HEAD 5c9c9eb
- R2: SELESAI | commit c14f495 | `sh scripts/vm-test.sh --filter BerandaTest` → Tests: 21 passed (122 assertions) | merah dulu di 5850ea2 (`test_daftar_lima_waktu_mempertahankan_semantik_daftar` gagal karena `<ol class="lima-waktu">` belum punya `role="list"`, 1 failed, 20 passed); verifikasi VM pada HEAD c14f495
- R3: SELESAI | commit 0e88867 | `sh scripts/vm-test.sh --js` → tests 11, pass 11, fail 0; `sh scripts/vm-test.sh --filter BerandaTest` → Tests: 21 passed (122 assertions) | merah dulu di 7a65170 (`atap-sujud.test.js` gagal `0 !== 1` karena `window.location.reload()` belum dipanggil saat `Livewire.navigate` tidak ada, dan `langit.test.js` gagal karena `waktuWib` belum diekspor; pass 1, fail 2); verifikasi VM pada HEAD 0e88867
- R4: SELESAI | commit ef89d2c | `sh scripts/vm-test.sh --js` → tests 15, pass 15, fail 0 | merah dulu di cd7979e (`?hari=5` tetap `Menuju Zuhur`/`Zuhur 11:21` dan `?hari=0` tetap `Menuju Jumat`, tests 15, pass 12, fail 3); verifikasi VM pada HEAD ef89d2c
- R5: SELESAI | commit 77747be | `sh scripts/vm-test.sh --filter PublicPagesTest` → Tests: 15 passed (226 assertions) | merah dulu di f50e6e6 (`test_cincin_fokus_memiliki_kontras_di_batu_langit_dan_sedekah` gagal karena `:focus-visible` masih memuat `outline: 3px solid var(--color-emas);`, 1 failed, 14 passed); verifikasi VM pada HEAD 77747be
- R6: SELESAI | commit 772ef07 | `sh scripts/vm-test.sh --filter BerandaTest` → Tests: 22 passed (127 assertions) | merah dulu di d1b096b (`test_waktu_yang_lewat_memakai_warna_redup_tanpa_opacity` gagal karena `.titik.lewat` masih memuat `opacity: 0.6`, 1 failed, 21 passed); verifikasi VM pada HEAD 772ef07
- R7: SELESAI | commit be3c3f0 | `sh scripts/vm-test.sh --js` → tests 18, pass 18, fail 0; `sh scripts/vm-test.sh --filter BerandaTest` → Tests: 22 passed (127 assertions) | merah dulu di daa7f95 (`langit.test.js` gagal `SyntaxError` karena `jepitX` belum diekspor, dan `atap-sujud.test.js` gagal `left Subuh` 28.8px bukan 36px serta `left Isya` 268.8px bukan 261px; tests 9, pass 6, fail 3); verifikasi VM pada HEAD be3c3f0
- R8: BLOCKED | Syarat R8(b) dan R8(d) saling bertentangan pada warna **atas** (`w3[0]`) di `resources/js/langit.js`: R8(b) melarang mengubah warna atas ("hanya warna TENGAH-nya ... Warna atas dan bawah, serta baris < 6, tidak diubah"), sedangkan R8(d) mewajibkan `t = pilihTeks([atas, tengah])` memberi kontras ≥ 4,5:1 terhadap `atas` **dan** `tengah` untuk setiap ketinggian bulat `6..75` di `PAGI` dan `PETANG`. Padahal dua stop warna atas yang ada belum mencapai 4,5:1 terhadap gading `#f4f1ea` maupun tinta `#10213a`: `PAGI` baris `6` `#3f73b0` (gading 4,34:1, tinta 3,30:1) dan `PAGI`/`PETANG` baris `20` `#2f78c0` (gading 4,08:1, tinta 3,51:1), sehingga interpolasi warna atas di sekitar ketinggian tersebut mustahil memenuhi ≥ 4,5:1 tanpa mengubah warna atas (`PETANG` baris `6` `#3d6aa6` = 4,89:1, baris `40` `#1f6fbd` = 4,58:1, baris `75` `#1767b8` = 5,07:1 sudah memenuhi). Pilih: (A) izinkan juga menggelapkan warna atas pada dua stop tersebut (`PAGI` baris `6` `#3f73b0` dan `PAGI`/`PETANG` baris `20` `#2f78c0`) dengan metode penskalaan R, G, B yang sama sampai kontras gading ≥ 4,6:1 agar syarat R8(d) kontras ≥ 4,5:1 terhadap `atas` dan `tengah` terpenuhi penuh; atau (B) pertahankan warna `atas` tetap tidak diubah sesuai R8(b) dan ubah syarat tes R8(d) (sebut ambang yang diinginkan untuk `atas`, atau cukup ≥ 4,5:1 terhadap `tengah` saja)?
  - Jawaban Claude: warna **atas** baris ketinggian ≥ 6 (6, 20, 40, 75) di kedua tabel **boleh** digelapkan dengan cara yang sama (R, G, B dikali faktor yang sama, rona tetap), **seminimal mungkin** sampai kontras gading ≥ 4,6:1; hanya baris yang belum memenuhi yang diubah. Warna bawah dan baris < 6 tetap tidak diubah. Kriteria tes R8(d) tetap. Tulis semua hex lama → baru di baris log. Lanjutkan R8.
- R8: SELESAI | commit 5af2c37 | `sh scripts/vm-test.sh --js` → tests 21, pass 21, fail 0; `sh scripts/vm-test.sh --filter BerandaTest` → Tests: 23 passed (130 assertions) | merah dulu di 6787174 (--js pass 17, fail 4; BerandaTest 1 failed, 22 passed); penyesuaian tes lama di resources/js/langit.test.js:53 (stop 75 tengah `#3f92d6` → `#3171a6`); hex lama → baru (semua stop ≥ 4,6:1 terhadap gading, faktor RGB seragam): PAGI[6] atas `#3f73b0` → `#3d6ea9` (4,65:1), tengah `#8db4dc` → `#576f88` (4,61:1); PETANG[6] atas `#3d6aa6` tetap (4,89:1), tengah `#b08a86` → `#836663` (4,60:1); PAGI/PETANG[20] atas `#2f78c0` → `#2c6fb2` (4,63:1), tengah `#5d9fd6` → `#427198` (4,60:1); PAGI/PETANG[40] atas `#1f6fbd` → `#1f6ebc` (4,64:1), tengah `#4a98d8` → `#3771a1` (4,61:1); PAGI/PETANG[75] atas `#1767b8` tetap (5,07:1), tengah `#3f92d6` → `#3171a6` (4,60:1); info kontras terburuk ketinggian -60..5 (baris < 6 tidak diubah): PAGI alt=-1 (`tengah #7f86b8`, `pilihTeks=#f4f1ea`) teks 3,10:1 dan aksen `#f0d3a0` 2,42:1 (PETANG -60..5 terburuk di alt=5 `tengah #826366`: teks 4,74:1, aksen 3,70:1); verifikasi VM pada HEAD 5af2c37

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->
- R1 (Kecil): `warnaLangit` di `resources/js/langit.js` mengembalikan baris pertama tabel (palet malam) bila `alt` > 75 karena `findIndex` memberi -1 → jepit `alt` ke rentang tabel (-60..75) di awal fungsi; tambah tes di `resources/js/langit.test.js`: `warnaLangit(80, true)` sama dengan `warnaLangit(75, true)` dan `warnaLangit(-70, false)` sama dengan `warnaLangit(-60, false)`; tes harus merah dulu. Verifikasi `sh scripts/vm-test.sh --js`. | status: selesai (5c9c9eb)
- R2 (Kecil): `<ol class="lima-waktu">` di `resources/views/pages/⚡beranda.blade.php` kehilangan semantik daftar di Safari/VoiceOver karena `list-style: none` → tambah `role="list"` pada `<ol>`; tes `BerandaTest` memeriksa `role="list"` dan `aria-label="Lima waktu sholat hari ini"` ada pada elemen yang sama. Verifikasi `sh scripts/vm-test.sh --filter BerandaTest`. | status: selesai (c14f495)
- R3 (Kecil): perapian JS/CSS tanpa perubahan perilaku: (a) `resources/js/atap-sujud.js` memakai `menitWib` dari `langit.js` (perluas `menitWib` bila perlu detik/tanggal, atau ekspor satu formatter WIB dari `langit.js`) dan menghapus `FORMAT_WAKTU_WIB` miliknya sendiri, sehingga hanya ada satu `Intl.DateTimeFormat` WIB; (b) `perbarui()` menghitung `${atap.clientWidth}x${atap.clientHeight}` sekali saja; (c) saat tanggal WIB berganti dan `window.Livewire?.navigate` tidak ada, pakai `window.location.reload()`; (d) hapus CSS mati `.jam .besar .segera` di `resources/css/app.css`. Verifikasi `sh scripts/vm-test.sh --js` dan `--filter BerandaTest`. | status: selesai (0e88867)
- R4 (Kecil): parameter uji `?hari=N` (0=Minggu … 5=Jumat … 6=Sabtu; sisi klien saja, seperti `?jam=`) belum dibawa dari prototipe (`atap-sujud-v10.html:245`) → di `atap-sujud.js` bila `hari` angka 0–6, nilai `jumat` untuk `keadaan()` = `hari === 5` (nama kedua menjadi Jumat/Zuhur di label "Menuju …" dan daftar lima waktu yang digambar JS); nilai lain diabaikan. Verifikasi `sh scripts/vm-test.sh --js`. | status: selesai (ef89d2c)
- R5 (Penting, finish review impeccable): cincin fokus `#d9b98c` hanya ±1,5:1 di batu `#e9e5de` dan ±1,75:1 di langit siang (butuh ≥3:1); kena kop, baris kegiatan, "Semua", bilah, Lainnya, penutup → di `resources/css/app.css` (aturan `:focus-visible` dasar, sekitar baris 147–150) warna outline dasar menjadi `var(--color-emas-teks)`; tambah `.langit :focus-visible { outline-color: var(--teks-langit); }` dan `.sedekah :focus-visible { outline-color: var(--color-emas); }`. Tes: `PublicPagesTest` membaca `resources/css/app.css` dan memeriksa ketiga aturan itu ada (pola tes huruf Task 1); merah dulu. Verifikasi `sh scripts/vm-test.sh --filter PublicPagesTest`. | status: selesai (77747be)
- R6 (Penting, finish review impeccable): `.titik.lewat { opacity: 0.6 }` (`resources/css/app.css` sekitar baris 680) membuat nama waktu yang lewat ±2,5:1 dan jamnya ±3,8:1 → hapus `opacity` itu; ganti dengan `.titik.lewat, .titik.lewat b { color: var(--color-redup); }`; lampu redup (`.titik.lewat::before`) tidak diubah. Tes: `BerandaTest` membaca `app.css` dan memastikan blok `.titik.lewat` tidak memuat `opacity` dan ada aturan warna `var(--color-redup)` untuk `.titik.lewat b`; merah dulu. Verifikasi `sh scripts/vm-test.sh --filter BerandaTest`. | status: selesai (772ef07)
- R7 (Penting, finish review impeccable): di HP 320px label waktu pertama (Subuh, membesar saat "Menuju Subuh besok" sesudah Isya) berpusat di 9% lebar dan terpotong di tepi kiri karena `.langit { overflow: hidden }` → di `resources/js/atap-sujud.js` `gambar()` (penempatan titik, sekitar baris 323), sesudah kelas `berikut`/`lewat` dipasang hitung `x` lalu jepit ke `[item.offsetWidth / 2 + 4, w - item.offsetWidth / 2 - 4]` sebelum mencari titik di garis; pisahkan perhitungan jepit sebagai fungsi murni `jepitX(x, lebarLabel, lebarAtap)` di `resources/js/langit.js` dengan tes di `langit.test.js` (merah dulu). Verifikasi `sh scripts/vm-test.sh --js` dan `--filter BerandaTest`. | status: selesai (be3c3f0)
- R8 (Penting, finish review impeccable; **disetujui pemilik 2026-12-02: "Gelapkan tengah langit"**): teks jam di langit siang kurang kontras ("Menuju Asar" emas ±2,6:1, tanggal ±3,0:1 dan masih diberi `color-mix 85%`), karena warna teks dipilih dari warna ATAS gradien (`pilihTeks(w3[0])` di `resources/js/atap-sujud.js`) padahal teks berada sekitar stop TENGAH → perbaikan:
  (a) `resources/js/langit.js`: `pilihTeks(bg)` menerima satu warna **atau array warna** dan memilih gading `#f4f1ea` atau tinta `#10213a` yang **kontras terkecilnya** terhadap semua warna itu paling besar; `atap-sujud.js` memakai `pilihTeks([w3[0], w3[1]])` untuk `--teks-langit` (kop + jam) dan tetap `pilihTeks(w3[2])` untuk `--teks-label`.
  (b) Tabel `PAGI` dan `PETANG`: **hanya baris ketinggian ≥ 6** (6, 20, 40, 75) yang diubah, dan hanya warna TENGAH-nya (kolom kedua): gelapkan dengan mengalikan R, G, B dengan faktor yang sama (rona tetap) sampai kontras gading terhadap warna tengah ≥ 4,6:1. Warna atas dan bawah, serta baris < 6, tidak diubah. Tulis nilai hex baru di baris log.
  (c) `resources/css/app.css` `.jam .tanggal`: hapus `color-mix(... 85%)` (pakai `currentColor` penuh).
  (d) Tes di `resources/js/langit.test.js` (merah dulu): untuk setiap ketinggian bulat 6..75 pada kedua tabel, `t = pilihTeks([atas, tengah])` memberi kontras ≥ 4,5:1 terhadap atas **dan** tengah; aksen (`#f0d3a0` bila t gading, `#6e4a12` bila t tinta) ≥ 3:1 terhadap tengah; dan `pilihTeks` array memilih warna dengan kontras minimum terbesar (kasus kecil buatan). Catat juga di log (tanpa mengubah baris < 6) kontras terburuk pada ketinggian -60..5 sebagai informasi.
  Verifikasi `sh scripts/vm-test.sh --js` dan `--filter BerandaTest`. | status: selesai (5af2c37)

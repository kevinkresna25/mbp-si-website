# Halaman Donasi (Atap Sujud): cerita Kampanye, pita Sedekah tiga angka, jamaah per Kampanye — rencana

- **Branch:** `donasi-atap-sujud` (dibuat Claude dari `main` `1293e7e`)
- **Status:** selesai 2026-12-04, merge lokal `2f68298`, deploy uji (lihat Hasil)
- **Keputusan sumber:** spek `docs/superpowers/specs/2026-11-30-publik-dasbor-redesain-design.md` baris **E18** (no. 1–14; no. 11
  mengganti no. 7, no. 13 mengganti catatan cara bayar E15 no. 5); grilling `docs/superpowers/specs/2026-12-04-donasi-grilling.md`.
  Prototipe yang disetujui pemilik: `.impeccable/mocks/decision/donasi-v1.html` (berkas lokal, gitignored, ada di working tree; baca
  dengan `Get-Content` untuk CSS dan markup; fungsi `pita()` dan `halaman()` = acuan struktur; versi yang disetujui = tanpa
  `?transfer=1`).

## Konteks untuk AG

Halaman `/donate` (`resources/views/pages/donasi.blade.php`, komponen Livewire satu berkas, judul "Infaq dan Donasi") masih gaya lama
(`neutral-*`, `max-w-3xl`, judul bagian berikon lengkung = sisa arah "Shaf" yang dilarang `DESIGN.md`). Halaman ditulis ulang mengikuti
prototipe:

- **Kampanye teratas** (`Kampanye::tampil()->first()`): gambar, judul, keterangan **penuh** langsung di batu (tanpa wadah).
- **Pita Sedekah** (satu-satunya wadah berlatar, kelas `.sedekah` yang sudah ada di `app.css`): angka **Terkumpul** besar, lalu **Target**
  dan **Jamaah** (rupiah penuh), jalur progres, "Sampai {tanggal}" bila Kampanye punya `selesai`, "Target tercapai, alhamdulillah." bila
  tercapai, tombol **Sedekah sekarang** ke Dasbor Sedekah, catatan "Masuk dengan akun Google dulu." hanya untuk tamu, keterangan
  "Angka diperbarui setiap ada sedekah tercatat.". Tanpa Kampanye: pita "Infaq untuk masjid" + "Tujuan sedekah Anda pilih di langkah
  berikutnya." + tombol.
- **Kampanye lain** (Kampanye ke-2 dst.): baris bergaris tipis, teks + jalur progres kiri, gambar kecil kanan bila ada, tanpa tombol.
- **Laporan terbuka**: dua baris tautan ke Keuangan dan Donatur.
- Desktop ≥1080px: kiri cerita + Kampanye lain + Laporan terbuka, kanan pita menempel saat gulir; tanpa Kampanye satu kolom 720px.
- **Dihapus** dari halaman: bagian transfer manual/rekening, dan **semua penyebutan cara bayar** (kata "QRIS", "Virtual Account").

Ikut dikerjakan: **jumlah jamaah dihitung per Kampanye** (sekarang Beranda menghitung semua Sedekah QRIS), dipakai Beranda dan Donasi;
kata "QRIS" dihapus dari catatan pita Beranda dan tautan halaman Donatur. Halaman Sedekah dan Transfer Manual di Dasbor **tidak** diubah
(tetap menyebut QRIS).

**Berkas wajib dibaca dulu:** `DESIGN.md` (Colors, Typography, Layout, Components "Pita Sedekah", Do's and Don'ts), prototipe di atas,
`resources/views/pages/donasi.blade.php`, `resources/views/pages/beranda.blade.php` (metode `kampanye()` baris ~134–160, markup pita
Sedekah baris ~380–430), `resources/views/pages/kegiatan.blade.php` (pola halaman Atap Sujud yang sudah jadi), `resources/css/app.css`
(token `@theme` `--color-*`, bagian `/* Beranda Atap Sujud bagian bawah */` untuk `.sedekah`, `.tombol`, `.catatan`, `.progres-jalur`,
`.progres-isi`; bagian `/* Kegiatan */` untuk pola `main:has(...)`), `app/Models/Kampanye.php`, `app/Models/SedekahQris.php`,
`app/Models/KonfirmasiDonasi.php`, `app/Models/KanalDonasi.php`, `app/Support/Qris/DaftarDonatur.php` (`kueriLunasPeriode`, `ringkasan`),
`tests/Feature/DonasiPublikTest.php`, `tests/Feature/BerandaTest.php` (baris ~340–400 dan ~640–660).

**Aturan desain yang mengikat (DESIGN.md):** tanpa kartu atau wadah berlatar selain pita `.sedekah`; tombol Sedekah di pita = gaya
`.sedekah .tombol` yang sudah ada (terang: grafit berhuruf `emas-terang`; gelap: emas berhuruf tinta), jangan dibuat ulang; emas sebagai
teks di atas batu hanya `--color-emas-teks`; isian progres di luar pita `light-dark(#b08850, var(--color-emas))`; target sentuh ≥44px;
gerak hanya di dalam `@media (prefers-reduced-motion: no-preference)` dengan `var(--keluar)`; `:hover` dibungkus `@media (hover: hover)`;
huruf judul `var(--font-judul)`, isi Atkinson; tanpa ikon lengkung di judul bagian. **Pengecualian disengaja:** angka rupiah di pita dan
baris Kampanye lain **tidak** memakai kelas `angka`/`tabular-nums` (titik ribuan tabular di Schibsted Grotesk terlihat renggang
"Rp159 . 250 . 000"; dicek di prototipe), beri komentar CSS satu baris.

**Aturan repo:**

- Git: hanya `git add` + `git commit` di branch `donasi-atap-sujud`; conventional commits; tanpa `Co-Authored-By`/`Generated with`/
  atribusi AI. Tanpa push, merge, rebase, reset, amend.
- Tes hanya di VM lewat `scripts/vm-test.sh` (skill `ag-execute`, "Tes di VM"): `--filter X` untuk PHP, tanpa argumen = suite penuh.
  Hasil tes di Windows tidak dipakai.
- Tanpa dependensi baru (Composer/npm). Teks bahasa Indonesia, salin persis dari rencana ini.
- `modern-web-guidance` dilewati (menggantung di sesi AG); review UI oleh Claude. Skill AG yang boleh: hanya
  `C:\Users\Kevin Kresna\.gemini\config\skills\better-accessibility\SKILL.md` bila perlu. Folder `~/.gemini/skills/`, semua skill
  `antislop*`, dan perintah yang memuat `$` (mis. `$env:`) ditolak izin dan menghentikan run; untuk mencari teks pakai
  `rg "pola" <path>` atau `git grep -n "pola"`.
- Tes lama yang hanya memeriksa teks/markup lama boleh disesuaikan dengan maksud yang sama (sebut berkas:baris di log); tes perilaku
  tidak dilemahkan, kecuali yang perilakunya sengaja diubah rencana ini (disebut di task).
- Berkas di luar daftar "Berkas" tiap task tidak disentuh; temuan lain dicatat di Log sebagai "Di luar cakupan terlihat".
- Waktu selalu `Asia/Jakarta`; tes yang bergantung tanggal memakai `Carbon::setTestNow(...)` seperti tes yang ada.
- Data keuangan: hanya dibaca. Nominal integer rupiah. Tanpa query mentah dengan input pengguna.

## Review Focus

- `jumlahJamaah()`: satu jamaah yang bersedekah QRIS **dan** transfer ke Dana yang sama dihitung sekali; sedekah ke Dana lain, status
  `menunggu`/`dibatalkan`/`ditolak`, dan tanggal di luar rentang Kampanye tidak dihitung; batas akhir hari `selesai` ikut dihitung
  (Task 1).
- Beranda: angka "N jamaah" di pita kini per Kampanye, bukan semua Sedekah QRIS (Task 1).
- Donasi: tidak ada kata `QRIS`, `Virtual Account`, `Transfer Manual`, `rekening`, `Tutup Buku` di HTML halaman, untuk tamu maupun
  yang sudah masuk; catatan "Masuk dengan akun Google dulu." hanya untuk tamu (Task 2).
- Donasi tanpa Kampanye, satu Kampanye (tanpa bagian "Kampanye lain"), tiga Kampanye; Kampanye tanpa gambar; tanpa `selesai` (Task 2).
- Gambar Kampanye teratas tidak `loading="lazy"` (gambar terbesar di layar pertama); gambar Kampanye lain `loading="lazy"` dan `alt=""`
  karena judul ada di sebelahnya (Task 2).

## Task

### Task 1: `Kampanye::jumlahJamaah()` dan pemakaiannya di Beranda

- **Tujuan:** jumlah jamaah berbeda yang bersedekah ke Dana sebuah Kampanye dalam rentang tanggalnya, satu fungsi teruji.
- **Berkas:** `app/Models/Kampanye.php` (ubah), `resources/views/pages/beranda.blade.php` (ubah: metode `kampanye()` saja),
  `tests/Feature/KampanyeJamaahTest.php` (baru), `tests/Feature/BerandaTest.php` (hanya bila asersi jumlah jamaah bergantung pada
  hitungan lama).
- **Langkah:**
  1. Tulis tes dulu (harus GAGAL karena metodenya belum ada), `Carbon::setTestNow('2026-12-04 10:00:00')` WIB. Kampanye A
     `dana_id` = Dana Pembangunan, `mulai` 2026-11-01, `selesai` 2026-12-31. Dana lain = Infaq.
     - `test_menghitung_jamaah_berbeda_dari_qris_dan_transfer`: user U1 Sedekah QRIS `lunas` 2×  ke Pembangunan (`lunas_at` 2026-11-10,
       2026-12-01); U2 QRIS `lunas` ke Pembangunan; U1 juga KonfirmasiDonasi `diterima` lewat Kanal Donasi ber-Dana Pembangunan
       (`tanggal_transfer` 2026-11-20); U3 KonfirmasiDonasi `diterima` lewat Kanal Pembangunan → `jumlahJamaah()` = 3.
     - `test_tidak_menghitung_dana_lain_status_lain_dan_di_luar_rentang`: U4 QRIS lunas ke Infaq; U5 QRIS `menunggu` dan U6 QRIS
       `dibatalkan` ke Pembangunan; U7 KonfirmasiDonasi `menunggu`, U8 `ditolak` lewat Kanal Pembangunan; U9 QRIS lunas Pembangunan
       `lunas_at` 2026-10-31 23:59:59 → `jumlahJamaah()` = 0.
     - `test_akhir_hari_selesai_ikut_dihitung`: Kampanye B `mulai` 2026-11-01 `selesai` 2026-11-30; QRIS lunas `lunas_at`
       2026-11-30 23:30:00 dihitung, 2026-12-01 00:00:00 tidak → 1. Kampanye tanpa `selesai` menghitung sampai sekarang.
     - Buat data dengan factory/`create` seperti tes Donasi/QRIS yang ada (lihat `tests/Feature/DonasiPublikTest.php`,
       `tests/Feature/DasborSedekahTest.php`).
  2. Implementasi `public function jumlahJamaah(): int` di `Kampanye`: rentang `[mulai 00:00, (selesai ?? hari ini) + 1 hari 00:00)`;
     gabungan `user_id` dari `SedekahQris` (`status` = `StatusSedekahQris::Lunas`, `dana_id` = `$this->dana_id`, `lunas_at` dalam rentang)
     dan `KonfirmasiDonasi` (`status` = `StatusKonfirmasi::Diterima`, kanal dengan `dana_id` = `$this->dana_id` lewat `whereHas` atau
     join, `tanggal_transfer` dalam rentang tanggal `mulai`..`selesai ?? hari ini`); hasil = jumlah `user_id` unik. Query builder Eloquent
     (tanpa string SQL berisi input). PHPDoc satu baris yang menyebut kedua sumber.
  3. Beranda `kampanye()`: `'jamaah' => $kampanye->jumlahJamaah()` menggantikan `DaftarDonatur::ringkasan(...)['donatur']`; hapus
     `use` yang tidak terpakai lagi.
  4. Tes LULUS, termasuk `BerandaTest`.
- **Kriteria selesai:** tiga tes baru lulus; `rg "ringkasan\(PeriodeDonatur::Semua" resources/views/pages/beranda.blade.php` kosong;
  `BerandaTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "KampanyeJamaah|BerandaTest"`
- **Di luar cakupan:** markup Beranda dan Donasi (Task 2–3); `DaftarDonatur` tidak diubah.

### Task 2: Halaman Donasi baru

- **Tujuan:** isi `/donate` sesuai prototipe dan E18.
- **Berkas:** `resources/views/pages/donasi.blade.php` (ubah), `resources/css/app.css` (tambah bagian `/* Donasi */` di akhir berkas),
  `tests/Feature/DonasiPublikTest.php` (sesuaikan).
- **Langkah:**
  1. Sesuaikan tes dulu (harus GAGAL dengan halaman lama):
     - `test_donasi_tanpa_kampanye_dan_kanal`: judul `<title>` tetap; tampil `Infaq dan Donasi`, `Infaq untuk masjid`,
       `Tujuan sedekah Anda pilih di langkah berikutnya.`, `Sedekah sekarang`, `href="{Sedekah::getUrl()}"`, `Laporan terbuka`,
       `Laporan keuangan` dengan `href="{route('keuangan')}"`, `Daftar donatur` dengan `href="{route('donatur')}"`; tamu melihat
       `Masuk dengan akun Google dulu.`. Tidak tampil (`assertDontSee`, juga dengan `false` untuk HTML): `QRIS`, `Virtual Account`,
       `Transfer Manual`, `rekening`, `Tutup Buku`, `Kampanye lain`, `Terkumpul`, path lengkung `M2 12V8a6 6 0 0 1 12 0v4`.
     - Tes baru `test_pengguna_masuk_tidak_melihat_catatan_masuk`: `actingAs` jamaah berdata diri → tidak tampil
       `Masuk dengan akun Google dulu.`, tetap tampil `Sedekah sekarang`.
     - `test_menampilkan_kampanye_dan_target_tercapai` (sesuaikan, tiga Kampanye seperti sekarang + satu tercapai): Kampanye teratas
       tampil judul (di `<h2`), keterangan, gambar `route('donasi.kampanye.gambar', ...)` dengan `alt="{judul}"` **tanpa**
       `loading="lazy"`; pita memuat `Terkumpul`, `Rupiah::format(terkumpul)`, `Target`, `Rupiah::format(target)`, `Jamaah` + angka
       `jumlahJamaah()`, `role="progressbar"` dengan `aria-valuetext="{Rupiah::format(terkumpul)} dari {Rupiah::format(target)}"`
       (+ ` · Target tercapai` bila tercapai), `Angka diperbarui setiap ada sedekah tercatat.`; `Sampai 31 Desember 2027` bila
       `selesai` 2027-12-31, tidak ada kata `Sampai ` bila `selesai` null; `Target tercapai, alhamdulillah.` hanya bila tercapai.
       Bagian `Kampanye lain` memuat Kampanye ke-2 dst. berurutan (`assertSeeInOrder`), tiap baris `{Rupiah::format(terkumpul)}`,
       `dari {Rupiah::format(target)}`, `{n} jamaah`, `Target tercapai` bila tercapai; gambar Kampanye lain `loading="lazy"` `alt=""`.
     - Tes baru `test_satu_kampanye_tanpa_bagian_kampanye_lain`: satu Kampanye → tidak tampil `Kampanye lain`.
  2. Komponen: computed `daftarKampanye` tetap (tambah `'jamaah' => $kampanye->jumlahJamaah()`). Hapus `use` `TransferManual` dan
     yang tidak terpakai.
  3. Markup mengikuti `halaman()` dan `pita()` di prototipe, kelas berawalan `donasi-` kecuali kelas pita yang dipakai ulang:
     - Pembungkus `<div class="donasi">`; CSS `main:has(.donasi)` meniru pola halaman Kegiatan (lebar `--maks`, `--tepi`).
     - `<h1>Infaq dan Donasi</h1>`, lalu `<div class="donasi-susun">` (tambah kelas `donasi-tanpa` bila tidak ada Kampanye).
     - Kampanye teratas: `<article class="donasi-cerita" aria-labelledby=...>` gambar (bila ada, `aspect-ratio: 2/1`, `object-fit:
       cover`, `object-position: 50% 30%`, radius 12px), `<h2>` judul, `<p>` keterangan `whitespace: pre-line`.
     - Pita: `<section class="sedekah donasi-pita" aria-label="Sedekah untuk {judul}">`: `<dl>` dengan `Terkumpul` (dd besar 800
       2rem), lalu `Target` dan `Jamaah` dua kolom bergaris pemisah; `.progres-jalur`/`.progres-isi` dengan `role="progressbar"`
       (`aria-valuemin/max/now`, `aria-valuetext`, `aria-label="Progres {judul}"`) **di luar** `<dl>`; `<p>Sampai {selesai j F Y}</p>`;
       `<p>Target tercapai, alhamdulillah.</p>` (700); `<a class="tombol" href="{Sedekah::getUrl()}">Sedekah sekarang</a>`;
       `@guest<p class="catatan">Masuk dengan akun Google dulu.</p>@endguest`; `<p>Angka diperbarui setiap ada sedekah tercatat.</p>`
       dengan garis atas `--pita-garis`. Tiga angka sejajar lewat `container: donasi-pita / inline-size` +
       `@container donasi-pita (min-width: 520px)` (kolom `1.3fr 1fr 1fr`, `align-items: start`, Terkumpul 1.6rem), bukan media query
       layar. Tanpa Kampanye: `<section class="sedekah donasi-pita" aria-labelledby=...>` `<h2>Infaq untuk masjid</h2>`, `<p>` kalimat
       tujuan, tombol, catatan tamu.
     - Kampanye lain (bila ≥2): `<section class="donasi-bagian donasi-lain">` `<h2>Kampanye lain</h2>` `<ul>`; tiap `<li>` grid
       `minmax(0,1fr) auto` (satu kolom bila tanpa gambar): `<h3>` judul, jalur progres 6px (`role="progressbar"`, label sama),
       `<p>` `<b>{terkumpul}</b> dari {target} · {n} jamaah` (+ ` · <strong>Target tercapai</strong>`), gambar 84×84 radius 10px.
     - `<nav class="donasi-bagian" aria-labelledby=...>` `<h2>Laporan terbuka</h2>`, dua `<a class="donasi-baris" wire:navigate>`:
       `Laporan keuangan` / `Pemasukan dan pengeluaran masjid tiap bulan.` dan `Daftar donatur` / `Jamaah yang sudah bersedekah.`,
       panah kanan SVG `aria-hidden="true"` warna `--color-emas-teks`, tinggi ≥44px, garis antarbaris.
  4. CSS `/* Donasi */` dengan nilai dari prototipe. HP: pita selebar layar (perilaku `.sedekah` yang ada). `.donasi-pita` di dalam
     `.donasi` tidak mewarisi aturan susunan Beranda (`.isi .sedekah { order }` dsb.); periksa dengan mencari `.sedekah` di `app.css`.
     Desktop ≥1080px: `.donasi-susun` grid `1.6fr minmax(360px,1fr)` gap 64px, semua anak kolom 1, `.donasi-pita` kolom 2
     `grid-row: 1 / span 9`, `position: sticky; top: 20px`; `.donasi-tanpa` satu kolom `minmax(0,720px)` dengan pita statis di atas.
     Bagian sesudah pita tanpa garis atas. Animasi isian progres (opsional) hanya di `prefers-reduced-motion: no-preference`.
  5. Tes LULUS. Bangun aset lewat `scripts/vm-test.sh` (skill ag-execute) tanpa galat.
- **Kriteria selesai:** `DonasiPublikTest` lulus; `rg -n "neutral-|lengkung|QRIS|TransferManual" resources/views/pages/donasi.blade.php`
  kosong; build aset lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter DonasiPublikTest` lalu build aset (resep ag-execute).
- **Di luar cakupan:** halaman detail Kampanye (tidak ada), Dasbor Sedekah/Transfer Manual, `DESIGN.md` (diperbarui Claude).

### Task 3: Hapus penyebutan cara bayar di Beranda dan Donatur

- **Tujuan:** halaman publik tidak menyebut QRIS (E18 no. 13–14).
- **Berkas:** `resources/views/pages/beranda.blade.php` (ubah: catatan pita), `resources/views/pages/donatur.blade.php` (ubah: teks
  tautan di kepala saja), `tests/Feature/BerandaTest.php` (sesuaikan baris ~375–395), tes Donatur yang ada bila memeriksa teks tautan.
- **Langkah:**
  1. Sesuaikan tes dulu (harus GAGAL): tamu di Beranda melihat `<p class="catatan">Masuk dengan akun Google dulu.</p>` (regex seperti
     sekarang tanpa `Lewat QRIS. `); pengguna masuk tidak punya elemen `class="catatan"` di pita; Beranda tidak memuat `QRIS`. Halaman
     `/donors` memuat tautan `Sedekah sekarang` ke `route('donasi')` dan tidak memuat `Sedekah lewat QRIS`.
  2. Beranda: `@guest<p class="catatan">Masuk dengan akun Google dulu.</p>@endguest` (hapus cabang `@else`). Donatur: teks tautan
     `Sedekah lewat QRIS` → `Sedekah sekarang`, kelas dan atribut lain tetap.
  3. Tes LULUS.
- **Kriteria selesai:** `rg -n "QRIS" resources/views/pages` kosong; tes Beranda dan Donatur lulus. `tests/Feature/DasborSedekahTest.php`
  dan `DasborTransferTest.php` tidak diubah (Dasbor tetap menyebut QRIS).
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "BerandaTest|Donatur"`
- **Di luar cakupan:** redesain halaman Donatur.

### Task 4: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh), tes JS (`--js`), dan lint Pint lewat skrip yang sama (skill vm-test).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed/skipped dicatat di log.

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->

- Task 1: SELESAI | commit bf0421e | `sh scripts/vm-test.sh --filter "KampanyeJamaah|BerandaTest"` → Tests: 33 passed (269 assertions) | merah dulu (3b86746): Call to undefined method App\Models\Kampanye::jumlahJamaah(); `BerandaTest.php` tidak perlu diubah; `use` `DaftarDonatur`/`PeriodeDonatur` di `beranda.blade.php` tetap dipakai `donaturTerbaru()`
- Task 2: SELESAI | commit 4260dac | `sh scripts/vm-test.sh --filter DonasiPublikTest` → Tests: 6 passed (143 assertions) | merah dulu (1f3733a): 5 failed, 1 passed (`To contain: Infaq untuk masjid`, `Sedekah sekarang`, `Kampanye lain`, `Terkumpul`, `aria-valuetext`); `tests/Feature/DonasiPublikTest.php:401-403` (`test_tidak_memuat_nama_donatur_dan_catatan`) disesuaikan dari teks lama ke nominal + `aria-valuetext` baru; `git grep -En "neutral-|lengkung|QRIS|TransferManual" resources/views/pages/donasi.blade.php` nihil; catatan: `scripts/vm-test.sh` tidak menjalankan `npm run build` (aset Vite dibangun di image deploy sesuai `tests/TestCase.php:15`)
- Di luar cakupan terlihat: tests/Feature/DasborTransferTest.php:62-114 (`test_donasi_publik_tanpa_rekening_dan_qris`) memeriksa teks lama di `/donate` (`Sedekah lewat QRIS`, `Sedekah Sekarang`, `Transfer Manual`) sehingga akan gagal pada suite penuh Task 4 jika tidak disesuaikan (tidak disentuh)
- Task 3: SELESAI | commit c6eb0d8 | `sh scripts/vm-test.sh --filter "BerandaTest|Donatur"` → Tests: 45 passed (454 assertions) | merah dulu (59e79e4): 2 failed, 43 passed (`BerandaTest`: `Not to contain: QRIS`; `DonaturTest`: `Not to contain: Sedekah lewat QRIS`); `tests/Feature/BerandaTest.php:372-398` disesuaikan (catatan tamu tanpa QRIS, tanpa `.catatan` untuk pengguna masuk, tanpa `QRIS`); `tests/Feature/DonaturTest.php:468-476` ditambahkan pemeriksaan tautan `Sedekah sekarang` ke `route('donasi')` dan tanpa `Sedekah lewat QRIS`/`QRIS`; `git grep -n "QRIS" resources/views/pages` nihil
- Task 4: BLOCKED | Pada commit `7b9436e`: `sh scripts/vm-test.sh --js` lulus (69 passed, 0 failed, 0 skipped), tetapi `sh scripts/vm-test.sh` gagal 1 dari 1014 tes (`Tests: 1 failed, 1013 passed (13993 assertions)`, 0 skipped; `vendor/bin/pint --test` belum sempat jalan karena `php artisan test` gagal lebih dulu) pada `tests/Feature/DasborTransferTest.php:62-114` (`test_donasi_publik_tanpa_rekening_dan_qris`, gagal di baris 94 `To contain: Sedekah lewat QRIS`; baris 95–96, 99–101, 111 juga memeriksa teks lama `/donate`: `Sedekah Sekarang`, `Transfer Manual`, `TransferManual::getUrl()`). Rencana baris 61 melarang menyentuh berkas di luar daftar Berkas dan baris 179–180 melarang mengubah `DasborTransferTest.php`. Apakah `tests/Feature/DasborTransferTest.php:62-114` boleh disesuaikan ke `/donate` baru (pertahankan asersi tanpa kebocoran rekening/kanal/QRIS, ganti asersi teks lama menjadi `Sedekah sekarang` + `assertDontSee` QRIS/`Transfer Manual`), atau dipindah/dihapus?

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->

## Hasil

- AG: Task 1–3 selesai dan di-approve reviewer AG; Task 4 BLOCKED karena `DasborTransferTest::test_donasi_publik_tanpa_rekening_dan_qris`
  masih memeriksa teks `/donate` lama (kekeliruan rencana, bukan keputusan produk). Claude menyesuaikannya (`3346a4a`): asersi
  tanpa kebocoran rekening/kanal/rute QRIS tetap, ditambah `assertDontSee` QRIS dan Transfer Manual.
- Code review: Spec bersih (ambang 520px container query memang sesuai catatan prototipe). Standards: isian progres Kampanye lain
  mode gelap memakai `emas` di atas batu (melanggar Aturan Emas Adalah Cahaya) → gading (`5bca2bf`); `DESIGN.md` diperbarui
  (`2f68298`): pita Donasi, tanpa cara bayar di halaman publik, pengecualian tabular rupiah. Review keamanan (satu agen, diff
  `main...donasi-atap-sujud`): tanpa temuan.
- Suite VM `2f68298`: PHP 1014 lulus (14006 asersi); Pint bersih di `3346a4a` (sesudahnya hanya CSS dan md); JS 69 (run AG, JS tidak berubah).
- Merge lokal ff `2f68298`. Deploy uji `2f68298`, tanpa migrasi; image rollback `mbp-website:pre-donasi` (= `c4ebec2`), cadangan
  `~/backups/mbp-*-pre-donasi-20261204-072024.*`. Dilihat lewat tangkapan layar situs uji: HP 360 dan desktop 1440 (mode gelap).
- Dicatat, tidak diubah: duplikasi CSS/Blade kecil (progressbar dua kali, gaya gambar mirip `.kampanye-gambar`, dua baris tautan),
  literal `'Asia/Jakarta'` di `Kampanye::jumlahJamaah` (ada `SedekahQris::TIMEZONE`), satu kueri jamaah per Kampanye; route
  gambar Kampanye hanya memeriksa `aktif`, bukan rentang tanggal (kode lama, risiko rendah).
- Belum teruji: mode terang di situs uji (pita terang sudah teruji di Beranda), keadaan tanpa Kampanye dan beberapa Kampanye di situs
  uji (hanya lewat tes dan prototipe), pembaca layar.

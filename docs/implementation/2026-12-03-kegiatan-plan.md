# Halaman Kegiatan (Atap Sujud): agenda bergaris waktu, tab di HP, detail baru — rencana

- **Branch:** `kegiatan-atap-sujud` (dibuat Claude dari `main` `1b8ba4a`)
- **Status:** selesai 2026-12-04: Task 1–6 + R1–R4 oleh AG (semua approve), diperiksa Claude di VM pada `80c01ce` (PHP 1008 passed, JS 69, Pint bersih); code review Standards + Spec (temuan lain dicatat di Hasil)
- **Keputusan sumber:** spek `docs/superpowers/specs/2026-11-30-publik-dasbor-redesain-design.md` baris **E17** (no. 1–20; no. 18
  mengganti no. 2); grilling `docs/superpowers/specs/2026-12-03-kegiatan-grilling.md`. Prototipe yang disetujui pemilik:
  `.impeccable/mocks/decision/kegiatan-v1.html` (berkas lokal, gitignored, ada di working tree; baca dengan `Get-Content` untuk CSS
  dan markup; versi yang disetujui = tampilan dengan `?agenda=ringkas`).

## Konteks untuk AG

Halaman `/events` (`resources/views/pages/kegiatan.blade.php`) dan `/events/{slug}` (`resources/views/pages/kegiatan-detail.blade.php`),
keduanya komponen Livewire satu berkas, masih gaya lama (`neutral-*`, `max-w-3xl`, judul bagian berikon lengkung = sisa arah "Shaf"
yang dilarang `DESIGN.md`, lencana "Libur" berbingkai). Keduanya ditulis ulang mengikuti prototipe:

- **Daftar:** judul "Kegiatan" + tautan Galeri; **Agenda** 30 hari sebagai garis waktu tegak bertitik (blok tanggal hanya di baris
  pertama tiap tanggal, "Hari ini"/"Besok", baris hari ini berpita `--sorot` dengan titik emas); **agenda ringkas**: Kegiatan rutin
  pekanan (tanpa `pekan`) tidak masuk agenda kecuali tanggal itu Libur; **Kegiatan rutin** urut kemunculan berikutnya; **Sudah lewat**
  dikelompokkan per bulan. Di <1080px ketiganya jadi **tab** (satu lintasan, menempel saat gulir); ≥1080px dua kolom tanpa tab.
- **Detail:** tanggal berikutnya bertumpuk di samping judul, waktu besar + pola hari, baris Pemateri/Tema/Tempat, tombol **Bagikan**,
  Keterangan, poster (HP sesudah info; desktop kolom kiri), "5 jadwal berikutnya" dengan pita pada jadwal berikutnya yang tidak Libur,
  keadaan "Sudah berlangsung", "Buka di peta" untuk tempat di luar masjid.

**Berkas wajib dibaca dulu:** `DESIGN.md` (Colors, Typography, Layout, Do's and Don'ts), prototipe di atas,
`resources/views/pages/kegiatan.blade.php`, `resources/views/pages/kegiatan-detail.blade.php`, `resources/views/pages/beranda.blade.php`
(baris 160–240 helper kegiatan, baris 322–370 markup "Kegiatan terdekat"), `resources/views/pages/jadwal-sholat.blade.php` (pola
halaman Atap Sujud + `x-data`), `resources/css/app.css` (`@theme` token `--color-*`, `--sorot` di `:root`, bagian `/* Jadwal Sholat */`
mulai `main:has(.jadwal)`), `resources/js/app.js`, `resources/js/jadwal-sholat.js` + `resources/js/jadwal-sholat.test.js` (pola Alpine
+ `node:test`), `app/Support/JadwalKegiatan.php`, `app/Support/JadwalItem.php`, `tests/Feature/KontenPublikTest.php` (baris 45–360),
`tests/Feature/JadwalKegiatanTest.php`.

**Aturan desain yang mengikat (DESIGN.md):** tanpa kartu atau wadah berlatar, kecuali pita sorotan `var(--sorot)` (sudah ada di
`:root`) untuk "hari ini"/"jadwal berikutnya" dan blok tanggal detail; emas sebagai teks di atas batu hanya `--color-emas-teks`,
`--color-emas`/`--color-emas-terang` hanya untuk cahaya (titik hari ini); setiap jam/tanggal memakai kelas `angka`
(`font-variant-numeric: tabular-nums`); target sentuh ≥44px; gerak hanya di dalam `@media (prefers-reduced-motion: no-preference)`
dengan `var(--keluar)`; efek `:hover` di CSS biasa dibungkus `@media (hover: hover)`; huruf judul `var(--font-judul)` (Schibsted
Grotesk), isi Atkinson; tanpa ikon lengkung di judul bagian.

**Aturan repo:**

- Git: hanya `git add` + `git commit` di branch `kegiatan-atap-sujud`; conventional commits; tanpa `Co-Authored-By`/`Generated with`/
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
- Waktu selalu `Asia/Jakarta`; tes yang bergantung tanggal memakai `Carbon::setTestNow(...)` seperti tes yang ada.

## Review Focus

- Agenda ringkas: rutin pekanan (`pekan` null/kosong) hilang dari agenda tetapi tanggal Liburnya tetap muncul; rutin berpekan dan
  Kegiatan sekali tetap muncul; batas 30 hari dan pemotongan jumlah item terjadi **sesudah** penyaringan (Task 1).
- `?bagian=` sampah (`abc`, kosong, `LEWAT`) → tab Agenda; pindah halaman arsip menjadikan tab Sudah lewat aktif, sehingga render ulang
  Livewire tidak menyembunyikan panel yang sedang dibaca (Task 3).
- Tanpa JS di HP: panel terpilih (dari `?bagian`) tampil, panel lain tersembunyi; di ≥1080px semua panel tampil walau ada atribut
  `hidden` (Task 3).
- Detail Kegiatan rutin yang jadwal berikutnya Libur: tanggal besar = jadwal berikutnya yang **tidak** Libur, pita "5 jadwal" juga di
  baris itu; Kegiatan yang tidak punya jadwal lagi → "Sudah berlangsung" tanpa pita (Task 4).
- "Buka di peta" tidak muncul untuk tempat kosong atau sama dengan nama masjid (perbandingan tanpa beda huruf besar/kecil) (Task 4).

## Task

### Task 1: Fungsi bersama di `JadwalKegiatan` (agenda ringkas, urutan rutin, pola hari, helper baris)

- **Tujuan:** logika halaman Kegiatan dan Beranda di satu tempat dan teruji, sebelum markup diubah.
- **Berkas:** `app/Support/JadwalKegiatan.php` (ubah), `resources/views/pages/beranda.blade.php` (ubah: pakai helper baru, hapus
  metode `judulKegiatan`, `pemateriKegiatan`, `tempatKegiatan`, `awalanHariKegiatan` dari komponen), `config/masjid.php` (tambah
  `'kota' => 'Surabaya'`), `tests/Feature/JadwalKegiatanTest.php` (tambah tes), `tests/Feature/BerandaTest.php` (hanya bila memanggil metode
  yang dihapus).
- **Langkah:**
  1. Tulis tes dulu (harus GAGAL karena metodenya belum ada):
     - `test_agenda_ringkas_menyembunyikan_rutin_pekanan_kecuali_libur`: data 2026-12-03 10:00 WIB (Kamis). Rutin pekanan Senin+Rabu
       `badal asar` tanpa `pekan`; rutin Ahad `pekan [2,4]` `badal subuh`; Kegiatan sekali 2026-12-20 08:00; Libur rutin pekanan
       2026-12-09 alasan "Pengurus rapat". `JadwalKegiatan::agenda()` (30 hari) berisi Kegiatan sekali, Ahad 13 dan 27 Desember, dan
       **hanya** satu baris rutin pekanan yaitu 2026-12-09 dengan `libur` terisi.
     - `test_agenda_memotong_jumlah_sesudah_penyaringan`: 60 kemunculan rutin pekanan harian (hari 1–7) + 1 Kegiatan sekali pada hari
       ke-25 → Kegiatan sekali tetap ada di `agenda()`.
     - `test_rutin_urut_kemunculan_berikutnya`: tiga rutin (Jumat, Senin, Ahad pekan ke-2) pada 2026-12-03 → `JadwalKegiatan::urutRutin($koleksi)`
       mengembalikan urutan Jumat (4 Des), Senin (7 Des), Ahad (13 Des); rutin tanpa jadwal berikutnya di akhir.
     - `test_pola_hari_tanpa_waktu`: `polaHari()` = `Setiap Ahad` (rutin Ahad), `Ahad pekan ke-2 dan ke-4`, `Setiap hari`,
       `Setiap Senin dan Rabu sampai 28 Oktober 2026` (dengan `sampai`); Kegiatan sekali → string kosong. `kalimat()` tidak berubah
       (tes lama tetap lulus).
     - `test_helper_baris_kegiatan`: `judulDenganTema` (`Judul: Tema` / `Judul` bila tema kosong atau spasi), `pemateri` (null bila
       kosong), `tempatLuarMasjid` (null bila kosong atau sama dengan `config('masjid.nama')` tanpa beda huruf besar/kecil),
       `awalanHari($mulai)` (`Hari ini`, `Besok`, null), `urlPeta($kegiatan)` =
       `https://www.google.com/maps/search/?api=1&query=` + `rawurlencode("{tempat}, Surabaya")` (kota dari `config('masjid.kota')`),
       null bila `tempatLuarMasjid` null.
  2. Implementasi di `JadwalKegiatan` (static, publik):
     - `agenda(int $hari = 30, int $maks = 60): Collection` = `terdekat($hari, PHP_INT_MAX)` lalu buang item yang Kegiatannya rutin,
       `pekan` null/kosong, dan `libur === null`; lalu `take($maks)->values()`.
     - `urutRutin(Collection $kegiatan): Collection` urut menurut `berikutnya($k)?->mulai` (null di akhir), lalu `judul`, lalu `id`.
     - `polaHari(Kegiatan $k): string` = bagian hari/pekan dari `kalimat()` tanpa teks waktu (refaktor `kalimat()` agar keduanya
       memakai potongan yang sama; keluaran `kalimat()` tetap persis).
     - `judulDenganTema`, `pemateri`, `tempatLuarMasjid`, `awalanHari(CarbonImmutable $mulai): ?string` (pakai `self::sekarang()`),
       `urlPeta` sesuai tes; isi tiga yang pertama dipindah dari Beranda tanpa mengubah perilakunya.
  3. Beranda: ganti `$this->judulKegiatan(...)` dst. dengan `JadwalKegiatan::...`; hapus empat metode lama dari komponen Beranda.
  4. Tes LULUS, termasuk `BerandaTest`.
- **Kriteria selesai:** tes baru lulus; `rg "function (judulKegiatan|pemateriKegiatan|tempatKegiatan|awalanHariKegiatan)" resources`
  kosong; `BerandaTest` lulus tanpa melemahkan asersi.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "JadwalKegiatan|BerandaTest"`
- **Di luar cakupan:** markup halaman Kegiatan (Task 2–4).

### Task 2: Daftar `/events`: agenda bergaris waktu, Kegiatan rutin, Sudah lewat per bulan

- **Tujuan:** isi halaman daftar sesuai prototipe (tanpa tab dulu; tab di Task 3).
- **Berkas:** `resources/views/pages/kegiatan.blade.php` (ubah), `resources/css/app.css` (tambah bagian `/* Kegiatan */` di akhir
  berkas), `tests/Feature/KontenPublikTest.php` (sesuaikan `test_halaman_kegiatan_menampilkan_akan_datang_libur_rutin_dan_lewat` dan
  `test_paginasi_dan_keadaan_kosong_kegiatan`).
- **Langkah:**
  1. Sesuaikan tes dulu (harus GAGAL):
     - Judul bagian: `Agenda` (dengan keterangan `30 hari ke depan`), `Kegiatan rutin`, `Sudah lewat`; id heading `agenda-heading`,
       `kegiatan-rutin-heading`, `sudah-lewat-heading` (ganti `akan-datang-heading`); asersi urutan `assertSeeInOrder` diganti ke
       judul baru. Tidak ada `<svg` lengkung `M2 12V8a6 6 0 0 1 12 0v4` di halaman.
     - Agenda memakai `JadwalKegiatan::agenda()`: Kegiatan rutin pekanan **tidak** muncul di bagian agenda (asersi lama "bagian akan
       datang tidak memuat ba'da Subuh" dipertahankan dengan heading baru); tanggal Libur rutin pekanan **muncul** dengan kata `Libur`
       dan `Alasan: Renovasi aula` (ganti asersi `Alasan Libur:` di halaman ini).
     - Baris hari ini berkelas `kini`, besok berlabel `Besok`; satu tanggal dengan dua Kegiatan hanya punya satu blok tanggal
       (hitung `class="tgl"` di dalam grup tanggal itu = 1).
     - Bagian Sudah lewat punya judul bulan (mis. `November 2026`) sebelum judul Kegiatan bulan itu, urutan terbaru dulu.
     - Paginasi, keadaan kosong, `scrollIntoView` ke `sudah-lewat-heading`: tetap seperti tes lama.
  2. Tulis ulang markup daftar mengikuti prototipe (fungsi `daftar()` di prototipe = acuan struktur, kelas boleh diberi awalan
     `kegiatan-` agar tidak bentrok dengan Beranda):
     - Pembungkus `<div class="kegiatan">`; CSS `main:has(.kegiatan)` meniru `main:has(.jadwal)` (lebar `--maks`, `--tepi`).
     - Kepala: `<h1>Kegiatan</h1>` + tautan `Galeri` ke `route('galeri')` (`wire:navigate`).
     - Agenda: `<ol>` per tanggal (`<li class="hari">`, `aria-current="date"` + kelas `kini` untuk hari ini, `besok` untuk besok):
       titik (`aria-hidden="true"`), blok tanggal (`<b class="angka">` angka tanggal, label `Hari ini`/`Besok`/singkatan hari
       `translatedFormat('D')` seperti Beranda), lalu `<ul>` baris Kegiatan: `<h3>` tautan judul (`judulDenganTema`) ke detail
       (`wire:navigate`, seluruh baris dapat diklik lewat `::after inset:0` seperti prototipe), `<p class="meta">` berisi waktu
       (`formatWaktu`, kelas `angka`) **atau** `Libur` tebal, lalu pemateri (tebal) dan `tempatLuarMasjid` bila ada; pemisah "· " lewat
       CSS `::before` dengan `content: "· " / ""`. Libur dengan alasan: `<p class="alasan">Alasan: {alasan}</p>`. Saat bulan berganti di
       tengah agenda: `<li class="bulan-label">Januari 2027</li>`.
     - Kegiatan rutin: `urutRutin()` dari Kegiatan rutin aktif yang ada sekarang; tiap baris judul (tautan), `kalimat()`, lalu pemateri
       dan `tempatLuarMasjid`.
     - Sudah lewat: data paginasi yang ada (12 per halaman) dikelompokkan per bulan `COALESCE(sampai, mulai)` di tampilan, judul bulan
       `<h3>` (mis. `November 2026`); baris: judul (tautan) + `kalimat()` untuk rutin atau `formatTanggalDenganHari(mulai)` untuk sekali;
       `<x-paginasi>` tetap (komponen itu sudah tidak tampil bila hanya satu halaman).
     - Keadaan kosong tiga bagian: teks lama dipertahankan.
  3. CSS di `app.css` bagian `/* Kegiatan */`, nilai dari prototipe (`.agenda::before` garis 2px `--color-garis`, `.titik` 12px,
     `.hari.kini` pita `var(--sorot)` radius 14px + titik `--color-emas-terang` berbingkai `--color-emas-teks`, blok tanggal 48px,
     `.bulan-label`, `.meta`, `.alasan`, daftar rutin/lewat bergaris). Desktop ≥1080px: `.kegiatan-susun` dua kolom
     `1.6fr minmax(320px,1fr)` gap 64px, rutin menempel (`position: sticky; top: 20px`), Sudah lewat selebar penuh dengan daftar
     dua kolom (`columns: 2`, kelompok bulan `break-inside: avoid`). Animasi masuk baris (opsional) hanya di dalam
     `prefers-reduced-motion: no-preference`.
  4. Tes LULUS. Bangun aset (`npm run build` lewat `scripts/vm-test.sh`, lihat skill ag-execute) tanpa galat.
- **Kriteria selesai:** dua tes di atas lulus; halaman `/events` tidak memuat `max-w-3xl`, `neutral-`, atau ikon lengkung.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter KontenPublikTest`
- **Di luar cakupan:** tab HP (Task 3), halaman detail (Task 4), Beranda.

### Task 3: Tab Agenda · Rutin · Sudah lewat di bawah 1080px

- **Tujuan:** di HP/tablet hanya satu bagian tampil, dipilih lewat tab yang menempel saat gulir; desktop tetap dua kolom.
- **Berkas:** `resources/views/pages/kegiatan.blade.php` (ubah), `resources/css/app.css` (bagian `/* Kegiatan */`),
  `resources/js/tab-kegiatan.js` (baru), `resources/js/tab-kegiatan.test.js` (baru), `resources/js/app.js` (daftarkan
  `Alpine.data('tabKegiatan', ...)`), `tests/Feature/KontenPublikTest.php` (tes baru).
- **Langkah:**
  1. Tes PHP dulu (GAGAL): `test_tab_kegiatan_dirender_server_sesuai_bagian`:
     - Tanpa query: ada `role="tablist"` dengan `aria-label="Bagian halaman Kegiatan"`, tiga `<button type="button" role="tab">`
       berteks `Agenda`, `Rutin`, `Sudah lewat` (id `tab-agenda`, `tab-rutin`, `tab-lewat`); `tab-agenda` `aria-selected="true"`
       `tabindex="0"`, dua lainnya `aria-selected="false"` `tabindex="-1"`; panel `id="panel-agenda"` tanpa atribut `hidden`, panel
       rutin dan lewat `hidden="until-found"`; tiap panel `role="tabpanel"` `aria-labelledby="tab-…"`.
     - `?bagian=rutin` → tab rutin terpilih dan panelnya tanpa `hidden`; `?bagian=abc` dan `?bagian=` → sama dengan tanpa query.
     - Livewire: `Livewire::test('pages::kegiatan')->call('nextPage')` → properti `bagian` menjadi `lewat`.
  2. Tes JS dulu (GAGAL), `resources/js/tab-kegiatan.test.js` dengan `window`/`document` palsu seperti `jadwal-sholat.test.js`:
     - `pilih('rutin')` mengubah `aria-selected`/`tabindex` ketiga tab, menghapus `hidden` panel rutin dan memberi `hidden="until-found"`
       pada dua panel lain, dan memanggil `history.replaceState` dengan URL ber-`bagian=rutin` (parameter lain tetap).
     - Tombol `ArrowRight`/`ArrowLeft` (melingkar), `Home`, `End` memindah fokus dan `tabindex` **tanpa** memilih; `Enter`/`Space`
       ditangani tombol asli (klik) → memilih.
     - Event `beforematch` pada panel tersembunyi memilih tab panel itu.
     - Saat `matchMedia('(min-width: 1080px)')` cocok: semua panel tanpa `hidden` dan tanpa `role`; saat kembali <1080px, keadaan tab
       dipulihkan.
  3. Implementasi:
     - Komponen: properti `#[Url] public string $bagian = 'agenda';` dengan nilai sah `agenda|rutin|lewat` (lainnya dianggap `agenda`,
       mis. lewat computed `bagianAktif`); di override `setPage()` yang ada, set `$this->bagian = 'lewat'` (paginasi hanya ada di panel
       Sudah lewat). Markup tab dan panel dirender server sesuai `bagianAktif` (kebutuhan: tanpa JS tetap benar).
     - Tablist di dalam `<div class="kegiatan-pilih-wadah">` (menempel `position: sticky; top: 0`, latar `var(--color-batu)`, padding
       8px, `container: pilih / scroll-state`); `.kegiatan-pilih` satu lintasan `display:grid; grid-template-columns:1fr 1fr auto;
       padding:4px; border-radius:999px; background: var(--color-batu-2)`; tab `min-height:44px`, `white-space:nowrap`, radius 999px;
       tab terpilih latar `var(--color-aksi)` + teks `var(--color-aksi-teks)` + garis pendek `::after` (`border-block-end: 3px solid
       currentColor`, `inset: auto 40% 6px`); hover tab tak terpilih hanya di `@media (hover: hover)`;
       `@container pilih scroll-state(stuck: top) { .kegiatan-pilih { box-shadow: 0 6px 12px -8px rgb(0 0 0 / .35) } }`.
     - Di bawah 1080px: `html { scroll-padding-block: 84px 84px }` (tab di atas, bilah 72px di bawah) hanya bila halaman memuat
       `.kegiatan` (`html:has(.kegiatan)`); panel tanpa padding/margin/border pada elemen ber-`hidden` (jarak ditaruh di `<h2>` di
       dalamnya), karena `hidden="until-found"` tetap merender kotak panel.
     - ≥1080px: wadah tab `display:none`; `[role=tabpanel][hidden]` di dalam `.kegiatan` dibuka dengan `display: block;
       content-visibility: visible` (sebelum JS jalan).
     - `tab-kegiatan.js`: Alpine `x-data="tabKegiatan()"` pada `.kegiatan`; `pilih(bagian)`, keydown roving (pilihan lewat aktivasi,
       bukan saat fokus, karena mengubah URL), `beforematch`, `matchMedia` change; ekspor fungsi murni agar bisa dites.
  4. Tes PHP dan JS LULUS; build aset lulus.
- **Kriteria selesai:** tes di atas lulus; tab berfungsi tanpa permintaan jaringan saat diklik (hanya `replaceState`).
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter KontenPublikTest` lalu `sh scripts/vm-test.sh --js`
- **Di luar cakupan:** halaman detail.

### Task 4: Detail `/events/{slug}`

- **Tujuan:** halaman detail sesuai prototipe (fungsi `detail()` di prototipe = acuan struktur).
- **Berkas:** `resources/views/pages/kegiatan-detail.blade.php` (ubah), `resources/css/app.css` (bagian `/* Kegiatan */`),
  `tests/Feature/KontenPublikTest.php` (sesuaikan `test_detail_kegiatan_menampilkan_semua_isian_dan_404_bila_tersembunyi`, tambah tes).
- **Langkah:**
  1. Tes dulu (GAGAL). Perilaku yang sengaja diubah: jenis kini tampil sebagai label kecil di atas `<h1>` di dalam `<header>` (hapus
     asersi `assertDoesNotMatchRegularExpression('/<header\b[^>]*>.*?Kajian\s*<\/p>/s', ...)` baris 313 dan ganti dengan asersi label
     jenis ada di header); kalimat lengkap "Setiap Ahad ba'da Subuh" diganti dua baris: waktu `ba'da Subuh` (besar) + pola
     `Setiap Ahad`. Asersi baru:
     - Blok tanggal bertumpuk di header: nama hari (atau `Hari ini`), angka tanggal (`angka`), bulan tiga huruf (`Des`) dari jadwal
       berikutnya yang **tidak Libur** (`JadwalKegiatan::berikutnya`); untuk data tes (Libur 29 Nov) = `Ahad`, `6`, `Des`.
     - Baris info: `Pemateri`, `Tema`, `Tempat` (tanpa baris `Jenis` dan tanpa baris `Jadwal`).
     - Tempat bukan masjid → tautan `Buka di peta` ke `urlPeta()` dengan `target="_blank" rel="noopener noreferrer"` dan teks sr
       `(buka di tab baru)`; tempat = nama masjid → tidak ada `Buka di peta`.
     - Tombol `<button type="button">` berteks `Bagikan`.
     - "5 jadwal berikutnya": baris Libur 29 Nov berisi `Libur` + `Alasan: Pemateri berhalangan` (ganti `Alasan Libur:`); kelas
       `pertama` (pita) ada di baris 6 Desember, bukan di baris Libur. `wire:key="berikutnya-N"` dipertahankan.
     - Kegiatan sekali yang sudah lewat (tanggal sebelum hari ini): teks `Sudah berlangsung`, tanpa kelas pita; Kegiatan sekali yang
       akan datang: waktu `09:00` besar dan `Sabtu, 12 Desember 2026` di baris kedua (ganti asersi `... pukul 09:00` baris 343).
     - Poster tetap `<a href="{url}"><img src alt="" loading="lazy" ...>` + teks sr "Buka poster ukuran penuh (buka di tab baru)";
       asersi kelas `max-h-[80vh]` boleh diganti kelas baru yang setara (tinggi maksimal 80vh), sebut di log.
  2. Implementasi markup: tautan kembali `Kegiatan` (ikon panah, `wire:navigate`); `<article class="kegiatan-detail">` (+ kelas
     `berposter` bila ada gambar); `<header>` grid: blok tanggal `.tumpuk` (`var(--sorot)`, radius 14px; versi lewat tanpa latar
     dengan garis tepi `--color-garis`), label jenis, `<h1>` judul (tanpa tema), lalu `.kapan` (waktu besar `formatWaktu`; baris kecil
     `polaHari` untuk rutin atau `formatTanggalDenganHari` untuk sekali; keadaan lewat: kalimat/tanggal + `Sudah berlangsung`);
     `<dl class="info">` Pemateri/Tema/Tempat; tombol Bagikan; Keterangan (`whitespace-pre-line`, teks polos seperti sekarang);
     poster; "5 jadwal berikutnya" (khusus rutin); `Buka album foto` (syarat https seperti sekarang). Desktop ≥1080px dengan poster:
     grid `minmax(300px,1fr) 1.4fr`, poster kolom kiri menempel; tanpa poster satu kolom `max-width: 760px`.
  3. Tes LULUS.
- **Kriteria selesai:** tes detail lulus; tidak ada `neutral-`, `max-w-3xl`, atau ikon lengkung di berkas detail.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter KontenPublikTest`
- **Di luar cakupan:** perilaku tombol Bagikan (Task 5).

### Task 5: Tombol Bagikan

- **Tujuan:** Bagikan membuka menu berbagi perangkat, atau WhatsApp bila tidak ada.
- **Berkas:** `resources/js/bagikan.js` (baru), `resources/js/bagikan.test.js` (baru), `resources/js/app.js` (daftarkan
  `Alpine.data('bagikan', ...)`), `resources/views/pages/kegiatan-detail.blade.php` (pasang `x-data="bagikan(@js([...]))"` pada
  tombol).
- **Langkah:**
  1. Tes JS dulu (GAGAL): data `{ judul, teks, url }` dengan `teks` = `"{judul} — {waktu}, {tempat}"` (waktu = baris `.kapan` utama
     + tanggal, disiapkan di PHP). Bila `navigator.share` ada → dipanggil dengan `{ title: judul, text: teks, url }`; penolakan
     `AbortError` diabaikan tanpa membuka WhatsApp. Bila tidak ada → `window.open('https://wa.me/?text=' + encodeURIComponent(teks +
     '\n' + url), '_blank', 'noopener')`.
  2. Implementasi kecil di `bagikan.js` (ekspor fungsi murni + Alpine data); pasang di tombol.
  3. Tes LULUS.
- **Kriteria selesai:** `sh scripts/vm-test.sh --js` lulus termasuk tes baru.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --js`
- **Di luar cakupan:** tombol bagikan di halaman lain.

### Task 6: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh), `sh scripts/vm-test.sh --js`, dan lint Pint lewat skrip yang sama
  (skill vm-test).
- **Kriteria selesai:** 0 failed, Pint bersih, build aset lulus; angka passed/skipped dicatat di log.

## Log eksekusi

- Task 1: SELESAI | commit 9f86ad7 | `sh scripts/vm-test.sh --filter "JadwalKegiatan|BerandaTest"` → Tests: 54 passed (432 assertions) | merah dulu (b733bfe): Call to undefined method App\Support\JadwalKegiatan::agenda() (5 failed, 19 passed); pencarian metode lama Beranda di resources kosong
- Task 2: SELESAI | commit 1651b13 | `sh scripts/vm-test.sh --filter KontenPublikTest` → Tests: 6 passed (227 assertions) | merah dulu (03f75b3): 2 failed, 4 passed (`To contain: Agenda` dan urutan `November 2026` di Sudah lewat); `tests/Feature/KontenPublikTest.php:45-281,303-321` disesuaikan ke heading/agenda ringkas/kelompok bulan; `git grep` `max-w-3xl|neutral-|M2 12V8a6 6 0 0 1 12 0v4` di `resources/views/pages/kegiatan.blade.php` nihil; catatan: `scripts/vm-test.sh` tidak menjalankan `npm run build` (aset Vite dibangun di image deploy sesuai `tests/TestCase.php:15`)
- Di luar cakupan terlihat: resources/views/components/paginasi.blade.php:8-43 masih memakai kelas `neutral-*` saat paginasi lebih dari satu halaman (tidak disentuh)
- Task 3: SELESAI | commit 8bac7b1 | `sh scripts/vm-test.sh --filter KontenPublikTest` → Tests: 7 passed (285 assertions); `sh scripts/vm-test.sh --js` → tests 62, pass 62, fail 0 | merah dulu (0b09708): PHP 1 failed, 6 passed (`To contain: x-data="tabKegiatan()"`); JS fail 1 (`ERR_MODULE_NOT_FOUND` `/app/resources/js/tab-kegiatan.js`); `html:has(main > .kegiatan)` dipakai agar `scroll-padding-block` tidak mengenai `.kegiatan` di Beranda; catatan: `scripts/vm-test.sh` tidak menjalankan `npm run build` (aset Vite dibangun di image deploy sesuai `tests/TestCase.php:15`)
- Task 4: SELESAI | commit d172872 | `sh scripts/vm-test.sh --filter KontenPublikTest` → Tests: 8 passed (354 assertions) | merah dulu (abff432): 2 failed, 6 passed (`Not to contain: Setiap Ahad ba&#039;da Subuh` dan `To contain: Sudah berlangsung`); implementasi di 8f16abf; `tests/Feature/KontenPublikTest.php:435-592` disesuaikan ke header jenis/tanggal bertumpuk/format waktu dua baris/peta/pita `pertama` dan kelas poster `max-h-[80vh]` diganti `kegiatan-poster-gambar` (`max-height: 80vh`), ditambah `tests/Feature/KontenPublikTest.php:594-670`; `git grep` `neutral-|max-w-3xl|M2 12V8a6 6 0 0 1 12 0v4` di `resources/views/pages/kegiatan-detail.blade.php` nihil
- Task 5: SELESAI | commit c35105e | `sh scripts/vm-test.sh --js` → tests 69, pass 69, fail 0; `sh scripts/vm-test.sh --filter KontenPublikTest` → Tests: 8 passed (354 assertions) | merah dulu (3db2289): tests 63, pass 62, fail 1 (`ERR_MODULE_NOT_FOUND` `/app/resources/js/bagikan.js`); `resources/js/bagikan.js` mengekspor `urlWhatsapp`, `bagikanTautan`, dan default `bagikan`, didaftarkan di `resources/js/app.js`, dan dipasang di tombol Bagikan `resources/views/pages/kegiatan-detail.blade.php` dengan `dataBagikan` (`{judul, teks, url}`)
- Task 6: SELESAI | commit 088acf7 | `sh scripts/vm-test.sh` → JS: tests 69, pass 69, fail 0, skipped 0; PHP: Tests: 1007 passed (13872 assertions), 0 failed, 0 skipped (Duration: 78.10s); Pint: PASS 338 files; `sh scripts/vm-test.sh --js` → tests 69, pass 69, fail 0, skipped 0 | verifikasi suite penuh pada HEAD `088acf7` (cocok dengan SHA VM); tidak ada perubahan kode; catatan: `scripts/vm-test.sh` tidak menjalankan `npm run build` (aset Vite dibangun di image deploy sesuai `tests/TestCase.php:15`)
- R1: SELESAI | commit 94adbee | `sh scripts/vm-test.sh --filter "KontenPublikTest|JadwalSholat"` → Tests: 26 passed (850 assertions); `sh scripts/vm-test.sh --js` → tests 69, pass 69, fail 0 | merah dulu (d8f5941): 3 failed, 23 passed (JadwalSholatPageTest:249,330 dan KontenPublikTest:508); `.jadwal-pil` dan `.kegiatan-pil` disatukan menjadi `.pil` di `resources/css/app.css` (tidak ada aturan cetak/lain yang menyebut `.jadwal-pil`), pemakaian di `jadwal-sholat.blade.php` (5 tempat) dan `kegiatan-detail.blade.php` (1 tempat) diganti ke `pil`; `tests/Feature/JadwalSholatPageTest.php:248,254,265,274,329-333`, `tests/Feature/KontenPublikTest.php:508,532`, dan `resources/js/jadwal-sholat.test.js:297` disesuaikan ke `pil`
- R2: SELESAI | commit 433cec1 | `sh scripts/vm-test.sh --filter "KontenPublikTest|BerandaTest"` → Tests: 38 passed (624 assertions) | merah dulu (b9fdf05): 1 failed, 37 passed (`KontenPublikTest:248`, `Not to contain: class="meta"`); `.baris-meta` di `resources/css/app.css` dilengkapi `font-size: 0.85rem`, `color: var(--color-redup)`, `overflow-wrap: anywhere` (`.baris p` tetap utuh agar Beranda tidak berubah), aturan duplikat `.kegiatan-bagian .meta` dan `.kegiatan-bagian .meta .pemateri` dihapus dan hanya selisih Kegiatan (`> span + span::before`, `.kegiatan-waktu`, `.libur`) dipertahankan di atas `.kegiatan-bagian .baris-meta`; tiga `<p class="meta">` di `resources/views/pages/kegiatan.blade.php` (agenda, rutin, sudah lewat) diganti ke `baris-meta`; asersi `baris-meta` dan ketiadaan `class="meta"` ditambahkan di `tests/Feature/KontenPublikTest.php:248,263,278-279,284`
- R3: SELESAI | commit 0000722 | `sh scripts/vm-test.sh --filter KontenPublikTest` → Tests: 8 passed (368 assertions) | merah dulu (b54d46d): 3 failed, 5 passed (`KontenPublikTest:249` `Not to contain: scroll-mt-`, `KontenPublikTest:317`, `KontenPublikTest:521` `Not to contain: whitespace-pre-line`); `class="whitespace-pre-line"` dihapus dari `resources/views/pages/kegiatan-detail.blade.php:365` (`.kegiatan-detail .keterangan p` sudah punya `white-space: pre-line`), `class="scroll-mt-6"` dihapus dari `resources/views/pages/kegiatan.blade.php:374` dan dipindah ke `.kegiatan-lewat > h2 { scroll-margin-top: 1.5rem; }` di `resources/css/app.css`, serta `scroll-padding-block: 84px 84px` diganti `scroll-padding-block: calc(var(--tinggi-bilah) + 12px)` untuk kedua sisi; `tests/Feature/KontenPublikTest.php:249,317-322,521-525` disesuaikan dari pemeriksaan `scroll-mt-` ke pemeriksaan HTML bersih + aturan CSS terkait
- R4: SELESAI | commit e26d35c | `sh scripts/vm-test.sh --filter KontenPublikTest` → Tests: 9 passed (382 assertions) | merah dulu (e923c0c): 1 failed, 8 passed (`KontenPublikTest:390` `To contain: Lihat kegiatan rutin`); menambahkan tautan `<a href="?bagian=rutin#kegiatan-rutin-heading" class="kegiatan-tautan">Lihat kegiatan rutin</a>` (tanpa `wire:navigate`) sesudah kalimat kosong agenda di `resources/views/pages/kegiatan.blade.php:256-260` hanya bila `$this->kegiatanRutin->isNotEmpty()`, dan menambah `test_agenda_kosong_menampilkan_tautan_kegiatan_rutin_hanya_bila_ada_rutin` di `tests/Feature/KontenPublikTest.php:366-414`

## Review

- R1 (Kecil): `.kegiatan-pil` (`resources/css/app.css` bagian Kegiatan) menyalin `.jadwal-pil` (`app.css` sekitar baris 1594–1625),
  melanggar "satu pola komponen" (CLAUDE.md). → Satukan jadi satu kelas `.pil` dengan nilai `.kegiatan-pil` (gap 8px, padding
  0 16px, font 700 0.9rem `--font-judul`, min-height 44px, border 1.5px `color-mix(... teks 30%)`), hover hanya di
  `@media (hover: hover)`, `svg` 18px, dan varian `[aria-disabled='true']` dari `.jadwal-pil`. Ganti semua pemakaian di
  `resources/views/pages/jadwal-sholat.blade.php` dan `kegiatan-detail.blade.php` (juga selektor lain yang menyebut `.jadwal-pil`,
  mis. aturan cetak); hapus kedua blok lama. Tes yang mencari `jadwal-pil`/`kegiatan-pil` disesuaikan ke `pil`.
  Verifikasi: `sh scripts/vm-test.sh --filter "KontenPublikTest|JadwalSholat"` | status: selesai (94adbee)
- R2 (Kecil): `.kegiatan-bagian .meta` + `.meta .pemateri` (app.css bagian Kegiatan) mengulang `.baris-meta` + `.baris-meta .pemateri`
  milik Beranda (app.css sekitar baris 988–1000). → Pakai kelas `baris-meta` di `<p class="meta">` halaman `kegiatan.blade.php`
  (agenda, rutin, sudah lewat) bila tampilannya sama, dan hapus aturan duplikat; bila ada beda yang disengaja (mis. pemisah `· `
  lewat `::before`), pertahankan hanya selisihnya sebagai aturan tambahan di atas `.baris-meta`. Jangan ubah tampilan Beranda.
  Sesuaikan tes yang mencari `class="meta"`. Verifikasi: `sh scripts/vm-test.sh --filter "KontenPublikTest|BerandaTest"` | status: selesai (433cec1)
- R3 (Kecil): sisa utilitas Tailwind di halaman berbasis CSS biasa: `kegiatan-detail.blade.php` `whitespace-pre-line` (sudah diatur
  CSS, mubazir) dan `kegiatan.blade.php` `scroll-mt-6`; serta angka ajaib `scroll-padding-block: 84px 84px`. → Hapus
  `whitespace-pre-line`; pindahkan `scroll-mt-6` ke aturan CSS bagian Kegiatan (`scroll-margin-top: 1.5rem` pada elemen yang sama);
  ganti `84px 84px` dengan `calc(var(--tinggi-bilah) + 12px)` untuk kedua sisi. Verifikasi: `sh scripts/vm-test.sh --filter KontenPublikTest` | status: selesai (0000722)
- R4 (Kecil): agenda kosong padahal ada Kegiatan rutin (mis. semua rutin pekanan, yang sengaja tidak masuk agenda ringkas) → di HP
  tab Agenda (bawaan) hanya berisi "Belum ada kegiatan dalam 30 hari ke depan." tanpa petunjuk. → Bila agenda kosong **dan** ada
  Kegiatan rutin, tambahkan sesudah kalimat itu tautan `Lihat kegiatan rutin` ke `?bagian=rutin#kegiatan-rutin-heading`
  (`wire:navigate` tidak dipakai agar tab JS/anchor bekerja biasa; boleh `<a href>` biasa). Tes dulu di `KontenPublikTest`: rutin pekanan
  saja → tautan ada; tanpa Kegiatan sama sekali → tautan tidak ada. Verifikasi: `sh scripts/vm-test.sh --filter KontenPublikTest` | status: selesai (e26d35c)

## Hasil

- Merge lokal ke `main` (ff) `8e276e6`, lalu perbaikan Claude `9435971` (baris "5 jadwal berikutnya": tanggal tanpa `tabular-nums`
  yang melebarkan koma, grid agar jam selalu di kanan). Suite VM `9435971`: PHP 1008 lulus (13901 asersi), JS 69, Pint bersih.
- Deploy uji `9435971`, tanpa migrasi; image rollback `mbp-website:pre-kegiatan` (= `5b5c467`), cadangan
  `~/backups/mbp-*-pre-kegiatan-20261204-002833.*`. Dilihat di Camoufox: HP 360 (tiga tab, detail) dan desktop 1440 (daftar, detail).
- Code review: Standards (duplikasi pil/meta, sisa Tailwind, angka ajaib → R1–R3; bayangan tab, pil tab berlatar, pendar titik hari
  ini = keputusan E17 dari prototipe → dicatat sebagai pengecualian di `DESIGN.md`), Spec (agenda kosong tanpa petunjuk → R4).
- Dicatat, tidak diubah: singkatan "Min" di blok tanggal agenda/Beranda vs "Ahad" di tempat lain (ikut prototipe; tunggu pemilik);
  detail rutin yang semua jadwal ke depannya Libur menampilkan tanggal Libur pertama di blok tanggal tanpa tanda Libur (jarang);
  logika jadwal di komponen detail (`tanggalAcuan`, `waktuTeks`, `dataBagikan`) belum dipindah ke `JadwalKegiatan`; literal
  `'Asia/Jakarta'` di view; `tab-kegiatan.js` bisa diperkecil dengan direktif Alpine; `paginasi.blade.php` masih `neutral-*`.
- Belum teruji: mode gelap di peramban nyata, Bagikan di HP asli (Web Share), tab menempel saat gulir panjang, pembaca layar, tablet
  720–1080px.

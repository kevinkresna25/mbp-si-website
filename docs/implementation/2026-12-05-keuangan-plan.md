# Halaman Keuangan (Atap Sujud): ringkasan sederhana, Dipakai untuk, rincian per Dana, pilihan tahun dan bulan — rencana

- **Branch:** `keuangan-atap-sujud` (dibuat Claude dari `main` `cc4e4b0`)
- **Status:** selesai 2026-12-05, merge lokal `a38fa31`, deploy uji (lihat Hasil)
- **Keputusan sumber:** spek `docs/superpowers/specs/2026-11-30-publik-dasbor-redesain-design.md` baris **E19** (no. 1–13); riwayat grilling
  `docs/superpowers/specs/2026-12-04-keuangan-grilling.md`. Prototipe yang disetujui pemilik: `.impeccable/mocks/decision/keuangan-v3.html`
  (berkas lokal, gitignored, ada di working tree; baca dengan `Get-Content` untuk CSS dan markup; fungsi `danaBaris()` dan `halaman()` =
  acuan struktur; isi data di prototipe hanya contoh).

## Konteks untuk AG

Halaman `/finance` (`resources/views/pages/keuangan.blade.php`, komponen Livewire satu berkas `pages::keuangan`, `#[Title('Keuangan')]`)
masih gaya lama (`neutral-*`, kartu bergaris, tabel per Dana, grafik batang hijau `emerald-600`, tabel tahunan kembar). Halaman ditulis
ulang untuk jamaah awam (banyak yang sepuh) dengan sedikit angka:

- **Kepala:** `Laporan Keuangan` + satu kalimat Tutup Buku.
- **Pemilih bulan:** panah bulat 48px kiri/kanan dan nama bulan di tengah ("Oktober 2026"), hanya bulan yang sudah Tutup Buku.
- **Ringkasan:** "Uang masjid di akhir bulan" + total saldo akhir semua Dana (besar), kalimat "Bulan ini bertambah/berkurang Rp…" atau
  "tetap", lalu dua baris Masuk dan Keluar.
- **Dipakai untuk:** semua pengeluaran bulan itu dari semua Dana, terbesar dulu, nama Dana kecil di bawahnya.
- **Uang per dana:** satu baris per Dana (nama + saldo akhir bulan terpilih); rincian per kategori di `<details>` berlabel kata
  "Lihat rincian"/"Tutup rincian"; Dana pertama yang punya gerak terbuka sejak awal; Dana tanpa gerak = satu baris tanpa `<details>`.
- **Laporan bulan lain:** bila bulan Tutup Buku ada di lebih dari satu tahun, baris kotak tahun; lalu kotak nama bulan di tahun terpilih.
- Desktop ≥1080px: dua kolom seperti Kegiatan/Donasi, kanan "Laporan bulan lain" menempel saat gulir.
- **Dihapus:** kotak "Saldo per Dana" (bulan terakhir), pil semua bulan, tabel per Dana, grafik tahunan, tabel tahunan.

Logika laporan (`App\Support\LaporanBulanan::buat`, `App\Support\Keuangan`, model `TutupBuku`) **tidak diubah**; halaman hanya menyusun
ulang hasilnya. Cetak `/finance/print/...` dan bukti `/finance/attachments/...` tidak disentuh.

**Berkas wajib dibaca dulu:** `DESIGN.md` (Colors, Typography, Layout, Do's and Don'ts), prototipe di atas,
`resources/views/pages/keuangan.blade.php` (logika `mount()`, `daftarBulanDitutup`, `periodeTerpilih`, `laporanBulan()` dipakai ulang),
`resources/views/pages/donasi.blade.php` dan `resources/views/pages/kegiatan.blade.php` (pola halaman Atap Sujud yang sudah jadi),
`resources/css/app.css` (token `@theme` `--color-*` baris ~50–90 termasuk `--color-aktif`/`--color-aktif-teks`; bagian `/* Donasi */`
baris ~2681 untuk pola `main:has(> .donasi)`, judul, `.donasi-susun` dan media query ≥1080px baris ~2995–3030),
`app/Support/LaporanBulanan.php` (bentuk array `dana`), `app/Support/Rupiah.php`, `tests/Feature/KeuanganPublikTest.php`,
`tests/Feature/KeuanganContohSeederTest.php`.

**Aturan desain yang mengikat (DESIGN.md):** tanpa kartu atau wadah berlatar (pita `.sedekah` tidak dipakai di halaman ini); angka berdiri
di batu dengan garis tipis `--color-garis`; tanpa hijau/merah (bertambah/berkurang dibedakan dengan kata dan tebal); keadaan terpilih
dibedakan dengan bidang penuh (`--color-aktif` berhuruf `--color-aktif-teks`), bukan warna pudar; emas sebagai teks di atas batu hanya
`--color-emas-teks`; target sentuh ≥44px; gerak hanya di dalam `@media (prefers-reduced-motion: no-preference)` dengan `var(--keluar)`;
`:hover` dibungkus `@media (hover: hover)`; huruf judul dan angka `var(--font-judul)`, isi Atkinson; tanpa ikon lengkung di judul bagian;
tanpa garis tebal di satu sisi kotak. **Pengecualian disengaja:** angka rupiah di halaman ini **tidak** memakai kelas `angka`/
`tabular-nums` (titik ribuan tabular di Schibsted Grotesk terlihat renggang), beri komentar CSS satu baris seperti bagian Donasi.

**Aturan repo:**

- Git: hanya `git add` + `git commit` di branch `keuangan-atap-sujud`; conventional commits; tanpa `Co-Authored-By`/`Generated with`/
  atribusi AI. Tanpa push, merge, rebase, reset, amend.
- Tes hanya di VM lewat `scripts/vm-test.sh` (skill `ag-execute`, "Tes di VM"): `--filter X` untuk PHP, tanpa argumen = suite penuh.
  Hasil tes di Windows tidak dipakai.
- Tanpa dependensi baru (Composer/npm). Teks bahasa Indonesia, salin persis dari rencana ini.
- `modern-web-guidance` dilewati (menggantung di sesi AG); review UI oleh Claude. Skill AG yang boleh: hanya
  `C:\Users\Kevin Kresna\.gemini\config\skills\better-accessibility\SKILL.md` bila perlu. Folder `~/.gemini/skills/`, semua skill
  `antislop*`, dan perintah yang memuat `$` (mis. `$env:`) ditolak izin dan menghentikan run; untuk mencari teks pakai
  `rg "pola" <path>` atau `git grep -n "pola"`.
- Tes lama yang hanya memeriksa teks/markup lama boleh disesuaikan dengan maksud yang sama (sebut berkas:baris di log); tes perilaku
  tidak dilemahkan, kecuali yang perilakunya sengaja diubah rencana ini (disebut di task). **Semua tes lain di `tests/` yang memeriksa
  teks lama `/finance` boleh disesuaikan dengan cara yang sama** (cari dulu: `git grep -n "finance" tests`); catat di log.
- Berkas di luar daftar "Berkas" tiap task tidak disentuh (kecuali tes lama di atas); temuan lain dicatat di Log sebagai "Di luar cakupan
  terlihat".
- Waktu selalu `Asia/Jakarta`; tes yang bergantung tanggal memakai `Carbon::setTestNow(...)` seperti tes yang ada.
- Data keuangan: hanya dibaca. Nominal integer rupiah. Tanpa query mentah dengan input pengguna. `?bulan=` hanya diterima bila cocok
  persis dengan bulan Tutup Buku (perilaku `mount()` sekarang, dipertahankan).

## Review Focus

- Bulan yang belum Tutup Buku tidak pernah tampil (angka, tautan `bulan=`, nama bulan), termasuk di kotak tahun/bulan dan panah (Task 1).
- Tidak ada nama Rekening, keterangan Transaksi, atau nama pembuat di HTML (Task 1).
- Saldo per Dana ikut **bulan terpilih** (bukan lagi bulan terakhir Tutup Buku); total "Uang masjid di akhir bulan" = jumlah
  `saldo_akhir_bulan` semua Dana di laporan bulan itu; selisih = Σ`total_pemasukan` − Σ`total_pengeluaran` (Task 1).
- Dana pertama yang punya gerak (bukan selalu Dana pertama) yang `open`; Dana tanpa gerak tidak memakai `<details>` (Task 1).
- Kotak tahun hanya muncul bila ada lebih dari satu tahun; tautan tahun menuju bulan Tutup Buku **terakhir** tahun itu (Task 1).
- Desktop ≥1080px: lebar `--maks`, judul sejajar logo, dua kolom; HP satu kolom dengan "Laporan bulan lain" paling bawah (Task 2).

## Task

### Task 1: Komponen dan markup halaman Keuangan

- **Tujuan:** isi `/finance` sesuai E19 no. 1–8 dan 10–13 (tanpa CSS baru).
- **Berkas:** `resources/views/pages/keuangan.blade.php` (ubah), `tests/Feature/KeuanganPublikTest.php` (sesuaikan + tes baru),
  `tests/Feature/KeuanganContohSeederTest.php` (hanya bila gagal karena teks lama).
- **Langkah:**
  1. Sesuaikan tes dulu (harus GAGAL dengan halaman lama). Data dan `Carbon::setTestNow('2026-11-24 10:00:00')` seperti sekarang;
     ada 4 Dana bawaan (Operasional, Pembangunan, Zakat Fitrah, Zakat Mal):
     - `test_belum_ada_tutup_buku`: `/finance` dan `/finance?bulan=2026-11` menampilkan
       `Laporan pertama tampil sesudah Bendahara menutup buku bulan pertama.`, tidak menampilkan `555.000`, `Laporan bulan lain`,
       `Uang masjid di akhir bulan`.
     - `test_halaman_keuangan_memuat_kalimat_kunci_tutup_buku`: tampil
       `Laporan tiap bulan sesudah Tutup Buku; angkanya dikunci, koreksi dicatat di bulan berikutnya.` (juga saat belum ada laporan).
     - `test_menampilkan_bulan_tertutup_terakhir` (data tetap; Oktober 2026): tampil `Oktober 2026`, `Uang masjid di akhir bulan`,
       `Rp5.900.000` (5.700.000 + 200.000), `bertambah Rp900.000` (1.200.000 − 300.000), `Masuk` + `Rp1.200.000`, `Keluar` +
       `Rp300.000`, `Dipakai untuk`, `Honor Marbot`, `Uang per dana`, `Operasional` + `Rp5.700.000`, `Pembangunan` + `Rp200.000`,
       `Saldo dari catatan lama Rp5.000.000.`, `Dipindah ke dana lain Rp200.000.`, `Pindahan dari dana lain Rp200.000.`,
       `Tidak ada transaksi bulan ini.` (Zakat Fitrah/Zakat Mal), `Lihat rincian`, `Tutup rincian`, `Infaq Kotak Jumat`. Tepat satu
       `<details` yang `open` dan itu milik Operasional (cek dengan `DOMXPath`: `//details[@open]` = 1 dan memuat `Operasional`);
       Pembangunan punya `<details` tanpa `open`; Zakat Fitrah dan Zakat Mal tidak di dalam `<details>`. Tidak tampil (tetap seperti
       sekarang): `777.777`, `777777`, `Kas Tunai`, `BSI Operasional Rahasia`, `bulan=2026-11`. Tidak tampil (baru): `<table`,
       `emerald`, `neutral-`, `Saldo per Dana`, `Grafik`, `Belum Tutup Buku`, `Ingin ikut bersedekah`, `Pilih tahun` (hanya satu
       tahun). Hapus asersi lama `<table…caption`, `scope=`, dan `style="…width…100%/25%"` (grafik sengaja dihapus).
     - `test_tidak_memuat_keterangan_dan_nama_pembuat`: tidak diubah.
     - `test_bulan_belum_ditutup_di_query_kembali_ke_default`: `/finance?bulan=2026-09` tampil `September 2026`, `Infaq Kotak Harian`,
       `Rp450.000`; **tidak** tampil `Rp1.100.000` (perilaku sengaja diubah: saldo ikut bulan terpilih, saldo akhir September =
       Rp450.000). Panah: ada `<a` ber-`href` `bulan=2026-10` + `wire:navigate` + `aria-label="Bulan berikutnya: Oktober 2026"`;
       tidak ada teks `Bulan sebelumnya` (September bulan tertua). Kotak bulan: tautan `bulan=2026-09` dan `bulan=2026-10` ber-
       `wire:navigate` (regex yang ada tetap), tautan September ber-`aria-current="page"`. Kueri tidak sah (`2026-11`, `bukan-bulan`,
       `2026-13`, `2026-00`, `bulan[]=2026-10`) tetap jatuh ke Oktober 2026 dan tidak menampilkan `777.777`.
     - Tes baru `test_urutan_terbesar_dulu`: Oktober 2026 berisi pengeluaran Operasional `Listrik dan Air` 400.000 dan `Honor Marbot`
       900.000, pengeluaran Pembangunan `Material Bangunan` (kategori pengeluaran baru) 650.000, pemasukan Operasional
       `Infaq Kotak Harian` 100.000 dan `Infaq Kotak Jumat` 700.000; tutup buku. Bagian Dipakai untuk (`assertSeeInOrder`):
       `Dipakai untuk`, `Honor Marbot`, `Material Bangunan`, `Listrik dan Air`, `Uang per dana`; rincian Operasional:
       `Infaq Kotak Jumat` sebelum `Infaq Kotak Harian`.
     - Tes baru `test_pilihan_tahun_bila_lebih_dari_satu_tahun`: catat transaksi dan tutup buku Desember 2025 lalu Januari 2026 (bulan
       ditutup berurutan, ikuti aturan `Keuangan::tutupBuku`). `/finance` = `Januari 2026`; tampil `Tahun`, `Bulan di tahun 2026`;
       tautan tahun `2026` ber-`aria-current="true"` menuju `bulan=2026-01`, tautan `2025` menuju `bulan=2025-12`; panah
       `aria-label="Bulan sebelumnya: Desember 2025"`. `/finance?bulan=2025-12`: tampil `Bulan di tahun 2025`, tautan `Desember`
       ber-`aria-current="page"`, tahun `2025` ber-`aria-current="true"`, tidak ada tautan bulan `Januari` di kotak bulan.
     - `KeuanganContohSeederTest`: jalankan; bila gagal hanya karena teks lama, sesuaikan dengan maksud sama (bulan terpilih + nama bulan
       sebelumnya tampil). Jangan dilemahkan.
  2. Komponen (bagian PHP): pertahankan `$bulanKunci`, `mount()`, `bulanTerakhirDitutup`, `daftarBulanDitutup`, `periodeTerpilih`,
     `laporanTerpilih`, `laporanBulan()` (termasuk komentar "Halaman publik tidak memuat rincian Rekening."). Hapus `saldoAkhirPerDana`,
     `namaBulanTerakhirDitutup`, `grafikTahunan`, `persenBatang`. Tambah computed (PHPDoc array shape seperti yang ada):
     - `ringkasan()`: `saldo` = Σ`saldo_akhir_bulan`, `masuk` = Σ`total_pemasukan`, `keluar` = Σ`total_pengeluaran`, `selisih` =
       masuk − keluar.
     - `dipakaiUntuk()`: semua `pengeluaran` semua Dana sebagai `{kategori, dana, jumlah}`, urut `jumlah` turun (`usort`, stabil: seri
       mengikuti urutan Dana lalu kategori).
     - `danaRinci()`: tiap Dana laporan + `pemasukan`/`pengeluaran` urut `jumlah` turun, `bergerak` (bool: salah satu dari
       `total_pemasukan`, `total_pengeluaran`, `pindah_dana_masuk`, `pindah_dana_keluar`, `saldo_awal_peralihan` ≠ 0), `terbuka` (true
       hanya untuk Dana `bergerak` pertama), `catatan` (string): `Saldo awal bulan {Rupiah}.` bila `saldo_awal_bulan` ≠ 0 atau
       `saldo_awal_peralihan` = 0; lalu `Saldo dari catatan lama {Rupiah}.` bila peralihan ≠ 0; `Pindahan dari dana lain {Rupiah}.` bila
       masuk ≠ 0; `Dipindah ke dana lain {Rupiah}.` bila keluar ≠ 0; digabung satu spasi.
     - `bulanSebelum()` / `bulanSesudah()`: elemen `daftarBulanDitutup` (urut turun) tepat sesudah / sebelum `bulanKunci`, atau null.
     - `daftarTahun()`: tahun unik dari `daftarBulanDitutup`, turun, masing-masing `{tahun, kunci}` dengan `kunci` = bulan Tutup Buku
       terakhir tahun itu.
     - `bulanDiTahun()`: bulan Tutup Buku di tahun `periodeTerpilih`, **naik** (Januari dulu), `{kunci, nama}` (`nama` = nama bulan saja,
       `translatedFormat('F')` locale `id`).
  3. Markup mengikuti `halaman()` dan `danaBaris()` di prototipe, kelas berawalan `keuangan-`:
     - Pembungkus `<div class="keuangan">`. `<div class="keuangan-judul"><h1>Laporan Keuangan</h1><p>{kalimat Tutup Buku}</p></div>`.
     - Belum ada laporan: `<p class="keuangan-kosong">Laporan pertama tampil sesudah Bendahara menutup buku bulan pertama.</p>`, selesai.
     - `<div class="keuangan-susun">` berisi `<div class="keuangan-utama">` lalu `<section class="keuangan-bagian keuangan-lain">`.
     - Pemilih: `<nav class="keuangan-pilih" aria-label="Pilih bulan laporan">`: panah kiri `<a class="keuangan-panah"
       href="{route('keuangan', ['bulan' => kunci])}" wire:navigate aria-label="Bulan sebelumnya: {label}">` + SVG `M15 6l-6 6 6 6`, atau
       bila tidak ada `<span class="keuangan-panah" aria-hidden="true"></span>` (pengganti tempat, tanpa tautan); `<p>{periode}</p>`;
       panah kanan sama (`Bulan berikutnya: {label}`, SVG `M9 6l6 6-6 6`). SVG `viewBox="0 0 24 24" fill="none" stroke="currentColor"
       stroke-width="2.2" stroke-linecap="round" aria-hidden="true"`.
     - Ringkasan: `<section class="keuangan-inti" aria-label="Ringkasan {periode}">` `<h2>Uang masjid di akhir bulan<span
       class="keuangan-rp">{Rupiah saldo}</span></h2>`; `<p class="keuangan-ubah">` = `Bulan ini <b>bertambah {Rupiah}</b>.` /
       `Bulan ini <b>berkurang {Rupiah |selisih|}</b>.` / `Bulan ini <b>tetap</b>.`; `<dl class="keuangan-dua">` dua `<div>`:
       `<dt>Masuk</dt><dd class="keuangan-rp">…</dd>` dan `<dt>Keluar</dt><dd class="keuangan-rp">…</dd>`.
     - `<section class="keuangan-bagian" aria-labelledby="keuangan-pakai">` `<h2 id="keuangan-pakai">Dipakai untuk</h2>` `<ul>` tiap
       `<li class="keuangan-baris"><span>{kategori}<small>{dana}</small></span><span class="keuangan-rp">{Rupiah}</span></li>`; kosong =
       `<p>Tidak ada pengeluaran bulan ini.</p>`.
     - `<section class="keuangan-bagian" aria-labelledby="keuangan-dana">` `<h2 id="keuangan-dana">Uang per dana</h2>`; Dana `bergerak`:
       `<details class="keuangan-dana" @if terbuka open @endif><summary><b>{nama}</b><span class="keuangan-rp">{saldo akhir}</span><span
       class="keuangan-buka"><span class="keuangan-t-buka">Lihat rincian</span><span class="keuangan-t-tutup">Tutup rincian</span>{SVG
       chevron M6 9l6 6 6-6}</span></summary><div class="keuangan-dana-isi"><h3>Masuk {Rupiah total}</h3><ul>{baris kategori atau
       <li class="keuangan-baris"><span>Tidak ada pemasukan.</span></li>}</ul><h3>Keluar {Rupiah total}</h3><ul>{… Tidak ada
       pengeluaran.}</ul><p class="keuangan-catat">{catatan}</p></div></details>`. Dana tidak bergerak: `<div class="keuangan-dana
       keuangan-diam"><b>{nama}</b><span class="keuangan-rp">{saldo akhir}</span><p>Tidak ada transaksi bulan ini.</p></div>`.
     - Laporan bulan lain: `<h2 id="keuangan-lain-judul">Laporan bulan lain</h2>` (section `aria-labelledby`); bila `daftarTahun` > 1:
       `<p class="keuangan-tahun">Tahun</p><nav class="keuangan-kotak keuangan-kotak-tahun" aria-label="Pilih tahun">` tautan per
       tahun (`wire:navigate`, tahun terpilih `aria-current="true"`); lalu `<p class="keuangan-tahun">Bulan di tahun {tahun}</p><nav
       class="keuangan-kotak" aria-label="Bulan tahun {tahun}">` tautan per bulan (`wire:navigate`, bulan terpilih `aria-current="page"`).
     - Tanpa `aria-live`, tanpa JS tambahan (`<details>` bawaan peramban).
  4. Tes LULUS.
- **Kriteria selesai:** `KeuanganPublikTest` (7 tes) dan `KeuanganContohSeederTest` lulus; `git grep -nE "neutral-|emerald|<table|grafik"
  resources/views/pages/keuangan.blade.php` nihil.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "KeuanganPublikTest|KeuanganContohSeederTest"`
- **Di luar cakupan:** CSS (Task 2), `LaporanBulanan`, cetak, Dasbor, `DESIGN.md` (diperbarui Claude).

### Task 2: CSS halaman Keuangan

- **Tujuan:** tampilan sesuai prototipe di HP, tablet, desktop, terang dan gelap.
- **Berkas:** `resources/css/app.css` (tambah bagian `/* Keuangan */` di akhir berkas).
- **Langkah:** salin nilai dari CSS prototipe (`.judul`, `.pilih`, `.panah`, `.inti`, `.baris`, `.dua`, `.bagian`, `.dana*`, `.tahun`,
  `.bulan`, `.kosong`, media query) ke kelas `keuangan-*`, memakai token `--color-*` (`--teks`→`--color-teks`, `--redup`→`--color-redup`,
  `--garis`→`--color-garis`, `--emas-teks`→`--color-emas-teks`, `"Schibsted Grotesk"`→`var(--font-judul)`). Hal yang wajib:
  1. `main:has(> .keuangan)` seperti `main:has(> .donasi)` (lebar `--maks`, `--tepi`, `padding-block: 0 28px`). Di <1080px isi dibatasi
     `.keuangan-susun { max-width: 720px }` (satu kolom); judul seperti `.donasi-judul`.
  2. `.keuangan-panah` 48×48 bulat, garis 1.5px `color-mix(in srgb, currentColor 55%, transparent)`, SVG 22px; `span.keuangan-panah`
     tak terlihat tapi tetap mengisi tempat. `.keuangan-pilih` grid `48px minmax(0,1fr) 48px`, garis atas-bawah, nama bulan 800 1.3rem
     tengah.
  3. Angka ringkasan 800 2.1rem (2.5rem ≥720px), `letter-spacing: -0.02em`, `display: block`; `.keuangan-rp { white-space: nowrap;
     font-family: var(--font-judul) }` dengan komentar tanpa tabular. `.keuangan-dua` dan baris = flex `space-between`, garis atas
     `--color-garis`, padding 12px.
  4. `<details>`: `summary { list-style: none }` + `::-webkit-details-marker { display: none }`, grid `minmax(0,1fr) auto`, ≥44px,
     `cursor: pointer`; `.keuangan-buka` baris penuh, 700 .9rem, warna `--color-emas-teks`, garis bawah; chevron berputar 180° saat
     `[open]` (transisi hanya di `prefers-reduced-motion: no-preference`); `.keuangan-t-tutup` tampil hanya saat `[open]`,
     `.keuangan-t-buka` hanya saat tertutup. `h3` rincian margin atas 20px (yang pertama 4px). `.keuangan-diam p` dan `small` warna
     `--color-redup`.
  5. `.keuangan-kotak`: grid 3 kolom gap 6px; 2 kolom `max-width: 359px`; 6 kolom 720–1079px; `.keuangan-kotak-tahun` 4 kolom di semua
     ukuran. Tautan: tinggi ≥48px, garis 1px `--color-garis`, radius 10px, 600, tengah, tanpa garis bawah; `[aria-current]` latar
     `--color-aktif`, huruf `--color-aktif-teks`, 800. Hover (dibungkus `hover: hover`) latar `color-mix(currentColor 8%)`.
  6. HP <360px: nama Dana dan saldo di baris Dana 1rem (saldo 9 digit tidak menabrak nama).
  7. ≥1080px: `.keuangan-susun { max-width: none; display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(360px, 1fr);
     column-gap: 64px; align-items: start }`, `.keuangan-lain { position: sticky; top: 20px; padding-top: 12px }`; judul h1 2.1rem
     seperti Donasi.
  8. Tanpa latar pada bagian mana pun selain kotak terpilih; tanpa `box-shadow` sisi.
- **Kriteria selesai:** suite Keuangan tetap lulus; build aset lewat resep ag-execute tanpa galat; `rg -n "Keuangan" resources/css/app.css`
  menemukan bagian baru.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter KeuanganPublikTest` lalu build aset (resep ag-execute).
- **Di luar cakupan:** halaman lain, `DESIGN.md`.

### Task 3: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh), tes JS (`--js`), dan lint Pint lewat skrip yang sama (skill vm-test).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed/skipped dicatat di log.

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->

- Task 1: SELESAI | commit 43c7176 (tes b25507b) | `sh scripts/vm-test.sh --filter "KeuanganPublikTest|KeuanganContohSeederTest"` → Tests: 13 passed (195 assertions) | merah dulu (b25507b): 6 failed, 2 passed; `KeuanganPublikTest` 8 tes (7 butir rencana + `test_navigasi_memuat_link_keuangan`), `KeuanganContohSeederTest` 5 tes lulus tanpa ubah; sesuaikan tes lama di `tests/Feature/KeuanganPublikTest.php:50-306`; `git grep -nE "neutral-|emerald|<table|grafik" resources/views/pages/keuangan.blade.php` nihil
- Task 2: SELESAI | commit 8e523fc | `sh scripts/vm-test.sh --filter KeuanganPublikTest` → Tests: 8 passed (130 assertions) | tambah bagian `/* Keuangan */` di `resources/css/app.css:3050-3411`; `git grep -n "Keuangan" resources/css/app.css` → `resources/css/app.css:3050:/* Keuangan */` (`rg` tidak tersedia di PATH Windows); catatan: `scripts/vm-test.sh` tidak menjalankan `npm run build` (aset Vite dibangun di image deploy sesuai `tests/TestCase.php:15`)
- Task 3: SELESAI | commit ae3cc61 (tanpa perubahan kode) | `sh scripts/vm-test.sh` & `sh scripts/vm-test.sh --js` → PHPUnit: Tests: 1016 passed (14062 assertions), 0 failed, 0 skipped; JS: 69 passed, 0 failed, 0 skipped; Pint: PASS 340 files | diverifikasi di VM pada SHA ae3cc61; tidak ada kegagalan atau perubahan kode tambahan

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->

- R1 (Penting, review standar Claude): kotak terpilih memakai `--color-aktif` (DESIGN.md: jangan di permukaan baru; salah di rencana) →
  `--color-aksi`/`--color-aksi-teks` seperti pilihan hari Jadwal | status: selesai (`9e6b3cc`, dikerjakan Claude)
- R2 (Kecil, review spek): label "Tahun"/"Bulan di tahun …" dan teks kosong Dipakai untuk redup 0.95rem, prototipe 1rem/1.05rem warna teks; tes
  "tetap" dan tanpa panah di bulan tunggal belum ada | status: selesai (`9e6b3cc`)
- R3 (Kecil, review standar): duplikasi kecil (pencarian indeks di `bulanSebelum`/`bulanSesudah`, pembanding urut terbesar 3×, larik `catat`
  di tes); `KeuanganContohSeederTest:105` masih `assertDontSee` teks kosong lama | status: dibiarkan (selera, tanpa dampak perilaku)

## Hasil

- AG Task 1–3 disetujui reviewer AG; Claude: R1–R2 + tes `test_bulan_tanpa_pemasukan_dan_pengeluaran`, `DESIGN.md` (bagian Laporan Keuangan,
  pengecualian tabular rupiah Keuangan). Review keamanan (agen, diff `main...keuangan-atap-sujud`): tanpa temuan; `$bulanKunci` publik
  (sudah ada sebelumnya) divalidasi ulang lewat `periodeTerpilih` di setiap baca.
- Suite VM `9e6b3cc`: PHP 1017 lulus (14071 asersi) + JS + Pint bersih. Merge ff `a38fa31`.
- Deploy uji `a38fa31` (2026-12-05), image `mbp-website:pre-keuangan` (= `2f68298`), cadangan
  `~/backups/mbp-{db,storage}-pre-keuangan-20261205-003148.*`, tanpa migrasi. Verifikasi: rute utama 200, `/finance?bulan=2026-09|abc` 200, aset
  https 200, log bersih; tangkapan `.impeccable/review/keuangan-live/` (HP 360 dan desktop 1440 mode gelap) sesuai prototipe.
- Belum teruji di peramban nyata: mode terang di deploy uji (dicek di prototipe), pembaca layar pada `<details>`.

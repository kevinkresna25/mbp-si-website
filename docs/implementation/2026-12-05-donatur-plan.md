# Halaman Donatur (Atap Sujud): per bulan / sepanjang masa, pemilih bulan, tab, pagination — rencana

- **Branch:** `donatur-e20` (dibuat Claude dari `main` `a18d8d7`)
- **Status:** selesai 2026-12-05 (lihat Hasil)
- **Keputusan sumber:** spek `docs/superpowers/specs/2026-11-30-publik-dasbor-redesain-design.md` baris **E20** (no. 1–13); riwayat grilling
  `docs/superpowers/specs/2026-12-05-donatur-grilling.md`. Prototipe yang disetujui pemilik: `.impeccable/mocks/decision/donatur-v2.html`
  (berkas lokal, gitignored, ada di working tree; baca dengan `Get-Content` untuk CSS dan markup; fungsi `halamanHtml()` = acuan struktur;
  data di prototipe hanya contoh; di prototipe pindah halaman/bulan tanpa server, di aplikasi lewat tautan `wire:navigate`).

## Konteks untuk AG

Halaman `/donors` (`resources/views/pages/donatur.blade.php`, komponen Livewire satu berkas `pages::donatur`) masih gaya lama (`neutral-*`,
tab dan pil periode bertepi, 20 baris tanpa halaman). Halaman ditulis ulang untuk jamaah (banyak yang sepuh) sebagai ucapan terima kasih
dan bukti keterbukaan, bukan lomba:

- **Kepala:** `Donatur` (tanpa tautan "Sedekah sekarang").
- **Per bulan · Sepanjang masa:** satu baris dua tautan; terpilih tebal + garis bawah tebal.
- **Pemilih bulan** (hanya Per bulan): panah bulat 48px kiri/kanan dan nama bulan di tengah ("Desember 2026"), sama dengan Keuangan; dari
  bulan pertama yang punya sedekah lunas sampai bulan berjalan; bulan kosong di tengah tetap bisa dibuka.
- **Ringkasan:** total rupiah besar + "dari N jamaah" (tidak tampil bila 0).
- **Tab:** Per bulan = Terbaru · Terbesar · Paling rutin; Sepanjang masa = Terbesar · Paling rutin. Pindah tab di klien (pola tab Kegiatan,
  kode tab dibuat umum), tab menempel saat digulir di HP, tetap tampil di desktop.
- **Daftar:** Terbaru = semua sedekah bulan itu, terbaru dulu, nama + waktu + nominal. Terbesar/Paling rutin = nomor polos, nama, total /
  "N kali", baris "Hamba Allah" terakhir tanpa nomor.
- **Pagination:** 20 baris per halaman, "Halaman 2 dari 7" + tautan "Sebelumnya" / "Berikutnya", tanpa deret nomor.
- Desktop ≥1080px: dua kolom seperti Donasi/Keuangan; kanan (periode, pemilih bulan, ringkasan, catatan) menempel.

Data hanya Sedekah QRIS lunas (`App\Support\Qris\DaftarDonatur`). Beranda ("Donatur terbaru", 3 baris) dan Ringkasan Dasbor
(`DaftarDonatur::urutanRutin`, bulan berjalan) **tidak berubah perilakunya**.

**Berkas wajib dibaca dulu:** `DESIGN.md` (Colors, Typography, Layout, Do's and Don'ts), prototipe di atas,
`resources/views/pages/donatur.blade.php`, `app/Support/Qris/DaftarDonatur.php`, `app/Enums/PeriodeDonatur.php`,
`resources/views/pages/keuangan.blade.php` (pemilih bulan `keuangan-pilih`/`keuangan-panah`, pola tautan `wire:navigate`),
`resources/views/pages/kegiatan.blade.php` (tab, `x-data="tabKegiatan()"`, panel `data-panel`, `hidden="until-found"`),
`resources/js/tab-kegiatan.js`, `resources/js/tab-kegiatan.test.js`, `resources/js/app.js`, `resources/css/app.css` (token `@theme`
`--color-*` baris ~50–90; tab Kegiatan `.kegiatan-pilih*` baris ~2249–2320 dan ~2600; `/* Donasi */` `main:has(> .donasi)` baris ~2682 dan
media query ≥1080px baris ~2995; bagian `/* Keuangan */` untuk panah), `tests/Feature/DonaturTest.php`.

**Aturan desain yang mengikat (DESIGN.md):** tanpa kartu atau wadah berlatar; angka berdiri di batu dengan garis tipis `--color-garis`;
keadaan terpilih dibedakan dengan bidang penuh (`--color-aksi` berhuruf `--color-aksi-teks`, seperti tab Kegiatan) atau tebal + garis
bawah tebal (periode), bukan warna pudar; **jangan pakai `--color-aktif`** di permukaan baru; emas sebagai teks di atas batu hanya
`--color-emas-teks`; target sentuh ≥44px (panah dan tombol halaman 48px); gerak hanya di dalam `@media (prefers-reduced-motion:
no-preference)`; `:hover` dibungkus `@media (hover: hover)`; huruf judul dan angka `var(--font-judul)`, isi Atkinson; tanpa medali,
lingkaran nomor, warna emas/perak/perunggu, kata "peringkat", "juara", "top". **Pengecualian disengaja:** rupiah tanpa kelas `angka`/
`tabular-nums` seperti Donasi/Keuangan (komentar CSS satu baris).

**Aturan repo:**

- Git: hanya `git add` + `git commit` di branch `donatur-e20`; conventional commits; tanpa `Co-Authored-By`/`Generated with`/atribusi AI.
  Tanpa push, merge, rebase, reset, amend.
- Tes hanya di VM lewat `scripts/vm-test.sh` (skill `ag-execute`, "Tes di VM"): `--filter X` untuk PHP, `--js` untuk tes JS, tanpa argumen
  = suite penuh. Hasil tes di Windows tidak dipakai.
- Tanpa dependensi baru (Composer/npm). Teks bahasa Indonesia, salin persis dari rencana ini.
- `modern-web-guidance` dilewati (menggantung di sesi AG); review UI oleh Claude. Skill AG yang boleh: hanya
  `C:\Users\Kevin Kresna\.gemini\config\skills\better-accessibility\SKILL.md` bila perlu. Folder `~/.gemini/skills/`, semua skill
  `antislop*`, dan perintah yang memuat `$` (mis. `$env:`) ditolak izin dan menghentikan run; untuk mencari teks pakai `git grep -n "pola"`.
- Tes lama yang hanya memeriksa teks/markup lama boleh disesuaikan dengan maksud yang sama (sebut berkas:baris di log); tes perilaku tidak
  dilemahkan, kecuali yang perilakunya sengaja diubah rencana ini (disebut di task). Tes lain di `tests/` yang memeriksa teks lama `/donors`
  boleh disesuaikan dengan cara yang sama (cari dulu: `git grep -n "donors\|Donatur" tests`); catat di log.
- Berkas di luar daftar "Berkas" tiap task tidak disentuh (kecuali tes lama di atas); temuan lain dicatat di Log sebagai "Di luar cakupan
  terlihat".
- Waktu selalu `Asia/Jakarta`; tes yang bergantung tanggal memakai `Carbon::setTestNow(...)` seperti tes yang ada.
- **Data donasi publik (area review keamanan):** hanya dibaca; nama yang bertanda `sembunyikan_nama` tidak pernah tampil (selalu "Hamba
  Allah"); tidak ada email, nomor HP, `user_id`, id transaksi, atau status selain lunas di HTML. Parameter URL (`bulan`, `periode`, `tab`,
  `halaman`) divalidasi ketat sebelum dipakai dan tidak pernah masuk query mentah; nilai tidak sah jatuh ke bawaan tanpa galat.

## Review Focus

- Nama Hamba Allah tidak bocor di tab mana pun dan di halaman mana pun dari pagination; baris Hamba Allah hanya di halaman terakhir
  Terbesar/Paling rutin (Task 1, Task 3).
- `?bulan=` di luar [bulan pertama bersedekah, bulan berjalan], format salah, atau array → bulan berjalan; `?halaman=` bukan bilangan bulat
  positif → 1, melebihi jumlah halaman → halaman terakhir; `?periode=pekan` → Per bulan (Task 3).
- Urutan berbagi tetap benar lintas halaman (nomor di halaman 2 melanjutkan, nilai sama nomor sama) (Task 1, Task 3).
- Pindah tab di klien menghapus `halaman` dari URL; perilaku tab Kegiatan tidak berubah (Task 2).
- Desktop ≥1080px: lebar `--maks`, judul sejajar logo, dua kolom; tab tidak disembunyikan (beda dengan Kegiatan) (Task 4).

## Task

### Task 1: Data — periode per bulan, halaman, bulan pertama

- **Tujuan:** `DaftarDonatur` dan `PeriodeDonatur` mendukung bulan mana pun, daftar tanpa batas, dan lewati (offset).
- **Berkas:** `app/Enums/PeriodeDonatur.php` (ubah), `app/Support/Qris/DaftarDonatur.php` (ubah), `tests/Feature/DonaturTest.php` (tes),
  `resources/views/pages/donatur.blade.php` (hanya hapus opsi `Pekan` dari `$pilihanPeriode`, jawaban BLOCKED Task 1; sisanya Task 3).
- **Langkah:**
  1. Tes dulu (GAGAL sebelum implementasi), di `DonaturTest` memakai helper `buatLunas` yang ada:
     - `test_periode_bulan_dan_semua` (ganti `test_periode_pekan_bulan_semua`): `PeriodeDonatur::cases()` hanya `Bulan` dan `Semua`;
       `PeriodeDonatur::tryFrom('pekan')` null; `Bulan->rentang(CarbonImmutable::parse('2025-12-15 10:00', 'Asia/Jakarta'))` =
       `2025-12-01 00:00:00` s.d. `2025-12-31 23:59:59` WIB; `Semua->rentang(...)` null; `label()` tetap `bulan ini` / `sepanjang masa`.
     - `test_terbaru_lewati_dan_jumlah`: 25 sedekah lunas November 2026 → `terbaru(Bulan, $kini, 20, 20)` berisi 5 baris (yang paling lama),
       `terbaru(Bulan, $kini, 20)` 20 baris terbaru; `DaftarDonatur::jumlahSedekah(Bulan, $kini)` = 25 (termasuk Hamba Allah, hanya lunas
       dalam rentang); sedekah Oktober tidak ikut.
     - `test_terbesar_dan_rutin_tanpa_batas`: 25 donatur berbeda → `terbesar(Bulan, $kini, null)` dan `palingRutin(Bulan, $kini, null)`
       25 baris; tanpa argumen batas tetap 20 (perilaku lama untuk pemanggil lain).
     - `test_bulan_pertama`: tanpa sedekah lunas → `DaftarDonatur::bulanPertama()` null; sedekah lunas pertama `2025-10-31 23:30` WIB
       (dan satu sedekah belum lunas lebih awal, `2025-09-01`) → `2025-10-01 00:00:00` WIB (`CarbonImmutable`, zona `Asia/Jakarta`).
     - Tes lama yang memakai `PeriodeDonatur::Pekan` atau label `pekan ini` disesuaikan (Pekan sengaja dihapus).
  2. `PeriodeDonatur`: hapus case `Pekan` dan cabangnya di `label()`/`rentang()`; docblock `rentang()` menyebut "bulan dari `$kini`".
  3. `DaftarDonatur`:
     - `terbaru(PeriodeDonatur $periode, CarbonImmutable $kini, int $batas = 20, int $lewati = 0)`: `->offset(max(0, $lewati))`.
     - `terbesar(..., ?int $batas = 20)` dan `palingRutin(..., ?int $batas = 20)`: `null` = tanpa batas (`ambilBarisUrutan` sudah mendukung).
     - `jumlahSedekah(PeriodeDonatur $periode, CarbonImmutable $kini): int` = `COUNT(*)` dari `kueriLunasPeriode`.
     - `bulanPertama(): ?CarbonImmutable` = awal bulan WIB dari `MIN(lunas_at)` sedekah berstatus Lunas.
  4. Tes LULUS (semua `DonaturTest`, `BerandaTest`, `DasborRingkasanTest`).
- **Kriteria selesai:** tes di atas lulus; `git grep -n "PeriodeDonatur::Pekan\|pekan ini" app resources tests` nihil (kata "Pekan" di
  Kegiatan tidak terkait).
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DonaturTest|BerandaTest|DasborRingkasanTest"`
- **Di luar cakupan:** halaman Donatur (Task 3), Beranda, Dasbor.

### Task 2: Tab dibuat umum (Kegiatan + Donatur)

- **Tujuan:** satu komponen Alpine tab untuk dua halaman; perilaku Kegiatan tetap.
- **Berkas:** `resources/js/tab-kegiatan.js` → ganti nama `resources/js/tab-halaman.js` (`git mv`), `resources/js/tab-kegiatan.test.js` →
  `resources/js/tab-halaman.test.js` (`git mv`), `resources/js/app.js` (ubah), `resources/views/pages/kegiatan.blade.php` (hanya atribut
  `x-data`).
- **Langkah:**
  1. Tes dulu: sesuaikan tes lama ke API baru (semua kasus Kegiatan tetap ada dan lulus dengan konfigurasi Kegiatan), tambah:
     - `normalisasiBagian('rutin', ['terbaru','terbesar','rutin'], 'terbaru')` = `rutin`; nilai lain → `terbaru`.
     - `urlDenganBagian({pathname:'/donors', search:'?bulan=2026-11&tab=terbaru&halaman=3', hash:''}, 'terbesar', {param:'tab',
       sah:['terbaru','terbesar','rutin'], bawaan:'terbaru', hapus:['halaman']})` = `/donors?bulan=2026-11&tab=terbesar`.
     - Dengan `penuhDesktop: false`, di media ≥1080px panel nonaktif tetap `hidden` dan ber-`role="tabpanel"` (beda dengan Kegiatan).
     - Gulir sesudah klik memakai selector `judul` dan `wadah` dari konfigurasi.
  2. API: `export default function tabHalaman({ sah, bawaan, param = 'bagian', penuhDesktop = false, judul = null, wadah = null, hapus = [] })`;
     `normalisasiBagian(nilai, sah, bawaan)`; `indeksBerikutnya` tidak berubah; `urlDenganBagian(lokasi, bagian, { param, sah, bawaan,
     hapus = [] })` (parameter di `hapus` dibuang dari query). Saat `penuhDesktop` false, `terapkanLebar` selalu memakai cabang HP.
     Hilangkan semua nama khusus Kegiatan (`.kegiatan-judul`, `.kegiatan-pilih-wadah`, `BAGIAN_SAH`) dari berkas ini.
  3. `app.js`: `window.Alpine.data('tabHalaman', tabHalaman)` (hapus `tabKegiatan`).
  4. `kegiatan.blade.php`: `x-data="tabHalaman({ sah: ['agenda', 'rutin', 'lewat'], bawaan: 'agenda', param: 'bagian', penuhDesktop: true,
     judul: '.kegiatan-judul', wadah: '.kegiatan-pilih-wadah' })"`.
  5. Tes LULUS.
- **Kriteria selesai:** tes JS lulus; `git grep -n "tabKegiatan\|tab-kegiatan" resources` nihil; tes PHP `--filter Kegiatan` tetap lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --js` lalu `sh scripts/vm-test.sh --filter Kegiatan`
- **Di luar cakupan:** CSS tab (Task 4), halaman Donatur (Task 3).

### Task 3: Komponen dan markup halaman Donatur

- **Tujuan:** isi `/donors` sesuai E20 no. 1–11 dan 13 (tanpa CSS baru).
- **Berkas:** `resources/views/pages/donatur.blade.php` (tulis ulang), `tests/Feature/DonaturTest.php` (sesuaikan tes halaman + tes baru).
- **Langkah:**
  1. Tes halaman dulu (GAGAL dengan halaman lama), `Carbon::setTestNow('2026-12-05 15:00:00')` kecuali disebut lain:
     - `test_halaman_donatur` (sesuaikan): `/donors` tampil `Donatur`, `Per bulan`, `Sepanjang masa`, `Desember 2026`, `Terbaru`,
       `Terbesar`, `Paling rutin`, `Sedekah terbaru Desember 2026`, `Hanya sedekah lewat website yang dihitung.`; tidak tampil
       `Sedekah sekarang`, `Pekan ini`, `neutral-`, `Lihat sepanjang masa`.
     - `test_ringkasan_per_bulan_dan_semua`: sedekah lunas Desember 2026 (2 jamaah, satu Hamba Allah, total Rp350.000) dan November 2026
       (Rp1.000.000) → `/donors` tampil `Rp350.000` + `dari 2 jamaah`; `/donors?bulan=2026-11` tampil `November 2026` + `Rp1.000.000`;
       `/donors?periode=semua` tampil `Rp1.350.000`, `Sedekah terbesar sepanjang masa`, tidak ada tab `Terbaru` (`data-pilih="terbaru"`
       tidak ada) dan tidak ada `aria-label="Pilih bulan"`.
     - `test_pemilih_bulan`: sedekah pertama Oktober 2025 → `/donors` punya tautan `aria-label="Bulan sebelumnya: November 2026"` ber-
       `wire:navigate` dan tanpa `Bulan berikutnya`; `/donors?bulan=2025-10` tanpa `Bulan sebelumnya`, punya `Bulan berikutnya: November
       2025`; `/donors?bulan=2026-02` (bulan tanpa sedekah) tampil `Februari 2026` + `Belum ada sedekah lewat website bulan ini.` + `Rp0`,
       tanpa `dari 0 jamaah`. Kueri tidak sah (`2025-09`, `2027-01`, `bukan`, `2026-13`, `bulan[]=2026-11`) → `Desember 2026`, status 200.
     - `test_periode_pekan_jatuh_ke_bulan`: `/donors?periode=pekan` = tampilan Per bulan (`Desember 2026`, tab `Terbaru`).
     - `test_pagination`: 45 sedekah lunas Desember 2026 dengan waktu berbeda → `/donors` tampil `Halaman 1 dari 3`, tautan
       `Berikutnya` ber-href memuat `halaman=2` dan `wire:navigate`, tanpa tautan `Sebelumnya`; `/donors?halaman=3` tampil `Halaman 3 dari 3`,
       5 baris daftar Terbaru, tanpa tautan `Berikutnya`; `?halaman=9` = halaman 3; `?halaman=0`, `?halaman=abc` = halaman 1. 15 sedekah saja
       → tidak ada `Halaman 1 dari`.
     - `test_urutan_berlanjut_dan_hamba_allah_di_halaman_terakhir`: 21 donatur bernama (nominal berbeda) + 2 sedekah Hamba Allah →
       `/donors?tab=terbesar` halaman 1: 20 baris bernomor 1–20, tanpa `Hamba Allah`; `?tab=terbesar&halaman=2`: nomor `21` dan baris
       `Hamba Allah` + `2 sedekah`; nama asli pemilik sedekah Hamba Allah tidak tampil di halaman mana pun dan di tab mana pun.
     - `test_waktu_terbaru`: sedekah `2026-12-05 14:05` → `Hari ini, 14:05`; `2026-12-04 09:12` → `Kemarin, 09:12`; `2026-12-03 09:12` →
       `3 Des, 09:12`; dengan `setTestNow('2026-01-02 10:00')`, sedekah `2025-12-28 20:30` di `?bulan=2025-12` → `28 Des 2025, 20:30`.
     - `test_tab_awal_dari_url`: `/donors?tab=rutin` → tab `rutin` `aria-selected="true"`, panel `rutin` tanpa `hidden`, panel lain
       `hidden="until-found"`; `?tab=terbaru&periode=semua` → tab `terbesar` terpilih.
     - Tes halaman lama (`test_halaman_donatur_tab_dan_periode`, `test_terbaru_tanpa_nomor_urut`, `test_ringkasan_tampil`) disesuaikan
       ke markup baru dengan maksud yang sama, atau dihapus bila perilakunya sengaja diganti (Pekan, pil periode); catat di log.
  2. Komponen (PHP):
     - Properti `#[Url]`: `string $tab = 'terbaru'`, `string $periode = 'bulan'`, `string $bulan = ''`, `int|string $halaman = 1` (tipe
       longgar supaya `?halaman=abc` tidak galat; dinormalisasi di computed).
     - Computed: `kini()` (WIB); `semua()` (`$periode === 'semua'`); `bulanBerjalan()` (awal bulan `kini`); `bulanAwal()` =
       `DaftarDonatur::bulanPertama() ?? bulanBerjalan`; `bulanTerpilih()`: `$bulan` hanya diterima bila string cocok `/^\d{4}-\d{2}$/`,
       tanggal sah, dan di antara `bulanAwal` dan `bulanBerjalan`; selain itu `bulanBerjalan`. `bulanSebelum()`/`bulanSesudah()` (kunci
       `Y-m` atau null). `periodeData()` = `Semua` atau `Bulan`; `kiniData()` = `bulanTerpilih` (untuk Bulan) atau `kini`. `tabSah()` =
       `['terbesar','rutin']` bila semua, selain itu `['terbaru','terbesar','rutin']`; `tabTerpilih()` = `$tab` bila sah, selain itu
       elemen pertama `tabSah`. `ringkasan()` = `DaftarDonatur::ringkasan(periodeData, kiniData)`.
     - `panel(string $id): array{baris: list<array>, halaman: int, jumlahHalaman: int}`: halaman yang diminta hanya untuk `tabTerpilih`, panel
       lain selalu halaman 1; normalisasi: bukan bilangan bulat positif → 1, lebih dari `jumlahHalaman` → `jumlahHalaman` (minimal 1).
       Terbaru: `jumlahSedekah` + `terbaru(…, 20, ($halaman-1)*20)`. Terbesar/Paling rutin: daftar penuh (`batas` null) + satu baris Hamba
       Allah di akhir bila `hambaAllah['jumlah'] > 0`; jumlah halaman dari jumlah baris gabungan; potong `forPage($halaman, 20)`.
       Konstanta `PER_HALAMAN = 20`.
     - Tautan: helper `tautan(array $ubah): string` = `route('donatur', …)` dengan `periode=semua` (hanya bila semua), `bulan` (hanya Per bulan
       dan bukan bulan berjalan), `tab` (hanya bila bukan elemen pertama `tabSah`), `halaman` (hanya bila > 1). Pindah periode/bulan tidak
       membawa `halaman`.
     - Waktu Terbaru: `Hari ini, H:i` / `Kemarin, H:i` / `j M, H:i` / `j M Y, H:i` (tahun bila bukan tahun `kini`), locale `id`, WIB.
  3. Markup mengikuti `halamanHtml()` di prototipe, kelas berawalan `donatur-`:
     - Pembungkus `<div class="donatur" x-data="tabHalaman({ sah: @js($this->tabSah), bawaan: @js($this->tabSah[0]), param: 'tab',
       judul: '.donatur-judul', wadah: '.donatur-pilih-wadah', hapus: ['halaman'] })">`.
     - `<div class="donatur-judul"><h1>Donatur</h1></div>`, lalu `<div class="donatur-susun">` berisi `<div class="donatur-kiri">` dan
       `<div class="donatur-kanan">`.
     - Kanan: `<div class="donatur-ringkas">` berisi `<nav class="donatur-periode" aria-label="Periode">` dua tautan `wire:navigate`
       (`Per bulan`, `Sepanjang masa`; terpilih `aria-current="true"`); bila Per bulan, `<nav class="donatur-bulan" aria-label="Pilih bulan">`
       persis pola `keuangan-pilih` (panah `<a class="donatur-panah" … wire:navigate aria-label="Bulan sebelumnya: {Nama Tahun}">` SVG
       `M15 6l-6 6 6 6` / `Bulan berikutnya: …` SVG `M9 6l6 6-6 6`, atau `<span class="donatur-panah" aria-hidden="true"></span>`;
       `<p>{Nama bulan Tahun}</p>`); `<section class="donatur-total" aria-label="Ringkasan {label}"><p class="donatur-rp">{Rupiah total}</p>`
       + `<p>dari {N} jamaah</p>` bila N > 0`</section>`; lalu `<p class="donatur-catatan">Hanya sedekah lewat website yang dihitung.</p>`.
     - Kiri: `<div class="donatur-pilih-wadah"><div class="donatur-pilih" role="tablist" aria-label="Daftar donatur">` tombol per `tabSah`
       (`type="button" role="tab" id="tab-{id}" aria-controls="panel-{id}" aria-selected tabindex data-pilih="{id}"`, label `Terbaru` /
       `Terbesar` / `Paling rutin`). Lalu satu `<section id="panel-{id}" class="donatur-panel" role="tabpanel" aria-labelledby="tab-{id}"
       data-panel="{id}">` per tab sah (nonaktif `hidden="until-found"`) berisi `<h2>` judul daftar, daftar, pagination.
     - Judul daftar: `Sedekah terbaru {label}`, `Sedekah terbesar {label}`, `Paling rutin {label}`; `{label}` = `Desember 2026` atau
       `sepanjang masa`. Panel aktif dengan halaman > 1: `<h2 … x-init="$el.scrollIntoView({ block: 'start' })">`.
     - Terbaru: `<ul class="donatur-daftar">` tiap `<li><span class="donatur-nama">{nama}<small>{waktu}</small></span><span
       class="donatur-rp">{Rupiah}</span></li>`. Terbesar/Paling rutin: `<ol class="donatur-daftar donatur-urut">` tiap `<li><span
       class="donatur-no">{urutan}</span><span class="donatur-nama">{nama}</span><span class="donatur-rp">{Rupiah total | "N kali"}</span>
       </li>`; Hamba Allah: `<li class="donatur-ha"><span class="donatur-no" aria-hidden="true"></span><span class="donatur-nama">Hamba Allah
       <small>{N} sedekah</small></span><span class="donatur-rp">{Rupiah}</span></li>`.
     - Kosong: `<p class="donatur-kosong">Belum ada sedekah lewat website bulan ini.</p>`; bila `bulanPertama()` null:
       `Belum ada sedekah lewat website.` (di semua panel dan di Sepanjang masa).
     - Pagination bila `jumlahHalaman` > 1: `<nav class="donatur-halaman" aria-label="Halaman daftar"><p>Halaman {h} dari {n}</p>` lalu tautan
       `<a class="donatur-hal-seb" href="{tautan halaman h-1}" wire:navigate>` SVG kiri + `Sebelumnya` atau `<span class="donatur-hal-seb"
       aria-hidden="true"></span>`, dan `<a class="donatur-hal-ses" …>Berikutnya` + SVG kanan atau span pengganti`</nav>`; tautan membawa
       `tab` panel itu.
  4. Tes LULUS.
- **Kriteria selesai:** `DonaturTest` lulus; `git grep -nE "neutral-|pilihPeriode|pilihTab|Pekan" resources/views/pages/donatur.blade.php`
  nihil.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DonaturTest|BerandaTest|PublicPagesTest|RuteInggrisTest"`
- **Di luar cakupan:** CSS (Task 4), Beranda, Dasbor, `DESIGN.md` (diperbarui Claude).

### Task 4: CSS halaman Donatur

- **Tujuan:** tampilan sesuai prototipe v2 di HP (320/360), tablet, desktop, terang dan gelap.
- **Berkas:** `resources/css/app.css` (tambah bagian `/* Donatur */` di akhir berkas; selector tab Donatur ditambahkan ke daftar selector
  aturan tab Kegiatan yang ada).
- **Langkah:** salin nilai dari CSS prototipe (`.periode-pilih`, `.bulan-pilih`, `.panah`, `.ringkas`, `.daftar`, `.no`, `.halaman`,
  `.kosong`, `.catatan`, media query) ke kelas `donatur-*` memakai token `--color-*` (`--teks`→`--color-teks`, `--redup`→`--color-redup`,
  `--garis`→`--color-garis`, `--batu`→`--color-batu`, `--emas-teks`→`--color-emas-teks`, `"Schibsted Grotesk"`→`var(--font-judul)`). Wajib:
  1. `main:has(> .donatur)` seperti `main:has(> .donasi)`; judul seperti `.donasi-judul` (h1 800 1.75rem, 2.1rem ≥1080px). <1080px isi
     satu kolom `max-width: 720px`; `.donatur-kanan { display: contents }` dan urutan `order`: ringkas 1, kiri 2, catatan 3.
  2. Tab: tambahkan `.donatur-pilih-wadah` / `.donatur-pilih` ke selector aturan `.kegiatan-pilih-wadah` / `.kegiatan-pilih` /
     `.kegiatan-pilih [role='tab']` / `[aria-selected='true']` / `::after` / `@container pilih scroll-state(stuck: top)` (satu pola, tanpa
     menyalin aturan). Khusus Donatur: `grid-template-columns: repeat(3, auto)` (dua tab: `1fr 1fr`, mis. `:has(> :nth-child(2):last-child)`),
     `justify-content: stretch`; <360px tab `font-size: .85rem; padding-inline: 8px`; **tidak** disembunyikan ≥1080px, di desktop tidak
     menempel (`position: static`). `scroll-margin-top` pada `h2` panel cukup untuk tab yang menempel (≈72px) dan bilah.
  3. Periode: flex gap 24px, garis bawah 1px `--color-garis`; tautan ≥48px, 600 1rem, garis bawah 4px transparan; `[aria-current]` 800 +
     garis bawah `--color-teks`.
  4. Pemilih bulan dan panah: sama dengan `keuangan-pilih`/`keuangan-panah` (boleh menambah selector `donatur-*` ke aturan Keuangan, atau
     menyalin nilainya); nama bulan 800 1.3rem, 1.1rem <360px.
  5. Total 800 2.1rem (2.5rem ≥720px), `letter-spacing: -0.02em`; `.donatur-rp { white-space: nowrap; font-family: var(--font-judul) }` +
     komentar tanpa tabular.
  6. Daftar: `li` grid (`minmax(0,1fr) auto`; `.donatur-urut li` `auto minmax(0,1fr) auto`), gap 4px 12px, padding 12px, garis atas
     `--color-garis` kecuali yang pertama; nama 700 1.05rem `overflow-wrap: break-word; min-width: 0`; `small` 400 .9rem `--color-redup`
     blok; nomor 32px kotak tengah 800 .95rem tanpa latar.
  7. Pagination: grid 2 kolom, area `"info info" "seb ses"`, garis atas, `p` tengah; ≥720px `1fr auto 1fr` sebaris; tautan ≥48px bulat
     garis 1.5px `color-mix(in srgb, currentColor 55%, transparent)`, 700 .95rem, SVG 18px; span pengganti tak terlihat.
  8. ≥1080px: `.donatur-susun` grid `minmax(0, 1.6fr) minmax(360px, 1fr)` gap 64px `align-items: start`; `.donatur-kanan { display: block;
     position: sticky; top: 20px; padding-top: 24px }` di kolom 2, kiri kolom 1 baris 1.
  9. Tanpa latar pada bagian mana pun selain tab terpilih; tanpa `box-shadow` selain bayangan tab menempel.
- **Kriteria selesai:** suite Donatur tetap lulus; `git grep -n "/\* Donatur \*/" resources/css/app.css` menemukan bagian baru; `git grep -n
  "color-aktif" resources/css/app.css` tidak bertambah dibanding `main`.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DonaturTest|Kegiatan"`
- **Di luar cakupan:** halaman lain, `DESIGN.md`.

### Task 5: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh), tes JS (`--js`), dan lint Pint lewat skrip yang sama (skill vm-test).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed/skipped dicatat di log.

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->
- Task 1: BLOCKED | (1) Menghapus `PeriodeDonatur::Pekan` di Task 1 membuat `resources/views/pages/donatur.blade.php:109` (`PeriodeDonatur::Pekan->value`) galat fatal saat `DonaturTest` merender `/donors`, tetapi berkas itu di luar cakupan Task 1 (Task 3): pilih (A) izinkan hapus baris `Pekan` di `resources/views/pages/donatur.blade.php:109` pada Task 1, atau (B) tunda penghapusan `PeriodeDonatur::Pekan` ke Task 3? (2) Kriteria `git grep -n "Pekan" app resources tests` nihil cocok dengan 5 berkas Kegiatan (`KegiatanForm.php`, `JadwalKegiatan.php`, `JadwalKegiatanTest.php`, `KegiatanResourceTest.php`, `KontenPublikTest.php`): apakah kriterianya diganti menjadi `git grep -n "PeriodeDonatur::Pekan" app resources tests` nihil?
- Task 1: JAWABAN (Claude) | (1) A: hapus opsi `Pekan` di `resources/views/pages/donatur.blade.php` pada Task 1 (berkas ditambahkan ke daftar Berkas Task 1); tes halaman lama yang memakai `periode=pekan` disesuaikan seperlunya, ditulis ulang di Task 3. (2) Ya, kriteria diganti (lihat Task 1).
- Task 1: SELESAI | commit 9600c1e | `sh scripts/vm-test.sh --filter "DonaturTest|BerandaTest|DasborRingkasanTest"` → Tests: 51 passed (529 assertions) | merah dulu (commit f53381d): 7 failed, 9 passed (`PeriodeDonatur::cases()` masih memuat `Pekan`, `terbaru` belum mendukung offset, `terbesar` TypeError untuk batas `null`, `bulanPertama()` belum ada); tes lama disesuaikan di `tests/Feature/DonaturTest.php:483,548,607-609,646,708-713,742-746`; `git grep -n "PeriodeDonatur::Pekan" app resources tests` dan `git grep -n "PeriodeDonatur::Pekan\|pekan ini" app resources tests/Feature/DonaturTest.php` nihil (di `tests/` tersisa 3 frasa non-Donatur: `KonfirmasiDonasiResourceTest.php:430,444` "akhir pekan ini", `HtmlBersihTest.php:136` "Kajian rutin pekan ini libur.")
- Task 2: SELESAI | commit 705e829 | `sh scripts/vm-test.sh --js` → tests 72, pass 72, fail 0; `sh scripts/vm-test.sh --filter Kegiatan` → Tests: 61 passed (1078 assertions) | merah dulu (commit 84bf742): JS fail 1 (`ERR_MODULE_NOT_FOUND` `/app/resources/js/tab-halaman.js`), PHP 1 failed, 60 passed (`To contain: x-data="tabHalaman(...)"`); tes lama disesuaikan di `tests/Feature/KontenPublikTest.php:456`; `git grep -n -e tabKegiatan -e tab-kegiatan resources` nihil
- Task 3: SELESAI | commit 691a8d9 | `sh scripts/vm-test.sh --filter "DonaturTest|BerandaTest|PublicPagesTest|RuteInggrisTest"` → Tests: 90 passed (922 assertions) | merah dulu (commit 21d08ee): 11 failed, 12 passed (halaman lama masih memakai judul, markup `neutral-*`, format waktu, dan panel tunggal lama); tes halaman lama disesuaikan di `tests/Feature/DonaturTest.php:538-595` (`test_halaman_donatur`), `:924-1021` (`test_halaman_donatur_tab_dan_periode`), `:1023-1054` (`test_terbaru_tanpa_nomor_urut`), dan `test_ringkasan_tampil` diganti `test_ringkasan_per_bulan_dan_semua` (`:597-639`); `git grep -n -e neutral- -e pilihPeriode -e pilihTab -e Pekan resources/views/pages/donatur.blade.php` nihil
- Task 4: SELESAI | commit 968f2f8 | `sh scripts/vm-test.sh --filter "DonaturTest|Kegiatan"` → Tests: 84 passed (1408 assertions) | bagian `/* Donatur */` di `resources/css/app.css:3420` + selector tab berbagi dengan `.kegiatan-pilih*`; `git grep -n "color-aktif" resources/css/app.css` tetap 2 baris (baris 83–84, sama dengan `main`)
- R1: SELESAI | commit 503b405 | `sh scripts/vm-test.sh --filter "DonaturTest|BerandaTest|Kegiatan"` → Tests: 107 passed (1596 assertions) | selektor Beranda di `resources/css/app.css:1172,1176,1187,1192,1229` dibatasi ke `.bagian.donatur` agar tidak bocor ke `/donors`; diverifikasi di VM pada SHA 503b405 (cocok lokal); `git grep -n "color-aktif" resources/css/app.css` tetap 2 baris (baris 83–84)
- Task 5: SELESAI | commit f6dcefc | `sh scripts/vm-test.sh` → JS: tests 72, pass 72, fail 0, skipped 0; PHP: Tests: 1027 passed (14222 assertions), 0 failed, 0 skipped; Pint: PASS (340 files) | tes lama disesuaikan di `tests/Feature/SedekahQrisContohSeederTest.php:169-178` (baris 177 sebelumnya memeriksa teks markup lama `Hamba Allah:`, disesuaikan ke `Hamba Allah<small>{N} sedekah</small>`); diverifikasi di VM pada SHA f6dcefc (cocok lokal)
- R2: SELESAI | commit 38f56cb | `sh scripts/vm-test.sh --filter 'DonaturTest|BerandaTest|PublicPagesTest|RuteInggrisTest'` → Tests: 90 passed (932 assertions) | merah dulu (commit f51521d): 2 failed, 21 passed (`tabindex="-1"` pada `<h2>` dan `x-on:click` pagination belum ada); `<h2>` tiap panel di `resources/views/pages/donatur.blade.php:344-347` diberi `tabindex="-1"` + `x-init` cek `sessionStorage` `donatur-gulir` lalu `scrollIntoView` + `focus({ preventScroll: true })`, tautan pagination (`:389,:405`) diberi `x-on:click` simpan `panel-{id}`; tes disesuaikan di `tests/Feature/DonaturTest.php:730-782,841-844`; diverifikasi di VM pada SHA 38f56cb (cocok lokal)
- R3: SELESAI | commit 7fb2fbb | `sh scripts/vm-test.sh --js` → tests 75, pass 75, fail 0, skipped 0 | merah dulu (commit 9a47722): tests 75, pass 73, fail 2 (`pilih()` belum memanggil `Livewire.navigate` maupun `window.location.assign` saat parameter `hapus` ada di query); `pilih()` di `resources/js/tab-halaman.js:115-128` menavigasi lewat `window.Livewire.navigate(urlBaru)` (fallback `window.location.assign(urlBaru)` bila `Livewire.navigate` tidak ada) lalu `return` tanpa mengubah panel di klien saat ada parameter `hapus` di `window.location.search`, dan tetap di klien saat parameter itu tidak ada / `hapus` kosong; tes lama di `resources/js/tab-halaman.test.js:734-777` disesuaikan (tanpa `&halaman=3` karena perilaku saat `hapus` ada sengaja diubah R3) + 3 tes baru di `:779-913`; diverifikasi di VM pada SHA 7fb2fbb (cocok lokal)
- R4: SELESAI | commit a9ba6cf | `sh scripts/vm-test.sh --filter 'DonaturTest|BerandaTest|PublicPagesTest|RuteInggrisTest'` → Tests: 91 passed (1016 assertions) | tambah `test_parameter_url_larik_jatuh_ke_bawaan` di `tests/Feature/DonaturTest.php:943-995` untuk `?halaman[]=1`, `?halaman[]=2`, `?tab[]=x`, `?tab[]=rutin`, `?periode[]=x`, `?periode[]=semua`, dan gabungan keempatnya; langsung hijau di VM (`DonaturTest`: 24 passed, 424 assertions) sehingga komponen `resources/views/pages/donatur.blade.php` tidak perlu diubah; diverifikasi di VM pada SHA a9ba6cf (cocok lokal)
- R5: SELESAI | commit 14c819a | `sh scripts/vm-test.sh --filter 'DonaturTest|BerandaTest|PublicPagesTest|RuteInggrisTest|Kegiatan'` → Tests: 142 passed (1966 assertions) | merah dulu (commit 20b710a): 1 failed, 24 passed (`tests/Feature/DonaturTest.php:1010`, anak pertama `.donatur-susun` masih `donatur-kiri`, bukan `donatur-kanan`); `<div class="donatur-kanan">` dipindah ke sebelum `<div class="donatur-kiri">` di `resources/views/pages/donatur.blade.php:304-366`; `resources/css/app.css` sudah memenuhi aturan R5 (`<1080px` `:3448-3467` `display: contents` + `order` 1/2/3; `≥1080px` `:3745-3758` kiri `grid-column: 1; grid-row: 1`, kanan `display: block; grid-column: 2; grid-row: 1; position: sticky`) sehingga tidak perlu diubah dan ikut dijaga di `test_urutan_dom_ringkasan_sebelum_daftar` (`tests/Feature/DonaturTest.php:997-1065`); diverifikasi di VM pada SHA 14c819a (cocok lokal)
- R6: SELESAI | commit 02a52d8 | `sh scripts/vm-test.sh` → JS: tests 75, pass 75, fail 0, skipped 0; PHP: Tests: 1029 passed (14339 assertions), 0 failed, 0 skipped; Pint: PASS (340 files) | selektor `.donatur-judul h1` (dasar dan `≥1080px`), `.donatur-kosong`, `.donatur-rp`, `.donatur-bulan`, `.donatur-bulan p`, `.donatur-panah` (+ `svg`, `span`, `:hover`) digabung ke aturan `keuangan-*` di `resources/css/app.css` dengan pengecualian yang memang beda tetap dipertahankan (`.donatur-bulan` `margin-top: 12px; border-block-start: 0`, `.donatur-bulan p` `1.1rem` `<360px`, `.donatur-kosong` `padding-block: 20px 8px`); `PeriodeDonatur::label()` dihapus dari `app/Enums/PeriodeDonatur.php` beserta 2 asersinya di `tests/Feature/DonaturTest.php:272-273`; `git grep -n "color-aktif" resources/css/app.css` tetap 2 baris (baris 83–84); diverifikasi di VM pada SHA 02a52d8 (cocok lokal)

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->
- R1 (Penting): Aturan Beranda `.donatur li span:first-child { min-width: 0; overflow-wrap: anywhere; }` (`resources/css/app.css:1187`, spesifisitas `(0,2,2)`) ikut cocok ke pembungkus `<div class="donatur">` di `/donors` (`resources/views/pages/donatur.blade.php:298`) dan mengalahkan `.donatur-no` (`:3602`, `(0,1,0)`) serta `.donatur-nama` (`:3614`, `(0,1,0)`). Akibatnya `min-width: 32px` pada `.donatur-no` tertimpa menjadi `0` (kotak nomor 32px gagal; di tab Terbesar/Paling rutin lebar kolom nomor menyusut sesuai digit dan menjadi `0px` pada baris Hamba Allah sehingga kolom nama antarbaris tidak sejajar), `overflow-wrap: break-word` pada `.donatur-nama` di tab Terbaru tertimpa menjadi `anywhere`, dan `.donatur li` (`:1176`) membocorkan `justify-content: space-between` serta `font-size: 0.9rem` → batasi selektor Beranda di `resources/css/app.css:1172-1195` (dan `:1229`) menjadi `.bagian.donatur` (Beranda memakai `<section class="bagian donatur">` di `resources/views/pages/beranda.blade.php:429` sehingga tampilan Beranda tetap sama) agar tidak ada aturan Beranda yang bocor ke `/donors` | status: selesai (`503b405`)
- R2 (Penting, review spek Claude): gulir ke judul daftar hanya saat `halaman > 1`, juga saat memuat langsung `?halaman=2`, dan tidak saat
  kembali ke halaman 1 lewat "Sebelumnya"; fokus tidak pindah → di `resources/views/pages/donatur.blade.php`: tiap tautan pagination diberi
  `x-on:click="sessionStorage.setItem('donatur-gulir', '{id panel}')"`; `<h2>` panel diberi `tabindex="-1"` dan `x-init="if (sessionStorage.
  getItem('donatur-gulir') === '{id panel}') { sessionStorage.removeItem('donatur-gulir'); $el.scrollIntoView({ block: 'start' });
  $el.focus({ preventScroll: true }) }"` (ganti `x-init` lama); `h2:focus-visible` tanpa kotak fokus aneh tidak perlu diubah. Tidak ada tes PHP
  untuk perilaku klien; tes yang ada memeriksa atribut lama disesuaikan (cari `scrollIntoView` di `tests/`). | status: selesai (`38f56cb`)
- R3 (Penting, review spek Claude): pindah tab di klien saat URL memuat `halaman` membuat tab asal tetap di halaman N sementara URL sudah
  tanpa `halaman` (kembali ke tab itu = "Halaman N dari M" palsu) → di `resources/js/tab-halaman.js` `pilih()`: bila salah satu parameter di
  `hapus` ada di `window.location.search`, jangan ganti panel di klien; panggil `window.Livewire.navigate(urlBaru)` (fallback
  `window.location.assign(urlBaru)` bila `Livewire.navigate` tidak ada) lalu `return`. Tanpa parameter itu perilaku tetap (tanpa server).
  Kegiatan (`hapus` kosong) tidak terpengaruh. Tes JS baru di `resources/js/tab-halaman.test.js` untuk kedua cabang. | status: selesai (`7fb2fbb`)
- R4 (Penting, review keamanan/spek Claude): parameter URL berbentuk larik (`?halaman[]=1`, `?tab[]=x`, `?periode[]=x`) belum dites; properti
  bertipe bisa memicu galat 500 → tambah tes di `tests/Feature/DonaturTest.php` (status 200 dan jatuh ke bawaan: halaman 1, tab Terbaru, Per
  bulan) seperti tes `bulan[]` yang ada; bila merah, perbaiki di komponen (mis. properti tanpa tipe ketat + normalisasi di computed) tanpa
  mengubah perilaku lain. | status: selesai (`a9ba6cf`)
- R5 (Penting, review spek Claude, aksesibilitas): urutan DOM = daftar dulu baru periode/bulan/ringkasan, sedangkan tampilan HP sebaliknya
  (pembaca layar dan Tab papan ketik tidak sesuai urutan E20 no. 2) → di `donatur.blade.php` pindahkan `<div class="donatur-kanan">` ke
  **sebelum** `<div class="donatur-kiri">`; di `resources/css/app.css` sesuaikan: <1080px `order` tetap ringkas 1, kiri 2, catatan 3; ≥1080px
  kiri `grid-column: 1; grid-row: 1`, kanan `grid-column: 2; grid-row: 1` (menempel seperti sekarang). Tampilan tidak berubah. | status: selesai (`14c819a`)
- R6 (Kecil, review standar Claude, "satu cara per hal"): CSS `.donatur-bulan`, `.donatur-panah` (termasuk `span` tak terlihat dan hover),
  `.donatur-rp`, `.donatur-judul h1`, `.donatur-kosong` menyalin nilai `keuangan-*` → hapus salinan dan tambahkan selector `donatur-*` ke
  aturan Keuangan yang sama (daftar selector), kecuali nilai yang memang beda (nama bulan 1.1rem <360px tetap). `PeriodeDonatur::label()`
  tidak dipakai lagi → hapus beserta asersinya di `DonaturTest`. Tampilan tidak berubah. | status: selesai (`02a52d8`)
- R7 (Kecil, reviewer AG R2): akses `sessionStorage` tanpa `try` → dibungkus `try { … } catch (e) {}` | status: selesai (`ca55169`, tes `23c2eba`, dikerjakan Claude)
- Dibiarkan (review standar/keamanan Claude): garis bawah periode (keputusan pemilik E20 no. 3, dicatat di `DESIGN.md`); daftar Terbesar/Paling rutin
  dimuat penuh lalu dipotong per halaman (cukup untuk ukuran data sekarang; tambah cache/batas bila donatur ribuan); metode pembantu publik di
  komponen (tanpa eksposur data, review keamanan); nama `bagian` di `tab-halaman.js`; baris Hamba Allah di Terbaru tetap memuat jam dan nominal
  (perilaku lama, dicatat untuk pemilik).

## Hasil

- AG Task 1–5 + R1–R6 disetujui reviewer AG (review R6 tidak selesai karena kuota AG habis, diperiksa Claude). Claude: jawaban BLOCKED Task 1,
  izin `git mv` untuk AG, R2–R6 dari review standar/spek/keamanan, R7 (`sessionStorage` dalam `try`), `DESIGN.md` bagian Donatur.
  Review keamanan (agen, diff `main...donatur-e20`): tanpa temuan Tinggi/Sedang; catatan Rendah di Review.
- Suite VM `23c2eba`: PHP 1029 lulus (14339 asersi) + JS 75 + Pint bersih. Merge ff `e7088ae`.
- Deploy uji `e7088ae` (2026-12-05), image `mbp-website:pre-donatur` (= `a38fa31`), cadangan
  `~/backups/mbp-{db,storage}-pre-donatur-20261205-110901.*`, tanpa migrasi. Verifikasi: rute utama 200, `/donors` dengan `periode=semua`,
  `bulan=2026-09&tab=terbesar`, `bulan=abc&halaman=xyz`, `halaman[]=1`, `periode=pekan` → 200; aset https 200; log bersih. Tangkapan
  `.impeccable/review/donatur-live/` (HP 360 dan desktop 1440, mode gelap) sesuai prototipe v2. Image `pre-review-ui` dihapus.
- Belum teruji di peramban nyata: gulir ke judul daftar sesudah pindah halaman dan pindah tab lewat server di halaman >1 (butuh data >20
  baris; deploy uji baru punya 1 sedekah Desember), mode terang di deploy uji (dicek di prototipe), pembaca layar.

# Halaman Kabar (Atap Sujud): daftar bersorotan, label tahun, detail dua kolom, Bagikan, pratinjau tautan — rencana

<!-- Templat rencana untuk dikerjakan AG (skill ag-delegate). Salin ke
docs/implementation/<YYYY-MM-DD>-<slug>-plan.md, isi semua <...>, hapus komentar ini.
AG tidak memuat CLAUDE.md otomatis: semua aturan dan fakta yang dibutuhkan task
harus tertulis di sini atau di berkas yang ditunjuk dengan path persis. -->

- **Branch:** `kabar-e21` (dibuat Claude dari `main` `900cdae`)
- **Status:** selesai 2026-12-06 (lihat Hasil)
- **Keputusan sumber:** spek `docs/superpowers/specs/2026-11-30-publik-dasbor-redesain-design.md` baris **E21** (no. 1–14; sumber kebenaran);
  riwayat grilling `docs/superpowers/specs/2026-12-05-kabar-grilling.md`. Prototipe yang disetujui pemilik:
  `.impeccable/mocks/decision/kabar-v7.html` (berkas lokal, gitignored, ada di working tree; baca dengan `Get-Content` untuk CSS dan fungsi
  `daftar()` / `detail()` / `barisB()` sebagai acuan struktur; tampilan bawaan = foto baris lebar di bawah judul; data contoh hanya contoh;
  di prototipe pindah halaman dan buka detail lewat `?halaman=` / `?baca=`, di aplikasi lewat Livewire). Kelas `.v4`, `.baris`, `.mini`,
  `.kolom-kabar`, `.susun-detail` di prototipe hanya nama sementara; di aplikasi pakai nama di rencana ini.

## Konteks untuk AG

Halaman `/news` (`resources/views/pages/kabar.blade.php`, komponen Livewire satu berkas `pages::kabar`) dan `/news/{slug}`
(`resources/views/pages/kabar-detail.blade.php`, `pages::kabar-detail`) masih gaya lama (utilitas `neutral-*`, judul bertaut + tanggal +
cuplikan, `max-w-3xl`). Keduanya ditulis ulang ke Atap Sujud untuk jamaah (banyak yang sepuh). Ringkasan E21:

- **Daftar = pola "Kabar terbaru" Beranda.** Halaman 1: kabar pertama (sematan dulu lalu terbaru) yang **berfoto** jadi **sorotan** (foto 16:9,
  tanggal lengkap "28 November 2026", judul, tanpa cuplikan); kalau kabar pertama tanpa foto, tidak ada sorotan (tersemat tanpa foto = baris
  biasa, tanpa label "Disematkan"). Kabar lain = **baris** (kolom tanggal 56px: angka + bulan pendek, lalu judul); bila berfoto, **foto rasio asli
  di bawah judul** (selebar kolom judul, maks 400px, tinggi maks 280px, `object-fit: cover`, `loading="lazy"`). Tanpa cuplikan, kata relatif
  ("Hari ini"), linimasa, label bulan.
- **Label tahun** besar ("2025" + garis) saat tahun berganti, juga di atas halaman yang mulai di tahun lalu; kolom tanggal di bawahnya tanpa tahun.
- 10 per halaman, **pagination pola Donatur** ("Halaman x dari y" + dua tombol bulat 48px); komponen bersama `x-paginasi` diubah ke pola itu
  (Kegiatan "Sudah lewat" ikut, susunannya tetap); gulir ke judul tetap.
- Kepala seperti Kegiatan: "Kabar" + tautan "Galeri ›". Kosong: "Belum ada kabar. Pengumuman dan berita masjid akan tampil di sini." + "Lihat
  kegiatan". Tanpa filter, kategori, pencarian, lompat bulan.
- **PC ≥1080px:** selebar `--maks` (1200px), judul sejajar logo; sorotan foto 16:9 kiri (maks 520px) + tanggal dan judul besar kanan; daftar dua
  kolom urut ke bawah (`column-count: 2`), label tahun membentang. 720–1079px: sorotan foto 4:3 kiri seperti Beranda.
- **Detail:** "‹ Kabar" → judul → tanggal lengkap dengan hari ("Jumat, 4 Desember 2026"; Minggu = "Ahad") → **Bagikan** → foto selebar kolom (ketuk =
  `<dialog>` penuh layar di halaman yang sama, tombol Tutup besar, bukan tab baru) → isi 1.1rem/1.7 → "Buka album foto" → "Kabar lainnya" (3 terbaru
  selain yang dibuka, baris yang sama) + "Semua kabar ›". PC: dua kolom, tulisan kiri (±720px), "Kabar lainnya" menempel di kanan. Kutipan bergaris
  `garis`, garis bawah tautan di isi `emas-teks`.
- **Bagikan:** Web Share bila ada, selain itu salin tautan + status "Tautan disalin."; teks "Kabar Masjid Bukit Palma: <judul>" + tautan.
- **Pratinjau tautan** (Open Graph + deskripsi) di detail: foto kabar, judul, kalimat pertama isi; tanpa foto = logo masjid `public/images/logo-mbp.webp`.
- **Beranda "Kabar terbaru":** baris berfoto ikut foto rasio asli di bawah judul (komponen baris yang sama dengan `/news`).
- **Perapian Donatur (E21 no. 14):** baris **Hamba Allah** di tab Terbaru `/donors` hanya tanggal ("Hari ini" / "Kemarin" / "3 Des" / "28 Des 2025"), tanpa
  jam; nominal tetap; baris bernama tetap memuat jam. "Donatur terbaru" Beranda sekarang **tidak** menampilkan jam sama sekali (hanya nama dan nominal),
  jadi tidak ada yang diubah di sana selain tes penjaganya.

**Keputusan teknis (dibuat Claude, bukan keputusan produk, jangan diubah tanpa BLOCKED):**

- **Pagination tetap Livewire** (`wire:click="previousPage"` / `nextPage`, `WithPagination`), **bukan** tautan `?halaman=`. Alasan: `x-paginasi` dipakai
  tiga tempat (Kabar, Kegiatan "Sudah lewat", dan Dasbor `Relawan` di panel Filament yang diuji `RelawanPublikTest` lewat `call('nextPage')`);
  gulir ke judul sudah dikerjakan `setPage()` di tiap komponen lewat `$this->js(...)`; `?page=` tetap tercermin di URL oleh Livewire; `bagian=lewat`
  Kegiatan diatur `setPage()`. Yang berubah hanya **tampilan** (pola Donatur) dan tombol yang tak berlaku (Sebelumnya di halaman 1, Berikutnya di halaman terakhir) tidak dirender; kolom grid dipasang eksplisit sehingga tombol yang tersisa tetap di sisinya. Markup Donatur
  sendiri (tautan `wire:navigate`) **tidak** diubah.
- **`x-paginasi` ditata dengan utilitas Tailwind** (bukan kelas baru di `resources/css/app.css`) karena panel Dasbor memuat tema Filament
  (`resources/css/filament/panel/theme.css`, yang memindai `resources/views/components/**`) dan **tidak** memuat `app.css`; kelas `app.css` tidak
  akan terlihat di sana. Jadi komponen ini tidak boleh memakai token `--color-*` atau `text-teks`/`border-garis`: pakai `currentColor`
  (`border-current/55`, `bg-current/8`) dan nilai literal.
- **Pembungkus halaman berkelas `kabar-halaman` dan `kabar-detail`, jangan `kabar`**: `.kabar` sudah dipakai Beranda (`@media (max-width: 719px) .kabar
  { order: 3; border-top: 0 }`, `app.css` baris ~1224) dan akan bocor ke `/news` (pelajaran review R1 rencana Donatur, selektor Beranda bocor ke
  `/donors`). Semua kelas baru berawalan `kabar-`. Aturan Beranda `.baris`, `.tgl`, `.sorotan` global dan hanya dipakai Beranda; komponen baru
  memakainya ulang dan hanya menimpa nilai khusus Kabar di bawah `.kabar-halaman` / `.kabar-detail`.
- **Dua komponen Blade bersama** `resources/views/components/kabar-sorotan.blade.php` dan `kabar-baris.blade.php` dipakai `/news`, "Kabar lainnya", dan
  Beranda (satu cara per hal). Foto memakai `$kabar->urlGambar()` (bertambah `?v=<hash>`; sebelumnya Beranda memakai `route('kabar.gambar', ...)`
  polos; tes Beranda disesuaikan).
- **Meta Open Graph lewat `layoutData`** (`$this->view()->title(...)->layoutData(['og' => [...]])`), layout `resources/views/layouts/app.blade.php` hanya
  mencetaknya bila `$og` ada. Bila `layoutData` tidak tersedia di Livewire 4 (cek: `git grep -n "function layoutData" vendor/livewire` di VM), pakai
  `@push('kepala')` di view detail dan `@stack('kepala')` di `<head>` layout; sebut pilihan di log.
- **Bagikan memperluas `resources/js/bagikan.js`** (komponen Alpine `bagikan`, sudah dipakai detail Kegiatan dengan cadangan WhatsApp) dengan opsi
  `cadangan: 'salin'` pada data; tanpa opsi itu perilaku Kegiatan tidak berubah.
- **DESIGN.md dan CSS tidak ada di luar daftar Berkas tiap task.** `DESIGN.md` (bagian halaman Kabar) diperbarui Claude sesudah review, bukan task AG.

**Berkas wajib dibaca dulu:** `DESIGN.md` (Colors, Typography, Layout, Components, Do's and Don'ts), prototipe di atas,
`resources/views/pages/kabar.blade.php`, `kabar-detail.blade.php`, `kegiatan.blade.php` (kepala `kegiatan-judul` + `kegiatan-tautan`, bagian "Sudah lewat" dan
`x-paginasi`, tombol Bagikan `class="pil"`), `kegiatan-detail.blade.php` (`dataBagikan`), `beranda.blade.php` (bagian "Kabar terbaru" baris ~329–380 dan
"Donatur terbaru"), `donatur.blade.php` (`formatWaktu`, blok pagination), `resources/views/components/paginasi.blade.php`,
`resources/views/layouts/app.blade.php`, `app/Models/Kabar.php`, `app/Support/HtmlBersih.php`, `app/Support/JadwalKegiatan.php`
(`formatTanggalDenganHari`, sudah memakai "Ahad"), `app/Support/Qris/DaftarDonatur.php` (`terbaru`), `resources/js/bagikan.js` dan `bagikan.test.js`,
`resources/css/app.css` (token `@theme` baris ~50–90; `.baris`/`.tgl`/`.sorotan` baris ~935–1066 dan ~1209–1285; `main:has(> .kegiatan)` + `.kegiatan-judul` +
`.kegiatan-tautan` baris ~1983–2020 dan ~2617–2625; `/* Donatur */` baris ~3430 untuk pola pagination `.donatur-halaman`), tes `tests/Feature/KontenPublikTest.php`
(`test_halaman_kabar_daftar_paginasi_dan_keadaan_kosong`, `test_detail_kabar_...`, `test_paginasi_dan_keadaan_kosong_kegiatan`), `BerandaTest.php`
(`test_kabar_pertama_bergambar_...`, `test_kabar_pertama_tanpa_gambar_...`), `DonaturTest.php`, `RelawanPublikTest.php` (pagination Dasbor).

**Aturan desain yang mengikat (DESIGN.md):** tanpa kartu atau wadah berlatar (foto bukan wadah; pengecualian: latar `<dialog>` foto); emas sebagai teks di atas batu hanya
`--color-emas-teks` (tautan "Galeri ›", "Semua kabar ›", garis bawah tautan isi, "Lihat kegiatan"); **jangan pakai `--color-aktif`, `grafit-garis`** di permukaan baru;
`:hover` dibungkus `@media (hover: hover)` di CSS baru; target sentuh ≥44px (tombol pagination, Bagikan, Tutup, "‹ Kabar", tautan kecil 48px);
gerak hanya di dalam `@media (prefers-reduced-motion: no-preference)`; huruf judul dan angka `var(--font-judul)`, isi Atkinson; kelas `angka` untuk tanggal bentuk
angka (kolom tanggal baris); **bukan** untuk frasa "Jumat, 4 Desember 2026" (tabular melebarkan koma, lihat komentar `.kegiatan-detail .berikutnya .tgl-teks`); keadaan
dibedakan dengan bobot/garis, bukan warna pudar; tanpa tanda "Baru", tanpa label "Disematkan".

**Aturan repo:**

- Git: hanya `git add` + `git commit` di branch `kabar-e21`; conventional commits; tanpa `Co-Authored-By`/`Generated with`/atribusi AI. Tanpa push, merge,
  rebase, reset, amend.
- Tes hanya di VM lewat `scripts/vm-test.sh` (skill `ag-execute`, "Tes di VM"): `--filter X` untuk PHP, `--js` untuk tes JS, tanpa argumen = suite
  penuh. Hasil tes di Windows tidak dipakai.
- Tanpa dependensi baru (Composer/npm). Teks bahasa Indonesia, salin persis dari rencana ini.
- `modern-web-guidance` dilewati (menggantung di sesi AG); review UI oleh Claude. Skill AG yang boleh: `tdd` (tiap task berisi kode) dan, hanya bila perlu,
  `C:\Users\Kevin Kresna\.gemini\config\skills\better-accessibility\SKILL.md` (Task 5 dan 7). Folder `~/.gemini/skills/`, semua skill `antislop*`, dan perintah yang
  memuat `$` (mis. `$env:`) ditolak izin dan menghentikan run; untuk mencari teks pakai `git grep -n "pola"`.
- Tes lama yang hanya memeriksa teks/markup lama boleh disesuaikan dengan maksud yang sama (sebut berkas:baris di log); tes perilaku tidak dilemahkan, kecuali
  yang perilakunya sengaja diubah rencana ini (disebut di task). Cari dulu: `git grep -n "kabar\|Kabar" tests`, `git grep -n "Sebelumnya\|Berikutnya" tests`.
- Berkas di luar daftar "Berkas" tiap task tidak disentuh (kecuali tes lama di atas); temuan lain dicatat di Log sebagai "Di luar cakupan terlihat".
- Waktu selalu `Asia/Jakarta`; tes yang bergantung tanggal memakai `Carbon::setTestNow(...)` seperti tes yang ada.
- Jalan pintas diberi komentar satu baris `shortcut: <batas>, <kapan ditingkatkan>` di kode.
- **Area review keamanan (jangan dilewati):** (a) Task 8 mencetak teks dari `isi` buatan pengurus ke atribut `<meta>`; semua nilai lewat `{{ }}` (escape atribut), tidak
  pernah `{!! !!}`; (b) Task 10 menyentuh tampilan data donasi publik: nama bertanda `sembunyikan_nama` tetap selalu "Hamba Allah", tidak ada email, nomor HP, `user_id`,
  id transaksi di HTML; (c) Task 5 mengganti tautan foto dari tab baru ke `<dialog>`; `isi` tetap lewat `HtmlBersih::dari` dan `{!! !!}` hanya untuk keluaran itu.
- Langkah Hostinger tidak ada di rencana ini.

## Review Focus

- Sorotan hanya kabar pertama halaman 1 yang berfoto; tidak muncul di halaman 2 dan seterusnya (Task 1, 2).
- Label tahun: tidak muncul bila semua kabar tahun ini; muncul di atas halaman yang seluruhnya tahun lalu; tanggal di bawah label tanpa tahun (Task 1, 2).
- Kelas `kabar-halaman` tidak mengaktifkan satu pun aturan Beranda `.kabar`; Beranda tidak berubah selain foto baris (Task 3, 9).
- `x-paginasi` terlihat benar dan fungsional di tiga tempat: `/news`, `/activities` bagian Sudah lewat, dan Dasbor Relawan (panel Filament, tanpa `app.css`) (Task 4).
- Gulir ke judul sesudah pindah halaman tetap bekerja di `/news` dan Kegiatan (Task 4).
- Foto detail membuka `<dialog>` dengan tombol Tutup besar, Escape menutup, tanpa JS tetap bertaut ke gambar penuh; fokus kembali ke pemicu (Task 5, 7).
- Bagikan: Web Share bila ada, selain itu salin + "Tautan disalin."; detail Kegiatan tetap memakai cadangan WhatsApp (Task 6).
- Open Graph tidak bocor ke halaman lain; `og:image` URL absolut; tanda kutip dan `<script>` di judul/isi ter-escape (Task 8).
- Baris Hamba Allah tanpa jam di mana pun di `/donors`; nama asli pemilik sedekah tersembunyi tidak tampil (Task 10).

## Task

### Task 1: Urutan sematan dan data susunan daftar

- **Tujuan:** `/news` mengurutkan sematan dulu, dan komponen menyediakan sorotan serta kelompok label tahun untuk markup Task 2 (halaman lama masih jalan).
- **Berkas:** `app/Models/Kabar.php` (ubah), `resources/views/pages/kabar.blade.php` (hanya bagian `new class`), `tests/Feature/KabarHalamanTest.php` (baru),
  `tests/Feature/KontenPublikTest.php` (hanya sesuaikan tes lama bila terdampak).
- **Langkah:**
  1. Tes dulu di berkas baru `KabarHalamanTest` (memakai `Kabar::factory()`, `Livewire::test('pages::kabar')`, `Carbon::setTestNow('2026-12-05 15:00:00',
     'Asia/Jakarta')` kecuali disebut lain; baca data lewat `->instance()`). Harus GAGAL karena `susunan` belum ada dan urutan belum memakai sematan:
     - `test_urutan_sematan_dulu_lalu_terbaru`: A (dibuat 2026-11-01, `sematkan_sampai` 2026-12-10), B (2026-11-20), C (2026-11-25), D (2026-10-01,
       `sematkan_sampai` 2026-12-01, kedaluwarsa), E tersembunyi → `daftarKabar` berurutan A, C, B, D; E tidak ada. `Kabar::untukBeranda()` tetap
       berurutan sama (tes `test_kabar_untuk_beranda_urutan_sematkan_terbaru_dan_batas_3` di `BerandaTest` tetap lulus).
     - `test_sematan_lintas_halaman`: 12 kabar, yang tersemat adalah yang paling lama → ada di halaman 1 urutan pertama (`page=1`), bukan di halaman 2.
     - `test_susunan_sorotan_hanya_kabar_pertama_berfoto_di_halaman_satu`: (a) kabar pertama berfoto → `susunan['sorotan']` = kabar itu dan tidak ada di
       `kelompok`; (b) kabar pertama tanpa foto, kedua berfoto → `sorotan` null dan keduanya ada di `kelompok` (kedua tidak jadi sorotan); (c) `page=2` →
       `sorotan` null walau kabar pertama halaman 2 berfoto; (d) tanpa kabar → `sorotan` null, `kelompok` kosong.
     - `test_susunan_label_tahun`: `kini` 2026-12-05; kabar 2026 ×2, 2025 ×2, 2024 ×1 → `kelompok` = `[tahun null: 2 kabar]`, `[2025: 2]`, `[2024: 1]`;
       semua kabar tahun 2025 → satu kelompok `tahun` 2025 (label di atas halaman yang mulai tahun lalu); semua tahun 2026 → satu kelompok `tahun` null;
       kabar tersemat 2025 di atas kabar 2026 → kelompok `[2025: [tersemat]]` lalu `[2026: ...]` (aturan sama: label tiap kali tahun berbeda dari tahun kabar
       sebelumnya, awal = tahun `kini`). Tahun dihitung di `Asia/Jakarta` (kabar `2025-12-31 20:00` UTC = 2026-01-01 WIB).
  2. `Kabar`: tambah scope `#[Scope] protected function urutanSematan(Builder $query): void` berisi `orderByRaw('CASE WHEN sematkan_sampai IS NOT NULL AND
     sematkan_sampai >= ? THEN 0 ELSE 1 END', [hariIni WIB])`, `orderByDesc('created_at')`, `orderByDesc('id')`; `untukBeranda` memakainya (tanpa mengubah hasilnya).
  3. `pages::kabar`: `daftarKabar()` memakai `Kabar::tampil()->urutanSematan()`, tetap `paginate(10)` dan penjepit halaman lewat batas. Tambah `#[Computed] public
     function susunan(): array` dengan bentuk `array{sorotan: ?Kabar, kelompok: list<array{tahun: ?int, kabar: list<Kabar>}>}` dari item `daftarKabar`:
     `sorotan` = item pertama bila `currentPage() === 1` dan `filled($kabar->gambar)`; sisanya dikelompokkan menurut tahun `created_at` (WIB) dengan aturan di atas
     (`tahun` null bila sama dengan tahun sebelumnya/awal = tahun `kini`).
  4. Tes LULUS.
- **Kriteria selesai:** tes baru lulus; `git grep -n "urutanSematan" app` menemukan scope di `Kabar` dan pemakainya (`untukBeranda`, `pages::kabar`); `BerandaTest` dan
  `KontenPublikTest` filter Kabar tetap lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "KabarHalamanTest|BerandaTest|KontenPublikTest"`
- **Di luar cakupan:** markup dan CSS `/news` (Task 2, 3), cuplikan (dihapus Task 2), Beranda.

### Task 2: Komponen baris/sorotan dan markup `/news`

- **Tujuan:** `/news` memakai susunan baru (sorotan, baris, label tahun, kepala Galeri, kosong) lewat dua komponen Blade bersama; tanpa CSS baru.
- **Berkas:** `resources/views/components/kabar-sorotan.blade.php` (baru), `resources/views/components/kabar-baris.blade.php` (baru),
  `resources/views/pages/kabar.blade.php` (tulis ulang bagian markup, hapus `cuplikan()`, `formatTanggal()` bila tak terpakai), `tests/Feature/KabarHalamanTest.php`,
  `tests/Feature/KontenPublikTest.php` (sesuaikan `test_halaman_kabar_daftar_paginasi_dan_keadaan_kosong`).
- **Langkah:**
  1. Tes dulu (GAGAL dengan halaman lama), tambah di `KabarHalamanTest`:
     - `test_markup_daftar`: kabar pertama berfoto + 2 baris (satu berfoto) → `/news` memuat `<div class="kabar-halaman">` (dan **tidak** ada kelas `kabar` tunggal di
       pembungkus: regex `class="kabar-halaman"`), `<h1 id="kabar-heading"` berisi `Kabar`, tautan `Galeri` ber-`href` `route('galeri')` + `wire:navigate` + kelas
       `kabar-tautan`; satu `<a class="sorotan"` dengan `<img src="{urlGambar}" alt="" loading="lazy">`, `<time datetime="...">28 November 2026</time>` di
       `<span class="meta">`, dan `<h2>` judul; baris `<a class="baris...">` berisi `<div class="tgl"><time ...><b>28</b><span>Nov</span></time></div>` (`<time>` berkelas `angka`) dan
       `<h2>` judul; baris berfoto bertanda kelas `berfoto` dan memuat `<img class="baris-foto" ... alt="" loading="lazy">` setelah `<h2>` di dalam `<div>` yang
       sama; baris tanpa foto tanpa `<img`; tidak ada teks cuplikan isi dan tidak ada `scroll-mt-`, `neutral-`, `max-w-3xl` di markup halaman.
     - `test_label_tahun_markup`: kabar 2026 dan 2025 → `<p class="kabar-tahun" id="kabar-tahun-2025">2025</p>` diikuti `<ul class="kabar-daftar"
       aria-labelledby="kabar-tahun-2025">`; kolom tanggal baris 2025 `<span>Mei</span>` tanpa tahun; kelompok tahun ini tanpa `<p class="kabar-tahun"`.
     - `test_kosong`: tanpa kabar → `Belum ada kabar. Pengumuman dan berita masjid akan tampil di sini.` dan tautan `Lihat kegiatan` ke `route('kegiatan')`; tidak ada
       `kabar-kolom`, tidak ada `Halaman 1 dari`.
     - `test_komponen_baris_tahun_opsional`: render `<x-kabar-baris :kabar="$kabar" tingkat="h3" :dengan-tahun="true" />` untuk kabar tahun lalu → `<span>Mei 2025</span>`;
       untuk kabar tahun ini tanpa tahun; `tingkat="h3"` menghasilkan `<h3>`.
     - Sesuaikan langsung `test_halaman_kabar_daftar_paginasi_dan_keadaan_kosong` di `KontenPublikTest`: kosong → teks
       baru; hapus asersi cuplikan (`Judul Bagian Kalimat penting.`, `akhir-terpotong`, dst., perilaku sengaja dibuang E21 no. 1) dan `<h1 ... scroll-mt-`; urutan
       tetap diperiksa; asersi tombol `Sebelumnya`/`Berikutnya` disesuaikan di Task 4.
  2. `kabar-baris.blade.php`: `@props(['kabar', 'tingkat' => 'h3', 'denganTahun' => false])`; markup persis seperti baris Beranda sekarang
     (`<a href="{{ route('kabar.detail', $kabar) }}" wire:navigate {{ $attributes->class(['baris', 'berfoto' => filled($kabar->gambar)]) }}>` → `<div class="tgl">` dengan
     `<time class="angka" datetime="ISO WIB"><b>{{ d }}</b><span>{{ M id }}{{ tahun bila $denganTahun dan bukan tahun ini }}</span></time></div>` → `<div>` berisi
     `<{{ $tingkat }}>{{ $kabar->judul }}</{{ $tingkat }}>` lalu bila ada gambar
     `<img class="baris-foto" src="{{ $kabar->urlGambar() }}" alt="" loading="lazy">`). Tambah komentar satu baris di atas `<img>`: `{{-- shortcut: foto daftar memakai gambar penuh (sisi
     terpanjang 1600px) tanpa width/height, layout bergeser saat dimuat; buat versi kecil + simpan dimensi bila halaman berat (E21 no. 13) --}}`. `$tingkat` hanya boleh
     `h2` atau `h3` (nilai lain jatuh ke `h3`).
  3. `kabar-sorotan.blade.php`: `@props(['kabar', 'tingkat' => 'h3'])`; `<a href wire:navigate {{ $attributes->class(['sorotan']) }}>` → `<img src="{{ $kabar->urlGambar() }}" alt=""
     loading="lazy">` → `<span class="meta"><time datetime="ISO WIB">{{ j F Y id }}</time></span>` → `<{{ $tingkat }}>judul</{{ $tingkat }}>` (sama dengan sorotan Beranda sekarang;
     gambar hanya dirender bila ada, komponen hanya dipanggil untuk kabar berfoto).
  4. `pages::kabar`: markup `<div class="kabar-halaman">` → `<header class="kabar-judul"><h1 id="kabar-heading" tabindex="-1">Kabar</h1><a href="{{ route('galeri') }}" wire:navigate
     class="kabar-tautan">Galeri <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></a></header>`;
     bila `daftarKabar` kosong `<p class="kabar-kosong">Belum ada kabar. Pengumuman dan berita masjid akan tampil di sini.<br><a href="{{ route('kegiatan') }}" wire:navigate>Lihat kegiatan</a></p>`;
     selain itu sorotan (`<x-kabar-sorotan :kabar="..." tingkat="h2" />`), lalu bila `kelompok` tidak kosong `<div class="kabar-kolom">` berisi per kelompok (label tahun
     `<p class="kabar-tahun" id="kabar-tahun-{tahun}">{tahun}</p>` bila `tahun` bukan null, lalu `<ul class="kabar-daftar" @if tahun aria-labelledby="kabar-tahun-{tahun}">` dengan
     `<li wire:key="kabar-{{ $kabar->id }}"><x-kabar-baris :kabar="$kabar" tingkat="h2" /></li>`), lalu `<x-paginasi :paginator="$this->daftarKabar" label="Navigasi halaman kabar" />`.
     `setPage()` dan penjepit halaman tidak diubah.
  5. Tes LULUS.
- **Kriteria selesai:** `KabarHalamanTest` dan `KontenPublikTest` (Kabar) lulus; `git grep -nE "neutral-|max-w-3xl|cuplikan" resources/views/pages/kabar.blade.php` nihil;
  `git grep -n "class=\"kabar\"\|class=\"kabar " resources/views/pages` hanya menemukan `beranda.blade.php`.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "KabarHalamanTest|KontenPublikTest|PublicPagesTest|KontenContohSeederTest"`
- **Di luar cakupan:** CSS (Task 3), `x-paginasi` (Task 4), Beranda memakai komponen (Task 9), detail (Task 5).

### Task 3: CSS daftar Kabar (HP, tablet, PC)

- **Tujuan:** `/news` tampil seperti prototipe v7 (foto lebar) di HP 320/360, tablet 768, desktop 1440, terang dan gelap.
- **Berkas:** `resources/css/app.css` (ubah selektor `.baris`/`.sorotan` Beranda; tambah selektor Kabar ke aturan Kegiatan yang ada; tambah bagian `/* Kabar */` di akhir
  berkas), `tests/Feature/KabarHalamanTest.php`.
- **Langkah:** salin nilai dari CSS prototipe (blok `.v4 ...`, v5, v6, v7, `.foto-lebar`) memakai token `--color-*` (`--teks`→`--color-teks`, `--redup`→`--color-redup`,
  `--garis`→`--color-garis`, `--batu-2`→`--color-batu-2`, `--emas-teks`→`--color-emas-teks`, `"Schibsted Grotesk"`→`var(--font-judul)`, `--maks`/`--tepi` sudah ada di `:root`).
  1. Tes dulu (membaca `resources/css/app.css` seperti tes CSS yang ada; GAGAL sebelum CSS): `test_css_kabar`: ada komentar `/* Kabar */`; ada `main:has(> .kabar-halaman)`;
     selektor `.kabar-judul` ada di aturan yang sama dengan `.kegiatan-judul`; `.kabar-tautan` sama dengan `.kegiatan-tautan`; ada `.kabar-tahun`, `.kabar-kolom`, `.baris-foto`;
     aturan `.baris h3` / `.sorotan h3` lama sudah menjadi `:is(h2, h3)`; `color-aktif` tidak bertambah (jumlah kemunculan di `app.css` tetap 2); jumlah kemunculan `.kabar {` tidak bertambah
     (kelas Beranda tidak boleh ditiru untuk halaman Kabar).
  2. Perubahan wajib:
     - Selektor Beranda: `.baris:hover h3`, `.baris h3`, `.sorotan h3`, `.sorotan:hover h3` dan `.sorotan h3` di media ≥720px diganti `:is(h2, h3)` (komponen kini merender h2 di `/news`).
       Nilai tidak berubah. Tampilan Beranda tetap.
     - `main:has(> .kegiatan), main:has(.kegiatan-detail)` ditambah `main:has(> .kabar-halaman)` dan `main:has(> .kabar-detail)`; `.kegiatan-judul`, `.kegiatan-judul h1`,
       `.kegiatan-tautan`, `.kegiatan-tautan svg` dan versi ≥1080px (`.kegiatan-judul` padding `20px 8px`, h1 `2.1rem`) ditambah selektor `.kabar-judul` / `.kabar-tautan` (satu pola, tanpa menyalin aturan).
       `.kabar-judul h1 { scroll-margin-top: 0.5rem }`.
     - `/* Kabar */`: (a) `.kabar-halaman .sorotan { border-bottom: 0; padding-block: 4px 14px }`, `.meta` `.85rem`, judul `700 1.25rem / 1.3 var(--font-judul)` `text-wrap: balance`; ≥720px grid kolom
       `minmax(0, min(260px, 45%)) 1fr` gap 20px foto 4:3 (Beranda sudah demikian; judul `1.35rem`, padding-block `8px 16px`); ≥1080px grid `minmax(0, 520px) minmax(0, 1fr)`, gap 40px,
       padding-block `8px 24px`, foto 16:9, judul `1.75rem` `max-width: 22ch`, meta `.95rem`. (b) `.kabar-daftar` `list-style: none; padding: 0`; `li + li` garis atas 1px `--color-garis`;
       daftar pertama sesudah sorotan: garis atas 1px (`.kabar-halaman .sorotan + .kabar-kolom > .kabar-daftar:first-child`). (c) `.kabar-halaman .baris` `align-items: center; min-height: 44px;
       padding-block: 12px`; `.tgl b` `tabular-nums`, `.tgl span` `white-space: nowrap`; judul `700 1rem / 1.3` `text-wrap: balance` (`pretty` bila `.berfoto`), ≥720px `1.1rem`. (d) `.baris.berfoto`
       `align-items: start`; `.tgl` padding-top 2px; `.baris-foto { display: block; width: 100%; max-width: 400px; height: auto; max-height: 280px; margin-top: 10px; object-fit: cover; border-radius: 14px;
       background: var(--color-batu-2) }` (rasio asli, panorama tidak terpotong, foto tegak dipotong tengah; komentar CSS satu baris menyebut ini). Aturan `.baris-foto` global (berlaku juga di Beranda, Task 9).
       (e) `.kabar-tahun { display: flex; align-items: center; gap: 12px; padding-block: 28px 10px; font: 800 1.35rem / 1 var(--font-judul); letter-spacing: -0.01em }`, `::after { content: ''; flex: 1;
       border-top: 1px solid var(--color-garis) }`; `.kabar-tahun + .kabar-daftar { border-top: 0 }`. (f) `.kabar-kosong { padding-block: 20px 8px; font-size: 1rem }`, tautan di dalamnya
       `inline-flex; min-height: 44px; font-weight: 700; color: var(--color-emas-teks)`. (g) ≥1080px: `.kabar-kolom { column-count: 2; column-gap: 64px; border-top: 1px solid var(--color-garis) }`,
       `.kabar-kolom li, .kabar-kolom .kabar-tahun { break-inside: avoid }`, `li { border-top: 0; border-bottom: 1px solid var(--color-garis) }`, `.kabar-tahun { column-span: all; padding-top: 32px }`,
       daftar pertama sesudah sorotan tanpa garis atas ganda (`border-top: 0`, garis sudah di `.kabar-kolom`).
       (h) Hover baris/sorotan: judul bergaris bawah **di dalam** `@media (hover: hover)` (aturan lama Beranda yang tanpa media tidak diubah; catat di Log "Di luar cakupan terlihat").
       (i) Tanpa latar dan tanpa `box-shadow` pada bagian mana pun.
  3. Tes LULUS.
- **Kriteria selesai:** `KabarHalamanTest` lulus; `git grep -n "/\* Kabar \*/" resources/css/app.css` menemukan bagian baru; `git grep -c "color-aktif" resources/css/app.css` tetap 2; suite Beranda tetap lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "KabarHalamanTest|BerandaTest|Kegiatan"`
- **Di luar cakupan:** detail Kabar (Task 5, 7), halaman lain, `DESIGN.md`.

### Task 4: `x-paginasi` jadi pola Donatur (Kabar, Kegiatan, Dasbor Relawan)

- **Tujuan:** satu komponen pagination bergaya Donatur (teks "Halaman x dari y", dua tombol bulat 48px, tombol yang tak berlaku menjadi tempat tak terlihat), tetap Livewire.
- **Berkas:** `resources/views/components/paginasi.blade.php` (tulis ulang), `tests/Feature/KabarHalamanTest.php`, `tests/Feature/KontenPublikTest.php` (sesuaikan asersi tombol),
  `tests/Feature/RelawanPublikTest.php` (hanya bila asersi markup lama ada; `call('nextPage')` tidak berubah).
- **Langkah:**
  1. Tes dulu (GAGAL dengan tombol lama): `test_paginasi_pola_donatur` di `KabarHalamanTest` dengan 25 kabar:
     - Halaman 1: `Halaman 1 dari 3`; tombol `<button type="button" wire:click="nextPage"` berisi `Berikutnya` + `<svg`; **tidak** ada `Sebelumnya` dalam bentuk apa pun (tidak dirender);
       tidak ada `aria-disabled`, `bg-white`, `neutral-`, `rounded-lg`.
     - Halaman 2 (`?page=2`): kedua tombol aktif (`wire:click="previousPage"` dan `nextPage`).
     - Halaman 3: `previousPage` ada, tidak ada `Berikutnya`.
     - Kelas penting hadir pada tombol: `min-h-[48px]`, `rounded-full`, `border-[1.5px]`, `border-current/55`; `<nav aria-label="Navigasi halaman kabar">` ada; satu halaman saja → tidak ada `<nav`.
     - Perilaku: `Livewire::test('pages::kabar')->call('nextPage')` tetap ber-`assertJs` scroll `kabar-heading`; `previousPage` sama (tes yang ada tetap lulus).
     Sesuaikan asersi regex tombol lama (`aria-disabled="true"`, `>\s*Sebelumnya\s*<\/button>`) di `KontenPublikTest` (baris ~323–346, ~787–816; `test_paginasi_dan_keadaan_kosong_kegiatan`)
     ke bentuk baru dengan maksud sama: tombol aktif ber-`wire:click`, tombol yang tak berlaku tidak ada sama sekali; `assertJs`, `call(...)`, `Halaman 2 dari 2` tetap.
  2. `paginasi.blade.php`: `@if ($paginator->hasPages())` → `<nav aria-label="{{ $label }}" class="mt-2 grid grid-cols-2 items-center gap-2 border-t border-current/20 pt-3 min-[720px]:grid-cols-[1fr_auto_1fr]">`;
     Urutan DOM = urutan tampil di HP dan dibaca pembaca layar: `<p>` dulu, lalu Sebelumnya, lalu Berikutnya (tanpa utilitas `order`; pelajaran review R5 rencana Donatur, urutan DOM harus sama dengan
     tampilan). Penempatan kolom eksplisit: `<p>`: `Halaman x dari y`, `col-span-2 text-center text-[0.95rem] min-[720px]:col-span-1 min-[720px]:col-start-2 min-[720px]:row-start-1`; tombol
     Sebelumnya `col-start-1 justify-self-start min-[720px]:row-start-1`; tombol Berikutnya `col-start-2 justify-self-end min-[720px]:col-start-3 min-[720px]:row-start-1` (HP: info di atas, tombol
     kiri/kanan di bawahnya; ≥720px sebaris `seb info ses`). Tombol aktif: `<button type="button" wire:click="previousPage|nextPage"
     wire:loading.class="cursor-wait opacity-60" wire:target="previousPage,nextPage" class="inline-flex min-h-[48px] cursor-pointer items-center gap-1 whitespace-nowrap rounded-full border-[1.5px]
     border-current/55 px-3.5 text-[0.95rem] font-bold hover:bg-current/8 focus-visible:outline-3 focus-visible:outline-offset-3">` + SVG 18px (`M15 6l-6 6 6 6` kiri
     sebelum teks, `M9 6l6 6-6 6` kanan sesudah teks, `stroke-width="2.2"`, `stroke-linecap="round"`, `aria-hidden="true"`). Tombol yang tak berlaku **tidak dirender** (tanpa `aria-disabled`, tanpa span pengganti). **Tanpa** `text-teks`, `border-garis`, `--color-*`, `font-judul` (tidak ada di tema Filament); warna dan fon mewarisi pembungkus
     (di publik pembungkus sudah `text-teks`/`font-judul` lewat `body`/`h1..`).
  3. Tes LULUS.
- **Kriteria selesai:** tes di atas lulus; `git grep -nE "neutral-|aria-disabled|rounded-lg" resources/views/components/paginasi.blade.php` nihil; `RelawanPublikTest` (pagination Dasbor) dan tes Kegiatan lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "KabarHalamanTest|KontenPublikTest|RelawanPublikTest"`
- **Di luar cakupan:** markup pagination Donatur (`.donatur-halaman`, tautan `wire:navigate`), `resources/css/app.css`, tampilan Dasbor selain tombol ini (Claude memeriksa render Dasbor secara visual; bila
  tombol tidak terbaca di tema Filament tulis di Log "Di luar cakupan terlihat").

### Task 5: Detail Kabar: susunan, tanggal, foto penuh layar, Kabar lainnya

- **Tujuan:** markup `/news/{slug}` sesuai E21 no. 8 dan 11 (Bagikan hanya tombolnya; perilakunya Task 6; CSS Task 7).
- **Berkas:** `resources/views/pages/kabar-detail.blade.php` (tulis ulang), `tests/Feature/KabarHalamanTest.php`, `tests/Feature/KontenPublikTest.php`
  (sesuaikan `test_detail_kabar_membersihkan_xss_dari_database_dan_404_tersembunyi`).
- **Langkah:**
  1. Tes dulu (GAGAL dengan detail lama), tambah di `KabarHalamanTest` (`setTestNow('2026-12-06 10:00')`):
     - `test_detail_susunan_dan_tanggal`: kabar dibuat 2026-12-04 09:00 WIB dan satu lagi 2026-12-06 08:00 WIB → `<time ...>Jumat, 4 Desember 2026</time>` dan `Ahad, 6 Desember 2026`;
       urutan di HTML: tautan kembali (ikon panah kiri + teks `Kabar`) (`route('kabar')`, `wire:navigate`, `aria-label="Navigasi kembali"` dipertahankan) → `<h1>` judul → `<time` → tombol `Bagikan` → foto → `isi-tulisan` →
       `Buka album foto` (hanya bila `tautan_album` berawalan `https://`, `target="_blank" rel="noopener noreferrer"`, teks `(buka di tab baru)` untuk pembaca layar) → `Kabar lainnya`.
       Tanggal dihasilkan `JadwalKegiatan::formatTanggalDenganHari` (tanpa kelas `angka`).
     - `test_detail_foto_dialog`: kabar berfoto → `<a class="kabar-foto-buka" href="{urlGambar}" aria-label="Lihat foto layar penuh"` dengan `x-on:click.prevent="$refs.dialog.showModal()"`, **tanpa**
       `target="_blank"`; `<img ... alt="" ...>` di dalamnya; `<dialog x-ref="dialog" class="kabar-dialog" aria-label="Foto kabar: {judul}">` berisi `<img src="{urlGambar}" alt="" loading="lazy">` dan
       `<button type="button" class="kabar-dialog-tutup" ... x-on:click="$refs.dialog.close()">Tutup</button>`; pembungkus `x-data` ada. Kabar tanpa foto → tanpa `kabar-foto` dan tanpa `<dialog`.
     - `test_kabar_lainnya`: 5 kabar tampil + 1 tersembunyi → detail kabar ke-5 memuat tepat 3 baris (`<x-kabar-baris>`, `<h3>`) berisi 3 kabar terbaru **selain** yang dibuka dan selain yang tersembunyi,
       urut terbaru dulu (sematan tidak dipakai); tautan `Semua kabar` ke `route('kabar')` dengan `wire:navigate`; kolom tanggal baris memuat tahun bila bukan tahun ini (`Mei 2025`). Hanya 1 kabar
       tampil → tidak ada `Kabar lainnya` dan tidak ada `<aside`. `<h2>` `Kabar lainnya` berada di `<aside class="kabar-lainnya" aria-labelledby=...>` setelah `<article>`; keduanya anak `div.kabar-susun`,
       dan pembungkus terluar `div.kabar-detail` (bukan `kabar`).
     - `test_data_bagikan`: pembungkus `.kabar-bagikan` ber-`x-data="bagikan(...)"` yang memuat `"teks":"Kabar Masjid Bukit Palma: {judul}"`, `"judul":"{judul}"`, `"url":"{route detail}"`, `"cadangan":"salin"`; tombol memakai kelas `pil`, atribut `data-bagikan`
       dan teks `Bagikan`, ada `<span class="kabar-bagikan-status" role="status" x-text="status">`.
     - Sesuaikan `test_detail_kabar_membersihkan_xss_...` di `KontenPublikTest`: hapus asersi tautan foto tab baru (`target="_blank"` untuk foto, `max-h-[80vh]`, regex `<a ...><img ... max-h-[80vh]>`,
       perilaku sengaja diganti E21 no. 11); tanggal `Selasa, 24 November 2026`; `assertSee('tab baru')` tetap (tautan album); semua asersi sanitasi `isi` (script, iframe, onerror, style, javascript:) tetap utuh.
  2. `pages::kabar-detail`: ganti `tanggalTerbit` ke `JadwalKegiatan::formatTanggalDenganHari($waktu)`; tambah `#[Computed] kabarLainnya(): Collection` = `Kabar::tampil()->whereKeyNot($this->kabar->getKey())
     ->orderByDesc('created_at')->orderByDesc('id')->limit(3)->get()`; tambah `#[Computed] dataBagikan(): array` = `['judul' => judul, 'teks' => 'Kabar '.config('masjid.nama').': '.judul,
     'url' => route('kabar.detail', $this->kabar), 'cadangan' => 'salin']`. Hapus kelas Tailwind `neutral-*`.
  3. Markup (kelas `kabar-*`): `<div class="kabar-detail"><div class="kabar-susun"><article class="kabar-artikel">` → `<a class="kabar-kembali" ...><svg ...>Kabar</a>` (ikon panah kiri `M13 4 7 10l6 6` seperti detail sekarang) → `<h1>` →
     `<p class="kabar-tanggal"><time datetime="ISO WIB">…</time></p>` → `<div class="kabar-bagikan" x-data="bagikan(@js($this->dataBagikan))"><button type="button" class="pil" data-bagikan><svg …/>Bagikan</button>
     <span class="kabar-bagikan-status" role="status" x-text="status"></span></div>` (`x-data` di pembungkus supaya span membaca `status`; Task 6 membuat komponen hanya mendengarkan klik pada `[data-bagikan]`) → foto (a + `<dialog>`, lihat tes) → `<div class="isi-tulisan">{!! $this->isiBersih !!}</div>`
     → album → `</article>` → `<aside class="kabar-lainnya" aria-labelledby="kabar-lainnya-judul"><h2 id="kabar-lainnya-judul">Kabar lainnya</h2><ul class="kabar-daftar">` baris `<x-kabar-baris :kabar tingkat="h3"
     :dengan-tahun="true" />` `</ul><a class="kabar-tautan" href="{{ route('kabar') }}" wire:navigate>Semua kabar <svg>…</svg></a></aside>`. Foto: `<div class="kabar-foto" x-data>` berisi `<a class="kabar-foto-buka" href=… x-on:click.prevent="$refs.dialog.showModal()"
     aria-label="Lihat foto layar penuh"><img src=… alt="" loading="lazy"></a>` dan `<dialog>` (lihat tes; `x-on:click="if ($event.target === $el) $el.close()"` supaya ketuk di luar foto menutup). Tanpa JS, tautan membuka gambar
     penuh di halaman yang sama (bukan tab baru).
  4. Tes LULUS.
- **Kriteria selesai:** tes baru dan `test_detail_kabar_...` lulus; `git grep -nE "neutral-|max-w-3xl|_blank" resources/views/pages/kabar-detail.blade.php` hanya menemukan `_blank` pada tautan album.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "KabarHalamanTest|KontenPublikTest|PublicPagesTest|RuteInggrisTest"`
- **Di luar cakupan:** perilaku Bagikan (Task 6), CSS (Task 7), meta (Task 8), halaman Profil (memakai `.isi-tulisan` yang sama; kelas itu tidak diubah).

### Task 6: Bagikan: Web Share atau salin tautan

- **Tujuan:** tombol Bagikan Kabar memakai menu bagikan bawaan bila ada, selain itu menyalin tautan dan menampilkan "Tautan disalin."; Kegiatan tidak berubah.
- **Berkas:** `resources/js/bagikan.js` (ubah), `resources/js/bagikan.test.js` (tes).
- **Langkah:**
  1. Tes JS dulu di `bagikan.test.js` (pola `lingkungan = { win, nav }` yang ada; GAGAL karena opsi `cadangan` belum dikenal):
     - `cadangan: 'salin'` + `nav.clipboard.writeText` ada + `nav.share` tidak ada → `bagikanTautan` mengembalikan `'salin'`, `writeText` dipanggil dengan `url`, `win.open` **tidak** dipanggil.
     - `cadangan: 'salin'` + tanpa `nav.share` dan tanpa `clipboard` (atau `writeText` melempar) → `'gagal'`, `win.open` tidak dipanggil.
     - `cadangan: 'salin'` + `nav.share` ada → `'share'` dengan `{ title: judul, text: teks, url }`; `AbortError` → `'batal'` tanpa menyalin; galat lain dari `share` → jatuh ke salin.
     - Pendengar klik: bila `$el` punya anak `[data-bagikan]`, klik pada anak itu memicu `kirim()` dan klik pada anak lain (mis. span status) tidak; bila tidak ada anak itu (detail Kegiatan,
       `$el` = tombol) klik pada `$el` memicu `kirim()` seperti sekarang; `destroy()` melepas pendengar dari elemen yang sama.
     - Tanpa `cadangan` perilaku lama utuh (semua tes yang ada tetap lulus tanpa diubah).
     - Komponen Alpine: dengan `cadangan: 'salin'`, sesudah `kirim()` properti `status` = `Tautan disalin.` (hasil `salin`) atau `Salin alamat dari bilah alamat.` (hasil `gagal`); hasil `share`/`batal` → `status` kosong;
       `status` awal `''`; klik kedua kali saat `sedangBerbagi` tetap ditolak.
  2. `bagikanTautan`: baca `data.cadangan`; bila `'salin'`, ganti cabang WhatsApp dengan `nav.clipboard.writeText(url)` (hasil `'salin'`, atau `'gagal'` bila tidak ada/gagal). `export default function bagikan`:
     tambah `status: ''` dan set sesuai hasil `kirim()`. Tidak mengubah `urlWhatsapp` dan cabang tanpa `cadangan`. `init()`: target pendengar = `this.$el.querySelector('[data-bagikan]') ?? this.$el`
     (simpan targetnya untuk `destroy()`). Komentar satu baris: pesan status hanya untuk `salin` karena menu bawaan sudah memberi umpan balik sendiri.
  3. Tes LULUS.
- **Kriteria selesai:** tes JS lulus (jumlah tes bertambah, 0 gagal); tes PHP `Kegiatan` (tombol Bagikan Kegiatan memakai `x-data="bagikan(`) tetap lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --js` lalu `sh scripts/vm-test.sh --filter "KabarHalamanTest|Kegiatan"`
- **Di luar cakupan:** detail Kegiatan (tidak diubah), CSS status (Task 7).

### Task 7: CSS detail Kabar dan dialog foto

- **Tujuan:** detail tampil seperti prototipe v7 di HP, tablet, PC (dua kolom), terang dan gelap; dialog foto layar penuh dengan tombol Tutup besar.
- **Berkas:** `resources/css/app.css` (tambah di bagian `/* Kabar */`), `tests/Feature/KabarHalamanTest.php`.
- **Langkah:** nilai dari blok prototipe `.kembali`, `.detail h1`, `.detail .tgl`, `.bagikan-wadah`, `.bagikan-status`, `.foto`, `.isi-tulisan`, `.album`, `.lainnya`, `.susun-detail`, `.tautan-kecil`, v4 `.lainnya>h2`, `.isi-tulisan blockquote/a`.
  1. Tes dulu (baca `app.css`; GAGAL sebelum CSS): `test_css_detail_kabar`: ada `.kabar-susun`, `.kabar-artikel`, `.kabar-dialog`, `.kabar-dialog::backdrop`, `.kabar-dialog-tutup`, `.kabar-lainnya`; aturan dialog hanya menampilkan
     `display: grid` di `.kabar-dialog[open]` (jangan di selektor tanpa `[open]`); `.kabar-artikel .isi-tulisan` memuat `font-size: 1.1rem`; tidak ada selektor `.isi-tulisan` global yang diubah (aturan lama tetap);
     `color-aktif` tetap 2 kemunculan.
  2. Wajib:
     - `.kabar-kembali`: `inline-flex; align-items: center; gap: 2px; min-height: 48px; margin-inline-start: -6px; padding-inline-end: 8px; font: 700 1rem var(--font-judul); text-decoration: none`; ikon 22px.
     - `.kabar-artikel h1`: `800 1.75rem / 1.2 var(--font-judul); letter-spacing: -0.015em; text-wrap: balance; overflow-wrap: anywhere`; ≥1080px `2.1rem`. `.kabar-tanggal` margin-top 8px, `1rem`, `--color-redup`.
     - `.kabar-bagikan`: `display: flex; flex-wrap: wrap; align-items: center; gap: 8px 14px; margin-top: 14px`; `.kabar-bagikan .pil { min-height: 48px; font-size: 1rem; padding-inline: 18px }`; `.kabar-bagikan-status` `.95rem` `--color-redup`.
     - `.kabar-foto`: `margin-top: 20px`; `.kabar-foto-buka { display: block }`, `img { display: block; width: 100%; height: auto; max-height: 80vh; object-fit: cover; border-radius: 16px; background: var(--color-batu-2) }`.
     - `.kabar-artikel .isi-tulisan`: margin-top 22px, `font-size: 1.1rem; line-height: 1.7`, `> * + * { margin-top: 1.1rem }`, `h2` `700 1.3rem / 1.35 var(--font-judul); margin-top: 1.8rem`, `blockquote` garis kiri 3px
       `var(--color-garis)` (bukan emas) warna `--color-redup`, `a` `font-weight: 700; text-decoration-color: var(--color-emas-teks); text-decoration-thickness: 2px`. Jangan ubah `.isi-tulisan` global (Profil memakainya).
     - `.kabar-album { margin-top: 24px }` (tautan memakai `.pil`, 48px). `.kabar-lainnya { margin-top: 32px; padding-top: 20px; border-top: 1px solid var(--color-garis) }`, `h2 700 1.25rem / 1.3 var(--font-judul); margin-bottom: 4px`,
       `.kabar-lainnya .kabar-tautan { margin-top: 4px }`; baris di dalamnya memakai aturan `.kabar-daftar`/`.baris` Task 3.
     - ≥1080px: `.kabar-susun { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(320px, 1fr); column-gap: 64px; align-items: start }`, `.kabar-artikel { max-width: 720px }`, `.kabar-lainnya { position: sticky;
       top: 20px; margin-top: 0; padding-top: 56px; border-top: 0 }`; judul sejajar logo (`main:has(> .kabar-detail)` dari Task 3).
     - **Dialog:** `.kabar-dialog { margin: 0; padding: 0; border: 0; width: 100vw; max-width: none; height: 100dvh; max-height: none; background: #0d0e12; color: var(--color-gading); overscroll-behavior: contain }`;
       `.kabar-dialog[open] { display: grid; grid-template-rows: minmax(0, 1fr) auto; justify-items: center; align-items: center; gap: 12px; padding: 12px 16px max(16px, env(safe-area-inset-bottom)) }`;
       `.kabar-dialog::backdrop { background: rgb(0 0 0 / 0.9) }`; `img { max-width: 100%; max-height: 100%; width: auto; height: auto; object-fit: contain; border-radius: 8px }`;
       `.kabar-dialog-tutup { min-height: 52px; width: min(100%, 320px); border-radius: 999px; border: 1.5px solid color-mix(in srgb, currentColor 55%, transparent); background: none; color: inherit;
       font: 800 1.05rem var(--font-judul); cursor: pointer }` + hover di `@media (hover: hover)` isian 8%; `.kabar-dialog :focus-visible { outline-color: var(--color-emas-terang) }` (kontras di latar gelap);
       `html:has(.kabar-dialog[open]) { overflow: hidden }`. Tanpa animasi.
     - Tanpa latar di bagian mana pun selain dialog.
  3. Tes LULUS.
- **Kriteria selesai:** `KabarHalamanTest` lulus; `git grep -n "kabar-dialog" resources/css/app.css` menemukan aturan `[open]`; `git grep -c "color-aktif" resources/css/app.css` tetap 2.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "KabarHalamanTest|KontenPublikTest|Kegiatan"`
- **Di luar cakupan:** detail Kegiatan, Profil, `DESIGN.md`.

### Task 8: Pratinjau tautan (Open Graph + deskripsi) di detail

- **Tujuan:** tautan `/news/{slug}` yang dibagikan menampilkan foto kabar (atau logo), judul, dan kalimat pertama isi.
- **Berkas:** `app/Models/Kabar.php` (ubah: `teksPolos()`, `kalimatPertama()`), `resources/views/pages/kabar-detail.blade.php` (ubah `render()`), `resources/views/layouts/app.blade.php` (ubah `<head>`),
  `tests/Feature/KabarHalamanTest.php`.
- **Langkah:**
  1. Tes dulu (GAGAL: meta belum ada), di `KabarHalamanTest`:
     - `test_meta_detail_berfoto`: `<meta property="og:title" content="{judul}">`, `<meta property="og:description" content="{kalimat pertama}">`, `<meta name="description" content="{kalimat pertama}">`,
       `<meta property="og:image" content="{urlGambar}">` (diawali `http`, absolut), `<meta property="og:url" content="{route detail}">`, `<meta property="og:type" content="article">`,
       `<meta property="og:site_name" content="Masjid Bukit Palma">`.
     - `test_meta_detail_tanpa_foto_memakai_logo`: `og:image` = `asset('images/logo-mbp.webp')` (absolut).
     - `test_kalimat_pertama`: `<p>Pameran dibuka hari ini. Datang ya.</p>` → `Pameran dibuka hari ini.`; isi tanpa tanda baca → seluruh teks; isi lebih dari 200 karakter tanpa titik → 199 karakter + `…`;
       isi kosong → `Kabar terbaru dari Masjid Bukit Palma.`; tag HTML dan `&amp;` ditangani (teks polos, entitas didekode lalu di-escape saat dicetak); `<h2>Judul</h2><p>Isi.</p>` → `Judul Isi.` (spasi antar blok).
       Tambah komentar `shortcut: kalimat dipotong di tanda baca + spasi pertama, singkatan seperti "Dr." memotong lebih awal; ganti ringkasan tersimpan bila pengurus mengeluh`.
     - `test_meta_aman`: judul `Ahad "Spesial" <b>&` dan isi `<p>"><script>alert(1)</script> Halo.</p>` → di `<head>` tidak ada `<script>alert` maupun `"><`; nilai atribut ter-escape (`&quot;`, `&lt;`); halaman lain
       (`/`, `/news`, `/activities`) **tidak** memuat `og:` maupun `<meta name="description"`.
  2. `Kabar`: pindahkan logika `cuplikan()` lama (HtmlBersih → ganti penutup blok jadi spasi → `strip_tags` → `html_entity_decode` → rapikan spasi) menjadi `teksPolos(): string`; `kalimatPertama(int $maks = 200): string`
     (pecah di `(?<=[.!?])\s+`, ambil yang pertama, potong ke `$maks - 1` + `…` bila lebih panjang; kosong → string kosong).
  3. `kabar-detail`: `render()` memakai `->layoutData(['og' => ['judul' => ..., 'deskripsi' => $kabar->kalimatPertama() ?: 'Kabar terbaru dari '.config('masjid.nama').'.', 'gambar' => $kabar->urlGambar() ?? asset('images/logo-mbp.webp'),
     'url' => route('kabar.detail', $kabar)]])` (atau `@push`, lihat Konteks). `layouts/app.blade.php`: sesudah `<title>` tambah `@isset($og)` blok `<meta name="description" content="{{ $og['deskripsi'] }}">` dan lima meta
     `og:*` (semua `{{ }}`); tanpa `$og` tidak ada keluaran. Jangan menambah `twitter:*`.
  4. Tes LULUS.
- **Kriteria selesai:** tes baru lulus; `git grep -n "{!!" resources/views/layouts/app.blade.php` tidak bertambah; `PublicPagesTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "KabarHalamanTest|PublicPagesTest|RuteInggrisTest"`
- **Di luar cakupan:** kartu Twitter, meta halaman lain, render ASC sebagai gambar pratinjau (belum boleh di produksi: **Butuh pemilik**).

### Task 9: Beranda "Kabar terbaru": komponen bersama dan foto baris

- **Tujuan:** Beranda memakai `x-kabar-sorotan` / `x-kabar-baris`; baris berfoto menampilkan foto di bawah judul.
- **Berkas:** `resources/views/pages/beranda.blade.php` (ubah bagian Kabar), `tests/Feature/BerandaTest.php` (sesuaikan 3 tes Kabar).
- **Langkah:**
  1. Tes dulu (GAGAL): di `BerandaTest` sesuaikan `test_kabar_pertama_bergambar_tampil_sebagai_sorotan_dan_lainnya_tetap_baris` (src gambar memakai `$kabar->urlGambar()`; baris berfoto kedua kini memuat
     `<img class="baris-foto" src="{urlGambar kedua}" alt="" loading="lazy">` dan kelas `berfoto`; baris tanpa foto tanpa `<img`; jumlah `sorotan` 1, `baris` 2; asersi `assertStringNotContainsString(route('kabar.gambar',
     $kedua), ...)` dibalik); `test_kabar_pertama_tanpa_gambar_tidak_tampil_sebagai_sorotan` (tetap tanpa kelas `sorotan`; kini tepat satu `<img` milik baris kabar kedua, bukan nol); `<h3>` judul tetap.
  2. `beranda.blade.php`: ganti blok `@if ($loop->first && filled($kabar->gambar))` … `@else` … `@endif` dengan `<x-kabar-sorotan :kabar tingkat="h3" wire:key="beranda-kabar-{{ $kabar->id }}" />` /
     `<x-kabar-baris :kabar tingkat="h3" wire:key="beranda-kabar-{{ $kabar->id }}" />`. `wire:key` diteruskan lewat `$attributes`. Markup yang dihasilkan sama dengan sekarang, ditambah `<time class="angka">` dan
     foto baris (komponen Task 2). Judul bagian, tautan "Semua" (`aria-label="Semua kabar"`), dan `Kabar::untukBeranda()` tidak diubah.
  3. Tes LULUS.
- **Kriteria selesai:** tes Beranda lulus; `git grep -n "beranda-kabar-" resources/views/pages/beranda.blade.php` menemukan dua pemakaian komponen; blok sorotan/baris manual hilang.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "BerandaTest|KabarHalamanTest"`
- **Di luar cakupan:** CSS Beranda (aturan `.baris-foto` dan `.baris.berfoto` sudah dibuat di Task 3), bagian lain Beranda.

### Task 10: Hamba Allah tanpa jam di `/donors` (area review keamanan)

- **Tujuan:** baris Hamba Allah di tab Terbaru hanya memuat tanggal; baris bernama tetap memuat jam; Beranda tidak menampilkan jam.
- **Berkas:** `app/Support/Qris/DaftarDonatur.php` (ubah `terbaru`), `resources/views/pages/donatur.blade.php` (ubah `formatWaktu` dan pemanggilnya), `tests/Feature/DonaturTest.php`, `tests/Feature/BerandaTest.php`.
- **Langkah:**
  1. Tes dulu (GAGAL):
     - `DonaturTest`: `terbaru()` menambah kunci `hamba_allah` (bool, dari `sembunyikan_nama`) → sesuaikan `assertSame(['nama', 'nominal', 'waktu'], array_keys(...))` (baris ~141) menjadi `['nama', 'nominal', 'waktu', 'hamba_allah']`,
       dan asersi `hamba_allah` true/false pada data yang sudah ada.
     - `test_waktu_terbaru` (sesuaikan) + `test_waktu_hamba_allah_tanpa_jam`: `setTestNow('2026-12-05 15:00')`; sedekah bertanda sembunyikan pada `2026-12-05 14:05` → `Hari ini` dan **tidak** `14:05`; `2026-12-04 09:12` → `Kemarin`;
       `2026-12-03 09:12` → `3 Des`; `setTestNow('2026-01-02 10:00')` dengan `?bulan=2025-12` `2025-12-28 20:30` → `28 Des 2025`; baris bernama pada waktu yang sama tetap `Hari ini, 14:05`, `Kemarin, 09:12`, `3 Des, 09:12`,
       `28 Des 2025, 20:30`. Nama asli pemilik sedekah Hamba Allah tidak ada di HTML. Tidak ada `user_id`, email, atau id transaksi di HTML baris.
     - `BerandaTest` (`test_beranda_menampilkan_tiga_donatur_terbaru`, tambah asersi): bagian `Donatur terbaru` tidak memuat pola `/\d{1,2}:\d{2}/` untuk baris mana pun, termasuk baris bernama dan Hamba Allah (perilaku sekarang dijaga).
  2. `DaftarDonatur::terbaru`: tambah `'hamba_allah' => (bool) $item->sembunyikan_nama` pada tiap baris keluaran (kunci `nama` tetap "Hamba Allah" untuk baris tersembunyi); pemanggil lain (Beranda) mengabaikan kunci baru.
  3. `donatur.blade.php`: `formatWaktu(CarbonImmutable $waktu, bool $denganJam = true)`; tanpa jam → hanya `Hari ini` / `Kemarin` / `j M` / `j M Y`; baris Terbaru memanggil `formatWaktu($baris['waktu'], ! $baris['hamba_allah'])`.
     Tidak mengubah panel Terbesar/Paling rutin (tidak punya jam).
  4. Tes LULUS.
- **Kriteria selesai:** tes di atas lulus; `git grep -n "hamba_allah" app/Support/Qris/DaftarDonatur.php` menemukan kunci baru; Beranda tidak berubah (tidak ada `\d{2}:\d{2}` di "Donatur terbaru").
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DonaturTest|BerandaTest|DasborRingkasanTest|SedekahQrisContohSeederTest"`
- **Di luar cakupan:** Ringkasan Dasbor, CSS, perubahan data pada Terbesar/Paling rutin.

### Task 11: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh), tes JS (`--js`), dan lint Pint lewat skrip yang sama (skill vm-test).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed/skipped dicatat di log. Tes yang gagal di luar rencana dicatat di "Di luar cakupan terlihat", tidak diperbaiki.

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->

- Task 1: SELESAI | commit d2cad61 | `sh scripts/vm-test.sh --filter "KabarHalamanTest|BerandaTest|KontenPublikTest"` → Tests: 43 passed (668 assertions) | merah dulu (f5a4779): urutan belum sematan & Property [$susunan] not found on component: [pages::kabar]; KontenPublikTest tidak terdampak
- Task 2: SELESAI | commit 314648a | `sh scripts/vm-test.sh --filter "KabarHalamanTest|KontenPublikTest|PublicPagesTest|KontenContohSeederTest"` → Tests: 41 passed (876 assertions) | merah dulu (9a74893): cuplikan tampil, belum ada kabar-tahun, teks kosong lama, Unable to locate a class or view for component [kabar-baris]; implementasi 4219c6e; sesuaikan tests/Feature/KontenPublikTest.php:745-784; grep neutral-/max-w-3xl/cuplikan nihil & class="kabar" hanya beranda.blade.php
- Task 3: SELESAI | commit fb80751 | `sh scripts/vm-test.sh --filter "KabarHalamanTest|BerandaTest|Kegiatan"` → Tests: 93 passed (1381 assertions) | merah dulu (63db755): Failed asserting that false is not false (bagian `/* Kabar */` belum ada di app.css); `/* Kabar */` di app.css:3740, `color-aktif` tetap 2, `.kabar {` tetap 1
- Di luar cakupan terlihat: resources/css/app.css:949,1060 aturan hover .baris dan .sorotan Beranda tidak dibungkus @media (hover: hover) (tidak disentuh)
- Task 4: SELESAI | commit c15ebde | `sh scripts/vm-test.sh --filter "KabarHalamanTest|KontenPublikTest|RelawanPublikTest"` → Tests: 29 passed (757 assertions) | merah dulu (d8bda12): 3 failed karena tombol Sebelumnya lama masih tampil di halaman 1 (`Not to contain: Sebelumnya`); sesuaikan tests/Feature/KontenPublikTest.php:323-358,797-832; RelawanPublikTest tidak perlu diubah; grep neutral-/aria-disabled/rounded-lg pada resources/views/components/paginasi.blade.php nihil
- Task 5: SELESAI | commit 237f524 | `sh scripts/vm-test.sh --filter "KabarHalamanTest|KontenPublikTest|PublicPagesTest|RuteInggrisTest"` → Tests: 60 passed (962 assertions) | merah dulu (c6a894e): 5 failed (`Not to contain: neutral-`, `kabar-foto`/`kabar-detail`/`kabar-bagikan` belum ada, tanggal belum `Selasa, 24 November 2026`); sesuaikan tests/Feature/KontenPublikTest.php:873-895; grep neutral-/max-w-3xl/_blank pada resources/views/pages/kabar-detail.blade.php hanya menemukan `target="_blank"` di baris 157 (tautan album)
- Task 6: SELESAI | commit f6c610c | `sh scripts/vm-test.sh --js` → tests 83, pass 83, fail 0; `sh scripts/vm-test.sh --filter "KabarHalamanTest|Kegiatan"` → Tests: 75 passed (1324 assertions) | merah dulu (80d8b3e): 6 failed (`cadangan: 'salin'` masih kembali `'whatsapp'`, pendengar belum di `[data-bagikan]`, `status` masih `undefined`); bagikan.test.js bertambah 8 tes (7→15), tes lama utuh
- Task 7: SELESAI | commit 90b1c0d | `sh scripts/vm-test.sh --filter "KabarHalamanTest|KontenPublikTest|Kegiatan"` → Tests: 79 passed (1477 assertions) | merah dulu (bf78c06): 1 failed (aturan `.kabar-kembali` dan CSS detail/dialog belum ada di app.css); `kabar-dialog[open]` di app.css:4020, `color-aktif` tetap 2, `.isi-tulisan` global tidak diubah
- Task 8: SELESAI | commit e72620d | `sh scripts/vm-test.sh --filter "KabarHalamanTest|PublicPagesTest|RuteInggrisTest"` → Tests: 56 passed (680 assertions) | merah dulu (0c12d25): 4 failed (meta `og:title`/`og:image` belum ada, `Call to undefined method App\Models\Kabar::kalimatPertama()`); memakai `layoutData` (tersedia sebagai `View::macro('layoutData')` di Livewire 4); `git grep -n "{!!" resources/views/layouts/app.blade.php` nihil; tes halaman lain memakai `route('kegiatan')` (`/events`, rute aktual untuk Kegiatan)
- Task 9: SELESAI | commit 92bafa0 | `sh scripts/vm-test.sh --filter "BerandaTest|KabarHalamanTest"` → Tests: 49 passed (632 assertions) | merah dulu (d6d5f1a): 3 failed (`<time class="angka"` belum ada di baris Beranda, jumlah `<img>` 1 bukan 2 dan 0 bukan 1 karena baris berfoto belum menampilkan foto); sesuaikan 3 tes Kabar di tests/Feature/BerandaTest.php:911,1144-1237; `git grep -n "beranda-kabar-" resources/views/pages/beranda.blade.php` menemukan 2 pemakaian komponen (`x-kabar-sorotan` & `x-kabar-baris`) di baris 338 & 340, blok manual hilang
- Task 10: SELESAI | commit 1921997 | `sh scripts/vm-test.sh --filter "DonaturTest|BerandaTest|DasborRingkasanTest|SedekahQrisContohSeederTest"` → Tests: 67 passed (2388 assertions) | merah dulu (9a14cc2): 3 failed (`Undefined array key "hamba_allah"`, baris Hamba Allah masih memuat `Hari ini, 14:05`/`Kemarin, 09:12`/`3 Des, 09:12`, `Not to contain: 08:00`); `git grep -n "hamba_allah" app/Support/Qris/DaftarDonatur.php` menemukan baris 21 & 47; Beranda tidak diubah dan dijaga tanpa `/\d{1,2}:\d{2}/` di `Donatur terbaru`; nama asli, email, no_wa, `user_id`, dan referensi transaksi tidak tampil di HTML
- Di luar cakupan terlihat: resources/views/pages/beranda.blade.php:185 PHPDoc `@return` `donaturTerbaru()` belum mencantumkan kunci `hamba_allah: bool` dari `DaftarDonatur::terbaru()` (tidak disentuh)
- Task 11: SELESAI | commit 1069e08 | `sh scripts/vm-test.sh` → JS: tests 83, pass 83, fail 0, skipped 0; PHP: Tests: 1049 passed (14798 assertions), 0 failed, 0 skipped (Duration: 83.89s); Pint: PASS 341 files; `sh scripts/vm-test.sh --js` → tests 83, pass 83, fail 0, skipped 0 | verifikasi suite penuh pada HEAD `1069e08` (cocok dengan SHA VM); tidak ada perubahan kode

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->

## Hasil

- AG Task 1–11 tanpa butir R (run pertama berhenti di Task 10 karena kuota AG habis; dilanjutkan sesudah pemilik mengisi kuota). Claude:
  latar dialog foto `#0d0e12` → `var(--color-grafit)` (`9846e2a`, temuan review standar).
- Suite VM `9846e2a` (SHA cocok): PHP 1049 passed (14798 assertions), JS 83/83, Pint 341 berkas.
- `mattpocock-skills:code-review`: Spek, ke-14 keputusan E21 ada; Standar tanpa bug, sisa temuan kecil dibiarkan (lihat di bawah).
  Review keamanan (agen, tanpa `origin/HEAD`): tanpa temuan; Hamba Allah tanpa jam di `/donors`, nama disamarkan di server, data baris
  tidak masuk snapshot Livewire; Kabar `tampil=false` tidak bocor lewat "Kabar lainnya" atau Open Graph.
- Merge ff ke `main` `9846e2a`; deploy uji `9846e2a`, image `mbp-website:pre-kabar` (= `e7088ae`), tanpa migrasi. `/news`, `/news?page=2`,
  `/news/<slug>`, `/donors`, `/events?bagian=lewat` → 200; meta `og:*` + `description` ada di detail.
- Dibiarkan (perapian kecil): CSS hover `.kabar-halaman .baris` / `.kabar-daftar .baris` berulang; pembuka `x-kabar-baris` dan
  `x-kabar-sorotan` berulang (guard `filled()` berlebih); `scrollIntoView` reduced-motion kini 3 salinan (Kegiatan, Kabar, Dasbor Relawan);
  `kabarLainnya` mengetik ulang urutan; `HtmlBersih::dari` dua kali per detail; PHPDoc `donaturTerbaru()` Beranda tanpa `hamba_allah`;
  sorotan `/news` `loading="lazy"` padahal di atas lipatan (komponen dipakai bersama Beranda); tes `.donatur-ha` di `DonaturTest` tanpa
  asersi jumlah simpul > 0. Sorotan = kabar pertama bila berfoto (sama dengan Beranda dan prototipe v7), bukan kabar berfoto pertama.
- Belum teruji: pratinjau WhatsApp asli (`og:image` berupa WebP dari rute gambar), foto potret asli, pagination Dasbor Relawan (perlu login),
  label tahun dan pagination di deploy uji (data contoh hanya 2 kabar; diuji di tes), mode terang di screenshot deploy.

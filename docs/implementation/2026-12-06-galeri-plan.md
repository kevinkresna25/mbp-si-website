# Halaman Galeri (Atap Sujud): kisi sampul 4:5, bulan + tahun, 24 per halaman — rencana

- **Branch:** `galeri` (dibuat Claude dari `main` `c8c5000`)
- **Status:** selesai 2026-12-06 (lihat Hasil)
- **Keputusan sumber:** spek `docs/superpowers/specs/2026-11-30-publik-dasbor-redesain-design.md` baris **E23** (no. 1–9; sumber kebenaran); riwayat grilling
  `docs/superpowers/specs/2026-12-06-galeri-grilling.md`. Prototipe yang disetujui pemilik: `.impeccable/mocks/decision/galeri-v1.html` (berkas lokal, gitignored,
  ada di working tree; baca dengan `Get-Content`: CSS bagian `/* ===== GALERI ===== */` + blok `@media`, fungsi JS `galeri()`; data, foto, dan poster di dalamnya
  hanya contoh). Nama kelas prototipe (`.album`, `.sampul`, `.tanpa`, `.ket`, `.waktu`, `.kepala`, `.tautan-kecil`, `.halaman`) hanya nama sementara.

## Konteks untuk AG

Halaman `/gallery` (`resources/views/pages/galeri.blade.php`, komponen Livewire satu berkas `pages::galeri`) masih gaya lama (`max-w-3xl`, `neutral-*`, kisi 1/2
kolom, dipotong 60 album tanpa halaman). Isinya tetap sama: **Kegiatan tampil dan Kabar tampil yang punya `tautan_album` https** (Google Photos/Drive), digabung,
terbaru dulu menurut `created_at` lalu `id`; tiap album = satu tautan keluar ke tab baru, sampulnya gambar Kegiatan/Kabar (`urlGambar()`) bila ada. Ringkasan E23:

- **Kisi sampul**: HP 2 kolom, ≥720px 3 kolom, ≥1080px 4 kolom selebar `--maks` (1200px) sejajar logo.
- **Sampul** 4:5 tegak, sudut 16px, `object-fit: cover`, `loading="lazy"`, `alt=""`. **Tanpa gambar**: kotak seukuran sampul, garis tipis `--color-garis` tanpa
  latar, ikon foto di tengah.
- **Di bawah sampul**: judul (HP maks 3 baris, ≥720px maks 2 baris, tanpa pemenggalan di tengah kata), lalu bulan dan tahun ("November 2026", dari `created_at`
  zona `Asia/Jakarta`) + ikon panah keluar kecil. Tanpa label jenis/sumber, tanpa jumlah foto.
- **24 per halaman** (batas 60 dihapus), pagination `x-paginasi` pola Kabar; pindah halaman menggulir ke judul.
- **Kepala** pola Kabar: "Galeri" + tautan "Kegiatan ›". **Kosong**: "Belum ada album foto. Foto kegiatan masjid akan tampil di sini." + tautan "Lihat kegiatan".
- Tanpa saringan, pencarian, sorotan.

**Keputusan teknis (dibuat Claude, bukan keputusan produk, jangan diubah tanpa BLOCKED):**

- **Pagination manual atas koleksi gabungan**: ambil semua Kegiatan dan Kabar yang memenuhi syarat (kolom `id`, `judul`, `gambar`, `tautan_album`, `created_at`,
  dan kolom lain yang dibutuhkan `urlGambar()`), gabung, urutkan seperti sekarang, lalu `new Illuminate\Pagination\LengthAwarePaginator($items->forPage($hal, 24)->values(),
  $total, 24, $hal)` dengan `$hal = $this->getPage()`. Halaman di luar batas → `baseSetPage(lastPage)` seperti `kabar.blade.php` (`daftarKabar`). Komentar
  `// shortcut: semua album dimuat lalu dipotong di PHP, ganti ke query UNION bila album ribuan.`
- **`WithPagination` + `setPage` override** persis pola `resources/views/pages/kabar.blade.php` baris 12–24, dengan id judul `galeri-heading`.
- **Bulan**: `$item->created_at->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('F Y')` (pola `LaporanKeuangan`), dicetak dalam `<time datetime="Y-m">`.
- **Kepala memakai aturan bersama**: tambahkan `main:has(> .galeri)` ke daftar selektor `main:has(> .kegiatan), …` (`resources/css/app.css` ~1983), dan
  `.galeri-judul` / `.galeri-tautan` ke daftar `.kegiatan-judul, .kabar-judul, …` (~1992, ~2001), `.kegiatan-tautan, .kabar-tautan, …` (~2007, ~2019) dan blok ≥1080px
  (~2623). Jangan menulis ulang nilainya. Kosong memakai pola `.kabar-kosong` (tambahkan `.galeri-kosong` ke selektor `.kabar-kosong` dan `.kabar-kosong a`).
- **Semua kelas baru berawalan `galeri-`** (pembungkus `.galeri`), CSS di bagian baru `/* Galeri */` di akhir `resources/css/app.css`.
- `DESIGN.md` tidak disentuh AG.

**Berkas wajib dibaca dulu:** `DESIGN.md` (Colors, Typography, Layout, Shapes, Components, Do's and Don'ts), prototipe di atas, `resources/views/pages/galeri.blade.php`,
`resources/views/pages/kabar.blade.php` (kepala, `WithPagination`, `x-paginasi`, kosong), `resources/views/components/paginasi.blade.php`, `app/Models/Kegiatan.php` dan
`app/Models/Kabar.php` (`scopeTampil`, `urlGambar`), `resources/css/app.css` (kepala bersama ~1983–2025, ~2615–2635; `/* Kabar */` ~3740 `.kabar-kosong`), tes
`tests/Feature/KontenPublikTest.php::test_halaman_galeri_gabungan_sampul_tanpa_gambar_batas_60_dan_keadaan_kosong`, `tests/Feature/KontenContohSeederTest.php` (~173).

**Aturan desain yang mengikat (DESIGN.md):** tanpa kartu atau wadah berlatar (foto bukan wadah; kotak tanpa gambar hanya garis); emas sebagai teks di atas batu hanya
`--color-emas-teks` (tautan kepala, "Lihat kegiatan"); **jangan pakai `--color-aktif`, `grafit-garis`, `neutral-*`**; warna hanya token (`--color-teks`, `--color-redup`,
`--color-garis`, `--color-batu-2` untuk latar sampul selama gambar dimuat); `:hover` dibungkus `@media (hover: hover)`; gerak (perbesar gambar 1.03 saat hover) hanya di
dalam `@media (prefers-reduced-motion: no-preference)`; seluruh album (sampul + teks) satu tautan dengan target sentuh besar; fokus `outline: 3px solid
var(--color-emas-teks); outline-offset: 4px`; judul huruf `var(--font-judul)`.

**Aturan repo:**

- Git: hanya `git add` + `git commit` di branch `galeri`; conventional commits; tanpa `Co-Authored-By`/`Generated with`/atribusi AI. Tanpa push, merge, rebase, reset, amend.
- Tes hanya di VM lewat `scripts/vm-test.sh` (skill `ag-execute`, "Tes di VM"): `--filter X` untuk PHP, tanpa argumen = suite penuh + Pint. Hasil Windows tidak dipakai.
- Tanpa dependensi baru. Teks bahasa Indonesia, salin persis dari rencana ini.
- `modern-web-guidance` dilewati (menggantung di sesi AG); review UI oleh Claude. Skill AG yang boleh: `tdd`. Folder `~/.gemini/skills/`, semua skill `antislop*`, dan
  perintah yang memuat `$` (mis. `$env:`) ditolak izin dan menghentikan run; untuk mencari teks pakai `git grep -n "pola"`.
- Tes lama yang memeriksa perilaku yang **sengaja diubah** rencana ini (teks kosong lama, batas 60, kelas `aspect-` Tailwind) boleh disesuaikan dengan maksud yang sama
  (sebut berkas:baris di log); tes perilaku lain tidak dilemahkan (album tersembunyi, tanpa album, `tautan_album` non-https tetap tidak tampil; `rel`/`target`/`alt=""`
  tetap). Cari dulu: `git grep -n "galeri\|Belum ada foto" tests`.
- Berkas di luar daftar "Berkas" tiap task tidak disentuh (kecuali tes lama di atas); temuan lain dicatat di Log sebagai "Di luar cakupan terlihat".
- **Area review keamanan:** `tautan_album` buatan pengurus dicetak di `href` lewat `{{ }}` dan hanya bila diawali `https://` (filter yang ada dipertahankan); judul lewat
  `{{ }}`; tidak ada `{!! !!}` baru.
- Langkah Hostinger tidak ada di rencana ini.

## Review Focus

- Halaman 2 berisi album ke-25 dst. dengan urutan gabungan yang sama; halaman di luar batas jatuh ke halaman terakhir; >60 album semuanya terjangkau (Task 1).
- Album tanpa gambar = kotak bergaris dengan ikon, bukan latar berwarna (Task 2).
- Judul tidak terpotong di tengah kata di 360px; bulan berbahasa Indonesia (Task 2).
- Kelas baru tidak mengenai halaman lain; kepala dan kosong memakai aturan bersama (Task 2).

## Task

### Task 1: Data album dan pagination 24

- **Tujuan:** komponen `pages::galeri` menyediakan paginator album gabungan 24 per halaman beserta bulan, tanpa batas 60 (markup lama boleh tetap sementara).
- **Berkas:** `resources/views/pages/galeri.blade.php` (bagian `new class` dan pemakaian di markup seperlunya), `tests/Feature/GaleriHalamanTest.php` (baru),
  `tests/Feature/KontenPublikTest.php` (hanya tes galeri lama, bagian batas 60).
- **Bentuk data:** computed `daftarAlbum(): LengthAwarePaginator` berisi array `{kunci: string, judul: string, url_gambar: ?string, tautan_album: string,
  bulan: string, bulan_iso: string}` (`kunci` tetap `kegiatan-<id>` / `kabar-<id>`; `bulan` "November 2026"; `bulan_iso` "2026-11").
- **Langkah:**
  1. Tes dulu di `GaleriHalamanTest` (pola data `KontenPublikTest`: factory, `Storage::fake('local')`, `Carbon::setTestNow`). Harus GAGAL karena paginator belum ada:
     - `test_24_per_halaman_dan_urutan_gabungan`: 30 Kegiatan + 30 Kabar ber-album dengan `created_at` berselang → `Livewire::test('pages::galeri')->instance()->daftarAlbum`
       berisi 24, `total()` 60, `lastPage()` 3; urutan sama dengan gabungan terbaru dulu (`created_at`, lalu `id`); `->call('nextPage')` → halaman 2 berisi album ke-25–48;
       halaman 3 berisi 12 terakhir (album tertua tetap terjangkau, tidak ada batas 60).
     - `test_halaman_di_luar_batas_jatuh_ke_halaman_terakhir`: 5 album, `Livewire::withQueryParams(['page' => 9])` → `currentPage()` 1, berisi 5.
     - `test_bulan_indonesia`: Kabar dibuat `2026-11-03 23:30` Asia/Jakarta → `bulan` "November 2026", `bulan_iso` "2026-11"; dibuat `2026-10-31 17:30` UTC (= 1 Nov WIB) → "November 2026".
     - `test_syarat_album_tetap`: tersembunyi (`tampil` false), tanpa album, `tautan_album` `http://…` → tidak ada di paginator.
  2. Implementasi sesuai Keputusan teknis.
  3. Sesuaikan bagian "Batas maksimal 60" di tes lama: ganti dengan pemeriksaan bahwa album ke-61 ada di halaman 3 (sebut di log).
  4. Jalankan di VM; harus LULUS.
- **Kriteria selesai:** `GaleriHalamanTest`, `KontenPublikTest` lulus; `git grep -n "MAKS_ITEM" resources/views/pages/galeri.blade.php` kosong.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "GaleriHalamanTest|KontenPublikTest"`
- **Di luar cakupan:** markup/CSS Atap Sujud (Task 2).

### Task 2: Tampilan Galeri Atap Sujud

- **Tujuan:** `/gallery` tampil sesuai E23 dan prototipe v1.
- **Berkas:** `resources/views/pages/galeri.blade.php` (markup), `resources/css/app.css` (selektor bersama + bagian baru `/* Galeri */`), `tests/Feature/GaleriHalamanTest.php`,
  `tests/Feature/KontenPublikTest.php` (tes galeri lama: teks kosong, `aspect-`), `tests/Feature/KontenContohSeederTest.php` (~173, teks kosong).
- **Markup:**

  ```blade
  <div class="galeri">
      <header class="galeri-judul">
          <h1 id="galeri-heading" tabindex="-1">Galeri</h1>
          <a href="{{ route('kegiatan') }}" wire:navigate class="galeri-tautan">Kegiatan <svg …chevron sama dengan kabar-tautan… /></a>
      </header>

      @if ($this->daftarAlbum->isEmpty())
          <p class="galeri-kosong">Belum ada album foto. Foto kegiatan masjid akan tampil di sini.<br><a href="{{ route('kegiatan') }}" wire:navigate>Lihat kegiatan</a></p>
      @else
          <ul class="galeri-kisi">
              @foreach ($this->daftarAlbum as $album)
                  <li wire:key="{{ $album['kunci'] }}" class="galeri-album">
                      <a href="{{ $album['tautan_album'] }}" target="_blank" rel="noopener noreferrer">
                          {{-- ada gambar: --}}<span class="galeri-sampul"><img src="{{ $album['url_gambar'] }}" alt="" loading="lazy"></span>
                          {{-- tanpa gambar: --}}<span class="galeri-tanpa"><svg …ikon foto… /></span>
                          <span class="galeri-judul-album">{{ $album['judul'] }}</span>
                          <span class="galeri-waktu"><time datetime="{{ $album['bulan_iso'] }}">{{ $album['bulan'] }}</time><svg class="galeri-keluar" …panah keluar… /></span>
                          <span class="sr-only"> (buka album di tab baru)</span>
                      </a>
                  </li>
              @endforeach
          </ul>
          <x-paginasi :paginator="$this->daftarAlbum" label="Navigasi halaman galeri" />
      @endif
  </div>
  ```

  Ikon foto = SVG pintasan Galeri di `resources/views/pages/beranda.blade.php` (~255, `rect x=3 y=5 …` + `circle` + `path M21 16l-5-5-9 8`), `stroke-width` 1.6.
  Panah keluar = SVG di Profil (`M11 3h6v6M10 10 17 3M17 13v4…`, viewBox 20). Jangan menaruh `@if` di dalam elemen sebaris yang dimorph Livewire bila memicu komentar
  morph di tengah teks (pelajaran rencana Profil: `@if` di luar `<span>`).
- **CSS (`/* Galeri */`, nilai dari prototipe):** `.galeri-kisi` grid `repeat(2, minmax(0,1fr))`, jarak `24px 14px`, `margin-top: 10px`, tanpa gaya daftar;
  `.galeri-album a` blok, tanpa garis bawah, `color: inherit`, `border-radius: 16px`; `.galeri-sampul` blok `aspect-ratio: 4 / 5`, radius 16px, `overflow: hidden`,
  latar `--color-batu-2`; `img` 100%×100% `object-fit: cover`; `.galeri-tanpa` grid tengah, `aspect-ratio: 4 / 5`, radius 16px, `border: 1.5px solid var(--color-garis)`,
  warna redup, svg 40px; `.galeri-judul-album` blok `margin-top: 10px`, `700 1rem/1.3 var(--font-judul)`, `display: -webkit-box; -webkit-line-clamp: 3;
  -webkit-box-orient: vertical; overflow: hidden; overflow-wrap: break-word`; `.galeri-waktu` flex `align-items: center` jarak 6px, `margin-top: 4px`, `0.9rem`, redup;
  `.galeri-keluar` 14px; fokus seperti Aturan desain; hover: judul bergaris bawah (`text-underline-offset: 0.15em`), gambar `scale(1.03)` transisi
  `transform 0.5s cubic-bezier(0.2, 0.7, 0.2, 1)` (dalam `prefers-reduced-motion: no-preference`). `@media (min-width: 720px)`: 3 kolom jarak `32px 20px`, judul
  `1.02rem` clamp 2. `@media (min-width: 1080px)`: 4 kolom jarak `36px 24px`. `.galeri .paginasi`/`x-paginasi` cukup diberi jarak atas 28px lewat pembungkus bila perlu
  (jangan mengubah komponen).
- **Langkah:**
  1. Tambah tes di `GaleriHalamanTest`, harus GAGAL karena markup lama:
     - `test_markup_kisi_sampul`: h1 `id="galeri-heading"` berteks "Galeri"; tautan "Kegiatan" ke `route('kegiatan')` + `wire:navigate`; album bergambar → `<span class="galeri-sampul"><img`
       dengan `src` = `urlGambar()`, `alt=""`, `loading="lazy"` di dalam `<a href="<tautan>" target="_blank" rel="noopener noreferrer">`; album tanpa gambar → `galeri-tanpa`
       tanpa `<img`; `<time datetime="2026-11">November 2026</time>`; "(buka album di tab baru)"; tidak ada `neutral-`.
     - `test_kosong`: tanpa album → "Belum ada album foto. Foto kegiatan masjid akan tampil di sini." + tautan "Lihat kegiatan" ke `route('kegiatan')`; tidak ada `galeri-kisi`.
     - `test_paginasi_tampil_bila_lebih_dari_24`: 25 album → "Halaman 1 dari 2"; 24 album → tanpa "Halaman 1 dari".
  2. Implementasi markup dan CSS.
  3. Sesuaikan tes lama: `KontenPublikTest` ("Belum ada foto." → teks kosong baru, `aspect-` → `galeri-sampul`), `KontenContohSeederTest` (~173) teks kosong baru.
  4. Jalankan di VM; harus LULUS.
- **Kriteria selesai:** `GaleriHalamanTest`, `KontenPublikTest`, `KontenContohSeederTest`, `PublicPagesTest` lulus; `git grep -n "neutral-" resources/views/pages/galeri.blade.php` kosong.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "GaleriHalamanTest|KontenPublikTest|KontenContohSeederTest|PublicPagesTest"`
- **Di luar cakupan:** halaman Kegiatan/Kabar, panel Filament, seeder, `DESIGN.md`.

### Task 3: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh + Pint).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed/skipped dicatat di log.

## Log eksekusi

- Task 1: SELESAI | commit 1047873 | `sh scripts/vm-test.sh --filter "GaleriHalamanTest|KontenPublikTest"` → Tests: 13 passed (441 assertions); `git grep -n "MAKS_ITEM" resources/views/pages/galeri.blade.php` kosong | merah dulu (commit 5fcc363): Failed asserting that an instance of class Illuminate\Support\Collection is an instance of class Illuminate\Pagination\LengthAwarePaginator (Tests: 4 failed) | tes lama disesuaikan: `tests/Feature/KontenPublikTest.php:977-1015` (batas 60 → pemeriksaan album ke-61..70 di halaman 3)
- Task 2: SELESAI | commit 7ff8487 | `sh scripts/vm-test.sh --filter "GaleriHalamanTest|KontenPublikTest|KontenContohSeederTest|PublicPagesTest"` → Tests: 40 passed (899 assertions); `git grep -n "neutral-" resources/views/pages/galeri.blade.php` kosong | merah dulu (commit 94ea034): Not to contain: neutral- / To contain: Belum ada album foto. Foto kegiatan masjid akan tampil di sini. / To contain: Halaman 1 dari 2 (Tests: 3 failed, 4 passed) | tes lama disesuaikan: `tests/Feature/KontenPublikTest.php:933,965,970,973` (teks kosong baru, `aspect-` → `galeri-sampul`, `<span class="galeri-sampul">` dalam `<a>`), `tests/Feature/KontenContohSeederTest.php:173` (teks kosong baru)
- Task 3: SELESAI | commit 7d1f80e | `sh scripts/vm-test.sh` → JS: tests 83, pass 83, fail 0, skipped 0; PHP: Tests: 1064 passed (14976 assertions), 0 failed, 0 skipped (Duration: 84.33s); Pint: PASS 344 files | verifikasi suite penuh pada HEAD `7d1f80e` (cocok dengan SHA VM); tidak ada perubahan kode

## Review
- Dibiarkan (Kecil, review standar): `setPage` + `scrollIntoView` kini 4 salinan (Kabar, Kegiatan, Galeri, Dasbor); dua blok query Kegiatan/Kabar mirip; `baseSetPage` di dalam `#[Computed]` (pola sama dengan `daftarKabar`); `?page=abc`/`?page[]=` belum dites (dicek di deploy uji).

## Hasil

- Review spec E23 tanpa temuan; review standar + keamanan tanpa temuan berat (`tautan_album` hanya https dan ter-escape).
- Suite penuh VM pada `765a27c`: PHP 1064 passed (14976 assertions), Pint PASS 344 berkas; JS 83/83 (run AG).

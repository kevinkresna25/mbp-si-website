# Halaman Profil dan Struktur (Atap Sujud): Visi pembuka, angka fakta, Misi bernomor, Unit bernomor dua kolom — rencana

- **Branch:** `profil-struktur` (dibuat Claude dari `main` `d595f16`)
- **Status:** selesai 2026-12-06 (lihat Hasil)
- **Keputusan sumber:** spek `docs/superpowers/specs/2026-11-30-publik-dasbor-redesain-design.md` baris **E22** (no. 1–9; sumber kebenaran);
  riwayat grilling `docs/superpowers/specs/2026-12-06-profil-struktur-grilling.md`. Prototipe yang disetujui pemilik:
  `.impeccable/mocks/decision/profil-struktur-v2.html` (berkas lokal, gitignored, ada di working tree; baca dengan `Get-Content`: CSS bagian
  `/* ===== PROFIL ===== */` dan `/* ===== STRUKTUR ===== */` serta blok `@media`, fungsi JS `profil()`, `sub()`, `struktur()`; data di dalamnya
  hanya contoh). Nama kelas di prototipe (`.profil`, `.samping`, `.visi`, `.unit`, `.anggota`, `.kepala`, `.tautan-kecil`) hanya nama sementara;
  di aplikasi pakai nama di rencana ini.

## Konteks untuk AG

Halaman `/about` (`resources/views/pages/profil.blade.php`, komponen Livewire satu berkas `pages::profil`) dan `/organization`
(`resources/views/pages/struktur.blade.php`, `pages::struktur`) masih gaya lama (kolom `max-w-3xl`, utilitas `neutral-*`, ikon lengkung di judul
bagian). Keduanya ditulis ulang ke Atap Sujud untuk jamaah (banyak yang sepuh). Data tidak berubah: `ProfilMasjid::ambil()` dan `Struktur::pohon()` /
`Struktur::periode()` dipakai apa adanya, tanpa migrasi. Ringkasan E22:

- **Kepala** pola Kegiatan/Kabar: "Profil" + tautan "Struktur ›" di kanan; "Struktur Organisasi" + "Periode …" di bawah judul + tautan "Profil ›". Tautan
  bawah lama di Profil ("Struktur Organisasi ›", "Kontak ›") dihapus.
- **Profil, urutan HP:** judul → **Visi** (kalimat besar huruf judul, keterangan kecil "Visi Masjid Bukit Palma" di **bawah**) → **angka** (Berdiri, Luas
  tanah, Luas bangunan besar; lalu baris kecil Status tanah) → **Misi** (daftar → baris bernomor 01, 02… nomor `emas-teks`; paragraf → tulisan biasa) →
  **Sejarah** (tulisan, lebar baca nyaman) → **Lokasi dan kontak** (alamat bertaut Google Maps + satu baris "Hubungi pengurus ›" ke `/contact`).
  **WA dan email tidak lagi tampil di Profil** (hanya di halaman Kontak).
- **Profil PC ≥1080px:** selebar `--maks` (1200px) sejajar logo, dua kolom `minmax(0,1.6fr) minmax(320px,1fr)` jarak 64px: kiri Visi, Misi, Sejarah; kanan
  angka + Lokasi dan kontak, menempel saat gulir (`position: sticky; top: 20px`).
- **Struktur:** tiap Unit tingkat 1 = kepala "01 · Nama · N orang" (nomor `emas-teks`; N = jumlah anggota bernama di Unit itu **dan semua turunannya**);
  baris anggota = jabatan kecil kiri, nama tebal kanan, bergaris tipis; sub-Unit (tingkat 2 dst.) = subjudul **tanpa indentasi**, tingkat ≥3 diawali jalur
  induknya mulai tingkat 2 ("Biro Kajian › Kajian Muslimah"); antar-Unit tanpa garis. Kosong: "Susunan pengurus belum diisi."
- **Struktur PC ≥1080px:** Unit tingkat 1 dua kolom urut ke bawah (`column-count: 2`, jarak 64px), satu Unit tidak terbelah (`break-inside: avoid`). Tanpa tab.

**Keputusan teknis (dibuat Claude, bukan keputusan produk, jangan diubah tanpa BLOCKED):**

- **Misi bernomor cukup CSS**: HTML Misi dari RichEditor tetap dicetak utuh di `<div class="isi-tulisan">` (lewat `HtmlBersih`, seperti sekarang). Aturan
  `.profil-misi .isi-tulisan > :is(ol, ul)` mengubah daftar (berbutir maupun bernomor) menjadi baris bernomor dengan `counter(…, decimal-leading-zero)`;
  paragraf tetap paragraf. Tanpa mengurai HTML di PHP.
- **Urutan HP tanpa menggandakan markup:** `.profil` = flex kolom; pembungkus kolom kanan `.profil-samping` = `display: contents` di HP dengan
  `.profil-lokasi { order: 1 }` (pindah ke paling bawah); di ≥1080px `.profil` jadi grid dan `.profil-samping` jadi blok di kolom 2
  (`grid-row: 2 / span 4`, menempel). Persis seperti prototipe.
- **Struktur dari pohon ke kelompok per Unit tingkat 1**: computed `daftarUnit()` lama (pre-order rata) diganti `unitUtama()` (bentuk di Task 2), supaya satu
  Unit tingkat 1 beserta turunannya ada di satu `<section>` (syarat `break-inside: avoid`). Heading: h2 untuk tingkat 1, **h3 untuk semua sub-Unit** (tanpa
  h4/h5).
- **Kepala memakai aturan bersama:** tambahkan `main:has(> .profil)`, `main:has(> .struktur-halaman)` ke daftar selektor `main:has(> .kegiatan), …`
  (`resources/css/app.css` ~1983), dan `.profil-judul` / `.struktur-judul` serta `.profil-tautan` / `.struktur-tautan` ke daftar selektor `.kegiatan-judul,
  .kabar-judul` (~1992, ~2001), `.kegiatan-tautan, .kabar-tautan` (~2007, ~2019) dan blok ≥1080px (~2623–2630). Jangan menulis ulang nilainya.
- **Tulisan Sejarah memakai aturan Kabar:** tambahkan `.profil .isi-tulisan` ke daftar selektor tiap aturan `.kabar-artikel .isi-tulisan …` (~3936–3986)
  dengan pola yang sama (mis. `.kabar-artikel .isi-tulisan h2, .profil .isi-tulisan h2`). Visi tidak memakai `.isi-tulisan`.
- **Ikon** disalin dari berkas yang ada (satu gaya garis 2px): pesan = SVG pintasan Kontak di `resources/views/pages/beranda.blade.php` (~268, path
  `M4 5h16v11H9l-5 4z` + `M8 9.5h8M8 12.5h5`); tanda lokasi = `IKON.peta` di prototipe; panah keluar = SVG di Profil lama; chevron = SVG di `kabar-tautan`.
- **Semua kelas baru berawalan `profil-` atau `struktur-`** (pembungkus `.profil` dan `.struktur-halaman`). Jangan memakai `.unit`, `.anggota`, `.visi`,
  `.kontak`, `.fakta` tanpa awalan. CSS baru ditulis di `resources/css/app.css` sebagai bagian baru `/* Profil */` dan `/* Struktur */` di akhir berkas.
- `nomorWaMe()` dan perhitungan `$adaWa` / `$adaEmail` di Profil dihapus (tidak dipakai lagi). `ProfilMasjid::nomorWaMe()` tetap (dipakai Kontak).
- `DESIGN.md` tidak disentuh AG; diperbarui Claude sesudah review.

**Berkas wajib dibaca dulu:** `DESIGN.md` (Colors, Typography, Layout, Components, Do's and Don'ts), prototipe di atas, `resources/views/pages/profil.blade.php`,
`struktur.blade.php`, `kabar.blade.php` (kepala `kabar-judul` + `kabar-tautan`), `app/Support/ProfilMasjid.php` (`ambil`, `tautanPetaSah`), `app/Support/Struktur.php`
(`pohon`, `periode`), `app/Support/HtmlBersih.php`, `resources/css/app.css` (token `@theme` ~50–90; `.angka` ~157; `.isi-tulisan` ~1288; kepala bersama ~1983–2025
dan ~2615–2635; `.kabar-artikel .isi-tulisan` ~3936–3986; `.kabar-lainnya` sticky ~4150), tes `tests/Feature/ProfilMasjidTest.php`, `tests/Feature/StrukturTest.php`
(`test_halaman_publik_struktur_kosong_bertingkat_heading_dan_periode`), `tests/Feature/PublicPagesTest.php` (`test_profil_shows_facts`,
`test_active_navigation_link_marks_current_page`), `tests/Feature/KontenContohSeederTest.php` (~163).

**Aturan desain yang mengikat (DESIGN.md):** tanpa kartu atau wadah berlatar; emas sebagai teks di atas batu hanya `--color-emas-teks` (nomor Misi, nomor Unit,
tautan kepala); **jangan pakai `--color-aktif`, `grafit-garis`, `neutral-*`** di markup/CSS baru; warna hanya token (`--color-teks`, `--color-redup`,
`--color-garis`, `--color-emas-teks`); `:hover` dibungkus `@media (hover: hover)`; target sentuh ≥44px (tautan kepala, baris lokasi/kontak min-height 56px);
huruf judul dan angka `var(--font-judul)`, isi Atkinson; tanpa label kecil di atas judul (keterangan Visi ada di **bawah** sebagai `<figcaption>`); keadaan
dibedakan dengan bobot/garis, bukan warna pudar; `overflow-wrap: anywhere` untuk nama dan alamat panjang (nama bergelar panjang harus turun baris, bukan meluber
di 320px).

**Aturan repo:**

- Git: hanya `git add` + `git commit` di branch `profil-struktur`; conventional commits; tanpa `Co-Authored-By`/`Generated with`/atribusi AI. Tanpa push, merge,
  rebase, reset, amend.
- Tes hanya di VM lewat `scripts/vm-test.sh` (skill `ag-execute`, "Tes di VM"): `--filter X` untuk PHP, tanpa argumen = suite penuh (termasuk build aset dan Pint).
  Hasil tes di Windows tidak dipakai.
- Tanpa dependensi baru (Composer/npm). Teks bahasa Indonesia, salin persis dari rencana ini.
- `modern-web-guidance` dilewati (menggantung di sesi AG); review UI oleh Claude. Skill AG yang boleh: `tdd`. Folder `~/.gemini/skills/`, semua skill `antislop*`,
  dan perintah yang memuat `$` (mis. `$env:`) ditolak izin dan menghentikan run; untuk mencari teks pakai `git grep -n "pola"`.
- Tes lama yang hanya memeriksa markup/teks lama yang **sengaja diubah** rencana ini boleh disesuaikan dengan maksud yang sama (sebut berkas:baris di log); tes
  perilaku lain tidak dilemahkan. Cari dulu: `git grep -n "about\|profil\|struktur\|organization" tests`.
- Berkas di luar daftar "Berkas" tiap task tidak disentuh (kecuali tes lama di atas); temuan lain dicatat di Log sebagai "Di luar cakupan terlihat".
- Jalan pintas diberi komentar satu baris `shortcut: <batas>, <kapan ditingkatkan>` di kode.
- **Area review keamanan (jangan dilewati):** Visi, Misi, Sejarah adalah HTML buatan pengurus: tetap lewat `HtmlBersih::dari` dan `{!! !!}` **hanya** untuk keluaran
  itu; alamat, status tanah, nama Unit, jabatan, nama anggota, periode selalu `{{ }}`; `tautan_peta` hanya dicetak bila `ProfilMasjid::tautanPetaSah()` benar.
- Langkah Hostinger tidak ada di rencana ini.

## Review Focus

- Urutan HP Profil Visi → angka → Misi → Sejarah → Lokasi; PC dua kolom dengan kolom kanan menempel; tidak ada markup ganda (Task 1).
- Misi berupa `<ul>`/`<ol>` tampil bernomor 01…; Misi paragraf tampil biasa; Visi kosong = tidak ada `<figure>` (Task 1).
- Satu angka tersisa → baris biasa, nol angka + tanpa status tanah → bagian fakta hilang (Task 1).
- Tidak ada `wa.me` dan `mailto:` di `/about`; "Hubungi pengurus" bertaut `route('kontak')` dengan `wire:navigate` (Task 1).
- Jumlah "N orang" menghitung turunan; jalur induk mulai tingkat 2; h3 untuk semua sub-Unit; tanpa indentasi bertingkat (Task 2).
- Kelas baru tidak mengenai halaman lain (awalan `profil-`/`struktur-`); kepala memakai aturan bersama, bukan salinan nilai (Task 1, 2).

## Task

### Task 1: Halaman Profil Atap Sujud

- **Tujuan:** `/about` tampil sesuai E22 no. 1–7 dan prototipe v2 (Profil).
- **Berkas:** `resources/views/pages/profil.blade.php` (ubah), `resources/css/app.css` (selektor kepala/`main`/`.kabar-artikel .isi-tulisan` bersama + bagian baru
  `/* Profil */`), `tests/Feature/ProfilHalamanTest.php` (baru), `tests/Feature/ProfilMasjidTest.php`, `tests/Feature/StrukturTest.php` (hanya baris
  `get(route('profil'))` di akhir `test_halaman_publik_struktur_…`), `tests/Feature/PublicPagesTest.php` (hanya bila terdampak).
- **Markup (struktur, nama kelas wajib):**

  ```blade
  <div class="profil">
      <header class="profil-judul">
          <h1>Profil</h1>
          @if (Route::has('struktur'))
              <a href="{{ route('struktur') }}" wire:navigate class="profil-tautan">Struktur <svg …chevron… /></a>
          @endif
      </header>

      @if ($adaVisi)
          <figure class="profil-visi">
              <blockquote>{!! $this->visiBersih !!}</blockquote>
              <figcaption>Visi {{ config('masjid.nama') }}</figcaption>
          </figure>
      @endif

      <div class="profil-samping">
          @if ($adaFakta)
              <section class="profil-fakta" aria-label="Fakta masjid">
                  {{-- ≥2 angka: --}}
                  <dl class="profil-angka" style="--n: {{ count($angka) }}">
                      <div><dt>Berdiri</dt><dd class="angka">2008</dd></div>
                      <div><dt>Luas tanah</dt><dd class="angka">720<small>m²</small></dd></div>
                      …
                  </dl>
                  {{-- baris: angka tunggal (bila hanya satu) lalu Status tanah --}}
                  <dl class="profil-baris"><div><dt>Status tanah</dt><dd>Hibah dari Citraland</dd></div></dl>
              </section>
          @endif

          @if ($adaLokasi)
              <section class="profil-lokasi" aria-labelledby="profil-lokasi-heading">
                  <h2 id="profil-lokasi-heading">Lokasi dan kontak</h2>
                  <ul class="profil-kontak">…</ul>
              </section>
          @endif
      </div>

      @if ($adaMisi) <section class="profil-misi" aria-labelledby="profil-misi-heading"><h2 id="profil-misi-heading">Misi</h2><div class="isi-tulisan">{!! $this->misiBersih !!}</div></section> @endif
      @if ($adaSejarah) <section class="profil-sejarah" aria-labelledby="profil-sejarah-heading"><h2 id="profil-sejarah-heading">Sejarah</h2><div class="isi-tulisan">{!! $this->sejarahBersih !!}</div></section> @endif
  </div>
  ```

  - **Angka:** daftar `[$label, $tampil]` dari `tahun_berdiri` ("Berdiri", angka apa adanya), `luas_tanah_m2` ("Luas tanah"), `luas_bangunan_m2` ("Luas bangunan"),
    yang bukan null. Luas diformat `number_format($n, 0, ',', '.')` lalu `<small>m²</small>` menempel tanpa spasi (`1.250<small>m²</small>`). ≥2 angka →
    `<dl class="profil-angka">`; tepat 1 angka → menjadi baris pertama `<dl class="profil-baris">` dengan nilai teks biasa ("2008" atau "720 m²", dengan spasi);
    0 angka → tanpa `profil-angka`. Status tanah (bila terisi) = baris berikutnya di `profil-baris`. `$adaFakta` = ada angka atau status tanah. **Alamat tidak di
    bagian fakta.**
  - **Lokasi dan kontak** (`<ul class="profil-kontak">`, tiap baris `<li>`):
    1. Baris alamat, tampil bila `filled(alamat)` atau peta sah. Peta sah → `<a href="{{ tautan_peta }}" target="_blank" rel="noopener noreferrer">` berisi
       ikon lokasi, `<span class="profil-kontak-isi"><b>{{ alamat }}</b><span>Buka di Google Maps<span class="sr-only"> (buka di tab baru)</span></span></span>`,
       ikon panah keluar (kelas `profil-keluar`). Alamat kosong tetapi peta sah → `<b>Buka di Google Maps</b>` tanpa baris kecil. Peta tidak sah → `<div>` (bukan
       tautan) dengan ikon lokasi dan `<b>{{ alamat }}</b>` saja.
    2. Baris kontak, tampil bila `Route::has('kontak')`: `<a href="{{ route('kontak') }}" wire:navigate>` berisi ikon pesan,
       `<span class="profil-kontak-isi"><b>Hubungi pengurus</b><span>WhatsApp, email, atau kirim pesan</span></span>`, chevron (kelas `profil-keluar`).
    `$adaLokasi` = salah satu baris tampil.
- **CSS (`/* Profil */`, nilai dari prototipe):**
  - `.profil { display: flex; flex-direction: column; }` · `.profil-samping { display: contents; }` · `.profil-lokasi { order: 1; }`.
  - `.profil h2` (judul bagian Misi/Sejarah/Lokasi): `800 1.3rem/1.25 var(--font-judul)`, `letter-spacing: -0.01em`. `.profil-misi, .profil-sejarah,
    .profil-lokasi { margin-top: 36px; }`.
  - `.profil-visi { padding-block: 14px 22px; margin: 0; }`; `.profil-visi blockquote` = `700 1.5rem/1.3 var(--font-judul)`, `letter-spacing: -0.015em`,
    `text-wrap: balance`, `overflow-wrap: anywhere`, anak `p` tanpa margin tambahan (`> * + *` jarak 0.5em); `.profil-visi figcaption` = margin-top 12px,
    `0.95rem`, `--color-redup`.
  - `.profil-fakta { border-top: 1px solid var(--color-garis); padding-top: 16px; }`; `.profil-angka` grid `repeat(var(--n, 3), minmax(0, 1fr))` jarak 12px;
    tiap `div` flex kolom jarak 4px dengan `dd { order: -1 }` (angka di atas, label di bawah, rata atas); `dd` = `800 1.75rem/1 var(--font-judul)`,
    `letter-spacing: -0.02em`, `white-space: nowrap`; `dd small` = `0.55em`, bobot 700, `margin-left: 2px`; `dt` = `0.9rem`, `--color-redup`.
  - `.profil-baris { margin-top: 14px; }` tiap `div` grid `7.5rem minmax(0,1fr)` jarak 12px, `padding-block: 10px`, garis atas `--color-garis`; `dt` `0.9rem`
    redup `padding-top: 2px`; `dd` `1rem` `overflow-wrap: anywhere`. `.profil-fakta > .profil-baris:first-child { margin-top: 0; }` dan baris pertamanya tanpa garis
    atas dan tanpa padding atas (mencegah garis ganda dengan garis `.profil-fakta`).
  - **Misi:** `.profil-misi .isi-tulisan > :is(ol, ul) { list-style: none; padding: 0; margin-top: 10px; counter-reset: misi; }`; `li` grid
    `2.6rem minmax(0,1fr)` jarak 10px, `padding-block: 14px`, garis atas `--color-garis` (li terakhir juga garis bawah), `counter-increment: misi`, `1.1rem/1.5`,
    `text-wrap: pretty`; `li::before` = `counter(misi, decimal-leading-zero)`, `800 1.15rem/1.35 var(--font-judul)`, `--color-emas-teks`,
    `font-variant-numeric: tabular-nums`; `li > * { grid-column: 2; margin: 0; }`. Aturan `li + li { margin-top }` dari `.kabar-artikel .isi-tulisan` tidak
    boleh menambah jarak di sini (timpa `margin-top: 0`).
  - **Sejarah:** `.profil-sejarah .isi-tulisan { max-width: 70ch; }` (sisanya dari aturan `.kabar-artikel .isi-tulisan` yang selektornya ditambah `.profil .isi-tulisan`;
    `margin-top` 22px di sana boleh ditimpa jadi 12px untuk `.profil`).
  - **Lokasi:** `.profil-kontak { margin-top: 10px; }`; `li` garis atas (terakhir juga garis bawah); `a, > div` grid `24px minmax(0,1fr) auto` jarak 12px,
    `align-items: center`, `min-height: 56px`, `padding-block: 10px`, `text-decoration: none`, `color: inherit`; ikon `22px` `--color-redup`;
    `.profil-kontak-isi` flex kolom, `overflow-wrap: anywhere`, `b` = `700 1rem/1.3 var(--font-judul)`, `span` = `0.9rem` redup; `.profil-keluar` 18px;
    `@media (hover: hover) { .profil-kontak a:hover b { text-decoration: underline; } }`; fokus `a:focus-visible` = `outline: 3px solid var(--color-emas-teks);
    outline-offset: 3px`.
  - `@media (min-width: 720px)`: blockquote Visi `1.85rem`; angka `dd` `2.1rem`.
  - `@media (min-width: 1080px)`: `.profil { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(320px, 1fr); column-gap: 64px; align-items: start; }`;
    `.profil-judul { grid-column: 1 / -1; }`; `.profil > :not(.profil-judul, .profil-samping) { grid-column: 1; }`; `.profil-samping { display: block;
    grid-column: 2; grid-row: 2 / span 4; position: sticky; top: 20px; }`; `.profil-visi { padding-top: 8px; }` blockquote `2.2rem` `max-width: 24ch`;
    angka `dd` `1.9rem`; `.profil-samping .profil-lokasi { margin-top: 32px; }`.
- **Langkah:**
  1. Tes dulu di `ProfilHalamanTest` (isi profil lewat `Setting`/`ProfilMasjid` seperti `ProfilMasjidTest`; HTTP `get('/about')`). Harus GAGAL karena markup lama:
     - `test_kepala_visi_dan_urutan_bagian`: h1 persis `Profil`; tautan `href=route('struktur')` + `wire:navigate` berteks "Struktur"; visi terisi → `<figure
       class="profil-visi">` berisi teks visi dan `<figcaption>Visi Masjid Bukit Palma</figcaption>`; urutan di HTML: `profil-visi` < `profil-fakta` <
       `profil-lokasi` < `profil-misi` < `profil-sejarah` (urutan DOM; urutan tampilan HP diatur CSS); tidak ada teks "Struktur Organisasi" dan tidak ada
       `<nav aria-label="Tautan terkait profil"`.
     - `test_visi_kosong_tanpa_figure`: visi null → tidak ada `profil-visi` dan tidak ada "Visi Masjid Bukit Palma".
     - `test_angka_fakta`: bawaan config → `<dl class="profil-angka" style="--n: 3">`, `<dd class="angka">2008</dd>`, `720<small>m²</small>`,
       `350<small>m²</small>`, baris `Status tanah` + `Hibah dari Citraland`; luas 1250 → `1.250<small>m²</small>`; hanya tahun berdiri terisi (luas null) →
       tidak ada `profil-angka`, ada baris `Berdiri` + `2008` di `profil-baris`; hanya luas tanah → baris `Luas tanah` + `720 m²`; semua angka + status null →
       tidak ada `profil-fakta`.
     - `test_lokasi_dan_kontak`: alamat + peta sah → tautan `href` peta, `target="_blank"`, `rel="noopener noreferrer"`, teks alamat dan "Buka di Google Maps";
       peta tidak sah (mis. `https://evil.example`) → alamat tampil tanpa tautan peta; baris "Hubungi pengurus" bertaut `route('kontak')` dengan `wire:navigate`
       dan teks "WhatsApp, email, atau kirim pesan"; dengan `no_wa` dan `email` terisi → **tidak ada** `wa.me` dan **tidak ada** `mailto:` di HTML.
     - `test_misi_dan_sejarah_html_bersih`: misi `<ul><li><p>Satu</p></li><li><p>Dua</p></li></ul>` → tercetak di dalam `<section class="profil-misi"` →
       `<div class="isi-tulisan">` dengan `<ul>` utuh; sejarah dengan `<script>`/`onerror` → tidak tercetak (HtmlBersih tetap dipakai).
  2. Implementasi markup dan CSS di atas; hapus `nomorWaMe()`, `$lengkung`, `$tautanGaris`, tautan bawah lama.
  3. Sesuaikan tes lama yang memeriksa markup lama (sebut berkas:baris di log): `ProfilMasjidTest` — `assertSee('720 m²')`/`'800 m²'`/`'420 m²'` →
     `720<small>m²</small>` (`false`), `assertDontSee('WhatsApp')`/`('Email')` → `assertDontSee('wa.me', false)`/`('mailto:', false)` (maksud tetap: tidak ada
     kontak WA/email), `assertSee('href="https://wa.me/…"')`/`mailto:` di `test_sekretariat_menyimpan_profil_dan_menampilkannya` → dibalik jadi
     `assertDontSee` (perilaku sengaja diubah E22 no. 6), bagian "Tautan Struktur Organisasi dan Kontak" → tautan "Struktur" ke `route('struktur')` dan
     "Hubungi pengurus" ke `route('kontak')`, keduanya `wire:navigate`; `assertDontSee('<dl', false)` tetap berlaku (semua fakta kosong). `StrukturTest` baris
     akhir `->assertSee('Struktur Organisasi')` pada `/about` → `->assertSee('Struktur')`.
  4. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** `ProfilHalamanTest`, `ProfilMasjidTest`, `PublicPagesTest`, `StrukturTest` lulus; tidak ada `neutral-` di `profil.blade.php`
  (`git grep -n "neutral-" resources/views/pages/profil.blade.php` kosong).
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "ProfilHalamanTest|ProfilMasjidTest|PublicPagesTest|StrukturTest"`
- **Di luar cakupan:** halaman Kontak, panel Pengaturan Profil, `DESIGN.md`, Beranda.

### Task 2: Halaman Struktur Atap Sujud

- **Tujuan:** `/organization` tampil sesuai E22 no. 1, 8, 9 dan prototipe v2 (`?hal=struktur`).
- **Berkas:** `resources/views/pages/struktur.blade.php` (ubah), `resources/css/app.css` (selektor bersama + bagian baru `/* Struktur */`),
  `tests/Feature/StrukturHalamanTest.php` (baru), `tests/Feature/StrukturTest.php` (hanya `test_halaman_publik_struktur_kosong_bertingkat_heading_dan_periode`),
  `tests/Feature/KontenContohSeederTest.php` (hanya bila terdampak).
- **Data:** ganti `daftarUnit()` + `ratakan()` dengan computed `unitUtama()`:

  ```php
  /** @return list<array{id:int, nama:string, jumlah:int, anggota:list<array{id:int,jabatan:string,nama:string}>,
   *   sub:list<array{id:int, nama:string, jalur:list<string>, anggota:list<array{id:int,jabatan:string,nama:string}>}>}> */
  ```

  Satu entri per Unit tingkat 1 dari `Struktur::pohon()` (urutan tetap). `jumlah` = banyaknya anggota Unit itu + semua turunannya (rekursif; `pohon()` sudah membuang
  kursi tanpa nama). `sub` = semua turunan rata pre-order; `jalur` = nama leluhur mulai tingkat 2 sampai induk langsung (kosong untuk tingkat 2; tingkat 3 =
  `['Biro …']`; tingkat 4 = `['Departemen …', 'Biro …']`, nama Unit tingkat 1 tidak masuk jalur).
- **Markup:**

  ```blade
  <div class="struktur-halaman">
      <header class="struktur-judul">
          <div>
              <h1>Struktur Organisasi</h1>
              @if ($periode !== null) <p class="struktur-periode">{{ …aturan "Periode " lama dipertahankan… }}</p> @endif
          </div>
          @if (Route::has('profil')) <a href="{{ route('profil') }}" wire:navigate class="struktur-tautan">Profil <svg …chevron… /></a> @endif
      </header>

      @if ($this->unitUtama === [])
          <p class="struktur-kosong">Susunan pengurus belum diisi.</p>
      @else
          <div class="struktur-daftar">
              @foreach ($this->unitUtama as $i => $unit)
                  <section wire:key="unit-{{ $unit['id'] }}" class="struktur-unit" aria-labelledby="unit-{{ $unit['id'] }}">
                      <div class="struktur-unit-kepala">
                          <span class="struktur-no" aria-hidden="true">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                          <h2 id="unit-{{ $unit['id'] }}">{{ $unit['nama'] }}</h2>
                          <span class="struktur-jumlah">{{ $unit['jumlah'] }} orang</span>
                      </div>
                      {{-- <dl class="struktur-anggota"><div><dt>jabatan</dt><dd>nama</dd></div>…</dl> bila ada anggota --}}
                      @foreach ($unit['sub'] as $sub)
                          <section wire:key="unit-{{ $sub['id'] }}" class="struktur-sub" aria-labelledby="unit-{{ $sub['id'] }}">
                              <h3 id="unit-{{ $sub['id'] }}">@if ($sub['jalur'] !== [])<span class="struktur-jalur">{{ implode(' › ', $sub['jalur']) }} › </span>@endif{{ $sub['nama'] }}</h3>
                              {{-- dl.struktur-anggota bila ada anggota --}}
                          </section>
                      @endforeach
                  </section>
              @endforeach
          </div>
      @endif
  </div>
  ```

  Tiap baris anggota `<div wire:key="anggota-{{ id }}"><dt>{{ jabatan }}</dt><dd>{{ nama }}</dd></div>`.
- **CSS (`/* Struktur */`, nilai dari prototipe):** `.struktur-periode` margin-top 4px, `1rem`, redup; `.struktur-daftar { margin-top: 8px; }`;
  `.struktur-unit { padding-block: 30px 0; }` + `:first-child` `padding-top: 14px`; `.struktur-unit-kepala` grid `2.6rem minmax(0,1fr) auto` jarak 10px
  `align-items: baseline`; `.struktur-no` = `800 1.15rem var(--font-judul)`, `--color-emas-teks`, tabular; `.struktur-unit-kepala h2` = `800 1.3rem/1.25
  var(--font-judul)`, `letter-spacing: -0.01em`, `text-wrap: balance`, `overflow-wrap: anywhere`; `.struktur-jumlah` `0.9rem` redup `white-space: nowrap`;
  `.struktur-sub { margin-top: 18px; }` `h3` = `700 1.05rem/1.3 var(--font-judul)`, `overflow-wrap: anywhere`; `.struktur-jalur` bobot 500 redup;
  `.struktur-anggota { margin-top: 8px; }` (langsung di bawah kepala Unit: 12px); tiap `div` grid `minmax(0,2fr) minmax(0,3fr)` jarak 12px
  `align-items: baseline`, `padding-block: 10px`, garis atas `--color-garis` (terakhir juga garis bawah); `dt` `0.9rem` redup `overflow-wrap: anywhere`;
  `dd` = `700 1.05rem/1.35 var(--font-judul)`, `overflow-wrap: anywhere`; `.struktur-kosong` `padding-block: 20px 8px`, `1.05rem`.
  `@media (min-width: 1080px)`: `.struktur-daftar { column-count: 2; column-gap: 64px; }`; `.struktur-unit { break-inside: avoid; padding-block: 8px 32px; }` +
  `:first-child` `padding-top: 8px`.
- **Langkah:**
  1. Tes dulu di `StrukturHalamanTest` (pola data seperti `StrukturTest`: `Unit::create`, `AnggotaUnit::create`, `Setting::put('struktur.periode', …)`). Harus
     GAGAL karena `unitUtama` belum ada / markup lama:
     - `test_unit_utama_jumlah_dan_jalur`: pohon Dewan Harian (Ketua Umum Ahmad + kursi kosong) › Departemen Dakwah (Budi) › Biro Kajian (Siti) › Sie
       Perlengkapan (Hendra), plus Unit tingkat 1 kedua "Remaja" (2 anggota) → lewat `Livewire::test('pages::struktur')->instance()->unitUtama`: dua entri berurutan;
       Dewan Harian `jumlah` 4, `sub` berurutan Departemen (`jalur` []), Biro (`['Departemen Dakwah']`), Sie (`['Departemen Dakwah', 'Biro Kajian']`); Remaja
       `jumlah` 2, `sub` [].
     - `test_markup_unit_bernomor_dan_baris_anggota`: HTML berisi `<span class="struktur-no" aria-hidden="true">01</span>` dan `02`, `<h2 id="unit-…">Dewan
       Harian</h2>`, `4 orang`, `<dt>Ketua Umum</dt>` lalu `<dd>Ahmad Fauzi</dd>`, `<h3` berisi `<span class="struktur-jalur">Departemen Dakwah › Biro Kajian
       › </span>Sie Perlengkapan`; tidak ada `<h4`, tidak ada "Ketua Umum — Ahmad Fauzi", tidak ada kelas `ml-`/`pl-`/`border-l-2`; kepala: h1 persis
       "Struktur Organisasi", "Periode 2026–2029", tautan `route('profil')` + `wire:navigate` berteks "Profil".
     - `test_kosong`: hanya Unit kosong / kursi kosong → "Susunan pengurus belum diisi.", tidak ada `struktur-daftar`.
  2. Implementasi data, markup, CSS.
  3. Tulis ulang `StrukturTest::test_halaman_publik_struktur_kosong_bertingkat_heading_dan_periode` ke markup baru dengan maksud yang sama (keadaan kosong, periode,
     enam tingkat tampil, kursi kosong dan Unit kosong tidak tampil, heading h1/h2/h3, jalur untuk tingkat ≥3 sampai tingkat 6 = "Departemen Dakwah › Biro Kajian ›
     Sie Perlengkapan › Tim Audio › Sub Audio Masjid"); bagian `$indent` dihapus karena indentasi sengaja dihapus E22 no. 8 (sebut di log). Periksa
     `KontenContohSeederTest` (~163) tetap lulus.
  4. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** `StrukturHalamanTest`, `StrukturTest`, `KontenContohSeederTest`, `PublicPagesTest` lulus; `git grep -n "neutral-\|daftarUnit"
  resources/views/pages/struktur.blade.php` kosong.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "StrukturHalamanTest|StrukturTest|KontenContohSeederTest|PublicPagesTest"`
- **Di luar cakupan:** panel Unit (Filament), `App\Support\Struktur`, tab/daftar lompat (baru bila Unit tingkat 1 > 6).

### Task 3: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh, build aset) dan lint Pint lewat skrip yang sama (skill vm-test).
- **Kriteria selesai:** 0 failed, Pint bersih, build aset lulus; angka passed/skipped dicatat di log.

## Log eksekusi

- Task 1: SELESAI | commit 4c0a432 (tes b722b82, impl b931f2c, fix 4c0a432) | `sh scripts/vm-test.sh --filter "ProfilHalamanTest|ProfilMasjidTest|PublicPagesTest|StrukturTest"` → Tests: 43 passed (1048 assertions) | `git grep -n "neutral-" resources/views/pages/profil.blade.php` kosong | merah dulu: 4 failed, 1 passed (`Not to contain: Struktur Organisasi`, `To contain: <dl class="profil-angka" style="--n: 3">`, `To contain: Hubungi pengurus`, tanpa `section.profil-misi`) | tes lama disesuaikan: `tests/Feature/ProfilMasjidTest.php:49-50,57-58,154-155,165-172,227,232,386-394,403-414`, `tests/Feature/StrukturTest.php:636`
- Task 2: SELESAI | commit 88b47bd (tes 3f0b364, impl 88b47bd) | `sh scripts/vm-test.sh --filter "StrukturHalamanTest|StrukturTest|KontenContohSeederTest|PublicPagesTest"` → Tests: 41 passed (859 assertions) | `git grep -n "neutral-\|daftarUnit" resources/views/pages/struktur.blade.php` kosong | merah dulu: 3 failed (`Property [$unitUtama] not found on component: [pages::struktur]`, `To contain: <span class="struktur-no" aria-hidden="true">01</span>`, `To contain: <p class="struktur-kosong">Susunan pengurus belum diisi.</p>`) | tes lama disesuaikan: `tests/Feature/StrukturTest.php:563-627` (markup baru h1/h2/h3 + jalur induk, bagian `$indent` dihapus sesuai E22 no. 8)
- Task 3: SELESAI | commit 0c6330c | `sh scripts/vm-test.sh` → JS: tests 83, pass 83, fail 0, skipped 0; PHP: Tests: 1057 passed (14910 assertions), 0 failed, 0 skipped (Duration: 107.32s); Pint: PASS 343 files | diverifikasi di VM pada SHA `0c6330c` (cocok lokal) | tes lama disesuaikan: `tests/Feature/KabarHalamanTest.php:523-538,1125-1148` (pada `448de3e` gagal 2 tes `css kabar` & `css detail kabar` karena regex mengasumsikan selektor Kabar tepat sebelum `{`, padahal Task 1–2 sengaja menambah selektor bersama `.profil`/`.struktur-halaman`/`.profil-judul`/`.struktur-judul`/`.profil-tautan`/`.struktur-tautan`/`.profil .isi-tulisan` di `resources/css/app.css`; disesuaikan dengan `(?:,[^{}]*)?` agar maksud asersi tetap sama) | catatan: `scripts/vm-test.sh` tidak menjalankan `npm run build` (aset Vite dibangun di image deploy sesuai `tests/TestCase.php:15`)

## Review
- R1 (Kecil, Claude): butir Misi berisi teks polos/`<strong>` tanpa `<p>` pecah jadi baris grid terpisah → nomor diposisikan `absolute`, butir tanpa grid | status: selesai (116009f)
- Dibiarkan (Kecil, review standar): "N orang" dan angka tunggal di baris biasa memakai huruf isi, bukan `.angka` (sama dengan prototipe); angka luas 4 digit bisa sempit di 320px (data sekarang 3 digit); duplikasi markup `<dl class="struktur-anggota">` Unit/sub-Unit dan ikon peta di dua cabang; `kumpulkanSub` di komponen, bukan `App\Support\Struktur`; tes `KabarHalamanTest` kini menerima daftar selektor bersama.

## Hasil

- Review: standar (tanpa pelanggaran berat selain catatan di atas), spec E22 (tanpa temuan), keamanan HTML pengurus (tanpa temuan; WA/email tidak lagi di Profil).
- Suite penuh VM pada `116009f`: 1057 passed (14910 assertions), Pint PASS 343 berkas; tes JS 83/83 (run AG).

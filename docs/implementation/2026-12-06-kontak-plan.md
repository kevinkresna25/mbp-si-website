# Halaman Kontak (Atap Sujud): kartu WhatsApp Masjid, Email/Alamat, form jalan kedua — rencana

- **Branch:** `kontak` (dibuat Claude dari `main` `4d5e347`)
- **Status:** selesai 2026-12-07 (lihat Hasil)
- **Keputusan sumber:** spek `docs/superpowers/specs/2026-11-30-publik-dasbor-redesain-design.md` baris **E24** (no. 1–14; sumber kebenaran); riwayat grilling
  `docs/superpowers/specs/2026-12-06-kontak-grilling.md`. Prototipe yang disetujui pemilik: `.impeccable/mocks/decision/kontak-v2.html` (berkas lokal, gitignored,
  ada di working tree; baca dengan `Get-Content`: blok `<style>` mulai `/* Kepala pola Kabar/Profil */`, fungsi JS `saluran()`, `formHtml()`, `terkirimHtml`,
  `halaman()`, konstanta `IKON` untuk SVG; nomor, email, nama di dalamnya hanya contoh). Nama kelas prototipe (`.wa`, `.daftar`, `.isian`, `.terkirim`, …) hanya
  nama sementara.

## Konteks untuk AG

Halaman `/contact` (`resources/views/pages/kontak.blade.php`, komponen Livewire satu berkas `pages::kontak`) masih gaya lama (`max-w-3xl`, `neutral-*`, judul
bagian berikon lengkung, urutan form dulu lalu "Kontak dan Lokasi"). Logika kirim di `App\Support\Kontak::kirim` (validasi, batas laju, simpan) **tidak diubah**.
Ringkasan E24:

- **Kepala** pola Kabar/Profil: "Kontak" + tautan "Profil ›" ke `route('profil')`, tanpa kalimat di bawah judul.
- **Kartu WhatsApp Masjid** (satu-satunya wadah berlatar di halaman ini, warna token `pita`, sudut 16px): judul berikon "WhatsApp Masjid", nomor besar format
  `0812-3456-7890`, "Paling cepat untuk pertanyaan singkat.", tombol "Chat di WhatsApp" ke `https://wa.me/<nomorWaMe>` tab baru.
- **Email dan Alamat**: daftar baris seragam (ikon | label kecil, isi tebal). Email tautan `mailto:`. Di bawah alamat tautan "Petunjuk arah" ke `tautan_peta`
  (tab baru) bila sah. Tanpa peta tertanam.
- **Form** tetap tiga isian. Judul "Atau kirim pesan lewat situs" + pembuka "Untuk pesan panjang atau bila tidak memakai WhatsApp."; bila tidak ada data kontak sama
  sekali: judul "Kirim pesan" + pembuka "Pengurus akan membalas ke WhatsApp atau email yang Anda tulis.". Bantuan kolom kontak "Pengurus membalas ke nomor atau email
  ini.". Pesan: hitungan "N karakter tersisa" berjalan (merah tebal saat sisa ≤100), kotak tumbuh 5–14 baris. Kalimat privasi di atas tombol: "Pesan disimpan 1 tahun
  lalu dihapus otomatis. Kebijakan Privasi". Catatan lama "Pesan dihapus otomatis sesudah 1 tahun." dihapus.
- **Jamaah masuk** berdata lengkap: kotak "Dikirim atas nama … · nomor" + "Ubah di Akun" tetap (isi teks sama seperti sekarang).
- **Sesudah terkirim**: form diganti panel "Pesan terkirim" + "Pengurus akan membalas ke WhatsApp atau email yang Anda tulis." + tombol "Tulis pesan lain" yang
  memunculkan form kosong lagi; fokus ke panel. Jebakan bot `situs` juga menampilkan panel (tanpa menyimpan).
- **Galat**: perilaku sama (ringkasan `role="alert"` bila ≥2 galat atau galat `form`, pesan per kolom, `aria-invalid`, fokus ke kolom pertama), gaya baru.
- **Susunan**: HP kartu WA → Email/Alamat → form. PC ≥1080px selebar `--maks` (1200px) sejajar logo, dua kolom: kiri saluran (`position: sticky`), kanan form.
  Tanpa data kontak: satu kolom form selebar 720px, kepala tetap selebar 1200.

**Keputusan teknis (dibuat Claude, bukan keputusan produk, jangan diubah tanpa BLOCKED):**

- **Format nomor**: method statis baru `App\Support\ProfilMasjid::nomorWaTampil(): ?string`. `no_wa` tersimpan sudah dinormalisasi `DataJamaah::normalisasiWa`
  (bentuk `62` + nomor nasional, atau `+<digit>` untuk nomor luar negeri). Aturan: null → null; diawali `62` → `'0'.substr($wa, 2)` lalu dikelompokkan 4 digit dari
  kiri dengan `-` (`6281200000002` → `0812-0000-0002`, `628123456789` → `0812-3456-789`, `62812345678901` → `0812-3456-7890-1`); diawali `+` → dikembalikan apa adanya.
  Satu baris `str_split` + `implode`, tanpa dependensi.
- **Status terkirim**: properti publik `bool $terkirim = false` di komponen; `kirim()` sukses dan jalur jebakan bot → reset isian seperti sekarang lalu
  `$this->terkirim = true` dan fokus ke `status-kontak`. Method baru `tulisLagi(): void` → `$this->terkirim = false`, `resetValidation()`, lalu fokus ke `nama`
  (atau `pesan` bila jamaah masuk berdata lengkap). Properti `$pesanStatus` dan div status lama dihapus.
- **Hitungan karakter** dengan Alpine (sudah dibawa Livewire, contoh pemakaian `resources/views/filament/pages/dasbor/sedekah.blade.php` ~171):
  `x-data="{ n: 0 }" x-init="n = $refs.pesan.value.length"` pada pembungkus isian Pesan, `x-ref="pesan"` dan `x-on:input="n = $event.target.value.length"` pada
  `<textarea>`, teks `x-text="(2000 - n).toLocaleString('id-ID') + ' karakter tersisa'"` dengan isi awal server `2.000 karakter tersisa`, kelas merah lewat
  `x-bind:class="{ 'kontak-sisa-habis': 2000 - n <= 100 }"`. Tanpa `aria-live` (tidak diumumkan tiap ketikan); tetap ditautkan lewat `aria-describedby`.
- **Kepala memakai aturan bersama**: tambahkan `main:has(> .kontak)` ke daftar selektor `main:has(> .kegiatan), …` (`resources/css/app.css` ~1983), `.kontak-judul`
  ke daftar `.kegiatan-judul, …, .galeri-judul` (~1995, ~2007) dan `.kontak-tautan` ke `.kegiatan-tautan, …` (~2016, ~2028), plus blok ≥1080px (~2638, ~2648).
  Jangan menulis ulang nilainya.
- **Tombol memakai kelas bersama**: "Chat di WhatsApp" dan "Kirim Pesan" = `.tombol` (`resources/css/app.css` ~1138: pil 52px, `--color-aksi`); "Tulis pesan lain"
  = `.pil` (~1371). Jangan membuat gaya tombol baru; boleh menambah aturan tata letak (`margin-top`, `width: fit-content`, `min-width: 220px` ≥720px untuk Kirim).
- **Isian**: kelas baru `.kontak-isian` (jangan mengubah `.kolom-isian` bersama, dipakai halaman lain). Latar `light-dark(#fbfaf7, #1d1f28)`, garis tepi 1.5px
  `light-dark(#857f75, #6b6e7c)` (≥3:1 terhadap latar isian, WCAG 1.4.11), radius 12px, `min-height: 52px`, padding `12px 16px`, `font: inherit;
  font-size: max(1rem, 1.05rem)`, fokus `outline: 3px solid var(--color-emas-teks); outline-offset: 2px`; galat `border-color: light-dark(#b91c1c, #fca5a5)`.
  `textarea`: `field-sizing: content; min-block-size: calc(5lh + 24px); max-block-size: calc(14lh + 24px); resize: vertical` dan tetap `rows="5"` (peramban tanpa
  `field-sizing` memakai tinggi tetap).
- **Semua kelas baru berawalan `kontak-`** (pembungkus `.kontak`), CSS di bagian baru `/* Kontak */` di akhir `resources/css/app.css`.
- `DESIGN.md` tidak disentuh AG (Claude mencatat pengecualian pita Kontak sesudah merge).

**Berkas wajib dibaca dulu:** `DESIGN.md` (Colors terutama `pita`, Typography, Layout, Shapes, Components, Do's and Don'ts), prototipe di atas,
`resources/views/pages/kontak.blade.php`, `resources/views/pages/galeri.blade.php` (kepala pola terbaru), `app/Support/ProfilMasjid.php` (`ambil`, `nomorWaMe`,
`tautanPetaSah`), `resources/css/app.css` (kepala bersama ~1983–2035, ~2628–2655; `.tombol` ~1138; `.pil` ~1371; `.sedekah` ~1068 untuk variabel pita; `/* Profil */`
~4194 untuk kolom menempel ~4431), tes `tests/Feature/KontakTest.php` (seluruhnya; tes halaman ~236–300, alur kirim ~303–460, jamaah masuk ~815–990).

**Aturan desain yang mengikat (DESIGN.md):** satu wadah berlatar saja (kartu WA, warna `light-dark(color-mix(in srgb, var(--lantai, #e9e5de) 40%, #fbfaf7), #1f2129)`,
garis tepi `light-dark(rgb(16 33 58 / 0.1), transparent)`); bagian lain berdiri di batu dipisah jarak dan garis tipis `--color-garis`; emas sebagai teks di atas batu
hanya `--color-emas-teks` (tautan kepala, "Petunjuk arah", "Ubah di Akun", ikon centang panel); **jangan pakai `--color-aktif`, `grafit-garis`, `neutral-*`**;
warna hanya token (`--color-teks`, `--color-redup`, `--color-garis`) kecuali nilai isian/galat di atas; tanpa bayangan; `:hover` dibungkus `@media (hover: hover)`;
transisi hanya warna/`filter`, bukan tata letak; target sentuh ≥44px; nomor WA memakai kelas `angka` (Schibsted, `tabular-nums`); judul `var(--font-judul)`.

**Aturan repo:**

- Git: hanya `git add` + `git commit` di branch `kontak`; conventional commits; tanpa `Co-Authored-By`/`Generated with`/atribusi AI. Tanpa push, merge, rebase, reset, amend.
- Tes hanya di VM lewat `scripts/vm-test.sh` (skill `ag-execute`, "Tes di VM"): `--filter X` untuk PHP, tanpa argumen = suite penuh + Pint. Hasil Windows tidak dipakai.
- Tanpa dependensi baru. Teks bahasa Indonesia, salin persis dari rencana ini.
- `modern-web-guidance` dilewati (menggantung di sesi AG); review UI oleh Claude. Skill AG yang boleh: `tdd`. Folder `~/.gemini/skills/`, semua skill `antislop*`, dan
  perintah yang memuat `$` (mis. `$env:`) ditolak izin dan menghentikan run; untuk mencari teks pakai `git grep -n "pola"`.
- Tes lama yang memeriksa perilaku yang **sengaja diubah** rencana ini (teks status lama "Pesan terkirim. Pengurus akan menghubungi Anda.", catatan "Pesan dihapus
  otomatis sesudah 1 tahun.", "Buka di Google Maps", tautan WA berteks "WhatsApp Masjid", kelas `kolom-isian`/`border-neutral-300`, `id="status-kontak"` di div
  status lama, isian dikosongkan sesudah kirim) boleh disesuaikan dengan maksud yang sama (sebut berkas:baris di log). Tes perilaku lain **tidak dilemahkan**:
  validasi, batas laju, jebakan bot tidak menyimpan, ringkasan galat hanya ≥2, `aria-invalid`/`aria-describedby`, `rel="noopener noreferrer"` + `target="_blank"` +
  teks "tab baru" pada tautan keluar, `wire:navigate` pada Kebijakan Privasi, data jamaah masuk.
- Berkas di luar daftar "Berkas" tiap task tidak disentuh (kecuali tes lama di atas); temuan lain dicatat di Log sebagai "Di luar cakupan terlihat".
- **Area review keamanan (form publik):** semua isi pengguna dan Setting dicetak lewat `{{ }}`; tidak ada `{!! !!}` baru (pemenggal email: `{{ Str::before($email,
  '@') }}@<wbr>{{ Str::after($email, '@') }}`); `tautan_peta` hanya bila `ProfilMasjid::tautanPetaSah`; wa.me hanya dari `nomorWaMe()` (digit saja); jebakan bot,
  batas laju, dan `Kontak::kirim` tidak diubah; `tulisLagi` tidak menyimpan apa pun.
- Langkah Hostinger tidak ada di rencana ini.

## Review Focus

- `nomorWaTampil` untuk nomor 10–13 digit dan nomor `+` luar negeri (Task 1).
- Panel terkirim muncul sesudah kirim sukses dan sesudah jebakan bot (tanpa simpan); "Tulis pesan lain" mengembalikan form kosong tanpa galat (Task 1).
- Blok yang datanya kosong tidak meninggalkan judul/garis yatim; tanpa data kontak = satu kolom (Task 2).
- Tes lama hanya disesuaikan pada perilaku yang sengaja diubah (Task 2).

## Task

### Task 1: Format nomor WA dan status terkirim

- **Tujuan:** `ProfilMasjid::nomorWaTampil()` tersedia dan komponen `pages::kontak` punya status `terkirim` + `tulisLagi()` (markup lama boleh tetap sementara,
  cukup tampilkan panel minimal agar tes jalan; markup akhir di Task 2).
- **Berkas:** `app/Support/ProfilMasjid.php`, `resources/views/pages/kontak.blade.php` (bagian `new class` dan blok status), `tests/Feature/ProfilMasjidTest.php`,
  `tests/Feature/KontakHalamanTest.php` (baru), `tests/Feature/KontakTest.php` (hanya pemeriksaan teks status lama / `pesanStatus`).
- **Langkah:**
  1. Tes dulu, harus GAGAL:
     - `ProfilMasjidTest::test_nomor_wa_tampil`: `Setting::put('profil', ['no_wa' => …])` lalu `ProfilMasjid::nomorWaTampil()`: `0812-0000-0002` → `0812-0000-0002`;
       `08123456789` → `0812-3456-789`; `+65 9123 4567` → nilai `+` tersimpan apa adanya (bandingkan dengan `ProfilMasjid::ambil()['no_wa']`); tanpa `no_wa` → null.
     - `KontakHalamanTest::test_kirim_sukses_menampilkan_panel_dan_tulis_lagi`: set isian → `call('kirim')` → `assertSet('terkirim', true)`, `assertSee('Pesan terkirim')`,
       `assertSee('Pengurus akan membalas ke WhatsApp atau email yang Anda tulis.')`, `assertSee('Tulis pesan lain')`, `assertDontSee('name="pesan"', false)`, satu
       baris `pesan_kontak`; lalu `call('tulisLagi')` → `assertSet('terkirim', false)`, isian kosong, `assertHasNoErrors()`, textarea `name="pesan"` tampil lagi.
     - `KontakHalamanTest::test_jebakan_bot_menampilkan_panel_tanpa_menyimpan`: `situs` terisi → `terkirim` true, panel tampil, 0 baris.
     - `KontakHalamanTest::test_galat_tidak_menampilkan_panel`: isian kosong → `terkirim` false, galat tampil.
  2. Implementasi sesuai Keputusan teknis (format nomor, `$terkirim`, `tulisLagi`, hapus `$pesanStatus`).
  3. Sesuaikan pemeriksaan teks status lama di `KontakTest` ke teks panel baru (sebut di log).
  4. Jalankan di VM; harus LULUS.
- **Kriteria selesai:** `ProfilMasjidTest`, `KontakHalamanTest`, `KontakTest` lulus; `git grep -n "pesanStatus" resources/views/pages/kontak.blade.php` kosong.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "ProfilMasjidTest|KontakHalamanTest|KontakTest"`
- **Di luar cakupan:** markup/CSS Atap Sujud (Task 2).

### Task 2: Tampilan Kontak Atap Sujud

- **Tujuan:** `/contact` tampil sesuai E24 dan prototipe v2.
- **Berkas:** `resources/views/pages/kontak.blade.php` (markup), `resources/css/app.css` (selektor bersama + bagian baru `/* Kontak */`),
  `tests/Feature/KontakHalamanTest.php`, `tests/Feature/KontakTest.php` (penyesuaian di Aturan repo).
- **Markup (urutan dan teks mengikat; atribut Livewire, galat, jebakan bot, dan kotak "Dikirim atas nama" dibawa dari markup lama):**

  ```blade
  <div class="kontak{{ $adaInfo ? '' : ' kontak-tanpa-saluran' }}">
      <header class="kontak-judul">
          <h1>Kontak</h1>
          <a href="{{ route('profil') }}" wire:navigate class="kontak-tautan">Profil <svg …chevron sama dengan galeri-tautan… /></a>
      </header>

      @if ($adaInfo)
          <div class="kontak-saluran">
              @if ($adaWa)
                  <section class="kontak-wa" aria-labelledby="kontak-wa-heading">
                      <h2 id="kontak-wa-heading"><svg …IKON.wa… />WhatsApp Masjid</h2>
                      <p class="kontak-wa-nomor angka">{{ $this->nomorWaTampil }}</p>
                      <p class="kontak-kapan">Paling cepat untuk pertanyaan singkat.</p>
                      <a href="https://wa.me/{{ $this->nomorWaMe }}" target="_blank" rel="noopener noreferrer" class="tombol">Chat di WhatsApp<span class="sr-only"> (buka di tab baru)</span></a>
                  </section>
              @endif
              @if ($adaEmail || $adaAlamat)
                  <ul class="kontak-daftar" aria-label="Email dan alamat">
                      {{-- email --}}<li><svg …IKON.email… /><div><span class="kontak-label">Email</span><a href="mailto:{{ email }}" class="kontak-isi">…email dipenggal sesudah @…</a></div></li>
                      {{-- alamat --}}<li><svg …IKON.arah… /><div><span class="kontak-label">Alamat</span><address class="kontak-isi">{{ alamat }}</address>
                          @if ($petaSah)<a href="{{ tautan_peta }}" target="_blank" rel="noopener noreferrer" class="kontak-arah">Petunjuk arah<span class="sr-only"> (Google Maps, buka di tab baru)</span><svg …panah keluar… /></a>@endif</div></li>
                  </ul>
              @endif
          </div>
      @endif

      <section class="kontak-form" aria-labelledby="kirim-pesan-heading">
          <h2 id="kirim-pesan-heading">{{ $adaInfo ? 'Atau kirim pesan lewat situs' : 'Kirim pesan' }}</h2>
          <p class="kontak-kapan">{{ $adaInfo ? 'Untuk pesan panjang atau bila tidak memakai WhatsApp.' : 'Pengurus akan membalas ke WhatsApp atau email yang Anda tulis.' }}</p>
          @if ($terkirim)
              <div id="status-kontak" tabindex="-1" role="status" class="kontak-terkirim">
                  <h3><svg …IKON.centang… />Pesan terkirim</h3>
                  <p>Pengurus akan membalas ke WhatsApp atau email yang Anda tulis.</p>
                  <button type="button" wire:click="tulisLagi" class="pil">Tulis pesan lain</button>
              </div>
          @else
              <form wire:submit="kirim" novalidate> … galat-kontak, atas nama atau Nama + "WhatsApp atau email" (bantuan "Pengurus membalas ke nomor atau email ini.",
                  `autocorrect="off" autocapitalize="none" spellcheck="false"`), Pesan + hitungan, jebakan `situs`,
                  <p class="kontak-privasi">Pesan disimpan 1 tahun lalu dihapus otomatis. <a href="{{ route('privasi') }}" wire:navigate>Kebijakan Privasi</a></p>
                  <button type="submit" class="tombol" …wire:loading seperti sekarang…>Kirim Pesan</button>
              </form>
          @endif
      </section>
  </div>
  ```

  `$adaInfo = $adaWa || $adaEmail || $adaAlamat` (tautan peta hanya tampil di bawah alamat). Ikon: salin SVG `IKON.wa`, `IKON.email`, `IKON.arah`, `IKON.centang` dari
  prototipe, `aria-hidden="true"`. Jangan menaruh `@if` di dalam elemen sebaris yang dimorph Livewire bila memicu komentar morph di tengah teks (pelajaran rencana
  Profil: `@if` di luar `<span>`). `wire:key` tidak diperlukan.
- **CSS (`/* Kontak */`, nilai dari prototipe v2):** `.kontak-saluran` `padding-top: 16px`; `.kontak-wa` padding 20px (24px ≥720px), radius 16px, latar/garis pita
  (Aturan desain); `.kontak-wa h2` flex `gap: 8px` `700 1rem/1.3` judul, svg 20px redup; `.kontak-wa-nomor` `margin-top: 8px`, `800 1.75rem/1.15` judul,
  `letter-spacing: -0.01em`; `.kontak-kapan` `margin-top: 4px` redup; `.kontak-wa .tombol` `margin-top: 16px`; `.kontak-daftar` `margin-top: 8px` tanpa gaya daftar
  (tanpa kartu WA: `margin-top: 0`); `li` grid `24px minmax(0,1fr)` `column-gap: 12px` `padding-block: 16px` garis bawah `--color-garis` kecuali `:last-child`;
  svg 20px `margin-top: 2px` redup; `.kontak-label` `0.9rem` redup; `.kontak-isi` blok `margin-top: 2px` `700 1.05rem/1.4` judul `overflow-wrap: anywhere`,
  `font-style: normal`; tautan email bergaris bawah `currentColor 35%` (`text-underline-offset: 0.25em`, hover penuh); `.kontak-arah` pola `.kabar-tautan` (emas-teks,
  bergaris bawah, `min-height: 44px`, svg 15px). `.kontak-form` `margin-top: 40px; padding-top: 32px; border-top: 1px solid var(--color-garis)` (tanpa saluran:
  `margin-top: 12px`, tanpa garis/padding); `h2` `800 1.3rem/1.25` judul; `form` `margin-top: 24px`; antar-isian 24px; label `700 1rem` judul; label→kotak 8px; bantuan
  `margin-top: 8px` `0.9rem` redup; `.kontak-sisa-habis` warna galat tebal; ringkasan galat `border-block: 1.5px solid` galat, padding `12px 16px 12px 36px`, list disc,
  `margin-bottom: 24px`; kotak "Dikirim atas nama" grid `minmax(0,1fr) auto`, padding `12px 16px`, garis 1px `--color-garis`, radius 12px, latar isian, nomor
  `white-space: nowrap`; `.kontak-privasi` `margin-top: 24px` `0.9rem` redup, tautan `--color-teks` tebal; Kirim `margin-top: 12px`, ≥720px `width: fit-content;
  min-width: 220px`; `.kontak-terkirim` `margin-top: 24px` padding 20px radius 16px garis `--color-garis` latar isian, `h3` flex `gap: 8px` `800 1.15rem` judul, svg 24px
  emas-teks, `p` `margin-top: 8px`, `.pil` `margin-top: 16px; min-height: 48px`. `@media (min-width: 1080px)`: `.kontak` grid `minmax(360px, 1fr) minmax(0, 1.4fr)`
  `column-gap: 80px` `align-items: start`; `.kontak-judul` `grid-column: 1 / -1`; `.kontak-saluran` `position: sticky; top: 24px`; `.kontak-form` tanpa margin/garis,
  `padding-top: 16px`; `.kontak-tanpa-saluran` kolom `minmax(0, 720px) 1fr`.
- **Langkah:**
  1. Tambah tes di `KontakHalamanTest`, harus GAGAL karena markup lama:
     - `test_markup_lengkap`: `Setting::put('profil', [... 'no_wa' => '0812-0000-0002', 'email' => 'sekretariat@masjid.example', 'tautan_peta' => 'https://maps.app.goo.gl/MasjidBukitPalma', 'alamat' => 'Jl. Bukit Palma Blok E9 No. 1, Surabaya'])`
       → h1 "Kontak"; tautan "Profil" ke `route('profil')` + `wire:navigate`; "WhatsApp Masjid"; "0812-0000-0002"; "Paling cepat untuk pertanyaan singkat.";
       `<a` ke `https://wa.me/6281200000002` dengan `target="_blank"`, `rel="noopener noreferrer"`, berisi "Chat di WhatsApp" dan "tab baru"; `mailto:sekretariat@masjid.example`;
       `<address` berisi alamat; tautan "Petunjuk arah" ke peta (`target`, `rel`, "tab baru"); "Atau kirim pesan lewat situs"; "Untuk pesan panjang atau bila tidak memakai
       WhatsApp."; "Pengurus membalas ke nomor atau email ini."; "2.000 karakter tersisa"; "Pesan disimpan 1 tahun lalu dihapus otomatis."; tidak ada `neutral-`,
       "Kontak dan Lokasi", "Pesan dihapus otomatis sesudah 1 tahun.", "Buka di Google Maps"; urutan HTML: "WhatsApp Masjid" < "Email" < "Petunjuk arah" < "Atau kirim pesan".
     - `test_tanpa_wa_dan_email`: profil hanya alamat bawaan → tidak ada "WhatsApp Masjid", `wa.me`, `mailto:`; alamat tampil; judul form "Atau kirim pesan lewat situs".
     - `test_tanpa_data_kontak`: `Setting::put('profil', ['alamat' => ''])` (`ProfilMasjid::ambil` menormalisasi `''` menjadi null) → ada `kontak-tanpa-saluran`,
       judul "Kirim pesan", pembuka "Pengurus akan membalas ke WhatsApp atau email yang Anda tulis.", tidak ada `kontak-saluran`.
     - `test_isian_kontak_dan_hitungan`: input `name="kontak"` memuat `autocorrect="off"`, `autocapitalize="none"`, `spellcheck="false"`; textarea memuat `x-ref="pesan"`,
       `rows="5"`, `maxlength="2000"`, `aria-describedby` yang menunjuk id elemen hitungan.
  2. Implementasi markup dan CSS.
  3. Sesuaikan `KontakTest` sesuai Aturan repo (sebut berkas:baris di log).
  4. Jalankan di VM; harus LULUS.
- **Kriteria selesai:** `KontakHalamanTest`, `KontakTest`, `PrivasiTest`, `ProfilHalamanTest`, `PublicPagesTest` lulus; `git grep -n "neutral-\|kolom-isian" resources/views/pages/kontak.blade.php` kosong.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "KontakHalamanTest|KontakTest|PrivasiTest|ProfilHalamanTest|PublicPagesTest"`
- **Di luar cakupan:** halaman lain, panel Filament, `App\Support\Kontak`, seeder, `DESIGN.md`.

### Task 3: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh + Pint).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed/skipped dicatat di log.

## Log eksekusi

- Task 1: SELESAI | commit 9331459 (tes 44ee48a) | `sh scripts/vm-test.sh --filter "ProfilMasjidTest|KontakHalamanTest|KontakTest"` → Tests: 31 passed (731 assertions); `git grep -n "pesanStatus" resources/views/pages/kontak.blade.php` kosong | merah dulu: `Call to undefined method App\Support\ProfilMasjid::nomorWaTampil()` & `Failed asserting that null matches expected true.` (`terkirim`) | penyesuaian teks status lama: `tests/Feature/KontakTest.php:314,338-339,355-356,857-858,871-872`
- Task 2: SELESAI | commit dde4c71 (tes e3d8002) | `sh scripts/vm-test.sh --filter "KontakHalamanTest|KontakTest|PrivasiTest|ProfilHalamanTest|PublicPagesTest"` → Tests: 49 passed (924 assertions); `git grep -n -e "neutral-" -e "kolom-isian" resources/views/pages/kontak.blade.php` kosong | merah dulu: `To contain: 0812-0000-0002`, `To contain: Atau kirim pesan lewat situs`, `To contain: kontak-tanpa-saluran`, `input name="kontak"` tidak memuat `autocorrect="off"` | penyesuaian perilaku diubah: `tests/Feature/KontakTest.php:257,261,270,289,294,298,401-409,420-421,433-434,450-453,826`
- R1: SELESAI | commit 01a4b66 | `sh scripts/vm-test.sh --filter "KontakHalamanTest|KontakTest|PrivasiTest|ProfilHalamanTest|PublicPagesTest"` → Tests: 49 passed (924 assertions) | menambahkan `font-variant-numeric: tabular-nums;` tepat sesudah `font:` di `.kontak-wa-nomor` (`resources/css/app.css:4779-4780`); diverifikasi di VM pada SHA `01a4b66` (cocok lokal)
- Task 3: SELESAI | commit 368a29d | `sh scripts/vm-test.sh` → JS: tests 83, pass 83, fail 0, skipped 0; PHP: Tests: 1073 passed (15084 assertions), 0 failed, 0 skipped (Duration: 89.21s); Pint: PASS 345 files | verifikasi suite penuh pada HEAD `368a29d` (cocok dengan SHA VM); tidak ada perubahan kode

## Review

- R1 (Penting): Aturan `.kontak-wa-nomor` (`resources/css/app.css:4777-4781`) memakai shorthand `font: 800 1.75rem / 1.15 var(--font-judul);` di luar `@layer` tanpa menulis `font-variant-numeric: tabular-nums;` sesudahnya. Sesuai spesifikasi CSS, shorthand `font` mereset `font-variant-numeric` ke `normal` dan aturan tanpa `@layer` mengalahkan `@layer base { .angka { font-variant-numeric: tabular-nums; } }` (`resources/css/app.css:161-163`), seperti sudah dicatat pada `resources/css/app.css:1675` dan diterapkan pada prototipe `.impeccable/mocks/decision/kontak-v2.html:70`. Akibatnya nomor WA pada `<p class="kontak-wa-nomor angka">` (`resources/views/pages/kontak.blade.php:162`) tidak tampil dengan `tabular-nums`, melanggar aturan desain yang mengikat ("nomor WA memakai kelas `angka` (Schibsted, `tabular-nums`)") → tambahkan `font-variant-numeric: tabular-nums;` tepat sesudah deklarasi `font:` di `.kontak-wa-nomor` (`resources/css/app.css:4779`) | status: terbuka

  Status: selesai (`01a4b66`, direview AG approve).
- Dibiarkan (Kecil, review standar/spek Claude): panel terkirim dan kotak "Dikirim atas nama" berlatar isian, kartu WA sudut 16px (disetujui pemilik lewat prototipe v2;
  pengecualian dicatat di `DESIGN.md`); rumus `--pita` disalin dari `.sedekah` (calon token bersama); `font-size: max(1rem, 1.05rem)` = `1.05rem`; dua
  `assertStringNotContainsString('border-neutral-300', …)` di `KontakTest` kini selalu benar; gaya isian `.kontak-isian` berdampingan dengan `.kolom-isian` lama (perlu satu
  pola saat form Dasbor diubah); tautan peta hanya tampil bila alamat ada (alamat selalu terisi dari config bawaan); hitungan karakter sesudah galat dicek di deploy uji.

## Hasil

- Review spec E24 tanpa temuan kurang; review standar 2 butir DESIGN.md (pengecualian yang disetujui, dicatat Claude); review keamanan tanpa temuan (semua keluaran `{{ }}`,
  wa.me hanya digit, peta lewat `tautanPetaSah`, `$terkirim`/`tulisLagi` tanpa efek simpan, jebakan bot dan batas laju tidak berubah).
- Suite penuh VM pada `4a60246` (dijalankan ulang Claude, SHA cocok): PHP 1073 passed (15084 assertions), Pint PASS 345 berkas; JS 83/83 (run AG).
- Deploy uji `918d0b3` (2026-12-07), image `mbp-website:pre-kontak` (= `2506181`), tanpa migrasi; dicek di Camoufox: hitungan karakter tetap sesudah galat, isi
  pesan tidak hilang, fokus ke Nama, `field-sizing` aktif. Data deploy uji hanya alamat bawaan (kartu WA/email belum tampil).

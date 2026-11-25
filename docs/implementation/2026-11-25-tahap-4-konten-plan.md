# Tahap 4: Konten + Struktur Organisasi + impor Jamaah — rencana

- **Branch:** `tahap-4-konten` (dibuat Claude dari `main` `e520872`)
- **Status:** Task 1–10 selesai (head `c1209e9`); Task 11–13 dan R1–R6 selesai (head `49dc939`, VM: 586 lulus, 6940 asersi, Pint 233 berkas)
- **Keputusan sumber:** grilling tahap 4 (pemilik, 2026-11-25; ringkasan di bawah), spec
  `docs/superpowers/specs/2026-11-23-rilis-1-design.md` modul 5 dan 7, `CONTEXT.md` (bagian Konten, Orang dan peran).
  Bila spec berbeda dari ringkasan ini, ringkasan ini yang berlaku.

## Konteks untuk AG

Tahap ini menambah isi website: **Kegiatan** (acara sekali atau rutin; kajian adalah salah satu jenisnya), **Kabar**
(tulisan, dari pengumuman singkat sampai artikel), **Galeri** otomatis, profil masjid, kontak, **Struktur Organisasi**,
kebijakan privasi, dan impor Jamaah dari CSV. Pengurus mengeluh bila menu terlalu banyak, jadi hanya ada dua menu isi:
Kegiatan dan Kabar. Kegiatan mengumumkan dirinya sendiri di beranda.

Baca dulu: `CONTEXT.md`, `app/Filament/Resources/Kampanye/` (pola resource + unggah gambar), `app/Policies/KampanyePolicy.php`,
`app/Http/Controllers/DonasiController.php` (pola menyajikan gambar dari disk privat), `app/Models/Setting.php`,
`app/Filament/Pages/PengaturanJadwalSholat.php` (pola halaman pengaturan), `app/Support/JadwalSholat.php`,
`resources/views/layouts/app.blade.php`, `resources/views/pages/⚡beranda.blade.php`, `resources/views/pages/⚡donasi.blade.php`,
`tests/Feature/JamaahResourceTest.php`, `tests/Feature/DonasiPublikTest.php`, `DESIGN.md`.

Aturan:

- **Satu perintah shell per panggilan alat**, tanpa `;`, `&&`, atau `|` (kecuali di dalam string `ssh vmtest`). Mulai
  dengan `git branch --show-current`, lalu `git status` di panggilan terpisah. `git branch -a` tidak diizinkan. Satu perintah
  yang ditolak menghentikan seluruh run.
- Commit conventional commits tanpa atribusi AI; tanpa push. Tes ditulis dulu, gagal, lalu lulus, di VM.
- Tanpa paket Composer/npm baru. `symfony/html-sanitizer` sudah terpasang lewat Filament dan boleh dipakai.
- Teks pengguna bahasa Indonesia, istilah persis `CONTEXT.md`. Hari ketujuh ditulis `Ahad`, bukan Minggu.
- Panel = Filament 5 (`/filamentphp/filament/v5.1.1` di context7, dipanggil langsung sebagai alat MCP; jangan membaca berkas
  di `~/.gemini/antigravity-cli/`). Halaman publik = Livewire 4 page component (`Route::livewire`,
  `resources/views/pages/⚡<nama>.blade.php`).
- Unggahan di disk `local` (privat), nama acak, disajikan lewat route. `FileUpload` selalu `->preventFilePathTampering()`.
- Query jalan di MariaDB 11.8. Otorisasi lewat policy dan `Gate`, bukan hanya `visible()`. Galat domain:
  `App\Exceptions\KontenException extends \DomainException` (baru, Task 2), ditangkap layar sebagai `\DomainException`.
- HTML dari pengurus hanya ditampilkan sesudah `HtmlBersih` (Task 3). `{!! !!}` selain itu hanya untuk konstanta.
- Tautan keluar: `target="_blank" rel="noopener noreferrer"` dan teks yang menyebut tab baru (`sr-only` boleh).
- Tampilan: `DESIGN.md` (token `neutral-*`, `white`, `grafit`, `emas`; judul bagian memakai penanda lengkung; tanpa kartu
  dan bayangan; emas bukan teks di latar terang; gerakan dibungkus `prefers-reduced-motion`). Tanpa hex baru selain yang
  sudah dipakai view lama. Harus utuh di lebar 320 px. `modern-web-guidance` **dilewati** (review UI oleh Claude). Task UI
  membaca `C:\Users\Kevin Kresna\.gemini\config\skills\better-accessibility\SKILL.md`.
- Tes: PHPUnit, `RefreshDatabase`, `Storage::fake('local')`, Filament lewat `Livewire::actingAs(...)->test(...)`,
  `Carbon::setTestNow(...)`; zona `Asia/Jakarta`. Tanpa nama, nomor, atau email orang asli.
- Hanya berkas yang disebut task yang diubah; temuan lain ditulis di log. Tes lama boleh diubah hanya bila ekspektasinya
  bertentangan dengan rencana ini.

## Keputusan grilling (ringkas)

| Hal | Keputusan |
|---|---|
| Menu isi panel | Dua: Kegiatan dan Kabar. Tulis: Sekretariat dan Publikasi. Lihat: Pimpinan. |
| Kegiatan | Jenis Kajian / Sosial / Peringatan Hari Besar / Lainnya; pemateri dan tema hanya untuk Kajian. Waktu diatur seperti alarm: jam atau ba'da sholat; Sekali (tanggal) atau Rutin (hari, boleh beberapa; setiap pekan atau pekan ke-n; sampai tanggal opsional). Kalimat hasilnya tampil di form. Tidak ada pola "tiap tanggal". |
| Libur | Satu tanggal Kegiatan rutin ditandai Libur, alasan opsional; tetap tampil sebagai Libur; jadwal berikutnya normal. |
| Kabar | Judul + isi (editor: tebal, miring, judul bagian, daftar, kutipan, tautan). Opsional "Tampilkan di beranda sampai". |
| Gambar | Satu gambar per Kegiatan/Kabar (poster atau foto), diperkecil ≤ 1600 px, asli tidak disimpan. Satu tautan album opsional, hanya Google Photos atau Google Drive. |
| Galeri | Otomatis dari Kegiatan/Kabar tampil yang punya tautan album; gambarnya jadi sampul; album dibuka di tab baru. |
| Beranda | Sesudah jadwal sholat: Kegiatan terdekat (maks. 5, 14 hari, termasuk Libur) dan Kabar (maks. 3, yang disematkan dulu lalu terbaru). Bagian kosong tidak tampil. |
| Menu publik | Tambah Kegiatan dan Kabar. Galeri dari halaman Kegiatan; Struktur Organisasi dan Kontak dari halaman Profil; Kebijakan Privasi di kaki halaman. |
| Hapus | Kegiatan/Kabar bisa disembunyikan atau dihapus permanen (gambar ikut terhapus). Kegiatan lewat tetap sebagai arsip. |
| Profil | Diisi Sekretariat; bagian kosong tidak tampil; peta berupa tautan Google Maps; tanpa teks karangan. |
| Kontak | Form → panel Sekretariat; jebakan bot + batas kirim, tanpa captcha. Pesan terhapus otomatis sesudah 1 tahun. Tombol WhatsApp hanya bila nomor resmi diisi. |
| Struktur Organisasi | Nama + Jabatan per Unit, tanpa foto, satu periode; kursi kosong tidak tampil. Diisi Sekretariat. |
| Kebijakan Privasi | Draf di Task 10, teks akhir diperiksa pemilik (**Butuh pemilik**, sesudah deploy uji). |
| Impor Jamaah | CSV dengan pratinjau: siap, salah, mungkin sama. Yang mungkin sama tidak digabung otomatis. |

## Review Focus

1. Isi Kabar/Profil berisi `<script>`, `onerror=`, `javascript:`, `<iframe>`, atau `style=` tidak pernah sampai ke halaman
   publik, juga bila ditulis langsung ke database (dibersihkan saat tampil).
2. Pekan ke-5, pergantian tahun, tanggal mulai di tengah bulan, dan Kegiatan yang jamnya sudah lewat hari ini.
3. Gambar rusak, terlalu besar (piksel), atau bukan gambar → pesan galat, bukan 500; foto berorientasi EXIF tampil tegak; data
   lokasi (EXIF) hilang.
4. Kegiatan/Kabar tersembunyi tidak bisa dibuka lewat URL, gambarnya juga tidak, dan tidak muncul di beranda/Galeri.
5. Impor CSV dari Excel Indonesia: pemisah `;`, BOM, Windows-1252, nol depan WA hilang (`812…`), notasi `6.28E+11` ditolak,
   baris dobel di dalam berkas yang sama.
6. Jamaah biasa, Bendahara, dan Data Jamaah tidak bisa membuka atau memanggil aksi konten; Publikasi tidak bisa mengubah
   profil, struktur, atau membaca pesan kontak.

## Task

### Task 1: Skema, model, dan policy Kegiatan + Kabar

- **Tujuan:** tabel, model, enum, policy, dan factory konten ada.
- **Berkas (baru):** `database/migrations/2026_11_25_000005_create_konten_tables.php`, `app/Enums/JenisKegiatan.php`,
  `app/Models/{Kegiatan,KegiatanLibur,Kabar}.php`, `app/Models/Concerns/PunyaGambar.php`,
  `app/Policies/{KegiatanPolicy,KabarPolicy}.php`, `database/factories/{KegiatanFactory,KabarFactory}.php`,
  `tests/Feature/KontenSkemaTest.php`
- **Interfaces:**
  - `JenisKegiatan` string: `Kajian='kajian'`, `Sosial='sosial'`, `HariBesar='hari_besar'` (`Peringatan Hari Besar`),
    `Lainnya='lainnya'`; `label()`.
  - `kegiatan`: `judul` string(120), `slug` string(150) unik, `jenis`, `pemateri` string(100) null, `tema` string(150) null,
    `tempat` string(120) null, `keterangan` text null, `rutin` bool, `mulai` date (tanggal acara bila Sekali; mulai berlaku bila
    rutin), `sampai` date null, `hari` json null (ISO 1 = Senin … 7 = Ahad), `pekan` json null (1–5; null = setiap pekan),
    `jam` string(5) null (`HH:MM`), `badal` string(10) null (`subuh`, `dzuhur`, `ashar`, `maghrib`, `isya`), `gambar` string null,
    `tautan_album` string(255) null, `tampil` bool default true, timestamps, indeks (`tampil`, `rutin`, `mulai`).
  - `kegiatan_libur`: `kegiatan_id` (cascade), `tanggal` date, `alasan` string(150) null, timestamps, unik (`kegiatan_id`, `tanggal`).
  - `kabar`: `judul` string(150), `slug` string(180) unik, `isi` longText, `gambar` null, `tautan_album` null,
    `sematkan_sampai` date null, `tampil` bool default true, timestamps.
  - Tabel lain tahap ini dibuat di task masing-masing. Model memakai `#[Fillable]`, cast, dan scope `tampil()` seperti `Kampanye`.
  - `slug` dibuat saat `creating` dari judul (`Str::slug`, kosong → `kegiatan`/`kabar`), bentrok → akhiran `-2`, `-3`; tidak
    berubah saat judul diubah.
  - `PunyaGambar`: saat `gambar` diganti/dikosongkan atau baris dihapus, berkas lama dihapus dari disk `local` sesudah commit.
    `urlGambar(): ?string` memakai route di Task 3 + `?v=` 8 huruf pertama md5 path.
  - Policy keduanya: `viewAny`/`view` Sekretariat, Publikasi, Pimpinan; `create`/`update`/`delete` Sekretariat, Publikasi;
    `deleteAny` false.
- **Langkah:** tes `test_slug_unik_dan_tetap`, `test_gambar_lama_terhapus_saat_diganti_dan_dihapus`, `test_policy_konten` (tiap
  Peran), `test_libur_unik_per_tanggal` gagal dulu → implementasi → lulus.
- **Kriteria selesai:** `KontenSkemaTest` dan suite penuh lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh`

### Task 2: Jadwal Kegiatan

- **Tujuan:** satu kelas yang menjawab "kapan Kegiatan ini diadakan".
- **Berkas (baru):** `app/Support/JadwalKegiatan.php`, `app/Support/JadwalItem.php`, `app/Exceptions/KontenException.php`,
  `tests/Feature/JadwalKegiatanTest.php`
- **Interfaces:**
  - `JadwalItem` readonly: `Kegiatan $kegiatan`, `CarbonImmutable $mulai` (tanggal + jam; ba'da = jam sholat tanggal itu),
    `?KegiatanLibur $libur`.
  - `JadwalKegiatan::tanggalAntara(Kegiatan, CarbonImmutable $dari, CarbonImmutable $sampai): array<int, CarbonImmutable>`
    (inklusif). Sekali → `mulai` bila dalam rentang. Rutin → hari cocok, `mulai` ≤ tanggal ≤ `sampai`, dan bila `pekan` diisi,
    `ceil(tanggal/7)` termasuk di dalamnya (kemunculan ke-n hari itu di bulannya).
  - `terdekat(int $hari = 14, int $maks = 5): Collection<int, JadwalItem>`: Kegiatan `tampil`, dari hari ini, urut waktu, yang
    `mulai` + 2 jam sudah lewat dibuang, Libur ikut. Tanpa N+1 (libur dimuat sekali; `JadwalSholat::hari` sekali per tanggal).
  - `berikutnya(Kegiatan): ?JadwalItem`: jadwal berikutnya yang tidak Libur, mencari sampai 366 hari.
  - `sudahLewat(Kegiatan): bool`: tidak ada jadwal lagi (Sekali lewat, atau rutin yang `sampai`-nya lewat).
  - `kalimat(Kegiatan): string`, contoh persis: `Setiap Ahad ba'da Subuh`; `Setiap Senin dan Kamis pukul 05.30`;
    `Setiap Senin, Rabu, dan Jumat pukul 19.30`; `Setiap hari ba'da Isya` (ketujuh hari); `Ahad pekan ke-2 dan ke-4 ba'da Subuh`;
    `Sabtu, 12 Desember 2026 pukul 05.30`; dengan `sampai`: `Setiap Ahad ba'da Subuh sampai 31 Januari 2027`.
    Menerima Kegiatan yang belum disimpan (untuk pratinjau form); data belum lengkap → string kosong.
  - `liburkan(Kegiatan, CarbonImmutable $tanggal, ?string $alasan, User $oleh): KegiatanLibur` dan
    `batalLibur(Kegiatan, CarbonImmutable $tanggal, User $oleh): void`: `Gate::forUser($oleh)->authorize('update', ...)`,
    transaksi. Galat `KontenException`: bukan rutin `Hanya Kegiatan rutin yang bisa diliburkan.`; bukan tanggalnya
    `Kegiatan ini tidak diadakan pada tanggal itu.`; tanggal lewat `Tanggal sudah lewat.`; sudah libur
    `Tanggal itu sudah ditandai Libur.`
- **Langkah:** tes `test_sekali`, `test_rutin_beberapa_hari`, `test_pekan_ke_n_termasuk_pekan_lima`, `test_mulai_dan_sampai`,
  `test_lintas_tahun`, `test_jam_lewat_hari_ini_dibuang_sesudah_dua_jam`, `test_badal_memakai_jadwal_sholat`,
  `test_terdekat_urut_dan_maks`, `test_tersembunyi_tidak_muncul`, `test_libur_tampil_dan_berikutnya_melewati_libur`,
  `test_liburkan_ditolak` (empat pesan), `test_liburkan_hanya_peran_konten`, `test_kalimat` (semua contoh),
  `test_terdekat_jumlah_query_tetap` gagal dulu → implementasi → lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter JadwalKegiatanTest`

### Task 3: Gambar, HTML bersih, tautan album, dan batas unggah

- **Tujuan:** alat bersama untuk panel dan halaman konten.
- **Berkas:** `app/Support/Gambar.php`, `app/Support/HtmlBersih.php`, `app/Rules/TautanAlbum.php`,
  `app/Http/Controllers/KontenController.php` (baru), `routes/web.php`, `Dockerfile`, `docker/php.ini` (baru),
  `tests/Feature/{GambarTest,KontenGambarRouteTest}.php`, `tests/Unit/{HtmlBersihTest,TautanAlbumTest}.php`
- **Interfaces:**
  - `Gambar::simpan(UploadedFile $berkas, string $direktori): string`: menerima JPEG/PNG/WebP asli (periksa isi dengan
    `getimagesize`, bukan ekstensi), ≤ 24 megapiksel; putar sesuai EXIF; sisi terpanjang ≤ 1600 px tanpa memperbesar; simpan ulang
    sebagai WebP kualitas 80 (transparansi terjaga) di disk `local` `<direktori>/<40 huruf acak>.webp`; kembalikan path. Galat
    `KontenException`: `Berkas bukan gambar JPG, PNG, atau WebP yang bisa dibaca.` / `Gambar terlalu besar. Paling besar 24 megapiksel.`
    Memakai GD bawaan. Memori GD dibebaskan; galat GD tidak menjadi 500.
  - `HtmlBersih::dari(?string $html): string`: Symfony HtmlSanitizer; hanya `p, br, h2, h3, strong, b, em, i, u, s, ul, ol, li,
    blockquote, a[href]`; skema `https`, `http`, `mailto`, `tel`; tautan relatif dibuang; `a` diberi `rel="noopener noreferrer"`
    dan `target="_blank"`; atribut lain hilang; `maxInputLength` 200000. `HtmlBersih::kosong(?string): bool` (tanpa teks).
  - `TautanAlbum` (ValidationRule): `https`, host persis `photos.app.goo.gl`, `photos.google.com`, atau `drive.google.com`, tanpa
    userinfo/port; pesan `Tautan album harus dari Google Photos atau Google Drive.`
  - Route `kegiatan.gambar` = `GET /kegiatan/{kegiatan:slug}/gambar`, `kabar.gambar` = `GET /kabar/{kabar:slug}/gambar`:
    404 bila tidak `tampil` atau path tidak valid (pola `DonasiController`); `nosniff`, `Cache-Control: public, max-age=3600`.
  - `docker/php.ini`: `upload_max_filesize=12M`, `post_max_size=16M`, `memory_limit=256M`; disalin ke `$PHP_INI_DIR/conf.d/` di
    tahap `base` (sekarang bawaan 2M/8M/128M sehingga bukti transfer > 2 MB gagal di deploy uji).
- **Langkah:** tes untuk tiap aturan (termasuk gambar 3000×2000 → 1600×1067, EXIF orientasi 6, PNG transparan, berkas teks
  bernama `.jpg`, XSS Review Focus 1, host mirip `photos.google.com.evil.test`, `javascript:`) dan satu tes
  `ini_get('upload_max_filesize') === '12M'` gagal dulu → implementasi → lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "GambarTest|KontenGambarRouteTest|HtmlBersihTest|TautanAlbumTest"`

### Task 4: Panel Kegiatan

- **Tujuan:** pengurus mengisi Kegiatan seperti menyetel alarm.
- **Berkas (baru):** `app/Filament/Resources/Kegiatan/` (Resource, Schemas, Tables, Pages List/Create/Edit),
  `app/Filament/Support/IsianGambar.php`, `tests/Feature/KegiatanResourceTest.php`
- **Interfaces:**
  - Grup navigasi `Konten`, label `Kegiatan`, slug `kegiatan`.
  - `IsianGambar::buat(string $direktori): FileUpload` dipakai juga oleh Kabar: label `Gambar (poster atau foto)`, JPG/PNG/WebP,
    maks. 10 MB, disk `local`, privat, `preventFilePathTampering()`, `automaticallyResizeImagesMode('contain')` ke 1600×1600 tanpa
    memperbesar (periksa context7), `saveUploadedFileUsing` → `Gambar::simpan`; galat menjadi pesan validasi.
  - Form: judul, jenis; pemateri + tema hanya tampil untuk Kajian (disimpan null selain itu); tempat (placeholder
    `Masjid Bukit Palma`); **Waktu**: pilihan `Jam` / `Ba'da sholat` → `TimePicker` atau Select lima waktu; **Ulangi**: `Sekali` /
    `Rutin`; Sekali → tanggal; Rutin → `ToggleButtons` hari Sen Sel Rab Kam Jum Sab Ahd (boleh lebih dari satu, wajib ≥ 1),
    `Setiap pekan` / `Pekan ke` (1–5, wajib ≥ 1), mulai berlaku (bawaan hari ini), sampai (opsional, ≥ mulai); pratinjau
    `JadwalKegiatan::kalimat` + `Berikutnya: …` yang ikut berubah; keterangan (teks polos ≤ 2000); gambar; tautan album
    (bantuan: `Pakai akun Google masjid. Siapa pun yang punya tautan bisa melihat semua foto di album.`); tampil. Kolom yang tidak
    berlaku disimpan null; validasi yang sama di server, bukan hanya tampilan.
  - Tabel: judul, jenis, kalimat jadwal, berikutnya, tampil; filter `Akan datang` (bawaan) / `Sudah lewat` dan jenis; aksi
    `Liburkan tanggal` (pilih dari 8 jadwal berikutnya + alasan) dan `Batalkan Libur` (hanya bila ada Libur mendatang); hapus
    dengan konfirmasi `Kegiatan dan gambarnya dihapus permanen.`
- **Langkah:** tes buat Sekali, buat Rutin beberapa hari, pekan ke-n, jam vs ba'da saling mengosongkan, hari kosong ditolak, pemateri
  hilang bila bukan Kajian, tautan album salah ditolak, gambar tersimpan WebP, Liburkan/Batalkan lewat aksi, Pimpinan hanya
  melihat, Peran lain 403 gagal dulu → implementasi → lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter KegiatanResourceTest`

### Task 5: Panel Kabar

- **Tujuan:** pengurus menulis Kabar.
- **Berkas (baru):** `app/Filament/Resources/Kabar/`, `tests/Feature/KabarResourceTest.php`
- **Interfaces:** grup `Konten`, label `Kabar`. Form: judul; isi `RichEditor` (tombol bold, italic, h2, h3, bulletList, orderedList,
  blockquote, link, undo, redo; tanpa unggah berkas), wajib tidak `HtmlBersih::kosong`, disimpan sesudah `HtmlBersih::dari`;
  `IsianGambar::buat('kabar')`; tautan album; `Tampilkan di beranda sampai` (tanggal ≥ hari ini saat diisi/diubah, opsional);
  tampil. Tabel: judul, dibuat, disematkan sampai, tampil; hapus dengan konfirmasi.
- **Langkah:** tes buat/ubah, isi kosong (`<p></p>`) ditolak, `<script>` terbuang saat simpan, akses Peran, hapus menghapus gambar
  gagal dulu → implementasi → lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter KabarResourceTest`

### Task 6: Halaman Kegiatan, Kabar, dan Galeri

- **Tujuan:** publik membaca konten.
- **Berkas:** `resources/views/pages/⚡{kegiatan,kegiatan-detail,kabar,kabar-detail,galeri}.blade.php` (baru), `routes/web.php`,
  `resources/css/app.css` (gaya isi tulisan saja), `tests/Feature/KontenPublikTest.php`
- **Interfaces:**
  - `/kegiatan` (`kegiatan`): bagian `Akan datang` (jadwal 30 hari dari `JadwalKegiatan::terdekat(30, 50)`, dikelompokkan per
    tanggal `Ahad, 29 November 2026`, jam `05.30` atau `ba'da Subuh`, Libur + alasan), bagian `Kegiatan rutin` (kalimat), bagian
    `Sudah lewat` (Sekali, terbaru dulu, 12 per halaman); tautan `Galeri`. `/kegiatan/{slug}` (`kegiatan.detail`): semua isian,
    kalimat, 5 jadwal berikutnya bila rutin, gambar (`alt` = judul), tautan album.
  - `/kabar` (`kabar`): terbaru dulu, 10 per halaman, judul + tanggal + cuplikan 160 huruf tanpa HTML. `/kabar/{slug}`
    (`kabar.detail`): `HtmlBersih::dari($isi)`.
  - `/galeri` (`galeri`): Kegiatan + Kabar `tampil` dengan `tautan_album`, terbaru dulu, maks. 60; sampul = gambar, tanpa gambar =
    judul saja. Kosong → `Belum ada foto.`
  - Judul halaman memakai judul konten; `<img>` punya `width`/`height` atau `aspect-ratio`, `loading="lazy"`; tersembunyi → 404.
  - Keterangan teks polos tampil dengan baris baru (`nl2br(e(...))` atau `whitespace-pre-line`).
- **Langkah:** tes tiap halaman, 404 tersembunyi, Libur tampil, XSS di isi yang ditulis langsung ke DB, paginasi, keadaan kosong,
  tautan album `rel` gagal dulu → implementasi → lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter KontenPublikTest`

### Task 7: Beranda, menu, dan kaki halaman

- **Tujuan:** konten terlihat dari beranda dan menu.
- **Berkas:** `resources/views/pages/⚡beranda.blade.php`, `resources/views/layouts/app.blade.php`, `resources/css/app.css` (menu),
  `app/Models/Kabar.php` (`untukBeranda`), `tests/Feature/{BerandaTest,PublicPagesTest}.php`
- **Interfaces:**
  - Sesudah jadwal sholat, sebelum Kas Masjid: `Kegiatan Terdekat` (`JadwalKegiatan::terdekat()`; hari ini ditulis `Hari ini`, besok
    `Besok`; Libur ditulis jelas) + tautan `Lihat semua kegiatan`; `Kabar` (`Kabar::untukBeranda()`: tampil; yang
    `sematkan_sampai` ≥ hari ini dulu, terbaru dulu, sisanya terbaru; maks. 3) + tautan `Lihat semua kabar`. Kosong → bagian itu
    tidak ada di HTML.
  - Urutan menu: Beranda, Kegiatan, Kabar, Jadwal Sholat, Keuangan, Donasi, Profil, lalu yang ada (Panel, Akun Saya, Keluar/Masuk,
    tema). `aria-current` juga untuk halaman detail. Di ≥ 64rem menu pindah ke baris kedua selebar kop, `flex-wrap`, tanpa
    gulir mendatar di 1024 px untuk tamu maupun pengurus. Di bawah itu tombol Menu tetap.
  - Kaki halaman: tautan Profil, Struktur Organisasi, Kontak, Kebijakan Privasi dengan `Route::has(...)` (route-nya dibuat di
    Task 8–10).
- **Langkah:** tes bagian tampil/tidak, urutan Kabar, batas 5 dan 3, menu dan `aria-current` gagal dulu → implementasi → lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "BerandaTest|PublicPagesTest"`

### Task 8: Profil masjid dari panel

- **Tujuan:** Sekretariat mengubah profil tanpa kode.
- **Berkas:** `app/Support/ProfilMasjid.php`, `app/Filament/Pages/PengaturanProfil.php`,
  `resources/views/filament/pages/pengaturan-profil.blade.php` (baru), `resources/views/pages/⚡profil.blade.php`,
  `resources/views/layouts/app.blade.php` (alamat kaki halaman), `tests/Feature/ProfilMasjidTest.php`, `tests/Feature/PublicPagesTest.php`
- **Interfaces:**
  - `ProfilMasjid::ambil(): array{alamat, tahun_berdiri, luas_tanah_m2, luas_bangunan_m2, status_tanah, sejarah, visi, misi,
    tautan_peta, no_wa, email}`: nilai Setting `profil`, bawaan lima pertama dari `config/masjid.php`, sisanya null.
    `ProfilMasjid::simpan(array $data, User $oleh): void`: hanya Sekretariat (`AuthorizationException`), kunci lain dibuang,
    `sejarah`/`visi`/`misi` lewat `HtmlBersih`, `no_wa` lewat `DataJamaah::normalisasiWa`. `nomorWaMe(): ?string` = digit saja.
  - Halaman panel grup `Konten`, label `Profil Masjid`, hanya Sekretariat (Pimpinan tidak); RichEditor seperti Kabar; `tautan_peta`
    hanya `https` host `maps.app.goo.gl`, `www.google.com`, `google.com` (path diawali `/maps`), atau `goo.gl` (path diawali
    `/maps`); bantuan nomor WA: `Nomor resmi masjid, bukan nomor pribadi pengurus.`
  - `/profil`: bagian kosong tidak tampil; tautan `Buka di Google Maps`, `Struktur Organisasi`, `Kontak` (`Route::has`).
- **Langkah:** tes bawaan config, simpan, XSS, peta salah ditolak, akses Peran, bagian kosong hilang gagal dulu → implementasi → lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "ProfilMasjidTest|PublicPagesTest"`

### Task 9: Kontak dan pesan masuk

- **Tujuan:** jamaah mengirim pesan; Sekretariat membacanya.
- **Berkas:** `database/migrations/2026_11_25_000006_create_pesan_kontak_table.php`, `app/Models/PesanKontak.php`,
  `app/Policies/PesanKontakPolicy.php`, `app/Support/Kontak.php`, `app/Filament/Resources/PesanKontak/`,
  `resources/views/pages/⚡kontak.blade.php` (baru), `routes/web.php`, `routes/console.php`, `tests/Feature/KontakTest.php`
- **Interfaces:**
  - `pesan_kontak`: `nama` string(100), `kontak` string(100), `pesan` text, `dibaca_pada` timestamp null, timestamps. Tanpa alamat IP.
  - `Kontak::kirim(array{nama, kontak, pesan}, string $kunciBatas): PesanKontak`: trim, semua wajib, pesan ≤ 2000; maks. 3 per 10 menit
    per IP dan 30 per jam untuk semua (RateLimiter, kunci IP di-hash); lewat batas → KontenException
    `Terlalu banyak pesan. Coba lagi beberapa menit lagi.`
  - `/kontak` (`kontak`): form nama, `WhatsApp atau email`, pesan; isian jebakan `situs` (tersembunyi dari layar dan pembaca
    layar, `tabindex="-1"`, `autocomplete="off"`); terisi → tampak berhasil tetapi tidak disimpan. Sesudah kirim: status
    `Pesan terkirim. Pengurus akan menghubungi Anda.` diumumkan dan difokus, form kosong. Galat per kolom + ringkasan (pola
    `⚡konfirmasi-donasi`). Catatan di bawah form: `Pesan dihapus otomatis sesudah 1 tahun.` Tombol `WhatsApp Masjid`
    (`https://wa.me/<digit>`), alamat, email, peta dari `ProfilMasjid` bila ada.
  - Panel `Pesan Kontak` grup `Konten`: Sekretariat lihat/hapus, Pimpinan lihat, lainnya 403; tidak bisa dibuat/diubah; membuka pesan
    sebagai Sekretariat mengisi `dibaca_pada`; lencana jumlah belum dibaca; isi pesan tampil sebagai teks polos.
  - `PesanKontak` memakai `Prunable` (> 1 tahun); `Schedule::command('model:prune', ['--model' => PesanKontak::class])->daily()`.
- **Langkah:** tes kirim, wajib isi, terlalu panjang, jebakan, batas per IP, prune, akses Peran, XSS gagal dulu → implementasi → lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter KontakTest`

### Task 10: Struktur Organisasi dan Kebijakan Privasi

- **Tujuan:** susunan Takmir dan kebijakan privasi terbit.
- **Berkas:** `database/migrations/2026_11_25_000007_create_struktur_tables.php`, `app/Models/{Unit,AnggotaUnit}.php`,
  `app/Policies/UnitPolicy.php`, `app/Support/Struktur.php`, `app/Filament/Resources/Unit/`,
  `resources/views/pages/⚡{struktur,privasi}.blade.php` (baru), `routes/web.php`,
  `tests/Feature/{StrukturTest,PrivasiTest}.php`
- **Interfaces:**
  - `unit`: `parent_id` (FK ke `unit`, restrict, null), `nama` string(120), `urutan` smallint default 0, timestamps. `anggota_unit`:
    `unit_id` (cascade), `nama` string(100) null (kursi kosong), `jabatan` string(100), `urutan`, timestamps.
  - Policy: lihat Sekretariat + Pimpinan, tulis Sekretariat. Induk tidak boleh diri sendiri atau turunannya (validasi server,
    `Unit induk tidak boleh dirinya sendiri atau Unit di bawahnya.`). Unit yang punya Unit di bawahnya tidak bisa dihapus
    (`Hapus atau pindahkan Unit di bawahnya dulu.`). Anggota: `Repeater` relasi, bisa diurutkan. Label periode: aksi `Ubah periode`
    di daftar (Setting `struktur.periode`, ≤ 40 huruf, hanya Sekretariat).
  - `Struktur::pohon(): array`: 2 query, urut `urutan` lalu id; anggota tanpa nama dibuang; Unit tanpa anggota bernama dan tanpa
    turunan yang tampil dibuang.
  - `/struktur-organisasi` (`struktur`): judul `Struktur Organisasi` + periode, Unit bertingkat (heading h2/h3/h4 sesuai tingkat,
    paling dalam tetap h4), daftar `Jabatan — Nama`. Kosong → `Susunan pengurus belum diisi.`
  - `/kebijakan-privasi` (`privasi`), teks persis di bawah, tiap bagian `h2`:

    > **Kebijakan Privasi** — Berlaku sejak [tanggal deploy ditulis `25 November 2026`]
    >
    > **Data yang kami simpan.** Saat Anda masuk dengan Google: nama, alamat email, tanda pengenal akun Google, dan foto profil. Dari
    > Data Diri: nama, nomor WhatsApp, jenis kelamin, dan alamat; pengurus dapat mencatat data jamaah yang sama dari catatan masjid. Bila
    > Anda mengirim Konfirmasi Donasi: nominal, tanggal, bukti transfer, dan catatan. Bila Anda mengirim pesan lewat halaman Kontak:
    > nama, kontak, dan isi pesan. Untuk menjaga keamanan sesi masuk, server mencatat alamat IP dan jenis peramban.
    >
    > **Untuk apa.** Mengenali dan menghubungi jamaah, mencocokkan donasi, membalas pesan, dan menyusun laporan masjid. Laporan
    > keuangan yang tampil untuk umum tidak memuat nama donatur.
    >
    > **Siapa yang bisa melihat.** Hanya pengurus yang diberi tugas terkait. Kami tidak menjual atau membagikan data Anda kepada pihak lain.
    > Website ini berjalan di layanan hosting, dan masuk memakai layanan Google.
    >
    > **Berapa lama.** Pesan kontak dihapus otomatis sesudah 1 tahun. Data Diri disimpan selama Anda tercatat sebagai jamaah. Catatan
    > keuangan, termasuk bukti donasi, disimpan sebagai arsip masjid.
    >
    > **Cookie.** Kami hanya memakai cookie yang diperlukan agar Anda tetap masuk dan formulir aman, tanpa iklan dan pelacak. Pilihan
    > tampilan terang atau gelap disimpan di peramban Anda.
    >
    > **Album foto.** Tautan album di Galeri membuka Google Photos atau Google Drive, yang punya kebijakan privasi sendiri. Bila ada foto Anda
    > yang ingin diturunkan, sampaikan lewat halaman Kontak.
    >
    > **Hak Anda.** Anda bisa melihat dan mengubah Data Diri di halaman Akun Saya. Untuk meminta data dihapus, hubungi kami lewat halaman
    > Kontak.

    (`halaman Kontak` dan `Akun Saya` menjadi tautan.)
- **Langkah:** tes siklus induk, hapus ber-anak ditolak, akses Peran, pohon (urutan, kursi kosong, unit kosong), jumlah query, halaman
  kosong, teks privasi dan tautan kaki halaman gagal dulu → implementasi → lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "StrukturTest|PrivasiTest"`

### Task 11: Pembaca CSV Jamaah

- **Tujuan:** berkas CSV menjadi baris bertanda siap / salah / mungkin sama, tanpa menulis apa pun.
- **Berkas (baru):** `app/Support/ImporJamaah.php`, `app/Support/BarisImpor.php`, `tests/Feature/ImporJamaahTest.php`
- **Interfaces:**
  - `BarisImpor` readonly: `int $nomor` (nomor baris di berkas), `string $nama`, `string $alamat`, `?string $noWa`,
    `?JenisKelamin $jenisKelamin`, `string $status` (`siap`/`salah`/`mungkin_sama`), `array $alasan`.
  - `ImporJamaah::baca(string $isi): array<int, BarisImpor>`: UTF-8 dengan/tanpa BOM, selain itu Windows-1252; pemisah `;`, `,`, atau
    tab ditebak dari baris judul; kutip ganda dan baris baru di dalam kutip; baris kosong dilewati. Judul kolom tanpa peduli
    huruf besar/kecil dan spasi/garis bawah: `nama`, `alamat`, `wa`/`no wa`/`nomor wa`/`whatsapp`/`nomor whatsapp`,
    `jenis kelamin`/`jk`; urutan bebas, kolom lain diabaikan. Tanpa kolom nama/alamat → KontenException
    `Kolom "nama" dan "alamat" harus ada di baris pertama.`; > 2000 baris → `Paling banyak 2000 baris sekali impor.`; tanpa data →
    `Berkas tidak berisi data.`
  - Salah: nama/alamat kosong atau terlalu panjang (100/255), WA tidak valid (pesan `normalisasiWa`), jenis kelamin tak dikenal
    (dikenal: `l`, `lk`, `laki-laki`, `laki laki`, `pria`, `p`, `pr`, `perempuan`, `wanita`; kosong boleh). Mungkin sama: WA sama atau nama
    sama (tanpa peduli huruf besar/kecil dan spasi tepi) dengan Jamaah di database atau baris sebelumnya di berkas yang sama;
    alasannya menyebut yang mana (`Nama sama dengan data yang sudah ada`, `Nomor sama dengan baris 4`). Query tetap (tidak per baris).
  - `ImporJamaah::simpan(string $isi, array $nomorDipilih, User $oleh): int`: `Gate` `create` Jamaah; `baca` ulang; hanya baris dipilih
    yang statusnya bukan `salah`; satu transaksi; mengembalikan jumlah.
  - `ImporJamaah::contoh(): string`: CSV ber-BOM, pemisah `;`, judul `nama;alamat;wa;jenis kelamin` dan dua baris contoh palsu.
- **Langkah:** tes tiap aturan dan Review Focus 5 gagal dulu → implementasi → lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter ImporJamaahTest`

### Task 12: Halaman impor Jamaah di panel

- **Tujuan:** pengurus Data Jamaah mengimpor dengan pratinjau.
- **Berkas:** `app/Filament/Resources/Jamaah/Pages/ImporJamaahPage.php`, `resources/views/filament/pages/impor-jamaah.blade.php` (baru),
  `app/Filament/Resources/Jamaah/JamaahResource.php`, `app/Filament/Resources/Jamaah/Pages/ListJamaah.php`,
  `tests/Feature/ImporJamaahPageTest.php`
- **Interfaces:** aksi `Impor CSV` di daftar Jamaah → halaman `/panel/jamaah/impor`, hanya Peran Data Jamaah (Pimpinan 403). Langkah:
  unduh contoh; unggah `.csv` (≤ 1 MB, `storeFiles(false)`); tombol `Periksa` menampilkan jumlah per status dan tabel (nomor baris,
  nama, alamat, WA, jenis kelamin, status, alasan, kotak pilih): Siap terpilih, Mungkin sama tidak terpilih, Salah tidak bisa dipilih;
  tombol `Impor N jamaah` → `ImporJamaah::simpan` dari berkas sementara (dibaca ulang di server), notifikasi
  `N jamaah ditambahkan.`, kembali ke daftar. Kotak pilih punya label yang menyebut nama. Bantuan: `Di Excel: Simpan Sebagai → CSV.`
  Isi berkas tidak disimpan permanen dan tidak ditulis ke log.
- **Langkah:** tes akses, periksa, pilihan bawaan, impor, baris salah yang dipalsukan terpilih tetap ditolak, berkas bukan CSV, galat
  KontenException tampil gagal dulu → implementasi → lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "ImporJamaahPageTest|JamaahResourceTest"`

### Task 13: Data contoh dan suite penuh

- **Berkas:** `database/seeders/KontenContohSeeder.php`, `tests/Feature/KontenContohSeederTest.php` (baru)
- **Interfaces:** menolak jalan bila sudah ada Kegiatan atau Kabar. Isi berjudul `(Contoh) …`: 2 Kegiatan rutin (satu `Ahad pekan ke-2 dan
  ke-4 ba'da Subuh`, satu `Setiap Jumat ba'da Maghrib` dengan satu Libur), 1 Sekali 7 hari lagi, 1 Sekali lewat, 2 Kabar (satu
  disematkan 7 hari), 3 Unit bertingkat dengan `Nama Contoh 1` dst., periode `Contoh`. Tanpa gambar dan tautan album.
- **Verifikasi (VM):** `sh scripts/vm-test.sh` (0 failed, Pint bersih).

## Di luar tahap (dicatat)

Hapus akun sendiri (permintaan lewat Kontak), akun tertaut di anggota Struktur, hari pasaran, notifikasi email/WA untuk pesan
kontak, cron `schedule:run` di Hostinger (**Butuh pemilik**, go-live), batas unggah Hostinger (dicek saat go-live).

## Log eksekusi

- Task 1: BLOCKED | Bolehkah `tests/Feature/MigrasiAlamatJamaahTest.php` diubah agar rollback menarget migrasi `000004` (bukan `--step=1` yang kini me-rollback `2026_11_25_000005_create_konten_tables.php`) supaya kriteria selesai suite penuh lulus? (Merah dulu di commit `49126e1`: `Class "App\Models\Kegiatan" not found`; di commit `4364199`: `KontenSkemaTest` lulus `Tests: 5 passed (170 assertions)` dan total `Tests: 2 failed, 424 passed` di `sh scripts/vm-test.sh` sebelum Pint).
- Jawaban Claude untuk Task 1 BLOCKED: ya. `tests/Feature/MigrasiAlamatJamaahTest.php` boleh diubah: ganti `migrate:rollback --step=1` / `migrate` dengan memuat berkas migrasi `000004` (`require database_path(...)`) lalu memanggil `down()` / `up()` langsung, sehingga tidak bergantung pada migrasi sesudahnya. Asersi lain tetap, dan skema akhir tes harus utuh seperti semula. Task 1 tinggal itu + suite penuh + Pint.
- Di luar cakupan terlihat: tests/Feature/MigrasiAlamatJamaahTest.php:18,153 memakai `migrate:rollback --step=1` sehingga gagal bila ada migrasi sesudah `000004` (tidak disentuh)
- Task 1: SELESAI | commit 5c2e968 | `sh scripts/vm-test.sh` → Tests: 426 passed (4161 assertions), Pint PASS (172 files) | merah dulu di 49126e1: Class "App\Models\Kegiatan" not found; implementasi di 4364199; MigrasiAlamatJamaahTest di 5c2e968
- Task 2: SELESAI | commit dfd3056 | `sh scripts/vm-test.sh --filter JadwalKegiatanTest` → Tests: 14 passed (89 assertions); `sh scripts/vm-test.sh` → Tests: 440 passed (4250 assertions), Pint PASS (176 files) | merah dulu di e41117d: Class "App\Support\JadwalKegiatan" not found; implementasi di 851896b; perbaikan ekspektasi tes di dfd3056
- Task 3: SELESAI | commit 3f8bbf8 | `sh scripts/vm-test.sh --filter "GambarTest|KontenGambarRouteTest|HtmlBersihTest|TautanAlbumTest"` → Tests: 52 passed (175 assertions); `sh scripts/vm-test.sh` → Tests: 492 passed (4425 assertions), Pint PASS (184 files) | merah dulu di 198ad8c: Class "App\Support\HtmlBersih" not found, Class "App\Rules\TautanAlbum" not found, Class "App\Support\Gambar" not found, Route [kegiatan.gambar] not defined, ini_get('upload_max_filesize') 2M != 12M; implementasi di cd30aa5; penyesuaian encoding entitas pada HtmlBersihTest di 3f8bbf8
- Task 4: SELESAI | commit 0c4e7a1 | `sh scripts/vm-test.sh --filter KegiatanResourceTest` → Tests: 11 passed (399 assertions); `sh scripts/vm-test.sh` → Tests: 503 passed (4824 assertions), Pint PASS (192 files) | merah dulu di 84b87c7: Class "App\Filament\Resources\Kegiatan\KegiatanResource" not found; implementasi di d7cfddc; perbaikan boolean ToggleButtons dan Pint di 6599519, 0c4e7a1
- Task 5: SELESAI | commit 22a702a | `sh scripts/vm-test.sh --filter KabarResourceTest` → Tests: 6 passed (258 assertions); `sh scripts/vm-test.sh` → Tests: 509 passed (5082 assertions), Pint PASS (199 files) | merah dulu di afedb44: Class "App\Filament\Resources\Kabar\KabarResource" not found; implementasi di 25dd7b1; perbaikan konversi state TipTap RichEditor dan tes di fdbe2fb, 22a702a
- Task 6: SELESAI | commit 9fd7aa5 | `sh scripts/vm-test.sh --filter KontenPublikTest` → Tests: 6 passed (143 assertions); `sh scripts/vm-test.sh` → Tests: 515 passed (5225 assertions), Pint PASS (200 files) | merah dulu di f888124: Route [kegiatan], [kegiatan.detail], [kabar], [kabar.detail], [galeri] not defined; implementasi di 801f4d3; perbaikan regex cuplikan kabar dan asersi XSS di 9fd7aa5
- Task 7: SELESAI | commit e7b097c | `sh scripts/vm-test.sh --filter "BerandaTest|PublicPagesTest"` → Tests: 18 passed (146 assertions); `sh scripts/vm-test.sh` → Tests: 521 passed (5304 assertions), Pint PASS (200 files) | merah dulu di 6b952d7: Kegiatan Terdekat tidak tampil di beranda, Call to undefined method App\Models\Kabar::untukBeranda(), urutan menu dan aria-current kegiatan/kabar serta tautan kaki halaman belum ada; implementasi di 0046dc6; perbaikan pemanggilan scope tampil pada Kabar::untukBeranda di e7b097c
- Task 8: SELESAI | commit 22d8857 | `sh scripts/vm-test.sh --filter "ProfilMasjidTest|PublicPagesTest"` → Tests: 14 passed (325 assertions); `sh scripts/vm-test.sh` → Tests: 528 passed (5554 assertions), Pint PASS (203 files) | merah dulu di ff8019c: Class "App\Support\ProfilMasjid" not found, Class "App\Filament\Pages\PengaturanProfil" not found, kaki halaman masih memakai alamat config; implementasi di 7ad22dd; perbaikan pemeriksaan tag skrip XSS pada konten utama di 22d8857
- Task 9: SELESAI | commit 4c5f51b | `sh scripts/vm-test.sh --filter KontakTest` → Tests: 8 passed (201 assertions); `sh scripts/vm-test.sh` → Tests: 536 passed (5755 assertions), Pint PASS (213 files) | merah dulu di 20e8537: Schema::hasTable('pesan_kontak') false, Class "App\Support\Kontak" not found, Route [kontak] not defined, Unable to find component [pages::kontak], Class "App\Models\PesanKontak" not found, Class "App\Filament\Resources\PesanKontak\PesanKontakResource" not found; implementasi di 4c5f51b
- Task 10: SELESAI | commit f052ef4 | `sh scripts/vm-test.sh --filter "StrukturTest|PrivasiTest"` → Tests: 9 passed (333 assertions); `sh scripts/vm-test.sh` → Tests: 545 passed (6088 assertions), Pint PASS (226 files) | merah dulu di 37e9555: Route [privasi] not defined, Route [struktur] not defined, Schema::hasTable('unit') false, Class "App\Models\Unit" not found, Class "App\Support\Struktur" not found; implementasi di 4ebe2ca; perbaikan tanggal berlaku privasi polos dan asersi modal periode di f052ef4
- Catatan Claude untuk Task 11: run pertama terhenti kuota sesudah menulis `tests/Feature/ImporJamaahTest.php`; berkas itu sudah di-commit (`949ba49`) tanpa dijalankan. Periksa terhadap Task 11, betulkan bila perlu, jalankan merah di VM dulu, lalu lanjut. Sesudah Task 13 butir R1–R5 dikerjakan lewat nomor R.
- Task 11: SELESAI | commit 6611fe3 | `sh scripts/vm-test.sh --filter ImporJamaahTest` → Tests: 10 passed (158 assertions); `sh scripts/vm-test.sh` → Tests: 555 passed (6246 assertions), Pint PASS (229 files) | tes awal 949ba49 diperbaiki (`tanpaDataDiri()` dan cakupan peran) di 021cef6, merah dulu di 021cef6: Class "App\Support\ImporJamaah" not found; implementasi di 6611fe3
- Task 12: SELESAI | commit 44ad6e9 | `sh scripts/vm-test.sh --filter "ImporJamaahPageTest|JamaahResourceTest"` → Tests: 19 passed (539 assertions); `sh scripts/vm-test.sh` → Tests: 562 passed (6404 assertions), Pint PASS (231 files) | merah dulu di 322822a: Failed asserting that an array has the key 'impor' dan Unable to find component [App\Filament\Resources\Jamaah\Pages\ImporJamaahPage]; implementasi di 8718ca1; perbaikan penggantian berkas dan galat validasi di be815fb; hapus impor tidak terpakai di 44ad6e9
- Task 13: SELESAI | commit 3b7357d | `sh scripts/vm-test.sh --filter KontenContohSeederTest` → Tests: 6 passed (121 assertions); `sh scripts/vm-test.sh` → Tests: 568 passed (6525 assertions), Pint PASS (233 files) | merah dulu di 503e893: Target class [Database\Seeders\KontenContohSeeder] does not exist; implementasi di 3b7357d
- R1: SELESAI | commit 2a0e107 | `sh scripts/vm-test.sh tests/Feature/JadwalKegiatanTest.php tests/Feature/KegiatanResourceTest.php tests/Feature/KontenPublikTest.php tests/Feature/BerandaTest.php` → Tests: 48 passed (750 assertions); `sh scripts/vm-test.sh` → Tests: 574 passed (6573 assertions), Pint PASS (233 files) | merah dulu di 84fa889 (7 failed, 41 passed): sudahLewat sisa Libur true, terdekat tanpa kemarin 23.30, kegiatan_libur tidak terhapus saat ubah jadwal, Call to private method JadwalKegiatan::formatTanggal(), rutin berakhir tidak tampil di Sudah lewat; implementasi di 2a0e107
- R2: SELESAI | commit 9f8b828 | `sh scripts/vm-test.sh --filter KontakTest` → Tests: 9 passed (268 assertions); `sh scripts/vm-test.sh` → Tests: 575 passed (6640 assertions), Pint PASS (233 files) | merah dulu di aba323e (4 failed, 5 passed): Undefined property App\Exceptions\KontenException::$galat, tautan Kebijakan Privasi belum ada di form, ringkasan galat tampil saat 1 galat; implementasi di 9f8b828
- R3: SELESAI | commit 765baf6 | `sh scripts/vm-test.sh tests/Feature/BerandaTest.php tests/Feature/KontenPublikTest.php tests/Feature/StrukturTest.php tests/Feature/PublicPagesTest.php tests/Feature/ProfilMasjidTest.php tests/Feature/KontakTest.php tests/Feature/DataDiriTest.php tests/Feature/DonasiPublikTest.php` → Tests: 82 passed (1632 assertions); `sh scripts/vm-test.sh` → Tests: 575 passed (6724 assertions), Pint PASS (233 files) | merah dulu di d664db0 (16 failed, 66 passed): waktu tetap tampil saat Libur, poster belum tautan max-h-[80vh] alt="", gambar galeri di luar tautan, struktur belum tingkat 5 dan nama induk kecil, kolom-isian belum dipakai, Kontak menu / Galeri kaki / aria-current="true" belum ada, baris Nama Masjid masih tampil, paginasi ujung belum button aria-disabled + gulir ke judul; implementasi di 66062bd; penyesuaian pencocokan HTML Livewire di 765baf6
- R4: SELESAI | commit 156dd80 | `sh scripts/vm-test.sh tests/Feature/KabarResourceTest.php tests/Feature/KegiatanResourceTest.php tests/Feature/StrukturTest.php` → Tests: 27 passed (999 assertions); `sh scripts/vm-test.sh` → Tests: 577 passed (6751 assertions), Pint PASS (233 files) | merah dulu di d25e9af (3 failed, 24 passed): label/bantuan KabarForm belum berubah, bantuan Tampil KegiatanForm belum ada, Call to undefined method App\Support\Struktur::opsiInduk(); implementasi di 156dd80
- R5: SELESAI | commit ed71bbb | `sh scripts/vm-test.sh tests/Feature/GambarTest.php tests/Feature/KabarResourceTest.php tests/Feature/KontakTest.php tests/Feature/KontenGambarRouteTest.php tests/Feature/LaporanBulananTest.php tests/Feature/ProfilMasjidTest.php tests/Feature/PublicPagesTest.php tests/Feature/StrukturTest.php` → Tests: 64 passed (1545 assertions); `sh scripts/vm-test.sh` → Tests: 581 passed (6848 assertions), Pint PASS (233 files) | merah dulu di 537c8c3 (10 failed, 54 passed): lonjakan memori 24 MP orientasi 6, Gate ubahPeriode/ubahProfilMasjid/tandaiDibaca belum ada, Cache-Control public max-age=3600, cetak dan subjudul header belum memakai ProfilMasjid; implementasi di ed71bbb
- R6: SELESAI | commit 5219cf4 | `sh scripts/vm-test.sh tests/Feature/ImporJamaahPageTest.php tests/Feature/ImporJamaahTest.php tests/Feature/KontenContohSeederTest.php tests/Feature/KontenPublikTest.php tests/Feature/PublicPagesTest.php tests/Feature/KabarResourceTest.php` → Tests: 49 passed (1071 assertions); `sh scripts/vm-test.sh` → Tests: 586 passed (6940 assertions), Pint PASS (233 files) | merah dulu di e8254cf (10 failed, 39 passed) dan 64582a8 (perbaikan disk sementara di ImporJamaahPageTest): kolom Pilih bukan pertama / wire:model.live / tanpa x-text & region & kontras caption gelap, berkas sementara tidak terhapus saat diganti/baca gagal, baris salah dipakai pembanding dan 1 MB baris kosong pakai ~154 MB, seeder tidak tolak Unit/struktur.periode, ?page=99 tidak ke halaman terakhir, alamat header tanpa truncate, KabarForm tanpa pesan Tanggal sematan; implementasi di 6874e03 dan 5219cf4

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. -->

Review Claude atas Task 1–10 (head `c1209e9`, VM: 545 lulus): standar, spesifikasi, keamanan (tanpa temuan tinggi/sedang),
UI. Status semua butir: **selesai**. Tiap perilaku baru dimulai dari tes yang gagal di VM; tutup dengan suite penuh + Pint.

### R1 (Penting): jadwal dihitung di satu tempat
- `⚡kegiatan-detail` menyalin `waktuMulai`, `parseJam`, `NAMA_BADAL`, dan batas 2 jam dari `JadwalKegiatan`; `⚡beranda`
  punya `formatWaktuKegiatan`. Buka metode yang perlu di `JadwalKegiatan`, pakai dari halaman, hapus salinannya.
- Nama hari/bulan disalin di enam tempat: pakai `locale('id')->translatedFormat(...)` (hari ketujuh tetap `Ahad`).
- `sudahLewat` menghitung tanggal Libur sebagai tanggal: rutin yang sisa tanggalnya hanya Libur belum "lewat".
- Rutin yang `sampai`-nya lewat tampil di "Sudah lewat" pada `/kegiatan` (kini hilang dari daftar).
- `terdekat` menyertakan Kegiatan kemarin yang masih dalam batas 2 jam (mulai 23.30, dilihat 00.10).
- Saat jadwal diubah, `kegiatan_libur` mendatang yang tidak lagi jatuh pada tanggal jadwal dihapus; rutin → sekali
  menghapus semua Libur mendatangnya.

### R2 (Penting): form kontak
- Batas global 30/jam menutup form bagi semua orang cukup dengan dua IP: naikkan ke 200/jam.
- `hit` dulu baru periksa jumlahnya, supaya kiriman serentak tidak lolos (per IP tetap 3/10 menit).
- Validasi cukup di satu tempat; galat tidak dipetakan lewat awalan teks pesan.
- Ringkasan galat tampil hanya bila ≥ 2 galat; kolom salah berborder merah; tautan Kebijakan Privasi di dekat tombol.

### R3 (Penting): halaman publik
- Libur: tulisan `Libur` menggantikan waktu di `⚡beranda`, `⚡kegiatan`, `⚡kegiatan-detail` (waktu tidak ditampilkan).
- Poster di detail Kegiatan/Kabar: tinggi alami (`max-h-[80vh]`), bisa diketuk ke berkas gambarnya, `alt=""`.
- Galeri: gambar berada di dalam tautan album, `alt=""`.
- Struktur: indentasi bertambah per tingkat sampai tingkat 5; judul tingkat ≥ 4 tetap `h4` dengan nama induk kecil.
- Border kolom isian `border-neutral-500` di satu kelas bersama (`⚡kontak`, `⚡akun`, `⚡konfirmasi-donasi`).
- Menu HP: `Kontak` masuk menu bila muat; tepi bawah daftar diberi tanda bisa digulir. `Galeri` masuk kaki halaman.
- `aria-current="true"` (bukan `page`) di halaman detail. Hapus jenis rangkap di detail Kegiatan dan baris `Nama Masjid`.
- Paginasi: tombol di ujung tetap `<button>` dengan `aria-disabled`, daftar digulir ke judul.

### R4 (Penting): panel
- `Tampilkan di beranda sampai` → `Sematkan di urutan teratas beranda sampai`, bantuan: `Kosongkan bila tidak perlu.
  Kabar terbaru tetap tampil di beranda.`
- Opsi Unit induk memuat jalur (`Bidang A › Sie Acara`); bantuan untuk Tampil, Urutan, dan kursi kosong (tidak tampil
  di halaman publik). `Ahd` → `Ahad`.
- Kolom `induk.nama` di `UnitTable` tidak `sortable()` (urutannya tidak bekerja).

### R5 (Penting): izin lewat Gate, gambar besar, alamat
- `Struktur::simpanPeriode`, `ProfilMasjid::simpan`, `PesanKontak::tandaiDibaca`, aksi `ubahPeriode`: pakai
  `Gate::forUser($oleh)->authorize(...)` dengan ability sendiri, bukan `hasRole` atau `create` milik Unit.
- `Gambar`: perkecil **sebelum** memutar EXIF. Tes: JPEG 24 MP orientasi 6 berhasil dengan `memory_limit` 256M.
- `KontenController`: `Cache-Control: private, max-age=300`. RichEditor: `fileAttachments(false)` atau setara.
- `keuangan/cetak.blade.php` dan subjudul header memakai alamat dari `ProfilMasjid`, bukan config/teks tetap.

**Kecil, dicatat saja:** duplikasi normalisasi profil/tautan/slug; `JadwalKegiatan` besar; guard berlebih; tes yang hanya
mencerminkan rute; Pimpinan melihat daftar saja (tanpa halaman lihat di panel); tautan di tulisan tanpa "(tab baru)";
h2 di isi tulisan; jendela 14 hari = hari ini + 14; IP bersama bila Hostinger memakai CDN (cek saat go-live).

Pemeriksaan Claude atas Task 11–13 dan R1–R5 (head `b487ada`, VM: 581 lulus, Pint 233 berkas): **R1–R5 selesai**. Review
standar, spesifikasi, keamanan, dan UI atas bagian baru menyisakan R6.

### R6 (Penting): tabel impor dan sisa kecil — Status: selesai
- `impor-jamaah.blade.php`: kolom `Pilih` menjadi kolom pertama; `wire:model` tanpa `.live` (2.000 baris: tiap klik mengirim
  ±5 MB, 1,4–1,8 detik di VM); jumlah di tombol dihitung di klien (`x-text` dari `$wire.barisDipilih`), server tetap memeriksa
  ulang. Pembungkus tabel `role="region"`, `tabindex="0"`, `aria-label`. Caption dalam mode gelap memenuhi kontras 4,5:1.
- `ImporJamaah`: baris kosong tidak disimpan ke array saat diurai (berkas 1 MB berisi baris kosong tidak menghabiskan memori);
  baris `salah` tidak dipakai sebagai pembanding "sama dengan baris N".
- Berkas sementara dihapus juga saat diganti dan saat `baca` gagal.
- `KontenContohSeeder` menolak juga bila sudah ada Unit atau `struktur.periode` terisi.
- `?page=99` di `/kegiatan` dan `/kabar` menampilkan halaman terakhir.
- Alamat di header dipotong satu baris (`truncate`), alamat penuh tetap di kaki halaman.
- `KabarForm` pesan tanggal lampau: `Tanggal sematan tidak boleh sebelum hari ini.`
- Verifikasi (VM): `sh scripts/vm-test.sh`

**Kecil, dicatat saja:** duplikat nama beda aksen tidak terdeteksi (`Zoë`/`Zoe`); pergantian halaman tidak diumumkan pembaca
layar; poster bisa menggeser tata letak saat dimuat.

## Hasil

Merge lokal ke `main` (`78371ee`, fast-forward; suite VM `49dc939`: 586 lulus, Pint 233 berkas; sesudahnya hanya dokumen).
Deploy uji 2026-11-25 dengan migrasi `000005`–`000007` dan `KontenContohSeeder`; semua rute publik baru 200, log tanpa galat,
batas unggah 12M/16M/256M. Belum dicoba: peramban sungguhan, unggah gambar dan impor CSV di deploy uji, cron prune pesan.
**Butuh pemilik:** periksa teks Kebijakan Privasi.

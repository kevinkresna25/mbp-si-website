# Struktur publik vs Dasbor — rencana

- **Branch:** `struktur-publik-dasbor` (dibuat Claude dari `main` `66a8b05`)
- **Status:** selesai (VM `5224e37`: 851 lulus, 12058 asersi, Pint bersih; diperiksa ulang Claude di VM; review standar, spek, keamanan)
- **Keputusan sumber:** grilling pemilik 2026-11-30, dicatat di
  `docs/superpowers/specs/2026-11-30-publik-dasbor-redesain-design.md` (bagian A dan B; bagian C = tahap redesain berikutnya,
  **bukan** rencana ini), ADR `docs/adr/0006-publik-tanpa-login-dasbor-untuk-semua.md` dan `docs/adr/0007-url-berbahasa-inggris.md`,
  glosarium `CONTEXT.md` (Dasbor, Data Diri, Kanal Donasi, Donatur, Hamba Allah). Spek itu yang berlaku bila rencana ini kurang jelas.
- Rencana sebelumnya (pola kode, aturan): `docs/implementation/2026-11-29-relawan-plan.md`.

## Konteks untuk AG

Semua yang butuh login pindah dari halaman publik ke **Dasbor** (panel Filament yang sekarang di `/panel`, menjadi `/dashboard`) dan
Dasbor terbuka untuk **semua** akun, bukan hanya pengurus. Jamaah biasa hanya melihat menu miliknya: Ringkasan, Sedekah, Riwayat,
Transfer Manual, Akun, dan Relawan (hanya bila ia relawan). Pengurus melihat menu itu ditambah menu kerjanya (policy yang sudah ada).
Halaman publik tidak pernah meminta login dan tidak lagi menampilkan nomor rekening atau QRIS statis. Semua path URL menjadi Bahasa
Inggris; **nama rute Laravel tetap** (mis. `route('keuangan')` tetap ada, hanya URI-nya `/finance`). Papan Sedekah diganti halaman
**Donatur** tanpa podium, tingkat, grafik, dan tab Istiqomah. "Sembunyikan nama" hanya per transaksi, lewat toggle di form Sedekah.

**Tampilan di rencana ini sementara.** Halaman Dasbor baru memakai markup halaman publik yang dipindah apa adanya (kelas Tailwind yang
sama). Tahap redesain berikutnya membangun ulang tampilannya, jadi jangan memoles tampilan di sini.

Baca dulu: spek di atas, `routes/web.php`, `app/Providers/Filament/PengurusPanelProvider.php`, `app/Http/Middleware/PastikanDataDiri.php`,
`app/Http/Controllers/GoogleAuthController.php`, `app/Models/User.php`, `resources/views/layouts/app.blade.php`,
`resources/views/pages/{⚡akun,⚡donasi,⚡sedekah-qris,⚡konfirmasi-donasi,⚡relawan,⚡papan-sedekah}.blade.php`,
`app/Support/Qris/{PapanSedekah,SedekahQrisLayanan}.php`, `app/Enums/{PeriodePapan,TingkatSedekah}.php`,
`app/Filament/Pages/PengaturanQris.php` (pola halaman Filament kustom), `app/Filament/Widgets/{TugasBendahara,Pintasan}.php`,
`tests/Feature/{PanelAccessTest,DataDiriTest,GoogleLoginTest,PapanSedekahTest,SedekahQrisPublikTest,DonasiKonfirmasiTest,RelawanPublikTest,PublicPagesTest}.php`.

Aturan:

- **Satu perintah shell per panggilan alat**, tanpa `;`, `&&`, atau `|` (kecuali di dalam string `ssh vmtest`). Mulai dengan
  `git branch --show-current`, lalu `git status` di panggilan terpisah. `git branch -a` dan `git bundle list-heads` tidak
  diizinkan. Untuk mencari teks di banyak folder pakai `git grep -n -E "<pola>" -- app resources tests` (tanpa pipa); `Select-String`
  hanya untuk satu berkas. Satu perintah yang ditolak menghentikan seluruh run.
- **Semua perintah shell (termasuk `git`, `scp`, `ssh vmtest`) dijalankan sinkron, tidak pernah sebagai tugas latar belakang.**
- Commit memakai conventional commits, tanpa atribusi AI dan tanpa push. Tes ditulis dulu, gagal, lalu lulus, di VM.
- Tanpa paket baru. Uang integer rupiah. Zona waktu `Asia/Jakarta`. Semua query harus jalan di MariaDB 11.8.
- Teks pengguna berbahasa Indonesia, sopan dan formal, sapaan **Anda**. **Teks yang ditulis di rencana ini dipakai persis.**
  Tanpa emoji. Kata "panel" tidak boleh tampil di layar mana pun (label, judul, tautan); di kode boleh.
- Filament 5 (`/filamentphp/filament/v5.1.1` di context7, dipanggil langsung sebagai alat MCP; jangan membaca berkas di
  `~/.gemini/antigravity-cli/`). Komponen Livewire 4 halaman publik memakai pola berkas `⚡*.blade.php`. Halaman Dasbor baru adalah
  **kelas halaman Filament** (`Filament\Pages\Page`, full-page Livewire) di `app/Filament/Pages/Dasbor/` dengan view
  `resources/views/filament/pages/dasbor/*.blade.php` yang dibungkus `<x-filament-panels::page>`; logika PHP dari berkas `⚡` dipindah
  ke kelas itu. `modern-web-guidance` **dilewati** (review UI oleh Claude).
- Transaksi tidak pernah dihapus. Semua perubahan uang lewat `App\Support\Keuangan` dan layanan yang sudah ada
  (`SedekahQrisLayanan`, `Donasi`, `RelawanLayanan`); rencana ini **tidak** mengubah aturan uang.
- Jangan memakai nama, nomor, atau email orang asli di kode dan tes.
- Hanya berkas yang disebut task (ditambah tes dan seeder yang rusak karena perubahan task itu) yang boleh diubah. Temuan lain ditulis
  di log.

### Istilah kode (dipakai semua task)

- Panel Filament: id tetap `panel` (nama rute `filament.panel.*` tetap), path menjadi `dashboard`.
- Halaman Dasbor jamaah (namespace `App\Filament\Pages\Dasbor`), urutan navigasi tanpa grup:

  | Kelas | `$slug` | Label navigasi / judul | Sort | Siapa |
  |---|---|---|---|---|
  | `Ringkasan` (extends `Filament\Pages\Dashboard`) | (bawaan, `/dashboard`) | Ringkasan | 1 | semua |
  | `Sedekah` | `donate` | Sedekah | 2 | semua |
  | `Riwayat` | `donations` | Riwayat | 3 | semua |
  | `TransferManual` | `transfer` | Transfer Manual | 4 | semua |
  | `Relawan` | `volunteer` | Relawan | 5 | hanya user yang punya baris `Relawan` (syarat sama dengan `mount` di `⚡relawan.blade.php`) |
  | `Akun` | `profile` | Akun | 6 | semua |

- Data Diri lengkap = `$user->dataDiriLengkap()` (sudah ada; tidak diubah).
- `Akun::getUrl()` = URL form Data Diri. `Sedekah::getUrl(['ref' => $referensi])` = layar QR sebuah sedekah (query string `?ref=`).
- Nama layanan Donatur: `App\Support\Qris\DaftarDonatur` (pengganti `PapanSedekah`), periode `App\Enums\PeriodeDonatur` (pengganti
  `PeriodePapan`, kasus dan `rentang()` sama).
- Jawaban Claude untuk Task 5 BLOCKED: (1) Sesudah konfirmasi tersimpan redirect ke `Riwayat::getUrl()` (bagian `Riwayat Donasi`).
  (2) `riwayat.blade.php`: tautan `Kirim Konfirmasi Donasi` selalu tampil dan menaut ke `TransferManual::getUrl()` (hapus
  `Route::has`). `sedekah.blade.php`: teks bantuan menjadi persis `Rp1.000 sampai Rp10.000.000. Untuk nominal lebih besar, gunakan
  Transfer Manual.` dengan `Transfer Manual` sebagai tautan ke `TransferManual::getUrl()`. Kedua berkas boleh diubah di Task 5.
  (3) `DonasiController::qris()` memakai `Cache-Control: private, max-age=3600` (gambar hanya untuk yang login); sesuaikan
  `DonasiMasterTest`. (4) Ya: sesuaikan `DataDiriTest` dan `DonasiMasterTest` di Task 5 (pakai `TransferManual::getUrl()` dan
  `actingAs`), dan pindahkan tes Kanal Donasi/Konfirmasi dari `DonasiPublikTest` ke `DasborTransferTest`.
- Catatan Claude: run Task 5 terputus (`git rm` tanpa kutip ditolak; izin sudah diperbaiki) sesudah commit tes merah `5e78c23`;
  perubahan implementasi masih belum di-commit di working tree. Lanjutkan dari situ (jangan dibuang).
- Jawaban Claude untuk Task 7 BLOCKED: (1) (A) peringkat kompetisi standar: nilai sama → `urutan` sama (`1, 2, 2, 4`); urutan baris
  tetap `pertama_at` lalu `user_id`; berlaku juga untuk `urutanRutin` (`dari` = jumlah user dalam peringkat). (2) (A) `Lihat Donatur`.
  (3a) Hanya panel tab aktif yang dirender; perbarui `SedekahQrisContohSeederTest` untuk memeriksa `?tab=terbesar`. (3b) Baris
  `Hamba Allah: {n} sedekah, Rp{total}` tanpa akhiran periode, hanya di tab Terbesar dan Paling Rutin (di Terbaru, sedekah bertanda
  sudah tampil per baris sebagai `Hamba Allah`). (4) `'/papan-sedekah'` di `RuteInggrisTest` tetap; pemeriksaan grep Task 7 memakai
  `git grep -n -E "PapanSedekah|TingkatSedekah|PeriodePapan|papan-sedekah" -- app resources database tests ":!tests/Feature/RuteInggrisTest.php"`.
- Catatan Claude: run Task 7 terputus (`git rm` berkutip ditolak; izin sudah diperbaiki) sebelum commit; tes Task 7 yang sudah ditulis
  (`DonaturTest` dan perubahan tes lain) ada di working tree, belum di-commit. Lanjutkan dari situ (jangan dibuang).

## Review Focus

- Pengguna dengan Data Diri belum lengkap membuka `/dashboard/profile`: harus 200, bukan redirect berulang (Task 3).
- Menyimpan form Data Diri lewat Livewire saat Data Diri belum lengkap harus berhasil (permintaan `livewire/update` tidak boleh
  dibelokkan gerbang). `Livewire::test` tidak melewati middleware, jadi gerbang **jangan** dipasang sebagai middleware persisten
  (`isPersistent`); Claude memeriksa alurnya di situs uji (Task 3).
- Jamaah biasa mengetik URL menu pengurus (mis. `/dashboard/transactions`) harus 403, untuk **setiap** resource dan halaman pengurus
  (Task 2).
- `/dashboard/donate?ref=<referensi milik orang lain>` harus 403; `ref` yang tidak ada harus 404 (Task 4).
- Tamu menekan "Sedekah Sekarang" → login → (Data Diri bila belum lengkap) → mendarat di `/dashboard/donate`, bukan di Ringkasan
  (Task 3 dan Task 5).

## Task

### Task 1: URL publik berbahasa Inggris

- **Tujuan:** semua URI publik di `routes/web.php` menjadi Bahasa Inggris; nama rute tidak berubah.
- **Berkas:** `routes/web.php` (ubah), `tests/Feature/RuteInggrisTest.php` (baru), tes lain yang memakai path lama secara literal (ubah).
- **Langkah:**
  1. Tulis `RuteInggrisTest` dengan satu tes data-provider `test_rute_publik_memakai_path_inggris` yang memeriksa
     `parse_url(route($nama, $param), PHP_URL_PATH)` sama dengan path baru, untuk pasangan berikut, dan tes
     `test_path_lama_tidak_ada` yang memeriksa `GET` ke `/profil`, `/jadwal-sholat`, `/keuangan`, `/donasi`, `/papan-sedekah`,
     `/kegiatan`, `/kabar`, `/galeri`, `/kontak`, `/struktur-organisasi`, `/kebijakan-privasi`, `/masuk` menghasilkan 404.

     | Nama rute | Path baru |
     |---|---|
     | `profil` | `/about` |
     | `jadwal-sholat` | `/prayer-times` |
     | `keuangan` | `/finance` |
     | `keuangan.cetak` (2026, 10) | `/finance/print/2026/10` |
     | `keuangan.bukti` | `/finance/attachments/{transaksi}` |
     | `donasi` | `/donate` |
     | `donasi.kampanye.gambar` | `/donate/campaigns/{kampanye}/image` |
     | `papan-sedekah` | `/donors` (nama rute diganti `donatur` di Task 7) |
     | `kegiatan`, `kegiatan.detail`, `kegiatan.gambar` | `/events`, `/events/{slug}`, `/events/{slug}/image` |
     | `kabar`, `kabar.detail`, `kabar.gambar` | `/news`, `/news/{slug}`, `/news/{slug}/image` |
     | `galeri`, `kontak`, `struktur`, `privasi` | `/gallery`, `/contact`, `/organization`, `/privacy` |
     | `login`, `logout` | `/login`, `/logout` |

     Jalankan di VM; harus GAGAL karena path masih lama.
  2. Ganti URI di `routes/web.php`. Rute yang dipindah atau dihapus di task lain (`donasi.konfirmasi`, `sedekah.qris`, `donasi.qris`,
     `donasi.bukti`, `relawan`, `relawan.bukti`, `akun`) **biarkan** di task ini. `/auth/google` dan `/auth/google/callback` tetap.
  3. Perbaiki tes yang memakai path lama secara literal (cari `'/profil'`, `'/keuangan`, `'/kegiatan`, `'/kabar`, `'/masuk'`, dll.).
  4. Jalankan tes yang sama dan suite tes rute; harus LULUS.
- **Kriteria selesai:** `RuteInggrisTest` lulus; tidak ada tes lain yang gagal karena path.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "RuteInggrisTest|PublicPagesTest|KontenPublikTest|KeuanganPublikTest|PanelAccessTest"`
- **Di luar cakupan:** path Dasbor (Task 2), callback Google OAuth.

### Task 2: Dasbor `/dashboard` untuk semua akun, slug Inggris, "Kunjungi Situs", tema

- **Tujuan:** panel pindah ke `/dashboard`, terbuka untuk semua akun, menu pengurus tetap tertutup untuk jamaah biasa, semua slug
  berbahasa Inggris, dan view Dasbor kustom dapat memakai kelas Tailwind sendiri.
- **Berkas:** `app/Providers/Filament/PengurusPanelProvider.php`, `app/Models/User.php` (`canAccessPanel`),
  `app/Filament/Pages/Dasbor/Ringkasan.php` (baru), semua kelas di `app/Filament/Resources/*/*Resource.php` dan `app/Filament/Pages/*.php`
  (tambah `$slug`), `resources/css/filament/panel/theme.css` (baru), `vite.config.js`, `tests/Feature/PanelAccessTest.php`,
  `tests/Feature/DasborAksesTest.php` (baru), tes lain yang memakai `/panel` secara literal.
- **Langkah:**
  1. Tulis `DasborAksesTest`:
     - `test_tamu_diarahkan_ke_login`: `GET /dashboard` → redirect ke `route('login')`.
     - `test_jamaah_biasa_bisa_membuka_ringkasan`: user tanpa Peran dengan Data Diri lengkap → `GET /dashboard` 200, melihat teks
       `Ringkasan` dan `Kunjungi Situs`, dan tidak melihat teks `Panel`.
     - `test_jamaah_biasa_ditolak_di_setiap_menu_pengurus`: untuk setiap resource di `Filament::getPanel('panel')->getResources()`,
       `GET $resource::getUrl('index')` → 403; untuk setiap halaman di `getPages()` **kecuali** kelas di namespace
       `App\Filament\Pages\Dasbor`, `GET $page::getUrl()` → 403.
     - `test_slug_inggris`: `TransaksiResource::getUrl('index')` berakhir `/dashboard/transactions` (dan seterusnya untuk semua baris
       tabel di bawah).
     Ubah `PanelAccessTest::test_jamaah_gets_403` menjadi jamaah biasa mendapat 200 di `/dashboard`. Jalankan; harus GAGAL.
  2. Provider: `->path('dashboard')`; `->pages([Ringkasan::class])` menggantikan `Dashboard::class`; `->discoverPages` ditambah
     `in: app_path('Filament/Pages/Dasbor'), for: 'App\Filament\Pages\Dasbor'`; `->navigationItems([NavigationItem::make('Kunjungi Situs')
     ->url(fn (): string => route('beranda'))->icon('heroicon-o-globe-alt')->sort(99)])`; `->viteTheme('resources/css/filament/panel/theme.css')`.
     `User::canAccessPanel()` mengembalikan `true` untuk setiap user yang login.
  3. `Ringkasan extends Filament\Pages\Dashboard`, `$title = 'Ringkasan'`, `$navigationLabel = 'Ringkasan'`, `$navigationSort = 1`.
  4. `theme.css`: `@import '../../../../vendor/filament/filament/resources/css/theme.css';` lalu `@source` untuk
     `../../../../app/Filament/**/*` dan `../../../../resources/views/filament/**/*`. Tambahkan berkas itu ke `input` di `vite.config.js`.
  5. `$slug` resource: Dana `funds`, Jamaah `members`, Kabar `news`, Kampanye `campaigns`, KanalDonasi `donation-channels`,
     Kategori `categories`, Kegiatan `events`, KlaimRelawan `volunteer-claims`, KonfirmasiDonasi `donation-confirmations`,
     PengajuanPencairan `payout-requests`, PesanKontak `messages`, RekapQris `qris-recaps`, Rekening `accounts`, Relawan `volunteers`,
     SedekahQris `qris-donations`, SumbanganRelawan `volunteer-donations`, Transaksi `transactions`, Unit `organization-units`,
     Users `users`. Halaman: LaporanKeuangan `finance-report`, PengaturanJadwalSholat `settings/prayer-times`, PengaturanProfil
     `settings/mosque-profile`, PengaturanQris `settings/qris`, PengaturanRelawan `settings/volunteers`, TutupBukuPage `closing`;
     halaman impor Jamaah `members/import`.
  6. Bila ada resource/halaman/widget pengurus yang ternyata terbuka untuk jamaah biasa, tutup lewat policy atau `canAccess`/`canView`
     yang sudah ada polanya (jamaah biasa = tanpa Peran). Ganti `/panel` literal di tes dan view (mis. `GoogleLoginTest`).
  7. Jalankan; harus LULUS.
- **Kriteria selesai:** `DasborAksesTest` dan `PanelAccessTest` lulus; `git grep -n -E "'/panel'" -- app resources` kosong.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DasborAksesTest|PanelAccessTest|DasborTest|GoogleLoginTest"`
- **Di luar cakupan:** halaman Dasbor jamaah selain Ringkasan (Task 3–6), widget Ringkasan (Task 8), tampilan tema (tahap redesain).

### Task 3: Akun (Data Diri) di Dasbor dan gerbang Data Diri

- **Tujuan:** form Data Diri pindah ke `/dashboard/profile`; setiap halaman Dasbor mengarah ke sana selama Data Diri belum lengkap;
  `/akun` dan setelan sembunyikan nama di akun dihapus.
- **Berkas:** `app/Filament/Pages/Dasbor/Akun.php` + `resources/views/filament/pages/dasbor/akun.blade.php` (baru),
  `app/Http/Middleware/PastikanDataDiri.php`, `app/Http/Controllers/GoogleAuthController.php`, `routes/web.php` (hapus `akun`),
  `resources/views/pages/⚡akun.blade.php` (hapus), `database/migrations/2026_11_30_000012_drop_sembunyikan_nama_from_users.php` (baru),
  `app/Models/User.php`, `tests/Feature/DataDiriTest.php`, `tests/Feature/GoogleLoginTest.php`, `tests/Feature/DasborDataDiriTest.php` (baru).
- **Langkah:**
  1. Tulis `DasborDataDiriTest`:
     - `test_data_diri_belum_lengkap_diarahkan_ke_akun`: user tanpa Jamaah → `GET /dashboard` dan `GET /dashboard/donations` redirect
       ke `Akun::getUrl()` dengan session `status` = `Lengkapi Data Diri dulu untuk melanjutkan.`; juga untuk user Bendahara di
       `/dashboard/transactions`.
     - `test_halaman_akun_terbuka_saat_belum_lengkap`: `GET /dashboard/profile` 200 (tanpa redirect).
     - `test_simpan_data_diri_lalu_kembali_ke_tujuan`: kunjungi `/dashboard/donations` (redirect), lalu `Livewire::test(Akun::class)`
       isi nama `Nama Contoh`, no_wa `081234567890`, jenis kelamin, alamat, panggil aksi simpan → tersimpan lewat
       `DataJamaah::simpanDataDiri`, lalu redirect ke URL tujuan (`/dashboard/donations`).
     - `test_nama_lengkap_tidak_diisi_dari_google`: user dengan `name = 'Nama Google'` tanpa Jamaah → isian `nama` di form kosong.
     - `test_kolom_sembunyikan_nama_users_dihapus`: `Schema::hasColumn('users', 'sembunyikan_nama')` false.
     Ubah `GoogleLoginTest`: user baru → redirect ke `Akun::getUrl()`; user lengkap tanpa intended → `/dashboard`; dengan intended
     `/dashboard/donate` → ke sana. Jalankan; harus GAGAL.
  2. `Akun` page (`$slug = 'profile'`, judul `Akun`, sort 6): pindahkan bagian **Data Diri** dari `⚡akun.blade.php` (properti, `mount`,
     simpan, pemetaan pesan galat, markup form) apa adanya. Di bawah form tambah dua tautan: `Kunjungi Situs` (`route('beranda')`) dan
     tombol `Keluar` (POST ke rute logout Filament). Tautan Relawan ditambahkan di Task 6. Sesudah simpan berhasil:
     `redirect()->intended(Ringkasan::getUrl())`.
  3. `PastikanDataDiri`: redirect ke `Akun::getUrl()` dengan pesan yang sama; lewati bila `$request->routeIs(Akun::getRouteName())`.
     Simpan intended URL hanya untuk GET (seperti sekarang).
  4. `GoogleAuthController::callback`: belum lengkap → `redirect()->to(Akun::getUrl())` (intended tetap tersimpan); lengkap →
     `redirect()->intended(Ringkasan::getUrl())` untuk semua user (cabang `isPengurus` dihapus). `logout` tetap ke `route('beranda')`.
  5. Migrasi menghapus `users.sembunyikan_nama` (down menambahkannya kembali, boolean default false, after `roles`); hapus dari
     `Fillable`, `$attributes`, `casts` di `User`.
  6. Hapus rute `akun` dan `⚡akun.blade.php`. Bagian riwayat di berkas itu dipindah di Task 4 dari versi `main`.
  7. Jalankan; harus LULUS.
- **Kriteria selesai:** `DasborDataDiriTest`, `DataDiriTest`, `GoogleLoginTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DasborDataDiriTest|DataDiriTest|GoogleLoginTest|DasborAksesTest"`
- **Di luar cakupan:** aturan isi Data Diri (tidak berubah), import Jamaah, tampilan.

### Task 4: Sedekah dan Riwayat di Dasbor, Hamba Allah per transaksi

- **Tujuan:** form Sedekah QRIS dan layar QR pindah ke `/dashboard/donate`; riwayat sedekah dan Konfirmasi Donasi pindah ke
  `/dashboard/donations`; toggle Hamba Allah mati secara bawaan.
- **Berkas:** `app/Filament/Pages/Dasbor/{Sedekah,Riwayat}.php` + view (baru), `resources/views/pages/⚡donasi.blade.php` (hapus bagian
  form sedekah), `resources/views/pages/⚡sedekah-qris.blade.php` (hapus), `routes/web.php` (hapus `sedekah.qris`),
  `tests/Feature/SedekahQrisPublikTest.php` (ubah atau ganti dengan `tests/Feature/DasborSedekahTest.php`).
- **Langkah:**
  1. Tulis `DasborSedekahTest`:
     - `test_buat_sedekah_menampilkan_qr`: `Livewire::test(Sedekah::class)` pilih Dana, nominal 25000, panggil aksi buat → sedekah
       tersimpan dengan `sembunyikan_nama = false`, lalu redirect ke `Sedekah::getUrl(['ref' => $referensi])`; `GET` URL itu menampilkan QR
       (`role="img"`) dan nominal `Rp25.000`.
     - `test_toggle_hamba_allah`: dengan toggle dinyalakan → `sembunyikan_nama = true`. Label toggle persis `Tampilkan sebagai Hamba Allah`.
     - `test_ref_milik_orang_lain_403` dan `test_ref_tidak_ada_404`.
     - `test_riwayat_menampilkan_sedekah_dan_konfirmasi_milik_sendiri`: `GET /dashboard/donations` memuat sedekah dan Konfirmasi Donasi
       milik user, tidak memuat milik user lain.
     - `test_rute_sedekah_lama_hilang`: `GET /sedekah/{ref}` 404.
     Jalankan; harus GAGAL.
  2. `Sedekah` page (`$slug = 'donate'`, sort 2): properti `#[Url] public ?string $ref = null`. Tanpa `ref`: form dari bagian Sedekah QRIS
     di `⚡donasi.blade.php` (pilih Dana/Kampanye, nominal, pesan galat, aturan batas Rp10.000.000 yang sudah ada). Ganti kotak centang
     sembunyikan nama dengan toggle (`role="switch"`, `aria-checked`) berlabel `Tampilkan sebagai Hamba Allah`, bawaan mati, tidak lagi
     diisi dari user. Dengan `ref`: muat `SedekahQris` lewat `referensi` (404 bila tidak ada, 403 bila bukan milik user), tampilkan isi
     `⚡sedekah-qris.blade.php` (QR, sisa waktu, Simulasikan bila diizinkan, batalkan) apa adanya.
  3. `Riwayat` page (`$slug = 'donations'`, sort 3): dua bagian dari `⚡akun.blade.php` versi `main` (baca dengan
     `git show "main:resources/views/pages/⚡akun.blade.php"`) — `Riwayat Sedekah QRIS`
     (tautan Bayar → `Sedekah::getUrl(['ref' => ...])`) dan `Riwayat Donasi` (Konfirmasi Donasi; tautan bukti tetap rute `donasi.bukti`).
  4. Hapus rute `sedekah.qris` dan berkasnya; ubah semua `route('sedekah.qris', ...)` menjadi `Sedekah::getUrl(['ref' => ...])`.
  5. Jalankan; harus LULUS.
- **Kriteria selesai:** `DasborSedekahTest` lulus; `git grep -n -E "sedekah.qris" -- app resources tests` kosong.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DasborSedekahTest|SedekahQrisLayananTest|BsiTiruanTest|QrisStatisMasjidTest"`
- **Di luar cakupan:** aturan pelunasan, ekor relawan, VA.

### Task 5: Transfer Manual di Dasbor; halaman Donasi publik tanpa rekening dan QRIS statis

- **Tujuan:** daftar Kanal Donasi (nomor rekening, QRIS) dan form Konfirmasi Donasi hanya di `/dashboard/transfer`; `/donate` publik
  hanya ajakan, Kampanye, dan tombol `Sedekah Sekarang`.
- **Berkas:** `app/Filament/Pages/Dasbor/TransferManual.php` + view (baru), `resources/views/pages/⚡donasi.blade.php`,
  `resources/views/pages/⚡konfirmasi-donasi.blade.php` (hapus), `routes/web.php`, `app/Http/Controllers/DonasiController.php` (bila
  perlu), `tests/Feature/{DonasiPublikTest,DonasiKonfirmasiTest}.php`, `tests/Feature/DasborTransferTest.php` (baru).
- **Langkah:**
  1. Tulis `DasborTransferTest` dan ubah `DonasiPublikTest`:
     - `test_donasi_publik_tanpa_rekening_dan_qris`: `GET /donate` sebagai tamu 200, tidak memuat nomor rekening Kanal Donasi contoh
       dan tidak memuat `Salin nomor`; memuat tombol `Sedekah Sekarang` dengan `href` = `Sedekah::getUrl()` dan Kampanye aktif.
     - `test_sedekah_sekarang_sebagai_tamu`: `GET Sedekah::getUrl()` sebagai tamu → redirect `route('login')` dan session
       `url.intended` = URL Sedekah.
     - `test_transfer_menampilkan_kanal_dan_form`: user lengkap `GET /dashboard/transfer` → memuat nomor rekening Kanal aktif dan
       tombol `Salin nomor`; `Livewire::test(TransferManual::class)` kirim Konfirmasi Donasi (nominal, bukti) → tersimpan lewat
       `Donasi` seperti tes lama.
     - `test_gambar_qris_kanal_butuh_login`: `GET route('donasi.qris', $kanal)` sebagai tamu → redirect login; sebagai user → 200.
     - `test_rute_konfirmasi_lama_hilang`: `GET /donasi/konfirmasi` 404.
     Jalankan; harus GAGAL.
  2. `TransferManual` page (`$slug = 'transfer'`, judul dan label `Transfer Manual`, sort 4): bagian Kanal Donasi dari `⚡donasi.blade.php`
     lalu form dari `⚡konfirmasi-donasi.blade.php`, apa adanya. Di atas daftar tambahkan kalimat:
     `Untuk nominal sampai Rp10.000.000, Sedekah lewat QRIS lebih cepat karena tercatat otomatis.` dengan tautan `Sedekah` ke
     `Sedekah::getUrl()`.
  3. `⚡donasi.blade.php`: hapus bagian Sedekah QRIS (pindah di Task 4), Kanal Donasi, dan "Sudah transfer?". Tambahkan bagian pertama
     berjudul `Sedekah lewat QRIS` berisi `Sedekah Anda tercatat atas nama Anda dan tampil di daftar Donatur.` dan tombol utama
     `Sedekah Sekarang` (`href` = `Sedekah::getUrl()`). Bagian Kampanye tetap. Di akhir halaman satu baris:
     `Ingin transfer manual? Nomor rekening masjid tersedia di Dasbor sesudah Anda masuk.` dengan tautan `Transfer Manual` ke
     `TransferManual::getUrl()`.
  4. Rute: hapus `donasi.konfirmasi`; `donasi.qris` → `/donate/qris/{kanal}` dengan middleware `auth`; `donasi.bukti` →
     `/donate/attachments/{konfirmasi}` (middleware tetap).
  5. Jalankan; harus LULUS.
- **Kriteria selesai:** tes di atas lulus; tamu tidak bisa melihat nomor rekening atau gambar QRIS statis di URL publik mana pun.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DasborTransferTest|DonasiPublikTest|DonasiKonfirmasiTest|KonfirmasiDonasiResourceTest|BerandaTest"`
- **Di luar cakupan:** aturan verifikasi Konfirmasi Donasi oleh Bendahara, isi Kanal Donasi.

### Task 6: Relawan di Dasbor

- **Tujuan:** halaman relawan pindah ke `/dashboard/volunteer`, hanya terlihat untuk user yang punya baris Relawan.
- **Berkas:** `app/Filament/Pages/Dasbor/Relawan.php` + view (baru), `resources/views/pages/⚡relawan.blade.php` (hapus),
  `routes/web.php` (hapus `relawan`; `relawan.bukti` → `/volunteer/attachments/{klaim}`), `app/Filament/Pages/Dasbor/Akun.php` (tautan
  Relawan), `tests/Feature/RelawanPublikTest.php` (ubah ke `/dashboard/volunteer`).
- **Langkah:**
  1. Ubah `RelawanPublikTest` ke halaman baru dan tambah: `test_bukan_relawan_tidak_melihat_menu_dan_403`
     (`Relawan::canAccess()` false, `GET /dashboard/volunteer` 403, teks `Relawan` tidak ada di navigasi) dan `test_rute_relawan_lama_hilang`
     (`GET /relawan` 404). Jalankan; harus GAGAL.
  2. `Relawan` page (`$slug = 'volunteer'`, sort 5, `canAccess()` = user punya baris Relawan dengan syarat yang sama dengan `mount` lama):
     pindahkan seluruh logika dan markup `⚡relawan.blade.php` apa adanya (terima/tolak, pencairan, klaim, paginasi).
  3. Tautan `Relawan` di halaman Akun (Task 3 langkah 2) untuk user yang `Relawan::canAccess()`.
  4. Jalankan; harus LULUS.
- **Kriteria selesai:** semua tes Relawan lulus; halaman relawan tetap tidak pernah menampilkan nama penyumbang.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "Relawan"`
- **Di luar cakupan:** aturan relawan, menu Relawan pengurus.

### Task 7: Halaman Donatur pengganti Papan Sedekah

- **Tujuan:** `/donors` menampilkan ringkasan dan daftar polos Terbaru / Terbesar / Paling Rutin; podium, tingkat, grafik, Istiqomah,
  dan "Posisi Anda" dihapus dari halaman publik.
- **Berkas:** `app/Support/Qris/PapanSedekah.php` → `app/Support/Qris/DaftarDonatur.php`, `app/Enums/PeriodePapan.php` →
  `app/Enums/PeriodeDonatur.php`, `app/Enums/TingkatSedekah.php` (hapus), `resources/views/pages/⚡papan-sedekah.blade.php` →
  `resources/views/pages/⚡donatur.blade.php`, `routes/web.php` (nama rute `donatur`), semua pemanggil (`resources/views/**`,
  `database/seeders/SedekahQrisContohSeeder.php`), `tests/Feature/PapanSedekahTest.php` → `tests/Feature/DonaturTest.php`,
  `tests/Unit/TingkatSedekahTest.php` (hapus).
- **Interfaces (dipakai Task 8):**
  - `DaftarDonatur::terbaru(PeriodeDonatur $p, CarbonImmutable $kini, int $batas = 20): Collection` — baris `{nama: string, nominal: int,
    waktu: CarbonImmutable}`, terbaru dulu, sedekah lunas di periode itu; `nama` = `Hamba Allah` bila `sembunyikan_nama`.
  - `DaftarDonatur::terbesar(PeriodeDonatur $p, CarbonImmutable $kini, int $batas = 20): Collection` — `{urutan, nama, total}` (pengganti
    `terbanyak`, tanpa sedekah bertanda).
  - `DaftarDonatur::palingRutin(PeriodeDonatur $p, CarbonImmutable $kini, int $batas = 20): Collection` — `{urutan, nama, kali}` (pengganti
    `terajin`, tanpa sedekah bertanda).
  - `DaftarDonatur::ringkasan(PeriodeDonatur $p, CarbonImmutable $kini): array{total: int, donatur: int}` — semua sedekah lunas periode
    itu, **termasuk** bertanda Hamba Allah; `donatur` = jumlah user berbeda.
  - `DaftarDonatur::hambaAllah(...)` tetap (bentuk sama dengan sekarang).
  - `DaftarDonatur::urutanRutin(User $u, CarbonImmutable $kini): ?array{urutan: int, dari: int}` — urutan user di Paling Rutin **bulan
    ini** di antara semua user dengan sedekah lunas tidak bertanda; null bila user tidak punya.
  Urutan seri: nilai sama → urutan sama (perilaku `terajin`/`terbanyak` sekarang dipertahankan).
- **Langkah:**
  1. Tulis `DonaturTest` (pindahkan tes yang masih berlaku dari `PapanSedekahTest`):
     - `test_ringkasan_termasuk_hamba_allah`: 2 sedekah bernama Rp10.000 dan Rp20.000 dari 2 user + 1 bertanda Rp5.000 dari user ke-3 →
       `ringkasan` = `{total: 35000, donatur: 3}`.
     - `test_terbaru_urut_waktu_dan_menyamarkan_nama`, `test_terbesar_tanpa_bertanda`, `test_palingrutin_hitung_kali`,
       `test_urutan_rutin_user` (user ke-2 dari 3 → `{urutan: 2, dari: 3}`).
     - `test_halaman_donatur`: `GET /donors` 200 sebagai tamu; memuat `Donatur Masjid Bukit Palma`, tab `Terbaru`, `Terbesar`,
       `Paling Rutin`, periode `Pekan ini`, `Bulan ini`, `Sepanjang masa`; **tidak** memuat `Perunggu`, `Perak`, `Emas`, `Berlian`,
       `Istiqomah`, `Perlombaan`, `Terajin`, `Posisi Anda`.
     - `test_ringkasan_tampil`: untuk data di atas pada November 2026 tampil `Rp35.000 dari 3 donatur · November 2026`.
     Jalankan; harus GAGAL.
  2. Ganti nama kelas dan enum; hapus `istiqomah`, `grafik`, `tingkat`, `posisi`, dan `TingkatSedekah`; tambah `terbaru`, `ringkasan`,
     `urutanRutin`.
  3. `⚡donatur.blade.php` (judul halaman dan `<title>`: `Donatur Masjid Bukit Palma`): baris ringkasan
     `Rp{total} dari {donatur} donatur · {label}` dengan label `November 2026` (bulan, nama bulan Indonesia + tahun), `pekan ini`, atau
     `sepanjang masa`; tab `Terbaru` (bawaan), `Terbesar`, `Paling Rutin`; periode `Pekan ini`, `Bulan ini` (bawaan), `Sepanjang masa`;
     keduanya `#[Url]` dengan nilai `terbaru|terbesar|rutin` dan `pekan|bulan|semua`. Daftar bernomor: Terbaru = nama, nominal, waktu
     (`30 Nov 2026, 14.05`); Terbesar = urutan, nama, total rupiah; Paling Rutin = urutan, nama, `{n} kali`. Baris Hamba Allah:
     `Hamba Allah: {n} sedekah, Rp{total}`. Kosong: `Belum ada sedekah pada periode ini.` Catatan bawah:
     `Hanya sedekah lewat website yang dihitung.`
  4. Rute `donatur` (`/donors`); perbarui semua tautan ke Papan Sedekah dengan teks `Donatur`.
  5. Jalankan; harus LULUS.
- **Kriteria selesai:** `DonaturTest` lulus; `git grep -n -E "PapanSedekah|TingkatSedekah|PeriodePapan|papan-sedekah" -- app resources database tests` kosong.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DonaturTest|SedekahQrisContohSeederTest|BerandaTest"`
- **Di luar cakupan:** VA di daftar Donatur (belum ada), tampilan.

### Task 8: Ringkasan Dasbor dan jembatan di situs publik

- **Tujuan:** Ringkasan jamaah berisi angka netral sedekah dan kartu Relawan; situs publik menampilkan `Masuk` atau `Dasbor` + inisial.
- **Berkas:** `app/Filament/Widgets/{SedekahSaya,RelawanSaya}.php` + view (baru), `resources/views/layouts/app.blade.php`,
  `tests/Feature/DasborRingkasanTest.php` (baru), `tests/Feature/PublicPagesTest.php`.
- **Langkah:**
  1. Tulis `DasborRingkasanTest`:
     - `test_sedekah_saya`: user dengan 4 sedekah lunas bulan ini total Rp350.000 → `/dashboard` memuat
       `Bulan ini: 4 kali sedekah · Rp350.000` dan `Urutan Anda di Paling Rutin bulan ini: ke-{k} dari {m}` sesuai
       `DaftarDonatur::urutanRutin`; tombol `Sedekah Sekarang` ke `Sedekah::getUrl()`.
     - `test_belum_sedekah`: tanpa sedekah → `Anda belum bersedekah lewat website bulan ini.`
     - `test_kartu_relawan`: user relawan nomor 3 → memuat `Anda terdaftar sebagai Relawan 003.` dan tautan `Buka halaman Relawan`;
       user lain tidak.
     - `test_menu_publik_tamu_dan_login`: tamu di `/` melihat `Masuk`, tidak melihat `Dasbor`; user login melihat tautan `Dasbor` ke
       `/dashboard` dan tombol `Keluar`, tidak melihat `Akun Saya`, `Relawan`, atau `Panel`.
     Jalankan; harus GAGAL.
  2. Widget `SedekahSaya` (semua user, sort 1) dan `RelawanSaya` (`canView` = `Relawan::canAccess()`, sort 2) dengan teks di atas;
     daftarkan di `Ringkasan`. Widget pengurus yang ada tetap dengan `canView` masing-masing.
  3. `layouts/app.blade.php`: tamu → `Masuk`; login → satu tautan `Dasbor` (`href="/dashboard"` lewat
     `Ringkasan::getUrl()`, tanpa `wire:navigate` karena beda layout) dengan lingkaran inisial (huruf pertama Nama Lengkap, kapital,
     `aria-hidden="true"`) dan form `Keluar`. Hapus tautan `Panel`, `Akun Saya`, `Relawan`. Tambahkan tautan `Donatur` di kaki halaman.
  4. Jalankan; harus LULUS.
- **Kriteria selesai:** `DasborRingkasanTest` lulus; `git grep -n -E ">Panel<" -- resources/views` kosong.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DasborRingkasanTest|PublicPagesTest|DasborTest"`
- **Di luar cakupan:** bilah bawah HP dan menu "Lainnya" (tahap redesain).

### Task 9: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh) dan lint Pint lewat skrip yang sama (skill vm-test).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed/skipped dicatat di log.

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->

- Task 1: SELESAI | commit 810dba8 | `sh scripts/vm-test.sh --filter "RuteInggrisTest|PublicPagesTest|KontenPublikTest|KeuanganPublikTest|PanelAccessTest"` → Tests: 48 passed (438 assertions); `sh scripts/vm-test.sh` → Tests: 811 passed (11866 assertions), Pint PASS (314 files) | merah dulu (26727be): RuteInggrisTest 21 failed (21 assertions) — path masih Bahasa Indonesia
- Task 2: SELESAI | commit defb866 | `sh scripts/vm-test.sh --filter "DasborAksesTest|PanelAccessTest|DasborTest|GoogleLoginTest"` → Tests: 55 passed (313 assertions); `sh scripts/vm-test.sh` → Tests: 840 passed (11930 assertions), Pint PASS (316 files) | merah dulu (871ebfa): DasborAksesTest & PanelAccessTest 34 failed, 2 passed (69 assertions) — `/dashboard` belum ada dan slug masih Bahasa Indonesia; `Ringkasan` pakai `$slug = 'dashboard'` agar nama rute `filament.panel.pages.dashboard` tetap ada sampai Task 8
- Task 3: BLOCKED | (1) `DasborDataDiriTest` menguji `GET /dashboard/donations` & intended redirect ke sana, padahal halaman `Riwayat` (`/dashboard/donations`) baru dibuat di Task 4 (di Task 3 mengembalikan 404 tanpa menjalankan `PastikanDataDiri`): pakai rute yang sudah ada di Task 3 (`/dashboard`, `/dashboard/transactions`, atau `/donasi/konfirmasi`) lalu uji `/dashboard/donations` di Task 4, atau buat `Riwayat`/stub dulu? (2) Menghapus `route('akun')` di Task 3 membuat `resources/views/pages/⚡privasi.blade.php:87` (`GET /privacy` 500 `RouteNotFoundException`; berkas tidak disebut di Task 3–8) dan `resources/views/pages/⚡konfirmasi-donasi.blade.php:133` (baru dihapus di Task 5) error: apakah `⚡privasi.blade.php:87` diubah ke `Akun::getUrl()` tanpa `wire:navigate` (dengan label `Akun` atau `Dasbor`?) dan `⚡konfirmasi-donasi.blade.php:133` sementara ke `Akun::getUrl()`/`Ringkasan::getUrl()`, atau `route('akun')` tetap dipertahankan sementara? (3) `DataDiriTest` & `GoogleLoginTest:348-349` (Kriteria selesai Task 3) menguji `Riwayat Donasi`/`batalkan` pada Akun (baru pindah ke Task 4) dan tautan `Akun Saya` di `layouts/app.blade.php` (baru diubah di Task 8): apakah tes bagian riwayat dan kop `Akun Saya` dihapus dari `DataDiriTest` & `GoogleLoginTest` sekarang? (4) Pada `Akun`: apakah `simpan()` hanya `redirectIntended(Ringkasan::getUrl())` bila sebelumnya `! $this->dataDiriLengkap` (jika sudah lengkap tetap di halaman dengan `'Data Diri diperbarui.'` sesuai `DataDiriTest:403`), dan apakah judul halaman dinamis (`Lengkapi Data Diri` / `Akun`) tanpa `<h1>` ganda di `akun.blade.php` atau tetap `$title = 'Akun'`?
- Jawaban Claude untuk Task 3 BLOCKED: (1) Di Task 3 uji gerbang memakai `/dashboard` (semua user) dan `/dashboard/transactions`
  (user Bendahara); tes intended: kunjungi `/dashboard/transactions` sebagai Bendahara tanpa Data Diri, simpan di Akun, redirect ke
  `/dashboard/transactions`. Pemeriksaan `/dashboard/donations` dipindah ke `DasborSedekahTest` di Task 4. (2) Task 3 mengganti
  **semua** `route('akun')` di berkas mana pun menjadi `Akun::getUrl()` tanpa `wire:navigate`, label tetap seperti sekarang (Task 8
  mengganti menu publik); `⚡privasi.blade.php` boleh diubah untuk ini. Di `⚡donasi.blade.php` hapus pengisian
  `sembunyikan_nama` dari user (bawaan `false`). Tes yang rusak karena Task 3 boleh diubah di Task 3. (3) Ya: hapus pemeriksaan bagian
  riwayat dari `DataDiriTest` dan `GoogleLoginTest` sekarang (diuji ulang di Task 4); pemeriksaan teks `Akun Saya` di kop tetap
  (tautannya hanya berganti URL). (4) `simpan()` memanggil `redirect()->intended(Ringkasan::getUrl())` hanya bila Data Diri belum
  lengkap sebelum disimpan; bila sudah lengkap tetap di halaman dengan pesan `Data Diri diperbarui.`. `$title = 'Akun'` statis; di
  view tidak ada `<h1>` (judul halaman dari Filament), bagian form berjudul `<h2>` `Data Diri`.
- Catatan Claude: run Task 3 pertama terputus (agy berhenti saat tes VM berjalan di latar belakang) sesudah commit tes merah `3e6dce8`;
  perubahan implementasi Task 3 masih **belum di-commit** di working tree. Implementer berikutnya: periksa `git status` dan `git diff`,
  lanjutkan dari perubahan itu (jangan dibuang), dan jalankan semua perintah `ssh vmtest` secara sinkron.
- Di luar cakupan terlihat: menghapus `route('akun')` dan `users.sembunyikan_nama` di Task 3 sebelum Task 4–8 juga memengaruhi `resources/views/pages/⚡donasi.blade.php:33` (`Auth::user()->sembunyikan_nama`) serta tes `QrisSkemaTest:214-228`, `PapanSedekahTest:866-982`, `SedekahQrisPublikTest:166`, `PrivasiTest:18,81`, `DataJamaahTest:301-413`, `DonasiPublikTest:415-710`, `KonfirmasiDonasiResourceTest:601`, `RelawanPublikTest:92`, `PublicPagesTest:121` (tidak disentuh)
- Task 3: SELESAI | commit 427ba60 | `sh scripts/vm-test.sh --filter "DasborDataDiriTest|DataDiriTest|GoogleLoginTest|DasborAksesTest"` → Tests: 69 passed (451 assertions); `sh scripts/vm-test.sh` → Tests: 840 passed (11888 assertions), Pint PASS (319 files) | merah dulu (74135b3, lanjutan 3e6dce8): 26 failed, 14 passed (101 assertions) — Class "App\Filament\Pages\Dasbor\Akun" not found; implementasi di d9a9319; tes terdampak disesuaikan di 74135b3, d4bf3fa, 427ba60
- Task 4: SELESAI | commit 04d6a2c | `sh scripts/vm-test.sh --filter "DasborSedekahTest|SedekahQrisLayananTest|BsiTiruanTest|QrisStatisMasjidTest"` → Tests: 28 passed (319 assertions); `sh scripts/vm-test.sh` → Tests: 843 passed (11960 assertions), Pint PASS (321 files) | merah dulu (f81822e): 13 failed, 15 passed (114 assertions) — Class "App\Filament\Pages\Dasbor\Sedekah" dan "Riwayat" not found; implementasi di 9330858; tes disesuaikan di f81822e, 85df688, 04d6a2c
- Task 5: BLOCKED | (1) Pada `TransferManual::simpan()`, sesudah konfirmasi tersimpan (`⚡konfirmasi-donasi.blade.php:134` saat ini ke `Akun::getUrl()` karena diubah di Task 3 sebelum `Riwayat` ada), apakah redirect diarahkan ke `Riwayat::getUrl()` (tempat `Riwayat Donasi` dan `#status-riwayat`) atau tetap ke `Akun::getUrl()`? (2) Menghapus `donasi.konfirmasi` membuat tautan `Kirim Konfirmasi Donasi` di `resources/views/filament/pages/dasbor/riwayat.blade.php:99-106` (berkas tidak disebut di Task 5) tersembunyi karena `@if (Route::has('donasi.konfirmasi'))`, dan `resources/views/filament/pages/dasbor/sedekah.blade.php:94` masih berbunyi `silakan transfer ke rekening di bawah.`: apakah `riwayat.blade.php` diubah menaut ke `TransferManual::getUrl()`, dan apakah `sedekah.blade.php:94` dibiarkan atau diubah agar menaut ke `TransferManual::getUrl()`? (3) Karena `donasi.qris` sekarang memakai middleware `auth`, apakah `DonasiController::qris()` tetap memakai `responGambarPublik()` (`Cache-Control: public, max-age=3600`, diuji di `DonasiMasterTest:860-862`) atau diubah ke `Cache-Control: private, max-age=3600` (beserta penyesuaian `DonasiMasterTest`)? (4) `DataDiriTest` (`185-208, 497-515`) masih memanggil `route('donasi.konfirmasi')` dan `DonasiMasterTest` (`856-903, 1044, 1181`) masih mengakses `route('donasi.qris')` tanpa login serta memeriksa `Kanal Pertama/Kedua` di `route('donasi')`: apakah `DataDiriTest` dan `DonasiMasterTest` disesuaikan ke `TransferManual::getUrl()` / `actingAs` di Task 5 ini, dan tes Kanal/Konfirmasi di `DonasiPublikTest` dipindah ke `DasborTransferTest`?
- Di luar cakupan terlihat: app/Support/Qris/SedekahQrisLayanan.php:82 masih menyebut "silakan transfer ke rekening di bawah" pada pesan galat batas nominal QRIS (tidak disentuh)
- Task 5: SELESAI | commit 80c736a | `sh scripts/vm-test.sh --filter "DasborTransferTest|DonasiPublikTest|DonasiKonfirmasiTest|KonfirmasiDonasiResourceTest|BerandaTest"` → Tests: 68 passed (732 assertions); `sh scripts/vm-test.sh` → Tests: 848 passed (12027 assertions), Pint PASS (323 files) | lanjutan run sebelumnya (tes merah di 5e78c23); implementasi di 65dad9f (termasuk pembaruan `sedekah.blade.php` untuk R2, `riwayat.blade.php`, dan `DonasiController::qris()` `private`); asersi tautan inline & scoping form `DasborTransferTest` disesuaikan di 80c736a
- Task 6: SELESAI | commit ef4c4fd | `sh scripts/vm-test.sh --filter "Relawan"` → Tests: 74 passed (1266 assertions); `sh scripts/vm-test.sh` → Tests: 850 passed (12052 assertions), Pint PASS (324 files) | merah dulu (daad3d2): 11 failed, 63 passed (1085 assertions) — Class "App\Filament\Pages\Dasbor\Relawan" not found; implementasi di 3faba4b dan perbaikan Pint di ef4c4fd
- Task 7: BLOCKED | (1) Pada `DaftarDonatur::terbesar`, `palingRutin`, dan `urutanRutin`, "Urutan seri: nilai sama → urutan sama (perilaku `terajin`/`terbanyak` sekarang dipertahankan)" bertentangan karena `PapanSedekah::terajin`/`terbanyak` saat ini tidak mengembalikan `urutan` dan `PapanSedekah::posisi()` memakai `$indeks + 1` (1, 2, 3 berurutan, seri dipecah `MIN(lunas_at)` lalu `user_id`): pilih (A) peringkat kompetisi standar dengan `urutan` sama saat nilai sama (`1, 2, 2, 4`; urutan baris tetap `pertama_at` lalu `user_id`, berlaku juga di `urutanRutin`), (B) peringkat padat (`1, 2, 2, 3`), atau (C) tetap `1, 2, 3, 4` berurutan seperti `posisi()` lama? (2) Pada `resources/views/filament/pages/dasbor/sedekah.blade.php:23,266` (sekarang `Lihat Papan Sedekah`, diuji di `DasborSedekahTest:327,404`), apakah teks tautan diganti menjadi (A) `Lihat Donatur` atau (B) `Donatur`? (3) Pada `resources/views/pages/⚡donatur.blade.php`: (a) karena `$tab` memakai `#[Url]`, apakah hanya panel tab aktif yang dirender dan `SedekahQrisContohSeederTest:171-177` diperbarui untuk mengecek `?tab=terbesar` (karena user ke-7 berada di luar 20 baris Terbaru), atau tetap merender ketiga panel di DOM sekaligus? (b) apakah baris `Hamba Allah: {n} sedekah, Rp{total}` tampil tanpa akhiran periode (persis langkah 3, berbeda dari `{{ $labelPeriode }}` di `⚡papan-sedekah.blade.php:542`) dan tampil di semua tab (termasuk Terbaru) atau hanya di Terbesar dan Paling Rutin? (4) Kriteria selesai mensyaratkan `git grep -n -E "PapanSedekah|TingkatSedekah|PeriodePapan|papan-sedekah" -- app resources database tests` kosong, sedangkan `tests/Feature/RuteInggrisTest.php:58` berisi `'/papan-sedekah'` untuk menguji 404 path lama: apakah `'/papan-sedekah'` di `RuteInggrisTest.php:58` dihapus, atau tetap dipertahankan (dikecualikan dari pemeriksaan grep)?
- Task 7: SELESAI | commit 9bc2c16 | `sh scripts/vm-test.sh --filter "DonaturTest|SedekahQrisContohSeederTest|BerandaTest"` → Tests: 30 passed (1763 assertions); `sh scripts/vm-test.sh` → Tests: 842 passed (11962 assertions), Pint PASS (322 files) | merah dulu (7b0c98d): 17 failed, 34 passed (1684 assertions) — Class "App\Support\Qris\DaftarDonatur" not found dan Route [donatur] not defined; implementasi di 9bc2c16; grep `PapanSedekah|TingkatSedekah|PeriodePapan|papan-sedekah` (kecuali `RuteInggrisTest.php`) kosong
- Task 8: SELESAI | commit 7329457 | `sh scripts/vm-test.sh --filter "DasborRingkasanTest|PublicPagesTest|DasborTest"` → Tests: 16 passed (273 assertions); `sh scripts/vm-test.sh` → Tests: 846 passed (12032 assertions), Pint PASS (325 files) | merah dulu (7a1d7d4): 6 failed, 10 passed (208 assertions) — Class "App\Filament\Widgets\SedekahSaya" & "RelawanSaya" not found serta tautan "Dasbor" & "Donatur" belum ada di tata letak; implementasi di b7f7f7a dan penyesuaian `assertDontSeeText('Panel')` pada tes beranda di 7329457; `git grep -n -E ">Panel<" -- resources/views` kosong
- Task 9: SELESAI | commit e1aa089 | `sh scripts/vm-test.sh` → Tests: 846 passed (12032 assertions), 0 failed, 0 skipped, Pint PASS (325 files) | suite penuh dan Pint di VM pada HEAD e1aa089 (tanpa perubahan kode)
- R3: SELESAI | commit 5278249 | `sh scripts/vm-test.sh --filter DasborTransferTest` → Tests: 17 passed (251 assertions); `sh scripts/vm-test.sh` → Tests: 847 passed (12034 assertions), 0 failed, 0 skipped, Pint PASS (325 files) | merah dulu (a355a3e): 1 failed, 16 passed (251 assertions) — `test_qris_kanal_dengan_rekening_nonaktif_404` menerima 200 alih-alih 404; perbaikan di `DonasiController::qris()` (`5278249`) memeriksa `$kanal->rekening?->aktif`
- R4: SELESAI | commit 632328c | `sh scripts/vm-test.sh --filter DasborRingkasanTest` → Tests: 5 passed (64 assertions); `sh scripts/vm-test.sh` → Tests: 848 passed (12038 assertions), Pint PASS (325 files) | merah dulu (63215f4): 1 failed, 4 passed (62 assertions) — `test_nama_dari_data_diri` menemukan `AccountWidget` di `/dashboard`; implementasi `HasName::getFilamentName()` pada `User` dan penghapusan `AccountWidget` di `PengurusPanelProvider` (`632328c`)
- Di luar cakupan terlihat: resources/views/filament/pages/tutup-buku-page.blade.php:87 menampilkan `$item->penutup?->name` alih-alih `nama_lengkap` pada tabel riwayat tutup buku (tidak disentuh)
- R5: SELESAI | commit 5eb7ca1 | `sh scripts/vm-test.sh --filter DasborAksesTest` → Tests: 30 passed (66 assertions); `sh scripts/vm-test.sh` → Tests: 849 passed (12041 assertions), Pint PASS (325 files) | merah dulu (2138b57): 1 failed, 29 passed (65 assertions) — `test_kunjungi_situs_bukan_navigasi_spa` mendapati `FilamentView::hasSpaMode(url('/'))` bernilai `true`; penambahan `->spaUrlExceptions(fn (): array => [url('/')])` pada `PengurusPanelProvider` (`5eb7ca1`)
- R6: SELESAI | commit 4ab8b42 | `sh scripts/vm-test.sh --filter DonaturTest` → Tests: 13 passed (176 assertions); `sh scripts/vm-test.sh` → Tests: 850 passed (12054 assertions), 0 failed, 0 skipped, Pint PASS (325 files) | merah dulu (11ef878): 1 failed, 12 passed (165 assertions) — `test_terbaru_tanpa_nomor_urut` mendapati `#panel-terbaru` masih memakai `<ol>`; tab Terbaru di `resources/views/pages/⚡donatur.blade.php` diubah menjadi `<ul>` tanpa nomor urut dan `DaftarDonatur::ambilBarisPeringkat` serta docblock-nya diganti menjadi `ambilBarisUrutan` / `daftar itu` (`4ab8b42`)
- Di luar cakupan terlihat: tests/Feature/DasborRingkasanTest.php:71-72,96-99 (`$peringkatSatu`, `$peringkatTiga`) dan tests/Feature/DonaturTest.php:258,513-607 (`Jamaah Peringkat Satu..Empat`) masih memakai kata `peringkat` di variabel/nama data uji (tidak disentuh)
- R7: SELESAI | commit 33e155a | `sh scripts/vm-test.sh --filter DasborTransferTest` → Tests: 18 passed (255 assertions); `sh scripts/vm-test.sh` → Tests: 851 passed (12058 assertions), 0 failed, 0 skipped, Pint PASS (325 files) | merah dulu (092940e): 1 failed, 17 passed (252 assertions) — `test_qris_kanal_tanpa_data_diri_ke_akun` menerima 200 alih-alih redirect ke `Akun::getUrl()`; penambahan middleware `['auth', 'data-diri']` pada rute `donasi.qris` (`33e155a`) serta penyesuaian `DonasiMasterTest::test_qris_butuh_login` memakai user dengan Data Diri lengkap (`092940e`)
- Di luar cakupan terlihat: routes/web.php:26-28 (`relawan.bukti` hanya memakai `middleware('auth')`, belum memakai `'data-diri'` seperti `donasi.bukti` dan `donasi.qris`; tidak disentuh)

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->
- R3 (Kecil, reviewer Task 5): `DonasiController::qris()` hanya memeriksa `$kanal->aktif`, tidak `$kanal->rekening?->aktif` seperti
  `TransferManual::daftarKanal()` → samakan syaratnya (404 bila Rekening nonaktif) + tes | status: selesai (5278249)
- R2 (Kecil, reviewer Task 4): teks bantuan nominal di Sedekah masih menyebut rekening di bawah → dikerjakan di Task 5 (jawaban
  BLOCKED butir 2) | status: selesai (Task 5)
- R1 (Penting, reviewer Task 2): `Dockerfile` tahap `assets` menjalankan `npm run build` tanpa `vendor/`, padahal tema Dasbor mengimpor
  `vendor/filament/.../theme.css` → tahap `vendor` baru dipakai `assets` dan `app` | status: selesai (ebc4956; build tahap assets lulus di VM)
- R4 (Penting, review spek; spek 18 "bukan nama Google"): Filament menampilkan `users.name` (nama Google) di `AccountWidget` dan menu
  pengguna → `User` mengimplementasikan `Filament\Models\Contracts\HasName` dengan `getFilamentName(): string` = `$this->nama_lengkap`
  (accessor `namaLengkap` yang ada); hapus `AccountWidget` dari `->widgets([...])` di `PengurusPanelProvider` (Ringkasan sudah punya
  widget sendiri). Inisial di `layouts/app.blade.php` tetap dari `nama_lengkap`. Tes `DasborRingkasanTest::test_nama_dari_data_diri`:
  user `name = 'Nama Google'` dengan Jamaah `nama = 'Nama Lengkap Contoh'` → `GET /dashboard` memuat `Nama Lengkap Contoh` dan tidak
  memuat `Nama Google` | status: selesai (632328c)
- R5 (Penting, review spek): panel memakai `->spa()`, jadi tautan `Kunjungi Situs` mendapat `wire:navigate` dan membuka situs publik
  (layout lain) lewat navigasi SPA → tambah `->spaUrlExceptions(fn (): array => [url('/')])` di `PengurusPanelProvider`. Tes
  `DasborAksesTest::test_kunjungi_situs_bukan_navigasi_spa`: HTML `/dashboard` memuat `<a` dengan `href` = `url('/')` dan label
  `Kunjungi Situs` tanpa atribut `wire:navigate` (`\Filament\Support\Facades\FilamentView::hasSpaMode(url('/'))` false) | status: selesai (5eb7ca1)
- R6 (Kecil, review spek; spek 9 "Terbaru (sedekah terakhir: nama, nominal, waktu)"): tab Terbaru di `⚡donatur.blade.php` tidak memakai
  nomor urut (daftar tanpa nomor, `<ul>` bukan `<ol>`); juga ganti nama `DaftarDonatur::ambilBarisPeringkat` menjadi `ambilBarisUrutan`
  (glosarium: hindari "peringkat") dan kata "peringkat" di docblock. Tes `DonaturTest::test_terbaru_tanpa_nomor_urut` | status: selesai (4ab8b42)
- R7 (Kecil, review spek): `donasi.qris` (`/donate/qris/{kanal}`) memakai middleware `['auth', 'data-diri']` seperti `donasi.bukti`.
  Tes di `DasborTransferTest`: user dengan Data Diri belum lengkap → redirect ke `Akun::getUrl()` | status: selesai (33e155a)
- Catatan perapian (Kecil, review standar, ditunda ke tahap redesain karena markup dan logikanya dipindah apa adanya): parsing nominal
  tiga versi (`Sedekah::buatQris`, `TransferManual::simpan`, `Relawan::bacaInputNominal`) → satu pembantu di `Rupiah`; aturan unggah bukti
  dan `kolomUntukGalat*` disalin di beberapa halaman Dasbor; `discoverPages` ganda dan widget Ringkasan yang ditambah manual di
  `PengurusPanelProvider`/`Ringkasan`; `SedekahSaya` mengulang kueri `DaftarDonatur`. | status: terbuka (perapian nanti)

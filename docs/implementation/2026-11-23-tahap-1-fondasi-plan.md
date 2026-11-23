# Tahap 1: Fondasi — rencana

- **Branch:** `feat/tahap-1-fondasi` (dibuat Claude dari `main` `27fe7ab`)
- **Status:** selesai, di-review (code review + review keamanan, R1–R5 selesai); suite VM b5a7768: 51 passed, Pint PASS
- **Hasil:** merge lokal ke `main` (`aafadb1`, lalu `c4da733` dengan proxy tepercaya + `compose.yaml`; suite 53 passed).
  Deploy uji `https://masjid.thelol.me` di `c4da733` (2026-11-24). Login Google belum bisa dicoba: menunggu OAuth
  client dari pemilik. Uji subdomain Hostinger belum (**Butuh pemilik**).
- **Keputusan sumber:** grilling 2026-11-23 → `docs/superpowers/specs/2026-11-23-rilis-1-design.md` (tahap 1),
  ADR `docs/adr/0001-livewire-dan-filament.md` dan `docs/adr/0002-login-google-dan-peran-tetap.md`,
  glosarium `CONTEXT.md`.

## Konteks untuk AG

Website Masjid Bukit Palma Surabaya. Kerangka sudah dibuat Claude (Task 0, sudah di branch): Laravel 13.43,
Livewire 4.4, Filament 5.12 (panel di `app/Providers/Filament/AdminPanelProvider.php`), Laravel Socialite 5.33,
Tailwind 4 lewat Vite, PHPUnit 12, dan `scripts/vm-test.sh` (PHP 8.4 + MariaDB 11.8). Tahap ini membangun:
Peran pengurus, login hanya lewat Google, panel pengurus dengan pengelolaan Peran, tata letak publik, dan
halaman beranda, profil, dan jadwal sholat.

Aturan:
- **Bahasa:** semua teks yang dilihat orang dalam bahasa Indonesia. Istilah mengikuti `CONTEXT.md` (Jamaah,
  Pengurus, Peran). Kode (kelas, metode) boleh bahasa Inggris, kecuali nama yang disebut persis di rencana ini.
- **Satu pola:** halaman publik = Livewire 4 page component (`Route::livewire(..., 'pages::...')`, berkas
  `resources/views/pages/⚡<nama>.blade.php`); panel = Filament 5. Tanpa paket Composer/npm baru.
- **Tanpa password:** tidak ada form password di mana pun. Login hanya Google.
- **Tampilan:** belum ada `DESIGN.md`. Pakai Tailwind seminimal mungkin dan netral (tipografi rapi, jarak
  lega, mobile dulu, HTML semantik, fokus keyboard terlihat). Jangan menciptakan arah visual (warna merek,
  ilustrasi, gradien). `modern-web-guidance` **dilewati** di tahap ini (perintah `npx` menggantung di sesi AG);
  review UI dikerjakan Claude sesudah AG.
- **Migrasi:** proyek baru tanpa data; migrasi bawaan `0001_01_01_000000_create_users_table.php` boleh diubah
  langsung (tidak perlu migrasi baru untuk tabel `users`).
- **Tes:** PHPUnit (`tests/Feature`, `tests/Unit`), `RefreshDatabase` untuk tes yang memakai database. Rujukan
  API pustaka lewat MCP `context7` (Livewire `/livewire/livewire/v4.4.8`, Filament
  `/filamentphp/filament/v5.1.1`, Socialite `/laravel/socialite`).
- Tes `tests/Feature/ExampleTest.php` dan `tests/Unit/ExampleTest.php` bawaan dihapus di Task 2.

## Review Focus

1. Akun Google dengan email belum terverifikasi (`email_verified` false di data mentah Google) → ditolak,
   tidak ada user dibuat. Tes di Task 3.
2. User yang dibuat lewat `mbp:admin` (hanya email) lalu login Google dengan email yang sama (beda huruf
   besar/kecil) → akun yang sama ditautkan, tidak ada duplikat. Tes di Task 3.
3. Admin mencabut Peran Admin dari dirinya sendiri → ditolak, supaya panel tidak terkunci. Tes di Task 5.
4. Jamaah tanpa Peran membuka `/panel` → 403, bukan redirect berulang. Tes di Task 5.
5. Orang membatalkan di layar Google (`?error=access_denied`) atau state tidak cocok → kembali ke `/masuk`
   dengan pesan, bukan error 500. Tes di Task 3.

## Task

### Task 1: Peran dan kolom user

- **Tujuan:** user menyimpan Google ID, avatar, dan daftar Peran; Peran tetap sebagai enum.
- **Berkas:** `app/Enums/Role.php` (baru), `app/Models/User.php`, `database/migrations/0001_01_01_000000_create_users_table.php`,
  `database/factories/UserFactory.php`, `config/app.php`, `tests/Unit/RoleTest.php`, `tests/Feature/UserRolesTest.php`
- **Interfaces (Produces):**
  - `enum App\Enums\Role: string` dengan case dan nilai persis: `Admin='admin'`, `Pimpinan='pimpinan'`,
    `Bendahara='bendahara'`, `StafKeuangan='staf_keuangan'`, `PanitiaZakat='panitia_zakat'`,
    `Sekretariat='sekretariat'`, `Publikasi='publikasi'`, `DataJamaah='data_jamaah'`,
    `Inventaris='inventaris'`; metode `label(): string` → `Admin`, `Pimpinan`, `Bendahara`, `Staf Keuangan`,
    `Panitia Zakat`, `Sekretariat`, `Publikasi`, `Data Jamaah`, `Inventaris`. Jamaah bukan case: setiap user
    yang login adalah Jamaah.
  - Tabel `users`: `id`, `name`, `email` (unik), `google_id` (string, unik, nullable), `avatar` (string
    nullable), `roles` (json, default `[]`), `remember_token`, timestamps. Kolom `password` dan
    `email_verified_at` dihapus; tabel `password_reset_tokens` dihapus dari migrasi (tabel `sessions` tetap).
  - `User`: cast `roles` → `AsEnumCollection::of(Role::class)`; `hasRole(Role $role): bool`;
    `isPengurus(): bool` (punya minimal satu Peran); mutator/penyimpanan `email` selalu huruf kecil.
  - `UserFactory`: tanpa password; state `withRoles(Role ...$roles)`.
  - `config/app.php`: `timezone` = `Asia/Jakarta`, `locale` default `id`.
- **Langkah:**
  1. Tes `RoleTest::test_labels_are_indonesian` (label tiap case sesuai daftar di atas) dan `UserRolesTest`:
     `test_new_user_has_no_roles`, `test_has_role`, `test_is_pengurus_needs_a_role`,
     `test_email_is_stored_lowercase` (`User::factory()->create(['email' => 'Ali@Gmail.com'])` → `ali@gmail.com`).
     Jalankan di VM, harus GAGAL karena `App\Enums\Role` belum ada.
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** kedua kelas tes lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "RoleTest|UserRolesTest"`
- **Di luar cakupan:** login, panel.

### Task 2: Tata letak publik, beranda, profil

- **Tujuan:** kerangka halaman publik dengan navigasi `wire:navigate`, plus halaman beranda dan profil.
- **Berkas:** `config/masjid.php` (baru), `resources/views/layouts/app.blade.php` (baru),
  `resources/views/pages/⚡beranda.blade.php`, `resources/views/pages/⚡profil.blade.php` (baru),
  `routes/web.php`, `resources/views/welcome.blade.php` (hapus), `tests/Feature/ExampleTest.php` dan
  `tests/Unit/ExampleTest.php` (hapus), `tests/Feature/PublicPagesTest.php`
- **Interfaces (Produces):**
  - `config('masjid')`: `nama` = `Masjid Bukit Palma`, `alamat` = `Jl. Bukit Palma, Citraland Utara, Pakal,
    Surabaya 60197`, `lat` = `-7.2515512`, `lng` = `112.6316262`, `tahun_berdiri` = `2008`, `luas_tanah_m2` =
    `720`, `luas_bangunan_m2` = `350`, `status_tanah` = `Hibah dari Citraland`.
  - Layout `layouts::app`: `<html lang="id">`, judul `{{ $title }} — Masjid Bukit Palma` (beranda: nama masjid
    saja), header berisi nama masjid + navigasi (Beranda, Profil, Jadwal Sholat; link "Masuk" untuk tamu, atau
    nama user + tombol "Keluar" untuk yang login, plus link "Panel" bila `isPengurus()`), semua link internal
    memakai `wire:navigate`, `<main>`, footer berisi alamat. Navigasi aktif ditandai `aria-current="page"`.
  - Route bernama: `beranda` (`/`), `profil` (`/profil`). Route `jadwal-sholat`, `login`, `logout` dibuat di
    task lain. Bila route-nya belum ada, link di layout memakai `Route::has()` supaya layout tidak error.
- **Langkah:**
  1. Tes `PublicPagesTest`: `test_beranda_shows_masjid_name` (GET `/` → 200, berisi `Masjid Bukit Palma`),
     `test_profil_shows_facts` (GET `/profil` → 200, berisi `2008`, `720`, `350`, `Hibah dari Citraland`),
     `test_navigation_uses_wire_navigate` (HTML `/` berisi `href="` + `route('profil')` + `"` dan
     `wire:navigate`). Hapus kedua `ExampleTest`. Jalankan, harus GAGAL (route `profil` tidak ada).
  2. Implementasi. Beranda berisi nama masjid, alamat, dan tempat untuk ringkasan jadwal hari ini (diisi
     Task 7). Profil berisi fakta dari `config('masjid')` dalam daftar definisi (`<dl>`).
  3. Tes lulus.
- **Kriteria selesai:** `PublicPagesTest` lulus; `welcome.blade.php` dan kedua `ExampleTest` sudah dihapus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter PublicPagesTest`
- **Di luar cakupan:** pengisian profil lewat panel (tahap 4), arah visual.

### Task 3: Login dengan Google

- **Tujuan:** siapa pun bisa masuk dengan akun Google dan menjadi Jamaah.
- **Berkas:** `config/services.php`, `.env.example`, `app/Http/Controllers/GoogleAuthController.php` (baru),
  `resources/views/pages/⚡masuk.blade.php` (baru), `routes/web.php`, `tests/Feature/GoogleLoginTest.php`
- **Interfaces:**
  - Consumes: `User`, `Role` (Task 1), layout (Task 2).
  - Produces: route `login` (GET `/masuk`, halaman berisi tombol/link "Masuk dengan Google" ke
    `auth.google`), `auth.google` (GET `/auth/google`, redirect ke Google), `auth.google.callback` (GET
    `/auth/google/callback`), `logout` (POST `/keluar`, invalidasi sesi, redirect ke `beranda`).
  - `config/services.php` `google`: `client_id` = `env('GOOGLE_CLIENT_ID')`, `client_secret` =
    `env('GOOGLE_CLIENT_SECRET')`, `redirect` = `env('APP_URL').'/auth/google/callback'`. `.env.example`
    mendapat `GOOGLE_CLIENT_ID=` dan `GOOGLE_CLIENT_SECRET=` (kosong).
- **Aturan callback:**
  - Query `error` ada, atau Socialite melempar exception (mis. `InvalidStateException`) → redirect ke
    `login` dengan flash `Login Google dibatalkan atau gagal. Silakan coba lagi.`
  - `$googleUser->user['email_verified']` tidak `true` → redirect ke `login` dengan flash
    `Email akun Google ini belum terverifikasi.`; tidak ada user dibuat.
  - Cari user berdasarkan `google_id`; bila tidak ada, berdasarkan email (huruf kecil). Ketemu → perbarui
    `google_id`, `name`, `avatar`. Tidak ketemu → buat user baru tanpa Peran.
  - `Auth::login($user, remember: true)`, regenerasi sesi, lalu `redirect()->intended(...)` dengan default
    `/panel` bila `isPengurus()`, selain itu `beranda`.
- **Langkah:**
  1. Tes `GoogleLoginTest` memakai `Socialite::fake('google', \Laravel\Socialite\Two\User::fake([...]))`
     (atur juga properti `user` mentah berisi `email_verified`): `test_masuk_page_has_google_button`,
     `test_redirect_goes_to_google`, `test_new_google_user_becomes_jamaah` (user dibuat, `roles` kosong,
     redirect ke `/`), `test_existing_email_is_linked_not_duplicated` (user `Ali@Gmail.com` dari factory
     tanpa `google_id` + Google email `ali@gmail.com` → `User::count()` tetap 1, `google_id` terisi),
     `test_pengurus_is_redirected_to_panel`, `test_unverified_email_is_rejected` (tidak ada user, guest),
     `test_cancelled_login_returns_to_masuk` (GET callback `?error=access_denied` → redirect `/masuk` dengan
     flash, tanpa 500), `test_logout`, `test_layout_shows_masuk_for_guest_and_keluar_for_user`. Jalankan, harus GAGAL (route `login` tidak ada).
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** `GoogleLoginTest` dan `PublicPagesTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "GoogleLoginTest|PublicPagesTest"`
- **Di luar cakupan:** halaman data diri Jamaah (tahap 3).

### Task 4: Perintah pemulihan Admin

- **Tujuan:** Admin bisa diangkat atau dipulihkan dari SSH tanpa panel.
- **Berkas:** `app/Console/Commands/GrantAdmin.php` (baru) atau closure di `routes/console.php`,
  `tests/Feature/GrantAdminCommandTest.php`
- **Interfaces (Produces):** `php artisan mbp:admin {email}`: email dinormalkan huruf kecil; user belum ada →
  dibuat dengan `name` = bagian email sebelum `@`; Peran `Admin` ditambahkan tanpa membuang Peran lain;
  mencetak `Admin diberikan ke <email>.`; email tidak valid → pesan galat dan kode keluar 1.
- **Langkah:**
  1. Tes: `test_creates_user_with_admin_role`, `test_keeps_existing_roles` (user dengan `Bendahara` → punya
     `Admin` dan `Bendahara`), `test_invalid_email_fails` (`assertExitCode(1)`), `test_running_twice_is_idempotent`
     (Peran `Admin` tidak tercatat dua kali). Jalankan, harus GAGAL (perintah tidak ada).
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** `GrantAdminCommandTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter GrantAdminCommandTest`

### Task 5: Panel pengurus dan pengelolaan Peran

- **Tujuan:** panel Filament di `/panel` hanya untuk Pengurus; Admin memberi dan mencabut Peran.
- **Berkas:** `app/Providers/Filament/AdminPanelProvider.php` → ganti nama menjadi
  `app/Providers/Filament/PengurusPanelProvider.php` (kelas `PengurusPanelProvider`, daftarkan di
  `bootstrap/providers.php`), `app/Models/User.php` (implementasi `FilamentUser`),
  `app/Filament/Resources/Users/...` (baru, lewat struktur resource Filament 5), `app/Policies/UserPolicy.php`
  (baru), `tests/Feature/PanelAccessTest.php`, `tests/Feature/UserResourceTest.php`
- **Interfaces:**
  - Panel: `id('panel')`, `path('panel')`, **tanpa** `->login()` (tamu diarahkan Laravel ke route `login`),
    `->spa()`, `->brandName('Masjid Bukit Palma')`, widget `FilamentInfoWidget` dibuang. Warna primer
    biarkan bawaan Filament (arah visual menyusul).
  - `User::canAccessPanel(Panel $panel): bool` = `isPengurus()`.
  - Resource "Pengguna" (label jamak `Pengguna`): hanya Admin (`UserPolicy::viewAny/update` = `hasRole(Admin)`;
    `create` dan `delete` = false). Tabel: avatar, nama, email, badge Peran (`label()`), dapat dicari nama dan
    email, filter per Peran. Form edit: nama dan email hanya-baca, `CheckboxList` Peran dari `Role::cases()`
    dengan `label()`.
  - Aturan simpan: Admin tidak bisa mencabut Peran `Admin` dari dirinya sendiri → notifikasi galat
    `Anda tidak bisa mencabut Peran Admin dari akun sendiri.`, data tidak berubah.
- **Langkah:**
  1. Tes `PanelAccessTest`: `test_guest_is_redirected_to_masuk` (GET `/panel` → redirect ke `/masuk`),
     `test_jamaah_gets_403`, `test_pengurus_can_open_panel` (user dengan `Bendahara` → 200).
     Tes `UserResourceTest` (Livewire test helper Filament): `test_admin_sees_user_list`,
     `test_non_admin_pengurus_cannot_open_user_resource` (403), `test_admin_can_grant_roles` (memberi
     `Bendahara` dan `StafKeuangan` → tersimpan), `test_admin_cannot_remove_own_admin_role`,
     `test_admin_can_remove_admin_role_from_other_admin`. Jalankan, harus GAGAL (path `/panel` tidak ada).
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** kedua kelas tes lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "PanelAccessTest|UserResourceTest"`
- **Di luar cakupan:** resource modul lain, dasbor berisi data.

### Task 6: Perhitungan jadwal sholat

- **Tujuan:** menghitung waktu sholat harian di server dari koordinat masjid dengan parameter Kemenag.
- **Berkas:** `app/Support/JadwalSholat.php` (baru), `app/Models/Setting.php` +
  `database/migrations/<ts>_create_settings_table.php` (baru), `tests/Unit/JadwalSholatTest.php`,
  `tests/Feature/SettingTest.php`
- **Interfaces (Produces):**
  - Tabel `settings`: `key` (string, primary), `value` (json), timestamps. `Setting::get(string $key, mixed
    $default = null): mixed` dan `Setting::put(string $key, mixed $value): void`.
  - Kunci `jadwal_sholat.koreksi`: array menit per waktu `['subuh' => int, 'terbit' => int, 'dzuhur' => int,
    'ashar' => int, 'maghrib' => int, 'isya' => int]`. Default bila belum diatur: `subuh` 2, `terbit` -2,
    `dzuhur` 2, `ashar` 2, `maghrib` 2, `isya` 2 (ihtiyat).
  - `App\Support\JadwalSholat`: `hari(CarbonImmutable $tanggal): array` → kunci berurutan `imsak`, `subuh`,
    `terbit`, `dzuhur`, `ashar`, `maghrib`, `isya`, nilai string `HH:MM` waktu `Asia/Jakarta`; dan
    `bulan(int $tahun, int $bulan): array<string, array>` (kunci tanggal `Y-m-d`).
- **Metode hitung** (algoritme PrayTimes, praytimes.org): posisi matahari dari Julian Day (deklinasi dan
  equation of time); dzuhur = 12 + zona − bujur/15 − EqT; subuh = matahari −20° di bawah ufuk; isya = −18°;
  terbit dan maghrib = −0,833°; ashar = bayangan 1× (Syafi'i). Koordinat dari `config('masjid')`, zona +7.
  Koreksi menit ditambahkan sesudah hitung, lalu dibulatkan ke menit terdekat. `imsak` = `subuh` − 10 menit.
- **Langkah:**
  1. Tes `JadwalSholatTest` dengan koreksi semua 0 (`Setting::put('jadwal_sholat.koreksi', [...0...])`),
     acuan Aladhan metode 20 (Kemenag) untuk koordinat masjid, toleransi ±1 menit per waktu:

     | Tanggal | subuh | terbit | dzuhur | ashar | maghrib | isya |
     |---|---|---|---|---|---|---|
     | 2026-11-23 | 03:38 | 05:01 | 11:16 | 14:40 | 17:30 | 18:45 |
     | 2026-06-21 | 04:16 | 05:40 | 11:31 | 14:52 | 17:22 | 18:37 |
     | 2026-12-21 | 03:45 | 05:11 | 11:27 | 14:55 | 17:44 | 19:00 |

     Ditambah `test_imsak_is_ten_minutes_before_subuh`, `test_default_koreksi_is_applied` (tanpa Setting,
     dzuhur 2026-11-23 = 11:18 ±1), `test_month_has_all_days` (`bulan(2026, 2)` → 28 kunci).
     `SettingTest`: `test_put_and_get`, `test_get_default`. Jalankan, harus GAGAL (kelas tidak ada).
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** kedua kelas tes lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "JadwalSholatTest|SettingTest"`
- **Di luar cakupan:** API pihak luar (tidak dipakai saat aplikasi jalan; tabel di atas hanya acuan tes).

### Task 7: Halaman jadwal sholat dan pengaturan koreksi

- **Tujuan:** jamaah melihat jadwal; Admin mengatur koreksi menit.
- **Berkas:** `resources/views/pages/⚡jadwal-sholat.blade.php` (baru), `resources/views/pages/⚡beranda.blade.php`,
  `routes/web.php`, `app/Filament/Pages/PengaturanJadwalSholat.php` (+ view bila perlu, baru),
  `tests/Feature/JadwalSholatPageTest.php`
- **Interfaces:**
  - Consumes: `JadwalSholat::hari/bulan`, `Setting` (Task 6), layout (Task 2), panel + `Role` (Task 1, 5).
  - Route `jadwal-sholat` (GET `/jadwal-sholat`): jadwal hari ini (7 waktu) + tabel bulan berjalan
    (`<table>` dengan `<caption>`, `<th scope>`), baris hari ini ditandai `aria-current="date"`.
  - Beranda: ringkasan jadwal hari ini + link ke `jadwal-sholat`.
  - Halaman Filament "Pengaturan Jadwal Sholat": hanya Admin (`canAccess()`), 6 isian angka menit (−30..30)
    untuk `subuh`, `terbit`, `dzuhur`, `ashar`, `maghrib`, `isya`, disimpan ke `jadwal_sholat.koreksi`.
- **Langkah:**
  1. Tes: `test_page_shows_today` (`Carbon::setTestNow('2026-11-23 08:00', 'Asia/Jakarta')`, koreksi 0 → berisi
     `11:16` atau `11:17` untuk dzuhur dan `aria-current="date"`), `test_beranda_shows_today_summary`,
     `test_admin_can_save_koreksi` (nilai tersimpan, jadwal berubah sesuai), `test_koreksi_out_of_range_rejected`
     (31 → galat validasi), `test_non_admin_cannot_open_setting_page` (Bendahara → 403). Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** `JadwalSholatPageTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter JadwalSholatPageTest`

### Task 8: Suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh + Pint).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed dicatat di log.

## Langkah sesudah AG (Claude / pemilik)

- Claude: review, review keamanan (login/OAuth dan Peran), merge lokal, berkas compose + deploy uji ke
  `masjid.thelol.me` (skill `vm-deploy`).
- **Butuh pemilik:** membuat OAuth client Google dengan akun Google masjid (Claude memberi langkahnya) dan
  menaruh `GOOGLE_CLIENT_ID`/`GOOGLE_CLIENT_SECRET` di `.env` VM; tanpa itu login di deploy uji belum jalan.
- **Butuh pemilik:** uji sekali di subdomain Hostinger (PHP 8.4, `composer install`, aset `public/build` dan
  `filament:assets`).

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama). -->

- Task 1: SELESAI | commit ab323f3 | `scripts/vm-test.sh --filter "RoleTest|UserRolesTest"` → Tests: 5 passed (28 assertions); `scripts/vm-test.sh` → Tests: 7 passed (30 assertions), Pint PASS | merah dulu: Class "App\Enums\Role" not found
- Task 2: BLOCKED | Task 2 mewajibkan penghapusan `resources/views/welcome.blade.php`, `tests/Feature/ExampleTest.php`, dan `tests/Unit/ExampleTest.php`, tetapi tidak ada alat hapus berkas dan `git rm` / `Remove-Item` tidak ada di `.claude/skills/ag-delegate/agy-session-settings.json` (`ag-execute` membatasi shell hanya `git` daftar izin dan cmdlet baca); selain itu `npx.cmd -y modern-web-guidance@latest search ...` dan `npx -y modern-web-guidance@latest search ...` menggantung tanpa keluaran hingga dibatalkan, sementara `npx --offline` tidak cocok pola izin. Pertanyaan: (1) Apakah `git rm` diizinkan di `agy-session-settings.json` atau berkas tersebut dihapus dulu oleh Claude/pemilik? (2) Apakah `modern-web-guidance` boleh dilewati jika `npx` tetap menggantung, atau pola `npx --offline` ditambahkan ke izin?
  - Jawaban Claude: (1) hapus ketiga berkas dengan `git rm <path> <path> <path>` (sekarang diizinkan, hanya path eksplisit tanpa opsi). (2) Lewati `modern-web-guidance` di tahap ini; review UI dikerjakan Claude. Ulangi Task 2.
- Task 2: SELESAI | commit a17e27f | `scripts/vm-test.sh --filter PublicPagesTest` → Tests: 4 passed (21 assertions); `scripts/vm-test.sh` → Tests: 9 passed (49 assertions), Pint PASS | merah dulu: 4 failed (Route [profil] not defined, GET /profil 404)
- Task 3: SELESAI | commit 4d13569 | `scripts/vm-test.sh --filter "GoogleLoginTest|PublicPagesTest"` → Tests: 16 passed (103 assertions); `scripts/vm-test.sh` → Tests: 21 passed (131 assertions), Pint PASS | merah dulu: 12 failed (Route [login], [auth.google], [auth.google.callback], [logout] not defined; tamu belum melihat tautan Masuk)
- Task 4: BLOCKED | Tes merah terbukti di VM (`4c87810`: `CommandNotFoundException: The command "mbp:admin" does not exist.`) dan implementasi sudah di-commit (`32b7374`), tetapi `sh scripts/vm-test.sh --filter GrantAdminCommandTest` gagal di VM karena disk penuh (`MariaDB tidak siap dalam 60 detik`, lalu `ERROR: failed to build: failed to update builder last activity time: write /home/thelol/.docker/buildx/activity/.tmp-default1004472139: no space left on device`), dan `AGENTS.md` melarang AG menjalankan perintah `docker` di VM. Apakah Claude/pemilik sudah membebaskan ruang disk `vmtest` agar verifikasi Task 4 bisa dijalankan ulang?
  - Jawaban Claude: disk VM sudah dikosongkan (volume MariaDB tes yang bocor; `scripts/vm-test.sh` kini memakai `docker rm -fv`, commit 62dce54). Suite penuh di 62dce54 hijau. Lanjutkan Task 4 dari commit 32b7374: verifikasi ulang, lalu tulis baris log SELESAI.
- Task 4: SELESAI | commit 32b7374 | `scripts/vm-test.sh --filter GrantAdminCommandTest` → Tests: 4 passed (28 assertions); `scripts/vm-test.sh` → Tests: 25 passed (159 assertions), Pint PASS (34 files) | merah dulu: CommandNotFoundException: The command "mbp:admin" does not exist.
- Task 5: SELESAI | commit 76b0d46 | `scripts/vm-test.sh --filter "PanelAccessTest|UserResourceTest"` → Tests: 10 passed (78 assertions); `scripts/vm-test.sh` → Tests: 35 passed (237 assertions), Pint PASS (42 files) | merah dulu: 10 failed (GET /panel 404, Class "App\Filament\Resources\Users\UserResource" not found) (impl c9380c0)
- Task 6: SELESAI | commit 163a87c | `scripts/vm-test.sh --filter "JadwalSholatTest|SettingTest"` → Tests: 6 passed (139 assertions); `scripts/vm-test.sh` → Tests: 41 passed (376 assertions), Pint PASS (47 files) | merah dulu: 6 failed (Class "App\Models\Setting" not found, Class "App\Support\JadwalSholat" not found)
- Task 7: SELESAI | commit 731b645 | `scripts/vm-test.sh --filter JadwalSholatPageTest` → Tests: 5 passed (52 assertions); `scripts/vm-test.sh` → Tests: 46 passed (428 assertions), Pint PASS (49 files) | merah dulu: 5 failed (GET /jadwal-sholat 404, beranda belum memuat Subuh, Class "App\Filament\Pages\PengaturanJadwalSholat" not found)
- Task 8: SELESAI | commit eee5a88 | `sh scripts/vm-test.sh` → Tests: 46 passed (428 assertions), Pint PASS (49 files)
- R1: SELESAI | commit f58341f | `scripts/vm-test.sh --filter GoogleLoginTest` → Tests: 13 passed (92 assertions); `scripts/vm-test.sh` → Tests: 47 passed (438 assertions), Pint PASS (49 files) | merah dulu: 1 failed, 12 passed (test_email_linked_to_other_google_account_is_rejected redirect ke http://localhost bukan http://localhost/masuk) (test c5790e4)
- R2: SELESAI | commit c18c327 | `scripts/vm-test.sh --filter GoogleLoginTest` → Tests: 14 passed (100 assertions); `scripts/vm-test.sh` → Tests: 48 passed (446 assertions), Pint PASS (49 files) | hanya tes (kunci `email_verified` yang hilang sudah ditolak `GoogleAuthController::hasVerifiedEmail`)
- R3: SELESAI | commit 5b64f61 | `scripts/vm-test.sh --filter PanelAccessTest` → Tests: 4 passed (10 assertions); `scripts/vm-test.sh` → Tests: 49 passed (449 assertions), Pint PASS (49 files) | hanya tes (POST `filament.panel.auth.logout` sebagai Bendahara memutus autentikasi, menghapus sesi, dan mengembalikan redirect)
- R4: SELESAI | commit 641ceca | `scripts/vm-test.sh --filter JadwalSholatTest` → Tests: 5 passed (131 assertions); `scripts/vm-test.sh` → Tests: 50 passed (450 assertions), Pint PASS (49 files) | merah dulu: 1 failed, 4 passed (test_stored_koreksi_is_clamped mendapat subuh 05:17 alih-alih 04:08 dan terbit 03:22 alih-alih 04:31 sebelum koreksi dibatasi -30..30) (test 2b95c38)
- R5: SELESAI | commit 00ed794 | `scripts/vm-test.sh --filter RoleTest` → Tests: 2 passed (20 assertions); `scripts/vm-test.sh` → Tests: 51 passed (451 assertions), Pint PASS (49 files) | merah dulu: 1 failed, 1 passed (RoleTest::test_options: Call to undefined method App\Enums\Role::options()) (test 6152295)

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. -->

- R1 (Penting): `GoogleAuthController::findOrCreateUser` menautkan lewat email walau user itu sudah punya `google_id` lain, lalu menimpanya (celah ambil-alih akun bila email non-Gmail berpindah pemilik) → cari lewat email **hanya** untuk user dengan `google_id` null; bila email cocok dengan user yang `google_id`-nya berbeda: redirect ke `login` dengan flash `Email ini sudah tertaut ke akun Google lain. Hubungi Admin.`, tidak login, `google_id` lama tetap. Tes `GoogleLoginTest::test_email_linked_to_other_google_account_is_rejected`. Berkas: controller + tes itu. | status: selesai (f58341f)
- R2 (Kecil): tidak ada tes untuk data Google tanpa kunci `email_verified` → tambah `GoogleLoginTest::test_missing_email_verified_is_rejected` (tidak ada user, tetap tamu). Hanya tes. | status: selesai (c18c327)
- R3 (Kecil): logout dari panel (`AccountWidget`, route `filament.panel.auth.logout`) belum diuji → tambah `PanelAccessTest::test_panel_logout_logs_out` (POST route itu sebagai Bendahara → tamu, respons redirect). Hanya tes. | status: selesai (5b64f61)
- R4 (Kecil): `JadwalSholat::koreksi()` memakai nilai tersimpan tanpa batas → hanya kunci 6 waktu yang dipakai, nilai di-cast int dan dibatasi −30..30. Tes `JadwalSholatTest::test_stored_koreksi_is_clamped` (simpan `subuh` 99 → sama dengan koreksi 30). | status: selesai (641ceca)
- R5 (Kecil): sumber ganda → (a) `JadwalSholat::DEFAULT_KOREKSI` jadi `public const`, dipakai `PengaturanJadwalSholat` (hapus salinannya); (b) `Role::options(): array<string, string>` (value → label) dipakai `UserForm` dan `UsersTable`, tes `RoleTest::test_options`. | status: selesai (00ed794)

# Revisi Data Diri, Wilayah, dan nominal — rencana

- **Branch:** `revisi-data-diri` (dibuat Claude dari `main` `7b46b53`)
- **Status:** selesai (Task 1–6, R1–R3), di `main` `c71e0dc`, deploy uji 2026-11-25
- **Keputusan sumber:** pemilik 2026-11-25 (revisi tahap 3, Q1–Q5, ringkasan di bawah). Mengubah keputusan tahap 3
  tentang WA opsional, pilihan tempat tinggal, dan "form dilewati bila tertaut lewat email". ADR 0005 tetap.

## Konteks untuk AG

Tahap 3 sudah di `main` (Laravel 13, PHP 8.4, MariaDB 11.8, Livewire 4 page component di
`resources/views/pages/⚡<nama>.blade.php`, Filament 5 di `/panel`). Baca dulu: `CONTEXT.md` bagian "Orang dan peran",
`docs/adr/0005-jamaah-terpisah-dari-akun.md`, `app/Support/DataJamaah.php`, `app/Models/Jamaah.php`,
`app/Filament/Resources/Jamaah/`, `resources/views/pages/⚡akun.blade.php`.

Aturan:

- Commit conventional commits tanpa atribusi AI; tanpa push. Tes ditulis dulu, gagal, lalu lulus, di VM.
- Tanpa paket Composer/npm baru. Teks untuk pengguna bahasa Indonesia. Hanya berkas yang disebut task yang diubah;
  temuan lain ditulis di log. Tes lama boleh diubah hanya bila ekspektasinya bertentangan dengan rencana ini.
- Galat domain Data Jamaah memakai `App\Exceptions\DonasiException` (pola yang ada). Otorisasi lewat
  `Gate::forUser($oleh)->authorize(...)`; perubahan bersamaan lewat `DB::transaction` + `lockForUpdate`.
- Migrasi lama tidak disunting (sudah jalan di deploy uji). Tidak ada nomor atau nama orang asli di repo.
- context7 dipanggil langsung sebagai alat MCP; jangan membaca berkas di `~/.gemini/antigravity-cli/`.
- `modern-web-guidance` dilewati; review UI oleh Claude. Task UI membaca `better-accessibility` dari
  `C:\Users\Kevin Kresna\.gemini\config\skills\better-accessibility\SKILL.md`.

## Keputusan pemilik

| Hal | Aturan |
|---|---|
| Jamaah login sendiri (`/akun`) | nama, WhatsApp, jenis kelamin, alamat: **semua wajib** |
| Pengurus (panel) | nama dan alamat wajib; WhatsApp dan jenis kelamin opsional |
| Alamat | satu kolom teks; pilihan Perumahan/di luar dan kolom blok dihapus |
| Gerbang Data Diri | terbuka hanya bila keempat data terisi. Catatan tertaut lewat email atau akun lama yang belum lengkap diminta melengkapi; isian yang ada sudah terisi di form |
| Nomor WA | boleh sama di beberapa catatan (sekeluarga) |
| Wilayah | `Dalam perum`, `Luar perum`, `Perlu dicek`; ditebak dari alamat saat disimpan; pengurus bisa membetulkan; pilihan pengurus bertahan sampai alamat berubah |
| Tampil | jumlah per Wilayah di dasbor panel + kolom dan filter di daftar Jamaah; hanya Peran Data Jamaah dan Pimpinan. Jamaah tidak melihat Wilayah |
| Penulisan alamat perum | `Bukit Palma Blok C5 No. 55`, `Bukit Palma Blok C5/55`, `Blok C5/55`, `C5/55` |
| Di luar revisi | impor CSV/Excel (menunggu jumlah data dari pemilik) |

## Review Focus

1. `Rp50.000,00` (salin dari m-banking) terbaca 50000, bukan 5000000; `50.000,50` dan `-50000` ditolak, tidak dibulatkan.
2. Migrasi pada data yang ada: blok lama menjadi alamat, tidak ada alamat yang hilang, pilihan lama tetap terjaga.
3. Alamat `Jl. Raya Benowo RT 03/05` bukan blok rumah → `Luar perum`.
4. Catatan tertaut tanpa jenis kelamin: `/akun` terbuka tanpa galat dan menampilkan data staf yang ada.
5. Jamaah menyimpan ulang Data Diri dengan alamat sama → Wilayah pilihan pengurus tidak berubah.

## Task

### Task 1: Nominal uang dibaca dengan benar

- **Tujuan:** input nominal Konfirmasi Donasi tidak pernah berubah nilainya diam-diam.
- **Berkas:** `app/Support/Rupiah.php`, `resources/views/pages/⚡konfirmasi-donasi.blade.php`,
  `tests/Feature/DonasiPublikTest.php`, `tests/Unit/RupiahParseTest.php` (baru)
- **Interfaces:** `Rupiah::parse(string $input): ?int`. Buang spasi (termasuk U+00A0) di tepi dan awalan `Rp`/`Rp.`
  (huruf besar/kecil bebas) beserta spasi sesudahnya. Terima hanya salah satu bentuk, selain itu `null`:
  angka polos tanpa akhiran; angka polos minimal 4 digit dengan akhiran `,00` atau `.00`; ribuan titik `1.234.567` dengan akhiran opsional `,00` atau
  `,-`; ribuan koma `1,234,567` dengan akhiran opsional `.00`. Lebih dari 15 digit → `null`.
- **Langkah:**
  1. `RupiahParseTest::test_nominal_yang_diterima` (data provider): `50000`, `50.000`, `Rp50.000`, `Rp 50.000,00`,
     `Rp. 50.000,-`, `50,000.00`, `50000.00`, `50.000` dengan spasi di tepi, `Rp` + U+00A0 + `50.000` → 50000;
     `Rp 1.250.000` → 1250000. `test_nominal_yang_ditolak`: string kosong, `abc`, `50.000,50`, `-50000`,
     `50.00.000`, `5.00`, `1.250,000`, `50rb`, `1234567890123456` → null. `DonasiPublikTest`: `Rp50.000,00`
     tersimpan 50000; `50.000,50` memberi galat kolom `nominal`, tidak ada konfirmasi baru, dan isian tetap
     `50.000,50`. Jalankan, harus GAGAL.
  2. Implementasi. `simpan()` mengganti baris `preg_replace`: bila tidak kosong dan `parse` null →
     `addError('nominal', 'Nominal tidak terbaca. Tulis angka bulat, mis. 50000 atau 50.000.')` dan berhenti; bila
     terbaca, nilai hasil `parse` yang divalidasi. Kosong tetap galat `Nominal wajib diisi.`
  3. Tes lulus.
- **Kriteria selesai:** kedua kelas tes lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "RupiahParseTest|DonasiPublikTest"`
- **Di luar cakupan:** form Transaksi di panel.

### Task 2: Deteksi Wilayah

- **Tujuan:** satu fungsi murni yang menebak Wilayah dari teks alamat.
- **Berkas:** `app/Enums/Wilayah.php` (baru), `app/Support/DeteksiWilayah.php` (baru),
  `tests/Unit/DeteksiWilayahTest.php` (baru)
- **Interfaces:** enum string `Wilayah`: `DalamPerum = 'dalam_perum'`, `LuarPerum = 'luar_perum'`,
  `PerluDicek = 'perlu_dicek'`, `label(): string` (`Dalam perum` / `Luar perum` / `Perlu dicek`).
  `DeteksiWilayah::dari(?string $alamat): Wilayah` (static). Huruf besar/kecil dan spasi ganda diabaikan.
  - *Blok rumah* = opsional `Blok`/`Blk`, lalu 1–2 huruf (bukan `rt`, `rw`, `no`, `gg`, `jl`), opsional `-`/spasi,
    1–3 angka, pemisah (`/`, `-`, spasi, atau `No`/`No.`/`Nomor`), 1–4 angka dengan opsional satu huruf; utuh
    sebagai kata.
  - Aturan berurutan, yang pertama cocok menang: kosong → PerluDicek; `Bukit Palma` langsung diikuti *blok rumah*
    (boleh koma/spasi di antaranya) → DalamPerum; seluruh alamat hanya *blok rumah* → DalamPerum; memuat
    `Bukit Palma` → PerluDicek; memuat *blok rumah* → PerluDicek; memuat kata `jl`, `jln`, `jalan`, `gg`, `gang`,
    `perum`, `perumahan`, `apartemen`, `rusun`, `desa`, `dusun`, `kelurahan`, `kecamatan`, `kota`, `kabupaten` →
    LuarPerum; selain itu PerluDicek.
- **Langkah:**
  1. Tes dengan data provider. Dalam: `Bukit Palma Blok C5 No. 55`, `Bukit Palma Blok C5/55`, `Blok C5/55`, `C5/55`,
     `c5 no 55`, `Perumahan Bukit Palma C5/55, Pakal, Surabaya`, `BUKIT PALMA, BLOK AA-12/7B`. Luar:
     `Jl. Raya Benowo 12`, `Jl. Raya Benowo RT 03/05`, `Gg 5/12 Sememi`, `Perumahan Lain No. 8`. Perlu dicek: string
     kosong, null, `Bukit Palma`, `Jl. Bukit Palma 10`, `dekat Bukit Palma`, `Blok C5`, `Blok C5/55 RT 03 RW 05`,
     `Jl. Benowo Blok C5/55`, `Surabaya`. Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** `DeteksiWilayahTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter DeteksiWilayahTest`

### Task 3: Satu kolom alamat, Wilayah tersimpan, isian wajib baru

- **Tujuan:** tabel, model, `DataJamaah`, form panel, `/akun`, factory, dan data contoh memakai alamat tunggal.
- **Berkas:** `database/migrations/2026_11_25_000004_ubah_alamat_jamaah.php` (baru), `app/Models/Jamaah.php`,
  `app/Support/DataJamaah.php`, `app/Filament/Resources/Jamaah/Schemas/JamaahForm.php`,
  `app/Filament/Resources/Jamaah/Pages/CreateJamaah.php`, `app/Filament/Resources/Jamaah/Pages/EditJamaah.php`,
  `app/Filament/Resources/Jamaah/Tables/JamaahTable.php` (hanya pengganti `alamatLengkap()`),
  `resources/views/pages/⚡akun.blade.php`, `database/factories/JamaahFactory.php`,
  `database/seeders/DonasiContohSeeder.php`, tes yang menyebut `di_bukit_palma`/`blok`/WA opsional
  (`DataDiriTest`, `DataJamaahTest`, `DonasiSkemaTest`, `JamaahResourceTest`, `DonasiContohSeederTest`),
  `tests/Feature/MigrasiAlamatJamaahTest.php` (baru)
- **Interfaces:**
  - Migrasi `up`: tambah `wilayah` string(20) default `perlu_dicek` berindeks dan `wilayah_manual` boolean default
    false; isi baris lama: `di_bukit_palma` benar → `alamat` = `Bukit Palma Blok <blok>` (tanpa ` Blok …` bila blok
    kosong), `wilayah` `dalam_perum`, `wilayah_manual` true; salah → `alamat` tetap, `wilayah` `luar_perum`,
    `wilayah_manual` true; lalu hapus `di_bukit_palma` dan `blok`; `jenis_kelamin` jadi nullable. `alamat` tetap
    nullable. Memakai query builder, bukan model; `updated_at` tidak berubah. `down`: kembalikan kedua kolom
    (`di_bukit_palma` = wilayah `dalam_perum`, `blok` null, `alamat` tetap), hapus kolom Wilayah, `jenis_kelamin`
    kosong diisi `laki_laki` sebelum dibuat not null.
  - `Jamaah`: fillable tanpa `di_bukit_palma`/`blok`, ditambah `wilayah`, `wilayah_manual`; cast `Wilayah` dan
    boolean; `alamatLengkap()` dihapus. Event `saving`: bila baris baru atau `alamat` berubah, dan `wilayah` tidak
    ikut diubah eksplisit → `wilayah = DeteksiWilayah::dari(alamat)`, `wilayah_manual = false`.
    `dataDiriLengkap(): bool` = nama, no_wa, jenis_kelamin, alamat semua terisi (`filled`).
  - `DataJamaah::simpanDataDiri(User, array{nama, no_wa, jenis_kelamin, alamat})`: semua wajib; pesan
    `Nama wajib diisi.`, `Nomor WhatsApp wajib diisi.`, `Jenis kelamin wajib dipilih.`, `Alamat wajib diisi.`
  - `DataJamaah::gabungkan`: `jenis_kelamin` kosong juga diisi dari `$lain`; bila `alamat` diambil dari `$lain`,
    `wilayah` dan `wilayah_manual` ikut dari `$lain`.
  - Form panel: `alamat` wajib (`TextInput`, ≤ 255, teks bantuan `Contoh: Bukit Palma Blok C5/55`), `jenis_kelamin`
    tidak wajib dan kosong disimpan null, `no_wa` tetap opsional. Radio tempat tinggal, `blok`, `normalisasiInput`,
    `bersihkanAlamat` dihapus beserta pemanggilnya; `EditJamaah` tetap membuang `email` bila berakun. Wilayah tidak
    ada di form.
  - `/akun`: urutan nama, WhatsApp (label tanpa `(opsional)`, `required`, bantuan `Dipakai pengurus untuk menghubungi
    Anda.`), jenis kelamin, alamat (`required`, `autocomplete="street-address"`, bantuan ber-`aria-describedby`
    `Contoh: Bukit Palma Blok C5 No. 55`). `jenis_kelamin` null-safe di `mount()`.
  - `JamaahFactory`: `no_wa` unik bentuk `62…` palsu, `alamat` `Bukit Palma Blok C5/<angka>`. Seeder: alamat contoh
    yang menghasilkan ketiga Wilayah; kedua akun contoh punya data lengkap.
- **Langkah:**
  1. Tes: `MigrasiAlamatJamaahTest` (rollback satu langkah, sisipkan baris lama lewat query builder: blok `C-5`, blok
     kosong, dan alamat luar; migrasi; periksa alamat, wilayah, manual); `test_data_diri_wajib_keempat_isian`
     (satu kasus per isian kosong), `test_form_panel_wa_dan_jenis_kelamin_opsional_alamat_wajib`,
     `test_wilayah_dihitung_saat_alamat_berubah`, `test_wilayah_manual_bertahan_bila_alamat_sama`,
     `test_wilayah_manual_dihitung_ulang_bila_alamat_berubah`, `test_gabungkan_membawa_wilayah_dan_jenis_kelamin`.
     Jalankan, harus GAGAL.
  2. Implementasi. 3. Sesuaikan tes lama. 4. Suite penuh lulus, dan
     `git grep -nE "di_bukit_palma|alamatLengkap|tempat_tinggal" -- app resources database/factories database/seeders`
     tanpa hasil.
- **Kriteria selesai:** langkah 4.
- **Verifikasi (VM):** `sh scripts/vm-test.sh`
- **Di luar cakupan:** gerbang (Task 4), kolom/filter/aksi/widget Wilayah (Task 5).

### Task 4: Gerbang terbuka hanya bila Data Diri lengkap

- **Tujuan:** akun dengan catatan belum lengkap diminta melengkapi, dengan data yang ada sudah terisi.
- **Berkas:** `app/Models/User.php`, `app/Http/Middleware/PastikanDataDiri.php`,
  `app/Http/Controllers/GoogleAuthController.php`, `app/Support/Donasi.php`, `resources/views/pages/⚡akun.blade.php`,
  `tests/Feature/DataDiriTest.php`, `tests/Feature/GoogleLoginTest.php`, `tests/Feature/DataJamaahTest.php`,
  `tests/Feature/DonasiKonfirmasiTest.php`
- **Interfaces:** `User::dataDiriLengkap(): bool` (query segar, `false` tanpa Jamaah) dipakai middleware, callback
  login, dan `Donasi::kirim` (pesan yang ada). `/akun`: catatan belum lengkap memakai judul `Lengkapi Data Diri` dan
  perilaku isian pertama (`redirectIntended` sesudah simpan), Riwayat Donasi tersembunyi; nama dari catatan, atau nama
  Google bila belum ada catatan. `simpanDataDiri` memperbarui catatan yang sama, tidak membuat catatan kedua.
- **Langkah:**
  1. Tes: `test_tertaut_email_belum_lengkap_diarahkan_ke_akun` (login Google, catatan staf tanpa WA → `/akun`, form
     berisi alamat staf, catatan tetap satu sesudah simpan), `test_tertaut_email_lengkap_langsung_masuk`,
     `test_akun_lama_tanpa_wa_diminta_melengkapi`, `test_catatan_tanpa_jenis_kelamin_membuka_akun`,
     `test_pengurus_belum_lengkap_tidak_masuk_panel`, `test_kirim_konfirmasi_butuh_data_diri_lengkap`,
     `test_halaman_publik_tetap_terbuka_bila_belum_lengkap` (`/`, `/donasi`). Jalankan, harus GAGAL.
  2. Implementasi. 3. Suite penuh lulus.
- **Kriteria selesai:** suite penuh lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh`

### Task 5: Wilayah di panel

- **Tujuan:** Data Jamaah melihat, menyaring, dan membetulkan Wilayah; jumlahnya tampil di dasbor.
- **Berkas:** `app/Support/DataJamaah.php`, `app/Filament/Resources/Jamaah/Tables/JamaahTable.php`,
  `app/Filament/Widgets/WilayahJamaah.php` (baru), `tests/Feature/WilayahJamaahTest.php` (baru)
- **Interfaces:**
  - `DataJamaah::tetapkanWilayah(Jamaah $jamaah, ?Wilayah $wilayah, User $oleh): Jamaah`: otorisasi `update` pada
    Jamaah; baris dikunci; `DalamPerum`/`LuarPerum` → `wilayah_manual` true; null → hasil deteksi, manual false;
    `PerluDicek` → `DonasiException('Pilih Dalam perum atau Luar perum.')`.
  - Tabel: kolom badge `Wilayah` (warna success / gray / warning menurut urutan enum), keterangan `Dibetulkan
    pengurus` bila manual; `SelectFilter` `wilayah`; aksi `Ubah Wilayah` (Select `Dalam perum`, `Luar perum`,
    `Ikuti deteksi alamat`), tampil dan diizinkan hanya bila boleh `update`.
  - Widget `StatsOverviewWidget` tiga Stat dengan label Wilayah dan jumlahnya, satu query `GROUP BY`, tiap Stat
    menaut ke daftar Jamaah tersaring; `canView()` = `Gate::allows('viewAny', Jamaah::class)`.
- **Langkah:**
  1. Tes: `test_data_jamaah_membetulkan_wilayah`, `test_ikuti_deteksi_mengembalikan_tebakan`,
     `test_pimpinan_dan_peran_lain_tidak_bisa_ubah_wilayah` (Pimpinan, Bendahara, Admin; lewat `DataJamaah` langsung),
     `test_perlu_dicek_tidak_bisa_dipilih_manual`, `test_filter_wilayah`, `test_widget_jumlah_per_wilayah`,
     `test_widget_hanya_data_jamaah_dan_pimpinan` (Admin, Bendahara, Sekretariat tidak melihat). Jalankan, harus GAGAL.
  2. Implementasi (API Filament 5 dicek di context7 `/filamentphp/filament/v5.1.1`). 3. Tes lulus.
- **Kriteria selesai:** `WilayahJamaahTest` dan suite penuh lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter WilayahJamaahTest`, lalu `sh scripts/vm-test.sh`

### Task 6: Suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh`
- **Kriteria selesai:** 0 failed, Pint bersih; angka dicatat di log.

## Langkah sesudah AG

- Claude: verifikasi VM, code review, review keamanan (login, data pribadi, nominal), review UI `/akun`, merge lokal,
  deploy uji (migrasi mengubah data: cadangan dulu, lalu bandingkan jumlah dan alamat sebelum/sesudah).
- **Butuh pemilik:** jumlah data jamaah di buku/Excel (menentukan perlu impor CSV atau tidak).

## Log eksekusi

- Task 1: BLOCKED | Interfaces menerima "angka polos dengan akhiran opsional `,00` atau `.00`" (sehingga `5.00` terbaca `5`), tetapi Langkah 1 memasukkan `5.00` ke `test_nominal_yang_ditolak` (`null`) sementara `50000.00` tetap diterima. Pilihan: (A) akhiran `.00` (atau juga `,00`?) pada angka polos hanya diterima bila angka sebelumnya minimal 4 digit sehingga `5.00`/`50.00`/`500.00` ditolak, atau (B) semua angka polos dengan akhiran `,00`/`.00` diterima (`5.00` → `5`) dan `5.00` dihapus/diganti dari `test_nominal_yang_ditolak`?
- Jawaban Claude untuk Task 1 BLOCKED: pilihan A, untuk `,00` dan `.00`: pada angka polos akhiran hanya diterima bila angka sebelumnya minimal 4 digit (`5.00`, `50,00`, `500.00` → null; `5000.00` → 5000). Interfaces Task 1 sudah disesuaikan.
- Task 1: SELESAI | commit d9256d7 | `scripts/vm-test.sh --filter "RupiahParseTest|DonasiPublikTest"` → Tests: 47 passed (233 assertions); suite penuh → Tests: 297 passed (3410 assertions), Pint PASS 154 files | merah dulu: Call to undefined method App\Support\Rupiah::parse() dan 5000000 !== 50000
- Task 2: SELESAI | commit ee06332 | `scripts/vm-test.sh --filter DeteksiWilayahTest` → Tests: 43 passed (49 assertions); suite penuh → Tests: 340 passed (3459 assertions), Pint PASS 157 files | merah dulu: Class "App\Enums\Wilayah" not found
- Task 3: SELESAI | commit f8f49c7 | `scripts/vm-test.sh` → Tests: 347 passed (3570 assertions), Pint PASS 159 files; grep `di_bukit_palma|alamatLengkap|tempat_tinggal` → 0 hasil | merah dulu: 8 failed (missing no_wa error, wilayah null, Field 'di_bukit_palma' doesn't have a default value, missing helper text, missing kolom wilayah)
- Task 4: SELESAI | commit ba964b9 | `scripts/vm-test.sh` → Tests: 354 passed (3684 assertions), Pint PASS 159 files | merah dulu: 6 failed (Call to undefined method App\Models\User::dataDiriLengkap(), redirect ke / bukan /akun saat catatan tertaut belum lengkap, Donasi::kirim menerima data tidak lengkap)
- Task 5: SELESAI | commit 3795174 | `scripts/vm-test.sh --filter WilayahJamaahTest` → Tests: 7 passed (154 assertions); `scripts/vm-test.sh` → Tests: 361 passed (3838 assertions), Pint PASS 161 files | merah dulu: 7 failed (Call to undefined method App\Support\DataJamaah::tetapkanWilayah(), missing filter wilayah, Unable to find component App\Filament\Widgets\WilayahJamaah, Class "App\Filament\Widgets\WilayahJamaah" not found)
- Task 6: SELESAI | commit c6e31d0 | `sh scripts/vm-test.sh` → Tests: 361 passed (3838 assertions), 0 failed; Pint PASS 161 files | tanpa perubahan kode (verifikasi suite penuh pada HEAD c6e31d0)
- R1: SELESAI | commit e423421 | `sh scripts/vm-test.sh` → Tests: 361 passed (3840 assertions), Pint PASS 161 files (`DataDiriTest` 19 passed, `DataJamaahTest` 16 passed) | merah dulu: `DataDiriTest` 3 failed, `DataJamaahTest` 2 failed (pesan galat WhatsApp lama dan `no_wa-help` tanpa contoh)
- R2: BLOCKED | Tes R2 sudah di-commit (`c0352d4`), tetapi `sh scripts/vm-test.sh --filter DataDiriTest` di VM gagal 2× pada tahap `docker build` (`Dockerfile:5`, `Head "https://registry-1.docker.io/v2/library/composer/manifests/2": dial tcp ...:443: i/o timeout`) sehingga merah/hijau di VM tidak dapat dibuktikan tanpa menyentuh `docker` atau `scripts/vm-test.sh`. Pilih: (A) jalankan ulang setelah koneksi VM ke `registry-1.docker.io` pulih, atau (B) ubah/izinkan pakai image lokal tanpa cek registry?
- Jawaban Claude untuk R2 BLOCKED: pilihan A. Koneksi registry sudah pulih; suite penuh di VM pada `5634962`: 1 failed (tes R2 `c0352d4`, di baris 319) dan 361 passed, jadi merahnya sudah terbukti. Lanjut implementasi.
- R2: SELESAI | commit 40edb60 | `sh scripts/vm-test.sh --filter DataDiriTest` → Tests: 20 passed (238 assertions); `sh scripts/vm-test.sh` → Tests: 362 passed (3848 assertions), Pint PASS 161 files | merah dulu: tes `c0352d4` gagal di VM pada `5634962` (1 failed, baris 319; 361 passed)
- R3: SELESAI | commit a9e5ce4 | `sh scripts/vm-test.sh --filter WilayahJamaahTest` → Tests: 7 passed (154 assertions); `sh scripts/vm-test.sh` → Tests: 362 passed (3848 assertions), Pint PASS 161 files | merah dulu: tes `db50b16` gagal di VM (`WilayahJamaahTest > widget jumlah per wilayah`, baris 289: 1 failed, 6 passed)

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. -->

- R1 (Penting): galat nomor WhatsApp tidak memberi cara memperbaiki (WCAG 3.3.3), padahal kini wajib → di `DataJamaah::normalisasiWa` pesannya menjadi `Nomor WhatsApp tidak valid. Tulis nomor yang diawali 08 atau 62, mis. 0812xxxxxxxx.`; bantuan `no_wa-help` di `/akun` menjadi `Dipakai pengurus untuk menghubungi Anda. Contoh: 0812xxxxxxxx`. Tes di `DataDiriTest` dan `DataJamaahTest` disesuaikan dulu dan harus GAGAL sebelum implementasi. | status: selesai (e423421)
- R2 (Kecil): jamaah yang sudah punya catatan tetapi belum lengkap tetap membaca `Isi sekali saja. …` → bila `$this->jamaah !== null` dan belum lengkap, kalimat di bawah judul `/akun` menjadi `Lengkapi data yang masih kosong, lalu periksa data yang sudah terisi.`; tanpa catatan kalimat lama tetap. Satu tes di `DataDiriTest` untuk kedua keadaan. | status: selesai (40edb60)
- R3 (Kecil): widget `WilayahJamaah` tampil tanpa judul → `protected ?string $heading = 'Wilayah Jamaah';` dan `->description('Alamat belum terbaca. Periksa lalu tetapkan.')` pada Stat Perlu dicek (periksa properti heading `StatsOverviewWidget` Filament 5 lewat context7). Satu asersi di `WilayahJamaahTest`. | status: selesai (a9e5ce4)

## Hasil

- 2026-11-25: merge lokal ke `main` (`c71e0dc`, fast-forward). Suite VM `c71e0dc`: 362 passed (3848 assertions), Pint
  PASS 161 berkas. Deploy uji `c71e0dc`; migrasi `2026_11_25_000004` jalan: 5 Jamaah (3 Dalam perum, 2 Luar perum),
  sidik isi kelimanya dan `updated_at` sama sebelum dan sesudah. Cadangan
  `~/backups/mbp-{db,storage}-pre-revisi-data-diri-20261125-010013.*`, image `mbp-website:pre-revisi-data-diri` (= `4072f20`).
- Review: standar dan spesifikasi tanpa temuan Penting; keamanan tanpa temuan; UI: R1 (Penting), R2 dan R3 (Kecil).
- Dibiarkan (Kecil): jenis kelamin tidak bisa dikosongkan lagi di panel; galat nominal tampil sendirian sebelum galat
  lain; form panel tidak menampilkan Wilayah; pola notifikasi dan warna Wilayah berulang; alamat `Blk.`/`C.5` atau
  `C5/55 Bukit Palma` jatuh ke Perlu dicek; blok lama tanpa nomor rumah (mis. `C-5`) menjadi Perlu dicek bila
  pengurus memilih "Ikuti deteksi alamat".
- Belum teruji: browser nyata (login → Data Diri → Konfirmasi, aksi Ubah Wilayah, widget).

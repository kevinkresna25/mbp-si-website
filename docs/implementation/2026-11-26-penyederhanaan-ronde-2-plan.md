# Penyederhanaan panel ronde 2 — rencana

- **Branch:** `penyederhanaan-ronde-2` (dibuat Claude dari `main` `1dd6902`)
- **Status:** selesai (head `1613c45`, VM: 640 lulus, 7883 asersi, Pint 240 berkas); R1 selesai
- **Keputusan sumber:** grilling 2026-11-26. Pemilik menyetujui di muka semua rekomendasi Claude untuk ronde ini ("ikut
  saranmu, nanti kalau uda beres aku akan periksa"), dengan batas yang sudah disampaikan ke pemilik: **hanya cara penyajian**
  (label, keterangan, tombol, tata letak tabel). Tidak ada fitur yang dibuang dan cara kerja menu tidak berubah. Penelusuran
  dilakukan dari kode (Claude belum bisa membuka menu ini di peramban).

## Konteks untuk AG

Tahap 5 sudah menyederhanakan menu Keuangan dan Donasi. Ronde ini membawa pola yang sama ke menu lain: Struktur, Kegiatan,
Jamaah, Pesan Kontak, Pengguna, Kabar, Profil Masjid, dan Jadwal Sholat. Pemakainya pengurus awam yang membuka panel dari HP.
Polanya:

1. Hapus yang tidak boleh tampil **nonaktif dengan alasan**: policy `delete()` mengembalikan `Response::deny('<alasan>')`, dan
   action-nya memakai `->authorizationTooltip()`. Contoh yang sudah ada: `app/Policies/DanaPolicy.php` dan
   `app/Filament/Resources/Dana/Tables/DanaTable.php`.
2. Tabel muat di HP. Kolom sekunder memakai `->visibleFrom('md')` atau
   `->toggleable(isToggledHiddenByDefault: true)`. Aksi utama tetap terlihat, aksi yang jarang dipakai masuk `ActionGroup`.
   Contoh: `app/Filament/Resources/Transaksi/Tables/TransaksiTable.php`.
3. Urutan diatur dengan seret-geser lewat `$table->reorderable('urutan')`, dan policy punya `reorder()`. Contoh:
   `app/Filament/Resources/KanalDonasi/Tables/KanalDonasiTable.php`, `app/Policies/KanalDonasiPolicy.php`, serta hook `creating`
   di `app/Models/KanalDonasi.php`.
4. Pop-up aksi yang mengubah atau menghapus data punya satu kalimat penjelasan dalam bahasa Indonesia yang biasa.

Baca dulu: `CONTEXT.md` dan berkas yang disebut tiap task.

Aturan:

- **Satu perintah shell per panggilan alat**, tanpa `;`, `&&`, atau `|` (kecuali di dalam string `ssh vmtest`). Mulai dengan
  `git branch --show-current`, lalu `git status` di panggilan terpisah. `git branch -a` tidak diizinkan. Satu perintah yang
  ditolak menghentikan seluruh run. Untuk mencari teks, pakai satu `Select-String` biasa per panggilan, tanpa subekspresi. `git bundle list-heads` tidak diizinkan dan tidak perlu (resep bundle di skill ag-execute cukup).
- Commit memakai conventional commits, tanpa atribusi AI dan tanpa push. Tes ditulis dulu, gagal, lalu lulus, semuanya di VM.
- Tanpa paket Composer/npm baru, tanpa migrasi baru, dan tanpa mengubah enum atau isi database.
- Teks pengguna berbahasa Indonesia. **Teks yang ditulis di rencana ini dipakai persis.**
- Panel memakai Filament 5 (`/filamentphp/filament/v5.1.1` di context7, dipanggil langsung sebagai alat MCP; jangan membaca
  berkas di `~/.gemini/antigravity-cli/`). Otorisasi lewat policy dan `Gate`, bukan hanya `visible()`.
- Tes memakai PHPUnit dan `RefreshDatabase`. Filament dites lewat `Livewire::actingAs(...)->test(...)`, dengan zona
  `Asia/Jakarta`. Jangan memakai nama, nomor, atau email orang asli. Tes lama boleh diubah hanya bila ekspektasinya bertentangan
  dengan rencana ini.
- Tampilan memakai komponen Filament bawaan, tanpa CSS baru. `modern-web-guidance` **dilewati** (review UI oleh Claude).
- Hanya berkas yang disebut task (ditambah tes yang rusak karena perubahan task itu) yang boleh diubah. Temuan lain ditulis di
  log.

## Keputusan grilling (rekomendasi Claude, disetujui pemilik di muka)

| Hal | Keputusan |
|---|---|
| Urutan Unit Struktur | Isian dan kolom Urutan diganti seret-geser. Unit baru masuk paling bawah. |
| Hapus Unit yang punya Unit di bawahnya | Tombol nonaktif dengan alasan, tidak lagi gagal sesudah dikonfirmasi. |
| Tabel Kegiatan dan Jamaah | Hanya Ubah yang terlihat; aksi lain di menu ⋮. Kolom sekunder disembunyikan di HP. |
| Libur Kegiatan | Pop-up dijelaskan. Pola "Pekan ke" **tetap ada** (tidak dibuang). |
| Jenis Kegiatan | Isian awal **Lainnya**, jadi form cepat tidak tertahan. |
| Tempat Kegiatan | Contoh isian diganti, karena "Masjid Bukit Palma" terlihat seperti sudah terisi. |
| Alamat Jamaah | **Tetap wajib** (dipakai deteksi Wilayah dan impor). |
| Gabungkan Jamaah | Arah penggabungan dijelaskan: data mana yang tetap dan mana yang dihapus. |
| Pesan Kontak | Kontak bisa diketuk untuk membalas (WhatsApp atau email). Tanpa fitur "tandai belum dibaca". |
| Peran Pengguna | Tiap Peran diberi satu kalimat penjelasan. Inventaris dan Panitia Zakat **tetap ada** dengan keterangan "belum dipakai". |
| Kabar | Label "Sematkan…" diganti kata yang biasa. |
| Profil Masjid | Contoh untuk Status tanah. Editor Visi dan Misi hanya punya tebal, miring, dan daftar. |
| Jadwal Sholat | Kata "ihtiyat" diganti penjelasan; jadwal hari ini ditampilkan sesudah koreksi. |

## Task

### Task 1: Struktur — seret-geser urutan dan Hapus nonaktif dengan alasan

- **Tujuan:** Sekretariat tidak perlu mengetik angka urutan, dan tahu kenapa sebuah Unit tidak bisa dihapus.
- **Berkas:** `app/Policies/UnitPolicy.php`, `app/Models/Unit.php`, `app/Filament/Resources/Unit/Tables/UnitTable.php`,
  `app/Filament/Resources/Unit/Schemas/UnitForm.php`, `app/Filament/Resources/Unit/Pages/EditUnit.php` (bila Hapus-nya tidak
  memakai `UnitTable::hapusAction()`), `tests/Feature/StrukturTest.php`.
- **Langkah:**
  1. Tes di `StrukturTest`:
     - `test_unit_punya_anak_tidak_bisa_dihapus_dengan_alasan`: Unit dengan satu anak, user Sekretariat →
       `Gate::inspect('delete', $unit)` ditolak dengan pesan persis `Masih ada Unit di bawahnya. Hapus atau pindahkan dulu.`;
       Unit tanpa anak → diizinkan.
     - `test_hapus_unit_punya_anak_nonaktif_di_tabel`: `ListUnit` → `assertTableActionDisabled('delete', $unitInduk)`.
     - `test_hanya_sekretariat_boleh_mengurutkan_unit`: `reorder` diizinkan untuk Sekretariat, ditolak untuk Pimpinan.
     - `test_unit_baru_masuk_paling_bawah`: sudah ada Unit dengan `urutan` 1 dan 5 → Unit baru tanpa urutan mendapat 6.
     - `test_form_unit_tanpa_isian_urutan`: form Create Unit tidak punya isian `urutan`.
     Jalankan di VM; harus GAGAL.
  2. `UnitPolicy::delete()` mengembalikan `bool|Response`: `false` untuk non-Sekretariat, deny dengan pesan di atas bila
     `$unit->anak()->exists()`, selain itu `true`. Tambah `reorder(User $user): bool` = Sekretariat.
  3. `Unit`: hook `creating` seperti `KanalDonasi` (urutan null/0 → max+1).
  4. `UnitTable`: `->reorderable('urutan')`, hapus kolom `urutan`. `hapusAction()` membuang pengecekan `before()` dan
     menambah `->authorizationTooltip()`. `modalDescription` tetap.
  5. `UnitForm`: hapus `TextInput::make('urutan')` (seret-geser anggota `orderColumn('urutan')` di Repeater tetap).
  6. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** kelima tes lulus dan `StrukturTest` lama tetap lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter StrukturTest`
- **Di luar cakupan:** halaman publik Struktur dan urutan anggota.

### Task 2: Kegiatan — tabel muat di HP, pop-up Libur dijelaskan, isian awal

- **Tujuan:** Sekretariat bisa mencatat Kegiatan dengan cepat dan memahami arti Libur.
- **Berkas:** `app/Filament/Resources/Kegiatan/Tables/KegiatanTable.php`, `app/Filament/Resources/Kegiatan/Schemas/KegiatanForm.php`,
  `tests/Feature/KegiatanResourceTest.php`.
- **Langkah:**
  1. Tes di `KegiatanResourceTest`:
     - `test_jenis_kegiatan_baru_bawaan_lainnya`: form Create → isian `jenis` bernilai `lainnya`. Membuat Kegiatan dengan
       hanya judul dan jadwal wajib, tanpa menyentuh Jenis, berhasil dan tersimpan sebagai `lainnya`.
     - `test_modal_liburkan_dijelaskan`: action `liburkan` punya `modalDescription` persis
       `Tanggal yang dipilih tampil sebagai Libur di jadwal publik. Tanggal lain tetap berjalan seperti biasa.`.
       Action `batalkanLibur` punya `Tanggal yang dipilih kembali tampil sebagai jadwal biasa.`.
     - `test_aksi_jarang_di_menu_titik_tiga`: `liburkan`, `batalkanLibur`, dan `delete` berada di dalam `ActionGroup`;
       `edit` tidak. Cek lewat struktur `recordActions` tabel, bukan HTML.
     Jalankan di VM; harus GAGAL.
  2. `KegiatanTable`: `recordActions` = `EditAction::make()` + `ActionGroup::make([liburkan, batalkanLibur, hapusAction()])`.
     Kolom `jenis` dan `jadwal` memakai `->visibleFrom('md')`; `judul` dan `berikutnya` selalu tampil. Tambah
     `modalDescription` di atas. `DeleteAction` memakai `->authorizationTooltip()`.
  3. `KegiatanForm`: `jenis` → `->default(JenisKegiatan::Lainnya->value)`. `tempat` → placeholder `Contoh: Aula lantai 2`,
     helperText `Kosongkan bila di masjid.`.
  4. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** ketiga tes lulus dan `KegiatanResourceTest`/`JadwalKegiatanTest` lama tetap lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter Kegiatan`
- **Di luar cakupan:** pola "Pekan ke", logika Libur, halaman publik.

### Task 3: Jamaah — tabel muat di HP, Hapus dan Gabungkan dijelaskan

- **Tujuan:** petugas Data Jamaah tidak salah menekan Hapus atau Gabungkan, dan tahu data mana yang tetap.
- **Berkas:** `app/Filament/Resources/Jamaah/Tables/JamaahTable.php`, `app/Filament/Resources/Jamaah/Schemas/JamaahForm.php`,
  `app/Filament/Resources/Jamaah/Pages/EditJamaah.php`, `tests/Feature/JamaahResourceTest.php`.
- **Langkah:**
  1. Tes di `JamaahResourceTest`:
     - `test_aksi_jamaah_di_menu_titik_tiga`: `edit` berdiri sendiri; aksi `ubahWilayah` (nama action yang sudah ada), `gabungkan`,
       dan `delete` berada di `ActionGroup`.
     - `test_hapus_jamaah_dijelaskan`: `DeleteAction` di tabel dan di `EditJamaah` punya `modalDescription` persis
       `Data jamaah ini dihapus permanen. Akun login-nya (bila ada) tidak ikut terhapus.`.
     - `test_gabungkan_menjelaskan_arah`: untuk Jamaah bernama "Ahmad Contoh", heading `Gabungkan data dobel ke Ahmad Contoh`,
       deskripsi `Ahmad Contoh tetap ada. Data yang dipilih di bawah dihapus; isian yang kosong di Ahmad Contoh diisi dari data itu, dan akunnya (bila ada) pindah ke Ahmad Contoh.`,
       dan label isian `lain_id` `Data dobel yang akan dihapus`.
     - `test_kolom_tanda_bernama_kemungkinan_dobel`: kolom `mungkin_sama` berlabel `Kemungkinan dobel`.
     - `test_email_terkunci_dijelaskan`: Edit Jamaah yang punya `user_id` → isian `email` nonaktif dengan helperText
       `Terkunci karena sudah tertaut ke akun jamaah.`; tanpa `user_id` → helperText lama.
     Jalankan di VM; harus GAGAL.
  2. `JamaahTable`: `recordActions` = `EditAction` + `ActionGroup::make([ubah wilayah, gabungkan, delete])`. Kolom `jenis_kelamin`
     dan `punya_akun` memakai `->toggleable(isToggledHiddenByDefault: true)`; `alamat` memakai `->visibleFrom('md')`; `nama`,
     `no_wa`, `wilayah`, dan `mungkin_sama` selalu tampil. Teks di atas dipakai persis.
  3. `JamaahForm`: helperText `email` bergantung pada `$record?->user_id`.
  4. `EditJamaah`: `DeleteAction` memakai `modalDescription` yang sama.
  5. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** kelima tes lulus dan `JamaahResourceTest`/`DataJamaahTest` lama tetap lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter Jamaah`
- **Di luar cakupan:** Alamat tetap wajib, halaman Impor, dan N+1 di kolom `mungkin_sama` (dicatat saja).

### Task 4: Pesan Kontak — kontak bisa diketuk untuk membalas

- **Tujuan:** Sekretariat bisa membalas dari HP dengan satu ketukan.
- **Berkas:** `app/Models/PesanKontak.php`, `app/Filament/Resources/PesanKontak/Tables/PesanKontakTable.php`,
  `app/Filament/Resources/PesanKontak/Schemas/PesanKontakInfolist.php`, `tests/Feature/KontakTest.php`.
- **Langkah:**
  1. Tes di `KontakTest` untuk `PesanKontak::tautanBalas(): ?string`:
     - `test_tautan_balas_email`: kontak `jamaah@contoh.test` → `mailto:jamaah@contoh.test`.
     - `test_tautan_balas_wa`: kontak `0812-3456-7890` → `https://wa.me/6281234567890`; `+65 8123 4567` → `https://wa.me/6581234567`.
     - `test_tautan_balas_tidak_dikenali`: kontak `hubungi saya di masjid` → `null`.
     - `test_kolom_kontak_berupa_tautan`: tabel Pesan Kontak menampilkan `href="https://wa.me/6281234567890"` untuk pesan dengan
       kontak `081234567890`.
     Jalankan di VM; harus GAGAL.
  2. `PesanKontak::tautanBalas()`: bila `filter_var($kontak, FILTER_VALIDATE_EMAIL)` lolos → `mailto:`. Selain itu pakai
     `app(DataJamaah::class)->normalisasiWa($kontak)` dalam `try`/`catch (DonasiException)`: hasil non-null → `https://wa.me/`
     + digitnya saja, gagal → `null`.
  3. Tabel: kolom `kontak` `->url(fn ($record) => $record->tautanBalas())->openUrlInNewTab()`. Kolom `pesan` memakai
     `->visibleFrom('md')`. Infolist: entri kontak memakai `url` yang sama.
  4. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** keempat tes lulus dan `KontakTest` lama tetap lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter KontakTest`
- **Di luar cakupan:** tandai belum dibaca, form publik Kontak.

### Task 5: Pengguna — penjelasan Peran

- **Tujuan:** Admin tahu apa yang dibuka setiap Peran.
- **Berkas:** `app/Enums/Role.php`, `app/Filament/Resources/Users/Schemas/UserForm.php`,
  `app/Filament/Resources/Users/Tables/UsersTable.php`, `tests/Feature/UserResourceTest.php`.
- **Langkah:**
  1. Tes di `UserResourceTest`:
     - `test_setiap_peran_punya_penjelasan`: `Role::descriptions()` punya kunci untuk semua case, dengan nilai persis seperti
       daftar di langkah 2.
     - `test_form_pengguna_menampilkan_penjelasan_peran`: halaman Edit User memuat teks `Mengurus Keuangan dan Donasi: Transaksi, Dana, Rekening, Kategori, Kanal Donasi, Kampanye, Konfirmasi Donasi, Tutup Buku.`.
     Jalankan di VM; harus GAGAL.
  2. `Role::description(): string` dan `Role::descriptions(): array<string,string>` (value → teks), dengan teks persis:
     - Admin: `Mengatur Peran pengguna dan koreksi Jadwal Sholat.`
     - Pimpinan: `Melihat Keuangan, Donasi, Kegiatan, Kabar, Struktur, Pesan Kontak, dan Jamaah tanpa mengubah.`
     - Bendahara: `Mengurus Keuangan dan Donasi: Transaksi, Dana, Rekening, Kategori, Kanal Donasi, Kampanye, Konfirmasi Donasi, Tutup Buku.`
     - Staf Keuangan: `Mencatat Transaksi dan Transfer, serta mengoreksi atau membatalkan catatannya sendiri.`
     - Panitia Zakat: `Belum dipakai: modul Zakat belum ada.`
     - Sekretariat: `Mengurus Kegiatan, Kabar, Profil Masjid, Struktur, dan Pesan Kontak.`
     - Publikasi: `Menulis Kabar dan Kegiatan.`
     - Data Jamaah: `Mengurus data Jamaah dan impor.`
     - Inventaris: `Belum dipakai: modul Inventaris belum ada.`
     **Sebelum menulis**, cocokkan tiap kalimat dengan policy di `app/Policies/` dan `canAccess()` halaman di `app/Filament/Pages/`.
     Bila ada yang tidak cocok (mis. Pimpinan ternyata tidak melihat Struktur), tulis BLOCKED di log dengan daftar perbedaannya.
     Jangan mengarang kalimat sendiri.
  3. `UserForm`: `CheckboxList` memakai `->descriptions(Role::descriptions())`, dengan `->columns(1)` di HP
     (`['default' => 1, 'md' => 2]`).
  4. `UsersTable`: kolom `avatar` dan `email` memakai `->visibleFrom('md')`.
  5. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** kedua tes lulus dan `UserResourceTest`/`UserRolesTest` lama tetap lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter User`
- **Di luar cakupan:** menambah atau menghapus Peran, dan mengubah izin.

### Task 6: Kabar, Profil Masjid, Jadwal Sholat — kata yang biasa

- **Tujuan:** tidak ada istilah yang membingungkan di tiga halaman ini.
- **Berkas:** `app/Filament/Resources/Kabar/Schemas/KabarForm.php`, `app/Filament/Resources/Kabar/Tables/KabarTable.php`,
  `app/Filament/Pages/PengaturanProfil.php`, `app/Filament/Pages/PengaturanJadwalSholat.php` (+ view-nya bila ada),
  `tests/Feature/{KabarResourceTest,ProfilMasjidTest,JadwalSholatPageTest}.php`.
- **Langkah:**
  1. Tes:
     - `KabarResourceTest::test_label_tampil_paling_atas`: isian `sematkan_sampai` berlabel `Tampilkan paling atas di beranda sampai tanggal`
       dengan helperText `Kosongkan bila tidak perlu.`; kolom tabel berlabel `Paling atas sampai`.
     - `ProfilMasjidTest::test_status_tanah_ada_contoh`: isian `status_tanah` punya helperText `Contoh: Wakaf bersertifikat.`.
     - `ProfilMasjidTest::test_editor_visi_misi_ringkas`: editor `visi` dan `misi` hanya punya tombol `bold`, `italic`,
       `bulletList`, `orderedList`; editor `sejarah` tidak berubah.
     - `JadwalSholatPageTest::test_penjelasan_tanpa_istilah`: halaman tidak memuat `ihtiyat`, dan memuat
       `Tambah menit agar waktu yang tampil lebih lambat, atau tulis angka minus agar lebih awal. Batasnya -30 sampai 30 menit.`.
     - `JadwalSholatPageTest::test_jadwal_hari_ini_tampil`: halaman memuat bagian `Jadwal hari ini` dan jam Subuh dari
       `JadwalSholat::hari(CarbonImmutable::now('Asia/Jakarta'))['subuh']`; sesudah `save` dengan subuh +10 → jam Subuh yang tampil
       ikut berubah.
     Jalankan di VM; harus GAGAL.
  2. Kabar: label dan helper di atas. Kolom `sematkan_sampai` berlabel `Paling atas sampai` dan memakai `->visibleFrom('md')`.
  3. Profil: helperText `status_tanah`. `richEditor()` diberi parameter toolbar opsional; Visi dan Misi memakai
     `['bold', 'italic', 'bulletList', 'orderedList']`.
  4. Jadwal Sholat: deskripsi Section memakai teks di atas. Isian `terbit` diberi helperText
     `Dibuat lebih awal agar batas akhir waktu Subuh aman.`. Tambah `Section::make('Jadwal hari ini')` di atas form, berisi satu
     baris `Imsak 04:02 · Subuh 04:12 · …` dari `JadwalSholat::hari()`. Isinya dihitung ulang tiap render, jadi ikut berubah
     sesudah Simpan. Pakai `Text`/`TextEntry` Filament bawaan; cek nama komponennya di context7.
  5. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** kelima tes lulus dan tes lama ketiga berkas tetap lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter KabarResourceTest`, `sh scripts/vm-test.sh --filter ProfilMasjidTest`, `sh scripts/vm-test.sh --filter JadwalSholatPageTest`
- **Di luar cakupan:** cara hitung jadwal sholat dan halaman publik.

### Task 7: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh) dan lint Pint lewat skrip yang sama (skill vm-test).
- **Kriteria selesai:** 0 failed dan Pint bersih; angka passed/skipped dicatat di log.

## Hasil

Merge lokal ke `main` (`2042f6c`, fast-forward; suite VM `1613c45`: 640 lulus, 7883 asersi, Pint 240 berkas). Deploy uji
2026-11-26 tanpa migrasi: semua rute publik 200, `/panel` dialihkan ke `/masuk`, log tanpa galat. Belum dicoba: tampilan panel
di peramban sungguhan.

## Butuh pemilik

- Sesudah deploy uji: coba di HP menu Struktur, Kegiatan, Jamaah, Pesan Kontak, dan Pengguna.

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->

- Task 1: SELESAI | commit b7262d8 | `sh scripts/vm-test.sh --filter StrukturTest` → Tests: 14 passed (399 assertions) | merah dulu (7 failed, 7 passed di StrukturTest, commit 79f3b52); suite penuh 619 passed (7680 assertions), Pint PASS (240 files)
- Task 2: SELESAI | commit 9e9e850 | `sh scripts/vm-test.sh --filter Kegiatan` → Tests: 44 passed (733 assertions) | merah dulu (3 failed, 13 passed di KegiatanResourceTest, commit 904d9c5); suite penuh 622 passed (7709 assertions), Pint PASS (240 files)
- Task 3: SELESAI | commit 575851d | `sh scripts/vm-test.sh --filter Jamaah` → Tests: 132 passed (1440 assertions) | merah dulu (7 failed, 10 passed di JamaahResourceTest, commit 81c26f2); suite penuh 627 passed (7769 assertions), Pint PASS (240 files)
- Di luar cakupan terlihat: app/Filament/Resources/Jamaah/Tables/JamaahTable.php:85 menjalankan query Jamaah::query()->whereKey($record->id)->mungkinSama()->exists() per baris (N+1) di kolom mungkin_sama (tidak disentuh)
- Task 4: SELESAI | commit d585317 | `sh scripts/vm-test.sh --filter KontakTest` → Tests: 13 passed (324 assertions) | merah dulu (4 failed, 9 passed di KontakTest, commit 2ef29aa); suite penuh 631 passed (7791 assertions), Pint PASS (240 files)
- Task 5: BLOCKED | Pemeriksaan kecocokan teks Peran vs `app/Policies/` & `canAccess()` (`app/Filament/Pages/`) menemukan perbedaan sebelum menulis kode/tes: (1) Staf Keuangan (rencana: "Melihat Keuangan dan Donasi tanpa mengubah.") di `TransaksiPolicy` (`catat`, `transfer`, `batalkan`, `koreksi` transaksi sendiri via `User::bisaInputKeuangan`) bisa mencatat dan mengubah/membatalkan Transaksi buatannya sendiri, serta di `KonfirmasiDonasiPolicy::viewAny` tidak bisa melihat Konfirmasi Donasi (hanya Kanal Donasi dan Kampanye); (2) Pimpinan (rencana: "Melihat Keuangan, Donasi, dan Struktur tanpa mengubah.") di `KegiatanPolicy`, `KabarPolicy`, `PesanKontakPolicy`, dan `JamaahPolicy` juga bisa melihat Kegiatan, Kabar, Pesan Kontak, dan Jamaah; (3) Publikasi (rencana: "Menulis Kabar.") di `KegiatanPolicy` (`bisaLihat`, `bisaTulis`) juga bisa melihat, membuat, mengubah, dan menghapus Kegiatan; (4) Sekretariat (rencana: "Mengurus Kegiatan, Profil Masjid, Struktur, dan Pesan Kontak.") di `KabarPolicy` (`bisaLihat`, `bisaTulis`) juga bisa melihat, membuat, mengubah, dan menghapus Kabar; (5) Bendahara (rencana: "Mencatat dan mengoreksi Transaksi, menerima Konfirmasi Donasi, Tutup Buku.") juga mengurus Dana, Rekening, Kategori, Kanal Donasi, Kampanye, Transfer/Pindah Dana/Saldo Awal/Penyesuaian/Pembatalan Transaksi, menolak/mencocokkan Konfirmasi Donasi, dan melihat Laporan Keuangan. Pilihan: pakai teks baru dari Claude/pemilik (mohon tulis kalimat persis untuk tiap Peran yang berbeda dan assertion `UserResourceTest`), atau tetap pakai teks rencana apa adanya sementara policy disamakan di task lain?
  - **Jawaban Claude:** kalimat di Task 5 langkah 2 sudah ditulis ulang sesuai policy (izin tidak diubah). Pakai teks baru itu persis; assertion `test_form_pengguna_menampilkan_penjelasan_peran` memakai teks Bendahara yang baru.
- Task 5: SELESAI | commit 2693f33 | `sh scripts/vm-test.sh --filter User` → Tests: 23 passed (182 assertions) | merah dulu (3 failed, 20 passed di `--filter User`, commit 226a171); semua 9 Peran cocok dengan policy/Gate/canAccess; suite penuh 634 passed (7839 assertions), Pint PASS (240 files)
- Task 6: SELESAI | commit 5a97e50 | `sh scripts/vm-test.sh --filter KabarResourceTest`, `sh scripts/vm-test.sh --filter ProfilMasjidTest`, `sh scripts/vm-test.sh --filter JadwalSholatPageTest` → KabarResourceTest: Tests: 7 passed (280 assertions), ProfilMasjidTest: Tests: 8 passed (272 assertions), JadwalSholatPageTest: Tests: 7 passed (69 assertions) | merah dulu (commit f82b63b: KabarResourceTest 2 failed, 5 passed; ProfilMasjidTest 2 failed, 6 passed; JadwalSholatPageTest 2 failed, 5 passed); suite penuh 639 passed (7878 assertions), Pint PASS (240 files)
- Task 7: SELESAI | commit 75468fc | `sh scripts/vm-test.sh` → Tests: 639 passed (7878 assertions), 0 skipped, 0 failed (51.14s); Pint PASS (240 files) | suite penuh dan lint Pint bersih di VM

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->
- R1 (Penting, review standar Claude): `PesanKontak::tautanBalas()` menautkan email dari form publik yang lolos
  `FILTER_VALIDATE_EMAIL` tetapi berisi `?`, `&`, `%`, `=`, atau `#`, sehingga tautan `mailto:` bisa mengisi cc/body → kontak seperti
  itu tidak ditautkan | status: selesai (`1613c45`, dikerjakan Claude)
- Catatan (tidak diperbaiki): pop-up Ubah Wilayah Jamaah belum punya kalimat penjelasan (tidak ada di Task 3); `UnitPolicy::delete`
  dan kolom `mungkin_sama` Jamaah menjalankan satu query per baris; hook urutan `Unit` sama dengan `KanalDonasi` (duplikat).

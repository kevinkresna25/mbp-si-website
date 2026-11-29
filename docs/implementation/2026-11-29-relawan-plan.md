# Relawan pembangunan — rencana

- **Branch:** `relawan` (dibuat Claude dari `main` `49d05d6`)
- **Status:** selesai (VM `acfae12`: 790 lulus, Pint bersih; Claude memeriksa ulang di VM)
- **Keputusan sumber:** grilling pemilik 2026-11-29 ("ikut saranmu"), dicatat di
  `docs/superpowers/specs/2026-11-26-qris-dinamis-relawan-design.md` bagian **"Relawan pembangunan"**, dan glosarium
  `CONTEXT.md` (Relawan, Ekor relawan, Hak relawan, Klaim relawan, Pengajuan pencairan). Spek itu yang berlaku bila rencana ini
  kurang jelas.
- Rencana sebelumnya (pola kode, aturan): `docs/implementation/2026-11-27-papan-sedekah-v2-plan.md`.

## Konteks untuk AG

Takmir yang didaftarkan Bendahara menjadi **Relawan** dengan nomor 001–999. Sumbangan ke Dana **Pembangunan** yang tiga digit
terakhir nominalnya sama dengan nomor relawan (Rp100.000.003 → relawan 003) tercatat untuk relawan itu. Relawan menerima atau
menolak tiap sumbangan dari halaman publik `/relawan`. Dari sumbangan yang ia terima, relawan mendapat **Hak relawan** (bawaan
5%, dibulatkan ke bawah), lalu mengajukan pencairan. Bendahara menyetujui pengajuan itu, dan sistem membuat Transaksi keluar
dari Dana Pembangunan. Bila penyumbang lupa memakai ekor, relawan mengajukan **Klaim** dengan bukti transfer, dan Bendahara
mencocokkannya ke Transaksi yang sudah ada.

Baca dulu: spek di atas (bagian "Relawan pembangunan"), `app/Support/Keuangan.php` (`catat`, `catatSistem`),
`app/Support/Donasi.php` (pola validasi bukti, `kandidatCocok`), `app/Support/Qris/{SedekahQrisLayanan,RekapQrisLayanan}.php`,
`app/Models/{Transaksi,Dana,User,Setting,SedekahQris,KonfirmasiDonasi}.php`, `app/Exceptions/QrisException.php`,
`app/Policies/RekapQrisPolicy.php`, `app/Filament/Resources/RekapQris/**`, `app/Filament/Resources/Transaksi/Tables/TransaksiTable.php`,
`app/Filament/Pages/PengaturanQris.php` (pola halaman setelan), `app/Http/Controllers/DonasiController.php` (`bukti`),
`resources/views/pages/{⚡konfirmasi-donasi,⚡akun}.blade.php` (pola unggah dan halaman akun), `resources/views/layouts/app.blade.php`
(menu), `database/seeders/SedekahQrisContohSeeder.php`, `DESIGN.md`, `tests/Feature/{SedekahQrisLayananTest,RekapQrisTest,DonasiKonfirmasiTest,PanelQrisTest}.php`.

Aturan:

- **Satu perintah shell per panggilan alat**, tanpa `;`, `&&`, atau `|` (kecuali di dalam string `ssh vmtest`). Mulai dengan
  `git branch --show-current`, lalu `git status` di panggilan terpisah. `git branch -a` dan `git bundle list-heads` tidak
  diizinkan. Untuk mencari teks, pakai satu `Select-String` biasa per panggilan, tanpa subekspresi. Satu perintah yang ditolak
  menghentikan seluruh run.
- **Semua perintah shell (termasuk `git`, `scp`, `ssh vmtest`) dijalankan sinkron, tidak pernah sebagai tugas latar belakang.**
- Commit memakai conventional commits, tanpa atribusi AI dan tanpa push. Tes ditulis dulu, gagal, lalu lulus, di VM.
- Tanpa paket baru. Uang integer rupiah. Zona waktu `Asia/Jakarta`. Semua query harus jalan di MariaDB 11.8.
- Teks pengguna berbahasa Indonesia, sopan dan formal, sapaan **Anda**. **Teks yang ditulis di rencana ini dipakai persis.**
  Tanpa emoji.
- Tampilan publik mengikuti `DESIGN.md` (abu hangat dan grafit, keadaan tidak dibedakan oleh warna saja, target sentuh minimal
  44px `min-h-11`, teks dasar 18px). Panel memakai Filament 5 (`/filamentphp/filament/v5.1.1` di context7, dipanggil langsung
  sebagai alat MCP; jangan membaca berkas di `~/.gemini/antigravity-cli/`). Komponen Livewire 4 halaman publik memakai pola
  berkas `⚡*.blade.php`. `modern-web-guidance` **dilewati** (review UI oleh Claude).
- Transaksi tidak pernah dihapus. Semua perubahan uang lewat `App\Support\Keuangan`.
- Relawan **bukan** Peran (`App\Enums\Role` tidak diubah). Relawan tidak mendapat akses panel.
- Halaman relawan **tidak pernah menampilkan nama penyumbang**.
- Jangan memakai nama, nomor, atau email orang asli di kode dan tes.
- Hanya berkas yang disebut task (ditambah tes yang rusak karena perubahan task itu) yang boleh diubah. Temuan lain ditulis di
  log.

### Istilah kode (dipakai semua task)

- Dana Pembangunan = `Dana` dengan `kode = 'pembangunan'`.
- Setelan (`App\Models\Setting`): `relawan.aktif` (bool, bawaan `false`), `relawan.basis_poin` (int, bawaan `500` = 5%),
  `relawan.kategori_id` (id Kategori **Pengeluaran** aktif untuk pencairan; bawaan tidak ada).
- Hak = `intdiv($nominal * $basisPoin, 10000)`. Biaya penyedia belum ada (neto = nominal); kolom biaya **tidak** dibuat di
  rencana ini.
- Kode relawan untuk tampilan = nomor tiga digit (`str_pad($nomor, 3, '0', STR_PAD_LEFT)`), misalnya `003`.
- Ekor = `$nominal % 1000`. Ekor `0` tidak pernah cocok.
- Pengecualian domain: `App\Exceptions\RelawanException` (pola sama dengan `QrisException`); pesannya ditampilkan ke pengguna.
- Bendahara = `$user->hasRole(Role::Bendahara)`. Yang boleh melihat daftar di panel = `$user->bisaLihatKeuangan()`.

## Review Focus

1. Dua pengajuan pencairan berturut-turut yang jumlahnya melebihi sisa hak → pengajuan kedua ditolak (Task 3).
2. Transaksi sumbangan dibatalkan (Pembatalan/Koreksi) sesudah diterima relawan → haknya tidak lagi dihitung di sisa (Task 2).
3. Relawan lain atau jamaah biasa mencoba menjawab sumbangan, mengajukan pencairan, atau membuka bukti klaim milik orang lain →
   ditolak (Task 2, 4, 8).
4. Nominal berekor `000`, ekor nomor yang tidak terdaftar, relawan nonaktif, Dana selain Pembangunan, atau program mati →
   tidak tercatat untuk relawan (Task 1, 5).
5. Besaran diubah sesudah sumbangan tercatat → hak lama tidak berubah (Task 2).

## Task

### Task 1: Skema, model, pendaftaran, dan pencocokan ekor

- **Tujuan:** tabel relawan dan turunannya ada; Bendahara bisa mendaftarkan dan menonaktifkan relawan; sistem bisa menemukan
  relawan dari nominal dan menghitung hak.
- **Berkas:** `database/migrations/2026_11_29_000011_create_relawan_tables.php` (baru), `app/Enums/{StatusSumbanganRelawan,StatusPengajuan,JalurSumbangan}.php`
  (baru), `app/Models/{Relawan,SumbanganRelawan,KlaimRelawan,PengajuanPencairan}.php` (baru), `app/Models/User.php` (relasi
  `relawan()`), `app/Exceptions/RelawanException.php` (baru), `app/Support/Relawan/RelawanLayanan.php` (baru),
  `tests/Feature/RelawanSkemaTest.php` (baru), `tests/Feature/RelawanLayananTest.php` (baru).
- **Skema** (satu migrasi, semua FK `restrictOnDelete`):
  - `relawan`: `id`, `nomor` unsignedSmallInteger **unique**, `user_id` FK users **unique**, `aktif` boolean default true,
    timestamps.
  - `sumbangan_relawan`: `id`, `relawan_id` FK, `transaksi_id` FK transaksi **unique**, `nominal` unsignedBigInteger, `hak`
    unsignedBigInteger, `jalur` string(20), `status` string index, `dicatat_oleh` FK users nullable, `dijawab_at` dateTime
    nullable, timestamps.
  - `klaim_relawan`: `id`, `relawan_id` FK, `tanggal` date, `nominal` unsignedBigInteger, `bukti` string, `catatan` text nullable,
    `status` string index, `alasan_tolak` string nullable, `sumbangan_relawan_id` FK nullable unique, `diputuskan_oleh` FK users
    nullable, `diputuskan_at` dateTime nullable, timestamps.
  - `pengajuan_pencairan`: `id`, `relawan_id` FK, `nominal` unsignedBigInteger, `status` string index, `alasan_tolak` string
    nullable, `transaksi_id` FK transaksi nullable unique, `diputuskan_oleh` FK users nullable, `diputuskan_at` dateTime nullable,
    timestamps.
- **Antarmuka:**
  - `enum StatusSumbanganRelawan: string { Menunggu = 'menunggu'; Diterima = 'diterima'; Ditolak = 'ditolak'; }` dengan
    `label()` → `'Menunggu konfirmasi'`, `'Diterima'`, `'Ditolak'`.
  - `enum StatusPengajuan: string { Menunggu = 'menunggu'; Disetujui = 'disetujui'; Ditolak = 'ditolak'; }` dengan `label()` →
    `'Menunggu'`, `'Disetujui'`, `'Ditolak'` (dipakai klaim dan pencairan).
  - `enum JalurSumbangan: string { QrisWeb = 'qris_web'; Transfer = 'transfer'; QrisPoster = 'qris_poster'; Klaim = 'klaim'; }`
    dengan `label()` → `'QRIS website'`, `'Transfer bank'`, `'QRIS poster/kotak'`, `'Klaim bukti transfer'`.
  - `Relawan::kode(): string`; relasi `user()`, `sumbangan()`, `klaim()`, `pengajuan()`. `User::relawan(): HasOne`.
  - `RelawanLayanan::daftar(User $user, User $oleh): Relawan`: hanya Bendahara (`AuthorizationException`); nomor =
    `max(nomor) + 1` (termasuk relawan nonaktif), di dalam `DB::transaction` dengan kunci; lebih dari 999 →
    `RelawanException('Nomor relawan sudah habis (999).')`; user sudah relawan → `RelawanException('Pengguna ini sudah terdaftar sebagai relawan.')`.
  - `RelawanLayanan::aturAktif(Relawan $r, bool $aktif, User $oleh): void`: hanya Bendahara.
  - `RelawanLayanan::programAktif(): bool` (`Setting relawan.aktif`), `basisPoin(): int`, `hitungHak(int $nominal): int`.
  - `RelawanLayanan::cocokkanEkor(int $nominal): ?Relawan`: `null` bila program mati, ekor `0`, atau relawan bernomor ekor itu
    tidak ada/nonaktif.
- **Langkah:**
  1. Tes:
     - `RelawanSkemaTest::test_tabel_dan_kolom_relawan_ada` (pola `QrisSkemaTest`), `test_nomor_relawan_unik`,
       `test_satu_transaksi_hanya_satu_sumbangan_relawan` (insert kedua dengan `transaksi_id` sama → `QueryException`).
     - `RelawanLayananTest::test_bendahara_mendaftarkan_relawan_nomor_berurutan`: dua daftar → nomor 1 dan 2; `kode()` `'001'`.
     - `test_nomor_tidak_dipakai_ulang`: relawan 1 dinonaktifkan, daftar orang baru → nomor 2.
     - `test_bukan_bendahara_tidak_bisa_mendaftar` (Staf Keuangan dan jamaah biasa → `AuthorizationException`).
     - `test_nomor_habis_di_999` dan `test_user_sudah_relawan_ditolak` (pesan persis di atas).
     - `test_cocokkan_ekor`: program aktif, relawan 3 aktif → `cocokkanEkor(100_000_003)` = relawan 3; `100_000_000` → null;
       `100_000_004` (tidak terdaftar) → null; relawan 3 dinonaktifkan → null; program mati → null.
     - `test_hitung_hak_dibulatkan_ke_bawah`: basis poin 500 → `hitungHak(100_003)` = 5000; basis poin 250 → `hitungHak(1_999)` = 49.
     Jalankan di VM; harus GAGAL (kelas/tabel belum ada).
  2. Implementasi.
  3. Tes yang sama di VM; harus LULUS.
- **Kriteria selesai:** kedua berkas tes hijau.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "RelawanSkemaTest|RelawanLayananTest"`
- **Di luar cakupan:** panel, halaman publik.

### Task 2: Mencatat sumbangan untuk relawan, jawaban relawan, ringkasan hak

- **Tujuan:** sumbangan ke Pembangunan bisa dicatat untuk relawan (menunggu), relawan menerima/menolak, Bendahara mengganti atau
  melepas, dan ringkasan hak benar.
- **Berkas:** `app/Support/Relawan/RelawanLayanan.php`, `tests/Feature/RelawanLayananTest.php`.
- **Antarmuka:**
  - `catatUntuk(Transaksi $t, Relawan $r, JalurSumbangan $jalur, ?User $oleh): SumbanganRelawan`: status `Menunggu`, `nominal` =
    `$t->nominal`, `hak` = `hitungHak`. `$oleh = null` hanya untuk pemanggil sistem (QRIS web); selain itu `$oleh->bisaInputKeuangan()`
    wajib (`AuthorizationException`; perekap QRIS bisa Staf Keuangan). Ditolak dengan `RelawanException`:
    - program mati → `'Program relawan sedang tidak aktif.'`
    - relawan nonaktif → `'Relawan ini sudah nonaktif.'`
    - Transaksi dibatalkan, bukan pemasukan biasa, atau bukan Dana Pembangunan → `'Hanya pemasukan Dana Pembangunan yang bisa dicatat untuk relawan.'`
    - sudah tercatat → `'Transaksi ini sudah tercatat untuk relawan.'`
  - `jawab(SumbanganRelawan $s, bool $terima, User $oleh): void`: hanya user relawan pemilik (`AuthorizationException`); status harus
    `Menunggu` (selain itu `RelawanException('Sumbangan ini sudah dijawab.')`); isi `dijawab_at`.
  - `ganti(SumbanganRelawan $s, Relawan $baru, User $oleh): void` dan `lepas(SumbanganRelawan $s, User $oleh): void`: hanya
    Bendahara; status `Diterima` → `RelawanException('Sumbangan yang sudah diterima relawan tidak bisa diubah.')`. `ganti`
    menghitung ulang `hak` dengan besaran saat ini, status kembali `Menunggu`, `dijawab_at` null; relawan baru harus aktif.
    `lepas` menghapus baris `sumbangan_relawan` (Transaksi tetap).
  - `ringkasan(Relawan $r): array{hak_diterima: int, dicairkan: int, sisa: int, menunggu_konfirmasi: int, pengajuan_menunggu: int}`:
    `hak_diterima` = jumlah `hak` berstatus Diterima yang Transaksinya **tidak dibatalkan**; `dicairkan` = jumlah pengajuan
    Disetujui; `sisa` = `hak_diterima − dicairkan` (boleh negatif); `menunggu_konfirmasi` = jumlah baris Menunggu;
    `pengajuan_menunggu` = jumlah nominal pengajuan Menunggu.
- **Langkah:**
  1. Tes (buat Transaksi lewat `Keuangan::catat` seperti tes keuangan yang ada):
     - `test_catat_untuk_relawan_menunggu_dengan_hak`: 100.003 ke Pembangunan → baris Menunggu, hak 5000.
     - `test_catat_ditolak_untuk_dana_lain_dibatalkan_atau_ganda` (tiga pesan persis).
     - `test_catat_ditolak_saat_program_mati_atau_relawan_nonaktif`.
     - `test_relawan_menerima_dan_menolak`: terima → Diterima; tolak baris lain → Ditolak; menjawab lagi → `'Sumbangan ini sudah dijawab.'`.
     - `test_relawan_lain_tidak_bisa_menjawab` → `AuthorizationException`.
     - `test_bendahara_mengganti_dan_melepas`: ganti baris Ditolak ke relawan lain → Menunggu dengan hak dihitung ulang; lepas
       baris Menunggu → baris hilang, Transaksi tetap; ganti/lepas baris Diterima → pesan persis.
     - `test_besaran_berubah_hak_lama_tetap`: catat (500), ubah basis poin ke 1000, catat lagi → hak pertama tetap 5% dan kedua 10%.
     - `test_ringkasan_mengabaikan_transaksi_dibatalkan`: dua sumbangan diterima (hak 5000 + 2500), satu Transaksinya dibatalkan
       lewat `Keuangan::batalkan` → `hak_diterima` 2500.
     Jalankan di VM; harus GAGAL.
  2. Implementasi.
  3. Tes yang sama di VM; harus LULUS.
- **Kriteria selesai:** `RelawanLayananTest` hijau.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter RelawanLayananTest`
- **Di luar cakupan:** pencairan dan klaim (Task 3–4).

### Task 3: Pengajuan pencairan

- **Tujuan:** relawan mengajukan pencairan; Bendahara menyetujui (Transaksi keluar dari Pembangunan) atau menolak.
- **Berkas:** `app/Support/Relawan/RelawanLayanan.php`, `tests/Feature/RelawanPencairanTest.php` (baru).
- **Antarmuka:**
  - `ajukanPencairan(Relawan $r, int $nominal, User $oleh): PengajuanPencairan`: hanya user relawan pemilik; nominal minimal 1;
    di dalam transaksi DB dengan kunci baris `relawan`; batas = `sisa − pengajuan_menunggu`; melebihi →
    `RelawanException("Nominal melebihi sisa hak yang bisa diajukan ({batas dalam Rupiah::format}).")`. Relawan nonaktif tetap
    boleh mengajukan.
  - `setujuiPencairan(PengajuanPencairan $p, int $rekeningId, User $oleh): Transaksi`: hanya Bendahara; status harus Menunggu
    (`'Pengajuan ini sudah diputuskan.'`); `relawan.kategori_id` harus Kategori Pengeluaran aktif, selain itu
    `RelawanException('Kategori hak relawan belum diatur di Pengaturan Relawan.')`; periksa ulang nominal ≤ `sisa`; lalu
    `Keuangan::catat` dengan Dana Pembangunan, Rekening `$rekeningId`, tanggal hari ini (WIB), keterangan
    `"Pencairan hak relawan {kode}"`; isi `transaksi_id`, `diputuskan_oleh`, `diputuskan_at`.
  - `tolakPencairan(PengajuanPencairan $p, string $alasan, User $oleh): void`: hanya Bendahara; alasan wajib (trim, 3–255 karakter).
- **Langkah:**
  1. Tes:
     - `test_ajukan_dalam_batas_sisa`: sisa 5000 → ajukan 3000 lulus; ajukan 2001 → pesan dengan `Rp2.000`; ajukan 2000 lulus.
     - `test_relawan_lain_tidak_bisa_mengajukan` → `AuthorizationException`.
     - `test_bendahara_menyetujui_membuat_transaksi_keluar_pembangunan`: Transaksi keluar, Dana Pembangunan, Kategori dari setelan,
       nominal sama, keterangan `Pencairan hak relawan 001`; `ringkasan` `dicairkan` naik dan `pengajuan_menunggu` turun.
     - `test_setujui_tanpa_kategori_ditolak` dan `test_setujui_dua_kali_ditolak` (pesan persis).
     - `test_tolak_wajib_alasan`.
     Jalankan di VM; harus GAGAL.
  2. Implementasi.
  3. Tes yang sama di VM; harus LULUS.
- **Kriteria selesai:** `RelawanPencairanTest` hijau.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter RelawanPencairanTest`
- **Di luar cakupan:** tampilan.

### Task 4: Klaim relawan dan rute bukti

- **Tujuan:** relawan mengajukan klaim dengan bukti; Bendahara mencocokkan ke Transaksi atau menolak; bukti hanya bisa dibuka
  pemiliknya dan pengurus keuangan.
- **Berkas:** `app/Support/Relawan/RelawanLayanan.php`, `app/Http/Controllers/RelawanController.php` (baru), `routes/web.php`,
  `app/Policies/KlaimRelawanPolicy.php` (baru), `tests/Feature/RelawanKlaimTest.php` (baru).
- **Antarmuka:**
  - `ajukanKlaim(Relawan $r, string $tanggal, int $nominal, string $bukti, ?string $catatan, User $oleh): KlaimRelawan`: hanya
    user relawan pemilik; program aktif dan relawan aktif (pesan sama dengan Task 2); tanggal format `Y-m-d`, tidak di masa depan;
    nominal minimal 1; `$bukti` harus cocok `/^bukti-relawan\/[A-Za-z0-9]{1,100}\.(jpg|jpeg|png|webp|pdf)$/D` (selain itu
    `'Berkas bukti tidak valid.'`); catatan maksimal 500 karakter.
  - `kandidatKlaim(KlaimRelawan $k): Collection<int, Transaksi>`: pemasukan Dana Pembangunan yang berlaku, nominal sama, tanggal
    dalam ±7 hari dari tanggal klaim, belum tercatat untuk relawan mana pun; urut selisih tanggal terkecil.
  - `setujuiKlaim(KlaimRelawan $k, Transaksi $t, User $oleh): SumbanganRelawan`: hanya Bendahara; status klaim harus Menunggu;
    `$t` harus ada di `kandidatKlaim($k)` (selain itu `'Transaksi ini tidak cocok dengan klaim.'`); membuat sumbangan
    `jalur = Klaim`, status **Diterima**, `dijawab_at` sekarang; klaim Disetujui dengan `sumbangan_relawan_id`.
  - `tolakKlaim(KlaimRelawan $k, string $alasan, User $oleh): void`: aturan alasan sama dengan Task 3.
  - Rute `GET /relawan/bukti/{klaim}` → `RelawanController::bukti`, middleware `auth`, nama `relawan.bukti`; `Gate::authorize('view', $klaim)`;
    respons seperti `DonasiController::bukti` (disk `local`, `X-Content-Type-Options: nosniff`, 404 bila path tidak valid).
    `KlaimRelawanPolicy::view` = pemilik relawan atau `bisaLihatKeuangan()`.
- **Langkah:**
  1. Tes:
     - `test_ajukan_klaim_valid` dan `test_ajukan_klaim_tanggal_masa_depan_atau_bukti_salah_ditolak`.
     - `test_kandidat_klaim`: Transaksi Pembangunan nominal sama 3 hari sebelumnya → kandidat; nominal beda, Dana lain, 8 hari, atau
       sudah tercatat relawan → bukan kandidat.
     - `test_setujui_klaim_membuat_sumbangan_diterima` dan `test_setujui_klaim_transaksi_tidak_cocok_ditolak`.
     - `test_bukti_klaim_hanya_untuk_pemilik_dan_keuangan`: pemilik 200, Bendahara 200, relawan lain 403, tamu diarahkan ke login.
     Jalankan di VM; harus GAGAL.
  2. Implementasi.
  3. Tes yang sama di VM; harus LULUS.
- **Kriteria selesai:** `RelawanKlaimTest` hijau.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter RelawanKlaimTest`
- **Di luar cakupan:** form unggah (Task 8).

### Task 5: Otomatis dari QRIS web dan baris relawan di Rekap QRIS

- **Tujuan:** Sedekah QRIS lunas ke Pembangunan berekor relawan otomatis tercatat; Rekap QRIS punya baris relawan.
- **Berkas:** `app/Support/Qris/SedekahQrisLayanan.php`, `app/Support/Qris/RekapQrisLayanan.php`,
  `app/Filament/Resources/RekapQris/Pages/ListRekapQris.php`, `tests/Feature/SedekahQrisLayananTest.php`,
  `tests/Feature/RekapQrisTest.php`.
- **Antarmuka:**
  - `SedekahQrisLayanan::lunasi`: di dalam transaksi DB yang sama, sesudah Transaksi dibuat, bila Dana-nya Pembangunan dan
    `cocokkanEkor($nominal)` menemukan relawan → `catatUntuk($transaksi, $relawan, JalurSumbangan::QrisWeb, null)`.
  - `RekapQrisLayanan::simpan(?string $mulai, string $sampai, int $totalAplikasi, int $danaId, User $oleh, array $barisRelawan = [])`
    dengan `$barisRelawan` = `list<array{nominal: int, relawan_id: int}>`. Tiap baris (nominal ≥ 1, relawan aktif) menjadi
    `Keuangan::catat` ke **Dana Pembangunan** (Kategori dan Rekening dari setelan QRIS, tanggal = akhir periode) dengan keterangan
    `"QRIS poster/kotak lewat relawan {kode}, {periode}"`, lalu `catatUntuk(..., JalurSumbangan::QrisPoster, $oleh)`.
    `sisa = totalAplikasi − totalWeb − jumlah baris`; sisa negatif →
    `QrisException("Total tidak boleh lebih kecil dari Sedekah QRIS yang sudah tercatat ditambah baris relawan ({Rupiah}).")`.
    Kolom `rekap_qris` tidak berubah.
  - Form rekap: `Repeater` **"Sumbangan pembangunan lewat relawan"** (hanya tampil bila program aktif), tiap baris `nominal`
    (label "Nominal") dan `relawan_id` (label "Relawan", pilihan relawan aktif `"{kode} – {nama lengkap}"`, otomatis terisi dari
    ekor nominal saat nominal diubah, tetap bisa diganti). Teks bantuan: `"Salin baris berekor relawan dari histori aplikasi merchant."`
- **Langkah:**
  1. Tes:
     - `SedekahQrisLayananTest::test_lunas_berekor_relawan_tercatat_untuk_relawan`: Sedekah 50.003 ke Pembangunan → satu
       sumbangan relawan 3, jalur QrisWeb, Menunggu.
     - `test_lunas_ke_dana_lain_atau_tanpa_relawan_tidak_tercatat` (Dana Operasional berekor 003; Pembangunan berekor 009 tanpa
       relawan 9).
     - `RekapQrisTest::test_rekap_dengan_baris_relawan`: total 300.000, web 0, satu baris 100.003 relawan 3 → Transaksi 100.003 di
       Pembangunan dengan keterangan persis + sumbangan QrisPoster; sisa 199.997.
     - `test_rekap_baris_relawan_melebihi_total_ditolak`.
     Jalankan di VM; harus GAGAL.
  2. Implementasi.
  3. Tes yang sama di VM; harus LULUS, juga tes lama di kedua berkas.
- **Kriteria selesai:** `SedekahQrisLayananTest` dan `RekapQrisTest` hijau.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "SedekahQrisLayananTest|RekapQrisTest|PanelQrisTest"`
- **Di luar cakupan:** VA dan payment gateway.

### Task 6: Panel — daftar Relawan, Pengaturan Relawan, aksi di Transaksi

- **Tujuan:** Bendahara mendaftarkan relawan dan mengatur program; Transaksi berekor relawan ditandai dan bisa dicatat untuk relawan.
- **Berkas:** `app/Filament/Resources/Relawan/**` (baru: `RelawanResource`, `Pages/ListRelawan`, `Tables/RelawanTable`),
  `app/Policies/RelawanPolicy.php` (baru), `app/Filament/Pages/PengaturanRelawan.php` (baru),
  `resources/views/filament/pages/pengaturan-relawan.blade.php` (baru), `app/Filament/Resources/Transaksi/Tables/TransaksiTable.php`,
  `tests/Feature/PanelRelawanTest.php` (baru).
- **Perilaku:**
  - Grup navigasi **"Relawan"**. `RelawanResource` (label "Relawan"): tabel Nomor (kode), Nama (nama lengkap), Status
    ("Aktif"/"Nonaktif"), Sisa hak (Rupiah), Menunggu konfirmasi (angka). Aksi kepala **"Daftarkan relawan"** (Bendahara): pilih
    pengguna (cari nama lengkap, hanya yang belum relawan) → `daftar`. Aksi baris **"Nonaktifkan"**/**"Aktifkan"** (Bendahara,
    dengan konfirmasi) → `aturAktif`. Tanpa hapus dan tanpa sunting. `viewAny` = `bisaLihatKeuangan()`.
  - `PengaturanRelawan` (Bendahara saja, grup "Relawan", judul "Pengaturan Relawan"): toggle **"Program relawan aktif"**, isian
    **"Besaran hak (%)"** (0–100, dua desimal; disimpan `round(persen × 100)` ke `relawan.basis_poin`), pilihan **"Kategori
    pengeluaran hak relawan"** (Kategori Pengeluaran aktif; teks bantuan `"Buat dulu Kategori, misalnya Hak/fee amil, di menu Kategori."`).
  - `TransaksiTable`: kolom **"Relawan"**: `"{kode} · {status label}"` bila sudah tercatat; `"Ekor cocok {kode}?"` bila
    pemasukan Pembangunan belum tercatat dan `cocokkanEkor` menemukan relawan; selain itu kosong. Aksi baris **"Catat untuk
    relawan"** (Bendahara, program aktif, pemasukan Pembangunan berlaku yang belum tercatat): pilih relawan aktif, terisi dari
    ekor → `catatUntuk(..., JalurSumbangan::Transfer, $user)`. Hindari N+1 (eager load relasi sumbangan relawan).
- **Langkah:**
  1. Tes (pola `PanelQrisTest`, Livewire test Filament):
     - `test_bendahara_mendaftarkan_dan_menonaktifkan_relawan`; `test_staf_dan_pimpinan_tidak_melihat_aksi_bendahara`
       (Pimpinan melihat daftar tanpa aksi; jamaah biasa 403).
     - `test_pengaturan_relawan_menyimpan_setelan` (5.5% → `basis_poin` 550; kategori pemasukan ditolak).
     - `test_transaksi_berekor_ditandai_dan_dicatat_untuk_relawan`.
     Jalankan di VM; harus GAGAL.
  2. Implementasi.
  3. Tes yang sama di VM; harus LULUS, juga `TransaksiResourceTest`.
- **Kriteria selesai:** `PanelRelawanTest` dan `TransaksiResourceTest` hijau.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "PanelRelawanTest|TransaksiResourceTest"`
- **Di luar cakupan:** sumbangan, klaim, pengajuan di panel (Task 7).

### Task 7: Panel — Sumbangan relawan, Klaim, Pengajuan pencairan

- **Tujuan:** Bendahara memeriksa dan memutuskan semua yang menyangkut relawan.
- **Berkas:** `app/Filament/Resources/SumbanganRelawan/**`, `app/Filament/Resources/KlaimRelawan/**`,
  `app/Filament/Resources/PengajuanPencairan/**` (baru, masing-masing Resource + List + Table, tanpa form create/edit),
  `app/Policies/{SumbanganRelawanPolicy,PengajuanPencairanPolicy}.php` (baru), `app/Policies/KlaimRelawanPolicy.php`,
  `tests/Feature/PanelRelawanTest.php`.
- **Perilaku** (grup "Relawan"; `viewAny` = `bisaLihatKeuangan()`; aksi hanya Bendahara; filter status bawaan **Menunggu**):
  - **"Sumbangan relawan"**: Tanggal Transaksi, Relawan (kode + nama), Jalur, Nominal, Hak, Status. Aksi **"Ganti relawan"** dan
    **"Lepas"** (konfirmasi) untuk status selain Diterima.
  - **"Klaim relawan"**: Tanggal, Relawan, Nominal, Catatan, Status, tautan **"Lihat bukti"** (`relawan.bukti`, tab baru). Aksi
    **"Setujui"** (pilih Transaksi dari `kandidatKlaim`, label `"{tanggal} · {Rupiah} · {keterangan}"`; bila kosong tampilkan
    `"Belum ada Transaksi Pembangunan yang cocok. Catat dulu Transaksi-nya dari mutasi."`) dan **"Tolak"** (isian alasan).
  - **"Pengajuan pencairan"**: Tanggal ajuan, Relawan, Nominal, Sisa hak saat ini, Status. Aksi **"Setujui"** (pilih Rekening
    aktif; teks konfirmasi `"Sistem akan mencatat Transaksi keluar dari Dana Pembangunan."`) dan **"Tolak"** (alasan).
  - Pesan `RelawanException` tampil sebagai notifikasi gagal, seperti aksi Rekap QRIS.
- **Langkah:**
  1. Tes: `test_bendahara_mengganti_dan_melepas_sumbangan`, `test_bendahara_menyetujui_dan_menolak_klaim`,
     `test_bendahara_menyetujui_pengajuan_mencatat_transaksi`, `test_pimpinan_melihat_tanpa_aksi`. Jalankan di VM; harus GAGAL.
  2. Implementasi.
  3. Tes yang sama di VM; harus LULUS.
- **Kriteria selesai:** `PanelRelawanTest` hijau.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter PanelRelawanTest`
- **Di luar cakupan:** halaman publik.

### Task 8: Halaman Relawan untuk relawan

- **Tujuan:** relawan melihat hak, menjawab sumbangan, mengajukan pencairan, dan mengirim klaim dari situs publik.
- **Berkas:** `resources/views/pages/⚡relawan.blade.php` (baru), `routes/web.php`, `resources/views/layouts/app.blade.php`,
  `tests/Feature/RelawanPublikTest.php` (baru).
- **Perilaku:**
  - Rute `Route::livewire('/relawan', 'pages::relawan')->middleware(['auth', 'data-diri'])->name('relawan')`. User tanpa catatan
    relawan → 404.
  - Menu (desktop dan seluler, di dekat "Akun Saya"): tautan **"Relawan"** hanya untuk user yang punya catatan relawan; bila ada
    sumbangan Menunggu, tampil angka di sampingnya dengan teks pembaca layar `"{n} sumbangan menunggu konfirmasi"`.
  - Isi halaman, judul **"Relawan {kode}"**; bila nonaktif tampil `"Status Anda nonaktif. Sumbangan baru tidak lagi tercatat, tetapi sisa hak tetap bisa dicairkan."`:
    1. Ringkasan: **Hak diterima**, **Sudah dicairkan**, **Sisa hak**, **Pengajuan menunggu** (Rupiah).
    2. **"Menunggu konfirmasi Anda"**: tiap baris tanggal, jalur, nominal, hak, tombol **"Terima"** dan **"Tolak"**
       (`wire:confirm="Tolak sumbangan ini? Hak untuk sumbangan ini menjadi Rp0."`). Penjelasan di atas daftar: `"Periksa apakah sumbangan ini memang dari relasi Anda. Tiga digit terakhir nominal bisa saja kebetulan sama."`
       Kosong → `"Tidak ada sumbangan yang menunggu."`
    3. **"Ajukan pencairan"**: isian nominal (pola parse Rupiah yang ada), tombol **"Ajukan"**, batas tampil
       `"Paling banyak {Rupiah}."`; daftar pengajuan (tanggal, nominal, status, alasan tolak).
    4. **"Klaim sumbangan tanpa ekor"**: tanggal transfer, nominal, bukti (jpg, jpeg, png, webp, pdf; ukuran maksimal sama dengan
       Konfirmasi Donasi; disimpan `store('bukti-relawan', 'local')`, dihapus bila `ajukanKlaim` gagal), catatan opsional, tombol
       **"Kirim klaim"**; daftar klaim (tanggal, nominal, status, alasan tolak, tautan bukti).
    5. **"Riwayat sumbangan"**: tanggal, jalur, nominal, hak, status; 20 per halaman (komponen `paginasi` yang ada).
  - **Tidak ada nama penyumbang** di mana pun di halaman ini.
- **Langkah:**
  1. Tes: `test_halaman_relawan_hanya_untuk_relawan` (tamu → login, jamaah biasa 404), `test_menu_relawan_dan_jumlah_menunggu`,
     `test_relawan_menerima_dan_menolak_dari_halaman`, `test_ajukan_pencairan_dari_halaman` (lebih dari batas → pesan error),
     `test_kirim_klaim_dengan_bukti` (`UploadedFile::fake()`), `test_halaman_tidak_menampilkan_nama_penyumbang` (Sedekah QRIS
     dari user bernama "Penyumbang Rahasia Contoh" → teks itu tidak ada di halaman). Jalankan di VM; harus GAGAL.
  2. Implementasi.
  3. Tes yang sama di VM; harus LULUS.
- **Kriteria selesai:** `RelawanPublikTest` hijau; `npm run build` di VM lulus (skill vm-test) bila kelas Tailwind baru dipakai.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter RelawanPublikTest`
- **Di luar cakupan:** notifikasi email/WhatsApp.

### Task 9: Data contoh relawan

- **Tujuan:** situs uji punya relawan contoh supaya pemilik bisa mencoba alurnya.
- **Berkas:** `database/seeders/RelawanContohSeeder.php` (baru), `tests/Feature/RelawanContohSeederTest.php` (baru).
- **Perilaku:** bisa dijalankan berulang tanpa duplikat. Membuat Kategori Pengeluaran **"Hak/fee amil"** bila belum ada; setelan
  `relawan.aktif = true`, `relawan.basis_poin = 500`, `relawan.kategori_id`; satu user contoh (email `relawan@contoh.test`, nama
  "Relawan Contoh", dengan Data Diri lengkap seperti di `SedekahQrisContohSeeder`) sebagai relawan nomor berikutnya; tiga Transaksi
  Pembangunan berekor nomor itu lewat `Keuangan` (satu Menunggu, satu Diterima, satu Ditolak) dan satu pengajuan pencairan
  Menunggu sebesar setengah sisa hak. Membutuhkan `KeuanganContohSeeder` sudah jalan (Rekening dan Kategori pemasukan); bila tidak
  ada, berhenti dengan pesan di konsol tanpa error.
- **Langkah:**
  1. Tes `test_seeder_relawan_contoh_idempoten` (jalankan dua kali → satu relawan, tiga sumbangan, satu pengajuan). Jalankan di VM;
     harus GAGAL.
  2. Implementasi.
  3. Tes yang sama di VM; harus LULUS.
- **Kriteria selesai:** `RelawanContohSeederTest` hijau.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter RelawanContohSeederTest`
- **Di luar cakupan:** `DatabaseSeeder` tidak diubah (seeder contoh dijalankan manual saat deploy uji).

### Task 10: Suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh) dan lint Pint lewat skrip yang sama (skill vm-test).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed/skipped dicatat di log.

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama). -->
- Task 1: SELESAI | commit b192110 | `sh scripts/vm-test.sh --filter "RelawanSkemaTest|RelawanLayananTest"` → Tests: 10 passed (61 assertions) | merah dulu: BindingResolutionException Target class [App\Support\Relawan\RelawanLayanan] does not exist, Class "App\Models\Relawan" not found, tabel relawan belum ada (10 failed)
- Task 2: SELESAI | commit a65b432 | `sh scripts/vm-test.sh --filter RelawanLayananTest` → Tests: 15 passed (67 assertions) | merah dulu: Error Call to undefined method App\Support\Relawan\RelawanLayanan::catatUntuk() (8 failed, 7 passed)
- Task 3: SELESAI | commit 2784327 | `sh scripts/vm-test.sh --filter RelawanPencairanTest` → Tests: 8 passed (59 assertions) | merah dulu: Error Call to undefined method App\Support\Relawan\RelawanLayanan::ajukanPencairan() (8 failed)
- Task 4: SELESAI | commit d1de904 | `sh scripts/vm-test.sh --filter RelawanKlaimTest` → Tests: 8 passed (84 assertions) | merah dulu: Error Call to undefined method App\Support\Relawan\RelawanLayanan::ajukanKlaim() (8 failed)
- Task 5: SELESAI | commit 20eb567 | `sh scripts/vm-test.sh --filter "SedekahQrisLayananTest|RekapQrisTest|PanelQrisTest"` → Tests: 28 passed (636 assertions); `sh scripts/vm-test.sh` → Tests: 761 passed (10908 assertions), Pint PASS (293 files) | merah dulu: 4 failed, 18 passed (269 assertions) — SedekahQrisLayanan::lunasi belum mencatat sumbangan relawan, RekapQrisLayanan::simpan mengabaikan baris relawan, form ListRekapQris belum punya repeater relawan
- Task 6: SELESAI | commit 4bd9c08 | `sh scripts/vm-test.sh --filter "PanelRelawanTest|TransaksiResourceTest"` → Tests: 30 passed (736 assertions); `sh scripts/vm-test.sh` → Tests: 765 passed (11180 assertions), Pint PASS (299 files) | merah dulu (843801e): 4 failed (2 assertions) — RelawanResource dan PengaturanRelawan belum ada, kolom relawan di ListTransaksi belum ada; relasi sumbanganRelawan didaftarkan via Transaksi::resolveRelationUsing di TransaksiTable agar eager loading berjalan tanpa mengubah app/Models/Transaksi.php di luar berkas task
- Task 7: SELESAI | commit 93cc709 | `sh scripts/vm-test.sh --filter PanelRelawanTest` → Tests: 8 passed (594 assertions); `sh scripts/vm-test.sh` → Tests: 769 passed (11502 assertions), Pint PASS (310 files) | merah dulu (1ba6983): 4 failed, 4 passed (272 assertions) — SumbanganRelawanResource, KlaimRelawanResource, dan PengajuanPencairanResource belum ada
- Task 8: SELESAI | commit b3f634b | `sh scripts/vm-test.sh --filter RelawanPublikTest` → Tests: 7 passed (151 assertions); `sh scripts/vm-test.sh` → Tests: 776 passed (11653 assertions), Pint PASS (311 files) | merah dulu (30f650c): 7 failed (13 assertions) — Route [relawan] belum ada; hanya memakai kelas Tailwind yang sudah ada di template Blade
- Task 9: SELESAI | commit 28e740b | `sh scripts/vm-test.sh --filter RelawanContohSeederTest` → Tests: 6 passed (128 assertions); `sh scripts/vm-test.sh` → Tests: 782 passed (11781 assertions), Pint PASS (313 files) | merah dulu (c918f50): 6 failed (8 assertions) — BindingResolutionException Target class [Database\Seeders\RelawanContohSeeder] does not exist
- Task 10: SELESAI | commit 2eb4e3d | `sh scripts/vm-test.sh` → Tests: 782 passed (11781 assertions), 0 failed, 0 skipped, Pint PASS (313 files) | suite penuh dan Pint di VM pada HEAD 2eb4e3d (tanpa perubahan kode)
- R1: SELESAI | commit 743aa31 | `sh scripts/vm-test.sh --filter SedekahQrisLayananTest` → Tests: 11 passed (76 assertions); `sh scripts/vm-test.sh` → Tests: 783 passed (11791 assertions), Pint PASS (313 files) | merah dulu (51681c7): 1 failed, 10 passed (66 assertions) — RelawanException di catatUntuk ikut membatalkan transaksi pelunasan SedekahQrisLayanan::lunasi
- R2: SELESAI | commit 8dabad7 | `sh scripts/vm-test.sh --filter RelawanKlaimTest` → Tests: 9 passed (91 assertions); `sh scripts/vm-test.sh --filter RelawanLayananTest` → Tests: 16 passed (70 assertions); `sh scripts/vm-test.sh` → Tests: 785 passed (11801 assertions), Pint PASS (313 files) | merah dulu (c1f3733): RelawanKlaimTest 1 failed, 8 passed (85 assertions) dan RelawanLayananTest 1 failed, 15 passed (68 assertions) — setujuiKlaim dan ganti lolos saat program mati
- R3: SELESAI | commit e30c4d7 | `sh scripts/vm-test.sh --filter RelawanLayananTest` → Tests: 19 passed (87 assertions); `sh scripts/vm-test.sh` → Tests: 788 passed (11818 assertions), Pint PASS (313 files) | merah dulu (9d41da2): 3 failed, 16 passed (70 assertions) — KODE_DANA, bisaDicatat, dan opsiRelawanAktif belum ada di RelawanLayanan
- R4: SELESAI | commit 403c481 | `sh scripts/vm-test.sh --filter RelawanKlaimTest` → Tests: 10 passed (98 assertions); `sh scripts/vm-test.sh --filter RelawanPublikTest` → Tests: 8 passed (160 assertions); `sh scripts/vm-test.sh` → Tests: 790 passed (11834 assertions), Pint PASS (313 files) | merah dulu (b5a0c5e): RelawanKlaimTest 1 failed, 9 passed (93 assertions) dan RelawanPublikTest 1 failed, 7 passed (152 assertions) — ajukanKlaim belum membatasi 5 klaim Menunggu; diverifikasi pada HEAD 14c6bb2 (tanpa perubahan kode tambahan)

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. -->

- R1 (Penting): `SedekahQrisLayanan::lunasi` memanggil `cocokkanEkor` lalu `catatUntuk` di dalam transaksi pelunasan; bila
  `catatUntuk` melempar `RelawanException` (relawan baru dinonaktifkan atau program baru dimatikan di antaranya), **pelunasan
  ikut batal**. Pencatatan relawan tidak boleh menggagalkan pembayaran → bungkus pemanggilan `catatUntuk` dengan
  `try/catch (RelawanException $e)`, lalu `Log::warning('Sedekah QRIS tidak tercatat untuk relawan', ['referensi' => ..., 'pesan' => $e->getMessage()])`.
  Pemanggilan harus memakai savepoint (`DB::transaction` bersarang di dalam transaksi luar) supaya kegagalan tidak merusak
  transaksi luar. Tes `SedekahQrisLayananTest::test_gagal_catat_relawan_tidak_membatalkan_pelunasan`: ganti binding
  `RelawanLayanan` di container dengan turunan yang `catatUntuk`-nya melempar `RelawanException`, lunasi Sedekah 50.003 ke
  Pembangunan → `lunasi` mengembalikan Transaksi, Sedekah berstatus Lunas, tidak ada baris `sumbangan_relawan`. | status: selesai (743aa31)
- R2 (Penting): spek "Saat mati, tidak ada sumbangan baru yang tercatat untuk relawan" dan "Bendahara bisa menonaktifkan ...
  ekornya tidak lagi dicocokkan". `setujuiKlaim` dan `ganti` tidak memeriksa program aktif, dan `setujuiKlaim` tidak memeriksa
  relawan aktif → tambahkan pemeriksaan dengan pesan yang sama seperti `catatUntuk` (`'Program relawan sedang tidak aktif.'`,
  `'Relawan ini sudah nonaktif.'`). Tes di `RelawanKlaimTest` (`test_setujui_klaim_ditolak_saat_program_mati_atau_relawan_nonaktif`)
  dan `RelawanLayananTest` (`test_ganti_ditolak_saat_program_mati`). | status: selesai (8dabad7)
- R3 (Penting, CLAUDE.md "Satu cara per hal"): aturan yang sama ditulis di beberapa tempat.
  - Aturan ekor diulang di closure `$cocokkanEkor` di `TransaksiTable`. Tambahkan `RelawanLayanan::nomorDariEkor(int $nominal): ?int`
    (null bila nominal < 1 atau ekor 0), pakai di `cocokkanEkor` dan di `TransaksiTable` (tabel tetap memuat relawan aktif sekali
    per render lalu memetakan nomor, tanpa query per baris).
  - Pemeriksaan "pemasukan biasa Dana Pembangunan yang berlaku dan belum tercatat" ada di `catatUntuk` dan
    `TransaksiTable::bisaDicatatUntukRelawan` → satu metode publik `RelawanLayanan::bisaDicatat(Transaksi $t): bool` yang dipakai
    keduanya (tabel boleh memakai relasi yang sudah di-eager-load).
  - Kode `'pembangunan'` → satu konstanta publik `RelawanLayanan::KODE_DANA = 'pembangunan'` dipakai di `RelawanLayanan`,
    `SedekahQrisLayanan`, `RekapQrisLayanan`, `TransaksiTable` (hapus konstanta privat duplikat).
  - `relawanAktifOptions()` disalin di `ListRekapQris`, `SumbanganRelawanTable`, `TransaksiTable` → satu
    `RelawanLayanan::opsiRelawanAktif(): array<int, string>` (`"{kode} – {nama lengkap}"`, urut nomor).
  - Pilihan relawan otomatis dari ekor di `ListRekapQris` (`afterStateUpdated`) memakai `cocokkanEkor`.
  Tanpa perubahan perilaku; tes lama tetap hijau (`PanelRelawanTest`, `TransaksiResourceTest`, `RekapQrisTest`, `RelawanLayananTest`). | status: selesai (e30c4d7)
- R4 (Kecil, review keamanan): klaim tanpa batas bisa memenuhi disk (bukti sampai 5 MB per klaim). `ajukanKlaim` menolak bila
  relawan sudah punya 5 klaim Menunggu: `RelawanException('Masih ada 5 klaim yang menunggu keputusan Bendahara.')`. Di halaman
  `⚡relawan`, berkas bukti yang sudah disimpan dihapus bila `ajukanKlaim` gagal karena **apa pun** (`Throwable`, bukan hanya
  `DomainException`), lalu pengecualian non-domain dilempar ulang. Tes `RelawanKlaimTest::test_klaim_menunggu_dibatasi_lima`. | status: selesai (403c481)

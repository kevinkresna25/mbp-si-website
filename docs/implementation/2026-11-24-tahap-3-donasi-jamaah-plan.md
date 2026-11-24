# Tahap 3: Donasi + Jamaah — rencana

- **Branch:** `tahap-3-donasi-jamaah` (dibuat Claude dari `main` `9cc306a`)
- **Status:** selesai di branch (Task 1–12, R1–R4); review kode, keamanan, dan UI selesai; suite VM 262 lulus
  (`9bb0e5b`). Merge dan deploy uji: lihat Hasil.
- **Keputusan sumber:** grilling tahap 3 (2026-11-24, Q1–Q18, ringkasan di bawah), ADR
  `docs/adr/0004-batas-rilis-1.md` (tanpa payment gateway) dan `docs/adr/0005-jamaah-terpisah-dari-akun.md`,
  spec `docs/superpowers/specs/2026-11-23-rilis-1-design.md` (modul 2 Donasi, modul 4 Jamaah), glosarium
  `CONTEXT.md` bagian "Orang dan peran" dan "Donasi".

## Konteks untuk AG

Tahap ini menambah **donasi** dan **data jamaah**. Bendahara mengatur **Kanal Donasi** (QRIS dan/atau nomor
rekening, masing-masing terikat ke satu Dana, satu Rekening bank, dan Kategori bawaan) dan **Kampanye** (ajakan
donasi dengan target, mis. atap dan menara Rp 450 jt). Publik melihat keduanya di `/donasi`. Jamaah yang login
boleh mengirim **Konfirmasi Donasi** (nominal + bukti transfer); Bendahara memverifikasinya: Terima (menjadi
Transaksi lewat `Keuangan::catat`), Tolak (dengan alasan), atau Cocokkan ke Transaksi yang sudah dicatat dari
mutasi. Data **Jamaah** disimpan terpisah dari akun (`users`), boleh tanpa akun; sesudah login pertama setiap
orang wajib mengisi **Data Diri** sebelum fitur yang butuh login (konfirmasi, riwayat, panel) bisa dipakai.
Pengurus Data Jamaah bisa **Gabungkan** dua catatan yang ternyata orang yang sama. Panel Filament juga diberi
warna dan logo masjid.

Baca dulu: `CONTEXT.md`, `docs/adr/0005-jamaah-terpisah-dari-akun.md`, `app/Support/Keuangan.php` (metode
`catat`, `validasiBukti`), `app/Policies/TransaksiPolicy.php`, `app/Models/User.php`, `app/Enums/Role.php`,
`app/Http/Controllers/GoogleAuthController.php`, `app/Http/Controllers/KeuanganController.php` (`bukti`: pola
menyajikan berkas privat), `app/Filament/Resources/Transaksi/` (pola aksi modal + `KeuanganException` →
notifikasi), `app/Filament/Resources/Rekening/` (pola resource sederhana), `resources/views/pages/⚡keuangan.blade.php`
dan `resources/views/layouts/app.blade.php` (pola halaman publik), `tests/Feature/TransaksiResourceTest.php` dan
`tests/Feature/KeuanganPublikTest.php` (pola tes), `DESIGN.md` (untuk Task 9–11).

Aturan:
- **Bahasa:** teks yang dilihat orang dalam bahasa Indonesia, istilah persis dari `CONTEXT.md` (Kanal Donasi,
  Konfirmasi Donasi, Kampanye, Jamaah, Data Diri, Gabungkan, Dana, Rekening, Kategori, Transaksi, Tutup Buku).
  Nama kelas, tabel, kolom, route, dan pesan di rencana ini dipakai persis.
- **Uang:** integer rupiah, tampilan lewat `App\Support\Rupiah::format()`.
- **Satu pintu tulis:** semua perubahan status Konfirmasi Donasi lewat `App\Support\Donasi` (Task 2); semua
  Transaksi tetap lewat `App\Support\Keuangan`. Gabungkan dan tautan otomatis Jamaah lewat `App\Support\DataJamaah`
  (Task 3). Layar Filament, halaman Livewire, dan seeder tidak menulis tabel itu langsung kecuali disebut.
- **Satu pola:** panel = Filament 5 (`/filamentphp/filament/v5.1.1` di context7), halaman publik = Livewire 4
  page component (`Route::livewire`, berkas `resources/views/pages/⚡<nama>.blade.php`), Laravel 13. Tanpa paket
  Composer/npm baru. context7 dipanggil langsung sebagai alat MCP; jangan membaca berkas skema di
  `~/.gemini/antigravity-cli/mcp/` (dulu ditolak izin dan menghentikan run).
- **Berkas unggahan:** semua di disk `local` (privat, `storage/app/private`), nama acak (`hashName()` /
  bawaan Filament), tidak pernah di disk `public` dan tidak memakai `storage:link`. Gambar publik (QRIS, gambar
  Kampanye) disajikan lewat route (Task 5) seperti `KeuanganController@bukti`. Filament `FileUpload` selalu
  dengan `->preventFilePathTampering()`.
- **Database:** query harus jalan di MariaDB 11.8. Tanpa fungsi khusus SQLite/MySQL.
- **Tampilan:** ikuti `DESIGN.md` (token `neutral-*`, `white`, `grafit`, `emas`; tombol utama atap lengkung;
  tanpa kartu dan bayangan; emas tidak pernah sebagai teks di latar terang). `modern-web-guidance` **dilewati**
  di tahap ini (`npx` menggantung di sesi AG); review UI dikerjakan Claude. Untuk task UI pakai skill
  `better-accessibility` dari `C:\Users\Kevin Kresna\.gemini\config\skills\better-accessibility\SKILL.md`.
  Skill `antislop`/`antislop-ui` **tidak** dipakai di run ini (memeriksa berkas di luar repo yang ditolak izin).
- **Tes:** PHPUnit, `RefreshDatabase`, `Storage::fake('local')` untuk unggahan, tes Filament lewat
  `Livewire::actingAs(...)->test(...)`, `Carbon::setTestNow(...)` untuk "hari ini". Zona waktu `Asia/Jakarta`.
- **Pengecualian domain:** `App\Exceptions\DonasiException extends \DomainException` (baru, Task 2); pesannya
  ditampilkan ke orang apa adanya. Layar menangkap `\DomainException` (mencakup `KeuanganException`) → notifikasi
  galat Filament / pesan validasi Livewire, tanpa 500.

## Keputusan grilling (ringkas)

| Bagian | Keputusan |
|---|---|
| Kanal Donasi | Dana + Rekening (jenis Bank) + Kategori bawaan (Pemasukan) + data tampilan: nama, bank, nomor rekening, atas nama, gambar QRIS, urutan, aktif. Minimal salah satu dari nomor rekening atau QRIS. Diatur Bendahara. |
| Konfirmasi Donasi | Wajib login, **tidak wajib** dikirim (transfer tanpa konfirmasi dicatat Bendahara dari mutasi). Isi: Kanal, nominal, tanggal transfer, bukti (JPG/PNG/WebP/PDF ≤ 5 MB), catatan opsional (hanya untuk Bendahara). Maks. 5 berstatus Menunggu per akun. Jamaah boleh membatalkan selama Menunggu. |
| Verifikasi | Hanya Bendahara; Pimpinan melihat. Terima (Transaksi baru; nominal, tanggal, Kategori bisa disesuaikan), Tolak (alasan wajib, terlihat jamaah), Cocokkan ke Transaksi yang sudah ada (anti dobel). Aturan Keuangan tetap berlaku (bulan Tutup Buku ditolak). Pemberitahuan: angka antrean di menu panel. Bukti Konfirmasi menjadi bukti Transaksi. |
| Kampanye | Judul, Dana, target, terkumpul sebelum website, mulai, selesai (opsional), gambar, keterangan, urutan, aktif. Terkumpul = terkumpul sebelum website + Σ Transaksi biasa **masuk** yang berlaku ke Dana itu sejak mulai (sampai selesai bila ada); Pindah Dana, Transfer, Saldo Awal tidak dihitung. Langsung, tanpa menunggu Tutup Buku. Melewati target: garis penuh, angka jujur, "Target tercapai, alhamdulillah", donasi tetap boleh. Diatur Bendahara. |
| Payment gateway | Tidak di rilis 1 (ADR 0004). Konfirmasi Donasi cukup punya status dan `transaksi_id`; tanpa kolom tambahan "untuk nanti". |
| Jamaah | Tabel sendiri, akun opsional. Data Diri: nama, WhatsApp (opsional, disarankan), jenis kelamin, alamat (Bukit Palma + blok/nomor, atau alamat di luar). Ditambah email (diisi pengurus, opsional) dan catatan pengurus (tidak pernah terlihat jamaah). |
| Wajib Data Diri | Sesudah login, orang tanpa catatan Jamaah diarahkan ke `/akun` untuk mengisi Data Diri. Yang dikunci: Konfirmasi Donasi, riwayat, panel. Halaman publik tetap terbuka. Nama terisi dari Google. |
| Tautan otomatis | Saat login, akun ditautkan ke catatan Jamaah tanpa akun yang emailnya sama (email Google). Selain itu tidak ada tautan otomatis. |
| Gabungkan | Hanya Peran Data Jamaah, untuk dua catatan mana pun. Tanda "Mungkin sama" (WA sama atau nama sama, huruf besar/kecil diabaikan) hanya petunjuk. Catatan yang dipilih tetap; isian kosongnya diisi dari catatan lain; akun ikut pindah; catatan lain dihapus. Kedua catatan punya akun → ditolak. Jamaah tidak melihat prosesnya. |
| Akses Jamaah | Data Jamaah: lihat, tambah, ubah, hapus, Gabungkan. Pimpinan: lihat. Tanpa ekspor. Jamaah hanya melihat/mengubah Data Dirinya sendiri di `/akun`. |
| Halaman | `/donasi` (Kampanye + Kanal + ajakan konfirmasi), `/donasi/konfirmasi` (form), `/akun` (Data Diri + riwayat konfirmasi). Kop: tautan `Donasi`; sesudah login tautan `Masuk` diganti nama orang (ke `/akun`) + `Keluar`. Beranda: bagian Infaq (progres satu Kampanye teratas bila ada + tombol ke `/donasi`). |
| Panel | Warna (utama emas, abu hangat), logo, font Plus Jakarta Sans lokal, terang/gelap, tata letak bawaan. |
| Di luar tahap | Daftar kajian di beranda (tahap 4), hapus akun sendiri (tahap 4), ekspor, email/WA notifikasi, payment gateway. |

## Review Focus

1. Jamaah memanggil aksi Livewire/route yang bukan untuknya: membatalkan Konfirmasi milik orang lain, membuka
   bukti orang lain lewat `/donasi/bukti/{id}`, atau Staf Keuangan/Admin memanggil `terima` → ditolak oleh
   `Donasi` sendiri lewat policy, bukan hanya `visible()` (Task 2, 6, 8).
2. Dua Bendahara memverifikasi Konfirmasi yang sama bersamaan → hanya satu Transaksi. `Donasi` mengunci baris
   Konfirmasi (`lockForUpdate`) dan memeriksa status di dalam transaksi DB; `transaksi_id` unik (Task 2).
3. Path bukti/gambar dari state Livewire yang dipalsukan (menunjuk berkas lain di disk `local`) → ditolak oleh
   regex path di `Donasi`/`Keuangan` dan `preventFilePathTampering()` (Task 2, 5, 8).
4. Gerbang Data Diri tidak bisa dilewati lewat URL langsung ke `/panel/...` atau `/donasi/konfirmasi`, dan
   tidak mengunci halaman publik atau `/keluar` (Task 4).
5. Tautan otomatis hanya lewat email Google yang sama persis dengan email catatan Jamaah tanpa akun; nomor WA
   atau nama tidak pernah menautkan (Task 3).
6. `/donasi` dan beranda tidak memuat nama donatur, catatan konfirmasi, atau keterangan Transaksi (Task 8–9).

## Peta berkas

| Berkas | Isi |
|---|---|
| `database/migrations/2026_11_24_000003_create_donasi_jamaah_tables.php` | `kanal_donasi`, `kampanye`, `jamaah`, `konfirmasi_donasi` |
| `app/Enums/{StatusKonfirmasi,JenisKelamin}.php` | enum |
| `app/Models/{KanalDonasi,Kampanye,Jamaah,KonfirmasiDonasi}.php` | model |
| `database/factories/{JamaahFactory,UserFactory}.php` | factory (User default punya Jamaah) |
| `app/Support/Donasi.php`, `app/Exceptions/DonasiException.php` | pintu tulis Konfirmasi Donasi |
| `app/Support/DataJamaah.php` | normalisasi WA, tautan otomatis, Gabungkan |
| `app/Policies/{KanalDonasiPolicy,KampanyePolicy,KonfirmasiDonasiPolicy,JamaahPolicy}.php` | siapa boleh apa |
| `app/Http/Middleware/PastikanDataDiri.php` | gerbang Data Diri |
| `app/Http/Controllers/DonasiController.php` | bukti konfirmasi, gambar QRIS, gambar Kampanye |
| `app/Filament/Resources/{KanalDonasi,Kampanye,KonfirmasiDonasi,Jamaah}/...` | layar panel |
| `resources/views/pages/⚡{donasi,konfirmasi-donasi,akun}.blade.php` | halaman publik |
| `database/seeders/DonasiContohSeeder.php` | data contoh deploy uji |

## Task

### Task 1: Skema, enum, model, factory

- **Tujuan:** tabel dan model Donasi + Jamaah ada; setiap User dari factory punya catatan Jamaah.
- **Berkas:** migrasi di peta berkas, dua enum, empat model, `app/Models/User.php` (relasi), `JamaahFactory`,
  `UserFactory`, `tests/Feature/DonasiSkemaTest.php`
- **Interfaces (Produces):**
  - Enum string-backed dengan `label(): string`: `StatusKonfirmasi`: `Menunggu='menunggu'` (Menunggu),
    `Diterima='diterima'` (Diterima), `Ditolak='ditolak'` (Ditolak), `Dibatalkan='dibatalkan'` (Dibatalkan).
    `JenisKelamin`: `LakiLaki='laki_laki'` (Laki-laki), `Perempuan='perempuan'` (Perempuan).
  - Tabel `kanal_donasi`: `id`, `nama` (string unik), `dana_id`, `rekening_id`, `kategori_id` (FK restrict),
    `bank` (string nullable, mis. `BSI`), `nomor_rekening` (string nullable), `atas_nama` (string nullable),
    `qris` (string nullable, path disk `local`), `urutan` (unsignedSmallInteger default 0), `aktif` (bool
    default true), timestamps.
  - Tabel `kampanye`: `id`, `judul` (string), `keterangan` (text nullable), `dana_id` (FK restrict), `target`
    (unsignedBigInteger), `terkumpul_awal` (unsignedBigInteger default 0), `mulai` (date), `selesai` (date
    nullable), `gambar` (string nullable, path disk `local`), `urutan` (unsignedSmallInteger default 0),
    `aktif` (bool default true), timestamps.
  - Tabel `jamaah`: `id`, `user_id` (FK nullable unik ke `users`, `nullOnDelete`), `nama` (string),
    `no_wa` (string(20) nullable, indeks; selalu bentuk `62…`), `jenis_kelamin` (string), `di_bukit_palma`
    (bool), `blok` (string(20) nullable), `alamat` (string(255) nullable), `email` (string nullable unik,
    huruf kecil), `catatan` (text nullable), timestamps.
  - Tabel `konfirmasi_donasi`: `id`, `user_id` (FK restrict), `kanal_donasi_id` (FK restrict), `nominal`
    (unsignedBigInteger), `tanggal_transfer` (date), `bukti` (string, path disk `local`), `catatan` (text
    nullable), `status` (string, indeks), `alasan_tolak` (text nullable), `transaksi_id` (FK nullable **unik**
    ke `transaksi`, restrict), `diverifikasi_oleh` (FK nullable `users`), `diverifikasi_at` (datetime
    nullable), timestamps.
  - Model: `KanalDonasi` (`$table = 'kanal_donasi'`, relasi `dana`, `rekening`, `kategori`, `konfirmasi`;
    scope `aktif()`; `isDipakai()` = ada Konfirmasi), `Kampanye` (`$table = 'kampanye'`, cast `mulai`,
    `selesai` → `immutable_date`; relasi `dana`; scope `tampil()` = aktif **dan** `mulai` ≤ hari ini **dan**
    (`selesai` null atau ≥ hari ini), urut `urutan`, `id`; `terkumpul(): int` = `terkumpul_awal` + Σ `nominal`
    Transaksi `berlaku()` dengan `jenis` = `Biasa`, `arah` = `Masuk`, `dana_id` sama, `tanggal` ≥ `mulai` dan ≤
    (`selesai` ?? hari ini); `tercapai(): bool` = `terkumpul() >= target`; `persen(): int` = min(100,
    floor(terkumpul × 100 / target))), `Jamaah` (`$table = 'jamaah'`, cast `jenis_kelamin` → `JenisKelamin`,
    `di_bukit_palma` bool; relasi `user`; `alamatLengkap(): string` = `Perumahan Bukit Palma <blok>` atau
    `alamat`), `KonfirmasiDonasi` (`$table = 'konfirmasi_donasi'`, cast `status` → `StatusKonfirmasi`,
    `tanggal_transfer` → `immutable_date`, `diverifikasi_at`; relasi `user`, `kanal`, `transaksi`,
    `pemeriksa`). `User`: relasi `jamaah()` (hasOne) dan `konfirmasiDonasi()` (hasMany).
  - `JamaahFactory` (nama, jenis kelamin acak, `di_bukit_palma` true, `blok` mis. `C-5`, `no_wa` null).
    `UserFactory`: `afterCreating` membuat Jamaah untuk user itu (nama sama, email sama); state
    `tanpaDataDiri()` mematikannya. Tes lama tetap lulus tanpa diubah.
- **Langkah:**
  1. Tes `DonasiSkemaTest`: `test_user_factory_membuat_jamaah`, `test_state_tanpa_data_diri`,
     `test_kampanye_terkumpul_hanya_pemasukan_biasa_sejak_mulai` (Transaksi dibuat lewat
     `Keuangan::catat`/`pindahDana`/`saldoAwal`/`transfer` dengan Bendahara: pemasukan Pembangunan sebelum
     `mulai` tidak dihitung, sesudahnya dihitung, Pindah Dana masuk ke Pembangunan, Saldo Awal, dan Transfer
     tidak dihitung, Transaksi dibatalkan tidak dihitung, pemasukan Operasional tidak dihitung, `terkumpul_awal`
     ditambahkan), `test_kampanye_selesai_tidak_menghitung_sesudahnya`, `test_kampanye_persen_dibatasi_100`
     (terkumpul 480 jt, target 450 jt → `persen()` 100, `tercapai()` true, `terkumpul()` 480 jt),
     `test_kampanye_tampil_scope` (nonaktif, belum mulai, sudah selesai → tidak tampil),
     `test_transaksi_id_konfirmasi_unik`, `test_alamat_lengkap`. Jalankan di VM, harus GAGAL.
  2. Implementasi. 3. Tes lulus, suite penuh tetap lulus.
- **Kriteria selesai:** `DonasiSkemaTest` lulus; suite penuh lulus tanpa mengubah tes lama.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter DonasiSkemaTest` lalu `sh scripts/vm-test.sh`
- **Di luar cakupan:** aturan tulis (Task 2–3), layar.

### Task 2: Pintu tulis Konfirmasi Donasi

- **Tujuan:** `App\Support\Donasi` mengirim, membatalkan, menerima, menolak, dan mencocokkan Konfirmasi Donasi
  dengan aturan dan hak akses.
- **Berkas:** `app/Support/Donasi.php`, `app/Exceptions/DonasiException.php`,
  `app/Policies/KonfirmasiDonasiPolicy.php`, `app/Support/Keuangan.php` (hanya regex `validasiBukti`),
  `tests/Feature/DonasiKonfirmasiTest.php`
- **Interfaces:**
  - `KonfirmasiDonasiPolicy`: `viewAny` → Bendahara atau Pimpinan; `view(User, KonfirmasiDonasi)` → pemilik
    (`user_id`) atau Bendahara atau Pimpinan; `verifikasi` → Bendahara; `batalkan(User, KonfirmasiDonasi)` →
    pemilik **dan** status Menunggu; `create`, `update`, `delete`, `deleteAny` → false.
  - `Keuangan::validasiBukti` regex menjadi
    `/^(bukti-transaksi|bukti-donasi)\/[A-Za-z0-9]{1,100}\.(jpg|jpeg|png|webp|pdf)$/D` (selain itu tidak ada
    perubahan di `Keuangan`).
  - `Donasi` (dipanggil `app(Donasi::class)`), `User $oleh` terakhir:
    - `kirim(array $data, User $oleh): KonfirmasiDonasi`. `$data`: `kanal_donasi_id`, `nominal` (int),
      `tanggal_transfer` (Y-m-d), `bukti` (path), `catatan` (?string). Status Menunggu.
    - `batalkan(KonfirmasiDonasi $k, User $oleh): void` → status Dibatalkan.
    - `terima(KonfirmasiDonasi $k, array $data, User $oleh): Transaksi`. `$data`: `tanggal`, `nominal`,
      `kategori_id`. Memanggil `Keuangan::catat` dengan `dana_id`/`rekening_id` dari Kanal, `keterangan` =
      `Konfirmasi Donasi #<id>`, `bukti` = `$k->bukti`; lalu status Diterima, `transaksi_id`,
      `diverifikasi_oleh`, `diverifikasi_at`.
    - `tolak(KonfirmasiDonasi $k, string $alasan, User $oleh): void` → Ditolak + `alasan_tolak`.
    - `cocokkan(KonfirmasiDonasi $k, Transaksi $t, User $oleh): void` → Diterima + `transaksi_id` = `$t->id`
      (Transaksi tidak diubah).
    - `kandidatCocok(KonfirmasiDonasi $k): Collection<Transaksi>`: Transaksi `berlaku()`, jenis `Biasa`, arah
      `Masuk`, Dana dan Rekening sama dengan Kanal, belum dipakai Konfirmasi lain, `tanggal` dalam ±14 hari
      dari `tanggal_transfer`, urut selisih nominal lalu tanggal.
- **Aturan** (pelanggaran → `DonasiException` dengan pesan persis, tidak ada perubahan; hak akses →
  `AuthorizationException` lewat `Gate::forUser($oleh)->authorize(...)`):
  - `kirim`: `$oleh` belum punya Jamaah → `Lengkapi Data Diri dulu.`; Kanal tidak aktif → `Kanal Donasi ini
    sudah tidak dipakai.`; nominal < 1 → `Nominal harus lebih dari 0.`; > 1.000.000.000 → `Nominal terlalu
    besar.`; tanggal tidak valid (parse ketat `!Y-m-d`) → `Tanggal tidak valid.`; setelah hari ini → `Tanggal
    tidak boleh setelah hari ini.`; catatan > 500 karakter → `Catatan paling banyak 500 karakter.`; `bukti` tidak
    cocok `/^bukti-donasi\/[A-Za-z0-9]{1,100}\.(jpg|jpeg|png|webp|pdf)$/D` → `Berkas bukti tidak valid.`; sudah ada
    5 Konfirmasi Menunggu milik `$oleh` → `Masih ada 5 konfirmasi yang menunggu diperiksa. Tunggu sampai
    Bendahara memeriksanya.` (hitung di dalam `DB::transaction` sesudah `User::whereKey($oleh->id)->lockForUpdate()`).
  - `batalkan`, `terima`, `tolak`, `cocokkan`: di dalam `DB::transaction`, baris Konfirmasi dikunci ulang
    (`lockForUpdate`); status bukan Menunggu → `Konfirmasi ini sudah diperiksa.` (untuk `batalkan`: `Konfirmasi
    ini sudah diperiksa atau dibatalkan.`).
  - `terima`: Kategori bukan Pemasukan → `Kategori harus Pemasukan.`; pelanggaran aturan Keuangan (bulan Tutup
    Buku, nonaktif, dll.) diteruskan sebagai `KeuanganException` apa adanya dan status tetap Menunggu.
  - `tolak`: alasan kosong → `Alasan wajib diisi.`; > 500 karakter → `Alasan paling banyak 500 karakter.`
  - `cocokkan`: Transaksi dibatalkan, bukan `Biasa`, bukan `Masuk`, atau Dana/Rekening beda dari Kanal →
    `Transaksi harus pemasukan ke <Dana> di <Rekening>.`; sudah dipakai Konfirmasi lain → `Transaksi ini sudah
    dicocokkan dengan konfirmasi lain.`
- **Langkah:**
  1. Tes `DonasiKonfirmasiTest` (`Carbon::setTestNow('2026-11-24 10:00')`, Bendahara, Staf Keuangan, Pimpinan,
     dua Jamaah; Kanal ke Pembangunan/BSI dengan Kategori `Infaq Transfer`): `test_jamaah_mengirim_konfirmasi`,
     `test_tanpa_data_diri_ditolak` (`User::factory()->tanpaDataDiri()`), `test_kanal_nonaktif_ditolak`,
     `test_nominal_dan_tanggal_divalidasi` (0, 1.000.000.001, `2026-02-30`, besok), `test_path_bukti_palsu_ditolak`
     (`livewire-tmp/x.jpg`, `bukti-transaksi/a.jpg`, `bukti-donasi/../x.jpg`),
     `test_batas_lima_menunggu` (konfirmasi ke-6 ditolak; sesudah satu Ditolak, kirim lagi berhasil),
     `test_jamaah_membatalkan_miliknya`, `test_jamaah_tidak_bisa_membatalkan_milik_orang_lain`
     (`AuthorizationException`), `test_tidak_bisa_membatalkan_yang_sudah_diterima`,
     `test_bendahara_menerima_membuat_transaksi` (Transaksi Masuk ke Dana/Rekening Kanal, nominal dan tanggal
     disesuaikan dari data, `bukti` = path konfirmasi, `keterangan` `Konfirmasi Donasi #<id>`, status Diterima,
     `Kampanye::terkumpul()` bertambah), `test_terima_kedua_kali_ditolak` (tidak ada Transaksi kedua),
     `test_terima_di_bulan_tutup_buku_ditolak_status_tetap_menunggu`, `test_terima_kategori_pengeluaran_ditolak`,
     `test_staf_keuangan_dan_pimpinan_tidak_bisa_verifikasi`, `test_tolak_dengan_alasan`,
     `test_tolak_tanpa_alasan_ditolak`, `test_cocokkan_ke_transaksi_mutasi` (tidak ada Transaksi baru),
     `test_cocokkan_transaksi_yang_sama_dua_kali_ditolak`, `test_cocokkan_dana_berbeda_ditolak`,
     `test_kandidat_cocok` (hanya yang memenuhi syarat, rentang ±14 hari). Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus, juga `KeuanganCatatTest` dan `TransaksiResourceTest`.
- **Kriteria selesai:** ketiga kelas tes lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DonasiKonfirmasiTest|KeuanganCatatTest|TransaksiResourceTest"`
- **Di luar cakupan:** layar (Task 6, 8).

### Task 3: Data Jamaah — WA, tautan otomatis, Gabungkan, policy

- **Tujuan:** aturan data jamaah ada di satu tempat dan tautan lewat email terjadi saat login.
- **Berkas:** `app/Support/DataJamaah.php`, `app/Policies/JamaahPolicy.php`, `app/Models/Jamaah.php` (scope),
  `app/Http/Controllers/GoogleAuthController.php`, `tests/Feature/DataJamaahTest.php`
- **Interfaces:**
  - `JamaahPolicy`: `viewAny`, `view` → Data Jamaah atau Pimpinan; `create`, `update`, `delete`, `gabungkan`
    → Data Jamaah; `deleteAny` → false.
  - `DataJamaah::normalisasiWa(?string $input): ?string`: kosong/spasi → null; buang selain angka; awalan `0`
    → `62`; awalan `8` → `628`; hasil harus cocok `/^62\d{8,13}$/` selain itu `DonasiException('Nomor WhatsApp
    tidak valid.')`. Contoh: `0812-3456-7890` → `6281234567890`, `+62 812 3456 7890` → `6281234567890`.
  - `DataJamaah::simpanDataDiri(User $oleh, array $data): Jamaah`: membuat atau memperbarui Jamaah milik
    `$oleh` dengan `nama` (wajib, ≤ 100), `no_wa` (opsional, dinormalisasi), `jenis_kelamin` (wajib),
    `di_bukit_palma` (bool), `blok` (wajib bila `di_bukit_palma`, ≤ 20), `alamat` (wajib bila tidak, ≤ 255).
    Saat membuat: `user_id` = `$oleh->id`, `email` = email `$oleh`. Tidak pernah mengubah `email` atau `catatan`.
    Pelanggaran → `DonasiException` dengan pesan per isian (`Nama wajib diisi.`, `Jenis kelamin wajib dipilih.`,
    `Blok dan nomor rumah wajib diisi.`, `Alamat wajib diisi.`).
  - `DataJamaah::tautkanLewatEmail(User $user): ?Jamaah`: bila `$user` belum punya Jamaah dan ada Jamaah dengan
    `user_id` null dan `email` = email `$user` (huruf kecil) → set `user_id`, kembalikan Jamaah itu; selain itu
    null. Dipanggil di `GoogleAuthController::callback` sesudah `findOrCreateUser`, sebelum `Auth::login`.
  - `DataJamaah::gabungkan(Jamaah $tetap, Jamaah $lain, User $oleh): Jamaah`: policy `gabungkan`; dalam
    `DB::transaction` dengan keduanya dikunci: sama → `Pilih dua data yang berbeda.`; keduanya punya `user_id`
    → `Kedua data sudah punya akun; tidak bisa digabung.`; `$tetap` mengambil `user_id` dari `$lain` bila
    kosong; isian `no_wa`, `blok`, `alamat`, `email` yang kosong di `$tetap` diisi dari `$lain`; `catatan`
    digabung (`$tetap` lalu baris baru lalu `$lain`, bila keduanya ada); `nama`, `jenis_kelamin`,
    `di_bukit_palma` tetap milik `$tetap`; `$lain` dihapus **sebelum** `$tetap` disimpan (kolom unik).
  - Scope `Jamaah::mungkinSama()`: catatan yang punya catatan lain dengan `no_wa` sama (keduanya tidak null)
    atau `LOWER(TRIM(nama))` sama. Lewat `whereExists` subquery, portabel MariaDB.
- **Langkah:**
  1. Tes `DataJamaahTest`: `test_normalisasi_wa` (contoh di atas, kosong → null, `12345` → exception),
     `test_simpan_data_diri_membuat_jamaah_dengan_email_akun`, `test_simpan_data_diri_tidak_mengubah_catatan`,
     `test_alamat_wajib_sesuai_pilihan`, `test_login_menautkan_jamaah_dengan_email_sama` (lewat
     `GoogleLoginTest`-style mock Socialite: Jamaah tanpa akun `ahmad@gmail.com` → sesudah callback
     `user->jamaah` adalah catatan itu), `test_login_tidak_menautkan_lewat_wa_atau_nama`,
     `test_login_tidak_mengambil_jamaah_yang_sudah_punya_akun`, `test_gabungkan_memindahkan_akun_dan_mengisi_kosong`,
     `test_gabungkan_dua_akun_ditolak`, `test_gabungkan_hanya_data_jamaah` (Pimpinan → `AuthorizationException`),
     `test_mungkin_sama_wa_atau_nama` (`Ahmad Sutrisno` vs `ahmad sutrisno ` → bertanda; nama beda WA beda → tidak).
     Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus, juga `GoogleLoginTest`.
- **Kriteria selesai:** `DataJamaahTest` dan `GoogleLoginTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DataJamaahTest|GoogleLoginTest"`
- **Di luar cakupan:** layar (Task 4, 7).

### Task 4: Gerbang Data Diri dan halaman `/akun`

- **Tujuan:** orang yang baru login wajib mengisi Data Diri sekali; `/akun` menampilkan Data Diri dan riwayat
  Konfirmasi Donasi.
- **Berkas:** `app/Http/Middleware/PastikanDataDiri.php`, `bootstrap/app.php` (alias `data-diri`),
  `app/Providers/Filament/PengurusPanelProvider.php` (`authMiddleware`), `app/Http/Controllers/GoogleAuthController.php`,
  `routes/web.php`, `resources/views/pages/⚡akun.blade.php`, `resources/views/layouts/app.blade.php`,
  `tests/Feature/DataDiriTest.php`; `tests/Feature/GoogleLoginTest.php` dan `tests/Feature/DataJamaahTest.php` boleh diubah **hanya**
  pada ekspektasi redirect sesudah callback (user tanpa Jamaah → `route('akun')` dengan `url.intended` tetap di
  session; tes intended URL memakai user yang sudah punya Jamaah, atau mengharapkan `akun` + intended tersimpan)
- **Interfaces:**
  - `PastikanDataDiri`: user login tanpa Jamaah → simpan URL yang diminta sebagai `url.intended` lalu redirect
    ke route `akun` dengan flash `status` = `Lengkapi Data Diri dulu untuk melanjutkan.` Tamu dan user dengan
    Jamaah diteruskan. Dipasang di `authMiddleware` panel (sesudah `Authenticate`) dan di route yang butuh
    Data Diri (Task 6 bukti, Task 8 konfirmasi).
  - `GoogleAuthController::callback`: sesudah login, user tanpa Jamaah → redirect `route('akun')` (URL
    `intended` tetap tersimpan); selain itu perilaku lama.
  - Route `akun` (GET `/akun`, middleware `auth`, Livewire page `pages::akun`).
    - Tanpa Jamaah: judul `Lengkapi Data Diri`, kalimat `Isi sekali saja. Data ini dipakai pengurus untuk
      mengenal dan menghubungi jamaah.`, form.
    - Dengan Jamaah: judul `Akun Saya`, bagian `Data Diri` (form yang sama, tombol `Simpan`) dan bagian
      `Riwayat Donasi`.
    - Form: `Nama` (terisi dari Jamaah, atau dari `user->name` bila baru), `Nomor WhatsApp` (opsional, keterangan
      `Disarankan, supaya pengurus bisa menghubungi Anda dan membantu merapikan data Anda.`), `Jenis kelamin`
      (radio), `Tempat tinggal` (radio `Perumahan Bukit Palma` / `Di luar Bukit Palma`), lalu `Blok dan nomor
      rumah` (mis. `C-5`) atau `Alamat`. Simpan lewat `DataJamaah::simpanDataDiri`; `DonasiException` → galat di
      bawah isian terkait. Sesudah pertama kali tersimpan → `redirect()->intended(route('akun'))`.
    - Riwayat Donasi: Konfirmasi milik user, terbaru dulu: tanggal transfer, Kanal, nominal, status (teks
      `label()`, tidak hanya warna), alasan tolak bila Ditolak, tombol `Batalkan` (konfirmasi browser) bila
      policy `batalkan`, lewat `Donasi::batalkan`. Kosong → `Belum ada konfirmasi donasi.` Tautan `Kirim
      Konfirmasi Donasi` ke route `donasi.konfirmasi` (dibuat Task 8; sampai saat itu pakai
      `Route::has` agar tidak gagal).
  - Kop (`layouts/app.blade.php`): sesudah login, tautan `Masuk` diganti tautan nama user ke `akun`
    (`aria-current` bila aktif) ditambah tombol `Keluar` yang sudah ada (teks `Keluar` saja).
- **Langkah:**
  1. Tes `DataDiriTest`: `test_login_pertama_tanpa_data_diri_ke_akun`, `test_panel_dikunci_sampai_data_diri_terisi`
     (pengurus `tanpaDataDiri` GET `/panel` → redirect `/akun`; sesudah simpan → redirect kembali ke `/panel`),
     `test_halaman_publik_tetap_terbuka_tanpa_data_diri` (`/`, `/keuangan`, `/jadwal-sholat` 200),
     `test_keluar_tetap_bisa`, `test_simpan_data_diri_lewat_form`, `test_nama_terisi_dari_google`,
     `test_wa_opsional`, `test_blok_wajib_bila_bukit_palma`, `test_riwayat_hanya_milik_sendiri`,
     `test_batalkan_dari_riwayat`, `test_kop_menampilkan_nama_ke_akun`, `test_tamu_ke_akun_diarahkan_ke_masuk`.
     Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus, juga `PanelAccessTest`, `PublicPagesTest`, `GoogleLoginTest`.
- **Kriteria selesai:** keempat kelas tes lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DataDiriTest|PanelAccessTest|PublicPagesTest|GoogleLoginTest"`
- **Di luar cakupan:** hapus akun sendiri (tahap 4).

### Task 5: Panel — Kanal Donasi dan Kampanye, gambar publik

- **Tujuan:** Bendahara mengatur Kanal Donasi dan Kampanye; gambar QRIS dan Kampanye bisa dibuka publik lewat
  route.
- **Berkas:** `app/Filament/Resources/KanalDonasi/...`, `app/Filament/Resources/Kampanye/...`,
  `app/Policies/{KanalDonasiPolicy,KampanyePolicy}.php`, `app/Http/Controllers/DonasiController.php`,
  `routes/web.php`, `tests/Feature/DonasiMasterTest.php`
- **Interfaces:**
  - Policy (keduanya): `viewAny`, `view` → `bisaLihatKeuangan()`; `create`, `update` → Bendahara; `delete` →
    Bendahara **dan** (Kanal: `! isDipakai()`; Kampanye: selalu); `deleteAny` → false.
  - Grup navigasi `Donasi`; label `Kanal Donasi`, `Kampanye`.
  - Form Kanal: `nama` (wajib, unik), Dana (aktif), Rekening (aktif, jenis Bank saja), Kategori (aktif,
    Pemasukan saja; label `Kategori bawaan`), `bank`, `nomor_rekening` (angka dan spasi, ≤ 30), `atas_nama`,
    `qris` (`FileUpload` gambar `image/jpeg`, `image/png`, `image/webp`, ≤ 2048 KB, disk `local`, direktori
    `kanal-qris`, `preventFilePathTampering()`), `urutan`, `aktif`. Validasi: `nomor_rekening` dan `qris`
    tidak boleh keduanya kosong (`Isi nomor rekening atau QRIS.`). Tabel: nama, Dana, Rekening, nomor, ada
    QRIS (ya/tidak), urutan, aktif.
  - Form Kampanye: `judul` (wajib, ≤ 120), `keterangan` (≤ 500), Dana (aktif), `target` (integer ≥ 1, prefix
    `Rp`), `terkumpul_awal` (integer ≥ 0, label `Terkumpul sebelum website`, keterangan `Uang kampanye ini
    yang sudah masuk sebelum pencatatan di website.`), `mulai` (wajib), `selesai` (opsional, ≥ mulai),
    `gambar` (seperti `qris`, direktori `kampanye`), `urutan`, `aktif`. Tabel: judul, Dana, target, terkumpul
    (`Rupiah::format(terkumpul())`), persen, periode, aktif.
  - `DonasiController`: `qris(KanalDonasi $kanal)` GET `/donasi/qris/{kanal}` (route `donasi.qris`) dan
    `gambarKampanye(Kampanye $kampanye)` GET `/donasi/kampanye/{kampanye}/gambar` (route `donasi.kampanye.gambar`),
    publik: 404 bila tidak aktif atau berkas kosong/tidak ada; `Storage::disk('local')->response($path)`
    dengan `X-Content-Type-Options: nosniff` dan `Cache-Control: public, max-age=3600`.
- **Langkah:**
  1. Tes `DonasiMasterTest` (`Storage::fake('local')`): `test_bendahara_membuat_kanal_dengan_qris`,
     `test_kanal_tanpa_nomor_dan_qris_ditolak`, `test_kanal_hanya_rekening_bank_dan_kategori_pemasukan`,
     `test_kanal_terpakai_tidak_bisa_dihapus`, `test_bendahara_membuat_kampanye`,
     `test_staf_dan_pimpinan_hanya_melihat`, `test_jamaah_dan_admin_403`, `test_qris_bisa_dibuka_publik`,
     `test_qris_kanal_nonaktif_404`, `test_gambar_kampanye_publik`. Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** `DonasiMasterTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter DonasiMasterTest`

### Task 6: Panel — Konfirmasi Donasi (verifikasi)

- **Tujuan:** Bendahara memeriksa antrean Konfirmasi Donasi dari satu layar.
- **Berkas:** `app/Filament/Resources/KonfirmasiDonasi/...`, `app/Http/Controllers/DonasiController.php`,
  `routes/web.php`, `tests/Feature/KonfirmasiDonasiResourceTest.php`
- **Interfaces:**
  - Resource `KonfirmasiDonasiResource` (label `Konfirmasi Donasi`, grup `Donasi`, urutan pertama di grup),
    hanya halaman index. `getNavigationBadge()` = jumlah Menunggu (null bila 0).
  - Tabel (Menunggu dulu, lalu terbaru): tanggal kirim, pengirim (nama user + WA dari Jamaah bila ada),
    Kanal, nominal, tanggal transfer, catatan (dipotong), status (badge `label()`), pemeriksa. Filter status
    (default Menunggu) dan Kanal.
  - Aksi baris (visible lewat policy `verifikasi` dan status Menunggu; memanggil `Donasi`; `\DomainException`
    → notifikasi galat, modal tetap terbuka):
    `Lihat bukti` (link route `donasi.bukti`, tab baru, untuk semua yang boleh `view`);
    `Terima` (modal: tanggal default `tanggal_transfer` bila bulannya belum Tutup Buku, selain itu hari ini;
    nominal default dari konfirmasi; Kategori default Kategori bawaan Kanal, hanya Pemasukan aktif);
    `Tolak` (modal `alasan` wajib);
    `Cocokkan` (modal Select dari `Donasi::kandidatCocok`, label `<tanggal> · <Rupiah> · <Kategori> ·
    <keterangan dipotong 40>`; bila kosong teks `Belum ada Transaksi yang cocok.`).
  - Route `donasi.bukti`: GET `/donasi/bukti/{konfirmasi}`, middleware `auth`, `data-diri`;
    `Gate::authorize('view', $konfirmasi)`; 404 bila berkas tidak ada; `Storage::disk('local')->response()`
    dengan `X-Content-Type-Options: nosniff`.
- **Langkah:**
  1. Tes `KonfirmasiDonasiResourceTest` (`Storage::fake('local')`): `test_bendahara_melihat_antrean_dan_badge`,
     `test_terima_lewat_aksi`, `test_terima_bulan_tutup_buku_tampil_notifikasi`, `test_tolak_lewat_aksi`,
     `test_cocokkan_lewat_aksi`, `test_pimpinan_melihat_tanpa_aksi`, `test_staf_keuangan_dan_jamaah_403`,
     `test_staf_memanggil_terima_langsung_ditolak` (aksi dipanggil tanpa `visible` → status tetap Menunggu),
     `test_bukti_untuk_pemilik_bendahara_pimpinan`, `test_bukti_ditolak_untuk_jamaah_lain_dan_staf` (403),
     `test_bukti_tamu_ke_masuk`. Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** `KonfirmasiDonasiResourceTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter KonfirmasiDonasiResourceTest`

### Task 7: Panel — Jamaah dan Gabungkan

- **Tujuan:** Peran Data Jamaah mengelola catatan jamaah dan menggabungkan yang dobel.
- **Berkas:** `app/Filament/Resources/Jamaah/...`, `tests/Feature/JamaahResourceTest.php`
- **Interfaces:**
  - Resource `JamaahResource` (label `Jamaah`, grup `Jamaah`), halaman index, create, edit.
  - Tabel: nama, WA, jenis kelamin, alamat (`alamatLengkap()`), punya akun (ya/tidak), tanda `Mungkin sama`
    (badge bila termasuk scope `mungkinSama`). Pencarian nama dan WA. Filter `Mungkin sama` dan `Punya akun`.
    Tanpa aksi ekspor dan tanpa aksi massal.
  - Form: Data Diri (seperti `/akun`, WA dinormalisasi lewat `DataJamaah::normalisasiWa`, galat → pesan
    validasi), `email` (opsional, unik, huruf kecil; keterangan `Bila diisi dengan Gmail jamaah, akunnya
    tertaut otomatis saat ia login.`), `catatan` (keterangan `Hanya terlihat pengurus.`). `email` tidak bisa
    diubah bila catatan sudah punya akun.
  - Aksi baris `Gabungkan` (policy `gabungkan`): modal berjudul `Gabungkan ke <nama>`, Select catatan lain
    (pencarian nama/WA, catatan dengan WA atau nama sama di urutan atas), teks `Data yang dipilih akan dihapus.
    Isian yang kosong di <nama> diisi dari data itu, dan akunnya (bila ada) pindah ke <nama>.`, konfirmasi;
    memanggil `DataJamaah::gabungkan`; `\DomainException` → notifikasi galat.
- **Langkah:**
  1. Tes `JamaahResourceTest`: `test_data_jamaah_membuat_jamaah_tanpa_akun`, `test_wa_dinormalisasi`,
     `test_pimpinan_hanya_melihat`, `test_peran_lain_403`, `test_badge_mungkin_sama`,
     `test_gabungkan_lewat_aksi`, `test_gabungkan_dua_akun_tampil_notifikasi`,
     `test_email_terkunci_bila_punya_akun`, `test_tidak_ada_ekspor`. Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** `JamaahResourceTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter JamaahResourceTest`

### Task 8: Halaman publik `/donasi` dan `/donasi/konfirmasi`

- **Tujuan:** publik melihat Kampanye dan Kanal; jamaah mengirim Konfirmasi Donasi dengan bukti.
- **Berkas:** `resources/views/pages/⚡donasi.blade.php`, `resources/views/pages/⚡konfirmasi-donasi.blade.php`,
  `routes/web.php`, `resources/views/layouts/app.blade.php` (tautan `Donasi`), `tests/Feature/DonasiPublikTest.php`
- **Interfaces:**
  - Route `donasi` (GET `/donasi`, publik). Isi, urut:
    1. Judul `Infaq dan Donasi`.
    2. Kampanye `tampil()`: judul, keterangan, gambar (route `donasi.kampanye.gambar`, `alt` = judul, lebar
       penuh kolom, `loading="lazy"`), garis kemajuan (elemen dengan `role="progressbar"`, `aria-valuenow` =
       persen, atau `<progress>`), teks `<Rupiah terkumpul> terkumpul dari target <Rupiah target>`, bila
       tercapai `Target tercapai, alhamdulillah.`, dan keterangan kecil `Angka diperbarui setiap ada donasi
       tercatat, sebelum Tutup Buku.` Tanpa Kampanye → bagian ini tidak tampil.
    3. Kanal aktif (urut `urutan`, `id`): nama, `Untuk Dana <nama Dana>`, bank + nomor rekening (angka
       tabular) + `a.n. <atas_nama>`, tombol `Salin nomor` (`navigator.clipboard.writeText`; sesudahnya teks
       tombol `Nomor tersalin` diumumkan lewat `aria-live="polite"`; bila clipboard tidak tersedia tombol tidak
       tampil), gambar QRIS bila ada (route `donasi.qris`, `alt` = `QRIS <nama>`, lebar maks. 18rem). Tanpa
       Kanal → `Kanal donasi belum tersedia.`
    4. Bagian `Sudah transfer?`: kalimat `Konfirmasi membantu Bendahara mencocokkan donasi Anda. Tidak wajib.`
       dan tombol utama `Konfirmasi Donasi` ke route `donasi.konfirmasi`.
  - Route `donasi.konfirmasi` (GET `/donasi/konfirmasi`, middleware `auth`, `data-diri`). Form: Kanal (select
    Kanal aktif; `?kanal=<id>` memilih awal), `Nominal` (angka, prefix `Rp`), `Tanggal transfer` (default hari
    ini, maks. hari ini), `Bukti transfer` (Livewire `WithFileUploads`, aturan
    `required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120`, keterangan `Foto atau tangkapan layar bukti
    transfer. JPG, PNG, WebP, atau PDF, paling besar 5 MB.`), `Catatan` (opsional, ≤ 500, keterangan `Mis.
    atas nama siapa donasi ini. Hanya dibaca Bendahara.`). Simpan: berkas ke disk `local` direktori
    `bukti-donasi` dengan `hashName()`, lalu `Donasi::kirim`; `\DomainException` → hapus berkas yang baru
    disimpan, tampilkan pesan sebagai galat form; berhasil → redirect ke `akun` dengan flash `status` =
    `Konfirmasi terkirim. Bendahara akan memeriksanya.`
  - Tautan `Donasi` di kop (desktop dan menu HP), `aria-current` bila route `donasi*`.
- **Langkah:**
  1. Tes `DonasiPublikTest` (`Storage::fake('local')`): `test_donasi_tanpa_kanal_dan_kampanye`,
     `test_menampilkan_kanal_aktif_saja`, `test_menampilkan_kampanye_dan_target_tercapai`,
     `test_tidak_memuat_nama_donatur_dan_catatan` (Konfirmasi Diterima dari `Pak Rahasia` dengan catatan
     `Untuk almarhum X`, Transaksi dengan keterangan `Mutasi Bu Y` → `/donasi` tidak memuat ketiganya),
     `test_konfirmasi_tamu_ke_masuk`, `test_konfirmasi_tanpa_data_diri_ke_akun`,
     `test_kirim_konfirmasi_dengan_bukti` (berkas di `bukti-donasi/`, Konfirmasi Menunggu, redirect `/akun`),
     `test_bukti_exe_dan_terlalu_besar_ditolak`, `test_batas_lima_menghapus_berkas_yang_baru_disimpan`,
     `test_kop_memuat_tautan_donasi`. Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus, juga `PublicPagesTest`.
- **Kriteria selesai:** `DonasiPublikTest` dan `PublicPagesTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DonasiPublikTest|PublicPagesTest"`
- **Di luar cakupan:** payment gateway, perbesar gambar QRIS.

### Task 9: Beranda — bagian Infaq

- **Tujuan:** beranda punya tombol Infaq, dengan progres satu Kampanye teratas bila ada.
- **Berkas:** `resources/views/pages/⚡beranda.blade.php`, `tests/Feature/BerandaTest.php`
- **Interfaces:**
  - Bagian baru sesudah `Kas Masjid`, pola sama (`<section aria-labelledby>`, judul dengan penanda lengkung
    `{!! $lengkung !!}`): judul `Infaq dan Donasi`. Bila ada `Kampanye::tampil()->first()`: judul Kampanye,
    garis kemajuan tipis (seperti `/donasi`), teks `<Rupiah terkumpul> dari <Rupiah target>` (angka tabular)
    atau dengan `· Target tercapai` bila tercapai. Lalu tombol utama (gaya persis tombol `Lihat jadwal bulan
    ini`) `Infaq sekarang` ke route `donasi` dengan `wire:navigate`.
  - Garis kemajuan: jalur `neutral-200`, isian `emas` (emas sebagai garis, sesuai `DESIGN.md`), tinggi 0.5rem,
    sudut penuh, tanpa animasi.
- **Langkah:**
  1. Tes di `BerandaTest`: `test_beranda_memuat_tombol_infaq`, `test_beranda_menampilkan_kampanye_teratas`
     (dua Kampanye, urutan 1 tampil, urutan 2 tidak), `test_beranda_tanpa_kampanye_hanya_tombol`.
     Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus (seluruh `BerandaTest`).
- **Kriteria selesai:** `BerandaTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter BerandaTest`
- **Di luar cakupan:** daftar kajian (tahap 4).

### Task 10: Tampilan panel pengurus

- **Tujuan:** panel memakai logo, warna, dan font masjid, terang dan gelap.
- **Berkas:** `app/Providers/Filament/PengurusPanelProvider.php`, `resources/css/panel-font.css` (baru),
  `vite.config.js` (input baru), `tests/Feature/PanelAccessTest.php`
- **Interfaces:**
  - `->colors(['primary' => '#d7aa58', 'gray' => <palet abu hangat>])`: palet abu hangat berupa array 50–950
    yang diambil dari skala `neutral-*` mode terang `DESIGN.md` (50 `#f6f3ee`, 100 `#ece8e1`, 200 `#e4dfd6`,
    300 `#cdc7bc`, 400 `#9a968e`, 600 `#5e6066`, 700 `#44464c`, 900 `#1f2126`; 500, 800, 950 diisi nilai
    tengah/lebih gelap yang konsisten). Bila teks tombol utama Filament di atas emas tidak mencapai kontras
    4.5:1, geser `primary` ke emas lebih tua (catat nilainya di Log eksekusi) — Claude memeriksa ulang.
  - `->brandLogo(asset('images/logo-mbp.webp'))`, `->brandLogoHeight('2.5rem')`, `->favicon(asset('favicon.ico'))`.
  - Font: `->font('Plus Jakarta Sans', url: <URL CSS lokal>, provider: LocalFontProvider::class)`, CSS
    `resources/css/panel-font.css` berisi `@font-face` dari `resources/fonts/` (sama seperti `resources/css/app.css`)
    dan dibangun Vite. Panel tidak boleh memuat font dari `fonts.bunny.net` atau `fonts.googleapis.com`. Cek
    cara memberi URL aset Vite yang aman saat tes (`withoutVite()`) di context7.
  - Mode gelap tetap bawaan Filament (ikut perangkat + tombol).
- **Langkah:**
  1. Tes di `PanelAccessTest`: `test_panel_memuat_logo_masjid`, `test_panel_tidak_memuat_font_dari_luar`
     (HTML `/panel` untuk Admin tidak memuat `fonts.bunny.net` dan `fonts.googleapis.com`). Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** `PanelAccessTest` lulus. `scripts/vm-test.sh` tidak membangun aset; build Vite
  (`npm run build`, tahap `assets` di `Dockerfile`) dicek Claude saat deploy uji.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter PanelAccessTest`

### Task 11: Data contoh Donasi + Jamaah

- **Tujuan:** deploy uji punya Kanal, Kampanye, Jamaah, dan Konfirmasi contoh.
- **Berkas:** `database/seeders/DonasiContohSeeder.php`, `tests/Feature/DonasiContohSeederTest.php`
- **Interfaces:** `php artisan db:seed --class=DonasiContohSeeder`. Butuh `KeuanganContohSeeder` sudah jalan
  (Rekening `BSI (contoh)`); bila belum → pesan dan berhenti tanpa perubahan. Membuat lewat model/`Donasi`/
  `DataJamaah`:
  - Kategori Pemasukan `Donasi Pembangunan` (bila belum ada).
  - Kanal `Infaq Masjid (contoh)` → Operasional / `BSI (contoh)` / `Infaq Transfer`, bank `BSI`, nomor
    `0000000000`, atas nama `Masjid Bukit Palma (contoh)`, tanpa QRIS; Kanal `Pembangunan (contoh)` →
    Pembangunan / `BSI (contoh)` / `Donasi Pembangunan`, nomor `1111111111`.
  - Kampanye `Atap dan Menara (contoh)`, Dana Pembangunan, target 450.000.000, terkumpul sebelum website
    120.000.000, mulai tanggal 1 bulan lalu.
  - Tiga Jamaah tanpa akun (dua dengan WA sama agar tanda `Mungkin sama` bisa dicoba) dan dua user Jamaah
    `jamaah1.contoh@example.com`, `jamaah2.contoh@example.com` dengan Data Diri.
  - Konfirmasi: dua Menunggu, satu Diterima (lewat `Donasi::terima` oleh `bendahara.contoh@example.com`), satu
    Ditolak. Berkas bukti contoh: PNG 1×1 yang dibuat di kode, disimpan ke `bukti-donasi/` disk `local`.
  - Tidak memakai nomor rekening, nama, atau nomor HP asli.
  - Menolak jalan dua kali (pesan, tanpa perubahan) bila Kanal apa pun sudah ada.
- **Langkah:**
  1. Tes `DonasiContohSeederTest`: `test_seeder_mengisi_contoh` (sesudah `KeuanganContohSeeder`, ada 2 Kanal,
     1 Kampanye, Konfirmasi 2 Menunggu/1 Diterima/1 Ditolak, `/donasi` memuat `Atap dan Menara (contoh)`),
     `test_seeder_tanpa_keuangan_contoh_berhenti`, `test_seeder_tidak_jalan_dua_kali`. Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** `DonasiContohSeederTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter DonasiContohSeederTest`

### Task 12: Suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh + Pint).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed dicatat di log.

## Langkah sesudah AG (Claude / pemilik)

- Claude: review kode, **review keamanan** (upload berkas, data keuangan, form publik, login dan Peran), review
  UI `/donasi`, `/donasi/konfirmasi`, `/akun`, beranda, dan panel (kontras emas), merge lokal, deploy uji lalu
  `db:seed --class=DonasiContohSeeder`.
- **Butuh pemilik:** Kanal Donasi asli (nomor BSI, gambar QRIS, nama pemilik rekening) dan Kampanye asli
  (target, terkumpul sebelum website, gambar) diisi Bendahara lewat panel.
- **Butuh pemilik:** label "data contoh" di deploy uji (temuan finish review tahap sebelumnya, masih terbuka).

## Hasil

- 2026-11-25: merge lokal ke `main` (`4072f20`, fast-forward), suite VM 262 passed (3358 assertions), Pint PASS.
  Deploy uji `https://masjid.thelol.me` + `DonasiContohSeeder`; migrasi `2026_11_24_000003` jalan. Cadangan
  `~/backups/mbp-{db,storage}-pre-tahap-3-donasi-jamaah-20261124-202207.*`, image `mbp-website:pre-tahap-3-donasi-jamaah`
  (= `d84e695`).
- Review: code review (standar + spec) tanpa temuan Penting; perbaikan kecil oleh Claude (`68759da`). Review keamanan
  (sub-agen, skill `security-review` gagal karena repo tanpa `origin/HEAD`) tanpa temuan. Review UI: R1–R4 selesai.
- Dibiarkan (Kecil, dicatat): kolom "mungkin sama" dan kandidat Cocokkan menjalankan query per baris/per buka
  modal; Jamaah yang punya akun bisa dihapus (akunnya lalu diminta Data Diri lagi); hex langsung di view mengikuti
  pola beranda; `DonasiException` juga dipakai untuk galat Data Jamaah.
- Belum teruji di browser nyata: alur login → Data Diri → Konfirmasi → verifikasi Bendahara (teruji lewat tes
  Livewire/Filament saja). Akun yang sudah ada (termasuk akun pemilik) akan diminta mengisi Data Diri sekali saat
  masuk berikutnya.

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama). -->
- Task 1: SELESAI | commit 7b71e59 | `sh scripts/vm-test.sh --filter DonasiSkemaTest` → Tests: 9 passed (45 assertions); `sh scripts/vm-test.sh` → Tests: 162 passed (1823 assertions), Pint PASS 114 files | merah dulu: 9 failed (`App\Models\Jamaah` / `Kampanye` / `KanalDonasi` / `App\Enums\StatusKonfirmasi` tidak ada, `UserFactory::tanpaDataDiri()` undefined)
- Task 2: SELESAI | commit 1f448b0 | `sh scripts/vm-test.sh --filter "DonasiKonfirmasiTest|KeuanganCatatTest|TransaksiResourceTest"` → Tests: 63 passed (629 assertions); `sh scripts/vm-test.sh` → Tests: 182 passed (1936 assertions), Pint PASS 118 files | merah dulu: 20 failed (Target class [App\Support\Donasi] does not exist)
- Task 3: SELESAI | commit 5e15350 | `sh scripts/vm-test.sh --filter "DataJamaahTest|GoogleLoginTest"` → Tests: 25 passed (220 assertions); `sh scripts/vm-test.sh` → Tests: 193 passed (2056 assertions), Pint PASS 121 files | merah dulu: 10 failed, 1 passed (`Target class [App\Support\DataJamaah] does not exist`, `JamaahPolicy` belum ada, `Jamaah::mungkinSama()` belum ada)
- Task 4: BLOCKED | Task 4 mengubah `GoogleAuthController::callback` agar user tanpa Jamaah diarahkan ke `route('akun')` (dengan `url.intended` tetap tersimpan) dan mensyaratkan `GoogleLoginTest` lulus, tetapi `tests/Feature/GoogleLoginTest.php` tidak tercantum di `Berkas` dan 2 tesnya mengharapkan redirect ke `beranda`/`profil` untuk user baru tanpa Jamaah (`test_new_google_user_becomes_jamaah` baris 56, `test_intended_url_is_respected_after_login` baris 194). Apakah `tests/Feature/GoogleLoginTest.php` boleh diubah di Task 4 (baris 56 mengharapkan `route('akun')`, dan baris 194 memakai user yang sudah punya Jamaah atau mengharapkan `route('akun')` dengan `url.intended` tetap tersimpan di session)?
- Jawaban Claude untuk Task 4 BLOCKED: ya, ubah `GoogleLoginTest` (baris 56 → `route('akun')`; baris 194 → user
  yang sudah punya Jamaah tetap ke URL intended, ditambah satu tes bahwa user tanpa Jamaah ke `akun` dan intended
  tetap tersimpan) dan dua tes `DataJamaahTest` yang disebut (ekspektasi redirect → `route('akun')`). Berkas Task 4
  sudah ditambah.
- Di luar cakupan terlihat: `tests/Feature/DataJamaahTest.php` baris 215 (`test_login_tidak_menautkan_lewat_wa_atau_nama`) dan baris 243 (`test_login_tidak_mengambil_jamaah_yang_sudah_punya_akun`) juga menguji redirect `route('beranda')` untuk user baru tanpa Jamaah sesudah callback Google, sehingga ikut terdampak oleh perubahan Task 4 (tidak disentuh).
- Task 4: SELESAI | commit 4547497 | `sh scripts/vm-test.sh --filter "DataDiriTest|PanelAccessTest|PublicPagesTest|GoogleLoginTest"` → Tests: 35 passed (246 assertions); `sh scripts/vm-test.sh` → Tests: 206 passed (2171 assertions), Pint PASS 123 files | merah dulu: 14 failed, 24 passed (`Route [akun] not defined`)
- Task 5: SELESAI | commit a6eb2ac | `sh scripts/vm-test.sh --filter DonasiMasterTest` → Tests: 10 passed (332 assertions); `sh scripts/vm-test.sh` → Tests: 216 passed (2503 assertions), Pint PASS 139 files | merah dulu: 10 failed (`KanalDonasiResource` / `CreateKanalDonasi` tidak ada, policy `delete` / `viewAny` belum ada, `Route [donasi.qris]` / `Route [donasi.kampanye.gambar]` not defined)
- Task 6: SELESAI | commit 7bb3337 | `sh scripts/vm-test.sh --filter KonfirmasiDonasiResourceTest` → Tests: 11 passed (194 assertions); `sh scripts/vm-test.sh` → Tests: 227 passed (2697 assertions), Pint PASS 143 files | merah dulu: 11 failed (`App\Filament\Resources\KonfirmasiDonasi\KonfirmasiDonasiResource` / `ListKonfirmasiDonasi` tidak ada, `Route [donasi.bukti]` not defined)
- Task 7: SELESAI | commit 84678d6 | `sh scripts/vm-test.sh --filter JamaahResourceTest` → Tests: 9 passed (265 assertions); `sh scripts/vm-test.sh` → Tests: 236 passed (2962 assertions), Pint PASS 150 files | merah dulu: 9 failed (`App\Filament\Resources\Jamaah\JamaahResource` tidak ada, `ListJamaah` / `CreateJamaah` / `EditJamaah` tidak ditemukan)
- Task 8: SELESAI | commit 81b4f98 | `sh scripts/vm-test.sh --filter "DonasiPublikTest|PublicPagesTest"` → Tests: 14 passed (131 assertions); `sh scripts/vm-test.sh` → Tests: 246 passed (3072 assertions), Pint PASS 151 files | merah dulu: 10 failed (`Route [donasi]` / `Route [donasi.konfirmasi]` not defined, `Unable to find component: [pages::konfirmasi-donasi]`)
- Task 9: SELESAI | commit 86a9d41 | `sh scripts/vm-test.sh --filter BerandaTest` → Tests: 8 passed (43 assertions); `sh scripts/vm-test.sh` → Tests: 249 passed (3095 assertions), Pint PASS 151 files | merah dulu: 3 failed, 5 passed (`Infaq dan Donasi` belum ada di beranda)
- Task 10: SELESAI | commit 8bf756e | `sh scripts/vm-test.sh --filter PanelAccessTest` → Tests: 7 passed (33 assertions); `sh scripts/vm-test.sh` → Tests: 252 passed (3118 assertions), Pint PASS 151 files | merah dulu: 2 failed, 4 passed (`images/logo-mbp.webp` dan `Plus Jakarta Sans` belum ada di `/panel`); `primary` tunggal `#d7aa58` membuat `dark:fi-bg-color-600` vs `dark:fi-text-color-0` hanya 4.03:1, digeser ke palet emas eksplisit (`400 = #d7aa58`, `500 = #c49540`, `600 = #8c6417`, `700 = #735110`, `800 = #593e0c`, `900 = #422e09`, `950 = #2b1e05`) agar semua keadaan tombol utama >= 4.5:1; `gray` memakai skala `neutral-*` `DESIGN.md`/`app.css` (`#f6f3ee`–`#15161a`)
- Task 11: SELESAI | commit 60c71df | `sh scripts/vm-test.sh --filter DonasiContohSeederTest` → Tests: 5 passed (112 assertions); `sh scripts/vm-test.sh` → Tests: 257 passed (3230 assertions), Pint PASS 153 files | merah dulu: 5 failed (Target class [Database\Seeders\DonasiContohSeeder] does not exist)
- Task 12: SELESAI | commit a637a60 | `sh scripts/vm-test.sh` → Tests: 257 passed (3230 assertions), Pint PASS 153 files
- R1: SELESAI | commit 43e7576 | `sh scripts/vm-test.sh --filter DonasiPublikTest` → Tests: 11 passed (147 assertions); `sh scripts/vm-test.sh` → Tests: 258 passed (3268 assertions), Pint PASS 153 files | merah dulu: 1 failed, 10 passed (`Nominal (Rp)` belum ada)
- R2: SELESAI | commit a868699 | `sh scripts/vm-test.sh --filter "DonasiPublikTest|DataDiriTest"` → Tests: 25 passed (282 assertions); `sh scripts/vm-test.sh` → Tests: 260 passed (3292 assertions), Pint PASS 153 files | merah dulu: 2 failed, 23 passed (`wire:loading.attr="aria-disabled"` masih dipakai, `<p role="status">` dan ringkasan `$errors->all()` di `role="alert"` belum ada)
- R3: SELESAI | commit 54d2846 | `sh scripts/vm-test.sh --filter "DataDiriTest|GoogleLoginTest"` → Tests: 29 passed (238 assertions); `sh scripts/vm-test.sh` → Tests: 261 passed (3305 assertions), Pint PASS 153 files | merah dulu: 3 failed, 26 passed (tautan kop masih nama user, `id="status-akun"` dan `aria-label` tombol Batalkan belum ada)
- R4: SELESAI | commit d948b0a | `sh scripts/vm-test.sh --filter "DonasiPublikTest|DataDiriTest|BerandaTest"` → Tests: 35 passed (388 assertions); `sh scripts/vm-test.sh` → Tests: 262 passed (3358 assertions), Pint PASS 153 files | merah dulu: 6 failed, 29 passed (teks lama beranda, `aria-valuetext`, opsi kosong/format kanal, `aria-label`/`min-w-40` Salin nomor, bantuan/required akun, dan `text-base` galat)

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. -->

Review UI Claude (2026-11-25, `better-interface` + `better-accessibility` + `antislop-ui`). Skill AG: `better-accessibility`
dari `C:\Users\Kevin Kresna\.gemini\config\skills\better-accessibility\SKILL.md`. Tiap butir: tes dulu bila perilakunya
bisa dites (Livewire `Livewire::test` / `assertSee` / `assertSeeHtml`), lalu `sh scripts/vm-test.sh` penuh. Tes lama boleh
diubah hanya bila butir ini mengubah teks atau markup yang dicek tes itu. Berkas di luar yang disebut butir tidak disentuh.

- R1 (Penting): `⚡konfirmasi-donasi.blade.php` kolom Nominal `type="number"`: jamaah mengetik `50.000` (titik ribuan)
  dan browser membacanya 50 → Konfirmasi Rp50. → Ganti ke `type="text" inputmode="numeric" autocomplete="off"`. Di
  `simpan()`, sebelum validasi, buang titik, koma, spasi, dan awalan `Rp` dari `nominal`
  (`preg_replace('/[^0-9]/', '', ...)`); string kosong tetap gagal `required`. Label `Nominal (Rp)`, teks bantuan
  `Contoh: 50000 atau 50.000` dengan `id="nominal-bantuan"` dan `aria-describedby` yang juga menunjuk id galat bila
  ada. Tes: `nominal` `50.000` dan `Rp 1.250.000` tersimpan 50000 dan 1250000; `abc` ditolak.
  Berkas: `resources/views/pages/⚡konfirmasi-donasi.blade.php`, `tests/Feature/DonasiPublikTest.php`. | status: selesai (43e7576)
- R2 (Penting): form Konfirmasi Donasi dan Data Diri: tombol kirim memakai `wire:loading.attr="aria-disabled"` (tidak
  mencegah tekan ganda, tanpa tanda sedang proses); status unggah berkas dan galat per kolom tidak diumumkan pembaca
  layar. → (a) Tombol: `wire:loading.attr="disabled"` dengan `wire:target="simpan,bukti"` (konfirmasi) /
  `wire:target="simpan"` (akun); label `<span wire:loading.remove wire:target="simpan">…</span><span wire:loading
  wire:target="simpan">Mengirim…</span>` (akun: `Menyimpan…`); gaya `disabled:opacity-60 disabled:cursor-wait`.
  (b) Status unggah: wadah `<p role="status">` selalu ada, isinya `<span wire:loading wire:target="bukti">Mengunggah
  berkas…</span>`. (c) Ringkasan galat: wadah `role="alert"` yang sudah ada di atas form konfirmasi menampilkan semua
  `$errors->all()` (bukan hanya `form`); wadah yang sama ditambahkan di atas form akun. Galat per kolom tetap di
  bawah kolomnya. Tes: markup `disabled` + `wire:target`, `role="status"`, dan galat validasi muncul di dalam wadah
  `role="alert"`. Berkas: `resources/views/pages/⚡konfirmasi-donasi.blade.php`, `resources/views/pages/⚡akun.blade.php`,
  `tests/Feature/DonasiPublikTest.php`, `tests/Feature/DataDiriTest.php`. | status: selesai (ef8fbe6)
- R3 (Penting): `⚡akun.blade.php` Batalkan: sesudah berhasil tombolnya hilang dan fokus papan ketik jatuh ke `<body>`;
  semua tombol bernama sama; kop menampilkan nama pengguna sebagai tautan akun (tujuannya tidak jelas, nama panjang
  membungkus). → (a) Wadah pesan status akun diberi `id="status-akun" tabindex="-1" role="status"`; sesudah batal
  berhasil `$this->js("document.getElementById('status-akun')?.focus()")`. (b) Tombol Batalkan: `aria-label="Batalkan
  konfirmasi donasi <Rupiah nominal>, <tanggal transfer>"`, `wire:confirm="Batalkan konfirmasi donasi ini?"`. (c) Kop
  (`layouts/app.blade.php`): teks tautan `Akun Saya` (route sama). Tes: label tombol, `wire:confirm`, `id="status-akun"`,
  kop memuat `Akun Saya`. Berkas: `resources/views/pages/⚡akun.blade.php`, `resources/views/layouts/app.blade.php`,
  `tests/Feature/DataDiriTest.php`, tes kop yang sudah ada bila mengecek nama. | status: selesai (54d2846)
- R4 (Kecil, satu butir): rapikan teks dan label. → (a) `⚡donasi.blade.php`: baris `Untuk Dana …` dan `a.n. …` serta
  semua pesan galat di `⚡konfirmasi-donasi`/`⚡akun` dari `text-sm` ke `text-base`. (b) Pilihan Kanal di konfirmasi:
  teks `<nama> (Dana <nama Dana>)` tanpa tanda pisah panjang; tambah `<option value="">Pilih kanal yang Anda
  pakai</option>` dan jangan memilih Kanal pertama otomatis kecuali `?kanal=` ada. (c) Tombol `Salin nomor`:
  `aria-label="Salin nomor <bank> <nomor>"`, `min-w-40 justify-center` agar lebarnya tidak melompat. (d) Garis kemajuan
  di `/donasi` dan beranda: `aria-valuetext="<Rupiah terkumpul> terkumpul dari target <Rupiah target>"`; teks beranda
  `<Rupiah terkumpul> terkumpul dari target <Rupiah target>` dengan angka `font-semibold text-neutral-900`. (e) Akun:
  radio jenis kelamin `required`; contoh `Mis. C-5` pindah dari placeholder ke teks bantuan ber-`aria-describedby`;
  bantuan WA `Disarankan diisi agar pengurus bisa menghubungi Anda.` Tes: sesuaikan tes yang mengecek teks lama, tambah
  `assertSee` untuk `aria-valuetext` dan opsi kosong. Berkas: `resources/views/pages/⚡donasi.blade.php`,
  `resources/views/pages/⚡konfirmasi-donasi.blade.php`, `resources/views/pages/⚡akun.blade.php`,
  `resources/views/pages/⚡beranda.blade.php`, `tests/Feature/DonasiPublikTest.php`, `tests/Feature/DataDiriTest.php`,
  `tests/Feature/BerandaTest.php`. | status: selesai (d948b0a)

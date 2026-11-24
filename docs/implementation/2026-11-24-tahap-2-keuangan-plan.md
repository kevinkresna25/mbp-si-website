# Tahap 2: Keuangan — rencana

- **Branch:** `tahap-2-keuangan` (dibuat Claude dari `main` `ec9db0c`)
- **Status:** selesai, di-review (code review standar + spesifikasi, review keamanan manual, review aksesibilitas `/keuangan`); R1–R6 selesai; suite VM `7eaed47`: 148 passed, Pint PASS. Perbaikan kontras label oleh Claude (`9d5e00f`).
- **Hasil:** merge lokal ke `main` (`4a5b5e3`, fast-forward; suite VM di `main`: 148 passed, Pint PASS). Deploy uji
  `https://masjid.thelol.me` di `4a5b5e3` (2026-11-24) + `KeuanganContohSeeder` (September–Oktober 2026 sudah Tutup Buku).
- **Keputusan sumber:** grilling tahap 2 (2026-11-24, Q1–Q19, ringkasannya di bawah), ADR
  `docs/adr/0003-keuangan-dana-rekening-tanpa-hapus.md`, spec `docs/superpowers/specs/2026-11-23-rilis-1-design.md`
  (modul 1 Keuangan, tabel Peran), glosarium `CONTEXT.md` bagian "Keuangan".

## Konteks untuk AG

Modul Keuangan masjid: setiap rupiah tercatat di satu **Dana** (pemilik/tujuan uang) dan satu **Rekening**
(tempat fisik uang). Staf Keuangan dipercaya: input langsung masuk saldo tanpa persetujuan. Pengamannya jejak:
**Transaksi tidak pernah dihapus atau disunting**. Kesalahan diperbaiki dengan Pembatalan atau Koreksi
(Pembatalan + Transaksi pengganti), dan **Tutup Buku** bulanan mengunci bulan yang sudah lewat. Tahap ini
membangun data dan aturan Keuangan, layar panel (Filament), laporan bulanan yang bisa dicetak, dan halaman
transparansi publik `/keuangan`.

Baca dulu: `CONTEXT.md` (istilah Keuangan), `docs/adr/0003-keuangan-dana-rekening-tanpa-hapus.md`,
`app/Enums/Role.php`, `app/Models/User.php`, `app/Filament/Pages/PengaturanJadwalSholat.php` dan
`app/Filament/Resources/Users/` (pola Filament yang sudah ada), `tests/Feature/UserResourceTest.php` (pola tes
Filament).

Aturan:
- **Bahasa:** teks yang dilihat orang dalam bahasa Indonesia, istilah persis dari `CONTEXT.md` (Dana, Rekening,
  Kategori, Transaksi, Transfer, Pindah Dana, Pembatalan, Koreksi, Tutup Buku, Transaksi Penyesuaian, Saldo
  Awal, Nonaktif). Nama kelas, tabel, dan kolom di rencana ini dipakai persis.
- **Uang:** integer rupiah (`unsignedBigInteger`), tanpa sen, tanpa float. Tampilan lewat `Rupiah::format()`
  (Task 1) di semua tempat.
- **Satu pintu tulis:** semua penulisan Transaksi dan Tutup Buku lewat `App\Support\Keuangan` (Task 2–3).
  Layar Filament dan seeder tidak membuat `Transaksi` langsung.
- **Satu pola:** panel = Filament 5 (`/filamentphp/filament/v5.1.1` di context7), halaman publik = Livewire 4
  page component (`Route::livewire`, berkas `resources/views/pages/⚡<nama>.blade.php`), Laravel 13. Tanpa paket
  Composer/npm baru, tanpa pustaka chart atau PDF.
- **Database:** query harus jalan di MariaDB 11.8 (VM dan produksi). Tanpa fungsi khusus SQLite/MySQL;
  pengelompokan bulan cukup dengan rentang tanggal (`whereBetween`), bukan `DATE_FORMAT`.
- **Tampilan:** belum ada `DESIGN.md`. Halaman publik netral seperti halaman yang sudah ada (Tailwind minimal,
  HTML semantik, `<table>` dengan `<caption>` dan `<th scope>`, fokus keyboard terlihat). `modern-web-guidance`
  **dilewati** di tahap ini (`npx` menggantung di sesi AG); review UI dikerjakan Claude.
- **Tes:** PHPUnit, `RefreshDatabase`, tes Filament lewat `Livewire::actingAs(...)->test(...)` seperti
  `UserResourceTest`. Tes yang butuh "hari ini" memakai `Carbon::setTestNow(...)`.
- Zona waktu aplikasi `Asia/Jakarta` (sudah diatur). "Bulan" selalu bulan kalender.

## Keputusan grilling (ringkas)

| Bagian | Keputusan |
|---|---|
| Dana | Dana Bawaan: Operasional, Pembangunan, Zakat Fitrah, Zakat Mal; tidak bisa dihapus atau dinonaktifkan, nama boleh diganti. Dana lain dibuat Bendahara. |
| Rekening | Kas Tunai dibuat otomatis. Rekening lain (BSI, dll.) ditambah Bendahara: nama, jenis tunai/bank, nomor (boleh kosong). |
| Kategori | Pemasukan atau Pengeluaran; arah Transaksi biasa ikut Kategori. Tidak dikaitkan ke Dana. Daftar awal di Task 1. |
| Hapus | Dana/Rekening/Kategori yang belum pernah dipakai Transaksi boleh dihapus; yang sudah dipakai hanya bisa Nonaktif, dan Nonaktif Dana/Rekening hanya bila saldonya 0. |
| Saldo | Saldo Dana × Rekening tidak pernah minus: operasi yang membuatnya minus ditolak dengan pesan saldo tersedia. |
| Transfer | Antar-Rekening dalam satu Dana. Bendahara dan Staf. Bukan pemasukan/pengeluaran. |
| Pindah Dana | Bendahara saja, dalam satu Rekening, alasan wajib, sumber tidak boleh Dana Zakat Fitrah/Zakat Mal. Bukan pemasukan/pengeluaran. |
| Pembatalan/Koreksi | Staf: Transaksi miliknya; Bendahara: semua. Hanya di bulan yang belum Tutup Buku. Pembatalan Transfer/Pindah Dana membatalkan kedua sisi. |
| Tutup Buku | Bendahara, berurutan per bulan, tidak bisa dibuka lagi; Transaksi baru tidak boleh bertanggal di bulan tertutup. |
| Penyesuaian | Bendahara saja, alasan wajib, merujuk Transaksi lama di bulan tertutup, bertanggal di bulan terbuka. |
| Saldo Awal | Bendahara, per Dana × Rekening; di laporan baris tersendiri, bukan pemasukan. |
| Bukti | Foto nota tidak wajib: satu berkas JPG/PNG/PDF ≤ 2 MB, hanya pengurus keuangan yang bisa membuka. |
| Laporan panel | Per bulan per Dana di layar + versi cetak lewat Print browser. Tanpa ekspor Excel. |
| Publik `/keuangan` | Saldo per Dana, ringkasan per Kategori per bulan, grafik tahunan batang CSS; hanya bulan yang sudah Tutup Buku; tanpa nama orang dan tanpa keterangan Transaksi. |
| Akses | Lihat Keuangan: Bendahara, Staf Keuangan, Pimpinan. Admin dan Panitia Zakat tanpa akses keuangan (kecuali juga punya Peran itu). Pimpinan hanya melihat. |
| Lain | Rupiah bulat; tanggal diisi staf, boleh mundur selama bulannya belum Tutup Buku, tidak boleh setelah hari ini. |

## Review Focus

1. Dua staf mencatat pengeluaran bersamaan dari Dana × Rekening yang saldonya hanya cukup untuk satu → hanya
   satu yang tersimpan. Penulisan memakai `DB::transaction` + `lockForUpdate` pada baris Rekening yang
   terlibat sebelum menghitung saldo (Task 2). Tes urutan: dua pengeluaran berturut-turut, yang kedua ditolak.
2. Pembatalan **pemasukan** yang uangnya sudah terpakai akan membuat saldo minus → ditolak; Koreksi dengan
   nominal lebih kecil diperiksa sesudah batal + pengganti dalam satu transaksi DB (Task 3).
3. Orang memanggil aksi Filament yang tidak terlihat untuknya (mis. Staf memanggil `batalkan` untuk Transaksi
   orang lain lewat Livewire) → ditolak oleh `Keuangan` sendiri, bukan hanya oleh `visible()` (Task 2–3:
   `Keuangan` memanggil policy).
4. Bukti dibuka oleh Jamaah atau Admin tanpa Peran keuangan lewat URL langsung `/keuangan/bukti/{id}` → 403;
   tamu → diarahkan ke `/masuk`. Berkas tidak pernah di disk `public` (Task 5).
5. Halaman publik tidak pernah memuat angka dari bulan yang belum Tutup Buku, `keterangan`, atau nama user,
   walau Transaksi bulan berjalan sudah ada (Task 7).

## Peta berkas

| Berkas | Isi |
|---|---|
| `database/migrations/2026_11_24_000001_create_keuangan_tables.php` | tabel `dana`, `rekening`, `kategori`, `transaksi`, `tutup_buku` |
| `database/migrations/2026_11_24_000002_isi_keuangan_bawaan.php` | Dana Bawaan, Kas Tunai, Kategori awal |
| `app/Enums/{JenisRekening,JenisKategori,JenisTransaksi,Arah}.php` | enum |
| `app/Models/{Dana,Rekening,Kategori,Transaksi,TutupBuku}.php` | model |
| `app/Support/Rupiah.php` | format rupiah |
| `app/Support/Keuangan.php` | satu-satunya pintu tulis + saldo |
| `app/Exceptions/KeuanganException.php` | pelanggaran aturan, pesan untuk orang |
| `app/Policies/{DanaPolicy,RekeningPolicy,KategoriPolicy,TransaksiPolicy}.php` | siapa boleh apa |
| `app/Filament/Resources/{Dana,Rekening,Kategori,Transaksi}/...` | layar panel (grup navigasi "Keuangan") |
| `app/Support/LaporanBulanan.php` | data laporan (panel, cetak, publik) |
| `app/Filament/Pages/LaporanKeuangan.php`, `app/Filament/Pages/TutupBukuPage.php` | halaman panel |
| `app/Http/Controllers/KeuanganController.php` | bukti + versi cetak |
| `resources/views/keuangan/` | partial laporan + layout cetak |
| `resources/views/pages/⚡keuangan.blade.php` | halaman publik |
| `database/seeders/KeuanganContohSeeder.php` | data contoh deploy uji |

## Task

### Task 1: Skema, model, isi bawaan

- **Tujuan:** tabel dan model Keuangan ada, dengan Dana Bawaan, Kas Tunai, dan Kategori awal terisi otomatis
  oleh migrasi (berlaku juga di produksi).
- **Berkas:** dua migrasi di peta berkas, empat enum, lima model, `app/Support/Rupiah.php`,
  `tests/Feature/KeuanganSkemaTest.php`, `tests/Unit/RupiahTest.php`
- **Interfaces (Produces):**
  - Enum (string-backed, masing-masing dengan `label(): string`):
    `JenisRekening`: `Tunai='tunai'` (Tunai), `Bank='bank'` (Bank).
    `JenisKategori`: `Pemasukan='pemasukan'` (Pemasukan), `Pengeluaran='pengeluaran'` (Pengeluaran).
    `Arah`: `Masuk='masuk'` (Masuk), `Keluar='keluar'` (Keluar).
    `JenisTransaksi`: `Biasa='biasa'` (Transaksi), `SaldoAwal='saldo_awal'` (Saldo Awal),
    `Transfer='transfer'` (Transfer), `PindahDana='pindah_dana'` (Pindah Dana),
    `Penyesuaian='penyesuaian'` (Penyesuaian).
  - Tabel `dana`: `id`, `nama` (string unik), `kode` (string nullable unik; Dana Bawaan: `operasional`,
    `pembangunan`, `zakat_fitrah`, `zakat_mal`), `aktif` (bool default true), timestamps.
  - Tabel `rekening`: `id`, `nama` (unik), `jenis` (string), `nomor` (string nullable), `aktif`, timestamps.
  - Tabel `kategori`: `id`, `nama`, `jenis` (string), `aktif`, timestamps; unik (`nama`, `jenis`).
  - Tabel `transaksi`: `id`, `tanggal` (date), `jenis` (string), `arah` (string), `dana_id`, `rekening_id`
    (FK restrict), `kategori_id` (FK nullable restrict; terisi hanya untuk `Biasa` dan `Penyesuaian`),
    `nominal` (unsignedBigInteger), `keterangan` (text nullable), `bukti` (string nullable, path di disk
    `local`), `pasangan_id` (FK nullable ke `transaksi`; sisi lain Transfer/Pindah Dana), `rujukan_id` (FK
    nullable ke `transaksi`; Transaksi lama yang dikoreksi atau disesuaikan), `dibuat_oleh` (FK `users`),
    `dibatalkan_at` (datetime nullable), `dibatalkan_oleh` (FK nullable `users`), `alasan_batal` (text
    nullable), timestamps. Indeks (`dana_id`, `rekening_id`) dan `tanggal`.
  - Tabel `tutup_buku`: `id`, `tahun` (smallint), `bulan` (tinyint), `ditutup_oleh` (FK `users`), timestamps;
    unik (`tahun`, `bulan`).
  - Model: `Dana` (`$table = 'dana'`, cast `aktif` bool, `isBawaan(): bool` = `kode !== null`,
    `isZakat(): bool` = kode `zakat_fitrah`/`zakat_mal`, relasi `transaksi()`), `Rekening` (`$table =
    'rekening'`, cast `jenis` → `JenisRekening`), `Kategori` (`$table = 'kategori'`, cast `jenis` →
    `JenisKategori`), `Transaksi` (`$table = 'transaksi'`, cast `tanggal` → `immutable_date`, `jenis`, `arah`,
    `dibatalkan_at`; relasi `dana`, `rekening`, `kategori`, `pasangan`, `rujukan`, `pembuat` (`dibuat_oleh`),
    `pembatal`; scope `berlaku()` = `whereNull('dibatalkan_at')`; `isDibatalkan(): bool`), `TutupBuku`
    (`$table = 'tutup_buku'`). `Dana`, `Rekening`, `Kategori` punya `isDipakai(): bool` (ada Transaksi apa pun,
    termasuk yang dibatalkan).
  - `App\Support\Rupiah::format(int $nominal): string` → `Rp1.250.000`, `Rp0`, minus `-Rp5.000`.
  - Isi bawaan (migrasi kedua, `insert` langsung, bukan seeder):
    - Dana: Operasional (`operasional`), Pembangunan (`pembangunan`), Zakat Fitrah (`zakat_fitrah`),
      Zakat Mal (`zakat_mal`).
    - Rekening: `Kas Tunai`, jenis `tunai`.
    - Kategori Pemasukan: Infaq Kotak Jumat, Infaq Kotak Harian, Infaq Transfer, Zakat Fitrah, Zakat Mal,
      Pemasukan Lain-lain.
    - Kategori Pengeluaran: Listrik dan Air, Honor Imam dan Khatib, Honor Marbot, Kebersihan dan Perawatan,
      Kegiatan Dakwah, Konsumsi, ATK dan Administrasi, Penyaluran Zakat, Pembangunan dan Renovasi,
      Pengeluaran Lain-lain.
- **Langkah:**
  1. Tes `KeuanganSkemaTest`: `test_dana_bawaan_ada` (4 Dana dengan kode di atas, semua aktif, `isBawaan()`
     true, `isZakat()` true hanya untuk dua Dana Zakat), `test_kas_tunai_ada`, `test_kategori_awal_ada` (6
     Pemasukan, 10 Pengeluaran, nama persis), `test_transaksi_berlaku_scope` (dibuat dengan `Transaksi::create`
     langsung di tes ini saja: satu dibatalkan, satu tidak → `berlaku()->count()` = 1),
     `test_is_dipakai` (Kategori tanpa Transaksi → false; sesudah ada Transaksi yang dibatalkan pun → true).
     `RupiahTest`: `test_format` (`1250000` → `Rp1.250.000`, `0` → `Rp0`, `-5000` → `-Rp5.000`).
     Jalankan di VM, harus GAGAL (kelas tidak ada).
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** kedua kelas tes lulus; `php artisan migrate:fresh` di VM jalan (suite membuktikan).
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "KeuanganSkemaTest|RupiahTest"`
- **Di luar cakupan:** layar, aturan tulis (Task 2–3).

### Task 2: Pintu tulis — catat, Saldo Awal, Transfer, Pindah Dana, saldo

- **Tujuan:** `App\Support\Keuangan` mencatat semua jenis Transaksi baru dengan aturan saldo, tanggal, aktif,
  dan hak akses; policy Transaksi dan Peran keuangan ada.
- **Berkas:** `app/Support/Keuangan.php`, `app/Exceptions/KeuanganException.php`,
  `app/Policies/TransaksiPolicy.php`, `app/Models/User.php` (helper), `tests/Feature/KeuanganCatatTest.php`
- **Interfaces:**
  - Consumes: model dan enum Task 1.
  - Produces:
    - `User::bisaLihatKeuangan(): bool` (Bendahara, Staf Keuangan, atau Pimpinan) dan
      `User::bisaInputKeuangan(): bool` (Bendahara atau Staf Keuangan).
    - `KeuanganException extends \DomainException`; pesannya ditampilkan ke orang apa adanya.
    - `TransaksiPolicy` (didaftarkan otomatis lewat penamaan Laravel): `viewAny`, `view` →
      `bisaLihatKeuangan()`; `catat`, `transfer` → `bisaInputKeuangan()`; `saldoAwal`, `pindahDana`,
      `penyesuaian`, `tutupBuku` → Bendahara; `batalkan(User, Transaksi)` dan `koreksi(User, Transaksi)` →
      ditulis di Task 3; `create`, `update`, `delete`, `deleteAny` → false.
    - `App\Support\Keuangan` (dipanggil `app(Keuangan::class)`), semua metode tulis menerima `User $oleh`
      terakhir:
      - `catat(array $data, User $oleh): Transaksi`. `$data`: `tanggal` (string Y-m-d), `kategori_id`,
        `dana_id`, `rekening_id`, `nominal` (int), `keterangan` (?string), `bukti` (?string path). Jenis
        `Biasa`, `arah` dari `kategori.jenis` (Pemasukan → Masuk).
      - `saldoAwal(int $danaId, int $rekeningId, int $nominal, string $tanggal, User $oleh): Transaksi`
        (jenis `SaldoAwal`, arah Masuk, tanpa Kategori).
      - `transfer(int $danaId, int $dariRekeningId, int $keRekeningId, int $nominal, string $tanggal,
        ?string $keterangan, User $oleh): array{0: Transaksi, 1: Transaksi}` (sisi Keluar lalu Masuk, jenis
        `Transfer`, saling `pasangan_id`).
      - `pindahDana(int $dariDanaId, int $keDanaId, int $rekeningId, int $nominal, string $tanggal,
        string $alasan, User $oleh): array{0: Transaksi, 1: Transaksi}` (jenis `PindahDana`, `keterangan` =
        alasan, saling `pasangan_id`).
      - `saldo(int $danaId, int $rekeningId): int` = Σ Masuk − Σ Keluar Transaksi `berlaku()` (tanpa batas
        tanggal).
      - `saldoDana(int $danaId): int` dan `saldoRekening(int $rekeningId): int` (jumlah atas yang lain).
      - `bulanTerakhirDitutup(): ?CarbonImmutable` (tanggal 1 bulan Tutup Buku terakhir, atau null).
- **Aturan** (setiap pelanggaran → `KeuanganException` dengan pesan persis; tidak ada baris tersimpan):
  - Hak akses lewat policy di awal setiap metode: tidak diizinkan → `AuthorizationException` (Laravel,
    `Gate::forUser($oleh)->authorize(...)`).
  - `nominal` < 1 → `Nominal harus lebih dari 0.`; > 1.000.000.000.000 → `Nominal terlalu besar.`
  - `tanggal` setelah hari ini → `Tanggal tidak boleh setelah hari ini.`
  - `tanggal` di bulan ≤ `bulanTerakhirDitutup()` → `Bulan <Nama Bulan Tahun> sudah Tutup Buku.` (nama bulan
    Indonesia, mis. `Oktober 2026`; pakai `translatedFormat('F Y')`, locale `id`).
  - Dana, Rekening, atau Kategori Nonaktif → `<Nama> sudah nonaktif.`
  - Transfer dengan Rekening sama → `Rekening asal dan tujuan harus berbeda.`; Pindah Dana dengan Dana sama →
    `Dana asal dan tujuan harus berbeda.`; Pindah Dana dari Dana Zakat → `Dana Zakat tidak bisa dipindahkan ke
    Dana lain.`; alasan Pindah Dana kosong → `Alasan wajib diisi.`
  - **Saldo:** setiap metode berjalan dalam `DB::transaction`; sebelum menghitung saldo, baris Rekening yang
    terlibat dikunci (`Rekening::whereKey([...])->lockForUpdate()->get()`). Sesudah semua baris operasi
    ditulis, setiap pasangan Dana × Rekening yang terlibat dicek; bila ada yang < 0, transaksi DB dibatalkan
    dan dilempar `Saldo <Dana> di <Rekening> tidak cukup. Tersedia <Rupiah::format(saldo sebelum operasi)>.`
- **Langkah:**
  1. Tes `KeuanganCatatTest` (`Carbon::setTestNow('2026-11-24 10:00')`; Staf = user dengan `StafKeuangan`):
     `test_staf_catat_pemasukan_menambah_saldo` (Infaq Kotak Jumat 500000 ke Operasional/Kas Tunai → saldo
     500000, arah Masuk, `dibuat_oleh` = staf), `test_pengeluaran_mengurangi_saldo`,
     `test_pengeluaran_melebihi_saldo_ditolak` (saldo 300000, Listrik 500000 → exception berisi `Tersedia
     Rp300.000`, jumlah Transaksi tidak bertambah), `test_pengeluaran_kedua_ditolak_bila_saldo_habis`,
     `test_saldo_dihitung_per_dana_dan_rekening` (pemasukan di Pembangunan tidak bisa dipakai pengeluaran
     Operasional), `test_tanggal_masa_depan_ditolak`, `test_tanggal_di_bulan_tutup_buku_ditolak` (baris
     `TutupBuku` Oktober 2026 dibuat langsung → tanggal 2026-10-15 ditolak dengan `Oktober 2026`),
     `test_kategori_nonaktif_ditolak`, `test_nominal_nol_ditolak`, `test_pimpinan_tidak_bisa_catat`
     (`AuthorizationException`), `test_admin_tanpa_peran_keuangan_tidak_bisa_catat`,
     `test_saldo_awal_hanya_bendahara`, `test_saldo_awal_bukan_kategori` (`kategori_id` null, jenis
     `SaldoAwal`), `test_transfer_memindahkan_saldo_antar_rekening` (dua baris berpasangan, saldo Dana tetap),
     `test_transfer_melebihi_saldo_ditolak`, `test_pindah_dana_hanya_bendahara`,
     `test_pindah_dana_dari_zakat_ditolak`, `test_pindah_dana_memindahkan_saldo_antar_dana`.
     Jalankan, harus GAGAL (kelas tidak ada).
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** `KeuanganCatatTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter KeuanganCatatTest`
- **Di luar cakupan:** Pembatalan, Koreksi, Penyesuaian, Tutup Buku (Task 3), layar.

### Task 3: Pembatalan, Koreksi, Penyesuaian, Tutup Buku

- **Tujuan:** kesalahan diperbaiki tanpa menghapus, dan bulan bisa dikunci berurutan.
- **Berkas:** `app/Support/Keuangan.php`, `app/Policies/TransaksiPolicy.php`,
  `tests/Feature/KeuanganKoreksiTest.php`
- **Interfaces:**
  - Consumes: Task 2.
  - Produces (di `Keuangan`):
    - `batalkan(Transaksi $t, string $alasan, User $oleh): void`: mengisi `dibatalkan_at`, `dibatalkan_oleh`,
      `alasan_batal` pada `$t` **dan** `$t->pasangan` bila ada. Aturan saldo Task 2 berlaku (batal pemasukan
      yang uangnya sudah terpakai ditolak).
    - `koreksi(Transaksi $lama, array $dataBaru, string $alasan, User $oleh): Transaksi`: dalam satu transaksi
      DB: `batalkan($lama, $alasan)` lalu `catat($dataBaru)` dengan `rujukan_id` = `$lama->id`; saldo dicek
      sesudah keduanya. Hanya untuk jenis `Biasa`.
    - `penyesuaian(Transaksi $lama, array $data, string $alasan, User $oleh): Transaksi`: `$data` seperti
      `catat` ditambah `arah` (`Arah`, dipilih bebas). Jenis `Penyesuaian`, `rujukan_id` = `$lama->id`,
      `keterangan` = alasan. `$lama` harus di bulan yang sudah Tutup Buku; tanggal baru di bulan terbuka.
    - `tutupBuku(int $tahun, int $bulan, User $oleh): TutupBuku`.
    - `bulanBisaDitutup(): ?CarbonImmutable`: bulan sesudah `bulanTerakhirDitutup()`; bila belum pernah Tutup
      Buku, bulan dari Transaksi paling awal; null bila tidak ada Transaksi atau bulan itu belum lewat (bulan
      berjalan tidak bisa ditutup).
  - `TransaksiPolicy::batalkan(User $u, Transaksi $t)` = belum dibatalkan **dan** bulan `$t->tanggal` belum Tutup
    Buku **dan** (Bendahara **atau** (Staf Keuangan **dan** `$t->dibuat_oleh === $u->id`)).
    `koreksi` = `batalkan` **dan** jenis `Biasa`. Jenis `SaldoAwal` dan `PindahDana` hanya bisa dibatalkan
    Bendahara.
- **Aturan / pesan:**
  - Alasan kosong → `Alasan wajib diisi.`
  - Penyesuaian untuk Transaksi di bulan terbuka → `Transaksi ini belum Tutup Buku. Gunakan Koreksi.`
  - `tutupBuku` untuk bulan selain `bulanBisaDitutup()` → `Bulan yang bisa ditutup sekarang: <Nama Bulan
    Tahun>.` atau, bila null, `Belum ada bulan yang bisa ditutup.`
  - Hak akses: `AuthorizationException` seperti Task 2.
- **Langkah:**
  1. Tes `KeuanganKoreksiTest`: `test_staf_membatalkan_transaksi_sendiri` (baris tetap ada, `isDibatalkan()`,
     saldo kembali), `test_staf_tidak_bisa_membatalkan_milik_orang_lain`,
     `test_bendahara_membatalkan_milik_siapa_pun`, `test_batal_pemasukan_yang_sudah_terpakai_ditolak`,
     `test_batal_transfer_membatalkan_kedua_sisi`, `test_koreksi_membatalkan_dan_membuat_pengganti`
     (pengganti `rujukan_id` = lama), `test_koreksi_nominal_lebih_kecil_dicek_sesudah_pengganti`
     (pemasukan 500000, pengeluaran 400000, koreksi pemasukan jadi 450000 → berhasil; jadi 300000 → ditolak,
     tidak ada perubahan), `test_tidak_bisa_batal_di_bulan_tutup_buku`,
     `test_tutup_buku_harus_berurutan` (Transaksi September dan Oktober, sekarang November: menutup Oktober
     dulu → ditolak dengan `September 2026`; September lalu Oktober → berhasil),
     `test_bulan_berjalan_tidak_bisa_ditutup`, `test_tutup_buku_hanya_bendahara`,
     `test_penyesuaian_merujuk_bulan_tertutup` (berhasil, jenis `Penyesuaian`),
     `test_penyesuaian_untuk_bulan_terbuka_ditolak`, `test_penyesuaian_hanya_bendahara`.
     Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus (juga `KeuanganCatatTest`).
- **Kriteria selesai:** `KeuanganKoreksiTest` dan `KeuanganCatatTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "KeuanganKoreksiTest|KeuanganCatatTest"`

### Task 4: Panel — Dana, Rekening, Kategori

- **Tujuan:** Bendahara mengatur Dana, Rekening, Kategori sendiri; yang lain di keuangan hanya melihat.
- **Berkas:** `app/Filament/Resources/Dana/...`, `app/Filament/Resources/Rekening/...`,
  `app/Filament/Resources/Kategori/...` (struktur resource Filament 5 seperti `Users`),
  `app/Policies/{DanaPolicy,RekeningPolicy,KategoriPolicy}.php`, `tests/Feature/KeuanganMasterTest.php`
- **Interfaces:**
  - Consumes: Task 1, `Keuangan::saldoDana/saldoRekening` (Task 2), `User::bisaLihatKeuangan()`.
  - Policy (ketiganya): `viewAny`, `view` → `bisaLihatKeuangan()`; `create`, `update` → Bendahara;
    `delete(User, $m)` → Bendahara **dan** `! $m->isDipakai()` **dan** (Dana) `! $m->isBawaan()`;
    `deleteAny` → false.
  - Grup navigasi `Keuangan`; label: `Dana`, `Rekening`, `Kategori` (jamak sama).
  - Tabel: Dana (nama, Bawaan ya/tidak, aktif, saldo `Rupiah::format(saldoDana)`); Rekening (nama, jenis,
    nomor, aktif, saldo); Kategori (nama, jenis, aktif), filter jenis dan aktif.
  - Form: Dana (`nama` wajib unik, toggle `aktif`); Rekening (`nama`, `jenis` select, `nomor` opsional,
    `aktif`); Kategori (`nama`, `jenis`, `aktif`; `jenis` hanya bisa diubah selama `! isDipakai()`).
  - Aturan Nonaktif (validasi form, pesan di bawah toggle): Dana Bawaan → toggle tidak bisa dimatikan
    (`Dana Bawaan tidak bisa dinonaktifkan.`); Dana/Rekening dengan saldo ≠ 0 →
    `Saldo masih <Rupiah>; kosongkan dulu sebelum dinonaktifkan.`
  - Aksi hapus per baris hanya tampil bila policy `delete` mengizinkan.
- **Langkah:**
  1. Tes `KeuanganMasterTest`: `test_bendahara_membuat_rekening_bsi`, `test_staf_dan_pimpinan_melihat_tanpa_edit`
     (halaman index 200; `create` 403), `test_admin_tanpa_peran_keuangan_403`,
     `test_dana_bawaan_tidak_bisa_dihapus_atau_dinonaktifkan`, `test_kategori_terpakai_tidak_bisa_dihapus`,
     `test_kategori_belum_terpakai_bisa_dihapus`, `test_rekening_bersaldo_tidak_bisa_dinonaktifkan`,
     `test_dana_tanpa_saldo_bisa_dinonaktifkan`. Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** `KeuanganMasterTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter KeuanganMasterTest`

### Task 5: Panel — Transaksi dan bukti

- **Tujuan:** pengurus keuangan mencatat dan memperbaiki Transaksi dari satu layar; bukti hanya bisa dibuka
  pengurus keuangan.
- **Berkas:** `app/Filament/Resources/Transaksi/...`, `app/Http/Controllers/KeuanganController.php`,
  `routes/web.php`, `tests/Feature/TransaksiResourceTest.php`
- **Interfaces:**
  - Consumes: `Keuangan` (Task 2–3), `TransaksiPolicy`.
  - Resource `TransaksiResource` (label `Transaksi`, grup `Keuangan`, urutan pertama di grup): hanya halaman
    index; tanpa halaman create/edit/view bawaan.
  - Tabel (urut `tanggal` desc, `id` desc): tanggal, jenis (badge `label()`), Kategori, Dana, Rekening, Masuk,
    Keluar (`Rupiah::format`, kosong bila bukan arahnya), keterangan (dipotong), pembuat, status (badge
    `Dibatalkan` + alasan sebagai tooltip). Filter: Dana, Rekening, jenis, bulan (select bulan yang ada
    Transaksinya), `Tampilkan yang dibatalkan` (default mati).
  - Aksi header (modal, masing-masing memanggil metode `Keuangan` yang sama namanya, `visible` lewat policy):
    `Catat Transaksi` (`catat`): tanggal (default hari ini, maks hari ini), Kategori (hanya aktif,
    dikelompokkan Pemasukan/Pengeluaran), Dana, Rekening (hanya aktif), nominal (integer ≥ 1, prefix `Rp`),
    keterangan, bukti; `Transfer`; `Pindah Dana`; `Saldo Awal`.
  - Aksi baris: `Bukti` (link ke route `keuangan.bukti`, tab baru, tampil bila ada bukti), `Koreksi` (modal
    terisi data lama + `alasan` wajib, memanggil `koreksi`), `Batalkan` (modal `alasan` wajib, konfirmasi),
    `Penyesuaian` (modal seperti Catat + `arah` + `alasan`; tampil untuk Transaksi di bulan tertutup bila
    policy `penyesuaian`).
  - `KeuanganException` dari aksi mana pun → notifikasi galat Filament berisi pesannya, modal tetap terbuka,
    tidak ada 500.
  - Bukti: `FileUpload::make('bukti')->disk('local')->directory('bukti-transaksi')->visibility('private')`,
    tipe `image/jpeg`, `image/png`, `application/pdf`, `maxSize(2048)`. Nama berkas acak bawaan Filament
    (jangan pakai nama asli).
  - Route `keuangan.bukti`: GET `/keuangan/bukti/{transaksi}`, middleware `auth`,
    `KeuanganController@bukti`: `Gate::authorize('view', $transaksi)`, 404 bila tanpa bukti atau berkas tidak
    ada, lalu `Storage::disk('local')->response($path)` dengan header `X-Content-Type-Options: nosniff`.
- **Langkah:**
  1. Tes `TransaksiResourceTest` (`Storage::fake('local')`): `test_staf_mencatat_lewat_aksi` (aksi `catat`
     dengan data valid → Transaksi tersimpan), `test_pesan_saldo_tidak_cukup_tampil` (aksi gagal →
     `assertNotified` berisi `tidak cukup`, tanpa exception), `test_staf_tidak_melihat_aksi_saldo_awal_dan_pindah_dana`
     (`assertActionHidden`), `test_pimpinan_tidak_melihat_aksi_tulis`, `test_batalkan_lewat_aksi_baris`,
     `test_koreksi_lewat_aksi_baris`, `test_batalkan_tersembunyi_untuk_milik_orang_lain`,
     `test_staf_memanggil_batalkan_milik_orang_lain_ditolak` (memanggil aksi langsung tanpa `visible` →
     Transaksi tidak berubah), `test_upload_bukti_tersimpan_di_disk_local` (`UploadedFile::fake()->image('nota.jpg')`),
     `test_bukti_pdf_diterima_dan_exe_ditolak`, `test_bukti_bisa_dibuka_pengurus_keuangan` (GET route → 200),
     `test_bukti_ditolak_untuk_jamaah_dan_admin` (403), `test_bukti_tamu_diarahkan_ke_masuk`.
     Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** `TransaksiResourceTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter TransaksiResourceTest`
- **Di luar cakupan:** laporan (Task 6).

### Task 6: Laporan bulanan, versi cetak, halaman Tutup Buku

- **Tujuan:** laporan per bulan per Dana di panel, versi cetak tanpa kerangka panel, dan tombol Tutup Buku.
- **Berkas:** `app/Support/LaporanBulanan.php`, `app/Filament/Pages/LaporanKeuangan.php` (+ view),
  `app/Filament/Pages/TutupBukuPage.php` (+ view), `resources/views/keuangan/laporan.blade.php` (partial),
  `resources/views/keuangan/cetak.blade.php`, `app/Http/Controllers/KeuanganController.php`, `routes/web.php`,
  `tests/Feature/LaporanBulananTest.php`
- **Interfaces:**
  - `LaporanBulanan::buat(int $tahun, int $bulan): array` dengan bentuk:

    ```php
    [
      'periode' => 'November 2026',
      'dana' => [ // satu per Dana yang aktif, atau nonaktif tapi punya Transaksi/saldo di periode ini
        ['id' => int, 'nama' => string,
         'saldo_awal_bulan' => int,          // Σ berlaku sebelum tanggal 1
         'saldo_awal_peralihan' => int,       // Σ jenis SaldoAwal di bulan ini
         'pemasukan' => [['kategori' => string, 'jumlah' => int], ...], 'total_pemasukan' => int,
         'pengeluaran' => [...], 'total_pengeluaran' => int,
         'pindah_dana_masuk' => int, 'pindah_dana_keluar' => int,
         'saldo_akhir_bulan' => int],
      ],
      'rekening' => [['dana' => string, 'rekening' => string, 'saldo' => int], ...], // saldo akhir bulan, ≠ 0
    ]
    ```

    Hanya Transaksi `berlaku()`. Jumlah per Kategori Pemasukan = Masuk − Keluar; per Kategori Pengeluaran =
    Keluar − Masuk (Penyesuaian bisa berarah berlawanan). Kategori berjumlah 0 tidak dicantumkan. Transfer
    tidak muncul di bagian Dana (net 0), hanya memengaruhi `rekening`. Invarian:
    `saldo_akhir_bulan = saldo_awal_bulan + saldo_awal_peralihan + total_pemasukan − total_pengeluaran +
    pindah_dana_masuk − pindah_dana_keluar`.
  - Halaman Filament `Laporan Keuangan` (grup `Keuangan`, `canAccess` = `bisaLihatKeuangan()`): pilihan bulan
    (default bulan berjalan), partial `keuangan.laporan`, tanda `Sudah Tutup Buku` atau `Belum Tutup Buku`,
    tombol `Versi cetak` (link ke route `keuangan.cetak`, tab baru).
  - Route `keuangan.cetak`: GET `/keuangan/cetak/{tahun}/{bulan}` (angka divalidasi lewat `where`),
    middleware `auth`, `Gate::authorize('viewAny', Transaksi::class)`; view `keuangan.cetak`: HTML mandiri
    (`lang="id"`, judul `Laporan Keuangan <periode> — Masjid Bukit Palma`), partial yang sama, tombol `Cetak`
    (`onclick="window.print()"`) yang disembunyikan `@media print`. Tanpa Vite; CSS kecil inline.
  - Halaman Filament `Tutup Buku` (grup `Keuangan`, `canAccess` = Bendahara): daftar bulan yang sudah ditutup
    (tahun, bulan, oleh siapa, kapan), teks bulan yang bisa ditutup (`Keuangan::bulanBisaDitutup()`), tombol
    `Tutup Buku <periode>` dengan konfirmasi berbunyi `Sesudah ditutup, Transaksi <periode> tidak bisa
    dibatalkan atau dikoreksi lagi. Kesalahan dicatat sebagai Transaksi Penyesuaian.`
- **Langkah:**
  1. Tes `LaporanBulananTest`: `test_laporan_mengelompokkan_per_kategori`,
     `test_saldo_awal_peralihan_bukan_pemasukan`, `test_transfer_tidak_mengubah_bagian_dana`,
     `test_pindah_dana_tercatat_di_kedua_dana`, `test_penyesuaian_arah_berlawanan_mengurangi_kategori`,
     `test_transaksi_dibatalkan_tidak_dihitung`, `test_invarian_saldo_akhir` (data campuran),
     `test_halaman_laporan_untuk_pimpinan_200_dan_jamaah_403`, `test_versi_cetak_200_untuk_staf_403_untuk_admin`,
     `test_tutup_buku_lewat_halaman` (Bendahara), `test_staf_tidak_bisa_membuka_tutup_buku` (403).
     Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** `LaporanBulananTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter LaporanBulananTest`

### Task 7: Halaman transparansi publik `/keuangan`

- **Tujuan:** jamaah melihat saldo per Dana dan ringkasan bulanan, hanya dari bulan yang sudah Tutup Buku.
- **Berkas:** `resources/views/pages/⚡keuangan.blade.php`, `routes/web.php`,
  `resources/views/layouts/app.blade.php` (link navigasi `Keuangan`), `tests/Feature/KeuanganPublikTest.php`
- **Interfaces:**
  - Consumes: `LaporanBulanan::buat`, `Keuangan::bulanTerakhirDitutup()`.
  - Route `keuangan` (GET `/keuangan`, publik), query `?bulan=YYYY-MM` (default bulan terakhir ditutup; bulan
    yang belum ditutup atau tidak valid → kembali ke default, bukan 404/500).
  - Isi: (1) saldo per Dana pada akhir bulan terakhir ditutup (`saldo_akhir_bulan` dari laporan bulan itu);
    (2) pilihan bulan (hanya bulan yang sudah ditutup, link `wire:navigate`); (3) untuk bulan terpilih, per
    Dana: pemasukan dan pengeluaran per Kategori + total (tanpa Rekening, tanpa keterangan, tanpa nama orang);
    (4) grafik tahun bulan terpilih: 12 bulan, batang CSS (lebar/tinggi dari persen maksimum) total pemasukan
    vs pengeluaran semua Dana, hanya bulan yang ditutup, disertai `<table>` angka yang sama (aksesibel; boleh
    `sr-only` atau di bawah grafik). Saldo Awal peralihan, Transfer, dan Pindah Dana tidak dihitung sebagai
    pemasukan/pengeluaran.
  - Belum ada Tutup Buku → `Laporan keuangan belum tersedia.` (200).
- **Langkah:**
  1. Tes `KeuanganPublikTest`: `test_belum_ada_tutup_buku`, `test_menampilkan_bulan_tertutup_terakhir`
     (Oktober ditutup, November ada Transaksi `Listrik` 777777 → halaman tidak memuat `777.777`),
     `test_tidak_memuat_keterangan_dan_nama_pembuat` (keterangan `Bayar ke Pak Ahmad`, pembuat `Staf Rahasia`
     → keduanya tidak muncul), `test_bulan_belum_ditutup_di_query_kembali_ke_default`,
     `test_navigasi_memuat_link_keuangan`. Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** `KeuanganPublikTest` dan `PublicPagesTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "KeuanganPublikTest|PublicPagesTest"`
- **Di luar cakupan:** arah visual (menyusul `DESIGN.md`).

### Task 8: Data contoh untuk deploy uji

- **Tujuan:** deploy uji punya data agar laporan dan halaman publik bisa dicoba.
- **Berkas:** `database/seeders/KeuanganContohSeeder.php`, `tests/Feature/KeuanganContohSeederTest.php`
- **Interfaces:** `php artisan db:seed --class=KeuanganContohSeeder`. Lewat `Keuangan` saja. Membuat user
  `bendahara.contoh@example.com` (Peran Bendahara) bila belum ada sebagai `$oleh`; Rekening `BSI (contoh)`
  (bank, nomor kosong); Saldo Awal bertanggal 1 dua bulan lalu (Operasional/Kas Tunai 5.000.000,
  Operasional/BSI (contoh) 20.000.000, Pembangunan/BSI (contoh) 50.000.000, Zakat Mal/BSI (contoh) 3.000.000);
  6–10 Transaksi `Biasa` tersebar di dua bulan lalu dan bulan lalu (beberapa Kategori, satu Transfer); lalu
  Tutup Buku dua bulan lalu dan bulan lalu. Tanggal dihitung dari `now()`. Menolak jalan (pesan, tanpa
  perubahan) bila sudah ada Transaksi apa pun.
- **Langkah:**
  1. Tes `test_seeder_mengisi_dan_menutup_dua_bulan` (`Carbon::setTestNow('2026-11-24')` → ada 2 `TutupBuku`,
     halaman `/keuangan` memuat `Oktober 2026`), `test_seeder_tidak_jalan_dua_kali` (jumlah Transaksi sama
     sesudah dijalankan lagi). Jalankan, harus GAGAL.
  2. Implementasi. 3. Tes lulus.
- **Kriteria selesai:** `KeuanganContohSeederTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter KeuanganContohSeederTest`

### Task 9: Suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh + Pint).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed dicatat di log.

## Langkah sesudah AG (Claude / pemilik)

- Claude: review kode, **review keamanan** (data keuangan dan upload berkas), review UI panel dan `/keuangan`,
  merge lokal, deploy uji ke `masjid.thelol.me` lalu `db:seed --class=KeuanganContohSeeder` di sana.
- **Butuh pemilik:** nomor rekening dan daftar Rekening asli dari Bendahara (diisi lewat panel, kapan saja).
- **Butuh pemilik:** Saldo Awal asli diisi saat go-live (tahap 6).

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama). -->
- Task 1: SELESAI | commit 39024a4 | `sh scripts/vm-test.sh --filter "KeuanganSkemaTest|RupiahTest"` → Tests: 7 passed (69 assertions); `sh scripts/vm-test.sh` → Tests: 60 passed (524 assertions), Pint PASS (64 files) | merah dulu: 7 failed (Class "App\Support\Rupiah" not found, Class "App\Models\Dana" not found)
- Task 2: SELESAI | commit 12e20d1 | `sh scripts/vm-test.sh --filter KeuanganCatatTest` → Tests: 18 passed (103 assertions); `sh scripts/vm-test.sh` → Tests: 78 passed (627 assertions), Pint PASS (68 files) | merah dulu: 18 failed (Target class [App\Support\Keuangan] does not exist.)
- Task 3: SELESAI | commit 2a112f4 | `sh scripts/vm-test.sh --filter "KeuanganKoreksiTest|KeuanganCatatTest"` → Tests: 32 passed (203 assertions); `sh scripts/vm-test.sh` → Tests: 92 passed (727 assertions), Pint PASS (69 files) | merah dulu: 14 failed (Call to undefined method App\Support\Keuangan::batalkan()/koreksi()/penyesuaian()/tutupBuku()/bulanBisaDitutup(), Gate batalkan/koreksi false)
- Task 4: SELESAI | commit f3f3f62 | `sh scripts/vm-test.sh --filter KeuanganMasterTest` → Tests: 8 passed (319 assertions); `sh scripts/vm-test.sh` → Tests: 100 passed (1046 assertions), Pint PASS (91 files) | merah dulu: 8 failed (Class "App\Filament\Resources\Dana\DanaResource" not found, Gate Dana/Rekening/Kategori false, Livewire ComponentNotFoundException ListKategori/CreateKategori/ListRekening/CreateDana)
- Task 5: SELESAI | commit 9763a14 | `sh scripts/vm-test.sh --filter TransaksiResourceTest` → Tests: 15 passed (234 assertions); `sh scripts/vm-test.sh` → Tests: 115 passed (1280 assertions), Pint PASS (97 files) | merah dulu: 15 failed (Class "App\Filament\Resources\Transaksi\TransaksiResource" not found, ComponentNotFoundException ListTransaksi, RouteNotFoundException keuangan.bukti)
- R1: SELESAI | commit eaba506 | `sh scripts/vm-test.sh --filter TransaksiResourceTest` → Tests: 18 passed (325 assertions); `sh scripts/vm-test.sh` → Tests: 118 passed (1371 assertions), Pint PASS (97 files) | merah dulu: 3 failed (berkas yatim tertinggal di bukti-transaksi pada catat/koreksi/penyesuaian saat KeuanganException)
- Task 6: SELESAI | commit 8fc7e0c | `sh scripts/vm-test.sh --filter LaporanBulananTest` → Tests: 11 passed (148 assertions); `sh scripts/vm-test.sh` → Tests: 129 passed (1519 assertions), Pint PASS (101 files) | merah dulu: 11 failed (Class "App\Support\LaporanBulanan" not found, Class "App\Filament\Pages\LaporanKeuangan" not found, Route [keuangan.cetak] not defined, Class "App\Filament\Pages\TutupBukuPage" not found)
- Di luar cakupan terlihat: app/Filament/Resources/Transaksi/Tables/TransaksiTable.php:120 memakai CarbonImmutable::createFromFormat('Y-m', ...) tanpa awalan '!' sehingga pada tanggal 31 bulan tertentu bisa melompat ke bulan berikutnya (tidak disentuh)
- Task 7: SELESAI | commit 7500ab1 | `sh scripts/vm-test.sh --filter "KeuanganPublikTest|PublicPagesTest"` → Tests: 9 passed (88 assertions); `sh scripts/vm-test.sh` → Tests: 134 passed (1586 assertions), Pint PASS (102 files) | merah dulu: 5 failed (404 pada /keuangan, RouteNotFoundException Route [keuangan] not defined)
- Task 8: SELESAI | commit ff577bb | `sh scripts/vm-test.sh --filter KeuanganContohSeederTest` → Tests: 5 passed (65 assertions); `sh scripts/vm-test.sh` → Tests: 139 passed (1651 assertions), Pint PASS (104 files) | merah dulu: 5 failed (Target class [Database\Seeders\KeuanganContohSeeder] does not exist.)
- Task 9: SELESAI | commit 59f279d | `sh scripts/vm-test.sh` → Tests: 139 passed (1651 assertions), Pint PASS (104 files)
- R2: SELESAI | commit f1d0cf6 | `sh scripts/vm-test.sh --filter TransaksiResourceTest` → Tests: 19 passed (328 assertions); `sh scripts/vm-test.sh` → Tests: 140 passed (1654 assertions), Pint PASS (104 files) | merah dulu: 1 failed, 18 passed (filter bulan 2026-02 melompat ke Maret saat 2026-03-31)
- R3: SELESAI | commit 232cc29 | `sh scripts/vm-test.sh --filter KeuanganCatatTest` → Tests: 19 passed (108 assertions); `sh scripts/vm-test.sh` → Tests: 141 passed (1659 assertions), Pint PASS (104 files) | merah dulu: 1 failed, 18 passed (Tanggal 2026-02-30 seharusnya ditolak.)
- R4: SELESAI | commit 8d1e898 | `sh scripts/vm-test.sh --filter "TransaksiResourceTest|KeuanganCatatTest"` → Tests: 41 passed (507 assertions); `sh scripts/vm-test.sh` → Tests: 144 passed (1730 assertions), Pint PASS (104 files) | merah dulu: 3 failed, 38 passed (path bukti palsu/di luar folder diterima sebelum validasi; fix 963406e)
- R5: SELESAI | commit a5591d0 | `sh scripts/vm-test.sh --filter "KeuanganCatatTest|KeuanganKoreksiTest"` → Tests: 37 passed (242 assertions); `sh scripts/vm-test.sh` → Tests: 147 passed (1748 assertions), Pint PASS (104 files) | merah dulu: 2 failed, 35 passed (pengeluaran mundur dan pembatalan pemasukan bulan lalu yang membuat akhir bulan minus lolos sebelum validasi akhir bulan; tes 0e1643c)
- R6: SELESAI | commit 85065b0 | `sh scripts/vm-test.sh --filter LaporanBulananTest` → Tests: 12 passed (158 assertions); `sh scripts/vm-test.sh` → Tests: 148 passed (1758 assertions), Pint PASS (104 files) | merah dulu: 1 failed, 11 passed (modal TutupBukuPage menampilkan Oktober 2026 setelah September ditutup; tes a2f9354)

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. -->
- R1 (Penting): `TransaksiForm::buktiField()` memakai `storeFiles(true)` bawaan Filament, sehingga saat `Catat Transaksi`, `Koreksi`, atau `Penyesuaian` mengunggah berkas `bukti` baru lalu `Keuangan` melempar `KeuanganException` dan `$action->halt()` menahan modal tetap terbuka, berkas sudah terlanjur disimpan ke `disk('local')` (`bukti-transaksi/...`) dan state Livewire diganti menjadi string path; ketika pengguna memperbaiki isian dan mengirim ulang modal yang sama, validasi `BaseFileUpload::shouldPreventFilePathTampering()` menolak path tersebut (`tampered_file_path`) karena belum ada di `getOriginalFilePaths()`, dan bila modal ditutup berkas yatim tertinggal di `storage/app/private/bukti-transaksi/` → tahan penyimpanan berkas sampai aksi berhasil (mis. `->storeFiles(false)` pada `buktiField()`, simpan `TemporaryUploadedFile` ke `disk('local')` direktori `bukti-transaksi` dengan nama acak `hashName()` saat eksekusi, hapus berkas yang baru disimpan bila `KeuanganException` dilempar agar `TemporaryUploadedFile` di modal tetap valid untuk dikirim ulang dan tidak meninggalkan berkas yatim, serta pertahankan string path lama pada `Koreksi`). Tambah tes di `TransaksiResourceTest` yang membuktikan `catat` dengan unggahan `bukti` yang gagal `KeuanganException` (`assertActionHalted`) tidak meninggalkan berkas yatim di `bukti-transaksi` dan berhasil saat nominal diperbaiki lalu dikirim ulang dari modal yang sama. Berkas: `app/Filament/Resources/Transaksi/Schemas/TransaksiForm.php`, `app/Filament/Resources/Transaksi/Tables/TransaksiTable.php`, `tests/Feature/TransaksiResourceTest.php`. | status: selesai (65bb3f0, tes eaba506; diperiksa Claude karena reviewer AG berhenti tanpa putusan)
- R2 (Penting): `app/Filament/Resources/Transaksi/Tables/TransaksiTable.php` (filter bulan, ~baris 120) memakai `CarbonImmutable::createFromFormat('Y-m', ...)`; hari diambil dari hari ini, jadi pada tanggal 29–31 filter `2026-02` jatuh ke Maret → pakai format `'!Y-m'` (atau `CarbonImmutable::create($tahun, $bulan, 1)`). Tes `TransaksiResourceTest::test_filter_bulan_benar_di_akhir_bulan` (`Carbon::setTestNow('2026-03-31 10:00')`, Transaksi 2026-02-10 dan 2026-03-05, filter `2026-02` → hanya yang Februari). Berkas: tabel itu + tes. | status: selesai (f1d0cf6)
- R3 (Kecil): `Keuangan::parseDanValidasiTanggal()` memakai `CarbonImmutable::parse` yang longgar (`2026-02-30` jadi 2 Maret, teks bebas diterima) → parse ketat format `Y-m-d` (`createFromFormat('!Y-m-d', ...)` dan hasil `format('Y-m-d')` harus sama dengan input), selain itu `KeuanganException('Tanggal tidak valid.')`. Tes `KeuanganCatatTest::test_tanggal_tidak_valid_ditolak` (`2026-02-30` dan `besok` → pesan itu, tidak ada baris). Berkas: `app/Support/Keuangan.php` + tes. | status: selesai (232cc29)
- R4 (Penting, keamanan): sejak R1 (`storeFiles(false)`), `TransaksiForm::simpanBukti()` menerima string apa pun sebagai path `bukti`, dan perlindungan tampering Filament hanya aktif lewat `preventFilePathTampering()` (default mati). Pengguna Peran keuangan bisa mengubah state Livewire sehingga `bukti` menunjuk berkas lain di disk `local` (bukti Transaksi lain, `livewire-tmp/...`), lalu membukanya lewat `/keuangan/bukti/{id}` → (a) di `TransaksiForm`, string hanya diterima bila sama persis dengan `bukti` Transaksi lama yang sedang dikoreksi (parameter baru `?string $buktiLama = null` pada `ekstrakDataBiasa`/`ekstrakDataPenyesuaian`; Catat dan Penyesuaian memberi null); string lain → `KeuanganException('Berkas bukti tidak valid.')`; (b) di `Keuangan`, `bukti` yang tidak null harus cocok `^bukti-transaksi/[A-Za-z0-9]{1,100}\.(jpg|jpeg|png|pdf)$` (pesan sama). Tes `TransaksiResourceTest::test_path_bukti_palsu_ditolak` (aksi `catat` dengan `bukti` = `'livewire-tmp/x.jpg'` dan `'bukti-transaksi/lain.pdf'` → tidak ada Transaksi tersimpan) dan `test_koreksi_mempertahankan_bukti_lama`; `KeuanganCatatTest::test_path_bukti_di_luar_folder_ditolak`. Berkas: `TransaksiForm.php`, `TransaksiTable.php`, `ListTransaksi.php`, `app/Support/Keuangan.php`, kedua tes. | status: selesai (8d1e898)
- R5 (Penting): saldo hanya dicek terhadap total saat ini, sehingga Transaksi bertanggal mundur bisa membuat saldo akhir bulan lampau minus (Oktober dan November terbuka, pemasukan 20 Nov 500.000, lalu pengeluaran 10 Okt 300.000 → lolos; laporan Oktober saldo akhir −300.000). Keputusan grilling: saldo tidak pernah minus → untuk setiap pasangan Dana × Rekening yang terlibat, sesudah baris ditulis (masih di dalam transaksi DB yang sama), saldo pada **akhir setiap bulan** dari bulan `tanggal` operasi (untuk Pembatalan: bulan Transaksi yang dibatalkan; untuk Koreksi: bulan terawal dari lama dan pengganti) sampai bulan berjalan harus ≥ 0, selain saldo saat ini. Pelanggaran → `KeuanganException('Saldo <Dana> di <Rekening> akan minus pada akhir <Nama Bulan Tahun>.')`. Query tetap portabel MariaDB (kelompok per tanggal lalu dijumlah berjalan di PHP boleh). Tes `KeuanganCatatTest::test_pengeluaran_mundur_yang_membuat_bulan_lalu_minus_ditolak` (skenario di atas → pesan berisi `Oktober 2026`, tidak ada baris), `test_pengeluaran_mundur_yang_tertutup_pemasukan_sebelumnya_lolos` (pemasukan 5 Okt 500.000, pengeluaran 10 Okt 300.000 → lolos), `KeuanganKoreksiTest::test_batal_pemasukan_bulan_lalu_yang_membuat_akhir_bulan_minus_ditolak`. Semua tes lama tetap lulus. Berkas: `app/Support/Keuangan.php` + kedua tes. | status: selesai (a5591d0)
- R6 (Kecil): `TutupBukuPage` membaca ulang `periodeBisaDitutup` saat aksi dijalankan, sehingga bila dua Bendahara membuka halaman bersamaan, konfirmasi kedua bisa menutup bulan berikutnya yang tidak tertulis di modalnya → aksi memakai periode yang ditampilkan di modal (disimpan saat render/mount sebagai tahun+bulan); bila `Keuangan::tutupBuku` menolak karena periode sudah berubah, tampilkan pesannya sebagai notifikasi galat. Tes `LaporanBulananTest::test_tutup_buku_memakai_periode_di_modal` (halaman dimuat saat September bisa ditutup, September lalu ditutup lewat `Keuangan` langsung, aksi halaman dijalankan → Oktober **tidak** ditutup, ada notifikasi galat). Berkas: `app/Filament/Pages/TutupBukuPage.php` + tes. | status: selesai (85065b0)

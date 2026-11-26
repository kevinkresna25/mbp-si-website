# Tahap 5: Penyederhanaan panel — rencana

- **Branch:** `tahap-5-penyederhanaan` (dibuat Claude dari `main` `1d523e4`)
- **Status:** selesai (head `a0360cf`, VM: 614 lulus, 7623 asersi, Pint 240 berkas); R1–R5 selesai
- **Keputusan sumber:** grilling 2026-11-26 dengan pemilik (ringkasan di bawah), `CONTEXT.md` (bagian Keuangan dan
  Donasi, sudah diperbarui di commit rencana ini). Inventaris, Mustahik, dan modul Zakat **ditunda** (keputusan pemilik).

## Konteks untuk AG

Pemilik mencoba panel dan bingung: nomor rekening diisi di dua tempat (Rekening dan Kanal Donasi), ada 16 Kategori
bawaan, tombol Hapus muncul di sebagian baris tanpa alasan, tombol aksi tabel tersembunyi di luar layar, dan di HP
nominal Transaksi tidak terlihat. Tahap ini tidak menambah fitur; tujuannya panel yang bisa dipakai pengurus awam.
Bendahara yang menentukan kebutuhan masjid, jadi data bawaan dibuat seminimal mungkin.

Baca dulu: `CONTEXT.md`, `app/Models/{Rekening,KanalDonasi,Kategori}.php`, `app/Filament/Resources/{Rekening,KanalDonasi,
Kategori,Dana,Kampanye,Transaksi,KonfirmasiDonasi}/`, `app/Policies/{Dana,Rekening,Kategori,KanalDonasi,Transaksi}Policy.php`,
`app/Support/Donasi.php` (`terima`), `app/Support/Keuangan.php` (`saldoDana`), `resources/views/pages/⚡donasi.blade.php`,
`resources/views/keuangan/laporan.blade.php`, `app/Filament/Widgets/WilayahJamaah.php`,
`app/Providers/Filament/PengurusPanelProvider.php`, `database/migrations/2026_11_24_000002_isi_keuangan_bawaan.php`,
`database/migrations/2026_11_25_000004_ubah_alamat_jamaah.php` + `tests/Feature/MigrasiAlamatJamaahTest.php` (pola migrasi data
dan tesnya), `database/seeders/{KeuanganContohSeeder,DonasiContohSeeder}.php`.

Aturan:

- **Satu perintah shell per panggilan alat**, tanpa `;`, `&&`, atau `|` (kecuali di dalam string `ssh vmtest`). Mulai
  dengan `git branch --show-current`, lalu `git status` di panggilan terpisah. `git branch -a` tidak diizinkan. Satu perintah
  yang ditolak menghentikan seluruh run.
- Commit conventional commits tanpa atribusi AI; tanpa push. Tes ditulis dulu, gagal, lalu lulus, di VM.
- Tanpa paket Composer/npm baru.
- Teks pengguna bahasa Indonesia, istilah persis `CONTEXT.md`. Teks yang ditulis di rencana ini dipakai persis.
- Panel = Filament 5 (`/filamentphp/filament/v5.1.1` di context7, dipanggil langsung sebagai alat MCP; jangan membaca berkas
  di `~/.gemini/antigravity-cli/`). Fitur Filament yang dipakai tahap ini: `->authorizationTooltip()` pada action,
  `->toggleable(isToggledHiddenByDefault: true)`, `->visibleFrom('md')`, `ActionGroup`, `$table->reorderable('urutan')`,
  query `?action=<nama>` untuk membuka action saat halaman dimuat.
- Query jalan di MariaDB 11.8. Otorisasi lewat policy dan `Gate`, bukan hanya `visible()`.
- Migrasi data: tidak menghapus baris yang dipakai Transaksi atau Konfirmasi Donasi. `down()` harus bisa dijalankan.
- Tes: PHPUnit, `RefreshDatabase`, Filament lewat `Livewire::actingAs(...)->test(...)`; zona `Asia/Jakarta`. Tanpa nama, nomor,
  atau email orang asli. Tes lama boleh diubah hanya bila ekspektasinya bertentangan dengan rencana ini.
- Tampilan panel memakai komponen Filament bawaan; tanpa CSS baru kecuali di `resources/views/keuangan/laporan.blade.php`.
  `modern-web-guidance` **dilewati** (review UI oleh Claude).
- Hanya berkas yang disebut task (dan tes yang rusak karena perubahan task itu) yang diubah; temuan lain ditulis di log.

## Keputusan grilling (ringkas)

| Hal | Keputusan |
|---|---|
| Tahap 5 lama | Inventaris, Mustahik, modul Zakat ditunda. Uang zakat tetap dicatat sebagai Transaksi ke Dana Zakat Fitrah/Mal. |
| Nomor rekening | Hanya di Rekening (bank, nomor, atas nama). Kanal Donasi = Nama, Dana, Rekening, QRIS opsional, Aktif. |
| Kategori bawaan | Hanya **Pemasukan Umum** dan **Pengeluaran Umum**; sisanya dibuat Bendahara. |
| Kategori di Kanal | "Kategori bawaan" dihapus; Kategori dipilih saat Terima Konfirmasi Donasi, isian awal Pemasukan Umum. |
| Tidak bisa dihapus | Aturan tetap; tombol Hapus tampil nonaktif dengan alasan (Dana, Rekening, Kategori, Kanal Donasi). |
| Tombol Transaksi | Tiap tombol diberi satu kalimat penjelasan; Saldo Awal hilang sesudah Tutup Buku pertama. |
| Urutan | Isian Urutan diganti seret-geser di tabel Kanal Donasi dan Kampanye. |
| Tabel | Di HP tanpa geser ke samping; tombol aksi selalu terlihat; kolom jarang dilihat disembunyikan. Jenis = Masuk/Keluar/…, satu kolom Nominal berwarna. |
| Dasbor | Tugas Bendahara (Konfirmasi menunggu, saldo per Dana) + pintasan menu sesuai Peran. |
| Laporan | Dana tanpa saldo dan tanpa transaksi bulan itu cukup satu baris. |
| Isian pilihan | Teks kosong "Pilih <nama isian>", bukan "Pilih salah satu opsi". |

## Task

### Task 1: Info bank pindah ke Rekening, Kanal Donasi diringkas

- **Tujuan:** nomor rekening hanya diisi sekali, di Rekening.
- **Berkas:** `database/migrations/2026_11_26_000008_pindah_info_bank_ke_rekening.php` (baru), `app/Models/{Rekening,KanalDonasi}.php`,
  `app/Filament/Resources/Rekening/{Schemas/RekeningForm.php,Tables/RekeningTable.php}`,
  `app/Filament/Resources/KanalDonasi/{Schemas/KanalDonasiForm.php,Tables/KanalDonasiTable.php}`,
  `app/Filament/Resources/KonfirmasiDonasi/Tables/KonfirmasiDonasiTable.php` (hapus `kanal.kategori` dan `kategoriDefaultKanal`;
  isian awal Kategori sementara kosong, diisi di Task 2), `resources/views/pages/⚡donasi.blade.php`,
  `database/seeders/DonasiContohSeeder.php`, `tests/Feature/MigrasiInfoBankTest.php` (baru), tes Donasi yang rusak.
- **Langkah:**
  1. Tes `MigrasiInfoBankTest` (pola `MigrasiAlamatJamaahTest`: jalankan migrasi sampai 000007, isi data, jalankan 000008):
     - `test_info_bank_kanal_disalin_ke_rekening`: Rekening bank `nomor` null + Kanal dengan `bank` "BSI", `nomor_rekening`
       "7123 456 789", `atas_nama` "Masjid Contoh" → sesudah migrasi Rekening `bank`/`nomor`/`atas_nama` bernilai sama.
     - `test_kanal_pertama_menang`: dua Kanal ke Rekening yang sama dengan nomor berbeda → Rekening memakai Kanal dengan id terkecil
       yang nomornya terisi.
     - `test_kolom_kanal_lama_dihapus`: `kanal_donasi` tidak punya kolom `bank`, `nomor_rekening`, `atas_nama`, `kategori_id`;
       `rekening` punya `bank`, `atas_nama`.
     - `test_down_mengembalikan_kolom`: rollback satu langkah → kolom Kanal kembali (nullable) dan terisi dari Rekening.
     Tes di `DonasiMasterTest`/`DonasiPublikTest`:
     - `test_kanal_cukup_nama_dana_rekening`: form Kanal Donasi tidak punya isian `bank`, `nomor_rekening`, `atas_nama`, `kategori_id`,
       `urutan`; simpan dengan Nama, Dana, Rekening (bernomor), tanpa QRIS → berhasil.
     - `test_kanal_tanpa_nomor_dan_qris_ditolak`: Rekening tanpa nomor + tanpa QRIS → galat
       "Rekening ini belum punya nomor. Isi nomornya di menu Rekening, atau unggah QRIS."
     - `test_nomor_rekening_hanya_angka_dan_spasi`: form Rekening jenis Bank, nomor "12-34" → galat
       "Nomor rekening hanya boleh berisi angka dan spasi."
     - `test_halaman_donasi_memakai_nomor_rekening`: halaman `/donasi` menampilkan bank, nomor, dan "a.n. <atas nama>" dari Rekening
       milik Kanal.
     Jalankan di VM; harus GAGAL.
  2. Migrasi 000008 `up()`: tambah `rekening.bank` dan `rekening.atas_nama` (string nullable); untuk tiap Rekening, ambil Kanal dengan
     id terkecil yang `nomor_rekening` terisi, lalu isi `bank`, `nomor`, `atas_nama` Rekening dari Kanal itu (nilai Kanal menang;
     kolom Kanal yang kosong tidak menimpa); lepas FK lalu hapus `kanal_donasi.kategori_id`, hapus `bank`, `nomor_rekening`,
     `atas_nama`. `down()`: tambah kembali keempat kolom nullable (`kategori_id` FK ke `kategori`, `nullOnDelete`), salin dari Rekening,
     hapus `rekening.bank`/`atas_nama`.
  3. Model: `Rekening` fillable + `bank`, `atas_nama`; `KanalDonasi` fillable tanpa empat kolom itu dan tanpa relasi `kategori()`.
  4. `RekeningForm`: label isian `nomor` menjadi "Nomor rekening"; tambah "Bank" dan "Atas nama"; ketiganya hanya tampil bila Jenis
     = Bank; aturan angka-dan-spasi pindah dari Kanal ke sini. `RekeningTable`: tampilkan Bank dan Nomor rekening.
  5. `KanalDonasiForm`: Nama, Dana, Rekening (label opsi "<nama> — <bank> <nomor>", bagian kosong dilewati), QRIS, Aktif. Teks bantuan
     Rekening: "Nomor rekening yang tampil di halaman Donasi diambil dari sini." Galat langkah 1 dipasang di Rekening. Isian Urutan
     dihapus (Task 5 menggantinya).
  6. `⚡donasi.blade.php`: muat `rekening` bersama `dana`; semua tampilan bank/nomor/atas nama dan label salin membaca
     `$kanal->rekening`. `DonasiContohSeeder`: info bank contoh diisi ke Rekening "BSI (contoh)" (hanya bila kosong), bukan ke Kanal.
  7. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** tes langkah 1 lulus; `grep -rn "nomor_rekening\|kategoriDefaultKanal\|kanal.kategori" app resources database/seeders`
  hanya menemukan migrasi.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "MigrasiInfoBank|Donasi"`
- **Di luar cakupan:** halaman konfirmasi donasi publik (tidak menampilkan nomor), Kampanye.

### Task 2: Kategori bawaan tinggal dua

- **Tujuan:** Bendahara mulai dari Pemasukan Umum dan Pengeluaran Umum.
- **Berkas:** `database/migrations/2026_11_24_000002_isi_keuangan_bawaan.php` (ubah daftar kategori),
  `database/migrations/2026_11_26_000009_sederhanakan_kategori_bawaan.php` (baru), `database/seeders/KeuanganContohSeeder.php`,
  `app/Filament/Resources/KonfirmasiDonasi/Tables/KonfirmasiDonasiTable.php`, `tests/TestCase.php`,
  `tests/Feature/MigrasiKategoriBawaanTest.php` (baru), tes yang memakai nama kategori lama.
- **Langkah:**
  1. Tes:
     - `MigrasiKategoriBawaanTest::test_basis_data_baru_hanya_dua_kategori`: sesudah semua migrasi, `kategori` berisi tepat
       "Pemasukan Umum" (pemasukan) dan "Pengeluaran Umum" (pengeluaran).
     - `test_kategori_lama_yang_tidak_dipakai_dihapus`: jalankan sampai 000008, sisipkan 16 nama lama (daftar di bawah) dan satu Transaksi
       memakai "Infaq Kotak Jumat", jalankan 000009 → "Infaq Kotak Jumat" tetap ada (aktif), 15 nama lain hilang, dua kategori Umum ada.
     - `test_kategori_umum_tidak_digandakan`: bila "Pemasukan Umum" sudah ada, 000009 tidak menambah baris kedua.
     - `KonfirmasiDonasiResourceTest::test_terima_isian_awal_pemasukan_umum`: form Terima terisi Kategori "Pemasukan Umum"; bila
       kategori itu nonaktif, isiannya kosong.
     Jalankan di VM; harus GAGAL.
  2. 000002: daftar kategori menjadi `Pemasukan Umum` (pemasukan) dan `Pengeluaran Umum` (pengeluaran); `down()` menyesuaikan.
  3. 000009 `up()`: sisipkan dua kategori Umum bila belum ada (cocokkan nama + jenis); hapus kategori bernama lama yang tidak dipakai
     Transaksi mana pun. Nama lama: Infaq Kotak Jumat, Infaq Kotak Harian, Infaq Transfer, Zakat Fitrah, Zakat Mal,
     Pemasukan Lain-lain (pemasukan); Listrik dan Air, Honor Imam dan Khatib, Honor Marbot, Kebersihan dan Perawatan, Kegiatan Dakwah,
     Konsumsi, ATK dan Administrasi, Penyaluran Zakat, Pembangunan dan Renovasi, Pengeluaran Lain-lain (pengeluaran). `down()`: kosong
     (penghapusan tidak dikembalikan), dengan komentar satu baris.
  4. `KeuanganContohSeeder`: kategori yang dipakainya dibuat dengan `firstOrCreate` (nama + jenis), bukan dicari.
  5. Terima Konfirmasi Donasi: isian awal Kategori = id "Pemasukan Umum" bila aktif, selain itu kosong.
  6. `tests/TestCase.php`: `protected function kategori(string $nama, JenisKategori $jenis = JenisKategori::Pemasukan): Kategori`
     (`firstOrCreate`, aktif). Tes lama yang mencari kategori bawaan lama diubah memakai helper ini; ekspektasi lain tidak diubah.
  7. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** tes langkah 1 lulus; `sh scripts/vm-test.sh` (suite penuh) 0 failed.
- **Verifikasi (VM):** `sh scripts/vm-test.sh`
- **Di luar cakupan:** Dana bawaan (tetap empat), Kategori yang dipakai data contoh (tetap aktif).

### Task 3: Tombol Hapus yang terkunci menjelaskan dirinya

- **Tujuan:** pengurus tahu kenapa baris tidak bisa dihapus.
- **Berkas:** `app/Policies/{Dana,Rekening,Kategori,KanalDonasi}Policy.php`, tabel dan halaman Edit keempat resource itu, tes
  `KeuanganMasterTest`, `DonasiMasterTest`.
- **Langkah:**
  1. Tes, per resource: Bendahara melihat action Hapus pada baris yang dipakai dalam keadaan **nonaktif** (`assertTableActionVisible` +
     `assertTableActionDisabled`), pada baris yang belum dipakai aktif; pengguna tanpa Peran Bendahara tidak melihatnya. Policy
     `delete` untuk baris dipakai mengembalikan `Response` dengan pesan persis:
     - Dana, Rekening, Kategori: "Sudah dipakai di Transaksi. Nonaktifkan lewat Ubah."
     - Kanal Donasi: "Sudah dipakai di Konfirmasi Donasi. Nonaktifkan lewat Ubah."
     Jalankan di VM; harus GAGAL.
  2. Policy `delete`: bukan Bendahara → `false` (tetap tersembunyi); Bendahara + dipakai → `Response::deny(<pesan>)`; selain itu
     `true`. `DeleteAction` di tabel dan halaman Edit memakai `->authorizationTooltip()`.
  3. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** tes langkah 1 lulus; pemanggil `Gate::allows('delete', ...)` yang ada tetap lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "KeuanganMaster|DonasiMaster"`

### Task 4: Tabel Transaksi dan Konfirmasi Donasi muat di HP

- **Tujuan:** nominal dan tombol aksi terlihat tanpa menggeser tabel.
- **Berkas:** `app/Filament/Resources/Transaksi/{Tables/TransaksiTable.php,Pages/ListTransaksi.php}`, `app/Policies/TransaksiPolicy.php`,
  `app/Filament/Resources/KonfirmasiDonasi/Tables/KonfirmasiDonasiTable.php`, `app/Providers/AppServiceProvider.php`,
  `tests/Feature/{TransaksiResourceTest,KonfirmasiDonasiResourceTest}.php`.
- **Langkah:**
  1. Tes:
     - `test_kolom_jenis_menampilkan_arah`: Transaksi biasa masuk tampil "Masuk", keluar "Keluar"; Transfer, Pindah Dana, Saldo Awal,
       Penyesuaian tampil dengan labelnya.
     - `test_satu_kolom_nominal`: kolom `nominal` ada, kolom `masuk`/`keluar` tidak; masuk tampil "+Rp1.000" warna `success`, keluar
       "−Rp1.000" (tanda minus U+2212) warna `danger`.
     - `test_saldo_awal_hilang_sesudah_tutup_buku_pertama`: Bendahara melihat action Saldo Awal; sesudah satu Tutup Buku, tidak
       melihatnya, dan `Keuangan::saldoAwal` menolak dengan `AuthorizationException`.
     - `test_penjelasan_tombol`: `modalDescription` tiap action sama persis dengan teks di bawah.
     - `test_isian_pilihan_menyebut_namanya`: Select "Dana" di form Catat Transaksi punya placeholder "Pilih dana".
     Jalankan di VM; harus GAGAL.
  2. `TransaksiTable`:
     - Jenis: `Biasa` → label dari `arah` ("Masuk"/"Keluar"), jenis lain → label enumnya.
     - Kolom `masuk` dan `keluar` diganti satu kolom `nominal` (`+`/`−` + `Rupiah::format`, warna `success`/`danger`, rata kanan).
     - Tanggal memakai `->description(<nama kategori, atau "—">)` agar Kategori terbaca di HP; kolom Kategori, Dana, Keterangan
       `->visibleFrom('md')`; Rekening dan Pembuat `->toggleable(isToggledHiddenByDefault: true)`.
     - Koreksi, Batalkan, Penyesuaian dibungkus satu `ActionGroup`; Bukti tetap di luar.
  3. Teks `modalDescription` (persis):
     - Catat Transaksi: "Uang masuk atau keluar sehari-hari, misalnya infaq Jumat atau bayar listrik."
     - Transfer: "Memindahkan uang antar-Rekening dalam Dana yang sama, misalnya setor kas tunai ke bank. Bukan pemasukan atau pengeluaran."
     - Pindah Dana: "Mengalihkan uang dari satu Dana ke Dana lain tanpa memindahkan uangnya, misalnya Operasional menalangi Pembangunan."
     - Saldo Awal: "Saldo tiap Dana dan Rekening pada hari mulai memakai website. Tombol ini hilang sesudah Tutup Buku pertama."
     - Koreksi: "Membatalkan Transaksi ini dan langsung mencatat penggantinya yang benar. Hanya untuk bulan yang belum Tutup Buku."
     - Batalkan: teks yang sudah ada dipertahankan.
     - Penyesuaian: "Membetulkan kesalahan dari bulan yang sudah Tutup Buku. Dicatat di bulan berjalan."
  4. `TransaksiPolicy::saldoAwal`: syarat Peran yang ada **dan** `TutupBuku::query()->doesntExist()`.
  5. `KonfirmasiDonasiTable`: Pengirim memakai `->description(<nomor WA>)` (sudah ada, pertahankan); Tanggal transfer dan Catatan
     `->visibleFrom('md')`, Catatan `->limit(40)`; Terima tetap tombol sendiri; Lihat Bukti, Cocokkan, Tolak dalam satu `ActionGroup`.
  6. `AppServiceProvider::boot`: `Select::configureUsing(fn (Select $select) => $select->placeholder(fn (Select $s): string =>
     'Pilih '.Str::lower((string) $s->getLabel())))`.
  7. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** tes langkah 1 lulus; tes resource Transaksi dan Konfirmasi lama tetap lulus (nama action tidak berubah).
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "TransaksiResource|KonfirmasiDonasiResource"`
- **Di luar cakupan:** halaman publik `/keuangan`, form Catat Transaksi selain placeholder.

### Task 5: Urutan diatur dengan seret-geser

- **Tujuan:** Kanal Donasi dan Kampanye diurutkan tanpa mengetik angka.
- **Berkas:** `app/Filament/Resources/{KanalDonasi,Kampanye}/{Schemas,Tables}/*.php`, tes `DonasiMasterTest`.
- **Langkah:**
  1. Tes: form Kampanye tidak punya isian `urutan`; tabel Kanal Donasi dan Kampanye `isReorderable()`; data baru tersimpan dengan
     `urutan` = urutan terbesar + 1 (pertama = 1). Jalankan di VM; harus GAGAL.
  2. Hapus isian Urutan dari `KampanyeForm`; kedua tabel `->reorderable('urutan')` dan `->defaultSort('urutan')`; di event `creating`
     kedua model, bila `urutan` masih 0 atau null, isi `max('urutan') + 1` (urutan yang diisi seeder tidak diubah). Kolom Urutan di tabel dihapus.
  3. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** tes langkah 1 lulus; urutan di halaman `/donasi` tetap mengikuti `urutan` lalu `id`.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DonasiMaster|DonasiPublik"`

### Task 6: Dasbor berisi tugas dan pintasan

- **Tujuan:** pengurus langsung tahu yang perlu dikerjakan.
- **Berkas:** `app/Filament/Widgets/TugasBendahara.php` (baru, `StatsOverviewWidget`), `app/Filament/Widgets/Pintasan.php` (baru) +
  `resources/views/filament/widgets/pintasan.blade.php` (baru), `tests/Feature/DasborTest.php` (baru).
- **Langkah:**
  1. Tes `DasborTest`:
     - `test_bendahara_melihat_tugas`: dengan 2 Konfirmasi menunggu, widget menampilkan Stat "Konfirmasi Donasi menunggu" bernilai "2"
       bertaut ke daftar Konfirmasi Donasi, dan satu Stat "Saldo <nama Dana>" per Dana aktif berisi `Rupiah::format(saldoDana)`.
     - `test_tanpa_peran_bendahara_tidak_melihat_tugas`: `TugasBendahara::canView()` false.
     - `test_pintasan_sesuai_peran`: Bendahara melihat "Catat Transaksi" (URL daftar Transaksi + `?action=catat`); Sekretariat melihat
       "Tambah Kegiatan" dan "Tulis Kabar" tetapi tidak "Catat Transaksi"; pengguna tanpa satu pun pintasan tidak melihat widget.
     Jalankan di VM; harus GAGAL.
  2. `TugasBendahara`: `canView` = `Gate::allows('verifikasi', KonfirmasiDonasi::class)`; tanpa polling; urutan sesudah widget akun.
  3. `Pintasan`: daftar tetap, tiap butir tampil bila izinnya lolos: "Catat Transaksi" (`Gate catat Transaksi`), "Periksa Konfirmasi
     Donasi" (`verifikasi`), "Tambah Kegiatan" (`KegiatanResource::canCreate()`), "Tulis Kabar" (`KabarResource::canCreate()`),
     "Baca Pesan Kontak" (`PesanKontakResource::canViewAny()`), "Data Jamaah" (`JamaahResource::canViewAny()`). Tampilan: deretan
     tautan berbentuk tombol Filament (`<x-filament::button tag="a">`), membungkus di lebar 320 px.
  4. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** tes langkah 1 lulus; widget `WilayahJamaah` tetap tampil untuk Data Jamaah.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "Dasbor|WilayahJamaah|PanelAccess"`

### Task 7: Laporan meringkas Dana yang kosong

- **Tujuan:** laporan tidak dipenuhi kotak Rp0.
- **Berkas:** `resources/views/keuangan/laporan.blade.php`, `tests/Feature/LaporanBulananTest.php`.
- **Langkah:**
  1. Tes `test_dana_kosong_satu_baris`: Dana dengan saldo awal bulan, saldo peralihan, total pemasukan, total pengeluaran, pindah dana
     masuk/keluar, dan saldo akhir semuanya 0 tampil sebagai satu paragraf "<nama Dana>: tidak ada transaksi bulan ini." tanpa tabel;
     Dana lain tetap bertabel. Berlaku di halaman panel dan versi cetak. Jalankan di VM; harus GAGAL.
  2. Implementasi di view bersama (satu kondisi `@if`), gaya memakai kelas yang sudah ada (`laporan-nihil`).
  3. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** tes langkah 1 lulus; tes laporan lama tetap lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "LaporanBulanan|KeuanganPublik"`

### Task 8: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh) dan lint Pint lewat skrip yang sama (skill vm-test).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed/skipped dicatat di log.

## Hasil

Merge lokal ke `main` (`4646369`, fast-forward; suite VM `a0360cf`: 614 lulus, 7623 asersi, Pint 240 berkas; sesudahnya hanya
dokumen). Deploy uji 2026-11-26 dengan migrasi `000008`–`000009`: info bank Kanal contoh pindah ke Rekening "BSI (contoh)",
kategori tinggal 2 Umum + 9 lama yang dipakai data contoh, `/donasi` membaca nomor dari Rekening, semua rute publik 200, log
tanpa galat. Review keamanan tanpa temuan tinggi/sedang. Belum dicoba: tampilan panel di peramban sungguhan (HP dan laptop).
Catatan kecil: `/donasi/qris/{kanal}` masih menyajikan QRIS bila Rekening-nya nonaktif (hanya lewat URL langsung); Kanal yang
hanya punya bank/atas nama tanpa nomor tidak tersalin oleh migrasi 000008 (tidak ada di data uji).

## Butuh pemilik

- Sesudah deploy uji: coba panel di HP (Transaksi, Konfirmasi Donasi, Dasbor, form Rekening dan Kanal Donasi).

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->

- Task 1: SELESAI | commit 353f30f | `sh scripts/vm-test.sh --filter "MigrasiInfoBank|Donasi"` → Tests: 77 passed (1108 assertions) | merah dulu (61 failed, 16 passed); grep app resources database/seeders bersih; suite penuh 594 passed + Pint bersih
- Task 2: SELESAI | commit 06d57df | `sh scripts/vm-test.sh` → Tests: 598 passed (7058 assertions), Pint PASS (237 files) | merah dulu (7 failed, 14 passed di MigrasiKategoriBawaan|KonfirmasiDonasiResource|KeuanganSkema); hijau terfilter 21 passed (286 assertions)
- Task 3: SELESAI | commit a52e2cc | `sh scripts/vm-test.sh --filter "KeuanganMaster|DonasiMaster"` → Tests: 21 passed (852 assertions) | merah dulu (5 failed, 16 passed); suite penuh 599 passed (7207 assertions), Pint PASS (237 files)
- Task 4: SELESAI | commit db9e71b | `sh scripts/vm-test.sh --filter "TransaksiResource|KonfirmasiDonasiResource"` → Tests: 39 passed (690 assertions) | merah dulu (6 failed, 33 passed di 833a941); impl 7c8059f; suite penuh 605 passed (7312 assertions), Pint PASS (237 files)
- Task 5: SELESAI | commit d9678b4 | `sh scripts/vm-test.sh --filter "DonasiMaster|DonasiPublik"` → Tests: 28 passed (667 assertions) | merah dulu (2 failed, 26 passed di be053f6); suite penuh 607 passed (7362 assertions), Pint PASS (237 files)
- Di luar cakupan terlihat: app/Policies/KanalDonasiPolicy.php:10-49 dan app/Policies/KampanyePolicy.php:9-40 belum mendefinisikan method reorder() (tidak disentuh)
- R1: SELESAI | commit 50f4a99 | `sh scripts/vm-test.sh --filter "DonasiMaster|DonasiPublik"` → Tests: 29 passed (697 assertions) | merah dulu (1 failed, 14 passed di DonasiMasterTest, commit 4e92915); suite penuh 608 passed (7392 assertions), Pint PASS (237 files)
- Task 6: SELESAI | commit b123949 | `sh scripts/vm-test.sh --filter "Dasbor|WilayahJamaah|PanelAccess"` → Tests: 17 passed (289 assertions) | merah dulu (3 failed di DasborTest, commit a80e032); impl 2207ff1; suite penuh 611 passed (7494 assertions), Pint PASS (240 files)
- Task 7: SELESAI | commit 04a3875 | `sh scripts/vm-test.sh --filter "LaporanBulanan|KeuanganPublik"` → Tests: 19 passed (254 assertions) | merah dulu (1 failed, 18 passed di d813ae6); suite penuh 612 passed (7516 assertions), Pint PASS (240 files)
- Task 8: SELESAI | commit 528a248 | `sh scripts/vm-test.sh` → Tests: 612 passed (7516 assertions), 0 skipped, 0 failed (86.30s); Pint PASS (240 files) | suite penuh dan lint Pint bersih di VM
- R2: SELESAI | commit a862b80 | `sh scripts/vm-test.sh --filter TransaksiResourceTest` → Tests: 26 passed (464 assertions) | merah dulu (1 failed, 25 passed di TransaksiResourceTest, commit 197801d); suite penuh 612 passed (7515 assertions), Pint PASS (240 files)
- R3: SELESAI | commit 4ac8d70 | `sh scripts/vm-test.sh --filter KeuanganMasterTest` → Tests: 9 passed (489 assertions) | merah dulu (1 failed, 8 passed di KeuanganMasterTest, commit 546aa58); suite penuh 612 passed (7559 assertions), Pint PASS (240 files)
- R4: SELESAI | commit 3f42f96 | `sh scripts/vm-test.sh --filter Donasi` → Tests: 80 passed (1239 assertions) | merah dulu (2 failed, 78 passed di DonasiKonfirmasiTest dan DonasiPublikTest, commit 9b95e37); suite penuh 614 passed (7585 assertions), Pint PASS (240 files)
- Di luar cakupan terlihat: app/Http/Controllers/DonasiController.php:16 qris() hanya memeriksa $kanal->aktif tanpa memeriksa Rekening aktif (tidak disentuh)
- R5: SELESAI | commit 65c4820 | `sh scripts/vm-test.sh --filter 'KeuanganMaster|DonasiMaster'` → Tests: 24 passed (1014 assertions) | tanpa perubahan policy/action karena `callTableAction(DeleteAction::class, ...)` dan `callAction(DeleteAction::class)` sudah tertahan oleh `isDisabled()`/`isAuthorized()` tanpa menghapus baris; suite penuh 614 passed (7623 assertions), Pint PASS (240 files)

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: selesai (50f4a99)|selesai (<sha7>) -->

- R1 (Penting): `KanalDonasiTable` (`app/Filament/Resources/KanalDonasi/Tables/KanalDonasiTable.php:19`) dan `KampanyeTable` (`app/Filament/Resources/Kampanye/Tables/KampanyeTable.php:20`) mengaktifkan `->reorderable('urutan')`, tetapi `KanalDonasiPolicy` (`app/Policies/KanalDonasiPolicy.php:10-49`) dan `KampanyePolicy` (`app/Policies/KampanyePolicy.php:9-40`) belum memiliki method `reorder(User $user): bool`. Karena panel tidak memakai `strictAuthorization()`, helper Filament `get_authorization_response('reorder', ...)` meloloskan aksi `reorder` secara bawaan untuk siapa pun yang boleh melihat tabel (`StafKeuangan` dan `Pimpinan`), sehingga mereka melihat kontrol urut ulang dan dapat memanggil `reorderTable` untuk mengubah kolom `urutan` di basis data (melanggar batasan lihat-saja serta aturan "Otorisasi lewat policy dan Gate, bukan hanya visible()"). → Tambahkan `public function reorder(User $user): bool` yang mengembalikan `$user->hasRole(Role::Bendahara)` di `app/Policies/KanalDonasiPolicy.php` dan `app/Policies/KampanyePolicy.php`; perbarui `tests/Feature/DonasiMasterTest.php` (`test_staf_dan_pimpinan_hanya_melihat` atau tes khusus) untuk membuktikan `Gate` `reorder` ditolak, `$table->isReorderable()` bernilai `false` untuk `StafKeuangan` dan `Pimpinan` (serta `true` untuk `Bendahara`), dan pemanggilan `reorderTable` oleh `StafKeuangan`/`Pimpinan` tidak mengubah `urutan` di basis data. | status: terbuka
- R2 (Kecil, Claude): di laptop nama Kategori tampil dua kali di tabel Transaksi (deskripsi di bawah Tanggal + kolom Kategori). → Hapus kolom `kategori.nama` dari `TransaksiTable`; deskripsi di bawah Tanggal sudah cukup di semua lebar. Sesuaikan tes yang memeriksa kolom itu. | status: selesai (a862b80)
- R3 (Kecil, Claude): tombol Hapus Dana bawaan (Operasional, Pembangunan, Zakat Fitrah, Zakat Mal) masih hilang tanpa alasan, padahal keputusan grilling "tombol Hapus tampil nonaktif dengan alasan". → `DanaPolicy::delete`: Bendahara + `isBawaan()` → `Response::deny('Dana bawaan tidak bisa dihapus.')` (dicek sebelum "dipakai"); bukan Bendahara tetap `false`. Tes: Bendahara melihat Hapus nonaktif pada Dana bawaan; Dana buatan sendiri yang belum dipakai tetap aktif. | status: selesai (4ac8d70)
- R4 (Kecil, review keamanan): Kanal yang Rekeningnya dinonaktifkan tetap tampil di `/donasi` dan di pilihan `/donasi/konfirmasi`, jadi donatur bisa mentransfer ke rekening yang sudah ditutup. → Kedua daftar Kanal publik hanya memuat Kanal aktif yang Rekeningnya aktif (`whereHas('rekening', aktif)`); `Donasi::kirim` menolak Kanal yang Rekeningnya nonaktif dengan pesan yang sama seperti Kanal nonaktif. Tes: Rekening dinonaktifkan → Kanal tidak tampil di kedua halaman dan kiriman ditolak. | status: selesai (3f42f96)
- R5 (Kecil, review keamanan): belum ada tes bahwa Hapus yang nonaktif tidak bisa dipanggil langsung lewat Livewire. → Untuk Dana, Rekening, Kategori, Kanal Donasi yang dipakai: `callTableAction(DeleteAction::class, $record)` sebagai Bendahara tidak menghapus baris (`assertModelExists`). Bila ternyata terhapus, perbaiki di policy/action, bukan di tes. | status: selesai (65c4820)

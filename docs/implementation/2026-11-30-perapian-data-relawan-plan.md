# Perapian data, nominal, Kontak, dan pendaftaran Relawan — rencana

- **Branch:** `perapian-data-relawan` (dibuat Claude dari `main` `8a1e88c`)
- **Status:** selesai (VM `330c504`: 954 lulus, 12975 asersi, Pint bersih; diperiksa ulang Claude di VM; review standar, spek, keamanan)
- **Keputusan sumber:** grilling pemilik 2026-11-30 ronde 2, dicatat di
  `docs/superpowers/specs/2026-11-30-publik-dasbor-redesain-design.md` **bagian D** (D1–D9) dan glosarium `CONTEXT.md` (Data Diri,
  Relawan). Spek itu yang berlaku bila rencana ini kurang jelas.
- Rencana sebelumnya (pola kode, aturan, jebakan izin): `docs/implementation/2026-11-30-struktur-publik-dasbor-plan.md`.

## Konteks untuk AG

Empat perbaikan sebelum redesain: (1) nama dan alamat Jamaah disimpan rapi, alamat Perumahan Bukit Palma dalam satu bentuk baku;
(2) semua isian uang memberi titik ribuan saat mengetik dan keterangan terbilang; (3) form Kontak untuk akun yang Data Dirinya lengkap
hanya meminta Pesan; (4) Relawan didaftarkan Sekretariat atau Bendahara secara massal dengan nomor pilihan sendiri sebagai Draf, lalu
diverifikasi dan terkunci.

Baca dulu: spek bagian D, `app/Support/{DataJamaah,DeteksiWilayah,ImporJamaah,Rupiah,Kontak}.php`, `app/Models/{Jamaah,Relawan,PesanKontak,User}.php`,
`app/Support/Relawan/RelawanLayanan.php`, `app/Policies/RelawanPolicy.php`, `app/Filament/Resources/Relawan/**`,
`app/Filament/Support/IsianGambar.php` (pola pembantu komponen Filament), `app/Filament/Pages/Dasbor/{Sedekah,TransferManual,Relawan,Akun}.php`
+ view-nya, `resources/views/pages/⚡kontak.blade.php`, `app/Filament/Resources/PesanKontak/**`, `database/seeders/RelawanContohSeeder.php`,
`tests/Feature/{DataJamaahTest,DataDiriTest,WilayahJamaahTest,ImporJamaahTest,KontakTest,RelawanLayananTest,PanelRelawanTest}.php`.

Aturan:

- **Satu perintah shell per panggilan alat**, tanpa `;`, `&&`, atau `|` (kecuali di dalam string `ssh vmtest`). Mulai dengan
  `git branch --show-current`, lalu `git status` di panggilan terpisah. Untuk mencari teks di banyak folder pakai
  `git grep -n -E "<pola>" -- app resources tests` (tanpa pipa); `Select-String` hanya untuk satu berkas. Menghapus berkas:
  `git rm <path>` (tanpa `;`). Satu perintah yang ditolak menghentikan seluruh run.
- **Semua perintah shell (termasuk `git`, `scp`, `ssh vmtest`) dijalankan sinkron, tidak pernah sebagai tugas latar belakang.**
- Commit memakai conventional commits, tanpa atribusi AI dan tanpa push. Tes ditulis dulu, gagal, lalu lulus, di VM.
- Tanpa paket baru (npm maupun composer). Uang integer rupiah. Zona waktu `Asia/Jakarta`. Semua query harus jalan di MariaDB 11.8.
- Teks pengguna berbahasa Indonesia, sopan dan formal, sapaan **Anda**. **Teks yang ditulis di rencana ini dipakai persis.** Tanpa emoji.
  Kata "panel" tidak boleh tampil di layar.
- Filament 5.12 dan Livewire 4.4 sudah terpasang; dokumentasi lewat context7 (`/filamentphp/filament`, `/livewire/livewire`) bila kuota
  ada, atau baca sumber di VM: `ssh -p 22222 vmtest "grep -n <pola> ~/test/mbp/vendor/<path>"`. Plugin mask Alpine (`x-mask`,
  `$money`) sudah ikut di bundel Livewire; Filament `TextInput` punya `->mask()` dan `->stripCharacters()`.
- `modern-web-guidance` **dilewati** (review UI oleh Claude). Tampilan mengikuti markup yang ada (redesain menyusul); jangan memoles.
- Transaksi tidak pernah dihapus. Aturan uang dan relawan yang lain (ekor, hak, pencairan, klaim) **tidak** berubah.
- Jangan memakai nama, nomor, atau email orang asli di kode dan tes.
- Hanya berkas yang disebut task (ditambah tes dan seeder yang rusak karena perubahan task itu) yang boleh diubah. Temuan lain ditulis di log.

### Istilah kode (dipakai semua task)

- `App\Support\Rapikan` (baru): `Rapikan::nama(string $nama): string`, `Rapikan::alamat(string $alamat): string`. Murni (tanpa DB).
- `App\Support\Terbilang` (baru): `Terbilang::rupiah(int $nominal): string`, huruf kecil, mis. `5000000` → `lima juta rupiah`,
  `1500` → `seribu lima ratus rupiah`, `0` → `nol rupiah`, `10000000` → `sepuluh juta rupiah`, `123456789` →
  `seratus dua puluh tiga juta empat ratus lima puluh enam ribu tujuh ratus delapan puluh sembilan rupiah`. Sampai 999 miliar cukup.
- `App\Filament\Support\IsianRupiah` (baru, pola `IsianGambar`): `IsianRupiah::make(string $name): TextInput` — prefix `Rp`, mask
  `RawJs::make("\$money(\$input, ',', '.', 0)")`, `stripCharacters('.')`, `numeric()`, `live(debounce: 500)`, `helperText` =
  `Terbilang::rupiah((int) $state)` bila `$state` angka > 0.
- `resources/views/components/isian-rupiah.blade.php` (baru): komponen Blade untuk halaman Dasbor kustom. Props: `model` (nama properti
  Livewire), `id`, `label`, `describedby` opsional. Input teks `inputmode="numeric"` dengan prefix `Rp`, `x-mask:dynamic="$money($input, ',', '.', 0)"`,
  `wire:model.live.debounce.400ms`, dan di bawahnya `<p aria-live="polite">` berisi terbilang dari nilai sekarang (dihitung server lewat
  `Terbilang::rupiah(Rupiah::parse(...))`; kosong bila tidak terbaca). Galat dan teks bantuan tetap seperti markup yang ada.
- Relawan terverifikasi = `relawan.diverifikasi_at IS NOT NULL`; scope `Relawan::terverifikasi()`. Draf = `diverifikasi_at IS NULL`.
- Nomor sah = `1..999` dan `nomor % 100` bukan `0` atau `50`: `RelawanLayanan::nomorSah(int $nomor): bool`.
- Pengelola relawan = `$user->hasRole(Role::Bendahara) || $user->hasRole(Role::Sekretariat)`.

## Review Focus

- Menyimpan ulang Data Diri dengan alamat sama tapi ditulis lain (`c5/55` lalu `Bukit Palma Blok C5 No. 55`) tidak boleh mengubah
  Wilayah pilihan pengurus (Task 1).
- Migrasi perapian data lama tidak mengubah kolom `wilayah` dan `updated_at` (Task 1).
- Isian uang yang ditempel dari m-banking (`Rp50.000,00`) tetap terbaca 50000, bukan 5000000 (Task 2 dan 3; `Rupiah::parse` tetap satu pintu).
- Dua pengelola memverifikasi atau memilih nomor yang sama bersamaan: hanya satu berhasil, yang lain dapat pesan nomor sudah dipakai (Task 5).
- Relawan Draf tidak pernah tercatat dari ekor, tidak muncul di pilihan "Catat untuk relawan", tidak bisa membuka halaman Relawan di
  Dasbor (Task 5).

## Task

### Task 1: `Rapikan` nama dan alamat, dipakai di model Jamaah, migrasi data lama

- **Tujuan:** nama dan alamat Jamaah selalu tersimpan rapi lewat satu pintu.
- **Berkas:** `app/Support/Rapikan.php` (baru), `app/Support/DeteksiWilayah.php` (bagikan pola blok/nomor bila perlu), `app/Models/Jamaah.php`
  (mutator `nama`, `alamat`), `database/migrations/2026_11_30_000013_rapikan_nama_alamat_jamaah.php` (baru), `tests/Unit/RapikanTest.php`
  (baru), `tests/Feature/RapikanJamaahTest.php` (baru), tes lain yang rusak.
- **Langkah:**
  1. `RapikanTest` dengan data provider, `Rapikan::nama`:
     `oxca` → `Oxca`; `AHMAD   fauzi` → `Ahmad Fauzi`; `ahmad BIN ali` → `Ahmad bin Ali`; `siti binti umar` → `Siti binti Umar`;
     `ma'ruf amin` → `Ma'ruf Amin`; `kresnayana nanda a.` → `Kresnayana Nanda A.`; `h. ahmad` → `H. Ahmad`; `budi s.kom` → `Budi S.Kom`;
     `  nur   aini ` → `Nur Aini`.
     `Rapikan::alamat`:
     `c5/55` → `Bukit Palma Blok C5 No. 55`; `Blok C5/55` → `Bukit Palma Blok C5 No. 55`; `Bukit Palma Blok C5/55` →
     `Bukit Palma Blok C5 No. 55`; `Bukit Palma Blok C5 No. 55` → sama; `bukit palma c5 38` → `Bukit Palma Blok C5 No. 38`;
     `c5 no 55` → `Bukit Palma Blok C5 No. 55`; `C5 55` → `Bukit Palma Blok C5 No. 55`;
     `Perumahan Bukit Palma C5/55, pakal, surabaya` → `Bukit Palma Blok C5 No. 55, Pakal, Surabaya`;
     `BUKIT PALMA, BLOK AA-12/7B` → `Bukit Palma Blok AA-12 No. 7B`;
     `jl. raya menganti no 5 rt 3 rw 2` → `Jl. Raya Menganti No. 5 RT 3 RW 2`; `jln benowo gg 3 kel romokalisari kec benowo` →
     `Jl. Benowo Gg. 3 Kel. Romokalisari Kec. Benowo`; `Blok C5` → `Blok C5` (meragukan, bentuk dibiarkan); `bukit palma` → `Bukit Palma`;
     `Jl. Raya Benowo RT 03/05` → `Jl. Raya Benowo RT 03/05`.
     Bagian perum dikenali dengan pola yang sama dengan `DeteksiWilayah` (blok 1–2 huruf + 1–3 angka, opsional `-`; nomor rumah 1–4 angka +
     opsional 1 huruf; pemisah `/`, `-`, spasi, `no`, `nomor`). Hanya bila `DeteksiWilayah::dari()` = `DalamPerum` bagian itu ditulis ulang.
  2. `RapikanJamaahTest`: `Jamaah::create` / `update` lewat `DataJamaah::simpanDataDiri`, form Jamaah pengurus, dan `ImporJamaah`
     menyimpan nama/alamat rapi; `test_wilayah_pengurus_bertahan_bila_alamat_sama_maknanya` (Wilayah diset pengurus ke `Luar perum`,
     lalu Data Diri disimpan ulang dengan `c5/55` sedangkan tersimpan `Bukit Palma Blok C5 No. 55` → Wilayah tetap `Luar perum`);
     `test_migrasi_merapikan_tanpa_mengubah_wilayah_dan_updated_at`. Jalankan; harus GAGAL.
  3. Implementasi `Rapikan`; mutator `Attribute::make(set: ...)` untuk `nama` dan `alamat` di `Jamaah` (null tetap null). Hook `saving`
     yang menebak Wilayah tetap memakai `isDirty('alamat')` (alamat sama sesudah dirapikan = tidak dirty).
  4. Migrasi `up`: untuk setiap baris `jamaah`, `DB::table('jamaah')->where('id', ...)->update(['nama' => ..., 'alamat' => ...])` tanpa
     menyentuh `wilayah` dan `updated_at`; `down` kosong (perapian tidak dibalik).
  5. Jalankan; harus LULUS.
- **Kriteria selesai:** `RapikanTest`, `RapikanJamaahTest`, `DataJamaahTest`, `WilayahJamaahTest`, `ImporJamaahTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "RapikanTest|RapikanJamaahTest|DataJamaahTest|WilayahJamaahTest|ImporJamaahTest|DataDiriTest"`
- **Di luar cakupan:** perapian nama di tabel lain (Users, Struktur), aturan Wilayah.

### Task 2: `Terbilang` dan isian uang di halaman Dasbor

- **Tujuan:** isian nominal di Sedekah, Transfer Manual, dan Relawan (pencairan, klaim) memberi titik ribuan dan terbilang.
- **Berkas:** `app/Support/Terbilang.php` (baru), `resources/views/components/isian-rupiah.blade.php` (baru),
  `resources/views/filament/pages/dasbor/{sedekah,transfer-manual,relawan}.blade.php` (nama berkas sesuai yang ada), kelas halaman bila perlu
  (properti tetap string, tetap di-parse `Rupiah::parse`), `tests/Unit/TerbilangTest.php` (baru), `tests/Feature/IsianRupiahTest.php` (baru).
- **Langkah:**
  1. `TerbilangTest` dengan contoh di "Istilah kode" ditambah `1000` → `seribu rupiah`, `11000` → `sebelas ribu rupiah`, `100000` →
     `seratus ribu rupiah`, `1000000` → `satu juta rupiah`, `2500000000` → `dua miliar lima ratus juta rupiah`.
     `IsianRupiahTest`: `Livewire::test(Sedekah::class)->set('nominal', '5.000.000')` → HTML memuat `lima juta rupiah`; input nominal di
     Sedekah, Transfer Manual, dan form pencairan/klaim Relawan memuat `x-mask:dynamic` dan `inputmode="numeric"`; `set('nominal', 'Rp50.000,00')`
     lalu buat sedekah → nominal tersimpan 50000. Jalankan; harus GAGAL.
  2. Implementasi `Terbilang`, komponen `<x-isian-rupiah>`, dan ganti input nominal di ketiga view dengan komponen itu (id, label, galat,
     dan teks bantuan yang ada dipertahankan).
  3. Jalankan; harus LULUS.
- **Kriteria selesai:** tes di atas lulus; `git grep -n -E "name=\"nominal\"" -- resources/views/filament` hanya muncul di dalam komponen.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "TerbilangTest|IsianRupiahTest|DasborSedekahTest|DasborTransferTest|RelawanPublikTest"`
- **Di luar cakupan:** isian uang di menu pengurus (Task 3).

### Task 3: isian uang di menu pengurus

- **Tujuan:** semua isian uang Filament memakai `IsianRupiah`.
- **Berkas:** `app/Filament/Support/IsianRupiah.php` (baru); pemakai: `app/Filament/Resources/Transaksi/Schemas/TransaksiForm.php` (nominal),
  `app/Filament/Resources/Kampanye/Schemas/KampanyeForm.php` (target, terkumpul_awal), `app/Filament/Resources/RekapQris/Pages/ListRekapQris.php`
  (total_aplikasi, nominal), `app/Filament/Resources/KonfirmasiDonasi/Tables/KonfirmasiDonasiTable.php` (nominal), dan isian uang lain yang
  ditemukan dengan `git grep -n -E "TextInput::make\('(nominal|target|terkumpul_awal|total_aplikasi|saldo_awal|jumlah)'" -- app/Filament`;
  `tests/Feature/IsianRupiahPanelTest.php` (baru), tes resource yang rusak.
- **Langkah:**
  1. `IsianRupiahPanelTest`: tiap isian di atas memakai mask (`getMask()` tidak null) dan `stripCharacters` berisi `.`; mengisi Transaksi
     dengan `5.000.000` lewat `Livewire::test(CreateTransaksi::class)->fillForm([... 'nominal' => '5.000.000'])` menyimpan 5000000;
     helper text memuat `lima juta rupiah`. Jalankan; harus GAGAL.
  2. Implementasi `IsianRupiah::make()` dan pakai di semua isian itu; validasi yang ada (minimal, maksimal, integer) dipertahankan lewat
     method berantai setelah `make()`.
  3. Jalankan; harus LULUS, termasuk tes resource yang ada.
- **Kriteria selesai:** tes di atas dan `TransaksiResourceTest`, `RekapQrisTest`, `KonfirmasiDonasiResourceTest`, `DonasiMasterTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "IsianRupiahPanelTest|TransaksiResourceTest|RekapQrisTest|KonfirmasiDonasiResourceTest|DonasiMasterTest"`
- **Di luar cakupan:** angka non-uang (basis poin, nomor relawan).

### Task 4: Kontak untuk akun dengan Data Diri lengkap

- **Tujuan:** form Kontak hanya meminta Pesan bila pengirim login dan Data Dirinya lengkap; pesan tertaut ke akunnya.
- **Berkas:** `database/migrations/2026_11_30_000014_add_user_id_to_pesan_kontak.php` (baru, `user_id` nullable FK `users`, `nullOnDelete`),
  `app/Models/PesanKontak.php`, `app/Support/Kontak.php`, `resources/views/pages/⚡kontak.blade.php`,
  `app/Filament/Resources/PesanKontak/**` (tampilkan penanda), `tests/Feature/KontakTest.php`.
- **Langkah:**
  1. Tambah tes di `KontakTest`:
     - `test_login_lengkap_hanya_pesan`: user dengan Jamaah `nama = 'Nama Contoh'`, `no_wa = '6281234567890'` → `GET /contact` tidak memuat
       input `nama` dan `kontak`, memuat `Dikirim atas nama Nama Contoh · 6281234567890` (nomor seperti tersimpan) dan tautan `Ubah di Akun`
       ke `Akun::getUrl()`; kirim pesan → `PesanKontak` tersimpan dengan `nama = 'Nama Contoh'`, `kontak = '6281234567890'`,
       `user_id` = user itu.
     - `test_login_belum_lengkap_form_lengkap` dan `test_tamu_form_lengkap`: input nama dan kontak tetap ada, `user_id` null.
     - `test_pesan_dari_akun_ditandai_di_dasbor`: halaman lihat Pesan Kontak di Dasbor memuat `Dikirim dari akun terdaftar` untuk pesan
       ber-`user_id`.
     Jalankan; harus GAGAL.
  2. `Kontak::kirim(array $data, string $kunciBatas, ?User $pengirim = null)`: bila `$pengirim` ada dan `dataDiriLengkap()`, `nama` dan
     `kontak` diambil dari Jamaah-nya (abaikan isian klien), `user_id` diisi. Batas kirim dan honeypot tetap.
  3. View: cabang login-lengkap menampilkan baris di atas dan hanya textarea Pesan.
  4. Jalankan; harus LULUS.
- **Kriteria selesai:** `KontakTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "KontakTest|PublicPagesTest"`
- **Di luar cakupan:** balasan pesan, email.

### Task 5: Relawan Draf → Verifikasi, nomor pilihan, Sekretariat (layanan, skema, policy)

- **Tujuan:** layanan dan skema untuk pendaftaran massal Draf, verifikasi, dan aturan nomor; Sekretariat ikut mengelola.
- **Berkas:** `database/migrations/2026_11_30_000015_add_verifikasi_to_relawan.php` (baru: `diverifikasi_at` timestamp nullable,
  `diverifikasi_oleh` FK nullable `users` `nullOnDelete`; baris lama diisi `diverifikasi_at = created_at`), `app/Models/Relawan.php`
  (scope `terverifikasi`, `isDraf(): bool`), `app/Support/Relawan/RelawanLayanan.php`, `app/Policies/RelawanPolicy.php`, semua pemakai
  `Relawan::query()` untuk pencocokan ekor, pilihan relawan, rekap, widget `RelawanSaya`, dan `Dasbor\Relawan::canAccess` (hanya
  terverifikasi), `database/seeders/RelawanContohSeeder.php`, `tests/Feature/RelawanPendaftaranTest.php` (baru), tes relawan yang rusak.
- **Interfaces (dipakai Task 6):**
  - `RelawanLayanan::nomorSah(int $nomor): bool`
  - `RelawanLayanan::saranNomor(array $dikecualikan = []): ?int` — nomor sah terkecil yang belum dipakai baris relawan mana pun (draf atau
    terverifikasi) dan tidak ada di `$dikecualikan`; null bila habis.
  - `RelawanLayanan::simpanDraf(array $baris, User $oleh): Collection` — `$baris` = list `{user_id: int, nomor: int}`; membuat baris Draf
    dalam satu transaksi (semua atau tidak sama sekali).
  - `RelawanLayanan::ubahDraf(Relawan $r, int $userId, int $nomor, User $oleh): Relawan`
  - `RelawanLayanan::hapusDraf(Relawan $r, User $oleh): void`
  - `RelawanLayanan::verifikasi(array $relawanIds, User $oleh): int` — jumlah yang diverifikasi; set `diverifikasi_at = now()`,
    `diverifikasi_oleh`, `aktif = true`.
  - `RelawanLayanan::aturAktif(...)` tetap, kini untuk pengelola dan hanya relawan terverifikasi.
  - `RelawanLayanan::pilihanJamaah(string $cari): array` — `[user_id => "Nama Lengkap — Alamat"]`, hanya user dengan Data Diri lengkap
    dan belum punya baris relawan, dicari dari nama, maksimal 50.
  - `daftar()` lama dihapus; pemanggilnya diganti `simpanDraf` + `verifikasi`.
- **Pesan galat (persis, `RelawanException`):** `Nomor relawan harus 1 sampai 999.`; `Nomor berakhiran 00 atau 50 tidak dipakai.`;
  `Nomor {kode} sudah dipakai.`; `Nomor {kode} dipilih lebih dari sekali.`; `Jamaah ini sudah terdaftar sebagai relawan.`;
  `Data Diri jamaah ini belum lengkap.`; `Relawan yang sudah diverifikasi tidak bisa diubah atau dihapus.`;
  `Hanya Sekretariat atau Bendahara yang bisa mengelola relawan.` (`{kode}` = nomor tiga digit).
- **Langkah:**
  1. `RelawanPendaftaranTest`: Sekretariat dan Bendahara bisa `simpanDraf` 3 baris dengan nomor 6, 7, 12; Staf Keuangan ditolak dengan pesan
     di atas; nomor 100, 150, 950, 0, 1000 ditolak; nomor yang dipakai draf lain atau relawan terverifikasi nonaktif ditolak; dua baris dengan
     nomor sama dalam satu batch ditolak dan tidak ada baris yang tersimpan; user tanpa Data Diri lengkap ditolak; `saranNomor()` melewati
     nomor terpakai dan nomor berakhiran 00/50 (mis. terpakai 1–49 → 51); draf bisa diubah dan dihapus, terverifikasi tidak;
     `verifikasi` mengunci dan mengaktifkan; ekor `…006` pada Transaksi Pembangunan tidak tercatat untuk relawan 006 selagi Draf, tercatat
     sesudah diverifikasi; Draf tidak bisa membuka `/dashboard/volunteer` (403) dan tidak muncul di pilihan "Catat untuk relawan";
     Sekretariat tidak bisa menyetujui pencairan atau memutuskan klaim (tes yang ada untuk itu tetap lulus); migrasi mengisi
     `diverifikasi_at` baris lama. Jalankan; harus GAGAL.
  2. Implementasi migrasi, model, layanan (kunci baris dengan `lockForUpdate` seperti `daftar()` lama; indeks unik `nomor` tetap), policy
     (`viewAny`/`view` = `bisaLihatKeuangan()` atau Sekretariat; `daftar`/`verifikasi`/`aturAktif` = pengelola), dan semua query yang
     harus memakai `terverifikasi()`. Seeder contoh membuat relawan terverifikasi.
  3. Jalankan; harus LULUS.
- **Kriteria selesai:** `RelawanPendaftaranTest` dan semua tes `Relawan*` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "Relawan"`
- **Di luar cakupan:** tampilan Filament (Task 6), aturan hak, pencairan, klaim.

### Task 6: halaman Relawan pengurus: daftar massal, draf, verifikasi

- **Tujuan:** pengelola mendaftarkan banyak relawan sekaligus dan memverifikasinya dari menu Relawan.
- **Berkas:** `app/Filament/Resources/Relawan/Pages/ListRelawan.php`, `app/Filament/Resources/Relawan/Tables/RelawanTable.php`,
  `app/Filament/Resources/Relawan/RelawanResource.php`, `tests/Feature/PanelRelawanTest.php`.
- **Langkah:**
  1. Tes di `PanelRelawanTest`: Sekretariat membuka `/dashboard/volunteers` 200; aksi header `Daftarkan Relawan` dengan Repeater 2 baris
     (`Jamaah` = Select dapat dicari, label `Nama — Alamat`; `Nomor` = angka, bawaan dari `saranNomor()` dan tidak bentrok dengan baris
     lain di form) menyimpan 2 Draf; tabel menampilkan kolom status `Draf` / `Terverifikasi`; aksi baris `Ubah` dan `Hapus` hanya untuk
     Draf; aksi baris `Verifikasi` dan aksi massal `Verifikasi terpilih` membuka konfirmasi berjudul `Verifikasi relawan` dengan deskripsi
     `Sesudah diverifikasi, nomor tidak bisa diubah lagi. Periksa daftar ini:` diikuti baris `006 → Nama Lengkap`; sesudah konfirmasi
     baris menjadi `Terverifikasi`; aksi `Aktifkan`/`Nonaktifkan` hanya untuk terverifikasi; galat layanan tampil sebagai notifikasi
     dengan pesan persis dari Task 5. Staf Keuangan tidak melihat aksi pengelolaan. Jalankan; harus GAGAL.
  2. Implementasi memakai layanan Task 5 (tanpa logika aturan di Filament). Label tombol tambah baris Repeater: `Tambah baris`.
  3. Jalankan; harus LULUS.
- **Kriteria selesai:** `PanelRelawanTest` lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "PanelRelawanTest|RelawanPendaftaranTest|DasborAksesTest"`
- **Di luar cakupan:** menu Sumbangan/Klaim/Pencairan relawan.

### Task 7: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh) dan lint Pint lewat skrip yang sama (skill vm-test).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed/skipped dicatat di log.

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->
- Task 1: SELESAI | commit 9ceedeb | `sh scripts/vm-test.sh --filter "RapikanTest|RapikanJamaahTest|DataJamaahTest|WilayahJamaahTest|ImporJamaahTest|DataDiriTest"` → Tests: 152 passed (898 assertions); `sh scripts/vm-test.sh` → Tests: 888 passed (12140 assertions), Pint PASS 329 files | merah dulu (81a9432): Class "App\Support\Rapikan" not found (Tests: 37 failed); mutator nama/alamat di Jamaah, pola blok/nomor dibagi dari DeteksiWilayah, migrasi 000013, 5 berkas tes lama disesuaikan ke format baku
- Di luar cakupan terlihat: app/Support/DataJamaah.php:117-123 dan app/Support/ImporJamaah.php:380-384 memeriksa batas 255 karakter alamat sebelum mutator memanjangkan singkatan seperti c5/55 (tidak disentuh)
- Task 2: SELESAI | commit 77f086b | `sh scripts/vm-test.sh --filter "TerbilangTest|IsianRupiahTest|DasborSedekahTest|DasborTransferTest|RelawanPublikTest"` → Tests: 60 passed (671 assertions); `sh scripts/vm-test.sh` → Tests: 908 passed (12174 assertions), Pint PASS 332 files | merah dulu (cf8b646): Class "App\Support\Terbilang" not found dan belum ada x-mask:dynamic (Tests: 20 failed); App\Support\Terbilang, komponen <x-isian-rupiah> dengan wire:model.live.debounce.400ms + x-mask:dynamic, mengganti input nominal di sedekah, transfer-manual, dan relawan
- Task 3: SELESAI | commit 0ee9ef1 | `sh scripts/vm-test.sh --filter "IsianRupiahPanelTest|TransaksiResourceTest|RekapQrisTest|KonfirmasiDonasiResourceTest|DonasiMasterTest"` → Tests: 71 passed (1587 assertions); `sh scripts/vm-test.sh` → Tests: 912 passed (12298 assertions), Pint PASS 334 files | merah dulu (303438c): belum ada mask, stripCharacters, maupun terbilang (Tests: 4 failed); App\Filament\Support\IsianRupiah memakai Rupiah::parse dan Terbilang::rupiah, diterapkan ke TransaksiForm, KampanyeForm (mempertahankan catatan terkumpul_awal), ListRekapQris (termasuk hitungTotalBarisRelawanDariForm), dan KonfirmasiDonasiTable; TransaksiResource memakai aksi catat di ListTransaksi bukan CreateTransaksi
- Task 4: SELESAI | commit 7b91f81 | `sh scripts/vm-test.sh --filter "KontakTest|PublicPagesTest"` → Tests: 27 passed (511 assertions); `sh scripts/vm-test.sh` → Tests: 916 passed (12369 assertions), Pint PASS 335 files | merah dulu (6577181): belum ada tampilan akun terdaftar maupun kolom user_id (Tests: 4 failed, 14 passed); migrasi 000014 tambah user_id nullOnDelete di pesan_kontak, relasi user di PesanKontak, Kontak::kirim ambil nama dan no_wa Jamaah serta user_id bila dataDiriLengkap, view kontak tampilkan ringkasan + tautan Ubah di Akun dan hanya textarea pesan, penanda Dikirim dari akun terdaftar di PesanKontakInfolist dan PesanKontakTable
- Task 5: SELESAI | commit 63c97c5 | `sh scripts/vm-test.sh --filter "Relawan"` → Tests: 84 passed (1506 assertions); `sh scripts/vm-test.sh` → Tests: 924 passed (12591 assertions), Pint PASS 337 files | merah dulu (1f4aa6e): Call to undefined method RelawanLayanan::simpanDraf() dan kolom diverifikasi_at belum ada (Tests: 8 failed); migrasi 000015 tambah diverifikasi_at/diverifikasi_oleh, scope terverifikasi dan isDraf di Relawan, layanan nomorSah/saranNomor/pilihanJamaah/simpanDraf/ubahDraf/hapusDraf/verifikasi dan aturAktif di RelawanLayanan (daftar dihapus, feat: 660c22b), RelawanPolicy izinkan Sekretariat, semua pemakai Relawan::query() dan Dasbor\Relawan/RelawanSaya dibatasi terverifikasi, RelawanContohSeeder dan 11 berkas tes lama disesuaikan
- Task 6: SELESAI | commit d99165d | `sh scripts/vm-test.sh --filter "PanelRelawanTest|RelawanPendaftaranTest|DasborAksesTest"` → Tests: 48 passed (1043 assertions); `sh scripts/vm-test.sh` → Tests: 926 passed (12819 assertions), Pint PASS 337 files | merah dulu (56d937e): belum ada kolom Terverifikasi, Repeater daftar, maupun verifikasiTerpilih (Tests: 4 failed, 6 passed); aksi header Daftarkan Relawan dengan Repeater (Jamaah + saranNomor per baris, tombol Tambah baris), kolom Status Draf/Terverifikasi dan Aktif, aksi baris Draf (Ubah/Hapus/Verifikasi) dan aksi massal Verifikasi terpilih memakai RelawanLayanan (feat: a5bb18a), pembantu bersama dan notifikasi galat layanan di RelawanResource
- Task 7: SELESAI | commit 01b86d9 | `sh scripts/vm-test.sh` → Tests: 926 passed (12819 assertions), 0 failed, 0 skipped, Pint PASS (337 files) | suite penuh dan Pint di VM pada HEAD 01b86d9 (tanpa perubahan kode)
- R3: SELESAI | commit 0d4159b | `sh scripts/vm-test.sh --filter PanelRelawanTest` → Tests: 11 passed (914 assertions); `sh scripts/vm-test.sh --filter UserResourceTest` → Tests: 10 passed (119 assertions); `sh scripts/vm-test.sh` → Tests: 927 passed (12892 assertions), Pint PASS (337 files) | merah dulu (0cf7a59): test_kolom_uang_relawan_hanya_terlihat_oleh_keuangan gagal (Tests: 1 failed) & UserResourceTest 2 gagal pada deskripsi Sekretariat lama; kolom sisa_hak & menunggu_konfirmasi serta query withSum/withCount di RelawanTable dibatasi ke bisaLihatKeuangan(), Role::Sekretariat->description() diperbarui (fix: b2ac471), dan HTTP test tabel memakai assertDontSeeText karena tableColumns snapshot Livewire memuat label kolom tersembunyi
- R4: SELESAI | commit c2c2c52 | `sh scripts/vm-test.sh --filter Rapikan` → Tests: 46 passed (98 assertions); `sh scripts/vm-test.sh` → Tests: 936 passed (12908 assertions), Pint PASS (337 files) | merah dulu (107ca28): 8 failed, 38 passed pada RapikanTest (abdul-rahman, AL-HAFIZ, UTF-8 rusak "\xC3(abc") dan RapikanJamaahTest (migrasi baris hasil kosong); Rapikan::kapitalBagian() dipakai bersama untuk tanda hubung & titik, fallback trim($input) di Rapikan::nama()/alamat(), migrasi 000013 melewati baris hasil kosong
- R5: SELESAI | commit 5efc22e | `sh scripts/vm-test.sh --filter RapikanJamaahTest` → Tests: 8 passed (104 assertions); `sh scripts/vm-test.sh` → Tests: 937 passed (12953 assertions), Pint PASS (337 files) | merah dulu (12b47a4): 1 failed, 7 passed (62 assertions) pada RapikanJamaahTest (QueryException Data too long for column 'alamat'); DataJamaah::validasiAlamat() memeriksa panjang sesudah Rapikan::alamat dengan pesan batas 255 karakter yang sama dan dipakai bersama di DataJamaah::simpanDataDiri(), ImporJamaah, dan JamaahForm (mengganti maxLength(255))
- R6: SELESAI | commit 3f7dfcf | `sh scripts/vm-test.sh --filter DeteksiWilayahTest` → Tests: 53 passed (59 assertions); `sh scripts/vm-test.sh --filter Rapikan` → Tests: 54 passed (155 assertions); `sh scripts/vm-test.sh` → Tests: 954 passed (12975 assertions), Pint PASS (337 files) | merah dulu (cfae267): DeteksiWilayahTest (4 failed, 49 passed) dan Rapikan (4 failed, 50 passed) menganggap Kp 12 3 / Ds 2 10 / Km 12 3 sebagai blok dalam perum; tambahkan kp|ds|km|kav|kel|kec|dsn ke pengecualian DeteksiWilayah::POLA_BLOK_RUMAH dan tambah tes di DeteksiWilayahTest, RapikanTest, serta RapikanJamaahTest

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->
- R1 (Kecil, reviewer Task 2): `theme.css` Dasbor tidak memindai `resources/views/components`, kelas fokus `<x-isian-rupiah>` tidak
  terbangun → tambah `@source` | status: selesai (44dce43)
- R2 (Kecil, reviewer Task 5): `simpanDraf`/`ubahDraf` bisa gagal deadlock (QueryException) saat dua pengelola memilih nomor yang sama →
  `DB::transaction(..., attempts: 3)` | status: selesai (44dce43; tanpa tes karena deadlock tidak bisa direproduksi andal di tes, pengecualian "Tes dulu" yang disengaja)
- Catatan (Kecil, dibiarkan): token alamat huruf-angka umum seperti `ke-2` menjadi `KE-2`; kueri Jamaah ganda di `Kontak::kirim`;
  `orderBy` berlebih sebelum `chunkById` di migrasi 000013; fallback `?? []` di `saranNomorBerikutnya`. | status: terbuka (perapian nanti)
- R3 (Penting, review keamanan + spek; D6 "Pencairan, klaim ... tetap hanya Bendahara"): Sekretariat kini bisa membuka daftar Relawan
  dan melihat kolom uang (`sisa_hak`, jumlah hak diterima/dicairkan, hitungan menunggu) di `RelawanTable` → kolom dan ringkasan uang
  hanya `visible` bila `auth()->user()->bisaLihatKeuangan()`. Tes di `PanelRelawanTest`: Sekretariat tidak melihat teks `Sisa hak`,
  Bendahara melihatnya. `Role::description()` Sekretariat menjadi persis
  `Mengurus Kegiatan, Kabar, Profil Masjid, Struktur, Pesan Kontak, dan pendaftaran Relawan.` (sesuaikan tes yang memeriksa teks lama)
  | status: selesai (b2ac471)
- R4 (Kecil, review): `Rapikan::nama` membuat `abdul-rahman` → `Abdul-rahman` → huruf sesudah tanda hubung juga kapital
  (`Abdul-Rahman`, `Al-Hafiz`); bila hasil perapian (nama atau alamat) kosong padahal input tidak kosong (mis. UTF-8 rusak membuat
  `preg_replace` null), kembalikan `trim($input)`; migrasi 000013 melewati baris yang hasilnya kosong. Tes di `RapikanTest` (data provider
  `abdul-rahman` → `Abdul-Rahman`, `AL-HAFIZ` → `Al-Hafiz`, `"Ã(abc"` → tidak kosong) | status: selesai (c2c2c52)
- R5 (Kecil, review spek D2): batas 255 karakter alamat dicek sebelum dirapikan, padahal bentuk baku lebih panjang (`c5/55` → 27 karakter)
  → `DataJamaah::simpanDataDiri`, `ImporJamaah`, dan form Jamaah pengurus memeriksa panjang **sesudah** `Rapikan::alamat` dengan pesan yang
  sama. Tes: alamat 250 karakter berawalan `c5/55 ` ditolak dengan pesan batas, bukan galat database | status: selesai (5efc22e)
- R6 (Kecil, review spek D2 "susunan tidak ditebak"): `DeteksiWilayah` menganggap alamat utuh seperti `Kp 12 3` atau `Ds 2 10` sebagai
  blok rumah, lalu `Rapikan` menulisnya ulang menjadi `Bukit Palma Blok KP12 No. 3` → tambahkan `kp|ds|km|kav|kel|kec|dsn` ke daftar
  kata yang dikecualikan di `POLA_BLOK_RUMAH`. Tes: `Kp 12 3` dan `Ds 2 10` tidak ditulis ulang dan Wilayah bukan Dalam perum; contoh
  perum di Task 1 tetap lulus | status: selesai (3f7dfcf)

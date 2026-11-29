# QRIS dinamis (BSI tiruan), Papan Sedekah, Rekap QRIS — rencana

- **Branch:** `qris-dinamis` (dibuat Claude dari `main` `8799fb7`)
- **Status:** selesai (head `9143840`; VM 687 lulus, 8663 asersi, Pint 270 berkas; Claude memeriksa ulang di VM)
- **Keputusan sumber:** `docs/superpowers/specs/2026-11-26-qris-dinamis-relawan-design.md` (grilling disetujui pemilik
  2026-11-26), glosarium `CONTEXT.md` bagian Donasi (Sedekah QRIS, QRIS poster/kotak, Rekap QRIS, Papan Sedekah). Relawan
  pembangunan **tidak** termasuk rencana ini (menunggu keputusan rapat).

## Konteks untuk AG

Jamaah yang login bisa bersedekah lewat QR dinamis. QR dibuat website dengan nominal terkunci dan berlaku 15 menit. Begitu
lunas, sedekah langsung menjadi Transaksi pemasukan atas nama jamaah, tanpa Konfirmasi Donasi. API resmi BSI belum tersedia,
jadi QR dibuat oleh **BSI tiruan**. Pelunasannya lewat tombol "Simulasikan pembayaran" yang hanya aktif bila
`QRIS_SIMULASI=true` (hanya di situs uji). Kelak, BSI tiruan diganti BSI asli lewat interface `GerbangQris` tanpa mengubah
tampilan. Tahap ini juga menambah Papan Sedekah bulanan dan Rekap QRIS, yaitu pencatatan QRIS poster/kotak per periode.

Baca dulu: `CONTEXT.md` (bagian Keuangan dan Donasi), spek di atas, `app/Support/Keuangan.php` (`catat`), `app/Support/Donasi.php`
(pola layanan dan exception), `app/Exceptions/DonasiException.php`, `app/Models/{Dana,Transaksi,Setting,User}.php`,
`app/Policies/TransaksiPolicy.php`, `app/Models/User.php` (`bisaLihatKeuangan`, `bisaInputKeuangan`),
`resources/views/pages/{⚡donasi,⚡akun}.blade.php`, `routes/web.php`, `app/Filament/Pages/TutupBukuPage.php` (pola halaman panel),
`app/Filament/Widgets/TugasBendahara.php`, `app/Filament/Resources/KonfirmasiDonasi/` (pola resource Donasi),
`database/migrations/2026_11_24_000003_create_donasi_jamaah_tables.php`.

Aturan:

- **Satu perintah shell per panggilan alat**, tanpa `;`, `&&`, atau `|` (kecuali di dalam string `ssh vmtest`). Mulai dengan
  `git branch --show-current`, lalu `git status` di panggilan terpisah. `git branch -a` dan `git bundle list-heads` tidak
  diizinkan. Untuk mencari teks, pakai satu `Select-String` biasa per panggilan, tanpa subekspresi. Satu perintah yang ditolak
  menghentikan seluruh run.
- Commit memakai conventional commits, tanpa atribusi AI dan tanpa push. Tes ditulis dulu, gagal, lalu lulus, di VM.
- Paket baru: hanya `chillerlan/php-qrcode` ^5.0, yang **sudah** ada di `composer.json` dan `composer.lock` (commit Claude) dan
  dipakai untuk menggambar QR sebagai SVG. Cek API-nya di context7. Tanpa paket Composer/npm lain.
- Uang adalah integer rupiah. Zona waktu `Asia/Jakarta` untuk tanggal Transaksi, periode, dan bulan Papan Sedekah.
- Query harus jalan di MariaDB 11.8. Otorisasi lewat policy dan `Gate`. Semua perubahan uang lewat `Keuangan`, tanpa menulis
  `transaksi` langsung.
- Teks pengguna berbahasa Indonesia dengan sapaan **Anda**. **Teks yang ditulis di rencana ini dipakai persis.** Istilah sesuai
  `CONTEXT.md`.
- Halaman publik memakai Livewire 4 + Tailwind dengan pola yang sudah ada di `⚡donasi.blade.php` (tanpa warna atau komponen
  baru di luar `DESIGN.md`). Panel memakai Filament 5 (`/filamentphp/filament/v5.1.1` di context7, dipanggil langsung sebagai alat
  MCP; jangan membaca berkas di `~/.gemini/antigravity-cli/`). `modern-web-guidance` **dilewati** (review UI oleh Claude).
- Tes memakai PHPUnit dan `RefreshDatabase`. Livewire/Filament dites lewat `Livewire::actingAs(...)->test(...)`. Jangan memakai
  nama, nomor, atau email orang asli. Simulasi dites dengan `config(['qris.simulasi' => true])` di tes yang memerlukannya.
- Hanya berkas yang disebut task (ditambah tes yang rusak karena perubahan task itu) yang boleh diubah. Temuan lain ditulis di
  log.

## Keputusan (ringkas, dari spek)

| Hal | Keputusan |
|---|---|
| Login | Sedekah QRIS wajib login Google; tamu melihat ajakan masuk. |
| Tujuan | Dana aktif yang **bukan zakat** (`Dana::isZakat()`); Rekening tidak dipilih jamaah. |
| Nominal | Rp1.000 sampai Rp10.000.000 (batas BI). Di atasnya, jamaah diarahkan ke transfer bank. |
| Masa berlaku | 15 menit; status kedaluwarsa dihitung saat dibaca (tanpa scheduler). |
| Pencatatan | Lunas → Transaksi pemasukan ke Dana pilihan, Rekening dan Kategori dari Pengaturan QRIS, `dibuat_oleh` = jamaah. |
| Simulasi | Tombol hanya bila `config('qris.simulasi')` true dan gerbang `tiruan`; hanya pemilik sedekah itu. |
| Papan Sedekah | Bulanan; Terajin (jumlah hari) dan Terbanyak (urutan nama tanpa nominal); nama disembunyikan → Hamba Allah, di luar peringkat. |
| Rekap QRIS | Per periode, awal otomatis sehari sesudah rekap terakhir, akhir paling lambat kemarin, total ≥ sedekah web periode itu. |

## Task

### Task 1: Skema, model, dan konfigurasi

- **Tujuan:** tabel dan model untuk Sedekah QRIS dan Rekap QRIS, ditambah setelan akun "sembunyikan nama".
- **Berkas:** `database/migrations/2026_11_26_000010_create_qris_tables.php` (baru), `app/Enums/StatusSedekahQris.php` (baru),
  `app/Models/{SedekahQris,RekapQris}.php` (baru), `app/Models/User.php`, `config/qris.php` (baru),
  `tests/Feature/QrisSkemaTest.php` (baru).
- **Langkah:**
  1. Tes `QrisSkemaTest`:
     - `test_tabel_sedekah_qris_lengkap`: tabel `sedekah_qris` punya kolom `id, referensi (unik), user_id, dana_id, nominal,
       qr_content, status, sembunyikan_nama, kedaluwarsa_at, lunas_at, sumber_lunas, transaksi_id (unik, nullable), created_at,
       updated_at`.
     - `test_tabel_rekap_qris_lengkap`: tabel `rekap_qris` punya `id, mulai (unik), sampai, total_aplikasi, total_web, sisa, dana_id,
       transaksi_id (nullable), dibuat_oleh, created_at, updated_at`.
     - `test_user_punya_setelan_sembunyikan_nama`: kolom `users.sembunyikan_nama` boolean, default `false`, cast bool di `User`.
     - `test_status_tampil`: `SedekahQris` berstatus `menunggu` dengan `kedaluwarsa_at` lewat → `statusTampil()` = `Kedaluwarsa`
       dan `kedaluwarsa()` = true. Belum lewat → `Menunggu pembayaran`. `lunas` → `Lunas`. `dibatalkan` → `Dibatalkan`.
     - `test_scope_lunas_bulan`: `SedekahQris::lunasPadaBulan(2026, 11)` hanya mengembalikan yang `lunas` dengan `lunas_at` di
       November 2026 menurut `Asia/Jakarta` (uji batas 30 Nov 23:30 WIB masuk, 1 Des 00:10 WIB tidak).
     Jalankan di VM; harus GAGAL.
  2. Migrasi:
     - `sedekah_qris`:
       - `referensi` string(40) unik;
       - `user_id` FK users `restrictOnDelete`; `dana_id` FK dana `restrictOnDelete`;
       - `nominal` unsignedBigInteger; `qr_content` text;
       - `status` string index; `sembunyikan_nama` boolean default false;
       - `kedaluwarsa_at` dateTime; `lunas_at` dateTime nullable; `sumber_lunas` string(20) nullable;
       - `transaksi_id` FK transaksi nullable unik `restrictOnDelete`; timestamps.
     - `rekap_qris`:
       - `mulai` date unik; `sampai` date;
       - `total_aplikasi`, `total_web`, `sisa`: unsignedBigInteger;
       - `dana_id` FK; `transaksi_id` FK nullable unik; `dibuat_oleh` FK users; timestamps.
     - `users.sembunyikan_nama` boolean default false.
     - `down()` membalik semuanya.
  3. Enum `StatusSedekahQris`: `Menunggu = 'menunggu'`, `Lunas = 'lunas'`, `Dibatalkan = 'dibatalkan'`.
  4. Model `SedekahQris` (`$table = 'sedekah_qris'`):
     - casts: status enum, datetime, bool;
     - relasi: `user`, `dana`, `transaksi`;
     - `kedaluwarsa(): bool`, `statusTampil(): string`;
     - scope `lunasPadaBulan(int $tahun, int $bulan)` dan scope `lunasAntara(CarbonImmutable $mulai, CarbonImmutable $sampai)`
       (tanggal, inklusif, WIB);
     - `getRouteKeyName()` = `referensi`.

     Model `RekapQris` (`$table = 'rekap_qris'`): relasi `dana`, `transaksi`, `pembuat`.
  5. `config/qris.php`:
     ```php
     return [
         'gerbang' => env('QRIS_GERBANG', 'tiruan'),
         'simulasi' => (bool) env('QRIS_SIMULASI', false),
         'nominal_min' => 1000,
         'nominal_max' => 10_000_000,
         'masa_berlaku_menit' => 15,
         'batas_menunggu' => 3,
         'nama_merchant_tiruan' => 'DEMO MASJID BUKIT PALMA',
         'kota' => 'SURABAYA',
     ];
     ```
  6. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** kelima tes lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter QrisSkemaTest`
- **Di luar cakupan:** layanan, tampilan.

### Task 2: Payload QRIS dan BSI tiruan

- **Tujuan:** isi QR berformat QRIS (EMVCo) dengan nominal terkunci dan CRC yang benar.
- **Berkas:** `app/Support/Qris/GerbangQris.php` (interface, baru), `app/Support/Qris/PayloadQris.php` (baru),
  `app/Support/Qris/BsiTiruan.php` (baru), `app/Providers/AppServiceProvider.php` (binding),
  `tests/Unit/PayloadQrisTest.php` (baru), `tests/Feature/BsiTiruanTest.php` (baru).
- **Interfaces:**
  - `interface GerbangQris { public function buatQr(SedekahQris $sedekah): string; }`: mengembalikan isi QR.
  - `PayloadQris::crc16(string $data): string`: CRC-16/CCITT-FALSE (poly `0x1021`, init `0xFFFF`, tanpa refleksi, tanpa XOR akhir),
    4 digit hex huruf besar.
  - `PayloadQris::tlv(string $tag, string $nilai): string`: `tag` + panjang 2 digit (byte) + nilai. Nilai lebih dari 99 byte →
    `InvalidArgumentException`.
  - `PayloadQris::susun(array $tag): string`: `$tag` = map tag → nilai (tanpa `63`), diurutkan naik secara numerik, lalu
    ditambah `6304` + CRC atas seluruh string termasuk `6304`.
- **Langkah:**
  1. Tes:
     - `PayloadQrisTest::test_crc16_vektor_baku`: `crc16('123456789') === '29B1'`.
     - `PayloadQrisTest::test_susun_menambah_crc_valid`: hasil `susun(['00' => '01', '01' => '12'])` diakhiri `6304` + 4 hex, dan
       `crc16(substr($hasil, 0, -4)) === substr($hasil, -4)`.
     - `PayloadQrisTest::test_tlv_menolak_nilai_terlalu_panjang`.
     - `BsiTiruanTest::test_qr_berisi_nominal_terkunci`: SedekahQris nominal 50000, referensi `SQ-01ABC` → isi QR mengandung
       `010212`, `540550000`, `5303360`, `5802ID`, `5923DEMO MASJID BUKIT PALMA`, `6008SURABAYA`, dan subtag `05` berisi
       referensi di dalam tag `62`. CRC valid.
     - `BsiTiruanTest::test_gerbang_terikat_ke_bsi_tiruan`: `app(GerbangQris::class)` adalah `BsiTiruan` saat
       `qris.gerbang = tiruan`. Nilai lain → `InvalidArgumentException` `Gerbang QRIS tidak dikenal.`.
     Jalankan di VM; harus GAGAL.
  2. `BsiTiruan::buatQr`: tag `00`=`01`, `01`=`12`, `26` = susunan sub-TLV `00`=`ID.CO.BSI.DEMO` dan `01`=`9360000000000000000`,
     `52`=`8661`, `53`=`360`, `54`=nominal (angka tanpa titik), `58`=`ID`, `59`=`config('qris.nama_merchant_tiruan')`,
     `60`=`config('qris.kota')`, `62`=sub-TLV `05`=referensi. Lalu `PayloadQris::susun`.
  3. Binding di `AppServiceProvider::register`: `GerbangQris` → `BsiTiruan` bila `qris.gerbang` = `tiruan`.
  4. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** kelima tes lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter PayloadQrisTest`, lalu `sh scripts/vm-test.sh --filter BsiTiruanTest`
- **Di luar cakupan:** BSI asli dan pelunasan.

### Task 3: Layanan Sedekah QRIS

- **Tujuan:** satu tempat yang membuat, melunasi, membatalkan, dan menyimulasikan Sedekah QRIS.
- **Berkas:** `app/Support/Keuangan.php` (tambah `catatSistem`), `app/Support/Qris/SedekahQrisLayanan.php` (baru),
  `app/Exceptions/QrisException.php` (baru), `tests/Feature/SedekahQrisLayananTest.php` (baru).
- **Interfaces:**
  - `Keuangan::catatSistem(array $data, User $atasNama): Transaksi`: isi dan validasinya sama dengan `catat`, tetapi **tanpa**
    `Gate::authorize`. Dipakai hanya oleh pelunasan Sedekah QRIS. `catat` dan `catatSistem` berbagi satu fungsi privat, tanpa
    duplikasi logika.
  - `SedekahQrisLayanan::siap(): bool`: Setting `qris.rekening_id` menunjuk Rekening aktif berjenis Bank **dan** `qris.kategori_id`
    menunjuk Kategori Pemasukan aktif.
  - `SedekahQrisLayanan::buat(User $user, int $danaId, int $nominal, bool $sembunyikanNama): SedekahQris`
  - `SedekahQrisLayanan::lunasi(SedekahQris $s, string $sumber): Transaksi`
  - `SedekahQrisLayanan::batalkan(SedekahQris $s, User $oleh): void`
  - `SedekahQrisLayanan::simulasikan(SedekahQris $s, User $oleh): Transaksi`
- **Langkah:**
  1. Tes `SedekahQrisLayananTest` (setel Setting `qris.rekening_id` dan `qris.kategori_id` di `setUp`):
     - `test_buat_menyimpan_qr_dan_kedaluwarsa`: hasilnya status `menunggu`, `referensi` berawalan `SQ-`, `qr_content` dari
       `GerbangQris`, `kedaluwarsa_at` = sekarang + 15 menit.
     - `test_buat_menolak`: masing-masing melempar `QrisException` dengan pesan persis:
       - QRIS belum siap → `QRIS belum disiapkan pengurus.`;
       - Dana zakat atau nonaktif → `Tujuan tidak tersedia.`;
       - nominal 999 → `Nominal minimal Rp1.000.`;
       - nominal 10.000.001 → `Nominal QRIS paling banyak Rp10.000.000. Untuk nominal lebih besar, silakan transfer ke rekening di bawah.`;
       - sudah ada 3 yang menunggu dan belum kedaluwarsa → `Masih ada 3 QRIS yang menunggu pembayaran. Selesaikan atau batalkan dulu.`
     - `test_lunasi_mencatat_transaksi`: membuat Transaksi masuk (Dana pilihan, Rekening/Kategori setelan, nominal sama, tanggal
       hari ini WIB, keterangan `Sedekah QRIS SQ-…`, `dibuat_oleh` = jamaah), lalu status `lunas`, `lunas_at`, `sumber_lunas`, dan
       `transaksi_id` terisi.
     - `test_lunasi_dua_kali_tidak_dobel`: memanggil `lunasi` dua kali → satu Transaksi saja, dan panggilan kedua mengembalikan
       Transaksi yang sama.
     - `test_lunasi_menolak_kedaluwarsa_dan_batal`: pesan `QRIS ini sudah kedaluwarsa.` / `QRIS ini sudah dibatalkan.`.
     - `test_batalkan_hanya_pemilik_dan_menunggu`: user lain → `AuthorizationException`; yang sudah lunas → `QrisException`
       `QRIS ini sudah lunas.`.
     - `test_simulasi_hanya_bila_diizinkan`: `qris.simulasi` false → `QrisException` `Simulasi tidak tersedia.`; true + pemilik →
       lunas dengan `sumber_lunas` `simulasi`; true + user lain → `AuthorizationException`.
     - `test_catat_tetap_butuh_izin`: `Keuangan::catat` oleh user tanpa Peran tetap ditolak (regresi).
     Jalankan di VM; harus GAGAL.
  2. Implementasi:
     - `referensi` = `'SQ-'.Str::ulid()`.
     - `lunasi` memakai `DB::transaction` dengan `lockForUpdate` pada baris sedekah.
     - `sumber` hanya `simulasi` atau `bsi`.
     - Tanggal Transaksi = `now('Asia/Jakarta')->toDateString()`.
  3. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** semua tes lulus, dan `KeuanganCatatTest` lama tetap lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter SedekahQrisLayananTest`, lalu `sh scripts/vm-test.sh --filter KeuanganCatatTest`
- **Di luar cakupan:** endpoint kabar dari BSI (belum ada API).

### Task 4: Panel — Pengaturan QRIS dan daftar Sedekah QRIS

- **Tujuan:** Bendahara menyiapkan Rekening dan Kategori QRIS, dan pengurus keuangan melihat semua Sedekah QRIS.
- **Berkas:** `app/Filament/Pages/PengaturanQris.php` (+ view bila perlu, baru),
  `app/Filament/Resources/SedekahQris/` (resource read-only, baru), `app/Policies/SedekahQrisPolicy.php` (baru),
  `tests/Feature/PanelQrisTest.php` (baru).
- **Langkah:**
  1. Tes `PanelQrisTest`:
     - `test_pengaturan_qris_hanya_bendahara`: Bendahara bisa membuka dan menyimpan; Staf Keuangan dan Pimpinan → 403.
     - `test_pengaturan_menyimpan_setting`: isian `rekening_id` (opsi hanya Rekening aktif berjenis Bank) dan `kategori_id` (opsi
       hanya Kategori Pemasukan aktif) tersimpan ke `Setting` `qris.rekening_id` dan `qris.kategori_id`. Isian `dana_rekap_id`
       (Dana aktif bukan zakat) tersimpan ke `qris.dana_rekap_id`.
     - `test_daftar_sedekah_qris`: Bendahara, Staf Keuangan, dan Pimpinan melihat daftar; user tanpa Peran keuangan → 403. Tidak ada
       aksi create/edit/delete.
     - `test_nama_asli_terlihat_di_panel`: sedekah dengan `sembunyikan_nama` true tetap menampilkan nama user dan badge
       `Disembunyikan`.
     Jalankan di VM; harus GAGAL.
  2. Halaman `PengaturanQris`:
     - navigasi grup `Donasi`, judul `Pengaturan QRIS`;
     - isian berlabel `Rekening penerima QRIS`, `Kategori pemasukan`, `Dana untuk Rekap QRIS`;
     - deskripsi Section: `Sedekah QRIS dicatat ke Rekening dan Kategori ini. Rekap QRIS poster/kotak masuk ke Dana yang dipilih.`;
     - notifikasi `Pengaturan QRIS disimpan.`.
  3. Resource `SedekahQrisResource`:
     - label `Sedekah QRIS`, grup `Donasi`, hanya halaman List;
     - kolom: `Waktu` (created_at WIB), `Nama` (user.name, deskripsi `Disembunyikan` bila disembunyikan), `Tujuan` (dana.nama),
       `Nominal` (Rupiah), `Status` (`statusTampil()`, badge), `Sumber` (`visibleFrom('md')`);
     - filter status;
     - urut terbaru.

     `SedekahQrisPolicy`: `viewAny`/`view` = `bisaLihatKeuangan()`, sisanya false.
  4. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** keempat tes lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter PanelQrisTest`
- **Di luar cakupan:** tombol "Tandai lunas" manual (nanti bersama BSI asli).

### Task 5: Halaman publik — form Sedekah QRIS dan halaman bayar

- **Tujuan:** jamaah membuat QR dari halaman Donasi lalu melihat QR, hitung mundur, dan status.
- **Berkas:** `resources/views/pages/⚡donasi.blade.php`, `resources/views/pages/⚡sedekah-qris.blade.php` (baru), `routes/web.php`,
  `tests/Feature/SedekahQrisPublikTest.php` (baru).
- **Langkah:**
  1. Tes `SedekahQrisPublikTest`:
     - `test_tamu_melihat_ajakan_masuk`: `/donasi` sebagai tamu memuat `Sedekah lewat QRIS` dan
       `Masuk dengan Google untuk bersedekah lewat QRIS. Sedekah Anda tercatat atas nama Anda.`.
     - `test_qris_belum_siap`: login, Setting kosong → memuat `QRIS belum disiapkan pengurus.` dan tanpa form.
     - `test_form_buat_qris`: login → opsi Tujuan hanya Dana aktif bukan zakat. Toggle `Sembunyikan nama saya di Papan Sedekah`
       default mengikuti `users.sembunyikan_nama`. Submit `buatQris` → redirect ke `/sedekah/{referensi}`.
     - `test_galat_nominal_ditampilkan`: nominal 10.000.001 → galat di isian Nominal dengan pesan dari Task 3.
     - `test_halaman_bayar_hanya_pemilik`: user lain → 403, tamu → redirect ke login.
     - `test_halaman_bayar_menampilkan_qr`: memuat `<svg` (QR), `Rp50.000`, `Untuk Operasional` (nama Dana),
       `Pindai QR ini dengan aplikasi bank atau dompet digital.`, `Menunggu pembayaran…`, dan atribut hitung mundur berisi
       `kedaluwarsa_at` ISO-8601.
     - `test_status_lunas_dan_kedaluwarsa`: lunas → `Jazakallah khair, sedekah Anda sudah tercatat.` dan tautan ke Papan Sedekah;
       kedaluwarsa → `QR ini sudah kedaluwarsa. Silakan buat QRIS baru.`; dibatalkan → `Sedekah ini dibatalkan.`.
     - `test_tombol_simulasi`: `qris.simulasi` false → tombol `Simulasikan pembayaran (demo)` tidak ada, dan memanggil aksi
       `simulasikan` ditolak. True → tombol ada, dengan keterangan
       `Hanya di situs uji: menandai QR ini sudah dibayar tanpa uang sungguhan.`; klik → status lunas.
     - `test_batalkan_dari_halaman_bayar`: tombol `Batalkan` → status dibatalkan.
     Jalankan di VM; harus GAGAL.
  2. `⚡donasi.blade.php`: bagian baru **paling atas** (sebelum Kampanye) dengan heading `Sedekah lewat QRIS`.
     - Tamu: teks ajakan di atas + tombol `Masuk` ke `route('login')` (sesudah login kembali ke `/donasi`, dengan pola redirect
       yang sudah ada).
     - Login dan siap: isian `Tujuan`, `Nominal` (helperText
       `Rp1.000 sampai Rp10.000.000. Untuk nominal lebih besar, silakan transfer ke rekening di bawah.`), toggle, dan tombol
       `Buat QRIS`.
     - Galat `QrisException` ditampilkan di isian yang sesuai.
  3. Route `Route::livewire('/sedekah/{sedekah:referensi}', 'pages::sedekah-qris')->middleware('auth')->name('sedekah.qris')`.
     Halaman `⚡sedekah-qris`:
     - otorisasi pemilik (403);
     - judul `Bayar Sedekah`;
     - QR SVG dari `qr_content` via chillerlan (inline, dengan `aria-label` `QR sedekah Rp50.000`);
     - nominal besar, `Untuk {Dana}`, `Berlaku sampai HH:MM`, dan hitung mundur Alpine yang membaca `data-kedaluwarsa`;
     - `wire:poll.5s` selama menunggu dan belum kedaluwarsa;
     - tombol `Batalkan` dan tombol simulasi;
     - sesudah lunas, tautan `Lihat Papan Sedekah` ke `route('papan-sedekah')`. Route ini dibuat di Task 6; untuk sementara tulis
       `url('/papan-sedekah')`, lalu Task 6 menggantinya.
  4. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** semua tes lulus, dan `DonasiPublikTest` lama tetap lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter SedekahQrisPublikTest`, lalu `sh scripts/vm-test.sh --filter DonasiPublikTest`
- **Di luar cakupan:** unduh QR dan bagikan.

### Task 6: Papan Sedekah dan setelan akun

- **Tujuan:** peringkat bulanan, ditambah setelan dan riwayat Sedekah QRIS di halaman Akun.
- **Berkas:** `resources/views/pages/⚡papan-sedekah.blade.php` (baru), `app/Support/Qris/PapanSedekah.php` (baru), `routes/web.php`,
  `resources/views/pages/⚡akun.blade.php`, `resources/views/pages/⚡sedekah-qris.blade.php` (ganti url ke route),
  `resources/views/pages/⚡donasi.blade.php` (tautan), `tests/Feature/PapanSedekahTest.php` (baru), tes Akun yang rusak.
- **Interfaces:** `PapanSedekah::terajin(int $tahun, int $bulan, int $batas = 10): Collection<array{nama: string, hari: int}>`,
  `PapanSedekah::terbanyak(int $tahun, int $bulan, int $batas = 10): Collection<array{nama: string}>`,
  `PapanSedekah::hambaAllah(int $tahun, int $bulan): int` (jumlah sedekah tersembunyi).
- **Langkah:**
  1. Tes `PapanSedekahTest`:
     - `test_terajin_menghitung_hari_berbeda`: A lunas 3 kali di 2 tanggal, B 1 kali → A (2 hari) di atas B (1 hari).
     - `test_terbanyak_urut_total_tanpa_nominal`: A total 30.000, B 50.000 → B di atas A, dan halaman tidak memuat `30.000` maupun
       `50.000`.
     - `test_disembunyikan_tidak_ikut_peringkat`: sedekah `sembunyikan_nama` tidak menambah peringkat pemiliknya dan dihitung di
       `hambaAllah`. Halaman memuat `Hamba Allah: 2 sedekah bulan ini`.
     - `test_hanya_lunas_bulan_ini`: menunggu, dibatalkan, dan lunas bulan lalu tidak dihitung.
     - `test_halaman_papan_publik`: `/papan-sedekah` 200 untuk tamu; memuat `Papan Sedekah`, `Terajin`, `Terbanyak`, dan nama bulan
       (`November 2026`); keadaan kosong `Belum ada sedekah QRIS bulan ini.`; catatan
       `Hanya Sedekah QRIS di website yang dihitung.`.
     - `test_setelan_akun_sembunyikan_nama`: di `/akun` toggle `Selalu sembunyikan nama saya di Papan Sedekah` menyimpan
       `users.sembunyikan_nama`.
     - `test_riwayat_sedekah_qris_di_akun`: `/akun` memuat bagian `Riwayat Sedekah QRIS` berisi sedekah milik user itu saja
       (tanggal, tujuan, nominal, status), dengan tautan ke halaman bayar bila masih menunggu.
     Jalankan di VM; harus GAGAL.
  2. Implementasi:
     - `PapanSedekah` dengan query agregat (tanpa N+1). Urutan seri: nilai sama → yang lebih dulu mencapai nilai itu (min
       `lunas_at`) di atas. Nama = `users.name`.
     - Route `/papan-sedekah` (`papan-sedekah`) dengan tab Alpine.
     - Tautan `Lihat Papan Sedekah` di bagian Sedekah QRIS halaman Donasi.
  3. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** semua tes lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter PapanSedekahTest`, lalu `sh scripts/vm-test.sh --filter DataDiriTest`
- **Di luar cakupan:** papan per tahun dan menu navigasi utama (cukup tautan dari Donasi).

### Task 7: Rekap QRIS poster/kotak dan pengingat Dasbor

- **Tujuan:** perekap mencatat QRIS poster/kotak per periode tanpa celah tanggal.
- **Berkas:** `app/Support/Qris/RekapQrisLayanan.php` (baru), `app/Filament/Resources/RekapQris/` (List + aksi `rekap`, baru),
  `app/Policies/RekapQrisPolicy.php` (baru), `app/Filament/Widgets/PengingatRekapQris.php` (baru),
  `tests/Feature/RekapQrisTest.php` (baru).
- **Interfaces:** `RekapQrisLayanan::mulaiBerikutnya(): ?CarbonImmutable` (null bila belum pernah rekap),
  `RekapQrisLayanan::totalWeb(CarbonImmutable $mulai, CarbonImmutable $sampai): int`,
  `RekapQrisLayanan::simpan(?string $mulai, string $sampai, int $totalAplikasi, int $danaId, User $oleh): RekapQris`.
- **Langkah:**
  1. Tes `RekapQrisTest` (setel Setting QRIS di `setUp`):
     - `test_rekap_pertama_bebas_memilih_mulai`: tanpa rekap sebelumnya, `mulai` diisi pengguna.
     - `test_rekap_berikutnya_mulai_otomatis`: rekap terakhir sampai 19 Nov → `mulaiBerikutnya()` = 20 Nov. Mengirim `mulai` lain
       diabaikan (yang dipakai tetap 20 Nov).
     - `test_sampai_paling_lambat_kemarin`: `sampai` = hari ini → `QrisException` `Tanggal akhir paling lambat kemarin.`;
       `sampai` < `mulai` → `Tanggal akhir tidak boleh sebelum tanggal awal.`.
     - `test_total_web_dikurangkan`: Sedekah QRIS lunas 5.120.000 di periode itu dan total aplikasi 8.450.000 → `sisa` 3.330.000,
       dan satu Transaksi masuk 3.330.000 ke Dana pilihan, Rekening/Kategori setelan, tanggal = `sampai`, keterangan
       `Infaq QRIS poster/kotak, 20 Nov 2026 – 26 Nov 2026`.
     - `test_total_lebih_kecil_ditolak`: total < total web → `QrisException`
       `Total tidak boleh lebih kecil dari Sedekah QRIS yang sudah tercatat (Rp5.120.000).`.
     - `test_sisa_nol_tanpa_transaksi`: total = total web → rekap tersimpan, `transaksi_id` null.
     - `test_izin_rekap`: Bendahara dan Staf Keuangan boleh; Pimpinan hanya melihat; tanpa Peran keuangan → 403.
     - `test_halaman_menampilkan_hitungan`: form aksi `rekap` menampilkan `Sudah tercatat dari web` dan
       `Sisa = QRIS poster/kotak` yang berubah saat `sampai`/total diisi. `mulai` lebih dari 7 hari lalu → teks peringatan
       `Tanggal awal sudah lebih dari 7 hari lalu. Pastikan histori aplikasi merchant masih mencakup tanggal itu.`.
     - `test_pengingat_dasbor`: belum pernah rekap → widget memuat `QRIS poster/kotak belum pernah direkap.`; rekap terakhir sampai
       20 Nov dan hari ini 27 Nov → `QRIS poster/kotak belum direkap sejak 21 Nov 2026 (6 hari).`; sudah sampai kemarin → widget
       tidak tampil. Hanya untuk Bendahara dan Staf Keuangan.
     Jalankan di VM; harus GAGAL.
  2. Implementasi:
     - `simpan` dalam `DB::transaction`, memakai `Keuangan::catat` (dengan izin pengguna) bila `sisa` > 0.
     - Indeks unik `mulai` mencegah dobel.
     - Resource `Rekap QRIS` (grup `Donasi`):
       - kolom `Periode`, `Total aplikasi`, `Dari web`, `Sisa`, `Dana`, `Pembuat`;
       - aksi header `rekap` berlabel `Rekap periode baru` dengan isian `Mulai` (nonaktif bila otomatis, helperText
         `Otomatis: sehari sesudah rekap terakhir.`), `Sampai`, `Total QRIS di aplikasi BYOND Merchant`, `Dicatat ke Dana`
         (default Setting `qris.dana_rekap_id`), plus teks hitungan langsung.
     - Rekap tidak bisa diubah atau dihapus. Salah ketik dikoreksi lewat Koreksi Transaksi; tulis di modalDescription:
       `Rekap tidak bisa diubah. Bila salah ketik, koreksi Transaksi-nya di menu Transaksi.`.
  3. Jalankan tes di VM; harus LULUS.
- **Kriteria selesai:** semua tes lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter RekapQrisTest`
- **Di luar cakupan:** baris relawan, unggah Excel.

### Task 8: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh) dan lint Pint lewat skrip yang sama (skill vm-test).
- **Kriteria selesai:** 0 failed dan Pint bersih; angka passed/skipped dicatat di log.

## Butuh pemilik

- Pengajuan API BSI ke cabang (sandbox, kabar QR statis, biaya, histori BYOND, ekspor Excel).
- Sesudah deploy uji: coba alur demo di HP (login → Donasi → Buat QRIS → Simulasikan → Papan Sedekah → panel Sedekah QRIS).

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->
- Task 1: SELESAI | commit e3becaa | `sh scripts/vm-test.sh --filter QrisSkemaTest` → Tests: 5 passed (44 assertions) | merah dulu: 5 failed (tabel/kolom belum ada dan Class "App\Models\SedekahQris" not found)
- Task 2: SELESAI | commit a1c1c48 | `sh scripts/vm-test.sh --filter PayloadQrisTest && sh scripts/vm-test.sh --filter BsiTiruanTest` → PayloadQrisTest: Tests: 3 passed (9 assertions); BsiTiruanTest: Tests: 2 passed (26 assertions) | merah dulu: 3 failed + 2 failed (kelas PayloadQris, BsiTiruan, dan interface GerbangQris belum ada)
- Task 3: SELESAI | commit e6f4a89 | `sh scripts/vm-test.sh --filter SedekahQrisLayananTest && sh scripts/vm-test.sh --filter KeuanganCatatTest` → SedekahQrisLayananTest: Tests: 8 passed (55 assertions); KeuanganCatatTest: Tests: 22 passed (133 assertions) | merah dulu: 7 failed, 1 passed (Target class [App\Support\Qris\SedekahQrisLayanan] does not exist)
- Task 4: SELESAI | commit a9dcd7b | `sh scripts/vm-test.sh --filter PanelQrisTest` → Tests: 4 passed (247 assertions) | merah dulu: 4 failed (Class "App\Filament\Pages\PengaturanQris" not found, Class "App\Filament\Resources\SedekahQris\SedekahQrisResource" not found); implementasi d15bdf7
- Task 5: SELESAI | commit 2d21ee4 | `sh scripts/vm-test.sh --filter SedekahQrisPublikTest && sh scripts/vm-test.sh --filter DonasiPublikTest` → SedekahQrisPublikTest: Tests: 9 passed (122 assertions); DonasiPublikTest: Tests: 15 passed (234 assertions) | merah dulu: 9 failed (bagian Sedekah lewat QRIS belum ada dan Route [sedekah.qris] not defined)
- Task 6: SELESAI | commit 3e46e55 | `sh scripts/vm-test.sh --filter PapanSedekahTest && sh scripts/vm-test.sh --filter DataDiriTest` → PapanSedekahTest: Tests: 7 passed (73 assertions); DataDiriTest: Tests: 21 passed (254 assertions) (plus SedekahQrisPublikTest: 9 passed, DonasiPublikTest: 15 passed) | merah dulu: 7 failed (Class "App\Support\Qris\PapanSedekah" not found dan Route [papan-sedekah] not defined); tes 8e6eee6
- Task 7: SELESAI | commit a53cec1 | `sh scripts/vm-test.sh --filter RekapQrisTest` → Tests: 9 passed (204 assertions) (plus DasborTest: Tests: 3 passed (102 assertions)) | merah dulu: 9 failed (Target class [App\Support\Qris\RekapQrisLayanan] does not exist, Class "App\Filament\Resources\RekapQris\RekapQrisResource" not found, Class "App\Filament\Widgets\PengingatRekapQris" not found); tes awal 31de7d1, implementasi f8a67fd
- Task 8: SELESAI | commit d6d7c21 | `sh scripts/vm-test.sh` → Tests: 687 passed (8663 assertions), 0 skipped, 0 failed (51.20s); Pint PASS (270 files) | suite penuh dan lint Pint bersih di VM

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->
- R1 (Kecil): simulasi hanya dijaga `QRIS_SIMULASI` (default false); deploy uji memakai `APP_ENV=production`, jadi penjaga
  `isProduction()` tidak bisa dipakai → `.env.example` mencatat `QRIS_GERBANG`/`QRIS_SIMULASI`; go-live Hostinger: jangan
  isi `QRIS_SIMULASI`, dan sembunyikan atau tunda Sedekah QRIS sampai BSI asli (gerbang tiruan membuat QR yang tidak bisa
  dibayar) | status: selesai (catatan go-live)
- R2 (Kecil, untuk BSI asli): `lunasi()` menolak sedekah yang sudah kedaluwarsa; kabar lunas BSI yang telat datang harus
  tetap tercatat → putuskan saat menulis gerbang BSI asli | status: terbuka
- R3 (Kecil): kueri "Dana aktif non-zakat" ditulis empat kali (`RekapQrisLayanan`, `PengaturanQris`, `⚡donasi`, cek di dua
  layanan); `'Asia/Jakarta'` tersebar; sumber lunas berupa string; warna badge mencocokkan teks label; galat dipetakan ke
  kolom lewat awalan pesan → rapikan saat menyentuh berkas itu lagi | status: terbuka
- R4 (Kecil): Rekap memilih Dana dari setelan `qris.dana_rekap_id` (bisa diganti Bendahara), spek menyebut Infaq Umum; tanggal
  awal rekap pertama bebas diisi; Transaksi rekap bertanggal akhir periode sehingga gagal bila bulannya sudah ditutup buku
  | status: diterima (sesuai rencana)
- R5 (Kecil, di luar cakupan): `composer audit` menemukan 6 advisori di paket Symfony bawaan (html-sanitizer, http-kernel,
  mailer, routing; perbaikan di 7.4.24/8.1.12) → naikkan versi patch di tahap terpisah | status: selesai (`26574bb`, Symfony 8.2.0, 2026-11-30)

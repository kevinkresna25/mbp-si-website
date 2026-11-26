# QR Sedekah dari QRIS statis masjid, penjelasan Papan Sedekah, data contoh — rencana

- **Branch:** `qris-statis` (dibuat Claude dari `main` `bfb8a21`)
- **Status:** selesai (head `d2a8f56`; VM 703 lulus, 10193 asersi, Pint 274 berkas; Claude memeriksa ulang di VM)
- **Keputusan sumber:** pemilik 2026-11-26 sesudah mencoba demo QRIS dinamis ("ikut saranmu"):
  - Q1: QR di halaman bayar dibuat dari QRIS statis masjid supaya bisa dibayar sungguhan. Website tetap tidak tahu kapan QR
    dibayar (itu butuh API BSI), jadi pelunasan di situs uji tetap lewat tombol Simulasikan pembayaran.
  - Q2: bila go-live sebelum API BSI ada, Sedekah QRIS web disembunyikan di produksi. Ini dicatat untuk go-live dan tidak
    dikerjakan di sini.
  - Q3: penjelasan satu baris untuk Terajin dan Terbanyak, dan data contoh jamaah untuk Papan Sedekah.
  - **Tanpa tulisan "uji", "demo", atau "simulasi" tambahan di halaman.** Teks yang sudah ada tidak diubah, kecuali yang disebut
    task.
- Rencana sebelumnya (pola kode, aturan): `docs/implementation/2026-11-26-qris-dinamis-plan.md`.

## Konteks untuk AG

QRIS statis masjid adalah teks EMVCo (diawali `000201010211`) yang tercetak sebagai QR di poster. Dari teks itu website membuat
QR dinamis: tag `01` diganti `12`, nominal ditaruh di tag `54`, lalu CRC tag `63` dihitung ulang. Uangnya masuk ke rekening
merchant masjid, sama seperti orang memindai poster. Teks QRIS statis disimpan Bendahara lewat panel di `Setting`
`qris.statis`, **tidak pernah di repo, tes, atau log**. Tes memakai teks QRIS buatan (lihat Task 1).

Baca dulu: `app/Support/Qris/{PayloadQris,BsiTiruan,GerbangQris,SedekahQrisLayanan,PapanSedekah}.php`,
`app/Providers/AppServiceProvider.php`, `config/qris.php`, `app/Filament/Pages/PengaturanQris.php`,
`resources/views/pages/{⚡sedekah-qris,⚡papan-sedekah}.blade.php`, `database/seeders/DonasiContohSeeder.php` (pola seeder contoh),
`tests/Feature/{BsiTiruanTest,SedekahQrisLayananTest,SedekahQrisPublikTest,PanelQrisTest,PapanSedekahTest}.php`,
`tests/Unit/PayloadQrisTest.php`.

Aturan:

- **Satu perintah shell per panggilan alat**, tanpa `;`, `&&`, atau `|` (kecuali di dalam string `ssh vmtest`). Mulai dengan
  `git branch --show-current`, lalu `git status` di panggilan terpisah. `git branch -a` dan `git bundle list-heads` tidak
  diizinkan. Untuk mencari teks, pakai satu `Select-String` biasa per panggilan, tanpa subekspresi. Satu perintah yang ditolak
  menghentikan seluruh run.
- Commit memakai conventional commits, tanpa atribusi AI dan tanpa push. Tes ditulis dulu, gagal, lalu lulus, di VM.
- Tanpa paket baru. Uang integer rupiah, zona waktu `Asia/Jakarta`. Semua Transaksi lewat `Keuangan`.
- Teks pengguna berbahasa Indonesia dengan sapaan **Anda**. **Teks yang ditulis di rencana ini dipakai persis.**
- Panel memakai Filament 5 (`/filamentphp/filament/v5.1.1` di context7, dipanggil langsung sebagai alat MCP; jangan membaca
  berkas di `~/.gemini/antigravity-cli/`). `modern-web-guidance` **dilewati** (review UI oleh Claude).
- Jangan memakai nama, nomor, NMID, atau email orang/merchant asli di kode dan tes.
- Hanya berkas yang disebut task (ditambah tes yang rusak karena perubahan task itu) yang boleh diubah. Temuan lain ditulis di
  log.

## Task

### Task 1: Gerbang QRIS statis masjid

- **Tujuan:** gerbang `statis` yang membuat QR bernominal dari QRIS statis di `Setting` `qris.statis`, dan isian teks itu di
  Pengaturan QRIS.
- **Berkas:** `app/Support/Qris/PayloadQris.php`, `app/Support/Qris/QrisStatisMasjid.php` (baru),
  `app/Providers/AppServiceProvider.php`, `config/qris.php`, `app/Support/Qris/SedekahQrisLayanan.php`,
  `resources/views/pages/⚡sedekah-qris.blade.php` (hanya `bisaSimulasi`), `app/Filament/Pages/PengaturanQris.php`,
  `.env.example`, `tests/Unit/PayloadQrisTest.php`, `tests/Feature/QrisStatisMasjidTest.php` (baru),
  `tests/Feature/PanelQrisTest.php`, `tests/Feature/SedekahQrisLayananTest.php`.
- **Teks QRIS statis untuk tes** (buatan, bukan merchant asli): susun dengan `PayloadQris::susun([...])` dari tag
  `00`=`01`, `01`=`11`, `26`=`tlv('00','ID.CO.BANKBSI.WWW').tlv('01','936004510000000001').tlv('02','000000000000001').tlv('03','URE')`,
  `51`=`tlv('00','ID.CO.QRIS.WWW').tlv('02','ID0000000000001').tlv('03','URE')`, `52`=`8661`, `53`=`360`, `58`=`ID`,
  `59`=`MASJID CONTOH`, `60`=`SURABAYA`, `61`=`60000`. Simpan sebagai helper di tes.
- **Langkah:**
  1. Tes unit `PayloadQrisTest` (tambahan):
     - `test_urai_membaca_tag_dan_memeriksa_crc`: `PayloadQris::urai($statis)` mengembalikan map tag→nilai (tanpa `63`) yang
       sama dengan masukan `susun`.
     - `test_urai_menolak_crc_salah`: karakter terakhir diubah → `InvalidArgumentException`.
     - `test_urai_menolak_teks_rusak`: `'abc'`, string kosong, dan panjang tag yang melebihi sisa teks → `InvalidArgumentException`.
     - `test_dari_statis`: `PayloadQris::dariStatis($statis, 25000)` → hasil `urai` punya `01`=`12`, `54`=`25000`, tag
       `26`, `51`, `52`, `53`, `58`, `59`, `60`, `61` sama persis dengan statis, tanpa tag `55`, `56`, `57`, `62`; CRC sah.
     - `test_dari_statis_menolak_yang_bukan_statis`: teks dengan `01`=`12` → `InvalidArgumentException`.
     - `test_dari_statis_membuang_tip_dan_nominal_lama`: statis yang memuat `54`=`1000` dan `55`=`01` → hasil `54`=nominal baru,
       tanpa `55`.
  2. Implementasikan di `PayloadQris`:
     - `public static function urai(string $payload): array` (map `string` tag 2 digit → nilai). Teks harus diakhiri `6304`
       + 4 hex, dan CRC harus sama dengan `crc16` atas semua karakter sebelum 4 hex terakhir. Setiap blok dibaca tag 2 digit +
       panjang 2 digit; panjang yang tidak muat → `InvalidArgumentException('Teks QRIS tidak valid.')`. Tag `63` tidak ikut
       hasil.
     - `public static function dariStatis(string $statis, int $nominal): string`: `urai`; tag `01` harus `11` (selain itu
       `InvalidArgumentException('Teks ini bukan QRIS statis.')`); buang `54`, `55`, `56`, `57`, `62`; set `01`=`12` dan
       `54`=`(string) $nominal`; kembalikan `susun(...)`. Tag `62` (referensi) sengaja tidak dipasang: tanpa API BSI
       referensi tidak dipakai, dan panjang referensi website (29) melebihi batas 25 karakter tag `62`/`05`.
  3. Tes `QrisStatisMasjidTest`:
     - `test_membuat_qr_dari_setelan`: `Setting::put('qris.statis', $statis)`, `config(['qris.gerbang' => 'statis'])`;
       `app(GerbangQris::class)->buatQr($sedekah)` sama dengan `PayloadQris::dariStatis($statis, $sedekah->nominal)`.
     - `test_layanan_belum_siap_tanpa_teks_statis`: gerbang `statis`, Rekening/Kategori QRIS terisi, `qris.statis` kosong →
       `SedekahQrisLayanan::siap()` = `false`; setelah diisi → `true`.
     - `test_simulasi_boleh_di_gerbang_statis`: `config(['qris.simulasi' => true, 'qris.gerbang' => 'statis'])` →
       `simulasikan()` melunasi sedekah milik user itu.
  4. Implementasikan:
     - `QrisStatisMasjid implements GerbangQris`: `buatQr` = `PayloadQris::dariStatis((string) Setting::get('qris.statis'),
       $sedekah->nominal)`; bila setelan kosong atau tidak valid → `QrisException('QRIS belum disiapkan pengurus.')`.
     - Binding di `AppServiceProvider`: `'statis' => $this->app->make(QrisStatisMasjid::class)`.
     - `SedekahQrisLayanan::siap()`: bila `config('qris.gerbang') === 'statis'`, `Setting::get('qris.statis')` juga harus
       terbaca oleh `PayloadQris::urai` dengan tag `01`=`11`.
     - Simulasi (`SedekahQrisLayanan::simulasikan` dan `bisaSimulasi` di `⚡sedekah-qris`): diizinkan bila `qris.simulasi`
       true **dan** gerbang `tiruan` atau `statis`. Gerbang lain (mis. `bsi`) tetap ditolak; tes lama yang memakai `bsi` tetap
       lulus.
     - `config/qris.php`: komentar satu baris di atas `gerbang`: `// tiruan | statis (QR dari QRIS statis masjid) | bsi kelak`.
       `.env.example`: komentar QRIS menyebut `statis`.
  5. Tes `PanelQrisTest` (tambahan) `test_simpan_teks_qris_statis`: Bendahara mengisi `statis` dengan teks tes → tersimpan di
     `Setting` `qris.statis`, dan halaman menampilkan `Terbaca: MASJID CONTOH, SURABAYA`. Teks rusak → galat validasi
     `Teks QRIS tidak terbaca. Salin ulang dari aplikasi pemindai QR.`; teks dinamis (`01`=`12`) → galat
     `Teks ini bukan QRIS statis.`; kosong → boleh (setelan dihapus/dikosongkan).
  6. Implementasikan di `PengaturanQris`: `Textarea::make('statis')` label `Teks QRIS statis masjid`, `rows(3)`, helper
     `Pindai QR poster QRIS masjid dengan aplikasi pemindai QR biasa (bukan aplikasi bank), lalu tempel teksnya di sini. Diawali 000201.`
     Bila setelan tersimpan terbaca, tampilkan di bawahnya `Terbaca: <tag 59>, <tag 60>` (Filament `Text` atau `helperText`).
     Validasi dengan `PayloadQris::urai` dan cek `01`=`11` memakai teks galat di langkah 5. Teks disimpan setelah `trim` dan
     menghapus semua spasi/baris baru.
  7. Jalankan `sh scripts/vm-test.sh --filter PayloadQrisTest`, `--filter QrisStatisMasjidTest`, `--filter PanelQrisTest`,
     `--filter SedekahQrisLayananTest`, `--filter SedekahQrisPublikTest`. Commit.
- **Selesai bila:** kelima perintah lulus di VM.

### Task 2: Penjelasan Papan Sedekah dan data contoh

- **Tujuan:** pengunjung paham arti tab, dan Papan Sedekah di situs uji punya isi yang wajar.
- **Berkas:** `resources/views/pages/⚡papan-sedekah.blade.php`, `database/seeders/SedekahQrisContohSeeder.php` (baru),
  `tests/Feature/PapanSedekahTest.php`, `tests/Feature/SedekahQrisContohSeederTest.php` (baru).
- **Langkah:**
  1. Tes `PapanSedekahTest` (tambahan) `test_penjelasan_tab`: halaman memuat
     `Diurutkan dari jumlah hari bersedekah bulan ini.` (panel Terajin) dan
     `Diurutkan dari total sedekah bulan ini. Nominal tidak ditampilkan.` (panel Terbanyak).
  2. Tambahkan kedua kalimat sebagai satu paragraf kecil di atas daftar pada panel tab masing-masing, gaya teks sekunder yang
     sudah ada di halaman itu.
  3. Tes `SedekahQrisContohSeederTest`:
     - `test_membuat_jamaah_dan_sedekah_contoh`: dengan Rekening Bank aktif, Kategori pemasukan aktif, `Setting`
       `qris.rekening_id`/`qris.kategori_id` terisi, dan Dana aktif non-zakat → seeder membuat 10 user
       `jamaah{1..10}.contoh@example.com` tanpa peran; tiap sedekah berstatus `lunas`, `sumber_lunas` = `simulasi`, punya
       Transaksi (lewat `Keuangan::catatSistem`) dengan tanggal = tanggal `lunas_at`, semuanya di bulan berjalan dan tidak
       melewati hari ini; `PapanSedekah::terajin` dan `terbanyak` bulan ini berisi 8 nama (jamaah 1–8) tanpa duplikat (jamaah 3 yang
       menyembunyikan satu sedekahnya tetap masuk peringkat); `PapanSedekah::hambaAllah` > 0.
     - `test_dijalankan_dua_kali_tidak_menggandakan`: dijalankan dua kali → jumlah user contoh tetap 10 dan jumlah sedekah tidak
       bertambah.
     - `test_dilewati_bila_qris_belum_disiapkan`: tanpa setelan QRIS → tidak membuat apa pun (pesan `warn`).
     - Tes memakai `Carbon::setTestNow` pada tanggal 20 suatu bulan dan pada tanggal 1 (semua sedekah jatuh di tanggal 1).
  4. Implementasikan `SedekahQrisContohSeeder` (tidak didaftarkan di `DatabaseSeeder`, sama seperti seeder contoh lain):
     - Lewati dengan `warn` bila `jamaah1.contoh@example.com` sudah ada, atau bila `SedekahQrisLayanan::siap()` false.
     - Nama jamaah fiktif umum (nama depan + nama belakang, bukan tokoh publik), mis. `Ahmad Fauzi`, `Siti Rahmawati`,
       `Budi Santoso`, `Dewi Lestari`, `Rizky Pratama`, `Nur Aini`, `Hendra Wijaya`, `Fitri Handayani`, `Agus Salim`,
       `Lina Marlina`.
     - Pola tetap (tanpa acak): jamaah ke-n bersedekah pada `n` sampai `n+5` hari berbeda di bulan berjalan (hari
       dibatasi ≤ hari ini, tanggal sama digabung), nominal kelipatan Rp5.000 antara Rp5.000 dan Rp500.000 yang berbeda
       antarjamaah supaya urutan Terbanyak tidak sama dengan Terajin. Jamaah 9 dan 10 menyembunyikan nama pada semua
       sedekahnya, jamaah 3 pada satu sedekahnya.
     - Dana tujuan: Dana aktif non-zakat bergiliran. `lunas_at` = tanggal itu pukul 07:00–21:00 WIB, `kedaluwarsa_at` =
       `created_at` + 15 menit, `qr_content` = hasil gerbang aktif, `referensi` = `SQ-` + ULID.
  5. Jalankan `sh scripts/vm-test.sh --filter PapanSedekahTest` dan `--filter SedekahQrisContohSeederTest`. Commit.
- **Selesai bila:** kedua perintah lulus di VM.

### Task 3: Suite penuh

- Jalankan `sh scripts/vm-test.sh` (suite penuh + Pint). Perbaiki yang rusak karena Task 1–2 saja. Catat hasil di log.

## Butuh pemilik

- Rekening tujuan QRIS: QRIS statis yang diberikan pemilik milik rekening **Pembangunan**. Semua Sedekah QRIS web (Dana apa pun)
  akan masuk ke rekening itu. Pemilik/Bendahara memutuskan apakah ada QRIS lain untuk infaq umum.
- Go-live: Sedekah QRIS web disembunyikan di produksi sampai API BSI ada (keputusan Q2), dan `QRIS_SIMULASI` tidak diisi.

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->
- Task 1: SELESAI | commit 5d91ae7 | `sh scripts/vm-test.sh --filter PayloadQrisTest && sh scripts/vm-test.sh --filter QrisStatisMasjidTest && sh scripts/vm-test.sh --filter PanelQrisTest && sh scripts/vm-test.sh --filter SedekahQrisLayananTest && sh scripts/vm-test.sh --filter SedekahQrisPublikTest` → PayloadQrisTest: Tests: 9 passed (43 assertions); QrisStatisMasjidTest: Tests: 3 passed (20 assertions); PanelQrisTest: Tests: 5 passed (292 assertions); SedekahQrisLayananTest: Tests: 8 passed (55 assertions); SedekahQrisPublikTest: Tests: 9 passed (122 assertions) | merah dulu (606bd90): 6 failed + 3 failed + 1 failed (urai/dariStatis, gerbang statis, field statis belum ada); normalisasi qris.statis menghapus spasi tepi dan baris baru/tab sambil mempertahankan spasi internal tag 59/60
- Task 2: BLOCKED | (1) `DonasiContohSeeder` sudah membuat `jamaah1.contoh@example.com` dan `jamaah2.contoh@example.com` (sudah ada di situs uji), sehingga syarat lewati bila `jamaah1.contoh@example.com` sudah ada akan selalu melewati `SedekahQrisContohSeeder`: pilih (A) memakai prefix email lain (mis. `sedekah{1..10}.contoh@example.com`) dan guard `SedekahQris::query()->exists()`, atau (B) tetap `jamaah{1..10}.contoh@example.com` dengan guard `SedekahQris::query()->exists()` dan memakai ulang user dari `DonasiContohSeeder`? (2) Pada `Carbon::setTestNow` tanggal 1 dengan "tanggal sama digabung", jamaah 3 hanya tersisa 1 sedekah sehingga jika disembunyikan tidak masuk 8 nama peringkat: pilih (A) gabung per kombinasi `(tanggal, sembunyikan_nama)` agar jamaah 3 punya 1 tampil + 1 tersembunyi di tanggal 1, atau (B) jamaah 3 hanya menyembunyikan 1 sedekah bila setelah penggabungan tersisa >1 sedekah? (3) Apakah pola "`n` sampai `n+5` hari berbeda" berarti tanggal `n..n+5` (masing-masing 6 hari pada tanggal 20, seri diurutkan `pertama_at`) atau jumlah hari yang berbeda antarjamaah?
- Jawaban Claude untuk BLOCKED Task 2 (berlaku di atas langkah Task 2):
  1. Email user contoh `sedekah{1..10}.contoh@example.com`. Seeder dilewati (warn) bila `sedekah1.contoh@example.com` sudah
     ada. **Jangan** memakai guard `SedekahQris::query()->exists()`, karena situs uji sudah punya sedekah milik pemilik.
     Tes `test_membuat_jamaah_dan_sedekah_contoh` dan `test_dijalankan_dua_kali_tidak_menggandakan` memakai email ini.
  2. Pilihan (B): jamaah 3 menyembunyikan satu sedekahnya hanya bila setelah penggabungan punya lebih dari satu sedekah.
     Pada tanggal 1, peringkat cukup berisi jamaah yang punya sedekah tidak tersembunyi (tes tanggal 1 memeriksa: semua sedekah
     bertanggal 1, `hambaAllah` > 0, tidak ada nama jamaah 9 dan 10 di peringkat).
  3. Pola pasti: jamaah `n` (1–8) bersedekah pada `11 − n` hari: tanggal `1 + 2k + ((n + 1) mod 2)` untuk
     `k = 0 … 10 − n`, dibatasi ≤ hari ini (tanggal yang lewat dibuang, tanggal sama digabung). Nominal tiap sedekah jamaah
     `n` = Rp5.000 × n². Jamaah 9 dan 10: tanggal 2 dan 4 (dibatasi sama), Rp50.000 per sedekah, semuanya disembunyikan.
     Pada tanggal 20 tes cukup memeriksa: Terajin peringkat 1 = jamaah 1, Terbanyak peringkat 1 = jamaah 7 (total
     Rp980.000), dan kedua daftar berisi 8 nama.
- Task 2: SELESAI | commit d08c2bb | `sh scripts/vm-test.sh --filter PapanSedekahTest && sh scripts/vm-test.sh --filter SedekahQrisContohSeederTest` → PapanSedekahTest: Tests: 8 passed (89 assertions); SedekahQrisContohSeederTest: Tests: 5 passed (1415 assertions) | merah dulu (5ad8a03): 1 failed + 5 failed (penjelasan tab & SedekahQrisContohSeeder belum ada); impl 9ba6e0b; tanggal melewati hari ini diturunkan ke hari ini lalu digabung agar pada tanggal 1 hambaAllah > 0
- Task 3: SELESAI | commit 51362e6 | `sh scripts/vm-test.sh` → Tests: 703 passed (10193 assertions), Pint: PASS 274 files | putaran awal (4825879) gagal Pint single_quote di tests/Feature/PanelQrisTest.php:415 dari Task 1; diperbaiki lalu suite penuh + Pint lulus

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->
- R1 (Kecil): Task 2 BLOCKED karena email `jamaah1.contoh` sudah dipakai `DonasiContohSeeder` dan pola hari ambigu → dijawab
  Claude di log (`sedekah{n}.contoh`, pola pasti) | status: selesai (`55045c0`)

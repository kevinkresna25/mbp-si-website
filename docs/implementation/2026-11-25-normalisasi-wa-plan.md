# Normalisasi nomor WhatsApp — rencana

- **Branch:** `normalisasi-wa` (dibuat Claude dari `main` `2fe6815`)
- **Status:** selesai (Task 1, R1–R2), di `main` `461cf0e`, deploy uji 2026-11-25
- **Keputusan sumber:** pemilik 2026-11-25: telepon rumah ditolak; nomor luar negeri diterima.

## Konteks untuk AG

Laravel 13, Filament 5 (`/panel`), Livewire 4. Nomor WA Jamaah dinormalkan di satu tempat:
`App\Support\DataJamaah::normalisasiWa` (dipakai `/akun` lewat `simpanDataDiri`, form panel `JamaahForm`, seeder).
Fungsi itu sekarang membuang semua selain angka, sehingga beberapa tulisan tersimpan salah tanpa peringatan
(`+62 0812 3456 789` → `6208123456789`, `0062 812…` → `620628…`, `08O123456789` → huruf O hilang) dan telepon rumah
`031 7412345` diterima. Baca dulu `app/Support/DataJamaah.php`, `app/Filament/Resources/Jamaah/Schemas/JamaahForm.php`,
`app/Filament/Resources/Jamaah/Tables/JamaahTable.php`, `tests/Feature/DataJamaahTest.php`.

Aturan: commit conventional commits tanpa atribusi AI; tanpa push. Tes ditulis dulu, gagal, lalu lulus, di VM. Tanpa
paket baru. Teks pengguna bahasa Indonesia. Hanya berkas yang disebut task; temuan lain di log. Nomor di tes palsu.
context7 dipanggil langsung sebagai alat MCP; jangan membaca berkas di `~/.gemini/antigravity-cli/`.
`modern-web-guidance` dilewati.

## Review Focus

1. Nilai tersimpan (`628…` maupun `+65…`) bila dimasukkan lagi ke `normalisasiWa` hasilnya sama, supaya simpan ulang di
   `/akun` dan form edit panel tidak ditolak.
2. Semua gaya tulis di daftar tes juga lolos di form panel (aturan bawaan `->tel()` Filament lebih ketat).
3. Dua nomor dalam satu isian ditolak, tidak digabung.

## Task

### Task 1: Nomor WA dibaca dengan benar

- **Tujuan:** tiap gaya tulis nomor HP tersimpan satu bentuk; yang tidak jelas ditolak dengan pesan.
- **Berkas:** `app/Support/DataJamaah.php`, `app/Filament/Resources/Jamaah/Schemas/JamaahForm.php`,
  `app/Filament/Resources/Jamaah/Tables/JamaahTable.php`, `tests/Feature/DataJamaahTest.php`,
  `tests/Feature/JamaahResourceTest.php`, `tests/Feature/DataDiriTest.php`
- **Interfaces:** tanda tangan `normalisasiWa(?string $input): ?string` tetap. Aturan berurutan:
  1. Kosong/spasi → null.
  2. Ada huruf (Unicode) di antara dua angka → galat. Huruf sebelum angka pertama atau sesudah angka terakhir boleh.
  3. Ambil angkanya saja. `luar` = ada `+` sebelum angka pertama, atau angka diawali `00` (dua nol itu dibuang).
  4. Diawali `62` → nomor nasional = sisanya, satu `0` di depannya dibuang. Selain itu bila bukan `luar`: diawali `0` →
     nasional = sisanya; diawali `8` → nasional = seluruhnya. `+08…` (plus lalu nol) diperlakukan sebagai bukan `luar`.
  5. Nasional harus cocok `^8\d{7,12}$` → simpan `62` + nasional.
  6. Selain itu, bila `luar` dan cocok `^[1-9]\d{7,14}$` (dan bukan awalan `62`) → simpan `+` + angka.
  7. Selain itu galat `Nomor WhatsApp tidak valid. Tulis nomor HP, mis. 0812xxxxxxxx, atau nomor luar negeri diawali +, mis. +65xxxxxxxx.`
  - `JamaahForm`: `->tel()` diganti `->type('tel')->inputMode('tel')` supaya hanya aturan `normalisasiWa` yang berlaku
    (periksa lewat context7 bahwa `tel()` memasang `telRegex`); selebihnya tetap.
  - `JamaahTable::normalisasiPencarianWa`: `00` di depan dibuang dulu, lalu awalan `620` menjadi `62`, lalu aturan yang ada.
  - Pesan galat lama di tes disesuaikan; teks bantuan `/akun` tidak berubah.
- **Langkah:**
  1. Tes dengan data provider di `DataJamaahTest`, menggantikan `test_normalisasi_wa`:
     - `test_normalisasi_wa_indonesia`, semua → `628123456789`: `08123456789`, `+628123456789`, `+62 812 3456 789`,
       `+62 812-3456-789`, `628123456789`, `8123456789`, `0812.3456.789`, `(0812) 3456 789`, `0812/3456/789`,
       `+62 0812 3456 789`, `+62 (0)812-3456-789`, `(+62) 812 3456 789`, `0062 812 3456 789`, `+08123456789`,
       `WA: 08123456789`, `https://wa.me/628123456789`, `08123456789 (istri)`, dan tulisan dengan U+202A/U+202C di tepi
       serta U+00A0 dan U+2011 sebagai pemisah.
     - `test_normalisasi_wa_luar_negeri`: `+65 8123 4567` → `+6581234567`; `0065 8123 4567` → `+6581234567`;
       `+60 12-345 6789` → `+60123456789`; `+81 90-1234-5678` → `+819012345678`; `+966 50 123 4567` → `+966501234567`.
     - `test_normalisasi_wa_idempoten`: `628123456789` dan `+6581234567` → nilai yang sama.
     - `test_normalisasi_wa_ditolak` (pesan butir 7): `031 7412345`, `+62 31 7412345`, `0812345`, `12345`, `abc`, `---`,
       `62812345678901234`, `08O123456789`, `08123456789 / 08129876543`, `08123456789 atau 08129876543`, `6581234567`,
       `+1234567`, `+1234567890123456`.
     - Null, string kosong, dan spasi → null tetap dites.
     `JamaahResourceTest::test_form_panel_menerima_gaya_tulis_wa` (simpan `+62 (0)812-3456-789` dan `WA: 08123456789` →
     `628123456789`; simpan `+65 8123 4567` lalu edit tanpa mengubah apa pun → tetap `+6581234567`) dan
     `test_cari_wa_gaya_tulis` (`searchTable('+62 0812 3456 789')`, `0062 812 3456 789`, `+65 8123` menemukan catatannya).
     `DataDiriTest::test_wa_luar_negeri_membuka_gerbang` (simpan `+65 8123 4567` di `/akun`, gerbang terbuka, form
     menampilkan `+6581234567`, simpan ulang berhasil). Jalankan, harus GAGAL.
  2. Implementasi. 3. Suite penuh lulus.
- **Kriteria selesai:** semua tes di atas dan suite penuh lulus, Pint bersih.
- **Verifikasi (VM):** `sh scripts/vm-test.sh`
- **Di luar cakupan:** tautan wa.me, kode negara per negara, migrasi data (kelima catatan deploy uji sudah `628…`).

## Log eksekusi

- Task 1: SELESAI | commit 1e74d26 | `sh scripts/vm-test.sh` → Tests: 406 passed (3927 assertions), Pint PASS 161 files | merah dulu: tes `a9d9639` gagal di VM (28 failed, 378 passed: format `+62 08…`/`0062…`/luar negeri/ditolak di `DataJamaahTest`, `telRegex` Filament di `JamaahResourceTest`, dan pesan galat lama/`no_wa` luar negeri di `DataDiriTest`); implementasi pada `9b0dfb5`
- R1: SELESAI | commit ee57122 | `sh scripts/vm-test.sh` → Tests: 421 passed (3942 assertions), Pint PASS 161 files | merah dulu: tes `ea7a0ce` gagal di VM (14 failed, 58 passed di `DataJamaahTest`: `WA+Telegram`, `+44 (0)` dan `+44 ( 0 )`, akhiran `/90`/`(2)`/`, 2`/`; 2`/`& 2`/`/68`, awalan `008…`, `08O123456789`+2000 `a`, 101 spasi, `08123456789\xFF`)
- R2: SELESAI | commit a21528a | `sh scripts/vm-test.sh` → Tests: 421 passed (3995 assertions), Pint PASS 161 files | merah dulu: tes `0adbbe8` gagal di VM (2 failed, 10 passed di `JamaahResourceTest`: `cari wa gaya tulis` saat cari `620` dan `gabungkan lewat aksi` saat cari `620`); implementasi pada `4a1f69f`; sesuaikan uji `00658123` tanpa spasi di `a21528a` karena tabel memisah kata cari
- Di luar cakupan terlihat: `app/Filament/Resources/Jamaah/Tables/JamaahTable.php:39` memakai `splitSearchTerms` bawaan tabel Filament sehingga cari luar negeri `00xx` berspasi (mis. `0065 8123`) dipecah per kata sebelum `normalisasiPencarianWa` (tidak disentuh)

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. -->

- R1 (Penting): `normalisasiWa` masih menyimpan nomor salah (dibuktikan di VM pada `42aba16`) → aturan tambahan, semua dengan pesan galat yang sama: (a) isian lebih dari 100 karakter (`mb_strlen`) ditolak sebelum regex apa pun, dan regex yang gagal (`preg_match` mengembalikan `false`) ditolak, tidak dianggap lolos; (b) kelompok 1–2 angka di ujung sesudah `/`, `(`, `,`, `;`, atau `&` ditolak; (c) `+` hanya berlaku bila di antara `+` dan angka pertama tidak ada huruf; (d) bila `luar`, `(0)` (boleh berspasi di dalamnya) dibuang dulu sebelum angkanya diambil; (e) awalan `00` yang diikuti `8` ditolak (kode +8x harus ditulis dengan `+`). Tes ditambah ke provider yang ada: ditolak `08123456789/90`, `08123456789 (2)`, `08123456789, 2`, `+6581234567/68`, `008123456789`, `0081 90 1234 5678`, `08O123456789` + 2000 huruf `a`, 101 angka, `"08123456789\xFF"`; luar negeri `+44 (0)7911 123456` → `+447911123456`; Indonesia `WA+Telegram: 8123456789` → `628123456789`. Contoh lama tetap lulus. | status: selesai (ee57122)
- R2 (Kecil): `normalisasiPencarianWa` membuat cari akhiran `000`, `008`, atau `620` menampilkan hampir semua jamaah → awalan `0062` menjadi `62`; awalan `00` lain dan awalan `620` hanya diubah bila angkanya minimal 8 digit. Tes: `searchTable('620')` dan `searchTable('000')` tidak menampilkan `628123456789`; kandidat Gabungkan dengan cari `+62 0812 3456 789` menemukan catatannya (lewat `getSearchResults`/opsi Select aksi `gabungkan`, pola tes Gabungkan yang ada). | status: selesai (a21528a)

## Hasil

- 2026-11-25: merge lokal ke `main` (`461cf0e`, fast-forward). Suite VM `461cf0e`: 421 passed (3995 assertions), Pint PASS
  161 berkas. Deploy uji `461cf0e`, tanpa migrasi; 5 Jamaah dan 4 users tetap. Cadangan
  `~/backups/mbp-{db,storage}-pre-normalisasi-wa-20261125-043353.*`, image `mbp-website:pre-normalisasi-wa` (= `c71e0dc`).
- Review: standar tanpa pelanggaran; spesifikasi: R1 (Penting), R2 (Kecil). `security-review` tidak dijalankan: perubahan di
  luar area wajib (form di belakang login, hanya pembacaan nomor). Review UI tidak dijalankan: hanya teks galat yang berubah.
- Batas: `+812…` (lupa 62) terbaca Jepang; kode +8x wajib ditulis dengan `+`; cari nomor luar negeri `00xx` berspasi di
  tabel panel tidak menemukan (Filament memecah kata cari).

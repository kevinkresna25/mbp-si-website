# Papan Sedekah v2 dan Nama Lengkap — rencana

- **Branch:** `papan-sedekah-v2` (dibuat Claude dari `main` `5a331f3`)
- **Status:** selesai, merge lokal `219e5bb`, deploy uji 2026-11-27
- **Keputusan sumber:** grilling pemilik 2026-11-27 ("okee sippp mantapp"), dicatat di
  `docs/superpowers/specs/2026-11-26-qris-dinamis-relawan-design.md` bagian **"Papan skor"** dan **"Data Diri: nama lengkap"**.
  Spek itu yang berlaku bila rencana ini kurang jelas.
- Rencana sebelumnya (pola kode, aturan): `docs/implementation/2026-11-26-qris-statis-plan.md`.

## Konteks untuk AG

Papan Sedekah (`/papan-sedekah`) sekarang punya dua tab bulanan: Terajin (jumlah hari) dan Terbanyak (tanpa rupiah). Pemilik
ingin papan yang lebih "gamified" ala papan skor CTF: tiga tab (Terajin = berapa kali, Terbanyak = total rupiah, Istiqomah =
pekan berturut-turut), pilihan periode, podium, posisi pengguna, grafik perlombaan, dan tingkat bulanan. Nama yang tampil
diganti dari nama akun Google (`users.name`, ditimpa tiap login) ke **Nama Lengkap** di Data Diri (`jamaah.nama`). Isian Data
Diri diberi label "Nama Lengkap" dan tidak lagi diisi otomatis dari nama Google.

Baca dulu: `app/Support/Qris/PapanSedekah.php`, `app/Models/{SedekahQris,User,Jamaah}.php`,
`resources/views/pages/{⚡papan-sedekah,⚡akun}.blade.php`, `app/Filament/Resources/SedekahQris/Tables/SedekahQrisTable.php`,
`app/Filament/Resources/KonfirmasiDonasi/Tables/KonfirmasiDonasiTable.php`,
`app/Filament/Resources/Jamaah/{Tables/JamaahTable,Schemas/JamaahForm}.php`, `database/seeders/SedekahQrisContohSeeder.php`,
`database/seeders/DonasiContohSeeder.php` (pola `Jamaah::create` data contoh), `DESIGN.md`,
`tests/Feature/{PapanSedekahTest,DataDiriTest,JamaahResourceTest,PanelQrisTest,KonfirmasiDonasiResourceTest,SedekahQrisContohSeederTest}.php`.

Aturan:

- **Satu perintah shell per panggilan alat**, tanpa `;`, `&&`, atau `|` (kecuali di dalam string `ssh vmtest`). Mulai dengan
  `git branch --show-current`, lalu `git status` di panggilan terpisah. `git branch -a` dan `git bundle list-heads` tidak
  diizinkan. Untuk mencari teks, pakai satu `Select-String` biasa per panggilan, tanpa subekspresi. Satu perintah yang ditolak
  menghentikan seluruh run.
- **Semua perintah shell (termasuk `git`, `scp`, `ssh vmtest`) dijalankan sinkron, tidak pernah sebagai tugas latar belakang
  (async/background task).** Pada 2026-11-27 tiga sesi macet satu jam menunggu tugas latar belakang yang sebenarnya sudah
  selesai (lihat skill ag-execute "Perintah shell").
- Commit memakai conventional commits, tanpa atribusi AI dan tanpa push. Tes ditulis dulu, gagal, lalu lulus, di VM.
- Tanpa paket baru (termasuk pustaka grafik). Uang integer rupiah. Zona waktu `Asia/Jakarta` (juga `config('app.timezone')`).
- Teks pengguna berbahasa Indonesia, sopan dan formal, sapaan **Anda**. **Teks yang ditulis di rencana ini dipakai persis.**
  Tanpa emoji di halaman.
- Tampilan mengikuti `DESIGN.md`: abu hangat dan grafit; **emas tidak dipakai** di halaman ini (Aturan Satu Lampu); keadaan tidak
  dibedakan oleh warna saja; target sentuh minimal 44px (`min-h-11`); teks dasar 18px.
- Panel memakai Filament 5 (`/filamentphp/filament/v5.1.1` di context7, dipanggil langsung sebagai alat MCP; jangan membaca
  berkas di `~/.gemini/antigravity-cli/`). Komponen Livewire 4 halaman publik memakai pola berkas `⚡*.blade.php` yang sudah
  ada. `modern-web-guidance` **dilewati** (review UI oleh Claude).
- Sedekah yang **disembunyikan** (`sembunyikan_nama = true`) tidak pernah ikut peringkat, tingkat, rangkaian Istiqomah, posisi,
  maupun grafik. Ia hanya dihitung di baris Hamba Allah.
- Hanya sedekah berstatus `Lunas` yang dihitung; waktunya `lunas_at`.
- Jangan memakai nama, nomor, atau email orang asli di kode dan tes.
- Hanya berkas yang disebut task (ditambah tes yang rusak karena perubahan task itu) yang boleh diubah. Temuan lain ditulis di
  log.

## Task

### Task 1: Peringkat per periode, nama lengkap, tingkat

- **Tujuan:** `PapanSedekah` menghitung Terajin (kali) dan Terbanyak (rupiah) untuk periode pekan/bulan/sepanjang masa, memakai
  Nama Lengkap, dan tingkat bulanan.
- **Berkas:** `app/Enums/PeriodePapan.php` (baru), `app/Enums/TingkatSedekah.php` (baru), `app/Support/Qris/PapanSedekah.php`,
  `resources/views/pages/⚡papan-sedekah.blade.php` (hanya menyesuaikan pemanggilan agar halaman tetap jalan; tampilan baru di
  Task 3), `tests/Feature/PapanSedekahTest.php`, `tests/Unit/TingkatSedekahTest.php` (baru).
- **Antarmuka:**
  - `enum PeriodePapan: string { case Pekan = 'pekan'; case Bulan = 'bulan'; case Semua = 'semua'; }` dengan
    `label(): string` → `'pekan ini'`, `'bulan ini'`, `'sepanjang masa'`, dan
    `rentang(CarbonImmutable $kini): ?array` → `[mulai, sampai]` (tanggal WIB, inklusif) atau `null` untuk `Semua`. Pekan =
    Senin sampai Ahad yang memuat `$kini`; Bulan = tanggal 1 sampai akhir bulan `$kini`. Pakai scope `lunasAntara` yang ada.
  - `enum TingkatSedekah: string { Perunggu, Perak, Emas, Berlian }` dengan `minimal(): int` (1, 4, 10, 20),
    `label(): string` (`'Perunggu'`, `'Perak'`, `'Emas'`, `'Berlian'`), dan `static dariKali(int $kali): ?self` (tingkat
    tertinggi yang minimalnya ≤ `$kali`; `null` bila `$kali < 1`).
  - `PapanSedekah::terajin(PeriodePapan $periode, CarbonImmutable $kini, ?int $batas = 10): Collection` berisi
    `array{user_id: int, nama: string, kali: int, tingkat: ?TingkatSedekah}`, urut `kali` turun, lalu `MIN(lunas_at)` naik,
    lalu `user_id` naik. `$batas = null` = semua baris.
  - `PapanSedekah::terbanyak(PeriodePapan $periode, CarbonImmutable $kini, ?int $batas = 10): Collection` berisi
    `array{user_id: int, nama: string, total: int, tingkat: ?TingkatSedekah}`, urut `total` turun, lalu `MIN(lunas_at)`, lalu
    `user_id`.
  - `PapanSedekah::hambaAllah(PeriodePapan $periode, CarbonImmutable $kini): array{jumlah: int, total: int}`.
  - `PapanSedekah::tingkat(User $user, CarbonImmutable $kini): ?TingkatSedekah` — dari jumlah sedekah tidak disembunyikan milik
    user pada **bulan** `$kini`.
  - `tingkat` di baris peringkat selalu dari jumlah kali pada **bulan** `$kini`, apa pun periodenya.
  - **Nama** = `COALESCE(NULLIF(TRIM(jamaah.nama), ''), users.name)` lewat `leftJoin('jamaah', 'jamaah.user_id', '=', 'users.id')`
    (nama tabel cek di model `Jamaah`).
- **Langkah:**
  1. Tes (ganti tes lama yang bertentangan; `test_terajin_menghitung_hari_berbeda` dan `test_terbanyak_urut_total_tanpa_nominal`
     dihapus/diganti):
     - `test_terajin_menghitung_jumlah_sedekah`: A 3 sedekah di satu hari, B 2 sedekah di dua hari → A (`kali` 3) lalu B (2).
     - `test_terbanyak_menampilkan_total`: A total 30.000, B total 50.000 → B (`total` 50000) lalu A (30000).
     - `test_periode_pekan_bulan_semua`: `$kini` = Rabu 2026-11-18 WIB. Sedekah A pada Senin 16/11 00:30 WIB, Ahad 15/11 23:30
       WIB, dan 2026-10-05. Pekan → A 1 kali; Bulan → 2 kali; Semua → 3 kali.
     - `test_nama_dari_data_diri`: user `name` "Panggilan Contoh" dengan Jamaah `nama` "Nama Lengkap Contoh" → peringkat memakai
       "Nama Lengkap Contoh"; user tanpa Jamaah → memakai `users.name`.
     - `test_tingkat_bulanan`: 4 sedekah bulan ini + 10 bulan lalu → `tingkat` Perak di periode Semua maupun Bulan.
     - `test_hamba_allah_jumlah_dan_total`: dua sedekah disembunyikan 5.000 dan 7.000 → `['jumlah' => 2, 'total' => 12000]`, dan
       tidak ada di peringkat maupun tingkat.
     - `TingkatSedekahTest`: `dariKali` untuk 0→null, 1→Perunggu, 3→Perunggu, 4→Perak, 9→Perak, 10→Emas, 19→Emas, 20→Berlian,
       500→Berlian.
     Jalankan di VM; harus GAGAL.
  2. Implementasi. Hapus `validasiPeriode(tahun, bulan)` bila tidak dipakai lagi. Halaman papan disesuaikan minimal (Bulan,
     `now('Asia/Jakarta')`) supaya `test_halaman_papan_publik` tetap jalan.
  3. Tes yang sama di VM; harus LULUS.
- **Kriteria selesai:** tes di atas lulus; `PapanSedekahTest` dan `TingkatSedekahTest` hijau.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "PapanSedekahTest|TingkatSedekahTest"`
- **Di luar cakupan:** Istiqomah, posisi, grafik (Task 2); tampilan (Task 3).

### Task 2: Istiqomah, posisi pengguna, data grafik

- **Tujuan:** perhitungan rangkaian pekan, peringkat seorang pengguna, dan data grafik perlombaan bulanan.
- **Berkas:** `app/Support/Qris/PapanSedekah.php`, `tests/Feature/PapanSedekahTest.php`.
- **Antarmuka:**
  - `PapanSedekah::istiqomah(CarbonImmutable $kini, ?int $batas = 10): Collection` berisi
    `array{user_id: int, nama: string, pekan: int, tingkat: ?TingkatSedekah}`.
    - Pekan = Senin–Ahad WIB. Rangkaian berjalan = jumlah pekan berturut-turut (masing-masing minimal satu sedekah tidak
      disembunyikan) yang berakhir di **pekan ini**, atau di **pekan lalu** bila pekan ini belum ada sedekah. Rangkaian yang
      berakhir lebih lama dari pekan lalu = 0 dan tidak ikut peringkat.
    - Urut `pekan` turun, lalu awal rangkaian (lebih dulu menang), lalu `user_id`.
    - Hitung di PHP dari `(user_id, lunas_at)` sedekah lunas tidak disembunyikan; kunci pekan = tanggal Senin WIB.
  - `PapanSedekah::posisi(string $jenis, PeriodePapan $periode, CarbonImmutable $kini, User $user): ?array` →
    `array{peringkat: int, nilai: int}`; `$jenis` salah satu `'terajin'|'terbanyak'|'istiqomah'` (lainnya →
    `InvalidArgumentException`); `nilai` = kali/total/pekan; `null` bila user tidak ada di peringkat lengkap. Untuk
    `istiqomah`, `$periode` diabaikan. Pakai fungsi peringkat dengan `$batas = null`.
  - `PapanSedekah::grafik(string $jenis, CarbonImmutable $kini): array{hari: int, garis: list<array{nama: string, nilai: list<int>}>}`;
    `$jenis` `'terajin'|'terbanyak'`. Lima teratas peringkat **bulan** `$kini`; `hari` = tanggal `$kini` (1..31); `nilai[i]` =
    akumulasi kali/total sampai akhir tanggal `i+1` (panjang `nilai` = `hari`). `garis` kosong bila tidak ada peringkat.
- **Langkah:**
  1. Tes:
     - `test_istiqomah_rangkaian_berjalan`: `$kini` = Rabu 2026-11-18. A bersedekah di pekan 26/10, 2/11, 9/11, 16/11 → 4.
       B di pekan 2/11 dan 9/11 (pekan ini belum) → 2. C di pekan 19/10 dan 26/10 saja → tidak ada. D di pekan 2/11 dan
       16/11 (9/11 bolong) → 1. Urutan A, B, D.
     - `test_istiqomah_mengabaikan_disembunyikan`: satu-satunya sedekah pekan 9/11 disembunyikan → rangkaian putus.
     - `test_posisi_pengguna_di_luar_batas`: 12 user dengan kali berbeda; user ke-12 → `['peringkat' => 12, 'nilai' => ...]`;
       user tanpa sedekah → `null`; jenis `'lain'` → `InvalidArgumentException`.
     - `test_grafik_akumulasi_harian`: `$kini` = 2026-11-05; A: 10.000 tgl 1, 20.000 tgl 3 → `nilai` Terbanyak A
       `[10000, 10000, 30000, 30000, 30000]`; hanya 5 teratas yang muncul (buat 6 user).
     Jalankan di VM; harus GAGAL.
  2. Implementasi.
  3. Tes yang sama di VM; harus LULUS.
- **Kriteria selesai:** tes di atas lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter PapanSedekahTest`
- **Di luar cakupan:** tampilan.

### Task 3: Halaman Papan Sedekah dan tingkat di Akun

- **Tujuan:** tampilan tiga tab dengan periode, podium, posisi Anda, grafik, tingkat; tingkat juga di halaman Akun.
- **Berkas:** `resources/views/pages/⚡papan-sedekah.blade.php`, `resources/views/pages/⚡akun.blade.php` (hanya baris tingkat),
  `tests/Feature/PapanSedekahTest.php`.
- **Perilaku dan teks (persis):**
  - Properti Livewire `public string $periode = 'bulan'` dengan `#[Url]`; nilai tak dikenal diperlakukan sebagai `bulan`
    (`PeriodePapan::tryFrom(...) ?? PeriodePapan::Bulan`). Tab tetap Alpine (`terajin` | `terbanyak` | `istiqomah`), dengan
    pola tablist dan panah kiri/kanan yang sudah ada diperluas ke tiga tab.
  - Pemilih periode (tiga tombol `aria-pressed`, label "Pekan ini", "Bulan ini", "Sepanjang masa", `wire:click`) tampil di atas
    panel dan disembunyikan saat tab Istiqomah aktif.
  - Penjelasan panel: Terajin "Diurutkan dari jumlah sedekah {label periode}."; Terbanyak "Diurutkan dari total sedekah
    {label periode}."; Istiqomah "Pekan berturut-turut bersedekah, minimal sekali tiap pekan (Senin–Ahad)."
  - Nilai baris: Terajin "{n} kali"; Terbanyak `Rupiah::format(total)`; Istiqomah "{n} pekan".
  - **Podium:** peringkat 1–3 sebagai `<ol>` kartu (grid `sm:grid-cols-3`, urutan baca 1, 2, 3; nomor peringkat besar), lalu
    peringkat 4–10 sebagai `<ol start="4">` daftar seperti sekarang. Tiap nama diikuti label tingkat (teks bergaris tepi kecil,
    mis. "Perak") bila ada.
  - **Posisi Anda** (hanya bila login), di bawah daftar tiap tab: "Posisi Anda: #{peringkat} · {nilai}" (nilai berformat sama
    seperti baris), atau "Anda belum masuk peringkat {label periode}." (Istiqomah: "Anda belum punya rangkaian pekan
    bersedekah.").
  - **Grafik perlombaan** hanya di tab Terajin dan Terbanyak dan hanya bila periode Bulan dan `garis` tidak kosong: `<figure>`
    dengan `<figcaption>` "Perlombaan 5 besar bulan ini"; SVG inline `viewBox="0 0 600 240"`, `role="img"`, `aria-label` =
    "Grafik akumulasi 5 besar dari tanggal 1 sampai {hari}." Satu `polyline` per garis, sumbu x = tanggal, sumbu y = nilai
    diskalakan ke maksimum. Warna garis peringkat 1–5: `neutral-900`, `neutral-700`, `neutral-600`, `neutral-500`, `neutral-400`
    (lewat `stroke="currentColor"` + kelas teks); garis 2–5 juga berbeda pola `stroke-dasharray` sehingga tidak dibedakan warna
    saja. Di ujung kanan tiap garis ada label nomor peringkat (`1`–`5`).
  - Hamba Allah (di luar tab, disembunyikan saat tab Istiqomah): "Hamba Allah: {jumlah} sedekah, {Rupiah total} {label periode}".
  - Teks lama "Nominal tidak ditampilkan." dan "jumlah hari bersedekah" hilang. Kosong: "Belum ada sedekah QRIS {label periode}."
    (atau "Belum ada nama di peringkat {label periode}." bila hanya ada Hamba Allah); Istiqomah kosong: "Belum ada rangkaian
    pekan bersedekah."
  - Akun, di dekat setelan "Selalu sembunyikan nama saya di Papan Sedekah": "Tingkat Anda bulan ini: {label}" atau "Anda
    belum punya tingkat bulan ini." (dari `PapanSedekah::tingkat`).
- **Langkah:**
  1. Tes Livewire/HTTP: `test_halaman_papan_tiga_tab_dan_periode` (tiga tab tampil; `?periode=pekan` mengubah penjelasan ke
     "pekan ini"; `?periode=ngawur` = bulan ini; nominal Rupiah tampil di Terbanyak), `test_posisi_anda_untuk_pengguna_login`
     (tamu tidak melihat "Posisi Anda"), `test_grafik_hanya_periode_bulan`, `test_tingkat_di_akun`. Sesuaikan
     `test_penjelasan_tab` lama dengan teks baru. Jalankan di VM; harus GAGAL.
  2. Implementasi.
  3. Tes yang sama di VM; harus LULUS.
- **Kriteria selesai:** tes di atas lulus; tidak ada teks emas atau emoji di halaman.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "PapanSedekahTest|DataDiriTest"`
- **Di luar cakupan:** lencana permanen, papan per Wilayah, musim Ramadhan.

### Task 4: Nama Lengkap di Data Diri dan panel, Data Diri akun contoh

- **Tujuan:** isian "Nama Lengkap" tanpa isi otomatis dari Google; panel memakai nama lengkap dan menampilkan nama akun Google
  ke pengurus; akun contoh punya Data Diri.
- **Berkas:** `resources/views/pages/⚡akun.blade.php`, `app/Models/User.php`,
  `app/Filament/Resources/SedekahQris/Tables/SedekahQrisTable.php`,
  `app/Filament/Resources/KonfirmasiDonasi/Tables/KonfirmasiDonasiTable.php`,
  `app/Filament/Resources/Jamaah/Tables/JamaahTable.php`, `app/Filament/Resources/Jamaah/Schemas/JamaahForm.php`,
  `database/seeders/SedekahQrisContohSeeder.php`, tes: `DataDiriTest`, `PanelQrisTest`, `KonfirmasiDonasiResourceTest`,
  `JamaahResourceTest`, `SedekahQrisContohSeederTest`.
- **Langkah:**
  1. Tes:
     - `DataDiriTest::test_nama_lengkap_kosong_saat_pertama`: user baru (name "Nama Google Contoh") membuka `/akun` → isian
       `nama` kosong; label "Nama Lengkap" dan petunjuk "Sesuai kartu identitas." tampil (petunjuk ditautkan dengan
       `aria-describedby`). User dengan Jamaah → isian berisi `jamaah.nama`. Tes lama yang mengharapkan isi dari nama Google
       diganti.
     - `PanelQrisTest`: kolom Nama Sedekah QRIS menampilkan `jamaah.nama`, atau `users.name` bila tanpa Jamaah; pencarian
       menemukan keduanya.
     - `KonfirmasiDonasiResourceTest`: kolom Pengirim sama seperti di atas.
     - `JamaahResourceTest`: kolom "Nama akun Google" (tersembunyi bawaan, bisa ditampilkan) berisi `user.name`; halaman ubah
       Jamaah ber-akun menampilkan "Nama akun Google" hanya-baca; Jamaah tanpa akun tidak menampilkannya.
     - `SedekahQrisContohSeederTest`: setelah seeder, tiap `sedekah{n}.contoh@example.com` punya Jamaah lengkap
       (`dataDiriLengkap()` true) bernama sama dengan daftar nama contoh; menjalankan seeder pada data lama yang sudah punya
       user contoh tanpa Jamaah melengkapi Jamaah-nya tanpa menambah sedekah.
     Jalankan di VM; harus GAGAL.
  2. Implementasi:
     - `⚡akun`: label "Nama Lengkap", `<p id="nama-petunjuk">Sesuai kartu identitas.</p>`; `mount()` tidak lagi mengisi dari
       `$user->name`.
     - `User`: accessor `nama_lengkap` (`Attribute`) = `jamaah.nama` bila terisi, selain itu `name`. Kolom panel memakai
       `user.nama_lengkap` dengan `searchable(query: ...)` yang mencari `jamaah.nama` dan `users.name`; eager load
       `user.jamaah`.
     - Jamaah: `TextColumn::make('user.name')->label('Nama akun Google')->placeholder('—')->toggleable(isToggledHiddenByDefault: true)`;
       di form, entri hanya-baca "Nama akun Google" yang tampil bila record punya user.
     - Seeder: sebelum pemeriksaan "sudah pernah dijalankan", lengkapi Jamaah untuk user contoh yang belum punya
       (`Jamaah::create` seperti `DonasiContohSeeder`, nomor WA `0800000001nn` dengan `nn` = nomor jamaah dua digit, jenis
       kelamin sesuai nama, alamat "Bukit Palma Blok S{n}"). User contoh baru juga dibuat bersama Jamaah-nya.
  3. Tes yang sama di VM; harus LULUS.
- **Kriteria selesai:** tes di atas lulus.
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter "DataDiriTest|PanelQrisTest|KonfirmasiDonasiResourceTest|JamaahResourceTest|SedekahQrisContohSeederTest"`
- **Di luar cakupan:** aturan hapus Jamaah, halaman lain.

### Task 5: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh) dan lint Pint lewat skrip yang sama (skill vm-test).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed/skipped dicatat di log.

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->
- Task 1: SELESAI | commit ad32b4a | `sh scripts/vm-test.sh --filter "PapanSedekahTest|TingkatSedekahTest"` → Tests: 14 passed (135 assertions) | merah dulu (1f4f025): 10 failed, 4 passed (TingkatSedekah & PeriodePapan belum ada); juga SedekahQrisContohSeederTest → Tests: 5 passed (1415 assertions)
- Task 2: SELESAI | commit 9371f86 | `sh scripts/vm-test.sh --filter PapanSedekahTest` → Tests: 17 passed (129 assertions) | merah dulu (77cdb3b): 5 failed, 12 passed (PapanSedekah::istiqomah, posisi, grafik belum ada)
- Task 3: SELESAI | commit f51a892 | `sh scripts/vm-test.sh --filter "PapanSedekahTest|DataDiriTest"` → Tests: 42 passed (528 assertions) | merah dulu (cc02211): 6 failed, 15 passed; impl bfb5134, perbaiki tes f51a892
- Task 4: SELESAI | commit b26740b | `sh scripts/vm-test.sh --filter "DataDiriTest|PanelQrisTest|KonfirmasiDonasiResourceTest|JamaahResourceTest|SedekahQrisContohSeederTest"` → Tests: 65 passed (2823 assertions) | merah dulu (e1856e3): 8 failed, 57 passed (nama kosong, user.name/nama_lengkap, seeder jamaah belum ada); impl 7bef9b7, perbaiki tes b26740b

- Task 5: SELESAI (Claude) | commit 219e5bb | `sh scripts/vm-test.sh` → Tests: 722 passed (10597 assertions), Pint PASS 277 berkas | dijalankan Claude karena reviewer AG Task 3 dan 4 macet (agy 1.5.18 tidak mengenali perintah selesai); Task 3 dan 4 direview Claude

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->
- R1 (Kecil): judul halaman Papan selalu menampilkan nama bulan, juga saat periode Pekan ini atau Sepanjang masa → judul mengikuti periode | status: terbuka (perapian nanti)
- R2 (Kecil): `posisi()` menghitung ulang seluruh peringkat dan `istiqomah()` memuat semua sedekah lunas ke PHP tiap render → hitung peringkat pengguna langsung bila data membesar | status: terbuka (perapian nanti)
- R3 (Kecil): `SedekahQrisContohSeeder` menulis "dilewati tanpa perubahan" walau baru melengkapi Data Diri akun contoh → pesan disesuaikan | status: terbuka (perapian nanti)
- R4 (Kecil): sisa `hover:decoration-emas` pada tautan "Sedekah lewat QRIS" (dari versi lama, DESIGN.md Aturan Satu Lampu) dan kode serupa terajin/terbanyak, `siapkanGrafik` di halaman, string `$jenis` → rapikan saat redesain UI | status: terbuka (perapian nanti)

## Hasil

- Merge lokal `219e5bb` (2026-11-27). Suite VM: 722 lulus, 10597 asersi, Pint 277 berkas.
- Code review (standar + spek): tanpa temuan Penting; butir R1–R4 Kecil. Review keamanan: tanpa temuan (SQL hanya konstanta,
  nama di-escape, Posisi Anda hanya data sendiri, nama akun Google hanya di panel, sedekah tersembunyi tidak bocor).
- Deploy uji `219e5bb`, tanpa migrasi; `SedekahQrisContohSeeder` dijalankan (10 akun contoh mendapat Data Diri). Rute publik
  200, log tanpa galat; `?periode=pekan|semua|xyz` benar. Rollback: image `mbp-website:pre-papan-sedekah-v2` (= `3727084`).
- Belum dicoba di browser: perpindahan tab saat periode diganti (Alpine + morph Livewire).

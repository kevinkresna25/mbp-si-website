---
name: vm-deploy
description: Resep deploy dan rollback website mbp-si-website ke lingkungan uji Docker di VM vmtest (https://masjid.thelol.me). Dijalankan skill autopilot sesudah merge, atau atas perintah pemilik.
---

# Deploy uji di VM

Deploy berjalan sebagai langkah skill `autopilot` (sesudah merge tahap yang sudah digrilling) atau atas
perintah pemilik. Ini **lingkungan uji**; produksi (Hostinger) tidak pernah di-deploy dari skill ini.

## Fakta tetap

- Folder: `~/docker/compose/mbp-website` di VM. Isinya checkout `main` dari bundle (resep kirim di skill
  `vm-test`), bukan salinan berkas manual.
- Container web wajib bergabung ke network eksternal `net-cloudflare`; tunnel `cloudflare-tunnels`
  memetakan `masjid.thelol.me → http://mbp-website`. Nama container `mbp-website` jangan diganti.
- Aplikasi di belakang proxy Cloudflare: `APP_URL` https dan proxy tepercaya `172.16.0.0/12`, supaya aset
  dan redirect tidak jatuh ke http.
- Akses lokal tanpa tunnel: `ssh -N -L 18081:127.0.0.1:8081 vmtest` → `http://127.0.0.1:18081`.
- Berkas `.env` di VM tidak pernah dicetak ke log atau chat.
- Disk VM sempit (lihat `vm-test`): hapus hanya image mbp yang tidak terpakai, dengan nama persis.

## Langkah

Folder deploy = clone `~/test/mbp` (remote `origin`), jadi `main` yang sudah digeser di `vm-test` langsung bisa
ditarik. Compose: `compose.yaml` di repo (container `mbp-website` + `mbp-website-db`, volume `mbp-website_db` dan
`mbp-website_storage`, port `127.0.0.1:8081`). `.env` di VM dibuat sekali dari `.env.example` dengan
`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://masjid.thelol.me`, `LOG_CHANNEL=stderr`,
`DB_HOST=db`, `SESSION_SECURE_COOKIE=true`, `APP_KEY` dan `DB_PASSWORD` acak dibuat di VM (mode 600).

Semua perintah di `cd ~/docker/compose/mbp-website` di VM. `<slug>` = slug rencana, `<ts>` = `date +%Y%m%d-%H%M%S`.

1. **Cadangan** (terbukti 2026-11-24):
   - `PREV=$(git rev-parse HEAD)`
   - `docker compose exec -T db sh -c 'mariadb-dump -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' | gzip > ~/backups/mbp-db-pre-<slug>-<ts>.sql.gz`
   - `docker run --rm --network none -v mbp-website_storage:/s:ro -v ~/backups:/out mbp-test:php84 sh -c "tar -czf /out/mbp-storage-pre-<slug>-<ts>.tar.gz -C /s . && chown $(id -u):$(id -g) /out/*-pre-<slug>-*"`
   - `docker tag mbp-website:latest mbp-website:pre-<slug>`
2. **Majukan checkout:** `git pull -q --ff-only origin main`, cocokkan `git rev-parse --short HEAD` dengan `main` lokal.
3. **Build:** `docker compose build web` (container lama tetap hidup bila gagal).
4. **Naikkan:** `docker compose up -d`, lalu `docker compose exec -T web php artisan migrate --force`.
5. **Verifikasi** (terbukti 2026-11-24): `curl -s -o /dev/null -w "%{http_code}"` → 200 untuk `/`, `/up`,
   `/profil`, `/jadwal-sholat`, `/masuk` di `https://masjid.thelol.me`; `/panel` → 302 ke `https://…/masuk`;
   URL `build/assets/*.css|js` dan `livewire-*/livewire.min.js` di HTML beranda memakai https dan menjawab 200;
   `docker compose logs web --since 5m` tanpa `error`/`exception`.
6. **Bersihkan:** `docker image rm mbp-website:pre-<slug-lama>` (nama persis; tanpa `prune`).

Selesai bila langkah 5 lulus. Lalu perbarui SHA deploy dan rollback terbaru di bagian Status `CLAUDE.md` dan
tambahkan tag + cadangan baru ke daftar di bawah.

## Rollback

Dipakai bila verifikasi langkah 5 gagal. Jangan memperbaiki di server hidup.

1. `docker tag mbp-website:pre-<slug> mbp-website:latest && docker compose up -d --no-build`
2. Bila migrasi sudah jalan: `gunzip -c ~/backups/mbp-db-pre-<slug>-<ts>.sql.gz | docker compose exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"'`
3. `git reset -q --hard $PREV`
4. Verifikasi seperti langkah 5, lalu laporkan.

## Cek tampilan di peramban

Sesudah deploy uji yang mengubah tampilan, Claude melihat sendiri halamannya lewat tab preview T3 Code, karena
masalah tata letak (R13–R14 E25) hanya ketahuan di peramban:

1. `preview_open` ke `https://masjid.thelol.me/<halaman>` dengan `profileId: "incognito"` dan `open: false`
   (profil pemilik tidak tersentuh cookie uji). Simpan `tabId` hasilnya untuk semua langkah berikut.
2. Per lebar 360, 430, 768, 1440 (`preview_resize {mode: "freeform", width: <lebar>, height: 800}`) dan per tema
   (`preview_set_appearance` `light`/`dark`): `preview_snapshot` dengan `includeImage: true`.
3. Halaman Dasbor butuh sesi login:
   - buat akun contoh sementara dengan `sesi-uji.php` di folder skill ini, dijalankan di container web (cara
     jalan di baris pertama berkasnya); keluarannya JSON nilai cookie bendahara/jamaah, disimpan di berkas VM,
     tidak dicetak ke laporan;
   - pasang lewat `preview_evaluate`:
     `document.cookie = "<cookie>=<nilai>; path=/dashboard; secure"`, lalu buka `/dashboard`. Store sesi di
     `sesi-uji.php` wajib memakai `config('session.serialization')`;
   - sesudah selesai, hapus akun contohnya dengan `hapus-uji.php` (cara jalan sama).
4. Tutup tab dengan `t3_preview_close {tabId}`.

Cadangan bila preview T3 gagal: Camoufox di vmtest (MCP `camofox`, memori `camofox-vmtest`); cookie dipasang
dengan cara yang sama lewat `document.cookie`, karena impor cookie Camoufox butuh `CAMOFOX_API_KEY`.

## Tag dan cadangan

- 2026-11-24 deploy pertama versi baru (`c4da733`, tahap 1): belum ada image `pre-*` (tidak ada versi
  sebelumnya). Versi lama (folder + volume SQLite/storage) diarsipkan atas persetujuan pemilik di
  `~/backups/mbp-legacy-20261123-212844.tar.gz` lalu dihapus dari VM.
- 2026-11-24 tahap 2 Keuangan (`4a5b5e3`): image `mbp-website:pre-tahap-2-keuangan` (= `c4da733`) sudah dihapus
  (disk); tersisa cadangan `~/backups/mbp-db-pre-tahap-2-keuangan-20261124-020449.sql.gz` dan
  `~/backups/mbp-storage-pre-tahap-2-keuangan-20261124-020449.tar.gz`. Data contoh: `php artisan db:seed
  --class=KeuanganContohSeeder --force` (menolak jalan bila sudah ada Transaksi).
- 2026-11-24 arah visual + beranda (`main` sesudah `4a5b5e3`, beberapa deploy selama review): image
  `mbp-website:pre-desain-beranda` (= `4a5b5e3`), cadangan `~/backups/mbp-db-pre-desain-beranda-20261124-071419.sql.gz`
  dan `~/backups/mbp-storage-pre-desain-beranda-20261124-071419.tar.gz`. Deploy terakhir `d84e695`.
- 2026-11-25 tahap 3 Donasi + Jamaah (`4072f20`): image `mbp-website:pre-tahap-3-donasi-jamaah` (= `d84e695`) sudah
  dihapus; cadangan `~/backups/mbp-db-pre-tahap-3-donasi-jamaah-20261124-202207.sql.gz` dan
  `~/backups/mbp-storage-pre-tahap-3-donasi-jamaah-20261124-202207.tar.gz`. Image `pre-desain-beranda` sudah dihapus
  (disk). Data contoh: `php artisan db:seed --class=DonasiContohSeeder --force` (butuh `KeuanganContohSeeder`).
- 2026-11-25 revisi Data Diri (`c71e0dc`): image `mbp-website:pre-revisi-data-diri` (= `4072f20`), cadangan
  `~/backups/mbp-db-pre-revisi-data-diri-20261125-010013.sql.gz` dan
  `~/backups/mbp-storage-pre-revisi-data-diri-20261125-010013.tar.gz`. Rollback wajib memulihkan cadangan DB
  (migrasi menghapus kolom lama).
- 2026-11-25 normalisasi WA (`461cf0e`, tanpa migrasi): image `mbp-website:pre-normalisasi-wa` (= `c71e0dc`), cadangan
  `~/backups/mbp-db-pre-normalisasi-wa-20261125-043353.sql.gz` dan
  `~/backups/mbp-storage-pre-normalisasi-wa-20261125-043353.tar.gz`. Image `pre-revisi-data-diri` sudah dihapus.
- 2026-11-25 tahap 4 Konten (`78371ee`, migrasi 000005–000007): image `mbp-website:pre-tahap-4-konten` (= `461cf0e`),
  cadangan `~/backups/mbp-db-pre-tahap-4-konten-20261125-115225.sql.gz` dan
  `~/backups/mbp-storage-pre-tahap-4-konten-20261125-115225.tar.gz`. Migrasi hanya menambah tabel. Data contoh:
  `php artisan db:seed --class=KontenContohSeeder --force` (menolak bila sudah ada Kegiatan, Kabar, Unit, atau periode).
- 2026-11-26 tahap 5 Penyederhanaan (`4646369`, migrasi 000008–000009): image `mbp-website:pre-tahap-5-penyederhanaan`
  (= `78371ee`), cadangan `~/backups/mbp-db-pre-tahap-5-penyederhanaan-20261126-033333.sql.gz` dan
  `~/backups/mbp-storage-pre-tahap-5-penyederhanaan-20261126-033333.tar.gz`. Migrasi mengubah data: info bank Kanal pindah ke
  Rekening, kolom Kanal lama dihapus, kategori bawaan lama yang tidak dipakai dihapus (000009 tanpa `down`), jadi rollback
  butuh pemulihan cadangan DB, bukan hanya image.
- 2026-11-26 penyederhanaan ronde 2 (`2042f6c`, tanpa migrasi): image `mbp-website:pre-penyederhanaan-ronde-2` (= `4646369`),
  cadangan `~/backups/mbp-db-pre-penyederhanaan-ronde-2-20261126-065302.sql.gz` dan
  `~/backups/mbp-storage-pre-penyederhanaan-ronde-2-20261126-065302.tar.gz`. Rollback cukup image.
- 2026-11-26 QRIS dinamis (`a029fcd`, migrasi `000010` membuat `sedekah_qris`, `rekap_qris`, `users.sembunyikan_nama`):
  image `mbp-website:pre-qris-dinamis` (= `2042f6c`), cadangan `~/backups/mbp-db-pre-qris-dinamis-20261126-121525.sql.gz` dan
  `~/backups/mbp-storage-pre-qris-dinamis-20261126-121525.tar.gz`. Rollback: image + `migrate:rollback --step=1` (atau
  pulihkan DB). `.env` deploy uji berisi `QRIS_SIMULASI=true` (hanya di sini, jangan di produksi).
- 2026-11-26 QRIS statis (`3727084`, tanpa migrasi): image `mbp-website:pre-qris-statis` (= `a029fcd`), cadangan
  `~/backups/mbp-db-pre-qris-statis-20261126-132514.sql.gz` dan `~/backups/mbp-storage-pre-qris-statis-20261126-132514.tar.gz`. Rollback cukup image
  (hapus `QRIS_GERBANG=statis` dari `.env` deploy uji bila kembali ke `a029fcd`). Setting `qris.statis` berisi QRIS poster
  Pembangunan; `SedekahQrisContohSeeder` sudah dijalankan.
- 2026-11-27 Papan Sedekah v2 (`219e5bb`, tanpa migrasi): image `mbp-website:pre-papan-sedekah-v2` (= `3727084`), cadangan
  `~/backups/mbp-db-pre-papan-sedekah-v2-20261127-094840.sql.gz` dan `~/backups/mbp-storage-pre-papan-sedekah-v2-20261127-094840.tar.gz`.
  Rollback cukup image. `SedekahQrisContohSeeder` dijalankan ulang (menambah Jamaah akun contoh).
- 2026-11-30 Relawan pembangunan (`c3b961d`, migrasi `000011` hanya menambah tabel relawan): image `mbp-website:pre-relawan`
  (= `219e5bb`), cadangan `~/backups/mbp-db-pre-relawan-20261129-222439.sql.gz` dan
  `~/backups/mbp-storage-pre-relawan-20261129-222439.tar.gz`. Rollback: image + `migrate:rollback --step=1` (atau pulihkan DB).
  Image `pre-papan-sedekah-v2` sudah dihapus. Data contoh: `php artisan db:seed --class=RelawanContohSeeder --force` (butuh
  `KeuanganContohSeeder`; menyalakan program relawan dan membuat Kategori "Hak/fee amil").
- 2026-11-30 tambal Symfony (`26574bb`, tanpa migrasi, hanya `composer.lock`): image `mbp-website:pre-tambal-symfony` (= `c3b961d`),
  cadangan `~/backups/mbp-db-pre-tambal-symfony-20261129-231927.sql.gz` dan
  `~/backups/mbp-storage-pre-tambal-symfony-20261129-231927.tar.gz`. Rollback cukup image. Image `pre-relawan` sudah dihapus
  (rollback ke sebelum Relawan: pulihkan cadangan DB `pre-relawan`).
- 2026-11-30 struktur publik vs Dasbor (`dc709a1`, migrasi `000012` menghapus `users.sembunyikan_nama`; `Dockerfile` kini punya tahap
  `vendor` untuk build tema Dasbor): image `mbp-website:pre-struktur-publik-dasbor` (= `26574bb`), cadangan
  `~/backups/mbp-db-pre-struktur-publik-dasbor-20261130-071506.sql.gz` dan
  `~/backups/mbp-storage-pre-struktur-publik-dasbor-20261130-071506.tar.gz`. Rollback: image + pulihkan cadangan DB. Image
  `pre-tambal-symfony` sudah dihapus. URL verifikasi langkah 5 kini berbahasa Inggris (`/about`, `/prayer-times`, `/login`,
  `/dashboard` → 302 ke `/login`).
- 2026-11-30 perapian data + pendaftaran Relawan (`96c94e7`, migrasi `000013` merapikan nama/alamat Jamaah tanpa `down`, `000014`
  `pesan_kontak.user_id`, `000015` verifikasi relawan): image `mbp-website:pre-perapian-data-relawan` (= `dc709a1`), cadangan
  `~/backups/mbp-db-pre-perapian-data-relawan-20261130-125614.sql.gz` dan `~/backups/mbp-storage-pre-perapian-data-relawan-20261130-125614.tar.gz`.
  Rollback: image + pulihkan cadangan DB. Image `pre-struktur-publik-dasbor` sudah dihapus.
- 2026-12-02 redesain 1 Beranda Atap Sujud (`a19b3dd`, lalu perbaikan finish review `daecd09`; tanpa migrasi): image
  `mbp-website:pre-redesain-1-beranda` (= `96c94e7`) dan `mbp-website:pre-redesain-1-perbaikan` (= `a19b3dd`), cadangan
  `~/backups/mbp-db-pre-redesain-1-beranda-20261202-124837.sql.gz` dan `~/backups/mbp-storage-pre-redesain-1-beranda-20261202-124837.tar.gz`.
  Rollback cukup image. Image `pre-perapian-data-relawan` sudah dihapus (rollback ke sebelum perapian: pulihkan cadangan DB `pre-perapian-data-relawan`).
- 2026-12-02 lantai mode terang ikut langit (`af5b449`, tanpa migrasi): image `mbp-website:pre-lantai-langit` (= `daecd09`) sudah
  dihapus (2026-12-03); tanpa cadangan DB baru (tanpa migrasi, data tidak berubah).
- 2026-12-03 perapian Beranda (`0d7b1d2`, tanpa migrasi): image `mbp-website:pre-perapian-beranda` (= `af5b449`), cadangan
  `~/backups/mbp-db-pre-perapian-beranda-20261202-233226.sql.gz` dan `~/backups/mbp-storage-pre-perapian-beranda-20261202-233226.tar.gz`.
  Rollback cukup image. Image `pre-redesain-1-perbaikan` sudah dihapus.
- 2026-12-03 pita Sedekah mode terang (`3197fcb`, tanpa migrasi, hanya CSS): image `mbp-website:pre-pita-terang` (= `0d7b1d2`) sudah dihapus, cadangan
  `~/backups/mbp-db-pre-pita-terang-20261203-023520.sql.gz` dan `~/backups/mbp-storage-pre-pita-terang-20261203-023520.tar.gz`.
  Rollback cukup image. Image `pre-lantai-langit` sudah dihapus.
- 2026-12-03 isi Beranda (`fb3c5a9`, tanpa migrasi): image `mbp-website:pre-beranda-isi` (= `3197fcb`), cadangan
  `~/backups/mbp-db-pre-beranda-isi-20261203-050433.sql.gz` dan `~/backups/mbp-storage-pre-beranda-isi-20261203-050433.tar.gz`.
  Rollback cukup image. Image `pre-perapian-beranda` sudah dihapus. Data contoh di luar seeder (di volume storage dan DB deploy uji):
  `storage/app/private/kampanye/contoh-atap-menara.webp` (render ASC, jangan dibawa ke produksi tanpa izin),
  `storage/app/private/kabar/contoh-survei.webp`, Kegiatan "(Contoh) Sholat Jumat".
- 2026-12-03 halaman Jadwal Sholat + lantai semua halaman publik (`f600e80` lalu `3ad58ad`, tanpa migrasi): image
  `mbp-website:pre-jadwal-sholat` (= `fb3c5a9`), cadangan `~/backups/mbp-db-pre-jadwal-sholat-20261203-100327.sql.gz` dan
  `~/backups/mbp-storage-pre-jadwal-sholat-20261203-100327.tar.gz`. Rollback cukup image. Image `pre-pita-terang` sudah dihapus.
- 2026-12-03 pita sorotan di garis atap Beranda (`4947fe5`, hanya CSS): image `mbp-website:pre-sorot-beranda` (= `d207e3f`), tanpa
  cadangan DB (data tidak berubah). Rollback cukup image. Kotak dihapus lagi atas masukan pemilik (`f19e13e`, deploy di atas image yang sama), lalu lingkaran pintasan lebih tebal (`10809fe`, hanya CSS).
- 2026-12-03 perbaikan review UI (`5b5c467`, tanpa migrasi): image `mbp-website:pre-review-ui` (= `10809fe`), tanpa cadangan DB. Rollback cukup image.
- 2026-12-04 halaman Kegiatan E17 (`8e276e6` lalu `9435971`, tanpa migrasi): image `mbp-website:pre-kegiatan` (= `5b5c467`), cadangan
  `~/backups/mbp-db-pre-kegiatan-20261204-002833.sql.gz` dan `~/backups/mbp-storage-pre-kegiatan-20261204-002833.tar.gz`. Rollback cukup
  image. Image `pre-beranda-isi` sudah dihapus. Verifikasi tambahan: `/events`, `/events/contoh-kajian-ahad-pagi`, `/events?bagian=rutin|lewat|abc` → 200.
- 2026-12-04 warna tombol Sedekah + lintasan tab Kegiatan (`a163a44`, hanya CSS): image `mbp-website:pre-warna-sedekah` (= `9435971`), tanpa
  cadangan DB (data tidak berubah). Rollback cukup image.
- 2026-12-04 hari Ahad dalam singkatan (`72f0209` lalu `c4ebec2`, tanpa migrasi): image `mbp-website:pre-hari-ahad` (= `a163a44`), tanpa
  cadangan DB. Rollback cukup image.
- 2026-12-04 halaman Donasi E18 (`2f68298`, tanpa migrasi): image `mbp-website:pre-donasi` (= `c4ebec2`), cadangan
  `~/backups/mbp-db-pre-donasi-20261204-072024.sql.gz` dan `~/backups/mbp-storage-pre-donasi-20261204-072024.tar.gz`. Rollback cukup
  image. Verifikasi tambahan: `/donate`, `/donors` → 200, `/donate` tanpa kata "QRIS".
- 2026-12-05 halaman Keuangan E19 (`a38fa31`, tanpa migrasi): image `mbp-website:pre-keuangan` (= `2f68298`), cadangan
  `~/backups/mbp-db-pre-keuangan-20261205-003148.sql.gz` dan `~/backups/mbp-storage-pre-keuangan-20261205-003148.tar.gz`. Rollback cukup image.
  Image `pre-sorot-beranda` sudah dihapus. Verifikasi tambahan: `/finance`, `/finance?bulan=2026-09`, `/finance?bulan=abc` → 200.
- 2026-12-05 halaman Donatur E20 (`e7088ae`, tanpa migrasi): image `mbp-website:pre-donatur` (= `a38fa31`), cadangan
  `~/backups/mbp-db-pre-donatur-20261205-110901.sql.gz` dan `~/backups/mbp-storage-pre-donatur-20261205-110901.tar.gz`. Rollback cukup image.
  Image `pre-review-ui` sudah dihapus. Verifikasi tambahan: `/donors`, `/donors?periode=semua`, `/donors?bulan=abc&halaman=xyz` → 200.
- 2026-12-06 halaman Kabar E21 (`9846e2a`, tanpa migrasi): image `mbp-website:pre-kabar` (= `e7088ae`), cadangan
  `~/backups/mbp-db-pre-kabar-20261205-221458.sql.gz` dan `~/backups/mbp-storage-pre-kabar-20261205-221458.tar.gz`. Rollback cukup image.
  Image `pre-jadwal-sholat` sudah dihapus. Verifikasi tambahan: `/news`, `/news?page=2`, `/news/<slug>` (+ meta `og:*`), `/events?bagian=lewat` → 200.
- 2026-12-06 halaman Profil dan Struktur E22 (`c19e17e` lalu `5eb3d25`, tanpa migrasi): image `mbp-website:pre-profil-struktur` (= `9846e2a`), cadangan
  `~/backups/mbp-db-pre-profil-struktur-20261206-081956.sql.gz` dan `~/backups/mbp-storage-pre-profil-struktur-20261206-081956.tar.gz`. Rollback cukup image.
  Image `pre-warna-sedekah` dan `pre-hari-ahad` sudah dihapus. Verifikasi tambahan: `/about` (tanpa `wa.me`/`mailto:`), `/organization` → 200.
- 2026-12-06 halaman Galeri E23 (`2506181`, tanpa migrasi): image `mbp-website:pre-galeri` (= `5eb3d25`), cadangan
  `~/backups/mbp-db-pre-galeri-20261206-112822.sql.gz` dan `~/backups/mbp-storage-pre-galeri-20261206-112822.tar.gz`. Rollback cukup image (album contoh ada di DB;
  pulihkan cadangan DB bila ingin tanpa album). Image `pre-kegiatan` sudah dihapus. Data uji: `tautan_album` = `https://photos.google.com/` pada 7 Kegiatan/Kabar
  "(Contoh)" (tinker). Verifikasi tambahan: `/gallery`, `/gallery?page=abc`, `/gallery?page=9` → 200.
- 2026-12-07 halaman Kontak E24 (`918d0b3`, tanpa migrasi): image `mbp-website:pre-kontak` (= `2506181`), cadangan
  `~/backups/mbp-db-pre-kontak-20261206-173030.sql.gz` dan `~/backups/mbp-storage-pre-kontak-20261206-173030.tar.gz`. Rollback cukup image.
  Image `pre-donasi` sudah dihapus. Verifikasi tambahan: `/contact` → 200 (data deploy uji hanya alamat bawaan, tanpa WA/email).
- 2026-12-07 tema Dasbor E25 (`91ca5a9`, lalu R13 `a6594f0` dan R14 `49928ed`; tanpa migrasi): image `mbp-website:pre-dasbor-tema` (= `918d0b3`) dan
  `mbp-website:pre-dasbor-tema-r13` (= `91ca5a9`), cadangan `~/backups/mbp-db-pre-dasbor-tema-20261207-103535.sql.gz` dan
  `~/backups/mbp-storage-pre-dasbor-tema-20261207-103535.tar.gz`. Rollback cukup image. Verifikasi tambahan: `/dashboard` → 302 ke `/login`; cek tampilan
  Dasbor dengan sesi login (bagian "Cek tampilan di peramban").


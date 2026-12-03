# Grilling halaman Jadwal Sholat (arah Atap Sujud)

- **Status:** ronde 1 (Q1–Q8) dan ronde 2 (Q9–Q12) dijawab 2026-12-03: pemilik ikut semua saran Claude "sementara".
  Keputusan tercatat sebagai **E16** di `2026-11-30-publik-dasbor-redesain-design.md`. Frontier kosong. Prototipe `.impeccable/mocks/decision/jadwal-sholat-v1.html` (lokal, angka asli 761 hari dari deploy uji) dibuat 2026-12-03, dinilai pemilik; tambahan E16 no. 13 (lantai ikut langit di semua halaman publik). Pemilik setuju lanjut ke `autopilot` (2026-12-03).
- **Sesudah dijawab:** catat keputusan sebagai baris **E16** di `2026-11-30-publik-dasbor-redesain-design.md`. Bila jawabannya
  singkat atau bersyarat, ulangi tafsiran sebagai tabel dulu. Hitung ronde berikutnya (mis. susunan desktop, yang bergantung pada
  Q2/Q3). Sesudah frontier kosong, buat prototipe `.impeccable/mocks/decision/jadwal-sholat-v1.html` (HP 360 + desktop 1440,
  terang + gelap) untuk dinilai pemilik dengan melihat. Baru sesudah pemilik setuju, jalankan skill `autopilot`.
- Halaman ini juga mengerjakan **E12**, yang sudah diputuskan dan tidak ditanyakan lagi: nama waktu yang terlihat = **Zuhur**/**Asar**
  di semua tempat; kunci data `dzuhur`/`ashar` tetap.

## Fakta (dicek 2026-12-03)

- Berkas: `resources/views/pages/⚡jadwal-sholat.blade.php` (rute `/prayer-times`, 116 baris).
  - Masih gaya lama: kotak "Jadwal Hari Ini" 7 waktu (melanggar "Tanpa kartu" di `DESIGN.md`), lalu tabel bulan ini 8 kolom
    (Tanggal + Imsak, Subuh, Terbit, Dzuhur, Ashar, Maghrib, Isya).
  - Di HP 360 tabel harus digeser ke samping.
  - Tidak ada navigasi bulan, tanggal Hijriah, keterangan cara hitung, atau tombol cetak.
- Tangkapan sebelum redesain (lokal, gitignored): `.impeccable/review/jadwal-sebelum/` (`hp-terang`, `hp-gelap`, `tab-760`,
  `desk-terang`). Skrip render Camoufox: `.impeccable/review/camoufox-render.sh` (ganti `B=` dan folder keluaran).
- `App\Support\JadwalSholat`: `hari(CarbonImmutable)` dan `bulan(int $tahun, int $bulan)` (bulan mana pun). Cara hitung:
  - Subuh 20°, Isya 18°, Terbit/Maghrib 0,833°, Asar faktor 1 (Syafi'i), Imsak = Subuh − 10 menit, WIB;
  - koreksi menit per waktu dari Setting `jadwal_sholat.koreksi` (Dasbor → Pengaturan Jadwal Sholat), batas ±30, bawaan +2
    (Terbit −2).
- Ejaan Dzuhur/Ashar yang masih terlihat:
  - `⚡jadwal-sholat.blade.php` (`ucfirst($waktu)`);
  - `app/Support/JadwalKegiatan.php:35-36` (`NAMA_BADAL`, "ba'da Dzuhur");
  - `app/Filament/Resources/Kegiatan/Schemas/KegiatanForm.php:57-58`;
  - `app/Filament/Pages/PengaturanJadwalSholat.php` (label `ucfirst`, ringkasan baris 84).
  - Beranda (`⚡beranda.blade.php:22-23`) dan `resources/js/langit.js` sudah Zuhur/Asar; Beranda menamai Zuhur hari Jumat "Jumat".
- Aturan desain yang mengikat: Aturan Satu Garis Atap (kurva atap hanya di Beranda), tanpa kartu, pita Sedekah satu-satunya wadah
  berlatar, angka memakai kelas `angka`, waktu lewat diredupkan dengan warna (bukan opasitas).

## Referensi Mobbin

- Strip tanggal mingguan: [Joi](https://mobbin.com/screens/0fed9800-c969-4878-9b3e-0cd72857a31b),
  [Grab Driver](https://mobbin.com/screens/1d527075-f86f-4a32-b806-79909906c646),
  [Open](https://mobbin.com/screens/1e339d42-4e73-4aab-b876-429c65c0a3d7).
- Tab Hari ini/Besok: [FotMob](https://mobbin.com/screens/fae49142-2f15-48b0-b54a-5ab99f6faf50).
- Daftar waktu bergaris tanpa kotak: [Sunlitt](https://mobbin.com/screens/38d88fa6-3308-475c-aa37-e0db8f9f99da).

## Ronde 1 (dijawab: ikut saran)

Pintasan Beranda <1080px (perluasan dari <720px yang disepakati di E15) tidak dikeberatkan pemilik dan sudah tercatat.

❓ **Q1** - **Peran halaman**: Beranda sudah menampilkan jam besar, hitung mundur, dan lima waktu hari ini di garis atap. Halaman
Jadwal bisa (A) mengulang hari ini dengan gaya besar, atau (B) fokus melihat ke depan: hari ini sebagai daftar ringkas, lalu hari
lain dan bulan penuh. Garis atap tetap hanya di Beranda.

➡️ B. Halaman Jadwal untuk melihat ke depan, tanpa jam besar dan tanpa garis atap.

❓ **Q2** - **Bagian atas**: daftar tujuh waktu (Imsak, Subuh, Terbit, Zuhur, Asar, Maghrib, Isya) berupa baris bergaris, bukan
kotak. Di atasnya strip 7 hari (hari ini sampai 6 hari ke depan); mengetuk tanggal mengganti isi daftar. Bila yang dipilih hari
ini, waktu berikutnya ditandai emas dengan "dalam 1 jam 17 menit" dan waktu yang lewat diredupkan seperti Beranda. Alternatif:
cukup daftar hari ini tanpa strip.

➡️ Ya: strip 7 hari dan daftar bergaris, dengan waktu berikutnya ditandai saat hari ini dipilih.

❓ **Q3** - **Tabel bulan di HP**: delapan kolom tidak muat di 360px. (A) Tabel tetap 8 kolom dan digeser ke samping, kolom
tanggal menempel; atau (B) di HP hanya tanggal + 5 waktu wajib (Subuh, Zuhur, Asar, Maghrib, Isya). Imsak dan Terbit tetap di
daftar harian, dan di tablet/desktop tetap 8 kolom.

➡️ B.

❓ **Q4** - **Bulan lain**: tombol "‹ November" dan "Januari ›" di atas tabel (`?bulan=2027-01`), dibatasi 12 bulan ke depan dan ke
belakang. Gunanya antara lain melihat jadwal Ramadan 1448 H (sekitar Februari 2027) dari jauh hari.

➡️ Ya, dengan batas ±12 bulan.

❓ **Q5** - **Jumat**: di daftar harian, Zuhur hari Jumat dinamai "Jumat" seperti Beranda. Di tabel bulan kolomnya tetap "Zuhur",
baris Jumat hanya ditebalkan sedikit di kolom tanggal.

➡️ Ya.

❓ **Q6** - **Keterangan cara hitung**: satu baris kecil di bawah tabel: "Dihitung untuk lokasi Masjid Bukit Palma (Subuh 20°, Isya
18°, Asar mazhab Syafi'i), sudah disesuaikan pengurus." Tujuannya supaya jamaah tahu asal angkanya, terutama bila beda satu dua
menit dengan aplikasi lain.

➡️ Ya, satu baris itu.

❓ **Q7** - **Tanggal Hijriah**: tidak ditampilkan dulu. Kalender Hijriah hitungan (Umm al-Qura) sering selisih sehari dengan
penetapan Kemenag, terutama awal Ramadan dan Syawal. Bisa ditambah nanti bila pengurus mau mengisi atau mengoreksinya sendiri.

➡️ Ya, tanpa Hijriah untuk sekarang.

❓ **Q8** - **Cetak**: tombol "Cetak" yang mencetak tabel bulan dalam satu halaman A4 rapi (logo, nama masjid, bulan, cara
hitung), tanpa kop, bilah, atau penutup, untuk ditempel pengurus di papan masjid. Cukup gaya cetak (`@media print`), tanpa PDF
atau dependensi baru.

➡️ Ya, tombol Cetak untuk satu halaman A4.

## Ronde 2 (dijawab: ikut saran)

- **Q9** HP: ketuk baris tabel bulan memunculkan "Imsak · Terbit" di bawahnya (Imsak Ramadan tetap terlihat di HP).
- **Q10** Sesudah Isya pilihan strip pindah otomatis ke besok, Subuh emas + hitung mundur.
- **Q11** Desktop ≥1080px dua kolom (kiri strip + daftar menempel, kanan bulan + tabel + cara hitung + Cetak).
- **Q12** Hari ini di tabel: tanggal emas + garis emas tipis kiri, tanpa latar.

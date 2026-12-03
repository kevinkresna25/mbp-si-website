# Grilling halaman Kegiatan (arah Atap Sujud)

- **Status:** ronde 1 (Q1–Q9), ide a/b/c, dan ronde 2 (Q10–Q16) dijawab 2026-12-03 (ikut saran Claude "sementara"), tercatat
  sebagai **E17**. Frontier kosong. Prototipe `.impeccable/mocks/decision/kegiatan-v1.html` (lokal, data contoh) dibuat 2026-12-03,
  menunggu penilaian pemilik. Temuan dari prototipe: rutin pekanan (TPQ, Tahsin) memenuhi agenda 30 hari dan mengulang isi kolom
  Kegiatan rutin; varian `?agenda=ringkas` (rutin pekanan hanya muncul di agenda bila Libur) disediakan untuk dibandingkan.
- **Revisi prototipe 2026-12-03** (pemilik: di HP gulir ke Rutin/Sudah lewat terlalu panjang; minta perbaikan lewat Mobbin, skill
  desain, `modern-web-guidance`), disetujui pemilik ("bolehh wes"), tercatat E17 no. 17–20: (a) **agenda ringkas**; (b) HP/tablet <1080px: **tab
  Agenda · Rutin · Sudah lewat** dalam satu lintasan (ala Strava/Luma/Meetup), menempel saat gulir, tab terpilih = isi gelap + garis
  pendek (bukan warna saja), `role=tablist/tab/tabpanel`, panah kiri/kanan + Enter, panel lain `hidden="until-found"` (Cari di
  halaman tetap menemukan, `beforematch` memindah tab), `?bagian=` di alamat, `scroll-padding-block` untuk kop tab dan bilah;
  desktop tanpa tab; (c) judul bagian "Agenda" + keterangan "30 hari ke depan" (sama dengan nama tab); (d) blok tanggal detail
  terbaca pembaca layar; paginasi disembunyikan bila satu halaman; hover hanya untuk pointer. Catatan implementasi: panel awal
  harus dirender server dengan `hidden` yang benar (bukan menunggu JS), dan di ≥1080px dibuka lagi lewat CSS.
- **Sesudah dijawab:** ulangi tafsiran sebagai tabel bila jawabannya singkat atau bersyarat, lalu catat sebagai baris **E17** di
  `2026-11-30-publik-dasbor-redesain-design.md`. Ronde berikutnya: susunan desktop ≥1080px (bergantung pada Q1/Q2), urutan Kegiatan
  rutin, dan detail lain yang terbuka. Sesudah frontier kosong, prototipe `.impeccable/mocks/decision/kegiatan-v1.html` (HP 360 di
  beberapa jam langit, terang + gelap; desktop 1440) dinilai pemilik dengan melihat, baru `autopilot`.

## Fakta (dicek 2026-12-03)

- Rute: `/events` → `resources/views/pages/kegiatan.blade.php` (282 baris), `/events/{slug}` →
  `resources/views/pages/kegiatan-detail.blade.php` (194 baris). Keduanya masih gaya lama (`neutral-*`, `max-w-3xl`, judul bagian
  dengan ikon lengkung, yaitu sisa arah "Shaf" yang menurut `DESIGN.md` tidak boleh dihidupkan lagi; juga dipakai di donasi, kontak,
  privasi, profil, struktur).
- Daftar `/events` sekarang tiga bagian:
  - **Akan datang**: 30 hari ke depan (maks 50 kemunculan) dikelompokkan per tanggal; tiap baris judul, jam/"ba'da …" atau lencana
    berbingkai "Libur" (+ alasan), lalu jenis · pemateri · tempat.
  - **Kegiatan rutin**: semua Kegiatan rutin aktif, urut judul, dengan kalimat jadwal ("Ahad pekan ke-2 dan ke-4 ba'da Subuh").
  - **Sudah lewat**: arsip 12 per halaman, terbaru dulu.
  - Tautan "Galeri" di kepala halaman.
- Detail: judul, poster (bila ada, tautan ke ukuran penuh), daftar Jenis/Jadwal/Pemateri/Tema/Tempat, Keterangan, "5 jadwal
  berikutnya" (khusus rutin, termasuk Libur), "Buka album foto" (bila ada tautan album https).
- Model `Kegiatan`: `judul, jenis (Kajian | Sosial | Peringatan Hari Besar | Lainnya), pemateri, tema, tempat, keterangan, rutin,
  mulai, sampai, hari[], pekan[], jam, badal (ba'da Subuh … Isya), gambar, tautan_album, tampil`; Libur per tanggal di `KegiatanLibur`.
  `JadwalKegiatan::sudahLewat` menganggap kegiatan selesai 2 jam sesudah mulai.
- Beranda (E15) sudah punya "Kegiatan terdekat" (14 hari, tiap Kegiatan sekali): baris dengan blok tanggal (angka besar + hari),
  judul (tema masuk judul), "Hari ini/Besok · jam · pemateri · tempat" (tempat tidak diulang bila di masjid sendiri), tautan "Semua".
- Data contoh deploy uji: 4 Kegiatan (2 kajian rutin, kerja bakti, peringatan hari besar), semua tanpa gambar.
- Aturan desain yang mengikat: tanpa kartu, bagian dipisah jarak dan garis tipis, pita Sedekah satu-satunya wadah berlatar (pita
  sorotan `--jadwal-sorot` E16 sudah jadi pengecualian untuk "berikutnya/hari ini"), emas = cahaya, angka kelas `angka`, keadaan
  dibedakan lewat pita/ketebalan, bukan warna pudar atau label ramai (memori keterbacaan jamaah sepuh).

## Referensi Mobbin (20, dikumpulkan atas permintaan pemilik 2026-12-03)

Daftar, HP:
1. [ClassPass](https://mobbin.com/screens/92ed613f-effa-4c81-9db2-283d6a4e9437): judul tanggal ("Today", "Sat 5"), jam di kolom kiri, garis tipis.
2. [Open](https://mobbin.com/screens/542bf1bf-5051-45ae-a9ff-265577c78051): strip minggu, jam monospace di kiri, label jenis kecil di atas judul.
3. [Luma](https://mobbin.com/screens/8980d3b1-7174-40a2-bd41-7260b304198d): "8 July / Wednesday" (tanggal tebal, hari redup), gambar kecil kiri.
4. [DICE](https://mobbin.com/screens/5a42041a-550a-4a94-8fde-b292eec2c00f): strip hari berbentuk pil, daftar padat bergambar.
5. [Spotify](https://mobbin.com/screens/33e857e6-817e-4402-98b2-760b8f6ad236): blok tanggal kecil "Dec 14", baris "Sun 6:00 PM • tempat".
6. [Garmin Connect](https://mobbin.com/screens/6b9b2400-174d-42f9-ba44-eebd8ea64f22): blok tanggal tiap hari, hari kosong "Rest Day" redup.
7. [Meetup (lewat)](https://mobbin.com/screens/59a2607a-02df-46bd-9c3c-3749069f1753): Upcoming/Past, kelompok per bulan, tanggal huruf kapital kecil di atas judul.
8. [SCMP](https://mobbin.com/screens/848395c5-d4fd-4a58-885b-f93b1a171cd9): agenda berita, tanggal besar "20 JAN" di kiri.
9. [Google Arts & Culture](https://mobbin.com/screens/1627dab3-55bb-4e71-8225-2355d4cc36c8): "What's on", satu sorotan besar lalu daftar kecil, "Show all events".
10. [Paramount+](https://mobbin.com/screens/e873b62c-4980-4382-bcd9-2ad959d05485): jadwal siaran, baris "LIVE" di atas, jam kiri + keterangan.

Daftar, desktop:
11. [Luma web](https://mobbin.com/screens/c87dc162-5f09-438b-a9be-8c6a21597a4c): garis waktu vertikal bertitik, "Today Tuesday" / "Tomorrow Wednesday".
12. [Sweatpals](https://mobbin.com/screens/05e9f0a6-db81-4efa-aa67-1ae733110c67): strip 7 hari bulat, baris jam + durasi.
13. [Meetup web](https://mobbin.com/screens/ff4440e5-fa9d-4fc5-8b7a-d24881ae2598): Upcoming/Past, tanda "Cancelled" di gambar.

Detail, HP:
14. [adidas Running](https://mobbin.com/screens/fdaf7dbf-34d1-4610-89ec-96de84bcbd3d): tanggal "05 DEC" bertumpuk di samping judul besar, baris ikon Tanggal/Waktu.
15. [Lex](https://mobbin.com/screens/d4b85dc9-3b5e-401f-a693-69e2eb2ab5fd): blok kalender sobek "Sun Aug 31" di samping judul, tombol bagikan bulat.
16. [Strava](https://mobbin.com/screens/83925908-0d04-4338-a1cc-16a45dd8d79c): "Every 2 weeks on Sunday and Saturday" di bawah tanggal, tombol Share lebar di bawah.
17. [Discord](https://mobbin.com/screens/7e3dad9d-8468-42d2-a191-4909b3c2f553): "Events in series", baris pertama disorot.

Detail, desktop:
18. [Luma web](https://mobbin.com/screens/a02338c1-09a9-400f-a4a3-d9f52ea37820): poster kiri, judul + blok tanggal "NOV 13" kanan, "Starting in 3h 59m".
19. [Sweatpals](https://mobbin.com/screens/814908d1-e703-4ffc-ab7e-e1e1a7017cf4): "Repeats monthly" di bawah tanggal, lokasi bertaut peta.
20. [Posh](https://mobbin.com/screens/b23b0472-1e6c-4f58-b6d0-d95478726ead): judul huruf besar kapital, tempat + waktu dua baris, garis pemisah tipis.

## Ronde 1

- **Q1** Peran: agenda lengkap 30 hari (lanjutan "Semua" dari Beranda), baris memakai pola Beranda.
- **Q2** Susunan HP: Agenda → Rutin → Sudah lewat, tanpa strip 7 hari.
- **Q3** Agenda: blok tanggal hanya di baris pertama tiap tanggal, "Hari ini"/"Besok" sebagai awalan.
- **Q4** Hari ini: pita sorotan yang sama dengan Jadwal, tanpa status "sedang berlangsung".
- **Q5** Libur: kata "Libur" tebal menggantikan jam + alasan di bawahnya, tanpa lencana berbingkai.
- **Q6** Tanpa gambar di daftar; poster hanya di detail.
- **Q7** Tanpa saringan jenis untuk sekarang.
- **Q8** Detail: kapan berikutnya paling atas (besar), lalu pemateri/tempat/tema, poster sesudahnya, 5 jadwal berikutnya dengan
  yang pertama berpita.
- **Q9** Detail: tombol "Bagikan" (Web Share, cadangan tautan WhatsApp), tanpa "Tambah ke kalender".

Ide dari referensi (ikut saran Claude): **(a)** garis waktu tegak bertitik ala Luma web untuk agenda, titik hari ini emas;
**(b)** tanggal besar bertumpuk di samping judul detail ala adidas/Lex; **(c)** Libur redup ala Garmin **tidak dipakai**, karena
memori keterbacaan jamaah sepuh menolak keadaan yang dibedakan dengan warna pudar; Q5 (kata "Libur" tebal) tetap.

## Ronde 2

- **Q10** Garis waktu (a) dipakai di semua ukuran (satu pola), di HP garisnya tipis di kiri blok tanggal.
- **Q11** Desktop ≥1080px: kiri agenda garis waktu, kanan "Kegiatan rutin" menempel saat gulir; "Sudah lewat" di bawah selebar penuh.
- **Q12** Kegiatan rutin urut menurut kemunculan berikutnya; kalimat pola di bawah judul.
- **Q13** Sudah lewat: dikelompokkan per bulan (ala Meetup), 12 per halaman seperti sekarang.
- **Q14** Detail Kegiatan yang sudah lewat: tanggal bertumpuk tetap tampil tanpa pita, baris "Sudah berlangsung"; Bagikan tetap.
- **Q15** Detail desktop dengan poster: poster kiri, info kanan (ala Luma web); tanpa poster satu kolom.
- **Q16** Tempat di luar masjid diberi tautan "Buka di peta" (pencarian Google Maps); tanpa hitung mundur di detail.

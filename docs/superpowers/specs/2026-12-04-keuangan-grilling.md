# Grilling halaman Keuangan (arah Atap Sujud)

- **Status:** selesai 2026-12-05. Ronde 1–2 dijawab "ikut saran Claude"; sesudah prototipe v1 pemilik minta lebih sederhana (terlalu banyak
  angka) dan tanpa baris "Ingin ikut bersedekah?"; ronde prototipe v2→v3 di bawah. Tabel akhir dikonfirmasi pemilik ("okee gas wes boleh"), dicatat sebagai
  **E19** di `2026-11-30-publik-dasbor-redesain-design.md`. Prototipe acuan `.impeccable/mocks/decision/keuangan-v3.html` (tangkapan di
  `.impeccable/review/keuangan-v3/`). Berikutnya: `autopilot` tahap Keuangan.

## Fakta (dicek 2026-12-04)

- Rute: `/finance` → `resources/views/pages/keuangan.blade.php` (578 baris), judul "Laporan Keuangan". Gaya lama: `neutral-*`,
  kartu bergaris, tabel polos, batang grafik hijau `emerald-600` (melanggar `DESIGN.md`).
- Data hanya dari bulan yang sudah **Tutup Buku** (`TutupBuku`, `LaporanBulanan::buat`); bulan berjalan tidak tampil. Rincian Rekening
  sengaja tidak dimuat di halaman publik. Cetak (`/finance/print/...`) dan bukti transaksi hanya untuk pengurus (auth + Gate).
- Isi sekarang, berurutan:
  1. Judul + paragraf Tutup Buku ("Angka bulan yang sudah Tutup Buku dikunci dan tidak berubah lagi; koreksi dicatat di bulan berikutnya.").
  2. **Saldo per Dana**: kotak per Dana, posisi akhir bulan **terakhir** Tutup Buku (tidak ikut bulan yang dipilih).
  3. **Pilih Bulan Laporan**: pil semua bulan yang sudah Tutup Buku (`?bulan=YYYY-MM`), bertambah terus tiap bulan.
  4. **Ringkasan Bulan …**: satu tabel per Dana: Saldo Awal Bulan, (Saldo Awal Peralihan), Pemasukan per Kategori + total,
     Pengeluaran per Kategori + total, (Pindah Dana Masuk/Keluar), Saldo Akhir Bulan. Dana tanpa gerak tetap tampil penuh berisi Rp0.
  5. **Grafik tahun berjalan**: 12 bulan, batang pemasukan (hijau) dan pengeluaran (abu), bulan belum Tutup Buku tertulis "Belum Tutup
     Buku"; lalu **tabel yang sama** diulang (Bulan, Pemasukan, Pengeluaran).
- Temuan audit HP 2026-11-30 (spek redesain bagian C): sekitar 4.900 px di HP, tabel tahunan terpotong di kanan ("Belum Tutup Buk"),
  pil turun baris.
- Data contoh deploy uji: 4 Dana (Operasional, Pembangunan, Zakat Fitrah, Zakat Mal), 2 bulan Tutup Buku (September, Oktober 2026);
  Zakat Fitrah Rp0 di semua baris.
- Aturan yang mengikat: tanpa kartu; pita Sedekah satu-satunya wadah berlatar (jadi angka Keuangan berdiri di batu); emas = cahaya
  (bukan isian grafik di batu); hijau hanya di logo; angka kelas `angka`; keadaan dibedakan lewat bidang/ketebalan, bukan warna pudar
  (jamaah sepuh); istilah Tutup Buku hanya di Keuangan dengan penjelasan satu kalimat (E15 no. 6); halaman publik tidak menyebut cara
  bayar (E18 no. 13). Keuangan = area review keamanan bila kode laporan tersentuh.

## Referensi Mobbin (20, atas permintaan pemilik 2026-12-04: profesional, rapi, unik, modern)

Profesional (laporan yang bisa dipercaya, angka jelas):
1. [QuickBooks](https://mobbin.com/screens/99caba2f-89f4-4f74-ba48-eeac903a7704): laporan satu kolom berjenjang: Pemasukan → total → Pengeluaran → total → hasil bersih, catatan kecil di bawah.
2. [Xero](https://mobbin.com/screens/9494b39d-0962-4253-81ce-bb0a8fcaab6f): judul kelompok tebal, baris rincian, total bergaris.
3. [Upwork](https://mobbin.com/screens/87c3379b-2f64-40fd-b0d6-bbf30afd8985): empat angka sejajar bergaris, tabel, "this report is updated every hour".
4. [Meetup](https://mobbin.com/screens/a9173330-af1f-4321-9a22-f73abe6be351): ringkasan uang komunitas: Cash In per sumber, total, Expenses, Net.
5. [Monarch web](https://mobbin.com/screens/a36680be-a37b-4106-bc2c-389964a31f88): empat angka di atas, grafik arus kas, ringkasan di samping.

Rapi (tanpa kartu, baris bergaris, satu kolom):
6. [Monarch](https://mobbin.com/screens/5865f940-c2bf-4edb-b765-af3684aad5ef): "July 2025" lalu tiga baris Income / Expenses / Savings bergaris.
7. [Lloyds](https://mobbin.com/screens/6627d8e3-daf4-4ea5-9a9d-dd7c5bae3cf0): ‹ July › panah besar, total, baris kategori + jumlah transaksi.
8. [YNAB](https://mobbin.com/screens/8d4d0215-caa1-4c47-81df-81e7f3b7639c): total besar, kategori berbaris, nominal kanan, jalur tipis.
9. [Origin](https://mobbin.com/screens/ffff5f8c-16be-423b-9387-193ed251fb63): Income, Expenses, lalu Net Cash Flow bergaris.
10. [Quicken](https://mobbin.com/screens/2486b1b1-13a5-4424-82c9-6dd4ce0ee371): "December 2024" dengan panah, baris rincian bergaris.

Unik/menarik:
11. [Monzo](https://mobbin.com/screens/5e23f085-6193-4610-bad2-9ab4d806f69f): judul berupa kalimat ("Your average monthly spending is £1,373") + grafik dengan garis rata-rata.
12. [Wise](https://mobbin.com/screens/e48a261e-ef6f-475e-9769-23f742453fc1): batang per bulan sekaligus pemilih bulan.
13. [Copilot](https://mobbin.com/screens/f3c595f2-2a78-44c9-beee-5707a3babf42): grafik setahun, lalu "Monthly totals" per bulan bergaris.
14. [Origin Sankey](https://mobbin.com/screens/7aae5ffd-d9dd-4da9-ac44-513d26e1228d): aliran uang dari pemasukan ke tiap kategori.
15. [Rocket Money](https://mobbin.com/screens/dcfec893-ee01-4080-81d3-74f6bc83a090): kotak bulan berisi dua batang mini (masuk vs keluar) sebagai pemilih.

Modern:
16. [CRED](https://mobbin.com/screens/7f33e880-f2cb-450b-a1bd-90def15a9e64): judul serif, total bulan, 12 batang satu warna.
17. [Revolut](https://mobbin.com/screens/69913e7a-7c90-4051-9fe1-84f2f55920d9): angka besar, rata-rata per bulan, batang hitam, kategori.
18. [Ubank](https://mobbin.com/screens/5f44b5d5-380d-4eb6-a0c9-a168e20ef257): "In & Out", batang dua warna, panah periode, Money in / Money out.
19. [Lloyds](https://mobbin.com/screens/f06acbc4-ffaa-4b40-8e2c-464e80f3e53c): dua batang besar berdampingan, angka di bawahnya.
20. [Origin](https://mobbin.com/screens/bde9a7b4-75d4-4490-985c-7457d86d980f): batang masuk di atas garis nol, keluar di bawah, empat angka.

## Ronde 1

- **Q1** Peran: laporan untuk jamaah awam (uang masjid ada berapa, bulan ini masuk berapa, keluar untuk apa); laporan akuntansi lengkap
  tetap di Dasbor dan cetak pengurus.
- **Q2** Urutan HP: judul + kalimat Tutup Buku → pemilih bulan → tiga angka → rincian per Dana → satu tahun sekilas. Kotak "Saldo per
  Dana" terpisah dihapus; saldo masuk rincian tiap Dana dan ikut bulan yang dipilih.
- **Q3** Pemilih bulan "‹ Oktober 2026 ›", panah 44px, mati di bulan tertua/terbaru; `?bulan=` tetap.
- **Q4** Tiga angka di batu tanpa wadah: Saldo akhir (semua Dana) besar, Pemasukan + Pengeluaran di bawahnya; rupiah penuh, tanpa hijau/merah.
- **Q5** Blok per Dana: nama + saldo akhir sebaris tebal, Pemasukan/Pengeluaran per kategori (nominal kanan, tanpa jalur), saldo awal
  dan Pindah Dana kecil bila ada; Dana tanpa gerak satu baris "Tidak ada transaksi bulan ini"; semua terbuka, tanpa buka-tutup.
- **Q6** Satu tahun sekilas: daftar bulan yang sudah Tutup Buku di tahun bulan terpilih (tanpa baris "Belum Tutup Buku"), Pemasukan +
  Pengeluaran + dua jalur tipis tinta (pemasukan pekat, pengeluaran garis); tiap baris tautan ke bulan itu, bulan terpilih tebal.
  Menggantikan grafik hijau dan tabel kembar.
- **Q7** Istilah: "Saldo awal", "Saldo dari catatan lama", "Pindahan dari dana lain" / "Dipindah ke dana lain"; Pemasukan/Pengeluaran
  tetap; Dasbor tidak berubah.
- **Q8** Satu kalimat di bawah judul: "Laporan tiap bulan sesudah Tutup Buku; angkanya dikunci, koreksi dicatat di bulan berikutnya."
- **Q9** Belum ada laporan: "Laporan pertama tampil sesudah Bendahara menutup buku bulan pertama.", tanpa kotak.
- **Q10** Baris akhir "Ingin ikut bersedekah?" + tautan ke Donasi (tanpa cara bayar); cetak/PDF tetap untuk pengurus.

## Ronde referensi

- **Q11** Gaya profesional + rapi: laporan berjenjang (QuickBooks, Meetup), panah bulan (Lloyds, Quicken), baris bergaris (Monarch);
  tanpa Sankey dan batang warna-warni.
- **Q12** Kalimat ringkasan ala Monzo di atas tiga angka: "Bulan Oktober 2026 kas masjid bertambah Rp4.500.000." / "berkurang …";
  dibedakan dengan kata, bukan warna; selisih = saldo akhir − saldo awal semua Dana (saldo dari catatan lama tidak ikut).
- **Q13** Satu tahun sekilas tetap daftar (Q6), bukan grafik batang; batang bisa ditambah nanti bila data setahun penuh.

## Ronde 2

- **Q14** Desktop ≥1080px: bagian atas selebar penuh (judul, kalimat Tutup Buku, pemilih bulan, kalimat ringkasan, tiga angka sejajar),
  lalu dua kolom: kiri rincian per Dana, kanan "Tahun 2026" daftar bulan menempel saat digulir.
- **Q15** Urutan Dana tetap tiap bulan (urutan Dasbor); Dana tanpa gerak tetap di tempatnya sebagai satu baris.
- **Q16** Kategori dalam Dana urut nominal terbesar dulu (hanya halaman publik; cetak pengurus tetap).
- **Q17** Label "Saldo akhir", "Pemasukan", "Pengeluaran"; kalimat "bertambah Rp…" / "berkurang Rp…" / "tetap", angka dan kata
  kerja tebal.
- **Q18** Tautan "Lihat tahun 2025" di bawah daftar bila ada bulan Tutup Buku di tahun sebelumnya; panah bulan melewati batas tahun;
  tanpa pemilih tahun terpisah.

## Ronde prototipe (v1 → v3, 2026-12-04/05)

- **Masukan v1 (pemilik):** "Ingin ikut bersedekah?" dobel dengan bilah dan ramai; UI terlalu banyak angka (±65 angka di HP), minta lebih sederhana
  dengan referensi Mobbin (Coinbase ringkasan, Rocket Money daftar akun, Monarch dua baris Masuk/Keluar).
- **v2:** satu kalimat + angka besar + bertambah/berkurang + Masuk/Keluar; bagian baru "Dipakai untuk"; per Dana satu baris, rincian di balik "Lihat
  rincian"; daftar tahun dan ajakan dihapus; ±12 angka terlihat.
- **v3 (Mobbin: Lloyds Breakdown, Rocket Money, Quicken, Wealthsimple, Wise, Chime):** Dana pertama yang punya gerak terbuka sejak awal (mengajari bahwa
  baris bisa dibuka; pemilik memilih (a) walau pengeluarannya tampil dua kali); "Laporan bulan lain" berupa kotak nama bulan tanpa angka.
- **Pemeriksaan ukuran/latar (pemilik minta, gambar dilihat):** 320/360/390/768/1024/1440 di Subuh, pagi, siang, Maghrib, malam, terang + gelap. Diperbaiki:
  "September" meluber di 320 (2 kolom <360px), kotak bulan terlalu lebar di tablet/desktop (6 kolom 720–1079px), judul "Keluar" di rincian menempel.
- **Desktop (pemilik: "layoutnya ga sama dengan fitur lain"):** disamakan dengan Kegiatan/Donasi: lebar penuh, judul sejajar logo, dua kolom, kanan
  Laporan bulan lain menempel.
- **Bertahun-tahun (pemilik: 4–5 lalu 10–15 tahun):** baris "Tahun" (4 per baris) + "Bulan di tahun …"; 15 tahun = 4 baris tahun, masih muat di kolom
  kanan desktop. HP 320 + saldo 9 digit: nama Dana dan saldo 1rem. Lebih dari 20 tahun (per dasawarsa) ditunda.
- **Tabel akhir:** 13 butir, sama dengan E19 no. 1–13.

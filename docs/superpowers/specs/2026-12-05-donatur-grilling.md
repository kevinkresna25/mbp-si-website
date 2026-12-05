# Grilling halaman Donatur (arah Atap Sujud)

- **Status:** selesai 2026-12-05. Ronde 1–2 dan Q20 "ikut saran Claude"; sesudah tabel pertama pemilik minta bisa melihat per bulan, "Sepanjang
  masa" tetap ada tetapi bukan tautan di bawah, pagination, dan Sepanjang masa hanya Terbesar/Paling rutin (Q21–Q24, prototipe v2). Tabel akhir
  dikonfirmasi pemilik ("yakk boleh wes lanjutkan aja"), dicatat sebagai **E20** di `2026-11-30-publik-dasbor-redesain-design.md`. Prototipe acuan
  `.impeccable/mocks/decision/donatur-v2.html`. Berikutnya: `autopilot` tahap Donatur.

## Fakta (dicek 2026-12-05)

- Rute: `/donors` → `resources/views/pages/donatur.blade.php` (274 baris), judul "Donatur Masjid Bukit Palma". Gaya lama: `neutral-*`,
  tab dan pil periode berbentuk tombol bertepi.
- Data: `App\Support\Qris\DaftarDonatur`, hanya Sedekah QRIS lunas (sedekah lewat website). `terbaru` (20 baris: nama, nominal, waktu;
  bertanda Hamba Allah tampil "Hamba Allah"), `terbesar` / `palingRutin` (20 baris, urutan berbagi bila nilai sama, **tanpa** Hamba
  Allah), `ringkasan` (total + jumlah donatur unik, termasuk Hamba Allah), `hambaAllah` (jumlah + total). `urutanRutin` dipakai
  Ringkasan Dasbor.
- Periode: `PeriodeDonatur` Pekan / Bulan / Semua (WIB), `?periode=` dan `?tab=` di URL; bawaan `terbaru` + `bulan`. Periode saat ini
  juga menyaring tab Terbaru.
- Isi sekarang, berurutan: judul + "Rp… dari N donatur · Desember 2026" + tautan "Sedekah sekarang" → 3 tab Terbaru · Terbesar ·
  Paling Rutin → 3 pil periode → daftar (Terbaru: nama, "5 Des 2026, 14:05", nominal; lainnya: "1." nama, total / "4 kali") → baris
  "Hamba Allah: N sedekah, Rp…" (bukan di Terbaru) → "Hanya sedekah lewat website yang dihitung."
- Ditaut dari: Beranda bagian "Donatur terbaru" (3 terbaru, sepanjang masa, tautan "Semua"), Donasi bagian Laporan terbuka ("Daftar
  donatur"), lembar Lainnya.
- Keputusan lama yang berlaku (spek redesain bagian B): no. 9 (ringkasan, 3 tab, daftar bernomor polos, baris Hamba Allah), no. 10
  (tanpa podium, tingkat, grafik lomba, kata "lomba"/"juara"/"terajin"), no. 19 (Hamba Allah per transaksi). E18 no. 13: halaman publik
  tidak menyebut cara bayar; E18 no. 14: tautan "Sedekah sekarang".
- Usulan 2026-12-04 yang sudah disetujui pemilik (jamaah sepuh tidak sadar tombol pengubah daftar): tanpa tombol fitur tambahan; terbuka
  langsung daftar bulan ini terbaru; satu baris 3 tab berkata jelas; periode bukan deret tombol (mis. "Lihat sepanjang masa"); judul daftar
  menyebut isi.
- Pola rumah yang bisa dipakai ulang: tab Kegiatan (E17, `role="tablist"`, lintasan di HP, menempel), bidang penuh `teks` berhuruf `batu`
  untuk pilihan terpilih (Keuangan E19 no. 7), tata letak desktop dua kolom Kegiatan/Donasi/Keuangan.
- Donatur = data donasi publik → review keamanan bila kode data tersentuh.

## Referensi Mobbin (20, atas permintaan pemilik 2026-12-05: profesional, rapi, unik, modern)

Profesional:
1. [GoFundMe web](https://mobbin.com/screens/db6ce68a-94b5-4f3c-81fa-22d6f0e6e537): kartu samping 5 donatur terbaru, "See all" / "See top".
2. [GoFundMe iOS](https://mobbin.com/screens/1370e693-f0f1-4c1d-9750-34a2255ce5b9): dikelompokkan per hari, "Smith Roe donated $100".
3. [PayPal](https://mobbin.com/screens/5c2a0973-fd7b-46a3-92ba-9469923da024): "Donations (1)", donatur Anonymous dengan pesan.
4. [Insight Timer](https://mobbin.com/screens/6d35f08c-fbe6-4784-9dff-611acb8a3e60): judul serif, "SGD 2.98 · Donated on 21 Jul 2026".
5. [Uniswap](https://mobbin.com/screens/b1f703f2-b6d8-4c53-aded-e2eba163a383): tabel aktivitas, waktu relatif di kanan.

Rapi:
6. [Believe](https://mobbin.com/screens/13cba083-8369-4098-8800-253c652932e6): tab Largest / Longest / Latest, chip peringkat "1st".
7. [Blank Street](https://mobbin.com/screens/b9d7bd8a-e70e-4fb4-896c-da1c9f454bc5): krem hangat, segmented control, tabel, "View All".
8. [Swarm](https://mobbin.com/screens/a4cda0ce-7d23-4d76-9abb-da67f5eea782): 2 segmen, angka besar, jarak lega.
9. [Azar](https://mobbin.com/screens/9260eadf-ef71-4f17-9c8c-84937f94671c): total di bawah label tab.
10. [Tempo](https://mobbin.com/screens/8deee259-5a96-4bb7-8edb-b783518f5f52): chip periode, judul kecil di atas daftar.

Unik/menarik:
11. [Transit](https://mobbin.com/screens/d1aa00b6-6263-41d9-9ac3-2c9a1a881f0d): podium; periode berupa teks "NOV 2025 · ALL TIME".
12. [corner](https://mobbin.com/screens/e86500f6-d8ad-4205-8c41-3786c78ca0e6): kartu membulat, lencana 1–3, #4 dst. polos.
13. [Literal](https://mobbin.com/screens/37c957e9-d288-4676-bd3b-846e547e348c): dinding wajah pendukung, "eternally grateful".
14. [Fetch](https://mobbin.com/screens/a8276a91-fc77-4c33-b8fc-441ec78c055e): kartu pemenang bulan lalu, pil bulan.
15. [Sweatcoin](https://mobbin.com/screens/fb5005f6-a445-4483-a1ec-8ddd13eeddfc): sorotan #1 lalu daftar.

Modern:
16. [Whop](https://mobbin.com/screens/59002773-8028-402f-8d53-289a371704cb): Top Earners kartu bertumpuk + kartu anggaran.
17. [Greg](https://mobbin.com/screens/1efd9459-c081-4130-9ac7-aafa35e76e04): medali, subjudul penjelas, ajakan di bawah.
18. [WHOOP](https://mobbin.com/screens/ae62ddea-7e67-4201-9d13-aa0fc67af1aa): gelap, nama + angka sebaris, "Last updated".
19. [Zesty](https://mobbin.com/screens/4acad92e-20da-44cc-acdc-8ff523dbbb57): judul di kartu gelap, pil periode.
20. [Peerlist](https://mobbin.com/screens/63810e09-8887-4388-a319-ff689df9134e): "46 peers supported" di atas deret avatar.

**Dipilih (pemilik ikut saran Claude):** Believe (struktur 3 tab), Transit (periode berupa teks, tanpa podium), Blank Street (nada),
corner (peringkat atas beda tanpa label), PayPal (donatur anonim). Dihindari: podium, medali, mahkota, foto/avatar (tidak ada foto donatur).

## Ronde 1 (pemilik: "ikut saranmu semua dulu sementara", 2026-12-05)

- **Q1** Peran: terima kasih + keterbukaan (siapa bersedekah lewat website), bukan lomba; tanpa "peringkat", "juara", "top", podium.
- **Q2** Judul "Donatur". HP: judul → ringkasan → 3 tab → judul daftar → daftar → Hamba Allah → tautan periode → "Hanya sedekah lewat
  website yang dihitung."
- **Q3** Ringkasan di batu tanpa wadah: "Desember 2026" kecil, total rupiah besar, "dari N jamaah"; ikut periode.
- **Q4** Tab memakai pola tab Kegiatan, satu baris "Terbaru · Terbesar · Paling rutin"; terpilih = bidang penuh; cek muat di 320px.
- **Q5** "Pekan ini" dihapus; bawaan bulan ini; satu tautan teks "Lihat sepanjang masa" / "Kembali ke bulan ini"; `?periode=pekan` → bulan.
- **Q6** Terbaru = 20 sedekah terakhir tanpa periode (seperti Beranda); waktu "Hari ini, 14:05" / "Kemarin, 09:12" / "3 Des, 09:12";
  Hamba Allah tetap di urutannya. Periode hanya untuk Terbesar dan Paling rutin.
- **Q7** Judul daftar: "Sedekah terbaru", "Sedekah terbesar Desember 2026", "Paling rutin Desember 2026", "… sepanjang masa".
- **Q8** Nomor 1–3 dalam lingkaran bidang penuh tinta (satu warna), 4 dst. polos; tanpa medali/kata tambahan.
- **Q9** Hamba Allah tanpa nomor, baris terakhir daftar Terbesar/Paling rutin: "Hamba Allah" · "5 sedekah · Rp1.250.000".
- **Q10** Tautan "Sedekah sekarang" di kepala dihapus (bilah sudah menaut Donasi).
- **Q11** Kosong: "Belum ada sedekah lewat website bulan ini." (tautan periode tetap); belum pernah ada: "Belum ada sedekah lewat website."
- **Q12** Desktop ≥1080px seperti Kegiatan/Donasi/Keuangan: lebar penuh, judul sejajar logo, dua kolom; kiri tab + daftar, kanan
  ringkasan + tautan periode + catatan, menempel.

## Ronde 2 (pemilik: "ikut saranmu dulu sementara", 2026-12-05)

- **Q13** Ketiga daftar dimuat sekaligus, pindah tab di klien tanpa server (seperti Kegiatan), `?tab=` ikut berubah; `tab-kegiatan.js`
  dibuat umum untuk dua halaman (satu pola).
- **Q14** Tab menempel saat digulir di HP, bayangan tipis saat menempel, seperti Kegiatan.
- **Q15** Tab tetap tampil di desktop (tidak tiga daftar berdampingan seperti Kegiatan).
- **Q16** 20 baris, tanpa "Lihat lainnya".
- **Q17** Paling rutin tetap "N kali" (jumlah sedekah). Dicatat untuk nanti: hitung hari berbeda bila sedekah berulang sehari sering terjadi.
- **Q18** Tahun hanya ditulis bila bukan tahun ini ("3 Des 2025, 09:12").
- **Q19** Lanjut prototipe: 360px beberapa jam langit, terang + gelap, desktop 1440, cek 320px; dilihat Claude dulu, lalu pemilik, lalu tabel.

## Ronde prototipe

- **v1** `.impeccable/mocks/decision/donatur-v1.html` (tangkapan `.impeccable/review/donatur-v1/`): 360 pagi/siang/Maghrib/malam, terang +
  gelap, 320, 1440. Diperbaiki sebelum ditunjukkan: nomor `ol` menjorok, baris Hamba Allah remuk di 360 (jumlah sedekah pindah ke bawah
  nama), tautan periode tampil di tab Terbaru, "dari 0 jamaah" saat kosong. 320px: tiga tab muat (.85rem).
- **Temuan untuk pemilik:** urutan berbagi membuat lingkaran 1–3 menumpuk (Paling rutin awal bulan: lima baris "2"; Terbesar sepanjang masa:
  tiga baris "3"). Saran: nomor polos semua (kembali ke spek B no. 9); pembanding `?nomor=polos`.
- **Q20** (pemilik: "yaa ikut saranmu"): nomor polos semua, mengganti Q8. Prototipe kini polos secara bawaan (`?nomor=lingkaran` = yang ditolak).
- **Masukan pemilik atas tabel E20 pertama:** bulan lalu tidak bisa dilihat; tautan "Lihat sepanjang masa" di bawah kurang baik. Diusulkan dan
  dibahas: Q21 pemilih bulan "‹ Desember 2026 ›" seperti Keuangan di atas ringkasan; Q22 "Sepanjang masa" **jangan dihapus** (pemilik) →
  baris "Per bulan · Sepanjang masa" bergaris bawah di atas pemilih bulan; Q23 pemilik tanya kenapa maksimal 20 (jawab: bawaan kode lama,
  tanpa alasan kuat) dan usul **pagination** → 20 per halaman, "‹ Sebelumnya" / "Berikutnya ›" + "Halaman 2 dari 7", tanpa deret nomor,
  `?halaman=`; Q24 pemilik: Sepanjang masa **hanya Terbesar dan Paling rutin**. Terbaru di Per bulan ikut bulan terpilih. Pemilik ingin
  melihat dulu sebelum mengonfirmasi.
- **v2** `.impeccable/mocks/decision/donatur-v2.html` (tangkapan `.impeccable/review/donatur-v2/`): data Okt 2025–Des 2026, Februari 2026
  kosong, `?banyak=1` 320 jamaah. Diperbaiki sebelum ditunjukkan: perulangan data tanpa ujung; pagination meluber di 360 (kini "Halaman x
  dari y" di atas, dua tombol di bawah; ≥720px sebaris); nama bulan tertulis tiga kali (label di atas angka ringkasan dihapus); "September
  2026" turun baris di 320 (1.1rem <360px).
- **Tabel akhir:** 13 butir, sama dengan E20 no. 1–13.

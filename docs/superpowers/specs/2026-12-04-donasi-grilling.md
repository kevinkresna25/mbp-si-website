# Grilling halaman Donasi (arah Atap Sujud)

- **Status:** ronde 1 (Q1–Q9), ronde referensi (Q10–Q11), dan ronde 2 (Q12–Q16) dijawab 2026-12-04 (ikut saran Claude "sementara", tabel
  tafsiran dikonfirmasi), tercatat sebagai **E18**. Frontier kosong. Prototipe `.impeccable/mocks/decision/donasi-v1.html` (lokal, data contoh, render ASC) dibuat 2026-12-04,
  tangkapan layar di `.impeccable/review/donasi-v1/`; dinilai pemilik 2026-12-04: Transfer bank dihapus, tanpa Kampanye satu kolom, tanpa kata QRIS di halaman publik
  (revisi E18 no. 11–14, dikonfirmasi lewat tabel). Catatan prototipe: tiga angka sejajar memakai
  lebar pita (container query ≥520px), bukan lebar layar, sehingga di desktop (pita ~400px) tetap 1 + 2 seperti HP.
- **Sesudah dijawab:** ulangi tafsiran sebagai tabel bila jawabannya singkat atau bersyarat, lalu catat sebagai baris **E18** di
  `2026-11-30-publik-dasbor-redesain-design.md`. Ronde berikutnya: susunan desktop ≥1080px dan detail yang bergantung pada ronde 1.
  Sesudah frontier kosong, prototipe `.impeccable/mocks/decision/donasi-v1.html` (HP 360 di beberapa jam langit, terang + gelap;
  desktop 1440) dinilai pemilik dengan melihat, baru `autopilot`.

## Fakta (dicek 2026-12-04)

- Rute: `/donate` → `resources/views/pages/donasi.blade.php` (138 baris), judul "Infaq dan Donasi". Gaya lama: `neutral-*`,
  `max-w-3xl`, judul bagian berikon lengkung (sisa arah Shaf), tombol bersudut `1.75rem 1.75rem 0.75rem 0.75rem`.
- Isi sekarang, berurutan:
  1. **Sedekah lewat QRIS**: satu kalimat ("tercatat atas nama Anda dan tampil di daftar Donatur") + tombol grafit "Sedekah Sekarang"
     → Dasbor `Sedekah` (Filament, wajib masuk + data diri; di sana jamaah memilih Dana dan nominal).
  2. **Kampanye**: semua Kampanye `tampil()` (aktif, dalam rentang tanggal, urut `urutan`): gambar (bila ada), judul, keterangan
     (`whitespace-pre-line`), jalur progres emas, "Rp… terkumpul dari target Rp…" (rupiah penuh), "Target tercapai, alhamdulillah."
     bila tercapai, keterangan kecil "Angka diperbarui setiap ada donasi tercatat, sebelum Tutup Buku."
  3. **Transfer manual**: satu kalimat, nomor rekening hanya di Dasbor `TransferManual` sesudah masuk.
- Tidak ada tombol per Kampanye; tidak ada tautan ke Keuangan atau Donatur (Donatur menautkan ke Donasi, tidak sebaliknya).
- Kampanye: `judul, keterangan, target, terkumpul_awal, mulai, selesai, gambar, urutan, aktif, dana_id`; `terkumpul()` = awal +
  transaksi masuk ke Dana itu dalam rentang tanggal. QRIS web saat ini hanya untuk Dana Pembangunan.
- Beranda (E15) sudah punya **pita Sedekah ringkas**: Kampanye teratas (gambar, judul, progres, angka singkat
  "Rp159 jt dari Rp450 jt · 11 jamaah"), tombol "Sedekah sekarang", "Lewat QRIS." (+ "Masuk dengan akun Google dulu." untuk tamu).
  "N jamaah" masih menghitung semua Sedekah QRIS, belum per Kampanye (perapian tertunda di CLAUDE.md).
- Data contoh deploy uji: satu Kampanye "Atap dan Menara (contoh)", target Rp450 jt, bergambar render ASC.
- Aturan desain yang mengikat: tanpa kartu; pita Sedekah satu-satunya wadah berlatar (kartu terang ikut lantai di mode terang,
  grafit di mode gelap); tombol Sedekah di pita terang = grafit berhuruf `emas-terang`, emas penuh hanya di mode gelap; emas = cahaya;
  angka kelas `angka`; keadaan dibedakan lewat pita/ketebalan, bukan warna pudar atau label ramai; Tutup Buku hanya disebut di Keuangan.
- Donasi = area review keamanan bila kode form/transaksi tersentuh (Q4 dan ide c menyentuh hitungan/alur Sedekah).

## Referensi Mobbin (20, atas permintaan pemilik 2026-12-04: profesional, rapi, unik, modern)

Profesional (terpercaya, angka jelas, satu aksi tegas):
1. [GoFundMe web](https://mobbin.com/screens/7339ca4a-e272-4849-860f-80c32e39d2de): foto besar kiri, panel kanan: cincin 89%, "$352,796 raised of 400K", jumlah donasi, Donate + Share, donatur terbaru.
2. [PayPal web](https://mobbin.com/screens/bd03eebd-7132-448b-af4b-0925e0e1dd61): gambar kiri; kanan angka besar, jalur tipis, "Ends in 23 days", tombol.
3. [Venmo](https://mobbin.com/screens/44a7bc6e-d20e-42b6-8621-5e43dd653035): profil lembaga, kutipan misi, tombol Donate lebar, lalu kontak bergaris.
4. [KOHO](https://mobbin.com/screens/ff9d7472-5adf-4f30-a00b-a149565f8384): judul besar + "2.9% complete", baris bergaris Target/Terkumpul/Tenggat, tombol lebar.
5. [Careem](https://mobbin.com/screens/016e0cd0-1fd2-47d7-8ab6-506721856107): foto selebar layar "1 of 13", judul + lembaga, tombol Donate menempel di bawah.

Rapi (tanpa kartu, garis tipis, satu kolom):
6. [Vivid](https://mobbin.com/screens/9cf84a20-1592-4987-a663-c43a31099807): judul besar + satu kalimat, daftar tujuan tanpa kartu.
7. [talabat](https://mobbin.com/screens/cf40db35-eccb-4c9f-9d95-cdc9132b5906): teks kiri, gambar kecil kanan, garis tipis antarbaris.
8. [Grubhub](https://mobbin.com/screens/f72acf55-cd82-4234-bfaa-b527a741493f): ikon, judul tengah, satu kalimat, tombol, garis, "Your change will support" + penjelasan.
9. [Cash App](https://mobbin.com/screens/dd394093-4aea-45d3-bd08-42e83b5bb039): cincin besar dengan angka di tengah, dua tombol, lalu Activity.
10. [Copilot](https://mobbin.com/screens/05906c98-edab-4f98-91a9-bbed376ff424): baris tujuan dengan jalur tipis, "2 months left" kiri, tenggat kanan.

Unik/menarik:
11. [Finch](https://mobbin.com/screens/4b8a9e52-c306-45ab-b4a3-300040470ace): ilustrasi besar, "12,406 of 21,219", jalur dengan bintang tahapan "1/4 achieved", "Lives touched" angka besar.
12. [Forest](https://mobbin.com/screens/1eee729d-088a-429e-9a76-95e47e0bcfeb): foto nyata, tiga angka "by you / by friends / by everyone".
13. [Commons](https://mobbin.com/screens/4021a35a-09d4-4c63-9971-eafa2774b09c): judul editorial kapital tebal, "18 DAYS LEFT", avatar + "1,285 people have joined".
14. [Insight Timer](https://mobbin.com/screens/8bb7fac6-4902-4964-9c15-0afd4f65a147): "Gratitude Wall": nominal pilihan + daftar pendukung dengan ucapan.
15. [Rocket Money](https://mobbin.com/screens/4dd0e004-24b3-4efa-8e10-2af3b11251b9): cincin progres besar di bidang warna, tahapan berlencana.

Modern:
16. [Revolut](https://mobbin.com/screens/8345f9ce-fc06-4bbb-ac8b-91380c303c83): judul besar di atas gambar, "5.8k people have donated", kisi nominal.
17. [Alan](https://mobbin.com/screens/76a27462-d227-4fb7-ad62-21bb05c03bfa): foto, judul, tiga angka sejajar (terkumpul · target · kontributor), tombol menempel.
18. [Sweatcoin](https://mobbin.com/screens/8377ffd0-b464-4429-b23a-d0a286aa4cbd): foto hero, judul putih, kotak statistik (target, jumlah ikut, hitung mundur).
19. [Cleo](https://mobbin.com/screens/9cb73cdc-e02f-4ce0-bf26-15c34118428d): satu bidang warna, angka besar, "92 days left", Saved/Pending bertitik, tombol gelap.
20. [AllTrails](https://mobbin.com/screens/450b8dd6-11eb-4fc8-8ef3-06bb8ce14efa): gambar besar, lembar putih naik di atasnya, judul, paragraf, "30,960 joined", tombol lebar.

## Ronde 1

- **Q1** Peran: halaman memberi, satu aksi + Kampanye sebagai alasan; laporan tetap di Keuangan.
- **Q2** Urutan HP: judul → pita → Kampanye lain → Cara lain → transparansi.
- **Q3** Kampanye teratas lengkap, rupiah penuh, tombol; Kampanye lain baris tanpa tombol; satu Kampanye = tanpa bagian lain; tanpa
  Kampanye = pita infaq umum tanpa progres. (Diubah Q12: gambar/judul/keterangan di luar pita.)
- **Q4** "N jamaah" per Kampanye, dipakai Beranda dan Donasi.
- **Q5** Judul "Infaq dan Donasi", tanpa kalimat pembuka.
- **Q6** "Transfer bank" + "Lihat nomor rekening", rekening di balik masuk.
- **Q7** Tautan "Laporan keuangan" dan "Daftar donatur".
- **Q8** "Angka diperbarui setiap ada sedekah tercatat."; target tercapai tebal; tanpa arsip Kampanye selesai.
- **Q9** Tanpa nominal cepat, tanpa donatur di pita.

## Ronde referensi

- **Q10** Gaya profesional + rapi (Cleo/GoFundMe, KOHO, talabat); desktop ala GoFundMe, pita kanan menempel.
- **Q11** Tiga angka terkumpul · target · jamaah (Alan). Tahapan ala Finch dicatat untuk nanti; dinding ucapan tidak.

## Ronde 2

- **Q12** HP: gambar → judul → keterangan di batu, lalu pita (angka, progres, tombol); desktop bagian yang sama kiri/kanan.
- **Q13** HP: Terkumpul besar sebaris, Target + Jamaah sejajar di bawahnya; ≥720px tiga sejajar.
- **Q14** Tanpa tombol menempel di bawah layar.
- **Q15** "Sampai 31 Desember 2026" bila ada tanggal selesai, tanpa hitung mundur.
- **Q16** Keterangan tampil penuh.

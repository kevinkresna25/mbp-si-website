# QRIS dinamis, papan skor, dan relawan pembangunan — keputusan grilling

Tanggal: 2026-11-26. Status: grilling disetujui pemilik ("okee sippp"); belum ada rencana implementasi.

Sumber awal: spek hasil diskusi pemilik di luar repo,
`C:\XxX Kresnayana\.Projects\github\qris-dynamic\docs\superpowers\specs\2026-11-26-qris-infaq-bsi-design.md`. Dokumen ini
**mengoreksi** spek itu di beberapa titik. Bila keduanya berbeda, dokumen ini yang berlaku.

## Koreksi terhadap spek luar

- Pembayaran QRIS dinamis memakai **jalur resmi API BSI (standar SNAP)**: QR dibuat lewat API, dan pembayaran dikenali dari
  nomor referensi yang dikabarkan BSI. **Kode unik untuk membedakan donasi tidak dipakai**, karena cara itu berasal dari metode
  tidak resmi. Tiga digit terakhir nominal punya arti lain: nomor relawan (lihat "Relawan pembangunan").
- Penerus notifikasi lewat HP dan MacroDroid (Fase 2 di spek luar) tidak direncanakan.

## QRIS dinamis

| Hal | Keputusan |
|---|---|
| Sebelum akses BSI keluar | Kode mengikuti bentuk SNAP: buat QR MPM, terima kabar pembayaran, cek status. Pengganti BSI selama itu adalah **BSI tiruan** dengan tombol "Simulasikan pembayaran", yang hanya aktif di lingkungan uji (`masjid.thelol.me`) dan tidak pernah di produksi. Begitu akses BSI keluar, BSI tiruan diganti BSI asli tanpa mengubah tampilan. |
| Demo | Untuk rapat pengurus, di `masjid.thelol.me`. Tanpa tenggat ("selesaikan dengan hati-hati"). Hostinger setelah semua fitur selesai. |
| Pengajuan API BSI | **Butuh pemilik.** Ke kantor cabang pembuka merchant, membawa KTP pengurus yang mendaftarkan, buku tabungan, dan kartu debit. Yang ditanyakan: sandbox, apakah pembayaran QR statis ikut dikabarkan, biaya, berapa lama histori aplikasi BYOND Merchant, dan ekspor Excel mingguan. |
| Halaman Donasi | **Wajib login (Google).** Jamaah memilih tujuan (Dana/Kampanye) dan nominal, lalu QR tampil; jamaah tidak memilih Rekening. Nominal minimal Rp1.000. Nominal di atas Rp10 juta (batas BI per transaksi QRIS) diarahkan ke transfer bank. QR berlaku 15 menit. Zakat belum lewat QRIS. |
| Konfirmasi Donasi | Tetap ada sebagai jalur kecil untuk transfer bank manual. |
| Pencatatan | Pembayaran QRIS yang lunas otomatis menjadi Transaksi masuk ke Dana yang dipilih, atas nama jamaah. |

## Papan skor

Revisi grilling 2026-11-27 (sesudah demo; disetujui pemilik "okee sippp mantapp"). Menggantikan keputusan awal (dua tab
bulanan, Terajin = jumlah hari, Terbanyak tanpa rupiah). Referensi: CTFd (grafik 10 besar, *brackets*), Hack The Box Seasons
(tingkat yang bisa dicapai semua orang), TryHackMe (streak, papan bulanan/sepanjang masa, posisi pengguna).

- **Tiga tab:**
  - **Terajin** = berapa kali bersedekah (jumlah sedekah lunas). Rp1.000 sepuluh kali = 10 kali; itu disengaja.
  - **Terbanyak** = total nominal, **angka rupiah ditampilkan** (transparansi).
  - **Istiqomah** = jumlah **pekan berturut-turut** (Senin–Ahad WIB) dengan minimal satu sedekah lunas; rangkaian putus bila
    satu pekan terlewat. Tanpa pilihan periode.
- **Periode** Terajin dan Terbanyak: Pekan ini / Bulan ini (bawaan) / Sepanjang masa. Musim khusus (Ramadhan) nanti.
- **Tampilan:** podium peringkat 1–3, daftar 4–10, baris **"Posisimu"** untuk jamaah yang login walau di luar 10 besar, dan
  **grafik perlombaan** 5 besar sepanjang bulan di tab Terajin dan Terbanyak (digambar server, tanpa pustaka tambahan).
- **Tingkat bulanan** dari berapa kali bersedekah bulan itu, direset tiap bulan: Perunggu 1, Perak 4, Emas 10, Berlian 20
  kali. Tampil di samping nama di papan dan di halaman Akun. Dihitung dari jumlah kali, bukan nominal.
- Toggle **"Sembunyikan nama"** per sedekah, ditambah setelan akun. Sedekah yang disembunyikan tidak masuk peringkat dan tampil
  sebagai **Hamba Allah**, yang menampilkan jumlah sedekah dan totalnya di luar peringkat. Bendahara dan jamaah itu sendiri
  tetap melihat namanya.
- **Nama yang tampil** = Nama Lengkap dari Data Diri (Jamaah), bukan nama akun Google. Nama Google hanya cadangan bila catatan
  Jamaah-nya terhapus pengurus. Berlaku juga di tabel Sedekah QRIS dan Konfirmasi Donasi di panel.
- **Antrean (bukan tahap ini):** lencana permanen (Sedekah pertama, Sedekah Jumat, 50 kali, …) dan papan per Wilayah
  (Dalam/Luar perum).

## Data Diri: nama lengkap (2026-11-27)

- Isian berlabel **"Nama Lengkap"** dengan petunjuk **"Sesuai kartu identitas."**; saat pertama kali mengisi Data Diri kolom
  ini **kosong** (tidak diisi dari nama Google). Jamaah yang sudah punya Data Diri tidak dipaksa mengisi ulang.
- Panel Data Jamaah menampilkan **"Nama akun Google"** (dari akun, diperbarui tiap login), hanya-baca, sebagai kolom tabel yang
  bisa disembunyikan dan di halaman detail. Publik tidak melihatnya.
- Akun contoh `SedekahQrisContohSeeder` diberi Data Diri.

## Donasi lewat Virtual Account BSI (grilling 2026-11-27, menunggu jawaban BSI)

Referensi pemilik: alur top up sebuah aplikasi dengan VA per transaksi (nominal pas, batas waktu, "proses otomatis").

- **Jalur:** VA langsung dari BSI lewat API SNAP, diajukan bersama API QRIS. Tanpa payment gateway berbayar.
- **Bank:** hanya VA BSI (tanpa VA banyak bank).
- **Pemakaian:** halaman Donasi menawarkan QRIS dan Transfer VA BSI untuk semua tujuan dan nominal; di atas Rp10 juta hanya VA.
  Konfirmasi Donasi manual tetap ada.
- **Biaya VA** ditanggung masjid (jamaah membayar persis nominal), dicatat Bendahara sebagai Transaksi keluar biaya bank;
  ditinjau ulang bila biayanya besar.
- **Batas bayar** 24 jam.
- **Sebelum API BSI:** BSI tiruan + Simulasikan di situs uji; nomor VA uji tidak bisa dibayar; di produksi pilihan VA
  disembunyikan sampai API keluar.
- **Ekor relawan** berlaku juga di VA, sesudah fitur Relawan diputuskan rapat.
- **Wajib login** dan pilihan "Sembunyikan nama", sama dengan QRIS. Donasi VA lunas **ikut Papan Sedekah**; catatan di bawah papan
  menjadi "Hanya sedekah lewat website (QRIS dan VA) yang dihitung."
- **Petunjuk bayar** per cara (BSI Mobile; bank lain lewat Transfer Antar Bank dengan awalan + nomor VA, tombol Salin sudah
  termasuk awalan; ATM bank lain), peringatan nominal harus pas dan biaya antarbank ditanggung pengirim, serta saran QRIS untuk
  nominal sampai Rp10 juta.
- **Bila VA BSI hanya bisa dibayar dari BSI:** tetap dibangun berlabel "Khusus nasabah BSI"; bank lain memakai QRIS atau transfer
  manual + Konfirmasi Donasi. Bila BSI menolak VA lewat API atau biayanya besar, VA dilewati.
- **Butuh pemilik (tanya BSI):** VA lewat API untuk rekening masjid; biaya; bisa dibayar dari bank lain dan dengan awalan apa
  (percobaan pemilik dengan VA BSI milik aplikasi lain dari myBCA ditolak "Invalid beneficiary account no."); BI-FAST atau hanya
  transfer online; sandbox. Ditanyakan bersama soal QRIS kedua untuk infaq umum.

## Rekap QRIS statis (poster/kotak infaq)

- QR statis tidak bisa dikenali per orang. Sumber angkanya histori aplikasi BYOND Merchant, **bukan** mutasi rekening (settlement
  gabungan).
- Rekap **per periode**, karena perekap biasa merekap mingguan:
  - Tanggal awal diisi sistem, yaitu sehari sesudah akhir rekap sebelumnya, dan tidak bisa diubah. Jadi tidak ada hari yang
    terlewat atau terhitung dua kali.
  - Tanggal akhir paling lambat kemarin.
  - Perekap mengetik total QRIS periode itu dari aplikasi.
  - Sistem mengurangi total QRIS dinamis web yang sudah tercatat pada periode itu.
  - Total yang lebih kecil dari angka web ditolak.
- Ada bagian **"Sumbangan pembangunan lewat relawan"**: baris berekor relawan disalin dari histori dan dicatat ke Pembangunan atas
  nama relawan.
- Sisanya menjadi satu Transaksi **"Infaq QRIS poster/kotak, <periode>"** ke Dana Infaq Umum, tanpa label Hamba Allah.
- Dasbor Bendahara menampilkan pengingat sejak kapan belum direkap. Ada peringatan bila tanggal awal sudah lebih dari 7 hari
  (batas histori aplikasi lama; sesuaikan bila BYOND berbeda). Unggah Excel dari BYOND ditambahkan setelah formatnya diketahui.

## Relawan pembangunan

- **Khusus pembangunan masjid.** Infaq dan Dana lain tidak memakai nomor relawan.
- Relawan (kemungkinan takmir, diumumkan di rapat) mendapat nomor urut 001–999 dari Bendahara. Nomor **tidak pernah dipakai
  ulang**.
- Relasi relawan menyumbang dengan **tiga digit terakhir nominal = nomor relawan**, misalnya Rp100.000.003 untuk relawan 003.
  Aturan ini sama di semua jalur: transfer bank, QRIS dinamis web, dan QRIS statis. Ekor boleh ada, boleh tidak. Tidak ada isian
  atau tautan khusus relawan.
- Di web, sumbangan bertujuan Pembangunan yang ekornya cocok dengan relawan aktif tercatat untuk relawan itu. Di transfer bank dan
  QRIS statis, sistem mengusulkan relawan dan Bendahara/perekap memastikannya. Bendahara bisa membetulkan relawan bila ekornya
  kebetulan atau salah.
- Hak relawan dihitung otomatis: **besaran default 5%** × nominal masuk, dibulatkan ke bawah per rupiah. Besaran dan istilahnya
  bisa diubah lewat setelan. Hak tercatat "belum dibayar". Pembayarannya adalah Transaksi keluar biasa dari Pembangunan, yang
  nama dan kategorinya diatur pengurus dana (tanpa rancangan khusus di laporan publik).
- Peran baru **Relawan**: hanya melihat datanya sendiri (sumbangan dari relasinya, hak, sudah dibayar, sisa). Publik dan penyumbang
  tidak diberi tahu.
- **Butuh pemilik/rapat sebelum dibangun:** hukum dan akad hak relawan. Catatan riset Claude, bukan fatwa:
  - Fee persentase dari infaq diperselisihkan ulama.
  - "Amil" adalah istilah zakat (MUI 8/2011).
  - PP 29/1980 membatasi biaya pengumpulan sumbangan maksimal 10%.
  - Bila akadnya wakaf uang, UU 41/2004 Pasal 12 membatasi imbalan nazhir maksimal 10% dari hasil bersih, bukan dari pokok.

  Yang juga diputuskan di rapat: istilah, besaran, dan apakah proposal menyebut biaya penggalangan.

## Urutan kerja

1. QRIS dinamis dengan BSI tiruan, halaman Donasi wajib login, papan skor, dan rekap QRIS statis (tanpa bagian relawan dulu
   bila fitur Relawan belum diputuskan). Demo di `masjid.thelol.me`.
2. Relawan pembangunan, sesudah rapat memutuskan hukum dan akadnya.
3. BSI asli, sesudah akses API keluar.

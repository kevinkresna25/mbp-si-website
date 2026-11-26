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

- Dua tab, dihitung ulang tiap bulan: **Terajin** (jumlah hari bersedekah) dan **Terbanyak** (urutan nama, **tanpa angka rupiah**).
- Toggle **"Sembunyikan nama"** per sedekah, ditambah setelan akun. Sedekah yang disembunyikan tidak masuk peringkat dan tampil
  sebagai **Hamba Allah**. Hamba Allah punya akumulasi sendiri (jumlah sedekah) di luar peringkat. Bendahara dan jamaah itu
  sendiri tetap melihat namanya.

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

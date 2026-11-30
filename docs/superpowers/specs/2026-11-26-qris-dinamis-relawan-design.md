# QRIS dinamis, papan skor, dan relawan pembangunan — keputusan grilling

Tanggal: 2026-11-26, diperbarui 2026-11-27 dan 2026-11-29. Status: QRIS dinamis, papan, dan rekap sudah dibangun; Relawan
diputuskan 2026-11-29.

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

- **Revisi 2026-11-30 (berlaku di atas butir lain di bagian ini):** VA **banyak bank** (BSI, BCA, Mandiri, BRI, BNI; bank lain
  lewat setelan nanti). Jalur per bank ada di "Penyedia pembayaran". VA **hanya untuk nominal di atas Rp10.000.000** (batas QRIS),
  karena biaya VA ditanggung masjid; sampai Rp10.000.000 hanya QRIS, sistem memilihkan sendiri dari nominal. Bila kelak biaya VA
  dibebankan ke donatur, VA boleh ditawarkan untuk nominal lebih kecil (belum dibangun).
- **Jalur:** VA BSI langsung dari BSI lewat API SNAP, diajukan bersama API QRIS (lihat revisi di atas untuk bank lain).
- **Pemakaian:** lihat revisi di atas. Konfirmasi Donasi manual tetap ada.
- **Biaya VA** ditanggung masjid (jamaah membayar persis nominal), dicatat Bendahara sebagai Transaksi keluar biaya bank;
  ditinjau ulang bila biayanya besar.
- **Batas bayar** 24 jam.
- **Sebelum API BSI:** BSI tiruan + Simulasikan di situs uji; nomor VA uji tidak bisa dibayar; di produksi pilihan VA
  disembunyikan sampai API keluar.
- **Ekor relawan** berlaku juga di VA.
- **Wajib login** dan pilihan "Sembunyikan nama", sama dengan QRIS. Donasi VA lunas **ikut Papan Sedekah**; catatan di bawah papan
  menjadi "Hanya sedekah lewat website (QRIS dan VA) yang dihitung."
- **Petunjuk bayar** per cara (BSI Mobile; bank lain lewat Transfer Antar Bank dengan awalan + nomor VA, tombol Salin sudah
  termasuk awalan; ATM bank lain), peringatan nominal harus pas dan biaya antarbank ditanggung pengirim, serta saran QRIS untuk
  nominal sampai Rp10 juta.
- **Bila VA BSI hanya bisa dibayar dari BSI:** tetap dibangun berlabel "Khusus nasabah BSI"; bank lain memakai QRIS atau transfer
  manual + Konfirmasi Donasi. Bila BSI menolak VA lewat API atau biayanya besar, VA lewat payment gateway (revisi
  2026-11-29).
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

Grilling awal 2026-11-26; grilling lanjutan 2026-11-29 (pemilik: "ikut saranmu"). Hukum dan akad sudah ditanyakan pemilik
("boleh"), proposal pembangunan sudah ada, jadi fitur ini tidak lagi menunggu rapat.

**Siapa dan nomor**

- **Khusus pembangunan masjid** (Dana bawaan Pembangunan). Infaq dan Dana lain tidak memakai nomor relawan.
- Relawan hanya orang yang **didaftarkan Bendahara** di panel, dan wajib punya akun web (login Google) supaya bisa menerima
  pemberitahuan dan mengonfirmasi. Orang lain tidak bisa mendaftar sendiri.
- Nomor urut 001–999 diberikan sistem (nomor berikutnya). Nomor **tidak pernah dipakai ulang**: pengganti relawan lama mendapat
  nomor baru, karena relasi relawan lama mungkin masih memakai ekor lamanya.
- Relawan tidak bisa berhenti sendiri. Bendahara bisa **menonaktifkan** (meninggal, pindah, salah daftar): ekornya tidak lagi
  dicocokkan, hak yang sudah ada tetap milik orang itu dan tetap bisa dicairkan. Hak **tidak pernah pindah** ke orang lain.
- Relawan bukan Peran panel: ia melihat datanya di halaman Relawan situs publik (dari menu akun), bukan di panel pengurus.

**Ekor dan pencatatan**

- Relasi relawan menyumbang dengan **tiga digit terakhir nominal = nomor relawan**, misalnya Rp100.000.003 untuk relawan 003.
  Aturan ini sama di semua jalur: transfer bank, QRIS dinamis web, QRIS statis, dan nanti VA. Ekor boleh ada, boleh tidak. Tidak
  ada isian atau tautan khusus relawan.
- QRIS dinamis web (dan nanti VA/gateway): sumbangan ke Pembangunan yang ekornya cocok dengan relawan aktif otomatis tercatat
  untuk relawan itu.
- Transfer bank (Transaksi dari mutasi atau Konfirmasi Donasi): sistem menandai Transaksi masuk Pembangunan yang ekornya cocok,
  Bendahara memastikannya dengan aksi "Catat untuk relawan".
- QRIS statis: di Rekap QRIS, perekap menyalin baris berekor relawan dari histori aplikasi merchant; tiap baris menjadi
  Transaksi ke Pembangunan dan tercatat untuk relawannya.
- Setiap sumbangan yang tercatat untuk relawan masuk ke halaman relawan sebagai **menunggu konfirmasi**. Relawan memilih
  **terima** atau **tolak**, satu per satu (ekornya bisa kebetulan). Ditolak = hak Rp0 untuk sumbangan itu; uangnya tetap utuh di
  Pembangunan. Tanpa persetujuan otomatis walau lama tidak dijawab.
- Bendahara bisa mengganti relawan atau melepas catatan relawan selama belum diterima.
- **Klaim manual** bila penyumbang lupa memakai ekor: relawan mengunggah bukti transfer (tanggal, nominal, berkas) dari halaman
  relawannya; Bendahara mencocokkannya ke Transaksi masuk Pembangunan lalu menyetujui, atau menolak dengan alasan. Klaim yang
  disetujui langsung dianggap diterima relawan. Klaim hanya bisa dicocokkan ke Transaksi yang sudah ada (pemilik 2026-11-30:
  tanpa tombol "Terima sebagai Transaksi baru"; Bendahara mencatat Transaksi dari mutasi dulu).
- Halaman relawan menampilkan tanggal, jalur, nominal, dan hak tiap sumbangan, **tanpa nama penyumbang**.
- Berlaku untuk sumbangan sejak fitur dipakai; tidak berlaku surut.

**Hak dan pencairan**

- Hak relawan = **besaran × nominal neto**, dibulatkan ke bawah per rupiah, dihitung saat sumbangan tercatat dan disimpan
  (mengubah besaran tidak mengubah hak lama). Besaran default **5%**, diubah Bendahara di setelan. Tanpa batas atas.
- **Neto** = nominal dikurangi biaya penyedia untuk transaksi itu (keputusan sementara pemilik; bila ustadz menjawab bruto,
  rumusnya diubah di kode, tanpa setelan). Jalur tanpa biaya (BSI langsung, transfer bank, QRIS statis) neto = nominal. Selama
  payment gateway belum ada semua jalur tanpa biaya, jadi kolom biaya ditambahkan bersama payment gateway.
- Sisa hak = hak sumbangan yang diterima relawan (Transaksinya tidak dibatalkan) dikurangi pencairan yang disetujui.
- **Pengajuan pencairan:** relawan mengajukan nominal, paling besar sisa haknya dikurangi pengajuan yang masih menunggu.
  Bendahara saja yang menyetujui, atau menolak dengan alasan; waktunya bebas (bulanan atau beberapa hari, sesuai pengajuan).
  Disetujui = sistem membuat Transaksi keluar dari **Dana Pembangunan** dengan Kategori pengeluaran yang dipilih di setelan (isi
  awal yang disarankan: **"Hak/fee amil"**, dibuat Bendahara), Rekening dipilih Bendahara.
- Bendahara yang juga relawan **boleh** memutuskan klaim dan pencairan miliknya sendiri (pemilik 2026-11-30: Bendahara
  orang kepercayaan yang memegang seluruh dana masjid; amanahnya). Tanpa pembatasan pemisahan tugas.
- **Laporan publik:** tidak menyebut relawan; pengeluaran hak tampil sebagai total Kategorinya (laporan publik memang hanya
  menjumlah per Kategori).
- Setelan **"Program relawan aktif"**: dimatikan Bendahara bila program berakhir (tanggal akhirnya belum diketahui). Saat mati,
  tidak ada sumbangan baru yang tercatat untuk relawan; hak lama tetap bisa dicairkan.
- Catatan riset Claude 2026-11-26 (bukan fatwa), tetap sebagai latar: fee persentase dari infaq diperselisihkan ulama; "amil"
  adalah istilah zakat (MUI 8/2011); PP 29/1980 membatasi biaya pengumpulan sumbangan maksimal 10%; untuk wakaf uang UU 41/2004
  Pasal 12 membatasi imbalan nazhir maksimal 10% dari hasil bersih.

## Penyedia pembayaran: BSI langsung dan payment gateway (grilling 2026-11-29)

- Bendahara setuju memakai payment gateway bila memudahkan. Revisi 2026-11-30 (pemilik): jalur dipilih **per bank**:

  | Donatur memilih | Jalur |
  |---|---|
  | QRIS | QRIS BSI langsung (API SNAP; pemilik mengurus awal Desember 2026 dan menego biaya bila berbayar). QRIS dari payment gateway tidak dipakai. |
  | VA BSI | API BSI langsung **bila** bisa diurus dan biayanya lebih murah atau gratis; selain itu lewat payment gateway |
  | VA bank lain | Payment gateway |

  Penyedia dipilih lewat konfigurasi seperti `QRIS_GERBANG` sekarang.
- **Pilihan otomatis dari nominal:** sampai Rp10.000.000 hanya QRIS; di atas Rp10.000.000 hanya VA (dengan keterangan
  "QRIS paling banyak Rp10.000.000 per transaksi."). Nominal minimal VA tidak perlu (VA tidak pernah dipakai di bawah batas QRIS).
- Pindah penyedia hanya berlaku untuk transaksi baru; transaksi lama ditunggu sampai lunas atau kedaluwarsa.
- **Biaya penyedia ditanggung masjid**: donasi dicatat sebesar yang dibayar penyumbang; penyedia yang memotong biaya dicatat
  sebagai Transaksi keluar biaya admin (nama Kategori diatur Bendahara), satu per pencairan dana ke rekening masjid. Penyedia tanpa
  biaya (BSI langsung) tidak menimbulkan baris apa pun.
- **Butuh pemilik:** memilih payment gateway dan memeriksa syarat dokumennya (akta yayasan, SK Kemenkumham, NPWP, rekening atas
  nama lembaga). Bahan: `docs/riset/2026-11-30-payment-gateway.md` (mulai dari Midtrans, Xendit pembanding; VA sekitar Rp3.500–
  Rp4.500 per transaksi; kirim pertanyaan di bagian 5 secara tertulis). Kode VA dibangun sesudah gateway dipilih dan sandbox keluar.

## Urutan kerja

1. QRIS dinamis dengan BSI tiruan, halaman Donasi wajib login, papan skor, dan rekap QRIS statis. Selesai 2026-11-26/27.
2. Relawan pembangunan (diputuskan 2026-11-29).
3. QRIS BSI langsung (pemilik mengurus awal Desember 2026), lalu VA lewat payment gateway sesudah pemilik memilih penyedianya.
4. BSI langsung, sesudah akses API keluar.

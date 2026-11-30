# Masjid Bukit Palma

Website publik dan Dasbor Takmir Masjid Bukit Palma Surabaya: keuangan, zakat, jamaah, inventaris,
dan konten untuk jamaah. Menggantikan masjidku.net.

## Orang dan peran

**Jamaah**:
Orang yang tercatat di data jamaah, dengan atau tanpa akun Google. Yang punya akun bisa mengubah Data Diri,
bersedekah, mengirim Konfirmasi Donasi, dan melihat riwayat donasinya sendiri di Dasbor; yang tanpa akun dicatat
oleh pengurus.
_Avoid_: user, member, anggota

**Data Diri**:
Isian tentang seorang Jamaah yang boleh ia lihat dan ubah sendiri: Nama Lengkap (diketik sendiri, bukan nama
akun Google), nomor WhatsApp, jenis kelamin, alamat. Nama dan alamat disimpan dalam bentuk rapi; alamat di Perumahan
Bukit Palma selalu berbentuk baku `Bukit Palma Blok C5 No. 55`. Siapa pun yang login wajib melengkapi keempatnya sebelum
bagian Dasbor mana pun bisa dipakai; pengurus yang mencatat Jamaah lain hanya wajib mengisi nama dan alamat. Catatan pengurus tentang Jamaah bukan bagian Data Diri.

**Wilayah**:
Golongan tempat tinggal Jamaah: Dalam perum (Perumahan Bukit Palma), Luar perum, atau Perlu dicek. Ditebak dari
alamat dan bisa dibetulkan pengurus; tidak diisi Jamaah.
_Avoid_: area, zona, status tempat tinggal

**Gabungkan**:
Menyatukan dua catatan Jamaah yang ternyata orang yang sama (biasanya catatan lama dari pengurus dan catatan
baru dari login). Hanya dilakukan pengurus; Jamaah tidak ikut memutuskan.
_Avoid_: merge, tautkan (untuk menyatukan dua catatan)

**Pengurus**:
Jamaah yang diberi satu peran atau lebih oleh Admin.
_Avoid_: admin (untuk semua pengurus), staff

**Peran**:
Kumpulan hak akses pengurus di Dasbor: Admin, Pimpinan, Bendahara, Staf Keuangan, Panitia Zakat, Sekretariat,
Publikasi, Data Jamaah, Inventaris. Daftarnya tetap; Admin hanya memberikan dan mencabut.
_Avoid_: role (di teks untuk pemilik), jabatan

**Dasbor**:
Bagian website untuk semua yang login. Jamaah melihat sedekah, riwayat, Data Diri, dan (bila Relawan) urusan
relawannya; pengurus melihat itu ditambah menu sesuai Peran. Semua yang butuh login ada di Dasbor; halaman publik
tidak pernah meminta login.
_Avoid_: panel, admin, halaman akun

**Jabatan**:
Kedudukan seseorang di Struktur Organisasi (Ketua Umum, Koord, PJ, Sekretaris I). Teks bebas, tidak memberi
hak akses.
_Avoid_: peran, posisi

**Struktur Organisasi**:
Susunan Takmir per periode: Unit bertingkat (Dewan, Departemen, Biro, Divisi, Sie) beserta anggota dan
Jabatannya. Konten publik, terpisah dari Peran.

**Unit**:
Satu kotak di Struktur Organisasi, boleh punya Unit induk (Departemen 2 → Biro Dakwah & Peribadatan).
_Avoid_: divisi (untuk semua tingkat), bagian

## Konten

**Kegiatan**:
Acara masjid yang punya waktu, sekali atau rutin (kajian, santunan, peringatan hari besar). Kajian adalah jenis
Kegiatan, bukan hal tersendiri. Yang akan datang diumumkan dengan sendirinya.
_Avoid_: agenda, event, jadwal kajian

**Libur**:
Satu tanggal Kegiatan rutin yang tidak diadakan. Jadwal berikutnya tetap.
_Avoid_: batal (untuk satu tanggal), hapus

**Kabar**:
Tulisan untuk jamaah yang bukan acara, dari pengumuman singkat sampai artikel panjang.
_Avoid_: pengumuman, artikel, berita (sebagai jenis terpisah)

**Galeri**:
Kumpulan foto dari Kegiatan dan Kabar; tidak diisi sendiri.
_Avoid_: album

## Keuangan

**Dana**:
Kepemilikan atau tujuan uang: Operasional, Pembangunan, Zakat Fitrah, Zakat Mal, dan Dana lain yang dibuat
Bendahara. Setiap rupiah milik tepat satu Dana; Dana bertujuan hanya boleh dipakai untuk tujuannya.
_Avoid_: kas (untuk Dana), pos, akun

**Rekening**:
Tempat uang berada secara fisik: kas tunai atau rekening bank tertentu. Rekening bank menyimpan bank, nomor
rekening, dan atas nama; hanya di sinilah nomor rekening ditulis.
_Avoid_: akun, dompet, kas (untuk Rekening bank)

**Transaksi**:
Satu catatan uang masuk atau keluar pada satu Dana dan satu Rekening, dengan Kategori. Tidak pernah dihapus.
_Avoid_: jurnal, entri

**Transfer**:
Perpindahan uang antar-Rekening dalam Dana yang sama (mis. setor tunai ke bank). Bukan pemasukan atau
pengeluaran.

**Pindah Dana**:
Pengalihan kepemilikan uang dari satu Dana ke Dana lain di Rekening yang sama (mis. Operasional menalangi
Pembangunan). Uangnya tidak bergerak. Bukan pemasukan atau pengeluaran. Dana Zakat tidak pernah menjadi sumber.
_Avoid_: transfer (untuk antar-Dana)

**Dana Bawaan**:
Dana yang selalu ada dan tidak bisa dihapus atau dinonaktifkan: Operasional, Pembangunan, Zakat Fitrah, Zakat Mal.

**Kategori**:
Jenis Transaksi untuk laporan, dibuat Bendahara sesuai kebutuhan masjid (mis. Infaq Jumat, Listrik). Bawaannya
hanya Pemasukan Umum dan Pengeluaran Umum. Setiap Kategori adalah Pemasukan atau
Pengeluaran; arah Transaksi mengikuti Kategorinya.

**Nonaktif**:
Dana, Rekening, atau Kategori yang sudah pernah dipakai tidak bisa dihapus, hanya dinonaktifkan: tidak bisa
dipilih untuk Transaksi baru, tetap tampil di laporan lama.
_Avoid_: arsip, hapus

**Pembatalan**:
Menandai Transaksi tidak berlaku, dengan alasan. Transaksi tetap tersimpan.
_Avoid_: hapus, void

**Koreksi**:
Pembatalan Transaksi lama yang langsung diikuti Transaksi pengganti yang benar.
_Avoid_: edit transaksi

**Tutup Buku**:
Mengunci satu bulan: Transaksi bulan itu tidak bisa dikoreksi lagi. Kesalahan sesudahnya dicatat sebagai
Transaksi Penyesuaian di bulan berjalan.

**Transaksi Penyesuaian**:
Transaksi di bulan berjalan yang membetulkan kesalahan dari bulan yang sudah Tutup Buku.

**Saldo Awal**:
Saldo per Dana dan per Rekening pada hari peralihan dari masjidku.net. Bukan pemasukan.

## Donasi

**Kanal Donasi**:
Rekening tujuan transfer manual, terikat ke satu Dana dan satu Rekening bank tempat uangnya masuk. Nomornya
hanya tampil di Dasbor (sesudah login), di jalur transfer manual + Konfirmasi Donasi; tidak pernah di halaman publik.
_Avoid_: metode pembayaran

**Konfirmasi Donasi**:
Laporan Jamaah bahwa ia sudah mendonasi lewat Kanal Donasi, dengan nominal dan bukti transfer. Tidak wajib.
Menjadi Transaksi hanya sesudah Bendahara memverifikasinya: diterima (Transaksi baru), dicocokkan ke
Transaksi yang sudah dicatat dari mutasi, atau ditolak dengan alasan.

**Kampanye**:
Ajakan donasi untuk satu Dana dengan target nominal (mis. atap dan menara). Angka terkumpul = yang terkumpul
sebelum website dipakai + pemasukan ke Dana itu sejak Kampanye dimulai; Pindah Dana dan Transfer tidak
dihitung. Melewati target tidak menghentikan donasi.
_Avoid_: lelang (di poster hanya berarti ajakan), program, galang dana

**Sedekah QRIS**:
Sedekah Jamaah yang login lewat QR dinamis buatan website: Jamaah memilih Dana dan nominal, QR berlaku 15 menit, dan
begitu lunas langsung menjadi Transaksi pemasukan atas namanya tanpa Konfirmasi Donasi. Saat ini lunas lewat BSI
tiruan (simulasi di situs uji); nanti lewat API resmi BSI.
_Avoid_: pembayaran, top up

**QRIS poster/kotak**:
QRIS statis masjid yang dicetak di poster atau kotak infaq. Pembayarnya tidak dikenali, jadi dicatat lewat Rekap QRIS.

**Rekap QRIS**:
Pencatatan QRIS poster/kotak per periode: total QRIS periode itu dari aplikasi merchant dikurangi Sedekah QRIS yang
sudah lunas di periode yang sama; sisanya menjadi satu Transaksi. Periode berikutnya selalu mulai sehari sesudah rekap
terakhir, jadi tidak ada hari yang terlewat.

**Donatur**:
Daftar publik penyumbang lewat website per periode (pekan, bulan, sepanjang masa): Terbaru, Terbesar (total
rupiah), dan Paling Rutin (berapa kali). Daftar bernomor polos, tanpa tingkat atau podium. Sedekah yang ditandai
**Hamba Allah** saat dibuat tidak ikut daftar bernama dan dihitung bersama di satu baris Hamba Allah.
_Avoid_: Papan Sedekah, peringkat, lomba, juara, terajin

**Hamba Allah**:
Tanda pada satu Sedekah, dipilih Jamaah saat membuatnya, agar namanya tidak tampil di daftar Donatur. Bendahara
tetap melihat namanya.
_Avoid_: anonim

**Relawan**:
Orang yang didaftarkan Sekretariat atau Bendahara untuk menggalang sumbangan Pembangunan dari relasinya, dengan nomor
001–999 (tidak berakhiran 00 atau 50) yang dipilih saat mendaftar dan tidak pernah dipakai ulang. Baru dihitung relawan
sesudah pendaftarannya diverifikasi; sebelum itu berstatus Draf dan bebas diubah. Bukan Peran: tidak memberi menu pengurus.
Bisa dinonaktifkan Sekretariat atau Bendahara, tidak bisa berhenti sendiri.
_Avoid_: amil (istilah zakat), agen

**Ekor relawan**:
Tiga digit terakhir nominal sumbangan Pembangunan yang sama dengan nomor Relawan (Rp100.000.003 untuk relawan 003).
Menandai bahwa sumbangan itu lewat Relawan tersebut; tetap harus diterima Relawan karena ekornya bisa kebetulan.
_Avoid_: kode unik

**Hak relawan**:
Bagian Relawan dari sumbangan lewat dirinya yang ia terima: besaran (bawaan 5%) dari nominal neto, dibulatkan ke
bawah. Melekat pada orangnya dan tidak pernah pindah ke Relawan lain. Dibayar dari Dana Pembangunan.
_Avoid_: komisi

**Klaim relawan**:
Permintaan Relawan agar sumbangan tanpa Ekor relawan dicatat untuknya, dengan bukti transfer. Disetujui Bendahara
dengan mencocokkannya ke Transaksi yang sudah ada, atau ditolak dengan alasan.

**Pengajuan pencairan**:
Permintaan Relawan untuk menerima sebagian atau seluruh sisa Hak relawan. Bendahara yang menyetujui; persetujuan
menjadi Transaksi keluar dari Dana Pembangunan.

**Penyedia pembayaran**:
Pihak yang membuat QR dinamis atau VA dan mengabarkan pelunasannya: BSI langsung (utama) atau payment gateway
(cadangan). Satu penyedia aktif per metode; biayanya ditanggung masjid.
_Avoid_: gerbang (di teks untuk pemilik)

## Zakat

**ZISWAF**:
Zakat, Infaq, Sedekah, Wakaf: empat jenis dana keagamaan dengan aturan pemakaian berbeda.

**Muzakki**:
Orang yang membayar zakat.

**Mustahik**:
Orang yang berhak menerima zakat, tergolong dalam salah satu Asnaf.
_Avoid_: penerima bantuan (untuk zakat)

**Asnaf**:
Delapan golongan penerima zakat (fakir, miskin, amil, mualaf, riqab, gharim, fisabilillah, ibnu sabil).

**Zakat Fitrah**:
Zakat per jiwa menjelang Idul Fitri, dibayar dalam uang atau beras (kg), habis disalurkan sebelum salat Id.

**Zakat Mal**:
Zakat atas harta yang mencapai nisab, dibayar dalam uang.

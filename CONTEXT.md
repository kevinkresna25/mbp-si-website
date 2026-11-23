# Masjid Bukit Palma

Website publik dan panel pengurus Takmir Masjid Bukit Palma Surabaya: keuangan, zakat, jamaah, inventaris,
dan konten untuk jamaah. Menggantikan masjidku.net.

## Orang dan peran

**Jamaah**:
Siapa pun yang login dengan akun Google. Bisa mengisi data diri, mengirim konfirmasi donasi, dan melihat
riwayat donasinya sendiri.
_Avoid_: user, member, anggota

**Pengurus**:
Jamaah yang diberi satu peran atau lebih oleh Admin.
_Avoid_: admin (untuk semua pengurus), staff

**Peran**:
Kumpulan hak akses di panel: Admin, Pimpinan, Bendahara, Staf Keuangan, Panitia Zakat, Sekretariat,
Publikasi, Data Jamaah, Inventaris. Daftarnya tetap; Admin hanya memberikan dan mencabut.
_Avoid_: role (di teks untuk pemilik), jabatan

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

## Keuangan

**Dana**:
Kepemilikan atau tujuan uang: Operasional, Pembangunan, Zakat Fitrah, Zakat Mal, dan Dana lain yang dibuat
Bendahara. Setiap rupiah milik tepat satu Dana; Dana bertujuan hanya boleh dipakai untuk tujuannya.
_Avoid_: kas (untuk Dana), pos, akun

**Rekening**:
Tempat uang berada secara fisik: kas tunai atau rekening bank tertentu.
_Avoid_: akun, dompet, kas (untuk Rekening bank)

**Transaksi**:
Satu catatan uang masuk atau keluar pada satu Dana dan satu Rekening, dengan Kategori. Tidak pernah dihapus.
_Avoid_: jurnal, entri

**Transfer**:
Perpindahan uang antar-Rekening dalam Dana yang sama (mis. setor tunai ke bank). Bukan pemasukan atau
pengeluaran.

**Kategori**:
Jenis Transaksi untuk laporan (Infaq Jumat, Listrik, Honor Imam).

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
Saldo per Dana dan per Rekening pada hari peralihan dari masjidku.net.

## Donasi

**Kanal Donasi**:
Cara memberi donasi yang ditampilkan ke publik (QRIS atau nomor rekening), terikat ke satu Dana.
_Avoid_: metode pembayaran

**Konfirmasi Donasi**:
Laporan Jamaah bahwa ia sudah mendonasi lewat Kanal Donasi, dengan nominal dan bukti transfer. Menjadi
Transaksi hanya sesudah Bendahara memverifikasinya.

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

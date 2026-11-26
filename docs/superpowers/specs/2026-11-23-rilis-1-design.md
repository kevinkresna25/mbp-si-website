# Rilis 1 — desain (hasil grilling 2026-11-23)

Istilah mengikuti `CONTEXT.md`. Keputusan yang sulit dibalik ada di `docs/adr/0001`–`0004`.

## Tujuan

Website + panel pengurus yang langsung menggantikan masjidku.net. Rasa aplikasi (tanpa reload penuh) di
halaman publik dan panel.

## Peran

| Peran | Modul | Biasanya dipegang |
|---|---|---|
| Admin | akun dan Peran, pengaturan situs | Sie Web, Aplikasi & Infrastruktur Digital |
| Pimpinan | lihat semua, tanpa mengubah | Ketua Umum, Ketua 1–3, Dewan |
| Bendahara | keuangan penuh, verifikasi Konfirmasi Donasi, Tutup Buku, atur Dana/Rekening/Kategori/Kanal Donasi | Bendahara Umum |
| Staf Keuangan | input Transaksi, Koreksi Transaksi miliknya sendiri | Bendahara 1, 2 |
| Panitia Zakat | penerimaan dan penyaluran zakat (diberikan musiman) | Biro Sosial / panitia |
| Sekretariat | Struktur Organisasi, profil masjid, pesan kontak, pengumuman | Sekretaris |
| Publikasi | artikel/kajian, galeri, kegiatan, pengumuman | Divisi Khusus (Desain/Dokumentasi, Media Sosial) |
| Data Jamaah | data jamaah dan Mustahik | Sie Data & Informasi Jamaah, Biro Sosial |
| Inventaris | inventaris | Biro Perawatan & Pemeliharaan |
| Jamaah | data diri, Konfirmasi Donasi, riwayat donasi sendiri | semua yang login |

Satu orang boleh punya beberapa Peran. Tanpa draf atau persetujuan; satu-satunya antrean verifikasi adalah
Konfirmasi Donasi.

## Modul

1. **Keuangan**: Dana, Rekening, Kategori, Transaksi, Transfer, Koreksi, Pembatalan, Tutup Buku, Transaksi
   Penyesuaian, laporan bulanan, halaman transparansi publik (saldo per Dana, ringkasan per Kategori per
   bulan, grafik tahunan; tanpa nama donatur dan rincian).
2. **Donasi**: Kanal Donasi (jumlah bebas, tiap kanal terikat satu Dana, QRIS dan/atau rekening), Konfirmasi
   Donasi dengan unggah bukti, verifikasi Bendahara → Transaksi, riwayat donasi Jamaah.
3. **Zakat**: penerimaan (Muzakki, fitrah/mal, jumlah jiwa, uang atau beras kg) dengan tanda terima,
   penyaluran (Mustahik, Asnaf, uang atau beras), rekap uang dan beras terpisah. Uang masuk Dana Zakat
   Fitrah / Zakat Mal. Detail disesuaikan dengan foto buku zakat yang diminta pemilik sebelum tahap 5.
4. **Jamaah dan Mustahik**: data diri diisi Jamaah sendiri; Data Jamaah mengelola semuanya.
5. **Struktur Organisasi**: Unit bertingkat + anggota (Jabatan teks bebas, urutan, opsional tertaut ke
   akun), kursi kosong tidak tampil, label periode di pengaturan.
6. **Inventaris**.
7. **Konten**: profil, kegiatan, pengumuman, artikel/kajian, galeri, kontak (form masuk panel + tombol
   WhatsApp).
8. **Jadwal sholat**: dihitung di server dari koordinat masjid dengan parameter Kemenag, koreksi menit per
   waktu diatur Admin.

Rilis 2: video ceramah, kutipan hikmah, fase pembangunan, kalkulator nisab, riwayat periode struktur,
payment gateway (QRIS dinamis), audit log rinci.

## Tahap

Tiap tahap: rencana untuk AG → review → merge lokal → deploy uji `masjid.thelol.me`.

1. **Fondasi**: kerangka Laravel 13 + Livewire 4 + Filament 5, Docker, `scripts/vm-test.sh`, login Google +
   Peran, beranda, profil, jadwal sholat. Di akhir tahap: uji sekali di subdomain Hostinger (**Butuh
   pemilik**).
2. **Keuangan**.
3. **Donasi + Jamaah**.
4. **Konten + Struktur Organisasi**.
5. **Inventaris + Mustahik + Zakat**: ditunda pemilik (2026-11-26); tahap 5 dipakai untuk penyederhanaan panel.
6. **Go-live**: Saldo Awal, domain utama, masjidku.net pensiun (**Butuh pemilik**).

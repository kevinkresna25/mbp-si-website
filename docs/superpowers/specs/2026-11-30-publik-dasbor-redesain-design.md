# Publik vs Dasbor, Donatur, dan redesain — keputusan grilling 2026-11-30

Disetujui pemilik ("okee sipp udah oke si dari aku"). Istilah mengikuti `CONTEXT.md`; ADR 0006 (Dasbor) dan 0007
(URL). Menggantikan bagian spek lama yang bertentangan: halaman Donasi publik dengan Kanal Donasi (rilis 1, tahap 3),
"Papan skor" dan setelan sembunyikan nama di Akun (`2026-11-26-qris-dinamis-relawan-design.md`).

## A. Batas publik dan Dasbor

| # | Keputusan |
|---|---|
| 1 | Satu **Dasbor** (`/dashboard`, pengganti `/panel`) untuk semua yang login. Menu mengikuti Peran: Jamaah biasa hanya menu miliknya; pengurus menu Jamaah + menu kerjanya. `canAccessPanel` tidak lagi hanya untuk pengurus. |
| 2 | Pindah ke Dasbor: Data Diri/Akun, Sedekah QRIS (buat QR, layar menunggu bayar), Riwayat (sedekah + Konfirmasi Donasi), Transfer manual + Konfirmasi Donasi, Relawan (sumbangan, pencairan, klaim). |
| 3 | Tetap publik, tanpa login: Beranda, Jadwal Sholat, Keuangan, Donasi (ajakan, Kampanye dan progresnya, tombol "Sedekah Sekarang"), Donatur, Kegiatan, Kabar, Galeri, Profil, Struktur Organisasi, Kontak (form tanpa login), Kebijakan Privasi. |
| 4 | Nomor rekening (Kanal Donasi) dan QRIS statis tidak tampil di publik; rute unduh QRIS statis publik dihapus. Nomor rekening hanya di Dasbor, jalur Transfer manual + Konfirmasi (jalur kecil, perlu untuk donasi di atas Rp10 juta selama VA belum ada). Jalur utama tetap Sedekah QRIS (lalu VA). |
| 5 | Rute lama dihapus tanpa pengalihan (tahap dev, belum ada tautan produksi). |
| 6 | Sesudah login: bila dimulai dari tombol fitur (mis. "Sedekah Sekarang"), langsung ke fitur itu di Dasbor; selain itu ke Ringkasan Dasbor. |
| 7 | Jembatan dan istilah: publik belum login "Masuk"; sudah login "Dasbor" + inisial nama; di Dasbor "Kunjungi Situs"; "Keluar" di keduanya. Kata "panel" tidak dipakai di layar. |
| 8 | Semua path URL berbahasa Inggris (tabel di bawah); label layar Bahasa Indonesia; istilah domain di kode mengikuti `CONTEXT.md`; slug konten dari judul aslinya. |
| 18 | Data Diri lengkap = Nama Lengkap (diketik sendiri, bukan nama Google), Nomor WhatsApp, Jenis Kelamin, Alamat. Selama ada yang kosong, **setiap halaman Dasbor** (termasuk menu pengurus) mengarah ke form Data Diri dengan pesan "Lengkapi Data Diri dulu untuk melanjutkan."; yang tetap terbuka hanya form itu, Kunjungi Situs, dan Keluar. Sesudah lengkap kembali ke halaman yang dituju. |

### URL

| Lama | Baru |
|---|---|
| `/profil` | `/about` |
| `/jadwal-sholat` | `/prayer-times` |
| `/keuangan`, `/keuangan/cetak/{tahun}/{bulan}`, `/keuangan/bukti/{transaksi}` | `/finance`, `/finance/print/{tahun}/{bulan}`, `/finance/attachments/{transaksi}` |
| `/donasi` | `/donate` |
| `/papan-sedekah` | `/donors` |
| `/kegiatan`, `/kegiatan/{slug}` (+ `/gambar`) | `/events`, `/events/{slug}` (+ `/image`) |
| `/kabar`, `/kabar/{slug}` (+ `/gambar`) | `/news`, `/news/{slug}` (+ `/image`) |
| `/galeri`, `/kontak`, `/struktur-organisasi`, `/kebijakan-privasi` | `/gallery`, `/contact`, `/organization`, `/privacy` |
| `/masuk`, `/keluar` | `/login`, `/logout` |
| `/panel` | `/dashboard` |
| `/akun`, `/sedekah/{ref}`, `/donasi/konfirmasi`, `/relawan` | `/dashboard/profile`, `/dashboard/donate` (+ layar QR), `/dashboard/transfer`, `/dashboard/volunteer`; riwayat `/dashboard/donations` |
| Menu pengurus | slug Inggris, mis. Transaksi `/dashboard/transactions`, Dana `/dashboard/funds`, Rekening `/dashboard/accounts`, Tutup Buku `/dashboard/closing` |

## B. Donatur (pengganti Papan Sedekah)

| # | Keputusan |
|---|---|
| 9 | Halaman **Donatur** (`/donors`): ringkasan di atas (total dan jumlah donatur periode itu), tab **Terbaru · Terbesar · Paling Rutin**, periode Pekan ini / Bulan ini / Sepanjang masa, daftar bernomor polos (urutan, nama, angka), baris "Hamba Allah" untuk sedekah bertanda. Acuan: Believe, GoFundMe, Insight Timer (Mobbin). |
| 10 | Dihapus: podium, tingkat Perunggu/Perak/Emas/Berlian, grafik perlombaan, tab Istiqomah, kata "lomba", "juara", "terajin". |
| 11 | Ringkasan Dasbor Jamaah: angka netral (berapa kali dan total sedekah bulan ini, "Urutan Anda: ke-7 dari 32"), tombol Sedekah, kartu Relawan bila Relawan; pengurus ditambah tugas kerjanya. |
| 19 | "Hamba Allah" hanya dipilih per transaksi: toggle "Tampilkan sebagai Hamba Allah" di form Sedekah, mati secara bawaan. Setelan di Akun dan kolom `users.sembunyikan_nama` dihapus. |

## C. Navigasi dan desain

| # | Keputusan |
|---|---|
| 12 | Bilah bawah publik (HP): Beranda · Jadwal · Kegiatan · Donasi · Lainnya (Keuangan paling atas, Kabar, Donatur, Galeri, Profil, Struktur, Kontak, Privasi, tema). Masuk/Dasbor di kanan atas. Layar lebar: menu atas. |
| 13 | Bilah bawah Dasbor (HP): Ringkasan · Sedekah · Riwayat · Akun, + Kelola untuk pengurus (daftar menu sesuai Peran). Relawan: kartu di Ringkasan + menu di Akun. Kunjungi Situs dan Keluar di Akun. Layar lebar: bilah samping. |
| 14 | Identitas visual **diganti total** lewat `impeccable` (undian arah, pemilik memilih). HP dulu, lalu tablet, desktop, TV. |
| 15 | Render bangunan dari PDF ASC (`Desain Masjid Grand Bukit Palma.pdf`, di luar repo) boleh dipakai sebagai gambar, tanpa label. |
| 16 | Dasbor tetap Filament dengan tampilan dibangun dari nol (ADR 0006). |
| 17 | Urutan: (1) tahap struktur: fungsi, rute, Donatur, gerbang Data Diri, Hamba Allah per transaksi, tampilan memakai gaya yang ada; (2) tahap redesain visual publik + tema Dasbor. |

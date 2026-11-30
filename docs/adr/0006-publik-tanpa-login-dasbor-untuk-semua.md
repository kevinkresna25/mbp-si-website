# Halaman publik tanpa login; Dasbor Filament bertampilan kustom untuk semua akun

Semua yang butuh login (Data Diri, sedekah, transfer manual + Konfirmasi Donasi, riwayat, Relawan) pindah ke satu
Dasbor `/dashboard` untuk semua akun, dengan menu mengikuti Peran; halaman publik tidak pernah meminta login dan tidak
lagi menampilkan nomor rekening atau QRIS statis (grilling 2026-11-30). Dasbor tetap memakai mesin Filament 5 (ADR
0001), tetapi tampilannya dibangun dari nol: tema kustom penuh, bilah bawah di HP lewat render hook, dan halaman jamaah
sebagai halaman kustom yang sama dengan desain publik. Tabel dan form pengurus tetap komponen Filament yang ditata
ulang.

## Considered Options

- Dua panel (jamaah dan pengurus): ditolak; satu tempat login, pengurus yang juga bersedekah tidak berpindah panel.
- Membuang Filament dan menulis ulang sekitar 25 layar pengurus di Livewire: ditolak; berminggu-minggu, banyak tes
  ditulis ulang, dan risiko bug baru di keuangan, padahal hasil tampilannya bisa dicapai lewat tema dan halaman kustom.
- Halaman akun tetap di situs publik: ditolak pemilik; batas publik/login harus jelas.

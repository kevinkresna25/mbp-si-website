# Grilling tema Dasbor (arah Atap Sujud)

- **Status:** selesai 2026-12-07, tabel akhir dikonfirmasi pemilik ("gasss aja"). Keputusan akhir hanya di baris E25 `2026-11-30-publik-dasbor-redesain-design.md`; berkas ini riwayat.

## Fakta (dicek 2026-12-07)

- Satu panel Filament 5 (`app/Providers/Filament/PengurusPanelProvider.php`, id `panel`, path `/dashboard`, `spa()`), untuk semua akun; menu
  mengikuti Peran (spek A1, ADR 0006: "tampilan dibangun dari nol: tema kustom penuh, bilah bawah di HP lewat render hook").
- Tema sekarang: `primary` emas (600 `#8c6417`), `gray` batu hangat (50 `#f6f3ee` … 950 `#15161a`), huruf **Plus Jakarta Sans** (arah lama
  "Shaf"; `DESIGN.md` melarang dihidupkan lagi), logo `images/logo-mbp.webp` 2.5rem, `viteTheme` `resources/css/filament/panel/theme.css`
  (hanya `@import` tema Filament + `@source`, belum ada CSS kustom). Tanpa render hook (bilah bawah HP spek A13 belum dibuat).
- Halaman jamaah (`app/Filament/Pages/Dasbor/`): Ringkasan, Sedekah, Riwayat, Akun, Relawan, Transfer Manual; widget Pintasan, SedekahSaya,
  RelawanSaya, TugasBendahara, PengingatRekapQris, WilayahJamaah. Pengurus: 19 Resource (Transaksi, Jamaah, Kabar, Kegiatan, Kampanye, Dana,
  Kategori, Rekening, Kanal Donasi, Pesan Kontak, Relawan, dst.) + halaman Laporan Keuangan, Tutup Buku, Pengaturan Profil/Jadwal/QRIS/Relawan.
- Login `/login` = halaman publik Livewire (`pages::masuk`), bukan Filament, jadi di luar tema Dasbor.
- Mode tema publik disimpan di `localStorage` (kunci `KUNCI_TEMA` di `resources/js/app.js`); Filament punya pengalih tema sendiri.
- Spek A13: bilah bawah Dasbor HP = Ringkasan · Sedekah · Riwayat · Akun, + Kelola untuk pengurus; layar lebar bilah samping. A7: "Kunjungi
  Situs", "Keluar", kata "panel" tidak dipakai di layar.

## Referensi Mobbin (20)

Profesional:
1. [Whop – Analytics](https://mobbin.com/screens/bcd89673-b3b2-4e69-b6d3-efb7d6fe44e5): bilah samping berkelompok (Dashboard, Pinned, All
   tools), tabel dengan status pil tenang, "Showing 1 to 10 of 15".
2. [Google Workspace – Users](https://mobbin.com/screens/c7e98dbc-32a0-4f57-8cef-3659ebfc0899): butir aktif berlatar pil, tabel + "Rows per page".
3. [Vapi – Monitors](https://mobbin.com/screens/1965682c-0c4e-4146-a0fb-864ad2eabf2d): baris tabel judul + keterangan kecil, status titik + teks.
4. [Mintlify – Settings](https://mobbin.com/screens/b2eb011c-8166-4ea1-bbf0-6c31ec4dabe3): form label kiri / isian kanan, satu tombol gelap.
5. [Klaviyo – Settings](https://mobbin.com/screens/3323972c-bc73-4c96-94d1-aeb089303716): pengaturan per kartu (judul, keterangan, kontrol).

Rapi:
6. [LangSmith](https://mobbin.com/screens/d42cdf50-f8b0-4d4f-b6e9-2aa5283ed1df): bilah samping terang yang sangat tenang, isi lapang.
7. [Air – Account Settings](https://mobbin.com/screens/fcd325b3-d670-44d3-94dd-2a3b5de94bfd): judul + subjudul, isian dua kolom, satu tombol.
8. [Gumloop – Reflections](https://mobbin.com/screens/f2ca17f4-d856-4e39-bb7a-2799f0aebab8): baris pengaturan berketerangan, Save di kanan atas.
9. [Wealthfront – All activity](https://mobbin.com/screens/9bfbb8e0-6a24-44d8-9b26-7bca9a16c7ce): label bulan, baris judul + tanggal + nominal kanan.
10. [Aave – Activity](https://mobbin.com/screens/b48b5dbb-849d-4b67-b8df-712dc5001bf1): kelompok Pending / Today / bulan.

Unik / menarik:
11. [GoFundMe – Donations](https://mobbin.com/screens/168adc45-7ad6-425e-8d20-3f7500f25c7a): kartu "$500 raised" + daftar donatur, bilah bawah 5.
12. [bunq – Green](https://mobbin.com/screens/09198832-3b01-448a-aeca-5c2e0333ce5f): deret angka "This Month / Total" dipisah garis tipis.
13. [Lemonade – Giveback](https://mobbin.com/screens/0e74e006-abc1-48ad-a6c3-4873b87b6824): ilustrasi garis, judul serif, bilah bawah pil.
14. [Public – History](https://mobbin.com/screens/18138419-ad19-4828-9007-c65c1d2b7a70): judul kelompok besar ("Today", "Last 30 days"), chip saring.
15. [Sweatpals – Plans](https://mobbin.com/screens/5451cd59-231e-4840-be2b-0c945d1c56be): form di kiri, pratinjau hasil di kanan.

Modern:
16. [Plum – Home](https://mobbin.com/screens/67f76a0f-a43b-4ce9-80d1-d1557c6f9cac): angka besar "since all time", aktivitas Pending, bilah bawah 4.
17. [Lightyear – Transactions](https://mobbin.com/screens/3c4de6c6-52ba-4c6d-a380-3d9bfde442ab): bilah bawah mengambang, kelompok Pending.
18. [StackAI – Analytics](https://mobbin.com/screens/e58bb47e-2483-4cf3-9b36-657475bf7b83): deret kartu angka lalu tabel.
19. [Searchable](https://mobbin.com/screens/ae6b23e0-9917-4bde-8f06-a1ee36240d00): label kelompok menu (Analytics, Prompts, Actions) + angka hitung.
20. [incident.io – Forms](https://mobbin.com/screens/29076e27-e5a8-4ecd-b837-2c47ed0601ea): menu dikelompokkan "Your account" lalu "Platform".

Saran Claude: bilah samping tenang berkelompok "Milik saya" lalu menu kerja pengurus (incident.io 20, Whop 1), tabel bergaris tipis dengan
status titik + teks (Vapi 3), form satu kolom lapang dengan satu tombol (Air 7), bilah bawah HP seperti bilah publik (Plum 16).

## Ronde 1

Pemilik: "gass ikut saranmu aja" (2026-12-07), sementara sampai prototipe dan tabel konfirmasi.

| No | Keputusan (sementara) |
|---|---|
| Q1 | E25 = tema bersama seluruh Dasbor (warna, huruf, mode gelap, kop, menu); halaman jamaah didesain ulang per halaman di tahap sesudahnya. |
| Q2 | Satu tema untuk pengurus dan jamaah; bedanya hanya isi menu. |

## Ronde 2

Pemilik: "yakk ikut saranmu gas" (2026-12-07), sementara sampai prototipe dan tabel konfirmasi.

| No | Keputusan (sementara) |
|---|---|
| Q3 | Huruf Schibsted Grotesk (judul, angka, menu, tombol) + Atkinson Hyperlegible Next (isi, label, sel tabel); Plus Jakarta Sans dibuang. |
| Q4 | Menu, tabel, form pengurus tetap akar 16px Filament, teks terkecil 14px; halaman jamaah ikut ukuran publik saat didesain ulang. |
| Q5 | Latar batu hangat tetap (tidak ikut langit); tabel/form di kartu sedikit lebih terang, garis tipis, tanpa bayangan (pengecualian Satu Wadah khusus Dasbor); gelap: batu gelap + kartu selapis lebih terang. |
| Q6 | Tombol utama pil seperti publik (grafit/gading terang, emas/tinta gelap); tautan dan menu aktif `emas-teks`; hapus merah redam; status titik + teks hijau/kuning/merah redam. |
| Q7 | PC: logo + "Masjid Bukit Palma"; menu samping batu + garis tipis kanan, kelompok "Milik saya" lalu kerja pengurus; aktif = batu tua + tebal + garis emas 3px kiri; Kunjungi Situs dan Keluar di bawah. |
| Q8 | Bilah bawah HP (spek A13) masuk E25, gaya bilah publik, ganti hamburger Filament; Kelola membuka lembar menu pengurus seperti Lainnya. |
| Q9 | Satu pilihan tema bersama situs (kunci `localStorage` yang sama), bawaan ikut perangkat; pengalih Filament diganti pengalih situs. |
| Q10 | Tanpa langit, garis atap, menara di Dasbor; tanda khas hanya huruf, batu, garis emas aktif. |

## Prototipe v1

`.impeccable/mocks/decision/dasbor-v1.html` (2026-12-07; `?hal=ringkasan|transaksi|form`, `&peran=jamaah`, `&tema=terang|gelap`, `&lembar=1`,
`&galat=1`). Dicek sendiri di 360/430/768/1440, terang dan gelap. Perbaikan sebelum ditunjukkan: rupiah tanpa `tabular-nums` (titik ribuan
Schibsted renggang, sama dengan aturan Digit Tetap), menu samping bobot 500 (aktif 700), garis antarbaris di kartu, ikon galat 16px, lembar Kelola
satu kolom di bawah 420px, form PC maks 880px, kepala kartu boleh turun baris di HP. Garis aktif memakai `emas-teks` (emas pasir di batu terang
hanya ±1,6:1, kurang dari 3:1 untuk penanda). Isi Ringkasan hanya contoh widget yang ada (Sedekah Saya, Saldo dana, Tugas Bendahara, Riwayat);
desain halaman jamaah tetap tahap sesudah E25.

## Tabel akhir

Pemilik tentang v1: "sudah cukup baik", bertanya apakah penyesuaian fitur sesudah redesain aman (dijawab: tema di tingkat komponen Filament, bilah/Kelola dari daftar menu, kelas bersama; jadi butir 13). Tabel 14 baris dikonfirmasi "gasss aja, nanti jangan lupa cek hasilnya juga yaa" (2026-12-07). Isinya disalin ke baris E25 (no. 1–14). Butir 9 (hanya Transaksi dua baris di HP) dan 13 tambahan Claude di tabel.

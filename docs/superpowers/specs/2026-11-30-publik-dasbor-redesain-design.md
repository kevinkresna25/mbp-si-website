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

### Temuan UX di HP sebelum redesain (Camoufox 390×844, 2026-11-30, versi `26574bb`)

Bahan untuk tahap redesain; tangkapan diambil sebelum tahap struktur, jadi URL dan isi Donasi/Donatur sudah berubah sejak itu.

- Hanya Beranda yang tampil sebagai satu sistem; halaman lain (Donasi, Keuangan, Kegiatan, Papan) memakai kartu bergaris, tabel polos,
  dan pil yang bertumpuk.
- Keuangan sangat panjang di HP (sekitar 4.900 px): ringkasan per Dana diulang sebagai tabel per Dana; tabel tahunan terpotong di kanan
  ("Belum Tutup Buk", "Pengeluara"); grafik memakai hijau (melanggar `DESIGN.md` "hijau hanya di logo").
- Navigasi hanya tombol Menu (dua ketukan untuk pindah halaman); bilah bawah sudah diputuskan (C12–C13).
- Pil filter dan tab (Papan, Keuangan) turun ke baris kedua di 390 px; podium makan satu layar (Papan sudah diganti Donatur).
- Kegiatan: tanggal, judul bergaris bawah, waktu, dan meta bertumpuk tanpa hierarki yang jelas di HP.

## D. Perapian data, nominal, Kontak, dan pendaftaran Relawan (grilling 2026-11-30 ronde 2)

Disetujui pemilik ("okee ya aku udah oke"). Dikerjakan sebelum redesain (bagian C).

| # | Keputusan |
|---|---|
| D1 | Nama Lengkap dirapikan saat disimpan: spasi ganda dibuang; tiap kata huruf depan besar sisanya kecil; `bin`/`binti` tetap kecil; huruf sesudah apostrof kecil (`Ma'ruf`); singkatan/gelar bertitik dikapitalkan per bagian (`A.`, `H.`, `S.Kom`). |
| D2 | Alamat dirapikan. Alamat Perumahan Bukit Palma (blok + nomor rumah) ditulis ulang ke bentuk baku `Bukit Palma Blok C5 No. 55`, keterangan sesudahnya tetap (dirapikan). Alamat lain hanya dirapikan: tiap kata huruf depan besar, kode blok huruf+angka kapital (`C5`, `A-12`), `Jl.`, `Gg.`, `No.`, `RT`, `RW`, `Kel.`, `Kec.`; susunan tidak ditebak. Alamat meragukan (mis. `Blok C5` tanpa nomor) dibiarkan bentuknya dan tetap Perlu dicek. Bentuk lama yang diterima (revisi Data Diri 2026-11-25): `Bukit Palma Blok C5 No. 55`, `Bukit Palma Blok C5/55`, `Blok C5/55`, `C5/55`, `c5 no 55`, juga `C5 55`. |
| D3 | D1–D2 berlaku di semua tempat nama/alamat Jamaah disimpan (Data Diri, form Jamaah pengurus, impor CSV, gabungkan); data lama dirapikan sekali lewat migrasi tanpa mengubah Wilayah pilihan pengurus. |
| D4 | Semua isian uang (Dasbor dan menu pengurus): titik ribuan saat mengetik dan keterangan terbilang di bawahnya (mis. "lima juta rupiah"). |
| D5 | Kontak: login + Data Diri lengkap → form hanya Pesan, dengan "Dikirim atas nama … · …" dan tautan "Ubah di Akun"; nama dan WA dari Data Diri, pesan ditandai milik akun itu. Tamu atau Data Diri belum lengkap → form lengkap seperti sekarang. |
| D6 | Relawan dikelola Sekretariat dan Bendahara (daftar, verifikasi, aktif/nonaktif). Pencairan, klaim, dan setelan besaran hak tetap hanya Bendahara. |
| D7 | Pendaftaran Relawan bertahap: banyak baris sekaligus berstatus Draf (bebas diubah/dihapus, belum dihitung relawan, ekor tidak dicatat untuknya); Verifikasi menampilkan ringkasan "006 → nama" lalu mengunci (nomor permanen, relawan aktif; sesudahnya hanya aktif/nonaktif). Yang memverifikasi boleh orang yang sama. |
| D8 | Nomor dipilih sendiri dari 001–999 kecuali berakhiran 00 atau 50; tidak bentrok dengan relawan terverifikasi (aktif/nonaktif) atau draf lain; isian menyarankan nomor kosong terkecil; nomor terverifikasi tidak pernah dipakai ulang. Biaya penyedia tidak menggeser ekor (donasi dicatat sebesar yang dibayar penyumbang); ekor kebetulan ditangani terima/tolak relawan. Nomor relawan contoh yang sudah ada tidak diubah. |
| D9 | Yang bisa didaftarkan hanya Jamaah dengan akun dan Data Diri lengkap; satu orang satu nomor; pilihan bisa dicari nama dan menampilkan nama + alamat. |

## E. Ronde arah visual (2026-12-01, belum dikunci)

Disimpan atas permintaan pemilik sebelum melihat gaya lain; belum menjadi kontrak arah.

| # | Catatan |
|---|---|
| E1 | Batasan dari pemilik (dikonfirmasi): warna bersumber dari bangunan ASC tapi dipakai dengan cara baru (bukan salinan Shaf); huruf boleh diganti; hindari kesan template dan ramai, tetap profesional dan rapi. Hijau hanya di logo. |
| E2 | Undian 1 (`impeccable concept-seed`, seed:cc7323eed82a8ac3): Roster (hasil undian), Sarung (pilihan Claude). Pemilik minta pilihan lain. |
| E3 | Undian ulang 1: **Panel Mihrab** (relung berukir bercahaya hangat dari interior ASC, lampu garis sebagai pembatas, satu relung per layar) — pemilik "oke", tapi tidak suka putih polos. Alternatif ronde ini: Langit Lima Waktu, Kopiah dan Benang Emas, Aplikasi Hangat. |
| E4 | Warna kandidat Panel Mihrab, diambil dari piksel render ASC (kontras teks lolos WCAG AA): terang **Batu Mihrab** — batu `#d6cdc2`, panel `#b4a89c`, emas pasir `#d9b98c`/`#b4906c`, cokelat bingkai mihrab `#483c30` (tombol, bilah bawah), teks `#2b241d`, teks redup `#5a4e42`; gelap **Malam Bukit Palma** — `#14151c`, panel `#262833`, teks `#ece6dc`, redup `#a8a8b4`, emas `#c9a77c`. Pembanding: Marmer Greige, Mihrab Malam, Biru Kajian (`#1d2843`). Pemilik belum memilih. |
| E5 | Huruf kandidat: Schibsted Grotesk (judul, angka) + Atkinson Hyperlegible Next (teks); saran `ui-ux-pro-max` (Outfit, Poppins) ditolak karena huruf bawaan yang terlalu umum. |
| E6 | Pola dari Mobbin untuk dipakai saat membangun: jam besar + hitung mundur (Lapse, Structured), kurva hari (Lumy), nominal siap pilih + isian sendiri + QR berbatas waktu (Polarsteps, Jobber, Shopee QRIS), baris acara dengan blok tanggal (Nextdoor). |
| E7 | Sketsa HP tiap kartu (lokal, tidak di git): `.impeccable/mocks/decision/` (`mihrab*.html`, `roster.html`, `langit.html`, `kopiah.html`, `aplikasi-hangat.html`, payload `payload-2026-12-01*.json`). |
| E8 | Undian ulang 2 (atas permintaan pemilik melihat arah dunia baru): **Atap Sujud** (hasil undian; satu garis atap sujud membelah layar, langit senja abu kebiruan `#46536f`→`#a8a8b4` di atas, batu terang `#e9e5de` di bawah, lima celah lampu emas pasir `#d9b98c` di sepanjang garis = lima waktu) dan **Dinding Kaligrafi** (pilihan Claude; بوكيت فالما kufi bergaris emas di dinding grafit). Sketsa `atap-sujud.html`, `kaligrafi.html`, payload `payload-2026-12-01-r2.json`. Pemilik belum memilih antara Atap Sujud, Kaligrafi, dan Panel Mihrab (E3–E4). |
| E9 | **Arah dikunci: Atap Sujud** (kontrak di `.impeccable/surfaces/resources-views-pages-beranda-blade-php.md`). Bagian atas Beranda disetujui sementara lewat 9 putaran prototipe (`atap-sujud-v9.html`): jam sekarang besar, "Menuju …" + sisa waktu, langit dari ketinggian matahari menurut jadwal Kemenag, jam sholat di bawah garis atap mengikuti lengkungan, menara ASC. Ditolak: matahari/bulan, jam sholat besar (dobel dengan garis), baris tabel jam di bawah atap, tautan "Jadwal bulan ini" di atas. |
| E10 | Bagian bawah Beranda (prototipe `atap-sujud-v10.html`): urutan HP Kegiatan → **pita Sedekah grafit** (satu-satunya bidang gelap di bawah atap; bukti kas bertanggal + status Tutup Buku + tautan Laporan; tombol emas) → Kabar → Donatur → penutup (logo, alamat, Kontak · Struktur · Profil · Privasi). Desktop dua kolom; Sedekah = panel grafit di kolom kanan yang menempel. |
| E11 | Grilling implementasi (2026-12-01, dikonfirmasi pemilik): (1) **tahap redesain 1 = Beranda baru penuh + kerangka bersama semua halaman publik** (kop, bilah bawah HP Beranda · Jadwal · Kegiatan · Donasi · Lainnya, menu atas desktop, penutup, token batu dan huruf Schibsted Grotesk + Atkinson Hyperlegible Next, mode terang/gelap); halaman publik lain ikut token tanpa ditata ulang (menyusul per halaman). (2) Kampanye pembangunan = satu baris progres di pita Sedekah (nama, terkumpul dari target, garis kemajuan, tautan Donasi). (3) Sedekah di Beranda **satu tombol** "Sedekah lewat QRIS" tanpa pilihan nominal (masuk Google bila belum → Sedekah Dasbor); Dasbor tidak diubah. (4) **3 Donatur terbaru** (nama/Hamba Allah + nominal) + tautan Donatur. Langit dari ketinggian matahari: perkiraan dari jadwal `JadwalSholat::hari()` (subuh -20°, terbit/maghrib -1°, isya -18°, dzuhur puncak). |
| E12 | Grilling sesudah redesain 1 (2026-12-02): (1) nama waktu sholat yang **terlihat** memakai satu ejaan, **Zuhur** dan **Asar** (KBBI, sama dengan Beranda), di semua tempat: halaman Jadwal Sholat, waktu kegiatan ("ba'da Zuhur"), panel pengurus (form Kegiatan, Pengaturan Jadwal Sholat); kunci data `dzuhur`/`ashar` tidak berubah. Pemilik menyerahkan pilihan ejaan ke Claude. (2) Langit siang yang digelapkan (R8) diterima; bila terlihat salah di `?demo=3`, pemilik menyebut jamnya. (3) Halaman publik berikutnya belum diputuskan. |
| E13 | Mode terang vs gelap (2026-12-02, sesudah pemilik membandingkan SS di HP jam 21:27): mode **gelap** sudah cocok (juga siang hari); mode **terang** kurang cocok karena lantai krem tetap terasa terpisah dari langit yang berganti. Prototipe `.impeccable/mocks/decision/atap-sujud-v11.html` (varian 0/A/B/C, kisi `.impeccable/review/atap-v11/kisi.png`); pemilik: "A dan C cukup cocok", lalu ikut saran Claude: **varian C** — di mode terang lantai batu Beranda = batu siang `#ece8e1` ↔ batu malam `#cdc7be` menurut ketinggian matahari (-18° → +12°), dicampur 14% warna bawah langit, lalu digeser ke `#ece8e1` sampai teks redup `#5a5650` ≥ 4,5:1; transisi 1,6 detik. **Hanya Beranda** (halaman lain tetap `#e9e5de`); mode gelap tidak berubah. |
| E14 | Pita Sedekah di mode terang (2026-12-03, pemilik: pewarnaan Sedekah di Beranda kurang cocok di mode terang): pita grafit tetap terlihat seperti balok yang ditempel di atas lantai yang ikut langit. Prototipe `.impeccable/mocks/decision/atap-sujud-v12.html` (varian 0/A/B/C, kisi `.impeccable/review/atap-v12/`); pemilik ikut saran Claude: **varian A** — di mode terang pita = kartu terang `color-mix(in srgb, var(--lantai) 40%, #fbfaf7)` dengan garis tepi tipis, teks grafit, keterangan `#5a5650`, tautan `emas-teks`, isian progres `#b08850`, tombol tetap emas; ikut transisi lantai. **Hanya pita Sedekah di Beranda, mode terang**; mode gelap tidak berubah (aturan "satu bidang gelap" kini khusus mode gelap). |
| E15 | Isi Beranda (2026-12-03, pemilik: bagian bawah terlalu polos, pita Sedekah kebanyakan info). Referensi Mobbin (kabar berfoto, kegiatan dengan nama pengisi, kampanye bergambar, tombol fitur); prototipe `atap-sujud-v13.html`/`v14.html`. Diputuskan (ikut saran Claude): (1) **pintasan HP** satu baris 4 ikon bulat di bawah garis atap: Keuangan · Galeri · Profil · Kontak (ikon pesan); (2) **Lainnya** tinggal Kabar · Donatur · Struktur + Mode gelap; **penutup** Keuangan · Galeri · Profil · Struktur · Kontak · Privasi; (3) kegiatan menampilkan **pemateri**, tempat tidak diulang bila di masjid sendiri, tema masuk judul; (4) **kabar teratas berfoto** bila punya gambar; (5) **pita Sedekah ringkas** (varian a): tanpa saldo kas, gambar Kampanye, nama, progres, angka singkat + jumlah jamaah, tombol **"Sedekah sekarang"**, keterangan "Lewat QRIS." (+ "Masuk dengan akun Google dulu." untuk tamu; menyebut Virtual Account sesudah VA dibangun); (6) istilah **Tutup Buku** hanya di halaman Keuangan dengan penjelasan satu kalimat; (7) data contoh deploy uji memakai render ASC sebagai gambar Kampanye; tampil di produksi menunggu izin ASC dan pengurus. |
| E16 | Halaman Jadwal Sholat (grilling 2026-12-03, berkas `2026-12-03-jadwal-sholat-grilling.md`; pemilik ikut semua saran Claude "sementara", dinilai lagi lewat prototipe). (1) Peran: **melihat ke depan**, tanpa jam besar dan tanpa garis atap. (2) Atas: **strip 7 hari** (hari ini + 6) dan daftar 7 waktu bergaris (Imsak, Subuh, Terbit, Zuhur, Asar, Maghrib, Isya), tanpa kotak; bila hari ini dipilih, waktu berikutnya emas + "dalam … jam … menit", waktu lewat diredupkan. (3) Tabel bulan: di HP tanggal + 5 waktu wajib, tablet/desktop 8 kolom. (4) Navigasi bulan "‹ November" / "Januari ›" (`?bulan=YYYY-MM`), batas ±12 bulan. (5) Jumat: daftar harian menamai Zuhur "Jumat"; tabel tetap "Zuhur", tanggal Jumat sedikit tebal. (6) Satu baris cara hitung di bawah tabel (lokasi Masjid Bukit Palma, Subuh 20°, Isya 18°, Asar Syafi'i, disesuaikan pengurus). (7) Tanpa Hijriah dulu. (8) Tombol **Cetak**: tabel bulan satu halaman A4 (logo, nama masjid, bulan, cara hitung) lewat `@media print`, tanpa PDF/dependensi. (9) HP: ketuk baris tabel → baris kecil "Imsak · Terbit" di bawahnya, ketuk lagi menutup. (10) Sesudah Isya pilihan strip otomatis pindah ke **besok** dengan Subuh emas + hitung mundur; hari ini tetap bisa diketuk. (11) Desktop ≥1080px dua kolom: kiri strip + daftar (menempel saat gulir), kanan navigasi bulan, tabel 8 kolom, cara hitung, Cetak; HP/tablet bertumpuk urutan sama. (12) Hari ini di tabel: tanggal emas + garis emas tipis di kiri, tanpa latar; bulan lain tanpa penanda. (13) Prototipe `jadwal-sholat-v1.html` dinilai pemilik: pindah dari Beranda ke halaman lain di mode terang membuat lantai berganti warna (menurunkan pengalaman). Diputuskan (ikut saran Claude, dikonfirmasi lewat tabel): **mode terang semua halaman publik memakai lantai yang ikut langit** dengan hitungan yang sama dengan Beranda (`warnaLantai` di `langit.js`), dihitung dari jam saat itu juga saat halaman dibuka langsung; `--lantai` tidak lagi dihapus saat meninggalkan Beranda; mode gelap tetap; langit dan garis atap tetap hanya di Beranda; `DESIGN.md` diperbarui. Dikerjakan dalam tahap Jadwal Sholat. Perbaikan dari review prototipe ikut dibawa: hanya lampu waktu berikutnya yang emas (lewat = `garis`, belum = teks 45%), kepala tabel menempel, kolom tanggal `<th scope="row">`, `<meta name="color-scheme">`. Ikut dikerjakan: E12 (Zuhur/Asar terlihat). **Revisi 2026-12-03 sesudah deploy uji** (pemilik menilai di HP, memikirkan jamaah sepuh): (a) tabel HP rapi: angka tabular, kolom sama lebar, muat 320px; (b) waktu berikutnya = pita sorotan (`--jadwal-sorot`: terang `color-mix(lantai 35%, #fbfaf7)` seperti pita Sedekah, gelap `color-mix(emas 24%, batu)`) + label "Berikutnya", teks warna penuh, menggantikan nama emas tulisan; (c) hari ini di tabel = pita yang sama + angka tebal, tanpa garis kiri (mengganti no. 12/Q12 "tanpa latar"); (d) tanggal lalu: huruf 400 + redup; (e) Imsak/Terbit tanpa keterangan dan tanpa tanda "sudah" (ditolak: "sudah tahu", "keramean"); (f) nama file komponen tanpa ⚡ (`config/livewire.php` `make_command.emoji=false`). |
| E17 | Halaman Kegiatan `/events` + detail `/events/{slug}` (grilling 2026-12-03, berkas `2026-12-03-kegiatan-grilling.md`, 20 referensi Mobbin; pemilik ikut semua saran Claude "sementara", dinilai lewat prototipe, tafsiran dikonfirmasi lewat tabel). Daftar: (1) **agenda 30 hari** sebagai lanjutan "Semua" dari Beranda, baris memakai pola Beranda (blok tanggal, judul + tema, jam · pemateri · tempat, tempat tidak diulang bila di masjid sendiri); (2) urutan Agenda → Kegiatan rutin → Sudah lewat, tanpa strip 7 hari, tautan Galeri tetap; (3) blok tanggal hanya di baris pertama tiap tanggal, awalan "Hari ini"/"Besok"; (4) baris hari ini = pita sorotan `--jadwal-sorot`, tanpa "sedang berlangsung"; (5) Libur = kata **Libur** tebal menggantikan jam + "Alasan: …" di bawahnya, tanpa lencana berbingkai, judul tidak dipudarkan; (6) tanpa gambar di daftar; (7) tanpa saringan jenis; (8) **garis waktu tegak bertitik** (ala Luma web) di semua ukuran, titik hari ini emas; (9) desktop ≥1080px: kiri agenda, kanan Kegiatan rutin menempel, Sudah lewat di bawah selebar penuh; (10) Kegiatan rutin urut kemunculan berikutnya, kalimat pola di bawah judul; (11) Sudah lewat dikelompokkan per bulan, 12 per halaman. Detail: (12) jadwal berikutnya besar di atas dengan **tanggal bertumpuk di samping judul** (ala adidas/Lex), kalimat pola di bawahnya, lalu pemateri/tema/tempat bergaris, poster sesudah info di HP; desktop dengan poster: poster kiri, info kanan; (13) "5 jadwal berikutnya", baris pertama berpita; (14) Kegiatan lewat: tanggal tanpa pita + "Sudah berlangsung"; (15) tombol **Bagikan** (Web Share, cadangan tautan WhatsApp), tanpa tambah-ke-kalender, tanpa hitung mundur; (16) tempat di luar masjid bertaut "Buka di peta" (pencarian Google Maps). Ditolak: Libur redup ala Garmin (keterbacaan jamaah sepuh). Judul bagian berikon lengkung (sisa arah Shaf) diganti di halaman ini; halaman lain yang masih memakainya menyusul saat dikerjakan. |

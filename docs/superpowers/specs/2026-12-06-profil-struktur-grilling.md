# Grilling halaman Profil + Struktur (arah Atap Sujud)

- **Status:** selesai 2026-12-06, tabel akhir dikonfirmasi pemilik ("okee boleh lahh"), keputusan di baris E22. Satu grilling dan satu tahap (E22), tetap dua halaman (disetujui pemilik 2026-12-06).
  Keputusan akhir nanti hanya di baris E22 `2026-11-30-publik-dasbor-redesain-design.md`; berkas ini riwayat.

## Fakta (dicek 2026-12-06)

- Rute: `/about` → `pages::profil` (`resources/views/pages/profil.blade.php`), `/organization` → `pages::struktur`
  (`resources/views/pages/struktur.blade.php`). Keduanya masih tampilan lama: kolom `max-w-3xl` di tengah, utilitas `neutral-*`, ikon
  lengkung kecil di judul bagian, belum ada kelas Atap Sujud.
- **Profil** sekarang: h1 "Profil Masjid Bukit Palma" → daftar fakta `dl` (Alamat, Tahun Berdiri, Luas Tanah, Luas Bangunan, Status Tanah)
  → Sejarah → Visi → Misi (masing-masing HTML bersih `.isi-tulisan`) → Lokasi dan Kontak (WhatsApp, Email, "Buka di Google Maps") →
  tautan "Struktur Organisasi ›" dan "Kontak ›". Bagian kosong disembunyikan.
- Data Profil (`ProfilMasjid::ambil`, diisi di panel Pengaturan Profil): alamat, tahun berdiri, luas tanah m², luas bangunan m², status
  tanah (bawaan `config/masjid.php`: 2008, 720 m², 350 m², "Hibah dari Citraland"); sejarah (editor lengkap, **satu tulisan**, bukan
  butir tahun), visi dan misi (editor: tebal, miring, daftar berbutir, daftar bernomor); tautan peta, WA, email. **Tanpa foto** dan tanpa
  kalimat slogan.
- **Struktur** sekarang: h1 "Struktur Organisasi" + "Periode …" → per Unit pre-order: tingkat 1 h2 + garis atas, tingkat 2+ garis kiri
  bertingkat (indentasi naik), tingkat ≥4 menampilkan nama induk; anggota "Jabatan — Nama" per baris. Kosong: "Susunan pengurus belum
  diisi."
- Data Struktur: `unit` (induk, nama, urutan, kedalaman bebas), `anggota_unit` (jabatan, nama opsional, urutan), `struktur.periode`.
  `Struktur::pohon()` membuang kursi tanpa nama dan Unit kosong. **Tanpa foto.**
- Ditaut dari: Profil → bilah "Lainnya" + penutup + pintasan Beranda (ikon masjid); Struktur → Lainnya + penutup + daftar tautan bilah.
- Data contoh deploy uji: Struktur 3 Unit bertingkat berantai "(Contoh) Dewan Pengurus › Departemen Dakwah › Biro Kajian", 4 anggota,
  periode "Contoh". Profil hanya fakta bawaan config (sejarah, visi, misi kosong).
- Pola rumah: kepala halaman Kegiatan/Kabar (judul + tautan samping "Galeri ›"), lebar PC 1200 sejajar logo, dua kolom Kegiatan/Kabar,
  baris bergaris tipis, `.isi-tulisan` (dipakai Kabar detail).

## Referensi Mobbin (20)

Profesional:
1. [Mews – Our story](https://mobbin.com/sites/sections/8b7d9d81-339d-4b24-a381-476d6d1b347f): kalimat besar pembuka, tahun berdiri + keterangan.
2. [Mews – Constitution](https://mobbin.com/sites/sections/0e5b994c-eb04-49a5-b9f7-ac55b9e3041c): nilai bernomor /01–/05, judul tebal + satu kalimat, garis tipis.
3. [Coda – Meet the team](https://mobbin.com/sites/sections/0cf16016-8e4e-4dbb-ad6e-d5dc42e842f4): nama tebal + jabatan, 4 kolom.
4. [Legora – angka](https://mobbin.com/sites/sections/2cf16054-0dd8-4dcc-8358-a8fbb6dad125): tiga angka serif besar + label kecil.
5. [Deel – fakta](https://mobbin.com/sites/sections/b3a3012d-21ca-4800-8591-1c13d4743935): "2019 · Year founded" dan angka lain.

Rapi:
6. [Attio – values](https://mobbin.com/sites/sections/9842d905-0b2a-4702-9f22-319e2848a548): judul kiri, penjelasan kanan, garis pemisah.
7. [Clay – Meet the team](https://mobbin.com/sites/sections/e3df824c-f3ec-4fb7-b22b-8f7c770e894d): tabel Nama | Jabatan dua kolom.
8. [Venmo – Sox Box](https://mobbin.com/screens/44a7bc6e-d20e-42b6-8621-5e43dd653035): misi sebagai kutipan, kontak per baris berikon.
9. [Places – Curation team](https://mobbin.com/screens/16331ce5-0ef1-44c4-9133-7a67d11da9d8): Mission/Perspective/Approach subjudul serif berurutan.
10. [1Password – Meet the team](https://mobbin.com/sites/sections/5d4a71d0-448c-4337-9fb4-925bde469411): anggota dikelompokkan per tingkat.

Unik / menarik:
11. [basement.studio – The Crew](https://mobbin.com/sites/sections/9fa99a70-f05d-409b-8426-4c48b42c1f8d): daftar per divisi + jumlah orang besar.
12. [Locomotive – tim](https://mobbin.com/sites/sections/22cb319c-0c07-42ff-8281-53ee9406076d): divisi bernomor "01 Design · 8 people", baris nama–jabatan–tahun.
13. [Going – timeline](https://mobbin.com/sites/sections/7d0efe17-5f06-4a2c-a570-ab767ac8934b): kartu tahun di jalur berkelok.
14. [Lightdash – Our story so far](https://mobbin.com/sites/sections/4a6efa26-8500-4346-a229-ba23004bce0f): linimasa per tahun, titik, satu kalimat per peristiwa.
15. [CTRL – The team](https://mobbin.com/sites/sections/3bb36e09-aa3c-451f-bbce-a418e846dd30): nama besar berjalan (marquee).

Modern:
16. [Slash – Our story](https://mobbin.com/sites/sections/2acef3f3-6363-43c3-b1f8-9c457b424f27): linimasa gelap zig-zag dengan foto.
17. [Handshake – Our story](https://mobbin.com/sites/sections/ec153601-7b86-4380-946e-655696b65bbd): tahun menempel di kiri, isi berganti di kanan.
18. [Retool – team](https://mobbin.com/sites/sections/e3aa1768-7660-4f3f-b440-ccca50ef9b25): chip filter per tim + grid foto.
19. [Citizen – Who we are](https://mobbin.com/screens/efab7642-1f50-4b0e-8a38-3ddf277698a8): pengantar, lalu nama + jabatan beraksen + bio.
20. [Pitch – in numbers](https://mobbin.com/sites/sections/23a483c9-bc55-4c1d-8ace-e66477fb9d29): blok berwarna 4 angka.

Saran Claude: Profil = pembuka kalimat besar (1) + angka fakta (4) + Visi/Misi bernomor (2, 6) + Sejarah linimasa (14/17); Struktur =
kelompok Unit bernomor (12) + pengelompokan per tingkat (10), tab per Unit (18) bila Unit banyak. Pemilik: "ikut saranmu" (2026-12-06).

## Ronde 1

Temuan sebelum ronde: Sejarah satu tulisan bebas (linimasa butuh data baru), tanpa kolom slogan, Struktur tanpa foto. Pemilik: "ya ikut
saranmu semua sementara" (2026-12-06), jadi masih sementara sampai prototipe dan tabel konfirmasi.

| No | Keputusan (sementara) |
|---|---|
| Q1 | Pembuka Profil: Visi jadi kalimat besar di bawah judul; visi kosong → judul + alamat saja. Tanpa kolom slogan baru. |
| Q2 | Tiga angka besar font judul (Berdiri, Luas tanah, Luas bangunan); status tanah + alamat baris kecil di bawah; angka kosong disembunyikan, sisa satu → baris biasa. |
| Q3 | Misi berupa daftar → baris bergaris dengan nomor besar "01" kiri + kalimat kanan; misi paragraf → tulisan biasa. |
| Q4 | Sejarah tetap tulisan kolom baca nyaman (seperti detail Kabar). Linimasa "Peristiwa" dicatat sebagai ide sesudah ada bahan sejarah per tahun. |
| Q5 | Lokasi dan kontak tetap di Profil: alamat, Google Maps, WA, email sebagai baris berikon. |
| Q6 | PC 1200: kiri Visi, Sejarah, Misi; kanan angka + lokasi/kontak menempel. HP: Visi → angka → Misi → Sejarah → lokasi. |
| Q7 | Struktur: Unit tingkat 1 "01 · Nama · N orang"; baris jabatan kecil kiri, nama tebal kanan; sub-Unit subjudul tanpa indentasi, tingkat ≥3 dengan jalur induk. |
| Q8 | Tanpa tab per Unit; tambah tab/lompat bila Unit tingkat 1 > 6. |
| Q9 | Struktur PC 1200: Unit tingkat 1 dua kolom urut ke bawah, satu Unit tidak terbelah. |
| Q10 | Kepala pola Kegiatan/Kabar dengan tautan silang "Struktur ›" / "Profil ›"; tautan bawah lama dihapus. |

## Prototipe

- **v1** (`profil-struktur-v1.html`, `?hal=struktur`): ronde 1 apa adanya. Penyesuaian Claude sesudah cek sendiri (360 terang, 430 gelap,
  768 Maghrib, 1440 terang/gelap; `.impeccable/review/profil-struktur-v1/`): h1 cukup "Profil" (judul panjang bersaing dengan kalimat
  Visi), urutan PC kiri Visi → Misi → Sejarah sama dengan HP, garis pemisah Unit dibuang (garis dobel dengan baris terakhir; Unit
  dipisah jarak + nomor), angka fakta rata atas. Data contoh Struktur 7 Unit sampai tingkat 3, nama bergelar panjang.
- Pemilik melihat v1: "udah okee si", lalu bertanya apakah WA perlu di Profil karena sudah ada halaman Kontak. Saran Claude: WA dan email
  hanya di Kontak (Kontak sudah memuat tombol WhatsApp Masjid, alamat, email, peta, formulir); Profil tetap alamat + Google Maps, ditambah
  satu baris "Hubungi pengurus ›" ke Kontak. Pemilik: "oke ikut saranmu" (2026-12-06).
- **v2** (`profil-struktur-v2.html`): baris WA dan email diganti "Hubungi pengurus · WhatsApp, email, atau kirim pesan ›". Dicek 360 terang,
  1440 gelap (`.impeccable/review/profil-struktur-v2/`).
- Pemilik melihat render v2, lalu menyetujui tabel 9 keputusan: "okee boleh lahh" (2026-12-06).

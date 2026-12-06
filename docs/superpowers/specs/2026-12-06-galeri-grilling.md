# Grilling halaman Galeri (arah Atap Sujud)

- **Status:** selesai 2026-12-06, tabel akhir dikonfirmasi pemilik ("yakk lanjutkan wes"), keputusan di baris E23.
  Keputusan akhir nanti hanya di baris E23 `2026-11-30-publik-dasbor-redesain-design.md`; berkas ini riwayat.

## Fakta (dicek 2026-12-06)

- Rute `/gallery` → `pages::galeri` (`resources/views/pages/galeri.blade.php`), masih tampilan lama (`max-w-3xl`, `neutral-*`, kisi 1/2 kolom,
  tautan "‹ Kegiatan" bergaya kembali).
- **Galeri bukan tempat foto**: isinya Kegiatan dan Kabar tampil yang punya **tautan album** (Google Photos / Google Drive, `App\Rules\TautanAlbum`,
  dibuat pengurus dengan akun Google masjid). Satu album = satu tautan keluar (tab baru). Foto di situs hanya **satu gambar** milik Kegiatan
  (sering poster, bisa tegak) atau Kabar (foto, biasanya mendatar); bisa tanpa gambar.
- Urutan `created_at` terbaru dulu (gabungan Kegiatan + Kabar), **dipotong 60 tanpa halaman**. Tanpa tanggal, tanpa jenis, tanpa jumlah foto (jumlah
  foto album tidak diketahui situs).
- Kosong: "Belum ada foto." Deploy uji **tidak punya album** (seeder mengisi `tautan_album` null), jadi jamaah sekarang melihat keadaan kosong.
- Ditaut dari: pintasan Beranda (ikon gambar), kepala Kegiatan "Galeri ›", kepala Kabar "Galeri ›", penutup. Detail Kabar/Kegiatan punya "Buka album foto".
- Pola rumah: kepala Kegiatan/Kabar, lebar PC 1200 sejajar logo, `x-paginasi` pola Donatur, foto rasio asli Kabar, sudut foto 16px.

## Referensi Mobbin (20)

Profesional:
1. [Front – Our culture](https://mobbin.com/sites/sections/7f17ae2b-cd8c-4dbb-9594-4e73b63e3979): foto bersudut, satu kalimat keterangan di bawah tiap foto.
2. [Google Photos – Albums](https://mobbin.com/screens/5cc819d4-8347-4a02-aee9-e3b50f782bae): kisi 2 kolom sampul bersudut + judul + "9 items".
3. [Meetup – Past events](https://mobbin.com/screens/29676321-c5d3-4b39-9983-73043a0a0123): kepala tanggal, sampul, judul, waktu.
4. [Dropbox – Photos](https://mobbin.com/sites/sections/4581b4c9-35c7-485d-9cc1-9955d9095155): foto dikelompokkan per bulan.
5. [Sweatpals – Past experiences](https://mobbin.com/screens/f7e2971c-9b47-41eb-9f51-35b901d1c9c9): sampul tegak bersudut besar, judul + tanggal di bawah.

Rapi:
6. [Apple Photos – Albums](https://mobbin.com/screens/fa1edb47-4986-41b3-936e-b13f3281065d): judul album di atas sampul.
7. [Tinder – Gallery](https://mobbin.com/screens/6e5230da-93b5-4f68-8d5f-ea6b63a9f761): baris gambar kecil + nama + jumlah, bergaris.
8. [Instagram – Archive](https://mobbin.com/screens/9f6bed17-5be8-407d-afe9-2ba7286c7e83): sampul tegak dengan tanggal kecil di pojok.
9. [TIDAL – Masters Albums](https://mobbin.com/sites/sections/df2e9396-b790-4104-b13a-62271f1404ce): judul + kalimat kiri, kisi persegi kanan.
10. [Lovable – remix grid](https://mobbin.com/sites/sections/c0aa7b35-1950-418e-aa77-11a0c882631a): kisi 4 kolom sampul + judul + keterangan, "Show more".

Unik / menarik:
11. [Agentmail – attachments](https://mobbin.com/sites/sections/5c06cb52-195a-497e-b6ca-4eb6d64960d1): foto beragam ukuran berselang catatan kecil.
12. [Plain – favourite moments](https://mobbin.com/sites/sections/6849b42b-fd97-486b-b6a9-df81b07e7480): kisi foto dengan keterangan menempel di foto.
13. [Cosmos – Elements](https://mobbin.com/sites/sections/ed17bf66-0bb5-40c1-93e5-9aba1c746860): masonry rasio asli.
14. [Studio Freight – canvas](https://mobbin.com/sites/sections/e17cb69f-b5cd-4aa4-90ca-82838a400641): kanvas seret berisi banyak sampul.
15. [Riveo – albums](https://mobbin.com/screens/bf5cd5ed-8eae-4f54-8859-9de334bb77d7): baris lebar bersampul samar + judul besar + jumlah.

Modern:
16. [Posh – Past events](https://mobbin.com/screens/b37dff27-0770-49ce-9d99-8a4262080737): poster tegak, tanggal chip, judul di atas gambar.
17. [Retool – team photos](https://mobbin.com/sites/sections/2a1fd586-d8ca-4bbd-b44c-940c43c47ba2): pita foto bertumpuk miring.
18. [Siena Film – gallery](https://mobbin.com/sites/sections/1115875b-e6af-4b8f-b002-d5aa10ec282e): dua baris foto berjalan (marquee).
19. [Grammarly – culture](https://mobbin.com/sites/sections/cdfa80e5-8b23-4275-a4c9-7e147b8cef8e): dua kolom foto besar bersudut.
20. [Cosmos – collection](https://mobbin.com/screens/33829b5e-a8f7-449a-ac4a-0ba2c175fced): judul koleksi + jumlah, kisi 2 kolom tegak.

Saran Claude: kisi sampul (Google Photos 2, Sweatpals 5, Front 1) bertanggal bulan (Meetup 3), sampul tegak seperti poster (Posh 16); pemilik
setuju lewat ronde 1.

## Ronde 1

Pemilik: "ya ikut saranmu semua sementara" (2026-12-06), jadi masih sementara sampai prototipe dan tabel konfirmasi.

| No | Keputusan (sementara) |
|---|---|
| Q1 | Galeri tetap pintu ke album Google Photos/Drive; tanpa unggah atau simpan foto di situs. |
| Q2 | Kisi sampul: HP 2 kolom, tablet 3, PC 4; judul di bawah sampul. |
| Q3 | Sampul dipotong 4:5 tegak, sudut 16px (poster hampir utuh, foto terpotong tengah). |
| Q4 | Album tanpa gambar: kotak sama ukuran, bergaris tipis tanpa latar, ikon foto di tengah, judul di bawah. |
| Q5 | Di bawah sampul: judul (maks 2 baris) + bulan dan tahun kecil dari waktu Kegiatan/Kabar dibuat; tanpa jenis, tanpa jumlah foto. |
| Q6 | Ketuk album = langsung Google Photos di tab baru, ikon panah keluar kecil. |
| Q7 | Batas 60 dihapus; 24 per halaman, pagination pola Donatur/Kabar. |
| Q8 | Kepala "Galeri" + "Kegiatan ›"; kosong "Belum ada album foto. Foto kegiatan masjid akan tampil di sini." + "Lihat kegiatan". |
| Q9 | Tanpa saringan, pencarian, sorotan; kisi rata terbaru dulu. |

## Prototipe

- **v1** (`galeri-v1.html`): ronde 1 apa adanya, 28 album contoh (foto dari render/survei + poster kajian SVG), 24 per halaman. Penyesuaian Claude
  sesudah cek sendiri (360 terang, 430 gelap, 768 gelap, 1440 terang, tiga album, kosong; `.impeccable/review/galeri-v1/`): ikon panah keluar dipindah
  ke sebelah bulan (di HP ikon di samping judul memakan lebar dan memotong kata), judul HP sampai 3 baris (PC 2 baris), tanpa pemenggalan di tengah kata.
- Pemilik melihat v1: "yakk boleh sii", lalu bertanya soal album Google Photos. Jawaban Claude: tautan Google Photos dan Google Drive sudah sama-sama
  diterima dan tampil sama (tanpa label sumber, cukup ikon panah keluar); isi album Google Photos tidak bisa diambil situs sejak 31 Maret 2025
  (Library API: scope `photoslibrary.readonly`/`sharing` dihapus, album bersama 403, hanya media buatan aplikasi sendiri;
  https://developers.google.com/photos/support/updates); folder Drive publik bisa dibaca dengan kunci API (sumber pihak ketiga, belum diuji), dicatat
  sebagai ide tahap lain. Pemilik: "oke ikut saranmu" (2026-12-06).
- Tabel 9 keputusan disetujui: "yakk lanjutkan wes" (2026-12-06).

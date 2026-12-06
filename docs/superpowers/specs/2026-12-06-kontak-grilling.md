# Grilling halaman Kontak (arah Atap Sujud)

- **Status:** selesai 2026-12-06, tabel akhir dikonfirmasi pemilik ("ya gas lanjut"), keputusan di baris E24. Keputusan akhir hanya di baris E24 `2026-11-30-publik-dasbor-redesain-design.md`;
  berkas ini riwayat. Form publik: **review keamanan wajib** sebelum merge.

## Fakta (dicek 2026-12-06)

- Rute `/contact` → `pages::kontak` (`resources/views/pages/kontak.blade.php`), masih tampilan lama (`max-w-3xl`, `neutral-*`, judul bagian
  berikon lengkung).
- Urutan sekarang: kepala "Kontak" + kalimat → **Kirim Pesan** (form) → **Kontak dan Lokasi** (tombol "WhatsApp Masjid", lalu daftar Alamat,
  Email, Peta "Buka di Google Maps"). Bagian kedua hilang bila semua data kosong.
- Form: Nama, "WhatsApp atau email" (satu kolom teks), Pesan (maks 2.000, keterangan "Maksimal 2.000 karakter."). Jamaah masuk dengan data diri
  lengkap: Nama dan kontak diganti satu kotak "Dikirim atas nama … · no WA" + "Ubah di Akun". Jebakan bot `situs`, batas 3 pesan/10 menit per IP
  (hash) dan 200/jam total, galat per kolom + ringkasan bila ≥2 galat, status "Pesan terkirim. Pengurus akan menghubungi Anda.", tautan
  Kebijakan Privasi, catatan "Pesan dihapus otomatis sesudah 1 tahun." (`App\Support\Kontak`).
- Pesan masuk hanya tersimpan di panel (`PesanKontakResource`, daftar + lihat); **tidak ada pemberitahuan** ke pengurus (email/WA).
- Data dari `ProfilMasjid`: alamat, `tautan_peta`, `no_wa` (→ wa.me), email. **Tidak ada** kolom foto masjid, jam pelayanan, atau telepon
  terpisah.
- Profil E22 menaut ke sini ("Hubungi pengurus · WhatsApp, email, atau kirim pesan ›"); WA dan email sengaja hanya di Kontak.
- Pola rumah: kepala Kegiatan/Kabar, lebar PC 1200 sejajar logo, `kolom-isian`, tombol grafit bersudut atap, Profil PC dua kolom dengan kolom
  kanan menempel.

## Referensi Mobbin (20)

Profesional:
1. [metic. – Say hello](https://mobbin.com/sites/sections/8d5b87d4-86e4-4ed0-bb99-219b5a3f0d1c): judul besar + janji balas, form kiri, daftar
   email/telepon/alamat bergaris di kanan.
2. [Maxima Therapy](https://mobbin.com/sites/sections/939927f7-47b9-47b3-ad9f-0a2945a3927d): kalimat hangat + email, telepon, jam layanan di
   kiri; form di kanan.
3. [Fiasco](https://mobbin.com/sites/sections/95a27e82-73ff-4704-b843-682d1281753b): kontak per keperluan (foto + nama + email), form di kartu.
4. [Oportun – Get help](https://mobbin.com/screens/2256dcb9-91b7-4f5a-b840-f188ff4f9ed1): per saluran (Online, Email, Telepon) + jam, bergaris.
5. [Wealthfront – Contact us](https://mobbin.com/screens/a594f78d-7372-4a76-8401-a53d1d6ca101): jam layanan + tiga tombol Chat/Call/Email.

Rapi:
6. [Gusto – Send us a message](https://mobbin.com/screens/9ebae3c3-ddff-480d-b8ae-177bd1948a47): dua kolom saja + "1987 characters left".
7. [Dave – Ask us directly](https://mobbin.com/screens/d52dcdef-32fc-4908-a7d6-df2c14646aaa): "Usually responds in ~24 hours" di atas form dan
   di bawah tombol.
8. [Rains – Contact](https://mobbin.com/sites/sections/82ce6566-c33e-4b16-8750-670aa04be011): jam layanan di atas, form garis bawah di tengah.
9. [Savor](https://mobbin.com/sites/sections/ae1f5fe6-9420-45e4-b097-64ae2aa8c06e): label kecil CONTACT/ADDRESS kiri, kalimat privasi di atas
   tombol.
10. [adidas – Here to help](https://mobbin.com/screens/33a55a41-e044-48ab-89d9-bd9247599587): baris ikon + label + tautan bergaris, jam di bawah
    nomor.

Unik / menarik:
11. [Homerun – Address](https://mobbin.com/sites/sections/b963530a-ad6d-4929-8cd0-09dc4d7a744f): alamat besar di kartu gelap + foto gedung +
    tombol Google Maps.
12. [Venice](https://mobbin.com/sites/sections/dffe6fe0-52e8-410b-8df7-2da37de2fe9d): "In person / Online" dua kolom + foto bangunan lebar.
13. [Eventbrite – San Francisco](https://mobbin.com/sites/sections/98f93885-4b0b-42cb-87c8-d3da222f5ea2): foto penuh + alamat besar + "Get
    Directions".
14. [YLLW – CONTACT](https://mobbin.com/sites/sections/a45b58fa-4ac0-49f8-957e-47be93d4f4e1): judul tipografi raksasa, form rapi di bawah.
15. [Büro](https://mobbin.com/sites/sections/ce206186-f0b6-45e1-862f-a1bcbcfc5c0c): koordinat GPS di bawah alamat.

Modern:
16. [Navan – Support](https://mobbin.com/screens/814b4877-899a-452a-86cb-3ad0920d74ea): tiga kartu saluran besar (ikon, nama, keterangan).
17. [Waymo – Get help](https://mobbin.com/screens/5b5e8ae4-99b0-495b-a326-f531017821ea): saluran dengan keterangan kapan dipakai ("For simple
    questions", "responses in 24 hours").
18. [InPost – Need a helping hand](https://mobbin.com/screens/359990bc-1519-4f85-a784-2c5a1a32edb9): nomor besar + jam + dua tombol di bawah.
19. [TravelPerk – office](https://mobbin.com/sites/sections/53aad5c2-e6d0-4106-b75d-8d522fe0b3b0): foto kantor + alamat + "Directions to the
    office".
20. [Upwork – Our offices](https://mobbin.com/sites/sections/6579e166-e646-46d2-8745-554a7096c506): peta statis kiri + alamat kanan.

Saran Claude: WhatsApp jadi jalan utama dengan keterangan kapan dipakai (Waymo 17, Wealthfront 5), form sebagai jalan kedua yang rapi (Gusto 6,
metic. 1), alamat besar + "Petunjuk arah" (Homerun 11, TravelPerk 19) tanpa peta tertanam.

## Ronde 1

Pemilik: "ya ikut saranmu semua sementara" (2026-12-06), jadi masih sementara sampai prototipe dan tabel konfirmasi.

| No | Keputusan (sementara) |
|---|---|
| Q1 | WhatsApp jalan utama di atas dengan keterangan kapan dipakai; form jalan kedua (tanpa WA atau pesan panjang). |
| Q2 | Lokasi: alamat besar + tombol "Petunjuk arah" ke Google Maps; tanpa peta tertanam, tanpa kolom foto masjid baru. |
| Q3 | Form tetap 3 isian (Nama, WhatsApp atau email, Pesan), tanpa pilihan Keperluan; "Maksimal 2.000 karakter" diganti hitungan sisa karakter. |
| Q4 | Tanpa janji waktu balas dan tanpa jam pelayanan; kalimat "Pengurus membalas lewat WhatsApp atau email yang Anda tulis." |
| Q5 | Pemberitahuan pesan masuk ke pengurus = temuan untuk tahap terpisah, di luar E24. |

## Ronde 2

Pemilik: "yaa aku ikut saranmu" (2026-12-06), sementara sampai prototipe dan tabel konfirmasi.

| No | Keputusan (sementara) |
|---|---|
| Q6 | Kepala pola Kabar/Profil: "Kontak" + "Profil ›" + kalimat "Hubungi pengurus Masjid Bukit Palma." |
| Q7 | HP: WhatsApp → Email → Lokasi → form berjudul "Atau kirim pesan lewat situs". |
| Q8 | PC ≥1080px: lebar 1200 sejajar logo, kiri saluran (WA, Email, Lokasi) menempel saat gulir, kanan form. |
| Q9 | Tombol grafit "Chat WhatsApp pengurus" + "Paling cepat untuk pertanyaan singkat" + nomor tertulis; Email satu baris bergaris. |
| Q10 | Sesudah terkirim: form diganti panel "Pesan terkirim. …" + tombol "Tulis pesan lain". |
| Q11 | Satu kalimat kecil di atas tombol Kirim: "Pesan disimpan 1 tahun lalu dihapus otomatis. Kebijakan Privasi". |
| Q12 | Tiap blok hilang sendiri bila datanya kosong; tanpa data saluran = kepala + form satu kolom. |

## Prototipe v1

`.impeccable/mocks/decision/kontak-v1.html` (2026-12-06). Dicek sendiri di 360/430/768/1440, terang, gelap, Maghrib, galat, terkirim, jamaah masuk,
tanpa data. Perbaikan sebelum ditunjukkan: tombol WA tanpa ikon keluar (360: label tidak patah), email tanpa panah dan boleh patah sesudah "@",
tombol "Tulis pesan lain" tanpa latar bawaan peramban, kepala tetap selebar 1200 saat tanpa data. Isian memakai garis tepi baru ≥3:1
(`#857f75` / `#6b6e7c`), karena `garis` hanya ±1,3:1 terhadap lantai.

## Prototipe v2

Pemilik tentang v1: "agak kurang rapi sihh, untuk WA ini jangan WA pengurus, WA masjid sih", minta skill `modern-web-guidance` dan `unslop`.
`.impeccable/mocks/decision/kontak-v2.html` (mode poles unslop, palet dan huruf Atap Sujud tetap):
- Satu kartu **WhatsApp Masjid** (warna pita Sedekah Beranda, sudut 16px): judul berikon, nomor besar, "Paling cepat untuk pertanyaan singkat.",
  tombol "Chat di WhatsApp".
- **Email dan Alamat** satu susunan baris (ikon | label kecil, isi tebal, tindakan); alamat tidak lagi besar (mengubah Q2), "Petunjuk arah"
  tautan emas di bawah alamat.
- Kalimat kepala dihapus (mengubah Q6, berulang dengan kartu dan pembuka form). Pembuka form "Untuk pesan panjang atau bila tidak memakai
  WhatsApp."; bantuan kolom kontak "Pengurus membalas ke nomor atau email ini."
- Form: `required`, `autocorrect="off" autocapitalize="none" spellcheck="false"` pada kolom kontak, `textarea` `field-sizing: content`
  5–14 baris (tanpa dukungan = tinggi tetap), jarak label 8 / antargrup 24.

## Tabel akhir

Pemilik tentang v2: "okee udah cukup baik sih"; tabel 14 baris dikonfirmasi "ya gas lanjut" (2026-12-06). Isinya disalin ke baris E24 (no. 1–14).

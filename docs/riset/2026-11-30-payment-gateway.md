# Riset payment gateway sebagai cadangan QRIS dinamis dan Virtual Account BSI

Tanggal riset dan tanggal akses semua sumber: **2026-11-30**.

Tujuan: memilih gateway cadangan bila API SNAP BSI langsung belum tersedia, untuk (1) QRIS dinamis (QR per transaksi, nominal pas, kedaluwarsa sekitar 15 menit, notifikasi lunas) dan (2) Virtual Account BSI (nomor per transaksi, nominal pas, kedaluwarsa sekitar 24 jam). Masjid menanggung semua biaya (donatur membayar nominal pas). Dana harus masuk ke rekening BSI masjid.

> **Harga dan aturan berubah.** Semua tarif di bawah dibaca pada 2026-11-30. Beberapa halaman harga baru berubah per 1 Oktober dan 1 November 2026. Tanyakan tarif tertulis ke gateway sebelum mendaftar.
>
> **Penanda.** "belum terkonfirmasi" berarti tidak ada sumber primer yang bisa dibaca. Penyebab paling sering: situs memblokir akses otomatis (HTTP 403), halaman tidak memuat angkanya, atau hanya ada cuplikan hasil pencarian. Tanda "(cuplikan)" berarti isinya hanya terbaca lewat ringkasan hasil pencarian dari domain resmi, bukan dari halaman yang dibuka penuh.

## 1. Ringkasan dan rekomendasi

Temuan utama:

1. **Urusan badan hukum menentukan hampir semuanya.** Semua gateway yang halamannya terbaca meminta KTP pengurus. Untuk yayasan umumnya diminta akta, SK Kemenkumham, dan NPWP. Bank penerima harus atas nama entitas. Akun perorangan ada di Midtrans, DOKU, iPaymu, Faspay, tetapi rekening pencairannya atas nama pribadi, bukan rekening masjid. Itu risiko tata kelola untuk dana infaq.
2. **Tidak ada gateway yang terbukti memberi MDR QRIS 0% untuk donasi ke masjid.** BI menetapkan MDR 0% untuk "donasi sosial (nirlaba)" di kategori P2G, tetapi tidak menyebut tempat ibadah atau zakat. Semua halaman harga gateway yang terbaca tetap memasang QRIS 0,7%. Ini harus ditanyakan tertulis (bagian 5).
3. **Batas QRIS Rp10 juta per transaksi** adalah aturan BI (PADG 24/1/PADG/2022). Dua gateway melampaui atau kurang dari angka itu di dokumennya: Tripay membatasi QRIS Rp5 juta (tidak cukup), Xendit mencantumkan Rp20 juta (BI tetap Rp10 juta).
4. **Kedaluwarsa VA BSI tidak sama.** Hanya Midtrans (default 24 jam, bisa sampai 180 hari) dan Xendit (default 48 jam, bisa diatur) memenuhi kebutuhan 24 jam. iPaymu membatasi VA BSI maksimal 3 jam dan Tripay 60 sampai 180 menit.
5. **Midtrans menulis bahwa VA BSI hanya bisa dibayar lewat aplikasi BYOND by BSI.** Donatur dari bank lain lewat transfer antarbank mungkin tidak bisa. Ini perlu dikonfirmasi ke Midtrans.

**Shortlist (urutan):**

| # | Gateway | Alasan utama | Peringatan utama |
|---|---|---|---|
| 1 | **Midtrans** | QRIS dinamis (acquirer GoPay) dengan kedaluwarsa default 15 menit; VA BSI resmi dengan kedaluwarsa 24 jam default; SDK PHP resmi; sandbox otomatis; harga publik jelas (QRIS 0,7%, VA Rp4.000, tanpa biaya setup atau bulanan); daftar dokumen publik, termasuk paket "Individu" dan "Badan Usaha (PT, CV, yayasan)" | VA BSI hanya via BYOND by BSI; waktu settlement dan bank tujuan BSI belum terkonfirmasi; program nirlaba 0% hanya tercatat tahun 2021 |
| 2 | **Xendit** | VA BSI resmi (`BSI_VIRTUAL_ACCOUNT`), kedaluwarsa default 48 jam, SDK PHP resmi, verifikasi webhook sederhana (token), tanpa biaya penarikan (cuplikan); yayasan didukung menurut pusat bantuan (cuplikan) | Akun perorangan hanya sub-akun; harga dan dokumen yayasan hanya terbaca lewat cuplikan karena situs memblokir akses; batas QRIS di dokumen Rp20 juta (BI Rp10 juta); settlement QRIS T+2 |
| 3 | **DOKU** | VA BSI dan QRIS dinamis terdokumentasi; QRIS settlement T+1 dan bisa dipecah ke beberapa rekening; kategori Yayasan dan "Charity" disebut eksplisit di dokumen onboarding | QRIS mensyaratkan akun Corporate; kategori Charity butuh surat izin PUB Kemensos; integrasi SNAP (tanda tangan HMAC-SHA512, token B2B) lebih berat; SDK PHP resmi belum terkonfirmasi |

Catatan: **iPaymu** paling murah dan paling longgar untuk perorangan, tetapi kedaluwarsa VA BSI maksimal 3 jam dan QRIS tetap 5 menit (tidak bisa diatur), jadi tidak memenuhi kebutuhan 15 menit dan 24 jam. Cocok hanya bila pemilik rela menyesuaikan aturan kedaluwarsa. **Tripay, Duitku, Faspay** tidak masuk shortlist karena alasan di bagian 3.

**Rekomendasi tindakan:** mulai dari Midtrans (dokumentasi paling terbuka dan paling pas dengan kebutuhan), Xendit sebagai pembanding. Sebelum mendaftar, putuskan dulu badan hukumnya (yayasan atau perorangan) dan kirim daftar pertanyaan di bagian 5. Sambil menunggu, tidak ada kode yang perlu ditulis khusus gateway: antarmuka internal "buat QRIS" dan "buat VA" cukup satu pola, karena Midtrans dan Xendit sama-sama REST plus webhook.

## 2. Aturan BI yang berlaku untuk semua gateway

| Hal | Isi | Sumber (akses 2026-11-30) |
|---|---|---|
| Batas nominal QRIS | "paling banyak sebesar Rp10.000.000,00 (sepuluh juta Rupiah) per transaksi", berlaku sejak 1 Maret 2022. Penerbit (aplikasi pembayar) boleh membuat batas harian atau bulanan sendiri, jadi donatur bisa ditolak di aplikasinya meski di bawah Rp10 juta. | [BI, PADG 24/1/PADG/2022](https://www.bi.go.id/id/publikasi/peraturan/Pages/PADG_240122.aspx); [BI, halaman QRIS](https://www.bi.go.id/id/fungsi-utama/sistem-pembayaran/ritel/kanal-layanan/QRIS/default.aspx) |
| MDR 0% (kategori khusus) | BI mencantumkan 0% untuk BLU, PSO, G2P (bansos) dan P2G, yang ditulis: "People to Government (P2G) antara lain pajak, paspor, dan donasi sosial (nirlaba)". Kata "ibadah" dan "zakat" **tidak ada** di halaman itu. Berlaku efektif 1 Oktober 2026 menurut Siaran Pers BI No. 28/159/DKom tanggal 17 Agustus 2026. | [BI, MDR QRIS](https://www.bi.go.id/id/publikasi/ruang-media/cerita-bi/Pages/mdr-QRIS.aspx); [BI, Siaran Pers 28/159/DKom](https://www.bi.go.id/id/publikasi/ruang-media/news-release/Pages/sp_2815926.aspx) |
| MDR reguler | UMI: 0% sampai Rp500.000, 0,3% di atasnya. UKE/UME/UBE: 0% sampai Rp100.000, 0,7% di atasnya. Pendidikan: 0% sampai Rp100.000, 0,6% di atasnya. SPBU 0,4% di atasnya. Halaman tidak menjelaskan apakah tarif berlaku untuk seluruh nominal atau selisihnya. | [BI, MDR QRIS](https://www.bi.go.id/id/publikasi/ruang-media/cerita-bi/Pages/mdr-QRIS.aspx) |
| Siapa menanggung MDR | Dibebankan ke merchant, bukan konsumen. | [BI, MDR QRIS](https://www.bi.go.id/id/publikasi/ruang-media/cerita-bi/Pages/mdr-QRIS.aspx) |
| Apakah masjid masuk "donasi sosial (nirlaba)" | **belum terkonfirmasi.** Dasar hukum (nomor PADG) untuk baris P2G tidak dicantumkan di halaman BI. Artikel Bisnis.com 2023 (sekunder, berbayar, tidak dibuka) dilaporkan menyebut "termasuk tempat ibadah"; Republika 2019 melaporkan sebaliknya. Tidak ada yang primer untuk 2026. | Hasil pencarian: [Bisnis.com 2023-07-27](https://finansial.bisnis.com/read/20230727/90/1678934/catat-tidak-semua-transaksi-qris-di-bawah-rp100000-gratis); [Republika 2019](https://ekonomi.republika.co.id/berita/pz02gz383/bersedekah-nontunai-dengan-qris) |

Dampak praktis: kategori MDR ditetapkan lewat kode kategori merchant (MCC) yang didaftarkan ke gateway. Merchant yang terdaftar sebagai "yayasan/donasi" mungkin dapat 0%, yang terdaftar umum dikenai 0,7%. Ini harus ditanyakan ke gateway, bukan diasumsikan.

Contoh biaya bila 0,7%: donasi Rp500.000 kena Rp3.500; donasi Rp10.000.000 kena Rp70.000. VA flat Rp4.000 per transaksi (belum PPN, kecuali dinyatakan lain).

Catatan terpisah (bukan syarat gateway, tetapi sering ditanyakan gateway): pengumpulan uang dari publik lewat situs memerlukan izin PUB. Sumber sekunder menyebut Permensos terkait, tetapi dua sumber berbeda tahun (8/2021 dan 8/2024). Verifikasi nomor yang benar dan apakah penggalangan untuk pembangunan masjid termasuk, ke Kemensos atau Dinas Sosial setempat. Sumber: [kodenirlaba.org](https://kodenirlaba.org/panduan/donasi-online-yayasan/) dan [Hukumonline](https://www.hukumonline.com/klinik/a/apakah-donasi-harus-ada-izin-lt5e671df6a0221) (akses 2026-11-30, sekunder).

## 3. Tabel perbandingan

Singkatan: DQ = QRIS dinamis, BVA = VA BSI, "-" = tidak ada informasi, "bt" = belum terkonfirmasi. Semua kolom bersumber dari bagian per-gateway di bawah.

| | Midtrans | Xendit | DOKU | iPaymu | Tripay | Duitku | Faspay |
|---|---|---|---|---|---|---|---|
| QRIS dinamis | Ya (acquirer GoPay atau ShopeePay) | Ya (`type: DYNAMIC`) | Ya (SNAP MPM dan checkout) | Ya (`qris`/`mpm`) | Ya (QRISC/QRIS2) | bt | Ya (SNAP; LinkAja, ShopeePay, CIMB) |
| Kedaluwarsa QRIS | Default 15 menit (20 detik sampai 7 hari) | Default 48 jam (DANA), bisa diatur `expires_at` | Default 30 hari, bisa diatur | Tetap 5 menit, tidak bisa diatur | 10 sampai 1.440 menit | bt | Wajib diisi `validityPeriod` |
| Batas QRIS per transaksi | tidak disebut | Rp1,5 ribu sampai Rp20 juta (dokumen berbeda: Rp10 juta) | tidak disebut | tidak disebut | **Rp1.000 sampai Rp5 juta** | bt | tidak disebut |
| VA BSI | Ya (`bsi_va`) | Ya (`BSI_VIRTUAL_ACCOUNT`) | Ya (`VIRTUAL_ACCOUNT_BSI`) | Ya (`bsi`) | Ya (`BSIVA`) | Ya (cuplikan) | Ya (blog); tidak ada di dokumen SNAP |
| Kedaluwarsa VA BSI | Default 24 jam, 20 detik sampai 180 hari | Default 48 jam, bisa diatur | Ada `expiredDate`, aturan rinci bt | **Maks 3 jam** | **60 sampai 180 menit** | bt | bt |
| QRIS (biaya) | 0,7% | 0,7% (cuplikan, sudah termasuk PPN) | 0,7% di atas Rp100.000; 0% sampai Rp100.000 + Rp1.000 per transaksi mulai 2026-11-01 | 0,7% (H+2) atau 0,7% + 1,8% (H+0) di atas Rp100.000 | Rp750 + 0,7% | 0,7% (cuplikan) | bt |
| VA (biaya) | Rp4.000 (BSI tercantum) | Rp4.000 (BSI tercantum, cuplikan) | Rp4.000 (BSI hanya sebagai gambar) | Rp3.500 (BSI, H+2) | Rp4.250 (BSI) | bt untuk BSI | bt |
| Biaya setup atau bulanan | Tidak ada | Tidak ada (cuplikan) | Tidak ada | Tidak ada | bt | Tidak ada (cuplikan) | Tidak ada setup |
| Biaya penarikan/pencairan | Transfer bank Rp5.000 (payout); biaya transfer bila bank tujuan beda | Tidak ada biaya penarikan (cuplikan) | bt | BI Fast Rp3.000; transfer online Rp7.500 | bt | bt | bt |
| Settlement | Tarik tiap hari kerja, setelah 3 hari kerja settled | QRIS T+2; VA BSI "instan" | QRIS T+1; VA bank lain T+1 (BSI tidak tercantum) | VA BSI H+2; QRIS H+2 atau H+0 berbiaya | bt | bt | QRIS D+2; VA BSI D+3 |
| Bisa ke rekening BSI | bt | bt | bt | bt | bt | bt | bt |
| Perorangan | Ya (KTP, paket Starter) | Hanya sub-akun | Ya (akun Personal), tetapi QRIS butuh akun Corporate | Ya | Ya (promosi) | bt | Ya (FAQ) |
| Yayasan | Ya (daftar dokumen "Badan Usaha: PT, CV, yayasan") | Ya (cuplikan) | Ya (kategori "Foundation"; Charity butuh PUB) | Ya (FAQ resmi) | bt | Ya (daftar entitas, cuplikan) | bt |
| Webhook | `signature_key` = SHA512 | Header `x-callback-token` | `X-SIGNATURE` HMAC-SHA512 (SNAP) | Callback; algoritma bt | `X-Callback-Signature` HMAC-SHA256 | MD5 (cuplikan) | RSA SHA256 (SNAP) |
| Cek status | Ya (GET Status) | bt | Ya (query endpoint) | bt | bt | bt | Ya (query endpoint) |
| SDK PHP resmi | Ya | Ya | bt (hanya paket komunitas) | Ya (paket Packagist) | bt | Contoh implementasi | bt |
| Sandbox | Ya (otomatis) | bt | Ya | Ya | bt | bt | Ya (URL di dokumen) |

## 4. Per gateway

### 4.1 Midtrans

- **QRIS dinamis:** Core API `payment_type: qris`, `acquirer` bernilai `gopay` atau `airpay shopee` (default `gopay`); respons memuat URL gambar QR per transaksi. Kedaluwarsa default 15 menit, minimum 20 detik, maksimum 7 hari. Sumber: [Midtrans, referensi QRIS](https://docs.midtrans.com/reference/qris), [referensi GoPay](https://docs.midtrans.com/reference/gopay) (akses 2026-11-30; detail 15 menit dari ringkasan hasil pencarian atas halaman referensi GoPay).
- **VA BSI:** Ada halaman resmi. Dibuat lewat Snap dengan `enabled_payments: ["bsi_va"]` dan opsi `bsi_va` (misalnya `va_number` kustom). VA jenis closed amount aktif default; open amount harus diaktifkan lewat support. Kedaluwarsa default 24 jam, minimum 20 detik, maksimum 180 hari. **Hanya bisa dibayar lewat aplikasi BYOND by BSI.** Halaman tidak menyebut batas nominal. Halaman itu menyebut "Danamon VA" di bagian operasi API, kemungkinan salah salin. Sumber: [Midtrans, BSI Virtual Account](https://docs.midtrans.com/reference/bsi-virtual-account) (akses 2026-11-30).
- **Biaya:** QRIS 0,7%; VA semua bank termasuk BSI Rp4.000 per transaksi; tidak ada biaya setup atau langganan; payout ke rekening bank Rp5.000. Biaya belum termasuk PPN kecuali QRIS, GoPay, ShopeePay. Sumber: [Midtrans, harga](https://midtrans.com/pricing) (akses 2026-11-30).
- **MDR 0% donasi:** tidak ada di halaman harga. Program "Melangkah Bersama" (diumumkan 2021-04-13, pendaftaran 12 April sampai 31 Juli 2021) memberi 0% untuk donasi via GoPay dan QRIS bagi organisasi nirlaba, "secara permanen" menurut berita. Pendaftarannya sudah ditutup, **belum terkonfirmasi** apakah masih berlaku untuk merchant baru. Sumber (sekunder): [SWA](https://swa.co.id/swa/trends/midtrans-beri-keringanan-biaya-transaksi-hingga-0-untuk-organisasi-nirlaba) (akses 2026-11-30). Program 2020 yang lain sudah berakhir: [Midtrans zero fee program](https://stg.midtrans.com/campaign/zero-fee-program).
- **KYB:** Paket Individu (Starter: bank transfer, GoPay, QRIS): KTP. Dengan kartu: tambah NPWP. Badan Usaha (PT, CV, yayasan, dll.): KTP direktur, NPWP, akta pendirian, akta perubahan, SK Menkumham. Halaman menyatakan dokumen yang sama berlaku untuk dua paket, dan meminta konfirmasi per entitas. NIB tidak tercantum. Sumber: [Midtrans Passport](https://midtrans.com/id/passport) (akses 2026-11-30).
- **Settlement:** Payout ke rekening yang diset di Billing, harus sesuai perjanjian (PKS). Penarikan boleh tiap hari kerja; transaksi harus berstatus settled 3 hari kerja dulu. Biaya "Bank Transfer Fee" berlaku bila rekening beda bank dengan Midtrans. Daftar bank dan apakah BSI diterima: **belum terkonfirmasi** (halaman tidak mencantumkan). Tidak ada angka T+n per metode di sumber yang terbaca. Sumber: [Midtrans, receive your fund](https://docs.midtrans.com/docs/receive-your-fund), [when can I withdraw](https://docs.midtrans.com/docs/when-can-i-withdraw-my-transaction-funds-from-midtrans) (akses 2026-11-30).
- **Webhook dan status:** `signature_key` = `SHA512(order_id + status_code + gross_amount + ServerKey)`; endpoint harus membalas 2xx; coba ulang sampai 5 kali (sekitar 2, 10, 30, 90, 210 menit); GET Status API untuk verifikasi, notifikasi settlement biasanya dalam 20 detik. Sumber: [Midtrans, notifikasi HTTP](https://docs.midtrans.com/docs/https-notification-webhooks) (akses 2026-11-30).
- **SDK:** `midtrans/midtrans-php` resmi (Composer), versi terakhir di Packagist 2.6.2 (2025-03-18), mendukung Snap-BI. Sumber: [Packagist](https://packagist.org/packages/midtrans/midtrans-php), [GitHub](https://github.com/Midtrans/midtrans-php) (akses 2026-11-30, dari ringkasan hasil pencarian). Cocok untuk Laravel tanpa Node di server.
- **Sandbox:** dibuat otomatis saat mendaftar, gratis. Sumber: [Midtrans, akun](https://docs.midtrans.com/docs/midtrans-account) (akses 2026-11-30).

### 4.2 Xendit

Catatan: situs harga dan pusat bantuan Xendit mengembalikan 403 pada akses otomatis, jadi banyak angka di bawah hanya terbaca lewat cuplikan hasil pencarian. Baca ulang sebelum memutuskan.

- **QRIS dinamis:** `POST https://api.xendit.co/qr_codes` dengan `type` DYNAMIC atau STATIC. Kedaluwarsa default 48 jam, bisa diatur dengan `expires_at` (satu dokumen menyebut default 48 jam hanya untuk acquirer DANA). Batas nominal: dokumen "Rules and Limitation" mencantumkan Rp10 juta, halaman QRIS di dokumen baru mencantumkan Rp1 sampai Rp20 juta; Rp20 juta melampaui batas BI Rp10 juta, jadi tetap berpegang pada Rp10 juta. Sumber: [Xendit, rules and limitation](https://docs.xendit.co/qr-codes/rules-and-limitation), [Xendit, API QR codes](https://docs.xendit.co/api-reference/qr-codes/), [Help Center](https://help.xendit.co/hc/en-us/articles/10877074706073-Does-QR-Code-have-expiry-time) (akses 2026-11-30; cuplikan).
- **VA BSI:** Channel `BSI_VIRTUAL_ACCOUNT`, model aggregator, kode merchant 9347 dan 9655, pembayaran lewat BSI mobile banking, internet banking, ATM, dan cabang. Kedaluwarsa default 48 jam dan bisa diatur; nominal Rp1 sampai Rp50 miliar; konfirmasi pembayaran instan, settlement instan menurut halaman. Apakah masjid harus punya rekening BSI sendiri di sisi bank: **belum terkonfirmasi** (cuplikan menyebut perlu untuk model tertentu; halaman penuh tidak menyebut). Sumber: [Xendit, BSI Virtual Account](https://docs.xendit.co/docs/bsi-virtual-account) (akses 2026-11-30).
- **Biaya (cuplikan, pusat bantuan dan halaman harga):** QRIS 0,70% (disebut sudah termasuk PPN); VA grup aggregator (Mandiri, BNI, BRI, Permata, BSI, BSS, BJB, CIMB) Rp4.000; tanpa biaya registrasi, langganan, pemeliharaan, penghentian, dan penarikan; harga tidak termasuk PPN kecuali QRIS dan ShopeePay. Satu sumber sekunder menyebut ada tambahan Rp4.000 untuk daftar harga internasional; tidak bisa dikonfirmasi. Sumber: [Xendit, pricing](https://xendit.co/en-id/pricing/), [Help Center, pricing](https://help.xendit.co/hc/en-us/articles/360039086452-What-are-the-pricing-for-Xendit-products) (akses 2026-11-30; cuplikan, **belum terkonfirmasi** dari halaman penuh).
- **MDR 0% donasi:** tidak ditemukan program nirlaba atau tarif donasi khusus. **belum terkonfirmasi**.
- **KYB:** Pusat bantuan menyebut yayasan didukung dengan KTP dan NPWP pemilik atau direktur (cuplikan). Daftar dokumen resmi ada di tabel Airtable yang tidak terbaca. Dokumen umum menyebut SK Menkumham dapat diganti surat tanda daftar perseorangan; dokumen yang nama hukumnya harus sama dengan nama di Xendit dan belum kedaluwarsa. **Perorangan dan perseroan perorangan hanya boleh sebagai sub-akun.** Sumber: [Xendit, dokumen bisnis Indonesia](https://docs.xendit.co/docs/indonesia-business-documents.md), [Help Center, yayasan](https://help.xendit.co/hc/en-us/articles/4407822338317-Can-Xendit-support-a-Foundation-or-other-Non-Profit-Organizations) (akses 2026-11-30; cuplikan).
- **Settlement:** QRIS T+2 hari kerja. Bank tujuan, termasuk BSI: **belum terkonfirmasi** (tabel cakupan payout tidak terbaca, BSI tidak disebut di bagian teks). Sumber: [Xendit, settlement QRIS](https://docs.xendit.co/qr-codes/settlements/), [payout coverage Indonesia](https://docs.xendit.co/docs/payout-coverage-indonesia) (akses 2026-11-30).
- **Webhook:** header `x-callback-token` dibandingkan dengan token di dashboard (bukan HMAC isi pesan; sumber sekunder menyebut hanya Bill Payments yang bertanda tangan). Daftar IP diminta ke CS. Sumber: [Xendit, integration security](https://docs.xendit.co/docs/integration-security) (akses 2026-11-30). Endpoint cek status: **belum terkonfirmasi**.
- **SDK:** `xendit/xendit-php` resmi (README: versi 7.0.0, PHP 7.4+, Composer, mendukung VA; README tidak menyebut QR). Sumber: [GitHub](https://github.com/xendit/xendit-php) (akses 2026-11-30). Cukup REST biasa untuk QRIS bila SDK tidak mencakup.
- **Sandbox:** **belum terkonfirmasi** dari halaman yang terbaca.

### 4.3 DOKU

- **QRIS dinamis:** Satu QR per transaksi, nominal dan nomor invoice bisa tertanam; aktivasi QRIS di dashboard mengaktifkan QRIS dinamis dan statis; dipakai lewat Payment Link, Checkout, atau Direct API. **Syarat: akun Corporate, KTP (individu) atau NPWP (korporat) terverifikasi, Brand Short Name, MCC.** Aktivasi 1 sampai 2 hari kerja. SNAP: `POST /snap-adapter/b2b/v1.0/qr/qr-mpm-generate`; `validityPeriod` opsional, default 30 hari; cek status `qr-mpm-query`; sandbox `https://api-sandbox.doku.com` dan simulator QRIS. Dokumen halaman generate tidak menjelaskan notifikasi QRIS. Sumber: [DOKU, QRIS](https://docs.doku.com/accept-payments/no-integration-products/qris), [DOKU, panduan SNAP QRIS](https://developers.doku.com/accept-payment/direct-api/snap/integration-guide/qris) (akses 2026-11-30).
- **VA BSI:** Terdaftar di daftar metode pembayaran (hanya Indonesian Business Accounts). Tiga model pembuatan nomor (DOKU membuat, merchant membuat, atau inquiry langsung); batas min dan max hanya untuk VA open amount; notifikasi ke `/v1.1/transfer-va/payment` dengan `X-SIGNATURE` HMAC-SHA512 dan token B2B; ada Check Status API. Aturan kedaluwarsa BSI: **belum terkonfirmasi**. Halaman lama menyebut VA BSI hanya closed amount (cuplikan, belum terkonfirmasi untuk SNAP). Sumber: [DOKU, payment methods](https://docs.doku.com/accept-payments/payment-methods), [DOKU, VA BSI](https://developers.doku.com/accept-payments/direct-api/snap/integration-guide/virtual-account/bsi-virtual-account) (akses 2026-11-30).
- **Biaya:** QRIS 0,7% untuk di atas Rp100.000, Rp0 biaya proses; QRIS 0% untuk sampai Rp100.000 dengan biaya proses Rp1.000 (belum PPN) berlaku 2026-11-01 (letak baris di halaman agak ambigu); Bank Transfer (VA) Rp4.000, BCA Rp4.500, nama BSI hanya muncul di teks alternatif gambar; tidak ada biaya setup atau bulanan; validasi rekening Rp500. Sumber: [DOKU, harga](https://www.doku.com/pricing?lang=en) (akses 2026-11-30). Merchant lama tetap pada tarif lama mereka.
- **KYB:** Corporate: NIB, akta pendirian dan perubahan, SK Kemenkumham, NPWP, KTP direktur, foto bukti usaha. "Foundation" dan "Legal Entity Association" masuk Corporate (tanpa daftar khusus yayasan). **Kategori Charity: wajib Surat Izin PUB dari Kemensos**; bukti usaha dapat berupa foto kegiatan, penerima manfaat, atau sertifikat. Personal: KTP, swafoto dengan KTP, foto bukti usaha; hanya WNI. Sumber: [DOKU, business account](https://docs.doku.com/get-started/activate-business/business-account) (akses 2026-11-30).
- **Settlement:** QRIS T+1; VA bank lain T+1 (BCA dan VA DOKU T+2; BSI tidak tercantum); jendela harian 12.00 sampai 14.00 WIB; nama rekening harus sama dengan nama bisnis atau pemilik terdaftar (Personal: nama pemegang akun); daftar bank penerima tidak dicantumkan, harus tanya lewat tiket; tidak ada minimum untuk rekening lokal. QRIS bisa dipecah ke beberapa rekening. Sumber: [DOKU, settlement time](https://docs.doku.com/accept-payments/finance-and-settlement/settlement-time), [DOKU, manage finances](https://docs.doku.com/get-started/manage-business/manage-finances), [DOKU changelog](https://changelog.doku.com/october-2025/qris-support-for-smart-account-configuration-sac-and-split-settlement) (akses 2026-11-30; changelog dari ringkasan pencarian).
- **SDK PHP:** pencarian hanya menemukan paket komunitas (`otezz/doku-php`, 2017). SDK resmi: **belum terkonfirmasi**; anggap REST biasa dengan penandatanganan SNAP sendiri. Sumber: [Packagist](https://packagist.org/packages/otezz/doku-php) (akses 2026-11-30).

### 4.4 iPaymu

- **QRIS dan VA BSI:** `POST /api/v2/payment/direct` dengan `paymentMethod: va`, `paymentChannel: bsi` atau `paymentMethod: qris`, `paymentChannel: mpm` (paket PHP menulis `qris`; mohon dicek). Kedaluwarsa (parameter `expired`, jam): **VA BSI maks 3 jam; QRIS tidak bisa diatur, default 5 menit.** Batas nominal: tidak disebut. Sumber: [iPaymu, direct payment](https://docs.ipaymu.com/en/docs/payment/direct-payment) (akses 2026-11-30).
- **Biaya:** VA BSI Rp3.500 (settlement H+2), VA bank lain umumnya H+0 Rp3.500 sampai Rp4.500; QRIS sampai Rp100.000: H+2 0,5% atau H+0 0,5% + 1,8%; di atas Rp100.000: H+2 0,7% atau H+0 0,7% + 1,8%; QRIS statis 0% sampai 0,3%; penarikan BI Fast Rp3.000, transfer online Rp7.500; tanpa biaya aktivasi atau bulanan. Sumber: [iPaymu, harga](https://ipaymu.com/en/pricing/) (akses 2026-11-30).
- **KYB:** Perorangan: KTP dengan NIK 16 digit, swafoto dengan KTP, bukti rekening bank atas nama pemilik, URL situs publik, halaman FAQ dan Syarat Ketentuan di situs, verifikasi sekitar 2 hari kerja. Yayasan/Organisasi: KTP, NPWP, swafoto KTP, **rekening atas nama Organisasi/Yayasan**, dan akta atau SK yayasan. Withdraw: akun Merchant Scale Up dan Enterprise. Sumber: [iPaymu, verifikasi](https://docs.ipaymu.com/en/docs/verification), [iPaymu, FAQ akun](https://ipaymu.com/en/faq-account-and-verification) (akses 2026-11-30).
- **Webhook dan status:** `notifyUrl` wajib; tanda tangan permintaan HMAC-SHA256 dengan `signature`, `timestamp`, `va`. Format callback dan verifikasi callback: **belum terkonfirmasi**; endpoint cek status: **belum terkonfirmasi**.
- **SDK:** `ipaymu/ipaymu-php-api` di Packagist/GitHub (kepemilikan organisasi `ipaymu`; versi dan pemeliharaan belum diperiksa). Sandbox: ada, di `sandbox.ipaymu.com`. Sumber: [Packagist](https://packagist.org/packages/ipaymu/ipaymu-php-api), [GitHub](https://github.com/ipaymu/ipaymu-php-api) (akses 2026-11-30; cuplikan).
- **Penilaian:** paling murah dan paling mudah didaftar, tetapi kedaluwarsa tidak sesuai kebutuhan.

### 4.5 Tripay

- **Tabel kanal resmi:** BSI VA (`BSIVA`) Rp4.250, nominal Rp10.000 sampai Rp10 juta, kedaluwarsa 60 sampai 180 menit. QRIS (`QRISC`, `QRIS2`): Rp750 + 0,7%, **nominal Rp1.000 sampai Rp5 juta**, kedaluwarsa 10 sampai 1.440 menit. Default `expired_time` 24 jam bila tidak diisi, tetapi dibatasi jendela per kanal. Callback: HMAC-SHA256 isi mentah dengan kunci privat, dicocokkan dengan header `X-Callback-Signature` dan `X-Callback-Event`; coba ulang tiap 2 menit sampai 3 kali; halaman mencantumkan satu IP (95.111.200.230) untuk whitelist bila server membatasi trafik masuk. Sumber: [Tripay, developer](https://tripay.co.id/developer) (akses 2026-11-30).
- **Tidak memenuhi kebutuhan:** QRIS Rp5 juta (kurang dari Rp10 juta), VA BSI maks 3 jam.
- **Lain:** Halaman utama menyebut melayani individu, pemilik bisnis, dan institusi; halaman itu juga memuat pengumuman mitra yang menyebut pendaftaran pengguna baru ditutup sementara (tidak terbukti benar dari sumber lain). Persyaratan KYB, settlement, SDK, sandbox: **belum terkonfirmasi**. Sumber: [Tripay](https://tripay.co.id) (akses 2026-11-30).

### 4.6 Duitku

Situs duitku.com dan docs.duitku.com memblokir akses otomatis (403) pada semua halaman yang dicoba. Seluruh bagian ini berasal dari cuplikan hasil pencarian, **belum terkonfirmasi** dari halaman penuh.

- **Biaya:** QRIS 0,7% per transaksi, sama untuk on-us dan off-us, harga sudah termasuk pajak menurut halaman harga. Biaya VA flat: Rp1.500 (Artha Graha), Rp4.000 (Mandiri), Rp5.000 (BCA), "Lainnya" Rp3.000 per transaksi (halaman lama; BSI tidak disebut). Duitku mencatat dukungan kanal VA BSI di log pembaruan. Tanpa biaya registrasi atau pemeliharaan. Sumber: [Duitku, harga](https://www.duitku.com/en/pricing/), [Duitku, QRIS](https://www.duitku.com/qris/), [halaman tarif lama](https://duitku.com/?p=722) (akses 2026-11-30; cuplikan).
- **KYB:** halaman dukungan Duitku menyebut entitas hukum "PT, CV, UD, Firma, Yayasan, dan Koperasi" (cuplikan). Akses produksi setelah identitas dan situs diverifikasi. Daftar dokumen: belum terkonfirmasi.
- **Webhook:** PDF Fixed VA resmi menyebut `MD5(merchantCode + amount + merchantOrderId + merchantKey)` dan balasan "SUCCESS". Sumber: [Duitku, Fixed VA PDF](https://docs.duitku.com/api/en/files/Duitku%20Fixed%20VA%20en.pdf) (akses 2026-11-30; cuplikan). Metode MD5 lemah dibanding HMAC.
- **SDK:** repositori `duitkupg/duitku-php` hanya "Example Project Implementation", belum jelas resmi, tanpa rilis, pasang lewat `dev-master`; callback hanya memeriksa `resultCode` tanpa verifikasi tanda tangan di README. Sumber: [GitHub](https://github.com/duitkupg/duitku-php) (akses 2026-11-30).
- Status: kode metode BSI dan QRIS, kedaluwarsa, settlement, sandbox: **belum terkonfirmasi**. Tidak masuk shortlist karena tidak bisa diverifikasi.

### 4.7 Faspay

- **Harga:** daftar harga hanya "tersedia atas permintaan"; tarif negosiasi; tanpa biaya pendaftaran; hanya biaya per transaksi sukses. Tarif QRIS dan VA BSI: **belum terkonfirmasi**. Sumber: [Faspay, FAQ](https://faspay.co.id/en/faq) (akses 2026-11-30).
- **QRIS dinamis:** SNAP `POST /v1.0/qr/qr-mpm-generate`, `validityPeriod` wajib; kode kanal 715 (LinkAja), 711 (ShopeePay), 842 (CIMB); notifikasi POST ke `url_merchant/v1.0/qr/qr-mpm-notify`; query status `qr-mpm-query`. Batas nominal tidak disebut. Sumber: [Faspay, SNAP QRIS](https://docs.faspay.co.id/merchant-integration/api-reference-1/snap/snap-qris) (akses 2026-11-30).
- **VA BSI:** ada di blog Faspay (onboarding lewat tim sales, pilih kanal BSI VA di formulir), tetapi **tidak ada kode BSI** di halaman SNAP VA; kedaluwarsa dan nominal tidak terdokumentasi di sumber yang terbaca. Sumber: [Faspay, blog BSI VA](https://faspay.co.id/id/blog/aktifkan-bsi-virtual-account-untuk-jangkau-pelanggan-lebih-luas-dengan-layanan-payment-gateway-faspay), [Faspay, SNAP VA](https://docs.faspay.co.id/merchant-integration/api-reference-1/snap/snap-virtual-account) (akses 2026-11-30).
- **Settlement:** D+0 sampai D+3; QRIS D+2; **VA BSI D+3**; laporan settlement lewat email D+1. Sumber: [Faspay, FAQ](https://faspay.co.id/en/faq).
- **KYB:** badan usaha perorangan boleh memakai Faspay Business dan Billing (hubungi hello@faspay.co.id); yayasan tidak disebut di FAQ; blog donasi menyebut layanan untuk yayasan dan nirlaba tanpa syarat rinci; daftar dokumen hanya berupa gambar. Sumber: [Faspay, FAQ](https://faspay.co.id/en/faq), [Faspay, blog donasi](https://faspay.co.id/id/blog/payment-gateway-untuk-donasi/) (akses 2026-11-30).
- **Tanda tangan SNAP:** asimetris `SHA256withRSA` (kunci privat merchant; verifikasi dengan kunci publik Faspay), lebih berat dari HMAC. Sumber: [Faspay, signature SNAP](https://docs.faspay.co.id/merchant-integration/api-reference-1/snap/signature-snap) (akses 2026-11-30).
- SDK PHP resmi dan sandbox BSI: **belum terkonfirmasi** (sandbox URL ada untuk VA umum). Tidak masuk shortlist: harga tertutup, VA BSI settlement D+3, dokumentasi BSI tidak jelas.

### 4.8 Lain yang sempat dicek

- **Mayar:** disebut sekunder punya QRIS 0,7% dan VA Rp4.000 plus biaya kampanye 3 sampai 4%; menyatakan dirinya platform komersial, bukan gateway. Tidak diriset lanjut. Sumber (sekunder): [kodenirlaba.org](https://kodenirlaba.org/panduan/donasi-online-yayasan/) (akses 2026-11-30).
- **Kitabisa:** platform donasi, bukan gateway untuk situs sendiri; biaya platform 5% menurut sumber sekunder yang sama. Tidak cocok untuk kebutuhan "QR dan VA lewat situs sendiri".
- **Finpay, Winpay, Nicepay, OY, Espay:** muncul di hasil pencarian dengan halaman BSI VA atau QRIS (mis. [Finpay, BSI VA](https://docs.finpay.id/payment-gateway/payment-channels/payment-channel-details/virtual-account-va/bsi-virtual-account)) tetapi tidak dibaca. Bisa jadi bahan riset lanjutan; bukan bagian perbandingan ini.

## 5. Yang perlu ditanyakan langsung ke gateway

Kirim tertulis (email atau tiket), simpan jawabannya.

**Tarif dan kategori**
1. Apakah merchant berbentuk yayasan/masjid bisa didaftarkan dengan kategori donasi sosial nirlaba (P2G di BI) agar MDR QRIS 0%? Dokumen apa yang dibutuhkan? Apakah masjid atau tempat ibadah masuk kategori itu?
2. Tarif QRIS tertulis untuk akun kami: untuk nominal sampai Rp100.000, Rp100.001 sampai Rp500.000, dan sampai Rp10 juta. Apakah ada biaya proses tambahan per transaksi (mis. Rp1.000 DOKU mulai 2026-11-01)?
3. Biaya VA BSI per transaksi, apakah termasuk PPN, dan apakah ada biaya minimum atau biaya untuk VA yang kedaluwarsa?
4. Apakah ada paket atau tarif nirlaba aktif saat ini (Midtrans: apakah "Melangkah Bersama" 2021 masih berlaku untuk merchant baru)?
5. Biaya penarikan atau pencairan dan apakah ada saldo minimum.

**Pembayaran**
6. Batas nominal per transaksi QRIS dan VA untuk akun kami; apakah mengikuti Rp10 juta BI.
7. Apakah kedaluwarsa QRIS bisa diatur 15 menit dan VA BSI 24 jam (Midtrans, Xendit: ya; iPaymu, Tripay: tidak).
8. Apakah VA BSI bisa dibayar dari bank lain dan dari semua kanal BSI (Midtrans menyebut hanya BYOND by BSI)?
9. Apakah perlu rekening BSI atas nama masjid di sisi bank agar VA BSI aktif (model aggregator Xendit)?
10. Apakah ada VA nominal terbuka (open amount) untuk donasi bebas, dan batas atas VA?

**Pencairan**
11. Apakah dana bisa dicairkan ke rekening **BSI** atas nama yayasan atau masjid? Jadwal (T+n hari kerja) per metode: QRIS dan VA BSI.
12. Bila hanya takmir tanpa dokumen: apakah rekening atas nama pengurus pribadi diterima, dan apa pembatasan akunnya (batas bulanan, tidak boleh kampanye donasi)?

**Legal dan onboarding**
13. Daftar dokumen final untuk yayasan (akta, SK Kemenkumham, NPWP, NIB, KTP pengurus, tanda daftar yayasan, surat izin PUB) dan lama verifikasi.
14. Apakah wajib ada surat izin PUB untuk menerima donasi publik lewat situs (DOKU: kategori Charity wajib)?
15. Perubahan data (rekening, penandatangan) dan masa berlaku akun.

**Teknis**
16. Daftar IP webhook, kebijakan retry, dan cara memverifikasi notifikasi QRIS (bukan hanya VA).
17. Endpoint cek status per transaksi (QRIS dan VA) dan cara mensimulasikan pembayaran BSI di sandbox.
18. Apakah akun sandbox bisa diakses sebelum kontrak, dan apakah tersedia SDK PHP yang dipelihara?

## 6. Batasan riset ini

- Banyak situs (Duitku, Xendit harga dan pusat bantuan, Tripay beberapa halaman) menolak akses otomatis. Angka dari situs itu berasal dari cuplikan atau ringkasan hasil pencarian atas domain resmi dan harus dibaca ulang.
- Ringkasan halaman dibuat oleh model ringkas yang membaca halaman; angka penting (tarif, batas, kedaluwarsa) sebaiknya dicocokkan lagi dengan membuka halamannya sebelum dikontrakkan.
- Tidak ada pemanggilan API atau pendaftaran akun; tidak ada pengujian sandbox.
- Ketentuan dan tarif gateway dapat berubah sewaktu-waktu; tanggal tarif terakhir pada halaman yang terbaca: 2026-11-30.
- Sumber sekunder dipakai hanya bila disebut "sekunder"; tidak ada klaim hukum tentang izin PUB yang bersumber primer.

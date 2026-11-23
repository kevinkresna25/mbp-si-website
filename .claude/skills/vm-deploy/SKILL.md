---
name: vm-deploy
description: Resep deploy dan rollback website mbp-si-website ke lingkungan uji Docker di VM vmtest (https://masjid.thelol.me). Dijalankan skill autopilot sesudah merge, atau atas perintah pemilik.
disable-model-invocation: true
---

# Deploy uji di VM

Deploy berjalan sebagai langkah skill `autopilot` (sesudah merge tahap yang sudah digrilling) atau atas
perintah pemilik. Ini **lingkungan uji**; produksi (Hostinger) tidak pernah di-deploy dari skill ini.

## Fakta tetap

- Folder: `~/docker/compose/mbp-website` di VM. Isinya checkout `main` dari bundle (resep kirim di skill
  `vm-test`), bukan salinan berkas manual.
- Container web wajib bergabung ke network eksternal `net-cloudflare`; tunnel `cloudflare-tunnels`
  memetakan `masjid.thelol.me → http://mbp-website`. Nama container `mbp-website` jangan diganti.
- Aplikasi di belakang proxy Cloudflare: `APP_URL` https dan proxy tepercaya `172.16.0.0/12`, supaya aset
  dan redirect tidak jatuh ke http.
- Akses lokal tanpa tunnel: `ssh -N -L 18081:127.0.0.1:8081 vmtest` → `http://127.0.0.1:18081`.
- Berkas `.env` di VM tidak pernah dicetak ke log atau chat.
- Disk VM sempit (lihat `vm-test`): hapus hanya image mbp yang tidak terpakai, dengan nama persis.

## Langkah

Perintah persisnya ditulis saat Dockerfile versi baru ada (rencana build pertama), lalu ditandai "terbukti
<tanggal>". Urutan yang wajib:

1. **Cadangan:** volume database dan storage ke `~/backups/mbp-<isi>-pre-<slug>-<YYYYMMDD-HHMMSS>.tar.gz`, dan
   `docker tag` image yang sedang jalan menjadi `mbp-website:pre-<slug>`. Catat SHA checkout sebelum deploy
   (`$PREV`).
2. **Majukan checkout** di folder deploy ke `main` dari bundle (`git merge --ff-only`).
3. **Build** image baru (container lama tetap hidup bila build gagal).
4. **Naikkan** container dari image baru, lalu migrasi database bila ada.
5. **Verifikasi:** `https://masjid.thelol.me` dan route kesehatan menjawab HTTP 200 lewat Cloudflare; aset
   CSS/JS termuat lewat https; container sehat.
6. **Bersihkan** image mbp lama yang bukan `pre-<slug>` terbaru.

Selesai bila langkah 5 lulus. Lalu perbarui SHA deploy dan rollback terbaru di bagian Status `CLAUDE.md` dan
tambahkan tag + cadangan baru ke daftar di bawah.

## Rollback

Dipakai bila verifikasi langkah 5 gagal. Urutan: image `pre-<slug>` jadi image aktif lalu naikkan ulang
container; pulihkan volume dari cadangan langkah 1 bila deploy menulis data atau skema; kembalikan checkout ke
`$PREV`; verifikasi seperti langkah 5; laporkan. Jangan memperbaiki di server hidup.

## Tag dan cadangan

Belum ada (versi lama dihapus dari VM; deploy pertama versi baru membuat yang pertama).

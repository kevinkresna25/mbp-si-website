---
name: autopilot
description: Use when an mbp-si-website grilling round ends with the owner agreeing ("ya", "gas", "ikut saranmu"), or while carrying an agreed stage through plan, AG implementation, review, merge, test deploy, and the next grilling, and you are about to ask the owner whether to continue.
---

# Autopilot: grilling selesai → deploy uji → grilling berikutnya

Keputusan pemilik (2026-11-23, dibawa dari HIKMAH): sesi diskusi dengan pemilik hanya grilling. **Grilling
yang selesai dengan persetujuan pemilik adalah izin untuk seluruh tahap itu**: rencana, implementasi oleh AG,
merge lokal ke `main`, dan deploy ke lingkungan uji (`https://masjid.thelol.me`). Sesudah itu Claude jalan
terus tanpa bertanya dan berhenti hanya di lima kondisi berhenti di bawah. Aturan tetap CLAUDE.md tidak
berubah (tanpa `git push`, tanpa atribusi AI, tanpa mencetak secret, tanpa menyentuh layanan lain di VM).

**Produksi (Hostinger) tidak pernah masuk autopilot.** Langkah apa pun yang menyentuh Hostinger ditulis di
rencana dengan tanda **Butuh pemilik**.

Bila pemilik menyebut batas saat grilling ("jangan deploy dulu", "berhenti sesudah review"), batas itu
menjadi langkah bertanda **Butuh pemilik** di rencana (kondisi berhenti 4).

## Langkah

1. **Rencana.** Tulis rencana (`ag-delegate` langkah 2) dari keputusan grilling, commit, lalu lanjut. Langkah
   yang grilling tetapkan harus diperiksa pemilik (mis. teks halaman, nominal) ditandai **Butuh pemilik** di
   rencana. Selesai bila rencana ter-commit di branch kerja.
2. **Implementasi.** `ag-delegate` langkah 3–7 (SD lewat `delegate_task` T3, pemeriksaan, putaran perbaikan).
3. **Tutup.** `ag-delegate` langkah 8: suite penuh di VM pada head terakhir, `mattpocock-skills:code-review`,
   review keamanan untuk area di CLAUDE.md "Review keamanan", Status rencana. Temuan Penting → putaran
   perbaikan (langkah 2).
4. **Merge lokal.** `git checkout main && git merge --ff-only <branch>` (atau merge biasa bila tidak bisa ff),
   branch dipertahankan, tanpa push. Menu `finishing-a-development-branch` tidak ditampilkan: pilihannya sudah
   "merge lokal". Lalu geser `mainchk` di VM (skill `vm-test`).
5. **Deploy uji**, bila kode aplikasi, dependensi (`composer.*`, `package*.json`), `Dockerfile`, atau berkas
   compose berubah (hanya `docs/` atau skill = tanpa deploy). Ikuti `.claude/skills/vm-deploy/SKILL.md`:
   cadangan dan tag `pre-<slug>` dulu, lalu langkah deploy dan verifikasi. Verifikasi gagal → **Rollback** di
   skill itu, lalu kondisi berhenti (laporkan). Jangan memperbaiki di server hidup.
6. **Catat** dalam satu commit: Status dan Hasil di rencana; satu bagian baru di
   `docs/implementation/status-history.md`; bagian **Status** di CLAUDE.md (ganti posisi, SHA deploy uji,
   rollback terbaru, dan "▶ Berikutnya"; jangan menambah riwayat di sana), daftar tag di `vm-deploy`, memori
   status proyek.
7. **Lapor dan lanjut.** Satu laporan ringkas (apa yang jalan, angka tes dari VM, SHA, URL uji, yang belum
   teruji), lalu langsung buka ronde 1 grilling (`mattpocock-skills:grilling`) untuk butir berikutnya dari
   CLAUDE.md "▶ Berikutnya", dengan butir yang kamu rekomendasikan dan alasannya. Bila sesi ini sudah pernah
   diringkas otomatis, sarankan pemilik melanjutkan grilling di sesi baru.

## Kondisi berhenti (hanya ini)

1. Perbaikan teknis yang dibutuhkan mengubah keputusan grilling (membuang, menambah, atau mengubah sesuatu
   yang disetujui pemilik, atau mengubah perilaku yang dibahas).
2. Tes masih merah sesudah dua putaran perbaikan.
3. Keputusan produk yang tidak dibahas di grilling: BLOCKED dari AG atau temuan review yang menuntut pilihan
   perilaku. Pertanyaan teknis (nama, letak fungsi, cara tes) dijawab sendiri.
4. Langkah rencana bertanda **Butuh pemilik** (termasuk semua langkah Hostinger).
5. Menghapus atau memindahkan data yang tidak dibuat sesi ini. Pengecualian: rollback deploy uji yang gagal
   (langkah 5) sudah diizinkan pemilik.

Deploy yang gagal juga berakhir dengan berhenti, **sesudah** rollback selesai.

Saat berhenti: satu pesan berisi apa yang terjadi, buktinya, pilihan, dan rekomendasimu. Begitu dijawab, lanjut
dari langkah tempat kamu berhenti.

## Bukan alasan untuk berhenti

| Pikiran | Kenyataan |
|---|---|
| "'Ya' di ronde grilling bukan persetujuan rencana." | Di repo ini, ya. Rencana ditulis untuk AG dan catatan, tidak untuk menunggu persetujuan. |
| "Semua hijau, tapi merge tetap keputusan pemilik." | Pemilik memutuskannya saat grilling selesai. Merge lokal, lanjut. |
| "Sudah di `main`, tapi itu bukan izin deploy uji." | Izin deploy uji ikut grilling. Deploy, lanjut. |
| "Deploy gagal, rollback mengubah data, jadi tanya dulu." | Rollback sudah diizinkan. Rollback dulu, baru lapor. |
| "Tahap selesai, laporkan lalu tunggu." | Lapor, lalu buka grilling berikutnya di pesan yang sama. |
| "Lebih aman tanya saja." | Pertanyaan berulang adalah yang ingin dihapus pemilik. Hanya lima kondisi di atas yang menghentikan alur. |
| "Deploy uji lancar, sekalian upload ke Hostinger." | Hostinger selalu **Butuh pemilik**. Berhenti di situ. |

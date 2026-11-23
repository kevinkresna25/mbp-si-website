# CLAUDE.md — mbp-si-website

## Proyek

Website Masjid Bukit Palma: halaman publik untuk jamaah (profil, kegiatan, pengumuman, artikel, kajian,
keuangan, kontak) dan panel pengurus. Versi lama (dibuat tanpa memahami lingkungannya) disimpan di tag
`legacy-v1` dan ditulis ulang dari nol mulai 2026-11-23. Belum ada data asli; pengelolaan masjid saat ini
masih di masjidku.net, dan website ini disiapkan untuk menggantikannya.

## Stack

- **Laravel** (baru, di root repo). Frontend belum dipilih: A = Livewire 4 + `wire:navigate` (saran Claude),
  B = Inertia + Vue. Diputuskan lewat grilling sebelum rencana build pertama.
- Pemilik ingin UI terasa mulus seperti aplikasi (tanpa reload penuh, tanpa lag).
- Hanya teknologi yang jalan di Hostinger Premium: PHP, MySQL/MariaDB, file statis. **Tanpa Node.js di
  server** (aset dibangun saat build, bukan di Hostinger).

## Lingkungan

| Tempat | Fungsi |
|---|---|
| Windows (repo ini) | Menyunting berkas saja. Hasil tes di Windows tidak dipakai sebagai bukti. |
| vmtest (`ssh -p 22222 vmtest`) | Tes (skill `vm-test`, folder `~/test/mbp`) dan deploy uji Docker (skill `vm-deploy`, `https://masjid.thelol.me`). VM dipakai bersama layanan lain yang tidak boleh disentuh. |
| Hostinger Premium (`masjidbukitpalma.or.id`) | Produksi. Upload berkas ke `public_html`, tanpa Docker. Hanya oleh pemilik, atau oleh Claude atas perintah langsung. |

## Aturan

- **Git:** tanpa `git push` (wewenang pemilik). Pesan commit tanpa atribusi AI (`Co-Authored-By`,
  `Generated with`, dan sejenisnya), format conventional commits.
- **Tes dulu:** perilaku baru dibuktikan dengan tes yang gagal lalu lulus, di VM.
- **Rahasia** (`.env`, kunci OAuth, kredensial FTP/hosting) tidak pernah di-commit, dicetak, atau ditulis ke log.
- **Satu cara per hal:** satu versi Tailwind, satu pola komponen, tanpa dependensi untuk hal yang bisa
  dikerjakan beberapa baris.
- **Cakupan:** perubahan hanya yang diminta rencana; temuan lain dicatat.
- Dokumen, rencana, dan skill ditulis dalam bahasa Indonesia.

## Review keamanan

Wajib `security-review` sebelum merge bila perubahan menyentuh: login/OAuth dan peran pengurus, data
keuangan (transaksi, donasi, laporan), upload berkas, form publik (kontak, permohonan), atau HTML dari
pengguna.

## Alur kerja

Grilling dengan pemilik → skill `autopilot`: rencana → AG lewat `ag-delegate` (`run-sd.ps1`, model
`gemini-4-hydrogen-xhigh`) → pemeriksaan Claude di VM → code review + review keamanan → merge lokal → deploy
uji → catat → grilling berikutnya. AG membaca `AGENTS.md` dan `.agents/skills/ag-execute/`, bukan berkas ini.

## Peta skill

Lihat tabel "Peta skill" di `.claude/skills/ag-delegate/SKILL.md` (Claude) dan
`.agents/skills/ag-execute/SKILL.md` (AG). Desain alur kerja ini:
`docs/superpowers/specs/2026-11-23-claude-ag-workflow-design.md`.

## Status

- **Posisi:** alur kerja Claude–AG terpasang; repo bersih (kode lama di `legacy-v1`). Belum ada aplikasi.
- **Deploy uji:** belum ada (`masjid.thelol.me` mati sejak container lama terhapus).
- **Rollback terbaru:** —
- **▶ Berikutnya:** grilling pilihan frontend (A/B, dengan percobaan 3 halaman di vmtest bila pemilik mau)
  dan versi PHP + database Hostinger (dicek pemilik di hPanel), lalu rencana build pertama: kerangka
  Laravel, Dockerfile, `scripts/vm-test.sh`, deploy uji pertama.

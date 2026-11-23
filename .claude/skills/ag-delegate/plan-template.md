# <Judul> — rencana

<!-- Templat rencana untuk dikerjakan AG (skill ag-delegate). Salin ke
docs/implementation/<YYYY-MM-DD>-<slug>-plan.md, isi semua <...>, hapus komentar ini.
AG tidak memuat CLAUDE.md otomatis: semua aturan dan fakta yang dibutuhkan task
harus tertulis di sini atau di berkas yang ditunjuk dengan path persis. -->

- **Branch:** `<feat/...>` (dibuat Claude dari `main` `<sha>`)
- **Status:** siap dikerjakan AG | menunggu review | perbaikan | selesai (diubah Claude saja)
- **Keputusan sumber:** <ADR / grilling / permintaan pemilik yang jadi spesifikasi>

## Konteks untuk AG

<Apa yang dibangun dan kenapa, dalam 3-8 kalimat. Aturan repo yang relevan untuk task
ini, ditulis langsung (mis. "nominal uang disimpan sebagai integer rupiah",
"semua query harus jalan di MySQL Hostinger dan database tes"). Berkas yang wajib
dibaca dulu, dengan path persis.>

## Task

### Task 1: <nama>

- **Tujuan:** <satu kalimat>
- **Berkas:** `<path>` (ubah), `<path>` (baru), `tests/<path>` (tes)
- **Langkah:**
  1. Tulis tes `<nama_tes>` yang memeriksa <perilaku>. Jalankan di VM; harus GAGAL karena <alasan>.
  2. Implementasi <apa> di `<path>`.
  3. Jalankan tes yang sama di VM; harus LULUS.
- **Kriteria selesai:** <kondisi yang bisa dicek: nama tes yang lulus, output persis, nilai>
- **Verifikasi (VM):** `sh scripts/vm-test.sh --filter <NamaTes>` (resep lengkap di skill ag-execute, "Tes di VM")
- **Di luar cakupan:** <yang sengaja tidak dikerjakan di task ini>

### Task 2: <nama>

...

### Task terakhir: suite penuh

- **Verifikasi (VM):** `sh scripts/vm-test.sh` (suite penuh) dan lint Pint lewat skrip yang sama (skill vm-test).
- **Kriteria selesai:** 0 failed, Pint bersih; angka passed/skipped dicatat di log.

## Log eksekusi

<!-- Diisi AG, satu baris per task, ditambah di bawah (jangan menyunting baris lama):
- Task N: SELESAI | commit <sha7> | `<perintah tes>` → <ringkasan tes> | <catatan singkat>
- Task N: BLOCKED | <pertanyaan yang harus dijawab Claude/pemilik>
- Di luar cakupan terlihat: <berkas:baris + apa> (tidak disentuh) -->

## Review

<!-- Diisi reviewer AG (temuan Penting) atau Claude; status diubah Claude. Satu butir per temuan:
- R1 (<Penting|Kecil>): <masalah> → <perbaikan yang diminta> | status: terbuka|selesai (<sha7>) -->

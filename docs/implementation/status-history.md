# Riwayat status

Satu bagian per tahap, terbaru di bawah. Ditulis skill `autopilot` langkah "Catat".

## 2026-11-23 — Alur kerja Claude–AG

- Kode lama disimpan di tag `legacy-v1` lalu dihapus dari `main`.
- Skill dibawa dari HIKMAH dan disesuaikan: `ag-delegate`, `autopilot`, `vm-test`, `vm-deploy` (Claude);
  `AGENTS.md`, `ag-execute` (AG).
- Folder tes `~/test/mbp` di vmtest dibuat.
- Uji coba AG (branch `trial/ag-mbp-1`, sudah dihapus): implementer `done` 76 dtk, reviewer `approve` 54 dtk,
  puncak konteks ~33 ribu token, tanpa izin ditolak, tanpa atribusi, hanya 2 berkas yang disentuh.

## 2026-11-24 — Tahap 1: Fondasi

- Grilling rilis 1 selesai: Livewire 4 + Filament 5, login Google saja, Peran tetap, keuangan Dana × Rekening tanpa
  hapus, zakat, 6 tahap (spec `docs/superpowers/specs/2026-11-23-rilis-1-design.md`, ADR 0001–0004, `CONTEXT.md`).
- Kerangka Laravel 13 + `Dockerfile` + `scripts/vm-test.sh` oleh Claude; Task 1–8 oleh AG (Peran, layout publik,
  beranda, profil, login Google, `mbp:admin`, panel `/panel` + Pengguna, jadwal sholat + koreksi).
- Review: code review (standar + spesifikasi) dan review keamanan; R1 (Penting) tautan email hanya untuk akun tanpa
  `google_id`, R2–R5 kecil. Suite VM: 53 passed, Pint PASS (`c4da733`).
- Hambatan: `npx modern-web-guidance` menggantung di sesi AG (dilewati tahap ini); disk VM penuh karena
  `vm-test.sh` meninggalkan volume MariaDB (diperbaiki `docker rm -fv`, 25 volume tes dihapus); AG sesekali
  merangkai perintah dengan `;` (ditolak izin, diulang).
- Deploy uji pertama versi baru `c4da733`; versi lama diarsipkan di `~/backups/mbp-legacy-20261123-212844.tar.gz`.

## 2026-11-24 — Tahap 2: Keuangan

- Grilling Keuangan (Q1–Q19): Dana Bawaan, Kas Tunai, Kategori umum, hapus hanya bila belum dipakai (selain itu
  Nonaktif), saldo Dana × Rekening tidak pernah minus, Pindah Dana (Bendahara, bukan dari Zakat), Tutup Buku
  berurutan dan permanen, Saldo Awal bukan pemasukan, foto nota opsional, laporan cetak lewat browser, halaman
  publik hanya bulan yang sudah Tutup Buku. `CONTEXT.md` dan ADR 0003 diperbarui.
- AG: Task 1–9 (skema, `App\Support\Keuangan` sebagai satu pintu tulis, Pembatalan/Koreksi/Penyesuaian/Tutup Buku,
  resource Dana/Rekening/Kategori/Transaksi, bukti + rute privat, laporan bulanan + versi cetak, `/keuangan`,
  data contoh).
- Review: R1 (Penting) berkas bukti yatim saat aksi gagal; code review: R2 (Penting) filter bulan meleset di tanggal
  29–31, R3 tanggal longgar, R5 (Penting) saldo akhir bulan lampau bisa minus lewat Transaksi bertanggal mundur, R6
  balapan Tutup Buku; review keamanan manual: R4 (Penting) path bukti bisa dipalsukan karena perlindungan tampering
  Filament 5 bersifat opt-in (`preventFilePathTampering()`). Semua selesai. Review aksesibilitas `/keuangan`: satu
  kontras teks diperbaiki Claude. Suite VM `4a5b5e3`: 148 passed, Pint PASS.
- Hambatan: skill `security-review` gagal (repo tanpa `origin/HEAD`), diganti review manual; reviewer AG R1 berhenti
  tanpa putusan (diperiksa Claude).
- Deploy uji `4a5b5e3` + data contoh; cadangan `~/backups/mbp-{db,storage}-pre-tahap-2-keuangan-20261124-020449.*`,
  image `mbp-website:pre-tahap-2-keuangan`.

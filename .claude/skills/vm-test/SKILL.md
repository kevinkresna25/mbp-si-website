---
name: vm-test
description: Menjalankan tes, lint, build frontend, atau aplikasi mbp-si-website di VM `vmtest` (bukan Windows). Pakai saat mengirim branch ke VM, menjalankan tes Laravel, atau membangun ulang folder tes.
---

# Tes & eksekusi di VM

Target: `ssh -p 22222 vmtest`. VM ini dipakai bersama layanan lain (hikmah, firecrawl, camofox,
`cloudflare-tunnels`): container, volume, dan folder mereka tidak pernah disentuh.

## Tata letak di VM

- `~/test/mbp`: clone milik agent, tempat tes. Isinya hanya hasil `git fetch` bundle; tidak ada berkas
  yang disalin manual. Kalau hilang: buat bundle penuh `main` (`git bundle create .git/claude-check.bundle main`),
  kirim, lalu `git clone -q /tmp/claude-check.bundle ~/test/mbp`.
- `mainchk`: ref pembantu di `~/test/mbp`, basis bundle. Geser ke `main` sesudah setiap merge:
  `git -C ~/test/mbp fetch -q /tmp/claude-check.bundle main:main && git -C ~/test/mbp branch -f mainchk main`.
- `~/docker/compose/mbp-website`: folder deploy uji, hanya lewat skill `vm-deploy`.

## Kirim branch + tes

Dari root repo di Windows, masing-masing satu perintah:

1. `ssh -p 22222 vmtest "git -C ~/test/mbp rev-parse mainchk"` → BASE.
2. `git merge-base --is-ancestor <BASE> <branch>` harus lulus (BASE wajib ada di kedua sisi).
3. `git bundle create .git/claude-check.bundle <BASE>..<branch>` lalu
   `scp -P 22222 .git/claude-check.bundle vmtest:/tmp/claude-check.bundle`
4. ```
   ssh -p 22222 vmtest 'cd ~/test/mbp && git fetch -q /tmp/claude-check.bundle +<branch>:<branch> && git checkout -q --detach <branch> && git rev-parse --short HEAD && sh scripts/vm-test.sh <argumen>'
   ```
   Cocokkan SHA yang tercetak dengan `git rev-parse --short HEAD` lokal.

Selesai bila SHA cocok dan skrip mencetak ringkasan tes (`Tests: N passed`, `failed`) dari clone itu.

## `scripts/vm-test.sh`

Terbukti 2026-11-23. Menjalankan tes di container sekali pakai: image `mbp-test:php84` (target `base` di
`Dockerfile`, PHP 8.4) + container `mariadb:11.8` dan network bernama `mbp-test-<pid>` yang dihapus saat skrip
selesai. Konfigurasi tes dari `phpunit.xml` (termasuk `APP_KEY` khusus tes) dan variabel `DB_*` di skrip.

- `sh scripts/vm-test.sh`: suite penuh + `pint --test`.
- `sh scripts/vm-test.sh --filter NamaTes`: argumen diteruskan ke `php artisan test`, tanpa Pint.
- Kode keluar bukan 0 bila tes atau Pint gagal. `vendor/` di `~/test/mbp` dipakai ulang antar-run.

## Jebakan

- Disk VM sempit (sisa ~4,2 GB, 2026-11-24, sesudah deploy uji beranda; cek `df -h /` sebelum deploy). `scripts/vm-test.sh` menghapus volume
  MariaDB tesnya sendiri (`docker rm -fv`); `docker volume ls -qf dangling=true` yang bertambah sesudah tes
  berarti ada yang bocor. Image dasar dipakai ulang; image mbp yang tidak
  terpakai dihapus dengan nama persisnya. `docker system prune`, `docker image prune -a`, dan
  `docker volume prune` dilarang karena mengenai layanan lain.
- Menyalin berkas Windows→VM hanya menambah/menimpa: berkas yang dihapus atau di-rename tetap ada. Angka
  final selalu dari clone bersih via bundle (pelajaran HIKMAH).
- Skrip berisi string ber-`\n` rusak lewat heredoc shell. Tulis skripnya dengan alat Write, kirim, lalu
  jalankan.

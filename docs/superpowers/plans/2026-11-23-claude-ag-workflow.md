# Alur kerja Claude–AG — rencana pelaksanaan

> **Untuk pelaksana:** dikerjakan Claude sendiri (superpowers:executing-plans), karena isinya skill dan dokumen
> yang saling merujuk. AG baru dipakai di Task 8 sebagai uji coba alurnya.

**Tujuan:** repo bersih (`legacy-v1`) dengan skill Claude–AG versi mbp yang terbukti lewat satu uji coba AG.

**Arsitektur:** salin set HIKMAH, tulis ulang bagian yang khusus lingkungan (VM, tes, deploy, rujukan CLAUDE.md).

**Spec:** `docs/superpowers/specs/2026-11-23-claude-ag-workflow-design.md`

**Sumber salinan:** `HK = C:\XxX Kresnayana\.Projects\github\hikmah`

## Batasan global

- Commit tanpa atribusi AI. Tanpa `git push`.
- Bahasa dokumen dan skill: Indonesia, gaya sama dengan HIKMAH.
- Di vmtest hanya `~/test/mbp` yang boleh dibuat atau diubah; container dan volume lain tidak disentuh.
- `.env*` berisi rahasia tidak pernah di-commit.

## Fokus review

- `.env.docker` (rahasia) ikut ter-commit di commit legacy → harus tetap diabaikan git.
- Sisa rujukan HIKMAH (`pytest`, `ruff`, `~/test/hikmah`, `run-w1.sh`, `CLAUDE.md §`) di berkas mbp → `rg` harus kosong.
- Regex izin terlalu longgar: `ssh ... docker ...` atau `~/docker/` lolos → harus ditolak.
- Skrip `.ps1` rusak karena encoding/akhir baris saat disalin → `run-sd.ps1` harus berjalan di uji coba.
- AG tidak bisa memakai alias `vmtest` → terbukti di Task 8.

---

### Task 1: Commit legacy + tag

- [ ] `git status`; pastikan `project/.env.docker` dan `.env` tidak muncul (diabaikan). Muncul → tambah ke `project/.gitignore`.
- [ ] `git add project/` lalu commit `chore: legacy docker deploy and prayer time fixes`.
- [ ] `git tag legacy-v1`. Cek: `git tag -l legacy-v1` mencetak `legacy-v1`.

### Task 2: Branch dan pembersihan

- [ ] `git switch -c chore/ag-workflow`.
- [ ] `git rm -r -q project .cursor .sdd specs docs/prd.md docs/technical-spec.md .vscode`; hapus sisa berkas yang tidak dilacak git di folder itu (`vendor`, `node_modules`) dari disk.
- [ ] Cek: `git ls-files` hanya berisi berkas `docs/superpowers/`. Commit `chore: remove legacy app (kept at tag legacy-v1)`.

### Task 3: Sisi AG

**Berkas:** `AGENTS.md`, `.agents/skills.json`, `.agents/skills/ag-execute/{SKILL.md,report-schema.json,review-schema.json}`

- [ ] Salin dari HK. Skema JSON apa adanya; `skills.json` apa adanya (membuka `vm-test`).
- [ ] `AGENTS.md`: ganti HIKMAH → mbp-si-website; aturan VM: tes hanya lewat `scripts/vm-test.sh`, tanpa perintah `docker` langsung, folder `~/docker/` tidak disentuh.
- [ ] `ag-execute/SKILL.md`: bagian "Tes di VM" pakai `~/test/mbp` dan `scripts/vm-test.sh <filter>` (cetak SHA lalu ringkasan tes Laravel `Tests: N passed`); tambah catatan "skrip dibuat di rencana build pertama; sebelum itu task hanya memakai perintah VM yang ditulis rencana". Peta skill: buang `verification-before-completion`, `impeccable`, `ruff`; tulis aturan "SELESAI hanya bila output VM dikutip di log". Contoh log memakai perintah Laravel.
- [ ] Commit `docs: add AG execution skill and AGENTS.md`.

### Task 4: Sisi Claude — `ag-delegate`

**Berkas:** `.claude/skills/ag-delegate/{SKILL.md,plan-template.md,run-ag.ps1,run-sd.ps1,agy-session-settings.json}`

- [ ] Salin byte-per-byte `run-ag.ps1` dan `run-sd.ps1` (tanpa perubahan).
- [ ] `agy-session-settings.json`: allow sama dengan HK. Deny `ssh` diganti: `command(regex:ssh .*(docker|~/docker|rm -r|sudo|DROP |TRUNCATE |git -C ~/test/mbp (merge|reset|pull)).*)`. Cek: berkas valid JSON (`ConvertFrom-Json`).
- [ ] `plan-template.md`: contoh perintah tes → `ssh -p 22222 vmtest '... scripts/vm-test.sh --filter <NamaTes>'`; task terakhir "suite penuh + Pint".
- [ ] `SKILL.md`: rujukan `CLAUDE.md §5/§7/§10/§11` → bagian CLAUDE.md mbp ("Aturan", "Review keamanan", "Status"); bundle `claude-check.bundle`; peta skill sama dengan spec.
- [ ] Commit `docs: add ag-delegate skill`.

### Task 5: `vm-test`, `vm-deploy`, `autopilot`

- [ ] `vm-test/SKILL.md` baru: folder `~/test/mbp`, ref `mainchk`, alur bundle, skrip pembungkus (status: dibuat di build pertama), larangan `docker system prune`, sisa disk 5,6 GB.
- [ ] `vm-deploy/SKILL.md` baru, `disable-model-invocation: true`: folder, network `net-cloudflare`, urutan cadangan → tag `pre-<slug>` → build → up → verifikasi `https://masjid.thelol.me` → hapus image mbp lama; rollback; daftar tag (kosong). Perintah persis: "ditulis di build pertama".
- [ ] `autopilot/SKILL.md`: salin HK; deploy = `vm-deploy` mbp; Hostinger selalu **Butuh pemilik**; langkah "Catat" → bagian Status CLAUDE.md, `docs/implementation/status-history.md`, memori.
- [ ] Commit `docs: add vm-test, vm-deploy, autopilot skills`.

### Task 6: CLAUDE.md dan dokumen

- [ ] `CLAUDE.md` pendek sesuai spec (bagian: Proyek, Stack, Lingkungan, Aturan, Review keamanan, Alur kerja, Peta skill, Status).
- [ ] `docs/README.md` (indeks spec/plan/ADR), `docs/implementation/status-history.md`, `docs/adr/.gitkeep`, `.gitattributes` (`*.sh text eol=lf`, `*.ps1 text eol=crlf`).
- [ ] Cek: `rg -n "pytest|ruff|test/hikmah|run-w1|HIKMAH|§" AGENTS.md CLAUDE.md .agents .claude docs/README.md` → kosong (kecuali kata "HIKMAH" saat menyebut asal-usul).
- [ ] Commit `docs: add CLAUDE.md and docs index`.

### Task 7: Folder uji di vmtest

- [ ] `git bundle create .git/claude-check.bundle chore/ag-workflow` → `scp -P 22222` ke `/tmp/`.
- [ ] `ssh -p 22222 vmtest 'git clone -q /tmp/claude-check.bundle ~/test/mbp && git -C ~/test/mbp branch -f mainchk HEAD && git -C ~/test/mbp rev-parse --short mainchk'` → sama dengan `git rev-parse --short HEAD` lokal.

### Task 8: Uji coba AG

- [ ] `git switch -c trial/ag-mbp-1`; tulis `docs/implementation/2026-11-23-trial-ag-plan.md` dari templat: Task 1 = tambah baris `- Uji coba AG 2026-11-23: <SHA mainchk dari VM>` ke `docs/implementation/status-history.md`, verifikasi `ssh -p 22222 vmtest "git -C ~/test/mbp rev-parse --short mainchk"`. Commit.
- [ ] `run-sd.ps1 -Plan <berkas> -Items 1 -OutDir <scratchpad>` di latar.
- [ ] Lulus bila: implementer `done`, review `approve`, baris log ter-commit, `git log --format=%B` tanpa atribusi, `git diff --stat` hanya dua berkas itu, tanpa baris `DENIED`.
- [ ] Gagal → perbaiki skill di `chore/ag-workflow`, ulang. Lulus → catat hasilnya di `status-history.md` (cherry-pick tidak perlu; tulis ulang satu baris), `git switch chore/ag-workflow`, `git branch -D trial/ag-mbp-1`.

### Task 9: Tutup

- [ ] `mattpocock-skills:code-review` ringan atas `main..chore/ag-workflow`; perbaiki temuan.
- [ ] Spec Status → "disetujui, terlaksana". `git switch main && git merge --ff-only chore/ag-workflow`. `git status` bersih.
- [ ] Perbarui `~/test/mbp` `mainchk` ke `main`. Perbarui memori `rewrite-decisions`.

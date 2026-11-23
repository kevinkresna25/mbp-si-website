# Alur kerja Claude–AG untuk mbp-si-website — desain

- **Tanggal:** 2026-11-23
- **Status:** disetujui pemilik 2026-11-23, terlaksana (uji coba AG lulus)
- **Sumber:** diskusi pemilik–Claude 2026-11-23; repo rujukan `C:\XxX Kresnayana\.Projects\github\hikmah`

## Maksud

Website masjid ditulis ulang dari nol dengan Laravel baru, karena kode lama dibuat tanpa memahami
lingkungannya. Sebelum mulai menulis kode, repo ini disiapkan dengan alur kerja yang sudah teruji di HIKMAH:
**Claude merancang dan memeriksa, Antigravity (AG, CLI `agy`) menulis kode dan mereview**, supaya token
Claude hemat. Pemilik hanya terlibat di grilling; sesudah grilling disetujui, Claude jalan sendiri sampai
deploy ke lingkungan uji.

## Sasaran

1. Repo bersih untuk penulisan ulang: kode lama disimpan di tag `legacy-v1`, lalu dihapus dari `main`.
2. Skill Claude (`ag-delegate`, `autopilot`, `vm-test`, `vm-deploy`) dan skill AG (`ag-execute`, `AGENTS.md`)
   versi mbp.
3. Resep tes dan deploy di vmtest lewat Docker, ditulis sekali di skill dan dirujuk dari semua tempat lain.
4. CLAUDE.md pendek sebagai sumber aturan proyek.

## Bukan sasaran

- Memilih pendekatan frontend (A = Livewire 4 + `wire:navigate`, B = Inertia + Vue). Itu dibahas di sesi
  berikutnya, sebelum rencana build pertama.
- Membuat aplikasi Laravel, Dockerfile, atau skrip tes (bergantung pada pilihan A/B; dikerjakan di rencana
  build pertama).
- Skill deploy ke Hostinger.
- Daftar fitur website.

## Anti-sasaran (gagal walau secara teknis jalan)

- AG melakukan push, merge, deploy, atau menyentuh berkas di luar rencana.
- Angka tes dari Windows dianggap bukti.
- Ada atribusi AI di commit (`Co-Authored-By`, `Generated with`, dan sejenisnya).
- Autopilot menyentuh Hostinger (produksi).
- Ada container, volume, atau berkas milik layanan lain di vmtest yang tersentuh (hikmah, firecrawl,
  camofox, `cloudflare-tunnels`).

## Batasan

- **Windows:** PowerShell 5.1; `bash` di PATH adalah WSL; PHP 8.3 lokal tidak dipakai untuk bukti tes.
  `agy` ada di `~/AppData/Local/agy/bin/agy`.
- **vmtest:** alias SSH `vmtest` (port 22222). Docker 29 dan Compose v5. PHP host 8.2 tanpa composer, jadi
  tes jalan di dalam container. **Disk terpakai 85% (sisa 5,6 GB):** build harus hemat dan pembersihan hanya
  menyentuh image milik mbp; `docker system prune` dilarang. Container `mbp-website` sekarang tidak ada
  (`masjid.thelol.me` mati) dan baru hidup lagi lewat deploy pertama versi baru.
- **Produksi:** Hostinger Premium Web Hosting, hanya PHP, MySQL/MariaDB, dan file statis, deploy dengan
  upload ke `public_html`. Image Docker uji harus memakai versi PHP dan jenis database yang sama dengan
  Hostinger (angkanya dicek pemilik di hPanel saat rencana build pertama).
- **AG** (`~/.gemini/config/skills`) punya `tdd`, `diagnosing-bugs`, `codebase-memory`, `context7-mcp`,
  `antislop*`, `better-*`, `grilling`, `code-review`. AG **tidak** punya `verification-before-completion`
  dan `impeccable`.
- **Git:** remote `origin` = GitHub milik pemilik; push hanya oleh pemilik.

## Pendekatan

| Pilihan | Untung rugi | Putusan |
|---|---|---|
| **Bawa set HIKMAH, bagian yang khusus lingkungan ditulis ulang** | Aturannya lahir dari kegagalan yang sudah diuji (kutipan PowerShell, izin `-p`, subagent yatim, 503). Bagian VM, tes, dan deploy harus ditulis baru. | **Dipilih** |
| Tulis alur baru dari nol | Mengulang semua kegagalan yang sudah HIKMAH temukan. | Ditolak |
| Satu skill global yang dipakai bersama semua repo | Resep VM, tes, dan deploy beda per repo, sehingga skill global tetap butuh lapisan per repo. | Ditolak untuk sekarang; bisa diekstrak nanti bila sudah ada repo ketiga |
| Claude mengerjakan semuanya sendiri | Bertentangan dengan alasan pemilik (hemat token Claude). | Ditolak |

## Keputusan pemilik

- Pembagian peran sama dengan HIKMAH: pemilik grilling; Claude merancang, mengoordinasi AG, memeriksa,
  review, merge lokal, dan deploy uji; AG menjadi implementer dan reviewer per task.
- Autopilot berjalan sampai deploy Docker ke `masjid.thelol.me` (lingkungan uji). Deploy ke Hostinger tidak
  masuk autopilot.
- Tes dan build hanya di vmtest.
- Commit tanpa atribusi AI.
- `.cursor/`, `.sdd/`, dan `specs/` dihapus.
- CLAUDE.md pendek.
- Repo ini dipakai lagi; kode lama disimpan di tag `legacy-v1`; Laravel baru nanti di root repo, tanpa
  subfolder `project/`.

## Desain

### Susunan repo sesudah tahap ini

```
AGENTS.md                          aturan selalu-termuat untuk AG
CLAUDE.md                          aturan proyek, pendek
.agents/skills.json                membuka vm-test untuk AG
.agents/skills/ag-execute/         SKILL.md, report-schema.json, review-schema.json
.claude/skills/ag-delegate/        SKILL.md, plan-template.md, run-ag.ps1, run-sd.ps1, agy-session-settings.json
.claude/skills/autopilot/SKILL.md
.claude/skills/vm-test/SKILL.md
.claude/skills/vm-deploy/SKILL.md  disable-model-invocation: true (AG tidak bisa melihatnya)
docs/README.md                     indeks rencana dan ADR
docs/implementation/               rencana untuk AG + status-history.md
docs/adr/
docs/superpowers/specs/            dokumen desain
```

### Urutan pembersihan

1. Perubahan yang belum di-commit (berkas Docker, `PrayerTime`, `PrayerTimeTest`, dll.) di-commit di `main`
   sebagai commit terakhir kode lama, supaya tag menyimpan versi yang bisa di-deploy. *(Keputusan Claude;
   pemilik menyerahkan.)*
2. Tag `legacy-v1` di commit itu.
3. Branch `chore/ag-workflow` dari `main`: hapus `project/`, `.cursor/`, `.sdd/`, `specs/`, `docs/prd.md`,
   `docs/technical-spec.md`, `.vscode/` (isinya `{}`). *(PRD lama ikut dihapus karena tersimpan di tag; fitur
   versi baru ditentukan lewat grilling. Keputusan Claude.)*
4. Tambahkan berkas skill dan dokumen di atas.

### Penyesuaian dari HIKMAH

| Berkas | Dibawa apa adanya | Ditulis ulang |
|---|---|---|
| `run-ag.ps1`, `run-sd.ps1` | Seluruh logika (model `gemini-4-hydrogen-xhigh`, percakapan baru per peran, ulang 503, puncak konteks, JSON) | Tidak ada |
| `agy-session-settings.json` | Izin git, baca berkas, MCP, dan deny git | Deny `ssh`: semua `docker` dan path `~/docker/` ditolak. AG menjalankan tes lewat satu skrip pembungkus di repo, bukan perintah `docker` langsung. |
| `plan-template.md`, 2 skema JSON | Seluruhnya | Contoh perintah pytest diganti contoh tes Laravel |
| `ag-delegate/SKILL.md` | Langkah, pembagian tugas, jebakan | Rujukan CLAUDE.md §N diganti bagian CLAUDE.md mbp; nama bundle; peta skill |
| `ag-execute/SKILL.md`, `AGENTS.md` | Alur implementer/reviewer, Log eksekusi, BLOCKED, aturan shell, kesalahan yang pernah terjadi | "Tes di VM" (resep mbp di bawah); peta skill AG tanpa `verification-before-completion` dan `impeccable` (aturannya ditulis langsung: "SELESAI hanya dengan output VM di log") |
| `autopilot/SKILL.md` | Lima kondisi berhenti, "bukan alasan berhenti" | Deploy = `vm-deploy` mbp; langkah Hostinger selalu **Butuh pemilik**; langkah "Catat" menunjuk bagian Status di CLAUDE.md mbp |
| `vm-test`, `vm-deploy` | Bentuknya | Isinya baru (di bawah) |

### Tes di vmtest (`vm-test`)

- Folder uji `~/test/mbp`: clone dari bundle, dibuat Claude di tahap ini. Ref `mainchk` = `main` terakhir
  yang Claude kirim; diperbarui Claude sesudah tiap merge.
- Alur AG sama dengan HIKMAH: baca BASE (`mainchk`) → `git bundle create .git/ag.bundle <BASE>..<branch>` →
  `scp` → `git fetch` + `checkout --detach` di VM → jalankan **skrip pembungkus tes di repo** (misalnya
  `scripts/vm-test.sh`), yang menjalankan tes di container sekali pakai dan mencetak SHA HEAD.
- Skrip pembungkus, image tes, dan database tesnya dibuat di **rencana build pertama** (bergantung pada
  pilihan A/B dan versi PHP Hostinger). Sampai saat itu `vm-test` menuliskan resepnya dengan tanda "skrip
  dibuat di rencana build pertama".
- Skrip `.sh` disimpan dengan akhir baris LF (`.gitattributes`).

### Deploy uji (`vm-deploy`, dikerjakan Claude saja)

- Folder `~/docker/compose/mbp-website`, network `net-cloudflare`, URL `https://masjid.thelol.me`.
- Urutan: cadangkan volume database dan storage, beri tag image `pre-<slug>`, build, `up -d`, verifikasi
  (HTTP 200 di beranda dan route kesehatan lewat Cloudflare), lalu hapus image mbp yang tidak terpakai
  (bukan `system prune`). Verifikasi gagal → rollback ke image `pre-<slug>` dan cadangan volume, lalu
  laporkan.
- Perintah persisnya ditulis saat Dockerfile versi baru ada (rencana build pertama). Di tahap ini skill
  memuat kerangka dan aturannya.

### Peta skill dan MCP

**Claude**

| Kapan | Skill / MCP |
|---|---|
| Ide, fitur, perubahan perilaku | `mattpocock-skills:grilling`, `codebase-design` |
| Istilah domain (ZISWAF, infaq, kegiatan, dll.), ADR | `mattpocock-skills:domain-modeling` (glosarium `CONTEXT.md`) |
| Struktur kode, dampak perubahan | MCP `codebase-memory` |
| API pustaka (Laravel, Livewire/Inertia, Tailwind) | MCP `context7` |
| Menulis rencana | `superpowers:writing-plans` + `plan-template.md` |
| Delegasi dan pemeriksaan | `ag-delegate`, `vm-test` |
| Arah dan review UI | `impeccable`, `antislop-ui`, `better-*` |
| AG mentok dua putaran | `mattpocock-skills:diagnosing-bugs` |
| Sebelum klaim selesai | `superpowers:verification-before-completion` |
| Sebelum merge | `mattpocock-skills:code-review`, `security-review` (auth, keuangan, upload, form publik) |
| Merge, deploy uji | `autopilot`, `vm-deploy` |
| Ubah CLAUDE.md, AGENTS.md, skill | `mattpocock-skills:writing-for-agents`, `superpowers:writing-skills` |

**AG**: `ag-execute` (setiap tugas), `tdd`, `diagnosing-bugs` (maksimal dua putaran), MCP `codebase-memory`,
`context7-mcp`, dan skill UI yang disebut rencana (`antislop-ui`, `better-*`).

Laravel Boost (MCP resmi Laravel) dipertimbangkan di rencana build pertama, karena baru berguna saat
aplikasinya sudah ada.

### CLAUDE.md (pendek)

Isi: tentang proyek dan pemakainya; stack (Laravel; A/B menyusul); tiga lingkungan (Windows = menyunting,
vmtest = tes dan deploy uji, Hostinger = produksi manual); aturan git; alur kerja (grilling → `autopilot`);
peta skill (menunjuk ke skill, tidak menyalin); bagian **Status** (posisi sekarang, SHA deploy uji, rollback
terakhir, ▶ Berikutnya) yang diperbarui `autopilot`.

### Bukti tahap ini selesai

1. Uji coba AG di branch `trial/ag-mbp-1` dengan rencana mini: satu task yang menambah baris di sebuah
   berkas dokumen dan menjalankan `ssh -p 22222 vmtest` untuk membaca `git rev-parse mainchk`. Lulus bila:
   laporan JSON sesuai skema, baris Log eksekusi ter-commit, tanpa atribusi, tanpa push, tanpa perintah yang
   ditolak izin, dan reviewer AG memberi `approve`. Branch uji dihapus sesudahnya.
2. `git status` bersih di `main` sesudah merge lokal, dan tag `legacy-v1` ada.
3. Resep tes Docker baru terbukti di rencana build pertama (task pertamanya membuat skrip pembungkus dan
   menjalankan satu tes contoh di VM).

## Diserahkan ke pelaksana

- Bunyi persis pesan commit (format conventional commits, tanpa atribusi).
- Susunan kalimat skill, asal isi dan aturannya sama dengan tabel di atas.
- Format `docs/README.md` dan `status-history.md`.

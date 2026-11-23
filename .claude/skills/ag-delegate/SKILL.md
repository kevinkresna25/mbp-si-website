---
name: ag-delegate
description: Use when mbp-si-website implementation work should be done by Antigravity (AG, the `agy` CLI) instead of Claude, or when the owner says "pakai AG", "delegasikan", "suruh AG", or asks to check, review, or fix AG's work on a branch.
---

# Delegasi ke AG (Claude = perancang, koordinator SD, pemeriksa; AG = implementer dan reviewer)

Pemilik membagi kerja demi hemat token Claude: **Claude merancang dan memeriksa, AG menulis kode, menjalankan
tes, dan mereview per task.** AG tidak memuat CLAUDE.md otomatis; ia memuat `AGENTS.md`, skill `ag-execute`
(`.agents/skills/ag-execute/`), dan **rencana yang kamu tulis**. Rencana adalah satu-satunya jalur konteks ke
AG, jadi rencana harus lengkap.

Pelaksanaannya `superpowers:subagent-driven-development` (SD) dengan Claude sebagai koordinator: tiap task
dikerjakan satu percakapan AG baru (implementer), lalu diperiksa satu percakapan AG baru lagi (reviewer).
Percakapan baru per peran menjaga konteks tiap percakapan jauh di bawah batas; `run-ag.ps1` mencetak
puncaknya dengan `WARN` bila melewati `-ContextLimit`. `WARN` = task itu terlalu besar; pecah task di rencana
sebelum putaran berikutnya. Alur ini dibawa dari repo HIKMAH, tempat aturan di bawah lahir dari uji coba.

## Pembagian tugas

| Claude | AG |
|---|---|
| Grilling, keputusan desain, ADR, rencana | Membaca rencana, bertanya lewat BLOCKED |
| Membuat branch dari `main` | Bekerja di branch itu saja |
| Menjalankan `run-sd.ps1`, menunggu tanpa menyentuh working tree | Implementer: TDD per task, tes di VM, commit, baris Log eksekusi |
| Membaca ringkasan, menjawab BLOCKED (keputusan produk → tanya pemilik) | Reviewer: spesifikasi + kualitas per task, ulang tes di VM, butir R `Penting` ke rencana, putusan JSON |
| Review akhir diff + verifikasi ulang di VM, status butir R | Menyelesaikan butir Review R1, R2, ... |
| code-review, review keamanan, merge, deploy uji (skill `autopilot`), bagian Status di CLAUDE.md | — |

## Langkah

1. **Gerbang.** Grilling tahap ini selesai dengan persetujuan pemilik (itu persetujuan rencananya, skill
   `autopilot`); `git status -sb` bersih; branch kerja dibuat dari `main` dan sedang aktif. Selesai bila
   ketiganya benar.

   Biaya Claude per panggilan alat sebanding dengan panjang sesi, jadi delegasi paling hemat dari sesi Claude
   yang baru: bila sesi ini sudah panjang, sarankan pemilik membuka sesi baru untuk rencana ini.
2. **Tulis rencana** dari [`plan-template.md`](plan-template.md) ke
   `docs/implementation/<YYYY-MM-DD>-<slug>-plan.md`, daftarkan barisnya di `docs/README.md`, lalu commit.
   Tiap task punya kriteria selesai yang bisa dicek dan perintah verifikasi VM persis, dan muat dalam satu
   percakapan implementer (< 30 menit). Aturan repo yang relevan (CLAUDE.md "Aturan") ditulis di "Konteks
   untuk AG".
3. **Jalankan SD** dengan alat PowerShell dari root repo, `run_in_background: true`:

   ```powershell
   & .\.claude\skills\ag-delegate\run-sd.ps1 -Plan docs/implementation/<berkas>.md -Items 1,2,3 -OutDir "<scratchpad>"
   ```

   Satu pemanggilan menjalankan semua item berurutan dan berhenti di item pertama yang tidak `done`, tidak
   `approve`, atau punya temuan `Penting`. Skrip sudah memegang aturan pemanggilan, jadi `agy` dipanggil lewat
   skrip saja:
   - model selalu `gemini-4-hydrogen-xhigh` (keputusan pemilik; tetap sama saat server 503);
   - tiap panggilan percakapan baru;
   - 503 yang belum mengubah HEAD atau working tree diulang, sampai 5 percobaan dengan jeda 10 menit;
   - prompt satu baris tanpa tanda kutip ganda (PowerShell 5.1 merusak argumen berkutip; agy keluar kode 2).
4. **Tunggu notifikasi selesai.** Selama skrip berjalan, working tree milik AG (satu penulis per waktu):
   berkas, branch, dan commit repo ini dibiarkan sampai notifikasi datang.
5. **Baca ringkasan** keluaran skrip. Per panggilan: `exit`, `status`, `context_peak`, `commits`, `tree`,
   `response` (JSON, juga disimpan di `<scratchpad>\ag-<label>.response.json`). Yang menentukan hasil adalah
   `response` yang terurai sesuai skema **dan** `commits` yang cocok dengannya; `status: ERROR` sendiri tidak
   (server 503 di tengah run yang kerjanya lengkap). Baris `STOP`:
   - implementer `blocked` → jawab baris BLOCKED di rencana (keputusan produk → tanya pemilik), commit,
     jalankan lagi item itu;
   - review `changes` → reviewer sudah menulis butir R `Penting` di rencana; periksa, lalu jalankan
     `-Items R<n>,...` (langkah 7);
   - review `blocked` → reviewer tidak bisa menentukan diff (baris log atau commit task hilang); baca alasannya
     di `findings`, perbaiki rencana atau log, jalankan lagi;
   - `response` kosong + baris `DENIED` → perintah ditolak izin dan run berhenti. Tambah aturan izin bila
     perintahnya aman (`agy-session-settings.json`), atau ubah langkah rencana;
   - `response` kosong + `error` 503 setelah 5 percobaan → server penuh; jalankan lagi nanti (tree tidak
     berubah).
6. **Periksa**, semua butir, dengan bukti sendiri:
   - `git log --oneline main..HEAD` dan `git status -sb`: commit per task, tree bersih, tidak ada push.
   - `git log --format=%B main..HEAD`: tanpa `Co-Authored-By`, `Generated`, atau atribusi AI lain.
   - `git diff --stat main..HEAD`: hanya berkas yang disebut rencana. Perubahan lain = butir Review "kembalikan".
   - Baca diff terhadap kriteria selesai tiap task dan CLAUDE.md "Aturan".
   - Jalankan ulang verifikasi di VM sendiri, jangan mengutip angka AG: resep di skill `vm-test`, dengan nama
     bundle `claude-check.bundle` (bukan `ag.bundle`). SHA yang tercetak di VM harus sama dengan
     `git rev-parse --short HEAD` lokal.
   - Log eksekusi berisi baris untuk tiap task yang diklaim selesai.
   Selesai bila setiap butir punya bukti lulus atau menjadi butir Review.
7. **Putaran perbaikan.** Butir R dari reviewer AG atau dari pemeriksaanmu (format di templat, commit dulu),
   lalu `run-sd.ps1 -Items R1,R2`: tiap butir dikerjakan implementer baru lalu direview reviewer baru. Butir
   yang gagal dua putaran → diagnosis sendiri (`mattpocock-skills:diagnosing-bugs`), tulis langkah perbaikan
   yang lebih rinci, atau kerjakan sendiri bila lebih murah. Status butir R diubah Claude.
8. **Tutup.** Suite penuh di VM pada head terakhir, `mattpocock-skills:code-review`, review keamanan untuk
   area di CLAUDE.md "Review keamanan", ubah Status rencana, lalu lanjut ke langkah merge skill `autopilot`
   (tanpa bertanya). Laporan akhir tahap (apa yang AG kerjakan, angka tes dari VM, butir Review dan
   statusnya) dikirim di langkah terakhir `autopilot`.

## Peta skill

**Claude** (sebelum, sekitar, dan sesudah AG):

| Kapan | Skill / MCP |
|---|---|
| Ide, fitur, perubahan perilaku | `mattpocock-skills:grilling` (+ `codebase-design` bila menyentuh modul/seam) |
| Istilah domain (ZISWAF, infaq, kegiatan, dll.), ADR | `mattpocock-skills:domain-modeling` (glosarium `CONTEXT.md`) |
| Struktur kode, dampak perubahan | MCP `codebase-memory` (`search_graph` → `trace_path` → `get_code_snippet`) |
| API pustaka (Laravel, Livewire, Tailwind) | MCP `context7` |
| Arah dan review UI | `impeccable`, `antislop-ui`, `better-*` |
| Menulis rencana | `superpowers:writing-plans`, keluaran mengikuti `plan-template.md` |
| Delegasi dan pemeriksaan | skill ini (SD lewat `run-sd.ps1`), `vm-test` |
| AG mentok dua putaran | `mattpocock-skills:diagnosing-bugs` |
| Sebelum klaim selesai | `superpowers:verification-before-completion` |
| Sebelum merge | `mattpocock-skills:code-review`, `security-review` |
| Merge dan deploy uji | skill `autopilot` (deploy = `.claude/skills/vm-deploy/SKILL.md`), dikerjakan Claude |
| Ubah CLAUDE.md, AGENTS.md, skill | `mattpocock-skills:writing-for-agents`, `superpowers:writing-skills` |

**AG**: peta skill AG ada di `.agents/skills/ag-execute/SKILL.md`. AG tidak punya `impeccable` dan
`verification-before-completion`; untuk task UI sebut `antislop-ui` atau `better-*` di rencana.

## Jebakan

- `bash` di PATH Windows adalah **WSL**, bukan Git Bash. AG dan Claude memanggil `ssh`/`scp`/`git` langsung.
- `agy --mode plan` membuat AG menulis berkas rencananya sendiri lalu macet; jangan dipakai untuk delegasi.
- Di mode `-p` satu perintah tanpa izin menghentikan seluruh run tanpa laporan (`response` kosong). Perintah
  baca yang wajar (mis. `Get-ChildItem`) pun harus ada di `agy-session-settings.json`.
- Izin di `agy-session-settings.json` hanya menyaring perintah di Windows. Perintah di dalam `ssh vmtest`
  dijaga oleh deny regex yang kasar (semua `docker`, `~/docker`, `rm -r`, `sudo` ditolak) dan oleh
  pemeriksaanmu di langkah 6.
- Sesi AG interaktif pemilik (bila sedang terbuka) berbagi working tree yang sama: tanyakan pemilik
  sebelum menjalankan skrip bila `git status` menunjukkan perubahan yang bukan milikmu.
